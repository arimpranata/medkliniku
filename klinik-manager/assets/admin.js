(function () {
	'use strict';
	document.addEventListener('click', function (e) {
		var confirmEl = e.target.closest('[data-confirm]');
		if (confirmEl && !window.confirm(confirmEl.getAttribute('data-confirm'))) {
			e.preventDefault();
			return;
		}
		var risky = e.target.closest('[data-confirm-on]');
		if (risky && risky.checked && !window.confirm(risky.getAttribute('data-confirm-on'))) {
			e.preventDefault();
			return;
		}
		var quick = e.target.closest('[data-add-days]');
		if (quick) {
			var input = document.getElementById('k-fd');
			var base = input.getAttribute('data-base-date').split('-').map(Number);
			var d = new Date(Date.UTC(base[0], base[1] - 1, base[2] + Number(quick.getAttribute('data-add-days'))));
			input.value = d.toISOString().slice(0, 10);
		}
		var media = e.target.closest('[data-klinik-media]');
		if (media && window.wp && wp.media) {
			var target = document.getElementById(media.getAttribute('data-klinik-media'));
			var frame = wp.media({ title: 'Pilih foto', multiple: false, library: { type: 'image' } });
			frame.on('select', function () {
				target.value = frame.state().get('selection').first().toJSON().url;
			});
			frame.open();
		}
	});
	/* Tab pengaturan: tanpa JS semua bagian tetap tampil. */
	var tabs = document.querySelector('[data-tabs]');
	if (tabs) {
		var links = tabs.querySelectorAll('[data-tab]');
		var panels = document.querySelectorAll('[data-panel]');
		var bar = document.querySelector('[data-save-bar]');
		var pick = function (name) {
			panels.forEach(function (p) { p.hidden = p.getAttribute('data-panel') !== name; });
			links.forEach(function (l) { l.classList.toggle('is-active', l.getAttribute('data-tab') === name); });
			if (bar) bar.hidden = ['tautan', 'bersama', 'keamanan'].indexOf(name) >= 0;
		};
		links.forEach(function (l) {
			l.addEventListener('click', function (e) {
				e.preventDefault();
				var name = l.getAttribute('data-tab');
				pick(name);
				history.replaceState(null, '', '#' + name);
			});
		});
		var start = location.hash.slice(1);
		pick(document.querySelector('[data-tab="' + start + '"]') ? start : 'profil');
		document.querySelectorAll('[data-panel]').forEach(function (p) {
			if (p.querySelector('.has-error')) pick(p.getAttribute('data-panel'));
		});
	}

	/* Pratinjau warna dan gambar sebelum disimpan. */
	var color = document.querySelector('[data-brand-color]');
	var preview = document.querySelector('[data-brand-preview]');
	function readableOn(hex) {
		var v = [1, 3, 5].map(function (i) {
			var c = parseInt(hex.substr(i, 2), 16) / 255;
			return c <= 0.03928 ? c / 12.92 : Math.pow((c + 0.055) / 1.055, 2.4);
		});
		var l = 0.2126 * v[0] + 0.7152 * v[1] + 0.0722 * v[2];
		return (l + 0.05) / 0.05 > 1.05 / (l + 0.05) ? '#131a33' : '#ffffff';
	}
	if (color && preview) {
		var applyColor = function () {
			preview.style.setProperty('--p', color.value);
			preview.style.setProperty('--p-on', readableOn(color.value));
			var hex = document.querySelector('[data-brand-hex]');
			if (hex) hex.textContent = color.value;
		};
		color.addEventListener('input', applyColor);
		applyColor();
	}
	document.querySelectorAll('input[type=file]').forEach(function (input) {
		input.addEventListener('change', function () {
			var target = document.querySelector('[data-preview-for="' + input.name + '"]');
			if (!target || !input.files[0]) return;
			var img = document.createElement('img');
			img.src = URL.createObjectURL(input.files[0]);
			img.alt = '';
			img.setAttribute('data-preview-for', input.name);
			target.replaceWith(img);
		});
	});

	document.addEventListener('click', function (e) {
		var copy = e.target.closest('[data-copy]');
		if (!copy) return;
		var done = function (text) { copy.textContent = text; };
		if (navigator.clipboard) {
			navigator.clipboard.writeText(copy.getAttribute('data-copy')).then(function () { done('Tersalin'); }, function () { done('Salin manual'); });
		} else {
			done('Salin manual');
		}
	});

	/* Tampilan Daftar Klinik: list atau thumbnail, diingat per peramban. */
	var clinics = document.querySelector('[data-clinics]');
	if (clinics) {
		var viewBtns = document.querySelectorAll('[data-view-set]');
		var setView = function (v) {
			clinics.setAttribute('data-view', v);
			viewBtns.forEach(function (b) { b.setAttribute('aria-pressed', b.getAttribute('data-view-set') === v ? 'true' : 'false'); });
			try { localStorage.setItem('klinikDaftarView', v); } catch (err) { /* Tanpa penyimpanan tetap berjalan. */ }
		};
		viewBtns.forEach(function (b) {
			b.addEventListener('click', function () { setView(b.getAttribute('data-view-set')); });
		});
		try {
			var saved = localStorage.getItem('klinikDaftarView');
			if (saved === 'grid' || saved === 'list') setView(saved);
		} catch (err) { /* Abaikan. */ }
	}

	/* Isian dokter hanya relevan untuk peran Dokter. */
	var roleSel = document.querySelector('[data-user-role]');
	var docBox = document.querySelector('[data-doctor-fields]');
	if (roleSel && docBox) {
		var syncRole = function () { docBox.hidden = roleSel.value !== 'klinik_dokter'; };
		roleSel.addEventListener('change', syncRole);
		syncRole();
	}

	document.querySelectorAll('[data-autosubmit]').forEach(function (el) {
		el.addEventListener('change', function () { el.form.submit(); });
	});
})();

/* Estimasi biaya muncul saat layanan dipilih. */
(function () {
	document.querySelectorAll('select[data-price-select]').forEach(function (sel) {
		var note = sel.parentNode.querySelector('[data-price-note]');
		if (!note) { return; }
		var show = function () {
			var opt = sel.options[sel.selectedIndex];
			var price = opt ? opt.getAttribute('data-price') : '';
			note.hidden = !price;
			note.textContent = price ? 'Estimasi biaya: ' + price + '. Biaya akhir ditentukan sesudah pemeriksaan.' : '';
		};
		sel.addEventListener('change', show);
		show();
	});
})();

/* Fokus otomatis ke kotak cari hanya di layar lebar; di ponsel keyboard tidak langsung muncul. */
(function () {
	var el = document.querySelector('[data-focus-wide]');
	if (el && window.matchMedia('(min-width: 901px)').matches) { el.focus(); }
})();
