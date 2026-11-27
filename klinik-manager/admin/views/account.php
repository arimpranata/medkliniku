<?php
defined( 'ABSPATH' ) || exit;
$klinik_me = wp_get_current_user();
?>
<header class="k-head"><div><h1>Akun Saya</h1><p><?php echo esc_html( $klinik_me->display_name . ' · ' . $klinik_me->user_email ); ?></p></div></header>
<form method="post" class="k-card klinik-form k-narrow">
	<?php Klinik_Admin::form_fields( 'save_account' ); ?>
	<h2>Ganti kata sandi</h2>
	<div class="klinik-field"><label for="a-old">Kata sandi saat ini</label><input id="a-old" type="password" name="current_password" autocomplete="current-password" required></div>
	<div class="klinik-field"><label for="a-new">Kata sandi baru</label><input id="a-new" type="password" name="new_password" minlength="10" autocomplete="new-password" required><small>Minimal 10 karakter.</small></div>
	<div class="k-formbar"><button class="k-btn k-btn-primary">Simpan kata sandi</button></div>
</form>
