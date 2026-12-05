<?php

namespace Tests\Feature;

use App\Models\InfoKonten;
use App\Support\Info\Sematan;
use Database\Seeders\PeranSeeder;
use Database\Seeders\ReferensiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Support\BuatDataPsn;
use Tests\TestCase;

/** Menu Info PSN: berita, galeri foto, video sematan. */
class InfoPsnTest extends TestCase
{
    use BuatDataPsn, RefreshDatabase;

    public function test_sematan_hanya_penyedia_daftar_putih(): void
    {
        $this->assertSame('https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ?start=42', Sematan::dari('https://www.youtube.com/watch?v=dQw4w9WgXcQ&t=42s')['src']);
        $this->assertSame('https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ', Sematan::dari('https://youtu.be/dQw4w9WgXcQ')['src']);
        $this->assertSame('YOUTUBE', Sematan::dari('https://youtube.com/shorts/dQw4w9WgXcQ')['penyedia']);
        $this->assertSame('https://player.vimeo.com/video/76979871', Sematan::dari('https://vimeo.com/76979871')['src']);
        $this->assertSame('https://www.instagram.com/reel/C1a2B3c4D5e/embed', Sematan::dari('https://www.instagram.com/reels/C1a2B3c4D5e/?igsh=x')['src']);
        $this->assertSame('https://www.tiktok.com/embed/v2/7301234567890123456', Sematan::dari('https://www.tiktok.com/@kemenpu/video/7301234567890123456')['src']);
        $this->assertStringStartsWith('https://www.facebook.com/plugins/video.php?', Sematan::dari('https://www.facebook.com/KemenPU/videos/123456789/')['src']);
        $this->assertSame('https://drive.google.com/file/d/1AbCdEfGhIjKlMnOp/preview', Sematan::dari('https://drive.google.com/file/d/1AbCdEfGhIjKlMnOp/view?usp=sharing')['src']);
        foreach (['javascript:alert(1)', 'https://evil.example/watch?v=dQw4w9WgXcQ', 'https://www.youtube.com/watch?v=<script>', 'https://x.com/a/status/1', ''] as $buruk) {
            $this->assertNull(Sematan::dari($buruk), $buruk);
        }
    }

