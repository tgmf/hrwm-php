<?php
require_once __DIR__ . '/logger.php'; // Подключаем наш универсальный логгер

// =========================================================
// НАСТРОЙКИ
// =========================================================
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/php_error.log');
error_reporting(E_ALL);

header('Content-Type: text/html; charset=utf-8');

// =========================================================
// ИНИЦИАЛИЗАЦИЯ
// =========================================================
$config = require(__DIR__ . '/config.php');
require_once 'classes/requireClasses.php';

$id_bot_from_webhook = isset($_GET['id']) ? (int)$_GET['id'] : null;

// Самый первый лог - сразу после получения ID бота
logEvent("--- [СТАРТ] Вебхук получил новый запрос ---", ['bot_id' => $id_bot_from_webhook, 'get_params' => $_GET]);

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
$objScheduleModule->getObjDatabase($objData);

$botInfo = $objBots->getAllAboutBot($id_bot_from_webhook);
if (empty($botInfo)) {
    logEvent("Не удалось найти бота в базе данных. Работа остановлена.", ['bot_id' => $id_bot_from_webhook], 'ERROR');
    exit('Error: Bot not found.');
}

$token = $botInfo[0]['token'];
$id_user = $botInfo[0]['id_user']; // Определяем глобальную переменную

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
    'INFO' // Уровень INFO, потому что это не ошибка, а констатация факта.
);

$actionHandler = new ActionHandler($objData->getPDO(), $objHistory, $objTGbot, $token, $objScheduleModule, $objBots);

// =========================================================
// ПАРСИНГ ЗАПРОСА
// =========================================================
$update = json_decode(file_get_contents("php://input"), true);
if (empty($update)) {
    $raw_input = file_get_contents("php://input");
    logEvent("Получен пустой или некорректный JSON от Telegram.", ['raw_input' => $raw_input], 'WARNING');
    exit();
}

$chat_id = null; // Определяем глобальную переменную
$user_input_text = null;
$callback_data = null;
$message_id = null;
$is_callback = false;

if (isset($update['message'])) {
    $chat_id = $update['message']['chat']['id'];
    $user_input_text = $update['message']['text'];
    logEvent("Получено текстовое сообщение", ['text' => $user_input_text]);

    if ($user_input_text === '002') { // Команда для генерации отчета
        logEvent("Получена команда '002' для генерации отчета.");
        try {
            $reporter = new ScheduleReporter($config, $objData, $objHistory, $objTGbot);
            // $reporter->generateAndSendReportForGroup($token, $chat_id);
        } catch (Exception $e) {
            logEvent("Критическая ошибка при генерации отчета", ['error' => $e->getMessage()], 'ERROR');
        }
        exit('Report command processed.');
    }
} elseif (isset($update['callback_query'])) {
    $chat_id = $update['callback_query']['from']['id'];
    $callback_data = $update['callback_query']['data'];
    $message_id = $update['callback_query']['message']['message_id'];
    $is_callback = true;
    logEvent("Нажата inline-кнопка", ['callback' => $callback_data]);

    $objTGbot->answerCallbackQuery($token, $update['callback_query']['id']);

    list($prefix) = explode(':', $callback_data . ':');
    // if ($prefix !== 'Sch') {
    // $sent_notifications_key = "/tmp/sent_notifications_{$chat_id}_{$id_scenario}";
    // if (file_exists($sent_notifications_key)) {
    // unlink($sent_notifications_key);
    // logEvent("Файл отложенных уведомлений удален из-за нажатия на обычную кнопку.");
    // }
    // }
} else {
    logEvent(
        "Получен необрабатываемый тип запроса от Telegram.",
        ['full_update' => $update],
        'WARNING'
    );
    exit('Unhandled update type.');
}

if (!$chat_id) {
    logEvent("Не удалось извлечь chat_id из запроса. Работа остановлена.", ['full_update' => $update], 'ERROR');
    exit();
}

// =========================================================
// СБРОС ИММУНИТЕТА
// =========================================================

// Сброс иммунитета и stuck_on_step при любой активности
// Это позволит ему снова получать "дожимы", если он опять "залипнет".
$sql_reset_immunity = "UPDATE fsm_subscribers\
                        SET trigger_immunity_until = NULL,
                            stuck_on_step = NULL
                        WHERE chat_id = :chat_id AND id_bot = :id_bot";
$objData->Query($sql_reset_immunity, [
    'chat_id' => $chat_id,
    'id_bot' => $id_bot_from_webhook
]);
logEvent("Активность пользователя: иммунитет к триггерам сброшен.", [], 'DEBUG');

// =========================================================




// =========================================================
// ГЛАВНЫЙ РОУТЕР (без изменений)
// =========================================================
// $target_state_key = null;
$target_module_key = 'scenario';
$target_module_id = null;

