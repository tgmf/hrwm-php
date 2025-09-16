<?php
// userProc.php
// https://helpseller.ru/__HR/processing/profile/userProc.php
header('Content-Type: text/html; charset=utf-8'); 

    // Подключение конфигурации и классов
    $config = require(__DIR__ . '/../../config.php');
    require_once(__DIR__ . '/../../classes/requireClasses.php');
      
	// открываем сессию
	$objSession->startSession();
	// проверям пользователя в сессии 
	$objSession->checkUserInSession($_SESSION['login']);
	  
    
    $id_user = $_SESSION['id_user'];
    $login = $_POST['login'];
    $password = $_POST['password'];
    $id_user_tg = $_POST['id_user_tg'];
  
    // echo "id_user: " . htmlspecialchars($id_user) . "<br>";
    // echo "login: " . htmlspecialchars($login) . "<br>"; 
    // echo "password: " . htmlspecialchars($password) . "<br>";  
    // echo "id_user_tg: " . htmlspecialchars($id_user_tg) . "<br>";  
	
  
		
    // Передаём соединение с БД в объект objUser
    $objUser->getObjDatabase($objData);
	// var_dump( $objUser);

	// Обновить или создать запись профайла пользователя на сайте  
	$objUser-> UpdateUsersByIdUser(
		$id_user,
		$login,
		$password,
		$id_user_tg
	);
	
	// редирект на страницу контроллера
	$objUser->redirect($objUser->URLuser);
?>

