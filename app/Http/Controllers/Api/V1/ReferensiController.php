<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\StatusProgres;
use App\Http\Controllers\Controller;
use App\Models\PeriodeCutoff;
use App\Models\Psn;
use App\Services\DashboardService;
use App\Support\Dashboard\KamusIndikator;
use App\Support\Referensi\Kementerian;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class ReferensiController extends Controller
{
    /** Opsi filter global -- seluruhnya dari tabel referensi (ref_*) dan cut-off terbit. */
    public function filterOpsi(): JsonResponse
    {
        $opsi = Cache::remember('psn_dashboard:filter-opsi', 600, fn () => [
            'provinsi' => DB::table('ref_wilayah')->where('level', 1)->orderBy('nama')->get(['kode as nilai', 'nama as label']),
            // 14 klaster PSN resmi SIRENDA (config klaster_resmi), bukan seluruh master KLST.
            'klaster' => DB::table('ref_klaster')->where('is_aktif', true)->whereIn('kode', config('psn_dashboard.klaster_resmi'))
                ->orderByRaw("CASE WHEN kode = 'DP' THEN 0 ELSE 1 END")->orderByRaw("CAST(REPLACE(kode, 'R.', '') AS UNSIGNED)")->get(['id as nilai', 'nama as label']),
            // Status PSN SIRENDA (master STAT), urutan kode.
            'stat' => DB::table('ref_status_psn')->orderBy('kode')->get(['id as nilai', 'nama as label']),
            'direktorat' => DB::table('ref_unit_kerja')->where('jenis', 'DIREKTORAT')->where('is_aktif', true)->orderBy('nama')->get(['id as nilai', 'nama as label']),
            'dana' => collect(DashboardService::LABEL_SKEMA)->map(fn ($l, $k) => ['nilai' => strtolower($k), 'label' => $l])->values(),
            'kategori' => [['nilai' => 'psn', 'label' => 'PSN'], ['nilai' => 'pkpn', 'label' => 'PKPN']],
            'sumber' => collect(config('psn_dashboard.label_sumber_psn'))->map(fn ($l, $k) => ['nilai' => strtolower($k), 'label' => $l])->values(),
            'status' => collect(StatusProgres::cases())->map(fn ($s) => ['nilai' => strtolower($s->value), 'label' => $s->label()]),
            // Kementerian/lembaga induk yang mengampu minimal satu PSN (urut nama).
            'kementerian' => (function () {
                $dipakai = DB::table('psn_unit_pengampu')->distinct()->pluck('unit_kerja_id')->map(fn ($id) => (int) $id)->all();

                return collect(Kementerian::daftar())->filter(fn ($k) => array_intersect($k['unit'], $dipakai))
                    ->map(fn ($k, $slug) => ['nilai' => $slug, 'label' => $k['label']])->values();
            })(),
            'tahun' => DB::table('psn')->whereNull('deleted_at')->whereNotNull('tahun_selesai')->distinct()->orderBy('tahun_selesai')
                ->pluck('tahun_selesai')->map(fn ($t) => ['nilai' => (string) $t, 'label' => (string) $t])->values(),
            // Tahun terbit (penetapan) PSN, menurun: penetapan terbaru di atas.
            'tahun_terbit' => DB::table('psn')->whereNull('deleted_at')->whereNotNull('tahun_terbit')->distinct()->orderByDesc('tahun_terbit')
                ->pluck('tahun_terbit')->map(fn ($t) => ['nilai' => (string) $t, 'label' => (string) $t])->values(),
        ]);

        // Daftar PSN mengikuti cakupan akses pengguna (scope model Psn), jadi tidak ikut cache bersama.
        $opsi['psn'] = Psn::query()->orderBy('nama')->orderBy('id')->get(['id', 'nama', 'kode_psn'])
            ->map(fn ($p) => ['nilai' => $p->id, 'label' => $p->nama, 'kode' => $p->kode_psn])->values();

        $opsi['periode'] = PeriodeCutoff::where('status', 'TERBIT')->orderByDesc('tanggal_cutoff')->get(['kode', 'tanggal_cutoff'])
            ->map(fn ($p) => ['nilai' => $p->kode, 'label' => $p->tanggal_cutoff->translatedFormat('F Y')]);

        return response()->json(['data' => $opsi, 'meta' => ['cutoff' => null, 'filter' => []]]);
    }

    public function kamusIndikator(): JsonResponse
    {
        return response()->json(['data' => KamusIndikator::DAFTAR, 'meta' => ['cutoff' => null, 'filter' => []]]);
    }
}
