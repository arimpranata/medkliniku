<?php defined( 'ABSPATH' ) || exit; ?>
</main>
<footer class="foot">
	<div class="wrap">
		<span class="logo foot-logo">Med<span class="stabilo">kliniku</span></span>
		<span>© <?php echo esc_html( wp_date( 'Y' ) ); ?> Sistem pendaftaran dan alur pasien klinik.</span>
		<span>Support by <a href="https://lightandpulse.com" target="_blank" rel="noopener">lightandpulse.com</a></span>
	</div>
</footer>
<div class="m-cta" data-m-cta hidden>
	<a class="btn btn-line" href="<?php echo esc_url( kk_section( 'tur' ) ); ?>">Lihat tur</a>
	<a class="btn btn-gold" href="<?php echo esc_url( kk_section( 'demo' ) ); ?>">Minta demo</a>
</div>
<?php wp_footer(); ?>
</body>
</html>
