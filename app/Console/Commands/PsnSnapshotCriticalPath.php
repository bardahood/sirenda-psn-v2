<?php

namespace App\Console\Commands;

use App\Models\PeriodeCutoff;
use App\Services\SnapshotService;
use Illuminate\Console\Command;

/** Isi snapshot_critical_path untuk cut-off yang sudah dibangun (tanpa mengubah tabel snapshot lain). */
class PsnSnapshotCriticalPath extends Command
{
    protected $signature = 'psn:snapshot-cp {cutoff? : Periode YYYY-MM (bawaan: semua cut-off)}';

    protected $description = 'Bangun status critical path per cut-off (snapshot_critical_path) dari jadwal bulanan dan progres KP/RO';

    public function handle(SnapshotService $service): int
    {
        $periode = PeriodeCutoff::query()->when($this->argument('cutoff'), fn ($q, $k) => $q->where('kode', $k))->orderBy('kode')->get();
        if ($periode->isEmpty()) {
            $this->error('Cut-off tidak ditemukan.');

            return self::FAILURE;
        }
        foreach ($periode as $p) {
            $this->line("{$p->kode} ({$p->status}): ".$service->bangunCriticalPath($p).' butir critical path');
        }

        return self::SUCCESS;
    }
}
