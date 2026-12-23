{{-- Pilihan tampilan dashboard; tautan membawa filter global (query string). Hanya tab yang diizinkan peran
     (Pengaturan > Peran & Hak Akses, config psn_dashboard.rbac.tab_dashboard). --}}
@php($tabBoleh = \App\Support\TabDashboard::diizinkan(auth()->user()))
{{-- Layar sempit: bilah tab digulir ke samping di dalam dirinya, halaman tidak melebar. --}}
<nav class="flex min-w-0 max-w-full overflow-x-auto rounded-lg border border-slate-200 bg-white p-0.5 text-[12px] [scrollbar-width:thin]" aria-label="Tampilan dashboard">
    @foreach (\App\Support\TabDashboard::daftar() as $kode => $tab)
        @continue(! in_array($kode, $tabBoleh, true))
        @php($aktif = request()->routeIs($tab['rute']))
        <a :href="$store.filter.tautan('{{ parse_url(route($tab['rute']), PHP_URL_PATH) }}')" @if ($aktif) aria-current="page" @endif
           @class(['whitespace-nowrap rounded-md px-2.5 py-1', 'bg-primer font-semibold text-white' => $aktif, 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' => ! $aktif])>{{ $tab['label'] }}</a>
    @endforeach
</nav>
