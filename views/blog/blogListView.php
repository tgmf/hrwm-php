<?php
// views/blog/blogListView.php
// Blog admin: posts table. Vars: $posts, $langs, $filterLang, $filterStatus, $csrfToken, $toast, $type_toast, $config
$e = function ($v) {
	return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
};

// public URL of a post (RU at the root, other languages under /{lang})
$postUrl = function ($post) use ($config) {
	$prefix = $post['lang'] === $config['site']['default_lang'] ? '' : '/' . $post['lang'];
	return $prefix . '/blog/' . $post['slug'];
};
?>
<!DOCTYPE html>
<html lang="ru">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title>Блог</title>
	<link rel="icon" type="image/png" sizes="32x32" href="/img/site/favicon-32.png">
	<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
	<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
	<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</head>
<body>
<?php require_once '../../views/menuView.php'; ?>
<div class="container mt-4">
<?php if ($toast != '') { $objToasts->viewToast($toast, $type_toast); } ?>

	<div class="d-flex justify-content-between align-items-center mb-3">
		<h2 class="mb-0"><i class="bi bi-journal-text"></i> Блог</h2>
		<a class="btn btn-success" href="/controllers/blog/blogEditController.php"><i class="bi bi-plus-circle"></i> Новый пост</a>
	</div>

	<form method="get" class="row g-2 mb-3">
		<div class="col-auto">
			<select name="lang" class="form-select" onchange="this.form.submit()">
				<option value="">Все языки</option>
<?php foreach ($langs as $lang): ?>
				<option value="<?= $e($lang) ?>"<?= $filterLang === $lang ? ' selected' : '' ?>><?= $e(strtoupper($lang)) ?></option>
<?php endforeach; ?>
			</select>
		</div>
		<div class="col-auto">
			<select name="status" class="form-select" onchange="this.form.submit()">
				<option value="">Все статусы</option>
				<option value="draft"<?= $filterStatus === 'draft' ? ' selected' : '' ?>>Черновик</option>
				<option value="published"<?= $filterStatus === 'published' ? ' selected' : '' ?>>Опубликован</option>
			</select>
		</div>
	</form>

<?php if (empty($posts)): ?>
	<div class="alert alert-info">Постов пока нет.</div>
<?php else: ?>
	<div class="table-responsive">
		<table class="table table-hover align-middle">
			<thead class="table-success">
				<tr>
					<th>Язык</th>
					<th>Заголовок</th>
					<th>Статус</th>
					<th>Опубликован (UTC)</th>
					<th>Теги</th>
					<th>Перевод</th>
					<th class="text-end">Действия</th>
				</tr>
			</thead>
			<tbody>
<?php foreach ($posts as $post): ?>
<?php
	$isPublished = $post['status'] === 'published';
	$isScheduled = $isPublished && !empty($post['published_at']) && strtotime($post['published_at'] . ' UTC') > time();
	$otherLangsLeft = count($langs) - 1 - (int) $post['translations_count'] > 0;
?>
				<tr>
					<td><span class="badge bg-secondary"><?= $e(strtoupper($post['lang'])) ?></span></td>
					<td>
						<a href="/controllers/blog/blogEditController.php?id=<?= (int) $post['id'] ?>"><strong><?= $e($post['title']) ?></strong></a>
						<div class="text-muted small">/<?= $e($post['slug']) ?></div>
					</td>
					<td>
<?php if ($isScheduled): ?>
						<span class="badge bg-info">Запланирован</span>
<?php elseif ($isPublished): ?>
						<span class="badge bg-success">Опубликован</span>
<?php else: ?>
						<span class="badge bg-warning text-dark">Черновик</span>
<?php endif; ?>
<?php if ((int) $post['ab_active'] > 0): ?>
						<a class="badge bg-primary text-decoration-none" href="/controllers/blog/blogEditController.php?id=<?= (int) $post['id'] ?>#ab" title="Идёт A/B тест">A/B</a>
<?php endif; ?>
					</td>
					<td><?= $e($post['published_at']) ?></td>
					<td>
<?php foreach ($post['tags'] as $tag): ?>
						<span class="badge bg-light text-dark border"><?= $e($tag['name']) ?></span>
<?php endforeach; ?>
					</td>
					<td><?= (int) $post['translations_count'] > 0 ? '<i class="bi bi-check-circle text-success"></i>' : '<i class="bi bi-dash-circle text-muted"></i>' ?></td>
					<td class="text-end text-nowrap">
						<a class="btn btn-sm btn-outline-primary" href="/controllers/blog/blogEditController.php?id=<?= (int) $post['id'] ?>" title="Редактировать"><i class="bi bi-pencil"></i></a>
						<a class="btn btn-sm btn-outline-secondary" href="<?= $e($postUrl($post)) ?>?preview=1" target="_blank" rel="noopener" title="Просмотр"><i class="bi bi-eye"></i></a>
<?php if ($otherLangsLeft): ?>
						<a class="btn btn-sm btn-outline-secondary" href="/controllers/blog/blogEditController.php?translate_from=<?= (int) $post['id'] ?>" title="Создать перевод"><i class="bi bi-translate"></i></a>
<?php endif; ?>
						<form method="post" action="/siteRouter.php" class="d-inline">
							<input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
							<input type="hidden" name="id" value="<?= (int) $post['id'] ?>">
							<input type="hidden" name="filter_lang" value="<?= $e($filterLang) ?>">
							<input type="hidden" name="filter_status" value="<?= $e($filterStatus) ?>">
							<button type="submit" name="toggle_post_status" value="1" class="btn btn-sm btn-outline-success" title="<?= $isPublished ? 'Снять с публикации' : 'Опубликовать' ?>">
								<i class="bi <?= $isPublished ? 'bi-eye-slash' : 'bi-megaphone' ?>"></i>
							</button>
						</form>
						<form method="post" action="/siteRouter.php" class="d-inline" onsubmit="return confirm('Удалить пост «<?= $e(addslashes($post['title'])) ?>»? Это действие необратимо.');">
							<input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
							<input type="hidden" name="id" value="<?= (int) $post['id'] ?>">
							<input type="hidden" name="filter_lang" value="<?= $e($filterLang) ?>">
							<input type="hidden" name="filter_status" value="<?= $e($filterStatus) ?>">
							<button type="submit" name="delete_post" value="1" class="btn btn-sm btn-outline-danger" title="Удалить"><i class="bi bi-trash"></i></button>
						</form>
					</td>
				</tr>
<?php endforeach; ?>
			</tbody>
		</table>
	</div>
<?php endif; ?>
</div>
<script src="../../js/toasts.js"></script>
</body>
</html>
