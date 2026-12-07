<?php
// Home page. Vars: $s
// Sections: hero with the assistant, why 8rook, use cases, how it works, ways to work with us, blog, closing CTA.
$arrow = '<span class="btn-arrow" aria-hidden="true"></span>';
$link = function ($item) use ($s) {
	return isset($item['cta']) && is_string($item['cta']) ? $s->cta($item['cta']) : $s->url(isset($item['route']) && is_string($item['route']) ? $item['route'] : '');
};
$external = function ($item) {
	return isset($item['cta']) ? ' target="_blank" rel="noopener"' : '';
};
?>
<section class="hero-home">
	<div class="container hero-home-inner">
		<div class="hero-copy">
			<p class="chip chip-accent hero-badge"><?= $s->t('hero.badge') ?></p>
			<h1><?= $s->t('hero.title') ?> <span class="accent"><?= $s->t('hero.title_accent') ?></span></h1>
			<p class="hero-lead"><?= $s->t('hero.subtitle') ?></p>
			<ul class="chips hero-chips">
<?php foreach ($s->items('hero.chips') as $chip): ?>
				<li class="chip"><?= $s->e($chip) ?></li>
<?php endforeach; ?>
			</ul>
			<div class="hero-ctas">
				<a class="btn" href="<?= $s->e($s->cta()) ?>" target="_blank" rel="noopener"><?= $s->t('hero.cta_label') ?><?= $arrow ?></a>
				<a class="btn btn-ghost" href="#how"><?= $s->t('hero.secondary_label') ?></a>
			</div>
		</div>
		<div class="hero-stage" aria-hidden="true">
			<div class="hero-visual">
				<div class="hero-halo"></div>
				<img class="hero-arms" src="/img/site/arms-hero.svg" width="532" height="676" alt="">
				<div class="phone">
					<div class="phone-screen">
						<div class="chat-head">
							<span class="avatar"><span class="avatar-mark"><img src="/img/site/logo-mark.svg" width="27" height="43" alt=""></span></span>
							<span><span class="chat-name"><?= $s->t('hero.chat.name') ?></span><span class="chat-status"><?= $s->t('hero.chat.status') ?></span></span>
						</div>
						<div class="chat-body">
<?php foreach ($s->items('hero.chat.messages') as $message): ?>
<?php if (!empty($message['buttons']) && is_array($message['buttons'])): ?>
							<div class="msg-keys"><?php foreach ($message['buttons'] as $button): ?><span><?= $s->e($button) ?></span><?php endforeach; ?></div>
<?php else: ?>
							<div class="msg<?= isset($message['from']) && $message['from'] === 'user' ? ' msg-out' : '' ?>"><?= $s->f($message, 'text') ?></div>
<?php endif; ?>
<?php endforeach; ?>
						</div>
						<div class="chat-input"><?= $s->t('hero.chat.input') ?><span class="chat-send"></span></div>
					</div>
				</div>
<?php foreach (array_slice($s->items('hero.results'), 0, 3) as $i => $result): ?>
				<div class="result-card result-card-<?= $i + 1 ?>">
					<span class="result-label"><?= $s->f($result, 'label') ?></span>
<?php if (!empty($result['title'])): ?>
					<span class="result-title"><?= $s->f($result, 'title') ?></span>
					<span class="result-text"><?= $s->f($result, 'text') ?></span>
<?php else: ?>
					<span class="result-note"><?= $s->f($result, 'text') ?></span>
<?php endif; ?>
				</div>
<?php endforeach; ?>
			</div>
		</div>
	</div>
</section>

<section class="section" id="why">
	<div class="container">
		<div class="section-head">
			<div>
				<p class="eyebrow"><?= $s->t('why.eyebrow') ?></p>
				<h2><?= $s->t('why.title') ?></h2>
			</div>
			<p class="section-lead"><?= $s->t('why.lead') ?></p>
		</div>
		<div class="benefits" data-swipe>
<?php foreach ($s->items('why.items') as $i => $item): ?>
			<div class="card card-benefit">
				<div class="card-top"><span class="card-num"><?= sprintf('%02d', $i + 1) ?></span><span class="card-dot"></span></div>
				<h3><?= $s->f($item, 'title') ?></h3>
				<p><?= $s->f($item, 'text') ?></p>
			</div>
