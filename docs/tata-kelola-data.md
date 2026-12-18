# Tata Kelola Data Dashboard PSN

Versi 1.0 · Desember 2026 · Acuan: Bab 6 Konsep Dashboard §6.18 (Data Quality dan Data Governance), §6.25 (Security dan Access Control), §6.30 (Governance Dashboard PSN), §6.31 (Single Source of Truth).

Dokumen ini menetapkan peran, tanggung jawab, dan aturan pengelolaan data Dashboard PSN. Prosedur rinciannya ada di:
- **SOP Pemutakhiran Data** (`docs/sop-pemutakhiran-data.md`): siklus bulanan;
- **SOP Penggunaan Dashboard** (`docs/sop-penggunaan.md`): pemanfaatan per peran;
- **Panduan Administrator** (`docs/panduan-administrator.md`): administrasi sistem.

## 1. Prinsip tata kelola (§6.30)

| Prinsip | Penerapan di Dashboard PSN |
|---|---|
| Single Source of Truth | Data profil dan pemutakhiran PSN bersumber dari SIRENDA PEKS3 dan dikirim otomatis lewat API sinkronisasi. Usulan PSN bersumber dari SIF Dit. PSI. Angka dashboard dan laporan dibaca dari *snapshot* cut-off yang sama (`snapshot_*`). |
| Data Ownership | Setiap PSN memiliki K/L penanggung jawab dan direktorat pengampu di Bappenas (`psn_unit_pengampu`). |
| Data Stewardship | Tim Koordinasi/PMO memantau kualitas data (menu Kualitas Data) dan menindaklanjuti kekosongan atau anomali. |
| Validation | Isian bulanan berjenjang: Draf → Diajukan → Diverifikasi/Dikembalikan. Gate dan skor penilaian usulan dihitung oleh sistem. |
| Traceability | Setiap tambah/ubah/hapus tercatat di `audit_log` (nilai lama dan baru, pengguna, waktu), dan tampil di tab *Riwayat*. Bukti dokumen dan kunjungan lapangan tertaut ke isu dan tindak lanjut. |
| Access Control | Hak akses berbasis peran dan modul (lihat < input < verifikasi < kelola). Pembatasan per unit kerja ditegakkan di tingkat query. |
| Audit Trail | `audit_log` tidak dapat diubah dari antarmuka. Hapus data bersifat lunak (*soft delete*). |
| Periodic Update | Siklus cut-off bulanan (akhir bulan) dan laporan semester. |
| Change Management | Perubahan ambang, bobot, dan pemetaan kode hanya di `config/psn_dashboard.php`. Perubahan skema hanya aditif. Setiap perubahan logika indikator wajib lulus `psn:uji-akurasi` (0 selisih). |
| Continuous Improvement | Hasil validasi pengguna, temuan kualitas data, dan temuan lapangan menjadi masukan perbaikan per semester (§7). |

## 2. Peran tata kelola (§6.18.2) dan pemetaannya

| Peran tata kelola | Tanggung jawab | Pelaksana (organisasi) | Peran di aplikasi |
|---|---|---|---|
| **Data Owner** (pemilik informasi) | Menetapkan definisi dan kebenaran substansi data PSN di wilayah kewenangannya; menyetujui koreksi data yang material | Pimpinan K/L penanggung jawab PSN (data proyek). Kedeputian Bidang Sarana dan Prasarana Bappenas (Daftar PSN, kodefikasi, status evaluasi) | — (keputusan di luar aplikasi; dicatat melalui Direktorat Sektor/PMO) |
| **Data Steward** (pengelola kualitas data) | Memantau keterisian, konsistensi, dan ketepatan waktu; menindaklanjuti anomali; memelihara kamus data dan kamus indikator | Tim Koordinasi/PMO PSN | **Tim Koordinasi/PMO** |
| **Data Provider** (penyedia data) | Mengisi dan memutakhirkan data PSN beserta bukti dukung sebelum batas pengisian | Operator/unit pengampu di K/L, melalui SIRENDA PEKS3 atau menu Pengisian | **Operator K/L** |
| **Verifier** (verifikator) | Memeriksa kewajaran isian dan bukti; memverifikasi atau mengembalikan dengan catatan | Direktorat sektor pengampu di Bappenas | **Direktorat Sektor** |
| **Dashboard Administrator** | Mengelola akun, peran, cut-off/snapshot, master data, integrasi, cadangan, dan pembaruan aplikasi | Unit pengelola TI/Pusdatin Bappenas (bersama PMO selama masa transisi) | **Super Admin** |
| **Decision Maker** | Memanfaatkan informasi untuk keputusan dan arahan tindak lanjut | Pimpinan Bappenas dan Kemenko terkait | **Pimpinan** |

Catatan:
- Satu orang dapat memegang lebih dari satu peran tata kelola, tetapi **Data Provider dan Verifier untuk PSN yang sama harus orang yang berbeda**. Aplikasi memisahkan keduanya melalui alur pengajuan dan verifikasi.
- Akun Super Admin dibatasi paling banyak 2–3 orang dan tidak dipakai untuk pengisian rutin.
- Pembagian akses per peran aplikasi dirinci di `docs/panduan-akses-peran.md` dan Pengaturan → Peran & Hak Akses.

## 3. Matriks RACI per domain data

R = melaksanakan, A = akuntabel/menyetujui, C = dikonsultasikan, I = diinformasikan.

