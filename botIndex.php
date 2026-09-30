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
$objMessageSender->getObjDatabase($objData);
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
$objVariableManager->set($chat_id, $id_scenario, ['group_id' => $group_id], 'default');

$scenario_settings = $objScenarios->getSettings($id_scenario);
$context = array_merge($context, $scenario_settings); // Add scenario settings to context for variable manager
$objVariableManager->setScenarioSettings($scenario_settings);

// =========================================================
// СБРОС ТРИГГЕРОВ
// =========================================================

// Сброс stuck_on_step при любой активности.
// Иммунитет (trigger_immunity_until) снимается только при смене шага — в processStep(),
// вместе с sent_relative_triggers, чтобы свободный текст не запускал устаревшие "дожимы".
$sql_reset_immunity = "UPDATE fsm_subscribers
                        SET stuck_on_step = NULL
                        WHERE chat_id = :chat_id AND id_scenario = :id_scenario";
$objData->Query($sql_reset_immunity, [
    'chat_id' => $chat_id,
    'id_scenario' => $id_scenario
]);

// Initialize ActionHandler
$actionHandler = new ActionHandler(
    $objData,
    $objHistory,
    $objTGbot, 
    $token, 
    $objBots, 
    $objVariableManager, 
    $objScheduleModule
);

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
                $objTGbot->sendMessage($token, $message_chat_id, '⚠️ Пользователь не найден: ' . htmlspecialchars($target_chat_id), null);
                exit();
            }

            $actual_chat_id = $resolved['chat_id'];
            $user_info = $resolved['user_info'];
            $user_display = trim(($user_info['first_name'] ?? '') . ' ' . ($user_info['last_name'] ?? ''));
            if (empty($user_display)) {
                $user_display = isset($user_info['user_name']) ? '@' . $user_info['user_name'] : 'ID: ' . $actual_chat_id;
            }

            $objSubscribers->deleteHistoryTGSubscriber($id_user, $id_bot_from_webhook, $actual_chat_id);
            $objTGbot->sendMessage($token, $message_chat_id, '✅ Данные пользователя удалены: ' . htmlspecialchars($user_display) . ' (chat_id: ' . htmlspecialchars($actual_chat_id) . ')', null);
            logEvent('Admin deletion completed', ['admin' => $chat_id, 'target' => $actual_chat_id]);
            exit();
        }

        // /ban or /unban [chat_id|@username]
        if (($command === '/ban' || $command === '/unban') && !empty($target_chat_id)) {
            logEvent('Admin command /ban', ['admin' => $chat_id, 'target_input' => $target_chat_id]);

            $resolved = resolveUserIdentifier($target_chat_id, $objSubscribers, $id_bot_from_webhook);
            if ($resolved === null) {
                $objTGbot->sendMessage($token, $message_chat_id, '⚠️ Пользователь не найден: ' . htmlspecialchars($target_chat_id), null);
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
                $objTGbot->sendMessage($token, $message_chat_id, '❌ Ошибка при изменении статуса блокировки.', null);
                logEvent('Ban toggle failed', ['target' => $actual_chat_id], 'ERROR');
                exit();
            }

            $status_text = ($new_status == 1) ? '🔒 заблокирован' : '🔓 разблокирован';
            $objTGbot->sendMessage($token, $message_chat_id, '✅ Пользователь ' . $status_text . ': ' . htmlspecialchars($user_display) . ' (chat_id: ' . htmlspecialchars($actual_chat_id) . ')', null);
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
                $objTGbot->sendMessage($token, $message_chat_id, '⚠️ Некорректное имя переменной: ' . htmlspecialchars($variable_name), null);
                exit();
            }

            if (in_array($variable_name, $reserved_setting_keys, true)) {
                $objTGbot->sendMessage($token, $message_chat_id, '⚠️ Нельзя изменить системный ключ через /set: ' . htmlspecialchars($variable_name), null);
                exit();
            }

            logEvent('Admin command /set', ['admin' => $chat_id, 'variable' => $variable_name, 'value' => $new_value]);

            $updated_settings = $scenario_settings;
            $updated_settings[$variable_name] = $new_value;
            $objScenarios->setSettings($id_scenario, $updated_settings);

            $objTGbot->sendMessage($token, $message_chat_id, '✅ Настройка сценария обновлена: ' . htmlspecialchars($variable_name) . ' = ' . htmlspecialchars($new_value), null);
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
                $objTGbot->sendMessage($token, $message_chat_id, 'ℹ️ Пользовательских настроек сценария нет.', null);
                exit();
            }

            $objTGbot->sendMessage($token, $message_chat_id, implode("\n", $lines), null, ['parse_mode' => 'HTML']);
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
    $objTGbot->sendMessage(
        $token, 
        $chat_id, 
        '✅ Все ваши данные были удалены. Отправьте /start, чтобы начать заново.', 
        null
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
    
    $objTGbot->sendMessage(
        $token,
        $message_chat_id, // Send to the chat where command was called
        $response,
        null,
        ['parse_mode' => 'HTML']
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
                $objTGbot->editMessageText($token, $chat_id, $message_id, $response['text'], $response['keyboard_json']);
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
                        $sql_insert_task = "INSERT INTO trigger_queue (chat_id, id_scenario, trigger_block_key, trigger_block_tag, base_datetime) VALUES (:chat_id, :id_scenario, :trigger_block_key, :trigger_block_tag, :base_datetime)";

                        foreach ($all_triggers as $trigger) {
                            $objData->Query($sql_insert_task, [
                                'chat_id'           => $chat_id,
                                'id_scenario'       => $id_scenario,
                                'trigger_block_key' => $trigger['state_key'],
                                'trigger_block_tag' => $tag,
                                'base_datetime'     => $booking_datetime_for_trigger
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
                        $objTGbot->editMessageText($token, $chat_id, $message_id, "✅ Запись прошла успешно! (Нет шага для перехода)", null);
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
                    $objTGbot->editMessageText($token, $chat_id, $message_id, $final_text, $response['keyboard_json']);
                    exit;
                }
                break;
        }

        exit; // Важно завершить выполнение скрипта после обработки колбэка модуля
    }

    // --- БЛОК ОБРАБОТКА ОБЫЧНЫХ КОЛБЭКОВ ---
    $target_info = getTargetFromCallback($callback_data);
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

    $actions = !empty($currentStepData['actions_json']) ? json_decode($currentStepData['actions_json'], true) : array();
    $validation_passed = true;
    
    foreach ($actions as $action) {
        if (isset($action['hook']) && $action['hook'] === 'validate') {
            if (!$actionHandler->{$action['function']}(array('user_text' => $user_input_text, 'chat_id' => $chat_id))) {
                logEvent("Валидация текста не пройдена.", ['validator' => $action['function'], 'text' => $user_input_text], 'WARNING');
                $validation_passed = false;
                break;
            }
        }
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
    $targets['no_slots_target'] = $decoded['no_slots_target'] ?? null;
    $targets['error_target']    = $decoded['error_target'] ?? null;
    return $targets;
}

/**
 * Обрабатывает логику перехода по шагам.
 * - Исправлена логика мгновенного прохода через Триггер.
 * - Вся остальная ваша логика сохранена.
 */
function processStep($state_key, $module_key, $module_id, $context = [])
{
    global $chat_id, $message_id, $is_callback, $user_input_text, $normalized_user_input_text, $id_scenario,
        $objFSM, $objFSMstates, $objTGbot, $token, $id_bot_from_webhook, $actionHandler, $id_user, $update, $callback_data,
        $objScheduleModule, $objSubscribers, $objHistory, $objData, $objBots, $objVariableManager, $objScenarios, $objMessageSender, $scenario_settings;

    logEvent("Переход на шаг сценария", ['state_key' => $state_key]);

    if (empty($context)) {
        $context = ['id_bot' => $id_bot_from_webhook, 'id_scenario' => $id_scenario, 'chat_id' => $chat_id]; // Ensure context has essential identifiers
    }

    if (!$is_callback && !empty($context['last_message_id'])) {
        $message_id = $context['last_message_id'];
        $is_callback = true;
    }

    // =========================================================================
    // >>>>> БЛОК ОЧИСТКИ ТРИГГЕРОВ <<<<<
    // =========================================================================
    // При любом действии пользователя очищаем поле с отправленными "дожимами"
    $sql_reset_triggers = "UPDATE fsm_subscribers SET sent_relative_triggers = NULL, stuck_on_step = NULL, trigger_immunity_until = NULL WHERE chat_id = :chat_id AND id_scenario = :id_scenario";
    $objData->Query($sql_reset_triggers, [
        'chat_id' => $chat_id,
        'id_scenario'  => $id_scenario
    ]);
    // =========================================================================	   

    // --- Блок проверки бана ---
    $subscriberData = $objSubscribers->getSubscriberByChatAndBotId($chat_id, $id_bot_from_webhook);
    if (!empty($subscriberData) && isset($subscriberData[0]['is_banned']) && $subscriberData[0]['is_banned'] == 1) {
        $ban_message = "К сожалению, ваше участие в этом диалоге ограничено.";
        if ($is_callback && $message_id) {
            $objTGbot->editMessageText($token, $chat_id, $message_id, $ban_message, null);
        } else {
            $objTGbot->sendMessage($token, $chat_id, $ban_message, null);
        }
        logEvent("Действие от заблокированного пользователя было отклонено.", [], 'WARNING');
        exit();
    }

    // Блок "При уходе"
    if ($normalized_user_input_text !== '/start') {
        $fsmSubscriberLeaving = $objFSM->getFsmSubscriber($chat_id, $id_scenario);
        if ($fsmSubscriberLeaving) {
            $lastStepArr = $objFSMstates->getCurrentStep($id_scenario, $fsmSubscriberLeaving['current_state']);
            if (isset($lastStepArr[0])) {
                $lastStepData = $lastStepArr[0];
                $lastStepType = $lastStepData['type_text'] ?? null;
                if ($lastStepType === 'trigger') {
                } else {
                    // Check if scenario has save_all_steps_to_history enabled
                    if (empty($scenario_settings)) {
                        $scenario_settings = $objScenarios->getSettings($id_scenario);
                    }
                    $save_all_steps_to_history = !empty($scenario_settings['save_all_steps_to_history']) ? 1 : 0;

                    // Check if previous step has saveUserAnswer action
                    $actionsOnExit = !empty($lastStepData['actions_json']) ? json_decode($lastStepData['actions_json'], true) : array();
                    $hasSaveUserAnswer = false;
                    $hasSaveDialogQuestion = false;

                    foreach ($actionsOnExit as $action) {
                        if ($action['function'] === 'saveUserAnswer') {
                            $hasSaveUserAnswer = true;
                        }
                        if ($action['function'] === 'saveDialogQuestion') {
                            $hasSaveDialogQuestion = true;
                        }
                    }
                    
                    // Save if: (1) has saveUserAnswer action, OR (2) save_all_steps_to_history is enabled
                    if ($hasSaveUserAnswer || $save_all_steps_to_history) {
                        if ($callback_data && !empty($lastStepData['keyboard_json'])) {
                            $kb = json_decode($lastStepData['keyboard_json'], true);
                            if (!empty($kb['inline_keyboard'])) {
                                foreach ($kb['inline_keyboard'] as &$row) {
                                    foreach ($row as &$btn) {
                                        if (strpos($btn['text'], '{') !== false) {
                                            $btn['text'] = $objVariableManager->replaceVarsInText(
                                                array_merge($lastStepData, ['message_text' => $btn['text']]),
                                                $chat_id, $context, $objSubscribers, $objHistory
                                            );
                                        }
                                        if (isset($btn['points'])) {
                                            $btn['points'] = (int)$objVariableManager->replaceVarsInText(
                                                array_merge($lastStepData, ['message_text' => $btn['points']]),
                                                $chat_id, $context, $objSubscribers, $objHistory
                                            );
                                        }
                                    }
                                }
                                unset($row, $btn);
                                $lastStepData['keyboard_json'] = json_encode($kb, JSON_UNESCAPED_UNICODE);
                            }
                        }
                        $historyData = $objHistory->buildHistoryData($callback_data, $user_input_text, $lastStepData, $fsmSubscriberLeaving, $id_user, $id_scenario);
                        $objHistory->saveFsmStep($historyData);
                        
                        // Create q_[state_key] and a_[state_key] variables for easy access in scenarios
                        if (!empty($historyData['state_key']) && !empty($historyData['is_answer'])) {
                            $state_key_for_var = $historyData['state_key'];
                            
                            // Extract clean question text
                            $full_block_text = $historyData['text_info_block'] ?? '';
                            $question_start_pos = strpos($full_block_text, '<b>');
                            $question_part = ($question_start_pos !== false) 
                                ? substr($full_block_text, $question_start_pos) 
                                : $full_block_text;
                            $raw_question_text = strip_tags($question_part);
                            
                            // Strip options list from question
                            $question_text = $raw_question_text;
                            if (preg_match('/(\s1[\.\)])/', $raw_question_text, $matches, PREG_OFFSET_CAPTURE)) {
                                $question_text = trim(substr($raw_question_text, 0, $matches[0][1]));
                            }
                            
                            // SIMPLIFIED: use text_answer directly, same as generateAndShowQuestionnaire
                            $answer_text = trim($historyData['text_answer'] ?? '');
                            
                            $tag = $objHistory->resolveTag($lastStepData);
                            $objVariableManager->set($chat_id, $id_scenario, [
                                "q_{$state_key_for_var}" => $question_text,
                                "a_{$state_key_for_var}" => $answer_text
                            ], $tag);
                        }
                    }

                    if ($hasSaveDialogQuestion) {
                        $input_text = $user_input_text;
                        
                        // Button click - resolve label from keyboard
                        if ($callback_data && strpos($callback_data, '|') !== false) {
                            $input_text = '';
                            $keyboard = json_decode($lastStepData['keyboard_json'] ?? '{}', true);
                            if (!empty($keyboard['inline_keyboard'])) {
                                foreach ($keyboard['inline_keyboard'] as $row) {
                                    foreach ($row as $button) {
                                        if ($button['callback_data'] === $callback_data) {
                                            $input_text = $button['text'];
                                            break 2;
                                        }
                                    }
                                }
                            }
                        }

                        if (!empty($input_text) && strpos(trim($input_text), '/') !== 0) {
                            $block_id = $lastStepData['state_key'];
                            $tag = $objHistory->resolveTag($lastStepData);
                            $var_name = 'ai_dialog_' . $block_id . '_question';
                            $objVariableManager->set($chat_id, $id_scenario, [$var_name => $input_text], $tag);
                        }
                    }
                }
            }
        }
    }

    // Получение данных нового шага
    $newStepArr = $objFSMstates->getCurrentStep($id_scenario, $state_key);
    if (!isset($newStepArr[0])) {
        logEvent(
            "КРИТИЧЕСКАЯ ОШИБКА: Не удалось получить данные для шага из базы данных!",
            ['scenario_id' => $id_scenario, 'state_key' => $state_key],
            'ERROR'
        );
        return;
    }
    $newStep = $newStepArr[0];

    // Обновляем состояние пользователя ДО обработки
    $objFSM->setFsmSubscriber($chat_id, $id_scenario, $state_key, $module_key, $module_id);

    // ГОТОВИМ УНИВЕРСАЛЬНЫЙ "РЮКЗАК" (КОНТЕКСТ)
    $context['chat_id'] = $chat_id;
    $context['id_bot'] = $id_bot_from_webhook;
    $context['id_scenario'] = $id_scenario;

    // Добавляем переменные из самого сценария ({administrators}, {destinations}, Google credentials)
    if (!empty($scenario_settings)) {
        $context = array_merge($context, $scenario_settings);
        $objVariableManager->setScenarioSettings($scenario_settings);
    }
    
    // Pre-populate system variables from webhook to avoid DB query in VariableManager
    // In cron/triggered contexts, VariableManager will still query DB via objSubscribers
    $user_info = $update['callback_query']['from'] ?? ($update['message']['from'] ?? []);
    if (!empty($user_info)) {
        $context['first_name'] = $user_info['first_name'] ?? '';
        $context['last_name'] = $user_info['last_name'] ?? '';
        $context['username'] = $user_info['username'] ?? '';
    }

    // ВЫПОЛНЯЕМ ДЕЙСТВИЯ, ПРИВЯЗАННЫЕ К ШАГУ
    $actionsOnEnter = !empty($newStep['actions_json']) ? json_decode($newStep['actions_json'], true) : [];
    $longestActionDuration = 0; // NEW: Track longest action execution time

    foreach ($actionsOnEnter as $action) {
        $hook = $action['hook'] ?? 'process'; // По умолчанию считаем 'process'

        // Выполняем действия, КРОМЕ валидации и действий 'after_send'.
        if ($hook !== 'validate' && $hook !== 'after_send') {

            $functionName = $action['function'] ?? null;
            if ($functionName && method_exists($actionHandler, $functionName)) {
                $startTime = microtime(true); 
                // logEvent(
                //     "Выполняем немедленное действие '{$functionName}' с хуком '{$hook}'",
                //     ['params' => $action['params'] ?? 'Нет параметров']
                // );

                $params_for_action = [
                    'chat_id' => $chat_id,
                    'id_bot' => $id_bot_from_webhook,
                    'id_scenario' => $id_scenario,
                    'stepData' => $newStep,
                    'params' => $action['params'] ?? [],
                    'user_info' => $update['callback_query']['from'] ?? ($update['message']['from'] ?? []),
                    'context' => $context,
                    'user_input_text' => $user_input_text,
                    'callback_data' => $callback_data,    
                ];
                $resultFromAction = $actionHandler->{$functionName}($params_for_action);
                            
                $duration = microtime(true) - $startTime; // Calculate duration
                $longestActionDuration = max($longestActionDuration, $duration); // Track longest
                
                if (is_array($resultFromAction)) {
                    $context = array_merge($context, $resultFromAction);
                }
            }
        }
        
        // Refresh connection if any action took more than 10 seconds
        if ($longestActionDuration > 10) {
            try {
                $objData->pdo = $objData->getFreshConnection();
            } catch (Exception $e) {
                logEvent("Ошибка обновления соединения: " . $e->getMessage(), [], 'ERROR');
            }
        }
    }

    // МАРШРУТИЗАЦИЯ И ОТПРАВКА ОТВЕТА
    $step_type = $newStep['type_text'] ?? null;

    if ($step_type === 'router') {
        $nextStep = handleRouterLogic($newStep, $context);
        if ($nextStep) {
            processStep($nextStep, 'scenario', null, $context);
        } else {
            logEvent("Роутер не определил следующий шаг. Выполнение остановлено.", ['router_step_key' => $state_key], 'WARNING');
        }
        return;
    } elseif ($step_type === 'trigger') {

        // Триггер в рамках вебхука - это всегда "проходной двор".
        // Логика "залипания" и "напоминаний" полностью лежит на крон-скрипте.
        $default_target = isset($newStep['next_state']) ? $newStep['next_state'] : null;

        if ($default_target) {
            // logEvent(message: "Триггер пройден мгновенно. Переходим к следующему шагу: '{$default_target}'", ['trigger_step_key' => $state_key]);
            processStep($default_target, 'scenario', null, $context);
        } else {
            logEvent("Триггер является 'тупиковым' (нет пути по умолчанию). Выполнение остановлено.", ['trigger_step_key' => $state_key], 'WARNING');
        }
        return;
    }

    // Если это расписание, то обрабатываем его особым образом - показываем интерфейс расписания и выходим, не доходя до отправки обычного сообщения
    if (isset($newStep['module_key']) && $newStep['module_key'] === 'schedule') {
        $schedule_id = $newStep['next_module_id'];
        $parent_state_id = $newStep['id_state'];
        $nav_key = "Sc:{$id_scenario}:{$newStep['next_state']}";

        if (empty($schedule_id)) {
            return;
        }

        // Set bot timezone for proper time display
        $bot_timezone = TimezoneHelper::getBotTimezoneFromBotId($id_bot_from_webhook, $objBots);
        $objScheduleModule->setBotTimezone($bot_timezone);

        $response = $objScheduleModule->getScheduleInterface($schedule_id, $parent_state_id, $nav_key, null);

        if (!empty($response['no_slots'])) {
            $pinTargets = getSchedulePinTargets($newStep);
            if (!empty($pinTargets['no_slots_target'])) {
                processStep($pinTargets['no_slots_target'], 'scenario', null, $context);
                return;
            }
        }

        $sent_message = null;
        if ($is_callback && $message_id) {
            $sent_message = $objTGbot->editMessageText($token, $chat_id, $message_id, $response['text'], $response['keyboard_json']);
        } else {

            $sent_message = $objTGbot->sendMessage($token, $chat_id, $response['text'], $response['keyboard_json']);
            // Улика: Удалось ли достучаться до Telegram?
            if (!$sent_message || (isset($sent_message['ok']) && !$sent_message['ok'])) {
                // Мы логируем только неудачу, т.к. удачных отправок будет слишком много.
                logEvent(
                    "Не удалось отправить сообщение в Telegram!",
                    ['reason' => isset($sent_message['description']) ? $sent_message['description'] : 'Unknown error', 'request_data' => ['text' => $response['text']]],
                    'ERROR'
                );
            }
        }

        if ($sent_message && isset($sent_message['result']['message_id'])) {
            $objTGbot->updateMessageTracking($objData, $chat_id, $id_bot_from_webhook, $sent_message['result']['message_id'], false);
        }

        return;
    }

    // Если это ОБЫЧНЫЙ ШАГ
    $message_text = $objVariableManager->replaceVarsInText(
        $newStep,
        $chat_id,
        $context,
        $objSubscribers,
        $objHistory
    );

    $keyboard = null;
    if (!empty($newStep['keyboard_json'])) {
        $keyboard = json_decode($newStep['keyboard_json'], true);
        if (!empty($keyboard['inline_keyboard'])) {
            foreach ($keyboard['inline_keyboard'] as &$row) {
                foreach ($row as &$btn) {
                    unset($btn['points']); // internal, resolved on click
                    if (strpos($btn['text'], '{') !== false) {
                        $btn['text'] = $objVariableManager->replaceVarsInText(
                            array_merge($newStep, ['message_text' => $btn['text']]),
                            $chat_id, $context, $objSubscribers, $objHistory
                        );
                    }
                }
            }
            unset($row, $btn);
        }
    }
    
    $has_text = !empty($message_text);
    $has_media = !empty($newStep['media_id']);
    $should_send_message = $has_text || $has_media;

    $sent_message = null;

    if ($should_send_message) {
        if (!$objMessageSender->claimRateSlot($id_bot_from_webhook, $objData, 1)) {
            logEvent('[botIndex] Rate limit deadline exceeded — sending best-effort', [
                'id_bot'  => $id_bot_from_webhook,
                'chat_id' => $chat_id
            ], 'ERROR');
            // Don't abort — send anyway, losing this message is worse than a brief over-limit
        }
        $objMessageSender->cleanRateLog($id_bot_from_webhook, $objData);

        $sent_message = $objTGbot->sendStepMessage(
            $objData,
            $token,
            $chat_id,
            $id_bot_from_webhook,
            $newStep,
            $message_text,
            $keyboard,
            $is_callback,
            $message_id
        );

        // Улика: Удалось ли достучаться до Telegram?
        if (!$sent_message || (isset($sent_message['ok']) && !$sent_message['ok'])) {
            logEvent(
                "Не удалось отправить сообщение в Telegram!",
                [
                    'reason' => $sent_message['description'] ?? 'Unknown error',
                    'request_data' => ['text' => $message_text],
                    'full_response' => $sent_message,  // ADD THIS
                    'has_media' => !empty($newStep['media_id']),
                    'media_id' => $newStep['media_id'] ?? null,
                    'media_url' => $newStep['media_url'] ?? null // TODO: deprecate media_url properly
                ],
                'ERROR'
            );
        }
    } else {
        // No message to send - just execute actions and move on
        logEvent("Блок без текста/медиа - только действия", ['state_key' => $state_key]);
    }

    if ($sent_message && isset($sent_message['result']['message_id'])) {
        // ПРАВИЛЬНЫЙ UPDATE:
        // Записываем ID нового сообщения в last_bot_message_id.
        $new_message_id = $sent_message['result']['message_id'];
        $objTGbot->updateMessageTracking($objData, $chat_id, $id_bot_from_webhook, $new_message_id, $has_media);
    }

        // Release HTTP connection — Telegram has its confirmation, rest runs in background
    if (function_exists('fastcgi_finish_request')) {
        fastcgi_finish_request();
    }

    // --- ВЫПОЛНЯЕМ ДЕЙСТВИЯ ПОСЛЕ ОТПРАВКИ СООБЩЕНИЯ ('after_send') ---
    if (is_array($actionsOnEnter)) {
        $longestActionDuration = 0; // Reset for after_send actions
        foreach ($actionsOnEnter as $action) {
            $hook = isset($action['hook']) ? $action['hook'] : '';
            
            if ($hook === 'after_send') {
                $functionName = isset($action['function']) ? $action['function'] : null;
                if ($functionName && method_exists($actionHandler, $functionName)) {
                    $startTime = microtime(true);
                    
                    $params_for_action = [
                        'chat_id' => $chat_id, 
                        'id_bot' => $id_bot_from_webhook, 
                        'id_scenario' => $id_scenario,
                        'stepData' => $newStep, 
                        'params' => isset($action['params']) ? $action['params'] : [],
                        'user_info' => isset($update['callback_query']['from']) ? $update['callback_query']['from'] : (isset($update['message']['from']) ? $update['message']['from'] : []),
                        'context' => $context,
                        'sent_message_id' => isset($sent_message['result']['message_id']) ? $sent_message['result']['message_id'] : null,
                        'user_input_text' => $user_input_text,  // ADD
                        'callback_data' => $callback_data,    
                    ];
                    
                    $resultFromAction = $actionHandler->{$functionName}($params_for_action);
                    
                    $duration = microtime(true) - $startTime; // Calculate duration
                    $longestActionDuration = max($longestActionDuration, $duration); // Update longest
                    
                    if (is_array($resultFromAction)) {
                        // logEvent(
                        //     "Действие 'after_send' '{$functionName}' вернуло результат. Обновляем контекст.",
                        //     ['has_ai_assessment' => isset($resultFromAction['ai_assessment']), 'ai_assessment_length' => isset($resultFromAction['ai_assessment']) ? strlen($resultFromAction['ai_assessment']) : 0]
                        // );
                        $context = array_merge($context, $resultFromAction);
                    }
                }
            }
        }
    }

    // NEW: Refresh connection if any action took more than 10 seconds
    if ($longestActionDuration > 10) {
        try {
            $objData->pdo = $objData->getFreshConnection();
        } catch (Exception $e) {
            logEvent("Ошибка обновления соединения: " . $e->getMessage(), [], 'ERROR');
        }
    }

    // --- АВТОПЕРЕХОД ---

    // 1. Проверяем, нужно ли ждать на ТЕКУЩЕМ шаге (том, что только что отправили)
    $hasButtonsOnCurrentStep = !empty($keyboard['inline_keyboard'][0]);

    $isWaitingOnCurrentStep = false;
    if (is_array($actionsOnEnter)) {
        foreach ($actionsOnEnter as $action) {
            // Проверяем, существует ли ключ 'hook', перед тем как его использовать
            $hook = isset($action['hook']) ? $action['hook'] : '';

            // Если на шаге есть валидация или сохранение ответа, мы ждем ввода от пользователя
            if ($hook === 'validate' || $action['function'] === 'saveUserAnswer' || $action['function'] === 'saveDialogQuestion') {
                $isWaitingOnCurrentStep = true;
                break;
            }
        }
    }

    // TODO: DOESNT WORK IF THE NEXT STEP IS ROUTER (check triggers too)!!!
    // TODO: processStep() and handleRouterLogic() here are duplicated in trigger_checker.php
    // (resolveRouterForTrigger) and should be consolidated into MessageSender::sendFsmBlockMessage().
    // MessageSender also needs: (1) router resolution chain, (2) per-bot rate limiting via shared DB
    // table so that botIndex webhook sends + all cron senders respect Telegram's 30 msg/sec per bot.
    // 2. Если ждать НЕ нужно (нет кнопок и нет ожидания ввода) и есть куда идти дальше...
    if (!$isWaitingOnCurrentStep && !$hasButtonsOnCurrentStep && !empty($newStep['next_state'])) {
        // ...то немедленно запускаем обработку следующего шага.
        $context['last_message_id'] = $sent_message['result']['message_id'] ?? null;
        log_to_file('[botIndex] auto-advance last_message_id=' . ($context['last_message_id'] ?? 'null'));
        log_to_file('[botIndex] processStep ' . $state_key . ': is_callback=' . ($is_callback?'true':'false') . ' message_id=' . ($message_id??'null') . ' last_message_id=' . ($context['last_message_id']??'null'));

        processStep($newStep['next_state'], 'scenario', null, $context);
    } else {
        // Если есть кнопки или нужно ждать ввода - просто завершаем работу.
        $reason = $hasButtonsOnCurrentStep ? 'has buttons' : 'waits for user input';
    }
}

/**
 * Обрабатывает логику блока-роутера.
 */
function handleRouterLogic($stepData, $context)
{
    global $objVariableManager, $objSubscribers, $objHistory;

    // TODO: check why assessQuestionnaireWithAi doesn't work here!!! 
    // Проверяем, что условия существуют и являются массивом
    $conditions = !empty($stepData['conditions_json']) ? json_decode($stepData['conditions_json'], true) : [];
    if (!is_array($conditions)) {
        $conditions = [];
    }

    // Group flat conditions into AND-groups.
    // Conditions with no group_id form standalone single-condition groups.
    $groups = [];
    $gid_index = []; // group_id => index in $groups
    
    foreach ($conditions as $condition) {
        if (!isset($condition['variable'])) continue; // skip malformed conditions

        $gid = $condition['group_id'] ?? null;

        if ($gid === null) {
            // Standalone condition — its own group
            $groups[] = [$condition];
        } elseif (isset($gid_index[$gid])) {
            // Append to existing named group
            $groups[$gid_index[$gid]][] = $condition;
        } else {
            // First condition of a new named group
            $gid_index[$gid] = count($groups);
            $groups[] = [$condition];
        }
    }

    // Evaluate groups in order — first group where ALL conditions match fires its target
    foreach ($groups as $group) {
        $group_matched = true;
        $group_target  = $group[0]['target'] ?? null; // all conditions in group carry same target

        foreach ($group as $condition) {
            // --- 2. Получение данных для сравнения ---
            // Use replace to resolve variable references (including {tag:variable})
            $variableName = $condition['variable'];
            $actualValue = $objVariableManager->replaceVarsInText(
                array_merge($stepData, ['message_text' => $variableName]),
                $context['chat_id'],
                $context,
                $objSubscribers,
                $objHistory
            );

            $ruleMatched = false;

            // RANGE OPERATOR (backward compatibility)
            if (isset($condition['from']) || isset($condition['to'])) {
                // ЛОГИКА ДЛЯ ДИАПАЗОНОВ
                $valueAsNumber = (float)$actualValue;
                $from = (isset($condition['from']) && $condition['from'] !== '') ? (float)$condition['from'] : -INF;
                $to = (isset($condition['to']) && $condition['to'] !== '') ? (float)$condition['to'] : INF;
                $ruleMatched = ($valueAsNumber >= $from && $valueAsNumber <= $to);

            } elseif (isset($condition['operator'])) {
                // ЛОГИКА ДЛЯ ОПЕРАТОРОВ
                $operator = $condition['operator'];
                $valueToCompare = $condition['value'] ?? '';
                
                // Resolve valueToCompare if it contains variables
                $valueToCompare = $objVariableManager->replaceVarsInText(
                    array_merge($stepData, ['message_text' => $valueToCompare]),
                    $context['chat_id'],
                    $context,
                    $objSubscribers,
                    $objHistory
                );
                
                // Determine comparison type: if at least one value is numeric, compare as numbers
                $leftIsNum  = is_numeric($actualValue);
                $rightIsNum = is_numeric($valueToCompare);
                if ($leftIsNum || $rightIsNum) {
                    $leftValue  = (float)$actualValue;
                    $rightValue = (float)$valueToCompare;
                } else {
                    $leftValue  = (string)$actualValue;
                    $rightValue = (string)$valueToCompare;
                }

                switch ($operator) {
                    case '==':  $ruleMatched = ($leftValue == $rightValue); break;
                    case '!=':  $ruleMatched = ($leftValue != $rightValue); break;
                    case '>':   $ruleMatched = ($leftValue >  $rightValue); break;
                    case '>=':  $ruleMatched = ($leftValue >= $rightValue); break;
                    case '<':   $ruleMatched = ($leftValue <  $rightValue); break;
                    case '<=':  $ruleMatched = ($leftValue <= $rightValue); break;
                    
                    case 'range':
                        $from = isset($condition['from']) && $condition['from'] !== '' ? (float)$condition['from'] : -INF;
                        $to = isset($condition['to']) && $condition['to'] !== '' ? (float)$condition['to'] : INF;
                        $ruleMatched = ((float)$actualValue >= $from && (float)$actualValue <= $to);
                        break;
                    
                    case 'contains':
                        $ruleMatched = ($valueToCompare !== '' && mb_stripos((string)$actualValue, (string)$valueToCompare, 0, 'UTF-8') !== false);
                        break;
                    case 'not_contains':
                        $ruleMatched = (mb_stripos((string)$actualValue, (string)$valueToCompare, 0, 'UTF-8') === false);
                        break;
                    case 'starts_with':
                        $ruleMatched = ($valueToCompare !== '' && mb_stripos((string)$actualValue, (string)$valueToCompare, 0, 'UTF-8') === 0);
                        break;
                    case 'ends_with':
                        if ($valueToCompare !== '') {
                            $actualStr = (string)$actualValue;
                            $compareStr = (string)$valueToCompare;
                            $expectedPos = mb_strlen($actualStr, 'UTF-8') - mb_strlen($compareStr, 'UTF-8');
                            $ruleMatched = ($expectedPos >= 0 && mb_stripos($actualStr, $compareStr, 0, 'UTF-8') === $expectedPos);
                        }
                        break;
                    
                    // LIST OPERATIONS
                    case 'in':
                    case 'not_in':
                        // Split by comma, trim each item
                        $listItems = array_map('trim', explode(',', (string)$valueToCompare));
                        $found = false;
                        
                        foreach ($listItems as $item) {
                            if (strcasecmp((string)$actualValue, $item) === 0) {
                                $found = true;
                                break;
                            }
                        }
                        $ruleMatched = ($operator === 'in') ? $found : !$found;
                        break;
                    
                    // STATE CHECKS
                    case 'is_empty':
                        $ruleMatched = ($actualValue === null || $actualValue === '');
                        break;
                    case 'is_not_empty':
                        $ruleMatched = ($actualValue !== null && $actualValue !== '');
                        break;
                }
            }

            // --- Если правило не сработало ---
            if (!$ruleMatched) {
                $group_matched = false;
                break;
            }
        }

        if ($group_matched) {
            logEvent("Роутер: группа сработала. Цель: '{$group_target}'.");
            return $group_target;
        }
    }

    // No group matched — use default path
    $defaultTarget = $stepData['next_state'] ?? null;
    logEvent("Роутер: Ни одно правило не сработало. Используется путь по умолчанию: '{$defaultTarget}'.");
    return $defaultTarget;
}

/**
 * Разбирает callback_data
 */
function getTargetFromCallback($data)
{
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