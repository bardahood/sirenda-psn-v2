<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * snapshot_psn.indikasi_pendanaan_rp: Σ Indikasi Pendanaan per sumber dana (SIRENDA psn_pendanaan.nilai
 * → psn_sumber_dana.nilai_rp) pada cut-off. Dasar kartu Total Investasi (K2) dan donat Porsi Skema Pendanaan.
 * snapshot_psn/snapshot_kegiatan.rencana_anggaran_rp: Target Anggaran kumulatif s.d. bulan cut-off (form SIRENDA
 * "Target Anggaran (Juta Rupiah)" per bulan), pasangan realisasi_anggaran_rp untuk Kurva S Realisasi Anggaran.
 * Aditif. Indikasi pada snapshot lama diisi dari nilai saat ini (snapshot berikutnya mencatat nilai per cut-off);
 * rencana anggaran snapshot lama terisi saat snapshot dibangun ulang (psn:snapshot --paksa).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('snapshot_psn', 'indikasi_pendanaan_rp')) {
            Schema::table('snapshot_psn', fn (Blueprint $t) => $t->decimal('indikasi_pendanaan_rp', 24, 2)->nullable()->after('nilai_investasi_rp')
                ->comment('Σ indikasi pendanaan per sumber dana (Rp); NULL = belum dirinci'));
        }
        foreach (['snapshot_psn', 'snapshot_kegiatan'] as $t) {
            if (! Schema::hasColumn($t, 'rencana_anggaran_rp')) {
                Schema::table($t, fn (Blueprint $b) => $b->decimal('rencana_anggaran_rp', 24, 2)->nullable()->after('pagu_rp')
                    ->comment('target anggaran kumulatif s.d. bulan cut-off (Rp)'));
            }
        }
        DB::statement('UPDATE snapshot_psn s JOIN (SELECT psn_id, SUM(nilai_rp) AS n FROM psn_sumber_dana GROUP BY psn_id HAVING SUM(nilai_rp) > 0) d
            ON d.psn_id = s.psn_id SET s.indikasi_pendanaan_rp = d.n WHERE s.indikasi_pendanaan_rp IS NULL');
    }

    public function down(): void
    {
        Schema::table('snapshot_psn', fn (Blueprint $t) => $t->dropColumn(['indikasi_pendanaan_rp', 'rencana_anggaran_rp']));
        Schema::table('snapshot_kegiatan', fn (Blueprint $t) => $t->dropColumn('rencana_anggaran_rp'));
    }
};
