<?php

namespace Tests\Feature;

use App\Models\UsulanMonitoring;
use App\Services\LembarMonitoringService;
use Database\Seeders\PeranSeeder;
use Database\Seeders\ReferensiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\Support\BuatDataPsn;
use Tests\TestCase;

/** Impor Lembar Monitoring Penilaian Proyek PSN (docs/lembar-monitoring.md). */
class LembarMonitoringTest extends TestCase
{
    use BuatDataPsn, RefreshDatabase;

    /** Berkas tiruan berstruktur sama dengan lembar asli (bagian A & B, header baris 3-4, kolom A-AL). */
    protected function berkas(array $tambahA = []): string
    {
        $buku = new Spreadsheet;
        $ws = $buku->getActiveSheet()->setTitle('Monitoring Sheet');
        $ws->setCellValue('A1', 'DATABASE DAN LEMBAR MONITORING TIM PERENCANAAN');
        $baris = 2;
        $tulis = function (array $sel) use ($ws, &$baris) {
            foreach ($sel as $i => $v) {
                $ws->setCellValue([$i + 1, $baris], $v);
            }
            $baris++;
        };
        $kosong = array_fill(0, 38, null);
        $tulis(['A. KLUSTER PROYEK USULAN BARU']);
        $tulis(['No', 'Informasi Umum Proyek Usulan']);
        $tulis([null, 'Pengusul', 'Jenis Instansi Pengusul', 'Nama Proyek Usulan']);
        $data = [
            // no, pengusul, jenis, nama, klaster, pkpn, lokasi, capex, kluster, sumber, catatan, L, target, status, surat, formulir, kajian, dok lain, kloter, pleno, pic, form, ringkasan, ppt, KU, KP, KK, KT, MCA, status MCA, catatan, rekom, deputi, menteri, rkp, kunjungan, waktu, pic kunjungan
            ['1', 'Kementerian ESDM - Pertamina', 'BUMN/Swasta', 'Proyek Bioetanol Jawa Timur', 'Swasembada Energi', 'Hilirisasi dan Industrialisasi', 'Jawa Timur', '1091', null,
                'https://flexiwork.bappenas.go.id/x', 'Direkomendasikan ESDM', 'True', null, 'Usulan Baru', 'True', 'True', 'FS', null, 'Kloter 1', 'Sudah Pleno', 'HP', 'True', 'True', 'True',
                'YES', '33,33%', '26,00%', '7,33%', '66,67%', 'Selesai', 'Link Penilaian: https://drive.google.com/a', null, 'False', 'False', 'False', 'Ya', 'M1 Oktober', 'DW & FY'],
            ['2', 'Menteri Pekerjaan Umum', 'K/L', 'Flyover Gunung Megang I', 'Konektivitas dan Infrastruktur Logistik Jalan', '"Infrastruktur, Perumahan, dan Ketahanan Bencana"', 'Banten — Serang', '110,00', 'Pembangunan Flyover/Underpass',
                'http://s.pu.go.id/a', null, null, null, 'Usulan Baru', 'True', 'True', 'FS', null, 'Kloter 4', 'Pendalaman', 'Pak Edu', 'True', 'True', 'True',
                'FAIL', '24,00%', '19,67%%', '3,33%', '0.4933', 'Selesai', null, null, 'False', 'False', 'False', null, null, null],
            ['3', 'Kementerian Pertanian', 'K/L', 'Pengembangan Industri Garam Melalui Teknologi Desalinasi Air', 'Swasembada Pangan', null, 'Beberapa Lokasi', 'NA', null,
                'https://flexiwork.bappenas.go.id/y', null, null, null, 'Usulan Baru', 'True', 'False', null, null, 'Kloter 2', 'Pendalaman', 'SR', 'False', 'False', 'False',
                'BELUM DINILAI', 'BELUM DINILAI', 'BELUM DINILAI', 'BELUM DINILAI', 'BELUM DINILAI', 'Belum Mulai', null, null, 'False', 'False', 'False', null, null, null],
            ...$tambahA,
        ];
        foreach ($data as $d) {
            $tulis($d + $kosong);
        }
        $tulis(array_replace($kosong, [7 => '542155']));            // baris total
        $tulis(['B. KLUSTER PROYEK PENDING']);
        $tulis([null, 'Pengusul', 'Jenis Instansi Pengusul', 'Nama Proyek Usulan']);
        $tulis(['1', 'ESDM', 'K/L', 'Proyek Pipa Transmisi Gas', 'Swasembada Energi', null, 'Beberapa Lokasi', 'a. 865,07 b. 895,63', null, 'Dokumen ESDM', null, null, null, 'Pending', 'True', 'True', null, null,
            'Kloter 6', 'Pendalaman', 'HP', 'True', 'True', 'True', 'YES', '32,67%', '31,33%', '5,00%', '69,00% ', 'Belum Mulai', null, null, 'False', 'False', 'False', null, null, null] + $kosong);
        $tulis(['2', 'Kemenpora', 'K/L', 'Pembangunan Akademi Olahraga', 'Perencanaan Wilayah dan Pengembangan Kawasan', null, 'Nanggroe Aceh Darussalam', '2,100,73', null, null, null, null, null, 'Tidak Dinilai',
            'True', 'True', 'Pra FS', null, 'Kloter 6', null, 'FY', 'False', 'False', 'False', 'TIDAK DINILAI', 'sama seperti 6', 'TIDAK DINILAI', 'TIDAK DINILAI', 'TIDAK DINILAI', 'Belum Mulai'] + $kosong);
        $path = tempnam(sys_get_temp_dir(), 'lmp').'.xlsx';
        (new Xlsx($buku))->save($path);

        return $path;
    }

