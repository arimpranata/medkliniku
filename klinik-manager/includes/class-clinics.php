<?php
defined( 'ABSPATH' ) || exit;

/**
 * Daftar klinik, penugasan staf, dan konteks klinik yang sedang dikerjakan.
 *
 * Kueri data operasional memakai ctx(). Di wp-admin nilainya klinik aktif staf;
 * di halaman publik dan cron nilainya ditetapkan eksplisit lewat set_context().
 */
class Klinik_Clinics {
	private static $context = null;
	private static $rows    = null;
	private static $users   = array();

	public static function ctx() {
		if ( null === self::$context ) {
			self::$context = self::current_id();
		}
		return self::$context;
	}

	public static function set_context( $id ) {
		self::$context = (int) $id;
	}

	public static function flush() {
		self::$rows  = null;
		self::$users = array();
	}

	/** @return array<int,array> Klinik menurut id. */
	public static function all( $active_only = false ) {
		global $wpdb;
		if ( null === self::$rows ) {
			self::$rows = array();
			foreach ( (array) $wpdb->get_results( 'SELECT * FROM ' . klinik_table( 'clinics' ) . ' ORDER BY id', ARRAY_A ) as $row ) {
				$row['id']                  = (int) $row['id'];
				$row['settings']            = (array) json_decode( (string) $row['settings'], true );
				self::$rows[ $row['id'] ]   = $row;
			}
		}
		return $active_only ? array_filter( self::$rows, static function ( $c ) {
			return (int) $c['is_active'];
		} ) : self::$rows;
	}

	public static function get( $id ) {
		$all = self::all();
		return $all[ (int) $id ] ?? null;
	}

	public static function by_slug( $slug ) {
		foreach ( self::all( true ) as $c ) {
			if ( $c['slug'] === $slug ) {
				return $c;
			}
		}
		return null;
	}

	public static function create( $name, array $settings = array() ) {
		global $wpdb;
		$before = self::all();
		$base   = sanitize_title( $name ) ?: 'klinik';
		$slug   = $base;
		for ( $n = 2; self::slug_problem( $slug, 0 ); $n++ ) {
			$slug = "$base-$n";
		}
		$wpdb->insert(
			klinik_table( 'clinics' ),
			array(
				'name'       => $name,
				'slug'       => $slug,
				'settings'   => (string) wp_json_encode( $settings ),
				'is_active'  => 1,
				'created_at' => klinik_now(),
			)
		);
		$id = (int) $wpdb->insert_id;

		// Staf tanpa penugasan otomatis ikut satu-satunya klinik; tetapkan sebelum ada klinik kedua.
		if ( 1 === count( $before ) ) {
			$first = (int) array_key_first( $before );
			foreach ( get_users( array( 'role__in' => array( 'klinik_pengelola', 'klinik_resepsionis', 'klinik_perawat', 'klinik_dokter' ) ) ) as $user ) {
				if ( ! get_user_meta( $user->ID, 'klinik_clinics', true ) ) {
					update_user_meta( $user->ID, 'klinik_clinics', array( $first ) );
				}
			}
		}
		self::flush();
		return $id;
	}

	/** @return string Alasan alamat tidak bisa dipakai, atau kosong bila aman. */
	public static function slug_problem( $slug, $id ) {
		if ( '' === $slug || ! preg_match( '/^[a-z0-9][a-z0-9-]{1,80}$/', $slug ) ) {
			return 'Alamat hanya boleh berisi huruf kecil, angka, dan tanda hubung.';
		}
		if ( in_array( $slug, array( 'wp-admin', 'wp-content', 'wp-includes', 'wp-json', 'wp-login', 'feed', 'admin', 'login', 'klinik' ), true ) ) {
			return 'Alamat ini dipakai sistem. Pilih alamat lain.';
		}
		foreach ( self::all() as $clinic ) {
			if ( $clinic['slug'] === $slug && (int) $clinic['id'] !== (int) $id ) {
				return 'Alamat ini sudah dipakai klinik lain.';
			}
		}
		if ( get_page_by_path( $slug ) ) {
			return 'Alamat ini sudah dipakai halaman di situs.';
		}
		return '';
	}

	public static function update( $id, array $fields ) {
		global $wpdb;
		if ( isset( $fields['settings'] ) ) {
			$fields['settings'] = (string) wp_json_encode( $fields['settings'] );
		}
		$wpdb->update( klinik_table( 'clinics' ), $fields, array( 'id' => (int) $id ) );
		self::flush();
	}

	/** Id klinik yang boleh dikerjakan pengguna. */
	public static function user_ids( $user_id = 0 ) {
		$user_id = $user_id ?: get_current_user_id();
		if ( ! $user_id ) {
			return array();
		}
		if ( ! isset( self::$users[ $user_id ] ) ) {
			$all  = array_keys( self::all() );
			$live = array_keys( self::all( true ) );
			$meta = get_user_meta( $user_id, 'klinik_clinics', true );
			if ( user_can( $user_id, 'klinik_all_clinics' ) ) {
				$ids = $all;
			} elseif ( is_array( $meta ) && $meta ) {
				$ids = array_values( array_intersect( $live, array_map( 'intval', $meta ) ) );
			} else {
				$ids = 1 === count( $all ) ? $all : array();
			}
			self::$users[ $user_id ] = $ids;
		}
		return self::$users[ $user_id ];
	}

	public static function current_id() {
		$ids    = self::user_ids();
		$chosen = (int) get_user_meta( get_current_user_id(), 'klinik_active_clinic', true );
		if ( in_array( $chosen, $ids, true ) ) {
			return $chosen;
		}
		return $ids ? (int) $ids[0] : 0;
	}

	public static function can_access( $clinic_id ) {
		return in_array( (int) $clinic_id, self::user_ids(), true );
	}

	public static function shared() {
		return (bool) Klinik_Settings::globals()['share_patients'];
	}

	/** Mode terpisah: hanya klinik pasien. Mode berbagi: semua staf klinik. */
	public static function can_access_patient( array $patient ) {
		return self::shared() ? (bool) self::user_ids() : self::can_access( $patient['clinic_id'] );
	}

	/** Filter SQL data pasien; kosong saat mode berbagi. */
	public static function patient_scope( $column, $clinic = 0 ) {
		global $wpdb;
		return self::shared() ? '' : $wpdb->prepare( " AND $column = %d", $clinic ?: self::ctx() ); // phpcs:ignore WordPress.DB
	}

	public static function name( $id ) {
		$c = self::get( $id );
		return $c ? $c['name'] : '–';
	}

	/** Data publik untuk tema. Tidak memuat data pasien. */
	public static function public_list() {
		$out = array();
		foreach ( self::all( true ) as $c ) {
			$s     = Klinik_Settings::all( $c['id'] );
			$out[] = array(
				'id'       => $c['id'],
				'name'     => $c['name'],
				'slug'     => $c['slug'],
				'address'  => $s['address'],
				'phone'    => $s['phone'],
				'whatsapp' => $s['whatsapp'],
				'email'    => $s['email'],
				'hours'    => $s['hours'],
				'services' => Klinik_Settings::services( $c['id'] ),
				'doctors'  => klinik_doctors( true, $c['id'] ),
				'url'      => klinik_page_url( 'register', count( self::all( true ) ) > 1 ? $c['slug'] : '' ),
			);
		}
		return $out;
	}
}
