<?
	// описание сценария: вид меню
	// имя файла: menuView.php

 
$objView ->  view_universal_menu(
    'on',                         	// Бренд включен
    '',                    			// Текст бренда
    '',                         	// Поиск включен
    '/',                            // Ссылка бренда
    [                               // Массив вкладок
        ['Боты'], 
        ['Сценарии'], 
        [
			'Модули',
			'Тесты',
			'Расписание'
		
		], 
        ['Подписчики'],
        ['Аналитика'],
        ['Профиль'],
        ['Настройки'],
        ['Выход']
    ],
    [                               // Массив ID
        ['bots_connection'], 
        ['scenarios'], 
        ['schedule','',''],  
        ['subscribers'], 
        ['analytics'], 
        ['profile'],
        ['user_settings'],
        ['exit']
    ],
    [                               // Массив классов
        '', 
        '', 
        '', '', '',
        '', 
        '',
        '', 
        '', 
        ''
    ],
    [                               // Массив ссылок
        ['https://helpseller.ru/__HR/siteRouter.php?page=bots_connection'], 
        ['https://helpseller.ru/__HR/siteRouter.php?page=scenarios'], 
        [
			'#',
			'https://helpseller.ru/__HR/siteRouter.php?page=tests',
			'https://helpseller.ru/__HR/controllers/modules/schedules/schedulesListController.php'
		
		], 
        ['https://helpseller.ru/__HR/siteRouter.php?page=subscribers'],
        ['https://helpseller.ru/__HR/siteRouter.php?page=analytics'],
        ['https://helpseller.ru/__HR/siteRouter.php?page=profile'],
        ['https://helpseller.ru/__HR/siteRouter.php?page=user_settings'],
        ['https://helpseller.ru/__HR/siteRouter.php?page=logout']
    ],
	
    'navbar navbar-expand-lg navbar-dark bg-success' // Класс навбара
); 
 
 

?>