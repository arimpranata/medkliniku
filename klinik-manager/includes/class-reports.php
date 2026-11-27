<?php
defined( 'ABSPATH' ) || exit;

/**
 * Laporan praktik yang disetor ke pusat: registrasi pasien, laporan bulanan,
 * data pasien, dan askep per kunjungan, diisi ke template Word milik praktik.
 *
 * Template dipasang oleh add-on lewat filter `klinik_report_templates`, sehingga
 * dokumen berhak cipta milik pihak lain tidak ikut dalam plugin utama.
 */
class Klinik_Reports {

	const DOCS = array(
		'admin1'      => 'Admin 1 · Registrasi pasien',
		'admin2'      => 'Admin 2 · Laporan praktik',
		'admin3'      => 'Admin 3 · Nota order & resep',
		'admin4'      => 'Admin 4 · Lembar ekspedisi (kosong)',
		'admin5'      => 'Admin 5 · Sampul buku kerja pasien',
		'form1'       => 'Form 1 · Data pasien',
		'form2'       => 'Form 2 · Persetujuan perawatan',
		'form3'       => 'Form 3 · Pengkajian keperawatan',
		'form4'       => 'Form 4 · Diagnosis & rencana',
		'form5'       => 'Form 5 · Implementasi & catatan perkembangan',
		'form6'       => 'Form 6 · Evaluasi akhir',
		'form7'       => 'Form 7 · Pernyataan perawatan berakhir',
		'form8'       => 'Form 8 · Observasi khusus',
		'form9'       => 'Form 9 · Rujukan kasus',
		'form10'      => 'Form 10 · Konsultasi/kolaborasi',
		'form11'      => 'Form 11 · Surat delegatif',
		'form12'      => 'Form 12 · Penolakan tindakan',
		'askep_awal'  => 'Askep kunjungan pertama',
		'askep_ulang' => 'Askep kunjungan ulang',
	);

	/** Dokumen per kunjungan/pasien yang bisa diunduh dari daftar kunjungan. */
	const PER_VISIT = array( 'form1', 'form2', 'form3', 'form4', 'form5', 'form6', 'form7', 'form8', 'form9', 'form10', 'form11', 'form12', 'admin3', 'admin5' );

	/** Dokumen per pasien yang ikut dalam ZIP bulanan. */
	const IN_BUNDLE = array( 'form1', 'form2', 'form3', 'form4', 'form5' );

	/** @return array<string,array{file:string,min_rows?:int}> */
	public static function templates() {
		$out = array();
		foreach ( (array) apply_filters( 'klinik_report_templates', array() ) as $key => $def ) {
			if ( isset( self::DOCS[ $key ] ) && ! empty( $def['file'] ) && is_readable( $def['file'] ) ) {
				$out[ $key ] = $def;
			}
		}
		return $out;
	}

	public static function has( $key ) {
		return isset( self::templates()[ $key ] );
	}

