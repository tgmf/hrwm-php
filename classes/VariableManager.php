<?php
/**
 * VariableManager - Unified variable lifecycle management
 * 
 * Handles:
 * 1. Registry: Define available variables for UI
 * 2. Persistence: Store variables in DB (scenario_variables JSON)
 * 3. Replacement: Read variables and replace in message text
 * 
 * All variable operations should go through this class.
 */

class VariableManager extends Base
{
    private const RUSSIAN_WEEKDAYS_SHORT = [
        1 => 'Пн', 2 => 'Вт', 3 => 'Ср', 4 => 'Чт', 5 => 'Пт', 6 => 'Сб', 7 => 'Вс'
    ];

    // Nesting layers resolved inside one placeholder (outer + 5 nested = 6 levels)
    private const MAX_NEST_DEPTH = 5;
    // Content of a {…} group that may be resolved when nested: var, tag:var, agg.x, or = expression
    private const NESTED_PLACEHOLDER_REGEX = '/^(?:=.*|[a-zA-Z_][a-zA-Z0-9_.]*(?::[a-zA-Z_][a-zA-Z0-9_.]*)?)$/s';

    // Variables holding text typed by the user or written by AI. Stored raw; escaped when shown in an HTML message
    // (replaceVarsInText with $escape_html), where a bare < or & would make Telegram reject the whole message
    private const USER_TEXT_KEY_REGEX = '/^(?:first_name|last_name|a_[a-zA-Z0-9_]+|ai_dialog_[a-zA-Z0-9_]+_(?:question|answer)'
        . '|ai_verdict|ai_strengths|ai_weaknesses|ai_[a-zA-Z0-9_]+_comment)$/';

    // Date variables that are never stored: formed from booking_start_at when shown (see toDisplay)
    private const DERIVED_DATE_KEYS = ['booking_date', 'booking_time_formatted'];

    // Variables that belong to the user, not to a block's tag: never overwritten by a tag's variables
    private const CONTEXT_SYSTEM_KEYS = [
        'first_name', 'last_name', 'username', 'chat_id', 'id_bot', 'id_scenario', 'group_id',
        'current_state', 'previous_state', 'last_visit'
    ];

    private $tableFsmSubscribers;
    private $objAnalyticsModule = null;
    private $objBookingService = null;
    private $objTriggerQueue = null;
    private $scenarioSettings = [];
    /** @var array "chat_id|id_scenario" => all of the user's scenario_variables (all tags), see readVarsFromDB */
    private $varsCache = [];
    /** @var string[]|null Keys of the registry's date variables, see getDateKeys */
    private $dateKeys = null;

    public function __construct(array $config)
    {
        // Call parent constructor
        parent::__construct($config);
        
        // Get table names from config
        $this->tableFsmSubscribers = $this->getFromConfig('tables.fsm_subscribers');
    }

    // TODO: Refactor dependency injection pattern across the codebase.
    // Current 'getObj*' naming is misleading (these are setters, not getters) and
    // wiring is scattered across every entry point instead of being centralised.
    // Consider a DI container or at minimum rename to 'setObj*' and wire in requireClasses.php.
    public function getObjAnalyticsModule(AnalyticsModule $objAnalyticsModule)
    {
        $this->objAnalyticsModule = $objAnalyticsModule;
    }

    public function getObjBots(Bots $objBots): void
    {
        $this->objBots = $objBots;
    }

    /** Every write of a user's variables marks the user's absolute-trigger rows dirty (see set) */
    public function setTriggerQueue($objTriggerQueue): void
    {
        $this->objTriggerQueue = $objTriggerQueue;
    }

    /** Supplies the booking variable defaults of schedule tags (see readTagVars) */
    public function setBookingService($objBookingService): void
    {
        $this->objBookingService = $objBookingService;
    }

