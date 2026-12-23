# Evaluasi Status PSN (Keberlanjutan PSN pada RKP Berikutnya)

Modul ini memindahkan kertas kerja **"Input Form Pengendalian PSN 2026 v4"** ke dalam dashboard. Tujuannya menentukan apakah setiap PSN **dipertahankan** atau **dikeluarkan** dari daftar PSN pada RKP berikutnya (bawaan RKP 2027, `EVALUASI_TAHUN_RKP`).

Menu: **Evaluasi** (`/evaluasi-status`), dengan empat halaman: **Pemantauan**, **Gap Analisis & Trisula** (`/evaluasi-status/gap-analisis`, lihat `docs/gap-analisis.md`), **Kertas Kerja (Format Ringkas)** (`/evaluasi-status/kertas-kerja`), dan **Grafik Status Harian** (`/evaluasi-status/grafik`).

## 1. Dari kertas kerja ke aplikasi

| Kertas kerja | Di aplikasi |
|---|---|
| Bagian A–C (identitas, tahapan, progres, pembiayaan, isu) diketik ulang per PSN | **Dibaca otomatis dari profil PSN** (data SIRENDA PEKS3, snapshot cut-off terbit terakhir). Form Pengendalian yang dicetak dari profil dipakai PJ untuk melengkapi dan mengoreksi. |
| A6 tahun penetapan | Otomatis dari tahun penetapan PSN di SIRENDA (`psn.tahun_terbit`); diisi di evaluasi hanya bila berbeda atau profil kosong. |
| D1 kebutuhan status PSN | Otomatis dari isian K/L "Kebutuhan Status PSN" di SIRENDA (`psn_kebutuhan` jenis B → `psn_evaluasi_status`), digolongkan Masih/Tidak dengan `App\Support\Evaluasi\KebutuhanStatus`; pernyataan tidak tegas dibiarkan kosong. Isian evaluasi menimpa (pilihan "Ikuti SIRENDA" = kosong). |
| D2 fasilitas | Diisi di evaluasi; fasilitas yang pernah diterima menurut SIRENDA (`psn_fasilitas`, master FAST → `evaluasi_status.peta_fasilitas`) tampil sebagai rujukan per pilihan. |
| A12 jenis PSN, C1 "Tidak ada isu", D3, PIC | Diisi pada halaman evaluasi per PSN (peran Operator K/L ke atas). |
| Kolom "Cek otomatis" (sheet Aturan Wajib Isi) | **Cek kelengkapan otomatis** per aturan (lihat §3), ditampilkan sebagai daftar ✓/✗. |
| Hasil Pengecekan → Tindak Lanjut | Sama; tindak lanjut otomatis dari hasil pengecekan dan masih dapat diubah. |
| Catatan Hasil Analisis → Indikasi Status | Sama; Indikasi Status hanya dapat diisi setelah catatan ada (ditolak bila kosong). |
| Status Akhir (rumus) | Sama: Indikasi Status, bila kosong Tindak Lanjut, bila kosong Proses Pengecekan. Ditambah status **Form belum diterima** untuk PSN yang formnya belum kembali. |
| Sheet Riwayat Status (diisi manual) | **Otomatis**: setiap perubahan status akhir tercatat dengan tanggal, pengguna, dan keterangan. Setiap perubahan isian tercatat di jejak audit. |
| Sheet Grafik Status Harian (14 hari) | Grafik batang bertumpuk "Pergerakan Status Akhir per Hari", dengan aturan yang sama. |
| Penandaan merah "Lengkap" padahal cek otomatis belum lengkap | Peringatan merah di formulir dan di pesan simpan. |

## 2. Fitur analisis yang ditambahkan

1. **Indikator per PSN**, dihitung dari data profil:
   - deviasi progres fisik (realisasi − rencana s.d. cut-off, dalam poin);
   - serapan anggaran (realisasi ÷ pagu s.d. cut-off);
   - pergeseran jadwal (proyeksi selesai D3 − target A7);
   - usia sebagai PSN (tahun RKP − A6);
   - jumlah isu terbuka, isu jalur kritis, dan regulasi yang belum ditetapkan.