| Domain data | Data Owner | Data Steward (PMO) | Data Provider (K/L) | Verifier (Dit. Sektor) | Administrator | Decision Maker |
|---|:-:|:-:|:-:|:-:|:-:|:-:|
| Profil PSN, lokasi, pendanaan | A | C | R | C | I | I |
| Progres fisik & anggaran bulanan | A | C | R | R (verifikasi) | I | I |
| Risiko & isu, tindak lanjut | A | R (debottlenecking) | R | C | I | I |
| Kunjungan lapangan & bukti dokumen | C | R | R | R | I | I |
| Manfaat & dampak (Trisula, penerima manfaat) | A | R | R | C | I | I |
| Evaluasi status & kodefikasi PSN | A (Kedeputian) | R | C | C | I | I |
| Usulan PSN & penilaian | A (Kedeputian) | R | R (pengusul) | R (penilaian sektor) | I | I |
| Cut-off, snapshot, penerbitan | I | A | I | I | R | I |
| Akun, peran, master data | I | C | I | I | R/A | I |
| Ambang & bobot indikator (`config`) | A (Kedeputian) | R | I | C | R (pasang) | I |
| Laporan Presiden & Semester | C | R | I | C | I | A |

## 4. Dimensi kualitas data (§6.18.1) dan kontrolnya

| Dimensi | Kontrol di aplikasi | Pemantau |
|---|---|---|
| Accuracy | Verifikasi berjenjang; kunjungan lapangan membandingkan kondisi aktual dengan laporan (hasil verifikasi Sesuai/Sebagian/Tidak sesuai); `psn:uji-akurasi` membandingkan dashboard dengan basis data | Verifier, Steward |
| Completeness | Menu Kualitas Data (keterisian per sektor, *heatmap*, daftar isian kosong); pengajuan ditolak bila KP/RO bertarget tahun berjalan belum memiliki realisasi | Steward |
| Consistency | Satu sumber per domain (PEKS3, SIF); pemetaan kode di `config/psn_dashboard.php`; snapshot per cut-off | Steward, Administrator |
| Timeliness | Batas pengisian = tanggal cut-off + 10 hari; EWS memberi peringatan "tidak ada pembaruan progres"; tanggal pembaruan terakhir tampil di Detail Proyek | Steward, Verifier |
| Validity | Validasi isian (rentang, format, tanggal, ekstensi berkas); kode status disimpan sebagai kode baku | Sistem |
| Uniqueness | Kode PSN unik; impor memakai `legacy_id`/`legacy_ref` agar tidak terduplikasi | Administrator |
| Traceability | `audit_log`, tab Riwayat, bukti dokumen tertaut ke isu/aksi/kunjungan | Steward, Administrator |

## 5. Siklus tata kelola (§6.30)

```
Data Input → Validation → Approval → Dashboard → Monitoring → Analysis → Decision → Action → Update
```

| Tahap | Pelaksana | Di aplikasi |
|---|---|---|
| Data Input | Data Provider | SIRENDA PEKS3 / menu Pengisian; Monitoring Lapangan; unggah dokumen |
| Validation | Verifier, Steward | Pengisian & Verifikasi; Kualitas Data |
| Approval | Administrator (atas arahan Steward) | Pengaturan → Cut-off & Snapshot (terbit) |
| Dashboard | Sistem | Dashboard (Ikhtisar, Pelaksanaan, Peringatan Dini, Manfaat & Dampak), Profile PSN, Peta |
| Monitoring | Steward, Verifier | EWS 4 level, KPI Waktu, Risiko & Isu |
| Analysis | Steward | Matriks Daftar PSN, Evaluasi Status, Debottlenecking |
| Decision | Decision Maker | Laporan Presiden, Laporan Semester, rapat koordinasi |
| Action | Data Provider, PIC isu | Aksi tindak lanjut isu (PIC, target, status, bukti) |
| Update | Data Provider | Pemutakhiran pada cut-off berikutnya |

## 6. Aturan pengelolaan

1. **Koreksi data setelah cut-off terbit.** Koreksi diajukan Data Provider kepada Verifier dengan alasan dan bukti. Koreksi material (status PSN, progres > 5 poin persen, nilai investasi) disetujui Data Owner. Administrator membangun ulang snapshot periode terkait (`--paksa`), lalu menjalankan uji akurasi. Jejak koreksi tersimpan di `audit_log`.
2. **Perubahan definisi indikator, ambang, atau bobot.** Steward mengusulkan, Data Owner (Kedeputian) menyetujui, dan Administrator memasang perubahan di `config/psn_dashboard.php` serta memperbarui `docs/kamus-indikator.md`. Uji akurasi harus 0 selisih sebelum diterbitkan.
3. **Akun pengguna.** Akun bersifat perorangan dan tidak boleh dipakai bersama. Permintaan akun disampaikan melalui surat/nota dinas unit. Akun pegawai yang pindah tugas dinonaktifkan paling lambat 5 hari kerja. Peninjauan akun aktif dilakukan setiap semester.
4. **Kerahasiaan.** Skor penilaian usulan dan catatan PMO bersifat internal Bappenas. Data pribadi pengguna tidak diekspor. Dump basis data, `.env`, laporan ETL, dan kunci privat integrasi tidak boleh dibagikan atau disimpan di repositori.
5. **Retensi.** Snapshot cut-off terbit dan `audit_log` disimpan selama aplikasi beroperasi. Berkas bukti yang dihapus dari antarmuka tetap disimpan di server untuk penelusuran.

## 7. Perbaikan berkelanjutan

Setiap semester, bersamaan dengan Laporan Semester, Steward menyusun catatan singkat berisi:
- capaian keterisian dan ketepatan waktu per sektor (menu Kualitas Data);
- hasil verifikasi kunjungan lapangan (proporsi Tidak sesuai/Sebagian);
- isu kualitas data yang berulang dan usulan perbaikan aplikasi atau prosedur;
- daftar perubahan konfigurasi dan aplikasi selama semester.

Catatan ini dibahas bersama Data Owner dan Administrator untuk menetapkan prioritas perbaikan semester berikutnya.
