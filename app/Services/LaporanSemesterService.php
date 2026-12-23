<?php

namespace App\Services;

use App\Enums\StatusProgres;
use App\Models\PeriodeCutoff;
use App\Support\Dashboard\FilterGlobal;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Laporan Semester PSN (konsep §6.5.5, §6.22, §6.29: BR-12 "Performance KPI"): rekap kinerja enam bulan dari snapshot.
 * Posisi akhir = cut-off terbit terakhir dalam semester; pembanding = cut-off terbit terakhir sebelum semester dimulai.
 * Satu sumber data untuk tampilan web, PDF, Word, dan lampiran Excel per PSN. Aturan di config laporan_semester.
 */
class LaporanSemesterService
{
    /** Urutan status untuk menilai membaik/memburuk (Tanpa Data tidak dibandingkan). */
    private const PERINGKAT = ['ON_TRACK' => 0, 'BERISIKO' => 1, 'TERLAMBAT' => 2];

    public function __construct(protected DashboardService $dashboard) {}

    /**
     * Semester yang memiliki cut-off terbit, terbaru dahulu.
     *
     * @return array<int, array{tahun:int, semester:int, label:string}>
     */
    public function daftarSemester(): array
    {
        return PeriodeCutoff::where('status', 'TERBIT')->orderByDesc('tanggal_cutoff')->get(['tanggal_cutoff'])
            ->map(fn ($c) => [$c->tanggal_cutoff->year, $c->tanggal_cutoff->month <= 6 ? 1 : 2])
            ->unique(fn ($s) => $s[0].'-'.$s[1])
            ->map(fn ($s) => ['tahun' => $s[0], 'semester' => $s[1], 'label' => self::label($s[0], $s[1])])
            ->values()->all();
    }

    /** Semester bawaan: semester cut-off filter (bila ada) atau cut-off terbit terbaru. */
    public function semesterBawaan(FilterGlobal $f): ?array
    {
        $c = $this->dashboard->cutoff($f);

        return $c ? ['tahun' => $c->tanggal_cutoff->year, 'semester' => $c->tanggal_cutoff->month <= 6 ? 1 : 2] : null;
    }

    public static function label(int $tahun, int $semester): string
    {
        return 'Semester '.($semester === 1 ? 'I' : 'II').' '.$tahun;
    }

    /** @return array{0: CarbonImmutable, 1: CarbonImmutable} */
    public static function rentang(int $tahun, int $semester): array
    {
        $awal = CarbonImmutable::create($tahun, $semester === 1 ? 1 : 7, 1)->startOfDay();

        return [$awal, $awal->addMonths(6)->subDay()->endOfDay()];
    }

    /** Cut-off akhir semester (terbit terakhir di dalam rentang); null bila semester belum punya cut-off terbit. */
    public function cutoffAkhir(int $tahun, int $semester): ?PeriodeCutoff
    {
        [$awal, $akhir] = self::rentang($tahun, $semester);

        return PeriodeCutoff::where('status', 'TERBIT')->whereBetween('tanggal_cutoff', [$awal->toDateString(), $akhir->toDateString()])
            ->orderByDesc('tanggal_cutoff')->first();
    }

