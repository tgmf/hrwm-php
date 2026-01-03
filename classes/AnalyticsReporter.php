<?php
// Файл: classes/AnalyticsReporter.php (Финальная, полная и СОВМЕСТИМАЯ со старыми версиями PHP)

require_once __DIR__ . '/../logger.php';

class AnalyticsReporter
{
    private $objData;
    private $objAnalytics;
    private $objBots;
    private $objTGbot;
    private $config;

    public function __construct($config, $objData, $objAnalytics, $objBots, $objTGbot)
    {
        $this->config = $config;
        $this->objData = $objData;
        $this->objAnalytics = $objAnalytics;
        $this->objBots = $objBots;
        $this->objTGbot = $objTGbot;
    }


	/*
		обновляет дашбоарды в группе
	*/
    public function generateAnalyticsReport(
		$bot_token, 		// токен бота
		$group_chat_id, 	// chat_id группы 
		$id_bot, 			// id бота
		$id_user			// id владельца бота 
	)
    {
        // Load thread_id from scenario
        $sql_thread = 'SELECT thread_ids FROM scenarios WHERE id_bot = :id_bot LIMIT 1';
        $thread_data = $this->objData->Query($sql_thread, ['id_bot' => $id_bot], false, true);
        
        $analytics_thread_id = null;
        if (!empty($thread_data['thread_ids'])) {
            $thread_ids_array = json_decode($thread_data['thread_ids'], true);
            $analytics_thread_id = $thread_ids_array['analytics'] ?? null;
        }

		// генерировать дашборды 
        $report_text = $this->generateAnalyticsText(
			$id_bot, 
			$id_user
		);
		//echo 'report_text: '.$report_text.'<br><br>';
		
        $message_type = 'analytics_report_' . $id_bot;
		$this->postOrUpdateMessage($bot_token, $group_chat_id, $message_type, $report_text, $analytics_thread_id);
    }


