<?php
$config = require_once 'config.php';
require_once 'classes/requireClasses.php';

// Rotate php_error.log if needed before setting it up
rotateLogIfNeeded(__DIR__ . '/php_error.log', 1, 10);

ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/php_error.log');
error_reporting(E_ALL);
logEvent('[НАЧАЛО] Запуск вебхука');

// Parse webhook data
$raw_data = file_get_contents('php://input');
$update = json_decode($raw_data, true);

if (empty($update)) {
    logEvent('Пришли пустые данные в webhook!', ['raw_data' => $raw_data], 'WARNING');
    exit('No data received.');
}

if (isset($update['edited_message'])) {
    exit('OK');
}

// Получение ID бота из GET-параметра
$id_bot_from_webhook = isset($_GET['id']) ? (int)$_GET['id'] : null;

logEvent("[СТАРТ] Вебхук получил новый запрос", ['bot_id' => $id_bot_from_webhook, 'get_params' => $_GET]);

if (empty($id_bot_from_webhook)) {
    logEvent("Критическая ошибка: отсутствует ID бота в GET-параметре.", $_GET, 'ERROR');
    exit('Error: Bot ID is missing.');
}

// Инициализация объектов
$objBots->getObjDatabase($objData);
$objSubscribers->getObjDatabase($objData);
$objFSM->getObjDatabase($objData);
$objFSMstates->getObjDatabase($objData);
$objScenarios->getObjDatabase($objData);
$objHistory->getObjDatabase($objData);
$objVariableManager->getObjDatabase($objData);
$objScheduleModule->getObjDatabase($objData);
$objAnalytics->getObjDatabase($objData);
$objAnalyticsModule->getObjDatabase($objData);
$objAnalyticsModule->setObjAnalytics($objAnalytics);
$objVariableManager->getObjAnalyticsModule($objAnalyticsModule);


// Получение информации о боте из базы данных
$botInfo = $objBots->getAllAboutBot($id_bot_from_webhook);
if (empty($botInfo)) {
    logEvent("Не удалось найти бота в базе данных. Работа остановлена.", ['bot_id' => $id_bot_from_webhook], 'ERROR');
    exit('Error: Bot not found.');
}

$token = $botInfo['token'];
$id_user = $botInfo['id_user'];

$id_scenario = $objScenarios->getIdScenarioByIdBot($id_bot_from_webhook);
if (empty($id_scenario)) {
    logEvent("Критическая ошибка: Боту не назначен сценарий. Работа остановлена.", ['bot_id' => $id_bot_from_webhook], 'ERROR');
    exit('Error: Scenario not assigned.');
}

logEvent(
    "Инициализация успешно завершена. Бот и сценарий найдены.",
    [
        'bot_id' => $id_bot_from_webhook,
        'owner_id' => $id_user,
        'scenario_id' => $id_scenario
    ],
    'INFO'
);

// Извлекаем данные из обновления
$chat_id = null;
$user_input_text = null;
$normalized_user_input_text = '';
$message_id = null;
$is_callback = isset($update['callback_query']);
$callback_data = null;
$context = ['id_bot' => $id_bot_from_webhook, 'id_scenario' => $id_scenario]; // Prepare context for variable manager

if (isset($update['message'])) {
    $chat_id = $update['message']['from']['id'];
    $user_input_text = isset($update['message']['text']) ? $update['message']['text'] : null;
    $normalized_user_input_text = trim((string)($user_input_text ?? ''));
    $message_id = $update['message']['message_id'];
} elseif ($is_callback) {
    $chat_id = $update['callback_query']['from']['id'];
    $callback_data = $update['callback_query']['data'];
    $message_id = isset($update['callback_query']['message']['message_id']) ? $update['callback_query']['message']['message_id'] : null;

    $objTGbot->removeKeyboard($token, $chat_id, $message_id);
} else {
    logEvent(
        "Получен необрабатываемый тип запроса от Telegram.",
        ['update' => $update],
        'WARNING'
    );
    exit('Unhandled update type.');
}

if (empty($chat_id)) {
    logEvent("Не удалось извлечь chat_id из запроса. Работа остановлена.", ['update' => $update], 'ERROR');
    exit('Error: No chat_id found.');
}
$context['chat_id'] = $chat_id; // Add chat_id to context for variable manager

// Ensure a subscribers row exists for every interaction, not just /start — mirrors
// FSM::getFsmSubscriber()'s lazy-create so both tables stay symmetrical. Otherwise
// users who only ever interact via a group (state advances without ever sending
// /start to the bot) get an fsm_subscribers row but no subscribers row, and silently
// drop out of every subscribers-table-based filter/report (subscribers page, bulk
// messages, gamification leaderboards). createSubscriber() is an idempotent
// INSERT ... ON DUPLICATE KEY UPDATE, so calling it on every update is safe.
$from_user = $update['message']['from'] ?? $update['callback_query']['from'] ?? [];
$objSubscribers->createSubscriber(
    $id_user,
    $id_bot_from_webhook,
    $chat_id,
    $from_user['first_name'] ?? '',
    $from_user['last_name'] ?? '',
    $from_user['username'] ?? ''
);

// Same guarantee for fsm_subscribers, in the same place — covers callback-based
// requests too, which previously had no top-level ensure-call at all and relied
// entirely on processStep()'s internal fetch further down.
$objFSM->getFsmSubscriber($chat_id, $id_scenario);

// group_id: chat_id of the group/supergroup the message came from, null for private chats
$source_chat = $update['message']['chat'] ?? ($update['callback_query']['message']['chat'] ?? null);
$group_id = (!empty($source_chat['type']) && in_array($source_chat['type'], ['group', 'supergroup'], true))
    ? ($source_chat['id'] ?? null)
    : null;
