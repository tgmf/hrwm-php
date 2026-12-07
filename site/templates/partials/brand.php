<?php
// Logo lockup linking home: the logo uploaded in the settings (an SVG one inline, its parts styleable), else the 8rook mark; then the brand name. Vars: $s, $logo, $logoSvg
?>
<a class="brand" href="<?= $s->e($s->url('')) ?>"><?php if ($logoSvg !== null): ?><span class="brand-logo brand-logo-svg" aria-hidden="true"><?= $logoSvg ?></span><?php elseif ($logo): ?><img class="brand-logo" src="<?= $s->e($logo) ?>" alt=""><?php else: ?><span class="brand-mark" aria-hidden="true"><img src="/img/site/logo-mark.svg" width="27" height="43" alt=""></span><?php endif; ?><?= $s->t('brand') ?></a>
