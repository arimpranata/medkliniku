<?php
defined( 'ABSPATH' ) || exit;

class Klinik_Admin {
	/** Kesalahan form dan nilai isian dibawa dalam request yang sama, tidak ditulis ke database. */
	public static $errors = array();
	public static $form   = array();

	/** Kata sandi akun baru, hanya untuk ditampilkan sekali pada request ini. */
	public static $new_account = null;

	/** Benar saat halaman staf dirender di portal depan. */
	public static $portal = false;

	const ACTIONS = array(
		'save_patient'       => array( 'klinik_manage_patients', 'do_save_patient' ),
		'set_patient_active' => array( 'klinik_manage_patients', 'do_set_patient_active' ),
		'create_visit'       => array( 'klinik_manage_visits', 'do_create_visit' ),
		'set_visit_status'   => array( 'klinik_manage_visits', 'do_set_visit_status' ),
		'save_record'        => array( 'klinik_edit_clinical', 'do_save_record' ),
		'add_followup'       => array( 'klinik_manage_visits', 'do_add_followup' ),
		'set_followup'       => array( 'klinik_manage_visits', 'do_set_followup' ),
		'save_settings'      => array( 'klinik_manage_settings', 'do_save_settings' ),
		'clear_fallback_key' => array( 'manage_options', 'do_clear_fallback_key' ),
		'switch_clinic'      => array( 'klinik_access', 'do_switch_clinic' ),
		'add_clinic'         => array( 'klinik_manage_clinics', 'do_add_clinic' ),
		'set_clinic_active'  => array( 'klinik_manage_clinics', 'do_set_clinic_active' ),
		'save_globals'       => array( 'klinik_manage_clinics', 'do_save_globals' ),
		'create_link_code'   => array( 'klinik_manage_patients', 'do_create_link_code' ),
		'set_clinic_slug'    => array( 'klinik_manage_clinics', 'do_set_clinic_slug' ),
		'export_audit'       => array( 'klinik_view_audit', 'do_export_audit' ),
		'clear_audit'        => array( 'manage_options', 'do_clear_audit' ),
		'set_clinic_logo'    => array( 'klinik_manage_clinics', 'do_set_clinic_logo' ),
		'open_clinic'        => array( 'klinik_access', 'do_open_clinic' ),
		'save_user'          => array( 'klinik_manage_users', 'do_save_user' ),
		'user_status'        => array( 'klinik_manage_users', 'do_user_status' ),
		'user_remove'        => array( 'klinik_manage_users', 'do_user_remove' ),
		'user_reset'         => array( 'klinik_manage_users', 'do_user_reset' ),
		'patient_unlink'     => array( 'klinik_manage_users', 'do_patient_unlink' ),
		'save_account'       => array( 'klinik_access', 'do_save_account' ),
		'reset_request'      => array( 'manage_options', 'do_reset_request' ),
		'save_askep'         => array( 'klinik_edit_clinical', 'do_save_askep' ),
		'reset_cancel'       => array( 'manage_options', 'do_reset_cancel' ),
		'reset_execute'      => array( 'manage_options', 'do_reset_execute' ),
		'reset_decide'       => array( 'klinik_manage_settings', 'do_reset_decide' ),
	);

