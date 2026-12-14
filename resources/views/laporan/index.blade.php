{{-- Menu Laporan: Laporan Presiden (ringkasan eksekutif + lampiran PSN prioritas) sesuai cut-off & filter global. --}}
<x-app-layout judul="Laporan Presiden">
    <x-slot:filter>
        <x-filter-global />
    </x-slot:filter>

    <div class="mx-auto max-w-[980px] space-y-4" x-data @filter-berubah.window="window.location.reload()">
        @include('laporan._tab')

        <div class="flex flex-wrap items-center gap-2">
            <p class="mr-auto text-label text-slate-600">
                @if ($cutoff)
                    Pratinjau cut-off <b class="text-slate-900">{{ $cutoff->tanggal_cutoff->translatedFormat('j F Y') }}</b> · angka dari snapshot terbit, sama dengan dashboard.
                @endif
            </p>
            @if ($cutoff)
                <a :href="$store.filter.tautan('{{ route('laporan.presiden-pdf', [], false) }}')" href="{{ route('laporan.presiden-pdf', request()->query()) }}" class="tombol-primer">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 4v12m0 0-4-4m4 4 4-4M5 20h14"/></svg>Unduh PDF
                </a>
                <a :href="$store.filter.tautan('{{ route('laporan.presiden-docx', [], false) }}')" href="{{ route('laporan.presiden-docx', request()->query()) }}" class="tombol-garis">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 4v12m0 0-4-4m4 4 4-4M5 20h14"/></svg>Unduh Word
                </a>
            @endif
            <a href="{{ route('laporan.arsip') }}" class="tombol-garis">Arsip &amp; data pendukung</a>
        </div>

        @if ($cutoff)
            {{-- Ukuran huruf laporan disetel untuk A4; di layar diperbesar (zoom) agar nyaman dibaca. --}}
            <article class="kartu overflow-x-auto !p-6 md:!p-10" aria-label="Pratinjau Laporan Presiden">
                @include('laporan.presiden._gaya')
                <div style="zoom: 1.4">@include('laporan.presiden._isi')</div>
            </article>
        @else
            <section class="kartu text-center text-slate-600">Belum ada cut-off yang diterbitkan. Terbitkan snapshot terlebih dahulu (php artisan psn:snapshot YYYY-MM --terbit).</section>
        @endif
    </div>
</x-app-layout>
