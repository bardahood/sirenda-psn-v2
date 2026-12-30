<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Dimensi filter "Tahun terbit PSN" (tahun penetapan, psn.tahun_terbit) pada snapshot per cut-off (aditif;
 * catatan 29 Des butir 5). Snapshot yang sudah ada diisi dari psn.tahun_terbit saat migrasi.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('snapshot_psn', 'tahun_terbit')) {
            Schema::table('snapshot_psn', function (Blueprint $table) {
                $table->unsignedSmallInteger('tahun_terbit')->nullable()->after('tahun_selesai')->comment('psn.tahun_terbit (tahun penetapan PSN) pada cut-off');
                $table->index(['periode_cutoff_id', 'tahun_terbit']);
            });
        }

        DB::table('snapshot_psn')->join('psn', 'psn.id', '=', 'snapshot_psn.psn_id')
            ->update(['snapshot_psn.tahun_terbit' => DB::raw('psn.tahun_terbit')]);
    }

    public function down(): void
    {
        Schema::table('snapshot_psn', function (Blueprint $table) {
            $table->dropIndex(['periode_cutoff_id', 'tahun_terbit']);
            $table->dropColumn('tahun_terbit');
        });
    }
};
