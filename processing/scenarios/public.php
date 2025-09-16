<?php
header('Content-Type: application/json');
//header('Content-Type: text/html; charset=utf-8');  
// public.php
// echo 'public.php'.'<br>';
// https://helpseller.ru/__HR/processing/scenarios/public.php

// Подключение конфигурации и классов
$config = require(__DIR__ . '/../../config.php');
require_once(__DIR__ . '/../../classes/requireClasses.php');
      
// открываем сессию
$objSession->startSession();
// проверям пользователя в сессии 
$objSession->checkUserInSession($_SESSION['login']);
	 
$id_user = $_SESSION['id_user'];
// echo 'id_user '.$id_user.'<br>';

// Передаём соединение с БД в объект objBots
$objScenarios->getObjDatabase($objData);
$objScenario->getObjDatabase($objData);
//var_dump( $objScenario);

// получаем массив JSON в котором хранится сохраненный сценарий чтобы передать его в refreshScenarioInDB
$DataScenario = $objScenarios->getAllScenarioByIdUserByActiveScenario(
			$id_user	// id_user
	);

//print_r($DataScenario);	


//положить обновить удалить и заново положить сценарий в бд в таблицу fsm_states
$objScenario->refreshScenarioInDB(
		$DataScenario,	// Data сценария 
		$id_user 		// id_user
);



// если все ок то 
$status = 1;
	
// ... ваша логика ...
if( $status == 1 ) 
{
    // Успех передается внутри JSON
    echo json_encode([
        'status' => 'success',
        'message' => 'Сценарий успешно опубликован!'
    ]);
} 
if( $status != 1 ) 
{
    // Ошибка передается внутри JSON
     echo json_encode([
        'status' => 'error',
        'message' => 'Произошла ошибка при записи в базу данных.'
    ]);
}	