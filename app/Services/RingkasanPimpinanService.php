<?php

namespace App\Services;

use App\Models\PeriodeCutoff;
use App\Support\Dashboard\FilterGlobal;

/**
 * Dashboard > Ringkasan Pimpinan (notulensi serah terima butir 15; docs/ringkasan-pimpinan.md).
 * Satu layar untuk top level (Menteri/pimpinan): pesan kunci, angka utama, isu yang membutuhkan keputusan,
 * PSN yang perlu perhatian, status per klaster, dan PSN siap diresmikan.
 *
 * Tidak menghitung ulang apa pun: seluruh angka diambil dari layanan yang sudah ada (Laporan Presiden, Peringatan Dini,
 * Critical Path) sehingga identik dengan tab dashboard dan laporan lain. Isi kartu, batas daftar, dan panel yang
 * ditampilkan diatur di config psn_dashboard.ringkasan_pimpinan agar dapat disesuaikan dengan masukan pimpinan.
 */
class RingkasanPimpinanService
{
    public function __construct(
        protected DashboardService $dashboard,
        protected LaporanPresidenService $presiden,
        protected EwsService $ews,
        protected CriticalPathDashboardService $cp,
    ) {}

    public function ringkasan(PeriodeCutoff $c, FilterGlobal $f): array
    {
        return $this->dashboard->cacheIkhtisar('pimpinan.v1', $c, $f, function () use ($c, $f) {
            $cfg = config('psn_dashboard.ringkasan_pimpinan');
            $lp = $this->presiden->susun($c, $f);
            $ews = $this->ews->ringkasan($c, $f);
            $cp = $this->cp->ringkasan($c, $f);
            $level = collect($ews['level'])->pluck('jumlah', 'kode');
            $statusCp = collect($cp['kartu']['status'])->pluck('jumlah', 'kode');

            $nilai = $this->nilaiKartu($lp, $level, $statusCp, $cp);
            $kartu = collect($cfg['kartu'])->filter(fn ($k) => isset($nilai[$k]))->map(fn ($k) => ['kode' => $k] + $nilai[$k])->values();

            return [
                'panel' => $cfg['panel'],
                'pesan' => $this->pesan($lp, $ews, $level, $cp, $statusCp, (int) $cfg['pesan_maks']),
                'kartu' => $kartu->all(),
                'keputusan' => [
                    'daftar' => array_slice($lp['keputusan']['daftar'], 0, $cfg['keputusan_top_n']),
                    'jumlah' => $lp['keputusan']['jumlah'], 'psn' => $lp['keputusan']['psn'],
                ],
                'perhatian' => $this->perhatian($ews, $cp, (int) $cfg['perhatian_top_n']),
                'klaster' => $lp['klaster'],
                'peresmian' => [
                    'daftar' => array_slice($lp['peresmian']['daftar'], 0, $cfg['peresmian_top_n']),
                    'jumlah' => $lp['peresmian']['jumlah_daftar'], 'ambang' => $lp['peresmian']['ambang'], 'tahun' => $lp['peresmian']['tahun'],
                    'selesai' => $lp['peresmian']['selesai'], 'siap' => $lp['peresmian']['siap'],
                ],
            ];
        });
    }

