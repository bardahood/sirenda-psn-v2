# Kamus Indikator Dashboard Monev PSN

Semua ambang dan bobot dibaca dari `config/psn_dashboard.php`. Angka per cut-off selalu dibaca dari tabel `snapshot_*` (dibekukan oleh `php artisan psn:snapshot {YYYY-MM}`). Pembanding "Δ" = cut-off terbit sebelumnya.

## Status otomatis

| Status | Aturan | Warna |
|---|---|---|
| On Track | deviasi (realisasi − rencana) > −5 pp | `green-600` |
| Berisiko | −20 pp ≤ deviasi ≤ −5 pp | `amber-600` |
| Terlambat | deviasi < −20 pp | `red-600` |
| Tanpa data | tidak ada pembaruan realisasi > 35 hari sebelum tanggal cut-off | `slate-500` |

Batas dibaca persis: deviasi −5 = Berisiko; deviasi −20 = Berisiko; deviasi −20,01 = Terlambat.

Level risiko residual: skor = kemungkinan (1–5) × dampak (1–5). Rendah 1–4, Sedang 5–9, Tinggi 10–16, Sangat Tinggi 17–25. Risiko yang hanya memiliki label (data lama) memakai label tersebut apa adanya.

Status selalu ditampilkan sebagai badge berlabel, tidak pernah warna saja.

## Cara snapshot menghitung progres (`App\Services\SnapshotService`)

1. **Baris acuan per KP/RO** pada tahun cut-off: baris BULANAN/TRIWULAN terakhir yang periodenya ≤ bulan cut-off. Bila tidak ada, dipakai baris TAHUNAN.
2. **Rencana dan realisasi (%)**:
   - (a) memakai `target_persen` dan `realisasi_persen` bila keduanya ada;
   - (b) bila tidak ada, realisasi = `realisasi_1 ÷ target_1 × 100`. Rencana untuk baris TAHUNAN diasumsikan linear (bulan ÷ 12 × 100) bila `snapshot.rencana_linear_jika_kosong = true`, dan 100% untuk baris periodik. *(Asumsi Q-04)*
3. **Realisasi hanya dihitung bila `dilaporkan_at` terisi.** Data lama menyimpan isian kosong sebagai 0, dan nilai itu tidak dibaca sebagai realisasi 0%.
4. **Progres PSN** = rata-rata KP/RO, tertimbang pagu bila semua KP/RO berpagu (`snapshot.bobot_progres_kegiatan`). Jika tidak, dipakai rata-rata sederhana.
5. **RO tercapai** = realisasi ≥ rencana pada baris acuan. *(Asumsi Q-05)*
6. **Anggaran**: pagu dan realisasi dari baris TAHUNAN. Bila tidak ada, pagu = Σ seluruh periode dan realisasi = Σ periode ≤ cut-off.
7. **Risiko residual** = level aktual pemantauan terakhir dengan tanggal ≤ cut-off. Bila belum ada pemantauan, dipakai level harapan.
8. PSN yang dihapus sebelum cut-off tidak masuk snapshot. PSN berstatus "Keluar dari PSN" masuk dengan `is_aktif = false`.
9. Snapshot membekukan keadaan basis data **pada saat dibangun**. Bangun dan terbitkan snapshot segera setelah batas pengisian.

## Kartu KPI

