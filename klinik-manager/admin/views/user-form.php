<?php
/** @var WP_User|null $target */
defined( 'ABSPATH' ) || exit;

$klinik_f     = Klinik_Admin::$form;
$klinik_val   = static function ( $key, $fallback = '' ) use ( $klinik_f ) {
	return (string) ( $klinik_f[ $key ] ?? $fallback );
};
$klinik_roles = Klinik_Users::assignable();
$klinik_role  = $klinik_f['role'] ?? ( $target ? ( $target->roles[0] ?? '' ) : 'klinik_dokter' );
$klinik_mine  = $klinik_f['clinics'] ?? ( $target ? Klinik_Users::clinics_of( $target ) : array( Klinik_Clinics::ctx() ) );
$klinik_meta  = static function ( $key ) use ( $target, $klinik_val ) {
	return $klinik_val( $key, $target ? (string) get_user_meta( $target->ID, $key, true ) : '' );
};
?>
<header class="k-head">
	<div>
		<p class="k-crumb"><a href="<?php echo esc_url( Klinik_Admin::url( 'klinik-pengguna' ) ); ?>">‹ Pengguna</a></p>
		<h1><?php echo $target ? 'Ubah pengguna' : 'Tambah pengguna'; ?></h1>
		<?php if ( ! $target ) : ?><p>Bila email sudah terdaftar sebagai staf, akun itu ditambahkan ke klinik yang dipilih.</p><?php endif; ?>
	</div>
</header>
<form method="post" class="k-card klinik-form" enctype="multipart/form-data">
	<?php Klinik_Admin::form_fields( 'save_user' ); ?>
	<input type="hidden" name="user_id" value="<?php echo (int) ( $target ? $target->ID : 0 ); ?>">
	<div class="klinik-grid">
		<div class="klinik-field"><label for="u-name">Nama lengkap</label><input id="u-name" name="full_name" required value="<?php echo esc_attr( $klinik_val( 'full_name', $target ? $target->display_name : '' ) ); ?>"></div>
		<div class="klinik-field"><label for="u-email">Email</label><input id="u-email" type="email" name="email" required value="<?php echo esc_attr( $klinik_val( 'email', $target ? $target->user_email : '' ) ); ?>"></div>
		<div class="klinik-field"><label for="u-role">Peran</label>
			<select id="u-role" name="role" data-user-role>
				<?php foreach ( $klinik_roles as $key => $label ) : ?>
					<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $klinik_role, $key ); ?>><?php echo esc_html( $label ); ?></option>
				<?php endforeach; ?>
			</select>
		</div>
		<fieldset class="klinik-field"><legend>Klinik</legend>
			<?php foreach ( Klinik_Clinics::user_ids() as $klinik_id ) : ?>
				<label class="k-check"><input type="checkbox" name="clinics[]" value="<?php echo (int) $klinik_id; ?>" <?php checked( in_array( $klinik_id, array_map( 'intval', $klinik_mine ), true ) ); ?>> <?php echo esc_html( Klinik_Clinics::name( $klinik_id ) ); ?></label>
			<?php endforeach; ?>
		</fieldset>
	</div>
	<div class="klinik-grid k-doctor-fields" data-doctor-fields>
		<div class="klinik-field"><label for="u-sp">Spesialisasi</label><input id="u-sp" name="klinik_specialty" value="<?php echo esc_attr( $klinik_meta( 'klinik_specialty' ) ); ?>"></div>
		<div class="klinik-field"><label for="u-sip">Nomor SIP</label><input id="u-sip" name="klinik_sip" value="<?php echo esc_attr( $klinik_meta( 'klinik_sip' ) ); ?>"></div>
		<div class="klinik-field"><label for="u-sc">Jadwal praktik</label><input id="u-sc" name="klinik_schedule" value="<?php echo esc_attr( $klinik_meta( 'klinik_schedule' ) ); ?>"></div>
		<div class="klinik-field"><label for="u-ph">Foto</label><input id="u-ph" type="file" name="photo_file" accept="image/png,image/jpeg,image/webp"></div>
		<div class="klinik-field is-full"><label class="k-check"><input type="checkbox" name="klinik_public" value="1" <?php checked( $klinik_meta( 'klinik_public' ), '1' ); ?>> Tampilkan di halaman klinik dan form pendaftaran</label></div>
	</div>
	<?php if ( ! $target ) : ?><p class="k-muted">Kata sandi sementara dibuat otomatis dan tampil sekali setelah disimpan.</p><?php endif; ?>
	<div class="k-formbar"><button class="k-btn k-btn-primary"><?php echo $target ? 'Simpan pengguna' : 'Buat akun'; ?></button></div>
</form>
