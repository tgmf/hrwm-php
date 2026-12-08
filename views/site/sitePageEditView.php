<?php
// views/site/sitePageEditView.php
// Public site editor: a landing page - settings (address, menu flags, header button), SEO meta and the body (TinyMCE).
// Vars: $form, $translations, $langs, $csrfToken, $config, $toast, $type_toast
$e = function ($v) {
	return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
};
$isEdit = (int) $form['id'] > 0;
$lang = $form['lang'];
$urlPrefix = $lang === $config['site']['default_lang'] ? '' : '/' . $lang;
$publicUrl = ($urlPrefix . ($form['slug'] === '' ? '' : '/' . $form['slug'])) ?: '/';
?>
<!DOCTYPE html>
<html lang="ru">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title><?= $isEdit ? 'Страница: ' . $e($form['title']) : 'Новая страница' ?></title>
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

	<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
		<h2 class="mb-0"><?= $isEdit ? $e($form['title']) : 'Новая страница' ?> <span class="badge bg-secondary"><?= $e(strtoupper($lang)) ?></span></h2>
		<div class="d-flex gap-2">
<?php foreach ($translations as $translation): ?>
			<a class="btn btn-outline-secondary" href="/controllers/site/sitePageEditController.php?id=<?= (int) $translation['id'] ?>" title="<?= $e($translation['title']) ?>"><i class="bi bi-translate"></i> <?= $e(strtoupper($translation['lang'])) ?></a>
<?php endforeach; ?>
<?php if ($isEdit && count($translations) < count($langs) - 1): ?>
			<a class="btn btn-outline-secondary" href="/controllers/site/sitePageEditController.php?translate_from=<?= (int) $form['id'] ?>"><i class="bi bi-plus-circle"></i> Создать перевод</a>
<?php endif; ?>
<?php if ($isEdit): ?>
			<a class="btn btn-outline-secondary" href="<?= $e($publicUrl) ?>" target="_blank" rel="noopener"><i class="bi bi-box-arrow-up-right"></i> Открыть на сайте</a>
<?php endif; ?>
			<a class="btn btn-outline-secondary" href="/controllers/site/siteContentListController.php">К списку</a>
		</div>
	</div>

	<form method="post" action="/siteRouter.php" id="pageForm">
		<input type="hidden" name="save_site_page" value="1">
		<input type="hidden" name="csrf_token" id="csrf_token" value="<?= $e($csrfToken) ?>">
		<input type="hidden" name="id" value="<?= (int) $form['id'] ?>">
		<input type="hidden" name="lang" value="<?= $e($lang) ?>">
		<input type="hidden" name="translation_group" value="<?= (int) $form['translation_group'] ?>">
		<input type="hidden" name="translate_from" value="<?= (int) $form['translate_from'] ?>">

		<div class="row g-3 mb-3">
			<div class="col-md-6">
				<label class="form-label" for="title">Название (в главном меню и в списке)</label>
				<input type="text" class="form-control" name="title" id="title" maxlength="150" required value="<?= $e($form['title']) ?>">
			</div>
			<div class="col-md-6">
				<label class="form-label" for="slug">Адрес</label>
				<div class="input-group">
					<span class="input-group-text"><?= $e($urlPrefix) ?>/</span>
					<input type="text" class="form-control" name="slug" id="slug" maxlength="190" value="<?= $e($form['slug']) ?>" placeholder="пусто — главная страница">
				</div>
				<div class="form-text">Латиница, цифры и дефис. Пустой адрес — главная страница языка.</div>
			</div>
		</div>

		<div class="card mb-3">
			<div class="card-body">
				<h6 class="card-title">Меню</h6>
				<div class="form-check">
					<input class="form-check-input" type="checkbox" name="show_menu" id="show_menu" value="1"<?= !empty($form['show_menu']) ? ' checked' : '' ?>>
					<label class="form-check-label" for="show_menu">Показывать главное меню в шапке этой страницы</label>
				</div>
				<div class="form-check mt-2">
					<input class="form-check-input" type="checkbox" name="in_menu" id="in_menu" value="1"<?= !empty($form['in_menu']) ? ' checked' : '' ?>>
					<label class="form-check-label" for="in_menu">Показывать эту страницу в главном меню (на страницах, где меню показано)</label>
				</div>
				<div class="row g-3 mt-1">
					<div class="col-md-3">
						<label class="form-label" for="menu_order">Порядок в меню</label>
						<input type="number" class="form-control" name="menu_order" id="menu_order" value="<?= $e($form['menu_order']) ?>">
					</div>
					<div class="col-md-4">
						<label class="form-label" for="header_button_label">Кнопка в шапке: текст</label>
						<input type="text" class="form-control" name="header_button_label" id="header_button_label" maxlength="100" value="<?= $e($form['header_button_label']) ?>" placeholder="пусто — без кнопки">
					</div>
					<div class="col-md-5">
						<label class="form-label" for="header_button_link">Кнопка в шапке: ссылка</label>
						<input type="text" class="form-control" name="header_button_link" id="header_button_link" list="ctaLinks" value="<?= $e($form['header_button_link']) ?>">
						<datalist id="ctaLinks">
							<option value="/cta/default"><option value="/cta/partners"><option value="/cta/integration"><option value="/cta/hr">
						</datalist>
						<div class="form-text"><code>/cta/…</code> берёт адрес из «Настроек сайта»; можно указать и обычный адрес с https://.</div>
					</div>
				</div>
			</div>
		</div>

		<div class="row g-3 mb-3">
			<div class="col-md-6">
				<label class="form-label" for="meta_title">Meta title <small class="text-muted" id="metaTitleCount"></small></label>
				<input type="text" class="form-control" name="meta_title" id="meta_title" maxlength="255" value="<?= $e($form['meta_title']) ?>" placeholder="пусто — название страницы">
			</div>
			<div class="col-md-6">
				<label class="form-label" for="meta_description">Meta description <small class="text-muted" id="metaDescCount"></small></label>
				<textarea class="form-control" name="meta_description" id="meta_description" rows="2" maxlength="500"><?= $e($form['meta_description']) ?></textarea>
			</div>
		</div>

		<label class="form-label" for="body_html">Страница</label>
		<textarea name="body_html" id="body_html"><?= $e($form['body_html']) ?></textarea>
		<div class="form-text mb-3">
			Меню «Блоки» вставляет готовые разделы. Кнопки на Telegram: ссылка <code>/cta/default</code>, <code>/cta/partners</code>, <code>/cta/integration</code> или <code>/cta/hr</code> — подставится адрес из «Настроек сайта».
			Абзац из одного слова <code>[plans]</code> — таблица тарифов, <code>[latest_posts]</code> — последние статьи.
		</div>

		<div class="position-sticky bottom-0 bg-white border-top py-3 d-flex gap-2">
			<button type="submit" class="btn btn-success"><i class="bi bi-save"></i> Сохранить</button>
		</div>
	</form>