	/** Bulan laporan dari URL, format YYYY-MM. */
	public static function month() {
		$m = isset( $_GET['bulan'] ) ? sanitize_text_field( wp_unslash( $_GET['bulan'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		return preg_match( '/^\d{4}-(0[1-9]|1[0-2])$/', $m ) ? $m : wp_date( 'Y-m' );
	}

	/** Kunjungan selesai di klinik aktif pada bulan tersebut. */
	public static function visits( $month ) {
		global $wpdb;
		$from = $month . '-01';
		$to   = wp_date( 'Y-m-t', strtotime( $from ) );
		return $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . klinik_table( 'visits' ) . " WHERE clinic_id = %d AND status = 'done' AND visit_date BETWEEN %s AND %s ORDER BY visit_date, queue_no", Klinik_Clinics::ctx(), $from, $to ), ARRAY_A ); // phpcs:ignore WordPress.DB
	}

	public static function url( $what, array $args = array() ) {
		return wp_nonce_url( Klinik_Admin::url( 'klinik-praktik', $args + array( 'unduh' => $what ) ), 'klinik_unduh' );
	}

	/** Tanggal berbahasa Indonesia, tidak bergantung bahasa situs. */
	public static function id_date( $ts, $day = false, $month_only = false ) {
		$days   = array( 'Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu' );
		$months = array( 1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember' );
		$d      = new DateTimeImmutable( '@' . (int) $ts );
		$d      = $d->setTimezone( wp_timezone() );
		$m      = $months[ (int) $d->format( 'n' ) ];
		if ( $month_only ) {
			return $m . ' ' . $d->format( 'Y' );
		}
		return ( $day ? $days[ (int) $d->format( 'w' ) ] . ', ' : '' ) . $d->format( 'j' ) . ' ' . $m . ' ' . $d->format( 'Y' );
	}

	/* ------------------------------------------------------------------ data */

	private static function box( $on ) {
		return $on ? '☑' : '☐';
	}

	private static function d( $ymd ) {
		return $ymd ? wp_date( 'd-m-Y', strtotime( $ymd ) ) : '';
	}

	public static function clinic_vars() {
		$s = Klinik_Settings::all();
		return array(
			'klinik'         => $s['clinic_name'],
			'perawat'        => $s['practitioner_name'],
			'sipp'           => $s['practitioner_sipp'],
			'alamat_praktek' => $s['practitioner_address'] ?: preg_replace( '/\s*\R\s*/', ', ', (string) $s['address'] ),
			'kepada'         => $s['report_to'],
			'kota'           => $s['report_city'] ?: 'Denpasar',
			'tgl_surat'      => self::id_date( time() ),
		);
	}

	public static function patient_vars( array $p ) {
		$addr = implode( ', ', array_filter( array( $p['address'], $p['village'], $p['district'], $p['city'] ) ) );
		$age  = klinik_age( $p['birth_date'] );
		return array(
			'no_reg'        => $p['mrn'],
			'nama'          => $p['full_name'],
			'tgl_lahir'     => self::d( $p['birth_date'] ),
			'umur'          => $age,
			'ttl'           => trim( $p['birth_place'] . ', ' . self::d( $p['birth_date'] ), ', ' ) . ( $age ? " ($age)" : '' ),
			'tgl_lahir_usia' => self::d( $p['birth_date'] ) . ( $age ? " / $age" : '' ),
			'jk'            => klinik_label( 'gender', $p['gender'] ),
			'cb_pria'       => self::box( 'L' === $p['gender'] ),
			'cb_wanita'     => self::box( 'P' === $p['gender'] ),
			'pekerjaan'     => $p['occupation'],
			'pendidikan'    => klinik_label( 'education', $p['education'] ),
			'alamat'        => $addr,
			'telp'          => $p['phone'],
			'agama'         => klinik_label( 'religion', $p['religion'] ),
			'status'        => klinik_label( 'marital', $p['marital_status'] ),
			'kebangsaan'    => 'paspor' === $p['id_type'] ? 'WNA' : 'Indonesia',
			'cb_pribadi'    => 'umum' === $p['payer'] ? 'X' : ' ',
			'cb_jaminan'    => 'umum' !== $p['payer'] ? 'X' : ' ',
			'jaminan'       => 'umum' !== $p['payer'] ? trim( klinik_label( 'payer', $p['payer'] ) . ' ' . $p['payer_name'] ) : '',
			'pj_nama'       => $p['emergency_name'],
			'pj_hub'        => $p['emergency_relation'],
			'pj_telp'       => $p['emergency_phone'],
			'pj'            => trim( $p['emergency_name'] . ( $p['emergency_relation'] ? ' (' . $p['emergency_relation'] . ')' : '' ) ),
			'nama_noreg'    => $p['full_name'] . ' / ' . $p['mrn'],
			'nik'           => $p['id_number'],
			'hub'           => 'Diri sendiri',
			'riwayat_lalu'  => $p['chronic_conditions'],
			'tahun'         => wp_date( 'Y' ),
		);
	}

	public static function visit_vars( array $visit, array $patient ) {
		$record = Klinik_Records::for_visit( $visit['id'] );
		$c      = $record ? $record['clinical'] : array_fill_keys( Klinik_Records::fields(), '' );
		$a      = Klinik_Askep::for_visit( $visit['id'] );
		$d      = $a ? $a['data'] : Klinik_Askep::blank();
		$vars   = array(
			'tanggal'   => self::d( $visit['visit_date'] ),
			'jam'       => $d['jam'] ?: $visit['visit_time'],
			'keluhan'   => $d['keluhan'] ?: $c['subjective'],
			'suhu'      => $c['temperature'],
			'nadi'      => $c['pulse'],
			'rr'        => $c['resp_rate'],
			'td'        => $c['systolic'] ? $c['systolic'] . '/' . $c['diastolic'] : '',
			'bb'        => $c['weight'],
			'tb'        => $c['height'],
			'dx_medis'  => trim( $c['diagnosis_code'] . ' ' . $c['diagnosis_name'] ),
			'dx_kep'    => implode( "\n", Klinik_Askep::problem_labels( $d ) ),
			'bahasa'    => $d['bahasa'],
			'patologis' => $d['patologis'],
			'intervensi' => $d['intervensi'],
			'cp_s'      => $d['cp_s'],
			'cp_o'      => $d['cp_o'],
			'cp_a'      => $d['cp_a'],
			'cp_p'      => $d['cp_p'],
			'tindak_lanjut' => $d['tindak_lanjut'] ?: $c['plan'],
			'rekomendasi' => $d['rekomendasi'],
			'terapis'   => $d['terapis'] ?: klinik_doctor_name( $record ? (int) $record['doctor_id'] : (int) $visit['doctor_id'] ),
			'consent_nama' => $d['consent_nama'] ?: $patient['full_name'],
			'saksi'     => $d['saksi'],
			'nyeri'     => '' === $d['nyeri'] ? '' : $d['nyeri'] . ' / 10',
			'cb_berat'  => self::box( 'berat' === $d['cemas'] ),
			'cb_sedang' => self::box( 'sedang' === $d['cemas'] ),
			'cb_ringan' => self::box( 'ringan' === $d['cemas'] ),
			'hasil'     => $d['hasil'] ?: trim( $c['subjective'] . "\n" . $c['objective'] ),
			'evaluasi'  => $d['evaluasi'] ?: trim( implode( "\n", Klinik_Askep::problem_labels( $d ) ) . "\n" . $c['plan'] ),
		);
		$labels = Klinik_Askep::problem_labels( $d );
		$ts     = strtotime( $visit['visit_date'] );
		$vars  += array(
			'booking'          => $visit['booking_code'],
			'hari'             => explode( ',', self::id_date( $ts, true ) )[0],
			'hari_tanggal'     => self::id_date( $ts, true ),
			'tindakan'         => $visit['service'],
			'pertemuan_ke'     => self::meeting_no( $visit ),
			'riwayat_kini'     => $c['subjective'],
			'terapi'           => $c['prescription'],
			'pengobatan'       => $c['prescription'],
			'spo2'             => $c['spo2'],
			'dx_kep_baris'     => implode( ', ', $labels ),
			'dx_semua'         => trim( implode( ' / ', array_filter( array( trim( $c['diagnosis_code'] . ' ' . $c['diagnosis_name'] ), implode( ', ', $labels ) ) ) ) ),
			'intervensi_baris' => trim( preg_replace( '/\s*\R\s*/', '; ', $d['intervensi'] ?: $c['plan'] ) ),
			'kondisi_akhir'    => $d['cp_a'] ?: $c['assessment'],
		);
		foreach ( Klinik_Askep::SYSTEMS as $k => $label ) {
			$vars[ $k ] = $d[ $k ];
		}
		for ( $n = 1; $n <= 10; $n++ ) {
			$vars[ 'n' . $n ] = (string) $n === $d['nyeri'] ? '(' . $n . ')' : (string) $n;
		}
		foreach ( Klinik_Askep::PROBLEMS as $g => $def ) {
			foreach ( array_keys( $def[1] ) as $i ) {
				$vars[ "cb_{$g}_{$i}" ] = self::box( in_array( "$g.$i", (array) $d['dx'], true ) );
			}
		}
		return array( $vars, $a );
	}

	/* ------------------------------------------------------------- documents */

	private static function build( $key, array $vars, array $rows = array() ) {
		$t = self::templates();
		if ( ! isset( $t[ $key ] ) ) {
			return new WP_Error( 'klinik_template', 'Template "' . self::DOCS[ $key ] . '" belum dipasang.' );
		}
		return Klinik_Docx::fill( $t[ $key ]['file'], $vars + self::clinic_vars(), $rows, (int) ( $t[ $key ]['min_rows'] ?? 0 ) );
	}

	public static function admin1( $month ) {
		$rows = array();
		foreach ( self::visits( $month ) as $i => $v ) {
			$p = Klinik_Patients::get( $v['patient_id'] );
			if ( ! $p ) {
				continue;
			}
			list( $vv, $a ) = self::visit_vars( $v, $p );
			$pv           = self::patient_vars( $p );
			$rows[]       = array(
				'no'       => count( $rows ) + 1,
				'tgl'      => $vv['tanggal'],
				'noreg'    => $pv['no_reg'],
				'nama'     => $pv['nama'],
				'ttl'      => $pv['ttl'],
				'jk'       => $pv['jk'],
				'alamat'   => $pv['alamat'],
				'telp'     => $pv['telp'],
				'pj'       => $pv['pj'],
				'dx_medis' => $vv['dx_medis'],
				'dx_kep'   => str_replace( "\n", ', ', $vv['dx_kep'] ),
				'ket'      => ( $a && 'ulang' === $a['kind'] ) || ( ! $a && 'ulang' === Klinik_Askep::default_kind( $v ) ) ? 'Kunjungan ulang' : 'Kunjungan pertama',
			);
		}
		return self::build( 'admin1', array( 'bulan' => self::month_label( $month ) ), $rows );
	}

	public static function admin2( $month ) {
		$groups   = array();
		$patients = array();
		foreach ( self::visits( $month ) as $v ) {
			$a      = Klinik_Askep::for_visit( $v['id'] );
			$labels = $a ? Klinik_Askep::problem_labels( $a['data'] ) : array();
			if ( ! $labels ) {
				$r      = Klinik_Records::for_visit( $v['id'] );
				$labels = array( $r && $r['clinical']['diagnosis_name'] ? $r['clinical']['diagnosis_name'] : $v['service'] );
			}
			foreach ( $labels as $l ) {
				$groups[ $l ][ (int) $v['patient_id'] ] = true;
			}
			$patients[ (int) $v['patient_id'] ] = true;
		}
		uasort(
			$groups,
			static function ( $x, $y ) {
				return count( $y ) <=> count( $x );
			}
		);
		$rows = array();
		foreach ( $groups as $label => $ids ) {
			$rows[] = array( 'no' => count( $rows ) + 1, 'kasus' => $label, 'jumlah' => count( $ids ), 'ket' => '' );
		}
		return self::build( 'admin2', array( 'periode' => self::month_label( $month ), 'total' => count( $patients ) ), $rows );
	}

	public static function form1( array $patient ) {
		return self::build( 'form1', self::patient_vars( $patient ) );
	}

	public static function askep_awal( array $visit ) {
		$p = Klinik_Patients::get( $visit['patient_id'] );
		list( $vars ) = self::visit_vars( $visit, $p );
		return self::build( 'askep_awal', $vars + self::patient_vars( $p ) );
	}

	/** Semua kunjungan ulang pasien (sampai bulan tertentu), dua kunjungan per baris formulir. */
	public static function askep_ulang( array $patient, $until = '' ) {
		global $wpdb;
		$visits = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . klinik_table( 'visits' ) . " WHERE patient_id = %d AND clinic_id = %d AND status = 'done' AND visit_date <= %s ORDER BY visit_date, id", $patient['id'], Klinik_Clinics::ctx(), $until ?: klinik_today() ), ARRAY_A ); // phpcs:ignore WordPress.DB
		$slots  = array();
		$last   = array();
		foreach ( $visits as $v ) {
			$a    = Klinik_Askep::for_visit( $v['id'] );
			$kind = $a ? $a['kind'] : Klinik_Askep::default_kind( $v );
			if ( 'ulang' !== $kind ) {
				continue;
			}
			list( $vv ) = self::visit_vars( $v, $patient );
			$slots[]    = array( 'tgl' => trim( $vv['tanggal'] . ' ' . $vv['jam'] ), 'hasil' => $vv['hasil'], 'eval' => $vv['evaluasi'] );
			$last       = $vv;
		}
		$rows = array();
		foreach ( array_chunk( $slots, 2 ) as $pair ) {
			$rows[] = array(
				'tgl1'   => $pair[0]['tgl'],
				'hasil1' => $pair[0]['hasil'],
				'eval1'  => $pair[0]['eval'],
				'tgl2'   => $pair[1]['tgl'] ?? '',
				'hasil2' => $pair[1]['hasil'] ?? '',
				'eval2'  => $pair[1]['eval'] ?? '',
			);
		}
		while ( count( $rows ) < 3 ) {
			$rows[] = array();
		}
		$head = self::patient_vars( $patient ) + array(
			'consent_nama' => $last['consent_nama'] ?? $patient['full_name'],
			'saksi'        => $last['saksi'] ?? '',
			'terapis'      => $last['terapis'] ?? '',
		);
		return self::build( 'askep_ulang', $head, $rows );
	}

