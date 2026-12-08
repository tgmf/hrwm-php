// Mobile menu toggle only. The site works without JS.
(function () {
	document.documentElement.classList.add('js');
	var btn = document.querySelector('.menu-toggle');
	var nav = document.getElementById('site-nav');
	if (!btn || !nav) {
		return;
	}
	btn.addEventListener('click', function () {
		var open = nav.classList.toggle('open');
		btn.setAttribute('aria-expanded', open ? 'true' : 'false');
	});

	// On desktop the menu sits in one line; when it doesn't fit (long labels, narrow window) it stays behind the button.
	// Measured with the full menu laid out, in the same frame, so nothing flickers.
	var header = document.querySelector('.site-header');
	var inner = header.querySelector('.header-inner');
	function fit() {
		header.classList.remove('nav-compact');
		header.classList.toggle('nav-compact', inner.scrollWidth > inner.clientWidth);
	}
	fit();
	window.addEventListener('resize', fit);
	if (document.fonts) {
		document.fonts.ready.then(fit);
	}
})();

// Swipe rows on phones (benefit cards of the home page): the dot under the row follows the first visible card.
// Markup: <div class="benefits" data-swipe>cards</div><div class="swipe-dots"><span></span>...</div>
// (the class is enough: the page sanitizer keeps classes, not data attributes)
(function () {
	Array.prototype.forEach.call(document.querySelectorAll('.benefits, [data-swipe]'), function (row) {
		var dots = row.nextElementSibling;
		if (!dots || !dots.classList.contains('swipe-dots') || !row.children.length) {
			return;
		}
		var ticking = false;
		row.addEventListener('scroll', function () {
			if (ticking) {
				return;
			}
			ticking = true;
			requestAnimationFrame(function () {
				ticking = false;
				var step = row.children.length > 1 ? row.children[1].offsetLeft - row.children[0].offsetLeft : row.clientWidth;
				// at the end of the row the last card counts as reached
				var atEnd = row.scrollLeft + row.clientWidth >= row.scrollWidth - 2;
				var index = atEnd ? row.children.length - 1 : Math.round(row.scrollLeft / step);
				Array.prototype.forEach.call(dots.children, function (dot, i) {
					dot.classList.toggle('is-active', i === index);
				});
			});
		}, {passive: true});
	});
})();

// CTA clicks (any link to Telegram): goal 'cta_click' in Metrica, event 'cta_click' in GA4.
// On a post under an A/B test (<html data-ab-test data-ab-variant>) the variant is sent too:
// Metrica visit params {ab: {'post-12': 'b'}} + GA4 event 'ab_exposure', and the same pair on every cta_click.
// Post cards under a test (<article data-ab-test data-ab-variant>, blog list and home page), for the card CTR:
// a card at least half on screen = the same visit params + GA4 'ab_card_view' (once per card);
// a click on the card's post links = goal / event 'ab_card_click'.
(function () {
	var root = document.documentElement;
	var ymId = +root.getAttribute('data-ym') || 0;
	var abTest = root.getAttribute('data-ab-test') || '';
	var abVariant = root.getAttribute('data-ab-variant') || '';
	var abParams = abTest ? {ab_test: abTest, ab_variant: abVariant} : {};

	// Test and variant of a post page or a card; the visitor is now in the test
	function abExposed(test, variant, gaEvent) {
		if (window.ym && ymId) {
			var visitParams = {ab: {}};
			visitParams.ab[test] = variant;
			window.ym(ymId, 'params', visitParams);
		}
		if (window.gtag) {
			window.gtag('event', gaEvent, {ab_test: test, ab_variant: variant});
		}
	}

	if (abTest) {
		abExposed(abTest, abVariant, 'ab_exposure');
	}

	var cards = document.querySelectorAll('[data-ab-test]:not(html)');
	function cardSeen(card) {
		abExposed(card.getAttribute('data-ab-test'), card.getAttribute('data-ab-variant'), 'ab_card_view');
	}
	if (cards.length && 'IntersectionObserver' in window) {
		var observer = new IntersectionObserver(function (entries) {
			entries.forEach(function (entry) {
				if (entry.isIntersecting) {
					observer.unobserve(entry.target);
					cardSeen(entry.target);
				}
			});
		}, {threshold: 0.5});
		cards.forEach(function (card) { observer.observe(card); });
	} else {
		Array.prototype.forEach.call(cards, cardSeen);
	}

	// 'click' covers the left button (Ctrl/Cmd/Shift too); middle-click opens a tab and fires only 'auxclick'
	function cardClick(ev) {
		if (ev.type === 'auxclick' && ev.button !== 1) {
			return;
		}
		var link = ev.target.closest ? ev.target.closest('a[href]') : null;
		var card = link ? link.closest('[data-ab-test]:not(html)') : null;
		if (!card || link.closest('.post-tags')) {
			return;
		}
		var params = {ab_test: card.getAttribute('data-ab-test'), ab_variant: card.getAttribute('data-ab-variant')};
		if (window.ym && ymId) {
			window.ym(ymId, 'reachGoal', 'ab_card_click', params);
		}
		if (window.gtag) {
			window.gtag('event', 'ab_card_click', params);
		}
	}
	document.addEventListener('click', cardClick);
	document.addEventListener('auxclick', cardClick);

	document.addEventListener('click', function (ev) {
		var link = ev.target.closest ? ev.target.closest('a[href*="t.me/"]') : null;
		if (!link) {
			return;
		}
		if (window.ym && ymId) {
			window.ym(ymId, 'reachGoal', 'cta_click', abParams);
		}
		if (window.gtag) {
			window.gtag('event', 'cta_click', Object.assign({link_url: link.href}, abParams));
		}
	});
})();
