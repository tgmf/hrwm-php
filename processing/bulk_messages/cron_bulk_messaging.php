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
 *    b. Process recipients using MessageSender
 *    c. Mark complete when done
 */

// Set timezone to UTC
date_default_timezone_set('UTC');

// Load config and classes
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
$objMessageSender->getObjDatabase($objData);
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
    $sent_count = 0;
    $failed_count = 0;
    // $rate_limit = 25; // messages per second
    // $delay_microseconds = 1000000 / $rate_limit;
    // upd rate limiting now done in MessageSender with dynamic delay based on response times
    
    $rate_limited = false;

    foreach ($recipients as $recipient) {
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
        
        // Build context
        $context = [
            'first_name' => $subscriber['first_name'] ?? '',
            'last_name' => $subscriber['last_name'] ?? '',
            'user_name' => $subscriber['user_name'] ?? '',
            'chat_id' => $chat_id,
            'id_user' => $subscriber['id_user'] ?? null
        ];
        
        // ====================================================================
        // USE MESSAGE SENDER TO SEND MESSAGE
        // ====================================================================
        $result = $objMessageSender->sendFsmBlockMessage([
            'chat_id' => $chat_id,
            'id_bot' => $id_bot,
            'id_scenario' => $id_scenario,
            'target_step_key' => $target_step_key,
            'token' => $token,
            'context' => $context,
            'scenario_settings' => $scenario_settings,
            'priority' => 5, // Low priority for bulk messaging
            'objData' => $objData,
            'objFSM' => $objFSM,
            'objFSMstates' => $objFSMstates,
            'objTGbot' => $objTGbot,
            'objVariableManager' => $objVariableManager,
            'objSubscribers' => $objSubscribers,
            'objHistory' => $objHistory,
            'objBots' => $objBots,
            'objScheduleModule' => $objScheduleModule
        ]);
        
        // Rate-limit abort is not a delivery failure: leave this recipient and the rest
        // pending; the execution goes back to 'ready' below and the next run resumes.
        if (!$result['success'] && $result['error'] === MessageSender::ERR_RATE_LIMIT) {
            $rate_limited = true;
            break;
        }

        // Update recipient status based on result
        if ($result['success']) {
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
                    'error' => substr($result['error'], 0, 500)
                ],
                0, 0
            );
            $failed_count++;
        }
        
        // Rate limiting
        // usleep($delay_microseconds);
        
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
    if ($rate_limited) {
        $objData->Query(
            "UPDATE bulk_messages_executions
             SET status = 'ready', last_processed_at = NOW(), sent_count = :sent, failed_count = :failed
             WHERE id = :id",
            ['id' => $id_execution, 'sent' => $sent_count, 'failed' => $failed_count],
            0, 0
        );
        logEvent('[BULK_MESSAGING_CRON] Rate limit deadline hit, execution returned to ready', [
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