$context['group_id'] = $group_id;

// {last_visit}: last user action, kept in the default tag (state changes by triggers/bulk don't touch it).
// The processing below sees the activity BEFORE this update; this update is stamped now.
$bot_tz = TimezoneHelper::getBotTimezoneFromBotId($id_bot_from_webhook, $objBots);
$now_in_bot_tz = (new DateTime('now', new DateTimeZone($bot_tz ?: 'UTC')))->format(TimezoneHelper::getDateFormat($bot_tz) . ' H:i'); // same as {datetime}

$objVariableManager->set($chat_id, $id_scenario, ['group_id' => $group_id, 'last_visit' => $now_in_bot_tz], 'default', $overwritten);
$previous_last_visit = (string)($overwritten['last_visit'] ?? '');
// {previous_state} at rest: the block before the one the user is on (written by the executor at chain end)
$previous_state_at_rest = (string)($overwritten['previous_state'] ?? '');

$scenario_settings = $objScenarios->getSettings($id_scenario);
$context = array_merge($context, $scenario_settings); // Add scenario settings to context for variable manager
$objVariableManager->setScenarioSettings($scenario_settings);

// =========================================================
// СБРОС ТРИГГЕРОВ
// =========================================================

// Сброс stuck_on_step при любой активности.
// Иммунитет (trigger_immunity_until) снимается только при смене шага — в processStep(),
// вместе с sent_relative_triggers, чтобы свободный текст не запускал устаревшие "дожимы".
// stuck_on_step, sent_relative_triggers and date_last_visit restart together (the reminder
// clock); the reconnect immunity stays until a real state change (FSM::moveTo)
$objFSM->resetActivity($chat_id, $id_scenario);
queueVariableAnchoredTriggers($chat_id, $id_scenario);

// =========================================================
// ADMIN COMMANDS (GROUP ONLY)
// =========================================================
$administrators_raw = $scenario_settings['administrators'] ?? '';
$admin_destinations = ReportingHelper::parseDestinations($administrators_raw);

// Build flat list of allowed admin chat_ids (ignoring thread for auth purposes)
$allowed_admin_chat_ids = array_column($admin_destinations, 'chat_id');

$is_group_message = isset($update['message']['chat']['type']) &&
                    in_array($update['message']['chat']['type'], ['group', 'supergroup']);
$is_private_message = isset($update['message']['chat']['type']) &&
                      $update['message']['chat']['type'] === 'private';

$is_command_input = $normalized_user_input_text !== '' && $normalized_user_input_text[0] === '/';

