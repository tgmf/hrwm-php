<?php
/**
 * BLOCK EXECUTOR - the one pipeline that moves a user through the FSM
 *
 * enter() takes one ExecutionContext and a start block and runs a chain of hops:
 *
 *   per hop:  budget check -> state check -> load block -> moveTo() -> process actions ->
 *             dispatch by block type (router / trigger / schedule / module / message)
 *   message:  render -> send (if there is content) -> after_send actions ->
 *             waiting block ? stop : next_state ? next hop : done
 *
 * Callers (botIndex, trigger_checker, bulk cron) differ only in the context they pass; the
 * executor never branches on who called it. State is written before actions (most actions run
 * before the message is sent); delivery is at-most-once and state is never rolled back.
 *
 * Statuses: see BlockResult.
 */

class BlockExecutor
{
    private $objFSM;
    private $objFSMstates;
    private $objSubscribers;
    private $objRenderer;
    private $objActionRunner;
    private $objResolver;
    private $objHistoryRecorder;
    private $objDispatcher;
    private $objScheduleModule;
    private $objBots;
    private $objVariableManager;
    private $objBookingService;

    /** @var float Process start (or construction, whichever is earlier) */
    private $started_at;

    public function __construct(
        $objFSM, $objFSMstates, $objSubscribers, $objRenderer, $objActionRunner, $objResolver,
        $objHistoryRecorder, $objDispatcher, $objScheduleModule, $objBots, $objVariableManager, $objBookingService = null
    ) {
        $this->objBookingService  = $objBookingService;
        $this->objFSM             = $objFSM;
        $this->objFSMstates       = $objFSMstates;
        $this->objSubscribers     = $objSubscribers;
        $this->objRenderer        = $objRenderer;
        $this->objActionRunner    = $objActionRunner;
        $this->objResolver        = $objResolver;
        $this->objHistoryRecorder = $objHistoryRecorder;
        $this->objDispatcher      = $objDispatcher;
        $this->objScheduleModule  = $objScheduleModule;
        $this->objBots            = $objBots;
        $this->objVariableManager = $objVariableManager;

        $now = microtime(true);
        $this->started_at = isset($_SERVER['REQUEST_TIME_FLOAT']) ? min((float)$_SERVER['REQUEST_TIME_FLOAT'], $now) : $now;
    }

    /**
     * True once 85% of max_execution_time (360 s if unlimited) has passed since the process
     * started. Checked at the start of every hop; cron callers use it to stop taking new
     * users or recipients.
     */
    public function budgetExceeded()
    {
        $max = (int)ini_get('max_execution_time');
        $max = $max > 0 ? $max : 360;
        return (microtime(true) - $this->started_at) > $max * 0.85;
    }

    /**
     * The variables every caller gets, however it got here (webhook, cron, a standalone resolution):
     * scenario settings as fallbacks, the caller's extras over them, identity keys always winning,
     * and {last_visit}. Idempotent; enter() and resolveTarget() both run it.
     */
    public function prepareContext(ExecutionContext $ctx)
    {
        $this->objVariableManager->setScenarioSettings($ctx->scenario_settings);
        $ctx->vars = array_merge($ctx->scenario_settings, $ctx->vars, [
            'chat_id'     => $ctx->chat_id,
            'id_bot'      => $ctx->id_bot,
            'id_scenario' => $ctx->id_scenario,
        ]);

        // Per-user system variables. The webhook sets them itself (last_visit: the value from before the current
        // update); everyone else reads them, whatever the block's tag. The executor then keeps current_state and
        // previous_state up to date hop by hop.
        if (!array_key_exists('last_visit', $ctx->vars)) {
            $ctx->vars['last_visit'] = (string)$this->objVariableManager->get($ctx->chat_id, $ctx->id_scenario, 'last_visit', 'default');
        }
        if (!array_key_exists('current_state', $ctx->vars)) {
            $ctx->vars['current_state'] = (string)$this->objFSM->readState($ctx->chat_id, $ctx->id_scenario); // where the user is now
        }
        if (!array_key_exists('previous_state', $ctx->vars)) {
            $ctx->vars['previous_state'] = (string)$this->objVariableManager->get($ctx->chat_id, $ctx->id_scenario, 'previous_state', 'default');
        }
        if (!array_key_exists('group_id', $ctx->vars)) {
            $ctx->vars['group_id'] = $this->objVariableManager->get($ctx->chat_id, $ctx->id_scenario, 'group_id', 'default');
        }

        // Who the user is: the webhook passes it from the update, every other entry reads it from the subscriber
        if (!array_key_exists('first_name', $ctx->vars) || !array_key_exists('last_name', $ctx->vars) || !array_key_exists('username', $ctx->vars)) {
            $subscriber = $this->objSubscribers->getSubscriberByChatAndBotId($ctx->chat_id, $ctx->id_bot);
            $subscriber = !empty($subscriber[0]) ? $subscriber[0] : [];
            foreach (['first_name' => 'first_name', 'last_name' => 'last_name', 'username' => 'user_name'] as $var => $column) {
                if (!array_key_exists($var, $ctx->vars)) {
                    $ctx->vars[$var] = (string)($subscriber[$column] ?? '');
                }
            }
        }
    }

