<?php
// views/blog/blogEditView.php
// Blog admin: post form. Vars: $form, $post, $translations, $variants, $langs, $csrfToken, $toast, $type_toast, $config
$e = function ($v) {
	return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
};

$isEdit = (int) $form['id'] > 0;
$prefix = $form['lang'] === $config['site']['default_lang'] ? '' : '/' . $form['lang'];
$previewUrl = $isEdit ? $prefix . '/blog/' . $form['slug'] . '?preview=1' : '';

// A/B: A (the post itself) gets what the active variants leave
$abActiveWeight = 0;
foreach ($variants as $variant) {
	if ((int) $variant['is_active']) {
		$abActiveWeight += (int) $variant['weight'];
	}
}
$abRunning = $abActiveWeight > 0;
?>
<!DOCTYPE html>
<html lang="ru">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title><?= $isEdit ? 'Редактирование поста' : 'Новый пост' ?></title>
	<link rel="icon" type="image/png" sizes="32x32" href="/img/site/favicon-32.png">
	<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
	<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
	<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
	<script src="https://cdn.jsdelivr.net/npm/tinymce@7/tinymce.min.js" referrerpolicy="origin"></script>
</head>
<body>
<?php require_once '../../views/menuView.php'; ?>
<div class="container mt-4 mb-5">
<?php if ($toast != '') { $objToasts->viewToast($toast, $type_toast); } ?>

	<div class="d-flex justify-content-between align-items-center mb-3">
		<h2 class="mb-0"><?= $isEdit ? 'Редактирование поста' : 'Новый пост' ?></h2>
		<div>
<?php foreach ($translations as $translation): ?>
			<a class="btn btn-outline-secondary" href="/controllers/blog/blogEditController.php?id=<?= (int) $translation['id'] ?>"><i class="bi bi-translate"></i> <?= $e(strtoupper($translation['lang'])) ?></a>
<?php endforeach; ?>
<?php if ($isEdit): ?>
			<a class="btn btn-outline-secondary" href="<?= $e($previewUrl) ?>" target="_blank" rel="noopener"><i class="bi bi-eye"></i> Просмотр</a>
<?php endif; ?>
			<a class="btn btn-outline-secondary" href="/controllers/blog/blogListController.php">К списку</a>
		</div>
	</div>

	<form method="post" action="/siteRouter.php" id="postForm">
		<input type="hidden" name="save_post" value="1">
		<input type="hidden" name="csrf_token" id="csrf_token" value="<?= $e($csrfToken) ?>">
		<input type="hidden" name="id" value="<?= (int) $form['id'] ?>">
		<input type="hidden" name="translation_group" value="<?= (int) $form['translation_group'] ?>">
		<input type="hidden" name="translate_from" value="<?= (int) $form['translate_from'] ?>">

		<div class="row g-3">
			<div class="col-md-2">
				<label class="form-label" for="lang">Язык</label>
				<select class="form-select" name="lang" id="lang">
<?php foreach ($langs as $lang): ?>
					<option value="<?= $e($lang) ?>"<?= $form['lang'] === $lang ? ' selected' : '' ?>><?= $e(strtoupper($lang)) ?></option>
