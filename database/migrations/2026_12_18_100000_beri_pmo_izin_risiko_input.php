<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Menyelaraskan peran Tim Koordinasi/PMO dengan PeranSeeder::MATRIKS (risiko => input) pada instalasi yang sudah
 * berjalan. Seeder tidak menimpa peran yang sudah ada, sehingga tanpa migrasi ini PMO tidak dapat mengisi
 * debottlenecking isu, mencatat kunjungan lapangan, mengunggah bukti dokumen, atau menambah titik lokasi.
 * Hanya menambah izin (aditif); izin lain tidak diubah.
 */
return new class extends Migration
{
    private const PERAN = 'Tim Koordinasi/PMO';

    public function up(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $role = Role::where('name', self::PERAN)->first();
        if ($role) {
            $role->givePermissionTo([Permission::findOrCreate('risiko.lihat'), Permission::findOrCreate('risiko.input')]);
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        // Izin dibiarkan: bawaan PeranSeeder untuk PMO memang risiko.input; mencabutnya dapat menghapus pengaturan admin.
    }
};
