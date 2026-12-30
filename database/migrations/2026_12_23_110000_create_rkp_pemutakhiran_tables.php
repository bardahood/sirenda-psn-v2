<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Penampung daftar Pemutakhiran RKP (tindak lanjut rapat serah terima 18 Des 2026 butir 2d).
 * Tanpa unggah/input ulang: baris diisi otomatis dari PSN carry over + usulan baru direkomendasikan,
 * PMO hanya mencentang/mengecualikan lalu menetapkan FINAL.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rkp_pemutakhiran', function (Blueprint $t) {
            $t->id();
            $t->unsignedSmallInteger('tahun_rkp')->comment('Tahun RKP yang dimutakhirkan, mis. 2027');
            $t->string('judul', 255);
            $t->string('dasar_hukum', 255)->nullable()->comment('Nomor Perpres/dokumen setelah terbit (opsional)');
            $t->string('status', 20)->default('DRAFT')->comment('DRAFT | FINAL');
            $t->text('catatan')->nullable();
            $t->timestamp('kandidat_diperbarui_at')->nullable()->comment('Terakhir kandidat otomatis dihitung ulang');
            $t->foreignId('ditetapkan_oleh')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('ditetapkan_at')->nullable();
            $t->jejak();
            $t->index(['tahun_rkp', 'status']);
        });

        Schema::create('rkp_pemutakhiran_item', function (Blueprint $t) {
            $t->id();
            $t->foreignId('pemutakhiran_id')->constrained('rkp_pemutakhiran')->cascadeOnDelete();
            $t->string('sumber', 20)->comment('CARRY_OVER (PSN tahun sebelumnya) | USULAN_BARU (usulan direkomendasikan)');
            $t->string('ref', 40)->comment('psn:{id} | usulan:{id}; kunci unik per pemutakhiran');
            $t->foreignId('psn_id')->nullable()->constrained('psn')->nullOnDelete();
            $t->foreignId('usulan_id')->nullable()->constrained('usulan_psn')->nullOnDelete();
            $t->text('nama');
            $t->foreignId('klaster_id')->nullable()->constrained('ref_klaster')->nullOnDelete();
            $t->decimal('nilai_rp', 24, 2)->nullable()->comment('Nilai investasi (PSN) / nilai usulan, Rupiah penuh');
            $t->string('keterangan_status', 150)->nullable()->comment('Status PSN atau rekomendasi saat kandidat dihitung');
            $t->boolean('saran_sistem')->default(true)->comment('Saran otomatis: 1 = dimasukkan');
            $t->string('alasan_sistem', 255)->nullable();
            $t->boolean('dimasukkan')->default(true)->comment('Keputusan akhir (dikoreksi PMO)');
            $t->boolean('diubah_manual')->default(false)->comment('1 = PMO mengubah centang; tidak ditimpa saat kandidat diperbarui');
            $t->string('catatan_pmo', 500)->nullable();
            $t->boolean('masih_kandidat')->default(true)->comment('0 = tidak lagi memenuhi kriteria otomatis pada pembaruan terakhir');
            $t->jejak();
            $t->unique(['pemutakhiran_id', 'ref']);
            $t->index(['pemutakhiran_id', 'sumber', 'dimasukkan']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rkp_pemutakhiran_item');
        Schema::dropIfExists('rkp_pemutakhiran');
    }
};
