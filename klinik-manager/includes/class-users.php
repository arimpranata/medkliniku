<?php
defined( 'ABSPATH' ) || exit;

/**
 * Kelola pengguna per klinik.
 *
 * Aturannya mencegah naik hak akses: pengelola tidak punya akses klinis, jadi tidak boleh
 * mengambil alih akun dokter yang sudah ada. Pengguna hanya bisa dikelola oleh peringkat
 * di atasnya, dan penuh hanya bila semua kliniknya berada dalam wewenang pengelola.
 */
class Klinik_Users {
	const STAFF = array(
		'klinik_dokter'      => array( 1, 'Dokter' ),
		'klinik_perawat'     => array( 1, 'Perawat' ),
		'klinik_resepsionis' => array( 1, 'Resepsionis' ),
		'klinik_pengelola'   => array( 2, 'Pengelola Klinik' ),
		'klinik_pusat'       => array( 3, 'Pengelola Pusat' ),
	);

	public static function init() {
		add_filter( 'wp_authenticate_user', array( __CLASS__, 'block_disabled' ) );
	}

	public static function block_disabled( $user ) {
		if ( $user instanceof WP_User && get_user_meta( $user->ID, 'klinik_disabled', true ) ) {
			return new WP_Error( 'klinik_disabled', 'Akun ini dinonaktifkan. Hubungi pengelola klinik.' );
		}
		return $user;
	}

	public static function my_rank() {
		if ( current_user_can( 'manage_options' ) ) {
			return 4;
		}
		if ( current_user_can( 'klinik_manage_clinics' ) ) {
			return 3;
		}
		return current_user_can( 'klinik_manage_users' ) ? 2 : 0;
	}

	/** Peringkat target. Peran di luar klinik (termasuk Administrator) tidak bisa dikelola. */
	public static function rank( WP_User $user ) {
		foreach ( self::STAFF as $role => $def ) {
			if ( in_array( $role, (array) $user->roles, true ) ) {
				return $def[0];
			}
		}
		return in_array( 'klinik_pasien', (array) $user->roles, true ) ? 1 : 99;
	}

	public static function role_label( WP_User $user ) {
		foreach ( self::STAFF as $role => $def ) {
			if ( in_array( $role, (array) $user->roles, true ) ) {
				return $def[1];
			}
		}
		return 'Pasien';
	}

	/** @return array<string,string> Peran yang boleh diberikan pengguna ini. */
	public static function assignable() {
		$out = array();
		foreach ( self::STAFF as $role => $def ) {
			if ( $def[0] < self::my_rank() ) {
				$out[ $role ] = $def[1];
			}
		}
		return $out;
	}

	public static function clinics_of( WP_User $user ) {
		return Klinik_Clinics::user_ids( $user->ID );
	}

	private static function outranks( WP_User $user ) {
		return (int) $user->ID !== get_current_user_id() && self::rank( $user ) < self::my_rank();
	}

	private static function manages_all_clinics_of( WP_User $user ) {
		if ( current_user_can( 'klinik_all_clinics' ) ) {
			return true;
		}
		if ( in_array( 'klinik_pasien', (array) $user->roles, true ) ) {
			foreach ( self::linked_clinics( $user->ID ) as $clinic ) {
				if ( ! Klinik_Clinics::can_access( $clinic ) ) {
					return false;
				}
			}
			return (bool) self::linked_clinics( $user->ID );
		}
		$mine = Klinik_Clinics::user_ids();
		$his  = self::clinics_of( $user );
		return $his && ! array_diff( $his, $mine );
	}

	/** Ubah data, status, dan kirim atur sandi. */
	public static function can_edit( WP_User $user ) {
		return self::outranks( $user ) && self::manages_all_clinics_of( $user );
	}

	/** Mengeluarkan dari klinik aktif hanya butuh wewenang atas klinik itu. */
	public static function can_remove( WP_User $user ) {
		return self::outranks( $user ) && ! in_array( 'klinik_pasien', (array) $user->roles, true ) && in_array( Klinik_Clinics::ctx(), self::clinics_of( $user ), true );
	}

	private static function linked_clinics( $user_id ) {
		global $wpdb;
		$ids = Klinik_Portal::patients_of( $user_id );
		if ( ! $ids ) {
			return array();
		}
		$list = implode( ',', array_map( 'intval', $ids ) );
		return array_map( 'intval', $wpdb->get_col( 'SELECT DISTINCT clinic_id FROM ' . klinik_table( 'patients' ) . " WHERE id IN ($list)" ) ); // phpcs:ignore WordPress.DB
	}

	/** Staf klinik aktif. */
	public static function staff( $role = '', $search = '' ) {
		$roles = $role && isset( self::STAFF[ $role ] ) ? array( $role ) : array_keys( self::STAFF );
		$args  = array( 'role__in' => $roles, 'orderby' => 'display_name' );
		if ( '' !== $search ) {
			$args['search']         = '*' . $search . '*';
			$args['search_columns'] = array( 'display_name', 'user_email', 'user_login' );
		}
		$clinic = Klinik_Clinics::ctx();
		return array_values(
			array_filter(
				get_users( $args ),
				static function ( $user ) use ( $clinic ) {
					return in_array( $clinic, self::clinics_of( $user ), true );
				}
			)
		);
	}

