<?php
// Cards of the latest blog posts, nothing around them (the [latest_posts] placeholder of a page body). Vars: $s
$posts = $s->latestPosts(3);
if (empty($posts)) {
	return;
}
?>
<div class="grid grid-3">
<?php foreach ($posts as $post): ?>
	<?php $s->partial('post_card', ['post' => $post]); ?>
<?php endforeach; ?>
</div>
