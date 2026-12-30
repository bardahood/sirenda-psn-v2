@php($r = $data['ringkasan'])
@php($tw = $data['triwulan'])
<div class="grid grid-cols-12 gap-6" x-data="tabTriwulan(@js($tw), @js($labelStatus), @js(\Illuminate\Support\Facades\Storage::url('')))">
    <section class="kartu col-span-12 xl:col-span-8" aria-labelledby="h-kurva">
        <div class="mb-3 flex flex-wrap items-center gap-2">
            <h3 id="h-kurva" class="judul-panel mr-auto">Rencana vs Realisasi per Triwulan {{ $tw['tahun'] }}</h3>
            <div class="inline-flex rounded-lg border border-slate-200 p-0.5 text-label" role="tablist" aria-label="Ukuran kurva">
                <button type="button" role="tab" class="rounded-md px-2.5 py-1" :class="mode === 'fisik' ? 'bg-primer text-white' : 'text-slate-600 hover:bg-slate-50'" :aria-selected="mode === 'fisik'" @click="ganti('fisik')">Progres fisik (%)</button>
                <button type="button" role="tab" class="rounded-md px-2.5 py-1" :class="mode === 'anggaran' ? 'bg-primer text-white' : 'text-slate-600 hover:bg-slate-50'" :aria-selected="mode === 'anggaran'" @click="ganti('anggaran')">Anggaran (Rp)</button>
            </div>
            <button type="button" class="ikon-tombol" @click="unduh()" aria-label="Unduh grafik sebagai PNG">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3v12m0 0-4-4m4 4 4-4M4 19h16"/></svg>
            </button>
        </div>
        <div x-ref="kanvas" class="h-72" role="img" :aria-label="mode === 'fisik' ? 'Grafik target dan realisasi progres fisik kumulatif per triwulan' : 'Grafik target dan realisasi anggaran kumulatif per triwulan'"></div>
        <p class="label mt-2">Isian kumulatif KP/RO di SIRENDA pada bulan terakhir tiap triwulan (Maret, Juni, September, Desember). Anggaran diisi dalam juta rupiah di SIRENDA dan ditampilkan dalam Rupiah.</p>
    </section>

    <section class="kartu col-span-12 xl:col-span-4" aria-labelledby="h-ring">
        <div class="mb-3 flex items-center gap-2">
            <h3 id="h-ring" class="judul-panel mr-auto">Ringkasan Deviasi & Status</h3>
            <label class="sr-only" for="pilih-tw">Triwulan</label>
            <select id="pilih-tw" x-model.number="twAktif" class="rounded-lg border-slate-300 py-1 text-label">
                <template x-for="t in data.psn" :key="t.tw"><option :value="t.tw" x-text="t.label" :selected="t.tw === twAktif"></option></template>
            </select>
        </div>
        <template x-if="ring">
            <div>
                <span :class="'badge-' + ring.status"><span :class="'titik-' + ring.status"></span><span x-text="labelStatus[ring.status]"></span></span>
                <dl class="mt-4 grid grid-cols-2 gap-4">
                    <div><dt class="label">Target fisik</dt><dd class="angka text-2xl font-bold text-primer" x-text="persen(ring.rencana_persen)"></dd></div>
                    <div><dt class="label">Realisasi fisik</dt><dd class="angka text-2xl font-bold text-primer" x-text="persen(ring.realisasi_persen)"></dd></div>
                    <div><dt class="label">Deviasi</dt><dd class="angka font-semibold" x-text="ring.deviasi_pp === null ? '–' : angka(ring.deviasi_pp, 1) + ' pp'"></dd></div>
                    <div><dt class="label">KP/RO tercapai</dt><dd class="angka font-semibold" x-text="ring.ro_tercapai + ' dari ' + ring.ro_berdata"></dd></div>
                    <div><dt class="label">Target anggaran</dt><dd class="angka font-semibold" x-text="rupiah(ring.target_anggaran_rp)"></dd></div>
                    <div><dt class="label">Realisasi anggaran</dt><dd class="angka font-semibold" x-text="rupiah(ring.realisasi_anggaran_rp)"></dd></div>
                    <div class="col-span-2"><dt class="label">Serapan terhadap target anggaran</dt>
                        <dd class="angka font-semibold" x-text="ring.target_anggaran_rp > 0 && ring.realisasi_anggaran_rp !== null ? angka(ring.realisasi_anggaran_rp / ring.target_anggaran_rp * 100, 1) + '%' : '–'"></dd></div>
                </dl>
            </div>
        </template>
        <p class="label mt-4">Pagu (target anggaran akhir tahun): <span class="angka" x-text="rupiah(data.pagu_rp)"></span>@if ($r) · pelaporan terakhir: {{ $r['pembaruan_terakhir'] ?? 'belum pernah' }}@endif</p>
    </section>

    <section class="kartu col-span-12" aria-labelledby="h-ro">
        <div class="mb-3 flex items-center gap-2">
            <h3 id="h-ro" class="judul-panel mr-auto">Target dan Realisasi KP/RO <span x-text="'· ' + (data.psn[twAktif - 1]?.label ?? '')"></span></h3>
        </div>
        <template x-if="data.ro.length">
            <div class="overflow-x-auto">
                <table class="w-full min-w-[1100px] text-left text-isi">
                    <thead class="border-b border-slate-200 text-label text-slate-600">
                        <tr>
                            <th class="py-2 pr-3">KP/RO</th>
                            <th class="py-2 pr-3 text-right">Target Unit</th><th class="py-2 pr-3 text-right">Realisasi Unit</th>
                            <th class="py-2 pr-3 text-right">Target %</th><th class="py-2 pr-3 text-right">Realisasi %</th><th class="py-2 pr-3 text-right">Deviasi</th>
                            <th class="py-2 pr-3 text-right">Target Anggaran</th><th class="py-2 pr-3 text-right">Realisasi Anggaran</th>
                            <th class="py-2 pr-3">Status</th><th class="py-2">Bukti</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <template x-for="ro in data.ro" :key="ro.id">
                            <tr>
                                <td class="max-w-[24rem] py-2 pr-3"><span x-text="ro.nama"></span> <span x-show="ro.is_critical_path" class="ml-1 rounded bg-aksen-50 px-1.5 text-label text-aksen-700">Critical path</span>
                                    <span class="label block" x-show="ro.tw[twAktif].bulan" x-text="'isian bulan ' + namaBulan(ro.tw[twAktif].bulan)"></span></td>
                                <td class="angka py-2 pr-3 text-right" x-text="unit(ro.tw[twAktif].target_1, ro.satuan)"></td>
                                <td class="angka py-2 pr-3 text-right" x-text="unit(ro.tw[twAktif].realisasi_1, ro.satuan)"></td>
                                <td class="angka py-2 pr-3 text-right" x-text="persen(ro.tw[twAktif].target_persen)"></td>
                                <td class="angka py-2 pr-3 text-right" x-text="persen(ro.tw[twAktif].realisasi_persen)"></td>
                                <td class="angka py-2 pr-3 text-right" x-text="ro.tw[twAktif].deviasi_pp === null ? '–' : angka(ro.tw[twAktif].deviasi_pp, 1) + ' pp'"></td>
                                <td class="angka py-2 pr-3 text-right" x-text="rupiah(ro.tw[twAktif].pagu_rp)"></td>
                                <td class="angka py-2 pr-3 text-right" x-text="rupiah(ro.tw[twAktif].realisasi_anggaran_rp)"></td>
                                <td class="py-2 pr-3"><span :class="'badge-' + ro.tw[twAktif].status"><span :class="'titik-' + ro.tw[twAktif].status"></span><span x-text="labelStatus[ro.tw[twAktif].status]"></span></span></td>
                                <td class="py-2">
                                    <a x-show="ro.tw[twAktif].bukti" :href="tautanBukti(ro.tw[twAktif].bukti)" class="text-aksen-700 hover:underline" target="_blank" rel="noopener">Lihat bukti</a>
                                    <span x-show="!ro.tw[twAktif].bukti" class="label">Belum ada</span>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </template>
        <p x-show="!data.ro.length" class="text-slate-500">Belum ada KP/RO bertarget pada tahun {{ $tw['tahun'] }}.</p>
    </section>

    <section class="kartu col-span-12 md:col-span-6" aria-labelledby="h-isu">
        <h3 id="h-isu" class="judul-panel mb-3">Isu Terbuka</h3>
        <ul class="divide-y divide-slate-100">
            @forelse ($data['isu_terbuka'] as $isu)
                <li class="py-2">
                    <p>{{ \Illuminate\Support\Str::limit($isu['uraian'], 220) }}</p>
                    <p class="label mt-1">
                        PIC: {{ $isu['pic_nama'] ?? 'belum ditetapkan' }} ·
                        Tenggat: <span @class(['font-semibold text-red-700' => $isu['lewat_tenggat']])>{{ $isu['tenggat'] ?? 'belum ditetapkan' }}{{ $isu['lewat_tenggat'] ? ' (lewat tenggat)' : '' }}</span>
                    </p>
                </li>
            @empty
                <li class="py-2 text-slate-500">Tidak ada isu terbuka.</li>
            @endforelse
        </ul>
    </section>

    <section class="kartu col-span-12 md:col-span-6" aria-labelledby="h-audit">
        <h3 id="h-audit" class="judul-panel mb-3">Jejak Audit</h3>
        @include('proyek.tab._riwayat', ['riwayat' => $data['jejak_audit'], 'ringkas' => true])
    </section>

    {{-- Peringatan Dini (EWS 4 level) & KPI Waktu (konsep §6.11.3, §6.12; docs/ews-kpi-waktu.md) --}}
    @if ($ews)
        @php($lv = config('psn_dashboard.ews.level'))
        @php($w = $ews['waktu'])
        @php($ms = $ews['milestone'])
        @php($nadaWaktu = ['SELESAI' => 'ON_TRACK', 'SESUAI' => 'ON_TRACK', 'MUNDUR' => 'BERISIKO', 'LEWAT_TARGET' => 'TERLAMBAT'][$w['kode']] ?? 'TANPA_DATA')
        @php($nadaMs = ['SELESAI' => 'ON_TRACK', 'PROSES' => 'BERISIKO'])
        @php($labelMs = config('psn_dashboard.evaluasi_status.status_milestone'))
        <section id="h-ews" class="kartu col-span-12 scroll-mt-24" aria-labelledby="h-ews-judul">
            <div class="mb-3 flex flex-wrap items-center gap-2">
                <h3 id="h-ews-judul" class="judul-panel mr-auto">Peringatan Dini (EWS) &amp; KPI Waktu</h3>
                <span class="label">Cut-off {{ $header['cutoff'] }}</span>
            </div>
            <div class="grid grid-cols-12 gap-6">
                <div class="col-span-12 lg:col-span-4">
                    <span class="badge-{{ $ews['level'] }} text-isi font-semibold"><span class="titik-{{ $ews['level'] }}"></span>Level {{ $lv[$ews['level']]['label'] }}</span>
                    <p class="label mt-1">{{ $lv[$ews['level']]['kondisi'] }} → tindakan: <b>{{ $lv[$ews['level']]['tindakan'] }}</b></p>
                    <ul class="mt-3 space-y-1.5">
                        @forelse ($ews['alasan'] as $a)
                            <li class="flex items-start gap-2 text-isi"><span class="badge-{{ $a['level'] }} shrink-0 !py-0"><span class="titik-{{ $a['level'] }}"></span>{{ $lv[$a['level']]['label'] }}</span><span>{{ $a['label'] }}</span></li>
                        @empty
                            <li class="text-isi text-slate-600">Tidak ada aturan peringatan yang terpenuhi.</li>
                        @endforelse
                    </ul>
                </div>
                <dl class="col-span-12 grid grid-cols-2 content-start gap-x-6 gap-y-3 lg:col-span-4">
                    <div><dt class="label">Rencana selesai</dt><dd class="angka text-isi font-semibold">{{ $w['rencana_tahun'] ? 'Des '.$w['rencana_tahun'] : '–' }}</dd></div>
                    <div><dt class="label">Perkiraan selesai</dt><dd class="angka text-isi font-semibold">{{ $w['perkiraan'] ? \Illuminate\Support\Carbon::parse($w['perkiraan'].'-01')->translatedFormat('M Y') : '–' }}</dd>
                        @if ($w['perkiraan_sumber'])<dd class="label">{{ $w['perkiraan_sumber'] === 'EVALUASI' ? 'Evaluasi Status PSN (D3)' : 'Proyeksi laju progres fisik' }}</dd>@endif</div>
                    <div><dt class="label">Deviasi jadwal</dt><dd class="angka text-isi font-semibold">{{ $w['deviasi_bulan'] === null ? '–' : ($w['deviasi_bulan'] > 0 ? '+' : '').$w['deviasi_bulan'].' bulan' }}</dd></div>
                    <div><dt class="label">Status waktu</dt><dd><span class="badge-{{ $nadaWaktu }}"><span class="titik-{{ $nadaWaktu }}"></span>{{ $w['label'] }}</span></dd></div>
                    <div class="col-span-2"><dt class="label">Capaian milestone</dt>
                        <dd class="angka text-isi font-semibold">{{ $ms['total'] ? number_format($ms['persen'], 1, ',', '.').'% ('.$ms['selesai'].' dari '.$ms['total'].' selesai'.($ms['terlambat'] ? ', '.$ms['terlambat'].' terlambat' : '').')' : 'Belum ada isian milestone' }}</dd></div>
                </dl>
                <div class="col-span-12 lg:col-span-4">
                    <p class="label mb-1">Milestone (kertas kerja Evaluasi{{ $ms['tahun_rkp'] ? ' RKP '.$ms['tahun_rkp'] : '' }})</p>
                    @if ($ms['rincian'])
                        <ul class="divide-y divide-slate-100">
                            @foreach ($ms['rincian'] as $m)
                                <li class="flex items-center gap-2 py-1 text-label">
                                    <span class="min-w-0 flex-1 truncate" title="{{ $m['label'] }}">{{ $m['label'] }}</span>
                                    <span class="angka shrink-0 text-slate-500">{{ $m['tanggal'] ? \Illuminate\Support\Carbon::parse($m['tanggal'])->translatedFormat('j M Y') : '–' }}</span>
                                    @if ($m['terlambat'])
                                        <span class="badge-MERAH shrink-0 !py-0"><span class="titik-MERAH"></span>Terlambat</span>
                                    @else
                                        <span class="badge-{{ $nadaMs[$m['status']] ?? 'TANPA_DATA' }} shrink-0 !py-0"><span class="titik-{{ $nadaMs[$m['status']] ?? 'TANPA_DATA' }}"></span>{{ $labelMs[$m['status']] ?? $m['status'] }}</span>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    @else
                        <p class="text-isi text-slate-500">Belum ada isian milestone. Milestone diisi pada kertas kerja menu Evaluasi Status PSN.</p>
                    @endif
                </div>
            </div>
        </section>
    @endif
</div>
