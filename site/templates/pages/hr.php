<?php
// Standalone HR service landing. No links to other site pages. Vars: $s
?>
<?php $s->partial('hero', ['ctaKey' => 'hr']); ?>
<section class="section">
	<div class="container">
		<h2><?= $s->t('pains.title') ?></h2>
		<ul class="points points-large">
<?php foreach ($s->items('pains.items') as $pain): ?>
			<li><?= $s->e($pain) ?></li>
<?php endforeach; ?>
		</ul>
	</div>
</section>
<section class="section section-alt">
	<div class="container">
		<h2><?= $s->t('service.title') ?></h2>
		<?php $s->partial('cards', ['items' => $s->items('service.items'), 'cols' => 2]); ?>
	</div>
</section>
<section class="section">
	<div class="container">
		<h2><?= $s->t('process.title') ?></h2>
		<?php $s->partial('steps', ['items' => $s->items('process.steps')]); ?>
	</div>
</section>
<section class="section section-alt">
	<div class="container">
		<h2><?= $s->t('results.title') ?></h2>
		<div class="grid grid-3 stats">
<?php foreach ($s->items('results.items') as $result): ?>
			<div class="card stat">
				<p class="stat-value"><?= $s->f($result, 'value') ?></p>
				<p><?= $s->f($result, 'label') ?></p>
			</div>
<?php endforeach; ?>
		</div>
	</div>
</section>
<section class="section">
	<div class="container">
		<?php $s->partial('faq', ['items' => $s->items('faq')]); ?>
	</div>
</section>
<?php $s->partial('cta', ['ctaKey' => 'hr']); ?>
