<?php
// invite.php
// Приглашение в аккаунт. Первый заход по ссылке кладёт ключ в сессию и убирает его из адреса
header('Content-Type: text/html; charset=utf-8');

$config = require(__DIR__ . '/config.php');
require_once __DIR__ . '/classes/requireClasses.php';

$objSession->startSession();

if (isset($_GET['t'])) {
	$_SESSION['invite_token'] = (string)$_GET['t'];
	header('Location: /invite.php');
	exit;
}

$objLogin->getObjDatabase($objData);
$objUser->getObjDatabase($objData);

$token = $_SESSION['invite_token'] ?? '';
$invite = $token === '' ? null : $objMembers->findInvite($token);
$error = '';
$new_login = '';

if ($invite === null) {
	unset($_SESSION['invite_token']);
	http_response_code(404);
} elseif (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
	$user = null;
	if (isset($_POST['join'])) {
		// уже вошёл: присоединяется под своим логином
		$user = empty($_SESSION['id_user']) ? null : (int)$_SESSION['id_user'];
		if ($user === null) $error = 'Сессия закончилась. Войдите ещё раз.';
	} elseif (isset($_POST['register'])) {
		$new_login = trim($_POST['login'] ?? '');
		$password = (string)($_POST['password'] ?? '');
		if ($objLogin->validationLogin($new_login, 'return', '') !== null) {
			$error = 'Логин: от 8 до 64 символов без пробелов.';
		} elseif ($objLogin->validationPassword($password, 'return', '') !== null) {
			$error = 'Пароль: от 8 до 64 символов без пробелов.';
		} elseif ($password !== (string)($_POST['password_repeat'] ?? '')) {
			$error = 'Пароли не совпадают.';
		} elseif ($objUser->isLoginTaken($new_login, 0)) {
			$error = 'Этот логин уже занят. Выберите другой или войдите, если он ваш.';
		} else {
			$user = ['login' => $new_login, 'password' => $password, 'ip' => $_SERVER['REMOTE_ADDR'] ?? ''];
		}
	}

	if ($user !== null) {
		$result = $objMembers->acceptInvite($token, $user);
		$error = $result['error'];
		if ($error === '') {
			unset($_SESSION['invite_token']);
			$objAccess->signIn($objMembers->getUser($result['id_user']), $result['id_account']);
			$objAccess->log('invite_accept', null, $result['id_account']);
			header('Location: /processing/account/home.php');
			exit;
		}
	}
}

require_once __DIR__ . '/views/account/inviteView.php';
