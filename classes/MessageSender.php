<?php
/**
 * MESSAGE SENDER - Reusable FSM Block Message Delivery
 * 
 * Purpose: Centralize logic for sending FSM block messages with full processing
 * Used by:
 *   - cron_bulk_messaging.php
 *   - trigger_checker.php (future refactor)
 *   - botIndex.php (future refactor)
 * 
 * Benefits:
 *   - Consistent message sending across platform
 *   - Handles actions, variables, keyboards, history
 *   - Reduces code duplication
 */

class MessageSender extends Base
{
    /** Error returned by sendFsmBlockMessage() when no rate slot could be claimed before the deadline. */
    const ERR_RATE_LIMIT = 'rate_limit_deadline_exceeded';

    /**
     * Send FSM block message to user with complete processing pipeline
     * 
     * This method replicates the full FSM block execution:
     * 1. Execute block actions (skip validate, execute after_send after message sent)
     * 2. Replace variables in message text and keyboard
     * 3. Update user's FSM state
     * 4. Send message via Telegram API
     * 5. Save to fsm_states_history if configured
     * 
     * @param array $params Configuration array with keys:
     *   - chat_id (string): Telegram chat ID
     *   - id_bot (int): Bot ID
     *   - id_scenario (int): Scenario ID
     *   - target_step_key (string): FSM state key to send
     *   - token (string): Telegram bot token
     *   - context (array): Variables for replacement
     *   - priority (int): Priority for rate limiting (1=highest, 5=lowest)
     *   - objData (Data): Database object
     *   - objFSM (FSM): FSM state manager
     *   - objFSMstates (FSM_states): FSM state definitions
     *   - objTGbot (TGbot): Telegram API wrapper
     *   - objVariableManager (VariableManager): Variable replacement
     *   - objSubscribers (Subscribers): Subscriber data
     *   - objHistory (History): History tracking
     *   - objBots (Bots): Bot management
     *   - objScheduleModule (ScheduleModule): Schedule module
     * 
     * @return array Result with keys:
     *   - success (bool): True if sent successfully
     *   - message_id (int|null): Telegram message ID if success
     *   - error (string|null): Error message if failed
     */
    public function sendFsmBlockMessage($params)
    {
        // Extract all parameters
        extract($params);

        // Push scenario settings into VariableManager for correct cross-tag fallback
        if (!empty($params['scenario_settings'])) {
            $objVariableManager->setScenarioSettings($params['scenario_settings']);
        }

        // TODO: Add router resolution here — if the target step is a router block, follow its conditions
        // to the actual message step before executing (see resolveRouterForTrigger in trigger_checker.php
        // for the logic to port). This will allow all callers to pass a step key without pre-resolving.
        
        // Priority controls rate slot retry aggressiveness:
        // 1 = botIndex (webhook, real-time user interaction — retries fastest)
        // 3 = trigger_checker (cron, slight delay acceptable)
        // 5 = bulk/reporters (background, delay fully acceptable — default)
        $priority = $params['priority'] ?? 5;

        // ====================================================================
        // STEP 1: GET TARGET BLOCK DEFINITION
        // ====================================================================
        $step_data_array = $objFSMstates->getCurrentStep(
            $id_scenario,
            $target_step_key
        );
        
        if (empty($step_data_array)) {
            return [
                'success' => false,
                'message_id' => null,
                'error' => 'Target block not found: ' . $target_step_key
            ];
        }
        
        $step = $step_data_array[0];
        
        // ====================================================================
        // STEP 2: FIRST PASS - EXECUTE ACTIONS (SKIP validate AND after_send)
        // ====================================================================
        $actions = !empty($step['actions_json'])
            ? json_decode($step['actions_json'], true)
            : [];
        
        $after_send_actions = [];
        $longestActionDuration = 0;
        
        if (!empty($actions)) {
            require_once __DIR__ . '/ActionHandler.php';
            $actionHandler = new ActionHandler(
                $objData,
                $objHistory,
                $objTGbot,
                $token,
                $objBots,
                $objVariableManager,
                $objScheduleModule
            );
            
            foreach ($actions as $action) {
                $hook = $action['hook'] ?? 'process';
                
                // Skip validate (only for botIndex on user input)
                if ($hook === 'validate') {
                    continue;
                }
                
                // Save after_send actions for later
                if ($hook === 'after_send') {
                    $after_send_actions[] = $action;
                    continue;
                }
                
                // Execute all other actions now
                $functionName = $action['function'] ?? null;
                
                if ($functionName && method_exists($actionHandler, $functionName)) {
                    $startTime = microtime(true);

                    $params_for_action = [
                        'chat_id' => $chat_id,
                        'id_bot' => $id_bot,
                        'id_scenario' => $id_scenario,
                        'stepData' => $step,
                        'params' => $action['params'] ?? [],
                        'context' => $context
                    ];
                    
                    $resultFromAction = $actionHandler->{$functionName}($params_for_action);
                    
                    $duration = microtime(true) - $startTime;
                    $longestActionDuration = max($longestActionDuration, $duration);
                    
                    // Merge action results into context
                    if (is_array($resultFromAction)) {
                        $context = array_merge($context, $resultFromAction);
                    }
                    
                    // Refresh DB connection after long-running actions (e.g., AI API calls)
                    if ($duration > 10) {
                        if (function_exists('logEvent')) {
                            logEvent('[MessageSender] Refreshing DB connection after long action', [
                                'action' => $functionName,
                                'duration' => $duration
                            ]);
                        }
                        try {
                            $objData->pdo = $objData->getFreshConnection();
                        } catch (Exception $e) {
                            if (function_exists('logEvent')) {
                                logEvent('[MessageSender] DB refresh error: ' . $e->getMessage(), [], 'ERROR');
                            }
                        }
                    }
                }
            }
        }
        
        // ====================================================================
        // STEP 3: REPLACE VARIABLES IN MESSAGE TEXT
        // ====================================================================
        $message_replaced = $objVariableManager->replaceVarsInText(
            $step,
            $chat_id,
            $context,
            $objSubscribers,
            $objHistory
        );
        
        // ====================================================================
        // STEP 4: BUILD KEYBOARD WITH VARIABLE REPLACEMENT
        // ====================================================================
        $keyboard_array = !empty($step['keyboard_json'])
            ? json_decode($step['keyboard_json'], true)
            : ['inline_keyboard' => []];

        if (!empty($keyboard_array['inline_keyboard'])) {
            foreach ($keyboard_array['inline_keyboard'] as &$row) {
                foreach ($row as &$btn) {
                    unset($btn['points']); // internal, resolved on click
                    if (strpos($btn['text'], '{') !== false) {
                        $btn['text'] = $objVariableManager->replaceVarsInText(
                            array_merge($step, ['message_text' => $btn['text']]),
                            $chat_id, $context, $objSubscribers, $objHistory
                        );
                    }
                }
            }
            unset($row, $btn);
        }
        
        // ====================================================================
        // STEP 5: UPDATE USER'S FSM STATE
        // ====================================================================

        $objFSM->setFsmSubscriber(
            $chat_id,
            $id_scenario,
            $target_step_key,
            $step['module_key'] ?? 'scenario',  // from block definition, fallback to 'scenario'
            $step['next_module_id'] ?? null,
            null            // next_step (from block definition)
        );

        // ====================================================================
        // STEP 6: CLAIM RATE SLOT
        // ====================================================================
        // All senders — botIndex, trigger_checker, bulk, reporters — go through
        // this check before every Telegram API call. MariaDB enforces the limit
        // atomically across concurrent PHP processes via INSERT ... SELECT WHERE COUNT < 29.
        // Higher priority callers retry more aggressively (shorter usleep between attempts).

        // A block with no text and no media is never sent (Telegram would reject it).
        // Actions, history and the rest of the pipeline still run; message_id stays null.
        $has_content = (string)$message_replaced !== '' || !empty($step['media_id']);
        $message_id  = null;

        if ($has_content) {
            if (!$this->claimRateSlot($id_bot, $objData, $priority)) {
                logEvent('[MessageSender] Rate limit: deadline exceeded, aborting send', [
                    'id_bot'   => $id_bot,
                    'chat_id'  => $chat_id,
                    'priority' => $priority
                ], 'ERROR');
                return [
                    'success'    => false,
                    'message_id' => null,
                    'error'      => self::ERR_RATE_LIMIT
                ];
            }
            $this->cleanRateLog($id_bot, $objData);
        
            // ====================================================================
            // STEP 7: SEND MESSAGE VIA TELEGRAM API
            // ====================================================================

            $sent_message = $objTGbot->sendStepMessage(
                $objData,
                $token,
                $chat_id,
                $id_bot,
                $step,  // Contains media_id if attached
                $message_replaced,
                $keyboard_array,
                false,  // never callback in bulk messaging
                null    // no previous message to edit
            );
        
            // Check if send was successful
            if (!$sent_message || !isset($sent_message['result']['message_id'])) {
                // Log the actual error from Telegram for debugging
                $error_message = 'Unknown error';
                if (isset($sent_message['description'])) {
                    $error_message = $sent_message['description'];
                } elseif (isset($sent_message['error_code'])) {
                    $error_message = 'Error code: ' . $sent_message['error_code'];
                }

                return [
                    'success' => false,
                    'message_id' => null,
                    'error' => $error_message . ' | Full response: ' . json_encode($sent_message)
                ];
            }
        
            $message_id = $sent_message['result']['message_id'];
        }

        // Release HTTP connection — Telegram has its confirmation, rest runs in background
        // if (function_exists('fastcgi_finish_request')) {
        //     fastcgi_finish_request();
        // }
        
        // ====================================================================
        // STEP 8: SECOND PASS - EXECUTE after_send ACTIONS
        // ====================================================================
        if (!empty($after_send_actions) && isset($actionHandler)) {
            foreach ($after_send_actions as $action) {
                $functionName = $action['function'] ?? null;
                
                if ($functionName && method_exists($actionHandler, $functionName)) {
                    $startTime = microtime(true);

                    $params_for_action = [
                        'chat_id' => $chat_id,
                        'id_bot' => $id_bot,
                        'id_scenario' => $id_scenario,
                        'stepData' => $step,
                        'params' => $action['params'] ?? [],
                        'context' => $context,
                        'sent_message_id' => $message_id
                    ];
                    
                    $resultFromAction = $actionHandler->{$functionName}($params_for_action);
                    
                    $duration = microtime(true) - $startTime;
                    $longestActionDuration = max($longestActionDuration, $duration);
                    
                    // Merge action results into context
                    if (is_array($resultFromAction)) {
                        $context = array_merge($context, $resultFromAction);
                    }
                    
                    // Refresh DB connection after long-running actions
                    if ($duration > 10) {
                        if (function_exists('logEvent')) {
                            logEvent('[MessageSender] Refreshing DB connection after long after_send action', [
                                'action' => $functionName,
                                'duration' => $duration
                            ]);
                        }
                        try {
                            $objData->pdo = $objData->getFreshConnection();
                        } catch (Exception $e) {
                            if (function_exists('logEvent')) {
                                logEvent('[MessageSender] DB refresh error: ' . $e->getMessage(), [], 'ERROR');
                            }
                        }
                    }
                }
            }
        }
        
        // ====================================================================
        // STEP 9: SAVE TO HISTORY IF CONFIGURED
        // ====================================================================
        // Check scenario settings
        $save_all_steps = !empty($context['save_all_steps_to_history']) ? 1 : 0;
        if (!$save_all_steps) {
            // The setting lives in scenarios.settings JSON; use the passed-in settings when available
            $settings_for_history = !empty($scenario_settings) ? $scenario_settings : [];
            if (empty($settings_for_history)) {
                $sql_scenario_setting = 'SELECT settings FROM scenarios WHERE id_scenario = :id_scenario LIMIT 1';
                $settings_row = $objData->Query($sql_scenario_setting, ['id_scenario' => $id_scenario], 0, 1);
                $settings_for_history = json_decode($settings_row['settings'] ?? '', true) ?: [];
            }
            $save_all_steps = !empty($settings_for_history['save_all_steps_to_history']) ? 1 : 0;
        }
        // Check if block has saveUserAnswer action
        $has_save_answer = array_filter($actions, function($a) {
            return ($a['function'] ?? '') === 'saveUserAnswer';
        });
        
        // Save if globally enabled OR if block explicitly saves answers
        if ($save_all_steps || !empty($has_save_answer)) {
            $fsmSubscriber = $objFSM->getFsmSubscriber($chat_id, $id_scenario);
            
            $historyData = $objHistory->buildHistoryData(
                null,  // no callback_data (bulk message, not button click)
                null,  // no user_input_text (bulk message, not user response)
                $step,
                $fsmSubscriber,
                $context['id_user'] ?? null,
                $id_scenario
            );
            
            $objHistory->saveFsmStep($historyData);
        }
        
        // ====================================================================
        // STEP 10: LAST MESSAGE ID TRACKING
        // ====================================================================
        // Written by TGbot::sendStepMessage() itself — not repeated here.

        // ====================================================================
        // SUCCESS!
        // ====================================================================
        return [
            'success' => true,
            'message_id' => $message_id,
            'error' => null
        ];
    }

