<?php
// views/site/siteContentEditView.php
// Public site editor: generated form for the copy of one page.
// Vars: $lang, $page, $content (effective copy), $isCustomized, $csrfToken, $langs, $toast, $type_toast
$e = function ($v) {
	return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
};

$pageTitles = [
	'common' => 'Общее: меню, подвал, строки блога', 'home' => 'Главная', 'features' => 'Возможности', 'partners' => 'Партнёрам',
	'integration' => 'Интеграция', 'hr' => 'HR-сервис', 'plans' => 'Тарифы', 'blog' => 'Блог: заголовок и мета', '404' => 'Страница 404',
];

// field labels; unknown keys are shown as they are
$siteLabels = [
	'title' => 'Заголовок', 'subtitle' => 'Подзаголовок', 'text' => 'Текст', 'intro' => 'Вступление', 'description' => 'Описание',
	'label' => 'Подпись', 'cta_label' => 'Текст кнопки', 'items' => 'Элементы', 'steps' => 'Шаги', 'points' => 'Пункты',
	'q' => 'Вопрос', 'a' => 'Ответ', 'faq' => 'Вопросы и ответы', 'meta' => 'SEO (title / description)', 'hero' => 'Первый экран',
	'cta' => 'Призыв к действию (внизу страницы)', 'route' => 'Ссылка (раздел сайта, можно с #якорем)', 'icon' => 'Иконка',
	'image' => 'Картинка', 'id' => 'Якорь (id)', 'problem' => 'Проблема', 'result' => 'Результат', 'groups' => 'Группы возможностей',
	'scenarios' => 'Сценарии', 'brand' => 'Название', 'nav' => 'Меню', 'footer_text' => 'Текст подвала', 'name' => 'Название',
	'price' => 'Цена', 'setup' => 'Внедрение', 'subscribers' => 'Подписчики', 'overage' => 'Сверх лимита', 'features' => 'Что входит',
	'plans' => 'Тарифы', 'labels' => 'Подписи', 'note' => 'Примечание', 'value' => 'Значение', 'date_format' => 'Формат даты',
	'lang_switch_label' => 'Подпись переключателя языка', 'cta_default_label' => 'Подпись кнопки по умолчанию',
	'read_more' => 'Читать', 'tags' => 'Теги', 'prev' => 'Назад', 'next' => 'Дальше', 'no_posts' => 'Нет публикаций',
	'translation_link' => 'Ссылка на перевод', 'price_period' => 'Период цены',
];
$siteIcons = ['editor', 'form', 'ai', 'calendar', 'broadcast', 'chart'];
// fields that are long text by nature
$siteLongKeys = ['text', 'subtitle', 'intro', 'description', 'a', 'problem', 'result', 'note', 'footer_text'];

function siteIsList($a)
{
	return $a === [] || array_keys($a) === range(0, count($a) - 1);
}

// Empty copy of a value, used as the template of "add item". A list keeps one blank item as a sample.
function siteBlank($v)
{
	if (!is_array($v)) {
		return '';
	}
	if (siteIsList($v)) {
		return empty($v) ? [] : [siteBlank($v[0])];
	}
	$out = [];
	foreach ($v as $k => $x) {
		$out[$k] = siteBlank($x);
	}
	return $out;
}

function siteLabel($key)
{
	global $siteLabels;
	return isset($siteLabels[$key]) ? $siteLabels[$key] . ' (' . $key . ')' : (string) $key;
}

function siteH($v)
{
	return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
}

// One value: assoc array -> fieldset, list -> repeater, string -> input
function siteRenderNode($value, $name, $key, $listDepth)
{
	if (is_array($value)) {
		if (siteIsList($value)) {
			siteRenderList($value, $name, $key, $listDepth);
			return;
		}
		echo '<fieldset class="border rounded p-3 mb-3"><legend class="float-none w-auto px-2 fs-6 text-muted">' . siteH(siteLabel($key)) . '</legend>';
		foreach ($value as $k => $v) {
			siteRenderNode($v, $name . '[' . $k . ']', $k, $listDepth);
		}
		echo '</fieldset>';
		return;
	}
	siteRenderLeaf((string) $value, $name, $key);
}