2. **Rekomendasi sistem** sebagai alat bantu analis (bukan keputusan):

   | Rekomendasi | Aturan |
   |---|---|
   | Indikasi dikeluarkan | D1 = tidak lagi membutuhkan status PSN (isian evaluasi atau Kebutuhan Status PSN di SIRENDA). Kumulatif selesai tanpa D1 = belum cukup data |
   | Data belum cukup | Masih ada isian wajib yang kosong (§3) |
   | Perlu pendalaman | Ada sinyal: deviasi fisik ≤ −10 poin; serapan < 50%; proyeksi selesai mundur ≥ 2 tahun; masih Penyiapan/Transaksi ≥ 3 tahun sejak ditetapkan; ada isu yang menghambat jalur kritis; atau D1 masih membutuhkan tetapi tanpa fasilitas D2 |
   | Indikasi dipertahankan | D1 masih membutuhkan, isian lengkap, tanpa sinyal di atas |

   Ambang dapat diubah di `config/psn_dashboard.php` → `evaluasi_status.ambang`. Setiap rekomendasi disertai daftar sinyal penyebabnya.
3. **Alur keberlanjutan** (visual bertangga, seperti bahan paparan RKP): PSN tahun berjalan (jumlah RKP dan Permenko dari basis data; baris "sudah keluar" tidak ditampilkan agar tidak dibaca sebagai bagian terpisah) → Form diterima / total, beserta progres per sumber (PSN Permenko dan PSN RKP: diterima vs belum kembali) → Dalam pengecekan (per status) → Indikasi (+dipertahankan / −dikeluarkan beserta nama PSN) → **Proyeksi PSN dalam daftar RKP berikutnya** = PSN tahun berjalan + usulan PSN baru yang ditetapkan (rekomendasi DIREKOMENDASIKAN berstatus FINAL dari menu Perencanaan) − PSN tahun berjalan yang dikeluarkan **berdasarkan keputusan PMO** (Indikasi status = Dikeluarkan; status Keluar dari PSN di SIRENDA dan rekomendasi sistem tidak dihitung sampai PMO memutuskan). Contoh: 380 + 10 − 100 = 290. Semua angka dapat diklik untuk menyaring daftar.
4. **Daftar evaluasi** dengan filter status akhir, rekomendasi sistem, kelengkapan, sumber, klaster, dan pencarian, serta **unduhan Excel** dengan kolom mengikuti format ringkas kertas kerja ditambah hasil analisis.

## 3. Aturan wajib isi (cek otomatis)

| Butir | Wajib bila | Terpenuhi bila (sumber data) |
|---|---|---|
| A6 | selalu | tahun penetapan terisi (isian evaluasi, atau tahun terbit profil SIRENDA) |
| A7 | selalu | `psn.tahun_selesai` terisi |
| B1 | selalu | status PSN memetakan ke tahapan |
| B2 progres | tahapan Konstruksi / Beroperasi sebagian | rencana dan realisasi progres fisik ada di snapshot |
| B2 pembiayaan | idem | pagu dan realisasi anggaran ada di snapshot |
| B3 | tahapan Penyiapan / Transaksi | minimal 1 KP/RO (milestone) tercatat |
| B4 | tahapan Beroperasi sebagian | minimal 1 indikator atau penerima manfaat tercatat |
| C1, C2 | tahapan Penyiapan s.d. Beroperasi sebagian, kecuali dicentang "Tidak ada isu" | ada isu terbuka, dan minimal satu berisi kebutuhan dukungan |
| D1 | selalu | dipilih |
| D2 | D1 = masih membutuhkan | minimal 1 fasilitas |
| D3 | D1 = masih membutuhkan dan tahapan belum selesai | tahapan target, target, dan proyeksi tahun selesai terisi |

**PSN berstatus Kumulatif Proyek Selesai** memakai aturan khusus: wajib hanya **D1 Kebutuhan status PSN**; bila D1 = masih membutuhkan, **D2 Kebutuhan dukungan (fasilitas)** juga wajib. Butir A–C dan D3 opsional.

### 3.1 Form kembali dan status otomatis (`EvaluasiStatusService::selaraskan`)

| Keadaan | Status |
|---|---|
| Isian wajib belum lengkap | Form **belum kembali** (dihitung di kartu alur sebagai belum kembali, walau sudah ditandai diterima/diisi sebagian; filter "Diisi sebagian, perlu dilengkapi"). Status tetap seperti adanya (Form belum diterima, Proses Pengecekan, Butuh Data Tambahan, Perlu Verifikasi ke PJ). |
| Isian wajib lengkap | Form **kembali**. PSN tanpa catatan evaluasi otomatis dibuatkan (riwayat "Form kembali: isian wajib lengkap", status Proses Pengecekan). |
| Kumulatif selesai + D1 = tidak lagi membutuhkan + lengkap | **Siap Dianalisis otomatis** tanpa pengecekan (riwayat "Otomatis: ..."). Bila syaratnya tidak lagi terpenuhi (mis. D1 diubah menjadi masih) dan belum ada Hasil Pengecekan, kembali ke Proses Pengecekan. |
| Selain itu | Harus dicek dulu: Hasil Pengecekan → Tindak Lanjut. **Siap Dianalisis ditolak selama isian wajib belum lengkap.** |

