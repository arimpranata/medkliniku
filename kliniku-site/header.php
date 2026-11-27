<?php defined( 'ABSPATH' ) || exit; ?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<header class="top">
	<div class="wrap top-row">
		<?php if ( has_custom_logo() ) : ?>
			<?php the_custom_logo(); ?>
		<?php else : ?>
			<a class="logo" href="<?php echo esc_url( home_url( '/' ) ); ?>" rel="home">
Med<span class="stabilo">kliniku</span></a>
		<?php endif; ?>
		<nav aria-label="Menu utama">
			<?php
			wp_nav_menu(
				array(
					'theme_location' => 'primary',
					'container'      => false,
					'depth'          => 1,
					'fallback_cb'    => static function () {
						echo '<ul>';
						foreach ( array( 'tur' => 'Tur produk', 'peran' => 'Hak akses', 'keamanan' => 'Keamanan', 'banyak-klinik' => 'Jaringan klinik' ) as $id => $label ) {
							printf( '<li><a href="%s">%s</a></li>', esc_url( kk_section( $id ) ), esc_html( $label ) );
						}
						echo '</ul>';
					},
				)
			);
			?>
			<?php if ( function_exists( 'klinik_page_url' ) ) : ?>
				<a href="<?php echo esc_url( klinik_page_url( 'akses' ) ); ?>">Masuk</a>
			<?php endif; ?>
			<button type="button" class="theme-toggle" data-theme-toggle aria-label="Ganti mode terang atau gelap" title="Mode terang / gelap">
				<svg class="i-moon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 14.5A8 8 0 0 1 9.5 4a8 8 0 1 0 10.5 10.5z"/></svg>
				<svg class="i-sun" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M2 12h2M20 12h2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg>
			</button>
			<a class="btn" href="<?php echo esc_url( kk_section( 'demo' ) ); ?>">Minta demo</a>
			<button type="button" class="menu-btn" data-sheet-open aria-haspopup="dialog" aria-controls="kk-menu" aria-label="Buka menu">
				<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h10"/></svg>
			</button>
		</nav>
	</div>
</header>
<dialog class="sheet" id="kk-menu" aria-label="Menu">
	<div class="sheet-grip" data-sheet-grip aria-hidden="true"><span></span></div>
	<nav class="sheet-nav" aria-label="Menu ponsel">
		<?php foreach ( array( 'tur' => 'Tur produk', 'peran' => 'Hak akses', 'keamanan' => 'Keamanan', 'banyak-klinik' => 'Jaringan klinik', 'fitur' => 'Yang Anda dapatkan', 'tanya' => 'Pertanyaan' ) as $kk_id => $kk_label ) : ?>
			<a href="<?php echo esc_url( kk_section( $kk_id ) ); ?>" data-sheet-close><?php echo esc_html( $kk_label ); ?><span aria-hidden="true">›</span></a>
		<?php endforeach; ?>
	</nav>
	<div class="sheet-actions">
		<?php if ( function_exists( 'klinik_page_url' ) ) : ?>
			<a class="btn btn-line" href="<?php echo esc_url( klinik_page_url( 'akses' ) ); ?>">Masuk</a>
		<?php endif; ?>
		<a class="btn btn-gold" href="<?php echo esc_url( kk_section( 'demo' ) ); ?>" data-sheet-close>Minta demo</a>
	</div>
	<button type="button" class="sheet-x" data-sheet-close aria-label="Tutup menu">×</button>
</dialog>
<main id="awal">
