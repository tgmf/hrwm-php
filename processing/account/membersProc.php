<?php
// processing/account/membersProc.php
// Участники и приглашения аккаунта. Только владелец; каждое изменение пишется в access_log

$config = require(__DIR__ . '/../../config.php');
require_once __DIR__ . '/../../classes/requireClasses.php';

$objSession->startSession();
$objSession->checkUserInSession($_SESSION['login']);
$objAccess->requireOwner();

$objToasts->getObjDatabase($objData);

$id_account = $objAccess->accountId();
$error = '';
$done = '';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
	$id_member = (int)($_POST['id_member'] ?? 0);

	if (isset($_POST['save_member'])) {
		$access = Members::normalizeAccess($_POST);
		$error = $objMembers->updateMember($id_account, $id_member, $access);
		$done = 'Доступ сохранён.';
		if ($error === '') $objAccess->log('member_update', "member {$id_member}: {$access['role']}", $id_account);
	} elseif (isset($_POST['remove_member'])) {
		$error = $objMembers->removeMember($id_account, $id_member);
		$done = 'Участник удалён из аккаунта.';
		if ($error === '') $objAccess->log('member_remove', "member {$id_member}", $id_account);
	} elseif (isset($_POST['create_invite'])) {
		$access = Members::normalizeAccess($_POST);
		$token = $objMembers->createInvite($id_account, $access, trim($_POST['note'] ?? ''), $objAccess->userId());
		$objMembers->rememberLink($token);
		$objAccess->log('invite_create', $access['role'], $id_account);
	} elseif (isset($_POST['renew_invite'])) {
		$token = $objMembers->renewInvite($id_account, (int)($_POST['id_invite'] ?? 0));
		if ($token !== '') {
			$objMembers->rememberLink($token);
			$objAccess->log('invite_renew', null, $id_account);
		} else {
			$error = 'Приглашение не найдено.';
		}
	} elseif (isset($_POST['revoke_invite'])) {
		if ($objMembers->revokeInvite($id_account, (int)($_POST['id_invite'] ?? 0))) {
			$done = 'Приглашение отозвано.';
			$objAccess->log('invite_revoke', null, $id_account);
		} else {
			$error = 'Приглашение не найдено.';
		}
	}
}

if ($error !== '' || $done !== '') {
	$objToasts->insertToast($objAccess->userId(), $error !== '' ? $error : $done, $error !== '' ? 'error' : 'success');
}

// Владелец мог удалить или понизить себя: тогда страница участников для него закрыта
$membership = $objAccess->findMembership($objAccess->userId(), $id_account);
$still_owner = $objAccess->isAdminVisit()
	|| ($membership !== null && (int)$membership['id_account'] === $id_account && $membership['role'] === 'owner');
header('Location: ' . ($still_owner ? '/controllers/account/membersController.php' : '/siteRouter.php?page=user_settings'));
