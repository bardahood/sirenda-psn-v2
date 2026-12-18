# SOP Pemutakhiran Data Dashboard PSN

Versi 1.0 · Desember 2026 · Acuan: Bab 6 Konsep Dashboard §6.18, §6.28 Tahap 5, §6.30–6.31. Peran tata kelola: `docs/tata-kelola-data.md`.

## 1. Tujuan dan ruang lingkup

SOP ini mengatur pemutakhiran data PSN secara berkala, agar angka di Dashboard PSN dan laporan berasal dari data yang sudah diisi, diverifikasi, dan dibekukan pada tanggal cut-off yang sama.

Ruang lingkup:
- profil PSN, KP/RO, progres fisik, dan anggaran;
- risiko, isu, dan tindak lanjut;
- regulasi;
- manfaat dan dampak;
- kunjungan lapangan dan bukti dokumen;
- usulan PSN dari SIF Dit. PSI.

## 2. Istilah

| Istilah | Arti |
|---|---|
| Cut-off | Tanggal acuan data, bawaannya hari terakhir bulan (kode periode `YYYY-MM`) |
| Snapshot | Salinan beku data pada cut-off (`snapshot_psn`, `snapshot_kegiatan`, `snapshot_risiko`). Dashboard dan laporan membaca snapshot terbit |
| Terbit | Status snapshot yang dipakai dashboard. Pengisian pada periode terbit terkunci (pesan 409) |
| H | Tanggal cut-off |
| SIRENDA PEKS3 | Aplikasi input data PSN milik Direktorat PEKS3 (sumber kebenaran data proyek) |

## 3. Jalur masuk data

| Jalur | Data | Cara masuk ke dashboard |
|---|---|---|
| **A. SIRENDA PEKS3 (utama)** | Profil, KP/RO, progres, anggaran, risiko, isu, regulasi, indikator, pendanaan, monev | Dikirim otomatis lewat API sinkronisasi. Dashboard menerapkan kiriman dan membangun ulang snapshot semua cut-off (`docs/integrasi-peks3.md`) |
| **B. Menu Pengisian dashboard** | Progres, anggaran, risiko, dan isu per cut-off | Isi → Ajukan → Verifikasi; isian dikirim balik ke SIRENDA PEKS3 bila arah balik aktif |
| **C. Isian langsung di dashboard** | Debottlenecking isu & aksi tindak lanjut, dampak ekonomi/sosial, kunjungan lapangan, bukti dokumen, titik lokasi kabupaten/kota, evaluasi status PSN | Tersimpan langsung dan tercatat di audit log; tampil pada cut-off berjalan. Data ini **tidak ditimpa** sinkron PEKS3 |
| **D. SIF Dit. PSI** | Usulan PSN baru | Tombol **Ambil usulan dari PSI** atau sinkron tiap jam (`docs/integrasi-psi.md`) |

## 4. Kalender bulanan

| Waktu | Kegiatan | Pelaksana | Keluaran |
|---|---|---|---|
| H−5 s.d. H | Pengingat pemutakhiran kepada K/L (surat/WA grup) | PMO (Steward) | Pengingat terkirim |
| Sepanjang bulan s.d. H+10 | Pengisian progres, anggaran, risiko, isu, dan bukti (jalur A/B); pencatatan kunjungan lapangan bila ada | Operator K/L (Provider) | Isian lengkap |
| H+1, 02.00 WIB | Snapshot cut-off H dibangun otomatis oleh penjadwal | Sistem | Snapshot periode H |
| H+1 s.d. H+12 | Verifikasi isian (jalur B): Verifikasi atau Kembalikan dengan catatan | Direktorat Sektor (Verifier) | Status Diverifikasi |
| H+10 | Batas pengisian (bawaan: H + 10 hari; dapat diubah per periode) | — | — |
| H+11 s.d. H+13 | Pemeriksaan kualitas data: keterisian, PSN tanpa pembaruan, anomali deviasi, EWS Merah | PMO (Steward) | Daftar tindak lanjut kualitas |
| H+14 | Bangun ulang dan terbitkan snapshot final; uji akurasi | Super Admin (Administrator) | Snapshot terbit, uji akurasi 0 selisih |
| H+15 | Unduh Laporan Presiden, Matriks Daftar PSN, register risiko | PMO | Bahan laporan |
| Juni & Desember | Laporan Semester | PMO, Pimpinan | Laporan Semester |

**Pengaturan penerbitan otomatis.**
- Bawaan `SNAPSHOT_TERBIT_OTOMATIS=true`: snapshot H+1 langsung terbit. Cocok bila jalur A (SIRENDA PEKS3) menjadi jalur utama, karena setiap kiriman PEKS3 membangun ulang snapshot sehingga koreksi K/L tetap terbawa.
- Bila **jalur B (menu Pengisian)** dipakai sebagai jalur utama, ubah menjadi `SNAPSHOT_TERBIT_OTOMATIS=false`. Dengan begitu, snapshot H+1 berstatus draf dan isian masih bisa diajukan atau diverifikasi sampai Administrator menerbitkannya pada H+14. Snapshot yang terbit mengunci pengisian periode tersebut.

## 5. Prosedur rinci

