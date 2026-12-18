<?php

namespace Tests\Feature;

use App\Models\PeriodeCutoff;
use App\Services\GapAnalisisService;
use Database\Seeders\PeranSeeder;
use Database\Seeders\ReferensiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Support\BuatDataPsn;
use Tests\TestCase;

/** Evaluasi > Gap Analisis & Capaian Trisula: rasio RO/anggaran/Trisula, pemetaan kolom, isian, akses, audit, ekspor. */
class GapAnalisisTest extends TestCase
{
    use BuatDataPsn, RefreshDatabase;

    protected array $psn = [];

    protected PeriodeCutoff $cut;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-10 10:00:00');
        $this->seed([ReferensiSeeder::class, PeranSeeder::class]);

        $a = $this->buatPsn(['nama' => 'Makan Bergizi Gratis', 'kode_psn' => 'DP.1-2026.1-01'], ['07']);
        $b = $this->buatPsn(['nama' => 'Sekolah Rakyat', 'kode_psn' => 'DP.1-2026.1-02'], ['07']);
        $c = $this->buatPsn(['nama' => 'Koperasi Desa', 'kode_psn' => 'DP.3-2026.1-01'], ['19']);
        $this->psn = compact('a', 'b', 'c');
        $this->cut = PeriodeCutoff::create(['kode' => '2026-11', 'tanggal_cutoff' => '2026-11-30', 'status' => 'TERBIT', 'diterbitkan_at' => now()]);

        $anggaran = ['a' => [209.06e6, 147.23e6], 'b' => [100e9, 596.25e9], 'c' => [null, null]];
        foreach ([[$a, '07', 'a'], [$b, '07', 'b'], [$c, '19', 'c']] as [$p, $unit, $k]) {
            DB::table('snapshot_psn')->insert([
                'periode_cutoff_id' => $this->cut->id, 'psn_id' => $p->id, 'klaster_id' => $p->klaster_id, 'status_psn_id' => $p->status_psn_id, 'is_aktif' => true,
                'unit_kerja_id' => json_encode([$this->ref('ref_unit_kerja', $unit)]), 'provinsi_kode' => json_encode(['32']), 'sumber_dana_id' => json_encode([]),
                'status_progres' => 'ON_TRACK', 'rencana_anggaran_rp' => $anggaran[$k][0], 'realisasi_anggaran_rp' => $anggaran[$k][1],
            ]);
        }
        // A: dua RO berpasangan (1.000 + 702,54 → 1.707,84) + satu RO tanpa realisasi (tidak dihitung). B: RO realisasi 0.
        $ro = fn ($p, $t, $r) => DB::table('snapshot_kegiatan')->insert(['periode_cutoff_id' => $this->cut->id, 'psn_id' => $p->id,
            'kegiatan_id' => $this->buatKegiatan($p, [])->id, 'status_progres' => 'ON_TRACK', 'target_unit' => $t, 'realisasi_unit' => $r, 'satuan_unit' => 'Unit']);
        $ro($a, 1000, 1005.30);
        $ro($a, 702.54, 702.54);
        $ro($a, 500, null);
        $ro($b, 25, 0);

