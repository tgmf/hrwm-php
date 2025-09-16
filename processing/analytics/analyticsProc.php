<?

// analyticsProc.php

// https://helpseller.ru/__HR/processing/analytics/analyticsProc.php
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
	$objAnalytics->getObjDatabase($objData);

	// ОТФИЛЬТРОВАТЬ АНКЕТЫ 	
	if( $SelectDoneFailed != '' || $SelectBots != '' )
	{
		
		//echo 'Селект статуса анкеты: '.$SelectDoneFailed.'<br>'; 
		//echo 'Bot: '.$SelectBots.'<br>';   
		//echo 'id_user: '.$id_user.'<br>';   
		
 		$objAnalytics-> setFiltParam(
			$id_user,
			$SelectBots,	// выбраннный владельцем бот  
			$SelectDoneFailed		// Done Failed
		);
	}



	
	// редирект на страницу контроллера
	 $objAnalytics->redirect($objAnalytics->URLAnalytics); 
	
	
?>

