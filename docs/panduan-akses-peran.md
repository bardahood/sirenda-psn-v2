# Panduan Akses SIRENDA PSN per Peran Pengguna

Panduan ini menjelaskan cara masuk ke aplikasi dan alamat (URL) halaman yang dapat dibuka oleh setiap peran. Hak akses pada tabel di bawah **diukur langsung** dari aplikasi (status HTTP per peran) dan diuji otomatis di `tests/Feature/KontrakEndpointTest.php`.

## 1. Alamat aplikasi

Semua URL di panduan ini ditulis relatif terhadap alamat dasar aplikasi, yaitu nilai `APP_URL` pada berkas `.env` server.

| Lingkungan | Alamat dasar (contoh) |
|---|---|
| Produksi / intranet | `https://<domain-aplikasi>` (sesuai `APP_URL`) |
| Pengembangan lokal | `http://127.0.0.1:8000` (jalankan `php artisan serve`) |

Contoh: halaman Dashboard = `https://<domain-aplikasi>/dashboard`.

## 2. Masuk ke aplikasi

1. Buka **`/login`**.
2. Isi **nama pengguna atau surel** dan **kata sandi**, lalu klik **Masuk**.
3. Pada login pertama atau setelah kata sandi direset, aplikasi mengarahkan ke **`/ganti-password`**. Kata sandi wajib diganti sebelum halaman lain dapat dibuka.
4. Setelah berhasil, aplikasi membuka **`/dashboard`**. Alamat `/` juga diarahkan ke sana.
5. Untuk keluar, klik nama/inisial Anda di kanan atas topbar, lalu pilih **Keluar**. Menu yang sama berisi **Ganti kata sandi**.

Catatan:
- Akun dibuat oleh **Super Admin** di `/pengaturan/pengguna/baru`. Kata sandi sementara diserahkan secara aman dan wajib diganti saat login pertama.
- Peran **Operator K/L** dan **Direktorat Sektor** wajib memiliki unit kerja. Unit kerja menentukan PSN yang dapat dilihat (Operator) atau diisi dan diverifikasi (keduanya).
- Akun nonaktif tidak dapat masuk. Hubungi Super Admin.
- Percobaan login dibatasi 20 kali per menit.

## 3. Ringkasan peran

| Peran | Untuk siapa | Cakupan data |
|---|---|---|
| **Super Admin** | Pengelola aplikasi | Semua PSN, semua menu termasuk Pengaturan |
| **Pimpinan** | Pejabat pengambil keputusan | Semua PSN; hanya melihat dan mengunduh |
| **Menteri** | Pimpinan tertinggi (tampilan ringkas) | Semua PSN; menu hanya **Dashboard** dan **Laporan**, halaman awal **Ringkasan Pimpinan** |
| **Tim Koordinasi/PMO** | Tim koordinasi PSN | Semua PSN; mengelola Perencanaan & penilaian usulan |
| **Direktorat Sektor** | Direktorat pengampu di Bappenas | Melihat semua PSN; mengisi dan **memverifikasi** PSN unitnya |
| **Operator K/L** | Petugas pengisi di K/L | **Hanya PSN unitnya** (PSN unit lain tidak terlihat); mengisi dan mengajukan |

## 4. Matriks akses URL

Arti simbol:
- ✓ = dapat dibuka
- ✓¹ = hanya untuk PSN atau usulan dalam cakupan unit kerja pengguna
- ✗ = ditolak (403 *Akses ditolak*, atau 404 bila data di luar cakupan)