if ($user_input_text === '/start') {

    logEvent("Команда /start: Запускаем создание/обновление подписчика. id_scenario = '{$id_scenario}'");

    $objSubscribers->createSubscriber(
        $id_user,
        $id_bot_from_webhook,
        $id_scenario, // Передаем актуальный ID сценария
        $chat_id,
        isset($update['message']['from']['first_name']) ? $update['message']['from']['first_name'] : '',
        isset($update['message']['from']['last_name']) ? $update['message']['from']['last_name'] : '',
        isset($update['message']['from']['username']) ? $update['message']['from']['username'] : ''
    );

    $target_state_key = 'start';
} elseif ($is_callback) {


    // >>>>> ОБРАБОТКА КОЛБЭКОВ МОДУЛЯ РАСПИСАНИЯ <<<<<
    list($event_str, $params_str, $nav_str) = explode('|', $callback_data . '||');
    list($prefix, $state_id_from_cb, $action_or_slot_id) = explode(':', $event_str . '::');

    if ($prefix === 'Sch') {

        logEvent("Вход в обработчик модуля Расписания.", ['callback' => $callback_data]);

        // Set bot timezone for proper time display
        $bot_timezone = TimezoneHelper::getBotTimezoneFromBotId($id_bot_from_webhook, $objBots);
        $objScheduleModule->setBotTimezone($bot_timezone);

        parse_str($params_str, $params);

        switch ($action_or_slot_id) {

            // ==========================================================
            // КЕЙС 1: Пользователь листает дни в календаре
            // ==========================================================
            case 'show_day':
                $parentStepData = $objFSMstates->getStepInfoById($state_id_from_cb);
                $schedule_id = $parentStepData['next_module_id'];
                $response = $objScheduleModule->getScheduleInterface($schedule_id, $state_id_from_cb, $nav_str, $params['date']);
                $objTGbot->editMessageText($token, $chat_id, $message_id, $response['text'], $response['keyboard_json']);
                break;

            // ==========================================================
            // КЕЙС 2: Пользователь нажал "Перенести"
            // Логика: отменить старую бронь -> показать календарь заново
            // ==========================================================
            case 'reschedule':

                $schedule_id = $parentStepData['next_module_id'];
                // 1. Находим текущую активную бронь пользователя
                $current_booking = $objScheduleModule->getUserBooking($chat_id, $schedule_id);

                if (empty($current_booking)) {
                    // На случай, если пользователь нажал кнопку, а брони уже нет
                    $objTGbot->editMessageText($token, $chat_id, $message_id, "У вас нет активных записей для переноса. Пожалуйста, выберите новый слот.", null);
                    // И сразу показываем календарь для новой записи
                    $parentStepData = $objFSMstates->getStepInfoById($state_id_from_cb);
                    $response = $objScheduleModule->getScheduleInterface($schedule_id, $state_id_from_cb, $nav_str, null);
                    $objTGbot->sendMessage($token, $chat_id, $response['text'], $response['keyboard_json']);
                    break;
                }

                // 2. Отменяем найденную бронь. Метод cancelBooking освободит слот.
                if ($objScheduleModule->cancelBooking($current_booking['booking_id'])) {
                    // 3. Если отмена прошла успешно, показываем календарь заново
                    $parentStepData = $objFSMstates->getStepInfoById($state_id_from_cb);
                    $schedule_id = $parentStepData['next_module_id'];
                    $response = $objScheduleModule->getScheduleInterface($schedule_id, $state_id_from_cb, $nav_str, null);

                    // Формируем сообщение, что старая бронь отменена и просим выбрать новую
                    $new_text = "Ваша предыдущая запись отменена. Пожалуйста, выберите новое время.\n\n" . $response['text'];
                    $objTGbot->editMessageText($token, $chat_id, $message_id, $new_text, $response['keyboard_json']);
                } else {
                    // Если по какой-то причине отмена не удалась
                    logEvent("Модуль Расписания: КРИТИЧЕСКАЯ ОШИБКА при отмене брони!", ['booking_id' => $current_booking['booking_id']], 'ERROR');
                    $objTGbot->editMessageText($token, $chat_id, $message_id, "Произошла ошибка при отмене вашей предыдущей записи. Пожалуйста, попробуйте позже или свяжитесь с поддержкой.", null);
                }
                break;

            // ==========================================================
            // КЕЙС 3: Пользователь нажал "Отменить"
            // Логика: отменить бронь -> показать сообщение об успехе
            // ==========================================================
            case 'cancel':

                $schedule_id = $parentStepData['next_module_id'];
                $current_booking = $objScheduleModule->getUserBooking($chat_id, $schedule_id);

                if (empty($current_booking)) {
                    $objTGbot->editMessageText($token, $chat_id, $message_id, "У вас нет активных записей для отмены.", null);
                    break;
                }

                if ($objScheduleModule->cancelBooking($current_booking['booking_id'])) {

                    $sql_cancel_tasks = "UPDATE trigger_queue SET status = 'cancelled' WHERE chat_id = :chat_id AND id_bot = :id_bot AND status = 'pending'";
                    $objData->Query($sql_cancel_tasks, ['chat_id' => $chat_id, 'id_bot' => $id_bot_from_webhook]);

                    $objTGbot->editMessageText($token, $chat_id, $message_id, "✅ Ваша запись успешно отменена.", null);
                } else {
                    $objTGbot->editMessageText($token, $chat_id, $message_id, "Произошла ошибка при отмене записи. Пожалуйста, попробуйте позже.", null);
                }
                break;

            // ==========================================================
            // КЕЙС 4 (DEFAULT): Пользователь выбирает слот для бронирования
            // ==========================================================
            default:
                $slot_id = (int)$action_or_slot_id;

                logEvent("Попытка забронировать слот", ['slot_id' => $slot_id]);


                $booking_result = $objScheduleModule->createBooking($slot_id, $chat_id);

                if ($booking_result === true) {
                    // --- СЦЕНАРИЙ А: Успешное бронирование ---

                    logEvent("Слот успешно забронирован", ['slot_id' => $slot_id], 'INFO');

                    $slot_data_query = "SELECT slot_time_start, slot_time_end FROM schedule_slots WHERE id = :slot_id";
                    $slot_info = $objData->Query($slot_data_query, ['slot_id' => $slot_id], false, true);
                    if (empty($slot_info)) {
                        logEvent("КРИТИЧЕСКАЯ ОШИБКА: Не удалось получить данные слота после успешного бронирования.", ['slot_id' => $slot_id], 'ERROR');
                        exit;
                    }

                    // --- УЧЕТ ЧАСОВОЙ ПОЯСЫ БОТА ДЛЯ ТРИГГЕРОВ ---
                    // Get bot timezone with proper fallback
                    $bot_timezone = TimezoneHelper::getBotTimezoneFromBotId($id_bot_from_webhook, $objBots);

                    // Convert using TimezoneHelper
                    $slot_dt = TimezoneHelper::convertToBotTimezone($slot_info['slot_time_start'], $bot_timezone);
                    $booking_datetime_for_trigger = $slot_dt ? $slot_dt->format('Y-m-d H:i:s') : $slot_info['slot_time_start'];

                    $sql_cancel_old = "UPDATE trigger_queue SET status = 'cancelled' WHERE chat_id = :chat_id AND id_bot = :id_bot AND status = 'pending'";
                    $objData->Query($sql_cancel_old, ['chat_id' => $chat_id, 'id_bot' => $id_bot_from_webhook]);

                    // Ищет только те триггеры, у которых в условиях есть строка "rule_type":"absolute"
                    $sql_find_triggers = "SELECT state_key FROM fsm_states 
                                        WHERE id_scenario = :id_scenario 
                                        AND type_text = 'trigger'
                                        AND conditions_json LIKE '%\"rule_type\":\"absolute\"%'";

                    $all_triggers = $objData->Query($sql_find_triggers, ['id_scenario' => $id_scenario], true, true);

                    if (!empty($all_triggers)) {
                        $sql_insert_task = "INSERT INTO trigger_queue (chat_id, id_bot, id_scenario, trigger_block_key, base_datetime) VALUES (:chat_id, :id_bot, :id_scenario, :trigger_block_key, :base_datetime)";

                        foreach ($all_triggers as $trigger) {
                            $params = [
                                'chat_id' => $chat_id,
                                'id_bot' => $id_bot_from_webhook,
                                'id_scenario' => $id_scenario,
                                'trigger_block_key' => $trigger['state_key'],
                                'base_datetime' => $booking_datetime_for_trigger
                            ];
                            $objData->Query($sql_insert_task, $params);
                        }
                    } else {
                    }

                    $nav_parts = explode(':', $nav_str);
                    $next_state_key = end($nav_parts);

                    // Prepare context data for the next step
                    $context_for_next_step = [
                        'booking_slot_id' => $slot_id,
                        'booking_datetime' => $booking_datetime_for_trigger,
                        'booking_start_time' => $slot_info['slot_time_start'],
                        'booking_end_time' => $slot_info['slot_time_end']
                    ];

                    if ($next_state_key) {
                        processStep($next_state_key, 'scenario', null, $context_for_next_step);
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

                    $error_text = "⚠️ Увы, этот слот только что заняли. Пожалуйста, выберите другой.\n\n";
                    $final_text = $response['text'] ? $error_text . $response['text'] : "К сожалению, свободных слотов больше нет.";
                    $objTGbot->editMessageText($token, $chat_id, $message_id, $final_text, $response['keyboard_json']);
                }
                break;
        }

        exit; // Важно завершить выполнение скрипта после обработки колбэка модуля
    }

    $target_info = getTargetFromCallback($callback_data);
    $target_state_key = $target_info[0];

    if ($target_state_key) {
        // Улика: "Маршрут построен"
        // Что логируем: Успешно определили, на какой шаг вести пользователя после нажатия кнопки.
        logEvent("Обычная кнопка: маршрут определен.", ['target_step' => $target_state_key]);

        $target_module_key = $target_info[1];
        $target_module_id = $target_info[2];
        processStep($target_state_key, $target_module_key, $target_module_id);
        exit();
    } else {
        // Улика: "Сломанный указатель" (Очень важная ошибка!)
        // Что логируем: Нажата кнопка, но мы не смогли понять, куда она должна вести.
        logEvent(
            "Не удалось определить целевой шаг из callback-данных обычной кнопки!",
            ['callback' => $callback_data],
            'ERROR'
        );
        // Здесь можно даже отправить пользователю сообщение "Извините, эта кнопка временно не работает"
        exit('Извините, эта кнопка временно не работает.');
    }
} else {
    // --- БЛОК ОБРАБОТКА ТЕКСТОВОГО ВВОДА ПОЛЬЗОВАТЕЛЯ ---

    $userStateData = $objFSM->getCurrentState($chat_id, $id_bot_from_webhook);
    if (empty($userStateData)) {
        // Улика: "Пользователь-призрак"
        logEvent("Попытка обработать текст от пользователя без сохраненного состояния (FSM).", [], 'WARNING');
        exit();
    }

    $userState = $userStateData[0];
    logEvent("Текущее состояние пользователя: '{$userState['current_state']}'. Обрабатываем текстовый ввод.");

    $currentStepDataArray = $objFSMstates->getCurrentStep($id_scenario, $userState['current_state'], 'scenario', null);
    if (empty($currentStepDataArray)) {
        // Улика: "Состояние есть, а шага нет" (ошибка в логике сценария)
        logEvent("Критическая ошибка: Не найден шаг в базе для существующего состояния '{$userState['current_state']}'!", [], 'ERROR');
        exit('Error: Step not found for state ' . $userState['current_state']);
    }
    $currentStepData = $currentStepDataArray[0];

    $actions = !empty($currentStepData['actions_json']) ? json_decode($currentStepData['actions_json'], true) : array();
    $validation_passed = true;
    foreach ($actions as $action) {
        if (isset($action['hook']) && $action['hook'] === 'validate') {
            if (!$actionHandler->{$action['function']}(array('user_text' => $user_input_text, 'chat_id' => $chat_id))) { // Улика: "Неправильный ввод"
                logEvent("Валидация текста не пройдена.", ['validator' => $action['function'], 'text' => $user_input_text], 'WARNING');
                $validation_passed = false;
                break;
            }
        }
    }
    if ($validation_passed) {
        logEvent("Валидация текста прошла успешно. Определяем следующий шаг.");
        $target_state_key = isset($currentStepData['next_state']) ? $currentStepData['next_state'] : null;
    }
}

// ЭТОТ БЛОК ТЕПЕРЬ ПОКРЫВАЕТ ВСЕ СЛУЧАИ
if (!$target_state_key) {
    logEvent("Не удалось определить следующий шаг после обработки. Работа остановлена.", ['last_known_state' => isset($userState) ? $userState['current_state'] : null], 'WARNING');
    exit('No target state found.');
}

processStep($target_state_key, $target_module_key, $target_module_id);

logEvent("--- [КОНЕЦ] Работа вебхука завершена. ---");


/**
 * Обрабатывает логику перехода по шагам.
 * - Исправлена логика мгновенного прохода через Триггер.
 * - Вся остальная ваша логика сохранена.
 */
function processStep($state_key, $module_key, $module_id, $initial_context = [])
{

    global $chat_id, $message_id, $is_callback, $user_input_text, $id_scenario,
        $objFSM, $objFSMstates, $objTGbot, $token, $id_bot_from_webhook, $actionHandler, $id_user, $update, $callback_data,
        $objScheduleModule, $objSubscribers, $objHistory, $objData, $objBots;

    logEvent("Переход на шаг сценария", ['state_key' => $state_key]);
    // =========================================================================
    // >>>>> НОВЫЙ СОВМЕСТИМЫЙ БЛОК ОЧИСТКИ ТРИГГЕРОВ <<<<<
    // =========================================================================
    // При любом действии пользователя очищаем поле с отправленными "дожимами"
    $sql_reset_triggers = "UPDATE fsm_subscribers SET sent_relative_triggers = NULL WHERE chat_id = :chat_id AND id_bot = :id_bot";
    $objData->Query($sql_reset_triggers, [
        'chat_id' => $chat_id,
        'id_bot'  => $id_bot_from_webhook
    ]);
    logEvent("Активность пользователя: очередь относительных триггеров сброшена.", [], 'DEBUG');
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


    // --- Блок "При уходе" ---
    if ($user_input_text !== '/start') {
        $userStateBeforeResult = $objFSM->getCurrentState($chat_id, $id_bot_from_webhook);
        $userStateBefore = isset($userStateBeforeResult[0]) ? $userStateBeforeResult[0] : null;
        if ($userStateBefore) {
            $prevStepResult = $objFSMstates->getCurrentStep($id_scenario, $userStateBefore['current_state'], 'scenario', null);
            if (isset($prevStepResult[0])) {
                $prevStepData = $prevStepResult[0];
                $prevStepType = isset($prevStepData['type_text']) ? $prevStepData['type_text'] : null;
                logEvent("Обрабатываем действия 'При уходе' с предыдущего шага.", ['previous_step' => $userStateBefore['current_state'], 'type' => $prevStepType, 'prevStepResult' => $prevStepResult], 'DEBUG');
                if ($prevStepType === 'trigger') {
                    logEvent(
                        "Пропускаем сохранение ответа: предыдущий шаг был триггером (уведомлением)",
                        ['previous_step' => $userStateBefore['current_state'], 'type' => $prevStepType]
                    );
                } else {
                    $actionsOnExit = !empty($prevStepData['actions_json']) ? json_decode($prevStepData['actions_json'], true) : array();
                    foreach ($actionsOnExit as $action) {
                        $hook = isset($action['hook']) ? $action['hook'] : 'process';
                        if ($hook === 'process' || $hook === 'validate') {
                            if ($action['function'] === 'saveUserAnswer') {
                                logEvent("Действие 'При уходе': Сохраняем ответ с предыдущего шага.");
                                $historyData = buildHistoryData($callback_data, $user_input_text, $prevStepData, $userStateBefore, $id_user, $id_bot_from_webhook, $id_scenario);
                                $actionHandler->saveUserAnswer(['historyData' => $historyData]);
                            }
                        }
                    }
                }
            }
        }
    }

    // --- Получение данных нового шага ---
    $nextStepResult = $objFSMstates->getCurrentStep($id_scenario, $state_key, $module_key, $module_id);
    if (!isset($nextStepResult[0])) {
        logEvent(
            "КРИТИЧЕСКАЯ ОШИБКА: Не удалось получить данные для шага из базы данных!",
            ['scenario_id' => $id_scenario, 'state_key' => $state_key],
            'ERROR'
        );
        return;
    }
    $nextStepData = $nextStepResult[0];

    // --- Обновляем состояние пользователя ДО обработки ---
    $objFSM->setCurrentState($chat_id, $id_bot_from_webhook, $state_key, $module_key, $module_id, null, $id_scenario);

    // --- ГОТОВИМ УНИВЕРСАЛЬНЫЙ "РЮКЗАК" (КОНТЕКСТ) ---
    $runtime_context = $initial_context;

    $subscriberResult = $objSubscribers->getSubscriberByChatAndBotId($chat_id, $id_bot_from_webhook);
    if (!empty($subscriberResult)) {
        $d = $subscriberResult[0];
        if (!isset($runtime_context['first_name'])) $runtime_context['first_name'] = $d['first_name'];
    }

    $fsmStateResult = $objFSM->getCurrentState($chat_id, $id_bot_from_webhook);
    $attempt_count = isset($fsmStateResult[0]['current_try']) ? (int)$fsmStateResult[0]['current_try'] : 1;
    if (!isset($runtime_context['attempt_count'])) $runtime_context['attempt_count'] = $attempt_count;

    // Get AI assessment data if not already in context
    if (!isset($runtime_context['ai_overall_score'])) {
        $ai_assessment = $objHistory->getAIAssessmentForTry($chat_id, $id_bot_from_webhook, $id_scenario, $attempt_count);
        $runtime_context = array_merge($runtime_context, $ai_assessment);
    }

    if (!isset($runtime_context['total_score'])) $runtime_context['total_score'] = $objHistory->getTotalScoreForTry($chat_id, $id_scenario, $attempt_count);

    $runtime_context['chat_id'] = $chat_id;

    // Добавляем переменные из самого сценария ({group_chat_id}, {chat_ids}, Google credentials)
    $sql_scenario_vars = "
        SELECT 
            group_chat_id, 
            chat_ids, 
            google_credentials, 
            google_project_id, 
            google_location 
        FROM scenarios 
        WHERE id_scenario = :id_scenario 
        LIMIT 1
    ";
    $scenario_data = $objData->Query($sql_scenario_vars, ['id_scenario' => $id_scenario], false, true);

    if ($scenario_data) {
        // Сливаем основные данные с контекстом (без Google credentials, чтобы не светить в логах)
        $basic_scenario_data = array_filter([
            'group_chat_id' => $scenario_data['group_chat_id'] ?? null,
            'chat_ids' => $scenario_data['chat_ids'] ?? null,
            'google_project_id' => $scenario_data['google_project_id'] ?? null,
            'google_location' => $scenario_data['google_location'] ?? null
        ]);
        $runtime_context = array_merge($runtime_context, $basic_scenario_data);
        $runtime_context['google_credentials'] = $scenario_data['google_credentials'] ?? null;
    }

    // --- ВЫПОЛНЯЕМ ДЕЙСТВИЯ, ПРИВЯЗАННЫЕ К ШАГУ ---
    $actionsOnEnter = !empty($nextStepData['actions_json']) ? json_decode($nextStepData['actions_json'], true) : [];
    if (!empty($actionsOnEnter)) {
        logEvent("Начинаем выполнение действий шага", ['actions_count' => count($actionsOnEnter)]);
    }

    $longestActionDuration = 0; // NEW: Track longest action execution time

    foreach ($actionsOnEnter as $action) {
        $hook = isset($action['hook']) ? $action['hook'] : 'process'; // По умолчанию считаем 'process'

        // >>>>> ГЛАВНОЕ И ЕДИНСТВЕННОЕ ПРАВИЛО <<<<<
        // Выполняем любое действие, КРОМЕ валидации.
        // Валидация — это единственное, что ждет реального ввода текста в webhook.php.
        // TODO: universal switcher
        if ($hook !== 'validate' && $hook !== 'after_send') {

            $functionName = isset($action['function']) ? $action['function'] : null;
            if ($functionName && method_exists($actionHandler, $functionName)) {
                $startTime = microtime(true); 
                logEvent(
                    "Выполняем немедленное действие '{$functionName}' с хуком '{$hook}'",
                    ['params' => isset($action['params']) ? $action['params'] : []]
                );

                $params_for_action = [
                    'chat_id' => $chat_id,
                    'id_bot' => $id_bot_from_webhook,
                    'id_scenario' => $id_scenario,
                    'stepData' => $nextStepData,
                    'params' => isset($action['params']) ? $action['params'] : [],
                    'user_info' => isset($update['callback_query']['from']) ? $update['callback_query']['from'] : (isset($update['message']['from']) ? $update['message']['from'] : []),
                    'context' => $runtime_context
                ];
                $resultFromAction = $actionHandler->{$functionName}($params_for_action);
                            
                $duration = microtime(true) - $startTime; // Calculate duration
                $longestActionDuration = max($longestActionDuration, $duration); // Track longest
                
                if ($duration > 5) { // Log slow actions
                    logEvent(
                        "Действие '{$functionName}' выполнялось долго: {$duration} секунд",
                        ['hook' => $hook, 'duration' => $duration],
                        'WARNING'
                    );
                }
                if (is_array($resultFromAction)) {
                    logEvent(
                        "Действие '{$functionName}' вернуло результат. Обновляем контекст.",
                        ['returned_data' => $resultFromAction]
                    );
                    $runtime_context = array_merge($runtime_context, $resultFromAction);
                }
            }
        } else {
            // Log that we're skipping validate and after_send
            if ($hook === 'validate') {
                logEvent("Пропускаем действие с хуком 'validate' внутри processStep. Оно будет выполнено в главном роутере.", [], 'DEBUG');
            } elseif ($hook === 'after_send') {
                logEvent("Пропускаем действие с хуком 'after_send'. Оно будет выполнено после отправки сообщения.", [], 'DEBUG');
            }
        }
        
        // NEW: Refresh connection if any action took more than 10 seconds
        if ($longestActionDuration > 10) {
            logEvent(
                "Обновляем соединение с БД после длительных операций",
                ['longest_action_duration' => $longestActionDuration],
                'DEBUG'
            );
            try {
                $objData->pdo = $objData->getFreshConnection();
                logEvent("Соединение с БД успешно обновлено", [], 'DEBUG');
            } catch (Exception $e) {
                logEvent("Ошибка обновления соединения: " . $e->getMessage(), [], 'ERROR');
            }
        }
    }

    // --- МАРШРУТИЗАЦИЯ И ОТПРАВКА ОТВЕТА ---

    $step_type = isset($nextStepData['type_text']) ? $nextStepData['type_text'] : null;

    if ($step_type === 'router') {
        $real_next_state = handleRouterLogic($nextStepData, $runtime_context);
        if ($real_next_state) {
            logEvent("Роутер определил следующий шаг: '{$real_next_state}'", ['router_step_key' => $state_key]);
            processStep($real_next_state, 'scenario', null, $runtime_context);
        } else {
            logEvent("Роутер не определил следующий шаг. Выполнение остановлено.", ['router_step_key' => $state_key], 'WARNING');
        }
        return;
    } elseif ($step_type === 'trigger') {

        // Триггер в рамках вебхука - это всегда "проходной двор".
        // Логика "залипания" и "напоминаний" полностью лежит на крон-скрипте.
        $default_target = isset($nextStepData['next_state']) ? $nextStepData['next_state'] : null;

        if ($default_target) {
            logEvent("Триггер пройден мгновенно. Переходим к следующему шагу: '{$default_target}'", ['trigger_step_key' => $state_key]);
            processStep($default_target, 'scenario', null, $runtime_context);
        } else {
            logEvent("Триггер является 'тупиковым' (нет пути по умолчанию). Выполнение остановлено.", ['trigger_step_key' => $state_key], 'WARNING');
        }
        return;
    }

    // Если это МОДУЛЬ
    if (isset($nextStepData['module_key']) && $nextStepData['module_key'] === 'schedule') {
        $schedule_id = $nextStepData['next_module_id'];
        $parent_state_id = $nextStepData['id_state'];
        $nav_key = "Sc:{$id_scenario}:{$nextStepData['next_state']}";

        if (empty($schedule_id)) {
            return;
        }

        // Set bot timezone for proper time display
        $bot_timezone = TimezoneHelper::getBotTimezoneFromBotId($id_bot_from_webhook, $objBots);
        $objScheduleModule->setBotTimezone($bot_timezone);

        $response = $objScheduleModule->getScheduleInterface($schedule_id, $parent_state_id, $nav_key, null);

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
            $new_message_id = $sent_message['result']['message_id'];
            $sql = "UPDATE fsm_subscribers SET last_bot_message_id = :msg_id WHERE chat_id = :chat_id AND id_bot = :id_bot";
            $objData->Query($sql, ['msg_id' => $new_message_id, 'chat_id' => $chat_id, 'id_bot' => $id_bot_from_webhook]);
        }

        return;
    }

    // Если это ОБЫЧНЫЙ ШАГ
    $message_text = replaceVariables($nextStepData['message_text'], $chat_id, $runtime_context);
    $keyboard = !empty($nextStepData['keyboard_json']) ? json_decode($nextStepData['keyboard_json'], true) : null;

    $sent_message = null;
    if (!empty($nextStepData['photo'])) {
        if ($is_callback && $message_id) {
            $objTGbot->deleteMessage($token, $chat_id, $message_id);
        }
        $sent_message = $objTGbot->sendPhoto($token, $chat_id, $nextStepData['photo'], $message_text, $keyboard, ['parse_mode' => 'HTML']);
        // Улика: Удалось ли достучаться до Telegram?
        if (!$sent_message || (isset($sent_message['ok']) && !$sent_message['ok'])) {
            // Мы логируем только неудачу, т.к. удачных отправок будет слишком много.
            logEvent(
                "Не удалось отправить сообщение в Telegram!",
                ['reason' => isset($sent_message['description']) ? $sent_message['description'] : 'Unknown error', 'request_data' => ['text' => $message_text]],
                'ERROR'
            );
        }
    } else {
        if ($is_callback && $message_id) {
            $sent_message = $objTGbot->editMessageText($token, $chat_id, $message_id, $message_text, $keyboard, ['parse_mode' => 'HTML']);
        } else {
            $sent_message = $objTGbot->sendMessage($token, $chat_id, $message_text, $keyboard, ['parse_mode' => 'HTML']);        // Улика: Удалось ли достучаться до Telegram?
            if (!$sent_message || (isset($sent_message['ok']) && !$sent_message['ok'])) {
                // Мы логируем только неудачу, т.к. удачных отправок будет слишком много.
                logEvent(
                    "Не удалось отправить сообщение в Telegram!",
                    ['reason' => isset($sent_message['description']) ? $sent_message['description'] : 'Unknown error', 'request_data' => ['text' => $message_text]],
                    'ERROR'
                );
            }
        }
    }

    if ($sent_message && isset($sent_message['result']['message_id'])) {
        $new_message_id = $sent_message['result']['message_id'];

        // ПРАВИЛЬНЫЙ UPDATE:
        // 1. Записываем ID нового сообщения в last_bot_message_id.
        // 2. ОБЯЗАТЕЛЬНО обнуляем last_notification_message_id, чтобы крон не путался.
        $sql = "UPDATE fsm_subscribers 
                SET 
                    last_bot_message_id = :msg_id,
                    last_notification_message_id = NULL
                WHERE chat_id = :chat_id AND id_bot = :id_bot";

        $objData->Query($sql, [
            'msg_id' => $new_message_id,
            'chat_id' => $chat_id,
            'id_bot' => $id_bot_from_webhook
        ]);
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

                    logEvent(
                        "Выполняем действие 'after_send': '{$functionName}'",
                        ['params' => isset($action['params']) ? $action['params'] : []]
                    );
                    
                    $params_for_action = [
                        'chat_id' => $chat_id, 
                        'id_bot' => $id_bot_from_webhook, 
                        'id_scenario' => $id_scenario,
                        'stepData' => $nextStepData, 
                        'params' => isset($action['params']) ? $action['params'] : [],
                        'user_info' => isset($update['callback_query']['from']) ? $update['callback_query']['from'] : (isset($update['message']['from']) ? $update['message']['from'] : []),
                        'context' => $runtime_context,
                        'sent_message_id' => isset($sent_message['result']['message_id']) ? $sent_message['result']['message_id'] : null
                    ];
                    
                    $resultFromAction = $actionHandler->{$functionName}($params_for_action);
                    
                    $duration = microtime(true) - $startTime; // Calculate duration
                    $longestActionDuration = max($longestActionDuration, $duration); // Update longest
                    
                    if ($duration > 5) { // NEW: Log slow actions
                        logEvent(
                            "Действие 'after_send' '{$functionName}' выполнялось долго: {$duration} секунд",
                            ['duration' => $duration],
                            'WARNING'
                        );
                    }
                    
                    if (is_array($resultFromAction)) {
                        logEvent(
                            "Действие 'after_send' '{$functionName}' вернуло результат. Обновляем контекст.",
                            ['returned_data' => $resultFromAction]
                        );
                        $runtime_context = array_merge($runtime_context, $resultFromAction);
                    }
                }
            }
        }
    }

    // NEW: Refresh connection if any action took more than 10 seconds
    if ($longestActionDuration > 10) {
        logEvent(
            "Обновляем соединение с БД после длительных операций",
            ['longest_action_duration' => $longestActionDuration],
            'DEBUG'
        );
        try {
            $objData->pdo = $objData->getFreshConnection();
            logEvent("Соединение с БД успешно обновлено", [], 'DEBUG');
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
            if ($hook === 'validate' || $action['function'] === 'saveUserAnswer') {
                $isWaitingOnCurrentStep = true;
                break;
            }
        }
    }

    // TODO: DOESNT WORK IF THE NEXT STEP IS ROUTER (check triggers too)!!!
    // 2. Если ждать НЕ нужно (нет кнопок и нет ожидания ввода) и есть куда идти дальше...
    if (!$isWaitingOnCurrentStep && !$hasButtonsOnCurrentStep && !empty($nextStepData['next_state'])) {
        logEvent("Автопереход: Текущий шаг '{$state_key}' является проходным. Переходим дальше.", ['next_step' => $nextStepData['next_state']]);

        // ...то немедленно запускаем обработку следующего шага.
        processStep($nextStepData['next_state'], 'scenario', null, $runtime_context);
    } else {
        // Если есть кнопки или нужно ждать ввода - просто завершаем работу.
        $reason = $hasButtonsOnCurrentStep ? 'has buttons' : 'waits for user input';
    }
}