<?php endforeach; ?>
		</div>
		<div class="swipe-dots" aria-hidden="true"><?php foreach ($s->items('why.items') as $i => $item): ?><span<?= $i === 0 ? ' class="is-active"' : '' ?>></span><?php endforeach; ?></div>
	</div>
</section>

<section class="panel-wrap" id="use-cases">
	<div class="panel">
		<div class="container">
			<div class="section-head">
				<div>
					<p class="eyebrow"><?= $s->t('use_cases.eyebrow') ?></p>
					<h2><?= $s->t('use_cases.title') ?></h2>
				</div>
			</div>
			<div class="usecases">
<?php foreach ($s->items('use_cases.items') as $i => $item): ?>
				<a class="usecase" href="<?= $s->e($link($item)) ?>"<?= $external($item) ?>>
					<span class="usecase-num"><?= sprintf('%02d', $i + 1) ?></span>
					<span class="usecase-title"><?= $s->f($item, 'title') ?></span>
					<span class="usecase-text"><?= $s->f($item, 'text') ?></span>
					<span class="usecase-go"><?= $arrow ?></span>
				</a>
<?php endforeach; ?>
			</div>
		</div>
	</div>
</section>

<section class="section" id="how">
	<div class="container">
		<div class="section-head">
			<div>
				<p class="eyebrow"><?= $s->t('how.eyebrow') ?></p>
				<h2><?= $s->t('how.title') ?></h2>
			</div>
			<p class="section-lead"><?= $s->t('how.lead') ?></p>
		</div>
		<?php $s->partial('steps', ['items' => $s->items('how.steps'), 'flow' => true]); ?>
	</div>
</section>

<section class="section section-flush-top" id="offers">
	<div class="container">
		<div class="section-head section-head-wide">
			<div>
				<p class="eyebrow"><?= $s->t('offers.eyebrow') ?></p>
				<h2><?= $s->t('offers.title') ?></h2>
			</div>
		</div>
		<div class="offers">
<?php $company = $s->items('offers.company'); ?>
			<div class="offer offer-dark">
				<p class="eyebrow"><?= $s->f($company, 'eyebrow') ?></p>
				<h3><?= $s->f($company, 'title') ?></h3>
				<p class="offer-text"><?= $s->f($company, 'text') ?></p>
				<a class="btn" href="<?= $s->e($link($company)) ?>"<?= $external($company) ?>><?= $s->f($company, 'label') ?><?= $arrow ?></a>
			</div>
<?php $partners = $s->items('offers.partners'); ?>
			<div class="offer offer-accent">
				<p class="eyebrow"><?= $s->f($partners, 'eyebrow') ?></p>
				<p class="offer-figure"><?= $s->f($partners, 'figure') ?></p>
				<h3><?= $s->f($partners, 'title') ?></h3>
				<p class="offer-text"><?= $s->f($partners, 'text') ?></p>
				<a class="btn btn-ink" href="<?= $s->e($link($partners)) ?>"<?= $external($partners) ?>><?= $s->f($partners, 'label') ?><?= $arrow ?></a>
			</div>
		</div>
	</div>
</section>

<section class="section section-flush-top section-blog" id="blog">
	<div class="container">
		<div class="section-head">
			<div>
				<p class="eyebrow"><?= $s->t('blog.eyebrow') ?></p>
				<h2><?= $s->t('blog.title') ?></h2>
			</div>
			<a class="btn btn-ghost btn-m section-head-btn" href="<?= $s->e($s->url('blog')) ?>"><?= $s->t('blog.all_label') ?><?= $arrow ?></a>
		</div>
		<div class="posts-home">
			<?php $s->partial('latest_posts_cards', ['limit' => 2]); ?>
<?php $series = $s->items('blog.series'); ?>
<?php if (!empty($series)): ?>
			<div class="series">
				<div>
					<p class="eyebrow"><?= $s->f($series, 'eyebrow') ?></p>
					<h3><?= $s->f($series, 'title') ?></h3>
					<p><?= $s->f($series, 'text') ?></p>
				</div>
				<a class="btn btn-ink btn-m" href="<?= $s->e($link($series)) ?>"<?= $external($series) ?>><?= $s->f($series, 'label') ?><?= $arrow ?></a>
			</div>
<?php endif; ?>
		</div>
		<a class="btn btn-ghost btn-m btn-block posts-more" href="<?= $s->e($s->url('blog')) ?>"><?= $s->t('blog.all_label') ?><?= $arrow ?></a>
	</div>
</section>

<?php $s->partial('cta'); ?>
