<?php
defined( 'ABSPATH' ) || exit;

$klinik_date  = isset( $_GET['date'] ) && klinik_is_date( sanitize_text_field( wp_unslash( $_GET['date'] ) ) ) ? sanitize_text_field( wp_unslash( $_GET['date'] ) ) : klinik_today(); // phpcs:ignore WordPress.Security.NonceVerification
$klinik_rows  = Klinik_Visits::for_date( $klinik_date );
$klinik_clin  = current_user_can( 'klinik_view_clinical' );
$klinik_shift = static function ( $days ) use ( $klinik_date ) {
	return ( new DateTimeImmutable( $klinik_date, wp_timezone() ) )->modify( "$days days" )->format( 'Y-m-d' );
};
?>
<header class="k-head">
	<div>
		<h1>Antrean</h1>
		<p><?php echo esc_html( klinik_date( $klinik_date, true ) ); ?> · <?php echo count( $klinik_rows ); ?> kunjungan</p>
	</div>
	<form method="get" class="k-inline">
		<?php Klinik_Admin::page_field( 'klinik-kunjungan' ); ?>
		<a class="k-btn" href="<?php echo esc_url( Klinik_Admin::url( 'klinik-kunjungan', array( 'date' => $klinik_shift( -1 ) ) ) ); ?>" aria-label="Hari sebelumnya">‹</a>
		<input type="date" name="date" value="<?php echo esc_attr( $klinik_date ); ?>" aria-label="Tanggal" data-autosubmit>
		<a class="k-btn" href="<?php echo esc_url( Klinik_Admin::url( 'klinik-kunjungan', array( 'date' => $klinik_shift( 1 ) ) ) ); ?>" aria-label="Hari berikutnya">›</a>
		<a class="k-btn" target="_blank" rel="noopener" href="<?php echo esc_url( klinik_page_url( 'antrean', (string) Klinik_Clinics::get( Klinik_Clinics::ctx() )['slug'] ) ); ?>">Layar antrean</a>
		<a class="k-btn k-btn-primary" href="<?php echo esc_url( Klinik_Admin::url( 'klinik-pasien' ) ); ?>">Tambah kunjungan</a>
	</form>
</header>

<section class="k-card k-flush">
	<?php if ( ! $klinik_rows ) : ?>
		<p class="k-empty">Belum ada kunjungan pada tanggal ini. Untuk pasien yang datang langsung, cari pasiennya lalu klik Daftarkan kunjungan.</p>
	<?php else : ?>
		<table class="k-table">
			<thead><tr><th>No</th><th>Jam</th><th>Pasien</th><th>Layanan / dokter</th><th>Status</th><th></th></tr></thead>
			<tbody>
			<?php foreach ( $klinik_rows as $v ) : ?>
				<tr>
					<td class="k-queue"><?php echo (int) $v->queue_no; ?></td>
					<td><?php echo esc_html( $v->visit_time ?: '–' ); ?></td>
					<td>
						<a href="<?php echo esc_url( Klinik_Admin::url( 'klinik-pasien', array( 'view' => 'detail', 'id' => $v->patient_id ) ) ); ?>"><strong><?php echo esc_html( $v->full_name ); ?></strong></a>
						<small><?php echo esc_html( $v->mrn . ' · ' . $v->gender . ' · ' . klinik_age( $v->birth_date ) . ' · ' . klinik_label( 'source', $v->source ) ); ?></small>
						<?php if ( ! $v->is_verified ) : ?><span class="k-badge is-warn">Identitas belum dicek</span><?php endif; ?>
						<?php if ( $v->intake_note ) : ?><small class="k-note"><?php echo esc_html( $v->intake_note ); ?></small><?php endif; ?>
					</td>
					<td><?php echo esc_html( $v->service ); ?><small><?php echo esc_html( klinik_doctor_name( $v->doctor_id ) ); ?></small></td>
					<td><span class="k-badge is-<?php echo esc_attr( $v->status ); ?>"><?php echo esc_html( klinik_label( 'visit', $v->status ) ); ?></span></td>
					<td class="k-actions">
						<?php
						$klinik_buttons = array();
						if ( 'pending' === $v->status ) {
							$klinik_buttons = array( array( 'confirmed', 'Konfirmasi', 'k-btn-primary' ), array( 'cancelled', 'Batalkan', 'k-btn-ghost' ) );
						} elseif ( 'confirmed' === $v->status ) {
							$klinik_buttons = array( array( 'in_progress', 'Panggil', 'k-btn-primary' ), array( 'no_show', 'Tidak hadir', 'k-btn-ghost' ), array( 'cancelled', 'Batalkan', 'k-btn-ghost' ) );
						} elseif ( 'in_progress' === $v->status ) {
							$klinik_buttons = array( array( 'confirmed', 'Kembalikan', 'k-btn-ghost' ) );
						}
						foreach ( $klinik_buttons as $b ) :
							?>
							<form method="post">
								<?php Klinik_Admin::form_fields( 'set_visit_status' ); ?>
								<input type="hidden" name="visit_id" value="<?php echo (int) $v->id; ?>">
								<input type="hidden" name="status" value="<?php echo esc_attr( $b[0] ); ?>">
								<button class="k-btn <?php echo esc_attr( $b[2] ); ?>" <?php echo 'cancelled' === $b[0] || 'no_show' === $b[0] ? 'data-confirm="Yakin mengubah status kunjungan ini?"' : ''; ?>><?php echo esc_html( $b[1] ); ?></button>
							</form>
						<?php endforeach; ?>
						<?php if ( $klinik_clin && in_array( $v->status, array( 'in_progress', 'done' ), true ) ) : ?>
							<a class="k-btn <?php echo 'in_progress' === $v->status ? 'k-btn-primary' : ''; ?>" href="<?php echo esc_url( Klinik_Admin::url( 'klinik-kunjungan', array( 'view' => 'periksa', 'id' => $v->id ) ) ); ?>"><?php echo 'done' === $v->status ? 'Rekam medis' : 'Periksa'; ?></a>
						<?php endif; ?>
					</td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
	<?php endif; ?>
</section>
