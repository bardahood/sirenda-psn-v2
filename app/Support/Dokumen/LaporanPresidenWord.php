<?php

namespace App\Support\Dokumen;

use App\Enums\StatusProgres;
use App\Models\PeriodeCutoff;

/**
 * Laporan Presiden versi Word (.docx), isi sama dengan resources/views/laporan/presiden/_isi.blade.php
 * agar dapat disunting sebelum dikirim. Peta gelembung hanya pada versi PDF/web; Word memuat tabel provinsi.
 */
final class LaporanPresidenWord
{
    private const WARNA = ['ON_TRACK' => '166534', 'BERISIKO' => '92400E', 'TERLAMBAT' => 'B91C1C', 'TANPA_DATA' => '475569'];

    /** @param  array  $d  LaporanPresidenService::susun */
    public static function buat(array $d, PeriodeCutoff $cutoff, ?PeriodeCutoff $sebelumnya, array $filter, array $cfg): string
    {
        $n = fn ($v, $dg = 1) => $v === null ? '–' : number_format((float) $v, $dg, ',', '.');
        $label = collect(StatusProgres::cases())->mapWithKeys(fn ($s) => [$s->value => $s->label()])->all();
        $status = fn (?string $s) => $s ? ['t' => '● '.($label[$s] ?? $s), 'b' => true, 'c' => self::WARNA[$s] ?? '334155'] : '–';
        $delta = function ($k, string $satuan = '') use ($n) {
            if (! $k || $k['sebelumnya'] === null) {
                return 'tidak ada pembanding';
            }
            $s = $k['nilai'] - $k['sebelumnya'];
            if (abs($s) < 0.05) {
                return 'sama dengan cut-off sebelumnya';
            }

            return ($s > 0 ? '+' : '').$n($s, abs($s - round($s)) < 0.05 ? 0 : 1).$satuan.' dari cut-off sebelumnya';
        };
        $kanan = fn ($v) => ['isi' => (string) $v, 'rata' => 'right'];
        $kecil = fn (?string $t) => $t ? ['t' => $t, 'sz' => 8.5, 'c' => '475569'] : '';
        $a = $d['angka'];
        $tanggal = $cutoff->tanggal_cutoff->translatedFormat('j F Y');
        $w = new DokumenWord;

        $w->paragraf(['t' => 'KEMENTERIAN PERENCANAAN PEMBANGUNAN NASIONAL/BAPPENAS', 'b' => true, 'sz' => 9, 'c' => '334155'], ['setelah' => 20]);
        $w->judul($cfg['judul']);
        $w->tabel([], [
            [['t' => 'Kepada', 'c' => '475569'], 'Yth. '.$cfg['kepada']],
            [['t' => 'Dari', 'c' => '475569'], $cfg['dari']],
            [['t' => 'Posisi data', 'c' => '475569'], "Cut-off {$tanggal}".($sebelumnya ? ' · pembanding '.$sebelumnya->tanggal_cutoff->translatedFormat('F Y') : '')],
            [['t' => 'Cakupan', 'c' => '475569'], $filter ? collect($filter)->map(fn ($v, $k) => "$k: $v")->implode('; ') : 'Seluruh PSN aktif'],
        ], [18, 82], ['garis' => 'FFFFFF']);

        // 1
        $w->judul('1. Pokok-Pokok Laporan', 2)->daftar($d['pokok']);
        $w->tabel([], [[
            ['isi' => ['baris' => [$kecil('PSN aktif'), ['t' => $n($a['total'], 0), 'b' => true, 'sz' => 15, 'c' => '0E2747'], $kecil($n($a['psn']['keluar'] ?? 0, 0).' PSN keluar tidak dihitung')]]],
            ['isi' => ['baris' => [$kecil('Indikasi pendanaan'), ['t' => 'Rp '.$n($a['investasi']['nilai'] ?? null).' T', 'b' => true, 'sz' => 15, 'c' => '0E2747'], $kecil($delta($a['investasi'], ' T'))]]],
            ['isi' => ['baris' => [$kecil('Realisasi anggaran '.$a['anggaran']['tahun']), ['t' => $a['anggaran']['persen'] === null ? '–' : $n($a['anggaran']['persen']).'%', 'b' => true, 'sz' => 15, 'c' => '0E2747'],
                $kecil('Rp '.$n($a['anggaran']['realisasi_triliun'], 2).' T dari pagu Rp '.$n($a['anggaran']['pagu_triliun'], 2).' T')]]],
            ['isi' => ['baris' => [$kecil('PSN kritis (terlambat/risiko tinggi)'), ['t' => $n($a['kritis']['nilai'] ?? null, 0), 'b' => true, 'sz' => 15, 'c' => '0E2747'], $kecil($delta($a['kritis']))]]],
        ]], [25, 25, 25, 25]);
        $runStatus = [$kecil('Status progres PSN aktif: ')];
        foreach ($a['status'] as $s) {
            array_push($runStatus, $status($s['kode']) + ['sz' => 8.5], $kecil(' '.$s['jumlah'].'   '));
        }
        $w->paragraf(array_merge($runStatus,
            [$kecil('· Progres fisik rata-rata '.$n($a['fisik']['realisasi_persen']).'% dari rencana '.$n($a['fisik']['rencana_persen']).'% ('.$a['fisik']['cakupan_psn'].' PSN berdata) · KP/RO tercapai '.$n($a['ro']['tercapai'], 0).' dari '.$n($a['ro']['total'], 0).'.')]));

        // 2
        $p = $d['peresmian'];
        $w->judul('2. PSN Selesai dan Siap Diresmikan', 2)
            ->paragraf("{$p['selesai_tahun_ini']} PSN selesai dengan target {$p['tahun']} dan {$p['siap']} PSN berprogres fisik ≥ {$p['ambang']}% yang dapat dipersiapkan peresmiannya. Secara kumulatif {$p['selesai']} PSN telah selesai dan {$p['sebagian']} beroperasi sebagian.");
        if ($p['daftar']) {
            $w->tabel(['No', 'PSN', 'K/L', 'Keterangan', ['isi' => 'Indikasi (Rp T)', 'rata' => 'right']],
                array_map(fn ($r, $i) => [(string) ($i + 1), ['isi' => ['baris' => [['t' => $r['nama'], 'b' => true], $kecil($r['kode'])]]], implode(', ', $r['kl']) ?: '–', $r['keterangan'],
                    $kanan($r['investasi_triliun'] > 0 ? $n($r['investasi_triliun'], 2) : '–')], $p['daftar'], array_keys($p['daftar'])),
                [5, 42, 25, 16, 12]);
        }

        // 3
        $k = $d['keputusan'];
        $w->judul('3. Isu yang Membutuhkan Keputusan Pimpinan', 2);
        if ($k['daftar']) {
            $w->tabel(['No', 'PSN', 'Permasalahan', 'Dukungan yang dibutuhkan', 'K/L · PIC'],
                array_map(fn ($r, $i) => [(string) ($i + 1),
                    ['isi' => ['baris' => array_values(array_filter([['t' => $r['psn_nama'], 'b' => true], $kecil($r['psn_kode']),
                        $r['psn_kritis'] ? ['t' => 'PSN kritis', 'b' => true, 'sz' => 8.5, 'c' => 'B91C1C'] : null,
                        $r['jalur_kritis'] ? ['t' => 'Jalur kritis', 'b' => true, 'sz' => 8.5] : null,
                        $r['tenggat'] ? ['t' => ($r['lewat_tenggat'] ? 'Lewat tenggat ' : 'Tenggat ').$r['tenggat'], 'sz' => 8.5, 'c' => $r['lewat_tenggat'] ? 'B91C1C' : '475569'] : null]))]],
                    $r['uraian'], (string) $r['dukungan'], ['isi' => ['baris' => [implode(', ', $r['kl']) ?: '–', $kecil($r['pic'])]]]], $k['daftar'], array_keys($k['daftar'])),
                [5, 22, 30, 28, 15]);
            $w->paragraf($kecil(count($k['daftar'])." dari {$k['jumlah']} isu terbuka pada {$k['psn']} PSN yang mencantumkan kebutuhan dukungan, paling banyak {$k['per_psn']} isu per PSN. Urutan: PSN kritis, KP/RO jalur kritis, lewat tenggat, lalu indikasi pendanaan terbesar."));
        } else {
            $w->paragraf('Tidak ada isu terbuka yang mencantumkan kebutuhan dukungan pada cut-off ini.');
        }

        // 4
        $w->judul('4. Hambatan Lintas Kementerian/Lembaga', 2);
        if ($d['lintas']['kategori']) {
            $w->tabel(['Kategori hambatan', ['isi' => 'Isu', 'rata' => 'right'], ['isi' => 'PSN', 'rata' => 'right'], ['isi' => 'PSN kritis', 'rata' => 'right'], ['isi' => 'K/L', 'rata' => 'right'], 'K/L dengan isu terbanyak'],
                array_map(fn ($r) => [[['t' => $r['label'], 'b' => true], $r['lintas'] ? ' (lintas K/L)' : ''], $kanan($r['isu']), $kanan($r['psn']), $kanan($r['psn_kritis']), $kanan($r['jumlah_kl']), implode('; ', $r['kl'])], $d['lintas']['kategori']),
                [24, 8, 8, 10, 7, 43]);
            $w->paragraf($kecil("Kategori ditentukan dari kata kunci uraian isu dan kebutuhan dukungan. Lintas K/L = dialami oleh ≥ {$cfg['lintas_kl_min']} K/L."));
        } else {
            $w->paragraf('Tidak ada isu terbuka.');
        }

        // 5
        $sel = fn ($r) => array_map(fn ($kode) => ['isi' => (string) ($r['sel'][$kode] ?: '·'), 'rata' => 'center'], array_keys($label));
        $t = $d['klaster']['total'];
        $w->judul('5. Status per Klaster', 2)->tabel(
            array_merge(['Klaster', ['isi' => 'PSN', 'rata' => 'right'], ['isi' => 'Rp T', 'rata' => 'right']], array_map(fn ($kode) => ['isi' => $status($kode), 'rata' => 'center'], array_keys($label)), [['isi' => 'Kritis', 'rata' => 'right'], ['isi' => 'Isu', 'rata' => 'right']]),
            array_merge(array_map(fn ($r) => array_merge([($r['koreksi'] ?? false) ? ['t' => $r['label'], 'i' => true, 'c' => '92400E'] : $r['label'], $kanan($r['jumlah']), $kanan($n($r['investasi_triliun'], 2))], $sel($r), [$kanan($r['kritis']), $kanan($r['isu'])]), $d['klaster']['baris']),
                [array_merge([['isi' => 'Total', 'tebal' => true], $kanan($t['jumlah']) + ['tebal' => true], $kanan($n($t['investasi_triliun'], 2)) + ['tebal' => true]], array_map(fn ($x) => $x + ['tebal' => true], $sel($t)), [$kanan($t['kritis']) + ['tebal' => true], $kanan($t['isu']) + ['tebal' => true]])]),
            [27, 7, 9, 11, 10, 11, 11, 7, 7]);

        // 6
        $pv = $d['provinsi'];
        $w->judul('6. Sebaran PSN per Provinsi', 2)->tabel(['Provinsi', ['isi' => 'PSN', 'rata' => 'right'], ['isi' => 'PSN kritis', 'rata' => 'right']],
            array_map(fn ($r) => [$r['label'], $kanan($r['jumlah']), $kanan($r['kritis'])], array_slice($pv['baris'], 0, 15)), [60, 20, 20]);
        $w->paragraf($kecil("PSN tersebar di {$pv['jumlah_provinsi']} provinsi; {$pv['nasional']} PSN berlingkup nasional. PSN multi-provinsi dihitung di setiap provinsinya. Peta gelembung tersedia pada versi PDF."));

        // 7
        foreach ($d['lampiran']['daftar'] as $i => $r) {
            $w->gantiHalaman()->judul('Lampiran '.($i + 1).'. '.$r['nama'], 2)
                ->paragraf($kecil('PSN prioritas: '.implode(' · ', $r['alasan']).' · indikasi pendanaan Rp '.$n($r['investasi_triliun'], 2).' T'));
            $w->tabel([], [
                [$kecil('Kode PSN'), $r['kode'] ?? '–'], [$kecil('Klaster'), $r['klaster'] ?? '–'], [$kecil('K/L pengampu'), implode(', ', $r['kl']) ?: '–'],
                [$kecil('Penanggung jawab'), implode('; ', $r['penanggung_jawab']) ?: '–'], [$kecil('Lokasi'), implode(', ', $r['lokasi']) ?: '–'],
                [$kecil('Status PSN'), ($r['status_psn'] ?? '–').' · target selesai '.($r['tahun_selesai'] ?? '–')],
            ], [22, 78], ['garis' => 'E2E8F0']);
            $w->judul("Kinerja s.d. {$tanggal}", 3)->tabel(
                ['Rencana fisik', 'Realisasi', 'Deviasi', 'Status', 'Pagu '.$a['anggaran']['tahun'], 'Realisasi anggaran', 'Risiko residual', 'Pembaruan'],
                [[$r['rencana'] === null ? '–' : $n($r['rencana']).'%', $r['realisasi'] === null ? '–' : $n($r['realisasi']).'%', $r['deviasi'] === null ? '–' : $n($r['deviasi']).' pp', $status($r['status_progres']),
                    $r['pagu_miliar'] === null ? '–' : 'Rp '.$n($r['pagu_miliar'], 2).' M',
                    ($r['realisasi_anggaran_miliar'] === null ? '–' : 'Rp '.$n($r['realisasi_anggaran_miliar'], 2).' M').($r['serapan_persen'] !== null ? ' ('.$n($r['serapan_persen']).'%)' : ''),
                    $r['risiko'] ?? '–', $r['pembaruan'] ?? '–']],
                [11, 11, 10, 13, 13, 16, 13, 13]);
            $w->judul('Permasalahan dan dukungan yang dibutuhkan', 3);
            if ($r['isu']) {
                $w->tabel(['No', 'Permasalahan', 'Dukungan yang dibutuhkan', 'PIC · tenggat'],
                    array_map(fn ($x, $j) => [(string) ($j + 1), [$x['uraian'], $x['jalur_kritis'] ? ['t' => ' (jalur kritis)', 'b' => true] : ''], $x['dukungan'] ?? '–', ['isi' => ['baris' => [$x['pic'] ?? '–', $kecil($x['tenggat'])]]]], $r['isu'], array_keys($r['isu'])),
                    [5, 45, 35, 15]);
                if ($r['isu_lain']) {
                    $w->paragraf($kecil("Dan {$r['isu_lain']} isu terbuka lainnya (lihat menu Risiko & Isu)."));
                }
            } else {
                $w->paragraf('Belum ada isu terbuka yang tercatat. Mohon K/L melengkapi isu dan kebutuhan dukungan di SIRENDA.');
            }
        }
        if ($d['lampiran']['jumlah_kritis'] > count($d['lampiran']['daftar'])) {
            $w->paragraf($kecil('Lampiran memuat '.count($d['lampiran']['daftar'])." dari {$d['lampiran']['jumlah_kritis']} PSN kritis dengan indikasi pendanaan terbesar."));
        }

        return $w->simpan();
    }
}
