<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\UsulanPsn;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Jembatan jalur kritis usulan (SIF: kesiapan.jalur_kritis[]) ke critical path PSN di dashboard
 * (docs/critical-path-dashboard.md §2a). Untuk usulan yang sudah ditetapkan menjadi PSN (usulan_psn.psn_id),
 * setiap kegiatan bertanda kritis menjadi baris kegiatan is_critical_path=1, sumber_cp='SIF':
 *   - legacy_ref "sif:{usulan_id}:{kode}" (kunci upsert; kode panjang diringkas md5),
 *   - jadwal_mulai/akhir dari periode ("Q1 2026", "S2 2026", "2026-03", "Maret 2026", "2026") + durasi (bulan),
 *   - kegiatan_jadwal: bulan rencana dari jadwal, bulan realisasi dari cp_sif_realisasi (dicatat di Detail PSN > KP/RO).
 * Kegiatan SIF yang tidak lagi ada/kritis di versi terbaru dihapus lunak. Idempoten; dijalankan ulang setelah impor
 * usulan dan setelah impor ulang PEKS3 (yang mengosongkan tabel kegiatan).
 */
class CriticalPathSifService
{
    protected const BULAN = ['jan' => 1, 'feb' => 2, 'peb' => 2, 'mar' => 3, 'apr' => 4, 'mei' => 5, 'may' => 5, 'jun' => 6, 'jul' => 7,
        'agu' => 8, 'agt' => 8, 'ags' => 8, 'aug' => 8, 'sep' => 9, 'okt' => 10, 'oct' => 10, 'nov' => 11, 'nop' => 11, 'des' => 12, 'dec' => 12];

    protected const ROMAWI = ['i' => 1, 'ii' => 2, 'iii' => 3, 'iv' => 4];

    public function aktif(): bool
    {
        return (bool) config('psn_dashboard.psi.sif.cp_dari_sif', true);
    }

    /** @return array{usulan:int, dibuat:int, diperbarui:int, dihapus:int} */
    public function terapkanSemua(): array
    {
        $total = ['usulan' => 0, 'dibuat' => 0, 'diperbarui' => 0, 'dihapus' => 0];
        if (! $this->aktif()) {
            return $total;
        }
        $ids = UsulanPsn::withoutGlobalScopes()->whereNotNull('psn_id')->whereHas('psi')->orderBy('id')->pluck('id');
        // Juga usulan yang psn_id-nya dicabut: butir SIF lamanya perlu dihapus.
        $lama = DB::table('kegiatan')->where('sumber_cp', 'SIF')->whereNull('deleted_at')->pluck('legacy_ref')
            ->map(fn ($r) => (int) explode(':', $r)[1])->unique();
        foreach ($ids->merge($lama)->unique()->sort()->values() as $id) {
            $usulan = UsulanPsn::withoutGlobalScopes()->withTrashed()->find($id);
            $h = $usulan ? $this->terapkan($usulan) : $this->hapusSisa((int) $id, []);
            $total['usulan']++;
            foreach (['dibuat', 'diperbarui', 'dihapus'] as $k) {
                $total[$k] += $h[$k];
            }
        }

        return $total;
    }

    /** @return array{dibuat:int, diperbarui:int, dihapus:int} */
    public function terapkan(UsulanPsn $usulan): array
    {
        $hasil = ['dibuat' => 0, 'diperbarui' => 0, 'dihapus' => 0];
        $psnAda = $usulan->psn_id && ! $usulan->trashed() && DB::table('psn')->where('id', $usulan->psn_id)->whereNull('deleted_at')->exists();
        if (! $this->aktif() || ! $psnAda || ! $usulan->psi()->exists()) {
            return $this->hapusSisa($usulan->id, []);
        }

        $jk = DB::table('usulan_jalur_kritis')->where('usulan_id', $usulan->id)->where('is_jalur_kritis', true)->orderBy('urutan')->get();
        $realisasi = DB::table('cp_sif_realisasi')->where('usulan_id', $usulan->id)->get()->groupBy('kode');
        $ref = [];

        DB::transaction(function () use ($usulan, $jk, $realisasi, &$ref, &$hasil) {
            foreach ($jk as $j) {
                $legacyRef = $this->ref($usulan->id, $j->kode);
                $ref[] = $legacyRef;
                [$mulai, $akhir] = $this->rentang($j->target_selesai, $j->durasi_bulan !== null ? (float) $j->durasi_bulan : null);
                $kolom = [
                    'psn_id' => $usulan->psn_id, 'parent_id' => null, 'nama' => $j->kegiatan,
                    'is_critical_path' => true, 'sumber_cp' => 'SIF',
                    'keterangan' => Str::limit(trim(implode("\n", array_filter([
                        $j->strategi ? "Strategi: {$j->strategi}" : null,
                        $j->target_selesai ? "Periode SIF: {$j->target_selesai}".($j->durasi_bulan !== null ? ', durasi '.rtrim(rtrim((string) $j->durasi_bulan, '0'), '.').' bulan' : '') : null,
                    ]))), 5000, '') ?: null,
                    'jadwal_mulai' => $mulai?->toDateString(), 'jadwal_akhir' => $akhir?->endOfMonth()->toDateString(),
                    'deleted_at' => null, 'deleted_by' => null, 'updated_at' => now(),
                ];
                $id = DB::table('kegiatan')->where('legacy_ref', $legacyRef)->value('id');
                if ($id) {
                    DB::table('kegiatan')->where('id', $id)->update($kolom);
                    $hasil['diperbarui']++;
                } else {
                    $id = DB::table('kegiatan')->insertGetId($kolom + ['legacy_ref' => $legacyRef, 'created_at' => now()]);
                    $hasil['dibuat']++;
                }
                $this->tulisJadwal((int) $id, $mulai, $akhir, $realisasi[$j->kode] ?? collect());
            }
        });

        return array_merge($hasil, ['dihapus' => $this->hapusSisa($usulan->id, $ref)['dihapus']]);
    }

