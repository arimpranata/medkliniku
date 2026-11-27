# Panduan Klinik Manager + tema Klinik Sehat

Paket ini berisi dua berkas:

- `klinik-manager-1.9.2.zip`: plugin sistem klinik, termasuk portal dan info antrean
- `klinik-sehat-1.4.3.zip`: tema situs publik klinik
- `kliniku-theme-2.2.3.zip`: tema website penjualan Kliniku (logo baru, biru tua + mint, huruf Nunito, mode terang/gelap)
- `klinik-template-praktik-1.0.0.zip`: template laporan praktik keperawatan (khusus situs praktik ini, jangan dibagikan)
- `klinik-demo-data-1.2.4.zip`: data dummy untuk presentasi, jangan dipasang di situs berisi data asli

Plugin mendukung satu klinik maupun banyak klinik dalam satu instalasi WordPress.

Tema bisa jalan tanpa plugin, tetapi jam buka, layanan, dokter, dan pendaftaran online berasal dari plugin.

## Pemasangan

1. Pastikan situs memakai **HTTPS**.
2. Di **Plugin → Tambah → Unggah**, pasang dan aktifkan `klinik-manager-1.9.2.zip`.
3. Di **Tampilan → Tema → Tambah → Unggah**, pasang dan aktifkan `klinik-sehat-1.4.3.zip`.
4. Buka **Klinik → Pengaturan**. Isi profil, layanan, jam buka, dan kuota.
5. **Pindahkan kunci enkripsi** (langkah di bawah) sebelum memasukkan data pasien asli.
6. Buat akun staf di **Pengguna → Tambah**, lalu pilih peran Dokter, Perawat, Resepsionis, Pengelola Klinik, atau Pengelola Pusat.
7. Pada profil dokter, isi spesialisasi dan jadwal, lalu centang **Tampil di situs**.
8. Di **Pengaturan → Umum**, pilih zona waktu klinik, misalnya Jakarta. Antrean, kuota, dan pengingat mengikuti zona waktu ini.
9. Atur menu dan warna di **Tampilan → Sesuaikan → Klinik Sehat**.

## Mengelola banyak klinik

1. Buka **Klinik → Daftar Klinik**, lalu tambahkan klinik dan awalan nomor RM-nya.
2. Pilih klinik itu di kotak **Klinik aktif**, lalu isi profil, layanan, jam buka, dan kuotanya di **Pengaturan**.
3. Tugaskan staf di **Pengguna → profil → Penugasan Klinik**. Dokter dan staf bisa ditugaskan ke lebih dari satu klinik.
4. Situs menampilkan daftar klinik secara otomatis. Pasien memilih klinik sebelum mengisi form.

Tautan langsung ke satu klinik tersedia di Daftar Klinik. Untuk menyematkan form satu klinik pada halaman lain, pakai `[klinik_pendaftaran klinik="slug-klinik"]`.

**Per klinik:** jadwal, layanan, kuota, dokter, antrean, nomor RM, kontrol kembali, pengingat, dan jejak akses.

**Bersama:** teks persetujuan, pesan WhatsApp, kunci enkripsi, dan database.

| Peran | Cakupan |
|---|---|
| Administrator | Semua klinik, termasuk catatan klinis |
| Pengelola Pusat | Semua klinik, tanpa catatan klinis |
| Pengelola Klinik, Dokter, Perawat, Resepsionis | Hanya klinik yang ditugaskan |

### Data pasien antarklinik

Secara default data pasien **terpisah**. Staf hanya melihat pasien kliniknya, dan orang yang sama tercatat sebagai pasien berbeda di tiap klinik.

Pilihan **Bagikan data pasien antarklinik** di Pengaturan membuat satu berkas pasien dipakai semua klinik:

- Staf klinik lain bisa membuka berkas pasien, dan dokter serta perawat bisa membaca riwayat klinisnya.
- Rekam medis tetap hanya bisa diubah oleh klinik tempat kunjungan itu.
- Pasien lama bisa mendaftar di klinik mana pun dengan No. RM atau NIK yang sama.

Sebelum menyalakannya:

- Pastikan semua klinik satu badan usaha, dan ubah teks persetujuan agar menyebutkan pembagian data ini. Pasien yang sudah terdaftar perlu dimintai persetujuan ulang.
- Berkas ganda yang sudah ada **tidak digabung otomatis**.
- Bila dimatikan lagi, kunjungan yang terjadi di klinik lain tidak lagi tampil di klinik asal pasien, tetapi datanya tetap tersimpan.

