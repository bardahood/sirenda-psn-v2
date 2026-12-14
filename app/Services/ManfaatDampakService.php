<?php

namespace App\Services;

use App\Models\PeriodeCutoff;
use App\Support\Dashboard\FilterGlobal;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Manfaat & Dampak PSN (konsep §6.11.5 KPI Manfaat, §6.11.6 KPI Dampak, BR-07).
 *
 * Manfaat = capaian realisasi terhadap target tahunan indikator Trisula (trisula_target periode TAHUNAN) dan penerima manfaat.
 * Capaian per indikator dibatasi config matriks.manfaat_capaian_maks, lalu dirata-rata (per PSN, per kategori, atau portofolio).
 * Dampak = isian dampak_psn terbaru per PSN (tahun <= tahun cut-off): dampak ekonomi/sosial, kontribusi nasional,
 * keterkaitan prioritas wilayah, tenaga kerja, dan hasil sampling penilaian manfaat.
 *
 * Himpunan PSN = PSN aktif snapshot cut-off yang lolos filter global; data manfaat & dampak dibaca dari tabel terkini.
 */
class ManfaatDampakService
{
    public function __construct(protected DashboardService $dashboard) {}

    // ------------------------------------------------------------------ capaian per indikator

    /**
     * Baris indikator manfaat (Trisula + penerima manfaat) dengan target/realisasi tahunan.
     *
     * @return Collection<int, object> psn_id, id, jenis (TRISULA|PENERIMA), kategori_id, target, realisasi, capaian (null bila belum dapat dihitung)
     */
    public function indikator(array $psnIds, int $tahun): Collection
    {
        if ($psnIds === []) {
            return collect();
        }
        $trisula = DB::table('trisula as t')
            ->leftJoin('trisula_target as g', fn ($j) => $j->on('g.trisula_id', '=', 't.id')->where('g.tahun', $tahun)->where('g.periode', 'TAHUNAN'))
            ->whereIn('t.psn_id', $psnIds)->whereNull('t.deleted_at')
            ->get(['t.psn_id', 't.id', 't.kategori_id', 'g.target', 'g.realisasi'])->each(fn ($r) => $r->jenis = 'TRISULA');
        $penerima = DB::table('penerima_manfaat as m')
            ->leftJoin('penerima_manfaat_target as g', fn ($j) => $j->on('g.penerima_manfaat_id', '=', 'm.id')->where('g.tahun', $tahun))
            ->whereIn('m.psn_id', $psnIds)->whereNull('m.deleted_at')
            ->get(['m.psn_id', 'm.id', 'g.target', 'g.realisasi'])->each(function ($r) {
                $r->jenis = 'PENERIMA';
                $r->kategori_id = null;
            });
        $maks = (float) config('psn_dashboard.matriks.manfaat_capaian_maks');

        return $trisula->concat($penerima)->each(function ($r) use ($maks) {
            $r->capaian = (float) $r->target > 0 && $r->realisasi !== null ? min($maks, (float) $r->realisasi / (float) $r->target * 100) : null;
        })->values();
    }

    /** Rata-rata capaian indikator berdata (1 desimal) atau null. */
    public static function rerata(Collection $indikator): ?float
    {
        $berdata = $indikator->whereNotNull('capaian');

        return $berdata->isEmpty() ? null : round($berdata->avg('capaian'), 1);
    }

    /** Nada badge capaian manfaat: ON_TRACK (baik) / BERISIKO (waspada) / TERLAMBAT (rendah) / TANPA_DATA. */
    public static function nada(?float $capaian): string
    {
        $cfg = config('psn_dashboard.matriks');

        return match (true) {
            $capaian === null => 'TANPA_DATA',
            $capaian >= $cfg['manfaat_baik_min'] => 'ON_TRACK',
            $capaian >= $cfg['manfaat_waspada_min'] => 'BERISIKO',
            default => 'TERLAMBAT',
        };
    }

    /**
     * Tahun data manfaat untuk agregat portofolio: tahun terbaru <= tahun cut-off yang sudah memiliki realisasi.
     * Bila belum ada realisasi sama sekali, dipakai tahun cut-off.
     */
    public function tahunData(array $psnIds, int $tahunCutoff): int
    {
        if ($psnIds === []) {
            return $tahunCutoff;
        }
        $t = DB::table('trisula_target as g')->join('trisula as t', 't.id', '=', 'g.trisula_id')
            ->whereIn('t.psn_id', $psnIds)->whereNull('t.deleted_at')->where('g.periode', 'TAHUNAN')
            ->whereNotNull('g.realisasi')->where('g.target', '>', 0)->where('g.tahun', '<=', $tahunCutoff)->max('g.tahun');
        $p = DB::table('penerima_manfaat_target as g')->join('penerima_manfaat as m', 'm.id', '=', 'g.penerima_manfaat_id')
            ->whereIn('m.psn_id', $psnIds)->whereNull('m.deleted_at')
            ->whereNotNull('g.realisasi')->where('g.target', '>', 0)->where('g.tahun', '<=', $tahunCutoff)->max('g.tahun');

        return (int) (max((int) $t, (int) $p) ?: $tahunCutoff);
    }

