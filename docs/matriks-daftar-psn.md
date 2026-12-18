# Matriks Daftar PSN

Memenuhi rancangan konsep §6.10 (deliverable D). Menu **Profile PSN → tombol "Matriks Daftar PSN"** (`/proyek?tampil=matriks`). Filter global, pencarian, tahap, dan urutan berlaku sama dengan tampilan Ringkas.

| Dimensi konsep | Kolom | Sumber & aturan |
|---|---|---|
| Proyek | Nama, kode | `psn` |
| Sektor | Klaster | `ref_klaster` |
| Wilayah | Provinsi | `psn_lokasi` (kab/kota menyusul) |
| Status | Status PSN | `ref_status_psn` |
| Progres | Realisasi / rencana + status progres | snapshot cut-off |
| Waktu | Target tahun selesai · proyeksi | target = `psn.tahun_selesai`; proyeksi = `evaluasi_psn.d3_tahun_selesai` (RKP terbaru). Status: Selesai (kode status = `matriks.kode_status_selesai`) · Melewati target (target < tahun cut-off) · Proyeksi mundur (proyeksi > target) · Sesuai target · Target belum diisi |
| Biaya | Realisasi / pagu anggaran tahun berjalan (Rp miliar) + % | snapshot cut-off |
| Manfaat | Capaian rata-rata indikator | Trisula + penerima manfaat, target/realisasi tahun cut-off; capaian per indikator dibatasi `matriks.manfaat_capaian_maks`; hijau ≥ `manfaat_baik_min`, kuning ≥ `manfaat_waspada_min` |
| Risiko | Level risiko residual tertinggi | snapshot cut-off |
| Isu | Status permasalahan | register isu terkini: Tidak ada isu · Semua selesai · n terbuka · n terbuka, m lewat tenggat |
| Tindak lanjut | Status action | isu terbuka berstatus Proses atau berisi uraian tindak lanjut: Belum · Sebagian (x/y) · Ditindaklanjuti (y/y) |
| Keberlanjutan | Status keberlanjutan | Evaluasi Status PSN terbaru (Dipertahankan/Dikeluarkan/proses); Keluar dari PSN; Belum dievaluasi |

Setiap status ditampilkan sebagai badge berlabel. Ekspor **Excel** dan **CSV** memuat seluruh kolom di atas (satu definisi kolom: `PortofolioService::kolomEkspor()`).

Kode: `App\Services\MatriksPsnService`, `App\Services\PortofolioService`, `App\Exports\PortofolioExport`, `resources/views/proyek/index.blade.php`, `resources/js/portofolio.js`. Konfigurasi: `config/psn_dashboard.php` → `matriks`. Uji: `tests/Feature/MatriksPsnTest.php`.
