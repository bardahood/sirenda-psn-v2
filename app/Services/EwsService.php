<?php

namespace App\Services;

use App\Models\PeriodeCutoff;
use App\Models\SnapshotPsn;
use App\Support\Dashboard\FilterGlobal;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Early Warning System 4 level (konsep §6.12) dan KPI Waktu (§6.11.3) per PSN aktif pada satu cut-off.
 *
 * Aturan (ambang di config psn_dashboard.ews.aturan): progres di bawah rencana, tidak ada pembaruan, jadwal mundur /
 * melewati target, milestone terlambat, risiko tinggi, isu melewati tenggat, tindak lanjut melewati target.
 * Level PSN = level tertinggi dari aturan yang terpenuhi (HIJAU bila tidak ada); n aturan Oranye/Merah sekaligus = Merah.
 *
 * KPI Waktu: rencana selesai = 31 Desember tahun selesai profil PSN; perkiraan selesai = tahun D3 Evaluasi Status PSN
 * (31 Desember) bila ada, selain itu proyeksi linier laju progres fisik dari cut-off terbit terakhir; deviasi dalam bulan
 * (positif = mundur). Milestone = isian B3 kertas kerja Evaluasi terbaru per PSN; terlambat = belum Selesai dan tanggal
 * target sudah lewat.
 *
 * Angka progres, risiko, dan tahun selesai dibaca dari snapshot cut-off; milestone, isu, dan tindak lanjut dari data terkini.
 */
class EwsService
{
    public const URUTAN = ['HIJAU' => 0, 'KUNING' => 1, 'ORANYE' => 2, 'MERAH' => 3];

    public function __construct(protected DashboardService $dashboard) {}

    // ------------------------------------------------------------------ per PSN

    /**
     * @param  array<int, int>  $psnIds
     * @return array<int, array> psn_id => level, alasan[], waktu{}, milestone{}
     */
    public function untukIds(array $psnIds, PeriodeCutoff $c): array
    {
        if ($psnIds === []) {
            return [];
        }
        $baris = SnapshotPsn::query()->where('periode_cutoff_id', $c->id)->whereIn('psn_id', $psnIds)->get();

        return $this->nilai($baris, $c);
    }

    /**
     * @param  Collection<int, SnapshotPsn|object>  $baris  baris snapshot_psn cut-off
     * @return array<int, array>
     */
    public function nilai(Collection $baris, PeriodeCutoff $c): array
    {
        $ids = $baris->pluck('psn_id')->map(fn ($v) => (int) $v)->unique()->values()->all();
        if ($ids === []) {
            return [];
        }
        $riwayat = $this->riwayatProgres($ids, $c);
        $evaluasi = $this->evaluasiTerbaru($ids);
        $milestone = $this->milestone($ids);
        $isu = $this->isuLewat($ids);
        $aksi = $this->aksiLewat($ids);
        $kodeSelesai = DB::table('ref_status_psn')->where('kode', config('psn_dashboard.matriks.kode_status_selesai'))->value('id');

        $hasil = [];
        foreach ($baris as $r) {
            $id = (int) $r->psn_id;
            $waktu = $this->waktu($r, $c, (int) $r->status_psn_id === (int) $kodeSelesai, $evaluasi[$id] ?? null, $riwayat[$id] ?? collect());
            $ms = $milestone[$id] ?? ['total' => 0, 'selesai' => 0, 'terlambat' => 0, 'persen' => null, 'tahun_rkp' => null, 'rincian' => []];
            $alasan = $this->alasan($r, $waktu, $ms, (int) ($isu[$id] ?? 0), (int) ($aksi[$id] ?? 0));
            $hasil[$id] = ['level' => $this->levelAkhir($alasan), 'alasan' => $alasan, 'waktu' => $waktu, 'milestone' => $ms];
        }

        return $hasil;
    }

    /** Level akhir dari daftar alasan (sudah termasuk butir eskalasi bila ada). */
    protected function levelAkhir(array $alasan): string
    {
        return collect($alasan)->pluck('level')->sortByDesc(fn ($l) => self::URUTAN[$l])->first() ?? 'HIJAU';
    }

