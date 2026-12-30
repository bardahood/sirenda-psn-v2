<?php

namespace App\Support\Dashboard;

use App\Enums\StatusProgres;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * Status butir critical path per cut-off (docs/critical-path-dashboard.md §3). Logika murni, tanpa akses basis data.
 *
 * Jadwal bulanan (prioritas): P = bulan terjadwal s.d. cut-off, R = bulan terealisasi s.d. cut-off, T = seluruh bulan
 * terjadwal; deviasi = |R| - |P|.
 *   Selesai  : T > 0 dan |R| >= |T|
 *   Belum    : |P| = 0 (jadwal belum dimulai)
 *   Terlambat: deviasi <= -terlambat_bulan, atau bulan akhir jadwal sudah lewat dan |R| < |T|
 *   Berisiko : deviasi <= -berisiko_bulan
 *   Sesuai   : selain itu
 * Tanpa jadwal: status progres snapshot_kegiatan (On Track -> Sesuai, realisasi >= 100% -> Selesai); tanpa keduanya -> Tanpa data.
 */
class StatusCriticalPath
{
    public function __construct(protected array $cfg) {}

    public static function dariConfig(): self
    {
        return new self(config('psn_dashboard.critical_path'));
    }

    /**
     * @param  Collection<int, object{tahun:int, bulan:int, is_rencana:bool|int, is_realisasi:bool|int}>  $bulan
     * @return array{bulan_total:int, bulan_rencana:int, bulan_realisasi:int, deviasi_bulan:int, status:string}|null
     */
    public function dariJadwal(Collection $bulan, ?string $mulai, ?string $akhir, CarbonInterface $cutoff): ?array
    {
        $idx = fn (int $th, int $bl) => $th * 12 + $bl - 1;
        $batas = $idx($cutoff->year, $cutoff->month);
        $rencana = $bulan->filter(fn ($b) => (bool) $b->is_rencana)->map(fn ($b) => $idx((int) $b->tahun, (int) $b->bulan))->unique();
        // Tanpa tanda rencana: seluruh bulan dalam rentang mulai-akhir dianggap terjadwal.
        if ($rencana->isEmpty() && $mulai && $akhir) {
            [$a, $z] = [$idx((int) substr($mulai, 0, 4), (int) substr($mulai, 5, 2)), $idx((int) substr($akhir, 0, 4), (int) substr($akhir, 5, 2))];
            $rencana = $z >= $a ? collect(range($a, $z)) : collect();
        }
        if ($rencana->isEmpty()) {
            return null;
        }
        $realisasi = $bulan->filter(fn ($b) => (bool) $b->is_realisasi)->map(fn ($b) => $idx((int) $b->tahun, (int) $b->bulan))->unique()
            ->filter(fn ($i) => $i <= $batas);
        $akhirIdx = $akhir ? $idx((int) substr($akhir, 0, 4), (int) substr($akhir, 5, 2)) : $rencana->max();
        $p = $rencana->filter(fn ($i) => $i <= $batas)->count();
        $r = $realisasi->count();
        $t = $rencana->count();
        $dev = $r - $p;

        $status = match (true) {
            $r >= $t => 'CP_SELESAI',
            $p === 0 => 'CP_BELUM',
            $dev <= -$this->cfg['terlambat_bulan'] || $akhirIdx < $batas => 'CP_TERLAMBAT',
            $dev <= -$this->cfg['berisiko_bulan'] => 'CP_BERISIKO',
            default => 'CP_SESUAI',
        };

        return ['bulan_total' => $t, 'bulan_rencana' => $p, 'bulan_realisasi' => $r, 'deviasi_bulan' => $dev, 'status' => $status];
    }

    /** Status dari progres snapshot_kegiatan (null bila KP/RO tidak punya baris snapshot). */
    public function dariProgres(?string $statusProgres, ?float $realisasiPersen): string
    {
        return match (true) {
            $statusProgres === null => 'CP_TANPA',
            $realisasiPersen !== null && $realisasiPersen >= 100 => 'CP_SELESAI',
            $statusProgres === StatusProgres::OnTrack->value => 'CP_SESUAI',
            $statusProgres === StatusProgres::Berisiko->value => 'CP_BERISIKO',
            $statusProgres === StatusProgres::Terlambat->value => 'CP_TERLAMBAT',
            default => 'CP_TANPA',
        };
    }
}
