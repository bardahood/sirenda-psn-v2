# Rancangan Aplikasi SIRENDA PSN v2

**Dashboard Monitoring & Evaluasi Proyek Strategis Nasional — Kementerian PPN/Bappenas**

Status dokumen: draf untuk telaah · 8 Oktober 2026

---

## 1. Latar belakang dan tujuan

SIRENDA PSN (sirenda-psn.id) saat ini berjalan di atas basis data `sirendapsn_bappenas` (MariaDB 10.11, 85 tabel + 27 view). Telaah terhadap dump 7 Oktober 2026 menemukan beberapa hambatan struktural untuk membangun dashboard monev:

| Masalah pada basis data lama | Dampak | Penyelesaian di v2 |
|---|---|---|
| Satu tabel `master` (96.958 baris) untuk semua kode referensi, tanpa foreign key | Integritas tidak terjamin; kode tidak dikenal lolos (mis. sumber dana `F`, unit `#N/A`) | Tabel `ref_*` per domain + FK |
| Target/realisasi disimpan melebar (`target_2026` … `target_2030`, `target_persen_1` … `_12`) | Tidak dapat diagregasi lintas periode, tidak dapat di-snapshot | Tabel memanjang per periode (`kegiatan_target`, `indikator_target`, dst.) |
| Kolom campur format (`psn.pendanaan` berisi JSON dan kode tunggal) | Agregasi P6 tidak andal | `psn_sumber_dana` ternormalisasi |
| Risiko hanya label (Rendah…Sangat Tinggi); aktual hanya di `monev_risiko` | Heatmap 5×5 dan skor 1–25 tidak mungkin | Kolom kemungkinan × dampak untuk awal, harapan, aktual |
| Riwayat berupa salinan baris di 30+ tabel `*_log`, plus salinan `_1`, `_2`, `_oke` | Sulit ditelusuri, duplikasi | Satu `audit_log` (nilai lama/baru JSON) |
| Tidak ada cut-off, snapshot, atau alur verifikasi | Tidak ada pembanding "vs cut-off sebelumnya", tren bulanan, maupun indikator kualitas data | `periode_cutoff`, `pengisian_psn`, `snapshot_*` |
| `created_by` berupa teks username/email | Audit dan RBAC tidak dapat dikaitkan ke pengguna | FK ke `users` |
| Encoding rusak (U+FFFD menggantikan NBSP) | Teks tampil dengan karakter aneh | Dibersihkan saat ETL |

Tujuan v2: **basis data terpadu yang ternormalisasi** sebagai fondasi dashboard monev, dengan **ETL berulang** dari sistem lama selama masa transisi.

## 2. Arsitektur

```
┌──────────────────────┐   legacy:import   ┌──────────────────────────────────────────┐
│ sirendapsn_bappenas  │ ────────────────▶ │ sirenda_psn_v2 (MySQL 8)                 │
│ (lama, read-only)    │   (ETL berulang)  │  ref_* · psn_* · kegiatan · risiko · ... │
└──────────────────────┘                   │  periode_cutoff · snapshot_* · audit_log │
                                           └──────────────┬───────────────────────────┘
                                                          │ SQL view + snapshot
                                           ┌──────────────▼───────────────────────────┐
                                           │ Service (StatusResolver, ScoringService, │
                                           │ SnapshotService, DashboardService, ...)  │
                                           └──────────────┬───────────────────────────┘
                                                          │ JSON {data, meta:{cutoff, filter}}
                                           ┌──────────────▼───────────────────────────┐
                                           │ /api/v1/*  ──▶ Blade + Alpine + ECharts  │
                                           │                 + Leaflet                │
                                           └──────────────────────────────────────────┘
```

| Lapisan | Pilihan | Catatan |
|---|---|---|
| Backend | Laravel 11, PHP 8.2+ | Repo ini |
| Basis data | MySQL 8 (diuji juga di MariaDB 10.11) | InnoDB, utf8mb4 |
| Otorisasi | spatie/laravel-permission 6 + Policy + global scope | Lihat §7 |
| UI | Blade + Alpine.js + Tailwind 3 (Livewire untuk form kompleks) | Font Plus Jakarta Sans, token warna navy `#0E2747`, aksen `#1F6FD1` |
| Grafik / peta | Apache ECharts / Leaflet + GeoJSON provinsi | `ref_wilayah.hc_key` disimpan untuk kompatibilitas peta lama |
| Ekspor | maatwebsite/excel (Excel), barryvdh/laravel-dompdf (PDF) | Fase 4 |
| Cache | Cache Laravel per kunci `cutoff+filter`; dibatalkan saat snapshot terbit | TTL di `config/psn_dashboard.php` |

## 3. Peta modul dan rute

| Rilis | Rute | Halaman | Sumber data utama |
|---|---|---|---|
| v1 | `/dashboard` | Ringkasan Eksekutif | `snapshot_psn`, `snapshot_kegiatan` |
| v1 | `/proyek` | Profile PSN | `v_psn_ringkas` (+ snapshot untuk status) |
| v1 | `/proyek/{id}` | Detail Proyek, 8 tab | Tabel inti |
| v1 | `/perencanaan` | Penilaian Usulan PSN | `usulan_psn`, `penilaian`, `penilaian_skor`, `ref_kriteria` |
| v2 (tersedia Fase 6) | `/risiko` | Risiko, Isu & Regulasi | `risiko`, `risiko_pemantauan`, `snapshot_risiko`, `isu`, `regulasi` |
| v1 | `/peta` | Peta Sebaran | `psn_lokasi` + `ref_wilayah` |
| v1 | `/kualitas-data` | Kualitas Data | `pengisian_psn`, `snapshot_kelengkapan` |
| v2 (tersedia Fase 7) | `/laporan` | Laporan | Snapshot per cut-off |
| — (Fase 7) | `/pengisian` | Pengisian & Verifikasi | `kegiatan_target` (BULANAN), `risiko_pemantauan`, `isu`, `pengisian_psn(_riwayat)` |
| — (tersedia Fase 6) | `/pengaturan/*`, `/kamus-indikator` | Master data, pengguna & peran, kamus indikator, cut-off | `ref_*`, `users`, `periode_cutoff` |

Tab Detail Proyek dipetakan ke tabel sebagai berikut:

| Tab | Tabel |
|---|---|
| Profil | `psn`, `psn_kelembagaan`, `psn_lokasi`, `psn_sumber_dana`, `psn_unit_pengampu`, `psn_profil_item`, `psn_sdgs` |
| Perencanaan | `indikator(_target)`, `penerima_manfaat(_target)`, `trisula(_target)`, `psn_target_tahunan`, hasil penilaian bila berasal dari usulan |
| KP/RO | `kegiatan` (hierarki `parent_id`, `is_critical_path`) |
| Progres & Anggaran | `kegiatan_target`, `snapshot_kegiatan` (kurva S) |
| Risiko & Isu | `risiko`, `risiko_pemantauan`, `risiko_perlakuan`, `isu` |
| Regulasi | `regulasi`, `regulasi_target_tahun` |
| Stakeholder | `psn_stakeholder` (level 1–4) |
| Dokumen, Lapangan & Riwayat | `psn_dokumen`, `kunjungan_lapangan`, `audit_log` (`psn_id`) |

## 4. Model data

Skema lengkap: `database/migrations/` (sumber kebenaran), DDL hasil: `docs/skema/sirenda_psn_v2.sql`, kamus kolom: `docs/kamus-data.md`.

### 4.1 Kelompok tabel

