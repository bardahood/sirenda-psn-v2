<?php

namespace Tests\Feature;

use App\Models\RkpPemutakhiran;
use App\Services\PemutakhiranRkpService;
use App\Services\SnapshotService;
use Database\Seeders\PeranSeeder;
use Database\Seeders\ReferensiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Support\BuatDataPsn;
use Tests\TestCase;

/** Perencanaan > Pemutakhiran RKP (rapat serah terima 18 Des 2026 butir 2d). */
class PemutakhiranRkpTest extends TestCase
{
    use BuatDataPsn, RefreshDatabase;

    protected array $psn = [];

    protected array $usulan = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([ReferensiSeeder::class, PeranSeeder::class]);
        config(['psn_dashboard.pemutakhiran_rkp.tahun' => 2027]);
        $this->psn['aktif'] = $this->buatPsn(['nama' => 'Aktif', 'nilai_investasi_rp' => 5e12, 'sumber_input' => 1, 'legacy_id' => 1]);
        $this->psn['selesai'] = $this->buatPsn(['nama' => 'Selesai', 'status_psn_id' => $this->ref('ref_status_psn', '1'), 'sumber_input' => 1, 'legacy_id' => 2]);
        $this->psn['keluar'] = $this->buatPsn(['nama' => 'Keluar', 'status_psn_id' => $this->ref('ref_status_psn', '6'), 'sumber_input' => 1, 'legacy_id' => 3]);
        $this->psn['evaluasi'] = $this->buatPsn(['nama' => 'Indikasi keluar', 'sumber_input' => 1, 'legacy_id' => 4]);
        DB::table('evaluasi_psn')->insert(['psn_id' => $this->psn['evaluasi']->id, 'tahun_rkp' => 2027, 'indikasi_status' => 'DIKELUARKAN']);
        foreach (['Usulan direkomendasikan' => 'DIREKOMENDASIKAN', 'Usulan ditolak' => 'TIDAK_DIREKOMENDASIKAN'] as $nama => $rek) {
            $id = DB::table('usulan_psn')->insertGetId(['tahun_rkp' => 2027, 'nama' => $nama, 'nilai_investasi_rp' => 2e12, 'status' => 'DITETAPKAN']);
            DB::table('usulan_rekomendasi')->insert(['usulan_id' => $id, 'rekomendasi' => $rek, 'status' => 'FINAL', 'tanggal' => '2026-12-10']);
            $this->usulan[$rek] = $id;
        }
    }

    public function test_kandidat_otomatis_dan_saran_sistem(): void
    {
        $k = app(PemutakhiranRkpService::class)->kandidat(2027);

        $this->assertEqualsCanonicalizing(['psn:'.$this->psn['aktif']->id, 'psn:'.$this->psn['selesai']->id, 'psn:'.$this->psn['evaluasi']->id, 'usulan:'.$this->usulan['DIREKOMENDASIKAN']], $k->keys()->all());
        $this->assertTrue($k['psn:'.$this->psn['aktif']->id]['saran_sistem']);
        $this->assertFalse($k['psn:'.$this->psn['selesai']->id]['saran_sistem']);
        $this->assertFalse($k['psn:'.$this->psn['evaluasi']->id]['saran_sistem']);
        $this->assertSame('USULAN_BARU', $k['usulan:'.$this->usulan['DIREKOMENDASIKAN']]['sumber']);
    }

    public function test_pmo_koreksi_tidak_ditimpa_lalu_final_dan_tampil_di_ikhtisar(): void
    {
        $pmo = $this->buatPengguna('Tim Koordinasi/PMO');
        $this->actingAs($pmo)->get('/perencanaan/pemutakhiran-rkp')->assertOk()->assertSee('Pemutakhiran RKP 2027')->assertSee('Usulan direkomendasikan');
        $p = RkpPemutakhiran::firstOrFail();
        $this->assertSame(['carry_over' => 1, 'usulan_baru' => 1, 'dikecualikan' => 2, 'total' => 2], array_intersect_key(app(PemutakhiranRkpService::class)->ringkasan($p), array_flip(['carry_over', 'usulan_baru', 'dikecualikan', 'total'])));

        // PMO mencentang PSN selesai (masih memerlukan status PSN) dengan catatan.
        $selesai = $p->item()->where('psn_id', $this->psn['selesai']->id)->first();
        $this->putJson('/perencanaan/pemutakhiran-rkp/item/'.$selesai->id, ['dimasukkan' => 1, 'catatan_pmo' => 'Masih memerlukan status PSN'])
            ->assertOk()->assertJsonPath('ringkasan.total', 3)->assertJsonPath('item.diubah_manual', true);
        $this->assertDatabaseHas('audit_log', ['tabel' => 'rkp_pemutakhiran_item', 'record_id' => $selesai->id, 'user_id' => $pmo->id]);

        // Data sumber berubah: PSN aktif keluar; pembaruan kandidat tidak menimpa koreksi PMO.
        $this->psn['aktif']->update(['status_psn_id' => $this->ref('ref_status_psn', '6')]);
        $this->post('/perencanaan/pemutakhiran-rkp/'.$p->id.'/segarkan')->assertRedirect();
        $this->assertTrue($selesai->fresh()->dimasukkan);
        $aktif = $p->item()->where('psn_id', $this->psn['aktif']->id)->first();
        $this->assertFalse($aktif->dimasukkan);
        $this->assertFalse($aktif->masih_kandidat);

        $this->post('/perencanaan/pemutakhiran-rkp/'.$p->id.'/tetapkan', ['dasar_hukum' => 'Perpres Uji/2027'])->assertRedirect();
        $this->assertSame('FINAL', $p->fresh()->status);
        $this->putJson('/perencanaan/pemutakhiran-rkp/item/'.$selesai->id, ['dimasukkan' => 0])->assertStatus(409);

        // Tahap baru di perjalanan daftar PSN dalam RKP (Ikhtisar), bukan angka config.
        app(SnapshotService::class)->buat('2026-09', terbit: true);
        $rkp = collect($this->actingAs($this->buatPengguna('Pimpinan'))->getJson('/api/v1/dashboard/ikhtisar')->json('data.rkp'));
        $this->assertCount(5, $rkp);
        $akhir = $rkp->last();
        $this->assertSame(['PEMUTAKHIRAN_RKP_2027', 'Perpres Uji/2027', 2, true], [$akhir['kode'], $akhir['dasar'], $akhir['jumlah'], $akhir['live']]);
        $this->assertSame([['+', 1], ['-', 2]], collect($akhir['perubahan'])->map(fn ($x) => [$x['arah'], $x['jumlah']])->all());
    }

    public function test_peran_tanpa_kelola_hanya_melihat(): void
    {
        $this->actingAs($this->buatPengguna('Pimpinan'))->get('/perencanaan/pemutakhiran-rkp')->assertOk()->assertSee('belum disusun');
        $this->assertSame(0, RkpPemutakhiran::count());
        $p = app(PemutakhiranRkpService::class)->untukTahun(2027);
        $item = $p->item()->first();
        $this->putJson('/perencanaan/pemutakhiran-rkp/item/'.$item->id, ['dimasukkan' => 0])->assertForbidden();
        $this->post('/perencanaan/pemutakhiran-rkp/'.$p->id.'/tetapkan')->assertForbidden();
        $this->get('/perencanaan/pemutakhiran-rkp/'.$p->id.'/csv')->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8');
    }
}
