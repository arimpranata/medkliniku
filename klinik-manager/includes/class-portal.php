<?php
defined( 'ABSPATH' ) || exit;

/**
 * Halaman aplikasi di sisi depan: masuk, daftar akun, portal staf, portal pasien,
 * dan info antrean. Memakai templat sendiri agar tidak bergantung pada tema.
 */
class Klinik_Portal {
	const KEYS = array( 'masuk', 'daftar', 'staff', 'pasien', 'antrean', 'akses', 'register', 'status' );

	/** Alamat pendek di bawah URL klinik. */
	const SHORT = array( 'masuk' => 'masuk', 'akun' => 'akun', 'daftar' => 'daftar', 'cek' => 'cek', 'antrean' => 'antrean' );

	/** Alamat pendek lama tetap berlaku dan diarahkan ke halaman masuk yang sama. */
	const OLD_LOGIN = array( 'staf', 'pengelola', 'pasien', 'dokter', 'login' );

	public static $error  = '';
	public static $notice = '';

	public static function init() {
		add_shortcode( 'klinik_app', '__return_empty_string' );
		add_shortcode( 'klinik_akses', array( __CLASS__, 'shortcode_links' ) );
		add_action( 'login_enqueue_scripts', array( __CLASS__, 'brand_wp_login' ) );
		add_filter( 'login_headerurl', static function () {
			return home_url( '/' );
		} );
		add_filter( 'login_headertext', static function () {
			return self::brand()['name'];
		} );
		add_action( 'wp', array( __CLASS__, 'route' ) );
		add_action( 'parse_request', array( __CLASS__, 'clinic_url' ) );
		add_filter( 'query_vars', static function ( $vars ) {
			$vars[] = 'klinik_home';
			return $vars;
		} );
		add_filter( 'redirect_canonical', static function ( $url ) {
			return get_query_var( 'klinik_home' ) ? false : $url;
		} );
		add_filter( 'pre_get_document_title', static function ( $title ) {
			return get_query_var( 'klinik_home' ) ? self::current_brand()['name'] : $title;
		} );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'isolate_theme' ), 999 );
		add_action( 'admin_init', array( __CLASS__, 'keep_patients_out' ) );
		add_filter( 'template_include', array( __CLASS__, 'template' ), 99 );
		add_filter( 'wp_robots', array( __CLASS__, 'robots' ) );
		add_filter(
			'show_admin_bar',
			static function ( $show ) {
				return current_user_can( 'edit_posts' ) ? $show : false;
			}
		);
	}

	/** Kunci halaman aplikasi yang sedang dibuka, atau kosong. */
	public static function key() {
		if ( get_query_var( 'klinik_home' ) ) {
			return 'klinik';
		}
		foreach ( self::KEYS as $key ) {
			$id = (int) get_option( 'klinik_page_' . $key );
			if ( $id && is_page( $id ) ) {
				return $key;
			}
		}
		return '';
	}

	public static function home_for( $user ) {
		if ( $user->has_cap( 'klinik_access' ) ) {
			return klinik_page_url( 'staff' );
		}
		if ( $user->has_cap( 'klinik_patient' ) ) {
			return klinik_page_url( 'pasien' );
		}
		return admin_url();
	}

	public static function keep_patients_out() {
		if ( ! wp_doing_ajax() && current_user_can( 'klinik_patient' ) && ! current_user_can( 'klinik_access' ) ) {
			wp_safe_redirect( klinik_page_url( 'pasien' ) );
			exit;
		}
	}

	public static function robots( $robots ) {
		$key = self::key();
		if ( $key && ! in_array( $key, array( 'antrean', 'akses', 'klinik' ), true ) ) {
			$robots['noindex']  = true;
			$robots['nofollow'] = true;
		}
		return $robots;
	}

	public static function template( $template ) {
		return self::key() ? KLINIK_DIR . 'templates/app.php' : $template;
	}

	/**
	 * Halaman aplikasi memakai templat dan gaya sendiri. Gaya tema dilepas agar huruf,
	 * jarak, dan tombol tidak bercampur (misalnya judul serif atau ruang header tema).
	 */
	public static function isolate_theme() {
		if ( ! self::key() ) {
			return;
		}
		$roots = array_unique( array( get_stylesheet_directory_uri(), get_template_directory_uri() ) );
		foreach ( (array) wp_styles()->queue as $handle ) {
			$src = (string) ( wp_styles()->registered[ $handle ]->src ?? '' );
			foreach ( $roots as $root ) {
				if ( '' !== $src && 0 === strpos( $src, $root ) ) {
					wp_dequeue_style( $handle );
				}
			}
		}
	}

	public static function assets() {
		$key = self::key();
		if ( ! $key ) {
			return;
		}
		wp_enqueue_style( 'klinik-staff', KLINIK_URL . 'assets/admin.css', array(), KLINIK_VERSION );
		wp_enqueue_style( 'klinik-portal', KLINIK_URL . 'assets/portal.css', array( 'klinik-staff' ), KLINIK_VERSION );
		$brand = self::current_brand();
		$link  = '#ffffff' === $brand['on'] ? $brand['accent'] : '#131a33'; // Warna brand yang terang tidak terbaca sebagai tautan.
		wp_add_inline_style( 'klinik-portal', ':root{--a-accent:' . esc_attr( $brand['accent'] ) . ';--a-on-accent:' . esc_attr( $brand['on'] ) . ';--a-link:' . esc_attr( $link ) . ';--ks-primary:' . esc_attr( $brand['accent'] ) . ';--k-on:' . esc_attr( $brand['on'] ) . '}' );
		wp_enqueue_script( 'klinik-staff', KLINIK_URL . 'assets/admin.js', array(), KLINIK_VERSION, true );
		wp_enqueue_script( 'klinik-portal', KLINIK_URL . 'assets/portal.js', array(), KLINIK_VERSION, true );
		wp_localize_script(
			'klinik-portal',
			'klinikPortal',
			array(
				'slots' => esc_url_raw( rest_url( 'klinik/v1/slots' ) ),
				'queue' => esc_url_raw( rest_url( 'klinik/v1/queue' ) ),
			)
		);
	}

	public static function route() {
		$key = self::key();
		if ( ! $key ) {
			return;
		}
		nocache_headers();
		show_admin_bar( false );
		if ( ! defined( 'DONOTCACHEPAGE' ) ) {
			define( 'DONOTCACHEPAGE', true );
		}
		$user = wp_get_current_user();

		if ( in_array( $key, array( 'masuk', 'daftar' ), true ) ) {
			if ( $user->exists() ) {
				wp_safe_redirect( self::home_for( $user ) );
				exit;
			}
			// phpcs:ignore WordPress.Security.NonceVerification
			if ( isset( $_POST['klinik_auth'] ) ) {
				'masuk' === $key ? self::do_login() : self::do_signup();
			}
			return;
		}
		if ( in_array( $key, array( 'antrean', 'akses', 'klinik', 'register', 'status' ), true ) ) {
			return;
		}
		if ( ! $user->exists() ) {
			wp_safe_redirect( klinik_page_url( 'masuk' ) );
			exit;
		}
		if ( 'staff' === $key ) {
			if ( ! current_user_can( 'klinik_access' ) ) {
				wp_safe_redirect( self::home_for( $user ) );
				exit;
			}
			Klinik_Admin::$portal = true;
			$def                  = Klinik_Admin::page_def( Klinik_Admin::current_page() );
			if ( ! $def || ! current_user_can( $def[1] ) ) {
				wp_die( 'Anda tidak memiliki izin untuk halaman ini.', 403 );
			}
			Klinik_Admin::dispatch();
			return;
		}
		if ( ! current_user_can( 'klinik_patient' ) ) {
			wp_safe_redirect( self::home_for( $user ) );
			exit;
		}
		// phpcs:ignore WordPress.Security.NonceVerification
		if ( isset( $_POST['klinik_patient_do'] ) ) {
			self::patient_action();
		}
	}

	private static function post( $key ) {
		return isset( $_POST[ $key ] ) ? sanitize_text_field( wp_unslash( $_POST[ $key ] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	}

	private static function nonce_ok( $action ) {
		$nonce = isset( $_POST['klinik_nonce'] ) ? sanitize_key( $_POST['klinik_nonce'] ) : '';
		return (bool) wp_verify_nonce( $nonce, $action );
	}

	private static function do_login() {
		if ( ! self::nonce_ok( 'klinik_masuk' ) ) {
			self::$error = 'Halaman sudah terlalu lama dibuka. Muat ulang, lalu coba lagi.';
			return;
		}
		if ( klinik_rate_limited( 'login', 10, 15 * MINUTE_IN_SECONDS ) ) {
			self::$error = 'Terlalu banyak percobaan. Coba lagi beberapa menit lagi.';
			return;
		}
		$user = wp_signon(
			array(
				'user_login'    => self::post( 'login' ),
				'user_password' => isset( $_POST['password'] ) ? wp_unslash( $_POST['password'] ) : '', // phpcs:ignore WordPress.Security
				'remember'      => ! empty( $_POST['remember'] ), // phpcs:ignore WordPress.Security.NonceVerification
			),
			is_ssl()
		);
		if ( is_wp_error( $user ) ) {
			self::$error = 'Email atau kata sandi salah.';
			return;
		}
		// Satu formulir untuk semua akun: tujuan dan klinik dipilih dari akun itu sendiri.
		$mine   = Klinik_Clinics::user_ids( $user->ID );
		$clinic = self::clinic_from_request();
		if ( $clinic && in_array( $clinic['id'], $mine, true ) ) {
			update_user_meta( $user->ID, 'klinik_active_clinic', $clinic['id'] );
		} elseif ( $mine && ! in_array( (int) get_user_meta( $user->ID, 'klinik_active_clinic', true ), $mine, true ) ) {
			update_user_meta( $user->ID, 'klinik_active_clinic', $mine[0] );
		}
		$home = self::home_for( $user );
		wp_safe_redirect( admin_url() === $home ? $home : add_query_arg( 'masuk', '1', $home ) );
		exit;
	}

	/** Akun baru tidak melihat data apa pun sampai dihubungkan dengan kode dari klinik. */
	private static function do_signup() {
		if ( ! self::nonce_ok( 'klinik_daftar' ) ) {
			self::$error = 'Halaman sudah terlalu lama dibuka. Muat ulang, lalu coba lagi.';
			return;
		}
		if ( ! empty( $_POST['klinik_url'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			wp_safe_redirect( klinik_page_url( 'masuk' ) );
			exit;
		}
		$name     = self::post( 'full_name' );
		$email    = sanitize_email( self::post( 'email' ) );
		$password = isset( $_POST['password'] ) ? wp_unslash( $_POST['password'] ) : ''; // phpcs:ignore WordPress.Security
		if ( '' === $name || ! is_email( $email ) ) {
			self::$error = 'Isi nama dan email yang valid.';
		} elseif ( strlen( $password ) < 10 ) {
			self::$error = 'Kata sandi minimal 10 karakter.';
		} elseif ( empty( $_POST['consent'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			self::$error = 'Persetujuan diperlukan untuk membuat akun.';
		} elseif ( email_exists( $email ) ) {
			self::$error = 'Email ini sudah terdaftar. Silakan masuk atau atur ulang kata sandi.';
		} elseif ( klinik_rate_limited( 'signup', 10, HOUR_IN_SECONDS ) ) {
			self::$error = 'Terlalu banyak pendaftaran dari jaringan ini. Coba lagi nanti.';
		}
		if ( self::$error ) {
			return;
		}
		$id = wp_insert_user(
			array(
				'user_login'   => $email,
				'user_email'   => $email,
				'user_pass'    => $password,
				'display_name' => $name,
				'first_name'   => $name,
				'role'         => 'klinik_pasien',
			)
		);
		if ( is_wp_error( $id ) ) {
			self::$error = 'Akun gagal dibuat. Silakan coba lagi.';
			return;
		}
		update_user_meta( $id, 'klinik_consent_at', klinik_now() );
		update_user_meta( $id, 'klinik_consent_version', klinik_consent_version() );
		wp_set_current_user( $id );
		wp_set_auth_cookie( $id, false, is_ssl() );
		wp_safe_redirect( klinik_page_url( 'pasien' ) );
		exit;
	}

	/** @return int[] */
	public static function patients_of( $user_id ) {
		return array_values( array_unique( array_map( 'intval', (array) get_user_meta( $user_id, 'klinik_patient_id' ) ) ) );
	}

	public static function accounts_of( $patient_id ) {
		return get_users( array( 'meta_key' => 'klinik_patient_id', 'meta_value' => (string) $patient_id ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
	}

	public static function issue_link_code( $patient_id ) {
		global $wpdb;
		$code = Klinik_Visits::generate_code();
		$wpdb->update(
			klinik_table( 'patients' ),
			array(
				'link_hash'    => Klinik_Crypto::blind_index( 'link|' . $code ),
				'link_expires' => wp_date( 'Y-m-d H:i:s', time() + 7 * DAY_IN_SECONDS ),
			),
			array( 'id' => $patient_id )
		);
		// Salinan terenkripsi agar staf bisa melihat kode yang sama lagi sampai dipakai atau kedaluwarsa.
		set_transient( 'klinik_link_' . (int) $patient_id, Klinik_Crypto::encrypt( $code, 'link_code:' . (int) $patient_id ), 7 * DAY_IN_SECONDS );
		return $code;
	}

	/**
	 * Kode akun yang masih berlaku untuk pasien ini.
	 *
	 * @return array{code:string,expires:string}|null
	 */
	public static function active_link_code( array $patient ) {
		$pid    = (int) $patient['id'];
		$stored = get_transient( 'klinik_link_' . $pid );
		if ( ! $stored || empty( $patient['link_hash'] ) || empty( $patient['link_expires'] ) || $patient['link_expires'] <= klinik_now() ) {
			return null;
		}
		try {
			$code = Klinik_Crypto::decrypt( $stored, 'link_code:' . $pid );
		} catch ( RuntimeException $e ) {
			return null;
		}
		if ( ! hash_equals( (string) $patient['link_hash'], Klinik_Crypto::blind_index( 'link|' . $code ) ) ) {
			return null;
		}
		return array( 'code' => $code, 'expires' => $patient['link_expires'] );
	}

	private static function patient_action() {
		$uid    = get_current_user_id();
		$action = self::post( 'klinik_patient_do' );
		if ( ! self::nonce_ok( 'klinik_pasien_' . $action ) ) {
			self::$error = 'Halaman sudah terlalu lama dibuka. Muat ulang, lalu coba lagi.';
			return;
		}
		if ( ! Klinik_Crypto::ready() ) {
			self::$error = 'Layanan sedang tidak tersedia. Silakan hubungi klinik.';
			return;
		}
		if ( 'link' === $action ) {
			self::link_account( $uid );
		} elseif ( 'book' === $action ) {
			self::book( $uid );
		} elseif ( 'cancel' === $action ) {
			self::cancel( $uid );
		}
	}

	private static function link_account( $uid ) {
		global $wpdb;
		if ( klinik_rate_limited( 'link|' . $uid, 8, 15 * MINUTE_IN_SECONDS ) ) {
			self::$error = 'Terlalu banyak percobaan. Coba lagi beberapa menit lagi.';
			return;
		}
		$table = klinik_table( 'patients' );
		$code  = strtoupper( trim( self::post( 'code' ) ) );
		$id    = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM $table WHERE link_hash = %s AND link_expires > %s LIMIT 1", Klinik_Crypto::blind_index( 'link|' . $code ), klinik_now() ) ); // phpcs:ignore WordPress.DB
		if ( ! $id ) {
			self::$error = 'Kode tidak valid atau sudah kedaluwarsa. Minta kode baru di klinik.';
			return;
		}
		$wpdb->update( $table, array( 'link_hash' => '', 'link_expires' => null ), array( 'id' => $id ) );
		delete_transient( 'klinik_link_' . $id );
		if ( ! in_array( $id, self::patients_of( $uid ), true ) ) {
			add_user_meta( $uid, 'klinik_patient_id', $id );
		}
		$patient = Klinik_Patients::get( $id );
		Klinik_Clinics::set_context( $patient['clinic_id'] );
		Klinik_Audit::log( 'link_account', $id );
		wp_safe_redirect( add_query_arg( 'info', 'terhubung', klinik_page_url( 'pasien' ) ) );
		exit;
	}

	private static function book( $uid ) {
		$patient_id = absint( self::post( 'patient_id' ) );
		if ( ! in_array( $patient_id, self::patients_of( $uid ), true ) ) {
			wp_die( 'Berkas ini bukan milik akun Anda.', 403 );
		}
		$patient = Klinik_Patients::get( $patient_id );
		Klinik_Clinics::set_context( $patient['clinic_id'] );
		$date    = self::post( 'visit_date' );
		$time    = self::post( 'visit_time' );
		$service = self::post( 'service' );
		$problem = Klinik_Visits::validate_booking( $date, $time );
		if ( ! $problem && ! in_array( $service, wp_list_pluck( Klinik_Settings::services(), 'name' ), true ) ) {
			$problem = 'Pilih layanan.';
		}
		if ( $problem ) {
			self::$error = $problem;
			return;
		}
		$visit = Klinik_Visits::create(
			array(
				'patient_id' => $patient_id,
				'service'    => $service,
				'visit_date' => $date,
				'visit_time' => $time,
				'complaint'  => isset( $_POST['complaint'] ) ? sanitize_textarea_field( wp_unslash( $_POST['complaint'] ) ) : '', // phpcs:ignore WordPress.Security.NonceVerification
				'status'     => 'pending',
				'source'     => 'online',
			)
		);
		if ( ! $visit ) {
			self::$error = 'Pendaftaran gagal disimpan. Silakan coba lagi.';
			return;
		}
		Klinik_Followups::link_open( $patient_id, $visit );
		Klinik_Audit::log( 'patient_booking', $patient_id, $visit );
		wp_safe_redirect( add_query_arg( 'info', 'terdaftar', klinik_page_url( 'pasien' ) ) );
		exit;
	}

	private static function cancel( $uid ) {
		$visit = Klinik_Visits::get( absint( self::post( 'visit_id' ) ) );
		if ( ! $visit || ! in_array( (int) $visit['patient_id'], self::patients_of( $uid ), true ) ) {
			wp_die( 'Kunjungan ini bukan milik akun Anda.', 403 );
		}
		if ( ! in_array( $visit['status'], array( 'pending', 'confirmed' ), true ) ) {
			self::$error = 'Kunjungan ini tidak bisa dibatalkan lagi. Silakan hubungi klinik.';
			return;
		}
		Klinik_Clinics::set_context( $visit['clinic_id'] );
		Klinik_Visits::set_status( $visit['id'], 'cancelled' );
		Klinik_Followups::release_visit( $visit['id'] );
		Klinik_Audit::log( 'patient_cancel', $visit['patient_id'], $visit['id'] );
		wp_safe_redirect( add_query_arg( 'info', 'batal', klinik_page_url( 'pasien' ) ) );
		exit;
	}

	/**
	 * URL khusus: domain/nama-klinik dan domain/nama-klinik/masuk-pendek.
	 * Tanpa aturan rewrite, jadi klinik baru langsung aktif. Halaman situs tetap diutamakan.
	 */
	public static function clinic_url( $wp ) {
		$path  = trim( (string) $wp->request, '/' );
		$parts = '' === $path ? array() : explode( '/', $path );
		if ( ! $parts || count( $parts ) > 2 || is_admin() ) {
			return;
		}
		$clinic = Klinik_Clinics::by_slug( $parts[0] );
		if ( ! $clinic || get_page_by_path( $path ) ) {
			return;
		}
		if ( 1 === count( $parts ) ) {
			$wp->query_vars = array( 'klinik_home' => $clinic['slug'] );
			return;
		}
		if ( 'akses' === $parts[1] ) {
			wp_safe_redirect( klinik_page_url( 'akses', $clinic['slug'] ) );
			exit;
		}
		if ( in_array( $parts[1], self::OLD_LOGIN, true ) ) {
			$parts[1] = 'masuk';
		}
		if ( isset( self::SHORT[ $parts[1] ] ) ) {
			foreach ( self::clinic_targets( $clinic['slug'] ) as $key => $url ) {
				if ( $key === $parts[1] ) {
					wp_safe_redirect( $url );
					exit;
				}
			}
		}
	}

	public static function clinic_home_url( $slug ) {
		return get_option( 'permalink_structure' ) ? home_url( user_trailingslashit( $slug ) ) : add_query_arg( 'klinik_home', $slug, home_url( '/' ) );
	}

	private static function clinic_targets( $slug ) {
		return array(
			'masuk'     => self::login_url( $slug ),
			'akun'      => self::general( klinik_page_url( 'daftar', $slug ), $slug ),
			'daftar'    => klinik_page_url( 'register', $slug ),
			'cek'       => klinik_page_url( 'status', $slug ),
			'antrean'   => klinik_page_url( 'antrean', $slug ),
		);
	}

	/** Kalimat status buka hari ini. */
	public static function open_status( $clinic_id ) {
		$hours = Klinik_Settings::hours_for( klinik_today(), $clinic_id );
		if ( ! $hours ) {
			return 'Tutup hari ini';
		}
		$now = wp_date( 'H:i' );
		$dot = static function ( $t ) {
			return str_replace( ':', '.', $t );
		};
		if ( $now < $hours['open'] ) {
			return 'Buka pukul ' . $dot( $hours['open'] );
		}
		if ( ! empty( $hours['break_start'] ) && ! empty( $hours['break_end'] ) && $now >= $hours['break_start'] && $now < $hours['break_end'] ) {
			return 'Istirahat, buka lagi ' . $dot( $hours['break_end'] );
		}
		return $now < $hours['close'] ? 'Buka sampai ' . $dot( $hours['close'] ) : 'Sudah tutup hari ini';
	}

	/** Ikon layanan dipilih dari kata kuncinya, agar daftar tidak seragam. */
	public static function service_icon( $name, $index = 0 ) {
		$map  = array(
			'gigi'       => 'tooth',
			'imunisasi'  => 'syringe',
			'vaksin'     => 'syringe',
			'suntik'     => 'syringe',
			'ibu'        => 'baby',
			'anak'       => 'baby',
			'hamil'      => 'baby',
			'kb'         => 'baby',
			'kronis'     => 'activity',
			'hipertensi' => 'activity',
			'diabetes'   => 'activity',
			'jantung'    => 'activity',
			'surat'      => 'file',
			'keterangan' => 'file',
			'medical'    => 'file',
			'tindakan'   => 'bandage',
			'luka'       => 'bandage',
			'jahit'      => 'bandage',
			'lab'        => 'flask',
			'darah'      => 'flask',
			'gizi'       => 'apple',
			'diet'       => 'apple',
			'obat'       => 'pill',
			'apotek'     => 'pill',
			'farmasi'    => 'pill',
			'mata'       => 'eye',
			'konsultasi' => 'chat',
			'komplementer' => 'heart',
			'terapi'     => 'heart',
			'therapy'    => 'heart',
			'holistik'   => 'heart',
			'umum'       => 'stethoscope',
			'periksa'    => 'stethoscope',
		);
		$name = strtolower( $name );
		foreach ( $map as $word => $icon ) {
			if ( false !== strpos( $name, $word ) ) {
				return $icon;
			}
		}
		$rotate = array( 'heart', 'stethoscope', 'pill', 'activity', 'flask', 'chat' );
		return $rotate[ $index % count( $rotate ) ];
	}

	public static function clinic_from_request() {
		$home = (string) get_query_var( 'klinik_home' );
		if ( $home ) {
			return Klinik_Clinics::by_slug( $home );
		}
		$slug = isset( $_GET['klinik'] ) ? sanitize_title( wp_unslash( $_GET['klinik'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		// Halaman masuk, akses, dan tautan umum (?umum=1) tidak ikut satu klinik, walau hanya ada satu.
		if ( ! $slug && ( isset( $_GET['umum'] ) || in_array( self::key(), array( 'akses', 'masuk' ), true ) ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			return null;
		}
		if ( $slug ) {
			$found = Klinik_Clinics::by_slug( $slug );
			if ( $found ) {
				return $found;
			}
		}
		$active = Klinik_Clinics::all( true );
		return 1 === count( $active ) ? reset( $active ) : null;
	}

	/** Identitas tampilan: klinik bila ada, selain itu organisasi. */
	public static function brand( $clinic_id = 0 ) {
		$g    = Klinik_Settings::globals();
		$logo = $g['org_logo'];
		if ( ! $logo && has_custom_logo() ) {
			$logo = (string) wp_get_attachment_image_url( (int) get_theme_mod( 'custom_logo' ), 'medium' );
		}
		$b   = array(
			'id'          => 0,
			'slug'        => '',
			'name'        => $g['org_name'] ?: get_bloginfo( 'name' ),
			'tagline'     => get_bloginfo( 'description' ),
			'logo'        => $logo,
			'accent'      => $g['org_accent'],
			'title'       => '',
			'text'        => '',
			'bg'          => '',
			'footer'      => '',
			'white_label' => (bool) $g['white_label'],
		);
		$row = $clinic_id ? Klinik_Clinics::get( $clinic_id ) : null;
		if ( $row ) {
			$s = Klinik_Settings::all( $row['id'] );
			$b = array_merge(
				$b,
				array(
					'id'      => $row['id'],
					'slug'    => $row['slug'],
					'name'    => $row['name'],
					'tagline' => $s['tagline'] ?: '',
					'logo'    => $s['logo_url'] ?: $logo,
					'accent'  => $s['accent'] ?: $g['org_accent'],
					'title'   => $s['login_title'],
					'text'    => $s['login_text'],
					'bg'      => $s['login_bg'],
					'footer'  => $s['footer_text'],
				)
			);
		}
		$b['title'] = $b['title'] ?: $b['name'];
		$b['on']    = klinik_on_color( $b['accent'] );
		/** Tema boleh mengisi identitas organisasi (misalnya logo dan warna Kliniku). */
		$b       = (array) apply_filters( 'klinik_brand', $b );
		$b['on'] = klinik_on_color( $b['accent'] );
		return $b;
	}

	/** Klinik yang menentukan tampilan halaman aplikasi yang sedang dibuka. */
	public static function current_brand() {
		static $brand = null;
		if ( null === $brand ) {
			global $wpdb;
			$key = self::key();
			$id  = 0;
			if ( 'staff' === $key ) {
				$id = Klinik_Clinics::ctx();
			} elseif ( 'pasien' === $key ) {
				$ids = self::patients_of( get_current_user_id() );
				$id  = $ids ? (int) $wpdb->get_var( $wpdb->prepare( 'SELECT clinic_id FROM ' . klinik_table( 'patients' ) . ' WHERE id = %d', $ids[0] ) ) : 0;
			}
			if ( ! $id ) {
				$clinic = self::clinic_from_request();
				$id     = $clinic ? $clinic['id'] : 0;
			}
			$brand = self::brand( $id );
		}
		return $brand;
	}

	public static function brand_wp_login() {
		$b   = self::brand();
		$css = '';
		if ( $b['logo'] ) {
			$css .= '#login h1 a{background-image:url(' . esc_url( $b['logo'] ) . ');background-size:contain;background-position:center;width:240px;height:90px}';
		}
		$css .= '.wp-core-ui .button-primary{background:' . esc_attr( $b['accent'] ) . ';border-color:' . esc_attr( $b['accent'] ) . ';color:' . esc_attr( $b['on'] ) . '}#login a{color:' . esc_attr( $b['accent'] ) . '}';
		wp_add_inline_style( 'login', $css );
	}

	/**
	 * Satu halaman masuk untuk semua akun. Parameter peran lama diabaikan; tujuan
	 * setelah masuk ditentukan oleh akun, bukan oleh tautan yang dipakai.
	 */
	public static function login_url( $slug = '', $role = '' ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter
		return klinik_page_url( 'masuk', $slug );
	}

	/** Nama peran yang dibaca orang. */
	public static function role_label( WP_User $user ) {
		foreach ( Klinik_Users::STAFF as $role => $def ) {
			if ( in_array( $role, (array) $user->roles, true ) ) {
				return $def[1];
			}
		}
		if ( user_can( $user, 'manage_options' ) ) {
			return 'Administrator';
		}
		return user_can( $user, 'klinik_patient' ) ? 'Pasien' : 'Pengguna';
	}

	/** Sapaan sesudah masuk: menegaskan akun dan klinik yang terbuka. */
	public static function welcome_html( array $brand ) {
		if ( empty( $_GET['masuk'] ) || ! is_user_logged_in() ) { // phpcs:ignore WordPress.Security.NonceVerification
			return '';
		}
		$user  = wp_get_current_user();
		$where = $brand['id'] ? $brand['name'] : '';
		return '<div class="k-welcome" role="status">' . self::icon( 'check' ) . '<span>Masuk sebagai <strong>' . esc_html( self::role_label( $user ) ) . '</strong>' . ( $where ? ' di <strong>' . esc_html( $where ) . '</strong>' : '' ) . '. Halaman ini disesuaikan dengan akun Anda.</span></div>';
	}

	/** Tautan masuk atau daftar akun bertampilan organisasi, bukan klinik tertentu. */
	private static function general( $url, $slug ) {
		return $slug ? $url : add_query_arg( 'umum', '1', $url );
	}

	public static function clinic_links( $slug = '' ) {
		$labels = array(
			'masuk'     => array( 'Masuk akun', 'lock' ),
			'akun'      => array( 'Buat akun pasien', 'user-plus' ),
			'daftar'    => array( 'Daftar kunjungan', 'calendar' ),
			'cek'       => array( 'Cek kunjungan', 'ticket' ),
			'antrean'   => array( 'Layar antrean', 'clock' ),
		);
		$pretty = $slug && get_option( 'permalink_structure' );
		$links  = array();
		foreach ( self::clinic_targets( $slug ) as $key => $url ) {
			$links[] = array(
				'key'   => $key,
				'label' => $labels[ $key ][0],
				'icon'  => $labels[ $key ][1],
				'url'   => $pretty ? home_url( user_trailingslashit( $slug . '/' . self::SHORT[ $key ] ) ) : $url,
			);
		}
		return $links;
	}

	public static function shortcode_links( $atts = array() ) {
		$atts = shortcode_atts( array( 'klinik' => '' ), $atts );
		wp_enqueue_style( 'klinik-links', KLINIK_URL . 'assets/links.css', array(), KLINIK_VERSION );
		return self::links_html( sanitize_title( $atts['klinik'] ) );
	}

	/** Kartu tautan pada halaman akses. */
	private static function card( $url, $icon, $label, $hint, $class = '', $blank = false ) {
		return sprintf(
			'<a class="ka-card %5$s" href="%1$s"%6$s><span class="ka-icon">%2$s</span><span class="ka-text"><strong>%3$s</strong><small>%4$s</small></span><span class="ka-go" aria-hidden="true">→</span></a>',
			esc_url( $url ),
			self::icon( $icon ),
			esc_html( $label ),
			esc_html( $hint ),
			esc_attr( $class ),
			$blank ? ' target="_blank" rel="noopener"' : ''
		);
	}

	/** Kartu pertama: masuk bila belum, atau langsung ke halaman akun bila sudah. */
	private static function login_card( $slug ) {
		if ( ! is_user_logged_in() ) {
			return self::card( self::login_url( $slug ), 'lock', 'Masuk', 'Satu pintu untuk pasien, dokter, perawat, resepsionis, dan pengelola. Halaman terbuka sesuai akun Anda.', 'is-main' );
		}
		$user = wp_get_current_user();
		return self::card( self::home_for( $user ), 'home', 'Buka halaman saya', 'Anda masuk sebagai ' . self::role_label( $user ) . ' · ' . $user->display_name, 'is-main' );
	}

	/**
	 * Akses umum untuk administrator website. Pasien dan staf memakai halaman
	 * kliniknya, tetapi formulir masuk tetap sama dan mengenali akun siapa pun.
	 */
	private static function admin_html() {
		$admin = current_user_can( 'klinik_manage_clinics' ) || current_user_can( 'manage_options' );
		$out   = '<div class="klinik-akses">';
		if ( ! $admin ) {
			$out .= '<div class="ka-lead-grid">' . self::login_card( '' ) . '</div>';
			$out .= '<p class="ka-note">Ingin berobat? Buka halaman klinik Anda untuk daftar kunjungan dan melihat antrean.</p>';
			return $out . '</div>';
		}
		$portal = klinik_page_url( 'staff' );
		$out   .= '<section><h2>Kelola website</h2><div class="ka-grid">';
		$out   .= self::card( $portal, 'home', 'Dasbor klinik', 'Antrean, pasien, dan laporan', 'is-main' );
		$out   .= self::card( add_query_arg( 'hal', 'klinik-daftar', $portal ), 'building', 'Daftar klinik', 'Logo, alamat, dan tautan tiap klinik' );
		$out   .= self::card( add_query_arg( 'hal', 'klinik-pengguna', $portal ), 'users', 'Pengguna', 'Pengelola, staf, dokter, dan pasien' );
		if ( current_user_can( 'manage_options' ) ) {
			$out .= self::card( admin_url(), 'gear', 'Dasbor WordPress', 'Plugin, tema, dan pengaturan situs' );
		}
		$out .= '</div></section>';

		$active = Klinik_Clinics::all( true );
		if ( $active ) {
			$out .= '<section><h2>Halaman tiap klinik</h2><div class="ka-clinics">';
			foreach ( $active as $clinic ) {
				$b    = self::brand( $clinic['id'] );
				$home = self::clinic_home_url( $clinic['slug'] );
				$out .= '<article class="ka-clinic" style="--ka-accent:' . esc_attr( $b['accent'] ) . '"><header>' . ( $b['logo'] ? '<img src="' . esc_url( $b['logo'] ) . '" alt="">' : '' ) . '<a class="ka-home" href="' . esc_url( $home ) . '">' . esc_html( $b['name'] ) . '</a></header><p><a href="' . esc_url( $home ) . '">Halaman klinik</a><a href="' . esc_url( klinik_page_url( 'akses', $clinic['slug'] ) ) . '">Akses klinik</a></p></article>';
			}
			$out .= '</div></section>';
		}
		return $out . '</div>';
	}

	public static function links_html( $slug = '' ) {
		if ( ! $slug ) {
			return self::admin_html();
		}
		$l = array();
		foreach ( self::clinic_links( $slug ) as $link ) {
			$l[ $link['key'] ] = $link['url'];
		}
		$out  = '<div class="klinik-akses">';
		$out .= '<div class="ka-lead-grid">';
		$out .= self::login_card( $slug );
		$out .= self::card( $l['daftar'], 'calendar', 'Daftar kunjungan', 'Pilih jadwal berobat. Tidak perlu akun.', 'is-alt' );
		$out .= '</div>';
		$out .= '<section><h2>Lainnya</h2><div class="ka-grid">';
		$out .= self::card( $l['cek'], 'ticket', 'Cek kunjungan', 'Dengan kode pendaftaran' );
		if ( ! is_user_logged_in() ) {
			$out .= self::card( $l['akun'], 'user-plus', 'Buat akun pasien', 'Untuk melihat jadwal dan riwayat' );
		}
		$out .= self::card( $l['antrean'], 'clock', 'Layar antrean', 'Untuk TV ruang tunggu, buka di jendela baru', '', true );
		$out .= '</div></section>';
		return $out . '</div>';
	}

	/** Teks kecil di kaki halaman. White label menghapus nama produk. */
	public static function credit( array $brand ) {
		$parts = array_filter( array( $brand['footer'], $brand['white_label'] ? '' : 'Didukung Kliniku' ) );
		return implode( ' · ', $parts );
	}

	public static function icon( $name ) {
		$paths = array(
			'clock'       => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
			'calendar'    => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/>',
			'user'        => '<circle cx="12" cy="8" r="4"/><path d="M4 21c1-4 4-6 8-6s7 2 8 6"/>',
			'user-plus'   => '<circle cx="10" cy="8" r="4"/><path d="M2 21c1-4 4-6 8-6 2 0 4 .5 5.500 1.500M19 15v6M16 18h6"/>',
			'users'       => '<circle cx="9" cy="8" r="4"/><path d="M2 21c.8-4 3.500-6 7-6s6.200 2 7 6M16 4.500a4 4 0 0 1 0 7M18 15c2 .8 3.400 2.800 4 6"/>',
			'ticket'      => '<path d="M3 8a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v2a2 2 0 0 0 0 4v2a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-2a2 2 0 0 0 0-4z"/><path d="M14 6v12" stroke-dasharray="2 3"/>',
			'stethoscope' => '<path d="M6 3H4v6a5 5 0 0 0 10 0V3h-2"/><path d="M9 14v2a5 5 0 0 0 10 0v-2"/><circle cx="19" cy="11.500" r="2.500"/>',
			'building'    => '<rect x="4" y="3" width="16" height="18" rx="1"/><path d="M12 7v5M9.500 9.500h5M9 21v-4h6v4"/>',
			'check'       => '<circle cx="12" cy="12" r="9"/><path d="m8 12 3 3 5-6"/>',
			'volume'      => '<path d="M4 9v6h4l5 4V5L8 9z"/><path d="M16.500 9a4 4 0 0 1 0 6M19 6.500a8 8 0 0 1 0 11"/>',
			'volume-off'  => '<path d="M4 9v6h4l5 4V5L8 9z"/><path d="m17 9.500 5 5M22 9.500l-5 5"/>',
			'expand'      => '<path d="M4 9V4h5M20 9V4h-5M4 15v5h5M20 15v5h-5"/>',
			'compress'    => '<path d="M9 4v5H4M15 4v5h5M9 20v-5H4M15 20v-5h5"/>',
			'megaphone'   => '<path d="M4 10v4l14 5V5zM8 15v4h3v-3"/>',
			'eye'         => '<path d="M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>',
			'home'        => '<path d="m3 11 9-8 9 8"/><path d="M5 10v10h14V10"/><path d="M10 20v-6h4v6"/>',
			'chart'       => '<path d="M4 20V4"/><path d="M4 20h16"/><path d="M8 16v-5M12 16V8M16 16v-3"/>',
			'gear'        => '<circle cx="12" cy="12" r="3"/><path d="M12 2v3M12 19v3M2 12h3M19 12h3M4.900 4.900 7 7M17 17l2.100 2.100M4.900 19.100 7 17M17 7l2.100-2.100"/>',
			'logout'      => '<path d="M10 4H5v16h5"/><path d="m15 8 4 4-4 4M19 12H9"/>',
			'link'        => '<path d="M10 14a4 4 0 0 0 5.700 0l3-3a4 4 0 0 0-5.700-5.700l-1 1"/><path d="M14 10a4 4 0 0 0-5.700 0l-3 3A4 4 0 0 0 11 18.700l1-1"/>',
			'copy'        => '<rect x="9" y="9" width="11" height="11" rx="2"/><path d="M5 15V5a1 1 0 0 1 1-1h10"/>',
			'lock'        => '<rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/>',
			'grid'        => '<rect x="4" y="4" width="7" height="7" rx="1"/><rect x="13" y="4" width="7" height="7" rx="1"/><rect x="4" y="13" width="7" height="7" rx="1"/><rect x="13" y="13" width="7" height="7" rx="1"/>',
			'list'        => '<path d="M8 6h13M8 12h13M8 18h13"/><path d="M3.500 6h.01M3.500 12h.01M3.500 18h.01"/>',
			'phone'       => '<path d="M5 3h4l2 5-3 2a12 12 0 0 0 6 6l2-3 5 2v4a2 2 0 0 1-2 2A17 17 0 0 1 3 5a2 2 0 0 1 2-2z"/>',
			'chat'        => '<path d="M21 12a8.500 8.500 0 0 1-12.500 7.500L3 21l1.500-5.500A8.500 8.500 0 1 1 21 12z"/>',
			'syringe'     => '<path d="m18 2 4 4M17 7l3-3M19 9 9 19l-4 1 1-4L16 6zM14 8l2 2M11 11l2 2"/>',
			'baby'        => '<circle cx="12" cy="7" r="4"/><path d="M10.500 6.500h.01M13.500 6.500h.01M10.500 8.500a2 2 0 0 0 3 0"/><path d="M6 21v-2a6 6 0 0 1 12 0v2"/>',
			'tooth'       => '<path d="M7 3c-2.200 0-4 1.800-4 4.500 0 3 1.500 4.500 2 7.500.500 3 1 6 2.500 6s1.500-4 2.500-6c.500-1 1.500-1 2 0 1 2 1 6 2.500 6s2-3 2.500-6c.500-3 2-4.500 2-7.500C21 4.800 19.200 3 17 3c-2 0-3 1-5 1S9 3 7 3z"/>',
			'activity'    => '<path d="M3 12h4l2-6 4 12 2-6h6"/>',
			'file'        => '<path d="M14 3H6a1 1 0 0 0-1 1v16a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1V8z"/><path d="M14 3v5h5M9 13h6M9 17h4"/>',
			'bandage'     => '<rect x="2.500" y="8" width="19" height="8" rx="4" transform="rotate(-45 12 12)"/><path d="M10.500 10.500h.01M13.500 13.500h.01M10.500 13.500h.01M13.500 10.500h.01"/>',
			'flask'       => '<path d="M9 3h6M10 3v6L4.500 18.500A1.500 1.500 0 0 0 5.800 21h12.400a1.500 1.500 0 0 0 1.300-2.500L14 9V3"/><path d="M7 15h10"/>',
			'apple'       => '<path d="M12 7c-1.500-1.500-6-1.500-7 2.500S6 19 9 20c1.500.500 2-.500 3-.500s1.500 1 3 .500c3-1 5-6.500 4-10.500S13.500 5.500 12 7z"/><path d="M12 7c0-2 1-4 3-4"/>',
			'pill'        => '<rect x="3" y="8.500" width="18" height="7" rx="3.500" transform="rotate(-45 12 12)"/><path d="m9.500 9.500 5 5"/>',
			'chevron-left'  => '<path d="m15 18-6-6 6-6"/>',
			'chevron-right' => '<path d="m9 18 6-6-6-6"/>',
			'heart'       => '<path d="M12 20s-8-5-8-11a4.500 4.500 0 0 1 8-2.800A4.500 4.500 0 0 1 20 9c0 6-8 11-8 11z"/>',
			'pin'         => '<path d="M12 21s7-6.500 7-12a7 7 0 0 0-14 0c0 5.500 7 12 7 12z"/><circle cx="12" cy="9" r="2.500"/>',
		);
		return '<svg class="k-icon" viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ( $paths[ $name ] ?? '' ) . '</svg>';
	}

	/** Keadaan antrean hari ini. Publik, jadi hanya nomor dan layanan: tanpa nama pasien. */
	public static function queue_state( $clinic_id ) {
		global $wpdb;
		$rows  = $wpdb->get_results( $wpdb->prepare( 'SELECT queue_no, status, service FROM ' . klinik_table( 'visits' ) . " WHERE clinic_id = %d AND visit_date = %s AND status IN ('confirmed','in_progress','done') ORDER BY queue_no", $clinic_id, klinik_today() ) ); // phpcs:ignore WordPress.DB
		$hours = Klinik_Settings::hours_for( klinik_today(), $clinic_id );
		$state = array(
			'now'     => array(),
			'next'    => array(),
			'waiting' => 0,
			'done'    => 0,
			'time'    => wp_date( 'H.i' ),
			'open'    => (bool) $hours,
			'ts'      => time(),
			'tz'      => (int) wp_timezone()->getOffset( new DateTimeImmutable( 'now' ) ),
			'date'    => klinik_date( klinik_today(), true ),
			'hours'   => $hours ? str_replace( ':', '.', $hours['open'] . ' – ' . $hours['close'] ) : '',
			'notice'  => $hours ? '' : ( (string) Klinik_Settings::get( 'temp_closed', $clinic_id ) ? (string) Klinik_Settings::get( 'temp_message', $clinic_id ) : '' ),
		);
		foreach ( $rows as $row ) {
			$item = array( 'no' => (int) $row->queue_no, 'service' => $row->service );
			if ( 'in_progress' === $row->status ) {
				$state['now'][] = $item;
			} elseif ( 'confirmed' === $row->status ) {
				$state['waiting']++;
				if ( count( $state['next'] ) < 6 ) {
					$state['next'][] = $item;
				}
			} else {
				$state['done']++;
			}
		}
		return $state;
	}
}