/**
 * Обрабатывает логику блока-роутера.
 */
function handleRouterLogic($stepData, $userContext)
{

    // TODO: check why assessQuestionnaireWithAi doesn't work here!!! 

    logEvent("Роутер: Начало обработки.");

    // Проверяем, что условия существуют и являются массивом
    $conditions = !empty($stepData['conditions_json']) ? json_decode($stepData['conditions_json'], true) : [];
    if (!is_array($conditions)) {
        $conditions = [];
    }

    foreach ($conditions as $condition) {

        // --- 1. Проверка корректности правила ---
        if (!isset($condition['variable'])) {
            continue;
        }

        // --- 2. Получение данных для сравнения ---
        $variableName   = $condition['variable'];
        $variableKey    = trim($variableName, '{}');
        $actualValue    = isset($userContext[$variableKey]) ? $userContext[$variableKey] : null;

        logEvent(
            "Роутер: Проверка правила для переменной '{$condition['variable']}'",
            ['actual_value' => $actualValue, 'rule' => $condition]
        );

        $ruleMatched = false;

        $logMessage = "Router: Checking rule for '{$variableName}'. Actual value: '{$actualValue}'. Rule: " . json_encode($condition);

        // --- 3. Выполнение проверки ---
        if (isset($condition['from']) || isset($condition['to'])) {
            // ЛОГИКА ДЛЯ ДИАПАЗОНОВ
            $valueAsNumber = (float)$actualValue;
            $from = (isset($condition['from']) && $condition['from'] !== '') ? (float)$condition['from'] : -INF;
            $to   = (isset($condition['to']) && $condition['to'] !== '') ? (float)$condition['to'] : INF;
            if ($valueAsNumber >= $from && $valueAsNumber <= $to) {
                $ruleMatched = true;
            }
        } elseif (isset($condition['operator'])) {
            // ЛОГИКА ДЛЯ ОПЕРАТОРОВ
            $operator       = $condition['operator'];
            $valueToCompare = isset($condition['value']) ? $condition['value'] : '';
            $valueAsString  = (string)$actualValue;

            switch ($operator) {
                case '==':
                    if (strcasecmp($valueAsString, $valueToCompare) == 0) $ruleMatched = true;
                    break;
                case '!=':
                    if (strcasecmp($valueAsString, $valueToCompare) != 0) $ruleMatched = true;
                    break;
                case 'contains':
                    if ($valueToCompare !== '' && mb_stripos($valueAsString, $valueToCompare, 0, 'UTF-8') !== false) $ruleMatched = true;
                    break;
                case 'not_contains':
                    if (mb_stripos($valueAsString, $valueToCompare, 0, 'UTF-8') === false) $ruleMatched = true;
                    break;
                case 'is_empty':
                    if ($actualValue === null || $actualValue === '') $ruleMatched = true;
                    break;
                case 'is_not_empty':
                    if ($actualValue !== null && $actualValue !== '') $ruleMatched = true;
                    break;
            }
        }

        // --- 4. Если правило сработало ---
        if ($ruleMatched) {
            logEvent("Роутер: Правило сработало! Переход на '{$condition['target']}'.");

            return $condition['target'];
        } else {
            logEvent(
                "Роутер: Правило НЕ сработало. Переход к следующему.",
                [], // Контекст здесь не нужен, т.к. он уже был в логе проверки
                'DEBUG' // Используем уровень DEBUG, чтобы не засорять основной лог.
            );
        }
    }

    // --- 5. Если ни одно правило не сработало ---
    $defaultTarget = isset($stepData['next_state']) ? $stepData['next_state'] : null;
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
        logEvent("getTargetFromCallback: Получены некорректные данные (пусто или нет '|').", ['raw_data' => $data], 'DEBUG');
        return array(null, null, null);
    }
    $parts = explode('|', $data);
    if (count($parts) < 3 || empty($parts[2])) {
        logEvent("getTargetFromCallback: Неверное количество частей в callback_data.", ['raw_data' => $data], 'DEBUG');
        return array(null, null, null);
    }
    $target_string = $parts[2];
    $target_parts = explode(':', $target_string);
    if (count($target_parts) < 2) {
        logEvent("getTargetFromCallback: Не удалось извлечь ключ шага из третьей части.", ['target_string' => $target_string], 'DEBUG');
        return array(null, null, null);
    }
    $target_state_key = end($target_parts);
    logEvent("getTargetFromCallback: Успешно извлечен ключ шага '{$target_state_key}'.", [], 'DEBUG');
    return array($target_state_key, 'scenario', null);
}