| Menu / fungsi | URL | Super Admin | Pimpinan | PMO | Direktorat | Operator K/L |
|---|---|:-:|:-:|:-:|:-:|:-:|
| Dashboard | `/dashboard` | ✓ | ✓ | ✓ | ✓ | ✓¹ |
| Profile PSN | `/proyek` | ✓ | ✓ | ✓ | ✓ | ✓¹ |
| Detail proyek | `/proyek/{id}` (`?tab=profil\|perencanaan\|kpro\|progres\|risiko\|regulasi\|stakeholder\|dokumen`) | ✓ | ✓ | ✓ | ✓ | ✓¹ |
| Perencanaan (daftar & detail usulan) | `/perencanaan`, `/perencanaan/{id}` | ✓ | ✓ | ✓ | ✓ | ✓¹ |
| Usulan baru | `/perencanaan/baru` | ✓ | ✗ | ✓ | ✓ | ✓ |
| Sidang Pleno (lihat agenda & keputusan) | `/perencanaan/pleno`, `/perencanaan/pleno/{id}` | ✓ | ✓ | ✓ | ✓ | ✓¹ |
| Jadwalkan pleno, catat keputusan, rekomendasi resmi, kirim ke PSI, tetapkan direktorat pengampu | `/perencanaan/pleno`, `/perencanaan/{id}?tab=umum\|rekomendasi` | ✓ | ✗ | ✓ | ✗ | ✗ |
| Pengisian & Verifikasi | `/pengisian` | ✓ | ✗ | ✗ | ✓ | ✓¹ |
| Formulir pengisian | `/pengisian/{YYYY-MM}/{id_psn}` | ✓ | ✗ | ✗ | ✓ (ubah ✓¹) | ✓¹ |
| Risiko, Isu & Regulasi | `/risiko` | ✓ | ✓ | ✓ | ✓ | ✓¹ |
| Monitoring Lapangan (lihat) | `/monitoring-lapangan`, `/monitoring-lapangan/{id}` | ✓ | ✓ | ✓ | ✓ | ✓¹ |
| Catat kunjungan lapangan, jadikan temuan isu | `/monitoring-lapangan/baru` | ✓ | ✗ | ✓ | ✓¹ | ✓¹ |
| Unggah/hapus bukti dokumen PSN | Detail proyek `?tab=dokumen`, halaman isu, halaman kunjungan | ✓ | ✗ | ✓ | ✓¹ | ✓¹ |
| Buka berkas dokumen | `/dokumen/{id}` | ✓ | ✓ | ✓ | ✓ | ✓¹ |
| Peta Sebaran | `/peta` | ✓ | ✓ | ✓ | ✓ | ✓¹ |
| Kualitas Data | `/kualitas-data` | ✓ | ✓ | ✓ | ✓ | ✓¹ |
| Laporan (arsip per cut-off) | `/laporan` | ✓ | ✓ | ✓ | ✓ | ✗ |
| Cetak Form Pengendalian PSN | `/proyek/{id}/form-pengendalian` (tombol di Detail proyek) | ✓ | ✓ | ✓ | ✓ | ✓¹ |
| PDF Ringkasan Eksekutif | `/laporan/ringkasan.pdf?periode=YYYY-MM` | ✓ | ✓ | ✓ | ✓ | ✓¹ |
| Excel Register Risiko | `/laporan/risiko.xlsx?periode=YYYY-MM` | ✓ | ✓ | ✓ | ✓ | ✓¹ |
| Excel Rekap Pengisian | `/laporan/pengisian.xlsx?periode=YYYY-MM` | ✓ | ✓ | ✓ | ✓ | ✗ |
| Excel Profile PSN | `/api/v1/proyek?format=xlsx` | ✓ | ✓ | ✓ | ✓ | ✓¹ |
| Kamus Indikator | `/kamus-indikator` | ✓ | ✓ | ✓ | ✓ | ✓ |
| Panduan & SOP (menu nama pengguna) | `/panduan` (Panduan Administrator hanya Super Admin) | ✓ | ✓ | ✓ | ✓ | ✓ |
| Pengaturan: Pengguna & Peran | `/pengaturan/pengguna` | ✓ | ✗ | ✗ | ✗ | ✗ |
| Pengaturan: Cut-off & Snapshot | `/pengaturan/cutoff` | ✓ | ✗ | ✗ | ✗ | ✗ |
| Pengaturan: Master Data | `/pengaturan/master` | ✓ | ✗ | ✗ | ✗ | ✗ |
| Ganti kata sandi | `/ganti-password` | ✓ | ✓ | ✓ | ✓ | ✓ |

Menu navigasi berada di **topbar** (bagian atas layar; pada layar kecil di balik tombol ☰) dan hanya menampilkan halaman yang boleh dibuka oleh peran pengguna. Menu nama pengguna di kanan atas berisi **Ganti kata sandi** dan **Keluar**.

## 5. Panduan per peran

### 5.1 Super Admin
1. **Kelola pengguna:** buka `/pengaturan/pengguna`, lalu klik **+ Pengguna baru** (`/pengaturan/pengguna/baru`).
   - Pilih peran, dan isi unit kerja untuk Operator atau Direktorat.
   - Salin kata sandi sementara yang tampil setelah disimpan.
   - Reset kata sandi dilakukan dari halaman ubah pengguna.
2. **Terbitkan data bulanan:** buka `/pengaturan/cutoff`, isi periode `YYYY-MM`, centang **Terbitkan**, lalu klik **Bangun snapshot**. Dashboard langsung memakai cut-off baru.
3. **Master data:** buka `/pengaturan/master` untuk mengubah nama dan status klaster, sektor, serta unit kerja. Perubahan ini menjadi opsi filter global.
4. Semua halaman lain dapat dibuka, termasuk mengisi dan memverifikasi pengisian PSN mana pun.

