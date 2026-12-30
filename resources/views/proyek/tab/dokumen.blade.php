@php
    $cfgMl = config('psn_dashboard.monitoring_lapangan');
    $kelasIsu = ['TERBUKA' => 'BERISIKO', 'PROSES' => 'DRAFT', 'SELESAI' => 'ON_TRACK'];
@endphp
<div class="grid grid-cols-12 gap-6">
    @if (session('status'))<div class="col-span-12 rounded-kartu border border-green-200 bg-green-50 p-3 text-green-800" role="status">{{ session('status') }}</div>@endif
    @if ($errors->any())<div class="col-span-12 rounded-kartu border border-red-200 bg-red-50 p-3 text-red-800" role="alert"><ul class="list-inside list-disc">@foreach (array_unique($errors->all()) as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif

    <section id="h-dokumen" class="kartu col-span-12 scroll-mt-24 xl:col-span-6" aria-labelledby="h-dok" x-data="{ form: {{ $errors->hasAny(['jenis', 'judul', 'berkas', 'berkas.*', 'tautan', 'isu_id', 'isu_tindak_lanjut_id']) ? 'true' : 'false' }} }">
        <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
            <h3 id="h-dok" class="judul-panel">Dokumen &amp; Bukti <span class="label font-normal">({{ count($data['dokumen']) }})</span></h3>
            @if ($data['bolehDokumen'])
                <button type="button" class="tombol-garis py-1.5" @click="form = !form" x-text="form ? 'Tutup formulir' : '+ Unggah dokumen'"></button>
            @endif
        </div>
        @if ($data['bolehDokumen'])
            <div x-show="form" x-cloak class="mb-4">
                @include('dokumen._unggah', ['psnId' => $psn->id, 'isuPilihan' => $data['isuPilihan']])
            </div>
        @endif
        @include('dokumen._daftar', ['dokumen' => $data['dokumen'], 'bolehUbah' => $data['bolehDokumen']])
    </section>

    <section id="h-lapangan" class="kartu col-span-12 scroll-mt-24 xl:col-span-6" aria-labelledby="h-lap">
        <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
            <h3 id="h-lap" class="judul-panel">Kunjungan Lapangan <span class="label font-normal">({{ count($data['kunjungan']) }})</span></h3>
            <span class="flex gap-2">
                @can('menu-lapangan')
                <a href="{{ route('lapangan.index', ['psn' => $psn->id]) }}" class="tombol-garis py-1.5">Monitoring Lapangan</a>
                @if ($data['bolehKunjungan'])<a href="{{ route('lapangan.create', ['psn' => $psn->id]) }}" class="tombol-primer py-1.5">+ Catat kunjungan</a>@endif
                @endcan
            </span>
        </div>
        <ul class="divide-y divide-slate-100">
            @forelse ($data['kunjungan'] as $k)
                @php($h = $cfgMl['hasil_verifikasi'][$k->hasil_verifikasi] ?? ['label' => $k->hasil_verifikasi, 'nada' => 'TANPA_DATA'])
                <li class="py-2">
                    <div class="flex flex-wrap items-center gap-2">
                        @can('menu-lapangan')
                            <a href="{{ route('lapangan.show', $k) }}" class="font-medium text-aksen-700 hover:underline">{{ $k->tanggal_kunjungan->translatedFormat('j M Y') }} · {{ \Illuminate\Support\Str::limit($k->lokasi, 60) }}</a>
                        @else
                            <span class="font-medium">{{ $k->tanggal_kunjungan->translatedFormat('j M Y') }} · {{ \Illuminate\Support\Str::limit($k->lokasi, 60) }}</span>
                        @endcan
                        <span class="badge-{{ $h['nada'] }}"><span class="titik-{{ $h['nada'] }}"></span>{{ $h['label'] }}</span>
                        @if ($k->isu_id)<a href="{{ route('isu.show', $k->isu_id) }}" class="badge-{{ $kelasIsu[$k->isu?->status] ?? 'TANPA_DATA' }}"><span class="titik-{{ $kelasIsu[$k->isu?->status] ?? 'TANPA_DATA' }}"></span>Isu #{{ $k->isu_id }}</a>@endif
                    </div>
                    <p class="label">Tim: {{ \Illuminate\Support\Str::limit($k->tim, 80) }} · {{ $k->dokumen_count }} dokumen @if ($k->progres_lapangan !== null)· progres lapangan {{ number_format($k->progres_lapangan, 1, ',', '.') }}%@endif</p>
                    @if ($k->temuan)<p class="text-label text-slate-700">Temuan: {{ \Illuminate\Support\Str::limit($k->temuan, 160) }}</p>@endif
                </li>
            @empty
                <li class="py-2 text-slate-500">Belum ada kunjungan lapangan tercatat.</li>
            @endforelse
        </ul>
    </section>

    <section class="kartu col-span-12" aria-labelledby="h-riw">
        <h3 id="h-riw" class="judul-panel mb-3">Riwayat Perubahan (100 terakhir)</h3>
        @include('proyek.tab._riwayat', ['riwayat' => $data['riwayat']])
    </section>
</div>
