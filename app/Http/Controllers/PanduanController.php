<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Panduan & SOP: dokumen serah terima (SOP penggunaan, SOP pemutakhiran, tata kelola, panduan administrator)
 * dibaca dari folder docs/ sesuai daftar putih di config psn_dashboard.panduan. HTML mentah di Markdown di-escape.
 */
class PanduanController extends Controller
{
    public function index(Request $r): View
    {
        return view('panduan.index', ['dokumen' => $this->daftar($r)]);
    }

    public function show(Request $r, string $dokumen): View
    {
        $daftar = $this->daftar($r);
        abort_unless(isset($daftar[$dokumen]), 404);
        $d = $daftar[$dokumen];
        $html = Str::markdown(file_get_contents(base_path($d['berkas'])), ['html_input' => 'escape', 'allow_unsafe_links' => false]);

        return view('panduan.show', ['slug' => $dokumen, 'd' => $d, 'html' => $html, 'dokumen' => $daftar]);
    }

    /** Dokumen yang boleh dibaca pengguna ini dan berkasnya terpasang di server. */
    private function daftar(Request $r): array
    {
        return array_filter(config('psn_dashboard.panduan.dokumen'),
            fn ($d) => ($d['izin'] === null || $r->user()->can($d['izin'])) && is_file(base_path($d['berkas'])));
    }
}