    public function test_impor_memetakan_kolom_membuang_contoh_dan_dapat_diulang(): void
    {
        $this->seed([ReferensiSeeder::class, PeranSeeder::class]);
        // Data contoh (psi:contoh) dan usulan lama psn_2027: satu cocok dengan lembar (digabung), satu tidak (dibuang).
        $contoh = DB::table('usulan_psn')->insertGetId(['tahun_rkp' => 2027, 'nama' => 'CONTOH — Jalan Tol Lingkar Kota A', 'status' => 'DINILAI']);
        DB::table('pleno')->insert(['nama' => 'CONTOH Rapat Pleno', 'tanggal' => '2026-10-01']);
        $garam = DB::table('usulan_psn')->insertGetId(['legacy_id' => 5, 'tahun_rkp' => 2027, 'nama' => 'Pengembangan industri garam melalui Teknologi Desalinasi Air Laut', 'status' => 'DIAJUKAN']);
        DB::table('usulan_psn')->insert(['legacy_id' => 9, 'tahun_rkp' => 2027, 'nama' => 'Jalan Tol Manado-Bitung', 'status' => 'DIAJUKAN']);

        $l = app(LembarMonitoringService::class);
        $bacaan = $l->baca($this->berkas());
        $this->assertCount(5, $bacaan['baris']);
        $this->assertSame(['USULAN_BARU', 'USULAN_BARU', 'USULAN_BARU', 'PENDING', 'PENDING'], array_column($bacaan['baris'], 'kelompok'));

        $uji = $l->terapkan($bacaan, null, true, uji: true);
        $this->assertSame(4, $uji['dibuat']);
        $this->assertSame(0, DB::table('usulan_monitoring')->count());   // uji tidak menyimpan

        $h = $l->terapkan($bacaan, null);
        $this->assertSame([5, 4, 1, 1, 1], [$h['baris'], $h['dibuat'], $h['digabung'], $h['dihapus_contoh'], $h['dihapus_legacy']]);
        $this->assertNull(DB::table('usulan_psn')->find($contoh));
        $this->assertSame(0, DB::table('pleno')->where('nama', 'like', 'CONTOH%')->count());
        $this->assertSame(5, DB::table('usulan_psn')->count());

        // Digabung: baris lama dipakai (id tetap), nama mengikuti lembar, tidak lagi berstatus legacy.
        $g = DB::table('usulan_psn')->find($garam);
        $this->assertSame(['Pengembangan Industri Garam Melalui Teknologi Desalinasi Air', null], [$g->nama, $g->legacy_id]);

        $m = UsulanMonitoring::with('usulan.lokasi')->get()->keyBy(fn ($x) => $x->usulan->nama);
        $bio = $m['Proyek Bioetanol Jawa Timur'];
        $this->assertSame(['LULUS', 33.33, 26.0, 7.33, 66.67, 'SUDAH_PLENO', 'SELESAI', 'Kloter 1'],
            [$bio->kriteria_utama, $bio->kriteria_pendukung_persen, $bio->kriteria_kesiapan_persen, $bio->kriteria_tambahan_persen, $bio->nilai_mca_persen, $bio->status_pleno, $bio->status_mca, $bio->kloter]);
        $this->assertSame(['BUMN_SWASTA', 'DINILAI', '1091000000000.00', '35'], [$bio->usulan->jenis_pengusul, $bio->usulan->status, $bio->usulan->nilai_investasi_rp, $bio->usulan->lokasi->first()?->provinsi_kode]);
        $this->assertSame('Hilirisasi dan Industrialisasi', $bio->klasterPkpn?->nama);
        $this->assertTrue($bio->kunjungan_lapangan && $bio->ada_surat_pengusulan);
        $this->assertSame('True', $bio->data_asli['tanpa_judul_l']);            // kolom tanpa judul tetap tersimpan

        $fly = $m['Flyover Gunung Megang I'];
        $this->assertSame(['GAGAL', 49.33, 19.67, '110000000000.00', '36', true], [$fly->kriteria_utama, $fly->nilai_mca_persen, $fly->kriteria_kesiapan_persen,
            $fly->usulan->nilai_investasi_rp, $fly->usulan->lokasi->first()->provinsi_kode, $fly->usulan->is_infrastruktur]);
        $this->assertSame('Infrastruktur, Perumahan, dan Ketahanan Bencana', $fly->klasterPkpn?->nama);

        $pipa = $m['Proyek Pipa Transmisi Gas'];
        $this->assertSame(['PENDING', '1760700000000.00'], [$pipa->kelompok, $pipa->usulan->nilai_investasi_rp]);   // dua ruas dijumlahkan
        $aor = $m['Pembangunan Akademi Olahraga'];
        $this->assertSame(['2100730000000.00', '11', 24.0], [$aor->usulan->nilai_investasi_rp, $aor->usulan->lokasi->first()->provinsi_kode, $aor->kriteria_pendukung_persen]); // "sama seperti 6"
        $this->assertNull($m['Pengembangan Industri Garam Melalui Teknologi Desalinasi Air']->nilai_mca_persen);
        $this->assertNotEmpty(array_filter($h['peringatan'], fn ($p) => str_contains($p, '"NA"')));

        // Impor ulang: tidak ganda, nilai diperbarui.
        $h2 = $l->terapkan($l->baca($this->berkas()), null);
        $this->assertSame([0, 5], [$h2['dibuat'], $h2['diperbarui']]);
        $this->assertSame(5, DB::table('usulan_psn')->count());
    }

