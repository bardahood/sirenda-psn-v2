<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Critical path pelaksanaan di dashboard (notulensi serah terima butir 8; docs/critical-path-dashboard.md). Aditif.
 *  - kegiatan.jadwal_mulai/jadwal_akhir + kegiatan_jadwal: jadwal bulanan critical path SIRENDA (psn_kegiatan_cp format
 *    Okt 2026: tahun, bulan_mulai/akhir, tanda target_1..12 & realisasi_1..12), disimpan memanjang per bulan.
 *  - snapshot_critical_path: status beku per cut-off untuk setiap KP/RO/kegiatan critical path (dari jadwal bulanan,
 *    bila ada; selain itu dari progres snapshot_kegiatan).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('kegiatan', function (Blueprint $table) {
            $table->date('jadwal_mulai')->nullable()->after('keterangan')->comment('Bulan mulai jadwal critical path (tanggal 1)');
            $table->date('jadwal_akhir')->nullable()->after('jadwal_mulai')->comment('Bulan akhir jadwal critical path (tanggal 1)');
        });

        Schema::create('kegiatan_jadwal', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kegiatan_id')->constrained('kegiatan')->cascadeOnDelete();
            $table->unsignedSmallInteger('tahun');
            $table->unsignedTinyInteger('bulan')->comment('1-12');
            $table->boolean('is_rencana')->default(false)->comment('Bulan dijadwalkan (tanda target_n = 1)');
            $table->boolean('is_realisasi')->default(false)->comment('Bulan terealisasi (tanda realisasi_n = 1)');
            $table->jejak(false);
            $table->unique(['kegiatan_id', 'tahun', 'bulan']);
        });

        Schema::create('snapshot_critical_path', function (Blueprint $table) {
            $table->id();
            $table->foreignId('periode_cutoff_id')->constrained('periode_cutoff')->cascadeOnDelete();
            $table->foreignId('kegiatan_id')->constrained('kegiatan')->cascadeOnDelete();
            $table->foreignId('psn_id')->constrained('psn')->cascadeOnDelete();
            $table->unsignedBigInteger('induk_kegiatan_id')->nullable()->comment('KP/RO induk (kegiatan.parent_id)');
            $table->string('sumber', 10)->comment('JADWAL|PROGRES|TANPA');
            $table->date('jadwal_mulai')->nullable();
            $table->date('jadwal_akhir')->nullable();
            $table->unsignedSmallInteger('bulan_total')->nullable()->comment('Jumlah bulan terjadwal');
            $table->unsignedSmallInteger('bulan_rencana')->nullable()->comment('Bulan terjadwal s.d. cut-off');
            $table->unsignedSmallInteger('bulan_realisasi')->nullable()->comment('Bulan terealisasi s.d. cut-off');
            $table->smallInteger('deviasi_bulan')->nullable()->comment('bulan_realisasi - bulan_rencana (negatif = tertinggal)');
            $table->decimal('target_persen', 7, 2)->nullable();
            $table->decimal('realisasi_persen', 7, 2)->nullable();
            $table->decimal('deviasi_pp', 7, 2)->nullable();
            $table->string('status', 15)->comment('CP_TERLAMBAT|CP_BERISIKO|CP_SESUAI|CP_SELESAI|CP_BELUM|CP_TANPA');
            $table->timestamp('created_at')->useCurrent();
            $table->unique(['periode_cutoff_id', 'kegiatan_id']);
            $table->index(['periode_cutoff_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('snapshot_critical_path');
        Schema::dropIfExists('kegiatan_jadwal');
        Schema::table('kegiatan', fn (Blueprint $table) => $table->dropColumn(['jadwal_mulai', 'jadwal_akhir']));
    }
};
