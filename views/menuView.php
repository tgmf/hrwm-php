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
        [$config['baseDomain'] . '/siteRouter.php?page=bots_connection'],
        [$config['baseDomain'] . '/siteRouter.php?page=scenarios'],
        [
			'#',
            $config['baseDomain'] . '/controllers/modules/analytics/analyticsTemplatesController.php',
            $config['baseDomain'] . '/controllers/modules/bulk_messages/bulkMessagesListController.php',
			$config['baseDomain'] . '/controllers/modules/schedules/schedulesListController.php'

		],
        [$config['baseDomain'] . '/siteRouter.php?page=subscribers'],
        [$config['baseDomain'] . '/siteRouter.php?page=profile'],
        [$config['baseDomain'] . '/siteRouter.php?page=user_settings'],
        [$config['baseDomain'] . '/siteRouter.php?page=logout']
    ],
	
    'navbar navbar-expand-lg navbar-dark bg-success' // Класс навбара
); 
 
 

?>