<?php
// Blog post card. Vars: $s, $post {id, slug, title, excerpt, cover_image, published_at (UTC), tags[], ab_variant (post under an A/B test)}
$postUrl = $s->url('blog/' . $post['slug']);
?>
<article class="card post-card"<?= isset($post['ab_variant']) ? ' data-ab-test="post-' . (int) $post['id'] . '" data-ab-variant="' . $s->e($post['ab_variant']) . '"' : '' ?>>
<?php if (!empty($post['cover_image'])): ?>
	<a href="<?= $s->e($postUrl) ?>"><img src="/<?= $s->e(ltrim($post['cover_image'], '/')) ?>" alt="" loading="lazy"></a>
<?php endif; ?>
	<h3><a href="<?= $s->e($postUrl) ?>"><?= $s->e($post['title']) ?></a></h3>
<?php if (!empty($post['published_at'])): ?>
	<p class="post-date"><?= $s->e($s->formatDate($post['published_at'])) ?></p>
<?php endif; ?>
<?php if (!empty($post['excerpt'])): ?>
	<p><?= $s->e($post['excerpt']) ?></p>
<?php endif; ?>
<?php if (!empty($post['tags'])): ?>
	<p class="post-tags">
<?php foreach ($post['tags'] as $tag): ?>
		<a href="<?= $s->e($s->url('blog/tag/' . $tag['slug'])) ?>"><?= $s->e($tag['name']) ?></a>
<?php endforeach; ?>
	</p>
<?php endif; ?>
	<a href="<?= $s->e($postUrl) ?>"><?= $s->html('read_more') ?></a>
</article>
