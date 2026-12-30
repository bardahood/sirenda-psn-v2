# Kamus Data SIRENDA PSN v2

> Dibangkitkan otomatis oleh `php artisan docs:kamus-data` dari skema basis data. Jangan diedit manual.

## `audit_log`

| Kolom | Tipe | Null | Relasi | Keterangan |
|---|---|---|---|---|
| `id` | bigint(20) unsigned |  | PK |  |
| `user_id` | bigint(20) unsigned | ya | → `users.id` |  |
| `user_label` | varchar(255) | ya |  | username/email saat kejadian, termasuk riwayat impor |
| `tabel` | varchar(64) |  |  |  |
| `record_id` | bigint(20) unsigned | ya |  |  |
| `psn_id` | bigint(20) unsigned | ya |  | untuk "Aktivitas Terbaru" & riwayat per proyek |
| `aksi` | varchar(20) |  |  | CREATE\|UPDATE\|DELETE\|RESTORE\|SUBMIT\|VERIFY\|RETURN\|PUBLISH |
| `nilai_lama` | longtext | ya |  |  |
| `nilai_baru` | longtext | ya |  |  |
| `ip_address` | varchar(45) | ya |  |  |
| `user_agent` | varchar(255) | ya |  |  |
| `sumber` | varchar(20) |  |  | APLIKASI\|IMPOR_LEGACY |
| `created_at` | timestamp | ya |  | null = riwayat sistem lama tanpa stempel waktu |

## `cp_sif_realisasi`

| Kolom | Tipe | Null | Relasi | Keterangan |
|---|---|---|---|---|
| `id` | bigint(20) unsigned |  | PK |  |
| `usulan_id` | bigint(20) unsigned |  | → `usulan_psn.id` |  |
| `kode` | varchar(30) |  |  | usulan_jalur_kritis.kode (id kegiatan jalur kritis di SIF) |
| `tahun` | smallint(5) unsigned |  |  |  |
| `bulan` | tinyint(3) unsigned |  |  | 1-12 |
| `created_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `updated_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `created_at` | timestamp | ya |  |  |
| `updated_at` | timestamp | ya |  |  |

## `dampak_psn`

| Kolom | Tipe | Null | Relasi | Keterangan |
|---|---|---|---|---|
| `id` | bigint(20) unsigned |  | PK |  |
| `psn_id` | bigint(20) unsigned |  | → `psn.id` |  |
| `tahun` | smallint(5) unsigned |  |  | Tahun penilaian dampak |
| `dampak_ekonomi` | text | ya |  | Dampak ekonomi (PDRB, investasi ikutan, biaya logistik, dll.) |
| `dampak_sosial` | text | ya |  | Dampak sosial (akses layanan, kesejahteraan, pengurangan kemiskinan, dll.) |
| `kontribusi_nasional` | text | ya |  | Kontribusi terhadap sasaran pembangunan nasional (RPJMN/RKP) |
| `prioritas_wilayah` | text | ya |  | Keterkaitan dengan prioritas pembangunan wilayah |
| `tenaga_kerja_konstruksi` | int(10) unsigned | ya |  | Tenaga kerja terserap tahap konstruksi (orang) |
| `tenaga_kerja_operasi` | int(10) unsigned | ya |  | Tenaga kerja terserap tahap operasi (orang) |
| `penilaian_manfaat` | varchar(10) | ya |  | Hasil sampling penilaian manfaat thd Trisula: TINGGI\|SEDANG\|RENDAH |
| `sumber` | varchar(500) | ya |  | Sumber data/kajian/kunjungan lapangan |
| `created_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `updated_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `created_at` | timestamp | ya |  |  |
| `updated_at` | timestamp | ya |  |  |
| `deleted_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `deleted_at` | timestamp | ya |  |  |

## `evaluasi_psn`

| Kolom | Tipe | Null | Relasi | Keterangan |
|---|---|---|---|---|
| `id` | bigint(20) unsigned |  | PK |  |
| `tahun_rkp` | smallint(5) unsigned |  |  | RKP yang diputuskan, mis. 2027 |
| `psn_id` | bigint(20) unsigned |  | → `psn.id` |  |
| `form_diterima_at` | date | ya |  | tanggal Form Pengendalian diterima dari PJ |
| `a6_tahun_penetapan` | smallint(5) unsigned | ya |  | A6 tahun pertama kali ditetapkan sebagai PSN |
| `a8_sumber_pendanaan` | varchar(15) | ya |  | APBN\|APBD\|BUMN\|BADAN_USAHA\|DANANTARA\|LAINNYA\|CAMPURAN; kosong = dari profil |
| `jenis_psn` | varchar(10) | ya |  | A12 FISIK\|NON_FISIK |
| `tanpa_isu` | tinyint(1) |  |  | C1 Lainnya: "Tidak ada isu" |
| `b4_manfaat` | text | ya |  | B4 manfaat yang sudah terwujud s.d. akhir triwulan |
| `c1_tipologi` | longtext | ya |  | C1 kode tipologi isu 1-10 (config evaluasi_status.tipologi_isu) |
| `c1_lainnya` | varchar(255) | ya |  | C1 tipologi 11 Lainnya; "Tidak ada isu" bila tanpa isu |
| `d1_kebutuhan` | varchar(10) | ya |  | D1 MASIH\|TIDAK |
| `d1_alasan` | varchar(20) | ya |  | SELESAI\|BATAL\|TANPA_FASILITAS\|LAINNYA |
| `d1_alasan_lain` | text | ya |  |  |
| `d2_fasilitas` | longtext | ya |  | kode fasilitas PP 42/2021 (config evaluasi_status.d2_fasilitas) |
| `d2_justifikasi` | text | ya |  |  |
| `d3_tahapan` | varchar(30) | ya |  | tahapan target akhir tahun RKP |
| `d3_target` | text | ya |  |  |
| `d3_tahun_selesai` | smallint(5) unsigned | ya |  | proyeksi tahun selesai berdasarkan capaian aktual |
| `pic` | longtext | ya |  | nama, jabatan, unit, kontak, tanggal |
| `info_tambahan` | text | ya |  |  |
| `hasil_pengecekan` | varchar(20) | ya |  | LENGKAP_BENAR\|LENGKAP_ADA_SALAH\|BELUM_LENGKAP\|PROSES |
| `tindak_lanjut` | varchar(20) | ya |  | SIAP_DIANALISIS\|VERIFIKASI_PJ\|BUTUH_DATA |
| `catatan_analisis` | text | ya |  |  |
| `indikasi_status` | varchar(20) | ya |  | DIPERTAHANKAN\|DIKELUARKAN |
| `status_akhir` | varchar(20) |  |  | turunan: indikasi > tindak lanjut > PROSES_PENGECEKAN |
| `created_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `updated_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `created_at` | timestamp | ya |  |  |
| `updated_at` | timestamp | ya |  |  |
| `deleted_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `deleted_at` | timestamp | ya |  |  |

## `evaluasi_psn_capaian`

| Kolom | Tipe | Null | Relasi | Keterangan |
|---|---|---|---|---|
| `id` | bigint(20) unsigned |  | PK |  |
| `evaluasi_psn_id` | bigint(20) unsigned |  | → `evaluasi_psn.id` |  |
| `komponen` | varchar(20) |  |  | PROGRES_FISIK\|OUTPUT_UTAMA\|PEMBIAYAAN\|PERIZINAN\|PENGADAAN_LAHAN\|REGULASI\|SARANA |
| `satuan` | varchar(100) | ya |  |  |
| `target_akhir` | decimal(24,4) | ya |  | pembiayaan dalam Rp miliar, progres dalam % |
| `target_kumulatif` | decimal(24,4) | ya |  | s.d. akhir triwulan cut-off |
| `realisasi_kumulatif` | decimal(24,4) | ya |  |  |
| `keterangan` | text | ya |  | keterangan / sumber data |
| `created_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `updated_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `created_at` | timestamp | ya |  |  |
| `updated_at` | timestamp | ya |  |  |

## `evaluasi_psn_isu`

| Kolom | Tipe | Null | Relasi | Keterangan |
|---|---|---|---|---|
| `id` | bigint(20) unsigned |  | PK |  |
| `evaluasi_psn_id` | bigint(20) unsigned |  | → `evaluasi_psn.id` |  |
| `isu_id` | bigint(20) unsigned | ya |  | isu profil asal (tanpa FK: isu dibangun ulang saat sinkron) |
| `uraian` | text |  |  |  |
| `tipologi` | varchar(4) | ya |  | kode C1 1-11 |
| `jalur_kritis` | tinyint(1) | ya |  | menghambat jalur kritis / capaian sasaran |
| `upaya` | text | ya |  |  |
| `dukungan` | text | ya |  | dukungan yang dibutuhkan (apa dan dari siapa) |
| `urutan` | smallint(5) unsigned |  |  |  |
| `created_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `updated_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `created_at` | timestamp | ya |  |  |
| `updated_at` | timestamp | ya |  |  |

## `evaluasi_psn_lampiran`

| Kolom | Tipe | Null | Relasi | Keterangan |
|---|---|---|---|---|
| `id` | bigint(20) unsigned |  | PK |  |
| `evaluasi_psn_id` | bigint(20) unsigned |  | → `evaluasi_psn.id` |  |
| `jenis` | varchar(10) | ya |  | DOKUMEN\|FOTO\|VIDEO\|LAINNYA |
| `judul` | varchar(255) |  |  |  |
| `bentuk` | varchar(10) | ya |  | TAUTAN\|FILE |
| `tautan` | varchar(1000) | ya |  | tautan (link) / nama file |
| `urutan` | smallint(5) unsigned |  |  |  |
| `created_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `updated_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `created_at` | timestamp | ya |  |  |
| `updated_at` | timestamp | ya |  |  |

## `evaluasi_psn_milestone`

| Kolom | Tipe | Null | Relasi | Keterangan |
|---|---|---|---|---|
| `id` | bigint(20) unsigned |  | PK |  |
| `evaluasi_psn_id` | bigint(20) unsigned |  | → `evaluasi_psn.id` |  |
| `kode` | varchar(30) |  |  | kode milestone (config evaluasi_status.milestone_fisik / milestone_non_fisik) |
| `nama_lain` | varchar(255) | ya |  | nama milestone untuk kode LAIN |
| `status` | varchar(10) | ya |  | SELESAI\|PROSES\|BELUM\|NA |
| `tanggal` | date | ya |  | tanggal selesai / target |
| `keterangan` | text | ya |  |  |
| `urutan` | smallint(5) unsigned |  |  |  |
| `created_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `updated_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `created_at` | timestamp | ya |  |  |
| `updated_at` | timestamp | ya |  |  |

## `evaluasi_psn_riwayat`

| Kolom | Tipe | Null | Relasi | Keterangan |
|---|---|---|---|---|
| `id` | bigint(20) unsigned |  | PK |  |
| `evaluasi_psn_id` | bigint(20) unsigned |  | → `evaluasi_psn.id` |  |
| `tanggal` | date |  |  |  |
| `status_akhir` | varchar(20) |  |  |  |
| `keterangan` | varchar(255) | ya |  |  |
| `user_id` | bigint(20) unsigned | ya | → `users.id` |  |
| `created_at` | timestamp | ya |  |  |

## `gap_analisis`

| Kolom | Tipe | Null | Relasi | Keterangan |
|---|---|---|---|---|
| `id` | bigint(20) unsigned |  | PK |  |
| `psn_id` | bigint(20) unsigned |  | → `psn.id` |  |
| `periode_cutoff_id` | bigint(20) unsigned |  | → `periode_cutoff.id` |  |
| `analisis_ro` | text | ya |  | Analisis gap target vs realisasi Rincian Output |
| `analisis_anggaran` | text | ya |  | Analisis gap rencana vs realisasi anggaran |
| `analisis_trisula` | text | ya |  | Analisis capaian indikator Trisula |
| `penyebab` | text | ya |  | Faktor penyebab gap |
| `rekomendasi` | text | ya |  | Rekomendasi / tindak lanjut |
| `created_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `updated_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `created_at` | timestamp | ya |  |  |
| `updated_at` | timestamp | ya |  |  |
| `deleted_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `deleted_at` | timestamp | ya |  |  |

## `indikator`

| Kolom | Tipe | Null | Relasi | Keterangan |
|---|---|---|---|---|
| `id` | bigint(20) unsigned |  | PK |  |
| `legacy_id` | int(10) unsigned | ya |  |  |
| `psn_id` | bigint(20) unsigned |  | → `psn.id` |  |
| `uraian` | text |  |  |  |
| `satuan` | varchar(100) | ya |  |  |
| `baseline` | varchar(100) | ya |  |  |
| `baseline_tahun` | smallint(5) unsigned | ya |  |  |
| `target_akhir` | decimal(24,4) | ya |  |  |
| `capaian` | text | ya |  |  |
| `created_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `updated_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `created_at` | timestamp | ya |  |  |
| `updated_at` | timestamp | ya |  |  |
| `deleted_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `deleted_at` | timestamp | ya |  |  |

