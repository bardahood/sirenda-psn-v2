# Generator pemetaan field Project Profile PEKS3/Dashboard <-> SIF (rapat 18 Des 2026 butir 2c).
import sys
from openpyxl import Workbook
from openpyxl.styles import Font, PatternFill, Alignment, Border, Side

ADA, SEBAGIAN, BELUM, PENGENDALIAN, SIF = 'Ada di SIF', 'Sebagian (perlu penyesuaian)', 'Belum ada di SIF', 'Khusus pengendalian', 'Khusus SIF'
# (kelompok, field, kolom dashboard, sumber PEKS3, padanan SIF, status, tipe, contoh, usulan field SIF / keterangan)
R = [
 ('Identitas','Nama PSN','psn.nama','psn.proyek_psn','data_umum.nama_usulan_psn; proyek.nama',ADA,'teks','Bendungan Contoh',''),
 ('Identitas','Sub proyek (anggota program)','psn.sub_proyek','psn.sub_proyek','proyek_list[].nama_proyek',SEBAGIAN,'teks','Seksi 1 Ruas A–B','SIF memuat daftar proyek; dashboard menyimpan satu baris PSN per sub proyek. Perlu kesepakatan pemecahan baris.'),
 ('Identitas','Jenis PSN (Proyek/Program)','psn.program_id (terisi = program)','psn.program_psn','data_umum.jenis_psn',ADA,'pilihan','Proyek',''),
 ('Identitas','Program PSN','psn.program_id → ref_program','psn.program_psn','—',BELUM,'kode referensi','PRG-07','Usul: profil_psn.kode_program (kode ref_program Dashboard).'),
 ('Identitas','Klaster','psn.klaster_id → ref_klaster','psn.klaster','data_umum.klaster (teks)',SEBAGIAN,'kode referensi','R.4 Swasembada Air','SIF mengirim nama klaster; usul tambah profil_psn.kode_klaster (R.1–R.14, DP).'),
 ('Identitas','Sub klaster','psn.sub_klaster_id','psn.sub_klaster','—',BELUM,'kode referensi','R.4.2','Usul: profil_psn.kode_sub_klaster.'),
 ('Identitas','Klaster PKPN','psn.klaster_pkpn_id','psn.klaster_pkpn','—',BELUM,'kode referensi','A','Usul: profil_psn.kode_klaster_pkpn (kosong bila bukan PKPN).'),
 ('Identitas','Sektor','—','—','data_umum.sektor',SIF,'teks','Sumber Daya Air','Disimpan di usulan_psi; pengendalian memakai klaster.'),
 ('Identitas','Tahun RKP','psn.rkp_tahun','psn.rkp','parameter tahun_rkp',ADA,'tahun','2027',''),
 ('Identitas','Kategori RKP (Penetapan Awal/Pemutakhiran)','psn.kategori_rkp_id (KTGR)','psn.kategori_rkp','—',PENGENDALIAN,'kode A/B','B Pemutakhiran','Diisi Dashboard dari menu Perencanaan > Pemutakhiran RKP.'),
 ('Identitas','Kode PSN / Kode RKP / Kode Sub','psn.kode_psn, kode_rkp, kode_sub','psn.kode_psn, kode_rkp, kode_sub','kode_usulan (sementara)',PENGENDALIAN,'teks','PSN-2027-041','Kode resmi terbit setelah penetapan; SIF cukup menyimpan kode_usulan.'),
 ('Identitas','Kode KRISNA','psn.kode_krisna','psn.kode_krisna','—',BELUM,'teks','033.06.xx','Usul (opsional): profil_psn.kode_krisna bila K/L sudah memiliki.'),
 ('Kelembagaan','Pemrakarsa / pengusul','psn_kelembagaan (PENGUSUL)','psn.pengusul (kode PJWB)','profil_psn.pemrakarsa (teks)',SEBAGIAN,'kode referensi','Kementerian PU','SIF teks bebas; usul tambah kode instansi (ref_penanggung_jawab / ref_instansi) agar tidak dipetakan manual.'),
 ('Kelembagaan','Penanggung jawab','psn_kelembagaan (PENANGGUNG_JAWAB, bisa >1)','psn.penanggung_jawab; psn_penanggung_jawab','profil_psn.penanggung_jawab (satu teks)',SEBAGIAN,'daftar kode','[Kementerian PU, Pemprov Jabar]','Usul: profil_psn.penanggung_jawab menjadi larik kode.'),
 ('Kelembagaan','Pelaksana','psn_kelembagaan (PELAKSANA)','psn.pelaksana, psn.pelaksana_2','infomemo.pihak_terkait_dan_perannya (teks)',SEBAGIAN,'daftar kode','BUJT PT Contoh','Usul: profil_psn.pelaksana[] terstruktur.'),
 ('Kelembagaan','Pengelola','psn_kelembagaan (PENGELOLA)','psn.pengelola','—',BELUM,'kode referensi','BLU Contoh','Usul: profil_psn.pengelola.'),
 ('Kelembagaan','Kontraktor / supervisi','psn_kelembagaan (KONTRAKTOR, SUPERVISI)','psn.kontraktor, psn.supervisi','—',PENGENDALIAN,'teks','PT Konstruksi A','Muncul saat pelaksanaan; tidak perlu di SIF.'),
 ('Kelembagaan','Unit pengampu Bappenas','psn_unit_pengampu','unit_pengampu.unit','— (Dashboard: pemetaan usulan → unit kerja)',PENGENDALIAN,'kode unit','Dit. SDA dan Irigasi','Ditetapkan Bappenas di Dashboard (tab Pemetaan usulan).'),
 ('Kelembagaan','Stakeholder mapping (level 1–4)','psn_stakeholder jenis A','psn_stakeholder','struktur_kelembagaan / kesiapan.pihak[] (diagram)',SEBAGIAN,'tabel','Level 1 Kebijakan: Kemenko','Diagram SIF berisi kotak & relasi, bukan tabel level. Usul: pihak[].level (1–4) dan pihak[].peran.'),
 ('Kelembagaan','Kerangka kelembagaan','psn_stakeholder jenis B','psn_stakeholder','kesiapan.pihak[], relasi[]',SEBAGIAN,'diagram','—','Sudah dapat ditampilkan ulang dari JSON kanvas.'),
 ('Lokasi','Provinsi','psn_lokasi.provinsi_kode (kode BPS)','lokasi_psn.provinsi','profil_psn.provinsi[] (nama)',SEBAGIAN,'daftar kode BPS','["32"]','SIF mengirim nama; usul tambah kode BPS 2 digit.'),
 ('Lokasi','Kabupaten/kota','psn_lokasi.kabupaten_kode','lokasi_psn.kabupaten','proyek.lokasi (teks)',BELUM,'daftar kode BPS','["32.12"]','Usul: profil_psn.kabupaten_kota[] (kode BPS 4 digit).'),
 ('Lokasi','Titik koordinat','psn_lokasi.lat/lng; psn_titik','— (baru di v2)','—',BELUM,'larik {nama, lat, lng}','{"nama":"Bendung utama","lat":-6.5,"lng":107.4}','Usul: profil_psn.titik_lokasi[] untuk peta sebaran.'),
 ('Nilai & pendanaan','Nilai investasi','psn.nilai_investasi_rp (Rupiah penuh)','psn.nilai_investasi','profil_psn.nilai_investasi_miliar',ADA,'angka','1000 (miliar) → 1.000.000.000.000','Dashboard mengalikan 10⁹.'),
 ('Nilai & pendanaan','Rencana investasi (CAPEX)','psn.rencana_investasi_rp','psn.rencana_investasi','rincian_tambahan.capex',ADA,'angka Rupiah','1000000000000',''),
 ('Nilai & pendanaan','Sumber pendanaan','psn_sumber_dana.sumber_dana_id (A APBN, B APBD, C BUMN, D Badan Usaha/Swasta, E Lainnya)','psn_pendanaan.pendanaan (DANA)','profil_psn.sumber_pembiayaan (kode 1, 2, …)',SEBAGIAN,'daftar kode','["A","D"]','Kode SIF belum dipetakan ke A–E (Q-33). Mohon tabel padanan atau kirim kode A–E; sumber dapat lebih dari satu.'),
 ('Nilai & pendanaan','Porsi per sumber dana','psn_sumber_dana.nilai_rp','psn_pendanaan.nilai','—',BELUM,'larik {kode, nilai_rupiah}','[{"kode":"A","nilai":400000000000}]','Usul: profil_psn.pendanaan[].'),
 ('Nilai & pendanaan','Skema pembiayaan (KPBU, dll.)','— (usulan_psi)','—','rincian_usulan.kriteria_kesiapan.rencana_pembiayaan.sumber_skema',SIF,'teks','KPBU','Disimpan di usulan_psi.'),
 ('Nilai & pendanaan','OPEX, EIRR, FIRR, NPV, BCR','usulan_psi.infomemo','—','data_umum.infomemo.*; rincian_tambahan.opex',SIF,'teks','EIRR 14,2%','Tidak ada di PEKS3; ditampilkan di Profil PSN (SIF).'),
 ('Status & waktu','Status/tahap PSN','psn.status_psn_id','psn.status_psn','—',PENGENDALIAN,'kode 1–6','3 Konstruksi','Status usulan SIF berbeda makna.'),
 ('Status & waktu','Target tahun selesai','psn.tahun_selesai','psn.tahun_selesai','rincian_tambahan.target_penyelesaian',ADA,'tahun','2029',''),
 ('Status & waktu','Keterangan tahun selesai / tahapan','psn.ket_tahun_selesai','psn.ket_tahun','rincian_tambahan.tahapan_pelaksanaan; proyek.indikasi_jadwal',SEBAGIAN,'teks','FS 2026, konstruksi 2027–2029',''),
 ('Status & waktu','Target tahunan','psn_target_tahunan','target_psn','—',BELUM,'larik {tahun, uraian}','{"tahun":2027,"uraian":"Konstruksi 30%"}','Usul: profil_psn.target_tahunan[] (selaras jalur kritis).'),
 ('Status & waktu','Tahun penetapan','psn.tahun_terbit','psn.tahun_terbit','—',PENGENDALIAN,'tahun','2027','Diisi saat penetapan Perpres.'),
 ('Uraian profil','Deskripsi','psn.deskripsi','psn.deskripsi','infomemo.deskripsi_singkat',ADA,'teks panjang','Bendungan 120 juta m³ …',''),
 ('Uraian profil','Tujuan utama','psn_profil_item (TYIT C)','psn_item C','proyek.tujuan; rincian_usulan.profil_proyek.tujuan',ADA,'teks','Air baku',''),
 ('Uraian profil','Output','psn.output; psn_profil_item (TYIT L)','psn.output; psn_item L','infomemo.output_yang_dihasilkan',ADA,'teks','Bendungan, saluran induk 25 km',''),
 ('Uraian profil','Manfaat','psn_profil_item (TYIT K)','psn_item K','infomemo.tujuan_dan_manfaat_proyek',ADA,'teks','Mengairi 12.000 ha',''),
 ('Uraian profil','Dampak','psn.dampak; psn_profil_item (TYIT J)','psn.dampak; psn_item J','infomemo.trisula_* (sebagian)',BELUM,'teks','Peningkatan produktivitas …','Usul: infomemo.dampak.'),
 ('Uraian profil','Urgensi','psn_profil_item (TYIT A)','psn_item A','—',BELUM,'teks','Defisit air baku …','Usul: infomemo.urgensi.'),
 ('Uraian profil','Dasar hukum / dasar penetapan','psn.dasar_penetapan; psn_profil_item (TYIT B)','psn.dasar_penetapan; psn_item B','—',BELUM,'teks','Perpres …','Usul: infomemo.dasar_hukum.'),
 ('Uraian profil','Data teknis / lingkup','psn_profil_item (TYIT E)','psn_item E','infomemo.lingkup_pekerjaan; rincian_usulan.profil_proyek.rangkuman_lingkup',SEBAGIAN,'teks','Tinggi bendungan 80 m …',''),
 ('Uraian profil','Indikator PP / prioritas nasional','psn_profil_item (TYIT F)','psn_item F','infomemo.prioritas_nasional, program_prioritas, kegiatan_prioritas',SEBAGIAN,'teks','PN 2',''),
 ('Uraian profil','Keterkaitan SDGs','psn_sdgs (SDGS 1–17); psn_profil_item (TYIT D)','psn_sdgs','—',BELUM,'daftar kode 1–17','[2, 6]','Usul: profil_psn.sdgs[].'),
 ('Uraian profil','KPU (kriteria penetapan)','psn.kpu','psn.kpu','rincian_usulan.kriteria_utama',SEBAGIAN,'teks','—',''),
 ('Uraian profil','Diagram kerangka kerja logis','psn.file_kerangka; psn_profil_item (TYIT G)','psn.file_kerangka; psn_item G','— (lampiran)',SEBAGIAN,'berkas','PDF/PNG','Dapat dikirim sebagai lampiran berjenis khusus (usul kode attachment_type).'),
 ('Uraian profil','Gambar / visualisasi proyek','psn.file_gambar; psn.file_visualisasi','psn.file_gambar; psn.file_visualisasi','files / lampiran',SEBAGIAN,'berkas','JPG','Usul kode jenis lampiran "gambar_proyek".'),
 ('Manfaat & dukungan','Trisula (SDM, ekonomi, kemiskinan)','trisula, trisula_target','psn_trisula','infomemo.trisula_sdm/ekonomi/kemiskinan (teks)',SEBAGIAN,'teks + target angka','Tenaga kerja 1.200 orang','PEKS3 memakai target angka per triwulan; SIF teks naratif.'),
 ('Manfaat & dukungan','Penerima manfaat','penerima_manfaat, penerima_manfaat_target','psn_penerima','—',BELUM,'larik {jenis, target, satuan}','{"jenis":"Petani","target":12000,"satuan":"KK"}','Usul: profil_psn.penerima_manfaat[].'),
 ('Manfaat & dukungan','Indikator manfaat','indikator, indikator_target','psn_indikator','—',BELUM,'larik {indikator, target, satuan, tahun}','{"indikator":"Luas irigasi","target":12000,"satuan":"ha"}','Usul: profil_psn.indikator_manfaat[].'),
 ('Manfaat & dukungan','Fasilitas yang dibutuhkan','psn_fasilitas (FAST A–I, per tahun)','psn_fasilitas','infomemo.dukungan_diperlukan (teks)',SEBAGIAN,'daftar kode','["H"] Anggaran Pengadaan Tanah','Usul: profil_psn.fasilitas[] memakai kode A–I.'),
 ('Manfaat & dukungan','Dukungan diperlukan','psn_dukungan.uraian','dukungan_psn','infomemo.dukungan_diperlukan',ADA,'teks','Dukungan LMAN',''),
 ('Manfaat & dukungan','Hal yang diperhatikan / risiko awal','risiko (register)','psn_risiko','infomemo.hal_yang_diperhatikan (teks)',SEBAGIAN,'teks','Lahan terlambat','Risiko terstruktur diisi di pengendalian.'),
 ('Jalur kritis','Critical path','kegiatan (sumber_cp = SIF), usulan_jalur_kritis','psn_kegiatan_cp','kesiapan.jalur_kritis[]',ADA,'larik','Studi kelayakan Q1 2026','Sudah terintegrasi (ERD 18 Des); menunggu pembaruan ERD Dit. PSI.'),
 ('Kontak','PIC proyek','psn.pic_nama','psn.pic','proposer.nama (data pribadi)',ADA,'teks','—','Data pribadi: tidak ditampilkan di laporan publik.'),
 ('Kontak','Ketersediaan informasi','psn.ketersediaan_info_id (SKIF)','psn.status','—',PENGENDALIAN,'kode A–D','D Lengkap','Dihitung/diisi pengendalian.'),
]

