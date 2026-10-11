<?php
// 404 page. Vars: $s
?>
<section class="hero">
	<div class="container">
		<h1><?= $s->t('not_found.title') ?></h1>
		<p class="hero-subtitle"><?= $s->t('not_found.text') ?></p>
		<a class="btn" href="<?= $s->e($s->url('')) ?>"><?= $s->t('not_found.home') ?></a>
	</div>
</section>
