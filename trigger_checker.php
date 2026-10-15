<?php
/**
 * /trigger_checker.php
 * ===================================================================
 *  Крон-скрипт для проверки и отправки триггерных сообщений.
 * ===================================================================
 */

// ===================================================================
// БЛОК 0: РОТАЦИЯ ЛОГОВ
// ===================================================================

// Browser runs are Admin-only (see processing/cronWebGuard.php); the real cron runs via CLI
require_once __DIR__ . '/processing/cronWebGuard.php';

require_once __DIR__ . '/logger.php';

$php_error_log = __DIR__ . '/php_cron_error.log';
rotateLogIfNeeded($php_error_log, 1, 10);

ini_set('log_errors', 1);
ini_set('error_log', $php_error_log);
error_reporting(E_ALL);

// ===================================================================
// БЛОК 1: ПОДГОТОВКА К РАБОТЕ
// ===================================================================

$chat_id = 'CRON_SCRIPT';
$id_user = 'SYSTEM';

logEvent("[CRON START] Запуск скрипта проверки триггеров");

$config = require(__DIR__ . '/config.php');
require_once 'classes/requireClasses.php';

// Инициализируем все нужные объекты с доступом к БД
$objFSM->getObjDatabase($objData);
$objFSMstates->getObjDatabase($objData);
$objSubscribers->getObjDatabase($objData);
$objHistory->getObjDatabase($objData);
$objBots->getObjDatabase($objData);
$objScenarios->getObjDatabase($objData);
$objScheduleModule->getObjDatabase($objData);
$objVariableManager->getObjDatabase($objData);
$objAnalytics->getObjDatabase($objData);
$objAnalyticsModule->getObjDatabase($objData);
$objAnalyticsModule->setObjAnalytics($objAnalytics);
$objVariableManager->getObjAnalyticsModule($objAnalyticsModule);

// ===================================================================
// БЛОК 2: ОТНОСИТЕЛЬНЫЕ ТРИГГЕРЫ ("ЗАЛИПАНИЕ")
// ===================================================================
$chat_id = 'CRON_RELATIVE';
logEvent("Начало проверки 'залипших' пользователей.");

$now_time = date('Y-m-d H:i:s');
$sql = "SELECT 
            fsm.chat_id,
            sc.id_bot,
            b.id_user,
            fsm.id_scenario,
            COALESCE(fsm.stuck_on_step, fsm.current_state) AS stuck_state_key,
            fsm.current_state,
            fsm.date_last_visit,
            s.last_bot_message_id,
            s.last_message_has_media,
            fsm.current_try,
            fsm.current_try_with_tag,
            fsm.sent_relative_triggers
        FROM fsm_subscribers AS fsm
        JOIN scenarios AS sc ON sc.id_scenario = fsm.id_scenario
        JOIN bots AS b ON b.id_bot = sc.id_bot
        LEFT JOIN subscribers AS s ON s.chat_id = fsm.chat_id AND s.id_bot = sc.id_bot
        WHERE
            (fsm.trigger_immunity_until IS NULL OR fsm.trigger_immunity_until < '{$now_time}')
            AND sc.id_bot != 'disconnect'
            AND " . Bots::ACTIVE_SQL . "
    ";

$stuck_users = $objData->Query($sql, [], true, true);

