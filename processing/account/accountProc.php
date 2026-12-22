<?php
// processing/account/accountProc.php
// Смена аккаунта; вход администратора платформы в аккаунт клиента и выход из него; новый аккаунт

$config = require(__DIR__ . '/../../config.php');
require_once __DIR__ . '/../../classes/requireClasses.php';

$objSession->startSession();
$objSession->checkUserInSession($_SESSION['login']);

$objToasts->getObjDatabase($objData);

$fail = function ($message) use ($objToasts, $objAccess) {
	$objToasts->insertToast($objAccess->userId(), $message, 'error');
};
$accounts_page = '/controllers/account/accountsController.php';
// следующий запрос прочитает аккаунт заново и покажет страницу, доступную в нём
$home = '/processing/account/home.php';
$redirect = $home;

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
	$id_account = (int)($_POST['id_account'] ?? 0);

	if (isset($_POST['switch_account'])) {
		if (!$objAccess->switchAccount($id_account)) $fail('Нет доступа к этому аккаунту.');
	} elseif (isset($_POST['leave_account'])) {
		$objAccess->leaveAccount();
		$redirect = $accounts_page;
	} elseif (isset($_POST['enter_account'])) {
		if (!$objAccess->enterAccount($id_account)) { // проверяет, что это администратор платформы
			$fail('Не удалось войти в аккаунт.');
			$redirect = $accounts_page;
		}
	} elseif (isset($_POST['create_account'])) {
		$objAccess->requirePlatformAdmin();
		$redirect = $accounts_page;
		$name = trim($_POST['name'] ?? '');
		if ($name === '') {
			$fail('Введите название аккаунта.');
		} else {
			$id_account = $objMembers->createAccount($name);
			$token = $objMembers->createInvite($id_account, Members::normalizeAccess(['role' => 'owner']), 'Владелец', $objAccess->userId());
			$_SESSION['new_invite_link'] = '/invite.php?t=' . $token;
			$objAccess->log('account_create', $name, $id_account);
		}
	}
}

header('Location: ' . $redirect);
