<?php

namespace Tests\Feature;

use App\Models\UsulanPsn;
use App\Models\UsulanTitik;
use Database\Seeders\PeranSeeder;
use Database\Seeders\ReferensiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Support\BuatDataPsn;
use Tests\TestCase;

/**
 * Catatan 29 Des butir 2 & 8: fasilitas kemudahan PSN tampil di usulan; titik/garis koordinat lokasi usulan
 * (input dashboard + dari SIF), peringatan usulan tanpa koordinat.
 */
class UsulanTitikTest extends TestCase
{
    use BuatDataPsn, RefreshDatabase;

    protected const TOKEN = 'token-uji-psi-0123456789';

    protected UsulanPsn $usulan;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([ReferensiSeeder::class, PeranSeeder::class]);
        $this->usulan = UsulanPsn::withoutGlobalScopes()->create(['tahun_rkp' => 2027, 'nama' => 'Tol Usulan', 'jenis_pengusul' => 'KL',
            'is_infrastruktur' => true, 'unit_kerja_id' => $this->ref('ref_unit_kerja', '07')]);
    }

    public function test_fasilitas_dan_peringatan_tanpa_koordinat(): void
    {
        $this->actingAs($this->buatPengguna('Tim Koordinasi/PMO'));
        $this->get(route('perencanaan.show', $this->usulan))->assertOk()
            ->assertSee('Fasilitas kemudahan bila ditetapkan PSN')
            ->assertSee('Pendanaan pengadaan lahan melalui LMAN')
            ->assertSee('belum memiliki titik koordinat lokasi');
        $this->get(route('perencanaan.index'))->assertOk()->assertSee('Tanpa koordinat')->assertSee('1 usulan belum memiliki titik koordinat lokasi');
        $this->get(route('perencanaan.index', ['koordinat' => 'belum']))->assertOk()->assertSee('Tol Usulan')->assertSee('Tampilkan semua');
    }

    public function test_tambah_titik_dan_garis_lalu_peringatan_hilang(): void
    {
        $this->actingAs($this->buatPengguna('Tim Koordinasi/PMO'));
        $this->post(route('perencanaan.titik.store', $this->usulan), ['jenis' => 'TITIK', 'nama' => 'Gerbang tol', 'lat' => '-6.2', 'lng' => '106.8'])
            ->assertRedirect(route('perencanaan.show', [$this->usulan, 'tab' => 'lokasi']).'#h-titik');
        $this->post(route('perencanaan.titik.store', $this->usulan), ['jenis' => 'GARIS', 'nama' => 'Ruas A-B', 'koordinat_teks' => "-6.2, 106.8\n-6.25 106.9\n-6.3, 107.0"])
            ->assertRedirect();
        $t = UsulanTitik::where('usulan_id', $this->usulan->id)->orderBy('id')->get();
        $this->assertSame(['TITIK', 'GARIS'], $t->pluck('jenis')->all());
        $this->assertEquals([[-6.2, 106.8]], $t[0]->koordinat);
        $this->assertCount(3, $t[1]->koordinat);
        $this->assertSame('MANUAL', $t[1]->sumber);
        $this->assertTrue(DB::table('audit_log')->where('tabel', 'usulan_titik')->exists());

        $this->get(route('perencanaan.show', [$this->usulan, 'tab' => 'lokasi']))->assertOk()
            ->assertSee('Ruas A-B')->assertSee('3 simpul')->assertDontSee('belum memiliki titik koordinat lokasi');
        $this->get(route('perencanaan.index'))->assertOk()->assertDontSee('Tanpa koordinat');

        // Validasi: garis satu titik, koordinat di luar Indonesia.
        $this->post(route('perencanaan.titik.store', $this->usulan), ['jenis' => 'GARIS', 'nama' => 'X', 'koordinat_teks' => '-6.2, 106.8'])->assertSessionHasErrors('koordinat_teks');
        $this->post(route('perencanaan.titik.store', $this->usulan), ['jenis' => 'TITIK', 'nama' => 'X', 'lat' => '40', 'lng' => '106.8'])->assertSessionHasErrors('lat');

        $this->put(route('perencanaan.titik.update', [$this->usulan, $t[0]->id]), ['jenis' => 'TITIK', 'nama' => 'Gerbang tol utama', 'lat' => '-6.21', 'lng' => '106.81'])->assertRedirect();
        $this->assertSame('Gerbang tol utama', $t[0]->fresh()->nama);
        $this->delete(route('perencanaan.titik.destroy', [$this->usulan, $t[0]->id]))->assertRedirect();
        $this->assertSoftDeleted('usulan_titik', ['id' => $t[0]->id]);
    }

    public function test_peran_lihat_tidak_bisa_menambah_titik(): void
    {
        $this->actingAs($this->buatPengguna('Pimpinan'));
        $this->post(route('perencanaan.titik.store', $this->usulan), ['jenis' => 'TITIK', 'nama' => 'X', 'lat' => '-6.2', 'lng' => '106.8'])->assertForbidden();
    }

    public function test_baca_titik_lokasi_format_sif(): void
    {
        $h = UsulanTitik::dariSif([
            ['nama' => 'Bendung', 'lat' => -7.1, 'lng' => 110.2],
            ['nama' => 'Ruas 1', 'jenis' => 'garis', 'koordinat' => [[-6.2, 106.8], ['lat' => -6.3, 'lng' => 106.9]]],
            ['type' => 'Feature', 'properties' => ['nama' => 'Pipa'], 'geometry' => ['type' => 'LineString', 'coordinates' => [[106.8, -6.2], [107.0, -6.4]]]],
            ['nama' => 'Salah', 'lat' => 52.5, 'lng' => 13.4],
        ]);
        $this->assertSame(['TITIK', 'GARIS', 'GARIS'], array_column($h['baris'], 'jenis'));
        $this->assertEquals([[-6.2, 106.8], [-6.4, 107.0]], $h['baris'][2]['koordinat']);
        $this->assertSame('Pipa', $h['baris'][2]['nama']);
        $this->assertCount(1, $h['peringatan']);
    }

    public function test_titik_dari_api_psi_mengganti_baris_sif_saja(): void
    {
        config(['psn_dashboard.psi.token_masuk' => self::TOKEN, 'psn_dashboard.psi.sif.url' => null, 'psn_dashboard.psi.ip_diizinkan' => []]);
        $p = json_decode(file_get_contents(base_path('docs/contoh/psi-usulan.json')), true);
        $p['data_umum']['klaster'] = DB::table('ref_klaster')->where('kode', 'R.4')->value('nama');
        $p['titik_lokasi'] = [['nama' => 'Bendung', 'lat' => -7.1, 'lng' => 110.2]];
        $kirim = fn ($p) => $this->withHeaders(['Authorization' => 'Bearer '.self::TOKEN])->postJson('/api/integrasi/psi/v1/usulan', $p);
        $kirim($p)->assertSuccessful();
        $u = UsulanPsn::withoutGlobalScopes()->whereHas('psi', fn ($q) => $q->where('psi_id', $p['psi_id']))->firstOrFail();
        $this->assertSame(['SIF'], UsulanTitik::where('usulan_id', $u->id)->pluck('sumber')->all());

        UsulanTitik::create(['usulan_id' => $u->id, 'jenis' => 'TITIK', 'nama' => 'Manual', 'koordinat' => [[-7.0, 110.0]], 'sumber' => 'MANUAL']);
        $p['versi'] = ($p['versi'] ?? 1) + 1;
        $p['titik_lokasi'] = [['nama' => 'Bendung baru', 'lat' => -7.2, 'lng' => 110.3], ['nama' => 'Saluran', 'koordinat' => [[-7.2, 110.3], [-7.3, 110.4]]]];
        $kirim($p)->assertSuccessful();
        $this->assertSame(['Manual', 'Bendung baru', 'Saluran'], UsulanTitik::where('usulan_id', $u->id)->orderBy('id')->pluck('nama')->all());
    }
}
