<?php
defined( 'ABSPATH' ) || exit;

/** Pengingat email harian per klinik. Isinya sengaja tanpa diagnosis, keluhan, atau alasan kontrol. */
class Klinik_Reminders {
	public static function run() {
		if ( ! Klinik_Crypto::ready() ) {
			return;
		}
		foreach ( Klinik_Clinics::all( true ) as $clinic ) {
			Klinik_Clinics::set_context( $clinic['id'] );
			if ( Klinik_Settings::get( 'reminder_on' ) ) {
				self::run_clinic( $clinic );
			}
		}
	}

	private static function run_clinic( array $clinic ) {
		global $wpdb;
		$f      = klinik_table( 'followups' );
		$v      = klinik_table( 'visits' );
		$p      = klinik_table( 'patients' );
		$target = ( new DateTimeImmutable( klinik_today(), wp_timezone() ) )->modify( '+' . (int) Klinik_Settings::get( 'reminder_days' ) . ' days' )->format( 'Y-m-d' );
		$name   = $clinic['name'];
		$link   = klinik_page_url( 'register', $clinic['slug'] );

		$due = $wpdb->get_results( $wpdb->prepare( "SELECT f.id, f.due_date, p.full_name, p.email FROM $f f JOIN $p p ON p.id = f.patient_id WHERE f.clinic_id = %d AND f.status = 'scheduled' AND f.due_date = %s AND f.reminder_sent_at IS NULL AND p.email <> ''", $clinic['id'], $target ) ); // phpcs:ignore WordPress.DB
		foreach ( $due as $row ) {
			$body = "Halo {$row->full_name},\n\nIni pengingat jadwal kontrol Anda di {$name} pada " . klinik_date( $row->due_date, true ) . ".\nSilakan daftar di {$link} atau hubungi klinik.\n\nSalam,\n{$name}";
			if ( klinik_mail( $row->email, "Pengingat kontrol di {$name}", $body ) ) {
				$wpdb->update( $f, array( 'reminder_sent_at' => klinik_now() ), array( 'id' => $row->id ) );
			}
		}

		$visits = $wpdb->get_results( $wpdb->prepare( "SELECT v.id, v.visit_date, v.visit_time, v.queue_no, p.full_name, p.email FROM $v v JOIN $p p ON p.id = v.patient_id WHERE v.clinic_id = %d AND v.status = 'confirmed' AND v.visit_date = %s AND v.reminder_sent_at IS NULL AND p.email <> ''", $clinic['id'], $target ) ); // phpcs:ignore WordPress.DB
		foreach ( $visits as $row ) {
			$body = "Halo {$row->full_name},\n\nIni pengingat kunjungan Anda di {$name} pada " . klinik_date( $row->visit_date, true ) . " pukul {$row->visit_time}, antrean nomor {$row->queue_no}.\n\nSalam,\n{$name}";
			if ( klinik_mail( $row->email, "Pengingat kunjungan di {$name}", $body ) ) {
				$wpdb->update( $v, array( 'reminder_sent_at' => klinik_now() ), array( 'id' => $row->id ) );
			}
		}
	}
}
