<?php
// views/site/siteContentListView.php
// Public site editor: pages x languages. Vars: $langs, $customized, $config, $toast, $type_toast
$e = function ($v) {
	return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
};

$pageTitles = [
	'common' => 'Общее: меню, подвал, строки блога',
	'home' => 'Главная',
	'features' => 'Возможности',
	'partners' => 'Партнёрам',
	'integration' => 'Интеграция',
	'hr' => 'HR-сервис (отдельный лендинг)',
	'plans' => 'Тарифы (на «Партнёрам» и «Интеграция»)',
	'blog' => 'Блог: заголовок и мета списка',
	'404' => 'Страница 404',
];
// public URL of a page (RU at the root, other languages under /{lang}); null where there is no own page
$publicRoutes = ['common' => '', 'home' => '', 'features' => 'features', 'partners' => 'partners', 'integration' => 'integration', 'hr' => 'hr', 'plans' => 'partners', 'blog' => 'blog'];
$publicUrl = function ($page, $lang) use ($publicRoutes, $config) {
	if (!isset($publicRoutes[$page])) {
		return null;
	}
	$prefix = $lang === $config['site']['default_lang'] ? '' : '/' . $lang;
	$url = $prefix . ($publicRoutes[$page] === '' ? '' : '/' . $publicRoutes[$page]);
	return $url === '' ? '/' : $url;
};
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

	<div class="d-flex justify-content-between align-items-center mb-3">
		<h2 class="mb-0"><i class="bi bi-window"></i> Страницы сайта</h2>
		<a class="btn btn-outline-secondary" href="/controllers/site/siteSettingsController.php"><i class="bi bi-gear"></i> Настройки сайта</a>
	</div>
	<p class="text-muted">Исходные тексты лежат в файлах <code>site/content/</code>. Сохранённые здесь изменения накладываются на них; кнопка «Сбросить» возвращает исходный текст.</p>

	<div class="table-responsive">
		<table class="table table-hover align-middle">
			<thead class="table-success">
				<tr>
					<th>Страница</th>
<?php foreach ($langs as $lang): ?>
					<th><?= $e(strtoupper($lang)) ?></th>
<?php endforeach; ?>
				</tr>
			</thead>
			<tbody>
<?php foreach ($pageTitles as $page => $title): ?>
				<tr>
					<td><?= $e($title) ?></td>
<?php foreach ($langs as $lang): ?>
					<td class="text-nowrap">
						<a class="btn btn-sm btn-outline-primary" href="/controllers/site/siteContentEditController.php?lang=<?= $e($lang) ?>&page=<?= $e($page) ?>"><i class="bi bi-pencil"></i> Редактировать</a>
<?php if (($url = $publicUrl($page, $lang)) !== null): ?>
						<a class="btn btn-sm btn-outline-secondary" href="<?= $e($url) ?>" target="_blank" rel="noopener" title="Открыть на сайте"><i class="bi bi-box-arrow-up-right"></i></a>
<?php endif; ?>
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