	/** Akun pasien yang terhubung ke berkas di klinik aktif. */
	public static function patient_accounts( $search = '' ) {
		global $wpdb;
		$p    = klinik_table( 'patients' );
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT um.user_id, p.id AS patient_id, p.full_name, p.mrn FROM {$wpdb->usermeta} um JOIN $p p ON p.id = um.meta_value WHERE um.meta_key = 'klinik_patient_id' AND p.clinic_id = %d ORDER BY p.full_name", Klinik_Clinics::ctx() ) ); // phpcs:ignore WordPress.DB
		$out  = array();
		foreach ( $rows as $row ) {
			$user = get_userdata( $row->user_id );
			if ( ! $user ) {
				continue;
			}
			if ( '' !== $search && false === stripos( $user->display_name . ' ' . $user->user_email . ' ' . $row->full_name, $search ) ) {
				continue;
			}
			$out[] = array( 'user' => $user, 'patient_id' => (int) $row->patient_id, 'patient' => $row->full_name, 'mrn' => $row->mrn );
		}
		return $out;
	}

	/** @return array|WP_Error */
	public static function save( $target, array $in ) {
		if ( '' === $in['full_name'] || ! is_email( $in['email'] ) ) {
			return new WP_Error( 'klinik', 'Isi nama dan email yang valid.' );
		}
		$roles = self::assignable();
		if ( ! isset( $roles[ $in['role'] ] ) ) {
			return new WP_Error( 'klinik', 'Anda tidak bisa memberikan peran ini.' );
		}
		$mine    = Klinik_Clinics::user_ids();
		$clinics = array_values( array_intersect( $in['clinics'], $mine ) );
		if ( ! $clinics && 'klinik_pusat' !== $in['role'] ) {
			return new WP_Error( 'klinik', 'Pilih minimal satu klinik.' );
		}

		$password = '';
		$added    = false;
		if ( $target ) {
			$twin = email_exists( $in['email'] );
			if ( $twin && (int) $twin !== (int) $target->ID ) {
				return new WP_Error( 'klinik', 'Email ini sudah dipakai akun lain.' );
			}
			add_filter( 'send_email_change_email', '__return_false' );
			$done = wp_update_user( array( 'ID' => $target->ID, 'display_name' => $in['full_name'], 'first_name' => $in['full_name'], 'user_email' => $in['email'] ) );
			if ( is_wp_error( $done ) ) {
				return new WP_Error( 'klinik', 'Data pengguna gagal disimpan.' );
			}
			$target->set_role( $in['role'] );
			$id = (int) $target->ID;
			Klinik_Audit::log( 'user_update', 0, $id );
		} else {
			$twin = get_user_by( 'email', $in['email'] );
			if ( $twin ) {
				// Akun yang sudah ada boleh ditambahkan ke klinik, tanpa mengubah data atau sandinya.
				if ( ! isset( self::STAFF[ $twin->roles[0] ?? '' ] ) || self::rank( $twin ) >= self::my_rank() ) {
					return new WP_Error( 'klinik', 'Email ini sudah dipakai akun lain.' );
				}
				$merged = array_values( array_unique( array_merge( self::clinics_of( $twin ), $clinics ) ) );
				update_user_meta( $twin->ID, 'klinik_clinics', $merged );
				Klinik_Audit::log( 'user_update', 0, $twin->ID );
				return array( 'added' => true );
			}
			$password = wp_generate_password( 14, false );
			$id       = wp_insert_user(
				array(
					'user_login'   => $in['email'],
					'user_email'   => $in['email'],
					'user_pass'    => $password,
					'display_name' => $in['full_name'],
					'first_name'   => $in['full_name'],
					'role'         => $in['role'],
				)
			);
			if ( is_wp_error( $id ) ) {
				return new WP_Error( 'klinik', 'Akun gagal dibuat.' );
			}
			update_user_meta( $id, 'klinik_must_change', 1 );
			Klinik_Audit::log( 'user_create', 0, $id );
			$added = true;
		}
		update_user_meta( $id, 'klinik_clinics', $clinics );
		if ( 'klinik_dokter' === $in['role'] ) {
			foreach ( array( 'klinik_specialty', 'klinik_sip', 'klinik_schedule', 'klinik_public' ) as $key ) {
				update_user_meta( $id, $key, $in[ $key ] );
			}
			if ( $in['photo'] ) {
				update_user_meta( $id, 'klinik_photo', $in['photo'] );
			}
		}
		return array( 'added' => $added, 'password' => $password, 'login' => $in['email'], 'name' => $in['full_name'] );
	}

	public static function set_disabled( $user_id, $disabled ) {
		if ( $disabled ) {
			update_user_meta( $user_id, 'klinik_disabled', 1 );
			WP_Session_Tokens::get_instance( $user_id )->destroy_all();
		} else {
			delete_user_meta( $user_id, 'klinik_disabled' );
		}
	}

	public static function remove_from_clinic( $user_id, $clinic ) {
		$user = get_userdata( $user_id );
		update_user_meta( $user_id, 'klinik_clinics', array_values( array_diff( self::clinics_of( $user ), array( (int) $clinic ) ) ) );
		if ( (int) get_user_meta( $user_id, 'klinik_active_clinic', true ) === (int) $clinic ) {
			delete_user_meta( $user_id, 'klinik_active_clinic' );
		}
	}

	public static function send_reset( WP_User $user ) {
		try {
			return true === retrieve_password( $user->user_login );
		} catch ( Throwable $e ) {
			error_log( 'Klinik Manager: email atur sandi gagal: ' . $e->getMessage() ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions
			return false;
		}
	}
}