    /**
     * Puts the block's tag variables into the execution context (every hop of the executor, and every
     * standalone target resolution), the same way for every caller. Tag variables override scenario settings
     * but never the user's system variables. The previous block's tag variables that this tag doesn't have are
     * removed (a setting they overrode comes back), so one tag never leaks into another.
     * Schedule tags always carry the full booking variable set, even when empty or 0.
     */
    public function loadBlockVars(ExecutionContext $ctx, array $block): void
    {
        $tag = $this->tagOf($block);
        $tag_vars = $this->readTagVars($ctx->chat_id, $ctx->id_scenario, $tag);

        foreach ($ctx->loaded_tag_keys as $key) {
            if (array_key_exists($key, $tag_vars) || in_array($key, self::CONTEXT_SYSTEM_KEYS, true)) continue;
            if (array_key_exists($key, $ctx->scenario_settings)) {
                $ctx->vars[$key] = $ctx->scenario_settings[$key];
            } else {
                unset($ctx->vars[$key]);
            }
        }

        $loaded = [];
        foreach ($tag_vars as $key => $value) {
            if (in_array($key, self::CONTEXT_SYSTEM_KEYS, true)) continue;
            $ctx->vars[$key] = $value;
            $loaded[] = $key;
        }
        $ctx->loaded_tag_keys = $loaded;
    }

    /** The block's tag: first of block_tags, 'default' without tags (same rule as History::resolveTag) */
    private function tagOf(array $block)
    {
        return BookingService::tagOf($block);
    }

    /**
     * Stored variables of a tag; for a schedule tag every booking key that was never written is filled with
     * its "no booking" default (stored values win).
     */
    private function readTagVars($chat_id, $id_scenario, $tag)
    {
        $vars = $this->readVarsFromDB($chat_id, $id_scenario, $tag);

        if ($this->objBookingService && !empty($id_scenario)
            && in_array($tag, $this->objBookingService->scheduleTags($id_scenario), true)) {
            $vars = array_merge(BookingService::defaults(), $vars);
        }

        return $vars;
    }

    /**
     * The one place a stored date becomes text (replaceVarsInText calls it for every {var} and {tag:var}, so texts,
     * routers, expressions and trigger anchors all get it). Date variables (is_date in VariableRegistry) are kept in
     * UTC 'Y-m-d H:i:s' everywhere else; here they become the bot's local time in the {datetime} format (region
     * date format + ' H:i'). booking_date and booking_time_formatted are not stored: they are formed from the
     * local booking_start_at of the same scope. Any other variable is returned as it is.
     *
     * @param string $key   Variable name
     * @param mixed  $value The stored value
     * @param array  $scope The variables the value comes from (the context, or one tag's variables)
     * @param int    $id_bot The bot (its timezone is looked up only for a date variable)
     */
    private function toDisplay($key, $value, array $scope, $id_bot)
    {
        $derived = in_array($key, self::DERIVED_DATE_KEYS, true);
        if (!$derived && !in_array($key, $this->getDateKeys(), true)) {
            return $value;
        }

        $source = $derived ? ($scope['booking_start_at'] ?? '') : $value;
        if ($source === '' || $source === null) {
            return '';
        }

        $tz = TimezoneHelper::getBotTimezoneFromBotId($id_bot, $this->objDatabase) ?: TimezoneHelper::getServerTimezone();
        try {
            $local = DateTime::createFromFormat('Y-m-d H:i:s', (string)$source, new DateTimeZone('UTC'));
            if ($local === false) {
                logEvent('[VariableManager] toDisplay: value is not a UTC datetime', ['key' => $key, 'value' => $source], 'WARNING');
                return $derived ? '' : $value;
            }
            $local->setTimezone(new DateTimeZone($tz));
        } catch (Exception $e) {
            logEvent('[VariableManager] toDisplay: bad timezone', ['tz' => $tz], 'WARNING');
            return $derived ? '' : $value;
        }

        $date_format = TimezoneHelper::getDateFormat($tz);
        if ($key === 'booking_date') return $local->format($date_format);
        if ($key === 'booking_time_formatted') return $local->format('d.m.Y в H:i');
        return $local->format($date_format . ' H:i');
    }

    /**
     * The date variables of the registry (is_date), without braces. {date} and {datetime} are in the list too but
     * are computed from the clock and never stored, so they never reach toDisplay().
     */
    private function getDateKeys(): array
    {
        if ($this->dateKeys === null) {
            $this->dateKeys = [];
            foreach (VariableRegistry::getAvailableVariables() as $name => $meta) {
                if (!empty($meta['is_date'])) {
                    $this->dateKeys[] = trim($name, '{}');
                }
            }
        }
        return $this->dateKeys;
    }

