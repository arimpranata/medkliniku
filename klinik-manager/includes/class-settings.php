<?php
defined( 'ABSPATH' ) || exit;

/** Opsi global disimpan di wp_options; selebihnya milik tiap klinik. */
class Klinik_Settings {
	const OPTION  = 'klinik_settings';
	const GLOBALS = array( 'share_patients', 'consent_text', 'wa_template', 'org_name', 'org_logo', 'org_accent', 'white_label' );

	public static function defaults() {
		$weekday = array( 'open' => '08:00', 'close' => '20:00', 'closed' => 0 );
		return array(
			'clinic_name'     => '',
			'address'         => '',
			'phone'           => '',
			'whatsapp'        => '',
			'email'           => get_option( 'admin_email' ),
			'mrn_prefix'      => 'RM-',
			'tagline'         => '',
			'logo_url'        => '',
			'accent'          => '',
			'login_title'     => '',
			'login_text'      => '',
			'login_bg'        => '',
			'footer_text'     => '',
			'website'         => '',
			'instagram'       => '',
			'facebook'        => '',
			'maps_url'        => '',
			'queue_message'   => '',
			'practitioner_name'    => '',
			'practitioner_sipp'    => '',
			'practitioner_address' => '',
			'report_to'            => '',
			'report_city'          => 'Denpasar',
			'temp_closed'     => 0,
			'temp_message'    => '',
			'org_name'        => '',
			'org_logo'        => '',
			'org_accent'      => '#021d3d',
			'white_label'     => 0,
			'services'        => "Pemeriksaan Umum | Konsultasi dan pemeriksaan keluhan sehari-hari\nKesehatan Ibu & Anak | Pemeriksaan kehamilan, tumbuh kembang, dan KB\nImunisasi | Imunisasi anak dan dewasa sesuai jadwal\nPenyakit Kronis | Kontrol rutin hipertensi, diabetes, dan kolesterol\nSurat Keterangan Sehat | Pemeriksaan untuk keperluan kerja dan sekolah\nTindakan Ringan | Perawatan luka, jahit luka, dan injeksi",
			'hours'           => array(
				1 => $weekday,
				2 => $weekday,
				3 => $weekday,
				4 => $weekday,
				5 => $weekday,
				6 => array( 'open' => '08:00', 'close' => '14:00', 'closed' => 0 ),
				7 => array( 'open' => '', 'close' => '', 'closed' => 1 ),
			),
			'holidays'        => '',
			'slot_minutes'    => 30,
			'slot_capacity'   => 3,
			'daily_capacity'  => 40,
			'booking_days'    => 14,
			'reminder_on'     => 1,
			'reminder_days'   => 1,
			'share_patients'  => 0,
			'wa_template'     => 'Halo {nama}, kami dari {klinik}. Jadwal kontrol Anda pada {tanggal}. Silakan daftar di {tautan} atau balas pesan ini.',
			'consent_text'    => 'Saya menyetujui klinik mengumpulkan dan mengolah data pribadi serta data kesehatan saya untuk keperluan pelayanan kesehatan, sesuai ketentuan perlindungan data pribadi dan rekam medis. Saya menyatakan data yang saya isi benar.',
		);
	}

	public static function seed() {
		if ( false === get_option( self::OPTION ) ) {
			add_option( self::OPTION, array_intersect_key( self::defaults(), array_flip( self::GLOBALS ) ) );
		}
	}

	public static function globals() {
		$defaults = array_intersect_key( self::defaults(), array_flip( self::GLOBALS ) );
		return array_intersect_key( wp_parse_args( (array) get_option( self::OPTION, array() ), $defaults ), $defaults );
	}

	/** Pengaturan satu klinik beserta opsi global. Tanpa argumen: klinik konteks. */
	public static function all( $clinic = 0 ) {
		$row = Klinik_Clinics::get( $clinic ?: Klinik_Clinics::ctx() );
		$out = wp_parse_args( self::globals(), wp_parse_args( $row ? $row['settings'] : array(), self::defaults() ) );

		$out['clinic_name'] = $row ? $row['name'] : get_bloginfo( 'name' );
		return $out;
	}