    /**
     * Atomically claim a send slot in the shared per-bot rate log.
     *
     * Uses a single INSERT ... SELECT WHERE COUNT < 29 statement — MariaDB
     * executes this as one atomic operation, so concurrent PHP processes
     * cannot both claim the same slot. If the bot has already sent 29 messages
     * in the last second, the INSERT inserts nothing and rowCount() returns 0.
     *
     * Blocks until a slot is available, sleeping between retries based on priority:
     *   priority 1 (botIndex)   → 10ms per retry — retries fastest, user is waiting
     *   priority 3 (triggers)   → 30ms per retry — slight delay acceptable
     *   priority 5 (bulk, etc.) → 50ms per retry — background, delay fully acceptable
     *
     * Returns false only if 85% of max_execution_time is consumed waiting — this
     * leaves insufficient time for the actual send pipeline to complete safely.
     * This scenario almost certainly indicates a bot_rate_log cleanup bug rather
     * than genuine sustained load at current scale. Check 'current_rate' in the
     * ERROR log entry to distinguish: ~29 = real load, ~0 = cleanup bug.
     *
     * On false return, callers should:
     *   - cron callers (triggers, bulk): skip and let next cron run retry naturally —
     *     recipient/trigger state is unchanged so nothing is lost
     *   - botIndex: log and send best-effort — message may be lost in this edge case
     *
     * @param int  $id_bot   Bot ID to claim slot for
     * @param Data $objData  Database object
     * @param int  $priority Caller priority (1=highest, 5=lowest)
     * @return bool True if slot claimed, false if deadline exceeded
     */
    public function claimRateSlot($id_bot, $objData, $priority = 5)
    {
        $sleep_map = [1 => 10000, 3 => 30000, 5 => 50000];
        $sleep     = $sleep_map[$priority] ?? 50000;

        $max_execution = (int)ini_get('max_execution_time');
        $max_execution = $max_execution > 0 ? $max_execution : 360;
        $deadline      = microtime(true) + ($max_execution * 0.85);

        while (microtime(true) < $deadline) {
            $result = $objData->Query(
                'INSERT INTO bot_rate_log (id_bot, sent_at)
                SELECT :id_bot, NOW(3) FROM DUAL
                WHERE (
                    SELECT COUNT(*) FROM bot_rate_log
                    WHERE id_bot = :id_bot2
                    AND sent_at > NOW(3) - INTERVAL 1 SECOND
                ) < 29',
                ['id_bot' => $id_bot, 'id_bot2' => $id_bot],
                0, 0
            );

            if ($result > 0) {
                return true;
            }

            usleep($sleep);
        }

        logEvent('[MessageSender] claimRateSlot: deadline exceeded, message will be dropped', [
            'id_bot'       => $id_bot,
            'priority'     => $priority,
            'current_rate' => $this->getCurrentRate($id_bot, $objData),
            'max_execution' => $max_execution,
            'deadline_sec' => round($max_execution * 0.85)
        ], 'ERROR');

        return false;
    }

