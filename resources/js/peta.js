// Peta sebaran PSN (Leaflet, dibundel). Sementara memakai simbol lingkaran proporsional di
// titik tengah provinsi; bila berkas GeoJSON provinsi tersedia, otomatis menjadi choropleth.
// Leaflet (beserta CSS-nya) dimuat terpisah hanya saat komponen peta dipakai.
let L = null;
const muatLeaflet = async () => {
    if (!L) {
        [L] = await Promise.all([import('leaflet').then((m) => m.default), import('leaflet/dist/leaflet.css')]);
    }
    return L;
};

const AKSEN = '#1F6FD1';
const USULAN = '#eb6834';
const RAMP = ['#cde2fb', '#9ec5f4', '#6da7ec', '#3987e5', '#256abf', '#184f95', '#0d366b'];
const angka = (v) => new Intl.NumberFormat('id-ID').format(v ?? 0);
// Nama titik/PSN berasal dari isian pengguna: di-escape sebelum masuk tooltip HTML Leaflet.
const esc = (v) => String(v ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c]);

export function petaSebaran(cfg) {
    // Objek Leaflet disimpan di closure, bukan state Alpine (proxy reaktif merusak Leaflet).
    let peta = null;
    let lapisan = null;
    let lapisanTitik = null;
    let geo = null;

    return {
        data: cfg.data ?? [],
        titik: [],
        kabupaten: [],
        tampilTitik: true,
        daftarTab: 'provinsi',
        meta: null,
        memuat: false,

        async init() {
            await muatLeaflet();
            peta = L.map(this.$refs.peta, { zoomSnap: 0.25, scrollWheelZoom: false, attributionControl: true }).setView([-2.5, 118], 4.5);
            if (cfg.tileUrl) {
                L.tileLayer(cfg.tileUrl, { attribution: cfg.atribusi, maxZoom: 10 }).addTo(peta);
            }
            geo = cfg.geojson ? await fetch(cfg.geojson).then((r) => r.json()).catch(() => null) : null;
            if (cfg.sumber) {
                await this.$store.filter.muatOpsi();
                await this.muat();
                window.addEventListener('filter-berubah', () => this.muat());
            } else {
                this.gambar();
            }
            new ResizeObserver(() => peta.invalidateSize()).observe(this.$refs.peta);
        },

        async muat() {
            this.memuat = true;
            const qs = this.$store.filter.qs();
            const r = await window.axios.get(`${cfg.sumber}${qs ? '?' + qs : ''}`);
            this.data = r.data.data;
            this.titik = r.data.titik ?? [];
            this.kabupaten = r.data.kabupaten ?? [];
            this.meta = r.data.meta;
            this.memuat = false;
            this.gambar();
        },

        // Titik lokasi proyek (tingkat kabupaten/kota), di atas lapisan provinsi.
        gambarTitik() {
            if (lapisanTitik) peta.removeLayer(lapisanTitik);
            lapisanTitik = null;
            if (!this.tampilTitik || !this.titik.length) return;
            lapisanTitik = L.layerGroup(this.titik.map((t) => L.circleMarker([t.lat, t.lng], { radius: 5, color: '#fff', weight: 1.5, fillColor: '#0d366b', fillOpacity: 0.95 })
                .bindTooltip(`<b>${esc(t.psn)}</b><br>${esc(t.nama)}${t.kab ? ' · ' + esc(t.kab) : ''}<br>Status: ${esc(t.status_label)}`)
                .on('click', () => {
                    const u = this.$store.filter.tautan(`/proyek/${t.psn_id}`);
                    window.location.href = `${u}${u.includes('?') ? '&' : '?'}tab=profil#h-titik`;
                }))).addTo(peta);
        },

        gambar() {
            this.gambarProvinsi();
            this.gambarTitik();
        },

        gambarProvinsi() {
            if (lapisan) peta.removeLayer(lapisan);
            const maks = Math.max(1, ...this.data.map((d) => d.jumlah));
            const perKode = Object.fromEntries(this.data.map((d) => [d.kode, d]));
            const teks = (d) => `<b>${esc(d.label)}</b><br>${angka(d.jumlah)} PSN${d.sejenis !== undefined ? `<br>${angka(d.sejenis)} PSN klaster sama` : ''}${d.usulan ? '<br><b>Lokasi usulan</b>' : ''}`;
            const klik = (d) => cfg.sumber && this.$store.filter.tambah('prov', d.kode);

            if (geo) {
                const warna = (n) => (n ? RAMP[Math.min(RAMP.length - 1, Math.floor((n / maks) * (RAMP.length - 1)))] : '#f1f5f9');
                lapisan = L.geoJSON(geo, {
                    style: (f) => {
                        const d = perKode[String(f.properties[cfg.kodeProp])];
                        return { color: d?.usulan ? USULAN : '#fff', weight: d?.usulan ? 3 : 1, fillColor: warna(d?.jumlah ?? 0), fillOpacity: 0.9 };
                    },
                    onEachFeature: (f, layer) => {
                        const d = perKode[String(f.properties[cfg.kodeProp])];
                        if (d) layer.bindTooltip(teks(d), { sticky: true }).on('click', () => klik(d));
                    },
                }).addTo(peta);
                return;
            }

            lapisan = L.layerGroup(this.data.filter((d) => d.lat !== null && (d.jumlah > 0 || d.usulan)).map((d) => L.circleMarker([d.lat, d.lng], {
                radius: d.jumlah ? 5 + 22 * Math.sqrt(d.jumlah / maks) : 6,
                color: d.usulan ? USULAN : '#fff',
                weight: d.usulan ? 3 : 1.5,
                fillColor: d.jumlah ? AKSEN : '#fff',
                fillOpacity: 0.6,
            }).bindTooltip(teks(d)).on('click', () => klik(d)))).addTo(peta);
        },

        get daftar() {
            return [...this.data].filter((d) => d.jumlah > 0).sort((a, b) => b.jumlah - a.jumlah);
        },
        angka,
    };
}

