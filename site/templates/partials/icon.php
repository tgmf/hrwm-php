<?php
// Generic icon (drawn by css/site.css with a mask): editor|form|ai|calendar|broadcast|chart; anything else -> dot.
// Vars: $s, $name
$name = isset($name) && preg_match('/^[a-z]+$/', $name) ? $name : 'dot';
?>
<span class="icon icon-<?= $s->e($name) ?>" aria-hidden="true"></span>
