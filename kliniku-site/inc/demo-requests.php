<?php
defined( 'ABSPATH' ) || exit;

/**
 * Form Minta demo. Permintaan disimpan lebih dulu agar tetap ada walau email gagal.
 * Hanya administrator yang bisa membacanya.
 *
 * Form ini tanpa nonce: pengunjung anonim tidak punya sesi untuk dibajak, dan nonce
 * di beranda yang di-cache akan kedaluwarsa lalu menolak calon pembeli.
 */
add_action(
	'init',
	static function () {
		$admin = 'manage_options';
		register_post_type(
			'kk_demo',
			array(
				'labels'       => array( 'name' => 'Permintaan Demo', 'singular_name' => 'Permintaan Demo', 'edit_item' => 'Permintaan Demo', 'search_items' => 'Cari permintaan', 'not_found' => 'Belum ada permintaan demo.' ),
				'public'       => false,
				'show_ui'      => true,
				'show_in_rest' => false,
				'menu_icon'    => 'dashicons-email-alt',
				'menu_position' => 3,
				'supports'     => array( 'title' ),
				'map_meta_cap' => false,
				'capabilities' => array(
					'edit_post'          => $admin,
					'read_post'          => $admin,
					'delete_post'        => $admin,
					'edit_posts'         => $admin,
					'edit_others_posts'  => $admin,
					'publish_posts'      => $admin,
					'read_private_posts' => $admin,
					'delete_posts'       => $admin,
					'create_posts'       => 'do_not_allow',
				),
			)
		);
	}
);

/** Isian dan pesan kesalahan form untuk permintaan yang sedang berjalan. */
$GLOBALS['kk_demo'] = array( 'error' => '', 'values' => array() );

/**
 * Diproses di halaman depan, bukan admin-post.php, karena hosting dan plugin
 * keamanan sering memblokir alamat wp-admin untuk pengunjung.
 */
add_action(
	'template_redirect',
	static function () {
		// phpcs:ignore WordPress.Security.NonceVerification
		if ( ! empty( $_POST['kk_demo_form'] ) ) {
			kk_handle_demo();
		}
	}
);

/** Nama field tidak boleh sama dengan variabel kueri WordPress seperti name, yang membuat halaman 404. */
function kk_handle_demo() {
	// phpcs:disable WordPress.Security.NonceVerification
	$read   = static function ( $key ) {
		return isset( $_POST[ $key ] ) ? mb_substr( sanitize_text_field( wp_unslash( $_POST[ $key ] ) ), 0, 190 ) : '';
	};
	$name   = $read( 'kk_full_name' );
	$clinic = $read( 'kk_clinic_name' );
	$wa     = $read( 'kk_phone' );
	$count  = $read( 'kk_clinic_count' );
	$bot    = ! empty( $_POST['kk_site'] );
	// phpcs:enable
	$digits = strlen( preg_replace( '/\D+/', '', $wa ) );

	$GLOBALS['kk_demo']['values'] = compact( 'name', 'clinic', 'wa', 'count' );
	if ( '' === $name || '' === $clinic ) {
		$GLOBALS['kk_demo']['error'] = 'Isi nama Anda dan nama klinik.';
		return;
	}
	if ( $digits < 8 || $digits > 15 ) {
		$GLOBALS['kk_demo']['error'] = 'Nomor WhatsApp harus berisi 8 sampai 15 angka.';
		return;
	}
	if ( ! in_array( $count, kk_demo_counts(), true ) ) {
		$count = kk_demo_counts()[0];
	}

	// Banyak hosting berada di balik proksi, sehingga banyak pengunjung tampak satu IP.
	$ip  = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	$key = 'kk_demo_' . substr( hash_hmac( 'sha256', $ip, wp_salt( 'nonce' ) ), 0, 32 );
	$n   = (int) get_transient( $key );
	if ( $n >= 30 ) {
		$GLOBALS['kk_demo']['error'] = 'Terlalu banyak permintaan dari jaringan ini. Coba lagi nanti.';
		return;
	}
	set_transient( $key, $n + 1, HOUR_IN_SECONDS );

	// Isian jebakan bisa terisi autofill, jadi datanya tetap disimpan dan hanya ditandai.
	$id = wp_insert_post(
		array(
			'post_type'   => 'kk_demo',
			'post_status' => 'publish',
			'post_title'  => wp_slash( "$name, $clinic" ),
			'meta_input'  => array(
				'kk_name'   => wp_slash( $name ),
				'kk_clinic' => wp_slash( $clinic ),
				'kk_wa'     => wp_slash( $wa ),
				'kk_count'  => $count,
				'kk_spam'   => $bot ? '1' : '0',
			),
		)
	);
	if ( ! $id || is_wp_error( $id ) ) {
		$GLOBALS['kk_demo']['error'] = 'Permintaan gagal disimpan. Silakan coba lagi.';
		return;
	}

	if ( ! $bot ) {
		$to = get_theme_mod( 'kk_email' ) ?: get_option( 'admin_email' );
		kk_send_mail(
			$to,
			"Permintaan demo Medkliniku: $clinic",
			"Nama: $name\nKlinik: $clinic\nWhatsApp: $wa\nJumlah klinik: $count\n\nLihat di " . admin_url( 'edit.php?post_type=kk_demo' )
		);
	}
	wp_safe_redirect( add_query_arg( 'demo', 'terkirim', home_url( '/' ) ) . '#demo' );
	exit;
}

/**
 * Kegagalan email tidak boleh menggagalkan permintaan yang sudah tersimpan. wp_mail hanya
 * menangkap error PHPMailer, sehingga hosting yang mematikan mail() memicu fatal error.
 */