	/** Kunjungan ke berapa pasien ini di klinik tersebut. */
	public static function meeting_no( array $visit ) {
		global $wpdb;
		return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . klinik_table( 'visits' ) . " WHERE patient_id = %d AND clinic_id = %d AND status = 'done' AND ( visit_date < %s OR ( visit_date = %s AND id <= %d ) )", $visit['patient_id'], $visit['clinic_id'], $visit['visit_date'], $visit['visit_date'], $visit['id'] ) ); // phpcs:ignore WordPress.DB
	}

	/** Kunjungan selesai pasien sampai tanggal tertentu. */
	private static function patient_visits( array $patient, $until ) {
		global $wpdb;
		return $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . klinik_table( 'visits' ) . " WHERE patient_id = %d AND clinic_id = %d AND status = 'done' AND visit_date <= %s ORDER BY visit_date, id", $patient['id'], Klinik_Clinics::ctx(), $until ), ARRAY_A ); // phpcs:ignore WordPress.DB
	}

	private static function soap( array $vv, array $visit ) {
		$r = Klinik_Records::for_visit( $visit['id'] );
		$c = $r ? $r['clinical'] : array_fill_keys( Klinik_Records::fields(), '' );
		$s = $vv['cp_s'] ?: $c['subjective'];
		$o = $vv['cp_o'] ?: $c['objective'];
		$a = $vv['cp_a'] ?: $c['assessment'];
		$p = $vv['cp_p'] ?: $c['plan'];
		return trim( "S: $s\nO: $o\nA: $a\nP: $p" );
	}

	/** Dokumen per kunjungan atau per pasien (Form 1-12, Admin 3 dan 5). */
	public static function doc( $key, array $visit ) {
		$p = Klinik_Patients::get( $visit['patient_id'] );
		if ( ! $p ) {
			return new WP_Error( 'klinik_patient', 'Pasien tidak ditemukan.' );
		}
		list( $vars ) = self::visit_vars( $visit, $p );
		$vars        += self::patient_vars( $p );
		$rows         = array();
		$visits       = self::patient_vars_list( $p, $visit['visit_date'] );
		if ( 'admin3' === $key ) {
			$n = 0;
			foreach ( preg_split( '/\R/', (string) $vars['terapi'] ) as $line ) {
				if ( '' !== trim( $line ) ) {
					$rows[] = array( 'no' => ++$n, 'item' => trim( $line ), 'jumlah' => '', 'ket' => '' );
				}
			}
		} elseif ( 'form4' === $key ) {
			$seen = array();
			foreach ( $visits as $item ) {
				foreach ( Klinik_Askep::problem_labels( $item['askep'] ) as $label ) {
					if ( isset( $seen[ $label ] ) ) {
						continue;
					}
					$seen[ $label ] = count( $seen ) + 1;
					$rows[]         = array(
						'no'         => $seen[ $label ],
						'dxblok'     => $label . "\nTanggal ditemukan: " . $item['vars']['tanggal'] . "\nTanggal teratasi:",
						'rencana'    => $item['vars']['tindak_lanjut'],
						'intervensi' => $item['vars']['intervensi'],
						'ttd'        => $item['vars']['terapis'],
					);
				}
			}
		} elseif ( in_array( $key, array( 'form5', 'form6' ), true ) ) {
			$numbers = array();
			foreach ( $visits as $i => $item ) {
				$dk = array();
				foreach ( Klinik_Askep::problem_labels( $item['askep'] ) as $label ) {
					if ( ! isset( $numbers[ $label ] ) ) {
						$numbers[ $label ] = count( $numbers ) + 1;
					}
					$dk[] = $numbers[ $label ];
				}
				$rows[] = array(
					'no'           => $i + 1,
					'waktu'        => trim( $item['vars']['hari_tanggal'] . ' ' . $item['vars']['jam'] ),
					'dk'           => implode( ', ', $dk ),
					'implementasi' => $item['vars']['intervensi'] ?: $item['vars']['tindak_lanjut'],
					'soap'         => self::soap( $item['vars'], $item['visit'] ),
					'ttd'          => $item['vars']['terapis'],
				);
			}
		} elseif ( 'form7' === $key && $visits ) {
			$first                   = reset( $visits );
			$vars['dx_medis_awal']   = $first['vars']['dx_medis'];
			$vars['periode_layanan'] = $first['vars']['tanggal'] . ' – ' . $vars['tanggal'];
		}
		$t = self::templates();
		if ( ! isset( $t[ $key ] ) ) {
			return new WP_Error( 'klinik_template', 'Template "' . self::DOCS[ $key ] . '" belum dipasang.' );
		}
		return Klinik_Docx::fill( $t[ $key ]['file'], $vars + self::clinic_vars(), $rows, (int) ( $t[ $key ]['min_rows'] ?? 0 ) );
	}

	/** Data tiap kunjungan pasien sampai tanggal tertentu. */
	private static function patient_vars_list( array $p, $until ) {
		$out = array();
		foreach ( self::patient_visits( $p, $until ) as $v ) {
			list( $vv, $a ) = self::visit_vars( $v, $p );
			$out[]         = array( 'visit' => $v, 'vars' => $vv, 'askep' => $a ? $a['data'] : Klinik_Askep::blank() );
		}
		return $out;
	}

	public static function month_label( $month ) {
		return self::id_date( strtotime( $month . '-01 12:00:00' ), false, true );
	}

	/* -------------------------------------------------------------- download */

	/** Dipanggil sebelum halaman dikirim. */
	public static function maybe_download() {
		// phpcs:disable WordPress.Security.NonceVerification
		if ( empty( $_GET['unduh'] ) || 'klinik-praktik' !== Klinik_Admin::current_page() ) {
			return;
		}
		$what = sanitize_key( $_GET['unduh'] );
		// phpcs:enable
		check_admin_referer( 'klinik_unduh' );
		if ( ! current_user_can( 'klinik_view_reports' ) || ! Klinik_Crypto::ready() ) {
			wp_die( 'Anda tidak memiliki izin untuk mengunduh laporan.', 403 );
		}
		$doc      = isset( $_GET['dok'] ) ? sanitize_key( $_GET['dok'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$clinical = in_array( $what, array( 'askep', 'ulang', 'form1', 'semua', 'doc' ), true );
		if ( $clinical && ! current_user_can( 'klinik_view_clinical' ) ) {
			wp_die( 'Dokumen ini memuat data klinis pasien dan hanya bisa diunduh oleh tenaga kesehatan.', 403 );
		}
		$month = self::month();
		$slug  = sanitize_title( Klinik_Clinics::name( Klinik_Clinics::ctx() ) );
		$visit = null;
		if ( in_array( $what, array( 'askep', 'ulang', 'form1', 'doc' ), true ) ) {
			$visit = Klinik_Visits::get( absint( $_GET['kunjungan'] ?? 0 ) ); // phpcs:ignore WordPress.Security.NonceVerification
			if ( ! $visit || (int) $visit['clinic_id'] !== Klinik_Clinics::ctx() || ! Klinik_Clinics::can_access( $visit['clinic_id'] ) ) {
				wp_die( 'Kunjungan tidak ditemukan.', 404 );
			}
		}
		switch ( $what ) {
			case 'admin1':
				$bytes = self::admin1( $month );
				$name  = "$month Admin 1 Registrasi Pasien $slug.docx";
				break;
			case 'admin2':
				$bytes = self::admin2( $month );
				$name  = "$month Admin 2 Laporan Praktik $slug.docx";
				break;
			case 'form1':
				$p     = Klinik_Patients::get( $visit['patient_id'] );
				$bytes = self::form1( $p );
				$name  = "{$p['mrn']} Form 1 Data Pasien.docx";
				break;
			case 'askep':
				$p     = Klinik_Patients::get( $visit['patient_id'] );
				$bytes = self::askep_awal( $visit );
				$name  = "{$p['mrn']} Askep kunjungan pertama {$visit['visit_date']}.docx";
				break;
			case 'ulang':
				$p     = Klinik_Patients::get( $visit['patient_id'] );
				$bytes = self::askep_ulang( $p, $visit['visit_date'] );
				$name  = "{$p['mrn']} Askep kunjungan ulang.docx";
				break;
			case 'doc':
				if ( ! in_array( $doc, self::PER_VISIT, true ) ) {
					wp_die( 'Dokumen tidak dikenal.', 400 );
				}
				$p     = Klinik_Patients::get( $visit['patient_id'] );
				$bytes = self::doc( $doc, $visit );
				$name  = "{$p['mrn']} " . self::DOCS[ $doc ] . " {$visit['visit_date']}.docx";
				break;
			case 'admin4':
				$t     = self::templates();
				$bytes = isset( $t['admin4'] ) ? (string) file_get_contents( $t['admin4']['file'] ) : new WP_Error( 'klinik_template', 'Template belum dipasang.' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
				$name  = 'Admin 4 Lembar Ekspedisi.docx';
				break;
			case 'semua':
				$bytes = self::bundle( $month );
				$name  = "Laporan praktik $month $slug.zip";
				break;
			default:
				wp_die( 'Dokumen tidak dikenal.', 400 );
		}
		if ( is_wp_error( $bytes ) ) {
			wp_die( esc_html( $bytes->get_error_message() ), 500 );
		}
		Klinik_Audit::log( 'export_report', $visit ? (int) $visit['patient_id'] : 0, $visit ? (int) $visit['id'] : 0 );
		Klinik_Docx::send( $bytes, $name, 'semua' === $what ? 'application/zip' : 'application/vnd.openxmlformats-officedocument.wordprocessingml.document' );
	}

	/** Satu ZIP berisi semua dokumen bulan tersebut, siap disetor. */
	public static function bundle( $month ) {
		if ( ! class_exists( 'ZipArchive' ) ) {
			return new WP_Error( 'klinik_zip', 'Server belum mendukung ZipArchive.' );
		}
		$tmp = Klinik_Docx::tmp( 'klinik-zip' );
		$zip = new ZipArchive();
		$zip->open( $tmp, ZipArchive::OVERWRITE );
		$add = static function ( $bytes, $name ) use ( $zip ) {
			if ( ! is_wp_error( $bytes ) ) {
				$zip->addFromString( sanitize_file_name( $name ), $bytes );
			}
		};
		if ( self::has( 'admin1' ) ) {
			$add( self::admin1( $month ), "00 Admin 1 Registrasi Pasien $month.docx" );
		}
		if ( self::has( 'admin2' ) ) {
			$add( self::admin2( $month ), "00 Admin 2 Laporan Praktik $month.docx" );
		}
		$done = array();
		foreach ( self::visits( $month ) as $v ) {
			$p = Klinik_Patients::get( $v['patient_id'] );
			if ( ! $p ) {
				continue;
			}
			$a    = Klinik_Askep::for_visit( $v['id'] );
			$kind = $a ? $a['kind'] : Klinik_Askep::default_kind( $v );
			$base = $p['mrn'] . ' ' . $p['full_name'];
			if ( empty( $done[ $p['id'] ] ) ) {
				foreach ( self::IN_BUNDLE as $key ) {
					if ( self::has( $key ) ) {
						$add( 'form1' === $key ? self::form1( $p ) : self::doc( $key, $v ), "$base - " . str_replace( ' · ', ' ', self::DOCS[ $key ] ) . '.docx' );
					}
				}
			}
			if ( 'awal' === $kind && self::has( 'askep_awal' ) ) {
				$add( self::askep_awal( $v ), "$base - Askep kunjungan pertama {$v['visit_date']}.docx" );
			}
			$done[ $p['id'] ] = true;
		}
		if ( self::has( 'askep_ulang' ) ) {
			foreach ( array_keys( $done ) as $pid ) {
				$p = Klinik_Patients::get( $pid );
				$has_ulang = false;
				foreach ( self::visits( $month ) as $v ) {
					if ( (int) $v['patient_id'] === (int) $pid ) {
						$a = Klinik_Askep::for_visit( $v['id'] );
						if ( ( $a ? $a['kind'] : Klinik_Askep::default_kind( $v ) ) === 'ulang' ) {
							$has_ulang = true;
						}
					}
				}
				if ( $has_ulang ) {
					$add( self::askep_ulang( $p, wp_date( 'Y-m-t', strtotime( $month . '-01' ) ) ), $p['mrn'] . ' ' . $p['full_name'] . ' - Askep kunjungan ulang.docx' );
				}
			}
		}
		$zip->close();
		$bytes = (string) file_get_contents( $tmp ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		wp_delete_file( $tmp );
		return $bytes;
	}
}
