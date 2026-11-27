<?php
defined( 'ABSPATH' ) || exit;

$klinik_s    = Klinik_Settings::all();
$klinik_row  = Klinik_Clinics::get( Klinik_Clinics::ctx() );
$klinik_days = array( 1 => 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu' );
$klinik_tabs = array( 'profil' => 'Profil', 'branding' => 'Branding', 'login' => 'Halaman masuk', 'jam' => 'Jam buka', 'layanan' => 'Layanan', 'antrean' => 'Antrean', 'laporan' => 'Laporan', 'tautan' => 'Tautan' );
$klinik_all  = array();
if ( current_user_can( 'klinik_manage_clinics' ) ) {
	$klinik_all['bersama'] = 'Semua klinik';
}
if ( current_user_can( 'manage_options' ) ) {
	$klinik_all['keamanan'] = 'Keamanan';
}
$klinik_text = static function ( $key, $label, $type = 'text', $help = '', $full = false ) use ( $klinik_s ) {
	printf(
		'<div class="klinik-field%s"><label for="k-%2$s">%3$s</label><input type="%4$s" id="k-%2$s" name="%2$s" value="%5$s">%6$s</div>',
		$full ? ' is-full' : '',
		esc_attr( $key ),
		esc_html( $label ),
		esc_attr( $type ),
		esc_attr( (string) $klinik_s[ $key ] ),
		$help ? '<small>' . esc_html( $help ) . '</small>' : ''
	);
};
$klinik_image = static function ( $key, $field, $label, $help ) use ( $klinik_s ) {
	?>
	<div class="klinik-field is-full k-image-field">
		<label for="k-<?php echo esc_attr( $field ); ?>"><?php echo esc_html( $label ); ?></label>
		<div class="k-image-row">
			<?php if ( $klinik_s[ $key ] ) : ?>
				<img src="<?php echo esc_url( $klinik_s[ $key ] ); ?>" alt="" data-preview-for="<?php echo esc_attr( $field ); ?>">
			<?php else : ?>
				<span class="k-image-empty" data-preview-for="<?php echo esc_attr( $field ); ?>">Belum ada</span>
			<?php endif; ?>
			<div>
				<input type="file" id="k-<?php echo esc_attr( $field ); ?>" name="<?php echo esc_attr( $field ); ?>" accept="image/png,image/jpeg,image/webp">
				<small><?php echo esc_html( $help ); ?></small>
				<?php if ( $klinik_s[ $key ] ) : ?>
					<label class="k-check"><input type="checkbox" name="remove_<?php echo esc_attr( $key ); ?>" value="1"> Hapus gambar ini</label>
				<?php endif; ?>
			</div>
		</div>
	</div>
	<?php
};
$klinik_accent = $klinik_s['accent'] ?: $klinik_s['org_accent'];
?>
<header class="k-head"><div><h1>Pengaturan</h1><p>Sedang mengubah: <strong><?php echo esc_html( $klinik_s['clinic_name'] ); ?></strong></p></div></header>

<nav class="k-tabs" data-tabs>
	<?php foreach ( $klinik_tabs as $key => $label ) : ?>
		<a href="#<?php echo esc_attr( $key ); ?>" data-tab="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></a>
	<?php endforeach; ?>
	<?php foreach ( $klinik_all as $key => $label ) : ?>
		<a class="k-tab-all" href="#<?php echo esc_attr( $key ); ?>" data-tab="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></a>
	<?php endforeach; ?>
</nav>

<form method="post" class="klinik-form" enctype="multipart/form-data">
	<?php Klinik_Admin::form_fields( 'save_settings' ); ?>

	<section class="k-card" id="profil" data-panel="profil">
		<h2>Profil klinik</h2>
		<div class="klinik-grid">
			<?php
			$klinik_text( 'clinic_name', 'Nama klinik' );
			$klinik_text( 'tagline', 'Slogan', 'text', 'Tampil di bawah nama klinik.' );
			$klinik_text( 'phone', 'Telepon', 'tel' );
			$klinik_text( 'whatsapp', 'WhatsApp klinik', 'tel' );
			$klinik_text( 'email', 'Email', 'email' );
			$klinik_text( 'mrn_prefix', 'Awalan nomor RM' );
			?>
			<div class="klinik-field is-full"><label for="k-address">Alamat</label><textarea id="k-address" name="address" rows="2"><?php echo esc_textarea( $klinik_s['address'] ); ?></textarea></div>
			<?php
			$klinik_text( 'website', 'Situs web', 'url' );
			$klinik_text( 'maps_url', 'Tautan Google Maps', 'url' );
			$klinik_text( 'instagram', 'Instagram', 'url' );
			$klinik_text( 'facebook', 'Facebook', 'url' );
			?>
		</div>
	</section>

	<section class="k-card" id="branding" data-panel="branding">
		<h2>Branding</h2>
		<div class="k-brand-layout">
			<div>
				<?php $klinik_image( 'logo_url', 'logo_file', 'Logo klinik', 'PNG, JPG, atau WebP. Maksimal 3 MB. Disarankan latar transparan.' ); ?>
				<div class="klinik-field">
					<label for="k-accent">Warna brand</label>
					<div class="k-color"><input type="color" id="k-accent" name="accent" value="<?php echo esc_attr( $klinik_accent ); ?>" data-brand-color><span class="k-mono" data-brand-hex><?php echo esc_html( $klinik_accent ); ?></span></div>
					<small>Warna teks di atasnya menyesuaikan otomatis agar tetap terbaca.</small>
				</div>
				<?php $klinik_text( 'footer_text', 'Teks kaki halaman', 'text', 'Misal: Izin operasional atau nama badan usaha.', true ); ?>
			</div>
			<aside class="k-brand-preview" aria-label="Pratinjau warna brand" data-brand-preview>
				<small>Pratinjau</small>
				<div class="k-preview-bar">
					<?php if ( $klinik_s['logo_url'] ) : ?><img src="<?php echo esc_url( $klinik_s['logo_url'] ); ?>" alt=""><?php endif; ?>
					<strong><?php echo esc_html( $klinik_s['clinic_name'] ); ?></strong>
				</div>
				<span class="k-preview-btn">Masuk</span>
			</aside>
		</div>
	</section>

	<section class="k-card" id="login" data-panel="login">
		<h2>Halaman masuk</h2>
		<p class="k-muted">Tampil saat staf atau pasien membuka tautan masuk klinik ini.</p>
		<div class="klinik-grid">
			<?php $klinik_text( 'login_title', 'Judul', 'text', 'Kosong: memakai nama klinik.', true ); ?>
			<div class="klinik-field is-full"><label for="k-login_text">Teks sambutan</label><textarea id="k-login_text" name="login_text" rows="2"><?php echo esc_textarea( $klinik_s['login_text'] ); ?></textarea></div>
			<?php $klinik_image( 'login_bg', 'login_bg_file', 'Gambar latar', 'Tampil di sisi halaman masuk. Disarankan foto klinik, lebar minimal 1200 px.' ); ?>
		</div>
	</section>

	<section class="k-card" id="jam" data-panel="jam">
		<h2>Jam buka</h2>
		<div class="k-scroll">
			<table class="k-hours">
				<thead><tr><th>Hari</th><th>Buka</th><th>Tutup</th><th>Mulai istirahat</th><th>Selesai istirahat</th><th>Libur</th></tr></thead>
				<tbody>
				<?php foreach ( $klinik_days as $n => $name ) : ?>
					<?php $klinik_h = wp_parse_args( $klinik_s['hours'][ $n ] ?? array(), array( 'open' => '', 'close' => '', 'break_start' => '', 'break_end' => '', 'closed' => 0 ) ); ?>
					<tr>
						<th scope="row"><?php echo esc_html( $name ); ?></th>
						<?php foreach ( array( 'open' => 'Buka', 'close' => 'Tutup', 'break_start' => 'Mulai istirahat', 'break_end' => 'Selesai istirahat' ) as $part => $label ) : ?>
							<td><input type="time" aria-label="<?php echo esc_attr( "$label $name" ); ?>" name="hours[<?php echo (int) $n; ?>][<?php echo esc_attr( $part ); ?>]" value="<?php echo esc_attr( $klinik_h[ $part ] ); ?>"></td>
						<?php endforeach; ?>
						<td><input type="checkbox" aria-label="<?php echo esc_attr( "Libur $name" ); ?>" name="hours[<?php echo (int) $n; ?>][closed]" value="1" <?php checked( $klinik_h['closed'], 1 ); ?>></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		</div>
		<p class="k-muted">Jam di dalam waktu istirahat tidak bisa dipilih saat pendaftaran online.</p>
		<div class="klinik-grid">
			<?php
			foreach ( array( 'slot_minutes' => 'Durasi per sesi (menit)', 'slot_capacity' => 'Pasien per sesi', 'daily_capacity' => 'Pasien per hari', 'booking_days' => 'Daftar online maksimal (hari ke depan)' ) as $key => $label ) {
				$klinik_text( $key, $label, 'number' );
			}
			?>
			<div class="klinik-field is-full"><label for="k-holidays">Hari libur</label><textarea id="k-holidays" name="holidays" rows="3" placeholder="2026-12-25 | Hari Natal"><?php echo esc_textarea( $klinik_s['holidays'] ); ?></textarea><small>Satu tanggal per baris, boleh diberi keterangan setelah tanda |.</small></div>
			<div class="klinik-field is-full"><label class="k-check"><input type="checkbox" name="temp_closed" value="1" <?php checked( $klinik_s['temp_closed'], 1 ); ?>> Tutup sementara</label><small>Menghentikan pendaftaran online sampai dimatikan lagi.</small></div>
			<?php $klinik_text( 'temp_message', 'Pesan saat tutup sementara', 'text', 'Tampil di layar antrean. Misal: Tutup sementara sampai 2 Januari.', true ); ?>
		</div>
	</section>

	<section class="k-card" id="layanan" data-panel="layanan">
		<h2>Layanan</h2>
		<div class="klinik-field is-full">
			<label for="k-services">Satu layanan per baris: Nama | deskripsi singkat | estimasi biaya (opsional)</label>
			<small>Contoh: <code>Pemeriksaan Umum | Konsultasi keluhan sehari-hari | Rp75.000 – Rp150.000</code>. Estimasi tampil saat pasien memilih layanan dan di halaman klinik.</small>
			<textarea id="k-services" name="services" rows="8"><?php echo esc_textarea( $klinik_s['services'] ); ?></textarea>
		</div>
	</section>

	<section class="k-card" id="laporan" data-panel="laporan">
		<h2>Laporan praktik</h2>
		<p class="k-muted">Dipakai untuk mengisi Laporan Praktik dan dokumen yang disetor ke pusat.</p>
		<div class="klinik-grid">
			<?php $klinik_text( 'practitioner_name', 'Nama perawat / penanggung jawab praktik', 'text', 'Misal: Ners. Nama Lengkap, S.Kep' ); ?>
			<?php $klinik_text( 'practitioner_sipp', 'No. SIPP', 'text' ); ?>
			<?php $klinik_text( 'practitioner_address', 'Alamat praktik', 'text', 'Kosong: memakai alamat klinik.', true ); ?>
			<?php $klinik_text( 'report_to', 'Laporan ditujukan kepada', 'text', 'Misal: Kepala Dinas Kesehatan Kabupaten Badung', true ); ?>
			<?php $klinik_text( 'report_city', 'Kota penandatanganan', 'text', 'Muncul sebelum tanggal, misal: Denpasar' ); ?>
		</div>
	</section>

	<section class="k-card" id="antrean" data-panel="antrean">
		<h2>Antrean dan pengingat</h2>
		<div class="klinik-grid">
			<?php $klinik_text( 'queue_message', 'Pengumuman di layar antrean', 'text', 'Teks berjalan di bagian bawah layar.', true ); ?>
			<div class="klinik-field is-full"><label class="k-check"><input type="checkbox" name="reminder_on" value="1" <?php checked( $klinik_s['reminder_on'], 1 ); ?>> Kirim email pengingat otomatis</label></div>
			<?php $klinik_text( 'reminder_days', 'Kirim berapa hari sebelumnya', 'number' ); ?>
		</div>
	</section>

	<div class="k-savebar" data-save-bar>
		<span>Perubahan hanya berlaku untuk <strong><?php echo esc_html( $klinik_s['clinic_name'] ); ?></strong></span>
		<button class="k-btn k-btn-primary">Simpan <?php echo esc_html( $klinik_s['clinic_name'] ); ?></button>
	</div>
</form>

<section class="k-card" id="tautan" data-panel="tautan">
	<h2>Tautan klinik ini</h2>
	<p class="k-muted">Bagikan ke staf dan pasien, atau pasang di situs dan bio media sosial.</p>
	<div class="k-scroll">
		<table class="k-table">
			<tbody>
			<?php foreach ( Klinik_Portal::clinic_links( $klinik_row['slug'] ) as $klinik_link ) : ?>
				<tr>
					<th scope="row"><?php echo esc_html( $klinik_link['label'] ); ?></th>
					<td class="k-mono"><a href="<?php echo esc_url( $klinik_link['url'] ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $klinik_link['url'] ); ?></a></td>
					<td><button type="button" class="k-btn" data-copy="<?php echo esc_attr( $klinik_link['url'] ); ?>">Salin</button></td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
	</div>
	<p class="k-muted">Pasang semua tautan di halaman mana pun dengan <code>[klinik_akses klinik="<?php echo esc_html( $klinik_row['slug'] ); ?>"]</code>.</p>
</section>

<?php if ( current_user_can( 'klinik_manage_clinics' ) ) : ?>
	<form method="post" class="klinik-form" enctype="multipart/form-data">
		<?php Klinik_Admin::form_fields( 'save_globals' ); ?>
		<section class="k-card" id="bersama" data-panel="bersama">
			<h2>Pengaturan semua klinik</h2>
			<p class="k-muted">Berlaku untuk semua klinik di situs ini, bukan hanya <?php echo esc_html( $klinik_s['clinic_name'] ); ?>.</p>
			<div class="klinik-grid">
				<?php $klinik_text( 'org_name', 'Nama organisasi', 'text', 'Tampil di halaman yang belum memilih klinik. Kosong: nama situs.' ); ?>
				<div class="klinik-field">
					<label for="k-org_accent">Warna utama organisasi</label>
					<div class="k-color"><input type="color" id="k-org_accent" name="org_accent" value="<?php echo esc_attr( $klinik_s['org_accent'] ); ?>"></div>
					<small>Dipakai klinik yang belum memilih warna sendiri.</small>
				</div>
				<?php $klinik_image( 'org_logo', 'org_logo_file', 'Logo organisasi', 'Dipakai klinik yang belum punya logo sendiri, dan di halaman masuk bawaan WordPress.' ); ?>
				<div class="klinik-field is-full">
					<label class="k-check"><input type="checkbox" name="white_label" value="1" <?php checked( $klinik_s['white_label'], 1 ); ?>> White label: sembunyikan tulisan “Didukung Kliniku”</label>
				</div>
			</div>
			<div class="klinik-field">
				<label class="k-check"><input type="checkbox" name="share_patients" value="1" <?php checked( $klinik_s['share_patients'], 1 ); ?> data-confirm-on="Dengan ini staf semua klinik bisa membuka data pasien dan riwayat klinis dari klinik lain. Pastikan teks persetujuan sudah menyebutkannya. Lanjutkan?"> Bagikan data pasien antarklinik</label>
				<small>Mati: tiap klinik hanya melihat pasiennya sendiri. Nyala: satu berkas pasien dan riwayat klinis dipakai bersama. Aktifkan hanya bila semua klinik satu badan usaha dan pasien sudah menyetujui.</small>
			</div>
			<div class="klinik-grid">
				<div class="klinik-field is-full"><label for="k-wa">Pesan WhatsApp kontrol</label><textarea id="k-wa" name="wa_template" rows="3"><?php echo esc_textarea( $klinik_s['wa_template'] ); ?></textarea><small>Dapat memakai {nama}, {klinik}, {tanggal}, {tautan}. Jangan tuliskan diagnosis.</small></div>
				<div class="klinik-field is-full"><label for="k-consent">Teks persetujuan di form pendaftaran</label><textarea id="k-consent" name="consent_text" rows="4"><?php echo esc_textarea( $klinik_s['consent_text'] ); ?></textarea></div>
			</div>
			<div class="k-savebar is-all">
				<span>Perubahan berlaku untuk <strong>semua klinik</strong></span>
				<button class="k-btn k-btn-primary">Simpan untuk semua klinik</button>
			</div>
		</section>
	</form>
<?php endif; ?>

<?php if ( current_user_can( 'manage_options' ) ) : ?>
	<section class="k-card" id="keamanan" data-panel="keamanan">
		<h2>Keamanan data</h2>
		<?php if ( Klinik_Crypto::uses_constant() && Klinik_Crypto::ready() ) : ?>
			<p><span class="k-badge is-done">Aman</span> Kunci enkripsi dibaca dari wp-config.php.</p>
			<?php if ( get_option( 'klinik_fallback_key' ) ) : ?>
				<p>Salinan kunci masih ada di database dan sebaiknya dihapus.</p>
				<form method="post">
					<?php Klinik_Admin::form_fields( 'clear_fallback_key' ); ?>
					<button class="k-btn" data-confirm="Hapus salinan kunci dari database? Pastikan kunci di wp-config.php sudah dicadangkan.">Hapus salinan kunci</button>
				</form>
			<?php endif; ?>
		<?php elseif ( ! Klinik_Crypto::uses_constant() ) : ?>
			<p>Salin baris ini ke <code>wp-config.php</code>, sebelum tulisan “That's all, stop editing!”:</p>
			<pre class="k-code">define( 'KLINIK_ENCRYPTION_KEY', '<?php echo esc_html( (string) get_option( 'klinik_fallback_key' ) ); ?>' );</pre>
			<p><strong>Simpan juga salinan kunci ini di tempat aman, terpisah dari cadangan situs.</strong> Tanpa kunci ini data pasien tidak bisa dibuka lagi.</p>
		<?php endif; ?>
	</section>
<?php endif; ?>
