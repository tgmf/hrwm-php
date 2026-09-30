<?php
/**
 * ActionHandler.php
 *
 * Обрабатывает действия, опираясь на номер попытки (num_try).
 * Все методы готовы к последовательному вызову из вебхука.
 * Этот файл содержит всю бизнес-логику, отделенную от маршрутизации.
 */

class ActionHandler
{
    // --- Свойства класса ---
    private $objData;
    private $objHistory;
    private $objTGbot;
    private $token;
    private $objScheduleModule;
    private $objBots;
    private $objVariableManager;

    // Константа для стикера...
    const DELETION_EFFECT_STICKER_ID = "CAACAgIAAxkBAAEXeKxoWwABPwOH_Wyu9suaFmEN8KpbKlAAAvkCAAK1cdoG5JltyvDLcgg2BA";

    /**
     * Конструктор класса.
     * Принимает все необходимые зависимости.
     */
    public function __construct($objData, $objHistory, $objTGbot, $token, $objBots, $objVariableManager, $objScheduleModule)
    {
        $this->objData = $objData;
        $this->objHistory = $objHistory;
        $this->objTGbot = $objTGbot;
        $this->token = $token;
        $this->objBots = $objBots;
        $this->objVariableManager = $objVariableManager;
        $this->objScheduleModule = $objScheduleModule;
    }

    // ===================================================================
    // --- ДЕЙСТВИЯ, СПЕЦИФИЧНЫЕ ДЛЯ РОУТЕРОВ (Обогащают "рюкзак") ---
    // ===================================================================

    /**
     * Проверяет статус записи для конкретного расписания.
     * ID расписания должен быть передан в параметрах действия.
    */
    public function injectBookingStatus($params_for_action)
    {
        $chat_id = $params_for_action['chat_id'];
        $schedule_id = (int)($params_for_action['params']['schedule_id'] ?? null);

        if (empty($chat_id) || empty($schedule_id)) {
            return ['booking_status' => 'none'];
        }

        $id_scenario = $params_for_action['id_scenario'] ?? null;
        $stepData = $params_for_action['stepData'] ?? null;
        $tag = $this->objHistory->resolveTag($stepData);

        $current_booking = $this->objScheduleModule->getUserBooking($chat_id, $schedule_id, $tag);
        
        $contextToInject = [];

        if (!empty($current_booking)) {
            $contextToInject['booking_status'] = 'active';
        
            // Get bot timezone for this schedule
            $bot_timezone = TimezoneHelper::getBotTimezoneFromScheduleId($schedule_id, $this->objData);

            // Convert UTC times from DB to bot timezone for display
            $startTime_dt = TimezoneHelper::convertToBotTimezone($current_booking['slot_time_start'], $bot_timezone);
            $endTime_dt = TimezoneHelper::convertToBotTimezone($current_booking['slot_time_end'], $bot_timezone);

            if ($startTime_dt && $endTime_dt) {
                $contextToInject['booking_time_formatted'] = $startTime_dt->format('d.m.Y в H:i');
                $contextToInject['booking_date'] = $startTime_dt->format('Y-m-d');
                $contextToInject['booking_time_start'] = $startTime_dt->format('H:i');
                $contextToInject['booking_time_end'] = $endTime_dt->format('H:i');
            } else {
                // Fallback if timezone conversion fails - use bot timezone if available, otherwise UTC
                logEvent('Timezone conversion failed, using fallback', [
                    'bot_timezone' => $bot_timezone ?? 'UTC',
                    'startTime_dt' => $startTime_dt,
                    'endTime_dt' => $endTime_dt
                ], 'WARNING');
                
                if (!empty($bot_timezone)) {
                    try {
                        $tz = new DateTimeZone($bot_timezone);
                        $start_dt = new DateTime($current_booking['slot_time_start'], new DateTimeZone('UTC'));
                        $end_dt = new DateTime($current_booking['slot_time_end'], new DateTimeZone('UTC'));
                        $start_dt->setTimezone($tz);
                        $end_dt->setTimezone($tz);
                        
                        $contextToInject['booking_time_formatted'] = $start_dt->format('d.m.Y в H:i');
                        $contextToInject['booking_date'] = $start_dt->format('Y-m-d');
                        $contextToInject['booking_time_start'] = $start_dt->format('H:i');
                        $contextToInject['booking_time_end'] = $end_dt->format('H:i');
                    } catch (Exception $e) {
                        // If all else fails, use UTC
                        $startTime = strtotime($current_booking['slot_time_start']);
                        $endTime = strtotime($current_booking['slot_time_end']);
                        $contextToInject['booking_time_formatted'] = gmdate('d.m.Y в H:i', $startTime);
                        $contextToInject['booking_date'] = gmdate('Y-m-d', $startTime);
                        $contextToInject['booking_time_start'] = gmdate('H:i', $startTime);
                        $contextToInject['booking_time_end'] = gmdate('H:i', $endTime);
                    }
                } else {
                    // No timezone available, use UTC
                    $startTime = strtotime($current_booking['slot_time_start']);
                    $endTime = strtotime($current_booking['slot_time_end']);
                    $contextToInject['booking_time_formatted'] = gmdate('d.m.Y в H:i', $startTime);
                    $contextToInject['booking_date'] = gmdate('Y-m-d', $startTime);
                    $contextToInject['booking_time_start'] = gmdate('H:i', $startTime);
                    $contextToInject['booking_time_end'] = gmdate('H:i', $endTime);
                }
            }
        
            logEvent('Booking status injected', [
                'schedule_id' => $schedule_id,
                'tag' => $tag,
                'booking_id' => $current_booking['booking_id']
            ]);
        } else {
            $contextToInject['booking_status'] = 'none';
        
            logEvent('No booking found', [
                'schedule_id' => $schedule_id,
                'tag' => $tag
            ]);
        }

        $contextToInject = $this->objVariableManager->set(
            $chat_id,
            $id_scenario,
            $contextToInject,
            $tag
        );

        return $contextToInject;
    }

    /**
     * Initializes booking counters in scenario_variables if not already set.
     * Use as a process action on steps where cancellation_count / reschedule_count
     * need to be available in context before any cancel/reschedule has occurred.
     *
     * Does NOT overwrite existing values — safe to call at any point in the flow.
     */
    public function injectUserCounters($params_for_action)
    {
        $chat_id = $params_for_action['chat_id'];
        $id_scenario  = $params_for_action['id_scenario'];
        $stepData = $params_for_action['stepData'] ?? null;
        $tag      = $this->objHistory->resolveTag($stepData);

        if (empty($chat_id) || empty($id_scenario)) return [];

        // Read current values — return 0 if not set
        $cancellation_count = (int)$this->objVariableManager->get($chat_id, $id_scenario, 'cancellation_count', $tag);
        $reschedule_count   = (int)$this->objVariableManager->get($chat_id, $id_scenario, 'reschedule_count', $tag);

        // Only write if not already present (avoid overwriting real counts with 0)
        $vars = [];
        if ($cancellation_count === 0) $vars['cancellation_count'] = 0;
        if ($reschedule_count === 0)   $vars['reschedule_count']   = 0;

        if (!empty($vars)) {
            return $this->objVariableManager->set($chat_id, $id_scenario, $vars, $tag) ?: [];
        }

        return [
            'cancellation_count' => $cancellation_count,
            'reschedule_count'   => $reschedule_count
        ];
    }

    // ===================================================================
    // --- Публичные методы ---
    // ===================================================================
    
    /**
     * Отменяет бронь и увеличивает счетчик.
     */
    public function cancelBookingAction($params_for_action)
    {
        log_to_file("[ActionHandler] Executing cancelBookingAction...");

        $chat_id = $params_for_action['chat_id'];
        $id_scenario = $params_for_action['id_scenario'];
        $schedule_id = (int)($params_for_action['params']['schedule_id'] ?? null);

        if (empty($chat_id) || empty($id_scenario) || empty($schedule_id)) {
             log_to_file("[cancelBookingAction] EXITING: Missing one of required IDs.");
            return false;
        }

        $stepData = $params_for_action['stepData'] ?? null;
        $tag = $this->objHistory->resolveTag($stepData);

        $current_booking = $this->objScheduleModule->getUserBooking($chat_id, $schedule_id, $tag);

        if (!empty($current_booking) && isset($current_booking['booking_id'])) {
            if ($this->objScheduleModule->cancelBooking($current_booking['booking_id'])) {
                // Increment cancellation counter in scenario variables
                $cancellation_count = (int)($this->objVariableManager->get($chat_id, $id_scenario, 'cancellation_count', $tag) ?? 0);

                $cleanup_vars = [
                    'booking_status'         => 'none',

                        'cancellation_count'     => $cancellation_count + 1,
                        'booking_slot_id'        => '',
                        'booking_datetime'      => '',
                        'booking_start_time' => '',
                        'booking_end_time'     => '',
                        'booking_time_formatted' => '',
                        'booking_date'           => '',
                        'booking_time_start'     => '',
                        'booking_time_end'       => ''
                ];

                // Cancel pending triggers for this user's scenario
                $this->objData->Query(
                    'UPDATE trigger_queue SET status = \'cancelled\'
                    WHERE chat_id = :chat_id AND id_scenario = :id_scenario AND trigger_block_tag = :tag AND status = \'pending\'',
                    ['chat_id' => $chat_id, 'id_scenario' => $id_scenario, 'tag' => $tag]
                );

                $saved_vars = $this->objVariableManager->set($chat_id, $id_scenario, $cleanup_vars, $tag);
                
                log_to_file('[cancelBookingAction] Booking cancelled successfully. Deleted: ' . 
                    'schedule_id — ' . $schedule_id .
                    'tag — ' . $tag .
                    'booking_id — ' . $current_booking['booking_id']);
                
                return $saved_vars ?: [];
            }
        }
    
        log_to_file('[cancelBookingAction] No active booking found to cancel');
        return false;
    }

    /**
     * Cancels current booking to allow rebooking, increments reschedule counter.
     * Counter stored in scenario_variables under resolved tag.
     *
     * Note: does not cancel trigger_queue — user is expected to rebook immediately,
     * triggers will be reset on new booking creation.
     *
     * @param array $params_for_action
     * @return array|false Merged context vars on success, false if no active booking
     */
    public function rescheduleBookingAction($params_for_action)
    {
        $chat_id     = $params_for_action['chat_id'];
        $id_scenario = $params_for_action['id_scenario']; // now using scenario ID
        $schedule_id = (int)($params_for_action['params']['schedule_id'] ?? null);

        if (empty($chat_id) || empty($id_scenario) || empty($schedule_id)) {
            log_to_file('[rescheduleBookingAction] EXITING: Missing required IDs.');
            return false;
        }

        $stepData = $params_for_action['stepData'] ?? null;
        $tag      = $this->objHistory->resolveTag($stepData);

        $current_booking = $this->objScheduleModule->getUserBooking($chat_id, $schedule_id, $tag);

        if (!empty($current_booking) && isset($current_booking['booking_id'])) {
            if ($this->objScheduleModule->cancelBooking($current_booking['booking_id'])) {

                // Increment reschedule counter in scenario variables
                $reschedule_count = (int)($this->objVariableManager->get($chat_id, $id_scenario, 'reschedule_count', $tag) ?? 0);

                $cleanup_vars = [
                    'booking_status'  => 'none',
                    'reschedule_count' => $reschedule_count + 1
                    // Old booking times intentionally kept for reference — overwritten on new booking
                ];

                $saved_vars = $this->objVariableManager->set($chat_id, $id_scenario, $cleanup_vars, $tag);

                log_to_file('[rescheduleBookingAction] Booking cancelled for reschedule.'
                    . ' schedule_id=' . $schedule_id
                    . ' tag=' . $tag
                    . ' booking_id=' . $current_booking['booking_id']
                );

                return $saved_vars ?: [];
            }
        }

        log_to_file('[rescheduleBookingAction] No active booking found');
        return false;
    }

