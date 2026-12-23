<?php

namespace App\Services;

use App\Models\Psn;
use App\Models\RkpPemutakhiran;
use App\Models\RkpPemutakhiranItem;
use App\Models\User;
use App\Models\UsulanPsn;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Pemutakhiran RKP: kandidat otomatis (PSN carry over + usulan baru direkomendasikan), koreksi PMO, dan penetapan FINAL.
 * Tidak ada unggah atau input ulang data PSN; nama/nilai disalin dari tabel sumber saat kandidat diperbarui.
 * Setiap perubahan tercatat di audit_log melalui trait Auditable.
 */
class PemutakhiranRkpService
{
    public function tahun(): int
    {
        return (int) config('psn_dashboard.pemutakhiran_rkp.tahun');
    }

    /** Daftar untuk tahun berjalan; dibuat (DRAFT) dan diisi kandidat bila belum ada. */
    public function untukTahun(int $tahun, bool $buat = true): ?RkpPemutakhiran
    {
        $p = RkpPemutakhiran::where('tahun_rkp', $tahun)->latest('id')->first();
        if (! $p && $buat) {
            $p = RkpPemutakhiran::create(['tahun_rkp' => $tahun, 'status' => 'DRAFT',
                'judul' => str_replace(':tahun', (string) $tahun, (string) config('psn_dashboard.pemutakhiran_rkp.judul'))]);
            $this->segarkan($p);
        }

        return $p;
    }

    /**
     * Kandidat otomatis untuk satu tahun RKP.
     *
     * @return Collection<string, array<string, mixed>> kunci = ref
     */
    public function kandidat(int $tahun): Collection
    {
        $cfg = config('psn_dashboard.pemutakhiran_rkp');
        $kodeSelesai = (string) config('psn_dashboard.matriks.kode_status_selesai');
        $sumber = $cfg['sumber_carry_over'] ?? null;
        $petaSumber = array_flip((array) config('psn_dashboard.sumber_psn'));

        $psn = DB::table('psn as p')->leftJoin('ref_status_psn as s', 's.id', '=', 'p.status_psn_id')
            ->whereNull('p.deleted_at')->whereRaw('COALESCE(s.is_aktif, 1) = 1')
            ->when($sumber !== null, fn ($q) => $q->whereIn('p.sumber_input', collect((array) $sumber)->map(fn ($k) => $petaSumber[$k] ?? -1)))
            ->orderBy('p.legacy_id')->orderBy('p.id')
            ->get(['p.id', 'p.nama', 'p.sub_proyek', 'p.klaster_id', 'p.nilai_investasi_rp', 'p.rencana_investasi_rp', 's.kode as status_kode', 's.nama as status_nama']);
        $dikeluarkan = ($cfg['kecualikan_indikasi_dikeluarkan'] ?? true)
            ? DB::table('evaluasi_psn')->whereNull('deleted_at')->where('indikasi_status', 'DIKELUARKAN')->whereIn('psn_id', $psn->pluck('id'))->pluck('psn_id')->flip()
            : collect();

        $hasil = collect();
        foreach ($psn as $p) {
            [$saran, $alasan] = match (true) {
                isset($dikeluarkan[$p->id]) => [false, 'Indikasi Dikeluarkan pada menu Evaluasi Status PSN'],
                ($cfg['kecualikan_selesai'] ?? true) && (string) $p->status_kode === $kodeSelesai => [false, 'Kumulatif selesai: konfirmasi kebutuhan status PSN'],
                default => [true, 'PSN aktif tahun sebelumnya'],
            };
            $hasil->put("psn:{$p->id}", ['sumber' => 'CARRY_OVER', 'psn_id' => $p->id, 'usulan_id' => null,
                'nama' => trim($p->nama.($p->sub_proyek ? ' – '.$p->sub_proyek : '')), 'klaster_id' => $p->klaster_id,
                'nilai_rp' => $p->nilai_investasi_rp ?? $p->rencana_investasi_rp, 'keterangan_status' => $p->status_nama,
                'saran_sistem' => $saran, 'alasan_sistem' => $alasan]);
        }

        $usulan = DB::table('usulan_rekomendasi as r')->join('usulan_psn as u', 'u.id', '=', 'r.usulan_id')
            ->where('r.status', 'FINAL')->where('r.rekomendasi', 'DIREKOMENDASIKAN')->whereNull('r.deleted_at')->whereNull('u.deleted_at')
            ->where('u.tahun_rkp', $tahun)->orderBy('u.nama')->orderBy('u.id')
            ->get(['u.id', 'u.nama', 'u.klaster_id', 'u.nilai_investasi_rp', 'u.psn_id', 'r.nomor_dokumen']);
        foreach ($usulan->unique('id') as $u) {
            if ($u->psn_id && $hasil->has("psn:{$u->psn_id}")) {
                continue; // sudah menjadi PSN dan masuk sebagai carry over
            }
            $hasil->put("usulan:{$u->id}", ['sumber' => 'USULAN_BARU', 'psn_id' => $u->psn_id, 'usulan_id' => $u->id,
                'nama' => $u->nama, 'klaster_id' => $u->klaster_id, 'nilai_rp' => $u->nilai_investasi_rp,
                'keterangan_status' => 'Direkomendasikan'.($u->nomor_dokumen ? " ({$u->nomor_dokumen})" : ''),
                'saran_sistem' => true, 'alasan_sistem' => 'Usulan baru berekomendasi final Direkomendasikan']);
        }

        return $hasil;
    }

