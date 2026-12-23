{{-- Panduan & SOP: daftar dokumen serah terima. --}}
<x-app-layout judul="Panduan & SOP">
    <div class="mx-auto max-w-[1200px] space-y-5">
        <section class="kartu">
            <h2 class="judul-panel">Panduan &amp; SOP Dashboard PSN</h2>
            <p class="label">Dokumen penggunaan, pemutakhiran data, dan tata kelola. Isi halaman ini sama dengan berkas di folder <code>docs/</code> aplikasi sehingga selalu sesuai versi terpasang.</p>
        </section>
        <ul class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">
            @foreach ($dokumen as $slug => $d)
                <li>
                    <a href="{{ route('panduan.show', $slug) }}" class="kartu block h-full hover:ring-2 hover:ring-aksen/40">
                        <span class="flex items-center gap-2">
                            <b class="text-isi text-primer">{{ $d['judul'] }}</b>
                            @if ($d['izin'])<span class="badge bg-slate-100 text-slate-700 ring-slate-400/40">Administrator</span>@endif
                        </span>
                        <p class="label mt-1">{{ $d['ringkas'] }}</p>
                    </a>
                </li>
            @endforeach
        </ul>
    </div>
</x-app-layout>
