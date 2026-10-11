<?php
// FAQ without JS. Vars: $s, $items [{q, a}]
?>
<div class="faq">
<?php foreach ($items as $item): ?>
	<details>
		<summary><?= $s->f($item, 'q') ?></summary>
		<p><?= $s->f($item, 'a') ?></p>
	</details>
<?php endforeach; ?>
</div>
