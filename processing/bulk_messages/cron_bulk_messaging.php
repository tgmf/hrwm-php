<?php
/**
 * /processing/bulk_messages/cron_bulk_messaging.php
 * BULK MESSAGING CRON PROCESSOR
 * 
 * Schedule: * * * * * (every minute)
 * 
 * Process:
 * 1. Find ready executions (status='ready' AND scheduled_datetime <= NOW())
 * 2. For each execution:
 *    a. Atomically claim it (set status='processing')
 *    b. Process recipients using BlockExecutor
 *    c. Mark complete when done
 */

// Set timezone to UTC
date_default_timezone_set('UTC');

// Load config and classes
// Browser runs are Admin-only (see cronWebGuard.php); the real cron runs via CLI
require_once __DIR__ . '/../cronWebGuard.php';

$config = require(__DIR__ . '/../../config.php');
require_once __DIR__ . '/../../classes/requireClasses.php';

// Initialize dependencies
$objData->getPDO();
$objFSM->getObjDatabase($objData);
$objFSMstates->getObjDatabase($objData);
$objSubscribers->getObjDatabase($objData);
$objBots->getObjDatabase($objData);
$objVariableManager->getObjDatabase($objData);
$objHistory->getObjDatabase($objData);
$objScheduleModule->getObjDatabase($objData);
$objAnalytics->getObjDatabase($objData);
$objAnalyticsModule->getObjDatabase($objData);
$objAnalyticsModule->setObjAnalytics($objAnalytics);
$objVariableManager->getObjAnalyticsModule($objAnalyticsModule);
$objScenarios->getObjDatabase($objData);

logEvent('[BULK_MESSAGING_CRON] Starting bulk messaging processor');

// ============================================================================
// STEP 1: FIND READY EXECUTIONS
// ============================================================================
$sql_ready = "
    SELECT 
        e.*,
        bm.name as campaign_name,
        s.id_user
    FROM bulk_messages_executions e
    JOIN bulk_messages bm ON e.id_bulk_messages = bm.id
    JOIN scenarios s ON e.id_scenario = s.id_scenario
    WHERE e.status = 'ready'
    AND e.scheduled_datetime <= NOW()
    ORDER BY e.scheduled_datetime ASC
    LIMIT 10
";

$ready_executions = $objData->Query($sql_ready, [], 1, 1);

if (empty($ready_executions)) {
    logEvent('[BULK_MESSAGING_CRON] No ready executions found');
    exit;
}

logEvent('[BULK_MESSAGING_CRON] Found ' . count($ready_executions) . ' ready execution(s)');

