<?php

namespace Tests\Feature;

use App\Models\PeriodeCutoff;
use App\Support\Dokumen\GrafikGaris;
use Database\Seeders\PeranSeeder;
use Database\Seeders\ReferensiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Support\BuatDataPsn;
use Tests\TestCase;
use ZipArchive;

/** Menu Laporan > Laporan Semester PSN (web, PDF, Word, lampiran Excel) dari snapshot cut-off. */
class LaporanSemesterTest extends TestCase
{
    use BuatDataPsn, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['psn_dashboard.investasi.k2_sumber' => 'nilai_investasi']);
        $this->seed([ReferensiSeeder::class, PeranSeeder::class]);
        $unit = (int) DB::table('ref_unit_kerja')->where('jenis', 'KL')->orderBy('id')->value('id');
        $selesai = $this->ref('ref_status_psn', '1');

        $a = $this->buatPsn(['nama' => 'Bendungan Alfa', 'kode_psn' => 'R.6-2026.1-01']);
        $b = $this->buatPsn(['nama' => 'Tol Beta', 'kode_psn' => 'R.6-2026.1-02']);
        $c = $this->buatPsn(['nama' => 'Pelabuhan Gama', 'kode_psn' => 'R.6-2026.1-03']);
        $d = $this->buatPsn(['nama' => 'Kawasan Delta', 'kode_psn' => 'R.6-2026.1-04']);
        $e = $this->buatPsn(['nama' => 'Irigasi Epsilon', 'kode_psn' => 'R.6-2026.1-05']);

        $isu = fn ($psn, $uraian, $status, $dibuat, $tglSelesai = null, $hapus = null) => DB::table('isu')->insert([
            'psn_id' => $psn->id, 'uraian' => $uraian, 'status' => $status, 'tanggal_selesai' => $tglSelesai, 'created_at' => $dibuat, 'deleted_at' => $hapus,
        ]);
        $isu($a, 'Pembebasan lahan tertunda', 'TERBUKA', '2026-08-10');           // baru semester II, masih terbuka
        $isu($a, 'Izin lingkungan belum terbit', 'SELESAI', '2026-03-01', '2026-09-15'); // selesai pada semester II
        $isu($b, 'Kepastian pendanaan investor', 'PROSES', '2026-03-01');        // terbuka sejak semester I
        $isu($b, 'Isu lama selesai', 'SELESAI', '2026-02-01', '2026-04-01');     // di luar semester II
        $isu($b, 'Isu terhapus', 'TERBUKA', '2026-08-01', null, '2026-08-02');

        $s1 = PeriodeCutoff::create(['kode' => '2026-06', 'tanggal_cutoff' => '2026-06-30', 'status' => 'TERBIT', 'diterbitkan_at' => now()->subMonths(5)]);
        $agu = PeriodeCutoff::create(['kode' => '2026-08', 'tanggal_cutoff' => '2026-08-31', 'status' => 'TERBIT', 'diterbitkan_at' => now()->subMonths(3)]);
        $nov = PeriodeCutoff::create(['kode' => '2026-11', 'tanggal_cutoff' => '2026-11-30', 'status' => 'TERBIT', 'diterbitkan_at' => now()]);
        $snap = fn ($cut, $psn, array $x) => DB::table('snapshot_psn')->insert($x + [
            'periode_cutoff_id' => $cut->id, 'psn_id' => $psn->id, 'klaster_id' => $psn->klaster_id, 'status_psn_id' => $psn->status_psn_id, 'is_aktif' => true,
            'unit_kerja_id' => json_encode([$unit]), 'provinsi_kode' => json_encode(['32']), 'sumber_dana_id' => json_encode([]), 'status_progres' => 'TANPA_DATA',
            'nilai_investasi_rp' => 1e12,
        ]);
        // Akhir semester I: A on track, B terlambat, C berjalan, D tanpa data; E belum aktif.
        $snap($s1, $a, ['progres_rencana_persen' => 30, 'progres_realisasi_persen' => 30, 'deviasi_pp' => 0, 'status_progres' => 'ON_TRACK']);
        $snap($s1, $b, ['progres_rencana_persen' => 50, 'progres_realisasi_persen' => 20, 'deviasi_pp' => -30, 'status_progres' => 'TERLAMBAT', 'is_kritis' => true]);
        $snap($s1, $c, ['progres_rencana_persen' => 90, 'progres_realisasi_persen' => 90, 'deviasi_pp' => 0, 'status_progres' => 'ON_TRACK']);
        $snap($s1, $d, []);
        foreach ([$a, $b, $c, $d, $e] as $p) {
            $snap($agu, $p, ['progres_rencana_persen' => 50, 'progres_realisasi_persen' => 45, 'deviasi_pp' => -5, 'status_progres' => 'ON_TRACK']);
        }
        // Akhir semester II (cut-off November): A memburuk, B membaik, C selesai, D mulai berdata, E baru.
        $snap($nov, $a, ['progres_rencana_persen' => 70, 'progres_realisasi_persen' => 40, 'deviasi_pp' => -30, 'status_progres' => 'TERLAMBAT', 'is_kritis' => true]);
        $snap($nov, $b, ['progres_rencana_persen' => 70, 'progres_realisasi_persen' => 68, 'deviasi_pp' => -2, 'status_progres' => 'ON_TRACK', 'pagu_rp' => 2e12, 'realisasi_anggaran_rp' => 1e12]);
        $snap($nov, $c, ['progres_rencana_persen' => 100, 'progres_realisasi_persen' => 100, 'deviasi_pp' => 0, 'status_progres' => 'ON_TRACK', 'status_psn_id' => $selesai]);
        $snap($nov, $d, ['progres_rencana_persen' => 40, 'progres_realisasi_persen' => 40, 'deviasi_pp' => 0, 'status_progres' => 'ON_TRACK']);
        $snap($nov, $e, ['progres_rencana_persen' => 10, 'progres_realisasi_persen' => 10, 'deviasi_pp' => 0, 'status_progres' => 'ON_TRACK']);
    }

    public function test_halaman_laporan_semester_dan_unduhan(): void
    {
        $this->actingAs($this->buatPengguna('Pimpinan'));
        $this->get('/laporan/semester')->assertOk()
            ->assertSee('Semester II 2026')
            ->assertSee('Cut-off 30 November 2026')->assertSee('semester berjalan, angka sementara')
            ->assertSee('Cut-off 30 Juni 2026 (akhir semester sebelumnya)', false)
            ->assertSeeInOrder(['Pokok-Pokok Laporan', 'Kinerja Utama Semester', 'Perkembangan Bulanan', 'Perubahan Status PSN', 'Kinerja per Klaster', 'Isu dan Hambatan', 'Profil Risiko PSN'])
            ->assertSee('terdapat 5 PSN aktif')
            ->assertSee('1 PSN membaik status progresnya, 1 PSN memburuk, dan 1 PSN tetap')
            ->assertSee('1 PSN baru masuk dan 1 PSN keluar dari kategori kritis')
            ->assertSeeInOrder(['PSN dengan status memburuk', 'Bendungan Alfa', 'PSN dengan status membaik', 'Tol Beta', '+48,0 pp', 'PSN yang selesai pada semester ini', 'Pelabuhan Gama'])
            // Isu: 1 baru (Agustus), 1 selesai (September), 2 terbuka; isu terhapus & selesai di semester I tidak dihitung.
            ->assertSee('tercatat 1 isu baru dan 1 isu diselesaikan')
            ->assertSee('Tingkat penyelesaian isu: 33,3%')
            ->assertSeeInOrder(['Agt 2026', 'Nov 2026'])
            ->assertSee('data:image/svg+xml;base64,', false)
            ->assertSee('Unduh PDF')->assertSee('Unduh Word')->assertSee('Lampiran Excel');

        // Semester I: cut-off akhir Juni, belum ada pembanding.
        $this->get('/laporan/semester?smt=2026-1')->assertOk()->assertSee('Semester I 2026')->assertSee('Belum ada cut-off sebelum semester ini')
            ->assertDontSee('semester berjalan, angka sementara');
        // Semester tanpa cut-off terbit.
        $this->get('/laporan/semester?smt=2025-2')->assertOk()->assertSee('Belum ada cut-off terbit pada semester ini');
        $this->get('/laporan/semester.pdf?smt=2025-2')->assertNotFound();
        $this->get('/laporan/semester?smt=2026-3')->assertSessionHasErrors('smt');

        $pdf = $this->get('/laporan/semester.pdf?smt=2026-2')->assertOk();
        $this->assertStringContainsString('laporan-semester-psn_2026-s2.pdf', $pdf->headers->get('Content-Disposition'));

        $docx = $this->get('/laporan/semester.docx?smt=2026-2')->assertOk()
            ->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document');
        $xml = $this->isiZip($docx->getContent(), 'word/document.xml');
        $this->assertNotFalse(simplexml_load_string($xml), 'document.xml harus XML valid');
        foreach (['Pokok-Pokok Laporan', 'Kinerja Utama Semester', 'Bendungan Alfa', 'Pelabuhan Gama', 'Profil Risiko PSN'] as $teks) {
            $this->assertStringContainsString($teks, $xml);
        }

        $xlsx = $this->get('/laporan/semester.xlsx?smt=2026-2')->assertOk();
        $this->assertStringContainsString('laporan-semester-psn_2026-s2.xlsx', $xlsx->headers->get('Content-Disposition'));
        $lembar = $this->isiZip(file_get_contents($xlsx->baseResponse->getFile()->getPathname()), 'xl/sharedStrings.xml');
        foreach (['Irigasi Epsilon', 'Memburuk', 'Membaik', 'Baru aktif', 'Status progres awal (2026-06)'] as $teks) {
            $this->assertStringContainsString($teks, $lembar);
        }

        // Filter global ikut: hanya PSN Alfa.
        $alfa = DB::table('psn')->where('nama', 'Bendungan Alfa')->value('id');
        $this->get("/laporan/semester?psn={$alfa}")->assertOk()->assertSee('terdapat 1 PSN aktif')->assertDontSee('Tol Beta');
    }

    public function test_tab_dan_akses(): void
    {
        $this->actingAs($this->buatPengguna('Pimpinan'));
        $this->get('/laporan')->assertOk()->assertSee('Laporan Semester')->assertSee(route('laporan.semester', [], false), false);

        $this->actingAs($this->buatPengguna('Operator K/L', '07'));
        foreach (['/laporan/semester', '/laporan/semester.pdf', '/laporan/semester.docx', '/laporan/semester.xlsx'] as $url) {
            $this->get($url)->assertForbidden();
        }
    }

    public function test_grafik_garis_svg_aman(): void
    {
        $svg = GrafikGaris::svg(['Jul <26>', 'Agu'], [['nama' => 'Rencana', 'nilai' => [10, null]], ['nama' => 'Realisasi', 'nilai' => [5, 8]]]);
        $this->assertNotFalse(simplexml_load_string($svg));
        $this->assertStringContainsString('Jul &lt;26&gt;', $svg);
    }

    private function isiZip(string $isi, string $nama): string
    {
        $berkas = tempnam(sys_get_temp_dir(), 'uji');
        file_put_contents($berkas, $isi);
        $zip = new ZipArchive;
        $this->assertTrue($zip->open($berkas) === true);
        $x = (string) $zip->getFromName($nama);
        $zip->close();
        @unlink($berkas);

        return $x;
    }
}
