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

// ===================================================================
// БЛОК 2: ОТНОСИТЕЛЬНЫЕ ТРИГГЕРЫ ("ЗАЛИПАНИЕ")
// ===================================================================
$chat_id = 'CRON_RELATIVE';
logEvent("Начало проверки 'залипших' пользователей.");

// Rate limiting for Telegram API (30 messages per second max, using 25 for safety)
// $rate_limit = 25;
// $delay_microseconds = (int)(1000000 / $rate_limit); // 40,000 microseconds

$now_time = date('Y-m-d H:i:s');
$sql = "SELECT 
            fsm.chat_id, 
            fsm.id_bot, 
            bots.id_user, 
            fsm.id_scenario,
            COALESCE(fsm.stuck_on_step, fsm.current_state) AS stuck_state_key,
            fsm.date_last_visit, 
            fsm.last_notification_message_id, 
            fsm.last_bot_message_id, 
            bots.token, 
            fsm.current_try,
            fsm.current_try_with_tag,
            fsm.sent_relative_triggers 
        FROM 
            fsm_subscribers AS fsm 
        JOIN 
            bots ON fsm.id_bot = bots.id_bot 
        WHERE 
            (fsm.trigger_immunity_until IS NULL OR fsm.trigger_immunity_until < '{$now_time}')
    ";

$stuck_users = $objData->Query($sql, [], true, true);

// logEvent("[DEBUG] Результат запроса stuck_users", ['count' => count($stuck_users), 'delay_microseconds' => $delay_microseconds]);

