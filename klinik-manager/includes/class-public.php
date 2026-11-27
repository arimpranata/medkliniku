<?php
defined( 'ABSPATH' ) || exit;

/** Halaman publik: pendaftaran pasien dan cek status kunjungan. */
class Klinik_Public {
	private static $errors = array();
	private static $found  = null;
	private static $looked = false;

	public static function init() {
		add_shortcode( 'klinik_pendaftaran', array( __CLASS__, 'shortcode_register' ) );
		add_shortcode( 'klinik_cek_kunjungan', array( __CLASS__, 'shortcode_status' ) );
		add_action( 'template_redirect', array( __CLASS__, 'handle_post' ) );
		add_action( 'template_redirect', array( __CLASS__, 'protect_pages' ), 5 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );
		add_filter( 'wp_robots', array( __CLASS__, 'robots' ) );
	}

	private static function on_klinik_page() {
		return is_page( array_filter( array( (int) get_option( 'klinik_page_register' ), (int) get_option( 'klinik_page_status' ) ) ) );
	}

	public static function protect_pages() {
		if ( self::on_klinik_page() ) {
			nocache_headers();
			if ( ! defined( 'DONOTCACHEPAGE' ) ) {
				define( 'DONOTCACHEPAGE', true );
			}
		}
	}

	public static function robots( $robots ) {
		if ( self::on_klinik_page() ) {
			$robots['noindex']  = true;
			$robots['nofollow'] = true;
		}
		return $robots;
	}

	public static function assets() {
		if ( ! self::on_klinik_page() ) {
			return;
		}
		wp_enqueue_style( 'klinik-public', KLINIK_URL . 'assets/public.css', array(), KLINIK_VERSION );
		wp_enqueue_script( 'klinik-public', KLINIK_URL . 'assets/public.js', array(), KLINIK_VERSION, true );
		wp_localize_script( 'klinik-public', 'klinikPublic', array( 'slots' => esc_url_raw( rest_url( 'klinik/v1/slots' ) ) ) );
	}

	public static function routes() {
		register_rest_route(
			'klinik/v1',
			'/queue',
			array(
				'methods'             => 'GET',
				'permission_callback' => '__return_true',
				'args'                => array( 'clinic' => array( 'required' => true, 'sanitize_callback' => 'absint' ) ),
				'callback'            => static function ( WP_REST_Request $req ) {
					$clinic = Klinik_Clinics::all( true )[ (int) $req['clinic'] ] ?? null;
					if ( ! $clinic ) {
						return new WP_Error( 'klinik_clinic', 'Klinik tidak ditemukan.', array( 'status' => 404 ) );
					}
					$response = rest_ensure_response( Klinik_Portal::queue_state( $clinic['id'] ) );
					$response->header( 'Cache-Control', 'no-store' );
					return $response;
				},
			)
		);
		register_rest_route(
			'klinik/v1',
			'/slots',
			array(
				'methods'             => 'GET',
				'permission_callback' => '__return_true',
				'args'                => array(
					'clinic' => array( 'required' => true, 'sanitize_callback' => 'absint' ),
					'date'   => array(
						'required'          => true,
						'validate_callback' => static function ( $v ) {
							return klinik_is_date( $v );
						},
					),
				),
				'callback'            => static function ( WP_REST_Request $req ) {
					$date   = $req['date'];
					$clinic = Klinik_Clinics::all( true )[ (int) $req['clinic'] ] ?? null;
					if ( ! $clinic ) {
						return new WP_Error( 'klinik_clinic', 'Klinik tidak ditemukan.', array( 'status' => 404 ) );
					}
					Klinik_Clinics::set_context( $clinic['id'] );
					$slots = Klinik_Visits::open_slots( $date );
					$check = $slots ? Klinik_Visits::validate_booking( $date, $slots[0] ) : '';
					if ( ! $slots ) {
						$check = Klinik_Settings::hours_for( $date ) ? 'Jadwal tanggal ini sudah penuh.' : 'Klinik tutup pada tanggal ini.';
					}
					return rest_ensure_response( array( 'times' => $check ? array() : $slots, 'message' => $check ) );
				},
			)
		);
	}

