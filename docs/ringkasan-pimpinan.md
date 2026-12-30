# Ringkasan Pimpinan (Dashboard, tab pertama)

Dasar: Notulensi Rapat Serah Terima, 15 Desember 2026, butir 15.

> Modul ringkasan eksekutif perlu dikomunikasikan dengan top level (Menteri dan pihak lain). Tampilan ringkasan pada
> dashboard PSN perlu difinalkan agar memenuhi seluruh kebutuhan informasi top level.

Tab **Dashboard → Ringkasan Pimpinan** (`/dashboard/pimpinan`) adalah tampilan satu layar untuk Menteri atau pimpinan.
Tujuannya menjawab tiga pertanyaan: *bagaimana kondisi PSN saat ini*, *apa yang perlu diputuskan*, dan *PSN mana yang
perlu perhatian*. Halaman ini juga menjadi bahan konsultasi kebutuhan informasi pimpinan. Isinya dapat disesuaikan
lewat konfigurasi tanpa mengubah kode.

## 1. Isi halaman

| Bagian | Kode ⓘ | Isi | Asal angka |
|---|---|---|---|
| Angka utama (maks. 8 kartu) | `PIM_KARTU` | PSN aktif, indikasi pendanaan, progres fisik, realisasi anggaran, PSN kritis, peringatan Merah/Oranye, critical path terlambat, isu perlu keputusan (pilihan lain: PSN selesai/siap diresmikan) | K1, K2, P2, P3, K4, EWS, Critical Path, Laporan Presiden |
| Pesan Kunci | `PIM_PESAN` | Kalimat otomatis berisi pokok-pokok Laporan Presiden ditambah ringkasan Peringatan Dini dan Critical Path | Laporan Presiden bagian 1 |
| Isu yang Membutuhkan Keputusan Pimpinan | `PIM_KEPUTUSAN` | Isu terbuka yang mencantumkan kebutuhan dukungan, satu isu per PSN | Laporan Presiden bagian 3 |
| PSN Perlu Perhatian Pimpinan | `PIM_PERHATIAN` | PSN Peringatan Dini Merah/Oranye dan PSN dengan critical path terlambat/berisiko | Peringatan Dini, Critical Path |
| Status PSN per Klaster | `PIM_KLASTER` | Sebaran status progres per klaster; angka dalam kurung = PSN kritis | Laporan Presiden bagian 5 |
| PSN Selesai / Siap Diresmikan | `PIM_RESMI` | PSN selesai tahun ini dan PSN dengan progres fisik ≥ 90% | Laporan Presiden bagian 2 |

Ketentuan lain:

- **Tidak ada perhitungan baru.** Setiap angka diambil dari layanan yang sama dengan Laporan Presiden, tab Peringatan
  Dini, dan tab Critical Path. Karena itu angkanya selalu identik dengan tab tersebut. Hal ini dijaga oleh
  `tests/Feature/RingkasanPimpinanTest.php`.
- Angka dibaca dari **cut-off terbit terbaru**. Seluruh filter global berlaku, dan pembatasan per unit kerja tetap
  ditegakkan.
- Klik baris untuk membuka Detail PSN. Baris isu langsung membuka tab Risiko & Isu.
- Tombol **Laporan** mengunduh PDF Laporan Presiden dengan filter yang sama. Tombol ini hanya tampil untuk peran yang
  berizin `laporan.lihat`.
- Setiap panel memiliki ⓘ (definisi) dan unduhan CSV.

## 2. Menyesuaikan tampilan atas masukan pimpinan

Seluruh pengaturan ada di `config/psn_dashboard.php` bagian `ringkasan_pimpinan`. Setelah mengubahnya, jalankan
`php artisan config:clear` dan `php artisan cache:clear`.

