<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Titik lokasi (koordinat) PSN sampai tingkat kabupaten/kota (aditif).
 * Milik dashboard: tidak disentuh impor ulang/sinkron PEKS3 (berbeda dengan psn_lokasi yang diimpor ulang).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('psn_titik', function (Blueprint $table) {
            $table->id();
            $table->foreignId('psn_id')->constrained('psn')->cascadeOnDelete();
            $table->string('nama', 255)->comment('Nama titik, mis. Bendung utama, Seksi 2, Dermaga');
            $table->string('kabupaten_kode', 13)->nullable()->comment('ref_wilayah level 2 (kab/kota)');
            $table->decimal('lat', 10, 7);
            $table->decimal('lng', 10, 7);
            $table->string('keterangan', 500)->nullable();
            $table->jejak();
            $table->foreign('kabupaten_kode')->references('kode')->on('ref_wilayah');
            $table->index(['psn_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('psn_titik');
    }
};
