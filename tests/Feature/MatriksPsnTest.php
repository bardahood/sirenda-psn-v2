<?php

namespace Tests\Feature;

use App\Models\PeriodeCutoff;
use Database\Seeders\PeranSeeder;
use Database\Seeders\ReferensiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Support\BuatDataPsn;
use Tests\TestCase;
use ZipArchive;

/** Portofolio > Matriks Daftar PSN: kolom waktu, biaya, manfaat, isu, tindak lanjut, keberlanjutan (+ ekspor). */
class MatriksPsnTest extends TestCase
{
    use BuatDataPsn, RefreshDatabase;

    protected array $psn = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-10 10:00:00');
        $this->seed([ReferensiSeeder::class, PeranSeeder::class]);
        $unit = (int) DB::table('ref_unit_kerja')->where('jenis', 'KL')->orderBy('id')->value('id');

        $a = $this->buatPsn(['nama' => 'Bendungan Alfa', 'kode_psn' => 'R.6-01', 'tahun_selesai' => 2027]);
        $b = $this->buatPsn(['nama' => 'Tol Beta', 'kode_psn' => 'R.6-02', 'tahun_selesai' => 2025]);
        $c = $this->buatPsn(['nama' => 'Pelabuhan Gama', 'kode_psn' => 'R.6-03', 'tahun_selesai' => 2026, 'status_psn_id' => $this->ref('ref_status_psn', '1')]);
        $this->psn = compact('a', 'b', 'c');

        // Isu: A punya 2 terbuka (1 lewat tenggat, 1 sudah ditindaklanjuti) + 1 selesai; B semua selesai; C tanpa isu.
        DB::table('isu')->insert([
            ['psn_id' => $a->id, 'uraian' => 'Lahan', 'status' => 'TERBUKA', 'tenggat' => '2026-11-01', 'tindak_lanjut' => null],
            ['psn_id' => $a->id, 'uraian' => 'Izin', 'status' => 'TERBUKA', 'tenggat' => null, 'tindak_lanjut' => 'Rapat koordinasi 5 Des'],
            ['psn_id' => $a->id, 'uraian' => 'Lama', 'status' => 'SELESAI', 'tenggat' => null, 'tindak_lanjut' => null],
            ['psn_id' => $b->id, 'uraian' => 'Beres', 'status' => 'SELESAI', 'tenggat' => null, 'tindak_lanjut' => null],
        ]);
        // Manfaat A tahun 2026: indikator 1 capaian 50%, indikator 2 capaian 150% (dibatasi 100%) → rata-rata 75%.
        $t = DB::table('trisula')->insertGetId(['psn_id' => $a->id, 'indikator' => 'Tenaga kerja']);
        DB::table('trisula_target')->insert(['trisula_id' => $t, 'tahun' => 2026, 'periode' => 'TAHUNAN', 'target' => 100, 'realisasi' => 50]);
        $m = DB::table('penerima_manfaat')->insertGetId(['psn_id' => $a->id, 'uraian' => 'Petani']);
        DB::table('penerima_manfaat_target')->insert(['penerima_manfaat_id' => $m, 'tahun' => 2026, 'target' => 200, 'realisasi' => 300]);
        // Evaluasi status: A dipertahankan (proyeksi selesai 2028 > target 2027), B dikeluarkan.
        DB::table('evaluasi_psn')->insert([
            ['psn_id' => $a->id, 'tahun_rkp' => 2026, 'status_akhir' => 'PROSES_PENGECEKAN', 'd3_tahun_selesai' => null],
            ['psn_id' => $a->id, 'tahun_rkp' => 2027, 'status_akhir' => 'DIPERTAHANKAN', 'd3_tahun_selesai' => 2028],
            ['psn_id' => $b->id, 'tahun_rkp' => 2027, 'status_akhir' => 'DIKELUARKAN', 'd3_tahun_selesai' => null],
        ]);

