<?php

namespace App\Services;

use App\Models\PeriodeCutoff;
use Illuminate\Support\Facades\DB;

/**
 * Kolom tambahan Matriks Daftar PSN (konsep §6.10): waktu, biaya, manfaat, status isu, status tindak lanjut,
 * dan status keberlanjutan. Dihitung per kelompok baris (satu halaman tabel atau seluruh ekspor) dengan beberapa
 * kueri gabungan, lalu ditempel ke baris PortofolioService::baris().
 *
 * Sumber: progres/anggaran dari snapshot cut-off; manfaat dari trisula & penerima manfaat (target/realisasi tahun
 * cut-off); isu dari register isu terkini; keberlanjutan & proyeksi tahun selesai dari Evaluasi Status PSN terbaru.
 * Setiap status membawa 'nada' (ON_TRACK|BERISIKO|TERLAMBAT|TANPA_DATA) untuk kelas badge berlabel yang sudah ada.
 */
class MatriksPsnService
{
    /**
     * @param  array<int, array>  $baris  baris PortofolioService::baris() (+ pagu_rp, realisasi_anggaran_rp, status_psn_kode)
     * @return array<int, array> baris yang sama + kunci 'matriks'
     */
    public function lengkapi(array $baris, PeriodeCutoff $c): array
    {
        $ids = array_values(array_unique(array_map(fn ($b) => (int) $b['id'], $baris)));
        if (! $ids) {
            return $baris;
        }
        $tahun = $c->tanggal_cutoff->year;
        $manfaat = $this->manfaat($ids, $tahun);
        $isu = $this->isu($ids);
        $evaluasi = $this->evaluasi($ids);

        return array_map(function ($b) use ($tahun, $manfaat, $isu, $evaluasi) {
            $id = (int) $b['id'];
            $e = $evaluasi[$id] ?? null;

            $b['matriks'] = [
                'waktu' => $this->waktu($b, $tahun, $e),
                'biaya' => $this->biaya($b),
                'manfaat' => $manfaat[$id] ?? ['indikator' => 0, 'berdata' => 0, 'capaian_persen' => null, 'label' => 'Belum ada indikator', 'nada' => 'TANPA_DATA'],
                'isu' => $this->statusIsu($isu[$id] ?? null),
                'tindak_lanjut' => $this->statusTindakLanjut($isu[$id] ?? null),
                'keberlanjutan' => $this->keberlanjutan($b, $e),
            ];

            return $b;
        }, $baris);
    }

    // ------------------------------------------------------------------ waktu

    /** Target = tahun selesai profil PSN; proyeksi = tahun selesai berdasarkan capaian aktual (Evaluasi Status PSN). */
    protected function waktu(array $b, int $tahun, ?object $e): array
    {
        $target = $b['tahun_selesai'] !== null ? (int) $b['tahun_selesai'] : null;
        $proyeksi = $e?->d3_tahun_selesai !== null && $e?->d3_tahun_selesai !== '' ? (int) $e->d3_tahun_selesai : null;
        [$kode, $label, $nada] = match (true) {
            $b['selesai'] => ['SELESAI', 'Selesai', 'ON_TRACK'],
            $target === null => ['TANPA_TARGET', 'Target belum diisi', 'TANPA_DATA'],
            $target < $tahun => ['LEWAT_TARGET', 'Melewati target', 'TERLAMBAT'],
            $proyeksi !== null && $proyeksi > $target => ['MUNDUR', 'Proyeksi mundur', 'BERISIKO'],
            default => ['SESUAI', 'Sesuai target', 'ON_TRACK'],
        };

        return ['target' => $target, 'proyeksi' => $proyeksi, 'kode' => $kode, 'label' => $label, 'nada' => $nada];
    }

    // ------------------------------------------------------------------ biaya

