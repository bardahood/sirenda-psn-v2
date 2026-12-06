<?php

namespace App\Support\Dokumen;

use RuntimeException;
use ZipArchive;

/**
 * Penulis .docx sederhana (WordprocessingML murni lewat ZipArchive, tanpa pustaka tambahan):
 * judul, paragraf dengan run tebal/warna, daftar bernomor, tabel berbingkai, dan ganti halaman.
 * Cukup untuk laporan tabel yang tetap dapat disunting di Microsoft Word / LibreOffice.
 *
 * Run: string, atau ['t' => teks, 'b' => tebal, 'i' => miring, 'c' => warna hex, 'sz' => ukuran pt].
 */
final class DokumenWord
{
    private array $body = [];

    public function __construct(private string $font = 'Arial', private float $ukuran = 10, private bool $lanskap = false) {}

    public function judul(string $teks, int $tingkat = 1): self
    {
        $this->body[] = '<w:p><w:pPr><w:pStyle w:val="Judul'.$tingkat.'"/></w:pPr>'.$this->run($teks).'</w:p>';

        return $this;
    }

    /** @param  string|array  $run  satu run atau daftar run */
    public function paragraf(string|array $run, array $o = []): self
    {
        $ppr = '<w:pPr><w:spacing w:before="0" w:after="'.($o['setelah'] ?? 80).'"/>'.(isset($o['rata']) ? '<w:jc w:val="'.$o['rata'].'"/>' : '').'</w:pPr>';
        $this->body[] = '<w:p>'.$ppr.$this->runs($run).'</w:p>';

        return $this;
    }

    /** Daftar bernomor manual (1., 2., …) dengan inden gantung. */
    public function daftar(array $butir): self
    {
        foreach (array_values($butir) as $i => $b) {
            $this->body[] = '<w:p><w:pPr><w:spacing w:before="0" w:after="40"/><w:ind w:left="360" w:hanging="300"/></w:pPr>'
                .$this->runs(array_merge([($i + 1).'.'."\t"], is_array($b) && ! isset($b['t']) ? $b : [$b])).'</w:p>';
        }

        return $this;
    }

    /**
     * @param  array  $kepala  sel kepala (run)
     * @param  array  $baris  baris → sel (run), sel boleh ['isi' => run, 'rata' => 'right', 'tebal' => true]
     * @param  array  $lebar  persen lebar kolom (jumlah 100)
     */
    public function tabel(array $kepala, array $baris, array $lebar = [], array $o = []): self
    {
        $kolom = max(count($kepala), $baris ? max(array_map('count', $baris)) : 0);
        $lebar = $lebar ?: array_fill(0, $kolom, round(100 / max(1, $kolom), 2));
        $total = $this->lanskap ? 14400 : 9638; // twip lebar area tulis
        $grid = implode('', array_map(fn ($p) => '<w:gridCol w:w="'.(int) ($total * $p / 100).'"/>', $lebar));
        $x = '<w:tbl><w:tblPr><w:tblW w:w="5000" w:type="pct"/><w:tblLayout w:type="fixed"/>'
            .'<w:tblBorders>'.implode('', array_map(fn ($s) => '<w:'.$s.' w:val="single" w:sz="4" w:space="0" w:color="'.($o['garis'] ?? 'CBD5E1').'"/>', ['top', 'left', 'bottom', 'right', 'insideH', 'insideV'])).'</w:tblBorders>'
            .'<w:tblCellMar><w:top w:w="30" w:type="dxa"/><w:left w:w="70" w:type="dxa"/><w:bottom w:w="30" w:type="dxa"/><w:right w:w="70" w:type="dxa"/></w:tblCellMar></w:tblPr>'
            .'<w:tblGrid>'.$grid.'</w:tblGrid>';
        if ($kepala) {
            $x .= '<w:tr><w:trPr><w:tblHeader/></w:trPr>'.implode('', array_map(fn ($s, $i) => $this->sel(is_array($s) && isset($s['isi']) ? $s : ['isi' => $s], $lebar[$i] ?? null, $total, true), $kepala, array_keys($kepala))).'</w:tr>';
        }
        foreach ($baris as $b) {
            $x .= '<w:tr><w:trPr><w:cantSplit/></w:trPr>'.implode('', array_map(fn ($s, $i) => $this->sel(is_array($s) && array_key_exists('isi', $s) ? $s : ['isi' => $s], $lebar[$i] ?? null, $total, false, $o['tebal_baris'] ?? false), array_values($b), array_keys(array_values($b)))).'</w:tr>';
        }
        $this->body[] = $x.'</w:tbl>';
        $this->body[] = '<w:p><w:pPr><w:spacing w:before="0" w:after="60"/></w:pPr></w:p>';

        return $this;
    }

    public function gantiHalaman(): self
    {
        $this->body[] = '<w:p><w:r><w:br w:type="page"/></w:r></w:p>';

        return $this;
    }

