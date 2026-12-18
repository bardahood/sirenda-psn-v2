<?php

namespace Tests\Feature;

use App\Support\Legacy\LegacyImporter;
use Database\Seeders\PeranSeeder;
use Database\Seeders\ReferensiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Support\BuatDataPsn;
use Tests\TestCase;

/**
 * Sinkron PEKS3 / legacy:import --fresh mengimpor ulang isu & dokumen. Data milik dashboard harus bertahan:
 * kolom debottlenecking, isu buatan dashboard, aksi tindak lanjut, kunjungan lapangan, unggahan dokumen, dan jejak audit.
 */
class LegacyPertahankanMilikDashboardTest extends TestCase
{
    use BuatDataPsn, RefreshDatabase;

    protected function siapkan(): array
    {
        $this->seed([ReferensiSeeder::class, PeranSeeder::class]);
        $psn = $this->buatPsn(['legacy_id' => 10]);
        $unit = $this->ref('ref_unit_kerja', '07');
        // A = isu hasil impor (legacy 500) dengan isian debottlenecking; B = isu buatan dashboard (temuan lapangan).
        DB::table('isu')->insert([
            ['id' => 1, 'psn_id' => $psn->id, 'legacy_id' => 500, 'uraian' => 'Lahan', 'status' => 'PROSES', 'akar_masalah' => 'Sengketa', 'rekomendasi' => 'Konsinyasi', 'pic_unit_kerja_id' => $unit],
            ['id' => 2, 'psn_id' => $psn->id, 'legacy_id' => null, 'uraian' => 'Temuan lapangan', 'status' => 'TERBUKA', 'akar_masalah' => null, 'rekomendasi' => 'Tambah alat', 'pic_unit_kerja_id' => null],
        ]);
        $aksi = DB::table('isu_tindak_lanjut')->insertGetId(['isu_id' => 1, 'psn_id' => $psn->id, 'uraian' => 'Rapat', 'status' => 'PROSES']);
        $kunjungan = DB::table('kunjungan_lapangan')->insertGetId(['psn_id' => $psn->id, 'tanggal_kunjungan' => '2026-12-01', 'lokasi' => 'Bendung', 'tim' => 'PMO', 'hasil_verifikasi' => 'SEBAGIAN', 'isu_id' => 2]);
        DB::table('psn_dokumen')->insert([
            ['psn_id' => $psn->id, 'judul' => 'Impor lama', 'jenis' => null, 'path' => 'bukti/x.pdf', 'isu_id' => null],
            ['psn_id' => $psn->id, 'judul' => 'Notula', 'jenis' => 'TINDAK_LANJUT', 'path' => 'dokumen/1/a.pdf', 'isu_id' => 1],
            ['psn_id' => $psn->id, 'judul' => 'Foto', 'jenis' => 'FOTO_LAPANGAN', 'path' => 'dokumen/1/b.jpg', 'isu_id' => 2],
        ]);
        DB::table('audit_log')->insert(['tabel' => 'isu', 'record_id' => 1, 'aksi' => 'UPDATE', 'sumber' => 'APLIKASI', 'created_at' => now()]);

        return [$psn, $aksi, $kunjungan];
    }

    /** Impor ulang memasukkan kembali PSN dengan id tetap (LegacyImporter::$idPsnTetap). */
    protected function imporUlangPsn(array $baris): void
    {
        DB::table('psn')->insert($baris);
    }

