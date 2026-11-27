<?php
/**
 * Reset data klinik: diajukan administrator, disetujui pengelola klinik, lalu dijalankan.
 */
defined( 'ABSPATH' ) || exit;

$klinik_admin   = current_user_can( 'manage_options' );
$klinik_mine    = Klinik_Clinics::user_ids();
$klinik_clinics = Klinik_Clinics::all();
$klinik_rows    = array_filter(
	Klinik_Reset::all(),
	static function ( $r ) use ( $klinik_admin, $klinik_mine ) {
		return $klinik_admin || in_array( (int) $r['clinic_id'], $klinik_mine, true );
	}
);
$klinik_name = static function ( $uid ) {
	$u = $uid ? get_userdata( $uid ) : null;
	return $u ? $u->display_name : '–';
};
$klinik_when = static function ( $ts ) {
	return $ts ? wp_date( 'j M Y, H.i', $ts ) : '';
};
$klinik_badge = array(
	'pending'   => 'is-pending',
	'approved'  => 'is-confirmed',
	'rejected'  => 'is-cancelled',
	'done'      => 'is-done',
	'cancelled' => '',
	'expired'   => '',
);
?>
<div class="k-head">
	<div>
		<h1>Reset Data Klinik</h1>
		<p>Menghapus data satu klinik untuk menjaga keabsahan data, misalnya data uji coba atau salah input. Selalu dengan persetujuan pengelola klinik itu.</p>
	</div>
</div>

<section class="k-card">
	<h2>Cara kerja</h2>
	<ol class="k-steps">
		<li><strong>Administrator website mengajukan</strong> klinik, data yang dihapus, dan alasannya. Pengelola klinik menerima email.</li>
		<li><strong>Pengelola klinik menyetujui</strong> dengan mengetik nama kliniknya, atau menolak. Pengaju tidak bisa menyetujui sendiri.</li>
		<li><strong>Administrator menjalankan</strong> dengan mengetik HAPUS, paling lambat 72 jam sesudah disetujui.</li>
	</ol>
	<p class="k-note"><strong>Perhatian.</strong> Penghapusan tidak bisa dibatalkan. Rekam medis wajib disimpan sesuai Permenkes 24/2022 tentang Rekam Medis; jangan menghapus rekam medis pasien sungguhan kecuali untuk data uji atau salah input. Buat cadangan database lebih dulu. Jejak akses tidak ikut dihapus, dan setiap langkah di halaman ini tercatat di sana.</p>
</section>

<?php if ( $klinik_admin ) : ?>
<section class="k-card">
	<h2>Ajukan reset</h2>
	<form method="post" class="klinik-form" data-reset-form>
		<?php Klinik_Admin::form_fields( 'reset_request' ); ?>
		<?php Klinik_Admin::page_field( 'klinik-reset' ); ?>
		<p class="klinik-field">
			<label for="k-reset-clinic">Klinik</label>
			<select id="k-reset-clinic" name="clinic_id" required>
				<option value="">Pilih klinik</option>
				<?php foreach ( $klinik_clinics as $klinik_c ) : ?>
					<?php $klinik_auth = Klinik_Reset::authorities( $klinik_c['id'] ); ?>
					<option value="<?php echo (int) $klinik_c['id']; ?>"><?php echo esc_html( $klinik_c['name'] . ( $klinik_auth ? ' · ' . count( $klinik_auth ) . ' pengelola' : ' · belum ada pengelola' ) ); ?></option>
				<?php endforeach; ?>
			</select>
		</p>
		<fieldset class="k-scopes">
			<legend>Data yang dihapus</legend>
			<?php foreach ( Klinik_Reset::SCOPES as $klinik_key => $klinik_s ) : ?>
				<label class="k-scope">
					<input type="checkbox" name="scopes[]" value="<?php echo esc_attr( $klinik_key ); ?>" data-implies="<?php echo esc_attr( implode( ' ', $klinik_s[2] ) ); ?>">
					<span><strong><?php echo esc_html( $klinik_s[0] ); ?></strong><small><?php echo esc_html( $klinik_s[1] ); ?></small></span>
				</label>
			<?php endforeach; ?>
		</fieldset>
		<p class="klinik-field">
			<label for="k-reset-reason">Alasan</label>
			<textarea id="k-reset-reason" name="reason" rows="3" minlength="10" required placeholder="Contoh: data uji coba sebelum klinik mulai beroperasi pada 1 Desember."></textarea>
			<small>Dibaca pengelola klinik dan tercatat di jejak akses.</small>
		</p>
		<button class="k-btn k-btn-primary">Kirim permintaan ke pengelola klinik</button>
	</form>
