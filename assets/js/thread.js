/* Thread front end: reveals, header, menu and search, the red thread, quick add, shop filters, product page, contact form.
   Every part starts from its own markup, so it also works for widgets added later in Elementor. */
(function () {
	'use strict';
	var d = document, root = d.documentElement, cfg = window.threadStore || {};
	var calm = matchMedia('(prefers-reduced-motion: reduce)').matches, editing = !!cfg.edit;
	function $(s, c) { return (c || d).querySelector(s); }
	function $$(s, c) { return Array.prototype.slice.call((c || d).querySelectorAll(s)); }
	function once(el, key) { if (!el || el['_' + key]) { return false; } el['_' + key] = true; return true; }
	function rs(n) { return '₹' + Number(n).toLocaleString('en-IN'); }
	function api(name) { return (cfg.ajax || '/?wc-ajax=%%endpoint%%').replace('%%endpoint%%', name); }

	/* ---------- jQuery, WooCommerce and the bag (cart.js) come after the page is visible; see inc/speed.php ---------- */
	var later = null, queue = [];
	function fetchLater(e) {
		if (!later || later.busy) { return; } later.busy = true;
		var s = d.createElement('script'); s.src = later.dataset.src;
		s.onload = function () { later = null; jQuery(function () { queue.splice(0).forEach(function (q) { q[0](); }); }); }; // after WooCommerce's own start
		s.onerror = function () { later = null; queue.splice(0).forEach(function (q) { if (q[1]) { q[1](); } }); };
		d.body.append(s);
	}
	// Runs fn once jQuery is there; miss runs when it cannot be loaded.
	function withShop(fn, miss) {
		if (window.jQuery && !later) { jQuery(fn); }
		else if (later) { queue.push([fn, miss]); fetchLater(); }
		else if (d.readyState !== 'complete') { addEventListener('load', function () { if (window.jQuery) { fn(); } else if (miss) { miss(); } }, { once: true }); }
		else if (miss) { miss(); }
	}
	function planLater() {
		later = $('#thread-later'); if (!later) { return; }
		if (/woocommerce_items_in_cart=1/.test(d.cookie)) { fetchLater(); return; } // show what is in the bag straight away
		['pointerdown', 'keydown', 'touchstart'].forEach(function (n) { addEventListener(n, fetchLater, { once: true, passive: true }); });
		function soon() { setTimeout(fetchLater, 1200); }
		if (d.readyState === 'complete') { soon(); } else { addEventListener('load', soon, { once: true }); }
	}
	// A page with a message to show (for example "only 2 left") must come fresh from the shop, not from the page cache.
	function fresh(url) { return url + (url.indexOf('?') < 0 ? '?' : '&') + 'note=' + Date.now(); }

	/* ---------- words rise, blocks fade in ---------- */
	var io = 'IntersectionObserver' in window ? new IntersectionObserver(function (es) {
		es.forEach(function (e) { if (e.isIntersecting) { e.target.classList.add('in'); io.unobserve(e.target); } });
	}, { threshold: .1, rootMargin: '0px 0px -5% 0px' }) : null;
	function seen(el) { if (io && !editing) { io.observe(el); } else { el.classList.add('in'); } }
	function split(h) {
		if (!once(h, 'split') || editing) { return; }
		var i = 0;
		(function walk(n) {
			Array.prototype.slice.call(n.childNodes).forEach(function (c) {
				if (c.nodeType === 3) {
					var f = d.createDocumentFragment();
					c.textContent.split(/(\s+)/).forEach(function (t) {
						if (!t) { return; }
						if (/^\s+$/.test(t)) { f.append(' '); return; }
						var w = d.createElement('span'), s = d.createElement('span');
						w.className = 'w'; s.style.setProperty('--i', i++); s.textContent = t; w.append(s); f.append(w);
					});
					c.replaceWith(f);
				} else if (c.nodeName !== 'BR') { walk(c); }
			});
		})(h);
		h.classList.add('split');
		seen(h);
	}

	/* ---------- one red thread, sewn down the page as you scroll ---------- */
	var NS = 'http://www.w3.org/2000/svg';
	// Where the thread passes in each section, as [across %, down %, loop?, title?]: wide screen, tablet, phone.
	// With title = 1 the second number is pixels from the top of the section's title instead.
	// It stays in the margins and behind photos, so it never runs through words.
	var WAY = {
		'hero': [
			[[34.2, 13], [33.5, 29], [44, 51], [54, 63], [40, 79], [6, 89], [10, 101], [50, 99.5], [84, 104], [97.7, 118]],
			[[49.4, 5], [58, 30], [58, 55], [38, 84], [4, 93], [14, 103], [58, 101], [88, 105], [97.7, 120]],
			[[90, 7], [97.4, 22], [97.4, 44], [60, 60], [5, 72], [4.5, 94], [24, 102], [66, 101.5], [97, 107], [97.6, 122]]
		],
		'th-strip': [[], [], []],
		'th-edit': [
			[[26, -4.4], [43, -2.4], [54, 1.8, 1], [71, 6], [80, 12], [91, 28], [97.8, 43], [97.6, 74]],
			[[24, -4.6], [44, -2.6], [58, 1.4, 1], [73, 6], [82, 12], [91, 26], [97.8, 42], [97.6, 76]],
			[[97.9, 8], [97.4, 50], [97.8, 95]]
		],
		'th-why': [
			[[97.6, -118, 0, 1], [87, -78, 1, 1], [62, -30, 0, 1], [52.4, 8, 0, 1], [51.5, 50], [53, 84], [43, 99], [36, 104]],
			[[97.6, -104, 0, 1], [88, -68, 1, 1], [66, -24, 0, 1], [51, 6, 0, 1], [49, 26], [49, 55], [49.2, 88], [42, 99], [36, 104]],
			[[97.6, 6], [98, 50], [97.4, 90], [88, 98], [70, 103]]
		]
	};
	function sewing(box) {
		if (!once(box, 'sew')) { return; }
		var svg = d.createElementNS(NS, 'svg'), line = d.createElementNS(NS, 'path'), ndl = d.createElementNS(NS, 'g'), np = d.createElementNS(NS, 'path');
		svg.setAttribute('class', 'sew'); svg.setAttribute('aria-hidden', 'true'); line.setAttribute('class', 'sew-l'); ndl.setAttribute('class', 'ndl');
		np.setAttribute('fill-rule', 'evenodd'); np.setAttribute('d', 'M0 46C-3.5 30-5.5 10-5.5-4C-5.5-10-3-13 0-13C3-13 5.5-10 5.5-4C5.5 10 3.5 30 0 46ZM0-9C-1.6-9-2-7-2-4C-2 0-1.5 4 0 4C1.5 4 2 0 2-4C2-7 1.6-9 0-9Z');
		ndl.append(np); svg.append(line, ndl); box.prepend(svg);
		var still = calm || editing, tab = [], len = 0, cur = 0, raf = 0, X = [], Y = [], L = [];
		// Point at a distance along the path. The path is measured once in build(): asking the browser (getPointAtLength) blocks the page for seconds on a path this long.
		function at(l) {
			var lo = 0, hi = L.length - 1;
			while (lo < hi - 1) { var q = lo + hi >> 1; if (L[q] <= l) { lo = q; } else { hi = q; } }
			var f = L[hi] > L[lo] ? (l - L[lo]) / (L[hi] - L[lo]) : 0; f = Math.max(0, Math.min(1, f));
			return { x: X[lo] + (X[hi] - X[lo]) * f, y: Y[lo] + (Y[hi] - Y[lo]) * f };
		}
		function build() {
			var B = box.getBoundingClientRect(), W = B.width, H = box.offsetHeight, pts = [], from = null, side = 1, size = innerWidth > 1024 ? 0 : innerWidth > 767 ? 1 : 2;
			svg.setAttribute('viewBox', '0 0 ' + W + ' ' + H); svg.style.height = H + 'px';
			function along(r, way, sec) {
				var h = sec && $('h2', sec), hy = h ? h.getBoundingClientRect().top - B.top : 0;
				way.forEach(function (p) {
					var x = r.left - B.left + r.width * p[0] / 100, y = p[3] ? hy + p[1] : r.top - B.top + r.height * p[1] / 100;
					if (!p[2] || !pts.length) { pts.push([x, y]); return; }
					var R = Math.min(58, W * .06), q = pts[pts.length - 1][0] < x ? 1 : -1;
					for (var n = 0; n <= 8; n++) { var t = Math.PI / 2 - n * Math.PI / 4; pts.push([x + q * R * Math.cos(t) + q * n * R * .06, y + R * Math.sin(t)]); }
				});
			}
			// Pegged photos: along each row and back along the next, through the margin in between.
			function pegs(line) {
				var r = line.getBoundingClientRect(), g = (r.left - B.left) * .52, rows = [], dir = -1;
				$$('.peg', line).forEach(function (e) {
					var p = { y: e.parentElement.offsetTop, e: e }, row = rows.filter(function (q) { return Math.abs(q[0].y - p.y) < 130; })[0];
					if (row) { row.push(p); } else { rows.push([p]); }
				});
				rows.sort(function (a, b) { return a[0].y - b[0].y; });
				pts.push([r.right - B.left + g, r.top - B.top - 14]);
				rows.forEach(function (row, n) {
					if (n) { pts.push([dir > 0 ? r.left - B.left - g : r.right - B.left + g, r.top - B.top + row[0].y - 70]); }
					var at = row.map(function (p) { var k = p.e.getBoundingClientRect(); return [k.left - B.left + k.width / 2, k.top - B.top + k.height / 2]; });
					at.sort(function (a, b) { return (a[0] - b[0]) * dir; });
					pts = pts.concat(at); dir = -dir;
				});
				side = -dir; pts.push([side > 0 ? r.right - B.left + g : r.left - B.left - g, r.bottom - B.top]);
			}
			// Start where the red thread leaves the logo.
			var logo = $('.hd .brand svg'), hero = $('.hero', box);
			if (logo && hero) {
				var L = logo.getBoundingClientRect(), f = (logo.parentElement.dataset.end || '0,1').split(','), hh = size === 2 ? 70 : 88, h0 = size === 2 ? 38 : 46, w0 = L.width / L.height * h0, x0 = L.left + L.width / 2 - B.left + (f[0] - .5) * w0;
				pts.push([x0, hh / 2 + (f[1] - .5) * h0]);
				if (f[0] > .5 && !(f[2] && size === 2)) { pts.push([x0 + 8, hh - 8]); }
				if (f[2]) { from = [f[2] * h0 * .34, f[3] * h0 * .34]; } // the way the logo's own thread is heading, so the two join smoothly
			}
			$$(':scope > *', box).forEach(function (sec) {
				if (sec === svg || !sec.offsetHeight) { return; }
				if (hero && sec.contains(hero)) { along(hero.getBoundingClientRect(), WAY.hero[size]); return; }
				var line = $('.pegs', sec), key = Object.keys(WAY).filter(function (k) { return sec.classList.contains(k); })[0];
				if (line) { pegs(line); return; }
				if (key) { along(sec.getBoundingClientRect(), WAY[key][size], sec); return; }
				var m = side > 0 ? 97.7 : 2.3; along(sec.getBoundingClientRect(), [[m, 10], [m, 90]]);
			});
			if (pts.length < 2) { return; }
			var p = 'M' + pts[0], k = .18; X = [pts[0][0]]; Y = [pts[0][1]]; L = [0];
			for (var i = 0; i < pts.length - 1; i++) {
				var a = pts[i - 1] || pts[i], b = pts[i], c = pts[i + 1], f = pts[i + 2] || c;
				var u = !i && from ? [b[0] + from[0], b[1] + from[1]] : [b[0] + (c[0] - a[0]) * k, b[1] + (c[1] - a[1]) * k], v = [c[0] - (f[0] - b[0]) * k, c[1] - (f[1] - b[1]) * k];
				p += 'C' + u + ' ' + v + ' ' + c;
				for (var n = 1; n <= 16; n++) {
					var t = n / 16, o = 1 - t, e = X.length - 1, x = o * o * o * b[0] + 3 * o * o * t * u[0] + 3 * o * t * t * v[0] + t * t * t * c[0], y = o * o * o * b[1] + 3 * o * o * t * u[1] + 3 * o * t * t * v[1] + t * t * t * c[1];
					L.push(L[e] + Math.hypot(x - X[e], y - Y[e])); X.push(x); Y.push(y);
				}
			}
			line.setAttribute('d', p);
			if (still) { ndl.style.display = 'none'; return; }
			len = L[L.length - 1]; line.setAttribute('pathLength', len); line.style.strokeDasharray = len; tab = [];
			for (var m = -1e9, l = 0; l <= len; l += 12) { m = Math.max(m, at(l).y); tab.push(m); }
			go();
		}
		function target() {
			var y = innerHeight * .7 - box.getBoundingClientRect().top, lo = 0, hi = tab.length - 1;
			while (lo < hi) { var q = lo + hi + 1 >> 1; if (tab[q] <= y) { lo = q; } else { hi = q - 1; } }
			var f = tab[lo + 1] > tab[lo] ? (y - tab[lo]) / (tab[lo + 1] - tab[lo]) : 0;
			return Math.max(0, Math.min(len, (lo + Math.max(0, Math.min(1, f))) * 12));
		}
		function step() {
			raf = 0; if (!len) { return; }
			var t = target(); cur += (t - cur) * .11; if (Math.abs(t - cur) < .6) { cur = t; }
			line.style.strokeDashoffset = len - cur;
			var a = at(cur), b = at(Math.max(0, cur - 6));
			ndl.setAttribute('transform', 'translate(' + a.x + ' ' + a.y + ') rotate(' + (Math.atan2(a.y - b.y, a.x - b.x) * 57.296 - 90) + ')');
			if (cur !== t) { go(); }
		}
		function go() { if (!raf) { raf = requestAnimationFrame(step); } }
		if (!still) { addEventListener('scroll', go, { passive: true }); }
		var w = 0; new ResizeObserver(function () { clearTimeout(w); w = setTimeout(build, 120); }).observe(box);
		if (d.fonts && d.fonts.ready) { d.fonts.ready.then(build); } else { build(); }
	}

	/* ---------- photos drift a little, pegged photos sway with the scroll ---------- */
	var par = [], tick = 0;
	function drift() {
		tick = 0; var H = innerHeight;
		par.forEach(function (p) { var r = p[0].getBoundingClientRect(); if (r.bottom < -200 || r.top > H + 200) { return; } p[1].style.translate = '0 ' + ((r.top + r.height / 2 - H / 2) * -p[2]).toFixed(1) + 'px'; });
	}
	if (!calm && !editing) { addEventListener('scroll', function () { if (!tick) { tick = requestAnimationFrame(drift); } }, { passive: true }); addEventListener('resize', drift); }
	function sway(box) {
		if (!once(box, 'sway') || calm || editing) { return; }
		var h = $$('.hang', box), v = 0, ly = scrollY, s = 0, amp = 0, t0 = performance.now();
		function swing(t) { amp += (Math.abs(v) * .14 - amp) * .08; v *= .94; h.forEach(function (e, i) { e.style.rotate = (Math.sin((t - t0) / 430 + i * 1.1) * amp).toFixed(2) + 'deg'; }); s = amp > .02 || Math.abs(v) > .3 ? requestAnimationFrame(swing) : 0; }
		addEventListener('scroll', function () { v = Math.max(-40, Math.min(40, scrollY - ly)); ly = scrollY; if (!s) { s = requestAnimationFrame(swing); } }, { passive: true });
	}

	/* ---------- product page ---------- */
	function product(pd) {
		if (!once(pd, 'pd')) { return; }
		var zoom = $('[data-zoombox]'), gal = $('.gal', pd), first = $('img', gal);
		gal.addEventListener('click', function (e) { var b = e.target.closest('[data-zoom]'); if (b && zoom && zoom.showModal) { $('img', zoom).src = b.dataset.zoom; zoom.showModal(); } });
		// A size or colour with its own photo: show that photo first.
		function swap(src) {
			if (!src || !first) { return; }
			first.removeAttribute('srcset'); first.removeAttribute('sizes'); first.src = src; first.closest('[data-zoom]').dataset.zoom = src;
			if (!calm) { first.animate([{ opacity: 0 }, { opacity: 1 }], { duration: 500, easing: 'ease-out' }); }
		}

		var form = $('form.cart', pd), btn = form && $('.single_add_to_cart_button', form), bar = $('[data-sticky]'), barBtn = bar && $('.btn', bar);
		// The bottom bar steps aside while the real button is on screen.
		if (btn && bar && 'IntersectionObserver' in window) { new IntersectionObserver(function (e) { bar.classList.toggle('off', e[0].isIntersecting); }).observe(btn); }
		if (!form || !btn) { return; }
		var sized = form.classList.contains('variations_form'), need;
		function chosen() { var v = $('input[name=variation_id]', form); return !sized || (v && +v.value > 0); }
		function label() { var t = chosen() ? 'Add to bag' : 'Choose a size'; btn.textContent = t; if (barBtn) { $('span', barBtn).textContent = t; } if (chosen() && need) { need.hidden = true; } }
		function ask() {
			var box = $('.thread-size-chips', form) || $('.variations', form);
			if (!need) { need = d.createElement('p'); need.className = 'need'; need.setAttribute('role', 'alert'); box.after(need); }
			need.textContent = 'Pick a size first.'; need.hidden = false;
			box.classList.remove('nudge'); void box.offsetWidth; box.classList.add('nudge');
			box.scrollIntoView({ block: 'center', behavior: calm ? 'auto' : 'smooth' });
		}
		// Runs before WooCommerce's own click handler, which would show an alert box.
		form.addEventListener('click', function (e) { if (e.target.closest('.single_add_to_cart_button') && !chosen()) { e.preventDefault(); e.stopImmediatePropagation(); ask(); } }, true);
		if (barBtn) { barBtn.addEventListener('click', function () { if (chosen()) { btn.click(); } else { ask(); } }); }
		if (sized) { withShop(function () {
			jQuery(form).on('found_variation', function (e, v) { setTimeout(label, 0); if (v && v.image && v.image_id && v.image.full_src && v.image_id !== form._pic) { if (form._pic) { swap(v.image.full_src); } form._pic = v.image_id; } })
				.on('reset_data hide_variation', function () { setTimeout(label, 0); });
			setTimeout(label, 60);
		}); }
		label();
	}

	/* ---------- shop: filters and "show more" without leaving the page ---------- */
	function shop(s) {
		if (!once(s, 'shop')) { return; }
		var busy = false, sheet = $('[data-fsheet]'), wait = [], changed = false;
		function mark(k) { // show a choice in the sheet at once, before the shop has answered
			var a = $('[data-k="' + k + '"]', sheet); if (!a || k === 'clear') { return; }
			var on = a.getAttribute('aria-pressed') !== 'true';
			if (k.indexOf('price') === 0) { $$('[data-k^=price]', sheet).forEach(function (p) { p.setAttribute('aria-pressed', 'false'); }); }
			a.setAttribute('aria-pressed', on);
		}
		function load(url, push) {
			if (busy) { return; } busy = true; s.classList.add('busy'); if (sheet) { sheet.classList.add('busy'); }
			fetch(url, { credentials: 'same-origin' }).then(function (r) { if (!r.ok) { throw 0; } return r.text(); }).then(function (t) {
				var doc = new DOMParser().parseFromString(t, 'text/html'), next = $('[data-shop]', doc);
				if (!next) { throw 0; }
				function put() {
					var open = $('.flt', s) && $('.flt', s).open, left = $('.cols', s) ? $('.cols', s).scrollLeft : 0, tabs = $('.tabs', s).scrollLeft;
					s.className = next.className + ' swapped'; s.replaceChildren.apply(s, Array.prototype.slice.call(next.childNodes));
					d.title = doc.title;
					if (open && $('.flt', s)) { $('.flt', s).open = true; }
					if ($('.cols', s)) { $('.cols', s).scrollLeft = left; } $('.tabs', s).scrollLeft = tabs;
					var fresh = $('[data-fsheet]', doc);
					if (sheet && fresh) {
						var y = $('.fs-b', sheet).scrollTop, act = d.activeElement, key = sheet.open && sheet.contains(act) ? act.dataset.k : '';
						sheet.replaceChildren.apply(sheet, Array.prototype.slice.call(fresh.childNodes)); $('.fs-b', sheet).scrollTop = y;
						wait.forEach(mark);
						if (key) { ($('[data-k="' + key + '"]', sheet) || $('.btn', sheet)).focus({ preventScroll: true }); }
					}
					init(s); $$('[data-r]', s).forEach(function (c) { c.classList.add('in'); });
					$$('.nav-d a').forEach(function (a) { if (a.pathname === location.pathname) { a.setAttribute('aria-current', 'page'); } else { a.removeAttribute('aria-current'); } });
				}
				if (push) { history.pushState({ th: 1 }, '', url); }
				if (d.startViewTransition && !calm && !(sheet && sheet.open)) { d.startViewTransition(put); } else { put(); }
				var bar = $('.bar', s); if (bar && !(sheet && sheet.open) && bar.getBoundingClientRect().top < -40) { scrollTo({ top: s.offsetTop, behavior: calm ? 'auto' : 'smooth' }); }
			}).catch(function () { location.href = url; }).finally(function () {
				busy = false; s.classList.remove('busy'); if (sheet) { sheet.classList.remove('busy'); }
				var k = wait.shift(), a = k && $('[data-k="' + k + '"]', sheet); if (a) { load(a.href, true); }
			});
		}
		s.addEventListener('click', function (e) {
			var a = e.target.closest('[data-swap]'), m = e.target.closest('[data-more]');
			if (e.metaKey || e.ctrlKey || e.shiftKey) { return; }
			if (a) { e.preventDefault(); load(a.href, true); }
			if (m) {
				e.preventDefault(); if (busy) { return; } busy = true; $('span', m).textContent = 'Loading…';
				fetch(m.href, { credentials: 'same-origin' }).then(function (r) { if (!r.ok) { throw 0; } return r.text(); }).then(function (t) {
					var doc = new DOMParser().parseFromString(t, 'text/html'), grid = $('[data-grid]', s), cards = $$('[data-grid]>.card', doc), more = $('.more', doc), box = $('.more', s);
					if (!cards.length) { throw 0; }
					cards.forEach(function (c) { grid.append(c); });
					if (more) { box.replaceWith(more); } else { box.remove(); }
					init(grid); var f = $('.meta a', cards[0]); if (f) { f.focus({ preventScroll: true }); }
				}).catch(function () { location.href = m.href; }).finally(function () { busy = false; });
			}
		});
		// The filter sheet on phones: choices wait for each other, and closing it shows the first results.
		if (sheet) {
			sheet.addEventListener('click', function (e) {
				var a = e.target.closest('[data-swap]'); if (!a || e.metaKey || e.ctrlKey || e.shiftKey) { return; }
				e.preventDefault(); changed = true; mark(a.dataset.k);
				if (busy) { wait.push(a.dataset.k); } else { load(a.href, true); }
			});
			sheet.addEventListener('close', function () {
				var g = $('.shopg', s), bar = $('.bar', s); if (!changed || !g || !bar) { return; } changed = false;
				var y = g.getBoundingClientRect().top + scrollY - bar.offsetHeight - 60; if (scrollY > y) { scrollTo({ top: y, behavior: calm ? 'auto' : 'smooth' }); }
			});
			matchMedia('(min-width:768px)').addEventListener('change', function (e) { if (e.matches && sheet.open) { sheet.close(); } });
		}
		s.addEventListener('change', function (e) { var f = e.target.closest('[data-sort]'); if (f) { load(f.action.split('?')[0] + '?' + new URLSearchParams(new FormData(f)).toString(), true); } });
		addEventListener('popstate', function () { load(location.href, false); });
	}

	/* ---------- contact form ---------- */
	function contact(f) {
		if (!once(f, 'cf')) { return; }
		f.addEventListener('submit', function (e) {
			e.preventDefault();
			var m = $('.cf-m', f); f.classList.add('busy'); m.hidden = true;
			function say(t, bad) { m.textContent = t; m.classList.toggle('bad', !!bad); m.hidden = false; }
			fetch(f.dataset.ajax, { method: 'POST', body: new FormData(f), credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (r) {
				if (r.success) { say(f.dataset.ok); $('textarea', f).value = ''; } else { say(r.data || 'Please check the form and try again.', true); }
			}).catch(function () { say('We could not send that. Check your connection and try again.', true); }).finally(function () { f.classList.remove('busy'); });
		});
	}

	/* ---------- header ---------- */
	function header(h) {
		if (!once(h, 'hd')) { return; }
		var last = 0;
		function move() { var y = scrollY, away = y > last && y > 500 && !h.contains(d.activeElement); h.classList.toggle('scrolled', y > 24); h.classList.toggle('away', away); root.classList.toggle('hd-up', y > 24 && !away); last = y; }
		addEventListener('scroll', move, { passive: true }); move();
		var f = $('#th-search form'), out = $('[data-results]'), t = 0, n = 0;
		if (f && out) {
			$('input', f).addEventListener('input', function () {
				var q = this.value.trim(); clearTimeout(t);
				if (q.length < 2) { out.replaceChildren(); return; }
				t = setTimeout(function () {
					var me = ++n;
					fetch(api('thread_search') + '&q=' + encodeURIComponent(q)).then(function (r) { return r.json(); }).then(function (r) {
						if (me !== n) { return; }
						out.replaceChildren.apply(out, r.items.map(function (p, k) {
							var a = d.createElement('a'), b = d.createElement('span'), i = new Image(), s = d.createElement('small');
							a.href = p.url; a.style.animationDelay = k * 40 + 'ms'; b.style.setProperty('--f', p.field); i.src = p.img; i.alt = ''; b.append(i); s.textContent = p.price; a.append(b, p.name, s); return a;
						}));
						var line = d.createElement('p');
						if (!r.items.length) { line.textContent = 'Nothing found for “' + q + '”.'; out.append(line); }
						else if (r.total > r.items.length) { var l = d.createElement('a'); l.href = r.all; l.textContent = 'See all ' + r.total + ' pieces'; l.style.textDecoration = 'underline'; line.append(l); out.append(line); }
					}).catch(function () {});
				}, 220);
			});
		}
	}

	/* ---------- quick add on product cards ---------- */
	function addToBag(id, btn) {
		btn.classList.add('busy');
		var body = new FormData(); body.append('product_id', id); body.append('quantity', 1);
		return fetch(api('add_to_cart'), { method: 'POST', body: body, credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (r) {
			if (!r || r.error) { location.href = fresh((r && r.product_url) || location.href.split('#')[0]); return; }
			return new Promise(function (done) {
				withShop(function () { jQuery(d.body).trigger('added_to_cart', [r.fragments, r.cart_hash, jQuery(btn)]); done(); }, function () { location.reload(); });
			});
		}).finally(function () { btn.classList.remove('busy'); });
	}
	d.addEventListener('click', function (e) {
		var o = e.target.closest('[data-open]'), c = e.target.closest('[data-close]'), q = e.target.closest('[data-quick]'), a = e.target.closest('[data-add]');
		if (o) { var was = o.closest('dialog[open]'); if (was) { was.close(); } var g = d.getElementById(o.dataset.open); if (g && g.showModal) { g.showModal(); var inp = $('input', g); if (inp) { inp.focus(); } } }
		if (c) { c.closest('dialog').close(); }
		if (e.target.nodeName === 'DIALOG') { e.target.close(); }
		if (e.target.closest('dialog a:not([data-swap])')) { e.target.closest('dialog').close(); }
		if (a) { addToBag(a.dataset.add, a); }
		var bag = e.target.closest('[data-minicart-open]');
		if (bag && later) { e.preventDefault(); withShop(function () { bag.click(); }, function () { location.href = bag.href; }); }
		if (q) {
			var box = d.createElement('div'); box.className = 'quick open'; box.setAttribute('role', 'group'); box.setAttribute('aria-label', 'Choose a size');
			JSON.parse(q.dataset.quick).forEach(function (s) {
				var b = d.createElement('button'); b.type = 'button'; b.textContent = s[0]; b.disabled = !s[2];
				b.setAttribute('aria-label', s[2] ? 'Add size ' + s[0] : 'Size ' + s[0] + ', sold out');
				b.addEventListener('click', function () { addToBag(s[1], box).then(function () { box.replaceWith(q); }); });
				box.append(b);
			});
			q.replaceWith(box);
			var f = $('button:not([disabled])', box); if (f) { f.focus({ preventScroll: true }); }
			setTimeout(function () { d.addEventListener('click', function off(ev) { if (!box.contains(ev.target)) { if (box.isConnected) { box.replaceWith(q); } d.removeEventListener('click', off); } }); }, 0);
		}
		var open = $('.flt[open]'); if (open && !open.contains(e.target)) { open.open = false; }
	});

	/* ---------- accordions: Elementor's own script is left out on pages that need it for nothing else ---------- */
	function folds(a) {
		if (!once(a, 'folds')) { return; }
		var one = a.classList.contains('elementor-accordion');
		function set(t, on) {
			var p = d.getElementById(t.getAttribute('aria-controls')); if (!p || on === t.classList.contains('elementor-active')) { return; }
			t.classList.toggle('elementor-active', on); t.setAttribute('aria-expanded', on); p.classList.toggle('elementor-active', on);
			if (p._move) { p._move.cancel(); }
			p.style.display = 'block'; p.style.overflow = 'hidden';
			var h = p.offsetHeight, s = getComputedStyle(p), full = { height: h + 'px', paddingTop: s.paddingTop, paddingBottom: s.paddingBottom }, none = { height: 0, paddingTop: 0, paddingBottom: 0 };
			p.style.boxSizing = 'border-box';
			p._move = p.animate(on ? [none, full] : [full, none], { duration: calm ? 0 : 320, easing: 'ease' });
			p._move.onfinish = function () { p.style.overflow = p.style.boxSizing = ''; p.style.display = on ? 'block' : 'none'; };
		}
		function flip(t) { var on = !t.classList.contains('elementor-active'); if (one && on) { $$('.elementor-tab-title.elementor-active', a).forEach(function (o) { if (o !== t) { set(o, false); } }); } set(t, on); }
		a.addEventListener('click', function (e) { var t = e.target.closest('.elementor-tab-title'); if (t) { e.preventDefault(); flip(t); } });
		a.addEventListener('keydown', function (e) { var t = e.target.closest('.elementor-tab-title'); if (t && (e.key === 'Enter' || e.key === ' ')) { e.preventDefault(); flip(t); } });
	}

	function init(c) {
		$$('[data-split],.th-split .elementor-heading-title', c).forEach(split);
		$$('[data-r]', c).forEach(function (e) { if (once(e, 'r')) { seen(e); } });
		$$('.th-up', c).forEach(function (e) { if (once(e, 'r')) { e.setAttribute('data-r', ''); seen(e); } });
		$$('.lg.draw,[data-seen]', c).forEach(function (e) { if (once(e, 'seen')) { seen(e); } });
		$$('.th-sewn', c).forEach(sewing); $$('.pegs', c).forEach(sway);
		$$('[data-par],.th-par', c).forEach(function (e) { var i = $('img', e); if (i && once(e, 'par')) { par.push([e, i, +(e.dataset.par || -.08)]); } }); if (par.length && !calm && !editing) { drift(); }
		$$('[data-pd]', c).forEach(product);
		$$('[data-shop]', c).forEach(shop); $$('[data-contact]', c).forEach(contact); $$('[data-hd]', c).forEach(header);
	}
	function start() {
		planLater(); init(d); root.classList.add('mo-ok');
		if (!editing && !d.querySelector('script[src*="elementor/assets/js/frontend"]')) { $$('.elementor-accordion,.elementor-toggle').forEach(folds); }
	}
	if (d.readyState === 'loading') { d.addEventListener('DOMContentLoaded', start); } else { start(); }
	// Elementor editor: start widgets again after each change.
	if (editing && window.jQuery) { jQuery(window).on('elementor/frontend/init', function () { window.elementorFrontend.hooks.addAction('frontend/element_ready/global', function ($e) { init($e[0]); }); }); }
})();