    public function susun(int $tahun, int $semester, FilterGlobal $f): ?array
    {
        $akhir = $this->cutoffAkhir($tahun, $semester);
        if (! $akhir) {
            return null;
        }

        return $this->dashboard->cacheIkhtisar("semester.v1.{$tahun}.{$semester}", $akhir, $f, function () use ($tahun, $semester, $akhir, $f) {
            $cfg = config('psn_dashboard.laporan_semester');
            [$mulai, $selesai] = self::rentang($tahun, $semester);
            $pembanding = PeriodeCutoff::where('status', 'TERBIT')->where('tanggal_cutoff', '<', $mulai->toDateString())->orderByDesc('tanggal_cutoff')->first();
            $cutoffs = PeriodeCutoff::where('status', 'TERBIT')->whereBetween('tanggal_cutoff', [$mulai->toDateString(), $akhir->tanggal_cutoff->toDateString()])
                ->orderBy('tanggal_cutoff')->get();

            $kini = $this->dashboard->baris($akhir, $f)->where('is_aktif', true)->keyBy('psn_id');
            $lalu = $pembanding ? $this->dashboard->baris($pembanding, $f)->keyBy('psn_id') : collect();
            $psn = DB::table('psn as p')->leftJoin('ref_klaster as k', 'k.id', '=', 'p.klaster_id')->whereIn('p.id', $kini->keys())
                ->get(['p.id', 'p.kode_psn', 'p.nama', 'k.nama as klaster'])->keyBy('id');
            $isu = $this->isu($kini->keys()->all(), $mulai, $akhir->tanggal_cutoff->copy()->endOfDay());
            $perPsn = $this->perPsn($kini, $lalu, $psn, $isu);

            $d = [
                'periode' => [
                    'tahun' => $tahun, 'semester' => $semester, 'label' => self::label($tahun, $semester),
                    'mulai' => $mulai->translatedFormat('j F Y'), 'selesai' => $selesai->translatedFormat('j F Y'),
                    'akhir' => $akhir->kode, 'akhir_tanggal' => $akhir->tanggal_cutoff->translatedFormat('j F Y'),
                    'pembanding' => $pembanding?->kode, 'pembanding_tanggal' => $pembanding?->tanggal_cutoff->translatedFormat('j F Y'),
                    'lengkap' => $akhir->tanggal_cutoff->month === ($semester === 1 ? 6 : 12),
                    'jumlah_cutoff' => $cutoffs->count(),
                ],
                'angka' => $this->angka($akhir, $pembanding, $f),
                'tren' => $this->tren($cutoffs, $f),
                'perubahan' => $this->perubahan($perPsn, $cfg),
                'klaster' => $this->klaster($kini, $perPsn),
                'isu' => $this->ringkasIsu($isu, $akhir),
                'risiko' => $this->risiko($kini, $lalu->where('is_aktif', true)),
                'psn' => $perPsn->values()->all(),
            ];
            $d['pokok'] = $this->pokok($d);

            return $d;
        });
    }

    // ------------------------------------------------------------------ 1. kinerja utama awal vs akhir semester

    protected function angka(PeriodeCutoff $akhir, ?PeriodeCutoff $pembanding, FilterGlobal $f): array
    {
        $ambil = function (?PeriodeCutoff $c) use ($f) {
            if (! $c) {
                return null;
            }
            $kpi = collect($this->dashboard->kpi($c, $f))->keyBy('kode');
            $p = $this->dashboard->progres($c, $f);
            $status = collect($p['status_progres'])->keyBy('kode');
            $total = $p['P2']['total_psn'];
            $melapor = $total - ($status[StatusProgres::TanpaData->value]['jumlah'] ?? 0);

            return [
                'psn' => $total,
                'investasi' => $kpi['K2']['nilai'] ?? null,
                'fisik' => $p['P2']['realisasi_persen'],
                'deviasi' => $p['P2']['deviasi_pp'],
                'serapan' => $p['P3']['persen'],
                'ro' => $p['P4']['persen'],
                'on_track' => $total > 0 ? round(($status[StatusProgres::OnTrack->value]['jumlah'] ?? 0) / $total * 100, 1) : null,
                'kritis' => $kpi['K4']['nilai'] ?? null,
                'pelaporan' => $total > 0 ? round($melapor / $total * 100, 1) : null,
            ];
        };
        $a = $ambil($pembanding);
        $b = $ambil($akhir);
        $def = [
            ['psn', 'PSN aktif', 'PSN', 0, null],
            ['investasi', 'Indikasi pendanaan', 'Rp T', 1, null],
            ['fisik', 'Progres fisik rata-rata (K3)', '%', 1, 'naik'],
            ['deviasi', 'Deviasi progres terhadap rencana', 'pp', 1, 'naik'],
            ['serapan', 'Realisasi anggaran tahun berjalan', '%', 1, null],
            ['ro', 'KP/RO tercapai', '%', 1, 'naik'],
            ['on_track', 'PSN On Track', '%', 1, 'naik'],
            ['kritis', 'PSN kritis (K4)', 'PSN', 0, 'turun'],
            ['pelaporan', 'Kepatuhan pelaporan progres', '%', 1, 'naik'],
        ];

        return collect($def)->map(function ($x) use ($a, $b) {
            [$kunci, $label, $satuan, $desimal, $arahBaik] = $x;
            $awal = $a[$kunci] ?? null;
            $akhir = $b[$kunci] ?? null;
            $selisih = $awal !== null && $akhir !== null ? round($akhir - $awal, $desimal) : null;
            $penilaian = match (true) {
                $selisih === null || $arahBaik === null => null,
                abs($selisih) < 0.05 => 'TETAP',
                ($selisih > 0) === ($arahBaik === 'naik') => 'MEMBAIK',
                default => 'MEMBURUK',
            };

            return compact('kunci', 'label', 'satuan', 'desimal', 'awal', 'akhir', 'selisih', 'penilaian');
        })->all();
    }

