<?php
defined( 'ABSPATH' ) || exit;

class Klinik_Patients {
	/** Kolom yang disimpan terenkripsi. Nama kolom menjadi konteks enkripsi. */
	const ENCRYPTED = array( 'id_number', 'insurance_no', 'allergies', 'chronic_conditions' );

	const MAX_LENGTH = array( 'full_name' => 190, 'email' => 190, 'emergency_name' => 190, 'emergency_relation' => 50, 'phone' => 30, 'emergency_phone' => 30, 'rt_rw' => 20, 'postal_code' => 10 );

	/** Satu definisi field untuk form staf dan form publik. */
	public static function schema() {
		return array(
			'Identitas'              => array(
				array( 'full_name', 'Nama lengkap (sesuai identitas)', 'text', true, 'full' ),
				array( 'id_type', 'Jenis identitas', 'select:id_type', true ),
				array( 'id_number', 'Nomor identitas', 'text', false, '', '16 digit untuk NIK' ),
				array( 'birth_place', 'Tempat lahir', 'text', true ),
				array( 'birth_date', 'Tanggal lahir', 'date', true ),
				array( 'gender', 'Jenis kelamin', 'select:gender', true ),
				array( 'blood_type', 'Golongan darah', 'select:blood', false ),
				array( 'religion', 'Agama', 'select:religion', false ),
				array( 'marital_status', 'Status pernikahan', 'select:marital', false ),
				array( 'education', 'Pendidikan terakhir', 'select:education', false ),
				array( 'occupation', 'Pekerjaan', 'text', false ),
			),
			'Alamat'                 => array(
				array( 'city', 'Kabupaten / kota', 'region:city', true ),
				array( 'district', 'Kecamatan', 'region:district', false ),
				array( 'village', 'Desa / kelurahan', 'text', false, '', 'Boleh ditambah banjar, misalnya: Banjar Tegal, Desa Kerobokan' ),
				array( 'address', 'Alamat (jalan, nomor rumah, banjar)', 'textarea', true, 'full' ),
				array( 'province', 'Provinsi', 'region:province', false ),
				array( 'postal_code', 'Kode pos', 'text', false ),
			),
			'Kontak'                 => array(
				array( 'phone', 'Nomor HP / WhatsApp', 'tel', true ),
				array( 'email', 'Email', 'email', false ),
				array( 'emergency_name', 'Nama kontak darurat', 'text', true ),
				array( 'emergency_relation', 'Hubungan dengan pasien', 'text', false, '', 'Misal: suami, ibu, wali' ),
				array( 'emergency_phone', 'Nomor kontak darurat', 'tel', true ),
			),
			'Penjamin'               => array(
				array( 'payer', 'Cara bayar', 'select:payer', true ),
				array( 'payer_name', 'Nama asuransi', 'text', false ),
				array( 'insurance_no', 'Nomor kartu BPJS / asuransi', 'text', false ),
			),
			'Riwayat kesehatan'      => array(
				array( 'allergies', 'Alergi obat / makanan', 'textarea', false, 'full', 'Tulis “tidak ada” bila tidak memiliki alergi' ),
				array( 'chronic_conditions', 'Penyakit kronis / riwayat penting', 'textarea', false, 'full', 'Misal: hipertensi, diabetes, asma, kehamilan' ),
			),
		);
	}

	/** @return array{0:array,1:array} data bersih dan daftar kesalahan per field. */
	public static function clean( array $raw ) {
		$data   = array();
		$errors = array();
		foreach ( self::schema() as $fields ) {
			foreach ( $fields as $f ) {
				list( $name, $label, $type ) = $f;
				$required = ! empty( $f[3] );
				$value    = isset( $raw[ $name ] ) ? wp_unslash( $raw[ $name ] ) : '';
				$value    = 'textarea' === $type ? sanitize_textarea_field( $value ) : sanitize_text_field( $value );

				if ( 'textarea' !== $type ) { // Nilai melebihi panjang kolom akan ditolak MySQL.
					$value = mb_substr( $value, 0, self::MAX_LENGTH[ $name ] ?? 100 );
				}
				if ( 0 === strpos( $type, 'select:' ) && ! array_key_exists( $value, klinik_labels( substr( $type, 7 ) ) ) ) {
					$value = '';
				}
				if ( $required && '' === $value ) {
					$errors[ $name ] = "$label wajib diisi.";
				}
				$data[ $name ] = $value;
			}
		}

		$data['email'] = sanitize_email( $data['email'] );
		if ( '' !== $data['birth_date'] && ( ! klinik_is_date( $data['birth_date'] ) || $data['birth_date'] > klinik_today() ) ) {
			$errors['birth_date'] = 'Tanggal lahir tidak valid.';
		}
		if ( in_array( $data['id_type'], array( 'ktp', 'kia' ), true ) && ! preg_match( '/^\d{16}$/', $data['id_number'] ) ) {
			$errors['id_number'] = 'NIK harus 16 digit angka.';
		} elseif ( 'paspor' === $data['id_type'] && '' === $data['id_number'] ) {
			$errors['id_number'] = 'Nomor paspor wajib diisi.';
		} elseif ( 'none' === $data['id_type'] ) {
			$data['id_number'] = '';
		}
		foreach ( array( 'phone', 'emergency_phone' ) as $p ) {
			if ( '' !== $data[ $p ] && ! preg_match( '/^\+?[\d\s\-]{8,20}$/', $data[ $p ] ) ) {
				$errors[ $p ] = 'Nomor telepon tidak valid.';
			}
		}
		if ( in_array( $data['payer'], array( 'bpjs', 'asuransi' ), true ) && '' === $data['insurance_no'] ) {
			$errors['insurance_no'] = 'Nomor kartu wajib diisi untuk BPJS / asuransi.';
		}
		if ( 'asuransi' === $data['payer'] && '' === $data['payer_name'] ) {
			$errors['payer_name'] = 'Nama asuransi wajib diisi.';
		}
		return array( $data, $errors );
	}