Penyelarasan berjalan setiap kali isian evaluasi disimpan (formulir, sel kertas kerja, unggah Excel), setelah setiap sinkron SIRENDA PEKS3 diterapkan (tahapan dan Kebutuhan Status PSN dapat berubah), dan manual dengan `php artisan evaluasi:selaraskan`. Hasil Pengecekan dan Indikasi Status yang sudah diisi pemeriksa/PMO tidak pernah diubah otomatis.

Kekurangan pada A–C diperbaiki di SIRENDA PEKS3 (sumber data), lalu otomatis terbawa ke dashboard (lihat `docs/integrasi-peks3.md`).

## 4. Hak akses

| Peran | Lihat | Isian PJ (tanggal form, A6, A12, D1–D3, PIC) | Hasil pengecekan, tindak lanjut, catatan | Indikasi status |
|---|---|---|---|---|
| Super Admin, Tim Koordinasi/PMO | ✓ | ✓ | ✓ | ✓ |
| Direktorat Sektor (PSN unitnya) | ✓ | ✓ | ✓ | – |
| Operator K/L (PSN unitnya) | ✓ | ✓ | – | – |
| Pimpinan | ✓ | – | – | – |

Izin `evaluasi.*` dibuat dan diberikan ke peran oleh migrasi `2026_11_15_100000`, tanpa mengubah izin lain.

## 5. Data

- `evaluasi_psn`: satu baris per PSN per tahun RKP (unik `tahun_rkp`, `psn_id`). `status_akhir` disimpan sebagai turunan untuk penyaringan.
- `evaluasi_psn_riwayat`: perubahan status akhir (tanggal, status, keterangan, pengguna).
- Evaluasi tidak ikut terhapus saat sinkron PEKS3 maupun `legacy:import --fresh`, karena ID PSN dipertahankan antar-impor.

## 6. Kertas kerja (sheet "Format Ringkas") dan normalisasi data

Halaman **Kertas Kerja** menampilkan 92 kolom yang sama persis dengan sheet "Format Ringkas" (kolom A sampai CN), 1 baris = 1 PSN. Unduhan **Unduh kertas kerja (Excel)** memakai tata letak yang sama: header bertingkat, kolom wajib berwarna, sel profil biru muda, isian wajib kosong kuning, dan kolom otomatis abu. Isian dilakukan per PSN di halaman evaluasi, dan setiap perubahan Status Akhir langsung tercermin di **Grafik Status Harian**.

Grafik Status Harian meniru sheet aslinya: tanggal mulai dapat dipilih (14 hari), tabel jumlah PSN per status per hari, baris "posisi saat ini", tanggal riwayat terakhir, dan cek "riwayat hari ini = posisi kertas kerja".

### 6.1 Asal setiap kelompok kolom

| Kolom Format Ringkas | Sumber | Tabel/kolom |
|---|---|---|
| A1–A5, A7–A11, B1 | Profil SIRENDA | `psn`, `psn_lokasi`, `psn_kelembagaan`, `psn_sumber_dana`, `snapshot_psn` |
| A6 | Isian evaluasi, bila kosong profil | `evaluasi_psn.a6_tahun_penetapan`, bila kosong `psn.tahun_terbit` |
| A12 | Isian evaluasi | `evaluasi_psn.jenis_psn` |
| B2.a/B2.b (7 komponen × satuan, target akhir, target kumulatif, realisasi, keterangan) | Isian; bila kosong memakai profil (progres fisik, pembiayaan, regulasi) | **`evaluasi_psn_capaian`** (baru) |
| B3.a/B3.b milestone | Isian | **`evaluasi_psn_milestone`** (baru) |
| B4 manfaat | Isian | `evaluasi_psn.b4_manfaat` (baru) |
| C1 tipologi | Isian | `evaluasi_psn.c1_tipologi` (JSON kode), `c1_lainnya` (baru) |
| C2 isu (uraian, tipologi, jalur kritis, upaya, dukungan) | Isian; bila belum ada memakai isu terbuka di profil | **`evaluasi_psn_isu`** (baru) |
| D1–D3, PIC | Isian | `evaluasi_psn` |
| Lampiran | Isian | **`evaluasi_psn_lampiran`** (baru) |
| Informasi tambahan | Isian | `evaluasi_psn.info_tambahan` (baru) |
| Cek otomatis, Status Akhir | Dihitung | `EvaluasiStatusService::analisis()`, `evaluasi_psn.status_akhir` |
| Hasil pengecekan, tindak lanjut, catatan, indikasi | Isian | `evaluasi_psn` |