## `indikator_target`

| Kolom | Tipe | Null | Relasi | Keterangan |
|---|---|---|---|---|
| `id` | bigint(20) unsigned |  | PK |  |
| `indikator_id` | bigint(20) unsigned |  | → `indikator.id` |  |
| `tahun` | smallint(5) unsigned |  |  |  |
| `target` | decimal(24,4) | ya |  |  |
| `realisasi` | decimal(24,4) | ya |  |  |
| `created_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `updated_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `created_at` | timestamp | ya |  |  |
| `updated_at` | timestamp | ya |  |  |

## `info_konten`

| Kolom | Tipe | Null | Relasi | Keterangan |
|---|---|---|---|---|
| `id` | bigint(20) unsigned |  | PK |  |
| `jenis` | varchar(10) |  |  | BERITA\|GALERI\|VIDEO |
| `judul` | varchar(255) |  |  |  |
| `ringkasan` | text | ya |  |  |
| `isi` | longtext | ya |  | teks artikel (paragraf dipisah baris kosong) |
| `psn_id` | bigint(20) unsigned | ya | → `psn.id` |  |
| `tanggal` | date |  |  | tanggal berita/kegiatan |
| `sampul_path` | varchar(500) | ya |  | disk public, info/{id}/... |
| `sumber_nama` | varchar(255) | ya |  |  |
| `sumber_url` | varchar(1000) | ya |  |  |
| `video_url` | varchar(1000) | ya |  | tautan asli yang ditempel pengguna |
| `video_penyedia` | varchar(20) | ya |  | YOUTUBE\|VIMEO\|INSTAGRAM\|TIKTOK\|FACEBOOK\|GDRIVE |
| `video_embed` | varchar(1000) | ya |  | alamat iframe yang dibangun aplikasi dari daftar putih |
| `status` | varchar(10) |  |  | DRAF\|TERBIT |
| `terbit_at` | timestamp | ya |  |  |
| `dilihat` | int(10) unsigned |  |  |  |
| `created_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `updated_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `created_at` | timestamp | ya |  |  |
| `updated_at` | timestamp | ya |  |  |
| `deleted_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `deleted_at` | timestamp | ya |  |  |

## `info_media`

| Kolom | Tipe | Null | Relasi | Keterangan |
|---|---|---|---|---|
| `id` | bigint(20) unsigned |  | PK |  |
| `konten_id` | bigint(20) unsigned |  | → `info_konten.id` |  |
| `path` | varchar(500) |  |  |  |
| `keterangan` | varchar(500) | ya |  |  |
| `urutan` | smallint(5) unsigned |  |  |  |
| `created_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `updated_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `created_at` | timestamp | ya |  |  |
| `updated_at` | timestamp | ya |  |  |

## `integrasi_peks3_log`

| Kolom | Tipe | Null | Relasi | Keterangan |
|---|---|---|---|---|
| `id` | bigint(20) unsigned |  | PK |  |
| `jenis` | varchar(20) |  |  | PSN\|REFERENSI\|REKONSILIASI\|TERAPKAN |
| `legacy_psn_id` | bigint(20) unsigned | ya |  |  |
| `hasil` | varchar(20) |  |  | DITERIMA\|TETAP\|VERSI_LAMA\|BERHASIL\|GAGAL |
| `pesan` | text | ya |  |  |
| `ringkasan` | longtext | ya |  |  |
| `ip_address` | varchar(45) | ya |  |  |
| `created_at` | timestamp | ya |  |  |

## `integrasi_peks3_psn`

| Kolom | Tipe | Null | Relasi | Keterangan |
|---|---|---|---|---|
| `legacy_psn_id` | bigint(20) unsigned |  | PK | psn.id di SIRENDA PEKS3 |
| `versi` | bigint(20) unsigned |  |  | versi paket (mikrodetik epoch); paket lebih lama diabaikan |
| `sidik` | char(64) |  |  | SHA-256 isi paket; isi sama = tidak ada perubahan |
| `jumlah_baris` | int(10) unsigned |  |  |  |
| `dihapus` | tinyint(1) |  |  |  |
| `diterima_at` | timestamp | ya |  |  |

## `integrasi_peks3_status`

| Kolom | Tipe | Null | Relasi | Keterangan |
|---|---|---|---|---|
| `id` | tinyint(3) unsigned |  | PK |  |
| `tertunda_sejak` | timestamp | ya |  | perubahan pertama yang belum diterapkan; null = tidak ada antrean |
| `perubahan_terakhir_at` | timestamp | ya |  |  |
| `diterapkan_at` | timestamp | ya |  |  |
| `durasi_detik` | decimal(8,1) | ya |  |  |
| `hasil` | longtext | ya |  |  |
| `galat` | text | ya |  |  |
| `updated_at` | timestamp | ya |  |  |

## `integrasi_psi_log`

| Kolom | Tipe | Null | Relasi | Keterangan |
|---|---|---|---|---|
| `id` | bigint(20) unsigned |  | PK |  |
| `arah` | varchar(10) |  |  | MASUK\|KELUAR |
| `aksi` | varchar(30) |  |  | USULAN\|TARIK\|AMBIL_HASIL\|KIRIM_HASIL |
| `usulan_id` | bigint(20) unsigned | ya | → `usulan_psn.id` |  |
| `psi_id` | varchar(64) | ya |  |  |
| `status_http` | smallint(5) unsigned | ya |  |  |
| `berhasil` | tinyint(1) |  |  |  |
| `pesan` | text | ya |  |  |
| `payload` | longtext | ya |  |  |
| `respons` | text | ya |  |  |
| `ip_address` | varchar(45) | ya |  |  |
| `created_at` | timestamp |  |  |  |

## `isu`

| Kolom | Tipe | Null | Relasi | Keterangan |
|---|---|---|---|---|
| `id` | bigint(20) unsigned |  | PK |  |
| `legacy_id` | int(10) unsigned | ya |  |  |
| `psn_id` | bigint(20) unsigned |  | → `psn.id` |  |
| `kegiatan_id` | bigint(20) unsigned | ya | → `kegiatan.id` |  |
| `uraian` | text |  |  |  |
| `kebutuhan_dukungan` | text | ya |  |  |
| `akar_masalah` | text | ya |  | Root cause |
| `dampak` | text | ya |  | Dampak terhadap jadwal/biaya/manfaat PSN |
| `rekomendasi` | text | ya |  | Recommended action / rekomendasi penyelesaian |
| `pic_unit_kerja_id` | bigint(20) unsigned | ya | → `ref_unit_kerja.id` |  |
| `pic_nama` | varchar(255) | ya |  |  |
| `tenggat` | date | ya |  |  |
| `status` | varchar(20) |  |  | TERBUKA\|PROSES\|SELESAI |
| `tanggal_selesai` | date | ya |  |  |
| `penyelesaian` | text | ya |  | Resolution: uraian hasil penyelesaian isu |
| `tindak_lanjut` | text | ya |  |  |
| `file_bukti` | varchar(500) | ya |  |  |
| `created_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `updated_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `created_at` | timestamp | ya |  |  |
| `updated_at` | timestamp | ya |  |  |
| `deleted_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `deleted_at` | timestamp | ya |  |  |

## `isu_tindak_lanjut`

| Kolom | Tipe | Null | Relasi | Keterangan |
|---|---|---|---|---|
| `id` | bigint(20) unsigned |  | PK |  |
| `isu_id` | bigint(20) unsigned |  | → `isu.id` |  |
| `psn_id` | bigint(20) unsigned |  | → `psn.id` |  |
| `uraian` | text |  |  | Aksi tindak lanjut |
| `pic_unit_kerja_id` | bigint(20) unsigned | ya | → `ref_unit_kerja.id` |  |
| `pic_nama` | varchar(255) | ya |  |  |
| `target_tanggal` | date | ya |  |  |
| `status` | varchar(10) |  |  | RENCANA\|PROSES\|SELESAI\|BATAL |
| `tanggal_selesai` | date | ya |  |  |
| `hasil` | text | ya |  | Hasil/keluaran aksi |
| `tautan_bukti` | varchar(500) | ya |  |  |
| `created_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `updated_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `created_at` | timestamp | ya |  |  |
| `updated_at` | timestamp | ya |  |  |
| `deleted_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `deleted_at` | timestamp | ya |  |  |

## `kegiatan`

| Kolom | Tipe | Null | Relasi | Keterangan |
|---|---|---|---|---|
| `id` | bigint(20) unsigned |  | PK |  |
| `legacy_ref` | varchar(40) | ya |  | psn_kegiatan:{id} atau psn_kegiatan_cp:{id} |
| `psn_id` | bigint(20) unsigned |  | → `psn.id` |  |
| `parent_id` | bigint(20) unsigned | ya | → `kegiatan.id` |  |
| `jenis_id` | bigint(20) unsigned | ya | → `ref_kode.id` |  |
| `nama` | text |  |  |  |
| `lokasi` | text | ya |  |  |
| `pelaksana` | varchar(255) | ya |  |  |
| `satuan_1` | varchar(100) | ya |  |  |
| `satuan_2` | varchar(100) | ya |  |  |
| `baseline_1` | decimal(24,4) | ya |  |  |
| `baseline_2` | decimal(24,4) | ya |  |  |
| `baseline_tahun_1` | smallint(5) unsigned | ya |  |  |
| `baseline_tahun_2` | smallint(5) unsigned | ya |  |  |
| `target_akhir_1` | decimal(24,4) | ya |  |  |
| `target_akhir_2` | decimal(24,4) | ya |  |  |
| `is_critical_path` | tinyint(1) |  |  |  |
| `sumber_cp` | varchar(10) | ya |  | asal butir critical path: SIRENDA\|SIF |
| `sumber_dana_id` | bigint(20) unsigned | ya | → `ref_sumber_dana.id` |  |
| `status_teks` | varchar(100) | ya |  | isian bebas lama, mis. "99,7 %" / "Selesai" |
| `keterangan` | text | ya |  |  |
| `jadwal_mulai` | date | ya |  | Bulan mulai jadwal critical path (tanggal 1) |
| `jadwal_akhir` | date | ya |  | Bulan akhir jadwal critical path (tanggal 1) |
| `created_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `updated_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `created_at` | timestamp | ya |  |  |
| `updated_at` | timestamp | ya |  |  |
| `deleted_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `deleted_at` | timestamp | ya |  |  |

## `kegiatan_jadwal`

| Kolom | Tipe | Null | Relasi | Keterangan |
|---|---|---|---|---|
| `id` | bigint(20) unsigned |  | PK |  |
| `kegiatan_id` | bigint(20) unsigned |  | → `kegiatan.id` |  |
| `tahun` | smallint(5) unsigned |  |  |  |
| `bulan` | tinyint(3) unsigned |  |  | 1-12 |
| `is_rencana` | tinyint(1) |  |  | Bulan dijadwalkan (tanda target_n = 1) |
| `is_realisasi` | tinyint(1) |  |  | Bulan terealisasi (tanda realisasi_n = 1) |
| `created_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `updated_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `created_at` | timestamp | ya |  |  |
| `updated_at` | timestamp | ya |  |  |

## `kegiatan_target`

| Kolom | Tipe | Null | Relasi | Keterangan |
|---|---|---|---|---|
| `id` | bigint(20) unsigned |  | PK |  |
| `kegiatan_id` | bigint(20) unsigned |  | → `kegiatan.id` |  |
| `tahun` | smallint(5) unsigned |  |  |  |
| `periode` | varchar(10) |  |  | TAHUNAN\|TRIWULAN\|BULANAN |
| `periode_ke` | tinyint(3) unsigned |  |  |  |
| `metode` | tinyint(3) unsigned | ya |  | psn_kegiatan_detil.metode lama |
| `target_1` | decimal(24,4) | ya |  | volume satuan_1 |
| `target_2` | decimal(24,4) | ya |  | volume satuan_2 |
| `target_persen` | decimal(7,2) | ya |  | rencana progres fisik kumulatif (%) |
| `target_fisik` | decimal(24,4) | ya |  |  |
| `pagu_rp` | decimal(24,2) | ya |  |  |
| `realisasi_1` | decimal(24,4) | ya |  |  |
| `realisasi_2` | decimal(24,4) | ya |  |  |
| `realisasi_persen` | decimal(7,2) | ya |  | realisasi progres fisik kumulatif (%) |
| `realisasi_fisik` | decimal(24,4) | ya |  |  |
| `realisasi_anggaran_rp` | decimal(24,2) | ya |  |  |
| `status` | varchar(50) | ya |  |  |
| `permasalahan` | text | ya |  |  |
| `bukti_path` | varchar(500) | ya |  |  |
| `dilaporkan_at` | timestamp | ya |  | waktu pembaruan realisasi -- dasar status "Tanpa data" |
| `created_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `updated_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `created_at` | timestamp | ya |  |  |
| `updated_at` | timestamp | ya |  |  |

## `kunjungan_lapangan`