	/*
		генерирует дашбоарды 
	*/
    private function generateAnalyticsText(
		$id_bot, 
		$id_user
	)
    {
		
        // --- Общая информация о боте ---
         $bot_info_array = $this->objBots->getAllAboutBot($id_bot);
         $bot_name = !empty($bot_info_array) && isset($bot_info_array[0]['bot_name_user']) ? $bot_info_array[0]['bot_name_user'] : 'Бот #' . $id_bot;
		//$bot_name = 'Аналитика для бота #' . $id_bot; // Временное имя для теста
		

        $header = "📊 <b>Аналитика по боту: {$bot_name}</b>\n";
        $bot_timezone = TimezoneHelper::getBotTimezoneFromBotId($id_bot, $this->objBots);
        $current_time_in_bot_tz = TimezoneHelper::formatForDisplay(
            date('Y-m-d H:i:s'), 
            $bot_timezone, 
            'd.m.Y H:i'
        );
        
        // --- Calculate timezone objects once for efficiency ---
        $server_tz = new DateTimeZone(TimezoneHelper::getServerTimezone());
        $bot_tz = new DateTimeZone($bot_timezone);
        $now = new DateTime('now', new DateTimeZone('UTC'));
        $bot_offset_hours = $bot_tz->getOffset($now) / 3600;
        $server_offset_hours = $server_tz->getOffset($now) / 3600;
        $offset_hours = $bot_offset_hours - $server_offset_hours;

        $header .= "<i>Отчет обновлен: " . $current_time_in_bot_tz . "</i>";

        // --- Используем рабочие методы для получения данных ---
        $total_subscribers = $this->objAnalytics->getSubscribersCount($id_user, $id_bot);
        $banned_users = $this->objAnalytics->getBannedUsersCount($id_user, $id_bot);
        
        $scenarios = $this->getScenariosForBot($id_bot);
        $questionnaire_starters = 0;
        if (!empty($scenarios)) {
            foreach ($scenarios as $scenario) {
                $questionnaire_starters += $this->objAnalytics->getQuestionnaireStartersCount($id_bot, $scenario['id_scenario']);
            }
        }
        
        $cancellation_users = $this->objAnalytics->getCancellationUsersCount($id_bot);
        $reschedule_users = $this->objAnalytics->getRescheduleUsersCount($id_bot);

        // --- Данные для новой воронки ---
        $unique_failed_candidates = $this->getUniqueFailedCandidatesCount($id_bot);
        $active_booking_users = $this->getUniqueBookingCandidatesCount($id_bot);

        $total_booking_candidates = $active_booking_users + $cancellation_users;
        
        $stuck_steps_raw = $this->getStuckStepsSummary($id_bot);
		
		
        $stuck_users = 0;
        if (!empty($stuck_steps_raw)) {
            foreach ($stuck_steps_raw as $row) {
                $stuck_users += (int)$row['stuck_count'];
            }
        }

        // --- Расчет конверсий ---
        $calculate_conversion = function($numerator, $denominator) {
            if (empty($denominator)) return 0;
            return round(($numerator / $denominator) * 100, 1);
        };
        
        $conv_to_anketa = $calculate_conversion($questionnaire_starters, $total_subscribers);
        $conv_to_fail = $calculate_conversion($unique_failed_candidates, $questionnaire_starters);
        $conv_to_booking = $calculate_conversion($total_booking_candidates, $questionnaire_starters);
        $conv_to_cancellation = $calculate_conversion($cancellation_users, $total_booking_candidates);
        $conv_to_stuck = $calculate_conversion($stuck_users, $total_subscribers);

        // --- Прогресс-бары ---
        $bar_total = $this->createProgressBar(100);
        $bar_anketa = $this->createProgressBar($conv_to_anketa);
        $bar_fail = $this->createProgressBar($conv_to_fail, 'red');
        $bar_booking = $this->createProgressBar($conv_to_booking, 'green');
        $bar_cancellation = $this->createProgressBar($conv_to_cancellation, 'red');
        $bar_stuck = $this->createProgressBar($conv_to_stuck, 'blue');

        // --- Получение данных для остальных блоков ---
        $average_total_score = $this->getAverageTotalScorePerValidAttempt($id_bot);
        $average_time_seconds = $this->getAverageCompletionTime($id_bot);
		
        $question_time_data = $this->getQuestionTimeAnalytics($id_bot);
		
        $avg_time_per_question = $question_time_data['overall_average'];
        $slowest_questions = $question_time_data['top_slowest'];
        $cancellation_reasons = $this->getInterviewCancellationReasons($id_bot);
        $raw_failed_answers = $this->getFailedAnswersSummary($id_bot);
        $all_time_activity_data = $this->getCandidateActivityData($id_bot, $offset_hours);
        $weekly_activity_data = $this->getCandidateActivityDataForCurrentWeek($id_bot, $offset_hours);
        $popular_booking_days = $this->getPopularBookingDays($id_bot, $offset_hours);
        $popular_booking_intervals = $this->getPopularBookingIntervals($id_bot, $offset_hours);
        $avg_time_to_start_seconds = $this->getAverageTimeToStartQuestionnaire($id_bot, $offset_hours);
        $median_time_to_start_seconds = $this->getMedianTimeToStartQuestionnaire($id_bot, $offset_hours);
        $toxicity_analysis = $this->getQuestionToxicityAnalysis($id_bot);

        // --- [ИЗМЕНЕНО] Получение расширенных данных по активности и бронированиям ---
        $activity_stats = $this->getActivityAndBookingStats($id_bot, $offset_hours);
        
        // --- Сборка отчета в нужном порядке ---
        $body = "\n\n<b>📈 Воронка кандидатов:</b>\n";
        $body .= "Старт: <b>{$total_subscribers}</b> (100%)\n{$bar_total}\n";
        $body .= "Анкета: <b>{$questionnaire_starters}</b> ({$conv_to_anketa}%)\n{$bar_anketa}\n";
        $body .= "Отсеялись: <b>{$unique_failed_candidates}</b> ({$conv_to_fail}%)\n{$bar_fail}\n";
        $body .= "Записались: <b>{$total_booking_candidates}</b> ({$conv_to_booking}%)\n{$bar_booking}\n";
        $body .= "Отменили: <b>{$cancellation_users}</b> ({$conv_to_cancellation}%)\n{$bar_cancellation}\n";
        $body .= "Застряли: <b>{$stuck_users}</b> ({$conv_to_stuck}%)\n{$bar_stuck}\n";

        if (!empty($all_time_activity_data) || !empty($weekly_activity_data)) {
            
            // --- [ИЗМЕНЕНО] Формирование нового блока с конверсиями по активности ---
            $nw_stats = $activity_stats['night_weekend'];
            $wd_stats = $activity_stats['weekday_day'];
            
            $nw_conversion = $calculate_conversion($nw_stats['booked'], $nw_stats['total']);
            $wd_conversion = $calculate_conversion($wd_stats['booked'], $wd_stats['total']);

            $heatmap_header = "📅 <b>Активность (Все время / Тек. неделя)</b>\n";
            $heatmap_header .= "Ночью/в выходные: <b>{$nw_stats['total']}</b> чел (<b>{$nw_conversion}%</b>)\n";
            $heatmap_header .= "В будни днем: <b>{$wd_stats['total']}</b> чел (<b>{$wd_conversion}%</b>)\n";

            $body .= "\n\n" . $heatmap_header . $this->createCombinedActivityHeatmap($all_time_activity_data, $weekly_activity_data);
        }

        $avg_minutes = floor($average_time_seconds / 60);
        $avg_seconds = $average_time_seconds % 60;
        $formatted_avg_time_total = $avg_minutes . " мин " . $avg_seconds . " сек";
        $formatted_avg_time_per_q = round($avg_time_per_question, 1) . " сек";
        
        $time_to_start_hours = floor($avg_time_to_start_seconds / 3600);
        $time_to_start_minutes = floor(($avg_time_to_start_seconds % 3600) / 60);
        $formatted_avg_time_to_start = ($time_to_start_hours > 0 ? $time_to_start_hours . " ч " : "") . $time_to_start_minutes . " мин";
        
        $median_time_hours = floor($median_time_to_start_seconds / 3600);
        $median_time_minutes = floor(($median_time_to_start_seconds % 3600) / 60);
        $formatted_median_time_to_start = ($median_time_hours > 0 ? $median_time_hours . " ч " : "") . $median_time_minutes . " мин";

        $body .= "\n\n<b>📋 Дополнительные метрики:</b>\n";
        //$body .= "• Средний балл (успешных): <b>" . round($average_total_score, 2) . "</b>\n";
        $body .= "• Среднее время анкеты: <b>" . $formatted_avg_time_total . "</b>\n";
        $body .= "• Среднее время на ответ: <b>" . $formatted_avg_time_per_q . "</b>\n";
        $body .= "• Переносов: <b>{$reschedule_users}</b> чел.\n";
        $body .= "• Бан: <b>{$banned_users}</b> чел.\n\n";
        $body .= "<b>Скорость реакции кандидатов:</b>\n";
        $body .= "• Среднее время до старта: <b>" . $formatted_avg_time_to_start . "</b>\n";
        $body .= "• Медианное время до старта: <b>" . $formatted_median_time_to_start . "</b>\n";
        $body .= "<i>(Это значит, что половина кандидатов начинает анкету быстрее, чем за " . $formatted_median_time_to_start . ")</i>";

        if (!empty($popular_booking_days) || !empty($popular_booking_intervals)) {
            $body .= "\n\n<b>🗓️ Популярное время для записи:</b>\n";
            if (!empty($popular_booking_days)) {
                $body .= "<u>По дням недели:</u>\n";
                $day_map = array(
                    'Monday' => 'Понедельник', 'Tuesday' => 'Вторник', 'Wednesday' => 'Среда',
                    'Thursday' => 'Четверг', 'Friday' => 'Пятница', 'Saturday' => 'Суббота', 'Sunday' => 'Воскресенье'
                );
                foreach ($popular_booking_days as $day) {
                    $day_name_ru = isset($day_map[$day['day_name']]) ? $day_map[$day['day_name']] : $day['day_name'];
                    $body .= "• " . $day_name_ru . ": <b>" . $day['booking_count'] . "</b> чел.\n";
                }
            }
            if (!empty($popular_booking_intervals)) {
                $body .= "<u>По времени суток:</u>\n";
                foreach ($popular_booking_intervals as $interval) {
                    $body .= "• " . $interval['time_interval'] . ": <b>" . $interval['booking_count'] . "</b> чел.\n";
                }
            }
        }

        $merged_answers = array();
        if (!empty($raw_failed_answers) && is_array($raw_failed_answers)) {
            foreach ($raw_failed_answers as $item) {
                $raw_question = $item['text_info_block'];
                $pos = strpos($raw_question, '<b>');
                $cleaned_question = ($pos !== false) ? substr($raw_question, $pos) : $raw_question;
                $cleaned_answer = trim($item['text_answer']);
                $key = md5(trim($cleaned_question) . '|' . $cleaned_answer);
                if (!isset($merged_answers[$key])) {
                    $merged_answers[$key] = array('question' => $cleaned_question, 'answer' => $cleaned_answer, 'count' => 0);
                }
                $merged_answers[$key]['count'] += (int)$item['fail_count'];
            }
            usort($merged_answers, function($a, $b) {
                if ($a['count'] == $b['count']) { return 0; }
                return ($a['count'] < $b['count']) ? 1 : -1;
            });
        }
        if (!empty($merged_answers)) {
            $body .= "\n\n<b>🚫 Провальные ответы кандидатов:</b>\n";
            foreach (array_slice($merged_answers, 0, 3) as $item) {
                $question_text = preg_replace('/\s+/', ' ', strip_tags($item['question']));
                if (mb_strlen($question_text, 'UTF-8') > 40) { $question_text = mb_substr($question_text, 0, 40, 'UTF-8') . '...'; }
                $answer_text = preg_replace('/\s+/', ' ', strip_tags($item['answer']));
                if (mb_strlen($answer_text, 'UTF-8') > 50) { $answer_text = mb_substr($answer_text, 0, 50, 'UTF-8') . '...'; }
                $fail_count = $item['count'];
                $body .= "• Ответ <i>\"" . htmlspecialchars($answer_text, ENT_QUOTES, 'UTF-8') . "\"</i>";
                $body .= " (вопрос: \"" . htmlspecialchars($question_text, ENT_QUOTES, 'UTF-8') . "\")";
                $body .= " - <b>" . $fail_count . "</b> чел.\n";
            }
        }
        
        if (!empty($slowest_questions)) {
            $body .= "\n\n<b>⏳ Вопросы, вызывающие задержку:</b>\n";
            foreach($slowest_questions as $question_text => $avg_time) {
                $q_text = preg_replace('/\s+/', ' ', strip_tags($question_text));
                if (mb_strlen($q_text, 'UTF-8') > 50) { $q_text = mb_substr($q_text, 0, 50, 'UTF-8') . '...'; }
                $q_minutes = floor($avg_time / 60);
                $q_seconds = (int)$avg_time % 60;
                $body .= "• (<i>" . $q_minutes . " мин " . $q_seconds . " сек</i>) - \"" . htmlspecialchars($q_text, ENT_QUOTES, 'UTF-8') . "\"\n";
            }
        }
        
        if (!empty($toxicity_analysis)) {
            $body .= "\n\n<b>🚧 Вопросы, после которых падает успешность:</b>\n";
            foreach($toxicity_analysis as $item) {
                $q_text = $item['question_text'];
                $drop_percentage = round($item['success_drop'] * 100);

                if (mb_strlen($q_text, 'UTF-8') > 50) { $q_text = mb_substr($q_text, 0, 50, 'UTF-8') . '...'; }
                
                $body .= "• (падение на <b>" . $drop_percentage . "%</b>) - \"" . htmlspecialchars($q_text, ENT_QUOTES, 'UTF-8') . "\"\n";
            }
        }

        if (!empty($cancellation_reasons)) {
            $body .= "\n\n<b>❌ Причины отмен собеседований:</b>\n";
            foreach ($cancellation_reasons as $reason) {
                $reason_text = htmlspecialchars($reason['answer'], ENT_QUOTES, 'UTF-8');
                $reason_count = $reason['reason_count'];
                $body .= "• <i>\"" . $reason_text . "\"</i> - <b>" . $reason_count . "</b> чел.\n";
            }
        }
        
//         if (!empty($stuck_steps_raw)) {
//             $body .= "\n\n<b>📌 Шаги, на которых застряли кандидаты:</b>\n";
//             $count = 0;
//             foreach ($stuck_steps_raw as $item) {
//                 if ($count >= 5) break;
                
//                 $step_text = $item['step_text'];
//                 $stuck_count = $item['stuck_count'];
                
//                 $clean_text = trim(preg_replace('/\s+/', ' ', strip_tags($step_text)));
//                 if (empty($clean_text)) {
//                     $clean_text = "Шаг без текста";
//                 }
                
//                 if (mb_strlen($clean_text, 'UTF-8') > 60) {
//                     $clean_text = mb_substr($clean_text, 0, 60, 'UTF-8') . '...';
//                 }
                
//                 $body .= "• \"" . htmlspecialchars($clean_text, ENT_QUOTES, 'UTF-8') . "\"";
//                 $body .= " - <b>" . $stuck_count . "</b> чел.\n";
//                 $count++;
//             }
            
// /*             // Добавляем список chat_id для "Шаг старт и расписание"
//             $step_not_found_chat_ids = $this->getStepNotFoundChatIds($id_bot);
//             if (!empty($step_not_found_chat_ids)) {
//                 $body .= "\n<b>🔍 Chat ID пользователей на шаге \"Шаг старт и расписание\":</b>\n";
//                 $chat_id_list = array();
//                 foreach ($step_not_found_chat_ids as $chat_data) {
//                     $chat_id_list[] = $chat_data['chat_id'];
//                 }
//                 $body .= "<code>" . implode(", ", $chat_id_list) ."</code>\n";
//             } */
//         }
        
		
        return $header . $body;
    }