    // ------------------------------------------------------------------ 2. tren bulanan dalam semester

    protected function tren(Collection $cutoffs, FilterGlobal $f): array
    {
        return $cutoffs->map(function (PeriodeCutoff $c) use ($f) {
            $p = $this->dashboard->progres($c, $f);
            $kpi = collect($this->dashboard->kpi($c, $f))->keyBy('kode');
            $status = collect($p['status_progres'])->pluck('jumlah', 'kode');
            $total = $p['P2']['total_psn'];

            return [
                'kode' => $c->kode, 'bulan' => $c->tanggal_cutoff->translatedFormat('M Y'),
                'rencana' => $p['P2']['rencana_persen'], 'realisasi' => $p['P2']['realisasi_persen'], 'deviasi' => $p['P2']['deviasi_pp'],
                'serapan' => $p['P3']['persen'], 'kritis' => $kpi['K4']['nilai'] ?? null, 'status' => $status->all(),
                'melapor' => $total - (int) ($status[StatusProgres::TanpaData->value] ?? 0), 'total' => $total,
            ];
        })->values()->all();
    }

    // ------------------------------------------------------------------ 3. perubahan status per PSN

    /** Baris per PSN aktif di akhir semester: posisi awal vs akhir dan isu semester. Urut kode PSN. */
    protected function perPsn(Collection $kini, Collection $lalu, Collection $psn, Collection $isu): Collection
    {
        $kodeStatus = DB::table('ref_status_psn')->pluck('kode', 'id');
        $namaStatus = DB::table('ref_status_psn')->pluck('nama', 'id');
        $isuPer = $isu->groupBy('psn_id');

        return $kini->map(function ($r) use ($lalu, $psn, $kodeStatus, $namaStatus, $isuPer) {
            $l = $lalu[$r->psn_id] ?? null;
            $sAwal = $l?->is_aktif ? $l->status_progres : null;
            $sAkhir = $r->status_progres;
            $perubahan = match (true) {
                $l === null || ! $l->is_aktif => 'BARU',
                ! isset(self::PERINGKAT[$sAwal], self::PERINGKAT[$sAkhir]) => 'TIDAK_TERBANDING',
                self::PERINGKAT[$sAkhir] < self::PERINGKAT[$sAwal] => 'MEMBAIK',
                self::PERINGKAT[$sAkhir] > self::PERINGKAT[$sAwal] => 'MEMBURUK',
                default => 'TETAP',
            };
            $pagu = (float) $r->pagu_rp;
            $angka = fn ($v) => $v !== null ? (float) $v : null;
            $i = $isuPer[$r->psn_id] ?? collect();
            $p = $psn[$r->psn_id] ?? null;

            return [
                'psn_id' => (int) $r->psn_id, 'kode' => $p->kode_psn ?? null, 'nama' => (string) ($p->nama ?? ''), 'klaster' => $p->klaster ?? null,
                'status_psn' => $namaStatus[$r->status_psn_id] ?? null,
                'selesai_semester' => ($kodeStatus[$r->status_psn_id] ?? null) === '1' && ($l === null || ($kodeStatus[$l->status_psn_id] ?? null) !== '1'),
                'status_awal' => $sAwal, 'status_akhir' => $sAkhir, 'perubahan' => $perubahan,
                'kritis_awal' => $l ? (bool) $l->is_kritis : null, 'kritis_akhir' => (bool) $r->is_kritis,
                'realisasi_awal' => $angka($l?->progres_realisasi_persen), 'realisasi_akhir' => $angka($r->progres_realisasi_persen),
                'rencana_akhir' => $angka($r->progres_rencana_persen), 'deviasi_akhir' => $angka($r->deviasi_pp),
                'kenaikan_fisik' => $l?->progres_realisasi_persen !== null && $r->progres_realisasi_persen !== null
                    ? round((float) $r->progres_realisasi_persen - (float) $l->progres_realisasi_persen, 1) : null,
                'pagu_miliar' => $pagu > 0 ? round($pagu / 1e9, 2) : null,
                'realisasi_anggaran_miliar' => $r->realisasi_anggaran_rp !== null ? round((float) $r->realisasi_anggaran_rp / 1e9, 2) : null,
                'serapan_persen' => $pagu > 0 && $r->realisasi_anggaran_rp !== null ? round((float) $r->realisasi_anggaran_rp / $pagu * 100, 1) : null,
                'risiko_awal' => $l?->risiko_level_maks, 'risiko_akhir' => $r->risiko_level_maks,
                'investasi_triliun' => round(DashboardService::investasiRp($r) / 1e12, 2),
                'isu_baru' => $i->where('baru', true)->count(), 'isu_selesai' => $i->where('selesai', true)->count(), 'isu_terbuka' => $i->where('terbuka', true)->count(),
                'klaster_id' => (int) $r->klaster_id,
            ];
        })->sortBy(fn ($b) => [$b['kode'] ?? '~', $b['nama']])->values();
    }

