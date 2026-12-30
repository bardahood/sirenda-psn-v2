# Laporan Presiden

Menu **Laporan** menampilkan Laporan Perkembangan PSN untuk Presiden per cut-off. Laporan dapat dipratinjau di layar,
diunduh sebagai PDF (siap kirim), atau Word (.docx, dapat disunting sebelum dikirim). Arsip unduhan lama
(Ringkasan Eksekutif, Excel Profile PSN, Register Risiko, Rekap Pengisian) tetap tersedia di **Arsip & data pendukung**.

Angka dibaca dari snapshot cut-off terbit (sama dengan dashboard) dan mengikuti filter global
(cut-off, klaster, K/L, provinsi, status, dan seterusnya). Aturan pemilihan ada di `config/psn_dashboard.php` bagian `laporan_presiden`.

| Bagian | Isi | Aturan |
|---|---|---|
| Kop | Kepada, dari, posisi data, cakupan filter | Teks `judul`, `kepada`, `dari` di config |
| 1. Pokok-pokok | 6 kalimat ringkas + 4 angka utama (PSN aktif, indikasi pendanaan, realisasi anggaran, PSN kritis) dan status progres | Sama dengan K1/K2/K4 dan P2/P3/P4 dashboard |
| 2. PSN selesai & siap diresmikan | PSN berstatus Kumulatif Selesai dengan target tahun cut-off, lalu PSN belum selesai berprogres fisik ≥ `siap_resmi_persen` | Selesai dulu, lalu indikasi pendanaan terbesar; maks `peresmian_top_n` |
| 3. Isu butuh keputusan | Isu terbuka yang mencantumkan kebutuhan dukungan (bukan "-", "tidak ada") | PSN kritis → jalur kritis → lewat tenggat → indikasi terbesar; maks `keputusan_per_psn_maks` isu per PSN, total `keputusan_top_n` |
| 4. Hambatan lintas K/L | Isu terbuka per kategori (lahan, perizinan, pendanaan, sosial, teknis) dan K/L yang mengalami | Kategori dari kata kunci `pelaksanaan.kategori_isu`; lintas K/L bila ≥ `lintas_kl_min` K/L |
| 5. Status per klaster | 14 klaster resmi: PSN, indikasi, status progres, kritis, isu terbuka | Urut jumlah PSN menurun, nama menaik |
| 6. Sebaran provinsi | Peta gelembung (titik pusat provinsi) + 10 provinsi teratas | PSN multi-provinsi dihitung di setiap provinsi |
| Lampiran | Satu halaman per PSN kritis (K4): identitas, kinerja, isu dan dukungan | Indikasi terbesar dulu; maks `lampiran_maks` PSN, `lampiran_isu_maks` isu |

Unduhan: `/laporan/presiden.pdf` dan `/laporan/presiden.docx` (izin `laporan.lihat`, rute proses berat).
Peta hanya ada pada versi PDF dan layar; versi Word memuat tabel 15 provinsi teratas.
