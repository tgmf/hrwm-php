<?php
/**
 * /processing/scenarios/importSettingsVars.php
 *
 * IMPORT OF SCENARIO SETTINGS VARIABLES (CSV file or Google Sheet)
 *
 * Only parses and validates; nothing is saved here. The settings modal puts the
 * returned rows into its form and the user saves with the regular settings button.
 *
 * POST: id_scenario, source = csv | sheets
 *   csv:    file "csvFile"
 *   sheets: spreadsheet (ID or URL), sheet (name, default Sheet1);
 *           uses the google_credentials saved in the scenario settings
 * Response: {status, rows: [{name, value, comment, hidden}], skipped: [{row, reason}]}
 */

$config = require_once '../../config.php';
require_once '../../classes/requireClasses.php';

header('Content-Type: application/json; charset=utf-8');

function importError($message, $http_code = 200)
{
	http_response_code($http_code);
	echo json_encode(['status' => 'error', 'message' => $message], JSON_UNESCAPED_UNICODE);
	exit;
}

$objSession->startSession();
if (empty($_SESSION['login']) || empty($_SESSION['id_user'])) {
	importError('Перелогиньтесь!', 401);
}

$id_scenario = (int)($_POST['id_scenario'] ?? 0);
$source = $_POST['source'] ?? '';

// Only the owner of the scenario may read its settings
$objScenarios->getObjDatabase($objData);
if (empty($objScenarios->getScenarioById($id_scenario, $objAccess->accountId()))) {
	importError('Сценарий не найден', 404);
}

try {
	if ($source === 'csv') {
		$file = $_FILES['csvFile'] ?? null;
		if (!$file || $file['error'] !== UPLOAD_ERR_OK) {
			importError('Не удалось загрузить файл');
		}
		if (!in_array(strtolower(pathinfo($file['name'], PATHINFO_EXTENSION)), ['csv', 'txt'], true)) {
			importError('Нужен файл .csv');
		}
		if ($file['size'] > 1024 * 1024) {
			importError('Файл слишком большой (максимум 1 МБ)');
		}
		$raw_rows = SettingsVarsImport::readCsvFile($file['tmp_name']);

	} elseif ($source === 'sheets') {
		$objGoogleSheets = new GoogleSheetsClient($objData);
		$spreadsheet_id = $objGoogleSheets->extractSpreadsheetId(trim($_POST['spreadsheet'] ?? ''));
		$sheet = trim($_POST['sheet'] ?? '');
		if ($spreadsheet_id === '') {
			importError('Укажите ID или ссылку на таблицу');
		}

		$settings = $objScenarios->getSettings($id_scenario);
		if (empty($settings['google_credentials'])) {
			importError('В настройках сценария не сохранён Google-ключ. Вставьте ключ, нажмите «Выполнить» и повторите импорт.');
		}

		try {
			$raw_rows = $objGoogleSheets->readRows($settings['google_credentials'], $spreadsheet_id, $sheet);
		} catch (Exception $e) {
			logEvent('[importSettingsVars] Sheets read failed', ['error' => $e->getMessage()], 'WARNING');
			if (in_array($e->getCode(), [403, 404], true)) {
				importError('Нет доступа к таблице или листу. Откройте доступ к таблице для email сервисного аккаунта и проверьте имя листа.');
			}
			importError('Не удалось прочитать таблицу: ' . $e->getMessage());
		}

	} else {
		importError('Неизвестный источник импорта');
	}

	$result = SettingsVarsImport::normalize($raw_rows);
	echo json_encode(['status' => 'success'] + $result, JSON_UNESCAPED_UNICODE);

} catch (Exception $e) {
	logEvent('[importSettingsVars] Failed', ['error' => $e->getMessage()], 'ERROR');
	importError('Ошибка импорта: ' . $e->getMessage());
}
