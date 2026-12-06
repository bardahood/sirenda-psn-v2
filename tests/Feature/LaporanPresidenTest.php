<?php

namespace Tests\Feature;

use App\Models\PeriodeCutoff;
use App\Support\Dokumen\PetaGelembung;
use Database\Seeders\PeranSeeder;
use Database\Seeders\ReferensiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Support\BuatDataPsn;
use Tests\TestCase;
use ZipArchive;

/** Menu Laporan: Laporan Presiden (web, PDF, Word) dari snapshot cut-off. */
class LaporanPresidenTest extends TestCase
{
    use BuatDataPsn, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['psn_dashboard.investasi.k2_sumber' => 'nilai_investasi', 'psn_dashboard.laporan_presiden.lampiran_maks' => 2]);
        $this->seed([ReferensiSeeder::class, PeranSeeder::class]);
        $unit = (int) DB::table('ref_unit_kerja')->where('jenis', 'KL')->orderBy('id')->value('id');

        $a = $this->buatPsn(['nama' => 'Bendungan Alfa', 'kode_psn' => 'R.6-2026.1-01']);
        $b = $this->buatPsn(['nama' => 'Tol Beta', 'kode_psn' => 'R.6-2026.1-02']);
        $c = $this->buatPsn(['nama' => 'Pelabuhan Gama', 'kode_psn' => 'R.7-2026.1-03', 'status_psn_id' => $this->ref('ref_status_psn', '1'), 'klaster_id' => $this->ref('ref_klaster', 'R.7')]);
        $d = $this->buatPsn(['nama' => 'Kawasan Delta', 'kode_psn' => 'R.6-2026.1-04']);
        $e = $this->buatPsn(['nama' => 'Irigasi Epsilon', 'kode_psn' => 'R.6-2026.1-05']);
        DB::table('isu')->insert([
            ['psn_id' => $a->id, 'uraian' => 'Pembebasan lahan 12 bidang tertunda', 'kebutuhan_dukungan' => 'Percepatan penetapan lokasi oleh Gubernur', 'status' => 'TERBUKA', 'tenggat' => '2026-10-15'],
            ['psn_id' => $a->id, 'uraian' => 'Persetujuan AMDAL belum terbit', 'kebutuhan_dukungan' => 'Fasilitasi persetujuan lingkungan', 'status' => 'PROSES', 'tenggat' => null],
            ['psn_id' => $b->id, 'uraian' => 'Kepastian pendanaan investor', 'kebutuhan_dukungan' => 'Jaminan pemerintah', 'status' => 'TERBUKA', 'tenggat' => null],
            ['psn_id' => $b->id, 'uraian' => 'Isu tanpa permintaan dukungan', 'kebutuhan_dukungan' => '-', 'status' => 'TERBUKA', 'tenggat' => null],
            ['psn_id' => $b->id, 'uraian' => 'Sudah beres', 'kebutuhan_dukungan' => 'Tidak perlu', 'status' => 'SELESAI', 'tenggat' => null],
        ]);

        $lalu = PeriodeCutoff::create(['kode' => '2026-10', 'tanggal_cutoff' => '2026-10-31', 'status' => 'TERBIT', 'diterbitkan_at' => now()->subMonth()]);
        $kini = PeriodeCutoff::create(['kode' => '2026-11', 'tanggal_cutoff' => '2026-11-30', 'status' => 'TERBIT', 'diterbitkan_at' => now()]);
        $snap = fn ($cut, $psn, array $x) => DB::table('snapshot_psn')->insert($x + [
            'periode_cutoff_id' => $cut->id, 'psn_id' => $psn->id, 'klaster_id' => $psn->klaster_id, 'status_psn_id' => $psn->status_psn_id, 'is_aktif' => true,
            'unit_kerja_id' => json_encode([$unit]), 'provinsi_kode' => json_encode(['32']), 'sumber_dana_id' => json_encode([]), 'status_progres' => 'TANPA_DATA',
        ]);
        foreach ([$a, $b, $c, $d, $e] as $p) {
            $snap($lalu, $p, ['nilai_investasi_rp' => 1e12]);
        }
        // A terlambat & kritis (investasi terbesar), B kritis karena risiko, C selesai target 2026, D progres 95% (siap diresmikan), E biasa.
        $snap($kini, $a, ['nilai_investasi_rp' => 50e12, 'progres_rencana_persen' => 50, 'progres_realisasi_persen' => 25, 'deviasi_pp' => -25, 'status_progres' => 'TERLAMBAT',
            'is_kritis' => true, 'pagu_rp' => 4e12, 'realisasi_anggaran_rp' => 1e12]);
        $snap($kini, $b, ['nilai_investasi_rp' => 10e12, 'progres_rencana_persen' => 40, 'progres_realisasi_persen' => 40, 'deviasi_pp' => 0, 'status_progres' => 'ON_TRACK',
            'is_kritis' => true, 'risiko_level_maks' => 'Tinggi']);
        $snap($kini, $c, ['nilai_investasi_rp' => 5e12, 'tahun_selesai' => 2026, 'progres_rencana_persen' => 100, 'progres_realisasi_persen' => 100, 'deviasi_pp' => 0, 'status_progres' => 'ON_TRACK']);
        $snap($kini, $d, ['nilai_investasi_rp' => 2e12, 'progres_rencana_persen' => 96, 'progres_realisasi_persen' => 95, 'deviasi_pp' => -1, 'status_progres' => 'ON_TRACK']);
        $snap($kini, $e, ['nilai_investasi_rp' => 1e12, 'is_kritis' => true, 'status_progres' => 'TERLAMBAT', 'progres_rencana_persen' => 30, 'progres_realisasi_persen' => 10, 'deviasi_pp' => -20]);
    }

    public function test_halaman_laporan_presiden_dan_unduhan(): void
    {
        $this->actingAs($this->buatPengguna('Pimpinan'));
        $this->get('/laporan')->assertOk()
            ->assertSeeInOrder(['Pokok-Pokok Laporan', 'PSN Selesai dan Siap Diresmikan', 'Isu yang Membutuhkan Keputusan Pimpinan',
                'Hambatan Lintas Kementerian/Lembaga', 'Status per Klaster', 'Sebaran PSN per Provinsi', 'Lampiran 1. Bendungan Alfa', 'Lampiran 2. Tol Beta'])
            ->assertSee('Terdapat 5 PSN aktif')
            ->assertSeeInOrder(['Pelabuhan Gama', 'Selesai, target 2026', 'Kawasan Delta', 'Progres fisik 95,0%'])
            // Satu isu teratas per PSN, PSN kritis & lewat tenggat dulu; isu tanpa dukungan ("-") dan isu selesai tidak masuk.
            ->assertSeeInOrder(['Isu yang Membutuhkan Keputusan Pimpinan', 'Lewat tenggat 15/10/2026', 'Pembebasan lahan 12 bidang tertunda', 'Tol Beta', 'Kepastian pendanaan investor', 'Hambatan Lintas'])
            ->assertSee('2 dari 3 isu terbuka pada 2 PSN')
            ->assertDontSee('Sudah beres')
            // Lampiran memuat seluruh isu terbuka PSN, termasuk yang belum mencantumkan dukungan.
            ->assertSeeInOrder(['Lampiran 2. Tol Beta', 'Kepastian pendanaan investor', 'Isu tanpa permintaan dukungan'])
            ->assertSee('Lampiran memuat 2 dari 3 PSN kritis')
            ->assertSee('data:image/svg+xml;base64,', false)
            ->assertSee('Unduh PDF')->assertSee('Unduh Word');

        $pdf = $this->get('/laporan/presiden.pdf?periode=2026-11')->assertOk();
        $this->assertStringContainsString('laporan-presiden-psn_2026-11.pdf', $pdf->headers->get('Content-Disposition'));

        $docx = $this->get('/laporan/presiden.docx?periode=2026-11')->assertOk()
            ->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document');
        $berkas = tempnam(sys_get_temp_dir(), 'uji');
        file_put_contents($berkas, $docx->getContent());
        $zip = new ZipArchive;
        $this->assertTrue($zip->open($berkas) === true);
        $xml = $zip->getFromName('word/document.xml');
        $zip->close();
        @unlink($berkas);
        $this->assertNotFalse(simplexml_load_string($xml), 'document.xml harus XML valid');
        foreach (['Pokok-Pokok Laporan', 'Bendungan Alfa', 'Percepatan penetapan lokasi oleh Gubernur', 'Lampiran 2. Tol Beta'] as $teks) {
            $this->assertStringContainsString($teks, $xml);
        }

        // Filter global ikut: hanya klaster R.7 → PSN Gama saja, tanpa lampiran kritis.
        $r7 = $this->ref('ref_klaster', 'R.7');
        $this->get("/laporan?klaster={$r7}")->assertOk()->assertSee('Terdapat 1 PSN aktif')->assertDontSee('Lampiran 1.');
    }

    public function test_arsip_dan_akses(): void
    {
        $this->actingAs($this->buatPengguna('Pimpinan'));
        $this->get('/laporan/arsip')->assertOk()->assertSeeInOrder(['2026-11', '2026-10'])->assertSee('laporan/presiden.pdf?periode=2026-10', false);

        $this->actingAs($this->buatPengguna('Operator K/L', '07'));
        $this->get('/laporan')->assertForbidden();
        $this->get('/laporan/presiden.pdf')->assertForbidden();
        $this->get('/laporan/presiden.docx')->assertForbidden();
    }

    public function test_peta_gelembung_svg_aman(): void
    {
        $svg = PetaGelembung::svg([
            ['label' => 'Jawa <Barat>', 'lat' => -6.9, 'lng' => 107.6, 'jumlah' => 9, 'kritis' => 3],
            ['label' => 'Tanpa koordinat', 'lat' => null, 'lng' => null, 'jumlah' => 2, 'kritis' => 0],
        ]);
        $this->assertNotFalse(simplexml_load_string($svg));
        $this->assertStringContainsString('Jawa &lt;Barat&gt; (9)', $svg);
        $this->assertStringNotContainsString('Tanpa koordinat', $svg);
    }
}
