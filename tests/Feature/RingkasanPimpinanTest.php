<?php

namespace Tests\Feature;

use App\Models\PeriodeCutoff;
use App\Models\Psn;
use App\Services\LaporanPresidenService;
use App\Services\SnapshotService;
use App\Support\Dashboard\FilterGlobal;
use Database\Seeders\PeranSeeder;
use Database\Seeders\ReferensiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Tests\Support\BuatDataPsn;
use Tests\TestCase;

/** Dashboard > Ringkasan Pimpinan (notulensi serah terima butir 15): angka identik dengan layanan sumber, config, cakupan. */
class RingkasanPimpinanTest extends TestCase
{
    use BuatDataPsn, RefreshDatabase;

    protected Psn $a;

    protected Psn $b;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-10 10:00:00');
        $this->seed([ReferensiSeeder::class, PeranSeeder::class]);

        $this->a = $this->buatPsn(['nama' => 'Bendungan Alfa', 'nilai_investasi_rp' => 5e12]);
        $this->b = $this->buatPsn(['nama' => 'Pelabuhan Beta', 'nilai_investasi_rp' => 2e12], ['19']);
        // Alfa: RO critical path terlambat (deviasi -30 pp). Beta: progres 95% (siap diresmikan).
        $this->buatKegiatan($this->a, [['periode' => 'BULANAN', 'periode_ke' => 11, 'target_persen' => 70, 'realisasi_persen' => 40, 'dilaporkan_at' => '2026-11-20 08:00:00']],
            ['nama' => 'RO Bendungan', 'is_critical_path' => true]);
        $this->buatKegiatan($this->b, [['periode' => 'BULANAN', 'periode_ke' => 11, 'target_persen' => 96, 'realisasi_persen' => 95, 'dilaporkan_at' => '2026-11-20 08:00:00']],
            ['nama' => 'RO Dermaga']);

        DB::table('isu')->insert([
            ['psn_id' => $this->a->id, 'uraian' => 'Penolakan warga', 'kebutuhan_dukungan' => 'Fasilitasi Kemendagri', 'status' => 'TERBUKA', 'tenggat' => '2026-11-15'],
            ['psn_id' => $this->b->id, 'uraian' => 'Izin reklamasi', 'kebutuhan_dukungan' => '-', 'status' => 'PROSES', 'tenggat' => '2027-02-01'],
        ]);
        app(SnapshotService::class)->buat('2026-11', terbit: true);
    }

    public function test_halaman_dan_api_identik_dengan_laporan_presiden(): void
    {
        $this->actingAs($this->buatPengguna('Pimpinan'));
        $this->get('/dashboard/pimpinan')->assertOk()->assertSee('Ringkasan Pimpinan')->assertSee('Isu yang Membutuhkan Keputusan Pimpinan')
            ->assertSee('PSN Perlu Perhatian Pimpinan')->assertSee('PSN Selesai / Siap Diresmikan');
        $d = $this->getJson('/api/v1/dashboard/pimpinan')->assertOk()->json('data');

        // Kartu sesuai urutan config.
        $this->assertSame(config('psn_dashboard.ringkasan_pimpinan.kartu'), collect($d['kartu'])->pluck('kode')->all());
        $kartu = collect($d['kartu'])->keyBy('kode');
        $this->assertSame([2, 1, 1], [$kartu['PSN']['nilai'], $kartu['CP']['nilai'], $kartu['KEPUTUSAN']['nilai']]);

        // Angka sama dengan Laporan Presiden (satu sumber).
        $lp = app(LaporanPresidenService::class)->susun(PeriodeCutoff::where('kode', '2026-11')->first(), FilterGlobal::fromRequest(new Request));
        $this->assertEquals($lp['angka']['kritis']['nilai'], $kartu['KRITIS']['nilai']);
        $this->assertSame($lp['pokok'][0], $d['pesan'][0]);
        $this->assertStringContainsString('Critical path: 1 dari 1 butir terlambat', implode(' ', $d['pesan']));

        // Keputusan: hanya isu dengan kebutuhan dukungan nyata ("-" diabaikan).
        $this->assertSame(['Penolakan warga'], collect($d['keputusan']['daftar'])->pluck('uraian')->all());
        // Perhatian: Alfa (Merah EWS + CP terlambat) di atas.
        $this->assertSame('Bendungan Alfa', $d['perhatian']['daftar'][0]['nama']);
        $this->assertSame(1, $d['perhatian']['daftar'][0]['cp_terlambat']);
        // Siap diresmikan: Beta progres 95%.
        $this->assertSame(['Pelabuhan Beta'], collect($d['peresmian']['daftar'])->pluck('nama')->all());
    }

    public function test_config_kartu_dan_panel(): void
    {
        config(['psn_dashboard.ringkasan_pimpinan.kartu' => ['CP', 'PSN', 'TIDAK_ADA'], 'psn_dashboard.ringkasan_pimpinan.panel.PIM_RESMI' => false,
            'psn_dashboard.ringkasan_pimpinan.pesan_maks' => 2]);
        $this->actingAs($this->buatPengguna('Pimpinan'));
        $d = $this->getJson('/api/v1/dashboard/pimpinan')->assertOk()->json('data');
        $this->assertSame(['CP', 'PSN'], collect($d['kartu'])->pluck('kode')->all());
        $this->assertCount(2, $d['pesan']);
        $this->get('/dashboard/pimpinan')->assertOk()->assertDontSee('PSN Selesai / Siap Diresmikan')->assertSee('layar:col-[span_12/span_12]', false);
    }

    public function test_cakupan_unit(): void
    {
        $this->actingAs($this->buatPengguna('Operator K/L', '19'));
        $d = $this->getJson('/api/v1/dashboard/pimpinan')->assertOk()->json('data');
        $this->assertSame(1, collect($d['kartu'])->firstWhere('kode', 'PSN')['nilai']);
        $this->assertSame([], $d['keputusan']['daftar']);
        $this->assertSame(['Pelabuhan Beta'], collect($d['perhatian']['daftar'])->pluck('nama')->merge(collect($d['peresmian']['daftar'])->pluck('nama'))->unique()->values()->all());
    }
}
