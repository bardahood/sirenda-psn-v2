<?php

namespace Tests\Feature;

use App\Models\Isu;
use App\Models\KunjunganLapangan;
use App\Models\PsnDokumen;
use Database\Seeders\PeranSeeder;
use Database\Seeders\ReferensiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Support\BuatDataPsn;
use Tests\TestCase;

/** Bukti dokumen per PSN (unggah berjenis, tautan ke isu/aksi/kunjungan, unduh berizin) dan monitoring lapangan. */
class DokumenMonitoringLapanganTest extends TestCase
{
    use BuatDataPsn, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-10 10:00:00');
        $this->seed([ReferensiSeeder::class, PeranSeeder::class]);
        Storage::fake('local');
        Storage::fake('public');
    }

    public function test_unggah_dokumen_ditautkan_ke_aksi_dan_diunduh_sesuai_cakupan(): void
    {
        $a = $this->buatPsn(['nama' => 'Bendungan Alfa'], ['07']);
        $b = $this->buatPsn(['nama' => 'Pelabuhan Beta'], ['19']);
        $isu = Isu::withoutGlobalScopes()->create(['psn_id' => $a->id, 'uraian' => 'Lahan belum bebas', 'status' => 'TERBUKA']);
        $aksi = $isu->tindakLanjut()->create(['psn_id' => $a->id, 'uraian' => 'Rapat koordinasi', 'status' => 'PROSES']);
        $isuB = Isu::withoutGlobalScopes()->create(['psn_id' => $b->id, 'uraian' => 'Isu lain', 'status' => 'TERBUKA']);

        $op = $this->buatPengguna('Operator K/L', '07');
        $this->actingAs($op)->post(route('proyek.dokumen.store', $a->id), [
            'jenis' => 'TINDAK_LANJUT', 'judul' => 'Notula rapat', 'tanggal_dokumen' => '2026-12-01',
            'isu_tindak_lanjut_id' => $aksi->id,
            'berkas' => [UploadedFile::fake()->create('notula.pdf', 120, 'application/pdf'), UploadedFile::fake()->image('foto.jpg')],
            'tautan' => 'https://contoh.go.id/ba.pdf',
        ])->assertSessionHasNoErrors()->assertRedirect();

        $dok = PsnDokumen::withoutGlobalScopes()->where('psn_id', $a->id)->orderBy('id')->get();
        $this->assertCount(3, $dok);
        // Isu diisi otomatis dari aksi; berkas di disk privat dengan metadata.
        $this->assertSame([$isu->id], $dok->pluck('isu_id')->unique()->values()->all());
        $this->assertSame($aksi->id, $dok[0]->isu_tindak_lanjut_id);
        $this->assertSame('notula.pdf', $dok[0]->nama_berkas);
        Storage::disk('local')->assertExists($dok[0]->path);
        $this->assertSame('https://contoh.go.id/ba.pdf', $dok[2]->path);
        $this->assertDatabaseHas('audit_log', ['tabel' => 'psn_dokumen', 'aksi' => 'CREATE', 'psn_id' => $a->id]);

        // Unduh: inline untuk PDF; tautan dialihkan; PSN di luar cakupan operator → 404.
        $this->actingAs($op)->get(route('dokumen.unduh', $dok[0]->id))->assertOk()->assertHeader('Content-Disposition');
        $this->actingAs($op)->get(route('dokumen.unduh', $dok[2]->id))->assertRedirect('https://contoh.go.id/ba.pdf');
        $dokB = PsnDokumen::withoutGlobalScopes()->create(['psn_id' => $b->id, 'jenis' => 'PENDUKUNG', 'judul' => 'Rahasia', 'path' => 'dokumen/x.pdf']);
        $this->actingAs($op)->get(route('dokumen.unduh', $dokB->id))->assertNotFound();

        // Operator tidak boleh mengunggah ke PSN di luar cakupan; aksi milik PSN lain ditolak.
        $this->actingAs($op)->post(route('proyek.dokumen.store', $b->id), ['jenis' => 'PENDUKUNG', 'judul' => 'X', 'tautan' => 'https://a.id'])->assertNotFound();
        $pmo = $this->buatPengguna('Tim Koordinasi/PMO');
        $this->actingAs($pmo)->post(route('proyek.dokumen.store', $a->id), ['jenis' => 'PENDUKUNG', 'judul' => 'X', 'tautan' => 'https://a.id', 'isu_id' => $isuB->id])
            ->assertSessionHasErrors('isu_id');
        $this->actingAs($pmo)->post(route('proyek.dokumen.store', $a->id), ['jenis' => 'PENDUKUNG', 'judul' => 'Tanpa berkas'])->assertSessionHasErrors('berkas');
        $this->actingAs($pmo)->post(route('proyek.dokumen.store', $a->id), ['jenis' => 'PENDUKUNG', 'judul' => 'Exe', 'berkas' => [UploadedFile::fake()->create('a.exe', 10)]])
            ->assertSessionHasErrors('berkas.0');
        // Pimpinan hanya melihat.
        $this->actingAs($this->buatPengguna('Pimpinan'))->post(route('proyek.dokumen.store', $a->id), ['jenis' => 'PENDUKUNG', 'judul' => 'X', 'tautan' => 'https://a.id'])->assertForbidden();

        // Halaman isu menampilkan bukti; tab Dokumen menampilkan daftar & formulir.
        $this->actingAs($pmo)->get(route('isu.show', $isu))->assertOk()->assertSee('Bukti Dokumen')->assertSee('Notula rapat')->assertSee('aksi: Rapat koordinasi');
        $this->actingAs($op)->get(route('proyek.show', ['psn' => $a->id, 'tab' => 'dokumen']))->assertOk()
            ->assertSee('Dokumen &amp; Bukti', false)->assertSee('Bukti tindak lanjut')->assertSee('+ Unggah dokumen');

        // Hapus lunak, berkas dipertahankan.
        $this->actingAs($op)->delete(route('proyek.dokumen.destroy', [$a->id, $dok[0]->id]))->assertRedirect();
        $this->assertSoftDeleted('psn_dokumen', ['id' => $dok[0]->id]);
        Storage::disk('local')->assertExists($dok[0]->path);
    }

    public function test_kunjungan_lapangan_dicatat_diverifikasi_dan_temuan_dijadikan_isu(): void
    {
        $a = $this->buatPsn(['nama' => 'Bendungan Alfa'], ['07']);
        $b = $this->buatPsn(['nama' => 'Pelabuhan Beta'], ['19']);
        $sektor = $this->buatPengguna('Direktorat Sektor', '07');

        $this->actingAs($sektor)->get(route('lapangan.create', ['psn' => $a->id]))->assertOk()->assertSee('Bendungan Alfa');
        $this->actingAs($sektor)->post(route('lapangan.store'), [
            'psn_id' => $a->id, 'tanggal_kunjungan' => '2026-12-05', 'lokasi' => 'Bendung utama', 'tim' => 'Tim PMO; Dit. SDA',
            'kondisi_aktual' => 'Galian 40%', 'hasil_verifikasi' => 'SEBAGIAN', 'progres_lapangan' => 40,
            'temuan' => 'Progres lapangan di bawah laporan 55%', 'rekomendasi' => 'Percepat mobilisasi alat',
        ])->assertSessionHasNoErrors();
        $k = KunjunganLapangan::withoutGlobalScopes()->firstOrFail();
        $this->assertSame('SEBAGIAN', $k->hasil_verifikasi);
        $this->assertDatabaseHas('audit_log', ['tabel' => 'kunjungan_lapangan', 'aksi' => 'CREATE']);

        // Validasi: tanggal masa depan & hasil tak dikenal ditolak; PSN di luar cakupan → 403.
        $this->actingAs($sektor)->post(route('lapangan.store'), ['psn_id' => $a->id, 'tanggal_kunjungan' => '2027-01-01', 'lokasi' => 'x', 'tim' => 'y', 'hasil_verifikasi' => 'OK'])
            ->assertSessionHasErrors(['tanggal_kunjungan', 'hasil_verifikasi']);
        $this->actingAs($sektor)->post(route('lapangan.store'), ['psn_id' => $b->id, 'tanggal_kunjungan' => '2026-12-01', 'lokasi' => 'x', 'tim' => 'y', 'hasil_verifikasi' => 'SESUAI'])
            ->assertForbidden();

        // Foto lapangan terunggah dari halaman kunjungan.
        $this->actingAs($sektor)->post(route('proyek.dokumen.store', $a->id), [
            'jenis' => 'FOTO_LAPANGAN', 'judul' => 'Foto bendung', 'kunjungan_lapangan_id' => $k->id, 'berkas' => [UploadedFile::fake()->image('bendung.jpg')],
        ])->assertSessionHasNoErrors();

        // Temuan → isu Terbuka dengan rekomendasi; kunjungan tertaut; dokumentasi tampil di halaman isu.
        $this->actingAs($sektor)->post(route('lapangan.jadikan-isu', $k))->assertRedirect();
        $k->refresh();
        $isu = Isu::withoutGlobalScopes()->findOrFail($k->isu_id);
        $this->assertSame('TERBUKA', $isu->status);
        $this->assertSame('Percepat mobilisasi alat', $isu->rekomendasi);
        $this->actingAs($sektor)->post(route('lapangan.jadikan-isu', $k))->assertRedirect(route('isu.show', $isu));
        $this->assertSame(1, Isu::withoutGlobalScopes()->count());
        $this->actingAs($sektor)->get(route('isu.show', $isu))->assertOk()->assertSee('Foto bendung')->assertSee('Berasal dari kunjungan lapangan');

        // Halaman daftar & detail; Pimpinan melihat tanpa tombol catat; KPI temuan belum jadi isu = 0.
        $pimpinan = $this->buatPengguna('Pimpinan');
        $this->actingAs($pimpinan)->get(route('lapangan.index'))->assertOk()->assertSee('Bendungan Alfa')->assertSee('Sebagian sesuai')->assertDontSee('+ Catat kunjungan');
        $this->actingAs($pimpinan)->get(route('lapangan.show', $k))->assertOk()->assertSee('Foto bendung')->assertDontSee('Jadikan isu');
        $this->actingAs($pimpinan)->post(route('lapangan.store'), [])->assertForbidden();
        $this->actingAs($sektor)->get(route('lapangan.index', ['hasil' => 'TIDAK_SESUAI']))->assertOk()->assertSee('Belum ada kunjungan lapangan sesuai filter');

        // Operator di luar cakupan tidak melihat kunjungan (404); ubah & hapus oleh pengampu.
        $opLain = $this->buatPengguna('Operator K/L', '19');
        $this->actingAs($opLain)->get(route('lapangan.show', $k))->assertNotFound();
        $this->actingAs($opLain)->get(route('lapangan.index'))->assertOk()->assertDontSee('Bendungan Alfa');
        $this->actingAs($sektor)->put(route('lapangan.update', $k), ['tanggal_kunjungan' => '2026-12-05', 'lokasi' => 'Bendung utama', 'tim' => 'Tim PMO', 'hasil_verifikasi' => 'TIDAK_SESUAI'])
            ->assertRedirect(route('lapangan.show', $k));
        $this->assertSame('TIDAK_SESUAI', $k->refresh()->hasil_verifikasi);
        $this->assertNull($k->temuan);
        $this->actingAs($sektor)->delete(route('lapangan.destroy', $k))->assertRedirect(route('lapangan.index'));
        $this->assertSoftDeleted('kunjungan_lapangan', ['id' => $k->id]);
    }
}