| Kolom | Tipe | Null | Relasi | Keterangan |
|---|---|---|---|---|
| `id` | bigint(20) unsigned |  | PK |  |
| `psn_id` | bigint(20) unsigned |  | → `psn.id` |  |
| `tanggal_kunjungan` | date |  |  |  |
| `lokasi` | varchar(500) |  |  | Lokasi/titik yang dikunjungi |
| `tim` | text |  |  | Anggota tim kunjungan beserta instansinya |
| `kondisi_aktual` | text | ya |  |  |
| `hasil_verifikasi` | varchar(20) |  |  | SESUAI\|SEBAGIAN\|TIDAK_SESUAI — kesesuaian kondisi lapangan dengan data yang dilaporkan |
| `progres_lapangan` | decimal(5,2) | ya |  | Progres fisik hasil pengamatan lapangan (%) |
| `temuan` | text | ya |  |  |
| `rekomendasi` | text | ya |  |  |
| `tindak_lanjut` | text | ya |  |  |
| `isu_id` | bigint(20) unsigned | ya | → `isu.id` |  |
| `created_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `updated_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `created_at` | timestamp | ya |  |  |
| `updated_at` | timestamp | ya |  |  |
| `deleted_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `deleted_at` | timestamp | ya |  |  |

## `login_log`

| Kolom | Tipe | Null | Relasi | Keterangan |
|---|---|---|---|---|
| `id` | bigint(20) unsigned |  | PK |  |
| `user_id` | bigint(20) unsigned | ya | → `users.id` |  |
| `username` | varchar(255) |  |  |  |
| `aktivitas` | varchar(20) |  |  | LOGIN\|LOGOUT\|GAGAL |
| `ip_address` | varchar(45) | ya |  |  |
| `created_at` | timestamp |  |  |  |

## `model_has_permissions`

| Kolom | Tipe | Null | Relasi | Keterangan |
|---|---|---|---|---|
| `permission_id` | bigint(20) unsigned |  | → `permissions.id` |  |
| `model_type` | varchar(255) |  | PK |  |
| `model_id` | bigint(20) unsigned |  | PK |  |

## `model_has_roles`

| Kolom | Tipe | Null | Relasi | Keterangan |
|---|---|---|---|---|
| `role_id` | bigint(20) unsigned |  | → `roles.id` |  |
| `model_type` | varchar(255) |  | PK |  |
| `model_id` | bigint(20) unsigned |  | PK |  |

## `monev`

| Kolom | Tipe | Null | Relasi | Keterangan |
|---|---|---|---|---|
| `id` | bigint(20) unsigned |  | PK |  |
| `legacy_id` | int(10) unsigned | ya |  |  |
| `psn_id` | bigint(20) unsigned |  | → `psn.id` |  |
| `jenis` | varchar(20) |  |  | PENGENDALIAN\|PERENCANAAN (monev_header.jenis 1/2 lama) |
| `tanggal` | date |  |  |  |
| `tanggal_mulai` | date | ya |  |  |
| `tanggal_akhir` | date | ya |  |  |
| `pelaksana` | text | ya |  |  |
| `kepatuhan_pelaporan` | varchar(50) | ya |  |  |
| `skor` | decimal(6,2) | ya |  |  |
| `nilai_rekomendasi` | varchar(50) | ya |  |  |
| `kesimpulan` | text | ya |  |  |
| `rekomendasi_lanjutan` | text | ya |  |  |
| `keterangan` | text | ya |  |  |
| `dokumen_path` | varchar(500) | ya |  |  |
| `created_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `updated_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `created_at` | timestamp | ya |  |  |
| `updated_at` | timestamp | ya |  |  |
| `deleted_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `deleted_at` | timestamp | ya |  |  |

## `monev_anggaran`

| Kolom | Tipe | Null | Relasi | Keterangan |
|---|---|---|---|---|
| `id` | bigint(20) unsigned |  | PK |  |
| `monev_id` | bigint(20) unsigned |  | → `monev.id` |  |
| `kegiatan_id` | bigint(20) unsigned | ya | → `kegiatan.id` |  |
| `uraian` | text | ya |  |  |
| `sumber` | varchar(200) | ya |  |  |
| `rencana_rp` | decimal(24,2) | ya |  |  |
| `realisasi_klaim_rp` | decimal(24,2) | ya |  |  |
| `realisasi_aktual_rp` | decimal(24,2) | ya |  |  |
| `kesesuaian` | varchar(20) | ya |  |  |
| `bukti_tersedia` | varchar(20) | ya |  |  |
| `catatan` | text | ya |  |  |
| `file_bukti` | varchar(500) | ya |  |  |
| `created_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `updated_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `created_at` | timestamp | ya |  |  |
| `updated_at` | timestamp | ya |  |  |

## `monev_capaian`

| Kolom | Tipe | Null | Relasi | Keterangan |
|---|---|---|---|---|
| `id` | bigint(20) unsigned |  | PK |  |
| `monev_id` | bigint(20) unsigned |  | → `monev.id` |  |
| `kegiatan_id` | bigint(20) unsigned | ya | → `kegiatan.id` |  |
| `uraian` | text | ya |  |  |
| `satuan` | varchar(50) | ya |  |  |
| `target` | decimal(24,4) | ya |  |  |
| `realisasi_klaim` | decimal(24,4) | ya |  |  |
| `realisasi_aktual` | decimal(24,4) | ya |  |  |
| `kesesuaian` | varchar(20) | ya |  |  |
| `catatan` | text | ya |  |  |
| `file_bukti` | varchar(500) | ya |  |  |
| `created_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `updated_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `created_at` | timestamp | ya |  |  |
| `updated_at` | timestamp | ya |  |  |

## `monev_dokumentasi`

| Kolom | Tipe | Null | Relasi | Keterangan |
|---|---|---|---|---|
| `id` | bigint(20) unsigned |  | PK |  |
| `monev_id` | bigint(20) unsigned |  | → `monev.id` |  |
| `kategori_id` | bigint(20) unsigned | ya | → `ref_kode.id` |  |
| `judul` | text | ya |  |  |
| `deskripsi` | text | ya |  |  |
| `path` | varchar(500) | ya |  |  |
| `created_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `updated_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `created_at` | timestamp | ya |  |  |
| `updated_at` | timestamp | ya |  |  |

## `monev_evaluasi`

| Kolom | Tipe | Null | Relasi | Keterangan |
|---|---|---|---|---|
| `id` | bigint(20) unsigned |  | PK |  |
| `monev_id` | bigint(20) unsigned |  | → `monev.id` |  |
| `hasil_evaluasi` | text | ya |  |  |
| `isu_tantangan` | text | ya |  |  |
| `tindak_lanjut` | text | ya |  |  |
| `status_pengendalian` | text | ya |  |  |
| `created_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `updated_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `created_at` | timestamp | ya |  |  |
| `updated_at` | timestamp | ya |  |  |

## `monev_kelembagaan`

| Kolom | Tipe | Null | Relasi | Keterangan |
|---|---|---|---|---|
| `id` | bigint(20) unsigned |  | PK |  |
| `monev_id` | bigint(20) unsigned |  | → `monev.id` |  |
| `peran` | varchar(50) |  |  |  |
| `instansi_tercatat` | varchar(255) | ya |  |  |
| `instansi_aktual` | varchar(255) | ya |  |  |
| `kesesuaian` | varchar(20) | ya |  | Ya\|Sebagian\|Tidak |
| `catatan` | text | ya |  |  |
| `created_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `updated_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `created_at` | timestamp | ya |  |  |
| `updated_at` | timestamp | ya |  |  |

## `monev_regulasi`

| Kolom | Tipe | Null | Relasi | Keterangan |
|---|---|---|---|---|
| `id` | bigint(20) unsigned |  | PK |  |
| `monev_id` | bigint(20) unsigned |  | → `monev.id` |  |
| `regulasi_id` | bigint(20) unsigned | ya | → `regulasi.id` |  |
| `uraian` | text | ya |  |  |
| `justifikasi` | text | ya |  |  |
| `target_tahun` | smallint(5) unsigned | ya |  |  |
| `status_klaim` | varchar(50) | ya |  |  |
| `status_aktual` | varchar(50) | ya |  |  |
| `penanggung_jawab` | text | ya |  |  |
| `bukti_tersedia` | varchar(20) | ya |  |  |
| `kesesuaian` | varchar(20) | ya |  |  |
| `catatan` | text | ya |  |  |
| `created_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `updated_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `created_at` | timestamp | ya |  |  |
| `updated_at` | timestamp | ya |  |  |

## `monev_risiko`

| Kolom | Tipe | Null | Relasi | Keterangan |
|---|---|---|---|---|
| `id` | bigint(20) unsigned |  | PK |  |
| `monev_id` | bigint(20) unsigned |  | → `monev.id` |  |
| `risiko_id` | bigint(20) unsigned | ya | → `risiko.id` |  |
| `uraian` | text | ya |  |  |
| `kategori` | varchar(50) | ya |  |  |
| `level_awal` | varchar(20) | ya |  |  |
| `level_harapan` | varchar(20) | ya |  |  |
| `level_aktual` | varchar(20) | ya |  |  |
| `rencana` | text | ya |  |  |
| `progres_persen` | tinyint(3) unsigned | ya |  |  |
| `status` | varchar(50) | ya |  |  |
| `hasil_evaluasi` | varchar(50) | ya |  | Sesuai/Lebih Baik \| Memburuk |
| `catatan` | text | ya |  |  |
| `created_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `updated_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `created_at` | timestamp | ya |  |  |
| `updated_at` | timestamp | ya |  |  |

## `peks3_keluar`

| Kolom | Tipe | Null | Relasi | Keterangan |
|---|---|---|---|---|
| `id` | bigint(20) unsigned |  | PK |  |
| `jenis` | varchar(30) |  |  | RO_BULAN\|RISIKO_PANTAU\|RISIKO_BARU\|ISU_UBAH\|ISU_BARU |
| `psn_id` | bigint(20) unsigned |  | → `psn.id` |  |
| `kunci` | varchar(191) |  |  | sasaran perubahan, untuk menggabungkan isian berurutan yang belum terkirim |
| `kirim` | longtext |  |  | operasi untuk PEKS3: aksi, tabel, baris_id, dasar, nilai |
| `lokal` | longtext |  |  | pemulihan isian dashboard setelah impor ulang |
| `bergantung_id` | bigint(20) unsigned | ya |  | operasi tambah yang harus diterima PEKS3 lebih dulu |
| `v2_id` | bigint(20) unsigned | ya |  | baris dashboard yang dibuat operasi tambah (diperbarui saat dipulihkan) |
| `status` | varchar(15) |  |  | ANTRE\|DITERIMA\|SELESAI\|KONFLIK\|DITOLAK\|GAGAL\|DIABAIKAN |
| `percobaan` | smallint(5) unsigned |  |  |  |
| `berikutnya_at` | timestamp | ya |  |  |
| `pesan` | text | ya |  |  |
| `peks3_id` | bigint(20) unsigned | ya |  | id baris di PEKS3 (hasil tambah atau sasaran ubah) |
| `user_id` | bigint(20) unsigned | ya | → `users.id` |  |
| `dikirim_at` | timestamp | ya |  |  |
| `diterima_at` | timestamp | ya |  |  |
| `selesai_at` | timestamp | ya |  |  |
| `created_at` | timestamp | ya |  |  |
| `updated_at` | timestamp | ya |  |  |

## `penerima_manfaat`

