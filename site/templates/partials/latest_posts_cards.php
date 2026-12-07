<?php
// Cards of the latest blog posts with no wrapper, for a grid that holds other cards too (home page blog row;
// the [latest_posts:N] placeholder of a page body). Vars: $s, $limit (1..6, default 3)
$limit = isset($limit) ? max(1, min(6, (int) $limit)) : 3;
foreach ($s->latestPosts($limit) as $post) {
	$s->partial('post_card', ['post' => $post]);
}
