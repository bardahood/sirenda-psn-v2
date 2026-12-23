// Jendela nomor halaman; sama dengan App\Support\Paginasi::daftar() agar
// paginasi server (Blade) dan Alpine tampil identik.
export function daftarHalaman(sekarang, terakhir) {
    sekarang = Number(sekarang) || 1;
    terakhir = Number(terakhir) || 1;
    if (terakhir <= 7) return Array.from({ length: terakhir }, (_, i) => i + 1);

    let set = [1, terakhir, sekarang - 1, sekarang, sekarang + 1];
    if (sekarang <= 4) set.push(2, 3, 4, 5);
    if (sekarang >= terakhir - 3) for (let h = terakhir - 4; h < terakhir; h++) set.push(h);
    set = [...new Set(set.filter((h) => h >= 1 && h <= terakhir))].sort((a, b) => a - b);

    const hasil = [];
    set.forEach((h, i) => {
        if (i > 0) {
            const selisih = h - set[i - 1];
            if (selisih === 2) hasil.push(h - 1);
            else if (selisih > 2) hasil.push('…');
        }
        hasil.push(h);
    });
    return hasil;
}
