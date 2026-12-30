# Bukti Dokumen & Monitoring Lapangan

Menjawab Bab 6 Konsep Dashboard §6.16 (Field Monitoring) dan §6.17 (Dokumen & Bukti), butir gap 8 dan 9.

## 1. Bukti dokumen per PSN (§6.17)

**Letak:** Detail Proyek → tab *Dokumen, Lapangan & Riwayat* → panel **Dokumen & Bukti**; juga dari halaman isu (panel **Bukti Dokumen**) dan halaman kunjungan lapangan (panel **Dokumentasi & Bukti**).

| Isian | Keterangan |
|---|---|
| Jenis dokumen | `config('psn_dashboard.dokumen.jenis')`: Dokumen perencanaan, Laporan progres, Laporan monitoring, Berita acara, Dokumen verifikasi, Foto lapangan, Rekomendasi, Bukti tindak lanjut, Dokumen pendukung |
| Judul, tanggal dokumen, keterangan | Tanggal tidak boleh melewati hari ini |
| Berkas | Maks. 10 berkas sekali unggah, 20 MB per berkas; pdf, jpg, jpeg, png, doc, docx, xls, xlsx, ppt, pptx (atur di `dokumen.maks_berkas`, `maks_kb`, `ekstensi`) |
| Tautan | Alternatif berkas (https://…), mis. tautan repositori K/L |
| Tautan bukti | Opsional: isu, aksi tindak lanjut, atau kunjungan lapangan — harus milik PSN yang sama |

**Penyimpanan & keamanan.** Berkas baru disimpan di disk privat (`storage/app/private/dokumen/{psn_id}`), tidak dapat dibuka langsung lewat URL publik. Berkas dibuka lewat rute `GET /dokumen/{id}` yang melewati global scope cakupan PSN: pengguna terbatas yang membuka dokumen PSN di luar cakupannya mendapat 404. PDF dan gambar ditampilkan di peramban; format lain diunduh. Dokumen lama (hasil impor) yang tersimpan di disk `public` tetap dapat dibuka lewat rute yang sama.

**Hak akses.** Melihat: `detail.lihat`. Mengunggah/menghapus: `detail.input` **atau** `risiko.input`; peran ubah terbatas (Operator K/L, Direktorat Sektor) hanya pada PSN yang diampu. Hapus bersifat lunak (berkas dipertahankan untuk penelusuran). Semua perubahan tercatat di `audit_log`.

## 2. Monitoring lapangan (§6.16)

**Letak:** menu topbar **Lapangan** (`/monitoring-lapangan`), serta panel **Kunjungan Lapangan** pada tab Dokumen di Detail Proyek.

Alur: **Kunjungan lapangan → Verifikasi kondisi aktual → Temuan → Isu & tindak lanjut (debottlenecking) → Dashboard.**

| Isian | Keterangan |
|---|---|
| PSN, tanggal kunjungan, lokasi, tim | Wajib |
| Kondisi aktual | Uraian kondisi di lapangan |
| Hasil verifikasi | Sesuai laporan / Sebagian sesuai / Tidak sesuai (`monitoring_lapangan.hasil_verifikasi`) |
| Progres fisik di lapangan (%) | Opsional, pembanding progres yang dilaporkan |
| Temuan, rekomendasi, tindak lanjut | Teks bebas |
| Dokumentasi | Foto & dokumen verifikasi diunggah di halaman kunjungan (jenis awal: Foto lapangan) |

**Jadikan isu.** Tombol *Jadikan isu & tindak lanjut* membuat isu berstatus Terbuka pada PSN tersebut (uraian = temuan, dampak = kondisi aktual, rekomendasi = rekomendasi) dan menautkannya ke kunjungan. Isu ini langsung masuk alur debottlenecking (akar masalah, PIC, aksi tindak lanjut), KPI penyelesaian isu, EWS (isu terbuka/lewat tenggat), dan dashboard. Foto/dokumen kunjungan ikut tampil sebagai bukti di halaman isu.

**Rekap halaman Monitoring Lapangan:** jumlah kunjungan, PSN dikunjungi, sebaran hasil verifikasi (klik untuk menyaring), dan *temuan belum jadi isu*. Filter: cari PSN, tahun kunjungan, hasil verifikasi, PSN tertentu (`?psn=`). Urutan daftar: tanggal kunjungan terbaru, lalu id.

**Hak akses.** Melihat: `risiko.lihat` (Operator K/L hanya PSN yang diampu). Mencatat/mengubah/menghapus/menjadikan isu: `risiko.input`; peran ubah terbatas hanya pada PSN yang diampu. Semua perubahan tercatat di `audit_log`.

## 3. Skema (aditif)

Migrasi `2026_12_16_100000_create_kunjungan_lapangan_dan_bukti_dokumen`:
- tabel baru `kunjungan_lapangan`;
- kolom baru `psn_dokumen`: `jenis`, `tanggal_dokumen`, `nama_berkas`, `ukuran`, `mime`, `isu_id`, `isu_tindak_lanjut_id`, `kunjungan_lapangan_id`.

Rincian kolom: `docs/kamus-data.md`.
