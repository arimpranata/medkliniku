<?php
/** @var array $patient */
defined( 'ABSPATH' ) || exit;

$klinik_tab    = isset( $_GET['tab'] ) ? sanitize_key( $_GET['tab'] ) : 'riwayat'; // phpcs:ignore WordPress.Security.NonceVerification
$klinik_clin   = current_user_can( 'klinik_view_clinical' );
$klinik_tabs   = array( 'riwayat' => $klinik_clin ? 'Riwayat klinis' : 'Riwayat kunjungan', 'data' => 'Data pribadi', 'kontrol' => 'Kontrol kembali' );
if ( current_user_can( 'klinik_view_audit' ) ) {
	$klinik_tabs['akses'] = 'Jejak akses';
}
$klinik_tab    = isset( $klinik_tabs[ $klinik_tab ] ) ? $klinik_tab : 'riwayat';
$klinik_link   = static function ( $args = array() ) use ( $patient ) {
	return Klinik_Admin::url( 'klinik-pasien', $args + array( 'view' => 'detail', 'id' => $patient['id'] ) );
};
$klinik_allerg = trim( $patient['allergies'] );
$klinik_none   = in_array( strtolower( $klinik_allerg ), array( '', '-', 'tidak ada', 'tidak', 'nihil' ), true );
$klinik_prefill_followup = absint( $_GET['followup'] ?? 0 ); // phpcs:ignore WordPress.Security.NonceVerification
$klinik_prefill_date     = isset( $_GET['date'] ) ? sanitize_text_field( wp_unslash( $_GET['date'] ) ) : klinik_today(); // phpcs:ignore WordPress.Security.NonceVerification
?>
<header class="k-head k-patient-head">
	<div>
		<p class="k-crumb"><a href="<?php echo esc_url( Klinik_Admin::url( 'klinik-pasien' ) ); ?>">‹ Pasien</a></p>
		<h1><?php echo esc_html( $patient['full_name'] ); ?>
			<?php if ( ! $patient['is_active'] ) : ?><span class="k-badge is-danger">Nonaktif</span><?php endif; ?>
			<?php if ( ! $patient['is_verified'] ) : ?><span class="k-badge is-warn">Identitas belum dicek</span><?php endif; ?>
		</h1>
		<p><span class="k-mono"><?php echo esc_html( $patient['mrn'] ); ?></span> · <?php echo esc_html( klinik_label( 'gender', $patient['gender'] ) . ' · ' . klinik_age( $patient['birth_date'] ) . ' · ' . klinik_label( 'payer', $patient['payer'] ) . ' · ' . Klinik_Clinics::name( $patient['clinic_id'] ) ); ?></p>
	</div>
	<div class="k-inline">
		<?php if ( $klinik_clin ) : ?>
			<a class="k-btn" target="_blank" rel="noopener" href="<?php echo esc_url( wp_nonce_url( Klinik_Admin::url( 'klinik-pasien', array( 'print' => $patient['id'] ) ), 'klinik_print_' . $patient['id'] ) ); ?>">Cetak ringkasan</a>
		<?php endif; ?>
		<a class="k-btn" href="<?php echo esc_url( Klinik_Admin::url( 'klinik-pasien', array( 'view' => 'edit', 'id' => $patient['id'] ) ) ); ?>">Ubah data</a>
	</div>
</header>

<div class="k-alert <?php echo $klinik_none ? 'is-calm' : ''; ?>">
	<strong>Alergi:</strong> <?php echo esc_html( $klinik_allerg ?: 'Belum dicatat' ); ?>
	<?php if ( $patient['chronic_conditions'] ) : ?>
		<span class="k-sep">Riwayat: <?php echo esc_html( $patient['chronic_conditions'] ); ?></span>
	<?php endif; ?>
</div>