| Kelompok | Tabel |
|---|---|
| Referensi (12) | `ref_wilayah`, `ref_klaster`, `ref_sub_klaster`, `ref_klaster_pkpn`, `ref_program`, `ref_status_psn`, `ref_sumber_dana`, `ref_unit_kerja`, `ref_instansi`, `ref_penanggung_jawab`, `ref_kode`, `ref_kriteria` |
| Profil PSN (13) | `psn`, `psn_kelembagaan`, `psn_unit_pengampu`, `psn_lokasi`, `psn_sumber_dana`, `psn_sdgs`, `psn_profil_item`, `psn_target_tahunan`, `psn_dukungan`, `psn_fasilitas`, `psn_evaluasi_status`, `psn_dokumen`, `psn_stakeholder` |
| Kinerja & KP/RO (8) | `indikator`, `indikator_target`, `penerima_manfaat`, `penerima_manfaat_target`, `trisula`, `trisula_target`, `kegiatan`, `kegiatan_target` |
| Risiko, regulasi, isu (7) | `risiko`, `risiko_tahun_perlakuan`, `risiko_perlakuan`, `risiko_pemantauan`, `regulasi`, `regulasi_target_tahun`, `isu` |
| Monev & penilaian (12) | `monev` + 7 tabel anak, `usulan_psn`, `usulan_lokasi`, `penilaian`, `penilaian_skor` |
| Tata kelola & snapshot (9) | `periode_cutoff`, `pengisian_psn`, `pengisian_psn_riwayat`, `audit_log`, `login_log`, `snapshot_psn`, `snapshot_kegiatan`, `snapshot_risiko`, `snapshot_kelengkapan` |
| Pengguna & peran | `users` (+ `unit_kerja_id`), tabel spatie |
| View | `v_psn_ringkas`, `v_kegiatan_progres` |

### 4.2 Relasi inti

```mermaid
erDiagram
    ref_klaster ||--o{ psn : klaster_id
    ref_status_psn ||--o{ psn : status_psn_id
    psn ||--o{ psn_lokasi : ""
    ref_wilayah ||--o{ psn_lokasi : provinsi_kode
    psn ||--o{ psn_sumber_dana : ""
    ref_sumber_dana ||--o{ psn_sumber_dana : ""
    psn ||--o{ psn_unit_pengampu : ""
    ref_unit_kerja ||--o{ psn_unit_pengampu : ""
    ref_unit_kerja ||--o{ users : "cakupan akses"
    psn ||--o{ psn_kelembagaan : ""
    psn ||--o{ psn_profil_item : "bagian TYIT"
    psn ||--o{ kegiatan : "KP/RO"
    kegiatan ||--o{ kegiatan : "parent_id (critical path)"
    kegiatan ||--o{ kegiatan_target : "per periode"
    psn ||--o{ risiko : ""
    risiko ||--o{ risiko_pemantauan : "aktual per periode"
    psn ||--o{ regulasi : ""
    psn ||--o{ isu : ""
    psn ||--o{ indikator : ""
    psn ||--o{ trisula : ""
    psn ||--o{ monev : ""
    usulan_psn ||--o{ penilaian : ""
    penilaian ||--o{ penilaian_skor : ""
    ref_kriteria ||--o{ penilaian_skor : ""
    periode_cutoff ||--o{ pengisian_psn : ""
    periode_cutoff ||--o{ snapshot_psn : ""
    periode_cutoff ||--o{ snapshot_kegiatan : ""
    periode_cutoff ||--o{ snapshot_risiko : ""
    psn ||--o{ snapshot_psn : ""
```

### 4.3 Konvensi

- PK `BIGINT UNSIGNED` auto-increment, kecuali `ref_wilayah.kode` (kode Kemendagri).
- Baris hasil impor menyimpan asal: `legacy_id` (id lama) atau `legacy_ref` (`tabel:id` bila sumbernya lebih dari satu tabel).
- Data inti memakai kolom jejak `created_by/updated_by/deleted_by` (FK `users`) + soft delete (macro `Blueprint::jejak()`).
- Nilai uang dalam **Rupiah penuh** (`DECIMAL(24,2)`). Persentase capaian **tidak disimpan**; dihitung dari target dan realisasi.
- Periode: `periode` = `TAHUNAN|TRIWULAN|BULANAN`, `periode_ke` = 0 / 1–4 / 1–12.
- Kode enum disimpan sebagai `VARCHAR` dengan komentar kolom (tanpa `ENUM` MySQL) agar mudah diubah lewat migrasi aditif.

### 4.4 Pemetaan tabel lama → baru

| Lama | Baru | Transformasi |
|---|---|---|
| `master` (24 tipe) | `ref_*`, `ref_kode` | Dipecah per domain; `peta.hc-key` → `ref_wilayah.hc_key` |
| `pertanyaan` | `ref_kriteria` | Dikodekan KU1–3, KP1–6, KK1–5; kondisional pengusul/infrastruktur ditandai |
| `psn` | `psn` + `psn_kelembagaan` + `psn_sumber_dana` | Kolom pengusul/PJ (kode PJWB) dan pelaksana/pengelola/kontraktor/supervisi (teks) → baris per peran; `psn.status` (SKIF) → `ketersediaan_info_id` |
| `psn_penanggung_jawab`, `unit_pengampu`, `lokasi_psn`, `psn_pendanaan`, `psn_sdgs` | `psn_kelembagaan`, `psn_unit_pengampu`, `psn_lokasi`, `psn_sumber_dana`, `psn_sdgs` | FK + validasi kode |
| `psn_item` | `psn_profil_item` | `jenis` → `bagian_id` (TYIT) |
| `psn_kebutuhan` | `isu` (jenis A), `psn_evaluasi_status` (jenis B) | Isu ditambah PIC, tenggat, status |
| `psn_kegiatan`, `psn_kegiatan_cp` | `kegiatan` | CP menjadi anak (`parent_id`), `is_critical_path = true` |
| `psn_kegiatan` kolom per tahun, `psn_kegiatan_detil(_cp)` kolom per bulan | `kegiatan_target` | Melebar → memanjang |
| `psn_indikator`, `psn_penerima`, `psn_trisula`, `psn_trisula_triwulan` | `indikator(_target)`, `penerima_manfaat(_target)`, `trisula(_target)` | Melebar → memanjang |
| `psn_risiko`, `psn_pj_perlakuan` | `risiko`, `risiko_tahun_perlakuan`, `risiko_perlakuan`, `risiko_pemantauan` | `cek_YYYY` → baris tahun; residual → pemantauan |
| `psn_regulasi` | `regulasi`, `regulasi_target_tahun` | Tahap pipeline default `IDENTIFIKASI` |
| `monev_*` | `monev` + 7 anak | 1:1 |
| `psn_2027` | `usulan_psn`, `usulan_lokasi` | Usulan RKP 2027 |
| `*_log` (30+), `user_logs` | `audit_log`, `login_log` | Salinan baris → nilai lama/baru |
| `users` | `users` + peran spatie | Hash kata sandi **tidak** dibawa; semua pengguna wajib reset |
| `psn_1`, `psn_2`, `psn_oke`, `*_1`, `*_2`, `v_*` rusak | — | Tidak diimpor (salinan kerja/cadangan) |

## 5. Alur data

1. **Input dan pemutakhiran.** Operator K/L dan Direktorat mengisi profil, KP/RO, risiko, dan sebagainya. Setiap perubahan dicatat di `audit_log` oleh observer.
2. **Pengajuan dan verifikasi per cut-off.** Status di `pengisian_psn` berjalan `DRAFT → DIAJUKAN → DIVERIFIKASI` (atau `DIKEMBALIKAN`). Setiap transisi dicatat di `pengisian_psn_riwayat` dan `audit_log`.
3. **Penerbitan cut-off.** `php artisan psn:snapshot 2026-09` (bisa dijadwalkan) membekukan nilai ke `snapshot_*`, menandai `periode_cutoff.status = TERBIT`, lalu membatalkan cache dashboard.
4. **Dashboard** membaca snapshot untuk angka per cut-off dan pembanding, serta view untuk data terkini (profile PSN, detail).
5. **ETL masa transisi.** Selama aplikasi lama masih dipakai untuk input, `php artisan legacy:import --fresh` dijalankan sebelum setiap cut-off. ETL dihentikan setelah input dipindahkan ke v2.

