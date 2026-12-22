<?php
// getSubscriberCard.php - AJAX: HTML of the subscriber card (modal on the subscribers page)
header('Content-Type: text/html; charset=utf-8');

$config = require(__DIR__ . '/../../config.php');
require_once(__DIR__ . '/../../classes/requireClasses.php');

$objSession->startSession();
if (empty($_SESSION['login'])) {
	http_response_code(403);
	echo '<div class="text-danger">Сессия истекла. Обновите страницу и войдите снова.</div>';
	exit;
}

$objSubscribers->getObjDatabase($objData);
$objAccess->requireCan('candidates');
$objSubscribers->setScenarioScope($objAccess->scenarioIds());

$card = $objSubscribers->getSubscriberCard($objAccess->accountId(), (int)($_GET['id'] ?? 0));

// Query() returns false on an SQL error, which looks like "no data": log it and say so in the card
$load_error = $objData->getLastError();
if ($load_error !== '') {
	log_to_file('[getSubscriberCard] SQL error: ' . $load_error);
}

if ($card === null) {
	http_response_code($load_error !== '' ? 500 : 404);
	echo '<div class="text-danger">' . ($load_error !== '' ? 'Не удалось загрузить данные.' : 'Подписчик не найден.') . '</div>';
	exit;
}

require __DIR__ . '/../../views/subscribers/subscriberCardView.php';
