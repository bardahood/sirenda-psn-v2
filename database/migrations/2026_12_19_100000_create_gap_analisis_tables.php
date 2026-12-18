<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Gap Analisis & Capaian Trisula (menu Evaluasi; docs/gap-analisis.md). Aditif.
 *  - gap_analisis: isian analis per PSN per cut-off (angka gap dihitung dari snapshot, tidak disimpan).
 *  - trisula_kolom_gap: koreksi pemetaan indikator Trisula ke kolom CAPEX/OPEX/Kemiskinan/SDM. Dikunci pada
 *    trisula.legacy_id agar bertahan saat tabel trisula diimpor ulang dari SIRENDA PEKS3.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gap_analisis', function (Blueprint $table) {
            $table->id();
            $table->foreignId('psn_id')->constrained('psn')->cascadeOnDelete();
            $table->foreignId('periode_cutoff_id')->constrained('periode_cutoff')->cascadeOnDelete();
            $table->text('analisis_ro')->nullable()->comment('Analisis gap target vs realisasi Rincian Output');
            $table->text('analisis_anggaran')->nullable()->comment('Analisis gap rencana vs realisasi anggaran');
            $table->text('analisis_trisula')->nullable()->comment('Analisis capaian indikator Trisula');
            $table->text('penyebab')->nullable()->comment('Faktor penyebab gap');
            $table->text('rekomendasi')->nullable()->comment('Rekomendasi / tindak lanjut');
            $table->jejak();
            $table->index(['periode_cutoff_id', 'psn_id']);
        });

        Schema::create('trisula_kolom_gap', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('trisula_legacy_id')->unique()->comment('trisula.legacy_id (psn_trisula.id SIRENDA PEKS3)');
            $table->string('kolom', 20)->comment('CAPEX_APBN|CAPEX_NON_APBN|OPEX_APBN|OPEX_NON_APBN|KEMISKINAN_DOMESTIK|KEMISKINAN_ASING|SDM|ABAIKAN');
            $table->jejak(false);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trisula_kolom_gap');
        Schema::dropIfExists('gap_analisis');
    }
};
