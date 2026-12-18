# Peringatan Dini (EWS 4 Level) dan KPI Waktu

Memenuhi rancangan konsep §6.12 *Early Warning System* (level Green/Yellow/Orange/Red, *rule-based warning*) dan §6.11.3 KPI Waktu (*planned completion, actual/forecast completion, deviation, milestone achievement*). Tanpa perubahan basis data.

## Level
| Level | Kondisi | Tindakan |
|---|---|---|
| Hijau | Sesuai rencana | Monitoring |
| Kuning | Potensi deviasi | Perhatian |
| Oranye | Deviasi signifikan | Intervensi |
| Merah | Kondisi kritis | Eskalasi |

Level PSN = level tertinggi dari aturan yang terpenuhi; tanpa aturan terpenuhi = Hijau. Bila ≥ 3 aturan berlevel Oranye sekaligus, PSN naik menjadi Merah (eskalasi).

## Aturan (bawaan, `config/psn_dashboard.php` → `ews.aturan`)
| Aturan | Kuning | Oranye | Merah |
|---|---|---|---|
| Progres di bawah rencana | status Berisiko | deviasi ≤ −10 pp | status Terlambat |
| Tidak ada pembaruan progres (> 35 hari) | ya | | |
| Jadwal penyelesaian mundur | ≥ 1 bulan | ≥ 6 bulan | ≥ 12 bulan, atau melewati target tahun selesai |
| Milestone terlambat | ≥ 1 | ≥ 2 | ≥ 4 |
| Risiko tertinggi | | Tinggi | Sangat Tinggi |
| Isu melewati tenggat | ≥ 1 | ≥ 3 | ≥ 5 |
| Tindak lanjut melewati target | ≥ 1 | ≥ 3 | ≥ 5 |

Progres, deviasi, risiko, dan tahun selesai dibaca dari snapshot cut-off. Milestone, isu, dan tindak lanjut dibaca dari data terkini (tanggal hari ini).

## KPI Waktu
- **Rencana selesai**: 31 Desember tahun selesai profil PSN.
- **Perkiraan selesai**: tahun proyeksi D3 kertas kerja Evaluasi Status PSN terbaru (31 Desember). Bila kosong, dipakai proyeksi linier laju progres fisik dari maksimal 6 cut-off terbit terakhir. Laju tidak naik, data kurang dari 2 cut-off, atau sisa lebih dari 240 bulan = *Belum dapat diproyeksikan*.
- **Deviasi**: selisih bulan perkiraan − rencana (positif = mundur).
- **Status waktu**: Selesai · Sesuai jadwal · Perkiraan mundur · Melewati target · Belum dapat diproyeksikan · Target belum diisi.
- **Capaian milestone**: milestone B3 kertas kerja Evaluasi terbaru per PSN (tanpa N/A), Selesai ÷ seluruh milestone. Terlambat = belum Selesai dan tanggal target sudah lewat.

## Tampilan
- **Dashboard → tab Peringatan Dini** (`/dashboard/peringatan`, API `GET /api/v1/dashboard/ews`, layanan `App\Services\EwsService`): jumlah PSN per level, deviasi jadwal rata-rata, capaian milestone, pemicu peringatan per aturan, daftar PSN Merah & Oranye beserta alasannya, sebaran status waktu, PSN paling mundur, dan capaian per jenis milestone. Seluruh filter global berlaku.
- **Detail Proyek**: badge *EWS {level}* di kepala halaman. Tab **Progres** memuat kartu *Peringatan Dini (EWS) & KPI Waktu*: alasan, rencana vs perkiraan selesai, deviasi, status waktu, dan daftar milestone.
- **Profile PSN → Matriks Daftar PSN**: kolom *Peringatan (EWS)*. Kolom Waktu menampilkan perkiraan selesai dan deviasi. Ekspor Excel/CSV mendapat kolom Level EWS, Peringatan EWS, Perkiraan selesai, Deviasi jadwal (bulan), dan Capaian milestone (%).

Definisi juga ada di Kamus Indikator (`EWS_*`). EWS prediktif berbasis *machine learning* tidak termasuk tahap ini (konsep §6.12).
