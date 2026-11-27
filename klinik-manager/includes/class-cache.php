<?php
defined( 'ABSPATH' ) || exit;

/**
 * Tombol "Hapus cache" untuk administrator website, plus pemeriksaan logo dan ikon
 * yang masih memakai unggahan lama.
 *
 * Yang dikosongkan: cache plugin yang umum (LiteSpeed, WP Rocket, W3 Total Cache,
 * WP Super Cache, WP Fastest Cache, SiteGround, Breeze, Autoptimize) dan cache objek.
 * Versi semua file CSS, JS, dan gambar tema juga dinaikkan, sehingga CDN dan browser
 * pengunjung mengambil file baru. Cache CDN hosting untuk halaman HTML tetap mengikuti
 * aturan hosting (misalnya hPanel Hostinger).
 */
class Klinik_Cache {
	const BUST = 'klinik_cache_bust';
	const PAGE = 'klinik-cache';

	public static function init() {
		add_action( 'admin_bar_menu', array( __CLASS__, 'admin_bar' ), 90 );
		add_action( 'admin_post_klinik_clear_cache', array( __CLASS__, 'handle_clear' ) );
		add_action( 'admin_post_klinik_brand_fix', array( __CLASS__, 'handle_brand_fix' ) );
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_filter( 'style_loader_src', array( __CLASS__, 'bust_src' ), 20 );
		add_filter( 'script_loader_src', array( __CLASS__, 'bust_src' ), 20 );
	}

	/** Penanda versi tambahan; berubah setiap kali cache dikosongkan. */
	public static function token() {
		return (string) get_option( self::BUST, '' );
	}

	/** Menambahkan penanda ke file lokal (tema, plugin) agar CDN mengambil versi baru. */
	public static function bust_src( $src ) {
		$token = self::token();
		if ( '' === $token || ! is_string( $src ) || 0 !== strpos( $src, content_url() ) ) {
			return $src;
		}
		$query = (string) wp_parse_url( $src, PHP_URL_QUERY );
		parse_str( $query, $args );
		$ver = isset( $args['ver'] ) ? $args['ver'] : '';
		return add_query_arg( 'ver', rawurlencode( ( '' !== $ver ? $ver . '-' : '' ) . $token ), $src );
	}

	public static function admin_bar( $bar ) {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$bar->add_node(
			array(
				'id'    => 'klinik-cache',
				'title' => '<span class="ab-icon dashicons dashicons-update" style="top:2px"></span>Hapus cache',
				'href'  => self::clear_url(),
				'meta'  => array( 'title' => 'Kosongkan cache situs dan perbarui versi file' ),
			)
		);
	}

	public static function clear_url() {
		return wp_nonce_url( admin_url( 'admin-post.php?action=klinik_clear_cache' ), 'klinik_clear_cache' );
	}

	public static function menu() {
		add_management_page( 'Cache & Logo', 'Cache & Logo', 'manage_options', self::PAGE, array( __CLASS__, 'page' ) );
	}