| Kode | Nama | Rumus | Sumber | Δ |
|---|---|---|---|---|
| K1 | Total PSN | COUNT seluruh PSN tercatat pada cut-off (RKP dan Permenko, termasuk yang berstatus Keluar PSN) sesuai filter; rincian `aktif` (`ref_status_psn.is_aktif`) dan `keluar` ditampilkan di keterangan kartu. Indikator lain tetap hanya menghitung PSN aktif | `snapshot_psn` (semua baris), `snapshot_psn.is_aktif` | % (naik = hijau) |
| K2 | Total Investasi | Σ Indikasi Pendanaan per sumber dana (SIRENDA `psn_pendanaan.nilai`) PSN aktif, dalam Rp triliun 1 desimal; PSN yang belum merinci indikasi belum terhitung (`investasi.k2_sumber = indikasi`; pilihan `nilai_investasi` memakai Σ `nilai_investasi_rp` tanpa `investasi_anomali`) | `snapshot_psn.indikasi_pendanaan_rp` | % |
| K3 | Progres Fisik Rata-rata | tertimbang: Σ(progres × investasi) ÷ Σ investasi; sederhana: rata-rata progres (`k3_metode`) | `snapshot_psn.progres_realisasi_persen` | pp |
| K4 | Risiko Kritis | COUNT PSN dengan status Terlambat ATAU risiko residual ≥ Tinggi | `snapshot_psn.is_kritis` | % (**turun = hijau**) |

## Panel

| Kode | Nama | Rumus | Sumber |
|---|---|---|---|
| P1 | Distribusi Klaster | COUNT PSN per klaster; 8 teratas (`p1_top_n`) + "Lainnya" | `snapshot_psn.klaster_id` |
| P2 | Progres Fisik vs Target | realisasi tertimbang vs rencana s.d. bulan cut-off | `snapshot_psn` |
| P3 | Realisasi Anggaran | Σ realisasi ÷ Σ pagu tahun berjalan. Per KP/RO: isian bulanan yang sudah dilaporkan diutamakan; Target/Realisasi Anggaran bulanan di form SIRENDA bersifat kumulatif, jadi dipakai isian bulan terakhir s.d. cut-off (`snapshot.anggaran_bulanan_kumulatif`); bila tidak ada, nilai TAHUNAN, lalu TRIWULAN. Pagu = target anggaran tahunan, atau target anggaran kumulatif terbesar bila tahunan kosong | `snapshot_psn.pagu_rp`, `realisasi_anggaran_rp` |
| P4 | RO Tercapai | COUNT RO tercapai ÷ COUNT RO tahun berjalan | `snapshot_kegiatan.is_tercapai` |
| P5 | Tren Bulanan | rencana vs realisasi kumulatif Jan–Des per cut-off terbit | `snapshot_psn` lintas cut-off |
| P6 | Sumber Pendanaan | Σ investasi per skema (APBN, APBD, KPBU, Lainnya); PSN multi-sumber tanpa rincian nilai dihitung penuh di tiap skema, dan ini dijelaskan di tooltip | `psn_sumber_dana`, `skema_dana` |
| P7 | Peta Sebaran | COUNT PSN per provinsi; PSN multi-lokasi dihitung di tiap provinsi (tooltip) | `snapshot_psn.provinsi_kode` |
| P8 | Kontribusi Trisula | **Metodologi belum ditetapkan**: komponen placeholder dengan penanda | `trisula`, `trisula_target` |

## Ikhtisar Portofolio (Dashboard, tampilan bawaan)

Tampilan gaya paparan Bahan Rapat Tim Koordinasi PSN (16 November 2026). Endpoint `GET /api/v1/dashboard/ikhtisar`, layanan `App\Services\IkhtisarPortofolioService`, pengaturan `psn_dashboard.ikhtisar`. Tab kedua, **Pemantauan Pelaksanaan** (`/dashboard/pelaksanaan`), dijelaskan di bagian berikut.

