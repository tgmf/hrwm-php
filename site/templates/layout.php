<?php
// Main layout. Vars: $s (PublicSite), $body (rendered page)
$meta = $s->meta();
?>
<!DOCTYPE html>
<html lang="<?= $s->e($s->lang()) ?>">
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
	<link rel="icon" type="image/png" sizes="32x32" href="/img/site/favicon-32.png">
	<link rel="icon" type="image/png" sizes="256x256" href="/img/site/favicon-256.png">
	<link rel="apple-touch-icon" href="/img/site/favicon-180.png">
	<link rel="stylesheet" href="/css/site.css">
</head>
<body>
<header class="site-header">
	<div class="container header-inner">
		<a class="brand" href="<?= $s->e($s->url('')) ?>"><?= $s->t('brand') ?></a>
		<button class="menu-toggle" type="button" aria-expanded="false" aria-controls="site-nav" aria-label="Menu">&#9776;</button>
		<nav id="site-nav" class="site-nav">
<?php foreach ($s->items('nav') as $item): ?>
			<a href="<?= $s->e($s->url(isset($item['route']) ? $item['route'] : '')) ?>"><?= $s->e(isset($item['label']) ? $item['label'] : '[TODO nav]') ?></a>
<?php endforeach; ?>
			<?php $s->partial('lang_switch'); ?>
		</nav>
	</div>
</header>
<main>
<?= $body ?>
</main>
<footer class="site-footer">
	<div class="container">
		<p><?= $s->t('footer_text') ?></p>
	</div>
</footer>
<script src="/js/site.js"></script>
</body>
</html>