<?php endforeach; ?>
				</select>
			</div>
			<div class="col-md-10">
				<label class="form-label" for="title">Заголовок (H1)</label>
				<input type="text" class="form-control" name="title" id="title" maxlength="255" required value="<?= $e($form['title']) ?>">
			</div>

			<div class="col-12">
				<label class="form-label" for="slug">Slug (адрес)</label>
				<div class="input-group">
					<span class="input-group-text">/blog/</span>
					<input type="text" class="form-control" name="slug" id="slug" maxlength="190" value="<?= $e($form['slug']) ?>" placeholder="формируется из заголовка">
				</div>
			</div>

			<div class="col-12">
				<label class="form-label" for="excerpt">Краткое описание (для списка)</label>
				<textarea class="form-control" name="excerpt" id="excerpt" rows="2"><?= $e($form['excerpt']) ?></textarea>
			</div>

			<div class="col-12">
				<label class="form-label" for="content_html">Текст</label>
				<textarea name="content_html" id="content_html"><?= $e($form['content_html']) ?></textarea>
			</div>

			<div class="col-12">
				<label class="form-label">Обложка</label>
				<input type="hidden" name="cover_image" id="cover_image" value="<?= $e($form['cover_image']) ?>">
				<div class="d-flex align-items-center gap-3">
					<img id="coverPreview" src="<?= $form['cover_image'] !== '' ? '/' . $e(ltrim($form['cover_image'], '/')) : '' ?>" alt="" style="max-height:120px;max-width:240px;<?= $form['cover_image'] === '' ? 'display:none;' : '' ?>" class="border rounded">
					<input type="file" class="form-control w-auto" id="coverFile" accept="image/svg+xml,image/jpeg,image/png,image/webp,image/gif">
					<button type="button" class="btn btn-outline-danger btn-sm" id="coverRemove"<?= $form['cover_image'] === '' ? ' style="display:none"' : '' ?>>Убрать</button>
				</div>
				<div class="form-text">svg, jpg, png, webp, gif, до 5 МБ. SVG-обложка не уходит в соцсети: там будет логотип или общая картинка сайта.</div>
			</div>

			<div class="col-12">
				<label class="form-label" for="tags">Теги (через запятую)</label>
				<input type="text" class="form-control" name="tags" id="tags" value="<?= $e($form['tags']) ?>">
			</div>

			<div class="col-md-6">
				<label class="form-label" for="meta_title">Meta title <small class="text-muted" id="metaTitleCount"></small></label>
				<input type="text" class="form-control" name="meta_title" id="meta_title" maxlength="255" value="<?= $e($form['meta_title']) ?>" placeholder="по умолчанию — заголовок">
			</div>
			<div class="col-md-6">
				<label class="form-label" for="meta_description">Meta description <small class="text-muted" id="metaDescCount"></small></label>
				<textarea class="form-control" name="meta_description" id="meta_description" rows="2" maxlength="320" placeholder="по умолчанию — краткое описание"><?= $e($form['meta_description']) ?></textarea>
			</div>

			<div class="col-md-3">
				<label class="form-label" for="status">Статус</label>
				<select class="form-select" name="status" id="status">
					<option value="draft"<?= $form['status'] === 'draft' ? ' selected' : '' ?>>Черновик</option>
					<option value="published"<?= $form['status'] === 'published' ? ' selected' : '' ?>>Опубликован</option>
				</select>
			</div>
			<div class="col-md-5">
				<label class="form-label" for="published_at">Дата публикации (UTC)</label>
				<div class="input-group">
					<input type="datetime-local" class="form-control" name="published_at" id="published_at" value="<?= $e($form['published_at']) ?>">
					<button type="button" class="btn btn-outline-secondary" id="publishedNow">Сейчас</button>
				</div>
				<div class="form-text">Пусто — заполнится при первой публикации. Будущая дата — отложенная публикация.</div>
			</div>
		</div>

		<div class="mt-4">
			<button type="submit" class="btn btn-success"><i class="bi bi-save"></i> Сохранить</button>
		</div>
	</form>

<?php if ($isEdit): ?>
	<hr class="my-5">
	<div id="ab">
		<div class="d-flex justify-content-between align-items-center mb-2">
			<h4 class="mb-0"><i class="bi bi-signpost-split"></i> A/B тест</h4>
			<a class="btn btn-outline-primary" href="/controllers/blog/blogVariantController.php?post=<?= (int) $form['id'] ?>"><i class="bi bi-plus-circle"></i> Добавить вариант</a>
		</div>
		<p class="text-muted small">
			Вариант заменяет у поста заголовок, описание, текст и/или обложку; пустое поле — как в A. Доля — процент посетителей,
			A получает остаток. Посетитель всегда видит один и тот же вариант. Meta title, description и картинка для соцсетей всегда от A.
			Роботы поисковиков всегда видят A.
			Результаты — в Метрике (параметр визита <code>ab</code>, цели <code>ab_card_click</code> и <code>cta_click</code>) и GA4 (с <code>ab_test</code>/<code>ab_variant</code>):
			кликабельность карточки — <code>ab_card_click</code> / <code>ab_card_view</code>, переходы в Telegram со страницы поста — <code>cta_click</code> / <code>ab_exposure</code>.
		</p>
