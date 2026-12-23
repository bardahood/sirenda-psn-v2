# Panduan Administrator Dashboard PSN

Versi 1.0 · Desember 2026 · Untuk peran **Super Admin** (Dashboard Administrator, lihat `docs/tata-kelola-data.md`).

Panduan ini merangkum tugas rutin dan penanganan masalah. Rincian teknis ada di:
- `docs/deploy-cpanel.md`: pemasangan;
- `docs/integrasi-peks3.md` dan `docs/integrasi-psi.md`: integrasi;
- `docs/panduan-akses-peran.md`: hak akses;
- `docs/kamus-data.md`: skema basis data.

## 1. Lingkungan

| Komponen | Produksi (hosting cPanel) | Lokal (Laragon) |
|---|---|---|
| Folder aplikasi | `~/public_html/dashboard.sirenda-psn.id` | `C:\laragon\www\sirenda-psn-v2` |
| PHP | `/opt/cpanel/ea-php83/root/usr/bin/php` (8.3) | `php` Laragon (8.3) |
| Basis data | MySQL/MariaDB hosting (nama di `.env`) | MariaDB Laragon `sirenda_psn_v2` |
| Berkas unggahan | `storage/app/private` (dokumen bukti, laporan) dan `storage/app/public` (bukti pengisian, Info PSN) | sama |
| Log | `storage/logs/laravel-YYYY-MM-DD.log` | sama |

Dalam panduan ini `php` berarti `/opt/cpanel/ea-php83/root/usr/bin/php` di hosting. Semua perintah dijalankan dari folder aplikasi.

## 2. Tugas rutin

| Frekuensi | Tugas | Bagian |
|---|---|---|
| Harian | Periksa Pengaturan → Integrasi Data (kiriman gagal, antrean) dan log galat | §6, §9 |
| Mingguan | Cadangkan basis data dan folder `storage` | §7 |
| Bulanan (H+14) | Terbitkan cut-off, uji akurasi, informasikan PMO | §4, §5 |
| Bulanan | Tindak lanjuti permintaan akun; nonaktifkan akun yang pindah tugas | §3 |
| Semester | Tinjau akun aktif dan peran; uji pemulihan cadangan; perbarui catatan perubahan | §3, §7 |
| Saat ada pembaruan | Pasang paket pembaruan aplikasi | §8 |

## 3. Pengguna dan peran

**Membuat akun** (Pengaturan → Pengguna → **+ Pengguna baru**):
1. Isi nama, nama pengguna, dan surel, lalu pilih peran.
2. Peran **Operator K/L** dan **Direktorat Sektor** wajib memiliki unit kerja. Unit kerja menentukan PSN yang dapat dilihat atau diubah.
3. Simpan, lalu serahkan kata sandi sementara melalui saluran resmi (bukan grup percakapan). Pengguna wajib mengganti kata sandi saat login pertama.

**Reset kata sandi**: buka halaman ubah pengguna, lalu klik **Reset kata sandi**.

**Menonaktifkan akun**: hapus centang *Akun aktif* di halaman ubah pengguna. Akun nonaktif langsung dikeluarkan dari sesi. Jangan menghapus akun, agar jejak audit tetap utuh.

**Peran & Hak Akses** (Pengaturan → Peran & Hak Akses):
- Lima peran bawaan (Super Admin, Pimpinan, Tim Koordinasi/PMO, Direktorat Sektor, Operator K/L) tidak dapat dihapus.
- Peran tambahan dapat dibuat dengan mencentang tingkat per modul. Tingkat bersifat kumulatif: Lihat < Input < Verifikasi < Kelola.
- Menu yang tampil di topbar mengikuti izin. Halaman awal setelah login adalah menu pertama yang boleh dibuka.
- Pembatasan per unit kerja berlaku untuk peran yang tercantum di `config/psn_dashboard.php` → `rbac.peran_lihat_terbatas` dan `rbac.peran_ubah_terbatas`.

**Prinsip**:
- Super Admin dibatasi 2–3 orang.
- Satu akun untuk satu orang.
- Peninjauan akun aktif dilakukan setiap semester (Pengaturan → Pengguna, saring Status = Aktif).

## 4. Cut-off dan snapshot

**Otomatis.**
- Penjadwal membangun snapshot bulan lalu setiap tanggal 1 pukul 02.00 WIB.
- Snapshot langsung terbit bila `SNAPSHOT_TERBIT_OTOMATIS=true` (bawaan). Lihat SOP Pemutakhiran §4 untuk memilih pengaturan ini.

