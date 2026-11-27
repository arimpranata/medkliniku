<?php
defined( 'ABSPATH' ) || exit;

$klinik_today = klinik_today();
$klinik_rows  = current_user_can( 'klinik_manage_visits' ) ? Klinik_Visits::for_date( $klinik_today ) : array();
$klinik_count = array_count_values( wp_list_pluck( $klinik_rows, 'status' ) );
$klinik_pend  = current_user_can( 'klinik_manage_visits' ) ? Klinik_Visits::pending_online( 6 ) : array();
$klinik_late  = current_user_can( 'klinik_manage_visits' ) ? Klinik_Followups::listing( 'overdue', 0, 6 ) : array();
$klinik_next  = current_user_can( 'klinik_manage_visits' ) ? Klinik_Followups::listing( 'upcoming', 7, 6 ) : array();
?>
<header class="k-head">
	<div>
		<h1><?php echo esc_html( Klinik_Settings::get( 'clinic_name' ) ); ?></h1>
		<p><?php echo esc_html( klinik_date( $klinik_today, true ) ); ?></p>
	</div>
	<?php if ( current_user_can( 'klinik_manage_patients' ) ) : ?>
		<a class="k-btn k-btn-primary" href="<?php echo esc_url( Klinik_Admin::url( 'klinik-pasien', array( 'view' => 'new' ) ) ); ?>"><span class="k-btn-text"><span>Daftar pasien baru</span><small>Belum terdaftar di sistem</small></span></a>
	<?php endif; ?>
</header>

<?php if ( current_user_can( 'klinik_manage_visits' ) ) : ?>
<div class="k-stats">
	<div><strong><?php echo count( $klinik_rows ); ?></strong><span>Kunjungan hari ini</span></div>
	<div><strong><?php echo (int) ( $klinik_count['confirmed'] ?? 0 ); ?></strong><span>Menunggu dipanggil</span></div>
	<div><strong><?php echo (int) ( $klinik_count['in_progress'] ?? 0 ); ?></strong><span>Sedang diperiksa</span></div>
	<div><strong><?php echo (int) ( $klinik_count['done'] ?? 0 ); ?></strong><span>Selesai</span></div>
</div>

<div class="k-columns">
	<section class="k-card">
		<h2>Pendaftaran online perlu dikonfirmasi</h2>
		<?php if ( ! $klinik_pend ) : ?>
			<p class="k-empty">Tidak ada pendaftaran yang menunggu.</p>
		<?php else : ?>
			<ul class="k-list">
				<?php foreach ( $klinik_pend as $v ) : ?>
					<li>
						<div><strong><?php echo esc_html( $v->full_name ); ?></strong>
						<small><?php echo esc_html( klinik_date( $v->visit_date ) . ' · ' . $v->visit_time . ' · ' . $v->service ); ?></small></div>
						<a href="<?php echo esc_url( Klinik_Admin::url( 'klinik-kunjungan', array( 'date' => $v->visit_date ) ) ); ?>">Tinjau</a>
					</li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>
	</section>

	<section class="k-card">
		<h2>Kontrol kembali</h2>
		<?php if ( ! $klinik_late && ! $klinik_next ) : ?>
			<p class="k-empty">Tidak ada jadwal kontrol dalam 7 hari ke depan.</p>
		<?php else : ?>
			<ul class="k-list">
				<?php foreach ( $klinik_late as $f ) : ?>
					<li><div><strong><?php echo esc_html( $f['full_name'] ); ?></strong><small><?php echo esc_html( klinik_date( $f['due_date'] ) ); ?></small></div><span class="k-badge is-danger">Terlewat</span></li>
				<?php endforeach; ?>
				<?php foreach ( $klinik_next as $f ) : ?>
					<li><div><strong><?php echo esc_html( $f['full_name'] ); ?></strong><small><?php echo esc_html( klinik_date( $f['due_date'], true ) ); ?></small></div><span class="k-badge"><?php echo esc_html( klinik_label( 'followup', $f['status'] ) ); ?></span></li>
				<?php endforeach; ?>
			</ul>
			<p><a href="<?php echo esc_url( Klinik_Admin::url( 'klinik-kontrol' ) ); ?>">Lihat semua jadwal</a></p>
		<?php endif; ?>
	</section>
