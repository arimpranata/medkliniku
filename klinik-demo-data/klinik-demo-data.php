<?php
/**
 * Plugin Name: Klinik Demo Data
 * Description: Mengisi Klinik Manager dengan klinik, staf, dan pasien fiktif untuk presentasi. Hanya untuk situs demo, jangan dipasang di situs yang berisi data pasien asli.
 * Version: 1.2.4
 * Requires Plugins: klinik-manager
 * License: GPL-2.0-or-later
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/class-kliniku-updater.php';
Kliniku_Updater::register( 'plugin', 'klinik-demo-data', plugin_basename( __FILE__ ), '1.2.4', 'Klinik Demo Data' );

class Klinik_Demo {
	const STATE = 'klinik_demo_state';

	private static $firsts = array( 'Siti', 'Bagus', 'Maya', 'Andi', 'Dewi', 'Rizky', 'Putri', 'Agus', 'Nadia', 'Hendra', 'Lestari', 'Fajar', 'Ratna', 'Dimas', 'Wulan', 'Yoga', 'Intan', 'Reza', 'Sari', 'Teguh', 'Ayu', 'Bima', 'Citra', 'Eko' );
	private static $lasts  = array( 'Rahayu', 'Pratama', 'Lestari', 'Wijaya', 'Kusuma', 'Saputra', 'Anggraini', 'Nugroho', 'Permata', 'Hidayat', 'Maharani', 'Setiawan' );

	private static $cases = array(
		array( 'J06.9', 'Infeksi saluran napas atas', 'Batuk dan pilek tiga hari', 'Faring hiperemis', 'Istirahat dan perbanyak minum', 'Paracetamol 500 mg bila demam', 'Pemeriksaan Umum' ),
		array( 'I10', 'Hipertensi esensial', 'Pusing, obat rutin habis', 'TD tinggi, tanpa keluhan neurologis', 'Diet rendah garam, olahraga ringan', 'Amlodipin 5 mg, 1 x sehari', 'Penyakit Kronis' ),
		array( 'E11.9', 'Diabetes melitus tipe 2', 'Kontrol gula darah bulanan', 'GDS 186 mg/dL', 'Atur pola makan, cek HbA1c', 'Metformin 500 mg, 2 x sehari', 'Penyakit Kronis' ),
		array( 'K30', 'Dispepsia', 'Nyeri ulu hati setelah makan', 'Nyeri tekan epigastrium ringan', 'Makan teratur, hindari makanan pedas', 'Antasida 3 x sehari', 'Pemeriksaan Umum' ),
		array( 'M54.5', 'Nyeri punggung bawah', 'Pegal punggung setelah mengangkat beban', 'Spasme otot paravertebral', 'Kompres hangat, peregangan', 'Parasetamol 500 mg bila nyeri', 'Pemeriksaan Umum' ),
		array( 'A09', 'Gastroenteritis akut', 'Diare sejak kemarin', 'Dehidrasi ringan', 'Perbanyak cairan, oralit', 'Oralit dan zinc 20 mg', 'Pemeriksaan Umum' ),
	);

	public static function generate() {
		if ( get_option( self::STATE ) ) {
			return;
		}
		$me    = get_current_user_id();
		$state = array( 'clinics' => array(), 'reused' => 0, 'users' => array(), 'password' => wp_generate_password( 14, false ) );

		$defs = array(
			array( 'Klinik Melati Jakarta', 'melati', 'MLT-', "Jl. Melati Raya No. 12, Jakarta Selatan\n(alamat fiktif)", '021-5550101', 2, '#0e5a4e', 'Sehat bersama keluarga' ),
			array( 'Klinik Anggrek Bandung', 'anggrek', 'AGR-', "Jl. Anggrek No. 8, Bandung\n(alamat fiktif)", '022-5550102', 2, '#5b2a86', 'Pelayanan ramah, dokter berpengalaman' ),
			array( 'Klinik Kenanga Surabaya', 'kenanga', 'KNG-', "Jl. Kenanga No. 21, Surabaya\n(alamat fiktif)", '031-5550103', 1, '#9a3b12', 'Klinik pilihan warga Surabaya' ),
		);

		global $wpdb;
		$existing = Klinik_Clinics::all();
		$patients = (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . klinik_table( 'patients' ) );
		$reuse    = 1 === count( $existing ) && 0 === $patients ? (int) array_key_first( $existing ) : 0;

		$doctors_all = array();
		foreach ( $defs as $i => $d ) {
			$settings = array(
				'address'    => $d[3],
				'phone'      => $d[4],
				'whatsapp'   => '08120000' . ( 1000 + $i ),
				'email'      => $d[1] . '@example.test',
				'mrn_prefix'    => $d[2],
				'accent'        => $d[6],
				'tagline'       => $d[7],
				'logo_url'      => plugins_url( 'assets/logo-' . $d[1] . '.png', __FILE__ ),
				'login_title'   => 'Selamat datang di ' . $d[0],
				'login_text'    => 'Masuk untuk melihat jadwal, antrean, dan riwayat berobat.',
				'footer_text'   => 'Data demo, bukan klinik sungguhan',
				'holidays'      => ( new DateTimeImmutable( 'now', wp_timezone() ) )->modify( '+12 days' )->format( 'Y-m-d' ) . " | Libur bersama\n" . ( new DateTimeImmutable( 'now', wp_timezone() ) )->modify( '+45 days' )->format( 'Y-m-d' ) . ' | Hari Natal',
				'hours'         => array_replace( Klinik_Settings::defaults()['hours'], array( 1 => array( 'open' => '08:00', 'close' => '20:00', 'break_start' => '12:00', 'break_end' => '13:00', 'closed' => 0 ), 2 => array( 'open' => '08:00', 'close' => '20:00', 'break_start' => '12:00', 'break_end' => '13:00', 'closed' => 0 ), 3 => array( 'open' => '08:00', 'close' => '20:00', 'break_start' => '12:00', 'break_end' => '13:00', 'closed' => 0 ), 4 => array( 'open' => '08:00', 'close' => '20:00', 'break_start' => '12:00', 'break_end' => '13:00', 'closed' => 0 ), 5 => array( 'open' => '08:00', 'close' => '20:00', 'break_start' => '11:30', 'break_end' => '13:00', 'closed' => 0 ) ) ),
				'services'      => "Pemeriksaan Umum | Konsultasi dan pemeriksaan keluhan sehari-hari | Rp75.000 – Rp150.000\nKesehatan Ibu & Anak | Pemeriksaan kehamilan, tumbuh kembang, dan KB | Rp100.000 – Rp200.000\nImunisasi | Imunisasi anak dan dewasa sesuai jadwal | Mulai Rp150.000\nPenyakit Kronis | Kontrol rutin hipertensi, diabetes, dan kolesterol | Rp100.000 – Rp250.000\nPoli Gigi | Pemeriksaan, tambal, dan pembersihan karang gigi | Rp150.000 – Rp500.000\nLaboratorium | Cek darah, gula, kolesterol, dan asam urat | Mulai Rp50.000\nKonsultasi Gizi | Pola makan sehat untuk keluarga | Rp100.000\nSurat Keterangan Sehat | Pemeriksaan untuk keperluan kerja dan sekolah | Rp50.000\nTindakan Ringan | Perawatan luka, jahit luka, dan injeksi | Rp100.000 – Rp300.000",
				'queue_message' => 'Mohon siapkan kartu identitas. Pasien lansia dan ibu hamil dapat menghubungi petugas. Terima kasih sudah menunggu.',
			);
			if ( 0 === $i && $reuse ) {
				$id = $reuse;
				$state['backup'] = array( 'name' => $existing[ $id ]['name'], 'slug' => $existing[ $id ]['slug'], 'settings' => $existing[ $id ]['settings'] );
				Klinik_Clinics::update( $id, array( 'name' => $d[0], 'slug' => sanitize_title( $d[0] ), 'settings' => $settings + $existing[ $id ]['settings'] ) );
				$state['reused'] = $id;
			} else {
				$id = Klinik_Clinics::create( $d[0], $settings );
			}
			$state['clinics'][] = $id;
		}
		update_option( self::STATE, $state, false );

		$user = static function ( $login, $name, $role, array $clinics, array $meta = array() ) use ( &$state ) {
			$id = wp_insert_user( array( 'user_login' => $login, 'user_pass' => $state['password'], 'display_name' => $name, 'first_name' => $name, 'role' => $role, 'user_email' => $login . '@example.test' ) );
			if ( is_wp_error( $id ) ) {
				throw new RuntimeException( $id->get_error_message() );
			}
			if ( $clinics ) {
				update_user_meta( $id, 'klinik_clinics', $clinics );
			}
			foreach ( $meta as $k => $v ) {
				update_user_meta( $id, $k, $v );
			}
			$state['users'][] = array( 'login' => $login, 'name' => $name, 'role' => $role );
			return $id;
		};

		$user( 'demo.pusat', 'Pak Hartono (Pusat)', 'klinik_pusat', array() );
		$crew = array();
		foreach ( $defs as $i => $d ) {
			$cid = $state['clinics'][ $i ];
			$slug = $d[1];
			$user( "demo.manajer.$slug", 'Manajer ' . ucfirst( $slug ), 'klinik_pengelola', array( $cid ) );
			$crew[ $cid ]['front'] = $user( "demo.resepsionis.$slug", 'Resepsionis ' . ucfirst( $slug ), 'klinik_resepsionis', array( $cid ) );
			$user( "demo.perawat.$slug", 'Perawat ' . ucfirst( $slug ), 'klinik_perawat', array( $cid ) );
			$crew[ $cid ]['docs'] = array();
			for ( $n = 1; $n <= $d[5]; $n++ ) {
				$names = array( 'melati' => array( 'dr. Rani Wulandari', 'dr. Bayu Adiputra' ), 'anggrek' => array( 'dr. Sinta Dewanti', 'dr. Arif Rahman' ), 'kenanga' => array( 'dr. Lukman Hakim' ) );
				$crew[ $cid ]['docs'][] = $user(
					"demo.dokter.$slug" . ( $n > 1 ? ".$n" : '' ),
					$names[ $slug ][ $n - 1 ],
					'klinik_dokter',
					array( $cid ),
					array( 'klinik_public' => '1', 'klinik_specialty' => 'Dokter Umum', 'klinik_schedule' => 'Senin–Sabtu, 08.00–14.00', 'klinik_sip' => 'SIP-FIKTIF-' . $cid . $n )
				);
			}
		}
		update_option( self::STATE, $state, false );

		$serial = 0;
		foreach ( $state['clinics'] as $c_i => $cid ) {
			Klinik_Clinics::set_context( $cid );
			$ids = array();
			for ( $p = 0; $p < 10; $p++ ) {
				wp_set_current_user( $crew[ $cid ]['front'] );
				$ids[] = self::patient( $serial++, $c_i );
			}
			foreach ( $ids as $n => $patient_id ) {
				self::history( $patient_id, $n, $crew[ $cid ], $cid );
			}
			self::today_queue( $ids, $crew[ $cid ], $cid );
			if ( 0 === $c_i ) {
				$a = $user( 'demo.pasien.1', Klinik_Patients::get( $ids[0] )['full_name'], 'klinik_pasien', array() );
				add_user_meta( $a, 'klinik_patient_id', $ids[0] );
				add_user_meta( $a, 'klinik_patient_id', $ids[1] );
			}
			if ( 1 === $c_i ) {
				$a = $user( 'demo.pasien.2', Klinik_Patients::get( $ids[0] )['full_name'], 'klinik_pasien', array() );
				add_user_meta( $a, 'klinik_patient_id', $ids[0] );
			}
		}
		update_option( self::STATE, $state, false );
		wp_set_current_user( $me );
	}

	private static function patient( $serial, $clinic_index ) {
		$first = self::$firsts[ $serial % count( self::$firsts ) ];
		$last  = self::$lasts[ ( $serial * 5 + 1 ) % count( self::$lasts ) ];
		$year  = 1958 + ( $serial * 7 ) % 58;
		$bpjs  = 0 === $serial % 3;
		$city  = array( 'Jakarta Selatan', 'Bandung', 'Surabaya' )[ $clinic_index ];
		$data  = array(
			'full_name'          => "$first $last",
			'id_type'            => 'ktp',
			'id_number'          => '9999' . str_pad( (string) ( 100000000000 + $serial ), 12, '0', STR_PAD_LEFT ),
			'birth_place'        => $city,
			'birth_date'         => sprintf( '%04d-%02d-%02d', $year, 1 + $serial % 12, 1 + $serial % 27 ),
			'gender'             => 0 === $serial % 2 ? 'P' : 'L',
			'blood_type'         => array( 'A', 'B', 'AB', 'O' )[ $serial % 4 ],
			'religion'           => 'islam',
			'marital_status'     => 'menikah',
			'education'          => 's1',
			'occupation'         => array( 'Karyawan swasta', 'Wiraswasta', 'Guru', 'Ibu rumah tangga' )[ $serial % 4 ],
			'address'            => 'Jl. Contoh No. ' . ( $serial + 1 ) . ' (alamat fiktif)',
			'rt_rw'              => '001/002',
			'village'            => 'Sukamaju',
			'district'           => 'Mekarsari',
			'city'               => $city,
			'province'           => array( 'DKI Jakarta', 'Jawa Barat', 'Jawa Timur' )[ $clinic_index ],
			'postal_code'        => '40123',
			'phone'              => '081200' . str_pad( (string) ( 100000 + $serial ), 6, '0', STR_PAD_LEFT ),
			'email'              => 'pasien' . $serial . '@example.test',
			'emergency_name'     => 'Keluarga ' . $last,
			'emergency_relation' => 'Keluarga',
			'emergency_phone'    => '081300' . str_pad( (string) ( 100000 + $serial ), 6, '0', STR_PAD_LEFT ),
			'payer'              => $bpjs ? 'bpjs' : 'umum',
			'payer_name'         => '',
			'insurance_no'       => $bpjs ? '00000' . str_pad( (string) $serial, 8, '0', STR_PAD_LEFT ) : '',
			'allergies'          => 0 === $serial % 4 ? 'Penisilin' : 'Tidak ada',
			'chronic_conditions' => 1 === $serial % 3 ? 'Hipertensi' : '',
		);
		return Klinik_Patients::save( $data, 0, array( 'is_verified' => 1, 'consent_at' => klinik_now() ) );
	}

	private static function day( $offset ) {
		return ( new DateTimeImmutable( klinik_today(), wp_timezone() ) )->modify( "$offset days" )->format( 'Y-m-d' );
	}

	/** Membuat kunjungan selesai beserta rekam medis final. @return array{0:array,1:int} */
	private static function finished_visit( $patient_id, $date, $time, $case, $doctor ) {
		$visit_id = Klinik_Visits::create(
			array(
				'patient_id' => $patient_id,
				'doctor_id'  => $doctor,
				'service'    => $case[6],
				'visit_date' => $date,
				'visit_time' => $time,
				'complaint'  => $case[2],
				'status'     => 'in_progress',
				'source'     => 'walkin',
			)
		);
		$visit    = Klinik_Visits::get( $visit_id );
		wp_set_current_user( $doctor );
		$sys = 110 + ( $visit_id * 7 ) % 45;
		Klinik_Records::save(
			$visit,
			array(
				'systolic'       => $sys,
				'diastolic'      => 70 + ( $visit_id * 3 ) % 25,
				'pulse'          => 72 + $visit_id % 18,
				'temperature'    => '36.' . ( 4 + $visit_id % 6 ),
				'resp_rate'      => 18,
				'spo2'           => 98,
				'weight'         => 52 + $visit_id % 30,
				'height'         => 155 + $visit_id % 25,
				'subjective'     => $case[2],
				'objective'      => $case[3],
				'assessment'     => $case[1],
				'diagnosis_code' => $case[0],
				'diagnosis_name' => $case[1],
				'plan'           => $case[4],
				'prescription'   => $case[5],
			),
			'final'
		);
		$record = Klinik_Records::for_visit( $visit_id );
		return array( $visit, (int) $record['id'] );
	}

	private static function history( $patient_id, $n, array $crew, $cid ) {
		$doctor = $crew['docs'][ $n % count( $crew['docs'] ) ];
		$visits = 1 + $n % 3;
		$last   = null;
		for ( $v = 0; $v < $visits; $v++ ) {
			$case = self::$cases[ ( $n + $v ) % count( self::$cases ) ];
			$last = self::finished_visit( $patient_id, self::day( -( 7 + $v * 30 + $n * 2 ) ), sprintf( '%02d:00', 8 + $v + $n % 4 ), $case, $doctor );
		}
		// Sebagian pasien punya jadwal kontrol: mendatang dan terlewat.
		$due = array( 1 => 1, 2 => 3, 3 => 7, 4 => -2, 5 => 14, 6 => -5 );
		if ( isset( $due[ $n ] ) ) {
			Klinik_Followups::sync_for_record( $last[0], $last[1], self::day( $due[ $n ] ), 'Kontrol hasil pengobatan' );
		}
	}

	private static function today_queue( array $ids, array $crew, $cid ) {
		$plan = array( 'done', 'done', 'in_progress', 'confirmed', 'confirmed', 'confirmed', 'pending', 'pending' );
		foreach ( $plan as $i => $status ) {
			$doctor = $crew['docs'][ $i % count( $crew['docs'] ) ];
			$case   = self::$cases[ $i % count( self::$cases ) ];
			$time   = sprintf( '%02d:%02d', 8 + (int) floor( $i / 2 ), 0 === $i % 2 ? 0 : 30 );
			if ( 'done' === $status ) {
				self::finished_visit( $ids[ $i ], klinik_today(), $time, $case, $doctor );
				continue;
			}
			Klinik_Visits::create(
				array(
					'patient_id'  => $ids[ $i ],
					'doctor_id'   => 'pending' === $status ? 0 : $doctor,
					'service'     => $case[6],
					'visit_date'  => klinik_today(),
					'visit_time'  => $time,
					'complaint'   => $case[2],
					'status'      => $status,
					'source'      => 'pending' === $status ? 'online' : 'walkin',
				)
			);
		}
		Klinik_Visits::create( array( 'patient_id' => $ids[8], 'service' => 'Pemeriksaan Umum', 'visit_date' => self::day( 1 ), 'visit_time' => '09:00', 'complaint' => 'Demam', 'status' => 'pending', 'source' => 'online' ) );
		Klinik_Visits::create( array( 'patient_id' => $ids[9], 'service' => 'Imunisasi', 'visit_date' => self::day( 2 ), 'visit_time' => '10:00', 'complaint' => '', 'status' => 'confirmed', 'source' => 'walkin', 'doctor_id' => $crew['docs'][0] ) );
	}

	/** Hanya menghapus baris milik klinik demo dan akun demo yang tercatat. */
	public static function remove() {
		global $wpdb;
		$state = get_option( self::STATE );
		if ( ! $state ) {
			return;
		}
		require_once ABSPATH . 'wp-admin/includes/user.php';
		$ids = implode( ',', array_map( 'intval', $state['clinics'] ) );
		if ( $ids ) {
			$records = klinik_table( 'records' );
			$wpdb->query( 'DELETE FROM ' . klinik_table( 'record_revisions' ) . " WHERE record_id IN (SELECT id FROM $records WHERE clinic_id IN ($ids))" ); // phpcs:ignore WordPress.DB
			foreach ( array( 'records', 'followups', 'visits', 'patients', 'audit' ) as $table ) {
				$wpdb->query( 'DELETE FROM ' . klinik_table( $table ) . " WHERE clinic_id IN ($ids)" ); // phpcs:ignore WordPress.DB
			}
		}
		foreach ( $state['users'] as $u ) {
			$row = get_user_by( 'login', $u['login'] );
			if ( $row ) {
				wp_delete_user( $row->ID );
			}
		}
		foreach ( $state['clinics'] as $id ) {
			if ( (int) $id !== (int) $state['reused'] ) {
				$wpdb->delete( klinik_table( 'clinics' ), array( 'id' => (int) $id ) );
			}
		}
		Klinik_Clinics::flush();
		if ( $state['reused'] && ! empty( $state['backup'] ) ) {
			Klinik_Clinics::update( $state['reused'], array( 'name' => $state['backup']['name'], 'slug' => $state['backup']['slug'], 'settings' => $state['backup']['settings'] ) );
		}
		delete_option( self::STATE );
	}
}