// Titik lokasi satu PSN (Detail Proyek → Profil): penanda per titik; saat formulir terbuka, klik peta mengisi koordinat.
export function petaTitik(cfg) {
    let peta = null;
    let lapisan = null;
    let penanda = null;

    return {
        titik: cfg.titik ?? [],
        form: cfg.form ?? false,
        isi: cfg.isi ?? {},

        async init() {
            await muatLeaflet();
            peta = L.map(this.$refs.peta, { zoomSnap: 0.25, scrollWheelZoom: false }).setView([-2.5, 118], 4);
            if (cfg.tileUrl) {
                L.tileLayer(cfg.tileUrl, { attribution: cfg.atribusi, maxZoom: 17 }).addTo(peta);
            }
            lapisan = L.featureGroup(this.titik.map((t) => L.circleMarker([t.lat, t.lng], { radius: 7, color: '#fff', weight: 2, fillColor: AKSEN, fillOpacity: 0.9 })
                .bindTooltip(`<b>${esc(t.nama)}</b>${t.kab ? '<br>' + esc(t.kab) : ''}`))).addTo(peta);
            if (this.titik.length) {
                peta.fitBounds(lapisan.getBounds(), { padding: [30, 30], maxZoom: 12 });
            }
            peta.on('click', (e) => {
                if (!this.form) return;
                this.isi.lat = e.latlng.lat.toFixed(6);
                this.isi.lng = e.latlng.lng.toFixed(6);
            });
            this.$watch('isi', () => this.tandai(), { deep: true });
            new ResizeObserver(() => peta.invalidateSize()).observe(this.$refs.peta);
            this.tandai();
        },

        // Penanda sementara di koordinat yang sedang diisi.
        tandai() {
            if (penanda) peta.removeLayer(penanda);
            penanda = null;
            const lat = parseFloat(this.isi.lat);
            const lng = parseFloat(this.isi.lng);
            if (this.form && Number.isFinite(lat) && Number.isFinite(lng)) {
                penanda = L.circleMarker([lat, lng], { radius: 8, color: USULAN, weight: 3, fillOpacity: 0 }).addTo(peta);
            }
        },

        bukaForm(t) {
            if (t === null && this.form) {
                this.form = false;
            } else {
                this.isi = t ? { ...t } : {};
                this.form = true;
                this.$nextTick(() => this.$el.scrollIntoView({ behavior: 'smooth', block: 'start' }));
            }
            this.tandai();
        },

        fokus(lat, lng) {
            peta.setView([lat, lng], 12);
        },
    };
}

