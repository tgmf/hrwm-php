<?php
// Language switch: same page in the other languages. Vars: $s
?>
<span class="lang-switch" aria-label="<?= $s->t('lang_switch_label') ?>">
<?php foreach ($s->langs() as $lang): ?>
<?php if ($lang === $s->lang()): ?>
	<span class="lang-current"><?= $s->e(strtoupper($lang)) ?></span>
<?php else: ?>
	<a href="<?= $s->e($s->altUrl($lang)) ?>" hreflang="<?= $s->e($lang) ?>"><?= $s->e(strtoupper($lang)) ?></a>
<?php endif; ?>
<?php endforeach; ?>
</span>
