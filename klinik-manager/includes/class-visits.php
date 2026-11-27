<?php
defined( 'ABSPATH' ) || exit;

class Klinik_Visits {
	const ACTIVE = "('pending','confirmed','in_progress','done')";

	public static function get( $id ) {
		global $wpdb;
		$row = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . klinik_table( 'visits' ) . ' WHERE id = %d', $id ), ARRAY_A );
		return $row ? self::hydrate( $row ) : null;
	}

	public static function get_by_code( $code ) {
		global $wpdb;
		$row = $wpdb->get_row( $wpdb->prepare( 'SELECT id, clinic_id, booking_code, service, visit_date, visit_time, queue_no, status, doctor_id FROM ' . klinik_table( 'visits' ) . ' WHERE booking_code = %s', strtoupper( trim( $code ) ) ), ARRAY_A );
		return $row ?: null;
	}

	private static function hydrate( array $row ) {
		$row['complaint'] = Klinik_Crypto::decrypt( $row['complaint'], 'visit:complaint' );
		return $row;
	}

	public static function generate_code() {
		$alphabet = '23456789ABCDEFGHJKMNPQRSTUVWXYZ';
		$code     = '';
		for ( $i = 0; $i < 8; $i++ ) {
			$code .= $alphabet[ random_int( 0, strlen( $alphabet ) - 1 ) ];
		}
		return $code;
	}

	/** Nomor antrean unik per tanggal; indeks unik menjaga dua pendaftaran bersamaan. */
	public static function create( array $data ) {
		global $wpdb;
		$table = klinik_table( 'visits' );
		$row   = wp_parse_args(
			$data,
			array( 'doctor_id' => 0, 'service' => '', 'visit_time' => '', 'status' => 'pending', 'source' => 'walkin', 'intake_note' => '', 'complaint' => '' )
		);
		$row['clinic_id']  = Klinik_Clinics::ctx();
		$row['complaint']  = Klinik_Crypto::encrypt( $row['complaint'], 'visit:complaint' );
		$row['created_at'] = klinik_now();
		$row['updated_at'] = $row['created_at'];
		$row['created_by'] = get_current_user_id();

		$suppress = $wpdb->suppress_errors( true );
		$id       = 0;
		for ( $try = 0; $try < 8 && ! $id; $try++ ) {
			$row['booking_code'] = self::generate_code();
			$row['queue_no']     = 1 + (int) $wpdb->get_var( $wpdb->prepare( "SELECT MAX(queue_no) FROM $table WHERE clinic_id = %d AND visit_date = %s", $row['clinic_id'], $row['visit_date'] ) ); // phpcs:ignore WordPress.DB
			if ( $wpdb->insert( $table, $row ) ) {
				$id = (int) $wpdb->insert_id;
			}
		}
		$wpdb->suppress_errors( $suppress );
		return $id;
	}

	public static function set_status( $id, $status ) {
		global $wpdb;
		if ( ! array_key_exists( $status, klinik_labels( 'visit' ) ) ) {
			return false;
		}
		return false !== $wpdb->update( klinik_table( 'visits' ), array( 'status' => $status, 'updated_at' => klinik_now() ), array( 'id' => $id ) );
	}

	public static function for_date( $date, $status = '' ) {
		global $wpdb;
		$v   = klinik_table( 'visits' );
		$p   = klinik_table( 'patients' );
		$sql = $wpdb->prepare(
			"SELECT v.*, p.full_name, p.mrn, p.phone, p.is_verified, p.birth_date, p.gender
			FROM $v v JOIN $p p ON p.id = v.patient_id WHERE v.clinic_id = %d AND v.visit_date = %s", // phpcs:ignore WordPress.DB
			Klinik_Clinics::ctx(),
			$date
		);
		$sql .= $status ? $wpdb->prepare( ' AND v.status = %s', $status ) : '';
		return $wpdb->get_results( "$sql ORDER BY v.queue_no" ); // phpcs:ignore WordPress.DB
	}

	public static function pending_online( $limit = 10 ) {
		global $wpdb;
		$v = klinik_table( 'visits' );
		$p = klinik_table( 'patients' );
		return $wpdb->get_results(
			$wpdb->prepare(
				"SELECT v.*, p.full_name, p.mrn, p.is_verified FROM $v v JOIN $p p ON p.id = v.patient_id
				WHERE v.clinic_id = %d AND v.status = 'pending' AND v.visit_date >= %s ORDER BY v.visit_date, v.queue_no LIMIT %d", // phpcs:ignore WordPress.DB
				Klinik_Clinics::ctx(),
				klinik_today(),
				$limit
			)
		);
	}

	public static function for_patient( $patient_id ) {
		global $wpdb;
		$scope = Klinik_Clinics::patient_scope( 'clinic_id' );
		return $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . klinik_table( 'visits' ) . " WHERE patient_id = %d $scope ORDER BY visit_date DESC, queue_no DESC", $patient_id ), ARRAY_A ); // phpcs:ignore WordPress.DB
	}

	public static function day_load( $date ) {
		global $wpdb;
		$rows  = $wpdb->get_results( $wpdb->prepare( 'SELECT visit_time, COUNT(*) AS n FROM ' . klinik_table( 'visits' ) . ' WHERE clinic_id = %d AND visit_date = %s AND status IN ' . self::ACTIVE . ' GROUP BY visit_time', Klinik_Clinics::ctx(), $date ) ); // phpcs:ignore WordPress.DB
		$load  = array( 'total' => 0, 'slots' => array() );
		foreach ( $rows as $r ) {
			$load['total']              += (int) $r->n;
			$load['slots'][ $r->visit_time ] = (int) $r->n;
		}
		return $load;
	}

	public static function all_slots_for( $date ) {
		$hours = Klinik_Settings::hours_for( $date );
		if ( ! $hours ) {
			return array();
		}
		$step  = max( 5, (int) Klinik_Settings::get( 'slot_minutes' ) );
		$out   = array();
		$start = strtotime( "1970-01-01 {$hours['open']} UTC" );
		$end   = strtotime( "1970-01-01 {$hours['close']} UTC" );
		$from = (string) ( $hours['break_start'] ?? '' );
		$to   = (string) ( $hours['break_end'] ?? '' );
		for ( $t = $start; $t < $end; $t += $step * 60 ) {
			$slot = gmdate( 'H:i', $t );
			if ( '' === $from || '' === $to || $slot < $from || $slot >= $to ) {
				$out[] = $slot;
			}
		}
		return $out;
	}

	/** Slot yang masih bisa dipesan pasien pada suatu tanggal. */
	public static function open_slots( $date ) {
		$load = self::day_load( $date );
		if ( $load['total'] >= (int) Klinik_Settings::get( 'daily_capacity' ) ) {
			return array();
		}
		$cap = (int) Klinik_Settings::get( 'slot_capacity' );
		$now = $date === klinik_today() ? wp_date( 'H:i' ) : '';
		$out = array();
		foreach ( self::all_slots_for( $date ) as $slot ) {
			if ( $slot > $now && ( $load['slots'][ $slot ] ?? 0 ) < $cap ) {
				$out[] = $slot;
			}
		}
		return $out;
	}

	/** @return string pesan kesalahan, atau kosong bila tanggal dapat dipesan. */
	public static function validate_booking( $date, $time ) {
		if ( ! klinik_is_date( $date ) || $date < klinik_today() ) {
			return 'Tanggal kunjungan tidak valid.';
		}
		$limit = ( new DateTimeImmutable( klinik_today(), wp_timezone() ) )->modify( '+' . (int) Klinik_Settings::get( 'booking_days' ) . ' days' )->format( 'Y-m-d' );
		if ( $date > $limit ) {
			return 'Pendaftaran online hanya dibuka sampai ' . klinik_date( $limit ) . '.';
		}
		if ( ! Klinik_Settings::hours_for( $date ) ) {
			return 'Klinik tutup pada tanggal tersebut.';
		}
		if ( ! in_array( $time, self::open_slots( $date ), true ) ) {
			return 'Jam tersebut sudah penuh atau tidak tersedia. Silakan pilih jam lain.';
		}
		return '';
	}

	public static function counts_between( $from, $to, $clinic = 0 ) {
		global $wpdb;
		return $wpdb->get_results( $wpdb->prepare( 'SELECT status, COUNT(*) AS n FROM ' . klinik_table( 'visits' ) . ' WHERE clinic_id = %d AND visit_date BETWEEN %s AND %s GROUP BY status', $clinic ?: Klinik_Clinics::ctx(), $from, $to ), OBJECT_K );
	}

	public static function services_between( $from, $to ) {
		global $wpdb;
		return $wpdb->get_results( $wpdb->prepare( "SELECT service, COUNT(*) AS n FROM " . klinik_table( 'visits' ) . " WHERE clinic_id = %d AND visit_date BETWEEN %s AND %s AND status = 'done' GROUP BY service ORDER BY n DESC", Klinik_Clinics::ctx(), $from, $to ) );
	}
}