    /** Target = pagu tahun berjalan; realisasi = realisasi anggaran s.d. cut-off (snapshot). */
    protected function biaya(array $b): array
    {
        $pagu = $b['pagu_rp'] !== null ? (float) $b['pagu_rp'] : null;
        $real = $b['realisasi_anggaran_rp'] !== null ? (float) $b['realisasi_anggaran_rp'] : null;

        return [
            'target_miliar' => $pagu > 0 ? round($pagu / 1e9, 2) : null,
            'realisasi_miliar' => $real !== null ? round($real / 1e9, 2) : null,
            'serapan_persen' => $pagu > 0 && $real !== null ? round($real / $pagu * 100, 1) : null,
        ];
    }

    // ------------------------------------------------------------------ manfaat

    /**
     * Indikator manfaat (Trisula + penerima manfaat) dan capaian rata-rata tahun cut-off:
     * rata-rata realisasi ÷ target per indikator bertarget, dibatasi config matriks.manfaat_capaian_maks.
     *
     * @return array<int, array>
     */
    protected function manfaat(array $ids, int $tahun): array
    {
        $cfg = config('psn_dashboard.matriks');
        $trisula = DB::table('trisula as t')->leftJoin('trisula_target as g', fn ($j) => $j->on('g.trisula_id', '=', 't.id')->where('g.tahun', $tahun))
            ->whereIn('t.psn_id', $ids)->whereNull('t.deleted_at')
            ->groupBy('t.id', 't.psn_id')
            ->selectRaw('t.psn_id, t.id, SUM(g.target) AS target, SUM(g.realisasi) AS realisasi')->get();
        $penerima = DB::table('penerima_manfaat as m')->leftJoin('penerima_manfaat_target as g', fn ($j) => $j->on('g.penerima_manfaat_id', '=', 'm.id')->where('g.tahun', $tahun))
            ->whereIn('m.psn_id', $ids)->whereNull('m.deleted_at')
            ->groupBy('m.id', 'm.psn_id')
            ->selectRaw('m.psn_id, m.id, SUM(g.target) AS target, SUM(g.realisasi) AS realisasi')->get();

        return $trisula->concat($penerima)->groupBy('psn_id')->map(function ($g) use ($cfg, $tahun) {
            $berdata = $g->filter(fn ($r) => (float) $r->target > 0 && $r->realisasi !== null);
            $capaian = $berdata->isNotEmpty()
                ? round($berdata->avg(fn ($r) => min((float) $cfg['manfaat_capaian_maks'], (float) $r->realisasi / (float) $r->target * 100)), 1) : null;
            $nada = match (true) {
                $capaian === null => 'TANPA_DATA',
                $capaian >= $cfg['manfaat_baik_min'] => 'ON_TRACK',
                $capaian >= $cfg['manfaat_waspada_min'] => 'BERISIKO',
                default => 'TERLAMBAT',
            };

            return ['indikator' => $g->count(), 'berdata' => $berdata->count(), 'capaian_persen' => $capaian,
                'label' => $capaian === null ? "Belum ada realisasi {$tahun}" : number_format($capaian, 1, ',', '.').'% dari target '.$tahun, 'nada' => $nada];
        })->all();
    }

    // ------------------------------------------------------------------ isu & tindak lanjut

