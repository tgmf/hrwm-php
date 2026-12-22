<?php

// scenariosButtonsView.php
// футер 

// СОЗДАТЬ СЦЕНАРИЙ 

// Инициализация переменных для viewInput
$position = '';
$class = '';
$disabled = '';
$value = '';

// создать кнопки модальные 
$objView->view_modal_buttons(
    ['Создать'],        // Текст на кнопках
    ['success'],        // Цвета кнопок
    ['modalCreate'] 	// ID модальных окон
);

// id модальных окон 
$ids = ['modalCreate'];

// заголовки внутри модальных окон 
$titles = ['Создать сценарий'];
	
// имя сценария
$scenario_name = $objView-> viewInput(
    'scenario_name',      	// ID элемента
    true,
    12,           			// Сколько колонок Bootstrap будет занимать контейнер
    0,        				// Сколько колонок пропустить слева (отступ)
    'required',      		// Атрибут required (обязательно к заполнению или нет)
    'Имя сценария',     	// Название над полем (Label)
    'Напишите название сценария',         // Маленький текст под полем (описание)
    '',   					// Подсказка внутри поля
    $position,      		// Позиционирование (например, text-center)
    $class,        			// Дополнительные классы для input
    $disabled,      		// Атрибут disabled (отключено или нет)
    $value,         		// Значение input
    'text',          		// Тип поля (text, password, email и т.д.)
    'text-muted',           // Класс для описания (например, text-muted)
    'return',				// Режим работы: 'view' (показать) или 'return' (вернуть строку)
    'formCreate',           // Название формы (атрибут form)
    'scenario_name',    	// Название поля (атрибут name)
    100      				// Максимальная длина ввода
);

// контент внутри диалоговых окон 
// открытая вкладка: заполняется скриптом вкладок в viewScenariosTable
$contents = [$scenario_name . '<input type="hidden" name="id_tab" form="formCreate" id="create-scenario-tab" value="">'];

// кнопки внутри модальных окон 
$buttons = [
				$objView->btn_into_modal(
						'Создать', 
						'submit', 
						'outline-success', 
						'formCreate', 
						'create_scenario', 
						'../../siteRouter.php?page=create_scenario', 
						'formCreate'
				)
			];

// построить панель с кнопками и диалоговыми окнами 			
$objView->view_modal_windows($ids, $titles, $contents, $buttons);
