@use('App\Models\InfoKonten')
@php
    $tautan = fn (array $ubah) => route('info.index', array_filter(array_merge($filter, $ubah), fn ($v) => $v !== null && $v !== ''));
    $ikon = ['BERITA' => 'M4 4h12a2 2 0 0 1 2 2v12a2 2 0 0 0 2 2H6a2 2 0 0 1-2-2V4Zm4 4h6M8 12h6M8 16h4', 'GALERI' => 'M4 5h16v14H4zM4 15l4-4 5 5 3-3 4 4M15 9h.01',
        'VIDEO' => 'M4 6h12v12H4zM16 10l4-2v8l-4-2'];
    $warna = ['BERITA' => 'bg-aksen-50 text-aksen-700 ring-aksen/30', 'GALERI' => 'bg-green-50 text-green-800 ring-green-600/40', 'VIDEO' => 'bg-red-50 text-red-800 ring-red-600/40'];
@endphp
<x-app-layout judul="Info PSN" subjudul="Berita, galeri foto, dan video kegiatan Proyek Strategis Nasional">
    <x-slot:aksi>
        @if ($kelola)
            <div class="relative" x-data="{ buka: false }" @click.outside="buka = false" @keydown.escape="buka = false">
                <button type="button" class="tombol-primer py-1.5" @click="buka = !buka" :aria-expanded="buka">+ Tulis info</button>
                <div x-show="buka" x-cloak class="absolute right-0 z-30 mt-1 w-48 rounded-lg border border-slate-200 bg-white py-1 shadow-lg">
                    @foreach (InfoKonten::JENIS as $k => $l)
                        <a href="{{ route('info.create', ['jenis' => $k] + (($filter['psn'] ?? null) ? ['psn' => $filter['psn']] : [])) }}" class="block px-3 py-1.5 text-isi hover:bg-slate-50">{{ $l }}</a>
                    @endforeach
                </div>
            </div>
        @endif
    </x-slot:aksi>

    <div class="mx-auto max-w-[1600px] space-y-5">
        @if (session('status'))<div class="rounded-kartu border border-green-200 bg-green-50 p-3 text-green-800" role="status">{{ session('status') }}</div>@endif

        <div class="flex flex-wrap items-end gap-3">
            <nav class="flex gap-1 border-b border-slate-200" aria-label="Jenis info">
                @foreach (['' => 'Semua'] + InfoKonten::JENIS as $k => $l)
                    @php($aktif = ($filter['jenis'] ?? '') === $k)
                    <a href="{{ $tautan(['jenis' => $k ?: null, 'page' => null]) }}" @if ($aktif) aria-current="page" @endif
                       @class(['-mb-px border-b-2 px-3 py-2 text-[13px]', 'border-aksen font-semibold text-aksen-700' => $aktif, 'border-transparent text-slate-600 hover:text-slate-900' => ! $aktif])>
                        {{ $l }} <span class="label">{{ $jumlah[$k ?: 'SEMUA'] ?? 0 }}</span></a>
                @endforeach
            </nav>
            <form method="GET" class="ml-auto flex flex-wrap items-end gap-2">
                @foreach (['jenis', 'psn'] as $kunci)@if ($filter[$kunci] ?? null)<input type="hidden" name="{{ $kunci }}" value="{{ $filter[$kunci] }}">@endif @endforeach
                @if ($kelola)
                    <label class="text-isi"><span class="label block">Status</span>
                        <select name="status" class="mt-1 rounded-lg border-slate-300 py-1.5 text-isi"><option value="">Semua</option>@foreach (InfoKonten::STATUS as $k => $l)<option value="{{ $k }}" @selected(($filter['status'] ?? '') === $k)>{{ $l }}</option>@endforeach</select></label>
                @endif
                <label class="text-isi"><span class="label block">Cari</span>
                    <input type="search" name="q" value="{{ $filter['q'] ?? '' }}" maxlength="100" placeholder="Judul atau ringkasan…" class="mt-1 w-60 rounded-lg border-slate-300 py-1.5 text-isi"></label>
                <button class="tombol-garis py-1.5">Cari</button>
            </form>
        </div>
        @if ($psnFilter)
            <p class="text-isi">Info terkait PSN <b>{{ $psnFilter }}</b> · <a href="{{ $tautan(['psn' => null, 'page' => null]) }}" class="text-aksen-700 hover:underline">tampilkan semua</a></p>
        @endif

        @if ($konten->isEmpty())
            <div class="kartu py-12 text-center text-slate-600">
                <p class="judul-panel">Belum ada info</p>
                <p class="mt-1">{{ $kelola ? 'Klik "+ Tulis info" untuk menambahkan berita, galeri foto, atau video.' : 'Info PSN akan tampil di sini setelah diterbitkan.' }}</p>
            </div>
        @else
            <ul class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3 2xl:grid-cols-4">
                @foreach ($konten as $k)
                    @php($gambar = $k->gambarKartu())
                    <li>
                        <a href="{{ route('info.show', $k) }}" class="kartu group flex h-full flex-col overflow-hidden !p-0 transition hover:shadow-md focus:outline-none focus-visible:ring-2 focus-visible:ring-aksen">
                            <span class="relative block aspect-video bg-slate-100">
                                @if ($gambar)
                                    <img src="{{ $gambar }}" alt="" loading="lazy" class="h-full w-full object-cover">
                                @else
                                    <span class="flex h-full items-center justify-center text-slate-400"><svg class="h-12 w-12" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true"><path d="{{ $ikon[$k->jenis] }}"/></svg></span>
                                @endif
                                @if ($k->jenis === 'VIDEO')
                                    <span class="absolute inset-0 flex items-center justify-center" aria-hidden="true"><span class="flex h-12 w-12 items-center justify-center rounded-full bg-black/60 text-white"><svg class="ml-1 h-6 w-6" fill="currentColor" viewBox="0 0 24 24"><path d="M8 5v14l11-7z"/></svg></span></span>
                                @elseif ($k->jenis === 'GALERI' && $k->media->count())
                                    <span class="absolute bottom-2 right-2 rounded bg-black/60 px-1.5 py-0.5 text-[11px] text-white">{{ $k->media->count() }} foto</span>
                                @endif
                            </span>
                            <span class="flex flex-1 flex-col p-4">
                                <span class="flex flex-wrap items-center gap-1.5 text-[11px] text-slate-500">
                                    <span class="badge {{ $warna[$k->jenis] }} !py-0 !text-[10.5px]">{{ InfoKonten::JENIS[$k->jenis] }}</span>
                                    @if ($k->status === 'DRAF')<span class="badge bg-amber-50 text-amber-900 ring-amber-600/40 !py-0 !text-[10.5px]">Draf</span>@endif
                                    <span>{{ $k->tanggal->translatedFormat('j M Y') }}</span>
                                </span>
                                <span class="mt-1.5 line-clamp-2 font-semibold text-slate-900 group-hover:text-aksen-700">{{ $k->judul }}</span>
                                @if ($k->ringkasan)<span class="mt-1 line-clamp-3 text-isi text-slate-600">{{ $k->ringkasan }}</span>@endif
                                @if ($k->psn)<span class="mt-auto block truncate pt-2 text-[11px] text-slate-500" title="{{ $k->psn->nama }}">PSN: {{ $k->psn->nama }}</span>@endif
                            </span>
                        </a>
                    </li>
                @endforeach
            </ul>
            <div>{{ $konten->links() }}</div>
        @endif
    </div>
</x-app-layout>
