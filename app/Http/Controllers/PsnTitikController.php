<?php

namespace App\Http\Controllers;

use App\Models\Psn;
use App\Models\PsnTitik;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Titik lokasi PSN (kabupaten/kota + koordinat) di Detail Proyek → Profil. Data milik dashboard (tidak ditimpa
 * sinkron PEKS3); tampil sebagai titik di Peta Sebaran. Perubahan tercatat di audit_log.
 */
class PsnTitikController extends Controller
{
    public function simpan(Request $r, Psn $psn, ?PsnTitik $titik = null): RedirectResponse
    {
        abort_unless(PsnTitik::bolehDiubah($r->user(), $psn->id), 403);
        abort_if($titik && $titik->psn_id !== $psn->id, 404);
        $cfg = config('psn_dashboard.peta.titik');
        if (! $titik && PsnTitik::where('psn_id', $psn->id)->count() >= $cfg['maks_per_psn']) {
            return back()->withErrors(['nama' => 'Jumlah titik lokasi per PSN sudah mencapai batas '.$cfg['maks_per_psn'].'.'])->withFragment('h-titik');
        }
        $d = $r->validate([
            'nama' => ['required', 'string', 'max:255'],
            'kabupaten_kode' => ['nullable', 'string', Rule::exists('ref_wilayah', 'kode')->where('level', 2)],
            'lat' => ['required', 'numeric', 'between:'.implode(',', $cfg['lat'])],
            'lng' => ['required', 'numeric', 'between:'.implode(',', $cfg['lng'])],
            'keterangan' => ['nullable', 'string', 'max:500'],
        ], [
            'lat.between' => 'Lintang harus di wilayah Indonesia ('.implode(' s.d. ', $cfg['lat']).').',
            'lng.between' => 'Bujur harus di wilayah Indonesia ('.implode(' s.d. ', $cfg['lng']).').',
        ]);
        // Kab/kota harus berada di provinsi lokasi PSN (bila PSN sudah berlokasi provinsi).
        $prov = DB::table('psn_lokasi')->where('psn_id', $psn->id)->whereNull('deleted_at')->pluck('provinsi_kode')->unique();
        if (! empty($d['kabupaten_kode']) && $prov->isNotEmpty()
            && ! $prov->contains(DB::table('ref_wilayah')->where('kode', $d['kabupaten_kode'])->value('induk_kode'))) {
            return back()->withErrors(['kabupaten_kode' => 'Kabupaten/kota tidak berada di provinsi lokasi PSN.'])->withInput()->withFragment('h-titik');
        }
        $d = array_map(fn ($v) => is_string($v) ? (trim($v) === '' ? null : trim($v)) : $v, $d);

        $titik ? $titik->fill($d)->save() : PsnTitik::create($d + ['psn_id' => $psn->id]);

        return redirect()->to(route('proyek.show', ['psn' => $psn->id, 'tab' => 'profil']).'#h-titik')
            ->with('status', $titik ? 'Titik lokasi diperbarui.' : 'Titik lokasi ditambahkan.');
    }

    public function hapus(Request $r, Psn $psn, PsnTitik $titik): RedirectResponse
    {
        abort_if($titik->psn_id !== $psn->id, 404);
        abort_unless(PsnTitik::bolehDiubah($r->user(), $psn->id), 403);
        $titik->delete();

        return redirect()->to(route('proyek.show', ['psn' => $psn->id, 'tab' => 'profil']).'#h-titik')->with('status', 'Titik lokasi dihapus.');
    }
}
