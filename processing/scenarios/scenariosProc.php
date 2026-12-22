<?php
// /processing/scenarios/scenariosProc.php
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
$objScenarios->getObjDatabase($objData);

// СОЗДАТЬ СЦЕНАРИЙ	
if( $scenario_name != ''  and $id_scenario == ''  and  $choice_bot == '' )
{
	//echo $scenario_name.'<br>';
	
	$objScenarios->createScenario(
		$id_user,					// пользователя сайта (админ бота)
		'Не связан',					// Active чтобы показать после фильтра
		$scenario_name				// имя сценария
	);

	// положить новый сценарий в открытую вкладку (moveScenarioToTab проверяет, что вкладка своя)
	if (!empty($create_id_tab)) {
		$objScenarios->moveScenarioToTab($id_user, $objData->lastInsertId(), $create_id_tab);
	}
}

// СВЯЗАТЬ СЦЕНАРИЙ С БОТОМ 
if( $choice_bot != '' and $id_scenario != '' )
{

	// echo 'choice_bot '.$choice_bot.'<br>';	
	// echo 'id_scenario '.$id_scenario.'<br>';
	
	// связать сценарий с ботом 
	$objScenarios->linkScenariotoBot(
		$choice_bot,		// id_bot
		$id_scenario	// id_scenario
	);
	
	// update analytics index if scenario is linked to a bot
	if ($choice_bot != '' && $id_scenario != '') {
		$objAnalyticsModule->getObjDatabase($objData);
		$objAnalyticsModule->rebuildIndexForScenario((int)$id_scenario);
		$objGamificationModule->getObjDatabase($objData);
		$objGamificationModule->rebuildIndexForScenario((int)$id_scenario);
	}
}	

// НАСТРОЙКИ СЦЕНАРИЯ
if( $id_scenario != '' && $marker_settings_scenario == 'settings_scenario' )
{
	// Collect all settings from POST
    $settings = [];
	// System settings (known fields)
	$settings['administrators'] = $administrators;
	$settings['destinations'] = $destinations;
    $settings['google_credentials'] = $google_credentials;
    $settings['google_location'] = $google_location;
    $settings['save_all_steps_to_history'] = $save_all_steps_to_history;
    $settings['forward_user_messages'] = $forward_user_messages;
    $settings['forward_user_messages_destinations'] = $forward_user_messages_destinations;

	// Custom variable settings (dynamic fields)
	$var_meta = [];
	foreach ($custom_scenario_keys as $index => $key) {
		$key = trim($key);
		if (!empty($key) && isset($custom_scenario_values[$index])) {
			$settings[$key] = $custom_scenario_values[$index];
			$var_meta[$key] = [
				'comment' => isset($custom_scenario_comments[$index]) ? trim($custom_scenario_comments[$index]) : '',
				'hide_from_list' => isset($custom_scenario_hide_from_list[$index]),
			];
		}
	}
	$settings['_var_meta'] = $var_meta;

    // Save all settings to JSON
    $objScenarios->setSettings($id_scenario, $settings);
}

// ОТРЕДАКТИРОВАТЬ ИМЯ И КОММЕНТ СЦЕНАРИЯ 
if( $scenario_name != '' and $id_scenario != '' )
{
	// связать сценарий с ботом 
	$objScenarios->redactNameCommentScenario(
		$scenario_name,			// scenario_name
		$id_scenario,			// id_scenario
		$comment				// comment
	);		
}	

//  КЛОНИРОВАТЬ СЦЕНАРИЙ 
if( $marker == 'clone_scenario' and $id_scenario != '' )
{
	$objScenarios->cloneScenario(
		$id_user,	//  id_user
		'Не связан',	 
		$id_scenario			// id_scenario 
	);	
}

//  УДАЛИТЬ СЦЕНАРИЙ  
if( $marker == 'delete_scenario' and $id_scenario != '' )
{
	// удалить сценарий 
	$objScenarios->deleteScenario(
		$id_scenario	//  id сценария	 
	);	
	// TODO: еще здесь нужно удалить связь сценария с модулями, потому что они все еще привязаны остаются  
}
// редирект на страницу контроллера
$objScenarios->redirectToScenarios();