if ($is_command_input) {
    $parts = explode(' ', $normalized_user_input_text, 2);
    $command = strtolower(trim($parts[0]));
    $target_chat_id = isset($parts[1]) ? trim($parts[1]) : null;

    $message_chat_id = $update['message']['chat']['id'];

    // Check if sender is an authorized admin
    $is_authorized = false;
    if ($is_group_message && in_array((string)$message_chat_id, $allowed_admin_chat_ids)) {
        // Group: chat must be in list AND sender must be Telegram admin
        $is_authorized = $objTGbot->isUserAdmin($token, $message_chat_id, $chat_id);
    } elseif ($is_private_message && in_array((string)$chat_id, $allowed_admin_chat_ids)) {
        // Private chat: chat_id in list is enough
        $is_authorized = true;
    }

    if (!$is_authorized) {
        logEvent('Unauthorized command attempt', [
            'sender' => $chat_id,
            'chat' => $message_chat_id,
            'command' => $command
        ]);
        // Don't exit — fall through to normal FSM handling for private chats
        // For groups, silently ignore
        if ($is_group_message) exit();
    } else {
        // /delete [chat_id|@username] - Delete user data
        if ($command === '/delete' && !empty($target_chat_id)) {
            logEvent('Admin command /delete', ['admin' => $chat_id, 'target_input' => $target_chat_id]);

            $resolved = resolveUserIdentifier($target_chat_id, $objSubscribers, $id_bot_from_webhook);
            if ($resolved === null) {
                $objTelegramDispatcher->sendText($id_bot_from_webhook, $token, $message_chat_id, '⚠️ Пользователь не найден: ' . htmlspecialchars($target_chat_id), null, [], 1);
                exit();
            }

            $actual_chat_id = $resolved['chat_id'];
            $user_info = $resolved['user_info'];
            $user_display = trim(($user_info['first_name'] ?? '') . ' ' . ($user_info['last_name'] ?? ''));
            if (empty($user_display)) {
                $user_display = isset($user_info['user_name']) ? '@' . $user_info['user_name'] : 'ID: ' . $actual_chat_id;
            }

            $objSubscribers->deleteHistoryTGSubscriber($id_user, $id_bot_from_webhook, $actual_chat_id);
            $objTelegramDispatcher->sendText($id_bot_from_webhook, $token, $message_chat_id, '✅ Данные пользователя удалены: ' . htmlspecialchars($user_display) . ' (chat_id: ' . htmlspecialchars($actual_chat_id) . ')', null, [], 1);
            logEvent('Admin deletion completed', ['admin' => $chat_id, 'target' => $actual_chat_id]);
            exit();
        }

        // /ban or /unban [chat_id|@username]
        if (($command === '/ban' || $command === '/unban') && !empty($target_chat_id)) {
            logEvent('Admin command /ban', ['admin' => $chat_id, 'target_input' => $target_chat_id]);

            $resolved = resolveUserIdentifier($target_chat_id, $objSubscribers, $id_bot_from_webhook);
            if ($resolved === null) {
                $objTelegramDispatcher->sendText($id_bot_from_webhook, $token, $message_chat_id, '⚠️ Пользователь не найден: ' . htmlspecialchars($target_chat_id), null, [], 1);
                exit();
            }

            $actual_chat_id = $resolved['chat_id'];
            $user_info = $resolved['user_info'];
            $user_display = trim(($user_info['first_name'] ?? '') . ' ' . ($user_info['last_name'] ?? ''));
            if (empty($user_display)) {
                $user_display = isset($user_info['user_name']) ? '@' . $user_info['user_name'] : 'ID: ' . $actual_chat_id;
            }

            $new_status = $objSubscribers->blockSubscriber($id_user, $id_bot_from_webhook, $actual_chat_id, true);
            if ($new_status === false) {
                $objTelegramDispatcher->sendText($id_bot_from_webhook, $token, $message_chat_id, '❌ Ошибка при изменении статуса блокировки.', null, [], 1);
                logEvent('Ban toggle failed', ['target' => $actual_chat_id], 'ERROR');
                exit();
            }

            $status_text = ($new_status == 1) ? '🔒 заблокирован' : '🔓 разблокирован';
            $objTelegramDispatcher->sendText($id_bot_from_webhook, $token, $message_chat_id, '✅ Пользователь ' . $status_text . ': ' . htmlspecialchars($user_display) . ' (chat_id: ' . htmlspecialchars($actual_chat_id) . ')', null, [], 1);
            logEvent('Admin ban toggle completed', ['admin' => $chat_id, 'target' => $actual_chat_id, 'new_status' => $new_status]);
            exit();
        }

        // /set variable_name [new value] - Update a scenario setting (not user-scoped)
        if ($command === '/set' && !empty($target_chat_id)) {
            $set_parts = explode(' ', $target_chat_id, 2);
            $variable_name = trim($set_parts[0]);
            $new_value = isset($set_parts[1]) ? trim($set_parts[1]) : '';

            // Reserved keys carry special meaning (e.g. 'administrators' gates this very command) — block edits via chat
            $reserved_setting_keys = ['administrators', 'destinations', 'google_credentials', 'google_location', 'save_all_steps_to_history', '_var_meta'];

            if (!preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/', $variable_name)) {
                $objTelegramDispatcher->sendText($id_bot_from_webhook, $token, $message_chat_id, '⚠️ Некорректное имя переменной: ' . htmlspecialchars($variable_name), null, [], 1);
                exit();
            }

            if (in_array($variable_name, $reserved_setting_keys, true)) {
                $objTelegramDispatcher->sendText($id_bot_from_webhook, $token, $message_chat_id, '⚠️ Нельзя изменить системный ключ через /set: ' . htmlspecialchars($variable_name), null, [], 1);
                exit();
            }

            logEvent('Admin command /set', ['admin' => $chat_id, 'variable' => $variable_name, 'value' => $new_value]);

            $updated_settings = $scenario_settings;
            $updated_settings[$variable_name] = $new_value;
            $objScenarios->setSettings($id_scenario, $updated_settings);

            $objTelegramDispatcher->sendText($id_bot_from_webhook, $token, $message_chat_id, '✅ Настройка сценария обновлена: ' . htmlspecialchars($variable_name) . ' = ' . htmlspecialchars($new_value), null, [], 1);
            logEvent('Admin scenario setting updated', ['admin' => $chat_id, 'variable' => $variable_name]);
            exit();
        }

        // /list_settings - List all custom scenario settings (excluding reserved keys)
        if ($command === '/list_settings') {
            logEvent('Admin command /list_settings', ['admin' => $chat_id]);

            $reserved_setting_keys = ['administrators', 'destinations', 'google_credentials', 'google_location', 'save_all_steps_to_history', '_var_meta'];
            $custom_settings = array_diff_key($scenario_settings, array_flip($reserved_setting_keys));
            $var_meta = $scenario_settings['_var_meta'] ?? [];

            $lines = ["⚙️ Настройки сценария:\n"];
            foreach ($custom_settings as $key => $value) {
                if (!empty($var_meta[$key]['hide_from_list'])) {
                    continue;
                }
                $line = '<code>' . htmlspecialchars($key) . '</code> = ' . htmlspecialchars((string)$value);
                if (!empty($var_meta[$key]['comment'])) {
                    $line .= ' — ' . htmlspecialchars($var_meta[$key]['comment']);
                }
                $lines[] = $line;
            }

            if (count($lines) === 1) {
                $objTelegramDispatcher->sendText($id_bot_from_webhook, $token, $message_chat_id, 'ℹ️ Пользовательских настроек сценария нет.', null, [], 1);
                exit();
            }

            $objTelegramDispatcher->sendText($id_bot_from_webhook, $token, $message_chat_id, implode("\n", $lines), null, ['parse_mode' => 'HTML'], 1);
            logEvent('Admin listed scenario settings', ['admin' => $chat_id, 'count' => count($lines) - 1]);
            exit();
        }
    }
}

// =========================================================
// ГЛАВНЫЙ РОУТЕР
// =========================================================

// Handle /deleteme command
if ($normalized_user_input_text === '/deleteme') {
    logEvent('Command /deleteme: User requested data deletion', [
        'chat_id' => $chat_id, 
        'id_bot' => $id_bot_from_webhook
    ]);
    
    // Call the deletion method
    $objSubscribers->deleteHistoryTGSubscriber(
        $id_user,
        $id_bot_from_webhook,
        $chat_id
    );
    
    // Send confirmation message
    $objTelegramDispatcher->sendText(
        $id_bot_from_webhook,
        $token,
        $chat_id,
        '✅ Все ваши данные были удалены. Отправьте /start, чтобы начать заново.',
        null,
        [],
        1
    );
    
    logEvent('Data deletion completed', ['chat_id' => $chat_id]);
    exit();
}

