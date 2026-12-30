<?php

namespace Tests\Feature;

use App\Models\Isu;
use App\Models\IsuTindakLanjut;
use App\Models\PeriodeCutoff;
use Database\Seeders\PeranSeeder;
use Database\Seeders\ReferensiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Support\BuatDataPsn;
use Tests\TestCase;

/** Debottlenecking isu: rantai analisis, aksi tindak lanjut, KPI penyelesaian, akses & audit. */
class DebottleneckingTest extends TestCase
{
    use BuatDataPsn, RefreshDatabase;

    protected array $psn = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-10 10:00:00');
        $this->seed([ReferensiSeeder::class, PeranSeeder::class]);
        $a = $this->buatPsn(['nama' => 'Bendungan Alfa'], ['07']);
        $b = $this->buatPsn(['nama' => 'Tol Beta'], ['19']);
        $this->psn = compact('a', 'b');

        DB::table('isu')->insert([
            ['psn_id' => $a->id, 'uraian' => 'Lahan belum bebas', 'status' => 'TERBUKA', 'created_at' => '2026-10-01 08:00:00', 'tanggal_selesai' => null],
            ['psn_id' => $a->id, 'uraian' => 'Izin lingkungan', 'status' => 'SELESAI', 'created_at' => '2026-10-01 08:00:00', 'tanggal_selesai' => '2026-10-21'],
            ['psn_id' => $b->id, 'uraian' => 'Pendanaan investor', 'status' => 'TERBUKA', 'created_at' => '2026-11-01 08:00:00', 'tanggal_selesai' => null],
        ]);
        $cut = PeriodeCutoff::create(['kode' => '2026-11', 'tanggal_cutoff' => '2026-11-30', 'status' => 'TERBIT', 'diterbitkan_at' => now()]);
        foreach ([[$a, '07'], [$b, '19']] as [$p, $u]) {
            DB::table('snapshot_psn')->insert(['periode_cutoff_id' => $cut->id, 'psn_id' => $p->id, 'klaster_id' => $p->klaster_id, 'status_psn_id' => $p->status_psn_id, 'is_aktif' => true,
                'unit_kerja_id' => json_encode(DB::table('psn_unit_pengampu')->where('psn_id', $p->id)->pluck('unit_kerja_id')), 'provinsi_kode' => json_encode(['32']),
                'sumber_dana_id' => json_encode([]), 'status_progres' => 'ON_TRACK']);
        }
    }

    private function isu(string $uraian): Isu
    {
        return Isu::withoutGlobalScopes()->where('uraian', $uraian)->firstOrFail();
    }

    public function test_analisis_dan_aksi_tindak_lanjut_tercatat_di_audit(): void
    {
        $this->actingAs($u = $this->buatPengguna('Direktorat Sektor', '07'));
        $i = $this->isu('Lahan belum bebas');
        $this->get("/isu/{$i->id}")->assertOk()->assertSee('Alur Debottlenecking')->assertSee('Kelengkapan debottlenecking 1/8')->assertSee('Simpan analisis');

        $this->put("/isu/{$i->id}", ['uraian' => 'Lahan belum bebas', 'akar_masalah' => 'Sengketa kepemilikan', 'dampak' => 'Konstruksi mundur 3 bulan',
            'rekomendasi' => 'Konsinyasi ke pengadilan', 'pic_nama' => 'Kanwil BPN', 'tenggat' => '2027-01-31', 'status' => 'PROSES'])
            ->assertRedirect("/isu/{$i->id}")->assertSessionHasNoErrors();
        $this->post("/isu/{$i->id}/tindak-lanjut", ['uraian' => 'Rapat koordinasi dengan BPN', 'pic_nama' => 'Dit. Sumber Daya Air', 'target_tanggal' => '2026-12-01', 'status' => 'PROSES'])
            ->assertSessionHasNoErrors();
        $this->post("/isu/{$i->id}/tindak-lanjut", ['uraian' => 'Penitipan ganti rugi', 'target_tanggal' => '2027-01-15', 'status' => 'RENCANA'])->assertSessionHasNoErrors();

        $i->refresh();
        $this->assertSame(['Sengketa kepemilikan', 'PROSES'], [$i->akar_masalah, $i->status]);
        $this->assertSame(2, $i->tindakLanjut()->count());
        $this->assertDatabaseHas('audit_log', ['tabel' => 'isu_tindak_lanjut', 'aksi' => 'CREATE']);
        $this->assertDatabaseHas('audit_log', ['tabel' => 'isu', 'aksi' => 'UPDATE', 'record_id' => $i->id]);
        // Perubahan status/PIC/tenggat ikut antrean kirim balik ke SIRENDA lama.
        $this->assertDatabaseHas('peks3_keluar', ['jenis' => 'ISU_UBAH', 'psn_id' => $i->psn_id]);

        $this->get("/isu/{$i->id}")->assertOk()->assertSee('Kelengkapan debottlenecking 7/8')->assertSee('Lewat target')->assertSee('Rapat koordinasi dengan BPN');

        // Selesai wajib berisi uraian penyelesaian.
        $this->put("/isu/{$i->id}", ['uraian' => 'Lahan belum bebas', 'status' => 'SELESAI'])->assertSessionHasErrors('penyelesaian');
        $this->put("/isu/{$i->id}", ['uraian' => 'Lahan belum bebas', 'akar_masalah' => 'Sengketa kepemilikan', 'dampak' => 'Konstruksi mundur 3 bulan',
            'rekomendasi' => 'Konsinyasi ke pengadilan', 'pic_nama' => 'Kanwil BPN', 'tenggat' => '2027-01-31', 'status' => 'SELESAI', 'penyelesaian' => 'Ganti rugi dititipkan'])
            ->assertSessionHasNoErrors();
        $this->assertSame('2026-12-10', $i->refresh()->tanggal_selesai->toDateString());
        $this->get("/isu/{$i->id}")->assertSee('Kelengkapan debottlenecking 8/8');

        $aksi = $i->tindakLanjut()->first();
        $this->put("/isu/{$i->id}/tindak-lanjut/{$aksi->id}", ['uraian' => $aksi->uraian, 'status' => 'SELESAI', 'hasil' => 'Disepakati konsinyasi'])->assertSessionHasNoErrors();
        $this->assertSame('SELESAI', $aksi->refresh()->status);
        $this->assertNotNull($aksi->tanggal_selesai);
        $this->delete("/isu/{$i->id}/tindak-lanjut/{$aksi->id}")->assertRedirect();
        $this->assertSoftDeleted('isu_tindak_lanjut', ['id' => $aksi->id]);
    }

    public function test_kpi_penyelesaian_dan_daftar_isu(): void
    {
        $a = $this->isu('Lahan belum bebas');
        $a->update(['akar_masalah' => 'X', 'dampak' => 'Y', 'rekomendasi' => 'Z']);
        IsuTindakLanjut::create(['isu_id' => $a->id, 'psn_id' => $a->psn_id, 'uraian' => 'Aksi 1', 'status' => 'PROSES', 'target_tanggal' => '2026-11-01']);
        IsuTindakLanjut::create(['isu_id' => $a->id, 'psn_id' => $a->psn_id, 'uraian' => 'Aksi 2', 'status' => 'SELESAI', 'target_tanggal' => '2026-11-01']);

        $this->actingAs($this->buatPengguna('Pimpinan'));
        $kpi = $this->getJson('/api/v1/risiko/ringkasan')->assertOk()->json('data.isu_kpi');
        $this->assertSame(3, $kpi['total']);
        $this->assertEquals(33.3, $kpi['tingkat_penyelesaian']);
        $this->assertEquals(20, $kpi['rata_hari_penyelesaian']);
        $this->assertSame([1, 2, 1, 1], [$kpi['teranalisis'], $kpi['aksi'], $kpi['aksi_selesai'], $kpi['aksi_lewat_target']]);

        $baris = collect($this->getJson('/api/v1/risiko/isu')->assertOk()->json('data'))->keyBy('uraian');
        $this->assertSame([3, 2, 1, 1], [$baris['Lahan belum bebas']['analisis'], $baris['Lahan belum bebas']['aksi'], $baris['Lahan belum bebas']['aksi_selesai'], $baris['Lahan belum bebas']['aksi_lewat']]);

        // Matriks: isu terbuka dengan aksi tindak lanjut dihitung "ditindaklanjuti".
        $m = collect($this->getJson('/api/v1/proyek')->json('data'))->keyBy('nama');
        $this->assertSame('SEMUA', $m['Bendungan Alfa']['matriks']['tindak_lanjut']['kode']);
        $this->assertSame('BELUM', $m['Tol Beta']['matriks']['tindak_lanjut']['kode']);
    }

    public function test_akses_dibatasi_cakupan_dan_izin(): void
    {
        $beta = $this->isu('Pendanaan investor');

        // Operator unit 07 tidak melihat isu PSN unit 19.
        $this->actingAs($this->buatPengguna('Operator K/L', '07'));
        $this->get("/isu/{$beta->id}")->assertNotFound();

        // Direktorat unit 07 boleh melihat tetapi tidak mengubah isu PSN unit 19.
        $this->actingAs($this->buatPengguna('Direktorat Sektor', '07'));
        $this->get("/isu/{$beta->id}")->assertOk()->assertDontSee('Simpan analisis');
        $this->put("/isu/{$beta->id}", ['uraian' => 'Ubah', 'status' => 'PROSES'])->assertForbidden();
        $this->post("/isu/{$beta->id}/tindak-lanjut", ['uraian' => 'X', 'status' => 'RENCANA'])->assertForbidden();

        // Pimpinan hanya melihat.
        $this->actingAs($this->buatPengguna('Pimpinan'));
        $this->get("/isu/{$beta->id}")->assertOk()->assertSee('Anda hanya dapat melihat');
        $this->put("/isu/{$beta->id}", ['uraian' => 'Ubah', 'status' => 'PROSES'])->assertForbidden();
    }
}
