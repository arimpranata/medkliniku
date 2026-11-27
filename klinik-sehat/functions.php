<?php
defined( 'ABSPATH' ) || exit;

define( 'KS_VERSION', '1.4.3' );

require get_template_directory() . '/inc/customizer.php';
require_once get_template_directory() . '/inc/class-kliniku-updater.php';
Kliniku_Updater::register( 'theme', 'klinik-sehat', get_template(), KS_VERSION, 'Klinik Sehat' );

add_action(
	'after_setup_theme',
	static function () {
		add_theme_support( 'title-tag' );
		add_theme_support( 'post-thumbnails' );
		add_theme_support( 'automatic-feed-links' );
		add_theme_support( 'responsive-embeds' );
		add_theme_support( 'align-wide' );
		add_theme_support( 'editor-styles' );
		add_theme_support( 'html5', array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script' ) );
		add_theme_support( 'custom-logo', array( 'height' => 80, 'width' => 240, 'flex-height' => true, 'flex-width' => true ) );
		add_editor_style( 'assets/css/main.css' );
		register_nav_menus( array( 'primary' => 'Menu utama', 'footer' => 'Menu kaki halaman' ) );
	}
);

add_action(
	'wp_enqueue_scripts',
	static function () {
		$dir = get_template_directory_uri();
		wp_enqueue_style( 'klinik-sehat', $dir . '/assets/css/main.css', array(), KS_VERSION );
		$color = get_theme_mod( 'ks_primary', '#0f5c4d' );
		$brand = ks_brand();
		if ( $brand && ! get_theme_mod( 'ks_primary' ) ) {
			$color = $brand['accent'];
		}
		wp_add_inline_style( 'klinik-sehat', ':root{--ks-primary:' . sanitize_hex_color( $color ) . '}' );
		wp_enqueue_script( 'klinik-sehat', $dir . '/assets/js/main.js', array(), KS_VERSION, true );
		if ( is_singular() && comments_open() && get_option( 'thread_comments' ) ) {
			wp_enqueue_script( 'comment-reply' );
		}
	}
);

add_action(
	'wp_head',
	static function () {
		printf(
			'<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n",
			esc_url( get_template_directory_uri() . '/assets/fonts/plus-jakarta-sans-latin-wght-normal.woff2' )
		);
	},
	1
);

/** Data klinik: dari plugin bila aktif, selain itu dari Customizer. */
function ks_clinic() {
	static $c = null;
	if ( null !== $c ) {
		return $c;
	}
	$c = array(
		'name'     => get_bloginfo( 'name' ),
		'address'  => get_theme_mod( 'ks_address', '' ),
		'phone'    => get_theme_mod( 'ks_phone', '' ),
		'whatsapp' => get_theme_mod( 'ks_whatsapp', '' ),
		'email'    => '',
		'services' => array(),
		'hours'    => array(),
		'doctors'  => array(),
		'plugin'   => false,
		'clinics'  => array(),
		'multi'    => false,
	);
	if ( ! class_exists( 'Klinik_Clinics' ) ) {
		return $c;
	}
	$list = Klinik_Clinics::public_list();
	if ( ! $list ) {
		return $c;
	}
	$c['plugin']  = true;
	$c['clinics'] = $list;
	$c['multi']   = count( $list ) > 1;

	// Layanan dan dokter digabung; satu dokter bisa praktik di beberapa klinik.
	foreach ( $list as $clinic ) {
		foreach ( $clinic['services'] as $service ) {
			$c['services'][ $service['name'] ] = $service;
		}
		foreach ( $clinic['doctors'] as $doctor ) {
			$c['doctors'][ $doctor->ID ] = $doctor;
		}
	}
	$c['services'] = array_values( $c['services'] );
	$c['doctors']  = array_values( $c['doctors'] );

	if ( ! $c['multi'] ) {
		$one = $list[0];
		$c   = array_merge(
			$c,
			array(
				'name'     => $one['name'],
				'address'  => $one['address'] ?: $c['address'],
				'phone'    => $one['phone'] ?: $c['phone'],
				'whatsapp' => $one['whatsapp'] ?: $c['whatsapp'],
				'email'    => $one['email'],
				'hours'    => $one['hours'],
			)
		);
	}
	return $c;
}

/** Branding dari Pengaturan klinik, bila situs ini memakai satu klinik. */
function ks_brand() {
	if ( ! class_exists( 'Klinik_Portal' ) || ks_clinic()['multi'] || ! ks_clinic()['clinics'] ) {
		return null;
	}
	return Klinik_Portal::brand( ks_clinic()['clinics'][0]['id'] );
}

/** Halaman masuk untuk pengunjung: akses klinik bila hanya satu, selain itu pilihan klinik. */
function ks_login_url() {
	// Satu halaman masuk untuk semua akun; tujuan sesudah masuk mengikuti akun.
	$list = ks_clinic()['clinics'];
	return Klinik_Portal::login_url( 1 === count( $list ) ? $list[0]['slug'] : '' );
}

function ks_register_url() {
	if ( function_exists( 'klinik_page_url' ) ) {
		return klinik_page_url( 'register' );
	}
	$phone = ks_clinic()['whatsapp'] ?: ks_clinic()['phone'];
	return $phone ? 'https://wa.me/' . preg_replace( '/^0/', '62', preg_replace( '/\D+/', '', $phone ) ) : home_url( '/' );
}

function ks_status_url() {
	return function_exists( 'klinik_page_url' ) ? klinik_page_url( 'status' ) : '';
}

function ks_wa_url() {
	$wa = ks_clinic()['whatsapp'];
	return $wa ? 'https://wa.me/' . preg_replace( '/^0/', '62', preg_replace( '/\D+/', '', $wa ) ) : '';
}

/** Kalimat status buka hari ini berdasarkan jam situs. */
function ks_today_status( $clinic = 0 ) {
	if ( ! class_exists( 'Klinik_Settings' ) ) {
		return '';
	}
	if ( ! $clinic ) {
		$list   = ks_clinic()['clinics'];
		$clinic = $list ? $list[0]['id'] : 0;
	}
	$hours = Klinik_Settings::hours_for( klinik_today(), $clinic );
	if ( ! $hours ) {
		return 'Hari ini tutup';
	}
	$now = wp_date( 'H:i' );
	if ( $now < $hours['open'] ) {
		return 'Buka pukul ' . str_replace( ':', '.', $hours['open'] );
	}
	return $now < $hours['close'] ? 'Buka sampai ' . str_replace( ':', '.', $hours['close'] ) : 'Sudah tutup hari ini';
}

/** Data terstruktur MedicalClinic untuk mesin pencari. */
add_action(
	'wp_head',
	static function () {
		if ( ! is_front_page() ) {
			return;
		}
		$c     = ks_clinic();
		$items = $c['clinics'] ?: array( $c );
		$map   = array( 1 => 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday' );
		$out   = array();
		foreach ( $items as $item ) {
			$data = array(
				'@context'  => 'https://schema.org',
				'@type'     => 'MedicalClinic',
				'name'      => $item['name'],
				'url'       => $c['multi'] ? $item['url'] : home_url( '/' ),
				'address'   => $item['address'],
				'telephone' => $item['phone'],
				'email'     => $item['email'],
			);
			foreach ( $item['hours'] as $n => $h ) {
				if ( empty( $h['closed'] ) && ! empty( $h['open'] ) ) {
					$data['openingHoursSpecification'][] = array( '@type' => 'OpeningHoursSpecification', 'dayOfWeek' => $map[ $n ], 'opens' => $h['open'], 'closes' => $h['close'] );
				}
			}
			$out[] = array_filter( $data );
		}
		echo '<script type="application/ld+json">' . wp_json_encode( 1 === count( $out ) ? $out[0] : $out, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . "</script>\n"; // phpcs:ignore WordPress.Security.EscapeOutput
	}
);

add_filter(
	'excerpt_more',
	static function () {
		return '…';
	}
);
