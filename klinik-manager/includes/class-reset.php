<?php
defined( 'ABSPATH' ) || exit;

/**
 * Reset data satu klinik oleh administrator website, hanya sesudah disetujui
 * pengelola klinik itu.
 *
 * Alur: administrator mengajukan (cakupan + alasan) → pengelola klinik menyetujui
 * dengan mengetik nama klinik → administrator menjalankan dengan mengetik HAPUS.
 * Pengaju tidak bisa menyetujui permintaannya sendiri. Permintaan kedaluwarsa 7 hari
 * bila belum disetujui, dan persetujuan berlaku 72 jam. Jejak akses tidak pernah ikut
 * dihapus; setiap langkah tercatat di sana.
 */
class Klinik_Reset {
	const OPTION       = 'klinik_reset_requests';
	const PENDING_TTL  = 7 * DAY_IN_SECONDS;
	const APPROVED_TTL = 3 * DAY_IN_SECONDS;

	/**
	 * Cakupan. Cakupan yang lebih luas otomatis mencakup yang di bawahnya agar
	 * tidak ada data yatim (misalnya rekam medis tanpa kunjungan).
	 */
	const SCOPES = array(
		'queue'     => array( 'Antrean dan pendaftaran', 'Kunjungan yang belum punya rekam medis: antrean hari ini, pendaftaran online, batal, dan tidak hadir.', array() ),
		'followups' => array( 'Kontrol kembali', 'Semua jadwal kontrol dan pengingatnya.', array() ),
		'history'   => array( 'Riwayat kunjungan dan rekam medis', 'Semua kunjungan, rekam medis beserta revisinya, dan jadwal kontrol. Laporan klinik ikut kosong.', array( 'queue', 'followups' ) ),
		'patients'  => array( 'Data pasien', 'Data diri pasien klinik ini beserta semua data di atas. Akun portal pasien dilepas dari datanya.', array( 'queue', 'followups', 'history' ) ),
	);

	const STATUS = array(
		'pending'   => 'Menunggu persetujuan klinik',
		'approved'  => 'Disetujui, siap dijalankan',
		'rejected'  => 'Ditolak klinik',
		'done'      => 'Sudah dijalankan',
		'cancelled' => 'Dibatalkan',
		'expired'   => 'Kedaluwarsa',
	);

	/** @return array<string,array> */
	public static function all() {
		$rows    = (array) get_option( self::OPTION, array() );
		$changed = false;
		$now     = time();
		foreach ( $rows as $id => $r ) {
			if ( 'pending' === $r['status'] && $now - $r['requested_at'] > self::PENDING_TTL ) {
				$rows[ $id ]['status'] = 'expired';
				$changed               = true;
			} elseif ( 'approved' === $r['status'] && $now - $r['approved_at'] > self::APPROVED_TTL ) {
				$rows[ $id ]['status'] = 'expired';
				$changed               = true;
			}
		}
		if ( $changed ) {
			update_option( self::OPTION, $rows, false );
		}
		uasort(
			$rows,
			static function ( $a, $b ) {
				return $b['requested_at'] <=> $a['requested_at'];
			}
		);
		return $rows;
	}

	public static function get( $id ) {
		$rows = self::all();
		return $rows[ $id ] ?? null;
	}

	private static function put( array $row ) {
		$rows               = (array) get_option( self::OPTION, array() );
		$rows[ $row['id'] ] = $row;
		if ( count( $rows ) > 60 ) {
			uasort(
				$rows,
				static function ( $a, $b ) {
					return $b['requested_at'] <=> $a['requested_at'];
				}
			);
			$rows = array_slice( $rows, 0, 60, true );
		}
		update_option( self::OPTION, $rows, false );
	}

	/** Lengkapi cakupan dengan yang tercakup otomatis. */
	public static function expand( array $scopes ) {
		$out = array();
		foreach ( $scopes as $s ) {
			if ( isset( self::SCOPES[ $s ] ) ) {
				$out[] = $s;
				$out   = array_merge( $out, self::SCOPES[ $s ][2] );
			}
		}
		return array_values( array_intersect( array_keys( self::SCOPES ), array_unique( $out ) ) );
	}

	/** Pengelola yang berwenang menyetujui untuk klinik ini. @return WP_User[] */
	public static function authorities( $clinic_id ) {
		$out = array();
		foreach ( get_users( array( 'role' => 'klinik_pengelola' ) ) as $u ) {
			if ( in_array( (int) $clinic_id, Klinik_Clinics::user_ids( $u->ID ), true ) && ! get_user_meta( $u->ID, 'klinik_disabled', true ) ) {
				$out[] = $u;
			}
		}
		return $out;
	}

	public static function is_authority( $clinic_id, $user_id = 0 ) {
		$user_id = $user_id ?: get_current_user_id();
		foreach ( self::authorities( $clinic_id ) as $u ) {
			if ( (int) $u->ID === (int) $user_id ) {
				return true;
			}
		}
		return false;
	}

