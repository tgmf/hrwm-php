<?php
// controllers/account/membersController.php
// Участники аккаунта и приглашения. Только владелец
header('Content-Type: text/html; charset=utf-8');

$config = require(__DIR__ . '/../../config.php');
require_once __DIR__ . '/../../classes/requireClasses.php';

$objSession->startSession();
$objSession->checkUserInSession($_SESSION['login']);
$objAccess->requireOwner();

$objToasts->getObjDatabase($objData);
$objScenarios->getObjDatabase($objData);

$id_account = $objAccess->accountId();
$members = $objMembers->getMembers($id_account);
$invites = $objMembers->getInvites($id_account);
$account_scenarios = $objScenarios->getAllScenarios($id_account) ?: [];

// ссылка показывается один раз, в базе только её хеш
$new_invite_link = $_SESSION['new_invite_link'] ?? '';
unset($_SESSION['new_invite_link']);

[$toast, $type_toast] = $objToasts->takeToast($objAccess->userId());

require_once __DIR__ . '/../../views/account/membersView.php';
