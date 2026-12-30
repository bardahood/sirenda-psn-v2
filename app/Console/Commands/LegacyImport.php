<?php

namespace App\Console\Commands;

use App\Services\Peks3KeluarService;
use App\Support\Legacy\LegacyImporter;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class LegacyImport extends Command
{
    protected $signature = 'legacy:import
        {--fresh : Kosongkan tabel data (dan pengguna hasil impor) sebelum impor}
        {--only= : Jalankan langkah tertentu saja, dipisah koma (referensi,pengguna,psn,kinerja,kegiatan,risiko,monev,usulan,riwayat)}';

    protected $description = 'Impor data dari basis data SIRENDA PSN lama (koneksi `legacy`) ke skema v2';

    public function handle(LegacyImporter $importer): int
    {
        $langkah = $this->option('only')
            ? array_map('trim', explode(',', $this->option('only')))
            : LegacyImporter::LANGKAH;

        if ($salah = array_diff($langkah, LegacyImporter::LANGKAH)) {
            $this->error('Langkah tidak dikenal: '.implode(', ', $salah));

            return self::FAILURE;
        }

        if ($this->option('fresh')) {
            if (! $this->confirm('Semua data PSN di basis data v2 akan dihapus lalu diimpor ulang. Lanjutkan?', ! $this->input->isInteractive())) {
                return self::FAILURE;
            }
            $importer->kosongkan();
        }

        $laporan = $importer->onLog(fn ($m) => $this->line($m))->jalankan($langkah);
        if ($this->option('fresh')) {
            // Isian menu Pengisian yang belum kembali dari SIRENDA PEKS3 (docs/integrasi-peks3.md §9).
            $p = app(Peks3KeluarService::class)->pulihkan();
            $this->line("Isian dashboard dipulihkan: {$p['dipulihkan']} (selesai: {$p['selesai']})");
            // Debottlenecking, isu buatan dashboard, dan tautan isu (aksi, kunjungan lapangan, dokumen).
            $m = $importer->pulihkanMilikDashboard();
            $this->line("Isu dashboard dipetakan: {$m['dipetakan']} (dibuat ulang: {$m['dibuat_ulang']}, hilang di PEKS3: {$m['hilang']})");
        }

        $this->table(['Tabel', 'Baris'], collect($laporan['jumlah'])->map(fn ($n, $t) => [$t, $n])->values());
        foreach ($laporan['peringatan'] as $jenis => $daftar) {
            $this->warn(sprintf('%-22s %4d peringatan, contoh: %s', $jenis, count($daftar), $daftar[0]));
        }

        $path = 'etl/laporan-'.now()->format('Ymd-His').'.json';
        Storage::put($path, json_encode($laporan, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        $this->info('Laporan lengkap: '.Storage::path($path));

        return self::SUCCESS;
    }
}
