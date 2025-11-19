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

class VariableManager
{
    // ==========================================
    // REGISTRY - Variable Metadata
    // ==========================================
    
    /**
     * Get variable registry for scenario builder UI
     * 
     * @return array Grouped variables with metadata
     */
    public static function getRegistry()
    {        
        $system_variables = [
            '{first_name}' => [
                'label' => 'Имя пользователя',
                'type' => 'string',
                'source' => 'Система'
            ],
            '{last_name}' => [
                'label' => 'Фамилия пользователя',
                'type' => 'string',
                'source' => 'Система'
            ],
            '{username}' => [
                'label' => 'Никнейм (@username)',
                'type' => 'string',
                'source' => 'Система'
            ],
            '{chat_id}' => [
                'label' => 'ID пользователя в Telegram',
                'type' => 'number',
                'source' => 'Система'
            ],
            '{chat_ids}' => [
                'label' => 'ID чата для уведомлений (ЛС)',
                'type' => 'string',
                'source' => 'Сценарий'
            ],
            '{group_chat_id}' => [
                'label' => 'ID группы для уведомлений',
                'type' => 'string',
                'source' => 'Сценарий'
            ]
        ];

        $action_variables = [
            '{user_answer}' => [
                'label' => 'Последний ответ пользователя',
                'type' => 'any',
                'source' => 'Сохранить ответ'
            ],
            '{attempt_count}' => [
                'label' => 'Номер текущей попытки',
                'type' => 'number',
                'source' => 'Начать попытку'
            ],
            '{total_score}' => [
                'label' => 'Итоговый балл',
                'type' => 'number',
                'source' => 'Посчитать результаты'
            ],
            '{results}' => [
                'label' => 'Текст вердикта',
                'type' => 'string',
                'source' => 'Посчитать результаты'
            ],
            '{questionnaire}' => [
                'label' => 'Полная анкета пользователя',
                'type' => 'string',
                'source' => 'Сформировать анкету'
            ],
            '{cancellation_count}' => [
                'label' => 'Количество отмен',
                'type' => 'number',
                'source' => 'Проверить счетчики'
            ],
            '{reschedule_count}' => [
                'label' => 'Количество переносов',
                'type' => 'number',
                'source' => 'Проверить счетчики'
            ],
            '{ai_assessment}' => [
                'label' => 'Полная оценка ИИ (форматированная)',
                'type' => 'string',
                'source' => 'Оценить анкету с помощью ИИ'
            ],
            '{ai_overall_score}' => [
                'label' => 'ИИ: Общая оценка (число)',
                'type' => 'number',
                'source' => 'Оценить анкету с помощью ИИ'
            ],
            '{ai_verdict}' => [
                'label' => 'ИИ: Вердикт',
                'type' => 'string',
                'source' => 'Оценить анкету с помощью ИИ'
            ],
            '{ai_strengths}' => [
                'label' => 'ИИ: Сильные стороны',
                'type' => 'string',
                'source' => 'Оценить анкету с помощью ИИ'
            ],
            '{ai_weaknesses}' => [
                'label' => 'ИИ: Слабые стороны',
                'type' => 'string',
                'source' => 'Оценить анкету с помощью ИИ'
            ]
        ];
        
        $module_variables = [
            '{booking_status}' => [
                'label' => 'Статус записи',
                'type' => 'string',
                'source' => 'Модуль Расписание'
            ],
            '{booking_time_formatted}' => [
                'label' => 'Дата и время записи (для вывода)',
                'type' => 'string',
                'source' => 'Модуль Расписание'
            ],
            '{booking_date}' => [
                'label' => 'Дата записи (ГГГГ-ММ-ДД)',
                'type' => 'string',
                'source' => 'Модуль Расписание'
            ],
            '{booking_time_start}' => [
                'label' => 'Время начала (ЧЧ:ММ)',
                'type' => 'string',
                'source' => 'Модуль Расписание'
            ],
            '{booking_time_end}' => [
                'label' => 'Время окончания (ЧЧ:ММ)',
                'type' => 'string',
                'source' => 'Модуль Расписание'
            ]
        ];
        
        return [
            'Системные переменные' => $system_variables,
            'Переменные из действий' => $action_variables,
            'Переменные из модулей' => $module_variables
        ];
    }
    
    // ==========================================
    // WRITE - Variable Persistence
    // ==========================================
    