    /**
     * Публикует или обновляет сообщение с отчетом
     * 
     * @param string $bot_token Bot token
     * @param string $group_chat_id Group chat ID
     * @param string $message_type Unique message type identifier
     * @param string $text Message text
     * @param int|null $thread_id Optional thread ID for forum supergroups
     */
    private function postOrUpdateMessage($bot_token, $group_chat_id, $message_type, $text, $thread_id = null)
    {
        logEvent("[AnalyticsReporter] Looking for existing message", [
            'group_chat_id' => $group_chat_id, 
            'group_chat_id_type' => gettype($group_chat_id),
            'message_type' => $message_type
        ], 'DEBUG');
        
        $sql_find = "SELECT 
						message_id 
					FROM 
						bot_pinned_messages 
					WHERE 
						group_chat_id = ? 
					AND 
						message_type = ? 
					LIMIT 
						1";
						
        $result = $this->objData->Query($sql_find, array($group_chat_id, $message_type), 1, 1);
		
        logEvent("[AnalyticsReporter] Database lookup result", [
            'result' => $result,
            'found' => !empty($result)
        ], 'DEBUG');
		
        $message_id_to_edit = (is_array($result) && isset($result[0]['message_id'])) ? $result[0]['message_id'] : null;
        
        logEvent("[AnalyticsReporter] Extracted message_id_to_edit", [
            'message_id_to_edit' => $message_id_to_edit,
            'is_null' => ($message_id_to_edit === null),
            'is_empty' => empty($message_id_to_edit)
        ], 'DEBUG');
		
        // Build options with thread_id if provided
        $options = array(
            'parse_mode' => 'HTML', 
            'disable_web_page_preview' => true
        );
        
        if (!empty($thread_id) && is_numeric($thread_id)) {
            $options['message_thread_id'] = (int)$thread_id;
        }
		
        if ($message_id_to_edit) {
            logEvent("[AnalyticsReporter] Attempting to update existing message", [
                'message_id_to_edit' => $message_id_to_edit,
                'group_chat_id' => $group_chat_id
            ], 'DEBUG');
            
			$update_result = $this->objTGbot->editMessageText(
				$bot_token, 
				$group_chat_id, 
				$message_id_to_edit, 
				$text, 
				null, 
				$options
			);
			
            // Check if update failed because message was deleted
            if (isset($update_result['ok']) && $update_result['ok'] === false) {
                if (isset($update_result['description']) && 
                    (strpos($update_result['description'], 'message to edit not found') !== false ||
                     strpos($update_result['description'], 'message not found') !== false)) {
                    
                    // Delete the stale record from database
                    $sql_delete = "DELETE FROM bot_pinned_messages WHERE group_chat_id = ? AND message_type = ?";
                    $this->objData->Query($sql_delete, array($group_chat_id, $message_type), false, false);
                    
                    // Set to null so we create a new message below
                    $message_id_to_edit = null;
                } else {
                    // Different error, just return
                    return;
                }
            } else {
                // Update was successful, return
                return;
            }
        }
        
        // Send new message with HTML formatting (either no message_id or update failed due to deleted message)
        if (!$message_id_to_edit) {
            logEvent("[AnalyticsReporter] Creating new message", ['group_chat_id' => $group_chat_id, 'message_type' => $message_type], 'DEBUG');
			$response = $this->objTGbot->sendMessage($bot_token, $group_chat_id, $text, null, $options);

			if (isset($response['ok']) && $response['ok'] === true) {
                $new_message_id = $response['result']['message_id'];
                logEvent("[AnalyticsReporter] New message created, inserting to DB", [
                    'message_id' => $new_message_id, 
                    'group_chat_id' => $group_chat_id, 
                    'message_type' => $message_type
                ], 'DEBUG');
                
                $sql_insert = "INSERT INTO bot_pinned_messages (group_chat_id, message_type, message_id) VALUES (?, ?, ?)";
                $insert_result = $this->objData->Query($sql_insert, array($group_chat_id, $message_type, $new_message_id), false, false);
                
                logEvent("[AnalyticsReporter] DB insert result", ['insert_result' => $insert_result], 'DEBUG');
            } else {
                logEvent("[AnalyticsReporter] ERROR: Failed to send new message", ['response' => $response], 'ERROR');
            }
        }
    }
    
