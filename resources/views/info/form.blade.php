@use('App\Models\InfoKonten')
@use('App\Support\Info\Sematan')
@php
    $cfg = config('psn_dashboard.info');
    $kelas = 'mt-1 w-full rounded-lg border-slate-300 text-isi focus:border-aksen focus:ring-aksen';
@endphp
<x-app-layout judul="Info PSN" :subjudul="$k->exists ? 'Ubah info' : 'Tulis info baru'">
    <x-slot:aksi>
        <a href="{{ $k->exists ? route('info.show', $k) : route('info.index') }}" class="tombol-garis py-1.5">Batal</a>
    </x-slot:aksi>

    <form method="POST" action="{{ $k->exists ? route('info.update', $k) : route('info.store') }}" enctype="multipart/form-data"
          class="mx-auto grid max-w-[1400px] grid-cols-12 gap-6" x-data="{ jenis: @js(old('jenis', $k->jenis)) }">
        @csrf @if ($k->exists) @method('PUT') @endif
        @if ($errors->any())
            <div class="col-span-12 rounded-kartu border border-red-200 bg-red-50 p-3 text-red-800" role="alert"><ul class="list-inside list-disc">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
        @endif

        <section class="kartu col-span-12 space-y-4 lg:col-span-8">
            <fieldset>
                <legend class="label">Jenis info *</legend>
                <div class="mt-1 flex flex-wrap gap-2">
                    @foreach (InfoKonten::JENIS as $kode => $l)
                        <label class="flex cursor-pointer items-center gap-2 rounded-lg border px-3 py-2 text-isi" :class="jenis === '{{ $kode }}' ? 'border-aksen bg-aksen-50 font-semibold text-aksen-700' : 'border-slate-300'">
                            <input type="radio" name="jenis" value="{{ $kode }}" x-model="jenis" class="text-aksen"> {{ $l }}</label>
                    @endforeach
                </div>
            </fieldset>
            <label class="block"><span class="label">Judul *</span><input name="judul" value="{{ old('judul', $k->judul) }}" required maxlength="255" class="{{ $kelas }} text-[15px] font-semibold"></label>
            <label class="block"><span class="label">Ringkasan (tampil di kartu daftar)</span><textarea name="ringkasan" rows="2" maxlength="1000" class="{{ $kelas }}">{{ old('ringkasan', $k->ringkasan) }}</textarea></label>

            <div x-show="jenis === 'VIDEO'" x-cloak>
                <label class="block"><span class="label">Tautan video *</span>
                    <input type="url" name="video_url" value="{{ old('video_url', $k->video_url) }}" maxlength="1000" placeholder="https://www.youtube.com/watch?v=…" class="{{ $kelas }}" :required="jenis === 'VIDEO'"></label>
                <p class="label mt-1">Tempel tautan dari: {{ implode(', ', Sematan::PENYEDIA) }}. Untuk Instagram gunakan tautan post/reel; untuk Google Drive bagikan berkas ke "Siapa saja yang memiliki link".</p>
            </div>

            <label class="block"><span class="label" x-text="jenis === 'BERITA' ? 'Isi berita / artikel' : 'Uraian (opsional)'">Isi</span>
                <textarea name="isi" rows="14" maxlength="100000" class="{{ $kelas }} leading-relaxed" placeholder="Pisahkan paragraf dengan satu baris kosong. Tautan https:// otomatis dapat diklik.">{{ old('isi', $k->isi) }}</textarea></label>

            <div>
                <span class="label" x-text="jenis === 'GALERI' ? 'Foto galeri * (boleh banyak sekaligus)' : 'Foto tambahan (opsional)'">Foto</span>
                <input type="file" name="foto[]" multiple accept="{{ collect($cfg['foto_ekstensi'])->map(fn ($e) => '.'.$e)->implode(',') }}" class="mt-1 block w-full text-isi">
                <p class="label mt-1">{{ strtoupper(implode(', ', $cfg['foto_ekstensi'])) }}, maksimal {{ $cfg['foto_maks_kb'] / 1024 }} MB per foto, {{ $cfg['foto_maks_jumlah'] }} foto per unggahan.</p>
                @if ($k->media->isNotEmpty())
                    <ul class="mt-3 grid gap-3 sm:grid-cols-2 md:grid-cols-3">
                        @foreach ($k->media as $m)
                            <li class="rounded-lg border border-slate-200 p-2">
                                <img src="{{ route('info.media', $m->id) }}" alt="" class="aspect-[4/3] w-full rounded object-cover">
                                <input name="keterangan[{{ $m->id }}]" value="{{ old('keterangan.'.$m->id, $m->keterangan) }}" maxlength="500" placeholder="Keterangan foto" class="{{ $kelas }} py-1">
                                <label class="mt-1 flex items-center gap-1 text-label text-red-700"><input type="checkbox" name="hapus_media[]" value="{{ $m->id }}" class="rounded border-slate-300 text-red-600"> Hapus foto ini</label>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </section>

        <aside class="kartu col-span-12 space-y-4 self-start lg:col-span-4">
            <label class="block"><span class="label">Tanggal *</span><input type="date" name="tanggal" value="{{ old('tanggal', $k->tanggal?->toDateString()) }}" required class="{{ $kelas }}"></label>
            <label class="block"><span class="label">PSN terkait (opsional)</span>
                <select name="psn_id" class="{{ $kelas }}"><option value="">Tidak terkait PSN tertentu</option>
                    @foreach ($opsiPsn as $p)<option value="{{ $p->id }}" @selected((int) old('psn_id', $k->psn_id) === $p->id)>{{ $p->kode_psn ? $p->kode_psn.' · ' : '' }}{{ \Illuminate\Support\Str::limit($p->nama, 70) }}</option>@endforeach
                </select></label>
            <div x-show="jenis !== 'VIDEO'">
                <span class="label">Gambar sampul (opsional)</span>
                @if ($k->sampul_path)
                    <img src="{{ route('info.berkas', $k) }}" alt="" class="mt-1 aspect-video w-full rounded object-cover">
                    <label class="mt-1 flex items-center gap-1 text-label text-red-700"><input type="checkbox" name="hapus_sampul" value="1" class="rounded border-slate-300 text-red-600"> Hapus sampul</label>
                @endif
                <input type="file" name="sampul" accept="{{ collect($cfg['foto_ekstensi'])->map(fn ($e) => '.'.$e)->implode(',') }}" class="mt-1 block w-full text-isi">
                <p class="label mt-1">Bila kosong, kartu memakai foto galeri pertama.</p>
            </div>
            <label class="block"><span class="label">Nama sumber</span><input name="sumber_nama" value="{{ old('sumber_nama', $k->sumber_nama) }}" maxlength="255" placeholder="mis. Siaran Pers Kementerian PU" class="{{ $kelas }}"></label>
            <label class="block"><span class="label">Tautan sumber</span><input type="url" name="sumber_url" value="{{ old('sumber_url', $k->sumber_url) }}" maxlength="1000" placeholder="https://…" class="{{ $kelas }}"></label>
            <fieldset class="border-t border-slate-100 pt-3">
                <legend class="label">Status</legend>
                @foreach (InfoKonten::STATUS as $kode => $l)
                    <label class="mt-1 flex items-center gap-2 text-isi"><input type="radio" name="status" value="{{ $kode }}" @checked(old('status', $k->status ?? 'DRAF') === $kode) class="text-aksen">
                        {{ $l }} <span class="label">{{ $kode === 'DRAF' ? '(hanya terlihat pengelola)' : '(terlihat semua pengguna)' }}</span></label>
                @endforeach
            </fieldset>
            <button class="tombol-primer w-full">Simpan</button>
        </aside>
    </form>
</x-app-layout>