| Kolom | Tipe | Null | Relasi | Keterangan |
|---|---|---|---|---|
| `id` | bigint(20) unsigned |  | PK |  |
| `legacy_id` | int(10) unsigned | ya |  |  |
| `psn_id` | bigint(20) unsigned |  | → `psn.id` |  |
| `uraian` | text |  |  |  |
| `satuan` | varchar(100) | ya |  |  |
| `baseline` | decimal(24,4) | ya |  |  |
| `baseline_tahun` | smallint(5) unsigned | ya |  |  |
| `target_akhir` | decimal(24,4) | ya |  |  |
| `capaian` | text | ya |  |  |
| `created_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `updated_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `created_at` | timestamp | ya |  |  |
| `updated_at` | timestamp | ya |  |  |
| `deleted_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `deleted_at` | timestamp | ya |  |  |

## `penerima_manfaat_target`

| Kolom | Tipe | Null | Relasi | Keterangan |
|---|---|---|---|---|
| `id` | bigint(20) unsigned |  | PK |  |
| `penerima_manfaat_id` | bigint(20) unsigned |  | → `penerima_manfaat.id` |  |
| `tahun` | smallint(5) unsigned |  |  |  |
| `target` | decimal(24,4) | ya |  |  |
| `realisasi` | decimal(24,4) | ya |  |  |
| `created_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `updated_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `created_at` | timestamp | ya |  |  |
| `updated_at` | timestamp | ya |  |  |

## `pengisian_psn`

| Kolom | Tipe | Null | Relasi | Keterangan |
|---|---|---|---|---|
| `id` | bigint(20) unsigned |  | PK |  |
| `periode_cutoff_id` | bigint(20) unsigned |  | → `periode_cutoff.id` |  |
| `psn_id` | bigint(20) unsigned |  | → `psn.id` |  |
| `status` | varchar(15) |  |  | DRAFT\|DIAJUKAN\|DIVERIFIKASI\|DIKEMBALIKAN |
| `diajukan_at` | timestamp | ya |  |  |
| `diajukan_oleh` | bigint(20) unsigned | ya | → `users.id` |  |
| `diverifikasi_at` | timestamp | ya |  |  |
| `diverifikasi_oleh` | bigint(20) unsigned | ya | → `users.id` |  |
| `catatan_verifikator` | text | ya |  |  |
| `created_at` | timestamp | ya |  |  |
| `updated_at` | timestamp | ya |  |  |

## `pengisian_psn_riwayat`

| Kolom | Tipe | Null | Relasi | Keterangan |
|---|---|---|---|---|
| `id` | bigint(20) unsigned |  | PK |  |
| `pengisian_psn_id` | bigint(20) unsigned |  | → `pengisian_psn.id` |  |
| `dari_status` | varchar(15) | ya |  |  |
| `ke_status` | varchar(15) |  |  |  |
| `user_id` | bigint(20) unsigned | ya | → `users.id` |  |
| `catatan` | text | ya |  |  |
| `created_at` | timestamp |  |  |  |

## `penilaian`

| Kolom | Tipe | Null | Relasi | Keterangan |
|---|---|---|---|---|
| `id` | bigint(20) unsigned |  | PK |  |
| `usulan_id` | bigint(20) unsigned |  | → `usulan_psn.id` |  |
| `monev_id` | bigint(20) unsigned | ya | → `monev.id` |  |
| `forum` | varchar(100) | ya |  | mis. Rapat Pleno II Pemutakhiran RKP 2027 |
| `tanggal` | date | ya |  |  |
| `penilai_id` | bigint(20) unsigned | ya | → `users.id` |  |
| `status` | varchar(20) |  |  | DRAFT\|FINAL |
| `gate_lulus` | tinyint(1) | ya |  |  |
| `skor_pendukung` | decimal(5,2) | ya |  |  |
| `skor_kesiapan` | decimal(5,2) | ya |  |  |
| `skor_lokasi` | decimal(5,2) | ya |  |  |
| `skor_trisula` | decimal(5,2) | ya |  |  |
| `nilai_akhir` | decimal(5,2) | ya |  |  |
| `rekomendasi` | varchar(30) | ya |  | DIREKOMENDASIKAN\|DIPERTIMBANGKAN\|TIDAK_DIREKOMENDASIKAN\|DITOLAK |
| `catatan` | text | ya |  |  |
| `created_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `updated_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `created_at` | timestamp | ya |  |  |
| `updated_at` | timestamp | ya |  |  |
| `deleted_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `deleted_at` | timestamp | ya |  |  |

## `penilaian_skor`

| Kolom | Tipe | Null | Relasi | Keterangan |
|---|---|---|---|---|
| `id` | bigint(20) unsigned |  | PK |  |
| `penilaian_id` | bigint(20) unsigned |  | → `penilaian.id` |  |
| `kriteria_id` | bigint(20) unsigned |  | → `ref_kriteria.id` |  |
| `nilai` | tinyint(3) unsigned | ya |  | YA_TIDAK: 1/0; SKOR_0_3: 0-3; null = tidak berlaku |
| `temuan` | text | ya |  |  |
| `bukti_path` | varchar(500) | ya |  |  |
| `created_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `updated_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `created_at` | timestamp | ya |  |  |
| `updated_at` | timestamp | ya |  |  |

## `periode_cutoff`

| Kolom | Tipe | Null | Relasi | Keterangan |
|---|---|---|---|---|
| `id` | bigint(20) unsigned |  | PK |  |
| `kode` | char(7) |  |  | YYYY-MM |
| `tanggal_cutoff` | date |  |  |  |
| `batas_pengisian` | date | ya |  |  |
| `status` | varchar(10) |  |  | DRAFT\|TERBIT |
| `diterbitkan_at` | timestamp | ya |  |  |
| `diterbitkan_oleh` | bigint(20) unsigned | ya | → `users.id` |  |
| `catatan` | text | ya |  |  |
| `created_at` | timestamp | ya |  |  |
| `updated_at` | timestamp | ya |  |  |

## `permissions`

| Kolom | Tipe | Null | Relasi | Keterangan |
|---|---|---|---|---|
| `id` | bigint(20) unsigned |  | PK |  |
| `name` | varchar(255) |  |  |  |
| `guard_name` | varchar(255) |  |  |  |
| `created_at` | timestamp | ya |  |  |
| `updated_at` | timestamp | ya |  |  |

## `pleno`

| Kolom | Tipe | Null | Relasi | Keterangan |
|---|---|---|---|---|
| `id` | bigint(20) unsigned |  | PK |  |
| `nama` | varchar(255) |  |  | mis. Rapat Pleno II Pemutakhiran RKP 2027 |
| `tanggal` | date |  |  |  |
| `tempat` | varchar(255) | ya |  |  |
| `pimpinan` | varchar(255) | ya |  |  |
| `tahun_rkp` | smallint(5) unsigned | ya |  |  |
| `status` | varchar(20) |  |  | TERJADWAL\|SELESAI |
| `catatan_umum` | text | ya |  |  |
| `created_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `updated_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `created_at` | timestamp | ya |  |  |
| `updated_at` | timestamp | ya |  |  |
| `deleted_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `deleted_at` | timestamp | ya |  |  |

## `pleno_usulan`

| Kolom | Tipe | Null | Relasi | Keterangan |
|---|---|---|---|---|
| `id` | bigint(20) unsigned |  | PK |  |
| `pleno_id` | bigint(20) unsigned |  | → `pleno.id` |  |
| `usulan_id` | bigint(20) unsigned |  | → `usulan_psn.id` |  |
| `penilaian_id` | bigint(20) unsigned | ya | → `penilaian.id` |  |
| `urutan` | smallint(5) unsigned |  |  |  |
| `keputusan` | varchar(30) | ya |  | DISETUJUI\|DISETUJUI_CATATAN\|DITUNDA\|DITOLAK |
| `catatan` | text | ya |  |  |
| `tindak_lanjut` | text | ya |  |  |
| `created_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `updated_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `created_at` | timestamp | ya |  |  |
| `updated_at` | timestamp | ya |  |  |

## `psn`

| Kolom | Tipe | Null | Relasi | Keterangan |
|---|---|---|---|---|
| `id` | bigint(20) unsigned |  | PK |  |
| `legacy_id` | int(10) unsigned | ya |  | psn.id pada basis data lama |
| `uuid` | char(36) |  |  |  |
| `kode_psn` | varchar(50) | ya |  | mis. DP.1-2026.1-01 |
| `kode_krisna` | varchar(50) | ya |  |  |
| `kode_rkp` | varchar(50) | ya |  |  |
| `kode_sub` | varchar(50) | ya |  |  |
| `rkp_tahun` | smallint(5) unsigned | ya |  |  |
| `kategori_rkp_id` | bigint(20) unsigned | ya | → `ref_kode.id` |  |
| `program_id` | bigint(20) unsigned | ya | → `ref_program.id` |  |
| `klaster_id` | bigint(20) unsigned | ya | → `ref_klaster.id` |  |
| `sub_klaster_id` | bigint(20) unsigned | ya | → `ref_sub_klaster.id` |  |
| `klaster_pkpn_id` | bigint(20) unsigned | ya | → `ref_klaster_pkpn.id` |  |
| `nama` | text |  |  |  |
| `sub_proyek` | text | ya |  |  |
| `deskripsi` | longtext | ya |  |  |
| `output` | longtext | ya |  |  |
| `dampak` | longtext | ya |  |  |
| `dasar_penetapan` | longtext | ya |  |  |
| `kpu` | longtext | ya |  | Kerangka Pendanaan/KPU |
| `status_psn_id` | bigint(20) unsigned | ya | → `ref_status_psn.id` |  |
| `ket_status` | varchar(255) | ya |  |  |
| `ketersediaan_info_id` | bigint(20) unsigned | ya | → `ref_kode.id` |  |
| `tahun_selesai` | smallint(5) unsigned | ya |  |  |
| `ket_tahun_selesai` | varchar(255) | ya |  |  |
| `tahun_terbit` | smallint(5) unsigned | ya |  | tahun penetapan PSN (SIRENDA PEKS3 psn.tahun_terbit) |
| `rencana_investasi_rp` | decimal(24,2) | ya |  |  |
| `nilai_investasi_rp` | decimal(24,2) | ya |  |  |
| `investasi_anomali` | tinyint(1) |  |  |  |
| `sumber_input` | tinyint(3) unsigned | ya |  | psn.sumber lama (1/2) -- arti kode perlu dikonfirmasi |
| `pic_nama` | varchar(255) | ya |  | PIC Bappenas (teks bebas pada data lama) |
| `catatan` | varchar(500) | ya |  |  |
| `file_kerangka` | varchar(500) | ya |  |  |
| `file_gambar` | varchar(500) | ya |  |  |
| `file_visualisasi` | varchar(500) | ya |  |  |
| `created_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `updated_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `created_at` | timestamp | ya |  |  |
| `updated_at` | timestamp | ya |  |  |
| `deleted_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `deleted_at` | timestamp | ya |  |  |

## `psn_dokumen`

| Kolom | Tipe | Null | Relasi | Keterangan |
|---|---|---|---|---|
| `id` | bigint(20) unsigned |  | PK |  |
| `psn_id` | bigint(20) unsigned |  | → `psn.id` |  |
| `kategori_id` | bigint(20) unsigned | ya | → `ref_kode.id` |  |
| `jenis` | varchar(30) | ya |  | Jenis dokumen (config psn_dashboard.dokumen.jenis), mis. PERENCANAAN\|LAPORAN_PROGRES\|FOTO_LAPANGAN |
| `judul` | text |  |  |  |
| `deskripsi` | text | ya |  |  |
| `tanggal_dokumen` | date | ya |  |  |
| `path` | varchar(500) | ya |  |  |
| `nama_berkas` | varchar(255) | ya |  |  |
| `ukuran` | bigint(20) unsigned | ya |  | Ukuran berkas (byte) |
| `mime` | varchar(100) | ya |  |  |
| `isu_id` | bigint(20) unsigned | ya | → `isu.id` |  |
| `isu_tindak_lanjut_id` | bigint(20) unsigned | ya | → `isu_tindak_lanjut.id` |  |
| `kunjungan_lapangan_id` | bigint(20) unsigned | ya | → `kunjungan_lapangan.id` |  |
| `created_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `updated_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `created_at` | timestamp | ya |  |  |
| `updated_at` | timestamp | ya |  |  |
| `deleted_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `deleted_at` | timestamp | ya |  |  |

## `psn_dukungan`

| Kolom | Tipe | Null | Relasi | Keterangan |
|---|---|---|---|---|
| `id` | bigint(20) unsigned |  | PK |  |
| `psn_id` | bigint(20) unsigned |  | → `psn.id` |  |
| `uraian` | text |  |  |  |
| `created_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `updated_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `created_at` | timestamp | ya |  |  |
| `updated_at` | timestamp | ya |  |  |
| `deleted_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `deleted_at` | timestamp | ya |  |  |

## `psn_evaluasi_status`

| Kolom | Tipe | Null | Relasi | Keterangan |
|---|---|---|---|---|
| `id` | bigint(20) unsigned |  | PK |  |
| `psn_id` | bigint(20) unsigned |  | → `psn.id` |  |
| `tahun` | smallint(5) unsigned | ya |  |  |
| `kebutuhan_status` | text |  |  |  |
| `justifikasi` | text | ya |  |  |
| `file_bukti` | varchar(500) | ya |  |  |
| `created_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `updated_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `created_at` | timestamp | ya |  |  |
| `updated_at` | timestamp | ya |  |  |
| `deleted_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `deleted_at` | timestamp | ya |  |  |

## `psn_fasilitas`

| Kolom | Tipe | Null | Relasi | Keterangan |
|---|---|---|---|---|
| `id` | bigint(20) unsigned |  | PK |  |
| `psn_id` | bigint(20) unsigned |  | → `psn.id` |  |
| `tahun` | smallint(5) unsigned | ya |  |  |
| `fasilitas_id` | bigint(20) unsigned | ya | → `ref_kode.id` |  |
| `keterangan` | text | ya |  |  |
| `created_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `updated_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `created_at` | timestamp | ya |  |  |
| `updated_at` | timestamp | ya |  |  |
| `deleted_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `deleted_at` | timestamp | ya |  |  |

## `psn_kelembagaan`