<div class="k-layout">
	<div>
		<nav class="k-tabs">
			<?php foreach ( $klinik_tabs as $key => $label ) : ?>
				<a class="<?php echo $key === $klinik_tab ? 'is-active' : ''; ?>" href="<?php echo esc_url( $klinik_link( array( 'tab' => $key ) ) ); ?>"><?php echo esc_html( $label ); ?></a>
			<?php endforeach; ?>
		</nav>

		<?php if ( 'riwayat' === $klinik_tab ) : ?>
			<?php
			$klinik_records = array();
			if ( $klinik_clin ) {
				foreach ( Klinik_Records::for_patient( $patient['id'] ) as $r ) {
					$klinik_records[ $r['visit_id'] ] = $r;
				}
			}
			$klinik_visits = Klinik_Visits::for_patient( $patient['id'] );
			?>
			<?php if ( ! $klinik_visits ) : ?>
				<p class="k-card k-empty">Pasien ini belum memiliki kunjungan.</p>
			<?php endif; ?>
			<ol class="k-timeline">
				<?php
				foreach ( $klinik_visits as $v ) :
					$r = $klinik_records[ $v['id'] ] ?? null;
					$c = $r ? $r['clinical'] : null;
					?>
					<li class="k-card">
						<header>
							<div><strong><?php echo esc_html( klinik_date( $v['visit_date'] ) ); ?></strong> <small><?php echo esc_html( $v['service'] . ' · ' . klinik_doctor_name( $r ? $r['doctor_id'] : $v['doctor_id'] ) . ' · ' . Klinik_Clinics::name( $v['clinic_id'] ) ); ?></small></div>
							<div>
								<span class="k-badge is-<?php echo esc_attr( $v['status'] ); ?>"><?php echo esc_html( klinik_label( 'visit', $v['status'] ) ); ?></span>
								<?php if ( $r && 'draft' === $r['status'] ) : ?><span class="k-badge is-warn">Draf</span><?php endif; ?>
							</div>
						</header>
						<?php if ( $c ) : ?>
							<?php if ( $c['diagnosis_name'] || $c['diagnosis_code'] ) : ?>
								<p class="k-dx"><?php echo esc_html( trim( $c['diagnosis_code'] . ' ' . $c['diagnosis_name'] ) ); ?></p>
							<?php endif; ?>
							<dl class="k-soap">
								<?php foreach ( array( 'subjective' => 'S', 'objective' => 'O', 'assessment' => 'A', 'plan' => 'P' ) as $key => $letter ) : ?>
									<?php if ( '' !== $c[ $key ] ) : ?>
										<dt><?php echo esc_html( $letter ); ?></dt><dd><?php echo nl2br( esc_html( $c[ $key ] ) ); ?></dd>
									<?php endif; ?>
								<?php endforeach; ?>
								<?php if ( '' !== $c['prescription'] ) : ?>
									<dt>Rx</dt><dd><?php echo nl2br( esc_html( $c['prescription'] ) ); ?></dd>
								<?php endif; ?>
							</dl>
						<?php endif; ?>
						<?php if ( $klinik_clin && in_array( $v['status'], array( 'in_progress', 'done' ), true ) && Klinik_Clinics::can_access( $v['clinic_id'] ) ) : ?>
							<p><a href="<?php echo esc_url( Klinik_Admin::url( 'klinik-kunjungan', array( 'view' => 'periksa', 'id' => $v['id'] ) ) ); ?>">Buka rekam medis</a></p>
						<?php endif; ?>
					</li>
				<?php endforeach; ?>
			</ol>

		<?php elseif ( 'data' === $klinik_tab ) : ?>
			<section class="k-card">
				<?php foreach ( Klinik_Patients::schema() as $section => $fields ) : ?>
					<h3><?php echo esc_html( $section ); ?></h3>
					<dl class="k-facts">
						<?php
						foreach ( $fields as $f ) :
							$value = (string) ( $patient[ $f[0] ] ?? '' );
							if ( 0 === strpos( $f[2], 'select:' ) ) {
								$value = klinik_label( substr( $f[2], 7 ), $value );
							} elseif ( 'date' === $f[2] ) {
								$value = klinik_date( $value );
							}
							?>
							<div><dt><?php echo esc_html( $f[1] ); ?></dt><dd><?php echo esc_html( $value ?: '–' ); ?></dd></div>
						<?php endforeach; ?>
					</dl>
				<?php endforeach; ?>
				<p class="k-muted">Persetujuan pengolahan data: <?php echo esc_html( klinik_datetime( $patient['consent_at'] ) ); ?> · Terdaftar: <?php echo esc_html( klinik_datetime( $patient['created_at'] ) ); ?></p>
				<form method="post" class="k-danger-zone">
					<?php Klinik_Admin::form_fields( 'set_patient_active' ); ?>
					<input type="hidden" name="patient_id" value="<?php echo (int) $patient['id']; ?>">
					<input type="hidden" name="active" value="<?php echo $patient['is_active'] ? 0 : 1; ?>">
					<button class="k-btn k-btn-ghost" data-confirm="Ubah status pasien? Riwayat klinis tetap tersimpan."><?php echo $patient['is_active'] ? 'Nonaktifkan pasien' : 'Aktifkan kembali'; ?></button>
				</form>
			</section>

		<?php elseif ( 'kontrol' === $klinik_tab ) : ?>
			<section class="k-card k-flush">
				<?php $klinik_rows = Klinik_Followups::for_patient( $patient['id'] ); ?>
				<?php if ( ! $klinik_rows ) : ?>
					<p class="k-empty">Belum ada jadwal kontrol.</p>
				<?php else : ?>
					<table class="k-table">
						<thead><tr><th>Tanggal</th><th>Klinik</th><?php echo $klinik_clin ? '<th>Alasan</th>' : ''; ?><th>Status</th></tr></thead>
						<tbody>
						<?php foreach ( $klinik_rows as $f ) : ?>
							<tr>
								<td><?php echo esc_html( klinik_date( $f['due_date'] ) ); ?></td>
								<td><?php echo esc_html( Klinik_Clinics::name( $f['clinic_id'] ) ); ?></td>
								<?php if ( $klinik_clin ) : ?><td><?php echo esc_html( $f['reason'] ?: '–' ); ?></td><?php endif; ?>
								<td><span class="k-badge"><?php echo esc_html( klinik_label( 'followup', $f['status'] ) ); ?></span></td>
							</tr>
						<?php endforeach; ?>
						</tbody>
					</table>
				<?php endif; ?>
			</section>
			<form method="post" class="k-card">
				<h3>Tambah jadwal kontrol</h3>
				<?php Klinik_Admin::form_fields( 'add_followup' ); ?>
				<input type="hidden" name="patient_id" value="<?php echo (int) $patient['id']; ?>">
				<div class="klinik-grid">
					<div class="klinik-field"><label for="k-due">Tanggal kontrol</label><input id="k-due" type="date" name="due_date" required min="<?php echo esc_attr( klinik_today() ); ?>"></div>
					<div class="klinik-field"><label for="k-reason">Keperluan</label><input id="k-reason" type="text" name="reason"></div>
				</div>
				<div class="k-formbar"><button class="k-btn">Simpan jadwal</button></div>
			</form>

		<?php else : ?>
			<?php list( $klinik_logs ) = Klinik_Audit::recent( 1, 50, $patient['id'] ); ?>
			<section class="k-card k-flush">
				<table class="k-table">
					<thead><tr><th>Waktu</th><th>Pengguna</th><th>Aktivitas</th></tr></thead>
					<tbody>
					<?php foreach ( $klinik_logs as $l ) : ?>
						<?php $klinik_u = get_userdata( $l->user_id ); ?>
						<tr>
							<td><?php echo esc_html( klinik_datetime( $l->created_at ) ); ?></td>
							<td><?php echo esc_html( $klinik_u ? $klinik_u->display_name : 'Pendaftar online' ); ?></td>
							<td><?php echo esc_html( Klinik_Audit::LABELS[ $l->action ] ?? $l->action ); ?></td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			</section>
		<?php endif; ?>
	</div>

	<aside>
		<form method="post" class="k-card">
			<h2>Daftarkan kunjungan</h2>
			<p class="k-muted"><?php echo esc_html( Klinik_Clinics::name( Klinik_Clinics::ctx() ) ); ?></p>
			<?php Klinik_Admin::form_fields( 'create_visit' ); ?>
			<input type="hidden" name="patient_id" value="<?php echo (int) $patient['id']; ?>">
			<input type="hidden" name="followup_id" value="<?php echo (int) $klinik_prefill_followup; ?>">
			<div class="klinik-field"><label for="k-date">Tanggal</label><input id="k-date" type="date" name="visit_date" required value="<?php echo esc_attr( $klinik_prefill_date ); ?>"></div>
			<div class="klinik-field"><label for="k-time">Jam (opsional)</label><input id="k-time" type="time" name="visit_time"></div>
			<div class="klinik-field"><label for="k-service">Layanan</label>
				<select id="k-service" name="service" data-price-select>
					<?php echo Klinik_Settings::service_options(); // phpcs:ignore WordPress.Security.EscapeOutput ?>
				</select>
				<p class="k-price-note" data-price-note hidden></p>
			</div>
			<div class="klinik-field"><label for="k-doctor">Dokter</label>
				<select id="k-doctor" name="doctor_id">
					<option value="0">Dokter tersedia</option>
					<?php foreach ( klinik_doctors() as $d ) : ?>
						<option value="<?php echo (int) $d->ID; ?>"><?php echo esc_html( $d->display_name ); ?></option>
					<?php endforeach; ?>
				</select>
			</div>
			<div class="klinik-field"><label for="k-complaint">Keluhan</label><textarea id="k-complaint" name="complaint" rows="2"></textarea></div>
			<button class="k-btn k-btn-primary k-block">Daftarkan</button>
		</form>
		<section class="k-card">
			<h2>Akun portal pasien</h2>
			<?php
			$klinik_accounts = Klinik_Portal::accounts_of( (int) $patient['id'] );
			$klinik_active   = Klinik_Portal::active_link_code( $patient );
			?>
			<?php if ( $klinik_accounts ) : ?>
				<p class="k-linked"><strong>Terhubung</strong></p>
				<?php foreach ( $klinik_accounts as $klinik_account ) : ?>
					<p><?php echo esc_html( $klinik_account->user_email ); ?></p>
				<?php endforeach; ?>
			<?php endif; ?>
			<?php if ( $klinik_active ) : ?>
				<p class="k-muted">Kode akun aktif. Berikan ke pasien:</p>
				<p class="k-linkcode"><?php echo esc_html( $klinik_active['code'] ); ?></p>
				<div class="k-inline">
					<button type="button" class="k-btn" data-copy="<?php echo esc_attr( $klinik_active['code'] ); ?>">Salin kode</button>
				</div>
				<p class="k-muted">Berlaku sampai <?php echo esc_html( wp_date( 'j F Y, H.i', strtotime( $klinik_active['expires'] ) ) ); ?>, satu kali pakai. Pasien membuat akun di <a href="<?php echo esc_url( klinik_page_url( 'daftar' ) ); ?>" target="_blank" rel="noopener">halaman Buat akun</a>, lalu memasukkan kode ini di Portal Pasien.</p>
				<form method="post">
					<?php Klinik_Admin::form_fields( 'create_link_code' ); ?>
					<input type="hidden" name="patient_id" value="<?php echo (int) $patient['id']; ?>">
					<button class="k-btn k-btn-ghost k-block" data-confirm="Buat kode baru? Kode di atas tidak berlaku lagi.">Buat kode baru</button>
				</form>
			<?php else : ?>
				<?php if ( ! $klinik_accounts ) : ?><p class="k-muted">Belum terhubung ke akun.</p><?php endif; ?>
				<form method="post">
					<?php Klinik_Admin::form_fields( 'create_link_code' ); ?>
					<input type="hidden" name="patient_id" value="<?php echo (int) $patient['id']; ?>">
					<button class="k-btn k-block" data-confirm="Sudah mencocokkan identitas pasien secara langsung?"><?php echo $klinik_accounts ? 'Buat kode untuk akun lain' : 'Buat kode akun pasien'; ?></button>
				</form>
			<?php endif; ?>
		</section>
		<section class="k-card">
			<h2>Kontak</h2>
			<p><?php echo esc_html( $patient['phone'] ); ?><br><?php echo esc_html( $patient['email'] ); ?></p>
			<p class="k-muted">Darurat: <?php echo esc_html( implode( ' · ', array_filter( array( $patient['emergency_name'], $patient['emergency_relation'], $patient['emergency_phone'] ) ) ) ); ?></p>
		</section>
	</aside>
</div>
