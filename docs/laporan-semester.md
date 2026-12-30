# Laporan Semester PSN

Memenuhi rancangan konsep §6.5.5 (Informasi Pelaporan), §6.22 (Dashboard → Data → Summary → Report) dan §6.29 (BR-12, *Performance KPI*).

## Akses
Menu **Laporan → tab Laporan Semester** (`/laporan/semester`), izin `laporan.lihat`. Filter global (K/L, provinsi, klaster, dst.) ikut berlaku.

| Unduhan | Rute | Isi |
|---|---|---|
| PDF | `/laporan/semester.pdf?smt=2026-2` | Laporan lengkap + grafik tren |
| Word | `/laporan/semester.docx?smt=2026-2` | Isi sama, dapat disunting (grafik diganti tabel bulanan) |
| Lampiran Excel | `/laporan/semester.xlsx?smt=2026-2` | Satu baris per PSN aktif: status awal/akhir, perubahan, progres, anggaran, risiko, isu |

Parameter `smt` = `TAHUN-1` (Januari–Juni) atau `TAHUN-2` (Juli–Desember). Tanpa `smt`, dipakai semester dari cut-off filter Periode atau cut-off terbit terbaru.

## Aturan periode
- **Posisi akhir**: cut-off terbit terakhir di dalam semester. Bila bukan Juni/Desember, laporan ditandai *semester berjalan, angka sementara*.
- **Pembanding (awal semester)**: cut-off terbit terakhir sebelum semester dimulai (biasanya akhir semester sebelumnya).
- Semua angka dibaca dari `snapshot_psn` sehingga sama dengan dashboard pada cut-off yang sama.

## Isi laporan
1. **Pokok-pokok** – kalimat ringkasan otomatis.
2. **Kinerja utama** – PSN aktif, indikasi pendanaan, progres fisik (K3), deviasi, realisasi anggaran, KP/RO tercapai, % On Track, PSN kritis (K4), kepatuhan pelaporan; awal vs akhir dan penilaian Membaik/Tetap/Memburuk.
3. **Perkembangan bulanan** – rencana vs realisasi fisik, deviasi, realisasi anggaran, PSN kritis, PSN melapor per cut-off dalam semester.
4. **Perubahan status PSN** – jumlah membaik/tetap/memburuk (urutan On Track < Berisiko < Terlambat; Tanpa Data = tidak terbanding), masuk/keluar K4, daftar PSN memburuk, membaik, dan yang berubah status menjadi Selesai.
5. **Kinerja per klaster**.
6. **Isu dan hambatan** – isu baru (tanggal pencatatan dalam semester), isu diselesaikan (tanggal selesai dalam semester), isu masih terbuka, lewat tenggat, tingkat penyelesaian = diselesaikan ÷ (diselesaikan + terbuka), per kategori hambatan.
7. **Profil risiko** – sebaran risiko residual tertinggi per PSN, awal vs akhir.

## Konfigurasi
`config/psn_dashboard.php` → `laporan_semester`: `judul`, `penyusun`, `daftar_top_n` (jumlah PSN per daftar di isi laporan; lampiran Excel memuat semua).

## Kode
`App\Services\LaporanSemesterService`, `App\Support\Dokumen\LaporanSemesterWord`, `App\Support\Dokumen\GrafikGaris`, `App\Exports\LaporanSemesterExport`, tampilan `resources/views/laporan/semester/*`, tab `resources/views/laporan/_tab.blade.php`. Uji: `tests/Feature/LaporanSemesterTest.php`.