// /myid - Show user's chat_id and username (works anywhere)
if ($normalized_user_input_text === '/myid') {
    $user_info = $update['message']['from'] ?? [];
    $message_chat_id = $update['message']['chat']['id'] ?? $chat_id; // Chat where message was sent
    
    $username = isset($user_info['username']) ? '@' . $user_info['username'] : 'нет username';
    $first_name = $user_info['first_name'] ?? '';
    $last_name = $user_info['last_name'] ?? '';
    $full_name = trim($first_name . ' ' . $last_name);
    
    $response = "👤 Ваша информация:\n\n";
    if (!empty($full_name)) {
        $response .= "Имя: {$full_name}\n";
    }
    $response .= "Username: {$username}\n";
    $response .= "Chat ID: <code>{$chat_id}</code>";
    
    $objTelegramDispatcher->sendText(
        $id_bot_from_webhook,
        $token,
        $message_chat_id, // Send to the chat where command was called
        $response,
        null,
        ['parse_mode' => 'HTML'],
        1
    );
    
    logEvent('Command /myid', ['chat_id' => $chat_id, 'username' => $username, 'message_chat' => $message_chat_id]);
    exit();
}

$target_module_key = 'scenario';
$target_module_id = null;
$target_state_key = null;

if ($normalized_user_input_text === '/start') {
    // Subscriber and FSM rows are now both ensured unconditionally above (for every
    // update, not just /start) — nothing left to do here but set the target state.
    logEvent("Команда /start: инициализация FSM-состояния. id_scenario = '{$id_scenario}'");

    $target_state_key = 'start';
} elseif ($is_callback) {
    list($event_str, $params_str, $nav_str) = explode('|', $callback_data . '||');
    list($prefix, $state_id_from_cb, $action_or_slot_id) = explode(':', $event_str . '::');

    $parentStepData = $objFSMstates->getStepInfoById($state_id_from_cb);
    $tag = $objHistory->resolveTag($parentStepData);

    if ($prefix === 'Sch') {        
        // >>>>> ОБРАБОТКА КОЛБЭКОВ МОДУЛЯ РАСПИСАНИЯ <<<<<
        // Set bot timezone for proper time display
        $bot_timezone = TimezoneHelper::getBotTimezoneFromBotId($id_bot_from_webhook, $objBots);

        // Определение расписания
        $objScheduleModule->setBotTimezone($bot_timezone);
        $schedule_id = $parentStepData['next_module_id'] ?? null;

        parse_str($params_str, $params);

        switch ($action_or_slot_id) {
            // ==========================================================
            // КЕЙС 1: Пользователь листает дни в календаре
            // ==========================================================
            case 'show_day':
                $response = $objScheduleModule->getScheduleInterface($schedule_id, $state_id_from_cb, $nav_str, $params['date']);
                if (!empty($response['no_slots'])) {
                    $pinTargets = getSchedulePinTargets($parentStepData);
                    if (!empty($pinTargets['no_slots_target'])) {
                        processStep($pinTargets['no_slots_target'], 'scenario', null, $context);
                        exit;
                    }
                }
                $objTelegramDispatcher->editText($id_bot_from_webhook, $token, $chat_id, $message_id, $response['text'], $response['keyboard_json'], [], 1);
                break;

            // ==========================================================
            // КЕЙС 4 (DEFAULT): Пользователь выбирает слот для бронирования
            // ==========================================================
            default:
                // Если у пользователя уже есть активная бронь в этом тэге — сценарий
                // уже подтвердил намерение через роутер+сообщение до повторного входа
                // в модуль, так что выбор нового слота здесь трактуем как неявный
                // перенос: отменяем старую бронь и продолжаем как обычно.
                $booking_status = $objVariableManager->get($chat_id, $id_scenario, 'booking_status', $tag);
                $is_reschedule = false;

                if ($booking_status === 'active') {
                    $current_booking = $objScheduleModule->getUserBooking($chat_id, $schedule_id, $tag);
                    if (!empty($current_booking) && isset($current_booking['booking_id'])) {
                        $objScheduleModule->cancelBooking($current_booking['booking_id']);
                        $is_reschedule = true;
                    }
                }

                $slot_id = (int)$action_or_slot_id;
                $block_tags = isset($parentStepData['block_tags']) ? $parentStepData['block_tags'] : null;

                try {
                    $booking_result = $objScheduleModule->createBooking($slot_id, $chat_id, $block_tags);
                } catch (Exception $e) {
                    logEvent("[Schedule] createBooking выбросил исключение", ['slot_id' => $slot_id, 'error' => $e->getMessage()], 'ERROR');
                    $pinTargets = getSchedulePinTargets($parentStepData);
                    if (!empty($pinTargets['error_target'])) {
                        $objVariableManager->set($chat_id, $id_scenario, ['booking_error' => 'exception'], $tag);
                        processStep($pinTargets['error_target'], 'scenario', null, $context);
                        exit;
                    }
                    $booking_result = false;
                }

                if ($booking_result === true) {
                    // --- СЦЕНАРИЙ А: Успешное бронирование ---
                    $slot_data_query = "SELECT slot_time_start, slot_time_end FROM schedule_slots WHERE id = :slot_id";
                    $slot_info = $objData->Query($slot_data_query, ['slot_id' => $slot_id], false, true);
                    if (empty($slot_info)) {
                        logEvent("КРИТИЧЕСКАЯ ОШИБКА: Не удалось получить данные слота после успешного бронирования.", ['slot_id' => $slot_id], 'ERROR');
                        $pinTargets = getSchedulePinTargets($parentStepData);
                        if (!empty($pinTargets['error_target'])) {
                            $objVariableManager->set($chat_id, $id_scenario, ['booking_error' => 'refetch_failed'], $tag);
                            processStep($pinTargets['error_target'], 'scenario', null, $context);
                        }
                        exit;
                    }

                    // Get bot timezone with proper fallback
                    $bot_timezone = TimezoneHelper::getBotTimezoneFromBotId($id_bot_from_webhook, $objBots);

                    // Convert using TimezoneHelper
                    $slot_dt = TimezoneHelper::convertToBotTimezone($slot_info['slot_time_start'], $bot_timezone);
                    $booking_datetime_for_trigger = $slot_dt ? $slot_dt->format('Y-m-d H:i:s') : $slot_info['slot_time_start'];

                    // What each absolute trigger already fired for, carried into the new tasks below
                    $fired_memory = getFiredTriggerMemory($chat_id, $id_scenario, $tag);

                    $objData->Query(
                        'UPDATE trigger_queue SET status = \'cancelled\'
                        WHERE chat_id = :chat_id AND id_scenario = :id_scenario AND trigger_block_tag = :tag AND status = \'pending\'',
                        ['chat_id' => $chat_id, 'id_scenario' => $id_scenario, 'tag' => $tag]
                    );

                    // Ищет только те триггеры, у которых в условиях есть rule_type: absolute
                    $sql_find_triggers = "SELECT state_key FROM fsm_states 
                                        WHERE id_scenario = :id_scenario 
                                        AND type_text = 'trigger'
                                        AND JSON_CONTAINS(conditions_json, '{\"rule_type\": \"absolute\"}')
                                        AND JSON_CONTAINS(block_tags, JSON_QUOTE(:primary_tag))";

                    $all_triggers = $objData->Query($sql_find_triggers, ['id_scenario' => $id_scenario, 'primary_tag' => $tag], true, true);

                    if (!empty($all_triggers)) {
                        $sql_insert_task = "INSERT INTO trigger_queue (chat_id, id_scenario, trigger_block_key, trigger_block_tag, base_datetime, processed_conditions) VALUES (:chat_id, :id_scenario, :trigger_block_key, :trigger_block_tag, :base_datetime, :processed_conditions)";

                        foreach ($all_triggers as $trigger) {
                            $carried = $fired_memory[$trigger['state_key']] ?? [];
                            $objData->Query($sql_insert_task, [
                                'chat_id'              => $chat_id,
                                'id_scenario'          => $id_scenario,
                                'trigger_block_key'    => $trigger['state_key'],
                                'trigger_block_tag'    => $tag,
                                'base_datetime'        => $booking_datetime_for_trigger,
                                'processed_conditions' => !empty($carried) ? json_encode($carried) : null
                            ]);
                        }
                    } else {
                        logEvent("Нет абсолютных триггеров для планирования после бронирования.", ['scenario_id' => $id_scenario], 'INFO');
                    }

                    $nav_parts = explode(':', $nav_str);
                    $next_state_key = end($nav_parts);

                    // Prepare booking variables to add to context
                    $booking_context = [
                        'booking_status' => 'active',
                        'booking_slot_id' => $slot_id,
                        'booking_datetime' => $booking_datetime_for_trigger,
                        'booking_start_time' => $slot_info['slot_time_start'],
                        'booking_end_time' => $slot_info['slot_time_end']
                    ];

                    // Display variables (bot timezone), same format as injectBookingStatus,
                    // so they're current right after booking/rescheduling and in reminders
                    $slot_end_dt = TimezoneHelper::convertToBotTimezone($slot_info['slot_time_end'], $bot_timezone);
                    if ($slot_dt) {
                        $booking_context['booking_time_formatted'] = $slot_dt->format('d.m.Y в H:i');
                        $booking_context['booking_date'] = $slot_dt->format('Y-m-d');
                        $booking_context['booking_time_start'] = $slot_dt->format('H:i');
                    }
                    if ($slot_end_dt) {
                        $booking_context['booking_time_end'] = $slot_end_dt->format('H:i');
                    }

                    $current_cancellation_count = $objVariableManager->get($chat_id, $id_scenario, 'cancellation_count', $tag, $context);
                    if ($current_cancellation_count === null) {
                        $booking_context['cancellation_count'] = 0;
                    }

                    $current_reschedule_count = $objVariableManager->get($chat_id, $id_scenario, 'reschedule_count', $tag, $context);
                    if ($is_reschedule) {
                        $booking_context['reschedule_count'] = (int)($current_reschedule_count ?? 0) + 1;
                    } elseif ($current_reschedule_count === null) {
                        $booking_context['reschedule_count'] = 0;
                    }

                    $context = array_merge($context, $booking_context);
                    $objVariableManager->set($chat_id, $id_scenario, $context, $tag);

                    if ($next_state_key) {
                        processStep($next_state_key, 'scenario', null, $context);
                    } else {
                        logEvent("Бронь прошла успешно, но не найден следующий шаг для перехода!", ['nav_string' => $nav_str], 'ERROR');
                        $objTelegramDispatcher->editText($id_bot_from_webhook, $token, $chat_id, $message_id, "✅ Запись прошла успешно! (Нет шага для перехода)", null, [], 1);
                    }
                    exit; // Важно завершить скрипт после вызова processStep

                } else {
                    // --- СЦЕНАРИЙ В: Слот только что заняли (createBooking вернул false) ---
                    logEvent("Слот уже занят, не удалось забронировать", ['slot_id' => $slot_id], 'WARNING');

                    $parentStepData = $objFSMstates->getStepInfoById($state_id_from_cb);
                    $schedule_id = $parentStepData['next_module_id'];
                    $response = $objScheduleModule->getScheduleInterface($schedule_id, $state_id_from_cb, $nav_str, null);
                    if (!empty($response['no_slots'])) {
                        $pinTargets = getSchedulePinTargets($parentStepData);
                        if (!empty($pinTargets['no_slots_target'])) {
                            processStep($pinTargets['no_slots_target'], 'scenario', null, $context);
                            exit;
                        }
                    }
                    //TODO: test the doublebooking
                    $error_text = "⚠️ Увы, этот слот только что заняли. Пожалуйста, выберите другой.\n\n";
                    $final_text = $response['text'] ? $error_text . $response['text'] : "К сожалению, свободных слотов больше нет. Нажмите на /start чтобы начать заново.";
                    $objTelegramDispatcher->editText($id_bot_from_webhook, $token, $chat_id, $message_id, $final_text, $response['keyboard_json'], [], 1);
                    exit;
                }
                break;
        }

        exit; // Важно завершить выполнение скрипта после обработки колбэка модуля
    }

    // --- БЛОК ОБРАБОТКА ОБЫЧНЫХ КОЛБЭКОВ ---
    // "Sc:{id_scenario}:{state_key}:{answer}" splits into prefix / scenario id / state_key: the block that
    // holds the clicked button is the third part
    $clicked_block = $objFSMstates->getCurrentStep($id_scenario, $action_or_slot_id)[0] ?? null;
    $target_info = getTargetFromCallback($callback_data, $clicked_block);
    $target_state_key = $target_info[0];

    if ($target_state_key) {
        $target_module_key = $target_info[1];
        $target_module_id = $target_info[2];
        processStep($target_state_key, $target_module_key, $target_module_id, $context);
        exit();
    } else {
        // Нажата кнопка, но мы не смогли понять, куда она должна вести.
        logEvent(
            "Не удалось определить целевой шаг из callback-данных обычной кнопки!",
            ['callback' => $callback_data],
            'ERROR'
        );
        exit('Извините, эта кнопка временно не работает.');
    }
} else {
    // --- БЛОК ОБРАБОТКА ТЕКСТОВОГО ВВОДА ПОЛЬЗОВАТЕЛЯ ---
    $fsmSubscriber = $objFSM->getFsmSubscriber($chat_id, $id_scenario);
    if (empty($fsmSubscriber)) {
        // Улика: "Пользователь-призрак"
        logEvent("Попытка обработать текст от пользователя без сохраненного состояния (FSM).", [], 'WARNING');
        exit();
    }

    $currentStepDataArray = $objFSMstates->getCurrentStep($id_scenario, $fsmSubscriber['current_state']);
    if (empty($currentStepDataArray)) {
        // Состояние есть, а шага нет (ошибка в логике сценария)
        logEvent("Критическая ошибка: Не найден шаг в базе для существующего состояния '{$fsmSubscriber['current_state']}'!", [], 'ERROR');
        exit('Error: Step not found for state ' . $fsmSubscriber['current_state']);
    }
    $currentStepData = $currentStepDataArray[0];

    $validation_passed = true;

    $val_ctx = buildWebhookContext($context);
    $validation_error = $objActionRunner->validate($currentStepData, $user_input_text, $val_ctx);

    if ($validation_error !== null) {
        $validation_passed = false;

        // Show the same block again with the error in its text. No state change, no actions,
        // no history: the user simply answers again. The old question is replaced.
        $val_msg = $objBlockRenderer->render($currentStepData, $val_ctx, $validation_error);
        $objTelegramDispatcher->sendStep(
            $id_bot_from_webhook, $token, $chat_id,
            ['media_id' => $val_msg['media_id']],
            $val_msg['text'], $val_msg['keyboard'],
            null, 1, true
        );
    }

    if ($validation_passed) {
        $target_state_key = isset($currentStepData['next_state']) ? $currentStepData['next_state'] : null;
    }
}

