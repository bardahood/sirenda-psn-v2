<?php

namespace App\Support\Dokumen;

/**
 * Grafik garis sederhana (SVG statis) untuk laporan cetak: sumbu Y 0–100%, satu titik per bulan,
 * maksimal dua seri dengan palet tervalidasi. Dipakai sebagai data URI <img> agar sama di web dan dompdf.
 */
final class GrafikGaris
{
    public const WARNA = ['#2a78d6', '#eb6834'];

    /**
     * @param  string[]  $label  label sumbu X
     * @param  array<int, array{nama:string, nilai:array<int, ?float>}>  $seri
     */
    public static function svg(array $label, array $seri, int $lebar = 640, int $tinggi = 200): string
    {
        $e = fn (string $s) => htmlspecialchars($s, ENT_XML1 | ENT_QUOTES, 'UTF-8');
        [$kiri, $kanan, $atas, $bawah] = [60, 36, 22, 24];
        $w = $lebar - $kiri - $kanan;
        $h = $tinggi - $atas - $bawah;
        $n = max(1, count($label));
        $x = fn (int $i) => round($kiri + ($n === 1 ? $w / 2 : $w * $i / ($n - 1)), 1);
        $y = fn (float $v) => round($atas + $h * (1 - max(0, min(100, $v)) / 100), 1);

        $o = [sprintf('<svg xmlns="http://www.w3.org/2000/svg" width="%d" height="%d" viewBox="0 0 %d %d" font-family="DejaVu Sans, Arial, sans-serif" font-size="10">', $lebar, $tinggi, $lebar, $tinggi)];
        $o[] = sprintf('<rect width="%d" height="%d" fill="#ffffff"/>', $lebar, $tinggi);
        foreach ([0, 25, 50, 75, 100] as $g) {
            $o[] = sprintf('<line x1="%d" y1="%s" x2="%d" y2="%s" stroke="%s" stroke-width="1"/>', $kiri, $y($g), $kiri + $w, $y($g), $g === 0 ? '#94a3b8' : '#e2e8f0');
            $o[] = sprintf('<text x="%d" y="%s" text-anchor="end" fill="#64748b">%d%%</text>', $kiri - 4, $y($g) + 3, $g);
        }
        foreach ($label as $i => $l) {
            $o[] = sprintf('<text x="%s" y="%d" text-anchor="middle" fill="#475569">%s</text>', $x($i), $tinggi - 8, $e($l));
        }
        $lx = $kiri;
        foreach (array_values($seri) as $k => $s) {
            $warna = self::WARNA[$k % 2];
            $titik = [];
            foreach (array_values($s['nilai']) as $i => $v) {
                if ($v !== null) {
                    $titik[] = [$x($i), $y((float) $v), (float) $v];
                }
            }
            if (count($titik) > 1) {
                $o[] = sprintf('<polyline fill="none" stroke="%s" stroke-width="2" points="%s"/>', $warna, implode(' ', array_map(fn ($t) => $t[0].','.$t[1], $titik)));
            }
            foreach ($titik as $t) {
                $o[] = sprintf('<circle cx="%s" cy="%s" r="3" fill="%s"/>', $t[0], $t[1], $warna);
                $o[] = sprintf('<text x="%s" y="%s" text-anchor="middle" fill="%s" font-size="9">%s</text>', $t[0], $t[1] + ($k === 0 ? -6 : 13), $warna, number_format($t[2], 1, ',', '.'));
            }
            // Legenda di atas plot.
            $o[] = sprintf('<rect x="%d" y="5" width="10" height="10" rx="2" fill="%s"/><text x="%d" y="14" fill="#334155">%s</text>', $lx, $warna, $lx + 14, $e($s['nama']));
            $lx += 24 + (int) (mb_strlen($s['nama']) * 6);
        }
        $o[] = '</svg>';

        return implode('', $o);
    }

    public static function dataUri(array $label, array $seri, int $lebar = 640, int $tinggi = 200): string
    {
        return 'data:image/svg+xml;base64,'.base64_encode(self::svg($label, $seri, $lebar, $tinggi));
    }
}
