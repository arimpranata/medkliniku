(function () {
	'use strict';
	var LOCK = 'Tidak terbuka untuk peran ini';
	var rows = {
		alergi: ['Alergi', '<span class="allergy">Penisilin</span>'],
		kontak: ['Kontak', '0812 0000 0000 · Kontak darurat: istri'],
		antrean: ['Kunjungan', 'Nomor 2 · 08.30 · Penyakit Kronis'],
		vital: ['Tanda vital', 'TD 150/95 mmHg · Nadi 82 · Suhu 36,6 °C'],
		sub: ['Subjektif', 'Pusing sejak dua hari, obat rutin habis'],
		dx: ['Diagnosis', 'I10 Hipertensi esensial'],
		rx: ['Resep', 'Amlodipin 5 mg, 1 × sehari'],
		kontrol: ['Kontrol', '16 November 2026'],
		akses: ['Jejak akses', 'Dibuka 3 kali hari ini oleh 2 petugas']
	};
	var views = {
		resepsionis: { alergi: 1, kontak: 1, antrean: 1, kontrol: 1, vital: 0, sub: 0, dx: 0, rx: 0 },
		perawat: { alergi: 1, kontak: 1, antrean: 1, vital: 1, sub: 1, dx: 1, rx: 1, kontrol: 1 },
		dokter: { alergi: 1, kontak: 1, antrean: 1, vital: 1, sub: 1, dx: 1, rx: 1, kontrol: 1 },
		pengelola: { alergi: 1, kontak: 1, antrean: 1, akses: 1, vital: 0, sub: 0, dx: 0, rx: 0 }
	};
	var body = document.getElementById('chart-body');
	var tabs = document.querySelectorAll('.role-tab');

	function render(role) {
		body.textContent = '';
		var view = views[role];
		Object.keys(view).forEach(function (key) {
			var wrap = document.createElement('div');
			wrap.className = 'chart-section' + (view[key] ? '' : ' is-locked');
			var dt = document.createElement('dt');
			dt.textContent = rows[key][0];
			var dd = document.createElement('dd');
			if (view[key]) dd.innerHTML = rows[key][1];
			else dd.textContent = LOCK;
			wrap.appendChild(dt);
			wrap.appendChild(dd);
			body.appendChild(wrap);
		});
		tabs.forEach(function (t) {
			t.setAttribute('aria-pressed', t.getAttribute('data-role') === role ? 'true' : 'false');
		});
	}
	tabs.forEach(function (t) {
		t.addEventListener('click', function () { render(t.getAttribute('data-role')); });
	});
	render('dokter');

	/* Hasil form harus langsung terlihat setelah halaman dimuat ulang. */
	if (/[?&]demo=/.test(location.search) || document.querySelector('.form-note')) {
		document.getElementById('demo').scrollIntoView({ behavior: 'instant', block: 'start' });
	}

	/* Kepala menjadi padat setelah melewati foto pembuka. */
	var top = document.querySelector('.top');
	if (top && document.body.classList.contains('home')) {
		var solid = function () { top.classList.toggle('is-solid', window.scrollY > 40); };
		window.addEventListener('scroll', solid, { passive: true });
		solid();
	}

	/* Tur produk: satu tangkapan layar tampil sesuai tab. */
	var tour = document.querySelector('[data-tour]');
	if (tour) {
		var tabs = tour.querySelectorAll('[data-tour-tab]');
		var pickTab = function (btn) {
			tabs.forEach(function (t) {
				var on = t === btn;
				t.setAttribute('aria-selected', on ? 'true' : 'false');
				t.tabIndex = on ? 0 : -1;
				document.getElementById(t.getAttribute('aria-controls')).hidden = !on;
			});
		};
		tabs.forEach(function (t, i) {
			t.tabIndex = i === 0 ? 0 : -1;
			t.addEventListener('click', function () { pickTab(t); });
			t.addEventListener('keydown', function (e) {
				if (e.key !== 'ArrowRight' && e.key !== 'ArrowLeft' && e.key !== 'ArrowDown' && e.key !== 'ArrowUp') return;
				e.preventDefault();
				var step = e.key === 'ArrowRight' || e.key === 'ArrowDown' ? 1 : -1;
				var next = tabs[(i + step + tabs.length) % tabs.length];
				pickTab(next);
				next.focus();
			});
		});
	}
})();

/* Mode terang/gelap: tombol menyimpan pilihan; tanpa pilihan mengikuti perangkat. */
(function () {
	var btn = document.querySelector('[data-theme-toggle]');
	if (!btn) { return; }
	var root = document.documentElement;
	var media = window.matchMedia ? window.matchMedia('(prefers-color-scheme: dark)') : null;
	function current() {
		var t = root.getAttribute('data-theme');
		return t || (media && media.matches ? 'dark' : 'light');
	}
	function label() { btn.setAttribute('aria-pressed', current() === 'dark' ? 'true' : 'false'); }
	btn.addEventListener('click', function () {
		var next = current() === 'dark' ? 'light' : 'dark';
		root.setAttribute('data-theme', next);
		try { localStorage.setItem('kk-theme', next); } catch (e) {}
		label();
	});
	label();
})();