/**
 * Собирает данные для истории
 */
function buildHistoryData($callback_data, $user_input_text, $stepData, $userState, $id_user, $id_bot, $id_scenario)
{
    $history = array(
        'id_user' => $id_user,
        'id_bot' => $id_bot,
        'id_scenario' => $id_scenario,
        'module_key' => $userState['module_key'],
        'module_id' => $userState['module_id'],
        'chat_id' => $userState['chat_id'],
        'state_key' => $userState['current_state'],
        'id_info_block' => $stepData['id_state'],
        'text_info_block' => $stepData['message_text'],
        'date_time_created' => date('Y-m-d H:i:s'),
        'num_try' => $userState['current_try']
    );
    if ($callback_data && strpos($callback_data, '|') !== false) {
        $parts = explode('|', $callback_data);
        $params_str = isset($parts[1]) ? $parts[1] : '';
        parse_str($params_str, $params);
        $text_answer = '';
        $keyboard = json_decode($stepData['keyboard_json'], true);
        if ($keyboard && isset($keyboard['inline_keyboard'])) {
            foreach ($keyboard['inline_keyboard'] as $row) {
                foreach ($row as $button) {
                    if ($button['callback_data'] === $callback_data) {
                        $text_answer = $button['text'];
                        break 2;
                    }
                }
            }
        }
        $history['text_answer'] = $text_answer;
        $answer_parts = explode(':', $parts[0]);
        $history['answer'] = end($answer_parts);
        $history['score'] = isset($params['s']) ? (int)$params['s'] : 0;
    } else {
        $history['text_answer'] = $user_input_text;
        $history['answer'] = $user_input_text;
        $history['score'] = 0;
    }

    // Extract AI assessment params from stepData actions
    $actions = !empty($stepData['actions_json']) ? json_decode($stepData['actions_json'], true) : [];
    foreach ($actions as $action) {
        if (isset($action['function']) && $action['function'] === 'saveUserAnswer') {
            // Make sure params exists and is an array with content
            if (!empty($action['params']) && is_array($action['params'])) {
                if (isset($action['params']['ai_assess_flag'])) {
                    $history['ai_assess_flag'] = (int)$action['params']['ai_assess_flag'];
                }
                if (isset($action['params']['ai_assess_prompt'])) {
                    $history['ai_assess_prompt'] = $action['params']['ai_assess_prompt'];
                }
            }
            break;
        }
    }

    return $history;
}