if (empty($stuck_users)) {
    logEvent("Кандидатов на 'залипание' не найдено.");
} else {
    logEvent("Найдено кандидатов на 'залипание': " . count($stuck_users));

    foreach ($stuck_users as $user) {
        $chat_id = $user['chat_id'];
        $id_user = $user['id_user'];
        
        // Debug logging only for specific users
        // $debug_this_user = in_array($chat_id, ['138352448', '1741775152']);
        
        // if ($debug_this_user) {
        //     logEvent("[DEBUG] Processing stuck user", ['chat_id' => $chat_id, 'id_scenario' => $user['id_scenario'] ?? 'NULL', 'stuck_state_key' => $user['stuck_state_key'] ?? 'NULL']);
        // }

        if (empty($user['id_scenario'])) {
            // if ($debug_this_user) {
            //     logEvent("[DEBUG] Skip user - no scenario", ['chat_id' => $chat_id]);
            // }
            continue;
        }

        $stuck_step_data_array = $objFSMstates->getCurrentStep($user['id_scenario'], $user['stuck_state_key']);
        if (empty($stuck_step_data_array)) {
            // if ($debug_this_user) {
            //     logEvent("[DEBUG] No stuck step data found", ['chat_id' => $chat_id, 'stuck_state_key' => $user['stuck_state_key']]);
            // }
            continue;
        }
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
        
        // if ($debug_this_user) {
        //     logEvent("[DEBUG] Found possible_trigger_keys", ['chat_id' => $chat_id, 'keys' => $possible_trigger_keys, 'count' => count($possible_trigger_keys)]);
        // }

        if (empty($possible_trigger_keys)) {
            // if ($debug_this_user) {
            //     logEvent("[DEBUG] No possible trigger keys - skipping user", ['chat_id' => $chat_id]);
            // }
            continue;
        }

        foreach ($possible_trigger_keys as $trigger_state_key) {
            $trigger_data_array = $objFSMstates->getCurrentStep($user['id_scenario'], $trigger_state_key);
            
            // if ($debug_this_user) {
            //     logEvent("[DEBUG] Checking trigger_state_key", ['chat_id' => $chat_id, 'trigger_state_key' => $trigger_state_key, 'found' => !empty($trigger_data_array), 'type' => $trigger_data_array[0]['type_text'] ?? 'N/A']);
            // }

            if (empty($trigger_data_array) || $trigger_data_array[0]['type_text'] !== 'trigger') {
                // if ($debug_this_user) {
                //     logEvent("[DEBUG] Skip - not a trigger", ['trigger_state_key' => $trigger_state_key]);
                // }
                continue;
            }

            $time_since_stuck = time() - strtotime($user['date_last_visit']);
            $conditions = json_decode($trigger_data_array[0]['conditions_json'], true);

            // Добавляем отладку для поиска проблемы с time_unit
            if (!is_array($conditions)) {
                logEvent("ОШИБКА: conditions не является массивом", ['conditions' => $conditions, 'conditions_json' => $trigger_data_array[0]['conditions_json']], "ERROR");
                continue;
            }

            $sent_notifications = !empty($user['sent_relative_triggers']) ? json_decode($user['sent_relative_triggers'], true) : [];
            if (!is_array($sent_notifications)) {
                $sent_notifications = [];
            }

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
                if (empty($conditions[$index]['time_unit'])) {
                    $conditions[$index]['time_unit'] = 'hours';
                }
                if (empty($conditions[$index]['time_operator'])) {
                    $conditions[$index]['time_operator'] = '>=';
                }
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
                            logEvent("ОШИБКА: Условия триггера не имеют target для отправки", ['chat_id' => $user['chat_id'], 'trigger_state_key' => $trigger_state_key, 'condition' => $next_trigger_in_queue], 'ERROR');
                        }
                    }
                }
            }
            // =======================================================================
            // >>>>> КОНЕЦ ПРОСТОЙ ЛОГИКИ ОЧЕРЕДИ <<<<<
            // =======================================================================

            if ($best_notification_target) {
                // logEvent("Найдено подходящее уведомление для 'залипшего'", ['chat_id' => $user['chat_id'], 'target_step' => $best_notification_target]);
                $notification_step_data_array = $objFSMstates->getCurrentStep($user['id_scenario'], $best_notification_target);
                if (empty($notification_step_data_array)) continue;

                // ================= НАЧАЛО БЛОКА УДАЛЕНИЯ =================
                $message_to_delete = !empty($user['last_notification_message_id']) ? $user['last_notification_message_id'] : $user['last_bot_message_id'];
                $delete_source = !empty($user['last_notification_message_id']) ? 'last_notification_message_id' : 'last_bot_message_id';

                if (!empty($message_to_delete)) {
                    $delete_result = $objTGbot->deleteMessage($user['token'], $user['chat_id'], $message_to_delete);
                }

                $context = [];
                $subscriberInfo = $objSubscribers->getSubscriberByChatAndBotId($user['chat_id'], $user['id_bot']);
                if (!empty($subscriberInfo)) $context = $subscriberInfo[0];
                $context['chat_id'] = $user['chat_id'];
                $context['id_bot'] = $user['id_bot'];
                $context['id_scenario'] = $user['id_scenario'];
                
                // Load scenario settings for actions that need them (e.g., notifyAdmins)
                $scenario_settings = $objScenarios->getSettings($user['id_scenario']);
                if (!empty($scenario_settings)) {
                    // Merge all settings into context
                    // User variables will override these during replaceVarsInText()
                    $context = array_merge($context, $scenario_settings);
                }

                $step = $notification_step_data_array[0];
                $actions_to_execute = !empty($step['actions_json']) ? json_decode($step['actions_json'], true) : [];
                $longestActionDuration = 0;
                $after_send_actions = [];

                // =========================================================================
                // >>>>> ПЕРВЫЙ ПРОХОД ДЕЙСТВИЙ - ПРОПУСКАЕМ 'validate' И 'after_send' <<<<<
                // =========================================================================

                if (!empty($actions_to_execute)) {
                    $actionHandler = new ActionHandler($objData, $objHistory, $objTGbot, $user['token'], $objBots, $objVariableManager, $objScheduleModule);

                    foreach ($actions_to_execute as $action) {
                        $hook = $action['hook'] ?? 'process';

                        // Сохраняем after_send действия для второго прохода
                        if ($hook === 'after_send') {
                            $after_send_actions[] = $action;
                            continue;
                        }
                        
                        // Пропускаем validate - они будут выполнены в botIndex при ответе пользователя
                        if ($hook === 'validate') {
                            continue;
                        }
                        
                        $functionName = $action['function'] ?? null;
                        if ($functionName && method_exists($actionHandler, $functionName)) {
                            $startTime = microtime(true);

                            $params_for_action = [
                                'chat_id' => $user['chat_id'],
                                'id_bot' => $user['id_bot'],
                                'id_scenario' => $user['id_scenario'],
                                'stepData' => $step,
                                'params' => isset($action['params']) ? $action['params'] : [],
                                'context' => $context
                            ];

                            $resultFromAction = $actionHandler->{$functionName}($params_for_action);
                            $duration = microtime(true) - $startTime;
                            $longestActionDuration = max($longestActionDuration, $duration);

                            // Merge action results into context (e.g., booking status, AI scores)
                            if (is_array($resultFromAction)) {
                                $context = array_merge($context, $resultFromAction);
                            }
                    
                            // Refresh connection immediately after a long action
                            if ($duration > 10) {
                                logEvent('Обновляем соединение с БД после долгого действия', ['action' => $functionName, 'duration' => $duration], 'DEBUG');
                                try {
                                    $objData->pdo = $objData->getFreshConnection();
                                } catch (Exception $e) {
                                    logEvent('Ошибка обновления соединения: ' . $e->getMessage(), [], 'ERROR');
                                }
                            }

                            if ($functionName === 'cancelBookingAction') {
                                $sql_find_task = "SELECT id FROM trigger_queue WHERE chat_id = :chat_id AND id_bot = :id_bot AND status = 'pending' LIMIT 1";
                                $task_to_cancel = $objData->Query($sql_find_task, ['chat_id' => $user['chat_id'], 'id_bot' => $user['id_bot']], false, true);

                                if ($task_to_cancel) {
                                    $objData->Query("UPDATE trigger_queue SET status = 'cancelled' WHERE id = :id", ['id' => $task_to_cancel['id']]);
                                }

                                $immunity_date = date('Y-m-d H:i:s', strtotime('+1 year'));
                                $sql_set_immunity = "UPDATE fsm_subscribers SET trigger_immunity_until = :immunity_date, stuck_on_step = NULL WHERE chat_id = :chat_id AND id_bot = :id_bot";
                                $objData->Query($sql_set_immunity, ['immunity_date' => $immunity_date, 'chat_id' => $user['chat_id'], 'id_bot' => $user['id_bot']]);
                            }
                        }
                    }
                }

                // =======================================================================
                // >>>>> НАЧАЛО БЛОКА ОТПРАВКИ И ОБНОВЛЕНИЯ <<<<<
                // =======================================================================
                $message_text = $objVariableManager->replaceVarsInText($step, $user['chat_id'], $context, $objSubscribers, $objHistory, $user['id_bot']);
                $keyboard_array = !empty($step['keyboard_json']) ? json_decode($step['keyboard_json'], true) : ['inline_keyboard' => []];

                // if ($debug_this_user) {
                //     logEvent("[DEBUG] Attempting to send message", ['chat_id' => $user['chat_id'], 'best_notification_target' => $best_notification_target, 'message_length' => strlen($message_text)]);
                // }
                
                $sent_message = $objTGbot->sendMessage($user['token'], $user['chat_id'], $message_text, $keyboard_array, ['parse_mode' => 'HTML']);
                
                // if ($debug_this_user) {
                //     logEvent("[DEBUG] Message sent", ['chat_id' => $user['chat_id'], 'success' => isset($sent_message['result']['message_id']), 'response' => $sent_message]);
                // }

                // Rate limiting - comply with Telegram API limits (40ms delay)
                // if ($delay_microseconds > 0) {
                //     usleep($delay_microseconds);
                // }

                // Check for permanent failures that should mark trigger as sent
                $is_permanent_failure = false;
                if (!$sent_message || !isset($sent_message['result']['message_id'])) {
                    // Check if it's a permanent error
                    if (isset($sent_message['error_code']) && isset($sent_message['description'])) {
                        $error_desc = $sent_message['description'];
                        // These errors mean user won't receive messages anymore - mark as sent
                        if (
                            strpos($error_desc, 'bot was blocked by the user') !== false ||
                            strpos($error_desc, 'user is deactivated') !== false ||
                            strpos($error_desc, 'chat not found') !== false
                        ) {
                            $is_permanent_failure = true;
                            logEvent("[DEBUG] Permanent failure - marking trigger as sent", [
                                'chat_id' => $user['chat_id'],
                                'error' => $error_desc
                            ], 'WARNING');
                        }
                    }
                }

                if ($sent_message && isset($sent_message['result']['message_id'])) {
                    $new_notification_id = $sent_message['result']['message_id'];

                    // Добавляем UUID сработавшего условия в массив
                    $sent_notifications[] = $next_trigger_in_queue['uuid'];
                    
                    // Save to fsm_states_history
                    $notification_step_data = $notification_step_data_array[0];
                    
                    // ===========================================================
                    // >>>>> ВТОРОЙ ПРОХОД - ВЫПОЛНЯЕМ 'after_send' ДЕЙСТВИЯ <<<<<
                    // ===========================================================                        
                    foreach ($after_send_actions as $action) {
                        $functionName = $action['function'] ?? null;
                        if ($functionName && method_exists($actionHandler, $functionName)) {
                            $startTime = microtime(true);
                            
                            $params_for_action = [
                                'chat_id' => $user['chat_id'],
                                'id_bot' => $user['id_bot'],
                                'id_scenario' => $user['id_scenario'],
                                'stepData' => $step,
                                'params' => $action['params'] ?? [],
                                'context' => $context,
                                'sent_message_id' => $new_notification_id
                            ];
                            
                            $resultFromAction = $actionHandler->{$functionName}($params_for_action);
                            
                            $duration = microtime(true) - $startTime;
                            $longestActionDuration = max($longestActionDuration, $duration);
                            
                            if (is_array($resultFromAction)) {
                                $context = array_merge($context, $resultFromAction);
                            }
                            
                            // Refresh connection immediately after a long action
                            if ($duration > 10) {
                                logEvent('Обновляем соединение с БД после долгого after_send действия', ['action' => $functionName, 'duration' => $duration], 'DEBUG');
                                try {
                                    $objData->pdo = $objData->getFreshConnection();
                                } catch (Exception $e) {
                                    logEvent('Ошибка обновления соединения: ' . $e->getMessage(), [], 'ERROR');
                                }
                            }
                        }
                    }

                    // Get user's current FSM state for building history
                    $userStateCron = $objFSM->getCurrentState($user['chat_id'], $user['id_bot']);
                    if (!empty($userStateCron[0])) {
                        // Check if scenario has save_all_steps_to_history enabled
                        $sql_scenario_setting = 'SELECT save_all_steps_to_history FROM scenarios WHERE id_scenario = :id_scenario LIMIT 1';
                        $scenario_settings = $objData->Query($sql_scenario_setting, ['id_scenario' => $user['id_scenario']], false, true);
                        $save_all_steps_to_history = (isset($scenario_settings['save_all_steps_to_history']) && (int)$scenario_settings['save_all_steps_to_history'] !== 0) ? 1 : 0;

                        if ($save_all_steps_to_history) {
                            // Prepare trigger block data with formatted conditions for history
                            $trigger_step_data = $trigger_data_array[0];
                            
                            // Format conditions into human-readable text
                            $conditions_text = '';
                            if (!empty($next_trigger_in_queue)) {
                                $time_value = $next_trigger_in_queue['time_value'];
                                $time_unit = $next_trigger_in_queue['time_unit'];
                                $unit_labels = [
                                    'seconds' => ['секунду', 'секунды', 'секунд'],
                                    'minutes' => ['минуту', 'минуты', 'минут'],
                                    'hours' => ['час', 'часа', 'часов'],
                                    'days' => ['день', 'дня', 'дней']
                                ];
                                
                                if (isset($unit_labels[$time_unit])) {
                                    $labels = $unit_labels[$time_unit];
                                    $unit_word = $labels[2]; // plural by default
                                    if ($time_value % 10 == 1 && $time_value % 100 != 11) {
                                        $unit_word = $labels[0];
                                    } elseif ($time_value % 10 >= 2 && $time_value % 10 <= 4 && ($time_value % 100 < 10 || $time_value % 100 >= 20)) {
                                        $unit_word = $labels[1];
                                    }
                                    $conditions_text = "ждать не менее {$time_value} {$unit_word}";
                                }
                            }
                            
                            // Create modified trigger step data with conditions text
                            $trigger_step_for_history = $trigger_step_data;
                            $trigger_step_for_history['message_text'] = $conditions_text;
                            
                            // Create custom user state with trigger's state_key
                            $customUserState = $userStateCron[0];
                            $customUserState['current_state'] = $trigger_state_key;
                            
                            $historyData = $objHistory->buildHistoryData(
                                null, // no callback_data for cron notification
                                null, // no user_input_text
                                $trigger_step_for_history, // trigger block with formatted conditions
                                $customUserState, // user state with trigger's state_key
                                $user['id_user'], // from bots table join
                                $user['id_bot'],
                                $user['id_scenario']
                            );
                            $objHistory->saveFsmStep($historyData);
                            logEvent("Нотификация сохранена в историю", ['chat_id' => $user['chat_id'], 'trigger_step' => $trigger_state_key]);
                        }
                    }

                    $sql_update = "UPDATE fsm_subscribers SET
                                    stuck_on_step = COALESCE(stuck_on_step, :original_step),
                                    current_state = :trigger_state,
                                    last_notification_message_id = :new_id,
                                    sent_relative_triggers = :processed
                                WHERE chat_id = :chat_id AND id_bot = :id_bot";

                    $objData->Query($sql_update, [
                        'original_step' => $user['stuck_state_key'],
                        'trigger_state' => $best_notification_target,
                        'new_id'    => $new_notification_id,
                        'processed' => json_encode($sent_notifications),
                        'chat_id'   => $user['chat_id'],
                        'id_bot'    => $user['id_bot']
                    ]);
                } else if ($is_permanent_failure) {
                    // Mark trigger as sent even though message failed
                    $sent_notifications[] = $next_trigger_in_queue['uuid'];
                    
                    $sql_update = "UPDATE fsm_subscribers SET
                                    sent_relative_triggers = :processed
                                WHERE chat_id = :chat_id AND id_bot = :id_bot";

                    $objData->Query($sql_update, [
                        'processed' => json_encode($sent_notifications),
                        'chat_id'   => $user['chat_id'],
                        'id_bot'    => $user['id_bot']
                    ]);
                }

                // Мы нашли и обработали подходящий триггер, выходим из цикла по триггерам для этого юзера.
                break;
            }
        }
        
        // If we got here, no trigger was fired for this user
        // if ($debug_this_user) {
        //     logEvent("[DEBUG] No trigger fired for user", ['chat_id' => $chat_id, 'checked_keys' => count($possible_trigger_keys)]);
        // }
    }
    
    // logEvent("[DEBUG] Finished processing all stuck users");
}