    /** @return array<int, array{kode:string,label:string,level:string}> urut level menurun */
    protected function alasan(object $r, array $waktu, array $ms, int $isu, int $aksi): array
    {
        $cfg = config('psn_dashboard.ews.aturan');
        $a = [];
        $pp = fn ($v) => number_format((float) $v, 1, ',', '.');

        // Progres di bawah rencana / tanpa data.
        if ($r->status_progres === 'TERLAMBAT') {
            $a[] = ['kode' => 'PROGRES', 'level' => 'MERAH', 'label' => "Progres fisik terlambat (deviasi {$pp($r->deviasi_pp)} pp)"];
        } elseif ($r->status_progres === 'BERISIKO') {
            $lv = $r->deviasi_pp !== null && (float) $r->deviasi_pp <= $cfg['progres']['oranye_deviasi'] ? 'ORANYE' : 'KUNING';
            $a[] = ['kode' => 'PROGRES', 'level' => $lv, 'label' => "Progres fisik di bawah rencana (deviasi {$pp($r->deviasi_pp)} pp)"];
        } elseif ($r->status_progres === 'TANPA_DATA') {
            $a[] = ['kode' => 'TANPA_DATA', 'level' => $cfg['tanpa_data']['level'], 'label' => 'Tidak ada pembaruan progres lebih dari '.config('psn_dashboard.status_progres.tanpa_data_hari').' hari'];
        }

        // Jadwal.
        if ($waktu['kode'] === 'LEWAT_TARGET') {
            $a[] = ['kode' => 'WAKTU', 'level' => $cfg['waktu']['lewat_target'], 'label' => "Melewati target selesai {$waktu['rencana_tahun']}"];
        } elseif ($waktu['kode'] === 'MUNDUR' && ($lv = $this->levelAmbang((int) $waktu['deviasi_bulan'], $cfg['waktu']))) {
            $a[] = ['kode' => 'WAKTU', 'level' => $lv, 'label' => "Perkiraan selesai mundur {$waktu['deviasi_bulan']} bulan dari target"];
        }

        if ($lv = $this->levelAmbang($ms['terlambat'], $cfg['milestone'])) {
            $a[] = ['kode' => 'MILESTONE', 'level' => $lv, 'label' => "{$ms['terlambat']} milestone terlambat"];
        }
        if ($r->risiko_level_maks && ($lv = $cfg['risiko']['peta'][$r->risiko_level_maks] ?? null)) {
            $a[] = ['kode' => 'RISIKO', 'level' => $lv, 'label' => "Risiko {$r->risiko_level_maks}"];
        }
        if ($lv = $this->levelAmbang($isu, $cfg['isu'])) {
            $a[] = ['kode' => 'ISU', 'level' => $lv, 'label' => "{$isu} isu melewati tenggat"];
        }
        if ($lv = $this->levelAmbang($aksi, $cfg['tindak_lanjut'])) {
            $a[] = ['kode' => 'TINDAK_LANJUT', 'level' => $lv, 'label' => "{$aksi} tindak lanjut melewati target"];
        }

        $berat = collect($a)->filter(fn ($x) => self::URUTAN[$x['level']] >= self::URUTAN['ORANYE'])->count();
        if ($berat >= config('psn_dashboard.ews.eskalasi_oranye') && collect($a)->doesntContain('level', 'MERAH')) {
            $a[] = ['kode' => 'ESKALASI', 'level' => 'MERAH', 'label' => "{$berat} peringatan Oranye sekaligus"];
        }

        return collect($a)->sortBy([fn ($x, $y) => self::URUTAN[$y['level']] <=> self::URUTAN[$x['level']]])->values()->all();
    }

    /** Level dari ambang jumlah ['kuning'=>, 'oranye'=>, 'merah'=>]; null bila di bawah ambang kuning. */
    protected function levelAmbang(int $n, array $ambang): ?string
    {
        return match (true) {
            $n >= $ambang['merah'] => 'MERAH',
            $n >= $ambang['oranye'] => 'ORANYE',
            $n >= $ambang['kuning'] => 'KUNING',
            default => null,
        };
    }

    // ------------------------------------------------------------------ KPI waktu

