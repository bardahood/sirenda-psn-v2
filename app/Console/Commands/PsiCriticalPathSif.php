<?php

namespace App\Console\Commands;

use App\Services\CriticalPathSifService;
use Illuminate\Console\Command;

/** Teruskan jalur kritis usulan SIF (usulan yang sudah menjadi PSN) ke critical path PSN; idempoten. */
class PsiCriticalPathSif extends Command
{
    protected $signature = 'psi:cp-sif';

    protected $description = 'Bangun ulang butir critical path PSN asal jalur kritis usulan SIF (sumber_cp = SIF)';

    public function handle(CriticalPathSifService $service): int
    {
        if (! $service->aktif()) {
            $this->warn('Dinonaktifkan (psn_dashboard.psi.sif.cp_dari_sif = false).');

            return self::SUCCESS;
        }
        $h = $service->terapkanSemua();
        $this->info("Usulan diproses: {$h['usulan']}; butir dibuat {$h['dibuat']}, diperbarui {$h['diperbarui']}, dihapus {$h['dihapus']}.");
        $this->line('Jalankan php artisan psn:snapshot-cp agar status critical path per cut-off ikut diperbarui.');

        return self::SUCCESS;
    }
}
