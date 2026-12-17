<?php

namespace Tests\Feature;

use App\Models\UsulanPsn;
use App\Models\UsulanTonggakKritis;
use App\Services\JalurKritisPerencanaanService;
use Database\Seeders\PeranSeeder;
use Database\Seeders\ReferensiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\Support\BuatDataPsn;
use Tests\TestCase;

class JalurKritisPerencanaanTest extends TestCase
{
    use BuatDataPsn, RefreshDatabase;

    protected UsulanPsn $usulan;

    protected UsulanPsn $usulanLain;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([ReferensiSeeder::class, PeranSeeder::class]);
        Carbon::setTestNow('2027-03-01 10:00:00');
        $this->usulan = UsulanPsn::withoutGlobalScopes()->create(['tahun_rkp' => 2027, 'nama' => 'Bendungan Usulan', 'jenis_pengusul' => 'KL',
            'is_infrastruktur' => true, 'unit_kerja_id' => $this->ref('ref_unit_kerja', '19')]);
        $this->usulanLain = UsulanPsn::withoutGlobalScopes()->create(['tahun_rkp' => 2027, 'nama' => 'Program Gizi Usulan', 'jenis_pengusul' => 'KL',
            'is_infrastruktur' => false, 'unit_kerja_id' => $this->ref('ref_unit_kerja', '07')]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    protected function layanan(): JalurKritisPerencanaanService
    {
        return app(JalurKritisPerencanaanService::class);
    }

    /** Isian formulir dari tonggak tersimpan, dengan timpaan per kode. */
    protected function formulir(UsulanPsn $u, array $timpa = []): array
    {
        $isi = UsulanTonggakKritis::where('usulan_id', $u->id)->get()->keyBy('kode');
        $baris = [];
        foreach (array_keys($this->layanan()->katalog($this->layanan()->jenis($u))) as $kode) {
            $t = $isi->get($kode);
            $baris[] = array_merge(['kode' => $kode, 'dipakai' => $t ? 1 : 0, 'is_kritis' => (int) ($t?->is_kritis ?? 0),
                'sebelumnya' => $t?->sebelumnya ?? [], 'status' => $t?->status ?? 'BELUM', 'target_tanggal' => $t?->target_tanggal?->toDateString(),
                'realisasi_tanggal' => $t?->realisasi_tanggal?->toDateString(), 'pic' => $t?->pic, 'keterangan' => $t?->keterangan], $timpa[$kode] ?? []);
        }

        return ['tonggak' => $baris];
    }

    public function test_templat_simpan_dan_analisis_jalur_penentu(): void
    {
        $this->actingAs($this->buatPengguna('Tim Koordinasi/PMO'));
        $this->post(route('perencanaan.jalur.templat', $this->usulan))->assertRedirect();
        $this->assertSame(9, UsulanTonggakKritis::where('usulan_id', $this->usulan->id)->count());
        // Templat kedua kali tidak menggandakan.
        $this->post(route('perencanaan.jalur.templat', $this->usulan))->assertSessionHas('status');
        $this->assertSame(9, UsulanTonggakKritis::where('usulan_id', $this->usulan->id)->count());

        // Belum ada target: status usulan Berisiko KU3 (target mulai kosong).
        $this->get(route('perencanaan.show', [$this->usulan, 'tab' => 'jalur']))->assertOk()
            ->assertSee('Jalur Kritis Tahap Perencanaan')->assertSee('Berisiko KU3');

        $this->put(route('perencanaan.jalur.simpan', $this->usulan), $this->formulir($this->usulan, [
            'FS' => ['status' => 'SELESAI', 'target_tanggal' => '2026-10-01', 'realisasi_tanggal' => '2026-11-15', 'pic' => 'Kementerian PU'],
            'KKPR' => ['target_tanggal' => '2027-01-31'],                 // terlambat (hari ini 1 Mar 2027)
            'LINGKUNGAN' => ['target_tanggal' => '2027-03-20'],           // mendekati tenggat
            'PENLOK' => ['target_tanggal' => '2027-12-31'],
            'DED' => ['dipakai' => 0],                                    // dibuang; pendahulu PENGADAAN ikut disaring
            'PENDANAAN' => ['target_tanggal' => '2027-06-30'],
            'PENGADAAN' => ['target_tanggal' => '2028-03-31'],
            'KONTRAK' => ['target_tanggal' => '2028-02-28'],              // lebih awal dari pendahulu -> peringatan
            'GROUNDBREAKING' => ['target_tanggal' => '2028-06-30'],
        ]))->assertRedirect(route('perencanaan.show', [$this->usulan, 'tab' => 'jalur']));

        $t = UsulanTonggakKritis::where('usulan_id', $this->usulan->id)->get()->keyBy('kode');
        $this->assertFalse($t->has('DED'));
        $this->assertSame(['PENDANAAN'], $t['PENGADAAN']->sebelumnya);
        $this->assertSame('2026-11-15', $t['FS']->realisasi_tanggal->toDateString());
        $this->assertDatabaseHas('audit_log', ['tabel' => 'usulan_tonggak_kritis', 'record_id' => $t['FS']->id]);

        $a = $this->layanan()->analisis(UsulanTonggakKritis::where('usulan_id', $this->usulan->id)->orderBy('urutan')->get());
        $this->assertSame('JKP_SELESAI', $a['status']['FS']);
        $this->assertSame('JKP_TERLAMBAT', $a['status']['KKPR']);
        $this->assertSame('JKP_MENDEKATI', $a['status']['LINGKUNGAN']);
        $this->assertSame('JKP_TERLAMBAT', $a['status_usulan']);
        $this->assertSame(1, $a['terlambat']);
        $this->assertSame(12.5, $a['kesiapan_persen']);            // 1 dari 8 tonggak kritis
        // Prakiraan: KONTRAK ditarik ke pengadaan 31 Mar 2028; GB tetap 30 Jun 2028 (lebih akhir dari pendahulu).
        $this->assertSame('2028-03-31', $a['prakiraan']['KONTRAK']->toDateString());
        $this->assertSame('2028-06-30', $a['prakiraan_mulai']->toDateString());
        $this->assertTrue($a['lolos_ku3']);
        // Jalur penentu dari GB: KONTRAK (31 Mar 2028) > PENLOK (31 Des 2027).
        $this->assertSame(['GROUNDBREAKING', 'KONTRAK', 'PENGADAAN', 'PENDANAAN', 'FS'], $a['penentu']);
        $this->assertTrue(collect($a['peringatan'])->contains(fn ($p) => str_contains($p, 'lebih awal daripada pendahulunya')));

        // Prakiraan melewati batas KU3 karena pendahulu: PENLOK target 2030 sementara GB 2029.
        $this->put(route('perencanaan.jalur.simpan', $this->usulan), $this->formulir($this->usulan, [
            'KKPR' => ['status' => 'SELESAI', 'realisasi_tanggal' => '2027-02-10'],
            'PENLOK' => ['target_tanggal' => '2030-02-01'], 'GROUNDBREAKING' => ['target_tanggal' => '2029-06-30'],
        ]))->assertRedirect();
        $a = $this->layanan()->analisis(UsulanTonggakKritis::where('usulan_id', $this->usulan->id)->orderBy('urutan')->get());
        $this->assertSame('JKP_SESUAI', $a['status_usulan']);
        $this->assertFalse($a['lolos_ku3']);
        $this->assertSame('2030-02-01', $a['prakiraan_mulai']->toDateString());
        $this->assertTrue(collect($a['peringatan'])->contains(fn ($p) => str_contains($p, 'melewati batas KU3')));
    }

    public function test_validasi_dan_cakupan_akses(): void
    {
        $this->actingAs($this->buatPengguna('Tim Koordinasi/PMO'));
        $this->post(route('perencanaan.jalur.templat', $this->usulan));

        // Kode non-fisik tidak sah untuk usulan fisik; LAIN wajib bernama; pendahulu diri sendiri ditolak.
        $f = $this->formulir($this->usulan, ['LAIN' => ['dipakai' => 1], 'FS' => ['sebelumnya' => ['FS']]]);
        $this->put(route('perencanaan.jalur.simpan', $this->usulan), $f)->assertSessionHasErrors('tonggak');
        $f['tonggak'][0]['kode'] = 'PELUNCURAN';
        $this->put(route('perencanaan.jalur.simpan', $this->usulan), $f)->assertSessionHasErrors('tonggak.0.kode');
        // Realisasi tanggal di masa depan ditolak.
        $this->put(route('perencanaan.jalur.simpan', $this->usulan), $this->formulir($this->usulan, ['FS' => ['status' => 'SELESAI', 'realisasi_tanggal' => '2027-05-01']]))
            ->assertSessionHasErrors('tonggak.0.realisasi_tanggal');
        // Realisasi diabaikan bila status bukan Selesai.
        $this->put(route('perencanaan.jalur.simpan', $this->usulan), $this->formulir($this->usulan, ['FS' => ['status' => 'PROSES', 'realisasi_tanggal' => '2027-01-01']]))
            ->assertSessionHasNoErrors();
        $this->assertNull(UsulanTonggakKritis::where('usulan_id', $this->usulan->id)->where('kode', 'FS')->value('realisasi_tanggal'));

        // Operator K/L (unit 19) hanya melihat usulan unitnya; Direktorat Sektor melihat semua, mengubah usulan unitnya saja.
        $this->actingAs($this->buatPengguna('Operator K/L', '19'));
        $this->get(route('perencanaan.show', [$this->usulanLain, 'tab' => 'jalur']))->assertNotFound();
        $this->post(route('perencanaan.jalur.templat', $this->usulanLain))->assertNotFound();
        $this->post(route('perencanaan.jalur.templat', $this->usulan))->assertRedirect();
        $this->actingAs($this->buatPengguna('Direktorat Sektor', '19'));
        $this->get(route('perencanaan.show', [$this->usulanLain, 'tab' => 'jalur']))->assertOk()->assertDontSee('Susun dari templat');
        $this->post(route('perencanaan.jalur.templat', $this->usulanLain))->assertForbidden();
        // Pimpinan: lihat saja.
        $this->actingAs($this->buatPengguna('Pimpinan'));
        $this->get(route('perencanaan.show', [$this->usulan, 'tab' => 'jalur']))->assertOk()->assertDontSee('Ubah jalur kritis');
        $this->post(route('perencanaan.jalur.templat', $this->usulanLain))->assertForbidden();
    }

    public function test_status_daftar_sql_sama_dengan_analisis_dan_filter(): void
    {
        $this->actingAs($this->buatPengguna('Tim Koordinasi/PMO'));
        // Usulan ketiga: semua tonggak kritis selesai -> Siap dimulai.
        $siap = UsulanPsn::withoutGlobalScopes()->create(['tahun_rkp' => 2027, 'nama' => 'Pelabuhan Siap', 'jenis_pengusul' => 'KL', 'is_infrastruktur' => true]);
        foreach ([$this->usulan, $this->usulanLain, $siap] as $u) {
            $this->post(route('perencanaan.jalur.templat', $u));
        }
        UsulanTonggakKritis::where('usulan_id', $siap->id)->get()->each(fn ($t) => $t->update(['status' => $t->is_kritis ? 'SELESAI' : 'NA']));
        // Non-fisik: peluncuran 2028, kajian terlambat.
        UsulanTonggakKritis::where('usulan_id', $this->usulanLain->id)->where('kode', 'PELUNCURAN')->update(['target_tanggal' => '2028-01-15']);
        UsulanTonggakKritis::where('usulan_id', $this->usulanLain->id)->where('kode', 'KAJIAN')->update(['target_tanggal' => '2026-12-31']);
        $kosong = UsulanPsn::withoutGlobalScopes()->create(['tahun_rkp' => 2027, 'nama' => 'Usulan Kosong', 'jenis_pengusul' => 'KL']);

        $l = $this->layanan();
        $sql = DB::table('usulan_psn')->leftJoinSub($l->sqlRingkas(), 'jk', 'jk.usulan_id', '=', 'usulan_psn.id')
            ->selectRaw('usulan_psn.id, '.$l->sqlStatus().' AS s')->pluck('s', 'id');
        foreach ([$this->usulan, $this->usulanLain, $siap, $kosong] as $u) {
            $this->assertSame($l->analisis(UsulanTonggakKritis::where('usulan_id', $u->id)->get())['status_usulan'], $sql[$u->id], $u->nama);
        }
        $this->assertSame(['JKP_BERISIKO', 'JKP_TERLAMBAT', 'JKP_SIAP', 'JKP_KOSONG'], [$sql[$this->usulan->id], $sql[$this->usulanLain->id], $sql[$siap->id], $sql[$kosong->id]]);

        $this->get(route('perencanaan.index'))->assertOk()->assertSee('Jalur Kritis Perencanaan')->assertSee('Siap dimulai');
        $this->get(route('perencanaan.index', ['jalur' => 'JKP_SIAP']))->assertOk()->assertSee('Pelabuhan Siap')->assertDontSee('Bendungan Usulan');
        $this->get(route('perencanaan.index', ['jalur' => 'SALAH']))->assertSessionHasErrors('jalur');
        // Rujukan KK1/KU3 di tab penilaian.
        $this->post(route('perencanaan.penilaian.store', $this->usulanLain), ['forum' => 'Rapat', 'tanggal' => '2027-02-01'])->assertRedirect();
        $this->get(route('perencanaan.show', [$this->usulanLain, 'tab' => 'penilaian']))->assertOk()->assertSee('Rujukan jalur kritis perencanaan');
    }

    public function test_bekal_b3_form_evaluasi_dari_usulan_yang_menjadi_psn(): void
    {
        $psn = $this->buatPsn();
        $this->usulan->update(['psn_id' => $psn->id]);
        $this->actingAs($this->buatPengguna('Tim Koordinasi/PMO'));
        $this->post(route('perencanaan.jalur.templat', $this->usulan));
        UsulanTonggakKritis::where('usulan_id', $this->usulan->id)->where('kode', 'FS')
            ->update(['status' => 'SELESAI', 'target_tanggal' => '2026-09-01', 'realisasi_tanggal' => '2026-10-05', 'pic' => 'BUJT']);

        $b = $this->layanan()->bekalEvaluasi($psn->id);
        $this->assertSame('SELESAI', $b['FS']->status);
        $this->assertSame('2026-10-05', $b['FS']->tanggal->toDateString());
        $this->assertSame('PIC BUJT', $b['FS']->keterangan);
        $this->assertTrue($this->layanan()->bekalEvaluasi(999999)->isEmpty());
    }
}