| Kolom | Tipe | Null | Relasi | Keterangan |
|---|---|---|---|---|
| `id` | bigint(20) unsigned |  | PK |  |
| `psn_id` | bigint(20) unsigned |  | → `psn.id` |  |
| `peran` | varchar(30) |  |  | PENGUSUL\|PENANGGUNG_JAWAB\|PELAKSANA\|PENGELOLA\|KONTRAKTOR\|SUPERVISI |
| `penanggung_jawab_id` | bigint(20) unsigned | ya | → `ref_penanggung_jawab.id` |  |
| `instansi_id` | bigint(20) unsigned | ya | → `ref_instansi.id` |  |
| `nama_teks` | text | ya |  | nama bebas bila tidak ada di referensi |
| `urutan` | smallint(5) unsigned |  |  |  |
| `created_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `updated_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `created_at` | timestamp | ya |  |  |
| `updated_at` | timestamp | ya |  |  |

## `psn_lokasi`

| Kolom | Tipe | Null | Relasi | Keterangan |
|---|---|---|---|---|
| `id` | bigint(20) unsigned |  | PK |  |
| `psn_id` | bigint(20) unsigned |  | → `psn.id` |  |
| `provinsi_kode` | varchar(13) |  | → `ref_wilayah.kode` |  |
| `kabupaten_kode` | varchar(13) | ya | → `ref_wilayah.kode` |  |
| `keterangan` | varchar(255) | ya |  |  |
| `lat` | decimal(10,7) | ya |  | titik lokasi (v2) |
| `lng` | decimal(10,7) | ya |  |  |
| `created_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `updated_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `created_at` | timestamp | ya |  |  |
| `updated_at` | timestamp | ya |  |  |
| `deleted_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `deleted_at` | timestamp | ya |  |  |

## `psn_profil_item`

| Kolom | Tipe | Null | Relasi | Keterangan |
|---|---|---|---|---|
| `id` | bigint(20) unsigned |  | PK |  |
| `legacy_id` | int(10) unsigned | ya |  |  |
| `psn_id` | bigint(20) unsigned |  | → `psn.id` |  |
| `bagian_id` | bigint(20) unsigned |  | → `ref_kode.id` |  |
| `isi` | longtext | ya |  |  |
| `catatan` | text | ya |  |  |
| `file_bukti` | varchar(500) | ya |  |  |
| `created_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `updated_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `created_at` | timestamp | ya |  |  |
| `updated_at` | timestamp | ya |  |  |
| `deleted_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `deleted_at` | timestamp | ya |  |  |

## `psn_sdgs`

| Kolom | Tipe | Null | Relasi | Keterangan |
|---|---|---|---|---|
| `id` | bigint(20) unsigned |  | PK |  |
| `psn_id` | bigint(20) unsigned |  | → `psn.id` |  |
| `sdgs_id` | bigint(20) unsigned |  | → `ref_kode.id` |  |
| `keterangan` | varchar(255) | ya |  |  |
| `created_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `updated_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `created_at` | timestamp | ya |  |  |
| `updated_at` | timestamp | ya |  |  |

## `psn_stakeholder`

| Kolom | Tipe | Null | Relasi | Keterangan |
|---|---|---|---|---|
| `id` | bigint(20) unsigned |  | PK |  |
| `legacy_id` | int(10) unsigned | ya |  |  |
| `psn_id` | bigint(20) unsigned |  | → `psn.id` |  |
| `jenis` | varchar(5) | ya |  | A=Stakeholder Mapping, B=Kerangka Kelembagaan (kode lama) |
| `peran_id` | bigint(20) unsigned | ya | → `ref_kode.id` |  |
| `level` | tinyint(3) unsigned | ya |  | 1-4: Kebijakan, Fasilitator Wilayah, Operator/Investor, Partisipan |
| `peran` | text | ya |  |  |
| `instansi_utama` | text | ya |  |  |
| `instansi_pendukung` | text | ya |  |  |
| `keterangan` | text | ya |  |  |
| `catatan` | text | ya |  |  |
| `file_bukti` | varchar(500) | ya |  |  |
| `created_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `updated_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `created_at` | timestamp | ya |  |  |
| `updated_at` | timestamp | ya |  |  |
| `deleted_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `deleted_at` | timestamp | ya |  |  |

## `psn_sumber_dana`

| Kolom | Tipe | Null | Relasi | Keterangan |
|---|---|---|---|---|
| `id` | bigint(20) unsigned |  | PK |  |
| `psn_id` | bigint(20) unsigned |  | → `psn.id` |  |
| `sumber_dana_id` | bigint(20) unsigned |  | → `ref_sumber_dana.id` |  |
| `nilai_rp` | decimal(24,2) | ya |  | porsi investasi bila diketahui; null = belum dirinci |
| `keterangan` | varchar(255) | ya |  |  |
| `created_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `updated_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `created_at` | timestamp | ya |  |  |
| `updated_at` | timestamp | ya |  |  |

## `psn_target_tahunan`

| Kolom | Tipe | Null | Relasi | Keterangan |
|---|---|---|---|---|
| `id` | bigint(20) unsigned |  | PK |  |
| `psn_id` | bigint(20) unsigned |  | → `psn.id` |  |
| `tahun` | smallint(5) unsigned |  |  |  |
| `uraian` | text |  |  |  |
| `created_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `updated_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `created_at` | timestamp | ya |  |  |
| `updated_at` | timestamp | ya |  |  |
| `deleted_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `deleted_at` | timestamp | ya |  |  |

## `psn_titik`

| Kolom | Tipe | Null | Relasi | Keterangan |
|---|---|---|---|---|
| `id` | bigint(20) unsigned |  | PK |  |
| `psn_id` | bigint(20) unsigned |  | → `psn.id` |  |
| `nama` | varchar(255) |  |  | Nama titik, mis. Bendung utama, Seksi 2, Dermaga |
| `kabupaten_kode` | varchar(13) | ya | → `ref_wilayah.kode` | ref_wilayah level 2 (kab/kota) |
| `lat` | decimal(10,7) |  |  |  |
| `lng` | decimal(10,7) |  |  |  |
| `keterangan` | varchar(500) | ya |  |  |
| `created_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `updated_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `created_at` | timestamp | ya |  |  |
| `updated_at` | timestamp | ya |  |  |
| `deleted_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `deleted_at` | timestamp | ya |  |  |

## `psn_unit_pengampu`

| Kolom | Tipe | Null | Relasi | Keterangan |
|---|---|---|---|---|
| `id` | bigint(20) unsigned |  | PK |  |
| `psn_id` | bigint(20) unsigned |  | → `psn.id` |  |
| `unit_kerja_id` | bigint(20) unsigned |  | → `ref_unit_kerja.id` |  |
| `keterangan` | varchar(255) | ya |  |  |
| `created_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `updated_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `created_at` | timestamp | ya |  |  |
| `updated_at` | timestamp | ya |  |  |

## `ref_instansi`

| Kolom | Tipe | Null | Relasi | Keterangan |
|---|---|---|---|---|
| `id` | bigint(20) unsigned |  | PK |  |
| `kode` | varchar(10) |  |  |  |
| `nama` | varchar(255) |  |  |  |

## `ref_klaster`

| Kolom | Tipe | Null | Relasi | Keterangan |
|---|---|---|---|---|
| `id` | bigint(20) unsigned |  | PK |  |
| `kode` | varchar(10) |  |  |  |
| `nama` | varchar(150) |  |  |  |
| `urutan` | smallint(5) unsigned |  |  |  |
| `is_aktif` | tinyint(1) |  |  |  |

## `ref_klaster_pkpn`

| Kolom | Tipe | Null | Relasi | Keterangan |
|---|---|---|---|---|
| `id` | bigint(20) unsigned |  | PK |  |
| `kode` | varchar(10) |  |  |  |
| `nama` | varchar(150) |  |  |  |

## `ref_kode`

| Kolom | Tipe | Null | Relasi | Keterangan |
|---|---|---|---|---|
| `id` | bigint(20) unsigned |  | PK |  |
| `tipe` | varchar(10) |  |  |  |
| `kode` | varchar(20) |  |  |  |
| `nama` | varchar(500) |  |  |  |
| `urutan` | smallint(5) unsigned |  |  |  |

## `ref_kriteria`

| Kolom | Tipe | Null | Relasi | Keterangan |
|---|---|---|---|---|
| `id` | bigint(20) unsigned |  | PK |  |
| `legacy_id` | int(10) unsigned | ya |  | pertanyaan.id lama |
| `kelompok` | varchar(20) |  |  | UTAMA\|PENDUKUNG\|KESIAPAN\|LOKASI\|TRISULA |
| `kode` | varchar(10) |  |  |  |
| `induk_id` | bigint(20) unsigned | ya | → `ref_kriteria.id` |  |
| `uraian` | text |  |  |  |
| `rubrik` | text | ya |  |  |
| `tipe_nilai` | varchar(15) |  |  | YA_TIDAK\|SKOR_0_3 |
| `kondisional` | varchar(50) | ya |  | mis. PENGUSUL_KL, PENGUSUL_PEMDA, PENGUSUL_BU, INFRASTRUKTUR |
| `urutan` | smallint(5) unsigned |  |  |  |
| `is_aktif` | tinyint(1) |  |  |  |

## `ref_penanggung_jawab`

| Kolom | Tipe | Null | Relasi | Keterangan |
|---|---|---|---|---|
| `id` | bigint(20) unsigned |  | PK |  |
| `kode` | varchar(10) |  |  |  |
| `nama` | varchar(255) |  |  |  |
| `instansi_id` | bigint(20) unsigned | ya | → `ref_instansi.id` |  |

## `ref_program`

| Kolom | Tipe | Null | Relasi | Keterangan |
|---|---|---|---|---|
| `id` | bigint(20) unsigned |  | PK |  |
| `kode` | varchar(10) |  |  |  |
| `nama` | varchar(255) |  |  |  |

## `ref_status_psn`

| Kolom | Tipe | Null | Relasi | Keterangan |
|---|---|---|---|---|
| `id` | bigint(20) unsigned |  | PK |  |
| `kode` | varchar(10) |  |  |  |
| `nama` | varchar(150) |  |  |  |
| `tahap` | varchar(20) | ya |  | PERENCANAAN\|TRANSAKSI\|KONSTRUKSI\|OPERASI -- pemetaan Tahapan Status dashboard |
| `is_aktif` | tinyint(1) |  |  | false = keluar dari PSN, tidak dihitung pada K1 |
| `urutan` | smallint(5) unsigned |  |  |  |

## `ref_sub_klaster`

| Kolom | Tipe | Null | Relasi | Keterangan |
|---|---|---|---|---|
| `id` | bigint(20) unsigned |  | PK |  |
| `kode` | varchar(10) |  |  |  |
| `nama` | varchar(150) |  |  |  |
| `klaster_id` | bigint(20) unsigned | ya | → `ref_klaster.id` |  |

## `ref_sumber_dana`

| Kolom | Tipe | Null | Relasi | Keterangan |
|---|---|---|---|---|
| `id` | bigint(20) unsigned |  | PK |  |
| `kode` | varchar(10) |  |  |  |
| `nama` | varchar(150) |  |  |  |
| `skema` | varchar(20) | ya |  | APBN\|APBD\|KPBU\|LAINNYA -- pengelompokan P6, lihat config psn_dashboard |

## `ref_unit_kerja`

| Kolom | Tipe | Null | Relasi | Keterangan |
|---|---|---|---|---|
| `id` | bigint(20) unsigned |  | PK |  |
| `kode` | varchar(10) |  |  |  |
| `nama` | varchar(255) |  |  |  |
| `jenis` | varchar(20) |  |  | DIREKTORAT\|KL\|PEMDA\|BU\|LAINNYA (heuristik nama, perlu kurasi) |
| `induk_id` | bigint(20) unsigned | ya | → `ref_unit_kerja.id` |  |
| `is_aktif` | tinyint(1) |  |  |  |

## `ref_wilayah`

| Kolom | Tipe | Null | Relasi | Keterangan |
|---|---|---|---|---|
| `kode` | varchar(13) |  | PK |  |
| `nama` | varchar(150) |  |  |  |
| `level` | tinyint(3) unsigned |  |  | 0=nasional, 1=provinsi, 2=kab/kota, 3=kecamatan, 4=kel/desa |
| `induk_kode` | varchar(13) | ya |  |  |
| `hc_key` | varchar(20) | ya |  | kunci peta Highcharts dari tabel lama `peta` (provinsi) |
| `lat` | decimal(10,7) | ya |  |  |
| `lng` | decimal(10,7) | ya |  |  |

## `regulasi`

| Kolom | Tipe | Null | Relasi | Keterangan |
|---|---|---|---|---|
| `id` | bigint(20) unsigned |  | PK |  |
| `legacy_id` | int(10) unsigned | ya |  |  |
| `psn_id` | bigint(20) unsigned |  | → `psn.id` |  |
| `nama` | text |  |  |  |
| `justifikasi` | text | ya |  |  |
| `penanggung_jawab` | text | ya |  |  |
| `tahap` | varchar(20) |  |  | IDENTIFIKASI\|PENYUSUNAN\|HARMONISASI\|DITETAPKAN |
| `nomor_penetapan` | varchar(255) | ya |  |  |
| `tanggal_penetapan` | date | ya |  |  |
| `catatan` | text | ya |  |  |
| `created_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `updated_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `created_at` | timestamp | ya |  |  |
| `updated_at` | timestamp | ya |  |  |
| `deleted_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `deleted_at` | timestamp | ya |  |  |

