<?php

namespace App\Support\Dokumen;

/**
 * Peta gelembung sebaran PSN per provinsi (SVG statis, tanpa ubin/peta dasar) untuk laporan cetak:
 * titik pusat provinsi (ref_wilayah.lat/lng) diproyeksikan ekuirektangular pada kotak wilayah Indonesia.
 * Luas gelembung sebanding jumlah PSN; lingkaran merah di dalamnya sebanding PSN kritis (K4).
 * Dipakai sebagai data URI <img> sehingga tampil sama di web dan dompdf.
 */
final class PetaGelembung
{
    private const BUJUR = [94.5, 141.5];

    private const LINTANG = [6.5, -11.5];

    private const SKALA = 16; // piksel per derajat

    private const BIRU = '#2a78d6';

    private const MERAH = '#c62828';

    /** @param  array<int, array{label:string, lat:?float, lng:?float, jumlah:int, kritis:int}>  $baris */
    public static function svg(array $baris, int $labelTop = 8): string
    {
        $w = (self::BUJUR[1] - self::BUJUR[0]) * self::SKALA;
        $h = (self::LINTANG[0] - self::LINTANG[1]) * self::SKALA;
        $x = fn (float $lng) => round(($lng - self::BUJUR[0]) * self::SKALA, 1);
        $y = fn (float $lat) => round((self::LINTANG[0] - $lat) * self::SKALA, 1);
        $e = fn (string $s) => htmlspecialchars($s, ENT_XML1 | ENT_QUOTES, 'UTF-8');

        $o = [];
        $o[] = sprintf('<svg xmlns="http://www.w3.org/2000/svg" width="%d" height="%d" viewBox="0 0 %d %d" font-family="DejaVu Sans, Arial, sans-serif">', $w, $h + 22, $w, $h + 22);
        $o[] = sprintf('<rect x="0" y="0" width="%d" height="%d" fill="#f4f7fb" stroke="#d5deea"/>', $w, $h);
        for ($g = 95; $g <= 140; $g += 5) {
            $o[] = sprintf('<line x1="%s" y1="0" x2="%s" y2="%d" stroke="#e3e9f2" stroke-width="1"/>', $x($g), $x($g), $h);
        }
        for ($g = 5; $g >= -10; $g -= 5) {
            $o[] = sprintf('<line x1="0" y1="%s" x2="%d" y2="%s" stroke="%s" stroke-width="1"/>', $y($g), $w, $y($g), $g === 0 ? '#cbd6e4' : '#e3e9f2');
        }
        $o[] = sprintf('<text x="4" y="%s" font-size="9" fill="#8a97a8">Khatulistiwa</text>', $y(0) - 3);

        $titik = array_values(array_filter($baris, fn ($b) => $b['lat'] !== null && $b['lng'] !== null && $b['jumlah'] > 0));
        $label = array_slice(array_column($titik, 'label'), 0, $labelTop); // baris sudah urut jumlah menurun
        usort($titik, fn ($a, $b) => [$b['jumlah'], $a['label']] <=> [$a['jumlah'], $b['label']]); // besar digambar dulu

        foreach ($titik as $t) {
            $cx = $x($t['lng']);
            $cy = $y($t['lat']);
            $r = round(3 + 2.6 * sqrt($t['jumlah']), 1);
            $o[] = sprintf('<circle cx="%s" cy="%s" r="%s" fill="%s" fill-opacity="0.28" stroke="%s" stroke-width="1"/>', $cx, $cy, $r, self::BIRU, self::BIRU);
            if ($t['kritis'] > 0) {
                $rk = max(2.0, round($r * sqrt($t['kritis'] / $t['jumlah']), 1));
                $o[] = sprintf('<circle cx="%s" cy="%s" r="%s" fill="%s" fill-opacity="0.85"/>', $cx, $cy, $rk, self::MERAH);
            }
        }

        // Label provinsi terbanyak; label yang bertabrakan dicoba di sisi kiri, lalu dilewati (tercantum di tabel).
        $kotak = [];
        foreach ($titik as $t) {
            if (! in_array($t['label'], $label, true)) {
                continue;
            }
            $teks = self::singkat($t['label']).' ('.$t['jumlah'].')';
            $lebar = mb_strlen($teks) * 5.6;
            $cx = $x($t['lng']);
            $cy = $y($t['lat']);
            $r = 3 + 2.6 * sqrt($t['jumlah']);
            foreach ([$cx + $r + 2, $cx - $r - 2 - $lebar] as $lx) {
                $b = [$lx, $cy - 8, $lx + $lebar, $cy + 4];
                $tabrak = $lx < 0 || $b[2] > $w || collect($kotak)->contains(fn ($k) => $b[0] < $k[2] && $b[2] > $k[0] && $b[1] < $k[3] && $b[3] > $k[1]);
                if (! $tabrak) {
                    $kotak[] = $b;
                    $o[] = sprintf('<text x="%s" y="%s" font-size="9.5" fill="#0e2747">%s</text>', round($lx, 1), $cy + 3, $e($teks));
                    break;
                }
            }
        }

        $ly = $h + 15;
        $o[] = sprintf('<circle cx="8" cy="%s" r="5" fill="%s" fill-opacity="0.28" stroke="%s"/>', $ly - 3, self::BIRU, self::BIRU);
        $o[] = sprintf('<text x="17" y="%s" font-size="9.5" fill="#334155">Jumlah PSN per provinsi (luas gelembung)</text>', $ly);
        $o[] = sprintf('<circle cx="262" cy="%s" r="4" fill="%s"/>', $ly - 3, self::MERAH);
        $o[] = sprintf('<text x="271" y="%s" font-size="9.5" fill="#334155">PSN kritis: terlambat atau risiko tinggi</text>', $ly);
        $o[] = '</svg>';

        return implode('', $o);
    }

    public static function dataUri(array $baris, int $labelTop = 8): string
    {
        return 'data:image/svg+xml;base64,'.base64_encode(self::svg($baris, $labelTop));
    }

    private static function singkat(string $nama): string
    {
        return preg_replace(['/^Daerah Khusus Ibukota\s+/i', '/^Daerah Istimewa\s+/i', '/^Kepulauan\s+/i'], ['DKI ', 'DI ', 'Kep. '], $nama);
    }
}
