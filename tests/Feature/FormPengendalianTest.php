<?php

namespace Tests\Feature;

use App\Services\SnapshotService;
use Database\Seeders\PeranSeeder;
use Database\Seeders\ReferensiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Support\BuatDataPsn;
use Tests\TestCase;

/** Cetak Form Pengendalian PSN per proyek: terisi dari data SIRENDA, PDF, tautan ID lama, dan hak akses. */
class FormPengendalianTest extends TestCase
{
    use BuatDataPsn, RefreshDatabase;

    public function test_form_terisi_dari_data_psn_dan_dapat_diunduh_pdf(): void
    {
        $this->seed([ReferensiSeeder::class, PeranSeeder::class]);
        $psn = $this->buatPsn(['nama' => 'Bendungan Uji Pengendalian', 'kode_psn' => 'SDA.1-2026.1-01', 'legacy_id' => 777, 'tahun_selesai' => 2028,
            'nilai_investasi_rp' => 2_500_000_000_000, 'dasar_penetapan' => 'Perpres 12/2025', 'output' => 'Tampungan 50 juta m3'], ['19']);
        DB::table('psn_lokasi')->insert(['psn_id' => $psn->id, 'provinsi_kode' => '32']);
        DB::table('psn_kelembagaan')->insert(['psn_id' => $psn->id, 'peran' => 'PENANGGUNG_JAWAB', 'nama_teks' => 'Kementerian PU (Uji)']);
        $cp = $this->buatKegiatan($psn, [['periode' => 'BULANAN', 'periode_ke' => 9, 'target_persen' => 60, 'realisasi_persen' => 45, 'pagu_rp' => 120e9, 'realisasi_anggaran_rp' => 80e9, 'dilaporkan_at' => '2026-09-20']], ['is_critical_path' => true]);
        DB::table('isu')->insert([
            ['psn_id' => $psn->id, 'kegiatan_id' => null, 'uraian' => 'Isu biasa', 'status' => 'TERBUKA', 'tenggat' => '2026-10-01', 'kebutuhan_dukungan' => null, 'pic_nama' => null, 'tindak_lanjut' => null],
            ['psn_id' => $psn->id, 'kegiatan_id' => $cp->id, 'uraian' => 'Lahan genangan belum bebas', 'status' => 'TERBUKA', 'tenggat' => '2026-12-01',
                'kebutuhan_dukungan' => 'Percepatan konsinyasi', 'pic_nama' => 'Kanwil BPN', 'tindak_lanjut' => 'Rapat koordinasi'],
            ['psn_id' => $psn->id, 'kegiatan_id' => null, 'uraian' => 'Isu sudah selesai', 'status' => 'SELESAI', 'tenggat' => null, 'kebutuhan_dukungan' => null, 'pic_nama' => null, 'tindak_lanjut' => null],
        ]);
        DB::table('regulasi')->insert([['psn_id' => $psn->id, 'nama' => 'Perpres Penlok', 'tahap' => 'DITETAPKAN'], ['psn_id' => $psn->id, 'nama' => 'Permen Juknis', 'tahap' => 'PENYUSUNAN']]);
        app(SnapshotService::class)->buat('2026-09', terbit: true);
        app(SnapshotService::class)->buat('2026-10', terbit: true);

        $this->actingAs($this->buatPengguna('Pimpinan'));
        $this->get(route('proyek.show', $psn))->assertOk()->assertSee(route('proyek.form-pengendalian', $psn));

        // Bawaan: cut-off akhir triwulan terakhir (September = TW III), bukan Oktober.
        $html = $this->get(route('proyek.form-pengendalian', $psn))->assertOk()->getContent();
        foreach (['Bendungan Uji Pengendalian', 'SDA.1-2026.1-01', 'JAWA BARAT', 'Kementerian PU (Uji)', 'Perpres 12/2025', '2028', '2.500.000.000.000',
            'Tampungan 50 juta m3', 's.d. TW III 2026', 'posisi 30 September 2026', 'Selasa, 17 November 2026', 'Perpres Penlok' => false] as $k => $v) {
            is_string($k) ? $this->assertStringNotContainsString($k, $html) : $this->assertStringContainsString($v, $html);
        }
        $this->assertMatchesRegularExpression('/☒ Konstruksi/', $html);               // status PSN kode 3
        $this->assertMatchesRegularExpression('/>\s*60,00\s*<.*?>\s*45,00\s*</s', $html); // progres rencana/realisasi
        // C2: hanya isu terbuka, jalur kritis didahulukan dan ditandai "Ya".
        $this->assertLessThan(strpos($html, 'Isu biasa'), strpos($html, 'Lahan genangan belum bebas'));
        $this->assertStringNotContainsString('Isu sudah selesai', $html);
        $this->assertStringContainsString('Percepatan konsinyasi (PIC: Kanwil BPN)', $html);
        $this->assertStringContainsString('target anggaran s.d. 30 September 2026 Rp 120,00 miliar dari pagu Rp 120,00 miliar, realisasi Rp 80,00 miliar', $html);
        // Kolom target & realisasi kumulatif baris Pembiayaan terisi (Rp miliar).
        $this->assertMatchesRegularExpression('/Pembiayaan \(penyerapan\).*?>\s*120,00\s*<.*?>\s*80,00\s*</s', $html);
        // Jenis PSN bawaan dari klaster (R.6 = fisik): hanya B2.a; pilihan "semua" mencetak kedua versi.
        $this->assertStringContainsString('Dipilih otomatis dari klaster', $html);
        $this->assertStringNotContainsString('B2.b PSN Non-Fisik', $html);
        $semua = $this->get(route('proyek.form-pengendalian', [$psn, 'jenis' => 'semua']))->assertOk()->getContent();
        $this->assertStringContainsString('B2.a PSN Fisik', $semua);
        $this->assertStringContainsString('B2.b PSN Non-Fisik', $semua);
        $this->assertStringContainsString('Permen Juknis', $semua);   // regulasi belum ditetapkan (B2.b)

        // Jenis fisik: hanya B2.a/B3.a.
        $fisik = $this->get(route('proyek.form-pengendalian', [$psn, 'jenis' => 'fisik']))->assertOk()->getContent();
        $this->assertStringContainsString('B2.a PSN Fisik', $fisik);
        $this->assertStringNotContainsString('B2.b PSN Non-Fisik', $fisik);

        $pdf = $this->get(route('proyek.form-pengendalian', [$psn, 'periode' => '2026-10', 'format' => 'pdf']))->assertOk();
        $this->assertSame('application/pdf', $pdf->headers->get('Content-Type'));
        $this->assertStringContainsString('form-pengendalian_sda-1-2026-1-01_2026-10.pdf', $pdf->headers->get('Content-Disposition'));
        $this->assertStringStartsWith('%PDF', $pdf->getContent());

        // Word: templat resmi terisi; kotak centang content control ikut dicentang; isu > 3 menambah baris.
        foreach (range(3, 5) as $i) {
            DB::table('isu')->insert(['psn_id' => $psn->id, 'uraian' => "Isu tambahan {$i}", 'status' => 'PROSES', 'tenggat' => "2027-0{$i}-01"]);
        }
        $word = $this->get(route('proyek.form-pengendalian', [$psn, 'jenis' => 'fisik', 'format' => 'docx']))->assertOk();
        $this->assertSame('application/vnd.openxmlformats-officedocument.wordprocessingml.document', $word->headers->get('Content-Type'));
        $this->assertStringContainsString('form-pengendalian_sda-1-2026-1-01_2026-09.docx', $word->headers->get('Content-Disposition'));
        $berkas = tempnam(sys_get_temp_dir(), 'fp');
        file_put_contents($berkas, $word->getContent());
        $zip = new \ZipArchive;
        $this->assertTrue($zip->open($berkas) === true);
        $xml = $zip->getFromName('word/document.xml');
        $zip->close();
        @unlink($berkas);
        foreach (['Bendungan Uji Pengendalian (SDA.1-2026.1-01)', 'JAWA BARAT', 'Penanggung jawab: Kementerian PU (Uji)', '2.500.000.000.000', '60,00', '45,00',
            'Lahan genangan belum bebas', 'Percepatan konsinyasi (PIC: Kanwil BPN)', 'Isu tambahan 5', 'Permen Juknis', 'TW III 2026', 'Selasa, 17 November 2026'] as $teks) {
            $this->assertStringContainsString($teks, $xml);
        }
        // Tercentang: A12 Fisik, B1 Konstruksi, C2 baris isu jalur kritis "Ya".
        $this->assertSame(3, substr_count($xml, 'w14:checked w14:val="1"'));
        $this->assertMatchesRegularExpression('/☒<\/w:t><\/w:r><\/w:sdtContent><\/w:sdt><w:r><w:t xml:space="preserve"> Konstruksi/', $xml);
        $this->assertSame(5, substr_count($xml, 'Menghambat jalur kritis')); // 3 baris templat + 2 baris salinan
        $this->assertSame(1, (new \DOMDocument)->loadXML($xml) ? 1 : 0);

        // Tautan dari aplikasi lama (psn.id lama) diteruskan ke PSN v2.
        $this->get(route('form-pengendalian.lama', ['id' => 777, 'jenis' => 'fisik']))->assertRedirect(route('proyek.form-pengendalian', [$psn, 'jenis' => 'fisik']));
        $this->get(route('form-pengendalian.lama', 999))->assertNotFound();
        $this->get(route('proyek.form-pengendalian', [$psn, 'periode' => '2025-01']))->assertNotFound();
        $this->get(route('proyek.form-pengendalian', [$psn, 'jenis' => 'x']))->assertSessionHasErrors('jenis');

        // Operator unit lain tidak dapat mencetak PSN di luar cakupannya.
        $this->actingAs($this->buatPengguna('Operator K/L', '07'));
        $this->get(route('proyek.form-pengendalian', $psn))->assertNotFound();
        $this->get(route('form-pengendalian.lama', 777))->assertNotFound();
    }

