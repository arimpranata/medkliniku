<?php
defined( 'ABSPATH' ) || exit;

class Klinik_Install {
	const DB_VERSION = '8';

	public static function activate() {
		self::schema();
		self::roles();
		Klinik_Crypto::ensure_key();
		Klinik_Settings::seed();
		self::migrate();
		self::pages();
		if ( ! wp_next_scheduled( 'klinik_daily' ) ) {
			$first = new DateTimeImmutable( 'tomorrow 07:00', wp_timezone() );
			wp_schedule_event( $first->getTimestamp(), 'daily', 'klinik_daily' );
		}
		update_option( 'klinik_db_version', self::DB_VERSION );
	}

	/** Data pasien tidak pernah dihapus saat plugin dinonaktifkan atau dicopot. */
	public static function deactivate() {
		wp_clear_scheduled_hook( 'klinik_daily' );
	}

	public static function maybe_upgrade() {
		if ( get_option( 'klinik_db_version' ) !== self::DB_VERSION ) {
			self::schema();
			self::roles();
			self::migrate();
			self::pages();
			update_option( 'klinik_db_version', self::DB_VERSION );
		}
	}

	/** Versi 1.0 punya satu klinik: jadikan klinik pertama lalu tandai semua datanya. */
	private static function migrate() {
		global $wpdb;
		$tables = array( 'patients', 'visits', 'records', 'followups', 'audit' );
		$first  = (int) $wpdb->get_var( 'SELECT MIN(id) FROM ' . klinik_table( 'clinics' ) );
		if ( ! $first ) {
			$old   = (array) get_option( Klinik_Settings::OPTION, array() );
			$name  = ! empty( $old['clinic_name'] ) ? $old['clinic_name'] : get_bloginfo( 'name' );
			$keep  = array_diff_key( $old, array_flip( Klinik_Settings::GLOBALS ), array( 'clinic_name' => 1 ) );
			$first = Klinik_Clinics::create( $name, $keep );
			update_option( Klinik_Settings::OPTION, array_intersect_key( $old, array_flip( Klinik_Settings::GLOBALS ) ) );
		}
		foreach ( $tables as $table ) {
			$wpdb->query( $wpdb->prepare( 'UPDATE ' . klinik_table( $table ) . ' SET clinic_id = %d WHERE clinic_id = 0', $first ) ); // phpcs:ignore WordPress.DB
		}
		foreach ( get_users( array( 'role__in' => array( 'klinik_pengelola', 'klinik_resepsionis', 'klinik_perawat', 'klinik_dokter' ) ) ) as $user ) {
			if ( ! get_user_meta( $user->ID, 'klinik_clinics', true ) ) {
				update_user_meta( $user->ID, 'klinik_clinics', array( $first ) );
			}
		}
		// dbDelta tidak menghapus indeks: nomor antrean kini unik per klinik.
		$visits = klinik_table( 'visits' );
		if ( $wpdb->get_results( "SHOW INDEX FROM $visits WHERE Key_name = 'date_queue'" ) ) { // phpcs:ignore WordPress.DB
			$wpdb->query( "ALTER TABLE $visits DROP INDEX date_queue" ); // phpcs:ignore WordPress.DB
		}
	}

	private static function schema() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$c = $wpdb->get_charset_collate();

		dbDelta( 'CREATE TABLE ' . klinik_table( 'clinics' ) . " (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			name varchar(190) NOT NULL,
			slug varchar(190) NOT NULL,
			settings longtext NOT NULL,
			is_active tinyint(1) NOT NULL DEFAULT 1,
			created_at datetime NOT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY slug (slug)
		) $c;" );

