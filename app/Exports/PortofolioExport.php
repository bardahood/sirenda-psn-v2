<?php

namespace App\Exports;

use App\Models\PeriodeCutoff;
use App\Services\PortofolioService;
use App\Support\Dashboard\FilterGlobal;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;

/** Ekspor Excel Matriks Daftar PSN: baris & filter identik dengan tabel /proyek, kolom = PortofolioService::kolomEkspor(). */
class PortofolioExport implements FromArray, ShouldAutoSize, WithHeadings, WithTitle
{
    public function __construct(protected PeriodeCutoff $c, protected FilterGlobal $f, protected array $opsi) {}

    public function array(): array
    {
        $kolom = PortofolioService::kolomEkspor();

        return array_map(fn ($b) => array_map(fn ($k) => $k[1]($b), $kolom), app(PortofolioService::class)->semua($this->c, $this->f, $this->opsi));
    }

    public function headings(): array
    {
        return array_column(PortofolioService::kolomEkspor(), 0);
    }

    public function title(): string
    {
        return 'Matriks PSN '.$this->c->kode;
    }
}
