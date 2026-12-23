# Gap Analisis dan Capaian Trisula

Menu **Evaluasi → Gap Analisis & Trisula** (`/evaluasi-status/gap-analisis`), tab kedua setelah **Pemantauan**. Halaman ini menyajikan daftar PSN dengan rasio target–realisasi Rincian Output (RO), anggaran, dan indikator Trisula, beserta isian analisis gap per PSN. Bentuk tabelnya mengikuti Tabel 3.4.2 laporan evaluasi PSN.

Layanan: `App\Services\GapAnalisisService`. Pengendali: `App\Http\Controllers\GapAnalisisController`.

## Cut-off dan himpunan PSN
- Bawaannya memakai cut-off terbit terakhir. Cut-off lain dipilih lewat parameter `?cutoff=YYYY-MM`.
- Himpunan PSN adalah seluruh PSN tercatat pada snapshot cut-off itu, dalam cakupan pengguna. Operator K/L dan Direktorat Sektor hanya melihat PSN yang diampu.
- Urutan baris: klaster (A–Z), lalu kode PSN, lalu ID. Baris dikelompokkan per klaster.
- Filter yang tersedia: klaster, cari (nama/kode/subproyek), kategori gap (RO atau anggaran), dan isian analisis (sudah/belum).
- Tabel A dan Tabel B dipaginasi terpisah, masing-masing `gap_analisis.per_halaman` baris (bawaan 20) dengan parameter `hal_ro` dan `hal_trisula`. Berpindah halaman di satu tabel tidak mengubah tabel lainnya, filter ikut terbawa, dan halaman di luar jangkauan jatuh ke halaman terakhir. Kartu ringkasan dan Unduh Excel tetap mencakup seluruh PSN hasil filter.

## Tabel A. Gap Rincian Output dan Anggaran

| Kolom | Rumus | Sumber |
|---|---|---|
| Target RO | Σ volume target RO berpasangan s.d. cut-off | `snapshot_kegiatan.target_unit` |
| Realisasi RO | Σ volume realisasi RO berpasangan | `snapshot_kegiatan.realisasi_unit` |
| Rasio RO | Realisasi RO ÷ Target RO × 100 | — |
| Rencana Anggaran | Rencana anggaran s.d. cut-off | `snapshot_psn.rencana_anggaran_rp` |
| Realisasi Anggaran | Realisasi anggaran s.d. cut-off | `snapshot_psn.realisasi_anggaran_rp` |
| Rasio Anggaran | Realisasi ÷ rencana × 100 (hanya bila rencana > 0) | — |

- **RO berpasangan** adalah RO dengan target volume positif dan realisasi terisi. Nilai realisasi 0 tetap dihitung. RO tanpa pasangan tidak dihitung dan ditandai "tidak dihitung" di halaman PSN.
- Rasio **tidak dibatasi 100%**, agar capaian yang melampaui target terlihat (contoh: rasio anggaran 596,25%).

**Kategori gap** (`gap_analisis.ambang`):
- Tercapai: 100–150%.
- Melampaui target: lebih dari 150%. Kategori ini menandai perlu klarifikasi target, satuan, atau pencatatan realisasi.
- Gap ringan: 80 sampai kurang dari 100%.
- Gap besar: kurang dari 80%.
- Tanpa data: tidak ada pasangan target-realisasi.

## Tabel B. Rasio Capaian Indikator Trisula
Ketiga pilar Trisula dipetakan ke tujuh kolom:
- **Pertumbuhan ekonomi** (kategori B) → CAPEX APBN, CAPEX Non-APBN, OPEX APBN, OPEX Non-APBN.
- **Pengentasan kemiskinan** (kategori A) → Kemiskinan Domestik, Kemiskinan Asing.
- **Pembangunan manusia** (kategori C) → SDM.