    // ===================================================================
    // --- УПРАВЛЯЮЩИЕ ДЕЙСТВИЯ (Управляют состоянием попытки) ---
    // ===================================================================

    /**
     * Increments the attempt counter for a specific tag associated with a chat session.
     * 
     * This method tracks user attempts per tag by maintaining both a global attempt counter
     * (current_try) for backward compatibility and a tag-specific counter system 
     * (current_try_with_tag) stored as JSON in the database.
     * 
     * @param array $params_for_action An associative array containing:
     *                     - 'chat_id' (string|int): The unique identifier for the chat session
     *                     - 'id_bot' (string|int): The unique identifier for the bot
     *                     - 'stepData' (mixed, optional): Data used to resolve which tag to increment
     * 
     * @return array|false Returns an array with updated context variables on success, false if required parameters are missing
     * 
     * @throws PDOException If database operations fail
     * 
     * @example
     * $params_for_action = [
     *     'chat_id' => '12345',
     *     'id_bot' => '67890',
     *     'stepData' => ['step' => 'login', 'action' => 'validate']
     * ];
     * $result = $actionHandler->incrementAttemptCounter($params_for_action);
     * 
     * @since 1.0.0
     */
    public function incrementAttemptCounter($params_for_action)
    {
        $chat_id = $params_for_action['chat_id'];
        $id_scenario = $params_for_action['id_scenario'];
        if (empty($chat_id) || empty($id_scenario)) {
            logEvent('incrementAttemptCounter failed: Missing chat_id or id_scenario', $params_for_action, 'ERROR');
            return false;
        }

        // Use helper to determine which tag to increment
        $stepData = $params_for_action['stepData'] ?? null;
        $tag_to_increment = $this->objHistory->resolveTag($stepData);

        // TODO instead of using current_try_with_tag, consider refactoring to use scenario_variables table for better scalability
        // Get current tag counters from database
        $result = $this->objData->Query(
            'SELECT current_try_with_tag FROM fsm_subscribers WHERE chat_id = ? AND id_scenario = ?',
            [$chat_id, $id_scenario],
            false
        );

        $tag_counters = [];
        if (!empty($result['current_try_with_tag'])) {
            $tag_counters = json_decode($result['current_try_with_tag'], true);
            if (!is_array($tag_counters)) {
                $tag_counters = [];
            }
        }

        // Increment the counter for this tag
        if (!isset($tag_counters[$tag_to_increment])) {
            $tag_counters[$tag_to_increment] = 1;
        } else {
            $tag_counters[$tag_to_increment] = (int)$tag_counters[$tag_to_increment] + 1;
        }

        // Update both current_try (for backward compatibility) and current_try_with_tag
        $this->objData->Query(
            "UPDATE fsm_subscribers
            SET current_try = IFNULL(current_try, 0) + 1,
                current_try_with_tag = ?
            WHERE chat_id = ? AND id_scenario = ?",
            array(
                json_encode($tag_counters, JSON_UNESCAPED_UNICODE),
                $chat_id,
                $id_scenario
            )
        );

        // Save attempt count to scenario_variables (tag-specific)
        $context_to_inject = $this->objVariableManager->set($chat_id, $id_scenario, ['attempt_count' => $tag_counters[$tag_to_increment]], $tag_to_increment);

        return $context_to_inject;
    }
    
    public function endAttempt($params)
    {
        return true;
    }

    /**
     * Sets application_passed = true for the resolved (or explicit) tag.
     */
    public function applicationPassed($params_for_action)
    {
        $chat_id  = $params_for_action['chat_id'];
        $id_scenario   = $params_for_action['id_scenario'];
        $stepData = $params_for_action['stepData'] ?? null;
        $explicit_tag = !empty($params_for_action['params']['tag']) ? trim($params_for_action['params']['tag']) : null;
        $tag = $explicit_tag ?: $this->objHistory->resolveTag($stepData);
        return $this->objVariableManager->set($chat_id, $id_scenario, ['application_passed' => true], $tag);
    }

    /**
     * Sets application_passed = false for the resolved (or explicit) tag.
     */
    public function applicationFailed($params_for_action)
    {
        $chat_id  = $params_for_action['chat_id'];
        $id_scenario   = $params_for_action['id_scenario'];
        $stepData = $params_for_action['stepData'] ?? null;
        $explicit_tag = !empty($params_for_action['params']['tag']) ? trim($params_for_action['params']['tag']) : null;
        $tag = $explicit_tag ?: $this->objHistory->resolveTag($stepData);
        return $this->objVariableManager->set($chat_id, $id_scenario, ['application_passed' => false], $tag);
    }

    // ===================================================================
    // --- ОСНОВНЫЕ ДЕЙСТВИЯ (Выполняют работу) ---
    // ===================================================================
    
    public function saveUserAnswer($params_for_action)
    {
        if (empty($params_for_action['historyData'])) {
            return false;
        }
        return $this->objHistory->saveFsmStep($params_for_action['historyData']);
    }

    public function banTGUser($params_for_action) {
        $chat_id = $params_for_action['chat_id'];
        $id_bot = $params_for_action['id_bot'];
        log_to_file("[Action: forbidScenario] Fired for chat_id: {$chat_id}, id_bot: {$id_bot}");

        $sql = "UPDATE subscribers SET is_banned = 1 WHERE chat_id = ? AND id_bot = ?";
        $rowCount = $this->objData->Query($sql, [$chat_id, $id_bot]);
        return $rowCount > 0;
    }

    public function calculateAndShowResults($params_for_action)
    {
        $chat_id = $params_for_action['chat_id'];
        $id_scenario = $params_for_action['id_scenario'];
        $stepData = $params_for_action['stepData'];

        $bot_info = $this->objData->Query(
            "SELECT id_bot FROM scenarios WHERE id_scenario = ? LIMIT 1",
            array($id_scenario),
            false
        );
        if (!$bot_info) { return array('text' => 'Ошибка: бот не найден', 'score' => 0); }
        $id_bot = $bot_info['id_bot'];

        // Get total score for current step's tag
        $totalScore = $this->objHistory->getTotalScoreForTry($chat_id, $id_scenario, $stepData);

        $verdicts = $params_for_action['params']['verdicts'] ?? [];
        
        $final_text = "Ваш результат: " . $totalScore . " баллов.";

        if (!empty($verdicts) && is_array($verdicts)) {
            usort($verdicts, function($a, $b) { return (int)$b['from'] - (int)$a['from']; });
            foreach ($verdicts as $verdict) {
                if (isset($verdict['from']) && $totalScore >= (int)$verdict['from']) {
                    $final_text = $verdict['text']; break; 
                }
            }
        }
        
        // Save results to scenario_variables (tag-specific)
        $tag = $this->objHistory->resolveTag($stepData);
        
        // Set variables in DB and get return value
        $vars_to_set = [
            'total_score' => $totalScore,
            'results' => trim($final_text)
        ];
        
        $saved_vars = $this->objVariableManager->set($chat_id, $id_scenario, $vars_to_set, $tag);
        
        // IMPORTANT: Return the variables so botIndex can merge into context
        return $saved_vars;
    }