    /** @return array<int, object> psn_id => total, terbuka, lewat_tenggat, ditindaklanjuti (isu terbuka) */
    protected function isu(array $ids): array
    {
        $hariIni = now()->toDateString();

        return DB::table('isu')->whereIn('psn_id', $ids)->whereNull('deleted_at')->groupBy('psn_id')
            ->selectRaw("psn_id, COUNT(*) AS total, SUM(status <> 'SELESAI') AS terbuka,
                SUM(status <> 'SELESAI' AND tenggat IS NOT NULL AND tenggat < ?) AS lewat_tenggat,
                SUM(status <> 'SELESAI' AND (status = 'PROSES' OR (tindak_lanjut IS NOT NULL AND TRIM(tindak_lanjut) <> '')
                    OR EXISTS (SELECT 1 FROM isu_tindak_lanjut t WHERE t.isu_id = isu.id AND t.deleted_at IS NULL AND t.status <> 'BATAL'))) AS ditindaklanjuti", [$hariIni])
            ->get()->keyBy('psn_id')->all();
    }

    protected function statusIsu(?object $i): array
    {
        $total = (int) ($i->total ?? 0);
        $terbuka = (int) ($i->terbuka ?? 0);
        $lewat = (int) ($i->lewat_tenggat ?? 0);
        [$kode, $label, $nada] = match (true) {
            $total === 0 => ['TIDAK_ADA', 'Tidak ada isu', 'TANPA_DATA'],
            $terbuka === 0 => ['SELESAI', 'Semua selesai', 'ON_TRACK'],
            $lewat > 0 => ['LEWAT_TENGGAT', "{$terbuka} terbuka, {$lewat} lewat tenggat", 'TERLAMBAT'],
            default => ['TERBUKA', "{$terbuka} terbuka", 'BERISIKO'],
        };

        return compact('total', 'terbuka', 'kode', 'label', 'nada') + ['lewat_tenggat' => $lewat];
    }

    /** Isu terbuka yang sudah ditindaklanjuti: status Proses, catatan tindak lanjut terisi, atau punya aksi tindak lanjut (selain Batal). */
    protected function statusTindakLanjut(?object $i): array
    {
        $terbuka = (int) ($i->terbuka ?? 0);
        $sudah = (int) ($i->ditindaklanjuti ?? 0);
        [$kode, $label, $nada] = match (true) {
            $terbuka === 0 => ['TIDAK_PERLU', 'Tidak ada isu terbuka', 'TANPA_DATA'],
            $sudah === 0 => ['BELUM', "Belum ditindaklanjuti (0/{$terbuka})", 'TERLAMBAT'],
            $sudah < $terbuka => ['SEBAGIAN', "Sebagian ({$sudah}/{$terbuka})", 'BERISIKO'],
            default => ['SEMUA', "Ditindaklanjuti ({$sudah}/{$terbuka})", 'ON_TRACK'],
        };

        return ['terbuka' => $terbuka, 'ditindaklanjuti' => $sudah, 'kode' => $kode, 'label' => $label, 'nada' => $nada];
    }

    // ------------------------------------------------------------------ keberlanjutan

    /** @return array<int, object> psn_id => evaluasi terbaru (tahun RKP terbesar) */
    protected function evaluasi(array $ids): array
    {
        return DB::table('evaluasi_psn')->whereIn('psn_id', $ids)->whereNull('deleted_at')
            ->orderBy('psn_id')->orderByDesc('tahun_rkp')->orderByDesc('id')
            ->get(['psn_id', 'tahun_rkp', 'status_akhir', 'd3_tahun_selesai'])
            ->unique('psn_id')->keyBy('psn_id')->all();
    }

    protected function keberlanjutan(array $b, ?object $e): array
    {
        $label = config('psn_dashboard.evaluasi_status.status');
        if ($b['keluar']) {
            return ['kode' => 'KELUAR', 'label' => 'Keluar dari PSN', 'nada' => 'TANPA_DATA', 'tahun_rkp' => $e?->tahun_rkp];
        }
        if (! $e) {
            return ['kode' => 'BELUM_DIEVALUASI', 'label' => 'Belum dievaluasi', 'nada' => 'TANPA_DATA', 'tahun_rkp' => null];
        }
        $nada = match ($e->status_akhir) {
            'DIPERTAHANKAN' => 'ON_TRACK',
            'DIKELUARKAN' => 'TERLAMBAT',
            default => 'BERISIKO',
        };

        return ['kode' => $e->status_akhir, 'label' => ($label[$e->status_akhir] ?? $e->status_akhir).' (RKP '.$e->tahun_rkp.')', 'nada' => $nada, 'tahun_rkp' => (int) $e->tahun_rkp];
    }
}
