<?php

namespace Tests\Feature;

use App\Models\PeriodeCutoff;
use App\Models\PsnTitik;
use Database\Seeders\PeranSeeder;
use Database\Seeders\ReferensiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Support\BuatDataPsn;
use Tests\TestCase;

/** Tingkat kabupaten/kota: titik lokasi PSN (CRUD berizin), titik & agregat kab/kota di API peta, kolom matriks. */
class TitikKabupatenTest extends TestCase
{
    use BuatDataPsn, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-10 10:00:00');
        $this->seed([ReferensiSeeder::class, PeranSeeder::class]);
    }

    protected function lokasi(int $psnId, string $prov, ?string $kab): void
    {
        DB::table('psn_lokasi')->insert(['psn_id' => $psnId, 'provinsi_kode' => $prov, 'kabupaten_kode' => $kab, 'created_at' => now(), 'updated_at' => now()]);
    }

    public function test_titik_lokasi_crud_validasi_dan_hak_akses(): void
    {
        $a = $this->buatPsn(['nama' => 'Bendungan Alfa'], ['07']);
        $b = $this->buatPsn(['nama' => 'Pelabuhan Beta'], ['19']);
        $this->lokasi($a->id, '32', '32.04');
        $op = $this->buatPengguna('Operator K/L', '07');

        $this->actingAs($op)->post(route('proyek.titik.store', $a->id), ['nama' => 'Tubuh bendungan', 'kabupaten_kode' => '32.04', 'lat' => -7.05, 'lng' => 107.6])
            ->assertSessionHasNoErrors()->assertRedirect(route('proyek.show', ['psn' => $a->id, 'tab' => 'profil']).'#h-titik');
        $t = PsnTitik::withoutGlobalScopes()->where('psn_id', $a->id)->sole();
        $this->assertSame(-7.05, $t->lat);
        $this->assertDatabaseHas('audit_log', ['tabel' => 'psn_titik', 'aksi' => 'CREATE']);

        // Koordinat di luar Indonesia dan kab/kota di luar provinsi lokasi PSN ditolak.
        $this->actingAs($op)->post(route('proyek.titik.store', $a->id), ['nama' => 'X', 'lat' => 40, 'lng' => 107])->assertSessionHasErrors('lat');
        $this->actingAs($op)->post(route('proyek.titik.store', $a->id), ['nama' => 'X', 'kabupaten_kode' => '11.01', 'lat' => -7, 'lng' => 107])->assertSessionHasErrors('kabupaten_kode');
        $this->actingAs($op)->post(route('proyek.titik.store', $a->id), ['nama' => 'X', 'kabupaten_kode' => '32', 'lat' => -7, 'lng' => 107])->assertSessionHasErrors('kabupaten_kode');

        $this->actingAs($op)->put(route('proyek.titik.update', [$a->id, $t->id]), ['nama' => 'Intake', 'kabupaten_kode' => '32.04', 'lat' => -7.1, 'lng' => 107.7])->assertSessionHasNoErrors();
        $this->assertSame('Intake', $t->fresh()->nama);

        // Halaman profil menampilkan titik dan nama kab/kota.
        $this->actingAs($op)->get(route('proyek.show', ['psn' => $a->id, 'tab' => 'profil']))->assertOk()->assertSee('Titik Lokasi Kabupaten/Kota')->assertSee('Intake');

        // PSN di luar cakupan operator → 404; Pimpinan hanya melihat → 403.
        $this->actingAs($op)->post(route('proyek.titik.store', $b->id), ['nama' => 'X', 'lat' => -7, 'lng' => 107])->assertNotFound();
        $this->actingAs($this->buatPengguna('Pimpinan'))->post(route('proyek.titik.store', $a->id), ['nama' => 'X', 'lat' => -7, 'lng' => 107])->assertForbidden();

        $this->actingAs($op)->delete(route('proyek.titik.destroy', [$a->id, $t->id]))->assertRedirect();
        $this->assertSoftDeleted('psn_titik', ['id' => $t->id]);
    }

    public function test_api_peta_dan_matriks_tingkat_kabupaten(): void
    {
        $kini = PeriodeCutoff::create(['kode' => '2026-11', 'tanggal_cutoff' => '2026-11-30', 'status' => 'TERBIT', 'diterbitkan_at' => now()]);
        $psn = [];
        foreach (['Alfa' => ['32', ['32.04', '32.73']], 'Beta' => ['32', ['32.04']], 'Gama' => ['35', ['35.78']]] as $nama => [$prov, $kab]) {
            $p = $psn[$nama] = $this->buatPsn(['nama' => $nama]);
            foreach ($kab as $k) {
                $this->lokasi($p->id, $prov, $k);
            }
            DB::table('snapshot_psn')->insert([
                'periode_cutoff_id' => $kini->id, 'psn_id' => $p->id, 'klaster_id' => $p->klaster_id, 'status_psn_id' => $p->status_psn_id, 'is_aktif' => true,
                'unit_kerja_id' => json_encode([$this->ref('ref_unit_kerja', '07')]), 'provinsi_kode' => json_encode([$prov]), 'sumber_dana_id' => json_encode([]),
                'status_progres' => 'ON_TRACK', 'progres_rencana_persen' => 50, 'progres_realisasi_persen' => 50, 'deviasi_pp' => 0,
            ]);
        }
        PsnTitik::withoutGlobalScopes()->create(['psn_id' => $psn['Alfa']->id, 'nama' => 'Titik A', 'kabupaten_kode' => '32.04', 'lat' => -7, 'lng' => 107.5]);
        PsnTitik::withoutGlobalScopes()->create(['psn_id' => $psn['Gama']->id, 'nama' => 'Titik G', 'kabupaten_kode' => '35.78', 'lat' => -7.25, 'lng' => 112.75]);
        $this->actingAs($this->buatPengguna('Super Admin'));

        $r = $this->getJson('/api/v1/peta')->assertOk();
        $this->assertSame(['Titik A', 'Titik G'], array_column($r->json('titik'), 'nama'));
        $this->assertSame('On Track', $r->json('titik.0.status_label'));
        // Urut jumlah menurun, nama menaik.
        $this->assertSame([['32.04', 2], ['32.73', 1], ['35.78', 1]], array_map(fn ($k) => [$k['kode'], $k['jumlah']], $r->json('kabupaten')));

        $r = $this->getJson('/api/v1/peta?prov=35')->assertOk();
        $this->assertSame(['Titik G'], array_column($r->json('titik'), 'nama'));
        $this->assertSame(['35.78'], array_column($r->json('kabupaten'), 'kode'));

        $baris = collect($this->getJson('/api/v1/proyek?tampil=matriks&per_halaman=50')->assertOk()->json('data'))->keyBy('nama');
        $this->assertCount(2, $baris['Alfa']['kabupaten']);
        $this->assertSame([], array_diff($baris['Beta']['kabupaten'], [DB::table('ref_wilayah')->where('kode', '32.04')->value('nama')]));
    }
}
