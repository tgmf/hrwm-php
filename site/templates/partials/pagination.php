<?php
// Pagination for blog lists. Vars: $s, $page, $pages, $base (URL of page 1, without query)
if ($pages <= 1) {
	return;
}
$pageUrl = function ($n) use ($base) {
	return $n === 1 ? $base : $base . '?page=' . $n;
};
?>
<nav class="pagination" aria-label="Pagination">
<?php if ($page > 1): ?>
	<a href="<?= $s->e($pageUrl($page - 1)) ?>" rel="prev"><?= $s->html('prev') ?></a>
<?php endif; ?>
<?php for ($n = 1; $n <= $pages; $n++): ?>
<?php if ($n === $page): ?>
	<span class="page-current" aria-current="page"><?= $n ?></span>
<?php elseif ($n === 1 || $n === $pages || abs($n - $page) <= 2): ?>
	<a href="<?= $s->e($pageUrl($n)) ?>"><?= $n ?></a>
<?php elseif (abs($n - $page) === 3): ?>
	<span class="page-gap">&hellip;</span>
<?php endif; ?>
<?php endfor; ?>
<?php if ($page < $pages): ?>
	<a href="<?= $s->e($pageUrl($page + 1)) ?>" rel="next"><?= $s->html('next') ?></a>
<?php endif; ?>
</nav>
