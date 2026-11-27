<?php
/**
 * Field data pasien; dipakai form staf dan form publik.
 *
 * @var array $values Nilai saat ini.
 * @var array $errors Kesalahan per field.
 */
defined( 'ABSPATH' ) || exit;

// Alamat berfokus di Bali: kabupaten/kota dan kecamatan dipilih dari daftar, provinsi terisi otomatis.
// Pilihan "Luar Bali" kembali ke isian bebas. Tanpa JavaScript, field tetap berupa isian teks biasa.
if ( ! isset( $values['province'] ) || '' === (string) $values['province'] ) {
	$values['province'] = 'Bali';
}

foreach ( Klinik_Patients::schema() as $section => $fields ) : ?>
	<fieldset class="klinik-section" data-section="<?php echo esc_attr( sanitize_title( $section ) ); ?>">
		<legend><?php echo esc_html( $section ); ?></legend>
		<div class="klinik-grid">
			<?php
			foreach ( $fields as $f ) :
				$name     = $f[0];
				$label    = $f[1];
				$type     = $f[2];
				$required = ! empty( $f[3] );
				$width    = $f[4] ?? '';
				$help     = $f[5] ?? '';
				$value    = (string) ( $values[ $name ] ?? '' );
				$error    = $errors[ $name ] ?? '';
				$input_id = 'klinik-' . $name;
				$attrs    = sprintf( 'id="%s" name="%s"%s%s', esc_attr( $input_id ), esc_attr( $name ), $required ? ' required' : '', $error ? ' aria-invalid="true" aria-describedby="' . esc_attr( $input_id ) . '-err"' : '' );
				?>
				<div class="klinik-field <?php echo 'full' === $width ? 'is-full' : ''; ?> <?php echo $error ? 'has-error' : ''; ?>" data-field="<?php echo esc_attr( $name ); ?>">
					<label for="<?php echo esc_attr( $input_id ); ?>"><?php echo esc_html( $label ); ?><?php echo $required ? ' <span class="klinik-req" aria-hidden="true">*</span>' : ''; ?></label>
					<?php if ( 'textarea' === $type ) : ?>
						<textarea rows="2" <?php echo $attrs; // phpcs:ignore WordPress.Security.EscapeOutput ?>><?php echo esc_textarea( $value ); ?></textarea>
					<?php elseif ( 0 === strpos( $type, 'select:' ) ) : ?>
						<select <?php echo $attrs; // phpcs:ignore WordPress.Security.EscapeOutput ?>>
							<?php foreach ( klinik_labels( substr( $type, 7 ) ) as $key => $text ) : ?>
								<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $value, (string) $key ); ?>><?php echo esc_html( $text ); ?></option>
							<?php endforeach; ?>
						</select>
					<?php elseif ( 0 === strpos( $type, 'region:' ) ) : ?>
						<input type="text" value="<?php echo esc_attr( $value ); ?>" data-region="<?php echo esc_attr( substr( $type, 7 ) ); ?>" autocomplete="off" <?php echo $attrs; // phpcs:ignore WordPress.Security.EscapeOutput ?>>
					<?php else : ?>
						<input type="<?php echo esc_attr( $type ); ?>" value="<?php echo esc_attr( $value ); ?>" <?php echo 'date' === $type ? 'max="' . esc_attr( klinik_today() ) . '"' : ''; ?> <?php echo $attrs; // phpcs:ignore WordPress.Security.EscapeOutput ?>>
					<?php endif; ?>
					<?php if ( $help ) : ?>
						<small><?php echo esc_html( $help ); ?></small>
					<?php endif; ?>
					<?php if ( $error ) : ?>
						<p class="klinik-error" id="<?php echo esc_attr( $input_id ); ?>-err"><?php echo esc_html( $error ); ?></p>
					<?php endif; ?>
				</div>
			<?php endforeach; ?>
		</div>
	</fieldset>
<?php endforeach; ?>
<?php
static $klinik_region_js = false;
if ( ! $klinik_region_js ) :
	$klinik_region_js = true;
	?>
<script>
(function () {
	var MAP = <?php echo wp_json_encode( klinik_bali_regions() ); ?>;
	var OUT = '__luar__';
	document.querySelectorAll('input[data-region="city"]').forEach(function (city) {
		var form = city.form; if (!form) { return; }
		var dist = form.querySelector('input[data-region="district"]');
		var prov = form.querySelector('input[data-region="province"]');
		var mk = function (input, opts, placeholder) {
			var sel = document.createElement('select');
			sel.id = input.id; sel.required = input.required; sel.className = input.className;
			var o = document.createElement('option'); o.value = ''; o.textContent = placeholder; sel.appendChild(o);
			opts.forEach(function (t) { var x = document.createElement('option'); x.value = t; x.textContent = t; sel.appendChild(x); });
			input.removeAttribute('id'); input.type = 'hidden';
			input.parentNode.insertBefore(sel, input);
			return sel;
		};
		var names = Object.keys(MAP);
		var current = city.value;
		var citySel = mk(city, names.concat([OUT]), 'Pilih kabupaten / kota');
		citySel.querySelector('option[value="' + OUT + '"]').textContent = 'Luar Bali (isi manual)';
		var distSel = dist ? mk(dist, [], 'Pilih kecamatan') : null;
		var free = function (on) {
			[city, dist].forEach(function (inp) { if (inp) { inp.type = on ? 'text' : 'hidden'; } });
			if (dist) { distSel.hidden = on; distSel.required = false; }
			if (on) { city.focus(); if (prov && prov.value === 'Bali') { prov.value = ''; } }
			if (prov) { prov.readOnly = !on; }
		};
		var fillDist = function (keep) {
			if (!distSel) { return; }
			var list = MAP[citySel.value] || [];
			distSel.length = 1;
			list.forEach(function (t) { var x = document.createElement('option'); x.value = t; x.textContent = t; distSel.appendChild(x); });
			distSel.disabled = !list.length;
			distSel.value = list.indexOf(keep) >= 0 ? keep : '';
			dist.value = distSel.value;
		};
		citySel.addEventListener('change', function () {
			if (citySel.value === OUT) { city.value = ''; if (dist) { dist.value = ''; } free(true); return; }
			free(false);
			city.value = citySel.value;
			if (prov && citySel.value) { prov.value = 'Bali'; }
			fillDist('');
		});
		if (distSel) { distSel.addEventListener('change', function () { dist.value = distSel.value; }); }
		if (current && names.indexOf(current) < 0) {
			citySel.value = OUT; citySel.hidden = false; free(true); city.value = current;
		} else {
			citySel.value = current; free(false); fillDist(dist ? dist.value : '');
			if (prov && !prov.value) { prov.value = 'Bali'; }
		}
	});
})();
</script>
<?php endif; ?>
