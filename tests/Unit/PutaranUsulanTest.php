<?php

namespace Tests\Unit;

use App\Models\UsulanPsi;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/** Pleno berulang (catatan 29 Des butir 3): kapan usulan PSI masuk putaran baru. */
class PutaranUsulanTest extends TestCase
{
    private function psi(array $asli): UsulanPsi
    {
        $p = new UsulanPsi;
        $p->setRawAttributes($asli + ['putaran' => 1], true);

        return $p;
    }

    public function test_putaran_baru_hanya_setelah_hasil_terkirim_dan_diajukan_ulang(): void
    {
        Carbon::setTestNow('2026-12-30 10:00:00');
        $kirim = '2026-12-01 08:00:00';

        // Belum terkirim: tidak ada putaran baru.
        $this->assertFalse($this->psi(['kirim_status' => 'BELUM', 'kirim_terakhir_at' => $kirim])->mulaiPutaranBaruBila('submitted', '2026-12-20'));
        // Terkirim, tanggal pengajuan tidak berubah dan status bukan dari revisi: tetap.
        $this->assertFalse($this->psi(['kirim_status' => 'TERKIRIM', 'kirim_terakhir_at' => $kirim, 'status_sif' => 'pmo_assessed'])->mulaiPutaranBaruBila('pmo_assessed', '2026-11-01'));

        // Tanggal pengajuan SIF lebih baru dari kiriman terakhir -> putaran 2.
        $p = $this->psi(['kirim_status' => 'TERKIRIM', 'kirim_terakhir_at' => $kirim, 'status_sif' => 'pmo_assessed']);
        $this->assertTrue($p->mulaiPutaranBaruBila('submitted', '2026-12-20T09:00:00+07:00'));
        $this->assertSame([2, 'BELUM'], [$p->putaran, $p->kirim_status]);
        $this->assertSame('2026-12-30 10:00:00', $p->putaran_mulai_at->toDateTimeString());

        // Sinkron status saja: revision_needed -> submitted -> putaran berikutnya.
        $p = $this->psi(['kirim_status' => 'TERKIRIM', 'kirim_terakhir_at' => $kirim, 'status_sif' => 'revision_needed', 'putaran' => 2]);
        $this->assertTrue($p->mulaiPutaranBaruBila('submitted', null));
        $this->assertSame(3, $p->putaran);
        Carbon::setTestNow();
    }
}
