(function () {
	'use strict';
	function withQuery(url, query) {
		return url + (url.indexOf('?') < 0 ? '?' : '&') + query;
	}

	/* Pilihan jam mengikuti kuota klinik pada tanggal yang dipilih. */
	document.querySelectorAll('[data-slots]').forEach(function (form) {
		var date = form.querySelector('[name="visit_date"]');
		var time = form.querySelector('[name="visit_time"]');
		var note = form.querySelector('[data-slot-note]');
		date.addEventListener('change', function () {
			if (!date.value) return;
			note.textContent = 'Memuat jam…';
			fetch(withQuery(window.klinikPortal.slots, 'clinic=' + form.getAttribute('data-clinic') + '&date=' + encodeURIComponent(date.value)))
				.then(function (r) { return r.json(); })
				.then(function (data) {
					time.textContent = '';
					var first = document.createElement('option');
					first.value = '';
					first.textContent = data.times && data.times.length ? 'Pilih jam' : 'Tidak tersedia';
					time.appendChild(first);
					(data.times || []).forEach(function (t) {
						var o = document.createElement('option');
						o.value = t;
						o.textContent = t;
						time.appendChild(o);
					});
					note.textContent = data.message || '';
				})
				.catch(function () { note.textContent = 'Gagal memuat jam. Coba pilih tanggal lagi.'; });
		});
	});

	/* Tampilkan kata sandi. */
	document.querySelectorAll('[data-show-pass]').forEach(function (btn) {
		btn.addEventListener('click', function () {
			var input = btn.parentNode.querySelector('input');
			input.type = input.type === 'password' ? 'text' : 'password';
		});
	});

	/* Tautan layar antrean membuka jendela sendiri; tanpa JS tetap tab baru. */
	document.querySelectorAll('[data-popup]').forEach(function (link) {
		link.addEventListener('click', function (e) {
			var win = window.open(link.href, link.target, 'popup=yes,width=1280,height=760');
			if (win) e.preventDefault();
		});
	});

	/* Layanan geser: tombol panah menggeser satu kartu, nonaktif di ujung. */
	var slider = document.querySelector('[data-slider]');
	var sliderNav = document.querySelector('[data-slider-nav]');
	if (slider && sliderNav) {
		var btns = sliderNav.querySelectorAll('[data-slide]');
		var sync = function () {
			var max = slider.scrollWidth - slider.clientWidth - 2;
			sliderNav.hidden = max <= 0;
			btns[0].disabled = slider.scrollLeft <= 2;
			btns[1].disabled = slider.scrollLeft >= max;
		};
		btns.forEach(function (b) {
			b.addEventListener('click', function () {
				var card = slider.querySelector('li');
				var step = card ? card.getBoundingClientRect().width + 14 : slider.clientWidth;
				slider.scrollBy({ left: step * Number(b.getAttribute('data-slide')), behavior: 'smooth' });
			});
		});
		slider.addEventListener('scroll', sync, { passive: true });
		window.addEventListener('resize', sync);
		sync();
	}

	/* Angka antrean di halaman klinik. */
	var live = document.querySelector('[data-live-queue]');
	if (live) {
		var pull = function () {
			if (document.hidden) return;
			fetch(withQuery(window.klinikPortal.queue, 'clinic=' + live.getAttribute('data-live-queue') + '&_=' + Date.now()))
				.then(function (r) { return r.json(); })
				.then(function (s) {
					live.querySelector('[data-live="now"]').textContent = s.now.length ? s.now.map(function (n) { return n.no; }).join(', ') : '–';
					live.querySelector('[data-live="waiting"]').textContent = s.waiting;
				})
				.catch(function () {});
		};
		setInterval(pull, 20000);
	}

	/* Layar antrean. */
	var board = document.querySelector('[data-queue]');
	if (!board) return;

	var skew = Number(board.getAttribute('data-ts')) * 1000 - Date.now();
	var tz = Number(board.getAttribute('data-tz')) * 1000;
	var clock = board.querySelector('[data-clock]');
	function tick() {
		var d = new Date(Date.now() + skew + tz);
		var two = function (n) { return (n < 10 ? '0' : '') + n; };
		clock.textContent = two(d.getUTCHours()) + '.' + two(d.getUTCMinutes()) + '.' + two(d.getUTCSeconds());
	}
	tick();
	setInterval(tick, 1000);

	var soundOn = false;
	var audio = null;
	var seen = null;

	function chime() {
		if (!audio) return;
		[0, 0.22].forEach(function (at, i) {
			var osc = audio.createOscillator();
			var gain = audio.createGain();
			osc.frequency.value = i ? 880 : 660;
			gain.gain.setValueAtTime(0.001, audio.currentTime + at);
			gain.gain.exponentialRampToValueAtTime(0.3, audio.currentTime + at + 0.03);
			gain.gain.exponentialRampToValueAtTime(0.001, audio.currentTime + at + 0.5);
			osc.connect(gain).connect(audio.destination);
			osc.start(audio.currentTime + at);
			osc.stop(audio.currentTime + at + 0.55);
		});
	}
	function announce(no) {
		if (!soundOn) return;
		chime();
		if ('speechSynthesis' in window) {
			var say = new SpeechSynthesisUtterance('Nomor antrean ' + no + ', silakan masuk.');
			say.lang = 'id-ID';
			setTimeout(function () { window.speechSynthesis.speak(say); }, 800);
		}
	}

	function draw(key, items, empty) {
		var box = board.querySelector('.tv-nums[data-q="' + key + '"]');
		box.textContent = '';
		if (!items.length) {
			var p = document.createElement('p');
			p.className = 'tv-none';
			p.textContent = empty;
			box.appendChild(p);
			return;
		}
		items.forEach(function (item) {
			var wrap = document.createElement('div');
			wrap.className = 'tv-tile';
			var no = document.createElement('strong');
			no.textContent = item.no;
			var svc = document.createElement('span');
			svc.textContent = item.service;
			wrap.appendChild(no);
			wrap.appendChild(svc);
			box.appendChild(wrap);
		});
	}
	function text(key, value) {
		var el = board.querySelector('[data-q="' + key + '"]');
		if (el) el.textContent = value;
	}
	function apply(s) {
		var fresh = s.now.map(function (n) { return n.no; });
		var called = seen ? fresh.filter(function (n) { return seen.indexOf(n) < 0; }) : [];
		seen = fresh;
		draw('now', s.now, 'Belum ada');
		draw('next', s.next, 'Tidak ada antrean');
		text('waiting', s.waiting);
		text('done', s.done);
		text('hours', s.hours);
		text('date', s.date);
		var notice = board.querySelector('[data-q="notice"]');
		notice.hidden = s.open;
		notice.textContent = s.notice || 'Klinik tutup hari ini';
		skew = s.ts * 1000 - Date.now();
		if (called.length) {
			board.querySelector('.tv-now').classList.remove('is-called');
			void board.offsetWidth;
			board.querySelector('.tv-now').classList.add('is-called');
			called.forEach(announce);
		}
	}
	var offline = board.querySelector('[data-offline]');
	function refresh() {
		fetch(withQuery(window.klinikPortal.queue, 'clinic=' + board.getAttribute('data-queue') + '&_=' + Date.now()))
			.then(function (r) { if (!r.ok) throw new Error('queue'); return r.json(); })
			.then(function (s) { offline.hidden = true; apply(s); })
			.catch(function () { offline.hidden = false; });
	}
	refresh();
	setInterval(refresh, 8000);

	function toggleState(btn, on) {
		btn.querySelector('[data-on]').hidden = !on;
		btn.querySelector('[data-off]').hidden = on;
	}
	var soundBtn = board.querySelector('[data-sound]');
	soundBtn.addEventListener('click', function () {
		soundOn = !soundOn;
		if (soundOn && !audio && (window.AudioContext || window.webkitAudioContext)) {
			audio = new (window.AudioContext || window.webkitAudioContext)();
		}
		if (soundOn) chime();
		soundBtn.setAttribute('aria-pressed', soundOn ? 'true' : 'false');
		toggleState(soundBtn, soundOn);
	});

	var fsBtn = board.querySelector('[data-fullscreen]');
	var lock = null;
	function toggleFullscreen() {
		if (document.fullscreenElement) {
			document.exitFullscreen();
		} else if (document.documentElement.requestFullscreen) {
			document.documentElement.requestFullscreen().catch(function () {});
		}
	}
	fsBtn.addEventListener('click', toggleFullscreen);
	document.addEventListener('keydown', function (e) {
		if (e.key === 'f' || e.key === 'F') toggleFullscreen();
	});
	document.addEventListener('fullscreenchange', function () {
		var on = !!document.fullscreenElement;
		toggleState(fsBtn, on);
		document.body.classList.toggle('is-fullscreen', on);
		if (on && navigator.wakeLock) {
			navigator.wakeLock.request('screen').then(function (l) { lock = l; }).catch(function () {});
		} else if (lock) {
			lock.release();
			lock = null;
		}
	});

	var idle;
	document.addEventListener('mousemove', function () {
		document.body.classList.remove('is-idle');
		clearTimeout(idle);
		idle = setTimeout(function () { document.body.classList.add('is-idle'); }, 3000);
	});
})();