| Kode | Indikator | Definisi |
|---|---|---|
| K5 | PKPN | Jumlah PSN aktif berkategori PKPN, Σ nilai investasinya, dan porsinya terhadap total investasi PSN aktif. Δ % terhadap cut-off sebelumnya. Kategori PKPN = klaster PKPN terisi di SIRENDA (asumsi `kategori_pkpn_dari_klaster_pkpn`). |
| IKH_RKP | Perjalanan Daftar PSN dalam RKP | Permenko 12/2024 (228), Perpres 79/2025, Perpres 117/2025 (267) = angka dokumen resmi di config. **Perpres 68/2026** = jumlah PSN bersumber RKP (`psn.sumber_input` = 1) pada cut-off, termasuk yang kini keluar (dokumen: 298). **R-RKP 2027** = daftar tersebut − PSN Keluar dari PSN di SIRENDA − indikasi Dikeluarkan di menu Evaluasi + usulan PSN baru berekomendasi DIREKOMENDASIKAN berstatus FINAL (tahun RKP evaluasi). Tidak mengikuti filter global. |
| IKH_SKEMA | Porsi Skema Pendanaan | Σ investasi PSN aktif per kelompok saling lepas: **APBN/APBD** (hanya kode DANA A/B), **Non-APBN** (tanpa A/B), **APBN & Non-APBN** (campuran), Belum ada data (tanpa sumber dana). Persen terhadap Σ investasi. Baris **Rincian nominal per sumber** = Σ `psn_sumber_dana.nilai_rp` (nominal per sumber dana dari SIRENDA `psn_pendanaan.nilai`) dipisah APBN/APBD vs Non-APBN, hanya PSN yang Σ nominalnya ≤ nilai investasi + 1% (PSN yang menulis total investasi di setiap sumber dihitung "tidak konsisten"). |
| IKH_WILAYAH | Sebaran menurut Wilayah | PSN aktif per wilayah (Sumatera, Jawa, Kalimantan, Sulawesi, Bali & Nusa Tenggara, Maluku & Papua). PSN yang lokasinya di ≥ 2 wilayah atau tanpa lokasi masuk **Nasional & Lintas Pulau**, sehingga Σ wilayah = jumlah PSN. Ditampilkan juga jumlah PKPN dan Σ investasi. |
| IKH_SELESAI | PSN Selesai menurut Kebutuhan Status | PSN aktif berstatus Kumulatif Proyek Selesai, dikelompokkan dari isian K/L "Kebutuhan Status PSN" di SIRENDA (`psn_kebutuhan` jenis B → `psn_evaluasi_status`) dengan pola teks di config: pola **Tidak lagi memerlukan** diuji lebih dulu, lalu **Masih memerlukan**; teks lain atau kosong = **Perlu konfirmasi**. Isian D1 menu Evaluasi (bila diisi) didahulukan, sama dengan aturan D1 efektif di menu Evaluasi (ditandai "D1 Evaluasi"). Penggolongan teks: `App\Support\Evaluasi\KebutuhanStatus`. |
| IKH_STATUS | Status Tahapan & Target Selesai | PSN aktif per status tahapan SIRENDA (Penyiapan, Transaksi, Konstruksi, Beroperasi sebagian, Kumulatif selesai, Belum ada data) + jumlah Keluar dari PSN. Target selesai PSN yang belum Kumulatif Selesai dibanding batas RPJMN 2029: s.d. 2027, 2028–2029, > 2029, belum diisi. |

## Pemantauan Pelaksanaan (Dashboard, tab kedua)

Tampilan pengambilan keputusan pimpinan atas PSN aktif. Endpoint `GET /api/v1/dashboard/pelaksanaan`, layanan `App\Services\PemantauanPelaksanaanService`, pengaturan `psn_dashboard.pelaksanaan`. Seluruh filter global berlaku. Panel P1, P6, P7, P8, Direktorat, RO kritis, Tahapan, dan Timeline DP tidak lagi ditampilkan di sini; endpoint lamanya tetap tersedia (PDF Ringkasan Eksekutif).