wb = Workbook()
ws = wb.active; ws.title = 'Pemetaan'
judul = ['No.','Kelompok','Field profil','Kolom Dashboard (SIRENDA PSN v2)','Sumber PEKS3 (pengendalian)','Padanan SIF (perencanaan)','Status di SIF','Tipe','Contoh','Usulan field SIF / keterangan']
ws.append(['Pemetaan Field Project Profile: Dashboard/PEKS3 (pengendalian) ↔ SIF (perencanaan)'])
ws.append(['Tindak lanjut Rapat Serah Terima Dashboard 18 Des 2026 butir 2c. Profil mengalir dari SIF (perencanaan) ke PEKS3/Dashboard (pengendalian). Disusun Tim Dashboard untuk Tim Database Dit. PSI.'])
ws.append([])
ws.append(judul)
for i, r in enumerate(R, 1):
    ws.append([i, *r])
warna = {ADA: 'DCFCE7', SEBAGIAN: 'FEF9C3', BELUM: 'FFEDD5', PENGENDALIAN: 'E2E8F0', SIF: 'E0F2FE'}
tipis = Side(style='thin', color='CBD5E1')
for row in ws.iter_rows(min_row=5, max_row=4 + len(R)):
    for c in row:
        c.alignment = Alignment(wrap_text=True, vertical='top'); c.border = Border(top=tipis, bottom=tipis, left=tipis, right=tipis)
    row[6].fill = PatternFill('solid', fgColor=warna[row[6].value])
