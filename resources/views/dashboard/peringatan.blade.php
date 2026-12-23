@php
    $tata = \App\Support\PanelDashboard::tata(auth()->user(), 'peringatan');
    $kamus = \App\Support\Dashboard\KamusIndikator::DAFTAR;
@endphp
{{-- Dashboard > Peringatan Dini: EWS 4 level (konsep §6.12) & KPI Waktu (§6.11.3); docs/ews-kpi-waktu.md. --}}
<x-app-layout judul="Dashboard Monitoring & Evaluasi PSN" :layar-penuh="true">
    <x-slot:infoJudul>
        <span x-data x-show="$store.statusDasbor.tanggal" x-cloak title="Dashboard selalu memakai cut-off terbit terbaru">Data per <b class="text-slate-700" x-text="$store.statusDasbor.tanggal"></b></span>
    </x-slot:infoJudul>
    <x-slot:filter>
        <x-filter-global :periode="false" />
    </x-slot:filter>
    <x-slot:aksi>
        @include('dashboard._tab')
    </x-slot:aksi>

    <div x-data="halamanDashboard(@js($kamus), @js(config('psn_dashboard.peta_kelas')), 'peringatan')" class="layar:h-full">
        <div x-show="galat" x-cloak role="alert" class="mb-3 rounded-kartu border border-red-200 bg-red-50 p-3 text-red-800" x-text="galat"></div>

        <div x-show="!memuat && meta && !meta.cutoff" x-cloak class="kartu text-center">
            <p class="judul-panel">Belum ada cut-off yang diterbitkan</p>
            <p class="mt-1 text-slate-600">Terbitkan snapshot pertama melalui Pengaturan &gt; Cut-off &amp; Snapshot.</p>
        </div>

        <div x-show="meta?.cutoff" x-cloak :aria-busy="memuat" :class="memuat && 'opacity-60 transition-opacity'"
             class="grid grid-cols-1 gap-2.5 md:grid-cols-2 layar:h-full layar:grid-cols-24 {{ $tata->kelasGrid() }}">
            @if ($tata->kosong())<div class="kartu col-span-full text-center text-slate-600">Semua panel tab ini disembunyikan untuk peran Anda. Hubungi admin untuk mengatur di Pengaturan &gt; Peran &amp; Hak Akses.</div>@endif

            {{-- 1. Kartu level EWS + KPI Waktu --}}
            @if ($tata->tampil('KARTU'))
            <div class="grid grid-cols-2 gap-2.5 md:col-span-2 xl:grid-cols-6 layar:col-span-full">
                <template x-for="l in ew?.level ?? []" :key="l.kode">
                    <div class="kartu flex items-center gap-3 !px-4 !py-2.5" :aria-label="'Level ' + l.label + ': ' + l.jumlah + ' PSN'">
                        <span class="h-10 w-2 shrink-0 rounded-full" :style="{ background: warnaEws(l.kode) }" aria-hidden="true"></span>
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center gap-1">
                                <span :class="'badge-' + l.kode" class="!py-0 !text-[11px] font-bold"><span :class="'titik-' + l.kode"></span><span x-text="l.label"></span></span>
                                <span class="relative" x-data="{ buka: false }" @click.prevent.stop="buka = !buka" @click.outside="buka = false">
                                    <span class="ikon-tombol !h-5 !w-5" role="button" tabindex="0" :aria-label="'Informasi level ' + l.label" @keydown.enter.prevent.stop="buka = !buka">
                                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8h.01"/></svg>
                                    </span>
                                    <span x-show="buka" x-cloak role="tooltip" class="absolute left-0 z-40 mt-1 block w-72 whitespace-pre-line rounded-lg border border-slate-200 bg-white p-3 text-label font-normal text-slate-700 shadow-lg" x-text="info('EWS_LEVEL')"></span>
                                </span>
                            </div>
                            <div class="flex items-baseline gap-1.5">
                                <span class="angka text-[22px] font-bold leading-7 text-slate-900" x-text="angka(l.jumlah, 0)"></span>
                                <span class="text-[11px] text-slate-500" x-text="'PSN · ' + persenAktif(l.jumlah)"></span>
                            </div>
                            <div class="truncate text-[11px] text-slate-500" x-text="l.kondisi + ' → ' + l.tindakan"></div>
                        </div>
                    </div>
                </template>
                <div class="kartu flex items-center gap-3 !px-4 !py-2.5">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full text-white shadow" style="background:#2a78d6">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 7v5l3 2m6-2a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/></svg>
                    </span>
                    <div class="min-w-0">
                        <span class="block truncate text-[12px] font-bold text-slate-700">Deviasi Jadwal Rata-rata</span>
                        <span class="angka block text-[22px] font-bold leading-7 text-slate-900" x-text="teksDeviasi(ew?.waktu.rata_deviasi_bulan)"></span>
                        <span class="block truncate text-[11px] text-slate-500" x-text="angka(ew?.waktu.berproyeksi ?? 0, 0) + ' PSN · tanda + = mundur'"></span>
                    </div>
                </div>
                <div class="kartu flex items-center gap-3 !px-4 !py-2.5">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full text-white shadow" style="background:#1baf7a">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 21V4m0 0h11l-2 4 2 4H4"/></svg>
                    </span>
                    <div class="min-w-0">
                        <span class="block truncate text-[12px] font-bold text-slate-700">Capaian Milestone</span>
                        <span class="angka block text-[22px] font-bold leading-7 text-slate-900" x-text="ew?.milestone.persen === null || ew?.milestone.persen === undefined ? '–' : angka(ew.milestone.persen) + '%'"></span>
                        <span class="block truncate text-[11px] text-slate-500" x-text="ew?.milestone.total ? angka(ew.milestone.selesai, 0) + ' dari ' + angka(ew.milestone.total, 0) + ' selesai · ' + angka(ew.milestone.terlambat, 0) + ' terlambat' : 'belum ada isian milestone Evaluasi'"></span>
                    </div>
                </div>
            </div>
            @endif

            {{-- 2. Pemicu peringatan --}}
            @if ($tata->tampil('EWS_PEMICU'))
            <x-panel kode="EWS_PEMICU" judul="Pemicu Peringatan" padat class="{{ $tata->kelas('EWS_PEMICU') }}">
                <x-slot:subjudul>Jumlah PSN per aturan dan level · satu PSN dapat memicu beberapa aturan</x-slot:subjudul>
                <ul class="flex flex-col justify-around gap-1.5 layar:h-full">
                    <template x-for="p in ew?.pemicu ?? []" :key="p.kode">
                        <li class="grid grid-cols-[minmax(0,50%)_1fr_auto] items-center gap-2 text-[11px]" :title="p.label + ': Kuning ' + p.KUNING + ', Oranye ' + p.ORANYE + ', Merah ' + p.MERAH + ' PSN'">
                            <span class="truncate text-slate-700" x-text="p.label"></span>
                            <span class="flex h-2.5 overflow-hidden rounded-full bg-slate-100" :style="{ width: lebarRelatif(p.jumlah, maksPemicu) }">
                                <template x-for="l in ['MERAH', 'ORANYE', 'KUNING']" :key="l"><span class="h-2.5" :style="{ width: (p.jumlah ? p[l] / p.jumlah * 100 : 0) + '%', background: warnaEws(l) }"></span></template>
                            </span>
                            <b class="angka w-7 text-right text-slate-900" x-text="angka(p.jumlah, 0)"></b>
                        </li>
                    </template>
                    <li class="flex gap-3 pt-0.5 text-[10.5px] text-slate-500">
                        <template x-for="l in ['KUNING', 'ORANYE', 'MERAH']" :key="l"><span class="inline-flex items-center gap-1"><span :class="'titik-' + l"></span><span x-text="labelEws(l)"></span></span></template>
                    </li>
                </ul>
            </x-panel>
            @endif

            {{-- 3. Daftar peringatan Merah & Oranye --}}
            @if ($tata->tampil('EWS_DAFTAR'))
            <x-panel kode="EWS_DAFTAR" judul="Daftar Peringatan Dini (Merah & Oranye)" padat class="{{ $tata->kelas('EWS_DAFTAR') }}">
                <x-slot:subjudul><span x-text="'Merah: eskalasi · Oranye: intervensi · ' + (ew?.daftar.length ?? 0) + ' teratas · klik untuk detail'"></span></x-slot:subjudul>
                <ol class="divide-y divide-slate-100">
                    <template x-for="(p, i) in ew?.daftar ?? []" :key="p.psn_id">
                        <li>
                            <a :href="tautanPsnTab(p.psn_id, 'progres')" class="flex items-center gap-1.5 py-[3px] hover:bg-slate-50" :title="p.nama + ' · ' + p.alasan.map((a) => a.label).join(', ')">
                                <span :class="'badge-' + p.level" class="w-[4.6rem] shrink-0 justify-center !py-0 !text-[10px]"><span :class="'titik-' + p.level"></span><span x-text="labelEws(p.level)"></span></span>
                                <b class="w-[30%] shrink-0 truncate text-[11px] font-semibold text-slate-900" x-text="p.nama"></b>
                                <span class="flex min-w-0 flex-1 gap-1 overflow-hidden">
                                    <template x-for="a in p.alasan.slice(0, 3)" :key="a.kode">
                                        <span :class="'badge-' + a.level" class="shrink-0 !py-0 !text-[9.5px] !leading-[14px]"><span :class="'titik-' + a.level"></span><span x-text="a.label"></span></span>
                                    </template>
                                    <span x-show="p.alasan.length > 3" class="shrink-0 text-[10px] text-slate-500" x-text="'+' + (p.alasan.length - 3)"></span>
                                </span>
                            </a>
                        </li>
                    </template>
                </ol>
                <p x-show="!(ew?.daftar ?? []).length" class="py-6 text-center text-[12px] text-slate-500">Tidak ada PSN berlevel Merah atau Oranye pada filter ini.</p>
            </x-panel>
            @endif

            {{-- 4. KPI Waktu --}}
            @if ($tata->tampil('EWS_WAKTU'))
            <x-panel kode="EWS_WAKTU" judul="KPI Waktu: Rencana vs Perkiraan Selesai" padat class="{{ $tata->kelas('EWS_WAKTU') }}">
                <x-slot:subjudul><span x-text="'Perkiraan: ' + (ew?.waktu.sumber.EVALUASI ?? 0) + ' PSN dari Evaluasi (D3), ' + (ew?.waktu.sumber.PROYEKSI ?? 0) + ' PSN proyeksi laju progres'"></span></x-slot:subjudul>
                <ul class="flex flex-col justify-around gap-1.5 layar:h-full">
                    <template x-for="s in ew?.waktu.status ?? []" :key="s.kode">
                        <li class="grid grid-cols-[minmax(0,48%)_1fr_auto] items-center gap-2 text-[11px]" :title="s.label + ': ' + s.jumlah + ' PSN'">
                            <span class="flex min-w-0 items-center gap-1.5"><span class="h-2.5 w-2.5 shrink-0 rounded-full" :style="{ background: warnaWaktu(s.kode) }"></span><span class="truncate text-slate-700" x-text="s.label"></span></span>
                            <span class="h-2.5 rounded-full bg-slate-100"><span class="block h-2.5 rounded-full" :style="{ width: lebarAktif(s.jumlah), background: warnaWaktu(s.kode) }"></span></span>
                            <b class="angka w-7 text-right text-slate-900" x-text="angka(s.jumlah, 0)"></b>
                        </li>
                    </template>
                </ul>
            </x-panel>
            @endif

            {{-- 5. PSN paling mundur --}}
            @if ($tata->tampil('EWS_MUNDUR'))
            <x-panel kode="EWS_MUNDUR" judul="PSN dengan Jadwal Paling Mundur" padat class="{{ $tata->kelas('EWS_MUNDUR') }}">
                <x-slot:subjudul>Target vs perkiraan selesai · deviasi bulan · klik untuk detail</x-slot:subjudul>
                <table class="w-full table-fixed text-[11px]">
                    <colgroup><col><col class="w-[2.8rem]"><col class="w-[4.2rem]"><col class="w-[3.6rem]"></colgroup>
                    <thead class="text-[10px] text-slate-500">
                        <tr class="text-left"><th class="pb-0.5 font-medium">PSN</th><th class="pb-0.5 text-right font-medium">Target</th><th class="pb-0.5 text-right font-medium">Perkiraan</th><th class="pb-0.5 text-right font-medium">Deviasi</th></tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <template x-for="p in ew?.mundur ?? []" :key="p.psn_id">
                            <tr class="cursor-pointer hover:bg-slate-50" @click="window.location.href = tautanPsnTab(p.psn_id, 'progres')" :title="p.nama + ' · ' + p.label + (p.perkiraan_sumber ? ' · perkiraan dari ' + (p.perkiraan_sumber === 'EVALUASI' ? 'Evaluasi Status PSN' : 'proyeksi laju progres') : '')">
                                <td class="truncate py-0.5 pr-2"><span :class="'titik-' + p.level" class="mr-1 inline-block"></span><span class="font-semibold text-slate-900" x-text="p.nama"></span></td>
                                <td class="angka py-0.5 text-right text-slate-700" x-text="p.rencana_tahun ?? '–'"></td>
                                <td class="angka py-0.5 text-right text-slate-700" x-text="p.kode === 'LEWAT_TARGET' && !p.perkiraan ? 'Lewat' : bulanTahun(p.perkiraan)"></td>
                                <td class="angka py-0.5 text-right font-semibold" :class="p.kode === 'LEWAT_TARGET' ? 'text-red-700' : 'text-orange-700'" x-text="teksDeviasi(p.deviasi_bulan)"></td>
                            </tr>
                        </template>
                    </tbody>
                </table>
                <p x-show="!(ew?.mundur ?? []).length" class="py-6 text-center text-[12px] text-slate-500">Tidak ada PSN dengan jadwal mundur pada filter ini.</p>
            </x-panel>
            @endif

            {{-- 6. Capaian milestone --}}
            @if ($tata->tampil('EWS_MILESTONE'))
            <x-panel kode="EWS_MILESTONE" judul="Capaian Milestone" padat class="{{ $tata->kelas('EWS_MILESTONE') }}">
                <x-slot:subjudul><span x-text="'Milestone B3 kertas kerja Evaluasi terbaru · ' + angka(ew?.milestone.psn ?? 0, 0) + ' PSN berisi milestone'"></span></x-slot:subjudul>
                <ul class="space-y-1">
                    <template x-for="m in ew?.milestone.per_kode ?? []" :key="m.kode">
                        <li class="grid grid-cols-[minmax(0,52%)_1fr_auto] items-center gap-2 text-[11px]" :title="m.label + ': ' + m.selesai + ' dari ' + m.total + ' selesai, ' + m.proses + ' proses, ' + m.terlambat + ' terlambat'">
                            <span class="truncate text-slate-700" x-text="m.label"></span>
                            <span class="flex h-2.5 overflow-hidden rounded-full bg-slate-100">
                                <span class="h-2.5" :style="{ width: (m.total ? m.selesai / m.total * 100 : 0) + '%', background: '#16a34a' }"></span>
                                <span class="h-2.5" :style="{ width: (m.total ? m.terlambat / m.total * 100 : 0) + '%', background: warnaEws('MERAH') }"></span>
                            </span>
                            <b class="angka w-12 text-right text-slate-900" x-text="m.selesai + '/' + m.total"></b>
                        </li>
                    </template>
                </ul>
                <p x-show="ew && !ew.milestone.total" class="py-6 text-center text-[12px] text-slate-500">Belum ada isian milestone pada kertas kerja Evaluasi Status PSN.</p>
                <p x-show="ew?.milestone.total" class="mt-1 flex gap-3 text-[10.5px] text-slate-500"><span class="inline-flex items-center gap-1"><span class="titik-ON_TRACK"></span>Selesai</span><span class="inline-flex items-center gap-1"><span class="titik-MERAH"></span>Terlambat</span></p>
            </x-panel>
            @endif
        </div>
    </div>
</x-app-layout>
