<?php
/**
 * /processing/scenarios/scenarioTabs.php
 *
 * ВКЛАДКИ СЦЕНАРИЕВ (AJAX со страницы scenariosController)
 *
 * POST action:
 *   create: name                   -> {status, id_tab, name}
 *   rename: id_tab, name           -> {status, id_tab, name}
 *   delete: id_tab                 -> {status}   сценарии вкладки остаются без вкладки
 *   move:   id_scenario, id_tab    -> {status}   id_tab пустой — убрать из вкладки
 */

$config = require_once '../../config.php';
require_once '../../classes/requireClasses.php';

header('Content-Type: application/json; charset=utf-8');

function tabsError($message, $http_code = 200)
{
	http_response_code($http_code);
	echo json_encode(['status' => 'error', 'message' => $message], JSON_UNESCAPED_UNICODE);
	exit;
}

$objSession->startSession();
if (empty($_SESSION['login']) || empty($_SESSION['id_user'])) {
	tabsError('Перелогиньтесь!', 401);
}

$id_user = $objAccess->accountId();
$objAccess->requireCan('scenarios');
$objScenarios->getObjDatabase($objData);

$action = $_POST['action'] ?? '';
$id_tab = (int)($_POST['id_tab'] ?? 0);
$name = trim($_POST['name'] ?? '');

if (in_array($action, ['create', 'rename'], true)) {
	if ($name === '') {
		tabsError('Введите название вкладки');
	}
	$name = mb_substr($name, 0, 100);
}

if (in_array($action, ['rename', 'delete'], true) && !$objScenarios->tabBelongsToUser($id_user, $id_tab)) {
	tabsError('Вкладка не найдена', 404);
}

if (in_array($action, ['rename', 'delete'], true) && $objScenarios->isSystemTab($id_user, $id_tab)) {
	tabsError('Системную вкладку нельзя ' . ($action === 'delete' ? 'удалить' : 'переименовать'));
}

// Вкладки общие для аккаунта: переименование и удаление затрагивает и чужие сценарии
if (in_array($action, ['rename', 'delete'], true)) {
	$objAccess->requireFullScope();
}

switch ($action) {
	case 'create':
		$id_tab = $objScenarios->createTab($id_user, $name);
		if (!$id_tab) {
			tabsError('Не удалось создать вкладку');
		}
		echo json_encode(['status' => 'success', 'id_tab' => $id_tab, 'name' => $name], JSON_UNESCAPED_UNICODE);
		break;

	case 'rename':
		if (!$objScenarios->renameTab($id_user, $id_tab, $name)) {
			tabsError('Не удалось переименовать вкладку');
		}
		echo json_encode(['status' => 'success', 'id_tab' => $id_tab, 'name' => $name], JSON_UNESCAPED_UNICODE);
		break;

	case 'delete':
		if (!$objScenarios->deleteTab($id_user, $id_tab)) {
			tabsError('Не удалось удалить вкладку');
		}
		echo json_encode(['status' => 'success']);
		break;

	case 'move':
		$id_scenario = (int)($_POST['id_scenario'] ?? 0);
		$objAccess->requireScenario($id_scenario);
		if (!$objScenarios->moveScenarioToTab($id_user, $id_scenario, $id_tab)) {
			tabsError('Не удалось переместить сценарий');
		}
		echo json_encode(['status' => 'success']);
		break;

	default:
		tabsError('Неизвестное действие');
}
