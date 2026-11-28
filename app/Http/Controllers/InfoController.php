<?php

namespace App\Http\Controllers;

use App\Models\InfoKonten;
use App\Models\InfoMedia;
use App\Support\Info\Sematan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Menu Info PSN: berita/artikel, galeri foto, dan video sematan. Lihat: info.lihat; tulis/terbitkan/hapus: info.kelola. */
class InfoController extends Controller
{
    public function index(Request $r)
    {
        $f = $r->validate([
            'jenis' => ['nullable', Rule::in(array_keys(InfoKonten::JENIS))],
            'q' => ['nullable', 'string', 'max:100'],
            'psn' => ['nullable', 'integer'],
            'status' => ['nullable', Rule::in(array_keys(InfoKonten::STATUS))],
        ]);
        $kelola = $r->user()->can('info.kelola');

        $konten = InfoKonten::query()->with(['media', 'psn:id,nama,kode_psn'])
            ->when(! $kelola, fn ($q) => $q->terbit())
            ->when($kelola && ($f['status'] ?? null), fn ($q) => $q->where('status', $f['status']))
            ->when($f['jenis'] ?? null, fn ($q, $v) => $q->where('jenis', $v))
            ->when($f['psn'] ?? null, fn ($q, $v) => $q->where('psn_id', $v))
            ->when($f['q'] ?? null, fn ($q, $v) => $q->where(fn ($w) => $w->where('judul', 'like', "%{$v}%")->orWhere('ringkasan', 'like', "%{$v}%")))
            ->orderByDesc('tanggal')->orderByDesc('id')
            ->paginate(config('psn_dashboard.info.per_halaman'))->withQueryString();

        $dasar = InfoKonten::query()->when(! $kelola, fn ($q) => $q->terbit());

        return view('info.index', [
            'konten' => $konten, 'filter' => $f, 'kelola' => $kelola,
            'jumlah' => (clone $dasar)->groupBy('jenis')->pluck(DB::raw('COUNT(*)'), 'jenis')->all() + ['SEMUA' => (clone $dasar)->count()],
            'psnFilter' => ($f['psn'] ?? null) ? DB::table('psn')->where('id', $f['psn'])->value('nama') : null,
        ]);
    }

    public function show(Request $r, InfoKonten $konten)
    {
        abort_if($konten->status !== 'TERBIT' && ! $r->user()->can('info.kelola'), 404);
        $konten->load(['media', 'psn:id,nama,kode_psn', 'penulis:id,name']);
        DB::table('info_konten')->where('id', $konten->id)->increment('dilihat'); // tanpa event model (tidak dicatat audit)

        $lain = InfoKonten::query()->terbit()->with('media')->whereKeyNot($konten->id)
            ->when($konten->psn_id, fn ($q) => $q->orderByRaw('psn_id = ? DESC', [$konten->psn_id]))
            ->orderByDesc('tanggal')->limit(4)->get();

        return view('info.show', ['k' => $konten, 'sematan' => Sematan::dari($konten->video_url), 'lain' => $lain, 'kelola' => $r->user()->can('info.kelola')]);
    }

    public function create(Request $r)
    {
        $jenis = array_key_exists((string) $r->query('jenis'), InfoKonten::JENIS) ? $r->query('jenis') : 'BERITA';

        return view('info.form', ['k' => new InfoKonten(['jenis' => $jenis, 'tanggal' => now(), 'status' => 'DRAF', 'psn_id' => $r->integer('psn') ?: null]), 'opsiPsn' => $this->opsiPsn()]);
    }

    public function store(Request $r)
    {
        $k = DB::transaction(fn () => $this->simpan($r, new InfoKonten));

        return redirect()->route('info.show', $k)->with('status', $k->status === 'TERBIT' ? 'Info diterbitkan.' : 'Info disimpan sebagai draf.');
    }

    public function edit(InfoKonten $konten)
    {
        return view('info.form', ['k' => $konten->load('media'), 'opsiPsn' => $this->opsiPsn()]);
    }

    public function update(Request $r, InfoKonten $konten)
    {
        DB::transaction(fn () => $this->simpan($r, $konten));

        return redirect()->route('info.show', $konten)->with('status', 'Perubahan info tersimpan.');
    }

    public function destroy(InfoKonten $konten)
    {
        $konten->delete();

        return redirect()->route('info.index')->with('status', "Info \"{$konten->judul}\" dihapus.");
    }

    /** Sampul konten (berkas disajikan lewat aplikasi: tidak bergantung storage:link, draf hanya untuk pengelola). */
    public function berkas(Request $r, InfoKonten $konten)
    {
        abort_if($konten->status !== 'TERBIT' && ! $r->user()->can('info.kelola'), 404);

        return $this->sajikan($konten->sampul_path);
    }

