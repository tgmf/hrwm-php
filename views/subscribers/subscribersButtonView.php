<?
// subscribersButtonView.php
// Инициализация переменных (если не определены в контроллере)
if (!isset($AllIdUserSubscribers)) {
    $AllIdUserSubscribers = [];
}
if (!isset($selected)) {
    $selected = '';
}
	// кнопки внизу экрана для создания бота 
$objView->view_modal_buttons(
    ['Отфильтровать', 'Очистить фильтр', 'Найти', 'Создать сегмент'],        // Текст на кнопках
    ['success', 'warning', 'success', 'success'],              // Цвета кнопок
    ['modalFilter', 'modalClearFilter', 'modalSearch', 'modalCreateSegment'] // ID модальных окон
);
 
$ids = ['modalFilter', 'modalClearFilter', 'modalSearch', 'modalCreateSegment'];
$titles = ['Отфильтровать кандидатов по условиям', 'Очистить фильтр', 'Найти кандидата', 'Создать сегмент из выбранных кандидатов'];

$selected = isset($_SESSION['subscribers_filter']['id_bot']) 
	? $_SESSION['subscribers_filter']['id_bot'] 
	: '';

// селекст с ботами для фильтрации списка кандидатов 
$FilterSelect = $objView->ViewSelect(
		'filt_subscribes',				//
		'select_filt_subscribes', 		//
		$AllGetBots, 					//
		$AllIdUserSubscribers,			//
		$selected,						// 
		'Выберите бота'					// label
);

// создаем финальную переменную contentCreateBot

$contents = [$FilterSelect, '', ''];

$buttons = [
    $objView->btn_into_modal('Отфильтровать', 'submit', 'success', 'filt_subscribes', 'filt_subscribes', '../../siteRouter.php?page=filt_subscribes', 'filt_subscribes'),
    $objView->btn_into_modal('Очистить фильтр', 'submit', 'warning', 'clear_filter', 'clear_filter', '../../siteRouter.php?page=clear_filter', 'clear_filter'),
    $objView->btn_into_modal('Найти', 'submit', 'success', 'search_subscribes', 'search_subscribes', '../../siteRouter.php?page=search_subscribes', 'search_subscribes'),
    $objView->btn_into_modal('Создать сегмент', 'submit', 'success', 'create_segment', 'create_segment', '../../siteRouter.php?page=create_segment', 'create_segment')
];

$objView->view_modal_windows($ids, $titles, $contents, $buttons);