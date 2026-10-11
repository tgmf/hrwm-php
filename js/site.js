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
