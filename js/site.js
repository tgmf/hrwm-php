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
})();

// CTA clicks (any link to Telegram): goal 'cta_click' in Metrica, event 'cta_click' in GA4
(function () {
	var ymId = +document.documentElement.getAttribute('data-ym') || 0;
	document.addEventListener('click', function (ev) {
		var link = ev.target.closest ? ev.target.closest('a[href*="t.me/"]') : null;
		if (!link) {
			return;
		}
		if (window.ym && ymId) {
			window.ym(ymId, 'reachGoal', 'cta_click');
		}
		if (window.gtag) {
			window.gtag('event', 'cta_click', {link_url: link.href});
		}
	});
})();
