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
			// 'Тесты',
            'Рассылки',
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
        ['https://tgbot.tech/siteRouter.php?page=bots_connection'], 
        ['https://tgbot.tech/siteRouter.php?page=scenarios'], 
        [
			'#',
			// 'https://tgbot.tech/siteRouter.php?page=tests',
            'https://tgbot.tech/controllers/modules/bulk_messages/bulkMessagesListController.php',
			'https://tgbot.tech/controllers/modules/schedules/schedulesListController.php'
		
		], 
        ['https://tgbot.tech/siteRouter.php?page=subscribers'],
        ['https://tgbot.tech/siteRouter.php?page=analytics'],
        ['https://tgbot.tech/siteRouter.php?page=profile'],
        ['https://tgbot.tech/siteRouter.php?page=user_settings'],
        ['https://tgbot.tech/siteRouter.php?page=logout']
    ],
	
    'navbar navbar-expand-lg navbar-dark bg-success' // Класс навбара
); 
 
 

?>