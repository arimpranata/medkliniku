<?php
defined( 'ABSPATH' ) || exit;

/**
 * Asuhan keperawatan (komplementer) per kunjungan: kunjungan pertama dan kunjungan
 * ulang. Isinya disimpan terenkripsi, karena memuat data kesehatan.
 */
class Klinik_Askep {

	/** Pengkajian sistem tubuh pada kunjungan pertama. */
	const SYSTEMS = array(
		'sys_a' => 'A. Sistem pernafasan',
		'sys_b' => 'B. Sistem kardiovaskuler',
		'sys_c' => 'C. Sistem pencernaan',
		'sys_d' => 'D. Sistem integumen',
		'sys_e' => 'E. Sistem muskuloskeletal',
		'sys_f' => 'F. Sistem penglihatan & pendengaran',
		'sys_g' => 'G. Sistem neurologis',
		'sys_h' => 'H. Sistem perkemihan',
		'sys_i' => 'I. Sistem reproduksi',
		'sys_j' => 'J. Nutrisi & activity daily living',
		'sys_k' => 'K. Hobi, tempat yang paling disukai, pola istirahat',
		'sys_l' => 'L. Psiko-sosial-spiritual',
		'sys_m' => 'M. Hasil pemeriksaan penunjang',
	);

	/** Masalah keperawatan per kelompok, sesuai format askep komplementer. */
	const PROBLEMS = array(
		'pernafasan'   => array( 'Pernafasan', array( 'Pola nafas tak efektif', 'Risiko aspirasi', 'Risiko/gangguan pertukaran gas' ) ),
		'kardio'       => array( 'Kardiovaskuler', array( 'Risiko/gangguan perfusi jaringan cerebral, renal, perifer', 'Risiko/gangguan volume cairan elektrolit lebih/kurang', 'Gangguan pemenuhan kebutuhan oksigen', 'Intoleransi aktivitas', 'Gangguan rasa nyaman (nyeri)', 'Penurunan kesadaran' ) ),
		'pencernaan'   => array( 'Pencernaan', array( 'Gangguan keseimbangan cairan dan elektrolit', 'Gangguan pola BAB', 'Risiko infeksi', 'Konstipasi', 'Diare' ) ),
		'integumen'    => array( 'Integumen', array( 'Gangguan integritas kulit', 'Perubahan membran mukosa oral', 'Gangguan perfusi jaringan perifer', 'Risiko/dekubitus' ) ),
		'muskulo'      => array( 'Muskuloskeletal', array( 'Gangguan rasa nyaman (nyeri)', 'Gangguan mobilitas fisik', 'Risiko infeksi' ) ),
		'indera'       => array( 'Penglihatan & pendengaran', array( 'Gangguan fungsi penglihatan', 'Gangguan fungsi pendengaran', 'Gangguan rasa nyaman (nyeri)', 'Risiko jatuh/trauma', 'Risiko infeksi' ) ),
		'neuro'        => array( 'Neurologis', array( 'Risiko/peningkatan tekanan intra cranial', 'Gangguan rasa aman (jatuh dari tempat tidur, cemas)', 'Gangguan rasa nyaman (nyeri, mual, muntah)', 'Hypertermi/hypotermi', 'Risiko kerusakan neuromuskuler', 'Risiko infeksi', 'Gangguan koordinasi gerak', 'Penurunan kesadaran' ) ),
		'perkemihan'   => array( 'Perkemihan', array( 'Gangguan pola BAK', 'Gangguan rasa nyaman (nyeri)', 'Inkontinensia/retensi urine' ) ),
		'nutrisi'      => array( 'Nutrisi-metabolik', array( 'Gangguan/risiko nutrisi kurang/lebih dari kebutuhan', 'Fungsi menelan tidak adekuat', 'Perubahan pola makanan', 'Pola pemberian makanan bayi tak efektif', 'Perubahan membran mukosa mulut', 'Gangguan rasa nyaman (mual, muntah)' ) ),
		'adl'          => array( 'ADL, PH & istirahat', array( 'Ketidakmampuan/keterbatasan aktifitas sehari-hari', 'Kurang perawatan diri/ketidakmampuan merawat diri', 'Gangguan pola tidur/pemenuhan kebutuhan istirahat' ) ),
		'reproduksi'   => array( 'Reproduksi', array( 'Disfungsi seksual', 'Perubahan pola seksualitas', 'Risiko infeksi', 'Gangguan rasa nyaman (nyeri)' ) ),
		'psiko'        => array( 'Psiko & spiritual', array( 'Gangguan komunikasi verbal', 'Gangguan konsep diri', 'Gangguan interaksi sosial', 'Koping tidak efektif', 'Kecemasan', 'Gangguan mekanisme pertahanan diri', 'Berduka', 'Risiko mencederai diri/orang lain', 'Risiko amuk', 'Gangguan aktifitas spiritual' ) ),
	);

	const TEXT_FIELDS = array( 'bahasa', 'jam', 'consent_nama', 'saksi', 'terapis', 'nyeri', 'cemas', 'kind' );
	const LONG_FIELDS = array( 'keluhan', 'patologis', 'dx_lain', 'intervensi', 'cp_s', 'cp_o', 'cp_a', 'cp_p', 'tindak_lanjut', 'rekomendasi', 'hasil', 'evaluasi' );