if (empty($stuck_users)) {
    logEvent("Кандидатов на 'залипание' не найдено.");
} else {
    logEvent("Найдено кандидатов на 'залипание': " . count($stuck_users));

    foreach ($stuck_users as $user) {
        $chat_id = $user['chat_id'];
        $id_user = $user['id_user'];
        $id_scenario = $user['id_scenario'];
        $id_bot = $user['id_bot'];
        $token = $objBots->getTokenByIdBot($id_bot, 0);

        $context = [
            'id_bot' => $id_bot,
            'id_scenario' => $id_scenario,
            'chat_id' => $chat_id
        ];

        if (empty($id_scenario)) continue;

        $stuck_step_data_array = $objFSMstates->getCurrentStep($id_scenario, $user['stuck_state_key']);
        if (empty($stuck_step_data_array)) continue;
            
        $stuck_step_data = $stuck_step_data_array[0];

        // "Всевидящий" поиск выходов
        $possible_trigger_keys = [];
        if (!empty($stuck_step_data['next_state'])) {
            $possible_trigger_keys[] = $stuck_step_data['next_state'];
        }

        if (!empty($stuck_step_data['keyboard_json'])) {
            $keyboard = json_decode($stuck_step_data['keyboard_json'], true);
            if (isset($keyboard['inline_keyboard']) && is_array($keyboard['inline_keyboard'])) {
                foreach ($keyboard['inline_keyboard'] as $row) {
                    foreach ($row as $button) {
                        if (!empty($button['callback_data'])) {
                            $parts = explode('|', $button['callback_data']);
                            if (isset($parts[2])) {
                                $nav_parts = explode(':', $parts[2]);
                                $target_key_from_button = end($nav_parts);
                                if ($target_key_from_button) {
                                    $possible_trigger_keys[] = $target_key_from_button;
                                }
                            }
                        }
                    }
                }
            }
        }

        $possible_trigger_keys = array_unique($possible_trigger_keys);

        if (empty($possible_trigger_keys)) continue;

        foreach ($possible_trigger_keys as $trigger_state_key) {
            $trigger_data_array = $objFSMstates->getCurrentStep($id_scenario, $trigger_state_key);

            if (empty($trigger_data_array) || $trigger_data_array[0]['type_text'] !== 'trigger') continue;

            $time_since_stuck = time() - strtotime($user['date_last_visit']);
            $conditions = json_decode($trigger_data_array[0]['conditions_json'], true);

            // Добавляем отладку для поиска проблемы с time_unit
            if (!is_array($conditions)) {
                logEvent("ОШИБКА: conditions не является массивом", ['conditions' => $conditions, 'conditions_json' => $trigger_data_array[0]['conditions_json']], "ERROR");
                continue;
            }

            $sent_notifications = !empty($user['sent_relative_triggers']) ? json_decode($user['sent_relative_triggers'], true) : [];
            if (!is_array($sent_notifications)) $sent_notifications = [];

            $best_notification_target = null;

            // Фильтруем условия - оставляем только валидные массивы
            $conditions = array_filter($conditions, function ($condition) {
                return is_array($condition);
            });

            // Перенумеровываем массив после фильтрации
            $conditions = array_values($conditions);
            
            // Generate UUIDs for conditions that don't have them (for backwards compatibility)
            foreach ($conditions as $index => $condition) {
                if (!isset($condition['uuid'])) {
                    // Generate a deterministic UUID based on condition properties
                    $conditions[$index]['uuid'] = md5(json_encode($condition) . $index);
                }
            }

            // Sanitize missing required fields (defensive fallback for malformed conditions)
            foreach ($conditions as $index => $condition) {
                if (empty($conditions[$index]['time_unit'])) $conditions[$index]['time_unit'] = 'hours';
            }

            // Сначала отсортируем условия по времени, от меньшего к большему
            // чтобы гарантировать правильный порядок
            usort($conditions, function ($a, $b) {
                // Переводим все в секунды для сравнения
                $a_seconds = 0;
                if (isset($a['time_value']) && isset($a['time_unit'])) {
                    switch ($a['time_unit']) {
                        case 'minutes':
                            $a_seconds = $a['time_value'] * 60;
                            break;
                        case 'hours':
                            $a_seconds = $a['time_value'] * 3600;
                            break;
                        case 'days':
                            $a_seconds = $a['time_value'] * 86400;
                            break;
                        default:
                            $a_seconds = $a['time_value'];
                            break;
                    }
                }

                $b_seconds = 0;
                if (isset($b['time_value']) && isset($b['time_unit'])) {
                    switch ($b['time_unit']) {
                        case 'minutes':
                            $b_seconds = $b['time_value'] * 60;
                            break;
                        case 'hours':
                            $b_seconds = $b['time_value'] * 3600;
                            break;
                        case 'days':
                            $b_seconds = $b['time_value'] * 86400;
                            break;
                        default:
                            $b_seconds = $b['time_value'];
                            break;
                    }
                }
                return $a_seconds - $b_seconds;
            });


            // =======================================================================
            // >>>>> НАЧАЛО ЛОГИКИ ОЧЕРЕДИ <<<<<
            // =======================================================================
            // 1. Находим СЛЕДУЮЩИЙ по списку неотправленное условие (по UUID)
            $next_trigger_in_queue = null;
            foreach ($conditions as $condition) {
                // Это наш кандидат? Его UUID еще не в списке отправленных?
                if (!in_array($condition['uuid'], $sent_notifications)) {
                    // Да. Это он. Хватаем его и выходим из поиска. Нам нужен только первый.
                    $next_trigger_in_queue = $condition;
                    break;
                }
            }

            // 2. Если мы нашли следующего в очереди, РАБОТАЕМ ТОЛЬКО С НИМ.
            if ($next_trigger_in_queue) {
                // Проверяем, что у него вообще есть настройки времени
                if ((!isset($next_trigger_in_queue['rule_type']) || $next_trigger_in_queue['rule_type'] === 'relative') && isset($next_trigger_in_queue['time_value']) && !empty($next_trigger_in_queue['time_unit'])) {
                    // Переводим ЕГО время в секунды
                    $time_value_sec = 0;
                    switch ($next_trigger_in_queue['time_unit']) {
                        case 'seconds':
                            $time_value_sec = (int)$next_trigger_in_queue['time_value'];
                            break;
                        case 'minutes':
                            $time_value_sec = (int)$next_trigger_in_queue['time_value'] * 60;
                            break;
                        case 'hours':
                            $time_value_sec = (int)$next_trigger_in_queue['time_value'] * 3600;
                            break;
                        case 'days':
                            $time_value_sec = (int)$next_trigger_in_queue['time_value'] * 86400;
                            break;
                    }

                    // 3. Проверяем, подошло ли ЕГО время
                    if ($time_since_stuck >= $time_value_sec) {
                        // Время подошло. Готовим его к отправке.
                        if (isset($next_trigger_in_queue['target']) && !empty($next_trigger_in_queue['target'])) {
                            $best_notification_target = $next_trigger_in_queue['target'];
                        } else {
                            // Если по каким-то причинам нет target, то логируем и пропускаем этот триггер
                            logEvent("ОШИБКА: Условия триггера не имеют target для отправки", ['bot_id' => $id_bot, 'scenario_id' => $id_scenario, 'chat_id' => $chat_id, 'trigger_state_key' => $trigger_state_key, 'condition' => $next_trigger_in_queue], 'ERROR');
                        }
                    }
                }
            }
            // =======================================================================
            // >>>>> КОНЕЦ ПРОСТОЙ ЛОГИКИ ОЧЕРЕДИ <<<<<
            // =======================================================================

            if ($best_notification_target) {
                // logEvent("Найдено подходящее уведомление для 'залипшего'", ['chat_id' => $user['chat_id'], 'target_step' => $best_notification_target]);
                // Delivery goes through the BlockExecutor: it replaces the previous bot message,
                // moves the user, resolves routers, runs actions and sends. The reminder progress
                // (stuck_on_step, sent list) is written by the move itself, so a failed send leaves
                // the condition marked as sent (at-most-once).
                $scenario_settings = $objScenarios->getSettings($user['id_scenario']);

                // Identity only: the executor builds the user's variables the same way for every entry point
                $exec_ctx = new ExecutionContext($user['chat_id'], $user['id_bot'], $user['id_scenario'], $user['id_user'], $token);
                $exec_ctx->scenario_settings = is_array($scenario_settings) ? $scenario_settings : [];
                $exec_ctx->priority = 3;
                $exec_ctx->entry = 'trigger_relative';
                $exec_ctx->expected_state = $user['current_state'];
                $exec_ctx->relative_trigger_progress = [
                    'stuck_on_step' => $user['stuck_state_key'],
                    'sent_relative_triggers' => array_merge($sent_notifications, [$next_trigger_in_queue['uuid']])
                ];

                // The condition target may hold variables ({next}, {= step + 1})
                $best_notification_target = $objBlockExecutor->resolveTarget($best_notification_target, $trigger_data_array[0], $exec_ctx);
                if (empty($best_notification_target)) continue;
                $notification_step_data_array = $objFSMstates->getCurrentStep($user['id_scenario'], $best_notification_target);
                if (empty($notification_step_data_array)) continue;

                $exec_result = $objBlockExecutor->enter($exec_ctx, $best_notification_target);

                if ($exec_result->last_send !== null && $exec_result->last_send->ok) {
                    $objHistoryRecorder->recordTriggerFired($trigger_data_array[0], $next_trigger_in_queue, 'relative', $exec_ctx);
                } elseif ($exec_result->last_send !== null && $exec_result->last_send->isPermanent()) {
                    logEvent('[trigger_checker] Permanent failure on relative trigger', [
                        'chat_id' => $user['chat_id'],
                        'error'   => $exec_result->last_send->description
                    ], 'WARNING');
                }

                // Мы нашли и обработали подходящий триггер, выходим из цикла по триггерам для этого юзера.
                break;
            }
        }
    }
}