    /**
     * Catat ulang bulan realisasi satu butir CP asal SIF (pengganti tanda realisasi PEKS3, yang tidak memuat butir ini).
     *
     * @param  list<string>  $bulan  "YYYY-MM"
     */
    public function simpanRealisasi(int $kegiatanId, array $bulan): void
    {
        $k = DB::table('kegiatan')->where('id', $kegiatanId)->where('sumber_cp', 'SIF')->whereNull('deleted_at')->first();
        abort_unless($k, 404);
        [, $usulanId, $kode] = $this->uraiRef($k->legacy_ref);
        $kode = DB::table('usulan_jalur_kritis')->where('usulan_id', $usulanId)->get(['kode'])
            ->first(fn ($j) => $this->ref($usulanId, $j->kode) === $k->legacy_ref)?->kode ?? $kode;
        $baru = collect($bulan)->filter(fn ($b) => preg_match('/^(\d{4})-(0[1-9]|1[0-2])$/', $b))->unique()->sort()->values();
        $lama = DB::table('cp_sif_realisasi')->where('usulan_id', $usulanId)->where('kode', $kode)->orderBy('tahun')->orderBy('bulan')->get()
            ->map(fn ($r) => sprintf('%04d-%02d', $r->tahun, $r->bulan))->values();

        DB::transaction(function () use ($usulanId, $kode, $baru, $k) {
            DB::table('cp_sif_realisasi')->where('usulan_id', $usulanId)->where('kode', $kode)->delete();
            DB::table('cp_sif_realisasi')->insert($baru->map(fn ($b) => ['usulan_id' => $usulanId, 'kode' => $kode,
                'tahun' => (int) substr($b, 0, 4), 'bulan' => (int) substr($b, 5, 2), 'created_by' => Auth::id(), 'updated_by' => Auth::id(),
                'created_at' => now(), 'updated_at' => now()])->all());
            $this->tulisJadwal($k->id, $k->jadwal_mulai ? CarbonImmutable::parse($k->jadwal_mulai) : null,
                $k->jadwal_akhir ? CarbonImmutable::parse($k->jadwal_akhir)->startOfMonth() : null,
                DB::table('cp_sif_realisasi')->where('usulan_id', $usulanId)->where('kode', $kode)->get());
        });

        AuditLog::create(['user_id' => Auth::id(), 'user_label' => Auth::user()?->username ?? 'sistem', 'tabel' => 'kegiatan', 'record_id' => $k->id,
            'aksi' => 'UPDATE', 'nilai_lama' => ['realisasi_bulan' => $lama->all()], 'nilai_baru' => ['realisasi_bulan' => $baru->all(), 'sumber_cp' => 'SIF'],
            'sumber' => 'WEB', 'ip_address' => request()?->ip()]);
    }