    /** Resolves a target that may hold variables / expressions (see BlockRenderer::resolveTarget) */
    public function resolveTarget($target, array $block, ExecutionContext $ctx)
    {
        $this->objVariableManager->forgetCache($ctx->chat_id, $ctx->id_scenario);
        $this->prepareContext($ctx);
        $this->objVariableManager->loadBlockVars($ctx, $block);
        return $this->objRenderer->resolveTarget($target, $block, $ctx);
    }

    /**
     * @param ExecutionContext $ctx
     * @param string           $state_key Block to enter first
     * @return BlockResult
     */
    public function enter(ExecutionContext $ctx, $state_key)
    {
        $result = new BlockResult();

        // One DB read of the user's variables for the whole chain; set() keeps the in-memory copy current
        $this->objVariableManager->forgetCache($ctx->chat_id, $ctx->id_scenario);
        $this->prepareContext($ctx);

        // Banned users: nothing is moved or sent; the caller decides whether to tell them
        $subscriber = $this->objSubscribers->getSubscriberByChatAndBotId($ctx->chat_id, $ctx->id_bot);
        if (!empty($subscriber) && is_array($subscriber) && !empty($subscriber[0]['is_banned'])) {
            $result->status = BlockResult::BANNED;
            $result->vars   = $ctx->vars;
            return $result;
        }

        // Make sure the fsm_subscribers row exists (lazy-created, as everywhere else)
        $this->objFSM->getFsmSubscriber($ctx->chat_id, $ctx->id_scenario);

        $last_written = $ctx->expected_state;
        $first_hop    = true;
        $previous     = null;   // message block we advanced past; history is written once the next hop is entered
        $released     = false;
        $visited      = [];
        $key          = $state_key;

        while (true) {
            if ($this->budgetExceeded()) {
                logEvent('[BlockExecutor] Time budget exceeded', ['visited' => $visited, 'entry' => $ctx->entry], 'WARNING');
                $result->status = BlockResult::BUDGET_EXCEEDED;
                break;
            }

            // State check: stop if somebody else moved the user since we last looked
            $current = $this->objFSM->readState($ctx->chat_id, $ctx->id_scenario);
            if ($first_hop) {
                if ($ctx->expected_state !== null && $current !== $ctx->expected_state) {
                    $result->status = BlockResult::STOPPED_EXTERNALLY;
                    break;
                }
            } elseif ($current !== $last_written) {
                logEvent('[BlockExecutor] Chain stopped, user was moved externally', [
                    'chat_id' => $ctx->chat_id, 'expected' => $last_written, 'found' => $current
                ], 'INFO');
                $result->status = BlockResult::STOPPED_EXTERNALLY;
                break;
            }

            $block_arr = $this->objFSMstates->getCurrentStep($ctx->id_scenario, $key);
            if (empty($block_arr)) {
                logEvent('[BlockExecutor] Block not found', ['state_key' => $key, 'id_scenario' => $ctx->id_scenario], 'ERROR');
                $result->status = BlockResult::COMPLETED;
                break;
            }
            $block = $block_arr[0];

            // {previous_state}: where the user was before this hop (the state read above, not yet moved)
            $ctx->vars['previous_state'] = (string)$current;

            // Move the user (state before actions)
            $this->objFSM->moveTo(
                $ctx->chat_id,
                $ctx->id_scenario,
                $key,
                !empty($block['module_key']) ? $block['module_key'] : 'scenario',
                !empty($block['next_module_id']) ? $block['next_module_id'] : null,
                $ctx->relative_trigger_progress
            );
            $last_written = $key;
            $ctx->vars['current_state'] = $key; // {current_state}: the block being processed
            $first_hop    = false;
            $visited[]    = $key;
            $result->hops++;
            $result->final_state_key = $key;

            if ($previous !== null) {
                $this->objHistoryRecorder->recordPassed($previous, $ctx);
                $previous = null;
            }

            // The block's tag variables (booking defaults included), the same for every caller
            $this->objVariableManager->loadBlockVars($ctx, $block);

            $this->objActionRunner->run($block, 'process', $ctx);

            $type   = $block['type_text'] ?? null;
            $module = $block['module_key'] ?? null;

            if ($type === 'router') {
                $next = $this->objRenderer->resolveTarget($this->objResolver->resolve($block, $ctx), $block, $ctx);
                if (empty($next)) {
                    logEvent('Роутер не определил следующий шаг. Выполнение остановлено.', ['router_step_key' => $key], 'WARNING');
                    $result->status = BlockResult::COMPLETED;
                    break;
                }
                $key = $next;
                continue;
            }

            if ($type === 'trigger') {
                // A trigger is a pass-through in the executor; reminders are the cron's job
                $next = $this->objRenderer->resolveTarget($block['next_state'] ?? null, $block, $ctx);
                if (empty($next)) {
                    logEvent("Триггер является 'тупиковым' (нет пути по умолчанию). Выполнение остановлено.", ['trigger_step_key' => $key], 'WARNING');
                    $result->status = BlockResult::COMPLETED;
                    break;
                }
                $key = $next;
                continue;
            }

            if ($module === 'schedule') {
                $next = $this->showSchedule($block, $ctx, $result);
                if ($next !== null) {
                    $key = $next;
                    continue;
                }
                break; // status set by showSchedule()
            }

            if (in_array($module, ['bulkMessages', 'analytics', 'gamification'], true)) {
                logEvent('[BlockExecutor] Module block cannot be entered by a user', ['state_key' => $key, 'module_key' => $module], 'WARNING');
                $result->status = BlockResult::COMPLETED;
                break;
            }

            // ---- message block ----
            $msg  = $this->objRenderer->render($block, $ctx);
            $send = null;

            if ($msg['text'] !== '' || $msg['media_id'] !== null) {
                $send = $this->objDispatcher->sendStep(
                    $ctx->id_bot,
                    $ctx->token,
                    $ctx->chat_id,
                    ['media_id' => $msg['media_id']],
                    $msg['text'],
                    $msg['keyboard'],
                    $ctx->edit_message_id,
                    $ctx->priority,
                    true
                );
                $result->last_send = $send;

                if ($send->ok) {
                    if ($send->message_id !== null) {
                        $result->message_ids[]  = $send->message_id;
                        $ctx->edit_message_id   = $send->message_id; // the chain keeps writing into this message
                    }
                    // keepMessage: the message is final. No later hop edits it, and with tracking cleared
                    // neither a fresh send (replacePrevious) nor a button press on it replaces it
                    if (self::blockHasAction($block, 'keepMessage')) {
                        $ctx->edit_message_id = null;
                        $this->objDispatcher->forgetLastMessage($ctx->id_bot, $ctx->chat_id);
                    }
                    if ($ctx->release_connection && !$released && function_exists('fastcgi_finish_request')) {
                        fastcgi_finish_request();
                        $released = true;
                    }
                } elseif ($send->isPermanent()) {
                    logEvent('[BlockExecutor] Permanent delivery failure', [
                        'chat_id' => $ctx->chat_id, 'state_key' => $key, 'description' => $send->description
                    ], 'WARNING');
                    $result->status = BlockResult::FAILED;
                    break; // after_send actions are skipped
                } else {
                    logEvent('[BlockExecutor] Message was not delivered, continuing', [
                        'chat_id' => $ctx->chat_id, 'state_key' => $key, 'description' => $send->description,
                        'full_response' => $send->raw
                    ], 'ERROR');
                }
            }

            // after_send also runs for blocks without content (they only carry actions)
            $this->objActionRunner->run($block, 'after_send', $ctx, $send !== null ? $send->message_id : null);

            if ($this->isWaitingBlock($block)) {
                $result->status = BlockResult::WAITING;
                break;
            }

            $next = $this->objRenderer->resolveTarget($block['next_state'] ?? null, $block, $ctx);
            if (!empty($next)) {
                $previous = $block;
                $key      = $next;
                continue;
            }

            $result->status = BlockResult::COMPLETED;
            break;
        }

        // Persist {current_state} and {previous_state} (the block the user ended on and the one before it)
        // in the default tag, so they are available at rest: button targets, validation, {default:current_state}
        if ($result->hops > 0) {
            $this->objVariableManager->set($ctx->chat_id, $ctx->id_scenario, [
                'current_state'  => $ctx->vars['current_state'],
                'previous_state' => $ctx->vars['previous_state'],
            ], 'default');
        }

        $result->vars = $ctx->vars;
        return $result;
    }

