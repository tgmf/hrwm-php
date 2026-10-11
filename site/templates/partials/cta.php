<?php
// Call-to-action block. Vars: $s, $ctaKey (config site.cta key, default 'default')
$ctaKey = isset($ctaKey) ? $ctaKey : 'default';
?>
<section class="section cta">
	<div class="container">
		<h2><?= $s->t('cta.title') ?></h2>
		<p><?= $s->t('cta.text') ?></p>
		<a class="btn" href="<?= $s->e($s->cta($ctaKey)) ?>" target="_blank" rel="noopener"><?= $s->t('cta.label') ?></a>
	</div>
</section>