    protected function perubahan(Collection $perPsn, array $cfg): array
    {
        $n = (int) $cfg['daftar_top_n'];
        $memburuk = $perPsn->where('perubahan', 'MEMBURUK')
            ->sort(fn ($a, $b) => [self::PERINGKAT[$b['status_akhir']], $a['deviasi_akhir'] ?? 0, $a['nama']] <=> [self::PERINGKAT[$a['status_akhir']], $b['deviasi_akhir'] ?? 0, $b['nama']])->values();
        $membaik = $perPsn->where('perubahan', 'MEMBAIK')
            ->sort(fn ($a, $b) => [-($a['kenaikan_fisik'] ?? 0), $a['nama']] <=> [-($b['kenaikan_fisik'] ?? 0), $b['nama']])->values();
        $selesai = $perPsn->where('selesai_semester', true)->sort(fn ($a, $b) => [-$a['investasi_triliun'], $a['nama']] <=> [-$b['investasi_triliun'], $b['nama']])->values();
        $hitung = $perPsn->countBy('perubahan');

        return [
            'jumlah' => collect(['MEMBAIK', 'TETAP', 'MEMBURUK', 'TIDAK_TERBANDING', 'BARU'])->mapWithKeys(fn ($k) => [$k => (int) ($hitung[$k] ?? 0)])->all(),
            'masuk_kritis' => $perPsn->filter(fn ($b) => $b['kritis_akhir'] && $b['kritis_awal'] === false)->count(),
            'keluar_kritis' => $perPsn->filter(fn ($b) => ! $b['kritis_akhir'] && $b['kritis_awal'] === true)->count(),
            'memburuk' => $memburuk->take($n)->all(), 'jumlah_memburuk' => $memburuk->count(),
            'membaik' => $membaik->take($n)->all(), 'jumlah_membaik' => $membaik->count(),
            'selesai' => $selesai->take($n)->all(), 'jumlah_selesai' => $selesai->count(),
            'top_n' => $n,
        ];
    }

    // ------------------------------------------------------------------ 4. kinerja per klaster

    protected function klaster(Collection $kini, Collection $perPsn): array
    {
        $ref = DB::table('ref_klaster')->whereIn('kode', config('psn_dashboard.klaster_resmi'))->get(['id', 'kode', 'nama'])->keyBy('id');
        $baris = function (Collection $g, string $label, ?string $kode) {
            $pagu = $g->sum('pagu_miliar');
            $fisik = $g->whereNotNull('realisasi_akhir');

            return ['kode' => $kode, 'label' => $label, 'jumlah' => $g->count(),
                'sel' => collect(StatusProgres::cases())->mapWithKeys(fn ($s) => [$s->value => $g->where('status_akhir', $s->value)->count()])->all(),
                'fisik' => $fisik->isNotEmpty() ? round($fisik->avg('realisasi_akhir'), 1) : null,
                'serapan' => $pagu > 0 ? round($g->sum('realisasi_anggaran_miliar') / $pagu * 100, 1) : null,
                'membaik' => $g->where('perubahan', 'MEMBAIK')->count(), 'memburuk' => $g->where('perubahan', 'MEMBURUK')->count(),
                'kritis' => $g->where('kritis_akhir', true)->count()];
        };
        $per = $perPsn->groupBy('klaster_id');
        $hasil = DashboardService::urutDeterministik($ref->map(fn ($k, $id) => $baris($per[$id] ?? collect(), $k->nama, $k->kode))->values());
        $luar = $perPsn->reject(fn ($b) => $ref->has($b['klaster_id']));
        if ($luar->isNotEmpty()) {
            $hasil->push($baris($luar, 'Klaster belum sesuai di SIRENDA', null) + ['koreksi' => true]);
        }

        return ['baris' => $hasil->values()->all(), 'total' => $baris($perPsn, 'Total', null)];
    }

