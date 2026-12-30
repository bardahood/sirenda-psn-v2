<?php

namespace App\Services;

use App\Models\GapAnalisis;
use App\Models\PeriodeCutoff;
use App\Models\Psn;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Gap Analisis & Capaian Trisula per PSN (docs/gap-analisis.md).
 *  - RO: Σ realisasi ÷ Σ target volume output (snapshot_kegiatan) atas RO berpasangan (target > 0 dan realisasi terisi).
 *  - Anggaran: realisasi ÷ rencana anggaran s.d. cut-off (snapshot_psn).
 *  - Trisula: rata-rata rasio realisasi ÷ target tahunan indikator per kolom (CAPEX/OPEX APBN & non-APBN, kemiskinan
 *    domestik/asing, SDM). Kolom tanpa pasangan target positif dan realisasi tidak dihitung.
 * Rasio tidak dibatasi 100% agar capaian melampaui target terlihat.
 */
class GapAnalisisService
{
    protected array $cfg;

    public function __construct(protected ManfaatDampakService $manfaat)
    {
        $this->cfg = config('psn_dashboard.gap_analisis');
    }

    /** @return Collection<int, PeriodeCutoff> cut-off terbit, terbaru dulu */
    public function daftarCutoff(): Collection
    {
        return PeriodeCutoff::where('status', 'TERBIT')->orderByDesc('tanggal_cutoff')->get();
    }

    public function cutoff(?string $kode = null): ?PeriodeCutoff
    {
        $q = PeriodeCutoff::where('status', 'TERBIT');

        return $kode ? (clone $q)->where('kode', $kode)->first() : $q->orderByDesc('tanggal_cutoff')->first();
    }

    /** Tahun data Trisula: tahun terbaru <= tahun cut-off yang sudah memiliki realisasi manfaat. */
    public function tahunTrisula(PeriodeCutoff $c, array $psnIds): int
    {
        return $this->manfaat->tahunData($psnIds, (int) $c->tanggal_cutoff->year);
    }

    /**
     * Seluruh PSN pada cut-off (dalam cakupan pengguna), terurut klaster lalu kode PSN.
     *
     * @return Collection<int, array>
     */
    public function daftar(PeriodeCutoff $c, ?array $hanyaId = null, ?int $tahunTrisula = null): Collection
    {
        $psn = Psn::query()
            ->join('snapshot_psn as s', fn ($j) => $j->on('s.psn_id', '=', 'psn.id')->where('s.periode_cutoff_id', $c->id))
            ->leftJoin('ref_klaster as k', 'k.id', '=', 's.klaster_id')
            ->when($hanyaId !== null, fn ($q) => $q->whereIn('psn.id', $hanyaId ?: [0]))
            ->orderByRaw('k.nama IS NULL')->orderBy('k.nama')->orderByRaw('psn.kode_psn IS NULL')->orderBy('psn.kode_psn')->orderBy('psn.id')
            ->get(['psn.id', 'psn.kode_psn', 'psn.nama', 'psn.sub_proyek', 'k.nama as klaster', 's.rencana_anggaran_rp', 's.realisasi_anggaran_rp', 's.jumlah_ro']);
        $id = $psn->pluck('id')->map(fn ($v) => (int) $v)->all();
        if (! $id) {
            return collect();
        }

        $ro = $this->roPerPsn($c, $id);
        $tahun = $tahunTrisula ?? $this->tahunTrisula($c, $id);
        $trisula = $this->indikatorTrisula($id, $tahun)->groupBy('psn_id');
        $isian = GapAnalisis::where('periode_cutoff_id', $c->id)->whereIn('psn_id', $id)->with('user:id,name')->get()->keyBy('psn_id');

        return $psn->map(function ($p) use ($ro, $trisula, $isian, $tahun) {
            $rencana = $p->rencana_anggaran_rp !== null ? (float) $p->rencana_anggaran_rp : null;
            $realAngg = $p->realisasi_anggaran_rp !== null ? (float) $p->realisasi_anggaran_rp : null;
            $rasioAngg = $rencana > 0 && $realAngg !== null ? round($realAngg / $rencana * 100, 2) : null;
            $r = $ro[$p->id] ?? ['jumlah' => 0, 'berpasangan' => 0, 'target' => null, 'realisasi' => null, 'rasio' => null];
            $ind = $trisula[$p->id] ?? collect();
            $e = $isian[$p->id] ?? null;

            return [
                'id' => (int) $p->id,
                'kode' => $p->kode_psn,
                'nama' => $p->nama,
                'sub_proyek' => $p->sub_proyek,
                'klaster' => $p->klaster,
                'ro' => $r + ['kategori' => $this->kategori($r['rasio'])],
                'anggaran' => ['rencana' => $rencana, 'realisasi' => $realAngg, 'rasio' => $rasioAngg, 'kategori' => $this->kategori($rasioAngg)],
                'trisula' => ['tahun' => $tahun, 'kolom' => $this->kolomTrisula($ind), 'jumlah' => $ind->count(), 'berdata' => $ind->whereNotNull('rasio')->count()],
                'isian' => $e,
                'terisi' => $e !== null && collect(array_keys($this->cfg['isian']))->contains(fn ($k) => filled($e->{$k})),
            ];
        })->values();
    }