/**
 * Находит переменные и заменяет их на реальные значения.
 * Теперь умеет работать с любыми переменными, переданными в контексте.
 *
 * @param string $text Текст для обработки.
 * @param int    $chat_id ID пользователя в Telegram.
 * @param array  $context Массив с дополнительными данными ['variable_key' => 'value'].
 * @return string Обработанный текст.
 */
function replaceVariables($text, $chat_id, $context = [])
{
    // Если в тексте нет фигурных скобок, ничего не делаем для экономии ресурсов
    if (strpos($text, '{') === false) {
        return $text;
    }

    global $objSubscribers, $id_bot_from_webhook;

    // 1. Начинаем с пустого массива для всех замен
    $replacements = [];
    // --- Логируем начало процесса ---
    logEvent("replaceVariables: Начинаем замену переменных.", [], 'DEBUG');

    // 2. Загружаем данные подписчика (имя, фамилия и т.д.)
    $subscriber_data = $objSubscribers->getSubscriberByChatAndBotId($chat_id, $id_bot_from_webhook);
    if (!empty($subscriber_data)) {
        $subscriber_data = $subscriber_data[0];
        $replacements['{first_name}'] = isset($subscriber_data['first_name']) ? $subscriber_data['first_name'] : '';
        $replacements['{last_name}']  = isset($subscriber_data['last_name']) ? $subscriber_data['last_name'] : '';
        $replacements['{username}']   = isset($subscriber_data['user_name']) ? $subscriber_data['user_name'] : '';
        $replacements['{chat_id}']    = $chat_id;

        // Добавляем кастомные переменные из JSON, если они есть
        // --- Логируем обработку кастомных переменных ---
        if (!empty($subscriber_data['custom_variables'])) {
            // json_decode возвращает null в случае ошибки
            $custom_vars = json_decode($subscriber_data['custom_variables'], true);
            if (is_array($custom_vars)) {
                logEvent("replaceVariables: Найдены и обработаны кастомные переменные.", ['count' => count($custom_vars)], 'DEBUG');
                foreach ($custom_vars as $key => $value) {
                    $replacements['{' . $key . '}'] = $value;
                }
            } else {
                // Улика: "Битый JSON в базе"
                logEvent(
                    "replaceVariables: Не удалось распарсить JSON кастомных переменных из базы!",
                    ['raw_json' => $subscriber_data['custom_variables']],
                    'WARNING' // WARNING, т.к. это проблема с данными, а не с кодом
                );
            }
        }
    } else {
        // Улика: "Подписчик не найден"
        logEvent("replaceVariables: Не удалось загрузить данные подписчика для замены переменных.", [], 'WARNING');
    }


    // 3. Добавляем переменные из переданного контекста (самый важный шаг!)
    // Это добавит {total_score}, {user_answer} и т.д.
    if (!empty($context)) {
        foreach ($context as $key => $value) {
            // Ключ уже без скобок, добавляем их
            $replacements['{' . $key . '}'] = $value;
        }
    }

    // 4. Выполняем все замены за один раз
    $final_text = str_replace(array_keys($replacements), array_values($replacements), $text);
    logEvent("replaceVariables: Замена переменных завершена.", ['variables_found' => count($replacements)], 'DEBUG');

    return $final_text;
}
