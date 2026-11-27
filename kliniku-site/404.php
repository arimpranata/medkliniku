<?php
defined( 'ABSPATH' ) || exit;
get_header();
?>
<div class="wrap page-body">
	<div class="prose">
		<h1>Halaman tidak ditemukan</h1>
		<p>Alamat yang Anda buka tidak tersedia.</p>
		<p><a class="btn" href="<?php echo esc_url( home_url( '/' ) ); ?>">Kembali ke beranda</a></p>
	</div>
</div>
<?php
get_footer();
