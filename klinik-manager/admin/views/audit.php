<?php
defined( 'ABSPATH' ) || exit;

$klinik_paged = max( 1, absint( $_GET['paged'] ?? 1 ) ); // phpcs:ignore WordPress.Security.NonceVerification
list( $klinik_rows, $klinik_total ) = Klinik_Audit::recent( $klinik_paged );
?>
<header class="k-head">
	<div><h1>Jejak Akses</h1><p>Catatan siapa membuka dan mengubah data pasien di klinik ini.</p></div>
	<form method="post">
		<?php Klinik_Admin::form_fields( 'export_audit' ); ?>
		<button class="k-btn">Unduh arsip CSV</button>
	</form>
</header>
<section class="k-card k-flush">
	<table class="k-table">
		<thead><tr><th>Waktu</th><th>Pengguna</th><th>Aktivitas</th><th>Pasien</th><th>IP</th></tr></thead>
		<tbody>
		<?php foreach ( $klinik_rows as $l ) : ?>
			<?php $klinik_u = get_userdata( $l->user_id ); ?>
			<tr>
				<td><?php echo esc_html( klinik_datetime( $l->created_at ) ); ?></td>
				<td><?php echo esc_html( $klinik_u ? $klinik_u->display_name : 'Pendaftar online' ); ?></td>
				<td><?php echo esc_html( ( Klinik_Audit::LABELS[ $l->action ] ?? $l->action ) . ( 'clear_audit' === $l->action ? ' (' . (int) $l->object_id . ' baris)' : '' ) ); ?></td>
				<td><?php if ( $l->patient_id ) : ?><a href="<?php echo esc_url( Klinik_Admin::url( 'klinik-pasien', array( 'view' => 'detail', 'id' => $l->patient_id ) ) ); ?>">#<?php echo (int) $l->patient_id; ?></a><?php endif; ?></td>
				<td class="k-mono"><?php echo esc_html( $l->ip ); ?></td>
			</tr>
		<?php endforeach; ?>
		</tbody>
	</table>
</section>
<?php
$klinik_pages = (int) ceil( $klinik_total / 50 );
if ( $klinik_pages > 1 ) {
	echo '<nav class="k-pages">' . wp_kses_post( paginate_links( array( 'base' => add_query_arg( 'paged', '%#%' ), 'current' => $klinik_paged, 'total' => $klinik_pages ) ) ) . '</nav>';
}
?>
<?php if ( current_user_can( 'manage_options' ) ) : ?>
	<form method="post" class="k-card k-danger">
		<?php Klinik_Admin::form_fields( 'clear_audit' ); ?>
		<h2>Hapus jejak akses</h2>
		<p>Jejak akses adalah bukti siapa membuka data pasien. Unduh arsipnya dulu, dan hapus hanya sesuai kebijakan retensi klinik. Penghapusan tidak bisa dibatalkan, dan catatan bahwa Anda menghapusnya tetap tersimpan.</p>
		<div class="klinik-grid">
			<div class="klinik-field"><label for="k-older">Yang dihapus</label>
				<select id="k-older" name="older_than">
					<option value="365">Lebih lama dari 1 tahun</option>
					<option value="180">Lebih lama dari 6 bulan</option>
					<option value="90">Lebih lama dari 3 bulan</option>
					<option value="0">Semua jejak klinik ini</option>
				</select>
			</div>
			<div class="klinik-field"><label for="k-word">Ketik HAPUS untuk mengonfirmasi</label><input id="k-word" name="confirm_word" autocomplete="off" required></div>
		</div>
		<div class="k-formbar"><button class="k-btn k-btn-danger">Hapus jejak akses</button></div>
	</form>
<?php endif; ?>
