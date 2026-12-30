<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Putaran usulan PSI (catatan 29 Des butir 3): pleno dapat berulang. Setelah hasil penilaian/pleno dikirim ke SIF,
 * pengusul memperbaiki lalu mengajukan ulang -> putaran baru. Tahap alur dihitung hanya dari penilaian, pleno, dan
 * rekomendasi yang diperbarui sejak putaran_mulai_at (riwayat putaran sebelumnya tetap tersimpan).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('usulan_psi', function (Blueprint $t) {
            if (! Schema::hasColumn('usulan_psi', 'putaran')) {
                $t->unsignedTinyInteger('putaran')->default(1)->after('kirim_terakhir_at')->comment('putaran pengajuan; naik saat diajukan ulang setelah hasil terkirim');
            }
            if (! Schema::hasColumn('usulan_psi', 'putaran_mulai_at')) {
                $t->timestamp('putaran_mulai_at')->nullable()->after('putaran')->comment('awal putaran berjalan; NULL = putaran pertama');
            }
        });
    }

    public function down(): void
    {
        Schema::table('usulan_psi', fn (Blueprint $t) => $t->dropColumn(['putaran', 'putaran_mulai_at']));
    }
};
