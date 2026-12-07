<?php
// Language switch: same page in the other languages, the current one first. Vars: $s
$langs = $s->langs();
usort($langs, function ($a, $b) use ($s) {
	return ($b === $s->lang()) - ($a === $s->lang());
});
?>
<span class="lang-switch" aria-label="<?= $s->t('lang_switch_label') ?>">
<?php foreach ($langs as $lang): ?>
<?php if ($lang === $s->lang()): ?>
	<span class="lang-current"><?= $s->e(strtoupper($lang)) ?></span>
<?php else: ?>
	<a href="<?= $s->e($s->altUrl($lang)) ?>" hreflang="<?= $s->e($lang) ?>"><?= $s->e(strtoupper($lang)) ?></a>
<?php endif; ?>
<?php endforeach; ?>
</span>
