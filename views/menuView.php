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
			'Аналитика',
            'Рассылки',
			'Расписание'
		
		], 
        ['Подписчики'],
        ['Профиль'],
        ['Настройки'],
        ['Выход']
    ],
    [                               // Массив ID
        ['bots_connection'], 
        ['scenarios'], 
        ['modules','analytics','bulk_messages','schedules'],  
        ['subscribers'],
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
            'https://tgbot.tech/controllers/modules/analytics/analyticsTemplatesController.php',
            'https://tgbot.tech/controllers/modules/bulk_messages/bulkMessagesListController.php',
			'https://tgbot.tech/controllers/modules/schedules/schedulesListController.php'
		
		], 
        ['https://tgbot.tech/siteRouter.php?page=subscribers'],
        ['https://tgbot.tech/siteRouter.php?page=profile'],
        ['https://tgbot.tech/siteRouter.php?page=user_settings'],
        ['https://tgbot.tech/siteRouter.php?page=logout']
    ],
	
    'navbar navbar-expand-lg navbar-dark bg-success' // Класс навбара
); 
 
 

?>