<?php

namespace App\Support\Dokumen;

use App\Enums\StatusProgres;

/**
 * Laporan Semester PSN versi Word (.docx), isi sama dengan resources/views/laporan/semester/_isi.blade.php
 * agar dapat disunting sebelum dikirim. Grafik tren hanya pada versi PDF/web; Word memuat tabel bulanannya.
 */
final class LaporanSemesterWord
{
    private const WARNA = ['ON_TRACK' => '166534', 'BERISIKO' => '92400E', 'TERLAMBAT' => 'B91C1C', 'TANPA_DATA' => '475569'];

    private const PENILAIAN = ['MEMBAIK' => ['Membaik', '166534'], 'TETAP' => ['Tetap', '475569'], 'MEMBURUK' => ['Memburuk', 'B91C1C']];

    /** @param  array  $d  LaporanSemesterService::susun */
    public static function buat(array $d, array $filter, array $cfg): string
    {
        $n = fn ($v, $dg = 1) => $v === null ? '–' : number_format((float) $v, $dg, ',', '.');
        $tanda = fn ($v, $dg) => $v === null ? '–' : ($v > 0 ? '+' : '').$n($v, $dg);
        $label = collect(StatusProgres::cases())->mapWithKeys(fn ($s) => [$s->value => $s->label()])->all();
        $status = fn (?string $s) => $s ? ['t' => '● '.($label[$s] ?? $s), 'b' => true, 'c' => self::WARNA[$s] ?? '334155'] : '–';
        $nilai = fn (?string $p) => $p ? ['t' => '● '.self::PENILAIAN[$p][0], 'b' => true, 'c' => self::PENILAIAN[$p][1]] : '';
        $nilaiSatuan = fn ($v, array $r) => $v === null ? '–' : $n($v, $r['desimal']).($r['satuan'] === '%' ? '%' : ' '.$r['satuan']);
        $kanan = fn ($v) => ['isi' => (string) $v, 'rata' => 'right'];
        $kecil = fn (?string $t) => $t ? ['t' => $t, 'sz' => 8.5, 'c' => '475569'] : '';
        $per = $d['periode'];
        $p = $d['perubahan'];
        $i = $d['isu'];
        $w = new DokumenWord;

        $w->paragraf(['t' => 'KEMENTERIAN PERENCANAAN PEMBANGUNAN NASIONAL/BAPPENAS', 'b' => true, 'sz' => 9, 'c' => '334155'], ['setelah' => 20]);
        $w->judul($cfg['judul'].' · '.$per['label']);
        $w->tabel([], [
            [['t' => 'Periode', 'c' => '475569'], $per['mulai'].' – '.$per['selesai']],
            [['t' => 'Posisi data', 'c' => '475569'], "Cut-off {$per['akhir_tanggal']} ({$per['jumlah_cutoff']} cut-off bulanan dalam semester)".($per['lengkap'] ? '' : ' · semester berjalan, angka sementara')],
            [['t' => 'Pembanding', 'c' => '475569'], $per['pembanding_tanggal'] ? "Cut-off {$per['pembanding_tanggal']} (akhir semester sebelumnya)" : 'Belum ada cut-off sebelum semester ini'],
            [['t' => 'Cakupan', 'c' => '475569'], $filter ? collect($filter)->map(fn ($v, $k) => "$k: $v")->implode('; ') : 'Seluruh PSN aktif'],
            [['t' => 'Penyusun', 'c' => '475569'], $cfg['penyusun']],
        ], [18, 82], ['garis' => 'FFFFFF']);

        $w->judul('1. Pokok-Pokok Laporan', 2)->daftar($d['pokok']);

        $w->judul('2. Kinerja Utama Semester', 2)->tabel(
            ['Indikator', ['isi' => 'Awal semester', 'rata' => 'right'], ['isi' => 'Akhir semester', 'rata' => 'right'], ['isi' => 'Perubahan', 'rata' => 'right'], 'Penilaian'],
            array_map(fn ($r) => [$r['label'],
                $kanan($nilaiSatuan($r['awal'], $r)),
                $kanan($nilaiSatuan($r['akhir'], $r)) + ['tebal' => true],
                $kanan($r['selisih'] === null ? '–' : $tanda($r['selisih'], $r['desimal']).' '.($r['satuan'] === '%' ? 'pp' : $r['satuan'])),
                $nilai($r['penilaian'])], $d['angka']),
            [38, 16, 16, 15, 15]);

        $w->judul('3. Perkembangan Bulanan', 2)->tabel(
            ['Cut-off', ['isi' => 'Rencana fisik', 'rata' => 'right'], ['isi' => 'Realisasi fisik', 'rata' => 'right'], ['isi' => 'Deviasi', 'rata' => 'right'],
                ['isi' => 'Realisasi anggaran', 'rata' => 'right'], ['isi' => 'PSN kritis', 'rata' => 'right'], ['isi' => 'PSN melapor', 'rata' => 'right']],
            array_map(fn ($t) => [$t['bulan'], $kanan($t['rencana'] === null ? '–' : $n($t['rencana']).'%'), $kanan($t['realisasi'] === null ? '–' : $n($t['realisasi']).'%'),
                $kanan($t['deviasi'] === null ? '–' : $tanda($t['deviasi'], 1).' pp'), $kanan($t['serapan'] === null ? '–' : $n($t['serapan']).'%'),
                $kanan($n($t['kritis'], 0)), $kanan($t['melapor'].' / '.$t['total'])], $d['tren']),
            [16, 14, 14, 12, 16, 12, 16]);

        $w->judul('4. Perubahan Status PSN', 2)->paragraf("Dibanding akhir semester sebelumnya: {$p['jumlah']['MEMBAIK']} PSN membaik, {$p['jumlah']['TETAP']} tetap, {$p['jumlah']['MEMBURUK']} memburuk; "
            ."{$p['jumlah']['TIDAK_TERBANDING']} PSN tidak terbanding (Tanpa Data di salah satu posisi) dan {$p['jumlah']['BARU']} PSN baru tercatat aktif. "
            ."{$p['masuk_kritis']} PSN masuk dan {$p['keluar_kritis']} PSN keluar dari kategori kritis (K4).");
        foreach ([['memburuk', 'PSN dengan status memburuk', 'jumlah_memburuk'], ['membaik', 'PSN dengan status membaik', 'jumlah_membaik']] as [$kunci, $judul, $jumlah]) {
            $w->judul($judul, 3);
            if (! $p[$kunci]) {
                $w->paragraf('Tidak ada.');

                continue;
            }
            $w->tabel(['No', 'PSN', 'Klaster', 'Awal', 'Akhir', ['isi' => 'Realisasi fisik', 'rata' => 'right'], ['isi' => 'Deviasi', 'rata' => 'right']],
                array_map(fn ($r, $x) => [(string) ($x + 1), ['isi' => ['baris' => [['t' => $r['nama'], 'b' => true], $kecil($r['kode'])]]], $r['klaster'] ?? '–',
                    $status($r['status_awal']), $status($r['status_akhir']),
                    $kanan(($r['realisasi_akhir'] === null ? '–' : $n($r['realisasi_akhir']).'%').($r['kenaikan_fisik'] !== null ? ' ('.$tanda($r['kenaikan_fisik'], 1).' pp)' : '')),
                    $kanan($r['deviasi_akhir'] === null ? '–' : $tanda($r['deviasi_akhir'], 1).' pp')], $p[$kunci], array_keys($p[$kunci])),
                [5, 33, 16, 12, 12, 12, 10]);
            if ($p[$jumlah] > count($p[$kunci])) {
                $w->paragraf($kecil('Ditampilkan '.count($p[$kunci])." dari {$p[$jumlah]} PSN; daftar lengkap pada lampiran Excel."));
            }
        }
        $w->judul('PSN yang selesai pada semester ini', 3);
        if ($p['selesai']) {
            $w->tabel(['No', 'PSN', 'Klaster', 'Status PSN', ['isi' => 'Indikasi (Rp T)', 'rata' => 'right']],
                array_map(fn ($r, $x) => [(string) ($x + 1), ['isi' => ['baris' => [['t' => $r['nama'], 'b' => true], $kecil($r['kode'])]]], $r['klaster'] ?? '–', (string) $r['status_psn'],
                    $kanan($r['investasi_triliun'] > 0 ? $n($r['investasi_triliun'], 2) : '–')], $p['selesai'], array_keys($p['selesai'])),
                [5, 43, 20, 20, 12]);
        } else {
            $w->paragraf('Belum ada PSN yang berubah status menjadi selesai pada semester ini.');
        }

        $sel = fn ($r) => array_map(fn ($kode) => ['isi' => (string) ($r['sel'][$kode] ?: '·'), 'rata' => 'center'], array_keys($label));
        $baris = fn ($r, bool $tebal = false) => array_map(fn ($x) => $tebal ? (is_array($x) && isset($x['isi']) ? $x : ['isi' => $x]) + ['tebal' => true] : $x, array_merge(
            [($r['koreksi'] ?? false) ? ['t' => $r['label'], 'i' => true, 'c' => '92400E'] : $r['label'], $kanan($r['jumlah'])], $sel($r),
            [$kanan($r['fisik'] === null ? '–' : $n($r['fisik']).'%'), $kanan($r['serapan'] === null ? '–' : $n($r['serapan']).'%'), $kanan($r['membaik']), $kanan($r['memburuk']), $kanan($r['kritis'])]));
        $w->judul('5. Kinerja per Klaster', 2)->tabel(
            array_merge(['Klaster', ['isi' => 'PSN', 'rata' => 'right']], array_map(fn ($kode) => ['isi' => $status($kode), 'rata' => 'center'], array_keys($label)),
                [['isi' => 'Fisik', 'rata' => 'right'], ['isi' => 'Anggaran', 'rata' => 'right'], ['isi' => 'Membaik', 'rata' => 'right'], ['isi' => 'Memburuk', 'rata' => 'right'], ['isi' => 'Kritis', 'rata' => 'right']]),
            array_merge(array_map(fn ($r) => $baris($r), $d['klaster']['baris']), [$baris($d['klaster']['total'], true)]),
            [20, 6, 9, 9, 9, 9, 8, 9, 7, 8, 6]);

        $w->judul('6. Isu dan Hambatan', 2)->paragraf("Selama semester tercatat {$i['baru']} isu baru dan {$i['selesai']} isu diselesaikan. Saat laporan dibuat ({$i['per_tanggal']}) masih terdapat {$i['terbuka']} isu terbuka pada {$i['psn_terbuka']} PSN, "
            ."{$i['lewat_tenggat']} di antaranya melewati tenggat. Tingkat penyelesaian isu: ".($i['penyelesaian_persen'] === null ? '–' : $n($i['penyelesaian_persen']).'%').'.');
        if ($i['kategori']) {
            $w->tabel(['Kategori hambatan', ['isi' => 'Isu baru', 'rata' => 'right'], ['isi' => 'Diselesaikan', 'rata' => 'right'], ['isi' => 'Masih terbuka', 'rata' => 'right'], ['isi' => 'PSN terdampak', 'rata' => 'right']],
                array_map(fn ($r) => [$r['label'], $kanan($r['baru']), $kanan($r['selesai']), $kanan($r['terbuka']), $kanan($r['psn'])], $i['kategori']), [44, 14, 14, 14, 14]);
        }

        $r = $d['risiko'];
        $kol = array_keys($r['akhir']);
        $w->judul('7. Profil Risiko PSN', 2)->tabel(
            array_merge(['Risiko residual tertinggi per PSN'], array_map(fn ($l) => ['isi' => $l, 'rata' => 'right'], $kol)),
            [array_merge(['Awal semester'], array_map(fn ($l) => $kanan($r['awal'] === null ? '–' : $r['awal'][$l]), $kol)),
                array_merge([['isi' => 'Akhir semester', 'tebal' => true]], array_map(fn ($l) => $kanan($r['akhir'][$l]) + ['tebal' => true], $kol))],
            [30, 14, 14, 14, 14, 14]);
        $w->paragraf($kecil('Seluruh angka dibaca dari snapshot cut-off terbit (sama dengan dashboard pada cut-off yang sama). Data per PSN tersedia pada lampiran Excel Laporan Semester.'));

        return $w->simpan();
    }
}
