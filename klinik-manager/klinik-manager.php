<?php
/**
 * Plugin Name: Klinik Manager
 * Description: Sistem satu atau banyak klinik: pendaftaran pasien online, data pribadi, rekam medis SOAP, dan jadwal kontrol kembali.
 * Version: 1.9.2
 * Requires at least: 6.4
 * Requires PHP: 7.4
 * Author: Klinik Manager
 * License: GPL-2.0-or-later
 * Text Domain: klinik-manager
 */

defined( 'ABSPATH' ) || exit;

define( 'KLINIK_VERSION', '1.9.2' );
define( 'KLINIK_FILE', __FILE__ );
define( 'KLINIK_DIR', plugin_dir_path( __FILE__ ) );
define( 'KLINIK_URL', plugin_dir_url( __FILE__ ) );

foreach ( array( 'helpers', 'regions', 'class-crypto', 'class-install', 'class-settings', 'class-clinics', 'class-audit', 'class-patients', 'class-visits', 'class-records', 'class-followups', 'class-reminders', 'class-public', 'class-portal', 'class-users', 'class-cache', 'class-reset', 'class-docx', 'class-askep', 'class-reports' ) as $klinik_file ) {
	require_once KLINIK_DIR . "includes/{$klinik_file}.php";
}

register_activation_hook( __FILE__, array( 'Klinik_Install', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'Klinik_Install', 'deactivate' ) );

add_action( 'init', array( 'Klinik_Install', 'maybe_upgrade' ), 5 );
add_action( 'init', array( 'Klinik_Public', 'init' ) );
add_action( 'init', array( 'Klinik_Portal', 'init' ) );
Klinik_Users::init();
require_once KLINIK_DIR . 'includes/class-kliniku-updater.php';
Kliniku_Updater::register( 'plugin', 'klinik-manager', plugin_basename( KLINIK_FILE ), KLINIK_VERSION, 'Klinik Manager' );
// Tema yang tidak aktif tidak menjalankan kodenya sendiri, jadi pembaruannya diperiksa dari sini.
add_action(
	'after_setup_theme',
	static function () {
		foreach ( array( 'kliniku-site', 'klinik-sehat' ) as $klinik_theme ) {
			$klinik_t = wp_get_theme( $klinik_theme );
			if ( $klinik_t->exists() ) {
				Kliniku_Updater::register( 'theme', $klinik_theme, $klinik_theme, (string) $klinik_t->get( 'Version' ), (string) $klinik_t->get( 'Name' ) );
			}
		}
	}
);
Klinik_Cache::init();
add_action( 'klinik_daily', array( 'Klinik_Reminders', 'run' ) );

require_once KLINIK_DIR . 'admin/class-admin.php'; // Layar staf juga dirender di portal depan.
if ( is_admin() ) {
	Klinik_Admin::init();
}