	/** @return string[] Nama cache yang dikosongkan. */
	public static function purge() {
		$done = array();
		if ( has_action( 'litespeed_purge_all' ) || defined( 'LSCWP_V' ) ) {
			do_action( 'litespeed_purge_all' );
			$done[] = 'LiteSpeed Cache';
		}
		if ( function_exists( 'rocket_clean_domain' ) ) {
			rocket_clean_domain();
			$done[] = 'WP Rocket';
		}
		if ( function_exists( 'w3tc_flush_all' ) ) {
			w3tc_flush_all();
			$done[] = 'W3 Total Cache';
		}
		if ( function_exists( 'wp_cache_clear_cache' ) ) {
			wp_cache_clear_cache();
			$done[] = 'WP Super Cache';
		}
		if ( function_exists( 'wpfc_clear_all_cache' ) ) {
			wpfc_clear_all_cache( true );
			$done[] = 'WP Fastest Cache';
		}
		if ( function_exists( 'sg_cachepress_purge_cache' ) ) {
			sg_cachepress_purge_cache();
			$done[] = 'SiteGround Optimizer';
		}
		if ( has_action( 'breeze_clear_all_cache' ) ) {
			do_action( 'breeze_clear_all_cache' );
			$done[] = 'Breeze';
		}
		if ( class_exists( 'autoptimizeCache' ) && method_exists( 'autoptimizeCache', 'clearall' ) ) {
			autoptimizeCache::clearall();
			$done[] = 'Autoptimize';
		}
		wp_cache_flush();
		$done[] = 'Cache objek WordPress';
		update_option( self::BUST, base_convert( (string) time(), 10, 36 ), true );
		$done[] = 'Versi file CSS, JS, dan gambar';
		/** Tema atau plugin lain bisa ikut mengosongkan cache-nya. */
		do_action( 'klinik_cache_cleared' );
		return $done;
	}