		dbDelta( 'CREATE TABLE ' . klinik_table( 'patients' ) . " (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			clinic_id bigint(20) unsigned NOT NULL DEFAULT 0,
			mrn varchar(20) NOT NULL DEFAULT '',
			full_name varchar(190) NOT NULL,
			id_type varchar(10) NOT NULL DEFAULT 'ktp',
			id_number text NOT NULL,
			id_hash char(64) NOT NULL DEFAULT '',
			birth_place varchar(100) NOT NULL DEFAULT '',
			birth_date date NOT NULL,
			gender char(1) NOT NULL DEFAULT '',
			blood_type varchar(3) NOT NULL DEFAULT '',
			religion varchar(20) NOT NULL DEFAULT '',
			marital_status varchar(20) NOT NULL DEFAULT '',
			education varchar(20) NOT NULL DEFAULT '',
			occupation varchar(100) NOT NULL DEFAULT '',
			address text NOT NULL,
			rt_rw varchar(20) NOT NULL DEFAULT '',
			village varchar(100) NOT NULL DEFAULT '',
			district varchar(100) NOT NULL DEFAULT '',
			city varchar(100) NOT NULL DEFAULT '',
			province varchar(100) NOT NULL DEFAULT '',
			postal_code varchar(10) NOT NULL DEFAULT '',
			phone varchar(30) NOT NULL DEFAULT '',
			email varchar(190) NOT NULL DEFAULT '',
			emergency_name varchar(190) NOT NULL DEFAULT '',
			emergency_relation varchar(50) NOT NULL DEFAULT '',
			emergency_phone varchar(30) NOT NULL DEFAULT '',
			payer varchar(20) NOT NULL DEFAULT 'umum',
			payer_name varchar(100) NOT NULL DEFAULT '',
			insurance_no text NOT NULL,
			allergies text NOT NULL,
			chronic_conditions text NOT NULL,
			is_verified tinyint(1) NOT NULL DEFAULT 0,
			is_active tinyint(1) NOT NULL DEFAULT 1,
			link_hash char(64) NOT NULL DEFAULT '',
			link_expires datetime DEFAULT NULL,
			consent_at datetime DEFAULT NULL,
			consent_version varchar(12) NOT NULL DEFAULT '',
			created_at datetime NOT NULL,
			created_by bigint(20) unsigned NOT NULL DEFAULT 0,
			updated_at datetime NOT NULL,
			PRIMARY KEY  (id),
			KEY clinic_id (clinic_id),
			KEY mrn (mrn),
			KEY id_hash (id_hash),
			KEY link_hash (link_hash),
			KEY full_name (full_name),
			KEY phone (phone)
		) $c;" );

		dbDelta( 'CREATE TABLE ' . klinik_table( 'visits' ) . " (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			clinic_id bigint(20) unsigned NOT NULL DEFAULT 0,
			booking_code varchar(12) NOT NULL,
			patient_id bigint(20) unsigned NOT NULL,
			doctor_id bigint(20) unsigned NOT NULL DEFAULT 0,
			service varchar(120) NOT NULL DEFAULT '',
			visit_date date NOT NULL,
			visit_time varchar(5) NOT NULL DEFAULT '',
			queue_no int(10) unsigned NOT NULL,
			complaint text NOT NULL,
			status varchar(20) NOT NULL DEFAULT 'pending',
			source varchar(20) NOT NULL DEFAULT 'walkin',
			intake_note text NOT NULL,
			reminder_sent_at datetime DEFAULT NULL,
			created_at datetime NOT NULL,
			created_by bigint(20) unsigned NOT NULL DEFAULT 0,
			updated_at datetime NOT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY booking_code (booking_code),
			UNIQUE KEY clinic_date_queue (clinic_id,visit_date,queue_no),
			KEY patient_id (patient_id),
			KEY status (status),
			KEY patient_status_date (patient_id,status,visit_date)
		) $c;" );

		dbDelta( 'CREATE TABLE ' . klinik_table( 'records' ) . " (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			clinic_id bigint(20) unsigned NOT NULL DEFAULT 0,
			visit_id bigint(20) unsigned NOT NULL,
			patient_id bigint(20) unsigned NOT NULL,
			doctor_id bigint(20) unsigned NOT NULL DEFAULT 0,
			status varchar(10) NOT NULL DEFAULT 'draft',
			clinical longtext NOT NULL,
			finalized_at datetime DEFAULT NULL,
			finalized_by bigint(20) unsigned NOT NULL DEFAULT 0,
			created_at datetime NOT NULL,
			created_by bigint(20) unsigned NOT NULL DEFAULT 0,
			updated_at datetime NOT NULL,
			updated_by bigint(20) unsigned NOT NULL DEFAULT 0,
			PRIMARY KEY  (id),
			UNIQUE KEY visit_id (visit_id),
			KEY clinic_id (clinic_id),
			KEY patient_id (patient_id)
		) $c;" );

		dbDelta( 'CREATE TABLE ' . klinik_table( 'record_revisions' ) . " (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			record_id bigint(20) unsigned NOT NULL,
			clinical longtext NOT NULL,
			reason text NOT NULL,
			changed_by bigint(20) unsigned NOT NULL DEFAULT 0,
			changed_at datetime NOT NULL,
			PRIMARY KEY  (id),
			KEY record_id (record_id)
		) $c;" );

		dbDelta( 'CREATE TABLE ' . klinik_table( 'askep' ) . " (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			clinic_id bigint(20) unsigned NOT NULL DEFAULT 0,
			visit_id bigint(20) unsigned NOT NULL,
			patient_id bigint(20) unsigned NOT NULL,
			kind varchar(10) NOT NULL DEFAULT 'awal',
			data longtext NOT NULL,
			created_at datetime NOT NULL,
			created_by bigint(20) unsigned NOT NULL DEFAULT 0,
			updated_at datetime NOT NULL,
			updated_by bigint(20) unsigned NOT NULL DEFAULT 0,
			PRIMARY KEY  (id),
			UNIQUE KEY visit_id (visit_id),
			KEY patient_id (patient_id),
			KEY clinic_id (clinic_id)
		) $c;" );

