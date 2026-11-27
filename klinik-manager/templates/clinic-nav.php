<?php
/** @var array $klinik_brand */
defined( 'ABSPATH' ) || exit;

$klinik_nav_slug = $klinik_brand['slug'];
$klinik_nav_home = $klinik_nav_slug ? Klinik_Portal::clinic_home_url( $klinik_nav_slug ) : home_url( '/' );
?>
<header class="cn">
	<a class="cn-brand" href="<?php echo esc_url( $klinik_nav_home ); ?>">
		<?php if ( $klinik_brand['logo'] ) : ?><img src="<?php echo esc_url( $klinik_brand['logo'] ); ?>" alt=""><?php endif; ?>
		<span><?php echo esc_html( $klinik_brand['name'] ); ?></span>
	</a>
	<nav aria-label="Menu klinik">
		<a class="cn-link" href="<?php echo esc_url( klinik_page_url( 'antrean', $klinik_nav_slug ) ); ?>" target="_blank" rel="noopener">Info antrean</a>
		<a class="cn-link" href="<?php echo esc_url( Klinik_Portal::login_url( $klinik_nav_slug ) ); ?>">Masuk</a>
		<a class="cn-cta" href="<?php echo esc_url( klinik_page_url( 'register', $klinik_nav_slug ) ); ?>">Daftar kunjungan</a>
	</nav>
</header>
