<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Lembar Monitoring Penilaian Proyek PSN (tim perencanaan): satu baris per usulan, berisi status kelengkapan
 * dokumen, kloter & status pleno, hasil penilaian MCA yang dicatat tim, penetapan, dan kunjungan lapangan.
 * Nilai MCA di sini adalah catatan hasil penilaian tim (sumber: lembar Excel), bukan hasil ScoringService.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('usulan_monitoring', function (Blueprint $table) {
            $table->id();
            $table->foreignId('usulan_id')->unique()->constrained('usulan_psn')->cascadeOnDelete();
            $table->string('kunci_lembar', 64)->unique()->comment('kelompok + nama ternormalisasi (+ urutan bila ganda) untuk impor ulang');
            $table->string('kelompok', 20)->comment('USULAN_BARU|PENDING (bagian A/B lembar)');
            $table->unsignedSmallInteger('no_urut')->nullable();
            $table->string('status_usulan', 50)->nullable()->comment('Usulan Baru|Pending|Lainnya|Tidak Dinilai');
            $table->foreignId('klaster_pkpn_id')->nullable()->constrained('ref_klaster_pkpn')->nullOnDelete();
            $table->string('klaster_pkpn_teks', 255)->nullable();
            $table->string('lokasi_teks', 255)->nullable();
            $table->string('nilai_capex_teks', 255)->nullable()->comment('isian asli (Rp miliar)');
            $table->string('kluster', 255)->nullable()->comment('pengelompokan proyek sejenis, mis. Flyover/Underpass');
            $table->text('sumber_data')->nullable()->comment('sumber/tautan data usulan (PSI Bappenas)');
            $table->text('catatan_psi')->nullable();
            $table->string('target_2029', 100)->nullable();
            $table->boolean('ada_surat_pengusulan')->default(false);
            $table->boolean('ada_formulir_pengusulan')->default(false);
            $table->string('dokumen_kajian', 255)->nullable();
            $table->text('dokumen_lainnya')->nullable();
            $table->string('kloter', 30)->nullable();
            $table->string('status_pleno', 20)->nullable()->comment('SUDAH_PLENO|PENDALAMAN');
            $table->string('pic_penilai', 100)->nullable();
            $table->boolean('ada_form_penilaian')->default(false);
            $table->boolean('ada_ringkasan_penilaian')->default(false);
            $table->boolean('ada_ppt')->default(false);
            $table->string('kriteria_utama', 20)->nullable()->comment('LULUS|GAGAL|null; teks asli di kriteria_utama_teks');
            $table->string('kriteria_utama_teks', 100)->nullable();
            $table->decimal('kriteria_pendukung_persen', 6, 2)->nullable();
            $table->decimal('kriteria_kesiapan_persen', 6, 2)->nullable();
            $table->decimal('kriteria_tambahan_persen', 6, 2)->nullable();
            $table->decimal('nilai_mca_persen', 6, 2)->nullable();
            $table->string('status_mca', 20)->nullable()->comment('SELESAI|BELUM_MULAI');
            $table->text('catatan_penilaian')->nullable()->comment('catatan tambahan / tautan hasil penilaian');
            $table->text('rekomendasi')->nullable();
            $table->boolean('surat_deputi')->default(false);
            $table->boolean('surat_menteri')->default(false);
            $table->boolean('masuk_rkp')->default(false);
            $table->boolean('kunjungan_lapangan')->default(false);
            $table->string('kunjungan_waktu', 100)->nullable();
            $table->string('kunjungan_pic', 100)->nullable();
            $table->json('data_asli')->nullable()->comment('seluruh sel baris lembar (audit, termasuk kolom tanpa judul)');
            $table->jejak();
            $table->index(['kelompok', 'kloter']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('usulan_monitoring');
    }
};
