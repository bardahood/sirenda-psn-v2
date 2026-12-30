{{-- Tab menu Laporan: Laporan Presiden (per cut-off) dan Laporan Semester PSN (rekap enam bulan). Filter global ikut terbawa. --}}
@php($tabLaporan = [['laporan.index', 'Laporan Presiden'], ['laporan.semester', 'Laporan Semester']])
<nav class="flex gap-1 border-b border-slate-200" aria-label="Jenis laporan">
    @foreach ($tabLaporan as [$rute, $label])
        <a :href="$store.filter.tautan('{{ route($rute, [], false) }}')" href="{{ route($rute, request()->except(['smt', 'page'])) }}"
           @class(['-mb-px border-b-2 px-3 py-2 text-isi font-semibold', 'border-primer text-primer' => request()->routeIs($rute), 'border-transparent text-slate-500 hover:text-slate-800' => ! request()->routeIs($rute)])
           @if (request()->routeIs($rute)) aria-current="page" @endif>{{ $label }}</a>
    @endforeach
</nav>
