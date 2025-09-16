<?
/*
	analyticsButtonView.php
	вид кнопок страницы аналитики 
	
	
	
*/


	// кнопки внизу экрана для создания бота 
$objView->view_modal_buttons(
    ['Отфильтровать'],        // Текст на кнопках
    ['success'],              // Цвета кнопок
    ['modalFilter'] // ID модальных окон
);
 
$ids = ['modalFilter', 'modalSearch', 'modalCreateSegment'];
$titles = ['Отфильтровать кандидатов по условиям', 'Найти кандидата', 'Создать сегмент из выбранных кандидатов'];


/*
	селект
	для фильтрации ботов пользователя


*/ 

$SelectBots = $objView-> ViewSelect(
		'filt_ankets',						//
		'SelectBots', 						//
		$MassBots, 			//
		[],	//
		$selected, 			//
		'Выберите бота'				//
);




/*
	селект
	для фильтрации анкет по статусу Прошел и Провалил Done and Failed


*/ 

$opinionsArray = [
    [
        'id' => 'Done',
        'Opinion' => 'Прошел'
    ],
    [
        'id' => 'Failed',
        'Opinion' => 'Провалил'
    ]
];

$SelectDoneFailed = $objView-> ViewUniversalSelect(
		'filt_ankets',		//
		'SelectDoneFailed', //
		$opinionsArray, 	//
		$selected, 			//
		'Выберите статус прохождения анкеты',				//				
		'col-12'     		// Количество колонок, по умолчанию 12 (вся ширина)
);




 

// создаем финальную переменную contentCreateBot

$contents = [$SelectBots.$SelectDoneFailed];

$buttons = [
    $objView->btn_into_modal('Отфильтровать', 'submit', 'success', 'filt_ankets', 'filt_ankets', '../../siteRouter.php?page=filt_ankets', 'filt_ankets'),
];

$objView->view_modal_windows($ids, $titles, $contents, $buttons);
