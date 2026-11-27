<?php
defined( 'ABSPATH' ) || exit;

$kk_state  = isset( $_GET['demo'] ) ? sanitize_key( $_GET['demo'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
$kk_error  = $GLOBALS['kk_demo']['error'];
$kk_values = $GLOBALS['kk_demo']['values'] + array( 'name' => '', 'clinic' => '', 'wa' => '', 'count' => '' );
?>
<?php if ( 'terkirim' === $kk_state ) : ?>
	<div class="form" role="status">
		<h3>Permintaan diterima</h3>
		<p>Kami akan menghubungi Anda lewat WhatsApp untuk mengatur jadwal demo.</p>
		<?php if ( kk_wa_url() ) : ?>
			<a class="btn" target="_blank" rel="noopener" href="<?php echo esc_url( kk_wa_url( 'Halo Kliniku, saya baru mengisi permintaan demo.' ) ); ?>">Chat lewat WhatsApp</a>
		<?php endif; ?>
	</div>
<?php else : ?>
	<form class="form" id="demo-form" method="post" action="<?php echo esc_url( home_url( '/' ) . '#demo' ); ?>">
		<input type="hidden" name="kk_demo_form" value="1">
		<div class="hp" aria-hidden="true"><label>Isi kosong <input type="text" name="kk_site" tabindex="-1" autocomplete="new-password"></label></div>
		<?php if ( $kk_error ) : ?>
			<p class="form-note is-bad" role="alert"><?php echo esc_html( $kk_error ); ?></p>
		<?php endif; ?>
		<div class="field"><label for="d-name">Nama Anda</label><input id="d-name" name="kk_full_name" autocomplete="name" maxlength="190" required value="<?php echo esc_attr( $kk_values['name'] ); ?>"></div>
		<div class="field"><label for="d-clinic">Nama klinik</label><input id="d-clinic" name="kk_clinic_name" autocomplete="organization" maxlength="190" required value="<?php echo esc_attr( $kk_values['clinic'] ); ?>"></div>
		<div class="field"><label for="d-wa">Nomor WhatsApp</label><input id="d-wa" name="kk_phone" type="tel" inputmode="tel" autocomplete="tel" maxlength="30" required value="<?php echo esc_attr( $kk_values['wa'] ); ?>"></div>
		<div class="field"><label for="d-count">Jumlah klinik</label>
			<select id="d-count" name="kk_clinic_count">
				<?php foreach ( kk_demo_counts() as $kk_option ) : ?>
					<option <?php selected( $kk_values['count'], $kk_option ); ?>><?php echo esc_html( $kk_option ); ?></option>
				<?php endforeach; ?>
			</select>
		</div>
		<details class="demo-notice">
			<summary>Rincian pemrosesan data pribadi</summary>
			<p>Medkliniku memakai nama, nama klinik, dan nomor WhatsApp Anda untuk menanggapi permintaan demo ini, berdasarkan permintaan Anda sendiri. Data disimpan selama masih diperlukan untuk menindaklanjuti permintaan, dan hanya dapat dibuka oleh administrator. Anda dapat meminta akses, perbaikan, atau penghapusan data dengan menghubungi kami.<?php if ( get_privacy_policy_url() ) : ?> <a href="<?php echo esc_url( get_privacy_policy_url() ); ?>">Kebijakan Privasi</a><?php endif; ?></p>
		</details>
		<button class="btn" type="submit">Minta demo</button>
		<small class="demo-consent">Dengan menekan Minta demo, Anda meminta Medkliniku memproses data di atas untuk menghubungi Anda.</small>
	</form>
<?php endif; ?>
