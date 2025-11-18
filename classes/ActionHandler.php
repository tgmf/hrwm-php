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

    // Константа для стикера...
    const DELETION_EFFECT_STICKER_ID = "CAACAgIAAxkBAAEXeKxoWwABPwOH_Wyu9suaFmEN8KpbKlAAAvkCAAK1cdoG5JltyvDLcgg2BA";

    /**
     * Конструктор класса.
     * Принимает все необходимые зависимости.
     */
    public function __construct($objData, $objHistory, $objTGbot, $token, $objScheduleModule, $objBots)
    {
        $this->objData = $objData;
        $this->objHistory = $objHistory;
        $this->objTGbot = $objTGbot;
        $this->token = $token;
        $this->objScheduleModule = $objScheduleModule;
        $this->objBots = $objBots;
    }

    // ===================================================================
    // --- ДЕЙСТВИЯ, СПЕЦИФИЧНЫЕ ДЛЯ РОУТЕРОВ (Обогащают "рюкзак") ---
    // ===================================================================

/**
     * Проверяет статус записи для конкретного расписания.
     * ID расписания должен быть передан в параметрах действия.
     */
    public function injectBookingStatus($context)
    {
        log_to_file("[ActionHandler] Executing injectBookingStatus...");
        $chat_id = $context['chat_id'];
        $schedule_id = isset($context['params']['schedule_id']) ? (int)$context['params']['schedule_id'] : null;

        if (empty($chat_id) || empty($schedule_id)) {
            return ['booking_status' => 'none'];
        }

        $current_booking = $this->objScheduleModule->getUserBooking($chat_id, $schedule_id);
        
        $contextToInject = [];
        if (!empty($current_booking)) {
            $contextToInject['booking_status'] = 'active';
        
            // Get bot timezone for this schedule
            $bot_timezone = TimezoneHelper::getBotTimezoneFromScheduleId($schedule_id, $this->objBots);
           // Convert UTC times from DB to bot timezone for display
            $startTime_dt = TimezoneHelper::convertToBotTimezone($current_booking['slot_time_start'], $bot_timezone);
            $endTime_dt = TimezoneHelper::convertToBotTimezone($current_booking['slot_time_end'], $bot_timezone);

            if ($startTime_dt && $endTime_dt) {
                $contextToInject['booking_time_formatted'] = $startTime_dt->format('d.m.Y в H:i');
                $contextToInject['booking_date'] = $startTime_dt->format('Y-m-d');
                $contextToInject['booking_time_start'] = $startTime_dt->format('H:i');
                $contextToInject['booking_time_end'] = $endTime_dt->format('H:i');
            } else {
                // Fallback if timezone conversion fails
                $startTime = strtotime($current_booking['slot_time_start']);
                $endTime = strtotime($current_booking['slot_time_end']);
                $contextToInject['booking_time_formatted'] = date('d.m.Y в H:i', $startTime);
                $contextToInject['booking_date'] = date('Y-m-d', $startTime);
                $contextToInject['booking_time_start'] = date('H:i', $startTime);
                $contextToInject['booking_time_end'] = date('H:i', $endTime);
            }
            
            // Save booking variables to scenario_variables (tag-ready for future scheduling tag support)
            global $objFSM, $objHistory;
            if (isset($objFSM) && isset($objHistory)) {
                $stepData = isset($context['stepData']) ? $context['stepData'] : null;
                $tag = $objHistory->resolveTag($stepData);
                $objFSM->saveScenarioVariable($chat_id, $context['id_bot'], [
                    'booking_status' => 'active',
                    'booking_time_formatted' => $contextToInject['booking_time_formatted'],
                    'booking_date' => $contextToInject['booking_date'],
                    'booking_time_start' => $contextToInject['booking_time_start'],
                    'booking_time_end' => $contextToInject['booking_time_end']
                ], null, $tag);
            }
        } else {
            $contextToInject['booking_status'] = 'none';
            
            // Save booking status to scenario_variables (tag-ready)
            global $objFSM, $objHistory;
            if (isset($objFSM) && isset($objHistory)) {
                $stepData = isset($context['stepData']) ? $context['stepData'] : null;
                $tag = $objHistory->resolveTag($stepData);
                $objFSM->saveScenarioVariable($chat_id, $context['id_bot'], 'booking_status', 'none', $tag);
            }
        }
        return $contextToInject;
    }

    /**
     * Получает счетчики из user_schedule_stats для конкретного расписания.
     * ID расписания должен быть передан в параметрах.
     */
    public function injectUserCounters($context)
    {
        log_to_file("[ActionHandler] Executing injectUserCounters...");
        $chat_id = $context['chat_id'];
        $schedule_id = isset($context['params']['schedule_id']) ? (int)$context['params']['schedule_id'] : null;

        if (empty($chat_id) || empty($schedule_id)) {
            return ['cancellation_count' => 0, 'reschedule_count' => 0];
        }

        $stmt = $this->objData->getPDO()->prepare("SELECT cancellation_count, reschedule_count FROM user_schedule_stats WHERE chat_id = ? AND id_schedule = ? LIMIT 1");
        $stmt->execute([$chat_id, $schedule_id]);
        $counts = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($counts) {
            $contextToInject = ['cancellation_count' => (int)$counts['cancellation_count'], 'reschedule_count' => (int)$counts['reschedule_count']];
            
            // Save counters to scenario_variables (tag-ready for future scheduling tag support)
            global $objFSM, $objHistory;
            if (isset($objFSM) && isset($objHistory)) {
                $stepData = isset($context['stepData']) ? $context['stepData'] : null;
                $tag = $objHistory->resolveTag($stepData);
                $objFSM->saveScenarioVariable($chat_id, $context['id_bot'], [
                    'cancellation_count' => $contextToInject['cancellation_count'],
                    'reschedule_count' => $contextToInject['reschedule_count']
                ], null, $tag);
            }
            
            return $contextToInject;
        }
        return ['cancellation_count' => 0, 'reschedule_count' => 0];
    }

    // ===================================================================
    // --- ДЕЙСТВИЯ, КОТОРЫЕ МОГУТ ИСПОЛЬЗОВАТЬСЯ ВЕЗДЕ ---
    // ===================================================================
    
   /**
     * Отменяет бронь и увеличивает счетчик.
     */
    public function cancelBookingAction($context)
    {
        log_to_file("[ActionHandler] Executing cancelBookingAction v4...");
        $chat_id = $context['chat_id'];
        $id_bot = $context['id_bot'];
        $schedule_id = isset($context['params']['schedule_id']) ? (int)$context['params']['schedule_id'] : null;

        $stmt_user = $this->objData->getPDO()->prepare("SELECT id_user FROM subscribers WHERE chat_id = ? AND id_bot = ? LIMIT 1");
        $stmt_user->execute([$chat_id, $id_bot]);
        $subscriber_info = $stmt_user->fetch(PDO::FETCH_ASSOC);
        $id_user = $subscriber_info ? $subscriber_info['id_user'] : null;

        if (empty($chat_id) || empty($id_bot) || empty($schedule_id) || empty($id_user)) {
             log_to_file("[cancelBookingAction v4] EXITING: Missing one of required IDs (chat_id, id_bot, schedule_id, id_user).");
            return false;
        }

        $current_booking = $this->objScheduleModule->getUserBooking($chat_id, $schedule_id);

        if (!empty($current_booking) && isset($current_booking['booking_id'])) {
            if ($this->objScheduleModule->cancelBooking($current_booking['booking_id'])) {
                $sql = "INSERT INTO user_schedule_stats (id_user, id_bot, chat_id, id_schedule, cancellation_count) VALUES (?, ?, ?, ?, 1) ON DUPLICATE KEY UPDATE cancellation_count = cancellation_count + 1;";
                $this->objData->getPDO()->prepare($sql)->execute([$id_user, $id_bot, $chat_id, $schedule_id]);
                
                return $this->injectUserCounters($context);
            }
        }
        return false;
    }

    /**
     * Отменяет бронь для переноса и увеличивает счетчик.
     */
    public function rescheduleBookingAction($context)
    {
        log_to_file("[ActionHandler] Executing rescheduleBookingAction v4...");
        $chat_id = $context['chat_id'];
        $id_bot = $context['id_bot'];
        $schedule_id = isset($context['params']['schedule_id']) ? (int)$context['params']['schedule_id'] : null;

        $stmt_user = $this->objData->getPDO()->prepare("SELECT id_user FROM subscribers WHERE chat_id = ? AND id_bot = ? LIMIT 1");
        $stmt_user->execute([$chat_id, $id_bot]);
        $subscriber_info = $stmt_user->fetch(PDO::FETCH_ASSOC);
        $id_user = $subscriber_info ? $subscriber_info['id_user'] : null;

        if (empty($chat_id) || empty($id_bot) || empty($schedule_id) || empty($id_user)) {
            log_to_file("[rescheduleBookingAction v4] EXITING: Missing one of required IDs.");
            return false;
        }
        
        $current_booking = $this->objScheduleModule->getUserBooking($chat_id, $schedule_id);
        
        if (!empty($current_booking) && isset($current_booking['booking_id'])) {
            if ($this->objScheduleModule->cancelBooking($current_booking['booking_id'])) {
                $sql = "INSERT INTO user_schedule_stats (id_user, id_bot, chat_id, id_schedule, reschedule_count) VALUES (?, ?, ?, ?, 1) ON DUPLICATE KEY UPDATE reschedule_count = reschedule_count + 1;";
                $this->objData->getPDO()->prepare($sql)->execute([$id_user, $id_bot, $chat_id, $schedule_id]);

                return $this->injectUserCounters($context);
            }
        }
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
     * @param array $params An associative array containing:
     *                     - 'chat_id' (string|int): The unique identifier for the chat session
     *                     - 'id_bot' (string|int): The unique identifier for the bot
     *                     - 'stepData' (mixed, optional): Data used to resolve which tag to increment
     * 
     * @return bool Returns true on successful counter increment, false if required parameters are missing
     * 
     * @throws PDOException If database operations fail
     * 
     * @example
     * $params = [
     *     'chat_id' => '12345',
     *     'id_bot' => '67890',
     *     'stepData' => ['step' => 'login', 'action' => 'validate']
     * ];
     * $result = $actionHandler->incrementAttemptCounter($params);
     * 
     * @since 1.0.0
     */
    public function incrementAttemptCounter($params)
    {
        $chat_id = $params['chat_id'];
        $id_bot = $params['id_bot'];
        $stepData = isset($params['stepData']) ? $params['stepData'] : null;

        if (empty($chat_id) || empty($id_bot)) {
            return false;
        }

        // Use helper to determine which tag to increment
        $tag_to_increment = $this->objHistory->resolveTag($stepData);

        // Get current tag counters from database
        $stmt = $this->objData->getPDO()->prepare(
            "SELECT current_try_with_tag FROM fsm_subscribers WHERE chat_id = ? AND id_bot = ?"
        );
        $stmt->execute(array($chat_id, $id_bot));
        $result = $stmt->fetch(PDO::FETCH_ASSOC);

        $tag_counters = array();
        if (!empty($result['current_try_with_tag'])) {
            $tag_counters = json_decode($result['current_try_with_tag'], true);
            if (!is_array($tag_counters)) {
                $tag_counters = array();
            }
        }

        // Increment the counter for this tag
        if (!isset($tag_counters[$tag_to_increment])) {
            $tag_counters[$tag_to_increment] = 1;
        } else {
            $tag_counters[$tag_to_increment] = (int)$tag_counters[$tag_to_increment] + 1;
        }

        // Update both current_try (for backward compatibility) and current_try_with_tag
        $stmt = $this->objData->getPDO()->prepare(
            "UPDATE fsm_subscribers
            SET current_try = IFNULL(current_try, 0) + 1,
                current_try_with_tag = ?
            WHERE chat_id = ? AND id_bot = ?"
        );
        $stmt->execute(array(
            json_encode($tag_counters, JSON_UNESCAPED_UNICODE),
            $chat_id,
            $id_bot
        ));

        log_to_file("[incrementAttemptCounter] Incremented tag '{$tag_to_increment}' to {$tag_counters[$tag_to_increment]} for chat_id={$chat_id}");
        
        // Save attempt count to scenario_variables (tag-specific)
        global $objFSM;
        if (isset($objFSM)) {
            $objFSM->saveScenarioVariable($chat_id, $id_bot, 'attempt_count', $tag_counters[$tag_to_increment], $tag_to_increment);
        }

        return true;
    }
    
    public function endAttempt($params)
    {
        return true;
    }

    // ===================================================================
    // --- ОСНОВНЫЕ ДЕЙСТВИЯ (Выполняют работу) ---
    // ===================================================================
    
    public function saveUserAnswer($params)
    {
        if (empty($params['historyData'])) {
            return false;
        }
        return $this->objHistory->saveFsmStep($params['historyData']);
    }

    public function banTGUser($context) {
        $chat_id = $context['chat_id'];
        $id_bot = $context['id_bot'];
        log_to_file("[Action: forbidScenario] Fired for chat_id: {$chat_id}, id_bot: {$id_bot}");

        $sql = "UPDATE subscribers SET is_banned = 1 WHERE chat_id = :chat_id AND id_bot = :id_bot";
        $stmt = $this->objData->getPDO()->prepare($sql);
        return $stmt->execute(['chat_id' => $chat_id, 'id_bot' => $id_bot]);
    }

    public function calculateAndShowResults($params)
    {
        $chat_id = $params['chat_id'];
        $id_scenario = $params['id_scenario'];
        $stepData = $params['stepData'];

        $stmt_bot = $this->objData->getPDO()->prepare("SELECT id_bot FROM scenarios WHERE id_scenario = ? LIMIT 1");
        $stmt_bot->execute(array($id_scenario));
        $bot_info = $stmt_bot->fetch(PDO::FETCH_ASSOC);
        if (!$bot_info) { return array('text' => 'Ошибка: бот не найден', 'score' => 0); }
        $id_bot = $bot_info['id_bot'];

        // Get total score for current step's tag
        $totalScore = $this->objHistory->getTotalScoreForTry($chat_id, $id_scenario, $stepData);

        $actions = !empty($stepData['actions_json']) ? json_decode($stepData['actions_json'], true) : array();
        $verdicts = array();
        foreach ($actions as $action) {
            if (isset($action['hook']) && $action['hook'] === 'finalize' && isset($action['params']['verdicts'])) {
                $verdicts = $action['params']['verdicts']; break;
            }
        }
        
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
        global $objFSM;
        if (isset($objFSM)) {
            $tag = $this->objHistory->resolveTag($stepData);
            $objFSM->saveScenarioVariable($chat_id, $id_bot, [
                'total_score' => $totalScore,
                'results' => trim($final_text)
            ], null, $tag);
        }
        
        return array(
            'results' => trim($final_text),
            'score' => $totalScore
        );
    }

    public function generateAndShowQuestionnaire($params)
    {
        // --- ПРОВЕРКА И ИНИЦИАЛИЗАЦИЯ ---
        log_to_file("[generateAndShowQuestionnaire] ENTERED");
        
        if (empty($params['chat_id']) || empty($params['id_scenario']) || empty($params['id_bot'])) {
            log_to_file("[generateAndShowQuestionnaire] EXIT - Missing required IDs.");
            return array('questionnaire' => 'Ошибка: не удалось получить ID для генерации анкеты.');
        }
        
        $chat_id = $params['chat_id'];
        $id_scenario = $params['id_scenario'];
        $id_bot = $params['id_bot'];
        $stepData = isset($params['stepData']) ? $params['stepData'] : null;
        $bot_timezone = TimezoneHelper::getBotTimezoneFromBotId($id_bot, $this->objBots);
        
        // Extract action params from nested structure (same as notifyAdmins)
        $action_params = isset($params['params']) ? $params['params'] : [];
        
        // Check if we need to save to Google Sheets
        $save_to_sheets = !empty($action_params['save_to_sheets']) && $action_params['save_to_sheets'] === true;
        
        // Only get Google credentials if needed
        $google_credentials = null;
        $spreadsheet_id = null;
        $sheet_id = null;
        
        if ($save_to_sheets) {
            $google_credentials = $params['context']['google_credentials'] ?? null;
            $spreadsheet_id = $this->extractSpreadsheetId($action_params['sheets_spreadsheet_id'] ?? '');
            $sheet_id = $action_params['sheets_sheet_id'] ?? '';
            
            // Validate that we have required Google settings
            if (empty($google_credentials) || empty($spreadsheet_id)) {
                log_to_file("[generateAndShowQuestionnaire] WARNING - Save to sheets enabled but missing credentials or spreadsheet ID");
                $save_to_sheets = false; // Disable if missing required data
            }
        }

        $resolved = $this->objHistory->resolveTagAndAttempt($chat_id, $id_scenario, $stepData);
        $primary_tag = $resolved['tag'];
        $last_try_number = $resolved['attempt'];

        if ($last_try_number === null || $last_try_number === 0) {
            log_to_file("[generateAndShowQuestionnaire] EXIT - No tries found for this user in this scenario with tag '{$primary_tag}'.");
            return array('questionnaire' => 'Анкета еще не заполнена.');
        }

        // --- ПОЛУЧЕНИЕ AI ASSESSMENT DATA (only if saving to sheets) ---
        $ai_overall_score = 0;
        $ai_verdict = '';
        $ai_strengths = '';
        $ai_weaknesses = '';
        $ai_questions_data = array();
        
        if ($save_to_sheets) {
            $ai_assessment_data = $this->objHistory->getAIAssessmentForTry($chat_id, $id_bot, $id_scenario, $stepData, false);
            
            $ai_overall_score = $ai_assessment_data['overall_score'] ?? 0;
            $ai_verdict = $ai_assessment_data['verdict'] ?? '';
            $ai_strengths = $ai_assessment_data['strengths'] ?? '';
            $ai_weaknesses = $ai_assessment_data['weaknesses'] ?? '';
            $ai_questions_data = $ai_assessment_data['questions'] ?? array();
            
            // Save AI assessment to scenario_variables (tag-specific: primary_tag)
            global $objFSM;
            if (isset($objFSM)) {
                $objFSM->saveScenarioVariable($chat_id, $id_bot, [
                    'ai_overall_score' => $ai_overall_score,
                    'ai_verdict' => $ai_verdict,
                    'ai_strengths' => $ai_strengths,
                    'ai_weaknesses' => $ai_weaknesses
                ], null, $primary_tag);
            }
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
 
        $stmt_history = $this->objData->getPDO()->prepare($sql);
        $stmt_history->execute(array(
            ':chat_id' => $chat_id,
            ':id_scenario' => $id_scenario,
            ':num_try' => $last_try_number,
            ':primary_tag' => $primary_tag
        ));
        $history_records = $stmt_history->fetchAll(PDO::FETCH_ASSOC);

        // --- ПОЛУЧЕНИЕ ДАННЫХ ПОДПИСЧИКА ---
        $stmt_sub = $this->objData->getPDO()->prepare("SELECT user_name, first_name FROM subscribers WHERE chat_id = ? AND id_bot = ? LIMIT 1");
        $stmt_sub->execute(array($chat_id, $id_bot));
        $subscriber_data = $stmt_sub->fetch(PDO::FETCH_ASSOC);

        $sql_booking = "
            SELECT ss.slot_time_start 
            FROM schedule_bookings as sb
            JOIN schedule_slots as ss ON sb.id_slot = ss.id
            WHERE sb.chat_id = ? AND sb.status = 'active'
            ORDER BY sb.id DESC 
            LIMIT 1
        ";
        $stmt_booking = $this->objData->getPDO()->prepare($sql_booking);
        $stmt_booking->execute(array($chat_id));
        $booking_data = $stmt_booking->fetch(PDO::FETCH_ASSOC);

        // --- СБОРКА ТЕКСТА АНКЕТЫ ---
        $questionnaire_parts = array();
        $questions_and_answers = array();
        $special_fields = array();
        $totalScore = $this->objHistory->getTotalScoreForTry($chat_id, $id_scenario, $stepData);

        // Spreadsheet data structure (only build if needed)
        $spreadsheet_data = null;
        if ($save_to_sheets) {
            $spreadsheet_data = array(
                'fixed_fields' => array(),
                'questions' => array()
            );
        }

        // ✅ Process booking data for interview datetime display
        $formatted_booking_time = '';
        if (!empty($booking_data) && !empty($booking_data['slot_time_start'])) {
            // Has booking - show the datetime
            $booking_dt = new DateTime($booking_data['slot_time_start'], new DateTimeZone('UTC'));
            $booking_dt->setTimezone(new DateTimeZone($bot_timezone));
            $formatted_booking_time = $booking_dt->format('d.m.Y в H:i');
        } else {
            // No booking - candidate failed
            $formatted_booking_time = 'Не прошел отбор';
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
                
                $user_choice_number = trim($record['answer']);
                $user_answer_text = trim($record['text_answer']);
                
                $score_for_answer = (int)$record['score'];
            
                // Get AI data for this specific question (only if saving to sheets)
                $ai_score = null;
                $ai_comment = null;
                
                // TODO: use create column headers for questions in spreadsheet and use them robustly when questions are deleted or reordered 
                if ($save_to_sheets) {
                    $state_key = $record['state_key'];
                    if (isset($ai_questions_data[$state_key])) {
                        $ai_score = $ai_questions_data[$state_key]['score'] ?? null;
                        $ai_comment = $ai_questions_data[$state_key]['comment'] ?? null;
                    }
                }

                if (!is_numeric($user_choice_number)) {
                    $clean_question = trim($raw_question_text);
                    $final_answer = $user_answer_text;
                } else {
                    $first_option_pos = -1;
                    if (preg_match('/(\s1[\.\)])/', $raw_question_text, $matches, PREG_OFFSET_CAPTURE)) { $first_option_pos = $matches[0][1]; }
                    $clean_question = ($first_option_pos !== -1) ? trim(substr($raw_question_text, 0, $first_option_pos)) : trim($raw_question_text);
                    $final_answer = $user_choice_number;
                    $lines = explode("\n", $question_part_with_html);
                    foreach ($lines as $line) {
                        $trimmed_line = trim(strip_tags($line));
                        if (preg_match('/^' . preg_quote($user_choice_number) . '[\.\)]\s*(.*)/', $trimmed_line, $match)) {
                            $final_answer = trim($match[1]);
                            break;
                        }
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
                            $spreadsheet_data['questions'][] = array(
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
            $questionnaire_parts[] = "📌<b>Дата и время собеседования:</b> " . htmlspecialchars($formatted_booking_time);
        } else {
            // ✅ Show failure status in questionnaire text too
            $questionnaire_parts[] = "📌<b>Статус:</b> Не прошел отбор";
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
        
        // Save questionnaire and total_score to scenario_variables (tag-specific)
        global $objFSM;
        if (isset($objFSM)) {
            $tag = $this->objHistory->resolveTag($stepData);
            $objFSM->saveScenarioVariable($chat_id, $id_bot, [
                'questionnaire' => $final_text,
                'total_score' => $totalScore
            ], null, $tag);
        }

        // BUILD COMPLETE SPREADSHEET BUNDLE (only if saving to sheets)
        if ($save_to_sheets && $spreadsheet_data !== null) {
            $spreadsheet_data['fixed_fields'] = array(
                'submission_date' => $now->format('d.m.Y H:i:s'),
                'chat_id' => $chat_id,
                'telegram_first_name' => $subscriber_data['first_name'] ?? '',
                'telegram_username' => $subscriber_data['user_name'] ?? '',
                'fio' => $special_fields['ФИО'] ?? '',
                'phone' => $special_fields['Телефон'] ?? '',
                'email' => $special_fields['Email'] ?? '',
                'interview_datetime' => $formatted_booking_time ?? '',
                'total_score' => $totalScore,
                'ai_overall_score' => $ai_overall_score,
                'ai_verdict' => $ai_verdict,
                'ai_strengths' => $ai_strengths,
                'ai_weaknesses' => $ai_weaknesses
            );
            
            try {
                $this->saveToGoogleSheets(
                    $google_credentials,
                    $spreadsheet_id,
                    $sheet_id,
                    $spreadsheet_data
                );
                
            } catch (Exception $e) {
                log_to_file("[generateAndShowQuestionnaire] ERROR saving to Google Sheets: " . $e->getMessage());
            }
        }

        return array('questionnaire' => $final_text);
    }
 
    public function notifyAdmins($params)
    {
        log_to_file("[notifyAdmins] ENTERED");

        if (empty($params['params']['chat_ids']) || !is_array($params['params']['chat_ids']) || empty($params['context'])) {
            log_to_file("[notifyAdmins] EXITING: 'chat_ids' is not a valid array or context is missing.");
            return false;
        }

        $template = !empty($params['params']['message_template']) ? $params['params']['message_template'] : '';
        $context = $params['context'];
        
        // ПОДГОТОВКА ПЕРЕМЕННЫХ ДЛЯ ЗАМЕНЫ
        $placeholders = [];
        $values = [];

        // СПЕЦИАЛЬНАЯ ОБРАБОТКА ДАННЫХ ПОЛЬЗОВАТЕЛЯ
        // Извлекаем вложенный массив с данными пользователя, если он есть
        $user_info = isset($params['user_info']) && is_array($params['user_info']) ? $params['user_info'] : [];
        
        // Вручную добавляем переменные пользователя, чтобы они всегда были
        $placeholders[] = '{user_firstname}';
        $values[] = isset($user_info['first_name']) ? $user_info['first_name'] : 'Гость';

        $placeholders[] = '{user_lastname}';
        $values[] = isset($user_info['last_name']) ? $user_info['last_name'] : '';

        $placeholders[] = '{username}';
        $values[] = isset($user_info['username']) ? '@' . $user_info['username'] : '';
        
        $placeholders[] = '{user_id}';
        $values[] = isset($user_info['id']) ? $user_info['id'] : 'N/A';

        // ДИНАМИЧЕСКАЯ ОБРАБОТКА ВСЕХ ОСТАЛЬНЫХ ПЕРЕМЕННЫХ
        // Автоматически собираем все, что лежит в "рюкзаке" (results, total_score, chat_id, questionnaire и т.д.)
        foreach ($context as $key => $value) {
            // Пропускаем массивы (например, сам user_info) и уже обработанные ключи
            if (!is_array($value) && !in_array('{' . $key . '}', $placeholders)) {
                $placeholders[] = '{' . $key . '}';
                $values[] = $value;
            }
        }
        
        // ПОДГОТОВКА ТЕКСТА СООБЩЕНИЯ
        $message_to_send = str_replace($placeholders, $values, $template);

        // РАЗБИЕНИЕ СООБЩЕНИЯ НА ЧАСТИ
        // Резервируем место для заголовков и индикаторов продолжения
        $reserved_space = 150; // ~100 символов на заголовок + ~50 на индикатор продолжения
        $telegram_limit = 4000; // Real limit (with some safety margin from 4096)
        $effective_chunk_size = $telegram_limit - $reserved_space;
        if (strlen($message_to_send) <= $telegram_limit) {
            $message_chunks = [$message_to_send]; // No splitting needed
        } else {
            $message_chunks = $this->splitMessageIntoChunks($message_to_send, $effective_chunk_size);
        }

        // ОБРАБОТКА ПОЛУЧАТЕЛЕЙ И ОТПРАВКА
        $chat_ids_from_constructor = $params['params']['chat_ids'];

        foreach ($chat_ids_from_constructor as $recipient_entry) {
            // Применяем замену переменных к КАЖДОМУ ID получателя
            $processed_recipient_id = str_replace($placeholders, $values, $recipient_entry);
            $processed_recipient_id = trim($processed_recipient_id);
            
            if (is_numeric($processed_recipient_id)) {
                // Отправляем каждую часть сообщения
                foreach ($message_chunks as $chunk_index => $chunk) {
                    $chunk_header = "";
                    $chunk_footer = "";
                    
                    // Добавляем заголовок и индикаторы продолжения только для многочастных сообщений
                    if (count($message_chunks) > 1) {
                        $chunk_header = "📄 Часть " . ($chunk_index + 1) . "/" . count($message_chunks);
                        
                        // Добавляем индикатор начала продолжения (кроме первого чанка)
                        if ($chunk_index > 0) {
                            $chunk_header .= "\n<i>⬅️ Продолжение...</i>";
                        }
                        
                        $chunk_header .= "\n\n";
                        
                        // Добавляем индикатор продолжения в конец (кроме последнего чанка)
                        if ($chunk_index < count($message_chunks) - 1) {
                            $chunk_footer = "\n\n<i>➡️ Продолжение в следующем сообщении...</i>";
                        }
                    }
                    
                    $final_chunk = $chunk_header . $chunk . $chunk_footer;
                    $this->objTGbot->sendMessage($this->token, $processed_recipient_id, $final_chunk, null, ['parse_mode' => 'HTML']);
                    
                    // Небольшая пауза между сообщениями, чтобы избежать rate limiting
                    if (count($message_chunks) > 1 && $chunk_index < count($message_chunks) - 1) {
                        usleep(500000); // 0.5 секунды
                    }
                }
            }
        }
        return true;
    }

    /**
     * Assess questionnaire using AI
     * Sends user answers to AI and expects structured JSON response
     */
    public function assessQuestionnaireWithAi($context)
    {
        log_to_file('[assessQuestionnaireWithAi] : ENTERED');
        
        $chat_id = $context['chat_id'];
        $id_bot = $context['id_bot'];
        $id_scenario = $context['id_scenario'];
        $stepData = isset($context['stepData']) ? $context['stepData'] : null;
        
        try {
            // Send typing action to Telegram to indicate processing
            $this->objTGbot->sendChatAction($this->token, $chat_id, 'typing');
            
            // Get user's answers from history
            $userAnswers = $this->getUserAnswers($chat_id, $id_scenario, true, $stepData);
            if (empty($userAnswers)) {
                log_to_file('[ActionHandler] assessQuestionnaireWithAi: No user answers found.');
                return ['ai_assessment_error' => 'No answers to assess'];
            }
            
            // Get num_try from the first answer record
            $num_try = isset($userAnswers[0]['num_try']) ? (int)$userAnswers[0]['num_try'] : null;
            $primary_tag = isset($userAnswers[0]['primary_tag']) ? $userAnswers[0]['primary_tag'] : 'default';
            
            // Build prompt with user answers
            $completePrompt = $this->buildAIPrompt($userAnswers);
            
            // Call AI based on model selection
            $aiResult = $this->callAIModel($context, $completePrompt);
            
            if (!$aiResult['success']) {
                log_to_file('[ActionHandler] assessQuestionnaireWithAi: AI call failed - ' . $aiResult['error']);
                return ['ai_assessment_error' => $aiResult['error']];
            }
            
            // Parse JSON response with validation
            $assessmentData = $this->parseAIResponse($aiResult['response']);
            
            if ($assessmentData === null) {
                log_to_file('[ActionHandler] assessQuestionnaireWithAi: Failed to parse AI response as JSON.');
                return ['ai_assessment_error' => 'Invalid AI response format'];
            }
        
            // Validate JSON structure
            if (!isset($assessmentData['overall_score']) || !isset($assessmentData['questions'])) {
                log_to_file('[ActionHandler] assessQuestionnaireWithAi: JSON missing required fields.');
                return ['ai_assessment_error' => 'AI response missing required data'];
            }
            
            // Save assessment to database
            $this->saveAIAssessment($chat_id, $id_bot, $id_scenario, $num_try, $primary_tag, $assessmentData);
            
            // Update history records with AI scores
            $this->updateHistoryWithAIScores($assessmentData, $userAnswers);
            
            // Flatten data for easy variable access in scenarios
            $flattenedData = $this->objHistory->flattenAssessmentData($assessmentData);
            
            return array_merge(
                ['ai_assessment_success' => true],
                $flattenedData
            );
            
        } catch (Exception $e) {
            log_to_file('[ActionHandler] assessQuestionnaireWithAi: Exception - ' . $e->getMessage());
            return ['ai_assessment_error' => 'System error: ' . $e->getMessage()];
        }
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
            $chunk = substr($remaining_message, 0, $chunk_end_pos);
            
            // Закрываем незакрытые HTML теги в конце чанка
            $chunk = $this->closeOpenHtmlTags(trim($chunk));
            $chunks[] = $chunk;
            
            // Обновляем оставшуюся часть сообщения
            $remaining_message = substr($remaining_message, $chunk_end_pos);
            
            // Добавляем открывающие теги в начало следующего чанка, если нужно
            $remaining_message = $this->addOpeningTagsToStart($chunk, $remaining_message);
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
            $text_message_id = $sentTextMessage['result']['message_id'];
            if (function_exists('fastcgi_finish_request')) {
                fastcgi_finish_request();
            }
            /* sleep(4);
            $sentStickerMessage = $this->objTGbot->sendSticker($this->token, $chat_id, self::DELETION_EFFECT_STICKER_ID);
            $this->objTGbot->deleteMessage($this->token, $chat_id, $text_message_id);
            if (isset($sentStickerMessage['ok']) && $sentStickerMessage['ok'] === true && isset($sentStickerMessage['result']['message_id'])) {
                $sticker_message_id = $sentStickerMessage['result']['message_id'];
                usleep(1500000);
                $this->objTGbot->deleteMessage($this->token, $chat_id, $sticker_message_id);
            } */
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
        // NOTE: primary_tag is virtual - extract from block_tags JSON or use 'default'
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

        $stmt_history = $this->objData->getPDO()->prepare($sql);
        $stmt_history->execute(array(
            ':chat_id' => $chat_id,
            ':id_scenario' => $id_scenario,
            ':num_try' => $last_try_number,
            ':primary_tag' => $primary_tag
        ));
        $history_records = $stmt_history->fetchAll(PDO::FETCH_ASSOC);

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
     * Call appropriate AI model
     * 
     * @param array $context Full context including params, google_credentials, google_location
     * @param string $userPrompt The user/content prompt
     * @param string $systemPrompt The system/instruction prompt
     * @return array ['success' => bool, 'response' => string, 'error' => string|null]
     */
    private function callAIModel($context, $userPrompt)
    {
        // Extract AI configuration from context
        $params = isset($context['params']) ? $context['params'] : [];
        $model = isset($params['model']) ? $params['model'] : 'gemini-2.5-pro';
        $systemPrompt = isset($params['system_prompt']) ? $params['system_prompt'] : '';
        
        // Validate parameters
        if (empty($systemPrompt)) {
            log_to_file('[ActionHandler] callAIModel: Missing system_prompt parameter.');
            return ['ai_assessment_error' => 'Configuration error: missing system prompt'];
        }
        
        // Get credentials from context (from scenarios table)
        $google_credentials = isset($context['google_credentials']) ? $context['google_credentials'] : null;
        $google_location = isset($context['google_location']) ? $context['google_location'] : null;
        
        switch ($model) {
            case 'gemini-2.5-pro':
                require_once(__DIR__ . '/ai_models/GeminiConnector.php');
                
                // Pass credentials to connector
                $connector = new GeminiConnector($google_credentials, $google_location);
                
                return $connector->generateContent($userPrompt, $systemPrompt, 0.2);
                
            case 'gpt-3.5-turbo':
                // Future implementation
                return [
                    'success' => false,
                    'error' => 'GPT-3.5 integration not yet implemented'
                ];
                
            case 'claude-sonnet':
                // Future implementation
                return [
                    'success' => false,
                    'error' => 'Claude integration not yet implemented'
                ];
                
            default:
                return [
                    'success' => false,
                    'error' => 'Unknown AI model: ' . $model
                ];
        }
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
    private function saveAIAssessment($chat_id, $id_bot, $id_scenario, $num_try, $primary_tag, $assessmentData)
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
            (chat_id, id_bot, id_scenario, num_try, primary_tag, assessment_data, overall_score, verdict, strengths, weaknesses, questions, created_at)
            VALUES 
            (:chat_id, :id_bot, :id_scenario, :num_try, :primary_tag, :assessment_data, :overall_score, :verdict, :strengths, :weaknesses, :questions, :created_at)
            ON DUPLICATE KEY UPDATE
            assessment_data = VALUES(assessment_data),
            overall_score = VALUES(overall_score),
            verdict = VALUES(verdict),
            strengths = VALUES(strengths),
            weaknesses = VALUES(weaknesses),
            questions = VALUES(questions),
            created_at = VALUES(created_at)
        ';
        
        try {
            // Get fresh connection after long AI call
            $pdo = $this->objHistory->objDatabase->getFreshConnection();
            
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':chat_id' => $chat_id,
                ':id_bot' => $id_bot,
                ':id_scenario' => $id_scenario,
                ':num_try' => $num_try,
                ':primary_tag' => $primary_tag,
                ':assessment_data' => json_encode($assessmentData, JSON_UNESCAPED_UNICODE),
                ':overall_score' => $overall_score,
                ':verdict' => $verdict,
                ':strengths' => $strengths,
                ':weaknesses' => $weaknesses,
                ':questions' => $questions,
                ':created_at' => $created_at
            ]);
            
        } catch (PDOException $e) {
            log_to_file('[ActionHandler] saveAIAssessment: Failed to save - ' . $e->getMessage());
        }
    }

    /**
     * Update history records with AI scores for each question
     */
    private function updateHistoryWithAIScores($assessmentData, $userAnswers)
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
            $pdo = $this->objHistory->objDatabase->getFreshConnection();
            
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
                    
                    // Update the history record with AI score and comment
                    $updateSql = 'UPDATE fsm_states_history SET ai_score = :ai_score, ai_comment = :ai_comment WHERE id = :id';
                    
                    $stmt = $pdo->prepare($updateSql);
                    $stmt->execute([
                        ':ai_score' => $aiScore,
                        ':ai_comment' => $aiComment,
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
     * Save questionnaire data to Google Sheets
     * 
     * @param string $google_credentials_json - JSON string of service account credentials
     * @param string $spreadsheet_id - Google Sheets spreadsheet ID
     * @param string $sheet_id - Sheet name or ID
     * @param array $spreadsheet_data - Data bundle with fixed_fields and questions
     * @throws Exception on failure
     */
    private function saveToGoogleSheets($google_credentials_json, $spreadsheet_id, $sheet_id, $spreadsheet_data)
    {
        if (empty($google_credentials_json) || empty($spreadsheet_id) || empty($spreadsheet_data)) {
            throw new Exception('Missing required parameters for Google Sheets');
        }
        
        // --- GET ACCESS TOKEN ---
        $credentials = json_decode($google_credentials_json, true);
        
        if (!$credentials || !isset($credentials['private_key'], $credentials['client_email'], $credentials['token_uri'])) {
            throw new Exception('Invalid Google credentials format');
        }
        
        // Create JWT
        $header = ['alg' => 'RS256', 'typ' => 'JWT'];
        $header_encoded = rtrim(strtr(base64_encode(json_encode($header)), '+/', '-_'), '=');
        
        $iat = time();
        $exp = $iat + 3600;
        $claim_set = [
            'iss' => $credentials['client_email'],
            'scope' => 'https://www.googleapis.com/auth/spreadsheets',
            'aud' => $credentials['token_uri'],
            'exp' => $exp,
            'iat' => $iat
        ];
        $claim_set_encoded = rtrim(strtr(base64_encode(json_encode($claim_set)), '+/', '-_'), '=');
        
        // Sign JWT
        $signature = '';
        if (!openssl_sign("$header_encoded.$claim_set_encoded", $signature, $credentials['private_key'], 'sha256')) {
            throw new Exception('Failed to sign JWT token');
        }
        $signature_encoded = rtrim(strtr(base64_encode($signature), '+/', '-_'), '=');
        
        $jwt = "$header_encoded.$claim_set_encoded.$signature_encoded";
        
        // Exchange JWT for access token
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $credentials['token_uri']);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query([
            'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
            'assertion' => $jwt
        ]));
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        
        $response_json = curl_exec($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        if ($http_code != 200) {
            throw new Exception("Failed to get access token (HTTP {$http_code}): {$response_json}");
        }
        
        $response = json_decode($response_json, true);
        $access_token = $response['access_token'] ?? null;
        
        if (!$access_token) {
            throw new Exception('No access token in response');
        }
        
        // --- BUILD ROW DATA ---
        $fixed = $spreadsheet_data['fixed_fields'];
        $questions = $spreadsheet_data['questions'];
        
        // Start with fixed columns
        $row = [
            $fixed['submission_date'] ?? '',
            $fixed['chat_id'] ?? '',
            $fixed['telegram_first_name'] ?? '',
            $fixed['telegram_username'] ?? '',
            $fixed['fio'] ?? '',
            $fixed['phone'] ?? '',
            $fixed['email'] ?? '',
            $fixed['interview_datetime'] ?? '',
            $fixed['total_score'] ?? 0,
            $fixed['ai_overall_score'] ?? 0,
            $fixed['ai_verdict'] ?? '',
            $fixed['ai_strengths'] ?? '',
            $fixed['ai_weaknesses'] ?? ''
        ];
        
        // Add dynamic question columns (5 columns per question)
        foreach ($questions as $q) {
            $row[] = $q['state_key']; // Question number
            $row[] = $q['question'];      // Question text
            $row[] = $q['answer'];         // Answer
            $row[] = $q['score'];          // Score
            $row[] = $q['ai_score'] ?? ''; // AI Score
            $row[] = $q['ai_comment'] ?? ''; // AI Comment
        }
        
        // --- DETERMINE SHEET NAME ---
        $sheet_name = !empty($sheet_id) ? $sheet_id : 'Sheet1';
        $range = "'{$sheet_name}'!A2";

        $encoded_range = rawurlencode($range);
        
        // --- APPEND ROW TO SHEET ---
        $api_url = "https://sheets.googleapis.com/v4/spreadsheets/{$spreadsheet_id}/values/{$encoded_range}:append";
        
        // Add gid parameter if using numeric sheet ID
        $api_url .= "?valueInputOption=RAW&insertDataOption=INSERT_ROWS";
        
        $post_data = json_encode([
            'values' => [$row]
        ]);
        
        $headers = [
            'Authorization: Bearer ' . $access_token,
            'Content-Type: application/json'
        ];
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $api_url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $post_data);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_TIMEOUT, 60);
        
        $response = curl_exec($ch);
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
}