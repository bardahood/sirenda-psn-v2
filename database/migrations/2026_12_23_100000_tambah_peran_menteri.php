<?php

use Database\Seeders\PeranSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Peran "Menteri" (tindak lanjut rapat serah terima 18 Des 2026): ringkasan + laporan.
 * Hanya menambah peran bila belum ada; izin peran yang sudah ada tidak ditimpa.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable(config('permission.table_names.roles', 'roles'))) {
            return;
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $izin = [];
        foreach (PeranSeeder::MATRIKS['Menteri'] as $modul => $tingkat) {
            foreach (array_slice(PeranSeeder::TINGKAT, 0, array_search($tingkat, PeranSeeder::TINGKAT) + 1) as $aksi) {
                $izin[] = Permission::findOrCreate("{$modul}.{$aksi}")->name;
            }
        }
        $role = Role::findOrCreate('Menteri');
        if ($role->wasRecentlyCreated || $role->permissions()->doesntExist()) {
            $role->syncPermissions($izin);
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        // Aditif: peran tidak dihapus otomatis (mungkin sudah dipakai akun).
    }
};
