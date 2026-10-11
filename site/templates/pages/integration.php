<?php
// Direct B2B bot integration. Vars: $s
?>
<?php $s->partial('hero', ['ctaKey' => 'integration']); ?>
<section class="section">
	<div class="container">
		<h2><?= $s->t('what.title') ?></h2>
		<?php $s->partial('cards', ['items' => $s->items('what.items'), 'cols' => 2]); ?>
	</div>
</section>
<section class="section section-alt">
	<div class="container">
		<h2><?= $s->t('process.title') ?></h2>
		<?php $s->partial('steps', ['items' => $s->items('process.steps')]); ?>
	</div>
</section>
<section class="section">
	<div class="container">
		<h2><?= $s->t('support.title') ?></h2>
		<?php $s->partial('cards', ['items' => $s->items('support.items'), 'cols' => 3]); ?>
	</div>
</section>
<?php $s->partial('plans'); ?>
<section class="section">
	<div class="container">
		<?php $s->partial('faq', ['items' => $s->items('faq')]); ?>
	</div>
</section>
<?php $s->partial('cta', ['ctaKey' => 'integration']); ?>