    protected function waktu(object $r, PeriodeCutoff $c, bool $selesai, ?object $e, Collection $riwayat): array
    {
        $tahun = $r->tahun_selesai !== null ? (int) $r->tahun_selesai : null;
        $rencana = $tahun ? Carbon::create($tahun, 12, 31) : null;
        $perkiraan = null;
        $sumber = null;

        if (! $selesai) {
            if ($e && $e->d3_tahun_selesai !== null && $e->d3_tahun_selesai !== '') {
                $perkiraan = Carbon::create((int) $e->d3_tahun_selesai, 12, 31);
                $sumber = 'EVALUASI';
            } elseif ($p = $this->proyeksi($riwayat)) {
                $perkiraan = $p;
                $sumber = 'PROYEKSI';
            }
        }
        $deviasi = $rencana && $perkiraan ? $this->selisihBulan($rencana, $perkiraan) : null;
        $kode = match (true) {
            $selesai => 'SELESAI',
            $rencana === null => 'TANPA_TARGET',
            $rencana->lt($c->tanggal_cutoff->copy()->startOfDay()) => 'LEWAT_TARGET',
            $perkiraan === null => 'TANPA_PROYEKSI',
            $deviasi > 0 => 'MUNDUR',
            default => 'SESUAI',
        };
        if ($kode === 'LEWAT_TARGET' && $deviasi === null) {
            $deviasi = max(1, $this->selisihBulan($rencana, $c->tanggal_cutoff));
        }

        return [
            'kode' => $kode, 'label' => config('psn_dashboard.ews.status_waktu')[$kode] ?? $kode,
            'rencana_tahun' => $tahun, 'perkiraan' => $perkiraan?->format('Y-m'), 'perkiraan_sumber' => $sumber,
            'deviasi_bulan' => $deviasi, 'progres_persen' => $r->progres_realisasi_persen !== null ? (float) $r->progres_realisasi_persen : null,
        ];
    }

    /** Proyeksi tanggal progres fisik 100% dari laju realisasi antar cut-off; null bila laju tidak positif atau terlalu lambat. */
    protected function proyeksi(Collection $titik): ?Carbon
    {
        $titik = $titik->filter(fn ($t) => $t->realisasi !== null)->sortBy('tanggal')->values();
        if ($titik->count() < 2) {
            return null;
        }
        $awal = $titik->first();
        $akhir = $titik->last();
        $tAkhir = Carbon::parse($akhir->tanggal);
        if ((float) $akhir->realisasi >= 100) {
            return $tAkhir;
        }
        $bulan = Carbon::parse($awal->tanggal)->diffInDays($tAkhir) / 30.4375;
        $laju = $bulan > 0 ? ((float) $akhir->realisasi - (float) $awal->realisasi) / $bulan : 0;
        if ($laju <= 0) {
            return null;
        }
        $sisa = (100 - (float) $akhir->realisasi) / $laju;

        return $sisa > config('psn_dashboard.ews.proyeksi_maks_bulan') ? null : $tAkhir->copy()->addDays((int) ceil($sisa * 30.4375));
    }

    /** Selisih bulan kalender (b − a); positif bila b sesudah a. */
    protected function selisihBulan(Carbon $a, Carbon $b): int
    {
        return ($b->year - $a->year) * 12 + ($b->month - $a->month);
    }

    // ------------------------------------------------------------------ sumber data

    /** @return array<int, Collection> psn_id => titik {tanggal, realisasi} dari n cut-off terbit terakhir s.d. cut-off */
    protected function riwayatProgres(array $ids, PeriodeCutoff $c): array
    {
        $cut = PeriodeCutoff::where('status', 'TERBIT')->where('tanggal_cutoff', '<=', $c->tanggal_cutoff)
            ->orderByDesc('tanggal_cutoff')->limit(config('psn_dashboard.ews.proyeksi_cutoff'))->pluck('tanggal_cutoff', 'id');

        return DB::table('snapshot_psn')->whereIn('periode_cutoff_id', $cut->keys())->whereIn('psn_id', $ids)
            ->get(['psn_id', 'periode_cutoff_id', 'progres_realisasi_persen'])
            ->map(fn ($s) => (object) ['psn_id' => (int) $s->psn_id, 'tanggal' => Carbon::parse($cut[$s->periode_cutoff_id])->toDateString(),
                'realisasi' => $s->progres_realisasi_persen])
            ->groupBy('psn_id')->all();
    }

    /** Evaluasi Status PSN terbaru per PSN (tahun RKP terbesar). */
    protected function evaluasiTerbaru(array $ids): array
    {
        return DB::table('evaluasi_psn')->whereIn('psn_id', $ids)->whereNull('deleted_at')
            ->orderBy('psn_id')->orderByDesc('tahun_rkp')->orderByDesc('id')
            ->get(['id', 'psn_id', 'tahun_rkp', 'd3_tahun_selesai'])->unique('psn_id')->keyBy('psn_id')->all();
    }

