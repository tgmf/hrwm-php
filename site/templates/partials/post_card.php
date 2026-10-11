<?php
// Blog post card. Vars: $s, $post {slug, title, excerpt, cover_image, published_at (UTC)}
$postUrl = $s->url('blog/' . $post['slug']);
$date = !empty($post['published_at']) ? date((string) $s->get('date_format'), strtotime($post['published_at'] . ' UTC')) : '';
?>
<article class="card post-card">
<?php if (!empty($post['cover_image'])): ?>
	<a href="<?= $s->e($postUrl) ?>"><img src="/<?= $s->e($post['cover_image']) ?>" alt="" loading="lazy"></a>
<?php endif; ?>
	<h3><a href="<?= $s->e($postUrl) ?>"><?= $s->e($post['title']) ?></a></h3>
<?php if ($date !== ''): ?>
	<p class="post-date"><?= $s->e($date) ?></p>
<?php endif; ?>
<?php if (!empty($post['excerpt'])): ?>
	<p><?= $s->e($post['excerpt']) ?></p>
<?php endif; ?>
	<a href="<?= $s->e($postUrl) ?>"><?= $s->t('read_more') ?></a>
</article>