## 6. Aturan bisnis (semua ambang di `config/psn_dashboard.php`)

| Aturan | Rumus | Kunci config |
|---|---|---|
| Status progres | deviasi = realisasi − rencana (pp). On Track > −5; Berisiko −5 s.d. −20; Terlambat < −20; Tanpa data jika pembaruan > 35 hari dari cut-off | `status_progres.*` |
| Level risiko | skor = kemungkinan × dampak. Rendah 1–4, Sedang 5–9, Tinggi 10–16, Sangat Tinggi 17–25. Data lama berbasis label dipetakan ke skor representatif. | `risiko.*` |
| K3 | tertimbang investasi atau rata-rata sederhana | `k3_metode` |
| K4 | Terlambat ATAU risiko residual ≥ Tinggi | `risiko.kritis_min_level` |
| Tahapan | STAT 5→Perencanaan, 4→Transaksi, 3→Konstruksi, 1/2→Operasi; 6 = tidak aktif | `tahap` |
| P6 skema dana | DANA → APBN/APBD/KPBU/Lainnya | `skema_dana` |
| Penilaian usulan | Gate KU1–KU3 (satu "Tidak" → DITOLAK, tanpa pengecualian); skor komponen = Σskor ÷ (3 × n) × 100; nilai akhir = 0,35·P + 0,35·K + 0,15·L + 0,15·T | `penilaian.*` |
| Kelengkapan | field wajib terisi ÷ field wajib × 100, per bagian | `field_wajib.*` |
| Investasi anomali | di luar Rp1 juta – Rp2.000 T ditandai dan dikecualikan dari K2 | `investasi.*` |

Service: `StatusResolver` dan `SnapshotService` (termasuk perhitungan kelengkapan) sudah tersedia. `ScoringService` (Fase 4) dan `DashboardService` (Fase 2) menyusul. Setiap batas ambang diuji di `tests/Unit/StatusResolverTest.php`. Cache dashboard memakai `App\Support\DashboardCache` (versi dinaikkan saat snapshot terbit).

## 7. Hak akses

| Peran | Ringkasan | Profile PSN | Detail | Perencanaan | Risiko | Kualitas | Pengaturan |
|---|---|---|---|---|---|---|---|
| Super Admin | K | K | K | K | K | K | K |
| Pimpinan | L | L | L | L | L | L | – |
| Tim Koordinasi/PMO | L | L | L | K | L | L | – |
| Direktorat Sektor | L | L | V¹ | V¹ | I¹ | L | – |
| Operator K/L | L¹ | L¹ | I¹ | I¹ | I¹ | L¹ | – |

L = lihat, I = input, V = verifikasi, K = kelola penuh. ¹ = terbatas pada sektor/proyek sendiri.

- Izin `modul.aksi` bersifat kumulatif (kelola ⊃ verifikasi ⊃ input ⊃ lihat); lihat `PeranSeeder`.
- Implementasi: `App\Models\Scopes\CakupanAksesScope` (trait `DalamCakupanPsn`) untuk lihat¹ dan `App\Policies\PsnPolicy` untuk input¹/verifikasi¹. Daftar peran terbatas ada di `psn_dashboard.rbac`. Audit otomatis lewat trait `Auditable` (`App\Observers\AuditObserver`), dan kolom jejak terisi otomatis lewat `HasJejak`.
- Tanda ¹ ditegakkan oleh **global scope** pada model PSN dan turunannya: `psn_id IN (SELECT psn_id FROM psn_unit_pengampu WHERE unit_kerja_id = users.unit_kerja_id)`. Untuk Operator K/L, kecocokan juga dicari lewat `psn_kelembagaan`.
- Pemetaan pengguna lama: `administrator` → Super Admin, `monev` → Tim Koordinasi/PMO, `user` (akses = kode direktorat) → Direktorat Sektor, `kementerian` (akses = kode unit K/L) → Operator K/L. `users.akses` lama menjadi `unit_kerja_id`. Peran **Pimpinan** tidak ada di sistem lama sehingga ditetapkan manual.

## 8. API (semua menerima filter global yang sama dan mengembalikan `{ data, meta: { cutoff, filter } }`)

| Endpoint | Sumber | Cache |
|---|---|---|
| `GET /api/v1/dashboard/kpi` | `snapshot_psn` (cut-off aktif dan sebelumnya) | per cut-off + filter |
| `GET /api/v1/dashboard/distribusi?dim=klaster\|direktorat\|provinsi\|dana` | `snapshot_psn` | per cut-off + filter |
| `GET /api/v1/dashboard/progres` | `snapshot_psn`, `snapshot_kegiatan` | per cut-off + filter |
| `GET /api/v1/dashboard/tren` | `snapshot_psn` Jan–Des | per cut-off + filter |
| `GET /api/v1/dashboard/ro-kritis?limit=10` | `snapshot_kegiatan` | per cut-off + filter |
| `GET /api/v1/proyek` | `v_psn_ringkas` + `snapshot_psn` | 5 menit |
| `GET /api/v1/proyek/{id}` | tabel inti | tanpa cache |
| `GET /api/v1/usulan/{id}/skor` | `penilaian`, `penilaian_skor` | tanpa cache |
| `GET /api/v1/kualitas-data` | `pengisian_psn`, `snapshot_kelengkapan` | harian |

Parameter filter: `periode=2026-09`, `prov=31,32`, `klaster=3,7`, `dit=12`, `status=terlambat`, `kat=psn|pkpn`, `dana=kpbu`.

### 8.1 Implementasi Fase 2

- Endpoint ada di `routes/web.php` (prefix `/api/v1`, sesi web satu origin, middleware `auth` + `akun.aktif` + `can:ringkasan.lihat`). Tambahan: `GET /api/v1/dashboard/{tahapan,status-data,trisula,timeline-dp,aktivitas}`, `GET /api/v1/filter-opsi`, dan `GET /api/v1/kamus-indikator`.
- `App\Support\Dashboard\FilterGlobal` mem-parsing dan memvalidasi filter (422 bila tidak valid). Periode yang belum terbit menghasilkan 404.
- `App\Services\DashboardService` membaca `snapshot_psn` lewat model ber-scope cakupan, lalu memfilter dan mengagregasi di PHP. Kolom JSON multi-nilai (provinsi, unit, sumber dana) diperlakukan seragam di MySQL dan MariaDB. Kunci cache memuat cut-off, filter, dan **cakupan pengguna**, sehingga angka tidak bocor antar-unit.
- Kinerja pada data riil (380 PSN): seluruh 13 panel dihitung dalam 271 ms tanpa cache dan 10 ms dengan cache.
- Frontend: Blade + Alpine (`resources/js/filter.js` untuk store filter global yang tersinkron ke URL, `resources/js/dashboard/*`). ECharts dimuat terpisah (code-split, 175 kB gzip) hanya di halaman bergrafik. Font Plus Jakarta Sans di-host sendiri (tanpa CDN).
- Filter silang: klik batang klaster, provinsi, atau sumber dana, atau chip status, menambah filter global. Klik kartu KPI membuka `/proyek?{filter}` (K4 menambah `kritis=1`). Tombol Reset menghapus semua filter.
- Peta choropleth P7 sementara digantikan grafik batang 12 provinsi teratas (menunggu GeoJSON, Q-12).
- Login memakai nama pengguna atau email, dibatasi 5 percobaan per menit per akun+IP, dan dicatat di `login_log`. Sesi habis setelah 30 menit tanpa aktivitas (`SESSION_LIFETIME=30`). Akun nonaktif langsung dikeluarkan. Akun hasil impor wajib mengganti kata sandi (minimal 12 karakter, huruf besar, huruf kecil, dan angka).

