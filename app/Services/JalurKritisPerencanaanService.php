<?php

namespace App\Services;

use App\Models\UsulanPsn;
use App\Models\UsulanTonggakKritis;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Jalur kritis tahap perencanaan (notulensi serah terima butir 10; docs/jalur-kritis-perencanaan.md).
 *
 * Tonggak kesiapan pra-konstruksi / pra-peluncuran per usulan. Status jadwal, prakiraan mulai, jalur penentu,
 * dan uji KU3 dihitung di sini (tidak disimpan). Aturan status usulan dipakai bersama oleh analisis rinci (PHP)
 * dan daftar usulan (SQL, sqlRingkas + sqlStatus) agar keduanya selalu sama.
 */
class JalurKritisPerencanaanService
{
    public const STATUS_SELESAI = ['SELESAI', 'NA'];

    public function cfg(?string $kunci = null): mixed
    {
        return config('psn_dashboard.jalur_kritis_perencanaan'.($kunci ? '.'.$kunci : ''));
    }

    public function jenis(UsulanPsn $u): string
    {
        return $u->is_infrastruktur ? 'FISIK' : 'NON_FISIK';
    }

    /** Katalog tonggak untuk jenis usulan: kode => label (sama dengan B3 Form Evaluasi Status PSN). */
    public function katalog(string $jenis): array
    {
        return config("psn_dashboard.evaluasi_status.milestone.{$jenis}", []);
    }

    /** Label tonggak (nama_lain untuk kode LAIN/LAIN_NF). */
    public function nama(UsulanTonggakKritis $t): string
    {
        $label = $this->katalog('FISIK')[$t->kode] ?? $this->katalog('NON_FISIK')[$t->kode] ?? $t->kode;

        return str_starts_with($t->kode, 'LAIN') && filled($t->nama_lain) ? $t->nama_lain : $label;
    }

    /** Baris templat bawaan menurut jenis usulan (urutan katalog). */
    public function templat(UsulanPsn $u): array
    {
        $jenis = $this->jenis($u);
        $templat = $this->cfg("templat.{$jenis}") ?? [];
        $baris = [];
        foreach (array_keys($this->katalog($jenis)) as $i => $kode) {
            if (! isset($templat[$kode])) {
                continue;
            }
            $baris[] = ['kode' => $kode, 'urutan' => $i + 1, 'is_kritis' => (bool) $templat[$kode]['kritis'],
                'sebelumnya' => $templat[$kode]['sebelumnya'] ?: null, 'status' => 'BELUM'];
        }

        return $baris;
    }

    /** Buat tonggak dari templat bila usulan belum punya. Mengembalikan jumlah tonggak dibuat. */
    public function susunTemplat(UsulanPsn $u): int
    {
        if ($u->tonggakKritis()->exists()) {
            return 0;
        }
        foreach ($this->templat($u) as $b) {
            $u->tonggakKritis()->create($b);
        }

        return count($this->templat($u));
    }

