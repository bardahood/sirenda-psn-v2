<?php

namespace Tests\Feature;

use Database\Seeders\PeranSeeder;
use Database\Seeders\ReferensiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\BuatDataPsn;
use Tests\TestCase;

/** Panduan & SOP (dokumen serah terima) dan pemetaan peran tata kelola data. */
class PanduanSopTest extends TestCase
{
    use BuatDataPsn, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([ReferensiSeeder::class, PeranSeeder::class]);
    }

    public function test_semua_berkas_panduan_ada(): void
    {
        foreach (config('psn_dashboard.panduan.dokumen') as $slug => $d) {
            $this->assertFileExists(base_path($d['berkas']), "Berkas panduan {$slug} tidak ada");
        }
    }

    public function test_dokumen_tampil_sesuai_izin(): void
    {
        $op = $this->buatPengguna('Operator K/L', '07');
        $this->actingAs($op)->get(route('panduan.index'))->assertOk()
            ->assertSee('SOP Pemutakhiran Data')->assertSee('Tata Kelola Data')->assertDontSee('Panduan Administrator');
        $this->actingAs($op)->get(route('panduan.show', 'sop-pemutakhiran-data'))->assertOk()
            ->assertSee('<h1>SOP Pemutakhiran Data Dashboard PSN</h1>', false)->assertSee('<table>', false);
        $this->actingAs($op)->get(route('panduan.show', 'tata-kelola-data'))->assertOk()->assertSee('Data Steward');
        // Dokumen administrator & slug tak dikenal → 404.
        $this->actingAs($op)->get(route('panduan.show', 'panduan-administrator'))->assertNotFound();
        $this->actingAs($op)->get('/panduan/..%2F.env')->assertNotFound();
        $this->actingAs($op)->get(route('panduan.show', 'tidak-ada'))->assertNotFound();

        $admin = $this->buatPengguna('Super Admin');
        $this->actingAs($admin)->get(route('panduan.show', 'panduan-administrator'))->assertOk()->assertSee('Cadangan dan pemulihan');
        // Tabel peran tata kelola di Pengaturan → Peran.
        $this->actingAs($admin)->get(route('pengaturan.peran.index'))->assertOk()
            ->assertSee('Peran Tata Kelola Data')->assertSee('Data Owner')->assertSee('Decision Maker');

        auth()->logout();
        $this->get(route('panduan.index'))->assertRedirect('/login');
    }
}