    public function test_halaman_perencanaan_menampilkan_lembar_dan_unggah(): void
    {
        $this->seed([ReferensiSeeder::class, PeranSeeder::class]);
        $this->actingAs($this->buatPengguna('Tim Koordinasi/PMO'));
        $this->post(route('perencanaan.impor-monitoring'), ['berkas' => new UploadedFile($this->berkas(), 'lmp.xlsx', null, null, true)])
            ->assertRedirect(route('perencanaan.index'))->assertSessionHas('status');
        $this->assertSame(5, DB::table('usulan_monitoring')->count());

        $this->get(route('perencanaan.index'))->assertOk()->assertSee('Lembar Monitoring Penilaian')->assertSee('Kloter 1')->assertSee('66,67%')->assertSee('Gagal KU');
        $this->get(route('perencanaan.index', ['kelompok' => 'PENDING']))->assertOk()->assertSee('Proyek Pipa Transmisi Gas')->assertDontSee('Proyek Bioetanol Jawa Timur');
        // Ringkasan MCA selesai / gagal KU / kunjungan lapangan dapat diklik dan memfilter daftar.
        $this->get(route('perencanaan.index'))->assertSee(route('perencanaan.index', ['mca' => 'SELESAI']), false)
            ->assertSee(route('perencanaan.index', ['ku' => 'GAGAL']), false)->assertSee(route('perencanaan.index', ['kunjungan' => '1']), false);
        foreach ([['mca', 'SELESAI', 'status_mca', 'SELESAI'], ['ku', 'GAGAL', 'kriteria_utama', 'GAGAL'], ['kunjungan', '1', 'kunjungan_lapangan', 1]] as [$param, $nilai, $kolom, $isi]) {
            $harap = DB::table('usulan_monitoring')->where($kolom, $isi)->count();
            $this->assertGreaterThan(0, $harap, "data contoh {$param}");
            $r = $this->get(route('perencanaan.index', [$param => $nilai]))->assertOk();
            $this->assertSame($harap, $r->viewData('usulan')->total(), "filter {$param}");
        }
        $this->get(route('perencanaan.index', ['ku' => 'SALAH']))->assertSessionHasErrors('ku');
        $id = DB::table('usulan_psn')->where('nama', 'Proyek Bioetanol Jawa Timur')->value('id');
        $this->get(route('perencanaan.show', $id))->assertOk()->assertSee('Monitoring Penilaian Tim')->assertSee('33,33%')->assertSee('https://drive.google.com/a')
            // Susunan tab sama dengan usulan dari PSI; bagian yang tidak ada datanya diberi keterangan.
            ->assertSee('Surat Pengusulan')->assertSee('Rincian Usulan')->assertSee('Kesiapan Proyek')->assertSee('PDF &amp; Lampiran', false);
        $this->get(route('perencanaan.show', [$id, 'tab' => 'surat']))->assertOk()->assertSee('Surat Pengusulan belum tersedia')->assertSee('impor Lembar Monitoring Penilaian (Excel)');

        // Operator K/L tidak dapat mengimpor.
        $this->actingAs($this->buatPengguna('Operator K/L', '07'));
        $this->post(route('perencanaan.impor-monitoring'), ['berkas' => new UploadedFile($this->berkas(), 'lmp.xlsx', null, null, true)])->assertForbidden();
    }
}
