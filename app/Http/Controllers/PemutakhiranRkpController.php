<?php

namespace App\Http\Controllers;

use App\Models\RkpPemutakhiran;
use App\Models\RkpPemutakhiranItem;
use App\Models\UsulanPsn;
use App\Services\PemutakhiranRkpService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use RuntimeException;

/**
 * Perencanaan > Pemutakhiran RKP (rapat serah terima 18 Des 2026 butir 2d). Melihat: perencanaan.lihat;
 * memperbarui kandidat, mengoreksi centang, dan menetapkan FINAL: perencanaan.kelola (PMO, Super Admin).
 */
class PemutakhiranRkpController extends Controller
{
    public function __construct(private PemutakhiranRkpService $svc) {}

    public function index(Request $r)
    {
        Gate::authorize('viewAny', UsulanPsn::class);
        $tahun = (int) ($r->integer('tahun') ?: $this->svc->tahun());
        $p = $this->svc->untukTahun($tahun, Gate::allows('kelola', UsulanPsn::class));
        $f = $r->validate(['sumber' => ['nullable', Rule::in(['CARRY_OVER', 'USULAN_BARU'])], 'tampil' => ['nullable', Rule::in(['masuk', 'tidak', 'koreksi'])], 'q' => ['nullable', 'string', 'max:100']]);

        return view('perencanaan.pemutakhiran-rkp', [
            'tahun' => $tahun, 'p' => $p, 'filter' => $f,
            'baris' => $p ? $this->svc->baris($p, $f) : collect(),
            'ringkasan' => $p ? $this->svc->ringkasan($p) : null,
            'daftarTahun' => RkpPemutakhiran::orderByDesc('tahun_rkp')->pluck('tahun_rkp')->push($this->svc->tahun())->unique()->sortDesc()->values(),
        ]);
    }

    public function segarkan(RkpPemutakhiran $pemutakhiran)
    {
        Gate::authorize('kelola', UsulanPsn::class);
        try {
            $n = $this->svc->segarkan($pemutakhiran);
        } catch (RuntimeException $e) {
            return back()->withErrors(['status' => $e->getMessage()]);
        }

        return back()->with('status', "Kandidat diperbarui: {$n['baru']} baris baru, {$n['diperbarui']} diperbarui, {$n['keluar']} tidak lagi memenuhi kriteria. Koreksi PMO tetap dipertahankan.");
    }

    public function ubahItem(Request $r, RkpPemutakhiranItem $item)
    {
        Gate::authorize('kelola', UsulanPsn::class);
        $d = $r->validate(['dimasukkan' => ['required', 'boolean'], 'catatan_pmo' => ['nullable', 'string', 'max:500']]);
        try {
            $this->svc->ubahItem($item, (bool) $d['dimasukkan'], $r->has('catatan_pmo') ? (string) ($d['catatan_pmo'] ?? '') : null);
        } catch (RuntimeException $e) {
            return response()->json(['pesan' => $e->getMessage()], 409);
        }

        return response()->json(['item' => $item->only(['id', 'dimasukkan', 'diubah_manual', 'catatan_pmo']), 'ringkasan' => $this->svc->ringkasan($item->pemutakhiran)]);
    }

    public function tetapkan(Request $r, RkpPemutakhiran $pemutakhiran)
    {
        Gate::authorize('kelola', UsulanPsn::class);
        $d = $r->validate(['dasar_hukum' => ['nullable', 'string', 'max:255']]);
        $this->svc->tetapkan($pemutakhiran, $d['dasar_hukum'] ?? null);

        return back()->with('status', 'Daftar Pemutakhiran RKP '.$pemutakhiran->tahun_rkp.' ditetapkan FINAL dan tampil pada perjalanan daftar PSN dalam RKP (Dashboard > Ikhtisar).');
    }

    public function buka(RkpPemutakhiran $pemutakhiran)
    {
        Gate::authorize('kelola', UsulanPsn::class);
        $this->svc->bukaKembali($pemutakhiran);

        return back()->with('status', 'Daftar dibuka kembali (DRAFT) untuk dikoreksi.');
    }

    public function csv(RkpPemutakhiran $pemutakhiran)
    {
        Gate::authorize('viewAny', UsulanPsn::class);
        $baris = $this->svc->baris($pemutakhiran);
        $label = config('psn_dashboard.pemutakhiran_rkp.label_sumber');

        return response()->streamDownload(function () use ($baris, $label) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['No.', 'Sumber', 'Nama', 'Klaster', 'Nilai (Rp)', 'Status/rekomendasi', 'Saran sistem', 'Alasan sistem', 'Dimasukkan', 'Koreksi PMO', 'Catatan PMO'], ';');
            foreach ($baris->values() as $i => $b) {
                fputcsv($out, [$i + 1, $label[$b->sumber] ?? $b->sumber, $b->nama, $b->klaster?->nama, $b->nilai_rp, $b->keterangan_status,
                    $b->saran_sistem ? 'Ya' : 'Tidak', $b->alasan_sistem, $b->dimasukkan ? 'Ya' : 'Tidak', $b->diubah_manual ? 'Ya' : '', $b->catatan_pmo], ';');
            }
            fclose($out);
        }, 'pemutakhiran-rkp-'.$pemutakhiran->tahun_rkp.'_'.now()->format('Ymd').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
