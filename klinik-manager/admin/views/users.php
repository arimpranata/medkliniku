<?php
defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.Security.NonceVerification
$klinik_tab = isset( $_GET['peran'] ) ? sanitize_key( $_GET['peran'] ) : '';
$klinik_q   = isset( $_GET['q'] ) ? sanitize_text_field( wp_unslash( $_GET['q'] ) ) : '';
// phpcs:enable
$klinik_tabs = array( '' => 'Semua staf', 'klinik_pengelola' => 'Pengelola', 'klinik_dokter' => 'Dokter', 'klinik_perawat' => 'Perawat', 'klinik_resepsionis' => 'Resepsionis', 'pasien' => 'Akun pasien' );
$klinik_tab  = isset( $klinik_tabs[ $klinik_tab ] ) ? $klinik_tab : '';
$klinik_name = Klinik_Clinics::name( Klinik_Clinics::ctx() );
$klinik_act  = static function ( $action, $user_id, $label, array $extra = array(), $confirm = '', $class = 'k-btn k-btn-ghost' ) {
	?>
	<form method="post">
		<?php Klinik_Admin::form_fields( $action ); ?>
		<input type="hidden" name="user_id" value="<?php echo (int) $user_id; ?>">
		<?php foreach ( $extra as $k => $v ) : ?><input type="hidden" name="<?php echo esc_attr( $k ); ?>" value="<?php echo esc_attr( $v ); ?>"><?php endforeach; ?>
		<button class="<?php echo esc_attr( $class ); ?>" <?php echo $confirm ? 'data-confirm="' . esc_attr( $confirm ) . '"' : ''; ?>><?php echo esc_html( $label ); ?></button>
	</form>
	<?php
};
?>
<header class="k-head">
	<div><h1>Pengguna</h1><p><?php echo esc_html( $klinik_name ); ?></p></div>
	<a class="k-btn k-btn-primary" href="<?php echo esc_url( Klinik_Admin::url( 'klinik-pengguna', array( 'view' => 'new' ) ) ); ?>">Tambah pengguna</a>
</header>

<?php if ( Klinik_Admin::$new_account ) : ?>
	<section class="k-card k-newacc" role="status">
		<h2>Akun dibuat: <?php echo esc_html( Klinik_Admin::$new_account['name'] ); ?></h2>
		<p>Serahkan langsung ke pengguna. Kata sandi sementara ini hanya tampil sekali, dan pengguna diminta menggantinya setelah masuk.</p>
		<dl>
			<div><dt>Email</dt><dd class="k-mono"><?php echo esc_html( Klinik_Admin::$new_account['login'] ); ?></dd></div>
			<div><dt>Kata sandi sementara</dt><dd class="k-mono"><?php echo esc_html( Klinik_Admin::$new_account['password'] ); ?></dd></div>
		</dl>
	</section>
<?php endif; ?>

<nav class="k-tabs">
	<?php foreach ( $klinik_tabs as $key => $label ) : ?>
		<a class="<?php echo $key === $klinik_tab ? 'is-active' : ''; ?>" href="<?php echo esc_url( Klinik_Admin::url( 'klinik-pengguna', $key ? array( 'peran' => $key ) : array() ) ); ?>"><?php echo esc_html( $label ); ?></a>
	<?php endforeach; ?>
</nav>

<form method="get" class="k-search">
	<?php Klinik_Admin::page_field( 'klinik-pengguna' ); ?>
	<input type="hidden" name="peran" value="<?php echo esc_attr( $klinik_tab ); ?>">
	<input type="search" name="q" value="<?php echo esc_attr( $klinik_q ); ?>" placeholder="Nama atau email" aria-label="Cari pengguna">
	<button class="k-btn">Cari</button>
</form>