	public static function get( $key, $clinic = 0 ) {
		$all = self::all( $clinic );
		return $all[ $key ] ?? null;
	}

	/**
	 * Layanan klinik. Format per baris: Nama | deskripsi | estimasi biaya (opsional).
	 *
	 * @return array<int,array{name:string,desc:string,price:string}>
	 */
	public static function services( $clinic = 0 ) {
		$out = array();
		foreach ( preg_split( '/\R/', (string) self::get( 'services', $clinic ) ) as $line ) {
			$parts = array_map( 'trim', explode( '|', $line, 3 ) );
			if ( '' !== $parts[0] ) {
				$out[] = array(
					'name'  => $parts[0],
					'desc'  => isset( $parts[1] ) ? $parts[1] : '',
					'price' => isset( $parts[2] ) ? $parts[2] : '',
				);
			}
		}
		return $out;
	}

	/** Pilihan layanan untuk <select>, dengan estimasi biaya di atribut data. */
	public static function service_options( $selected = '', $clinic = 0 ) {
		$html = '';
		foreach ( self::services( $clinic ) as $s ) {
			$html .= sprintf(
				'<option value="%1$s"%2$s%3$s>%4$s</option>',
				esc_attr( $s['name'] ),
				selected( $selected, $s['name'], false ),
				$s['price'] ? ' data-price="' . esc_attr( $s['price'] ) . '"' : '',
				esc_html( $s['name'] )
			);
		}
		return $html;
	}

	/** @return array<string,string> Hari libur mendatang: tanggal => keterangan. */
	public static function upcoming_holidays( $clinic = 0, $limit = 4 ) {
		$out = array();
		foreach ( preg_split( '/\R/', (string) self::get( 'holidays', $clinic ) ) as $line ) {
			$parts = array_map( 'trim', explode( '|', $line, 2 ) );
			if ( klinik_is_date( $parts[0] ) && $parts[0] >= klinik_today() ) {
				$out[ $parts[0] ] = $parts[1] ?? '';
			}
		}
		ksort( $out );
		return array_slice( $out, 0, $limit, true );
	}

	public static function holidays( $clinic = 0 ) {
		$out = array();
		foreach ( preg_split( '/\R/', (string) self::get( 'holidays', $clinic ) ) as $line ) {
			$date = trim( explode( '|', $line, 2 )[0] );
			if ( klinik_is_date( $date ) ) {
				$out[] = $date;
			}
		}
		return $out;
	}

	/** Jam buka untuk suatu tanggal; null bila tutup. */
	public static function hours_for( $ymd, $clinic = 0 ) {
		if ( self::get( 'temp_closed', $clinic ) || in_array( $ymd, self::holidays( $clinic ), true ) ) {
			return null;
		}
		$n     = (int) ( new DateTimeImmutable( $ymd, wp_timezone() ) )->format( 'N' );
		$hours = self::get( 'hours', $clinic );
		$day   = isset( $hours[ $n ] ) ? $hours[ $n ] : array( 'closed' => 1 );
		return ( ! empty( $day['closed'] ) || empty( $day['open'] ) || empty( $day['close'] ) ) ? null : $day;
	}