ws['A1'].font = Font(bold=True, size=14); ws['A2'].font = Font(italic=True, color='475569')
for c in ws[4]:
    c.font = Font(bold=True, color='FFFFFF'); c.fill = PatternFill('solid', fgColor='1F3A68'); c.alignment = Alignment(wrap_text=True, vertical='center')
for col, w in zip('ABCDEFGHIJ', [5, 16, 30, 34, 28, 36, 22, 16, 26, 48]):
    ws.column_dimensions[col].width = w
ws.freeze_panes = 'D5'
ws.auto_filter.ref = f'A4:J{4 + len(R)}'

# Lembar 2: daftar usulan field tambahan SIF (Belum + Sebagian).
ws2 = wb.create_sheet('Usulan tambahan SIF')
ws2.append(['Field yang perlu ditambahkan/disesuaikan di SIF agar profil PSN mengalir ke pengendalian tanpa input ulang'])
ws2.append([])
ws2.append(['No.','Field profil','Status','Usulan field SIF / keterangan','Tipe','Contoh','Kolom Dashboard tujuan'])
n = 0
for r in R:
    if r[5] in (BELUM, SEBAGIAN):
        n += 1
        ws2.append([n, r[1], r[5], r[8], r[6], r[7], r[2]])
ws2['A1'].font = Font(bold=True, size=13)
for c in ws2[3]:
    c.font = Font(bold=True, color='FFFFFF'); c.fill = PatternFill('solid', fgColor='1F3A68')