/* Ponsel: lembar menu, deretan geser, tur geser, bilah aksi bawah. */
(function () {
	'use strict';
	var narrow = window.matchMedia('(max-width: 760px)');

	// Lembar menu dari bawah; tutup dengan tombol, ketuk latar, Esc, atau geser ke bawah.
	var sheet = document.getElementById('kk-menu');
	var opener = document.querySelector('[data-sheet-open]');
	if (sheet && opener && typeof sheet.showModal === 'function') {
		var close = function () {
			sheet.classList.add('is-closing');
			sheet.style.transform = 'translateY(100%)';
			setTimeout(function () { sheet.close(); sheet.classList.remove('is-closing'); sheet.style.transform = ''; }, 200);
		};
		opener.addEventListener('click', function () { sheet.showModal(); });
		sheet.addEventListener('click', function (e) {
			if (e.target === sheet) {
				var r = sheet.getBoundingClientRect();
				if (e.clientY < r.top || e.clientY > r.bottom || e.clientX < r.left || e.clientX > r.right) { close(); }
				return;
			}
			if (e.target.closest('[data-sheet-close]')) { close(); }
		});
		var startY = null, dy = 0;
		sheet.addEventListener('pointerdown', function (e) {
			if (!e.target.closest('[data-sheet-grip]') && sheet.scrollTop > 0) { return; }
			if (e.target.closest('a, button')) { return; }
			startY = e.clientY; dy = 0; sheet.classList.add('is-dragging');
			sheet.setPointerCapture(e.pointerId);
		});
		sheet.addEventListener('pointermove', function (e) {
			if (startY === null) { return; }
			dy = Math.max(0, e.clientY - startY);
			sheet.style.transform = 'translateY(' + dy + 'px)';
		});
		var end = function () {
			if (startY === null) { return; }
			startY = null; sheet.classList.remove('is-dragging');
			if (dy > 90) { close(); } else { sheet.style.transform = ''; }
		};
		sheet.addEventListener('pointerup', end);
		sheet.addEventListener('pointercancel', end);
	} else if (opener) {
		opener.hidden = true;
	}

	// Titik penanda untuk setiap deretan [data-swipe].
	document.querySelectorAll('[data-swipe]').forEach(function (row) {
		var items = row.children;
		if (items.length < 2) { return; }
		var dots = document.createElement('div');
		dots.className = 'swipe-dots';
		dots.setAttribute('aria-hidden', 'true');
		for (var i = 0; i < items.length; i++) {
			(function (n) {
				var b = document.createElement('button');
				b.type = 'button';
				b.tabIndex = -1;
				b.addEventListener('click', function () { row.scrollTo({ left: items[n].offsetLeft - row.offsetLeft - 20, behavior: 'smooth' }); });
				dots.appendChild(b);
			})(i);
		}
		row.insertAdjacentElement('afterend', dots);
		var mark = function () {
			var w = items[0].getBoundingClientRect().width + 12;
			var n = Math.min(items.length - 1, Math.round(row.scrollLeft / w));
			Array.prototype.forEach.call(dots.children, function (d, i) { d.setAttribute('aria-current', i === n ? 'true' : 'false'); });
		};
		row.addEventListener('scroll', function () { window.requestAnimationFrame(mark); }, { passive: true });
		mark();
	});

	// Tur: chip memilih layar; geser layar memindahkan chip aktif.
	var stage = document.querySelector('[data-tour-stage]');
	var tabs = document.querySelectorAll('[data-tour-tab]');
	if (stage && tabs.length) {
		var frames = stage.querySelectorAll('.frame');
		var setChip = function (i) {
			tabs.forEach(function (t, n) { t.setAttribute('aria-selected', n === i ? 'true' : 'false'); });
			var chip = tabs[i];
			var bar = chip.parentElement;
			bar.scrollTo({ left: chip.offsetLeft - bar.offsetLeft - 20, behavior: 'smooth' });
		};
		tabs.forEach(function (t, i) {
			t.addEventListener('click', function () {
				if (!narrow.matches) { return; }
				stage.scrollTo({ left: frames[i].offsetLeft - stage.offsetLeft - 20, behavior: 'smooth' });
			});
		});
		var last = -1;
		stage.addEventListener('scroll', function () {
			if (!narrow.matches) { return; }
			window.requestAnimationFrame(function () {
				var w = frames[0].getBoundingClientRect().width + 12;
				var i = Math.min(frames.length - 1, Math.round(stage.scrollLeft / w));
				if (i !== last) { last = i; setChip(i); }
			});
		}, { passive: true });
	}

	// Bilah aksi bawah: muncul sesudah hero, sembunyi di bagian form demo.
	var bar = document.querySelector('[data-m-cta]');
	var hero = document.querySelector('.hx');
	var demo = document.getElementById('demo');
	if (bar && 'IntersectionObserver' in window) {
		bar.hidden = false;
		var heroIn = true, demoIn = false;
		var sync = function () { bar.classList.toggle('is-off', heroIn || demoIn); };
		if (hero) { new IntersectionObserver(function (e) { heroIn = e[0].isIntersecting; sync(); }, { threshold: 0.15 }).observe(hero); } else { heroIn = false; }
		if (demo) { new IntersectionObserver(function (e) { demoIn = e[0].isIntersecting; sync(); }).observe(demo); }
		sync();
	}
})();