    /**
     * The booking screen of a schedule block with the block's own texts and button labels, variables replaced as
     * in a message block. The text is HTML: send it with parse_mode=HTML. The caller sets the module's timezone first.
     *
     * @param string|null $notice Key of the message to show above the text: 'slot_taken_text' or 'pick_slot_text'.
     *                            Without free slots only 'slot_taken_text' is shown (there is nothing to pick)
     * @return array See ScheduleModule::getScheduleInterface()
     */
    public function getScheduleInterface(array $block, ExecutionContext $ctx, $nav_key, $target_date = null, $show_back = false, $notice = null)
    {
        $texts = $this->scheduleTexts($block);
        if ($notice !== null) {
            $texts['text'] = $texts[$notice] . "\n\n" . $texts['text'];
        }
        if ($notice === 'slot_taken_text') {
            $texts['no_slots_text'] = $texts[$notice] . "\n\n" . $texts['no_slots_text'];
        }

        $ui = $this->objScheduleModule->getScheduleInterface(
            $block['next_module_id'] ?? null, $block['state_key'] ?? null, $nav_key, $target_date, $show_back, $texts
        );
        $msg = $this->renderSchedule($ui['text'], $ui['keyboard_json'], $block, $ctx);
        $ui['text']          = $msg['text'];
        $ui['keyboard_json'] = $msg['keyboard'];

        return $ui;
    }