function kk_send_mail( $to, $subject, $body ) {
	try {
		$sent = wp_mail( $to, $subject, $body );
	} catch ( Throwable $e ) {
		error_log( 'Kliniku: email gagal: ' . $e->getMessage() ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions
		$sent = false;
	}
	if ( $sent ) {
		delete_option( 'kk_mail_problem' );
	} else {
		update_option( 'kk_mail_problem', current_time( 'mysql' ), false );
	}
	return $sent;
}

/** Permintaan terbaru, untuk dasbor wp-admin dan portal staf. */
function kk_demo_recent( $limit = 5 ) {
	return get_posts( array( 'post_type' => 'kk_demo', 'post_status' => 'publish', 'numberposts' => $limit ) );
}

function kk_demo_table( $limit = 5 ) {
	if ( get_option( 'kk_mail_problem' ) ) {
		echo '<p style="color:#8a1f17"><strong>Email pemberitahuan gagal terkirim.</strong> Permintaan tetap tersimpan di sini. Pasang plugin SMTP agar email berjalan.</p>';
	}
	$rows = kk_demo_recent( $limit );
	if ( ! $rows ) {
		echo '<p class="k-empty">Belum ada permintaan demo.</p>';
		return;
	}
	echo '<table class="widefat striped k-table"><thead><tr><th>Peminta</th><th>WhatsApp</th><th>Jumlah klinik</th><th>Masuk</th></tr></thead><tbody>';
	foreach ( $rows as $row ) {
		$wa     = (string) get_post_meta( $row->ID, 'kk_wa', true );
		$digits = preg_replace( '/^0/', '62', preg_replace( '/\D+/', '', $wa ) );
		printf(
			'<tr><td>%s%s</td><td><a href="%s" target="_blank" rel="noopener noreferrer">%s</a></td><td>%s</td><td>%s</td></tr>',
			esc_html( $row->post_title ),
			get_post_meta( $row->ID, 'kk_spam', true ) ? ' <em>(mungkin bot)</em>' : '',
			esc_url( 'https://wa.me/' . $digits ),
			esc_html( $wa ),
			esc_html( (string) get_post_meta( $row->ID, 'kk_count', true ) ),
			esc_html( get_the_date( 'j M Y, H:i', $row ) )
		);
	}
	echo '</tbody></table>';
}

add_action(
	'wp_dashboard_setup',
	static function () {
		if ( current_user_can( 'manage_options' ) ) {
			wp_add_dashboard_widget(
				'kk_demo_widget',
				'Permintaan Demo Terbaru',
				static function () {
					kk_demo_table();
					printf( '<p><a href="%s">Lihat semua permintaan</a></p>', esc_url( admin_url( 'edit.php?post_type=kk_demo' ) ) );
				}
			);
			global $wp_meta_boxes;
			$normal = $wp_meta_boxes['dashboard']['normal']['core'];
			$mine   = array( 'kk_demo_widget' => $normal['kk_demo_widget'] );
			$wp_meta_boxes['dashboard']['normal']['core'] = $mine + $normal; // phpcs:ignore WordPress.WP.GlobalVariablesOverride
		}
	}
);

/** Panel di Dasbor portal staf bila plugin Klinik Manager aktif pada situs yang sama. */
add_action(
	'klinik_dashboard_after',
	static function () {
		if ( current_user_can( 'manage_options' ) || current_user_can( 'klinik_manage_clinics' ) ) {
			echo '<section class="k-card k-flush"><h2 style="padding:16px 18px 0">Permintaan demo terbaru</h2>';
			kk_demo_table( 8 );
			echo '</section>';
		}
	}
);

function kk_demo_counts() {
	return array( '1 klinik', '2–3 klinik', 'Lebih dari 3 klinik' );
}

add_filter(
	'manage_kk_demo_posts_columns',
	static function () {
		return array( 'cb' => '<input type="checkbox">', 'title' => 'Peminta', 'kk_wa' => 'WhatsApp', 'kk_count' => 'Jumlah klinik', 'date' => 'Masuk' );
	}
);

add_action(
	'manage_kk_demo_posts_custom_column',
	static function ( $column, $post_id ) {
		$value = (string) get_post_meta( $post_id, $column, true );
		if ( 'kk_wa' === $column && $value ) {
			$digits = preg_replace( '/^0/', '62', preg_replace( '/\D+/', '', $value ) );
			printf( '<a href="%s" target="_blank" rel="noopener noreferrer">%s</a>', esc_url( 'https://wa.me/' . $digits ), esc_html( $value ) );
			return;
		}
		echo esc_html( $value );
	},
	10,
	2
);

add_filter(
	'post_row_actions',
	static function ( $actions, $post ) {
		return 'kk_demo' === $post->post_type ? array_intersect_key( $actions, array( 'trash' => 1 ) ) : $actions;
	},
	10,
	2
);

add_action(
	'add_meta_boxes_kk_demo',
	static function () {
		add_meta_box(
			'kk_demo_detail',
			'Detail permintaan',
			static function ( $post ) {
				$fields = array( 'kk_name' => 'Nama', 'kk_clinic' => 'Klinik', 'kk_wa' => 'WhatsApp', 'kk_count' => 'Jumlah klinik' );
				echo '<table class="form-table" role="presentation">';
				foreach ( $fields as $key => $label ) {
					printf( '<tr><th>%s</th><td>%s</td></tr>', esc_html( $label ), esc_html( get_post_meta( $post->ID, $key, true ) ) );
				}
				echo '</table>';
			},
			'kk_demo',
			'normal'
		);
	}
);