        $kat = DB::table('ref_kode')->where('tipe', 'KTAC')->pluck('id', 'kode');
        $tri = function ($p, $lid, $k, $ind, $t, $r) use ($kat) {
            $id = DB::table('trisula')->insertGetId(['legacy_id' => $lid, 'psn_id' => $p->id, 'kategori_id' => $kat[$k], 'indikator' => $ind]);
            DB::table('trisula_target')->insert(['trisula_id' => $id, 'tahun' => 2026, 'periode' => 'TAHUNAN', 'periode_ke' => 0, 'target' => $t, 'realisasi' => $r]);
        };
        $tri($a, 101, 'B', 'Nilai CAPEX APBN', 100, 100);
        $tri($a, 102, 'B', 'Belanja operasional badan usaha', 100, 50);
        $tri($a, 103, 'A', 'Penduduk miskin', 100, 166);
        $tri($a, 104, 'A', 'Tenaga kerja asing', 0, 10);   // target tidak positif → tidak dihitung
        $tri($a, 105, 'C', 'Tenaga terlatih', 10, 10);
        $tri($b, 201, 'C', 'Lulusan', 50, 25);
    }

    public function test_rasio_ro_anggaran_dan_trisula(): void
    {
        $s = app(GapAnalisisService::class);
        $this->actingAs($this->buatPengguna('Pimpinan'));
        $d = $s->daftar($this->cut)->keyBy('kode');

        $a = $d['DP.1-2026.1-01'];
        $this->assertSame([3, 2], [$a['ro']['jumlah'], $a['ro']['berpasangan']]);
        $this->assertEqualsWithDelta(1702.54, $a['ro']['target'], 0.001);
        $this->assertEqualsWithDelta(1707.84, $a['ro']['realisasi'], 0.001);
        $this->assertEquals(100.31, $a['ro']['rasio']);
        $this->assertSame('GAP_TERCAPAI', $a['ro']['kategori']);
        $this->assertEquals(70.42, $a['anggaran']['rasio']);
        $this->assertSame('GAP_BESAR', $a['anggaran']['kategori']);
        $this->assertSame(['CAPEX_APBN' => 100.0, 'CAPEX_NON_APBN' => null, 'OPEX_APBN' => null, 'OPEX_NON_APBN' => 50.0,
            'KEMISKINAN_DOMESTIK' => 166.0, 'KEMISKINAN_ASING' => null, 'SDM' => 100.0], $a['trisula']['kolom']);
        $this->assertSame([2026, 5, 4], [$a['trisula']['tahun'], $a['trisula']['jumlah'], $a['trisula']['berdata']]);

        $b = $d['DP.1-2026.1-02'];
        $this->assertEquals(0.0, $b['ro']['rasio']);
        $this->assertSame('GAP_BESAR', $b['ro']['kategori']);
        $this->assertEquals(596.25, $b['anggaran']['rasio']);
        $this->assertSame('GAP_LAMPAU', $b['anggaran']['kategori']);
        $this->assertEquals(50.0, $b['trisula']['kolom']['SDM']);

        $c = $d['DP.3-2026.1-01'];
        $this->assertSame(['GAP_TANPA', 'GAP_TANPA'], [$c['ro']['kategori'], $c['anggaran']['kategori']]);
        $this->assertSame([], array_filter($c['trisula']['kolom']));

        $n = $s->narasi($a);
        $this->assertStringContainsString('Rasio RO tercatat 100,31%', $n['analisis_ro']);
        $this->assertStringContainsString('Rp 147,23 juta dari rencana Rp 209,06 juta', $n['analisis_anggaran']);
        $this->assertStringContainsString('rasio Kemiskinan Domestik tercatat 166,00%', $n['analisis_trisula']);
        $this->assertStringContainsString('Belum memiliki data target dan realisasi Trisula', $s->narasi($c)['analisis_trisula']);

        $r = $s->ringkasan($d->values());
        $this->assertSame([3, 2, 2], [$r['psn'], $r['psn_ro'], $r['gap_besar']]);
    }

    public function test_halaman_daftar_dan_rincian(): void
    {
        $this->actingAs($this->buatPengguna('Pimpinan'));
        $this->get('/evaluasi-status')->assertOk()->assertSee('Gap Analisis &amp; Trisula', false);
        $this->get('/evaluasi-status/gap-analisis')->assertOk()
            ->assertSeeInOrder(['Tabel A. Gap Rincian Output dan Anggaran', 'DP.1-2026.1-01', '100,31%', '209,06 juta', '147,23 juta', '70,42%'])
            ->assertSeeInOrder(['Tabel B. Rasio Capaian Indikator Trisula', 'CAPEX APBN', 'SDM', 'Makan Bergizi Gratis', '100,00%']);
        $this->get('/evaluasi-status/gap-analisis?gap=GAP_LAMPAU')->assertOk()->assertSee('Sekolah Rakyat')->assertDontSee('Koperasi Desa');
        $this->get('/evaluasi-status/gap-analisis?cutoff=2099-01')->assertNotFound();

        $this->get('/evaluasi-status/gap-analisis/'.$this->psn['a']->id)->assertOk()
            ->assertSee('Rincian Output s.d. Cut-off')->assertSee('Anda hanya dapat melihat isian ini.')->assertDontSee('Simpan gap analisis');
        $this->put('/evaluasi-status/gap-analisis/'.$this->psn['a']->id, ['periode_cutoff_id' => $this->cut->id, 'penyebab' => 'x'])->assertForbidden();

        $x = $this->get('/evaluasi-status/gap-analisis/ekspor.xlsx');
        $x->assertOk();
        $this->assertStringContainsString('spreadsheetml', $x->headers->get('content-type'));
    }

    public function test_isian_koreksi_kolom_cakupan_dan_audit(): void
    {
        $op = $this->buatPengguna('Operator K/L', '07');
        $this->actingAs($op);
        $a = $this->psn['a'];

        // PSN unit lain tidak terlihat dan tidak dapat diisi.
        $this->get('/evaluasi-status/gap-analisis')->assertOk()->assertSee('Makan Bergizi Gratis')->assertDontSee('Koperasi Desa');
        $this->get('/evaluasi-status/gap-analisis/'.$this->psn['c']->id)->assertNotFound();

        $id = fn ($lid) => DB::table('trisula')->where('legacy_id', $lid)->value('id');
        $this->put('/evaluasi-status/gap-analisis/'.$a->id, [
            'periode_cutoff_id' => $this->cut->id, 'analisis_ro' => 'RO tercapai.', 'penyebab' => 'Pencairan anggaran terlambat.', 'rekomendasi' => '  ',
            'kolom' => [$id(102) => 'OPEX_APBN', $id(103) => 'ABAIKAN', $id(101) => 'OTOMATIS'],
        ])->assertRedirect(route('evaluasi.gap.show', ['psn' => $a->id, 'cutoff' => '2026-11']));

        $g = DB::table('gap_analisis')->where('psn_id', $a->id)->first();
        $this->assertSame(['RO tercapai.', 'Pencairan anggaran terlambat.', null], [$g->analisis_ro, $g->penyebab, $g->rekomendasi]);
        $this->assertSame([102 => 'OPEX_APBN', 103 => 'ABAIKAN'], DB::table('trisula_kolom_gap')->orderBy('trisula_legacy_id')->pluck('kolom', 'trisula_legacy_id')->all());
        $this->assertTrue(DB::table('audit_log')->where('tabel', 'gap_analisis')->where('aksi', 'CREATE')->exists());
        $this->assertTrue(DB::table('audit_log')->where('tabel', 'trisula_kolom_gap')->where('psn_id', $a->id)->exists());

        $b = app(GapAnalisisService::class)->satu($this->cut, $a->id);
        $this->assertTrue($b['terisi']);
        $this->assertSame(['OPEX_APBN' => 50.0, 'OPEX_NON_APBN' => null, 'KEMISKINAN_DOMESTIK' => null],
            array_intersect_key($b['trisula']['kolom'], array_flip(['OPEX_APBN', 'OPEX_NON_APBN', 'KEMISKINAN_DOMESTIK'])));
        $this->get('/evaluasi-status/gap-analisis?isian=SUDAH')->assertSee('Makan Bergizi Gratis')->assertDontSee('Sekolah Rakyat');

        // Koreksi bertahan saat trisula diimpor ulang (id baru, legacy_id sama).
        $lama = (array) DB::table('trisula')->where('legacy_id', 102)->first();
        DB::table('trisula')->where('legacy_id', 102)->delete();
        DB::table('trisula')->insert(['id' => 9102] + array_diff_key($lama, ['id' => 1]));
        DB::table('trisula_target')->insert(['trisula_id' => 9102, 'tahun' => 2026, 'periode' => 'TAHUNAN', 'periode_ke' => 0, 'target' => 100, 'realisasi' => 50]);
        $this->assertSame('OPEX_APBN', app(GapAnalisisService::class)->indikatorTrisula([$a->id], 2026)->firstWhere('legacy_id', 102)->kolom);

        // Mengosongkan seluruh isian menghapus baris (soft delete); kembali ke Otomatis menghapus koreksi.
        $this->put('/evaluasi-status/gap-analisis/'.$a->id, ['periode_cutoff_id' => $this->cut->id, 'kolom' => [9102 => 'OTOMATIS']])->assertRedirect();
        $this->assertNotNull(DB::table('gap_analisis')->where('psn_id', $a->id)->value('deleted_at'));
        $this->assertFalse(DB::table('trisula_kolom_gap')->where('trisula_legacy_id', 102)->exists());

        // Validasi kolom.
        $this->put('/evaluasi-status/gap-analisis/'.$a->id, ['periode_cutoff_id' => $this->cut->id, 'kolom' => [9102 => 'SALAH']])->assertSessionHasErrors('kolom.9102');
    }

    public function test_paginasi_terpisah_per_tabel(): void
    {
        config(['psn_dashboard.gap_analisis.per_halaman' => 2]);
        $this->actingAs($this->buatPengguna('Pimpinan'));
        $tabel = fn ($html, $judul) => explode('</section>', substr($html, strpos($html, $judul)))[0];

        // Halaman 1 kedua tabel: 2 PSN pertama (urut kode); PSN ketiga ada di halaman 2.
        $h = $this->get('/evaluasi-status/gap-analisis')->assertOk()->getContent();
        $this->assertStringContainsString('Sekolah Rakyat', $tabel($h, 'id="h-gap-ro"'));
        $this->assertStringNotContainsString('Koperasi Desa', $tabel($h, 'id="h-gap-ro"'));
        $this->assertStringContainsString('hal_ro=2', $tabel($h, 'id="h-gap-ro"'));
        $this->assertStringContainsString('hal_trisula=2', $tabel($h, 'id="h-gap-tr"'));

        // Pindah halaman Tabel A tidak mengubah Tabel B, dan sebaliknya.
        $h = $this->get('/evaluasi-status/gap-analisis?hal_ro=2')->assertOk()->getContent();
        $this->assertStringContainsString('Koperasi Desa', $tabel($h, 'id="h-gap-ro"'));
        $this->assertStringNotContainsString('Makan Bergizi Gratis', $tabel($h, 'id="h-gap-ro"'));
        $this->assertStringContainsString('Makan Bergizi Gratis', $tabel($h, 'id="h-gap-tr"'));
        $this->assertStringNotContainsString('Sekolah Rakyat', $tabel($h, 'id="h-gap-ro"'));

        // Halaman di luar jangkauan jatuh ke halaman terakhir; filter ikut di tautan halaman.
        $h = $this->get('/evaluasi-status/gap-analisis?hal_trisula=99&isian=BELUM')->assertOk()->getContent();
        $this->assertStringContainsString('Koperasi Desa', $tabel($h, 'id="h-gap-tr"'));
        $this->assertStringContainsString('isian=BELUM', $tabel($h, 'id="h-gap-ro"'));
        $this->get('/evaluasi-status/gap-analisis?hal_ro=abc')->assertSessionHasErrors('hal_ro');
    }

    public function test_pemetaan_otomatis_kolom_trisula(): void
    {
        $s = app(GapAnalisisService::class);
        $o = fn ($k, $ind) => $s->kolomOtomatis((object) ['kategori_kode' => $k, 'indikator' => $ind, 'kontribusi' => null, 'satuan' => null]);
        $this->assertSame('CAPEX_APBN', $o('B', 'Belanja modal kementerian'));
        $this->assertSame('CAPEX_NON_APBN', $o('B', 'Investasi swasta KPBU'));
        $this->assertSame('OPEX_NON_APBN', $o('B', 'OPEX non-APBN'));
        $this->assertSame('CAPEX_APBN', $o('B', 'Pertumbuhan PDRB'));       // bawaan kategori ekonomi
        $this->assertSame('KEMISKINAN_ASING', $o('A', 'Tenaga kerja asing'));
        $this->assertSame('KEMISKINAN_DOMESTIK', $o('A', 'Penduduk miskin'));
        $this->assertSame('SDM', $o('C', 'IPM'));
        $this->assertNull($o(null, 'Tanpa kategori'));
    }
}
