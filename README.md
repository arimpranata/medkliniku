# Medkliniku

Plugin dan tema WordPress untuk sistem klinik: pendaftaran pasien, rekam medis terenkripsi, antrean, kontrol kembali, multi-klinik, portal staf dan pasien, serta laporan praktik.

| Paket | Jenis | Versi | Unduh |
|---|---|---|---|
| Klinik Manager | Plugin | 1.9.2 | [dist/klinik-manager.zip](dist/klinik-manager.zip) |
| Klinik Demo Data | Plugin | 1.2.4 | [dist/klinik-demo-data.zip](dist/klinik-demo-data.zip) |
| Kliniku | Tema | 2.2.3 | [dist/kliniku-site.zip](dist/kliniku-site.zip) |
| Klinik Sehat | Tema | 1.4.3 | [dist/klinik-sehat.zip](dist/klinik-sehat.zip) |

## Pembaruan otomatis

Sejak Klinik Manager 1.9.2, Kliniku 2.2.3, Klinik Sehat 1.4.3, dan Klinik Demo Data 1.2.4, WordPress memeriksa repositori ini (berkas `dist/updates.json`) dan menampilkan tombol **Perbarui sekarang** di Dasbor → Pembaruan. Versi pertama yang berisi fitur ini dipasang sekali secara manual dari folder `dist/`.

Merilis versi baru: naikkan nomor versi di header plugin/tema, jalankan `python3 dev/release.py <folder-repo>` dari salinan kerja, lalu commit dan push ke `main`.

Panduan pemasangan lengkap: [PANDUAN.md](PANDUAN.md).