for row in ws2.iter_rows(min_row=4, max_row=3 + n):
    for c in row:
        c.alignment = Alignment(wrap_text=True, vertical='top'); c.border = Border(top=tipis, bottom=tipis, left=tipis, right=tipis)
    row[2].fill = PatternFill('solid', fgColor=warna[row[2].value])
for col, w in zip('ABCDEFG', [5, 32, 24, 60, 20, 34, 40]):
    ws2.column_dimensions[col].width = w
ws2.freeze_panes = 'C4'

# Lembar 3: kode referensi Dashboard yang diusulkan dipakai SIF.
ws3 = wb.create_sheet('Kode referensi')
ws3.append(['Referensi', 'Kode', 'Nama'])
ref = [('Sumber dana (DANA)', k, v) for k, v in [('A','APBN'),('B','APBD'),('C','BUMN'),('D','Badan Usaha/Swasta'),('E','Lainnya')]]
ref += [('Fasilitas (FAST)', k, v) for k, v in [('A','Perijinan Usaha'),('B','Pembiayaan Proyek'),('C','Percepatan Pengadaan Barang/Jasa'),('D','Rencana Tata Ruang dan Ruang Laut'),('E','Fasilitas Penyiapan Proyek'),('F','Penanganan Dampak Sosial'),('G','Perencanaan Dalam Rencana Induk Sektor'),('H','Anggaran Pengadaan Tanah'),('I','Penyelesaian Masalah Hukum')]]
ref += [('Peran kelembagaan (PRAN)', k, v) for k, v in [('A','Pengusul'),('B','Penanggung Jawab'),('C','Pengelola'),('D','Kontraktor'),('E','Supervisi')]]
ref += [('Status PSN', k, v) for k, v in [('1','Kumulatif Proyek Selesai'),('2','Proyek Beroperasi Sebagian'),('3','Proyek Dalam Tahap Konstruksi'),('4','Proyek Dalam Tahap Transaksi'),('5','Proyek Dalam Tahap Penyiapan'),('6','Proyek Keluar dari PSN')]]
ref += [('Klaster', k, v) for k, v in [('DP','Direktif Presiden'),('R.1','Pembangunan Manusia dan Kebudayaan'),('R.2','Kawasan Swasembada Pangan, Energi, dan Air Nasional'),('R.3','Swasembada Pangan'),('R.4','Swasembada Air'),('R.5','Swasembada Energi'),('R.6','Konektivitas dan Infrastruktur Logistik Jalan'),('R.7','Konektivitas dan Infrastruktur Logistik Non-Jalan'),('R.8','Perencanaan Wilayah dan Pengembangan Kawasan'),('R.9','Hilirisasi'),('R.10','Industrialisasi'),('R.11','Kawasan Ekonomi Khusus'),('R.12','Perumahan dan Permukiman'),('R.13','Transformasi Tata Kelola'),('R.14','Permenko')]]
ref += [('Wilayah', 'BPS', 'Kode BPS provinsi (2 digit) dan kabupaten/kota (4 digit, format 32.12)')]
for r in ref:
    ws3.append(list(r))
