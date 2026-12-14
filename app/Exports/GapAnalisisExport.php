<?php

namespace App\Exports;

use App\Models\PeriodeCutoff;
use App\Services\GapAnalisisService;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;
use Maatwebsite\Excel\Concerns\WithTitle;

/** Ekspor Gap Analisis & Capaian Trisula: satu baris per PSN (angka mentah, rasio %, isian analis). */
class GapAnalisisExport implements FromCollection, ShouldAutoSize, WithHeadings, WithStrictNullComparison, WithTitle
{
    public function __construct(protected Collection $baris, protected GapAnalisisService $layanan, protected PeriodeCutoff $cutoff) {}

    public function title(): string
    {
        return 'Gap Analisis '.$this->cutoff->kode;
    }

    public function headings(): array
    {
        $c = config('psn_dashboard.gap_analisis');

        return array_merge(['No', 'Klaster', 'Kode PSN', 'Proyek', 'Subproyek', 'Jumlah RO', 'RO berpasangan', 'Target RO', 'Realisasi RO', 'Rasio RO (%)', 'Kategori gap RO',
            'Rencana anggaran (Rp)', 'Realisasi anggaran (Rp)', 'Rasio anggaran (%)', 'Kategori gap anggaran', 'Tahun data Trisula'],
            array_map(fn ($l) => "Trisula {$l} (%)", array_values($c['trisula_kolom'])), array_values($c['isian']), ['Diperbarui oleh', 'Diperbarui pada']);
    }

    public function collection(): Collection
    {
        $c = config('psn_dashboard.gap_analisis');

        return $this->baris->values()->map(function ($b, $i) use ($c) {
            $e = $b['isian'];

            return array_merge([$i + 1, $b['klaster'], $b['kode'], $b['nama'], $b['sub_proyek'], $b['ro']['jumlah'], $b['ro']['berpasangan'], $b['ro']['target'],
                $b['ro']['realisasi'], $b['ro']['rasio'], $c['kategori'][$b['ro']['kategori']], $b['anggaran']['rencana'], $b['anggaran']['realisasi'],
                $b['anggaran']['rasio'], $c['kategori'][$b['anggaran']['kategori']], $b['trisula']['tahun']],
                array_values($b['trisula']['kolom']),
                array_map(fn ($k) => $e?->{$k}, array_keys($c['isian'])),
                [$e?->user?->name, $e?->updated_at?->format('Y-m-d H:i')]);
        });
    }
}
