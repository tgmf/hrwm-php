<?php
// controllers/account/accountsController.php
// Все аккаунты платформы: войти в аккаунт, завести новый. Только администратор платформы
header('Content-Type: text/html; charset=utf-8');

$config = require(__DIR__ . '/../../config.php');
require_once __DIR__ . '/../../classes/requireClasses.php';

$objSession->startSession();
$objSession->checkUserInSession($_SESSION['login']);
$objAccess->requirePlatformAdmin();

$objToasts->getObjDatabase($objData);

$all_accounts = $objMembers->getAccounts();

// ссылка для владельца нового аккаунта: показывается один раз
$new_invite_link = $_SESSION['new_invite_link'] ?? '';
unset($_SESSION['new_invite_link']);

[$toast, $type_toast] = $objToasts->takeToast($objAccess->userId());

require_once __DIR__ . '/../../views/account/accountsView.php';
