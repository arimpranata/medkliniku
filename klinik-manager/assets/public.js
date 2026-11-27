(function () {
	'use strict';
	var form = document.querySelector('[data-klinik-register]');
	if (!form) return;

	var steps = Array.prototype.slice.call(form.querySelectorAll('.klinik-step'));
	var labels = Array.prototype.slice.call(document.querySelectorAll('.klinik-steps li'));
	var nav = form.querySelector('.klinik-nav');
	var prev = form.querySelector('[data-prev]');
	var next = form.querySelector('[data-next]');
	var current = 0;

	function isNew() {
		var checked = form.querySelector('[name="patient_mode"]:checked');
		return !checked || checked.value === 'new';
	}

	/* Field milik mode yang tidak dipilih dinonaktifkan agar tidak ikut divalidasi. */
	function applyMode() {
		var fresh = isNew();
		form.querySelector('[data-mode-returning]').hidden = fresh;
		form.querySelector('[data-mode-returning]').querySelectorAll('input').forEach(function (el) {
			el.disabled = fresh;
			el.required = !fresh;
		});
		form.querySelector('[data-mode-new]').querySelectorAll('input,select,textarea').forEach(function (el) {
			el.disabled = !fresh;
		});
		var label = document.querySelector('[data-step-new]');
		if (label) label.hidden = !fresh;
	}

	function usable(i) {
		return !(steps[i].hasAttribute('data-mode-new') && !isNew());
	}

	function show(i) {
		current = i;
		steps.forEach(function (s, n) { s.hidden = n !== i; });
		var visible = labels.filter(function (l) { return !l.hidden; });
		var active = labels[i];
		labels.forEach(function (l) { l.classList.remove('is-active', 'is-done'); });
		visible.forEach(function (l) {
			if (l === active) l.classList.add('is-active');
			else if (visible.indexOf(l) < visible.indexOf(active)) l.classList.add('is-done');
		});
		if (active) active.setAttribute('aria-current', 'step');
		prev.hidden = i === 0;
		next.hidden = i === steps.length - 1;
	}

	function move(dir) {
		var i = current + dir;
		while (i >= 0 && i < steps.length && !usable(i)) i += dir;
		if (i >= 0 && i < steps.length) {
			show(i);
			var top = document.querySelector('.klinik-steps');
			if (top) top.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
		}
	}

	function stepValid() {
		var fields = steps[current].querySelectorAll('input,select,textarea');
		for (var i = 0; i < fields.length; i++) {
			if (!fields[i].disabled && !fields[i].reportValidity()) return false;
		}
		return true;
	}

	prev.addEventListener('click', function () { move(-1); });
	next.addEventListener('click', function () { if (stepValid()) move(1); });

	form.addEventListener('submit', function (e) {
		var fields = form.querySelectorAll('input,select,textarea');
		for (var i = 0; i < fields.length; i++) {
			if (!fields[i].disabled && !fields[i].checkValidity()) {
				var step = steps.indexOf(fields[i].closest('.klinik-step'));
				if (step >= 0) {
					e.preventDefault();
					show(step);
					fields[i].reportValidity();
					return;
				}
			}
		}
	});

	form.querySelectorAll('[name="patient_mode"]').forEach(function (r) {
		r.addEventListener('change', applyMode);
	});

	/* Pasien di bawah 18 tahun memerlukan persetujuan orang tua atau wali. */
	var birth = form.querySelector('[name="birth_date"]');
	var guardian = form.querySelector('[data-guardian]');
	function applyGuardian() {
		var b = new Date(birth.value);
		var minor = !!birth.value && isNew() && (Date.now() - b.getTime()) / 31557600000 < 18;
		guardian.hidden = !minor;
		guardian.querySelector('input').required = minor;
	}
	if (birth && guardian) { birth.addEventListener('change', applyGuardian); applyGuardian(); }

	/* Field penjamin hanya relevan untuk BPJS / asuransi. */
	var payer = form.querySelector('[name="payer"]');
	function applyPayer() {
		var v = payer.value;
		var name = form.querySelector('[data-field="payer_name"]');
		var no = form.querySelector('[data-field="insurance_no"]');
		name.hidden = v !== 'asuransi';
		no.hidden = v === 'umum';
		name.querySelector('input').required = v === 'asuransi';
		no.querySelector('input').required = v !== 'umum';
	}
	if (payer) { payer.addEventListener('change', applyPayer); applyPayer(); }

	/* Jam mengikuti sisa kuota tanggal yang dipilih. */
	var dateEl = form.querySelector('[name="visit_date"]');
	var timeEl = form.querySelector('[name="visit_time"]');
	var note = form.querySelector('[data-slot-note]');
	function loadSlots() {
		if (!dateEl.value) return;
		var chosen = timeEl.value;
		note.textContent = 'Memuat jam…';
		fetch(window.klinikPublic.slots + (window.klinikPublic.slots.indexOf('?') < 0 ? '?' : '&') + 'clinic=' + encodeURIComponent(form.getAttribute('data-clinic')) + '&date=' + encodeURIComponent(dateEl.value))
			.then(function (r) { return r.json(); })
			.then(function (data) {
				timeEl.innerHTML = '';
				var first = document.createElement('option');
				first.value = '';
				first.textContent = data.times && data.times.length ? 'Pilih jam' : 'Tidak tersedia';
				timeEl.appendChild(first);
				(data.times || []).forEach(function (t) {
					var o = document.createElement('option');
					o.textContent = t;
					o.value = t;
					if (t === chosen) o.selected = true;
					timeEl.appendChild(o);
				});
				note.textContent = data.message || '';
			})
			.catch(function () { note.textContent = 'Gagal memuat jam. Coba pilih tanggal lagi.'; });
	}
	dateEl.addEventListener('change', loadSlots);
	if (dateEl.value) loadSlots();

	/* Setelah semua siap, tampilkan mode bertahap; tanpa JS form tetap satu halaman. */
	document.querySelector('.klinik-steps').hidden = false;
	nav.hidden = false;
	applyMode();
	var err = form.querySelector('.has-error');
	var start = err ? steps.indexOf(err.closest('.klinik-step')) : 0;
	show(start < 0 ? 0 : start);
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