    // ------------------------------------------------------------------ ringkasan dashboard

    public function ringkasan(PeriodeCutoff $c, FilterGlobal $f): array
    {
        return $this->dashboard->cacheIkhtisar('manfaat.v1', $c, $f, function () use ($c, $f) {
            $aktif = $this->dashboard->baris($c, $f)->where('is_aktif', true)->values();
            $ids = $aktif->pluck('psn_id')->map(fn ($v) => (int) $v)->all();
            $tahunCutoff = $c->tanggal_cutoff->year;
            $tahun = $this->tahunData($ids, $tahunCutoff);
            $ind = $this->indikator($ids, $tahun);
            $perPsn = $ind->groupBy('psn_id');
            $dampak = $this->dampakTerbaru($ids, $tahunCutoff);
            $nama = DB::table('psn')->whereIn('id', $ids)->pluck('nama', 'id');

            $psn = $aktif->map(function ($r) use ($perPsn, $dampak, $nama) {
                $g = $perPsn[$r->psn_id] ?? collect();
                $capaian = self::rerata($g);

                return [
                    'psn_id' => (int) $r->psn_id, 'nama' => (string) ($nama[$r->psn_id] ?? ''), 'klaster_id' => (int) $r->klaster_id,
                    'indikator' => $g->count(), 'capaian' => $capaian, 'nada' => self::nada($capaian),
                    'trisula' => self::rerata($g->where('jenis', 'TRISULA')), 'penerima' => self::rerata($g->where('jenis', 'PENERIMA')),
                    'penilaian' => $dampak[$r->psn_id]->penilaian_manfaat ?? null,
                ];
            });

            return [
                'tahun' => $tahun,
                'tahun_cutoff' => $tahunCutoff,
                'kpi' => $this->kpi($ind, $psn, $dampak, count($ids)),
                'kategori' => $this->perKategori($ind),
                'sebaran' => $this->sebaran($psn),
                'dampak' => $this->ringkasDampak($dampak, count($ids)),
                'terendah' => $psn->whereNotNull('capaian')->sort(fn ($a, $b) => [$a['capaian'], $a['nama']] <=> [$b['capaian'], $b['nama']])
                    ->take(config('psn_dashboard.manfaat_dampak.terendah_top_n'))->values()->all(),
                'klaster' => $this->perKlaster($psn, $dampak),
                'ambang' => ['baik' => config('psn_dashboard.matriks.manfaat_baik_min'), 'waspada' => config('psn_dashboard.matriks.manfaat_waspada_min'),
                    'maks' => config('psn_dashboard.matriks.manfaat_capaian_maks')],
            ];
        });
    }

    /** Isian dampak terbaru per PSN (tahun <= tahun cut-off; baris terbaru bila ganda). @return Collection<int, object> keyed psn_id */
    public function dampakTerbaru(array $psnIds, int $tahunMaks): Collection
    {
        if ($psnIds === []) {
            return collect();
        }

        return DB::table('dampak_psn')->whereIn('psn_id', $psnIds)->whereNull('deleted_at')->where('tahun', '<=', $tahunMaks)
            ->orderBy('psn_id')->orderByDesc('tahun')->orderByDesc('id')->get()
            ->unique('psn_id')->keyBy('psn_id');
    }

    protected function kpi(Collection $ind, Collection $psn, Collection $dampak, int $aktif): array
    {
        $blok = fn (Collection $g) => ['capaian' => self::rerata($g), 'indikator' => $g->count(), 'berdata' => $g->whereNotNull('capaian')->count(),
            'psn' => $g->pluck('psn_id')->unique()->count(), 'nada' => self::nada(self::rerata($g))];
        $berdata = $psn->whereNotNull('capaian');

        return [
            'aktif' => $aktif,
            'trisula' => $blok($ind->where('jenis', 'TRISULA')),
            'penerima' => $blok($ind->where('jenis', 'PENERIMA')),
            'psn_baik' => ['jumlah' => $berdata->where('nada', 'ON_TRACK')->count(), 'berdata' => $berdata->count()],
            'psn_dampak' => ['jumlah' => $dampak->count(), 'aktif' => $aktif],
            'tenaga_kerja' => [
                'konstruksi' => (int) $dampak->sum('tenaga_kerja_konstruksi'), 'operasi' => (int) $dampak->sum('tenaga_kerja_operasi'),
                'psn' => $dampak->filter(fn ($d) => $d->tenaga_kerja_konstruksi !== null || $d->tenaga_kerja_operasi !== null)->count(),
            ],
        ];
    }