    /** @return string isi berkas .docx */
    public function simpan(): string
    {
        $sementara = tempnam(sys_get_temp_dir(), 'dkw');
        $zip = new ZipArchive;
        if ($zip->open($sementara, ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Berkas Word sementara tidak dapat dibuat.');
        }
        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/>'
            .'<Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/>'
            .'<Override PartName="/word/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.styles+xml"/></Types>');
        $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/></Relationships>');
        $zip->addFromString('word/_rels/document.xml.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/></Relationships>');
        $zip->addFromString('word/styles.xml', $this->gaya());
        [$w, $h] = $this->lanskap ? [16838, 11906] : [11906, 16838];
        $zip->addFromString('word/document.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"><w:body>'.implode('', $this->body)
            .'<w:sectPr><w:pgSz w:w="'.$w.'" w:h="'.$h.'"'.($this->lanskap ? ' w:orient="landscape"' : '').'/><w:pgMar w:top="1134" w:right="1134" w:bottom="1134" w:left="1134" w:header="567" w:footer="567" w:gutter="0"/></w:sectPr>'
            .'</w:body></w:document>');
        $zip->close();
        $isi = file_get_contents($sementara);
        @unlink($sementara);

        return $isi;
    }

    // ------------------------------------------------------------------ bantu

    private function sel(array $s, ?float $persen, int $total, bool $kepala, bool $tebal = false): string
    {
        $tcpr = '<w:tcPr>'.($persen ? '<w:tcW w:w="'.(int) ($total * $persen / 100).'" w:type="dxa"/>' : '')
            .($kepala ? '<w:shd w:val="clear" w:color="auto" w:fill="EEF2F8"/>' : (isset($s['latar']) ? '<w:shd w:val="clear" w:color="auto" w:fill="'.$s['latar'].'"/>' : '')).'</w:tcPr>';
        $isi = $s['isi'];
        $paragraf = is_array($isi) && isset($isi['baris']) ? $isi['baris'] : [$isi];
        $p = '';
        foreach ($paragraf as $par) {
            $p .= '<w:p><w:pPr><w:spacing w:before="0" w:after="0"/>'.(isset($s['rata']) ? '<w:jc w:val="'.$s['rata'].'"/>' : '').'</w:pPr>'
                .$this->runs($par, ['b' => $kepala || $tebal || ! empty($s['tebal']), 'sz' => $kepala ? $this->ukuran - 1 : ($s['sz'] ?? null)]).'</w:p>';
        }

        return '<w:tc>'.$tcpr.$p.'</w:tc>';
    }

    private function runs(string|array|null $run, array $dasar = []): string
    {
        if ($run === null || $run === '') {
            return '';
        }
        if (is_string($run) || isset($run['t'])) {
            return $this->run($run, $dasar);
        }

        return implode('', array_map(fn ($r) => $this->runs($r, $dasar), $run));
    }

    private function run(string|array $r, array $dasar = []): string
    {
        $r = is_string($r) ? ['t' => $r] : $r;
        $r += array_filter($dasar, fn ($v) => $v !== null);
        $rpr = (! empty($r['b']) ? '<w:b/>' : '').(! empty($r['i']) ? '<w:i/>' : '')
            .(isset($r['c']) ? '<w:color w:val="'.$r['c'].'"/>' : '').(isset($r['sz']) ? '<w:sz w:val="'.(int) round($r['sz'] * 2).'"/>' : '');
        $bagian = preg_split('/(\t|\n)/', (string) $r['t'], -1, PREG_SPLIT_DELIM_CAPTURE);
        $isi = '';
        foreach ($bagian as $b) {
            $isi .= match ($b) {
                "\t" => '<w:tab/>',
                "\n" => '<w:br/>',
                '' => '',
                default => '<w:t xml:space="preserve">'.htmlspecialchars($b, ENT_XML1 | ENT_QUOTES, 'UTF-8').'</w:t>',
            };
        }

        return '<w:r>'.($rpr ? '<w:rPr>'.$rpr.'</w:rPr>' : '').$isi.'</w:r>';
    }

    private function gaya(): string
    {
        $f = htmlspecialchars($this->font, ENT_XML1);
        $sz = (int) round($this->ukuran * 2);
        $judul = fn (int $n, float $pt, string $warna, int $sebelum, string $tambahan = '') => '<w:style w:type="paragraph" w:styleId="Judul'.$n.'"><w:name w:val="heading '.$n.'"/><w:basedOn w:val="Normal"/><w:next w:val="Normal"/><w:qFormat/>'
            .'<w:pPr><w:keepNext/><w:spacing w:before="'.$sebelum.'" w:after="80"/>'.$tambahan.'<w:outlineLvl w:val="'.($n - 1).'"/></w:pPr><w:rPr><w:b/><w:color w:val="'.$warna.'"/><w:sz w:val="'.(int) ($pt * 2).'"/></w:rPr></w:style>';

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><w:styles xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">'
            .'<w:docDefaults><w:rPrDefault><w:rPr><w:rFonts w:ascii="'.$f.'" w:hAnsi="'.$f.'" w:cs="'.$f.'" w:eastAsia="'.$f.'"/><w:sz w:val="'.$sz.'"/><w:szCs w:val="'.$sz.'"/><w:color w:val="1E293B"/><w:lang w:val="id-ID"/></w:rPr></w:rPrDefault>'
            .'<w:pPrDefault><w:pPr><w:spacing w:after="80" w:line="264" w:lineRule="auto"/></w:pPr></w:pPrDefault></w:docDefaults>'
            .'<w:style w:type="paragraph" w:default="1" w:styleId="Normal"><w:name w:val="Normal"/><w:qFormat/></w:style>'
            .$judul(1, 15, '0E2747', 0)
            .$judul(2, 11.5, '0E2747', 240, '<w:pBdr><w:bottom w:val="single" w:sz="8" w:space="1" w:color="0E2747"/></w:pBdr>')
            .$judul(3, 10.5, '0E2747', 160)
            .'</w:styles>';
    }
}
