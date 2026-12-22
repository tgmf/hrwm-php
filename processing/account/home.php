<?php
// processing/account/home.php
// Первая страница, доступная человеку в текущем аккаунте

$config = require(__DIR__ . '/../../config.php');
require_once __DIR__ . '/../../classes/requireClasses.php';

$objSession->startSession();
$objSession->checkUserInSession($_SESSION['login']);

header('Location: ' . $objAccess->homeUrl());
