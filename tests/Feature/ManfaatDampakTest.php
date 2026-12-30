<?php

namespace Tests\Feature;

use App\Models\PeriodeCutoff;
use Database\Seeders\PeranSeeder;
use Database\Seeders\ReferensiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Support\BuatDataPsn;
use Tests\TestCase;

/** Dashboard > Manfaat & Dampak: capaian Trisula & penerima manfaat, isian dampak per PSN, akses & audit. */
class ManfaatDampakTest extends TestCase
{
    use BuatDataPsn, RefreshDatabase;

    protected array $psn = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-10 10:00:00');
        $this->seed([ReferensiSeeder::class, PeranSeeder::class]);

        $a = $this->buatPsn(['nama' => 'Bendungan Alfa'], ['07']);
        $b = $this->buatPsn(['nama' => 'Tol Beta'], ['07']);
        $c = $this->buatPsn(['nama' => 'Pelabuhan Gama'], ['19']);
        $this->psn = compact('a', 'b', 'c');
        $kat = DB::table('ref_kode')->where('tipe', 'KTAC')->pluck('id', 'kode');

        // A: Trisula Kemiskinan 50% + Pertumbuhan Ekonomi 150% (dibatasi 100%); baris triwulan diabaikan → rata-rata 75%.
        $t1 = DB::table('trisula')->insertGetId(['psn_id' => $a->id, 'kategori_id' => $kat['A'], 'indikator' => 'Penduduk miskin']);
        $t2 = DB::table('trisula')->insertGetId(['psn_id' => $a->id, 'kategori_id' => $kat['B'], 'indikator' => 'PDRB']);
        DB::table('trisula_target')->insert([
            ['trisula_id' => $t1, 'tahun' => 2026, 'periode' => 'TAHUNAN', 'periode_ke' => 0, 'target' => 100, 'realisasi' => 50],
            ['trisula_id' => $t1, 'tahun' => 2026, 'periode' => 'TRIWULAN', 'periode_ke' => 4, 'target' => 1000, 'realisasi' => 0],
            ['trisula_id' => $t2, 'tahun' => 2026, 'periode' => 'TAHUNAN', 'periode_ke' => 0, 'target' => 10, 'realisasi' => 15],
        ]);
        // B: penerima manfaat 95% (baik); C: indikator tanpa realisasi.
        $m = DB::table('penerima_manfaat')->insertGetId(['psn_id' => $b->id, 'uraian' => 'Petani']);
        DB::table('penerima_manfaat_target')->insert(['penerima_manfaat_id' => $m, 'tahun' => 2026, 'target' => 200, 'realisasi' => 190]);
        $t3 = DB::table('trisula')->insertGetId(['psn_id' => $c->id, 'kategori_id' => $kat['C'], 'indikator' => 'IPM']);
        DB::table('trisula_target')->insert(['trisula_id' => $t3, 'tahun' => 2026, 'periode' => 'TAHUNAN', 'periode_ke' => 0, 'target' => 5, 'realisasi' => null]);
        // Dampak: A tahun 2025 (lama) dan 2026 (terbaru dipakai); tahun 2027 di luar cut-off diabaikan.
        DB::table('dampak_psn')->insert([
            ['psn_id' => $a->id, 'tahun' => 2025, 'dampak_ekonomi' => 'Lama', 'dampak_sosial' => null, 'penilaian_manfaat' => 'RENDAH', 'tenaga_kerja_konstruksi' => 9999, 'tenaga_kerja_operasi' => null],
            ['psn_id' => $a->id, 'tahun' => 2026, 'dampak_ekonomi' => 'Investasi ikutan', 'dampak_sosial' => 'Akses air', 'penilaian_manfaat' => 'TINGGI', 'tenaga_kerja_konstruksi' => 1200, 'tenaga_kerja_operasi' => 80],
            ['psn_id' => $b->id, 'tahun' => 2027, 'dampak_ekonomi' => 'Masa depan', 'dampak_sosial' => null, 'penilaian_manfaat' => 'SEDANG', 'tenaga_kerja_konstruksi' => 5, 'tenaga_kerja_operasi' => null],
        ]);