// ============================================================================
// STEP 2: PROCESS EACH EXECUTION
// ============================================================================
foreach ($ready_executions as $execution) {
    $id_execution = $execution['id'];
    $id_bulk_messages = $execution['id_bulk_messages'];
    $id_scenario = $execution['id_scenario'];
    $id_bot = $execution['id_bot'];
    $target_step_key = $execution['target_step_key'];
    $campaign_name = $execution['campaign_name'];
    
    logEvent('[BULK_MESSAGING_CRON] Processing execution', [
        'id_execution' => $id_execution,
        'campaign' => $campaign_name,
        'bot_id' => $id_bot,
        'target_step' => $target_step_key
    ]);
    
    // ========================================================================
    // ATOMIC CLAIM
    // ========================================================================
    $sql_claim = "
        UPDATE bulk_messages_executions
        SET status = 'processing',
            started_at = NOW()
        WHERE id = :id
        AND status = 'ready'
    ";
    
    $affected_rows = $objData->Query($sql_claim, ['id' => $id_execution], 0, 0);
    
    if ($affected_rows === 0) {
        logEvent('[BULK_MESSAGING_CRON] Execution already claimed, skipping');
        continue;
    }
    
    // ========================================================================
    // GET BOT TOKEN
    // ========================================================================
    $bot_info = $objBots->getAllAboutBot($id_bot);
    
    if (empty($bot_info) || empty($bot_info['token'])) {
        logEvent('[BULK_MESSAGING_CRON] Bot token not found, marking as failed', [], 'ERROR');
        $objData->Query(
            "UPDATE bulk_messages_executions SET status = 'failed', completed_at = NOW() WHERE id = :id",
            ['id' => $id_execution],
            0, 0
        );
        continue;
    }
    
    $token = $bot_info['token'];
    
    // ========================================================================
    // GET PENDING RECIPIENTS
    // ========================================================================
    $sql_recipients = "
        SELECT id, chat_id
        FROM bulk_messages_recipients
        WHERE id_bulk_messages_execution = :id_execution
        AND status = 'pending'
        ORDER BY id ASC
    ";
    
    $recipients = $objData->Query($sql_recipients, ['id_execution' => $id_execution], 1, 1);
    
    if (empty($recipients)) {
        logEvent('[BULK_MESSAGING_CRON] No pending recipients, marking as completed');
        $objData->Query(
            "UPDATE bulk_messages_executions SET status = 'completed', completed_at = NOW() WHERE id = :id",
            ['id' => $id_execution],
            0, 0
        );
        continue;
    }

    $scenario_settings = $objScenarios->getSettings($id_scenario);
    
    logEvent('[BULK_MESSAGING_CRON] Processing ' . count($recipients) . ' recipient(s)');
    
    // ========================================================================
    // PROCESS RECIPIENTS WITH RATE LIMITING
    // ========================================================================
    // Counters continue from earlier runs: a cut-short execution is put back to 'ready' and resumed
    $sent_count = (int)($execution['sent_count'] ?? 0);
    $failed_count = (int)($execution['failed_count'] ?? 0);
    $resume_later = false;

    foreach ($recipients as $recipient) {
        // Time budget spent: leave the rest pending, the next run resumes
        if ($objBlockExecutor->budgetExceeded()) {
            $resume_later = true;
            break;
        }

        $recipient_id = $recipient['id'];
        $chat_id = $recipient['chat_id'];

        // Get subscriber context
        $subscriber_data = $objSubscribers->getSubscriberByChatAndBotId($chat_id, $id_bot);

        if (empty($subscriber_data)) {
            // Subscriber not found
            $objData->Query(
                "UPDATE bulk_messages_recipients SET status = 'failed', error_message = 'Subscriber not found' WHERE id = :id",
                ['id' => $recipient_id],
                0, 0
            );
            $failed_count++;
            continue;
        }

        $subscriber = $subscriber_data[0];

        // ====================================================================
        // ENTER THE CAMPAIGN BLOCK THROUGH THE BLOCK EXECUTOR
        // ====================================================================
        // Forced entry (no expected state): the campaign moves the user wherever they are.
        $exec_ctx = new ExecutionContext($chat_id, $id_bot, $id_scenario, $execution['id_user'], $token);
        $exec_ctx->scenario_settings = $scenario_settings;
        $exec_ctx->priority = 5; // Low priority for bulk messaging
        $exec_ctx->entry = 'bulk';
        $exec_ctx->expected_state = null;
        $exec_ctx->vars = [
            'first_name' => $subscriber['first_name'] ?? '',
            'last_name' => $subscriber['last_name'] ?? '',
            'user_name' => $subscriber['user_name'] ?? '',
            'chat_id' => $chat_id,
            'id_user' => $subscriber['id_user'] ?? null
        ];

        $result = $objBlockExecutor->enter($exec_ctx, $target_step_key);

        // Recipient status from the result, first matching rule wins.
        // A recipient whose chain already ran (hops >= 1) is never re-entered: its pre-send
        // actions have run, a second entry would run them again.
        if ($result->status === BlockResult::BANNED) {
            $recipient_status = 'failed';
            $recipient_error = 'banned';
        } elseif ($result->status === BlockResult::BUDGET_EXCEEDED && $result->hops === 0) {
            // nothing was written: stays pending, the next run picks it up
            $resume_later = true;
            break;
        } elseif (!empty($result->message_ids)) {
            $recipient_status = 'sent';
            $recipient_error = null;
        } elseif ($result->last_send !== null && !$result->last_send->ok) {
            $recipient_status = 'failed';
            $recipient_error = $result->last_send->description !== '' ? $result->last_send->description : 'Unknown error';
        } else {
            // the chain ran, no block had content to send
            $recipient_status = 'sent';
            $recipient_error = null;
        }

        if ($recipient_status === 'sent') {
            $objData->Query(
                "UPDATE bulk_messages_recipients SET status = 'sent', sent_at = NOW() WHERE id = :id",
                ['id' => $recipient_id],
                0, 0
            );
            $sent_count++;
        } else {
            $objData->Query(
                "UPDATE bulk_messages_recipients SET status = 'failed', error_message = :error WHERE id = :id",
                [
                    'id' => $recipient_id,
                    'error' => substr($recipient_error, 0, 500)
                ],
                0, 0
            );
            $failed_count++;
        }

        // Update progress every 10 messages
        if (($sent_count + $failed_count) % 10 === 0) {
            $objData->Query(
                "UPDATE bulk_messages_executions
                 SET last_processed_at = NOW(), sent_count = :sent, failed_count = :failed
                 WHERE id = :id",
                ['id' => $id_execution, 'sent' => $sent_count, 'failed' => $failed_count],
                0, 0
            );
        }
    }

    // ========================================================================
    // FINALIZE EXECUTION
    // ========================================================================
    if ($resume_later) {
        // Recipients are left pending: back to 'ready' (counts kept, no completed_at) so the
        // next run re-claims this execution and continues with the pending rows.
        $objData->Query(
            "UPDATE bulk_messages_executions
             SET status = 'ready', last_processed_at = NOW(), sent_count = :sent, failed_count = :failed
             WHERE id = :id",
            ['id' => $id_execution, 'sent' => $sent_count, 'failed' => $failed_count],
            0, 0
        );
        logEvent('[BULK_MESSAGING_CRON] Time budget spent, execution returned to ready', [
            'id_execution' => $id_execution,
            'sent' => $sent_count,
            'failed' => $failed_count
        ], 'WARNING');
        continue;
    }

    $objData->Query(
        "UPDATE bulk_messages_executions 
         SET status = 'completed', completed_at = NOW(), sent_count = :sent, failed_count = :failed
         WHERE id = :id",
        ['id' => $id_execution, 'sent' => $sent_count, 'failed' => $failed_count],
        0, 0
    );
    
    logEvent('[BULK_MESSAGING_CRON] Execution completed', [
        'id_execution' => $id_execution,
        'sent' => $sent_count,
        'failed' => $failed_count
    ]);
}

logEvent('[BULK_MESSAGING_CRON] Bulk messaging processor finished');