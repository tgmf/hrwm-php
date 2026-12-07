<?php
// Numbered process. Vars: $s, $items: plain strings or [{title, text}], $flow (true: the horizontal row of the home page)
$flow = !empty($flow);
?>
<ol class="steps<?= $flow ? ' steps-flow' : '' ?>">
<?php foreach ($items as $item): ?>
	<li>
<?php if (is_array($item)): ?>
		<strong><?= $s->f($item, 'title') ?></strong>
		<span><?= $s->f($item, 'text') ?></span>
<?php else: ?>
		<span><?= $s->e($item) ?></span>
<?php endif; ?>
	</li>
<?php endforeach; ?>
</ol>