<?php if ($isEdit): ?>
	<form method="post" action="/siteRouter.php" class="mt-2" onsubmit="return confirm('Удалить страницу? Это действие необратимо.');">
		<input type="hidden" name="delete_site_page" value="1">
		<input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
		<input type="hidden" name="id" value="<?= (int) $form['id'] ?>">
		<button type="submit" class="btn btn-outline-danger"><i class="bi bi-trash"></i> Удалить страницу</button>
	</form>
<?php endif; ?>
</div>

<script>
(function () {
	var csrf = document.getElementById('csrf_token').value;
	var uploadUrl = '/processing/blog/blogUploadProc.php';

	// Upload an image to uploads/site/, resolves to its public location
	function uploadImage(file) {
		var fd = new FormData();
		fd.append('file', file, file.name);
		fd.append('target', 'site');
		return fetch(uploadUrl, {method: 'POST', body: fd, credentials: 'same-origin', headers: {'X-CSRF-Token': csrf}})
			.then(function (r) { return r.json().then(function (j) { return {ok: r.ok, json: j}; }); })
			.then(function (res) {
				if (!res.ok || !res.json.location) { throw new Error(res.json.error || 'Upload failed'); }
				return res.json.location;
			});
	}

	// Ready-made sections for the "Блоки" menu (classes come from css/site.css)
	var snippets = [
		{text: 'Первый экран (hero)', html: '<section class="hero"><div class="container"><h1>Заголовок</h1><p class="hero-subtitle">Подзаголовок</p><p><a class="btn" href="/cta/default">Кнопка</a></p></div></section><p></p>'},
		{text: 'Раздел', html: '<section class="section"><div class="container"><h2>Заголовок раздела</h2><p>Текст раздела.</p></div></section><p></p>'},
		{text: 'Раздел на сером фоне', html: '<section class="section section-alt"><div class="container"><h2>Заголовок раздела</h2><p>Текст раздела.</p></div></section><p></p>'},
		{text: 'Карточки (3 в ряд)', html: '<div class="grid grid-3"><div class="card"><h3>Карточка 1</h3><p>Текст</p></div><div class="card"><h3>Карточка 2</h3><p>Текст</p></div><div class="card"><h3>Карточка 3</h3><p>Текст</p></div></div><p></p>'},
		{text: 'Карточки (2 в ряд)', html: '<div class="grid grid-2"><div class="card"><h3>Карточка 1</h3><p>Текст</p></div><div class="card"><h3>Карточка 2</h3><p>Текст</p></div></div><p></p>'},
		{text: 'Карточка с иконкой', html: '<div class="card"><div class="card-icon"><span class="icon icon-ai"></span></div><h3>Заголовок</h3><p>Текст</p></div><p></p>'},
		{text: 'Шаги (нумерованный список)', html: '<ol class="steps"><li>Шаг 1</li><li>Шаг 2</li><li>Шаг 3</li></ol><p></p>'},
		{text: 'Вопрос-ответ', html: '<div class="faq"><details><summary>Вопрос?</summary><p>Ответ.</p></details><details><summary>Вопрос?</summary><p>Ответ.</p></details></div><p></p>'},
		{text: 'Призыв к действию (внизу страницы)', html: '<section class="section cta"><div class="container"><h2>Заголовок</h2><p>Текст</p><p><a class="btn" href="/cta/default">Написать в Telegram</a></p></div></section><p></p>'},
		{text: 'Кнопка на Telegram', html: '<a class="btn" href="/cta/default">Написать в Telegram</a>'},
		{text: 'Таблица тарифов [plans]', html: '<p>[plans]</p>'},
		{text: 'Последние статьи [latest_posts]', html: '<p>[latest_posts]</p>'},
		{text: 'Иконка: редактор', html: '<span class="icon icon-editor"></span>'},
		{text: 'Иконка: анкета', html: '<span class="icon icon-form"></span>'},
		{text: 'Иконка: ИИ', html: '<span class="icon icon-ai"></span>'},
		{text: 'Иконка: календарь', html: '<span class="icon icon-calendar"></span>'},
		{text: 'Иконка: рассылка', html: '<span class="icon icon-broadcast"></span>'},
		{text: 'Иконка: график', html: '<span class="icon icon-chart"></span>'}
	];

	tinymce.init({
		selector: '#body_html',
		license_key: 'gpl',
		height: 760,
		menubar: false,
		plugins: 'lists link image table code autolink visualblocks',
		toolbar: 'blocks styles | bold italic | link | bullist numlist blockquote | image table | siteblocks | visualblocks removeformat code',
		block_formats: 'Абзац=p; Заголовок 1=h1; Заголовок 2=h2; Заголовок 3=h3; Заголовок 4=h4',
		style_formats: [
			{title: 'Вступление', block: 'p', classes: 'intro'},
			{title: 'Подзаголовок первого экрана', block: 'p', classes: 'hero-subtitle'},
			{title: 'Результат', block: 'p', classes: 'result'},
			{title: 'Примечание', block: 'p', classes: 'note'},
			{title: 'Ссылка-кнопка', selector: 'a', classes: 'btn'},
			{title: 'Маленькая кнопка', selector: 'a', classes: 'btn btn-small'},
			{title: 'Список с пунктами', selector: 'ul', classes: 'points'},
			{title: 'Список с пунктами (крупный)', selector: 'ul', classes: 'points points-large'},
			{title: 'Нумерованные шаги', selector: 'ol', classes: 'steps'},
			{title: 'Секция: серый фон', selector: 'section', classes: 'section-alt'}
		],
		// TEMPORARY: the editor keeps any markup (matches the unfiltered save in BlogSanitizer)
		verify_html: false,
		valid_elements: '*[*]',
		valid_children: '+body[style|script]',
		protect: [/<script[\s\S]*?<\/script>/g],
		content_css: '/css/site.css',
		content_style: 'body { margin: 0; }',
		relative_urls: false,
		convert_urls: false,
		remove_script_host: true,
		entity_encoding: 'raw',
		paste_data_images: false,
		paste_remove_styles_if_webkit: true,
		paste_webkit_styles: 'none',
		automatic_uploads: true,
		images_file_types: 'jpeg,jpg,jpe,jfi,jif,jfif,png,gif,webp,svg',
		images_upload_handler: function (blobInfo) { return uploadImage(blobInfo.blob()); },
		setup: function (editor) {
			editor.ui.registry.addMenuButton('siteblocks', {
				text: 'Блоки',
				fetch: function (callback) {
					callback(snippets.map(function (sn) {
						return {type: 'menuitem', text: sn.text, onAction: function () { editor.insertContent(sn.html); }};
					}));
				}
			});
		}
	});

	// The address follows the title for a new page until it is edited by hand
	var map = {'а':'a','б':'b','в':'v','г':'g','д':'d','е':'e','ё':'e','ж':'zh','з':'z','и':'i','й':'y','к':'k','л':'l','м':'m','н':'n','о':'o','п':'p','р':'r','с':'s','т':'t','у':'u','ф':'f','х':'kh','ц':'ts','ч':'ch','ш':'sh','щ':'shch','ъ':'','ы':'y','ь':'','э':'e','ю':'yu','я':'ya','і':'i','ї':'yi','є':'ye','ґ':'g'};
	function slugify(text) {
		var out = '';
		text.toLowerCase().split('').forEach(function (ch) { out += (map[ch] !== undefined ? map[ch] : ch); });
		return out.replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '').substring(0, 190).replace(/-+$/, '');
	}
	var title = document.getElementById('title');
	var slug = document.getElementById('slug');
	var slugTouched = <?= $isEdit ? 'true' : 'false' ?>;
	title.addEventListener('input', function () { if (!slugTouched) { slug.value = slugify(title.value); } });
	slug.addEventListener('input', function () { slugTouched = true; });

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
})();
</script>
<script src="../../js/toasts.js"></script>
</body>
</html>