| Kode | Nama | Rumus | Sumber |
|---|---|---|---|
| PL_AKTIF | PSN Aktif | COUNT PSN aktif; rincian melapor dan Tanpa data. Δ % | `snapshot_psn` |
| PL_PROGRES | Progres Fisik vs Rencana | realisasi dan rencana rata-rata tertimbang investasi (metode K3) atas PSN yang memiliki keduanya; deviasi = realisasi − rencana; status memakai ambang On Track/Berisiko/Terlambat. Δ pp realisasi | `snapshot_psn` |
| PL_SERAPAN | Serapan Anggaran | Σ realisasi anggaran ÷ Σ pagu tahun berjalan (sama dengan P3). Δ pp | `snapshot_psn` |
| PL_KRITIS | PSN Kritis | sama dengan K4. Δ % (turun = hijau) | `snapshot_psn.is_kritis` |
| PL_CAKUPAN | Cakupan Pelaporan | PSN aktif berstatus selain TANPA_DATA ÷ PSN aktif × 100. Δ pp | `snapshot_psn.status_progres` |
| PL_KURVA | Kurva S Realisasi Anggaran | Per cut-off terbit tahun berjalan: Σ `rencana_anggaran_rp` (Target Anggaran kumulatif s.d. bulan) dan Σ `realisasi_anggaran_rp` PSN aktif dengan `pagu_rp` > 0, dibagi Σ `pagu_rp` PSN yang sama (%); nilai Rp di tooltip. Proyeksi realisasi Desember = realisasi terakhir + (realisasi terakhir − realisasi pertama) ÷ selisih bulan × sisa bulan, dibatasi 0–100. Satu titik: realisasi ÷ bulan sebagai laju | `snapshot_psn` lintas cut-off |
| PL_KUADRAN | Peta Prioritas | titik = PSN aktif dengan `deviasi_pp` dan investasi > 0; x = deviasi, y = investasi (log), ukuran = isu terbuka; garis x = `on_track_min_deviasi`, garis y = median investasi titik. "Besar dan tertinggal" = deviasi ≤ ambang dan investasi ≥ median | `snapshot_psn`, `isu` |
| PL_PERHATIAN | Daftar Perhatian Pimpinan | skor = Σ bobot alasan (`pelaksanaan.prioritas.bobot`): status Terlambat/Berisiko/Tanpa data, risiko residual Sangat Tinggi/Tinggi, ada isu di KP/RO critical path, isu terbuka ≥ `isu_banyak_min`, ditambah bobot investasi × persentil investasi. Hanya PSN dengan ≥ 1 alasan selain investasi; 10 teratas, skor menurun lalu nama menaik. Penanggung jawab = `psn_kelembagaan` peran PENANGGUNG_JAWAB urutan pertama | `snapshot_psn`, `isu`, `psn_kelembagaan` |
| PL_MATRIKS | Status per Klaster | COUNT PSN aktif per klaster × status; `matriks_top_n` klaster terbanyak, sisanya "Lainnya". Klik sel = filter klaster + status | `snapshot_psn` |
| PL_KEPATUHAN | Kepatuhan Pelaporan per K/L | per K/L induk (filter `kl`): PSN aktif melapor ÷ PSN aktif K/L; PSN multi-K/L dihitung di tiap K/L. Melapor = ada pembaruan ≤ `tanpa_data_hari` (35) hari sebelum tanggal cut-off. Urut jumlah PSN menurun, nama menaik | `snapshot_psn.unit_kerja_id` |
| PL_HAMBATAN | Hambatan Utama | isu status ≠ SELESAI milik PSN aktif terfilter, dikategorikan dengan pola `pelaksanaan.kategori_isu` atas uraian + kebutuhan dukungan (pola pertama yang cocok; tidak cocok = Lainnya), dipisah pada PSN kritis (K4) dan PSN lain. **Dibaca dari register isu terkini**, tidak dibekukan per cut-off | `isu` |
| PL_PERGERAKAN | Pergerakan Status | status progres tiap PSN aktif dibanding cut-off terbit sebelumnya: Membaik/Memburuk (On Track > Berisiko > Terlambat), Tetap, Mulai melapor (dari TANPA_DATA), Berhenti melapor (ke TANPA_DATA), Baru tercatat. Sorotan: memburuk lalu berhenti melapor, investasi terbesar dulu, `pergerakan_top_n` | `snapshot_psn` dua cut-off |