	public static function handle_post() {
		if ( empty( $_POST['klinik_public'] ) || 'register' !== $_POST['klinik_public'] ) { // phpcs:ignore WordPress.Security.NonceVerification
			return;
		}
		$nonce = isset( $_POST['klinik_nonce'] ) ? sanitize_key( $_POST['klinik_nonce'] ) : '';
		if ( ! wp_verify_nonce( $nonce, 'klinik_register' ) ) {
			self::$errors['_'] = 'Halaman sudah terlalu lama dibuka. Muat ulang halaman, lalu kirim kembali.';
			return;
		}
		if ( ! empty( $_POST['klinik_website'] ) ) { // Isian jebakan untuk bot.
			wp_safe_redirect( klinik_page_url( 'register' ) );
			exit;
		}
		if ( ! Klinik_Crypto::ready() ) {
			self::$errors['_'] = 'Pendaftaran online sedang tidak tersedia. Silakan hubungi klinik.';
			return;
		}
		self::process();
	}

	private static function field( $key ) {
		return isset( $_POST[ $key ] ) ? sanitize_textarea_field( wp_unslash( $_POST[ $key ] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	}

	/** Klinik yang sedang dilayani form: isian POST, atribut shortcode, atau ?klinik=. */
	private static function resolve_clinic( $attr = '' ) {
		$active = Klinik_Clinics::all( true );
		$posted = (int) self::field( 'clinic_id' );
		if ( $posted && isset( $active[ $posted ] ) ) {
			return $active[ $posted ];
		}
		$slug = $attr ?: ( isset( $_GET['klinik'] ) ? sanitize_title( wp_unslash( $_GET['klinik'] ) ) : '' ); // phpcs:ignore WordPress.Security.NonceVerification
		if ( $slug ) {
			$found = Klinik_Clinics::by_slug( $slug );
			if ( $found ) {
				return $found;
			}
		}
		return 1 === count( $active ) ? reset( $active ) : null;
	}

	private static function process() {
		$clinic = self::resolve_clinic();
		if ( ! $clinic ) {
			self::$errors['_'] = 'Pilih klinik terlebih dahulu.';
			return;
		}
		Klinik_Clinics::set_context( $clinic['id'] );

		$mode    = 'returning' === self::field( 'patient_mode' ) ? 'returning' : 'new';
		$date    = self::field( 'visit_date' );
		$time    = self::field( 'visit_time' );
		$service = self::field( 'service' );
		$doctor  = absint( self::field( 'doctor_id' ) );
		$errors  = array();
		$data    = array();
		$patient = 0;
		$minor   = false;

		$booking = Klinik_Visits::validate_booking( $date, $time );
		if ( $booking ) {
			$errors['visit_date'] = $booking;
		}
		if ( ! in_array( $service, wp_list_pluck( Klinik_Settings::services(), 'name' ), true ) ) {
			$errors['service'] = 'Pilih layanan.';
		}
		if ( $doctor && ! in_array( $doctor, array_map( 'intval', wp_list_pluck( klinik_doctors( true ), 'ID' ) ), true ) ) {
			$doctor = 0;
		}
		if ( empty( $_POST['consent'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			$errors['consent'] = 'Persetujuan diperlukan untuk melanjutkan.';
		}

		if ( 'returning' === $mode ) {
			if ( klinik_rate_limited( 'lookup', 8, 15 * MINUTE_IN_SECONDS ) ) {
				self::$errors['_'] = 'Terlalu banyak percobaan. Coba lagi beberapa menit lagi atau hubungi klinik.';
				return;
			}
			$identifier = trim( self::field( 'identifier' ) );
			$birth      = self::field( 'identity_birth' );
			$id         = preg_match( '/^\d{16}$/', $identifier ) ? Klinik_Patients::find_by_id_number( $identifier ) : Klinik_Patients::find_by_mrn( $identifier );
			$row        = $id ? Klinik_Patients::get( $id ) : null;
			if ( ! $row || ! $row['is_active'] || ! hash_equals( $row['birth_date'], $birth ) ) {
				$errors['identifier'] = 'Data tidak cocok. Periksa No. RM atau NIK dan tanggal lahir, atau hubungi klinik.';
			} else {
				$patient = (int) $row['id'];
				$email   = $row['email'];
			}
		} else {
			list( $data, $patient_errors ) = Klinik_Patients::clean( $_POST ); // phpcs:ignore WordPress.Security.NonceVerification
			$errors                       += $patient_errors;
			$minor = klinik_is_date( $data['birth_date'] ) && ( new DateTimeImmutable( $data['birth_date'], wp_timezone() ) )->diff( new DateTimeImmutable( 'now', wp_timezone() ) )->y < 18;
			if ( $minor && empty( $_POST['guardian_consent'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
				$errors['consent'] = 'Pasien di bawah 18 tahun: orang tua atau wali perlu menyetujui.';
			}
		}

		if ( $errors ) {
			self::$errors = $errors + array( '_' => 'Periksa kembali isian yang ditandai.' );
			return;
		}
		if ( klinik_rate_limited( 'register', 10, HOUR_IN_SECONDS ) ) {
			self::$errors['_'] = 'Terlalu banyak pendaftaran dari perangkat ini. Silakan hubungi klinik.';
			return;
		}

		$intake = '';
		if ( 'new' === $mode ) {
			$email = $data['email'];
			// NIK yang sudah ada tidak diberi tahu ke pendaftar dan datanya tidak ditimpa; staf yang mencocokkan.
			$patient = Klinik_Patients::find_by_id_number( $data['id_number'] );
			if ( $patient ) {
				$intake = sprintf( 'Periksa identitas: daftar online sebagai %s (%s), nomor identitasnya sama dengan pasien ini.', $data['full_name'], $data['phone'] );
			} else {
				$patient = Klinik_Patients::save( $data, 0, array( 'is_verified' => 0, 'consent_at' => klinik_now(), 'consent_version' => klinik_consent_version() . ( $minor ? '-w' : '' ) ) );
			}
		}

		$visit = $patient ? Klinik_Visits::create(
			array(
				'patient_id'  => $patient,
				'doctor_id'   => $doctor,
				'service'     => $service,
				'visit_date'  => $date,
				'visit_time'  => $time,
				'complaint'   => self::field( 'complaint' ),
				'status'      => 'pending',
				'source'      => 'online',
				'intake_note' => $intake,
			)
		) : 0;
		if ( ! $visit ) {
			self::$errors['_'] = 'Pendaftaran gagal disimpan. Silakan coba lagi atau hubungi klinik.';
			return;
		}

		Klinik_Audit::log( 'online_register', $patient, $visit );
		if ( 'returning' === $mode ) {
			Klinik_Followups::link_open( $patient, $visit );
		}
		$row = Klinik_Visits::get( $visit );
		if ( $email ) {
			$clinic_name = $clinic['name'];
			klinik_mail(
				$email,
				"Pendaftaran di {$clinic_name}",
				"Pendaftaran Anda kami terima dan menunggu konfirmasi klinik.\n\nKode: {$row['booking_code']}\nTanggal: " . klinik_date( $date, true ) . "\nJam: {$time}\nNomor antrean: {$row['queue_no']}\n\nCek status: " . klinik_page_url( 'status' ) . "\n\nSalam,\n{$clinic_name}"
			);
		}

		$token = wp_generate_password( 24, false );
		set_transient( 'klinik_ticket_' . $token, $row['booking_code'], 30 * MINUTE_IN_SECONDS );
		wp_safe_redirect( add_query_arg( 'tiket', $token, klinik_page_url( 'register', count( Klinik_Clinics::all( true ) ) > 1 ? $clinic['slug'] : '' ) ) );
		exit;
	}

	private static function ticket( array $visit, $intro ) {
		ob_start();
		?>
		<div class="klinik-ticket">
			<p class="klinik-ticket-intro"><?php echo esc_html( $intro ); ?></p>
			<p class="klinik-ticket-clinic"><?php echo esc_html( Klinik_Clinics::name( $visit['clinic_id'] ) ); ?></p>
			<div class="klinik-ticket-no"><span>Nomor antrean</span><strong><?php echo (int) $visit['queue_no']; ?></strong></div>
			<dl>
				<div><dt>Kode pendaftaran</dt><dd class="klinik-code"><?php echo esc_html( $visit['booking_code'] ); ?></dd></div>
				<div><dt>Tanggal</dt><dd><?php echo esc_html( klinik_date( $visit['visit_date'], true ) ); ?></dd></div>
				<div><dt>Jam</dt><dd><?php echo esc_html( $visit['visit_time'] ?: '–' ); ?></dd></div>
				<div><dt>Layanan</dt><dd><?php echo esc_html( $visit['service'] ); ?></dd></div>
				<div><dt>Dokter</dt><dd><?php echo esc_html( klinik_doctor_name( $visit['doctor_id'] ) ); ?></dd></div>
				<div><dt>Status</dt><dd><?php echo esc_html( klinik_label( 'visit', $visit['status'] ) ); ?></dd></div>
			</dl>
		</div>
		<?php
		return ob_get_clean();
	}

	public static function shortcode_register( $atts = array() ) {
		$atts = shortcode_atts( array( 'klinik' => '' ), $atts );
		$token = isset( $_GET['tiket'] ) ? sanitize_key( $_GET['tiket'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		if ( $token ) {
			$code  = get_transient( 'klinik_ticket_' . $token );
			$visit = $code ? Klinik_Visits::get_by_code( $code ) : null;
			if ( $visit ) {
				return '<div class="klinik-public">' . self::ticket( $visit, 'Pendaftaran diterima. Simpan kode ini dan tunjukkan ke petugas saat tiba. Klinik akan memeriksa data Anda.' )
					. '<p class="klinik-actions"><a class="klinik-btn" href="' . esc_url( klinik_page_url( 'status' ) ) . '">Cek status kunjungan</a></p></div>';
			}
		}
		$clinic = self::resolve_clinic( sanitize_title( $atts['klinik'] ) );
		ob_start();
		if ( ! $clinic ) {
			self::clinic_picker();
			return ob_get_clean();
		}
		Klinik_Clinics::set_context( $clinic['id'] );
		$errors   = self::$errors;
		$values   = wp_unslash( $_POST ); // phpcs:ignore WordPress.Security.NonceVerification
		$values   = is_array( $values ) ? $values : array();
		$mode     = 'returning' === ( $values['patient_mode'] ?? '' ) ? 'returning' : 'new';
		$limit    = ( new DateTimeImmutable( klinik_today(), wp_timezone() ) )->modify( '+' . (int) Klinik_Settings::get( 'booking_days' ) . ' days' )->format( 'Y-m-d' );
		include KLINIK_DIR . 'includes/register-form.php';
		return ob_get_clean();
	}

	private static function clinic_picker() {
		?>
		<div class="klinik-public">
			<?php if ( ! empty( self::$errors['_'] ) ) : ?><div class="klinik-banner" role="alert"><?php echo esc_html( self::$errors['_'] ); ?></div><?php endif; ?>
			<h2>Pilih klinik</h2>
			<ul class="klinik-picker">
				<?php foreach ( Klinik_Clinics::public_list() as $c ) : ?>
					<li>
						<a href="<?php echo esc_url( $c['url'] ); ?>">
							<strong><?php echo esc_html( $c['name'] ); ?></strong>
							<?php if ( $c['address'] ) : ?><span><?php echo esc_html( $c['address'] ); ?></span><?php endif; ?>
						</a>
					</li>
				<?php endforeach; ?>
			</ul>
		</div>
		<?php
	}

	public static function shortcode_status() {
		$code  = isset( $_POST['klinik_code'] ) ? sanitize_text_field( wp_unslash( $_POST['klinik_code'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$error = '';
		$found = null;
		if ( '' !== $code ) {
			if ( klinik_rate_limited( 'status', 15, 10 * MINUTE_IN_SECONDS ) ) {
				$error = 'Terlalu banyak percobaan. Coba lagi beberapa menit lagi.';
			} else {
				$found = Klinik_Visits::get_by_code( $code );
				$error = $found ? '' : 'Kode tidak ditemukan. Periksa kembali penulisannya.';
			}
		}
		ob_start();
		?>
		<div class="klinik-public">
			<form method="post" class="klinik-status-form">
				<div class="klinik-field <?php echo $error ? 'has-error' : ''; ?>">
					<label for="klinik-code">Kode pendaftaran</label>
					<input id="klinik-code" name="klinik_code" required maxlength="12" autocomplete="off" value="<?php echo esc_attr( $code ); ?>">
					<?php if ( $error ) : ?><p class="klinik-error"><?php echo esc_html( $error ); ?></p><?php endif; ?>
				</div>
				<button class="klinik-btn">Cek status</button>
			</form>
			<?php
			if ( $found ) {
				echo self::ticket( $found, 'Status kunjungan Anda:' ); // phpcs:ignore WordPress.Security.EscapeOutput
			}
			?>
		</div>
		<?php
		return ob_get_clean();
	}
}