### 8.2 Implementasi Fase 3

- **Profile PSN** (`/proyek`, `GET /api/v1/proyek`) dibaca dari `snapshot_psn` cut-off yang sama dengan dashboard. Akibatnya, jumlah baris untuk setiap kombinasi filter **identik dengan K1**. Hal ini diuji untuk 10 kombinasi filter. Filter JSON multi-nilai di SQL memakai `JSON_CONTAINS` (`FilterGlobal::terapkanSql`), padanan `FilterGlobal::cocok`.
  - Opsi tabel di luar filter global: `q` (nama/kode), `urut` (`nama|kode|klaster|investasi|progres|deviasi|status|kelengkapan|risiko`), `arah`, `kritis=1` (drill-down K4), `tahap`, `nonaktif=1`, `per_halaman` (10–100), `page`. `format=csv` mengunduh semua baris terfilter.
  - Kinerja: 18 ms per halaman tabel.
- **Detail Proyek** (`/proyek/{id}`, `GET /api/v1/proyek/{id}`) dirender di server dan tidak di-cache (37 ms).
  - Tab yang tersedia: Profil, KP/RO (hierarki + critical path), Progres & Anggaran (kurva S dari snapshot terbit dengan penanda merah bila Terlambat, ringkasan deviasi, tabel RO + tautan bukti, isu terbuka dengan penanda lewat tenggat, jejak audit), serta Dokumen & Riwayat (riwayat 100 perubahan dengan nilai lama/baru).
  - Tab Perencanaan (target tahunan, indikator kinerja, penerima manfaat, kontribusi Trisula dengan target/realisasi 2026–2029, SDGs, dukungan, fasilitas kemudahan diterima, asal usulan PSI & penilaiannya, status evaluasi), Risiko & Isu (ringkasan per level residual/aktual, register risiko inheren → residual → aktual dengan perlakuan & tahun perlakuan, entri identik digabung; isu dengan tenggat, jalur kritis, tindak lanjut), Regulasi (pipeline 4 tahap, justifikasi, PJ, target tahun, penetapan), dan Stakeholder (pemetaan stakeholder jenis A & kerangka kelembagaan jenis B per kategori; kode INST diterjemahkan ke nama K/L, kode wilayah ke pemerintah daerah) tersedia sejak 17 Nov 2026.
  - Impor: uraian risiko & nama regulasi berupa penanda "Belum ada"/"Tidak ada…"/"Test" dilewati dan dicatat di laporan ETL (`legacy.penanda_kosong`); sebelumnya 21 risiko "Belum ada" berlevel Tinggi ikut menaikkan K4.
  - PSN di luar cakupan Operator K/L menghasilkan 404. Breadcrumb dan tombol Kembali mempertahankan filter serta opsi tabel portofolio.
- **Kualitas Data** (`/kualitas-data`, `GET /api/v1/kualitas-data`):
  - KPI dengan pembanding cut-off sebelumnya;
  - kelengkapan per sektor (klik untuk filter direktorat);
  - heatmap sektor × 18 bagian profil (Gambaran Umum, 12 item `TYIT`, 5 data relasi);
  - 50 PSN dengan kelengkapan terendah beserta field kosongnya;
  - log aktivitas.

  Hasil di-cache harian dan dibatalkan saat snapshot terbit. Waktu hitung 285 ms tanpa cache. Snapshot kelengkapan kini disimpan per bagian (`gambaran_umum`, `item:{TYIT}`, `relasi:{tabel}`).
- **"Sektor" sementara = direktorat pengampu** (`ref_unit_kerja.jenis = DIREKTORAT`) sampai Q-06 diputuskan.
- **ETL riwayat**: perubahan (UPDATE) dari tabel `*_log` kini hanya menyimpan kolom yang benar-benar berubah. Simpan-ulang tanpa perubahan tidak dicatat. Stempel waktu tidak lagi dikarang: `audit_log.created_at` boleh null untuk riwayat lama tanpa waktu.

### 8.3 Implementasi Fase 4

- **`App\Services\ScoringService`** (10 uji unit, termasuk gate override):
  - Gate KU1–KU3 bersifat mutlak: satu "Tidak" langsung menjadi DITOLAK, bahkan bila sub-kriteria lain belum diisi atau nilai akhirnya 100.
  - Skor komponen = Σ skor ÷ (3 × n) × 100, dengan n = sub-kriteria yang **berlaku**. KP4–KP6 bergantung pada jenis pengusul; KK3–KK4 hanya berlaku untuk usulan infrastruktur. Skor komponen hanya dihitung bila semua sub-kriteria yang berlaku sudah dinilai. Tidak ada redistribusi bobot.
  - Nilai akhir = 0,35·P + 0,35·K + 0,15·L + 0,15·T.
  - Rekomendasi: `DIREKOMENDASIKAN | DIPERTIMBANGKAN | TIDAK_DIREKOMENDASIKAN | DITOLAK | BELUM_LENGKAP | AMBANG_BELUM_DITETAPKAN`. Ambang masih `null` (Q-11).
  - Hasil disimpan sebagai cache di tabel `penilaian`; sumber kebenaran tetap `penilaian_skor`.
- **Halaman `/perencanaan`**:
  - daftar usulan dengan filter K/L, klaster, tahun, status, dan rekomendasi, diurutkan berdasarkan nilai akhir;
  - formulir usulan baru;
  - layar penilaian sesuai wireframe: gate (banner merah DITOLAK), 4 kartu komponen, gauge nilai akhir dan rekomendasi, formulir sub-kriteria (skor dan temuan), peta usulan vs PSN eksisting, serta perbandingan antar-usulan.
  - Alur status: DRAFT → FINAL (verifikasi), dan FINAL → DRAFT (kelola). Setiap perubahan tercatat di audit (`VERIFY`, `RETURN`, dan perubahan skor).
  - `GET /api/v1/usulan/{id}/skor`.
- **Hak akses Perencanaan** (`UsulanPsnPolicy`):
  - Pimpinan: lihat.
  - PMO: kelola.
  - Direktorat Sektor: verifikasi¹.
  - Operator K/L: input¹ (usulan baru otomatis diberi unit pengguna).
  - Tanda ¹ = `usulan_psn.unit_kerja_id` (kolom baru, aditif) sama dengan unit pengguna. Pembatasan lihat bagi Operator diterapkan di level query.
- **Butir sementara Lokasi (KL1) dan Trisula (KT1)**: satu butir per komponen sampai sub-kriteria resmi ditetapkan (Q-10). Butir ini dapat diganti lewat `ref_kriteria`.
- **Ekspor**:
  - PDF Ringkasan Eksekutif (`/laporan/ringkasan.pdf?{filter}`, dompdf; angka sama dengan dashboard);
  - Excel profile PSN (`/api/v1/proyek?format=xlsx`, Laravel Excel);
  - CSV profile PSN;
  - PNG/CSV per panel.
- **Peta** (`/peta`, `GET /api/v1/peta`): Leaflet dibundel dan dimuat terpisah. Sementara memakai lingkaran proporsional di titik tengah 38 provinsi (`ref_wilayah.lat/lng`). Klik provinsi menambah filter global.
  - Bila berkas `public/geo/provinsi.geojson` (properti `kode` = kode provinsi) tersedia, peta **otomatis menjadi choropleth** (Q-12).
  - Tile peta diatur lewat `PETA_TILE_URL`. Kosongkan untuk jaringan intranet tanpa akses internet, atau isi dengan server tile internal.
- **Halaman `/risiko`**: placeholder rilis v2 (diganti pada Fase 6).