    /**
     * Returns the number of sends logged for the given bot in the last second.
     * Used diagnostically when claimRateSlot hits its deadline — ~29 indicates
     * real sustained load, ~0 indicates a bot_rate_log cleanup bug.
     *
     * @param int  $id_bot  Bot ID to check
     * @param Data $objData Database object
     * @return int Current send rate (0-29+)
     */
    private function getCurrentRate($id_bot, $objData)
    {
        $result = $objData->Query(
            'SELECT COUNT(*) as cnt FROM bot_rate_log
            WHERE id_bot = :id_bot
            AND sent_at > NOW(3) - INTERVAL 1 SECOND',
            ['id_bot' => $id_bot],
            1, 0
        );
        return $result['cnt'] ?? 0;
    }

    /**
     * Delete bot_rate_log rows older than 2 seconds for the given bot.
     *
     * Called lazily after every successful slot claim — no dedicated cron needed.
     * Rows outside the 1-second COUNT window do not affect rate limiting correctness,
     * but accumulate over time and slow down the COUNT query without cleanup.
     * The 2-second threshold gives a small buffer beyond the 1-second window.
     *
     * @param int  $id_bot  Bot ID to clean up
     * @param Data $objData Database object
     */
    public function cleanRateLog($id_bot, $objData)
    {
        $objData->Query(
            'DELETE FROM bot_rate_log
             WHERE id_bot = :id_bot
             AND sent_at < NOW(3) - INTERVAL 2 SECOND',
            ['id_bot' => $id_bot],
            0, 0
        );
    }
}