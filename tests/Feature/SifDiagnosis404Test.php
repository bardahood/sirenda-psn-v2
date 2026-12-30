<?php

namespace Tests\Feature;

use App\Services\PsiHasilService;
use Tests\Support\SifTiruan;
use Tests\TestCase;

/** HTTP 404 saat kirim ke SIF: bedakan endpoint belum dipasang vs usulan tidak dapat diakses PMO. */
class SifDiagnosis404Test extends TestCase
{
    use SifTiruan;

    public function test_diagnosis_404_kirim_dan_psi_cek_kode(): void
    {
        $this->siapkanSif();
        $this->fakeSif([
            'GET /' => fn () => [200, [], ['total' => 1]],
            'GET /USL-20261012-0001' => fn () => [200, ['kode_usulan' => 'USL-20261012-0001', 'status' => 'under_review']],
            // Hanya /penilaian yang terpasang; body kosong ditolak validasi.
            'POST /USL-20261012-0001/penilaian' => fn () => [422, 'The skor pmo field is required.'],
        ]);
        $s = app(PsiHasilService::class);

        $this->assertStringContainsString('terbaca di SIF (status under_review)', $s->jelaskan404('USL-20261012-0001', 'KIRIM_PLENO'));
        $this->assertStringContainsString('POST /USL-20261012-0001/pleno tidak ditemukan', $s->jelaskan404('USL-20261012-0001', 'KIRIM_PLENO'));
        $this->assertStringContainsString('tidak lagi terlihat oleh PMO di SIF', $s->jelaskan404('USL-20261012-9999', 'KIRIM_PENILAIAN'));

        $this->artisan('psi:cek', ['--kode' => 'USL-20261012-0001'])
            ->expectsOutputToContain('status SIF: under_review')
            ->expectsOutputToContain('POST /penilaian: alamat tersedia (HTTP 422')
            ->expectsOutputToContain('endpoint belum dipasang di server SIF')
            ->assertFailed();
    }
}
