<?php

namespace Tests\Feature;

use App\Models\Kegiatan;
use App\Models\Psn;
use App\Services\SnapshotService;
use App\Support\Dashboard\StatusCriticalPath;
use App\Support\Legacy\LegacyImporter;
use Carbon\CarbonImmutable;
use Database\Seeders\PeranSeeder;
use Database\Seeders\ReferensiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Support\BuatDataPsn;
use Tests\TestCase;

/** Dashboard > Critical Path (notulensi serah terima butir 8): jadwal bulanan SIRENDA, snapshot, API, halaman, detail. */
class CriticalPathDashboardTest extends TestCase
{
    use BuatDataPsn, RefreshDatabase;

    protected Psn $a;

    protected Psn $b;

    protected array $k = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-10 10:00:00');
        $this->seed([ReferensiSeeder::class, PeranSeeder::class]);

        $this->a = $this->buatPsn(['nama' => 'Bendungan Alfa']);
        $this->b = $this->buatPsn(['nama' => 'Pelabuhan Beta'], ['19']);
        // KP/RO kunci (critical path) dengan progres: rencana 70%, realisasi 40% -> Terlambat (deviasi -30 pp).
        $ro = $this->buatKegiatan($this->a, [['periode' => 'BULANAN', 'periode_ke' => 11, 'target_persen' => 70, 'realisasi_persen' => 40, 'dilaporkan_at' => '2026-11-20 08:00:00']],
            ['nama' => 'RO Bendungan', 'is_critical_path' => true]);
        $this->k['ro'] = $ro;
        $cp = fn (Psn $p, string $nama, ?string $mulai, ?string $akhir, array $rencana, array $realisasi) => $this->cp($p, $ro, $nama, $mulai, $akhir, $rencana, $realisasi);
        $this->k['lahan'] = $cp($this->a, 'Pembebasan lahan', '2026-06-01', '2026-12-01', [[2026, range(6, 12)]], [[2026, [6, 7, 8]]]);   // -3 bln
        $this->k['konstruksi'] = $cp($this->a, 'Konstruksi awal', '2026-09-01', '2026-12-01', [[2026, range(9, 12)]], [[2026, [9, 10]]]); // -1 bln
        $this->k['lelang'] = $cp($this->a, 'Lelang', '2026-01-01', '2026-03-01', [[2026, [1, 2, 3]]], [[2026, [1, 2, 3]]]);
        $this->k['uji'] = $cp($this->a, 'Uji coba', '2027-01-01', '2027-03-01', [[2027, [1, 2, 3]]], []);
        $this->k['tanpa'] = $cp($this->a, 'Sertifikasi', null, null, [], []);
        $this->k['dermaga'] = $this->cp($this->b, null, 'Dermaga', '2026-10-01', '2026-11-01', [[2026, [10, 11]]], []);          // akhir lewat

