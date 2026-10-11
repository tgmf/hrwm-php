<?php
// Home page. Vars: $s
$posts = $s->latestPosts(3);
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
<?php if (!empty($posts)): ?>
<section class="section section-alt">
	<div class="container">
		<h2><?= $s->t('blog.title') ?></h2>
		<div class="grid grid-3">
<?php foreach ($posts as $post): ?>
			<?php $s->partial('post_card', ['post' => $post]); ?>
<?php endforeach; ?>
		</div>
	</div>
</section>
<?php endif; ?>
<?php $s->partial('cta'); ?>
