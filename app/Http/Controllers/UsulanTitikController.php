<?php

namespace App\Http\Controllers;

use App\Models\UsulanPsn;
use App\Models\UsulanTitik;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/**
 * Titik koordinat lokasi usulan (catatan 29 Des butir 8) di Perencanaan → tab Lokasi & Koordinat. Pengisian utama di
 * SIF oleh pengusul; dashboard dapat melengkapi (sumber MANUAL). Perubahan tercatat di audit_log (Auditable).
 */
class UsulanTitikController extends Controller
{
    public function simpan(Request $r, UsulanPsn $usulan, ?UsulanTitik $titik = null): RedirectResponse
    {
        Gate::authorize('update', $usulan);
        abort_if($titik && $titik->usulan_id !== $usulan->id, 404);
        abort_if($titik && $titik->sumber === 'SIF', 409, 'Titik dari SIF diperbarui melalui sinkron SIF.');
        $cfg = config('psn_dashboard.peta.titik');
        if (! $titik && $usulan->titik()->count() >= $cfg['maks_per_psn']) {
            return $this->kembali($usulan)->withErrors(['nama' => 'Jumlah titik lokasi per usulan sudah mencapai batas '.$cfg['maks_per_psn'].'.']);
        }
        $d = $r->validate([
            'jenis' => ['required', Rule::in(array_keys(UsulanTitik::JENIS))],
            'nama' => ['required', 'string', 'max:255'],
            'lat' => ['exclude_unless:jenis,TITIK', 'required', 'numeric', 'between:'.implode(',', $cfg['lat'])],
            'lng' => ['exclude_unless:jenis,TITIK', 'required', 'numeric', 'between:'.implode(',', $cfg['lng'])],
            'koordinat_teks' => ['exclude_unless:jenis,GARIS', 'required', 'string', 'max:20000'],
            'keterangan' => ['nullable', 'string', 'max:500'],
        ], [
            'lat.between' => 'Lintang harus di wilayah Indonesia ('.implode(' s.d. ', $cfg['lat']).').',
            'lng.between' => 'Bujur harus di wilayah Indonesia ('.implode(' s.d. ', $cfg['lng']).').',
            'koordinat_teks.required' => 'Isi koordinat garis (minimal dua titik).',
        ]);
        if ($d['jenis'] === 'GARIS') {
            $pasang = UsulanTitik::bacaTeks($d['koordinat_teks']);
            if ($pasang === null || count($pasang) < 2) {
                return $this->kembali($usulan)->withErrors(['koordinat_teks' => 'Koordinat garis harus minimal dua baris "lintang, bujur" di wilayah Indonesia.'])->withInput();
            }
        } else {
            $pasang = [[round((float) $d['lat'], 7), round((float) $d['lng'], 7)]];
        }
        $isi = ['jenis' => $d['jenis'], 'nama' => trim($d['nama']), 'koordinat' => $pasang, 'keterangan' => trim((string) ($d['keterangan'] ?? '')) ?: null];

        $titik ? $titik->fill($isi)->save() : $usulan->titik()->create($isi + ['sumber' => 'MANUAL']);

        return $this->kembali($usulan)->with('status', $titik ? 'Titik lokasi diperbarui.' : 'Titik lokasi ditambahkan.');
    }

    public function hapus(UsulanPsn $usulan, UsulanTitik $titik): RedirectResponse
    {
        Gate::authorize('update', $usulan);
        abort_if($titik->usulan_id !== $usulan->id, 404);
        abort_if($titik->sumber === 'SIF', 409, 'Titik dari SIF diperbarui melalui sinkron SIF.');
        $titik->delete();

        return $this->kembali($usulan)->with('status', 'Titik lokasi dihapus.');
    }

    protected function kembali(UsulanPsn $usulan): RedirectResponse
    {
        return redirect()->to(route('perencanaan.show', [$usulan, 'tab' => 'lokasi']).'#h-titik');
    }
}
