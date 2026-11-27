<?php
/**
 * Form pendaftaran publik.
 *
 * @var array  $errors
 * @var array  $values
 * @var string $mode
 * @var string $limit
 * @var array  $clinic
 */
defined( 'ABSPATH' ) || exit;

$klinik_v      = static function ( $k ) use ( $values ) {
	return isset( $values[ $k ] ) && is_string( $values[ $k ] ) ? $values[ $k ] : '';
};
$klinik_doctors = klinik_doctors( true );
$klinik_date    = $klinik_v( 'visit_date' );
$klinik_times   = klinik_is_date( $klinik_date ) ? Klinik_Visits::open_slots( $klinik_date ) : array();
?>
<div class="klinik-public">
	<?php if ( ! empty( $errors['_'] ) ) : ?>
		<div class="klinik-banner" role="alert"><?php echo esc_html( $errors['_'] ); ?></div>
	<?php endif; ?>

	<p class="klinik-at">
		<span>Mendaftar di</span> <strong><?php echo esc_html( $clinic['name'] ); ?></strong>
		<?php if ( count( Klinik_Clinics::all( true ) ) > 1 ) : ?>
			<a href="<?php echo esc_url( klinik_page_url( 'register' ) ); ?>">Ganti klinik</a>
		<?php endif; ?>
	</p>

	<ol class="klinik-steps" hidden>
		<li>Jenis pasien</li><li data-step-new>Data diri</li><li>Jadwal</li><li>Kirim</li>
	</ol>

	<form method="post" class="klinik-register" data-klinik-register data-clinic="<?php echo (int) $clinic['id']; ?>">
		<input type="hidden" name="klinik_public" value="register">
		<input type="hidden" name="clinic_id" value="<?php echo (int) $clinic['id']; ?>">
		<?php wp_nonce_field( 'klinik_register', 'klinik_nonce', false ); ?>
		<div class="klinik-hp" aria-hidden="true"><label>Website <input type="text" name="klinik_website" tabindex="-1" autocomplete="off"></label></div>

		<section class="klinik-step">
			<h2>Apakah Anda pernah berobat di sini?</h2>
			<div class="klinik-choice">
				<label><input type="radio" name="patient_mode" value="new" <?php checked( $mode, 'new' ); ?>><span><strong>Pasien baru</strong><small>Baru pertama kali datang, belum terdaftar di sistem</small></span></label>
				<label><input type="radio" name="patient_mode" value="returning" <?php checked( $mode, 'returning' ); ?>><span><strong>Pernah berobat</strong><small>Sudah punya No. RM atau data di klinik</small></span></label>
			</div>
			<div class="klinik-grid" data-mode-returning>
				<div class="klinik-field <?php echo isset( $errors['identifier'] ) ? 'has-error' : ''; ?>">
					<label for="klinik-identifier">No. RM atau NIK</label>
					<input id="klinik-identifier" name="identifier" value="<?php echo esc_attr( $klinik_v( 'identifier' ) ); ?>" autocomplete="off">
					<?php if ( isset( $errors['identifier'] ) ) : ?><p class="klinik-error"><?php echo esc_html( $errors['identifier'] ); ?></p><?php endif; ?>
				</div>
				<div class="klinik-field">
					<label for="klinik-identity-birth">Tanggal lahir</label>
					<input id="klinik-identity-birth" type="date" name="identity_birth" max="<?php echo esc_attr( klinik_today() ); ?>" value="<?php echo esc_attr( $klinik_v( 'identity_birth' ) ); ?>">
				</div>
			</div>
		</section>

		<section class="klinik-step" data-mode-new>
			<h2>Data diri pasien</h2>
			<p class="klinik-lead">Bila mendaftarkan anak atau keluarga, isi dengan data pasien yang akan diperiksa.</p>
			<?php include KLINIK_DIR . 'includes/patient-fields.php'; ?>
		</section>

		<section class="klinik-step">
			<h2>Pilih jadwal kunjungan</h2>
			<div class="klinik-grid">
				<div class="klinik-field <?php echo isset( $errors['service'] ) ? 'has-error' : ''; ?>">
					<label for="klinik-service">Layanan <span class="klinik-req" aria-hidden="true">*</span></label>
					<select id="klinik-service" name="service" required data-price-select>
						<option value="">Pilih layanan</option>
						<?php echo Klinik_Settings::service_options( $klinik_v( 'service' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
					</select>
					<p class="k-price-note" data-price-note hidden></p>
					<?php if ( isset( $errors['service'] ) ) : ?><p class="klinik-error"><?php echo esc_html( $errors['service'] ); ?></p><?php endif; ?>
				</div>
				<div class="klinik-field">
					<label for="klinik-doctor">Dokter</label>
					<select id="klinik-doctor" name="doctor_id">
						<option value="0">Dokter yang tersedia</option>
						<?php foreach ( $klinik_doctors as $d ) : ?>
							<option value="<?php echo (int) $d->ID; ?>" <?php selected( $klinik_v( 'doctor_id' ), (string) $d->ID ); ?>><?php echo esc_html( $d->display_name ); ?></option>
						<?php endforeach; ?>
					</select>
				</div>
				<div class="klinik-field <?php echo isset( $errors['visit_date'] ) ? 'has-error' : ''; ?>">
					<label for="klinik-date">Tanggal <span class="klinik-req" aria-hidden="true">*</span></label>
					<input id="klinik-date" type="date" name="visit_date" required min="<?php echo esc_attr( klinik_today() ); ?>" max="<?php echo esc_attr( $limit ); ?>" value="<?php echo esc_attr( $klinik_date ); ?>">
					<?php if ( isset( $errors['visit_date'] ) ) : ?><p class="klinik-error"><?php echo esc_html( $errors['visit_date'] ); ?></p><?php endif; ?>
				</div>
				<div class="klinik-field">
					<label for="klinik-time">Jam <span class="klinik-req" aria-hidden="true">*</span></label>
					<select id="klinik-time" name="visit_time" required>
						<option value="">Pilih tanggal dulu</option>
						<?php foreach ( $klinik_times as $t ) : ?>
							<option <?php selected( $klinik_v( 'visit_time' ), $t ); ?>><?php echo esc_html( $t ); ?></option>
						<?php endforeach; ?>
					</select>
					<small data-slot-note aria-live="polite"></small>
				</div>
				<div class="klinik-field is-full">
					<label for="klinik-complaint">Keluhan atau keperluan</label>
					<textarea id="klinik-complaint" name="complaint" rows="3"><?php echo esc_textarea( $klinik_v( 'complaint' ) ); ?></textarea>
				</div>
			</div>
		</section>

		<section class="klinik-step">
			<h2>Persetujuan</h2>
			<div class="klinik-field <?php echo isset( $errors['consent'] ) ? 'has-error' : ''; ?>">
				<label class="klinik-consent"><input type="checkbox" name="consent" value="1" required <?php checked( $klinik_v( 'consent' ), '1' ); ?>> <span><?php echo esc_html( Klinik_Settings::get( 'consent_text' ) ); ?></span></label>
				<label class="klinik-consent" data-guardian hidden><input type="checkbox" name="guardian_consent" value="1" <?php checked( $klinik_v( 'guardian_consent' ), '1' ); ?>> <span>Saya orang tua atau wali pasien, dan menyetujui pengolahan data anak ini.</span></label>
				<?php if ( isset( $errors['consent'] ) ) : ?><p class="klinik-error"><?php echo esc_html( $errors['consent'] ); ?></p><?php endif; ?>
			</div>
			<?php klinik_privacy_notice( $clinic['name'] ); ?>
			<p class="klinik-lead">Keadaan gawat darurat? Jangan menunggu pendaftaran. Segera datang ke IGD terdekat atau hubungi 119.</p>
			<button type="submit" class="klinik-btn" formnovalidate>Kirim pendaftaran</button>
		</section>

		<div class="klinik-nav" hidden>
			<button type="button" class="klinik-btn klinik-btn-ghost" data-prev>Kembali</button>
			<button type="button" class="klinik-btn" data-next>Lanjut</button>
		</div>
	</form>
</div>
