<?php

namespace App\Http\Controllers;

use App\Models\Isu;
use App\Models\KunjunganLapangan;
use App\Models\Psn;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Monitoring lapangan (§6.16): Kunjungan → Verifikasi → Temuan → Isu/Tindak lanjut → Dashboard.
 * Melihat: risiko.lihat; mencatat: risiko.input (peran ubah terbatas hanya PSN yang diampu).
 * Kunjungan di luar cakupan pengguna terbatas → 404 (global scope). Perubahan tercatat di audit_log.
 */
class KunjunganLapanganController extends Controller
{
    public function index(Request $r): View
    {
        $cfg = config('psn_dashboard.monitoring_lapangan');
        $f = [
            'q' => trim((string) $r->query('q', '')),
            'tahun' => (int) $r->query('tahun') ?: null,
            'hasil' => array_key_exists((string) $r->query('hasil'), $cfg['hasil_verifikasi']) ? $r->query('hasil') : null,
            'psn' => (int) $r->query('psn') ?: null,
        ];
        $q = KunjunganLapangan::query()
            ->when($f['tahun'], fn (Builder $b, $t) => $b->whereYear('tanggal_kunjungan', $t))
            ->when($f['psn'], fn (Builder $b, $p) => $b->where('psn_id', $p))
            ->when($f['q'] !== '', fn (Builder $b) => $b->whereHas('psn', fn (Builder $p) => $p->where('nama', 'like', '%'.$f['q'].'%')->orWhere('kode_psn', 'like', '%'.$f['q'].'%')));

        // KPI dihitung sebelum filter hasil verifikasi agar sebaran hasil tetap utuh.
        $kpi = (clone $q)->toBase()->selectRaw('COUNT(*) AS kunjungan, COUNT(DISTINCT psn_id) AS psn,
            SUM(hasil_verifikasi = ?) AS sesuai, SUM(hasil_verifikasi = ?) AS sebagian, SUM(hasil_verifikasi = ?) AS tidak_sesuai,
            SUM(temuan IS NOT NULL) AS temuan, SUM(temuan IS NOT NULL AND isu_id IS NULL) AS temuan_belum_isu', ['SESUAI', 'SEBAGIAN', 'TIDAK_SESUAI'])->first();

        $daftar = $q->when($f['hasil'], fn (Builder $b, $h) => $b->where('hasil_verifikasi', $h))
            ->with(['psn:id,nama,kode_psn', 'isu:id,status'])->withCount('dokumen')
            ->orderByDesc('tanggal_kunjungan')->orderByDesc('id')
            ->paginate($cfg['per_halaman'])->withQueryString();

        return view('lapangan.index', [
            'daftar' => $daftar,
            'kpi' => $kpi,
            'f' => $f,
            'cfg' => $cfg,
            'tahunPilihan' => range((int) now()->year, (int) now()->year - $cfg['tahun_mundur']),
            'psnFilter' => $f['psn'] ? Psn::select('id', 'nama', 'kode_psn')->find($f['psn']) : null,
            'bolehCatat' => $r->user()->can('risiko.input'),
        ]);
    }

    public function create(Request $r): View
    {
        abort_unless($r->user()->can('risiko.input'), 403);
        $psnId = (int) $r->query('psn') ?: null;
        if ($psnId) {
            abort_unless(KunjunganLapangan::bolehDiubah($r->user(), $psnId), 403);
        }

        return $this->form($r, new KunjunganLapangan(['psn_id' => $psnId, 'tanggal_kunjungan' => now()->toDateString()]));
    }

    public function store(Request $r): RedirectResponse
    {
        $d = $this->validasi($r);
        abort_unless(KunjunganLapangan::bolehDiubah($r->user(), (int) $d['psn_id']), 403);
        $k = KunjunganLapangan::create($d);

        return redirect()->route('lapangan.show', $k)->with('status', 'Kunjungan lapangan dicatat. Unggah foto dan dokumen verifikasi di bawah.');
    }

    public function show(Request $r, KunjunganLapangan $kunjungan): View
    {
        $kunjungan->load(['psn:id,nama,kode_psn', 'isu:id,uraian,status', 'dokumen' => fn ($q) => $q->with('kategori')]);

        return view('lapangan.show', [
            'k' => $kunjungan,
            'cfg' => config('psn_dashboard.monitoring_lapangan'),
            'bolehUbah' => KunjunganLapangan::bolehDiubah($r->user(), $kunjungan->psn_id),
            'statusIsu' => config('psn_dashboard.pengisian.status_isu'),
        ]);
    }

    public function edit(Request $r, KunjunganLapangan $kunjungan): View
    {
        abort_unless(KunjunganLapangan::bolehDiubah($r->user(), $kunjungan->psn_id), 403);

        return $this->form($r, $kunjungan);
    }

    public function update(Request $r, KunjunganLapangan $kunjungan): RedirectResponse
    {
        abort_unless(KunjunganLapangan::bolehDiubah($r->user(), $kunjungan->psn_id), 403);
        $d = $this->validasi($r, $kunjungan);
        $kunjungan->fill($d)->save();

        return redirect()->route('lapangan.show', $kunjungan)->with('status', $kunjungan->wasChanged() ? 'Kunjungan lapangan diperbarui.' : 'Tidak ada perubahan.');
    }

    public function destroy(Request $r, KunjunganLapangan $kunjungan): RedirectResponse
    {
        abort_unless(KunjunganLapangan::bolehDiubah($r->user(), $kunjungan->psn_id), 403);
        $kunjungan->delete();

        return redirect()->route('lapangan.index')->with('status', 'Kunjungan lapangan dihapus.');
    }

    /** Temuan → isu debottlenecking (status Terbuka) agar masuk alur tindak lanjut, EWS, dan dashboard. */
    public function jadikanIsu(Request $r, KunjunganLapangan $kunjungan): RedirectResponse
    {
        abort_unless(KunjunganLapangan::bolehDiubah($r->user(), $kunjungan->psn_id), 403);
        if ($kunjungan->isu_id && Isu::whereKey($kunjungan->isu_id)->exists()) {
            return redirect()->route('isu.show', $kunjungan->isu_id);
        }
        if (! $kunjungan->temuan) {
            return back()->withErrors(['temuan' => 'Isi temuan kunjungan terlebih dahulu sebelum dijadikan isu.']);
        }

        $isu = DB::transaction(function () use ($kunjungan) {
            $isu = Isu::create([
                'psn_id' => $kunjungan->psn_id,
                'uraian' => $kunjungan->temuan,
                'dampak' => $kunjungan->kondisi_aktual,
                'rekomendasi' => $kunjungan->rekomendasi,
                'status' => 'TERBUKA',
            ]);
            $kunjungan->update(['isu_id' => $isu->id]);

            return $isu;
        });

        return redirect()->route('isu.show', $isu)->with('status', 'Isu dibuat dari temuan kunjungan lapangan '.$kunjungan->tanggal_kunjungan->translatedFormat('j M Y').'. Lengkapi akar masalah, PIC, dan aksi tindak lanjut.');
    }

    private function form(Request $r, KunjunganLapangan $k): View
    {
        $psn = Psn::query()->select('id', 'nama', 'kode_psn')->orderBy('nama');
        if ($r->user()->ubahTerbatas()) {
            $psn->whereIn('id', DB::table('psn_unit_pengampu')->where('unit_kerja_id', $r->user()->unit_kerja_id)->select('psn_id'));
        }

        return view('lapangan.form', [
            'k' => $k,
            'psnPilihan' => $k->exists ? collect() : $psn->get(),
            'cfg' => config('psn_dashboard.monitoring_lapangan'),
        ]);
    }

    private function validasi(Request $r, ?KunjunganLapangan $k = null): array
    {
        $cfg = config('psn_dashboard.monitoring_lapangan');
        $teks = ['nullable', 'string', 'max:'.$cfg['teks_maks']];
        $d = $r->validate(array_filter([
            'psn_id' => $k ? null : ['required', 'integer', Rule::exists('psn', 'id')],
            'tanggal_kunjungan' => ['required', 'date', 'before_or_equal:today'],
            'lokasi' => ['required', 'string', 'max:500'],
            'tim' => ['required', 'string', 'max:2000'],
            'kondisi_aktual' => $teks,
            'hasil_verifikasi' => ['required', Rule::in(array_keys($cfg['hasil_verifikasi']))],
            'progres_lapangan' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'temuan' => $teks,
            'rekomendasi' => $teks,
            'tindak_lanjut' => $teks,
        ]), ['tanggal_kunjungan.before_or_equal' => 'Tanggal kunjungan tidak boleh melewati hari ini.']);

        // Ganti penuh: isian opsional yang dikosongkan/tidak dikirim menjadi null.
        $d += array_fill_keys(['kondisi_aktual', 'progres_lapangan', 'temuan', 'rekomendasi', 'tindak_lanjut'], null);

        return array_map(fn ($v) => is_string($v) ? (trim($v) === '' ? null : trim($v)) : $v, $d);
    }
}