### 6.2 Mengapa dinormalisasi

Sheet Format Ringkas menyimpan kelompok berulang dalam satu baris: B2 berisi 7 komponen × 5 kolom (35 kolom yang sebagian besar kosong karena Fisik dan Non Fisik saling meniadakan), sementara B3, C2, dan lampiran ditulis sebagai teks bernomor "1. … 2. …" dalam satu sel. Bila disalin apa adanya ke tabel lebar, data tersebut tidak dapat dihitung, divalidasi, atau dipertahankan saat urutan berubah. Karena itu:

1. **Kelompok berulang dipecah menjadi tabel anak memanjang** (`evaluasi_psn_capaian`, `_milestone`, `_isu`, `_lampiran`), satu baris per komponen/milestone/isu/lampiran, sejalan dengan aturan proyek untuk menyimpan data periodik secara memanjang. Keuntungannya: validasi per kolom (angka, tanggal, kode), deviasi dan agregasi dapat dihitung (misalnya jumlah isu jalur kritis per tipologi), dan tidak ada kolom kosong yang tidak relevan.
2. **Pilihan majemuk berukuran kecil dan tetap** (C1 tipologi, D2 fasilitas) disimpan sebagai larik kode JSON di `evaluasi_psn`, karena selalu dibaca dan ditulis utuh. Bila nanti diperlukan rekap lintas PSN yang berat (misalnya "fasilitas paling banyak dibutuhkan"), keduanya dapat dipindahkan ke tabel pivot tanpa mengubah tampilan.
3. **Data yang sudah ada di profil tidak digandakan.** Nilai B2 dan isu C2 dibaca dari profil selama isian kosong; isian hanya menyimpan angka yang berbeda menurut Form Pengendalian. Isu C2 menyimpan `isu_id` asal tanpa foreign key karena tabel `isu` dibangun ulang saat sinkron PEKS3.
4. Tabel anak memakai `jejak(false)` (pencatat pembuat/pengubah tanpa soft delete) dan tercatat di `audit_log` dengan `psn_id` induknya; baris dicocokkan menurut posisi saat disimpan sehingga ID stabil.

### 6.3 Isian langsung di kertas kerja

Sel yang boleh diisi pengguna dapat diklik langsung di halaman Kertas Kerja (atau dipilih dengan Tab lalu Enter). Editor kecil muncul sesuai jenis kolom: angka, teks, tanggal, pilihan, atau kotak centang (C1, D2). Tekan Enter atau klik **Simpan**: isian dikirim ke `PATCH /evaluasi-status/{psn}/sel`, dan baris yang sudah dihitung ulang (kelengkapan, rekomendasi, status akhir) langsung menggantikan baris lama. Riwayat status dan Grafik Status Harian ikut diperbarui.

| Kolom | Dapat diisi langsung oleh |
|---|---|
| A6, A12, B2 (semua komponen sesuai jenis PSN), B4, C1, D1–D3, PIC, informasi tambahan | Operator K/L, Direktorat Sektor, PMO, Super Admin (dalam cakupan unitnya) |
| Hasil pengecekan, tindak lanjut, catatan analisis | Direktorat Sektor, PMO, Super Admin |
| Indikasi status (wajib ada catatan analisis) | PMO, Super Admin |
| B3 milestone, C2 isu, lampiran | Klik sel membuka bagian formulir PSN yang sesuai (berisi beberapa baris) |
| A1–A5, A7–A11, B1, kolom otomatis | Tidak dapat diubah (sumbernya SIRENDA PEKS3 atau hasil hitung) |

Bila form PSN belum ditandai diterima, isian sel pertama sekaligus menandainya diterima hari ini (riwayat: "Form diterima (isian kertas kerja)"). Sel B2 berlatar biru (data profil) dapat ditimpa dengan angka Form Pengendalian; mengosongkannya mengembalikan nilai profil.

