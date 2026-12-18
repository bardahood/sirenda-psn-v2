{{-- Detail kunjungan lapangan: verifikasi, temuan → isu, dan foto/dokumen bukti. --}}
@php
    $h = $cfg['hasil_verifikasi'][$k->hasil_verifikasi] ?? ['label' => $k->hasil_verifikasi, 'nada' => 'TANPA_DATA'];
    $kelasIsu = ['TERBUKA' => 'BERISIKO', 'PROSES' => 'DRAFT', 'SELESAI' => 'ON_TRACK'];
    $foto = $k->dokumen->filter(fn ($d) => ! $d->adalahTautan() && str_starts_with((string) $d->mime, 'image/'));
    $rincian = ['Kondisi aktual' => $k->kondisi_aktual, 'Temuan' => $k->temuan, 'Rekomendasi' => $k->rekomendasi, 'Tindak lanjut' => $k->tindak_lanjut];
@endphp
<x-app-layout judul="Kunjungan Lapangan">
    <div class="mx-auto max-w-[1200px] space-y-5">
        <nav class="text-label" aria-label="Remah roti">
            <a href="{{ route('lapangan.index') }}" class="text-aksen-700 hover:underline">Monitoring Lapangan</a> / Kunjungan {{ $k->tanggal_kunjungan->translatedFormat('j M Y') }}
        </nav>

        <section class="kartu flex flex-wrap items-start gap-x-8 gap-y-3" aria-label="Ringkasan kunjungan">
            <div class="mr-auto max-w-3xl">
                <p class="label">{{ $k->psn?->kode_psn }} · <a href="{{ route('proyek.show', ['psn' => $k->psn_id, 'tab' => 'dokumen']) }}" class="text-aksen-700 hover:underline">{{ $k->psn?->nama }}</a></p>
                <h2 class="mt-1 text-panel font-bold text-primer">{{ $k->lokasi }}</h2>
                <p class="label mt-1">{{ $k->tanggal_kunjungan->translatedFormat('l, j F Y') }} · Tim: {{ $k->tim }}</p>
            </div>
            <div class="space-y-1 text-right">
                <span class="badge-{{ $h['nada'] }}"><span class="titik-{{ $h['nada'] }}"></span>Verifikasi: {{ $h['label'] }}</span>
                @if ($k->progres_lapangan !== null)<p class="label">Progres fisik di lapangan {{ number_format($k->progres_lapangan, 2, ',', '.') }}%</p>@endif
                @if ($bolehUbah)
                    <div class="flex justify-end gap-2 pt-1">
                        <a href="{{ route('lapangan.edit', $k) }}" class="tombol-garis py-1">Ubah</a>
                        <form method="POST" action="{{ route('lapangan.destroy', $k) }}" x-data @submit="confirm('Hapus kunjungan lapangan ini?') || $event.preventDefault()">@csrf @method('DELETE')<button class="tombol-garis py-1">Hapus</button></form>
                    </div>
                @endif
            </div>
        </section>

        @if (session('status'))<div class="rounded-kartu border border-green-200 bg-green-50 p-3 text-green-800" role="status">{{ session('status') }}</div>@endif
        @if ($errors->any())<div class="rounded-kartu border border-red-200 bg-red-50 p-3 text-red-800" role="alert"><ul class="list-inside list-disc">@foreach (array_unique($errors->all()) as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif

        <section class="kartu" aria-labelledby="h-hasil">
            <h3 id="h-hasil" class="judul-panel mb-3">Hasil Kunjungan</h3>
            <dl class="grid grid-cols-1 gap-x-6 gap-y-3 md:grid-cols-2">
                @foreach ($rincian as $label => $isi)
                    <div><dt class="label">{{ $label }}</dt><dd class="whitespace-pre-line text-isi {{ $isi ? 'text-slate-800' : 'text-slate-400' }}">{{ $isi ?: 'Belum diisi' }}</dd></div>
                @endforeach
            </dl>
            <div class="mt-4 flex flex-wrap items-center gap-3 border-t border-slate-100 pt-3">
                <span class="label">Isu debottlenecking:</span>
                @if ($k->isu)
                    <a href="{{ route('isu.show', $k->isu_id) }}" class="badge-{{ $kelasIsu[$k->isu->status] ?? 'TANPA_DATA' }}"><span class="titik-{{ $kelasIsu[$k->isu->status] ?? 'TANPA_DATA' }}"></span>Isu #{{ $k->isu_id }} · {{ $statusIsu[$k->isu->status] ?? $k->isu->status }}</a>
                    <span class="text-label text-slate-600">{{ \Illuminate\Support\Str::limit($k->isu->uraian, 120) }}</span>
                @elseif ($bolehUbah && $k->temuan)
                    <form method="POST" action="{{ route('lapangan.jadikan-isu', $k) }}">@csrf<button class="tombol-primer py-1.5">Jadikan isu &amp; tindak lanjut</button></form>
                    <span class="label">Temuan menjadi isu berstatus Terbuka; rekomendasi terbawa ke analisis isu.</span>
                @else
                    <span class="badge-TANPA_DATA"><span class="titik-TANPA_DATA"></span>{{ $k->temuan ? 'Belum dijadikan isu' : 'Tidak ada temuan' }}</span>
                @endif
            </div>
        </section>

        <section id="h-dokumen" class="kartu scroll-mt-24" aria-labelledby="h-dok" x-data="{ form: {{ $errors->hasAny(['jenis', 'judul', 'berkas', 'berkas.*', 'tautan']) ? 'true' : 'false' }} }">
            <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                <h3 id="h-dok" class="judul-panel">Dokumentasi &amp; Bukti <span class="label font-normal">({{ $k->dokumen->count() }})</span></h3>
                @if ($bolehUbah)<button type="button" class="tombol-garis py-1.5" @click="form = !form" x-text="form ? 'Tutup formulir' : '+ Unggah foto/dokumen'"></button>@endif
            </div>
            @if ($bolehUbah)
                <div x-show="form" x-cloak class="mb-4">
                    @include('dokumen._unggah', ['psnId' => $k->psn_id, 'tautan' => ['kunjungan_lapangan_id' => $k->id, 'isu_id' => $k->isu_id], 'jenisAwal' => 'FOTO_LAPANGAN'])
                </div>
            @endif
            @if ($foto->isNotEmpty())
                <ul class="mb-4 grid grid-cols-2 gap-3 md:grid-cols-4 xl:grid-cols-6" aria-label="Foto lapangan">
                    @foreach ($foto as $d)
                        <li><a href="{{ $d->urlBuka() }}" target="_blank" rel="noopener" class="block overflow-hidden rounded-lg border border-slate-200 hover:ring-2 hover:ring-aksen/40">
                            <img src="{{ $d->urlBuka() }}" alt="{{ $d->judul }}" loading="lazy" class="aspect-[4/3] w-full object-cover">
                            <span class="block truncate px-2 py-1 text-label">{{ $d->judul }}</span>
                        </a></li>
                    @endforeach
                </ul>
            @endif
            @include('dokumen._daftar', ['dokumen' => $k->dokumen, 'bolehUbah' => $bolehUbah, 'tampilTautan' => false])
        </section>
    </div>
</x-app-layout>
