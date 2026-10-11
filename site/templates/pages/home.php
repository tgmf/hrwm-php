<?php
// Home page. Vars: $s
?>
<?php $s->partial('hero'); ?>
<section class="section">
	<div class="container">
		<h2><?= $s->t('capabilities.title') ?></h2>
		<?php $s->partial('cards', ['items' => $s->items('capabilities.items'), 'cols' => 3]); ?>
	</div>
</section>
<section class="section section-alt">
	<div class="container">
		<h2><?= $s->t('scenarios.title') ?></h2>
		<?php $s->partial('cards', ['items' => $s->items('scenarios.items'), 'cols' => 3]); ?>
	</div>
</section>
<section class="section">
	<div class="container">
		<h2><?= $s->t('offers.title') ?></h2>
		<?php $s->partial('cards', ['items' => $s->items('offers.items'), 'cols' => 2]); ?>
	</div>
</section>
<?php $s->partial('latest_posts'); ?>
<?php $s->partial('cta'); ?>
