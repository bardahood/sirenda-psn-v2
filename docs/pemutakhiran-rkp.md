# Pemutakhiran RKP (penampung daftar PSN)

Tindak lanjut Rapat Serah Terima Dashboard 18 Desember 2026, butir 2d: pemutakhiran RKP 2027 memerlukan tabel penampung di Dashboard, **tanpa unggah atau input ulang**, bersumber dari usulan baru yang direkomendasikan dan carry over tahun sebelumnya.

## Alur

1. Tim Koordinasi/PMO membuka **Perencanaan > Pemutakhiran RKP** (`/perencanaan/pemutakhiran-rkp`). Kunjungan pertama membuat daftar DRAFT untuk tahun `pemutakhiran_rkp.tahun` (bawaan 2027, `.env PEMUTAKHIRAN_RKP_TAHUN`) dan mengisi kandidat otomatis.
2. Kandidat otomatis:
   - **Carry over**: PSN yang belum dihapus dan berstatus aktif (bukan "Keluar dari PSN").
     - PSN **kumulatif selesai** tidak dicentang otomatis. Alasannya: perlu konfirmasi kebutuhan status PSN.
     - PSN berindikasi **Dikeluarkan** di menu Evaluasi Status PSN juga tidak dicentang otomatis.
   - **Usulan baru**: usulan tahun RKP tersebut dengan rekomendasi resmi FINAL **Direkomendasikan**. Usulan yang sudah menjadi PSN tidak digandakan.
3. PMO mencentang/menghapus centang per baris dan dapat menulis catatan alasan. Baris yang dikoreksi diberi tanda **Dikoreksi PMO**.
4. **Perbarui kandidat otomatis** menghitung ulang dari data terbaru:
   - nama, nilai, dan status ikut diperbarui;
   - koreksi PMO tidak ditimpa;
   - baris yang tidak lagi memenuhi kriteria diberi tanda **Bukan kandidat lagi**.
5. **Tetapkan FINAL** (opsional diisi dasar hukum, mis. nomor Perpres):
   - daftar terkunci;
   - **Buka kembali** mengembalikannya ke DRAFT.
6. Daftar FINAL otomatis tampil sebagai tahap terakhir panel **Perjalanan Daftar PSN dalam RKP** (Dashboard > Ikhtisar). Isinya:
   - jumlah = baris dicentang;
   - "+" = usulan baru;
   - "−" = carry over yang tidak dilanjutkan.

   Panel memuat paling banyak `ikhtisar.riwayat_rkp_maks` tahap (bawaan 5), jadi tahap tertua disembunyikan.

## Data & akses

| Hal | Rincian |
|---|---|
| Tabel | `rkp_pemutakhiran` (header: tahun, status DRAFT/FINAL, dasar hukum) dan `rkp_pemutakhiran_item` (baris: sumber, ref `psn:{id}`/`usulan:{id}`, saran sistem, centang akhir, catatan PMO) |
| Melihat | `perencanaan.lihat` (Operator K/L hanya melihat baris dalam cakupan unitnya) |
| Mengubah & menetapkan | `perencanaan.kelola` (PMO, Super Admin) |
| Jejak | setiap perubahan tercatat di `audit_log` (trait Auditable) |
| Ekspor | tombol **Unduh CSV** (pemisah titik koma, UTF-8) |
| Aturan | `config/psn_dashboard.php` → `pemutakhiran_rkp` (tahun, sumber carry over, saran pengecualian) |