### 8.4 Implementasi Fase 6

- **Pengaturan** (`/pengaturan/*`, izin `pengaturan.kelola` = Super Admin):
  - *Pengguna & Peran*: daftar (cari, filter peran/aktif), tambah, ubah, nonaktifkan, reset kata sandi. Kata sandi sementara dibangkitkan acak dan wajib diganti saat login. Peran terbatas (Operator K/L, Direktorat Sektor) wajib memiliki unit kerja. Super Admin tidak dapat menonaktifkan/mencabut peran akunnya sendiri. Perubahan pengguna dan peran tercatat di `audit_log` (hash kata sandi dan token tidak pernah dicatat).
  - *Cut-off & Snapshot*: bangun snapshot DRAFT, terbitkan, atau bangun ulang (setara `psn:snapshot`); daftar periode beserta jumlah PSN dan status pengisian. Penerbitan tercatat `PUBLISH` dan membatalkan cache dashboard.
  - *Master Data*: ubah nama/urutan/status klaster, sub klaster (sektor), dan unit kerja beserta jenisnya. Perubahan tercatat di audit dan membatalkan cache opsi filter global. Tidak ada hapus (hanya nonaktif) agar relasi data lama aman.
- **Kamus Indikator** (`/kamus-indikator`): untuk semua pengguna yang login, isi dari `KamusIndikator` (sumber yang sama dengan tooltip ⓘ).
- **Halaman `/risiko`** (`RisikoService`, `GET /api/v1/risiko/{ringkasan,register,isu}`):
  - Matriks 5×5 kemungkinan × dampak untuk risiko **harapan** dan **aktual** (pemantauan terakhir ≤ tanggal cut-off), dibaca dari `snapshot_risiko`. Zona warna mengikuti level (1–4/5–9/10–16/17–25) dan level selalu tertulis (tooltip dan tombol per level).
  - Risiko data lama yang hanya berlabel level (tanpa skala 1–5) **tidak ditempatkan** di matriks (tidak dikarang); jumlahnya ditampilkan sebagai "tanpa skala" dan tetap dihitung per level serta tampil di register.
  - Klik sel atau tombol level → memfilter register. Register diurutkan dari skor residual tertinggi (aktual bila sudah dipantau; selain itu harapan; label lama dikonversi lewat `risiko.skor_dari_label`).
  - Isu & debottlenecking terbuka: lewat tenggat di atas (ditandai badge "Lewat tenggat"), lalu tenggat terdekat; opsi hanya lewat tenggat.
  - Pipeline regulasi per tahap (Identifikasi → Penyusunan → Harmonisasi → Ditetapkan).
  - Isu dan regulasi membaca data terkini (tidak di-snapshot) untuk PSN yang lolos filter global; cakupan Operator/Direktorat tetap diterapkan di query.
- Perbaikan: paginasi master unit kerja (kolom agregat pada `paginate`).

### 8.5 Implementasi Fase 7

- **Pengisian & Verifikasi** (`/pengisian`, izin `detail.input`; `PengisianService`, `PengisianController`):
  - Periode = cut-off bulanan (`periode_cutoff`, dibuat DRAFT saat pertama dibuka; bulan mendatang ditolak). Batas pengisian = `periode_cutoff.batas_pengisian` atau tanggal cut-off + `pengisian.batas_hari_setelah_cutoff` hari.
  - Daftar PSN aktif dalam cakupan pengguna, urutan "perlu tindakan" (Dikembalikan, Diajukan, Draf, Belum diisi, Diverifikasi), rekap per status. Peran terbatas default "Hanya PSN unit saya".
  - Formulir per PSN: (A) progres fisik kumulatif rencana/realisasi (%), realisasi anggaran bulan ini (Rp), permasalahan, dan bukti dukung (PDF/JPG/PNG, disk `public`, folder `bukti/{psn_id}`) per KP/RO bertarget tahun berjalan → baris `kegiatan_target` BULANAN `periode_ke` = bulan; `dilaporkan_at` hanya bergeser bila realisasi berubah. (B) pemantauan risiko aktual (kemungkinan × dampak 1–5, level dihitung `StatusResolver`, status perlakuan, catatan) → `risiko_pemantauan` bertanggal cut-off, sumber PELAPORAN; tambah risiko baru. (C) isu: PIC, tenggat, status, tindak lanjut; tambah isu baru. Bagian B–C memerlukan `risiko.input`.
  - Alur status: (Belum) → DRAF → DIAJUKAN → DIVERIFIKASI | DIKEMBALIKAN (catatan wajib) → DIAJUKAN … Pengajuan ditolak bila ada KP/RO bertarget tanpa realisasi % periode ini (`pengisian.wajib_realisasi_semua_ro`). Setelah diajukan, isian terkunci; setelah periode diterbitkan, semua terkunci (409).
  - Hak: isi = `PsnPolicy::update` (`detail.input` + cakupan unit I¹); verifikasi = `PsnPolicy::verifikasi` (`detail.verifikasi` + cakupan V¹). Operator tidak dapat mengakses PSN unit lain (404, scope query).
  - Jejak: setiap baris data tercatat oleh `AuditObserver` (cast desimal mencegah perubahan semu); transisi status tercatat `SUBMIT`/`VERIFY`/`RETURN` di `audit_log` dan `pengisian_psn_riwayat`.
  - Snapshot membaca isian: progres memilih baris BULANAN terakhir s.d. cut-off (aturan lama); **realisasi anggaran** kini memakai Σ baris BULANAN yang dilaporkan bila ada, jika tidak nilai TAHUNAN/TRIWULAN lama (kamus P3 diperbarui). Uji akurasi tetap 0 selisih.
  - Snapshot tetap memakai isian apa pun statusnya (belum hanya yang terverifikasi) — lihat Q-15.
- **Laporan** (`/laporan`, izin `laporan.lihat`): arsip per cut-off terbit dengan PDF Ringkasan Eksekutif, Excel Profile PSN, Excel Register Risiko (`/laporan/risiko.xlsx`, urutan identik register /risiko), dan Excel Rekap Pengisian & Verifikasi (`/laporan/pengisian.xlsx`, termasuk ketepatan waktu terhadap batas pengisian).
- **Content-Security-Policy** dipasang; atribut `on*` diganti Alpine. Lihat `docs/kinerja-keamanan.md`.
- Perbaikan: kedipan tata letak sebelum Alpine aktif (lebar sidebar default statis); `PengisianPsn` tidak lagi memakai `HasJejak` (tabel tanpa kolom `created_by`).

### 8.6 Penyesuaian tampilan dashboard (mengikuti rancangan visual)

- Layout: sidebar biru tua dengan logo instansi (berkas `public/img/logo.svg|png` bila ada), menu aktif berlatar aksen, tagline; header berisi judul + subjudul, filter global bergaya kotak (Periode Data, Provinsi, Sektor = klaster/direktorat, Status Proyek, Dana & Kategori) dan menu pengguna (ganti kata sandi, keluar). Di bawah 1760 px filter turun ke baris kedua.
- Dashboard: kartu KPI berikon + delta + sparkline per cut-off; Distribusi per Klaster; Kontribusi Trisula (cincin = PSN berindikator, metodologi belum ditetapkan); Peta ringkas per provinsi + label pulau (tanpa basemap; choropleth tetap di `/peta` setelah GeoJSON tersedia); Progres Fisik & Keuangan (termasuk PSN DP on track); Sebaran per Direktorat (5 teratas); Komposisi Sumber Pendanaan (donat kelompok saling lepas, Σ = K2); RO Critical Path; Tren progres bulanan; Tahapan; Timeline PSN DP menuju 2029; Aktivitas terbaru.
- Penyimpangan sadar dari gambar contoh: (1) batang klaster & direktorat memakai satu warna aksen (satu seri, aturan CLAUDE.md), bukan warna berbeda per baris; (2) "Tren Realisasi Anggaran" diganti tren progres fisik karena target anggaran bulanan tidak tersedia; (3) cincin Trisula menampilkan cakupan indikator, bukan capaian, karena metodologi belum ditetapkan (P8); (4) peta tanpa garis pulau karena GeoJSON belum ditetapkan (Q-12).
- Palet donat komposisi dana divalidasi (lolos uji CVD & normal-vision); warna kartu KPI: K1 biru, K2 hijau, K3 oranye, K4 merah.

