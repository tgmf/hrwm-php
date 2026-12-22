<?php
header('Content-Type: text/html; charset=utf-8');

// profileController.php
// контроллер сайта
// https://helpseller.ru/__HR/controllers/profile/profileController.php

//echo 'Контроллер сайта подключен.' . '<br>';

// переменная для включения отладочного режима
$ViewAll = 0; // ← включай/выключай отладку тут

// подключаем файл конфигурации  
$config = require(__DIR__ . '/../../config.php');

// подгружаем классы
require_once '../../classes/requireClasses.php';

// открываем сессию
$objSession->startSession();
// проверям пользователя в сессии 
$objSession->checkUserInSession($_SESSION['login']);

$id_user = $objAccess->userId();
$login = $_SESSION['login'];
$ip = $_SESSION['ip'];
$rights = $_SESSION['rights'];
$id_user_tg = $_SESSION['id_user_tg'];
 
// проверка и отладка объектов
if ($ViewAll == 1) {
    echo '<pre>';
    var_dump($objData);
    //var_dump($objView);
    //var_dump($objSession);
    var_dump($objProfile);
    echo '</pre><br>';
}

// передаём объект objData в другие классы
$objProfile->getObjDatabase($objData);

/* 
       $debounce_seconds = 3; 
       $chat_id = 5847020732; 
       $id_info_block = 80235; 

        if ( isset($chat_id, $id_info_block) ) {
			
			
		echo 'chat_id '.$chat_id.'<br>';
		echo 'id_info_block '.$id_info_block.'<br>';
			
			

            $sql_check = "SELECT `date_time_created` FROM `fsm_states_history` 
                          WHERE `chat_id` = :chat_id AND `id_info_block` = :id_info_block
                          ORDER BY `id` DESC 
                          LIMIT 1";
            
            // =================== ИСПРАВЛЕНИЕ ЗДЕСЬ ===================
            // Заменен короткий синтаксис [...] на array() для совместимости с PHP 5.4
            $check_params = array(
                'chat_id'       => $chat_id,
                'id_info_block' => $id_info_block
            );
            // =========================================================
            
            $last_answer_result = $objData->Query($sql_check, $check_params, 1, 1);
			//print_r($last_answer_result);
			

            if (!empty($last_answer_result[0])) {
                $last_save_timestamp = strtotime($last_answer_result[0]['date_time_created']);
				
				echo $last_save_timestamp.'<br>';
				
                $time_diff = time() - $last_save_timestamp;
				echo $time_diff.'<br>';

                if ($time_diff < $debounce_seconds) {
                    return false;
                }
            }
        } */



if ($ViewAll == 1) {
    echo '<pre>';
   // var_dump($objBlock);
   // var_dump($objErrors);
    var_dump($objProfile);
    echo '</pre><br>';
}

// получить масиив с данными о пользователе (клиенте сайта) по id_user 
$MassUserProfile = $objProfile->getUserProfile(
		$id_user,	// id_user на сайте из Users (клиенты сайта)
		$ViewAll	// 1 показать, 0 не показывать
);

// Компания — это аккаунт, её видит и меняет только владелец
$company = $objAccess->isOwner() ? $objAccess->company() : null;

// подключаем вид profileView.php
require_once '../../views/profile/profileView.php';
?>
