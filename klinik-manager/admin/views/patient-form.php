<?php
/**
 * @var array|null $patient
 * @var array      $values
 * @var array      $errors
 */
defined( 'ABSPATH' ) || exit;

$klinik_back = $patient ? Klinik_Admin::url( 'klinik-pasien', array( 'view' => 'detail', 'id' => $patient['id'] ) ) : Klinik_Admin::url( 'klinik-pasien' );
?>
<header class="k-head">
	<div>
		<p class="k-crumb"><a href="<?php echo esc_url( $klinik_back ); ?>">‹ Kembali</a></p>
		<h1><?php echo $patient ? 'Ubah data pasien' : 'Pasien baru'; ?></h1>
		<?php if ( $patient ) : ?><p><?php echo esc_html( $patient['mrn'] . ' · ' . $patient['full_name'] ); ?></p><?php endif; ?>
	</div>
</header>
<form method="post" class="k-card klinik-form">
	<?php Klinik_Admin::form_fields( 'save_patient' ); ?>
	<input type="hidden" name="patient_id" value="<?php echo (int) ( $patient['id'] ?? 0 ); ?>">
	<?php include KLINIK_DIR . 'includes/patient-fields.php'; ?>
	<div class="k-formbar">
		<button class="k-btn k-btn-primary">Simpan data pasien</button>
		<a class="k-btn k-btn-ghost" href="<?php echo esc_url( $klinik_back ); ?>">Batal</a>
	</div>
</form>