    /** Capaian Trisula per kategori (Kemiskinan, Pertumbuhan Ekonomi, SDM) sesuai urutan ref_kode KTAC; tanpa kategori di akhir. */
    protected function perKategori(Collection $ind): array
    {
        $tri = $ind->where('jenis', 'TRISULA');
        $ref = DB::table('ref_kode')->where('tipe', 'KTAC')->orderBy('urutan')->orderBy('kode')->get(['id', 'kode', 'nama']);
        $baris = $ref->map(fn ($k) => ['kode' => $k->kode, 'label' => $k->nama] + $this->blokKategori($tri->where('kategori_id', $k->id)));
        $tanpa = $tri->reject(fn ($r) => $ref->contains('id', $r->kategori_id));
        if ($tanpa->isNotEmpty()) {
            $baris->push(['kode' => 'TANPA', 'label' => 'Tanpa kategori'] + $this->blokKategori($tanpa));
        }

        return $baris->values()->all();
    }

    protected function blokKategori(Collection $g): array
    {
        $capaian = self::rerata($g);

        return ['indikator' => $g->count(), 'berdata' => $g->whereNotNull('capaian')->count(), 'psn' => $g->pluck('psn_id')->unique()->count(),
            'capaian' => $capaian, 'nada' => self::nada($capaian)];
    }

    /** Sebaran PSN aktif menurut kelas capaian manfaat (urutan tetap). */
    protected function sebaran(Collection $psn): array
    {
        $kelas = [
            'ON_TRACK' => ['Baik', fn ($p) => $p['nada'] === 'ON_TRACK'],
            'BERISIKO' => ['Perlu perhatian', fn ($p) => $p['nada'] === 'BERISIKO'],
            'TERLAMBAT' => ['Rendah', fn ($p) => $p['nada'] === 'TERLAMBAT'],
            'BELUM' => ['Belum ada realisasi', fn ($p) => $p['capaian'] === null && $p['indikator'] > 0],
            'TANPA_DATA' => ['Belum ada indikator manfaat', fn ($p) => $p['indikator'] === 0],
        ];

        return collect($kelas)->map(fn ($k, $kode) => ['kode' => $kode, 'label' => $k[0], 'jumlah' => $psn->filter($k[1])->count()])->values()->all();
    }

    protected function ringkasDampak(Collection $dampak, int $aktif): array
    {
        $isi = fn (string $kolom) => $dampak->filter(fn ($d) => $d->{$kolom} !== null && trim((string) $d->{$kolom}) !== '')->count();
        $penilaian = config('psn_dashboard.manfaat_dampak.penilaian');

        return [
            'aktif' => $aktif,
            'aspek' => collect(config('psn_dashboard.manfaat_dampak.aspek'))->map(fn ($label, $kolom) => ['kode' => $kolom, 'label' => $label, 'jumlah' => $isi($kolom)])->values()->all(),
            'penilaian' => collect($penilaian)->map(fn ($label, $kode) => ['kode' => $kode, 'label' => $label, 'jumlah' => $dampak->where('penilaian_manfaat', $kode)->count()])
                ->push(['kode' => 'BELUM', 'label' => 'Belum dinilai', 'jumlah' => $aktif - $dampak->filter(fn ($d) => isset($penilaian[$d->penilaian_manfaat ?? '']))->count()])
                ->values()->all(),
        ];
    }

    /** Capaian manfaat per klaster resmi (jumlah PSN menurun, nama menaik). */
    protected function perKlaster(Collection $psn, Collection $dampak): array
    {
        $nama = DB::table('ref_klaster')->pluck('nama', 'id');
        $baris = $psn->groupBy('klaster_id')->map(function ($g, $id) use ($nama, $dampak) {
            $berdata = $g->whereNotNull('capaian');
            $capaian = $berdata->isEmpty() ? null : round($berdata->avg('capaian'), 1);

            return ['id' => $id ?: null, 'label' => $nama[$id] ?? 'Tanpa klaster', 'jumlah' => $g->count(), 'berdata' => $berdata->count(),
                'capaian' => $capaian, 'nada' => self::nada($capaian), 'dampak' => $g->filter(fn ($p) => $dampak->has($p['psn_id']))->count()];
        });

        return DashboardService::urutDeterministik($baris->values())->take(config('psn_dashboard.manfaat_dampak.klaster_top_n'))->values()->all();
    }
}