	/** @param array $images Tautan gambar yang baru diunggah, menurut nama field. */
	public static function save( array $raw, $clinic, array $images = array() ) {
		$out = array_diff_key( self::all( $clinic ), array_flip( self::GLOBALS ), array( 'clinic_name' => 1 ) );
		foreach ( array( 'phone', 'whatsapp', 'mrn_prefix', 'tagline', 'login_title', 'footer_text', 'queue_message', 'temp_message', 'practitioner_name', 'practitioner_sipp', 'practitioner_address', 'report_to', 'report_city' ) as $k ) {
			$out[ $k ] = sanitize_text_field( wp_unslash( $raw[ $k ] ?? '' ) );
		}
		$out['login_text']  = sanitize_textarea_field( wp_unslash( $raw['login_text'] ?? '' ) );
		$out['accent']      = (string) sanitize_hex_color( wp_unslash( $raw['accent'] ?? '' ) );
		$out['temp_closed'] = empty( $raw['temp_closed'] ) ? 0 : 1;
		foreach ( array( 'website', 'instagram', 'facebook', 'maps_url' ) as $k ) {
			$out[ $k ] = esc_url_raw( wp_unslash( $raw[ $k ] ?? '' ), array( 'https', 'http' ) );
		}
		foreach ( array( 'logo_url', 'login_bg' ) as $k ) {
			if ( ! empty( $raw[ "remove_$k" ] ) ) {
				$out[ $k ] = '';
			}
			if ( ! empty( $images[ $k ] ) ) {
				$out[ $k ] = $images[ $k ];
			}
		}
		$out['email'] = sanitize_email( wp_unslash( $raw['email'] ?? '' ) );
		foreach ( array( 'address', 'services', 'holidays' ) as $k ) {
			$out[ $k ] = sanitize_textarea_field( wp_unslash( $raw[ $k ] ?? '' ) );
		}
		foreach ( array( 'slot_minutes' => array( 5, 240 ), 'slot_capacity' => array( 1, 100 ), 'daily_capacity' => array( 1, 1000 ), 'booking_days' => array( 0, 180 ), 'reminder_days' => array( 0, 30 ) ) as $k => $range ) {
			$out[ $k ] = min( $range[1], max( $range[0], (int) ( $raw[ $k ] ?? $range[0] ) ) );
		}
		$out['reminder_on'] = empty( $raw['reminder_on'] ) ? 0 : 1;
		for ( $d = 1; $d <= 7; $d++ ) {
			$row  = (array) ( $raw['hours'][ $d ] ?? array() );
			$time = static function ( $v ) {
				return preg_match( '/^([01]\d|2[0-3]):[0-5]\d$/', (string) $v ) ? $v : '';
			};
			$out['hours'][ $d ] = array(
				'open'        => $time( $row['open'] ?? '' ),
				'close'       => $time( $row['close'] ?? '' ),
				'break_start' => $time( $row['break_start'] ?? '' ),
				'break_end'   => $time( $row['break_end'] ?? '' ),
				'closed'      => empty( $row['closed'] ) ? 0 : 1,
			);
		}
		$name = sanitize_text_field( wp_unslash( $raw['clinic_name'] ?? '' ) );
		$data = array( 'settings' => $out );
		if ( '' !== $name ) {
			$data['name'] = $name;
		}
		Klinik_Clinics::update( $clinic, $data );
	}

	/** Ubah satu nilai klinik tanpa menyentuh pengaturan lain. */
	public static function set_value( $clinic, $key, $value ) {
		$row = Klinik_Clinics::get( $clinic );
		if ( $row ) {
			$row['settings'][ $key ] = $value;
			Klinik_Clinics::update( $clinic, array( 'settings' => $row['settings'] ) );
		}
	}

	public static function save_globals( array $raw, $logo = '' ) {
		$current = self::globals();
		update_option(
			self::OPTION,
			array(
				'share_patients' => empty( $raw['share_patients'] ) ? 0 : 1,
				'consent_text'   => sanitize_textarea_field( wp_unslash( $raw['consent_text'] ?? '' ) ),
				'wa_template'    => sanitize_textarea_field( wp_unslash( $raw['wa_template'] ?? '' ) ),
				'org_name'       => sanitize_text_field( wp_unslash( $raw['org_name'] ?? '' ) ),
				'org_logo'       => $logo ?: ( empty( $raw['remove_org_logo'] ) ? $current['org_logo'] : '' ),
				'org_accent'     => (string) ( sanitize_hex_color( wp_unslash( $raw['org_accent'] ?? '' ) ) ?: $current['org_accent'] ),
				'white_label'    => empty( $raw['white_label'] ) ? 0 : 1,
			)
		);
	}
}
