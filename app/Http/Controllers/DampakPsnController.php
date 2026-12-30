<?php

namespace App\Http\Controllers;

use App\Models\DampakPsn;
use App\Models\Psn;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Isian KPI Dampak per PSN per tahun (konsep §6.11.6) dan hasil sampling penilaian manfaat terhadap Trisula (§6.11.5).
 * Satu baris aktif per PSN per tahun (simpan = buat atau perbarui). PSN di luar cakupan → 404 (global scope);
 * perubahan tercatat di audit_log (Auditable).
 */
class DampakPsnController extends Controller
{
    public function simpan(Request $r, Psn $psn): RedirectResponse
    {
        abort_unless(DampakPsn::bolehDiubah($r->user(), $psn->id), 403);
        $cfg = config('psn_dashboard.manfaat_dampak');
        $teks = ['nullable', 'string', 'max:'.$cfg['teks_maks']];
        $kini = (int) now()->year;
        $d = $r->validate([
            'tahun' => ['required', 'integer', 'between:'.($kini - $cfg['tahun_mundur']).','.$kini],
            'dampak_ekonomi' => $teks, 'dampak_sosial' => $teks, 'kontribusi_nasional' => $teks, 'prioritas_wilayah' => $teks,
            'tenaga_kerja_konstruksi' => ['nullable', 'integer', 'min:0', 'max:10000000'],
            'tenaga_kerja_operasi' => ['nullable', 'integer', 'min:0', 'max:10000000'],
            'penilaian_manfaat' => ['nullable', Rule::in(array_keys($cfg['penilaian']))],
            'sumber' => ['nullable', 'string', 'max:500'],
        ], ['tahun.between' => 'Tahun penilaian harus antara :min dan :max.']);
        // Simpan = ganti seluruh isian tahun tersebut (kolom yang tidak dikirim dikosongkan).
        $kolom = array_merge(array_keys($cfg['aspek']), ['tenaga_kerja_konstruksi', 'tenaga_kerja_operasi', 'penilaian_manfaat', 'sumber']);
        $d = array_map(fn ($v) => is_string($v) ? (trim($v) === '' ? null : trim($v)) : $v, $d + array_fill_keys($kolom, null));

        $isi = collect($d)->except('tahun')->filter(fn ($v) => $v !== null);
        if ($isi->isEmpty()) {
            return back()->withInput()->withErrors(['dampak_ekonomi' => 'Isi minimal satu aspek dampak atau hasil penilaian manfaat.']);
        }

        $baris = DampakPsn::where('psn_id', $psn->id)->where('tahun', $d['tahun'])->first() ?? new DampakPsn(['psn_id' => $psn->id]);
        $baru = ! $baris->exists;
        $baris->fill($d)->save();

        return redirect()->to(route('proyek.show', ['psn' => $psn->id, 'tab' => 'perencanaan']).'#h-dampak')
            ->with('status', $baru ? "Dampak tahun {$d['tahun']} ditambahkan." : "Dampak tahun {$d['tahun']} diperbarui.");
    }

    public function hapus(Request $r, Psn $psn, int $dampak): RedirectResponse
    {
        abort_unless(DampakPsn::bolehDiubah($r->user(), $psn->id), 403);
        $baris = DampakPsn::where('psn_id', $psn->id)->findOrFail($dampak);
        $baris->delete();

        return redirect()->to(route('proyek.show', ['psn' => $psn->id, 'tab' => 'perencanaan']).'#h-dampak')
            ->with('status', "Dampak tahun {$baris->tahun} dihapus.");
    }
}
