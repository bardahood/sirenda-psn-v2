<?php

namespace Tests\Feature;

use App\Models\PeriodeCutoff;
use App\Services\EwsService;
use Database\Seeders\PeranSeeder;
use Database\Seeders\ReferensiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Support\BuatDataPsn;
use Tests\TestCase;

/** Peringatan Dini (EWS 4 level) & KPI Waktu: aturan, perkiraan selesai, milestone, dashboard, detail proyek, matriks. */
class EwsKpiWaktuTest extends TestCase
{
    use BuatDataPsn, RefreshDatabase;

    protected array $psn = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-10 10:00:00');
        $this->seed([ReferensiSeeder::class, PeranSeeder::class]);

        // A terlambat (Merah); B berisiko deviasi -12 + risiko Tinggi (2× Oranye); C on track, 1 milestone & 1 isu lewat (Kuning);
        // D proyeksi Evaluasi mundur 12 bulan (Merah); E melewati target 2025 (Merah); F hijau.
        $def = [
            'a' => ['Alfa', 2030, 'TERLAMBAT', -25, 'Sedang'], 'b' => ['Beta', 2030, 'BERISIKO', -12, 'Tinggi'],
            'c' => ['Gama', 2030, 'ON_TRACK', 0, 'Rendah'], 'd' => ['Delta', 2027, 'ON_TRACK', 0, 'Rendah'],
            'e' => ['Epsilon', 2025, 'ON_TRACK', 0, 'Rendah'], 'f' => ['Zeta', 2030, 'ON_TRACK', 0, 'Rendah'],
        ];
        $lalu = PeriodeCutoff::create(['kode' => '2026-05', 'tanggal_cutoff' => '2026-05-31', 'status' => 'TERBIT', 'diterbitkan_at' => now()]);
        $kini = PeriodeCutoff::create(['kode' => '2026-11', 'tanggal_cutoff' => '2026-11-30', 'status' => 'TERBIT', 'diterbitkan_at' => now()]);
        foreach ($def as $k => [$nama, $tahun, $status, $dev, $risiko]) {
            $p = $this->buatPsn(['nama' => $nama, 'tahun_selesai' => $tahun]);
            $this->psn[$k] = $p;
            foreach ([[$lalu, 40], [$kini, 50]] as [$cut, $real]) {
                DB::table('snapshot_psn')->insert([
                    'periode_cutoff_id' => $cut->id, 'psn_id' => $p->id, 'klaster_id' => $p->klaster_id, 'status_psn_id' => $p->status_psn_id, 'is_aktif' => true,
                    'unit_kerja_id' => json_encode([$this->ref('ref_unit_kerja', '07')]), 'provinsi_kode' => json_encode(['32']), 'sumber_dana_id' => json_encode([]),
                    'tahun_selesai' => $tahun, 'status_progres' => $status, 'progres_rencana_persen' => $real - $dev, 'progres_realisasi_persen' => $k === 'f' ? null : $real,
                    'deviasi_pp' => $dev, 'risiko_level_maks' => $risiko, 'nilai_investasi_rp' => 1e12,
                ]);
            }
        }
        // C: milestone 2 selesai, 1 proses lewat tanggal (terlambat), 1 N/A; 1 isu lewat tenggat.
        $ev = DB::table('evaluasi_psn')->insertGetId(['psn_id' => $this->psn['c']->id, 'tahun_rkp' => 2027, 'status_akhir' => 'PROSES_PENGECEKAN']);
        DB::table('evaluasi_psn_milestone')->insert([
            ['evaluasi_psn_id' => $ev, 'kode' => 'FS', 'status' => 'SELESAI', 'tanggal' => '2025-01-10', 'urutan' => 1],
            ['evaluasi_psn_id' => $ev, 'kode' => 'DED', 'status' => 'SELESAI', 'tanggal' => '2025-06-10', 'urutan' => 2],
            ['evaluasi_psn_id' => $ev, 'kode' => 'KONTRAK', 'status' => 'PROSES', 'tanggal' => '2026-10-01', 'urutan' => 3],
            ['evaluasi_psn_id' => $ev, 'kode' => 'PENLOK', 'status' => 'NA', 'tanggal' => null, 'urutan' => 4],
        ]);
        DB::table('isu')->insert(['psn_id' => $this->psn['c']->id, 'uraian' => 'Izin', 'status' => 'TERBUKA', 'tenggat' => '2026-11-01']);
        // D: Evaluasi D3 memproyeksikan selesai 2028 (target 2027).
        DB::table('evaluasi_psn')->insert(['psn_id' => $this->psn['d']->id, 'tahun_rkp' => 2027, 'status_akhir' => 'DIPERTAHANKAN', 'd3_tahun_selesai' => 2028]);
    }

    public function test_level_ews_kpi_waktu_dan_milestone(): void
    {
        $this->actingAs($this->buatPengguna('Pimpinan'));
        $this->get('/dashboard/peringatan')->assertOk()->assertSee('Peringatan Dini');
        $d = $this->getJson('/api/v1/dashboard/ews')->assertOk()->json('data');

        $this->assertSame(6, $d['aktif']);
        $this->assertSame(['HIJAU' => 1, 'KUNING' => 1, 'ORANYE' => 1, 'MERAH' => 3], collect($d['level'])->pluck('jumlah', 'kode')->all());

        $daftar = collect($d['daftar'])->keyBy('nama');
        $this->assertSame(['Alfa', 'Delta', 'Epsilon', 'Beta'], collect($d['daftar'])->pluck('nama')->all());
        $this->assertSame(['ORANYE', 'ORANYE'], collect($daftar['Beta']['alasan'])->pluck('level')->all());
        $this->assertSame('WAKTU', $daftar['Epsilon']['alasan'][0]['kode']);

        $pemicu = collect($d['pemicu'])->keyBy('kode');
        $this->assertSame([1, 1, 1], [$pemicu['MILESTONE']['KUNING'], $pemicu['ISU']['KUNING'], $pemicu['RISIKO']['ORANYE']]);
        $this->assertSame(2, $pemicu['WAKTU']['MERAH']);

        // KPI waktu: D mundur 12 bulan (Evaluasi), E melewati target, F tanpa realisasi → tidak dapat diproyeksikan.
        $w = collect($d['waktu']['status'])->pluck('jumlah', 'kode');
        $this->assertSame([3, 1, 1, 1], [$w['SESUAI'], $w['MUNDUR'], $w['LEWAT_TARGET'], $w['TANPA_PROYEKSI']]);
        $this->assertSame(['EVALUASI' => 1, 'PROYEKSI' => 4], $d['waktu']['sumber']);
        $mundur = collect($d['mundur'])->keyBy('nama');
        $this->assertSame(['2028-12', 'EVALUASI', 12], [$mundur['Delta']['perkiraan'], $mundur['Delta']['perkiraan_sumber'], $mundur['Delta']['deviasi_bulan']]);
        $this->assertSame('LEWAT_TARGET', $mundur['Epsilon']['kode']);

        // Milestone C: 2 dari 3 selesai (N/A tidak dihitung), 1 terlambat.
        $this->assertSame(['psn' => 1, 'total' => 3, 'selesai' => 2, 'terlambat' => 1, 'persen' => 66.7], collect($d['milestone'])->except('per_kode')->all());
    }

    public function test_proyeksi_laju_progres(): void
    {
        $this->actingAs($this->buatPengguna('Pimpinan'));
        $c = PeriodeCutoff::where('kode', '2026-11')->first();
        $hasil = app(EwsService::class)->untukIds([$this->psn['a']->id], $c)[$this->psn['a']->id];

        // 40% (Mei) → 50% (Nov): ±1,66%/bulan, sisa 50% ≈ 30 bulan → pertengahan 2029.
        $this->assertSame('PROYEKSI', $hasil['waktu']['perkiraan_sumber']);
        $this->assertStringStartsWith('2029-', $hasil['waktu']['perkiraan']);
        $this->assertSame('SESUAI', $hasil['waktu']['kode']);
        $this->assertSame('MERAH', $hasil['level']);
    }

    public function test_detail_proyek_dan_matriks_menampilkan_ews(): void
    {
        $this->actingAs($this->buatPengguna('Pimpinan'));
        $c = $this->psn['c'];

        $this->get("/proyek/{$c->id}")->assertOk()->assertSee('EWS Kuning');
        $this->get("/proyek/{$c->id}?tab=progres")->assertOk()
            ->assertSee('Peringatan Dini (EWS) &amp; KPI Waktu', false)->assertSee('1 milestone terlambat')->assertSee('66,7%');

        $baris = collect($this->getJson('/api/v1/proyek?tampil=matriks&per_halaman=50')->assertOk()->json('data'))->keyBy('nama');
        $this->assertSame('Merah', $baris['Delta']['matriks']['ews']['label']);
        $this->assertSame(12, $baris['Delta']['matriks']['ews']['deviasi_bulan']);
        $this->assertSame(66.7, $baris['Gama']['matriks']['ews']['milestone_persen']);
    }
}