function siteRenderLeaf($value, $name, $key)
{
	global $siteIcons, $siteLongKeys;
	$label = siteH(siteLabel($key));
	$n = siteH($name);

	if ($key === 'image') {
		$src = $value !== '' ? '/' . ltrim($value, '/') : '';
		echo '<div class="mb-3 site-image"><label class="form-label">' . $label . '</label>'
			. '<input type="hidden" class="site-image-value" name="' . $n . '" value="' . siteH($value) . '">'
			. '<div class="d-flex align-items-center gap-3">'
			. '<img class="site-image-preview border rounded" alt="" style="max-height:80px;max-width:160px;' . ($src === '' ? 'display:none;' : '') . '" src="' . siteH($src) . '">'
			. '<input type="file" class="form-control w-auto site-image-file" accept="image/svg+xml,image/jpeg,image/png,image/webp,image/gif">'
			. '<button type="button" class="btn btn-outline-danger btn-sm site-image-remove">Убрать</button>'
			. '</div><div class="form-text small text-muted site-image-path">' . siteH($value) . '</div></div>';
		return;
	}

	if ($key === 'icon') {
		echo '<div class="mb-3"><label class="form-label">' . $label . '</label><select class="form-select w-auto" name="' . $n . '">';
		$options = $siteIcons;
		if ($value !== '' && !in_array($value, $options, true)) {
			$options[] = $value;
		}
		foreach ($options as $opt) {
			echo '<option value="' . siteH($opt) . '"' . ($opt === $value ? ' selected' : '') . '>' . siteH($opt) . '</option>';
		}
		echo '</select></div>';
		return;
	}

	if (in_array($key, $siteLongKeys, true) || strlen($value) > 90 || strpos($value, "\n") !== false) {
		$rows = max(2, min(8, (int) ceil(strlen($value) / 90) + substr_count($value, "\n")));
		echo '<div class="mb-3"><label class="form-label">' . $label . '</label><textarea class="form-control" rows="' . $rows . '" name="' . $n . '">' . siteH($value) . '</textarea></div>';
		return;
	}
	echo '<div class="mb-3"><label class="form-label">' . $label . '</label><input type="text" class="form-control" name="' . $n . '" value="' . siteH($value) . '"></div>';
}

// A list: marker (an emptied list stays a list), items, a hidden template for "add"
function siteRenderList($items, $name, $key, $listDepth)
{
	$ph = '__IDX' . ($listDepth + 1) . '__';
	echo '<div class="site-list mb-3" data-ph="' . $ph . '">';
	echo '<div class="fw-semibold mb-2">' . siteH(siteLabel($key)) . '</div>';
	echo '<input type="hidden" name="' . siteH($name) . '[__list]" value="1">';
	echo '<div class="site-items">';
	foreach ($items as $i => $item) {
		siteRenderItem($item, $name . '[' . $i . ']', $i, $listDepth + 1);
	}
	echo '</div>';
	$sample = empty($items) ? '' : siteBlank($items[0]);
	echo '<template class="site-template">';
	siteRenderItem($sample, $name . '[' . $ph . ']', 0, $listDepth + 1);
	echo '</template>';
	echo '<button type="button" class="btn btn-sm btn-outline-success site-add"><i class="bi bi-plus-circle"></i> Добавить</button>';
	echo '</div>';
}