    private function getActivityAndBookingStats($id_bot, $offset_hours)
    {
        $bot_hour_8 = (8 - $offset_hours + 24) % 24; // Convert 8 AM bot time to server time
        
        $sql = "
            SELECT
                t.activity_segment,
                COUNT(t.chat_id) AS total_users,
                COUNT(CASE WHEN t.has_booking = 1 THEN t.chat_id END) as booked_users
            FROM (
                SELECT
                    fs.chat_id,
                    (CASE
                        WHEN DAYOFWEEK(fs.date_last_visit) IN (1, 7) OR HOUR(fs.date_last_visit) < :bot_hour_8 THEN 'night_weekend'
                        ELSE 'weekday_day'
                    END) AS activity_segment,
                    (CASE WHEN bookers.chat_id IS NOT NULL THEN 1 ELSE 0 END) AS has_booking
                FROM
                    fsm_subscribers fs
                LEFT JOIN (
                    SELECT DISTINCT sb.chat_id
                    FROM schedule_bookings sb
                    JOIN schedule_slots ss ON sb.id_slot = ss.id
                    JOIN schedules s ON ss.id_schedule = s.id
                    JOIN scenarios sc ON s.id_scenario = sc.id_scenario
                    WHERE sc.id_bot = :id_bot_inner AND sb.status = 'active'
                ) AS bookers ON fs.chat_id = bookers.chat_id
                WHERE
                    fs.id_bot = :id_bot_outer AND fs.date_last_visit IS NOT NULL
            ) AS t
            GROUP BY t.activity_segment;
        ";

        $params = array(
            ':id_bot_inner' => $id_bot,
            ':id_bot_outer' => $id_bot,
            ':bot_hour_8' => $bot_hour_8
        );
        
        $results = $this->objData->Query($sql, $params, true, true);

        $stats = array(
            'night_weekend' => array('total' => 0, 'booked' => 0),
            'weekday_day'   => array('total' => 0, 'booked' => 0),
        );

        if (!empty($results)) {
            foreach ($results as $row) {
                if (isset($stats[$row['activity_segment']])) {
                    $stats[$row['activity_segment']]['total'] = (int)$row['total_users'];
                    $stats[$row['activity_segment']]['booked'] = (int)$row['booked_users'];
                }
            }
        }

        return $stats;
    }

    private function getScenariosForBot($id_bot) {
        $sql = "SELECT id_scenario FROM scenarios WHERE id_bot = :id_bot";
        return $this->objData->Query($sql, array(':id_bot' => $id_bot), true, true);
    }
    