Bila klinik-klinik ini milik badan usaha berbeda, gunakan instalasi WordPress terpisah. Dalam satu instalasi, Administrator, kunci enkripsi, dan database tetap sama.

### Pembaruan dari versi 1.0

Cadangkan database, lalu timpa plugin dengan versi 1.1. Data lama otomatis menjadi klinik pertama dan staf ditugaskan ke sana. Nomor RM lama tidak berubah.

## Tema Kliniku 2.0

Halaman penjualan memakai foto lebar suasana klinik dan tur produk berisi tangkapan layar asli dengan data contoh. Keempat foto suasana adalah ilustrasi buatan AI, dan hal ini disebutkan di kaki halaman. Ganti foto utama dengan foto klinik sungguhan di **Tampilan → Sesuaikan → Kliniku → Foto utama**.

## Halaman depan

| Alamat | Untuk | Isi |
|---|---|---|
| `/masuk/` | Semua akun | Satu formulir untuk administrator, pengelola, dokter, perawat, resepsionis, dan pasien. Sesudah masuk, sistem membuka halaman dan klinik milik akun itu |
| `/daftar-akun/` | Pasien | Membuat akun pasien |
| `/portal-staf/` | Manajer, dokter, perawat, resepsionis | Dasbor, antrean, pasien, rekam medis, laporan |
| `/portal-pasien/` | Pasien | Jadwal, riwayat berobat, daftar dan batalkan kunjungan |
| `/info-antrean/` | Umum | Layar antrean per klinik, diperbarui setiap 8 detik |
| `/akses/` | Administrator website | Tombol masuk, lalu alat pengelolaan semua klinik |
| `/nama-klinik/akses` | Pasien dan staf klinik | Masuk, daftar kunjungan, cek kunjungan, dan layar antrean klinik itu |

Halaman ini memakai tampilan sendiri, sehingga tetap berjalan dengan tema apa pun.

**Masuk otomatis.** Tidak ada lagi pilihan peran di halaman masuk. Pengguna cukup mengisi email atau nama pengguna dan kata sandi; dokter, perawat, resepsionis, pengelola, dan administrator langsung ke Portal Staf untuk kliniknya, sedangkan pasien ke Portal Pasien. Sesudah masuk tampil sapaan "Masuk sebagai Dokter di Klinik …". Bila seseorang masuk lewat halaman klinik lain, ia tetap dibuka di klinik miliknya sendiri, bukan klinik itu. `/masuk/` tanpa klinik memakai identitas organisasi; `/nama-klinik/masuk` memakai logo dan warna klinik itu.

Halaman `/akses/` untuk administrator website: berisi tombol masuk, lalu sesudah masuk tampil dasbor, daftar klinik, pengguna, dan halaman tiap klinik. Pasien dan staf memakai `/nama-klinik/akses` (sama dengan `/akses/?klinik=nama-klinik`), yang berisi dua pilihan utama, **Masuk** dan **Daftar kunjungan**, lalu cek kunjungan, buat akun pasien, dan layar antrean.

Pasang `[klinik_akses]` di halaman mana pun untuk menampilkan kumpulan tautan. Untuk satu klinik, pakai `[klinik_akses klinik="slug-klinik"]`.

### URL khusus tiap klinik

Setiap klinik punya halaman sendiri di `domain/nama-klinik`, misalnya `medkliniku.com/klinik-ari-canthi`. Alamat pendeknya:

| Alamat | Tujuan |
|---|---|
| `/nama-klinik/akses` | Semua tautan klinik |
| `/nama-klinik/daftar` | Daftar kunjungan |
| `/nama-klinik/antrean` | Layar antrean |
| `/nama-klinik/masuk` | Masuk untuk semua akun klinik itu |
| `/nama-klinik/akun` | Buat akun pasien |
| `/nama-klinik/cek` | Cek kunjungan |

Alamat lama `/nama-klinik/pasien`, `/staf`, dan `/pengelola` tetap berlaku dan diarahkan ke halaman masuk yang sama.

Ubah alamat di **Daftar Klinik → Tautan dan opsi**.