	public static function get( $id ) {
		global $wpdb;
		$row = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . klinik_table( 'patients' ) . ' WHERE id = %d', $id ), ARRAY_A );
		return $row ? self::decrypt_row( $row ) : null;
	}

	private static function decrypt_row( array $row ) {
		foreach ( self::ENCRYPTED as $col ) {
			$row[ $col ] = Klinik_Crypto::decrypt( $row[ $col ], 'patient:' . $col );
		}
		return $row;
	}

	public static function id_hash( $id_number ) {
		return '' === $id_number ? '' : Klinik_Crypto::blind_index( $id_number );
	}

	/** Dalam klinik aktif; seluruh klinik bila data pasien dibagikan. */
	public static function find_by_id_number( $id_number ) {
		global $wpdb;
		if ( '' === $id_number ) {
			return 0;
		}
		$scope = Klinik_Clinics::patient_scope( 'clinic_id' );
		return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM ' . klinik_table( 'patients' ) . " WHERE id_hash = %s $scope LIMIT 1", self::id_hash( $id_number ) ) ); // phpcs:ignore WordPress.DB
	}

	public static function find_by_mrn( $mrn ) {
		global $wpdb;
		$scope = Klinik_Clinics::patient_scope( 'clinic_id' );
		return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM ' . klinik_table( 'patients' ) . " WHERE mrn = %s $scope LIMIT 1", strtoupper( trim( $mrn ) ) ) ); // phpcs:ignore WordPress.DB
	}

	/** Buat atau perbarui pasien. Nomor RM dibentuk dari id agar selalu unik. */
	public static function save( array $data, $id = 0, array $meta = array() ) {
		global $wpdb;
		$table = klinik_table( 'patients' );
		$row   = array_merge( $data, $meta );
		foreach ( self::ENCRYPTED as $col ) {
			if ( array_key_exists( $col, $row ) ) {
				$row[ $col ] = Klinik_Crypto::encrypt( $row[ $col ], 'patient:' . $col );
			} elseif ( ! $id ) {
				$row[ $col ] = '';
			}
		}
		if ( array_key_exists( 'id_number', $data ) ) {
			$row['id_hash'] = self::id_hash( $data['id_number'] );
		}
		$row['updated_at'] = klinik_now();

		if ( $id ) {
			$wpdb->update( $table, $row, array( 'id' => $id ) );
			return (int) $id;
		}
		$row['clinic_id']  = Klinik_Clinics::ctx();
		$row['created_at'] = $row['updated_at'];
		$row['created_by'] = get_current_user_id();
		if ( ! $wpdb->insert( $table, $row ) ) {
			return 0;
		}
		$id = (int) $wpdb->insert_id;
		$wpdb->update( $table, array( 'mrn' => Klinik_Settings::get( 'mrn_prefix' ) . str_pad( (string) $id, 6, '0', STR_PAD_LEFT ) ), array( 'id' => $id ) );
		return $id;
	}

	/** Pencarian: nama, No. RM, telepon, atau NIK persis. Hanya kolom ringkas yang dibaca. */
	public static function search( $q, $page = 1, $per = 25, $status = 'active' ) {
		global $wpdb;
		$t     = klinik_table( 'patients' );
		$v     = klinik_table( 'visits' );
		$where = array( $wpdb->prepare( 'p.is_active = %d', 'active' === $status ? 1 : 0 ) . Klinik_Clinics::patient_scope( 'p.clinic_id' ) );
		$q     = trim( $q );
		if ( '' !== $q ) {
			$like    = '%' . $wpdb->esc_like( $q ) . '%';
			$where[] = $wpdb->prepare( '(p.full_name LIKE %s OR p.mrn LIKE %s OR p.phone LIKE %s OR p.id_hash = %s)', $like, $like, $like, self::id_hash( $q ) );
		}
		$w     = implode( ' AND ', $where );
		$total = (int) $wpdb->get_var( "SELECT COUNT(*) FROM $t p WHERE $w" ); // phpcs:ignore WordPress.DB
		$rows  = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT p.id, p.clinic_id, p.mrn, p.full_name, p.birth_date, p.gender, p.phone, p.payer, p.is_verified
				FROM $t p WHERE $w ORDER BY p.id DESC LIMIT %d OFFSET %d", // phpcs:ignore WordPress.DB
				$per,
				( $page - 1 ) * $per
			)
		);
		// Kunjungan terakhir untuk satu halaman sekaligus, bukan satu subkueri per baris.
		$last = array();
		if ( $rows ) {
			$ids = implode( ',', array_map( 'intval', wp_list_pluck( $rows, 'id' ) ) );
			foreach ( (array) $wpdb->get_results( "SELECT patient_id, MAX(visit_date) AS d FROM $v WHERE patient_id IN ($ids) AND status = 'done' GROUP BY patient_id" ) as $r ) { // phpcs:ignore WordPress.DB
				$last[ (int) $r->patient_id ] = $r->d;
			}
		}
		foreach ( $rows as $row ) {
			$row->last_visit = $last[ (int) $row->id ] ?? null;
		}
		return array( $rows, $total );
	}
}
