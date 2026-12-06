<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * snapshot_kegiatan: volume output (unit) KP/RO per cut-off untuk baris "Output utama" Form Pengendalian (B2).
 * Sumber: isian bulanan form SIRENDA "Target/Realisasi Unit" (kumulatif, bulan terakhir s.d. cut-off), bila kosong
 * target/realisasi volume tahunan KP/RO. Aditif; snapshot lama terisi saat dibangun ulang (psn:snapshot --paksa).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('snapshot_kegiatan', 'satuan_unit')) {
            return;
        }
        Schema::table('snapshot_kegiatan', function (Blueprint $t) {
            $t->string('satuan_unit', 100)->nullable()->after('realisasi_anggaran_rp')->comment('satuan volume output KP/RO');
            $t->decimal('target_akhir_unit', 24, 4)->nullable()->after('satuan_unit')->comment('target akhir volume output');
            $t->decimal('target_unit', 24, 4)->nullable()->after('target_akhir_unit')->comment('target volume kumulatif s.d. cut-off');
            $t->decimal('realisasi_unit', 24, 4)->nullable()->after('target_unit')->comment('realisasi volume kumulatif s.d. cut-off');
        });
    }

    public function down(): void
    {
        Schema::table('snapshot_kegiatan', fn (Blueprint $t) => $t->dropColumn(['satuan_unit', 'target_akhir_unit', 'target_unit', 'realisasi_unit']));
    }
};