### 5.1 Data Provider (Operator K/L)
1. Masuk ke SIRENDA PEKS3 (jalur A) atau dashboard → **Pengisian** (jalur B), lalu pilih periode cut-off.
2. Untuk setiap PSN yang diampu:
   - isi rencana dan realisasi progres fisik kumulatif (%) per KP/RO;
   - isi realisasi anggaran;
   - mutakhirkan risiko (kemungkinan × dampak, status perlakuan);
   - mutakhirkan isu (PIC, tenggat, status, tindak lanjut);
   - unggah bukti dukung.
3. Jalur B: klik **Simpan draf**. Setelah lengkap, klik **Simpan & ajukan verifikasi**. Pengajuan ditolak bila ada KP/RO bertarget tahun berjalan tanpa realisasi.
4. Bila isian **Dikembalikan**, baca catatan verifikator, perbaiki, lalu ajukan ulang sebelum H+12.
5. Unggah dokumen pendukung (berita acara, laporan progres, foto) di Detail Proyek → tab **Dokumen, Lapangan & Riwayat**. Pilih jenis dokumen dan, bila relevan, tautkan ke isu atau aksi tindak lanjut.

### 5.2 Verifier (Direktorat Sektor)
1. Buka **Pengisian**, saring status **Diajukan**, lalu klik **Tinjau**.
2. Periksa:
   - kewajaran progres terhadap bulan lalu dan rencana;
   - kesesuaian anggaran;
   - kelengkapan bukti;
   - risiko dan isu baru.
3. Pilih **Verifikasi**, atau **Kembalikan untuk perbaikan** dengan catatan yang jelas (wajib).
4. Bila ada keraguan material, jadwalkan kunjungan lapangan. Catat hasilnya di **Lapangan** → **+ Catat kunjungan**.

### 5.3 Data Steward (Tim Koordinasi/PMO)
1. **Kualitas Data**: periksa keterisian per sektor dan daftar isian kosong, lalu hubungi unit dengan keterisian rendah.
2. **Dashboard → Peringatan Dini**: tinjau PSN level Oranye/Merah dan PSN "tidak ada pembaruan progres".
3. **Risiko & Isu**: pastikan isu kritis memiliki akar masalah, PIC, target, dan aksi tindak lanjut (debottlenecking). Isu lewat tenggat dibahas di rapat koordinasi.
4. **Lapangan**: pastikan setiap temuan kunjungan sudah **dijadikan isu** atau diberi alasan tertulis. Pantau kartu *Temuan belum jadi isu*.
5. Sampaikan daftar tindak lanjut kualitas kepada Verifier dan Provider paling lambat H+13.

### 5.4 Administrator (Super Admin)
1. H+14: buka **Pengaturan → Cut-off & Snapshot**, isi periode `YYYY-MM`, centang **Terbitkan**, lalu klik **Bangun snapshot**. Untuk periode yang sudah terbit, centang juga **Bangun ulang snapshot yang sudah terbit**.
2. Jalankan uji akurasi (lihat Panduan Administrator §5). Hasil harus **0 selisih**. Bila ada selisih, jangan umumkan angka; laporkan kepada Steward.
3. Periksa **Pengaturan → Integrasi Data**: tidak boleh ada kiriman gagal atau antrean tertahan.
4. Informasikan kepada PMO bahwa cut-off sudah terbit.

## 6. Koreksi setelah terbit

1. Provider mengajukan koreksi kepada Verifier (nota dinas/surel) beserta alasan dan bukti.
2. Koreksi material (status PSN, progres > 5 poin persen, nilai investasi) disetujui Data Owner.
3. Koreksi diinput di SIRENDA PEKS3 (jalur A, snapshot dibangun ulang otomatis), atau Administrator membangun ulang snapshot periode tersebut dengan opsi bangun ulang.
4. Administrator menjalankan uji akurasi, lalu Steward mencatat koreksi pada catatan semester.

## 7. Usulan PSN baru (jalur D)

1. PMO mengambil usulan dari SIF (tombol **Ambil usulan dari PSI** di Perencanaan), lalu menetapkan direktorat pengampu.
2. Direktorat Sektor dan PMO mengisi penilaian. Gate KU1–KU3 bersifat mutlak: satu "Tidak" berarti ditolak.
3. Usulan berpenilaian final dibahas di **Sidang Pleno**. Keputusan dicatat, lalu sidang ditandai selesai.
4. PMO menetapkan rekomendasi FINAL, lalu klik **Kirim ke PSI**.

## 8. Indikator kepatuhan SOP

| Indikator | Target | Sumber |
|---|---|---|
| PSN dengan pembaruan progres pada cut-off | ≥ 90% | Dashboard → Peringatan Dini (tanpa data) |
| Isian jalur B terverifikasi sebelum H+14 | 100% | Pengisian (rekap status) |
| Keterisian isian wajib | ≥ 85% | Kualitas Data |
| Snapshot terbit paling lambat H+14 | Setiap bulan | Pengaturan → Cut-off |
| Uji akurasi | 0 selisih | `psn:uji-akurasi` |
| Temuan lapangan dijadikan isu/ditindaklanjuti | 100% | Lapangan (Temuan belum jadi isu = 0) |
