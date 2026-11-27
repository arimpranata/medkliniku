<?php defined( 'ABSPATH' ) || exit; ?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="ks-skip" href="#konten">Langsung ke konten</a>
<header class="ks-header">
	<div class="ks-container ks-header-row">
		<div class="ks-brand">
			<?php if ( has_custom_logo() ) : ?>
				<?php the_custom_logo(); ?>
			<?php else : ?>
				<?php $ks_logo = ks_brand() ? ks_brand()['logo'] : ''; ?>
				<a href="<?php echo esc_url( home_url( '/' ) ); ?>" rel="home">
					<?php if ( $ks_logo ) : ?><img src="<?php echo esc_url( $ks_logo ); ?>" alt=""><?php else : ?><span class="ks-mark" aria-hidden="true"></span><?php endif; ?>
					<?php echo esc_html( ks_clinic()['name'] ); ?>
				</a>
			<?php endif; ?>
		</div>
		<button class="ks-menu-toggle" type="button" aria-expanded="false" aria-controls="ks-nav">Menu</button>
		<nav class="ks-nav" id="ks-nav" aria-label="Menu utama">
			<?php
			wp_nav_menu(
				array(
					'theme_location' => 'primary',
					'container'      => false,
					'depth'          => 2,
					'fallback_cb'    => static function () {
						$home = home_url( '/' );
						echo '<ul><li><a href="' . esc_url( $home . '#layanan' ) . '">Layanan</a></li><li><a href="' . esc_url( $home . '#dokter' ) . '">Dokter</a></li><li><a href="' . esc_url( $home . '#lokasi' ) . '">Lokasi</a></li></ul>';
					},
				)
			);
			?>
			<?php if ( function_exists( 'klinik_page_url' ) ) : ?>
				<a class="ks-nav-link" href="<?php echo esc_url( klinik_page_url( 'antrean' ) ); ?>" target="_blank" rel="noopener">Info antrean</a>
				<a class="ks-nav-link" href="<?php echo esc_url( ks_login_url() ); ?>">Masuk</a>
			<?php endif; ?>
			<a class="ks-btn ks-btn-primary" href="<?php echo esc_url( ks_register_url() ); ?>">Daftar online</a>
		</nav>
	</div>
</header>
<main id="konten">
