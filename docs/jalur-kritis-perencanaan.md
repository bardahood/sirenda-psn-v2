# Jalur Kritis Tahap Perencanaan

Menu **Perencanaan → buka usulan → tab "Jalur Kritis"**. Dasar: Notulensi Rapat Serah Terima butir 10. Jalur kritis ditarik sejak tahap perencanaan, sedangkan jalur kritis di pengendalian merinci lebih lanjut (RO *critical path*).

## 1. Apa yang dimaksud jalur kritis tahap perencanaan

Pada tahap perencanaan proyek belum punya RO dan progres fisik. Yang menentukan kapan proyek **bisa mulai** adalah rangkaian **tonggak kesiapan** pra-konstruksi (fisik) atau pra-peluncuran (non-fisik). Masing-masing tonggak bergantung pada tonggak sebelumnya. Bila satu tonggak kritis terlambat, tanggal mulai ikut bergeser. Akibatnya usulan bisa gagal memenuhi **KU3** (konstruksi/pelaksanaan dimulai paling lambat 2029).

Katalog tonggak sama dengan **B3 Form Evaluasi Status PSN** (`psn_dashboard.evaluasi_status.milestone`). Dengan begitu isian perencanaan langsung menjadi isian awal pengendalian.

### Templat proyek fisik / infrastruktur

| # | Tonggak | Kritis | Pendahulu | Bukti lazim |
|---|---|---|---|---|
| 1 | Studi kelayakan (Pra-FS/FS; OBC untuk KPBU) | Ya | – | Dokumen FS/OBC |
| 2 | KKPR (kesesuaian tata ruang) | Ya | FS | Persetujuan/konfirmasi KKPR |
| 3 | Persetujuan lingkungan (AMDAL/UKL-UPL; PPKH bila kawasan hutan) | Ya | KKPR | SK Kelayakan Lingkungan / PKPLH |
| 4 | Penetapan lokasi pengadaan tanah (Penlok) | Ya | Lingkungan | SK Penlok Gubernur, dokumen perencanaan pengadaan tanah/LARAP |
| 5 | Basic design / DED | Tidak | FS | DED |
| 6 | Kepastian skema & sumber pendanaan | Ya | FS | RKP/DIPA, PJPK/penjaminan, Blue/Green Book, RKAP BUMN |
| 7 | Pengadaan badan usaha / kontraktor | Ya | DED, Pendanaan | Penetapan pemenang |
| 8 | Kontrak / PPJT / financial close | Ya | Pengadaan | Kontrak, PPJT, financial close |
| 9 | Dimulainya konstruksi (groundbreaking) | Ya (tonggak mulai) | Penlok, Kontrak | BA mulai kerja / SPMK |

### Templat program non-fisik

Kajian/desain program → regulasi dasar → (juknis, kelembagaan). Kajian → (sasaran/DTSEN, pendanaan/DIPA) → PBJ/mitra → sistem → pilot → **peluncuran** (tonggak mulai). Tonggak kritis bawaan: kajian, regulasi dasar, kelembagaan, sasaran, pendanaan, peluncuran.

Templat hanya titik awal. Tim dapat menambah atau membuang tonggak, mengubah tanda kritis dan pendahulu, serta menambah "Milestone lain". Semuanya diatur di `config/psn_dashboard.php` → `jalur_kritis_perencanaan`.

## 2. Pengisian

1. Buka usulan, pilih tab **Jalur Kritis**, lalu klik **Susun dari templat**. Jenis templat mengikuti pemetaan "infrastruktur" usulan.
2. Klik **Ubah jalur kritis**. Untuk setiap tonggak isi:
   - Dipakai
   - Kritis
   - Pendahulu
   - Status (Belum / Proses / Selesai / N/A)
   - Target selesai
   - Tanggal realisasi (hanya disimpan bila status Selesai)
   - PIC
   - Keterangan/bukti
3. Simpan. Setiap perubahan tercatat di `audit_log`.

Hak akses mengikuti `UsulanPsnPolicy`:
- **Melihat:** `perencanaan.lihat`.
- **Mengubah:** `perencanaan.input`. Bagi Operator K/L dan Direktorat Sektor, hanya usulan yang direktorat pengampunya sama dengan unit kerja pengguna.

## 3. Perhitungan (tidak disimpan)

| Ukuran | Rumus |
|---|---|
| Status tonggak | N/A → Tidak berlaku. Selesai → Selesai. Tanpa target → Belum dijadwalkan. Target < hari ini → **Terlambat**. Target ≤ 30 hari lagi → Mendekati tenggat. Selain itu → Sesuai jadwal |
| Kesiapan tonggak kritis | Σ tonggak kritis Selesai ÷ Σ tonggak kritis (tanpa N/A) × 100 |
| Prakiraan selesai | maks(target, hari ini bila sudah lewat, prakiraan seluruh pendahulu). Tonggak Selesai = tanggal realisasi |
| Prakiraan mulai | Prakiraan selesai tonggak mulai (Groundbreaking / Peluncuran) |
| Jalur penentu | Ditelusuri mundur dari tonggak mulai melalui pendahulu yang prakiraannya paling akhir (berbingkai kuning di diagram) |
| Uji KU3 | Memenuhi bila tahun target mulai **dan** tahun prakiraan mulai ≤ 2029 |
| Peringatan | Target lebih awal daripada pendahulunya, pendahulu tidak ada di daftar, atau prakiraan mulai melewati 2029 karena pendahulu terlambat |

**Status usulan** dipakai pada kartu "Jalur Kritis Perencanaan" dan kolom daftar usulan. Aturannya dicek berurutan, dan rumus yang sama dipakai di SQL (daftar) maupun PHP (rinci):

1. **Belum disusun**: belum ada tonggak.
2. **Siap dimulai**: semua tonggak kritis Selesai atau N/A.
3. **Ada tonggak terlambat**: sekurangnya satu tonggak kritis belum selesai dan targetnya sudah lewat.
4. **Berisiko KU3**: target tonggak mulai kosong atau tahunnya > 2029.
5. **Sesuai jadwal**: selain kondisi di atas.

## 4. Keterkaitan

- **Penilaian:** butir KK1 (jalur kritis) dan KU3 menampilkan rujukan status jalur kritis, kesiapan, dan target/prakiraan mulai.
- **Daftar usulan:** kartu rekap per status (klik untuk memfilter, parameter `jalur=`) dan kolom "Jalur kritis".
- **Pengendalian:** setelah usulan ditetapkan menjadi PSN (`usulan_psn.psn_id`), B3 Form Evaluasi Status PSN yang belum pernah diisi otomatis terisi dari tonggak ini (status, tanggal, PIC/keterangan) dan baru tersimpan setelah formulir disimpan. Rincian lebih detail berlanjut pada RO *critical path* (`kegiatan.is_critical_path`) di Pemantauan Pelaksanaan dan Peringatan Dini.
- **Data PSI:** jalur kritis kiriman pengusul tetap tampil di tab Kesiapan Proyek sebagai pembanding.

## 5. Data

Tabel `usulan_tonggak_kritis` (aditif, tidak dihapus oleh sinkronisasi SIRENDA PEKS3). Unik per (`usulan_id`, `kode`).