## `regulasi_target_tahun`

| Kolom | Tipe | Null | Relasi | Keterangan |
|---|---|---|---|---|
| `regulasi_id` | bigint(20) unsigned |  | → `regulasi.id` |  |
| `tahun` | smallint(5) unsigned |  | PK |  |

## `risiko`

| Kolom | Tipe | Null | Relasi | Keterangan |
|---|---|---|---|---|
| `id` | bigint(20) unsigned |  | PK |  |
| `legacy_id` | int(10) unsigned | ya |  |  |
| `psn_id` | bigint(20) unsigned |  | → `psn.id` |  |
| `kegiatan_id` | bigint(20) unsigned | ya | → `kegiatan.id` |  |
| `uraian` | text |  |  |  |
| `kategori_id` | bigint(20) unsigned | ya | → `ref_kode.id` |  |
| `level_awal` | varchar(20) | ya |  | Rendah\|Sedang\|Tinggi\|Sangat Tinggi |
| `kemungkinan_awal` | tinyint(3) unsigned | ya |  |  |
| `dampak_awal` | tinyint(3) unsigned | ya |  |  |
| `level_harapan` | varchar(20) | ya |  | risiko residual harapan |
| `kemungkinan_harapan` | tinyint(3) unsigned | ya |  |  |
| `dampak_harapan` | tinyint(3) unsigned | ya |  |  |
| `rencana_perlakuan` | text | ya |  |  |
| `penanggung_jawab` | text | ya |  |  |
| `is_titik_kritis` | tinyint(1) |  |  |  |
| `catatan` | text | ya |  |  |
| `created_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `updated_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `created_at` | timestamp | ya |  |  |
| `updated_at` | timestamp | ya |  |  |
| `deleted_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `deleted_at` | timestamp | ya |  |  |

## `risiko_pemantauan`

| Kolom | Tipe | Null | Relasi | Keterangan |
|---|---|---|---|---|
| `id` | bigint(20) unsigned |  | PK |  |
| `risiko_id` | bigint(20) unsigned |  | → `risiko.id` |  |
| `tanggal` | date |  |  |  |
| `tahun` | smallint(5) unsigned |  |  |  |
| `triwulan` | tinyint(3) unsigned | ya |  |  |
| `level_aktual` | varchar(20) | ya |  |  |
| `kemungkinan_aktual` | tinyint(3) unsigned | ya |  |  |
| `dampak_aktual` | tinyint(3) unsigned | ya |  |  |
| `progres_persen` | tinyint(3) unsigned | ya |  |  |
| `status_perlakuan` | varchar(50) | ya |  | BELUM\|BERJALAN\|SELESAI |
| `sumber` | varchar(20) |  |  | PELAPORAN\|MONEV |
| `monev_risiko_id` | bigint(20) unsigned | ya |  | diisi bila sumber = MONEV |
| `catatan` | text | ya |  |  |
| `created_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `updated_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `created_at` | timestamp | ya |  |  |
| `updated_at` | timestamp | ya |  |  |

## `risiko_perlakuan`

| Kolom | Tipe | Null | Relasi | Keterangan |
|---|---|---|---|---|
| `id` | bigint(20) unsigned |  | PK |  |
| `risiko_id` | bigint(20) unsigned |  | → `risiko.id` |  |
| `uraian` | varchar(255) | ya |  |  |
| `instansi_id` | bigint(20) unsigned | ya | → `ref_instansi.id` |  |
| `keterangan` | varchar(255) | ya |  |  |
| `created_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `updated_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `created_at` | timestamp | ya |  |  |
| `updated_at` | timestamp | ya |  |  |

## `risiko_tahun_perlakuan`

| Kolom | Tipe | Null | Relasi | Keterangan |
|---|---|---|---|---|
| `risiko_id` | bigint(20) unsigned |  | → `risiko.id` |  |
| `tahun` | smallint(5) unsigned |  | PK |  |

## `rkp_pemutakhiran`

| Kolom | Tipe | Null | Relasi | Keterangan |
|---|---|---|---|---|
| `id` | bigint(20) unsigned |  | PK |  |
| `tahun_rkp` | smallint(5) unsigned |  |  | Tahun RKP yang dimutakhirkan, mis. 2027 |
| `judul` | varchar(255) |  |  |  |
| `dasar_hukum` | varchar(255) | ya |  | Nomor Perpres/dokumen setelah terbit (opsional) |
| `status` | varchar(20) |  |  | DRAFT \| FINAL |
| `catatan` | text | ya |  |  |
| `kandidat_diperbarui_at` | timestamp | ya |  | Terakhir kandidat otomatis dihitung ulang |
| `ditetapkan_oleh` | bigint(20) unsigned | ya | → `users.id` |  |
| `ditetapkan_at` | timestamp | ya |  |  |
| `created_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `updated_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `created_at` | timestamp | ya |  |  |
| `updated_at` | timestamp | ya |  |  |
| `deleted_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `deleted_at` | timestamp | ya |  |  |

## `rkp_pemutakhiran_item`

| Kolom | Tipe | Null | Relasi | Keterangan |
|---|---|---|---|---|
| `id` | bigint(20) unsigned |  | PK |  |
| `pemutakhiran_id` | bigint(20) unsigned |  | → `rkp_pemutakhiran.id` |  |
| `sumber` | varchar(20) |  |  | CARRY_OVER (PSN tahun sebelumnya) \| USULAN_BARU (usulan direkomendasikan) |
| `ref` | varchar(40) |  |  | psn:{id} \| usulan:{id}; kunci unik per pemutakhiran |
| `psn_id` | bigint(20) unsigned | ya | → `psn.id` |  |
| `usulan_id` | bigint(20) unsigned | ya | → `usulan_psn.id` |  |
| `nama` | text |  |  |  |
| `klaster_id` | bigint(20) unsigned | ya | → `ref_klaster.id` |  |
| `nilai_rp` | decimal(24,2) | ya |  | Nilai investasi (PSN) / nilai usulan, Rupiah penuh |
| `keterangan_status` | varchar(150) | ya |  | Status PSN atau rekomendasi saat kandidat dihitung |
| `saran_sistem` | tinyint(1) |  |  | Saran otomatis: 1 = dimasukkan |
| `alasan_sistem` | varchar(255) | ya |  |  |
| `dimasukkan` | tinyint(1) |  |  | Keputusan akhir (dikoreksi PMO) |
| `diubah_manual` | tinyint(1) |  |  | 1 = PMO mengubah centang; tidak ditimpa saat kandidat diperbarui |
| `catatan_pmo` | varchar(500) | ya |  |  |
| `masih_kandidat` | tinyint(1) |  |  | 0 = tidak lagi memenuhi kriteria otomatis pada pembaruan terakhir |
| `created_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `updated_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `created_at` | timestamp | ya |  |  |
| `updated_at` | timestamp | ya |  |  |
| `deleted_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `deleted_at` | timestamp | ya |  |  |

## `roles`

| Kolom | Tipe | Null | Relasi | Keterangan |
|---|---|---|---|---|
| `id` | bigint(20) unsigned |  | PK |  |
| `name` | varchar(255) |  |  |  |
| `guard_name` | varchar(255) |  |  |  |
| `created_at` | timestamp | ya |  |  |
| `updated_at` | timestamp | ya |  |  |

## `role_has_permissions`

| Kolom | Tipe | Null | Relasi | Keterangan |
|---|---|---|---|---|
| `permission_id` | bigint(20) unsigned |  | → `permissions.id` |  |
| `role_id` | bigint(20) unsigned |  | → `roles.id` |  |

## `snapshot_critical_path`

| Kolom | Tipe | Null | Relasi | Keterangan |
|---|---|---|---|---|
| `id` | bigint(20) unsigned |  | PK |  |
| `periode_cutoff_id` | bigint(20) unsigned |  | → `periode_cutoff.id` |  |
| `kegiatan_id` | bigint(20) unsigned |  | → `kegiatan.id` |  |
| `psn_id` | bigint(20) unsigned |  | → `psn.id` |  |
| `induk_kegiatan_id` | bigint(20) unsigned | ya |  | KP/RO induk (kegiatan.parent_id) |
| `sumber` | varchar(10) |  |  | JADWAL\|PROGRES\|TANPA |
| `jadwal_mulai` | date | ya |  |  |
| `jadwal_akhir` | date | ya |  |  |
| `bulan_total` | smallint(5) unsigned | ya |  | Jumlah bulan terjadwal |
| `bulan_rencana` | smallint(5) unsigned | ya |  | Bulan terjadwal s.d. cut-off |
| `bulan_realisasi` | smallint(5) unsigned | ya |  | Bulan terealisasi s.d. cut-off |
| `deviasi_bulan` | smallint(6) | ya |  | bulan_realisasi - bulan_rencana (negatif = tertinggal) |
| `target_persen` | decimal(7,2) | ya |  |  |
| `realisasi_persen` | decimal(7,2) | ya |  |  |
| `deviasi_pp` | decimal(7,2) | ya |  |  |
| `status` | varchar(15) |  |  | CP_TERLAMBAT\|CP_BERISIKO\|CP_SESUAI\|CP_SELESAI\|CP_BELUM\|CP_TANPA |
| `created_at` | timestamp |  |  |  |

## `snapshot_kegiatan`

| Kolom | Tipe | Null | Relasi | Keterangan |
|---|---|---|---|---|
| `id` | bigint(20) unsigned |  | PK |  |
| `periode_cutoff_id` | bigint(20) unsigned |  | → `periode_cutoff.id` |  |
| `kegiatan_id` | bigint(20) unsigned |  | → `kegiatan.id` |  |
| `psn_id` | bigint(20) unsigned |  | → `psn.id` |  |
| `is_critical_path` | tinyint(1) |  |  |  |
| `target_persen` | decimal(7,2) | ya |  |  |
| `realisasi_persen` | decimal(7,2) | ya |  |  |
| `deviasi_pp` | decimal(7,2) | ya |  |  |
| `status_progres` | varchar(15) |  |  |  |
| `pagu_rp` | decimal(24,2) | ya |  |  |
| `rencana_anggaran_rp` | decimal(24,2) | ya |  | target anggaran kumulatif s.d. bulan cut-off (Rp) |
| `realisasi_anggaran_rp` | decimal(24,2) | ya |  |  |
| `satuan_unit` | varchar(100) | ya |  | satuan volume output KP/RO |
| `target_akhir_unit` | decimal(24,4) | ya |  | target akhir volume output |
| `target_unit` | decimal(24,4) | ya |  | target volume kumulatif s.d. cut-off |
| `realisasi_unit` | decimal(24,4) | ya |  | realisasi volume kumulatif s.d. cut-off |
| `is_tercapai` | tinyint(1) |  |  |  |
| `created_at` | timestamp |  |  |  |

## `snapshot_kelengkapan`

| Kolom | Tipe | Null | Relasi | Keterangan |
|---|---|---|---|---|
| `id` | bigint(20) unsigned |  | PK |  |
| `periode_cutoff_id` | bigint(20) unsigned |  | → `periode_cutoff.id` |  |
| `psn_id` | bigint(20) unsigned |  | → `psn.id` |  |
| `bagian` | varchar(30) |  |  |  |
| `field_wajib` | smallint(5) unsigned |  |  |  |
| `field_terisi` | smallint(5) unsigned |  |  |  |
| `created_at` | timestamp |  |  |  |

## `snapshot_psn`

| Kolom | Tipe | Null | Relasi | Keterangan |
|---|---|---|---|---|
| `id` | bigint(20) unsigned |  | PK |  |
| `periode_cutoff_id` | bigint(20) unsigned |  | → `periode_cutoff.id` |  |
| `psn_id` | bigint(20) unsigned |  | → `psn.id` |  |
| `klaster_id` | bigint(20) unsigned | ya |  |  |
| `status_psn_id` | bigint(20) unsigned | ya |  |  |
| `tahap` | varchar(20) | ya |  |  |
| `kategori` | varchar(10) | ya |  | PSN\|PKPN |
| `sumber` | varchar(10) | ya |  | RKP\|PERMENKO (dari psn.sumber_input) |
| `tahun_selesai` | smallint(5) unsigned | ya |  | psn.tahun_selesai pada cut-off |
| `tahun_terbit` | smallint(5) unsigned | ya |  | psn.tahun_terbit (tahun penetapan PSN) pada cut-off |
| `provinsi_kode` | longtext | ya |  |  |
| `unit_kerja_id` | longtext | ya |  |  |
| `sumber_dana_id` | longtext | ya |  |  |
| `is_aktif` | tinyint(1) |  |  |  |
| `nilai_investasi_rp` | decimal(24,2) | ya |  |  |
| `indikasi_pendanaan_rp` | decimal(24,2) | ya |  | Σ indikasi pendanaan per sumber dana (Rp); NULL = belum dirinci |
| `progres_rencana_persen` | decimal(7,2) | ya |  |  |
| `progres_realisasi_persen` | decimal(7,2) | ya |  |  |
| `deviasi_pp` | decimal(7,2) | ya |  |  |
| `status_progres` | varchar(15) |  |  | ON_TRACK\|BERISIKO\|TERLAMBAT\|TANPA_DATA |
| `pagu_rp` | decimal(24,2) | ya |  |  |
| `rencana_anggaran_rp` | decimal(24,2) | ya |  | target anggaran kumulatif s.d. bulan cut-off (Rp) |
| `realisasi_anggaran_rp` | decimal(24,2) | ya |  |  |
| `jumlah_ro` | int(10) unsigned |  |  |  |
| `jumlah_ro_tercapai` | int(10) unsigned |  |  |  |
| `risiko_skor_maks` | tinyint(3) unsigned | ya |  |  |
| `risiko_level_maks` | varchar(20) | ya |  |  |
| `is_kritis` | tinyint(1) |  |  | K4: Terlambat ATAU risiko residual >= Tinggi |
| `kelengkapan_persen` | decimal(5,2) | ya |  |  |
| `pembaruan_terakhir_at` | timestamp | ya |  |  |
| `created_at` | timestamp |  |  |  |

## `snapshot_risiko`

| Kolom | Tipe | Null | Relasi | Keterangan |
|---|---|---|---|---|
| `id` | bigint(20) unsigned |  | PK |  |
| `periode_cutoff_id` | bigint(20) unsigned |  | → `periode_cutoff.id` |  |
| `risiko_id` | bigint(20) unsigned |  | → `risiko.id` |  |
| `psn_id` | bigint(20) unsigned |  | → `psn.id` |  |
| `kategori_id` | bigint(20) unsigned | ya |  |  |
| `kemungkinan_harapan` | tinyint(3) unsigned | ya |  |  |
| `dampak_harapan` | tinyint(3) unsigned | ya |  |  |
| `level_harapan` | varchar(20) | ya |  |  |
| `kemungkinan_aktual` | tinyint(3) unsigned | ya |  |  |
| `dampak_aktual` | tinyint(3) unsigned | ya |  |  |
| `level_aktual` | varchar(20) | ya |  |  |
| `created_at` | timestamp |  |  |  |

## `trisula`

| Kolom | Tipe | Null | Relasi | Keterangan |
|---|---|---|---|---|
| `id` | bigint(20) unsigned |  | PK |  |
| `legacy_id` | int(10) unsigned | ya |  |  |
| `psn_id` | bigint(20) unsigned |  | → `psn.id` |  |
| `kategori_id` | bigint(20) unsigned | ya | → `ref_kode.id` |  |
| `indikator` | text | ya |  |  |
| `kontribusi` | text | ya |  |  |
| `satuan` | varchar(100) | ya |  |  |
| `baseline` | decimal(24,4) | ya |  |  |
| `baseline_tahun` | smallint(5) unsigned | ya |  |  |
| `target_akhir` | decimal(24,4) | ya |  |  |
| `capaian` | text | ya |  |  |
| `created_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `updated_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `created_at` | timestamp | ya |  |  |
| `updated_at` | timestamp | ya |  |  |
| `deleted_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `deleted_at` | timestamp | ya |  |  |

