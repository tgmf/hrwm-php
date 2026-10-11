<?php
// Features page: capability groups + usage scenarios. Vars: $s
$groups = $s->items('groups');
$scenarios = $s->items('scenarios');
?>
<?php $s->partial('hero'); ?>
<nav class="page-nav" aria-label="<?= $s->t('hero.title') ?>">
	<div class="container">
<?php foreach ($groups as $group): ?>
		<a href="#<?= $s->f($group, 'id') ?>"><?= $s->f($group, 'title') ?></a>
<?php endforeach; ?>
<?php foreach ($scenarios as $scenario): ?>
		<a href="#<?= $s->f($scenario, 'id') ?>"><?= $s->f($scenario, 'title') ?></a>
<?php endforeach; ?>
	</div>
</nav>
<?php foreach ($groups as $i => $group): ?>
<section class="section<?= $i % 2 ? ' section-alt' : '' ?>" id="<?= $s->f($group, 'id') ?>">
	<div class="container">
		<h2><?= $s->f($group, 'title') ?></h2>
		<p class="intro"><?= $s->f($group, 'intro') ?></p>
		<?php $s->partial('cards', ['items' => isset($group['items']) ? $group['items'] : [], 'cols' => 2]); ?>
	</div>
</section>
<?php endforeach; ?>
<?php foreach ($scenarios as $i => $scenario): ?>
<?php $image = $s->image(isset($scenario['image']) ? $scenario['image'] : ''); ?>
<section class="section scenario<?= $i % 2 ? '' : ' section-alt' ?>" id="<?= $s->f($scenario, 'id') ?>">
	<div class="container">
		<h2><?= $s->f($scenario, 'title') ?></h2>
		<p class="intro"><?= $s->f($scenario, 'problem') ?></p>
		<div class="scenario-body">
			<?php $s->partial('steps', ['items' => isset($scenario['steps']) ? $scenario['steps'] : []]); ?>
<?php if ($image): ?>
			<img src="<?= $s->e($image) ?>" alt="<?= $s->f($scenario, 'title') ?>" loading="lazy">
<?php endif; ?>
		</div>
		<p class="result"><?= $s->f($scenario, 'result') ?></p>
	</div>
</section>
<?php endforeach; ?>
<?php $s->partial('cta'); ?>
