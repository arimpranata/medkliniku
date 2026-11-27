<?php
defined( 'ABSPATH' ) || exit;

/**
 * Rekam medis per kunjungan. Isi klinis disimpan sebagai satu blob terenkripsi.
 * Tidak ada penghapusan; koreksi rekam final menyimpan versi lama beserta alasannya.
 */
class Klinik_Records {
	const VITALS  = array( 'systolic', 'diastolic', 'pulse', 'temperature', 'resp_rate', 'spo2', 'weight', 'height' );
	const INTAKE  = array( 'subjective', 'objective' );
	const DOCTOR  = array( 'assessment', 'diagnosis_code', 'diagnosis_name', 'plan', 'prescription' );

	private static function fields() {
		return array_merge( self::VITALS, self::INTAKE, self::DOCTOR );
	}

	private static function unpack_row( array $row ) {
		$json             = Klinik_Crypto::decrypt( $row['clinical'], 'record' );
		$row['clinical']  = wp_parse_args( (array) json_decode( $json, true ), array_fill_keys( self::fields(), '' ) );
		return $row;
	}

	public static function for_visit( $visit_id ) {
		global $wpdb;
		$row = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . klinik_table( 'records' ) . ' WHERE visit_id = %d', $visit_id ), ARRAY_A );
		return $row ? self::unpack_row( $row ) : null;
	}

	public static function for_patient( $patient_id ) {
		global $wpdb;
		$v    = klinik_table( 'visits' );
		$r     = klinik_table( 'records' );
		$scope = Klinik_Clinics::patient_scope( 'r.clinic_id' );
		$rows  = $wpdb->get_results( $wpdb->prepare( "SELECT r.*, v.visit_date, v.service FROM $r r JOIN $v v ON v.id = r.visit_id WHERE r.patient_id = %d $scope ORDER BY v.visit_date DESC, r.id DESC", $patient_id ), ARRAY_A ); // phpcs:ignore WordPress.DB
		return array_map( array( __CLASS__, 'unpack_row' ), $rows );
	}

	public static function revisions( $record_id ) {
		global $wpdb;
		return $wpdb->get_results( $wpdb->prepare( 'SELECT id, reason, changed_by, changed_at FROM ' . klinik_table( 'record_revisions' ) . ' WHERE record_id = %d ORDER BY id DESC', $record_id ) );
	}

	/**
	 * @param array  $input Isi POST.
	 * @param string $mode  'draft' atau 'final'.
	 * @return true|string  true bila berhasil, selain itu pesan kesalahan.
	 */
	public static function save( array $visit, array $input, $mode, $reason = '' ) {
		global $wpdb;
		$table      = klinik_table( 'records' );
		$can_final  = current_user_can( 'klinik_finalize_record' );
		$existing   = self::for_visit( $visit['id'] );
		$was_final  = $existing && 'final' === $existing['status'];
		$clinical   = $existing ? $existing['clinical'] : array_fill_keys( self::fields(), '' );

		if ( $was_final && ! $can_final ) {
			return 'Rekam medis final hanya dapat dikoreksi oleh dokter.';
		}
		if ( $was_final && '' === trim( $reason ) ) {
			return 'Tuliskan alasan koreksi rekam medis.';
		}
		if ( 'final' === $mode && ! $can_final ) {
			return 'Hanya dokter yang dapat memfinalkan rekam medis.';
		}

		foreach ( array_merge( self::VITALS, self::INTAKE ) as $f ) {
			$clinical[ $f ] = sanitize_textarea_field( wp_unslash( $input[ $f ] ?? '' ) );
		}
		if ( $can_final ) {
			foreach ( self::DOCTOR as $f ) {
				$clinical[ $f ] = sanitize_textarea_field( wp_unslash( $input[ $f ] ?? '' ) );
			}
		}
		$clinical['diagnosis_code'] = strtoupper( trim( $clinical['diagnosis_code'] ) );

		if ( 'final' === $mode && ( '' === $clinical['assessment'] && '' === $clinical['diagnosis_name'] ) ) {
			return 'Isi diagnosis atau assessment sebelum memfinalkan.';
		}

		$now  = klinik_now();
		$user = get_current_user_id();
		$blob = Klinik_Crypto::encrypt( (string) wp_json_encode( $clinical ), 'record' );
		$data = array( 'clinical' => $blob, 'updated_at' => $now, 'updated_by' => $user );

		if ( $was_final ) {
			$wpdb->insert(
				klinik_table( 'record_revisions' ),
				array(
					'record_id'  => $existing['id'],
					'clinical'   => Klinik_Crypto::encrypt( (string) wp_json_encode( $existing['clinical'] ), 'record' ),
					'reason'     => sanitize_textarea_field( $reason ),
					'changed_by' => $user,
					'changed_at' => $now,
				)
			);
		} elseif ( 'final' === $mode ) {
			$data['status']       = 'final';
			$data['finalized_at'] = $now;
			$data['finalized_by'] = $user;
			$data['doctor_id']    = $user;
		}

		if ( $existing ) {
			$wpdb->update( $table, $data, array( 'id' => $existing['id'] ) );
			$record_id = (int) $existing['id'];
		} else {
			$data += array(
				'clinic_id'  => $visit['clinic_id'],
				'visit_id'   => $visit['id'],
				'patient_id' => $visit['patient_id'],
				'doctor_id'  => $visit['doctor_id'],
				'status'     => 'draft',
				'created_at' => $now,
				'created_by' => $user,
			);
			$wpdb->insert( $table, $data );
			$record_id = (int) $wpdb->insert_id;
		}

		$action = $was_final ? 'amend_record' : ( 'final' === $mode ? 'finalize_record' : 'save_record' );
		Klinik_Audit::log( $action, $visit['patient_id'], $record_id );

		if ( 'final' === $mode && ! $was_final ) {
			Klinik_Visits::set_status( $visit['id'], 'done' );
			Klinik_Followups::close_for_visit( $visit['id'] );
		}
		return $record_id ? true : 'Rekam medis gagal disimpan.';
	}

	/** Diagnosis terbanyak; didekripsi di aplikasi karena kolomnya terenkripsi. */
	public static function top_diagnoses( $from, $to, $limit = 10 ) {
		global $wpdb;
		$v     = klinik_table( 'visits' );
		$r     = klinik_table( 'records' );
		$rows  = $wpdb->get_results( $wpdb->prepare( "SELECT r.clinical FROM $r r JOIN $v v ON v.id = r.visit_id WHERE r.clinic_id = %d AND r.status = 'final' AND v.visit_date BETWEEN %s AND %s", Klinik_Clinics::ctx(), $from, $to ), ARRAY_A ); // phpcs:ignore WordPress.DB
		$count = array();
		foreach ( $rows as $row ) {
			$c     = self::unpack_row( $row )['clinical'];
			$label = trim( $c['diagnosis_code'] . ' ' . $c['diagnosis_name'] );
			if ( '' !== $label ) {
				$count[ $label ] = ( $count[ $label ] ?? 0 ) + 1;
			}
		}
		arsort( $count );
		return array_slice( $count, 0, $limit, true );
	}
}
