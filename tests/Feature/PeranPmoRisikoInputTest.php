<?php

namespace Tests\Feature;

use Database\Seeders\PeranSeeder;
use Database\Seeders\ReferensiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\Support\BuatDataPsn;
use Tests\TestCase;

/** Instalasi lama: peran PMO tanpa risiko.input diselaraskan oleh migrasi 2026_12_18_100000. */
class PeranPmoRisikoInputTest extends TestCase
{
    use BuatDataPsn, RefreshDatabase;

    public function test_migrasi_memberi_pmo_izin_risiko_input(): void
    {
        $this->seed([ReferensiSeeder::class, PeranSeeder::class]);
        $pmo = Role::where('name', 'Tim Koordinasi/PMO')->firstOrFail();
        $pmo->revokePermissionTo('risiko.input');
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $u = $this->buatPengguna('Tim Koordinasi/PMO');
        $this->actingAs($u)->get(route('lapangan.create'))->assertForbidden();

        (require database_path('migrations/2026_12_18_100000_beri_pmo_izin_risiko_input.php'))->up();

        $this->assertTrue($u->fresh()->can('risiko.input'));
        $this->actingAs($u->fresh())->get(route('lapangan.create'))->assertOk();
    }
}