## `trisula_kolom_gap`

| Kolom | Tipe | Null | Relasi | Keterangan |
|---|---|---|---|---|
| `id` | bigint(20) unsigned |  | PK |  |
| `trisula_legacy_id` | int(10) unsigned |  |  | trisula.legacy_id (psn_trisula.id SIRENDA PEKS3) |
| `kolom` | varchar(20) |  |  | CAPEX_APBN\|CAPEX_NON_APBN\|OPEX_APBN\|OPEX_NON_APBN\|KEMISKINAN_DOMESTIK\|KEMISKINAN_ASING\|SDM\|ABAIKAN |
| `created_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `updated_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `created_at` | timestamp | ya |  |  |
| `updated_at` | timestamp | ya |  |  |

## `trisula_target`

| Kolom | Tipe | Null | Relasi | Keterangan |
|---|---|---|---|---|
| `id` | bigint(20) unsigned |  | PK |  |
| `trisula_id` | bigint(20) unsigned |  | → `trisula.id` |  |
| `tahun` | smallint(5) unsigned |  |  |  |
| `periode` | varchar(10) |  |  | TAHUNAN\|TRIWULAN |
| `periode_ke` | tinyint(3) unsigned |  |  |  |
| `target` | decimal(24,4) | ya |  |  |
| `realisasi` | decimal(24,4) | ya |  |  |
| `status` | varchar(255) | ya |  |  |
| `created_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `updated_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `created_at` | timestamp | ya |  |  |
| `updated_at` | timestamp | ya |  |  |

## `users`

| Kolom | Tipe | Null | Relasi | Keterangan |
|---|---|---|---|---|
| `id` | bigint(20) unsigned |  | PK |  |
| `username` | varchar(100) |  |  |  |
| `name` | varchar(255) |  |  |  |
| `email` | varchar(255) |  |  |  |
| `unit_kerja_id` | bigint(20) unsigned | ya | → `ref_unit_kerja.id` |  |
| `is_active` | tinyint(1) |  |  |  |
| `wajib_ganti_password` | tinyint(1) |  |  |  |
| `last_login_at` | timestamp | ya |  |  |
| `jumlah_login` | int(10) unsigned |  |  |  |
| `legacy_grup` | varchar(50) | ya |  | users.grup pada basis data lama |
| `legacy_akses` | varchar(20) | ya |  | users.akses (kode UNIT) pada basis data lama |
| `email_verified_at` | timestamp | ya |  |  |
| `password` | varchar(255) |  |  |  |
| `remember_token` | varchar(100) | ya |  |  |
| `created_at` | timestamp | ya |  |  |
| `updated_at` | timestamp | ya |  |  |

## `usulan_catatan_isian`

| Kolom | Tipe | Null | Relasi | Keterangan |
|---|---|---|---|---|
| `id` | bigint(20) unsigned |  | PK |  |
| `usulan_id` | bigint(20) unsigned |  | → `usulan_psn.id` |  |
| `path` | varchar(150) |  |  | path field SIF (field_notes key) |
| `catatan` | text |  |  | maks. 5.000 karakter |
| `created_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `updated_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `created_at` | timestamp | ya |  |  |
| `updated_at` | timestamp | ya |  |  |

## `usulan_dokumen`

| Kolom | Tipe | Null | Relasi | Keterangan |
|---|---|---|---|---|
| `id` | bigint(20) unsigned |  | PK |  |
| `usulan_id` | bigint(20) unsigned |  | → `usulan_psn.id` |  |
| `sif_lampiran_id` | bigint(20) unsigned | ya |  | usulan_psn_attachments.id di SIF |
| `jenis` | varchar(30) |  |  | PDF_USULAN\|SURAT_PENGUSULAN\|LAMPIRAN |
| `judul` | varchar(255) | ya |  |  |
| `nama_berkas` | varchar(255) | ya |  |  |
| `url` | varchar(1000) | ya |  | lokasi berkas di PSI |
| `ukuran` | bigint(20) unsigned | ya |  |  |
| `sha256` | varchar(64) | ya |  |  |
| `review_status_sif` | varchar(20) | ya |  | review_status lampiran di SIF: pending\|sesuai\|perlu_perbaikan |
| `created_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `updated_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `created_at` | timestamp | ya |  |  |
| `updated_at` | timestamp | ya |  |  |

## `usulan_jalur_kritis`

| Kolom | Tipe | Null | Relasi | Keterangan |
|---|---|---|---|---|
| `id` | bigint(20) unsigned |  | PK |  |
| `usulan_id` | bigint(20) unsigned |  | → `usulan_psn.id` |  |
| `urutan` | smallint(5) unsigned |  |  |  |
| `kode` | varchar(30) |  |  | ID langkah dari PSI |
| `kegiatan` | text |  |  |  |
| `target_selesai` | varchar(100) | ya |  | teks bebas PSI, mis. "Jul–Ags 2025" |
| `durasi_bulan` | decimal(6,1) | ya |  | jalur_kritis[].durasi SIF (bulan) |
| `strategi` | text | ya |  | jalur_kritis[].strategi SIF |
| `kanvas` | longtext | ya |  | posisi diagram SIF {x,y,w,h} |
| `sebelumnya` | longtext | ya |  | kode langkah pendahulu |
| `is_jalur_kritis` | tinyint(1) |  |  |  |
| `created_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `updated_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `created_at` | timestamp | ya |  |  |
| `updated_at` | timestamp | ya |  |  |

## `usulan_lokasi`

| Kolom | Tipe | Null | Relasi | Keterangan |
|---|---|---|---|---|
| `id` | bigint(20) unsigned |  | PK |  |
| `usulan_id` | bigint(20) unsigned |  | → `usulan_psn.id` |  |
| `provinsi_kode` | varchar(13) |  | → `ref_wilayah.kode` |  |
| `kabupaten_kode` | varchar(13) | ya | → `ref_wilayah.kode` |  |

## `usulan_monitoring`

