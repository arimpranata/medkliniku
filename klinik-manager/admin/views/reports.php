<?php
defined( 'ABSPATH' ) || exit;

global $wpdb;
$klinik_month = isset( $_GET['month'] ) && preg_match( '/^\d{4}-\d{2}$/', sanitize_text_field( wp_unslash( $_GET['month'] ) ) ) ? sanitize_text_field( wp_unslash( $_GET['month'] ) ) : wp_date( 'Y-m' ); // phpcs:ignore WordPress.Security.NonceVerification
$klinik_from  = $klinik_month . '-01';
$klinik_to    = ( new DateTimeImmutable( $klinik_from, wp_timezone() ) )->modify( 'last day of this month' )->format( 'Y-m-d' );
$klinik_stat  = Klinik_Visits::counts_between( $klinik_from, $klinik_to );
$klinik_n     = static function ( $key ) use ( $klinik_stat ) {
	return isset( $klinik_stat[ $key ] ) ? (int) $klinik_stat[ $key ]->n : 0;
};
$klinik_new   = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . klinik_table( 'patients' ) . ' WHERE clinic_id = %d AND created_at BETWEEN %s AND %s', Klinik_Clinics::ctx(), $klinik_from . ' 00:00:00', $klinik_to . ' 23:59:59' ) );
$klinik_serv  = Klinik_Visits::services_between( $klinik_from, $klinik_to );
$klinik_diag  = Klinik_Records::top_diagnoses( $klinik_from, $klinik_to );
$klinik_bar   = static function ( $n, $max ) {
	return $max ? round( $n / $max * 100 ) : 0;
};
?>
<header class="k-head">
	<div><h1>Laporan</h1><p><?php echo esc_html( klinik_date( $klinik_from ) . ' – ' . klinik_date( $klinik_to ) ); ?></p></div>
	<form method="get" class="k-inline">
		<?php Klinik_Admin::page_field( 'klinik-laporan' ); ?>
		<input type="month" name="month" value="<?php echo esc_attr( $klinik_month ); ?>" aria-label="Bulan" data-autosubmit>
	</form>
</header>
<div class="k-stats">
	<div><strong><?php echo (int) $klinik_n( 'done' ); ?></strong><span>Kunjungan selesai</span></div>
	<div><strong><?php echo (int) $klinik_new; ?></strong><span>Pasien baru</span></div>
	<div><strong><?php echo (int) $klinik_n( 'no_show' ); ?></strong><span>Tidak hadir</span></div>
	<div><strong><?php echo (int) $klinik_n( 'cancelled' ); ?></strong><span>Batal</span></div>
</div>
<?php $klinik_ids = Klinik_Clinics::user_ids(); ?>
<?php if ( count( $klinik_ids ) > 1 ) : ?>
	<section class="k-card k-flush">
		<table class="k-table">
			<thead><tr><th>Perbandingan klinik</th><th>Selesai</th><th>Pasien baru</th><th>Tidak hadir</th><th>Batal</th></tr></thead>
			<tbody>
			<?php foreach ( $klinik_ids as $klinik_id ) : ?>
				<?php
				$klinik_row = Klinik_Visits::counts_between( $klinik_from, $klinik_to, $klinik_id );
				$klinik_add = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . klinik_table( 'patients' ) . ' WHERE clinic_id = %d AND created_at BETWEEN %s AND %s', $klinik_id, $klinik_from . ' 00:00:00', $klinik_to . ' 23:59:59' ) );
				?>
				<tr>
					<td><strong><?php echo esc_html( Klinik_Clinics::name( $klinik_id ) ); ?></strong></td>
					<?php foreach ( array( 'done', null, 'no_show', 'cancelled' ) as $klinik_key ) : ?>
						<td><?php echo (int) ( null === $klinik_key ? $klinik_add : ( $klinik_row[ $klinik_key ]->n ?? 0 ) ); ?></td>
					<?php endforeach; ?>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
	</section>
<?php endif; ?>
<div class="k-columns">
	<section class="k-card">
		<h2>Diagnosis terbanyak</h2>
		<?php if ( ! $klinik_diag ) : ?>
			<p class="k-empty">Belum ada rekam medis final pada bulan ini.</p>
		<?php else : ?>
			<?php $klinik_max = max( $klinik_diag ); ?>
			<ul class="k-bars">
				<?php foreach ( $klinik_diag as $label => $n ) : ?>
					<li><span><?php echo esc_html( $label ); ?></span><b style="--w:<?php echo (int) $klinik_bar( $n, $klinik_max ); ?>%"></b><em><?php echo (int) $n; ?></em></li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>
	</section>
	<section class="k-card">
		<h2>Kunjungan per layanan</h2>
		<?php if ( ! $klinik_serv ) : ?>
			<p class="k-empty">Belum ada kunjungan selesai pada bulan ini.</p>
		<?php else : ?>
			<?php $klinik_max = (int) $klinik_serv[0]->n; ?>
			<ul class="k-bars">
				<?php foreach ( $klinik_serv as $s ) : ?>
					<li><span><?php echo esc_html( $s->service ?: 'Tanpa layanan' ); ?></span><b style="--w:<?php echo (int) $klinik_bar( $s->n, $klinik_max ); ?>%"></b><em><?php echo (int) $s->n; ?></em></li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>
	</section>
</div>
