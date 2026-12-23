@php
    $tata = \App\Support\PanelDashboard::tata(auth()->user(), 'critical-path');
    $kamus = \App\Support\Dashboard\KamusIndikator::DAFTAR;
@endphp
{{-- Dashboard > Critical Path: butir critical path SIRENDA yang perlu fokus/penanganan khusus (notulensi serah terima butir 8);
     docs/critical-path-dashboard.md. --}}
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

    <div x-data="halamanDashboard(@js($kamus), @js(config('psn_dashboard.peta_kelas')), 'cp')" class="layar:h-full">
        <div x-show="galat" x-cloak role="alert" class="mb-3 rounded-kartu border border-red-200 bg-red-50 p-3 text-red-800" x-text="galat"></div>

        <div x-show="!memuat && meta && !meta.cutoff" x-cloak class="kartu text-center">
            <p class="judul-panel">Belum ada cut-off yang diterbitkan</p>
            <p class="mt-1 text-slate-600">Terbitkan snapshot pertama melalui Pengaturan &gt; Cut-off &amp; Snapshot.</p>
        </div>
        <div x-show="meta?.cutoff && cp && !cp.dibangun" x-cloak role="status" class="mb-2.5 rounded-kartu border border-amber-200 bg-amber-50 p-2.5 text-[12px] text-amber-900">
            Status critical path untuk cut-off ini belum dibangun. Administrator: jalankan <code>php artisan psn:snapshot-cp</code> atau bangun ulang snapshot di Pengaturan &gt; Cut-off.
        </div>

        <div x-show="meta?.cutoff" x-cloak :aria-busy="memuat" :class="memuat && 'opacity-60 transition-opacity'"
             class="grid grid-cols-1 gap-2.5 md:grid-cols-2 layar:h-full layar:grid-cols-24 {{ $tata->kelasGrid() }}">
            @if ($tata->kosong())<div class="kartu col-span-full text-center text-slate-600">Semua panel tab ini disembunyikan untuk peran Anda. Hubungi admin untuk mengatur di Pengaturan &gt; Peran &amp; Hak Akses.</div>@endif

            {{-- 1. Kartu ringkas --}}
            @if ($tata->tampil('KARTU'))
            <div class="grid grid-cols-2 gap-2.5 md:col-span-2 xl:grid-cols-6 layar:col-span-full">
                <div class="kartu flex items-center gap-3 !px-4 !py-2.5">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full text-white shadow" style="background:#1F6FD1">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><circle cx="5" cy="6" r="2"/><circle cx="12" cy="18" r="2"/><circle cx="19" cy="6" r="2"/><path d="M6.5 7.5 10.5 16.5M13.5 16.5 17.5 7.5"/></svg>
                    </span>
                    <div class="min-w-0">
                        <span class="flex items-center gap-1 text-[12px] font-bold text-slate-700">Butir Critical Path
                            <span class="relative" x-data="{ buka: false }" @click.outside="buka = false">
                                <button type="button" class="ikon-tombol !h-5 !w-5" @click="buka = !buka" :aria-expanded="buka" aria-label="Informasi status critical path">
                                    <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8h.01"/></svg>
                                </button>
                                <span x-show="buka" x-cloak role="tooltip" class="absolute left-0 z-40 mt-1 block w-80 whitespace-pre-line rounded-lg border border-slate-200 bg-white p-3 text-label font-normal text-slate-700 shadow-lg" x-text="info('CP_STATUS')"></span>
                            </span>
                            <button type="button" class="ikon-tombol !h-5 !w-5" @click="unduhCsv('CP_STATUS')" aria-label="Unduh CSV status critical path">
                                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3v12m0 0-4-4m4 4 4-4M4 19h16"/></svg>
                            </button>
                        </span>
                        <span class="angka block text-[22px] font-bold leading-7 text-slate-900" x-text="angka(cp?.kartu.total ?? 0, 0)"></span>
                        <span class="block truncate text-[11px] text-slate-500" x-text="angka(cp?.kartu.psn ?? 0, 0) + ' dari ' + angka(cp?.kartu.psn_aktif ?? 0, 0) + ' PSN · ' + angka(cp?.kartu.jadwal ?? 0, 0) + ' berjadwal bulanan'"></span>
                    </div>
                </div>
                <template x-for="s in (cp?.kartu.status ?? []).filter((x) => ['CP_TERLAMBAT', 'CP_BERISIKO', 'CP_SESUAI', 'CP_SELESAI'].includes(x.kode))" :key="s.kode">
                    <div class="kartu flex items-center gap-3 !px-4 !py-2.5" :aria-label="s.label + ': ' + s.jumlah + ' butir critical path'">
                        <span class="h-10 w-2 shrink-0 rounded-full" :style="{ background: warnaCp(s.kode) }" aria-hidden="true"></span>
                        <div class="min-w-0">
                            <span :class="'badge-' + s.kode" class="!py-0 !text-[11px] font-bold"><span :class="'titik-' + s.kode"></span><span x-text="s.label"></span></span>
                            <span class="angka block text-[22px] font-bold leading-7 text-slate-900" x-text="angka(s.jumlah, 0)"></span>
                            <span class="block truncate text-[11px] text-slate-500"
                                  x-text="(cp?.kartu.total ? angka(s.jumlah / cp.kartu.total * 100) + '% butir' : '–') + (s.kode === 'CP_TERLAMBAT' ? ' · ' + angka(cp?.kartu.psn_terlambat ?? 0, 0) + ' PSN' : '')"></span>
                        </div>
                    </div>
                </template>
                <div class="kartu flex items-center gap-3 !px-4 !py-2.5">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full text-white shadow" style="background:#eb6834">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 9v4m0 4h.01M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z"/></svg>
                    </span>
                    <div class="min-w-0">
                        <span class="block truncate text-[12px] font-bold text-slate-700">Isu Penghambat</span>
                        <span class="angka block text-[22px] font-bold leading-7 text-slate-900" x-text="angka(cp?.kartu.isu ?? 0, 0)"></span>
                        <span class="block truncate text-[11px] text-slate-500">isu belum selesai pada critical path</span>
                    </div>
                </div>
            </div>
            @endif

            {{-- 2. Butir perlu penanganan --}}
            @if ($tata->tampil('CP_DAFTAR'))
            <x-panel kode="CP_DAFTAR" judul="Critical Path Perlu Penanganan" padat class="{{ $tata->kelas('CP_DAFTAR') }}">
                <x-slot:subjudul><span x-text="'Terlambat & Berisiko · ' + (cp?.daftar.length ?? 0) + ' teratas · deviasi bulan (jadwal) atau pp (progres) · klik untuk detail'"></span></x-slot:subjudul>
                <table class="w-full table-fixed text-[11px]">
                    <colgroup><col class="w-[5.4rem]"><col class="w-[26%]"><col><col class="w-[7.6rem]"><col class="w-[7.4rem]"><col class="w-[2.4rem]"></colgroup>
                    <thead class="text-[10px] text-slate-500">
                        <tr class="text-left"><th class="pb-0.5 font-medium">Status</th><th class="pb-0.5 font-medium">PSN</th><th class="pb-0.5 font-medium">Critical path (induk KP/RO)</th><th class="pb-0.5 font-medium">Jadwal / progres</th><th class="pb-0.5 text-right font-medium">Deviasi</th><th class="pb-0.5 text-right font-medium" title="Isu belum selesai">Isu</th></tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <template x-for="r in cp?.daftar ?? []" :key="r.kegiatan_id">
                            <tr class="cursor-pointer hover:bg-slate-50" @click="window.location.href = tautanPsnTab(r.psn_id, 'kpro')" :title="r.psn + ' · ' + r.kegiatan + (r.induk ? ' (induk: ' + r.induk + ')' : '')">
                                <td class="py-[3px] pr-1"><span :class="'badge-' + r.status" class="!py-0 !text-[9.5px]"><span :class="'titik-' + r.status"></span><span x-text="cp.kartu.status.find((s) => s.kode === r.status)?.label"></span></span></td>
                                <td class="truncate py-[3px] pr-2 font-semibold text-slate-900" x-text="r.psn"></td>
                                <td class="truncate py-[3px] pr-2 text-slate-700"><span x-text="r.kegiatan"></span><span x-show="r.induk" class="text-slate-500" x-text="' · ' + r.induk"></span></td>
                                <td class="truncate py-[3px] pr-2 text-slate-600" x-text="jadwalCp(r)"></td>
                                <td class="angka truncate py-[3px] text-right font-semibold" :class="r.status === 'CP_TERLAMBAT' ? 'text-orange-700' : 'text-yellow-800'" x-text="deviasiCp(r)"></td>
                                <td class="angka py-[3px] text-right" :class="r.isu ? 'font-semibold text-slate-900' : 'text-slate-400'" x-text="r.isu || '–'"></td>
                            </tr>
                        </template>
                    </tbody>
                </table>
                <p x-show="cp && !cp.daftar.length" class="py-6 text-center text-[12px] text-slate-500">Tidak ada critical path Terlambat atau Berisiko pada filter ini.</p>
            </x-panel>
            @endif

            {{-- 3. PSN dengan critical path bermasalah --}}
            @if ($tata->tampil('CP_PSN'))
            <x-panel kode="CP_PSN" judul="PSN dengan Critical Path Bermasalah" padat class="{{ $tata->kelas('CP_PSN') }}">
                <x-slot:subjudul>Jumlah butir Terlambat & Berisiko per PSN · klik untuk detail</x-slot:subjudul>
                <table class="w-full table-fixed text-[11px]">
                    <colgroup><col><col class="w-[3.6rem]"><col class="w-[3.6rem]"><col class="w-[3.2rem]"><col class="w-[2.4rem]"></colgroup>
                    <thead class="text-[10px] text-slate-500">
                        <tr class="text-left"><th class="pb-0.5 font-medium">PSN</th><th class="pb-0.5 text-right font-medium">Terlambat</th><th class="pb-0.5 text-right font-medium">Berisiko</th><th class="pb-0.5 text-right font-medium">Butir</th><th class="pb-0.5 text-right font-medium">Isu</th></tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <template x-for="p in cp?.psn ?? []" :key="p.psn_id">
                            <tr class="cursor-pointer hover:bg-slate-50" @click="window.location.href = tautanPsnTab(p.psn_id, 'kpro')" :title="p.nama">
                                <td class="truncate py-[3px] pr-2 font-semibold text-slate-900" x-text="p.nama"></td>
                                <td class="angka py-[3px] text-right font-semibold text-red-700" x-text="p.terlambat"></td>
                                <td class="angka py-[3px] text-right text-amber-700" x-text="p.berisiko"></td>
                                <td class="angka py-[3px] text-right text-slate-700" x-text="p.total"></td>
                                <td class="angka py-[3px] text-right text-slate-700" x-text="p.isu || '–'"></td>
                            </tr>
                        </template>
                    </tbody>
                </table>
                <p x-show="cp && !cp.psn.length" class="py-6 text-center text-[12px] text-slate-500">Tidak ada PSN dengan critical path bermasalah.</p>
            </x-panel>
            @endif

            {{-- 4. Per klaster --}}
            @if ($tata->tampil('CP_KLASTER'))
            <x-panel kode="CP_KLASTER" judul="Status Critical Path per Klaster" padat class="{{ $tata->kelas('CP_KLASTER') }}">
                <x-slot:subjudul>Jumlah butir per status · klaster dengan butir terbanyak</x-slot:subjudul>
                <ul class="flex flex-col justify-around gap-1.5 layar:h-full">
                    <template x-for="k in cp?.klaster ?? []" :key="k.label">
                        <li class="grid grid-cols-[minmax(0,40%)_1fr_auto] items-center gap-2 text-[11px]"
                            :title="k.label + ': ' + cp.kartu.status.map((s) => s.label + ' ' + k[s.kode]).join(', ')">
                            <span class="truncate text-slate-700" x-text="k.label"></span>
                            <span class="flex h-2.5 overflow-hidden rounded-full bg-slate-100" :style="{ width: lebarRelatif(k.jumlah, maksKlasterCp) }">
                                <template x-for="s in cp.kartu.status" :key="s.kode"><span class="h-2.5" :style="{ width: (k.jumlah ? k[s.kode] / k.jumlah * 100 : 0) + '%', background: warnaCp(s.kode) }"></span></template>
                            </span>
                            <b class="angka w-7 text-right text-slate-900" x-text="angka(k.jumlah, 0)"></b>
                        </li>
                    </template>
                    <li class="flex flex-wrap gap-x-3 gap-y-0.5 pt-0.5 text-[10.5px] text-slate-500">
                        <template x-for="s in cp?.kartu.status ?? []" :key="s.kode"><span class="inline-flex items-center gap-1"><span class="h-2 w-2 rounded-full" :style="{ background: warnaCp(s.kode) }"></span><span x-text="s.label + ' ' + s.jumlah"></span></span></template>
                    </li>
                </ul>
            </x-panel>
            @endif

            {{-- 5. Isu penghambat --}}
            @if ($tata->tampil('CP_ISU'))
            <x-panel kode="CP_ISU" judul="Isu Penghambat Critical Path" padat class="{{ $tata->kelas('CP_ISU') }}">
                <x-slot:subjudul><span x-text="'Isu belum selesai pada butir critical path · lewat tenggat dulu · ' + (cp?.isu.length ?? 0) + ' dari ' + (cp?.kartu.isu ?? 0)"></span></x-slot:subjudul>
                <table class="w-full table-fixed text-[11px]">
                    <colgroup><col class="w-[22%]"><col><col class="w-[18%]"><col class="w-[5.4rem]"></colgroup>
                    <thead class="text-[10px] text-slate-500">
                        <tr class="text-left"><th class="pb-0.5 font-medium">PSN · critical path</th><th class="pb-0.5 font-medium">Isu & kebutuhan dukungan</th><th class="pb-0.5 font-medium">PIC</th><th class="pb-0.5 text-right font-medium">Tenggat</th></tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <template x-for="i in cp?.isu ?? []" :key="i.id">
                            <tr class="cursor-pointer align-top hover:bg-slate-50" @click="window.location.href = tautanPsnTab(i.psn_id, 'risiko')" :title="i.uraian + (i.dukungan ? ' · Dukungan: ' + i.dukungan : '')">
                                <td class="truncate py-[3px] pr-2"><b class="font-semibold text-slate-900" x-text="i.psn"></b><span class="block truncate text-[10px] text-slate-500" x-text="i.kegiatan"></span></td>
                                <td class="py-[3px] pr-2 text-slate-700"><span class="line-clamp-2" x-text="i.uraian + (i.dukungan ? ' — ' + i.dukungan : '')"></span></td>
                                <td class="truncate py-[3px] pr-2 text-slate-600" x-text="i.pic || '–'"></td>
                                <td class="angka py-[3px] text-right" :class="i.lewat ? 'font-semibold text-red-700' : 'text-slate-700'" x-text="tanggalPendek(i.tenggat) + (i.lewat ? ' ⚠' : '')"></td>
                            </tr>
                        </template>
                    </tbody>
                </table>
                <p x-show="cp && !cp.isu.length" class="py-6 text-center text-[12px] text-slate-500">Tidak ada isu terbuka pada butir critical path.</p>
            </x-panel>
            @endif
        </div>
    </div>
</x-app-layout>
