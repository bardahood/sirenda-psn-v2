<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Titik koordinat lokasi usulan PSN (catatan 29 Des butir 8): koordinat ditetapkan sejak tahap pengusulan.
 * Satu baris = satu titik atau satu garis (jalan tol, rel, pipa). Baris bersumber SIF diganti tiap sinkron;
 * baris MANUAL (diisi di dashboard) dipertahankan.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('usulan_titik', function (Blueprint $table) {
            $table->id();
            $table->foreignId('usulan_id')->constrained('usulan_psn')->cascadeOnDelete();
            $table->string('jenis', 10)->default('TITIK')->comment('TITIK|GARIS');
            $table->string('nama', 255)->comment('Nama lokasi, mis. Bendung utama, Seksi 1 Ruas A-B');
            $table->json('koordinat')->comment('larik [lintang, bujur]; TITIK = 1 pasang, GARIS >= 2 pasang berurutan');
            $table->string('keterangan', 500)->nullable();
            $table->string('sumber', 10)->default('MANUAL')->comment('SIF|MANUAL');
            $table->jejak();
            $table->index(['usulan_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('usulan_titik');
    }
};
