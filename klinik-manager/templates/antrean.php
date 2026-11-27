<?php
defined( 'ABSPATH' ) || exit;

$klinik_clinic = Klinik_Portal::clinic_from_request();
$klinik_active = Klinik_Clinics::all( true );
?>
<?php if ( ! $klinik_clinic ) : ?>
	<div class="q-list-page">
		<h1>Layar antrean</h1>
		<p class="k-muted">Pilih klinik. Layar terbuka di jendela baru dan bisa dibuat layar penuh untuk TV ruang tunggu.</p>
		<ul class="q-list">
			<?php foreach ( $klinik_active as $c ) : ?>
				<?php
				$klinik_q = Klinik_Portal::queue_state( $c['id'] );
				$klinik_b = Klinik_Portal::brand( $c['id'] );
				?>
				<li style="--q-accent:<?php echo esc_attr( $klinik_b['accent'] ); ?>">
					<a href="<?php echo esc_url( klinik_page_url( 'antrean', $c['slug'] ) ); ?>" target="klinik-antrean-<?php echo (int) $c['id']; ?>" rel="noopener" data-popup>
						<span class="q-card-head">
							<?php if ( $klinik_b['logo'] ) : ?><img src="<?php echo esc_url( $klinik_b['logo'] ); ?>" alt=""><?php endif; ?>
							<strong><?php echo esc_html( $c['name'] ); ?></strong>
						</span>
						<span class="q-now-small"><?php echo $klinik_q['now'] ? esc_html( implode( ', ', wp_list_pluck( $klinik_q['now'], 'no' ) ) ) : '–'; ?></span>
						<span class="k-muted">Sedang dilayani · <?php echo (int) $klinik_q['waiting']; ?> menunggu</span>
						<span class="q-open">Buka layar <?php echo Klinik_Portal::icon( 'expand' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
					</a>
				</li>
			<?php endforeach; ?>
		</ul>
	</div>
<?php else : ?>
	<?php
	$klinik_q = Klinik_Portal::queue_state( $klinik_clinic['id'] );
	$klinik_b = Klinik_Portal::brand( $klinik_clinic['id'] );
	$klinik_m = (string) Klinik_Settings::get( 'queue_message', $klinik_clinic['id'] );
	$klinik_i = array( 'Klinik_Portal', 'icon' );
	$klinik_tile = static function ( $item ) {
		return '<div class="tv-tile"><strong>' . (int) $item['no'] . '</strong><span>' . esc_html( $item['service'] ) . '</span></div>';
	};
	?>
	<div class="tv" data-queue="<?php echo (int) $klinik_clinic['id']; ?>" data-ts="<?php echo (int) $klinik_q['ts']; ?>" data-tz="<?php echo (int) $klinik_q['tz']; ?>">
		<header class="tv-top">
			<div class="tv-brand">
				<?php if ( $klinik_b['logo'] ) : ?><img src="<?php echo esc_url( $klinik_b['logo'] ); ?>" alt=""><?php endif; ?>
				<div>
					<h1><?php echo esc_html( $klinik_b['name'] ); ?></h1>
					<p><?php echo esc_html( $klinik_b['tagline'] ?: 'Info antrean' ); ?></p>
				</div>
			</div>
			<div class="tv-clock" role="timer" aria-label="Waktu sekarang">
				<?php echo call_user_func( $klinik_i, 'clock' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
				<div>
					<strong data-clock><?php echo esc_html( wp_date( 'H.i' ) ); ?></strong>
					<span data-q="date"><?php echo esc_html( $klinik_q['date'] ); ?></span>
				</div>
			</div>
			<div class="tv-tools">
				<button type="button" data-sound aria-pressed="false" title="Suara panggilan"><span data-on hidden><?php echo call_user_func( $klinik_i, 'volume' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span><span data-off><?php echo call_user_func( $klinik_i, 'volume-off' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span><span class="tv-tool-label">Suara</span></button>
				<button type="button" data-fullscreen title="Layar penuh (F)"><span data-on hidden><?php echo call_user_func( $klinik_i, 'compress' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span><span data-off><?php echo call_user_func( $klinik_i, 'expand' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span><span class="tv-tool-label">Layar penuh</span></button>
			</div>
		</header>

		<p class="tv-notice" data-q="notice" <?php echo $klinik_q['open'] ? 'hidden' : ''; ?>><?php echo esc_html( $klinik_q['notice'] ?: 'Klinik tutup hari ini' ); ?></p>

		<div class="tv-grid">
			<section class="tv-now" aria-live="polite">
				<h2><?php echo call_user_func( $klinik_i, 'stethoscope' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> Sedang dilayani</h2>
				<div class="tv-nums" data-q="now">
					<?php echo $klinik_q['now'] ? implode( '', array_map( $klinik_tile, $klinik_q['now'] ) ) : '<p class="tv-none">Belum ada</p>'; // phpcs:ignore WordPress.Security.EscapeOutput ?>
				</div>
			</section>
			<section class="tv-next">
				<h2><?php echo call_user_func( $klinik_i, 'ticket' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> Berikutnya</h2>
				<div class="tv-nums" data-q="next">
					<?php echo $klinik_q['next'] ? implode( '', array_map( $klinik_tile, $klinik_q['next'] ) ) : '<p class="tv-none">Tidak ada antrean</p>'; // phpcs:ignore WordPress.Security.EscapeOutput ?>
				</div>
			</section>
		</div>

		<footer class="tv-foot">
			<div class="tv-stats">
				<span><?php echo call_user_func( $klinik_i, 'users' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><strong data-q="waiting"><?php echo (int) $klinik_q['waiting']; ?></strong> menunggu</span>
				<span><?php echo call_user_func( $klinik_i, 'check' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><strong data-q="done"><?php echo (int) $klinik_q['done']; ?></strong> selesai</span>
				<span <?php echo $klinik_q['hours'] ? '' : 'hidden'; ?>><?php echo call_user_func( $klinik_i, 'calendar' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>Buka <strong data-q="hours"><?php echo esc_html( $klinik_q['hours'] ); ?></strong></span>
				<span class="tv-offline" data-offline hidden>Koneksi terputus, mencoba lagi…</span>
			</div>
			<?php if ( $klinik_m ) : ?>
				<div class="tv-marquee"><?php echo call_user_func( $klinik_i, 'megaphone' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><div class="tv-marquee-track"><span><?php echo esc_html( $klinik_m ); ?></span></div></div>
			<?php endif; ?>
			<?php $klinik_credit = Klinik_Portal::credit( $klinik_b ); ?>
			<?php if ( $klinik_credit ) : ?><small class="tv-credit"><?php echo esc_html( $klinik_credit ); ?></small><?php endif; ?>
		</footer>
	</div>
<?php endif; ?>
