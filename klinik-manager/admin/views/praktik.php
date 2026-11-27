<?php
/**
 * Laporan praktik bulanan untuk disetor ke pusat.
 */
defined( 'ABSPATH' ) || exit;

$klinik_month  = Klinik_Reports::month();
$klinik_tpl    = Klinik_Reports::templates();
$klinik_visits = Klinik_Reports::visits( $klinik_month );
$klinik_clin   = current_user_can( 'klinik_view_clinical' );
$klinik_cv     = Klinik_Reports::clinic_vars();
$klinik_btn    = static function ( $key, $what, $label, $args = array(), $primary = false ) use ( $klinik_tpl, $klinik_month ) {
	if ( ! isset( $klinik_tpl[ $key ] ) ) {
		return '<span class="k-btn is-disabled" title="Template belum dipasang">' . esc_html( $label ) . '</span>';
	}
	return '<a class="k-btn' . ( $primary ? ' k-btn-primary' : '' ) . '" href="' . esc_url( Klinik_Reports::url( $what, $args + array( 'bulan' => $klinik_month ) ) ) . '">' . esc_html( $label ) . '</a>';
};
?>
<header class="k-head">
	<div>
		<h1>Laporan Praktik</h1>
		<p>Dokumen untuk disetor ke pusat, terisi data pasien yang diperiksa. Format mengikuti formulir praktik.</p>
	</div>
	<form method="get" class="k-inline">
		<?php Klinik_Admin::page_field( 'klinik-praktik' ); ?>
		<label for="k-bulan" class="screen-reader">Bulan</label>
		<input type="month" id="k-bulan" name="bulan" value="<?php echo esc_attr( $klinik_month ); ?>" max="<?php echo esc_attr( wp_date( 'Y-m' ) ); ?>">
		<button class="k-btn">Tampilkan</button>
	</form>
</header>

<?php if ( ! $klinik_tpl ) : ?>
	<div class="k-flash is-warn" role="alert">Template laporan belum dipasang. Pasang add-on template praktik (misalnya <em>Klinik Template Praktik Perawat</em>) agar dokumen bisa diunduh.</div>
<?php endif; ?>
<?php if ( '' === $klinik_cv['perawat'] || '' === $klinik_cv['sipp'] ) : ?>
	<div class="k-flash is-warn" role="alert">Nama perawat dan No. SIPP belum diisi. <a href="<?php echo esc_url( Klinik_Admin::url( 'klinik-pengaturan' ) . '#laporan' ); ?>">Lengkapi di Pengaturan → Laporan</a>.</div>
<?php endif; ?>