Halaman klinik menampilkan jam buka per hari beserta istirahat, status saat ini, dan hari libur mendatang. Keterangan libur diambil dari isian **Jam buka → Hari libur** dengan format `2026-12-25 | Hari Natal`. Ikon layanan dipilih otomatis dari kata kunci nama layanan, seperti gigi, imunisasi, lab, atau gizi. Permalink WordPress harus selain "Plain". Halaman situs dengan alamat yang sama akan diutamakan.

### Kelola pengguna

Buka menu **Pengguna**. Daftar mengikuti klinik aktif, atau klik **Pengguna** pada baris klinik di Daftar Klinik.

| Yang login | Bisa mengelola |
|---|---|
| Administrator | Pengelola Pusat, Pengelola Klinik, dan staf |
| Pengelola Pusat | Pengelola Klinik dan staf semua klinik |
| Pengelola Klinik | Dokter, perawat, resepsionis di kliniknya |

- **Tambah:** kata sandi sementara tampil sekali, dan pengguna diminta menggantinya di **Akun Saya**.
- **Atur ulang sandi:** tautan hanya dikirim ke email pemilik akun, jadi perlu SMTP yang berjalan.
- **Akun yang sudah ada:** tautannya tidak pernah ditampilkan, agar pengelola tidak bisa masuk sebagai dokter atau pasien.
- **Staf di beberapa klinik:** Pengelola Klinik hanya bisa mengeluarkannya dari kliniknya sendiri.
- **Akun pasien:** bisa dinonaktifkan atau diputus dari berkas. Akun tidak bisa dihapus agar riwayat tetap utuh.

### Reset data klinik

Menu **Reset Data** (portal staf dan wp-admin) untuk menghapus data satu klinik, misalnya data uji coba atau salah input. Penghapusan selalu butuh persetujuan pengelola klinik itu.

1. **Administrator website** memilih klinik, data yang dihapus, dan menulis alasan. Pengelola klinik menerima email (tanpa data pasien) dan pemberitahuan di dasbor.
2. **Pengelola klinik** meninjau jumlah data yang akan terhapus, lalu menyetujui dengan mengetik nama klinik, atau menolak. Pengaju tidak bisa menyetujui sendiri, dan pengelola klinik lain tidak bisa ikut menyetujui.
3. **Administrator** menjalankan dengan mengetik `HAPUS`, paling lambat 72 jam sesudah disetujui. Permintaan yang tidak diputuskan kedaluwarsa dalam 7 hari.

| Pilihan | Yang terhapus |
|---|---|
| Antrean dan pendaftaran | Kunjungan yang belum punya rekam medis (antrean, pendaftaran online, batal, tidak hadir) |
| Kontrol kembali | Semua jadwal kontrol |
| Riwayat kunjungan dan rekam medis | Semua kunjungan, rekam medis dan revisinya, kontrol kembali; laporan ikut kosong |
| Data pasien | Semua di atas, ditambah data diri pasien klinik itu; akun portal pasien dilepas dari datanya |

Pasien yang juga punya data di klinik lain (mode berbagi pasien) dilewati agar data klinik lain tetap utuh. Jejak akses tidak pernah ikut dihapus; pengajuan, persetujuan, dan penghapusan tercatat di sana.

**Sebelum menjalankan:** buat cadangan database. Rekam medis wajib disimpan sesuai Permenkes 24/2022, jadi jangan hapus rekam medis pasien sungguhan kecuali untuk data uji atau salah input. Bila menghapus data pasien sungguhan, UU PDP Pasal 45 mewajibkan klinik memberi tahu pasien yang bersangkutan.

### Jejak akses

Pengelola bisa melihat dan mengunduh arsip CSV. Hanya Administrator yang bisa menghapus: pilih periode, ketik `HAPUS`, lalu konfirmasi. Catatan penghapusan tetap tersimpan. Tentukan dulu kebijakan retensi klinik, karena jejak akses adalah bukti saat ada insiden data.

### Branding dan white label

Buka **Pengaturan**, lalu pilih tab:

- **Branding:** logo, warna, dan teks kaki halaman.
- **Halaman masuk:** judul, sambutan, dan gambar latar.
- **Jam buka:** jam per hari, istirahat, hari libur, dan tutup sementara.
- **Antrean:** pengumuman di layar antrean dan pengingat.
- **Tautan:** tautan masuk, daftar, dan antrean klinik itu, siap disalin.

