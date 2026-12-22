<?php
	// описание сценария: вид меню
	// имя файла: menuView.php

 
// «Сайт» (блог, страницы, настройки) виден только администратору: один выпадающий список в начале меню, перед «Боты»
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
        ...$blogMenuNames,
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
        ['Выход']
    ],
    [                               // Массив ID
        ...$blogMenuIds,
        ['bots_connection'], 
        ['scenarios'], 
        ['modules','analytics','gamification','bulk_messages','schedules'],
        ['subscribers'],
        ['profile'],
        ['user_settings'],
        ['help'],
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
        ...$blogMenuLinks,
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
        ['/siteRouter.php?page=logout']
    ],
	
    'navbar navbar-expand-lg navbar-dark bg-success sticky-top admin-header' // Класс навбара (шапка прилипает при прокрутке)
);

// Высота прилипшей шапки -> --admin-header-h: по ней отступают другие липкие элементы (вкладки сценариев,
// панели справки и расписания) и прокрутка к якорям. Меняется при раскрытии меню на мобильном.
echo '
<style>
	:root { --admin-header-h: 56px; }
	html { scroll-padding-top: var(--admin-header-h); }
	/* раскрытое мобильное меню длиннее экрана прокручивается внутри шапки */
	@media (max-width: 991.98px) {
		.admin-header .navbar-collapse { max-height: calc(100vh - 56px); overflow-y: auto; }
	}
</style>
<script>
	(function() {
		const header = document.querySelector(".admin-header");
		const update = () => document.documentElement.style.setProperty("--admin-header-h", header.offsetHeight + "px");
		update();
		new ResizeObserver(update).observe(header);
	})();
</script>';
 
 

?>