    /** Satu PSN (atau null bila tidak tercatat pada cut-off / di luar cakupan). */
    public function satu(PeriodeCutoff $c, int $psnId): ?array
    {
        return $this->daftar($c, [$psnId])->first();
    }

    /**
     * Rincian RO satu PSN pada cut-off.
     *
     * @return Collection<int, object>
     */
    public function rincianRo(PeriodeCutoff $c, int $psnId): Collection
    {
        return DB::table('snapshot_kegiatan as s')->join('kegiatan as k', 'k.id', '=', 's.kegiatan_id')
            ->where('s.periode_cutoff_id', $c->id)->where('s.psn_id', $psnId)
            ->orderByDesc('s.is_critical_path')->orderBy('k.id')
            ->get(['k.id', 'k.nama', 's.is_critical_path', 's.satuan_unit', 's.target_unit', 's.realisasi_unit', 's.rencana_anggaran_rp', 's.realisasi_anggaran_rp'])
            ->each(function ($r) {
                $r->berpasangan = (float) $r->target_unit > 0 && $r->realisasi_unit !== null;
                $r->rasio = $r->berpasangan ? round((float) $r->realisasi_unit / (float) $r->target_unit * 100, 2) : null;
            });
    }

    /** @return array<int, array{jumlah:int, berpasangan:int, target:?float, realisasi:?float, rasio:?float}> */
    protected function roPerPsn(PeriodeCutoff $c, array $psnIds): array
    {
        return DB::table('snapshot_kegiatan')->where('periode_cutoff_id', $c->id)->whereIn('psn_id', $psnIds)
            ->get(['psn_id', 'target_unit', 'realisasi_unit'])->groupBy('psn_id')
            ->map(function (Collection $g) {
                $pas = $g->filter(fn ($r) => (float) $r->target_unit > 0 && $r->realisasi_unit !== null);
                $t = $pas->sum(fn ($r) => (float) $r->target_unit);
                $re = $pas->sum(fn ($r) => (float) $r->realisasi_unit);

                return ['jumlah' => $g->count(), 'berpasangan' => $pas->count(), 'target' => $pas->isEmpty() ? null : $t,
                    'realisasi' => $pas->isEmpty() ? null : $re, 'rasio' => $t > 0 ? round($re / $t * 100, 2) : null];
            })->all();
    }

