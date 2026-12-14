<?php

namespace App\Exports;

use App\Enums\StatusProgres;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;

/** Lampiran Excel Laporan Semester: satu baris per PSN aktif akhir semester (data pendukung laporan). */
class LaporanSemesterExport implements FromArray, ShouldAutoSize, WithHeadings, WithTitle
{
    /** @param  array  $d  LaporanSemesterService::susun */
    public function __construct(protected array $d) {}

    public function headings(): array
    {
        $p = $this->d['periode'];

        return ['Kode PSN', 'Nama PSN', 'Klaster', 'Status PSN', 'Selesai pada semester',
            'Status progres awal ('.($p['pembanding'] ?? '-').')', 'Status progres akhir ('.$p['akhir'].')', 'Perubahan status',
            'PSN kritis awal', 'PSN kritis akhir', 'Realisasi fisik awal (%)', 'Realisasi fisik akhir (%)', 'Kenaikan fisik (pp)',
            'Rencana fisik akhir (%)', 'Deviasi akhir (pp)', 'Pagu (Rp miliar)', 'Realisasi anggaran (Rp miliar)', 'Realisasi anggaran (%)',
            'Risiko residual awal', 'Risiko residual akhir', 'Indikasi pendanaan (Rp triliun)', 'Isu baru semester', 'Isu selesai semester', 'Isu masih terbuka'];
    }

    public function array(): array
    {
        $status = fn (?string $s) => $s ? (StatusProgres::tryFrom($s)?->label() ?? $s) : '';
        $ya = fn (?bool $b) => $b === null ? '' : ($b ? 'Ya' : 'Tidak');
        $perubahan = ['MEMBAIK' => 'Membaik', 'TETAP' => 'Tetap', 'MEMBURUK' => 'Memburuk', 'TIDAK_TERBANDING' => 'Tidak terbanding', 'BARU' => 'Baru aktif'];

        return array_map(fn ($r) => [$r['kode'], $r['nama'], $r['klaster'], $r['status_psn'], $ya($r['selesai_semester']),
            $status($r['status_awal']), $status($r['status_akhir']), $perubahan[$r['perubahan']] ?? $r['perubahan'],
            $ya($r['kritis_awal']), $ya($r['kritis_akhir']), $r['realisasi_awal'], $r['realisasi_akhir'], $r['kenaikan_fisik'],
            $r['rencana_akhir'], $r['deviasi_akhir'], $r['pagu_miliar'], $r['realisasi_anggaran_miliar'], $r['serapan_persen'],
            $r['risiko_awal'], $r['risiko_akhir'], $r['investasi_triliun'], $r['isu_baru'], $r['isu_selesai'], $r['isu_terbuka']], $this->d['psn']);
    }

    public function title(): string
    {
        return 'PSN '.$this->d['periode']['label'];
    }
}
