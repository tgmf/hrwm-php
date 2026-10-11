<?php
// Icon/title/text grid. Vars: $s, $items [{title, text, icon?, points[]?, route?}], $cols (2|3, default 3)
$cols = isset($cols) ? (int) $cols : 3;
?>
<div class="grid grid-<?= $cols ?>">
<?php foreach ($items as $item): ?>
	<div class="card">
<?php if (!empty($item['icon'])): ?>
		<div class="card-icon"><?php $s->partial('icon', ['name' => $item['icon']]); ?></div>
<?php endif; ?>
<?php if (!empty($item['route'])): ?>
		<h3><a href="<?= $s->e($s->url($item['route'])) ?>"><?= $s->f($item, 'title') ?></a></h3>
<?php else: ?>
		<h3><?= $s->f($item, 'title') ?></h3>
<?php endif; ?>
		<p><?= $s->f($item, 'text') ?></p>
<?php if (!empty($item['points']) && is_array($item['points'])): ?>
		<ul class="points">
<?php foreach ($item['points'] as $point): ?>
			<li><?= $s->e($point) ?></li>
<?php endforeach; ?>
		</ul>
<?php endif; ?>
	</div>
<?php endforeach; ?>
</div>
