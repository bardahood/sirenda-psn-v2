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
            @php($pilihanPsn = $opsiPsn->map(fn ($p) => ['id' => $p->id, 'kode' => $p->kode_psn, 'nama' => $p->nama])->values())
            {{-- PSN terkait: kotak pencarian nama atau kode PSN (combobox), nilai dikirim lewat input tersembunyi psn_id. --}}
            <div class="relative" x-data="pilihPsn(@js($pilihanPsn), @js(old('psn_id', $k->psn_id)))" @click.outside="buka = false">
                <label for="cari-psn" class="label">PSN terkait (opsional)</label>
                <input type="hidden" name="psn_id" :value="terpilih?.id ?? ''">
                <div class="relative">
                    <input id="cari-psn" type="text" role="combobox" autocomplete="off" aria-autocomplete="list" aria-controls="daftar-psn" :aria-expanded="buka"
                           :aria-activedescendant="buka && hasil[aktif] ? 'psn-opsi-' + hasil[aktif].id : null"
                           x-model="cari" @focus="buka = true" @input="buka = true; aktif = 0" @keydown.down.prevent="geser(1)" @keydown.up.prevent="geser(-1)"
                           @keydown.enter.prevent="hasil[aktif] && pilih(hasil[aktif])" @keydown.escape="buka = false"
                           placeholder="Ketik nama atau kode PSN, mis. R.6-2026 atau Bendungan" class="{{ $kelas }} pr-8">
                    <button type="button" x-show="terpilih" x-cloak @click="hapus()" class="absolute right-2 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-700" aria-label="Kosongkan PSN terkait">✕</button>
                </div>
                <ul id="daftar-psn" role="listbox" x-show="buka" x-cloak class="absolute z-30 mt-1 max-h-72 w-full overflow-y-auto rounded-lg border border-slate-200 bg-white py-1 shadow-lg">
                    <li role="option" :aria-selected="!terpilih" @click="hapus(); buka = false" class="cursor-pointer px-3 py-1.5 text-isi text-slate-500 hover:bg-slate-50">Tidak terkait PSN tertentu</li>
                    <template x-for="(p, i) in hasil" :key="p.id">
                        <li :id="'psn-opsi-' + p.id" role="option" :aria-selected="terpilih?.id === p.id" @click="pilih(p)" @mouseenter="aktif = i"
                            class="cursor-pointer px-3 py-1.5 text-isi" :class="i === aktif ? 'bg-aksen-50' : ''">
                            <span class="block text-label text-slate-500" x-text="p.kode || 'tanpa kode'"></span>
                            <span class="block text-slate-800" x-text="p.nama"></span>
                        </li>
                    </template>
                    <li x-show="!hasil.length" class="px-3 py-2 text-isi text-slate-500">Tidak ada PSN yang cocok.</li>
                    <li x-show="lebih" class="px-3 py-1.5 text-label text-slate-500" x-text="'Menampilkan ' + hasil.length + ' dari ' + jumlahCocok + ' PSN; persempit kata kunci.'"></li>
                </ul>
                <p x-show="terpilih" x-cloak class="label mt-1">Terpilih: <span class="text-slate-700" x-text="(terpilih?.kode ? terpilih.kode + ' · ' : '') + terpilih?.nama"></span></p>
            </div>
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
