<?php
defined( 'ABSPATH' ) || exit;

$klinik_uid   = get_current_user_id();
$klinik_ids   = Klinik_Portal::patients_of( $klinik_uid );
$klinik_infos = array(
	'terhubung' => 'Berkas pasien berhasil dihubungkan.',
	'terdaftar' => 'Pendaftaran diterima dan menunggu konfirmasi klinik.',
	'batal'     => 'Kunjungan dibatalkan.',
);
$klinik_info  = isset( $_GET['info'] ) ? sanitize_key( $_GET['info'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
?>
<div class="klinik-wrap portal-pasien">
	<header class="k-head"><div><h1>Halo, <?php echo esc_html( wp_get_current_user()->display_name ); ?></h1><p>Jadwal dan riwayat berobat Anda.</p></div></header>
	<?php if ( Klinik_Portal::$error ) : ?><div class="k-flash is-bad" role="alert"><?php echo esc_html( Klinik_Portal::$error ); ?></div><?php endif; ?>
	<?php if ( isset( $klinik_infos[ $klinik_info ] ) ) : ?><div class="k-flash is-ok" role="status"><?php echo esc_html( $klinik_infos[ $klinik_info ] ); ?></div><?php endif; ?>

	<?php if ( ! Klinik_Crypto::ready() ) : ?>
		<div class="k-flash is-bad">Layanan sedang tidak tersedia. Silakan hubungi klinik.</div>
	<?php else : ?>

	<?php
	foreach ( $klinik_ids as $klinik_id ) :
		$patient = Klinik_Patients::get( $klinik_id );
		if ( ! $patient ) {
			continue;
		}
		Klinik_Clinics::set_context( $patient['clinic_id'] );
		Klinik_Audit::log( 'patient_view', $patient['id'] );
		$klinik_today_str = klinik_today();
		$klinik_visits    = Klinik_Visits::for_patient( $patient['id'] );
		$klinik_upcoming  = array_filter(
			$klinik_visits,
			static function ( $v ) use ( $klinik_today_str ) {
				return $v['visit_date'] >= $klinik_today_str && in_array( $v['status'], array( 'pending', 'confirmed', 'in_progress' ), true );
			}
		);
		$klinik_records   = array_filter(
			Klinik_Records::for_patient( $patient['id'] ),
			static function ( $r ) {
				return 'final' === $r['status'];
			}
		);
		$klinik_follow    = array_filter(
			Klinik_Followups::for_patient( $patient['id'] ),
			static function ( $f ) {
				return in_array( $f['status'], array( 'scheduled', 'contacted', 'booked' ), true );
			}
		);
		?>
		<section class="p-file">
			<header class="p-file-head">
				<div>
					<h2><?php echo esc_html( $patient['full_name'] ); ?></h2>
					<p class="k-muted"><span class="k-mono"><?php echo esc_html( $patient['mrn'] ); ?></span> · <?php echo esc_html( Klinik_Clinics::name( $patient['clinic_id'] ) ); ?></p>
				</div>
				<?php if ( ! in_array( strtolower( trim( $patient['allergies'] ) ), array( '', '-', 'tidak ada', 'tidak', 'nihil' ), true ) ) : ?><p class="p-allergy">Alergi: <?php echo esc_html( $patient['allergies'] ); ?></p><?php endif; ?>
			</header>

			<div class="k-columns">
				<div>
					<section class="k-card">
						<h3>Kunjungan mendatang</h3>
						<?php if ( ! $klinik_upcoming ) : ?>
							<p class="k-empty">Belum ada jadwal kunjungan.</p>
						<?php endif; ?>
						<ul class="k-list k-stack">
							<?php foreach ( $klinik_upcoming as $v ) : ?>
								<?php $klinik_q = $v['visit_date'] === $klinik_today_str ? Klinik_Portal::queue_state( $v['clinic_id'] ) : null; ?>
								<li>
									<strong><?php echo esc_html( klinik_date( $v['visit_date'], true ) . ', ' . $v['visit_time'] ); ?></strong>
									<small><?php echo esc_html( $v['service'] . ' · Nomor ' . $v['queue_no'] ); ?></small>
									<span class="k-badge is-<?php echo esc_attr( $v['status'] ); ?>"><?php echo esc_html( klinik_label( 'visit', $v['status'] ) ); ?></span>
									<?php if ( $klinik_q && $klinik_q['now'] ) : ?>
										<small>Sedang dilayani: nomor <?php echo esc_html( implode( ', ', wp_list_pluck( $klinik_q['now'], 'no' ) ) ); ?></small>
									<?php endif; ?>
									<?php if ( in_array( $v['status'], array( 'pending', 'confirmed' ), true ) ) : ?>
										<form method="post" class="p-inline">
											<input type="hidden" name="klinik_patient_do" value="cancel">
											<input type="hidden" name="visit_id" value="<?php echo (int) $v['id']; ?>">
											<?php wp_nonce_field( 'klinik_pasien_cancel', 'klinik_nonce', false ); ?>
											<button class="k-btn k-btn-ghost" data-confirm="Batalkan kunjungan ini?">Batalkan</button>
										</form>
									<?php endif; ?>
								</li>
							<?php endforeach; ?>
						</ul>
						<?php foreach ( $klinik_follow as $f ) : ?>
							<p class="p-follow">Jadwal kontrol: <strong><?php echo esc_html( klinik_date( $f['due_date'], true ) ); ?></strong> <span class="k-badge"><?php echo esc_html( klinik_label( 'followup', $f['status'] ) ); ?></span></p>
						<?php endforeach; ?>
					</section>

					<form method="post" class="k-card" data-slots data-clinic="<?php echo (int) $patient['clinic_id']; ?>">
						<h3>Daftar kunjungan</h3>
						<input type="hidden" name="klinik_patient_do" value="book">
						<input type="hidden" name="patient_id" value="<?php echo (int) $patient['id']; ?>">
						<?php wp_nonce_field( 'klinik_pasien_book', 'klinik_nonce', false ); ?>
						<div class="klinik-grid">
							<div class="klinik-field is-full"><label for="b-s-<?php echo (int) $klinik_id; ?>">Layanan</label>
								<select id="b-s-<?php echo (int) $klinik_id; ?>" name="service" required data-price-select>
									<option value="">Pilih layanan</option>
									<?php echo Klinik_Settings::service_options(); // phpcs:ignore WordPress.Security.EscapeOutput ?>
								</select>
								<p class="k-price-note" data-price-note hidden></p>
							</div>
							<div class="klinik-field"><label for="b-d-<?php echo (int) $klinik_id; ?>">Tanggal</label><input id="b-d-<?php echo (int) $klinik_id; ?>" type="date" name="visit_date" required min="<?php echo esc_attr( $klinik_today_str ); ?>"></div>
							<div class="klinik-field"><label for="b-t-<?php echo (int) $klinik_id; ?>">Jam</label>
								<select id="b-t-<?php echo (int) $klinik_id; ?>" name="visit_time" required><option value="">Pilih tanggal dulu</option></select>
								<small data-slot-note aria-live="polite"></small>
							</div>
							<div class="klinik-field is-full"><label for="b-c-<?php echo (int) $klinik_id; ?>">Keluhan</label><textarea id="b-c-<?php echo (int) $klinik_id; ?>" name="complaint" rows="2"></textarea></div>
						</div>
						<div class="k-formbar"><button class="k-btn k-btn-primary">Daftar</button></div>
					</form>
				</div>

				<section class="k-card">
					<h3>Riwayat berobat</h3>
					<?php if ( ! $klinik_records ) : ?>
						<p class="k-empty">Belum ada riwayat berobat.</p>
					<?php endif; ?>
					<ul class="k-list k-stack">
						<?php foreach ( array_slice( $klinik_records, 0, 8 ) as $r ) : ?>
							<?php $c = $r['clinical']; ?>
							<li>
								<strong><?php echo esc_html( klinik_date( $r['visit_date'] ) ); ?></strong>
								<small><?php echo esc_html( $r['service'] . ' · ' . klinik_doctor_name( $r['doctor_id'] ) ); ?></small>
								<?php if ( $c['diagnosis_name'] ) : ?><p class="p-dx"><?php echo esc_html( $c['diagnosis_name'] ); ?></p><?php endif; ?>
								<?php if ( $c['plan'] ) : ?><p>Saran: <?php echo esc_html( $c['plan'] ); ?></p><?php endif; ?>
								<?php if ( $c['prescription'] ) : ?><p>Obat: <?php echo esc_html( $c['prescription'] ); ?></p><?php endif; ?>
							</li>
						<?php endforeach; ?>
					</ul>
				</section>
			</div>
		</section>
	<?php endforeach; ?>

	<section class="k-card p-link">
		<h3><?php echo $klinik_ids ? 'Hubungkan berkas lain' : 'Hubungkan berkas pasien'; ?></h3>
		<p class="k-muted">Minta kode ke petugas klinik dengan menunjukkan identitas. Gunakan juga untuk berkas anak atau keluarga, atau berkas di klinik lain.</p>
		<form method="post" class="k-inline">
			<input type="hidden" name="klinik_patient_do" value="link">
			<?php wp_nonce_field( 'klinik_pasien_link', 'klinik_nonce', false ); ?>
			<label class="screen-reader" for="p-code">Kode dari klinik</label>
			<input id="p-code" name="code" required maxlength="12" autocomplete="off" placeholder="Kode dari klinik">
			<button class="k-btn k-btn-primary">Hubungkan</button>
		</form>
	</section>
	<?php endif; ?>
</div>
