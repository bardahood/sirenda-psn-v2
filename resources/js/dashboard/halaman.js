// ECharts dimuat terpisah (code-split) hanya di halaman bergrafik.
import { LABEL_STATUS } from '../label';
import { csv, namaBerkas, simpanBlob } from '../unduh';

const grafik = () => import('./grafik');

const angka = (v, digit = 1) => (v === null || v === undefined ? '–' : new Intl.NumberFormat('id-ID', { maximumFractionDigits: digit }).format(v));

// Pemantauan Pelaksanaan: kartu & seluruh panel dalam satu endpoint; kpi dipakai untuk meta cut-off.
const ENDPOINT = { kpi: 'dashboard/kpi', statusData: 'dashboard/status-data', pelaksanaan: 'dashboard/pelaksanaan' };

// Ikhtisar Portofolio: kartu memakai K1-K4 yang sama + seluruh panel paparan dalam satu endpoint.
const ENDPOINT_IKHTISAR = { kpi: 'dashboard/kpi', kpiTren: 'dashboard/kpi-tren', statusData: 'dashboard/status-data', ikhtisar: 'dashboard/ikhtisar' };

// Manfaat & Dampak: kartu & seluruh panel dalam satu endpoint; kpi dipakai untuk meta cut-off.
const ENDPOINT_MANFAAT = { kpi: 'dashboard/kpi', statusData: 'dashboard/status-data', manfaat: 'dashboard/manfaat' };

// Peringatan Dini (EWS 4 level) & KPI Waktu.
const ENDPOINT_PERINGATAN = { kpi: 'dashboard/kpi', statusData: 'dashboard/status-data', ews: 'dashboard/ews' };
// Critical Path (butir 8 notulensi serah terima): kpi dipakai untuk meta cut-off.
const ENDPOINT_CP = { kpi: 'dashboard/kpi', statusData: 'dashboard/status-data', cp: 'dashboard/critical-path' };
// Ringkasan Pimpinan (butir 15 notulensi serah terima): satu endpoint gabungan; kpi dipakai untuk meta cut-off.
const ENDPOINT_PIMPINAN = { kpi: 'dashboard/kpi', statusData: 'dashboard/status-data', pimpinan: 'dashboard/pimpinan' };
// Nada kartu Ringkasan Pimpinan (garis kiri kartu).
const WARNA_NADA = { baik: '#16a34a', waspada: '#d97706', buruk: '#dc2626', netral: '#1F6FD1' };
// Warna status critical path (sama dengan badge-CP_*).
export const WARNA_CP = { CP_TERLAMBAT: '#dc2626', CP_BERISIKO: '#d97706', CP_SESUAI: '#2a78d6', CP_SELESAI: '#16a34a', CP_BELUM: '#94a3b8', CP_TANPA: '#cbd5e1' };
// Warna level EWS (sama dengan badge-HIJAU/KUNING/ORANYE/MERAH).
export const WARNA_EWS = { HIJAU: '#16a34a', KUNING: '#facc15', ORANYE: '#ea580c', MERAH: '#dc2626' };

// Warna identitas kartu KPI (ikon & sparkline) mengikuti rancangan; K4 merah = risiko; K5 ungu = PKPN.
export const WARNA_KPI = { K1: '#1F6FD1', K2: '#16a34a', K3: '#f59e0b', K4: '#dc2626', K5: '#7c3aed' };
// Skema pendanaan 3 kelompok (paparan): palet kategori tervalidasi yang sama, urutan tetap.
export const WARNA_SKEMA = { non_apbn: '#2a78d6', campuran: '#1baf7a', apbn_apbd: '#eb6834', tanpa: '#94a3b8' };
const WARNA_TARGET = { SEBELUM: '#1baf7a', BATAS: '#2a78d6', SETELAH: '#eb6834', TANPA: '#94a3b8' };
// Palet kategori tervalidasi (validate_palette.js: lolos CVD & normal-vision), urutan tetap per entitas.
export const WARNA_DANA = { apbn: '#2a78d6', kpbu: '#eb6834', campuran: '#1baf7a', lainnya: '#eda100', apbd: '#4a3aa7', tanpa: '#94a3b8' };
// Warna status (sama dengan badge-*): dipakai sel matriks, titik kuadran, dan pergerakan.
export const WARNA_STATUS = { ON_TRACK: '#16a34a', BERISIKO: '#d97706', TERLAMBAT: '#dc2626', TANPA_DATA: '#64748b' };
const WARNA_GERAK = { MEMBAIK: '#16a34a', MULAI: '#2a78d6', TETAP: '#cbd5e1', BARU: '#94a3b8', BERHENTI: '#d97706', MEMBURUK: '#dc2626' };
// Kartu Pemantauan Pelaksanaan: [kode, judul, warna identitas, ikon, kode kamus].
const KARTU_PL = [
    ['aktif', 'PSN Aktif', WARNA_KPI.K1, 'M3 21h18M5 21V7l7-4 7 4v14M9 9h1m4 0h1M9 13h1m4 0h1M9 17h1m4 0h1', 'PL_AKTIF'],
    ['realisasi', 'Progres Fisik vs Rencana', WARNA_KPI.K3, 'M3 3v18h18M7 15l4-4 3 3 5-6', 'PL_PROGRES'],
    ['serapan', 'Serapan Anggaran', WARNA_KPI.K2, 'M12 2v20M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6', 'PL_SERAPAN'],
    ['kritis', 'PSN Kritis', WARNA_KPI.K4, 'M12 9v4m0 4h.01M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z', 'PL_KRITIS'],
    ['cakupan', 'Cakupan Pelaporan', WARNA_KPI.K5, 'M9 12l2 2 4-4M5 4h14a1 1 0 0 1 1 1v14a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V5a1 1 0 0 1 1-1Z', 'PL_CAKUPAN'],
];