// Titik & garis koordinat lokasi usulan PSN (Perencanaan → Lokasi & Koordinat). Mode formulir: klik peta mengisi
// lintang/bujur (jenis Titik) atau menambah satu simpul garis (jenis Garis: jalan tol, rel, pipa).
export function petaUsulan(cfg) {
    let peta = null;
    let lapisan = null;
    let pratinjau = null;

    return {
        lokasi: cfg.lokasi ?? [],
        form: cfg.form ?? false,
        isi: { jenis: 'TITIK', ...(cfg.isi ?? {}) },

        async init() {
            await muatLeaflet();
            peta = L.map(this.$refs.peta, { zoomSnap: 0.25, scrollWheelZoom: false }).setView([-2.5, 118], 4);
            if (cfg.tileUrl) {
                L.tileLayer(cfg.tileUrl, { attribution: cfg.atribusi, maxZoom: 17 }).addTo(peta);
            }
            lapisan = L.featureGroup(this.lokasi.map((t) => (t.jenis === 'GARIS'
                ? L.polyline(t.koordinat, { color: USULAN, weight: 4, opacity: 0.9 })
                : L.circleMarker(t.koordinat[0], { radius: 7, color: '#fff', weight: 2, fillColor: USULAN, fillOpacity: 0.95 }))
                .bindTooltip(`<b>${esc(t.nama)}</b><br>${t.jenis === 'GARIS' ? 'Garis · ' + t.koordinat.length + ' simpul' : 'Titik'}`))).addTo(peta);
            if (this.lokasi.length) {
                peta.fitBounds(lapisan.getBounds(), { padding: [30, 30], maxZoom: 12 });
            }
            peta.on('click', (e) => {
                if (!this.form) return;
                const lat = e.latlng.lat.toFixed(6);
                const lng = e.latlng.lng.toFixed(6);
                if (this.isi.jenis === 'GARIS') {
                    this.isi.koordinat_teks = `${(this.isi.koordinat_teks ?? '').trim()}\n${lat}, ${lng}`.trim();
                } else {
                    this.isi.lat = lat;
                    this.isi.lng = lng;
                }
            });
            this.$watch('isi', () => this.tandai(), { deep: true });
            new ResizeObserver(() => peta.invalidateSize()).observe(this.$refs.peta);
            this.tandai();
        },

        pasangGaris() {
            return String(this.isi.koordinat_teks ?? '').split(/\n|;/).map((b) => b.split(/[,\s]+/).filter(Boolean).map(parseFloat))
                .filter((p) => p.length >= 2 && Number.isFinite(p[0]) && Number.isFinite(p[1])).map((p) => [p[0], p[1]]);
        },

        // Pratinjau isian yang sedang diketik/diklik.
        tandai() {
            if (pratinjau) peta.removeLayer(pratinjau);
            pratinjau = null;
            if (!this.form) return;
            if (this.isi.jenis === 'GARIS') {
                const p = this.pasangGaris();
                if (p.length) pratinjau = L.polyline(p, { color: AKSEN, weight: 3, dashArray: '6 4' }).addTo(peta);
            } else {
                const lat = parseFloat(this.isi.lat);
                const lng = parseFloat(this.isi.lng);
                if (Number.isFinite(lat) && Number.isFinite(lng)) pratinjau = L.circleMarker([lat, lng], { radius: 8, color: AKSEN, weight: 3, fillOpacity: 0 }).addTo(peta);
            }
        },

        bukaForm(t) {
            if (t === null && this.form) {
                this.form = false;
            } else {
                this.isi = t ? { ...t } : { jenis: 'TITIK' };
                this.form = true;
            }
            this.tandai();
        },

        fokus(koordinat) {
            koordinat.length > 1 ? peta.fitBounds(L.latLngBounds(koordinat), { padding: [30, 30], maxZoom: 13 }) : peta.setView(koordinat[0], 12);
        },
    };
}
