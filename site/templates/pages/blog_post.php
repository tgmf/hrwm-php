<?php
// Single blog post. content_html is output raw: it is sanitized on save (Blog::savePost). Vars: $s
$post = $s->blogView('post');
$translation = $s->blogView('translation');
?>
<?php if ($s->blogView('preview') && $s->blogView('is_draft')): ?>
<div class="preview-banner">Черновик / Draft</div>
<?php endif; ?>
<article class="section post">
	<div class="container post-container">
		<h1><?= $s->e($post['title']) ?></h1>
<?php if (!empty($post['published_at'])): ?>
		<p class="post-date"><time datetime="<?= $s->e(gmdate('c', strtotime($post['published_at'] . ' UTC'))) ?>"><?= $s->e($s->formatDate($post['published_at'])) ?></time></p>
<?php endif; ?>
<?php if (!empty($post['cover_image'])): ?>
		<img class="post-cover" src="/<?= $s->e(ltrim($post['cover_image'], '/')) ?>" alt="">
<?php endif; ?>
		<div class="post-content">
<?= $post['content_html'] ?>
		</div>
<?php if (!empty($post['tags'])): ?>
		<p class="post-tags"><?= $s->html('tags') ?>:
<?php foreach ($post['tags'] as $tag): ?>
			<a href="<?= $s->e($s->url('blog/tag/' . $tag['slug'])) ?>"><?= $s->e($tag['name']) ?></a>
<?php endforeach; ?>
		</p>
<?php endif; ?>
<?php if ($translation): ?>
		<p class="post-translation"><a href="<?= $s->e($s->url('blog/' . $translation['slug'], $translation['lang'])) ?>" hreflang="<?= $s->e($translation['lang']) ?>"><?= $s->html('translation_link') ?></a></p>
<?php endif; ?>
	</div>
</article>