    // ------------------------------------------------------------------ 5. isu & hambatan

    /** Isu PSN terpilih: baru dicatat dalam semester, selesai dalam semester, atau masih terbuka. Kategori = aturan hambatan. */
    protected function isu(array $psnIds, CarbonImmutable $mulai, \DateTimeInterface $sampai): Collection
    {
        $kat = config('psn_dashboard.pelaksanaan.kategori_isu');

        return DB::table('isu')->whereIn('psn_id', $psnIds)->whereNull('deleted_at')
            ->where(fn ($q) => $q->where('status', '<>', 'SELESAI')
                ->orWhereBetween('created_at', [$mulai, $sampai])
                ->orWhereBetween('tanggal_selesai', [$mulai->toDateString(), $sampai->format('Y-m-d')]))
            ->orderBy('id')->get(['id', 'psn_id', 'uraian', 'kebutuhan_dukungan', 'status', 'tenggat', 'tanggal_selesai', 'created_at'])
            ->map(function ($i) use ($kat, $mulai, $sampai) {
                $kode = 'LAINNYA';
                foreach ($kat as $k => $c) {
                    if (preg_match($c['pola'], $i->uraian.' '.$i->kebutuhan_dukungan)) {
                        $kode = $k;
                        break;
                    }
                }
                $dibuat = $i->created_at ? CarbonImmutable::parse($i->created_at) : null;

                return ['id' => (int) $i->id, 'psn_id' => (int) $i->psn_id, 'kategori' => $kode,
                    'baru' => $dibuat !== null && $dibuat->betweenIncluded($mulai, $sampai),
                    'selesai' => $i->status === 'SELESAI' && $i->tanggal_selesai !== null && $i->tanggal_selesai >= $mulai->toDateString() && $i->tanggal_selesai <= $sampai->format('Y-m-d'),
                    'terbuka' => $i->status !== 'SELESAI',
                    'lewat_tenggat' => $i->status !== 'SELESAI' && $i->tenggat !== null && $i->tenggat <= $sampai->format('Y-m-d')];
            });
    }

    protected function ringkasIsu(Collection $isu, PeriodeCutoff $akhir): array
    {
        $label = collect(config('psn_dashboard.pelaksanaan.kategori_isu'))->map(fn ($k) => $k['label'])
            ->put('LAINNYA', config('psn_dashboard.pelaksanaan.kategori_isu_lainnya'));
        $kategori = $label->map(fn ($l, $kode) => ['kode' => $kode, 'label' => $l,
            'baru' => $isu->where('kategori', $kode)->where('baru', true)->count(),
            'selesai' => $isu->where('kategori', $kode)->where('selesai', true)->count(),
            'terbuka' => $isu->where('kategori', $kode)->where('terbuka', true)->count(),
            'psn' => $isu->where('kategori', $kode)->where('terbuka', true)->pluck('psn_id')->unique()->count()])
            ->filter(fn ($b) => $b['baru'] + $b['selesai'] + $b['terbuka'] > 0)
            ->sort(fn ($a, $b) => [$a['kode'] === 'LAINNYA', -$a['terbuka'], -$a['baru'], $a['label']] <=> [$b['kode'] === 'LAINNYA', -$b['terbuka'], -$b['baru'], $b['label']])
            ->values();
        $baru = $isu->where('baru', true)->count();
        $selesai = $isu->where('selesai', true)->count();

        return ['kategori' => $kategori->all(), 'baru' => $baru, 'selesai' => $selesai,
            'terbuka' => $isu->where('terbuka', true)->count(), 'lewat_tenggat' => $isu->where('lewat_tenggat', true)->count(),
            'psn_terbuka' => $isu->where('terbuka', true)->pluck('psn_id')->unique()->count(),
            // Tingkat penyelesaian semester: isu selesai ÷ (isu selesai + isu masih terbuka) dalam cakupan semester.
            'penyelesaian_persen' => $selesai + $isu->where('terbuka', true)->count() > 0 ? round($selesai / ($selesai + $isu->where('terbuka', true)->count()) * 100, 1) : null,
            'per_tanggal' => now()->translatedFormat('j F Y')];
    }

