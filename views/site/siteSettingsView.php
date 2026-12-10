<?php
// views/site/siteSettingsView.php
// Public site editor: settings form. Vars: $settings, $langSettings (lang => settings of that language), $csrfToken, $toast, $type_toast
$e = function ($v) {
	return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
};
$ogImage = isset($settings['og_image']) ? (string) $settings['og_image'] : '';
$logo = isset($settings['logo']) ? (string) $settings['logo'] : '';
$ctaLabels = [
	'default' => 'Главная, «Возможности» и по умолчанию',
	'partners' => 'Страница «Партнёрам»',
	'integration' => 'Страница «Интеграция»',
	'hr' => 'HR-сервис',
];
?>
<!DOCTYPE html>
<html lang="ru">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title>Настройки сайта</title>
	<link rel="icon" type="image/png" sizes="32x32" href="/img/site/favicon-32.png">
	<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
	<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
	<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</head>
<body>
<?php require_once '../../views/menuView.php'; ?>
<div class="container mt-4 mb-5" style="max-width: 820px;">
<?php if ($toast != '') { $objToasts->viewToast($toast, $type_toast); } ?>

	<div class="d-flex justify-content-between align-items-center mb-3">
		<h2 class="mb-0"><i class="bi bi-gear"></i> Настройки сайта</h2>
		<a class="btn btn-outline-secondary" href="/controllers/site/siteContentListController.php">К страницам</a>
	</div>

	<form method="post" action="/siteRouter.php">
		<input type="hidden" name="save_site_settings" value="1">
		<input type="hidden" name="csrf_token" id="csrf_token" value="<?= $e($csrfToken) ?>">

		<h5 class="mt-4">Ссылки кнопок (Telegram)</h5>
<?php foreach ($ctaLabels as $key => $label): ?>
		<div class="mb-3">
			<div class="form-label"><?= $e($label) ?></div>
			<div class="row g-2">
<?php foreach ($langSettings as $lang => $ls): ?>
				<div class="col-md">
					<div class="input-group">
						<label class="input-group-text" for="cta_<?= $e($lang) ?>_<?= $e($key) ?>"><?= $e(strtoupper($lang)) ?></label>
						<input type="url" class="form-control" name="l[<?= $e($lang) ?>][cta][<?= $e($key) ?>]" id="cta_<?= $e($lang) ?>_<?= $e($key) ?>" required value="<?= $e(isset($ls['cta'][$key]) ? $ls['cta'][$key] : '') ?>">
					</div>
				</div>
<?php endforeach; ?>
			</div>
		</div>