/* Ponsel: label kolom untuk tabel-kartu, menu aktif terlihat, bilah aksi halaman klinik. */
(function () {
	'use strict';
	document.querySelectorAll('.klinik-app .k-table').forEach(function (table) {
		var heads = Array.prototype.map.call(table.querySelectorAll('thead th'), function (th) { return th.textContent.trim(); });
		if (!heads.length) { return; }
		table.querySelectorAll('tbody tr').forEach(function (tr) {
			Array.prototype.forEach.call(tr.children, function (td, i) {
				if (td.tagName === 'TD' && heads[i] && !td.hasAttribute('data-label') && !td.hasAttribute('colspan')) { td.setAttribute('data-label', heads[i]); }
			});
		});
	});
	var active = document.querySelector('.side-nav a.is-active');
	if (active && window.matchMedia('(max-width: 900px)').matches) {
		var nav = active.parentElement;
		nav.scrollLeft = active.offsetLeft - (nav.clientWidth - active.clientWidth) / 2;
	}
	var bar = document.querySelector('[data-m-bar]');
	var hero = document.querySelector('.cl-hero');
	if (bar && hero && 'IntersectionObserver' in window) {
		new IntersectionObserver(function (e) { bar.classList.toggle('is-off', e[0].isIntersecting); }, { threshold: 0.4 }).observe(hero);
	}
})();