| Kunci | Fungsi | Bawaan |
|---|---|---|
| `kartu` | Daftar dan urutan kartu angka utama. Pilihan: `PSN`, `INVESTASI`, `FISIK`, `ANGGARAN`, `KRITIS`, `EWS`, `CP`, `KEPUTUSAN`, `RESMI`. Maksimal 8 kartu agar muat satu baris. | 8 kartu pertama |
| `panel` | Panel yang ditampilkan (`true`/`false`). Jika sebuah panel disembunyikan, panel lain di barisnya melebar otomatis. | semua tampil |
| `pesan_maks` | Jumlah kalimat pesan kunci | 7 |
| `keputusan_top_n` | Jumlah baris isu perlu keputusan | 8 |
| `perhatian_top_n` | Jumlah baris PSN perlu perhatian | 10 |
| `peresmian_top_n` | Jumlah baris PSN selesai/siap diresmikan | 8 |

Aturan yang dipakai bersama dengan Laporan Presiden diatur di `laporan_presiden`. Aturan tersebut mencakup ambang siap
diresmikan (`siap_resmi_persen`), jumlah isu per PSN, dan panjang teks isu. Perubahan pada aturan ini berlaku di kedua
tempat.

Kebutuhan yang tidak dapat dipenuhi dengan konfigurasi, misalnya indikator baru atau grafik baru, perlu ditambahkan
sebagai panel baru. Langkahnya:

1. Tambahkan datanya di `App\Services\RingkasanPimpinanService`.
2. Tambahkan tampilannya di `resources/views/dashboard/pimpinan.blade.php`.
3. Tambahkan definisinya di `KamusIndikator` dan `docs/kamus-indikator.md`.
4. Tambahkan CSV-nya di `resources/js/dashboard/halaman.js`.
5. Jalankan `npm run build`.
6. Pastikan halaman tetap muat satu layar pada 1536×864.

## 3. Lembar konsultasi kebutuhan informasi pimpinan

Lembar ini dipakai saat mengomunikasikan Ringkasan Pimpinan kepada Menteri atau pimpinan, sesuai amanat butir 15.
Hasilnya dicatat sebagai masukan. Masukan yang dapat dipenuhi lewat konfigurasi (bagian 2) dikerjakan langsung,
sedangkan masukan lain dijadwalkan sebagai pengembangan.

| No | Pertanyaan | Pilihan / catatan | Tindak lanjut |
|---|---|---|---|
| 1 | Angka apa yang paling sering ditanyakan pimpinan? | PSN aktif / investasi / progres / anggaran / PSN kritis / peringatan / critical path / isu / peresmian / lainnya: … | `kartu` (urutan) |
| 2 | Angka mana yang tidak diperlukan? | … | hapus dari `kartu` |
| 3 | Apakah pesan kunci cukup ringkas? Berapa kalimat ideal? | … | `pesan_maks` |
| 4 | Siapa yang menindaklanjuti isu perlu keputusan (Menteri / Deputi / Direktur)? Berapa isu yang ingin dilihat? | … | `keputusan_top_n`; alur tindak lanjut di Debottlenecking |
| 5 | Apa kriteria "perlu perhatian" menurut pimpinan? | EWS Merah/Oranye, critical path, lainnya: … | ambang `ews`, `critical_path` |
| 6 | Pengelompokan apa yang dibutuhkan (klaster / K/L / provinsi / pulau)? | … | panel baru bila di luar klaster |
| 7 | Apakah perlu daftar peresmian? Berapa ambang progresnya? | … | `panel.PIM_RESMI`, `laporan_presiden.siap_resmi_persen` |
| 8 | Format penyampaian yang diinginkan | layar / PDF / Word / presentasi | Laporan Presiden (PDF/Word) |
| 9 | Frekuensi pembaruan yang diharapkan | bulanan (cut-off) / lainnya | SOP Pemutakhiran Data |
| 10 | Informasi lain yang belum tersedia | … | panel/indikator baru |

## 4. Hak akses

Halaman dan API memakai izin `ringkasan.lihat`, sama dengan tab dashboard lain. Akses khusus pimpinan tingkat atas
dibahas pada butir 14 notulensi.