**Manual** (Pengaturan → Cut-off & Snapshot):
1. Isi periode `YYYY-MM`. Tanggal cut-off boleh kosong (bawaannya akhir bulan).
2. Centang **Terbitkan** untuk memakai snapshot di dashboard. Centang **Bangun ulang snapshot yang sudah terbit** bila periode tersebut sudah terbit dan perlu dikoreksi.
3. Klik **Bangun snapshot**.

Setara dengan perintah:

```bash
php artisan psn:snapshot 2026-11 --terbit           # bangun & terbitkan
php artisan psn:snapshot 2026-11 --terbit --paksa   # bangun ulang periode yang sudah terbit
php artisan cache:clear
```

Catatan:
- Snapshot yang terbit **mengunci** pengisian periode tersebut (pesan 409).
- Bila integrasi PEKS3 aktif, setiap kiriman PEKS3 membangun ulang snapshot semua cut-off tanpa mengubah status terbit/draf.

## 5. Uji akurasi

Jalankan setelah setiap penerbitan cut-off dan setelah memasang pembaruan yang mengubah logika indikator:

```bash
php artisan psn:uji-akurasi                 # cut-off terbit terbaru
php artisan psn:uji-akurasi 2026-11 --hanya-selisih
```

Hasil wajib **0 selisih**. Bila ada selisih:
1. jangan umumkan angka;
2. bangun ulang snapshot periode tersebut (`--paksa`);
3. jalankan ulang uji akurasi;
4. bila masih berbeda, laporkan kepada pengembang beserta keluaran perintah.

## 6. Integrasi

