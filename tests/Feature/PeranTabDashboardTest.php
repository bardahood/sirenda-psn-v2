<?php

namespace Tests\Feature;

use App\Support\MenuAplikasi;
use Database\Seeders\PeranSeeder;
use Database\Seeders\ReferensiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\Support\BuatDataPsn;
use Tests\TestCase;

/** Pengaturan > Peran & Hak Akses: centang tab menu Dashboard per peran. */
class PeranTabDashboardTest extends TestCase
{
    use BuatDataPsn, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([ReferensiSeeder::class, PeranSeeder::class]);
    }

    private function simpan(Role $role, array $tab, array $hak = ['ringkasan' => 'lihat', 'laporan' => 'lihat'])
    {
        return $this->actingAs($this->buatPengguna('Super Admin'))
            ->put('/pengaturan/peran/'.$role->id, ['hak' => $hak, 'tab' => $tab, 'tab_diatur' => 1]);
    }

    public function test_peran_lama_tanpa_pengaturan_tab_membuka_semua_tab(): void
    {
        $u = $this->buatPengguna('Pimpinan');
        foreach (['/dashboard', '/dashboard/pimpinan', '/dashboard/pelaksanaan', '/dashboard/peringatan', '/dashboard/critical-path', '/dashboard/manfaat'] as $url) {
            $this->actingAs($u)->get($url)->assertOk();
        }
        $this->actingAs($this->buatPengguna('Super Admin'))->get('/pengaturan/peran?peran='.Role::findByName('Pimpinan')->id)
            ->assertOk()->assertSee('Tab menu Dashboard')->assertSee('Ringkasan Pimpinan')->assertSee('Manfaat &amp; Dampak', false);
    }

    public function test_centang_tab_membatasi_halaman_api_dan_tab_bar(): void
    {
        $role = Role::findByName('Pimpinan');
        $this->simpan($role, ['pimpinan', 'critical-path'])->assertRedirect()->assertSessionHas('status');
        $this->assertTrue($role->fresh()->hasPermissionTo('dashboard.pimpinan'));
        $this->assertDatabaseHas('audit_log', ['tabel' => 'roles', 'record_id' => $role->id, 'aksi' => 'UPDATE']);

        $u = $this->buatPengguna('Pimpinan');
        $this->actingAs($u)->get('/dashboard')->assertForbidden();
        $this->actingAs($u)->get('/dashboard/manfaat')->assertForbidden();
        $this->actingAs($u)->getJson('/api/v1/dashboard/ikhtisar')->assertForbidden();
        $this->actingAs($u)->getJson('/api/v1/dashboard/kpi')->assertOk(); // endpoint bersama
        $html = $this->actingAs($u)->get('/dashboard/pimpinan')->assertOk()->getContent();
        preg_match('#<nav[^>]*aria-label="Tampilan dashboard"[^>]*>(.*?)</nav>#s', $html, $tab);
        $this->assertStringContainsString('Ringkasan Pimpinan', $tab[1]);
        $this->assertStringContainsString('Critical Path', $tab[1]);
        $this->assertStringNotContainsString('Ikhtisar Profile', $tab[1]);
        // Menu Dashboard di topbar & halaman awal menuju tab pertama yang diizinkan.
        $this->assertSame('/dashboard/pimpinan', collect(MenuAplikasi::untuk($u))->firstWhere(0, 'Dashboard')[2]);
        $this->assertSame('/dashboard/pimpinan', MenuAplikasi::halamanAwal($u));
    }

    public function test_dashboard_dicentang_tanpa_tab_ditolak_dan_tanpa_dashboard_tab_dihapus(): void
    {
        $role = Role::findByName('Pimpinan');
        $this->simpan($role, [])->assertSessionHasErrors('tab');
        $this->simpan($role, ['ikhtisar'], ['laporan' => 'lihat'])->assertSessionHas('status');
        $this->assertFalse($role->fresh()->permissions->pluck('name')->contains(fn ($n) => str_starts_with($n, 'dashboard.')));
    }

    public function test_super_admin_selalu_semua_tab(): void
    {
        $this->actingAs($this->buatPengguna('Super Admin'))->get('/dashboard/manfaat')->assertOk();
    }
}
