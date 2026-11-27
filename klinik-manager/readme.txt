=== Klinik Manager ===
Requires at least: 6.4
Requires PHP: 7.4
Stable tag: 1.5.3
License: GPL-2.0-or-later

Sistem satu atau banyak klinik: pendaftaran pasien, data pribadi, rekam medis SOAP, dan jadwal kontrol kembali.

== Shortcode ==
[klinik_pendaftaran]    Form pendaftaran pasien (pasien memilih klinik)
[klinik_pendaftaran klinik="slug"]  Form untuk satu klinik
[klinik_akses]          Akses administrator website
[klinik_akses klinik="slug"]  Tautan masuk, daftar, dan antrean satu klinik
[klinik_cek_kunjungan]  Cek status dengan kode pendaftaran

Kedua halaman dibuat otomatis saat plugin diaktifkan.

== Peran ==
Resepsionis   Data pasien dan antrean. Tidak dapat membuka catatan klinis.
Perawat       Ditambah tanda vital serta catatan S dan O.
Dokter        Ditambah assessment, diagnosis, rencana, resep, dan finalisasi.
Pengelola     Antrean, laporan, jejak akses, pengaturan. Tidak dapat membuka catatan klinis.
Pasien        Portal pasien, hanya berkas yang sudah dihubungkan.
Pengelola Pusat  Semua klinik dan daftar klinik. Tidak dapat membuka catatan klinis.
Administrator Semua akses di semua klinik.

Selain Pengelola Pusat dan Administrator, staf hanya mengakses klinik yang ditugaskan.

== Data ==
Menonaktifkan atau menghapus plugin tidak menghapus data pasien.
Lihat PANDUAN.md untuk pemasangan, kunci enkripsi, dan batasan.
