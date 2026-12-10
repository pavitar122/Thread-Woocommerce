/**
 * Thread — home page motion.
 * Scroll reveals, headline word reveals, hero entrance and parallax, looping marquee and reviews,
 * product rail controls, the sticky "Why Thread" story and the drifting gallery.
 * Hooks are th-* classes on Elementor elements; styles live in assets/css/home.css.
 */
(function () {
	'use strict';

	var html = document.documentElement;
	var root = document.querySelector('[data-elementor-type="wp-page"]');
	if (!root) { html.classList.remove('th-motion'); return; }
	var motion = html.classList.contains('th-motion');
	var desktop = window.matchMedia('(min-width: 1025px)');
	html.classList.add('th-ready');

	var $ = function (sel, ctx) { return (ctx || root).querySelector(sel); };
	var $$ = function (sel, ctx) { return Array.prototype.slice.call((ctx || root).querySelectorAll(sel)); };

	/* ---------- Header height (for sticky offsets and the hero height) ---------- */
	var masthead = document.getElementById('masthead');
	function measureHeader() {
		if (!masthead) { return; }
		var h = masthead.offsetHeight;
		var top = parseFloat(getComputedStyle(masthead).top) || 0;
		html.style.setProperty('--th-header-full', h + 'px');
		html.style.setProperty('--th-header', Math.max(0, h + Math.min(0, top)) + 'px');
	}
	measureHeader();
	window.addEventListener('resize', measureHeader);

	/* ---------- Headings: split words, reveal the heading's neighbours ---------- */
	$$('.elementor-widget-heading').forEach(function (w) {
		var t = w.querySelector('.elementor-heading-title');
		if (t && t.tagName === 'H2' && !w.closest('.th-giant')) { w.classList.add('th-split'); }
	});
	$$('.th-split').forEach(function (w) {
		var parent = w.parentElement;
		if (!parent || parent.closest('.th-reveal')) { return; }
		Array.prototype.forEach.call(parent.children, function (c) {
			if (c !== w && !/(^|\s)th-/.test(c.className)) { c.classList.add('th-reveal'); }
		});
	});

	function splitWords(widget) {
		var title = widget.querySelector('.elementor-heading-title');
		if (!title || title.getAttribute('data-split')) { return; }
		var i = 0;
		(function walk(node) {
			Array.prototype.slice.call(node.childNodes).forEach(function (n) {
				if (n.nodeType === 3) {
					var frag = document.createDocumentFragment();
					n.textContent.split(/(\s+)/).forEach(function (part) {
						if (!part) { return; }
						if (/^\s+$/.test(part)) { frag.appendChild(document.createTextNode(' ')); return; }
						var outer = document.createElement('span');
						var inner = document.createElement('span');
						outer.className = 'th-w';
						inner.className = 'th-wi';
						inner.style.setProperty('--i', i++);
						inner.textContent = part;
						outer.appendChild(inner);
						frag.appendChild(outer);
					});
					n.parentNode.replaceChild(frag, n);
				} else if (n.nodeType === 1) {
					walk(n);
				}
			});
		})(title);
		title.setAttribute('data-split', '1');
		widget.classList.add('is-split');
	}
	if (motion) { $$('.th-split').forEach(splitWords); }

	/* ---------- Mobile/tablet: story steps reveal as they enter ---------- */
	if (!desktop.matches) { $$('.th-story-step').forEach(function (s) { s.classList.add('th-reveal'); }); }

	/* ---------- Stagger indices ---------- */
	$$('.th-stagger, .th-bento').forEach(function (g) {
		Array.prototype.forEach.call(g.children, function (c, i) { c.style.setProperty('--i', i); });
	});
	$$('.th-rail-track li.product').forEach(function (li, i) { li.style.setProperty('--i', Math.min(i, 5)); });

	/* ---------- Reveal on scroll ---------- */
	var revealables = $$('.th-reveal, .th-stagger, .th-split, .th-bento, .th-rail-track');
	if (!motion || !('IntersectionObserver' in window)) {
		revealables.forEach(function (el) { el.classList.add('is-in'); });
	} else {
		var io = new IntersectionObserver(function (entries) {
			entries.forEach(function (e) {
				if (e.isIntersecting) { e.target.classList.add('is-in'); io.unobserve(e.target); }
			});
		}, { rootMargin: '0px 0px -10% 0px', threshold: 0.12 });
		revealables.forEach(function (el) { io.observe(el); });
	}

	/* ---------- Hero entrance ---------- */
	var heroFrame = $('.th-hero-frame');
	if (heroFrame) {
		$$('.th-hero-in', heroFrame).forEach(function (el, i) { el.style.setProperty('--d', i); });
		$$('.th-split', heroFrame).forEach(function (el) { el.style.setProperty('--delay', '250ms'); el.classList.add('is-in'); });
		var heroImg = $('.th-hero-media img', heroFrame);
		var go = function () { heroFrame.classList.add('is-go'); };
		if (!heroImg || heroImg.complete) { go(); } else { heroImg.addEventListener('load', go); setTimeout(go, 1200); }
	}

	/* ---------- Seamless loops (marquee, reviews) ---------- */
	function loop(track, pxPerSecond) {
		if (!track || track.classList.contains('is-looping')) { return; }
		var originals = Array.prototype.slice.call(track.children);
		var clone = function (el) {
			var c = el.cloneNode(true);
			c.setAttribute('aria-hidden', 'true');
			c.querySelectorAll('a, button, [tabindex]').forEach(function (a) { a.setAttribute('tabindex', '-1'); });
			return c;
		};
		// Make one set at least as wide as the screen, then double it so -50% lands on an identical frame.
		var guard = 0;
		while (track.scrollWidth < window.innerWidth * 1.05 && guard++ < 6) {
			originals.forEach(function (el) { track.appendChild(clone(el)); });
		}
		var setWidth = track.scrollWidth;
		Array.prototype.slice.call(track.children).forEach(function (el) { track.appendChild(clone(el)); });
		track.style.setProperty('--dur', Math.round(setWidth / pxPerSecond) + 's');
		track.classList.add('is-looping');
	}
	if (motion) {
		loop($('.th-marquee-list .elementor-icon-list-items'), 55);
		loop($('.th-review-track'), 38);
	}

	/* ---------- Product rail ---------- */
	var railList = $('.th-rail-track ul.products');
	if (railList) {
		var bar = $('.th-rail-bar span');
		var buttons = $$('.th-rail-btn');
		var updateRail = function () {
			var max = railList.scrollWidth - railList.clientWidth;
			var ratio = railList.clientWidth / railList.scrollWidth;
			if (bar) {
				bar.style.setProperty('--w', (ratio * 100).toFixed(2) + '%');
				bar.style.setProperty('--x', (railList.scrollLeft / railList.clientWidth * 100).toFixed(2) + '%');
			}
			buttons.forEach(function (b) {
				var dir = +b.getAttribute('data-dir');
				b.disabled = dir < 0 ? railList.scrollLeft <= 2 : railList.scrollLeft >= max - 2;
			});
		};
		var step = function () {
			var card = railList.querySelector('li.product');
			var gapPx = parseFloat(getComputedStyle(railList).columnGap) || 0;
			var per = card ? card.offsetWidth + gapPx : railList.clientWidth;
			return Math.max(per, Math.floor(railList.clientWidth / per) * per);
		};
		buttons.forEach(function (b) {
			b.addEventListener('click', function () {
				railList.scrollBy({ left: +b.getAttribute('data-dir') * step(), behavior: motion ? 'smooth' : 'auto' });
			});
		});
		railList.addEventListener('scroll', updateRail, { passive: true });
		window.addEventListener('resize', updateRail);
		updateRail();

		// Drag to scroll with a mouse (touch already scrolls natively).
		var drag = null;
		railList.addEventListener('pointerdown', function (e) {
			if (e.pointerType !== 'mouse' || e.button !== 0) { return; }
			drag = { x: e.clientX, left: railList.scrollLeft, moved: false };
		});
		window.addEventListener('pointermove', function (e) {
			if (!drag) { return; }
			var dx = e.clientX - drag.x;
			if (!drag.moved && Math.abs(dx) > 6) { drag.moved = true; railList.classList.add('is-dragging'); }
			if (drag.moved) { railList.scrollLeft = drag.left - dx; }
		});
		window.addEventListener('pointerup', function () {
			if (!drag) { return; }
			var moved = drag.moved;
			drag = null;
			if (moved) {
				railList.classList.remove('is-dragging');
				// Settle on the nearest card.
				var card = railList.querySelector('li.product');
				var per = card ? card.offsetWidth + (parseFloat(getComputedStyle(railList).columnGap) || 0) : railList.clientWidth;
				railList.scrollTo({ left: Math.round(railList.scrollLeft / per) * per, behavior: 'smooth' });
			}
		});
		railList.addEventListener('dragstart', function (e) { e.preventDefault(); });
	}

	/* ---------- Sticky story: active step drives the image ---------- */
	var steps = $$('.th-story-step');
	var storyImgs = $$('.th-story-img');
	var dots = $$('.th-story-dots span');
	if (steps.length && 'IntersectionObserver' in window) {
		var setActive = function (idx) {
			steps.forEach(function (s, i) { s.classList.toggle('is-active', i === idx); });
			storyImgs.forEach(function (s, i) { s.classList.toggle('is-active', i === idx); });
			dots.forEach(function (s, i) { s.classList.toggle('is-active', i === idx); });
		};
		setActive(0);
		var so = new IntersectionObserver(function (entries) {
			entries.forEach(function (e) { if (e.isIntersecting) { setActive(steps.indexOf(e.target)); } });
		}, { rootMargin: '-45% 0px -45% 0px' });
		steps.forEach(function (s) { so.observe(s); });
	}

	/* ---------- Scroll-linked motion (parallax, drift, giant wordmark) ---------- */
	if (!motion) { return; }
	var heroMedia = $('.th-hero-media');
	var heroCopy = $('.th-hero-copy');
	var band = $('.th-band');
	var bandImg = $('.th-band-img img');
	var giant = $('.th-giant .elementor-heading-title');
	var shots = $$('.th-gallery > .th-shot');
	var gallery = $('.th-gallery');
	var ticking = false;

	// -1 when the element's centre is at the bottom of the screen, 0 at the centre, 1 at the top.
	function progress(el) {
		var r = el.getBoundingClientRect();
		var vh = window.innerHeight;
		return Math.max(-1.2, Math.min(1.2, ((vh / 2) - (r.top + r.height / 2)) / ((vh + r.height) / 2)));
	}
	function inView(el) {
		var r = el.getBoundingClientRect();
		return r.bottom > -100 && r.top < window.innerHeight + 100;
	}
	function frame() {
		ticking = false;
		var y = window.scrollY;
		if (heroMedia && y < window.innerHeight * 1.2) {
			heroMedia.style.translate = '0 ' + (y * 0.22).toFixed(1) + 'px';
			if (heroCopy) {
				heroCopy.style.translate = '0 ' + (y * -0.08).toFixed(1) + 'px';
				heroCopy.style.opacity = Math.max(0, 1 - y / (window.innerHeight * 0.75)).toFixed(3);
			}
		}
		if (band && bandImg && inView(band)) {
			bandImg.style.translate = '0 ' + (progress(band) * band.offsetHeight * 0.1).toFixed(1) + 'px';
		}
		if (giant && inView(giant)) {
			giant.style.setProperty('--gx', (progress(giant) * -14).toFixed(2) + '%');
		}
		if (gallery && desktop.matches && inView(gallery)) {
			var p = progress(gallery);
			shots.forEach(function (s, i) { s.style.translate = '0 ' + (p * (i % 2 ? 36 : -24)).toFixed(1) + 'px'; });
		}
	}
	function onScroll() {
		if (!ticking) { ticking = true; window.requestAnimationFrame(frame); }
	}
	window.addEventListener('scroll', onScroll, { passive: true });
	window.addEventListener('resize', onScroll);
	frame();
})();