    /**
     * Rentang bulan dari periode SIF + durasi. Rentang eksplisit ("2027-2029", "Jul-Ags 2025") dipakai apa adanya.
     * Selain itu durasi (bulan) bila ada menentukan panjang; tanpa durasi dipakai panjang periode
     * (triwulan 3, semester 6, tahun 12, bulan 1). Periode tak terbaca -> [null, null] (status CP "Tanpa data").
     *
     * @return array{0:?CarbonImmutable, 1:?CarbonImmutable} awal bulan pertama & awal bulan terakhir
     */
    public function rentang(?string $periode, ?float $durasi): array
    {
        $p = Str::lower(trim((string) $periode));
        if ($p === '' || ! preg_match('/(19|20)\d{2}/', $p, $t)) {
            return [null, null];
        }
        // Rentang tahun "2027-2029" / "2027 s.d. 2029": Jan tahun awal s.d. Des tahun akhir.
        if (preg_match('/^((?:19|20)\d{2})\s*(?:[-\x{2013}\x{2014}\/]|s\.?\s*d\.?|sampai)\s*((?:19|20)\d{2})$/u', $p, $m) && $m[2] >= $m[1]) {
            return [CarbonImmutable::create((int) $m[1], 1, 1), CarbonImmutable::create(min((int) $m[2], (int) $m[1] + 20), 12, 1)];
        }
        $tahun = (int) $t[0];
        $sisa = trim(str_replace($t[0], ' ', $p));
        // Rentang bulan "Jul-Ags 2025": bulan awal s.d. bulan akhir (melewati tahun bila akhir < awal).
        $bln = '(jan|feb|peb|mar|apr|mei|may|jun|jul|agu|agt|ags|aug|sep|okt|oct|nov|nop|des|dec)[a-z]*';
        if (preg_match("/^{$bln}\s*(?:[-\x{2013}\x{2014}\/]|s\.?\s*d\.?|sampai)\s*{$bln}$/u", $sisa, $m)) {
            $a = CarbonImmutable::create($tahun, self::BULAN[$m[1]], 1);
            $z = CarbonImmutable::create($tahun, self::BULAN[$m[2]], 1);

            return [$a, $z < $a ? $z->addYear() : $z];
        }
        [$bulan, $panjang] = match (true) {
            (bool) preg_match('/^(\d{4})[-\/.](\d{1,2})$/', $p, $m) => [(int) $m[2], 1],
            (bool) preg_match('/^(\d{1,2})[-\/.](\d{4})$/', $p, $m) => [(int) $m[1], 1],
            (bool) preg_match('/\b(?:q|tw|triwulan|kuartal|quarter)\s*[-.]?\s*([1-4]|iv|iii|ii|i)\b/', $sisa, $m) => [((self::ROMAWI[$m[1]] ?? (int) $m[1]) - 1) * 3 + 1, 3],
            (bool) preg_match('/\b(?:s|sem|semester|h)\s*[-.]?\s*([12]|ii|i)\b/', $sisa, $m) => [((self::ROMAWI[$m[1]] ?? (int) $m[1]) - 1) * 6 + 1, 6],
            (bool) preg_match('/\b(jan|feb|peb|mar|apr|mei|may|jun|jul|agu|agt|ags|aug|sep|okt|oct|nov|nop|des|dec)[a-z]*\b/', $sisa, $m) => [self::BULAN[$m[1]], 1],
            $sisa === '' || (bool) preg_match('/^(tahun|th\.?|ta)?$/', trim($sisa)) => [1, 12],
            default => [null, null],
        };
        if (! $bulan || $bulan < 1 || $bulan > 12) {
            return [null, null];
        }
        $n = $durasi !== null && $durasi > 0 ? (int) ceil(min($durasi, 240)) : $panjang;
        $mulai = CarbonImmutable::create($tahun, $bulan, 1);

        return [$mulai, $mulai->addMonthsNoOverflow($n - 1)];
    }

    protected function tulisJadwal(int $kegiatanId, ?CarbonImmutable $mulai, ?CarbonImmutable $akhir, $realisasi): void
    {
        DB::table('kegiatan_jadwal')->where('kegiatan_id', $kegiatanId)->delete();
        $baris = [];
        for ($b = $mulai; $mulai && $akhir && $b <= $akhir; $b = $b->addMonth()) {
            $baris[$b->format('Y-m')] = ['tahun' => $b->year, 'bulan' => $b->month, 'is_rencana' => true, 'is_realisasi' => false];
        }
        foreach ($realisasi as $r) {
            $kunci = sprintf('%04d-%02d', $r->tahun, $r->bulan);
            $baris[$kunci] = ['tahun' => (int) $r->tahun, 'bulan' => (int) $r->bulan, 'is_rencana' => $baris[$kunci]['is_rencana'] ?? false, 'is_realisasi' => true];
        }
        ksort($baris);
        DB::table('kegiatan_jadwal')->insert(array_map(fn ($r) => $r + ['kegiatan_id' => $kegiatanId, 'created_at' => now(), 'updated_at' => now()], array_values($baris)));
    }

    /** @return array{dibuat:int, diperbarui:int, dihapus:int} */
    protected function hapusSisa(int $usulanId, array $pertahankan): array
    {
        $n = DB::table('kegiatan')->where('sumber_cp', 'SIF')->whereNull('deleted_at')->where('legacy_ref', 'like', "sif:{$usulanId}:%")
            ->whereNotIn('legacy_ref', $pertahankan ?: [''])->update(['deleted_at' => now(), 'deleted_by' => Auth::id()]);

        return ['dibuat' => 0, 'diperbarui' => 0, 'dihapus' => $n];
    }

    public function ref(int $usulanId, string $kode): string
    {
        $r = "sif:{$usulanId}:{$kode}";

        return strlen($r) <= 40 ? $r : "sif:{$usulanId}:".substr(md5($kode), 0, 12);
    }

    /** @return array{0:string, 1:int, 2:string} */
    protected function uraiRef(string $ref): array
    {
        $p = explode(':', $ref, 3);

        return [$p[0], (int) ($p[1] ?? 0), $p[2] ?? ''];
    }
}
