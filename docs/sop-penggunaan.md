# SOP Penggunaan Dashboard PSN

Versi 1.0 · Desember 2026 · Acuan: Bab 6 Konsep Dashboard §6.21 (Executive Decision Dashboard), §6.25, §6.28 Tahap 5.

## 1. Tujuan

SOP ini menjadi pedoman pemanfaatan Dashboard PSN oleh setiap peran, agar informasi dipakai secara konsisten untuk pemantauan, pengendalian, dan pengambilan keputusan. Pedoman ini mengikuti alur:

```
Dashboard → Data → Ringkasan → Laporan → Keputusan → Tindak lanjut
```

## 2. Ketentuan umum

1. Akses melalui alamat resmi aplikasi menggunakan akun perorangan. Kata sandi tidak boleh dibagikan. Kata sandi sementara wajib diganti saat login pertama.
2. Angka dashboard mengacu pada **cut-off terbit** yang tampil di filter **Periode Data**. Saat mengutip angka, sebutkan periode cut-off-nya (mis. "cut-off November 2026").
3. Filter (periode, provinsi, sektor/klaster, status, sumber dana, K/L, PSN, tahun selesai) tersimpan di alamat halaman. Menyalin alamat berarti membagikan tampilan yang sama, sesuai hak akses penerima.
4. Status selalu ditampilkan sebagai label berwarna. Gunakan label tertulisnya (mis. "Terlambat", "EWS Merah"), bukan warnanya saja.
5. Definisi setiap indikator dapat dibaca lewat tombol ⓘ pada panel atau menu **Kamus**.
6. Hak akses per peran: `docs/panduan-akses-peran.md`.

## 3. Peta menu

| Menu | Kegunaan utama |
|---|---|
| Dashboard → Ringkasan Pimpinan | Satu layar untuk top level: pesan kunci, angka utama, isu perlu keputusan, PSN perlu perhatian, klaster, siap diresmikan (`docs/ringkasan-pimpinan.md`) |
| Dashboard → Ikhtisar Portofolio | Jumlah, nilai, sebaran, dan status PSN (5 pertanyaan eksekutif §6.21) |
| Dashboard → Pemantauan Pelaksanaan | Kurva progres, deviasi, KP/RO kritis, tren |
| Dashboard → Peringatan Dini | EWS 4 level (Hijau/Kuning/Oranye/Merah), pemicu, KPI waktu, milestone |
| Dashboard → Manfaat & Dampak | Capaian Trisula dan penerima manfaat, dampak ekonomi/sosial |
| Portofolio | Daftar dan matriks Daftar PSN; ekspor Excel |
| Detail Proyek | Profil, perencanaan, KP/RO, progres & anggaran, risiko & isu, regulasi, stakeholder, dokumen/lapangan/riwayat |
| Perencanaan | Usulan, penilaian, sidang pleno, rekomendasi |
| Evaluasi | Evaluasi status PSN; tab **Gap Analisis & Trisula** untuk rasio RO, anggaran, dan Trisula per PSN beserta isian analisis gap |
| Pengisian | Pemutakhiran per cut-off dan verifikasi |
| Risiko & Isu | Register risiko, isu, debottlenecking dan tindak lanjut |
| Lapangan | Kunjungan lapangan, verifikasi, temuan → isu |
| Peta | Sebaran PSN per provinsi |
| Kualitas Data | Keterisian dan kualitas data |
| Laporan | Laporan Presiden, Laporan Semester, arsip per cut-off |
| Info PSN | Berita, galeri, video |
| Kamus | Definisi indikator dan ambang |
| Pengaturan | Administrasi (Super Admin) |

## 4. Prosedur per peran

### 4.1 Pimpinan (Decision Maker)
| Kapan | Langkah |
|---|---|
| Setiap terbit cut-off | 1. Buka **Dashboard → Ikhtisar Portofolio**: jumlah PSN, nilai investasi, status. 2. Buka **Peringatan Dini**: PSN level Merah/Oranye dan pemicunya. 3. Klik PSN untuk melihat Detail Proyek: penyebab, isu, dan tindak lanjut |
| Rapat pimpinan | Unduh **PDF Ringkasan** dari dashboard (mengikuti filter) atau **Laporan Presiden** dari menu Laporan |
| Semester | Baca **Laporan Semester** (Juni/Desember) |
| Setelah keputusan | Sampaikan arahan kepada PMO untuk dicatat sebagai rekomendasi/aksi tindak lanjut pada isu terkait |