**SIRENDA PEKS3 → Dashboard** (`docs/integrasi-peks3.md`):
- Pantau di **Pengaturan → Integrasi Data**: kiriman terakhir, antrean, dan operasi arah balik yang gagal (tombol **Ulang**/**Abaikan**).
- Penerapan manual bila antrean tertahan: `php artisan peks3:terapkan --paksa`.
- Periksa satu PSN: `php artisan psn:cek-sinkron <kode_psn>`.
- **Data milik dashboard dipertahankan saat sinkron.** Penerapan kiriman PEKS3 mengganti data inti, tetapi tidak menghapus: kolom debottlenecking isu (akar masalah, dampak, rekomendasi, penyelesaian, PIC), isu yang dibuat di dashboard (termasuk dari temuan kunjungan), aksi tindak lanjut, bukti dokumen yang diunggah, kunjungan lapangan, dampak ekonomi/sosial, dan titik lokasi kabupaten/kota. Ringkasan pemetaan tercatat di laporan penerapan (`milik_dashboard`: dipetakan/dibuat ulang/hilang). Isu yang PSN-nya sudah tidak ada dilaporkan sebagai peringatan, dan tautannya dilepas.
- Kunci rahasia `PEKS3_RAHASIA` hanya ada di `.env` kedua server. Jangan dikirim lewat surel/chat. Ganti bila diduga bocor.

**SIF Dit. PSI** (`docs/integrasi-psi.md`):
- Uji konfigurasi: `php artisan psi:cek`. Sinkron manual: `php artisan psi:sinkron`, atau tombol **Ambil usulan dari PSI** di Perencanaan.
- Server hanya menyimpan **kunci publik**. Kunci privat SIF **tidak boleh** diunggah ke server.

**Penjadwal (cron)** wajib aktif agar snapshot bulanan dan integrasi berjalan. Di cPanel → Cron Jobs, setiap menit:

```
/opt/cpanel/ea-php83/root/usr/bin/php ~/public_html/dashboard.sirenda-psn.id/artisan schedule:run >> /dev/null 2>&1
```

## 7. Cadangan dan pemulihan

**Yang dicadangkan:**
1. basis data (seluruh tabel, termasuk view dan fungsi);
2. folder `storage/app` (dokumen bukti, foto lapangan, unggahan Info PSN);
3. berkas `.env`, disimpan terpisah dan terenkripsi.

**Cara:**
- cPanel → **Backup** → *Download a MySQL Database Backup* dan *Home Directory* (atau **JetBackup** bila tersedia), mingguan; atau
- dari Terminal:
  ```bash
  mysqldump --single-transaction --routines --no-tablespaces -u USER -p NAMA_DB | gzip > ~/cadangan/sirenda-$(date +%F).sql.gz
  tar czf ~/cadangan/storage-$(date +%F).tgz -C ~/public_html/dashboard.sirenda-psn.id storage/app
  ```
- Simpan minimal 4 cadangan mingguan terakhir dan 1 cadangan per bulan selama 12 bulan, **di luar** folder web dan di luar server (unduh ke penyimpanan kantor).

**Pemulihan:**
1. Impor dump ke basis data kosong. Bila asalnya dari server lain, konversi dulu dengan `php tools/konversi-dump-mysql.php`.
2. Ekstrak `storage/app`.
3. Jalankan `php artisan migrate --force` dan `php artisan optimize:clear`.
4. Jalankan uji akurasi.

Uji pemulihan ke basis data uji setiap semester.

Dump basis data dan `.env` berisi data pengguna dan kata sandi. Jangan simpan di repositori atau folder yang dapat diakses web.

## 8. Memasang pembaruan aplikasi

Pembaruan dikirim sebagai zip berisi berkas yang berubah:
1. Cadangkan basis data dan folder aplikasi (File Manager → *Compress*).
2. Ekstrak zip ke folder aplikasi dan timpa berkas lama. Jangan menimpa `.env` dan `storage/`.
3. Jalankan perintah berikut. Perintah `migrate` hanya dijalankan bila zip berisi `database/migrations`.
   ```bash
   php artisan migrate --force
   php artisan config:clear
   php artisan route:clear
   php artisan view:clear
   php artisan cache:clear
   ```
4. Bila zip berisi `public/build`, kosongkan cache peramban (Ctrl+Shift+R).
5. Bila pembaruan menyentuh logika indikator, jalankan uji akurasi.

Hosting tidak memiliki Node.js. Aset CSS/JS (`public/build`) selalu dibangun di lokal dengan `npm run build`, lalu ikut dalam zip.

## 9. Konfigurasi

| Berkas | Isi | Catatan |
|---|---|---|
| `.env` | Koneksi basis data, `APP_URL`, sesi, kunci integrasi, `SNAPSHOT_TERBIT_OTOMATIS`, `PEKS3_*`, `SIF_*` | Izin 600. Setelah diubah, jalankan `php artisan config:clear` |
| `config/psn_dashboard.php` | Semua ambang, bobot, pemetaan kode, TTL cache, batas unggah, jenis dokumen, level EWS, hasil verifikasi lapangan | Ubah hanya sesuai Tata Kelola §6 butir 2, lalu jalankan uji akurasi |

Batas unggah berkas juga dibatasi PHP. Atur `upload_max_filesize` ≥ 20M dan `post_max_size` ≥ 25M di cPanel → MultiPHP INI Editor. Untuk unggah banyak berkas sekaligus, `post_max_size` perlu lebih besar.

## 10. Audit dan keamanan

- Setiap tambah/ubah/hapus data tercatat di tabel `audit_log` dan tampil di Detail Proyek → tab Riwayat. Untuk penelusuran khusus, gunakan query baca-saja di phpMyAdmin, mis. `SELECT * FROM audit_log WHERE tabel='isu' ORDER BY id DESC LIMIT 100`.
- Login dibatasi 20 percobaan per menit dan memakai captcha. Sesi berakhir setelah tidak aktif (`SESSION_LIFETIME`).
- Pastikan `https://<domain>/.env` menghasilkan 403/404.
- `APP_DEBUG=false` di produksi.
- Aktifkan autentikasi dua faktor untuk akun cPanel.

## 11. Penanganan masalah

| Gejala | Penyebab umum | Tindakan |
|---|---|---|
| Halaman baru 404 setelah pembaruan | Cache rute lama | `php artisan route:clear` (tanpa Terminal: hapus `bootstrap/cache/routes-v7.php`) |
| Tampilan tanpa gaya atau badge tidak berwarna | `public/build` belum diperbarui atau cache peramban | Unggah `public/build` dari zip; Ctrl+Shift+R |
| Galat 500 setelah pembaruan | Migrasi belum dijalankan, atau berkas dependensi tidak ikut | `php artisan migrate --force`; periksa `storage/logs` |
| "Belum ada cut-off yang diterbitkan" | Belum ada snapshot terbit | Terbitkan cut-off (§4) |
| Pesan 409 "Periode sudah diterbitkan" saat mengisi | Periode terkunci | Isi pada periode berjalan, atau koreksi sesuai SOP Pemutakhiran §6 |
| Unggah berkas gagal tanpa pesan | Melebihi batas PHP | Naikkan `upload_max_filesize`/`post_max_size` (§9) |
| Angka dashboard tidak berubah setelah data diubah | Cache dashboard atau snapshot belum dibangun ulang | Bangun ulang snapshot; `php artisan cache:clear` |
| Data PEKS3 tidak masuk | Cron mati, `PEKS3_AKTIF=false`, atau tanda tangan ditolak | Periksa Cron Jobs, `.env`, dan Pengaturan → Integrasi Data |

## 12. Serah terima akses

Saat serah terima atau pergantian administrator:
1. ganti kata sandi akun Super Admin dan cPanel;
2. rotasi `PEKS3_RAHASIA` (koordinasi dengan pengelola SIRENDA PEKS3) dan kredensial SIF;
3. nonaktifkan akun konsultan yang tidak lagi diperlukan;
4. catat serah terima dalam berita acara.
