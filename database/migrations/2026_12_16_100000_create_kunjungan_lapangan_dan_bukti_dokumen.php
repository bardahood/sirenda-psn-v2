<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Monitoring lapangan & bukti dokumen (aditif).
 * - kunjungan_lapangan: kunjungan lapangan per PSN (tanggal, tim, lokasi, kondisi aktual, hasil verifikasi,
 *   temuan, rekomendasi, tindak lanjut) yang dapat dijadikan isu debottlenecking.
 * - psn_dokumen: jenis dokumen (§6.17), metadata berkas, dan tautan bukti ke isu / aksi tindak lanjut / kunjungan.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kunjungan_lapangan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('psn_id')->constrained('psn')->cascadeOnDelete();
            $table->date('tanggal_kunjungan');
            $table->string('lokasi', 500)->comment('Lokasi/titik yang dikunjungi');
            $table->text('tim')->comment('Anggota tim kunjungan beserta instansinya');
            $table->text('kondisi_aktual')->nullable();
            $table->string('hasil_verifikasi', 20)->comment('SESUAI|SEBAGIAN|TIDAK_SESUAI — kesesuaian kondisi lapangan dengan data yang dilaporkan');
            $table->decimal('progres_lapangan', 5, 2)->nullable()->comment('Progres fisik hasil pengamatan lapangan (%)');
            $table->text('temuan')->nullable();
            $table->text('rekomendasi')->nullable();
            $table->text('tindak_lanjut')->nullable();
            $table->foreignId('isu_id')->nullable()->constrained('isu')->nullOnDelete()->comment('Isu debottlenecking yang dibuat dari temuan');
            $table->jejak();
            $table->index(['psn_id', 'tanggal_kunjungan']);
        });

        Schema::table('psn_dokumen', function (Blueprint $table) {
            $table->string('jenis', 30)->nullable()->after('kategori_id')->comment('Jenis dokumen (config psn_dashboard.dokumen.jenis), mis. PERENCANAAN|LAPORAN_PROGRES|FOTO_LAPANGAN');
            $table->date('tanggal_dokumen')->nullable()->after('deskripsi');
            $table->string('nama_berkas', 255)->nullable()->after('path');
            $table->unsignedBigInteger('ukuran')->nullable()->after('nama_berkas')->comment('Ukuran berkas (byte)');
            $table->string('mime', 100)->nullable()->after('ukuran');
            $table->foreignId('isu_id')->nullable()->after('mime')->constrained('isu')->nullOnDelete();
            $table->foreignId('isu_tindak_lanjut_id')->nullable()->after('isu_id')->constrained('isu_tindak_lanjut')->nullOnDelete();
            $table->foreignId('kunjungan_lapangan_id')->nullable()->after('isu_tindak_lanjut_id')->constrained('kunjungan_lapangan')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('psn_dokumen', function (Blueprint $table) {
            $table->dropConstrainedForeignId('kunjungan_lapangan_id');
            $table->dropConstrainedForeignId('isu_tindak_lanjut_id');
            $table->dropConstrainedForeignId('isu_id');
            $table->dropColumn(['jenis', 'tanggal_dokumen', 'nama_berkas', 'ukuran', 'mime']);
        });
        Schema::dropIfExists('kunjungan_lapangan');
    }
};