## Peringatan Dini (Dashboard, tab ketiga)

Endpoint `GET /api/v1/dashboard/ews`, layanan `App\Services\EwsService`, pengaturan `psn_dashboard.ews`, rincian di `docs/ews-kpi-waktu.md`. Seluruh filter global berlaku.

| Kode | Indikator | Rumus |
|---|---|---|
| EWS_LEVEL | Level EWS (Hijau/Kuning/Oranye/Merah) | level tertinggi dari aturan: progres di bawah rencana, tidak ada pembaruan, jadwal mundur/melewati target, milestone terlambat, risiko tinggi, isu lewat tenggat, tindak lanjut lewat target; ≥ 3 Oranye = Merah |
| EWS_WAKTU | KPI Waktu | rencana selesai (31 Des tahun selesai) vs perkiraan selesai (D3 Evaluasi, atau proyeksi linier laju progres fisik); deviasi dalam bulan |
| EWS_MILESTONE | Capaian milestone | milestone B3 Evaluasi terbaru: Selesai ÷ seluruh (tanpa N/A); terlambat = belum Selesai dan tanggal lewat |
| EWS_PEMICU, EWS_DAFTAR, EWS_MUNDUR | Panel | lihat `docs/ews-kpi-waktu.md` |

## Manfaat & Dampak (Dashboard, tab keempat)

Endpoint `GET /api/v1/dashboard/manfaat`, layanan `App\Services\ManfaatDampakService`, rincian di `docs/manfaat-dampak.md`. Seluruh filter global berlaku.

| Kode | Indikator | Rumus | Sumber |
|---|---|---|---|
| MD_TRISULA | Capaian Trisula | rata-rata min(realisasi ÷ target tahunan × 100, 100) indikator Trisula berdata pada tahun data | `trisula`, `trisula_target` (TAHUNAN) |
| MD_PENERIMA | Capaian Penerima Manfaat | rumus sama untuk indikator penerima manfaat | `penerima_manfaat`, `penerima_manfaat_target` |
| MD_BAIK | PSN capaian manfaat baik | PSN dengan rata-rata capaian ≥ 90% ÷ PSN berdata | idem |
| MD_DAMPAK | PSN dengan data dampak | PSN aktif dengan isian dampak (tahun ≤ tahun cut-off) | `dampak_psn` |
| MD_TENAGA_KERJA | Tenaga kerja terserap | Σ tenaga kerja konstruksi + operasi isian dampak terbaru | `dampak_psn` |
| MD_KATEGORI, MD_SEBARAN, MD_DAMPAK_ASPEK, MD_TERENDAH, MD_KLASTER | Panel | lihat `docs/manfaat-dampak.md` | |

Tahun data = tahun terbaru ≤ tahun cut-off yang sudah memiliki realisasi manfaat. Kelas capaian: Baik ≥ 90%, Perlu perhatian 60–<90%, Rendah < 60% (`psn_dashboard.matriks`).

## Komponen lain

- **RO Critical Path Berisiko:** 10 KP/RO dengan `is_critical_path` dan deviasi terburuk (`snapshot_kegiatan`).
- **Tahapan Status:** COUNT per `ref_status_psn.tahap` (Perencanaan, Transaksi, Konstruksi, Operasi/Selesai).
- **Aktivitas Terbaru:** `audit_log` terbaru sesuai cakupan akses pengguna.

## Kualitas data