    /** Milestone B3 dari evaluasi terbaru yang memiliki isian milestone. */
    protected function milestone(array $ids): array
    {
        $hariIni = now()->startOfDay();
        $label = collect(config('psn_dashboard.evaluasi_status.milestone'))->collapse();
        $rows = DB::table('evaluasi_psn_milestone as m')->join('evaluasi_psn as e', 'e.id', '=', 'm.evaluasi_psn_id')
            ->whereIn('e.psn_id', $ids)->whereNull('e.deleted_at')
            ->orderBy('e.psn_id')->orderByDesc('e.tahun_rkp')->orderByDesc('e.id')->orderBy('m.urutan')->orderBy('m.id')
            ->get(['e.psn_id', 'e.id as evaluasi_id', 'e.tahun_rkp', 'm.kode', 'm.nama_lain', 'm.status', 'm.tanggal']);

        return $rows->groupBy('psn_id')->map(function ($g) use ($hariIni, $label) {
            $terbaru = $g->first()->evaluasi_id;
            $g = $g->where('evaluasi_id', $terbaru)->reject(fn ($m) => $m->status === 'NA');
            $rincian = $g->map(function ($m) use ($hariIni, $label) {
                $tgl = $m->tanggal ? Carbon::parse($m->tanggal) : null;

                return ['kode' => $m->kode, 'label' => $m->nama_lain ?: ($label[$m->kode] ?? $m->kode), 'status' => $m->status ?? 'BELUM',
                    'tanggal' => $tgl?->toDateString(), 'terlambat' => $m->status !== 'SELESAI' && $tgl !== null && $tgl->lt($hariIni)];
            })->values();
            $total = $rincian->count();
            $selesai = $rincian->where('status', 'SELESAI')->count();

            return ['total' => $total, 'selesai' => $selesai, 'terlambat' => $rincian->where('terlambat', true)->count(),
                'persen' => $total ? round($selesai / $total * 100, 1) : null, 'tahun_rkp' => (int) $g->first()?->tahun_rkp ?: null, 'rincian' => $rincian->all()];
        })->all();
    }

    /** @return array<int, int> psn_id => isu belum selesai yang melewati tenggat */
    protected function isuLewat(array $ids): array
    {
        return DB::table('isu')->whereIn('psn_id', $ids)->whereNull('deleted_at')->where('status', '<>', 'SELESAI')
            ->whereNotNull('tenggat')->where('tenggat', '<', now()->toDateString())
            ->groupBy('psn_id')->selectRaw('psn_id, COUNT(*) AS n')->pluck('n', 'psn_id')->all();
    }

    /** @return array<int, int> psn_id => aksi tindak lanjut belum Selesai/Batal yang melewati target */
    protected function aksiLewat(array $ids): array
    {
        return DB::table('isu_tindak_lanjut')->whereIn('psn_id', $ids)->whereNull('deleted_at')->whereNotIn('status', ['SELESAI', 'BATAL'])
            ->whereNotNull('target_tanggal')->where('target_tanggal', '<', now()->toDateString())
            ->groupBy('psn_id')->selectRaw('psn_id, COUNT(*) AS n')->pluck('n', 'psn_id')->all();
    }

    // ------------------------------------------------------------------ ringkasan dashboard