    public function generateAndShowQuestionnaire($params_for_action)
    {
        // --- ПРОВЕРКА И ИНИЦИАЛИЗАЦИЯ ---
        
        if (empty($params_for_action['chat_id']) || empty($params_for_action['id_scenario']) || empty($params_for_action['id_bot'])) {
            log_to_file("[generateAndShowQuestionnaire] EXIT - Missing required IDs.");
            return array('questionnaire' => 'Ошибка: не удалось получить ID для генерации анкеты.');
        }
        
        $chat_id = $params_for_action['chat_id'];
        $id_scenario = $params_for_action['id_scenario'];
        $id_bot = $params_for_action['id_bot'];
        $stepData = $params_for_action['stepData'] ?? null;
        $bot_timezone = TimezoneHelper::getBotTimezoneFromBotId($id_bot, $this->objBots);
        $tag = $this->objHistory->resolveTag($stepData);
        
        // Extract and process action params (handles variables and tags in params)
        $context = $params_for_action['context'] ?? [];
        $action_params = $params_for_action['params'] ?? [];
        $processed_params = $this->processActionParams($action_params, $context);
        
        // Check if we need to save to Google Sheets
        $save_to_sheets = !empty($processed_params['save_to_sheets']) && $processed_params['save_to_sheets'] === true;
        
        // Only get Google credentials if needed
        $google_credentials = null;
        $spreadsheet_id = null;
        $sheet_id = null;
        
        if ($save_to_sheets) {
            $google_credentials = $context['google_credentials'] ?? null;
            $spreadsheet_id = $this->extractSpreadsheetId($processed_params['sheets_spreadsheet_id'] ?? '');
            $sheet_id = $processed_params['sheets_sheet_id'] ?? '';
            
            // Validate that we have required Google settings
            if (empty($google_credentials) || empty($spreadsheet_id)) {
                log_to_file("[generateAndShowQuestionnaire] WARNING - Save to sheets enabled but missing credentials or spreadsheet ID");
                $save_to_sheets = false; // Disable if missing required data
            }
        }

        $resolved = $this->objHistory->resolveTagAndAttempt($chat_id, $id_scenario, $stepData, $tag);
        $last_try_number = $resolved['attempt'];

        if ($last_try_number === null || $last_try_number === 0) {
            log_to_file("[generateAndShowQuestionnaire] EXIT - No tries found for this user in this scenario with tag '{$tag}'.");
            return array('questionnaire' => 'Анкета еще не заполнена.');
        }

        // --- ПОЛУЧЕНИЕ AI ASSESSMENT DATA (only if saving to sheets) ---
        $ai_assessment_data = [];
        $ai_vars = [];
        
        if ($save_to_sheets) {
            $ai_assessment_data = $this->objHistory->getAIAssessmentForTry($chat_id, $id_scenario, $stepData, false);
            
            // Prepare AI vars for later merging (don't save yet - will save together with questionnaire)
            $ai_vars = [
                'ai_overall_score' => $ai_assessment_data['ai_overall_score'] ?? 0,
                'ai_verdict' => $ai_assessment_data['ai_verdict'] ?? '',
                'ai_strengths' => $ai_assessment_data['ai_strengths'] ?? '',
                'ai_weaknesses' => $ai_assessment_data['ai_weaknesses'] ?? ''
            ];
        }

        // --- ПОЛУЧЕНИЕ ИСТОРИИ ОТВЕТОВ ---
        // получаем первые ответы нажатия без повторов даже если такие были
        // NOTE: primary_tag is virtual - extract from block_tags JSON or use 'default'
        $sql = "
            SELECT t1.*
            FROM fsm_states_history t1
            INNER JOIN (
                SELECT state_key, MIN(id) as min_id
                FROM fsm_states_history
                WHERE chat_id = :chat_id 
                  AND id_scenario = :id_scenario 
                  AND num_try = :num_try
                  AND is_answer = 1
                  AND (
                    (block_tags IS NOT NULL AND JSON_UNQUOTE(JSON_EXTRACT(block_tags, '$[0]')) = :primary_tag)
                    OR (block_tags IS NULL AND :primary_tag = 'default')
                  )
                GROUP BY state_key
            ) t2 ON t1.state_key = t2.state_key AND t1.id = t2.min_id
            ORDER BY t1.id ASC
        ";
 
        $history_records = $this->objData->Query(
            $sql,
            array(
                ':chat_id' => $chat_id,
                ':id_scenario' => $id_scenario,
                ':num_try' => $last_try_number,
                ':primary_tag' => $tag
            )
        );

        // --- ПОЛУЧЕНИЕ ДАННЫХ ПОДПИСЧИКА ---
        $subscriber_data = $this->objData->Query(
            "SELECT user_name, first_name FROM subscribers WHERE chat_id = ? AND id_bot = ? LIMIT 1",
            array($chat_id, $id_bot),
            false
        );

        $sql_booking = "
            SELECT ss.slot_time_start 
            FROM schedule_bookings as sb
            JOIN schedule_slots as ss ON sb.id_slot = ss.id
            JOIN schedules as sc ON ss.id_schedule = sc.id
            WHERE sb.chat_id = ? AND sb.status = 'active'
            AND sc.id_scenario = ?
            ORDER BY sb.id DESC 
            LIMIT 1
        ";
        $booking_data = $this->objData->Query($sql_booking, array($chat_id, $id_scenario), false);

        // --- СБОРКА ТЕКСТА АНКЕТЫ ---
        $questionnaire_parts = array();
        $questions_and_answers = array();
        $special_fields = array();
        $totalScore = $this->objHistory->getTotalScoreForTry($chat_id, $id_scenario, $stepData);

        // Spreadsheet data structure (only build if needed)
        $sheet_questions = [];

        // ✅ Process booking data for interview datetime display
        $formatted_booking_time = '';
        if (!empty($booking_data) && !empty($booking_data['slot_time_start'])) {
            // Has booking - show the datetime
            $booking_dt = new DateTime($booking_data['slot_time_start'], new DateTimeZone('UTC'));
            $booking_dt->setTimezone(new DateTimeZone($bot_timezone));
            $formatted_booking_time = $booking_dt->format('d.m.Y в H:i');
        } else {
            // No booking - will indicate failure status later
        }

        if (!empty($history_records)) {
            $question_number = 1;

            foreach ($history_records as $record) {
                $full_block_text = $record['text_info_block'];
                $question_start_pos = strpos($full_block_text, '<b>');
                
                if ($question_start_pos !== false) {
                    $question_part_with_html = substr($full_block_text, $question_start_pos);
                } else {
                    $question_part_with_html = $full_block_text;
                }
                
                $raw_question_text = strip_tags($question_part_with_html);
                $first_option_pos = -1;
                if (preg_match('/(\s1[\.\)])/', $raw_question_text, $matches, PREG_OFFSET_CAPTURE)) {
                    $first_option_pos = $matches[0][1];
                }
                $clean_question = ($first_option_pos !== -1) ? trim(substr($raw_question_text, 0, $first_option_pos)) : trim($raw_question_text);
                $final_answer = trim($record['text_answer']);
                
                $score_for_answer = (int)$record['score'];
            
                // Get AI data for this specific question (only if saving to sheets)
                $ai_score = null;
                $ai_comment = null;
                
                // TODO: use create column headers for questions in spreadsheet and use them robustly when questions are deleted or reordered 
                if ($save_to_sheets) {
                    $state_key = $record['state_key'];
                    if (isset($ai_assessment_data['questions'][$state_key])) {
                        $ai_score = $ai_assessment_data['questions'][$state_key]['score'] ?? null;
                        $ai_comment = $ai_assessment_data['questions'][$state_key]['comment'] ?? null;
                    }
                }
                    
                if (preg_match('/фио|фамилию|имя|отчество/iu', $clean_question)) {
                    $special_fields['ФИО'] = $final_answer;
                } elseif (preg_match('/телефон|номер/iu', $clean_question)) {
                    $special_fields['Телефон'] = $final_answer;
                } elseif (preg_match('/email|почта|e-mail/iu', $clean_question)) {
                    $special_fields['Email'] = $final_answer;
                } else {
                    if (!empty($clean_question)) {
                        $score_display = " <b>(Баллы: " . $score_for_answer . ")</b>";
                        if ($score_for_answer < 0) {
                            $score_display = " ❌" . $score_display;
                        }
                        $questions_and_answers[] = "<b>" . htmlspecialchars($clean_question) . "</b>\n" 
                                                . "Ответ: " . htmlspecialchars($final_answer) 
                                                . $score_display;
                    
                        // Add to spreadsheet bundle only if saving to sheets
                        if ($save_to_sheets) {
                            $sheet_questions[] = array(
                                'number' => $question_number,
                                'state_key' => $record['state_key'],
                                'question' => $clean_question,
                                'answer' => $final_answer,
                                'score' => $score_for_answer,
                                'ai_score' => $ai_score,
                                'ai_comment' => $ai_comment
                            );
                        }
                        $question_number++;
                    }
                }
            }
        }
        
        // --- ФОРМИРОВАНИЕ ИТОГОВОГО ТЕКСТА ---
        $questionnaire_parts[] = "<b>📝 Анкета кандидата</b>";
        $questionnaire_parts[] = "<b>Итого баллов:</b> " . $totalScore;

        if (isset($special_fields['ФИО'])) $questionnaire_parts[] = "<b>ФИО:</b> " . htmlspecialchars($special_fields['ФИО']);
        if (isset($special_fields['Телефон'])) $questionnaire_parts[] = "<b>Телефон:</b> " . htmlspecialchars($special_fields['Телефон']);
        if (isset($special_fields['Email'])) $questionnaire_parts[] = "<b>Email:</b> " . htmlspecialchars($special_fields['Email']);
        if (!empty($subscriber_data['first_name'])) $questionnaire_parts[] = "<b>Имя в ТГ:</b> " . htmlspecialchars($subscriber_data['first_name']);
        if (!empty($booking_data) && isset($booking_data['slot_time_start'])) {
            $booking_dt = TimezoneHelper::convertToBotTimezone($booking_data['slot_time_start'], $bot_timezone);
            $formatted_booking_time = $booking_dt ? $booking_dt->format('d.m.Y в H:i') : date('d.m.Y в H:i', strtotime($booking_data['slot_time_start']));
            $questionnaire_parts[] = "📌 <b>Дата и время собеседования:</b> " . htmlspecialchars($formatted_booking_time);
        } else {
            // ✅ Show failure status in questionnaire text too
            // $questionnaire_parts[] = "📌 <b>Статус:</b> Не прошел отбор";
        }

        if (!empty($subscriber_data['user_name'])) $questionnaire_parts[] = "<b>НикНейм в ТГ:</b> @" . htmlspecialchars($subscriber_data['user_name']);
        
        $questionnaire_parts[] = "<b>chat_id:</b> " . $chat_id;
        $now = new DateTime('now', new DateTimeZone($bot_timezone));
        $questionnaire_parts[] = "<b>Дата заполнения:</b> " . $now->format('d.m.Y H:i');
        
        if (!empty($questions_and_answers)) {
            $questionnaire_parts[] = "";
            $questionnaire_parts[] = "<b>Ответы на вопросы:</b>";
            $questionnaire_parts[] = "";
            $questionnaire_parts[] = implode("\n\n", $questions_and_answers);
        }

        $final_text = implode("\n", $questionnaire_parts);
        
        // Prepare questionnaire variables
        $vars_to_set = [
            'questionnaire' => $final_text,
            'total_score' => $totalScore
        ];
        
        // Merge AI variables ONLY if they were actually loaded (save_to_sheets enabled)
        if ($save_to_sheets && !empty($ai_assessment_data)) {
            $vars_to_set = array_merge($vars_to_set, $ai_vars);
        }
        
        // Save all variables together to scenario_variables
        $saved_vars = $this->objVariableManager->set($chat_id, $id_scenario, $vars_to_set, $tag);

        // BUILD COMPLETE SPREADSHEET BUNDLE (only if saving to sheets)
        try{
            if ($save_to_sheets) {
                $fields = array(
                    'submission_date' => $now->format('d.m.Y H:i:s'),
                    'chat_id' => $chat_id,
                    'telegram_first_name' => $subscriber_data['first_name'] ?? '',
                    'telegram_username' => !empty($subscriber_data['user_name']) ? '@' . $subscriber_data['user_name'] : '',
                    'fio' => $special_fields['ФИО'] ?? '',
                    'phone' => $special_fields['Телефон'] ?? '',
                    'email' => $special_fields['Email'] ?? '',
                    'interview_datetime' => $formatted_booking_time ?? '',
                    'total_score' => $totalScore ?? 0,
                    'ai_overall_score' => $ai_vars['ai_overall_score'],
                    'ai_verdict' => $ai_vars['ai_verdict'],
                    'ai_strengths' => $ai_vars['ai_strengths'],
                    'ai_weaknesses' => $ai_vars['ai_weaknesses']
                );
                
                foreach ($sheet_questions as $q) {
                    $fields['q_' . $q['state_key'] . '_key']     = $q['state_key'];
                    $fields['q_' . $q['state_key'] . '_question'] = $q['question'];
                    $fields['q_' . $q['state_key'] . '_answer']   = $q['answer'];
                    $fields['q_' . $q['state_key'] . '_score']    = $q['score'];
                    $fields['q_' . $q['state_key'] . '_ai_score'] = $q['ai_score'] ?? '';
                    $fields['q_' . $q['state_key'] . '_ai_comment'] = $q['ai_comment'] ?? '';
                }

                $row = $this->buildSheetRow($fields, $chat_id);

                $this->appendSheetRow($google_credentials, $spreadsheet_id, $sheet_id, $row);            
            }

        } catch (Exception $e) {
            log_to_file('[generateAndShowQuestionnaire] ERROR saving to Google Sheets: ' . $e->getMessage());
        }
        // IMPORTANT: Return the variables so botIndex can merge into context
        return $saved_vars;
    }