- **Kelengkapan** = field wajib terisi ÷ field wajib × 100, per bagian profil (`field_wajib`).
- **Tepat waktu** = `pengisian_psn.diajukan_at` ≤ `periode_cutoff.tanggal_cutoff`.
- **Menunggu verifikasi** = `pengisian_psn.status = DIAJUKAN`.
- **Sektor tepat waktu** = jumlah direktorat pengampu yang **seluruh** PSN-nya diajukan ≤ tanggal cut-off ÷ jumlah direktorat yang mengampu PSN. Sementara, sektor = direktorat pengampu (Q-06).
- **Proyek belum diperbarui** = PSN aktif tanpa satu pun entri `audit_log` sejak cut-off sebelumnya. Bila belum ada cut-off sebelumnya, dipakai jendela 35 hari sebelum cut-off. Turun berarti membaik.
- **Bagian profil** (heatmap): Gambaran Umum (7 field `psn`), 12 item narasi `TYIT`, dan 5 data relasi (lokasi, sumber dana, unit pengampu, KP/RO, risiko). Masing-masing diatur di `psn_dashboard.field_wajib`.

## Penilaian usulan PSN

- **Gate** KU1–KU3 (Ya/Tidak): satu "Tidak" → rekomendasi **DITOLAK** berapa pun nilainya.
- **Skor komponen** = Σ skor ÷ (3 × jumlah sub-kriteria yang berlaku) × 100.
- **Nilai akhir** = 0,35·Pendukung + 0,35·Kesiapan + 0,15·Lokasi + 0,15·Trisula.
- Ambang Direkomendasikan/Dipertimbangkan: **belum ditetapkan** (`penilaian.ambang`). Selama ambang belum diisi, rekomendasi untuk usulan yang lolos gate adalah "Ambang rekomendasi belum ditetapkan".
- n = jumlah sub-kriteria yang **berlaku**: KP4/KP5/KP6 hanya untuk pengusul K/L, Pemda, atau BUMN/swasta; KK3/KK4 hanya untuk usulan infrastruktur. Skor komponen dan nilai akhir baru dihitung bila semua sub-kriteria yang berlaku sudah dinilai. Bobot komponen yang kosong tidak dialihkan ke komponen lain.
- Sub-kriteria Lokasi (KL1) dan Trisula (KT1) masih berupa butir sementara (Q-10).
- Penilaian yang gugur di gate boleh ditetapkan FINAL walau sub-kriteria lain belum diisi. Penilaian lain harus lengkap dulu.

## Ringkasan Pimpinan (Dashboard, tab pertama; docs/ringkasan-pimpinan.md)

Tidak ada rumus baru: seluruh angka diambil dari Laporan Presiden, Peringatan Dini, dan Critical Path pada cut-off & filter yang sama.

| Kode | Indikator | Rumus | Sumber |
|---|---|---|---|
| PIM_KARTU | Angka utama | Kartu dipilih/diurutkan di `ringkasan_pimpinan.kartu`: K1, K2, P2 (nada dari status deviasi), P3, K4, PSN EWS Merah+Oranye, butir CP Terlambat, isu perlu keputusan, PSN selesai/siap diresmikan | `snapshot_psn`, `snapshot_critical_path`, `isu` |
| PIM_PESAN | Pesan kunci | Pokok-pokok Laporan Presiden + satu kalimat Peringatan Dini + satu kalimat Critical Path; maks. `pesan_maks` | sda |
| PIM_KEPUTUSAN | Isu perlu keputusan pimpinan | Isu terbuka berisi kebutuhan dukungan; PSN kritis, critical path, lewat tenggat, investasi terbesar, nama; 1 isu per PSN | `isu`, `snapshot_psn` |
| PIM_PERHATIAN | PSN perlu perhatian | PSN EWS Merah/Oranye ∪ PSN dengan CP Terlambat/Berisiko; Merah, Oranye, lainnya; CP terlambat, berisiko menurun; nama menaik | EWS, `snapshot_critical_path` |
| PIM_KLASTER | Status PSN per klaster | PSN aktif per klaster resmi menurut status progres; PSN kritis; isu terbuka | `snapshot_psn`, `isu` |
| PIM_RESMI | Selesai / siap diresmikan | Selesai dengan target tahun cut-off, lalu progres fisik ≥ `laporan_presiden.siap_resmi_persen`; investasi menurun | `snapshot_psn` |

