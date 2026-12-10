/* Thread — account: sign in / create account tabs. */
(function () {
	'use strict';

	function show(name, focus) {
		var tabs = document.querySelectorAll('.thread-auth-tabs [data-auth-tab]');
		if (!tabs.length) { return; }
		tabs.forEach(function (t) {
			var on = t.getAttribute('data-auth-tab') === name;
			t.setAttribute('aria-selected', on ? 'true' : 'false');
			t.tabIndex = on ? 0 : -1;
			var panel = document.getElementById(t.getAttribute('aria-controls'));
			if (panel) { panel.hidden = !on; }
		});
		if (focus) {
			var field = document.querySelector('#thread-panel-' + name + ' input:not([type=hidden])');
			if (field) { field.focus(); }
		}
	}

	document.addEventListener('click', function (e) {
		var btn = e.target.closest('[data-auth-tab]');
		if (!btn) { return; }
		var name = btn.getAttribute('data-auth-tab');
		show(name, !btn.closest('.thread-auth-tabs'));
		if (history.replaceState) { history.replaceState(null, '', name === 'register' ? '#register' : location.pathname + location.search); }
	});

	// Arrow keys move between the two tabs.
	document.addEventListener('keydown', function (e) {
		if (!e.target.closest || !e.target.closest('.thread-auth-tabs') || (e.key !== 'ArrowLeft' && e.key !== 'ArrowRight')) { return; }
		var next = e.target.getAttribute('data-auth-tab') === 'login' ? 'register' : 'login';
		show(next, false);
		var t = document.querySelector('.thread-auth-tabs [data-auth-tab="' + next + '"]');
		if (t) { t.focus(); }
	});

	if (location.hash === '#register') { show('register', false); }
})();