<?php endforeach; ?>

		<h5 class="mt-4">Индексация</h5>
		<div class="form-check mb-3">
			<input class="form-check-input" type="checkbox" name="noindex" id="noindex" value="1"<?= !empty($settings['noindex']) ? ' checked' : '' ?>>
			<label class="form-check-label" for="noindex">Закрыть сайт от поисковиков (noindex, nofollow)</label>
			<div class="form-text">Снимите галочку, когда сайт переедет на боевой домен.</div>
		</div>

		<h5 class="mt-4">Аналитика</h5>
		<div class="mb-3">
			<label class="form-label" for="ga_id">Google Analytics 4 (Measurement ID)</label>
			<input type="text" class="form-control w-auto" name="ga_id" id="ga_id" placeholder="G-XXXXXXXXXX" pattern="[Gg]-[A-Za-z0-9]{4,20}" value="<?= $e(isset($settings['ga_id']) ? $settings['ga_id'] : '') ?>">
		</div>
		<div class="mb-3">
			<label class="form-label" for="ym_id">Яндекс Метрика (номер счётчика)</label>
			<input type="text" class="form-control w-auto" name="ym_id" id="ym_id" inputmode="numeric" pattern="\d{5,12}" placeholder="12345678" value="<?= $e(isset($settings['ym_id']) ? $settings['ym_id'] : '') ?>">
			<div class="form-text">Пусто — счётчик не подключается. Пока включён noindex, счётчики на сайт не выводятся.</div>
		</div>

		<h5 class="mt-4">Блог</h5>
		<div class="mb-3">
			<label class="form-label" for="blog_per_page">Постов на странице (1–50)</label>
			<input type="number" class="form-control w-auto" name="blog_per_page" id="blog_per_page" min="1" max="50" required value="<?= $e(isset($settings['blog_per_page']) ? $settings['blog_per_page'] : 9) ?>">
		</div>

		<h5 class="mt-4">Логотип</h5>
		<input type="hidden" name="logo" id="logo" value="<?= $e($logo) ?>">
		<input type="hidden" name="logo_png" id="logo_png" value="<?= $e(isset($settings['logo_png']) ? $settings['logo_png'] : '') ?>">
		<div class="d-flex align-items-center gap-3 mb-3" data-image-picker="logo" data-target="logo">
			<img data-preview src="<?= $logo !== '' ? '/' . $e(ltrim($logo, '/')) : '' ?>" alt="" style="max-height:60px;max-width:200px;<?= $logo === '' ? 'display:none;' : '' ?>" class="border rounded">
			<input type="file" class="form-control w-auto" data-file accept="image/svg+xml,image/jpeg,image/png,image/webp,image/gif">
			<button type="button" class="btn btn-outline-danger btn-sm" data-remove<?= $logo === '' ? ' style="display:none"' : '' ?>>Убрать</button>
		</div>
		<div class="form-text mb-4">Показывается в шапке рядом с названием и используется как иконка сайта (favicon). Лучше SVG: он встраивается в страницу целиком, id и классы его элементов сохраняются, их можно анимировать; PNG для iOS и соцсетей сделается из него сам. Или квадратный PNG от 256×256 с прозрачным фоном.</div>

		<h5 class="mt-4">Картинка для соцсетей (og:image)</h5>
		<input type="hidden" name="og_image" id="og_image" value="<?= $e($ogImage) ?>">
		<div class="d-flex align-items-center gap-3 mb-3" data-image-picker="og_image">
			<img data-preview src="<?= $ogImage !== '' ? '/' . $e(ltrim($ogImage, '/')) : '' ?>" alt="" style="max-height:100px;max-width:200px;<?= $ogImage === '' ? 'display:none;' : '' ?>" class="border rounded">
			<input type="file" class="form-control w-auto" data-file accept="image/jpeg,image/png,image/webp,image/gif">
			<button type="button" class="btn btn-outline-danger btn-sm" data-remove<?= $ogImage === '' ? ' style="display:none"' : '' ?>>Убрать</button>
		</div>
		<div class="form-text mb-4">Показывается при публикации ссылки на сайт. Рекомендуется 1200×630.</div>

		<h5 class="mt-4">Свой код</h5>
<?php foreach (['head_code' => 'В конце &lt;head&gt; (после стилей сайта)', 'body_code' => 'В конце &lt;body&gt; (после скриптов сайта)'] as $key => $label): ?>
<?php foreach ($langSettings as $lang => $ls): ?>
		<div class="mb-3">
			<label class="form-label" for="<?= $e($key) ?>_<?= $e($lang) ?>"><?= $label ?> — <?= $e(strtoupper($lang)) ?></label>
			<textarea class="form-control font-monospace" name="l[<?= $e($lang) ?>][<?= $e($key) ?>]" id="<?= $e($key) ?>_<?= $e($lang) ?>" rows="8" spellcheck="false"><?= $e(isset($ls[$key]) ? $ls[$key] : '') ?></textarea>
		</div>
