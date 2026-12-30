@use('App\Models\InfoKonten')
@use('App\Support\Info\Sematan')
@php
    // Isi artikel: teks di-escape, paragraf dipisah baris kosong, tautan http(s) dapat diklik.
    $paragraf = collect(preg_split("/\R{2,}/", trim((string) $k->isi)))->filter()->map(fn ($p) => nl2br(preg_replace('~(https?://[^\s<]+)~',
        '<a href="$1" target="_blank" rel="noopener noreferrer" class="break-all text-aksen-700 hover:underline">$1</a>', e(trim($p)))));
    $foto = $k->media->map(fn ($m) => ['src' => route('info.media', $m->id), 'ket' => $m->keterangan])->values();
@endphp
<x-app-layout judul="Info PSN" :subjudul="InfoKonten::JENIS[$k->jenis]">
    <x-slot:aksi>
        <a href="{{ route('info.index') }}" class="tombol-garis py-1.5">← Semua info</a>
        @if ($kelola)
            <a href="{{ route('info.edit', $k) }}" class="tombol-garis py-1.5">Ubah</a>
            <form method="POST" action="{{ route('info.destroy', $k) }}" x-data @submit="confirm('Hapus info ini?') || $event.preventDefault()">@csrf @method('DELETE')
                <button class="tombol-garis border-red-300 py-1.5 text-red-700 hover:bg-red-50">Hapus</button></form>
        @endif
    </x-slot:aksi>

    <div class="mx-auto grid max-w-[1400px] grid-cols-12 gap-6" x-data="{ foto: @js($foto), aktif: null }" @keydown.escape.window="aktif = null"
         @keydown.arrow-right.window="aktif !== null && (aktif = (aktif + 1) % foto.length)" @keydown.arrow-left.window="aktif !== null && (aktif = (aktif - 1 + foto.length) % foto.length)">
        <article class="kartu col-span-12 lg:col-span-8">
            @if (session('status'))<div class="mb-4 rounded-kartu border border-green-200 bg-green-50 p-3 text-green-800" role="status">{{ session('status') }}</div>@endif
            <p class="flex flex-wrap items-center gap-2 text-label text-slate-500">
                <span>{{ $k->tanggal->translatedFormat('l, j F Y') }}</span>
                @if ($k->status === 'DRAF')<span class="badge bg-amber-50 text-amber-900 ring-amber-600/40">Draf: belum terlihat pengguna lain</span>@endif
                @if ($k->psn)<a href="{{ route('proyek.show', $k->psn_id) }}" class="text-aksen-700 hover:underline">PSN: {{ $k->psn->nama }}</a>@endif
            </p>
            <h1 class="mt-2 text-2xl font-bold leading-tight text-primer">{{ $k->judul }}</h1>
            @if ($k->ringkasan)<p class="mt-2 text-[15px] text-slate-700">{{ $k->ringkasan }}</p>@endif

            @if ($sematan)
                <div @class(['mt-5 overflow-hidden rounded-lg bg-black', 'mx-auto aspect-[9/16] max-w-sm' => in_array($sematan['penyedia'], Sematan::VERTIKAL, true), 'aspect-video' => ! in_array($sematan['penyedia'], Sematan::VERTIKAL, true)])>
                    <iframe src="{{ $sematan['src'] }}" title="{{ $k->judul }}" class="h-full w-full" loading="lazy" referrerpolicy="strict-origin-when-cross-origin"
                            allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" allowfullscreen></iframe>
                </div>
                <p class="label mt-1">Video dari {{ Sematan::PENYEDIA[$sematan['penyedia']] }} · <a href="{{ $k->video_url }}" target="_blank" rel="noopener noreferrer" class="text-aksen-700 hover:underline">buka di sumber aslinya</a></p>
            @elseif ($k->sampul_path)
                <img src="{{ route('info.berkas', $k) }}" alt="" class="mt-5 w-full rounded-lg object-cover">
            @endif

            @if ($paragraf->isNotEmpty())
                <div class="mt-5 space-y-4 text-[15px] leading-relaxed text-slate-800">
                    @foreach ($paragraf as $p)<p>{!! $p !!}</p>@endforeach
                </div>
            @endif

            @if ($foto->isNotEmpty())
                <h2 class="judul-panel mb-3 mt-6">Galeri foto <span class="label font-normal">{{ $foto->count() }} foto · klik untuk memperbesar</span></h2>
                <ul class="grid grid-cols-2 gap-2 sm:grid-cols-3">
                    @foreach ($k->media as $i => $m)
                        <li><button type="button" class="group block w-full overflow-hidden rounded-lg bg-slate-100 text-left" @click="aktif = {{ $i }}">
                            <img src="{{ route('info.media', $m->id) }}" alt="{{ $m->keterangan }}" loading="lazy" class="aspect-[4/3] w-full object-cover transition group-hover:scale-105">
                            @if ($m->keterangan)<span class="block truncate px-2 py-1 text-[11px] text-slate-600">{{ $m->keterangan }}</span>@endif
                        </button></li>
                    @endforeach
                </ul>
            @endif

            @if ($k->sumber_nama || $k->sumber_url)
                <p class="mt-6 border-t border-slate-100 pt-3 text-label text-slate-600">Sumber:
                    @if ($k->sumber_url)<a href="{{ $k->sumber_url }}" target="_blank" rel="noopener noreferrer" class="text-aksen-700 hover:underline">{{ $k->sumber_nama ?: $k->sumber_url }}</a>@else{{ $k->sumber_nama }}@endif</p>
            @endif
            <p class="label mt-2">Ditulis oleh {{ $k->penulis?->name ?? 'Sistem' }} · dibaca {{ number_format($k->dilihat + 1, 0, ',', '.') }} kali</p>
        </article>

        <aside class="col-span-12 space-y-4 lg:col-span-4" aria-labelledby="h-lain">
            <h2 id="h-lain" class="judul-panel">Info lainnya</h2>
            @forelse ($lain as $l)
                <a href="{{ route('info.show', $l) }}" class="kartu flex gap-3 !p-3 hover:shadow-md">
                    @if ($g = $l->gambarKartu())<img src="{{ $g }}" alt="" loading="lazy" class="h-16 w-24 shrink-0 rounded object-cover">@endif
                    <span class="min-w-0"><span class="label">{{ InfoKonten::JENIS[$l->jenis] }} · {{ $l->tanggal->translatedFormat('j M Y') }}</span>
                        <span class="line-clamp-2 block text-isi font-semibold text-slate-900">{{ $l->judul }}</span></span>
                </a>
            @empty
                <p class="text-isi text-slate-500">Belum ada info lain.</p>
            @endforelse
        </aside>

        {{-- Penampil foto --}}
        <div x-show="aktif !== null" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/85 p-4" role="dialog" aria-modal="true" aria-label="Penampil foto" @click.self="aktif = null">
            <button type="button" class="absolute right-4 top-4 rounded-full bg-white/10 p-2 text-white hover:bg-white/20" @click="aktif = null" aria-label="Tutup">✕</button>
            <button type="button" class="absolute left-4 rounded-full bg-white/10 p-3 text-white hover:bg-white/20" @click="aktif = (aktif - 1 + foto.length) % foto.length" aria-label="Foto sebelumnya">‹</button>
            <figure class="max-h-full max-w-5xl text-center">
                <img :src="aktif !== null ? foto[aktif].src : ''" alt="" class="max-h-[80vh] rounded-lg object-contain">
                <figcaption class="mt-2 text-sm text-white" x-text="aktif !== null ? (foto[aktif].ket || '') + ' (' + (aktif + 1) + '/' + foto.length + ')' : ''"></figcaption>
            </figure>
            <button type="button" class="absolute right-4 rounded-full bg-white/10 p-3 text-white hover:bg-white/20" @click="aktif = (aktif + 1) % foto.length" aria-label="Foto berikutnya">›</button>
        </div>
    </div>
</x-app-layout>
