(function () {
	'use strict';

	document.body.classList.add('thread-js-ready');

	// Sticky header shadow on scroll
	var header = document.querySelector('.thread-site-header');
	var backTop = document.querySelector('.thread-back-top');
	function onScroll() {
		var y = window.scrollY || window.pageYOffset;
		if (header) header.classList.toggle('is-scrolled', y > 8);
		if (backTop) backTop.classList.toggle('is-visible', y > 500);
	}
	window.addEventListener('scroll', onScroll, { passive: true });
	onScroll();

	// Interactive full-bleed hero carousel with autoplay and keyboard controls.
	var hero = document.querySelector('[data-thread-hero]');
	if (hero) {
		var slides = hero.querySelectorAll('.thread-hero-slide');
		var dots = hero.querySelectorAll('[data-hero-slide]');
		var currentSlide = 0;
		var heroTimer;
		function showHeroSlide(index) {
			currentSlide = (index + slides.length) % slides.length;
			slides.forEach(function (slide, i) { slide.classList.toggle('is-active', i === currentSlide); });
			dots.forEach(function (dot, i) {
				dot.classList.toggle('is-active', i === currentSlide);
				dot.setAttribute('aria-selected', i === currentSlide ? 'true' : 'false');
			});
		}
		function restartHeroTimer() {
			window.clearInterval(heroTimer);
			heroTimer = window.setInterval(function () { showHeroSlide(currentSlide + 1); }, 6500);
		}
		hero.querySelector('[data-hero-prev]').addEventListener('click', function () { showHeroSlide(currentSlide - 1); restartHeroTimer(); });
		hero.querySelector('[data-hero-next]').addEventListener('click', function () { showHeroSlide(currentSlide + 1); restartHeroTimer(); });
		dots.forEach(function (dot) {
			dot.addEventListener('click', function () { showHeroSlide(parseInt(dot.getAttribute('data-hero-slide'), 10)); restartHeroTimer(); });
		});
		hero.addEventListener('mouseenter', function () { window.clearInterval(heroTimer); });
		hero.addEventListener('mouseleave', restartHeroTimer);
		hero.addEventListener('keydown', function (event) {
			if (event.key === 'ArrowLeft') { showHeroSlide(currentSlide - 1); restartHeroTimer(); }
			if (event.key === 'ArrowRight') { showHeroSlide(currentSlide + 1); restartHeroTimer(); }
		});
		hero.setAttribute('tabindex', '0');
		restartHeroTimer();
	}

	// Mobile menu toggle
	var toggle = document.querySelector('.thread-mobile-toggle');
	var navigation = document.querySelector('#thread-navigation');
	if (toggle && navigation) {
		toggle.addEventListener('click', function () {
			var open = navigation.classList.toggle('is-open');
			toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
		});
	}

	// Search -> product search
	var search = document.querySelector('.thread-search input');
	if (search) {
		search.addEventListener('keydown', function (event) {
			if (event.key === 'Enter' && search.value.trim()) {
				window.location.href = '/?s=' + encodeURIComponent(search.value.trim()) + '&post_type=product';
			}
		});
	}

	// Wishlist heart toggle on product cards
	document.querySelectorAll('.products li.product').forEach(function (card) {
		var link = card.querySelector('a.woocommerce-loop-product__link');
		if (!link || card.querySelector('.thread-wishlist')) return;
		var button = document.createElement('button');
		button.type = 'button';
		button.className = 'thread-wishlist';
		button.setAttribute('aria-label', 'Add to wishlist');
		button.innerHTML = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>';
		button.addEventListener('click', function (e) {
			e.preventDefault();
			button.classList.toggle('is-saved');
		});
		card.appendChild(button);
	});

	// Newsletter footer
	document.querySelectorAll('.thread-newsletter').forEach(function (form) {
		form.addEventListener('submit', function (event) {
			event.preventDefault();
			var button = form.querySelector('button');
			if (button) { button.textContent = 'You\u2019re in'; button.disabled = true; }
		});
	});

	// Scroll reveal (IntersectionObserver)
	var revealItems = document.querySelectorAll('.thread-reveal');
	if ('IntersectionObserver' in window) {
		var observer = new IntersectionObserver(function (entries) {
			entries.forEach(function (entry) {
				if (entry.isIntersecting) {
					entry.target.classList.add('is-visible');
					observer.unobserve(entry.target);
				}
			});
		}, { threshold: 0.12, rootMargin: '0px 0px -60px 0px' });
		revealItems.forEach(function (item) { observer.observe(item); });
	} else {
		revealItems.forEach(function (item) { item.classList.add('is-visible'); });
	}

	// Category tabs
	document.querySelectorAll('.thread-category-tabs button').forEach(function (tab) {
		tab.addEventListener('click', function () {
			document.querySelectorAll('.thread-category-tabs button').forEach(function (item) { item.classList.remove('is-active'); });
			tab.classList.add('is-active');
			var category = tab.getAttribute('data-category');
			var url = window.threadStore && window.threadStore.shopUrl ? window.threadStore.shopUrl : '/shop/';
			window.location.href = category === 'all' ? url : url + '?product_cat=' + encodeURIComponent(category);
		});
	});

	// Back to top
	if (backTop) {
		backTop.addEventListener('click', function () { window.scrollTo({ top: 0, behavior: 'smooth' }); });
	}

	// Animated counters
	document.querySelectorAll('.thread-stat strong[data-count]').forEach(function (el) {
		var finalText = el.textContent;
		var match = finalText.match(/^([\d.]+)(.*)$/);
		if (!match) return;
		var target = parseFloat(match[1]);
		var suffix = match[2] || '';
		var isInt = String(target).indexOf('.') === -1;
		var duration = 1600;
		var start = null;
		function step(ts) {
			if (!start) start = ts;
			var p = Math.min(1, (ts - start) / duration);
			var eased = 1 - Math.pow(1 - p, 3);
			var v = target * eased;
			el.textContent = (isInt ? Math.floor(v) : v.toFixed(1)) + suffix;
			if (p < 1) requestAnimationFrame(step);
		}
		var io = new IntersectionObserver(function (entries) {
			entries.forEach(function (entry) {
				if (entry.isIntersecting) { requestAnimationFrame(step); io.unobserve(entry.target); }
			});
		}, { threshold: 0.4 });
		io.observe(el);
	});
}());
