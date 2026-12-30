<?php

namespace App\Support;

/**
 * Jendela nomor halaman untuk paginasi. Algoritme yang sama ada di
 * resources/js/paginasi.js agar paginasi server dan Alpine tampil identik.
 */
class Paginasi
{
    /**
     * @return list<int|string> nomor halaman, '…' untuk celah
     */
    public static function daftar(int $sekarang, int $terakhir): array
    {
        if ($terakhir <= 7) {
            return $terakhir < 1 ? [] : range(1, $terakhir);
        }

        $set = [1, $terakhir, $sekarang - 1, $sekarang, $sekarang + 1];
        if ($sekarang <= 4) {
            $set = array_merge($set, [2, 3, 4, 5]);
        }
        if ($sekarang >= $terakhir - 3) {
            $set = array_merge($set, range($terakhir - 4, $terakhir - 1));
        }
        $set = array_values(array_unique(array_filter($set, fn ($h) => $h >= 1 && $h <= $terakhir)));
        sort($set);

        $hasil = [];
        foreach ($set as $i => $h) {
            if ($i > 0) {
                $selisih = $h - $set[$i - 1];
                if ($selisih === 2) {
                    $hasil[] = $h - 1;
                } elseif ($selisih > 2) {
                    $hasil[] = '…';
                }
            }
            $hasil[] = $h;
        }

        return $hasil;
    }
}
