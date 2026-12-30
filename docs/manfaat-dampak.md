# Manfaat dan Dampak PSN

Memenuhi rancangan konsep §6.8 Level 1 (manfaat dan dampak pada Executive Dashboard), §6.11.5 KPI Manfaat, §6.11.6 KPI Dampak, dan §6.29 BR-07 (*Monitoring manfaat*).

## Dashboard → tab Manfaat & Dampak (`/dashboard/manfaat`)
Satu endpoint `GET /api/v1/dashboard/manfaat` (layanan `App\Services\ManfaatDampakService`). Seluruh filter global berlaku; himpunan PSN = PSN aktif pada cut-off terbit terbaru. Operator K/L hanya melihat PSN yang diampu.

| Panel / kartu | Isi |
|---|---|
| Capaian Trisula | rata-rata capaian indikator Trisula bertarget dan berrealisasi (realisasi ÷ target tahunan, maks. 100% per indikator) |
| Penerima Manfaat | rumus yang sama untuk indikator penerima manfaat |
| PSN Capaian Manfaat Baik | PSN dengan rata-rata capaian seluruh indikator manfaat ≥ 90% ÷ PSN berdata |
| PSN dengan Data Dampak | PSN aktif yang memiliki isian dampak (tahun ≤ tahun cut-off) |
| Tenaga Kerja Terserap | Σ tenaga kerja konstruksi + operasi pada isian dampak terbaru tiap PSN |
| Capaian Trisula per Kategori | Kemiskinan, Pertumbuhan Ekonomi, Sumber Daya Manusia (ref_kode `KTAC`) |
| Sebaran Capaian Manfaat PSN | Baik ≥ 90% · Perlu perhatian 60–<90% · Rendah < 60% · Belum ada realisasi · Belum ada indikator |
| Dampak Ekonomi & Sosial | jumlah PSN yang mengisi tiap aspek dampak dan hasil sampling penilaian manfaat (Tinggi/Sedang/Rendah/Belum dinilai) |
| PSN dengan Capaian Manfaat Terendah | 8 PSN berdata dengan capaian terendah; klik → Detail Proyek tab Perencanaan |
| Capaian Manfaat per Klaster | PSN, PSN berdata manfaat, rata-rata capaian, PSN berdata dampak |

**Tahun data** = tahun terbaru s.d. tahun cut-off yang sudah memiliki realisasi manfaat (bila belum ada sama sekali, tahun cut-off). Indikator Trisula hanya memakai baris **TAHUNAN** (baris triwulan tidak dijumlahkan). Kolom *Manfaat* di Matriks Daftar PSN memakai perhitungan yang sama untuk tahun cut-off.

Ambang dan batas di `config/psn_dashboard.php`: `matriks.manfaat_baik_min` (90), `matriks.manfaat_waspada_min` (60), `matriks.manfaat_capaian_maks` (100), dan `manfaat_dampak.*` (jumlah baris panel, label aspek, label penilaian, panjang teks, rentang tahun). Definisi juga ada di Kamus Indikator (`MD_*`).

## Isian dampak (Detail Proyek → tab Perencanaan → Dampak Ekonomi & Sosial)
Satu isian per PSN per tahun penilaian: dampak ekonomi, dampak sosial, kontribusi pembangunan nasional, keterkaitan prioritas wilayah, tenaga kerja konstruksi/operasi, hasil sampling penilaian manfaat terhadap Trisula, dan sumber data. Menyimpan tahun yang sudah ada mengganti isian tahun itu; isian dapat dihapus (soft delete). Minimal satu aspek atau penilaian wajib diisi.

## Hak akses
- Melihat: izin `ringkasan.lihat` (dashboard) dan `detail.lihat` (detail proyek).
- Mengisi/menghapus dampak: izin `evaluasi.input` (Tim Koordinasi/PMO, Direktorat Sektor, Operator K/L). Operator K/L dan Direktorat Sektor hanya PSN yang diampu. Pimpinan hanya melihat.
- Setiap perubahan tercatat di `audit_log`.

## Basis data (aditif)
Migrasi `2026_12_15_100000_create_dampak_psn_table`: tabel `dampak_psn`. Data Trisula dan penerima manfaat tetap dari `trisula`, `trisula_target`, `penerima_manfaat`, `penerima_manfaat_target` (impor SIRENDA lama).
