/**
 * Info PSN: pilihan "PSN terkait" dengan pencarian nama atau kode PSN (combobox ARIA).
 * Semua kata kunci harus muncul pada kode atau nama (tanpa membedakan huruf besar/kecil).
 */
export function pilihPsn(daftar, awal) {
    const BATAS = 50;
    const norm = (t) => (t ?? '').toString().toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '');
    const indeks = daftar.map((p) => ({ ...p, teks: norm(`${p.kode ?? ''} ${p.nama}`) }));
    const label = (p) => (p ? `${p.kode ? `${p.kode} · ` : ''}${p.nama}` : '');
    const terpilihAwal = indeks.find((p) => String(p.id) === String(awal ?? '')) ?? null;
    return {
        buka: false,
        aktif: 0,
        terpilih: terpilihAwal,
        cari: label(terpilihAwal),
        get cocok() {
            const kata = norm(this.cari).split(/\s+/).filter(Boolean);
            if (this.terpilih && this.cari === label(this.terpilih)) return indeks;
            return kata.length ? indeks.filter((p) => kata.every((k) => p.teks.includes(k))) : indeks;
        },
        get jumlahCocok() {
            return this.cocok.length;
        },
        get hasil() {
            return this.cocok.slice(0, BATAS);
        },
        get lebih() {
            return this.cocok.length > BATAS;
        },
        geser(arah) {
            this.buka = true;
            this.aktif = Math.max(0, Math.min(this.hasil.length - 1, this.aktif + arah));
        },
        pilih(p) {
            this.terpilih = p;
            this.cari = label(p);
            this.buka = false;
        },
        hapus() {
            this.terpilih = null;
            this.cari = '';
            this.aktif = 0;
        },
    };
}
