<?php
/**
 * @var array      $visit
 * @var array      $patient
 * @var array|null $record
 */
defined( 'ABSPATH' ) || exit;

$klinik_c        = $record ? $record['clinical'] : array();
$klinik_posted   = Klinik_Admin::$form;
$klinik_val      = static function ( $key ) use ( $klinik_c, $klinik_posted ) {
	return (string) ( $klinik_posted[ $key ] ?? ( $klinik_c[ $key ] ?? '' ) );
};
$klinik_doctor   = current_user_can( 'klinik_finalize_record' );
$klinik_final    = $record && 'final' === $record['status'];
$klinik_locked   = $klinik_final && ! $klinik_doctor;
$klinik_editable = current_user_can( 'klinik_edit_clinical' ) && ! $klinik_locked;
$klinik_a_lock   = ! $klinik_doctor || $klinik_locked ? 'readonly' : '';
$klinik_followup = $record ? Klinik_Followups::for_record( $record['id'] ) : null;
$klinik_vitals   = array(
	'systolic'    => array( 'Sistolik', 'mmHg' ),
	'diastolic'   => array( 'Diastolik', 'mmHg' ),
	'pulse'       => array( 'Nadi', 'x/mnt' ),
	'resp_rate'   => array( 'Napas', 'x/mnt' ),
	'temperature' => array( 'Suhu', '°C' ),
	'spo2'        => array( 'SpO₂', '%' ),
	'weight'      => array( 'Berat', 'kg' ),
	'height'      => array( 'Tinggi', 'cm' ),
);
$klinik_history = array_slice(
	array_values(
		array_filter(
			Klinik_Records::for_patient( $patient['id'] ),
			static function ( $r ) use ( $visit ) {
				return (int) $r['visit_id'] !== (int) $visit['id'] && 'final' === $r['status'];
			}
		)
	),
	0,
	5
);
?>
<header class="k-head">
	<div>
		<p class="k-crumb"><a href="<?php echo esc_url( Klinik_Admin::url( 'klinik-kunjungan', array( 'date' => $visit['visit_date'] ) ) ); ?>">‹ Antrean</a></p>
		<h1><?php echo esc_html( $patient['full_name'] ); ?>
			<?php if ( $klinik_final ) : ?><span class="k-badge is-done">Final</span><?php elseif ( $record ) : ?><span class="k-badge is-warn">Draf</span><?php endif; ?>
		</h1>
		<p><span class="k-mono"><?php echo esc_html( $patient['mrn'] ); ?></span> · <?php echo esc_html( klinik_label( 'gender', $patient['gender'] ) . ' · ' . klinik_age( $patient['birth_date'] ) . ' · ' . klinik_date( $visit['visit_date'] ) . ' · No. ' . $visit['queue_no'] . ' · ' . $visit['service'] ); ?></p>
	</div>
	<a class="k-btn" href="<?php echo esc_url( Klinik_Admin::url( 'klinik-pasien', array( 'view' => 'detail', 'id' => $patient['id'] ) ) ); ?>">Berkas pasien</a>
</header>

<div class="k-alert">
	<strong>Alergi:</strong> <?php echo esc_html( $patient['allergies'] ?: 'Belum dicatat' ); ?>
	<?php if ( $patient['chronic_conditions'] ) : ?><span class="k-sep">Riwayat: <?php echo esc_html( $patient['chronic_conditions'] ); ?></span><?php endif; ?>
</div>

