<?php
// Price list: cards on mobile, a row on desktop. Vars: $s (content under 'plans')
?>
<section class="section section-alt" id="plans">
	<div class="container">
		<h2><?= $s->t('plans.title') ?></h2>
		<div class="grid grid-4 plans">
<?php foreach ($s->items('plans.plans') as $plan): ?>
			<div class="card plan">
				<h3><?= $s->f($plan, 'name') ?></h3>
				<p class="plan-price"><?= $s->f($plan, 'price') ?> <small><?= $s->t('plans.labels.price_period') ?></small></p>
				<dl>
					<dt><?= $s->t('plans.labels.setup') ?></dt><dd><?= $s->f($plan, 'setup') ?></dd>
					<dt><?= $s->t('plans.labels.subscribers') ?></dt><dd><?= $s->f($plan, 'subscribers') ?></dd>
					<dt><?= $s->t('plans.labels.overage') ?></dt><dd><?= $s->f($plan, 'overage') ?></dd>
				</dl>
<?php if (!empty($plan['features']) && is_array($plan['features'])): ?>
				<p class="plan-features-label"><?= $s->t('plans.labels.features') ?></p>
				<ul class="points">
<?php foreach ($plan['features'] as $feature): ?>
					<li><?= $s->e($feature) ?></li>
<?php endforeach; ?>
				</ul>
<?php endif; ?>
			</div>
<?php endforeach; ?>
		</div>
		<p class="note"><?= $s->t('plans.note') ?></p>
	</div>
</section>