// Если не удалось определить следующий шаг, логируем и завершаем
if (!$target_state_key) {
    logEvent("Не удалось определить следующий шаг. Работа остановлена.", ['last_known_state' => isset($fsmSubscriber) ? $fsmSubscriber['current_state'] : null], 'WARNING');
    exit('No target state found.');
}

processStep($target_state_key, $target_module_key, $target_module_id, $context);
logEvent("--- [КОНЕЦ] Работа вебхука завершена. ---");

/**
 * What the absolute triggers of a user already fired for: trigger_block_key => ["uuid@anchor_timestamp", ...].
 * The newest task of every trigger holds the whole history (it is carried into each new task), so a
 * condition never fires twice for the same datetime, however many times the tasks are replaced.
 */
function getFiredTriggerMemory($chat_id, $id_scenario, $tag)
{
    global $objData;

    $memory = [];
    $tasks = $objData->Query(
        'SELECT trigger_block_key, processed_conditions FROM trigger_queue
        WHERE chat_id = :chat_id AND id_scenario = :id_scenario AND trigger_block_tag = :tag
        ORDER BY id DESC',
        ['chat_id' => $chat_id, 'id_scenario' => $id_scenario, 'tag' => $tag], true, true
    );
    foreach ((array)$tasks as $task) {
        $trigger_key = $task['trigger_block_key'];
        if (isset($memory[$trigger_key])) continue; // an older task of the same trigger
        $entries = !empty($task['processed_conditions']) ? json_decode($task['processed_conditions'], true) : [];
        $memory[$trigger_key] = array_values(array_filter((array)$entries, function ($entry) {
            return strpos($entry, '@') !== false; // bare uuids belong to the old once-per-task format
        }));
    }
    return $memory;
}

