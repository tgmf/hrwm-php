<?php
// Price list: cards on mobile, a row on desktop. Vars: $s (content under 'plans')
?>
<section class="section section-alt" id="plans">
	<div class="container">
		<h2><?= $s->html('plans.title') ?></h2>
		<div class="grid grid-4 plans">
<?php foreach ($s->items('plans.plans') as $plan): ?>
			<div class="card plan">
				<h3><?= $s->fh($plan, 'name') ?></h3>
				<p class="plan-price"><?= $s->fh($plan, 'price') ?> <small><?= $s->html('plans.labels.price_period') ?></small></p>
				<dl>
					<dt><?= $s->html('plans.labels.setup') ?></dt><dd><?= $s->fh($plan, 'setup') ?></dd>
					<dt><?= $s->html('plans.labels.subscribers') ?></dt><dd><?= $s->fh($plan, 'subscribers') ?></dd>
					<dt><?= $s->html('plans.labels.overage') ?></dt><dd><?= $s->fh($plan, 'overage') ?></dd>
				</dl>
<?php if (!empty($plan['features']) && is_array($plan['features'])): ?>
				<p class="plan-features-label"><?= $s->html('plans.labels.features') ?></p>
				<ul class="points">
<?php foreach ($plan['features'] as $i => $feature): ?>
					<li><?= $s->fh($plan['features'], $i) ?></li>
<?php endforeach; ?>
				</ul>
<?php endif; ?>
			</div>
<?php endforeach; ?>
		</div>
		<p class="note"><?= $s->html('plans.note') ?></p>
	</div>
</section>
