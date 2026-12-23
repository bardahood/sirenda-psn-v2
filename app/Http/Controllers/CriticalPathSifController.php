<?php

namespace App\Http\Controllers;

use App\Models\PeriodeCutoff;
use App\Models\Psn;
use App\Services\CriticalPathSifService;
use App\Services\SnapshotService;
use App\Support\DashboardCache;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Realisasi bulanan butir critical path asal SIF (Detail PSN > KP/RO). PEKS3 tidak memuat butir ini, sehingga tanda
 * realisasinya dicatat di dashboard (cp_sif_realisasi) lalu status critical path cut-off DRAFT dihitung ulang.
 * Psn diikat lewat route model binding (global scope sektor berlaku); perubahan tercatat di audit_log.
 */
class CriticalPathSifController extends Controller
{
    public function realisasi(Request $r, Psn $psn, int $kegiatan, CriticalPathSifService $service): RedirectResponse
    {
        abort_unless(DB::table('kegiatan')->where('id', $kegiatan)->where('psn_id', $psn->id)->where('sumber_cp', 'SIF')->whereNull('deleted_at')->exists(), 404);
        $d = $r->validate(['bulan' => ['nullable', 'array', 'max:240'], 'bulan.*' => ['string', 'regex:/^\d{4}-(0[1-9]|1[0-2])$/']]);
        $service->simpanRealisasi($kegiatan, $d['bulan'] ?? []);

        // Status per cut-off yang belum terbit ikut diperbarui; cut-off TERBIT tetap beku.
        $snapshot = app(SnapshotService::class);
        foreach (PeriodeCutoff::where('status', '!=', 'TERBIT')->orderBy('kode')->get() as $p) {
            $snapshot->bangunCriticalPath($p);
        }
        DashboardCache::flush();

        return redirect()->to(route('proyek.show', ['psn' => $psn, 'tab' => 'kpro']).'#h-kpro')
            ->with('status_kpro', 'Realisasi bulanan butir critical path asal SIF disimpan. Status pada cut-off draf sudah diperbarui; cut-off terbit tetap sesuai saat diterbitkan.');
    }
}
