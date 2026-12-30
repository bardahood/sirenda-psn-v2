{{-- Laporan Semester PSN: rekap kinerja enam bulan dari snapshot cut-off terbit, sesuai filter global. --}}
<x-app-layout judul="Laporan Semester PSN">
    <x-slot:filter>
        <x-filter-global />
    </x-slot:filter>

    @php
        $smt = $d ? $d['periode']['tahun'].'-'.$d['periode']['semester'] : null;
        // Tautan unduhan: filter global dari store + semester terpilih.
        $unduh = fn (string $rute) => "\$store.filter.tautan('".route($rute, [], false)."') + (\$store.filter.qs() ? '&' : '?') + 'smt={$smt}'";
    @endphp
    <div class="mx-auto max-w-[980px] space-y-4" x-data @filter-berubah.window="window.location.reload()">
        @include('laporan._tab')

        <div class="flex flex-wrap items-center gap-2">
            <label class="flex items-center gap-2 text-label text-slate-600">
                Semester
                <select class="rounded-lg border-slate-300 py-1.5 text-isi" aria-label="Pilih semester"
                        @change="const u = new URL(window.location.href); u.searchParams.set('smt', $event.target.value); window.location.href = u.toString()">
                    @forelse ($semester as $s)
                        <option value="{{ $s['tahun'] }}-{{ $s['semester'] }}" @selected($smt === $s['tahun'].'-'.$s['semester'])>{{ $s['label'] }}</option>
                    @empty
                        <option value="">Belum ada cut-off terbit</option>
                    @endforelse
                </select>
            </label>
            <span class="mr-auto"></span>
            <p class="order-last w-full text-label text-slate-600">
                @if ($d)
                    Cut-off akhir <b class="text-slate-900">{{ $d['periode']['akhir_tanggal'] }}</b>@if ($d['periode']['pembanding_tanggal']) · pembanding <b class="text-slate-900">{{ $d['periode']['pembanding_tanggal'] }}</b>@endif
                @endif
            </p>
            @if ($d)
                <a :href="{{ $unduh('laporan.semester-pdf') }}" href="{{ route('laporan.semester-pdf', request()->query() + ['smt' => $smt]) }}" class="tombol-primer">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 4v12m0 0-4-4m4 4 4-4M5 20h14"/></svg>Unduh PDF
                </a>
                <a :href="{{ $unduh('laporan.semester-docx') }}" href="{{ route('laporan.semester-docx', request()->query() + ['smt' => $smt]) }}" class="tombol-garis">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 4v12m0 0-4-4m4 4 4-4M5 20h14"/></svg>Unduh Word
                </a>
                <a :href="{{ $unduh('laporan.semester-xlsx') }}" href="{{ route('laporan.semester-xlsx', request()->query() + ['smt' => $smt]) }}" class="tombol-garis">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 4v12m0 0-4-4m4 4 4-4M5 20h14"/></svg>Lampiran Excel
                </a>
            @endif
        </div>

        @if ($d)
            <article class="kartu overflow-x-auto !p-6 md:!p-10" aria-label="Pratinjau Laporan Semester PSN">
                @include('laporan.presiden._gaya')
                <div style="zoom: 1.4">@include('laporan.semester._isi')</div>
            </article>
        @else
            <section class="kartu text-center text-slate-600">Belum ada cut-off terbit pada semester ini. Terbitkan snapshot terlebih dahulu (php artisan psn:snapshot YYYY-MM --terbit).</section>
        @endif
    </div>
</x-app-layout>
