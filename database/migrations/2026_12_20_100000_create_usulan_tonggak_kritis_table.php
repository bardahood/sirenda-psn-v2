<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Jalur kritis tahap perencanaan (notulensi serah terima butir 10; docs/jalur-kritis-perencanaan.md). Aditif.
 * Tonggak kesiapan pra-konstruksi / pra-peluncuran per usulan PSN, memakai katalog kode
 * psn_dashboard.evaluasi_status.milestone agar dapat diteruskan ke B3 Form Evaluasi Status PSN.
 * Status jadwal (terlambat/mendekati/sesuai), prakiraan mulai, dan uji KU3 dihitung, tidak disimpan.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('usulan_tonggak_kritis', function (Blueprint $table) {
            $table->id();
            $table->foreignId('usulan_id')->constrained('usulan_psn')->cascadeOnDelete();
            $table->unsignedSmallInteger('urutan')->default(0);
            $table->string('kode', 30)->comment('Kode katalog evaluasi_status.milestone (FISIK/NON_FISIK), mis. FS, KKPR, PENLOK, GROUNDBREAKING');
            $table->string('nama_lain', 255)->nullable()->comment('Nama tonggak untuk kode LAIN/LAIN_NF');
            $table->boolean('is_kritis')->default(true)->comment('Tonggak berada di jalur kritis (keterlambatan menggeser mulai konstruksi)');
            $table->json('sebelumnya')->nullable()->comment('Kode tonggak pendahulu (finish-to-start)');
            $table->date('target_tanggal')->nullable()->comment('Rencana selesai');
            $table->date('realisasi_tanggal')->nullable()->comment('Tanggal selesai aktual');
            $table->string('status', 10)->default('BELUM')->comment('SELESAI|PROSES|BELUM|NA (evaluasi_status.status_milestone)');
            $table->string('pic', 255)->nullable()->comment('Penanggung jawab (instansi/unit)');
            $table->text('keterangan')->nullable()->comment('Kendala, dokumen bukti, atau catatan');
            $table->jejak(false);
            $table->unique(['usulan_id', 'kode']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('usulan_tonggak_kritis');
    }
};
