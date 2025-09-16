<?php
header('Content-Type: text/html; charset=utf-8');

// testController.php
// контроллер сайта
// https://helpseller.ru/__HR/controllers/modules/tests/testController.php
//echo 'Контроллер сайта подключен.' . '<br>';

// переменная для включения отладочного режима
$ViewAll = 0; // ← включай/выключай отладку тут

// подключаем файл конфигурации  
$config = require(__DIR__ . '/../../../config.php');

// подгружаем классы
require_once '../../../classes/requireClasses.php';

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

//$id_test = $_SESSION['id_test'];
// echo 'id_test: ' . $id_test . '<br>';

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
$objScenario->getObjDatabase($objData);
$objTest->getObjDatabase($objData); 
//var_dump($objTest);
 

// создаем выпадающий список с типом инфоблока 
$options = [
    'QuestionVar' => 'Вопрос с вариантами ответов',
    'QuestionNotVar' => 'Вопрос без вариантов ответов',
    'Story' => 'Текстовый блок',
    'Results' => 'Результаты',
    'Transition' => 'Переход'
];

// получим активно выбранный тест из таблицы tests по id_user 
$id_test = $objTests->getActivTestByIdUser(
		$id_user	// id_user
);
//echo 'id_test: ' . $id_test . '<br>';


// получаем инфо о тесте  
$InfoTest = $objTest->getInfoTest(
		$id_test	// id_test
);

// получить данные Test по его id_test и choice_status Active 
$DataTestByChoiceStatus = $objTest->getDataTestByChoiceStatus(
		$id_test,			// id_test
		'Active'			// choice_status
);

// echo '<pre>';
//print_r($DataTestByChoiceStatus);
// echo '<pre>';


// получить данные Test по его id_test
$DataTest = $objTest->getDataTest(
		$id_test	// id_test
); 
 
// echo '<pre>';
//print_r($DataTest);
// echo '<pre>';

$objTest->calculateTestResults(		
		$id_user,				// id_user
		$id_bot_from_webhook,	// id_bot
		$id_scenario,			// id_scenario
		$module_key,			// module_key
		$id_test,				// module_id
		'1741775152',				// chat_id
		$num_try				// num_try номер попытки   
	);

 
 
// подключаем вид modules
 require_once '../../../views/modules/tests/testView.php';

?>

<script>
  document.addEventListener('DOMContentLoaded', function () {
    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    tooltipTriggerList.forEach(function (tooltipTriggerEl) {
      new bootstrap.Tooltip(tooltipTriggerEl);
    });
  });
</script>

<script src="../../../js/testCheckboxes.js"></script>
<script src="../../../js/testSelects1.js"></script>
<script src="../../../js/testInputs8.js"></script>
 
