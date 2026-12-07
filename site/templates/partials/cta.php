<?php
// Closing call to action: a night panel with the avatar. Vars: $s, $ctaKey (config site.cta key, default 'default')
$ctaKey = isset($ctaKey) ? $ctaKey : 'default';
?>
<section class="section cta">
	<div class="container">
		<span class="avatar"><span class="avatar-mark"><img src="/img/site/logo-mark.svg" width="27" height="43" alt=""></span></span>
		<h2><?= $s->t('cta.title') ?></h2>
		<p><?= $s->t('cta.text') ?></p>
		<p><a class="btn" href="<?= $s->e($s->cta($ctaKey)) ?>" target="_blank" rel="noopener"><?= $s->t('cta.label') ?><span class="btn-arrow" aria-hidden="true"></span></a></p>
	</div>
</section>
