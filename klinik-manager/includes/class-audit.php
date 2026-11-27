<?php
defined( 'ABSPATH' ) || exit;

/** Jejak akses data pasien. Tidak bisa diubah; hanya Administrator yang bisa menghapus. */
class Klinik_Audit {
	const LABELS = array(
		'view_patient'     => 'Membuka data pasien',
		'create_patient'   => 'Menambah pasien',
		'update_patient'   => 'Mengubah data pasien',
		'view_record'      => 'Membuka rekam medis',
		'save_record'      => 'Menyimpan draf rekam medis',
		'finalize_record'  => 'Memfinalkan rekam medis',
		'amend_record'     => 'Mengoreksi rekam medis final',
		'print_record'     => 'Mencetak ringkasan medis',
		'online_register'  => 'Pendaftaran online',
		'create_visit'     => 'Membuat kunjungan',
		'update_visit'     => 'Mengubah status kunjungan',
		'update_followup'  => 'Mengubah jadwal kontrol',
		'update_settings'  => 'Mengubah pengaturan',
		'update_clinic'    => 'Mengubah daftar klinik',
		'clear_audit'      => 'Menghapus jejak akses',
		'reset_request'    => 'Mengajukan reset data klinik',
		'save_askep'       => 'Menyimpan asuhan keperawatan',
		'export_report'    => 'Mengunduh laporan praktik',
		'reset_approve'    => 'Menyetujui reset data klinik',
		'reset_reject'     => 'Menolak reset data klinik',
		'reset_cancel'     => 'Membatalkan permintaan reset',
		'reset_clinic'     => 'Menjalankan reset data klinik',
		'user_create'      => 'Membuat akun pengguna',
		'user_update'      => 'Mengubah akun pengguna',
		'user_status'      => 'Mengubah status akun',
		'user_remove'      => 'Mengeluarkan pengguna dari klinik',
		'user_reset'       => 'Mengirim tautan atur sandi',
		'patient_unlink'   => 'Memutus akun pasien dari berkas',
		'create_link_code' => 'Membuat kode akun pasien',
		'link_account'     => 'Menghubungkan akun pasien',
		'patient_view'     => 'Pasien membuka portal',
		'patient_booking'  => 'Pasien mendaftar lewat portal',
		'patient_cancel'   => 'Pasien membatalkan kunjungan',
	);

	public static function log( $action, $patient_id = 0, $object_id = 0 ) {
		global $wpdb;
		$wpdb->insert(
			klinik_table( 'audit' ),
			array(
				'clinic_id'  => Klinik_Clinics::ctx(),
				'user_id'    => get_current_user_id(),
				'action'     => $action,
				'patient_id' => (int) $patient_id,
				'object_id'  => (int) $object_id,
				'ip'         => isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '',
				'created_at' => klinik_now(),
			)
		);
	}

	/**
	 * Hapus jejak klinik aktif. Catatan penghapusan sendiri tidak ikut terhapus,
	 * agar akuntabilitas tetap terbukti (UU PDP Pasal 47).
	 *
	 * @param int $days Hapus yang lebih tua dari sekian hari; 0 berarti semua.
	 * @return int Jumlah baris yang dihapus.
	 */
	public static function clear( $days ) {
		global $wpdb;
		$t     = klinik_table( 'audit' );
		$sql   = $wpdb->prepare( "DELETE FROM $t WHERE clinic_id = %d AND action <> 'clear_audit'", Klinik_Clinics::ctx() ); // phpcs:ignore WordPress.DB
		if ( $days ) {
			$cutoff = gmdate( 'Y-m-d H:i:s', current_time( 'timestamp' ) - $days * DAY_IN_SECONDS ); // phpcs:ignore WordPress.DateTime
			$sql   .= $wpdb->prepare( ' AND created_at < %s', $cutoff );
		}
		$count = (int) $wpdb->query( $sql ); // phpcs:ignore WordPress.DB
		self::log( 'clear_audit', 0, $count );
		return $count;
	}

	/** Arsip CSV klinik aktif, sebelum dihapus. */
	public static function export_csv() {
		global $wpdb;
		$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . klinik_table( 'audit' ) . ' WHERE clinic_id = %d ORDER BY id DESC', Klinik_Clinics::ctx() ) );
		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="jejak-akses-' . klinik_today() . '.csv"' );
		$out  = fopen( 'php://output', 'w' );
		$safe = static function ( $v ) { // Cegah formula saat dibuka di spreadsheet.
			return preg_match( '/^[=+\-@]/', (string) $v ) ? "'" . $v : $v;
		};
		fputcsv( $out, array( 'Waktu', 'Pengguna', 'Aktivitas', 'Pasien', 'Objek', 'IP' ) );
		foreach ( $rows as $l ) {
			$user = get_userdata( $l->user_id );
			fputcsv( $out, array( $l->created_at, $safe( $user ? $user->display_name : 'Pendaftar online' ), self::LABELS[ $l->action ] ?? $l->action, $l->patient_id, $l->object_id, $l->ip ) );
		}
		exit;
	}

	public static function recent( $page = 1, $per = 50, $patient_id = 0 ) {
		global $wpdb;
		$t     = klinik_table( 'audit' );
		$where = $patient_id ? $wpdb->prepare( 'WHERE patient_id = %d', $patient_id ) : $wpdb->prepare( 'WHERE clinic_id = %d', Klinik_Clinics::ctx() );
		$total = (int) $wpdb->get_var( "SELECT COUNT(*) FROM $t $where" ); // phpcs:ignore WordPress.DB
		$rows  = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM $t $where ORDER BY id DESC LIMIT %d OFFSET %d", $per, ( $page - 1 ) * $per ) ); // phpcs:ignore WordPress.DB
		return array( $rows, $total );
	}
}
