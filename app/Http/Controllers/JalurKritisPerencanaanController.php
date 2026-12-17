<?php

namespace App\Http\Controllers;

use App\Models\UsulanPsn;
use App\Services\JalurKritisPerencanaanService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Jalur kritis tahap perencanaan per usulan (tab "Jalur Kritis" halaman usulan; docs/jalur-kritis-perencanaan.md).
 * Otorisasi: UsulanPsnPolicy::update (perencanaan.input + cakupan direktorat pengampu). Perubahan tercatat di audit_log.
 */
class JalurKritisPerencanaanController extends Controller
{
    public function __construct(protected JalurKritisPerencanaanService $layanan) {}

    /** Susun tonggak dari templat bawaan jenis usulan (fisik / non-fisik). */
    public function templat(UsulanPsn $usulan)
    {
        Gate::authorize('update', $usulan);
        $n = DB::transaction(fn () => $this->layanan->susunTemplat($usulan));

        return redirect()->route('perencanaan.show', [$usulan, 'tab' => 'jalur'])
            ->with('status', $n ? "Jalur kritis disusun dari templat: {$n} tonggak. Lengkapi target tanggal, status, dan PIC." : 'Jalur kritis sudah ada; templat tidak diterapkan.');
    }

    /** Simpan seluruh tonggak (baris yang tidak dicentang "dipakai" dihapus). */
    public function simpan(Request $r, UsulanPsn $usulan)
    {
        Gate::authorize('update', $usulan);
        $katalog = $this->layanan->katalog($this->layanan->jenis($usulan));
        $kode = array_keys($katalog);
        $maks = (int) $this->layanan->cfg('teks_maks');

        $d = $r->validate([
            'tonggak' => ['required', 'array', 'max:'.(int) $this->layanan->cfg('maks_tonggak')],
            'tonggak.*.kode' => ['required', 'distinct', Rule::in($kode)],
            'tonggak.*.dipakai' => ['nullable', 'boolean'],
            'tonggak.*.nama_lain' => ['nullable', 'string', 'max:255'],
            'tonggak.*.is_kritis' => ['nullable', 'boolean'],
            'tonggak.*.sebelumnya' => ['nullable', 'array'],
            'tonggak.*.sebelumnya.*' => ['string', Rule::in($kode)],
            'tonggak.*.status' => ['required', Rule::in(array_keys(config('psn_dashboard.evaluasi_status.status_milestone')))],
            'tonggak.*.target_tanggal' => ['nullable', 'date', 'after:2000-01-01', 'before:2100-01-01'],
            'tonggak.*.realisasi_tanggal' => ['nullable', 'date', 'after:2000-01-01', 'before_or_equal:today'],
            'tonggak.*.pic' => ['nullable', 'string', 'max:255'],
            'tonggak.*.keterangan' => ['nullable', 'string', 'max:'.$maks],
        ], [], [
            'tonggak.*.target_tanggal' => 'target tanggal', 'tonggak.*.realisasi_tanggal' => 'tanggal realisasi',
            'tonggak.*.keterangan' => 'keterangan', 'tonggak.*.pic' => 'PIC',
        ]);

        $dipakai = collect($d['tonggak'])->filter(fn ($t) => ! empty($t['dipakai']))->values();
        $kodeDipakai = $dipakai->pluck('kode')->all();
        $galat = [];
        foreach ($dipakai as $t) {
            if (str_starts_with($t['kode'], 'LAIN') && blank($t['nama_lain'] ?? null)) {
                $galat[] = 'Nama tonggak lain wajib diisi bila tonggak "'.$katalog[$t['kode']].'" dipakai.';
            }
            if (in_array($t['kode'], $t['sebelumnya'] ?? [], true)) {
                $galat[] = "Tonggak {$katalog[$t['kode']]} tidak boleh menjadi pendahulu dirinya sendiri.";
            }
        }
        $galat && throw ValidationException::withMessages(['tonggak' => $galat]);

        DB::transaction(function () use ($usulan, $dipakai, $kodeDipakai, $kode) {
            // Hapus satu per satu agar tercatat di audit_log.
            $usulan->tonggakKritis()->whereNotIn('kode', $kodeDipakai)->get()->each->delete();
            foreach ($dipakai as $t) {
                $selesai = $t['status'] === 'SELESAI';
                $usulan->tonggakKritis()->updateOrCreate(['kode' => $t['kode']], [
                    'urutan' => array_search($t['kode'], $kode, true) + 1,
                    'nama_lain' => str_starts_with($t['kode'], 'LAIN') ? ($t['nama_lain'] ?? null) : null,
                    'is_kritis' => ! empty($t['is_kritis']),
                    // Pendahulu hanya di antara tonggak yang dipakai.
                    'sebelumnya' => array_values(array_intersect($t['sebelumnya'] ?? [], $kodeDipakai)) ?: null,
                    'status' => $t['status'],
                    'target_tanggal' => $t['target_tanggal'] ?? null,
                    'realisasi_tanggal' => $selesai ? ($t['realisasi_tanggal'] ?? null) : null,
                    'pic' => $t['pic'] ?? null,
                    'keterangan' => $t['keterangan'] ?? null,
                ]);
            }
        });

        return redirect()->route('perencanaan.show', [$usulan, 'tab' => 'jalur'])->with('status', 'Jalur kritis perencanaan disimpan ('.count($kodeDipakai).' tonggak).');
    }
}