        $cut = PeriodeCutoff::create(['kode' => '2026-11', 'tanggal_cutoff' => '2026-11-30', 'status' => 'TERBIT', 'diterbitkan_at' => now()]);
        foreach ([[$a, 4e12, 1e12], [$b, null, null], [$c, 2e12, 2e12]] as [$p, $pagu, $real]) {
            DB::table('snapshot_psn')->insert([
                'periode_cutoff_id' => $cut->id, 'psn_id' => $p->id, 'klaster_id' => $p->klaster_id, 'status_psn_id' => $p->status_psn_id, 'is_aktif' => true,
                'unit_kerja_id' => json_encode([$unit]), 'provinsi_kode' => json_encode(['32']), 'sumber_dana_id' => json_encode([]),
                'status_progres' => 'ON_TRACK', 'progres_rencana_persen' => 50, 'progres_realisasi_persen' => 50, 'deviasi_pp' => 0,
                'pagu_rp' => $pagu, 'realisasi_anggaran_rp' => $real, 'nilai_investasi_rp' => 1e12,
            ]);
        }
        $this->actingAs($this->buatPengguna('Pimpinan'));
    }

    public function test_kolom_matriks_pada_api_portofolio(): void
    {
        $data = collect($this->getJson('/api/v1/proyek?urut=kode')->assertOk()->json('data'))->keyBy('nama');

        $a = $data['Bendungan Alfa']['matriks'];
        $this->assertSame(['target' => 2027, 'proyeksi' => 2028, 'kode' => 'MUNDUR'], array_intersect_key($a['waktu'], array_flip(['target', 'proyeksi', 'kode'])));
        $this->assertEquals(['target_miliar' => 4000, 'realisasi_miliar' => 1000, 'serapan_persen' => 25], $a['biaya']);
        $this->assertSame(2, $a['manfaat']['indikator']);
        $this->assertEquals(75, $a['manfaat']['capaian_persen']);
        $this->assertSame('BERISIKO', $a['manfaat']['nada']);
        $this->assertSame(['LEWAT_TENGGAT', 2, 3], [$a['isu']['kode'], $a['isu']['terbuka'], $a['isu']['total']]);
        $this->assertSame(['SEBAGIAN', 'Sebagian (1/2)'], [$a['tindak_lanjut']['kode'], $a['tindak_lanjut']['label']]);
        $this->assertSame(['DIPERTAHANKAN', 'Dipertahankan (RKP 2027)', 'ON_TRACK'], [$a['keberlanjutan']['kode'], $a['keberlanjutan']['label'], $a['keberlanjutan']['nada']]);

        $b = $data['Tol Beta']['matriks'];
        $this->assertSame('LEWAT_TARGET', $b['waktu']['kode']);
        $this->assertNull($b['biaya']['serapan_persen']);
        $this->assertSame('TANPA_DATA', $b['manfaat']['nada']);
        $this->assertSame(['SELESAI', 'TIDAK_PERLU', 'DIKELUARKAN'], [$b['isu']['kode'], $b['tindak_lanjut']['kode'], $b['keberlanjutan']['kode']]);

        $c = $data['Pelabuhan Gama']['matriks'];
        $this->assertSame(['SELESAI', 'TIDAK_ADA', 'BELUM_DIEVALUASI'], [$c['waktu']['kode'], $c['isu']['kode'], $c['keberlanjutan']['kode']]);
    }

    public function test_ekspor_csv_dan_excel_memuat_kolom_matriks(): void
    {
        $csv = $this->get('/api/v1/proyek?format=csv&urut=kode')->assertOk()->streamedContent();
        $baris = array_map(fn ($l) => str_getcsv($l, ';'), array_filter(explode("\n", trim(substr($csv, 3)))));
        $kepala = array_flip($baris[0]);
        foreach (['Target tahun selesai', 'Proyeksi tahun selesai', 'Status waktu', 'Realisasi anggaran (Rp miliar)', 'Capaian manfaat (%)', 'Status isu', 'Status tindak lanjut', 'Status keberlanjutan'] as $k) {
            $this->assertArrayHasKey($k, $kepala, $k);
        }
        $alfa = $baris[1];
        $this->assertSame('Bendungan Alfa', $alfa[$kepala['Nama PSN']]);
        $this->assertSame('Proyeksi mundur', $alfa[$kepala['Status waktu']]);
        $this->assertSame('2 terbuka, 1 lewat tenggat', $alfa[$kepala['Status isu']]);
        $this->assertSame('Dipertahankan (RKP 2027)', $alfa[$kepala['Status keberlanjutan']]);
        $this->assertCount(4, $baris);

        $xlsx = $this->get('/api/v1/proyek?format=xlsx')->assertOk();
        $berkas = tempnam(sys_get_temp_dir(), 'uji');
        copy($xlsx->baseResponse->getFile()->getPathname(), $berkas);
        $zip = new ZipArchive;
        $this->assertTrue($zip->open($berkas) === true);
        $teks = (string) $zip->getFromName('xl/sharedStrings.xml');
        $zip->close();
        @unlink($berkas);
        foreach (['Status tindak lanjut', 'Sebagian (1/2)', 'Melewati target', 'Belum dievaluasi'] as $k) {
            $this->assertStringContainsString($k, $teks);
        }
    }

    public function test_halaman_portofolio_punya_tampilan_matriks(): void
    {
        $this->get('/proyek?tampil=matriks')->assertOk()->assertSee('Matriks Daftar PSN')
            ->assertSee('Waktu (target · proyeksi Evaluasi)')->assertSee('Tindak lanjut')->assertSee('Keberlanjutan')->assertSee('Peringatan (EWS)');
    }
}