</div>
<?php endif; ?>

<?php if ( current_user_can( 'klinik_finalize_record' ) && current_user_can( 'klinik_view_clinical' ) ) : ?>
	<?php
	$klinik_mine = array_filter(
		$klinik_rows,
		static function ( $v ) {
			return in_array( $v->status, array( 'confirmed', 'in_progress' ), true ) && in_array( (int) $v->doctor_id, array( 0, get_current_user_id() ), true );
		}
	);
	?>
	<section class="k-card k-flush">
		<h2 class="k-pad">Pasien saya hari ini</h2>
		<?php if ( ! $klinik_mine ) : ?>
			<p class="k-empty">Belum ada pasien yang menunggu Anda.</p>
		<?php else : ?>
			<table class="k-table">
				<thead><tr><th>No</th><th>Jam</th><th>Pasien</th><th>Layanan</th><th>Status</th><th></th></tr></thead>
				<tbody>
				<?php foreach ( $klinik_mine as $v ) : ?>
					<tr>
						<td class="k-queue"><?php echo (int) $v->queue_no; ?></td>
						<td><?php echo esc_html( $v->visit_time ?: '–' ); ?></td>
						<td><strong><?php echo esc_html( $v->full_name ); ?></strong><small><?php echo esc_html( $v->mrn . ' · ' . klinik_age( $v->birth_date ) ); ?></small></td>
						<td><?php echo esc_html( $v->service ); ?></td>
						<td><span class="k-badge is-<?php echo esc_attr( $v->status ); ?>"><?php echo esc_html( klinik_label( 'visit', $v->status ) ); ?></span></td>
						<td class="k-actions">
							<?php if ( 'in_progress' === $v->status ) : ?>
								<a class="k-btn k-btn-primary" href="<?php echo esc_url( Klinik_Admin::url( 'klinik-kunjungan', array( 'view' => 'periksa', 'id' => $v->id ) ) ); ?>">Periksa</a>
							<?php else : ?>
								<form method="post">
									<?php Klinik_Admin::form_fields( 'set_visit_status' ); ?>
									<input type="hidden" name="visit_id" value="<?php echo (int) $v->id; ?>">
									<input type="hidden" name="status" value="in_progress">
									<button class="k-btn k-btn-primary">Panggil</button>
								</form>
							<?php endif; ?>
						</td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		<?php endif; ?>
	</section>
<?php endif; ?>

<?php
$klinik_ids = Klinik_Clinics::user_ids();
if ( current_user_can( 'klinik_view_reports' ) && ! current_user_can( 'klinik_finalize_record' ) && count( $klinik_ids ) > 1 ) :
	?>
	<section class="k-card k-flush">
		<h2 class="k-pad">Semua klinik hari ini</h2>
		<table class="k-table">
			<thead><tr><th>Klinik</th><th>Sedang dilayani</th><th>Menunggu</th><th>Selesai</th></tr></thead>
			<tbody>
			<?php foreach ( $klinik_ids as $klinik_id ) : ?>
				<?php $klinik_q = Klinik_Portal::queue_state( $klinik_id ); ?>
				<tr>
					<td><strong><?php echo esc_html( Klinik_Clinics::name( $klinik_id ) ); ?></strong></td>
					<td><?php echo esc_html( $klinik_q['now'] ? implode( ', ', wp_list_pluck( $klinik_q['now'], 'no' ) ) : '–' ); ?></td>
					<td><?php echo (int) $klinik_q['waiting']; ?></td>
					<td><?php echo (int) $klinik_q['done']; ?></td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
	</section>
<?php endif; ?>

<?php do_action( 'klinik_dashboard_after' ); ?>