Tautan yang memuat `?klinik=slug` menampilkan branding klinik tersebut. Klinik tanpa logo atau warna memakai milik organisasi.

Centang **White label** di tab **Semua klinik** untuk menyembunyikan tulisan "Didukung Kliniku". Halaman lupa kata sandi bawaan WordPress ikut memakai logo dan warna organisasi.

### Layar antrean

Buka dari menu **Layar antrean** di portal, lalu klik **Layar penuh** atau tekan **F**. Layar menampilkan jam, nomor yang dilayani, nomor berikutnya, statistik, dan pengumuman berjalan. Namanya tidak tampil: hanya nomor dan layanan.

Klik **Suara** sekali setelah layar dibuka agar nomor baru dibunyikan. Browser memang mewajibkan satu klik sebelum memutar suara. Suara nomor memakai bahasa Indonesia bawaan perangkat, jadi hasilnya bisa berbeda antarperangkat.

### Menghubungkan akun pasien

Akun pasien baru kosong. Riwayat berobat baru tampil setelah dihubungkan:

1. Pasien datang ke klinik dan menunjukkan identitas.
2. Staf membuka berkas pasien, lalu klik **Buat kode akun pasien**.
3. Pasien memasukkan kode itu di Portal Pasien. Kode berlaku 7 hari dan hanya sekali pakai.

Satu akun bisa memegang beberapa berkas, misalnya anak atau berkas di klinik lain. Portal hanya menampilkan rekam medis yang sudah final.

Akun staf tidak bisa mendaftar sendiri. Administrator membuatnya di wp-admin.

## Data demo

Pasang `klinik-demo-data-1.2.4.zip`, lalu buka **Klinik → Data Demo** dan klik **Impor data demo**. Halaman itu menampilkan semua nama pengguna dan satu kata sandi acak.

Isinya 3 klinik, 30 pasien fiktif, staf tiap peran, 2 akun pasien, antrean hari ini, riwayat, dan jadwal kontrol. Klik **Hapus semua data demo** untuk membersihkannya, lalu hapus pluginnya sebelum situs dipakai sungguhan.

## Kunci enkripsi

NIK, nomor kartu, alergi, riwayat penyakit, keluhan, alasan kontrol, dan seluruh isi rekam medis disimpan terenkripsi.

Saat plugin pertama aktif, kunci dibuat otomatis dan disimpan di database. Selama masih di sana, siapa pun yang memegang cadangan database juga memegang kuncinya. Karena itu:

1. Buka **Klinik → Pengaturan → Keamanan data**.
2. Salin baris `define( 'KLINIK_ENCRYPTION_KEY', '...' );` ke `wp-config.php`.
3. Simpan salinan kunci di pengelola sandi, terpisah dari cadangan situs.
4. Kembali ke halaman yang sama, lalu klik **Hapus salinan kunci**.

**Bila kunci hilang, data terenkripsi tidak bisa dipulihkan.** Bila kunci yang dipasang salah, plugin menampilkan peringatan dan menghentikan penyimpanan, sehingga data lama tidak tertimpa.

## Alur harian

1. Pasien daftar online dan mendapat kode serta nomor antrean, atau resepsionis mencari pasien lalu klik **Daftarkan kunjungan**.
2. Di **Antrean**, resepsionis mencocokkan identitas lalu klik **Konfirmasi**. Pendaftar online selalu menunggu langkah ini.
3. Saat tiba giliran, klik **Panggil**. Perawat mengisi tanda vital, dokter melengkapi SOAP dan resep.
4. Dokter mengisi tanggal kontrol bila perlu, lalu klik **Finalkan**.
5. **Kontrol Kembali** menampilkan jadwal mendatang dan yang terlewat, dengan tombol WhatsApp dan pendaftaran.

Rekam medis final tidak bisa ditimpa diam-diam. Koreksi hanya oleh dokter, wajib beralasan, dan versi lama tetap tersimpan.

Bila NIK di form online sudah terdaftar, data lama tidak ditimpa dan pendaftar tidak diberi tahu. Staf melihat catatan untuk mencocokkan identitasnya.

## Pengingat