    /**
     * Indikator Trisula beserta kolom tabel (otomatis atau koreksi) dan rasio tahun data.
     *
     * @return Collection<int, object>
     */
    public function indikatorTrisula(array $psnIds, int $tahun): Collection
    {
        if ($psnIds === []) {
            return collect();
        }
        $koreksi = DB::table('trisula_kolom_gap')->pluck('kolom', 'trisula_legacy_id');

        return DB::table('trisula as t')
            ->leftJoin('ref_kode as r', 'r.id', '=', 't.kategori_id')
            ->leftJoin('trisula_target as g', fn ($j) => $j->on('g.trisula_id', '=', 't.id')->where('g.tahun', $tahun)->where('g.periode', 'TAHUNAN'))
            ->whereIn('t.psn_id', $psnIds)->whereNull('t.deleted_at')
            ->orderBy('t.psn_id')->orderBy('r.kode')->orderBy('t.id')
            ->get(['t.id', 't.legacy_id', 't.psn_id', 't.indikator', 't.kontribusi', 't.satuan', 'r.kode as kategori_kode', 'r.nama as kategori', 'g.target', 'g.realisasi'])
            ->each(function ($t) use ($koreksi) {
                $t->kolom_otomatis = $this->kolomOtomatis($t);
                $k = $t->legacy_id !== null ? ($koreksi[$t->legacy_id] ?? null) : null;
                $t->koreksi = $k;
                $t->kolom = $k !== null ? ($k === 'ABAIKAN' ? null : $k) : $t->kolom_otomatis;
                $t->rasio = (float) $t->target > 0 && $t->realisasi !== null ? round((float) $t->realisasi / (float) $t->target * 100, 2) : null;
            });
    }

    /** Pemetaan otomatis indikator Trisula ke kolom tabel menurut kategori KTAC dan kata kunci teks. */
    public function kolomOtomatis(object $t): ?string
    {
        $pola = $this->cfg['trisula_pola'];
        $teks = trim(implode(' ', [$t->indikator, $t->kontribusi, $t->satuan]));
        $cocok = fn (string $k) => $teks !== '' && preg_match($pola[$k], $teks) === 1;

        return match ($t->kategori_kode) {
            'A' => $cocok('asing') ? 'KEMISKINAN_ASING' : 'KEMISKINAN_DOMESTIK',
            'C' => 'SDM',
            'B' => ($jenis = $cocok('capex') ? 'CAPEX' : ($cocok('opex') ? 'OPEX' : $this->cfg['trisula_bawaan_ekonomi']))
                ? $jenis.($cocok('non_apbn') ? '_NON_APBN' : '_APBN') : null,
            default => null,
        };
    }

    /** @return array<string, ?float> rasio rata-rata per kolom (null = tidak dihitung) */
    protected function kolomTrisula(Collection $indikator): array
    {
        return collect(array_keys($this->cfg['trisula_kolom']))->mapWithKeys(function ($k) use ($indikator) {
            $g = $indikator->where('kolom', $k)->whereNotNull('rasio');

            return [$k => $g->isEmpty() ? null : round($g->avg('rasio'), 2)];
        })->all();
    }

    public function kategori(?float $rasio): string
    {
        $a = $this->cfg['ambang'];

        return match (true) {
            $rasio === null => 'GAP_TANPA',
            $rasio > $a['lampau_min'] => 'GAP_LAMPAU',
            $rasio >= $a['tercapai_min'] => 'GAP_TERCAPAI',
            $rasio >= $a['ringan_min'] => 'GAP_RINGAN',
            default => 'GAP_BESAR',
        };
    }

    /** Ringkasan portofolio dari daftar (rasio agregat & jumlah per kategori). */
    public function ringkasan(Collection $daftar): array
    {
        $ro = $daftar->pluck('ro')->filter(fn ($r) => $r['rasio'] !== null);
        $ag = $daftar->pluck('anggaran')->filter(fn ($r) => $r['rasio'] !== null);
        $tRo = $ro->sum('target');
        $tAg = $ag->sum('rencana');

        return [
            'psn' => $daftar->count(),
            'rasio_ro' => $tRo > 0 ? round($ro->sum('realisasi') / $tRo * 100, 2) : null,
            'psn_ro' => $ro->count(),
            'rasio_anggaran' => $tAg > 0 ? round($ag->sum('realisasi') / $tAg * 100, 2) : null,
            'psn_anggaran' => $ag->count(),
            'gap_besar' => $daftar->filter(fn ($b) => $b['ro']['kategori'] === 'GAP_BESAR' || $b['anggaran']['kategori'] === 'GAP_BESAR')->count(),
            'terisi' => $daftar->where('terisi', true)->count(),
            'trisula_berdata' => $daftar->filter(fn ($b) => $b['trisula']['berdata'] > 0)->count(),
        ];
    }

