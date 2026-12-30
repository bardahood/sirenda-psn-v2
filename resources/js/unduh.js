// Unduhan berkas sisi klien yang aman lintas browser (Chrome, Edge, Firefox, Safari).
// - Selalu lewat Blob (bukan data URL panjang: Chrome menolak data URL > ~2 MB, Safari mengabaikan atribut download-nya).
// - Tautan dipasang ke DOM sebelum diklik (Firefox) dan object URL baru dicabut setelah unduhan mulai (Firefox/Safari
//   membatalkan unduhan bila URL dicabut seketika -> berkas kosong/rusak).
// - Nama berkas dibersihkan dari karakter yang dilarang Windows/macOS.

export function namaBerkas(...bagian) {
    return bagian.filter((b) => b !== null && b !== undefined && String(b).trim() !== '')
        .map((b) => String(b).trim().replace(/[\\/:*?"<>|\x00-\x1f]+/g, '-').replace(/\s+/g, '_'))
        .join('_') || 'unduhan';
}

export function simpanBlob(blob, nama) {
    if (!blob || !blob.size) return false;
    if (window.navigator.msSaveOrOpenBlob) { // Edge lama / IE11
        window.navigator.msSaveOrOpenBlob(blob, nama);
        return true;
    }
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = nama;
    a.rel = 'noopener';
    a.style.display = 'none';
    document.body.appendChild(a);
    a.click();
    setTimeout(() => { a.remove(); URL.revokeObjectURL(url); }, 60000);
    return true;
}

/** data:image/png;base64,... -> Blob (tanpa fetch agar tidak terganjal CSP connect-src). */
export function dataUrlKeBlob(dataUrl) {
    const [kepala, isi] = String(dataUrl).split(',');
    if (!isi || !/;base64$/.test(kepala)) return null;
    const tipe = kepala.slice(5, -7) || 'application/octet-stream';
    const biner = atob(isi);
    const byte = new Uint8Array(biner.length);
    for (let i = 0; i < biner.length; i++) byte[i] = biner.charCodeAt(i);
    return new Blob([byte], { type: tipe });
}

const fmtAngka = new Intl.NumberFormat('id-ID', { useGrouping: false, maximumFractionDigits: 6 });

/**
 * Baris objek -> CSV untuk Excel berlokal Indonesia: pemisah ';', desimal koma, UTF-8 dengan BOM, akhir baris CRLF.
 * Teks yang diawali = + - @ diberi petik tunggal agar tidak dieksekusi sebagai rumus (CSV injection).
 */
export function csv(baris) {
    if (!baris?.length) return null;
    const kolom = Object.keys(baris[0]);
    const sel = (v) => {
        if (v === null || v === undefined) return '';
        if (typeof v === 'number') return Number.isFinite(v) ? fmtAngka.format(v) : '';
        let s = String(v);
        // Angka dari API yang berbentuk teks (DECIMAL MySQL) -> angka; kode berawalan nol tetap teks.
        if (/^-?(0|[1-9]\d*)(\.\d+)?$/.test(s)) return fmtAngka.format(Number(s));
        if (/^[=+\-@\t\r]/.test(s)) s = `'${s}`;
        return `"${s.replaceAll('"', '""')}"`;
    };
    const isi = [kolom.map(sel).join(';'), ...baris.map((b) => kolom.map((k) => sel(b[k])).join(';'))].join('\r\n') + '\r\n';
    return new Blob(['﻿', isi], { type: 'text/csv;charset=utf-8' });
}