    private function getAverageTotalScorePerValidAttempt($id_bot) {
        $sql = "
            SELECT AVG(s.total_score) as final_average_score
            FROM (
                SELECT SUM(score) AS total_score, chat_id, num_try, primary_tag FROM fsm_states_history
                WHERE id_bot = ? GROUP BY chat_id, num_try, primary_tag
            ) AS s
            WHERE NOT EXISTS (
                SELECT 1 FROM fsm_states_history AS bad_attempts
                WHERE bad_attempts.id_bot = ? AND bad_attempts.chat_id = s.chat_id
                AND bad_attempts.num_try = s.num_try AND bad_attempts.primary_tag = s.primary_tag AND bad_attempts.score < 0
            )";
        $result = $this->objData->Query($sql, array($id_bot, $id_bot), false, true);
        return ($result && isset($result['final_average_score'])) ? (float)$result['final_average_score'] : 0.0;
    }

    private function getFailedAnswersSummary($id_bot) {
        $sql = "
            SELECT text_info_block, text_answer, COUNT(DISTINCT chat_id) AS fail_count
            FROM fsm_states_history WHERE id_bot = ? AND score < 0 AND text_answer IS NOT NULL AND text_answer != ''
            GROUP BY text_info_block, text_answer ORDER BY fail_count DESC";
        return $this->objData->Query($sql, array($id_bot), true, true);
    }

    private function getUniqueFailedCandidatesCount($id_bot) {
        $sql = "SELECT COUNT(DISTINCT chat_id) AS total_failed_users FROM fsm_states_history WHERE id_bot = ? AND score < 0";
        $result = $this->objData->Query($sql, array($id_bot), false, true);
        return ($result && isset($result['total_failed_users'])) ? (int)$result['total_failed_users'] : 0;
    }

    private function getUniqueBookingCandidatesCount($id_bot) {
        $sql = "
            SELECT COUNT(DISTINCT sb.chat_id) as total_booking_users
            FROM schedule_bookings sb
            JOIN schedule_slots ss ON sb.id_slot = ss.id
            JOIN schedules s ON ss.id_schedule = s.id
            JOIN scenarios sc ON s.id_scenario = sc.id_scenario
            WHERE sc.id_bot = ? AND sb.status = 'active'";
        $result = $this->objData->Query($sql, array($id_bot), false, true);
        return ($result && isset($result['total_booking_users'])) ? (int)$result['total_booking_users'] : 0;
    }
    
    private function getInterviewCancellationReasons($id_bot)
    {
        $sql = "
            SELECT 
                text_answer as answer, 
                COUNT(id) AS reason_count
            FROM 
                fsm_states_history 
            WHERE 
                id_bot = ? 
                AND text_info_block LIKE '%Пожалуйста, выберите причину%'
                AND text_answer IS NOT NULL AND text_answer != ''
            GROUP BY 
                text_answer
            ORDER BY 
                reason_count DESC
            LIMIT 5";
        return $this->objData->Query($sql, array($id_bot), true, true);
    }

    private function createProgressBar($percentage, $color = 'green') {
        $filled_char = '🟩';
        if ($color === 'red') { $filled_char = '🟥'; } 
        elseif ($color === 'blue') { $filled_char = '🟦'; }
        $empty_char = '⬜️';
        $total_chars = 10;
        $filled_count = (int)round($percentage / 10);
        if ($filled_count < 0) $filled_count = 0;
        if ($filled_count > $total_chars) $filled_count = $total_chars;
        $empty_count = $total_chars - $filled_count;
        return str_repeat($filled_char, $filled_count) . str_repeat($empty_char, $empty_count);
    }

    private function getCandidateActivityData($id_bot, $offset_hours) {
        $sql = "
            SELECT DAYOFWEEK(DATE_ADD(date_time_created, INTERVAL :offset_hours HOUR)) AS day_of_week, 
                   HOUR(DATE_ADD(date_time_created, INTERVAL :offset_hours_2 HOUR)) AS hour_of_day, 
                   COUNT(id) AS activity_count
            FROM subscribers WHERE id_bot = :id_bot GROUP BY day_of_week, hour_of_day";
        
        $params = array(
            ':id_bot' => $id_bot,
            ':offset_hours' => $offset_hours,
            ':offset_hours_2' => $offset_hours
        );
        
        return $this->objData->Query($sql, $params, true, true);
    }
    
    private function getCandidateActivityDataForCurrentWeek($id_bot, $offset_hours) {
        $sql = "
            SELECT DAYOFWEEK(DATE_ADD(date_time_created, INTERVAL :offset_hours HOUR)) AS day_of_week, 
                   HOUR(DATE_ADD(date_time_created, INTERVAL :offset_hours_2 HOUR)) AS hour_of_day, 
                   COUNT(id) AS activity_count
            FROM subscribers 
            WHERE id_bot = :id_bot AND date_time_created >= DATE_SUB(CURDATE(), INTERVAL WEEKDAY(CURDATE()) DAY)
            GROUP BY day_of_week, hour_of_day";
        
        $params = array(
            ':id_bot' => $id_bot,
            ':offset_hours' => $offset_hours,
            ':offset_hours_2' => $offset_hours
        );
        
        return $this->objData->Query($sql, $params, true, true);
    }

    private function buildHeatmapGrid($data) {
        $grid = array_fill(0, 24, array_fill(0, 7, 0));
        $max_activity = 0;
        if (is_array($data)) {
            foreach ($data as $row) {
                $hour = (int)$row['hour_of_day'];
                $day_from_sql = (int)$row['day_of_week'];
                $count = (int)$row['activity_count'];
                $day_index = ($day_from_sql == 1) ? 6 : $day_from_sql - 2;
                if (isset($grid[$hour][$day_index])) {
                    $grid[$hour][$day_index] = $count;
                }
                if ($count > $max_activity) {
                    $max_activity = $count;
                }
            }
        }
        return array('grid' => $grid, 'max_activity' => $max_activity);
    }
    