        DB::table('isu')->insert([
            ['psn_id' => $this->a->id, 'kegiatan_id' => $this->k['lahan']->id, 'uraian' => 'Penolakan warga', 'status' => 'TERBUKA', 'tenggat' => '2026-11-15', 'pic_nama' => 'Pemprov'],
            ['psn_id' => $this->a->id, 'kegiatan_id' => $this->k['konstruksi']->id, 'uraian' => 'Sudah selesai', 'status' => 'SELESAI', 'tenggat' => '2026-10-01', 'pic_nama' => null],
            ['psn_id' => $this->b->id, 'kegiatan_id' => $this->k['dermaga']->id, 'uraian' => 'Izin reklamasi', 'status' => 'PROSES', 'tenggat' => '2027-02-01', 'pic_nama' => 'KKP'],
        ]);
        app(SnapshotService::class)->buat('2026-11', terbit: true);
    }

    /** Kegiatan critical path dengan jadwal bulanan; $rencana/$realisasi = [[tahun, [bulan...]], ...]. */
    protected function cp(Psn $p, ?Kegiatan $induk, string $nama, ?string $mulai, ?string $akhir, array $rencana, array $realisasi): Kegiatan
    {
        $k = Kegiatan::withoutGlobalScopes()->create(['psn_id' => $p->id, 'parent_id' => $induk?->id, 'nama' => $nama, 'is_critical_path' => true,
            'jadwal_mulai' => $mulai, 'jadwal_akhir' => $akhir]);
        $bulan = [];
        foreach ([[$rencana, 'is_rencana'], [$realisasi, 'is_realisasi']] as [$daftar, $kolom]) {
            foreach ($daftar as [$th, $bl]) {
                foreach ($bl as $m) {
                    $bulan["{$th}-{$m}"] = ($bulan["{$th}-{$m}"] ?? ['kegiatan_id' => $k->id, 'tahun' => $th, 'bulan' => $m, 'is_rencana' => false, 'is_realisasi' => false]) + [];
                    $bulan["{$th}-{$m}"][$kolom] = true;
                }
            }
        }
        $bulan && DB::table('kegiatan_jadwal')->insert(array_values($bulan));

        return $k;
    }

    public function test_status_jadwal_bulanan(): void
    {
        $s = StatusCriticalPath::dariConfig();
        $nov = CarbonImmutable::parse('2026-11-30');
        $b = fn (array $rencana, array $realisasi) => collect(array_merge(
            array_map(fn ($m) => (object) ['tahun' => 2026, 'bulan' => $m, 'is_rencana' => true, 'is_realisasi' => in_array($m, $realisasi, true)], $rencana),
            array_map(fn ($m) => (object) ['tahun' => 2026, 'bulan' => $m, 'is_rencana' => false, 'is_realisasi' => true], array_diff($realisasi, $rencana)),
        ));

        $this->assertSame('CP_SESUAI', $s->dariJadwal($b([10, 11, 12], [10, 11]), null, null, $nov)['status']);
        $this->assertSame('CP_BERISIKO', $s->dariJadwal($b([10, 11, 12], [10]), null, null, $nov)['status']);
        $this->assertSame(-2, $s->dariJadwal($b([10, 11, 12], []), null, null, $nov)['deviasi_bulan']);
        $this->assertSame('CP_TERLAMBAT', $s->dariJadwal($b([10, 11, 12], []), null, null, $nov)['status']);
        // Bulan akhir lewat & belum lengkap -> Terlambat walau tertinggal 1 bulan.
        $this->assertSame('CP_TERLAMBAT', $s->dariJadwal($b([3, 4, 5], [3, 4]), null, '2026-05-01', $nov)['status']);
        // Realisasi di bulan lain tetap dihitung; realisasi setelah cut-off diabaikan.
        $this->assertSame('CP_SESUAI', $s->dariJadwal($b([10, 11, 12], [9, 11]), null, null, $nov)['status']);
        $this->assertSame('CP_BERISIKO', $s->dariJadwal($b([10, 11, 12], [10, 12]), null, null, $nov)['status']);
        $this->assertSame('CP_SELESAI', $s->dariJadwal($b([1, 2], [1, 2]), null, null, $nov)['status']);
        $this->assertSame('CP_BELUM', $s->dariJadwal($b([12], []), null, null, $nov)['status']);
        // Tanpa tanda rencana: rentang mulai-akhir dianggap terjadwal (Okt-Des, belum ada realisasi -> -2).
        $this->assertSame(['bulan_total' => 3, 'bulan_rencana' => 2, 'bulan_realisasi' => 0, 'deviasi_bulan' => -2, 'status' => 'CP_TERLAMBAT'],
            $s->dariJadwal(collect(), '2026-10-01', '2026-12-01', $nov));
        $this->assertNull($s->dariJadwal(collect(), null, null, $nov));
        // Tanpa jadwal: dari status progres KP/RO.
        $this->assertSame(['CP_SESUAI', 'CP_SELESAI', 'CP_TERLAMBAT', 'CP_TANPA', 'CP_TANPA'], [
            $s->dariProgres('ON_TRACK', 60), $s->dariProgres('BERISIKO', 100), $s->dariProgres('TERLAMBAT', 10), $s->dariProgres('TANPA_DATA', null), $s->dariProgres(null, null)]);
    }

    public function test_snapshot_critical_path(): void
    {
        $s = DB::table('snapshot_critical_path')->get()->keyBy('kegiatan_id');
        $this->assertCount(7, $s);
        $st = fn (string $k) => $s[$this->k[$k]->id]->status;
        $this->assertSame(['CP_TERLAMBAT', 'CP_TERLAMBAT', 'CP_BERISIKO', 'CP_SELESAI', 'CP_BELUM', 'CP_TANPA', 'CP_TERLAMBAT'],
            [$st('ro'), $st('lahan'), $st('konstruksi'), $st('lelang'), $st('uji'), $st('tanpa'), $st('dermaga')]);
        $this->assertSame('PROGRES', $s[$this->k['ro']->id]->sumber);
        $this->assertSame(-30.0, (float) $s[$this->k['ro']->id]->deviasi_pp);
        $this->assertSame([7, 6, 3, -3], [(int) $s[$this->k['lahan']->id]->bulan_total, (int) $s[$this->k['lahan']->id]->bulan_rencana,
            (int) $s[$this->k['lahan']->id]->bulan_realisasi, (int) $s[$this->k['lahan']->id]->deviasi_bulan]);
        $this->assertSame($this->k['ro']->id, (int) $s[$this->k['lahan']->id]->induk_kegiatan_id);
        // Jumlah RO PSN (snapshot_psn) tidak berubah oleh butir critical path tanpa target.
        $this->assertSame(1, (int) DB::table('snapshot_psn')->where('psn_id', $this->a->id)->value('jumlah_ro'));

        // Bangun ulang hanya critical path (cut-off lama) tanpa menyentuh snapshot lain.
        DB::table('snapshot_critical_path')->delete();
        $this->artisan('psn:snapshot-cp', ['cutoff' => '2026-11'])->assertSuccessful();
        $this->assertSame(7, DB::table('snapshot_critical_path')->count());
        $this->artisan('psn:snapshot-cp', ['cutoff' => '1999-01'])->assertFailed();
    }

    /** Tab KP/RO tetap tampil bila baris kegiatan belum memuat kunci critical path (service lama / paket terpasang sebagian). */
    public function test_tab_kpro_tahan_kunci_opsional_hilang(): void
    {
        $psn = new Psn(['nama' => 'Uji']);
        $psn->id = 1;
        $html = view('proyek.tab.kpro', ['psn' => $psn, 'labelStatus' => [], 'data' => [
            ['id' => 1, 'nama' => 'KP lama', 'is_critical_path' => true],
            ['id' => 2, 'nama' => 'KP SIF', 'is_critical_path' => true, 'sumber_cp' => 'SIF', 'cp_status' => 'CP_X', 'jadwal' => [['tahun' => 2026, 'bulan' => 1, 'rencana' => true, 'realisasi' => false]],
                'turunan' => [['id' => 3, 'nama' => 'CP turunan', 'is_critical_path' => true]]],
        ]])->render();
        $this->assertStringContainsString('KP lama', $html);
        $this->assertStringContainsString('CP turunan', $html);
        $this->assertStringContainsString('Sumber: SIF', $html);
        $this->assertStringContainsString('CP: CP_X', $html);
    }

    public function test_api_halaman_cakupan_dan_detail(): void
    {
        $this->actingAs($this->buatPengguna('Pimpinan'));
        $this->get('/dashboard/critical-path')->assertOk()->assertSee('Critical Path Perlu Penanganan')->assertSee('Isu Penghambat Critical Path');
        $d = $this->getJson('/api/v1/dashboard/critical-path')->assertOk()->json('data');

        $this->assertTrue($d['dibangun']);
        $this->assertSame([7, 2, 2, 5], [$d['kartu']['total'], $d['kartu']['psn'], $d['kartu']['psn_terlambat'], $d['kartu']['jadwal']]);
        $this->assertSame(['CP_TERLAMBAT' => 3, 'CP_BERISIKO' => 1, 'CP_SESUAI' => 0, 'CP_SELESAI' => 1, 'CP_BELUM' => 1, 'CP_TANPA' => 1],
            collect($d['kartu']['status'])->pluck('jumlah', 'kode')->all());
        $this->assertSame(['Pembebasan lahan', 'Dermaga', 'RO Bendungan', 'Konstruksi awal'], collect($d['daftar'])->pluck('kegiatan')->all());
        $this->assertSame('RO Bendungan', $d['daftar'][0]['induk']);
        $this->assertSame([1, 1, 0, 0], collect($d['daftar'])->pluck('isu')->all());
        $this->assertSame(['Bendungan Alfa', 'Pelabuhan Beta'], collect($d['psn'])->pluck('nama')->all());
        $this->assertSame([2, 1], [$d['psn'][0]['terlambat'], $d['psn'][0]['berisiko']]);
        // Isu: yang selesai tidak tampil; lewat tenggat dulu.
        $this->assertSame(['Penolakan warga', 'Izin reklamasi'], collect($d['isu'])->pluck('uraian')->all());
        $this->assertSame([true, false], collect($d['isu'])->pluck('lewat')->all());

        // Detail PSN tab KP/RO: status CP & jadwal bulanan.
        $this->get('/proyek/'.$this->a->id.'?tab=kpro')->assertOk()->assertSee('CP: Terlambat (-3 bln)')->assertSee('Jadwal 2026-06 s.d. 2026-12')->assertSee('✓06/26');

        // Operator K/L unit 19 hanya melihat PSN unitnya.
        $this->actingAs($this->buatPengguna('Operator K/L', '19'));
        $d = $this->getJson('/api/v1/dashboard/critical-path')->assertOk()->json('data');
        $this->assertSame(['Dermaga'], collect($d['daftar'])->pluck('kegiatan')->all());
        $this->assertSame(1, $d['kartu']['total']);
    }

    public function test_etl_jadwal_bulanan_cp(): void
    {
        $etl = (new \ReflectionClass(LegacyImporter::class))->newInstanceWithoutConstructor();
        $panggil = fn (string $m, ...$a) => (fn () => $this->{$m}(...$a))->call($etl);
        (fn () => $this->userId = [])->call($etl);

        $r = (object) ['id' => 9, 'tahun' => 2026, 'bulan_mulai' => '2026-03', 'bulan_akhir' => '5', 'created_at' => null, 'updated_at' => null,
            'target_3' => 1, 'target_4' => '1', 'target_5' => 1, 'realisasi_3' => 1, 'realisasi_4' => 0];
        $this->assertSame(['2026-03-01', '2026-05-01'], $panggil('batasJadwalCp', $r));
        $this->assertSame([null, null], $panggil('batasJadwalCp', (object) ['id' => 10, 'tahun' => null, 'bulan_mulai' => '', 'bulan_akhir' => '0']));

        $panggil('bulanJadwalCp', $this->k['tanpa']->id, $r);
        $this->assertSame([[3, 1, 1], [4, 1, 0], [5, 1, 0]], DB::table('kegiatan_jadwal')->where('kegiatan_id', $this->k['tanpa']->id)->orderBy('bulan')
            ->get()->map(fn ($j) => [(int) $j->bulan, (int) $j->is_rencana, (int) $j->is_realisasi])->all());
    }
}
