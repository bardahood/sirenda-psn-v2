<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Penyesuaian integrasi SIF menurut "ERD Integrasi Usulan PSN ↔ Dashboard PSN" (18 Des 2026); docs/integrasi-psi.md §2.
 * Aditif: kolom tarik baru (status SIF, profil_psn, infomemo, kanvas diagram), id lampiran SIF, tinjauan lampiran &
 * catatan per isian yang dikirim balik lewat POST /{kode}/penilaian, asal SIF pada kegiatan critical path PSN, dan
 * realisasi bulanan butir critical path asal SIF.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('usulan_psi', function (Blueprint $table) {
            $table->string('status_sif', 20)->nullable()->after('status_psi')->comment('usulan_psns.status di SIF: submitted|under_review|pmo_assessed|revision_needed|approved|rejected');
            $table->boolean('sudah_dinilai_sif')->nullable()->after('status_sif')->comment('sudah_dinilai pada daftar SIF (GET /)');
            $table->json('profil_psn')->nullable()->after('kontak')->comment('profil_psn SIF: pemrakarsa, penanggung_jawab, sumber_pembiayaan, nilai_investasi_miliar, provinsi[]');
            $table->json('infomemo')->nullable()->after('profil_psn')->comment('data_umum.infomemo SIF (profil proyek)');
            $table->json('diagram_jalur_kritis')->nullable()->after('diagram_jalur_kritis_url')->comment('kesiapan.jalur_kritis_anotasi[] (kanvas SIF)');
            $table->json('struktur_kelembagaan')->nullable()->after('diagram_jalur_kritis')->comment('kesiapan.struktur_kelembagaan {pihak[], relasi[]} (kanvas SIF)');
        });

        Schema::table('usulan_jalur_kritis', function (Blueprint $table) {
            $table->decimal('durasi_bulan', 6, 1)->nullable()->after('target_selesai')->comment('jalur_kritis[].durasi SIF (bulan)');
            $table->text('strategi')->nullable()->after('durasi_bulan')->comment('jalur_kritis[].strategi SIF');
            $table->json('kanvas')->nullable()->after('strategi')->comment('posisi diagram SIF {x,y,w,h}');
        });

        Schema::table('usulan_dokumen', function (Blueprint $table) {
            $table->unsignedBigInteger('sif_lampiran_id')->nullable()->after('usulan_id')->comment('usulan_psn_attachments.id di SIF');
            $table->string('review_status_sif', 20)->nullable()->after('sha256')->comment('review_status lampiran di SIF: pending|sesuai|perlu_perbaikan');
        });

        // Tinjauan PMO per lampiran SIF; terpisah dari usulan_dokumen (yang diganti setiap impor) agar tidak hilang.
        Schema::create('usulan_tinjauan_lampiran', function (Blueprint $table) {
            $table->id();
            $table->foreignId('usulan_id')->constrained('usulan_psn')->cascadeOnDelete();
            $table->unsignedBigInteger('sif_lampiran_id')->comment('usulan_psn_attachments.id di SIF');
            $table->string('review_status', 20)->default('pending')->comment('pending|sesuai|perlu_perbaikan (attachment_reviews[].review_status)');
            $table->text('review_note')->nullable()->comment('maks. 5.000 karakter');
            $table->jejak(false);
            $table->unique(['usulan_id', 'sif_lampiran_id']);
        });

        // Catatan PMO per isian usulan (field_notes): path SIF, mis. data_umum.klaster, data_umum.infomemo.eirr.
        Schema::create('usulan_catatan_isian', function (Blueprint $table) {
            $table->id();
            $table->foreignId('usulan_id')->constrained('usulan_psn')->cascadeOnDelete();
            $table->string('path', 150)->comment('path field SIF (field_notes key)');
            $table->text('catatan')->comment('maks. 5.000 karakter');
            $table->jejak(false);
            $table->unique(['usulan_id', 'path']);
        });

        // Realisasi bulanan butir critical path asal SIF (dicatat di Detail PSN > KP/RO). Milik dashboard: tidak terhapus saat
        // impor ulang PEKS3; kegiatan_jadwal dibangun ulang dari usulan_jalur_kritis (rencana) + tabel ini (realisasi).
        Schema::create('cp_sif_realisasi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('usulan_id')->constrained('usulan_psn')->cascadeOnDelete();
            $table->string('kode', 30)->comment('usulan_jalur_kritis.kode (id kegiatan jalur kritis di SIF)');
            $table->unsignedSmallInteger('tahun');
            $table->unsignedTinyInteger('bulan')->comment('1-12');
            $table->jejak(false);
            $table->unique(['usulan_id', 'kode', 'tahun', 'bulan']);
        });

        Schema::table('kegiatan', function (Blueprint $table) {
            $table->string('sumber_cp', 10)->nullable()->after('is_critical_path')->comment('asal butir critical path: SIRENDA|SIF');
        });
    }

    public function down(): void
    {
        Schema::table('kegiatan', fn (Blueprint $t) => $t->dropColumn('sumber_cp'));
        Schema::dropIfExists('cp_sif_realisasi');
        Schema::dropIfExists('usulan_catatan_isian');
        Schema::dropIfExists('usulan_tinjauan_lampiran');
        Schema::table('usulan_dokumen', fn (Blueprint $t) => $t->dropColumn(['sif_lampiran_id', 'review_status_sif']));
        Schema::table('usulan_jalur_kritis', fn (Blueprint $t) => $t->dropColumn(['durasi_bulan', 'strategi', 'kanvas']));
        Schema::table('usulan_psi', fn (Blueprint $t) => $t->dropColumn(['status_sif', 'sudah_dinilai_sif', 'profil_psn', 'infomemo', 'diagram_jalur_kritis', 'struktur_kelembagaan']));
    }
};
