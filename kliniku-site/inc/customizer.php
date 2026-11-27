<?php
defined( 'ABSPATH' ) || exit;

function kk_default_title() {
	return 'Manajemen pasien &amp; klinik, <em>tertata dengan rapi</em>';
}

function kk_default_lead() {
	return 'Medkliniku merapikan pendaftaran, antrean, rekam medis, dan jadwal kontrol dalam satu sistem. Mulai dari klinik mandiri; fitur dapat disesuaikan untuk klinik pratama dan utama.';
}

add_action(
	'customize_register',
	static function ( WP_Customize_Manager $wp ) {
		$wp->add_section( 'kk_main', array( 'title' => 'Kliniku', 'priority' => 30 ) );
		$field = static function ( $id, $label, $default, $type, $clean, $description = '' ) use ( $wp ) {
			$wp->add_setting( $id, array( 'default' => $default, 'sanitize_callback' => $clean ) );
			$wp->add_control( $id, array( 'label' => $label, 'section' => 'kk_main', 'type' => $type, 'description' => $description ) );
		};
		$title = static function ( $v ) {
			return wp_kses( $v, array( 'span' => array( 'class' => true ), 'em' => array() ) );
		};
		$field( 'kk_hero_title', 'Judul utama', kk_default_title(), 'textarea', $title, 'Bungkus kata dengan <em>…</em> untuk huruf miring berwarna.' );
		$field( 'kk_hero_lead', 'Teks pembuka', kk_default_lead(), 'textarea', 'sanitize_textarea_field' );
		foreach ( array( 'kk_hero_image' => 1, 'kk_hero_image_2' => 2, 'kk_hero_image_3' => 3 ) as $kk_key => $kk_n ) {
			$wp->add_setting( $kk_key, array( 'default' => '', 'sanitize_callback' => 'esc_url_raw' ) );
			$wp->add_control( new WP_Customize_Image_Control( $wp, $kk_key, array( 'label' => 'Foto hero ' . $kk_n, 'section' => 'kk_main', 'description' => 1 === $kk_n ? 'Tiga foto berganti setiap 6 detik. Foto lebar minimal 1800 px, orang di sisi kanan agar teks terbaca. Kosong: foto ilustrasi bawaan.' : '' ) ) );
		}
		$field( 'kk_whatsapp', 'Nomor WhatsApp Kliniku', '', 'text', 'sanitize_text_field', 'Tampil setelah form demo terkirim.' );
		$field( 'kk_email', 'Email penerima permintaan demo', '', 'email', 'sanitize_email', 'Kosong: dikirim ke email admin situs.' );
		$field( 'kk_pricing', 'Informasi harga', '', 'textarea', 'sanitize_textarea_field', 'Kosong: pertanyaan soal biaya tidak ditampilkan.' );
	}
);