### 5.2 Pimpinan
1. Mulai dari `/dashboard`. Atur **Periode Data, Provinsi, Sektor, Status Proyek, Dana & Kategori** di bagian atas halaman.
   - Klik batang, titik peta, atau irisan grafik untuk menambah filter.
   - Klik kartu KPI untuk membuka daftar PSN terkait.
2. Unduh **PDF Ringkasan** dari tombol di dashboard. Hasilnya mengikuti filter yang sedang aktif.
3. Arsip bulanan tersedia di `/laporan`: PDF, Excel profile PSN, register risiko, dan rekap pengisian per cut-off.
4. Pimpinan hanya melihat; formulir ubah tidak ditampilkan.

### 5.1a Tab menu Dashboard per peran
Di **Pengaturan > Peran & Hak Akses**, baris **Dashboard & Peta** memuat kotak **Tab menu Dashboard**. Tab yang bisa dicentang: Ringkasan Pimpinan, Ikhtisar Profile, Pemantauan Pelaksanaan, Peringatan Dini, Critical Path, dan Manfaat & Dampak.

Cara kerjanya:
- Tab yang tidak dicentang disembunyikan dari bilah tab Dashboard.
- Tab itu juga ditolak (403) bila dibuka lewat alamat langsung atau API khusus tab tersebut.
- Endpoint bersama (KPI, status data, filter) tetap mengikuti izin Dashboard & Peta.
- Menu **Dashboard** di topbar menuju Ikhtisar Profile bila dicentang. Bila tidak, menuju tab pertama yang dicentang.

Aturan centang:
- Minimal satu tab harus dicentang bila Dashboard & Peta dicentang.
- Peran yang belum pernah diatur per tab tetap membuka semua tab, sesuai perilaku sebelumnya.
- Super Admin selalu dapat membuka semua tab.
- Izin disimpan sebagai `dashboard.{kode}`. Daftar tab ada di `config/psn_dashboard.php` → `rbac.tab_dashboard`.

#### Panel (visual) per tab
Di bawah tiap tab yang dicentang ada tautan **Panel ditampilkan: n/m**. Klik untuk memilih kartu angka utama dan panel grafik/tabel tab itu. Tombol **Semua** dan **Kosongkan** mencentang atau mengosongkan semua panel tab tersebut.

Cara kerjanya:
- Panel yang tidak dicentang tidak dirender sama sekali, sehingga tidak dapat dilihat atau diunduh (PNG/CSV) oleh peran itu.
- Panel lain di baris yang sama melebar proporsional mengisi 24 kolom. Bila satu baris kosong, baris lain mengisi tinggi layar. Dashboard tetap muat satu layar pada ≥ 1536×864.
- Layar tablet dan ponsel: panel ditumpuk 1–2 kolom dan halaman digulir vertikal. Bilah tab Dashboard digulir ke samping di dalam bilahnya sendiri.
- Tab yang semua panelnya dikosongkan menampilkan pesan "Semua panel tab ini disembunyikan untuk peran Anda".

Aturan centang:
- Peran yang belum pernah diatur per panel tetap melihat semua panel, sesuai perilaku sebelumnya.
- Pengguna dengan beberapa peran melihat gabungannya: cukup satu peran yang mengizinkan.
- Super Admin selalu melihat semua panel.
- Panel Ringkasan Pimpinan yang dimatikan di `config/psn_dashboard.php` → `ringkasan_pimpinan.panel` tetap tersembunyi untuk semua peran.
- Izin disimpan sebagai `panel.{tab}.{kode}` (kode `KARTU` = kartu angka utama) dengan penanda `panel.diatur`. Susunan baris dan lebar asli panel ada di `rbac.panel_dashboard`.

### 5.1b Akses menu Pengisian, Lapangan, Peta & Kamus per peran
Di bawah tabel modul pada **Pengaturan > Peran & Hak Akses** terdapat kotak **Akses menu Pengisian, Lapangan, Peta & Kamus**. Empat menu dapat dicentang per peran:

| Menu | Prasyarat modul yang tetap wajib |
|---|---|
| Pengisian & Verifikasi | Detail Proyek & Pengisian tingkat Input |
| Monitoring Lapangan | Risiko, Isu & Regulasi tingkat Lihat (ubah/catat kunjungan tetap perlu tingkat Input) |
| Peta Sebaran | Dashboard & Peta tingkat Lihat |
| Kamus Indikator | Tanpa prasyarat |

