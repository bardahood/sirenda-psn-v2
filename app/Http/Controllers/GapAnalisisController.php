<?php

namespace App\Http\Controllers;

use App\Exports\GapAnalisisExport;
use App\Models\GapAnalisis;
use App\Models\PeriodeCutoff;
use App\Models\Psn;
use App\Models\TrisulaKolomGap;
use App\Services\GapAnalisisService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Facades\Excel;

/**
 * Menu Evaluasi → Gap Analisis & Capaian Trisula (docs/gap-analisis.md): daftar PSN dengan rasio RO, anggaran,
 * dan indikator Trisula per cut-off, serta isian analisis per PSN. PSN di luar cakupan → 404 (global scope);
 * perubahan tercatat di audit_log (Auditable).
 */
class GapAnalisisController extends Controller
{
    public function __construct(protected GapAnalisisService $layanan) {}

    public function index(Request $r)
    {
        [$c, $f] = $this->konteks($r);
        $daftar = $c ? $this->layanan->daftar($c) : collect();
        $baris = $this->saring($daftar, $f);

        return view('evaluasi.gap.index', [
            'cutoff' => $c, 'daftarCutoff' => $this->layanan->daftarCutoff(), 'filter' => $f, 'baris' => $baris,
            'halRo' => $this->halaman($r, $baris, 'hal_ro', 'h-gap-ro'), 'halTrisula' => $this->halaman($r, $baris, 'hal_trisula', 'h-gap-tr'),
            'ringkasan' => $this->layanan->ringkasan($baris), 'cfg' => config('psn_dashboard.gap_analisis'),
            'tahunTrisula' => $daftar->first()['trisula']['tahun'] ?? $c?->tanggal_cutoff?->year,
            'klaster' => $daftar->pluck('klaster')->filter()->unique()->sort()->values(),
        ]);
    }

    public function ekspor(Request $r)
    {
        [$c, $f] = $this->konteks($r);
        abort_unless($c, 404, 'Belum ada cut-off terbit.');
        $baris = $this->saring($this->layanan->daftar($c), $f);

        return Excel::download(new GapAnalisisExport($baris, $this->layanan, $c), "gap-analisis-trisula_{$c->kode}_".now()->format('Ymd').'.xlsx');
    }

    public function show(Request $r, Psn $psn)
    {
        [$c] = $this->konteks($r);
        abort_unless($c, 404, 'Belum ada cut-off terbit.');
        $b = $this->layanan->satu($c, $psn->id) ?? abort(404, 'PSN tidak tercatat pada cut-off ini.');

        return view('evaluasi.gap.show', [
            'psn' => $psn, 'b' => $b, 'cutoff' => $c, 'daftarCutoff' => $this->layanan->daftarCutoff(), 'cfg' => config('psn_dashboard.gap_analisis'),
            'ro' => $this->layanan->rincianRo($c, $psn->id), 'trisula' => $this->layanan->indikatorTrisula([$psn->id], $b['trisula']['tahun']),
            'narasi' => $this->layanan->narasi($b), 'boleh' => GapAnalisis::bolehDiubah($r->user(), $psn->id),
        ]);
    }

    public function simpan(Request $r, Psn $psn): RedirectResponse
    {
        abort_unless(GapAnalisis::bolehDiubah($r->user(), $psn->id), 403);
        $cfg = config('psn_dashboard.gap_analisis');
        $c = PeriodeCutoff::where('status', 'TERBIT')->whereKey($r->integer('periode_cutoff_id'))->first() ?? abort(422, 'Cut-off tidak valid.');
        $this->layanan->satu($c, $psn->id) ?? abort(404);
        $teks = ['nullable', 'string', 'max:'.$cfg['teks_maks']];
        $d = $r->validate(array_fill_keys(array_keys($cfg['isian']), $teks) + [
            'kolom' => ['nullable', 'array'],
            'kolom.*' => ['nullable', Rule::in(array_merge(['OTOMATIS', 'ABAIKAN'], array_keys($cfg['trisula_kolom'])))],
        ]);

        DB::transaction(function () use ($d, $cfg, $c, $psn) {
            $isi = collect(array_keys($cfg['isian']))->mapWithKeys(fn ($k) => [$k => filled($d[$k] ?? null) ? trim($d[$k]) : null]);
            $baris = GapAnalisis::where('psn_id', $psn->id)->where('periode_cutoff_id', $c->id)->first();
            if ($isi->filter()->isEmpty()) {
                $baris?->delete();
            } else {
                ($baris ?? new GapAnalisis(['psn_id' => $psn->id, 'periode_cutoff_id' => $c->id]))->fill($isi->all())->save();
            }
            $this->simpanKolom($psn, $d['kolom'] ?? []);
        });

        return redirect()->route('evaluasi.gap.show', ['psn' => $psn->id, 'cutoff' => $c->kode])->with('status', 'Isian gap analisis disimpan.');
    }