        $cut = PeriodeCutoff::create(['kode' => '2026-11', 'tanggal_cutoff' => '2026-11-30', 'status' => 'TERBIT', 'diterbitkan_at' => now()]);
        foreach ([[$a, '07'], [$b, '07'], [$c, '19']] as [$p, $unit]) {
            DB::table('snapshot_psn')->insert([
                'periode_cutoff_id' => $cut->id, 'psn_id' => $p->id, 'klaster_id' => $p->klaster_id, 'status_psn_id' => $p->status_psn_id, 'is_aktif' => true,
                'unit_kerja_id' => json_encode([$this->ref('ref_unit_kerja', $unit)]), 'provinsi_kode' => json_encode(['32']), 'sumber_dana_id' => json_encode([]),
                'status_progres' => 'ON_TRACK', 'progres_rencana_persen' => 50, 'progres_realisasi_persen' => 50, 'deviasi_pp' => 0, 'nilai_investasi_rp' => 1e12,
            ]);
        }
    }

    public function test_ringkasan_manfaat_dan_dampak(): void
    {
        $this->actingAs($this->buatPengguna('Pimpinan'));
        $this->get('/dashboard/manfaat')->assertOk()->assertSee('Manfaat &amp; Dampak', false);
        $d = $this->getJson('/api/v1/dashboard/manfaat')->assertOk()->json('data');

        $this->assertSame(2026, $d['tahun']);
        // Trisula: (50 + 100 + [C tanpa realisasi]) → 75%, 2 dari 3 indikator berdata; penerima 95%.
        $this->assertEquals(75.0, $d['kpi']['trisula']['capaian']);
        $this->assertSame([3, 2, 2], [$d['kpi']['trisula']['indikator'], $d['kpi']['trisula']['berdata'], $d['kpi']['trisula']['psn']]);
        $this->assertSame('BERISIKO', $d['kpi']['trisula']['nada']);
        $this->assertEquals(95.0, $d['kpi']['penerima']['capaian']);
        $this->assertSame(['jumlah' => 1, 'berdata' => 2], $d['kpi']['psn_baik']);
        $this->assertSame(['jumlah' => 1, 'aktif' => 3], $d['kpi']['psn_dampak']);
        $this->assertSame(['konstruksi' => 1200, 'operasi' => 80, 'psn' => 1], $d['kpi']['tenaga_kerja']);

        $kat = collect($d['kategori'])->keyBy('kode');
        $this->assertEquals(50.0, $kat['A']['capaian']);
        $this->assertSame('TERLAMBAT', $kat['A']['nada']);
        $this->assertEquals(100.0, $kat['B']['capaian']);
        $this->assertNull($kat['C']['capaian']);

        $this->assertSame(['ON_TRACK' => 1, 'BERISIKO' => 1, 'TERLAMBAT' => 0, 'BELUM' => 1, 'TANPA_DATA' => 0],
            collect($d['sebaran'])->pluck('jumlah', 'kode')->all());
        $this->assertSame(['Bendungan Alfa', 'Tol Beta'], array_column($d['terendah'], 'nama'));
        $this->assertSame('TINGGI', $d['terendah'][0]['penilaian']);

        $aspek = collect($d['dampak']['aspek'])->pluck('jumlah', 'kode');
        $this->assertSame(1, $aspek['dampak_ekonomi']);
        $this->assertSame(0, $aspek['prioritas_wilayah']);
        $this->assertSame(['TINGGI' => 1, 'SEDANG' => 0, 'RENDAH' => 0, 'BELUM' => 2], collect($d['dampak']['penilaian'])->pluck('jumlah', 'kode')->all());
    }

    public function test_operator_kl_hanya_melihat_psn_yang_diampu(): void
    {
        $this->actingAs($this->buatPengguna('Operator K/L', '19'));
        $d = $this->getJson('/api/v1/dashboard/manfaat')->assertOk()->json('data');

        $this->assertSame(1, $d['kpi']['aktif']);
        $this->assertSame(['TANPA_DATA', 0], [$d['kpi']['trisula']['nada'], $d['kpi']['psn_dampak']['jumlah']]);
    }

    public function test_isian_dampak_tersimpan_per_tahun_dan_tercatat_di_audit(): void
    {
        $a = $this->psn['a'];
        $this->actingAs($this->buatPengguna('Operator K/L', '07'));

        $this->get("/proyek/{$a->id}?tab=perencanaan")->assertOk()->assertSee('Dampak Ekonomi &amp; Sosial', false)->assertSee('Investasi ikutan');

        // Menyimpan tahun yang sudah ada memperbarui baris yang sama.
        $this->put("/proyek/{$a->id}/dampak", ['tahun' => 2026, 'dampak_ekonomi' => 'PDRB naik 2%', 'prioritas_wilayah' => 'Kawasan prioritas NTB', 'penilaian_manfaat' => 'SEDANG', 'tenaga_kerja_konstruksi' => 1500])
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame(2, DB::table('dampak_psn')->where('psn_id', $a->id)->whereNull('deleted_at')->count());
        $this->assertDatabaseHas('dampak_psn', ['psn_id' => $a->id, 'tahun' => 2026, 'dampak_ekonomi' => 'PDRB naik 2%', 'dampak_sosial' => null, 'penilaian_manfaat' => 'SEDANG', 'tenaga_kerja_konstruksi' => 1500]);
        $this->assertDatabaseHas('audit_log', ['tabel' => 'dampak_psn', 'aksi' => 'UPDATE']);

        // Isian kosong ditolak; penilaian di luar daftar ditolak.
        $this->put("/proyek/{$a->id}/dampak", ['tahun' => 2026])->assertSessionHasErrors('dampak_ekonomi');
        $this->put("/proyek/{$a->id}/dampak", ['tahun' => 2026, 'penilaian_manfaat' => 'SEMPURNA'])->assertSessionHasErrors('penilaian_manfaat');

        // Hapus (soft delete).
        $id = DB::table('dampak_psn')->where('psn_id', $a->id)->where('tahun', 2025)->value('id');
        $this->delete("/proyek/{$a->id}/dampak/{$id}")->assertRedirect();
        $this->assertSoftDeleted('dampak_psn', ['id' => $id]);
    }

    public function test_akses_ubah_dampak_dibatasi(): void
    {
        $a = $this->psn['a'];
        $isi = ['tahun' => 2026, 'dampak_sosial' => 'Uji'];

        // Pimpinan hanya melihat.
        $this->actingAs($this->buatPengguna('Pimpinan'));
        $this->put("/proyek/{$a->id}/dampak", $isi)->assertForbidden();
        $this->get("/proyek/{$a->id}?tab=perencanaan")->assertOk()->assertDontSee('+ Isi dampak');

        // Operator K/L unit lain: PSN di luar cakupan.
        $this->actingAs($this->buatPengguna('Operator K/L', '19'));
        $this->put("/proyek/{$a->id}/dampak", $isi)->assertNotFound();

        // Tim Koordinasi/PMO (evaluasi.kelola) boleh mengisi semua PSN.
        $this->actingAs($this->buatPengguna('Tim Koordinasi/PMO'));
        $this->put("/proyek/{$a->id}/dampak", $isi)->assertRedirect()->assertSessionHasNoErrors();
    }
}