    public function test_a9_memakai_jumlah_indikasi_pendanaan_bila_sudah_dirinci(): void
    {
        $this->seed([ReferensiSeeder::class, PeranSeeder::class]);
        $dana = fn (string $kode) => (int) DB::table('ref_sumber_dana')->where('kode', $kode)->value('id');
        // Contoh R.5-2026.1-12: nilai investasi profil 23,8 T, indikasi pendanaan per sumber 23,14 T.
        $a = $this->buatPsn(['nama' => 'PSN Indikasi', 'nilai_investasi_rp' => 23_800_000_000_000], ['19']);
        DB::table('psn_sumber_dana')->insert([['psn_id' => $a->id, 'sumber_dana_id' => $dana('D'), 'nilai_rp' => 20_000_000_000_000],
            ['psn_id' => $a->id, 'sumber_dana_id' => $dana('A'), 'nilai_rp' => 3_140_000_000_000]]);
        // Belum dirinci: tetap nilai investasi.
        $b = $this->buatPsn(['nama' => 'PSN Tanpa Rincian', 'nilai_investasi_rp' => 5_000_000_000_000], ['19']);
        DB::table('psn_sumber_dana')->insert(['psn_id' => $b->id, 'sumber_dana_id' => $dana('A'), 'nilai_rp' => null]);
        app(SnapshotService::class)->buat('2026-10', terbit: true);
        $this->actingAs($this->buatPengguna('Pimpinan'));

        $this->get(route('proyek.form-pengendalian', $a))->assertOk()->assertSee('23.140.000.000.000')->assertDontSee('>23.800.000.000.000<', false)
            ->assertSee('Nilai investasi di profil PSN: Rp 23.800.000.000.000');
        $this->get(route('proyek.form-pengendalian', $b))->assertOk()->assertSee('5.000.000.000.000')->assertSee('indikasi pendanaan per sumber dana belum dirinci');
        $this->get(route('proyek.form-pengendalian', [$a, 'format' => 'docx']))->assertOk();
    }