<div class="k-layout">
	<div class="k-exam-col">
	<form method="post" class="k-exam">
		<?php Klinik_Admin::form_fields( 'save_record' ); ?>
		<input type="hidden" name="visit_id" value="<?php echo (int) $visit['id']; ?>">
		<fieldset <?php disabled( ! $klinik_editable ); ?>>

		<section class="k-card">
			<h2>Tanda vital</h2>
			<div class="k-vitals">
				<?php foreach ( $klinik_vitals as $key => $v ) : ?>
					<div class="klinik-field">
						<label for="k-<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $v[0] ); ?></label>
						<div class="k-unit"><input id="k-<?php echo esc_attr( $key ); ?>" name="<?php echo esc_attr( $key ); ?>" inputmode="decimal" value="<?php echo esc_attr( $klinik_val( $key ) ); ?>"><span><?php echo esc_html( $v[1] ); ?></span></div>
					</div>
				<?php endforeach; ?>
			</div>
		</section>

		<section class="k-card">
			<h2>Catatan SOAP</h2>
			<div class="klinik-field"><label for="k-s">S · Subjektif</label><textarea id="k-s" name="subjective" rows="3"><?php echo esc_textarea( $klinik_val( 'subjective' ) ?: $visit['complaint'] ); ?></textarea></div>
			<div class="klinik-field"><label for="k-o">O · Objektif</label><textarea id="k-o" name="objective" rows="3"><?php echo esc_textarea( $klinik_val( 'objective' ) ); ?></textarea></div>
			<div class="klinik-field"><label for="k-a">A · Assessment</label><textarea id="k-a" name="assessment" rows="2" <?php echo esc_attr( $klinik_a_lock ); ?>><?php echo esc_textarea( $klinik_val( 'assessment' ) ); ?></textarea></div>
			<div class="klinik-grid">
				<div class="klinik-field"><label for="k-dc">Kode ICD-10</label><input id="k-dc" name="diagnosis_code" value="<?php echo esc_attr( $klinik_val( 'diagnosis_code' ) ); ?>" <?php echo esc_attr( $klinik_a_lock ); ?>></div>
				<div class="klinik-field"><label for="k-dn">Diagnosis</label><input id="k-dn" name="diagnosis_name" value="<?php echo esc_attr( $klinik_val( 'diagnosis_name' ) ); ?>" <?php echo esc_attr( $klinik_a_lock ); ?>></div>
			</div>
			<div class="klinik-field"><label for="k-p">P · Rencana</label><textarea id="k-p" name="plan" rows="3" <?php echo esc_attr( $klinik_a_lock ); ?>><?php echo esc_textarea( $klinik_val( 'plan' ) ); ?></textarea></div>
			<div class="klinik-field"><label for="k-rx">Resep / obat</label><textarea id="k-rx" name="prescription" rows="3" <?php echo esc_attr( $klinik_a_lock ); ?>><?php echo esc_textarea( $klinik_val( 'prescription' ) ); ?></textarea></div>
		</section>

		<section class="k-card">
			<h2>Kontrol kembali</h2>
			<div class="k-quick" role="group" aria-label="Pilih cepat">
				<?php foreach ( array( 3 => '3 hari', 7 => '1 minggu', 14 => '2 minggu', 30 => '1 bulan' ) as $days => $label ) : ?>
					<button type="button" class="k-btn" data-add-days="<?php echo (int) $days; ?>"><?php echo esc_html( $label ); ?></button>
				<?php endforeach; ?>
			</div>
			<div class="klinik-grid">
				<div class="klinik-field"><label for="k-fd">Tanggal kontrol</label><input id="k-fd" type="date" name="followup_date" data-base-date="<?php echo esc_attr( $visit['visit_date'] ); ?>" value="<?php echo esc_attr( $klinik_posted['followup_date'] ?? ( $klinik_followup['due_date'] ?? '' ) ); ?>"></div>
				<div class="klinik-field"><label for="k-fr">Keperluan</label><input id="k-fr" name="followup_reason" value="<?php echo esc_attr( $klinik_posted['followup_reason'] ?? ( $klinik_followup['reason'] ?? '' ) ); ?>"></div>
			</div>
		</section>

		<?php if ( $klinik_final && $klinik_editable ) : ?>
			<section class="k-card">
				<h2>Koreksi rekam medis final</h2>
				<p class="k-muted">Versi sebelumnya tetap tersimpan. Alasan koreksi wajib diisi.</p>
				<div class="klinik-field"><label for="k-reason">Alasan koreksi</label><textarea id="k-reason" name="amend_reason" rows="2"></textarea></div>
			</section>
		<?php endif; ?>

		<?php if ( $klinik_editable ) : ?>
			<div class="k-formbar k-sticky">
				<?php if ( $klinik_final ) : ?>
					<button class="k-btn k-btn-primary" name="mode" value="final">Simpan koreksi</button>
				<?php else : ?>
					<button class="k-btn" name="mode" value="draft">Simpan draf</button>
					<?php if ( $klinik_doctor ) : ?>
						<button class="k-btn k-btn-primary" name="mode" value="final" data-confirm="Finalkan rekam medis? Perubahan setelah ini tercatat sebagai koreksi.">Finalkan &amp; selesaikan kunjungan</button>
					<?php endif; ?>
				<?php endif; ?>
			</div>
		<?php endif; ?>
		</fieldset>
	</form>
	<?php include KLINIK_DIR . 'admin/views/askep-form.php'; ?>
	</div>

	<aside>
		<section class="k-card">
			<h2>Riwayat terakhir</h2>
			<?php if ( ! $klinik_history ) : ?>
				<p class="k-empty">Belum ada rekam medis final sebelumnya.</p>
			<?php else : ?>
				<ul class="k-list k-stack">
					<?php foreach ( $klinik_history as $h ) : ?>
						<li><strong><?php echo esc_html( klinik_date( $h['visit_date'] ) ); ?></strong>
						<small><?php echo esc_html( trim( $h['clinical']['diagnosis_code'] . ' ' . $h['clinical']['diagnosis_name'] ) ?: $h['service'] ); ?></small>
						<?php if ( $h['clinical']['prescription'] ) : ?><small><?php echo esc_html( wp_trim_words( $h['clinical']['prescription'], 14 ) ); ?></small><?php endif; ?></li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
		</section>
		<?php if ( $record ) : ?>
			<?php $klinik_revs = Klinik_Records::revisions( $record['id'] ); ?>
			<?php if ( $klinik_revs ) : ?>
				<section class="k-card">
					<h2>Riwayat koreksi</h2>
					<ul class="k-list k-stack">
						<?php foreach ( $klinik_revs as $rev ) : ?>
							<li><strong><?php echo esc_html( klinik_datetime( $rev->changed_at ) ); ?></strong><small><?php echo esc_html( klinik_doctor_name( $rev->changed_by ) . ': ' . $rev->reason ); ?></small></li>
						<?php endforeach; ?>
					</ul>
				</section>
			<?php endif; ?>
		<?php endif; ?>
	</aside>
</div>