    /**
     * Hitung ulang kandidat (hanya DRAFT). Centang yang sudah dikoreksi PMO tidak ditimpa.
     *
     * @return array{baru:int, diperbarui:int, keluar:int}
     */
    public function segarkan(RkpPemutakhiran $p): array
    {
        if ($p->isFinal()) {
            throw new RuntimeException('Daftar sudah FINAL; buka kembali sebelum memperbarui kandidat.');
        }
        $kandidat = $this->kandidat($p->tahun_rkp);
        $n = ['baru' => 0, 'diperbarui' => 0, 'keluar' => 0];

        DB::transaction(function () use ($p, $kandidat, &$n) {
            $ada = $p->item()->get()->keyBy('ref');
            foreach ($kandidat as $ref => $k) {
                $item = $ada->get($ref);
                if (! $item) {
                    $p->item()->create($k + ['ref' => $ref, 'dimasukkan' => $k['saran_sistem'], 'masih_kandidat' => true]);
                    $n['baru']++;

                    continue;
                }
                $item->fill($k + ['masih_kandidat' => true]);
                if (! $item->diubah_manual) {
                    $item->dimasukkan = $k['saran_sistem'];
                }
                if ($item->isDirty()) {
                    $item->save();
                    $n['diperbarui']++;
                }
            }
            // Bukan ->except(): Eloquent\Collection::except menyaring berdasarkan primary key, bukan kunci ref.
            foreach ($ada->reject(fn ($i) => $kandidat->has($i->ref)) as $item) {
                if (! $item->masih_kandidat && ($item->diubah_manual || ! $item->dimasukkan)) {
                    continue;
                }
                $item->masih_kandidat = false;
                if (! $item->diubah_manual) {
                    $item->dimasukkan = false;
                    $item->alasan_sistem = 'Tidak lagi memenuhi kriteria (PSN keluar/terhapus atau rekomendasi berubah)';
                }
                $item->save();
                $n['keluar']++;
            }
            $p->update(['kandidat_diperbarui_at' => now()]);
        });

        return $n;
    }

    public function ubahItem(RkpPemutakhiranItem $item, bool $dimasukkan, ?string $catatan): void
    {
        if ($item->pemutakhiran->isFinal()) {
            throw new RuntimeException('Daftar sudah FINAL; buka kembali sebelum mengoreksi.');
        }
        $item->fill(['dimasukkan' => $dimasukkan, 'catatan_pmo' => $catatan !== null ? trim($catatan) ?: null : $item->catatan_pmo]);
        $item->diubah_manual = $item->dimasukkan !== $item->saran_sistem || $item->catatan_pmo !== null;
        $item->save();
    }

    public function tetapkan(RkpPemutakhiran $p, ?string $dasarHukum): void
    {
        $p->update(['status' => 'FINAL', 'dasar_hukum' => $dasarHukum ?: $p->dasar_hukum, 'ditetapkan_oleh' => Auth::id(), 'ditetapkan_at' => now()]);
    }

    public function bukaKembali(RkpPemutakhiran $p): void
    {
        $p->update(['status' => 'DRAFT', 'ditetapkan_oleh' => null, 'ditetapkan_at' => null]);
    }

    /** Baris yang boleh dilihat pengguna (cakupan unit ditegakkan lewat global scope Psn/UsulanPsn). */
    public function baris(RkpPemutakhiran $p, array $f = []): Collection
    {
        $q = $p->item()->with('klaster:id,kode,nama');
        $u = Auth::user();
        if ($u instanceof User && $u->lihatTerbatas()) {
            $q->where(fn ($w) => $w->whereIn('psn_id', Psn::query()->select('id'))->orWhereIn('usulan_id', UsulanPsn::query()->select('id')));
        }
        if (! empty($f['sumber'])) {
            $q->where('sumber', $f['sumber']);
        }
        if (($f['tampil'] ?? null) === 'masuk') {
            $q->where('dimasukkan', true);
        } elseif (($f['tampil'] ?? null) === 'tidak') {
            $q->where('dimasukkan', false);
        } elseif (($f['tampil'] ?? null) === 'koreksi') {
            $q->where('diubah_manual', true);
        }
        if ($cari = trim((string) ($f['q'] ?? ''))) {
            $q->where('nama', 'like', '%'.$cari.'%');
        }

        // Urutan deterministik: sumber, lalu nama menaik.
        return $q->orderByRaw("sumber = 'USULAN_BARU'")->orderBy('nama')->orderBy('id')->get();
    }

    /** @return array{carry_over:int, usulan_baru:int, dikecualikan:int, total:int, koreksi:int, nilai_rp:float} */
    public function ringkasan(RkpPemutakhiran $p): array
    {
        $r = $p->item()->selectRaw("SUM(dimasukkan = 1 AND sumber = 'CARRY_OVER') co, SUM(dimasukkan = 1 AND sumber = 'USULAN_BARU') baru,
            SUM(dimasukkan = 0) kecuali, SUM(diubah_manual = 1) koreksi, SUM(CASE WHEN dimasukkan = 1 THEN nilai_rp ELSE 0 END) nilai")->first();

        return ['carry_over' => (int) $r->co, 'usulan_baru' => (int) $r->baru, 'dikecualikan' => (int) $r->kecuali,
            'total' => (int) $r->co + (int) $r->baru, 'koreksi' => (int) $r->koreksi, 'nilai_rp' => (float) $r->nilai];
    }
}
