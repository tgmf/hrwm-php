<?php
// The layout of every page. Vars: $s (PublicSite), $body (rendered page).
// The header follows the page's flags: main navigation shown or not, optional button.
$meta = $s->meta();
$analytics = $s->analytics();
$flags = $s->pageFlags();
$navItems = $s->navItems();
$logo = $s->logo();
$ab = $s->abExposure();	// A/B test of the post page, read by js/site.js for the counters
?>
<!DOCTYPE html>
<html lang="<?= $s->e($s->lang()) ?>"<?= $analytics['ym'] !== '' ? ' data-ym="' . (int) $analytics['ym'] . '"' : '' ?><?= $ab ? ' data-ab-test="' . $s->e($ab['test']) . '" data-ab-variant="' . $s->e($ab['variant']) . '"' : '' ?>>
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title><?= $s->e($meta['title']) ?></title>
	<meta name="description" content="<?= $s->e($meta['description']) ?>">
<?php if ($meta['noindex']): ?>
	<meta name="robots" content="noindex,nofollow">
<?php endif; ?>
	<link rel="canonical" href="<?= $s->e($meta['canonical']) ?>">
<?php foreach ($meta['alternates'] as $hreflang => $href): ?>
	<link rel="alternate" hreflang="<?= $s->e($hreflang) ?>" href="<?= $s->e($href) ?>">
<?php endforeach; ?>
	<meta property="og:title" content="<?= $s->e($meta['title']) ?>">
	<meta property="og:description" content="<?= $s->e($meta['description']) ?>">
	<meta property="og:type" content="<?= $s->e($meta['type']) ?>">
	<meta property="og:url" content="<?= $s->e($meta['canonical']) ?>">
<?php if (!empty($meta['published_time'])): ?>
	<meta property="article:published_time" content="<?= $s->e($meta['published_time']) ?>">
<?php endif; ?>
<?php if ($meta['image']): ?>
	<meta property="og:image" content="<?= $s->e($meta['image']) ?>">
<?php endif; ?>
<?php if ($logo): ?>
	<link rel="icon" href="<?= $s->e($logo) ?>">
	<link rel="apple-touch-icon" href="<?= $s->e($logo) ?>">
<?php else: ?>
	<link rel="icon" type="image/png" sizes="32x32" href="/img/site/favicon-32.png">
	<link rel="icon" type="image/png" sizes="256x256" href="/img/site/favicon-256.png">
	<link rel="apple-touch-icon" href="/img/site/favicon-180.png">
<?php endif; ?>
	<link rel="stylesheet" href="/css/site.css">
<?php if ($analytics['ym'] !== ''): ?>
	<!-- Yandex Metrica (current tag.js code) -->
	<script>
		(function(m,e,t,r,i,k,a){m[i]=m[i]||function(){(m[i].a=m[i].a||[]).push(arguments)};
		m[i].l=1*new Date();
		for (var j = 0; j < document.scripts.length; j++) {if (document.scripts[j].src === r) { return; }}
		k=e.createElement(t),a=e.getElementsByTagName(t)[0],k.async=1,k.src=r,a.parentNode.insertBefore(k,a)})
		(window, document, 'script', 'https://mc.yandex.ru/metrika/tag.js?id=<?= (int) $analytics['ym'] ?>', 'ym');
		ym(<?= (int) $analytics['ym'] ?>, 'init', {ssr: true, webvisor: true, clickmap: true, accurateTrackBounce: true, trackLinks: true});
	</script>
<?php endif; ?>
<?php if ($analytics['ga'] !== ''): ?>
	<!-- Google Analytics 4 -->
	<script async src="https://www.googletagmanager.com/gtag/js?id=<?= $s->e($analytics['ga']) ?>"></script>
	<script>
		window.dataLayer = window.dataLayer || [];
		function gtag(){dataLayer.push(arguments);}
		gtag('js', new Date());
		gtag('config', <?= json_encode($analytics['ga']) ?>);
	</script>
<?php endif; ?>
</head>
<body>
<?php if ($analytics['ym'] !== ''): ?>
<noscript><div><img src="https://mc.yandex.ru/watch/<?= (int) $analytics['ym'] ?>" style="position:absolute; left:-9999px;" alt=""></div></noscript>
<?php endif; ?>
<header class="site-header">
	<div class="container header-inner">
		<a class="brand" href="<?= $s->e($s->url('')) ?>"><?php if ($logo): ?><img class="brand-logo" src="<?= $s->e($logo) ?>" alt=""><?php endif; ?><?= $s->t('brand') ?></a>
<?php if ($flags['show_menu'] && !empty($navItems)): ?>
		<button class="menu-toggle" type="button" aria-expanded="false" aria-controls="site-nav" aria-label="Menu">&#9776;</button>
<?php endif; ?>
		<nav id="site-nav" class="site-nav<?= $flags['show_menu'] && !empty($navItems) ? '' : ' site-nav-static' ?>">
<?php if ($flags['show_menu']): ?>
<?php foreach ($navItems as $item): ?>
			<a href="<?= $s->e($item['url']) ?>"><?= $s->e($item['label']) ?></a>
<?php endforeach; ?>
<?php endif; ?>
			<?php $s->partial('lang_switch'); ?>
<?php if ($flags['button_label'] !== ''): ?>
			<a class="btn btn-small" href="<?= $s->e($flags['button_url']) ?>" target="_blank" rel="noopener"><?= $s->e($flags['button_label']) ?></a>
<?php endif; ?>
		</nav>
	</div>
</header>
<main>
<?= $body ?>
</main>
<footer class="site-footer">
	<div class="container">
		<p><?= $s->html('footer_text') ?></p>
	</div>
</footer>
<script src="/js/site.js"></script>
</body>
</html>
