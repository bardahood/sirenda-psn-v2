<?php

namespace App\Http\Controllers;

use App\Models\Psn;
use App\Models\PsnDokumen;
use App\Services\DashboardService;
use App\Services\EwsService;
use App\Services\ProyekService;
use App\Support\Dashboard\FilterGlobal;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ProyekController extends Controller
{
    public const TAB = [
        'profil' => 'Profil',
        'perencanaan' => 'Perencanaan',
        'kpro' => 'KP/RO',
        'progres' => 'Progres & Anggaran',
        'risiko' => 'Risiko & Isu',
        'regulasi' => 'Regulasi',
        'stakeholder' => 'Stakeholder',
        'dokumen' => 'Dokumen & Riwayat',
    ];

    /** Seluruh tab sudah tersedia. */
    public const TAB_TERSEDIA = ['profil', 'perencanaan', 'kpro', 'progres', 'risiko', 'regulasi', 'stakeholder', 'dokumen'];

    public function index()
    {
        return view('proyek.index');
    }

    public function show(Request $r, Psn $psn, DashboardService $dashboard, ProyekService $proyek, EwsService $ews)
    {
        Gate::authorize('view', $psn);
        $tab = array_key_exists($r->query('tab'), self::TAB) ? $r->query('tab') : 'profil';
        $f = FilterGlobal::fromRequest($r);
        $c = $dashboard->cutoff($f);

        $data = match ($tab) {
            'profil' => $proyek->profil($psn),
            'perencanaan' => $proyek->perencanaan($psn),
            'risiko' => $proyek->risikoIsu($psn),
            'regulasi' => $proyek->regulasi($psn),
            'stakeholder' => $proyek->stakeholder($psn),
            'kpro' => $proyek->kegiatan($psn, $c),
            'progres' => $proyek->progres($psn, $c),
            'dokumen' => [
                'dokumen' => PsnDokumen::where('psn_id', $psn->id)->with('kategori')->latest()->get(),
                'riwayat' => $proyek->jejakAudit($psn, 100),
            ],
            default => null,
        };

        return view('proyek.show', [
            'psn' => $psn,
            'header' => $proyek->header($psn, $c),
            'tab' => $tab,
            'data' => $data,
            // Peringatan Dini (EWS) & KPI Waktu pada cut-off (header semua tab, rincian di tab Progres).
            'ews' => $c ? ($ews->untukIds([$psn->id], $c)[$psn->id] ?? null) : null,
            // Filter global & opsi tabel diteruskan agar "Kembali" mempertahankan tampilan portofolio.
            'qsKembali' => http_build_query($r->except(['tab'])),
        ]);
    }
}
