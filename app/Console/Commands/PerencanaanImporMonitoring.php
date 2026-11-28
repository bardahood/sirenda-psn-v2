<?php

namespace App\Console\Commands;

use App\Services\LembarMonitoringService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

/** Impor Lembar Monitoring Penilaian Proyek PSN (Excel) ke daftar usulan Perencanaan. docs/lembar-monitoring.md */
class PerencanaanImporMonitoring extends Command
{
    protected $signature = 'perencanaan:impor-monitoring {berkas : Path berkas .xlsx}
        {--uji : Hitung dan tampilkan hasil tanpa menyimpan}
        {--pertahankan-contoh : Jangan hapus usulan CONTOH dan usulan lama psn_2027}';

    protected $description = 'Impor Lembar Monitoring Penilaian Proyek PSN ke usulan_psn + usulan_monitoring';

    public function handle(LembarMonitoringService $layanan): int
    {
        $bacaan = $layanan->baca($this->argument('berkas'));
        $h = $layanan->terapkan($bacaan, null, ! $this->option('pertahankan-contoh'), (bool) $this->option('uji'));

        $this->info(($this->option('uji') ? '[UJI, tidak disimpan] ' : '')."Sheet \"{$bacaan['sheet']}\": {$h['baris']} baris usulan.");
        $this->table(['Hasil', 'Jumlah'], collect($h)->except(['peringatan'])->map(fn ($v, $k) => [$k, $v])->values()->all());
        if ($h['peringatan']) {
            $path = 'etl/lembar-monitoring-'.now()->format('Ymd-His').'.txt';
            Storage::put($path, implode("\n", $h['peringatan']));
            $this->warn(count($h['peringatan']).' nilai tidak terpetakan (data asli tetap disimpan). Laporan: '.Storage::path($path));
            foreach (array_slice($h['peringatan'], 0, 10) as $p) {
                $this->line('  - '.$p);
            }
        }

        return self::SUCCESS;
    }
}
