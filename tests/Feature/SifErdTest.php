<?php

namespace Tests\Feature;

use App\Models\Penilaian;
use App\Models\UsulanPsi;
use App\Models\UsulanPsn;
use App\Services\CriticalPathSifService;
use App\Services\PsiHasilService;
use App\Services\SifSinkronService;
use Database\Seeders\PeranSeeder;
use Database\Seeders\ReferensiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\Support\BuatDataPsn;
use Tests\Support\SifTiruan;
use Tests\TestCase;

/**
 * ERD Endpoint Integrasi Dashboard PSN (SIF, 18 Des 2026): tarik profil_psn, infomemo, status & kanvas jalur kritis;
 * kirim field_notes & attachment_reviews; jalur kritis usulan yang menjadi PSN masuk critical path dashboard.
 */
class SifErdTest extends TestCase
{
    use BuatDataPsn, RefreshDatabase, SifTiruan;

    protected const KODE = 'USL-20261012-0001';

    protected array $detail;

    /** Usulan disembunyikan dari API SIF (mis. dikembalikan untuk revisi). */
    protected bool $hilang = false;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([ReferensiSeeder::class, PeranSeeder::class]);
        $this->siapkanSif();
        $d = json_decode(file_get_contents(base_path('docs/contoh/sif-usulan-detail.json')), true);
        $d['status'] = 'under_review';
        $d['profil_psn'] = ['pemrakarsa' => 'Kementerian Perhubungan', 'penanggung_jawab' => 'Dirjen Perkeretaapian', 'sumber_pembiayaan' => 'apbn',
            'nilai_investasi_miliar' => 1250.5, 'provinsi' => ['DKI Jakarta', 'Jawa Barat']];
        $d['data_umum']['infomemo'] = ['subjudul' => 'Lintas Barat', 'deskripsi_singkat' => 'Jalur ganda 120 km.', 'eirr' => '14,2%', 'tidak_dikenal' => 'x'];
        $d['kesiapan']['jalur_kritis'] = [
            ['id' => 'A1', 'periode' => 'Q1 2026', 'kegiatan' => 'Studi kelayakan', 'durasi' => 6, 'kritis' => true, 'pendahulu' => [], 'strategi' => 'Konsultan independen',
                'x' => 40, 'y' => 60, 'w' => 180, 'h' => 70],
            ['id' => 'A2', 'periode' => 'S2 2026', 'kegiatan' => 'Pengadaan tanah', 'kritis' => true, 'pendahulu' => ['A1'], 'strategi' => '', 'x' => 260, 'y' => 60],
            ['id' => 'A3', 'periode' => '2027', 'kegiatan' => 'Konstruksi', 'durasi' => 24, 'kritis' => false, 'pendahulu' => ['A2'], 'x' => 480, 'y' => 60],
        ];
        $d['kesiapan']['jalur_kritis_anotasi'] = [['id' => 'n1', 'teks' => 'Tahap persiapan', 'x' => 20, 'y' => 20, 'w' => 420, 'h' => 140, 'bentuk' => 'bingkai', 'warna_teks' => '#123abc', 'putus' => true],
            ['id' => 'n2', 'teks' => 'Jahat', 'bentuk' => 'segitiga', 'warna_teks' => 'red;background:url(x)']];
        $d['attachments'][0]['review_status'] = 'perlu_perbaikan';
        $this->detail = $d;
    }

    protected function rute(): array
    {
        return [
            'GET /' => fn () => [200, $this->hilang ? [] : [['kode_usulan' => self::KODE, 'status' => $this->detail['status'], 'sudah_dinilai' => false]], ['current_page' => 1, 'last_page' => 1]],
            'GET /'.self::KODE => fn () => $this->hilang ? [404, 'Not found'] : [200, $this->detail],
            'POST /'.self::KODE.'/penilaian' => fn ($b) => $this->hilang ? [404, 'Not found'] : [200, ['kode_usulan' => self::KODE, 'status' => 'pmo_assessed', 'skor_pmo' => $b['skor_pmo']]],
        ];
    }

    protected function usulan(): UsulanPsn
    {
        return UsulanPsn::withoutGlobalScopes()->findOrFail(UsulanPsi::where('psi_id', self::KODE)->value('usulan_id'));
    }

    public function test_tarik_profil_psn_infomemo_status_dan_kanvas(): void
    {
        $this->fakeSif($this->rute());
        app(SifSinkronService::class)->sinkron();
        $u = $this->usulan();
        $psi = $u->psi;

        $this->assertSame(['under_review', false], [$psi->status_sif, $psi->sudah_dinilai_sif]);
        $this->assertSame('Kementerian Perhubungan', $psi->profil_psn['pemrakarsa']);
        $this->assertEquals(1250.5, $psi->profil_psn['nilai_investasi_miliar']);
        $this->assertEquals(1_250_500_000_000, $u->nilai_investasi_rp);
        $this->assertEqualsCanonicalizing(['31', '32'], $u->lokasi()->pluck('provinsi_kode')->all());
        $this->assertEquals(['subjudul' => 'Lintas Barat', 'deskripsi_singkat' => 'Jalur ganda 120 km.', 'eirr' => '14,2%'], $psi->infomemo);

        $jk = $u->jalurKritis()->orderBy('urutan')->get();
        $this->assertSame(['A1', 'A2', 'A3'], $jk->pluck('kode')->all());
        $this->assertSame([6.0, 'Konsultan independen'], [$jk[0]->durasi_bulan, $jk[0]->strategi]);
        $this->assertEquals(['x' => 40, 'y' => 60, 'w' => 180, 'h' => 70], array_intersect_key($jk[0]->kanvas, array_flip(['x', 'y', 'w', 'h'])));
        // Anotasi: warna & bentuk tidak dikenal dibuang (tidak pernah masuk atribut SVG apa adanya).
        $this->assertSame('#123abc', $psi->diagram_jalur_kritis[0]['warna_teks']);
        $this->assertArrayNotHasKey('warna_teks', $psi->diagram_jalur_kritis[1]);
        $this->assertNotSame('segitiga', $psi->diagram_jalur_kritis[1]['bentuk'] ?? null);
        $dok = $u->dokumen()->whereNotNull('sif_lampiran_id')->firstOrFail();
        $this->assertSame([1, 'perlu_perbaikan'], [(int) $dok->sif_lampiran_id, $dok->review_status_sif]);

        // Perubahan status di SIF saja: status tersimpan, versi tidak naik.
        $this->detail['status'] = 'pmo_assessed';
        $this->assertSame(1, app(SifSinkronService::class)->sinkron()['tetap']);
        $this->assertSame(['pmo_assessed', 1], [$psi->fresh()->status_sif, $psi->fresh()->versi]);

        $pmo = $this->buatPengguna('Tim Koordinasi/PMO');
        $this->actingAs($pmo)->get("/perencanaan/{$u->id}?tab=umum")->assertOk()->assertSee('Profil PSN (SIF)')->assertSee('Kementerian Perhubungan')->assertSee('Lintas Barat');
        $this->get("/perencanaan/{$u->id}?tab=kesiapan")->assertOk()->assertSee('Tahap persiapan')->assertSee('Konsultan independen');
        // Daftar usulan: kolom pemrakarsa & investasi (Rp miliar); pencarian juga mencocokkan pemrakarsa.
        // Pemrakarsa = instansi pengusul: tidak ditampilkan dua kali.
        $this->get('/perencanaan')->assertOk()->assertSee('Pengusul / pemrakarsa')->assertDontSee('Pemrakarsa: Kementerian Perhubungan')->assertSee('1.250,50');
        $this->get("/perencanaan/{$u->id}?tab=umum")->assertSee('Sama dengan instansi pengusul');
        // Pemrakarsa berbeda: tampil di bawah pengusul.
        $psi->forceFill(['profil_psn' => ['pemrakarsa' => 'PT Kereta Api Indonesia (Persero)'] + $psi->profil_psn])->saveQuietly();
        $this->get('/perencanaan')->assertSee('Pemrakarsa: PT Kereta Api Indonesia (Persero)');
        $this->get("/perencanaan/{$u->id}?tab=umum")->assertDontSee('Sama dengan instansi pengusul')->assertSee('PT Kereta Api Indonesia (Persero)');
        $this->get('/perencanaan?q=Kereta+Api+Indonesia')->assertOk()->assertSee($u->nama);
        $this->get('/perencanaan?q=Kementerian+Tidak+Ada')->assertOk()->assertDontSee($u->nama);
    }

    public function test_kirim_penilaian_dengan_catatan_isian_dan_tinjauan_lampiran(): void
    {
        $this->fakeSif($this->rute());
        app(SifSinkronService::class)->sinkron();
        $u = $this->usulan();
        $pmo = $this->buatPengguna('Tim Koordinasi/PMO');
        $this->actingAs($pmo);
        $this->put(route('perencanaan.pemetaan', $u), ['unit_kerja_id' => $this->ref('ref_unit_kerja', '19'), 'klaster_id' => $u->klaster_id, 'jenis_pengusul' => 'KL', 'is_infrastruktur' => 1])->assertRedirect();

        // Catatan per isian & tinjauan lampiran: path dibatasi, id lampiran harus milik usulan.
        $this->put(route('perencanaan.catatan-isian', $u), ['catatan' => [['path' => '../etc', 'catatan' => 'x']]])->assertSessionHasErrors();
        $this->put(route('perencanaan.catatan-isian', $u), ['catatan' => [
            ['path' => 'profil_psn.nilai_investasi_miliar', 'catatan' => 'Mohon lampirkan rincian perhitungan.'],
            ['path' => 'data_umum.infomemo.eirr', 'catatan' => 'EIRR belum disertai asumsi.'],
        ]])->assertSessionHasNoErrors();
        $this->put(route('perencanaan.tinjauan-lampiran', $u), ['lampiran' => [['id' => 999, 'review_status' => 'sesuai']]])->assertSessionHasErrors();
        $this->put(route('perencanaan.tinjauan-lampiran', $u), ['lampiran' => [['id' => 1, 'review_status' => 'perlu_perbaikan', 'review_note' => 'Halaman 12 tidak terbaca.']]])->assertSessionHasNoErrors();
        $this->assertTrue(DB::table('audit_log')->where('tabel', 'usulan_catatan_isian')->exists());
        $this->assertTrue(DB::table('audit_log')->where('tabel', 'usulan_tinjauan_lampiran')->exists());

        // Penilaian FINAL oleh direktorat pengampu; belum ada pleno/rekomendasi -> penilaian tetap dapat dikirim.
        $this->actingAs($this->buatPengguna('Direktorat Sektor', '19'));
        $this->post(route('perencanaan.penilaian.store', $u), ['forum' => 'Penilaian Usulan RKP 2027', 'tanggal' => '2026-12-20'])->assertRedirect();
        $p = Penilaian::where('usulan_id', $u->id)->firstOrFail();
        $k = DB::table('ref_kriteria')->pluck('id', 'kode');
        $nilai = collect(['KU1' => 1, 'KU2' => 1, 'KU3' => 1, 'KP1' => 3, 'KP2' => 2, 'KP3' => 3, 'KP4' => 1, 'KK1' => 3, 'KK2' => 3, 'KK3' => 2, 'KK4' => 1, 'KK5' => 3, 'KL1' => 2, 'KT1' => 3])
            ->mapWithKeys(fn ($n, $kode) => [$k[$kode] => $n])->all();
        $this->put(route('perencanaan.penilaian.skor', $p), ['nilai' => $nilai])->assertRedirect();
        $this->post(route('perencanaan.penilaian.final', $p))->assertRedirect();

        $this->actingAs($pmo);
        $this->sifDiterima = [];
        $this->post(route('perencanaan.kirim-psi', $u))->assertSessionHasNoErrors();
        $this->assertSame(['/'.self::KODE.'/penilaian'], array_column($this->sifDiterima, 'path'));
        $body = $this->sifDiterima[0]['body'];
        $this->assertSame(['data_umum.infomemo.eirr' => 'EIRR belum disertai asumsi.', 'profil_psn.nilai_investasi_miliar' => 'Mohon lampirkan rincian perhitungan.'], $body['field_notes']);
        $this->assertSame([['id' => 1, 'review_status' => 'perlu_perbaikan', 'review_note' => 'Halaman 12 tidak terbaca.']], $body['attachment_reviews']);
        $psi = $u->psi->fresh();
        $this->assertSame(['TERKIRIM', 'pmo_assessed', true], [$psi->kirim_status, $psi->status_sif, $psi->sudah_dinilai_sif]);
    }

    public function test_usulan_yang_hilang_dari_api_sif_ditandai_tidak_terlihat(): void
    {
        $this->fakeSif($this->rute());
        app(SifSinkronService::class)->sinkron();
        $u = $this->usulan();

        // Usulan dikembalikan untuk revisi di SIF: hilang dari daftar dan detail (404), kirim penilaian juga 404.
        $this->hilang = true;
        $h = app(SifSinkronService::class)->sinkron();
        $this->assertSame(1, $h['tidak_terlihat']);
        $this->assertSame('tidak_terlihat', $u->psi->fresh()->status_sif);
        $this->assertSame(0, app(SifSinkronService::class)->sinkron()['tidak_terlihat']); // tidak dihitung ulang

        $u->psi->forceFill(['status_sif' => 'under_review'])->save();
        $pesan = app(PsiHasilService::class)->jelaskan404(self::KODE, 'KIRIM_PENILAIAN');
        $this->assertStringContainsString('revision_needed', $pesan);
        $this->assertSame('tidak_terlihat', $u->psi->fresh()->status_sif);

        $this->actingAs($this->buatPengguna('Tim Koordinasi/PMO'));
        $this->get("/perencanaan/{$u->id}?tab=rekomendasi")->assertOk()->assertSee('tidak lagi terlihat oleh PMO di API SIF');
        $this->get("/perencanaan/{$u->id}?tab=umum")->assertOk()->assertSee('Tidak terlihat di API SIF');

        // Muncul lagi di SIF -> status kembali dari daftar.
        $this->hilang = false;
        app(SifSinkronService::class)->sinkron();
        $this->assertSame('under_review', $u->psi->fresh()->status_sif);
    }

    public function test_periode_sif_menjadi_rentang_bulan(): void
    {
        $s = app(CriticalPathSifService::class);
        $f = fn ($p, $d = null) => array_map(fn ($c) => $c?->format('Y-m'), $s->rentang($p, $d));
        $this->assertSame(['2026-01', '2026-03'], $f('Q1 2026'));
        $this->assertSame(['2026-01', '2026-06'], $f('Q1 2026', 6));
        $this->assertSame(['2026-07', '2026-12'], $f('S2 2026'));
        $this->assertSame(['2026-04', '2026-06'], $f('Triwulan II 2026'));
        $this->assertSame(['2027-01', '2027-12'], $f('2027'));
        $this->assertSame(['2026-03', '2026-03'], $f('2026-03'));
        $this->assertSame(['2026-08', '2026-10'], $f('Agustus 2026', 2.5));
        $this->assertSame(['2025-07', '2025-08'], $f('Jul–Ags 2025'));
        $this->assertSame(['2025-11', '2026-02'], $f('Nov - Feb 2025'));
        $this->assertSame(['2027-01', '2029-12'], $f('2027–2029'));
        $this->assertSame(['2027-01', '2029-12'], $f('2027 s.d. 2029'));
        $this->assertSame([null, null], $f('segera'));
        $this->assertSame([null, null], $f(null));
    }

    public function test_jalur_kritis_usulan_yang_menjadi_psn_masuk_critical_path(): void
    {
        $this->fakeSif($this->rute());
        app(SifSinkronService::class)->sinkron();
        $u = $this->usulan();
        $this->assertSame(0, DB::table('kegiatan')->where('sumber_cp', 'SIF')->count());

        $psn = $this->buatPsn([], ['07']);
        $u->forceFill(['psn_id' => $psn->id])->save();
        $this->artisan('psi:cp-sif')->expectsOutputToContain('butir dibuat 2')->assertSuccessful();

        $cp = DB::table('kegiatan')->where('sumber_cp', 'SIF')->whereNull('deleted_at')->orderBy('id')->get();
        $this->assertSame(['Studi kelayakan', 'Pengadaan tanah'], $cp->pluck('nama')->all());
        $this->assertSame(["sif:{$u->id}:A1", "sif:{$u->id}:A2"], $cp->pluck('legacy_ref')->all());
        $this->assertSame([$psn->id, 1], [(int) $cp[0]->psn_id, (int) $cp[0]->is_critical_path]);
        $this->assertSame(['2026-01-01', '2026-06-30'], [$cp[0]->jadwal_mulai, $cp[0]->jadwal_akhir]);
        $this->assertSame(['2026-07-01', '2026-12-31'], [$cp[1]->jadwal_mulai, $cp[1]->jadwal_akhir]);
        $this->assertSame(6, DB::table('kegiatan_jadwal')->where('kegiatan_id', $cp[0]->id)->where('is_rencana', true)->count());

        // Realisasi bulanan dicatat di Detail PSN > KP/RO (hanya peran input, sesuai cakupan sektor).
        $this->actingAs($this->buatPengguna('Pimpinan'));
        $this->put(route('proyek.cp-sif.realisasi', [$psn, $cp[0]->id]), ['bulan' => ['2026-01']])->assertForbidden();
        $this->actingAs($this->buatPengguna('Operator K/L', '19'));
        $this->put(route('proyek.cp-sif.realisasi', [$psn, $cp[0]->id]), ['bulan' => ['2026-01']])->assertNotFound();
        $op = $this->buatPengguna('Operator K/L', '07');
        $this->actingAs($op);
        $this->get(route('proyek.show', ['psn' => $psn, 'tab' => 'kpro']))->assertOk()->assertSee('Sumber: SIF')->assertSee('Catat realisasi bulanan');
        $this->put(route('proyek.cp-sif.realisasi', [$psn, $cp[0]->id]), ['bulan' => ['2026-01', '2026-02', 'salah']])->assertSessionHasErrors();
        $this->put(route('proyek.cp-sif.realisasi', [$psn, $cp[0]->id]), ['bulan' => ['2026-01', '2026-02']])->assertRedirect()->assertSessionHas('status_kpro');
        $this->assertSame(2, DB::table('kegiatan_jadwal')->where('kegiatan_id', $cp[0]->id)->where('is_realisasi', true)->count());
        $this->assertTrue(DB::table('audit_log')->where('tabel', 'kegiatan')->where('record_id', $cp[0]->id)->where('user_id', $op->id)->exists());

        // Versi SIF berikutnya: A2 tidak lagi kritis -> dihapus lunak; A1 tetap dengan realisasi yang sudah dicatat.
        $this->detail['kesiapan']['jalur_kritis'][1]['kritis'] = false;
        $this->assertSame(1, app(SifSinkronService::class)->sinkron()['diperbarui']);
        $this->assertSame(['Studi kelayakan'], DB::table('kegiatan')->where('sumber_cp', 'SIF')->whereNull('deleted_at')->pluck('nama')->all());
        $this->assertSame((int) $cp[0]->id, (int) DB::table('kegiatan')->where('legacy_ref', "sif:{$u->id}:A1")->value('id'));
        $this->assertSame(2, DB::table('kegiatan_jadwal')->where('kegiatan_id', $cp[0]->id)->where('is_realisasi', true)->count());

        // Setelah tabel kegiatan dikosongkan (impor ulang PEKS3), butir & realisasi dibangun ulang dari data milik dashboard.
        DB::table('kegiatan_jadwal')->delete();
        DB::table('kegiatan')->delete();
        app(CriticalPathSifService::class)->terapkanSemua();
        $baru = DB::table('kegiatan')->where('legacy_ref', "sif:{$u->id}:A1")->first();
        $this->assertNotNull($baru);
        $this->assertSame(2, DB::table('kegiatan_jadwal')->where('kegiatan_id', $baru->id)->where('is_realisasi', true)->count());

        // psn_id dicabut -> butir SIF dihapus lunak.
        $u->forceFill(['psn_id' => null])->save();
        app(CriticalPathSifService::class)->terapkanSemua();
        $this->assertSame(0, DB::table('kegiatan')->where('sumber_cp', 'SIF')->whereNull('deleted_at')->count());
    }

    public function test_galat_cloudflare_530_diberi_pesan_yang_jelas(): void
    {
        Http::fake(['sif.contoh.go.id/*' => Http::response('error code: 1033', 530)]);
        $this->actingAs($this->buatPengguna('Tim Koordinasi/PMO'))->from('/perencanaan')->post('/perencanaan/sinkron-psi')->assertRedirect('/perencanaan');
        $galat = collect(session('errors')?->all() ?? [])->implode(' ').' '.session('status');
        $this->assertStringContainsString('Server SIF tidak dapat dijangkau (HTTP 530 dari Cloudflare, kode 1033)', $galat);
    }

    public function test_tautkan_usulan_ke_psn_lewat_tab_rekomendasi(): void
    {
        $this->fakeSif($this->rute());
        app(SifSinkronService::class)->sinkron();
        $u = $this->usulan();
        $psn = $this->buatPsn(['nama' => 'Jalur Ganda Lintas Barat'], ['07']);
        $psn2 = $this->buatPsn(['nama' => 'PSN Pengganti'], ['07']);
        $sif = fn () => DB::table('kegiatan')->where('sumber_cp', 'SIF')->whereNull('deleted_at');

        // Hanya peran kelola (PMO) yang dapat menautkan.
        $this->actingAs($this->buatPengguna('Pimpinan'))->put(route('perencanaan.tautan-psn', $u), ['psn_id' => $psn->id])->assertForbidden();
        $pmo = $this->buatPengguna('Tim Koordinasi/PMO');
        $this->actingAs($pmo)->get(route('perencanaan.show', [$u, 'tab' => 'rekomendasi']))->assertOk()
            ->assertSee('Tautan ke PSN')->assertSee('Belum ditautkan')->assertSee('Jalur Ganda Lintas Barat');

        $this->put(route('perencanaan.tautan-psn', $u), ['psn_id' => $psn->id])->assertRedirect()->assertSessionHas('status');
        $this->assertSame($psn->id, (int) $u->fresh()->psn_id);
        $this->assertSame(2, $sif()->where('psn_id', $psn->id)->count());
        $this->assertDatabaseHas('audit_log', ['tabel' => 'usulan_psn', 'record_id' => $u->id, 'aksi' => 'UPDATE']);
        $this->get(route('perencanaan.show', [$u, 'tab' => 'rekomendasi']))->assertSee('Tertaut')->assertSee('2 butir critical path asal SIF');
        $this->get('/perencanaan')->assertSee('title="Usulan sudah ditautkan ke PSN', false);

        // Satu PSN hanya untuk satu usulan.
        $lain = UsulanPsn::create(['nama' => 'Usulan lain', 'tahun_rkp' => 2027]);
        $this->put(route('perencanaan.tautan-psn', $lain), ['psn_id' => $psn->id])->assertSessionHasErrors('psn_id');

        // Ganti PSN: butir pindah; lepas tautan: butir dihapus lunak.
        $this->put(route('perencanaan.tautan-psn', $u), ['psn_id' => $psn2->id])->assertSessionHas('status');
        $this->assertSame([0, 2], [$sif()->where('psn_id', $psn->id)->count(), $sif()->where('psn_id', $psn2->id)->count()]);
        $this->put(route('perencanaan.tautan-psn', $u), ['psn_id' => ''])->assertSessionHas('status');
        $this->assertNull($u->fresh()->psn_id);
        $this->assertSame(0, $sif()->count());
    }
}
