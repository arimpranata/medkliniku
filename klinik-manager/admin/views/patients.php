<?php
defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.Security.NonceVerification
$klinik_q      = isset( $_GET['q'] ) ? sanitize_text_field( wp_unslash( $_GET['q'] ) ) : '';
$klinik_status = isset( $_GET['status'] ) && 'inactive' === $_GET['status'] ? 'inactive' : 'active';
$klinik_paged  = max( 1, absint( $_GET['paged'] ?? 1 ) );
// phpcs:enable
list( $klinik_rows, $klinik_total ) = Klinik_Patients::search( $klinik_q, $klinik_paged, 25, $klinik_status );
?>
<header class="k-head">
	<div><h1>Pasien</h1><p><?php echo (int) $klinik_total; ?> pasien <?php echo 'inactive' === $klinik_status ? 'nonaktif' : 'aktif'; ?></p></div>
	<a class="k-btn k-btn-primary" href="<?php echo esc_url( Klinik_Admin::url( 'klinik-pasien', array( 'view' => 'new' ) ) ); ?>"><span class="k-btn-text"><span>Daftar pasien baru</span><small>Belum terdaftar di sistem</small></span></a>
</header>

<form method="get" class="k-search">
	<?php Klinik_Admin::page_field( 'klinik-pasien' ); ?>
	<input type="search" name="q" value="<?php echo esc_attr( $klinik_q ); ?>" placeholder="Nama, No. RM, telepon, atau NIK lengkap" aria-label="Cari pasien" data-focus-wide>
	<select name="status" aria-label="Status pasien" data-autosubmit>
		<option value="active" <?php selected( $klinik_status, 'active' ); ?>>Aktif</option>
		<option value="inactive" <?php selected( $klinik_status, 'inactive' ); ?>>Nonaktif</option>
	</select>
	<button class="k-btn">Cari</button>
</form>

<section class="k-card k-flush">
	<?php if ( ! $klinik_rows ) : ?>
		<p class="k-empty"><?php echo $klinik_q ? 'Tidak ada pasien yang cocok. Coba kata kunci lain atau tambahkan pasien baru.' : 'Belum ada data pasien.'; ?></p>
	<?php else : ?>
		<table class="k-table">
			<thead><tr><th>No. RM</th><?php echo Klinik_Clinics::shared() ? '<th>Klinik</th>' : ''; ?><th>Nama</th><th>Umur</th><th>Telepon</th><th>Penjamin</th><th>Kunjungan terakhir</th></tr></thead>
			<tbody>
			<?php foreach ( $klinik_rows as $p ) : ?>
				<tr>
					<td class="k-mono"><?php echo esc_html( $p->mrn ); ?></td>
					<?php if ( Klinik_Clinics::shared() ) : ?><td><?php echo esc_html( Klinik_Clinics::name( $p->clinic_id ) ); ?></td><?php endif; ?>
					<td>
						<a href="<?php echo esc_url( Klinik_Admin::url( 'klinik-pasien', array( 'view' => 'detail', 'id' => $p->id ) ) ); ?>"><strong><?php echo esc_html( $p->full_name ); ?></strong></a>
						<?php if ( ! $p->is_verified ) : ?><span class="k-badge is-warn">Belum dicek</span><?php endif; ?>
					</td>
					<td><?php echo esc_html( $p->gender . ' · ' . klinik_age( $p->birth_date ) ); ?></td>
					<td><?php echo esc_html( $p->phone ); ?></td>
					<td><?php echo esc_html( klinik_label( 'payer', $p->payer ) ); ?></td>
					<td><?php echo $p->last_visit ? esc_html( klinik_date( $p->last_visit ) ) : '–'; ?></td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
	<?php endif; ?>
</section>
<?php
$klinik_pages = (int) ceil( $klinik_total / 25 );
if ( $klinik_pages > 1 ) {
	echo '<nav class="k-pages">' . wp_kses_post(
		paginate_links(
			array(
				'base'    => add_query_arg( 'paged', '%#%' ),
				'current' => $klinik_paged,
				'total'   => $klinik_pages,
			)
		)
	) . '</nav>';
}