	const MESSAGES = array(
		'patient_saved'  => 'Data pasien tersimpan.',
		'patient_status' => 'Status pasien diperbarui.',
		'visit_created'  => 'Kunjungan dibuat.',
		'visit_status'   => 'Status kunjungan diperbarui.',
		'record_saved'   => 'Rekam medis tersimpan.',
		'followup_saved' => 'Jadwal kontrol diperbarui.',
		'settings_saved' => 'Pengaturan tersimpan.',
		'key_cleared'    => 'Salinan kunci di database sudah dihapus.',
		'clinic_saved'   => 'Daftar klinik diperbarui.',
		'clinic_switch'  => 'Klinik aktif diganti.',
		'slug_saved'     => 'Alamat klinik diperbarui.',
		'audit_cleared'  => 'Jejak akses dihapus. Penghapusan ini tercatat.',
		'askep_saved'     => 'Asuhan keperawatan tersimpan.',
		'reset_requested' => 'Permintaan reset terkirim ke pengelola klinik. Data belum dihapus.',
		'reset_approved'  => 'Permintaan disetujui. Administrator sekarang bisa menjalankan reset.',
		'reset_rejected'  => 'Permintaan ditolak. Tidak ada data yang dihapus.',
		'reset_cancelled' => 'Permintaan reset dibatalkan.',
		'reset_done'      => 'Reset selesai. Ringkasannya tercatat di riwayat dan jejak akses.',
		'logo_saved'     => 'Logo klinik diperbarui.',
		'user_saved'     => 'Data pengguna tersimpan.',
		'user_added'     => 'Pengguna ditambahkan ke klinik ini.',
		'user_status'    => 'Status akun diperbarui.',
		'user_removed'   => 'Pengguna dikeluarkan dari klinik ini.',
		'user_reset'     => 'Tautan atur sandi dikirim ke email pengguna.',
		'user_reset_bad' => 'Email gagal terkirim. Pasang plugin SMTP, lalu coba lagi.',
		'patient_unlink' => 'Akun pasien diputus dari berkas ini.',
		'account_saved'  => 'Kata sandi diperbarui.',
		'code_created'   => 'Kode akun pasien dibuat. Berikan kepada pasien; kode hanya tampil sekali.',
	);

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_menu', array( __CLASS__, 'trim_menu' ), 999 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_notices', array( __CLASS__, 'notices' ) );
		add_action( 'show_user_profile', array( __CLASS__, 'profile_fields' ) );
		add_action( 'edit_user_profile', array( __CLASS__, 'profile_fields' ) );
		add_action( 'personal_options_update', array( __CLASS__, 'profile_save' ) );
		add_action( 'edit_user_profile_update', array( __CLASS__, 'profile_save' ) );
		add_filter( 'login_redirect', array( __CLASS__, 'login_redirect' ), 10, 3 );
	}

	/** Halaman staf: judul, izin, slug, metode. Dipakai menu wp-admin dan portal. */
	const PAGES = array(
		array( 'Dasbor', 'klinik_access', 'klinik', 'page_dashboard', 'home' ),
		array( 'Antrean', 'klinik_manage_visits', 'klinik-kunjungan', 'page_visits', 'ticket' ),
		array( 'Pasien', 'klinik_manage_patients', 'klinik-pasien', 'page_patients', 'users' ),
		array( 'Kontrol Kembali', 'klinik_manage_visits', 'klinik-kontrol', 'page_followups', 'calendar' ),
		array( 'Laporan', 'klinik_view_reports', 'klinik-laporan', 'page_reports', 'chart' ),
		array( 'Laporan Praktik', 'klinik_view_reports', 'klinik-praktik', 'page_praktik', 'file' ),
		array( 'Jejak Akses', 'klinik_view_audit', 'klinik-audit', 'page_audit', 'eye' ),
		array( 'Pengaturan', 'klinik_manage_settings', 'klinik-pengaturan', 'page_settings', 'gear' ),
		array( 'Daftar Klinik', 'klinik_manage_clinics', 'klinik-daftar', 'page_clinics', 'building' ),
		array( 'Pengguna', 'klinik_manage_users', 'klinik-pengguna', 'page_users', 'user-plus' ),
		array( 'Reset Data', 'klinik_manage_settings', 'klinik-reset', 'page_reset', 'lock' ),
		array( 'Akun Saya', 'klinik_access', 'klinik-akun', 'page_account', 'user' ),
	);

	public static function menu() {
		add_menu_page( 'Klinik', 'Klinik', 'klinik_access', 'klinik', array( __CLASS__, 'page_dashboard' ), 'dashicons-plus-alt', 3 );
		foreach ( self::PAGES as $p ) {
			$hook = add_submenu_page( 'klinik', $p[0], $p[0], $p[1], $p[2], array( __CLASS__, $p[3] ) );
			add_action( "load-$hook", array( __CLASS__, 'dispatch' ) );
		}
	}

	/** Slug halaman staf pada request ini, di wp-admin maupun di portal. */
	public static function current_page() {
		$key = self::$portal ? 'hal' : 'page';
		return isset( $_GET[ $key ] ) ? sanitize_key( $_GET[ $key ] ) : ( self::$portal ? 'klinik' : '' ); // phpcs:ignore WordPress.Security.NonceVerification
	}

	public static function page_def( $slug ) {
		foreach ( self::PAGES as $p ) {
			if ( $p[2] === $slug ) {
				return $p;
			}
		}
		return null;
	}

	public static function page_field( $slug ) {
		printf( '<input type="hidden" name="%s" value="%s">', self::$portal ? 'hal' : 'page', esc_attr( $slug ) );
	}

	/** Pesan hasil tindakan untuk portal, setara admin_notices. */
	public static function portal_notices() {
		$msg = isset( $_GET['klinik_msg'] ) ? sanitize_key( $_GET['klinik_msg'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		if ( isset( self::MESSAGES[ $msg ] ) ) {
			echo '<div class="k-flash is-ok" role="status">' . esc_html( self::MESSAGES[ $msg ] ) . '</div>';
		}
		if ( ! empty( self::$errors['_'] ) ) {
			echo '<div class="k-flash is-bad" role="alert">' . esc_html( self::$errors['_'] ) . '</div>';
		}
		$waiting = Klinik_Reset::waiting_for_me();
		if ( $waiting && 'klinik-reset' !== self::current_page() ) {
			printf( '<div class="k-flash is-warn" role="alert">Ada %d permintaan reset data yang menunggu persetujuan Anda. <a href="%s">Tinjau sekarang</a>.</div>', count( $waiting ), esc_url( self::url( 'klinik-reset' ) ) );
		}
		if ( get_user_meta( get_current_user_id(), 'klinik_must_change', true ) && 'klinik-akun' !== self::current_page() ) {
			printf( '<div class="k-flash is-warn" role="alert">Kata sandi Anda masih sementara. <a href="%s">Ganti sekarang</a>.</div>', esc_url( self::url( 'klinik-akun' ) ) );
		}
		if ( ! Klinik_Crypto::ready() ) {
			echo '<div class="k-flash is-bad" role="alert">Data pasien tidak bisa dibuka karena kunci enkripsi tidak cocok. Hubungi administrator.</div>';
		}
	}

	/** Staf klinik tidak perlu melihat menu WordPress lain. */
	public static function trim_menu() {
		if ( current_user_can( 'klinik_access' ) && ! current_user_can( 'edit_posts' ) ) {
			remove_menu_page( 'index.php' );
		}
	}

	public static function login_redirect( $to, $requested, $user ) {
		if ( $user instanceof WP_User && ( $user->has_cap( 'klinik_patient' ) || ( $user->has_cap( 'klinik_access' ) && ! $user->has_cap( 'edit_posts' ) ) ) ) {
			return Klinik_Portal::home_for( $user );
		}
		return $to;
	}

	public static function assets( $hook ) {
		if ( false !== strpos( $hook, 'klinik' ) ) {
			wp_enqueue_style( 'klinik-admin', KLINIK_URL . 'assets/admin.css', array(), KLINIK_VERSION );
			wp_enqueue_script( 'klinik-admin', KLINIK_URL . 'assets/admin.js', array(), KLINIK_VERSION, true );
		}
		if ( in_array( $hook, array( 'profile.php', 'user-edit.php' ), true ) ) {
			wp_enqueue_media();
			wp_enqueue_script( 'klinik-admin', KLINIK_URL . 'assets/admin.js', array(), KLINIK_VERSION, true );
		}
	}

	public static function notices() {
		$screen = get_current_screen();
		if ( ! $screen || false === strpos( $screen->id, 'klinik' ) ) {
			return;
		}
		$waiting = Klinik_Reset::waiting_for_me();
		if ( $waiting && false === strpos( $screen->id, 'klinik-reset' ) ) {
			printf( '<div class="notice notice-warning"><p><strong>Ada %d permintaan reset data yang menunggu persetujuan Anda.</strong> <a href="%s">Tinjau sekarang</a>.</p></div>', count( $waiting ), esc_url( self::url( 'klinik-reset' ) ) );
		}
		if ( ! Klinik_Crypto::ready() ) {
			echo '<div class="notice notice-error"><p><strong>Kunci enkripsi tidak cocok.</strong> Data pasien tidak bisa dibuka dan penyimpanan dihentikan. Kembalikan nilai KLINIK_ENCRYPTION_KEY yang benar di wp-config.php.</p></div>';
		} elseif ( ! Klinik_Crypto::uses_constant() && current_user_can( 'manage_options' ) ) {
			printf(
				'<div class="notice notice-warning"><p><strong>Kunci enkripsi masih di database.</strong> <a href="%s">Pindahkan ke wp-config.php</a> agar cadangan database saja tidak cukup untuk membuka data pasien.</p></div>',
				esc_url( self::url( 'klinik-pengaturan' ) . '#keamanan' )
			);
		}
		$msg = isset( $_GET['klinik_msg'] ) ? sanitize_key( $_GET['klinik_msg'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		if ( isset( self::MESSAGES[ $msg ] ) ) {
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html( self::MESSAGES[ $msg ] ) . '</p></div>';
		}
		if ( ! empty( self::$errors['_'] ) ) {
			echo '<div class="notice notice-error"><p>' . esc_html( self::$errors['_'] ) . '</p></div>';
		}
	}

	public static function url( $page, array $args = array() ) {
		if ( self::$portal ) {
			return add_query_arg( $args + array( 'hal' => $page ), klinik_page_url( 'staff' ) );
		}
		return add_query_arg( $args + array( 'page' => $page ), admin_url( 'admin.php' ) );
	}

	/** Pembuka form staf: POST ke halaman yang sama dengan nonce per aksi. */
	public static function form_fields( $action ) {
		echo '<input type="hidden" name="klinik_do" value="' . esc_attr( $action ) . '">';
		wp_nonce_field( 'klinik_' . $action, 'klinik_nonce', false );
	}

	/** Tolak akses lintas klinik sebelum halaman mulai dikirim, agar status 403 sungguhan. */
	private static function guard_request() {
		// phpcs:disable WordPress.Security.NonceVerification
		$page = self::current_page();
		$view = isset( $_GET['view'] ) ? sanitize_key( $_GET['view'] ) : '';
		$id   = absint( $_GET['id'] ?? 0 );
		// phpcs:enable
		if ( ! $id || ! Klinik_Crypto::ready() ) {
			return;
		}
		if ( 'klinik-pasien' === $page && in_array( $view, array( 'detail', 'edit' ), true ) ) {
			self::patient_or_die( $id );
		} elseif ( 'klinik-kunjungan' === $page && 'periksa' === $view && current_user_can( 'klinik_view_clinical' ) ) {
			self::visit_or_die( $id );
		}
	}

	public static function dispatch() {
		self::guard_request();
		Klinik_Reports::maybe_download();
		if ( isset( $_GET['print'] ) && Klinik_Clinics::ctx() ) { // phpcs:ignore WordPress.Security.NonceVerification
			self::print_summary();
		}
		$action = isset( $_POST['klinik_do'] ) ? sanitize_key( $_POST['klinik_do'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		if ( ! $action ) {
			return;
		}
		if ( ! isset( self::ACTIONS[ $action ] ) ) {
			wp_die( 'Aksi tidak dikenal.', 400 );
		}
		check_admin_referer( 'klinik_' . $action, 'klinik_nonce' );
		list( $cap, $method ) = self::ACTIONS[ $action ];
		if ( ! current_user_can( $cap ) ) {
			wp_die( 'Anda tidak memiliki izin untuk tindakan ini.', 403 );
		}
		if ( ! Klinik_Crypto::ready() && 'clear_fallback_key' !== $action ) {
			self::$errors['_'] = 'Penyimpanan dihentikan karena kunci enkripsi tidak cocok.';
			return;
		}
		if ( ! Klinik_Clinics::ctx() && ! in_array( $action, array( 'add_clinic', 'clear_fallback_key' ), true ) ) {
			wp_die( 'Akun Anda belum ditugaskan ke klinik mana pun.', 403 );
		}
		self::$method();
	}

	/** Pasien yang boleh dibuka pengguna ini. Semua akses lewat id melewati pemeriksaan ini. */
	private static function patient_or_die( $id ) {
		$patient = Klinik_Patients::get( $id );
		if ( ! $patient ) {
			wp_die( 'Pasien tidak ditemukan.', 404 );
		}
		if ( ! Klinik_Clinics::can_access_patient( $patient ) ) {
			wp_die( 'Pasien ini bukan bagian dari klinik Anda.', 403 );
		}
		return $patient;
	}

	/** Kunjungan pada klinik yang ditugaskan; konteks mengikuti klinik kunjungan itu. */
	private static function visit_or_die( $id ) {
		$visit = Klinik_Visits::get( $id );
		if ( ! $visit ) {
			wp_die( 'Kunjungan tidak ditemukan.', 404 );
		}
		if ( ! Klinik_Clinics::can_access( $visit['clinic_id'] ) ) {
			wp_die( 'Kunjungan ini bukan bagian dari klinik Anda.', 403 );
		}
		Klinik_Clinics::set_context( $visit['clinic_id'] );
		return $visit;
	}

	private static function done( $page, array $args, $msg ) {
		wp_safe_redirect( self::url( $page, $args + array( 'klinik_msg' => $msg ) ) );
		exit;
	}

	private static function post_int( $key ) {
		return isset( $_POST[ $key ] ) ? absint( $_POST[ $key ] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
	}

	private static function post_text( $key ) {
		return isset( $_POST[ $key ] ) ? sanitize_textarea_field( wp_unslash( $_POST[ $key ] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	}

	private static function do_save_patient() {
		$id = self::post_int( 'patient_id' );
		if ( $id ) {
			self::patient_or_die( $id );
		}
		list( $data, $errors ) = Klinik_Patients::clean( $_POST ); // phpcs:ignore WordPress.Security.NonceVerification
		$twin = Klinik_Patients::find_by_id_number( $data['id_number'] );
		if ( $twin && $twin !== $id ) {
			$errors['id_number'] = 'Nomor identitas ini sudah terdaftar pada pasien lain.';
		}
		if ( $errors ) {
			self::$errors      = $errors + array( '_' => 'Periksa kembali isian yang ditandai.' );
			self::$form        = $data;
			return;
		}
		$saved = Klinik_Patients::save( $data, $id, array( 'is_verified' => 1 ) );
		if ( ! $saved ) {
			self::$errors['_'] = 'Data pasien gagal disimpan.';
			self::$form        = $data;
			return;
		}
		Klinik_Audit::log( $id ? 'update_patient' : 'create_patient', $saved );
		self::done( 'klinik-pasien', array( 'view' => 'detail', 'id' => $saved ), 'patient_saved' );
	}

	private static function do_set_patient_active() {
		$id = (int) self::patient_or_die( self::post_int( 'patient_id' ) )['id'];
		Klinik_Patients::save( array(), $id, array( 'is_active' => self::post_int( 'active' ) ? 1 : 0 ) );
		Klinik_Audit::log( 'update_patient', $id );
		self::done( 'klinik-pasien', array( 'view' => 'detail', 'id' => $id ), 'patient_status' );
	}

	private static function do_create_visit() {
		$patient = self::patient_or_die( self::post_int( 'patient_id' ) );
		$date    = self::post_text( 'visit_date' );
		if ( ! klinik_is_date( $date ) ) {
			self::$errors['_'] = 'Tanggal kunjungan tidak valid.';
			return;
		}
		$followup = self::post_int( 'followup_id' );
		if ( $followup ) {
			$row = Klinik_Followups::get( $followup );
			if ( ! $row || (int) $row['patient_id'] !== (int) $patient['id'] || (int) $row['clinic_id'] !== Klinik_Clinics::ctx() ) {
				$followup = 0;
			}
		}
		$time     = self::post_text( 'visit_time' );
		$visit    = Klinik_Visits::create(
			array(
				'patient_id' => $patient['id'],
				'doctor_id'  => self::post_int( 'doctor_id' ),
				'service'    => self::post_text( 'service' ),
				'visit_date' => $date,
				'visit_time' => preg_match( '/^\d{2}:\d{2}$/', $time ) ? $time : '',
				'complaint'  => self::post_text( 'complaint' ),
				'status'     => 'confirmed',
				'source'     => $followup ? 'followup' : 'walkin',
			)
		);
		if ( ! $visit ) {
			self::$errors['_'] = 'Kunjungan gagal dibuat.';
			return;
		}
		if ( $followup ) {
			Klinik_Followups::attach_visit( $followup, $visit );
		}
		Klinik_Audit::log( 'create_visit', $patient['id'], $visit );
		self::done( 'klinik-kunjungan', array( 'date' => $date ), 'visit_created' );
	}

	private static function do_set_visit_status() {
		$visit  = self::visit_or_die( self::post_int( 'visit_id' ) );
		$status = sanitize_key( self::post_text( 'status' ) );
		$flow   = array(
			'pending'     => array( 'confirmed', 'cancelled' ),
			'confirmed'   => array( 'in_progress', 'cancelled', 'no_show' ),
			'in_progress' => array( 'confirmed', 'cancelled' ),
		);
		if ( ! in_array( $status, $flow[ $visit['status'] ] ?? array(), true ) ) {
			self::$errors['_'] = 'Perubahan status ini tidak diizinkan.';
			return;
		}
		Klinik_Visits::set_status( $visit['id'], $status );
		if ( 'confirmed' === $status ) {
			Klinik_Patients::save( array(), $visit['patient_id'], array( 'is_verified' => 1 ) );
		}
		if ( in_array( $status, array( 'cancelled', 'no_show' ), true ) ) {
			Klinik_Followups::release_visit( $visit['id'] );
		}
		Klinik_Audit::log( 'update_visit', $visit['patient_id'], $visit['id'] );
		if ( 'in_progress' === $status && current_user_can( 'klinik_view_clinical' ) ) {
			wp_safe_redirect( self::url( 'klinik-kunjungan', array( 'view' => 'periksa', 'id' => $visit['id'] ) ) );
			exit;
		}
		self::done( 'klinik-kunjungan', array( 'date' => $visit['visit_date'] ), 'visit_status' );
	}

	private static function do_save_record() {
		$visit = self::visit_or_die( self::post_int( 'visit_id' ) );
		if ( in_array( $visit['status'], array( 'cancelled', 'no_show' ), true ) ) {
			self::$errors['_'] = 'Kunjungan tidak valid.';
			return;
		}
		$mode   = 'final' === self::post_text( 'mode' ) ? 'final' : 'draft';
		$result = Klinik_Records::save( $visit, $_POST, $mode, self::post_text( 'amend_reason' ) ); // phpcs:ignore WordPress.Security.NonceVerification
		if ( true !== $result ) {
			self::$errors['_'] = $result;
			self::$form        = wp_unslash( $_POST ); // phpcs:ignore WordPress.Security.NonceVerification
			return;
		}
		$record = Klinik_Records::for_visit( $visit['id'] );
		Klinik_Followups::sync_for_record( $visit, $record['id'], self::post_text( 'followup_date' ), self::post_text( 'followup_reason' ) );
		self::done( 'klinik-kunjungan', array( 'view' => 'periksa', 'id' => $visit['id'] ), 'record_saved' );
	}

	private static function do_add_followup() {
		$patient = (int) self::patient_or_die( self::post_int( 'patient_id' ) )['id'];
		$date    = self::post_text( 'due_date' );
		if ( ! klinik_is_date( $date ) ) {
			self::$errors['_'] = 'Tanggal kontrol tidak valid.';
			return;
		}
		Klinik_Followups::create_manual( $patient, $date, self::post_text( 'reason' ) );
		Klinik_Audit::log( 'update_followup', $patient );
		self::done( 'klinik-pasien', array( 'view' => 'detail', 'id' => $patient, 'tab' => 'kontrol' ), 'followup_saved' );
	}

	private static function do_set_followup() {
		$row    = Klinik_Followups::get( self::post_int( 'followup_id' ) );
		$status = sanitize_key( self::post_text( 'status' ) );
		if ( ! $row || ! Klinik_Clinics::can_access( $row['clinic_id'] ) || ! in_array( $status, array( 'contacted', 'cancelled' ), true ) ) {
			self::$errors['_'] = 'Perubahan jadwal tidak valid.';
			return;
		}
		Klinik_Followups::set_status( $row['id'], $status );
		Klinik_Audit::log( 'update_followup', $row['patient_id'], $row['id'] );
		self::done( 'klinik-kontrol', array(), 'followup_saved' );
	}

	private static function do_save_settings() {
		$images = array();
		foreach ( array( 'logo_url' => 'logo_file', 'login_bg' => 'login_bg_file' ) as $key => $field ) {
			$images[ $key ] = self::upload_image( $field );
			if ( ! empty( self::$errors['_'] ) ) {
				return;
			}
		}
		Klinik_Settings::save( $_POST, Klinik_Clinics::ctx(), $images ); // phpcs:ignore WordPress.Security.NonceVerification
		Klinik_Audit::log( 'update_settings' );
		self::done( 'klinik-pengaturan', array(), 'settings_saved' );
	}

	/**
	 * Unggahan gambar branding. SVG sengaja tidak diterima karena bisa memuat skrip.
	 *
	 * @return string Tautan gambar, atau kosong bila tidak ada unggahan.
	 */
	private static function upload_image( $field ) {
		if ( empty( $_FILES[ $field ]['name'] ) ) {
			return '';
		}
		if ( (int) $_FILES[ $field ]['size'] > 3 * MB_IN_BYTES ) {
			self::$errors['_'] = 'Ukuran gambar maksimal 3 MB.';
			return '';
		}
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';
		$id = media_handle_upload(
			$field,
			0,
			array(),
			array(
				'test_form' => false,
				'mimes'     => array( 'jpg|jpeg|jpe' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp' ),
			)
		);
		if ( is_wp_error( $id ) ) {
			self::$errors['_'] = 'Gambar gagal diunggah. Gunakan PNG, JPG, atau WebP.';
			return '';
		}
		return (string) wp_get_attachment_url( $id );
	}

	private static function do_save_globals() {
		$logo = self::upload_image( 'org_logo_file' );
		if ( ! empty( self::$errors['_'] ) ) {
			return;
		}
		Klinik_Settings::save_globals( $_POST, $logo ); // phpcs:ignore WordPress.Security.NonceVerification
		Klinik_Audit::log( 'update_settings' );
		self::done( 'klinik-pengaturan', array(), 'settings_saved' );
	}

	/** Kode sekali pakai, diberikan staf setelah mencocokkan identitas pasien. */
	private static function do_create_link_code() {
		$patient = self::patient_or_die( self::post_int( 'patient_id' ) );
		Klinik_Portal::issue_link_code( (int) $patient['id'] );
		Klinik_Audit::log( 'create_link_code', $patient['id'] );
		self::done( 'klinik-pasien', array( 'view' => 'detail', 'id' => $patient['id'] ), 'code_created' );
	}

	private static function do_set_clinic_slug() {
		$id      = self::post_int( 'clinic_id' );
		$slug    = sanitize_title( self::post_text( 'clinic_slug' ) );
		$problem = Klinik_Clinics::get( $id ) ? Klinik_Clinics::slug_problem( $slug, $id ) : 'Klinik tidak ditemukan.';
		if ( $problem ) {
			self::$errors['_'] = $problem;
			return;
		}
		Klinik_Clinics::update( $id, array( 'slug' => $slug ) );
		Klinik_Audit::log( 'update_clinic', 0, $id );
		self::done( 'klinik-daftar', array(), 'slug_saved' );
	}

	private static function do_export_audit() {
		Klinik_Audit::export_csv();
	}

	/** Bukti akuntabilitas: kata konfirmasi wajib, dan catatan penghapusannya tetap ada. */
	private static function do_clear_audit() {
		$days = self::post_int( 'older_than' );
		if ( ! in_array( $days, array( 0, 90, 180, 365 ), true ) || 'HAPUS' !== self::post_text( 'confirm_word' ) ) {
			self::$errors['_'] = 'Ketik HAPUS dengan huruf besar untuk mengonfirmasi.';
			return;
		}
		Klinik_Audit::clear( $days );
		self::done( 'klinik-audit', array(), 'audit_cleared' );
	}

	private static function do_set_clinic_logo() {
		$id = self::post_int( 'clinic_id' );
		if ( ! Klinik_Clinics::can_access( $id ) ) {
			wp_die( 'Anda tidak ditugaskan di klinik ini.', 403 );
		}
		$url = self::upload_image( 'clinic_logo' );
		if ( ! $url ) {
			self::$errors['_'] = self::$errors['_'] ?? 'Pilih gambar logo terlebih dahulu.';
			return;
		}
		Klinik_Settings::set_value( $id, 'logo_url', $url );
		Klinik_Audit::log( 'update_clinic', 0, $id );
		self::done( 'klinik-daftar', array(), 'logo_saved' );
	}

	/** Pilih klinik lalu langsung ke halamannya. */
	private static function do_open_clinic() {
		$id     = self::post_int( 'clinic_id' );
		$target = sanitize_key( self::post_text( 'target' ) );
		if ( ! Klinik_Clinics::can_access( $id ) || ! in_array( $target, array( 'klinik-pengaturan', 'klinik-pengguna' ), true ) ) {
			wp_die( 'Anda tidak ditugaskan di klinik ini.', 403 );
		}
		update_user_meta( get_current_user_id(), 'klinik_active_clinic', $id );
		wp_safe_redirect( self::url( $target ) );
		exit;
	}

	private static function managed_user_or_die( $id ) {
		$user = get_userdata( $id );
		if ( ! $user || ! Klinik_Users::can_edit( $user ) ) {
			wp_die( 'Anda tidak bisa mengelola akun ini.', 403 );
		}
		return $user;
	}

	private static function do_save_user() {
		$id    = self::post_int( 'user_id' );
		$input = array(
			'full_name' => sanitize_text_field( self::post_text( 'full_name' ) ),
			'email'     => sanitize_email( self::post_text( 'email' ) ),
			'role'      => sanitize_key( self::post_text( 'role' ) ),
			'clinics'   => array_map( 'absint', (array) ( $_POST['clinics'] ?? array() ) ), // phpcs:ignore WordPress.Security.NonceVerification
		);
		foreach ( array( 'klinik_specialty', 'klinik_sip', 'klinik_schedule' ) as $key ) {
			$input[ $key ] = sanitize_text_field( self::post_text( $key ) );
		}
		$input['klinik_public'] = empty( $_POST['klinik_public'] ) ? '0' : '1'; // phpcs:ignore WordPress.Security.NonceVerification
		$photo                  = self::upload_image( 'photo_file' );
		if ( ! empty( self::$errors['_'] ) ) {
			self::$form = $input;
			return;
		}
		$input['photo'] = $photo;
		$target         = $id ? self::managed_user_or_die( $id ) : null;
		$result         = Klinik_Users::save( $target, $input );
		if ( is_wp_error( $result ) ) {
			self::$errors['_'] = $result->get_error_message();
			self::$form        = $input;
			return;
		}
		if ( ! empty( $result['password'] ) ) {
			self::$new_account = $result; // Tampil sekali di request ini; tidak disimpan.
			return;
		}
		self::done( 'klinik-pengguna', array(), $result['added'] ? 'user_added' : 'user_saved' );
	}

	private static function do_user_status() {
		$user = self::managed_user_or_die( self::post_int( 'user_id' ) );
		Klinik_Users::set_disabled( $user->ID, (bool) self::post_int( 'disable' ) );
		Klinik_Audit::log( 'user_status', 0, $user->ID );
		self::done( 'klinik-pengguna', array(), 'user_status' );
	}

	/** Keluar dari klinik aktif saja; akun di klinik lain tidak tersentuh. */
	private static function do_user_remove() {
		$user = get_userdata( self::post_int( 'user_id' ) );
		if ( ! $user || ! Klinik_Users::can_remove( $user ) ) {
			wp_die( 'Anda tidak bisa mengelola akun ini.', 403 );
		}
		Klinik_Users::remove_from_clinic( $user->ID, Klinik_Clinics::ctx() );
		Klinik_Audit::log( 'user_remove', 0, $user->ID );
		self::done( 'klinik-pengguna', array(), 'user_removed' );
	}

	/**
	 * Tautan hanya dikirim ke email pemilik akun, tidak pernah ditampilkan,
	 * agar pengelola tidak bisa masuk sebagai dokter atau pasien.
	 */
	private static function do_user_reset() {
		$user = self::managed_user_or_die( self::post_int( 'user_id' ) );
		Klinik_Audit::log( 'user_reset', 0, $user->ID );
		self::done( 'klinik-pengguna', array(), Klinik_Users::send_reset( $user ) ? 'user_reset' : 'user_reset_bad' );
	}

	private static function do_patient_unlink() {
		$patient = self::patient_or_die( self::post_int( 'patient_id' ) );
		delete_user_meta( self::post_int( 'user_id' ), 'klinik_patient_id', (string) $patient['id'] );
		delete_user_meta( self::post_int( 'user_id' ), 'klinik_patient_id', (int) $patient['id'] );
		Klinik_Audit::log( 'patient_unlink', $patient['id'], self::post_int( 'user_id' ) );
		self::done( 'klinik-pengguna', array( 'peran' => 'pasien' ), 'patient_unlink' );
	}

	private static function do_save_account() {
		$user = wp_get_current_user();
		$old  = isset( $_POST['current_password'] ) ? wp_unslash( $_POST['current_password'] ) : ''; // phpcs:ignore WordPress.Security
		$new  = isset( $_POST['new_password'] ) ? wp_unslash( $_POST['new_password'] ) : ''; // phpcs:ignore WordPress.Security
		if ( ! wp_check_password( $old, $user->user_pass, $user->ID ) ) {
			self::$errors['_'] = 'Kata sandi saat ini salah.';
			return;
		}
		if ( strlen( $new ) < 10 ) {
			self::$errors['_'] = 'Kata sandi baru minimal 10 karakter.';
			return;
		}
		wp_set_password( $new, $user->ID );
		delete_user_meta( $user->ID, 'klinik_must_change' );
		wp_set_auth_cookie( $user->ID, false, is_ssl() );
		self::done( 'klinik-akun', array(), 'account_saved' );
	}

	private static function do_switch_clinic() {
		$id = self::post_int( 'clinic_id' );
		if ( ! Klinik_Clinics::can_access( $id ) ) {
			wp_die( 'Anda tidak ditugaskan di klinik ini.', 403 );
		}
		update_user_meta( get_current_user_id(), 'klinik_active_clinic', $id );
		self::done( 'klinik', array(), 'clinic_switch' );
	}

	private static function do_add_clinic() {
		$name = sanitize_text_field( self::post_text( 'clinic_label' ) );
		if ( '' === $name ) {
			self::$errors['_'] = 'Nama klinik wajib diisi.';
			return;
		}
		$id = Klinik_Clinics::create( $name, array( 'mrn_prefix' => sanitize_text_field( self::post_text( 'mrn_prefix' ) ) ?: 'RM-' ) );
		Klinik_Audit::log( 'update_clinic', 0, $id );
		self::done( 'klinik-daftar', array(), 'clinic_saved' );
	}

	private static function do_set_clinic_active() {
		$id     = self::post_int( 'clinic_id' );
		$active = self::post_int( 'active' ) ? 1 : 0;
		if ( ! $active && count( Klinik_Clinics::all( true ) ) < 2 ) {
			self::$errors['_'] = 'Harus ada minimal satu klinik aktif.';
			return;
		}
		Klinik_Clinics::update( $id, array( 'is_active' => $active ) );
		Klinik_Audit::log( 'update_clinic', 0, $id );
		self::done( 'klinik-daftar', array(), 'clinic_saved' );
	}

	/** Dipakai setelah KLINIK_ENCRYPTION_KEY di wp-config.php terbukti cocok. */
	private static function do_clear_fallback_key() {
		if ( Klinik_Crypto::uses_constant() && Klinik_Crypto::ready() ) {
			delete_option( 'klinik_fallback_key' );
			self::done( 'klinik-pengaturan', array(), 'key_cleared' );
		}
		self::$errors['_'] = 'Kunci di wp-config.php belum cocok; salinan di database tidak dihapus.';
	}

	/** Halaman hanya tampil bila kunci benar, sehingga data terenkripsi tidak pernah tampak kosong. */
	private static function view( $file, array $vars = array() ) {
		echo '<div class="wrap klinik-wrap"><hr class="wp-header-end">';
		if ( ! Klinik_Clinics::ctx() ) {
			echo '<div class="k-card">Akun Anda belum ditugaskan ke klinik. Minta administrator mengatur penugasan di profil pengguna.</div></div>';
			return;
		}
		self::clinic_switcher();
		if ( Klinik_Crypto::ready() ) {
			try {
				extract( $vars, EXTR_SKIP ); // phpcs:ignore WordPress.PHP.DontExtract
				include KLINIK_DIR . "admin/views/$file.php";
			} catch ( RuntimeException $e ) {
				echo '<div class="notice notice-error"><p>' . esc_html( $e->getMessage() ) . '</p></div>';
			}
		}
		echo '</div>';
	}

	private static function clinic_switcher() {
		$ids = Klinik_Clinics::user_ids();
		if ( count( $ids ) < 2 ) {
			return;
		}
		echo '<form method="post" class="k-switch"><label for="k-clinic">Klinik aktif</label> ';
		self::form_fields( 'switch_clinic' );
		echo '<select id="k-clinic" name="clinic_id" data-autosubmit>';
		foreach ( $ids as $id ) {
			printf( '<option value="%d"%s>%s</option>', (int) $id, selected( $id, Klinik_Clinics::ctx(), false ), esc_html( Klinik_Clinics::name( $id ) ) );
		}
		echo '</select><noscript><button class="k-btn">Ganti</button></noscript></form>';
	}

	public static function page_dashboard() {
		self::view( 'dashboard' );
	}

	public static function page_visits() {
		if ( ! Klinik_Crypto::ready() ) {
			return;
		}
		$view = isset( $_GET['view'] ) ? sanitize_key( $_GET['view'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		if ( 'periksa' === $view && current_user_can( 'klinik_view_clinical' ) ) {
			$visit   = self::visit_or_die( absint( $_GET['id'] ?? 0 ) ); // phpcs:ignore WordPress.Security.NonceVerification
			$patient = Klinik_Patients::get( $visit['patient_id'] );
			if ( ! $patient ) {
				wp_die( 'Kunjungan tidak ditemukan.', 404 );
			}
			$record = Klinik_Records::for_visit( $visit['id'] );
			Klinik_Audit::log( 'view_record', $patient['id'], $visit['id'] );
			self::view( 'exam', compact( 'visit', 'patient', 'record' ) );
			return;
		}
		self::view( 'visits' );
	}

	public static function page_patients() {
		if ( ! Klinik_Crypto::ready() ) {
			return;
		}
		$view = isset( $_GET['view'] ) ? sanitize_key( $_GET['view'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$id   = absint( $_GET['id'] ?? 0 ); // phpcs:ignore WordPress.Security.NonceVerification
		if ( 'new' === $view || 'edit' === $view ) {
			$patient = 'edit' === $view ? self::patient_or_die( $id ) : null;
			self::view( 'patient-form', array( 'patient' => $patient, 'values' => self::$form ?: (array) $patient, 'errors' => self::$errors ) );
			return;
		}
		if ( 'detail' === $view ) {
			$patient = self::patient_or_die( $id );
			Klinik_Audit::log( 'view_patient', $id );
			self::view( 'patient-detail', compact( 'patient' ) );
			return;
		}
		self::view( 'patients' );
	}

	public static function page_followups() {
		self::view( 'followups' );
	}

	public static function page_reports() {
		self::view( 'reports' );
	}

	public static function page_audit() {
		self::view( 'audit' );
	}

	public static function page_settings() {
		echo '<div class="wrap klinik-wrap"><hr class="wp-header-end">';
		if ( ! Klinik_Clinics::ctx() ) {
			echo '<div class="k-card">Akun Anda belum ditugaskan ke klinik.</div></div>';
			return;
		}
		self::clinic_switcher();
		include KLINIK_DIR . 'admin/views/settings.php';
		echo '</div>';
	}

	public static function page_users() {
		$view = isset( $_GET['view'] ) ? sanitize_key( $_GET['view'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		if ( in_array( $view, array( 'new', 'edit' ), true ) && ! self::$new_account ) {
			$id     = absint( $_GET['id'] ?? 0 ); // phpcs:ignore WordPress.Security.NonceVerification
			$target = 'edit' === $view ? self::managed_user_or_die( $id ) : null;
			self::view( 'user-form', compact( 'target' ) );
			return;
		}
		self::view( 'users' );
	}

	public static function page_account() {
		self::view( 'account' );
	}

	public static function page_praktik() {
		self::view( 'praktik' );
	}

	private static function do_save_askep() {
		$visit = self::visit_or_die( self::post_int( 'visit_id' ) );
		Klinik_Askep::save( $visit, $_POST ); // phpcs:ignore WordPress.Security.NonceVerification
		self::done( 'klinik-kunjungan', array( 'view' => 'periksa', 'id' => $visit['id'] ), 'askep_saved' );
	}

	public static function page_reset() {
		echo '<div class="wrap klinik-wrap"><hr class="wp-header-end">';
		include KLINIK_DIR . 'admin/views/reset.php';
		echo '</div>';
	}

	private static function do_reset_request() {
		$clinic = Klinik_Clinics::get( self::post_int( 'clinic_id' ) );
		$scopes = array_map( 'sanitize_key', (array) ( $_POST['scopes'] ?? array() ) ); // phpcs:ignore WordPress.Security.NonceVerification
		$reason = self::post_text( 'reason' );
		if ( ! $clinic ) {
			self::$errors['_'] = 'Pilih klinik.';
			return;
		}
		if ( ! Klinik_Reset::expand( $scopes ) ) {
			self::$errors['_'] = 'Pilih data yang akan dihapus.';
			return;
		}
		if ( mb_strlen( $reason ) < 10 ) {
			self::$errors['_'] = 'Tulis alasan yang jelas (minimal 10 huruf). Alasan ini dibaca pengelola klinik dan tercatat.';
			return;
		}
		if ( ! Klinik_Reset::authorities( $clinic['id'] ) ) {
			self::$errors['_'] = 'Klinik ini belum punya pengelola yang bisa menyetujui. Tambahkan akun Pengelola Klinik dulu di menu Pengguna.';
			return;
		}
		Klinik_Reset::request( $clinic['id'], $scopes, $reason );
		self::done( 'klinik-reset', array(), 'reset_requested' );
	}

	private static function do_reset_decide() {
		$id      = sanitize_key( self::post_text( 'request_id' ) );
		$row     = Klinik_Reset::get( $id );
		$approve = 'approve' === sanitize_key( self::post_text( 'decision' ) );
		if ( $approve ) {
			$clinic = $row ? Klinik_Clinics::get( $row['clinic_id'] ) : null;
			if ( ! $clinic || trim( self::post_text( 'confirm_name' ) ) !== $clinic['name'] ) {
				self::$errors['_'] = 'Ketik nama klinik persis seperti tertulis untuk menyetujui.';
				return;
			}
		}
		$err = Klinik_Reset::decide( $id, $approve, self::post_text( 'note' ) );
		if ( $err ) {
			self::$errors['_'] = $err;
			return;
		}
		self::done( 'klinik-reset', array(), $approve ? 'reset_approved' : 'reset_rejected' );
	}

	private static function do_reset_cancel() {
		$err = Klinik_Reset::cancel( sanitize_key( self::post_text( 'request_id' ) ) );
		if ( $err ) {
			self::$errors['_'] = $err;
			return;
		}
		self::done( 'klinik-reset', array(), 'reset_cancelled' );
	}

	private static function do_reset_execute() {
		if ( 'HAPUS' !== self::post_text( 'confirm_word' ) ) {
			self::$errors['_'] = 'Ketik HAPUS dengan huruf besar untuk menjalankan reset.';
			return;
		}
		$err = Klinik_Reset::execute( sanitize_key( self::post_text( 'request_id' ) ) );
		if ( $err ) {
			self::$errors['_'] = $err;
			return;
		}
		self::done( 'klinik-reset', array(), 'reset_done' );
	}

	public static function page_clinics() {
		echo '<div class="wrap klinik-wrap"><hr class="wp-header-end">';
		include KLINIK_DIR . 'admin/views/clinics.php';
		echo '</div>';
	}

	private static function print_summary() {
		if ( ! current_user_can( 'klinik_view_clinical' ) || ! Klinik_Crypto::ready() ) {
			wp_die( 'Anda tidak memiliki izin.', 403 );
		}
		$id = absint( $_GET['print'] ); // phpcs:ignore WordPress.Security.NonceVerification
		check_admin_referer( 'klinik_print_' . $id );
		$patient = self::patient_or_die( $id );
		Klinik_Audit::log( 'print_record', $id );
		$records = array_filter( Klinik_Records::for_patient( $id ), static function ( $r ) {
			return 'final' === $r['status'];
		} );
		nocache_headers();
		include KLINIK_DIR . 'admin/views/print.php';
		exit;
	}

	public static function profile_fields( $user ) {
		wp_nonce_field( 'klinik_profile', 'klinik_profile_nonce' );
		if ( current_user_can( 'klinik_manage_clinics' ) && user_can( $user, 'klinik_access' ) && ! user_can( $user, 'klinik_all_clinics' ) ) {
			$chosen = array_map( 'intval', (array) get_user_meta( $user->ID, 'klinik_clinics', true ) );
			echo '<h2>Penugasan Klinik</h2><table class="form-table" role="presentation"><tr><th>Klinik</th><td>';
			foreach ( Klinik_Clinics::all() as $clinic ) {
				printf(
					'<label style="display:block"><input type="checkbox" name="klinik_clinics[]" value="%d" %s> %s</label>',
					(int) $clinic['id'],
					checked( in_array( $clinic['id'], $chosen, true ), true, false ),
					esc_html( $clinic['name'] )
				);
			}
			echo '</td></tr></table>';
		}
		if ( ! in_array( 'klinik_dokter', (array) $user->roles, true ) ) {
			return;
		}
		$fields = array(
			'klinik_specialty' => array( 'Spesialisasi', 'Misal: Dokter Umum' ),
			'klinik_sip'       => array( 'Nomor SIP', '' ),
			'klinik_schedule'  => array( 'Jadwal praktik', 'Misal: Senin–Jumat, 08.00–14.00' ),
			'klinik_photo'     => array( 'Foto (URL)', '' ),
		);
		echo '<h2>Profil Dokter Klinik</h2><table class="form-table" role="presentation">';
		foreach ( $fields as $key => $f ) {
			printf(
				'<tr><th><label for="%1$s">%2$s</label></th><td><input class="regular-text" type="text" id="%1$s" name="%1$s" value="%3$s" placeholder="%4$s">%5$s</td></tr>',
				esc_attr( $key ),
				esc_html( $f[0] ),
				esc_attr( get_user_meta( $user->ID, $key, true ) ),
				esc_attr( $f[1] ),
				'klinik_photo' === $key ? ' <button type="button" class="button" data-klinik-media="klinik_photo">Pilih foto</button>' : ''
			);
		}
		printf(
			'<tr><th>Tampil di situs</th><td><label><input type="checkbox" name="klinik_public" value="1" %s> Tampilkan di daftar dokter dan form pendaftaran</label></td></tr></table>',
			checked( get_user_meta( $user->ID, 'klinik_public', true ), '1', false )
		);
	}

	public static function profile_save( $user_id ) {
		if ( ! current_user_can( 'edit_user', $user_id ) || ! isset( $_POST['klinik_profile_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['klinik_profile_nonce'] ), 'klinik_profile' ) ) {
			return;
		}
		// Hanya pengelola pusat yang boleh mengubah penugasan, bukan staf atas akunnya sendiri.
		if ( current_user_can( 'klinik_manage_clinics' ) && user_can( $user_id, 'klinik_access' ) && ! user_can( $user_id, 'klinik_all_clinics' ) ) {
			update_user_meta( $user_id, 'klinik_clinics', array_map( 'absint', (array) ( $_POST['klinik_clinics'] ?? array() ) ) );
		}
		if ( ! in_array( 'klinik_dokter', (array) get_userdata( $user_id )->roles, true ) ) {
			return;
		}
		foreach ( array( 'klinik_specialty', 'klinik_sip', 'klinik_schedule' ) as $key ) {
			update_user_meta( $user_id, $key, sanitize_text_field( wp_unslash( $_POST[ $key ] ?? '' ) ) );
		}
		update_user_meta( $user_id, 'klinik_photo', esc_url_raw( wp_unslash( $_POST['klinik_photo'] ?? '' ) ) );
		update_user_meta( $user_id, 'klinik_public', empty( $_POST['klinik_public'] ) ? '0' : '1' );
	}
}
