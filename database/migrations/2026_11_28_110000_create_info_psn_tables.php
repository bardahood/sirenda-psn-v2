<?php

use Database\Seeders\PeranSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Menu Info PSN: berita/artikel, galeri foto, dan video sematan (YouTube, Vimeo, Instagram, TikTok, Facebook,
 * Google Drive). Izin info.* (lihat untuk semua peran, kelola untuk Tim Koordinasi/PMO dan Super Admin).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('info_konten', function (Blueprint $table) {
            $table->id();
            $table->string('jenis', 10)->comment('BERITA|GALERI|VIDEO');
            $table->string('judul', 255);
            $table->text('ringkasan')->nullable();
            $table->longText('isi')->nullable()->comment('teks artikel (paragraf dipisah baris kosong)');
            $table->foreignId('psn_id')->nullable()->constrained('psn')->nullOnDelete()->comment('PSN terkait (opsional)');
            $table->date('tanggal')->comment('tanggal berita/kegiatan');
            $table->string('sampul_path', 500)->nullable()->comment('disk public, info/{id}/...');
            $table->string('sumber_nama', 255)->nullable();
            $table->string('sumber_url', 1000)->nullable();
            $table->string('video_url', 1000)->nullable()->comment('tautan asli yang ditempel pengguna');
            $table->string('video_penyedia', 20)->nullable()->comment('YOUTUBE|VIMEO|INSTAGRAM|TIKTOK|FACEBOOK|GDRIVE');
            $table->string('video_embed', 1000)->nullable()->comment('alamat iframe yang dibangun aplikasi dari daftar putih');
            $table->string('status', 10)->default('DRAF')->comment('DRAF|TERBIT');
            $table->timestamp('terbit_at')->nullable();
            $table->unsignedInteger('dilihat')->default(0);
            $table->jejak();
            $table->index(['status', 'jenis', 'tanggal']);
        });

        Schema::create('info_media', function (Blueprint $table) {
            $table->id();
            $table->foreignId('konten_id')->constrained('info_konten')->cascadeOnDelete();
            $table->string('path', 500);
            $table->string('keterangan', 500)->nullable();
            $table->unsignedSmallInteger('urutan')->default(0);
            $table->jejak(false);
            $table->index(['konten_id', 'urutan']);
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();
        foreach (PeranSeeder::TINGKAT as $aksi) {
            Permission::findOrCreate("info.{$aksi}");
        }
        foreach (PeranSeeder::MATRIKS as $peran => $hak) {
            $tingkat = $hak['info'] ?? $hak['*'] ?? null;
            if ($tingkat && ($role = Role::where('name', $peran)->first())) {
                $role->givePermissionTo(array_map(fn ($a) => "info.{$a}", array_slice(PeranSeeder::TINGKAT, 0, array_search($tingkat, PeranSeeder::TINGKAT) + 1)));
            }
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Schema::dropIfExists('info_media');
        Schema::dropIfExists('info_konten');
        Permission::where('name', 'like', 'info.%')->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