### 6.4 Keselarasan dengan sheet "Daftar Pilihan"

Semua pilihan di aplikasi memakai teks dan urutan yang sama dengan sheet "Daftar Pilihan" kertas kerja (`config/psn_dashboard.php` → `evaluasi_status`): Jenis PSN, Tahapan, Sumber Pendanaan, Status Milestone, Ya/Tidak, D1 Kebutuhan Status, D1 Alasan, Jenis dan Bentuk Lampiran, Hasil Pengecekan, Tindak Lanjut, Indikasi Status, Status Akhir, Milestone B3.a/B3.b, Tipologi Isu C1, dan Fasilitas D2. Status "Form belum diterima" adalah tambahan aplikasi untuk PSN yang belum punya isian (di kertas kerja Excel, PSN seperti ini belum memiliki baris).

- **A8 Sumber pendanaan** kini berupa pilihan Daftar Pilihan (APBN, APBD, BUMN, Badan Usaha-Swasta, Danantara, Lainnya, Campuran). Nilai bawaan diturunkan dari sumber dana profil (`peta_sumber_dana`; DDMF termasuk Danantara; lebih dari satu kategori = Campuran) dan dapat ditimpa (`evaluasi_psn.a8_sumber_pendanaan`).
- Tahun A6, A7, dan D3 dibatasi 2000 sampai 2100, sama dengan validasi kertas kerja.
- Unduhan kertas kerja menyertakan sheet "Daftar Pilihan" dan dropdown/validasi pada kolom yang sama dengan template (J, N, O, BU, BP, BQ, CJ, CK, CM; tahun H, I, BW).

### 6.5 Unggah kertas kerja Excel

Tombol **Unggah kertas kerja** (tab Kertas Kerja, izin `evaluasi.input`) menerima berkas `.xlsx` maksimal 10 MB: hasil **Unduh kertas kerja** atau template resmi *Input Form Pengendalian PSN* (sheet *Form PSN Format Ringkas*; sheet berawalan "Contoh" diabaikan). Alurnya (`KertasKerjaUnggahService`):

1. **Baca**: sheet format ringkas ditemukan dari judul "Nama PSN" di kolom C; data dimulai tepat di bawahnya; kolom dipetakan menurut posisi A sampai CN.
2. **Pratinjau**: setiap baris dicocokkan menurut Kode PSN (dalam cakupan pengguna). Hanya sel yang **berbeda** dari kertas kerja saat ini yang dicatat, sehingga data profil yang ikut terunduh tidak tersimpan ulang sebagai isian. Label Daftar Pilihan diubah ke kode; sel majemuk ("1. …" per baris) diurai menjadi C1/D2, milestone B3, isu C2 (format `[Tipologi N; menghambat jalur kritis] uraian – Upaya: …`; pemisah sebelum "Upaya:" boleh tanda pisah, titik, koma, titik koma, atau spasi), dan lampiran. Galat per sel (pilihan tidak dikenal, tahun di luar 2000 sampai 2100, kolom jenis PSN lain, tidak berwenang) ditampilkan dan sel tersebut dilewati. Belum ada yang disimpan; pratinjau berlaku 30 menit dan sekali pakai.
3. **Terapkan**: pengguna memilih PSN; setiap PSN disimpan dalam satu transaksi memakai `KertasKerjaIsianService` (aturan, izin, dan riwayat sama dengan isian langsung; keterangan riwayat "Unggah kertas kerja"). Ringkasan unggahan dicatat di `audit_log`.

### 6.6 Cakupan dan urutan PSN

Evaluasi dan kertas kerja memuat **seluruh PSN tercatat pada cut-off terbit terakhir** (RKP dan Permenko, termasuk yang berstatus Keluar dari PSN), sama dengan kartu Total PSN (K1) di dashboard, misalnya 380 = 377 aktif + 3 keluar. PSN yang sudah keluar ditampilkan dengan B1 "Keluar dari PSN", otomatis mendapat rekomendasi "Indikasi dikeluarkan", tetapi baru mengurangi proyeksi daftar RKP berikutnya setelah PMO menetapkan Indikasi status Dikeluarkan. Urutan baris mengikuti urutan data di SIRENDA PEKS3 (`psn.legacy_id`, yaitu ID PSN di aplikasi SIRENDA), sehingga nomor baris kertas kerja sama dengan urutan input di SIRENDA.