| Kolom | Tipe | Null | Relasi | Keterangan |
|---|---|---|---|---|
| `id` | bigint(20) unsigned |  | PK |  |
| `usulan_id` | bigint(20) unsigned |  | → `usulan_psn.id` |  |
| `kunci_lembar` | varchar(64) |  |  | kelompok + nama ternormalisasi (+ urutan bila ganda) untuk impor ulang |
| `kelompok` | varchar(20) |  |  | USULAN_BARU\|PENDING (bagian A/B lembar) |
| `no_urut` | smallint(5) unsigned | ya |  |  |
| `status_usulan` | varchar(50) | ya |  | Usulan Baru\|Pending\|Lainnya\|Tidak Dinilai |
| `klaster_pkpn_id` | bigint(20) unsigned | ya | → `ref_klaster_pkpn.id` |  |
| `klaster_pkpn_teks` | varchar(255) | ya |  |  |
| `lokasi_teks` | varchar(255) | ya |  |  |
| `nilai_capex_teks` | varchar(255) | ya |  | isian asli (Rp miliar) |
| `kluster` | varchar(255) | ya |  | pengelompokan proyek sejenis, mis. Flyover/Underpass |
| `sumber_data` | text | ya |  | sumber/tautan data usulan (PSI Bappenas) |
| `catatan_psi` | text | ya |  |  |
| `target_2029` | varchar(100) | ya |  |  |
| `ada_surat_pengusulan` | tinyint(1) |  |  |  |
| `ada_formulir_pengusulan` | tinyint(1) |  |  |  |
| `dokumen_kajian` | varchar(255) | ya |  |  |
| `dokumen_lainnya` | text | ya |  |  |
| `kloter` | varchar(30) | ya |  |  |
| `status_pleno` | varchar(20) | ya |  | SUDAH_PLENO\|PENDALAMAN |
| `pic_penilai` | varchar(100) | ya |  |  |
| `ada_form_penilaian` | tinyint(1) |  |  |  |
| `ada_ringkasan_penilaian` | tinyint(1) |  |  |  |
| `ada_ppt` | tinyint(1) |  |  |  |
| `kriteria_utama` | varchar(20) | ya |  | LULUS\|GAGAL\|null; teks asli di kriteria_utama_teks |
| `kriteria_utama_teks` | varchar(100) | ya |  |  |
| `kriteria_pendukung_persen` | decimal(6,2) | ya |  |  |
| `kriteria_kesiapan_persen` | decimal(6,2) | ya |  |  |
| `kriteria_tambahan_persen` | decimal(6,2) | ya |  |  |
| `nilai_mca_persen` | decimal(6,2) | ya |  |  |
| `status_mca` | varchar(20) | ya |  | SELESAI\|BELUM_MULAI |
| `catatan_penilaian` | text | ya |  | catatan tambahan / tautan hasil penilaian |
| `rekomendasi` | text | ya |  |  |
| `surat_deputi` | tinyint(1) |  |  |  |
| `surat_menteri` | tinyint(1) |  |  |  |
| `masuk_rkp` | tinyint(1) |  |  |  |
| `kunjungan_lapangan` | tinyint(1) |  |  |  |
| `kunjungan_waktu` | varchar(100) | ya |  |  |
| `kunjungan_pic` | varchar(100) | ya |  |  |
| `data_asli` | longtext | ya |  | seluruh sel baris lembar (audit, termasuk kolom tanpa judul) |
| `created_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `updated_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `created_at` | timestamp | ya |  |  |
| `updated_at` | timestamp | ya |  |  |
| `deleted_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `deleted_at` | timestamp | ya |  |  |

## `usulan_psi`

| Kolom | Tipe | Null | Relasi | Keterangan |
|---|---|---|---|---|
| `id` | bigint(20) unsigned |  | PK |  |
| `usulan_id` | bigint(20) unsigned |  | → `usulan_psn.id` |  |
| `psi_id` | varchar(64) |  |  | ID usulan di aplikasi PSI |
| `surat_id` | bigint(20) unsigned | ya | → `usulan_surat.id` |  |
| `versi` | int(10) unsigned |  |  | versi isian PSI terakhir yang diterima |
| `status_psi` | varchar(20) |  |  | DIAJUKAN\|DIREVISI\|DITARIK (status di aplikasi PSI) |
| `status_sif` | varchar(20) | ya |  | usulan_psns.status di SIF: submitted\|under_review\|pmo_assessed\|revision_needed\|approved\|rejected |
| `sudah_dinilai_sif` | tinyint(1) | ya |  | sudah_dinilai pada daftar SIF (GET /) |
| `diajukan_at` | timestamp | ya |  | waktu pengajuan di PSI |
| `diterima_at` | timestamp | ya |  | pertama kali diterima SIRENDA |
| `diperbarui_at` | timestamp | ya |  | versi terakhir diterima SIRENDA |
| `perlu_tinjau_ulang` | tinyint(1) |  |  | PSI mengirim versi baru setelah penilaian FINAL |
| `instansi_pengusul` | varchar(255) | ya |  |  |
| `jenis_instansi` | varchar(100) | ya |  |  |
| `sektor` | varchar(255) | ya |  |  |
| `klaster_teks` | varchar(255) | ya |  | klaster sebagaimana dikirim PSI |
| `jenis_psn` | varchar(100) | ya |  |  |
| `kontak` | longtext | ya |  |  |
| `profil_psn` | longtext | ya |  | profil_psn SIF: pemrakarsa, penanggung_jawab, sumber_pembiayaan, nilai_investasi_miliar, provinsi[] |
| `infomemo` | longtext | ya |  | data_umum.infomemo SIF (profil proyek) |
| `tujuan` | text | ya |  |  |
| `sasaran` | text | ya |  |  |
| `lingkup_pekerjaan_html` | longtext | ya |  |  |
| `rincian_lain` | longtext | ya |  | [{judul, isi_html}] bagian rincian lain dari PSI |
| `penjelasan_jalur_kritis_html` | longtext | ya |  |  |
| `diagram_jalur_kritis_url` | varchar(1000) | ya |  |  |
| `diagram_jalur_kritis` | longtext | ya |  | kesiapan.jalur_kritis_anotasi[] (kanvas SIF) |
| `struktur_kelembagaan` | longtext | ya |  | kesiapan.struktur_kelembagaan {pihak[], relasi[]} (kanvas SIF) |
| `kesiapan_lain` | longtext | ya |  | [{judul, isi_html}] |
| `peringatan_impor` | longtext | ya |  | nilai yang tidak dapat dipetakan ke referensi SIRENDA |
| `payload_terakhir` | longtext | ya |  | payload mentah terakhir (audit) |
| `kirim_status` | varchar(20) |  |  | BELUM\|TERKIRIM\|GAGAL |
| `kirim_terakhir_at` | timestamp | ya |  |  |
| `putaran` | tinyint(3) unsigned |  |  | putaran pengajuan; naik saat diajukan ulang setelah hasil terkirim |
| `putaran_mulai_at` | timestamp | ya |  | awal putaran berjalan; NULL = putaran pertama |
| `kirim_percobaan` | int(10) unsigned |  |  |  |
| `created_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `updated_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `created_at` | timestamp | ya |  |  |
| `updated_at` | timestamp | ya |  |  |
| `deleted_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `deleted_at` | timestamp | ya |  |  |

## `usulan_psn`

| Kolom | Tipe | Null | Relasi | Keterangan |
|---|---|---|---|---|
| `id` | bigint(20) unsigned |  | PK |  |
| `legacy_id` | int(10) unsigned | ya |  |  |
| `tahun_rkp` | smallint(5) unsigned |  |  |  |
| `nama` | text |  |  |  |
| `klaster_id` | bigint(20) unsigned | ya | → `ref_klaster.id` |  |
| `unit_kerja_id` | bigint(20) unsigned | ya | → `ref_unit_kerja.id` |  |
| `pengusul_instansi_id` | bigint(20) unsigned | ya | → `ref_instansi.id` |  |
| `pengusul_teks` | varchar(255) | ya |  |  |
| `jenis_pengusul` | varchar(20) | ya |  | KL\|PEMDA\|BUMN_SWASTA |
| `is_infrastruktur` | tinyint(1) |  |  |  |
| `nilai_investasi_rp` | decimal(24,2) | ya |  |  |
| `psn_id` | bigint(20) unsigned | ya | → `psn.id` |  |
| `status` | varchar(20) |  |  | DIAJUKAN\|DINILAI\|DITETAPKAN\|DITOLAK |
| `created_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `updated_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `created_at` | timestamp | ya |  |  |
| `updated_at` | timestamp | ya |  |  |
| `deleted_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `deleted_at` | timestamp | ya |  |  |

## `usulan_rekomendasi`

| Kolom | Tipe | Null | Relasi | Keterangan |
|---|---|---|---|---|
| `id` | bigint(20) unsigned |  | PK |  |
| `usulan_id` | bigint(20) unsigned |  | → `usulan_psn.id` |  |
| `penilaian_id` | bigint(20) unsigned | ya | → `penilaian.id` |  |
| `pleno_usulan_id` | bigint(20) unsigned | ya | → `pleno_usulan.id` |  |
| `rekomendasi` | varchar(30) |  |  | DIREKOMENDASIKAN\|DIPERTIMBANGKAN\|TIDAK_DIREKOMENDASIKAN\|DITOLAK |
| `catatan` | text | ya |  |  |
| `nomor_dokumen` | varchar(150) | ya |  |  |
| `tanggal` | date |  |  |  |
| `status` | varchar(20) |  |  | DRAFT\|FINAL |
| `ditetapkan_oleh` | bigint(20) unsigned | ya | → `users.id` |  |
| `ditetapkan_at` | timestamp | ya |  |  |
| `created_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `updated_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `created_at` | timestamp | ya |  |  |
| `updated_at` | timestamp | ya |  |  |
| `deleted_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `deleted_at` | timestamp | ya |  |  |

## `usulan_surat`

| Kolom | Tipe | Null | Relasi | Keterangan |
|---|---|---|---|---|
| `id` | bigint(20) unsigned |  | PK |  |
| `psi_surat_id` | varchar(64) |  |  | ID surat di aplikasi PSI |
| `nomor` | varchar(150) | ya |  |  |
| `sifat` | varchar(50) | ya |  |  |
| `lampiran` | varchar(150) | ya |  |  |
| `tempat` | varchar(100) | ya |  |  |
| `tanggal` | date | ya |  |  |
| `ditujukan_kepada` | text | ya |  |  |
| `perihal` | text | ya |  |  |
| `instansi_pengusul` | varchar(255) | ya |  |  |
| `created_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `updated_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `created_at` | timestamp | ya |  |  |
| `updated_at` | timestamp | ya |  |  |
| `deleted_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `deleted_at` | timestamp | ya |  |  |

## `usulan_tinjauan_lampiran`

| Kolom | Tipe | Null | Relasi | Keterangan |
|---|---|---|---|---|
| `id` | bigint(20) unsigned |  | PK |  |
| `usulan_id` | bigint(20) unsigned |  | → `usulan_psn.id` |  |
| `sif_lampiran_id` | bigint(20) unsigned |  |  | usulan_psn_attachments.id di SIF |
| `review_status` | varchar(20) |  |  | pending\|sesuai\|perlu_perbaikan (attachment_reviews[].review_status) |
| `review_note` | text | ya |  | maks. 5.000 karakter |
| `created_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `updated_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `created_at` | timestamp | ya |  |  |
| `updated_at` | timestamp | ya |  |  |

## `usulan_titik`

| Kolom | Tipe | Null | Relasi | Keterangan |
|---|---|---|---|---|
| `id` | bigint(20) unsigned |  | PK |  |
| `usulan_id` | bigint(20) unsigned |  | → `usulan_psn.id` |  |
| `jenis` | varchar(10) |  |  | TITIK\|GARIS |
| `nama` | varchar(255) |  |  | Nama lokasi, mis. Bendung utama, Seksi 1 Ruas A-B |
| `koordinat` | longtext |  |  | larik [lintang, bujur]; TITIK = 1 pasang, GARIS >= 2 pasang berurutan |
| `keterangan` | varchar(500) | ya |  |  |
| `sumber` | varchar(10) |  |  | SIF\|MANUAL |
| `created_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `updated_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `created_at` | timestamp | ya |  |  |
| `updated_at` | timestamp | ya |  |  |
| `deleted_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `deleted_at` | timestamp | ya |  |  |

## `usulan_tonggak_kritis`

| Kolom | Tipe | Null | Relasi | Keterangan |
|---|---|---|---|---|
| `id` | bigint(20) unsigned |  | PK |  |
| `usulan_id` | bigint(20) unsigned |  | → `usulan_psn.id` |  |
| `urutan` | smallint(5) unsigned |  |  |  |
| `kode` | varchar(30) |  |  | Kode katalog evaluasi_status.milestone (FISIK/NON_FISIK), mis. FS, KKPR, PENLOK, GROUNDBREAKING |
| `nama_lain` | varchar(255) | ya |  | Nama tonggak untuk kode LAIN/LAIN_NF |
| `is_kritis` | tinyint(1) |  |  | Tonggak berada di jalur kritis (keterlambatan menggeser mulai konstruksi) |
| `sebelumnya` | longtext | ya |  | Kode tonggak pendahulu (finish-to-start) |
| `target_tanggal` | date | ya |  | Rencana selesai |
| `realisasi_tanggal` | date | ya |  | Tanggal selesai aktual |
| `status` | varchar(10) |  |  | SELESAI\|PROSES\|BELUM\|NA (evaluasi_status.status_milestone) |
| `pic` | varchar(255) | ya |  | Penanggung jawab (instansi/unit) |
| `keterangan` | text | ya |  | Kendala, dokumen bukti, atau catatan |
| `created_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `updated_by` | bigint(20) unsigned | ya | → `users.id` |  |
| `created_at` | timestamp | ya |  |  |
| `updated_at` | timestamp | ya |  |  |

## `v_kegiatan_progres` (view)

| Kolom | Tipe | Null | Relasi | Keterangan |
|---|---|---|---|---|
| `kegiatan_id` | bigint(20) unsigned |  |  |  |
| `psn_id` | bigint(20) unsigned |  |  |  |
| `nama` | text |  |  |  |
| `is_critical_path` | tinyint(1) |  |  |  |
| `tahun` | smallint(5) unsigned |  |  |  |
| `periode` | varchar(10) |  |  | TAHUNAN\|TRIWULAN\|BULANAN |
| `periode_ke` | tinyint(3) unsigned |  |  |  |
| `target_persen` | decimal(7,2) | ya |  | rencana progres fisik kumulatif (%) |
| `realisasi_persen` | decimal(7,2) | ya |  | realisasi progres fisik kumulatif (%) |
| `deviasi_pp` | decimal(8,2) | ya |  |  |
| `pagu_rp` | decimal(24,2) | ya |  |  |
| `realisasi_anggaran_rp` | decimal(24,2) | ya |  |  |
| `dilaporkan_at` | timestamp /* mariadb-5.3 */ | ya |  |  |

## `v_psn_ringkas` (view)

| Kolom | Tipe | Null | Relasi | Keterangan |
|---|---|---|---|---|
| `psn_id` | bigint(20) unsigned |  |  |  |
| `kode_psn` | varchar(50) | ya |  | mis. DP.1-2026.1-01 |
| `nama` | text |  |  |  |
| `klaster_id` | bigint(20) unsigned | ya |  |  |
| `klaster_kode` | varchar(10) | ya |  |  |
| `klaster_nama` | varchar(150) | ya |  |  |
| `klaster_pkpn_id` | bigint(20) unsigned | ya |  |  |
| `kategori` | varchar(4) |  |  |  |
| `status_psn_id` | bigint(20) unsigned | ya |  |  |
| `status_psn_nama` | varchar(150) | ya |  |  |
| `tahap` | varchar(20) | ya |  | PERENCANAAN\|TRANSAKSI\|KONSTRUKSI\|OPERASI -- pemetaan Tahapan Status dashboard |
| `is_aktif` | int(4) |  |  |  |
| `nilai_investasi_rp` | decimal(24,2) | ya |  |  |
| `investasi_anomali` | tinyint(1) |  |  |  |
| `tahun_selesai` | smallint(5) unsigned | ya |  |  |
| `provinsi_kode_list` | mediumtext | ya |  |  |
| `unit_kerja_id_list` | mediumtext | ya |  |  |
| `sumber_dana_id_list` | mediumtext | ya |  |  |
| `updated_at` | timestamp | ya |  |  |
