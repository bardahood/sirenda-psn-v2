# Pemetaan Field Project Profile: Dashboard/PEKS3 ↔ SIF

Tindak lanjut Rapat Serah Terima Dashboard 18 Desember 2026, butir 2c: profil proyek di PEKS3 mengadopsi profil SIF; field tambahan dari pengendalian dibagikan Tim Dashboard kepada Tim Database Dit. PSI; profil mengalir dari perencanaan (SIF) ke pengendalian (PEKS3/Dashboard).

Berkas Excel untuk dibagikan: `docs/pemetaan/pemetaan-field-profil-psn.xlsx` (lembar *Pemetaan*, *Usulan tambahan SIF*, *Kode referensi*). Dokumen ini salinan ringkasnya; perubahan dibuat di `docs/pemetaan/buat-pemetaan-profil.py` lalu kedua berkas dibuat ulang: `python3 docs/pemetaan/buat-pemetaan-profil.py docs/pemetaan/pemetaan-field-profil-psn.xlsx docs/pemetaan-field-profil-psn.md`.

## Arti status

- **Ada di SIF**: sudah dikirim SIF dan dibaca Dashboard (`usulan_psi`).
- **Sebagian (perlu penyesuaian)**: ada di SIF tetapi berupa teks bebas, kode berbeda, atau tidak lengkap.
- **Belum ada di SIF**: dipakai pengendalian, belum ada di SIF; diusulkan ditambahkan.
- **Khusus pengendalian**: muncul setelah penetapan/pelaksanaan; tidak perlu di SIF.
- **Khusus SIF**: hanya ada di SIF; disimpan Dashboard sebagai data perencanaan.

## Rekap

- Ada di SIF: 13 field
- Sebagian (perlu penyesuaian): 18 field
- Belum ada di SIF: 15 field
- Khusus pengendalian: 7 field
- Khusus SIF: 3 field

## Pemetaan lengkap

