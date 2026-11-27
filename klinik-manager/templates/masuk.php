<?php
/**
 * Satu halaman masuk untuk semua akun. Tujuan sesudah masuk ditentukan oleh akun:
 * administrator dan staf ke portal staf (klinik miliknya), pasien ke portal pasien.
 */
defined( 'ABSPATH' ) || exit;

$klinik_slug = $klinik_brand['slug'];
$klinik_body = static function () use ( $klinik_slug, $klinik_brand ) {
	?>
	<h1>Masuk</h1>
	<p class="auth-lead"><?php echo esc_html( $klinik_slug ? 'Untuk semua akun ' . $klinik_brand['name'] . '.' : 'Untuk semua akun.' ); ?> Sistem mengenali peran Anda dan langsung membuka halaman yang sesuai.</p>
	<ul class="auth-roles" aria-label="Akun yang bisa masuk di sini">
		<li>Pengelola</li><li>Dokter</li><li>Perawat</li><li>Resepsionis</li><li>Pasien</li>
	</ul>
	<?php if ( Klinik_Portal::$error ) : ?><div class="k-flash is-bad" role="alert"><?php echo esc_html( Klinik_Portal::$error ); ?></div><?php endif; ?>
	<form method="post" class="auth-form">
		<input type="hidden" name="klinik_auth" value="1">
		<?php wp_nonce_field( 'klinik_masuk', 'klinik_nonce', false ); ?>
		<div class="field"><label for="a-login">Email atau nama pengguna</label><input id="a-login" name="login" autocomplete="username" required></div>
		<div class="field"><label for="a-pass">Kata sandi</label>
			<div class="pass-wrap"><input id="a-pass" name="password" type="password" autocomplete="current-password" required><button type="button" data-show-pass aria-label="Tampilkan kata sandi"><?php echo Klinik_Portal::icon( 'eye' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></button></div>
		</div>
		<div class="auth-row">
			<label class="check"><input type="checkbox" name="remember" value="1"> Ingat saya</label>
			<a href="<?php echo esc_url( wp_lostpassword_url() ); ?>">Lupa kata sandi?</a>
		</div>
		<button class="k-btn k-btn-primary k-block auth-submit">Masuk</button>
	</form>
	<p class="auth-links">Pasien baru? <a href="<?php echo esc_url( klinik_page_url( 'daftar', $klinik_slug ) ); ?>">Buat akun pasien</a> · Akun staf dibuat oleh pengelola klinik.</p>
	<?php
};
include KLINIK_DIR . 'templates/auth-shell.php';