for c in ws3[1]:
    c.font = Font(bold=True, color='FFFFFF'); c.fill = PatternFill('solid', fgColor='1F3A68')
for col, w in zip('ABC', [26, 8, 60]):
    ws3.column_dimensions[col].width = w

wb.save(sys.argv[1])

# Markdown untuk docs/.
md = ['# Pemetaan Field Project Profile: Dashboard/PEKS3 ↔ SIF', '',
      'Tindak lanjut Rapat Serah Terima Dashboard 18 Desember 2026, butir 2c: profil proyek di PEKS3 mengadopsi profil SIF; field tambahan dari pengendalian dibagikan Tim Dashboard kepada Tim Database Dit. PSI; profil mengalir dari perencanaan (SIF) ke pengendalian (PEKS3/Dashboard).', '',
      'Berkas Excel untuk dibagikan: `docs/pemetaan/pemetaan-field-profil-psn.xlsx` (lembar *Pemetaan*, *Usulan tambahan SIF*, *Kode referensi*). Dokumen ini salinan ringkasnya; perubahan dibuat di `docs/pemetaan/buat-pemetaan-profil.py` lalu kedua berkas dibuat ulang: `python3 docs/pemetaan/buat-pemetaan-profil.py docs/pemetaan/pemetaan-field-profil-psn.xlsx docs/pemetaan-field-profil-psn.md`.', '',
      '## Arti status', '',
      f'- **{ADA}**: sudah dikirim SIF dan dibaca Dashboard (`usulan_psi`).',
      f'- **{SEBAGIAN}**: ada di SIF tetapi berupa teks bebas, kode berbeda, atau tidak lengkap.',
      f'- **{BELUM}**: dipakai pengendalian, belum ada di SIF; diusulkan ditambahkan.',
      f'- **{PENGENDALIAN}**: muncul setelah penetapan/pelaksanaan; tidak perlu di SIF.',
      f'- **{SIF}**: hanya ada di SIF; disimpan Dashboard sebagai data perencanaan.', '',
      '## Rekap', '']
