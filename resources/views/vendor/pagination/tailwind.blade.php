{{-- Paginasi seragam seluruh aplikasi (gaya Tailwind UI). Versi Alpine: components/paginasi-alpine. --}}
@if ($paginator->hasPages())
    @php
        $hal = $paginator->currentPage();
        $akhir = method_exists($paginator, 'lastPage') ? $paginator->lastPage() : $hal + ($paginator->hasMorePages() ? 1 : 0);
        $angka = fn ($n) => number_format((int) $n, 0, ',', '.');
    @endphp
    <nav class="paginasi" role="navigation" aria-label="Navigasi halaman">
        <p class="paginasi-info">
            @if (method_exists($paginator, 'total'))
                Menampilkan <span class="font-semibold text-slate-800">{{ $angka($paginator->firstItem()) }}</span>–<span class="font-semibold text-slate-800">{{ $angka($paginator->lastItem()) }}</span>
                dari <span class="font-semibold text-slate-800">{{ $angka($paginator->total()) }}</span> data
            @else
                Halaman <span class="font-semibold text-slate-800">{{ $hal }}</span>
            @endif
        </p>

        <div class="paginasi-grup">
            @if ($paginator->onFirstPage())
                <span class="paginasi-panah-mati rounded-l-lg" aria-disabled="true" aria-label="Sebelumnya">
                    <svg class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M11.78 5.22a.75.75 0 0 1 0 1.06L8.06 10l3.72 3.72a.75.75 0 1 1-1.06 1.06l-4.25-4.25a.75.75 0 0 1 0-1.06l4.25-4.25a.75.75 0 0 1 1.06 0Z" clip-rule="evenodd"/></svg>
                </span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="paginasi-panah rounded-l-lg" aria-label="Sebelumnya">
                    <svg class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M11.78 5.22a.75.75 0 0 1 0 1.06L8.06 10l3.72 3.72a.75.75 0 1 1-1.06 1.06l-4.25-4.25a.75.75 0 0 1 0-1.06l4.25-4.25a.75.75 0 0 1 1.06 0Z" clip-rule="evenodd"/></svg>
                </a>
            @endif

            @foreach (\App\Support\Paginasi::daftar($hal, $akhir) as $h)
                @if ($h === '…')
                    <span class="paginasi-celah hidden sm:inline-flex">…</span>
                @elseif ($h === $hal)
                    <span class="paginasi-aktif" aria-current="page">{{ $h }}</span>
                @else
                    <a href="{{ $paginator->url($h) }}" class="paginasi-item hidden sm:inline-flex" aria-label="Halaman {{ $h }}">{{ $h }}</a>
                @endif
            @endforeach

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="paginasi-panah rounded-r-lg" aria-label="Berikutnya">
                    <svg class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M8.22 5.22a.75.75 0 0 1 1.06 0l4.25 4.25a.75.75 0 0 1 0 1.06l-4.25 4.25a.75.75 0 0 1-1.06-1.06L11.94 10 8.22 6.28a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd"/></svg>
                </a>
            @else
                <span class="paginasi-panah-mati rounded-r-lg" aria-disabled="true" aria-label="Berikutnya">
                    <svg class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M8.22 5.22a.75.75 0 0 1 1.06 0l4.25 4.25a.75.75 0 0 1 0 1.06l-4.25 4.25a.75.75 0 0 1-1.06-1.06L11.94 10 8.22 6.28a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd"/></svg>
                </span>
            @endif
        </div>
    </nav>
@endif
