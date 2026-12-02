<?php
// Blog list and tag page. Vars: $s
$tag = $s->blogView('tag');
$posts = $s->blogView('posts');
?>
<section class="hero hero-compact">
	<div class="container">
		<h1><?= $tag ? $s->e($tag['name']) : $s->html('hero.title') ?></h1>
	</div>
</section>
<section class="section">
	<div class="container">
<?php if (empty($posts)): ?>
		<p class="intro"><?= $s->html('no_posts') ?></p>
<?php else: ?>
		<div class="grid grid-3">
<?php foreach ($posts as $post): ?>
			<?php $s->partial('post_card', ['post' => $post]); ?>
<?php endforeach; ?>
		</div>
		<?php $s->partial('pagination', ['page' => $s->blogView('page'), 'pages' => $s->blogView('pages'), 'base' => $s->blogView('base')]); ?>
<?php endif; ?>
	</div>
</section>