### 8.7 Topbar & dashboard satu layar

- Navigasi dipindah dari sidebar ke **topbar** (logo, menu berlabel pendek, menu pengguna); di bawah 1280 px menu dibuka lewat tombol ☰. Di bawahnya **subbar** berisi judul halaman, filter global, dan aksi halaman (slot `aksi`).
- **Dashboard satu layar**: pada layar ≥ 1280 × 720 px (varian Tailwind `layar`) halaman mengisi tepat satu layar tanpa gulir vertikal — grid 24 kolom: baris KPI + tiga baris panel yang tingginya membagi sisa layar (`grid-rows-[auto_repeat(3,minmax(0,1fr))]`). Panel memakai varian `<x-panel padat>`; grafik mengikuti ukuran panel (ResizeObserver).
  - Diukur dengan Playwright (data asli): tanpa gulir halaman dan tanpa isi panel terpotong pada 1920×1080, 1920×960, 1600×900, 1536×864, dan 1440×900.
  - Layar lebih pendek (mis. 1366×768): tetap satu layar; daftar dalam panel yang tidak muat dapat digulir di dalam panelnya (tidak ada data yang disembunyikan). Subjudul panel disembunyikan bila tinggi layar < 900 px (isi tetap pada ⓘ).
  - Layar < 1280 px atau sangat pendek: kembali ke tata letak bergulir 1–2 kolom.
- Status data (cut-off, kelengkapan, belum terverifikasi) & tombol PDF pindah ke subbar (`Alpine.store('statusDasbor')`).

### 8.8 Integrasi usulan PSN dengan aplikasi Dit. PSI (Fase 8)

Kontrak lengkap: `docs/integrasi-psi.md`.

- **Alur:**
  1. PSI mengirim usulan lewat `POST /api/integrasi/psi/v1/usulan` (token Bearer, idempoten per `psi_id` + `versi`).
  2. Usulan tampil di `/perencanaan`.
  3. Usulan dinilai.
  4. Usulan dibahas di sidang pleno (`/perencanaan/pleno`).
  5. Rekomendasi resmi ditetapkan FINAL.
  6. Hasil dikirim ke PSI (push `PSI_API_URL`) atau diambil PSI (pull `GET …/usulan/{psi_id}/hasil`).
- **Tabel baru (aditif):**
  - `usulan_surat`, `usulan_psi` (1:1 dengan `usulan_psn`), `usulan_jalur_kritis`, `usulan_dokumen`;
  - `pleno`, `pleno_usulan`, `usulan_rekomendasi`, `integrasi_psi_log`.
  - Tabel inti `usulan_psn`/`penilaian` tidak diubah; usulan PSI memakai `ScoringService` yang sama dengan usulan manual.
- **Tahap alur** (`DITERIMA → PENILAIAN → DINILAI → PLENO → REKOMENDASI → TERKIRIM`, plus `DITARIK`) diturunkan dari data (`App\Services\AlurUsulan`), tidak disimpan.
- **Rekomendasi:**
  - Rekomendasi sistem (hitungan skor) dibedakan dari rekomendasi resmi pasca pleno.
  - Rekomendasi resmi mensyaratkan penilaian FINAL dan keputusan pleno (`psi.wajib_pleno_sebelum_rekomendasi`).
  - Penetapan ulang mengganti rekomendasi FINAL lama (`DIGANTI`).
- **Keamanan:**
  - HTML dari PSI disaring daftar putih (`App\Support\HtmlAman`).
  - Impor dibungkus satu transaksi dengan satu entri `audit_log` (`sumber = INTEGRASI_PSI`); setiap panggilan juga dicatat di `integrasi_psi_log`.
  - Agenda pleno mengikuti cakupan unit kerja pengguna.
- **Uji:**
  - Data contoh: `php artisan psi:contoh` (hapus dengan `--hapus`).
  - Tes: `tests/Feature/IntegrasiPsiTest.php`.

### 8.9 Filter Kementerian/Lembaga & Tahun Selesai

- **`kl` (Kementerian/Lembaga):**
  - Master unit belum memiliki hierarki (`ref_unit_kerja.induk_id` kosong) dan mencampur kementerian, Ditjen, dan balai. Karena itu unit berjenis `KL` dikelompokkan ke K/L induk berdasarkan nama unit (`App\Support\Referensi\Kementerian`):
    - bagian setelah koma terakhir bila berupa nama K/L;
    - "Menteri X" → "Kementerian X";
    - awalan "Kepala" dibuang;
    - aturan regex di `config/psn_dashboard.php` → `kementerian.aturan`, mis. BBWS/BWS → Kementerian PU, BP BUMN → Badan Pengaturan BUMN.
  - Kunci URL adalah slug nama induk. Filter diterapkan pada `snapshot_psn.unit_kerja_id`.
  - Unit pemda, BU, dan "lainnya" (mis. Dinas Perhubungan DKI) tidak termasuk.
  - Dengan data 7 Okt 2026 terbentuk 31 K/L pengampu PSN. Kementerian PU memiliki 33 unit dan 141 PSN.
- **`thn` (Tahun target selesai):**
  - Kolom baru (aditif) `snapshot_psn.tahun_selesai` diisi saat snapshot dibangun.
  - Snapshot lama diisi dari `psn.tahun_selesai` saat migrasi (nilai historis tidak tersedia).
  - `psn.rkp_tahun` tidak dipakai karena seluruh PSN bernilai 2026.
- **Tampilan:** di bawah 1700 px, kotak filter dipadatkan (ikon kalender disembunyikan, padding lebih kecil) agar judul dan 8 filter tetap satu baris. Dashboard tetap satu layar tanpa panel terpotong pada 1920×1080, 1600×900, 1536×864, dan 1440×900.
- **Uji akurasi:** kombinasi `kl`, `thn`, dan `kl+thn` ditambahkan (165/165 cocok).

### 8.10 Integrasi API SIF (Portal PSN dan KPBU, Dit. PSI)

Dit. PSI menyerahkan *Dokumen Integrasi API Usulan PSN untuk PMO* v1.3 dan *Tata Cara Penggunaan API Client*. Dokumen ini menetapkan bahwa **SIF menyediakan seluruh API**, sedangkan SIRENDA (PMO) mengambil usulan dan mengirim hasil penilaian. Rinciannya ada di `docs/integrasi-psi.md`.

- **Klien** (`App\Services\SifClient`):
  - setiap request membawa header `X-API-Key`, `X-Client-Id`, dan `X-Session-Key`;
  - kunci sesi AES-256 dibungkus RSA-OAEP-SHA256 (`App\Support\Integrasi\SifKripto`, diverifikasi silang dengan OpenSSL dan `cryptography` Python);
  - body dan respons dienkripsi AES-256-GCM.
- **Pengambilan** (`SifSinkronService`, `psi:sinkron`, tombol di Perencanaan, penjadwal opsional tiap jam):
  - model data SIF dipetakan ke tabel usulan Fase 8 lewat jalur impor yang sama;
  - idempoten dengan sidik jari isi, dan versi naik bila isi berubah.