## Critical Path Pelaksanaan (Dashboard, tab Critical Path; docs/critical-path-dashboard.md)

| Kode | Indikator | Rumus | Sumber |
|---|---|---|---|
| CP_STATUS | Status butir critical path | Jadwal bulanan: deviasi = bulan terealisasi − bulan terjadwal s.d. cut-off; Selesai (semua terealisasi), Belum mulai, Terlambat (≤ −2 bln atau akhir lewat), Berisiko (≤ −1 bln), Sesuai. Tanpa jadwal: status progres KP/RO | `snapshot_critical_path` (`kegiatan_jadwal`, `snapshot_kegiatan`) |
| CP_DAFTAR | Critical path perlu penanganan | Butir Terlambat lalu Berisiko; deviasi bulan, lalu pp terburuk; nama PSN/kegiatan menaik | `snapshot_critical_path`, `isu` |
| CP_PSN | PSN dengan critical path bermasalah | PSN dengan ≥ 1 butir Terlambat/Berisiko; urut jumlah Terlambat, Berisiko menurun, nama menaik | `snapshot_critical_path` |
| CP_KLASTER | Status critical path per klaster | Jumlah butir per status per klaster; jumlah menurun, nama menaik | `snapshot_critical_path` |
| CP_ISU | Isu penghambat critical path | Isu selain Selesai yang tertaut ke butir critical path; lewat tenggat dulu, tenggat terdekat | `isu` |

## Jalur Kritis Tahap Perencanaan (menu Perencanaan; docs/jalur-kritis-perencanaan.md)

| Kode | Indikator | Rumus | Sumber |
|---|---|---|---|
| JKP_KESIAPAN | Kesiapan tonggak kritis | Σ tonggak kritis Selesai ÷ Σ tonggak kritis (tanpa N/A) × 100 | `usulan_tonggak_kritis` |
| JKP_TERLAMBAT | Tonggak kritis terlambat | Jumlah tonggak kritis belum Selesai/N/A dengan target < hari ini | `usulan_tonggak_kritis` |
| JKP_PRAKIRAAN_MULAI | Prakiraan mulai konstruksi/pelaksanaan | Prakiraan selesai tonggak Groundbreaking/Peluncuran = maks(target, hari ini bila lewat, prakiraan pendahulu) | `usulan_tonggak_kritis` |
| JKP_KU3 | Uji KU3 | Tahun target mulai dan tahun prakiraan mulai ≤ `batas_mulai_tahun` (2029) | `jalur_kritis_perencanaan` |
| JKP_STATUS | Status jalur kritis usulan | Belum disusun → Siap dimulai → Ada tonggak terlambat → Berisiko KU3 → Sesuai jadwal (dicek berurutan) | `usulan_tonggak_kritis` |

## Gap Analisis & Capaian Trisula (menu Evaluasi; docs/gap-analisis.md)

| Kode | Indikator | Rumus | Sumber |
|---|---|---|---|
| GA_RO | Rasio Rincian Output | Σ realisasi ÷ Σ target volume RO berpasangan (target > 0, realisasi terisi) × 100; tidak dibatasi 100% | `snapshot_kegiatan` |
| GA_ANGGARAN | Rasio Anggaran | realisasi ÷ rencana anggaran s.d. cut-off × 100 (rencana > 0) | `snapshot_psn` |
| GA_TRISULA_{KOLOM} | Rasio Capaian Trisula per kolom | rata-rata (realisasi ÷ target tahunan × 100) indikator berpasangan pada kolom CAPEX/OPEX APBN & non-APBN, Kemiskinan Domestik/Asing, SDM | `trisula`, `trisula_target` (TAHUNAN), `trisula_kolom_gap` |
| GA_KATEGORI | Kategori gap | Tercapai 100–150% · Melampaui > 150% · Gap ringan 80–<100% · Gap besar < 80% · Tanpa data | `gap_analisis.ambang` |