    /**
     * Sends a notification message to one or more destinations.
     *
     * Destinations are resolved via ReportingHelper::parseDestinations() and support:
     * - Plain chat IDs: "-100123456" or "123456" (private chat)
     * - Chat + thread pairs: "-100123456:42"
     * - Variables: "{destinations}" or "{destinations}:42"
     *
     * Long messages are automatically split into chunks with continuation indicators.
     *
     * @param array $params_for_action {
     *     @type array  $params   {
     *         @type string|array $destinations  Comma-separated destination string or array.
     *                                           Supports {variable} substitution.
     *         @type string       $message_template  Message text. Supports {variable} substitution.
     *     }
     *     @type array  $context   Variable context for substitution.
     *     @type array  $stepData  Current FSM step data for tag resolution.
     * }
     * @return bool True on success, false if destinations or context missing.
     */
    public function notifyAdmins($params_for_action)
    {
        if (empty($params_for_action['params']['destinations']) || empty($params_for_action['context'])) {
            log_to_file("[notifyAdmins] EXITING: 'destinations' is missing or context is missing.");
            return false;
        }

        $context = $params_for_action['context'];
        $stepData = $params_for_action['stepData'] ?? null;

        // Resolve all variables in params (destinations string, message_template, etc.)
        $processed_params = $this->processActionParams($params_for_action['params'], $context, $stepData);

        // destinations may come as array from JSON storage or as comma-separated string
        $destinations_raw = $processed_params['destinations'];
        if (is_array($destinations_raw)) {
            $destinations_raw = implode(',', $destinations_raw);
        }

        // Parse into [['chat_id' => ..., 'thread_id' => ...], ...] pairs
        $destinations = ReportingHelper::parseDestinations($destinations_raw);

        if (empty($destinations)) {
            log_to_file("[notifyAdmins] EXITING: no valid destinations after parsing.");
            return false;
        }

        $message_to_send = $processed_params['message_template'] ?? '';

        // Split long messages into chunks to stay within Telegram's 4096 char limit.
        // Reserve space for chunk headers and continuation indicators.
        $telegram_limit = 4000;
        $reserved_space = 150;
        $effective_chunk_size = $telegram_limit - $reserved_space;

        if (strlen($message_to_send) <= $telegram_limit) {
            $message_chunks = [$message_to_send];
        } else {
            $message_chunks = $this->splitMessageIntoChunks($message_to_send, $effective_chunk_size);
        }

        $is_multipart = count($message_chunks) > 1;

        foreach ($destinations as $dest) {
            $send_options = ['parse_mode' => 'HTML'];

            // Attach thread_id if destination includes one (forum supergroups)
            if (!empty($dest['thread_id'])) {
                $send_options['message_thread_id'] = (int)$dest['thread_id'];
            }

            foreach ($message_chunks as $chunk_index => $chunk) {
                $chunk_header = '';
                $chunk_footer = '';

                // Add part indicators for multi-chunk messages
                if ($is_multipart) {
                    $chunk_header = "📄 Часть " . ($chunk_index + 1) . "/" . count($message_chunks);
                    if ($chunk_index > 0) {
                        $chunk_header .= "\n<i>⬅️ Продолжение...</i>";
                    }
                    $chunk_header .= "\n\n";

                    if ($chunk_index < count($message_chunks) - 1) {
                        $chunk_footer = "\n\n<i>➡️ Продолжение в следующем сообщении...</i>";
                    }
                }

                $this->objTGbot->sendMessage(
                    $this->token,
                    $dest['chat_id'],
                    $chunk_header . $chunk . $chunk_footer,
                    null,
                    $send_options
                );

                // Brief pause between chunks to avoid Telegram rate limiting
                if ($is_multipart && $chunk_index < count($message_chunks) - 1) {
                    usleep(500000); // 0.5s
                }
            }
        }

        return true;
    }

    /**
     * Assess questionnaire using AI
     * Sends user answers to AI and expects structured JSON response
     */
    public function assessQuestionnaireWithAi($params_for_action)
    {
        $chat_id = $params_for_action['chat_id'];
        $id_scenario = $params_for_action['id_scenario'];
        $stepData = $params_for_action['stepData'] ?? null;
        $action_params = $params_for_action['params'] ?? [];

        try {
            // Send typing action to Telegram to indicate processing
            $this->objTGbot->sendChatAction($this->token, $chat_id, 'typing');
                        
            // Get user's answers from history
            $userAnswers = $this->getUserAnswers($chat_id, $id_scenario, true, $stepData);            
            if (empty($userAnswers)) {
                log_to_file('[ActionHandler] assessQuestionnaireWithAi: EARLY EXIT - No user answers found.');
                return ['ai_assessment_error' => 'No answers to assess'];
            }
            
            // Get num_try from the first answer record
            $num_try = isset($userAnswers[0]['num_try']) ? (int)$userAnswers[0]['num_try'] : null;
            $primary_tag = isset($userAnswers[0]['primary_tag']) ? $userAnswers[0]['primary_tag'] : 'default';
            
            // Build prompt with user answers
            $completePrompt = $this->buildAIPrompt($userAnswers);
            
            // Resolve variables in system prompt
            $resolved_params = $this->processActionParams(
                ['system_prompt' => $action_params['system_prompt'] ?? ''],
                $params_for_action['context'] ?? [],
                $stepData
            );

            // Call AI based on model selection
            log_to_file('[ActionHandler] assessQuestionnaireWithAi: Calling AI model...');
            $aiResult = $this->callAIModel(
                array_merge($params_for_action, ['params' => array_merge($action_params, $resolved_params)]),
                $completePrompt
            );
            
            if (!$aiResult['success']) {
                log_to_file('[ActionHandler] assessQuestionnaireWithAi: EARLY EXIT - AI call failed: ' . $aiResult['error']);
                return ['ai_assessment_error' => $aiResult['error']];
            }
            
            // Parse JSON response with validation
            $assessmentData = $this->parseAIResponse($aiResult['response']);
            
            if ($assessmentData === null) {
                log_to_file('[ActionHandler] assessQuestionnaireWithAi: EARLY EXIT - Failed to parse AI response as JSON.');
                log_to_file('[ActionHandler] assessQuestionnaireWithAi: Raw response (first 500 chars): ' . substr($aiResult['response'] ?? '', 0, 500));
                return ['ai_assessment_error' => 'Invalid AI response format'];
            }
        
            // Validate JSON structure
            if (!isset($assessmentData['overall_score']) || !isset($assessmentData['questions'])) {
                log_to_file('[ActionHandler] assessQuestionnaireWithAi: EARLY EXIT - JSON missing required fields.');
                log_to_file('[ActionHandler] assessQuestionnaireWithAi: Available keys: ' . implode(', ', array_keys($assessmentData)));
                return ['ai_assessment_error' => 'AI response missing required data'];
            }

            // Run AI-generation detection if enabled
            $aiGenData        = [];
            $detect_ai_gen    = !empty($action_params['detect_ai_generated']);

            if ($detect_ai_gen) {
                // Space out the two back-to-back Gemini calls so they don't stack in the same capacity window
                sleep(15);

                log_to_file('[ActionHandler] assessQuestionnaireWithAi: Running AI-generation detection...');
                $aiGenData = $this->detectAiGeneratedAnswers($userAnswers, $params_for_action);
                log_to_file('[ActionHandler] assessQuestionnaireWithAi: Detection complete, overall_probability=' . $aiGenData['overall_probability']);
            }
            
            // Save assessment to database
            $this->saveAIAssessment($chat_id, $id_scenario, $num_try, $primary_tag, $assessmentData,
                $detect_ai_gen ? $aiGenData['overall_probability'] : null,
                $detect_ai_gen ? $aiGenData['per_question'] : null);
            
            // Update history records with AI scores
            $this->updateHistoryWithAIScores($assessmentData, $userAnswers, $aiGenData);
            
            // Flatten data for easy variable access in scenarios
            $flattenedData = $this->objHistory->flattenAssessmentData($assessmentData);
            
            // Save flattened AI assessment data to scenario_variables
            $tag = $this->objHistory->resolveTag($stepData);
            
            $this->objData->pdo = $this->objData->getFreshConnection();
            $vars_to_set = array_merge(
                ['ai_assessment_success' => true],
                $detect_ai_gen ? ['ai_probability' => $aiGenData['overall_probability']] : [],
                $flattenedData
            );
                        
            $saved_vars = $this->objVariableManager->set($chat_id, $id_scenario, $vars_to_set, $tag);
                        
            // IMPORTANT: Return the variables so botIndex can merge into context
            return $saved_vars;
            
        } catch (Exception $e) {
            log_to_file('[ActionHandler] assessQuestionnaireWithAi: EXCEPTION CAUGHT - ' . $e->getMessage());
            log_to_file('[ActionHandler] assessQuestionnaireWithAi: Exception trace: ' . $e->getTraceAsString());
            return ['ai_assessment_error' => 'System error: ' . $e->getMessage()];
        }
    }

    /**
     * Set Variables action - Store user-specific variables
     * 
     * Saves variables to fsm_subscribers.scenario_variables under tag scope
     * These override scenario settings for this specific user
     * 
     * @param array $params_for_action Action parameters
     * @return array Saved variables (for context merge)
     */
    public function setVariables($params_for_action)
    {
        $chat_id = $params_for_action['chat_id'];
        $id_scenario = $params_for_action['id_scenario'];
        $stepData = $params_for_action['stepData'] ?? null;
        $variables = $params_for_action['params']['variables'] ?? [];
        $context = $params_for_action['context'] ?? [];
        
        if (empty($variables) || !is_array($variables)) {
            logEvent('[setVariables] No variables provided', [
                'chat_id' => $chat_id,
                'id_scenario' => $id_scenario
            ], 'WARNING');
            return [];
        }
    
        // Get default tag from block (used for variables without explicit tag)
        $block_tag = $this->objHistory->resolveTag($stepData);
    
        // Group variables by tag
        $vars_by_tag = [];
        
        // Process variable values (support {variable} interpolation in values)
        $processed_vars = [];
        foreach ($variables as $key => $value) {
            // Support {variable} interpolation in keys: "score{attempt}" → "score2"
            if (strpos($key, '{') !== false) {
                $key = $this->objVariableManager->replaceVarsInText(
                    ['message_text' => $key],
                    $chat_id,
                    $context,
                    null,
                    $this->objHistory
                );
            }

            // Parse key for tag:variable syntax
            if (strpos($key, ':') !== false) {
                // Explicit tag: "quiz_1:score" → tag='quiz_1', var='score'
                list($tag, $var_name) = explode(':', $key, 2);
                $tag = trim($tag);
                $var_name = trim($var_name);
            } else {
                // No explicit tag: "manager_email" → use default tag
                $tag = $block_tag;
                $var_name = trim($key);
            }
            
            // Skip empty variable names
            if (empty($var_name)) {
                continue;
            }
            
            // Group by tag
            if (!isset($vars_by_tag[$tag])) {
                $vars_by_tag[$tag] = [];
            }
            $vars_by_tag[$tag][$var_name] = $value;
        }

        // Process and save variables for each tag
        $current_tag_vars = [];
        
        foreach ($vars_by_tag as $tag => $vars) {
            // Process variable values (support {variable} interpolation)
            $processed_vars = [];
            foreach ($vars as $var_name => $value) {
                if (is_string($value) && strpos($value, '{') !== false) {
                    $processed_vars[$var_name] = $this->objVariableManager->replaceVarsInText(
                        ['message_text' => $value],
                        $chat_id,
                        $context,
                        null,
                        $this->objHistory
                    );
                } else {
                    $processed_vars[$var_name] = $value;
                }
            }
            
            logEvent('[setVariables] Setting variables', [
                'chat_id' => $chat_id,
                'tag' => $tag,
                'variables' => array_keys($processed_vars)
            ]);
            
            $saved_vars = $this->objVariableManager->set($chat_id, $id_scenario, $processed_vars, $tag);
            
            if ($tag === $block_tag) {
                $current_tag_vars = $saved_vars;
            }
        }
        
        return $current_tag_vars;
    }

