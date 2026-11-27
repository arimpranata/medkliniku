<?php
defined( 'ABSPATH' ) || exit;

$klinik_read = static function ( $k ) {
	return isset( $_POST[ $k ] ) ? sanitize_text_field( wp_unslash( $_POST[ $k ] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
};
$klinik_slug = $klinik_brand['slug'];
$klinik_body = static function () use ( $klinik_read, $klinik_slug ) {
	?>
	<h1>Buat akun pasien</h1>
	<p class="auth-lead">Setelah akun dibuat, minta kode dari petugas klinik untuk menghubungkan berkas Anda.</p>
	<?php if ( Klinik_Portal::$error ) : ?><div class="k-flash is-bad" role="alert"><?php echo esc_html( Klinik_Portal::$error ); ?></div><?php endif; ?>
	<form method="post" class="auth-form">
		<input type="hidden" name="klinik_auth" value="1">
		<?php wp_nonce_field( 'klinik_daftar', 'klinik_nonce', false ); ?>
		<div class="auth-hp" aria-hidden="true"><label>Isi kosong <input type="text" name="klinik_url" tabindex="-1" autocomplete="new-password"></label></div>
		<div class="field"><label for="a-name">Nama lengkap</label><input id="a-name" name="full_name" autocomplete="name" required value="<?php echo esc_attr( $klinik_read( 'full_name' ) ); ?>"></div>
		<div class="field"><label for="a-email">Email</label><input id="a-email" name="email" type="email" autocomplete="email" required value="<?php echo esc_attr( $klinik_read( 'email' ) ); ?>"></div>
		<div class="field"><label for="a-pass">Kata sandi</label>
			<div class="pass-wrap"><input id="a-pass" name="password" type="password" minlength="10" autocomplete="new-password" required><button type="button" data-show-pass aria-label="Tampilkan kata sandi"><?php echo Klinik_Portal::icon( 'eye' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></button></div>
			<small>Minimal 10 karakter.</small>
		</div>
		<label class="check"><input type="checkbox" name="consent" value="1" required> <span><?php echo esc_html( Klinik_Settings::globals()['consent_text'] ); ?></span></label>
		<?php klinik_privacy_notice( Klinik_Portal::current_brand()['name'] ); ?>
		<button class="k-btn k-btn-primary k-block auth-submit">Buat akun</button>
	</form>
	<p class="auth-links">Sudah punya akun? <a href="<?php echo esc_url( Klinik_Portal::login_url( $klinik_slug ) ); ?>">Masuk</a></p>
	<?php
};
include KLINIK_DIR . 'templates/auth-shell.php';
