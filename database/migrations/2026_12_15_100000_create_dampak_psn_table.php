<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * KPI Dampak (konsep §6.11.6) dan hasil sampling penilaian manfaat terhadap Trisula (§6.11.5, BR-07).
 * Aditif: satu baris per PSN per tahun penilaian. Capaian manfaat kuantitatif tetap dari trisula & penerima_manfaat.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dampak_psn', function (Blueprint $table) {
            $table->id();
            $table->foreignId('psn_id')->constrained('psn')->cascadeOnDelete();
            $table->unsignedSmallInteger('tahun')->comment('Tahun penilaian dampak');
            $table->text('dampak_ekonomi')->nullable()->comment('Dampak ekonomi (PDRB, investasi ikutan, biaya logistik, dll.)');
            $table->text('dampak_sosial')->nullable()->comment('Dampak sosial (akses layanan, kesejahteraan, pengurangan kemiskinan, dll.)');
            $table->text('kontribusi_nasional')->nullable()->comment('Kontribusi terhadap sasaran pembangunan nasional (RPJMN/RKP)');
            $table->text('prioritas_wilayah')->nullable()->comment('Keterkaitan dengan prioritas pembangunan wilayah');
            $table->unsignedInteger('tenaga_kerja_konstruksi')->nullable()->comment('Tenaga kerja terserap tahap konstruksi (orang)');
            $table->unsignedInteger('tenaga_kerja_operasi')->nullable()->comment('Tenaga kerja terserap tahap operasi (orang)');
            $table->string('penilaian_manfaat', 10)->nullable()->comment('Hasil sampling penilaian manfaat thd Trisula: TINGGI|SEDANG|RENDAH');
            $table->string('sumber', 500)->nullable()->comment('Sumber data/kajian/kunjungan lapangan');
            $table->jejak();
            $table->index(['psn_id', 'tahun']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dampak_psn');
    }
};