	public static function handle_clear() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Anda tidak memiliki izin.', 403 );
		}
		check_admin_referer( 'klinik_clear_cache' );
		set_transient( 'klinik_cache_done_' . get_current_user_id(), self::purge(), 5 * MINUTE_IN_SECONDS );
		wp_safe_redirect( admin_url( 'tools.php?page=' . self::PAGE . '&selesai=1' ) );
		exit;
	}

	/**
	 * Logo dan ikon yang menimpa identitas bawaan tema.
	 *
	 * @return array<string,array> kunci => [judul, URL gambar sekarang, letak pengaturan]
	 */
	public static function brand_overrides() {
		$out = array();
		if ( has_site_icon() ) {
			$out['icon'] = array( 'Ikon situs (favicon)', get_site_icon_url( 96 ), 'Tampilan → Sesuaikan → Identitas Situs' );
		}
		$g = Klinik_Settings::globals();
		if ( $g['org_logo'] ) {
			$out['org'] = array( 'Logo organisasi di halaman masuk dan akses', $g['org_logo'], 'Klinik → Pengaturan → Pengaturan bersama' );
		} elseif ( has_custom_logo() ) {
			$out['logo'] = array( 'Logo tema (dipakai di halaman masuk dan akses)', (string) wp_get_attachment_image_url( (int) get_theme_mod( 'custom_logo' ), 'medium' ), 'Tampilan → Sesuaikan → Identitas Situs' );
		}
		return $out;
	}

	public static function handle_brand_fix() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Anda tidak memiliki izin.', 403 );
		}
		check_admin_referer( 'klinik_brand_fix' );
		$what = isset( $_POST['what'] ) ? sanitize_key( $_POST['what'] ) : '';
		if ( 'icon' === $what ) {
			delete_option( 'site_icon' );
		} elseif ( 'org' === $what ) {
			$all             = (array) get_option( Klinik_Settings::OPTION, array() );
			$all['org_logo'] = '';
			update_option( Klinik_Settings::OPTION, $all );
		} elseif ( 'logo' === $what ) {
			remove_theme_mod( 'custom_logo' );
		}
		self::purge();
		wp_safe_redirect( admin_url( 'tools.php?page=' . self::PAGE . '&logo=1' ) );
		exit;
	}

	public static function page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$done  = get_transient( 'klinik_cache_done_' . get_current_user_id() );
		$theme = (array) apply_filters( 'klinik_brand_assets', array() );
		$over  = self::brand_overrides();
		// phpcs:disable WordPress.Security.NonceVerification
		?>
		<div class="wrap">
			<h1>Cache &amp; Logo</h1>
			<?php if ( ! empty( $_GET['selesai'] ) && is_array( $done ) ) : ?>
				<div class="notice notice-success"><p><strong>Cache sudah dikosongkan.</strong> <?php echo esc_html( implode( ', ', $done ) ); ?>.</p></div>
				<?php delete_transient( 'klinik_cache_done_' . get_current_user_id() ); ?>
			<?php endif; ?>
			<?php if ( ! empty( $_GET['logo'] ) ) : ?>
				<div class="notice notice-success"><p><strong>Logo diperbarui</strong> dan cache dikosongkan.</p></div>
			<?php endif; ?>
			<?php // phpcs:enable ?>

			<div class="card" style="max-width:760px">
				<h2>Hapus cache</h2>
				<p>Pakai sesudah memperbarui tema, plugin, logo, atau warna, bila pengunjung masih melihat tampilan lama. Tombol yang sama ada di bilah atas (<strong>Hapus cache</strong>).</p>
				<p><a class="button button-primary button-hero" href="<?php echo esc_url( self::clear_url() ); ?>">Hapus cache sekarang</a></p>
				<p class="description">Mengosongkan cache plugin (LiteSpeed, WP Rocket, W3 Total Cache, dan lainnya bila terpasang) dan memperbarui versi file CSS, JS, serta gambar agar CDN dan browser mengambil yang baru. Cache CDN hosting untuk halaman (misalnya Hostinger) disimpan paling lama 10 menit oleh tema Kliniku; untuk segera, pakai juga <em>Purge all</em> di hPanel → Website → Performa → CDN.</p>
				<?php if ( self::token() ) : ?>
					<p class="description">Terakhir dikosongkan: penanda versi <code><?php echo esc_html( self::token() ); ?></code>.</p>
				<?php endif; ?>
			</div>

			<div class="card" style="max-width:760px">
				<h2>Logo dan ikon</h2>
				<?php if ( ! $over ) : ?>
					<p>Semua halaman sudah memakai logo dan ikon dari tema<?php echo ! empty( $theme['name'] ) ? ' (' . esc_html( $theme['name'] ) . ')' : ''; ?>.</p>
				<?php else : ?>
					<p>Gambar berikut diunggah di pengaturan dan menimpa logo tema. Ganti bila ini logo lama.</p>
					<table class="widefat striped" style="margin-top:8px">
						<tbody>
						<?php foreach ( $over as $key => $row ) : ?>
							<?php $new = 'icon' === $key ? ( $theme['icon'] ?? '' ) : ( $theme['logo'] ?? '' ); ?>
							<tr>
								<td style="width:64px"><img src="<?php echo esc_url( $row[1] ); ?>" alt="" style="width:48px;height:48px;object-fit:contain;background:#fff;border:1px solid #dcdcde;border-radius:6px"></td>
								<td><strong><?php echo esc_html( $row[0] ); ?></strong><br><span class="description">Diatur di <?php echo esc_html( $row[2] ); ?></span></td>
								<td style="text-align:right;white-space:nowrap">
									<?php if ( $new ) : ?>
										<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" onsubmit="return confirm('Ganti dengan logo tema? Gambar lama tetap ada di Media dan bisa dipasang lagi.');" style="display:inline-flex;align-items:center;gap:8px">
											<?php wp_nonce_field( 'klinik_brand_fix' ); ?>
											<input type="hidden" name="action" value="klinik_brand_fix">
											<input type="hidden" name="what" value="<?php echo esc_attr( $key ); ?>">
											<span aria-hidden="true">→</span>
											<img src="<?php echo esc_url( $new ); ?>" alt="" style="width:48px;height:48px;object-fit:contain;background:#fff;border:1px solid #dcdcde;border-radius:6px">
											<button class="button button-primary">Pakai logo <?php echo esc_html( $theme['name'] ?? 'tema' ); ?></button>
										</form>
									<?php else : ?>
										<span class="description">Ganti di <?php echo esc_html( $row[2] ); ?></span>
									<?php endif; ?>
								</td>
							</tr>
						<?php endforeach; ?>
						</tbody>
					</table>
				<?php endif; ?>
			</div>
		</div>
		<?php
	}
}
