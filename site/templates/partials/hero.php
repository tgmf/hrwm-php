<?php
// Page hero. Vars: $s, $ctaKey (config site.cta key, default 'default')
$ctaKey = isset($ctaKey) ? $ctaKey : 'default';
?>
<section class="hero">
	<div class="container">
		<h1><?= $s->t('hero.title') ?></h1>
		<p class="hero-subtitle"><?= $s->t('hero.subtitle') ?></p>
		<a class="btn" href="<?= $s->e($s->cta($ctaKey)) ?>" target="_blank" rel="noopener"><?= $s->t('hero.cta_label') ?><span class="btn-arrow" aria-hidden="true"></span></a>
	</div>
</section>
