/* Thread admin screens: photo pickers, live preview and show/hide fields. */
(function () {
	'use strict';
	var d = document;
	function $(s, c) { return (c || d).querySelector(s); }
	function $$(s, c) { return Array.prototype.slice.call((c || d).querySelectorAll(s)); }

	$$('[data-tha-media]').forEach(function (box) {
		var input = $('input[type=hidden]', box), view = $('.tha-media-p', box), clear = $('[data-clear]', box), many = box.hasAttribute('data-many'), frame;
		$('[data-pick]', box).addEventListener('click', function () {
			if (!window.wp || !wp.media) { return; }
			if (!frame) {
				frame = wp.media({ title: many ? 'Choose photos' : 'Choose a photo', multiple: many ? 'add' : false, library: { type: 'image' }, button: { text: 'Use ' + (many ? 'these photos' : 'this photo') } });
				frame.on('select', function () {
					var list = frame.state().get('selection').toJSON();
					input.value = list.map(function (i) { return i.id; }).join(',');
					view.replaceChildren.apply(view, list.map(function (i) { var m = new Image(); m.src = (i.sizes && i.sizes.medium ? i.sizes.medium : i).url; m.alt = ''; return m; }));
					clear.hidden = !list.length;
					draw();
				});
			}
			frame.open();
		});
		clear.addEventListener('click', function () { input.value = ''; view.replaceChildren(); clear.hidden = true; draw(); });
	});

	var auto = $('[data-tha-auto]');
	if (auto) { auto.addEventListener('change', function () { $('[data-tha-own]').hidden = auto.checked; }); }

	var form = $('[data-tha-form]');
	function money(n) { return '₹' + Number(n).toLocaleString('en-IN'); }
	function draw() {
		if (!form) { return; }
		var f = form.elements, col = $('[name=colour]:checked', form), price = f.price.value, sale = f.sale.value, isNew = !!(col && col.value === 'new');
		$('[data-p-name]').textContent = f.name.value || 'Product name';
		$('[data-p-price]').textContent = price ? money(sale || price) : 'Price';
		$('[data-p-was]').textContent = price && sale ? money(price) : '';
		$('[data-p-col]').textContent = isNew ? (f.colour_new.value || 'New colour') : (col ? col.dataset.name : 'Colour');
		$('[data-p-hex]').style.background = isNew ? f.colour_hex.value : (col ? col.dataset.hex : '#ccc');
		var pic = $('[name=image]', form).parentNode.querySelector('img'), ph = $('.tha-ph'), none = d.createElement('span');
		none.textContent = 'Your photo';
		ph.replaceChildren(pic ? pic.cloneNode() : none);
		$('[data-tha-show=cat]').hidden = f.category.value !== 'new';
		f.category_new.required = f.category.value === 'new';
		$('[data-tha-show=col]').hidden = !isNew;
		f.colour_new.required = isNew;
		var one = $('[name=sizing]:checked', form).value === 'one';
		$('[data-tha-sizes]').hidden = one;
		$('[data-tha-one]').hidden = !one;
	}
	if (form) {
		form.addEventListener('input', draw);
		form.addEventListener('change', draw);
		draw();
		form.addEventListener('submit', function (e) {
			if (!$('[name=image]', form).value) {
				e.preventDefault();
				window.alert('Choose a main photo first.');
				$('[name=image]', form).parentNode.querySelector('[data-pick]').focus();
			}
		});
	}
})();
