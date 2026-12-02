<?php
// views/site/siteContentListView.php
// Public site editor: landing pages (database) and the shared copy (forms).
// Vars: $langs, $pages, $missingLegacy, $customized, $csrfToken, $config, $toast, $type_toast
$e = function ($v) {
	return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
};

// shared copy edited as forms
$formTitles = [
	'common' => 'Общее: меню, подвал, строки блога',
	'plans' => 'Тарифы (блок [plans] на страницах)',
	'blog' => 'Блог: заголовок и мета списка',
	'404' => 'Страница 404',
];
// public URL of a page (RU at the root, other languages under /{lang})
$publicUrl = function ($lang, $slug) use ($config) {
	$prefix = $lang === $config['site']['default_lang'] ? '' : '/' . $lang;
	$url = $prefix . ($slug === '' ? '' : '/' . $slug);
	return $url === '' ? '/' : $url;
};
// pages per translation group: more than one = the page has a translation
$groupSizes = array_count_values(array_map('intval', array_column($pages, 'translation_group')));
?>
<!DOCTYPE html>
<html lang="ru">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title>Страницы сайта</title>
	<link rel="icon" type="image/png" sizes="32x32" href="/img/site/favicon-32.png">
	<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
	<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
	<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</head>
<body>
<?php require_once '../../views/menuView.php'; ?>
<div class="container mt-4 mb-5">
<?php if ($toast != '') { $objToasts->viewToast($toast, $type_toast); } ?>

	<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
		<h2 class="mb-0"><i class="bi bi-window"></i> Страницы сайта</h2>
		<div class="d-flex gap-2">
<?php foreach ($langs as $lang): ?>
			<a class="btn btn-success" href="/controllers/site/sitePageEditController.php?lang=<?= $e($lang) ?>"><i class="bi bi-plus-circle"></i> Новая страница <?= $e(strtoupper($lang)) ?></a>
<?php endforeach; ?>
			<a class="btn btn-outline-secondary" href="/controllers/site/siteSettingsController.php"><i class="bi bi-gear"></i> Настройки сайта</a>
		</div>
	</div>

<?php if (!empty($missingLegacy)): ?>
	<div class="alert alert-warning d-flex flex-wrap justify-content-between align-items-center gap-2">
		<div>
			<strong>Страницы сайта ещё не перенесены в редактор:</strong>
			<?= $e(implode(', ', array_map(function ($m) { return strtoupper($m['lang']) . ' /' . $m['slug']; }, $missingLegacy))) ?>.
			Пока их нет в списке ниже, сайт показывает прежние страницы из файлов. Перенос создаёт страницы с их нынешним видом, ничего не меняя на сайте.
		</div>
		<form method="post" action="/siteRouter.php" class="mb-0">
			<input type="hidden" name="import_site_pages" value="1">
			<input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
			<button type="submit" class="btn btn-warning"><i class="bi bi-box-arrow-in-down"></i> Перенести в редактор</button>
		</form>
	</div>
<?php endif; ?>

	<div class="table-responsive">
		<table class="table table-hover align-middle">
			<thead class="table-success">
				<tr>
					<th>Язык</th>
					<th>Название</th>
					<th>Адрес</th>
					<th>Меню на странице</th>
					<th>В главном меню</th>
					<th>Перевод</th>
					<th class="text-end">Действия</th>
				</tr>
			</thead>
			<tbody>
<?php if (empty($pages)): ?>
				<tr><td colspan="7" class="text-muted">Страниц в базе пока нет.</td></tr>
<?php endif; ?>
<?php foreach ($pages as $p): ?>
<?php $groupSize = !empty($p['translation_group']) ? $groupSizes[(int) $p['translation_group']] : 1; ?>
				<tr>
					<td><span class="badge bg-secondary"><?= $e(strtoupper($p['lang'])) ?></span></td>
					<td><a href="/controllers/site/sitePageEditController.php?id=<?= (int) $p['id'] ?>"><strong><?= $e($p['title']) ?></strong></a></td>
					<td><code><?= $e($publicUrl($p['lang'], (string) $p['slug'])) ?></code></td>
					<td><?= !empty($p['show_menu']) ? '<i class="bi bi-check-circle text-success"></i> показано' : '<span class="text-muted">скрыто</span>' ?></td>
					<td><?= !empty($p['in_menu']) ? '<i class="bi bi-check-circle text-success"></i> №' . (int) $p['menu_order'] : '<span class="text-muted">—</span>' ?></td>
					<td><?= $groupSize > 1 ? '<i class="bi bi-check-circle text-success"></i>' : '<i class="bi bi-dash-circle text-muted"></i>' ?></td>
					<td class="text-end text-nowrap">
						<a class="btn btn-sm btn-outline-primary" href="/controllers/site/sitePageEditController.php?id=<?= (int) $p['id'] ?>" title="Редактировать"><i class="bi bi-pencil"></i></a>
						<a class="btn btn-sm btn-outline-secondary" href="<?= $e($publicUrl($p['lang'], (string) $p['slug'])) ?>" target="_blank" rel="noopener" title="Открыть на сайте"><i class="bi bi-box-arrow-up-right"></i></a>
<?php if (!empty($p['translation_group']) && $groupSize < count($langs)): ?>
						<a class="btn btn-sm btn-outline-secondary" href="/controllers/site/sitePageEditController.php?translate_from=<?= (int) $p['id'] ?>" title="Создать перевод"><i class="bi bi-translate"></i></a>
<?php endif; ?>
						<form method="post" action="/siteRouter.php" class="d-inline" onsubmit="return confirm('Удалить страницу «<?= $e(addslashes($p['title'])) ?>»? Это действие необратимо.');">
							<input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
							<input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
							<button type="submit" name="delete_site_page" value="1" class="btn btn-sm btn-outline-danger" title="Удалить"><i class="bi bi-trash"></i></button>
						</form>
					</td>
				</tr>
<?php endforeach; ?>
			</tbody>
		</table>
	</div>

	<h4 class="mt-5">Общие тексты</h4>
	<p class="text-muted">Меню, подвал и строки блога, тарифы, заголовок блога и страница 404. Исходные тексты лежат в <code>site/content/</code>, сохранённые здесь правки накладываются на них; «Сбросить» возвращает исходный текст.</p>
	<div class="table-responsive">
		<table class="table table-hover align-middle">
			<thead class="table-light">
				<tr>
					<th>Что</th>
<?php foreach ($langs as $lang): ?>
					<th><?= $e(strtoupper($lang)) ?></th>
<?php endforeach; ?>
				</tr>
			</thead>
			<tbody>
<?php foreach ($formTitles as $page => $title): ?>
				<tr>
					<td><?= $e($title) ?></td>
<?php foreach ($langs as $lang): ?>
					<td class="text-nowrap">
						<a class="btn btn-sm btn-outline-primary" href="/controllers/site/siteContentEditController.php?lang=<?= $e($lang) ?>&page=<?= $e($page) ?>"><i class="bi bi-pencil"></i> Редактировать</a>
<?php if (isset($customized[$lang . '|' . $page])): ?>
						<span class="badge bg-info text-dark" title="Изменено <?= $e($customized[$lang . '|' . $page]) ?> (UTC)">изменено</span>
<?php endif; ?>
					</td>
<?php endforeach; ?>
				</tr>
<?php endforeach; ?>
			</tbody>
		</table>
	</div>
</div>
<script src="../../js/toasts.js"></script>
</body>
</html>
