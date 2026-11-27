<?php
defined( 'ABSPATH' ) || exit;

function ks_faq_defaults() {
	return array(
		1 => array( 'Apakah harus daftar online dulu?', 'Tidak. Pendaftaran online membantu mengurangi waktu tunggu, tetapi Anda tetap bisa datang langsung ke klinik.' ),
		2 => array( 'Dokumen apa yang perlu dibawa?', 'Bawa kartu identitas. Bila memakai BPJS atau asuransi, bawa juga kartu kepesertaan dan surat rujukan bila ada.' ),
		3 => array( 'Bagaimana jika berhalangan datang?', 'Hubungi klinik agar jadwal Anda bisa dipindahkan ke pasien lain dan dibuat ulang.' ),
		4 => array( 'Apakah data saya aman?', 'Data pribadi dan catatan kesehatan hanya dapat dibuka oleh petugas yang berwenang, dan setiap akses tercatat.' ),
	);
}

add_action(
	'customize_register',
	static function ( WP_Customize_Manager $wp ) {
		$wp->add_panel( 'ks_panel', array( 'title' => 'Klinik Sehat', 'priority' => 30 ) );
		$wp->add_section( 'ks_hero', array( 'title' => 'Bagian utama', 'panel' => 'ks_panel' ) );
		$wp->add_section( 'ks_contact', array( 'title' => 'Kontak (bila tanpa plugin)', 'panel' => 'ks_panel', 'description' => 'Bila Klinik Manager aktif, data di Klinik → Pengaturan yang dipakai.' ) );
		$wp->add_section( 'ks_faq', array( 'title' => 'Pertanyaan umum', 'panel' => 'ks_panel' ) );

		$text = static function ( $id, $label, $section, $default, $type = 'text', $clean = 'sanitize_text_field' ) use ( $wp ) {
			$wp->add_setting( $id, array( 'default' => $default, 'sanitize_callback' => $clean ) );
			$wp->add_control( $id, array( 'label' => $label, 'section' => $section, 'type' => $type ) );
		};

		$text( 'ks_hero_title', 'Judul', 'ks_hero', 'Berobat lebih tenang, tanpa lama mengantre.' );
		$text( 'ks_hero_text', 'Teks', 'ks_hero', 'Klinik umum untuk seluruh keluarga. Daftar dari rumah, datang sesuai jadwal, dan riwayat berobat Anda tersimpan rapi.', 'textarea', 'sanitize_textarea_field' );
		$text( 'ks_maps_url', 'Tautan Google Maps', 'ks_hero', '', 'url', 'esc_url_raw' );

		$wp->add_setting( 'ks_primary', array( 'default' => '#0f5c4d', 'sanitize_callback' => 'sanitize_hex_color' ) );
		$wp->add_control( new WP_Customize_Color_Control( $wp, 'ks_primary', array( 'label' => 'Warna utama', 'section' => 'ks_hero' ) ) );

		$text( 'ks_address', 'Alamat', 'ks_contact', '', 'textarea', 'sanitize_textarea_field' );
		$text( 'ks_phone', 'Telepon', 'ks_contact', '' );
		$text( 'ks_whatsapp', 'WhatsApp', 'ks_contact', '' );

		foreach ( ks_faq_defaults() as $n => $qa ) {
			$text( "ks_faq_q$n", "Pertanyaan $n", 'ks_faq', $qa[0] );
			$text( "ks_faq_a$n", "Jawaban $n", 'ks_faq', $qa[1], 'textarea', 'sanitize_textarea_field' );
		}
	}
);
