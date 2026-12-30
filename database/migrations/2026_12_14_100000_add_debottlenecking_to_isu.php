<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Debottlenecking (konsep §6.5.4/§6.29 BR-10): rantai Isu → Akar Masalah → Dampak → Rekomendasi → PIC → Target → Status → Penyelesaian.
 * Aditif: kolom analisis pada isu dan tabel tindak lanjut (aksi) per isu.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('isu', function (Blueprint $table) {
            $table->text('akar_masalah')->nullable()->after('kebutuhan_dukungan')->comment('Root cause');
            $table->text('dampak')->nullable()->after('akar_masalah')->comment('Dampak terhadap jadwal/biaya/manfaat PSN');
            $table->text('rekomendasi')->nullable()->after('dampak')->comment('Recommended action / rekomendasi penyelesaian');
            $table->text('penyelesaian')->nullable()->after('tanggal_selesai')->comment('Resolution: uraian hasil penyelesaian isu');
        });

        Schema::create('isu_tindak_lanjut', function (Blueprint $table) {
            $table->id();
            $table->foreignId('isu_id')->constrained('isu')->cascadeOnDelete();
            $table->foreignId('psn_id')->constrained('psn')->cascadeOnDelete()->comment('salinan isu.psn_id untuk cakupan akses & audit');
            $table->text('uraian')->comment('Aksi tindak lanjut');
            $table->foreignId('pic_unit_kerja_id')->nullable()->constrained('ref_unit_kerja')->nullOnDelete();
            $table->string('pic_nama', 255)->nullable();
            $table->date('target_tanggal')->nullable();
            $table->string('status', 10)->default('RENCANA')->comment('RENCANA|PROSES|SELESAI|BATAL');
            $table->date('tanggal_selesai')->nullable();
            $table->text('hasil')->nullable()->comment('Hasil/keluaran aksi');
            $table->string('tautan_bukti', 500)->nullable();
            $table->jejak();
            $table->index(['isu_id', 'status']);
            $table->index(['status', 'target_tanggal']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('isu_tindak_lanjut');
        Schema::table('isu', fn (Blueprint $table) => $table->dropColumn(['akar_masalah', 'dampak', 'rekomendasi', 'penyelesaian']));
    }
};