- **Pengiriman**: `POST /{kode}/penilaian` berisi `skor_pmo` (nilai akhir FINAL) dan `catatan_pmo` (rekomendasi, keputusan pleno, komponen, temuan).
- **Berkas** dari SIF diunduh server SIRENDA lalu diteruskan ke pengguna yang berhak, karena berkas dilindungi `X-API-Key`.
- API masuk Fase 8 (`/api/integrasi/psi/v1`) dipertahankan sebagai jalur opsional, tetapi tidak dipakai SIF. Konfigurasi push lama (`PSI_API_URL`, `PSI_API_TOKEN`) dihapus.
- **Belum dapat diuji ke server SIF sungguhan**, karena host dan `X-API-Key` belum diterima (Q-31). Pengujian memakai server tiruan yang menerapkan enkripsi yang sama.

### 8.11 Filter Sumber PSN & K1 seluruh PSN

- Kolom baru `snapshot_psn.sumber` (`RKP`/`PERMENKO`, migrasi `2026_11_13_100000`, diisi ulang dari `psn.sumber_input` untuk snapshot lama).
- Filter global `sumber=rkp|permenko` (kotak **Sumber PSN**) berlaku di dashboard, profile PSN, API, dan laporan. Di halaman dashboard kotak ini menggantikan pilihan Periode Data: dashboard selalu memakai cut-off terbit terakhir, ditampilkan sebagai "Data per …" di bawah judul. Pilihan periode tetap tersedia di halaman lain.
- K1 kini menghitung seluruh PSN tercatat (RKP + Permenko, termasuk Keluar PSN), misalnya 380 = 377 aktif + 3 keluar pada cut-off Oktober 2026. Keterangan kartu menampilkan rincian aktif/keluar; klik kartu membuka Profile PSN dengan `nonaktif=1`. Indikator lain dan persentase panel tetap berbasis PSN aktif.
- Uji akurasi menambah kombinasi `sumber=rkp`, `sumber=permenko`, dan `sumber=rkp&prov=…`.

### 8.12 Sinkron otomatis dari SIRENDA PEKS3

- Tiga aplikasi: Perencanaan/SIF (Dit. PSI, usulan), SIRENDA (PEKS3, input profil PSN, sumber kebenaran), Dashboard (konsultan).
- PEKS3 mengirim paket lengkap per PSN ke `POST /api/integrasi/peks3/v1/psn` (HMAC-SHA256) setiap ada perubahan (kit `dashboard:kirim`, cron tiap menit). Dashboard menyimpannya di basis data cermin (koneksi `legacy`), lalu `peks3:terapkan` menjalankan `LegacyImporter` + bangun ulang snapshot dalam satu transaksi; cache dibatalkan setelah commit.
- `LegacyImporter::kosongkan(transaksional: true, pertahankanUsulan: true)`: DELETE alih-alih TRUNCATE; usulan dan penilaian dashboard tidak disentuh. ID PSN kini dipertahankan antar-impor (`/proyek/{id}` stabil), juga untuk `legacy:import --fresh`.
- Prosedur lengkap: `docs/integrasi-peks3.md`.

### 8.13 Evaluasi Status PSN (keberlanjutan pada RKP berikutnya)

- Menu **Evaluasi** (`/evaluasi-status`) menggantikan kertas kerja "Input Form Pengendalian PSN 2026 v4": data A–C dibaca dari profil, isian D1–D3/A6/A12 dan keputusan dicatat per PSN, cek kelengkapan otomatis, rekomendasi sistem, riwayat status otomatis, grafik status harian, visual alur bertangga (aktif → form → pengecekan → indikasi → proyeksi RKP berikutnya), dan unduhan Excel.
- Tabel `evaluasi_psn` dan `evaluasi_psn_riwayat`; izin `evaluasi.*`. Rincian: `docs/evaluasi-status-psn.md`.
- Kertas kerja lengkap (92 kolom "Format Ringkas") dan halaman Grafik Status Harian; kelompok berulang dinormalisasi ke `evaluasi_psn_capaian`, `evaluasi_psn_milestone`, `evaluasi_psn_isu`, `evaluasi_psn_lampiran` (migrasi `2026_11_16_100000`).

## 9. Hasil impor awal (dump 7 Oktober 2026)

Hasil `php artisan legacy:import` dan uji akurasinya (`LEGACY_TEST=1 php artisan test`): jumlah PSN, lokasi, item profil, regulasi, KP/RO, agregat per provinsi, agregat per klaster, dan total nilai investasi **identik** dengan basis data lama.

| Entitas | Baris v2 | Catatan |
|---|---|---|
| PSN | 380 (333 aktif + 47 tanpa status) | 7 berstatus "Keluar dari PSN" |
| Lokasi | 533 (331 PSN) | |
| Sumber dana | 602 | gabungan `psn_pendanaan` + kolom `psn.pendanaan` |
| Unit pengampu | 1.232 | |
| KP/RO | 169 (46 PSN), target 134 baris | Realisasi bulanan hanya 7 baris |
| Risiko | 90 (36 PSN) | 76 risiko lama tanpa `psn_id` tidak dapat diimpor |
| Item profil | 1.848 | |
| Isu | 356 | |
| Audit log | 1.859 | dari `*_log` |
| Pengguna | 222 (51 aktif) | wajib reset kata sandi |

**Temuan kualitas data yang perlu ditindaklanjuti pemilik data:**

1. **Nilai investasi salah satuan (7 PSN).** Contoh: Masela Rp287.941.000 T, Bendungan Pamukkulu Rp2.316 T, Pelabuhan Wanam Rp805. Ketujuh PSN ini ditandai `investasi_anomali`. Setelah dikecualikan, total investasi = Rp8.956,1 T (271 PSN). Angka ini pun masih perlu diverifikasi.
2. **76 risiko tanpa `psn_id`** (dibuat 28–29 Sept) dan **134 baris perlakuan risiko** yang merujuk risiko yang sudah dihapus.
3. **Kode tidak dikenal:** sumber dana `F` (3 PSN), unit `431`, `39`, `#N/A`, dan instansi `24`, `29`.
4. **Data uji di produksi:** antara lain risiko "test", perlakuan "adad"/"bbbbccc", critical path "aaaa".
5. **Progres fisik terstruktur hampir kosong:** realisasi bulanan hanya untuk 7 periode, dan progres proyek masih berupa teks bebas (`status_teks`, mis. "99,7 %"). K3, P2, dan P5 belum bisa menghasilkan angka bermakna sampai pelaporan berjalan di v2.
6. **Master UNIT mencampur direktorat Bappenas, unit K/L, pemda, BUMN, dan nama proyek.** `ref_unit_kerja.jenis` hanya klasifikasi heuristik dan perlu dikurasi.

### 9.1 Impor ulang dump 28 Oktober 2026

Dump HeidiSQL (MariaDB 10.11) dimuat ke basis data terpisah `sirendapsn_bappenas_20261028`, lalu diimpor dengan `legacy:import --fresh`. Hasilnya diuji dengan `LegacyImportAkurasiTest` (MariaDB & MySQL 8) dan `psn:uji-akurasi` (165/165 cocok untuk cut-off 2026-08, 2026-09, dan 2026-10 tanggal 28 Okt).

| Entitas | 7 Okt | 28 Okt | Catatan |
|---|---|---|---|
| PSN | 380 | 381 (377 aktif) | 1 PSN dihapus 26 Okt (Green Refinery RU IV Cilacap) |
| KP/RO + critical path | 169 | 340 | |
| Target/realisasi KP/RO | 134 | 511 | 37 baris realisasi bulanan (25 PSN) |
| Risiko | 90 | 346 | |
| Isu | 356 | 443 | |
| Item profil | 1.848 | 2.958 | |
| Pengguna | 222 | 422 | 201 akun baru; akun lama dipertahankan |

**Perubahan struktur dan temuan pada dump 28 Okt:**

