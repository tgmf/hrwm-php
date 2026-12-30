<?php
/**
 * /processing/scenarios/registeredCommands.php
 *
 * Commands registered in BotFather for the scenario's bot (dropdown of the commandEntry action).
 * Commands the platform answers itself are left out.
 *
 * GET: id_scenario
 * Response: {status, commands: [{command, description}]} or {status: error, message}
 */

$config = require_once '../../config.php';
require_once '../../classes/requireClasses.php';

header('Content-Type: application/json; charset=utf-8');

function commandsError($message, $http_code = 200)
{
	http_response_code($http_code);
	echo json_encode(['status' => 'error', 'message' => $message], JSON_UNESCAPED_UNICODE);
	exit;
}

$objSession->startSession();
if (empty($_SESSION['login']) || empty($_SESSION['id_user'])) {
	commandsError('Перелогиньтесь!', 401);
}

$id_user = $objAccess->accountId();
$id_scenario = (int)($_GET['id_scenario'] ?? 0);
$objAccess->requireCan('scenarios');
$objAccess->requireScenario($id_scenario);
session_write_close(); // Telegram may answer slowly: don't block the editor's other requests

$objScenarios->getObjDatabase($objData);
$objBots->getObjDatabase($objData);

$id_bot = $objScenarios->getScenarioById($id_scenario, $id_user)[0]['id_bot'] ?? null;
$token = $id_bot ? $objBots->getTokenByIdBot($id_bot, 0) : '';
if ($token === '') {
	commandsError('К сценарию не подключён бот');
}

$commands = $objTGbot->getMyCommands($token);
if ($commands === null) {
	commandsError('Не удалось получить команды из Telegram');
}

$commands = array_values(array_filter($commands, function ($item) {
	return !BotCommands::isReserved($item['command']);
}));
echo json_encode(['status' => 'success', 'commands' => $commands], JSON_UNESCAPED_UNICODE);
