<?php
	// описание сценария: вид меню
	// имя файла: menuView.php

 
// Пункты по разрешениям: [названия, id, ссылки]; несколько названий — выпадающий список, первое — его заголовок
$menu = [];

// «Платформа» (аккаунты клиентов, блог и публичный сайт) видна только администратору платформы
if ($objAccess->isPlatformAdmin()) {
	$menu[] = [
		['Платформа', 'Аккаунты', 'Блог', 'Страницы сайта', 'Настройки сайта'],
		['platform', 'accounts', 'blog', 'site_pages', 'site_settings'],
		['#', '/controllers/account/accountsController.php', '/controllers/blog/blogListController.php', '/controllers/site/siteContentListController.php', '/controllers/site/siteSettingsController.php'],
	];
}
if ($objAccess->can('bots')) $menu[] = [['Боты'], ['bots_connection'], ['/siteRouter.php?page=bots_connection']];
if ($objAccess->can('scenarios')) $menu[] = [['Сценарии'], ['scenarios'], ['/siteRouter.php?page=scenarios']];

$menu_modules = [['Модули'], ['modules'], ['#']];
foreach ([
	['reports', 'Аналитика', 'analytics', '/controllers/modules/analytics/analyticsTemplatesController.php'],
	['reports', 'Геймификация', 'gamification', '/controllers/modules/gamification/gamificationConfigsController.php'],
	['bulk', 'Рассылки', 'bulk_messages', '/controllers/modules/bulk_messages/bulkMessagesListController.php'],
	['schedules', 'Расписание', 'schedules', '/controllers/modules/schedules/schedulesListController.php'],
] as [$menu_capability, $menu_name, $menu_id, $menu_href]) {
	if (!$objAccess->can($menu_capability)) continue;
	$menu_modules[0][] = $menu_name;
	$menu_modules[1][] = $menu_id;
	$menu_modules[2][] = $menu_href;
}
if (count($menu_modules[0]) > 1) $menu[] = $menu_modules;

if ($objAccess->can('candidates')) $menu[] = [['Подписчики'], ['subscribers'], ['/siteRouter.php?page=subscribers']];
if ($objAccess->isOwner()) $menu[] = [['Участники'], ['members'], ['/controllers/account/membersController.php']];
$menu[] = [['Профиль'], ['profile'], ['/siteRouter.php?page=profile']];
$menu[] = [['Настройки'], ['user_settings'], ['/siteRouter.php?page=user_settings']];
$menu[] = [['Справка'], ['help'], ['/siteRouter.php?page=help']];
$menu[] = [['Выход'], ['exit'], ['/siteRouter.php?page=logout']];

$objView ->  view_universal_menu(
    'on',                         	// Бренд включен
    '',                    			// Текст бренда
    '',                         	// Поиск включен
    $objAccess->homeUrl(),          // Ссылка бренда
    array_column($menu, 0),         // Массив вкладок
    array_column($menu, 1),         // Массив ID
    array_fill(0, count($menu), ''), // Массив классов
    array_column($menu, 2),         // Массив ссылок (относительные - работают на любом домене)
    'navbar navbar-expand-lg navbar-dark bg-success sticky-top admin-header' // Класс навбара (шапка прилипает при прокрутке)
);

// В каком аккаунте человек сейчас: администратор в чужом аккаунте или участник нескольких аккаунтов
$menu_accounts = $objAccess->isAdminVisit() ? [] : $objAccess->accounts();
if ($objAccess->isAdminVisit()) {
	echo '
<form method="POST" action="/processing/account/accountProc.php" class="alert alert-warning rounded-0 mb-0 py-1 text-center">
	Вы вошли как администратор в аккаунт <strong>' . htmlspecialchars($objAccess->accountName()) . '</strong> (№' . $objAccess->accountId() . ').
	<button type="submit" name="leave_account" class="btn btn-sm btn-warning ms-2">Выйти из аккаунта</button>
</form>';
} elseif (count($menu_accounts) > 1) {
	echo '
<form method="POST" action="/processing/account/accountProc.php" class="bg-light border-bottom py-1 d-flex justify-content-center align-items-center gap-2">
	<input type="hidden" name="switch_account" value="1">
	<label for="menuAccount" class="small text-muted">Аккаунт</label>
	<select id="menuAccount" name="id_account" class="form-select form-select-sm w-auto" onchange="this.form.submit()">';
	foreach ($menu_accounts as $menu_account) {
		echo '<option value="' . (int)$menu_account['id_account'] . '"' . ((int)$menu_account['id_account'] === $objAccess->accountId() ? ' selected' : '') . '>'
			. htmlspecialchars($menu_account['account_name']) . '</option>';
	}
	echo '</select>
</form>';
}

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