<section class="k-card">
	<h2>Laporan bulan <?php echo esc_html( Klinik_Reports::month_label( $klinik_month ) ); ?></h2>
	<p class="k-muted"><?php echo (int) count( $klinik_visits ); ?> kunjungan selesai diperiksa.</p>
	<div class="k-inline">
		<?php echo $klinik_btn( 'admin1', 'admin1', 'Admin 1 · Registrasi pasien' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
		<?php echo $klinik_btn( 'admin2', 'admin2', 'Admin 2 · Laporan praktik' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
		<?php echo $klinik_btn( 'admin4', 'admin4', 'Admin 4 · Ekspedisi (kosong)' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
		<?php if ( $klinik_clin && $klinik_tpl ) : ?>
			<a class="k-btn k-btn-primary" href="<?php echo esc_url( Klinik_Reports::url( 'semua', array( 'bulan' => $klinik_month ) ) ); ?>">Unduh semua dokumen (ZIP)</a>
		<?php endif; ?>
	</div>
	<?php if ( $klinik_clin ) : ?>
		<p class="k-muted">ZIP berisi Admin 1, Admin 2, dan untuk setiap pasien bulan ini: Form 1–5 serta askep kunjungan pertama dan ulang. Form lain (6–12, nota, sampul) diunduh per kunjungan lewat pilihan Dokumen lain.</p>
	<?php else : ?>
		<p class="k-muted">Dokumen per pasien memuat data klinis dan hanya bisa diunduh tenaga kesehatan.</p>
	<?php endif; ?>
</section>

<section class="k-card k-flush">
	<?php if ( ! $klinik_visits ) : ?>
		<p class="k-empty">Belum ada kunjungan selesai pada bulan ini.</p>
	<?php else : ?>
		<table class="k-table">
			<thead><tr><th>Tanggal</th><th>Pasien</th><th>Jenis</th><th>Askep</th><?php echo $klinik_clin ? '<th>Dokumen</th>' : ''; ?></tr></thead>
			<tbody>
			<?php foreach ( $klinik_visits as $klinik_v ) : ?>
				<?php
				$klinik_p    = Klinik_Patients::get( $klinik_v['patient_id'] );
				$klinik_a    = Klinik_Askep::for_visit( $klinik_v['id'] );
				$klinik_kind = $klinik_a ? $klinik_a['kind'] : Klinik_Askep::default_kind( $klinik_v );
				if ( ! $klinik_p ) {
					continue;
				}
				?>
				<tr>
					<td><?php echo esc_html( klinik_date( $klinik_v['visit_date'] ) ); ?></td>
					<td><strong><?php echo esc_html( $klinik_p['full_name'] ); ?></strong><small class="k-mono"><?php echo esc_html( $klinik_p['mrn'] ); ?></small></td>
					<td><?php echo 'ulang' === $klinik_kind ? 'Kunjungan ulang' : 'Kunjungan pertama'; ?></td>
					<td>
						<?php if ( $klinik_a ) : ?>
							<span class="k-badge is-done">Terisi</span>
						<?php else : ?>
							<span class="k-badge is-warn">Belum diisi</span>
						<?php endif; ?>
						<?php if ( $klinik_clin ) : ?>
							<a href="<?php echo esc_url( Klinik_Admin::url( 'klinik-kunjungan', array( 'view' => 'periksa', 'id' => $klinik_v['id'] ) ) ); ?>"><?php echo $klinik_a ? 'Ubah' : 'Isi askep'; ?></a>
						<?php endif; ?>
					</td>
					<?php if ( $klinik_clin ) : ?>
						<td><div class="k-actions">
							<?php echo $klinik_btn( 'form1', 'form1', 'Form 1', array( 'kunjungan' => $klinik_v['id'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
							<form method="get" class="k-doc-pick" data-doc-pick>
								<?php Klinik_Admin::page_field( 'klinik-praktik' ); ?>
								<input type="hidden" name="unduh" value="doc">
								<input type="hidden" name="kunjungan" value="<?php echo (int) $klinik_v['id']; ?>">
								<input type="hidden" name="bulan" value="<?php echo esc_attr( $klinik_month ); ?>">
								<?php wp_nonce_field( 'klinik_unduh', '_wpnonce', false ); ?>
								<label class="screen-reader" for="k-dok-<?php echo (int) $klinik_v['id']; ?>">Dokumen lain</label>
								<select id="k-dok-<?php echo (int) $klinik_v['id']; ?>" name="dok" required>
									<option value="">Dokumen lain…</option>
									<?php foreach ( Klinik_Reports::PER_VISIT as $klinik_dk ) : ?>
										<?php if ( 'form1' !== $klinik_dk && isset( $klinik_tpl[ $klinik_dk ] ) ) : ?>
											<option value="<?php echo esc_attr( $klinik_dk ); ?>"><?php echo esc_html( Klinik_Reports::DOCS[ $klinik_dk ] ); ?></option>
										<?php endif; ?>
									<?php endforeach; ?>
								</select>
								<button class="k-btn">Unduh</button>
							</form>
							<?php if ( 'ulang' === $klinik_kind ) : ?>
								<?php echo $klinik_btn( 'askep_ulang', 'ulang', 'Askep ulang', array( 'kunjungan' => $klinik_v['id'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
							<?php else : ?>
								<?php echo $klinik_btn( 'askep_awal', 'askep', 'Askep pertama', array( 'kunjungan' => $klinik_v['id'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
							<?php endif; ?>
						</div></td>
					<?php endif; ?>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
	<?php endif; ?>
</section>
<p class="k-muted">Setiap unduhan tercatat di Jejak Akses. Dokumen memuat data kesehatan pasien: kirim hanya lewat jalur resmi ke instansi yang berwenang.</p>