    public function media(Request $r, InfoMedia $media)
    {
        $k = $media->konten ?? abort(404);
        abort_if($k->status !== 'TERBIT' && ! $r->user()->can('info.kelola'), 404);

        return $this->sajikan($media->path);
    }

    // ------------------------------------------------------------------

    protected function simpan(Request $r, InfoKonten $k): InfoKonten
    {
        $cfg = config('psn_dashboard.info');
        $foto = ['image', 'mimes:'.implode(',', $cfg['foto_ekstensi']), 'max:'.$cfg['foto_maks_kb']];
        $d = $r->validate([
            'jenis' => ['required', Rule::in(array_keys(InfoKonten::JENIS))],
            'judul' => ['required', 'string', 'max:255'],
            'tanggal' => ['required', 'date'],
            'ringkasan' => ['nullable', 'string', 'max:1000'],
            'isi' => ['nullable', 'string', 'max:100000'],
            'psn_id' => ['nullable', 'integer', Rule::exists('psn', 'id')],
            'sumber_nama' => ['nullable', 'string', 'max:255'],
            'sumber_url' => ['nullable', 'url:http,https', 'max:1000'],
            'video_url' => ['nullable', 'url:http,https', 'max:1000', Rule::requiredIf($r->input('jenis') === 'VIDEO')],
            'status' => ['required', Rule::in(array_keys(InfoKonten::STATUS))],
            'sampul' => ['nullable', ...$foto],
            'hapus_sampul' => ['nullable', 'boolean'],
            'foto' => ['nullable', 'array', 'max:'.$cfg['foto_maks_jumlah']],
            'foto.*' => $foto,
            'keterangan_foto' => ['nullable', 'array'],
            'keterangan_foto.*' => ['nullable', 'string', 'max:500'],
            'keterangan' => ['nullable', 'array'],
            'keterangan.*' => ['nullable', 'string', 'max:500'],
            'hapus_media' => ['nullable', 'array'],
            'hapus_media.*' => ['integer'],
        ], [], ['judul' => 'judul', 'video_url' => 'tautan video', 'sumber_url' => 'tautan sumber', 'foto.*' => 'foto', 'sampul' => 'gambar sampul']);

        $sematan = null;
        if (filled($d['video_url'] ?? null)) {
            $sematan = Sematan::dari($d['video_url']) ?? throw ValidationException::withMessages(['video_url' => 'Tautan video belum didukung. Gunakan tautan YouTube, Vimeo, Instagram (post/reel), TikTok (video), Facebook (video/reel), atau Google Drive (berkas).']);
        }
        $sisaMedia = $k->exists ? $k->media()->whereNotIn('id', $d['hapus_media'] ?? [])->count() : 0;
        if ($d['jenis'] === 'GALERI' && $sisaMedia + count($r->file('foto', [])) === 0) {
            throw ValidationException::withMessages(['foto' => 'Galeri foto memerlukan minimal satu foto.']);
        }

        $k->fill(collect($d)->only(['jenis', 'judul', 'tanggal', 'ringkasan', 'isi', 'psn_id', 'sumber_nama', 'sumber_url', 'status'])->all() + [
            'video_url' => $d['video_url'] ?? null, 'video_penyedia' => $sematan['penyedia'] ?? null, 'video_embed' => $sematan['src'] ?? null,
        ]);
        if ($k->status === 'TERBIT' && ! $k->terbit_at) {
            $k->terbit_at = now();
        }
        $k->save();

        $disk = Storage::disk('public');
        if (($d['hapus_sampul'] ?? false) || $r->hasFile('sampul')) {
            $k->sampul_path && $disk->delete($k->sampul_path);
            $k->sampul_path = $r->hasFile('sampul') ? $r->file('sampul')->store("info/{$k->id}", 'public') : null;
            $k->saveQuietly();
        }
        foreach ($k->media()->whereIn('id', $d['hapus_media'] ?? [])->get() as $m) {
            $disk->delete($m->path);
            $m->delete();
        }
        foreach ($d['keterangan'] ?? [] as $id => $ket) {
            $k->media()->whereKey((int) $id)->update(['keterangan' => $ket]);
        }
        $urutan = (int) $k->media()->max('urutan');
        foreach ($r->file('foto', []) as $i => $f) {
            $k->media()->create(['path' => $f->store("info/{$k->id}", 'public'), 'keterangan' => $d['keterangan_foto'][$i] ?? null, 'urutan' => ++$urutan]);
        }

        return $k;
    }

    protected function sajikan(?string $path)
    {
        abort_unless($path && Storage::disk('public')->exists($path), 404);

        return Storage::disk('public')->response($path, null, ['Cache-Control' => 'private, max-age=86400']);
    }

    protected function opsiPsn()
    {
        return DB::table('psn')->whereNull('deleted_at')->orderBy('nama')->get(['id', 'nama', 'kode_psn']);
    }
}
