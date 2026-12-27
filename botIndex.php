<?php
$config = require_once 'config.php';
require_once 'classes/requireClasses.php';

// Rotate php_error.log if needed before setting it up
rotateLogIfNeeded(__DIR__ . '/php_error.log', 1, 10);

ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/php_error.log');
error_reporting(E_ALL);
logEvent('[НАЧАЛО] Запуск вебхука');

// Telegram webhook secret (setWebhook secret_token, see Bots::getWebhookSecret()): checked before the update
// is read or anything touches the DB. tokens.webhookSecretEnforce = false only logs a mismatch (rollout).
$secret_bot_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$expected_secret = $objBots->getWebhookSecret($secret_bot_id);
$received_secret = (string)($_SERVER['HTTP_X_TELEGRAM_BOT_API_SECRET_TOKEN'] ?? '');
if ($expected_secret === '' || !hash_equals($expected_secret, $received_secret)) {
    $enforce_secret = !empty($config['tokens']['webhookSecretEnforce']);
    // never log the expected secret or the received value (it may be a real, older secret)
    logEvent(
        $expected_secret === '' ? 'Webhook secret: tokens.webhookSecretKey is not set' : 'Webhook secret mismatch',
        [
            'bot_id' => $secret_bot_id,
            'ip' => $_SERVER['REMOTE_ADDR'] ?? '',
            'header_present' => isset($_SERVER['HTTP_X_TELEGRAM_BOT_API_SECRET_TOKEN']),
            'received_length' => strlen($received_secret),
            'enforced' => $enforce_secret
        ],
        $expected_secret === '' ? 'ERROR' : 'WARNING'
    );
    if ($enforce_secret) {
        http_response_code(403);
        exit('Forbidden');
    }
}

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

// The user blocked the bot ('kicked') or came back ('member'). Not an activity: no scenario, state or last visit.
// The same update comes when the bot is added to a group or removed from it; that is not about a subscriber
if (isset($update['my_chat_member'])) {
    $member_update = $update['my_chat_member'];
    if (($member_update['chat']['type'] ?? '') === 'private') {
        $member_chat_id = $member_update['chat']['id'];
        $has_left = ($member_update['new_chat_member']['status'] ?? '') === 'kicked';
        $changed = $objSubscribers->setBotBlocked(
            $id_bot_from_webhook, $member_chat_id, $has_left, date('Y-m-d H:i:s', $member_update['date'])
        );

        // {subscribed_seconds}, {subscribed_days}: only here the moment of leaving is known (tmp/mark_bot_blocked.php stores the day of
        // its check). Kept when the user comes back, replaced when they leave again
        $member_scenario = $objScenarios->getIdScenarioByIdBot($id_bot_from_webhook);
        if ($has_left && $changed && !empty($member_scenario)) {
            $member_row = $objSubscribers->getSubscriberByChatAndBotId($member_chat_id, $id_bot_from_webhook)[0];
            $subscribed_seconds = max(0, $member_update['date'] - strtotime($member_row['date_time_created']));
            $objVariableManager->set($member_chat_id, $member_scenario, [
                'subscribed_seconds' => $subscribed_seconds,
                'subscribed_days' => round($subscribed_seconds / 86400, 2)
            ]);
        }
    }
    exit('OK');
}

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
$start_param = null; // deep link payload: t.me/bot?start=ref_42 arrives as "/start ref_42"
$message_id = null;
$is_callback = isset($update['callback_query']);
$callback_on_live_message = false; // set for a callback: the pressed message is the tracked live one
$callback_data = null;
$context = ['id_bot' => $id_bot_from_webhook, 'id_scenario' => $id_scenario]; // Prepare context for variable manager