    /**
     * Analisis rinci jalur kritis satu usulan.
     *
     * @param  Collection<int, UsulanTonggakKritis>  $tonggak
     */
    public function analisis(Collection $tonggak, ?CarbonInterface $hari = null): array
    {
        $hari = CarbonImmutable::parse(($hari ?? now())->toDateString());
        $per = $tonggak->keyBy('kode');
        $batasDekat = $hari->addDays((int) $this->cfg('mendekati_hari'));

        // Status jadwal per tonggak.
        $status = $tonggak->mapWithKeys(fn ($t) => [$t->kode => $this->statusTonggak($t, $hari, $batasDekat)])->all();

        // Prakiraan selesai (maju): maks(target, hari ini bila terlambat, prakiraan pendahulu). Aman terhadap siklus.
        $memo = [];
        $prakiraan = function (string $kode, array $jejak = []) use (&$prakiraan, &$memo, $per, $hari): array {
            if (isset($memo[$kode])) {
                return $memo[$kode];
            }
            $t = $per[$kode] ?? null;
            if (! $t || in_array($kode, $jejak, true)) {
                return ['tgl' => null, 'tentu' => true];
            }
            $tgl = null;
            $tentu = true;
            if ($t->status === 'SELESAI') {
                return $memo[$kode] = ['tgl' => $t->realisasi_tanggal ? CarbonImmutable::parse($t->realisasi_tanggal) : null, 'tentu' => true];
            }
            if ($t->status !== 'NA') {
                if ($t->target_tanggal) {
                    $tgl = CarbonImmutable::parse($t->target_tanggal);
                    $tgl->lt($hari) && $tgl = $hari;
                } else {
                    $tentu = false;
                }
            }
            foreach ($t->sebelumnya ?? [] as $p) {
                $pp = $prakiraan($p, [...$jejak, $kode]);
                $tentu = $tentu && $pp['tentu'];
                if ($pp['tgl'] && (! $tgl || $pp['tgl']->gt($tgl))) {
                    $tgl = $pp['tgl'];
                }
            }

            return $memo[$kode] = ['tgl' => $tgl, 'tentu' => $tentu];
        };
        foreach ($per->keys() as $k) {
            $prakiraan($k);
        }

        // Tonggak mulai konstruksi / pelaksanaan.
        $kodeMulai = array_values($this->cfg('kode_mulai'));
        $mulai = $tonggak->first(fn ($t) => in_array($t->kode, $kodeMulai, true) && $t->status !== 'NA');
        $targetMulai = $mulai ? ($mulai->realisasi_tanggal ?? $mulai->target_tanggal) : null;
        $prakiraanMulai = $mulai ? $memo[$mulai->kode] : ['tgl' => null, 'tentu' => false];

        // Jalur penentu: telusuri mundur dari tonggak mulai lewat pendahulu berprakiraan terakhir.
        $penentu = [];
        $kini = $mulai?->kode;
        while ($kini && ! in_array($kini, $penentu, true)) {
            $penentu[] = $kini;
            $lanjut = collect($per[$kini]->sebelumnya ?? [])->filter(fn ($p) => isset($per[$p]) && ($per[$p]->status !== 'NA'))
                ->sortByDesc(fn ($p) => $memo[$p]['tgl']?->getTimestamp() ?? -1)->first();
            $kini = $lanjut;
        }

        // Ketidakkonsistenan urutan: target lebih awal daripada target pendahulu.
        $peringatan = [];
        foreach ($tonggak as $t) {
            foreach ($t->sebelumnya ?? [] as $p) {
                if (! isset($per[$p])) {
                    $peringatan[] = "{$t->kode}: pendahulu {$p} tidak ada dalam daftar tonggak.";
                } elseif ($t->target_tanggal && $per[$p]->target_tanggal && $per[$p]->status !== 'NA'
                    && $t->status !== 'NA' && $t->target_tanggal->lt($per[$p]->target_tanggal)) {
                    $peringatan[] = "Target {$this->nama($t)} ({$t->target_tanggal->translatedFormat('j M Y')}) lebih awal daripada pendahulunya {$this->nama($per[$p])} ({$per[$p]->target_tanggal->translatedFormat('j M Y')}).";
                }
            }
        }
        $batas = (int) $this->cfg('batas_mulai_tahun');
        if ($mulai && $prakiraanMulai['tgl'] && $prakiraanMulai['tgl']->year > $batas && ! ($targetMulai && $targetMulai->year > $batas)) {
            $peringatan[] = "Prakiraan mulai {$prakiraanMulai['tgl']->translatedFormat('j M Y')} melewati batas KU3 (tahun {$batas}) karena keterlambatan tonggak pendahulu.";
        }

        $kritis = $tonggak->filter(fn ($t) => $t->is_kritis && $t->status !== 'NA');
        $sisa = $kritis->filter(fn ($t) => $t->status !== 'SELESAI');
        $ringkas = [
            'n' => $tonggak->count(),
            'sisa' => $sisa->count(),
            'telat' => $sisa->filter(fn ($t) => $t->target_tanggal && $t->target_tanggal->lt($hari))->count(),
            'mulai' => $targetMulai,
        ];

        return [
            'status' => $status,
            'prakiraan' => collect($memo)->map(fn ($p) => $p['tgl'])->all(),
            'penentu' => $penentu,
            'peringatan' => $peringatan,
            'kritis' => $kritis->count(),
            'kritis_selesai' => $kritis->count() - $sisa->count(),
            'kesiapan_persen' => $kritis->count() ? round(($kritis->count() - $sisa->count()) / $kritis->count() * 100, 1) : null,
            'terlambat' => $ringkas['telat'],
            'mendekati' => $sisa->filter(fn ($t) => ($status[$t->kode] ?? null) === 'JKP_MENDEKATI')->count(),
            'tonggak_mulai' => $mulai,
            'target_mulai' => $targetMulai,
            'prakiraan_mulai' => $prakiraanMulai['tgl'],
            'prakiraan_tentu' => $prakiraanMulai['tentu'],
            'lolos_ku3' => $targetMulai ? $targetMulai->year <= $batas && (! $prakiraanMulai['tgl'] || $prakiraanMulai['tgl']->year <= $batas) : null,
            'berikut' => $sisa->sortBy(fn ($t) => $t->target_tanggal?->getTimestamp() ?? PHP_INT_MAX)->take(3)->values(),
            'status_usulan' => $this->statusUsulan($ringkas),
        ];
    }

