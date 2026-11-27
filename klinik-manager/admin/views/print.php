<?php
/**
 * @var array $patient
 * @var array $records
 */
defined( 'ABSPATH' ) || exit;
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>Ringkasan Medis</title>
<style>
	body { font: 13px/1.5 system-ui, sans-serif; color: #111; max-width: 780px; margin: 24px auto; padding: 0 16px; }
	h1 { font-size: 18px; margin: 0; } h2 { font-size: 14px; margin: 20px 0 4px; border-bottom: 1px solid #999; padding-bottom: 2px; }
	table { width: 100%; border-collapse: collapse; } td { padding: 2px 8px 2px 0; vertical-align: top; }
	td:first-child { width: 170px; color: #555; } .clinic { color: #555; margin-bottom: 16px; }
	button { margin-bottom: 16px; padding: 6px 12px; } @media print { button { display: none; } }
</style>
</head>
<body>
<button onclick="window.print()">Cetak</button>
<h1>Ringkasan Medis</h1>
<div class="clinic"><?php echo esc_html( Klinik_Settings::get( 'clinic_name' ) . ' · ' . Klinik_Settings::get( 'address' ) . ' · ' . Klinik_Settings::get( 'phone' ) ); ?></div>
<table>
	<tr><td>Nama</td><td><?php echo esc_html( $patient['full_name'] ); ?></td></tr>
	<tr><td>No. RM</td><td><?php echo esc_html( $patient['mrn'] ); ?></td></tr>
	<tr><td>Tanggal lahir</td><td><?php echo esc_html( klinik_date( $patient['birth_date'] ) . ' (' . klinik_age( $patient['birth_date'] ) . ')' ); ?></td></tr>
	<tr><td>Jenis kelamin</td><td><?php echo esc_html( klinik_label( 'gender', $patient['gender'] ) ); ?></td></tr>
	<tr><td>Alergi</td><td><?php echo esc_html( $patient['allergies'] ?: 'Belum dicatat' ); ?></td></tr>
	<tr><td>Riwayat penting</td><td><?php echo esc_html( $patient['chronic_conditions'] ?: '–' ); ?></td></tr>
</table>
<?php foreach ( $records as $r ) : ?>
	<?php $c = $r['clinical']; ?>
	<h2><?php echo esc_html( klinik_date( $r['visit_date'] ) . ' · ' . $r['service'] . ' · ' . klinik_doctor_name( $r['doctor_id'] ) . ' · ' . Klinik_Clinics::name( $r['clinic_id'] ) ); ?></h2>
	<table>
		<?php if ( $c['systolic'] ) : ?><tr><td>Tekanan darah</td><td><?php echo esc_html( $c['systolic'] . '/' . $c['diastolic'] ); ?> mmHg</td></tr><?php endif; ?>
		<?php
		foreach ( array( 'diagnosis_name' => 'Diagnosis', 'subjective' => 'Subjektif', 'objective' => 'Objektif', 'assessment' => 'Assessment', 'plan' => 'Rencana', 'prescription' => 'Resep' ) as $key => $label ) :
			if ( '' === $c[ $key ] ) {
				continue;
			}
			$value = 'diagnosis_name' === $key ? trim( $c['diagnosis_code'] . ' ' . $c[ $key ] ) : $c[ $key ];
			?>
			<tr><td><?php echo esc_html( $label ); ?></td><td><?php echo nl2br( esc_html( $value ) ); ?></td></tr>
		<?php endforeach; ?>
	</table>
<?php endforeach; ?>
<?php if ( ! $records ) : ?><p>Belum ada rekam medis final.</p><?php endif; ?>
</body>
</html>
