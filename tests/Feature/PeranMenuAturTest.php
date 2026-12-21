<?php

namespace Tests\Feature;

use App\Support\MenuAplikasi;
use Database\Seeders\PeranSeeder;
use Database\Seeders\ReferensiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\Support\BuatDataPsn;
use Tests\TestCase;

/** Pengaturan > Peran & Hak Akses: centang menu Pengisian, Lapangan, Peta, dan Kamus per peran. */
class PeranMenuAturTest extends TestCase
{
    use BuatDataPsn, RefreshDatabase;

    private const HAK = ['ringkasan' => 'lihat', 'detail' => 'input', 'risiko' => 'lihat'];

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([ReferensiSeeder::class, PeranSeeder::class]);
    }

    private function simpan(Role $role, ?array $menu, array $hak = self::HAK)
    {
        $isi = ['hak' => $hak, 'tab' => ['ikhtisar'], 'tab_diatur' => 1];
        if ($menu !== null) {
            $isi += ['menu' => $menu, 'menu_diatur' => 1];
        }

        return $this->actingAs($this->buatPengguna('Super Admin'))->put('/pengaturan/peran/'.$role->id, $isi);
    }

    private function urlMenu($u): array
    {
        return array_column(MenuAplikasi::untuk($u), 2);
    }

    public function test_peran_lama_tanpa_pengaturan_membuka_keempat_menu(): void
    {
        $u = $this->buatPengguna('Tim Koordinasi/PMO');
        foreach (['/peta', '/kamus-indikator', '/monitoring-lapangan'] as $url) {
            $this->actingAs($u)->get($url)->assertOk();
        }
        $this->actingAs($this->buatPengguna('Super Admin'))->get('/pengaturan/peran?peran='.Role::findByName('Pimpinan')->id)
            ->assertOk()->assertSee('Akses menu Pengisian, Lapangan, Peta &amp; Kamus', false)->assertSee('Monitoring Lapangan');
    }

    public function test_menu_tidak_dicentang_disembunyikan_dan_ditolak(): void
    {
        $role = Role::create(['name' => 'Analis Uji', 'guard_name' => 'web']);
        $this->simpan($role, ['peta'])->assertRedirect()->assertSessionHas('status');
        $role->refresh();
        $this->assertTrue($role->hasPermissionTo('menu.diatur'));
        $this->assertTrue($role->hasPermissionTo('menu.peta'));
        $this->assertFalse($role->permissions->contains('name', 'menu.kamus'));
        $this->assertDatabaseHas('audit_log', ['tabel' => 'roles', 'record_id' => $role->id, 'aksi' => 'UPDATE']);

        $u = $this->buatPengguna('Analis Uji');
        $this->actingAs($u)->get('/peta')->assertOk();
        $this->actingAs($u)->getJson('/api/v1/peta')->assertOk();
        $this->actingAs($u)->get('/kamus-indikator')->assertForbidden();
        $this->actingAs($u)->get('/pengisian')->assertForbidden();
        $this->actingAs($u)->get('/monitoring-lapangan')->assertForbidden();
        $this->actingAs($u)->getJson('/api/v1/kamus-indikator')->assertOk(); // ⓘ panel tetap jalan
        $menu = $this->urlMenu($u);
        $this->assertContains('/peta', $menu);
        $this->assertNotContains('/kamus-indikator', $menu);
        $this->assertNotContains('/pengisian', $menu);
        $this->assertNotContains('/monitoring-lapangan', $menu);

        // Peta dicabut, Kamus dibuka.
        $this->simpan($role, ['kamus']);
        $u = $u->fresh();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $this->actingAs($u)->get('/peta')->assertForbidden();
        $this->actingAs($u)->getJson('/api/v1/peta')->assertForbidden();
        $this->actingAs($u)->get('/kamus-indikator')->assertOk();
    }

    public function test_menu_tetap_memerlukan_modul_prasyarat(): void
    {
        $role = Role::create(['name' => 'Analis Uji', 'guard_name' => 'web']);
        $this->simpan($role, ['pengisian', 'peta', 'lapangan', 'kamus'], ['laporan' => 'lihat']);
        $u = $this->buatPengguna('Analis Uji');
        $this->actingAs($u)->get('/peta')->assertForbidden();
        $this->actingAs($u)->get('/pengisian')->assertForbidden();
        $this->actingAs($u)->get('/kamus-indikator')->assertOk();
        $this->assertSame(['/laporan', '/kamus-indikator'], $this->urlMenu($u));
    }

    public function test_formulir_tanpa_penanda_mempertahankan_pengaturan_menu(): void
    {
        $role = Role::create(['name' => 'Analis Uji', 'guard_name' => 'web']);
        $this->simpan($role, ['kamus']);
        $this->simpan($role, null);
        $nama = $role->fresh()->permissions->pluck('name');
        $this->assertTrue($nama->contains('menu.diatur'));
        $this->assertTrue($nama->contains('menu.kamus'));
        $this->assertFalse($nama->contains('menu.peta'));
    }

    public function test_super_admin_selalu_semua_menu(): void
    {
        $u = $this->buatPengguna('Super Admin');
        $this->assertEmpty(array_diff(['/pengisian', '/monitoring-lapangan', '/peta', '/kamus-indikator'], $this->urlMenu($u)));
    }
}
