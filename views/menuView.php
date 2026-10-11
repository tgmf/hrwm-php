<?
	// описание сценария: вид меню
	// имя файла: menuView.php

 
// «Сайт» (блог, страницы, настройки) виден только администратору: один выпадающий список перед «Выход»
$isBlogAdmin = isset($_SESSION['rights']) && $_SESSION['rights'] === 'Admin';
$blogMenuNames = $isBlogAdmin ? [['Сайт', 'Блог', 'Страницы сайта', 'Настройки сайта']] : [];
$blogMenuIds = $isBlogAdmin ? [['site', 'blog', 'site_pages', 'site_settings']] : [];
$blogMenuLinks = $isBlogAdmin ? [['#', '/controllers/blog/blogListController.php', '/controllers/site/siteContentListController.php', '/controllers/site/siteSettingsController.php']] : [];

$objView ->  view_universal_menu(
    'on',                         	// Бренд включен
    '',                    			// Текст бренда
    '',                         	// Поиск включен
    '/siteRouter.php?page=scenarios', // Ссылка бренда
    [                               // Массив вкладок
        ['Боты'], 
        ['Сценарии'], 
        [
			'Модули',
			'Аналитика',
			'Геймификация',
            'Рассылки',
			'Расписание'

		],
        ['Подписчики'],
        ['Профиль'],
        ['Настройки'],
        ['Справка'],
        ...$blogMenuNames,
        ['Выход']
    ],
    [                               // Массив ID
        ['bots_connection'], 
        ['scenarios'], 
        ['modules','analytics','gamification','bulk_messages','schedules'],
        ['subscribers'],
        ['profile'],
        ['user_settings'],
        ['help'],
        ...$blogMenuIds,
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
    [                               // Массив ссылок (относительные - работают на любом домене)
        ['/siteRouter.php?page=bots_connection'],
        ['/siteRouter.php?page=scenarios'],
        [
			'#',
            '/controllers/modules/analytics/analyticsTemplatesController.php',
            '/controllers/modules/gamification/gamificationConfigsController.php',
            '/controllers/modules/bulk_messages/bulkMessagesListController.php',
			'/controllers/modules/schedules/schedulesListController.php'

		],
        ['/siteRouter.php?page=subscribers'],
        ['/siteRouter.php?page=profile'],
        ['/siteRouter.php?page=user_settings'],
        ['/siteRouter.php?page=help'],
        ...$blogMenuLinks,
        ['/siteRouter.php?page=logout']
    ],
	
    'navbar navbar-expand-lg navbar-dark bg-success' // Класс навбара
); 
 
 

?>