from collections import Counter
cnt = Counter(r[5] for r in R)
for s in (ADA, SEBAGIAN, BELUM, PENGENDALIAN, SIF):
    md.append(f'- {s}: {cnt[s]} field')
md += ['', '## Pemetaan lengkap', '', '| No. | Kelompok | Field | Kolom Dashboard | Sumber PEKS3 | Padanan SIF | Status | Usulan / keterangan |', '|---|---|---|---|---|---|---|---|']
esc = lambda s: str(s).replace('|', '\\|')
for i, r in enumerate(R, 1):
    md.append(f'| {i} | {esc(r[0])} | {esc(r[1])} | `{esc(r[2])}` | `{esc(r[3])}` | `{esc(r[4])}` | {r[5]} | {esc(r[8]) or "–"} |')
md += ['', '## Hal yang perlu dikonfirmasi Dit. PSI', '',
       '1. Tabel padanan kode `profil_psn.sumber_pembiayaan` (1, 2, …) ke kode sumber dana Dashboard A–E, atau SIF mengirim kode A–E (Q-33).',
       '2. Kesediaan menambah kode referensi (klaster, instansi/PJWB, provinsi & kabupaten/kota BPS) di samping teks, agar tidak ada pemetaan manual.',
       '3. Field baru `profil_psn.*` dan `infomemo.*` pada lembar *Usulan tambahan SIF*, termasuk struktur larik (penerima manfaat, indikator, SDGs, fasilitas, titik lokasi).',
       '4. Jenis lampiran khusus untuk diagram kerangka kerja logis dan gambar proyek.',
       '5. Jadwal pembaruan ERD (butir 2e) agar Dashboard menyesuaikan sinkronisasi.', '']
open(sys.argv[2], 'w').write('\n'.join(md))
print(len(R), dict(cnt))
