<?php
// 404 page. Vars: $s
?>
<section class="hero">
	<div class="container">
		<h1><?= $s->html('not_found.title') ?></h1>
		<p class="hero-subtitle"><?= $s->html('not_found.text') ?></p>
		<a class="btn" href="<?= $s->e($s->url('')) ?>"><?= $s->html('not_found.home') ?></a>
	</div>
</section>