    public function test_sinkron_transaksional_memetakan_isu_ke_id_baru(): void
    {
        [$psn, $aksi, $kunjungan] = $this->siapkan();
        $imp = app(LegacyImporter::class);
        $psnBaris = (array) DB::table('psn')->find($psn->id);
        $imp->kosongkan(transaksional: true, pertahankanUsulan: true);
        $this->imporUlangPsn($psnBaris);
        // Impor ulang: isu legacy 500 kembali dengan id baru dan tanpa kolom debottlenecking.
        $baru = DB::table('isu')->insertGetId(['psn_id' => $psn->id, 'legacy_id' => 500, 'uraian' => 'Lahan (PEKS3)', 'status' => 'PROSES']);
        $this->assertNotSame(1, $baru);

        $hasil = $imp->pulihkanMilikDashboard();

        $this->assertSame(['dipetakan' => 2, 'dibuat_ulang' => 1, 'hilang' => 0], $hasil);
        $a = DB::table('isu')->find($baru);
        $this->assertSame('Sengketa', $a->akar_masalah);
        $this->assertSame('Konsinyasi', $a->rekomendasi);
        $this->assertSame('Lahan (PEKS3)', $a->uraian);
        $this->assertSame($baru, (int) DB::table('isu_tindak_lanjut')->where('id', $aksi)->value('isu_id'));
        // Isu buatan dashboard dimasukkan kembali dengan id lama → kunjungan & foto tetap tertaut.
        $this->assertSame('Temuan lapangan', DB::table('isu')->where('id', 2)->value('uraian'));
        $this->assertSame(2, (int) DB::table('kunjungan_lapangan')->where('id', $kunjungan)->value('isu_id'));
        // Dokumen impor dihapus; unggahan dashboard tetap dan dipetakan.
        $this->assertSame(['Foto', 'Notula'], DB::table('psn_dokumen')->orderBy('judul')->pluck('judul')->all());
        $this->assertSame($baru, (int) DB::table('psn_dokumen')->where('judul', 'Notula')->value('isu_id'));
        $this->assertSame($baru, (int) DB::table('audit_log')->where('tabel', 'isu')->where('sumber', 'APLIKASI')->value('record_id'));
    }

    public function test_impor_fresh_menangani_id_bertukar_dan_isu_hilang(): void
    {
        [$psn, $aksi, $kunjungan] = $this->siapkan();
        $imp = app(LegacyImporter::class);
        $psnBaris = (array) DB::table('psn')->find($psn->id);
        $imp->kosongkan();
        $this->imporUlangPsn($psnBaris);
        // TRUNCATE mengulang id dari 1: isu legacy 600 (baru) mengambil id 1, legacy 500 (A) id 2 → id lama B terpakai.
        DB::table('isu')->insert([
            ['psn_id' => $psn->id, 'legacy_id' => 600, 'uraian' => 'Isu baru PEKS3', 'status' => 'TERBUKA'],
            ['psn_id' => $psn->id, 'legacy_id' => 500, 'uraian' => 'Lahan', 'status' => 'PROSES'],
        ]);

        $imp->pulihkanMilikDashboard();

        $this->assertSame(2, (int) DB::table('isu_tindak_lanjut')->where('id', $aksi)->value('isu_id'));
        $this->assertSame('Sengketa', DB::table('isu')->where('id', 2)->value('akar_masalah'));
        $b = (int) DB::table('kunjungan_lapangan')->where('id', $kunjungan)->value('isu_id');
        $this->assertSame('Temuan lapangan', DB::table('isu')->where('id', $b)->value('uraian'));
        $this->assertSame($b, (int) DB::table('psn_dokumen')->where('judul', 'Foto')->value('isu_id'));
        $this->assertNull(DB::table('isu')->where('id', 1)->value('akar_masalah'));

        // Isu A dihapus di PEKS3 pada sinkron berikutnya: tautan dokumen dikosongkan, tidak ada galat.
        $imp->kosongkan(transaksional: true, pertahankanUsulan: true);
        $this->imporUlangPsn($psnBaris);
        DB::table('isu')->insert(['psn_id' => $psn->id, 'legacy_id' => 600, 'uraian' => 'Isu baru PEKS3', 'status' => 'TERBUKA']);
        $h = $imp->pulihkanMilikDashboard();
        $this->assertSame(1, $h['hilang']);
        $this->assertNull(DB::table('psn_dokumen')->where('judul', 'Notula')->value('isu_id'));
    }
}
