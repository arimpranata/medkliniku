<?php
defined( 'ABSPATH' ) || exit;

function klinik_table( $name ) {
	global $wpdb;
	return $wpdb->prefix . 'klinik_' . $name;
}

/**
 * Kirim email tanpa menjatuhkan halaman. wp_mail hanya menangkap error PHPMailer,
 * sehingga hosting yang mematikan mail() memicu fatal error.
 */
function klinik_mail( $to, $subject, $body ) {
	try {
		return wp_mail( $to, $subject, $body );
	} catch ( Throwable $e ) {
		error_log( 'Klinik Manager: email gagal: ' . $e->getMessage() ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions
		return false;
	}
}

/** Warna teks yang terbaca di atas warna brand pilihan klinik. */
function klinik_on_color( $hex ) {
	$hex = ltrim( (string) $hex, '#' );
	if ( 6 !== strlen( $hex ) ) {
		return '#ffffff';
	}
	$channel = static function ( $part ) {
		$v = hexdec( $part ) / 255;
		return $v <= 0.03928 ? $v / 12.92 : pow( ( $v + 0.055 ) / 1.055, 2.4 );
	};
	$light = 0.2126 * $channel( substr( $hex, 0, 2 ) ) + 0.7152 * $channel( substr( $hex, 2, 2 ) ) + 0.0722 * $channel( substr( $hex, 4, 2 ) );
	return ( $light + 0.05 ) / 0.05 > 1.05 / ( $light + 0.05 ) ? '#131a33' : '#ffffff';
}

/** Sidik teks persetujuan, disimpan sebagai bukti versi yang disetujui (UU PDP Pasal 24). */
function klinik_consent_version() {
	return substr( md5( (string) Klinik_Settings::globals()['consent_text'] ), 0, 8 );
}

/** Pemberitahuan pemrosesan data (UU PDP Pasal 21) di atas tombol kirim. */
function klinik_privacy_notice( $controller ) {
	$policy = get_privacy_policy_url();
	?>
	<details class="klinik-notice">
		<summary>Rincian pemrosesan data pribadi</summary>
		<ul>
			<li><strong>Pengendali:</strong> <?php echo esc_html( $controller ); ?>.</li>
			<li><strong>Dasar:</strong> persetujuan Anda dan penyelenggaraan layanan kesehatan.</li>
			<li><strong>Tujuan:</strong> pendaftaran, pelayanan kesehatan, rekam medis, dan pengingat jadwal.</li>
			<li><strong>Jenis data:</strong> identitas, kontak, penjamin, serta data kesehatan yang termasuk data spesifik.</li>
			<li><strong>Penerima:</strong> petugas klinik yang berwenang dan penjamin yang Anda pilih.</li>
			<li><strong>Masa simpan:</strong> rekam medis mengikuti ketentuan penyimpanan rekam medis; data lain selama diperlukan untuk layanan.</li>
			<li><strong>Hak Anda:</strong> mengakses, memperbaiki, membatasi, dan menarik persetujuan dengan menghubungi klinik.</li>
		</ul>
		<?php if ( $policy ) : ?><p><a href="<?php echo esc_url( $policy ); ?>" target="_blank" rel="noopener">Kebijakan Privasi</a></p><?php endif; ?>
	</details>
	<?php
}

function klinik_today() {
	return wp_date( 'Y-m-d' );
}

function klinik_is_date( $value ) {
	$d = DateTimeImmutable::createFromFormat( '!Y-m-d', (string) $value, wp_timezone() );
	return $d && $d->format( 'Y-m-d' ) === $value;
}

/** Tanggal berformat Indonesia, tidak bergantung pada locale situs. */
function klinik_date( $ymd, $with_day = false ) {
	if ( ! klinik_is_date( substr( (string) $ymd, 0, 10 ) ) ) {
		return '–';
	}
	static $months = array( 1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember' );
	static $days   = array( 1 => 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu' );
	$d   = new DateTimeImmutable( substr( $ymd, 0, 10 ), wp_timezone() );
	$out = $d->format( 'j' ) . ' ' . $months[ (int) $d->format( 'n' ) ] . ' ' . $d->format( 'Y' );
	return $with_day ? $days[ (int) $d->format( 'N' ) ] . ', ' . $out : $out;
}

function klinik_datetime( $mysql ) {
	return $mysql ? klinik_date( substr( $mysql, 0, 10 ) ) . ', ' . substr( $mysql, 11, 5 ) : '–';
}

function klinik_now() {
	return current_time( 'mysql' );
}

function klinik_age( $birth ) {
	if ( ! klinik_is_date( $birth ) ) {
		return '';
	}
	$diff = ( new DateTimeImmutable( $birth, wp_timezone() ) )->diff( new DateTimeImmutable( 'now', wp_timezone() ) );
	return $diff->y >= 2 ? $diff->y . ' th' : ( $diff->y * 12 + $diff->m ) . ' bln';
}

function klinik_normalize_phone( $phone ) {
	$digits = preg_replace( '/\D+/', '', (string) $phone );
	if ( 0 === strpos( $digits, '0' ) ) {
		$digits = '62' . substr( $digits, 1 );
	}
	return $digits;
}

/** Tautan wa.me untuk dikirim manual oleh staf. Isi pesan tidak boleh memuat data klinis. */
function klinik_wa_link( $phone, $text ) {
	return 'https://wa.me/' . klinik_normalize_phone( $phone ) . '?text=' . rawurlencode( $text );
}

function klinik_label( $group, $key ) {
	$labels = klinik_labels( $group );
	return isset( $labels[ $key ] ) ? $labels[ $key ] : (string) $key;
}

function klinik_labels( $group ) {
	$all = array(
		'gender'    => array( 'L' => 'Laki-laki', 'P' => 'Perempuan' ),
		'id_type'   => array( 'ktp' => 'KTP (NIK)', 'kia' => 'KIA / KK (NIK anak)', 'paspor' => 'Paspor', 'none' => 'Belum memiliki identitas' ),
		'blood'     => array( '' => 'Belum diketahui', 'A' => 'A', 'B' => 'B', 'AB' => 'AB', 'O' => 'O' ),
		'religion'  => array( '' => 'Pilih', 'islam' => 'Islam', 'kristen' => 'Kristen', 'katolik' => 'Katolik', 'hindu' => 'Hindu', 'buddha' => 'Buddha', 'konghucu' => 'Konghucu', 'lainnya' => 'Lainnya' ),
		'marital'   => array( '' => 'Pilih', 'belum' => 'Belum menikah', 'menikah' => 'Menikah', 'cerai' => 'Cerai', 'duda_janda' => 'Duda / janda' ),
		'education' => array( '' => 'Pilih', 'tidak' => 'Tidak / belum sekolah', 'sd' => 'SD', 'smp' => 'SMP', 'sma' => 'SMA / SMK', 'diploma' => 'Diploma', 's1' => 'S1', 's2' => 'S2 / S3' ),
		'payer'     => array( 'umum' => 'Umum (bayar sendiri)', 'bpjs' => 'BPJS Kesehatan', 'asuransi' => 'Asuransi swasta' ),
		'visit'     => array( 'pending' => 'Menunggu konfirmasi', 'confirmed' => 'Terkonfirmasi', 'in_progress' => 'Sedang diperiksa', 'done' => 'Selesai', 'cancelled' => 'Batal', 'no_show' => 'Tidak hadir' ),
		'source'    => array( 'online' => 'Online', 'walkin' => 'Datang langsung', 'followup' => 'Kontrol' ),
		'followup'  => array( 'scheduled' => 'Terjadwal', 'contacted' => 'Sudah dihubungi', 'booked' => 'Sudah daftar', 'done' => 'Selesai', 'cancelled' => 'Dibatalkan' ),
	);
	return isset( $all[ $group ] ) ? $all[ $group ] : array();
}

/** Daftar dokter: pengguna WordPress dengan peran Dokter. */
function klinik_doctors( $public_only = false, $clinic = null ) {
	$clinic = null === $clinic ? Klinik_Clinics::ctx() : (int) $clinic;
	$args   = array( 'role' => 'klinik_dokter', 'orderby' => 'display_name' );
	if ( $public_only ) {
		$args['meta_key']   = 'klinik_public'; // phpcs:ignore WordPress.DB.SlowDBQuery
		$args['meta_value'] = '1'; // phpcs:ignore WordPress.DB.SlowDBQuery
	}
	$users = get_users( $args );
	if ( ! $clinic ) {
		return $users;
	}
	return array_values(
		array_filter(
			$users,
			static function ( $user ) use ( $clinic ) {
				return in_array( $clinic, Klinik_Clinics::user_ids( $user->ID ), true );
			}
		)
	);
}

function klinik_doctor_name( $id ) {
	$user = $id ? get_userdata( (int) $id ) : false;
	return $user ? $user->display_name : 'Dokter tersedia';
}

/** Batas percobaan per IP; IP hanya disimpan sebagai hash. */
function klinik_rate_limited( $bucket, $limit, $window ) {
	$ip  = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : 'unknown';
	$key = 'klinik_rl_' . substr( hash_hmac( 'sha256', $bucket . '|' . $ip, wp_salt( 'nonce' ) ), 0, 32 );
	$n   = (int) get_transient( $key );
	if ( $n >= $limit ) {
		return true;
	}
	set_transient( $key, $n + 1, $window );
	return false;
}

/** Halaman publik yang dibuat plugin: 'register' atau 'status'. */
function klinik_page_url( $which, $clinic_slug = '' ) {
	$id  = (int) get_option( 'klinik_page_' . $which );
	$url = $id ? get_permalink( $id ) : home_url( '/' );
	return $clinic_slug ? add_query_arg( 'klinik', $clinic_slug, $url ) : $url;
}