Cara kerjanya:
- Menu yang tidak dicentang disembunyikan dari topbar dan ditolak (403) bila dibuka lewat alamat langsung, termasuk API peta (`/api/v1/peta`).
- Tautan ke Monitoring Lapangan dan Pengisian di halaman Detail Proyek dan Isu ikut disembunyikan.
- Ikon ⓘ definisi indikator pada panel tetap tampil walau menu Kamus Indikator tidak dicentang.
- Menu yang dicentang tetapi modul prasyaratnya belum dicentang ditandai "belum dicentang: menu tidak tampil".

Aturan penyimpanan:
- Izin disimpan sebagai `menu.{kode}` (`pengisian`, `lapangan`, `peta`, `kamus`) beserta penanda `menu.diatur`.
- Peran yang belum pernah disimpan dengan pengaturan ini (tanpa `menu.diatur`) tetap membuka keempat menu, sesuai perilaku sebelumnya.
- Pengguna dengan beberapa peran boleh membuka menu bila salah satu perannya mengizinkan.
- Super Admin selalu dapat membuka semua menu.
- Daftar menu dan prasyaratnya ada di `config/psn_dashboard.php` → `rbac.menu_atur`.

### 5.2a Menteri (pimpinan tertinggi)
Tindak lanjut rapat serah terima 18 Des 2026: tampilan ringkas untuk pimpinan tertinggi.
1. Setelah login langsung ke **Dashboard > Ringkasan Pimpinan** (`/dashboard/pimpinan`). Topbar hanya memuat **Dashboard** dan **Laporan**.
2. Tab dashboard lain tetap dapat dibuka. Klik kartu atau nama PSN membuka Profile/Detail PSN (hanya lihat) tanpa memunculkan menunya.
3. Laporan Presiden (PDF/Word) diunduh dari **Laporan** atau tombol di Ringkasan Pimpinan.
4. Membuat akun: Super Admin membuka **Pengaturan > Pengguna > Tambah**, memilih peran **Menteri**. Kata sandi sementara tampil sekali di layar dan wajib diganti saat login pertama. Jangan kirim kata sandi lewat surel atau chat terbuka.
5. Menu yang tampil diatur di `config/psn_dashboard.php` → `rbac.peran_menu_ringkas`; izin tetap diatur di **Pengaturan > Peran & Hak Akses** (hapus centang Profile/Detail bila klik telusur tidak diinginkan).

### 5.3 Tim Koordinasi/PMO
1. Semua akses lihat seperti Pimpinan.
2. **Perencanaan:**
   - Buat usulan di `/perencanaan/baru`.
   - Nilai usulan di `/perencanaan/{id}?tab=penilaian`: isi skor sub-kriteria, lalu **Finalisasi**. Hanya PMO dan Super Admin yang dapat membuka kembali penilaian final.
   - **Ambil usulan dari PSI**: klik tombol ini di kanan atas `/perencanaan`. Usulan berstatus *submitted* atau *under review* di aplikasi SIF Dit. PSI akan masuk atau diperbarui.
   - **Usulan dari aplikasi PSI** (badge *PSI*):
     - Tetapkan **Direktorat pengampu**, klaster, dan jenis pengusul di tab *Data Umum*, agar Direktorat Sektor dapat menilai.
     - Periksa peringatan pemetaan di tab yang sama.
   - **Sidang Pleno** (`/perencanaan/pleno`):
     - Jadwalkan sidang, lalu tambahkan usulan berpenilaian FINAL ke agenda.
     - Catat keputusan dan catatan per usulan; catatan wajib diisi selain "Disetujui".
     - **Tandai sidang selesai** untuk mengunci keputusan.
   - **Rekomendasi & Kirim** (tab di detail usulan):
     - Simpan draf, lalu **Tetapkan FINAL**.
     - Klik **Kirim ke PSI**; status kiriman tampil di tab yang sama dan di tab *Riwayat*.
3. Laporan arsip di `/laporan`.

### 5.4 Direktorat Sektor
1. Melihat semua PSN di Dashboard, Profile PSN, Risiko, dan Peta.
2. **Verifikasi pengisian bulanan:** buka `/pengisian`.
   - Secara default daftar menampilkan "Hanya PSN unit saya"; hapus centang untuk melihat semua PSN.
   - PSN berstatus **Diajukan** tampil di atas dengan tautan **Tinjau**.
   - Di halaman `/pengisian/{YYYY-MM}/{id}`, isi catatan lalu pilih **Verifikasi** atau **Kembalikan untuk perbaikan**. Catatan wajib diisi bila mengembalikan.
3. Direktorat juga dapat mengisi data PSN unitnya, seperti Operator, serta memverifikasi usulan di Perencanaan.

