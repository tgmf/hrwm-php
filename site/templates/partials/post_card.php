<?php
// Blog post card: cover (the post's image, or the drawn night cover), date and tags, title, excerpt, "Read".
// Vars: $s, $post {id, slug, title, excerpt, cover_image, published_at (UTC), tags[], ab_variant (post under an A/B test)}
$postUrl = $s->url('blog/' . $post['slug']);
?>
<article class="post-card"<?= isset($post['ab_variant']) ? ' data-ab-test="post-' . (int) $post['id'] . '" data-ab-variant="' . $s->e($post['ab_variant']) . '"' : '' ?>>
<?php if (!empty($post['cover_image'])): ?>
	<a class="post-card-cover has-image" href="<?= $s->e($postUrl) ?>" tabindex="-1" aria-hidden="true"><img src="/<?= $s->e(ltrim($post['cover_image'], '/')) ?>" alt="" loading="lazy"></a>
<?php else: ?>
	<a class="post-card-cover" href="<?= $s->e($postUrl) ?>" tabindex="-1" aria-hidden="true"><img class="cover-arm" src="/img/site/arm-cover.svg" width="384" height="200" alt=""><span class="cover-dots"></span></a>
<?php endif; ?>
	<div class="post-card-body">
<?php if (!empty($post['published_at']) || !empty($post['tags'])): ?>
		<p class="post-meta">
<?php if (!empty($post['published_at'])): ?>
			<?= $s->e($s->formatDate($post['published_at'])) ?>
<?php endif; ?>
<?php if (!empty($post['tags'])): ?>
			<?= !empty($post['published_at']) ? '&middot;' : '' ?> <span class="post-tags"><?php foreach ($post['tags'] as $i => $tag): ?><?= $i ? ', ' : '' ?><a href="<?= $s->e($s->url('blog/tag/' . $tag['slug'])) ?>"><?= $s->e($tag['name']) ?></a><?php endforeach; ?></span>
<?php endif; ?>
		</p>
<?php endif; ?>
		<h3><a href="<?= $s->e($postUrl) ?>"><?= $s->e($post['title']) ?></a></h3>
<?php if (!empty($post['excerpt'])): ?>
		<p class="post-excerpt"><?= $s->e($post['excerpt']) ?></p>
<?php endif; ?>
		<a class="post-read" href="<?= $s->e($postUrl) ?>"><?= $s->html('read_more') ?><span class="btn-arrow arrow-16" aria-hidden="true"></span></a>
	</div>
</article>