    private function createCombinedActivityHeatmap($all_time_data, $weekly_data) {
        $all_time_processed = $this->buildHeatmapGrid($all_time_data);
        $weekly_processed = $this->buildHeatmapGrid($weekly_data);
        $all_time_grid = $all_time_processed['grid'];
        $weekly_grid = $weekly_processed['grid'];
        $all_time_max = $all_time_processed['max_activity'] > 0 ? $all_time_processed['max_activity'] : 1;
        $all_time_thresholds = array('high' => $all_time_max * 0.7, 'medium' => $all_time_max * 0.3);
        $weekly_max = $weekly_processed['max_activity'] > 0 ? $weekly_processed['max_activity'] : 1;
        $weekly_thresholds = array('high' => $weekly_max * 0.7, 'medium' => $weekly_max * 0.3);

        $get_char = function($count, $thresholds) {
            if ($count > $thresholds['high']) return '🟧';
            if ($count > $thresholds['medium']) return '🟨';
            if ($count > 0) return '⬜️';
            return '⬛️';
        };

        $heatmap_string = "<pre>";
        $heatmap_string .= "   ПнВтСрЧтПтСбВс ПнВтСрЧтПтСбВс\n";
        for ($hour = 0; $hour < 24; $hour++) {
            $hour_str = str_pad($hour, 2, "0", STR_PAD_LEFT);
            $heatmap_string .= $hour_str . "|";
            $all_time_row_emojis = "";
            for ($day = 0; $day < 7; $day++) {
                $count = isset($all_time_grid[$hour][$day]) ? $all_time_grid[$hour][$day] : 0;
                $all_time_row_emojis .= $get_char($count, $all_time_thresholds);
            }
            $weekly_row_emojis = "";
            for ($day = 0; $day < 7; $day++) {
                $count = isset($weekly_grid[$hour][$day]) ? $weekly_grid[$hour][$day] : 0;
                $weekly_row_emojis .= $get_char($count, $weekly_thresholds);
            }
            $heatmap_string .= $all_time_row_emojis . "  " . $weekly_row_emojis . "\n";
        }
        $heatmap_string .= "</pre>";
        $heatmap_string .= "🟧-высокая 🟨-средняя ⬜️-низкая\n";
        return $heatmap_string;
    }
    
    private function getAverageCompletionTime($id_bot) {
        $sql = "
            SELECT AVG(s.duration_seconds) as average_time_seconds
            FROM (
                SELECT TIMESTAMPDIFF(SECOND, MIN(date_time_created), MAX(date_time_created)) AS duration_seconds
                FROM fsm_states_history WHERE id_bot = ?
                GROUP BY chat_id, num_try, primary_tag HAVING MIN(score) >= 0
            ) AS s
            WHERE s.duration_seconds < 1800 AND s.duration_seconds > 0";
        $result = $this->objData->Query($sql, array($id_bot), false, true);
        return ($result && isset($result['average_time_seconds'])) ? (int)$result['average_time_seconds'] : 0;
    }
    
    private function getQuestionTimeAnalytics($id_bot) {
        $sql_sessions = "
            SELECT chat_id, num_try, primary_tag
            FROM fsm_states_history WHERE id_bot = ?
            GROUP BY chat_id, num_try, primary_tag
            HAVING MIN(score) >= 0
               AND TIMESTAMPDIFF(SECOND, MIN(date_time_created), MAX(date_time_created)) < 1800
               AND TIMESTAMPDIFF(SECOND, MIN(date_time_created), MAX(date_time_created)) > 0";
        $valid_sessions_raw = $this->objData->Query($sql_sessions, array($id_bot), true, true);
        if (empty($valid_sessions_raw)) { return array('overall_average' => 0, 'top_slowest' => array()); }
 
        $where_clauses = array();
        foreach($valid_sessions_raw as $session) {
            $where_clauses[] = "(chat_id = '" . addslashes($session['chat_id']) . "' AND num_try = " . (int)$session['num_try'] . " AND primary_tag = '" . addslashes($session['primary_tag']) . "')";
        }
        $sql_steps = "
            SELECT chat_id, num_try, primary_tag, text_info_block, date_time_created
            FROM fsm_states_history
            WHERE id_bot = ? AND (" . implode(" OR ", $where_clauses) . ")
            ORDER BY chat_id, num_try, primary_tag, date_time_created ASC";
        $steps = $this->objData->Query($sql_steps, array($id_bot), true, true);
 
        $question_times = array();
        $all_times = array();
        $prev_step = null;
        foreach ($steps as $step) {
            if ($prev_step !== null && $prev_step['chat_id'] == $step['chat_id'] && $prev_step['num_try'] == $step['num_try'] && $prev_step['primary_tag'] == $step['primary_tag']) {
                $time_taken = strtotime($step['date_time_created']) - strtotime($prev_step['date_time_created']);
                if ($time_taken < 300 && $time_taken >= 0) {
                    $all_times[] = $time_taken;
                    $raw_question_text = $prev_step['text_info_block'];
                    $pos = strpos($raw_question_text, '<b>');
                    $cleaned_question_text = ($pos !== false) ? substr($raw_question_text, $pos) : $raw_question_text;
                    if (!isset($question_times[$cleaned_question_text])) {
                        $question_times[$cleaned_question_text] = array();
                    }
                    $question_times[$cleaned_question_text][] = $time_taken;
                }
            }
            $prev_step = $step;
        }
        
        $overall_average = count($all_times) > 0 ? array_sum($all_times) / count($all_times) : 0;
        $averages = array();
        foreach($question_times as $question => $times) {
            if (count($times) > 0) {
                $averages[$question] = array_sum($times) / count($times);
            }
        }
        arsort($averages);
        
        return array(
            'overall_average' => $overall_average,
            'top_slowest' => array_slice($averages, 0, 3, true)
        );
    }
    
