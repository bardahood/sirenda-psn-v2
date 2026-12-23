@php
    $tata = \App\Support\PanelDashboard::tata(auth()->user(), 'manfaat');
    $kamus = \App\Support\Dashboard\KamusIndikator::DAFTAR;
@endphp
{{-- Dashboard > Manfaat & Dampak (konsep §6.11.5–6.11.6, BR-07; docs/manfaat-dampak.md). --}}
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

    <div x-data="halamanDashboard(@js($kamus), @js(config('psn_dashboard.peta_kelas')), 'manfaat')" class="layar:h-full">
        <div x-show="galat" x-cloak role="alert" class="mb-3 rounded-kartu border border-red-200 bg-red-50 p-3 text-red-800" x-text="galat"></div>

        <div x-show="!memuat && meta && !meta.cutoff" x-cloak class="kartu text-center">
            <p class="judul-panel">Belum ada cut-off yang diterbitkan</p>
            <p class="mt-1 text-slate-600">Terbitkan snapshot pertama melalui Pengaturan &gt; Cut-off &amp; Snapshot.</p>
        </div>

        <div x-show="meta?.cutoff" x-cloak :aria-busy="memuat" :class="memuat && 'opacity-60 transition-opacity'"
             class="grid grid-cols-1 gap-2.5 md:grid-cols-2 layar:h-full layar:grid-cols-24 {{ $tata->kelasGrid() }}">
            @if ($tata->kosong())<div class="kartu col-span-full text-center text-slate-600">Semua panel tab ini disembunyikan untuk peran Anda. Hubungi admin untuk mengatur di Pengaturan &gt; Peran &amp; Hak Akses.</div>@endif

            {{-- 1. Kartu KPI Manfaat & Dampak (klik -> Profile PSN tampilan Matriks, kolom Manfaat) --}}
            @if ($tata->tampil('KARTU'))
            <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2 md:col-span-2 xl:grid-cols-5 layar:col-span-full">
                <template x-for="k in kartuMf" :key="k.kode">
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
                                <span x-show="k.status" :class="'badge-' + k.status" class="!py-0 !text-[10px]"><span :class="'titik-' + k.status"></span><span x-text="labelCapaian(k.status)"></span></span>
                            </div>
                            <div class="truncate text-[11px] text-slate-500" x-text="k.keterangan" :title="k.keterangan"></div>
                        </div>
                    </a>
                </template>
            </div>
            @endif

            {{-- 2. Capaian Trisula per kategori --}}
            @if ($tata->tampil('MD_KATEGORI'))
            <x-panel kode="MD_KATEGORI" judul="Capaian Trisula Pembangunan per Kategori" padat class="{{ $tata->kelas('MD_KATEGORI') }}">
                <x-slot:subjudul><span x-text="'Realisasi ÷ target tahunan ' + (mf?.tahun ?? '') + ', maks. ' + (mf?.ambang.maks ?? 100) + '% per indikator'"></span></x-slot:subjudul>
                <ul class="flex flex-col justify-around gap-3 layar:h-full">
                    <template x-for="k in mf?.kategori ?? []" :key="k.kode">
                        <li class="text-[11px]" :title="k.label + ': ' + persenAtau(k.capaian) + ' · ' + k.berdata + ' dari ' + k.indikator + ' indikator berdata · ' + k.psn + ' PSN'">
                            <div class="flex items-center gap-2">
                                <span class="min-w-0 flex-1 truncate font-semibold text-slate-700" x-text="k.label"></span>
                                <span :class="'badge-' + k.nada" class="!py-0 !text-[10px]"><span :class="'titik-' + k.nada"></span><span x-text="labelCapaian(k.nada)"></span></span>
                                <b class="angka w-12 text-right text-[14px] text-slate-900" x-text="persenAtau(k.capaian)"></b>
                            </div>
                            <div class="relative mt-1 h-2.5 rounded-full bg-slate-100">
                                <span class="block h-2.5 rounded-full" :style="{ width: persenLebar(k.capaian), background: warnaNada(k.nada) }"></span>
                                <span class="absolute top-[-2px] h-3.5 w-px bg-slate-500" :style="{ left: (mf?.ambang.baik ?? 90) + '%' }" aria-hidden="true"></span>
                            </div>
                            <div class="angka mt-0.5 text-[10.5px] text-slate-500" x-text="k.berdata + ' dari ' + k.indikator + ' indikator berdata · ' + k.psn + ' PSN'"></div>
                        </li>
                    </template>
                </ul>
                <p x-show="mf && !mf.kpi.trisula.indikator" class="pt-1 text-center text-[11px] text-slate-500">Belum ada indikator Trisula pada PSN aktif sesuai filter.</p>
            </x-panel>
            @endif

            {{-- 3. Sebaran capaian manfaat PSN --}}
            @if ($tata->tampil('MD_SEBARAN'))
            <x-panel kode="MD_SEBARAN" judul="Sebaran Capaian Manfaat PSN" padat class="{{ $tata->kelas('MD_SEBARAN') }}">
                <x-slot:subjudul><span x-text="'PSN aktif menurut rata-rata capaian manfaat ' + (mf?.tahun ?? '')"></span></x-slot:subjudul>
                <ul class="flex flex-col justify-around gap-2 layar:h-full">
                    <template x-for="s in mf?.sebaran ?? []" :key="s.kode">
                        <li class="grid grid-cols-[minmax(0,48%)_1fr_auto] items-center gap-2 text-[11px]" :title="s.label + ': ' + s.jumlah + ' PSN'">
                            <span class="flex min-w-0 items-center gap-1.5"><span class="h-2.5 w-2.5 shrink-0 rounded-full" :style="{ background: warnaNada(s.kode) }"></span><span class="truncate text-slate-700" x-text="s.label"></span></span>
                            <span class="h-2.5 rounded-full bg-slate-100"><span class="block h-2.5 rounded-full" :style="{ width: lebarPsn(s.jumlah), background: warnaNada(s.kode) }"></span></span>
                            <b class="angka w-8 text-right text-slate-900" x-text="angka(s.jumlah, 0)"></b>
                        </li>
                    </template>
                </ul>
            </x-panel>
            @endif

            {{-- 4. Dampak ekonomi & sosial + sampling penilaian manfaat --}}
            @if ($tata->tampil('MD_DAMPAK_ASPEK'))
            <x-panel kode="MD_DAMPAK_ASPEK" judul="Dampak Ekonomi & Sosial" padat class="{{ $tata->kelas('MD_DAMPAK_ASPEK') }}">
                <x-slot:subjudul><span x-text="'PSN aktif dengan isian dampak per aspek (dari ' + angka(mf?.dampak.aktif ?? 0, 0) + ' PSN)'"></span></x-slot:subjudul>
                <div class="flex flex-col justify-between gap-2 layar:h-full">
                    <ul class="space-y-1">
                        <template x-for="a in mf?.dampak.aspek ?? []" :key="a.kode">
                            <li class="grid grid-cols-[minmax(0,52%)_1fr_auto] items-center gap-2 text-[11px]" :title="a.label + ': ' + a.jumlah + ' PSN'">
                                <span class="truncate text-slate-700" x-text="a.label"></span>
                                <span class="h-2 rounded-full bg-slate-100"><span class="block h-2 rounded-full bg-aksen" :style="{ width: lebarPsn(a.jumlah) }"></span></span>
                                <b class="angka w-8 text-right text-slate-900" x-text="angka(a.jumlah, 0)"></b>
                            </li>
                        </template>
                    </ul>
                    <div>
                        <p class="mb-1 text-[11px] font-semibold text-slate-700">Sampling penilaian manfaat terhadap Trisula</p>
                        <ul class="grid grid-cols-2 gap-x-3 gap-y-0.5 text-[11px]">
                            <template x-for="p in mf?.dampak.penilaian ?? []" :key="p.kode">
                                <li class="flex items-center gap-1.5"><span :class="'titik-' + nadaPenilaian(p.kode)"></span><span class="truncate text-slate-600" x-text="p.label"></span><b class="angka ml-auto text-slate-900" x-text="angka(p.jumlah, 0)"></b></li>
                            </template>
                        </ul>
                    </div>
                </div>
            </x-panel>
            @endif

            {{-- 5. PSN dengan capaian manfaat terendah --}}
            @if ($tata->tampil('MD_TERENDAH'))
            <x-panel kode="MD_TERENDAH" judul="PSN dengan Capaian Manfaat Terendah" padat class="{{ $tata->kelas('MD_TERENDAH') }}">
                <x-slot:subjudul><span x-text="'Rata-rata capaian indikator Trisula & penerima manfaat ' + (mf?.tahun ?? '') + ' · klik untuk detail'"></span></x-slot:subjudul>
                <table class="w-full table-fixed text-[11px]">
                    <colgroup><col><col class="w-[4.5rem]"><col class="w-[4.5rem]"><col class="w-[6.5rem]"><col class="w-[5.5rem]"></colgroup>
                    <thead class="text-[10px] text-slate-500">
                        <tr class="text-left"><th class="pb-0.5 font-medium">PSN</th><th class="pb-0.5 text-right font-medium">Trisula</th><th class="pb-0.5 text-right font-medium">Penerima</th><th class="pb-0.5 text-right font-medium">Capaian manfaat</th><th class="pb-0.5 pl-2 font-medium">Penilaian</th></tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <template x-for="p in mf?.terendah ?? []" :key="p.psn_id">
                            <tr class="cursor-pointer hover:bg-slate-50" @click="window.location.href = tautanPsn(p.psn_id)">
                                <td class="truncate py-0.5 pr-2"><a :href="tautanPsn(p.psn_id)" class="font-semibold text-slate-900 hover:underline" x-text="p.nama" :title="p.nama"></a></td>
                                <td class="angka py-0.5 text-right text-slate-700" x-text="persenAtau(p.trisula)"></td>
                                <td class="angka py-0.5 text-right text-slate-700" x-text="persenAtau(p.penerima)"></td>
                                <td class="py-0.5 text-right"><span :class="'badge-' + p.nada" class="!py-0 !text-[10px]"><span :class="'titik-' + p.nada"></span><span class="angka" x-text="persenAtau(p.capaian)"></span></span></td>
                                <td class="truncate py-0.5 pl-2 text-slate-600" x-text="p.penilaian ? ({ TINGGI: 'Tinggi', SEDANG: 'Sedang', RENDAH: 'Rendah' }[p.penilaian] ?? p.penilaian) : '–'"></td>
                            </tr>
                        </template>
                    </tbody>
                </table>
                <p x-show="!(mf?.terendah ?? []).length" class="py-6 text-center text-[12px] text-slate-500" x-text="'Belum ada PSN dengan realisasi manfaat ' + (mf?.tahun ?? '') + ' pada filter ini.'"></p>
            </x-panel>
            @endif

            {{-- 6. Capaian manfaat per klaster --}}
            @if ($tata->tampil('MD_KLASTER'))
            <x-panel kode="MD_KLASTER" judul="Capaian Manfaat per Klaster" padat class="{{ $tata->kelas('MD_KLASTER') }}">
                <x-slot:subjudul>Klaster dengan PSN aktif terbanyak · PSN berdata manfaat, rata-rata capaian, dan data dampak</x-slot:subjudul>
                <table class="w-full table-fixed text-[11px]">
                    <colgroup><col><col class="w-[3.2rem]"><col class="w-[4rem]"><col class="w-[6rem]"><col class="w-[3.8rem]"></colgroup>
                    <thead class="text-[10px] text-slate-500">
                        <tr class="text-left"><th class="pb-0.5 font-medium">Klaster</th><th class="pb-0.5 text-right font-medium">PSN</th><th class="pb-0.5 text-right font-medium">Berdata</th><th class="pb-0.5 text-right font-medium">Capaian</th><th class="pb-0.5 text-right font-medium">Dampak</th></tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <template x-for="k in mf?.klaster ?? []" :key="k.label">
                            <tr :title="k.label + ': ' + k.jumlah + ' PSN, ' + k.berdata + ' berdata manfaat, capaian ' + persenAtau(k.capaian) + ', ' + k.dampak + ' PSN berdata dampak'">
                                <td class="truncate py-0.5 pr-2 text-slate-700" x-text="k.label"></td>
                                <td class="angka py-0.5 text-right font-semibold text-slate-900" x-text="angka(k.jumlah, 0)"></td>
                                <td class="angka py-0.5 text-right text-slate-700" x-text="angka(k.berdata, 0)"></td>
                                <td class="py-0.5 text-right"><span :class="'badge-' + k.nada" class="!py-0 !text-[10px]"><span :class="'titik-' + k.nada"></span><span class="angka" x-text="persenAtau(k.capaian)"></span></span></td>
                                <td class="angka py-0.5 text-right text-slate-700" x-text="angka(k.dampak, 0)"></td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </x-panel>
            @endif
        </div>
    </div>
</x-app-layout>
