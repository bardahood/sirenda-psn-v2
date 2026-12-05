const grafik = () => import('./dashboard/grafik');

/** Kurva S pada tab Progres Detail Proyek. */
export function grafikKurvaS(bulan, terlambat) {
    return {
        async init() {
            const { render, kurvaS } = await grafik();
            render(this.$refs.kanvas, kurvaS(bulan, terlambat));
        },
        async unduh() {
            const { png } = await grafik();
            png(this.$refs.kanvas, 'kurva-s');
        },
    };
}

const BULAN = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

/** Tab Progres & Anggaran: data triwulan (TW I-IV) dari isian SIRENDA; grafik fisik/anggaran dan tabel KP/RO per TW. */
export function tabTriwulan(data, labelStatus, dasarBerkas) {
    const fmt = (v, d = 1) => (v === null || v === undefined ? '–' : new Intl.NumberFormat('id-ID', { maximumFractionDigits: d }).format(v));
    return {
        data, labelStatus, mode: 'fisik', twAktif: data.tw_aktif ?? 1,
        get ring() {
            return this.data.psn[this.twAktif - 1] ?? null;
        },
        angka: fmt,
        persen(v) {
            return v === null || v === undefined ? '–' : `${fmt(v)}%`;
        },
        unit(v, satuan) {
            return v === null || v === undefined ? '–' : `${fmt(v, 2)}${satuan ? ` ${satuan}` : ''}`;
        },
        rupiah(v) {
            if (v === null || v === undefined) return '–';
            const a = Math.abs(v);
            if (a >= 1e12) return `Rp ${fmt(v / 1e12, 2)} T`;
            if (a >= 1e9) return `Rp ${fmt(v / 1e9, 2)} M`;
            if (a >= 1e6) return `Rp ${fmt(v / 1e6, 2)} Jt`;
            return `Rp ${fmt(v, 0)}`;
        },
        namaBulan(m) {
            return BULAN[m - 1] ?? '';
        },
        tautanBukti(p) {
            return /^https?:\/\//.test(p) ? p : `${dasarBerkas}${p}`;
        },
        async init() {
            await this.gambar();
        },
        async ganti(mode) {
            this.mode = mode;
            await this.gambar();
        },
        async gambar() {
            const { render, triwulan } = await grafik();
            render(this.$refs.kanvas, triwulan(this.data.psn, this.mode));
        },
        async unduh() {
            const { png } = await grafik();
            png(this.$refs.kanvas, `progres-triwulan-${this.mode}`);
        },
    };
}

/** Grafik perbandingan antar-usulan pada halaman penilaian. */
export function grafikPerbandingan(baris) {
    return {
        async init() {
            if (!baris.length) return;
            const { render, batangSorot } = await grafik();
            render(this.$refs.kanvas, batangSorot(baris));
        },
    };
}