<?php endforeach; ?>
<?php endforeach; ?>
		<div class="form-text mb-4">Выводится на всех страницах сайта на своём языке как есть. Можно только целые теги &lt;style&gt;, &lt;script&gt;, &lt;link&gt;, &lt;meta&gt;, &lt;noscript&gt; и комментарии, до 16 КБ в каждом поле. Скрипт выполнится у каждого посетителя — вставляйте только проверенный код. Например, анимация логотипа: CSS для классов из его SVG.</div>

		<button type="submit" class="btn btn-success"><i class="bi bi-save"></i> Сохранить</button>
	</form>
</div>

<script>
(function () {
	var csrf = document.getElementById('csrf_token').value;
	var logoPng = document.getElementById('logo_png');

	function upload(file, name, target) {
		var fd = new FormData();
		fd.append('file', file, name);
		fd.append('target', target);
		return fetch('/processing/blog/blogUploadProc.php', {method: 'POST', body: fd, credentials: 'same-origin', headers: {'X-CSRF-Token': csrf}})
			.then(function (r) { return r.json().then(function (j) { return {ok: r.ok, json: j}; }); })
			.then(function (res) {
				if (!res.ok || !res.json.location) { throw new Error(res.json.error || 'Upload failed'); }
				return res.json.location;
			});
	}

	// Square PNG of an SVG (the stored, cleaned one), the drawing centred: for apple-touch-icon and og image
	function svgToPng(location, size) {
		return fetch(location, {credentials: 'same-origin'}).then(function (r) { return r.text(); }).then(function (text) {
			var svg = new DOMParser().parseFromString(text, 'image/svg+xml').documentElement;
			var w = parseFloat(svg.getAttribute('width')), h = parseFloat(svg.getAttribute('height'));
			if (!svg.getAttribute('viewBox') && w && h) { svg.setAttribute('viewBox', '0 0 ' + w + ' ' + h); }
			svg.setAttribute('width', size);
			svg.setAttribute('height', size);
			svg.setAttribute('preserveAspectRatio', 'xMidYMid meet');
			var url = URL.createObjectURL(new Blob([new XMLSerializer().serializeToString(svg)], {type: 'image/svg+xml'}));
			return new Promise(function (resolve, reject) {
				var img = new Image();
				img.onload = function () {
					var canvas = document.createElement('canvas');
					canvas.width = canvas.height = size;
					canvas.getContext('2d').drawImage(img, 0, 0, size, size);
					URL.revokeObjectURL(url);
					canvas.toBlob(function (blob) { blob ? resolve(blob) : reject(new Error('PNG failed')); }, 'image/png');
				};
				img.onerror = function () { URL.revokeObjectURL(url); reject(new Error('Cannot draw the SVG')); };
				img.src = url;
			});
		});
	}

	document.querySelectorAll('[data-image-picker]').forEach(function (picker) {
		var input = document.getElementById(picker.getAttribute('data-image-picker'));
		var target = picker.getAttribute('data-target') || 'site';
		var preview = picker.querySelector('[data-preview]');
		var remove = picker.querySelector('[data-remove]');

		function setImage(location, png) {
			input.value = location ? location.replace(/^\/+/, '') : '';
			preview.src = location || '';
			preview.style.display = location ? '' : 'none';
			remove.style.display = location ? '' : 'none';
			if (target === 'logo') { logoPng.value = png ? png.replace(/^\/+/, '') : ''; }
		}

		picker.querySelector('[data-file]').addEventListener('change', function () {
			if (!this.files.length) { return; }
			var field = this;
			upload(field.files[0], field.files[0].name, target)
				.then(function (location) {
					if (!/\.svg$/i.test(location)) { return setImage(location); }
					return svgToPng(location, 180)
						.then(function (blob) { return upload(blob, 'logo.png', 'site'); })
						.then(function (png) { setImage(location, png); });
				})
				.catch(function (err) { alert(err.message); })
				.then(function () { field.value = ''; });
		});
		remove.addEventListener('click', function () { setImage(''); });
	});
})();
</script>
<script src="../../js/toasts.js"></script>
</body>
</html>