    /**
     * Set variables - Persists to DB and returns for context merge
     * 
     * Actions should call this and RETURN the result
     * 
     * @param array $variables Variables to set (without braces in keys)
     * @param string $chat_id User's chat ID
     * @param int $id_scenario Scenario ID
     * @param string $tag Tag for isolation
     * @param array|null $previous Optional, filled with all of the tag's variables as they were before this call (saves a second read)
     * @return array Same variables (for botIndex to merge into runtime_context)
     */
    public function set($chat_id, $id_scenario, $variables, $tag = 'default', &$previous = null)
    {
        if (empty($variables) || !is_array($variables)) {
            logEvent('VariableManager::set called with invalid variables', [
                'variables' => $variables
            ], 'WARNING');
            return [];
        }
        
        // Read-merge-write under a row lock: concurrent set() calls for the same user (webhook, cron trigger,
        // booking) queue up on the SELECT ... FOR UPDATE instead of overwriting each other's keys.
        // Inside a caller's transaction the lock is simply held until that transaction ends.
        $pdo = $this->objDatabase->getPDO();
        $own_transaction = !$pdo->inTransaction();
        if ($own_transaction) {
            $pdo->beginTransaction();
        }

        try {
            $all_vars = $this->readVarsFromDB($chat_id, $id_scenario, null, true);

            // Initialize tag if doesn't exist
            if (!isset($all_vars[$tag])) $all_vars[$tag] = [];

            $previous = $all_vars[$tag];

            // Merge new variables under tag
            foreach ($variables as $key => $value) {
                $all_vars[$tag][$key] = $value;
            }

            $this->writeVarsToDB($chat_id, $id_scenario, $all_vars);
            $this->varsCache[$chat_id . '|' . $id_scenario] = $all_vars;

            if ($own_transaction) {
                $pdo->commit();
            }
        } catch (Throwable $e) {
            unset($this->varsCache[$chat_id . '|' . $id_scenario]);
            if ($own_transaction && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }

        // The user's variables changed: their absolute-trigger rows must be looked at again by the cron. Writes
        // of bookkeeping keys that can never be a trigger anchor don't count.
        if ($this->objTriggerQueue !== null
            && array_diff(array_keys($variables), ['current_state', 'previous_state', 'group_id'])) {
            $this->objTriggerQueue->touch($chat_id, $id_scenario);
        }

        logEvent('VariableManager: Variables set', [
            'tag' => $tag,
            'count' => count($variables),
            'keys' => array_keys($variables)
        ]);
        
        return $variables;
    }
    
    /**
     * Get variables - Retrieves from runtime context or DB
     * 
     * @param string $chat_id User's chat ID
     * @param int $id_scenario Scenario ID
     * @param string|null $variable Optional specific variable key to retrieve
     * @param string $tag Tag for isolation (defaults to 'default')
     * @param array|null $context Optional runtime context to check first
     * @return mixed If $variable provided, returns that variable's value (or null). Otherwise returns all variables for the tag.
     */
    public function get($chat_id, $id_scenario, $variable = null, $tag = 'default', $context = null)
    {        
        // Check runtime context first if provided and we're looking for a specific key
        if ($variable !== null && $context !== null && isset($context[$variable])) {
            return $context[$variable];
        }
        
        // Fall back to DB read
        $tag_vars = $this->readVarsFromDB($chat_id, $id_scenario, $tag);

        return ($variable !== null) ? ($tag_vars[$variable] ?? null) : $tag_vars;
    }
    
    /**
    * Replace variables in message text
    *
    * Supports three syntaxes:
    * - {variable_name}       — uses current tag scope, falls back to scenario settings
    * - {tag_name:variable_name} — explicit tag scope, falls back to scenario settings
    * - {= expression}        — arithmetic over bare variable names, e.g. {= score * 2 + quiz_1:bonus}
    *                           (see ExpressionEvaluator for supported operators/functions)
    *
    * Placeholders can be nested (up to MAX_NEST_DEPTH layers): {result{x}} with x=1 → {result1},
    * also inside tags ({quiz{n}:score}) and expressions ({= score{x} * 2}).
    *
    * Resolution order for {variable}:
    * 1. Aggregated analytics vars (agg.*) — delegated to AnalyticsModule
    * 2. User variables for current tag (scenario_variables[current_tag][variable])
    * 3. Scenario settings (scenarios.settings[variable])
    * 4. System columns (subscribers.first_name, etc.)
    * 5. Empty string
    *
    * Resolution order for {tag:variable}:
    * 1. Aggregated analytics vars (agg.*) — delegated to AnalyticsModule with explicit tag
    * 2. User variables for specified tag (scenario_variables[tag][variable])
    * 3. Scenario settings (scenarios.settings[variable])
    * 4. Empty string
    *
    * @param array       $stepData      Step containing 'message_text'
    * @param string      $chat_id       User's chat ID
    * @param array       $context       Runtime context (passed by reference, will be updated)
    * @param Subscribers $objSubscribers Subscribers object for system vars
    * @param History     $objHistory    History object for tag resolution
    * @param bool        $escape_html   The text is sent with parse_mode=HTML: user/AI text variables
    *                                   (USER_TEXT_KEY_REGEX) are HTML-escaped; other values go in as they are
    * @return string Text with variables replaced
    */
    public function replaceVarsInText($stepData, $chat_id, &$context, $objSubscribers, $objHistory, $escape_html = false)
    {
        $text = isset($stepData['message_text']) ? $stepData['message_text'] : '';

        // Early exit: no variables
        if (strpos($text, '{') === false) {
            return $text;
        }

        // Nested variables: {result{x}} → {result1}; outer placeholder is resolved by the passes below
        $text = $this->resolveNestedVars($text, $stepData, $chat_id, $context, $objSubscribers, $objHistory);

        // Math expressions: {= score * 2 + quiz_1:bonus}
        if (strpos($text, '{=') !== false) {
            $text = $this->replaceExpressions($text, $stepData, $chat_id, $context, $objSubscribers, $objHistory);
        }

        // Get id_scenario from context if not provided
        $id_scenario = $context['id_scenario'] ?? null;
        $id_bot = $context['id_bot'] ?? null;

        $replacements      = [];
        $needed_simple_keys = [];
        $tag_matches       = [];
        $this->extractVariableKeys($text, $needed_simple_keys, $tag_matches);

        // Capture datetime keys before filtering — checked later in the datetime block
        $datetime_keys = ['date', 'datetime', 'time', 'weekday', 'timezone', 'seconds'];
        $needed_datetime_keys = array_values(array_filter($needed_simple_keys, fn($k) => in_array($k, $datetime_keys)));

        // Separate agg vars before context loading — they resolve via AnalyticsModule, not DB/context
        $agg_simple_keys   = array_values(array_filter($needed_simple_keys, fn($k) => strpos($k, 'agg.') === 0));
        $needed_simple_keys = array_values(array_filter($needed_simple_keys, fn($k) => strpos($k, 'agg.') !== 0 && !in_array($k, $datetime_keys)));

        // Handle regular simple variables: {variable_name}
        if (!empty($needed_simple_keys)) {
            $this->ensureVarsInContext(
                $needed_simple_keys,
                $context,
                $chat_id,
                $id_scenario,
                $stepData,
                $objSubscribers,
                $objHistory
            );

            foreach ($needed_simple_keys as $key) {
                $var = '{' . $key . '}';
                if ($key === 'username' && isset($context[$key])) {
                    $replacements[$var] = $this->tgUsername($context[$key]);
                } else {
                    $replacements[$var] = $this->toDisplay($key, $context[$key] ?? '', $context, $id_bot);
                }
                if ($escape_html) {
                    $replacements[$var] = $this->escapeUserText($key, $replacements[$var]);
                }
            }
        }

        // Handle aggregated variables: {agg.metric.key} — resolved via AnalyticsModule with 'default' tag
        foreach ($agg_simple_keys as $key) {
            $replacements['{' . $key . '}'] = ($this->objAnalyticsModule && $id_scenario)
                ? (string)$this->objAnalyticsModule->resolveAggVar($key, 'default', $id_scenario)
                : '';
        }

        // Handle cross-tag variables: {tag:variable_name}
        if (!empty($tag_matches[0])) {
            $all_vars = $this->readVarsFromDB($chat_id, $id_scenario);

            for ($i = 0; $i < count($tag_matches[0]); $i++) {
                $full_match = $tag_matches[0][$i]; // '{quiz_1:manager_email}'
                $tag        = $tag_matches[1][$i]; // 'quiz_1'
                $var_name   = $tag_matches[2][$i]; // 'manager_email'

                // Delegate agg variables to AnalyticsModule with explicit tag
                if (strpos($var_name, 'agg.') === 0) {
                    $replacements[$full_match] = ($this->objAnalyticsModule && $id_scenario)
                        ? (string)$this->objAnalyticsModule->resolveAggVar($var_name, $tag, $id_scenario)
                        : '';
                    continue;
                }

                $tag_vars = is_array($all_vars[$tag] ?? null) ? $all_vars[$tag] : [];

                // A booking variable of a schedule tag that was never written is "no booking", not a setting
                if ($this->objBookingService && $id_scenario
                    && in_array($tag, $this->objBookingService->scheduleTags($id_scenario), true)) {
                    $tag_vars = array_merge(BookingService::defaults(), $tag_vars);
                }

                $value = $tag_vars[$var_name] ?? null;
                if ($value === null && in_array($var_name, self::DERIVED_DATE_KEYS, true)) {
                    $value = '';
                }
                if ($value !== null) {
                    $value = $this->toDisplay($var_name, $value, $tag_vars, $id_bot);
                }

                if ($value === null) {
                    $value = $this->scenarioSettings[$var_name] ?? '';
                }

                if ($value === null) {
                    $value = '';
                }

                if ($var_name === 'username' && !empty($value)) {
                    $replacements[$full_match] = $this->tgUsername($value);
                } else {
                    $replacements[$full_match] = $value;
                }
                if ($escape_html) {
                    $replacements[$full_match] = $this->escapeUserText($var_name, $replacements[$full_match]);
                }
            }
        }

        // Handle {date}, {datetime} and {time} — resolved to current datetime in bot timezone; {seconds} is the Unix timestamp
        if (!empty($needed_datetime_keys)) {
            $tz_string = $id_bot
                ? TimezoneHelper::getBotTimezoneFromBotId($id_bot, $this->objDatabase)
                : 'UTC';
            $now = new DateTime('now', new DateTimeZone($tz_string ?: 'UTC'));
            if (in_array('date',     $needed_datetime_keys)) $replacements['{date}']     = $now->format(TimezoneHelper::getDateFormat($tz_string));
            if (in_array('datetime', $needed_datetime_keys)) $replacements['{datetime}'] = $now->format(TimezoneHelper::getDateFormat($tz_string) . ' H:i');
            if (in_array('time',     $needed_datetime_keys)) $replacements['{time}']     = $now->format('H:i');
            if (in_array('weekday',  $needed_datetime_keys)) $replacements['{weekday}']  = self::RUSSIAN_WEEKDAYS_SHORT[$now->format('N')];
            if (in_array('timezone', $needed_datetime_keys)) $replacements['{timezone}'] = $tz_string ?: 'UTC';
            if (in_array('seconds',  $needed_datetime_keys)) $replacements['{seconds}']  = (string)$now->getTimestamp();
        }

        // The Google key is a scenario setting only the account owner may see: never put it into a text
        foreach ($replacements as $var => $value) {
            if (preg_match('/[{:]google_credentials\}$/', $var)) $replacements[$var] = '';
        }

        // Replace all variables in one pass
        return strtr($text, $replacements);
    }

    /**
     * Date format of the bot's timezone region (what {date} outputs), see TimezoneHelper::getDateFormat
     *
     * @param array $context Runtime context with id_bot
     * @return string
     */
    public function getBotDateFormat($context)
    {
        $id_bot = $context['id_bot'] ?? null;
        $tz_string = $id_bot ? TimezoneHelper::getBotTimezoneFromBotId($id_bot, $this->objDatabase) : 'UTC';
        return TimezoneHelper::getDateFormat($tz_string);
    }

    /**
     * Set scenario settings for fallback resolution
     * 
     * @param array $settings Scenario settings (from scenarios.settings)
     */
    public function setScenarioSettings(array $settings): void
    {
        $this->scenarioSettings = $settings;
    }
    
    // ==========================================
    // PRIVATE HELPERS
    // ==========================================

    /** A user/AI text variable's value made safe for parse_mode=HTML; any other variable's value as it is */
    private function escapeUserText($key, $value)
    {
        if (!preg_match(self::USER_TEXT_KEY_REGEX, $key)) {
            return $value;
        }
        return htmlspecialchars((string)$value, ENT_NOQUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    /**
     * Resolve placeholders nested inside other placeholders
     *
     * {result{x}} with x=1 becomes {result1}; {= score{x} * 2} becomes {= score1 * 2}.
     * Each pass resolves the innermost layer (any valid {var}, {tag:var} or {= expr} that sits
     * inside another brace group); anything else, e.g. JSON-like text, is left untouched.
     * The outer braces are kept for the regular passes in replaceVarsInText.
     */
    private function resolveNestedVars($text, $stepData, $chat_id, &$context, $objSubscribers, $objHistory)
    {
        if (!preg_match('/\{[^{}]*\{/', $text)) {
            return $text;
        }

        for ($pass = 0; $pass < self::MAX_NEST_DEPTH; $pass++) {
            $stack = [];
            $patches = [];

            for ($i = 0, $len = strlen($text); $i < $len; $i++) {
                if ($text[$i] === '{') {
                    $stack[] = $i;
                } elseif ($text[$i] === '}' && !empty($stack)) {
                    $start = array_pop($stack);
                    if (empty($stack)) {
                        continue; // top-level group, not nested
                    }
                    $group = substr($text, $start, $i - $start + 1);
                    $content = substr($group, 1, -1);
                    if (strpbrk($content, '{}') !== false || !preg_match(self::NESTED_PLACEHOLDER_REGEX, $content)) {
                        continue;
                    }
                    $patches[] = [$start, strlen($group), $group];
                }
            }

            if (empty($patches)) {
                break;
            }

            foreach (array_reverse($patches) as [$start, $length, $group]) {
                $value = $this->replaceVarsInText(
                    array_merge((array)$stepData, ['message_text' => $group]),
                    $chat_id, $context, $objSubscribers, $objHistory
                );
                $text = substr_replace($text, $value, $start, $length);
            }
        }

        return $text;
    }

    /**
     * Evaluate {= expr} segments in text
     *
     * Identifiers inside expressions are resolved in one batch through replaceVarsInText
     * (same rules as {var}), then each expression is computed by ExpressionEvaluator.
     * Invalid expressions (syntax error, division by zero) are replaced with an empty string.
     */
    private function replaceExpressions($text, $stepData, $chat_id, &$context, $objSubscribers, $objHistory)
    {
        if (!preg_match_all('/\{=\s*([^{}]*)\}/', $text, $expr_matches)) {
            return $text;
        }

        $identifiers = [];
        foreach ($expr_matches[1] as $expr) {
            foreach (ExpressionEvaluator::identifiers($expr) as $id) {
                $identifiers[$id] = true;
            }
        }
        $identifiers = array_keys($identifiers);

        // Resolve all identifiers in one call; lookup text contains no '{=' so this doesn't recurse further
        $values = [];
        if (!empty($identifiers)) {
            $separator = "\x1F";
            $lookup_text = implode($separator, array_map(fn($id) => '{' . $id . '}', $identifiers));
            $resolved = explode($separator, $this->replaceVarsInText(
                array_merge((array)$stepData, ['message_text' => $lookup_text]),
                $chat_id, $context, $objSubscribers, $objHistory
            ));
            $values = array_combine($identifiers, array_pad($resolved, count($identifiers), ''));
        }

        $dateFormat = $this->getBotDateFormat($context);
        $replacements = [];
        foreach ($expr_matches[0] as $i => $full_match) {
            $result = ExpressionEvaluator::evaluate($expr_matches[1][$i], $values, $dateFormat);
            if ($result === null) {
                logEvent('[VariableManager] Expression error', ['expr' => $full_match], 'WARNING');
                $replacements[$full_match] = '';
            } else {
                $replacements[$full_match] = ExpressionEvaluator::format($result);
            }
        }

        return strtr($text, $replacements);
    }

    /**
     * Extract variable keys from text
     * Supports {variable} and {tag:variable} syntax
     * 
     * @param string $text Text containing variables
     * @param array $simple_keys Array to append simple variable keys (by reference)
     * @param array $tag_matches Array to store preg_match_all results for tagged vars (by reference)
     */
    private function extractVariableKeys($text, &$simple_keys, &$tag_matches)
    {
        // Extract simple variables: {variable_name}
        preg_match_all('/\{([a-zA-Z_][a-zA-Z0-9_.]*)\}/', $text, $simple_matches);
        if (!empty($simple_matches[1])) {
            foreach ($simple_matches[1] as $var) {
                // Skip if it's actually part of a tagged variable
                if (strpos($text, '{' . $var . ':') === false) {
                    $simple_keys[] = $var;
                }
            }
        }
        
        // Extract tag-prefixed variables: {tag:variable}
        preg_match_all('/\{([a-zA-Z_][a-zA-Z0-9_]*):([a-zA-Z_][a-zA-Z0-9_.]*)\}/', $text, $tag_matches);
    }
    
    /**
     * Read scenario_variables from database
     * 
     * @param string $chat_id User's chat ID
     * @param int $id_scenario Scenario ID
     * @param string|null $tag If provided, return only this tag's variables
     * @param bool $for_update Lock the row until the surrounding transaction ends (read-modify-write in set())
     * @return array Parsed JSON or empty array
     */
    private function readVarsFromDB($chat_id, $id_scenario, $tag = null, $for_update = false)
    {
        if (empty($chat_id) || empty($id_scenario)) {
            return [];
        }

        // Reads come from the in-memory copy (one DB read per executor entry, see forgetCache); only the
        // read-modify-write in set() goes to the DB, under the row lock.
        $cache_key = $chat_id . '|' . $id_scenario;
        if (!$for_update && isset($this->varsCache[$cache_key])) {
            $all_vars = $this->varsCache[$cache_key];
            return ($tag !== null) ? ($all_vars[$tag] ?? []) : $all_vars;
        }

        $query = "SELECT scenario_variables
                  FROM {$this->tableFsmSubscribers}
                  WHERE chat_id = :chat_id AND id_scenario = :id_scenario
                  LIMIT 1" . ($for_update ? " FOR UPDATE" : "");

        $result = $this->objDatabase->Query($query, [
            'chat_id' => $chat_id,
            'id_scenario' => $id_scenario
        ], false, true);

        if (empty($result) || empty($result['scenario_variables'])) {
            if (!empty($chat_id)) {
                logEvent('[VariableManager] readVarsFromDB: No data found for chat_id=' . $chat_id);
            }
            return [];
        }

        $all_vars = json_decode($result['scenario_variables'], true);
        if (!is_array($all_vars)) return [];

        $this->varsCache[$cache_key] = $all_vars;

        return ($tag !== null) ? ($all_vars[$tag] ?? []) : $all_vars;
    }

    /**
     * Drops the in-memory copy of a user's variables so the next read goes to the DB. The executor calls it
     * once when it starts, so a long-running cron never works with variables another process has changed.
     * Writes through set() keep the copy current.
     */
    public function forgetCache($chat_id, $id_scenario): void
    {
        unset($this->varsCache[$chat_id . '|' . $id_scenario]);
    }
    
    /**
     * Write scenario_variables to database
     * 
     * @param string $chat_id User's chat ID
     * @param int $id_scenario Scenario ID
     * @param array $all_vars Complete variable structure with all tags
     * @return bool Success
     */
    private function writeVarsToDB($chat_id, $id_scenario, $all_vars)
    {
        if (empty($chat_id) || empty($id_scenario)) {
            return false;
        }
        
        $json = json_encode($all_vars, JSON_UNESCAPED_UNICODE);
        
        $query = "UPDATE {$this->tableFsmSubscribers} 
                SET scenario_variables = :vars 
                WHERE chat_id = :chat_id AND id_scenario = :id_scenario";
        
        $this->objDatabase->Query($query, [
            'vars' => $json,
            'chat_id' => $chat_id,
            'id_scenario' => $id_scenario
        ], 0, 0);
        
        return true;
    }

    /**
     * Ensure context has all needed variables
     * Loads from DB if any are missing
     * 
     * Resolution priority (highest to lowest):
     * 1. System variables (first_name, last_name, username, chat_id) - from subscribers table
     * 2. User scenario variables (tag-scoped) - from fsm_subscribers.scenario_variables[tag]
     * 3. Scenario settings - already in context (loaded by caller from scenarios.settings)
     * 4. Empty string
     * 
     * Key principle: User variables OVERRIDE scenario settings, but NOT system variables
     * 
     * @param array $needed_keys Variable keys (without braces)
     * @param array $context Current context (passed by reference, will be updated)
     * @param string $chat_id User's chat ID
     * @param int $id_scenario Scenario ID
     * @param array $stepData Step data for tag resolution
     * @param Subscribers $objSubscribers Subscribers object (null in webhook context)
     * @param History $objHistory History object for tag resolution
     * @return array Updated context
     */
    private function ensureVarsInContext(
        $needed_keys, 
        &$context, 
        $chat_id, 
        $id_scenario, 
        $stepData, 
        $objSubscribers, 
        $objHistory
    )
    {
        $system_var_keys = ['first_name', 'last_name', 'username', 'chat_id', 'current_state', 'previous_state', 'last_visit'];
        $id_bot = $context['id_bot'] ?? null;
        
        // === LAYER 1: SYSTEM VARIABLES ===
        // Check if ANY system vars are missing
        $needs_system_vars = false;
        foreach ($needed_keys as $key) {
            if (in_array($key, $system_var_keys) && !isset($context[$key])) {
                $needs_system_vars = true;
                break;
            }
        }
        
        // Query once, set all
        if ($needs_system_vars && $objSubscribers) {
            $subscriber_data = $objSubscribers->getSubscriberByChatAndBotId($chat_id, $id_bot);
            if (!empty($subscriber_data)) {
                $d = $subscriber_data[0];
                
                $context['first_name'] = $d['first_name'] ?? '';
                $context['last_name'] = $d['last_name'] ?? '';
                $context['username'] = $d['user_name'] ?? '';
                $context['chat_id'] = $chat_id;
            }
        }
        
        // === LAYER 2: USER SCENARIO VARIABLES (TAG-SCOPED) ===
        // User variables override scenario settings but not system variables
        // Only load if we have variables that aren't system vars
        $has_non_system_vars = false;
        foreach ($needed_keys as $key) {
            if (!in_array($key, $system_var_keys)) {
                $has_non_system_vars = true;
                break;
            }
        }
        
        if ($has_non_system_vars && $objHistory) {
            // Determine which tag namespace to use:
            // - If block has block_tags (e.g., ['quiz_1']) → use 'quiz_1'
            // - If block has NO block_tags → use 'default'
            $tag = $objHistory->resolveTag($stepData);
            
            // Load ONLY this tag's variables (efficient for most common case)
            $tag_vars = $this->readTagVars($chat_id, $id_scenario, $tag);
            
            if (!empty($tag_vars) && is_array($tag_vars)) {
                // Merge into context
                // IMPORTANT: Override scenario settings, but preserve system vars
                foreach ($tag_vars as $key => $value) {
                    // Don't override system variables
                    if (!in_array($key, $system_var_keys)) {
                        $context[$key] = $value;  // This WILL override scenario settings (correct!)
                    }
                }
            }
        }
        
        // Scenario settings are already in context (loaded by caller via $objScenarios->getSettings())
        // They act as fallback automatically:
        // - If user variable exists for current tag → it already overwrote the setting above
        // - If user variable doesn't exist → setting remains in context unchanged
        
        return $context;
    }

    /**
     * Format username with @ prefix for display purposes
     * 
     * @param string $username Raw username from DB (without @)
     * @return string Formatted username with @ or empty string
     */
    private function tgUsername($username)
    {
        return !empty($username) ? '@' . $username : '';
    }
}