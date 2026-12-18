@php
    $kamus = \App\Support\Dashboard\KamusIndikator::DAFTAR;
    $cfg = config('psn_dashboard.ringkasan_pimpinan');
    $tampil = fn ($kode) => (bool) ($cfg['panel'][$kode] ?? true);
    // Kelas ditulis utuh agar terbaca Tailwind; lebar panel menyesuaikan panel yang disembunyikan di config.
    $span = [7 => 'layar:col-[span_7/span_7]', 8 => 'layar:col-[span_8/span_8]', 9 => 'layar:col-[span_9/span_9]', 12 => 'layar:col-[span_12/span_12]', 15 => 'layar:col-[span_15/span_15]', 24 => 'layar:col-span-full'];
    $baris2 = array_filter(['PIM_PESAN' => 9, 'PIM_KEPUTUSAN' => 15], fn ($k) => $tampil($k), ARRAY_FILTER_USE_KEY);
    $baris3 = array_filter(['PIM_PERHATIAN' => 9, 'PIM_KLASTER' => 8, 'PIM_RESMI' => 7], fn ($k) => $tampil($k), ARRAY_FILTER_USE_KEY);
    // Semua panel tampil = lebar asli; sebagian disembunyikan = sisanya berbagi rata (1 panel = penuh, 2 dari 3 = 12/12).
    $lebar = fn (array $baris, int $asli) => count($baris) === $asli ? $baris : array_map(fn () => intdiv(24, max(1, count($baris))), $baris);
    $kelas = array_map(fn ($n) => $span[$n], $lebar($baris2, 2) + $lebar($baris3, 3));
    $baris = count(array_filter([$baris2, $baris3]));
    // Kartu bertema ikon (sama dengan tab lain) butuh lebar: maksimal 4 per baris (8 kartu = 2 baris), 5-6 kartu = 3 per baris.
    $nKartu = count($cfg['kartu']);
    $kolomKartu = match (true) {
        $nKartu <= 4 => ['xl:grid-cols-1', 'xl:grid-cols-2', 'xl:grid-cols-3', 'xl:grid-cols-4'][max(1, $nKartu) - 1],
        $nKartu <= 6 => 'xl:grid-cols-3',
        default => 'xl:grid-cols-4',
    };
    // Tema kartu sama dengan tab lain (ikon bulat berwarna identitas). PSN/Investasi/Fisik/Kritis memakai warna K1-K4.
    $temaKartu = [
        'PSN' => ['#1F6FD1', 'M3 21h18M5 21V7l7-4 7 4v14M9 9h1m4 0h1M9 13h1m4 0h1M9 17h1m4 0h1'],
        'INVESTASI' => ['#16a34a', 'M12 2v20M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6'],
        'FISIK' => ['#f59e0b', 'M3 3v18h18M7 15l4-4 3 3 5-6'],
        'ANGGARAN' => ['#0e7490', 'M3 7h18v12H3zM16 13h2M3 7l2-4h12l2 4'],
        'KRITIS' => ['#dc2626', 'M12 9v4m0 4h.01M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z'],
        'EWS' => ['#ea580c', 'M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9M10.3 21a1.94 1.94 0 0 0 3.4 0'],
        'CP' => ['#7c3aed', 'M6 3v12M18 9a3 3 0 1 0 0-6 3 3 0 0 0 0 6zM6 21a3 3 0 1 0 0-6 3 3 0 0 0 0 6zM18 9a9 9 0 0 1-9 9'],
        'KEPUTUSAN' => ['#4a3aa7', 'M9 11l3 3L22 4M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11'],
        'RESMI' => ['#1baf7a', 'M4 22V4a1 1 0 0 1 1-1h12l-2 4 2 4H5'],
    ];
    $grid = [0 => 'layar:grid-rows-[auto]', 1 => 'layar:grid-rows-[auto_minmax(0,1fr)]', 2 => 'layar:grid-rows-[auto_repeat(2,minmax(0,1fr))]'][$baris];
@endphp
{{-- Dashboard > Ringkasan Pimpinan: satu layar untuk top level (notulensi serah terima butir 15); docs/ringkasan-pimpinan.md.
     Isi & panel diatur di config psn_dashboard.ringkasan_pimpinan. --}}