1. **`psn_kegiatan_cp` berganti format**: kolom per tahun 2026–2029 diganti `tahun`, `bulan_mulai/akhir`, dan tanda jadwal 0/1 `target_1..12`/`realisasi_1..11`. ETL kini membaca kedua format. Tanda jadwal bukan persentase progres. Sejak 21 Des 2026 disimpan memanjang di `kegiatan_jadwal` dan menjadi dasar status critical path di Dashboard → Critical Path (`docs/critical-path-dashboard.md`); ringkasan tetap di `kegiatan.keterangan` (Q-25). Saat ini tabel hanya berisi 1 baris uji ("test").
2. **Seluruh realisasi bulanan (`psn_kegiatan_detil`) bertahun 2029.** Baris ini dibuat pada Sep–Okt 2026 dan terisi sampai bulan berjalan, sehingga dibaca sebagai 2026 lewat `config('psn_dashboard.legacy.koreksi_tahun_kegiatan_detil')`. Setiap baris yang dikoreksi dicatat di laporan ETL (Q-26). Tanpa koreksi ini, hanya 1 PSN yang memiliki progres pada cut-off 2026.
3. **Kode sumber dana baru `F` (Danantara, 6 PSN)** dipetakan ke skema Lainnya, setara BUMN (Q-03, Q-27).
4. Tabel baru `psn_status`/`psn_status_log` masih kosong dan belum dipetakan.
5. Masih ada data uji di KP/RO (mis. "ghgc", "test") yang tampil di panel RO Critical Path.

## 10. Keputusan terbuka

| No | Pertanyaan | Asumsi sementara |
|---|---|---|
| Q-01 | Arti `psn.sumber` (1/2) | **Terjawab:** 1 = RKP, 2 = Permenko (komentar kolom basis data lama). Dipetakan di `config/psn_dashboard.php` → `sumber_psn` dan dipakai filter Sumber PSN (§8.11) |
| Q-02 | Satuan baku investasi dan anggaran KP/RO | Rupiah penuh |
| Q-03 | Pemetaan BUMN dan Badan Usaha/Swasta ke KPBU | D → KPBU, C → Lainnya |
| Q-04 | Sumber % progres fisik proyek (K3) | Agregat tertimbang `kegiatan_target.realisasi_persen` |
| Q-05 | Definisi "RO tercapai" (P4) | realisasi ≥ target pada periode terakhir |
| Q-06 | "Sektor" dalam taksonomi klaster–sektor–direktorat | Belum dimodelkan; kandidat: sub klaster (`ref_sub_klaster`) |
| Q-07 | Kategori PKPN | `klaster_pkpn_id` terisi → PKPN (118 PSN) |
| Q-08 | Arti `psn_stakeholder.jenis` A/B dan pemetaan ke level 1–4 | jenis A = pemetaan stakeholder, B = kerangka kelembagaan; `level` diisi ulang manual |
| Q-09 | `monev_header.jenis` 1/2 | 1 = Pengendalian, 2 = Perencanaan |
| Q-10 | Sub-kriteria Lokasi dan Trisula pada penilaian usulan | Butir sementara KL1 dan KT1 (skor 0–3); ganti dengan daftar resmi di `ref_kriteria` |
| Q-11 | Ambang rekomendasi penilaian (Direkomendasikan/Dipertimbangkan) | `null` (TODO di config) |
| Q-12 | Sumber GeoJSON provinsi | Lingkaran proporsional di titik tengah provinsi; letakkan GeoJSON di `public/geo/provinsi.geojson` untuk choropleth |
| Q-13 | Penanganan data uji dan 76 risiko yatim | Tidak diimpor; daftar ada di laporan ETL |
| Q-14 | Status pengguna lama `0` dan `H` | Hanya `A` dianggap aktif |
| Q-15 | Apakah snapshot cut-off hanya memakai isian berstatus Diverifikasi? | Belum: snapshot memakai isian terakhir apa pun statusnya; status verifikasi dipantau di Kualitas Data dan rekap pengisian |
| Q-16 | 90 risiko lama hanya berlabel level (tanpa skala 1–5) | Tidak dikonversi otomatis; tidak tampil di matriks 5×5 harapan; matriks aktual terisi setelah dinilai melalui Pengisian |
| Q-17 – Q-23 | Integrasi PSI: format klaster/jenis instansi, akses berkas, push vs pull, hasil sementara, penentu direktorat pengampu | Lihat `docs/integrasi-psi.md` §8 |
| Q-24 | Hierarki unit pengampu → kementerian/lembaga (`ref_unit_kerja.induk_id`) | Diturunkan dari nama unit + aturan di config (§8.9); sebaiknya dikurasi di master data |
| Q-25 | Arti tanda jadwal bulanan `psn_kegiatan_cp` (format baru Okt 2026) dan cara memakainya untuk progres critical path | Dibaca: target_n = bulan terjadwal, realisasi_n = bulan terealisasi; status jadwal (deviasi bulan) di `snapshot_critical_path`. Menunggu konfirmasi PEKS3 |
| Q-26 | Tahun 2029 pada seluruh `psn_kegiatan_detil` lama: kekeliruan aplikasi lama atau memang 2029? | Dibaca sebagai 2026 (config `legacy.koreksi_tahun_kegiatan_detil`); konfirmasi ke pengelola aplikasi lama |
| Q-27 | Skema dana untuk kode `F` Danantara | Lainnya |
| Q-28 – Q-32 | Integrasi SIF: tahun RKP, `field_notes`, kunci publik server vs client, host & API key, rotasi kunci privat | Lihat `docs/integrasi-psi.md` §7 |

## 11. Rencana fase

| Fase | Lingkup | Status |
|---|---|---|
| 0 | Eksplorasi dan pemetaan | Selesai |
| 1a | Basis data baru, referensi, peran, ETL, uji akurasi impor, dokumen ini | **Selesai (repo ini)** |
| 1b | `StatusResolver` + test, `psn:snapshot` + `SnapshotService`, observer audit, global scope RBAC + `PsnPolicy`, model Eloquent inti, `docs/kamus-indikator.md` lengkap | **Selesai** |
| 2 | Ringkasan Eksekutif: endpoint dashboard, layout grid, filter global + URL, filter silang, tooltip ⓘ, bar status data, login & ganti kata sandi | **Selesai** |
| 3 | Profile PSN, Detail Proyek (Profil, KP/RO, Progres, Dokumen & Riwayat), Kualitas Data | **Selesai** |
| 4 | Perencanaan + `ScoringService`, Policy, ekspor PNG/CSV/PDF/Excel, peta provinsi | **Selesai** |
| 5 | Feature test endpoint, uji akurasi K1–K4/P1–P7 terhadap query acuan, uji hak akses, profil kinerja | **Selesai**; lihat `docs/kriteria-selesai-v1.md` |
| 6 | Pengaturan (pengguna & peran, cut-off & snapshot, master data), halaman Kamus Indikator, halaman Risiko, Isu & Regulasi | **Selesai** |
| 7 | Pengisian & verifikasi (progres/anggaran KP/RO, pemantauan risiko, isu), `/laporan` per cut-off, Content-Security-Policy | **Selesai, menunggu review** |
| 8 | Integrasi usulan PSN dengan aplikasi Dit. PSI: API masuk & hasil, tampilan usulan per tab (surat, data umum, rincian, kesiapan/jalur kritis, dokumen), sidang pleno, rekomendasi resmi, kirim ke PSI | **Selesai, menunggu review** |
| 9 (usulan) | Notifikasi (surel/dalam aplikasi) tenggat pengisian & hasil verifikasi, impor massal realisasi dari Excel, pengisian profil/gambaran umum PSN, opsi snapshot hanya data terverifikasi (Q-15) | Belum dimulai |