    /**
     * Save user's question to a dialog variable without touching history/scores.
     * Use instead of saveUserAnswer on dialog input blocks.
     */
    public function saveDialogQuestion($params_for_action)
    {
        return true;
    }

    /**
     * Ask AI a question using configured knowledge prompt, maintain Q&A history per block.
     */
    public function askAiDialog($params_for_action)
    {
        $chat_id       = $params_for_action['chat_id'];
        $id_scenario   = $params_for_action['id_scenario'];
        $stepData      = $params_for_action['stepData'] ?? null;
        $context       = $params_for_action['context'] ?? [];
        $action_params = $params_for_action['params'] ?? [];
        $block_id      = $stepData['state_key'] ?? null;

        log_to_file('[ActionHandler] askAiDialog: START block_id=' . $block_id);

        if (!$block_id) {
            log_to_file('[ActionHandler] askAiDialog: Missing block state_key.');
            return ['ai_dialog_error' => 'Configuration error: missing block state_key'];
        }

        $tag          = $this->objHistory->resolveTag($stepData);
        $history_var  = 'ai_dialog_' . $block_id . '_history';
        $answer_var   = 'ai_dialog_' . $block_id . '_answer';

        $fail = function($msg, $userMsg) use ($chat_id, $id_scenario, $answer_var, $tag) {
            log_to_file('[ActionHandler] askAiDialog: ' . $msg);
            return $this->objVariableManager->set(
                $chat_id, $id_scenario, [$answer_var => $userMsg], $tag
            );
        };

        try {
            $this->objTGbot->sendChatAction($this->token, $chat_id, 'typing');

            // --- Validate prompt config ---
            $raw_prompt = $action_params['system_prompt'] ?? '';
            if (empty($raw_prompt)) {
                return $fail('Missing system_prompt in action params.', 'Извините, произошла ошибка. Попробуйте позже.');
            }

            // --- Extract question variable names referenced in raw prompt ---
            // {ai_dialog_<state_key>_question} or {tag:ai_dialog_<state_key>_question}; state_key may be non-numeric
            preg_match_all('/\{(?:([a-zA-Z_][a-zA-Z0-9_]*):)?(ai_dialog_[a-zA-Z0-9_]+_question)\}/', $raw_prompt, $matches, PREG_SET_ORDER);
            $question_var_names = array_map(fn($m) => $m[0], $matches);

            if (empty($question_var_names)) {
                return $fail('No ai_dialog_*_question variables found in prompt.', 'Извините, произошла ошибка. Попробуйте позже.');
            }

            // --- Collect question values from context or DB ---
            $question_values = [];
            foreach ($matches as $m) {
                $var_tag = $m[1] !== '' ? $m[1] : $tag;
                $var     = $m[2];
                $val = ($var_tag === $tag ? ($context[$var] ?? null) : null)
                    ?? $this->objVariableManager->get($chat_id, $id_scenario, $var, $var_tag, $var_tag === $tag ? $context : null)
                    ?? '';
                if ($val !== '') {
                    $question_values[$m[0]] = $val;
                }
            }

            log_to_file('[ActionHandler] askAiDialog: question_var_names: ' . implode(', ', $question_var_names));
            log_to_file('[ActionHandler] askAiDialog: tag: ' . $tag);
            log_to_file('[ActionHandler] askAiDialog: question_values raw: ' . json_encode($question_values));

            if (empty($question_values)) {
                return $fail('No question values found for vars: ' . implode(', ', $question_var_names), 'Извините, произошла ошибка. Попробуйте позже.');
            }

            // --- Load existing history ---
            $history = [];
            $history_raw = $this->objVariableManager->get($chat_id, $id_scenario, $history_var, $tag, $context);
            if (!empty($history_raw)) {
                $decoded = json_decode($history_raw, true);
                if (is_array($decoded)) {
                    $history = $decoded;
                }
            }

            // --- Resolve full prompt (variables substituted) ---
            $resolved_params = $this->processActionParams($action_params, $context, $stepData);
            $resolved_prompt = $resolved_params['system_prompt'];

            // --- Build user prompt: history + current question ---
            $user_prompt = '';
            if (!empty($history)) {
                $user_prompt .= "История диалога:\n";
                foreach ($history as $entry) {
                    $user_prompt .= 'Вопрос: ' . $entry['question'] . "\n";
                    $user_prompt .= 'Ответ: ' . $entry['answer'] . "\n\n";
                }
            }
            $user_prompt .= 'Текущий вопрос: ' . implode(' | ', $question_values);

            // --- Call AI ---
            log_to_file('[ActionHandler] askAiDialog: Calling AI model...');
            $ai_result = $this->callAIModel(
                array_merge($params_for_action, ['params' => array_merge($action_params, ['system_prompt' => $resolved_prompt])]),
                $user_prompt
            );

            if (!$ai_result['success']) {
                return $fail('AI call failed: ' . $ai_result['error'], 'Извините, не удалось получить ответ. Попробуйте ещё раз позже.');
            }

            $answer = trim($ai_result['response']);

            // --- Append to history ---
            $question_summary = implode(' | ', $question_values);
            $history[] = ['question' => $question_summary, 'answer' => $answer];

            // --- Save vars (fresh connection after long AI call) ---
            $this->objData->pdo = $this->objData->getFreshConnection();
            $vars_to_set = [
                $answer_var  => $answer,
                $history_var => json_encode($history, JSON_UNESCAPED_UNICODE),
            ];

            log_to_file('[ActionHandler] askAiDialog: COMPLETE answer=' . substr($answer ?? '', 0, 50));
            return $this->objVariableManager->set($chat_id, $id_scenario, $vars_to_set, $tag);

        } catch (Exception $e) {
            log_to_file('[ActionHandler] askAiDialog: EXCEPTION - ' . $e->getMessage());
            return $this->objVariableManager->set(
                $chat_id, $id_scenario, [$answer_var => 'Извините, произошла техническая ошибка. Попробуйте ещё раз позже.'], $tag
            );
        }
    }

    /**
     * Action: append a log entry to a Google Sheets spreadsheet.
     *
     * Resolves variables in entry_label and columns params, fetches basic
     * subscriber info, builds a row with standard fields (timestamp, chat_id,
     * name, username) plus the resolved label and columns, and appends it to
     * the configured sheet.
     *
     * Params (from action config, after variable resolution):
     *   - sheets_spreadsheet_id (string): Spreadsheet ID or URL
     *   - sheets_sheet_id (string): Sheet name
     *   - entry_label (string, optional): Short label/tag for the entry
     *   - columns (array of string, optional): Ordered values appended as
     *     additional columns in the same row; each supports {variables}
     *
     * Google credentials are read from context['google_credentials'] (scenario settings).
     *
     * @param array $params_for_action Standard action params array
     * @return bool True on success, false on missing config or API error
     */
    public function logToSpreadsheet($params_for_action)
    {
        $chat_id    = $params_for_action['chat_id'];
        $id_bot     = $params_for_action['id_bot'];
        $params     = $params_for_action['params'] ?? [];
        $context    = $params_for_action['context'] ?? [];
        $stepData   = $params_for_action['stepData'] ?? null;

        $processed_params = $this->processActionParams($params, $context, $stepData);

        $google_credentials = $context['google_credentials'] ?? null;
        $spreadsheet_id     = $this->extractSpreadsheetId($processed_params['sheets_spreadsheet_id'] ?? '');
        $sheet_id           = $processed_params['sheets_sheet_id'] ?? '';

        if (empty($google_credentials) || empty($spreadsheet_id)) {
            log_to_file('[logToSpreadsheet] EXIT - Missing credentials or spreadsheet ID');
            return false;
        }

        $subscriber_data = $this->objData->Query(
            'SELECT first_name, user_name FROM subscribers WHERE chat_id = ? AND id_bot = ? LIMIT 1',
            [$chat_id, $id_bot],
            false
        );

        $bot_timezone = TimezoneHelper::getBotTimezoneFromBotId($id_bot, $this->objBots);
        $now = new DateTime('now', new DateTimeZone($bot_timezone));

        $fields = [
            'submission_date'     => $now->format('d.m.Y H:i:s'),
            'telegram_first_name' => $subscriber_data['first_name'] ?? '',
            'telegram_username'   => !empty($subscriber_data['user_name']) ? '@' . $subscriber_data['user_name'] : '',
            'label'               => $processed_params['entry_label'] ?? '',
        ];

        $columns = is_array($processed_params['columns'] ?? null) ? $processed_params['columns'] : [];
        if (empty($columns) && !empty($processed_params['entry_text'])) {
            // Backward compat: pre-columns configs stored their text in entry_text
            $columns = [$processed_params['entry_text']];
        }
        $fields = array_merge($fields, $columns);

        try {
            $row = $this->buildSheetRow($fields, $chat_id);
            $this->appendSheetRow($google_credentials, $spreadsheet_id, $sheet_id, $row);
        } catch (Exception $e) {
            log_to_file('[logToSpreadsheet] ERROR: ' . $e->getMessage());
            return false;
        }

        return true;
    }

