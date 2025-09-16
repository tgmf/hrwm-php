<?
// testsProc.php
// echo 'testsProc.php'.'<br>';
// https://helpseller.ru/__HR/processing/tests/testsProc.php
header('Content-Type: text/html; charset=utf-8'); 

    // Подключение конфигурации и классов
    $config = require(__DIR__ . '/../../config.php');
    require_once(__DIR__ . '/../../classes/requireClasses.php');
      
	// открываем сессию
	$objSession->startSession();
	// проверям пользователя в сессии 
	$objSession->checkUserInSession($_SESSION['login']);
	 
	$id_user = $_SESSION['id_user'];

    // Передаём соединение с БД в объект objBots
	$objToasts->getObjDatabase($objData);
	$objBots->getObjDatabase($objData);
	// var_dump( $objBots);
	 
    // Передаём objToasts в объект objBots	
	$objBots->getobjToasts($objToasts); 
	
    // Передаём objTGbot 	
	$objBots->getobjTGbot($objTGbot); 
	$objTests->getObjDatabase($objData);

	// СОЗДАТЬ ТЕСТ
	if( $test != '' && $marker_create_test === 'create_test' )
	{
		// echo $test_name.'<br>';
		$objTests -> createTest(
				$id_user,					// пользователя сайта (админ бота)
				'Не связан',					// Active чтобы показать после фильтра
				$test					// имя test 
		);		
	}
	
	// ПРИВЯЗАТЬ ТЕСТ К СЦЕНАРИЮ
	if( $id_test != '' && $marker_connect_test_scenario === 'connect_test_scenario')
	{
		// echo $id_test.'<br>';
		// print_r($id_scenario);

		
 		$objTests -> connectTestToScenarios(
				$id_test,					// id теста 
				$id_scenario,				// id_scenario массив [] в котором лежат id сценариев с которыми нужно связать id_test			
				$id_user					// id_user
		);	
		

			
		
	}

	// РЕДАКТИРОВАТЬ НАЗВАНИЕ И КОММЕНТАРИЙ К ТЕСТУ 
	if( $id_test != '' && $marker_redact_info_test === 'redact_info_test' && $test_name != '')
	{
		//echo 'id_test '.$id_test.'<br>'; 
		//echo 'test_name '.$test_name.'<br>'; 
		//echo 'comment '.$comment.'<br>'; 
		
 		$objTests -> renameTest(
				$id_test,					// id теста 
				$test_name,				// id_scenario массив [] в котором лежат id сценариев с которыми нужно связать id_test			
				$comment					// id_user
		);	
	}		


	// УДАЛИТЬ ТЕСТ
	if( $id_test != '' && $marker_delete_test === 'delete_test' )
	{
		//echo 'id_test '.$id_test.'<br>'; 
		
 		$objTests -> deleteTest(
				$id_test 	// id теста  
		);	
		
		$objTests -> deleteAllStepsForTest(
				$id_test, 	// id теста  
				$id_user 	// id_user    
		);
	}	
	
 
	// ПРОГРЕСС БАР ВКЛЮЧИТЬ ИЛИ ВЫКЛЮЧИТЬ progressToggle.13
	if( $_POST['testProgress'] != '')
	{
 		$objTests -> progressToggle(
				$_POST['testProgress'] 	// progressToggle.13
		);			
	}
 
 
	// УСТАНОВИТЬ ПОРЯДОК ЭЛЕМЕНТОВ В ТЕСТЕ
	if( $id_test != '' && $marker_order_test === 'order_test' )
	{
		echo 'id_test '.$id_test.'<br>'; 
		
 		$objTests -> orderTest(
				$id_test 	// id теста  
		);	
	}	
		
	// УСТАНОВИТЬ ПРОХОДНОЙ БАЛЛ 
	if (isset($_POST['page']) && $_POST['page'] === 'score_test') 
	{
		// УСТАНОВИТЬ ПРОХОДНОЙ БАЛЛ 
		$objTests -> setScoreSystem(
						$id_test, 		// id теста
						$score_config	// score_config
		);

	}
  

	// ОБНОВИТЬ СТАТУСЫ ПО ФИЛЬТРУ VIEW_STATUS_BY_FILTER СТАТУС ДЛЯ ФИЛЬТРА ON ПОКАЗЫВАТЬ, OFF НЕ ПОКАЗЫВАТЬ ПО ID_USER
	if ( $marker_filter_test === 'filter_test'  ) 
	{ 
		// --- ИЗВЛЕКАЕМ ДАННЫЕ ЗДЕСЬ ---
		echo 'id_scenario '.$id_scenario.'<br>';   
	 

		// Вызываем метод, который теперь тоже стал проще
		$objTests->setViewStatusByFilterInTests(
			$id_user,
			$id_scenario
		); 
	}
  
	// редирект на страницу контроллера
	$objTests->redirect($objTests->URLtests);
	
	
	
	
	
?>

