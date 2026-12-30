// Latar interaktif halaman tamu: jaringan titik (simpul proyek) yang tersambung, bereaksi pada kursor dan klik.
export function latarLogin() {
    return {
        titik: [],
        riak: [],
        kursor: { x: null, y: null },
        ctx: null,
        lebar: 0,
        tinggi: 0,
        bingkai: null,
        diam: false,

        init() {
            const kanvas = this.$refs.kanvas;
            this.ctx = kanvas.getContext('2d');
            this.diam = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

            this.ukur();
            window.addEventListener('resize', () => this.ukur());
            window.addEventListener('pointermove', (e) => { this.kursor = { x: e.clientX, y: e.clientY }; });
            window.addEventListener('pointerleave', () => { this.kursor = { x: null, y: null }; });
            document.addEventListener('pointerout', (e) => { if (! e.relatedTarget) this.kursor = { x: null, y: null }; });
            window.addEventListener('pointerdown', (e) => {
                if (e.target.closest('main')) return;
                this.ledakan(e.clientX, e.clientY);
            });

            if (this.diam) {
                this.gambar();
            } else {
                const putar = () => { this.langkah(); this.gambar(); this.bingkai = requestAnimationFrame(putar); };
                putar();
            }
        },

        destroy() {
            cancelAnimationFrame(this.bingkai);
        },

        ukur() {
            const kanvas = this.$refs.kanvas;
            const dpr = Math.min(window.devicePixelRatio || 1, 2);
            this.lebar = window.innerWidth;
            this.tinggi = window.innerHeight;
            kanvas.width = this.lebar * dpr;
            kanvas.height = this.tinggi * dpr;
            kanvas.style.width = this.lebar + 'px';
            kanvas.style.height = this.tinggi + 'px';
            this.ctx.setTransform(dpr, 0, 0, dpr, 0, 0);

            const jumlah = Math.min(110, Math.round((this.lebar * this.tinggi) / 14000));
            while (this.titik.length < jumlah) this.titik.push(this.titikBaru());
            this.titik.length = jumlah;
            if (this.diam) this.gambar();
        },

        titikBaru(x, y, cepat = 0.35) {
            const sudut = Math.random() * Math.PI * 2;
            const laju = (Math.random() * 0.6 + 0.4) * cepat;
            return {
                x: x ?? Math.random() * this.lebar,
                y: y ?? Math.random() * this.tinggi,
                vx: Math.cos(sudut) * laju,
                vy: Math.sin(sudut) * laju,
                r: Math.random() * 1.6 + 1.2,
                fase: Math.random() * Math.PI * 2,
            };
        },

        ledakan(x, y) {
            this.riak.push({ x, y, r: 0, a: 0.8 });
            for (let i = 0; i < 8; i++) {
                this.titik.push(this.titikBaru(x, y, 2.4));
            }
            // Batasi agar klik beruntun tidak memberatkan.
            if (this.titik.length > 160) this.titik.splice(0, this.titik.length - 160);
        },

        langkah() {
            const { x: kx, y: ky } = this.kursor;
            for (const t of this.titik) {
                if (kx !== null) {
                    const dx = t.x - kx;
                    const dy = t.y - ky;
                    const d2 = dx * dx + dy * dy;
                    if (d2 < 120 * 120 && d2 > 1) {
                        const gaya = (1 - Math.sqrt(d2) / 120) * 0.6;
                        t.vx += (dx / Math.sqrt(d2)) * gaya;
                        t.vy += (dy / Math.sqrt(d2)) * gaya;
                    }
                }
                // Redam kembali ke laju jelajah.
                const laju = Math.hypot(t.vx, t.vy);
                if (laju > 0.5) {
                    t.vx *= 0.96;
                    t.vy *= 0.96;
                }
                t.x += t.vx;
                t.y += t.vy;
                t.fase += 0.03;

                if (t.x < -10) t.x = this.lebar + 10;
                if (t.x > this.lebar + 10) t.x = -10;
                if (t.y < -10) t.y = this.tinggi + 10;
                if (t.y > this.tinggi + 10) t.y = -10;
            }
            for (const r of this.riak) {
                r.r += 3;
                r.a *= 0.94;
            }
            this.riak = this.riak.filter((r) => r.a > 0.02);
        },

        gambar() {
            const c = this.ctx;
            c.clearRect(0, 0, this.lebar, this.tinggi);

            const jarak = 130;
            for (let i = 0; i < this.titik.length; i++) {
                const a = this.titik[i];
                for (let j = i + 1; j < this.titik.length; j++) {
                    const b = this.titik[j];
                    const d = Math.hypot(a.x - b.x, a.y - b.y);
                    if (d < jarak) {
                        c.strokeStyle = `rgba(143, 182, 232, ${(1 - d / jarak) * 0.35})`;
                        c.lineWidth = 1;
                        c.beginPath();
                        c.moveTo(a.x, a.y);
                        c.lineTo(b.x, b.y);
                        c.stroke();
                    }
                }
            }

            const { x: kx, y: ky } = this.kursor;
            if (kx !== null) {
                for (const t of this.titik) {
                    const d = Math.hypot(t.x - kx, t.y - ky);
                    if (d < 190) {
                        c.strokeStyle = `rgba(255, 255, 255, ${(1 - d / 190) * 0.5})`;
                        c.lineWidth = 1.2;
                        c.beginPath();
                        c.moveTo(t.x, t.y);
                        c.lineTo(kx, ky);
                        c.stroke();
                    }
                }
                const sorot = c.createRadialGradient(kx, ky, 0, kx, ky, 160);
                sorot.addColorStop(0, 'rgba(31, 111, 209, 0.25)');
                sorot.addColorStop(1, 'rgba(31, 111, 209, 0)');
                c.fillStyle = sorot;
                c.beginPath();
                c.arc(kx, ky, 160, 0, Math.PI * 2);
                c.fill();
            }

            for (const t of this.titik) {
                const kedip = 0.6 + Math.sin(t.fase) * 0.3;
                c.fillStyle = `rgba(173, 205, 245, ${kedip})`;
                c.beginPath();
                c.arc(t.x, t.y, t.r, 0, Math.PI * 2);
                c.fill();
            }

            for (const r of this.riak) {
                c.strokeStyle = `rgba(143, 182, 232, ${r.a})`;
                c.lineWidth = 2;
                c.beginPath();
                c.arc(r.x, r.y, r.r, 0, Math.PI * 2);
                c.stroke();
            }
        },
    };
}
