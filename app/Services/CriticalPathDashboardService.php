<?php

namespace App\Services;

use App\Models\PeriodeCutoff;
use App\Support\Dashboard\FilterGlobal;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Dashboard > Critical Path (notulensi serah terima butir 8; docs/critical-path-dashboard.md).
 * Status per cut-off dari snapshot_critical_path; isu penghambat dari register isu terkini (seperti panel Hambatan).
 * Cakupan akses & filter global mengikuti DashboardService::baris (PSN aktif pada cut-off).
 */
class CriticalPathDashboardService
{
    /** Urutan keparahan untuk pengurutan (kecil = lebih parah). */
    public const URUTAN = ['CP_TERLAMBAT' => 0, 'CP_BERISIKO' => 1, 'CP_TANPA' => 2, 'CP_BELUM' => 3, 'CP_SESUAI' => 4, 'CP_SELESAI' => 5];

    public function __construct(protected DashboardService $dashboard) {}

    public function ringkasan(PeriodeCutoff $c, FilterGlobal $f): array
    {
        return $this->dashboard->cacheIkhtisar('critical-path.v1', $c, $f, function () use ($c, $f) {
            $cfg = config('psn_dashboard.critical_path');
            $aktif = $this->dashboard->baris($c, $f)->where('is_aktif', true);
            $cp = $this->baris($c, $aktif->pluck('psn_id')->all());
            $isu = $this->isu($cp->pluck('kegiatan_id')->all());
            $isuPer = $isu->countBy('kegiatan_id');
            $cp = $cp->map(fn ($r) => $r + ['isu' => (int) ($isuPer[$r['kegiatan_id']] ?? 0)]);
            $bermasalah = fn ($r) => in_array($r['status'], ['CP_TERLAMBAT', 'CP_BERISIKO'], true);

            return [
                'dibangun' => DB::table('snapshot_critical_path')->where('periode_cutoff_id', $c->id)->exists(),
                'kartu' => [
                    'total' => $cp->count(),
                    'psn' => $cp->pluck('psn_id')->unique()->count(),
                    'psn_aktif' => $aktif->count(),
                    'psn_terlambat' => $cp->where('status', 'CP_TERLAMBAT')->pluck('psn_id')->unique()->count(),
                    'jadwal' => $cp->where('sumber', 'JADWAL')->count(),
                    'isu' => $isu->count(),
                    'status' => collect($cfg['status'])->map(fn ($l, $k) => ['kode' => $k, 'label' => $l, 'jumlah' => $cp->where('status', $k)->count()])->values()->all(),
                ],
                'daftar' => $cp->filter($bermasalah)
                    ->sort(fn ($a, $b) => [self::URUTAN[$a['status']], $a['deviasi_bulan'] ?? 0, $a['deviasi_pp'] ?? 0, $a['psn'], $a['kegiatan']]
                        <=> [self::URUTAN[$b['status']], $b['deviasi_bulan'] ?? 0, $b['deviasi_pp'] ?? 0, $b['psn'], $b['kegiatan']])
                    ->take($cfg['daftar_top_n'])->values()->all(),
                'psn' => $cp->groupBy('psn_id')->map(fn ($g) => [
                    'psn_id' => $g->first()['psn_id'], 'nama' => $g->first()['psn'], 'total' => $g->count(),
                    'terlambat' => $g->where('status', 'CP_TERLAMBAT')->count(), 'berisiko' => $g->where('status', 'CP_BERISIKO')->count(),
                    'selesai' => $g->where('status', 'CP_SELESAI')->count(), 'isu' => $g->sum('isu'),
                ])->filter(fn ($p) => $p['terlambat'] + $p['berisiko'] > 0)
                    ->sort(fn ($a, $b) => [$b['terlambat'], $b['berisiko'], $a['nama']] <=> [$a['terlambat'], $a['berisiko'], $b['nama']])
                    ->take($cfg['psn_top_n'])->values()->all(),
                'klaster' => $cp->groupBy('klaster')->map(fn ($g, $nama) => ['label' => $nama ?: 'Tanpa klaster', 'jumlah' => $g->count()]
                    + collect($cfg['status'])->mapWithKeys(fn ($l, $k) => [$k => $g->where('status', $k)->count()])->all())
                    ->sort(fn ($a, $b) => [$b['jumlah'], $a['label']] <=> [$a['jumlah'], $b['label']])
                    ->take($cfg['klaster_top_n'])->values()->all(),
                'isu' => $isu->take($cfg['isu_top_n'])->values()->all(),
            ];
        });
    }