	/** Jumlah data yang akan terhapus, untuk ditampilkan sebelum disetujui. */
	public static function counts( $clinic_id, array $scopes ) {
		global $wpdb;
		$scopes  = self::expand( $scopes );
		$visits  = klinik_table( 'visits' );
		$records = klinik_table( 'records' );
		$out     = array();
		// phpcs:disable WordPress.DB
		if ( in_array( 'history', $scopes, true ) ) {
			$out['Kunjungan']   = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $visits WHERE clinic_id = %d", $clinic_id ) );
			$out['Rekam medis'] = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $records WHERE clinic_id = %d", $clinic_id ) );
		} elseif ( in_array( 'queue', $scopes, true ) ) {
			$out['Antrean dan pendaftaran'] = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $visits WHERE clinic_id = %d AND id NOT IN (SELECT visit_id FROM $records)", $clinic_id ) );
		}
		if ( in_array( 'followups', $scopes, true ) ) {
			$out['Kontrol kembali'] = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . klinik_table( 'followups' ) . ' WHERE clinic_id = %d', $clinic_id ) );
		}
		if ( in_array( 'patients', $scopes, true ) ) {
			list( $ids, $kept ) = self::patient_split( $clinic_id );
			$out['Pasien']       = count( $ids );
			if ( $kept ) {
				$out['Pasien dilewati (punya data di klinik lain)'] = $kept;
			}
		}
		// phpcs:enable
		return $out;
	}

	/** Pasien klinik ini yang aman dihapus, dan jumlah yang dilewati karena dipakai klinik lain. */
	private static function patient_split( $clinic_id ) {
		global $wpdb;
		$p   = klinik_table( 'patients' );
		$ids = array_map( 'intval', (array) $wpdb->get_col( $wpdb->prepare( "SELECT id FROM $p WHERE clinic_id = %d", $clinic_id ) ) ); // phpcs:ignore WordPress.DB
		if ( ! $ids ) {
			return array( array(), 0 );
		}
		$in   = implode( ',', $ids );
		$used = array();
		foreach ( array( 'visits', 'records', 'followups' ) as $t ) {
			$used = array_merge( $used, array_map( 'intval', (array) $wpdb->get_col( $wpdb->prepare( 'SELECT DISTINCT patient_id FROM ' . klinik_table( $t ) . " WHERE clinic_id <> %d AND patient_id IN ($in)", $clinic_id ) ) ) ); // phpcs:ignore WordPress.DB
		}
		$used = array_unique( $used );
		return array( array_values( array_diff( $ids, $used ) ), count( $used ) );
	}

	public static function request( $clinic_id, array $scopes, $reason ) {
		$scopes = self::expand( $scopes );
		$row    = array(
			'id'           => strtolower( wp_generate_password( 10, false ) ),
			'clinic_id'    => (int) $clinic_id,
			'scopes'       => $scopes,
			'reason'       => $reason,
			'status'       => 'pending',
			'requested_by' => get_current_user_id(),
			'requested_at' => time(),
			'approved_by'  => 0,
			'approved_at'  => 0,
			'note'         => '',
			'done_at'      => 0,
			'result'       => array(),
		);
		self::put( $row );
		self::log( 'reset_request', $row );
		self::notify( $row );
		return $row;
	}

	/** Beri tahu pengelola klinik lewat email. Tidak memuat data pasien. */
	private static function notify( array $row ) {
		$clinic = Klinik_Clinics::get( $row['clinic_id'] );
		$labels = array_map(
			static function ( $s ) {
				return '- ' . self::SCOPES[ $s ][0];
			},
			$row['scopes']
		);
		$link   = add_query_arg( 'hal', 'klinik-reset', klinik_page_url( 'staff' ) );
		foreach ( self::authorities( $row['clinic_id'] ) as $u ) {
			klinik_mail(
				$u->user_email,
				'Permintaan reset data ' . ( $clinic ? $clinic['name'] : 'klinik' ),
				"Administrator website meminta penghapusan data berikut:\n" . implode( "\n", $labels ) . "\n\nAlasan: {$row['reason']}\n\nData tidak akan dihapus tanpa persetujuan pengelola klinik. Tinjau dan setujui atau tolak di:\n$link\n\nPermintaan berlaku 7 hari."
			);
		}
	}

	public static function decide( $id, $approve, $note = '' ) {
		$row = self::get( $id );
		if ( ! $row || 'pending' !== $row['status'] ) {
			return 'Permintaan tidak lagi menunggu persetujuan.';
		}
		if ( ! self::is_authority( $row['clinic_id'] ) ) {
			return 'Hanya pengelola klinik ini yang bisa memutuskan.';
		}
		if ( (int) $row['requested_by'] === get_current_user_id() ) {
			return 'Pengaju tidak bisa menyetujui permintaannya sendiri.';
		}
		$row['status']      = $approve ? 'approved' : 'rejected';
		$row['approved_by'] = get_current_user_id();
		$row['approved_at'] = time();
		$row['note']        = $note;
		self::put( $row );
		self::log( $approve ? 'reset_approve' : 'reset_reject', $row );
		return '';
	}

	public static function cancel( $id ) {
		$row = self::get( $id );
		if ( ! $row || ! in_array( $row['status'], array( 'pending', 'approved' ), true ) ) {
			return 'Permintaan tidak bisa dibatalkan.';
		}
		$row['status'] = 'cancelled';
		self::put( $row );
		self::log( 'reset_cancel', $row );
		return '';
	}

	/** Menjalankan reset yang sudah disetujui. @return string pesan galat, kosong bila berhasil. */
	public static function execute( $id ) {
		global $wpdb;
		$row = self::get( $id );
		if ( ! $row || 'approved' !== $row['status'] ) {
			return 'Reset hanya bisa dijalankan sesudah disetujui pengelola klinik dan sebelum kedaluwarsa.';
		}
		$cid     = (int) $row['clinic_id'];
		$scopes  = self::expand( $row['scopes'] );
		$visits  = klinik_table( 'visits' );
		$records = klinik_table( 'records' );
		$result  = array();
		$patient_ids = array();
		if ( in_array( 'patients', $scopes, true ) ) {
			list( $patient_ids, $kept ) = self::patient_split( $cid );
			if ( $kept ) {
				$result['Pasien dilewati'] = $kept;
			}
		}
		// phpcs:disable WordPress.DB
		if ( in_array( 'history', $scopes, true ) ) {
			$result['Revisi rekam medis'] = (int) $wpdb->query( $wpdb->prepare( 'DELETE FROM ' . klinik_table( 'record_revisions' ) . " WHERE record_id IN (SELECT id FROM $records WHERE clinic_id = %d)", $cid ) );
			$result['Rekam medis']        = (int) $wpdb->query( $wpdb->prepare( "DELETE FROM $records WHERE clinic_id = %d", $cid ) );
			$result['Kunjungan']          = (int) $wpdb->query( $wpdb->prepare( "DELETE FROM $visits WHERE clinic_id = %d", $cid ) );
		} elseif ( in_array( 'queue', $scopes, true ) ) {
			$result['Antrean dan pendaftaran'] = (int) $wpdb->query( $wpdb->prepare( "DELETE FROM $visits WHERE clinic_id = %d AND id NOT IN (SELECT visit_id FROM $records)", $cid ) );
		}
		if ( in_array( 'followups', $scopes, true ) ) {
			$result['Kontrol kembali'] = (int) $wpdb->query( $wpdb->prepare( 'DELETE FROM ' . klinik_table( 'followups' ) . ' WHERE clinic_id = %d', $cid ) );
		}
		if ( $patient_ids ) {
			$in = implode( ',', array_map( 'intval', $patient_ids ) );
			// Data pasien ini di klinik sendiri sudah terhapus di atas; sisa yang tertinggal (bila ada) ikut dibersihkan.
			$wpdb->query( "DELETE FROM $visits WHERE patient_id IN ($in)" );
			$wpdb->query( 'DELETE FROM ' . klinik_table( 'followups' ) . " WHERE patient_id IN ($in)" );
			$result['Pasien'] = (int) $wpdb->query( 'DELETE FROM ' . klinik_table( 'patients' ) . " WHERE id IN ($in)" );
			foreach ( $patient_ids as $pid ) {
				foreach ( Klinik_Portal::accounts_of( $pid ) as $u ) {
					delete_user_meta( $u->ID, 'klinik_patient_id', (string) $pid );
				}
			}
		}
		// phpcs:enable
		$row['status']  = 'done';
		$row['done_at'] = time();
		$row['result']  = $result;
		self::put( $row );
		self::log( 'reset_clinic', $row );
		wp_cache_flush();
		return '';
	}

	/** Catat di jejak akses klinik yang bersangkutan. */
	private static function log( $action, array $row ) {
		$prev = Klinik_Clinics::ctx();
		Klinik_Clinics::set_context( $row['clinic_id'] );
		Klinik_Audit::log( $action, 0, (int) array_sum( (array) $row['result'] ) );
		Klinik_Clinics::set_context( $prev );
	}

	/** Permintaan yang perlu diputuskan pengguna ini (untuk pemberitahuan). */
	public static function waiting_for_me() {
		$out = array();
		if ( ! current_user_can( 'klinik_manage_settings' ) ) {
			return $out;
		}
		foreach ( self::all() as $row ) {
			if ( 'pending' === $row['status'] && (int) $row['requested_by'] !== get_current_user_id() && self::is_authority( $row['clinic_id'] ) ) {
				$out[] = $row;
			}
		}
		return $out;
	}
}