- Email pengingat dikirim otomatis setiap hari sekitar pukul 07.00.
- WP-Cron hanya berjalan bila ada pengunjung. Untuk ketepatan, atur cron server yang memanggil `wp-cron.php`.
- Pasang plugin SMTP agar email tidak masuk spam.
- **Sesudah memperbarui tema, plugin, atau logo, tekan Hapus cache.** Tombolnya ada di bilah atas WordPress (khusus administrator) dan di **Alat → Cache & Logo**. Tombol ini mengosongkan cache plugin (LiteSpeed, WP Rocket, dan lainnya) serta memperbarui versi file CSS, JS, dan gambar agar CDN dan browser mengambil yang baru. Halaman HTML di CDN Hostinger disimpan paling lama 10 menit; untuk segera, pakai juga *Purge all* di hPanel → Website → Performa → CDN.
- **Logo lama masih muncul?** Buka **Alat → Cache & Logo**. Bagian *Logo dan ikon* menampilkan gambar yang diunggah di pengaturan (ikon situs, logo organisasi, logo tema) yang menimpa logo Kliniku, lengkap dengan tombol **Pakai logo Kliniku**. Gambar lama tetap ada di Media.
- WhatsApp dikirim manual oleh staf lewat tombol, karena pengiriman otomatis perlu layanan WhatsApp API berbayar.
- Isi pengingat sengaja tanpa diagnosis maupun keluhan.

## Sebelum dipakai untuk pasien asli

Sistem ini belum diaudit keamanan atau regulasi. Periksa hal berikut bersama penanggung jawab klinik:

- **Rekam medis elektronik.** Permenkes 24/2022 mengatur RME, termasuk integrasi dengan SATUSEHAT dan masa simpan data. Integrasi SATUSEHAT **belum ada** di plugin ini.
- **Perlindungan data.** UU 27/2022 (PDP) berlaku. Sesuaikan teks persetujuan di Pengaturan dan siapkan kebijakan privasi.
- **Hosting.** Hindari shared hosting murah. Pilih penyedia yang menyediakan backup terenkripsi dan akses terbatas.
- **Login.** Aktifkan 2FA untuk seluruh staf. Beri peran Administrator hanya kepada yang perlu, karena Administrator dapat membuka semua data.
- **Backup.** Plugin tidak membuat backup sendiri. Jadwalkan backup database dan uji pemulihannya.
- **Cache.** Pastikan plugin cache mengecualikan halaman pendaftaran dan cek kunjungan.
- **MySQL.** Pengujian dilakukan di WordPress + SQLite. Lakukan uji alur di staging MySQL/MariaDB sebelum dipakai.

## Belum termasuk

Pemindahan pasien antarklinik, penggabungan berkas ganda, kasir dan tagihan, stok obat, bridging BPJS (P-Care/VClaim), integrasi SATUSEHAT, kirim WhatsApp otomatis, dan ekspor data.

Plugin tidak menghapus data pasien saat dinonaktifkan atau dihapus. Pasien hanya dapat dinonaktifkan, tidak dihapus.


## Identitas Kliniku

- **Warna:** biru tua `#021D3D` dan hijau mint `#00D39E`. Teks mint di latar terang memakai `#008F69` agar terbaca.
- **Huruf:** Nunito untuk judul (membulat seperti logotipe), Plus Jakarta Sans untuk teks. Semua huruf disimpan di tema, tanpa Google Fonts.
- **Logo:** `assets/img/logo-kliniku.png` (latar terang), `logo-kliniku-dark.png` (latar gelap), `logo-mark.png` dan `logo-mark-dark.png` (simbol saja), `favicon.png`.
- **Mode terang/gelap:** otomatis mengikuti perangkat; pengunjung bisa mengganti lewat tombol bulan/matahari di kepala halaman. Pilihan disimpan di browser pengunjung (bukan data pribadi).
- **Halaman aplikasi plugin** (masuk, akses, portal) memakai logo dan warna Kliniku bila organisasi belum mengatur logo dan warna sendiri di Pengaturan Bersama. Halaman tiap klinik tetap memakai warna klinik masing-masing.


## Tampilan ponsel

- **Situs Kliniku:** menu berupa lembar dari bawah (tutup dengan geser ke bawah, ketuk latar, atau ×); tur produk, kartu keamanan, dan fitur digeser ke samping dengan titik penanda; bilah "Lihat tur / Minta demo" di bawah muncul sesudah hero dan sembunyi di bagian form demo.
- **Portal staf:** menu utama pindah ke bawah layar (jangkauan ibu jari) dan bisa digeser; kartu statistik digeser; tabel berubah menjadi kartu dengan label kolom; isian 16px agar iPhone tidak memperbesar layar.
- **Halaman klinik:** bilah aksi bawah (Daftar kunjungan, Antrean, WhatsApp bila diisi, Masuk); daftar dokter digeser.


