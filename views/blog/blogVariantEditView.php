<?php
// views/blog/blogVariantEditView.php
// Blog admin: A/B variant form. Vars: $form, $variant, $post (variant A), $freeWeight, $csrfToken, $toast, $type_toast, $config
$e = function ($v) {
	return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
};

$isEdit = (int) $form['id'] > 0;
$key = $isEdit ? strtoupper($variant['variant_key']) : '';
$postEditUrl = '/controllers/blog/blogEditController.php?id=' . (int) $post['id'];
$prefix = $post['lang'] === $config['site']['default_lang'] ? '' : '/' . $post['lang'];
$previewUrl = $isEdit ? $prefix . '/blog/' . $post['slug'] . '?preview=1&variant=' . rawurlencode($variant['variant_key']) : '';
$coverA = $post['cover_image'] ? '/' . ltrim($post['cover_image'], '/') : '';
// values of A for the "copy from A" buttons
$fromA = ['title' => (string) $post['title'], 'excerpt' => (string) $post['excerpt'], 'content_html' => (string) $post['content_html']];
?>
<!DOCTYPE html>
<html lang="ru">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title><?= $isEdit ? 'Вариант ' . $e($key) : 'Новый вариант' ?></title>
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

	<div class="d-flex justify-content-between align-items-center mb-1">
		<h2 class="mb-0"><?= $isEdit ? 'Вариант ' . $e($key) : 'Новый вариант' ?></h2>
		<div>
<?php if ($isEdit): ?>
			<a class="btn btn-outline-secondary" href="<?= $e($previewUrl) ?>" target="_blank" rel="noopener"><i class="bi bi-eye"></i> Просмотр</a>
<?php endif; ?>
			<a class="btn btn-outline-secondary" href="<?= $e($postEditUrl) ?>#ab">К посту</a>
		</div>
	</div>
	<p class="text-muted mb-4">Пост: <a href="<?= $e($postEditUrl) ?>"><?= $e($post['title']) ?></a>. Пустое поле — как в A.</p>

	<form method="post" action="/siteRouter.php" id="variantForm">
		<input type="hidden" name="save_variant" value="1">
		<input type="hidden" name="csrf_token" id="csrf_token" value="<?= $e($csrfToken) ?>">
		<input type="hidden" name="id" value="<?= (int) $form['id'] ?>">
		<input type="hidden" name="id_post" value="<?= (int) $form['id_post'] ?>">

		<div class="row g-3">
			<div class="col-12">
				<label class="form-label" for="title">Заголовок (H1) <button type="button" class="btn btn-link btn-sm p-0 ms-2" data-copy="title">скопировать из A</button></label>
				<input type="text" class="form-control" name="title" id="title" maxlength="255" value="<?= $e($form['title']) ?>" placeholder="<?= $e($post['title']) ?>">
			</div>

			<div class="col-12">
				<label class="form-label" for="excerpt">Краткое описание (для списка) <button type="button" class="btn btn-link btn-sm p-0 ms-2" data-copy="excerpt">скопировать из A</button></label>
				<textarea class="form-control" name="excerpt" id="excerpt" rows="2" placeholder="<?= $e($post['excerpt']) ?>"><?= $e($form['excerpt']) ?></textarea>
			</div>

			<div class="col-12">
				<label class="form-label" for="content_html">Текст <button type="button" class="btn btn-link btn-sm p-0 ms-2" data-copy="content_html">скопировать из A</button></label>
				<textarea name="content_html" id="content_html"><?= $e($form['content_html']) ?></textarea>
				<div class="form-text">Пусто — текст A.</div>
			</div>

			<div class="col-12">
				<label class="form-label">Обложка</label>
				<input type="hidden" name="cover_image" id="cover_image" value="<?= $e($form['cover_image']) ?>">
				<div class="d-flex align-items-center gap-3">
					<img id="coverPreview" src="<?= $form['cover_image'] !== '' ? '/' . $e(ltrim($form['cover_image'], '/')) : $e($coverA) ?>" alt="" style="max-height:120px;max-width:240px;<?= $form['cover_image'] === '' && $coverA === '' ? 'display:none;' : '' ?><?= $form['cover_image'] === '' ? 'opacity:.4;' : '' ?>" class="border rounded">
					<input type="file" class="form-control w-auto" id="coverFile" accept="image/svg+xml,image/jpeg,image/png,image/webp,image/gif">
					<button type="button" class="btn btn-outline-secondary btn-sm" id="coverRemove"<?= $form['cover_image'] === '' ? ' style="display:none"' : '' ?>>Как в A</button>
				</div>
				<div class="form-text">svg, jpg, png, webp, gif, до 5 МБ. Бледная картинка — обложка A.</div>
			</div>

			<div class="col-md-3">
				<label class="form-label" for="weight">Доля посетителей, %</label>
				<input type="number" class="form-control" name="weight" id="weight" min="1" max="100" step="1" required value="<?= $e($form['weight']) ?>">
				<div class="form-text">Свободно (не занято другими активными вариантами): <?= (int) $freeWeight ?>%.</div>
			</div>
			<div class="col-md-9 d-flex align-items-center">
				<div class="form-check form-switch mt-3">
					<input class="form-check-input" type="checkbox" role="switch" name="is_active" id="is_active" value="1"<?= $form['is_active'] === '1' ? ' checked' : '' ?>>
					<label class="form-check-label" for="is_active">Активен — показывается посетителям</label>
				</div>
			</div>
		</div>

		<div class="mt-4">
			<button type="submit" class="btn btn-success"><i class="bi bi-save"></i> Сохранить</button>
		</div>
	</form>
</div>

<script>
(function () {
	var csrf = document.getElementById('csrf_token').value;
	var uploadUrl = '/processing/blog/blogUploadProc.php';
	var fromA = <?= json_encode($fromA, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?>;
	var coverA = <?= json_encode($coverA, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;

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

	// Editor: same setup as the post form (views/blog/blogEditView.php)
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
			return uploadImage(blobInfo.blob());
		}
	});

	// "Copy from A": the field starts from A's value, to be edited into the variant
	document.querySelectorAll('[data-copy]').forEach(function (btn) {
		btn.addEventListener('click', function () {
			var field = btn.getAttribute('data-copy');
			if (field === 'content_html') {
				var editor = tinymce.get('content_html');
				if (editor.getContent() !== '' && !confirm('Заменить текст варианта текстом A?')) { return; }
				editor.setContent(fromA.content_html);
			} else {
				document.getElementById(field).value = fromA[field];
			}
		});
	});

	// Cover: empty = A's cover, shown faded
	var coverInput = document.getElementById('cover_image');
	var coverPreview = document.getElementById('coverPreview');
	var coverRemove = document.getElementById('coverRemove');
	function setCover(location) {
		coverInput.value = location ? location.replace(/^\/+/, '') : '';
		coverPreview.src = location || coverA;
		coverPreview.style.display = location || coverA ? '' : 'none';
		coverPreview.style.opacity = location ? '' : '.4';
		coverRemove.style.display = location ? '' : 'none';
	}
	document.getElementById('coverFile').addEventListener('change', function () {
		if (!this.files.length) { return; }
		var input = this;
		uploadImage(input.files[0]).then(setCover).catch(function (err) { alert(err.message); }).then(function () { input.value = ''; });
	});
	coverRemove.addEventListener('click', function () { setCover(''); });
})();
</script>
<script src="../../js/toasts.js"></script>
</body>
</html>
