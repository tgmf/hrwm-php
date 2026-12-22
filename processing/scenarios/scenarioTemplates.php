<?php
/**
 * /processing/scenarios/scenarioTemplates.php
 *
 * ШАБЛОНЫ ДЛЯ ВСТАВКИ В РЕДАКТОРЕ (AJAX из scenarioContentView, «Вставить шаблон»)
 *
 * GET                -> {status, templates: [{id_scenario, name}]}   сценарии вкладки «Шаблоны»
 * GET id_scenario=N  -> {status, blocks}                             блоки своего сценария
 *
 * Только чтение: в отличие от load.php не меняет editing_token, поэтому шаблон, открытый
 * в другой вкладке браузера, продолжает сохраняться.
 */

$config = require_once '../../config.php';
require_once '../../classes/requireClasses.php';

header('Content-Type: application/json; charset=utf-8');

function templatesError($message, $http_code = 200)
{
	http_response_code($http_code);
	echo json_encode(['status' => 'error', 'message' => $message], JSON_UNESCAPED_UNICODE);
	exit;
}

$objSession->startSession();
if (empty($_SESSION['login']) || empty($_SESSION['id_user'])) {
	templatesError('Перелогиньтесь!', 401);
}

$id_user = $objAccess->accountId();
$objAccess->requireCan('scenarios');
$objScenarios->getObjDatabase($objData);

$id_scenario = (int)($_GET['id_scenario'] ?? 0);

if (!$id_scenario) {
	echo json_encode(['status' => 'success', 'templates' => $objAccess->filterScenarios($objScenarios->getTemplates($id_user))], JSON_UNESCAPED_UNICODE);
	exit;
}

$objAccess->requireScenario($id_scenario);
$scenario = $objScenarios->getScenarioById($id_scenario, $id_user);

// без assoc: пустые {} остаются объектами (см. scenarioProc.php)
$data = json_decode($scenario[0]['json_scenario'] ?? '');
echo json_encode(['status' => 'success', 'blocks' => $data->blocks ?? []], JSON_UNESCAPED_UNICODE);
