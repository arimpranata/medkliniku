<?php
/**
 * Pembaruan otomatis dari GitHub untuk plugin dan tema Kliniku.
 *
 * WordPress membaca dist/updates.json di repositori. Bila versinya lebih baru dari
 * yang terpasang, tombol "Perbarui sekarang" muncul di Dasbor → Pembaruan, halaman
 * Plugin, dan halaman Tema, lalu paket ZIP diunduh dari repositori yang sama.
 *
 * Salinan berkas ini ada di setiap plugin/tema; yang dimuat pertama yang dipakai.
 */
defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Kliniku_Updater' ) ) {
	class Kliniku_Updater {
		const MANIFEST  = 'https://raw.githubusercontent.com/arimpranata/medkliniku/main/dist/updates.json';
		const REPO      = 'https://github.com/arimpranata/medkliniku';
		const TRANSIENT = 'kliniku_updates';

		/** @var array<string,array{type:string,basename:string,version:string,name:string}> */
		private static $items = array();

		/**
		 * @param string $type     'plugin' atau 'theme'.
		 * @param string $slug     Nama folder.
		 * @param string $basename Plugin: "folder/file.php"; tema: nama folder.
		 * @param string $version  Versi terpasang.
		 * @param string $name     Nama untuk ditampilkan.
		 */
		public static function register( $type, $slug, $basename, $version, $name = '' ) {
			if ( ! self::$items ) {
				add_filter( 'pre_set_site_transient_update_plugins', array( __CLASS__, 'plugins' ) );
				add_filter( 'pre_set_site_transient_update_themes', array( __CLASS__, 'themes' ) );
				add_filter( 'plugins_api', array( __CLASS__, 'info' ), 10, 3 );
				add_action( 'upgrader_process_complete', array( __CLASS__, 'flush' ) );
				add_action( 'klinik_cache_cleared', array( __CLASS__, 'flush' ) );
			}
			self::$items[ $slug ] = array(
				'type'     => $type,
				'basename' => $basename,
				'version'  => $version,
				'name'     => $name ?: $slug,
			);
		}

		public static function flush() {
			delete_site_transient( self::TRANSIENT );
		}

		/** Isi updates.json, disimpan 6 jam (1 jam bila gagal). */
		private static function manifest() {
			$force  = isset( $_GET['force-check'] ); // phpcs:ignore WordPress.Security.NonceVerification
			$cached = get_site_transient( self::TRANSIENT );
			if ( ! $force && is_array( $cached ) ) {
				return $cached;
			}
			$url  = defined( 'KLINIKU_UPDATE_MANIFEST' ) ? KLINIKU_UPDATE_MANIFEST : self::MANIFEST;
			$res  = wp_remote_get( $url, array( 'timeout' => 8, 'headers' => array( 'Accept' => 'application/json' ) ) );
			$data = array();
			if ( ! is_wp_error( $res ) && 200 === (int) wp_remote_retrieve_response_code( $res ) ) {
				$json = json_decode( (string) wp_remote_retrieve_body( $res ), true );
				$data = is_array( $json ) && isset( $json['items'] ) && is_array( $json['items'] ) ? $json['items'] : array();
			}
			set_site_transient( self::TRANSIENT, $data, $data ? 6 * HOUR_IN_SECONDS : HOUR_IN_SECONDS );
			return $data;
		}

		/** Paket hanya boleh diunduh dari repositori ini. */
		private static function remote( $slug ) {
			$m = self::manifest();
			if ( empty( $m[ $slug ]['version'] ) || empty( $m[ $slug ]['package'] ) ) {
				return null;
			}
			$pkg = (string) $m[ $slug ]['package'];
			if ( 0 !== strpos( $pkg, 'https://raw.githubusercontent.com/arimpranata/medkliniku/' ) && 0 !== strpos( $pkg, 'https://github.com/arimpranata/medkliniku/' ) ) {
				return null;
			}
			return $m[ $slug ];
		}

		public static function plugins( $transient ) {
			if ( ! is_object( $transient ) ) {
				return $transient;
			}
			foreach ( self::$items as $slug => $item ) {
				if ( 'plugin' !== $item['type'] ) {
					continue;
				}
				$r = self::remote( $slug );
				if ( ! $r ) {
					continue;
				}
				$obj = (object) array(
					'id'           => self::REPO . '/' . $slug,
					'slug'         => $slug,
					'plugin'       => $item['basename'],
					'new_version'  => $r['version'],
					'url'          => self::REPO,
					'package'      => $r['package'],
					'requires'     => $r['requires'] ?? '',
					'tested'       => $r['tested'] ?? '',
					'requires_php' => $r['requires_php'] ?? '',
					'icons'        => array(),
				);
				if ( version_compare( $r['version'], $item['version'], '>' ) ) {
					$transient->response[ $item['basename'] ] = $obj;
				} else {
					unset( $transient->response[ $item['basename'] ] );
					$transient->no_update[ $item['basename'] ] = $obj;
				}
			}
			return $transient;
		}

		public static function themes( $transient ) {
			if ( ! is_object( $transient ) ) {
				return $transient;
			}
			foreach ( self::$items as $slug => $item ) {
				if ( 'theme' !== $item['type'] ) {
					continue;
				}
				$r = self::remote( $slug );
				if ( ! $r ) {
					continue;
				}
				$key  = $item['basename'];
				$data = array(
					'theme'        => $key,
					'new_version'  => $r['version'],
					'url'          => self::REPO,
					'package'      => $r['package'],
					'requires'     => $r['requires'] ?? '',
					'requires_php' => $r['requires_php'] ?? '',
				);
				if ( version_compare( $r['version'], $item['version'], '>' ) ) {
					$transient->response[ $key ] = $data;
				} else {
					unset( $transient->response[ $key ] );
					$transient->no_update[ $key ] = $data;
				}
			}
			return $transient;
		}

		/** Jendela "Lihat detail versi" di halaman Plugin. */
		public static function info( $result, $action, $args ) {
			if ( 'plugin_information' !== $action || empty( $args->slug ) || ! isset( self::$items[ $args->slug ] ) ) {
				return $result;
			}
			$r = self::remote( $args->slug );
			if ( ! $r ) {
				return $result;
			}
			return (object) array(
				'name'          => self::$items[ $args->slug ]['name'],
				'slug'          => $args->slug,
				'version'       => $r['version'],
				'author'        => 'Kliniku',
				'homepage'      => self::REPO,
				'download_link' => $r['package'],
				'requires'      => $r['requires'] ?? '',
				'tested'        => $r['tested'] ?? '',
				'requires_php'  => $r['requires_php'] ?? '',
				'last_updated'  => $r['date'] ?? '',
				'sections'      => array(
					'changelog' => wp_kses_post( wpautop( (string) ( $r['changelog'] ?? 'Lihat riwayat perubahan di repositori.' ) ) ),
				),
			);
		}
	}
}
