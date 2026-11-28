# Lembar Monitoring Penilaian Proyek PSN dan Info PSN

## 1. Impor Lembar Monitoring (menu Perencanaan)

Sumber: berkas Excel tim perencanaan "Lembar Monitoring Penilaian Proyek PSN", sheet **Monitoring Sheet**.
Bagian **A. KLUSTER PROYEK USULAN BARU** → kelompok `USULAN_BARU`, bagian **B. KLUSTER PROYEK PENDING** → `PENDING`.
Baris data = kolom A berisi nomor dan kolom D berisi nama proyek. Layanan: `App\Services\LembarMonitoringService`.

Cara impor: menu Perencanaan → **Impor Lembar Monitoring** (peran ber-izin `perencanaan.kelola`), atau
`php artisan perencanaan:impor-monitoring <berkas.xlsx> [--uji] [--pertahankan-contoh]`.

| Kolom lembar | Disimpan ke |
|---|---|
| Pengusul, Jenis Instansi | `usulan_psn.pengusul_teks`, `jenis_pengusul` (K/L → KL, BUMN/Swasta → BUMN_SWASTA) |
| Nama Proyek Usulan | `usulan_psn.nama` (usulan dari PSI: nama PSI dipertahankan) |
| Klaster PSN | `usulan_psn.klaster_id` (nama ref_klaster); `is_infrastruktur` dari pola `lembar_monitoring.pola_infrastruktur` |
| Klaster PKPN | `usulan_monitoring.klaster_pkpn_id` (yang pertama dikenali) + teks lengkap |
| Lokasi (Provinsi) | `usulan_lokasi` bila nama provinsi dikenali ("Banten — Serang" → Banten); "Beberapa Lokasi" tidak dipetakan; teks asli di `lokasi_teks` |
| Nilai Capex (Rp miliar) | `usulan_psn.nilai_investasi_rp` = angka × 10⁹ ("40,50", "6.590", "2,100,73" = 2.100,73; "a. … b. …" dijumlahkan); "NA"/"Bervariasi" → kosong; teks asli di `nilai_capex_teks` |
| Kluster, Source Data, Catatan Dit PSI, Target 2029 | `usulan_monitoring` |
| Surat/Formulir Pengusulan, Dokumen Kajian, Dokumen Lainnya | `ada_surat_pengusulan`, `ada_formulir_pengusulan`, `dokumen_kajian`, `dokumen_lainnya` |
| Kloter, Status Pleno, PIC Penilai | `kloter`, `status_pleno` (SUDAH_PLENO/PENDALAMAN), `pic_penilai` |
| Form/Ringkasan Penilaian, PPT | `ada_form_penilaian`, `ada_ringkasan_penilaian`, `ada_ppt` |
| Kriteria Utama | `kriteria_utama` LULUS (YES) / GAGAL (FAIL), teks asli di `kriteria_utama_teks` |
| Kriteria Pendukung/Kesiapan/Tambahan, Nilai MCA | `*_persen` 0–100 ("33,33%"; pecahan "0.4933" → 49,33; "55,83" tanpa % = persen) |
| Status MCA | `status_mca` (SELESAI/BELUM_MULAI); SELESAI → `usulan_psn.status` = DINILAI |
| Catatan/Link Hasil Penilaian, Rekomendasi | `catatan_penilaian`, `rekomendasi` |
| Surat Deputi, Surat Menteri, RKP | `surat_deputi`, `surat_menteri`, `masuk_rkp` |
| Kunjungan Lapangan (Ya/Tidak, Tanggal, PIC) | `kunjungan_lapangan`, `kunjungan_waktu`, `kunjungan_pic` |
| Seluruh sel baris (termasuk kolom L tanpa judul) | `data_asli` (JSON) |

Aturan:
- Isian "sama seperti 65" disalin dari sel kolom yang sama pada baris Excel 65.
- Pencocokan: `kunci_lembar` (kelompok + nama ternormalisasi) untuk impor ulang; bila baru, nama dicocokkan dengan usulan yang sudah ada (PSI/psn_2027) agar tidak ganda.
- Data contoh dibuang: usulan berawalan "CONTOH" beserta pleno CONTOH, dan usulan lama psn_2027 yang tidak ada di lembar. Setelah lembar diimpor, langkah `usulan` pada `legacy:import` dilewati.
- Nilai yang tidak terpetakan dilaporkan (layar dan `storage/app/private/etl/lembar-monitoring-*.txt`), tidak dibuang diam-diam.
- Nilai MCA di lembar adalah catatan hasil penilaian tim; skor per kriteria di aplikasi tetap dari `ScoringService` (tab Penilaian).

## 2. Info PSN

Menu **Info PSN** (`/info`): berita/artikel, galeri foto, video sematan. Izin `info.lihat` (semua peran) dan `info.kelola`
(Tim Koordinasi/PMO, Super Admin; dapat diubah di Pengaturan → Peran & Hak Akses).
Tabel `info_konten` (jenis BERITA|GALERI|VIDEO, status DRAF|TERBIT, PSN terkait opsional) dan `info_media` (foto galeri).

- Foto & sampul disimpan di disk `public` (`info/{id}/…`) dan disajikan lewat aplikasi (`/info/{id}/sampul`, `/info/media/{id}`), sehingga draf tidak dapat dibuka pengguna lain dan tidak bergantung `storage:link`.
- Video: tautan YouTube, Vimeo, Instagram (post/reel), TikTok (video), Facebook (video/reel), Google Drive (berkas). Alamat iframe dibangun aplikasi dari ID yang diekstrak (`App\Support\Info\Sematan`); HTML/iframe dari pengguna tidak pernah disimpan. Host iframe = CSP `frame-src` (`config psn_dashboard.info.frame_src`). X/Twitter tidak dapat disematkan tanpa skrip pihak ketiga, cantumkan sebagai tautan sumber.
- Isi artikel berupa teks: di-escape, paragraf dipisah baris kosong, tautan http(s) dapat diklik.
