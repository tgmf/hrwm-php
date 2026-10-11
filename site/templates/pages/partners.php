<?php
// Partner program. Vars: $s. Commission is shown only as the content text, no numbers here.
?>
<?php $s->partial('hero', ['ctaKey' => 'partners']); ?>
<section class="section">
	<div class="container">
		<h2><?= $s->t('models.title') ?></h2>
		<?php $s->partial('cards', ['items' => $s->items('models.items'), 'cols' => 2]); ?>
	</div>
</section>
<section class="section section-alt">
	<div class="container">
		<h2><?= $s->t('commission.title') ?></h2>
		<p class="intro"><?= $s->t('commission.text') ?></p>
	</div>
</section>
<section class="section">
	<div class="container">
		<h2><?= $s->t('how.title') ?></h2>
		<?php $s->partial('steps', ['items' => $s->items('how.steps')]); ?>
	</div>
</section>
<?php $s->partial('plans'); ?>
<section class="section">
	<div class="container">
		<?php $s->partial('faq', ['items' => $s->items('faq')]); ?>
	</div>
</section>
<?php $s->partial('cta', ['ctaKey' => 'partners']); ?>