    /** Seluruh kartu yang dapat dipilih di config (kode => label, nilai, satuan, keterangan, nada). */
    protected function nilaiKartu(array $lp, $level, $statusCp, array $cp): array
    {
        $a = $lp['angka'];
        $k4 = $a['kritis'];

        return [
            'PSN' => ['label' => 'PSN Aktif', 'nilai' => $a['total'], 'satuan' => 'PSN', 'desimal' => 0,
                'keterangan' => $a['melapor'].' melapor progres', 'nada' => 'netral'],
            'INVESTASI' => ['label' => 'Indikasi Pendanaan', 'nilai' => $a['investasi']['nilai'] ?? null, 'satuan' => 'Rp T', 'desimal' => 1,
                'keterangan' => 'total PSN aktif', 'nada' => 'netral'],
            'FISIK' => ['label' => 'Progres Fisik', 'nilai' => $a['fisik']['realisasi_persen'], 'satuan' => '%', 'desimal' => 1,
                'keterangan' => $a['fisik']['rencana_persen'] === null ? 'rencana belum tersedia' : 'rencana '.number_format((float) $a['fisik']['rencana_persen'], 1, ',', '.').'%',
                'nada' => match ($a['fisik']['status']) {
                    'TERLAMBAT' => 'buruk', 'BERISIKO' => 'waspada', 'ON_TRACK' => 'baik', default => 'netral',
                }],
            'ANGGARAN' => ['label' => 'Realisasi Anggaran '.$a['anggaran']['tahun'], 'nilai' => $a['anggaran']['persen'], 'satuan' => '%', 'desimal' => 1,
                'keterangan' => 'Rp '.number_format((float) $a['anggaran']['realisasi_triliun'], 2, ',', '.').' T dari Rp '.number_format((float) $a['anggaran']['pagu_triliun'], 2, ',', '.').' T',
                'nada' => 'netral'],
            'KRITIS' => ['label' => 'PSN Kritis', 'nilai' => $k4['nilai'] ?? null, 'satuan' => 'PSN', 'desimal' => 0,
                'keterangan' => ($k4['sebelumnya'] ?? null) === null ? 'terlambat/risiko tinggi' : 'cut-off sebelumnya '.$k4['sebelumnya'],
                'nada' => ($k4['nilai'] ?? 0) > 0 ? 'buruk' : 'baik'],
            'EWS' => ['label' => 'Peringatan Merah/Oranye', 'nilai' => (int) ($level['MERAH'] ?? 0) + (int) ($level['ORANYE'] ?? 0), 'satuan' => 'PSN', 'desimal' => 0,
                'keterangan' => ($level['MERAH'] ?? 0).' merah · '.($level['ORANYE'] ?? 0).' oranye', 'nada' => ($level['MERAH'] ?? 0) > 0 ? 'buruk' : 'waspada'],
            'CP' => ['label' => 'Critical Path Terlambat', 'nilai' => (int) ($statusCp['CP_TERLAMBAT'] ?? 0), 'satuan' => 'butir', 'desimal' => 0,
                'keterangan' => $cp['kartu']['psn_terlambat'].' PSN · '.$cp['kartu']['total'].' butir dipantau', 'nada' => ($statusCp['CP_TERLAMBAT'] ?? 0) > 0 ? 'buruk' : 'baik'],
            'KEPUTUSAN' => ['label' => 'Isu Perlu Keputusan', 'nilai' => $lp['keputusan']['jumlah'], 'satuan' => 'isu', 'desimal' => 0,
                'keterangan' => 'pada '.$lp['keputusan']['psn'].' PSN', 'nada' => $lp['keputusan']['jumlah'] > 0 ? 'waspada' : 'baik'],
            'RESMI' => ['label' => 'Selesai / Siap Diresmikan', 'nilai' => $lp['peresmian']['jumlah_daftar'], 'satuan' => 'PSN', 'desimal' => 0,
                'keterangan' => 'progres ≥ '.$lp['peresmian']['ambang'].'% atau selesai '.$lp['peresmian']['tahun'], 'nada' => 'baik'],
        ];
    }

    /** Pesan kunci: pokok-pokok Laporan Presiden ditambah satu kalimat Peringatan Dini dan Critical Path. */
    protected function pesan(array $lp, array $ews, $level, array $cp, $statusCp, int $maks): array
    {
        $pokok = $lp['pokok'];
        $tambahan = [];
        $merah = (int) ($level['MERAH'] ?? 0);
        $oranye = (int) ($level['ORANYE'] ?? 0);
        if ($ews['aktif'] > 0) {
            $tambahan[] = "Peringatan dini: {$merah} PSN berstatus Merah (perlu eskalasi) dan {$oranye} PSN Oranye (perlu intervensi).";
        }
        if ($cp['kartu']['total'] > 0) {
            $tambahan[] = 'Critical path: '.($statusCp['CP_TERLAMBAT'] ?? 0).' dari '.$cp['kartu']['total'].' butir terlambat pada '
                .$cp['kartu']['psn_terlambat'].' PSN, '.($statusCp['CP_BERISIKO'] ?? 0).' butir berisiko.';
        }
        // Kalimat pembuka (jumlah & investasi) tetap pertama; peringatan dini & critical path menyusul agar terbaca pimpinan.
        $hasil = array_merge(array_slice($pokok, 0, 1), $tambahan, array_slice($pokok, 1));

        return array_slice($hasil, 0, max(1, $maks));
    }

    /** PSN yang perlu perhatian: gabungan Peringatan Dini (Merah/Oranye) dan PSN dengan critical path terlambat/berisiko. */
    protected function perhatian(array $ews, array $cp, int $topN): array
    {
        $urutLevel = ['MERAH' => 0, 'ORANYE' => 1];
        $psn = [];
        foreach ($ews['daftar'] as $p) {
            $psn[$p['psn_id']] = ['psn_id' => $p['psn_id'], 'nama' => $p['nama'], 'level' => $p['level'],
                'alasan' => collect($p['alasan'])->pluck('label')->unique()->values()->all(), 'cp_terlambat' => 0, 'cp_berisiko' => 0];
        }
        foreach ($cp['psn'] as $p) {
            $psn[$p['psn_id']] ??= ['psn_id' => $p['psn_id'], 'nama' => $p['nama'], 'level' => null, 'alasan' => [], 'cp_terlambat' => 0, 'cp_berisiko' => 0];
            $psn[$p['psn_id']]['cp_terlambat'] = $p['terlambat'];
            $psn[$p['psn_id']]['cp_berisiko'] = $p['berisiko'];
        }

        $daftar = collect($psn)->sort(fn ($a, $b) => [$urutLevel[$a['level']] ?? 2, -$a['cp_terlambat'], -$a['cp_berisiko'], $a['nama']]
            <=> [$urutLevel[$b['level']] ?? 2, -$b['cp_terlambat'], -$b['cp_berisiko'], $b['nama']])->values();

        return ['daftar' => $daftar->take($topN)->all(), 'jumlah' => $daftar->count()];
    }
}
