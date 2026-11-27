<?php
defined( 'ABSPATH' ) || exit;
get_header();

$ks        = ks_clinic();
$ks_days   = array( 1 => 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu' );
$ks_today  = (int) wp_date( 'N' );
$ks_status = ks_today_status();
$ks_time   = static function ( $t ) {
	return str_replace( ':', '.', $t );
};
?>
<section class="ks-hero">
	<div class="ks-container ks-hero-grid">
		<div class="ks-hero-copy">
			<h1><?php echo esc_html( get_theme_mod( 'ks_hero_title', 'Berobat lebih tenang, tanpa lama mengantre.' ) ); ?></h1>
			<p><?php echo esc_html( get_theme_mod( 'ks_hero_text', 'Klinik umum untuk seluruh keluarga. Daftar dari rumah, datang sesuai jadwal, dan riwayat berobat Anda tersimpan rapi.' ) ); ?></p>
			<div class="ks-actions">
				<a class="ks-btn ks-btn-primary ks-btn-lg" href="<?php echo esc_url( ks_register_url() ); ?>">Daftar online</a>
				<?php if ( ks_status_url() ) : ?>
					<a class="ks-btn ks-btn-lg" href="<?php echo esc_url( ks_status_url() ); ?>">Cek kunjungan</a>
				<?php endif; ?>
			</div>
		</div>
		<?php if ( $ks['multi'] ) : ?>
			<aside class="ks-ticket" aria-label="Status klinik hari ini">
				<div class="ks-ticket-top">
					<span>Hari ini</span>
					<strong><?php echo esc_html( count( $ks['clinics'] ) ); ?> klinik</strong>
				</div>
				<ul>
					<?php foreach ( $ks['clinics'] as $ks_c ) : ?>
						<li><a href="<?php echo esc_url( $ks_c['url'] ); ?>"><?php echo esc_html( $ks_c['name'] ); ?></a><span><?php echo esc_html( ks_today_status( $ks_c['id'] ) ); ?></span></li>
					<?php endforeach; ?>
				</ul>
			</aside>
		<?php elseif ( $ks['hours'] ) : ?>
			<aside class="ks-ticket" aria-label="Jam buka">
				<div class="ks-ticket-top">
					<span>Jam buka</span>
					<strong><?php echo esc_html( $ks_status ); ?></strong>
				</div>
				<ul>
					<?php foreach ( $ks_days as $n => $name ) : ?>
						<?php $ks_h = $ks['hours'][ $n ] ?? array( 'closed' => 1 ); ?>
						<li class="<?php echo $n === $ks_today ? 'is-today' : ''; ?>">
							<span><?php echo esc_html( $name ); ?></span>
							<span><?php echo ! empty( $ks_h['closed'] ) ? 'Tutup' : esc_html( $ks_time( $ks_h['open'] ) . ' – ' . $ks_time( $ks_h['close'] ) ); ?></span>
						</li>
					<?php endforeach; ?>
				</ul>
			</aside>
		<?php endif; ?>
	</div>
</section>

<?php if ( $ks['multi'] ) : ?>
	<section class="ks-section" id="lokasi">
		<div class="ks-container">
			<h2>Klinik kami</h2>
			<ul class="ks-clinics">
				<?php foreach ( $ks['clinics'] as $ks_c ) : ?>
					<li>
						<h3><a href="<?php echo esc_url( Klinik_Portal::clinic_home_url( $ks_c['slug'] ) ); ?>"><?php echo esc_html( $ks_c['name'] ); ?></a></h3>
						<p class="ks-open"><?php echo esc_html( ks_today_status( $ks_c['id'] ) ); ?></p>
						<?php if ( $ks_c['address'] ) : ?><p><?php echo nl2br( esc_html( $ks_c['address'] ) ); ?></p><?php endif; ?>
						<details>
							<summary>Jam buka</summary>
							<ul class="ks-hours">
								<?php foreach ( $ks_days as $n => $name ) : ?>
									<?php $ks_h = $ks_c['hours'][ $n ] ?? array( 'closed' => 1 ); ?>
									<li><span><?php echo esc_html( $name ); ?></span><span><?php echo ! empty( $ks_h['closed'] ) ? 'Tutup' : esc_html( $ks_time( $ks_h['open'] ) . ' – ' . $ks_time( $ks_h['close'] ) ); ?></span></li>
								<?php endforeach; ?>
							</ul>
						</details>
						<div class="ks-actions">
							<a class="ks-btn ks-btn-primary" href="<?php echo esc_url( $ks_c['url'] ); ?>">Daftar di sini</a>
							<a class="ks-btn" href="<?php echo esc_url( klinik_page_url( 'antrean', $ks_c['slug'] ) ); ?>" target="_blank" rel="noopener">Info antrean</a>
							<?php if ( $ks_c['phone'] ) : ?><a class="ks-btn" href="tel:<?php echo esc_attr( preg_replace( '/[^\d+]/', '', $ks_c['phone'] ) ); ?>">Telepon</a><?php endif; ?>
						</div>
					</li>
				<?php endforeach; ?>
			</ul>
		</div>
	</section>
<?php endif; ?>

<?php if ( $ks['services'] ) : ?>
	<section class="ks-section" id="layanan">
		<div class="ks-container">
			<h2>Layanan kami</h2>
			<ul class="ks-services">
				<?php foreach ( $ks['services'] as $ks_s ) : ?>
					<li><h3><?php echo esc_html( $ks_s['name'] ); ?></h3><p><?php echo esc_html( $ks_s['desc'] ); ?></p></li>
				<?php endforeach; ?>
			</ul>
		</div>
	</section>
<?php endif; ?>

<section class="ks-section ks-band">
	<div class="ks-container">
		<h2>Cara berobat</h2>
		<ol class="ks-steps">
			<li><h3>Daftar</h3><p>Isi data diri dan pilih jadwal lewat formulir online, atau datang langsung ke klinik.</p></li>
			<li><h3>Datang sesuai jadwal</h3><p>Tunjukkan kode pendaftaran ke petugas. Bawa identitas dan kartu BPJS atau asuransi bila ada.</p></li>
			<li><h3>Periksa dan kontrol</h3><p>Dokter mencatat hasil pemeriksaan. Bila perlu kontrol, klinik akan mengingatkan jadwalnya.</p></li>
		</ol>
	</div>
</section>

<?php if ( $ks['doctors'] ) : ?>
	<section class="ks-section" id="dokter">
		<div class="ks-container">
			<h2>Dokter kami</h2>
			<ul class="ks-doctors">
				<?php foreach ( $ks['doctors'] as $ks_d ) : ?>
					<?php
					$ks_photo = get_user_meta( $ks_d->ID, 'klinik_photo', true );
					$ks_sched = get_user_meta( $ks_d->ID, 'klinik_schedule', true );
					$ks_spec  = get_user_meta( $ks_d->ID, 'klinik_specialty', true );
					?>
					<li>
						<?php if ( $ks_photo ) : ?>
							<img src="<?php echo esc_url( $ks_photo ); ?>" alt="" loading="lazy" width="72" height="72">
						<?php else : ?>
							<span class="ks-initial" aria-hidden="true"><?php echo esc_html( mb_substr( preg_replace( '/^(dr|drg)\.?\s*/i', '', $ks_d->display_name ), 0, 1 ) ); ?></span>
						<?php endif; ?>
						<div>
							<h3><?php echo esc_html( $ks_d->display_name ); ?></h3>
							<?php if ( $ks_spec ) : ?><p><?php echo esc_html( $ks_spec ); ?></p><?php endif; ?>
							<?php if ( $ks_sched ) : ?><p class="ks-muted"><?php echo esc_html( $ks_sched ); ?></p><?php endif; ?>
							<?php if ( $ks['multi'] ) : ?>
								<p class="ks-muted"><?php echo esc_html( implode( ' · ', array_map( array( 'Klinik_Clinics', 'name' ), Klinik_Clinics::user_ids( $ks_d->ID ) ) ) ); ?></p>
							<?php endif; ?>
						</div>
					</li>
				<?php endforeach; ?>
			</ul>
		</div>
	</section>
<?php endif; ?>

<section class="ks-section ks-split"<?php echo $ks['multi'] ? '' : ' id="lokasi"'; ?>>
	<div class="ks-container ks-split-grid<?php echo $ks['multi'] ? ' is-single' : ''; ?>">
		<?php if ( ! $ks['multi'] ) : ?>
		<div>
			<h2>Lokasi dan kontak</h2>
			<?php if ( $ks['address'] ) : ?><p class="ks-address"><?php echo nl2br( esc_html( $ks['address'] ) ); ?></p><?php endif; ?>
			<div class="ks-actions">
				<?php if ( get_theme_mod( 'ks_maps_url' ) ) : ?>
					<a class="ks-btn" target="_blank" rel="noopener" href="<?php echo esc_url( get_theme_mod( 'ks_maps_url' ) ); ?>">Buka peta</a>
				<?php endif; ?>
				<?php if ( ks_wa_url() ) : ?>
					<a class="ks-btn" target="_blank" rel="noopener" href="<?php echo esc_url( ks_wa_url() ); ?>">WhatsApp</a>
				<?php endif; ?>
				<?php if ( $ks['phone'] ) : ?>
					<a class="ks-btn" href="tel:<?php echo esc_attr( preg_replace( '/[^\d+]/', '', $ks['phone'] ) ); ?>"><?php echo esc_html( $ks['phone'] ); ?></a>
				<?php endif; ?>
			</div>
		</div>
		<?php endif; ?>
		<div class="ks-faq">
			<h2>Pertanyaan umum</h2>
			<?php foreach ( ks_faq_defaults() as $ks_n => $ks_qa ) : ?>
				<?php
				$ks_q = get_theme_mod( "ks_faq_q$ks_n", $ks_qa[0] );
				$ks_a = get_theme_mod( "ks_faq_a$ks_n", $ks_qa[1] );
				if ( ! $ks_q ) {
					continue;
				}
				?>
				<details><summary><?php echo esc_html( $ks_q ); ?></summary><p><?php echo esc_html( $ks_a ); ?></p></details>
			<?php endforeach; ?>
		</div>
	</div>
</section>
<?php
get_footer();
