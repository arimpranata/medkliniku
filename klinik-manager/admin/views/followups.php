<?php
defined( 'ABSPATH' ) || exit;

$klinik_scopes = array( 'upcoming' => '30 hari ke depan', 'overdue' => 'Terlewat', 'booked' => 'Sudah daftar', 'closed' => 'Riwayat' );
$klinik_scope  = isset( $_GET['scope'] ) ? sanitize_key( $_GET['scope'] ) : 'upcoming'; // phpcs:ignore WordPress.Security.NonceVerification
$klinik_scope  = isset( $klinik_scopes[ $klinik_scope ] ) ? $klinik_scope : 'upcoming';
$klinik_rows   = Klinik_Followups::listing( $klinik_scope );
$klinik_clin   = current_user_can( 'klinik_view_clinical' );
?>
<header class="k-head"><div><h1>Kontrol Kembali</h1><p>Jadwal pasien yang perlu datang lagi.</p></div></header>
<nav class="k-tabs">
	<?php foreach ( $klinik_scopes as $key => $label ) : ?>
		<a class="<?php echo $key === $klinik_scope ? 'is-active' : ''; ?>" href="<?php echo esc_url( Klinik_Admin::url( 'klinik-kontrol', array( 'scope' => $key ) ) ); ?>"><?php echo esc_html( $label ); ?></a>
	<?php endforeach; ?>
</nav>
<section class="k-card k-flush">
	<?php if ( ! $klinik_rows ) : ?>
		<p class="k-empty">Tidak ada jadwal pada daftar ini.</p>
	<?php else : ?>
		<table class="k-table">
			<thead><tr><th>Tanggal</th><th>Pasien</th><?php echo $klinik_clin ? '<th>Keperluan</th>' : ''; ?><th>Status</th><th></th></tr></thead>
			<tbody>
			<?php foreach ( $klinik_rows as $f ) : ?>
				<tr>
					<td><?php echo esc_html( klinik_date( $f['due_date'] ) ); ?></td>
					<td>
						<a href="<?php echo esc_url( Klinik_Admin::url( 'klinik-pasien', array( 'view' => 'detail', 'id' => $f['patient_id'] ) ) ); ?>"><strong><?php echo esc_html( $f['full_name'] ); ?></strong></a>
						<small><?php echo esc_html( $f['mrn'] . ' · ' . $f['phone'] ); ?></small>
					</td>
					<?php if ( $klinik_clin ) : ?><td><?php echo esc_html( $f['reason'] ?: '–' ); ?></td><?php endif; ?>
					<td>
						<span class="k-badge"><?php echo esc_html( klinik_label( 'followup', $f['status'] ) ); ?></span>
						<?php if ( $f['reminder_sent_at'] ) : ?><small>Email terkirim <?php echo esc_html( klinik_date( $f['reminder_sent_at'] ) ); ?></small><?php endif; ?>
					</td>
					<td class="k-actions">
						<?php if ( in_array( $f['status'], array( 'scheduled', 'contacted' ), true ) ) : ?>
							<?php if ( $f['phone'] ) : ?>
								<a class="k-btn" target="_blank" rel="noopener noreferrer" href="<?php echo esc_url( klinik_wa_link( $f['phone'], Klinik_Followups::wa_message( $f ) ) ); ?>">WhatsApp</a>
							<?php endif; ?>
							<a class="k-btn k-btn-primary" href="<?php echo esc_url( Klinik_Admin::url( 'klinik-pasien', array( 'view' => 'detail', 'id' => $f['patient_id'], 'followup' => $f['id'], 'date' => max( $f['due_date'], klinik_today() ) ) ) ); ?>">Daftarkan</a>
							<?php foreach ( array( 'contacted' => 'Sudah dihubungi', 'cancelled' => 'Batalkan' ) as $s => $label ) : ?>
								<?php if ( $s !== $f['status'] ) : ?>
									<form method="post">
										<?php Klinik_Admin::form_fields( 'set_followup' ); ?>
										<input type="hidden" name="followup_id" value="<?php echo (int) $f['id']; ?>">
										<input type="hidden" name="status" value="<?php echo esc_attr( $s ); ?>">
										<button class="k-btn k-btn-ghost"><?php echo esc_html( $label ); ?></button>
									</form>
								<?php endif; ?>
							<?php endforeach; ?>
						<?php endif; ?>
					</td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
	<?php endif; ?>
</section>