<?php if (empty($variants)): ?>
		<div class="alert alert-light border">Вариантов нет — все видят пост как есть.</div>
<?php else: ?>
		<div class="table-responsive">
			<table class="table align-middle">
				<thead class="table-light">
					<tr>
						<th>Вариант</th>
						<th>Заголовок</th>
						<th>Отличия от A</th>
						<th>Доля</th>
						<th>Статус</th>
						<th class="text-end">Действия</th>
					</tr>
				</thead>
				<tbody>
					<tr>
						<td><span class="badge bg-secondary">A</span></td>
						<td><?= $e($form['title']) ?></td>
						<td class="text-muted small">сам пост</td>
						<td><?= $abRunning ? (100 - $abActiveWeight) . '%' : '100%' ?></td>
						<td><?= $abRunning ? '<span class="badge bg-success">Идёт тест</span>' : '<span class="badge bg-light text-dark border">Тест не запущен</span>' ?></td>
						<td class="text-end text-nowrap">
							<a class="btn btn-sm btn-outline-secondary" href="<?= $e($previewUrl) ?>" target="_blank" rel="noopener" title="Просмотр"><i class="bi bi-eye"></i></a>
						</td>
					</tr>
<?php foreach ($variants as $variant): ?>
<?php
	$isActive = (int) $variant['is_active'] === 1;
	$diff = [];
	foreach (['title' => 'заголовок', 'excerpt' => 'описание', 'content_html' => 'текст', 'cover_image' => 'обложка'] as $field => $label) {
		if ($variant[$field] !== null) {
			$diff[] = $label;
		}
	}
	$editVariantUrl = '/controllers/blog/blogVariantController.php?id=' . (int) $variant['id'];
?>
					<tr>
						<td><span class="badge bg-primary"><?= $e(strtoupper($variant['variant_key'])) ?></span></td>
						<td><a href="<?= $e($editVariantUrl) ?>"><?= $variant['title'] !== null ? $e($variant['title']) : '<span class="text-muted">как в A</span>' ?></a></td>
						<td class="small"><?= $e(implode(', ', $diff)) ?></td>
						<td><?= (int) $variant['weight'] ?>%</td>
						<td><?= $isActive ? '<span class="badge bg-success">Активен</span>' : '<span class="badge bg-warning text-dark">Остановлен</span>' ?></td>
						<td class="text-end text-nowrap">
							<a class="btn btn-sm btn-outline-primary" href="<?= $e($editVariantUrl) ?>" title="Редактировать"><i class="bi bi-pencil"></i></a>
							<a class="btn btn-sm btn-outline-secondary" href="<?= $e($previewUrl . '&variant=' . rawurlencode($variant['variant_key'])) ?>" target="_blank" rel="noopener" title="Просмотр"><i class="bi bi-eye"></i></a>
							<form method="post" action="/siteRouter.php" class="d-inline">
								<input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
								<input type="hidden" name="id" value="<?= (int) $variant['id'] ?>">
								<button type="submit" name="toggle_variant" value="1" class="btn btn-sm btn-outline-success" title="<?= $isActive ? 'Остановить' : 'Запустить' ?>">
									<i class="bi <?= $isActive ? 'bi-pause-fill' : 'bi-play-fill' ?>"></i>
								</button>
							</form>
							<form method="post" action="/siteRouter.php" class="d-inline" onsubmit="return confirm('Удалить вариант <?= $e(strtoupper($variant['variant_key'])) ?>? Это действие необратимо.');">
								<input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
								<input type="hidden" name="id" value="<?= (int) $variant['id'] ?>">
								<button type="submit" name="delete_variant" value="1" class="btn btn-sm btn-outline-danger" title="Удалить"><i class="bi bi-trash"></i></button>
							</form>
						</td>
					</tr>
<?php endforeach; ?>
				</tbody>
			</table>
		</div>
<?php endif; ?>
	</div>
<?php endif; ?>
</div>