/**
 * Absolute triggers anchored on a variable ({last_visit}, {deadline}) have no booking to queue them, so every
 * update makes sure the user has a pending task for each of them (the cron evaluates the condition).
 */
function queueVariableAnchoredTriggers($chat_id, $id_scenario)
{
    global $objData, $objHistory;

    $booking_presets = ['{booking_start_time}', '{booking_end_time}', '{booking_created_at}', '{booking_datetime}'];

    $triggers = $objData->Query(
        "SELECT state_key, conditions_json, block_tags FROM fsm_states
        WHERE id_scenario = :id_scenario AND type_text = 'trigger'
        AND JSON_CONTAINS(conditions_json, '{\"rule_type\": \"absolute\"}')",
        ['id_scenario' => $id_scenario], true, true
    );

    foreach ((array)$triggers as $trigger) {
        $conditions = json_decode($trigger['conditions_json'] ?? '[]', true);
        $anchored_on_variable = false;
        foreach ((array)$conditions as $condition) {
            if (is_array($condition) && ($condition['rule_type'] ?? null) === 'absolute'
                && !in_array($condition['date_variable'] ?? '{booking_datetime}', $booking_presets, true)) {
                $anchored_on_variable = true;
            }
        }
        if (!$anchored_on_variable) continue;

        $pending = $objData->Query(
            "SELECT id FROM trigger_queue
            WHERE chat_id = :chat_id AND id_scenario = :id_scenario AND trigger_block_key = :key AND status = 'pending' LIMIT 1",
            ['chat_id' => $chat_id, 'id_scenario' => $id_scenario, 'key' => $trigger['state_key']], false, true
        );
        if (!empty($pending)) continue;

        $tag = $objHistory->resolveTag($trigger);
        $carried = getFiredTriggerMemory($chat_id, $id_scenario, $tag)[$trigger['state_key']] ?? [];
        $objData->Query(
            'INSERT INTO trigger_queue (chat_id, id_scenario, trigger_block_key, trigger_block_tag, base_datetime, processed_conditions)
            VALUES (:chat_id, :id_scenario, :trigger_block_key, :trigger_block_tag, :base_datetime, :processed_conditions)',
            [
                'chat_id'              => $chat_id,
                'id_scenario'          => $id_scenario,
                'trigger_block_key'    => $trigger['state_key'],
                'trigger_block_tag'    => $tag,
                'base_datetime'        => date('Y-m-d H:i:s'),
                'processed_conditions' => !empty($carried) ? json_encode($carried) : null
            ]
        );
    }
}

