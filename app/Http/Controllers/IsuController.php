<?php

namespace App\Http\Controllers;

use App\Models\Isu;
use App\Models\IsuTindakLanjut;
use App\Models\KunjunganLapangan;
use App\Models\PsnDokumen;
use App\Services\DebottleneckingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Halaman debottlenecking satu isu: rantai Isu → Akar Masalah → Dampak → Rekomendasi → PIC → Target → Status → Penyelesaian
 * dan aksi tindak lanjut. Isu di luar cakupan pengguna terbatas → 404 (global scope); perubahan tercatat di audit_log (Auditable).
 */
class IsuController extends Controller
{
    public function __construct(protected DebottleneckingService $layanan) {}

    public function show(Isu $isu): View
    {
        Gate::authorize('view', $isu);
        $isu->load(['psn:id,nama,kode_psn', 'picUnit:id,nama', 'tindakLanjut.picUnit:id,nama']);
        $kunjungan = KunjunganLapangan::where('isu_id', $isu->id)->orderByDesc('tanggal_kunjungan')->get(['id', 'tanggal_kunjungan', 'lokasi']);

        return view('risiko.isu', [
            'isu' => $isu,
            'rantai' => $this->layanan->rantai($isu),
            'bolehUbah' => Gate::allows('update', $isu),
            'unit' => DB::table('ref_unit_kerja')->orderBy('nama')->pluck('nama', 'id'),
            'statusIsu' => config('psn_dashboard.pengisian.status_isu'),
            'statusAksi' => config('psn_dashboard.debottlenecking.status_tindak_lanjut'),
            'kunjungan' => $kunjungan,
            'dokumen' => PsnDokumen::where('psn_id', $isu->psn_id)
                ->where(fn ($q) => $q->where('isu_id', $isu->id)->orWhereIn('kunjungan_lapangan_id', $kunjungan->pluck('id')))
                ->with(['kategori', 'tindakLanjut:id,uraian'])->orderByDesc('created_at')->orderByDesc('id')->get(),
            'bolehDokumen' => PsnDokumen::bolehDiubah(request()->user(), $isu->psn_id),
        ]);
    }

    public function update(Request $r, Isu $isu): RedirectResponse
    {
        Gate::authorize('update', $isu);
        $teks = ['nullable', 'string', 'max:'.config('psn_dashboard.debottlenecking.teks_maks')];
        $d = $r->validate([
            'uraian' => ['required', 'string', 'max:'.config('psn_dashboard.debottlenecking.teks_maks')],
            'kebutuhan_dukungan' => $teks, 'akar_masalah' => $teks, 'dampak' => $teks, 'rekomendasi' => $teks,
            'pic_nama' => ['nullable', 'string', 'max:255'],
            'pic_unit_kerja_id' => ['nullable', 'integer', 'exists:ref_unit_kerja,id'],
            'tenggat' => ['nullable', 'date'],
            'status' => ['required', Rule::in(array_keys(config('psn_dashboard.pengisian.status_isu')))],
            'penyelesaian' => array_merge($teks, ['required_if:status,SELESAI']),
        ], ['penyelesaian.required_if' => 'Uraikan penyelesaian isu sebelum menandai isu Selesai.']);
        $d = array_map(fn ($v) => is_string($v) ? (trim($v) === '' ? null : trim($v)) : $v, $d);

        $ubah = $this->layanan->simpanIsu($isu, $d, $r->user());

        return redirect()->route('isu.show', $isu)->with('status', $ubah ? 'Analisis isu disimpan.' : 'Tidak ada perubahan.');
    }

    public function simpanAksi(Request $r, Isu $isu, ?IsuTindakLanjut $aksi = null): RedirectResponse
    {
        Gate::authorize('update', $isu);
        abort_if($aksi && $aksi->isu_id !== $isu->id, 404);
        if (! $aksi && $isu->tindakLanjut()->count() >= config('psn_dashboard.debottlenecking.tindak_lanjut_maks')) {
            return back()->withErrors(['uraian' => 'Jumlah aksi tindak lanjut per isu sudah mencapai batas.']);
        }
        $teks = ['nullable', 'string', 'max:'.config('psn_dashboard.debottlenecking.teks_maks')];
        $d = $r->validate([
            'uraian' => ['required', 'string', 'max:'.config('psn_dashboard.debottlenecking.teks_maks')],
            'pic_nama' => ['nullable', 'string', 'max:255'],
            'pic_unit_kerja_id' => ['nullable', 'integer', 'exists:ref_unit_kerja,id'],
            'target_tanggal' => ['nullable', 'date'],
            'status' => ['required', Rule::in(array_keys(config('psn_dashboard.debottlenecking.status_tindak_lanjut')))],
            'hasil' => $teks,
            'tautan_bukti' => ['nullable', 'url:https,http', 'max:500'],
        ]);
        $d = array_map(fn ($v) => is_string($v) ? (trim($v) === '' ? null : trim($v)) : $v, $d);

        $this->layanan->simpanAksi($isu, $aksi, $d);

        return redirect()->route('isu.show', $isu)->with('status', $aksi ? 'Aksi tindak lanjut diperbarui.' : 'Aksi tindak lanjut ditambahkan.');
    }

    public function hapusAksi(Isu $isu, IsuTindakLanjut $aksi): RedirectResponse
    {
        Gate::authorize('update', $isu);
        abort_if($aksi->isu_id !== $isu->id, 404);
        $aksi->delete();

        return redirect()->route('isu.show', $isu)->with('status', 'Aksi tindak lanjut dihapus.');
    }
}