    /** The message for a booking made in a block whose «Успешная запись» output is not connected (HTML) */
    public function getBookedText(array $block, ExecutionContext $ctx)
    {
        return $this->renderSchedule($this->scheduleTexts($block)['booked_text'], null, $block, $ctx)['text'];
    }

    /** ScheduleModule::DEFAULT_TEXTS with the block's own non-empty texts over them */
    private function scheduleTexts(array $block)
    {
        $params = !empty($block['params_json']) ? json_decode($block['params_json'], true) : [];
        $texts  = ScheduleModule::DEFAULT_TEXTS;
        foreach ($texts as $key => $default) {
            if (trim($params[$key] ?? '') !== '') {
                $texts[$key] = $params[$key];
            }
        }
        return $texts;
    }

    /** @return array See BlockRenderer::render() */
    private function renderSchedule($text, $keyboard, array $block, ExecutionContext $ctx)
    {
        $this->prepareContext($ctx);
        $this->objVariableManager->loadBlockVars($ctx, $block);
        return $this->objRenderer->render(array_merge($block, [
            'message_text'  => $text,
            'keyboard_json' => $keyboard !== null ? json_encode($keyboard) : null,
        ]), $ctx);
    }

    /**
     * Shows the schedule module's UI for a schedule block.
     *
     * @return string|null A state key to continue with (no free slots and a pin target is set),
     *                     or null when the chain ends here ($result->status is set)
     */
    private function showSchedule(array $block, ExecutionContext $ctx, BlockResult $result)
    {
        if (empty($block['next_module_id'])) {
            logEvent('[BlockExecutor] Schedule block without a schedule', ['state_key' => $block['state_key'] ?? null], 'WARNING');
            $result->status = BlockResult::COMPLETED;
            return null;
        }

        $this->objScheduleModule->setBotTimezone(TimezoneHelper::getBotTimezoneFromBotId($ctx->id_bot, $this->objBots));

        $nav_key = 'Sc:' . $ctx->id_scenario . ':' . ($this->objRenderer->resolveTarget($block['next_state'] ?? null, $block, $ctx) ?? '');
        $show_back = $this->objBookingService !== null && $this->objBookingService->backButtonVisible($block, $ctx->chat_id, $ctx->id_scenario);
        $ui = $this->getScheduleInterface($block, $ctx, $nav_key, null, $show_back);

        if (!empty($ui['no_slots'])) {
            $pins = !empty($block['params_json']) ? json_decode($block['params_json'], true) : [];
            $no_slots = is_array($pins) ? $this->objRenderer->resolveTarget($pins['no_slots_target'] ?? null, $block, $ctx) : null;
            if (!empty($no_slots)) {
                return $no_slots;
            }
        }

        // A media message cannot be edited into text: sendText() with the user slot deletes it and sends the
        // calendar as a new message
        if ($ctx->edit_message_id !== null && !$this->objDispatcher->lastMessageHasMedia($ctx->id_bot, $ctx->chat_id)) {
            $send = $this->objDispatcher->editText(
                $ctx->id_bot, $ctx->token, $ctx->chat_id, $ctx->edit_message_id,
                $ui['text'], $ui['keyboard_json'], ['parse_mode' => 'HTML'], $ctx->priority, true
            );
        } else {
            $send = $this->objDispatcher->sendText(
                $ctx->id_bot, $ctx->token, $ctx->chat_id,
                $ui['text'], $ui['keyboard_json'], ['parse_mode' => 'HTML'], $ctx->priority, true
            );
        }
        $result->last_send = $send;

        if ($send->ok) {
            if ($send->message_id !== null) {
                $result->message_ids[] = $send->message_id;
                $ctx->edit_message_id  = $send->message_id;
            }
        } elseif ($send->isPermanent()) {
            $result->status = BlockResult::FAILED;
            return null;
        } else {
            logEvent('[BlockExecutor] Schedule UI was not delivered', [
                'chat_id' => $ctx->chat_id, 'description' => $send->description
            ], 'ERROR');
        }

        $result->status = BlockResult::WAITING;
        return null;
    }

