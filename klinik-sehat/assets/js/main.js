(function () {
	'use strict';
	var toggle = document.querySelector('.ks-menu-toggle');
	var nav = document.getElementById('ks-nav');
	if (!toggle || !nav) return;
	toggle.addEventListener('click', function () {
		var open = nav.classList.toggle('is-open');
		toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
	});
	nav.addEventListener('click', function (e) {
		if (e.target.closest('a')) {
			nav.classList.remove('is-open');
			toggle.setAttribute('aria-expanded', 'false');
		}
	});
})();
