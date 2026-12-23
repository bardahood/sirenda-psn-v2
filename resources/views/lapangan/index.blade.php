{{-- Monitoring lapangan (§6.16): daftar kunjungan, rekap verifikasi, dan temuan yang belum dijadikan isu. --}}
@php
    $inp = 'rounded-lg border-slate-300 py-1.5 text-isi';
    $kelasIsu = ['TERBUKA' => 'BERISIKO', 'PROSES' => 'DRAFT', 'SELESAI' => 'ON_TRACK'];
    $ang = fn ($v) => number_format((int) $v, 0, ',', '.');
    $kartu = [
        ['Kunjungan', $kpi->kunjungan, null, 'Kunjungan tercatat sesuai filter'],
        ['PSN dikunjungi', $kpi->psn, null, 'PSN berbeda yang dikunjungi'],
    ];
@endphp
<x-app-layout judul="Monitoring Lapangan">
    <div class="mx-auto max-w-[1376px] space-y-5">
        <section class="kartu flex flex-wrap items-start gap-4">
            <div class="mr-auto max-w-3xl">
                <h2 class="judul-panel">Monitoring Lapangan</h2>
                <p class="label">Alur: Kunjungan lapangan → Verifikasi kondisi aktual → Temuan → Isu &amp; tindak lanjut (debottlenecking) → Dashboard. Foto dan dokumen verifikasi diunggah pada setiap kunjungan.</p>
                @if ($psnFilter)<p class="mt-1 text-isi">PSN: <a href="{{ route('proyek.show', ['psn' => $psnFilter->id, 'tab' => 'dokumen']) }}" class="font-medium text-aksen-700 hover:underline">{{ $psnFilter->kode_psn }} · {{ $psnFilter->nama }}</a> · <a href="{{ route('lapangan.index') }}" class="text-aksen-700 hover:underline">semua PSN</a></p>@endif
            </div>
            @if ($bolehCatat)<a href="{{ route('lapangan.create', array_filter(['psn' => $f['psn']])) }}" class="tombol-primer">+ Catat kunjungan</a>@endif
        </section>

        @if (session('status'))<div class="rounded-kartu border border-green-200 bg-green-50 p-3 text-green-800" role="status">{{ session('status') }}</div>@endif

        <section class="grid grid-cols-2 gap-4 md:grid-cols-3 xl:grid-cols-6" aria-label="Rekap monitoring lapangan">
            @foreach ($kartu as [$label, $nilai, , $ket])
                <div class="kartu" title="{{ $ket }}"><p class="label">{{ $label }}</p><div class="angka mt-2 text-kpi text-primer">{{ $ang($nilai) }}</div></div>
            @endforeach
            @foreach ($cfg['hasil_verifikasi'] as $kode => $h)
                <a href="{{ route('lapangan.index', array_filter(array_merge($f, ['hasil' => $f['hasil'] === $kode ? null : $kode]))) }}"
                   @class(['kartu block hover:ring-2 hover:ring-aksen/40', 'ring-2 ring-aksen' => $f['hasil'] === $kode]) aria-pressed="{{ $f['hasil'] === $kode ? 'true' : 'false' }}">
                    <span class="badge-{{ $h['nada'] }}"><span class="titik-{{ $h['nada'] }}"></span>{{ $h['label'] }}</span>
                    <div class="angka mt-2 text-kpi text-primer">{{ $ang($kpi->{strtolower($kode)}) }}</div>
                </a>
            @endforeach
            <div class="kartu" title="Kunjungan dengan temuan yang belum dijadikan isu debottlenecking">
                <p class="label">Temuan belum jadi isu</p>
                <div class="angka mt-2 text-kpi {{ $kpi->temuan_belum_isu ? 'text-red-700' : 'text-primer' }}">{{ $ang($kpi->temuan_belum_isu) }}</div>
                <p class="label">dari {{ $ang($kpi->temuan) }} kunjungan bertemuan</p>
            </div>
        </section>

        <section class="kartu" aria-labelledby="h-daftar">
            <form method="GET" class="mb-4 flex flex-wrap items-end gap-3">
                @if ($f['psn'])<input type="hidden" name="psn" value="{{ $f['psn'] }}">@endif
                @if ($f['hasil'])<input type="hidden" name="hasil" value="{{ $f['hasil'] }}">@endif
                <label><span class="label block">Cari PSN</span><input name="q" value="{{ $f['q'] }}" class="{{ $inp }} w-64" placeholder="nama atau kode PSN"></label>
                <label><span class="label block">Tahun kunjungan</span>
                    <select name="tahun" class="{{ $inp }}"><option value="">Semua</option>@foreach ($tahunPilihan as $t)<option value="{{ $t }}" @selected($f['tahun'] === $t)>{{ $t }}</option>@endforeach</select></label>
                <button class="tombol-garis">Terapkan</button>
            </form>
            <h3 id="h-daftar" class="sr-only">Daftar kunjungan lapangan</h3>
            <div class="overflow-x-auto">
                <table class="w-full min-w-[1000px] text-left text-isi">
                    <thead class="border-b border-slate-200 text-label text-slate-600">
                        <tr><th class="py-2 pr-3">Tanggal</th><th class="py-2 pr-3">PSN</th><th class="py-2 pr-3">Lokasi &amp; tim</th><th class="py-2 pr-3">Hasil verifikasi</th><th class="py-2 pr-3">Temuan</th><th class="py-2 pr-3">Isu</th><th class="py-2 text-right">Dokumen</th></tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 align-top">
                        @forelse ($daftar as $k)
                            @php($h = $cfg['hasil_verifikasi'][$k->hasil_verifikasi] ?? ['label' => $k->hasil_verifikasi, 'nada' => 'TANPA_DATA'])
                            <tr>
                                <td class="whitespace-nowrap py-2 pr-3"><a href="{{ route('lapangan.show', $k) }}" class="font-medium text-aksen-700 hover:underline">{{ $k->tanggal_kunjungan->translatedFormat('j M Y') }}</a></td>
                                <td class="py-2 pr-3"><a href="{{ route('proyek.show', ['psn' => $k->psn_id, 'tab' => 'dokumen']) }}" class="hover:underline">{{ $k->psn?->nama }}</a><p class="label">{{ $k->psn?->kode_psn }}</p></td>
                                <td class="py-2 pr-3">{{ \Illuminate\Support\Str::limit($k->lokasi, 70) }}<p class="label">{{ \Illuminate\Support\Str::limit($k->tim, 70) }}</p></td>
                                <td class="py-2 pr-3"><span class="badge-{{ $h['nada'] }}"><span class="titik-{{ $h['nada'] }}"></span>{{ $h['label'] }}</span>@if ($k->progres_lapangan !== null)<p class="label">Progres lapangan {{ number_format($k->progres_lapangan, 1, ',', '.') }}%</p>@endif</td>
                                <td class="py-2 pr-3 text-label">{{ $k->temuan ? \Illuminate\Support\Str::limit($k->temuan, 120) : '–' }}</td>
                                <td class="py-2 pr-3">
                                    @if ($k->isu_id)
                                        <a href="{{ route('isu.show', $k->isu_id) }}" class="badge-{{ $kelasIsu[$k->isu?->status] ?? 'TANPA_DATA' }}"><span class="titik-{{ $kelasIsu[$k->isu?->status] ?? 'TANPA_DATA' }}"></span>#{{ $k->isu_id }} {{ config('psn_dashboard.pengisian.status_isu.'.$k->isu?->status) }}</a>
                                    @elseif ($k->temuan)
                                        <span class="badge-TANPA_DATA"><span class="titik-TANPA_DATA"></span>Belum jadi isu</span>
                                    @else
                                        <span class="label">–</span>
                                    @endif
                                </td>
                                <td class="angka py-2 text-right">{{ $k->dokumen_count }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="py-4 text-slate-500">Belum ada kunjungan lapangan sesuai filter.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="mt-3">{{ $daftar->links() }}</div>
        </section>
    </div>
</x-app-layout>
