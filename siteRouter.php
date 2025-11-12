<?php
header('Content-Type: text/html; charset=utf-8');
session_start();

// Проверка авторизации
if (!isset($_SESSION['login'])) {
    header('Location: login.php');
    exit;
}

// подключаем файл конфигурации  
$config = require_once 'config.php'; 
// подгружаем классы
require_once 'classes/requireClasses.php';

 
$id_user = $_SESSION['id_user'];
$login = $_SESSION['login'];
$password = $_SESSION['password'];
$ip = $_SESSION['ip'];
$rights = $_SESSION['rights'];
$id_user_tg = $_SESSION['id_user_tg'];


$objTests->getObjDatabase($objData);
$objScenarios->getObjDatabase($objData);


// Если это POST-запрос — обрабатываем действия
if ($_SERVER['REQUEST_METHOD'] === 'POST') 
{
    $action = isset($_POST['action']) ? $_POST['action'] : '';

	// save_profile сохранить настройки профиля 
    if (isset($_POST['save_profile'])) 
	{
        $first_name_user = $_POST['first_name_user'];
        $last_name_user = $_POST['last_name_user'];
        $email = $_POST['email'];
        $phone = $_POST['phone'];
        $company_name_user = $_POST['company_name_user'];
        $company_field_of_activity = $_POST['company_field_of_activity'];

        // Подключаем обработчик сохранения профиля
        require_once 'processing/profile/profileProc.php';
        exit; // Выходим после обработки POST
    }
	
	// save_user_settings сохранить настройки пользователя 
    if (isset($_POST['save_user_settings'])) 
	{
        $login = $_POST['login'];
        $password = $_POST['password'];
        $id_user_tg = $_POST['id_user_tg'];

        // Подключаем обработчик сохранения пользователя
        require_once 'processing/user/userProc.php';
        exit; // Выходим после обработки POST
    }	
	

	// СОХРАНИТЬ НАСТРОЙКИ НА СТРАНИЦЕ С БОТАМИ 
	// create_bot создать бота 	
    if (isset($_POST['create_bot'])) 
	{
		// для обработчика что нужно создать бот (проверка для if в обработчике, чтобы точно вызывал создать бота) 
		$create_bot = 1;
		
        $bot_name_tg = $_POST['bot_name_tg'];
        $token = $_POST['token'];
        $bot_name_user = $_POST['bot_name_user'];
        $bot_discription = $_POST['bot_discription'];		
		
        // Подключаем обработчик создания бота
        require_once 'processing/bots/botsProc.php';
        exit; // Выходим после обработки POST
    }	
	
	// delete_bot удалить бота 	
    if (isset($_POST['delete_bot'])) 
	{
		// получаем скрытое поле в котором есть id_bot для удаления 
        $id_bot_delete = $_POST['delete_bot_hidden'];	
		// получаем скрытое поле в котором есть bot_name_tg для удаления 
        $delete_bot_name_tg_hidden = $_POST['delete_bot_name_tg_hidden'];	
		
		
        // Подключаем обработчик удалить бота
        require_once 'processing/bots/botsProc.php';
        exit; // Выходим после обработки POST
    }	

	// restore_bot восстановить бот 
    if (isset($_POST['restore_bot'])) 
	{
		// получаем скрытое поле в котором есть id_bot для восстановления
        $id_bot_restore = $_POST['restore_bot_hidden'];	
		// получаем скрытое поле в котором есть bot_name_tg для восстановления 
        $restore_bot_name_tg_hidden = $_POST['restore_bot_name_tg_hidden'];	
		
		
        // Подключаем обработчик восстановить бота
        require_once 'processing/bots/botsDeleteProc.php';
        exit; // Выходим после обработки POST
    }		
	
	// play_bot ПОДКЛЮЧИТЬ бот 
    if (isset($_POST['play_bot'])) 
	{
		// получаем скрытое поле в котором есть id_bot для подключения
        $id_bot_play = $_POST['play_bot_hidden'];	
		// получаем скрытое поле в котором есть bot_name_tg для подключения 
        $play_bot_name_tg_hidden = $_POST['play_bot_name_tg_hidden'];		
		// получаем инпут в котором есть token для отключения 
        $token = $_POST['token'];	
		// получаем timezones_bot
        $timezones_bot = $_POST['timezones_bot'];	
		// echo 'timezones_bot '.$timezones_bot.'<br>';	 
		
		
        // Подключаем обработчик подключения бота
        require_once 'processing/bots/botsProc.php';
        exit; // Выходим после обработки POST
    }	
	
	// stop_bot ОТКЛЮЧИТЬ бот 
    if (isset($_POST['stop_bot'])) 
	{
		// получаем скрытое поле в котором есть id_bot для отключения
        $id_bot_stop = $_POST['stop_bot_hidden'];	
		// получаем скрытое поле в котором есть bot_name_tg для отключения 
        $stop_bot_name_tg_hidden = $_POST['stop_bot_name_tg_hidden'];
		
		
        // Подключаем обработчик отключения бота
        require_once 'processing/bots/botsProc.php';
        exit; // Выходим после обработки POST
    }	

	// refresh_bot ОБНОВИТЬ бот 
    if (isset($_POST['refresh_bot'])) 
	{
		// получаем скрытое поле в котором есть id_bot для отключения
        $id_bot_refresh = $_POST['refresh_bot_hidden'];	
		// получаем скрытое поле в котором есть bot_name_tg для отключения 
        $refresh_bot_name_tg_hidden = $_POST['refresh_bot_name_tg_hidden'];
		
		
		//echo $id_bot_refresh.'<br>';
		//echo $refresh_bot_name_tg_hidden.'<br>';
        // Подключаем обработчик отключения бота
        require_once 'processing/bots/botsProc.php';
        exit; // Выходим после обработки POST
    }	



	// delete_history_tg_user ОЧИСТИТЬ ИСТОРИЮ ВЗАМОДЕЙСТВИЯ ПОЛЬЗОВАТЕЛЯ С БОТОМ 
    if (isset($_POST['delete_history_tg_user'])) 
	{
		// получаем chat_id_delete_history_tg
        $chat_id_delete_history_tg = $_POST['chat_id_delete_history_tg'];
		echo $chat_id_delete_history_tg.'<br>';	 

		// получаем id_bot_delete_history_tg_user
        $id_bot_delete_history_tg_user = $_POST['id_bot_delete_history_tg_user'];
		echo $id_bot_delete_history_tg_user.'<br>';			
		 
        // Подключаем обработчик отключения бота
        require_once 'processing/subscribers/subscribersProc.php';
        exit; // Выходим после обработки POST
    }	



	// lock_tg_user блокировать разблокировать пользователя  
    if (isset($_POST['lock_tg_user'])) 
	{
		// получаем chat_id_lock_tg_user
        $chat_id_lock_tg_user = $_POST['chat_id_lock_tg_user'];
		//echo $chat_id_lock_tg_user.'<br>';	 

		// получаем id_bot_lock_tg_user
        $id_bot_lock_tg_user = $_POST['id_bot_lock_tg_user'];
		//echo $id_bot_lock_tg_user.'<br>';			
		 
        // Подключаем обработчик отключения бота
        require_once 'processing/subscribers/subscribersProc.php';
        exit; // Выходим после обработки POST
    }		


	// filt_subscribes выбрать бота в списке кандидатов подписчиков 
    if (isset($_POST['filt_subscribes'])) 
	{
		// получаем id_bot_filt_subscribes
        $id_bot_filt_subscribes = $_POST['select_filt_subscribes'];
		//echo $id_bot_filt_subscribes.'<br>';	 
		
		 
        // Подключаем обработчик отключения бота
        require_once 'processing/subscribers/subscribersProc.php';
        exit; // Выходим после обработки POST
    }		

	// search_subscribes найти кандидата в списке подписчиков ботов 
    if (isset($_POST['search_subscribes'])) 
	{
		// получаем search_subscribes
        // $select_filt_subscribes = $_POST['select_filt_subscribes'];
		// echo $select_filt_subscribes.'<br>';	 
		
		 
        // Подключаем обработчик отключения бота
        require_once 'processing/subscribers/subscribersProc.php';
        exit; // Выходим после обработки POST
    }

	// create_segment создать сегммент из выбранных подписчиков 
    if (isset($_POST['create_segment'])) 
	{
		// получаем search_subscribes
        // $select_filt_subscribes = $_POST['select_filt_subscribes'];
		// echo $select_filt_subscribes.'<br>';	 
		
		 
        // Подключаем обработчик отключения бота
        require_once 'processing/subscribers/subscribersProc.php';
        exit; // Выходим после обработки POST
    }
	

	// create_scenario создать сценарий
    if (isset($_POST['create_scenario'])) 
	{
		// получаем  имя сценария scenario_name
        $scenario_name = $_POST['scenario_name'];
		// echo $scenario_name.'<br>';	 
		
		 
        // Подключаем обработчик отключения бота
        require_once 'processing/scenarios/scenariosProc.php';
        exit; // Выходим после обработки POST
    }	

	// create_test создать тест
    if (isset($_POST['create_test'])) 
	{
		// маркируем 
		$marker_create_test = 'create_test';
		
		// получаем  имя теста test_name
        $test = $_POST['test_name'];
		
		echo $test.'<br>';	 
		
		 
        // Подключаем обработчик отключения бота
        require_once 'processing/tests/testsProc.php';
        exit; // Выходим после обработки POST
    }	
 

	// connect_test_scenario связать тест со сценариями
    if (isset($_POST['connect_test_scenario'])) 
	{
		// маркируем 
		$marker_connect_test_scenario = 'connect_test_scenario';
		//echo 'connect_test_scenario<br>';	 
		
		// получаем  id_test
        $id_test = $_POST['id_test'];
		
		// получаем id сценариев для связки 
        $id_scenario = $_POST['id_scenario'];
		//echo 'id_test '.$id_test.'<br>';	 
		//print_r($id_scenario);	 
		
		 
        // Подключаем обработчик отключения бота
        require_once 'processing/tests/testsProc.php';
        exit; // Выходим после обработки POST
    }	

	// connect_bot связать сценарий с ботом 
    if (isset($_POST['connect_bot'])) 
	{
		//echo 'connect_bot<br>';	 
		// получаем  choice_bot
        $choice_bot = $_POST['choice_bot'];
		// получаем id сценариев для связки 
        $id_scenario = $_POST['id_scenario'];
		//echo 'choice_bot '.$choice_bot.'<br>';	
		//echo 'id_scenario '.$id_scenario.'<br>';
		
		 
        // Подключаем обработчик отключения бота
        require_once 'processing/scenarios/scenariosProc.php';
        exit; // Выходим после обработки POST
    }	 
	
	// settings_scenario Настройки сценария
    if (isset($_POST['settings_scenario'])) 
	{
		// маркируем 
		$marker_settings_scenario = 'settings_scenario';
		//echo 'settings_scenario<br>';	 
		// получаем id_scenario
        $id_scenario = $_POST['id_scenario'];
		// получаем group_chat_id
        $group_chat_id = $_POST['group_chat_id'];
		// получаем chat_ids
        $chat_ids = $_POST['chat_ids'];
        // получаем google_credentials
        $google_credentials = $_POST['google_credentials'];
        // получаем google_location
        $google_location = $_POST['google_location'];
        // получаем save_all_steps_to_history (checkbox returns 1 if checked, null if unchecked)
        $save_all_steps_to_history = isset($_POST['save_all_steps_to_history']) ? 1 : 0;

        // Подключаем обработчик отключения бота
        require_once 'processing/scenarios/scenariosProc.php';
        exit; // Выходим после обработки POST
    }	 
	





	// redact_info_scenario редактировать имя и комментарий сценария  
    if (isset($_POST['redact_info_scenario'])) 
	{
		//echo 'redact_info_scenario<br>';	

		// получаем id сценария		
        $id_scenario = $_POST['id_scenario']; 
		//echo 'id_scenario '.$id_scenario.'<br>';
		
		// получаем  scenario_name
        $scenario_name = $_POST['scenario_name'];
		//echo 'scenario_name '.$scenario_name.'<br>';
		
		// получаем  comment
        $comment = $_POST['comment'];
		//echo 'comment '.$comment.'<br>';
		
		 
        // Подключаем обработчик отключения бота
        require_once 'processing/scenarios/scenariosProc.php';
        exit; // Выходим после обработки POST
    }	

	// clone_scenario Клонировать сценарий
    if (isset($_POST['clone_scenario'])) 
	{

		$marker = 'clone_scenario';
		// echo 'clone_scenario<br>';	
        $id_scenario = $_POST['id_scenario']; 
		
		// echo 'id_scenario '.$id_scenario.'<br>'; 
		 
        // Подключаем обработчик отключения бота
        require_once 'processing/scenarios/scenariosProc.php';
        exit; // Выходим после обработки POST
    }	
	 

	// delete_scenario удалить сценарий  
    if (isset($_POST['delete_scenario'])) 
	{
		//echo 'delete_scenario<br>';	

		// получаем id сценария		
        $id_scenario = $_POST['id_scenario']; 
		$marker = 'delete_scenario';
		
		// echo 'Удаление сценария еще не работает! <br>'; 
		// echo 'id_scenario '.$id_scenario.'<br>'; 
		 
        // Подключаем обработчик отключения бота
        require_once 'processing/scenarios/scenariosProc.php';
        exit; // Выходим после обработки POST
    }	



	// redact_info_test редактировать имя и комментарий теста   
    if (isset($_POST['redact_info_test'])) 
	{ 
		$marker_redact_info_test = 'redact_info_test';
		//echo 'redact_info_test<br>';	

		// получаем id сценария		
        $id_test = $_POST['id_test']; 
        $test_name = $_POST['test_name']; 
        $comment = $_POST['comment']; 
		$marker = 'redact_info_test';
		
		// echo 'id_test '.$id_test.'<br>'; 
		// echo 'test_name '.$test_name.'<br>'; 
		// echo 'comment '.$comment.'<br>'; 
		
		 
        // Подключаем обработчик отключения бота
        require_once 'processing/tests/testsProc.php';
        exit; // Выходим после обработки POST
    }	

	// delete_test удалить тест   
    if (isset($_POST['delete_test'])) 
	{ 
		$marker_delete_test = 'delete_test';
		//echo 'delete_test<br>';	

		// получаем id сценария		
        $id_test = $_POST['id_test'];  
		
		// echo 'id_test '.$id_test.'<br>';  
		
		 
        // Подключаем обработчик отключения бота
        require_once 'processing/tests/testsProc.php';
        exit; // Выходим после обработки POST
    }


	// order_test удалить тест   
    if (isset($_POST['order_test'])) 
	{ 
		$marker_order_test = 'order_test';
		//echo 'order_test<br>';	

		// получаем id сценария		
        $id_test = $_POST['id_test'];  
		
		// echo 'id_test '.$id_test.'<br>';  
		
		 
        // Подключаем обработчик отключения бота
        require_once 'processing/tests/testsProc.php';
        exit; // Выходим после обработки POST
    }


	// score_test установить проходной балл
    if (isset($_POST['score_test'])) 
	{ 
		$score_config = isset($_POST['score_config']) ? $_POST['score_config'] : [];
		$id_test = isset($_POST['id_test']) ? $_POST['id_test'] : null;

		//echo "<pre>";
		//print_r($score_config);
		//echo "</pre>";

		if (!$id_test || !isset($score_config[$id_test])) 
		{
			echo "Ошибка: ID теста не найден или не передана конфигурация.";
			exit;
		}

        // Подключаем обработчик отключения бота
        require_once 'processing/tests/testsProc.php';
        exit; // Выходим после обработки POST
    }
	

    // filter_test установить view_status_by_filter
    if (isset($_POST['action']) && $_POST['action'] === 'filter_test') { // <<< ИЗМЕНЕНА ПРОВЕРКА
	
		$marker_filter_test = 'filter_test';
        $id_scenario = isset($_POST['id_scenario']) ? $_POST['id_scenario'] : null; 

		// echo 'id_scenario '.$id_scenario.'<br>';   

        require_once 'processing/tests/testsProc.php';
        exit;
    }

	// filt_ankets отфильтровать анкеты в разделе аналитика
    if (isset($_POST['filt_ankets'])) 
	{ 
		$SelectDoneFailed = isset($_POST['SelectDoneFailed']) ? $_POST['SelectDoneFailed'] : [];
		//$id_test = isset($_POST['id_test']) ? $_POST['id_test'] : null;
		//echo 'Селект статуса анкеты: '.$SelectDoneFailed.'<br>';   

		$SelectBots = isset($_POST['SelectBots']) ? $_POST['SelectBots'] : [];
		//$id_test = isset($_POST['id_test']) ? $_POST['id_test'] : null;
		//echo 'Bot: '.$SelectBots.'<br>';  

		//echo "<pre>";
		//print_r($score_config);
		//echo "</pre>";

/* 		if (!$id_test || !isset($score_config[$id_test])) 
		{
			echo "Ошибка: ID теста не найден или не передана конфигурация.";
			exit;
		} */

        // Подключаем обработчик отключения бота
        require_once 'processing/analytics/analyticsProc.php';
        exit; // Выходим после обработки POST
    }





    // Если действие неизвестное
    echo 'Неизвестное действие';
    exit;
} 





