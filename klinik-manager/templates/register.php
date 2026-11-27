<?php
defined( 'ABSPATH' ) || exit;
?>
<section class="pg-hero"<?php echo $klinik_brand['bg'] ? ' style="--pg-img:url(' . esc_url( $klinik_brand['bg'] ) . ')"' : ''; ?>>
	<div class="pg-in">
		<h1>Daftar kunjungan</h1>
		<p>Isi data dan pilih jadwal. Klinik akan mengonfirmasi pendaftaran Anda.</p>
	</div>
</section>
<div class="pg-sheet">
	<?php
	while ( have_posts() ) {
		the_post();
		the_content();
	}
	?>
</div>