    // ===================================================================
    // ДЕЙСТВИЯ ВАЛИДАЦИИ (проверка ввода пользователя)
    // ===================================================================
    public function validate_none($params) { return true; }
    public function validate_email($params) {
        $user_text = trim($params['user_text']);
        if (filter_var($user_text, FILTER_VALIDATE_EMAIL)) { return true; }
        $this->sendValidationError($params['chat_id'], "Пожалуйста, введите корректный email-адрес.");
        return false;
    }
    public function validate_phone($params) {
        $user_text = trim($params['user_text']);
        $cleaned_phone = preg_replace('/[^\d+]/', '', $user_text);
        if (preg_match('/^(\+?\d{10,12})$/', $cleaned_phone)) { return true; }
        $this->sendValidationError($params['chat_id'], "Пожалуйста, введите корректный номер телефона.");
        return false;
    }
    public function validate_fio($params) {
        $user_text = trim($params['user_text']);
        if (preg_match('/^([a-zA-Zа-яА-ЯёЁ\-]+)\s+([a-zA-Zа-яА-ЯёЁ\-]+)(\s+[a-zA-Zа-яА-ЯёЁ\-]+)?$/u', $user_text)) { return true; }
        $this->sendValidationError($params['chat_id'], "Пожалуйста, введите фамилию и имя (и, по желанию, отчество).");
        return false;
    }
    public function validate_url($params) {
        $user_text = trim($params['user_text']);
        if (filter_var($user_text, FILTER_VALIDATE_URL)) { return true; }
        $this->sendValidationError($params['chat_id'], "Пожалуйста, отправьте корректную ссылку, начинающуюся с http:// или https://");
        return false;
    }
    public function validate_hh_resume($params) {
        $user_text = trim($params['user_text']);
        if (!filter_var($user_text, FILTER_VALIDATE_URL)) {
            $this->sendValidationError($params['chat_id'], "Это не похоже на ссылку."); return false;
        }
        $url_parts = parse_url($user_text);
        if (isset($url_parts['host']) && (strpos($url_parts['host'], 'hh.ru') !== false)) { return true; }
        $this->sendValidationError($params['chat_id'], "Пожалуйста, отправьте ссылку именно на сайт hh.ru");
        return false;
    }
    public function validate_text_only($params) {
        $user_text = trim($params['user_text']);
        if (preg_match('/^[a-zA-Zа-яА-ЯёЁ\s\-]+$/u', $user_text)) { return true; }
        $this->sendValidationError($params['chat_id'], "Пожалуйста, введите только текст (без цифр и спецсимволов).");
        return false;
    }
    public function validate_integer_only($params) {
        $user_text = trim($params['user_text']);
        if (filter_var($user_text, FILTER_VALIDATE_INT) !== false) { return true; }
        $this->sendValidationError($params['chat_id'], "Пожалуйста, введите только целое число.");
        return false;
    }

    // ===================================================================
    // --- ПРИВАТНЫЕ ВСПОМОГАТЕЛЬНЫЕ МЕТОДЫ ---
    // ===================================================================
    
    /**
     * Разбивает длинное сообщение на части не более указанного количества символов
     * Стараемся разбивать по строкам, чтобы не обрезать слова посередине
     * Учитываем HTML теги, чтобы не разрывать их
     */
    private function splitMessageIntoChunks($message, $max_chunk_size = 3900)
    {
        if (strlen($message) <= $max_chunk_size) {
            return [$message];
        }
        
        $chunks = [];
        $remaining_message = $message;
        
        while (strlen($remaining_message) > $max_chunk_size) {
            // Ищем подходящее место для разбивки (желательно конец строки)
            $chunk_end_pos = $max_chunk_size;
            
            // Ищем последний перенос строки в пределах лимита
            $last_newline = strrpos(substr($remaining_message, 0, $max_chunk_size), "\n");
            if ($last_newline !== false && $last_newline > ($max_chunk_size * 0.7)) {
                // Если нашли перенос строки в разумных пределах (не слишком рано), используем его
                $chunk_end_pos = $last_newline + 1;
            } else {
                // Иначе ищем последний пробел
                $last_space = strrpos(substr($remaining_message, 0, $max_chunk_size), " ");
                if ($last_space !== false && $last_space > ($max_chunk_size * 0.8)) {
                    $chunk_end_pos = $last_space + 1;
                }
            }
            
            // Проверяем, не разрываем ли мы HTML тег
            $chunk_end_pos = $this->adjustChunkEndForHtmlTags($remaining_message, $chunk_end_pos);
            
            // Извлекаем часть сообщения
            $raw_chunk = substr($remaining_message, 0, $chunk_end_pos);

            // Закрываем незакрытые HTML теги в конце чанка
            $chunk = $this->closeOpenHtmlTags(trim($raw_chunk));
            $chunks[] = $chunk;

            // Обновляем оставшуюся часть сообщения
            $remaining_message = substr($remaining_message, $chunk_end_pos);

            // Добавляем открывающие теги в начало следующего чанка, если нужно
            // (используем raw_chunk, т.к. $chunk уже содержит принудительно закрытые теги)
            $remaining_message = $this->addOpeningTagsToStart($raw_chunk, $remaining_message);
        }
        
        // Добавляем последнюю часть, если она есть
        if (!empty(trim($remaining_message))) {
            $chunks[] = trim($remaining_message);
        }
        
        return $chunks;
    }
    
    /**
     * Корректирует позицию разреза, чтобы не разрывать HTML теги
     */
    private function adjustChunkEndForHtmlTags($message, $chunk_end_pos)
    {
        $chunk_part = substr($message, 0, $chunk_end_pos);
        
        // Проверяем, не находимся ли мы внутри HTML тега
        $last_open_bracket = strrpos($chunk_part, '<');
        $last_close_bracket = strrpos($chunk_part, '>');
        
        // Если последний < идет после последнего >, значит мы внутри тега
        if ($last_open_bracket !== false && ($last_close_bracket === false || $last_open_bracket > $last_close_bracket)) {
            // Сдвигаем позицию назад, чтобы не разрывать тег
            $chunk_end_pos = $last_open_bracket;
        }
        
        return $chunk_end_pos;
    }
    
    /**
     * Закрывает незакрытые HTML теги в конце чанка
     */
    private function closeOpenHtmlTags($chunk)
    {
        // Список HTML тегов, которые нужно закрывать (для Telegram)
        $closeable_tags = ['b', 'i', 'u', 's', 'code', 'pre', 'a'];
        $open_tags = [];
        
        // Ищем все открывающие и закрывающие теги
        preg_match_all('/<(\/?)(b|i|u|s|code|pre|a)(?:\s[^>]*)?>/', $chunk, $matches, PREG_SET_ORDER);
        
        foreach ($matches as $match) {
            $is_closing = !empty($match[1]); // "/" означает закрывающий тег
            $tag_name = $match[2];
            
            if ($is_closing) {
                // Удаляем из стека открытых тегов
                $key = array_search($tag_name, $open_tags);
                if ($key !== false) {
                    unset($open_tags[$key]);
                    $open_tags = array_values($open_tags); // Переиндексируем массив
                }
            } else {
                // Добавляем в стек открытых тегов
                $open_tags[] = $tag_name;
            }
        }
        
        // Закрываем все незакрытые теги в обратном порядке
        $open_tags = array_reverse($open_tags);
        foreach ($open_tags as $tag) {
            $chunk .= '</' . $tag . '>';
        }
        
        return $chunk;
    }
    
    /**
     * Добавляет открывающие теги в начало следующего чанка
     */
    private function addOpeningTagsToStart($previous_chunk, $next_chunk)
    {
        // Список HTML тегов, которые нужно переносить
        $transferable_tags = ['b', 'i', 'u', 's', 'code'];
        $open_tags = [];
        
        // Ищем все открывающие и закрывающие теги в предыдущем чанке
        preg_match_all('/<(\/?)(b|i|u|s|code|pre|a)(?:\s[^>]*)?>/', $previous_chunk, $matches, PREG_SET_ORDER);
        
        foreach ($matches as $match) {
            $is_closing = !empty($match[1]);
            $tag_name = $match[2];
            
            if (!in_array($tag_name, $transferable_tags)) {
                continue; // Пропускаем теги, которые не переносим
            }
            
            if ($is_closing) {
                // Удаляем из стека открытых тегов
                $key = array_search($tag_name, $open_tags);
                if ($key !== false) {
                    unset($open_tags[$key]);
                    $open_tags = array_values($open_tags);
                }
            } else {
                // Добавляем в стек открытых тегов
                $open_tags[] = $tag_name;
            }
        }
        
        // Добавляем открывающие теги в начало следующего чанка
        $opening_tags = '';
        foreach ($open_tags as $tag) {
            $opening_tags .= '<' . $tag . '>';
        }
        
        return $opening_tags . $next_chunk;
    }

    private function sendValidationError($chat_id, $error_text)
    {
        $formatted_error_text = "❗ <code>" . htmlspecialchars($error_text) . "</code>";
        $options = array('parse_mode' => 'HTML');
        $sentTextMessage = $this->objTGbot->sendMessage($this->token, $chat_id, $formatted_error_text, null, $options);
        
        if (isset($sentTextMessage['ok']) && $sentTextMessage['ok'] === true && isset($sentTextMessage['result']['message_id'])) {
            if (function_exists('fastcgi_finish_request')) {
                fastcgi_finish_request();
            }
        }
    }

    /**
     * Get user's answers from history
     *
     * @param string $chat_id User's chat ID
     * @param int $id_scenario Scenario ID
     * @param bool $getOnlyMarkedForAssessment Only return answers marked with ai_assess_flag=1
     * @param array|null $stepData Step data for auto-detecting tag (optional)
     * @param string|null $explicit_tag Explicit tag override (optional)
     * @param int|null $explicit_attempt Explicit attempt override (optional)
     * @return array Array of history records
     */
    private function getUserAnswers($chat_id, $id_scenario, $getOnlyMarkedForAssessment = false, $stepData = null, $explicit_tag = null, $explicit_attempt = null)
    {
        // Use helper to resolve tag and attempt from history
        $resolved = $this->objHistory->resolveTagAndAttempt($chat_id, $id_scenario, $stepData, $explicit_tag, $explicit_attempt);
        $primary_tag = $resolved['tag'];
        $last_try_number = $resolved['attempt'];

        if ($last_try_number === null || $last_try_number === 0) {
            return array();
        }

        // Build WHERE clause based on filter parameter
        $whereClause = 'WHERE chat_id = :chat_id AND id_scenario = :id_scenario AND is_answer=1 AND num_try = :num_try AND ((block_tags IS NOT NULL AND JSON_UNQUOTE(JSON_EXTRACT(block_tags, \'$[0]\')) = :primary_tag) OR (block_tags IS NULL AND :primary_tag = \'default\'))';
        if ($getOnlyMarkedForAssessment) {
            $whereClause .= ' AND ai_assess_flag = 1';
        }

        $sql = "
            SELECT t1.*
            FROM fsm_states_history t1
            INNER JOIN (
                SELECT state_key, MIN(id) as min_id
                FROM fsm_states_history
                {$whereClause}
                GROUP BY state_key
            ) t2 ON t1.state_key = t2.state_key AND t1.id = t2.min_id
            ORDER BY t1.id ASC
        ";

        $history_records = $this->objData->Query(
            $sql,
            array(
                ':chat_id' => $chat_id,
                ':id_scenario' => $id_scenario,
                ':num_try' => $last_try_number,
                ':primary_tag' => $primary_tag
            )
        );

        return $history_records ?: [];
    }

