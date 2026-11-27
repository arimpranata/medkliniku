<?php
defined( 'ABSPATH' ) || exit;
$ks = ks_clinic();
?>
</main>
<footer class="ks-footer">
	<div class="ks-container ks-footer-grid">
		<div>
			<strong class="ks-footer-name"><?php echo esc_html( $ks['name'] ); ?></strong>
			<?php if ( $ks['multi'] ) : ?>
				<?php foreach ( $ks['clinics'] as $ks_c ) : ?>
					<p><a href="<?php echo esc_url( $ks_c['url'] ); ?>"><?php echo esc_html( $ks_c['name'] ); ?></a></p>
				<?php endforeach; ?>
			<?php elseif ( $ks['address'] ) : ?>
				<p><?php echo nl2br( esc_html( $ks['address'] ) ); ?></p>
			<?php endif; ?>
		</div>
		<div>
			<?php if ( $ks['phone'] ) : ?><p><a href="tel:<?php echo esc_attr( preg_replace( '/[^\d+]/', '', $ks['phone'] ) ); ?>"><?php echo esc_html( $ks['phone'] ); ?></a></p><?php endif; ?>
			<?php if ( $ks['email'] ) : ?><p><a href="mailto:<?php echo esc_attr( antispambot( $ks['email'] ) ); ?>"><?php echo esc_html( antispambot( $ks['email'] ) ); ?></a></p><?php endif; ?>
			<?php wp_nav_menu( array( 'theme_location' => 'footer', 'container' => false, 'depth' => 1, 'fallback_cb' => '__return_empty_string' ) ); ?>
		</div>
		<?php if ( function_exists( 'klinik_page_url' ) ) : ?>
			<ul class="ks-footer-links">
				<li><a href="<?php echo esc_url( klinik_page_url( 'register' ) ); ?>">Daftar kunjungan</a></li>
				<li><a href="<?php echo esc_url( Klinik_Portal::login_url() ); ?>">Masuk</a></li>
				<li><a href="<?php echo esc_url( klinik_page_url( 'antrean' ) ); ?>" target="_blank" rel="noopener">Layar antrean</a></li>
			</ul>
		<?php endif; ?>
		<p class="ks-emergency"><strong>Gawat darurat?</strong> Jangan menunggu pendaftaran. Datang ke IGD terdekat atau hubungi 119.</p>
	</div>
	<div class="ks-container ks-copy">© <?php echo esc_html( wp_date( 'Y' ) . ' ' . $ks['name'] ); ?></div>
</footer>
<?php wp_footer(); ?>
</body>
</html>