// Если это GET-запрос — обрабатываем страницу
$page = isset($_GET['page']) ? $_GET['page'] : 'logout';

switch ($page) {
	
	// basket_delete_bots контроллер страницы удаленных ботов (КОРЗИНА)
    case 'basket_delete_bots':
        header('Location: controllers/bots/botsDeleteController.php');
        break;
	 
	// basket_delete_bots контроллер страницы удаленных ботов (КОРЗИНА)
    case 'work_bots':
        header('Location: controllers/bots/botsController.php');
        break;
		
	// botsController контроллер страницы настроек подключения ботов 
    case 'bots_connection':
        header('Location: controllers/bots/botsController.php');
        break;
		  
	// profileController контроллер страницы настроек profile пользователя
    case 'profile':
        header('Location: controllers/profile/profileController.php');
        break; 
		
	// userController 
    case 'user_settings':
        header('Location: controllers/user/userController.php');
        break;
 
	// scenariosController 
    case 'scenarios':
        header('Location: controllers/scenarios/scenariosController.php');
        break;

	// logout 
    case 'logout':
        session_destroy();
        header('Location: processing/out.php');
        break;
		
	// subscribers	
    case 'subscribers':
        header('Location: controllers/subscribers/subscribersController.php');
        break;	
		
	// analytics	
    case 'analytics':
        header('Location: controllers/analytics/analyticsController.php');
        break;		

	// modules	
    case 'modules':
        header('Location: controllers/modules/modulesController.php');
        break;	

	// tests	
    case 'tests':
        header('Location: controllers/modules/tests/testsController.php');
        break;			

	// schedules	
    case 'schedules':
        header('Location: controllers/modules/schedules/schedulesController.php');
        break;	
		
 	// redact_test	
    case 'redact_test':
		// получим id активного выбранного теста 
		$id_test = $_GET['id_test'];
		// сохраним активно выбранный тест в таблице tests в поле choice_status
		$objTests->setActiveTestInTests(
			$id_test, 
			$id_user
		);
		
		
		//$_SESSION['id_test'] = $_GET['id_test'];
        header('Location: controllers/modules/tests/testController.php');
        break;	

	// redact_scenario	
    case 'redact_scenario':
		// получим id активного выбранного сценария 
		$id_scenario = $_GET['id_scenario'];
$_SESSION['id_scenario'] = $_GET['id_scenario'] ;
		// сохраним активно выбранный сценарий в таблице scenarios в поле choice_status
		$objScenarios->setActiveScenarioInScenarios(
			$id_scenario, 
			$id_user
		);
		
		
		
        header('Location: controllers/scenarios/scenarioController.php');
        break;	
 
	// history_tg_user	история взаимодействий с пользователем ТГ
    case 'history_tg_user':
		$_SESSION['chat_id_history_tg_user'] = $_GET['chat_id_history_tg_user'];
		$_SESSION['id_bot_history_tg_user'] = $_GET['id_bot_history_tg_user'];
        header('Location: controllers/history/historyController.php');
        break;	
		
    default:
        header('Location: 404.php');
        break;
		
 		 
}
exit;
?>