    /** Status jadwal satu tonggak (kode config status_tonggak). */
    public function statusTonggak(UsulanTonggakKritis $t, CarbonInterface $hari, CarbonInterface $batasDekat): string
    {
        return match (true) {
            $t->status === 'NA' => 'JKP_NA',
            $t->status === 'SELESAI' => 'JKP_SELESAI',
            ! $t->target_tanggal => 'JKP_TANPA',
            $t->target_tanggal->lt($hari) => 'JKP_TERLAMBAT',
            $t->target_tanggal->lte($batasDekat) => 'JKP_MENDEKATI',
            default => 'JKP_SESUAI',
        };
    }

    /**
     * Status usulan dari ringkasan {n, sisa, telat, mulai}. Padanan PHP dari sqlStatus().
     */
    public function statusUsulan(array $r): string
    {
        $batas = (int) $this->cfg('batas_mulai_tahun');

        return match (true) {
            ! $r['n'] => 'JKP_KOSONG',
            $r['sisa'] === 0 => 'JKP_SIAP',
            $r['telat'] > 0 => 'JKP_TERLAMBAT',
            ! $r['mulai'] || CarbonImmutable::parse($r['mulai'])->year > $batas => 'JKP_BERISIKO',
            default => 'JKP_SESUAI',
        };
    }

    /** Subkueri ringkasan per usulan (n, sisa, telat, mulai) untuk di-join sebagai alias "jk". */
    public function sqlRingkas(?CarbonInterface $hari = null): Builder
    {
        $mulai = collect($this->cfg('kode_mulai'))->values()->map(fn ($k) => DB::getPdo()->quote($k))->implode(',');
        $hari = ($hari ?? now())->toDateString();

        return DB::table('usulan_tonggak_kritis')->groupBy('usulan_id')
            ->selectRaw("usulan_id, COUNT(*) AS n,
                SUM(is_kritis = 1 AND status NOT IN ('SELESAI','NA')) AS sisa,
                SUM(is_kritis = 1 AND status NOT IN ('SELESAI','NA') AND target_tanggal < ?) AS telat,
                MAX(CASE WHEN kode IN ({$mulai}) AND status <> 'NA' THEN COALESCE(realisasi_tanggal, target_tanggal) END) AS mulai", [$hari]);
    }

    /** Ekspresi SQL status usulan atas alias "jk" (lihat statusUsulan). */
    public function sqlStatus(): string
    {
        $batas = (int) $this->cfg('batas_mulai_tahun');

        return "(CASE WHEN jk.n IS NULL THEN 'JKP_KOSONG' WHEN jk.sisa = 0 THEN 'JKP_SIAP' WHEN jk.telat > 0 THEN 'JKP_TERLAMBAT'
            WHEN jk.mulai IS NULL OR YEAR(jk.mulai) > {$batas} THEN 'JKP_BERISIKO' ELSE 'JKP_SESUAI' END)";
    }

    /**
     * Isian awal B3 Form Evaluasi Status PSN dari jalur kritis perencanaan usulan yang menjadi PSN ini.
     *
     * @return Collection<string, object> kode => {status, tanggal, keterangan, nama_lain}
     */
    public function bekalEvaluasi(int $psnId): Collection
    {
        $usulanId = UsulanPsn::withoutGlobalScopes()->where('psn_id', $psnId)->whereNull('deleted_at')->orderByDesc('id')->value('id');
        if (! $usulanId) {
            return collect();
        }

        return UsulanTonggakKritis::where('usulan_id', $usulanId)->orderBy('urutan')->get()->mapWithKeys(fn ($t) => [$t->kode => (object) [
            'status' => $t->status,
            'tanggal' => $t->status === 'SELESAI' ? ($t->realisasi_tanggal ?? $t->target_tanggal) : $t->target_tanggal,
            'keterangan' => trim(collect([$t->pic ? "PIC {$t->pic}" : null, $t->keterangan])->filter()->implode('; ')) ?: null,
            'nama_lain' => $t->nama_lain,
        ]]);
    }
}