/**
 * Читает пины Schedule-модуля (no_slots_target / error_target), сохранённые
 * в fsm_states.params_json. Безопасна к отсутствию/битому JSON.
 */
function getSchedulePinTargets($stepData)
{
    $targets = ['no_slots_target' => null, 'error_target' => null];
    if (empty($stepData['params_json'])) {
        return $targets;
    }
    $decoded = json_decode($stepData['params_json'], true);
    if (!is_array($decoded)) {
        return $targets;
    }
    global $objBlockExecutor, $context;
    $ctx = buildWebhookContext($context);
    $targets['no_slots_target'] = $objBlockExecutor->resolveTarget($decoded['no_slots_target'] ?? null, $stepData, $ctx);
    $targets['error_target']    = $objBlockExecutor->resolveTarget($decoded['error_target'] ?? null, $stepData, $ctx);
    return $targets;
}

/**
 * ExecutionContext for the current webhook update.
 *
 * @param array $context botIndex vars (identity, group_id, scenario settings, booking context ...)
 */
function buildWebhookContext($context = [])
{
    global $chat_id, $id_bot_from_webhook, $id_scenario, $id_user, $token, $scenario_settings,
        $message_id, $is_callback, $update, $normalized_user_input_text;

    $ctx = new ExecutionContext($chat_id, $id_bot_from_webhook, $id_scenario, $id_user, $token);
    $ctx->scenario_settings = is_array($scenario_settings) ? $scenario_settings : [];
    $ctx->priority = 1;
    $ctx->entry = ($normalized_user_input_text === '/start') ? 'start' : ($is_callback ? 'callback' : 'input');
    // A button click edits the clicked message; text input and /start send a fresh one
    $ctx->edit_message_id = ($is_callback && $message_id) ? $message_id : null;
    // Telegram needs no response body: release the HTTP connection after the first send
    $ctx->release_connection = true;

    $vars = is_array($context) ? $context : [];
    $user_info = $update['callback_query']['from'] ?? ($update['message']['from'] ?? []);
    if (!empty($user_info)) {
        $vars['first_name'] = $user_info['first_name'] ?? '';
        $vars['last_name']  = $user_info['last_name'] ?? '';
        $vars['username']   = $user_info['username'] ?? '';
    }
    // {current_state}: the block the user is on now (the executor updates it on every hop)
    global $objFSM, $previous_last_visit, $previous_state_at_rest;
    $fsm_row = $objFSM->getFsmSubscriber($chat_id, $id_scenario);
    $vars['current_state'] = $fsm_row['current_state'] ?? null;
    $vars['previous_state'] = $previous_state_at_rest; // before the first hop; the executor sets it per hop
    $vars['last_visit'] = $previous_last_visit; // the stored value is already this update's
    $ctx->vars = $vars;

    return $ctx;
}

/**
 * Moves the user to $state_key through the BlockExecutor.
 * $module_key / $module_id are kept for the call sites; the executor takes them from the block itself.
 */