    // TODO: Move to AI helper class
    /**
     * Build prompt for AI with user answers and structured JSON format
     */
    private function buildAIPrompt($userAnswers)
    {
        // Build questionnaire text with numbered questions
        $questionnaire_text = "Ответы соискателя:\n\n";
        
        $answerNumber = 1;
        $questionKeys = []; // Store question identifiers for JSON structure
        
        foreach ($userAnswers as $answer) {
            // Extract question from text_info_block, removing HTML tags and progress indicators
            $questionText = $answer['text_info_block'] ?? 'Вопрос (шаг: ' . $answer['state_key'] . ')';
            
            // Clean up question text - remove HTML and progress indicators
            $questionText = strip_tags($questionText);
            $questionText = preg_replace('/Шаг \d+ из \d+\s*/', '', $questionText);
            $questionText = trim($questionText);
            
            // Get user's answer text
            $userResponse = $answer['text_answer'] ?? 'Ответ не найден';
            
            $questionnaire_text .= "В{$answerNumber}: {$questionText}\n";
        
            // Add individual prompt if exists
            if (!empty($answer['ai_assess_prompt'])) {
                $questionnaire_text .= "Инструкции для оценки этого вопроса: {$answer['ai_assess_prompt']}\n";
            }
            $questionnaire_text .= "О{$answerNumber}: {$userResponse}\n\n";
            
            // Store question key for JSON structure reference
            $questionKeys[] = "{$answer['state_key']}";
            
            $answerNumber++;
        }
        
        // Build the complete prompt with system instructions and JSON format
        $final_prompt = $questionnaire_text . "\n\n";
        $final_prompt .= "ВАЖНО: Ответьте ТОЛЬКО валидным JSON в следующем формате (без дополнительного текста, без markdown кодовых блоков):\n";
        
        // Build dynamic JSON structure based on number of questions
        $questionsJsonStructure = [];
        foreach ($questionKeys as $qKey) {
            $questionsJsonStructure[] = "  \"{$qKey}\": {\"score\": <число от 1 до 10>, \"comment\": \"<краткий комментарий>\"}";
        }
        
        $final_prompt .= "{\n";
        $final_prompt .= "  \"overall_score\": <число от 1 до 10>,\n";
        $final_prompt .= "  \"verdict\": \"<краткий вердикт 2-3 предложения>\",\n";
        $final_prompt .= "  \"strengths\": \"<сильные стороны>\",\n";
        $final_prompt .= "  \"weaknesses\": \"<слабые стороны>\",\n";
        $final_prompt .= "  \"questions\": {\n";
        $final_prompt .= implode(",\n", $questionsJsonStructure) . "\n";
        $final_prompt .= "  }\n";
        $final_prompt .= "}\n\n";
        
        $final_prompt .= "ПОВТОРЯЮ: Верните ТОЛЬКО JSON без дополнительного текста. Не используйте markdown блоки кода (```json). Только чистый JSON.";
        
        return $final_prompt;
    }

    /**
     * Call the configured AI model via AIModelFactory.
     * Logs token count before the request (silent on failure).
     *
     * @param  array  $params_for_action  Full action params including context
     * @param  string $userPrompt
     * @return array  ['success' => bool, 'response' => string|null, 'error' => string|null]
     */
    private function callAIModel($params_for_action, $userPrompt)
    {
        $action_params = $params_for_action['params'] ?? [];
        $model = ($action_params['model'] ?? '') ?: 'gemini-3.5-flash';
        $systemPrompt = $action_params['system_prompt'] ?? '';

        if (empty($systemPrompt)) {
            log_to_file('[ActionHandler] callAIModel: Missing system_prompt parameter.');
            return ['ai_assessment_error' => 'Configuration error: missing system prompt'];
        }

        $context = $params_for_action['context'] ?? [];

        try {
            require_once(__DIR__ . '/ai_models/aiModelFactory.php');
            $connector = AIModelFactory::create(
                $model,
                $context['google_credentials'] ?? null,
                $context['google_location'] ?? null
            );
        } catch (Exception $e) {
            log_to_file('[ActionHandler] callAIModel: Factory error: ' . $e->getMessage());
            return ['success' => false, 'response' => null, 'error' => $e->getMessage()];
        }
        
        if (!empty($action_params['count_tokens'])) {
            $tokenCount = $connector->countTokens($userPrompt, $systemPrompt);
            if ($tokenCount !== null) {
                log_to_file('[ActionHandler] callAIModel: Token count for model ' . $model . ': ' . $tokenCount);
            }
        }

        return $connector->complete($userPrompt, $systemPrompt, 0.2);
    }

    /**
     * Parse AI response and extract JSON with fallbacks
     */
    private function parseAIResponse($responseText)
    {
        // Remove markdown code blocks if present
        $responseText = preg_replace('/```json\s*/i', '', $responseText);
        $responseText = preg_replace('/```\s*$/i', '', $responseText);
        $responseText = trim($responseText);
        
        // Try to decode JSON
        $decoded = json_decode($responseText, true);
        
        if (json_last_error() === JSON_ERROR_NONE) {
            return $decoded;
        }
        
        // Fallback: Try to extract JSON from text
        if (preg_match('/\{.*\}/s', $responseText, $matches)) {
            $decoded = json_decode($matches[0], true);
            if (json_last_error() === JSON_ERROR_NONE) {
                return $decoded;
            }
        }
        
        return null;
    }

