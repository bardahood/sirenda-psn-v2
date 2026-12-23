<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\PeriodeCutoff;
use App\Services\CriticalPathDashboardService;
use App\Services\DashboardService;
use App\Services\EwsService;
use App\Services\IkhtisarPortofolioService;
use App\Services\ManfaatDampakService;
use App\Services\PemantauanPelaksanaanService;
use App\Services\RingkasanPimpinanService;
use App\Support\Dashboard\FilterGlobal;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Endpoint panel Ringkasan Eksekutif. Semua menerima filter global yang sama dan
 * mengembalikan { data, meta: { cutoff, sebelumnya, filter } }.
 */
class DashboardController extends Controller
{
    public function __construct(protected DashboardService $dashboard) {}

    public function kpi(Request $r): JsonResponse
    {
        return $this->jawab($r, fn ($c, $f) => $this->dashboard->kpi($c, $f));
    }

    /** GET /api/v1/dashboard/kpi-tren -- K1-K4 per cut-off terbit (sparkline). */
    public function kpiTren(Request $r): JsonResponse
    {
        return $this->jawab($r, fn ($c, $f) => $this->dashboard->kpiTren($c, $f));
    }

    /** GET /api/v1/dashboard/dp-proyek -- proyek klaster Direktif Presiden untuk timeline. */
    public function dpProyek(Request $r): JsonResponse
    {
        return $this->jawab($r, fn ($c, $f) => $this->dashboard->dpProyek($c, $f));
    }

    public function distribusi(Request $r): JsonResponse
    {
        $r->validate(['dim' => ['required', Rule::in(['klaster', 'direktorat', 'provinsi', 'dana', 'pulau', 'komposisi_dana'])]], ['dim.*' => 'Parameter dim harus klaster, direktorat, provinsi, dana, pulau, atau komposisi_dana.']);

        return $this->jawab($r, fn ($c, $f) => $this->dashboard->distribusi($c, $f, $r->query('dim')));
    }

    public function progres(Request $r): JsonResponse
    {
        return $this->jawab($r, fn ($c, $f) => $this->dashboard->progres($c, $f));
    }

    public function tren(Request $r): JsonResponse
    {
        return $this->jawab($r, fn ($c, $f) => $this->dashboard->tren($c, $f));
    }

    public function roKritis(Request $r): JsonResponse
    {
        $r->validate(['limit' => ['nullable', 'integer', 'min:1', 'max:50']]);

        return $this->jawab($r, fn ($c, $f) => $this->dashboard->roKritis($c, $f, (int) $r->query('limit', 10)));
    }

    public function tahapan(Request $r): JsonResponse
    {
        return $this->jawab($r, fn ($c, $f) => $this->dashboard->tahapan($c, $f));
    }

    public function statusData(Request $r): JsonResponse
    {
        return $this->jawab($r, fn ($c, $f) => $this->dashboard->statusData($c, $f));
    }

    public function trisula(Request $r): JsonResponse
    {
        return $this->jawab($r, fn ($c, $f) => $this->dashboard->trisula($c, $f));
    }

    public function timelineDp(Request $r): JsonResponse
    {
        return $this->jawab($r, fn ($c, $f) => $this->dashboard->timelineDirektifPresiden($c, $f));
    }

    /** GET /api/v1/dashboard/ikhtisar -- seluruh panel Ikhtisar Portofolio dalam satu permintaan. */
    public function ikhtisar(Request $r, IkhtisarPortofolioService $ikhtisar): JsonResponse
    {
        return $this->jawab($r, fn ($c, $f) => $ikhtisar->ringkasan($c, $f));
    }

    /** GET /api/v1/dashboard/pelaksanaan -- seluruh panel Pemantauan Pelaksanaan dalam satu permintaan. */
    public function pelaksanaan(Request $r, PemantauanPelaksanaanService $pelaksanaan): JsonResponse
    {
        return $this->jawab($r, fn ($c, $f) => $pelaksanaan->ringkasan($c, $f));
    }

    /** GET /api/v1/dashboard/manfaat -- seluruh panel Manfaat & Dampak dalam satu permintaan. */
    public function manfaat(Request $r, ManfaatDampakService $manfaat): JsonResponse
    {
        return $this->jawab($r, fn ($c, $f) => $manfaat->ringkasan($c, $f));
    }

    /** GET /api/v1/dashboard/ews -- Peringatan Dini (EWS 4 level) & KPI Waktu dalam satu permintaan. */
    public function ews(Request $r, EwsService $ews): JsonResponse
    {
        return $this->jawab($r, fn ($c, $f) => $ews->ringkasan($c, $f));
    }

    /** GET /api/v1/dashboard/critical-path -- status critical path pelaksanaan & isu penghambat (butir 8 notulensi). */
    public function criticalPath(Request $r, CriticalPathDashboardService $cp): JsonResponse
    {
        return $this->jawab($r, fn ($c, $f) => $cp->ringkasan($c, $f));
    }

    /** GET /api/v1/dashboard/pimpinan -- Ringkasan Pimpinan satu layar untuk top level (butir 15 notulensi). */
    public function pimpinan(Request $r, RingkasanPimpinanService $pimpinan): JsonResponse
    {
        return $this->jawab($r, fn ($c, $f) => $pimpinan->ringkasan($c, $f));
    }

    public function aktivitas(Request $r): JsonResponse
    {
        return response()->json(['data' => $this->dashboard->aktivitas(), 'meta' => ['cutoff' => null, 'filter' => []]]);
    }

    protected function jawab(Request $r, \Closure $hitung): JsonResponse
    {
        $f = FilterGlobal::fromRequest($r);
        $c = $this->dashboard->cutoff($f);

        return response()->json([
            'data' => $c ? $hitung($c, $f) : null,
            'meta' => [
                'cutoff' => $c ? $this->cutoffMeta($c) : null,
                'sebelumnya' => $c?->sebelumnya()?->kode,
                'filter' => $f->toArray(),
                'pesan' => $c ? null : 'Belum ada cut-off yang diterbitkan.',
            ],
        ]);
    }

    protected function cutoffMeta(PeriodeCutoff $c): array
    {
        return ['kode' => $c->kode, 'tanggal' => $c->tanggal_cutoff->toDateString(), 'diterbitkan_at' => $c->diterbitkan_at?->toIso8601String()];
    }
}
