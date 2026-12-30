<?php

namespace App\Http\Controllers;

use App\Models\Isu;
use App\Models\IsuTindakLanjut;
use App\Models\KunjunganLapangan;
use App\Models\Psn;
use App\Models\PsnDokumen;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

/**
 * Bukti dokumen per PSN (§6.17): unggah berkas/tautan berjenis, opsional ditautkan ke isu, aksi tindak lanjut,
 * atau kunjungan lapangan. Berkas disimpan di disk privat; unduhan melewati global scope cakupan PSN (di luar cakupan → 404).
 * Perubahan tercatat di audit_log (Auditable).
 */
class DokumenPsnController extends Controller
{
    public function store(Request $r, Psn $psn): RedirectResponse
    {
        abort_unless(PsnDokumen::bolehDiubah($r->user(), $psn->id), 403);
        $cfg = config('psn_dashboard.dokumen');
        $d = $r->validate([
            'jenis' => ['required', Rule::in(array_keys($cfg['jenis']))],
            'judul' => ['required', 'string', 'max:255'],
            'deskripsi' => ['nullable', 'string', 'max:2000'],
            'tanggal_dokumen' => ['nullable', 'date', 'before_or_equal:today'],
            'berkas' => ['nullable', 'array', 'max:'.$cfg['maks_berkas']],
            'berkas.*' => ['file', 'max:'.$cfg['maks_kb'], 'mimes:'.implode(',', $cfg['ekstensi'])],
            'tautan' => ['nullable', 'url:https,http', 'max:500'],
            'isu_id' => ['nullable', 'integer'],
            'isu_tindak_lanjut_id' => ['nullable', 'integer'],
            'kunjungan_lapangan_id' => ['nullable', 'integer'],
        ], [
            'berkas.*.max' => 'Ukuran berkas maksimal '.($cfg['maks_kb'] / 1024).' MB.',
            'berkas.*.mimes' => 'Format berkas harus '.implode(', ', $cfg['ekstensi']).'.',
        ]);
        $berkas = array_values(array_filter($r->file('berkas', [])));
        if (! $berkas && empty($d['tautan'])) {
            throw ValidationException::withMessages(['berkas' => 'Pilih berkas atau isi tautan dokumen.']);
        }
        $tautan = $this->tautanBukti($psn, $d);

        $dasar = $tautan + [
            'psn_id' => $psn->id,
            'jenis' => $d['jenis'],
            'deskripsi' => $this->bersih($d['deskripsi'] ?? null),
            'tanggal_dokumen' => $d['tanggal_dokumen'] ?? null,
        ];
        $judul = trim($d['judul']);
        $disimpan = [];
        try {
            DB::transaction(function () use ($berkas, $d, $dasar, $judul, $psn, $cfg, &$disimpan) {
                foreach ($berkas as $i => $f) {
                    $path = $f->store($cfg['folder'].'/'.$psn->id, $cfg['disk']);
                    $disimpan[] = $path;
                    PsnDokumen::create($dasar + [
                        'judul' => count($berkas) > 1 ? Str::limit($judul.' ('.($i + 1).')', 255, '') : $judul,
                        'path' => $path,
                        'nama_berkas' => Str::limit($f->getClientOriginalName(), 255, ''),
                        'ukuran' => $f->getSize(),
                        'mime' => Str::limit((string) $f->getMimeType(), 100, ''),
                    ]);
                }
                if (! empty($d['tautan'])) {
                    PsnDokumen::create($dasar + ['judul' => $judul, 'path' => $d['tautan']]);
                }
            });
        } catch (\Throwable $e) {
            Storage::disk($cfg['disk'])->delete($disimpan);
            throw $e;
        }

        $n = count($berkas) + (empty($d['tautan']) ? 0 : 1);

        return back()->with('status', $n.' dokumen ditambahkan.');
    }

    public function destroy(Request $r, Psn $psn, PsnDokumen $dokumen): RedirectResponse
    {
        abort_if($dokumen->psn_id !== $psn->id, 404);
        abort_unless(PsnDokumen::bolehDiubah($r->user(), $psn->id), 403);
        // Hapus lunak: berkas dipertahankan agar jejak audit tetap dapat ditelusuri.
        $dokumen->delete();

        return back()->with('status', 'Dokumen dihapus.');
    }

    /** Membuka berkas dokumen. Model terikat lewat global scope cakupan PSN, jadi di luar cakupan → 404. */
    public function unduh(PsnDokumen $dokumen): Response
    {
        abort_unless($dokumen->path, 404);
        if ($dokumen->adalahTautan()) {
            return redirect()->away($dokumen->path);
        }
        $cfg = config('psn_dashboard.dokumen');
        $nama = $dokumen->nama_berkas ?: basename($dokumen->path);
        $ext = strtolower(pathinfo($nama, PATHINFO_EXTENSION));
        $sikap = in_array($ext, $cfg['tampil_inline'], true) ? 'inline' : 'attachment';
        $header = ['Cache-Control' => 'private, max-age=3600', 'X-Content-Type-Options' => 'nosniff'];
        // Berkas baru di disk privat; berkas lama (impor/pengisian) di disk public.
        foreach ([$cfg['disk'], 'public'] as $disk) {
            if (Storage::disk($disk)->exists($dokumen->path)) {
                return Storage::disk($disk)->response($dokumen->path, $nama, $header, $sikap);
            }
        }
        abort(404);
    }

    /** Validasi tautan bukti: isu/aksi/kunjungan harus milik PSN yang sama. */
    private function tautanBukti(Psn $psn, array $d): array
    {
        $isuId = $d['isu_id'] ?? null;
        $aksiId = $d['isu_tindak_lanjut_id'] ?? null;
        $kunjunganId = $d['kunjungan_lapangan_id'] ?? null;
        if ($aksiId) {
            $aksi = IsuTindakLanjut::with('isu:id,psn_id')->find($aksiId);
            if (! $aksi || $aksi->isu?->psn_id !== $psn->id || ($isuId && (int) $isuId !== $aksi->isu_id)) {
                throw ValidationException::withMessages(['isu_tindak_lanjut_id' => 'Aksi tindak lanjut tidak ditemukan pada PSN ini.']);
            }
            $isuId = $aksi->isu_id;
        }
        if ($isuId && ! Isu::where('psn_id', $psn->id)->whereKey($isuId)->exists()) {
            throw ValidationException::withMessages(['isu_id' => 'Isu tidak ditemukan pada PSN ini.']);
        }
        if ($kunjunganId && ! KunjunganLapangan::where('psn_id', $psn->id)->whereKey($kunjunganId)->exists()) {
            throw ValidationException::withMessages(['kunjungan_lapangan_id' => 'Kunjungan lapangan tidak ditemukan pada PSN ini.']);
        }

        return ['isu_id' => $isuId ?: null, 'isu_tindak_lanjut_id' => $aksiId ?: null, 'kunjungan_lapangan_id' => $kunjunganId ?: null];
    }

    private function bersih(?string $v): ?string
    {
        return $v === null || trim($v) === '' ? null : trim($v);
    }
}