### 4.2 Tim Koordinasi/PMO (Data Steward)
| Kapan | Langkah |
|---|---|
| Mingguan | **Risiko & Isu**: tinjau isu terbuka dan aksi lewat target. Buka isu untuk melengkapi alur debottlenecking (akar masalah → dampak → rekomendasi → PIC → target → status → penyelesaian) |
| Mingguan | **Lapangan**: pastikan temuan kunjungan sudah dijadikan isu |
| Bulanan | **Dashboard → Critical Path**: tinjau butir critical path Terlambat/Berisiko dan isu penghambatnya; minta K/L memperbarui jadwal di SIRENDA |
| Bulanan (H+11 s.d. H+13) | **Kualitas Data** dan **Peringatan Dini**: susun daftar tindak lanjut kualitas data (SOP Pemutakhiran §5.3) |
| Bulanan (H+15) | **Laporan**: unduh Laporan Presiden; **Portofolio → Matriks**: ekspor Excel matriks Daftar PSN |
| Sesuai jadwal | **Perencanaan**: ambil usulan dari PSI, susun **Jalur Kritis** (tonggak kesiapan & uji KU3), nilai, jadwalkan pleno, tetapkan dan kirim rekomendasi |
| Semester | Susun Laporan Semester dari menu Laporan; susun catatan perbaikan berkelanjutan (Tata Kelola §7) |

### 4.3 Direktorat Sektor (Verifier)
| Kapan | Langkah |
|---|---|
| H+1 s.d. H+12 | **Pengisian**: verifikasi isian berstatus Diajukan; kembalikan dengan catatan bila belum wajar |
| Bulanan | **Dashboard**, filter sektor/unit: tinjau PSN Terlambat dan EWS Merah di sektor Anda |
| Saat diperlukan | **Lapangan → + Catat kunjungan**: catat hasil verifikasi lapangan, unggah foto, jadikan temuan sebagai isu |
| Sesuai jadwal | **Perencanaan**: mutakhirkan tab **Jalur Kritis** dan nilai usulan sektor Anda |

### 4.4 Operator K/L (Data Provider)
| Kapan | Langkah |
|---|---|
| Sepanjang bulan s.d. H+10 | Mutakhirkan data PSN unit Anda di SIRENDA PEKS3 atau menu **Pengisian** (SOP Pemutakhiran §5.1) |
| Saat ada dokumen | **Detail Proyek → Dokumen, Lapangan & Riwayat → + Unggah dokumen**: berita acara, laporan progres, foto, bukti tindak lanjut |
| Saat ada isu | Mutakhirkan status dan hasil aksi tindak lanjut isu PSN Anda; unggah buktinya dari halaman isu |
| Setelah dikembalikan | Perbaiki sesuai catatan verifikator, lalu ajukan ulang |

### 4.5 Super Admin (Dashboard Administrator)
Ikuti `docs/panduan-administrator.md`.

## 5. Membaca indikator utama

| Indikator | Cara membaca | Tindak lanjut yang diharapkan |
|---|---|---|
| Status progres (On Track/Berisiko/Terlambat/Tanpa Data) | Deviasi realisasi terhadap rencana pada cut-off | Terlambat → isu & aksi percepatan |
| EWS (Hijau/Kuning/Oranye/Merah) | Level tertinggi dari pemicu: progres, data, waktu, milestone, risiko, isu, tindak lanjut | Kuning: perhatian; Oranye: intervensi oleh direktorat/PMO; Merah: eskalasi ke rapat pimpinan |
| KPI Waktu | Perkiraan tahun selesai (hasil evaluasi atau proyeksi) dibanding target | Mundur ≥ 12 bulan → evaluasi jadwal |
| Capaian Trisula/penerima manfaat | Realisasi ÷ target pada tahun data terakhir | Capaian rendah → klarifikasi ke K/L |
| Hasil verifikasi lapangan | Kesesuaian kondisi aktual dengan laporan | Tidak sesuai → koreksi data & isu |

Ambang setiap indikator tercantum di menu **Kamus** dan `docs/kamus-indikator.md`.

## 6. Pelaporan dan kutipan

1. Ambil angka dari menu **Laporan** atau tombol unduh panel (PNG/CSV), bukan dari tangkapan layar.
2. Cantumkan sumber: "Dashboard PSN, cut-off <bulan tahun>".
3. Angka cut-off terbit tidak berubah. Bila ada koreksi sesuai SOP Pemutakhiran §6, sebutkan tanggal pembaruannya.

## 7. Bantuan

| Masalah | Hubungi |
|---|---|
| Lupa kata sandi, akun terkunci, perlu akses tambahan | Super Admin |
| Data PSN tidak sesuai | Operator K/L pengampu, lalu Direktorat Sektor |
| Definisi indikator | Tim Koordinasi/PMO |
| Galat aplikasi (500, halaman tidak tampil) | Super Admin, dengan tangkapan layar, alamat halaman, dan waktu kejadian |