</section>
<script>
document.querySelectorAll('[data-reset-form] [data-implies]').forEach(function (box, _, all) {
	box.addEventListener('change', function () {
		var form = box.form, need = {};
		form.querySelectorAll('[data-implies]').forEach(function (b) {
			if (b.checked) { (b.getAttribute('data-implies') || '').split(' ').forEach(function (k) { if (k) { need[k] = 1; } }); }
		});
		form.querySelectorAll('[data-implies]').forEach(function (b) {
			var forced = !!need[b.value];
			if (forced) { b.checked = true; }
			b.disabled = forced;
			b.closest('.k-scope').classList.toggle('is-implied', forced);
		});
	});
});
document.querySelectorAll('[data-reset-form]').forEach(function (f) {
	f.addEventListener('submit', function () { f.querySelectorAll('[data-implies]').forEach(function (b) { b.disabled = false; }); });
});
</script>
<?php endif; ?>

<section class="k-card">
	<h2>Permintaan</h2>
	<?php if ( ! $klinik_rows ) : ?>
		<p class="k-empty">Belum ada permintaan reset.</p>
	<?php endif; ?>
	<?php foreach ( $klinik_rows as $klinik_r ) : ?>
		<?php
		$klinik_c     = Klinik_Clinics::get( $klinik_r['clinic_id'] );
		$klinik_cname = $klinik_c ? $klinik_c['name'] : 'Klinik #' . (int) $klinik_r['clinic_id'];
		$klinik_live  = in_array( $klinik_r['status'], array( 'pending', 'approved' ), true );
		$klinik_can   = 'pending' === $klinik_r['status'] && Klinik_Reset::is_authority( $klinik_r['clinic_id'] ) && (int) $klinik_r['requested_by'] !== get_current_user_id();
		?>
		<article class="k-reset">
			<header>
				<strong><?php echo esc_html( $klinik_cname ); ?></strong>
				<span class="k-badge <?php echo esc_attr( $klinik_badge[ $klinik_r['status'] ] ?? '' ); ?>"><?php echo esc_html( Klinik_Reset::STATUS[ $klinik_r['status'] ] ?? $klinik_r['status'] ); ?></span>
			</header>
			<dl>
				<dt>Data</dt>
				<dd><?php echo esc_html( implode( ', ', array_map( static function ( $s ) { return Klinik_Reset::SCOPES[ $s ][0] ?? $s; }, $klinik_r['scopes'] ) ) ); ?></dd>
				<?php if ( $klinik_live ) : ?>
					<dt>Akan terhapus</dt>
					<dd>
						<?php
						$klinik_n = Klinik_Reset::counts( $klinik_r['clinic_id'], $klinik_r['scopes'] );
						echo esc_html(
							$klinik_n ? implode(
								' · ',
								array_map(
									static function ( $k, $v ) {
										return $k . ': ' . number_format_i18n( $v );
									},
									array_keys( $klinik_n ),
									$klinik_n
								)
							) : 'Tidak ada data'
						);
						?>
					</dd>
				<?php endif; ?>
				<?php if ( 'done' === $klinik_r['status'] ) : ?>
					<dt>Terhapus</dt>
					<dd>
						<?php
						echo esc_html(
							$klinik_r['result'] ? implode(
								' · ',
								array_map(
									static function ( $k, $v ) {
										return $k . ': ' . number_format_i18n( $v );
									},
									array_keys( $klinik_r['result'] ),
									$klinik_r['result']
								)
							) : 'Tidak ada data'
						);
						?>
						<small><?php echo esc_html( $klinik_when( $klinik_r['done_at'] ) ); ?></small>
					</dd>
				<?php endif; ?>
				<dt>Alasan</dt>
				<dd><?php echo esc_html( $klinik_r['reason'] ); ?></dd>
				<dt>Diajukan</dt>
				<dd><?php echo esc_html( $klinik_name( $klinik_r['requested_by'] ) . ' · ' . $klinik_when( $klinik_r['requested_at'] ) ); ?></dd>
				<?php if ( $klinik_r['approved_by'] ) : ?>
					<dt><?php echo 'rejected' === $klinik_r['status'] ? 'Ditolak' : 'Disetujui'; ?></dt>
					<dd><?php echo esc_html( $klinik_name( $klinik_r['approved_by'] ) . ' · ' . $klinik_when( $klinik_r['approved_at'] ) . ( $klinik_r['note'] ? ' · "' . $klinik_r['note'] . '"' : '' ) ); ?></dd>
				<?php elseif ( 'pending' === $klinik_r['status'] ) : ?>
					<dt>Penyetuju</dt>
					<dd><?php echo esc_html( implode( ', ', wp_list_pluck( Klinik_Reset::authorities( $klinik_r['clinic_id'] ), 'display_name' ) ) ?: 'Belum ada pengelola klinik' ); ?></dd>
				<?php endif; ?>
			</dl>

			<?php if ( $klinik_can ) : ?>
				<div class="k-reset-actions">
					<form method="post" class="k-inline">
						<?php Klinik_Admin::form_fields( 'reset_decide' ); ?>
						<?php Klinik_Admin::page_field( 'klinik-reset' ); ?>
						<input type="hidden" name="request_id" value="<?php echo esc_attr( $klinik_r['id'] ); ?>">
						<input type="hidden" name="decision" value="approve">
						<label>Ketik <strong><?php echo esc_html( $klinik_cname ); ?></strong> untuk menyetujui
							<input name="confirm_name" autocomplete="off" required>
						</label>
						<input name="note" placeholder="Catatan (opsional)">
						<button class="k-btn k-btn-danger">Setujui penghapusan</button>
					</form>
					<form method="post" class="k-inline">
						<?php Klinik_Admin::form_fields( 'reset_decide' ); ?>
						<?php Klinik_Admin::page_field( 'klinik-reset' ); ?>
						<input type="hidden" name="request_id" value="<?php echo esc_attr( $klinik_r['id'] ); ?>">
						<input type="hidden" name="decision" value="reject">
						<input name="note" placeholder="Alasan menolak (opsional)">
						<button class="k-btn">Tolak</button>
					</form>
				</div>
			<?php elseif ( 'pending' === $klinik_r['status'] && ! $klinik_admin ) : ?>
				<p class="k-muted">Menunggu keputusan pengelola klinik.</p>
			<?php endif; ?>

			<?php if ( $klinik_admin && 'approved' === $klinik_r['status'] ) : ?>
				<form method="post" class="k-inline k-reset-actions">
					<?php Klinik_Admin::form_fields( 'reset_execute' ); ?>
					<?php Klinik_Admin::page_field( 'klinik-reset' ); ?>
					<input type="hidden" name="request_id" value="<?php echo esc_attr( $klinik_r['id'] ); ?>">
					<label>Ketik <strong>HAPUS</strong> <input name="confirm_word" autocomplete="off" required pattern="HAPUS"></label>
					<button class="k-btn k-btn-danger">Jalankan reset sekarang</button>
					<small class="k-muted">Berlaku sampai <?php echo esc_html( $klinik_when( $klinik_r['approved_at'] + Klinik_Reset::APPROVED_TTL ) ); ?>.</small>
				</form>
			<?php endif; ?>
			<?php if ( $klinik_admin && $klinik_live ) : ?>
				<form method="post" class="k-inline">
					<?php Klinik_Admin::form_fields( 'reset_cancel' ); ?>
					<?php Klinik_Admin::page_field( 'klinik-reset' ); ?>
					<input type="hidden" name="request_id" value="<?php echo esc_attr( $klinik_r['id'] ); ?>">
					<button class="k-btn k-btn-ghost">Batalkan permintaan</button>
				</form>
			<?php endif; ?>
		</article>
	<?php endforeach; ?>
</section>