    // ------------------------------------------------------------------ 6. profil risiko

    protected function risiko(Collection $kini, Collection $lalu): array
    {
        $level = array_reverse(array_keys(config('psn_dashboard.risiko.level')));
        $hitung = fn (Collection $g) => collect($level)->mapWithKeys(fn ($l) => [$l => $g->where('risiko_level_maks', $l)->count()])
            ->put('Belum dinilai', $g->whereNull('risiko_level_maks')->count())->all();

        return ['awal' => $lalu->isNotEmpty() ? $hitung($lalu) : null, 'akhir' => $hitung($kini)];
    }

    // ------------------------------------------------------------------ pokok-pokok

    protected function pokok(array $d): array
    {
        $n = fn ($v, $dg = 1) => $v === null ? '–' : number_format((float) $v, $dg, ',', '.');
        $a = collect($d['angka'])->keyBy('kunci');
        $per = $d['periode'];
        $banding = fn (string $k, string $satuan) => $a[$k]['selisih'] === null ? ''
            : ' ('.($a[$k]['selisih'] > 0 ? 'naik ' : ($a[$k]['selisih'] < 0 ? 'turun ' : 'tetap')).($a[$k]['selisih'] != 0 ? $n(abs($a[$k]['selisih']), $a[$k]['desimal']).' '.$satuan : '').' dibanding akhir semester sebelumnya)';
        $hasil = [];

        $hasil[] = "Pada {$per['label']} (posisi data cut-off {$per['akhir_tanggal']}) terdapat {$n($a['psn']['akhir'], 0)} PSN aktif dengan indikasi pendanaan Rp {$n($a['investasi']['akhir'])} triliun.";
        if ($a['fisik']['akhir'] !== null) {
            $hasil[] = "Progres fisik rata-rata mencapai {$n($a['fisik']['akhir'])}%{$banding('fisik', 'pp')}, dengan deviasi terhadap rencana {$n($a['deviasi']['akhir'])} pp.";
        }
        if ($a['serapan']['akhir'] !== null) {
            $hasil[] = "Realisasi anggaran tahun {$per['tahun']} sebesar {$n($a['serapan']['akhir'])}% dari pagu.";
        }
        $p = $d['perubahan'];
        $hasil[] = "Dibanding akhir semester sebelumnya, {$n($p['jumlah']['MEMBAIK'], 0)} PSN membaik status progresnya, {$n($p['jumlah']['MEMBURUK'], 0)} PSN memburuk, dan {$n($p['jumlah']['TETAP'], 0)} PSN tetap.";
        $hasil[] = "{$n($a['kritis']['akhir'], 0)} PSN berstatus kritis (terlambat atau risiko tinggi){$banding('kritis', 'PSN')}; {$n($p['masuk_kritis'], 0)} PSN baru masuk dan {$n($p['keluar_kritis'], 0)} PSN keluar dari kategori kritis.";
        if ($p['jumlah_selesai'] > 0) {
            $hasil[] = "{$n($p['jumlah_selesai'], 0)} PSN berstatus selesai pada semester ini.";
        }
        $i = $d['isu'];
        $hasil[] = "Selama semester tercatat {$n($i['baru'], 0)} isu baru dan {$n($i['selesai'], 0)} isu diselesaikan; {$n($i['terbuka'], 0)} isu masih terbuka pada {$n($i['psn_terbuka'], 0)} PSN".($i['lewat_tenggat'] ? ", {$n($i['lewat_tenggat'], 0)} di antaranya melewati tenggat." : '.');
        if ($a['pelaporan']['akhir'] !== null) {
            $hasil[] = "Kepatuhan pelaporan progres pada akhir semester {$n($a['pelaporan']['akhir'])}% PSN aktif.";
        }

        return $hasil;
    }
}