    private function getStuckStepsSummary($id_bot)
    {
        $sql = "
            SELECT
                COALESCE(fs.message_text, 'Шаг старт и расписание') AS step_text,
                COUNT(s.chat_id) AS stuck_count
            FROM
                subscribers s
            JOIN 
                fsm_subscribers fsub ON s.chat_id = fsub.chat_id AND s.id_bot = fsub.id_bot
            LEFT JOIN
                fsm_states fs ON fsub.current_state = fs.state_key AND fsub.id_scenario = fs.id_scenario
            WHERE
                s.id_bot = :id_bot
                AND s.is_banned = 0
                AND s.chat_id NOT IN (
                    SELECT DISTINCT chat_id FROM fsm_states_history WHERE id_bot = :id_bot_fail AND score < 0
                )
                AND s.chat_id NOT IN (
                    SELECT DISTINCT sb.chat_id
                    FROM schedule_bookings sb
                    JOIN schedule_slots ss ON sb.id_slot = ss.id
                    JOIN schedules sch ON ss.id_schedule = sch.id
                    JOIN scenarios sc ON sch.id_scenario = sc.id_scenario
                    WHERE sc.id_bot = :id_bot_book AND sb.status = 'active'
                )
                AND s.chat_id NOT IN (
                    SELECT DISTINCT chat_id FROM user_schedule_stats WHERE id_bot = :id_bot_cancel AND cancellation_count > 0
                )
            GROUP BY
                step_text
            ORDER BY
                stuck_count DESC
            LIMIT 15;
        ";

        $params = array(
            ':id_bot' => $id_bot,
            ':id_bot_fail' => $id_bot,
            ':id_bot_book' => $id_bot,
            ':id_bot_cancel' => $id_bot,
        );

        return $this->objData->Query($sql, $params, true, true);
    }
    
    private function getPopularBookingDays($id_bot, $offset_hours)
    {
        $sql = "
            SELECT 
                DAYNAME(DATE_ADD(ss.slot_time_start, INTERVAL :offset_hours HOUR)) AS day_name, 
                COUNT(sb.id) AS booking_count
            FROM schedule_bookings sb
            JOIN schedule_slots ss ON sb.id_slot = ss.id
            JOIN schedules s ON ss.id_schedule = s.id
            JOIN scenarios sc ON s.id_scenario = sc.id_scenario
            WHERE sc.id_bot = :id_bot AND sb.status = 'active'
            GROUP BY day_name
            ORDER BY booking_count DESC
            LIMIT 3;
        ";
        
        $params = array(
            ':id_bot' => $id_bot,
            ':offset_hours' => $offset_hours
        );
        
        return $this->objData->Query($sql, $params, true, true);
    }
    
    private function getPopularBookingIntervals($id_bot, $offset_hours)
    {
        
        // Convert bot timezone ranges to server timezone ranges
        $morning_start_server = (9 - $offset_hours + 24) % 24;  // 9 AM bot time
        $morning_end_server = (11 - $offset_hours + 24) % 24;   // 11 AM bot time
        $day_start_server = (12 - $offset_hours + 24) % 24;     // 12 PM bot time  
        $day_end_server = (16 - $offset_hours + 24) % 24;       // 4 PM bot time
        $evening_start_server = (17 - $offset_hours + 24) % 24; // 5 PM bot time
        $evening_end_server = (21 - $offset_hours + 24) % 24;   // 9 PM bot time
        
        // Handle cases where ranges cross midnight
        $morning_condition = $morning_start_server <= $morning_end_server 
            ? "HOUR(ss.slot_time_start) BETWEEN $morning_start_server AND $morning_end_server"
            : "(HOUR(ss.slot_time_start) >= $morning_start_server OR HOUR(ss.slot_time_start) <= $morning_end_server)";
            
        $day_condition = $day_start_server <= $day_end_server
            ? "HOUR(ss.slot_time_start) BETWEEN $day_start_server AND $day_end_server"
            : "(HOUR(ss.slot_time_start) >= $day_start_server OR HOUR(ss.slot_time_start) <= $day_end_server)";
            
        $evening_condition = $evening_start_server <= $evening_end_server
            ? "HOUR(ss.slot_time_start) BETWEEN $evening_start_server AND $evening_end_server"
            : "(HOUR(ss.slot_time_start) >= $evening_start_server OR HOUR(ss.slot_time_start) <= $evening_end_server)";
        
        $sql = "
            SELECT
                CASE
                    WHEN $morning_condition THEN 'Утро (9-12)'
                    WHEN $day_condition THEN 'День (12-17)'
                    WHEN $evening_condition THEN 'Вечер (17-22)'
                    ELSE 'Ночь/Раннее утро'
                END AS time_interval,
                COUNT(sb.id) AS booking_count
            FROM schedule_bookings sb
            JOIN schedule_slots ss ON sb.id_slot = ss.id
            JOIN schedules s ON ss.id_schedule = s.id
            JOIN scenarios sc ON s.id_scenario = sc.id_scenario
            WHERE sc.id_bot = :id_bot AND sb.status = 'active'
            GROUP BY time_interval
            ORDER BY booking_count DESC
            LIMIT 3;
        ";
        return $this->objData->Query($sql, array(':id_bot' => $id_bot), true, true);
    }

    private function getAverageTimeToStartQuestionnaire($id_bot, $offset_hours)
    {
        
        $sql = "
            SELECT 
                AVG(TIMESTAMPDIFF(SECOND, 
                    DATE_ADD(s.date_time_created, INTERVAL :offset_hours HOUR), 
                    DATE_ADD(first_history.first_response_time, INTERVAL :offset_hours_2 HOUR)
                )) AS avg_time_seconds
            FROM 
                subscribers s
            JOIN (
                SELECT 
                    chat_id, 
                    MIN(date_time_created) AS first_response_time
                FROM 
                    fsm_states_history
                WHERE 
                    id_bot = :id_bot_inner
                GROUP BY 
                    chat_id
            ) AS first_history ON s.chat_id = first_history.chat_id
            WHERE 
                s.id_bot = :id_bot_outer;
        ";
        
        $params = array(
            ':id_bot_inner' => $id_bot,
            ':id_bot_outer' => $id_bot,
            ':offset_hours' => $offset_hours,
            ':offset_hours_2' => $offset_hours
        );

        $result = $this->objData->Query($sql, $params, false, true);
        return ($result && isset($result['avg_time_seconds'])) ? (int)$result['avg_time_seconds'] : 0;
    }
    
