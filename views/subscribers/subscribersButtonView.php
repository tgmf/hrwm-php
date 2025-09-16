<?

// subscribersButtonView.php
// футер 

	// кнопки внизу экрана для создания бота 
$objView->view_modal_buttons(
    ['Отфильтровать', 'Найти', 'Создать сегмент'],        // Текст на кнопках
    ['success', 'success', 'success'],              // Цвета кнопок
    ['modalFilter', 'modalSearch', 'modalCreateSegment'] // ID модальных окон
);
 
$ids = ['modalFilter', 'modalSearch', 'modalCreateSegment'];
$titles = ['Отфильтровать кандидатов по условиям', 'Найти кандидата', 'Создать сегмент из выбранных кандидатов'];

// селекст с ботами для фильтрации списка кандидатов 
$FilterSelect = $objView->ViewSelect(
		'filt_subscribes',				//
		'select_filt_subscribes', 		//
		$AllGetBots, 					//
		$AllIdUserSubscribers,			//
		$selected,						// 
		'Выберите бота'					// label
);

	
// создаем инпуты и возвращаем их как переменные 
// имя бота в ТГ
/* $bot_name_tg = $objView-> viewInput(
    'bot_name_tg',      // ID элемента
    12,           	// Сколько колонок Bootstrap будет занимать контейнер
    0,        // Сколько колонок пропустить слева (отступ)
    'required',      // Атрибут required (обязательно к заполнению или нет)
    'Имя бота',         // Название над полем (Label)
    'Напишите имя бота в ТГ',         // Маленький текст под полем (описание)
    'Например, @HR_IntellectDialog_bot',   // Подсказка внутри поля
    $position,      // Позиционирование (например, text-center)
    $class,         // Дополнительные классы для input
    $disabled,      // Атрибут disabled (отключено или нет)
    $value,         // Значение input
    'text',          // Тип поля (text, password, email и т.д.)
    'text-muted',          // Класс для описания (например, text-muted)
    'return',		// Режим работы: 'view' (показать) или 'return' (вернуть строку)
    'formCreate',          // Название формы (атрибут form)
    'bot_name_tg',          // Название поля (атрибут name)
    50      // Максимальная длина ввода
); */
 

// создаем финальную переменную contentCreateBot

$contents = [$FilterSelect, '', ''];

$buttons = [
    $objView->btn_into_modal('Отфильтровать', 'submit', 'success', 'filt_subscribes', 'filt_subscribes', '../../siteRouter.php?page=filt_subscribes', 'filt_subscribes'),
    $objView->btn_into_modal('Найти', 'submit', 'success', 'search_subscribes', 'search_subscribes', '../../siteRouter.php?page=search_subscribes', 'search_subscribes'),
    $objView->btn_into_modal('Создать сегмент', 'submit', 'success', 'create_segment', 'create_segment', '../../siteRouter.php?page=create_segment', 'create_segment')
];

$objView->view_modal_windows($ids, $titles, $contents, $buttons);
