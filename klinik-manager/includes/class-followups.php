<?php
defined( 'ABSPATH' ) || exit;

/** Jadwal kunjungan kembali / kontrol. */
class Klinik_Followups {
	const OPEN = "('scheduled','contacted')";

	private static function hydrate( array $row ) {
		$row['reason'] = Klinik_Crypto::decrypt( $row['reason'], 'followup:reason' );
		return $row;
	}

	public static function get( $id ) {
		global $wpdb;
		$row = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . klinik_table( 'followups' ) . ' WHERE id = %d', $id ), ARRAY_A );
		return $row ? self::hydrate( $row ) : null;
	}

	public static function for_record( $record_id ) {
		global $wpdb;
		$row = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . klinik_table( 'followups' ) . ' WHERE record_id = %d AND status IN ' . self::OPEN . ' ORDER BY id DESC LIMIT 1', $record_id ), ARRAY_A ); // phpcs:ignore WordPress.DB
		return $row ? self::hydrate( $row ) : null;
	}

	public static function for_patient( $patient_id ) {
		global $wpdb;
		$scope = Klinik_Clinics::patient_scope( 'clinic_id' );
		$rows  = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . klinik_table( 'followups' ) . " WHERE patient_id = %d $scope ORDER BY due_date DESC", $patient_id ), ARRAY_A ); // phpcs:ignore WordPress.DB
		return array_map( array( __CLASS__, 'hydrate' ), $rows );
	}

	/** Simpan jadwal dari form pemeriksaan. Tanggal kosong membatalkan jadwal terbuka. */
	public static function sync_for_record( array $visit, $record_id, $date, $reason ) {
		global $wpdb;
		$table   = klinik_table( 'followups' );
		$current = self::for_record( $record_id );
		if ( ! klinik_is_date( $date ) ) {
			if ( $current ) {
				$wpdb->update( $table, array( 'status' => 'cancelled' ), array( 'id' => $current['id'] ) );
			}
			return;
		}
		$data = array( 'due_date' => $date, 'reason' => Klinik_Crypto::encrypt( $reason, 'followup:reason' ) );
		if ( $current ) {
			if ( $current['due_date'] !== $date ) {
				$data['reminder_sent_at'] = null;
			}
			$wpdb->update( $table, $data, array( 'id' => $current['id'] ) );
			return;
		}
		$wpdb->insert(
			$table,
			$data + array(
				'clinic_id'  => $visit['clinic_id'],
				'patient_id' => $visit['patient_id'],
				'record_id'  => $record_id,
				'doctor_id'  => get_current_user_id(),
				'status'     => 'scheduled',
				'created_at' => klinik_now(),
				'created_by' => get_current_user_id(),
			)
		);
	}

	public static function create_manual( $patient_id, $date, $reason ) {
		global $wpdb;
		return $wpdb->insert(
			klinik_table( 'followups' ),
			array(
				'clinic_id'  => Klinik_Clinics::ctx(),
				'patient_id' => $patient_id,
				'due_date'   => $date,
				'reason'     => Klinik_Crypto::encrypt( $reason, 'followup:reason' ),
				'status'     => 'scheduled',
				'created_at' => klinik_now(),
				'created_by' => get_current_user_id(),
			)
		);
	}

	public static function set_status( $id, $status ) {
		global $wpdb;
		$data = array( 'status' => $status );
		if ( 'contacted' === $status ) {
			$data['contacted_at'] = klinik_now();
			$data['contacted_by'] = get_current_user_id();
		}
		return $wpdb->update( klinik_table( 'followups' ), $data, array( 'id' => $id ) );
	}

	public static function attach_visit( $followup_id, $visit_id ) {
		global $wpdb;
		$wpdb->update( klinik_table( 'followups' ), array( 'status' => 'booked', 'visit_id' => $visit_id ), array( 'id' => $followup_id ) );
	}

	/** Pasien mendaftar sendiri: hubungkan ke jadwal kontrol terbuka yang paling dekat. */
	public static function link_open( $patient_id, $visit_id ) {
		global $wpdb;
		$id = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM ' . klinik_table( 'followups' ) . ' WHERE clinic_id = %d AND patient_id = %d AND status IN ' . self::OPEN . ' ORDER BY due_date ASC LIMIT 1', Klinik_Clinics::ctx(), $patient_id ) ); // phpcs:ignore WordPress.DB
		if ( $id ) {
			self::attach_visit( $id, $visit_id );
		}
	}

	public static function close_for_visit( $visit_id ) {
		global $wpdb;
		$wpdb->update( klinik_table( 'followups' ), array( 'status' => 'done' ), array( 'visit_id' => $visit_id, 'status' => 'booked' ) );
	}

	/** Kembali ke terjadwal bila kunjungan yang terhubung batal atau tidak hadir. */
	public static function release_visit( $visit_id ) {
		global $wpdb;
		$wpdb->update( klinik_table( 'followups' ), array( 'status' => 'scheduled', 'visit_id' => 0 ), array( 'visit_id' => $visit_id, 'status' => 'booked' ) );
	}

	/**
	 * @param string $scope overdue | upcoming | booked | closed
	 */
	public static function listing( $scope, $days = 30, $limit = 100 ) {
		global $wpdb;
		$f     = klinik_table( 'followups' );
		$p     = klinik_table( 'patients' );
		$today = klinik_today();
		$until = ( new DateTimeImmutable( $today, wp_timezone() ) )->modify( "+$days days" )->format( 'Y-m-d' );
		switch ( $scope ) {
			case 'overdue':
				$where = $wpdb->prepare( 'f.status IN ' . self::OPEN . ' AND f.due_date < %s', $today ); // phpcs:ignore WordPress.DB
				$order = 'f.due_date ASC';
				break;
			case 'booked':
				$where = "f.status = 'booked'";
				$order = 'f.due_date ASC';
				break;
			case 'closed':
				$where = "f.status IN ('done','cancelled')";
				$order = 'f.due_date DESC';
				break;
			default:
				$where = $wpdb->prepare( 'f.status IN ' . self::OPEN . ' AND f.due_date BETWEEN %s AND %s', $today, $until ); // phpcs:ignore WordPress.DB
				$order = 'f.due_date ASC';
		}
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT f.*, p.full_name, p.mrn, p.phone, p.email FROM $f f JOIN $p p ON p.id = f.patient_id WHERE f.clinic_id = %d AND $where ORDER BY $order LIMIT %d", Klinik_Clinics::ctx(), $limit ), ARRAY_A ); // phpcs:ignore WordPress.DB
		return array_map( array( __CLASS__, 'hydrate' ), $rows );
	}

	public static function wa_message( array $row ) {
		return strtr(
			(string) Klinik_Settings::get( 'wa_template' ),
			array(
				'{nama}'    => $row['full_name'],
				'{klinik}'  => Klinik_Clinics::name( $row['clinic_id'] ),
				'{tanggal}' => klinik_date( $row['due_date'], true ),
				'{tautan}'  => klinik_page_url( 'register', (string) ( Klinik_Clinics::get( $row['clinic_id'] )['slug'] ?? '' ) ),
			)
		);
	}
}