<x-app-layout judul="Dashboard Monitoring & Evaluasi PSN" :layar-penuh="true">
    <x-slot:infoJudul>
        <span x-data x-show="$store.statusDasbor.tanggal" x-cloak title="Dashboard selalu memakai cut-off terbit terbaru">Data per <b class="text-slate-700" x-text="$store.statusDasbor.tanggal"></b></span>
    </x-slot:infoJudul>
    <x-slot:filter>
        <x-filter-global :periode="false" />
    </x-slot:filter>
    <x-slot:aksi>
        @include('dashboard._tab')
        @can('laporan.lihat')
            <a x-data :href="'{{ route('laporan.presiden-pdf') }}' + ($store.filter.qs() ? '?' + $store.filter.qs() : '')" class="tombol-garis shrink-0 px-2.5 py-1.5 text-label" title="Unduh Laporan Presiden (PDF) sesuai filter">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3v12m0 0-4-4m4 4 4-4M4 19h16"/></svg>
                Laporan
            </a>
        @endcan
    </x-slot:aksi>

    <div x-data="halamanDashboard(@js($kamus), @js(config('psn_dashboard.peta_kelas')), 'pimpinan')" class="layar:h-full">
        <div x-show="galat" x-cloak role="alert" class="mb-3 rounded-kartu border border-red-200 bg-red-50 p-3 text-red-800" x-text="galat"></div>

        <div x-show="!memuat && meta && !meta.cutoff" x-cloak class="kartu text-center">
            <p class="judul-panel">Belum ada cut-off yang diterbitkan</p>
            <p class="mt-1 text-slate-600">Terbitkan snapshot pertama melalui Pengaturan &gt; Cut-off &amp; Snapshot.</p>
        </div>

        <div x-show="meta?.cutoff" x-cloak :aria-busy="memuat" :class="memuat && 'opacity-60 transition-opacity'"
             class="grid grid-cols-1 gap-2.5 md:grid-cols-2 layar:h-full layar:grid-cols-24 {{ $grid }}">

            {{-- 1. Angka utama (urutan & pilihan kartu: config ringkasan_pimpinan.kartu) --}}
            <div x-data="{ tema: @js($temaKartu), labelNada: { baik: 'Baik', waspada: 'Waspada', buruk: 'Perlu tindakan' } }"
                 class="grid grid-cols-2 gap-2.5 md:col-span-2 md:grid-cols-4 {{ $kolomKartu }} layar:col-span-full" role="list" aria-label="Angka utama">
                <template x-for="(k, i) in pim?.kartu ?? []" :key="k.kode">
                    <div class="kartu flex min-w-0 items-center gap-2.5 !px-3 !py-2.5" role="listitem" :aria-label="k.label + ': ' + nilaiKartuPim(k) + (k.satuan === '%' || k.satuan === 'Rp T' ? '' : ' ' + k.satuan) + (labelNada[k.nada] ? ' (' + labelNada[k.nada] + ')' : '')">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full text-white shadow" :style="{ background: (tema[k.kode] ?? ['#1F6FD1'])[0] }">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path :d="(tema[k.kode] ?? [null, 'M12 3v18M3 12h18'])[1]"/></svg>
                        </span>
                        <div class="min-w-0 flex-1">
                        <span class="flex items-center gap-1 text-[12px] font-bold text-slate-700">
                            <span class="truncate" :title="k.label" x-text="k.label"></span>
                            <template x-if="i === 0">
                                <span class="ml-auto flex shrink-0 items-center">
                                    <span class="relative" x-data="{ buka: false }" @click.outside="buka = false">
                                        <button type="button" class="ikon-tombol !h-5 !w-5" @click="buka = !buka" :aria-expanded="buka" aria-label="Informasi angka utama">
                                            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8h.01"/></svg>
                                        </button>
                                        <span x-show="buka" x-cloak role="tooltip" class="absolute left-0 z-40 mt-1 block w-80 whitespace-pre-line rounded-lg border border-slate-200 bg-white p-3 text-label font-normal text-slate-700 shadow-lg" x-text="info('PIM_KARTU')"></span>
                                    </span>
                                    <button type="button" class="ikon-tombol !h-5 !w-5" @click="unduhCsv('PIM_KARTU')" aria-label="Unduh CSV angka utama">
                                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3v12m0 0-4-4m4 4 4-4M4 19h16"/></svg>
                                    </button>
                                </span>
                            </template>
                        </span>
                        <span class="flex items-baseline gap-1">
                            <b class="angka truncate text-[22px] leading-7 text-slate-900" x-text="nilaiKartuPim(k)"></b>
                            <span x-show="!['%', 'Rp T'].includes(k.satuan)" class="text-[11px] text-slate-500" x-text="k.satuan"></span>
                        </span>
                        <span class="flex min-w-0 items-center gap-1 text-[11px] text-slate-500">
                            <span x-show="labelNada[k.nada]" class="inline-flex shrink-0 items-center gap-1 rounded px-1 text-[10px] font-bold" :style="{ color: warnaNada(k.nada), background: warnaNada(k.nada) + '14' }"><span class="h-1.5 w-1.5 rounded-full" :style="{ background: warnaNada(k.nada) }" aria-hidden="true"></span><span x-text="labelNada[k.nada]"></span></span>
                            <span class="truncate" :title="k.keterangan" x-text="k.keterangan"></span>
                        </span>
                        </div>
                    </div>
                </template>
            </div>

            @if ($tampil('PIM_PESAN'))
                {{-- 2. Pesan kunci --}}
                <x-panel kode="PIM_PESAN" judul="Pesan Kunci" padat class="md:col-span-2 {{ $kelas['PIM_PESAN'] }}">
                    <x-slot:subjudul>Disusun otomatis dari angka cut-off terbit · sama dengan Laporan Presiden</x-slot:subjudul>
                    <ol class="min-h-0 flex-1 space-y-1.5 overflow-y-auto pr-1 text-[12px] leading-[17px] text-slate-800">
                        <template x-for="(t, i) in pim?.pesan ?? []" :key="i">
                            <li class="flex gap-2"><span class="angka mt-px flex h-4 w-4 shrink-0 items-center justify-center rounded-full bg-primer text-[9.5px] font-bold text-white" x-text="i + 1"></span><span x-text="t"></span></li>
                        </template>
                    </ol>
                </x-panel>
            @endif

            @if ($tampil('PIM_KEPUTUSAN'))
                {{-- 3. Isu yang membutuhkan keputusan --}}
                <x-panel kode="PIM_KEPUTUSAN" judul="Isu yang Membutuhkan Keputusan Pimpinan" padat class="md:col-span-2 {{ $kelas['PIM_KEPUTUSAN'] }}">
                    <x-slot:subjudul><span x-text="angka(pim?.keputusan.jumlah ?? 0, 0) + ' isu mencantumkan kebutuhan dukungan pada ' + angka(pim?.keputusan.psn ?? 0, 0) + ' PSN · ' + (pim?.keputusan.daftar.length ?? 0) + ' teratas (1 isu per PSN) · klik untuk detail'"></span></x-slot:subjudul>
                    <div class="min-h-0 flex-1 overflow-y-auto pr-1">
                    <table class="w-full table-fixed text-[11px]">
                        <colgroup><col class="w-[24%]"><col><col class="w-[30%]"><col class="w-[5.4rem]"></colgroup>
                        <thead class="text-[10px] text-slate-500">
                            <tr class="text-left"><th class="pb-0.5 font-medium">PSN</th><th class="pb-0.5 font-medium">Isu</th><th class="pb-0.5 font-medium">Kebutuhan dukungan</th><th class="pb-0.5 text-right font-medium">Tenggat</th></tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <template x-for="r in pim?.keputusan.daftar ?? []" :key="r.id">
                                <tr class="cursor-pointer align-top hover:bg-slate-50" @click="window.location.href = tautanPsnTab(r.psn_id, 'risiko')" :title="r.psn_nama + ' · ' + r.uraian + (r.dukungan ? ' · Dukungan: ' + r.dukungan : '') + (r.kl.length ? ' · K/L: ' + r.kl.join(', ') : '')">
                                    <td class="py-[3px] pr-2">
                                        <span class="line-clamp-1 font-semibold text-slate-900" x-text="r.psn_nama"></span>
                                        <span class="flex gap-1">
                                            <span x-show="r.psn_kritis" class="badge-TERLAMBAT !py-0 !text-[9px]"><span class="titik-TERLAMBAT"></span>PSN kritis</span>
                                            <span x-show="r.jalur_kritis" class="badge-CP_TERLAMBAT !py-0 !text-[9px]"><span class="titik-CP_TERLAMBAT"></span>Critical path</span>
                                        </span>
                                    </td>
                                    <td class="py-[3px] pr-2 text-slate-700"><span class="line-clamp-2" x-text="r.uraian"></span></td>
                                    <td class="py-[3px] pr-2 text-slate-700"><span class="line-clamp-2" x-text="r.dukungan ?? '–'"></span></td>
                                    <td class="angka whitespace-nowrap py-[3px] text-right" :class="r.lewat_tenggat ? 'font-semibold text-red-700' : 'text-slate-600'"><span x-text="r.tenggat ?? '–'"></span><span x-show="r.lewat_tenggat" class="block text-[9.5px] font-normal">lewat tenggat</span></td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                    </div>
                    <p x-show="pim && !pim.keputusan.daftar.length" class="py-6 text-center text-[12px] text-slate-500">Tidak ada isu terbuka yang mencantumkan kebutuhan dukungan pada filter ini.</p>
                </x-panel>
            @endif

            @if ($tampil('PIM_PERHATIAN'))
                {{-- 4. PSN perlu perhatian --}}
                <x-panel kode="PIM_PERHATIAN" judul="PSN Perlu Perhatian Pimpinan" padat class="{{ $kelas['PIM_PERHATIAN'] }}">
                    <x-slot:subjudul>Peringatan Dini Merah/Oranye & critical path terlambat · klik untuk detail</x-slot:subjudul>
                    <div class="min-h-0 flex-1 overflow-y-auto pr-1">
                    <table class="w-full table-fixed text-[11px]">
                        <colgroup><col><col class="w-[4.6rem]"><col class="w-[4.4rem]"></colgroup>
                        <thead class="text-[10px] text-slate-500">
                            <tr class="text-left"><th class="pb-0.5 font-medium">PSN</th><th class="pb-0.5 font-medium">Peringatan</th><th class="pb-0.5 text-right font-medium" title="Butir critical path terlambat / berisiko">CP tlb/bsk</th></tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <template x-for="p in pim?.perhatian.daftar ?? []" :key="p.psn_id">
                                <tr class="cursor-pointer hover:bg-slate-50" @click="window.location.href = tautanPsn(p.psn_id)" :title="p.nama + (p.alasan.length ? ' · ' + p.alasan.join('; ') : '')">
                                    <td class="py-[3px] pr-2"><span class="block truncate font-semibold text-slate-900" x-text="p.nama"></span><span class="block truncate text-[10px] text-slate-500" x-text="p.alasan[0] ?? 'Critical path bermasalah'"></span></td>
                                    <td class="py-[3px] pr-1">
                                        <span x-show="p.level" :class="'badge-' + p.level" class="!py-0 !text-[9.5px]"><span :class="'titik-' + p.level"></span><span x-text="labelEws(p.level)"></span></span>
                                        <span x-show="!p.level" class="text-slate-400">–</span>
                                    </td>
                                    <td class="angka py-[3px] text-right"><b class="text-red-700" x-text="p.cp_terlambat"></b><span class="text-slate-400"> / </span><span class="text-amber-700" x-text="p.cp_berisiko"></span></td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                    </div>
                    <p x-show="pim && !pim.perhatian.daftar.length" class="py-6 text-center text-[12px] text-slate-500">Tidak ada PSN Merah/Oranye atau critical path terlambat.</p>
                </x-panel>
            @endif

            @if ($tampil('PIM_KLASTER'))
                {{-- 5. Status per klaster --}}
                <x-panel kode="PIM_KLASTER" judul="Status PSN per Klaster" padat class="{{ $kelas['PIM_KLASTER'] }}">
                    <x-slot:subjudul>Jumlah PSN aktif menurut status progres fisik</x-slot:subjudul>
                    <ul class="flex min-h-0 flex-1 flex-col justify-around gap-1 overflow-y-auto pr-1">
                        <template x-for="k in pim?.klaster.baris ?? []" :key="k.label">
                            <li class="grid grid-cols-[minmax(0,42%)_1fr_auto] items-center gap-2 text-[11px]"
                                :title="k.label + ': ' + Object.entries(k.sel).map(([s, n]) => labelStatus(s) + ' ' + n).join(', ') + ' · ' + k.kritis + ' PSN kritis · ' + k.isu + ' isu terbuka'">
                                <span class="truncate" :class="k.koreksi ? 'italic text-amber-800' : 'text-slate-700'" x-text="k.label"></span>
                                <span class="flex h-2.5 overflow-hidden rounded-full bg-slate-100" :style="{ width: lebarRelatif(k.jumlah, maksKlasterPim) }">
                                    <template x-for="[s, n] in Object.entries(k.sel)" :key="s"><span class="h-2.5" :style="{ width: (k.jumlah ? n / k.jumlah * 100 : 0) + '%', background: warnaStatus(s) }"></span></template>
                                </span>
                                <span class="angka w-12 text-right"><b class="text-slate-900" x-text="angka(k.jumlah, 0)"></b><span x-show="k.kritis" class="text-red-700" x-text="' (' + k.kritis + ')'" title="PSN kritis"></span></span>
                            </li>
                        </template>
                        <li class="flex flex-wrap gap-x-3 gap-y-0.5 pt-0.5 text-[10.5px] text-slate-500">
                            <template x-for="[s, n] in Object.entries(pim?.klaster.total.sel ?? {})" :key="s"><span class="inline-flex items-center gap-1"><span class="h-2 w-2 rounded-full" :style="{ background: warnaStatus(s) }"></span><span x-text="labelStatus(s) + ' ' + n"></span></span></template>
                            <span class="text-red-700">(n) = PSN kritis</span>
                        </li>
                    </ul>
                </x-panel>
            @endif

            @if ($tampil('PIM_RESMI'))
                {{-- 6. Selesai / siap diresmikan --}}
                <x-panel kode="PIM_RESMI" judul="PSN Selesai / Siap Diresmikan" padat class="{{ $kelas['PIM_RESMI'] }}">
                    <x-slot:subjudul><span x-text="'Selesai ' + (pim?.peresmian.tahun ?? '') + ' atau progres fisik ≥ ' + (pim?.peresmian.ambang ?? 90) + '% · ' + angka(pim?.peresmian.jumlah ?? 0, 0) + ' PSN'"></span></x-slot:subjudul>
                    <ul class="min-h-0 flex-1 divide-y divide-slate-100 overflow-y-auto pr-1 text-[11px]">
                        <template x-for="p in pim?.peresmian.daftar ?? []" :key="p.psn_id">
                            <li class="flex cursor-pointer items-center gap-2 py-[3px] hover:bg-slate-50" @click="window.location.href = tautanPsn(p.psn_id)" :title="p.nama + ' · ' + p.keterangan">
                                <span :class="p.kelompok === 'SELESAI' ? 'badge-ON_TRACK' : 'badge-CP_SESUAI'" class="shrink-0 !py-0 !text-[9.5px]"><span :class="p.kelompok === 'SELESAI' ? 'titik-ON_TRACK' : 'titik-CP_SESUAI'"></span><span x-text="p.kelompok === 'SELESAI' ? 'Selesai' : 'Siap'"></span></span>
                                <span class="min-w-0 flex-1 truncate font-semibold text-slate-900" x-text="p.nama"></span>
                                <span class="angka shrink-0 text-slate-500" x-text="p.kelompok === 'SELESAI' ? 'Rp ' + angka(p.investasi_triliun) + ' T' : p.keterangan.replace('Progres fisik ', '')"></span>
                            </li>
                        </template>
                    </ul>
                    <p x-show="pim && !pim.peresmian.daftar.length" class="py-6 text-center text-[12px] text-slate-500">Belum ada PSN selesai atau siap diresmikan pada filter ini.</p>
                </x-panel>
            @endif
        </div>
    </div>
</x-app-layout>