	public static function table() {
		return klinik_table( 'askep' );
	}

	/** @return array|null Data askep kunjungan ini. */
	public static function for_visit( $visit_id ) {
		global $wpdb;
		$row = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . self::table() . ' WHERE visit_id = %d', $visit_id ), ARRAY_A ); // phpcs:ignore WordPress.DB
		return $row ? self::unpack( $row ) : null;
	}

	/** Semua askep pasien di klinik aktif, urut tanggal kunjungan. */
	public static function for_patient( $patient_id, $clinic_id = 0 ) {
		global $wpdb;
		$v    = klinik_table( 'visits' );
		$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT a.*, x.visit_date, x.visit_time FROM ' . self::table() . " a JOIN $v x ON x.id = a.visit_id WHERE a.patient_id = %d AND a.clinic_id = %d ORDER BY x.visit_date, x.id", $patient_id, $clinic_id ?: Klinik_Clinics::ctx() ), ARRAY_A ); // phpcs:ignore WordPress.DB
		return array_map( array( __CLASS__, 'unpack' ), $rows );
	}

	private static function unpack( array $row ) {
		try {
			$json = Klinik_Crypto::decrypt( $row['data'], 'askep' );
		} catch ( RuntimeException $e ) {
			$json = '{}';
		}
		$row['data'] = wp_parse_args( (array) json_decode( $json, true ), self::blank() );
		return $row;
	}

	public static function blank() {
		$out = array_fill_keys( array_merge( self::TEXT_FIELDS, self::LONG_FIELDS, array_keys( self::SYSTEMS ) ), '' );
		$out['dx'] = array();
		return $out;
	}

	/** Kunjungan pertama pasien di klinik ini, atau kunjungan ulang. */
	public static function default_kind( array $visit ) {
		global $wpdb;
		$v     = klinik_table( 'visits' );
		$first = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM $v WHERE patient_id = %d AND clinic_id = %d AND status NOT IN ('cancelled','no_show') ORDER BY visit_date, id LIMIT 1", $visit['patient_id'], $visit['clinic_id'] ) ); // phpcs:ignore WordPress.DB
		return ( ! $first || $first === (int) $visit['id'] ) ? 'awal' : 'ulang';
	}

	public static function save( array $visit, array $raw ) {
		global $wpdb;
		$data = self::blank();
		foreach ( self::TEXT_FIELDS as $k ) {
			$data[ $k ] = sanitize_text_field( wp_unslash( $raw[ $k ] ?? '' ) );
		}
		foreach ( array_merge( self::LONG_FIELDS, array_keys( self::SYSTEMS ) ) as $k ) {
			$data[ $k ] = sanitize_textarea_field( wp_unslash( $raw[ $k ] ?? '' ) );
		}
		$data['kind']  = 'ulang' === $data['kind'] ? 'ulang' : 'awal';
		$data['nyeri'] = '' === $data['nyeri'] ? '' : (string) max( 0, min( 10, (int) $data['nyeri'] ) );
		$data['cemas'] = in_array( $data['cemas'], array( 'ringan', 'sedang', 'berat' ), true ) ? $data['cemas'] : '';
		$valid         = array();
		foreach ( self::PROBLEMS as $g => $def ) {
			foreach ( array_keys( $def[1] ) as $i ) {
				$valid[] = "$g.$i";
			}
		}
		$data['dx'] = array_values( array_intersect( array_map( 'sanitize_text_field', (array) wp_unslash( $raw['dx'] ?? array() ) ), $valid ) );

		$row = array(
			'clinic_id'  => (int) $visit['clinic_id'],
			'visit_id'   => (int) $visit['id'],
			'patient_id' => (int) $visit['patient_id'],
			'kind'       => $data['kind'],
			'data'       => Klinik_Crypto::encrypt( wp_json_encode( $data ), 'askep' ),
			'updated_by' => get_current_user_id(),
			'updated_at' => klinik_now(),
		);
		$id = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM ' . self::table() . ' WHERE visit_id = %d', $visit['id'] ) ); // phpcs:ignore WordPress.DB
		if ( $id ) {
			$wpdb->update( self::table(), $row, array( 'id' => $id ) );
		} else {
			$row['created_by'] = get_current_user_id();
			$row['created_at'] = klinik_now();
			$wpdb->insert( self::table(), $row );
		}
		Klinik_Audit::log( 'save_askep', (int) $visit['patient_id'], (int) $visit['id'] );
	}

	/** Label masalah keperawatan yang dipilih. @return string[] */
	public static function problem_labels( array $data ) {
		$out = array();
		foreach ( (array) $data['dx'] as $key ) {
			list( $g, $i ) = array_pad( explode( '.', $key ), 2, '' );
			if ( isset( self::PROBLEMS[ $g ][1][ (int) $i ] ) ) {
				$out[] = self::PROBLEMS[ $g ][1][ (int) $i ];
			}
		}
		if ( '' !== trim( (string) $data['dx_lain'] ) ) {
			$out[] = trim( $data['dx_lain'] );
		}
		return array_values( array_unique( $out ) );
	}
}
