<?php
// classes/requireClasses.php


// Подключаем logger.php ДО загрузки классов, которые его используют
if (!function_exists('logEvent')) {
    require_once __DIR__ . '/../logger.php';
}

if (!function_exists('log_to_file')) {
    function log_to_file($message) {
        // Указываем путь к лог-файлу относительно папки, где лежит requireClasses.php
        $log_file = __DIR__ . '/../debug_log.txt'; 
        
        // Rotate if needed (1MB max, keep 10 files)
        rotateLogIfNeeded($log_file, 1, 10);

        $log_entry = date('Y-m-d H:i:s') . ' - ' . print_r($message, true) . "\n";
        file_put_contents($log_file, $log_entry, FILE_APPEND);
    }
}

	// подгружаем классы
require_once 'Base.php';
require_once 'Bots.php';
require_once 'BotCommands.php';
require_once 'Data.php';
require_once 'Errors.php';
require_once 'Login.php';

require_once 'utils/DateValue.php';
require_once 'utils/ExpressionEvaluator.php';
require_once 'utils/ReportingHelper.php';
require_once 'utils/SettingsVarsImport.php';
require_once 'utils/TimezoneHelper.php';
require_once 'GoogleSheetsClient.php';
require_once 'ActionHandler.php';
require_once 'Analytics.php';
require_once 'AnalyticsModule.php';
require_once 'GamificationModule.php';
require_once 'Access.php';
require_once 'Members.php';
require_once 'Block.php';
require_once 'BulkMessagesModule.php';
require_once 'FSM_states.php';
require_once 'FSM.php';
require_once 'History.php';
require_once 'SendResult.php';
require_once 'TelegramDispatcher.php';
require_once 'ExecutionContext.php';
require_once 'BlockResult.php';
require_once 'BlockRenderer.php';
require_once 'StepResolver.php';
require_once 'HistoryRecorder.php';
require_once 'ActionRunner.php';
require_once 'BlockExecutor.php';
require_once 'Profile.php';
require_once 'Scenario.php';
require_once 'Scenarios.php';
require_once 'ScenarioEditor.php';
require_once 'ScheduleModule.php';
require_once 'BookingService.php';
require_once 'TimezoneChangeService.php';
require_once 'TriggerQueue.php';
require_once 'AbsoluteTriggerEvaluator.php';
require_once 'Schedules.php';
require_once 'DestinationPruner.php';
require_once 'Session.php';
require_once 'Subscribers.php';
require_once 'TGbot.php';
require_once 'Toasts.php';
require_once 'User.php';
require_once 'View.php';
require_once 'VariableRegistry.php';
require_once 'VariableManager.php'; 
require_once 'ai_models/GeminiConnector.php';

	// создаем объекты
$objData = new Data($config);
$objAccess = new Access($objData, $config['tables']);
$objMembers = new Members($config);
$objMembers->getObjDatabase($objData);
$objView = new View($config); 
$objSession = new Session($config); 
$objBlock = new Block($config);
$objErrors = new Errors($config);
$objLogin = new Login($config);
$objProfile = new Profile($config);
$objUser = new User($config);
$objToasts = new Toasts($config);
$objTGbot = new TGbot($config, isset($token) ? $token : null);
$objTelegramDispatcher = new TelegramDispatcher($config);
$objTelegramDispatcher->getObjDatabase($objData);
$objTelegramDispatcher->getObjTGbot($objTGbot);
$objBots = new Bots($config);
$objSubscribers = new Subscribers($config);
$objScenarios = new Scenarios($config);
$objScenarioEditor = new ScenarioEditor($objData, $config['tables']);
$objFSM = new FSM($config);
$objFSMstates = new FSM_states($config);
$objScenario = new Scenario($config);
$objHistory = new History($config);
$objSchedules = new Schedules($config);
$objScheduleModule = new ScheduleModule($config);
$objBulkMessagesModule = new BulkMessagesModule($config);
$objVariableRegistry = new VariableRegistry($config);
$objVariableManager = new VariableManager($config);
$objAnalytics = new Analytics($config);
$objAnalyticsModule = new AnalyticsModule($config);
$objGamificationModule = new GamificationModule($config);

// The only writer of booking state (schedule_bookings + trigger_queue + booking_* variables)
$objBookingService = new BookingService($objData, $objScheduleModule, $objVariableManager);
$objFSM->setBookingService($objBookingService);
$objVariableManager->setBookingService($objBookingService);

// Fix / Move of a bot's timezone (botsProc.php)
$objTimezoneChangeService = new TimezoneChangeService($objData, $objBots, $objBookingService);

// Queue of absolute triggers: change events only mark rows dirty, trigger_checker.php computes
$objTriggerQueue = new TriggerQueue($objData);
$objVariableManager->setTriggerQueue($objTriggerQueue);
$objScenarios->setTriggerQueue($objTriggerQueue);
$objBots->setTriggerQueue($objTriggerQueue);

// FSM execution pipeline (see BlockExecutor). Plain classes, wired by constructor.
$objBlockRenderer   = new BlockRenderer($objVariableManager, $objSubscribers, $objHistory);
$objStepResolver    = new StepResolver($objVariableManager, $objSubscribers, $objHistory);
$objHistoryRecorder = new HistoryRecorder($objHistory, $objFSM, $objVariableManager, $objSubscribers);
$objActionRunner    = new ActionRunner($objData, $objHistory, $objTGbot, $objBots, $objVariableManager, $objScheduleModule, $objTelegramDispatcher, $objBookingService);
$objBlockExecutor   = new BlockExecutor(
	$objFSM, $objFSMstates, $objSubscribers, $objBlockRenderer, $objActionRunner, $objStepResolver,
	$objHistoryRecorder, $objTelegramDispatcher, $objScheduleModule, $objBots, $objVariableManager, $objBookingService
);
