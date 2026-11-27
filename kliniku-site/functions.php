<?php
defined( 'ABSPATH' ) || exit;

define( 'KK_VERSION', '2.2.3' );

require get_template_directory() . '/inc/customizer.php';
require_once get_template_directory() . '/inc/class-kliniku-updater.php';
Kliniku_Updater::register( 'theme', 'kliniku-site', get_template(), KK_VERSION, 'Kliniku' );
require get_template_directory() . '/inc/demo-requests.php';

add_action(
	'after_setup_theme',
	static function () {
		add_theme_support( 'title-tag' );
		add_theme_support( 'post-thumbnails' );
		add_theme_support( 'automatic-feed-links' );
		add_theme_support( 'responsive-embeds' );
		add_theme_support( 'html5', array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script' ) );
		add_theme_support( 'custom-logo', array( 'height' => 88, 'width' => 280, 'flex-height' => true, 'flex-width' => true ) );
		register_nav_menus( array( 'primary' => 'Menu utama' ) );
	}
);

add_action(
	'wp_enqueue_scripts',
	static function () {
		$dir = get_template_directory_uri();
		wp_enqueue_style( 'kliniku', $dir . '/assets/css/main.css', array(), KK_VERSION );
		if ( is_front_page() ) {
			wp_enqueue_script( 'kliniku', $dir . '/assets/js/main.js', array(), KK_VERSION, true );
		}
	}
);

add_action(
	'wp_head',
	static function () {
		// Pilihan mode disetel sebelum halaman tergambar agar tidak berkedip.
		echo "<script>try{var t=localStorage.getItem('kk-theme');if(t==='light'||t==='dark'){document.documentElement.setAttribute('data-theme',t);}}catch(e){}</script>\n";
		echo '<meta name="theme-color" content="#021d3d">' . "\n";
		if ( ! has_site_icon() ) {
			printf( '<link rel="icon" type="image/png" href="%s">' . "\n", esc_url( kk_img( 'favicon.png' ) ) );
			printf( '<link rel="apple-touch-icon" href="%s">' . "\n", esc_url( kk_img( 'apple-touch-icon.png' ) ) );
		}
		foreach ( array( 'nunito-latin-wght-normal', 'plus-jakarta-sans-latin-wght-normal' ) as $font ) {
			printf( '<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n", esc_url( get_template_directory_uri() . "/assets/fonts/$font.woff2" ) );
		}
		if ( is_front_page() && kk_hero_photo() ) {
			printf( '<link rel="preload" href="%s" as="image" fetchpriority="high">' . "\n", esc_url( kk_hero_photo() ) );
		}
		if ( is_front_page() && ! has_action( 'wpseo_head' ) ) {
			printf( '<meta name="description" content="%s">' . "\n", esc_attr( get_theme_mod( 'kk_hero_lead', kk_default_lead() ) ) );
		}
	},
	1
);

/** Tautan bagian beranda yang tetap benar dari halaman lain. */
function kk_section( $id ) {
	return is_front_page() ? "#$id" : home_url( "/#$id" );
}

function kk_wa_url( $text = '' ) {
	$digits = preg_replace( '/\D+/', '', (string) get_theme_mod( 'kk_whatsapp', '' ) );
	if ( '' === $digits ) {
		return '';
	}
	$digits = preg_replace( '/^0/', '62', $digits );
	return 'https://wa.me/' . $digits . ( $text ? '?text=' . rawurlencode( $text ) : '' );
}

/** Gambar bawaan tema; kosong bila file tidak ada sehingga tata letak tetap rapi. */
function kk_img( $name ) {
	$path = get_template_directory() . '/assets/img/' . $name;
	// Versi ikut berubah saat tombol "Hapus cache" ditekan, agar CDN mengambil gambar baru.
	$bust = class_exists( 'Klinik_Cache' ) ? Klinik_Cache::token() : '';
	return file_exists( $path ) ? get_template_directory_uri() . '/assets/img/' . $name . '?v=' . KK_VERSION . ( $bust ? '-' . $bust : '' ) : '';
}

/**
 * Tiga foto hero yang berganti. Tiap slot dari Customizer bila diisi, selain itu
 * foto ilustrasi bawaan (resepsionis, perawat, ruang tunggu).
 *
 * @return string[]
 */
function kk_hero_photos() {
	$defaults = array( 'hero-resepsionis.jpg', 'hero-perawat.jpg', 'hero-ruang-tunggu.jpg' );
	$keys     = array( 'kk_hero_image', 'kk_hero_image_2', 'kk_hero_image_3' );
	$out      = array();
	foreach ( $keys as $i => $key ) {
		$url = get_theme_mod( $key ) ?: kk_img( $defaults[ $i ] );
		if ( $url ) {
			$out[] = $url;
		}
	}
	return $out;
}

/** Foto hero pertama, untuk preload. */
function kk_hero_photo() {
	$all = kk_hero_photos();
	return $all ? $all[0] : '';
}

/**
 * Batas cache halaman publik: CDN (misalnya Hostinger CDN) boleh menyimpan paling
 * lama 10 menit, jadi perubahan tema terlihat oleh pengunjung tanpa menunggu
 * berhari-hari. Halaman aplikasi klinik tetap no-cache dari plugin.
 */
add_action(
	'template_redirect',
	static function () {
		if ( is_user_logged_in() || is_admin() || 'GET' !== ( $_SERVER['REQUEST_METHOD'] ?? 'GET' ) || headers_sent() ) {
			return;
		}
		// Halaman yang sudah menetapkan cache sendiri (masuk, portal, antrean) tidak diubah.
		foreach ( headers_list() as $line ) {
			if ( 0 === stripos( $line, 'cache-control:' ) ) {
				return;
			}
		}
		if ( class_exists( 'Klinik_Portal' ) && Klinik_Portal::key() ) {
			return;
		}
		if ( is_front_page() || is_page() || is_404() ) {
			header( 'Cache-Control: public, max-age=600' );
		}
	},
	1
);

/** Sesudah tema diperbarui, kosongkan cache plugin yang umum dipakai. */
add_action(
	'init',
	static function () {
		if ( get_option( 'kk_theme_version' ) === KK_VERSION ) {
			return;
		}
		update_option( 'kk_theme_version', KK_VERSION, false );
		do_action( 'litespeed_purge_all' );
		if ( function_exists( 'rocket_clean_domain' ) ) {
			rocket_clean_domain();
		}
		if ( function_exists( 'w3tc_flush_all' ) ) {
			w3tc_flush_all();
		}
		wp_cache_flush();
	}
);

/**
 * Identitas Kliniku untuk halaman aplikasi plugin (masuk, akses, portal) bila
 * organisasi belum mengatur logo atau warna sendiri.
 */
add_filter(
	'klinik_brand',
	static function ( $brand ) {
		if ( empty( $brand['id'] ) ) {
			if ( empty( $brand['logo'] ) ) {
				$brand['logo'] = kk_img( 'logo-mark.png' );
			}
			if ( in_array( strtolower( (string) $brand['accent'] ), array( '', '#2340e8' ), true ) ) {
				$brand['accent'] = '#021d3d';
				$brand['on']     = '#ffffff';
			}
		}
		return $brand;
	}
);

/** Logo pengganti yang ditawarkan di Alat → Cache & Logo bila masih ada unggahan lama. */
add_filter(
	'klinik_brand_assets',
	static function () {
		return array(
			'name' => 'Kliniku',
			'icon' => kk_img( 'favicon.png' ),
			'logo' => kk_img( 'logo-mark.png' ),
		);
	}
);