function siteRenderItem($item, $name, $index, $listDepth)
{
	echo '<div class="site-item card mb-2"><div class="card-body p-3">';
	echo '<div class="d-flex justify-content-end gap-1 mb-2">'
		. '<button type="button" class="btn btn-sm btn-outline-secondary site-up" title="Выше">&uarr;</button>'
		. '<button type="button" class="btn btn-sm btn-outline-secondary site-down" title="Ниже">&darr;</button>'
		. '<button type="button" class="btn btn-sm btn-outline-danger site-remove" title="Удалить">&times;</button>'
		. '</div>';
	if (is_array($item)) {
		foreach ($item as $k => $v) {
			siteRenderNode($v, $name . '[' . $k . ']', $k, $listDepth);
		}
	} else {
		siteRenderLeaf((string) $item, $name, 'text');
	}
	echo '</div></div>';
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title>Страница сайта: <?= $e($pageTitles[$page]) ?></title>
	<link rel="icon" type="image/png" sizes="32x32" href="/img/site/favicon-32.png">
	<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
	<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
	<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</head>
<body>
<?php require_once '../../views/menuView.php'; ?>
<div class="container mt-4 mb-5" style="max-width: 960px;">
<?php if ($toast != '') { $objToasts->viewToast($toast, $type_toast); } ?>

	<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
		<h2 class="mb-0"><?= $e($pageTitles[$page]) ?> <span class="badge bg-secondary"><?= $e(strtoupper($lang)) ?></span>
<?php if ($isCustomized): ?>
			<span class="badge bg-info text-dark fs-6">изменено</span>
<?php endif; ?>
		</h2>
		<div class="d-flex gap-2">
<?php foreach ($langs as $other): ?>
<?php if ($other !== $lang): ?>
			<a class="btn btn-outline-secondary" href="?lang=<?= $e($other) ?>&page=<?= $e($page) ?>"><i class="bi bi-translate"></i> <?= $e(strtoupper($other)) ?></a>
<?php endif; ?>
<?php endforeach; ?>
			<a class="btn btn-outline-secondary" href="/controllers/site/siteContentListController.php">К списку</a>
		</div>
	</div>

	<form method="post" action="/siteRouter.php" id="contentForm">
		<input type="hidden" name="save_site_content" value="1">
		<input type="hidden" name="csrf_token" id="csrf_token" value="<?= $e($csrfToken) ?>">
		<input type="hidden" name="lang" value="<?= $e($lang) ?>">
		<input type="hidden" name="page" value="<?= $e($page) ?>">

		<div class="alert alert-light border small">
			В текстах можно использовать HTML: <code>&lt;a href="…"&gt;</code>, <code>&lt;strong&gt;</code>, <code>&lt;em&gt;</code>, <code>&lt;br&gt;</code> и т. п.
			Только простой текст: SEO (title / description), название, меню, подпись переключателя языка, формат даты.
			Символы <code>&lt;</code> и <code>&amp;</code> как обычный текст пишите как <code>&amp;lt;</code> и <code>&amp;amp;</code>.
		</div>

<?php foreach ($content as $key => $value): ?>
		<details class="mb-3 border rounded"<?= in_array($key, ['meta', 'hero'], true) ? ' open' : '' ?>>
			<summary class="p-3 fw-semibold bg-light"><?= $e(siteLabel($key)) ?></summary>
			<div class="p-3">
<?php siteRenderNode($value, 'c[' . $key . ']', $key, 0); ?>
			</div>
		</details>
<?php endforeach; ?>

		<div class="position-sticky bottom-0 bg-white border-top py-3 d-flex gap-2">
			<button type="submit" class="btn btn-success"><i class="bi bi-save"></i> Сохранить</button>
		</div>
	</form>

<?php if ($isCustomized): ?>
	<form method="post" action="/siteRouter.php" class="mt-2" onsubmit="return confirm('Вернуть исходный текст из файла? Все изменения этой страницы будут потеряны.');">
		<input type="hidden" name="reset_site_content" value="1">
		<input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
		<input type="hidden" name="lang" value="<?= $e($lang) ?>">
		<input type="hidden" name="page" value="<?= $e($page) ?>">
		<button type="submit" class="btn btn-outline-danger"><i class="bi bi-arrow-counterclockwise"></i> Сбросить к исходному тексту</button>
	</form>
<?php endif; ?>
</div>

<script>
(function () {
	var csrf = document.getElementById('csrf_token').value;
	var counter = 0;
	var form = document.getElementById('contentForm');

	form.addEventListener('click', function (ev) {
		var btn = ev.target.closest('button');
		if (!btn) { return; }
		var item = btn.closest('.site-item');

		if (btn.classList.contains('site-add')) {
			var list = btn.closest('.site-list');
			var html = list.querySelector(':scope > .site-template').innerHTML.split(list.dataset.ph).join('n' + (++counter));
			list.querySelector(':scope > .site-items').insertAdjacentHTML('beforeend', html);
		} else if (btn.classList.contains('site-remove') && item) {
			item.remove();
		} else if (btn.classList.contains('site-up') && item && item.previousElementSibling) {
			item.parentNode.insertBefore(item, item.previousElementSibling);
		} else if (btn.classList.contains('site-down') && item && item.nextElementSibling) {
			item.parentNode.insertBefore(item.nextElementSibling, item);
		} else if (btn.classList.contains('site-image-remove')) {
			setImage(btn.closest('.site-image'), '');
		}
	});

	// Images: upload to uploads/site/, store the relative path
	function setImage(box, location) {
		var path = location ? location.replace(/^\/+/, '') : '';
		var preview = box.querySelector('.site-image-preview');
		box.querySelector('.site-image-value').value = path;
		box.querySelector('.site-image-path').textContent = path;
		preview.src = location || '';
		preview.style.display = location ? '' : 'none';
	}
	form.addEventListener('change', function (ev) {
		var field = ev.target;
		if (!field.classList.contains('site-image-file') || !field.files.length) { return; }
		var box = field.closest('.site-image');
		var fd = new FormData();
		fd.append('file', field.files[0], field.files[0].name);
		fd.append('target', 'site');
		fetch('/processing/blog/blogUploadProc.php', {method: 'POST', body: fd, credentials: 'same-origin', headers: {'X-CSRF-Token': csrf}})
			.then(function (r) { return r.json().then(function (j) { return {ok: r.ok, json: j}; }); })
			.then(function (res) {
				if (!res.ok || !res.json.location) { throw new Error(res.json.error || 'Upload failed'); }
				setImage(box, res.json.location);
			})
			.catch(function (err) { alert(err.message); })
			.then(function () { field.value = ''; });
	});

	// PHP drops fields above max_input_vars (usually 1000) silently: warn before that happens
	form.addEventListener('submit', function (ev) {
		if (form.elements.length > 900 && !confirm('Форма очень большая (' + form.elements.length + ' полей). Хостинг может отбросить часть полей. Сохранить всё равно?')) {
			ev.preventDefault();
		}
	});
})();
</script>
<script src="../../js/toasts.js"></script>
</body>
</html>