<script>
(function () {
	var csrf = document.getElementById('csrf_token').value;
	var uploadUrl = '/processing/blog/blogUploadProc.php';

	// Upload an image file, resolves to its public location
	function uploadImage(file) {
		var fd = new FormData();
		fd.append('file', file, file.name);
		return fetch(uploadUrl, {method: 'POST', body: fd, credentials: 'same-origin', headers: {'X-CSRF-Token': csrf}})
			.then(function (r) { return r.json().then(function (j) { return {ok: r.ok, json: j}; }); })
			.then(function (res) {
				if (!res.ok || !res.json.location) { throw new Error(res.json.error || 'Upload failed'); }
				return res.json.location;
			});
	}

	// Editor
	tinymce.init({
		selector: '#content_html',
		license_key: 'gpl',
		height: 520,
		menubar: false,
		plugins: 'lists link image table code autolink',
		toolbar: 'blocks fontsize | bold italic | link | bullist numlist blockquote | image table | removeformat code',
		block_formats: 'Абзац=p; Заголовок 2=h2; Заголовок 3=h3',
		font_size_formats: '12px 14px 16px 18px 20px 24px 32px',
		// TEMPORARY: the editor keeps any markup (matches the unfiltered save in BlogSanitizer)
		verify_html: false,
		valid_elements: '*[*]',
		valid_children: '+body[style|script]',
		protect: [/<script[\s\S]*?<\/script>/g],
		relative_urls: false,
		convert_urls: false,
		remove_script_host: true,
		paste_data_images: false,
		paste_remove_styles_if_webkit: true,
		paste_webkit_styles: 'none',
		automatic_uploads: true,
		images_file_types: 'jpeg,jpg,jpe,jfi,jif,jfif,png,gif,webp,svg',
		images_upload_handler: function (blobInfo) {
			// custom handler instead of images_upload_url: the CSRF token travels in a header
			return uploadImage(blobInfo.blob());
		}
	});

	// Slug follows the title until it is edited by hand
	var map = {'а':'a','б':'b','в':'v','г':'g','д':'d','е':'e','ё':'e','ж':'zh','з':'z','и':'i','й':'y','к':'k','л':'l','м':'m','н':'n','о':'o','п':'p','р':'r','с':'s','т':'t','у':'u','ф':'f','х':'kh','ц':'ts','ч':'ch','ш':'sh','щ':'shch','ъ':'','ы':'y','ь':'','э':'e','ю':'yu','я':'ya','і':'i','ї':'yi','є':'ye','ґ':'g'};
	function slugify(text) {
		var out = '';
		text.toLowerCase().split('').forEach(function (ch) { out += (map[ch] !== undefined ? map[ch] : ch); });
		return out.replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '').substring(0, 190).replace(/-+$/, '');
	}
	var title = document.getElementById('title');
	var slug = document.getElementById('slug');
	var slugTouched = slug.value !== '';
	title.addEventListener('input', function () { if (!slugTouched) { slug.value = slugify(title.value); } });
	slug.addEventListener('input', function () { slugTouched = slug.value !== ''; });

	// Cover
	var coverInput = document.getElementById('cover_image');
	var coverPreview = document.getElementById('coverPreview');
	var coverRemove = document.getElementById('coverRemove');
	function setCover(location) {
		coverInput.value = location ? location.replace(/^\/+/, '') : '';
		coverPreview.src = location || '';
		coverPreview.style.display = location ? '' : 'none';
		coverRemove.style.display = location ? '' : 'none';
	}
	document.getElementById('coverFile').addEventListener('change', function () {
		if (!this.files.length) { return; }
		var input = this;
		uploadImage(input.files[0]).then(setCover).catch(function (err) { alert(err.message); }).then(function () { input.value = ''; });
	});
	coverRemove.addEventListener('click', function () { setCover(''); });

	// Meta counters
	function counter(inputId, outId, limit) {
		var input = document.getElementById(inputId);
		var out = document.getElementById(outId);
		function update() { out.textContent = '(' + input.value.length + ' / ' + limit + ')'; }
		input.addEventListener('input', update);
		update();
	}
	counter('meta_title', 'metaTitleCount', 60);
	counter('meta_description', 'metaDescCount', 160);

	// "Now" in UTC for datetime-local
	document.getElementById('publishedNow').addEventListener('click', function () {
		document.getElementById('published_at').value = new Date().toISOString().substring(0, 16);
	});
})();
</script>
<script src="../../js/toasts.js"></script>
</body>
</html>
