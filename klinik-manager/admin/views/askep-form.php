<?php
/**
 * Asuhan keperawatan komplementer untuk laporan praktik.
 *
 * @var array      $visit
 * @var array      $patient
 * @var array|null $record
 */
defined( 'ABSPATH' ) || exit;

$klinik_ak      = Klinik_Askep::for_visit( $visit['id'] );
$klinik_ad      = $klinik_ak ? $klinik_ak['data'] : Klinik_Askep::blank();
$klinik_kind    = $klinik_ak ? $klinik_ak['kind'] : Klinik_Askep::default_kind( $visit );
$klinik_can_ak  = current_user_can( 'klinik_edit_clinical' );
$klinik_av      = static function ( $k ) use ( $klinik_ad ) {
	return (string) ( $klinik_ad[ $k ] ?? '' );
};
$klinik_area    = static function ( $k, $label, $rows = 2, $help = '' ) use ( $klinik_av ) {
	printf(
		'<div class="klinik-field is-full"><label for="ak-%1$s">%2$s</label><textarea id="ak-%1$s" name="%1$s" rows="%3$d">%4$s</textarea>%5$s</div>',
		esc_attr( $k ),
		esc_html( $label ),
		(int) $rows,
		esc_textarea( $klinik_av( $k ) ),
		$help ? '<small>' . esc_html( $help ) . '</small>' : ''
	);
};
$klinik_input   = static function ( $k, $label, $type = 'text', $attrs = '' ) use ( $klinik_av ) {
	printf(
		'<div class="klinik-field"><label for="ak-%1$s">%2$s</label><input id="ak-%1$s" name="%1$s" type="%3$s" value="%4$s" %5$s></div>',
		esc_attr( $k ),
		esc_html( $label ),
		esc_attr( $type ),
		esc_attr( $klinik_av( $k ) ),
		$attrs // phpcs:ignore WordPress.Security.EscapeOutput
	);
};
?>
<details class="k-card k-askep" <?php echo $klinik_ak ? '' : 'open'; ?>>
	<summary>
		<span><strong>Asuhan keperawatan komplementer</strong><small><?php echo $klinik_ak ? 'Tersimpan · ' . esc_html( 'ulang' === $klinik_kind ? 'kunjungan ulang' : 'kunjungan pertama' ) : 'Untuk laporan praktik yang disetor ke pusat'; ?></small></span>
	</summary>
	<form method="post" class="klinik-form" data-askep>
		<?php Klinik_Admin::form_fields( 'save_askep' ); ?>
		<input type="hidden" name="visit_id" value="<?php echo (int) $visit['id']; ?>">
		<fieldset <?php disabled( ! $klinik_can_ak ); ?>>
		<div class="k-askep-kind" role="radiogroup" aria-label="Jenis kunjungan">
			<label><input type="radio" name="kind" value="awal" <?php checked( $klinik_kind, 'awal' ); ?>> Kunjungan pertama</label>
			<label><input type="radio" name="kind" value="ulang" <?php checked( $klinik_kind, 'ulang' ); ?>> Kunjungan ulang</label>
		</div>
		<p class="k-muted">Tanda vital, keluhan, dan diagnosis medis diambil dari rekam medis di atas. Isi yang lain di sini.</p>

		<div class="klinik-grid">
			<?php $klinik_input( 'jam', 'Jam dikaji', 'time' ); ?>
			<?php $klinik_input( 'terapis', 'Nama terapis', 'text', 'placeholder="' . esc_attr( wp_get_current_user()->display_name ) . '"' ); ?>
			<?php $klinik_input( 'consent_nama', 'Nama di persetujuan (inform consent)', 'text', 'placeholder="' . esc_attr( $patient['full_name'] ) . '"' ); ?>
			<?php $klinik_input( 'saksi', 'Nama saksi' ); ?>
		</div>

		<div data-kind-show="awal">
			<div class="klinik-grid">
				<?php $klinik_input( 'bahasa', 'Bahasa sehari-hari' ); ?>
			</div>
			<?php $klinik_area( 'keluhan', 'Keluhan utama & riwayat penyakit', 3, 'Kosong: memakai keluhan (S) di rekam medis.' ); ?>
			<h3>Pengkajian sistem</h3>
			<div class="k-askep-grid">
				<?php foreach ( Klinik_Askep::SYSTEMS as $klinik_k => $klinik_l ) : ?>
					<?php $klinik_area( $klinik_k, $klinik_l, 2 ); ?>
				<?php endforeach; ?>
			</div>
			<div class="klinik-grid">
				<div class="klinik-field">
					<label for="ak-nyeri">Skala nyeri (1–10)</label>
					<select id="ak-nyeri" name="nyeri">
						<option value="">Tidak dinilai</option>
						<?php for ( $klinik_n = 1; $klinik_n <= 10; $klinik_n++ ) : ?>
							<option <?php selected( $klinik_av( 'nyeri' ), (string) $klinik_n ); ?>><?php echo (int) $klinik_n; ?></option>
						<?php endfor; ?>
					</select>
				</div>
				<div class="klinik-field">
					<label for="ak-cemas">Tingkat kecemasan</label>
					<select id="ak-cemas" name="cemas">
						<option value="">Tidak dinilai</option>
						<?php foreach ( array( 'ringan' => 'Ringan', 'sedang' => 'Sedang', 'berat' => 'Berat' ) as $klinik_k => $klinik_l ) : ?>
							<option value="<?php echo esc_attr( $klinik_k ); ?>" <?php selected( $klinik_av( 'cemas' ), $klinik_k ); ?>><?php echo esc_html( $klinik_l ); ?></option>
						<?php endforeach; ?>
					</select>
				</div>
			</div>
			<?php $klinik_area( 'patologis', 'Patologis', 2 ); ?>

			<h3>Masalah keperawatan</h3>
			<div class="k-askep-dx">
				<?php foreach ( Klinik_Askep::PROBLEMS as $klinik_g => $klinik_def ) : ?>
					<fieldset>
						<legend><?php echo esc_html( $klinik_def[0] ); ?></legend>
						<?php foreach ( $klinik_def[1] as $klinik_i => $klinik_l ) : ?>
							<label class="k-check"><input type="checkbox" name="dx[]" value="<?php echo esc_attr( "$klinik_g.$klinik_i" ); ?>" <?php checked( in_array( "$klinik_g.$klinik_i", (array) $klinik_ad['dx'], true ) ); ?>> <?php echo esc_html( $klinik_l ); ?></label>
						<?php endforeach; ?>
					</fieldset>
				<?php endforeach; ?>
			</div>
			<?php $klinik_area( 'dx_lain', 'Masalah keperawatan lain', 2 ); ?>
			<?php $klinik_area( 'intervensi', 'Intervensi & implementasi', 4, 'Satu baris per tindakan, boleh diawali jam. Misal: 09.10 Akupresur titik LI4 selama 10 menit' ); ?>
			<h3>Catatan perkembangan pasca terapi</h3>
			<div class="k-askep-grid">
				<?php $klinik_area( 'cp_s', 'S (subjektif)', 2 ); ?>
				<?php $klinik_area( 'cp_o', 'O (objektif)', 2 ); ?>
				<?php $klinik_area( 'cp_a', 'A (analisis)', 2 ); ?>
				<?php $klinik_area( 'cp_p', 'P (rencana)', 2 ); ?>
			</div>
			<?php $klinik_area( 'tindak_lanjut', 'Tindak lanjut', 2, 'Kosong: memakai rencana (P) di rekam medis.' ); ?>
			<?php $klinik_area( 'rekomendasi', 'Rekomendasi', 2 ); ?>
		</div>

		<div data-kind-show="ulang">
			<?php $klinik_area( 'hasil', 'Keluhan & hasil pemeriksaan', 4, 'Kosong: memakai S dan O di rekam medis.' ); ?>
			<?php $klinik_area( 'evaluasi', 'Diagnosa – intervensi – evaluasi', 4, 'Kosong: memakai masalah keperawatan dan rencana di rekam medis.' ); ?>
		</div>

		<?php if ( $klinik_can_ak ) : ?>
			<div class="k-inline">
				<button class="k-btn k-btn-primary">Simpan asuhan keperawatan</button>
				<?php if ( $klinik_ak && current_user_can( 'klinik_view_reports' ) && Klinik_Reports::has( 'ulang' === $klinik_kind ? 'askep_ulang' : 'askep_awal' ) ) : ?>
					<a class="k-btn" href="<?php echo esc_url( Klinik_Reports::url( 'ulang' === $klinik_kind ? 'ulang' : 'askep', array( 'kunjungan' => $visit['id'] ) ) ); ?>">Unduh dokumen askep</a>
				<?php endif; ?>
			</div>
		<?php endif; ?>
		</fieldset>
	</form>
</details>
<script>
(function () {
	var form = document.querySelector('[data-askep]');
	if (!form) { return; }
	var sync = function () {
		var kind = (form.querySelector('input[name="kind"]:checked') || {}).value || 'awal';
		form.querySelectorAll('[data-kind-show]').forEach(function (el) { el.hidden = el.getAttribute('data-kind-show') !== kind; });
	};
	form.querySelectorAll('input[name="kind"]').forEach(function (r) { r.addEventListener('change', sync); });
	sync();
})();
</script>
