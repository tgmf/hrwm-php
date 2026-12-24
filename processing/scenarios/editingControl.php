<?php
/**
 * /processing/scenarios/editingControl.php
 *
 * КТО РЕДАКТИРУЕТ СЦЕНАРИЙ (AJAX из scenarioContentView; начинает редактирование load.php)
 *
 * POST id_scenario, action:
 *   ping:    token (пустой у того, кто смотрит) -> {status, control, editor}   вкладка открыта; раз в 15 секунд
 *   take:                                       -> {status, token}             забрать управление
 *   release: token                              -> {status}                    вкладку закрыли
 *
 * editor: {name, self} или null, если сейчас никто не редактирует
 */

$config = require_once '../../config.php';
require_once '../../classes/requireClasses.php';

header('Content-Type: application/json; charset=utf-8');

$objSession->startSession();
$objAccess->requireCan('scenarios');

$id_scenario = (int)($_POST['id_scenario'] ?? 0);
$editing_token = (string)($_POST['token'] ?? '');
$objAccess->requireScenario($id_scenario);

try {
	switch ($_POST['action'] ?? '') {
		case 'ping':
			$control = $editing_token !== '' && $objScenarioEditor->renew($id_scenario, $editing_token);
			$response = [
				'control' => $control,
				'editor' => $control ? null : $objScenarioEditor->current($id_scenario, $objAccess->accountId(), $objAccess->userId()),
			];
			break;

		case 'take':
			$new_token = $objScenarioEditor->take($id_scenario, $objAccess->userId());
			if ($new_token === null) throw new Exception('taken by somebody else at the same moment');
			$response = ['token' => $new_token];
			break;

		case 'release':
			$objScenarioEditor->release($id_scenario, $editing_token);
			$response = [];
			break;

		default:
			$objAccess->deny(400, 'Неизвестное действие');
	}
	echo json_encode(['status' => 'success'] + $response, JSON_UNESCAPED_UNICODE);
} catch (Exception $e) {
	logEvent('[editingControl] Failed', ['error' => $e->getMessage()], 'ERROR');
	$objAccess->deny(500, 'Не удалось выполнить действие. Повторите попытку.');
}