function processStep($state_key, $module_key, $module_id, $context = [])
{
    global $chat_id, $id_scenario, $id_bot_from_webhook, $token, $is_callback, $message_id,
        $callback_data, $user_input_text, $normalized_user_input_text,
        $objFSM, $objFSMstates, $objSubscribers, $objHistoryRecorder, $objBlockExecutor, $objTelegramDispatcher;

    logEvent("Переход на шаг сценария", ['state_key' => $state_key]);

    // Banned users get nothing moved, nothing recorded
    $subscriberData = $objSubscribers->getSubscriberByChatAndBotId($chat_id, $id_bot_from_webhook);
    if (!empty($subscriberData) && !empty($subscriberData[0]['is_banned'])) {
        $ban_message = "К сожалению, ваше участие в этом диалоге ограничено.";
        if ($is_callback && $message_id) {
            $objTelegramDispatcher->editText($id_bot_from_webhook, $token, $chat_id, $message_id, $ban_message, null, [], 1);
        } else {
            $objTelegramDispatcher->sendText($id_bot_from_webhook, $token, $chat_id, $ban_message, null, [], 1);
        }
        logEvent("Действие от заблокированного пользователя было отклонено.", [], 'WARNING');
        exit();
    }

    $ctx = buildWebhookContext($context);
    $is_start = ($normalized_user_input_text === '/start');

    // The block the user is leaving: record their answer to it
    $fsmRow = $objFSM->getFsmSubscriber($chat_id, $id_scenario);
    if (!$is_start && !empty($fsmRow)) {
        $leaving = $objFSMstates->getCurrentStep($id_scenario, $fsmRow['current_state']);
        if (isset($leaving[0]) && ($leaving[0]['type_text'] ?? null) !== 'trigger') {
            $objHistoryRecorder->recordAnswer($leaving[0], $fsmRow, $callback_data, $user_input_text, $ctx);
        }
    }

    // /start is a forced entry; everything else expects the state we just read
    $ctx->expected_state = $is_start ? null : ($fsmRow['current_state'] ?? null);

    $objBlockExecutor->enter($ctx, $state_key);
}

/**
 * Разбирает callback_data
 */
function getTargetFromCallback($data, $parentStepData = null)
{
    // A button target with variables lives on the button itself, not in callback_data
    if (!empty($parentStepData['keyboard_json'])) {
        $kb = json_decode($parentStepData['keyboard_json'], true);
        foreach ($kb['inline_keyboard'] ?? [] as $row) {
            foreach ($row as $btn) {
                if (isset($btn['target']) && ($btn['callback_data'] ?? null) === $data) {
                    global $objBlockExecutor, $context;
                    $key = $objBlockExecutor->resolveTarget($btn['target'], $parentStepData, buildWebhookContext($context));
                    if (!$key) {
                        global $objHistory, $objVariableManager, $chat_id, $id_scenario;
                        $diag_tag = $objHistory->resolveTag($parentStepData);
                        logEvent("getTargetFromCallback: Цель кнопки с переменной вычислилась в пустое значение.", [
                            'target'      => $btn['target'],
                            'state_key'   => $parentStepData['state_key'] ?? null,
                            'tag'         => $diag_tag,
                            'block_tags'  => $parentStepData['block_tags'] ?? null,
                            'stored_vars' => array_keys((array)$objVariableManager->get($chat_id, $id_scenario, null, $diag_tag)),
                        ], 'WARNING');
                    }
                    return $key ? array($key, 'scenario', null) : array(null, null, null);
                }
            }
        }
    }

    if (empty($data) || strpos($data, '|') === false) {
        // Улика: "Пришла битая callback_data"
        logEvent("getTargetFromCallback: Получены некорректные данные (пусто или нет '|').", ['raw_data' => $data], 'WARNING');
        return array(null, null, null);
    }
    $parts = explode('|', $data);
    if (count($parts) < 3 || empty($parts[2])) {
        logEvent("getTargetFromCallback: Неверное количество частей в callback_data.", ['raw_data' => $data], 'WARNING');
        return array(null, null, null);
    }
    $target_string = $parts[2];
    $target_parts = explode(':', $target_string);
    if (count($target_parts) < 2) {
        logEvent("getTargetFromCallback: Не удалось извлечь ключ шага из третьей части.", ['target_string' => $target_string], 'WARNING');
        return array(null, null, null);
    }
    $target_state_key = end($target_parts);
    return array($target_state_key, 'scenario', null);
}

/**
 * Resolve username or chat_id to actual chat_id
 * @param string $input - Can be numeric chat_id or @username
 * @param object $objSubscribers - Subscribers object
 * @param int $id_bot - Bot ID
 * @return array|null - ['chat_id' => ..., 'user_info' => [...]] or null if not found
 */
function resolveUserIdentifier($input, $objSubscribers, $id_bot) {
    $input = trim($input);
    
    // If numeric, treat as chat_id
    if (is_numeric($input)) {
        $subscriber = $objSubscribers->getSubscriberByChatAndBotId($input, $id_bot);
        if (!empty($subscriber)) {
            return [
                'chat_id' => $input,
                'user_info' => $subscriber[0]
            ];
        }
        return null;
    }
    
    // If starts with @, treat as username
    if (strpos($input, '@') === 0) {
        $username = substr($input, 1); // Remove @
    } else {
        $username = $input;
    }
    
    // Search by username in subscribers table
    $query = "
        SELECT * FROM subscribers 
        WHERE user_name = :username 
        AND id_bot = :id_bot
    ";
    
    global $objData;
    $result = $objData->Query($query, [
        'username' => $username,
        'id_bot' => $id_bot
    ], 0, 1);
    
    if (!empty($result)) {
        return [
            'chat_id' => $result['chat_id'],
            'user_info' => $result
        ];
    }
    
    return null;
}