const BULAN_PENDEK = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

export function halamanDashboard(kamus, kelasPeta, mode = 'pelaksanaan') {
    const endpoint = { ikhtisar: ENDPOINT_IKHTISAR, manfaat: ENDPOINT_MANFAAT, peringatan: ENDPOINT_PERINGATAN, cp: ENDPOINT_CP, pimpinan: ENDPOINT_PIMPINAN }[mode] ?? ENDPOINT;
    return {
        kamus,
        mode,
        kelasPetaCfg: kelasPeta, // config psn_dashboard.peta_kelas
        d: Object.fromEntries(Object.keys(endpoint).map((k) => [k, null])),
        kebutuhanTerpilih: 'KONFIRMASI',
        meta: null,
        memuat: true,
        galat: null,
        tooltipTerbuka: null,
        angka,

        async init() {
            // Dashboard tidak menampilkan pilihan periode: selalu cut-off terbit terbaru.
            if (this.$store.filter.nilai.periode) {
                this.$store.filter.nilai.periode = '';
                this.$store.filter.terapkan();
            }
            await this.$store.filter.muatOpsi();
            await this.muat();
            window.addEventListener('filter-berubah', () => this.muat());
        },

        async muat() {
            this.memuat = true;
            this.galat = null;
            const qs = this.$store.filter.qs();
            try {
                const hasil = await Promise.all(Object.entries(endpoint).map(([k, url]) => {
                    const pemisah = url.includes('?') ? '&' : '?';
                    return window.axios.get(`/api/v1/${url}${qs ? pemisah + qs : ''}`).then((r) => [k, r.data]);
                }));
                hasil.forEach(([k, r]) => (this.d[k] = r.data));
                this.meta = hasil.find(([k]) => k === 'kpi')[1].meta;
                const sd = this.d.statusData;
                Object.assign(this.$store.statusDasbor, this.meta?.cutoff && sd
                    ? { tanggal: this.tanggalCutoff, kelengkapan: `${angka(sd.kelengkapan_persen)}%`, belum: `${angka(sd.belum_terverifikasi, 0)} / ${angka(sd.total_psn, 0)}` }
                    : { tanggal: null, kelengkapan: null, belum: null });
                this.$nextTick(() => this.gambar());
            } catch (e) {
                this.galat = e.response?.data?.message || 'Data dashboard gagal dimuat. Coba muat ulang halaman.';
            } finally {
                this.memuat = false;
            }
        },

        async gambar() {
            if (!this.meta?.cutoff || ['manfaat', 'peringatan', 'cp', 'pimpinan'].includes(this.mode)) return;
            const { render, garisMini, donat, petaWilayah, kurvaProyeksi, kuadran } = await grafik();
            if (this.mode !== 'ikhtisar') {
                const p = this.pl;
                if (!p) return;
                this.$root.querySelectorAll('[data-spark]').forEach((el) => {
                    const k = el.dataset.spark;
                    const kartu = this.kartuPl.find((x) => x.kode === k);
                    render(el, garisMini(p.kpi.tren.map((t) => ({ label: t.cutoff, nilai: t[k] })), kartu.warna, (v) => this.formatKpi(k, v)));
                });
                render(this.$refs.kurva, kurvaProyeksi(p.kurva.bulan, p.kurva.proyeksi));
                render(this.$refs.kuadran, kuadran(p.kuadran, WARNA_STATUS, LABEL_STATUS), (x) => {
                    if (x.data?.psn_id) window.location.href = this.$store.filter.tautan('/proyek/' + x.data.psn_id);
                });
                return;
            }
            ['K1', 'K2', 'K3', 'K4'].forEach((k) => {
                const titik = (this.d.kpiTren ?? []).map((t) => ({ label: t.cutoff, nilai: t[k] }));
                if (this.$refs[`spark_${k}`]) render(this.$refs[`spark_${k}`], garisMini(titik, WARNA_KPI[k], (v) => this.nilaiKartu({ kode: k, nilai: v })));
            });
            const ik = this.d.ikhtisar;
            if (!ik) return;
            render(this.$refs.skema, donat(this.segmenSkema, { klik: false }));
            render(this.$refs.wilayah, petaWilayah(ik.wilayah.kelompok, ik.wilayah.provinsi));
        },

        // ---- turunan data panel

        /** Penyebut persentase panel: PSN aktif (K1 menghitung seluruh PSN tercatat). */
        get totalPsn() {
            return this.kartu('K1')?.aktif ?? this.kartu('K1')?.nilai ?? 0;
        },
        persen(n, total = this.totalPsn) {
            return total ? (n / total) * 100 : 0;
        },
        // ---- Peringatan Dini (EWS) & KPI Waktu
        get ew() {
            return this.d.ews;
        },
        warnaEws(level) {
            return WARNA_EWS[level] ?? '#94a3b8';
        },
        labelEws(level) {
            return { HIJAU: 'Hijau', KUNING: 'Kuning', ORANYE: 'Oranye', MERAH: 'Merah' }[level] ?? level;
        },
        persenAktif(n) {
            const t = this.ew?.aktif ?? 0;
            return t ? angka((n / t) * 100) + '%' : '–';
        },
        lebarAktif(n) {
            const t = this.ew?.aktif ?? 0;
            return `${t ? Math.max(n ? 2 : 0, (n / t) * 100) : 0}%`;
        },
        /** Lebar batang terhadap nilai maksimum pada daftar (panel pemicu & milestone). */
        lebarRelatif(n, maks) {
            return `${maks ? Math.max(n ? 3 : 0, (n / maks) * 100) : 0}%`;
        },
        get maksPemicu() {
            return Math.max(0, ...(this.ew?.pemicu ?? []).map((p) => p.jumlah));
        },
        bulanTahun(ym) {
            if (!ym) return '–';
            const [t, b] = ym.split('-');
            return `${BULAN_PENDEK[+b - 1]} ${t}`;
        },
        teksDeviasi(n) {
            if (n === null || n === undefined) return '–';
            return n > 0 ? `+${angka(n, 0)} bln` : n < 0 ? `${angka(n, 0)} bln` : '0 bln';
        },
        warnaWaktu(kode) {
            return { SELESAI: WARNA_STATUS.ON_TRACK, SESUAI: '#2a78d6', MUNDUR: WARNA_EWS.ORANYE, LEWAT_TARGET: WARNA_EWS.MERAH, TANPA_PROYEKSI: '#94a3b8', TANPA_TARGET: '#cbd5e1' }[kode] ?? '#94a3b8';
        },

        // ---- Ringkasan Pimpinan
        get pim() {
            return this.d.pimpinan;
        },
        warnaStatus(kode) {
            return WARNA_STATUS[kode] ?? '#94a3b8';
        },
        warnaNada(nada) {
            return WARNA_NADA[nada] ?? WARNA_NADA.netral;
        },
        nilaiKartuPim(k) {
            if (k.nilai === null || k.nilai === undefined) return '–';
            const n = angka(k.nilai, k.desimal);
            if (k.satuan === '%') return `${n}%`;
            if (k.satuan === 'Rp T') return `Rp ${n} T`;
            return n;
        },
        get maksKlasterPim() {
            return Math.max(1, ...(this.pim?.klaster.baris ?? []).map((k) => k.jumlah));
        },

        // ---- Critical Path
        get cp() {
            return this.d.cp;
        },
        warnaCp(kode) {
            return WARNA_CP[kode] ?? '#94a3b8';
        },
        get maksKlasterCp() {
            return Math.max(0, ...(this.cp?.klaster ?? []).map((k) => k.jumlah));
        },
        /** Deviasi butir: bulan (jadwal bulanan) atau poin persen (progres KP/RO). */
        deviasiCp(r) {
            if (r.sumber === 'JADWAL') return `${this.teksDeviasi(r.deviasi_bulan)} (${r.bulan_realisasi}/${r.bulan_rencana} bln)`;
            return r.deviasi_pp === null ? '–' : `${r.deviasi_pp > 0 ? '+' : ''}${angka(r.deviasi_pp)} pp`;
        },
        jadwalCp(r) {
            if (!r.jadwal_mulai && !r.jadwal_akhir) return r.sumber === 'PROGRES' ? `rencana ${angka(r.target_persen)}% · realisasi ${angka(r.realisasi_persen)}%` : '–';
            return `${this.bulanTahun(r.jadwal_mulai?.slice(0, 7))} – ${this.bulanTahun(r.jadwal_akhir?.slice(0, 7))}`;
        },
        tanggalPendek(t) {
            if (!t) return '–';
            const [y, m, d] = t.slice(0, 10).split('-');
            return `${+d} ${BULAN_PENDEK[+m - 1]} ${y}`;
        },

        // ---- Manfaat & Dampak
        get mf() {
            return this.d.manfaat;
        },
        persenAtau(v) {
            return v === null || v === undefined ? '–' : `${angka(v)}%`;
        },
        get kartuMf() {
            const m = this.mf?.kpi;
            if (!m) return [];
            const f = this.$store.filter;
            const matriks = f.tautan('/proyek') + (f.qs() ? '&' : '?') + 'tampil=matriks&aktif=1';
            const th = this.mf.tahun;
            const tk = m.tenaga_kerja.konstruksi + m.tenaga_kerja.operasi;
            return [
                { kode: 'trisula', judul: `Capaian Trisula ${th}`, warna: WARNA_KPI.K2, info: 'MD_TRISULA', ikon: 'M12 3l2.5 5 5.5.8-4 3.9.9 5.5L12 15.6 7.1 18.2l.9-5.5-4-3.9 5.5-.8L12 3Z',
                    nilai: this.persenAtau(m.trisula.capaian), status: m.trisula.nada === 'TANPA_DATA' ? null : m.trisula.nada,
                    keterangan: `${angka(m.trisula.berdata, 0)} dari ${angka(m.trisula.indikator, 0)} indikator berdata · ${angka(m.trisula.psn, 0)} PSN` },
                { kode: 'penerima', judul: `Penerima Manfaat ${th}`, warna: WARNA_KPI.K1, info: 'MD_PENERIMA', ikon: 'M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8Zm14 10v-2a4 4 0 0 0-3-3.9M16 3.1a4 4 0 0 1 0 7.8',
                    nilai: this.persenAtau(m.penerima.capaian), status: m.penerima.nada === 'TANPA_DATA' ? null : m.penerima.nada,
                    keterangan: `${angka(m.penerima.berdata, 0)} dari ${angka(m.penerima.indikator, 0)} indikator berdata · ${angka(m.penerima.psn, 0)} PSN` },
                { kode: 'baik', judul: 'PSN Capaian Manfaat Baik', warna: WARNA_KPI.K3, info: 'MD_BAIK', ikon: 'M9 12l2 2 4-4m6 2a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z',
                    nilai: angka(m.psn_baik.jumlah, 0), keterangan: `dari ${angka(m.psn_baik.berdata, 0)} PSN berdata manfaat (≥ ${angka(this.mf.ambang.baik, 0)}%)` },
                { kode: 'dampak', judul: 'PSN dengan Data Dampak', warna: WARNA_KPI.K5, info: 'MD_DAMPAK', ikon: 'M3 3v18h18M7 14l4-4 4 4 5-5',
                    nilai: angka(m.psn_dampak.jumlah, 0), keterangan: `dari ${angka(m.psn_dampak.aktif, 0)} PSN aktif (${angka(m.psn_dampak.aktif ? m.psn_dampak.jumlah / m.psn_dampak.aktif * 100 : 0)}%)` },
                { kode: 'tenaga', judul: 'Tenaga Kerja Terserap', warna: '#0e7490', info: 'MD_TENAGA_KERJA', ikon: 'M20 7H4a1 1 0 0 0-1 1v11a1 1 0 0 0 1 1h16a1 1 0 0 0 1-1V8a1 1 0 0 0-1-1ZM16 7V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v2',
                    nilai: m.tenaga_kerja.psn ? angka(tk, 0) : '–', keterangan: m.tenaga_kerja.psn ? `orang dari ${angka(m.tenaga_kerja.psn, 0)} PSN · ${angka(m.tenaga_kerja.konstruksi, 0)} konstruksi, ${angka(m.tenaga_kerja.operasi, 0)} operasi` : 'belum ada isian tenaga kerja' },
            ].map((k) => ({ ...k, tautan: matriks }));
        },
        /** Lebar batang sebaran / aspek relatif terhadap PSN aktif. */
        lebarPsn(n) {
            const total = this.mf?.kpi.aktif ?? 0;
            return `${total ? Math.max(n ? 2 : 0, (n / total) * 100) : 0}%`;
        },
        warnaNada(nada) {
            return WARNA_STATUS[nada] ?? (nada === 'BELUM' ? '#94a3b8' : WARNA_STATUS.TANPA_DATA);
        },
        labelCapaian(nada) {
            return { ON_TRACK: 'Baik', BERISIKO: 'Perlu perhatian', TERLAMBAT: 'Rendah', TANPA_DATA: 'Belum ada data' }[nada] ?? nada;
        },
        /** Detail proyek tab Perencanaan (Trisula, penerima manfaat, dampak) dengan filter terbawa. */
        tautanPsn(id) {
            return this.tautanPsnTab(id, 'perencanaan');
        },
        tautanPsnTab(id, tab) {
            const f = this.$store.filter;
            return f.tautan('/proyek/' + id) + (f.qs() ? '&' : '?') + 'tab=' + tab + (tab === 'progres' ? '#h-ews' : '');
        },
        nadaPenilaian(kode) {
            return { TINGGI: 'ON_TRACK', SEDANG: 'BERISIKO', RENDAH: 'TERLAMBAT' }[kode] ?? 'TANPA_DATA';
        },

        // ---- Pemantauan Pelaksanaan
        get pl() {
            return this.d.pelaksanaan;
        },
        formatKpi(k, v) {
            if (v === null || v === undefined) return '–';
            return ['realisasi', 'serapan', 'cakupan'].includes(k) ? `${angka(v)}%` : angka(v, 0);
        },
        get kartuPl() {
            const p = this.pl?.kpi;
            if (!p) return [];
            const n = p.nilai;
            const f = this.$store.filter;
            const proyek = (tambahan) => f.tautan('/proyek') + (tambahan ? (f.qs() ? '&' : '?') + tambahan : '');
            const ket = {
                aktif: `${angka(n.melapor, 0)} melapor · ${angka(n.aktif - n.melapor, 0)} tanpa data`,
                realisasi: n.realisasi === null ? 'belum ada PSN berdata' : `deviasi ${n.deviasi > 0 ? '+' : ''}${angka(n.deviasi)} pp dari rencana ${angka(n.rencana)}% · ${angka(n.berdata, 0)} PSN berdata`,
                serapan: `Rp ${angka(n.realisasi_triliun, 2)} T dari pagu Rp ${angka(n.pagu_triliun, 2)} T`,
                kritis: `Terlambat atau risiko ≥ Tinggi, dari ${angka(n.aktif, 0)} PSN`,
                cakupan: `${angka(n.melapor, 0)} dari ${angka(n.aktif, 0)} PSN melaporkan progres`,
            };
            const tautan = { aktif: proyek('aktif=1'), realisasi: proyek('aktif=1'), serapan: proyek('aktif=1'), kritis: proyek('kritis=1&aktif=1'), cakupan: proyek('status=tanpa_data&aktif=1') };
            return KARTU_PL.map(([kode, judul, warna, ikon, info]) => ({
                kode, judul, warna, ikon, info, nilai: this.formatKpi(kode, n[kode]), delta: p.delta[kode],
                status: kode === 'realisasi' && n.realisasi !== null ? n.status : null, keterangan: ket[kode], tautan: tautan[kode],
            }));
        },
        get teksKurva() {
            const k = this.pl?.kurva;
            if (!k) return '';
            if (!k.proyeksi) return `Belum ada data realisasi anggaran ${k.tahun}`;
            const t = (v) => `Rp ${angka(v, v < 1 ? 3 : 1)} T`;
            return `Realisasi ${k.realisasi_triliun !== null ? t(k.realisasi_triliun) : '–'} dari pagu ${t(k.pagu_triliun ?? 0)} · ${angka(k.psn_berpagu, 0)} PSN berpagu · proyeksi Desember ${angka(k.proyeksi.desember)}%`;
        },
        get teksKuadran() {
            const q = this.pl?.kuadran;
            if (!q) return '';
            return `${q.titik.length} PSN berdata · ${q.besar_terlambat} PSN besar dan tertinggal · ${q.tanpa_data} PSN belum dapat dipetakan`;
        },
        kelasAlasan(kode) {
            if (['TERLAMBAT', 'BERISIKO', 'TANPA_DATA'].includes(kode)) return `badge-${kode}`;
            return { RISIKO: 'badge bg-red-50 text-red-800 ring-red-600/40', ISU_KRITIS: 'badge bg-orange-50 text-orange-900 ring-orange-600/40', ISU_BANYAK: 'badge bg-amber-50 text-amber-900 ring-amber-600/40' }[kode] ?? 'badge bg-slate-100 text-slate-700 ring-slate-400/40';
        },
        gayaSel(status, n, total) {
            if (!n) return { color: '#94a3b8' };
            const a = Math.round((0.15 + 0.75 * (n / Math.max(1, total))) * 255).toString(16).padStart(2, '0');
            return { background: `${WARNA_STATUS[status]}${a}`, color: n / Math.max(1, total) > 0.45 ? '#fff' : '#0f172a' };
        },
        saringSel(klaster, status) {
            if (!klaster) return;
            const f = this.$store.filter;
            if (!f.nilai.klaster.includes(String(klaster))) f.nilai.klaster = [...f.nilai.klaster, String(klaster)];
            f.nilai.status = [status.toLowerCase()];
            f.terapkan();
        },
        get kepatuhanTop() {
            return (this.pl?.kepatuhan.kl ?? []).slice(0, this.pl?.batas?.kepatuhan ?? 8);
        },
        get teksKepatuhan() {
            const k = this.pl?.kepatuhan;
            if (!k) return '';
            const b = this.pl?.batas ?? {};
            return `Melapor = ada pembaruan ≤ ${b.tanpa_data_hari ?? 35} hari sebelum cut-off ${b.cutoff ?? ''} · ${k.nol} dari ${k.jumlah_kl} K/L belum melapor · K/L dengan PSN terbanyak dulu`;
        },
        get hambatanBaris() {
            const h = this.pl?.hambatan;
            if (!h) return [];
            const maks = Math.max(1, ...h.kategori.map((x) => x.jumlah));
            return h.kategori.map((x) => ({ ...x, lebarKritis: `${(x.psn_kritis / maks) * 100}%`, lebarLain: `${(x.psn_lain / maks) * 100}%` }));
        },
        get teksHambatan() {
            const h = this.pl?.hambatan;
            if (!h) return '';
            return `${angka(h.total, 0)} isu terbuka di ${angka(h.psn, 0)} PSN · ${angka(h.pada_psn_kritis, 0)} pada PSN kritis`;
        },
        get pergerakanSegmen() {
            const g = this.pl?.pergerakan.kelompok ?? [];
            const total = Math.max(1, g.reduce((a, x) => a + x.jumlah, 0));
            const urut = ['MEMBAIK', 'MULAI', 'TETAP', 'BARU', 'BERHENTI', 'MEMBURUK'];
            return urut.map((k) => g.find((x) => x.kode === k)).filter((x) => x && (x.jumlah > 0 || ['MEMBAIK', 'MEMBURUK'].includes(x.kode)))
                .map((x) => ({ ...x, warna: WARNA_GERAK[x.kode], lebar: `${(x.jumlah / total) * 100}%` }));
        },
        // ---- Ikhtisar Portofolio
        get rkpTahap() {
            return this.d.ikhtisar?.rkp ?? [];
        },
        get segmenSkema() {
            return (this.d.ikhtisar?.skema ?? []).filter((k) => k.investasi_triliun > 0).map((k) => ({ ...k, nilai: k.investasi_triliun, warna: WARNA_SKEMA[k.kode] ?? '#94a3b8' }));
        },
        get skemaBaris() {
            return (this.d.ikhtisar?.skema ?? []).filter((k) => k.kode !== 'tanpa' || k.jumlah > 0).map((k) => ({ ...k, warna: WARNA_SKEMA[k.kode] ?? '#94a3b8' }));
        },
        get skemaUtama() {
            return [...(this.d.ikhtisar?.skema ?? [])].sort((a, b) => (b.persen ?? 0) - (a.persen ?? 0))[0] ?? null;
        },
        get totalInvestasiSkema() {
            return (this.d.ikhtisar?.skema ?? []).reduce((a, k) => a + k.investasi_triliun, 0);
        },
        get wilayahBaris() {
            return this.d.ikhtisar?.wilayah.kelompok ?? [];
        },
        get selesaiKategori() {
            const s = this.d.ikhtisar?.selesai;
            if (!s) return [];
            const warna = { TIDAK: '#dc2626', MASIH: '#16a34a', KONFIRMASI: '#d97706' };
            return s.kategori.map((k) => ({ ...k, warna: warna[k.kode], pct: s.total ? (k.jumlah / s.total) * 100 : 0 }));
        },
        get selesaiTerpilih() {
            return this.selesaiKategori.find((k) => k.kode === this.kebutuhanTerpilih) ?? null;
        },
        get statusTahap() {
            const t = this.d.ikhtisar?.status;
            if (!t) return [];
            const maks = Math.max(1, ...t.tahap.map((x) => x.jumlah));
            return t.tahap.map((x) => ({ ...x, lebar: `${(x.jumlah / maks) * 100}%` }));
        },
        get targetSegmen() {
            const t = this.d.ikhtisar?.status;
            if (!t) return [];
            return t.target.map((x) => ({ ...x, warna: WARNA_TARGET[x.kode], pct: t.belum_selesai ? (x.jumlah / t.belum_selesai) * 100 : 0 }));
        },
        kartuPkpn() {
            const p = this.d.ikhtisar?.pkpn;
            return p ? { kode: 'K5', nilai: p.jumlah, delta: p.delta, investasi_triliun: p.investasi_triliun, persen_investasi: p.persen_investasi } : null;
        },

        warnaKpi(k) {
            return WARNA_KPI[k];
        },

        // ---- tampilan

        get tanggalCutoff() {
            return this.meta?.cutoff ? new Date(this.meta.cutoff.tanggal).toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' }) : '–';
        },

        info(kode) {
            const k = this.kamus[kode];
            return k ? `${k.rumus}\nSumber: ${k.sumber}\nCut-off: ${this.tanggalCutoff}` : '';
        },

        kartu(kode) {
            if (kode === 'K5') return this.kartuPkpn();
            return this.d.kpi?.find((k) => k.kode === kode) ?? null;
        },

        nilaiKartu(k) {
            if (!k || k.nilai === null) return '–';
            if (k.kode === 'K2') return `Rp ${angka(k.nilai)} T`;
            if (k.kode === 'K3') return `${angka(k.nilai)}%`;
            return angka(k.nilai, 0);
        },

        teksDelta(k) {
            const d = k?.delta;
            if (!d || d.nilai === null) return 'Tidak ada pembanding';
            const tanda = d.nilai > 0 ? '+' : '';
            const [th, bl] = (this.meta.sebelumnya ?? '').split('-');
            return `${tanda}${angka(d.nilai)}${d.satuan === 'pp' ? ' pp' : '%'} vs ${BULAN_PENDEK[+bl - 1] ?? ''} ${th ?? ''}`;
        },

        /** Delta ringkas untuk pil kartu (tanpa teks pembanding). */
        deltaRingkas(k) {
            const d = k?.delta;
            if (!d || d.nilai === null) return '–';
            return `${d.nilai > 0 ? '+' : ''}${angka(d.nilai)}${d.satuan === 'pp' ? ' pp' : '%'}`;
        },

        kelasDelta(k) {
            const b = k?.delta?.baik;
            return b === true ? 'bg-green-50 text-green-800' : b === false ? 'bg-red-50 text-red-800' : 'bg-slate-100 text-slate-700';
        },

        panahDelta(k) {
            const a = k?.delta?.arah;
            return a === 'naik' ? '▲' : a === 'turun' ? '▼' : '■';
        },

        labelStatus(kode) {
            return LABEL_STATUS[kode] ?? kode;
        },

        persenLebar(v) {
            return `${Math.max(0, Math.min(100, v ?? 0))}%`;
        },

        // ---- unduh

        async unduhPng(ref, kode) {
            const { png } = await grafik();
            if (!png(this.$refs[ref], namaBerkas(kode, this.meta?.cutoff?.kode))) alert('Grafik belum tampil sehingga belum dapat diunduh. Coba lagi setelah grafik dimuat.');
        },

        unduhCsv(kode) {
            let berkas = null;
            try { berkas = csv(this.barisCsv(kode)); } catch (e) { console.error(e); }
            if (!berkas) { alert('Tidak ada data untuk diunduh pada panel ini.'); return; }
            simpanBlob(berkas, `${namaBerkas(kode, this.meta?.cutoff?.kode)}.csv`);
        },

        barisCsv(kode) {
            const d = this.d;
            switch (kode) {
                case 'KPI': return d.kpi.map((k) => ({ indikator: `${k.kode} ${this.kamus[k.kode].nama}`, nilai: k.nilai, sebelumnya: k.sebelumnya, delta: k.delta.nilai, satuan_delta: k.delta.satuan }));
                case 'PL_KURVA': return d.pelaksanaan.kurva.bulan.map((r) => ({ tahun: d.pelaksanaan.kurva.tahun, bulan: r.bulan, cutoff: r.cutoff, pagu_triliun: r.pagu_triliun, target_anggaran_triliun: r.rencana_triliun, realisasi_anggaran_triliun: r.realisasi_triliun, target_persen_pagu: r.rencana_persen, realisasi_persen_pagu: r.realisasi_persen }))
                    .concat(d.pelaksanaan.kurva.proyeksi ? [{ tahun: d.pelaksanaan.kurva.tahun, bulan: 12, cutoff: 'proyeksi', rencana_persen: '', realisasi_persen: d.pelaksanaan.kurva.proyeksi.desember }] : []);
                case 'PL_KUADRAN': return d.pelaksanaan.kuadran.titik.map((r) => ({ psn: r.nama, penanggung_jawab: r.pj, deviasi_pp: r.deviasi_pp, investasi_rp_triliun: r.investasi_triliun, isu_terbuka: r.isu, status: this.labelStatus(r.status) }));
                case 'PL_PERHATIAN': return d.pelaksanaan.perhatian.map((r, i) => ({ peringkat: i + 1, psn: r.nama, penanggung_jawab: r.pj, skor: r.skor, status: this.labelStatus(r.status), investasi_rp_triliun: r.investasi_triliun, rencana_persen: r.rencana_persen, realisasi_persen: r.realisasi_persen, isu_terbuka: r.isu, alasan: r.alasan.map((a) => a.label).join(', ') }));
                case 'PL_MATRIKS': return d.pelaksanaan.matriks.baris.map((r) => ({ klaster: r.label, jumlah_psn: r.jumlah, ...Object.fromEntries(Object.entries(r.sel).map(([k, v]) => [this.labelStatus(k), v])) }));
                case 'PL_KEPATUHAN': return d.pelaksanaan.kepatuhan.kl.map((r) => ({ kementerian_lembaga: r.label, jumlah_psn: r.jumlah, psn_melapor: r.melapor, persen: r.persen }));
                case 'PL_HAMBATAN': return d.pelaksanaan.hambatan.kategori.map((r) => ({ kategori: r.label, isu_terbuka: r.jumlah, pada_psn_kritis: r.psn_kritis, pada_psn_lain: r.psn_lain, jumlah_psn: r.psn }));
                case 'PL_PERGERAKAN': return [...d.pelaksanaan.pergerakan.kelompok.map((r) => ({ kelompok: r.label, jumlah_psn: r.jumlah, psn: '', dari: '', ke: '' })),
                    ...d.pelaksanaan.pergerakan.sorot.map((r) => ({ kelompok: r.kelompok === 'MEMBURUK' ? 'Memburuk' : 'Berhenti melapor', jumlah_psn: '', psn: r.nama, dari: this.labelStatus(r.dari), ke: this.labelStatus(r.ke) }))];
                case 'IKH_RKP': return d.ikhtisar.rkp.flatMap((t) => [{ dasar: t.dasar, tahap: t.judul, perubahan: 'Jumlah PSN dalam daftar', jumlah: t.jumlah, rincian: t.catatan, sumber: t.live ? 'Basis data SIRENDA' : 'Dokumen resmi' },
                    ...t.perubahan.map((p) => ({ dasar: t.dasar, tahap: t.judul, perubahan: `${p.arah === '+' ? 'Tambah' : 'Kurang'}: ${p.label}`, jumlah: p.jumlah, rincian: p.rincian, sumber: t.live ? 'Basis data SIRENDA' : 'Dokumen resmi' }))]);
                case 'IKH_WILAYAH': return d.ikhtisar.wilayah.kelompok.map((r) => ({ wilayah: r.label, jumlah_psn: r.jumlah, jumlah_pkpn: r.pkpn, investasi_rp_triliun: r.investasi_triliun }));
                case 'IKH_SKEMA': return d.ikhtisar.skema.map((r) => ({ skema: r.label, investasi_rp_triliun: r.investasi_triliun, persen: r.persen, jumlah_psn: r.jumlah, jumlah_pkpn: r.pkpn }));
                case 'IKH_SELESAI': return d.ikhtisar.selesai.kategori.flatMap((k) => k.psn.map((p) => ({ kategori: k.label, kode_psn: p.kode, psn: p.nama, sumber_isian: p.sumber ?? '', isian_kebutuhan_status: p.isian ?? '' })));
                case 'IKH_STATUS': return [...d.ikhtisar.status.tahap.map((r) => ({ kelompok: 'Tahapan', label: r.label, jumlah_psn: r.jumlah })), { kelompok: 'Tahapan', label: 'Keluar dari PSN', jumlah_psn: d.ikhtisar.status.keluar },
                    ...d.ikhtisar.status.target.map((r) => ({ kelompok: 'Target selesai (PSN belum selesai)', label: r.label, jumlah_psn: r.jumlah }))];
                case 'EWS_LEVEL': return d.ews.level.map((r) => ({ level: r.label, kondisi: r.kondisi, tindakan: r.tindakan, jumlah_psn: r.jumlah }));
                case 'EWS_PEMICU': return d.ews.pemicu.map((r) => ({ aturan: r.label, kuning: r.KUNING, oranye: r.ORANYE, merah: r.MERAH, jumlah_psn: r.jumlah }));
                case 'EWS_DAFTAR': return d.ews.daftar.map((r, i) => ({ peringkat: i + 1, psn: r.nama, level: this.labelEws(r.level), alasan: r.alasan.map((a) => `${a.label} (${this.labelEws(a.level)})`).join('; ') }));
                case 'EWS_WAKTU': return [...d.ews.waktu.status.map((r) => ({ kelompok: 'Status waktu', label: r.label, jumlah_psn: r.jumlah })),
                    { kelompok: 'Rata-rata deviasi (bulan)', label: `${d.ews.waktu.berproyeksi} PSN berproyeksi`, jumlah_psn: d.ews.waktu.rata_deviasi_bulan }];
                case 'EWS_MUNDUR': return d.ews.mundur.map((r) => ({ psn: r.nama, target_tahun_selesai: r.rencana_tahun, perkiraan_selesai: r.perkiraan ?? '', sumber_perkiraan: r.perkiraan_sumber ?? '', deviasi_bulan: r.deviasi_bulan, status: r.label, level_ews: this.labelEws(r.level) }));
                case 'EWS_MILESTONE': return d.ews.milestone.per_kode.map((r) => ({ milestone: r.label, jumlah: r.total, selesai: r.selesai, proses: r.proses, terlambat: r.terlambat }));
                case 'PIM_KARTU': return d.pimpinan.kartu.map((k) => ({ indikator: k.label, nilai: k.nilai, satuan: k.satuan, keterangan: k.keterangan }));
                case 'PIM_PESAN': return d.pimpinan.pesan.map((t, i) => ({ nomor: i + 1, pesan_kunci: t }));
                case 'PIM_KEPUTUSAN': return d.pimpinan.keputusan.daftar.map((r, i) => ({ nomor: i + 1, psn: r.psn_nama, isu: r.uraian, kebutuhan_dukungan: r.dukungan ?? '', k_l: r.kl.join('; '), pic: r.pic ?? '', tenggat: r.tenggat ?? '', lewat_tenggat: r.lewat_tenggat ? 'Ya' : 'Tidak', psn_kritis: r.psn_kritis ? 'Ya' : 'Tidak', critical_path: r.jalur_kritis ? 'Ya' : 'Tidak' }));
                case 'PIM_PERHATIAN': return d.pimpinan.perhatian.daftar.map((r, i) => ({ peringkat: i + 1, psn: r.nama, level_peringatan: r.level ? this.labelEws(r.level) : '', alasan: r.alasan.join('; '), critical_path_terlambat: r.cp_terlambat, critical_path_berisiko: r.cp_berisiko }));
                case 'PIM_KLASTER': return d.pimpinan.klaster.baris.map((r) => ({ klaster: r.label, jumlah_psn: r.jumlah, investasi_rp_triliun: r.investasi_triliun, ...Object.fromEntries(Object.entries(r.sel).map(([k, v]) => [this.labelStatus(k), v])), psn_kritis: r.kritis, isu_terbuka: r.isu }));
                case 'PIM_RESMI': return d.pimpinan.peresmian.daftar.map((r, i) => ({ nomor: i + 1, psn: r.nama, klaster: r.klaster ?? '', kelompok: r.kelompok === 'SELESAI' ? 'Selesai' : 'Siap diresmikan', keterangan: r.keterangan, investasi_rp_triliun: r.investasi_triliun }));
                case 'CP_STATUS': return d.cp.kartu.status.map((r) => ({ status: r.label, jumlah_butir: r.jumlah }));
                case 'CP_DAFTAR': return d.cp.daftar.map((r, i) => ({ peringkat: i + 1, psn: r.psn, kegiatan_critical_path: r.kegiatan, induk_kp_ro: r.induk ?? '', status: this.cp.kartu.status.find((s) => s.kode === r.status)?.label ?? r.status, sumber: r.sumber, jadwal_mulai: r.jadwal_mulai ?? '', jadwal_akhir: r.jadwal_akhir ?? '', bulan_terjadwal_sd_cutoff: r.bulan_rencana ?? '', bulan_terealisasi_sd_cutoff: r.bulan_realisasi ?? '', deviasi_bulan: r.deviasi_bulan ?? '', rencana_persen: r.target_persen ?? '', realisasi_persen: r.realisasi_persen ?? '', deviasi_pp: r.deviasi_pp ?? '', isu_terbuka: r.isu }));
                case 'CP_PSN': return d.cp.psn.map((r, i) => ({ peringkat: i + 1, psn: r.nama, butir_critical_path: r.total, terlambat: r.terlambat, berisiko: r.berisiko, selesai: r.selesai, isu_terbuka: r.isu }));
                case 'CP_KLASTER': return d.cp.klaster.map((r) => ({ klaster: r.label, jumlah_butir: r.jumlah, ...Object.fromEntries(d.cp.kartu.status.map((s) => [s.label, r[s.kode]])) }));
                case 'CP_ISU': return d.cp.isu.map((r) => ({ psn: r.psn, kegiatan_critical_path: r.kegiatan, isu: r.uraian, kebutuhan_dukungan: r.dukungan ?? '', pic: r.pic ?? '', tenggat: r.tenggat ?? '', lewat_tenggat: r.lewat ? 'Ya' : 'Tidak', status: r.status }));
                case 'MD_KPI': return this.kartuMf.map((k) => ({ indikator: k.judul, nilai: k.nilai, keterangan: k.keterangan }));
                case 'MD_KATEGORI': return d.manfaat.kategori.map((r) => ({ tahun: d.manfaat.tahun, kategori: r.label, indikator: r.indikator, indikator_berdata: r.berdata, jumlah_psn: r.psn, capaian_persen: r.capaian }));
                case 'MD_SEBARAN': return d.manfaat.sebaran.map((r) => ({ tahun: d.manfaat.tahun, kelompok: r.label, jumlah_psn: r.jumlah }));
                case 'MD_DAMPAK_ASPEK': return [...d.manfaat.dampak.aspek.map((r) => ({ kelompok: 'Aspek dampak terisi', label: r.label, jumlah_psn: r.jumlah })),
                    ...d.manfaat.dampak.penilaian.map((r) => ({ kelompok: 'Sampling penilaian manfaat', label: r.label, jumlah_psn: r.jumlah }))];
                case 'MD_TERENDAH': return d.manfaat.terendah.map((r, i) => ({ peringkat: i + 1, psn: r.nama, capaian_manfaat_persen: r.capaian, capaian_trisula_persen: r.trisula, capaian_penerima_persen: r.penerima, indikator: r.indikator, penilaian_manfaat: r.penilaian ?? '' }));
                case 'MD_KLASTER': return d.manfaat.klaster.map((r) => ({ klaster: r.label, jumlah_psn: r.jumlah, psn_berdata_manfaat: r.berdata, capaian_persen: r.capaian, psn_data_dampak: r.dampak }));
                default: return [];
            }
        },
    };
}
