{{--
    Paginasi Alpine, tampilan identik dengan vendor/pagination/tailwind.
    meta: ekspresi Alpine objek {halaman, halaman_terakhir, total, per_halaman}; ke: nama metode pindah halaman.
    Contoh: <x-paginasi-alpine meta="metaReg" ke="keReg" />
--}}
@props(['meta' => 'meta', 'ke' => 'ke', 'label' => 'Navigasi halaman'])
@php($m = '('.$meta.' ?? {})')
<nav {{ $attributes->merge(['class' => 'paginasi']) }} aria-label="{{ $label }}" x-show="{{ $m }}.halaman_terakhir > 1" x-cloak>
    <p class="paginasi-info">
        Menampilkan
        <span class="font-semibold text-slate-800" x-text="(({{ $m }}.halaman - 1) * ({{ $m }}.per_halaman ?? 25) + 1).toLocaleString('id-ID')"></span>–<span class="font-semibold text-slate-800" x-text="Math.min({{ $m }}.halaman * ({{ $m }}.per_halaman ?? 25), {{ $m }}.total ?? 0).toLocaleString('id-ID')"></span>
        dari <span class="font-semibold text-slate-800" x-text="({{ $m }}.total ?? 0).toLocaleString('id-ID')"></span> data
    </p>

    <div class="paginasi-grup">
        <button type="button" class="paginasi-panah rounded-l-lg" aria-label="Sebelumnya" :disabled="{{ $m }}.halaman <= 1" @click="{{ $ke }}({{ $m }}.halaman - 1)">
            <svg class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M11.78 5.22a.75.75 0 0 1 0 1.06L8.06 10l3.72 3.72a.75.75 0 1 1-1.06 1.06l-4.25-4.25a.75.75 0 0 1 0-1.06l4.25-4.25a.75.75 0 0 1 1.06 0Z" clip-rule="evenodd"/></svg>
        </button>
        <template x-for="(h, i) in $halaman({{ $m }}.halaman, {{ $m }}.halaman_terakhir)" :key="i + '-' + h">
            <button type="button" x-text="h" @click="{{ $ke }}(h)"
                    :disabled="h === '…' || h === {{ $m }}.halaman"
                    :aria-current="h === {{ $m }}.halaman ? 'page' : null"
                    :aria-label="h === '…' ? null : 'Halaman ' + h"
                    :class="h === '…' ? 'paginasi-celah hidden sm:inline-flex' : (h === {{ $m }}.halaman ? 'paginasi-aktif' : 'paginasi-item hidden sm:inline-flex')"></button>
        </template>
        <button type="button" class="paginasi-panah rounded-r-lg" aria-label="Berikutnya" :disabled="{{ $m }}.halaman >= {{ $m }}.halaman_terakhir" @click="{{ $ke }}({{ $m }}.halaman + 1)">
            <svg class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M8.22 5.22a.75.75 0 0 1 1.06 0l4.25 4.25a.75.75 0 0 1 0 1.06l-4.25 4.25a.75.75 0 0 1-1.06-1.06L11.94 10 8.22 6.28a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd"/></svg>
        </button>
    </div>
</nav>
