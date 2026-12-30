# Debottlenecking dan Tindak Lanjut Isu

Memenuhi rancangan konsep §6.5.4 (rantai *Issue → Root Cause → Impact → Recommended Action → PIC → Target → Status → Resolution*) dan §6.29 BR-10 (*Issue/action → Resolution rate*).

## Alur pengguna
1. Menu **Risiko & Isu → panel Isu & Debottlenecking**. Klik uraian isu atau tautan "Analisis x/3 · y/z aksi".
2. Halaman **Debottlenecking Isu** (`/isu/{id}`):
   - **Alur Debottlenecking**: 8 langkah dengan tanda ✓ bila terisi dan angka *Kelengkapan debottlenecking n/8*.
   - **Analisis Isu**: isu, kebutuhan dukungan, akar masalah, dampak, rekomendasi, PIC (nama & unit kerja), target, status, penyelesaian. Status *Selesai* wajib berisi uraian penyelesaian; tanggal selesai terisi otomatis.
   - **Aksi Tindak Lanjut**: banyak aksi per isu, masing-masing dengan PIC, target, status (Rencana/Dalam proses/Selesai/Dibatalkan), hasil, dan tautan bukti. Aksi belum selesai yang melewati target ditandai merah.

## KPI (panel Isu & Debottlenecking)
| KPI | Rumus |
|---|---|
| Tingkat penyelesaian isu | isu Selesai ÷ seluruh isu PSN sesuai filter |
| Rata-rata waktu penyelesaian | rata-rata (tanggal selesai − tanggal isu dicatat), hari |
| Isu terbuka teranalisis | isu belum selesai dengan akar masalah, dampak, dan rekomendasi terisi |
| Aksi tindak lanjut | aksi selesai / seluruh aksi; aksi lewat target |

Definisi juga ada di Kamus Indikator (`IS_PENYELESAIAN`, `IS_ANALISIS`, `IS_AKSI`). Kolom **Tindak lanjut** di Matriks Daftar PSN ikut menghitung aksi tindak lanjut.

## Hak akses
- Melihat: izin `risiko.lihat`; Operator K/L hanya isu PSN yang diampu (isu lain 404).
- Mengubah analisis & aksi: izin `risiko.input`; Operator K/L dan Direktorat Sektor hanya PSN yang diampu.
- Bawaan baru: peran **Tim Koordinasi/PMO** mendapat `risiko.input`. Pada instalasi yang sudah berjalan, izin ini ditambahkan otomatis oleh migrasi `2026_12_18_100000_beri_pmo_izin_risiko_input` (`php artisan migrate --force`); bila perlu dapat juga diatur lewat **Pengaturan → Peran & Hak Akses** (seeder tidak menimpa peran yang sudah ada).
- Setiap perubahan tercatat di `audit_log`; perubahan status/PIC/tenggat isu masuk antrean kirim balik ke SIRENDA PEKS3.

## Basis data (aditif)
Migrasi `2026_12_14_100000_add_debottlenecking_to_isu`: kolom `isu.akar_masalah`, `isu.dampak`, `isu.rekomendasi`, `isu.penyelesaian`, dan tabel `isu_tindak_lanjut`.

## Kode
`App\Services\DebottleneckingService`, `App\Http\Controllers\IsuController`, `App\Policies\IsuPolicy`, `App\Models\IsuTindakLanjut`, tampilan `resources/views/risiko/isu.blade.php`. Konfigurasi `config/psn_dashboard.php` → `debottlenecking`. Uji: `tests/Feature/DebottleneckingTest.php`.