// ===================================================================
// БЛОК 3: АБСОЛЮТНЫЕ ТРИГГЕРЫ ("УМНЫЙ БУДИЛЬНИК")
// ===================================================================

// TODO: Properly archive older triggers (same in bookings) 
$chat_id = 'CRON_ABSOLUTE';
$id_user = 'SYSTEM';
$sql_tasks = "SELECT tq.*, sc.id_bot, b.id_user
            FROM trigger_queue AS tq
            JOIN scenarios AS sc ON sc.id_scenario = tq.id_scenario
            JOIN bots AS b ON b.id_bot = sc.id_bot
            WHERE tq.status = 'pending' AND sc.id_bot != 'disconnect'";
$tasks = $objData->Query($sql_tasks, [], true, true);

if (!empty($tasks)) {
    $now = time();

    foreach ($tasks as $task) {
        $chat_id = $task['chat_id'];
        $id_user = $task['id_user'];

        // Booking state: the user's stored booking variables of the trigger's tag (kept by BookingService).
        // The times are the raw DB values (server time), same as the old slot columns
        $booking_vars = $objVariableManager->get($task['chat_id'], $task['id_scenario'], null, $task['trigger_block_tag']);
        $booking_vars = is_array($booking_vars) ? $booking_vars : [];
        $booking_known = array_key_exists('booking_status', $booking_vars); // false = never written (not backfilled yet)
        $booking = (($booking_vars['booking_status'] ?? '') === 'active')
            ? [
                'slot_time_start' => (string)($booking_vars['booking_start_time'] ?? ''),
                'slot_time_end'   => (string)($booking_vars['booking_end_time'] ?? ''),
                'booking_time'    => (string)($booking_vars['booking_created_at'] ?? ''),
            ]
            : null;

        $trigger_data_array = $objFSMstates->getCurrentStep($task['id_scenario'], $task['trigger_block_key']);
        if (empty($trigger_data_array)) continue;

        $conditions = json_decode($trigger_data_array[0]['conditions_json'], true);

        // Booking dates need an active booking. Conditions anchored on a variable ({last_visit}, {deadline}) don't:
        // such a task lives without a booking and is only cancelled when the booking-less trigger is gone
        $booking_presets = ['{booking_start_time}', '{booking_end_time}', '{booking_created_at}', '{booking_datetime}'];
        $has_variable_anchor = false;
        foreach ((array)$conditions as $anchor_check) {
            if (is_array($anchor_check) && ($anchor_check['rule_type'] ?? null) === 'absolute'
                && !in_array($anchor_check['date_variable'] ?? '{booking_datetime}', $booking_presets, true)) {
                $has_variable_anchor = true;
            }
        }

        if (empty($booking) && !$has_variable_anchor) {
            if (!$booking_known) continue; // booking variables not written yet: leave the task for a later run
            // logEvent("Активная бронь для задачи не найдена. Задача отменяется.", ['task_id' => $task['id'], 'chat_id' => $task['chat_id']], 'WARNING');
            $objData->Query("UPDATE trigger_queue SET status = 'cancelled' WHERE id = :id", ['id' => $task['id']]);
            continue;
        }
        $processed_conditions = !empty($task['processed_conditions']) ? json_decode($task['processed_conditions'], true) : [];
        $original_processed_json = json_encode($processed_conditions);

        if (is_array($conditions)) {
            $all_condition_uuids = array();
            if (is_array($conditions)) {
                foreach ($conditions as $condition) {
                    if (isset($condition['uuid'])) $all_condition_uuids[] = $condition['uuid'];
                }
            }

            // Conditions that are done for good: a legacy bare uuid, or a booking-date condition fired for the task's
            // booking. Conditions anchored on a variable are never "done": the variable can change again
            $resolved_uuids = array_values(array_intersect($all_condition_uuids, $processed_conditions));

            foreach ($conditions as $condition) {
                if (isset($condition['rule_type']) && $condition['rule_type'] === 'absolute') {
                    if (in_array($condition['uuid'], $processed_conditions)) continue;

                    // Get bot timezone with proper fallback
                    $bot_timezone = TimezoneHelper::getBotTimezoneFromBotId($task['id_bot'], $objBots);

                    try {
                        // Select anchor datetime based on condition's date_variable
                        $date_variable = $condition['date_variable'] ?? '{booking_datetime}';
                        if (empty($booking) && in_array($date_variable, $booking_presets, true)) {
                            continue; // a booking date without a booking: nothing to count from
                        }
                        $anchor_raw = null;
                        switch ($date_variable) {
                            case '{booking_end_time}':
                                $anchor_raw = $booking['slot_time_end'];
                                break;
                            case '{booking_created_at}':
                                $anchor_raw = $booking['booking_time'];
                                break;
                            case '{booking_start_time}':
                            case '{booking_datetime}':
                                $anchor_raw = $booking['slot_time_start'];
                                break;
                            // anything else is a user variable or an expression: {deadline}, {= date + 86400}
                        }
                        if ($anchor_raw === '') {
                            continue; // the booking variable is not stored (yet): nothing to count from
                        }

                        if ($anchor_raw !== null) {
                            $booking_dt = TimezoneHelper::convertToBotTimezone($anchor_raw, $bot_timezone);
                            $base_time_in_bot_tz = $booking_dt ? $booking_dt->getTimestamp() : strtotime($anchor_raw);
                        } else {
                            // Resolved from the user's variables at every run; the value is a date in the bot's timezone.
                            // The executor gives it the same context as everything else (see prepareContext)
                            $anchor_ctx = new ExecutionContext($task['chat_id'], $task['id_bot'], $task['id_scenario'], $task['id_user'], null);
                            $anchor_settings = $objScenarios->getSettings($task['id_scenario']);
                            $anchor_ctx->scenario_settings = is_array($anchor_settings) ? $anchor_settings : [];

                            $anchor_text = $objBlockExecutor->resolveTarget($date_variable, $trigger_data_array[0], $anchor_ctx);
                            $anchor_date = DateValue::parse($anchor_text, TimezoneHelper::getDateFormat($bot_timezone));
                            if ($anchor_date === null) {
                                continue; // not a date (yet): the condition stays pending
                            }
                            $anchor_dt = new DateTime(gmdate('Y-m-d H:i:s', $anchor_date->timestamp), new DateTimeZone($bot_timezone ?: 'UTC'));
                            $base_time_in_bot_tz = $anchor_dt->getTimestamp();
                        }
                    } catch (Exception $e) {
                        logEvent('Неверный часовой пояс', ['bot' => $task['id_bot'], 'tz' => $bot_timezone], 'ERROR');
                        continue;
                    }

                    // A condition fires at most once per anchor datetime: it is remembered as "uuid@anchor_timestamp".
                    // A new booking datetime or a new variable value ({last_visit}, {deadline}) is a new anchor, so
                    // the condition fires again; the same datetime never fires twice (the memory is carried over to
                    // the new task when the user rebooks, see botIndex)
                    $is_dynamic = ($anchor_raw === null);
                    $condition_key = $condition['uuid'] . '@' . $base_time_in_bot_tz;
                    if (in_array($condition_key, $processed_conditions)) {
                        if (!$is_dynamic) $resolved_uuids[] = $condition['uuid'];
                        continue;
                    }
                    $mark_processed = function () use (&$processed_conditions, &$resolved_uuids, $condition, $condition_key, $is_dynamic) {
                        $processed_conditions[] = $condition_key;
                        if (!$is_dynamic) $resolved_uuids[] = $condition['uuid'];
                    };

                    $offset_value = (int)$condition['offset_value'];
                    $offset_unit = isset($condition['offset_unit']) ? $condition['offset_unit'] : 'minutes';
                    $offset_direction = $condition['offset_direction'];

                    $offset_seconds = 0;
                    switch ($offset_unit) {
                        case 'minutes':
                            $offset_seconds = $offset_value * 60;
                            break;
                        case 'hours':
                            $offset_seconds = $offset_value * 3600;
                            break;
                        case 'days':
                            $offset_seconds = $offset_value * 86400;
                            break;
                    }

                    $trigger_time = ($offset_direction === 'before')
                        ? $base_time_in_bot_tz - $offset_seconds
                        : $base_time_in_bot_tz + $offset_seconds;

                    $tolerance_seconds = 600;

                    if ($now >= $trigger_time && ($now - $trigger_time) <= $tolerance_seconds) {

                        $sql_user = 'SELECT fsm.*, s.last_bot_message_id, s.last_message_has_media
                                    FROM fsm_subscribers AS fsm
                                    LEFT JOIN subscribers AS s ON s.chat_id = fsm.chat_id AND s.id_bot = :id_bot
                                    WHERE fsm.chat_id = :chat_id AND fsm.id_scenario = :id_scenario';
                        $user_data = $objData->Query($sql_user, [
                            'chat_id'     => $task['chat_id'],
                            'id_scenario' => $task['id_scenario'],
                            'id_bot'      => $task['id_bot']  // from sc.id_bot in tasks query
                        ], false, true);
                        if (empty($user_data)) continue;

                        $token = $objBots->getTokenByIdBot($task['id_bot'], 0);

                        // Delivery goes through the BlockExecutor (replaces the previous bot message,
                        // moves the user, resolves routers, runs actions, sends).
                        // Booking display variables ({booking_time_formatted} etc.) come from the user's
                        // stored variables, written at booking time — stored values would override vars anyway
                        $scenario_settings = $objScenarios->getSettings($task['id_scenario']);

                        $exec_ctx = new ExecutionContext($task['chat_id'], $task['id_bot'], $task['id_scenario'], $task['id_user'], $token);
                        $exec_ctx->scenario_settings = is_array($scenario_settings) ? $scenario_settings : [];
                        $exec_ctx->priority = 3;
                        $exec_ctx->entry = 'trigger_absolute';
                        $exec_ctx->expected_state = $user_data['current_state'];

                        // The condition target may hold variables ({next}, {= step + 1})
                        $condition_target = $objBlockExecutor->resolveTarget($condition['target'], $trigger_data_array[0], $exec_ctx);
                        if (empty($condition_target)) continue;
                        $notification_step_data_array = $objFSMstates->getCurrentStep($task['id_scenario'], $condition_target);
                        if (empty($notification_step_data_array)) continue;

                        $exec_result = $objBlockExecutor->enter($exec_ctx, $condition_target);
                        $last_send = $exec_result->last_send;

                        if ($exec_result->status === BlockResult::STOPPED_EXTERNALLY) {
                            // the user moved after we looked: leave the condition for the next run
                        } elseif (($last_send !== null && $last_send->ok) || ($last_send === null && $exec_result->hops > 0 && $exec_result->status !== BlockResult::BANNED)) {
                            if ($last_send !== null) {
                                $objHistoryRecorder->recordTriggerFired($trigger_data_array[0], $condition, 'absolute', $exec_ctx);
                            }

                            $mark_processed();
                            $sql_update_task = 'UPDATE trigger_queue SET processed_conditions = :processed WHERE id = :id';
                            $objData->Query($sql_update_task, ['processed' => json_encode($processed_conditions), 'id' => $task['id']]);
                        } elseif ($exec_result->status === BlockResult::BANNED || ($last_send !== null && $last_send->isPermanent())) {
                            logEvent('Не удалось отправить напоминание!', [
                                'chat_id' => $task['chat_id'], 'task_id' => $task['id'],
                                'error' => $last_send !== null ? $last_send->description : 'banned'
                            ], 'WARNING');
                            $mark_processed();
                            $objData->Query(
                                'UPDATE trigger_queue SET processed_conditions = :processed, status = :status WHERE id = :id',
                                ['processed' => json_encode($processed_conditions), 'status' => 'cancelled', 'id' => $task['id']]
                            );
                        } else {
                            logEvent('Не удалось отправить напоминание!', [
                                'chat_id' => $task['chat_id'], 'task_id' => $task['id'],
                                'error' => $last_send !== null ? $last_send->description : $exec_result->status
                            ], 'ERROR');
                        }
                    } else if ($now >= $trigger_time && ($now - $trigger_time) > $tolerance_seconds) {
                        // logEvent("Пропускаем устаревшее уведомление.", ['task_id' => $task['id'], 'condition_uuid' => $condition['uuid']]);
                        $mark_processed();
                    }
                }
            }

            // Forget anchors older than 90 days: their trigger time is long past the window, so they can never fire
            $processed_conditions = array_values(array_filter($processed_conditions, function ($entry) use ($now) {
                $at = strrpos((string)$entry, '@');
                return $at === false || (int)substr($entry, $at + 1) >= $now - 90 * 86400;
            }));

            if (json_encode($processed_conditions) !== $original_processed_json) {
                $sql_update_task = 'UPDATE trigger_queue SET processed_conditions = :processed WHERE id = :id';
                $objData->Query($sql_update_task, ['processed' => json_encode($processed_conditions), 'id' => $task['id']]);
            }

            if (count(array_diff($all_condition_uuids, $resolved_uuids)) === 0) {
                $sql_complete_task = 'UPDATE trigger_queue SET status = \'processed\' WHERE id = :id';
                $objData->Query($sql_complete_task, ['id' => $task['id']]);
                // logEvent("Все условия по задаче выполнены. Задача закрыта.", ['task_id' => $task['id'], 'status' => 'processed']);
            }
        } 
    } // End foreach ($tasks as $task)
}// End else block

$chat_id = 'CRON_SCRIPT';
$id_user = 'SYSTEM';