    /** Koreksi kolom Trisula per indikator (hanya indikator milik PSN ini yang ber-legacy_id). */
    protected function simpanKolom(Psn $psn, array $kolom): void
    {
        $legacy = DB::table('trisula')->where('psn_id', $psn->id)->whereNull('deleted_at')->whereNotNull('legacy_id')
            ->whereIn('id', array_keys($kolom) ?: [0])->pluck('legacy_id', 'id');
        foreach ($legacy as $id => $lid) {
            $pilih = $kolom[$id] ?? 'OTOMATIS';
            $ada = TrisulaKolomGap::where('trisula_legacy_id', $lid)->first();
            if ($pilih === 'OTOMATIS' || $pilih === null) {
                $ada?->delete();
            } elseif ($ada?->kolom !== $pilih) {
                ($ada ?? new TrisulaKolomGap(['trisula_legacy_id' => $lid]))->fill(['kolom' => $pilih])->save();
            }
        }
    }

    /** @return array{0: ?PeriodeCutoff, 1: array} */
    protected function konteks(Request $r): array
    {
        $f = $r->validate([
            'cutoff' => ['nullable', 'string', 'max:20'],
            'klaster' => ['nullable', 'string', 'max:200'],
            'q' => ['nullable', 'string', 'max:100'],
            'isian' => ['nullable', Rule::in(['SUDAH', 'BELUM'])],
            'gap' => ['nullable', Rule::in(array_keys(config('psn_dashboard.gap_analisis.kategori')))],
        ]);
        $r->validate(['hal_ro' => ['nullable', 'integer', 'min:1'], 'hal_trisula' => ['nullable', 'integer', 'min:1']]);
        $c = $this->layanan->cutoff($f['cutoff'] ?? null);
        if (($f['cutoff'] ?? null) && ! $c) {
            abort(404, 'Cut-off tidak ditemukan atau belum terbit.');
        }

        return [$c, $f];
    }

    /** Paginasi satu tabel; tiap tabel memakai parameter halaman sendiri sehingga tidak saling mengubah. */
    protected function halaman(Request $r, Collection $baris, string $nama, string $jangkar): LengthAwarePaginator
    {
        $per = (int) config('psn_dashboard.gap_analisis.per_halaman');
        $hal = LengthAwarePaginator::resolveCurrentPage($nama);
        $hal = min(max(1, $hal), max(1, (int) ceil($baris->count() / $per)));

        return (new LengthAwarePaginator($baris->forPage($hal, $per)->values(), $baris->count(), $per, $hal,
            ['path' => $r->url(), 'query' => $r->query(), 'pageName' => $nama]))->fragment($jangkar);
    }

    protected function saring(Collection $daftar, array $f): Collection
    {
        return $daftar
            ->when($f['klaster'] ?? null, fn ($c, $v) => $c->where('klaster', $v))
            ->when($f['isian'] ?? null, fn ($c, $v) => $c->where('terisi', $v === 'SUDAH'))
            ->when($f['gap'] ?? null, fn ($c, $v) => $c->filter(fn ($b) => $b['ro']['kategori'] === $v || $b['anggaran']['kategori'] === $v))
            ->when($f['q'] ?? null, fn ($c, $v) => $c->filter(fn ($b) => str_contains(mb_strtolower($b['nama'].' '.$b['kode'].' '.$b['sub_proyek']), mb_strtolower($v))))
            ->values();
    }
}