<section class="k-card k-flush">
<?php if ( 'pasien' === $klinik_tab ) : ?>
	<?php $klinik_rows = Klinik_Users::patient_accounts( $klinik_q ); ?>
	<?php if ( ! $klinik_rows ) : ?>
		<p class="k-empty">Belum ada akun pasien yang terhubung. Buat kode akun dari berkas pasien.</p>
	<?php else : ?>
		<table class="k-table">
			<thead><tr><th>Akun</th><th>Berkas pasien</th><th>Status</th><th></th></tr></thead>
			<tbody>
			<?php foreach ( $klinik_rows as $row ) : ?>
				<?php $u = $row['user']; ?>
				<tr>
					<td><strong><?php echo esc_html( $u->display_name ); ?></strong><small><?php echo esc_html( $u->user_email ); ?></small></td>
					<td><?php echo esc_html( $row['patient'] ); ?><small class="k-mono"><?php echo esc_html( $row['mrn'] ); ?></small></td>
					<td><span class="k-badge <?php echo get_user_meta( $u->ID, 'klinik_disabled', true ) ? 'is-danger' : 'is-done'; ?>"><?php echo get_user_meta( $u->ID, 'klinik_disabled', true ) ? 'Nonaktif' : 'Aktif'; ?></span></td>
					<td class="k-actions">
						<?php
						if ( Klinik_Users::can_edit( $u ) ) {
							$klinik_act( 'user_reset', $u->ID, 'Kirim atur sandi' );
							$klinik_off = (bool) get_user_meta( $u->ID, 'klinik_disabled', true );
							$klinik_act( 'user_status', $u->ID, $klinik_off ? 'Aktifkan' : 'Nonaktifkan', array( 'disable' => $klinik_off ? 0 : 1 ), $klinik_off ? '' : 'Nonaktifkan akun pasien ini?' );
						}
						$klinik_act( 'patient_unlink', $u->ID, 'Putuskan', array( 'patient_id' => $row['patient_id'] ), 'Putuskan akun ini dari berkas pasien? Pasien tidak lagi melihat riwayatnya di portal.' );
						?>
					</td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
	<?php endif; ?>
<?php else : ?>
	<?php $klinik_rows = Klinik_Users::staff( $klinik_tab, $klinik_q ); ?>
	<?php if ( ! $klinik_rows ) : ?>
		<p class="k-empty">Belum ada pengguna pada daftar ini.</p>
	<?php else : ?>
		<table class="k-table">
			<thead><tr><th>Nama</th><th>Peran</th><th>Klinik</th><th>Status</th><th></th></tr></thead>
			<tbody>
			<?php foreach ( $klinik_rows as $u ) : ?>
				<?php
				$klinik_off  = (bool) get_user_meta( $u->ID, 'klinik_disabled', true );
				$klinik_edit = Klinik_Users::can_edit( $u );
				?>
				<tr>
					<td><strong><?php echo esc_html( $u->display_name ); ?></strong><small><?php echo esc_html( $u->user_email ); ?></small></td>
					<td><?php echo esc_html( Klinik_Users::role_label( $u ) ); ?></td>
					<td><?php echo (int) count( Klinik_Users::clinics_of( $u ) ); ?></td>
					<td><span class="k-badge <?php echo $klinik_off ? 'is-danger' : 'is-done'; ?>"><?php echo $klinik_off ? 'Nonaktif' : 'Aktif'; ?></span></td>
					<td class="k-actions">
						<?php if ( $klinik_edit ) : ?>
							<a class="k-btn" href="<?php echo esc_url( Klinik_Admin::url( 'klinik-pengguna', array( 'view' => 'edit', 'id' => $u->ID ) ) ); ?>">Ubah</a>
							<?php $klinik_act( 'user_reset', $u->ID, 'Kirim atur sandi' ); ?>
							<?php $klinik_act( 'user_status', $u->ID, $klinik_off ? 'Aktifkan' : 'Nonaktifkan', array( 'disable' => $klinik_off ? 0 : 1 ), $klinik_off ? '' : 'Nonaktifkan akun ini? Pengguna langsung keluar dan tidak bisa masuk.' ); ?>
						<?php endif; ?>
						<?php if ( Klinik_Users::can_remove( $u ) ) : ?>
							<?php $klinik_act( 'user_remove', $u->ID, 'Keluarkan', array(), 'Keluarkan pengguna dari klinik ini? Akun dan riwayat kerjanya tetap ada.' ); ?>
						<?php endif; ?>
						<?php if ( ! $klinik_edit && ! Klinik_Users::can_remove( $u ) ) : ?>
							<small><?php echo (int) $u->ID === get_current_user_id() ? 'Akun Anda' : 'Dikelola pusat'; ?></small>
						<?php endif; ?>
					</td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
	<?php endif; ?>
<?php endif; ?>
</section>
<p class="k-muted">Akun tidak dihapus agar riwayat rekam medis dan jejak akses tetap utuh. Gunakan Nonaktifkan atau Keluarkan.</p>