    /**
     * Save AI assessment to database
     */
    private function saveAIAssessment($chat_id, $id_scenario, $num_try, $primary_tag, $assessmentData, $ai_gen_probability = null, $ai_gen_signals = null)
    {
        //TODO: forbid rewriting after adding table to cleaning scripts
        $created_at = date('Y-m-d H:i:s');
        
        // Extract first-level objects from assessmentData
        $overall_score = isset($assessmentData['overall_score']) ? (int)$assessmentData['overall_score'] : null;
        $verdict = isset($assessmentData['verdict']) ? $assessmentData['verdict'] : null;
        $strengths = isset($assessmentData['strengths']) ? $assessmentData['strengths'] : null;
        $weaknesses = isset($assessmentData['weaknesses']) ? $assessmentData['weaknesses'] : null;
        $questions = isset($assessmentData['questions']) ? json_encode($assessmentData['questions'], JSON_UNESCAPED_UNICODE) : null;
        
        $sql = '
            INSERT INTO ai_assessments 
            (chat_id, id_scenario, num_try, primary_tag, assessment_data, overall_score, verdict, strengths, weaknesses, questions, ai_gen_probability, ai_gen_signals, created_at)
            VALUES 
            (:chat_id, :id_scenario, :num_try, :primary_tag, :assessment_data, :overall_score, :verdict, :strengths, :weaknesses, :questions, :ai_gen_probability, :ai_gen_signals, :created_at)
            ON DUPLICATE KEY UPDATE
            assessment_data = VALUES(assessment_data),
            overall_score = VALUES(overall_score),
            verdict = VALUES(verdict),
            strengths = VALUES(strengths),
            weaknesses = VALUES(weaknesses),
            questions = VALUES(questions),
            ai_gen_probability = VALUES(ai_gen_probability),
            ai_gen_signals = VALUES(ai_gen_signals),
            created_at = VALUES(created_at)
        ';
        
        try {
            // Get fresh connection after long AI call
            $pdo = $this->objData->getFreshConnection();
            
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':chat_id' => $chat_id,
                ':id_scenario' => $id_scenario,
                ':num_try' => $num_try,
                ':primary_tag' => $primary_tag,
                ':assessment_data' => json_encode($assessmentData, JSON_UNESCAPED_UNICODE),
                ':overall_score' => $overall_score,
                ':verdict' => $verdict,
                ':strengths' => $strengths,
                ':weaknesses' => $weaknesses,
                ':questions' => $questions,
                ':ai_gen_probability' => $ai_gen_probability,
                ':ai_gen_signals'     => $ai_gen_signals !== null ? json_encode($ai_gen_signals, JSON_UNESCAPED_UNICODE) : null,
                ':created_at' => $created_at
            ]);
            
        } catch (PDOException $e) {
            log_to_file('[ActionHandler] saveAIAssessment: Failed to save - ' . $e->getMessage());
        }
    }

    /**
     * Update history records with AI scores for each question
     */
    private function updateHistoryWithAIScores($assessmentData, $userAnswers, $aiGenData = [])
    {
        if (!isset($assessmentData['questions']) || !is_array($assessmentData['questions'])) {
            log_to_file('[ActionHandler] updateHistoryWithAIScores: No questions data to update.');
            return false;
        }
        
        if (empty($userAnswers)) {
            log_to_file('[ActionHandler] updateHistoryWithAIScores: No user answers provided.');
            return false;
        }
        
        try {
            // Get fresh connection after long AI call
            $pdo = $this->objData->getFreshConnection();

            foreach ($userAnswers as $answer) {
                // Use state_key as the question identifier
                $questionKey = (string)$answer['state_key'];
                
                // Check if we have an AI score for this question
                if (isset($assessmentData['questions'][$questionKey]) && 
                    isset($assessmentData['questions'][$questionKey]['score'])) {
                    
                    $aiScore = (int)$assessmentData['questions'][$questionKey]['score'];
                    $aiComment = isset($assessmentData['questions'][$questionKey]['comment']) 
                        ? $assessmentData['questions'][$questionKey]['comment'] 
                        : '';
                    
                    // First check if the record exists
                    $checkSql = 'SELECT id, ai_score, ai_comment FROM fsm_states_history WHERE id = :id';
                    $checkStmt = $pdo->prepare($checkSql);
                    $checkStmt->execute([':id' => $answer['id']]);
                    $existingRecord = $checkStmt->fetch(PDO::FETCH_ASSOC);
                    
                    if (!$existingRecord) {
                        log_to_file("[ActionHandler] ⚠️ WARNING: Record with id={$answer['id']} does NOT exist in fsm_states_history!");
                        continue; // Skip this one
                    }

                    $gen_probability = isset($aiGenData['per_question'][$questionKey])
                        ? (int)$aiGenData['per_question'][$questionKey]['probability']
                        : null;
                    
                    // Update the history record with AI score and comment
                    $updateSql = 'UPDATE fsm_states_history 
                        SET ai_score = :ai_score, ai_comment = :ai_comment, ai_gen_probability = :ai_gen_probability 
                        WHERE id = :id';
                    
                    $stmt = $pdo->prepare($updateSql);
                    $stmt->execute([
                        ':ai_score' => $aiScore,
                        ':ai_comment' => $aiComment,
                        ':ai_gen_probability' => $gen_probability,
                        ':id' => $answer['id']
                    ]);
                    
                } else {
                    log_to_file("[ActionHandler] ⚠️ No AI assessment found for state_key '{$questionKey}'");
                }
            }
            
            return true;
            
        } catch (PDOException $e) {
            log_to_file('[ActionHandler] updateHistoryWithAIScores: PDOException - ' . $e->getMessage());
            log_to_file('[ActionHandler] updateHistoryWithAIScores: Stack trace - ' . $e->getTraceAsString());
            return false;
        } catch (Exception $e) {
            log_to_file('[ActionHandler] updateHistoryWithAIScores: Exception - ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Detect AI-generated answers for free-text responses in a single batched AI call.
     * Skips button answers (numeric) and short answers (< 15 words).
     *
     * @param  array $userAnswers      From getUserAnswers()
     * @param  array $params_for_action
     * @return array ['overall_probability' => int, 'per_question' => [state_key => ['probability' => int, 'signals' => array]]]
     */
    private function detectAiGeneratedAnswers($userAnswers, $params_for_action)
    {
        $result = [
            'overall_probability' => 0,
            'per_question'        => [],
        ];

        // Build list of eligible free-text answers
        $eligible = [];
        foreach ($userAnswers as $answer) {
            $raw_answer  = trim($answer['answer'] ?? '');
            $text_answer = trim($answer['text_answer'] ?? '');

            if (is_numeric($raw_answer)) {
                continue;
            }

            $word_count = count(preg_split('/\s+/', $text_answer, -1, PREG_SPLIT_NO_EMPTY));
            if ($word_count < 15) {
                continue;
            }

            $eligible[] = $answer;
        }

        if (empty($eligible)) {
            log_to_file('[ActionHandler] detectAiGeneratedAnswers: No eligible answers to check.');
            return $result;
        }

        $prompt = "Analyze whether each answer below was written by an AI (LLM) or a human.\n"
            . "Do NOT assess answer quality or correctness — only the likelihood of being AI-generated.\n"
            . "Consider: formal structure, exhaustive coverage, absence of errors/colloquialisms, "
            . "meta-framing, day-by-day or numbered plans, summary sentences.\n\n";

        foreach ($eligible as $answer) {
            $state_key     = (string)($answer['state_key'] ?? '');
            $question_text = strip_tags($answer['text_info_block'] ?? '');
            $question_text = trim(preg_replace('/Шаг \d+ из \d+\s*/', '', $question_text));

            $prompt .= "---\n"
                . "state_key: {$state_key}\n"
                . "Question: {$question_text}\n"
                . "Answer: {$answer['text_answer']}\n\n";
        }

        $prompt .= "---\n"
            . "Respond ONLY with a JSON object keyed by state_key, no markdown:\n"
            . '{"<state_key>": {"probability": <integer 0-100>, "signals": ["<signal1>", "<signal2>"]}, ...}' . "\n"
            . 'where "probability" is the likelihood of being AI-generated '
            . '(0 = definitely human, 100 = definitely AI), '
            . 'and "signals" is an array of detected AI-like features, or empty if none.';

        $detection_params = $params_for_action;
        $detection_params['params']['system_prompt'] = 'You are an AI-content detection expert. Analyze answers and return ONLY valid JSON, no markdown, no extra text.';
        $detection_params['params']['count_tokens']  = false;

        $ai_result = $this->callAIModel($detection_params, $prompt);

        if (!$ai_result['success']) {
            log_to_file('[ActionHandler] detectAiGeneratedAnswers: AI call failed: ' . $ai_result['error']);
            return $result;
        }

        // Parse response
        $detection_data = null;
        if (preg_match('/\{.*\}/s', $ai_result['response'], $matches)) {
            $decoded = json_decode($matches[0], true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                $detection_data = $decoded;
            }
        }

        if ($detection_data === null) {
            log_to_file('[ActionHandler] detectAiGeneratedAnswers: Failed to parse response: ' . substr($ai_result['response'], 0, 500));
            return $result;
        }

        foreach ($detection_data as $state_key => $data) {
            if (!isset($data['probability']) || !is_numeric($data['probability'])) {
                continue;
            }

            $result['per_question'][(string)$state_key] = [
                'probability' => (int)$data['probability'],
                'signals'     => (array)($data['signals'] ?? []),
            ];

            log_to_file('[ActionHandler] detectAiGeneratedAnswers: state_key=' . $state_key . ' probability=' . $data['probability']);
        }
        // Calculate overall probability as average of per-question probabilities
        if (!empty($result['per_question'])) {
            $result['overall_probability'] = (int)round(array_sum(array_column($result['per_question'], 'probability')) / count($result['per_question']));
        }

        return $result;
    }

    /**
     * Extract Spreadsheet ID from URL or return as-is if already an ID
     * 
     * @param string $input - Can be full URL or just the ID
     * @return string - The spreadsheet ID
     */
    private function extractSpreadsheetId($input) {
        if (empty($input)) {
            return '';
        }
        
        // If it's already just an ID (no slashes), return as-is
        if (strpos($input, '/') === false) {
            return trim($input);
        }
        
        // Pattern: /d/{SPREADSHEET_ID}/edit or /spreadsheets/d/{SPREADSHEET_ID}
        if (preg_match('/\/d\/([a-zA-Z0-9-_]+)/', $input, $matches)) {
            return $matches[1];
        }
        
        // If pattern doesn't match, return original (might be malformed)
        return trim($input);
    }

    /**
     * Obtain a Google OAuth 2.0 access token via Service Account JWT flow.
     *
     * Returns a cached token (keyed by a hash of the credentials JSON, in
     * google_token_cache) if one hasn't expired yet. Otherwise builds and
     * signs a JWT, exchanges it for a short-lived access token scoped to
     * Google Sheets API, and caches the result.
     *
     * @param string $credentials_json Service account credentials JSON string
     * @return string Access token
     * @throws Exception If credentials are invalid, signing fails, or token exchange fails
     */
    private function getGoogleAccessToken($credentials_json)
    {
        $credentials_hash = hash('sha256', $credentials_json);

        $cached = $this->objData->Query(
            'SELECT access_token FROM google_token_cache WHERE credentials_hash = ? AND expires_at > NOW()',
            [$credentials_hash],
            false
        );
        if ($cached && !empty($cached['access_token'])) {
            return $cached['access_token'];
        }

        $credentials = json_decode($credentials_json, true);

        if (!$credentials || !isset($credentials['private_key'], $credentials['client_email'], $credentials['token_uri'])) {
            throw new Exception('Invalid Google credentials format');
        }

        $header_encoded = rtrim(strtr(base64_encode(json_encode(['alg' => 'RS256', 'typ' => 'JWT'])), '+/', '-_'), '=');

        $iat = time();
        $claim_set_encoded = rtrim(strtr(base64_encode(json_encode([
            'iss'   => $credentials['client_email'],
            'scope' => 'https://www.googleapis.com/auth/spreadsheets',
            'aud'   => $credentials['token_uri'],
            'exp'   => $iat + 3600,
            'iat'   => $iat,
        ])), '+/', '-_'), '=');

        $signature = '';
        if (!openssl_sign("$header_encoded.$claim_set_encoded", $signature, $credentials['private_key'], 'sha256')) {
            throw new Exception('Failed to sign JWT token');
        }
        $signature_encoded = rtrim(strtr(base64_encode($signature), '+/', '-_'), '=');
        $jwt = "$header_encoded.$claim_set_encoded.$signature_encoded";

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $credentials['token_uri']);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query([
            'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
            'assertion'  => $jwt,
        ]));
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);

        $response_json = curl_exec($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($http_code != 200) {
            throw new Exception("Failed to get access token (HTTP {$http_code}): {$response_json}");
        }

        $response = json_decode($response_json, true);
        if (empty($response['access_token'])) {
            throw new Exception('No access token in response');
        }

        $ttl_seconds = max(60, ($response['expires_in'] ?? 3600) - 300);
        $this->objData->Query(
            'INSERT INTO google_token_cache (credentials_hash, access_token, expires_at)
             VALUES (?, ?, DATE_ADD(NOW(), INTERVAL ? SECOND))
             ON DUPLICATE KEY UPDATE access_token = VALUES(access_token), expires_at = VALUES(expires_at)',
            [$credentials_hash, $response['access_token'], $ttl_seconds]
        );

        return $response['access_token'];
    }

    /**
     * Build a flat row array for the Google Sheets API from an associative fields array.
     *
     * Prepends submission_date and chat_id if not already present in $fields,
     * then returns array_values() so the row is positionally ordered for Sheets.
     * Callers control all other columns by the order they define $fields.
     *
     * @param array $fields Associative array of column_name => value, in desired column order
     * @param int|string $chat_id Fallback chat_id injected if not present in $fields
     * @return array Flat ordered array ready for Sheets API 'values' payload
     */
    private function buildSheetRow($fields, $chat_id)
    {
        $submission_date = $fields['submission_date'] ?? date('d.m.Y H:i:s');
        $row_chat_id = $fields['chat_id'] ?? $chat_id;
        unset($fields['submission_date'], $fields['chat_id']);
        $fields = array_merge(['submission_date' => $submission_date, 'chat_id' => $row_chat_id], $fields);
        return array_values($fields);
    }

    /**
     * Append a single row to a Google Sheets spreadsheet.
     *
     * Authenticates via getGoogleAccessToken(), then calls the Sheets API
     * values.append endpoint with INSERT_ROWS to add the row after existing data.
     *
     * @param string $credentials_json Service account credentials JSON string
     * @param string $spreadsheet_id Spreadsheet ID (not URL)
     * @param string $sheet_id Sheet name or ID; defaults to 'Sheet1' if empty
     * @param array $row Flat ordered array of values (output of buildSheetRow)
     * @return true
     * @throws Exception On cURL error or non-200 API response
     */
    private function appendSheetRow($credentials_json, $spreadsheet_id, $sheet_id, $row)
    {
        $access_token = $this->getGoogleAccessToken($credentials_json);

        $sheet_name   = !empty($sheet_id) ? $sheet_id : 'Sheet1';
        $range        = rawurlencode("'{$sheet_name}'!A2");
        $api_url      = "https://sheets.googleapis.com/v4/spreadsheets/{$spreadsheet_id}/values/{$range}:append?valueInputOption=RAW&insertDataOption=INSERT_ROWS";

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $api_url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode(['values' => [$row]]));
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Authorization: Bearer ' . $access_token,
            'Content-Type: application/json',
        ]);
        curl_setopt($ch, CURLOPT_TIMEOUT, 60);

        $response  = curl_exec($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curl_error = curl_error($ch);
        curl_close($ch);

        if ($curl_error) {
            throw new Exception("cURL error: {$curl_error}");
        }
        if ($http_code !== 200) {
            throw new Exception("Google Sheets API error (HTTP {$http_code}): {$response}");
        }

        return true;
    }
 
    /**
     * Process action params through VariableManager to replace variables and tags.
     * Ensures consistent variable/tag replacement across message templates AND action parameters.
     * 
     * @param array $params Raw action params that may contain {variables} and {tag:step} references
     * @param array $context Full context with user data, scenario settings, etc.
     * @param array $stepData Step data for proper tag resolution
     * @return array Processed params with all variables/tags replaced
     */
    private function processActionParams($params, $context, $stepData = null)
    {
        if (empty($params) || !is_array($params)) {
            return $params;
        }

        $processed = [];
        foreach ($params as $key => $value) {
            if (is_string($value)) {
                // Replace variables and tags in string params
                $temp_step = $stepData ?? ['message_text' => $value];
                $original_text = $temp_step['message_text'] ?? null;
                $temp_step['message_text'] = $value;
                
                $processed[$key] = $this->objVariableManager->replaceVarsInText(
                    $temp_step,
                    $context['chat_id'] ?? null,
                    $context,
                    null, // objSubscribers not available in actions, but context has user data
                    $this->objHistory
                );
                
                // Restore original message_text if stepData was provided
                if ($stepData && $original_text !== null) {
                    $temp_step['message_text'] = $original_text;
                }
            } elseif (is_array($value)) {
                // Recursively process nested arrays
                $processed[$key] = $this->processActionParams($value, $context, $stepData);
            } else {
                // Keep non-string values as-is (booleans, integers, etc.)
                $processed[$key] = $value;
            }
        }

        return $processed;
    }
}