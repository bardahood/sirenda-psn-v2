<?php

namespace Tests\Unit;

use App\Support\Legacy\LegacyImporter;
use Tests\TestCase;

/** Klaster PSN di luar 14 klaster resmi dikoreksi dari prefiks kode PSN dan dicatat di laporan ETL. */
class LegacyKlasterTest extends TestCase
{
    public function test_klaster_di_luar_daftar_resmi_dibaca_dari_kode_psn(): void
    {
        $imp = app(LegacyImporter::class);
        $klaster = fn (string $klaster, string $kode) => (fn () => $this->klasterPsn((object) ['id' => 1, 'klaster' => $klaster, 'kode_psn' => $kode]))->call($imp);

        $this->assertSame('R.6', $klaster('R.6', 'R.6-2026.1-30'));
        $this->assertSame('R.6', $klaster('1', 'R.6-2026.1-30'));
        $this->assertSame('DP', $klaster('3', 'DP.3-2026.1-13'));
        $this->assertSame('R.10', $klaster('R.14', 'R.10-2026.1-29'));
        $this->assertSame('R.14', $klaster('R.14', '-2026.1-01'));   // tidak dapat dibaca: kode asli, dicatat

        $laporan = (fn () => $this->laporan)->call($imp);
        $this->assertCount(4, $laporan['peringatan']['klaster_koreksi']);
        $this->assertStringContainsString('mohon dikoreksi di SIRENDA', $laporan['peringatan']['klaster_koreksi'][3]);
    }
}