    /** Baris snapshot_critical_path PSN terpilih beserta nama kegiatan, induk KP/RO, PSN, dan klaster. */
    protected function baris(PeriodeCutoff $c, array $psnIds): Collection
    {
        return DB::table('snapshot_critical_path as s')
            ->join('kegiatan as k', 'k.id', '=', 's.kegiatan_id')
            ->leftJoin('kegiatan as i', 'i.id', '=', 's.induk_kegiatan_id')
            ->join('psn as p', 'p.id', '=', 's.psn_id')
            ->leftJoin('ref_klaster as kl', 'kl.id', '=', 'p.klaster_id')
            ->where('s.periode_cutoff_id', $c->id)->whereIn('s.psn_id', $psnIds)
            ->orderBy('s.id')
            ->get(['s.*', 'k.nama as kegiatan', 'i.nama as induk', 'p.nama as psn', 'kl.nama as klaster'])
            ->map(fn ($r) => [
                'kegiatan_id' => (int) $r->kegiatan_id, 'kegiatan' => (string) $r->kegiatan, 'induk' => $r->induk,
                'psn_id' => (int) $r->psn_id, 'psn' => (string) $r->psn, 'klaster' => $r->klaster,
                'sumber' => $r->sumber, 'status' => $r->status,
                'jadwal_mulai' => $r->jadwal_mulai, 'jadwal_akhir' => $r->jadwal_akhir,
                'bulan_total' => $r->bulan_total === null ? null : (int) $r->bulan_total,
                'bulan_rencana' => $r->bulan_rencana === null ? null : (int) $r->bulan_rencana,
                'bulan_realisasi' => $r->bulan_realisasi === null ? null : (int) $r->bulan_realisasi,
                'deviasi_bulan' => $r->deviasi_bulan === null ? null : (int) $r->deviasi_bulan,
                'target_persen' => $r->target_persen === null ? null : (float) $r->target_persen,
                'realisasi_persen' => $r->realisasi_persen === null ? null : (float) $r->realisasi_persen,
                'deviasi_pp' => $r->deviasi_pp === null ? null : (float) $r->deviasi_pp,
            ]);
    }

    /** Isu belum selesai pada butir critical path: lewat tenggat dulu, lalu tenggat terdekat. */
    protected function isu(array $kegiatanIds): Collection
    {
        $hari = now()->toDateString();

        return DB::table('isu as i')->join('kegiatan as k', 'k.id', '=', 'i.kegiatan_id')->join('psn as p', 'p.id', '=', 'i.psn_id')
            ->whereIn('i.kegiatan_id', $kegiatanIds)->whereNull('i.deleted_at')->where('i.status', '<>', 'SELESAI')
            ->orderByRaw('i.tenggat IS NULL')->orderBy('i.tenggat')->orderBy('i.id')
            ->get(['i.id', 'i.kegiatan_id', 'i.psn_id', 'i.uraian', 'i.kebutuhan_dukungan', 'i.pic_nama', 'i.tenggat', 'i.status', 'k.nama as kegiatan', 'p.nama as psn'])
            ->map(fn ($i) => [
                'id' => (int) $i->id, 'kegiatan_id' => (int) $i->kegiatan_id, 'psn_id' => (int) $i->psn_id, 'psn' => $i->psn, 'kegiatan' => $i->kegiatan,
                'uraian' => $i->uraian, 'dukungan' => $i->kebutuhan_dukungan, 'pic' => $i->pic_nama, 'tenggat' => $i->tenggat, 'status' => $i->status,
                'lewat' => $i->tenggat !== null && $i->tenggat < $hari,
            ])
            ->sortBy(fn ($i) => $i['lewat'] ? 0 : 1)->values();
    }
}
