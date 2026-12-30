# Critical Path di Dashboard

Menu **Dashboard → tab "Critical Path"**. Dasar: Notulensi Rapat Serah Terima butir 8: "Data yang bersifat critical path (perlu fokus atau penanganan khusus) telah masuk pada aplikasi SIRENDA, dan supaya muncul di aplikasi dashboard."

Halaman ini melengkapi **Jalur Kritis Tahap Perencanaan** (butir 10; `docs/jalur-kritis-perencanaan.md`). Perencanaan memantau titik kesiapan sebelum konstruksi. Halaman ini memantau critical path **pelaksanaan** yang lebih rinci per KP/RO.

## 1. Sumber data SIRENDA

| SIRENDA PEKS3 | Dashboard | Keterangan |
|---|---|---|
| `psn_kegiatan` dengan `kunci = 1` | `kegiatan.is_critical_path = 1` | KP/RO kunci; progres dari `psn_kegiatan_detil` |
| `psn_kegiatan_cp` | `kegiatan` turunan (`parent_id` = KP/RO induk), `is_critical_path = 1` | Kegiatan critical path |
| `psn_kegiatan_cp.tahun`, `bulan_mulai`, `bulan_akhir` | `kegiatan.jadwal_mulai`, `kegiatan.jadwal_akhir` | Format Okt 2026. Menerima "YYYY-MM" atau nomor bulan |
| `psn_kegiatan_cp.target_1..12`, `realisasi_1..12` (tanda 0/1) | `kegiatan_jadwal` (satu baris per bulan bertanda: `is_rencana`, `is_realisasi`) | Sebelumnya hanya dicatat di keterangan (Q-25) |
| `psn_kegiatan_detil_cp` | `kegiatan_target` | Progres bulanan bila diisi |

| SIF: `kesiapan.jalur_kritis[]` usulan yang sudah menjadi PSN (`kritis = true`) | `kegiatan` dengan `sumber_cp = 'SIF'`, jadwal dari `periode` + `durasi` | ERD SIF 18 Des 2026; realisasi bulanan dicatat di Detail PSN → KP/RO (`cp_sif_realisasi`). Rincian: `docs/integrasi-psi.md` §3.2 |

Data diperbarui setiap kali SIRENDA PEKS3 mengirim perubahan. Proses `peks3:terapkan` mengimpor ulang data dan membangun ulang snapshot seluruh cut-off, termasuk status critical path.

## 2. Status per cut-off (`snapshot_critical_path`)

Untuk setiap butir critical path PSN pada cut-off:

1. **Ada jadwal bulanan.** Hitung:
   - P = bulan terjadwal s.d. cut-off
   - R = bulan terealisasi s.d. cut-off
   - T = seluruh bulan terjadwal
   - deviasi = R − P (bulan)

   Bila tidak ada tanda rencana, seluruh bulan dari mulai s.d. akhir dianggap terjadwal. Status ditentukan berurutan:

   | Status | Syarat |
   |---|---|
   | Selesai | R ≥ T |
   | Belum mulai | P = 0 |
   | Terlambat | deviasi ≤ −2 bulan, atau bulan akhir jadwal sudah lewat dan belum seluruhnya terealisasi |
   | Berisiko | deviasi ≤ −1 bulan |
   | Sesuai jadwal | selain itu |

2. **Tanpa jadwal.** Status mengikuti progres KP/RO di `snapshot_kegiatan`:
   - On Track → Sesuai jadwal
   - Berisiko → Berisiko
   - Terlambat → Terlambat
   - realisasi ≥ 100% → Selesai
   - tanpa data → Tanpa data

Ambang ada di `config/psn_dashboard.php` → `critical_path`.

Cut-off yang dibangun sebelum fitur ini ada dapat diisi tanpa mengubah angka snapshot lain:

```
php artisan psn:snapshot-cp            # semua cut-off
php artisan psn:snapshot-cp 2026-11    # satu cut-off
```

## 3. Isi halaman

Halaman muat satu layar (≥ 1536×864) dan mengikuti filter global.

| Panel | Isi |
|---|---|
| Kartu | Jumlah butir critical path (PSN, berjadwal bulanan); Terlambat (berikut jumlah PSN); Berisiko; Sesuai jadwal; Selesai; isu penghambat |
| Critical Path Perlu Penanganan | Butir Terlambat lalu Berisiko, deviasi terburuk dulu: PSN, kegiatan · induk KP/RO, jadwal/progres, deviasi (bulan atau pp), jumlah isu. Klik untuk membuka Detail PSN tab KP/RO |
| PSN dengan Critical Path Bermasalah | Jumlah butir Terlambat/Berisiko per PSN |
| Status Critical Path per Klaster | Batang bertumpuk per status |
| Isu Penghambat Critical Path | Isu belum selesai yang tertaut ke butir critical path, lewat tenggat dulu (register isu terkini). Klik untuk membuka Risiko & Isu |

Setiap panel punya ⓘ (rumus) dan unduh CSV. API: `GET /api/v1/dashboard/critical-path`.

**Detail PSN tab KP/RO** sekarang menampilkan:
- badge status critical path cut-off (misalnya "CP: Terlambat (−3 bln)");
- rentang jadwal;
- kotak per bulan: hijau ✓ = terealisasi, biru = terjadwal belum terealisasi.

## 4. Catatan

- Arti tanda jadwal dibaca sebagai: `target_n = 1` berarti bulan n dijadwalkan, `realisasi_n = 1` berarti kegiatan terealisasi pada bulan n. Mohon dikonfirmasi ke Dit. PEKS3 (Q-25). Bila berbeda, cukup sesuaikan `App\Support\Dashboard\StatusCriticalPath`.
- Butir critical path tanpa target tahunan tidak ikut dihitung sebagai RO pada indikator lain (jumlah RO, gap RO).