## Form pasien dan layanan

- **Alamat (fokus Bali):** RT/RW dihapus. Pilih kabupaten/kota, lalu daftar kecamatannya muncul otomatis (9 kabupaten/kota, 57 kecamatan di Bali); provinsi terisi "Bali". Pasien dari luar Bali memilih **Luar Bali (isi manual)** lalu mengetik kota, kecamatan, dan provinsi.
- **Tombol "Daftar pasien baru"** di dasbor dan daftar pasien kini berketerangan *Belum terdaftar di sistem*, agar staf tidak mendaftarkan pasien lama dua kali.
- **Kode akun pasien:** kode yang dibuat tetap tampil di halaman pasien sampai dipakai atau kedaluwarsa (7 hari), lengkap dengan tombol Salin. Tombol **Buat kode baru** membatalkan kode lama.
- **Estimasi biaya layanan:** di Pengaturan klinik, tulis layanan dengan format `Nama | deskripsi | estimasi biaya`, misalnya `Pemeriksaan Umum | Konsultasi keluhan sehari-hari | Rp75.000 – Rp150.000`. Estimasi tampil saat pasien atau staf memilih layanan, dan di kartu layanan halaman klinik, dengan catatan bahwa biaya akhir ditentukan sesudah pemeriksaan.


## Laporan praktik (setor ke pusat)

Pasang `klinik-template-praktik-1.0.0.zip` sesudah Klinik Manager. Add-on ini berisi 19 template Word milik praktik: Admin 1–5, Form 1–12, dan askep komplementer kunjungan pertama dan ulang. Add-on ini khusus situs praktik ini dan tidak ikut paket Kliniku.

1. **Pengaturan → Laporan:** isi nama perawat, No. SIPP, alamat praktik, tujuan laporan (misalnya Kepala Dinas Kesehatan), dan kota penandatanganan.
2. **Saat pemeriksaan:** di bawah rekam medis ada bagian **Asuhan keperawatan komplementer**. Pilih kunjungan pertama atau ulang, lalu isi pengkajian sistem A–M, skala nyeri, kecemasan, masalah keperawatan, intervensi, catatan perkembangan S/O/A/P, tindak lanjut, dan rekomendasi. Tanda vital, keluhan, dan diagnosis medis diambil otomatis dari rekam medis.
3. **Menu Laporan Praktik:** pilih bulan, lalu unduh:
   - Admin 1 (registrasi pasien), Admin 2 (laporan praktik per kasus), dan Admin 4 (lembar ekspedisi kosong).
   - **Unduh semua dokumen (ZIP)**: Admin 1, Admin 2, serta Form 1–5 dan askep untuk setiap pasien bulan itu.
   - Per kunjungan: Form 1, askep, dan **Dokumen lain** (Form 2–12, Admin 3 nota & resep, Admin 5 sampul buku kerja).

Dokumen diisi ke template asli sehingga format, kop, dan tata letaknya tetap. Isian yang tidak ada di sistem (misalnya checklist pemeriksaan fisik di Form 3, tanda tangan, saksi II) dibiarkan untuk diisi tangan.

**Hak akses:** Admin 1 dan 2 bisa diunduh pengelola; dokumen per pasien dan ZIP hanya oleh tenaga kesehatan (dokter/perawat). Setiap unduhan tercatat di Jejak Akses. Dokumen memuat data kesehatan pasien: kirim hanya ke instansi berwenang lewat jalur resmi, jangan lewat grup chat.


## Pembaruan otomatis dari GitHub

Plugin dan tema mulai Klinik Manager 1.9.2, Kliniku 2.2.3, Klinik Sehat 1.4.3, dan Klinik Demo Data 1.2.4 memeriksa repositori https://github.com/arimpranata/medkliniku. Pasang versi ini sekali secara manual; sesudahnya pembaruan muncul di **Dasbor → Pembaruan** dan bisa dipasang dengan **Perbarui sekarang**. WordPress memeriksa sekitar dua kali sehari; tekan **Periksa lagi** di halaman Pembaruan untuk memeriksa saat itu juga. Add-on Template Praktik Perawat tidak ada di repositori publik dan tetap dipasang manual.