    public function ringkasan(PeriodeCutoff $c, FilterGlobal $f): array
    {
        return $this->dashboard->cacheIkhtisar('ews.v1', $c, $f, function () use ($c, $f) {
            $aktif = $this->dashboard->baris($c, $f)->where('is_aktif', true)->values();
            $nilai = $this->nilai($aktif, $c);
            $nama = DB::table('psn')->whereIn('id', array_keys($nilai))->pluck('nama', 'id');
            $psn = collect($nilai)->map(fn ($v, $id) => $v + ['psn_id' => (int) $id, 'nama' => (string) ($nama[$id] ?? '')])->values();
            $cfg = config('psn_dashboard.ews');

            return [
                'aktif' => $psn->count(),
                'level' => collect($cfg['level'])->map(fn ($l, $kode) => $l + ['kode' => $kode, 'jumlah' => $psn->where('level', $kode)->count()])->values()->all(),
                'pemicu' => $this->pemicu($psn),
                'daftar' => $psn->whereIn('level', ['MERAH', 'ORANYE'])
                    ->sort(fn ($a, $b) => [self::URUTAN[$b['level']], count($b['alasan']), $a['nama']] <=> [self::URUTAN[$a['level']], count($a['alasan']), $b['nama']])
                    ->take($cfg['daftar_top_n'])->map(fn ($p) => ['psn_id' => $p['psn_id'], 'nama' => $p['nama'], 'level' => $p['level'], 'alasan' => $p['alasan']])
                    ->values()->all(),
                'waktu' => $this->ringkasWaktu($psn),
                'milestone' => $this->ringkasMilestone($psn),
                'mundur' => $psn->filter(fn ($p) => in_array($p['waktu']['kode'], ['MUNDUR', 'LEWAT_TARGET'], true))
                    ->sort(fn ($a, $b) => [$b['waktu']['deviasi_bulan'], $a['nama']] <=> [$a['waktu']['deviasi_bulan'], $b['nama']])
                    ->take($cfg['mundur_top_n'])->map(fn ($p) => ['psn_id' => $p['psn_id'], 'nama' => $p['nama'], 'level' => $p['level']] + $p['waktu'])
                    ->values()->all(),
            ];
        });
    }

    /** Jumlah PSN per aturan dan level (aturan berurutan sesuai config; eskalasi di akhir). */
    protected function pemicu(Collection $psn): array
    {
        $aturan = collect(config('psn_dashboard.ews.aturan'))->mapWithKeys(fn ($a, $k) => [strtoupper($k) => $a['label']])
            ->put('ESKALASI', 'Eskalasi (≥ '.config('psn_dashboard.ews.eskalasi_oranye').' peringatan Oranye)');
        $butir = $psn->flatMap(fn ($p) => $p['alasan']);

        return $aturan->map(fn ($label, $kode) => ['kode' => $kode, 'label' => $label] + collect(['KUNING', 'ORANYE', 'MERAH'])
            ->mapWithKeys(fn ($l) => [$l => $butir->where('kode', $kode)->where('level', $l)->count()])->all()
            + ['jumlah' => $butir->where('kode', $kode)->count()])->values()->all();
    }

    protected function ringkasWaktu(Collection $psn): array
    {
        $w = $psn->pluck('waktu');
        $berproyeksi = $w->filter(fn ($x) => $x['deviasi_bulan'] !== null && $x['kode'] !== 'SELESAI');

        return [
            'status' => collect(config('psn_dashboard.ews.status_waktu'))->map(fn ($label, $kode) => ['kode' => $kode, 'label' => $label, 'jumlah' => $w->where('kode', $kode)->count()])->values()->all(),
            'rata_deviasi_bulan' => $berproyeksi->isEmpty() ? null : round($berproyeksi->avg('deviasi_bulan'), 1),
            'berproyeksi' => $berproyeksi->count(),
            'sumber' => ['EVALUASI' => $w->where('perkiraan_sumber', 'EVALUASI')->count(), 'PROYEKSI' => $w->where('perkiraan_sumber', 'PROYEKSI')->count()],
        ];
    }

    protected function ringkasMilestone(Collection $psn): array
    {
        $m = $psn->pluck('milestone');
        $rincian = $m->flatMap(fn ($x) => $x['rincian']);
        $total = $rincian->count();
        $urut = collect(config('psn_dashboard.evaluasi_status.milestone'))->collapse();

        $per = $rincian->groupBy('kode')->map(fn ($g, $kode) => ['kode' => $kode, 'label' => $urut[$kode] ?? $g->first()['label'], 'total' => $g->count(),
            'selesai' => $g->where('status', 'SELESAI')->count(), 'proses' => $g->where('status', 'PROSES')->count(), 'terlambat' => $g->where('terlambat', true)->count()]);

        return [
            'psn' => $m->where('total', '>', 0)->count(),
            'total' => $total,
            'selesai' => $rincian->where('status', 'SELESAI')->count(),
            'terlambat' => $rincian->where('terlambat', true)->count(),
            'persen' => $total ? round($rincian->where('status', 'SELESAI')->count() / $total * 100, 1) : null,
            'per_kode' => $urut->keys()->filter(fn ($k) => $per->has($k))->map(fn ($k) => $per[$k])
                ->concat($per->reject(fn ($v, $k) => $urut->has($k)))->values()->all(),
        ];
    }
}
