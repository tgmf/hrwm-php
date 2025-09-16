<?php
header('Content-Type: text/html; charset=utf-8');

// historyController.php
// контроллер сайта
// https://helpseller.ru/__HR/controllers/modules/history/historyController.php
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
 
$id_user = $_SESSION['id_user'];
$login = $_SESSION['login'];
$password = $_SESSION['password'];
$ip = $_SESSION['ip'];
$rights = $_SESSION['rights'];
$id_user_tg = $_SESSION['id_user_tg'];

$id_test = $_SESSION['id_test']; 
// echo 'id_test: ' . $id_test . '<br>';
$chat_id_history_tg_user = $_SESSION['chat_id_history_tg_user'];
// echo 'chat_id_history_tg_user: ' . $chat_id_history_tg_user . '<br>';
$id_bot_history_tg_user = $_SESSION['id_bot_history_tg_user'];
// echo 'id_bot_history_tg_user: ' . $id_bot_history_tg_user . '<br>';

// echo 'id_user: ' . $id_user . '<br>';
// echo 'login: ' . $login . '<br>';
// echo 'password: ' . $password . '<br>';
// echo 'ip: ' . $ip . '<br>';
// echo 'rights: ' . $rights . '<br>';
// echo 'id_user_tg: ' . $id_user_tg . '<br>';
 

// проверка и отладка объектов
if ($ViewAll == 1) {
    echo '<pre>';
    var_dump($objData);
    var_dump($objView);
    var_dump($objSession);
    echo '</pre><br>';
}
 
// передаем объект db 
$objTests->getObjDatabase($objData);
$objScenarios->getObjDatabase($objData);
$objTest->getObjDatabase($objData); 
$objHistory->getObjDatabase($objData); 
//var_dump($objHistory);
 

// получить из истории взаимодействия пользователя ТГ данные по боту id_bot_history_tg_user и chat_id
$MassHistoryData = $objHistory -> getHistoryData(
		$chat_id_history_tg_user,					// chat_id
		$id_bot_history_tg_user		// id_bot
);

$NumTry = $objTest -> getMaxNumTry(
		$id_test,	// module_id
		$chat_id_history_tg_user	// chat_id
);
// echo 'NumTry: ' . $NumTry . '<br>';
 
 
// подключаем вид modules
 require_once '../../views/history/historyView.php';

?>

<script>
  document.addEventListener('DOMContentLoaded', function () {
    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    tooltipTriggerList.forEach(function (tooltipTriggerEl) {
      new bootstrap.Tooltip(tooltipTriggerEl);
    });
  });
</script>

 
