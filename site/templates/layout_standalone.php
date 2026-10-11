<?php
// Standalone layout for /hr: own minimal header/footer, no product navigation.
// Vars: $s (PublicSite), $body (rendered page)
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
		<span class="brand"><?= $s->t('brand') ?></span>
		<nav class="site-nav site-nav-static">
			<?php $s->partial('lang_switch'); ?>
			<a class="btn btn-small" href="<?= $s->e($s->cta('hr')) ?>" target="_blank" rel="noopener"><?= $s->t('hero.cta_label') ?></a>
		</nav>
	</div>
</header>
<main>
<?= $body ?>
</main>
<footer class="site-footer">
	<div class="container">
		<p><?= is_string($s->get('footer_text')) ? $s->t('footer_text') : '&copy; ' . $s->t('brand') ?></p>
	</div>
</footer>
</body>
</html>