    /**
     * A message block waits for the user when it has buttons, a validate action, or a
     * saveUserAnswer / saveDialogQuestion / forwardUserMessage action.
     */
    private function isWaitingBlock(array $block)
    {
        if (!empty($block['keyboard_json'])) {
            $kb = json_decode($block['keyboard_json'], true);
            if (!empty($kb['inline_keyboard'][0])) {
                return true;
            }
        }

        $actions = !empty($block['actions_json']) ? json_decode($block['actions_json'], true) : [];
        if (is_array($actions)) {
            foreach ($actions as $action) {
                $function = $action['function'] ?? '';
                if (($action['hook'] ?? '') === 'validate' || $function === 'saveUserAnswer' || $function === 'saveDialogQuestion' || $function === 'forwardUserMessage') {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Whether the block's actions_json holds an action with this function name (any hook).
     *
     * @param array  $block    Block row (fsm_states)
     * @param string $function Action function name, e.g. 'keepMessage'
     * @return bool
     */
    public static function blockHasAction(array $block, $function)
    {
        $actions = !empty($block['actions_json']) ? json_decode($block['actions_json'], true) : [];
        if (!is_array($actions)) {
            return false;
        }
        foreach ($actions as $action) {
            if (is_array($action) && ($action['function'] ?? '') === $function) {
                return true;
            }
        }
        return false;
    }
}