		dbDelta( 'CREATE TABLE ' . klinik_table( 'followups' ) . " (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			clinic_id bigint(20) unsigned NOT NULL DEFAULT 0,
			patient_id bigint(20) unsigned NOT NULL,
			record_id bigint(20) unsigned NOT NULL DEFAULT 0,
			doctor_id bigint(20) unsigned NOT NULL DEFAULT 0,
			due_date date NOT NULL,
			reason text NOT NULL,
			status varchar(20) NOT NULL DEFAULT 'scheduled',
			visit_id bigint(20) unsigned NOT NULL DEFAULT 0,
			reminder_sent_at datetime DEFAULT NULL,
			contacted_at datetime DEFAULT NULL,
			contacted_by bigint(20) unsigned NOT NULL DEFAULT 0,
			created_at datetime NOT NULL,
			created_by bigint(20) unsigned NOT NULL DEFAULT 0,
			PRIMARY KEY  (id),
			KEY patient_id (patient_id),
			KEY clinic_id (clinic_id),
			KEY due_status (status,due_date),
			KEY record_id (record_id),
			KEY visit_id (visit_id)
		) $c;" );

		dbDelta( 'CREATE TABLE ' . klinik_table( 'audit' ) . " (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			clinic_id bigint(20) unsigned NOT NULL DEFAULT 0,
			user_id bigint(20) unsigned NOT NULL DEFAULT 0,
			action varchar(40) NOT NULL,
			patient_id bigint(20) unsigned NOT NULL DEFAULT 0,
			object_id bigint(20) unsigned NOT NULL DEFAULT 0,
			ip varchar(45) NOT NULL DEFAULT '',
			created_at datetime NOT NULL,
			PRIMARY KEY  (id),
			KEY patient_id (patient_id),
			KEY clinic_id (clinic_id),
			KEY user_id (user_id),
			KEY created_at (created_at)
		) $c;" );
	}

	private static function roles() {
		$base      = array( 'read' => true, 'klinik_access' => true );
		$front     = array( 'klinik_manage_patients' => true, 'klinik_manage_visits' => true );
		$clinical  = array( 'klinik_view_clinical' => true, 'klinik_edit_clinical' => true );
		$oversight = array( 'klinik_view_reports' => true, 'klinik_view_audit' => true, 'klinik_manage_settings' => true, 'klinik_manage_users' => true );

		$network   = array( 'klinik_manage_clinics' => true, 'klinik_all_clinics' => true );

		add_role( 'klinik_pasien', 'Pasien', array( 'read' => true, 'klinik_patient' => true ) );

		$roles = array(
			'klinik_pusat'       => array( 'Pengelola Pusat', $base + $front + $oversight + $network ),
			'klinik_pengelola'   => array( 'Pengelola Klinik', $base + $front + $oversight ),
			'klinik_resepsionis' => array( 'Resepsionis', $base + $front ),
			'klinik_perawat'     => array( 'Perawat', $base + $front + $clinical ),
			'klinik_dokter'      => array( 'Dokter', $base + $front + $clinical + array( 'klinik_finalize_record' => true, 'klinik_view_reports' => true ) ),
		);
		foreach ( $roles as $slug => $def ) {
			remove_role( $slug );
			add_role( $slug, $def[0], $def[1] );
		}

		$admin = get_role( 'administrator' );
		if ( $admin ) {
			foreach ( array_keys( $base + $front + $clinical + $oversight + $network + array( 'klinik_finalize_record' => true ) ) as $cap ) {
				if ( 'read' !== $cap ) {
					$admin->add_cap( $cap );
				}
			}
		}
	}

	private static function pages() {
		$pages = array(
			'register' => array( 'Pendaftaran Pasien', 'pendaftaran', '[klinik_pendaftaran]' ),
			'status'   => array( 'Cek Kunjungan', 'cek-kunjungan', '[klinik_cek_kunjungan]' ),
			'masuk'    => array( 'Masuk', 'masuk', '[klinik_app]' ),
			'daftar'   => array( 'Daftar Akun', 'daftar-akun', '[klinik_app]' ),
			'staff'    => array( 'Portal Staf', 'portal-staf', '[klinik_app]' ),
			'pasien'   => array( 'Portal Pasien', 'portal-pasien', '[klinik_app]' ),
			'antrean'  => array( 'Info Antrean', 'info-antrean', '[klinik_app]' ),
			'akses'    => array( 'Akses', 'akses', '[klinik_app]' ),
		);
		foreach ( $pages as $key => $page ) {
			$current = (int) get_option( 'klinik_page_' . $key );
			if ( $current && get_post( $current ) ) {
				continue;
			}
			$id = wp_insert_post(
				array(
					'post_title'   => $page[0],
					'post_name'    => $page[1],
					'post_content' => $page[2],
					'post_status'  => 'publish',
					'post_type'    => 'page',
				)
			);
			if ( $id && ! is_wp_error( $id ) ) {
				update_option( 'klinik_page_' . $key, $id );
			}
		}
	}
}