    private function getMedianTimeToStartQuestionnaire($id_bot, $offset_hours)
    {
        
        $sql = "
            SELECT 
                TIMESTAMPDIFF(SECOND, 
                    DATE_ADD(s.date_time_created, INTERVAL :offset_hours HOUR), 
                    DATE_ADD(first_history.first_response_time, INTERVAL :offset_hours_2 HOUR)
                ) AS time_diff_seconds
            FROM 
                subscribers s
            JOIN (
                SELECT 
                    chat_id, 
                    MIN(date_time_created) AS first_response_time
                FROM 
                    fsm_states_history
                WHERE 
                    id_bot = :id_bot_inner
                GROUP BY 
                    chat_id
            ) AS first_history ON s.chat_id = first_history.chat_id
            WHERE 
                s.id_bot = :id_bot_outer;
        ";
        
        $params = array(
            ':id_bot_inner' => $id_bot,
            ':id_bot_outer' => $id_bot,
            ':offset_hours' => $offset_hours,
            ':offset_hours_2' => $offset_hours
        );

        $results = $this->objData->Query($sql, $params, true, true);

        if (empty($results)) {
            return 0;
        }

        $times = array();
        foreach ($results as $row) {
            $times[] = (int)$row['time_diff_seconds'];
        }
        
        sort($times);
        $count = count($times);
        $middle_index = floor($count / 2);

        if ($count == 0) {
            return 0;
        }
        
        if ($count % 2 == 0) {
            if ($count > 1) {
                 $median = ($times[$middle_index - 1] + $times[$middle_index]) / 2;
            } else {
                 $median = $times[0];
            }
        } else {
            $median = $times[$middle_index];
        }

        return (int)$median;
    }

    private function getQuestionToxicityAnalysis($id_bot)
    {
        $sql_all_steps = "SELECT 
            chat_id, 
            num_try, 
            state_key, 
            text_info_block, 
            score 
            FROM fsm_states_history WHERE 
            id_bot = ? AND score IS NOT NULL 
            ORDER BY chat_id, num_try, primary_tag, id ASC";

        $all_steps_raw = $this->objData->Query($sql_all_steps, array($id_bot), true, true);
 
        $sessions_data = array();
        foreach ($all_steps_raw as $step) {
            $primary_tag = isset($step['primary_tag']) ? $step['primary_tag'] : 'default';
            $session_key = $step['chat_id'] . '_' . $step['num_try'] . '_' . $primary_tag;
            $sessions_data[$session_key][] = $step;
        }

        $question_stats = array();

        foreach ($sessions_data as $session_key => $steps) {
            $total_questions = count($steps);
            if ($total_questions < 3) {
                continue;
            }

            for ($i = 0; $i < $total_questions; $i++) {
                $current_step = $steps[$i];
                $question_key = $current_step['state_key'];

                $raw_text = $current_step['text_info_block'];
                $pos = strpos($raw_text, '<b>');
                if ($pos !== false) {
                    $question_text = substr($raw_text, $pos);
                } else {
                    $question_text = $raw_text;
                }
                $question_text = trim(strip_tags($question_text));


                if (!isset($question_stats[$question_key])) {
                    $question_stats[$question_key] = array(
                        'question_text' => $question_text,
                        'total_passed' => 0,
                        'total_success_rate_before' => 0,
                        'total_success_rate_after' => 0,
                    );
                }

                $before_steps = array_slice($steps, 0, $i);
                if (count($before_steps) > 0) {
                    $successful_before = 0;
                    foreach ($before_steps as $before_step) {
                        if ((int)$before_step['score'] >= 0) {
                            $successful_before++;
                        }
                    }
                    $success_rate_before = $successful_before / count($before_steps);
                } else {
                    $success_rate_before = null;
                }
                
                $after_steps = array_slice($steps, $i + 1);
                if (count($after_steps) > 0) {
                    $successful_after = 0;
                    foreach ($after_steps as $after_step) {
                        if ((int)$after_step['score'] >= 0) {
                            $successful_after++;
                        }
                    }
                    $success_rate_after = $successful_after / count($after_steps);
                } else {
                    $success_rate_after = null;
                }
                
                if ($success_rate_before !== null && $success_rate_after !== null) {
                    $question_stats[$question_key]['total_passed']++;
                    $question_stats[$question_key]['total_success_rate_before'] += $success_rate_before;
                    $question_stats[$question_key]['total_success_rate_after'] += $success_rate_after;
                }
            }
        }
        
        $toxicity_results = array();
        foreach ($question_stats as $key => $stats) {
            if ($stats['total_passed'] > 2) { 
                $avg_success_before = $stats['total_success_rate_before'] / $stats['total_passed'];
                $avg_success_after = $stats['total_success_rate_after'] / $stats['total_passed'];
                $success_drop = $avg_success_before - $avg_success_after;
                
                if ($success_drop > 0.01) {
                    $toxicity_results[] = array(
                        'question_text' => $stats['question_text'],
                        'success_drop' => $success_drop
                    );
                }
            }
        }

        usort($toxicity_results, function($a, $b) {
            if ($a['success_drop'] == $b['success_drop']) {
                return 0;
            }
            return ($a['success_drop'] < $b['success_drop']) ? 1 : -1;
        });

        return array_slice($toxicity_results, 0, 3);
    }

    private function getStepNotFoundChatIds($id_bot)
    {
        $sql = "
            SELECT s.chat_id
            FROM subscribers s
            JOIN fsm_subscribers fsub ON s.chat_id = fsub.chat_id AND s.id_bot = fsub.id_bot
            LEFT JOIN fsm_states fs ON fsub.current_state = fs.state_key AND fsub.id_scenario = fs.id_scenario
            WHERE s.id_bot = :id_bot
                AND s.is_banned = 0
                AND fs.message_text IS NULL
                AND s.chat_id NOT IN (
                    SELECT DISTINCT chat_id FROM fsm_states_history WHERE id_bot = :id_bot_fail AND score < 0
                )
                AND s.chat_id NOT IN (
                    SELECT DISTINCT sb.chat_id
                    FROM schedule_bookings sb
                    JOIN schedule_slots ss ON sb.id_slot = ss.id
                    JOIN schedules sch ON ss.id_schedule = sch.id
                    JOIN scenarios sc ON sch.id_scenario = sc.id_scenario
                    WHERE sc.id_bot = :id_bot_book AND sb.status = 'active'
                )
                AND s.chat_id NOT IN (
                    SELECT DISTINCT chat_id FROM user_schedule_stats WHERE id_bot = :id_bot_cancel AND cancellation_count > 0
                )
        ";

        $params = array(
            ':id_bot' => $id_bot,
            ':id_bot_fail' => $id_bot,
            ':id_bot_book' => $id_bot,
            ':id_bot_cancel' => $id_bot,
        );

        return $this->objData->Query($sql, $params, true, true);
    }
}