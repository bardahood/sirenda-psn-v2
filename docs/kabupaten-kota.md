# Tingkat Kabupaten/Kota dan Titik Lokasi PSN

Konsep dashboard §6.10 (Matriks) dan GIS: wilayah PSN ditampilkan sampai kabupaten/kota, dan lokasi fisik proyek tampil sebagai titik di peta.

## 1. Sumber data

| Data | Tabel | Pengisi | Keterangan |
|---|---|---|---|
| Provinsi & kabupaten/kota lokasi PSN | `psn_lokasi` | SIRENDA PEKS3 (sinkron) | Dasar jumlah PSN per kab/kota dan kolom Wilayah di matriks |
| Titik lokasi (koordinat) | `psn_titik` | Dashboard (Detail Proyek → Profil) | Milik dashboard; **tidak ditimpa** sinkron PEKS3 |

Referensi kabupaten/kota: `ref_wilayah` level 2 (kode `PP.KK`, induk = kode provinsi).

## 2. Mengisi titik lokasi

1. Buka **Detail Proyek → tab Profil → Titik Lokasi Kabupaten/Kota**.
2. Klik **Tambah titik**. Klik peta untuk mengisi lintang/bujur otomatis, atau ketik koordinat (derajat desimal, contoh −6,9175 dan 107,6191).
3. Isi nama titik (mis. "Tubuh bendungan", "Dermaga utama"), pilih kabupaten/kota, dan tambahkan keterangan bila perlu.
4. Klik **Simpan**. Titik bisa diubah atau dihapus dari tabel di bawah peta.

Aturan validasi:
- Koordinat harus berada di wilayah Indonesia (lintang −11,5 s.d. 6,5; bujur 94 s.d. 141,5). Batas diatur di `config/psn_dashboard.php` → `peta.titik`.
- Kabupaten/kota harus berada di salah satu provinsi lokasi PSN (bila PSN sudah berlokasi provinsi).
- Maksimal 50 titik per PSN (`peta.titik.maks_per_psn`).

Hak akses: sama dengan unggah bukti dokumen (izin `detail.input` atau `risiko.input`). Operator K/L dan Direktorat Sektor hanya untuk PSN dalam cakupannya. Pimpinan hanya melihat. Setiap perubahan tercatat di audit log.

## 3. Peta Sebaran

- **Titik lokasi proyek**: titik biru tua di atas peta provinsi. Kotak centang *Titik lokasi proyek* menampilkan atau menyembunyikannya. Arahkan kursor untuk melihat PSN, nama titik, kab/kota, dan status progres. Klik titik untuk membuka Detail Proyek.
- **Daftar samping** memiliki dua tab: **Provinsi** (klik untuk memfilter) dan **Kabupaten/Kota** (jumlah PSN per kab/kota dari `psn_lokasi`).
- Titik dan daftar mengikuti filter global dan cakupan pengguna. Filter provinsi juga membatasi titik dan daftar kab/kota ke provinsi tersebut.
- Urutan daftar: jumlah menurun, lalu nama menaik.

## 4. Matriks Daftar PSN

Kolom **Wilayah** menampilkan provinsi, dengan kabupaten/kota di bawahnya. Ekspor Excel/CSV Matriks memiliki kolom **Kabupaten/Kota** setelah kolom Provinsi.

## 5. Catatan pemutakhiran

- Kab/kota lokasi PSN dimutakhirkan di SIRENDA PEKS3. Bila kolom kabupaten di PEKS3 kosong, PSN hanya terhitung di tingkat provinsi.
- Titik lokasi dimutakhirkan langsung di dashboard oleh Operator K/L atau Direktorat Sektor, minimal saat lokasi konstruksi berubah.