function klinik_demo_button( $action, $label, $class = 'button button-primary', $confirm = '' ) {
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="display:inline-block;margin:8px 8px 8px 0">';
	wp_nonce_field( 'klinik_demo_' . $action );
	printf( '<input type="hidden" name="action" value="klinik_demo_%s">', esc_attr( $action ) );
	printf( '<button class="%s"%s>%s</button></form>', esc_attr( $class ), $confirm ? ' onclick="return confirm(\'' . esc_attr( $confirm ) . '\')"' : '', esc_html( $label ) );
}

function klinik_demo_page() {
	$state = get_option( Klinik_Demo::STATE );
	echo '<div class="wrap"><h1>Data Demo Klinik</h1>';
	if ( isset( $_GET['terhapus'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		echo '<div class="notice notice-success"><p>Data demo sudah dihapus. Data klinik yang bukan demo tidak tersentuh.</p></div>';
	}
	if ( ! class_exists( 'Klinik_Clinics' ) ) {
		echo '<p>Aktifkan plugin Klinik Manager terlebih dahulu.</p></div>';
		return;
	}
	echo '<div class="notice notice-warning inline"><p><strong>Hanya untuk situs demo.</strong> Semua akun memakai satu kata sandi yang tampil di halaman ini. Hapus data demo dan plugin ini sebelum situs dipakai untuk pasien asli.</p></div>';
	if ( ! $state ) {
		echo '<p>Belum ada data demo di situs ini.</p>';
		klinik_demo_button( 'generate', 'Impor data demo' );
		echo '</div>';
		return;
	}
	echo '<h2>Hapus data demo</h2><p>Menghapus ' . (int) count( $state['clinics'] ) . ' klinik demo, ' . (int) count( $state['users'] ) . ' akun demo, beserta semua pasien, kunjungan, dan rekam medis fiktifnya.</p>';
	klinik_demo_button( 'remove', 'Hapus semua data demo', 'button button-primary button-hero klinik-demo-delete', 'Hapus semua klinik, pasien, dan akun demo? Tindakan ini tidak bisa dibatalkan.' );
	echo '<style>.klinik-demo-delete{background:#b3261e!important;border-color:#b3261e!important}</style>';
	echo '<h2>Akun demo</h2><p>Kata sandi semua akun: <code>' . esc_html( $state['password'] ) . '</code></p>';
	echo '<table class="widefat striped" style="max-width:720px"><thead><tr><th>Nama pengguna</th><th>Nama</th><th>Peran</th></tr></thead><tbody>';
	foreach ( $state['users'] as $u ) {
		$role = wp_roles()->roles[ $u['role'] ]['name'] ?? $u['role'];
		printf( '<tr><td><code>%s</code></td><td>%s</td><td>%s</td></tr>', esc_html( $u['login'] ), esc_html( $u['name'] ), esc_html( $role ) );
	}
	echo '</tbody></table><p>Masuk di <a href="' . esc_url( klinik_page_url( 'masuk' ) ) . '">halaman Masuk</a>.</p></div>';
}

add_action(
	'admin_menu',
	static function () {
		add_submenu_page( 'klinik', 'Data Demo', 'Data Demo', 'manage_options', 'klinik-demo', 'klinik_demo_page' );
		add_management_page( 'Data Demo Klinik', 'Data Demo Klinik', 'manage_options', 'klinik-demo-alat', 'klinik_demo_page' );
	},
	20
);

add_filter(
	'plugin_action_links_' . plugin_basename( __FILE__ ),
	static function ( $links ) {
		array_unshift( $links, '<a href="' . esc_url( admin_url( 'tools.php?page=klinik-demo-alat' ) ) . '">Kelola data demo</a>' );
		return $links;
	}
);

/** Tombol di halaman Daftar Klinik, agar tidak perlu mencari ke menu lain. */
add_action(
	'klinik_clinics_after',
	static function () {
		if ( current_user_can( 'manage_options' ) && get_option( Klinik_Demo::STATE ) ) {
			echo '<section class="k-card k-danger"><h2>Data demo</h2><p>Situs ini masih berisi klinik dan pasien fiktif.</p>';
			klinik_demo_button( 'remove', 'Hapus semua data demo', 'k-btn k-btn-danger', 'Hapus semua klinik, pasien, dan akun demo? Tindakan ini tidak bisa dibatalkan.' );
			echo '</section>';
		}
	}
);

foreach ( array( 'generate', 'remove' ) as $klinik_demo_action ) {
	add_action(
		"admin_post_klinik_demo_$klinik_demo_action",
		static function () use ( $klinik_demo_action ) {
			if ( ! current_user_can( 'manage_options' ) ) {
				wp_die( 'Anda tidak memiliki izin.', 403 );
			}
			check_admin_referer( "klinik_demo_$klinik_demo_action" );
			set_time_limit( 120 );
			if ( 'generate' === $klinik_demo_action ) {
				Klinik_Demo::generate();
				wp_safe_redirect( admin_url( 'admin.php?page=klinik-demo' ) );
			} else {
				Klinik_Demo::remove();
				wp_safe_redirect( admin_url( 'admin.php?page=klinik-demo&terhapus=1' ) );
			}
			exit;
		}
	);
}
