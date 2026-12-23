@php
    $tata = \App\Support\PanelDashboard::tata(auth()->user(), 'pelaksanaan');
    $kamus = \App\Support\Dashboard\KamusIndikator::DAFTAR;
    // Tinggi grafik: tetap di layar kecil (bergulir), mengisi sisa panel pada mode satu layar.
    $isiPanel = 'h-60 layar:h-auto layar:min-h-0 layar:flex-1';
@endphp
<x-app-layout judul="Dashboard Monitoring & Evaluasi PSN" :layar-penuh="true">
    <x-slot:infoJudul>
        {{-- Pengganti pilihan periode: dashboard selalu memakai cut-off terbit terbaru. --}}
        <span x-data x-show="$store.statusDasbor.tanggal" x-cloak title="Dashboard selalu memakai cut-off terbit terbaru">Data per <b class="text-slate-700" x-text="$store.statusDasbor.tanggal"></b></span>
    </x-slot:infoJudul>
    <x-slot:filter>
        <x-filter-global :periode="false" />
    </x-slot:filter>
    <x-slot:aksi>
        @include('dashboard._tab')
        <div class="flex items-center gap-3 text-[12px] text-slate-600" x-show="$store.statusDasbor.tanggal" x-cloak aria-label="Status data">
            <span class="hidden min-[1800px]:inline">Kelengkapan <b class="angka text-slate-900" x-text="$store.statusDasbor.kelengkapan"></b></span>
            <a :href="'{{ route('laporan.ringkasan-pdf') }}' + ($store.filter.qs() ? '?' + $store.filter.qs() : '')" class="tombol-garis px-2.5 py-1.5 text-label" title="Unduh PDF Ringkasan Eksekutif sesuai filter">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3v12m0 0-4-4m4 4 4-4M4 19h16"/></svg>
                PDF
            </a>
        </div>
    </x-slot:aksi>

    <div x-data="halamanDashboard(@js($kamus), @js(config('psn_dashboard.peta_kelas')))" class="layar:h-full">
        <div x-show="galat" x-cloak role="alert" class="mb-3 rounded-kartu border border-red-200 bg-red-50 p-3 text-red-800" x-text="galat"></div>

        <div x-show="!memuat && meta && !meta.cutoff" x-cloak class="kartu text-center">
            <p class="judul-panel">Belum ada cut-off yang diterbitkan</p>
            <p class="mt-1 text-slate-600">Terbitkan snapshot pertama melalui Pengaturan &gt; Cut-off &amp; Snapshot.</p>
        </div>

        <div x-show="meta?.cutoff" x-cloak :aria-busy="memuat" :class="memuat && 'opacity-60 transition-opacity'"
             class="grid grid-cols-1 gap-2.5 md:grid-cols-2 layar:h-full layar:grid-cols-24 {{ $tata->kelasGrid() }}">
            @if ($tata->kosong())<div class="kartu col-span-full text-center text-slate-600">Semua panel tab ini disembunyikan untuk peran Anda. Hubungi admin untuk mengatur di Pengaturan &gt; Peran &amp; Hak Akses.</div>@endif

            {{-- 1. Baris KPI strategis (klik -> Profile PSN dengan filter yang sama) --}}
            @if ($tata->tampil('KARTU'))
            <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2 md:col-span-2 xl:grid-cols-5 layar:col-span-full">
                <template x-for="k in kartuPl" :key="k.kode">
                    <a :href="k.tautan" class="kartu flex items-center gap-3 !px-4 !py-2.5 transition hover:shadow-md focus:outline-none focus-visible:ring-2 focus-visible:ring-aksen" :aria-label="k.judul + ': ' + k.nilai">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full text-white shadow" :style="{ background: k.warna }">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path :d="k.ikon"/></svg>
                        </span>
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center gap-1">
                                <span class="truncate text-[12px] font-bold text-slate-700" x-text="k.judul"></span>
                                <span class="relative" x-data="{ buka: false }" @click.prevent.stop="buka = !buka" @click.outside="buka = false">
                                    <span class="ikon-tombol !h-5 !w-5" role="button" tabindex="0" :aria-label="'Informasi ' + k.judul" @keydown.enter.prevent.stop="buka = !buka">
                                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8h.01"/></svg>
                                    </span>
                                    <span x-show="buka" x-cloak role="tooltip" class="absolute left-0 z-40 mt-1 block w-72 whitespace-pre-line rounded-lg border border-slate-200 bg-white p-3 text-label font-normal text-slate-700 shadow-lg" x-text="info(k.info)"></span>
                                </span>
                            </div>
                            <div class="flex items-baseline gap-2">
                                <span class="angka truncate text-[22px] font-bold leading-7 text-slate-900" x-text="k.nilai"></span>
                                <span x-show="k.status" :class="'badge-' + k.status" class="!py-0 !text-[10px]"><span :class="'titik-' + k.status"></span><span x-text="labelStatus(k.status)"></span></span>
                            </div>
                            <div class="flex items-center gap-1.5 text-[11px] text-slate-500">
                                <span class="angka inline-flex shrink-0 items-center gap-0.5 rounded px-1 font-bold" :class="kelasDelta(k)" :title="teksDelta(k)">
                                    <span aria-hidden="true" x-text="panahDelta(k)"></span><span x-text="deltaRingkas(k)"></span>
                                </span>
                                <span class="truncate" x-text="k.keterangan" :title="k.keterangan"></span>
                            </div>
                        </div>
                        <div :data-spark="k.kode" class="hidden h-10 w-20 shrink-0 [@media(min-width:1700px)]:block" role="img" :aria-label="'Tren ' + k.judul + ' per cut-off terbit'"></div>
                    </a>
                </template>
            </div>
            @endif

            {{-- Baris 2 --}}
            @if ($tata->tampil('PL_KURVA'))
            <x-panel kode="PL_KURVA" judul="Kurva S Realisasi Anggaran Profile" grafik="kurva" padat class="{{ $tata->kelas('PL_KURVA') }}">
                <x-slot:subjudul><span x-text="teksKurva"></span></x-slot:subjudul>
                <div class="flex flex-col layar:h-full">
                    <div x-ref="kurva" class="{{ $isiPanel }}" role="img" aria-label="Grafik garis target dan realisasi anggaran kumulatif terhadap pagu per bulan, dengan proyeksi realisasi Desember"></div>
                </div>
            </x-panel>
            @endif

            @if ($tata->tampil('PL_KUADRAN'))
            <x-panel kode="PL_KUADRAN" judul="Peta Prioritas: Nilai Investasi vs Deviasi" grafik="kuadran" padat class="{{ $tata->kelas('PL_KUADRAN') }}">
                <x-slot:subjudul><span x-text="teksKuadran"></span></x-slot:subjudul>
                <div class="flex flex-col layar:h-full">
                    <div x-ref="kuadran" class="{{ $isiPanel }}" role="img" aria-label="Diagram sebar PSN: deviasi progres terhadap nilai investasi, ukuran titik = isu terbuka"></div>
                </div>
            </x-panel>
            @endif

            @if ($tata->tampil('PL_PERHATIAN'))
            <x-panel kode="PL_PERHATIAN" judul="Daftar Perhatian Pimpinan" padat class="{{ $tata->kelas('PL_PERHATIAN') }}">
                <x-slot:subjudul>10 PSN dengan skor prioritas tertinggi · arahkan kursor untuk semua alasan · klik untuk detail</x-slot:subjudul>
                <ol class="divide-y divide-slate-100">
                    <template x-for="(p, i) in pl?.perhatian ?? []" :key="p.psn_id">
                        <li>
                            <a :href="$store.filter.tautan('/proyek/' + p.psn_id)" class="flex items-center gap-1.5 py-px hover:bg-slate-50" :title="p.nama + (p.pj ? ' · ' + p.pj : '') + ' · ' + p.alasan.map(a => a.label).join(', ') + ' · skor ' + angka(p.skor)">
                                <span class="angka flex h-4 w-4 shrink-0 items-center justify-center rounded bg-primer text-[10px] font-bold text-white" x-text="i + 1"></span>
                                <span class="min-w-0 flex-1 truncate text-[11px]"><b class="font-semibold text-slate-900" x-text="p.nama"></b> <span class="text-slate-500" x-text="p.pj ? '· ' + p.pj.replace(/^Menteri\s+/i, 'Men. ') : ''"></span></span>
                                <template x-for="(a, j) in p.alasan.slice(0, 2)" :key="a.kode + a.label">
                                    <span :class="kelasAlasan(a.kode) + (j ? ' [@media(max-width:639px)]:hidden' : '')" class="shrink-0 !py-0 !text-[9.5px] !leading-[14px]"><span x-show="['TERLAMBAT','BERISIKO','TANPA_DATA'].includes(a.kode)" :class="'titik-' + a.kode"></span><span x-text="a.label"></span></span>
                                </template>
                                <span x-show="p.alasan.length > 2" class="shrink-0 text-[10px] text-slate-500" x-text="'+' + (p.alasan.length - 2)"></span>
                                <span class="angka w-12 shrink-0 text-right text-[10.5px] text-slate-600" x-text="p.investasi_triliun > 0 ? 'Rp ' + angka(p.investasi_triliun, p.investasi_triliun < 1 ? 2 : p.investasi_triliun < 10 ? 1 : 0) + ' T' : '–'"></span>
                            </a>
                        </li>
                    </template>
                </ol>
                <p x-show="!(pl?.perhatian ?? []).length" class="py-6 text-center text-[12px] text-slate-500">Tidak ada PSN yang memenuhi kriteria perhatian pada filter ini.</p>
            </x-panel>
            @endif

            {{-- Baris 3 --}}
            @if ($tata->tampil('PL_MATRIKS'))
            <x-panel kode="PL_MATRIKS" judul="Status Pelaksanaan per Klaster" padat class="{{ $tata->kelas('PL_MATRIKS') }}">
                <x-slot:subjudul>Jumlah PSN aktif pada 14 klaster · klik sel untuk memfilter klaster dan status</x-slot:subjudul>
                <table class="w-full table-fixed text-[10.5px]">
                    <colgroup><col><col class="w-[3.9rem]"><col class="w-[3.9rem]"><col class="w-[3.9rem]"><col class="w-[3.9rem]"></colgroup>
                    <thead class="text-[10px] text-slate-500">
                        <tr><th class="py-0 pr-1 text-left align-bottom font-medium leading-[11px]">Klaster <span class="font-normal">(total per status)</span></th>
                            <template x-for="s in pl?.matriks.status ?? []" :key="s"><th class="whitespace-nowrap py-0 text-center text-[9.5px] font-medium leading-[11px]" :title="'Total ' + labelStatus(s) + ': ' + pl.matriks.total[s] + ' PSN'"><span class="inline-flex items-center gap-0.5"><span :class="'titik-' + s"></span><span x-text="labelStatus(s)"></span></span><b class="angka block text-[10px] text-slate-800" x-text="pl.matriks.total[s]"></b></th></template>
                        </tr>
                    </thead>
                    <tbody>
                        <template x-for="b in pl?.matriks.baris ?? []" :key="b.label">
                            <tr>
                                <td class="truncate py-0 pr-1 leading-[13px]" :class="b.koreksi ? 'italic text-amber-800' : 'text-slate-700'" :title="b.koreksi ? b.jumlah + ' PSN memakai kode klaster di luar 14 klaster resmi; mohon dikoreksi di SIRENDA' : b.label + ': ' + b.jumlah + ' PSN'" x-text="b.label"></td>
                                <template x-for="s in pl.matriks.status" :key="s">
                                    <td class="px-[1px] py-0">
                                        <button type="button" class="angka block w-full rounded py-0 text-center font-semibold leading-[13px] disabled:cursor-default" :disabled="!b.id || !b.sel[s]"
                                                :style="gayaSel(s, b.sel[s], b.jumlah)" @click="saringSel(b.id, s)" :title="b.label + ' · ' + labelStatus(s) + ': ' + b.sel[s] + ' PSN'" x-text="b.sel[s] || '·'"></button>
                                    </td>
                                </template>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </x-panel>
            @endif

            @if ($tata->tampil('PL_KEPATUHAN'))
            <x-panel kode="PL_KEPATUHAN" judul="Kepatuhan Pelaporan per K/L" padat class="{{ $tata->kelas('PL_KEPATUHAN') }}">
                <x-slot:subjudul><span x-text="teksKepatuhan"></span></x-slot:subjudul>
                <ul class="flex flex-col justify-around gap-0.5 layar:min-h-full">
                    <template x-for="k in kepatuhanTop" :key="k.slug">
                        <li>
                            <button type="button" class="grid w-full grid-cols-[minmax(0,48%)_1fr_auto] items-center gap-2 rounded text-left hover:bg-slate-50" @click="$store.filter.tambah('kl', k.slug)" :title="k.label + ': ' + k.melapor + ' dari ' + k.jumlah + ' PSN melapor · klik untuk memfilter'">
                                <span class="truncate text-[11px] leading-[15px] text-slate-700" x-text="k.label.replace(/^Kementerian\s+/i, 'Kem. ')"></span>
                                <span class="h-2 rounded-full bg-slate-100"><span class="block h-2 rounded-full bg-aksen" :style="{ width: persenLebar(k.persen) }"></span></span>
                                <span class="angka w-[5.5rem] text-right text-[11px] leading-[15px]"><b class="text-slate-900" x-text="angka(k.persen, 0) + '%'"></b> <span class="text-slate-500" x-text="'(' + k.melapor + '/' + k.jumlah + ')'"></span></span>
                            </button>
                        </li>
                    </template>
                </ul>
            </x-panel>
            @endif

            @if ($tata->tampil('PL_HAMBATAN'))
            <x-panel kode="PL_HAMBATAN" judul="Hambatan Utama (Isu Terbuka)" padat class="{{ $tata->kelas('PL_HAMBATAN') }}">
                <x-slot:subjudul><span x-text="teksHambatan"></span></x-slot:subjudul>
                <div class="flex flex-col layar:min-h-full">
                    <div class="mb-1 flex gap-3 text-[10.5px] text-slate-600">
                        <span class="inline-flex items-center gap-1"><span class="h-2 w-2 rounded-full" style="background:#eb6834"></span>pada PSN kritis</span>
                        <span class="inline-flex items-center gap-1"><span class="h-2 w-2 rounded-full" style="background:#2a78d6"></span>pada PSN lain</span>
                    </div>
                    <ul class="flex flex-1 flex-col justify-around gap-0.5">
                        <template x-for="h in hambatanBaris" :key="h.kode">
                            <li class="grid grid-cols-[minmax(0,42%)_1fr_auto] items-center gap-2" :title="h.label + ': ' + h.jumlah + ' isu di ' + h.psn + ' PSN (' + h.psn_kritis + ' pada PSN kritis)'">
                                <span class="truncate text-[11px] leading-[15px] text-slate-700" x-text="h.label"></span>
                                <span class="flex h-2.5 overflow-hidden rounded-full bg-slate-100">
                                    <span class="block h-full" style="background:#eb6834" :style="{ width: h.lebarKritis }"></span>
                                    <span class="block h-full" style="background:#2a78d6" :style="{ width: h.lebarLain }"></span>
                                </span>
                                <span class="angka w-[5.5rem] whitespace-nowrap text-right text-[11px]"><b class="text-slate-900" x-text="h.jumlah"></b> <span class="text-slate-500" x-text="'(' + h.psn + ' PSN)'"></span></span>
                            </li>
                        </template>
                    </ul>
                </div>
            </x-panel>
            @endif

            {{-- Panel Pergerakan Status disembunyikan (revisi Desember 2026); data tetap tersedia di endpoint pelaksanaan. --}}
        </div>
    </div>
</x-app-layout>
