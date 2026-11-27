<?php
defined( 'ABSPATH' ) || exit;

wp_enqueue_style( 'klinik-links', KLINIK_URL . 'assets/links.css', array(), KLINIK_VERSION );
wp_print_styles( 'klinik-links' );
$klinik_one   = isset( $_GET['klinik'] ) && $klinik_brand['slug'] ? $klinik_brand['slug'] : ''; // phpcs:ignore WordPress.Security.NonceVerification
$klinik_admin = current_user_can( 'klinik_manage_clinics' ) || current_user_can( 'manage_options' );
if ( $klinik_one ) {
	$klinik_title = $klinik_brand['name'];
	$klinik_lead  = 'Pilih yang Anda perlukan. Satu tombol Masuk untuk semua akun klinik ini.';
} elseif ( $klinik_admin ) {
	$klinik_title = 'Akses administrator';
	$klinik_lead  = 'Kelola semua klinik di ' . $klinik_brand['name'] . '.';
} else {
	$klinik_title = 'Masuk ke ' . $klinik_brand['name'];
	$klinik_lead  = 'Satu pintu untuk semua akun. Halaman yang terbuka mengikuti akun Anda.';
}
?>
<div class="akses-page">
	<?php if ( $klinik_one && $klinik_brand['logo'] ) : ?><img class="akses-logo" src="<?php echo esc_url( $klinik_brand['logo'] ); ?>" alt=""><?php endif; ?>
	<h1><?php echo esc_html( $klinik_title ); ?></h1>
	<p class="akses-lead"><?php echo esc_html( $klinik_lead ); ?></p>
	<?php echo Klinik_Portal::links_html( $klinik_one ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
</div>