Aturan perhitungan:
- Rasio per indikator = realisasi ÷ target tahunan × 100 (`trisula_target`, periode TAHUNAN).
- Rasio kolom = rata-rata rasio indikator pada kolom itu.
- Kolom tanpa target positif dan realisasi yang dapat dipasangkan **tidak dihitung** (—).
- **Tahun data** = tahun terbaru s.d. tahun cut-off yang sudah memiliki realisasi manfaat, sama dengan menu Manfaat & Dampak.

### Pemetaan kolom
Data Trisula dari SIRENDA PEKS3 hanya membawa kategori (A Kemiskinan, B Pertumbuhan Ekonomi, C SDM) dan teks indikator. Karena itu kolom ditentukan otomatis lewat pola kata kunci di `config/psn_dashboard.php` (`gap_analisis.trisula_pola`):

| Kategori | Aturan otomatis |
|---|---|
| A Kemiskinan | Kemiskinan Asing bila teks memuat "asing", "WNA", "luar negeri", "internasional", atau "TKA"; selain itu Kemiskinan Domestik |
| B Pertumbuhan Ekonomi | CAPEX bila memuat "capex", "belanja modal", "investasi", atau "konstruksi"; OPEX bila memuat "opex", "operasional", "pemeliharaan", dan sejenisnya; selain itu ikut `trisula_bawaan_ekonomi` (CAPEX). Non-APBN bila memuat "non-APBN", "swasta", "BUMN/BUMD", "KPBU", "badan usaha", "investor", dan sejenisnya; selain itu APBN |
| C SDM | SDM |

Bila pemetaan tidak tepat:
- Analis dapat memilih kolom lain atau **Tidak dihitung** di halaman PSN (tabel *Indikator Trisula*).
- Koreksi disimpan di `trisula_kolom_gap`, dikunci pada `trisula.legacy_id`. Dengan begitu koreksi tetap berlaku untuk seluruh cut-off dan tidak hilang saat data diimpor ulang dari SIRENDA PEKS3.
- Memilih **Otomatis** menghapus koreksi.

## Isian gap analisis (halaman PSN)
Satu isian per PSN per cut-off (`gap_analisis`). Kolomnya:
- analisis gap RO;
- analisis gap anggaran;
- analisis capaian Trisula;
- faktor penyebab gap;
- rekomendasi/tindak lanjut.

Tombol **Gunakan narasi otomatis** mengisi kolom analisis dengan draf yang disusun dari angka. Contoh: "Rasio RO tercatat 100,31% (realisasi 1.707,84 dari target 1.702,54 pada 2 dari 3 RO berpasangan); target tercapai." Draf ini disunting dulu sebelum disimpan.

Mengosongkan seluruh kolom lalu menyimpan akan menghapus isian cut-off itu (soft delete).

## Ekspor
**Unduh Excel** (`/evaluasi-status/gap-analisis/ekspor.xlsx`) menghasilkan satu baris per PSN dan mengikuti filter halaman. Isinya:
- angka RO dan anggaran (Rupiah penuh);
- rasio dan kategori gap;
- tahun data serta tujuh kolom Trisula;
- isian analis beserta nama pengubah terakhir dan waktunya.

## Hak akses
- Melihat: `evaluasi.lihat` (Pimpinan, Tim Koordinasi/PMO, Direktorat Sektor, Operator K/L).
- Mengisi: `evaluasi.input`. Operator K/L dan Direktorat Sektor hanya untuk PSN yang diampu.
- PSN di luar cakupan → 404.
- Setiap perubahan isian dan koreksi kolom tercatat di `audit_log`.

## Basis data (aditif)
Migrasi `2026_12_19_100000_create_gap_analisis_tables` membuat dua tabel:
- `gap_analisis`: isian per PSN per cut-off, dengan `jejak()` dan soft delete;
- `trisula_kolom_gap`: koreksi pemetaan per `trisula_legacy_id`.

Angka gap tidak disimpan; semuanya dihitung dari snapshot. Kedua tabel bukan tabel impor, sehingga dipertahankan saat sinkron PEKS3.