### 5.5 Operator K/L
1. Hanya PSN yang diampu unit kerjanya yang tampil. Membuka PSN unit lain menghasilkan *404 Tidak ditemukan*.
2. **Pengisian bulanan** di `/pengisian` (periode default: bulan berjalan). Klik **Isi** pada PSN, lalu lengkapi:
   - **A.** Rencana dan realisasi progres fisik kumulatif (%), realisasi anggaran bulan ini (Rp), permasalahan, dan bukti dukung (PDF/JPG/PNG, maks. 10 MB).
   - **B.** Pemantauan risiko: kemungkinan × dampak aktual (1–5), status perlakuan, dan catatan. Risiko baru dapat ditambahkan.
   - **C.** Isu: PIC, tenggat, status, dan tindak lanjut. Isu baru dapat ditambahkan.
3. Klik **Simpan draf** untuk menyimpan sementara; bisa diulang berkali-kali.
4. Klik **Simpan & ajukan verifikasi** bila sudah lengkap.
   - Pengajuan ditolak bila masih ada KP/RO tanpa realisasi.
   - Setelah diajukan, isian terkunci sampai diverifikasi atau dikembalikan.
5. Bila **Dikembalikan**, catatan verifikator tampil di atas formulir. Perbaiki, lalu ajukan ulang.
6. Usulan PSN baru dapat dibuat di `/perencanaan/baru`; usulan otomatis tercatat atas unit Anda.
7. Halaman `/laporan` tidak tersedia untuk Operator. PDF Ringkasan dapat diunduh dari dashboard, terbatas pada PSN unitnya.

## 6. Tautan dengan filter (dapat dibagikan)

Filter disimpan di alamat halaman. Menyalin URL berarti menyalin tampilan yang sama, sesuai hak akses penerima. Contoh:

| Kebutuhan | URL |
|---|---|
| Dashboard Jawa Barat & DKI, cut-off September 2026 | `/dashboard?periode=2026-09&prov=32,31` |
| PSN berstatus Terlambat | `/proyek?status=terlambat` |
| PSN dengan risiko kritis | `/proyek?kritis=1` |
| PSN tahap Konstruksi | `/proyek?tahap=KONSTRUKSI` |
| Dashboard untuk dua PSN tertentu | `/dashboard?psn=45,55` |
| PSN Kementerian Perhubungan yang ditargetkan selesai 2029–2030 | `/dashboard?kl=kementerian-perhubungan&thn=2029,2030` |
| Pengisian yang menunggu verifikasi, Oktober 2026 | `/pengisian?periode=2026-10&status=DIAJUKAN` |
| Excel register risiko cut-off Agustus 2026 | `/laporan/risiko.xlsx?periode=2026-08` |

Parameter filter global:
- `periode` (YYYY-MM)
- `prov` (kode provinsi)
- `klaster` (ID)
- `dit` (ID direktorat)
- `status` (`on_track`, `berisiko`, `terlambat`, `tanpa_data`)
- `kat` (`psn`, `pkpn`)
- `dana` (`apbn`, `apbd`, `kpbu`, `lainnya`)
- `psn` (ID PSN; pilih lewat kotak **PSN** di bagian filter, dapat dicari dengan nama atau kode PSN)
- `kl` (kementerian/lembaga pengampu, mis. `kementerian-pekerjaan-umum`; pilih lewat kotak **Kementerian/Lembaga**). Pilihan ini mencakup semua unit di bawahnya, seperti Ditjen dan BBWS.
- `sumber` (`rkp` atau `permenko`; pilih lewat kotak **Sumber PSN**)
- `thn` (tahun target selesai PSN, mis. `2029`; pilih lewat kotak **Tahun Selesai**)

Beberapa nilai dipisahkan koma.

## 7. Pesan yang mungkin muncul

| Pesan / kode | Arti | Tindakan |
|---|---|---|
| Diarahkan ke `/login` | Sesi berakhir atau belum masuk | Masuk kembali |
| Diarahkan ke `/ganti-password` | Kata sandi sementara harus diganti | Ganti kata sandi |
| **403** Akses ditolak | Peran tidak memiliki izin untuk halaman ini | Minta Super Admin menyesuaikan peran |
| **404** Tidak ditemukan | Data tidak ada atau di luar cakupan unit kerja | Periksa unit kerja akun Anda |
| **409** Periode terkunci | Cut-off sudah diterbitkan; isian tidak dapat diubah | Hubungi Super Admin bila perlu koreksi |
| "Belum ada cut-off yang diterbitkan" | Belum ada snapshot terbit | Super Admin menerbitkan di `/pengaturan/cutoff` |