// ===================================================================
// БЛОК 3: АБСОЛЮТНЫЕ ТРИГГЕРЫ ("УМНЫЙ БУДИЛЬНИК")
// ===================================================================
// TODO: Properly archive older triggers (same in bookings) 
$chat_id = 'CRON_ABSOLUTE';
$id_user = 'SYSTEM';
// logEvent("[DEBUG] Starting absolute triggers check");
$sql_tasks = "SELECT tq.*, b.id_user FROM trigger_queue AS tq JOIN bots AS b ON tq.id_bot = b.id_bot WHERE tq.status = 'pending'";
$tasks = $objData->Query($sql_tasks, [], true, true);
// logEvent("[DEBUG] Found absolute trigger tasks", ['count' => count($tasks)]);

if (!empty($tasks)) {
    $now = time();

    foreach ($tasks as $task) {
        $chat_id = $task['chat_id'];
        $id_user = $task['id_user'];

        // logEvent("Обработка задачи из очереди", ['task_id' => $task['id'], 'chat_id' => $task['chat_id'], 'trigger' => $task['trigger_block_key']]);

        $sql_booking = "SELECT b.id, sl.slot_time_start, b.status FROM schedule_bookings AS b JOIN schedule_slots AS sl ON b.id_slot = sl.id JOIN schedules AS s ON sl.id_schedule = s.id WHERE b.chat_id = :chat_id AND s.id_scenario = :id_scenario AND b.status = 'active' ORDER BY sl.slot_time_start DESC LIMIT 1";
        $booking = $objData->Query($sql_booking, ['chat_id' => $task['chat_id'], 'id_scenario' => $task['id_scenario']], false, true);

        if (empty($booking)) {
            // logEvent("Активная бронь для задачи не найдена. Задача отменяется.", ['task_id' => $task['id'], 'chat_id' => $task['chat_id']], 'WARNING');
            $objData->Query("UPDATE trigger_queue SET status = 'cancelled' WHERE id = :id", ['id' => $task['id']]);
            continue;
        }

        $base_time = strtotime($booking['slot_time_start']);

        $trigger_data_array = $objFSMstates->getCurrentStep($task['id_scenario'], $task['trigger_block_key']);
        if (empty($trigger_data_array)) continue;

        $conditions = json_decode($trigger_data_array[0]['conditions_json'], true);
        $processed_conditions = !empty($task['processed_conditions']) ? json_decode($task['processed_conditions'], true) : [];
        $original_processed_count = count($processed_conditions);

        if (is_array($conditions)) {
            $all_condition_uuids = array();
            if (is_array($conditions)) {
                foreach ($conditions as $condition) {
                    if (isset($condition['uuid'])) $all_condition_uuids[] = $condition['uuid'];
                }
            }

            foreach ($conditions as $condition) {
                if (isset($condition['rule_type']) && $condition['rule_type'] === 'absolute') {
                    if (in_array($condition['uuid'], $processed_conditions)) continue;

                    // Get bot timezone with proper fallback
                    $bot_timezone = TimezoneHelper::getBotTimezoneFromBotId($task['id_bot'], $objBots);

                    try {
                        $booking_dt = TimezoneHelper::convertToBotTimezone($booking['slot_time_start'], $bot_timezone);
                        $base_time_in_bot_tz = $booking_dt ? $booking_dt->getTimestamp() : strtotime($booking['slot_time_start']);
                    } catch (Exception $e) {
                        logEvent('Неверный часовой пояс', ['bot' => $task['id_bot'], 'tz' => $bot_timezone], 'ERROR');
                        continue;
                    }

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
                        // logEvent("Время триггера наступило. Отправляем уведомление.",['chat_id' => $task['chat_id'], 'target' => $condition['target']]);

                        $sql_user = 'SELECT * FROM fsm_subscribers WHERE chat_id = :chat_id AND id_bot = :id_bot';
                        $user_data = $objData->Query($sql_user, ['chat_id' => $task['chat_id'], 'id_bot' => $task['id_bot']], false, true);
                        if (empty($user_data)) continue;

                        $botInfo = $objBots->getAllAboutBot($task['id_bot']);
                        if (empty($botInfo)) continue;
                        $token = $botInfo[0]['token'];

                        $message_to_delete = !empty($user_data['last_notification_message_id']) ? $user_data['last_notification_message_id'] : $user_data['last_bot_message_id'];
                        if (!empty($message_to_delete)) {
                            $objTGbot->deleteMessage($token, $task['chat_id'], $message_to_delete);
                        }

                        $notification_step_data_array = $objFSMstates->getCurrentStep($task['id_scenario'], $condition['target']);
                        if (empty($notification_step_data_array)) continue;

                        $step = $notification_step_data_array[0];

                        // Format booking datetime in user-friendly bot timezone format
                        $booking_formatted = $booking_dt->format('d.m.Y в H:i');
                        $context = array_merge($user_data, [
                            'booking_datetime' => $booking_formatted, 
                            'id_bot' => $task['id_bot'],
                            'id_scenario' => $task['id_scenario']
                        ]);
                        
                        // Load scenario settings for actions that need them (e.g., notifyAdmins)
                        $scenario_settings = $objScenarios->getSettings($user['id_scenario']);
                        if (!empty($scenario_settings)) {
                            // Merge all settings into context
                            // User variables will override these during replaceVarsInText()
                            $context = array_merge($context, $scenario_settings);
                        }
                    
                        // =========================================================================
                        // >>>>> ПЕРВЫЙ ПРОХОД ДЕЙСТВИЙ - ПРОПУСКАЕМ 'validate' И 'after_send' <<<<<
                        // =========================================================================
                        $actions_to_execute = !empty($step['actions_json']) ? json_decode($step['actions_json'], true) : [];
                        $longestActionDuration = 0;
                        $after_send_actions = [];

                        if (!empty($actions_to_execute)) {
                            $actionHandler = new ActionHandler($objData, $objHistory, $objTGbot, $token, $objBots, $objVariableManager, $objScheduleModule);
                        
                            foreach ($actions_to_execute as $action) {
                                $hook = $action['hook'] ?? 'process';
                                
                                if ($hook === 'after_send') {
                                    $after_send_actions[] = $action;  // Save for later
                                    continue;
                                }
                                
                                if ($hook === 'validate') {
                                    continue;  // Skip - will run in botIndex on user input
                                }
                                
                                $functionName = $action['function'] ?? null;
                                if ($functionName && method_exists($actionHandler, $functionName)) {
                                    $startTime = microtime(true);
                                    $params_for_action = [
                                        'chat_id' => $task['chat_id'],
                                        'id_bot' => $task['id_bot'],
                                        'id_scenario' => $task['id_scenario'],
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
                    
                                    // Refresh connection immediately after a long action
                                    if ($duration > 10) {
                                        logEvent('Обновляем соединение с БД после долгого действия', ['action' => $functionName, 'duration' => $duration], 'DEBUG');
                                        try {
                                            $objData->pdo = $objData->getFreshConnection();
                                        } catch (Exception $e) {
                                            logEvent('Ошибка обновления соединения: ' . $e->getMessage(), [], 'ERROR');
                                        }
                                    }
                                }
                            }
                        }
                    
                        // ==============================
                        // >>>>> ОТПРАВКА СООБЩЕНИЯ <<<<<
                        // ==============================
                        
                        $message_text = $objVariableManager->replaceVarsInText($step, $task['chat_id'], $context, $objSubscribers, $objHistory, $task['id_bot']);
                        $keyboard_array = !empty($step['keyboard_json']) ? json_decode($step['keyboard_json'], true) : ['inline_keyboard' => []];
                        
                        // logEvent("[DEBUG] Sending absolute trigger message", ['chat_id' => $task['chat_id'], 'task_id' => $task['id'], 'target' => $condition['target']]);
                        
                        $sent_message = $objTGbot->sendMessage($token, $task['chat_id'], $message_text, $keyboard_array, ['parse_mode' => 'HTML']);
                        
                        // logEvent("[DEBUG] Absolute message sent", ['chat_id' => $task['chat_id'], 'success' => isset($sent_message['result']['message_id']), 'response' => $sent_message]);

                        // Rate limiting - comply with Telegram API limits (40ms delay)
                        // if (isset($delay_microseconds) && $delay_microseconds > 0) {
                        //     usleep($delay_microseconds);
                        // }

                        if ($sent_message && isset($sent_message['result']['message_id'])) {
                            $new_notification_id = $sent_message['result']['message_id'];
                            $target_step_key = $condition['target'];
                            
                            // ===========================================================
                            // >>>>> ВТОРОЙ ПРОХОД - ВЫПОЛНЯЕМ ДЕЙСТВИЯ 'after_send' <<<<<
                            // ===========================================================

                            foreach ($after_send_actions as $action) {
                                $functionName = $action['function'] ?? null;
                                if ($functionName && method_exists($actionHandler, $functionName)) {
                                    $startTime = microtime(true);
                                                                        
                                    $params_for_action = [
                                        'chat_id' => $task['chat_id'],
                                        'id_bot' => $task['id_bot'],
                                        'id_scenario' => $task['id_scenario'],
                                        'stepData' => $step,
                                        'params' => $action['params'] ?? [],
                                        'context' => $context,
                                        'sent_message_id' => $new_notification_id
                                    ];
                                    
                                    $resultFromAction = $actionHandler->{$functionName}($params_for_action);
                                    $duration = microtime(true) - $startTime;
                                    $longestActionDuration = max($longestActionDuration, $duration);
                                    
                                    if (is_array($resultFromAction)) {
                                        $context = array_merge($context, $resultFromAction);
                                    }
                                    
                                    // Refresh connection immediately after a long action
                                    if ($duration > 10) {
                                        logEvent('Обновляем соединение с БД после долгого after_send действия', ['action' => $functionName, 'duration' => $duration], 'DEBUG');
                                        try {
                                            $objData->pdo = $objData->getFreshConnection();
                                        } catch (Exception $e) {
                                            logEvent('Ошибка обновления соединения: ' . $e->getMessage(), [], 'ERROR');
                                        }
                                    }
                                }
                            }

                            // Get user's current FSM state
                            $userStateCron = $objFSM->getCurrentState($task['chat_id'], $task['id_bot']);
                            if (!empty($userStateCron[0])) {
                                // Prepare trigger block data with formatted conditions for history
                                $trigger_step_data = $trigger_data_array[0];
                                
                                // Format conditions into human-readable text for absolute triggers
                                $conditions_text = '';
                                if (isset($condition['offset_value']) && isset($condition['offset_unit']) && isset($condition['offset_direction'])) {
                                    $offset_value = $condition['offset_value'];
                                    $offset_unit = $condition['offset_unit'];
                                    $offset_direction = $condition['offset_direction'];
                                    
                                    $unit_labels = [
                                        'minutes' => ['минуту', 'минуты', 'минут'],
                                        'hours' => ['час', 'часа', 'часов'],
                                        'days' => ['день', 'дня', 'дней']
                                    ];
                                    
                                    $direction_labels = [
                                        'before' => 'до',
                                        'after' => 'после'
                                    ];
                                    
                                    if (isset($unit_labels[$offset_unit])) {
                                        $labels = $unit_labels[$offset_unit];
                                        $unit_word = $labels[2]; // plural by default
                                        if ($offset_value % 10 == 1 && $offset_value % 100 != 11) {
                                            $unit_word = $labels[0];
                                        } elseif ($offset_value % 10 >= 2 && $offset_value % 10 <= 4 && ($offset_value % 100 < 10 || $offset_value % 100 >= 20)) {
                                            $unit_word = $labels[1];
                                        }
                                        
                                        $direction_word = isset($direction_labels[$offset_direction]) ? $direction_labels[$offset_direction] : $offset_direction;
                                        $conditions_text = "за {$offset_value} {$unit_word} {$direction_word} события";
                                    }
                                }
                                
                                // Create modified trigger step data with conditions text
                                $trigger_step_for_history = $trigger_step_data;
                                $trigger_step_for_history['message_text'] = $conditions_text;
                                
                                // Create custom user state with trigger's state_key
                                $customUserState = $userStateCron[0];
                                $customUserState['current_state'] = $task['trigger_block_key'];
                                
                                $historyData = $objHistory->buildHistoryData(
                                    null, // no callback_data
                                    null, // no user_input_text  
                                    $trigger_step_for_history, // trigger block with formatted conditions
                                    $customUserState, // user state with trigger's state_key
                                    $task['id_user'], // from JOIN
                                    $task['id_bot'],
                                    $task['id_scenario']
                                );
                                $objHistory->saveFsmStep($historyData);
                                logEvent("Сохранена нотификация в историю", ['chat_id' => $task['chat_id'], 'trigger_step' => $task['trigger_block_key']]);
                            }

                            // 1. Записываем ID нового уведомления в last_notification_message_id
                            // 2. Обнуляем last_bot_message_id, чтобы он больше не мешал
                            // 3. Обновляем текущее состояние пользователя
                            $sql_update_fsm = 'UPDATE fsm_subscribers 
                                                SET 
                                                    last_notification_message_id = :new_id, 
                                                    last_bot_message_id = NULL,
                                                    current_state = :new_state,
                                                    date_last_visit = :date_last_visit
                                                WHERE chat_id = :chat_id AND id_bot = :id_bot';

                            $objData->Query($sql_update_fsm, [
                                'new_id' => $new_notification_id,
                                'new_state' => $target_step_key,
                                'date_last_visit' => date('Y-m-d H:i:s'),
                                'chat_id' => $task['chat_id'],
                                'id_bot' => $task['id_bot']
                            ]);

                            $processed_conditions[] = $condition['uuid'];
                            $sql_update_task = 'UPDATE trigger_queue SET processed_conditions = :processed WHERE id = :id';
                            $objData->Query($sql_update_task, ['processed' => json_encode($processed_conditions), 'id' => $task['id']]);
                        } else {
                            logEvent('Не удалось отправить напоминание!', ['chat_id' => $task['chat_id'], 'task_id' => $task['id'], 'tg_response' => $sent_message], 'ERROR');
                        }
                    } else if ($now >= $trigger_time && ($now - $trigger_time) > $tolerance_seconds) {
                        // logEvent("Пропускаем устаревшее уведомление.", ['task_id' => $task['id'], 'condition_uuid' => $condition['uuid']]);
                        $processed_conditions[] = $condition['uuid'];
                    }
                }
            }

            if (count($processed_conditions) > $original_processed_count) {
                $sql_update_task = 'UPDATE trigger_queue SET processed_conditions = :processed WHERE id = :id';
                $objData->Query($sql_update_task, ['processed' => json_encode($processed_conditions), 'id' => $task['id']]);
            }

            if (count(array_diff($all_condition_uuids, $processed_conditions)) === 0) {
                $sql_complete_task = 'UPDATE trigger_queue SET status = \'processed\' WHERE id = :id';
                $objData->Query($sql_complete_task, ['id' => $task['id']]);
                // logEvent("Все условия по задаче выполнены. Задача закрыта.", ['task_id' => $task['id'], 'status' => 'processed']);
            }
        } 
    } // End foreach ($tasks as $task)
}// End else block

$chat_id = 'CRON_SCRIPT';
$id_user = 'SYSTEM';