    public function test_pengelola_menulis_berita_galeri_video_dan_pengguna_lain_membaca(): void
    {
        Storage::fake('public');
        $this->seed([ReferensiSeeder::class, PeranSeeder::class]);
        $psn = $this->buatPsn(['nama' => 'Bendungan Info']);
        $pmo = $this->buatPengguna('Tim Koordinasi/PMO');
        $this->actingAs($pmo);
        // PSN terkait dipilih lewat kotak pencarian nama/kode (combobox), PSN bawaan dari ?psn= ikut terisi.
        $this->get(route('info.create', ['psn' => $psn->id]))->assertOk()->assertSee('role="combobox"', false)->assertSee('Bendungan Info')
            ->assertSee('Ketik nama atau kode PSN');

        // Galeri tanpa foto ditolak; video dengan tautan tidak didukung ditolak.
        $this->post(route('info.store'), ['jenis' => 'GALERI', 'judul' => 'Galeri kosong', 'tanggal' => '2026-11-20', 'status' => 'TERBIT'])->assertSessionHasErrors('foto');
        $this->post(route('info.store'), ['jenis' => 'VIDEO', 'judul' => 'Video', 'tanggal' => '2026-11-20', 'status' => 'TERBIT', 'video_url' => 'https://evil.example/v.mp4'])->assertSessionHasErrors('video_url');

        $this->post(route('info.store'), ['jenis' => 'BERITA', 'judul' => 'Peresmian Bendungan', 'tanggal' => '2026-11-20', 'status' => 'TERBIT', 'psn_id' => $psn->id,
            'ringkasan' => 'Presiden meresmikan bendungan.', 'isi' => "Paragraf satu <script>alert(1)</script>\n\nParagraf dua https://pu.go.id/berita",
            'sampul' => UploadedFile::fake()->image('sampul.jpg', 1200, 675)])->assertRedirect();
        $berita = InfoKonten::where('judul', 'Peresmian Bendungan')->firstOrFail();
        $this->assertNotNull($berita->terbit_at);
        Storage::disk('public')->assertExists($berita->sampul_path);

        $this->post(route('info.store'), ['jenis' => 'GALERI', 'judul' => 'Galeri Kunjungan', 'tanggal' => '2026-11-21', 'status' => 'TERBIT',
            'foto' => [UploadedFile::fake()->image('a.jpg'), UploadedFile::fake()->image('b.png')]])->assertRedirect();
        $galeri = InfoKonten::where('judul', 'Galeri Kunjungan')->firstOrFail();
        $this->assertCount(2, $galeri->media);
        $this->post(route('info.store'), ['jenis' => 'VIDEO', 'judul' => 'Video Progres', 'tanggal' => '2026-11-22', 'status' => 'DRAF',
            'video_url' => 'https://youtu.be/dQw4w9WgXcQ'])->assertRedirect();
        $video = InfoKonten::where('judul', 'Video Progres')->firstOrFail();
        $this->assertSame(['YOUTUBE', 'https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ'], [$video->video_penyedia, $video->video_embed]);

        // Ubah galeri: hapus satu foto, beri keterangan, tambah satu.
        $m = $galeri->media->first();
        $this->put(route('info.update', $galeri), ['jenis' => 'GALERI', 'judul' => 'Galeri Kunjungan', 'tanggal' => '2026-11-21', 'status' => 'TERBIT',
            'hapus_media' => [$m->id], 'keterangan' => [$galeri->media->last()->id => 'Tim di lokasi'], 'foto' => [UploadedFile::fake()->image('c.webp')]])->assertRedirect();
        $this->assertSame(2, $galeri->media()->count());
        Storage::disk('public')->assertMissing($m->path);

        // Pengguna lain (Operator K/L): hanya yang terbit; isi aman (script di-escape), tautan dapat diklik.
        $this->actingAs($this->buatPengguna('Operator K/L', '07'));
        $this->get(route('info.index'))->assertOk()->assertSee('Peresmian Bendungan')->assertSee('Galeri Kunjungan')->assertDontSee('Video Progres')->assertDontSee('+ Tulis info');
        $this->get(route('info.show', $berita))->assertOk()->assertSee('Paragraf dua')->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('href="https://pu.go.id/berita"', false)->assertSee('PSN: Bendungan Info');
        $this->get(route('info.show', $video))->assertNotFound();
        $this->get(route('info.berkas', $berita))->assertOk();
        $this->get(route('info.media', $galeri->media()->first()->id))->assertOk();
        $this->get(route('info.create'))->assertForbidden();
        $this->post(route('info.store'), ['jenis' => 'BERITA', 'judul' => 'X', 'tanggal' => '2026-11-20', 'status' => 'TERBIT'])->assertForbidden();
        $this->get(route('info.index', ['psn' => $psn->id]))->assertOk()->assertSee('Peresmian Bendungan')->assertDontSee('Galeri Kunjungan');

        // Pengelola melihat draf, video tersemat; CSP mengizinkan iframe penyedia.
        $this->actingAs($pmo);
        $r = $this->get(route('info.show', $video))->assertOk()->assertSee('https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ', false)->assertSee('Draf');
        $this->assertStringContainsString('frame-src https://www.youtube-nocookie.com', (string) $r->headers->get('Content-Security-Policy'));
        $this->delete(route('info.destroy', $video))->assertRedirect(route('info.index'));
        $this->assertSoftDeleted('info_konten', ['id' => $video->id]);
        $this->assertDatabaseHas('audit_log', ['tabel' => 'info_konten', 'record_id' => $berita->id]);
    }
}
