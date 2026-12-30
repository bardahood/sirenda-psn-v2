<?php

namespace Tests\Feature;

use App\Support\PanelDashboard;
use Database\Seeders\PeranSeeder;
use Database\Seeders\ReferensiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\Support\BuatDataPsn;
use Tests\TestCase;

/** Pengaturan > Peran & Hak Akses: panel (visual) tiap tab Dashboard yang ditampilkan per peran. */
class PeranPanelDashboardTest extends TestCase
{
    use BuatDataPsn, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([ReferensiSeeder::class, PeranSeeder::class]);
    }

    private function simpan(Role $role, ?array $panel)
    {
        $isi = ['hak' => ['ringkasan' => 'lihat'], 'tab' => array_keys(config('psn_dashboard.rbac.tab_dashboard')), 'tab_diatur' => 1];
        if ($panel !== null) {
            $isi += ['panel' => $panel, 'panel_diatur' => 1];
        }

        return $this->actingAs($this->buatPengguna('Super Admin'))->put('/pengaturan/peran/'.$role->id, $isi);
    }

    public function test_peran_lama_menampilkan_semua_panel_dengan_lebar_asli(): void
    {
        $html = $this->actingAs($this->buatPengguna('Pimpinan'))->get('/dashboard')->assertOk()->getContent();
        foreach (['IKH_RKP', 'IKH_SKEMA', 'IKH_WILAYAH', 'IKH_STATUS'] as $kode) {
            $this->assertStringContainsString('id="judul-'.$kode.'"', $html);
        }
        $this->assertStringContainsString('md:col-span-2 layar:col-[span_15/span_15]', $html);
        $this->assertStringContainsString('layar:grid-rows-[auto_repeat(2,minmax(0,1fr))]', $html);

        $this->actingAs($this->buatPengguna('Super Admin'))->get('/pengaturan/peran?peran='.Role::findByName('Pimpinan')->id)
            ->assertOk()->assertSee('Panel ditampilkan')->assertSee('Porsi Skema Pendanaan')->assertSee('Kartu angka utama');
    }

    public function test_panel_tersembunyi_tidak_dirender_dan_sisanya_melebar(): void
    {
        $role = Role::findByName('Pimpinan');
        $this->simpan($role, ['ikhtisar.KARTU', 'ikhtisar.IKH_RKP', 'ikhtisar.IKH_WILAYAH', 'ikhtisar.IKH_STATUS', 'pelaksanaan.PL_KUADRAN', 'pelaksanaan.PL_PERHATIAN'])
            ->assertRedirect()->assertSessionHas('status');
        $role->refresh();
        $this->assertTrue($role->hasPermissionTo('panel.diatur'));
        $this->assertTrue($role->hasPermissionTo('panel.ikhtisar.IKH_RKP'));
        $this->assertFalse($role->permissions->contains('name', 'panel.ikhtisar.IKH_SKEMA'));

        $u = $this->buatPengguna('Pimpinan');
        $html = $this->actingAs($u)->get('/dashboard')->assertOk()->getContent();
        $this->assertStringNotContainsString('id="judul-IKH_SKEMA"', $html);
        $this->assertStringNotContainsString('x-ref="skema"', $html);
        $this->assertStringContainsString('md:col-span-2 layar:col-span-full', $html); // IKH_RKP sendirian di barisnya

        // Pelaksanaan: tanpa kartu, baris 2 kosong -> satu baris panel mengisi layar; lebar proporsional 8:9 -> 11 + 13.
        $html = $this->actingAs($u)->get('/dashboard/pelaksanaan')->assertOk()->getContent();
        $this->assertStringNotContainsString('x-for="k in kartuPl"', $html);
        $this->assertStringNotContainsString('id="judul-PL_KEPATUHAN"', $html);
        $this->assertStringContainsString('id="judul-PL_KUADRAN"', $html);
        $this->assertStringContainsString('layar:grid-rows-[minmax(0,1fr)]', $html);
        $this->assertStringContainsString('layar:col-[span_11/span_11]', $html);
        $this->assertStringContainsString('layar:col-[span_13/span_13]', $html);

        // Tab tanpa satu pun panel dicentang: pesan, bukan halaman kosong.
        $this->actingAs($u)->get('/dashboard/manfaat')->assertOk()->assertSee('Semua panel tab ini disembunyikan untuk peran Anda');
    }

    public function test_formulir_tanpa_penanda_mempertahankan_panel_dan_super_admin_penuh(): void
    {
        $role = Role::findByName('Pimpinan');
        $this->simpan($role, ['ikhtisar.IKH_RKP']);
        $this->simpan($role, null);
        $nama = $role->fresh()->permissions->pluck('name');
        $this->assertTrue($nama->contains('panel.diatur'));
        $this->assertTrue($nama->contains('panel.ikhtisar.IKH_RKP'));

        $admin = $this->buatPengguna('Super Admin');
        $this->assertSame(array_keys(PanelDashboard::panel('manfaat')), PanelDashboard::terlihat($admin, 'manfaat'));
    }

    public function test_panel_dimatikan_di_config_pimpinan_tetap_tersembunyi(): void
    {
        config(['psn_dashboard.ringkasan_pimpinan.panel.PIM_RESMI' => false]);
        $html = $this->actingAs($this->buatPengguna('Super Admin'))->get('/dashboard/pimpinan')->assertOk()->getContent();
        $this->assertStringNotContainsString('id="judul-PIM_RESMI"', $html);
        // PIM_PERHATIAN 9 + PIM_KLASTER 8 -> 13 + 11.
        $this->assertStringContainsString('layar:col-[span_13/span_13]', $html);
    }
}