| No. | Kelompok | Field | Kolom Dashboard | Sumber PEKS3 | Padanan SIF | Status | Usulan / keterangan |
|---|---|---|---|---|---|---|---|
| 1 | Identitas | Nama PSN | `psn.nama` | `psn.proyek_psn` | `data_umum.nama_usulan_psn; proyek.nama` | Ada di SIF | – |
| 2 | Identitas | Sub proyek (anggota program) | `psn.sub_proyek` | `psn.sub_proyek` | `proyek_list[].nama_proyek` | Sebagian (perlu penyesuaian) | SIF memuat daftar proyek; dashboard menyimpan satu baris PSN per sub proyek. Perlu kesepakatan pemecahan baris. |
| 3 | Identitas | Jenis PSN (Proyek/Program) | `psn.program_id (terisi = program)` | `psn.program_psn` | `data_umum.jenis_psn` | Ada di SIF | – |
| 4 | Identitas | Program PSN | `psn.program_id → ref_program` | `psn.program_psn` | `—` | Belum ada di SIF | Usul: profil_psn.kode_program (kode ref_program Dashboard). |
| 5 | Identitas | Klaster | `psn.klaster_id → ref_klaster` | `psn.klaster` | `data_umum.klaster (teks)` | Sebagian (perlu penyesuaian) | SIF mengirim nama klaster; usul tambah profil_psn.kode_klaster (R.1–R.14, DP). |
| 6 | Identitas | Sub klaster | `psn.sub_klaster_id` | `psn.sub_klaster` | `—` | Belum ada di SIF | Usul: profil_psn.kode_sub_klaster. |
| 7 | Identitas | Klaster PKPN | `psn.klaster_pkpn_id` | `psn.klaster_pkpn` | `—` | Belum ada di SIF | Usul: profil_psn.kode_klaster_pkpn (kosong bila bukan PKPN). |
| 8 | Identitas | Sektor | `—` | `—` | `data_umum.sektor` | Khusus SIF | Disimpan di usulan_psi; pengendalian memakai klaster. |
| 9 | Identitas | Tahun RKP | `psn.rkp_tahun` | `psn.rkp` | `parameter tahun_rkp` | Ada di SIF | – |
| 10 | Identitas | Kategori RKP (Penetapan Awal/Pemutakhiran) | `psn.kategori_rkp_id (KTGR)` | `psn.kategori_rkp` | `—` | Khusus pengendalian | Diisi Dashboard dari menu Perencanaan > Pemutakhiran RKP. |
| 11 | Identitas | Kode PSN / Kode RKP / Kode Sub | `psn.kode_psn, kode_rkp, kode_sub` | `psn.kode_psn, kode_rkp, kode_sub` | `kode_usulan (sementara)` | Khusus pengendalian | Kode resmi terbit setelah penetapan; SIF cukup menyimpan kode_usulan. |
| 12 | Identitas | Kode KRISNA | `psn.kode_krisna` | `psn.kode_krisna` | `—` | Belum ada di SIF | Usul (opsional): profil_psn.kode_krisna bila K/L sudah memiliki. |
| 13 | Kelembagaan | Pemrakarsa / pengusul | `psn_kelembagaan (PENGUSUL)` | `psn.pengusul (kode PJWB)` | `profil_psn.pemrakarsa (teks)` | Sebagian (perlu penyesuaian) | SIF teks bebas; usul tambah kode instansi (ref_penanggung_jawab / ref_instansi) agar tidak dipetakan manual. |
| 14 | Kelembagaan | Penanggung jawab | `psn_kelembagaan (PENANGGUNG_JAWAB, bisa >1)` | `psn.penanggung_jawab; psn_penanggung_jawab` | `profil_psn.penanggung_jawab (satu teks)` | Sebagian (perlu penyesuaian) | Usul: profil_psn.penanggung_jawab menjadi larik kode. |
| 15 | Kelembagaan | Pelaksana | `psn_kelembagaan (PELAKSANA)` | `psn.pelaksana, psn.pelaksana_2` | `infomemo.pihak_terkait_dan_perannya (teks)` | Sebagian (perlu penyesuaian) | Usul: profil_psn.pelaksana[] terstruktur. |
| 16 | Kelembagaan | Pengelola | `psn_kelembagaan (PENGELOLA)` | `psn.pengelola` | `—` | Belum ada di SIF | Usul: profil_psn.pengelola. |
| 17 | Kelembagaan | Kontraktor / supervisi | `psn_kelembagaan (KONTRAKTOR, SUPERVISI)` | `psn.kontraktor, psn.supervisi` | `—` | Khusus pengendalian | Muncul saat pelaksanaan; tidak perlu di SIF. |
| 18 | Kelembagaan | Unit pengampu Bappenas | `psn_unit_pengampu` | `unit_pengampu.unit` | `— (Dashboard: pemetaan usulan → unit kerja)` | Khusus pengendalian | Ditetapkan Bappenas di Dashboard (tab Pemetaan usulan). |
| 19 | Kelembagaan | Stakeholder mapping (level 1–4) | `psn_stakeholder jenis A` | `psn_stakeholder` | `struktur_kelembagaan / kesiapan.pihak[] (diagram)` | Sebagian (perlu penyesuaian) | Diagram SIF berisi kotak & relasi, bukan tabel level. Usul: pihak[].level (1–4) dan pihak[].peran. |
| 20 | Kelembagaan | Kerangka kelembagaan | `psn_stakeholder jenis B` | `psn_stakeholder` | `kesiapan.pihak[], relasi[]` | Sebagian (perlu penyesuaian) | Sudah dapat ditampilkan ulang dari JSON kanvas. |
| 21 | Lokasi | Provinsi | `psn_lokasi.provinsi_kode (kode BPS)` | `lokasi_psn.provinsi` | `profil_psn.provinsi[] (nama)` | Sebagian (perlu penyesuaian) | SIF mengirim nama; usul tambah kode BPS 2 digit. |
| 22 | Lokasi | Kabupaten/kota | `psn_lokasi.kabupaten_kode` | `lokasi_psn.kabupaten` | `proyek.lokasi (teks)` | Belum ada di SIF | Usul: profil_psn.kabupaten_kota[] (kode BPS 4 digit). |
| 23 | Lokasi | Titik koordinat | `psn_lokasi.lat/lng; psn_titik` | `— (baru di v2)` | `—` | Belum ada di SIF | Usul: profil_psn.titik_lokasi[] (titik/garis) — wajib sejak pengusulan (catatan 29 Des, Q-40 s.d. Q-44 di integrasi-psi.md §7). Dashboard sudah siap menerima (usulan_titik). |
| 24 | Nilai & pendanaan | Nilai investasi | `psn.nilai_investasi_rp (Rupiah penuh)` | `psn.nilai_investasi` | `profil_psn.nilai_investasi_miliar` | Ada di SIF | Dashboard mengalikan 10⁹. |
| 25 | Nilai & pendanaan | Rencana investasi (CAPEX) | `psn.rencana_investasi_rp` | `psn.rencana_investasi` | `rincian_tambahan.capex` | Ada di SIF | – |
| 26 | Nilai & pendanaan | Sumber pendanaan | `psn_sumber_dana.sumber_dana_id (A APBN, B APBD, C BUMN, D Badan Usaha/Swasta, E Lainnya)` | `psn_pendanaan.pendanaan (DANA)` | `profil_psn.sumber_pembiayaan (kode 1, 2, …)` | Sebagian (perlu penyesuaian) | Kode SIF belum dipetakan ke A–E (Q-33). Mohon tabel padanan atau kirim kode A–E; sumber dapat lebih dari satu. |
| 27 | Nilai & pendanaan | Porsi per sumber dana | `psn_sumber_dana.nilai_rp` | `psn_pendanaan.nilai` | `—` | Belum ada di SIF | Usul: profil_psn.pendanaan[]. |
| 28 | Nilai & pendanaan | Skema pembiayaan (KPBU, dll.) | `— (usulan_psi)` | `—` | `rincian_usulan.kriteria_kesiapan.rencana_pembiayaan.sumber_skema` | Khusus SIF | Disimpan di usulan_psi. |
| 29 | Nilai & pendanaan | OPEX, EIRR, FIRR, NPV, BCR | `usulan_psi.infomemo` | `—` | `data_umum.infomemo.*; rincian_tambahan.opex` | Khusus SIF | Tidak ada di PEKS3; ditampilkan di Profil PSN (SIF). |
| 30 | Status & waktu | Status/tahap PSN | `psn.status_psn_id` | `psn.status_psn` | `—` | Khusus pengendalian | Status usulan SIF berbeda makna. |
| 31 | Status & waktu | Target tahun selesai | `psn.tahun_selesai` | `psn.tahun_selesai` | `rincian_tambahan.target_penyelesaian` | Ada di SIF | – |
| 32 | Status & waktu | Keterangan tahun selesai / tahapan | `psn.ket_tahun_selesai` | `psn.ket_tahun` | `rincian_tambahan.tahapan_pelaksanaan; proyek.indikasi_jadwal` | Sebagian (perlu penyesuaian) | – |
| 33 | Status & waktu | Target tahunan | `psn_target_tahunan` | `target_psn` | `—` | Belum ada di SIF | Usul: profil_psn.target_tahunan[] (selaras jalur kritis). |
| 34 | Status & waktu | Tahun penetapan | `psn.tahun_terbit` | `psn.tahun_terbit` | `—` | Khusus pengendalian | Diisi saat penetapan Perpres. |
| 35 | Uraian profil | Deskripsi | `psn.deskripsi` | `psn.deskripsi` | `infomemo.deskripsi_singkat` | Ada di SIF | – |
| 36 | Uraian profil | Tujuan utama | `psn_profil_item (TYIT C)` | `psn_item C` | `proyek.tujuan; rincian_usulan.profil_proyek.tujuan` | Ada di SIF | – |
| 37 | Uraian profil | Output | `psn.output; psn_profil_item (TYIT L)` | `psn.output; psn_item L` | `infomemo.output_yang_dihasilkan` | Ada di SIF | – |
| 38 | Uraian profil | Manfaat | `psn_profil_item (TYIT K)` | `psn_item K` | `infomemo.tujuan_dan_manfaat_proyek` | Ada di SIF | – |
| 39 | Uraian profil | Dampak | `psn.dampak; psn_profil_item (TYIT J)` | `psn.dampak; psn_item J` | `infomemo.trisula_* (sebagian)` | Belum ada di SIF | Usul: infomemo.dampak. |
| 40 | Uraian profil | Urgensi | `psn_profil_item (TYIT A)` | `psn_item A` | `—` | Belum ada di SIF | Usul: infomemo.urgensi. |
| 41 | Uraian profil | Dasar hukum / dasar penetapan | `psn.dasar_penetapan; psn_profil_item (TYIT B)` | `psn.dasar_penetapan; psn_item B` | `—` | Belum ada di SIF | Usul: infomemo.dasar_hukum. |
| 42 | Uraian profil | Data teknis / lingkup | `psn_profil_item (TYIT E)` | `psn_item E` | `infomemo.lingkup_pekerjaan; rincian_usulan.profil_proyek.rangkuman_lingkup` | Sebagian (perlu penyesuaian) | – |
| 43 | Uraian profil | Indikator PP / prioritas nasional | `psn_profil_item (TYIT F)` | `psn_item F` | `infomemo.prioritas_nasional, program_prioritas, kegiatan_prioritas` | Sebagian (perlu penyesuaian) | – |
| 44 | Uraian profil | Keterkaitan SDGs | `psn_sdgs (SDGS 1–17); psn_profil_item (TYIT D)` | `psn_sdgs` | `—` | Belum ada di SIF | Usul: profil_psn.sdgs[]. |
| 45 | Uraian profil | KPU (kriteria penetapan) | `psn.kpu` | `psn.kpu` | `rincian_usulan.kriteria_utama` | Sebagian (perlu penyesuaian) | – |
| 46 | Uraian profil | Diagram kerangka kerja logis | `psn.file_kerangka; psn_profil_item (TYIT G)` | `psn.file_kerangka; psn_item G` | `— (lampiran)` | Sebagian (perlu penyesuaian) | Dapat dikirim sebagai lampiran berjenis khusus (usul kode attachment_type). |
| 47 | Uraian profil | Gambar / visualisasi proyek | `psn.file_gambar; psn.file_visualisasi` | `psn.file_gambar; psn.file_visualisasi` | `files / lampiran` | Sebagian (perlu penyesuaian) | Usul kode jenis lampiran "gambar_proyek". |
| 48 | Manfaat & dukungan | Trisula (SDM, ekonomi, kemiskinan) | `trisula, trisula_target` | `psn_trisula` | `infomemo.trisula_sdm/ekonomi/kemiskinan (teks)` | Sebagian (perlu penyesuaian) | PEKS3 memakai target angka per triwulan; SIF teks naratif. |
| 49 | Manfaat & dukungan | Penerima manfaat | `penerima_manfaat, penerima_manfaat_target` | `psn_penerima` | `—` | Belum ada di SIF | Usul: profil_psn.penerima_manfaat[]. |
| 50 | Manfaat & dukungan | Indikator manfaat | `indikator, indikator_target` | `psn_indikator` | `—` | Belum ada di SIF | Usul: profil_psn.indikator_manfaat[]. |
| 51 | Manfaat & dukungan | Fasilitas yang dibutuhkan | `psn_fasilitas (FAST A–I, per tahun)` | `psn_fasilitas` | `infomemo.dukungan_diperlukan (teks)` | Sebagian (perlu penyesuaian) | Usul: profil_psn.fasilitas[] memakai kode A–I. |
| 52 | Manfaat & dukungan | Dukungan diperlukan | `psn_dukungan.uraian` | `dukungan_psn` | `infomemo.dukungan_diperlukan` | Ada di SIF | – |
| 53 | Manfaat & dukungan | Hal yang diperhatikan / risiko awal | `risiko (register)` | `psn_risiko` | `infomemo.hal_yang_diperhatikan (teks)` | Sebagian (perlu penyesuaian) | Risiko terstruktur diisi di pengendalian. |
| 54 | Jalur kritis | Critical path | `kegiatan (sumber_cp = SIF), usulan_jalur_kritis` | `psn_kegiatan_cp` | `kesiapan.jalur_kritis[]` | Ada di SIF | Sudah terintegrasi (ERD 18 Des); menunggu pembaruan ERD Dit. PSI. |
| 55 | Kontak | PIC proyek | `psn.pic_nama` | `psn.pic` | `proposer.nama (data pribadi)` | Ada di SIF | Data pribadi: tidak ditampilkan di laporan publik. |
| 56 | Kontak | Ketersediaan informasi | `psn.ketersediaan_info_id (SKIF)` | `psn.status` | `—` | Khusus pengendalian | Dihitung/diisi pengendalian. |

## Hal yang perlu dikonfirmasi Dit. PSI

1. Tabel padanan kode `profil_psn.sumber_pembiayaan` (1, 2, …) ke kode sumber dana Dashboard A–E, atau SIF mengirim kode A–E (Q-33).
2. Kesediaan menambah kode referensi (klaster, instansi/PJWB, provinsi & kabupaten/kota BPS) di samping teks, agar tidak ada pemetaan manual.
3. Field baru `profil_psn.*` dan `infomemo.*` pada lembar *Usulan tambahan SIF*, termasuk struktur larik (penerima manfaat, indikator, SDGs, fasilitas, titik lokasi).
4. Jenis lampiran khusus untuk diagram kerangka kerja logis dan gambar proyek.
5. Jadwal pembaruan ERD (butir 2e) agar Dashboard menyesuaikan sinkronisasi.