    /**
     * Set variables - Persists to DB and returns for context merge
     * 
     * Actions should call this and RETURN the result
     * 
     * @param array $variables Variables to set (without braces in keys)
     * @param string $chat_id User's chat ID
     * @param int $id_bot Bot ID
     * @param string $tag Tag for isolation
     * @return array Same variables (for botIndex to merge into runtime_context)
     */
    public static function set($variables, $chat_id, $id_bot, $tag)
    {
        if (empty($variables) || !is_array($variables)) {
            logEvent('VariableManager::set called with invalid variables', [
                'variables' => $variables
            ], 'WARNING');
            return [];
        }
        
        if (empty($tag)) $tag = 'default';
        
        // Read current scenario_variables
        $all_vars = self::readFromDB($chat_id, $id_bot);
        
        // Initialize tag if doesn't exist
        if (!isset($all_vars[$tag])) {
            $all_vars[$tag] = [];
        }
        
        // Merge new variables under tag
        foreach ($variables as $key => $value) {
            $all_vars[$tag][$key] = $value;
        }
        
        // Write back to DB
        self::writeToDB($chat_id, $id_bot, $all_vars);
        
        logEvent('VariableManager: Variables set', [
            'tag' => $tag,
            'count' => count($variables),
            'keys' => array_keys($variables)
        ]);
        
        // Return for botIndex to merge into runtime_context
        return $variables;
    }
    
    // ==========================================
    // READ - Variable Replacement
    // ==========================================
    
    /**
     * Replace variables in message text
     * 
     * Smart loading:
     * 1. Check context first (free, already in memory)
     * 2. Load from DB only if needed variables missing
     * 3. Return updated context (for possible routers downstream)
     * 
     * @param array $stepData Step containing 'message_text'
     * @param string $chat_id User's chat ID
     * @param array $context Runtime context (passed by reference, will be updated)
     * @param int $id_bot Bot ID
     * @param int $id_scenario Scenario ID
     * @return string Text with variables replaced
     */
    public static function replace($stepData, $chat_id, &$context, $id_bot = null, $id_scenario = null)
    {
        $text = isset($stepData['message_text']) ? $stepData['message_text'] : '';
        
        // Early exit: no variables
        if (strpos($text, '{') === false) {
            return $text;
        }
        
        // Get id_bot from context if not provided
        if ($id_bot === null) {
            $id_bot = isset($context['id_bot']) ? $context['id_bot'] : null;
        }
        
        // Extract variable keys from text
        preg_match_all('/\{([a-zA-Z_][a-zA-Z0-9_]*)\}/', $text, $matches);
        $needed_vars = $matches[0];  // ['{first_name}', '{total_score}']
        $needed_keys = $matches[1];  // ['first_name', 'total_score']
        
        if (empty($needed_keys)) {
            return $text;
        }
        
        // SHARED LOGIC: Ensure all needed vars are in context
        self::ensureVarsInContext($needed_keys, $context, $chat_id, $id_bot, $stepData);
        
        // Build replacements
        $replacements = [];
        foreach ($needed_vars as $i => $var) {
            $key = $needed_keys[$i];
            $replacements[$var] = isset($context[$key]) ? $context[$key] : '';
        }
        
        // Replace in text
        return str_replace(array_keys($replacements), array_values($replacements), $text);
    }
    
    /**
     * Ensure router has all variables it needs for condition evaluation
     * 
     * @param array $routerStepData Router step with conditions_json
     * @param array $context Current runtime context (passed by reference)
     * @param string $chat_id User's chat ID
     * @param int $id_bot Bot ID
     * @return array Updated context with all needed vars
     */
    public static function ensureRouterVars($routerStepData, &$context, $chat_id, $id_bot)
    {
        // Parse router conditions
        $conditions = json_decode($routerStepData['conditions_json'], true);
        if (!is_array($conditions)) {
            return $context;
        }
        
        // Extract variable keys from conditions
        $needed_keys = [];
        foreach ($conditions as $cond) {
            if (isset($cond['variable'])) {
                $needed_keys[] = trim($cond['variable'], '{}');
            }
        }
        
        if (empty($needed_keys)) {
            return $context;
        }
        
        // SHARED LOGIC: Ensure all needed vars are in context
        self::ensureVarsInContext($needed_keys, $context, $chat_id, $id_bot, $routerStepData);
        
        return $context;
    }
    
    // ==========================================
    // PRIVATE HELPERS
    // ==========================================
    
