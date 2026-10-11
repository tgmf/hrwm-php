<?php
// Latest blog posts block of the file-based home page: section, heading and the cards. Vars: $s
if (empty($s->latestPosts(3))) {
	return;
}
?>
<section class="section section-alt">
	<div class="container">
<?php if (is_string($s->get('blog.title'))): ?>
		<h2><?= $s->t('blog.title') ?></h2>
<?php endif; ?>
		<?php $s->partial('latest_posts_grid'); ?>
	</div>
</section>