    /** Narasi otomatis (draf) untuk isian analisis RO, anggaran, dan Trisula. */
    public function narasi(array $b): array
    {
        $p = fn (?float $v) => $v === null ? '–' : number_format($v, 2, ',', '.').'%';
        $v = fn (?float $v) => $v === null ? '–' : number_format($v, 2, ',', '.');
        $selisih = fn (float $r) => number_format(abs(100 - $r), 2, ',', '.');
        $makna = fn (string $kat, ?float $r) => match ($kat) {
            'GAP_LAMPAU' => 'melampaui target; perlu klarifikasi kesesuaian target, satuan, dan pencatatan realisasi',
            'GAP_TERCAPAI' => 'target tercapai',
            'GAP_RINGAN' => 'terdapat gap ringan sebesar '.$selisih($r).' poin terhadap target',
            'GAP_BESAR' => 'terdapat gap besar sebesar '.$selisih($r).' poin terhadap target',
            default => '',
        };

        $ro = $b['ro'];
        $nRo = $ro['rasio'] === null
            ? ($ro['jumlah'] ? "Dari {$ro['jumlah']} RO tercatat, belum terdapat pasangan target dan realisasi volume output yang dapat dihitung."
                : 'Belum terdapat RO yang tercatat pada cut-off ini.')
            : "Rasio RO tercatat {$p($ro['rasio'])} (realisasi {$v($ro['realisasi'])} dari target {$v($ro['target'])} pada {$ro['berpasangan']} dari {$ro['jumlah']} RO berpasangan); ".$makna($ro['kategori'], $ro['rasio']).'.';

        $ag = $b['anggaran'];
        $nAg = $ag['rasio'] === null
            ? 'Belum terdapat pasangan rencana dan realisasi anggaran yang dapat dihitung.'
            : 'Realisasi anggaran '.self::rupiah($ag['realisasi']).' dari rencana '.self::rupiah($ag['rencana'])." (rasio {$p($ag['rasio'])}); ".$makna($ag['kategori'], $ag['rasio']).'.'
                .($ag['kategori'] === 'GAP_LAMPAU' ? ' Angka ini perlu dibaca bersama dokumen anggaran dan perubahan pagu.' : '');

        $kol = collect($b['trisula']['kolom'])->filter(fn ($r) => $r !== null);
        $nTr = $kol->isEmpty()
            ? "Belum memiliki data target dan realisasi Trisula yang valid untuk tahun {$b['trisula']['tahun']}."
            : 'Pada tahun '.$b['trisula']['tahun'].', '.$kol->map(fn ($r, $k) => 'rasio '.$this->cfg['trisula_kolom'][$k].' tercatat '.$p($r))->implode(', ')
                .(count($b['trisula']['kolom']) > $kol->count() ? '; indikator lainnya tidak memiliki pasangan target-realisasi yang dapat dihitung.' : '.');

        return ['analisis_ro' => $nRo, 'analisis_anggaran' => $nAg, 'analisis_trisula' => $nTr];
    }

    /** Rupiah ringkas: "209,06 juta", "52,59 miliar", "1,20 triliun". */
    public static function rupiah(?float $v): string
    {
        if ($v === null) {
            return '–';
        }
        $a = abs($v);
        [$bagi, $sat] = match (true) {
            $a >= 1e12 => [1e12, ' triliun'],
            $a >= 1e9 => [1e9, ' miliar'],
            $a >= 1e6 => [1e6, ' juta'],
            default => [1, ''],
        };

        return 'Rp '.number_format($v / $bagi, $bagi === 1 ? 0 : 2, ',', '.').$sat;
    }
}