    public function test_output_utama_dari_target_dan_realisasi_unit_per_satuan(): void
    {
        $this->seed([ReferensiSeeder::class, PeranSeeder::class]);
        $psn = $this->buatPsn(['nama' => 'PSN Output Unit'], ['19']);
        // Isian bulanan kumulatif: bulan terakhir s.d. cut-off (9) dipakai, bulan 12 diabaikan; realisasi hanya bila dilaporkan.
        $this->buatKegiatan($psn, [
            ['periode' => 'BULANAN', 'periode_ke' => 6, 'target_1' => 40, 'realisasi_1' => 30, 'dilaporkan_at' => '2026-06-30'],
            ['periode' => 'BULANAN', 'periode_ke' => 9, 'target_1' => 70, 'realisasi_1' => 55, 'dilaporkan_at' => '2026-09-30'],
            ['periode' => 'BULANAN', 'periode_ke' => 12, 'target_1' => 100],
        ], ['nama' => 'Dapur A', 'satuan_1' => 'persen', 'satuan_2' => 'Unit', 'target_akhir_2' => 100]);
        // Tanpa isian bulanan: volume tahunan satuan output (target_2/realisasi_2); satuan beda huruf digabung.
        $this->buatKegiatan($psn, [['periode' => 'TAHUNAN', 'periode_ke' => 0, 'target_1' => 80, 'realisasi_1' => 90, 'target_2' => 30, 'realisasi_2' => 12.5]],
            ['nama' => 'Dapur B', 'satuan_1' => 'Persen', 'satuan_2' => 'unit']);
        $this->buatKegiatan($psn, [['periode' => 'TAHUNAN', 'periode_ke' => 0, 'target_2' => 1000, 'realisasi_2' => 400]],
            ['nama' => 'Penerima', 'satuan_1' => '%', 'satuan_2' => 'Orang', 'target_akhir_2' => 5000]);
        // Satuan persen saja: bukan volume output.
        $this->buatKegiatan($psn, [['periode' => 'TAHUNAN', 'periode_ke' => 0, 'target_1' => 100, 'realisasi_1' => 50]], ['nama' => 'Kajian', 'satuan_1' => 'persen']);
        app(SnapshotService::class)->buat('2026-09', terbit: true);

        $this->actingAs($this->buatPengguna('Pimpinan'));
        $html = $this->get(route('proyek.form-pengendalian', [$psn, 'jenis' => 'fisik']))->assertOk()->getContent();
        $baris = substr($html, strpos($html, '<b>Output utama</b>'), 1500);
        $this->assertMatchesRegularExpression('/<div>Unit<\/div><div>Orang<\/div>/', $baris);          // 2 KP/RO dulu, lalu 1 KP/RO
        $this->assertMatchesRegularExpression('/<div>100<\/div><div>5\.000<\/div>/', $baris);       // target akhir
        $this->assertMatchesRegularExpression('/<div>100<\/div><div>1\.000<\/div>/', $baris);       // target kumulatif 70 + 30
        $this->assertMatchesRegularExpression('/<div>67,5<\/div><div>400<\/div>/', $baris);          // realisasi 55 + 12,5
        $this->assertStringContainsString('jumlah Target/Realisasi Unit KP/RO per satuan', $baris);

        $word = $this->get(route('proyek.form-pengendalian', [$psn, 'jenis' => 'fisik', 'format' => 'docx']))->assertOk();
        $berkas = tempnam(sys_get_temp_dir(), 'fp');
        file_put_contents($berkas, $word->getContent());
        $zip = new \ZipArchive;
        $zip->open($berkas);
        $xml = $zip->getFromName('word/document.xml');
        $zip->close();
        @unlink($berkas);
        $this->assertNotFalse(simplexml_load_string($xml));
        $this->assertMatchesRegularExpression('/>Unit<.*?>Orang<.*?>67,5<.*?>400</s', $xml);
        $this->assertStringNotContainsString('misal: km, unit, MW', $xml);
    }
}
