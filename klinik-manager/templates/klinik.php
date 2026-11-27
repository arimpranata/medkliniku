<?php
defined( 'ABSPATH' ) || exit;

$klinik_id    = (int) $klinik_brand['id'];
$klinik_s     = Klinik_Settings::all( $klinik_id );
$klinik_slug  = $klinik_brand['slug'];
$klinik_links = array();
foreach ( Klinik_Portal::clinic_links( $klinik_slug ) as $klinik_l ) {
	$klinik_links[ $klinik_l['key'] ] = $klinik_l['url'];
}
$klinik_days    = array( 1 => 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu' );
$klinik_today   = (int) wp_date( 'N' );
$klinik_time    = static function ( $t ) {
	return str_replace( ':', '.', (string) $t );
};
$klinik_doctors  = klinik_doctors( true, $klinik_id );
$klinik_services = Klinik_Settings::services( $klinik_id );
$klinik_q        = Klinik_Portal::queue_state( $klinik_id );
$klinik_status   = $klinik_s['temp_closed'] && $klinik_s['temp_message'] ? $klinik_s['temp_message'] : Klinik_Portal::open_status( $klinik_id );
$klinik_i        = array( 'Klinik_Portal', 'icon' );
$klinik_ld       = array_filter(
	array(
		'@context'  => 'https://schema.org',
		'@type'     => 'MedicalClinic',
		'name'      => $klinik_brand['name'],
		'url'       => Klinik_Portal::clinic_home_url( $klinik_slug ),
		'address'   => $klinik_s['address'],
		'telephone' => $klinik_s['phone'],
		'logo'      => $klinik_brand['logo'],
	)
);
$klinik_wa_url   = $klinik_s['whatsapp'] ? 'https://wa.me/' . klinik_normalize_phone( $klinik_s['whatsapp'] ) : '';
?>
<script type="application/ld+json"><?php echo wp_json_encode( $klinik_ld, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ); // phpcs:ignore WordPress.Security.EscapeOutput ?></script>

<section class="cl-hero<?php echo $klinik_brand['bg'] ? ' has-image' : ''; ?>"<?php echo $klinik_brand['bg'] ? ' style="--pg-img:url(' . esc_url( $klinik_brand['bg'] ) . ')"' : ''; ?>>
	<div class="cl-hero-in">
		<div class="cl-copy">
			<?php if ( $klinik_brand['logo'] ) : ?><img class="cl-logo" src="<?php echo esc_url( $klinik_brand['logo'] ); ?>" alt=""><?php endif; ?>
			<h1><?php echo esc_html( $klinik_brand['name'] ); ?></h1>
			<?php if ( $klinik_brand['tagline'] ) : ?><p class="cl-tagline"><?php echo esc_html( $klinik_brand['tagline'] ); ?></p><?php endif; ?>
			<div class="cl-actions">
				<a class="cl-btn" href="<?php echo esc_url( $klinik_links['daftar'] ); ?>"><?php echo call_user_func( $klinik_i, 'calendar' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>Daftar kunjungan</a>
				<a class="cl-btn is-line" href="<?php echo esc_url( $klinik_links['masuk'] ); ?>"><?php echo call_user_func( $klinik_i, 'lock' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>Masuk</a>
			</div>
		</div>
		<aside class="cl-live" data-live-queue="<?php echo (int) $klinik_id; ?>" aria-label="Antrean hari ini">
			<p class="cl-open"><?php echo call_user_func( $klinik_i, 'clock' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php echo esc_html( $klinik_status ); ?></p>
			<div class="cl-live-num">
				<span>Sedang dilayani</span>
				<strong data-live="now"><?php echo $klinik_q['now'] ? esc_html( implode( ', ', wp_list_pluck( $klinik_q['now'], 'no' ) ) ) : '–'; ?></strong>
			</div>
			<?php $klinik_th = Klinik_Settings::hours_for( klinik_today(), $klinik_id ); ?>
			<?php if ( $klinik_th ) : ?>
				<p class="cl-today">Hari ini <?php echo esc_html( $klinik_time( $klinik_th['open'] ) . ' – ' . $klinik_time( $klinik_th['close'] ) ); ?><?php echo ! empty( $klinik_th['break_start'] ) && ! empty( $klinik_th['break_end'] ) ? esc_html( ' · istirahat ' . $klinik_time( $klinik_th['break_start'] ) . ' – ' . $klinik_time( $klinik_th['break_end'] ) ) : ''; ?></p>
			<?php endif; ?>
			<p class="cl-live-sub"><strong data-live="waiting"><?php echo (int) $klinik_q['waiting']; ?></strong> pasien menunggu</p>
			<a href="<?php echo esc_url( $klinik_links['antrean'] ); ?>" target="_blank" rel="noopener">Buka layar antrean</a>
		</aside>
	</div>
</section>

<?php if ( $klinik_services ) : ?>
	<section class="cl-section" id="layanan">
		<div class="cl-in">
			<div class="cl-head">
				<h2>Layanan kami</h2>
				<div class="cl-arrows" data-slider-nav hidden>
					<button type="button" data-slide="-1" aria-label="Layanan sebelumnya"><?php echo call_user_func( $klinik_i, 'chevron-left' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
					<button type="button" data-slide="1" aria-label="Layanan berikutnya"><?php echo call_user_func( $klinik_i, 'chevron-right' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
				</div>
			</div>
			<ul class="cl-services" data-slider tabindex="0" aria-label="Daftar layanan, geser untuk melihat lainnya">
				<?php foreach ( $klinik_services as $klinik_index => $klinik_service ) : ?>
					<li style="--tone:<?php echo (int) ( $klinik_index % 4 ); ?>">
						<span class="cl-ico"><?php echo call_user_func( $klinik_i, Klinik_Portal::service_icon( $klinik_service['name'], $klinik_index ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
						<h3><?php echo esc_html( $klinik_service['name'] ); ?></h3>
						<?php if ( $klinik_service['desc'] ) : ?><p><?php echo esc_html( $klinik_service['desc'] ); ?></p><?php endif; ?>
						<?php if ( $klinik_service['price'] ) : ?><p class="cl-price"><span>Estimasi biaya</span> <?php echo esc_html( $klinik_service['price'] ); ?></p><?php endif; ?>
						<a href="<?php echo esc_url( $klinik_links['daftar'] ); ?>">Daftar</a>
					</li>
				<?php endforeach; ?>
			</ul>
		</div>
	</section>
<?php endif; ?>

<?php if ( $klinik_doctors ) : ?>
	<section class="cl-section is-tint" id="dokter">
		<div class="cl-in">
			<h2>Dokter kami</h2>
			<ul class="cl-doctors" data-swipe-m>
				<?php foreach ( $klinik_doctors as $klinik_d ) : ?>
					<?php
					$klinik_photo = (string) get_user_meta( $klinik_d->ID, 'klinik_photo', true );
					$klinik_plain = preg_replace( '/^(dr|drg)\.?\s*/i', '', $klinik_d->display_name );
					?>
					<li>
						<?php if ( $klinik_photo ) : ?>
							<img src="<?php echo esc_url( $klinik_photo ); ?>" alt="" loading="lazy">
						<?php else : ?>
							<span class="cl-initial" aria-hidden="true"><?php echo esc_html( mb_strtoupper( mb_substr( $klinik_plain, 0, 1 ) ) ); ?></span>
						<?php endif; ?>
						<div>
							<h3><?php echo esc_html( $klinik_d->display_name ); ?></h3>
							<p><?php echo esc_html( (string) get_user_meta( $klinik_d->ID, 'klinik_specialty', true ) ); ?></p>
							<small><?php echo esc_html( (string) get_user_meta( $klinik_d->ID, 'klinik_schedule', true ) ); ?></small>
						</div>
					</li>
				<?php endforeach; ?>
			</ul>
		</div>
	</section>
<?php endif; ?>

<section class="cl-section" id="lokasi">
	<div class="cl-in cl-two">
		<div class="cl-panel">
			<h2>Jam buka</h2>
			<p class="cl-now"><?php echo call_user_func( $klinik_i, 'clock' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php echo esc_html( $klinik_status ); ?></p>
			<table class="cl-hours">
				<thead><tr><th scope="col">Hari</th><th scope="col">Jam buka</th><th scope="col">Istirahat</th></tr></thead>
				<tbody>
				<?php foreach ( $klinik_days as $klinik_n => $klinik_name ) : ?>
					<?php
					$klinik_h      = wp_parse_args( $klinik_s['hours'][ $klinik_n ] ?? array(), array( 'open' => '', 'close' => '', 'break_start' => '', 'break_end' => '', 'closed' => 1 ) );
					$klinik_closed = ! empty( $klinik_h['closed'] ) || ! $klinik_h['open'];
					?>
					<tr class="<?php echo $klinik_n === $klinik_today ? 'is-today' : ''; ?><?php echo $klinik_closed ? ' is-closed' : ''; ?>">
						<th scope="row"><?php echo esc_html( $klinik_name ); ?><?php echo $klinik_n === $klinik_today ? ' <span>Hari ini</span>' : ''; ?></th>
						<td><?php echo $klinik_closed ? 'Tutup' : esc_html( $klinik_time( $klinik_h['open'] ) . ' – ' . $klinik_time( $klinik_h['close'] ) ); ?></td>
						<td><?php echo ! $klinik_closed && $klinik_h['break_start'] && $klinik_h['break_end'] ? esc_html( $klinik_time( $klinik_h['break_start'] ) . ' – ' . $klinik_time( $klinik_h['break_end'] ) ) : '–'; ?></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
			<?php $klinik_holidays = Klinik_Settings::upcoming_holidays( $klinik_id ); ?>
			<?php if ( $klinik_holidays ) : ?>
				<h3 class="cl-sub">Libur mendatang</h3>
				<ul class="cl-holidays">
					<?php foreach ( $klinik_holidays as $klinik_date => $klinik_label ) : ?>
						<li><span><?php echo esc_html( klinik_date( $klinik_date, true ) ); ?></span><?php echo $klinik_label ? '<small>' . esc_html( $klinik_label ) . '</small>' : ''; ?></li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
			<p class="cl-hours-note">Pendaftaran online mengikuti jam di atas, kecuali saat istirahat.</p>
		</div>
		<div class="cl-panel">
			<h2>Lokasi dan kontak</h2>
			<?php if ( $klinik_s['address'] ) : ?><p class="cl-address"><?php echo nl2br( esc_html( $klinik_s['address'] ) ); ?></p><?php endif; ?>
			<div class="cl-contact">
				<?php if ( $klinik_s['phone'] ) : ?><a href="tel:<?php echo esc_attr( preg_replace( '/[^\d+]/', '', $klinik_s['phone'] ) ); ?>"><?php echo call_user_func( $klinik_i, 'phone' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php echo esc_html( $klinik_s['phone'] ); ?></a><?php endif; ?>
				<?php if ( $klinik_wa_url ) : ?><a href="<?php echo esc_url( $klinik_wa_url ); ?>" target="_blank" rel="noopener"><?php echo call_user_func( $klinik_i, 'chat' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>WhatsApp</a><?php endif; ?>
				<?php if ( $klinik_s['maps_url'] ) : ?><a href="<?php echo esc_url( $klinik_s['maps_url'] ); ?>" target="_blank" rel="noopener"><?php echo call_user_func( $klinik_i, 'pin' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>Buka peta</a><?php endif; ?>
			</div>
		</div>
	</div>
</section>

<section class="cl-cta">
	<div class="cl-in">
		<h2>Daftar dari rumah, datang sesuai jadwal</h2>
		<a class="cl-btn" href="<?php echo esc_url( $klinik_links['daftar'] ); ?>">Daftar kunjungan</a>
	</div>
</section>

<nav class="m-bar" aria-label="Aksi cepat" data-m-bar>
	<a class="m-bar-main" href="<?php echo esc_url( $klinik_links['daftar'] ); ?>"><?php echo call_user_func( $klinik_i, 'calendar' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><span>Daftar kunjungan</span></a>
	<a href="<?php echo esc_url( $klinik_links['antrean'] ); ?>" target="_blank" rel="noopener"><?php echo call_user_func( $klinik_i, 'clock' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><span>Antrean</span></a>
	<?php if ( $klinik_wa_url ) : ?>
		<a href="<?php echo esc_url( $klinik_wa_url ); ?>" target="_blank" rel="noopener"><?php echo call_user_func( $klinik_i, 'chat' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><span>WhatsApp</span></a>
	<?php endif; ?>
	<a href="<?php echo esc_url( $klinik_links['masuk'] ); ?>"><?php echo call_user_func( $klinik_i, 'lock' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><span>Masuk</span></a>
</nav>
