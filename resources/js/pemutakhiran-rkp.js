// Perencanaan > Pemutakhiran RKP: simpan centang/catatan PMO per baris tanpa memuat ulang halaman.
export function pemutakhiranRkp(awal, urlItem) {
    return {
        r: awal ?? {},
        galat: '',
        angka(v) { return new Intl.NumberFormat('id-ID').format(v ?? 0); },
        triliun(v) { return new Intl.NumberFormat('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 }).format((v ?? 0) / 1e12); },
        async simpan(id, masuk, catatan) {
            this.galat = '';
            const body = { dimasukkan: masuk ? 1 : 0 };
            if (catatan !== null) body.catatan_pmo = catatan;
            try {
                const res = await fetch(urlItem + '/' + id, {
                    method: 'PUT',
                    headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content ?? '' },
                    body: JSON.stringify(body),
                });
                const x = await res.json().catch(() => ({}));
                if (!res.ok) { this.galat = x.pesan ?? x.message ?? 'Gagal menyimpan (' + res.status + ').'; return null; }
                this.r = x.ringkasan;
                return x;
            } catch (e) {
                this.galat = 'Gagal menyimpan: koneksi terputus.';
                return null;
            }
        },
    };
}
