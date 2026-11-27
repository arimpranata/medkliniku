<?php
defined( 'ABSPATH' ) || exit;
get_header();

$kk_hero = kk_hero_photos();
$kk_icon = static function ( $d ) {
	return '<svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $d . '</svg>';
};
$kk_tour = array(
	'dash-dokter'   => array( 'Dasbor dokter', 'Pasien yang menunggu, tombol Panggil, dan jadwal kontrol dalam satu layar.' ),
	'antrean'       => array( 'Antrean harian', 'Resepsionis mengonfirmasi pendaftaran online dan memanggil pasien sesuai nomor.' ),
	'rekam-medis'   => array( 'Rekam medis', 'Tanda vital, catatan SOAP, ICD-10, dan resep, dengan riwayat kunjungan di samping.' ),
	'laporan'       => array( 'Laporan', 'Kunjungan, pasien baru, diagnosis terbanyak, dan perbandingan antarklinik.' ),
	'portal-pasien' => array( 'Portal pasien', 'Pasien melihat jadwal, riwayat berobat, dan mendaftar kunjungan sendiri.' ),
	'daftar-klinik' => array( 'Daftar klinik', 'Kelola banyak klinik: logo, alamat khusus, tautan, dan pengguna.' ),
);
?>
	<section class="hx">
		<?php if ( $kk_hero ) : ?>
		<div class="hx-slides is-<?php echo count( $kk_hero ); ?>" aria-hidden="true">
			<?php foreach ( $kk_hero as $kk_i => $kk_src ) : ?>
				<span style="--hx-img:url(<?php echo esc_url( $kk_src ); ?>);--hx-x:<?php echo esc_attr( array( '64%', '84%', '76%' )[ $kk_i ] ?? '70%' ); ?>"></span>
			<?php endforeach; ?>
		</div>
		<?php endif; ?>
		<div class="wrap hx-in">
			<p class="eyebrow">Sistem pendaftaran pasien klinik</p>
			<h1><?php echo wp_kses( get_theme_mod( 'kk_hero_title', kk_default_title() ), array( 'span' => array( 'class' => true ), 'em' => array() ) ); ?></h1>
			<p class="hx-lead"><?php echo esc_html( get_theme_mod( 'kk_hero_lead', kk_default_lead() ) ); ?></p>
			<div class="cta">
				<a class="btn btn-gold" href="#demo">Minta demo</a>
				<a class="btn btn-glass" href="#tur">Lihat tampilannya</a>
			</div>
			<ul class="hx-facts">
				<li>Pendaftaran online</li>
				<li>Rekam medis terenkripsi</li>
				<li>Mulai dari satu klinik</li>
			</ul>
		</div>
	</section>

	<section class="reveal">
		<div class="wrap">
			<figure class="frame frame-hero">
				<div class="frame-bar"><span></span><span></span><span></span><em>Portal staf · Dasbor dokter</em></div>
				<img src="<?php echo esc_url( kk_img( 'dash-dokter.jpg' ) ); ?>" alt="Dasbor dokter Medkliniku dengan antrean pasien hari ini" width="1440" height="900" loading="eager">
			</figure>
		</div>
	</section>

	<section class="section" id="tur">
		<div class="wrap">
			<div class="section-head center">
				<p class="eyebrow">Tur produk</p>
				<h2>Inilah yang dipakai tim klinik Anda setiap hari</h2>
				<p class="lead">Semua tangkapan layar diambil dari Medkliniku dengan data contoh.</p>
			</div>
			<div class="tour" data-tour>
				<div class="tour-tabs" role="tablist" aria-label="Pilih tampilan">
					<?php $kk_first = true; ?>
					<?php foreach ( $kk_tour as $kk_key => $kk_item ) : ?>
						<button type="button" role="tab" id="tab-<?php echo esc_attr( $kk_key ); ?>" aria-controls="panel-<?php echo esc_attr( $kk_key ); ?>" aria-selected="<?php echo $kk_first ? 'true' : 'false'; ?>" data-tour-tab="<?php echo esc_attr( $kk_key ); ?>">
							<strong><?php echo esc_html( $kk_item[0] ); ?></strong>
							<span><?php echo esc_html( $kk_item[1] ); ?></span>
						</button>
						<?php $kk_first = false; ?>
					<?php endforeach; ?>
				</div>
				<div class="tour-stage" data-tour-stage>
					<?php $kk_first = true; ?>
					<?php foreach ( $kk_tour as $kk_key => $kk_item ) : ?>
						<figure class="frame" role="tabpanel" id="panel-<?php echo esc_attr( $kk_key ); ?>" aria-labelledby="tab-<?php echo esc_attr( $kk_key ); ?>" <?php echo $kk_first ? '' : 'hidden'; ?>>
							<div class="frame-bar"><span></span><span></span><span></span><em><?php echo esc_html( $kk_item[0] ); ?></em></div>
							<img src="<?php echo esc_url( kk_img( $kk_key . '.jpg' ) ); ?>" alt="<?php echo esc_attr( $kk_item[0] . ' di Medkliniku' ); ?>" width="1440" height="900" loading="lazy">
							<figcaption class="frame-cap"><strong><?php echo esc_html( $kk_item[0] ); ?></strong> <?php echo esc_html( $kk_item[1] ); ?></figcaption>
						</figure>
						<?php $kk_first = false; ?>
					<?php endforeach; ?>
				</div>
			</div>
		</div>
	</section>

	<section class="story">
		<div class="story-row">
			<div class="story-photo"<?php echo kk_img( 'foto-resepsionis.jpg' ) ? ' style="--ph:url(' . esc_url( kk_img( 'foto-resepsionis.jpg' ) ) . ')"' : ''; ?>>
				<figure class="phone">
					<img src="<?php echo esc_url( kk_img( 'ponsel-daftar.jpg' ) ); ?>" alt="Form daftar kunjungan di ponsel" width="390" height="844" loading="lazy">
				</figure>
			</div>
			<div class="story-copy">
				<p class="eyebrow">Meja depan</p>
				<h2>Pendaftaran selesai sebelum pasien tiba</h2>
				<p>Pasien mengisi data dan memilih jam dari ponsel, sesuai kuota tiap sesi. Resepsionis tinggal mencocokkan identitas dan menekan Konfirmasi.</p>
				<ul class="ticks">
					<li>Kode dan nomor antrean langsung diterima pasien</li>
					<li>Pasien lama cukup memasukkan No. RM dan tanggal lahir</li>
					<li>Pasien anak memerlukan persetujuan orang tua atau wali</li>
				</ul>
			</div>
		</div>
		<div class="story-row is-flip">
			<div class="story-photo"<?php echo kk_img( 'foto-perawat.jpg' ) ? ' style="--ph:url(' . esc_url( kk_img( 'foto-perawat.jpg' ) ) . ')"' : ''; ?>>
				<figure class="frame frame-inset">
					<img src="<?php echo esc_url( kk_img( 'rekam-medis.jpg' ) ); ?>" alt="Form rekam medis dengan tanda vital dan catatan SOAP" width="1440" height="900" loading="lazy">
				</figure>
			</div>
			<div class="story-copy">
				<p class="eyebrow">Ruang periksa</p>
				<h2>Rekam medis rapi sejak tanda vital pertama</h2>
				<p>Perawat mencatat tekanan darah dan suhu, dokter melanjutkan SOAP, diagnosis, dan resep. Alergi pasien selalu tampil paling atas.</p>
				<ul class="ticks">
					<li>Riwayat kunjungan sebelumnya terlihat di samping</li>
					<li>Rekam medis final hanya bisa dikoreksi dengan alasan</li>
					<li>Tanggal kontrol tercatat dan diingatkan otomatis</li>
				</ul>
			</div>
		</div>
		<div class="story-row is-wide"<?php echo kk_img( 'foto-ruang-tunggu.jpg' ) ? ' style="--ph:url(' . esc_url( kk_img( 'foto-ruang-tunggu.jpg' ) ) . ')"' : ''; ?>>
			<div class="story-copy">
				<p class="eyebrow">Ruang tunggu</p>
				<h2>Pasien tahu kapan gilirannya</h2>
				<p>Layar antrean menampilkan nomor yang sedang dilayani dan berikutnya, lengkap dengan jam, pengumuman berjalan, dan suara panggilan. Nama pasien tidak pernah tampil.</p>
				<ul class="ticks">
					<li>Buka di TV mana pun lewat peramban, mode layar penuh</li>
					<li>Diperbarui sendiri setiap beberapa detik</li>
					<li>Warna dan logo mengikuti klinik</li>
				</ul>
			</div>
		</div>
	</section>

	<section class="section" id="peran">
		<div class="wrap roles-grid">
			<div>
				<p class="eyebrow">Hak akses</p>
				<h2>Tiap staf hanya melihat yang perlu</h2>
				<p class="lead role-lead">Pilih peran untuk melihat berkas pasien yang sama dari sisi mereka.</p>
				<div class="role-tabs" role="group" aria-label="Pilih peran">
					<button type="button" class="role-tab" id="role-resepsionis" data-role="resepsionis" aria-pressed="false"><strong>Resepsionis</strong><span>Data pasien dan antrean</span></button>
					<button type="button" class="role-tab" id="role-perawat" data-role="perawat" aria-pressed="false"><strong>Perawat</strong><span>Tanda vital serta catatan awal</span></button>
					<button type="button" class="role-tab" id="role-dokter" data-role="dokter" aria-pressed="true"><strong>Dokter</strong><span>Seluruh catatan, diagnosis, dan resep</span></button>
					<button type="button" class="role-tab" id="role-pengelola" data-role="pengelola" aria-pressed="false"><strong>Pengelola</strong><span>Laporan, jejak akses, dan pengaturan</span></button>
				</div>
			</div>
			<div class="chart" aria-live="polite">
				<div class="chart-top"><strong>Bagus Pratama</strong><span><span class="mono">RM-000341</span> · Laki-laki · 58 th · BPJS Kesehatan · Contoh data</span></div>
				<dl id="chart-body"></dl>
			</div>
		</div>
	</section>

	<section class="band" id="keamanan">
		<div class="wrap">
			<div class="section-head">
				<p class="eyebrow">Keamanan</p>
				<h2>Data kesehatan dijaga lebih dari kata sandi</h2>
			</div>
			<ul class="safe-list" data-swipe>
				<li><?php echo $kk_icon( '<rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/>' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><h3>Tersimpan terenkripsi</h3><p>NIK, nomor kartu, alergi, keluhan, dan isi rekam medis terenkripsi di database.</p></li>
				<li><?php echo $kk_icon( '<path d="M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><h3>Setiap akses tercatat</h3><p>Pengelola bisa melihat siapa membuka atau mengubah berkas pasien, dan kapan.</p></li>
				<li><?php echo $kk_icon( '<path d="M14 3H6a1 1 0 0 0-1 1v16a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1V8z"/><path d="M14 3v5h5M9 13h6M9 17h4"/>' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><h3>Koreksi meninggalkan jejak</h3><p>Rekam medis final hanya bisa dikoreksi dokter dengan alasan, versi lama tetap tersimpan.</p></li>
				<li><?php echo $kk_icon( '<circle cx="9" cy="8" r="4"/><path d="M2 21c.8-4 3.500-6 7-6s6.200 2 7 6M17 11l2 2 4-4"/>' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><h3>Peran yang ketat</h3><p>Pengelola tanpa akses klinis tidak bisa mengambil alih akun dokter atau pasien.</p></li>
			</ul>
		</div>
	</section>

	<section class="section" id="banyak-klinik">
		<div class="wrap multi">
			<div class="multi-copy">
				<p class="eyebrow">Siap berkembang</p>
				<h2>Mulai dari satu klinik. Tambah cabang saat siap.</h2>
				<p class="lead">Setiap klinik punya alamat sendiri seperti <span class="mono">domainanda.com/nama-klinik</span>, lengkap dengan logo, warna, jadwal, dokter, antrean, dan nomor RM.</p>
				<ul class="ticks">
					<li>Halaman depan dan form pendaftaran mengikuti branding klinik</li>
					<li>Data pasien terpisah per klinik, atau dibagikan bila diizinkan</li>
					<li>Pemilik membandingkan semua klinik dari satu laporan</li>
				</ul>
			</div>
			<div class="multi-shots">
				<figure class="frame"><div class="frame-bar"><span></span><span></span><span></span><em>Halaman klinik</em></div><img src="<?php echo esc_url( kk_img( 'halaman-klinik.jpg' ) ); ?>" alt="Halaman depan klinik dengan branding sendiri" width="1440" height="900" loading="lazy"></figure>
				<figure class="phone phone-float"><img src="<?php echo esc_url( kk_img( 'ponsel-klinik.jpg' ) ); ?>" alt="Halaman klinik di ponsel" width="390" height="844" loading="lazy"></figure>
			</div>
		</div>
	</section>

	<section class="section section-soft" id="fitur">
		<div class="wrap">
			<div class="section-head center">
				<p class="eyebrow">Yang Anda dapatkan</p>
				<h2>Satu paket untuk seluruh alur klinik</h2>
			</div>
			<ul class="gets" data-swipe>
				<li><strong>Pendaftaran online</strong><span>Kuota per sesi, jam istirahat, hari libur</span></li>
				<li><strong>Antrean dan layar TV</strong><span>Nomor otomatis, suara panggilan</span></li>
				<li><strong>Rekam medis SOAP</strong><span>Tanda vital, ICD-10, resep, koreksi berjejak</span></li>
				<li><strong>Kontrol kembali</strong><span>Pengingat email dan tombol WhatsApp</span></li>
				<li><strong>Portal pasien</strong><span>Jadwal, riwayat, daftar dan batal sendiri</span></li>
				<li><strong>Portal staf</strong><span>Dokter, perawat, resepsionis, pengelola</span></li>
				<li><strong>Kelola pengguna</strong><span>Peran bertingkat per klinik</span></li>
				<li><strong>Branding per klinik</strong><span>Logo, warna, halaman masuk, alamat khusus</span></li>
				<li><strong>Laporan</strong><span>Kunjungan, diagnosis terbanyak, antarklinik</span></li>
			</ul>
		</div>
	</section>

	<section class="section" id="tanya">
		<div class="wrap faq-grid">
			<div>
				<p class="eyebrow">Pertanyaan</p>
				<h2>Sebelum memutuskan</h2>
			</div>
			<div class="faq">
				<details open><summary>Apa saja yang termasuk?</summary><p>Pendaftaran online, data pasien, antrean dan layar antrean, rekam medis SOAP, jadwal kontrol dan pengingat, portal pasien dan staf, laporan, jejak akses, serta halaman depan tiap klinik.</p></details>
				<details><summary>Apakah sudah terhubung ke SATUSEHAT dan BPJS?</summary><p>Belum. Integrasi SATUSEHAT dan bridging BPJS belum tersedia. Sampaikan kebutuhan ini saat demo agar kami bisa membahas pilihannya.</p></details>
				<details><summary>Apakah ada kasir dan stok obat?</summary><p>Belum. Medkliniku saat ini berfokus pada alur pasien dan catatan klinis.</p></details>
				<details><summary>Di mana data klinik disimpan?</summary><p>Medkliniku berjalan di WordPress pada hosting pilihan klinik, sehingga database berada di server Anda. Backup perlu dijadwalkan di hosting tersebut.</p></details>
				<?php if ( get_theme_mod( 'kk_pricing' ) ) : ?>
					<details><summary>Berapa biayanya?</summary><p class="price"><?php echo esc_html( get_theme_mod( 'kk_pricing' ) ); ?></p></details>
				<?php endif; ?>
				<details><summary>Bisakah pasien tetap datang tanpa daftar online?</summary><p>Bisa. Resepsionis mendaftarkan pasien dari meja depan dan nomor antreannya masuk ke daftar yang sama.</p></details>
			</div>
		</div>
	</section>

	<section class="band band-demo" id="demo"<?php echo $kk_hero ? ' style="--hx-img:url(' . esc_url( end( $kk_hero ) ) . ')"' : ''; ?>>
		<div class="wrap demo-grid">
			<div class="demo-copy">
				<p class="eyebrow">Demo</p>
				<h2>Lihat Medkliniku berjalan dengan alur klinik Anda</h2>
				<p class="lead">Ceritakan klinik Anda. Kami tunjukkan alurnya dari pendaftaran sampai kontrol kembali.</p>
			</div>
			<?php get_template_part( 'template-parts/demo-form' ); ?>
		</div>
	</section>
<?php
get_footer();