    /**
     * Read scenario_variables from database
     * 
     * @param string $chat_id User's chat ID
     * @param int $id_bot Bot ID
     * @param string|null $tag If provided, return only this tag's variables
     * @return array Parsed JSON or empty array
     */
    private static function readFromDB($chat_id, $id_bot, $tag = null)
    {
        global $objData;
        
        if (empty($chat_id) || empty($id_bot)) {
            return [];
        }
        
        $query = "SELECT scenario_variables 
                  FROM fsm_subscribers 
                  WHERE chat_id = :chat_id AND id_bot = :id_bot 
                  LIMIT 1";
        
        $result = $objData->Query($query, [
            'chat_id' => $chat_id,
            'id_bot' => $id_bot
        ], false, true);
        
        if (empty($result) || empty($result['scenario_variables'])) {
            return [];
        }
        
        $all_vars = json_decode($result['scenario_variables'], true);
        if (!is_array($all_vars)) {
            return [];
        }
        
        // Return only specific tag's variables if tag provided
        if ($tag !== null) {
            return isset($all_vars[$tag]) ? $all_vars[$tag] : [];
        }
        
        // Return all tags structure
        return $all_vars;
    }
    
    /**
     * Write scenario_variables to database
     * 
     * @param string $chat_id User's chat ID
     * @param int $id_bot Bot ID
     * @param array $all_vars Complete variable structure with all tags
     * @return bool Success
     */
    private static function writeToDB($chat_id, $id_bot, $all_vars)
    {
        global $objData;
        
        if (empty($chat_id) || empty($id_bot)) {
            return false;
        }
        
        $json = json_encode($all_vars, JSON_UNESCAPED_UNICODE);
        
        $query = "UPDATE fsm_subscribers 
                  SET scenario_variables = :vars 
                  WHERE chat_id = :chat_id AND id_bot = :id_bot";
        
        $objData->Query($query, [
            'vars' => $json,
            'chat_id' => $chat_id,
            'id_bot' => $id_bot
        ], 0, 0);
        
        return true;
    }

    /**
     * Ensure context has all needed variables
     * Loads from DB if any are missing
     * 
     * @param array $needed_keys Variable keys (without braces)
     * @param array $context Current context (passed by reference)
     * @param string $chat_id User's chat ID
     * @param int $id_bot Bot ID
     * @param array $stepData Step data for tag resolution
     * @return array Updated context
     */
    private static function ensureVarsInContext($needed_keys, &$context, $chat_id, $id_bot, $stepData)
    {
        global $objSubscribers, $objHistory;
        
        $system_var_keys = ['first_name', 'last_name', 'username', 'chat_id'];
        
        // === SYSTEM VARIABLES ===
        
        // Check if ANY system vars are missing
        $needs_system_vars = false;
        foreach ($needed_keys as $key) {
            if (in_array($key, $system_var_keys) && !isset($context[$key])) {
                $needs_system_vars = true;
                break;  // One missing = need to query
            }
        }
        
        // Query once, set all (no individual checks when setting)
        if ($needs_system_vars && $objSubscribers) {
            $subscriber_data = $objSubscribers->getSubscriberByChatAndBotId($chat_id, $id_bot);
            if (!empty($subscriber_data)) {
                $d = $subscriber_data[0];
                
                // Set ALL system vars (overwrite even if some existed)
                $context['first_name'] = $d['first_name'] ?? '';
                $context['last_name'] = $d['last_name'] ?? '';
                $context['username'] = $d['user_name'] ?? '';
                $context['chat_id'] = $chat_id;
                
                // Custom variables
                if (!empty($d['custom_variables'])) {
                    $custom_vars = json_decode($d['custom_variables'], true);
                    if (is_array($custom_vars)) {
                        foreach ($custom_vars as $key => $value) {
                            $context[$key] = $value;
                        }
                    }
                }
            }
        }
        
        // === SCENARIO VARIABLES ===
        
        // Check if ANY scenario vars are missing
        $need_db = false;
        foreach ($needed_keys as $key) {
            if (!in_array($key, $system_var_keys) && !isset($context[$key])) {
                $need_db = true;
                break;  // One missing = need to query
            }
        }
        
        // Load all for tag, merge all (no individual checks)
        if ($need_db && $objHistory) {
            $tag = $objHistory->resolveTag($stepData);
            $db_vars = self::readFromDB($chat_id, $id_bot, $tag);
            $context = array_merge($db_vars, $context);
        }
        
        return $context;
    }
}