if (isset($update['message'])) {
    $chat_id = $update['message']['from']['id'];
    $user_input_text = isset($update['message']['text']) ? $update['message']['text'] : null;
    $normalized_user_input_text = trim((string)($user_input_text ?? ''));
    // Telegram allows only these characters in the payload, up to 64. From here on it is a plain /start
    if (preg_match('/^\/start\s+([A-Za-z0-9_-]{1,64})$/', $normalized_user_input_text, $start_match)) {
        $start_param = $start_match[1];
        $normalized_user_input_text = '/start';
    }
    $message_id = $update['message']['message_id'];
} elseif ($is_callback) {
    $chat_id = $update['callback_query']['from']['id'];
    $callback_data = $update['callback_query']['data'];
    $message_id = isset($update['callback_query']['message']['message_id']) ? $update['callback_query']['message']['message_id'] : null;

    $objTGbot->removeKeyboard($token, $chat_id, $message_id);

    // Only the tracked live message is edited on a press. A press on any other message (one kept by
    // keepMessage) is answered with a new message; its keyboard is stripped just above
    $tracked = $objSubscribers->getSubscriberByChatAndBotId($chat_id, $id_bot_from_webhook);
    $callback_on_live_message = $message_id && !empty($tracked[0]['last_bot_message_id'])
        && (int)$tracked[0]['last_bot_message_id'] === (int)$message_id;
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
// Stored in UTC; scenarios see it in the bot's timezone (VariableManager::replaceVarsInText).
// The processing below sees the activity BEFORE this update; this update is stamped now.
$activity_vars = ['group_id' => $group_id, 'last_visit' => gmdate('Y-m-d H:i:s')];
// {start_param}: payload of the last deep link the user came by; a plain /start keeps the stored one
if ($start_param !== null) {
    $activity_vars['start_param'] = $start_param;
}
$objVariableManager->set($chat_id, $id_scenario, $activity_vars, 'default', $overwritten);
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
            $reserved_setting_keys = ['administrators', 'destinations', 'google_credentials', 'google_location', 'save_all_steps_to_history', 'forward_user_messages', 'forward_user_messages_destinations', '_var_meta'];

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

            $reserved_setting_keys = ['administrators', 'destinations', 'google_credentials', 'google_location', 'save_all_steps_to_history', 'forward_user_messages', 'forward_user_messages_destinations', '_var_meta'];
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
        $response .= 'Имя: ' . htmlspecialchars($full_name) . "\n";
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
    list($prefix, $block_ref, $action_or_slot_id) = explode(':', $event_str . '::');

    if ($prefix === 'Sch') {
        // >>>>> ОБРАБОТКА КОЛБЭКОВ МОДУЛЯ РАСПИСАНИЯ <<<<<
        $fsmSubscriber = $objFSM->getFsmSubscriber($chat_id, $id_scenario);
        $parentStepData = $objFSMstates->getScheduleBlock($id_scenario, $block_ref, $fsmSubscriber['current_state'] ?? null);
        if ($parentStepData === null) {
            // Without the block there is no schedule and no tag: booking here would only take up a seat
            logEvent("Блок расписания для кнопки календаря не найден", ['callback' => $callback_data], 'WARNING');
            exit;
        }
        $tag = $objHistory->resolveTag($parentStepData);

        // Set bot timezone for proper time display
        $bot_timezone = TimezoneHelper::getBotTimezoneFromBotId($id_bot_from_webhook, $objBots);

        // Определение расписания
        $objScheduleModule->setBotTimezone($bot_timezone);
        $schedule_id = $parentStepData['next_module_id'] ?? null;

        parse_str($params_str, $params);

        switch ($action_or_slot_id) {
            // ==========================================================
            // КЕЙС 0: «Назад» - выход из модуля по пину, запись не меняется
            // ==========================================================
            case 'back':
                $pinTargets = getSchedulePinTargets($parentStepData);
                if (!empty($pinTargets['back_target'])) {
                    processStep($pinTargets['back_target'], 'scenario', null, $context);
                    exit;
                }
                // The pin was disconnected after this message was sent: show the first day again, without the button
                $response = $objBlockExecutor->getScheduleInterface($parentStepData ?? [], buildWebhookContext($context), $nav_str, null, false);
                $objTelegramDispatcher->editText($id_bot_from_webhook, $token, $chat_id, $message_id, $response['text'], $response['keyboard_json'], ['parse_mode' => 'HTML'], 1);
                break;

            // ==========================================================
            // КЕЙС 1: Пользователь листает дни в календаре
            // ==========================================================
            case 'show_day':
                $show_back = $objBookingService->backButtonVisible($parentStepData, $chat_id, $id_scenario);
                $response = $objBlockExecutor->getScheduleInterface($parentStepData, buildWebhookContext($context), $nav_str, $params['date'], $show_back);
                if (!empty($response['no_slots'])) {
                    $pinTargets = getSchedulePinTargets($parentStepData);
                    if (!empty($pinTargets['no_slots_target'])) {
                        processStep($pinTargets['no_slots_target'], 'scenario', null, $context);
                        exit;
                    }
                }
                $objTelegramDispatcher->editText($id_bot_from_webhook, $token, $chat_id, $message_id, $response['text'], $response['keyboard_json'], ['parse_mode' => 'HTML'], 1);
                break;

            // ==========================================================
            // КЕЙС 4 (DEFAULT): Пользователь выбирает слот для бронирования
            // ==========================================================
            default:
                // A user who already holds a booking in this schedule/tag is moved to the new slot (the scenario
                // confirmed the intent through the router + message before re-entering the module): the service
                // creates the new booking first, then cancels the old one.
                $slot_id = (int)$action_or_slot_id;
                $block_tags = isset($parentStepData['block_tags']) ? $parentStepData['block_tags'] : null;

                $booking_outcome = ['result' => 'taken', 'vars' => []];
                try {
                    $booking_outcome = $objBookingService->book($chat_id, $id_scenario, $tag, $schedule_id, $slot_id, $block_tags);
                } catch (Exception $e) {
                    logEvent("[Schedule] createBooking выбросил исключение", ['slot_id' => $slot_id, 'error' => $e->getMessage()], 'ERROR');
                    $pinTargets = getSchedulePinTargets($parentStepData);
                    if (!empty($pinTargets['error_target'])) {
                        $objVariableManager->set($chat_id, $id_scenario, ['booking_error' => 'exception'], $tag);
                        processStep($pinTargets['error_target'], 'scenario', null, $context);
                        exit;
                    }
                }

                if ($booking_outcome['result'] === 'refetch_failed') {
                    $pinTargets = getSchedulePinTargets($parentStepData);
                    if (!empty($pinTargets['error_target'])) {
                        $objVariableManager->set($chat_id, $id_scenario, ['booking_error' => 'refetch_failed'], $tag);
                        processStep($pinTargets['error_target'], 'scenario', null, $context);
                    }
                    exit;
                }

                if ($booking_outcome['result'] === 'ok') {
                    // --- СЦЕНАРИЙ А: Успешное бронирование ---
                    $nav_parts = explode(':', $nav_str);
                    $next_state_key = end($nav_parts);

                    // The booking variables are stored by the service; the next block loads its own tag's variables
                    // from there (BlockExecutor), the same way as for every other entry point

                    if ($next_state_key) {
                        processStep($next_state_key, 'scenario', null, $context);
                    } else {
                        logEvent("Бронь прошла успешно, но не найден следующий шаг для перехода!", ['nav_string' => $nav_str], 'ERROR');
                        $objTelegramDispatcher->editText($id_bot_from_webhook, $token, $chat_id, $message_id, $objBlockExecutor->getBookedText($parentStepData, buildWebhookContext($context)), null, ['parse_mode' => 'HTML'], 1);
                    }
                    exit; // Важно завершить скрипт после вызова processStep

                } else {
                    // --- СЦЕНАРИЙ В: Слот только что заняли (createBooking вернул false) ---
                    logEvent("Слот уже занят, не удалось забронировать", ['slot_id' => $slot_id], 'WARNING');

                    $show_back = $objBookingService->backButtonVisible($parentStepData, $chat_id, $id_scenario);
                    $response = $objBlockExecutor->getScheduleInterface($parentStepData, buildWebhookContext($context), $nav_str, null, $show_back, 'slot_taken_text');
                    if (!empty($response['no_slots'])) {
                        $pinTargets = getSchedulePinTargets($parentStepData);
                        if (!empty($pinTargets['no_slots_target'])) {
                            processStep($pinTargets['no_slots_target'], 'scenario', null, $context);
                            exit;
                        }
                    }
                    //TODO: test the doublebooking
                    $objTelegramDispatcher->editText($id_bot_from_webhook, $token, $chat_id, $message_id, $response['text'], $response['keyboard_json'], ['parse_mode' => 'HTML'], 1);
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

    // A schedule block is answered with its buttons only: its next_state is the after-booking block, so text
    // must never move the user (that would skip the booking). Private chat: the calendar is shown again with a hint.
    if (($currentStepData['module_key'] ?? null) === 'schedule') {
        logEvent("Текст на блоке расписания: переход не выполняется", ['state_key' => $currentStepData['state_key'] ?? null], 'INFO');
        if ($is_private_message) {
            reshowSchedule($currentStepData, $context);
            forwardUserMessage($currentStepData, $scenario_settings, false);
        }
        exit();
    }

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
    // Text no block accepted (a block with buttons, a dead end); failed validation already got its answer
    if (!empty($validation_passed) && $is_private_message) {
        forwardUserMessage($currentStepData, $scenario_settings, false);
    }
    exit('No target state found.');
}

processStep($target_state_key, $target_module_key, $target_module_id, $context);
// Text the block accepted: forwarded only by the block's own action (after the reply went out)
if (!empty($validation_passed) && $is_private_message) {
    forwardUserMessage($currentStepData, $scenario_settings, true);
}
logEvent("--- [КОНЕЦ] Работа вебхука завершена. ---");

/**
 * Читает пины Schedule-модуля (no_slots_target / error_target), сохранённые
 * в fsm_states.params_json. Безопасна к отсутствию/битому JSON.
 */
function getSchedulePinTargets($stepData)
{
    $targets = ['no_slots_target' => null, 'error_target' => null, 'back_target' => null];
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
    $targets['back_target']     = $objBlockExecutor->resolveTarget($decoded['back_target'] ?? null, $stepData, $ctx);
    return $targets;
}

/**
 * Sends the schedule block's calendar again (first day) with a hint, replacing the previous bot message.
 * Used when the user types text instead of picking a slot.
 */
function reshowSchedule($block, $context)
{
    global $chat_id, $id_scenario, $id_bot_from_webhook, $token,
        $objBots, $objScheduleModule, $objBookingService, $objBlockExecutor, $objTelegramDispatcher;

    $ctx = buildWebhookContext($context);
    $objScheduleModule->setBotTimezone(TimezoneHelper::getBotTimezoneFromBotId($id_bot_from_webhook, $objBots));
    // Same navigation key as BlockExecutor::showSchedule(): the after-booking target
    $nav_key = 'Sc:' . $id_scenario . ':' . ($objBlockExecutor->resolveTarget($block['next_state'] ?? null, $block, $ctx) ?? '');
    $show_back = $objBookingService->backButtonVisible($block, $chat_id, $id_scenario);
    $ui = $objBlockExecutor->getScheduleInterface($block, $ctx, $nav_key, null, $show_back, 'pick_slot_text');
    $objTelegramDispatcher->sendText($id_bot_from_webhook, $token, $chat_id, $ui['text'], $ui['keyboard_json'], ['parse_mode' => 'HTML'], 1, true);
}

/**
 * Copies the user's private message, sent on $block, to the admins. Two independent sources, each with its own
 * destinations; a message goes to all of them (a chat/thread they share gets it once):
 * - forward_user_messages setting: a message no block accepted ($accepted = false);
 *   forward_user_messages_destinations -> "Группы для уведомлений";
 * - the block's forwardUserMessage action: every message on the block, whatever the setting;
 *   the action's field -> forward_user_messages_destinations -> "Группы для уведомлений".
 * Banned users are not forwarded.
 */
function forwardUserMessage($block, $settings, $accepted)
{
    global $update, $chat_id, $id_bot_from_webhook, $token, $objSubscribers, $objTelegramDispatcher;

    $raw_sources = [];
    if (!$accepted && !empty($settings['forward_user_messages'])) {
        $raw_sources[] = [$settings['forward_user_messages_destinations'] ?? '', $settings['destinations'] ?? ''];
    }
    $actions = json_decode((string)($block['actions_json'] ?? ''), true);
    foreach (is_array($actions) ? $actions : [] as $action) {
        if (($action['function'] ?? '') === 'forwardUserMessage') {
            $raw_sources[] = [$action['params']['destinations'] ?? '', $settings['forward_user_messages_destinations'] ?? '', $settings['destinations'] ?? ''];
            break;
        }
    }
    if (empty($raw_sources)) {
        return;
    }

    // Each source: its first non-empty field
    $destinations = [];
    foreach ($raw_sources as $candidates) {
        foreach ($candidates as $candidate) {
            $candidate = trim(is_array($candidate) ? implode(',', $candidate) : (string)$candidate);
            if ($candidate !== '') {
                foreach (ReportingHelper::parseDestinations($candidate, $settings) as $dest) {
                    $destinations[$dest['chat_id'] . ':' . $dest['thread_id']] = $dest;
                }
                break;
            }
        }
    }
    if (empty($destinations)) {
        logEvent('forwardUserMessage: no destinations configured', ['chat_id' => $chat_id], 'WARNING');
        return;
    }

    $subscriber = $objSubscribers->getSubscriberByChatAndBotId($chat_id, $id_bot_from_webhook);
    if (!empty($subscriber[0]['is_banned'])) {
        return;
    }

    $message = $update['message'] ?? [];
    $from = $message['from'] ?? [];
    $name = trim(($from['first_name'] ?? '') . ' ' . ($from['last_name'] ?? ''));
    $username = !empty($from['username']) ? '@' . $from['username'] : 'нет username';

    if (isset($message['text'])) {
        $body = $message['text'];
    } else {
        // animation before document: Telegram sends both for a GIF
        $types = [
            'photo' => 'фото', 'video' => 'видео', 'voice' => 'голосовое', 'video_note' => 'видеосообщение',
            'audio' => 'аудио', 'animation' => 'GIF', 'document' => 'файл', 'sticker' => 'стикер',
            'contact' => 'контакт', 'location' => 'геолокация',
        ];
        $label = 'сообщение';
        foreach ($types as $key => $type_label) {
            if (isset($message[$key])) {
                $label = $type_label;
                break;
            }
        }
        $body = '[' . $label . ']' . (isset($message['caption']) ? ' ' . $message['caption'] : '');
    }
    // Telegram's limit is 4096 characters including the header
    if (mb_strlen($body) > 3500) {
        $body = mb_substr($body, 0, 3500) . '…';
    }

    $text = "💬 Сообщение от пользователя\n\n"
        . ($name !== '' ? 'Имя: ' . htmlspecialchars($name) . "\n" : '')
        . 'Username: ' . htmlspecialchars($username) . "\n"
        . 'Chat ID: <code>' . htmlspecialchars((string)$chat_id) . "</code>\n"
        . 'Блок: <code>' . htmlspecialchars((string)($block['state_key'] ?? '')) . "</code>\n\n"
        . htmlspecialchars($body);

    foreach ($destinations as $dest) {
        $options = ['parse_mode' => 'HTML'];
        if (!empty($dest['thread_id'])) {
            $options['message_thread_id'] = (int)$dest['thread_id'];
        }
        $send = $objTelegramDispatcher->sendText($id_bot_from_webhook, $token, $dest['chat_id'], $text, null, $options, 1);
        if (!$send->ok) {
            logEvent('forwardUserMessage: send failed', ['dest' => $dest, 'description' => $send->description], 'WARNING');
        }
    }
}

/**
 * ExecutionContext for the current webhook update.
 *
 * @param array $context botIndex vars (identity, group_id, scenario settings, booking context ...)
 */
function buildWebhookContext($context = [])
{
    global $chat_id, $id_bot_from_webhook, $id_scenario, $id_user, $token, $scenario_settings,
        $message_id, $is_callback, $callback_on_live_message, $update, $normalized_user_input_text;

    $ctx = new ExecutionContext($chat_id, $id_bot_from_webhook, $id_scenario, $id_user, $token);
    $ctx->scenario_settings = is_array($scenario_settings) ? $scenario_settings : [];
    $ctx->priority = 1;
    $ctx->entry = ($normalized_user_input_text === '/start') ? 'start' : ($is_callback ? 'callback' : 'input');
    // A button click edits the clicked message if it is the tracked live one (not kept by keepMessage);
    // text input, /start and a click on a kept message send a fresh one
    $ctx->edit_message_id = ($is_callback && $callback_on_live_message) ? $message_id : null;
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
    // the value from before this update (the stored one is already this update's)
    $vars['last_visit'] = $previous_last_visit;
    $ctx->vars = $vars;

    return $ctx;
}

/**
 * Moves the user to $state_key through the BlockExecutor.
 * $module_key / $module_id are kept for the call sites; the executor takes them from the block itself.
 */
function processStep($state_key, $module_key, $module_id, $context = [])
{
    global $chat_id, $id_scenario, $id_bot_from_webhook, $token, $is_callback, $callback_on_live_message, $message_id,
        $callback_data, $user_input_text, $normalized_user_input_text,
        $objFSM, $objFSMstates, $objSubscribers, $objHistoryRecorder, $objBlockExecutor, $objTelegramDispatcher;

    logEvent("Переход на шаг сценария", ['state_key' => $state_key]);

    // Banned users get nothing moved, nothing recorded
    $subscriberData = $objSubscribers->getSubscriberByChatAndBotId($chat_id, $id_bot_from_webhook);
    if (!empty($subscriberData) && !empty($subscriberData[0]['is_banned'])) {
        $ban_message = "К сожалению, ваше участие в этом диалоге ограничено.";
        // Same rule as buildWebhookContext(): a kept message is never overwritten
        if ($is_callback && $callback_on_live_message) {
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
    // A button target with variables lives on the button itself, not in callback_data (its third part is empty).
    // The button is found by the first part, "Sc:{id_scenario}:{state_key}:{answer}": the second one holds the
    // block's id_state, which changes on every scenario save, so messages sent before a save would not match
    $data_parts = explode('|', (string)$data);
    if (empty($data_parts[2]) && !empty($parentStepData['keyboard_json'])) {
        $kb = json_decode($parentStepData['keyboard_json'], true);
        foreach ($kb['inline_keyboard'] ?? [] as $row) {
            foreach ($row as $btn) {
                if (isset($btn['target']) && explode('|', $btn['callback_data'] ?? '')[0] === $data_parts[0]) {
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