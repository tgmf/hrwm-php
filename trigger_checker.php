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

// One queue row per (subscriber, scenario, trigger block). A row is due when next_fire_at <= now (UTC): either its
// earliest condition is due, or a change marked it dirty (next_fire_at = the moment of the change). The row is
// always re-evaluated before anything is sent (AbsoluteTriggerEvaluator), so a dirty row costs one evaluation.
$chat_id = 'CRON_ABSOLUTE';
$id_user = 'SYSTEM';
$absolute_deadline = time() + 40; // time budget of this block, not a row limit
$scenario_settings_cache = [];

while (time() < $absolute_deadline) {
    $due_rows = $objData->Query(
        "SELECT tq.*, sc.id_bot, b.id_user
        FROM trigger_queue AS tq
        JOIN scenarios AS sc ON sc.id_scenario = tq.id_scenario
        JOIN bots AS b ON b.id_bot = sc.id_bot
        WHERE tq.status = 'pending' AND tq.next_fire_at <= UTC_TIMESTAMP() AND sc.id_bot != 'disconnect'
        ORDER BY tq.next_fire_at ASC LIMIT 50",
        [], true, true
    );
    if (empty($due_rows)) break;

    $claimed_any = false;
    foreach ($due_rows as $task) {
        if (time() >= $absolute_deadline) break 2;

        // Lease: push next_fire_at 5 minutes ahead; 0 affected rows = another run took this row. The lease value is
        // kept: the final write below only goes through while nobody marked the row dirty in the meantime.
        $lease = gmdate('Y-m-d H:i:s', time() + 300);
        $claimed = $objData->Query(
            'UPDATE trigger_queue SET next_fire_at = :lease WHERE id = :id AND next_fire_at = :seen',
            ['lease' => $lease, 'id' => $task['id'], 'seen' => $task['next_fire_at']], 0, 0
        );
        if (empty($claimed)) continue;
        $claimed_any = true;

        $chat_id = $task['chat_id'];
        $id_user = $task['id_user'];

        $trigger_data_array = $objFSMstates->getCurrentStep($task['id_scenario'], $task['trigger_block_key']);
        if (empty($trigger_data_array)) {
            // the trigger block was deleted
            $objData->Query('DELETE FROM trigger_queue WHERE id = :id', ['id' => $task['id']], 0, 0);
            continue;
        }
        $trigger_block = $trigger_data_array[0];
        $conditions = json_decode($trigger_block['conditions_json'] ?? '[]', true);
        $conditions = is_array($conditions) ? $conditions : [];
        $memory = !empty($task['processed_conditions']) ? json_decode($task['processed_conditions'], true) : [];
        $memory = is_array($memory) ? $memory : [];

        if (!isset($scenario_settings_cache[$task['id_scenario']])) {
            $loaded_settings = $objScenarios->getSettings($task['id_scenario']);
            $scenario_settings_cache[$task['id_scenario']] = is_array($loaded_settings) ? $loaded_settings : [];
        }
        $scenario_settings = $scenario_settings_cache[$task['id_scenario']];
        // The zone is cached for one unit of work, here one row: read it fresh, a zone change may have landed during the run
        TimezoneHelper::forgetBotTimezone($task['id_bot']);
        $bot_timezone = TimezoneHelper::getBotTimezoneFromBotId($task['id_bot'], $objBots);

        // The anchor is resolved like everything a scenario reads: the executor's context (tag variables of the
        // trigger block, shown in the bot's timezone by replaceVarsInText, settings as fallbacks)
        $anchor_ctx = new ExecutionContext($task['chat_id'], $task['id_bot'], $task['id_scenario'], $task['id_user'], null);
        $anchor_ctx->scenario_settings = $scenario_settings;
        $resolve_anchor = function ($date_variable) use ($objBlockExecutor, $trigger_block, $anchor_ctx) {
            return $objBlockExecutor->resolveTarget($date_variable, $trigger_block, $anchor_ctx);
        };

        $evaluation = AbsoluteTriggerEvaluator::evaluate($conditions, $memory, $resolve_anchor, $bot_timezone, time());
        $memory = $evaluation['memory'];
        $retry_soon = false;

        foreach ($evaluation['due'] as $due) {
            $condition = $due['condition'];

            $sql_user = 'SELECT fsm.*, s.last_bot_message_id, s.last_message_has_media
                        FROM fsm_subscribers AS fsm
                        LEFT JOIN subscribers AS s ON s.chat_id = fsm.chat_id AND s.id_bot = :id_bot
                        WHERE fsm.chat_id = :chat_id AND fsm.id_scenario = :id_scenario';
            $user_data = $objData->Query($sql_user, [
                'chat_id'     => $task['chat_id'],
                'id_scenario' => $task['id_scenario'],
                'id_bot'      => $task['id_bot']  // from sc.id_bot in the rows query
            ], false, true);
            if (empty($user_data)) { $retry_soon = true; continue; }

            $token = $objBots->getTokenByIdBot($task['id_bot'], 0);

            // Delivery goes through the BlockExecutor (replaces the previous bot message,
            // moves the user, resolves routers, runs actions, sends).
            $exec_ctx = new ExecutionContext($task['chat_id'], $task['id_bot'], $task['id_scenario'], $task['id_user'], $token);
            $exec_ctx->scenario_settings = $scenario_settings;
            $exec_ctx->priority = 3;
            $exec_ctx->entry = 'trigger_absolute';
            $exec_ctx->expected_state = $user_data['current_state'];

            // The condition target may hold variables ({next}, {= step + 1})
            $condition_target = $objBlockExecutor->resolveTarget($condition['target'], $trigger_block, $exec_ctx);
            if (empty($condition_target)) { $retry_soon = true; continue; }
            $notification_step_data_array = $objFSMstates->getCurrentStep($task['id_scenario'], $condition_target);
            if (empty($notification_step_data_array)) { $retry_soon = true; continue; }

            $exec_result = $objBlockExecutor->enter($exec_ctx, $condition_target);
            $last_send = $exec_result->last_send;

            if ($exec_result->status === BlockResult::STOPPED_EXTERNALLY) {
                // the user moved after we looked: leave the condition for the next run
                $retry_soon = true;
            } elseif (($last_send !== null && $last_send->ok) || ($last_send === null && $exec_result->hops > 0 && $exec_result->status !== BlockResult::BANNED)) {
                if ($last_send !== null) {
                    $objHistoryRecorder->recordTriggerFired($trigger_block, $condition, 'absolute', $exec_ctx);
                }
                $memory[] = $due['key'];
            } elseif ($exec_result->status === BlockResult::BANNED || ($last_send !== null && $last_send->isPermanent())) {
                logEvent('Не удалось отправить напоминание!', [
                    'chat_id' => $task['chat_id'], 'task_id' => $task['id'],
                    'error' => $last_send !== null ? $last_send->description : 'banned'
                ], 'WARNING');
                $memory[] = $due['key']; // never retried
            } else {
                logEvent('Не удалось отправить напоминание!', [
                    'chat_id' => $task['chat_id'], 'task_id' => $task['id'],
                    'error' => $last_send !== null ? $last_send->description : $exec_result->status
                ], 'ERROR');
                $retry_soon = true; // transient: tried again until the condition is too old (AbsoluteTriggerEvaluator::TOLERANCE_SECONDS)
            }
        }

        // The actions that just ran may have changed variables: evaluate again for the next fire time
        if (!empty($evaluation['due'])) {
            $evaluation = AbsoluteTriggerEvaluator::evaluate($conditions, $memory, $resolve_anchor, $bot_timezone, time());
            $memory = $evaluation['memory'];
        }
        $next_fire_at = $evaluation['next_fire_at'];
        if ($retry_soon || !empty($evaluation['due'])) {
            $next_fire_at = ($next_fire_at === null) ? time() + 60 : min($next_fire_at, time() + 60);
        }

        // next_fire_at is written only while it still holds our lease. Anything that marked the row dirty meanwhile
        // (a webhook write, a settings save, a zone change, the actions' own variable writes) replaced it, and that
        // mark stays: the next run evaluates the row again. The fired memory is saved either way.
        $processed = !empty($memory) ? json_encode(array_values($memory)) : null;
        $saved = $objData->Query(
            'UPDATE trigger_queue SET processed_conditions = :processed, next_fire_at = :next WHERE id = :id AND next_fire_at = :lease',
            [
                'processed' => $processed,
                'next'      => $next_fire_at === null ? null : gmdate('Y-m-d H:i:s', $next_fire_at),
                'id'        => $task['id'],
                'lease'     => $lease
            ], 0, 0
        );
        if (empty($saved)) {
            $objData->Query(
                'UPDATE trigger_queue SET processed_conditions = :processed WHERE id = :id',
                ['processed' => $processed, 'id' => $task['id']], 0, 0
            );
        }
    }

    if (!$claimed_any) break; // every row was taken by another run
}

$chat_id = 'CRON_SCRIPT';
$id_user = 'SYSTEM';
