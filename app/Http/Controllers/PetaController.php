<?php

namespace App\Http\Controllers;

use App\Enums\StatusProgres;
use App\Services\DashboardService;
use App\Support\Dashboard\FilterGlobal;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class PetaController extends Controller
{
    public function index()
    {
        return view('peta.index', ['geojson' => file_exists(public_path(config('psn_dashboard.peta.geojson'))) ? asset(config('psn_dashboard.peta.geojson')) : null]);
    }

    /** GET /api/v1/peta -- agregat PSN per provinsi + koordinat titik tengah. */
    public function data(Request $r, DashboardService $d): JsonResponse
    {
        $f = FilterGlobal::fromRequest($r);
        $c = $d->cutoff($f);
        $per = $c ? collect($d->distribusi($c, $f, 'provinsi'))->keyBy('kode') : collect();
        $koor = DB::table('ref_wilayah')->where('level', 1)->get(['kode', 'nama', 'lat', 'lng']);
        // PSN aktif sesuai filter global & cakupan pengguna (baris snapshot sudah dibatasi global scope).
        $psn = $c ? $d->baris($c, $f)->where('is_aktif', true)->keyBy('psn_id') : collect();
        [$titik, $kabupaten] = $this->tingkatKabupaten($psn, $f->prov);

        return response()->json([
            'data' => $koor->map(fn ($p) => [
                'kode' => $p->kode, 'label' => $p->nama, 'lat' => $p->lat !== null ? (float) $p->lat : null, 'lng' => $p->lng !== null ? (float) $p->lng : null,
                'jumlah' => $per[$p->kode]['jumlah'] ?? 0,
            ])->sortByDesc('jumlah')->values(),
            'meta' => [
                'cutoff' => $c ? ['kode' => $c->kode, 'tanggal' => $c->tanggal_cutoff->toDateString()] : null,
                'filter' => $f->toArray(),
                'nasional' => $per['00']['jumlah'] ?? 0,
                'catatan' => 'PSN multi-lokasi dihitung di setiap provinsinya.',
            ],
            'titik' => $titik,
            'kabupaten' => $kabupaten,
        ]);
    }

    /**
     * Titik lokasi (psn_titik) dan jumlah PSN per kabupaten/kota (psn_lokasi) untuk PSN terfilter.
     * Filter provinsi juga membatasi titik/kab-kota ke provinsi tersebut. Urutan deterministik.
     *
     * @return array{0: array, 1: array}
     */
    protected function tingkatKabupaten(Collection $psn, array $prov): array
    {
        if ($psn->isEmpty()) {
            return [[], []];
        }
        $ids = $psn->keys()->all();
        $nama = DB::table('psn')->whereIn('id', $ids)->pluck('nama', 'id');
        $dalamProv = fn ($q, string $kolom) => $q->when($prov, fn ($q) => $q->whereIn(DB::raw("COALESCE(w.induk_kode, '')"), $prov)->orWhereNull($kolom));

        $titik = DB::table('psn_titik as t')->leftJoin('ref_wilayah as w', 'w.kode', '=', 't.kabupaten_kode')
            ->whereIn('t.psn_id', $ids)->whereNull('t.deleted_at')
            ->where(fn ($q) => $dalamProv($q, 't.kabupaten_kode'))
            ->orderBy('t.psn_id')->orderBy('t.id')->limit(config('psn_dashboard.peta.titik.maks_peta'))
            ->get(['t.psn_id', 't.nama', 't.lat', 't.lng', 'w.nama as kab'])
            ->map(fn ($t) => [
                'psn_id' => (int) $t->psn_id, 'psn' => $nama[$t->psn_id] ?? '', 'nama' => $t->nama, 'kab' => $t->kab,
                'lat' => (float) $t->lat, 'lng' => (float) $t->lng,
                'status' => $s = $psn[$t->psn_id]->status_progres ?? 'TANPA_DATA',
                'status_label' => StatusProgres::tryFrom($s)?->label() ?? $s,
            ])->values()->all();

        $kabupaten = DB::table('psn_lokasi as l')->join('ref_wilayah as w', 'w.kode', '=', 'l.kabupaten_kode')
            ->leftJoin('ref_wilayah as p', 'p.kode', '=', 'w.induk_kode')
            ->whereIn('l.psn_id', $ids)->whereNull('l.deleted_at')
            ->when($prov, fn ($q) => $q->whereIn('w.induk_kode', $prov))
            ->groupBy('w.kode', 'w.nama', 'p.nama')
            ->selectRaw('w.kode, w.nama AS label, p.nama AS provinsi, COUNT(DISTINCT l.psn_id) AS jumlah')
            ->get()->map(fn ($k) => ['kode' => $k->kode, 'label' => $k->label, 'provinsi' => $k->provinsi, 'jumlah' => (int) $k->jumlah])
            ->sortBy([['jumlah', 'desc'], ['label', 'asc']])->values()->all();

        return [$titik, $kabupaten];
    }
}
