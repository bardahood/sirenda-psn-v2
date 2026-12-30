{{-- Satu dokumen panduan/SOP (Markdown dari docs/, HTML mentah di-escape). --}}
<x-app-layout :judul="$d['judul']">
    <div class="mx-auto grid max-w-[1376px] grid-cols-12 gap-6">
        <nav class="col-span-12 lg:col-span-3 print:hidden" aria-label="Daftar panduan">
            <div class="kartu lg:sticky lg:top-24">
                <a href="{{ route('panduan.index') }}" class="label text-aksen-700 hover:underline">Panduan &amp; SOP</a>
                <ul class="mt-2 space-y-0.5">
                    @foreach ($dokumen as $s => $x)
                        <li><a href="{{ route('panduan.show', $s) }}" @if ($s === $slug) aria-current="page" @endif
                               @class(['block rounded-lg px-3 py-1.5 text-isi', 'bg-aksen-50 font-semibold text-primer' => $s === $slug, 'hover:bg-slate-50' => $s !== $slug])>{{ $x['judul'] }}</a></li>
                    @endforeach
                </ul>
                <button type="button" x-data @click="window.print()" class="tombol-garis mt-3 w-full py-1.5">Cetak / simpan PDF</button>
            </div>
        </nav>
        <article class="kartu isi-dokumen col-span-12 lg:col-span-9">
            {!! $html !!}
        </article>
    </div>
</x-app-layout>
