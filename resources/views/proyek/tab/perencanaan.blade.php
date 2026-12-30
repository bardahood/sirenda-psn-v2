@php
    $n = fn ($v, $d = 2) => $v === null ? '–' : rtrim(rtrim(number_format($v, $d, ',', '.'), '0'), ',');
    $cfgEv = config('psn_dashboard.evaluasi_status');
    $tabelSasaran = [
        ['h-indikator', 'Indikator Kinerja', $data['indikator'], 'Indikator', null],
        ['h-penerima', 'Penerima Manfaat', $data['penerima'], 'Penerima manfaat', null],
        ['h-trisula', 'Kontribusi Trisula Pembangunan', $data['trisula'], 'Indikator Trisula', 'kategori'],
    ];
@endphp
<div class="grid grid-cols-12 gap-6">
    {{-- Ringkasan & tautan terkait --}}
    <section class="kartu col-span-12 xl:col-span-8" aria-labelledby="h-target">
        <h3 id="h-target" class="judul-panel mb-3">Target Tahunan PSN</h3>
        @if ($data['target_tahunan'])
            <ol class="space-y-2">
                @foreach ($data['target_tahunan'] as $t)
                    <li class="flex gap-3 text-isi"><span class="badge h-fit shrink-0 bg-primer-50 text-primer ring-primer/30">{{ $t['tahun'] }}</span><span class="whitespace-pre-line">{{ $t['uraian'] }}</span></li>
                @endforeach
            </ol>
        @else
            <p class="text-slate-500">Target tahunan belum diisi di SIRENDA.</p>
        @endif
    </section>

    <section class="kartu col-span-12 xl:col-span-4" aria-labelledby="h-asal">
        <h3 id="h-asal" class="judul-panel mb-3">Asal Penetapan & Evaluasi</h3>
        <h4 class="label">Usulan PSN (Aplikasi Perencanaan Dit. PSI)</h4>
        @forelse ($data['usulan'] as $u)
            <div class="mt-1 rounded-lg border border-slate-200 p-2 text-isi">
                <p class="font-semibold">{{ $u['nama'] }}</p>
                <p class="label">RKP {{ $u['tahun_rkp'] }} · nilai akhir {{ $u['nilai_akhir'] !== null ? $n((float) $u['nilai_akhir'], 2) : '–' }}
                    · rekomendasi {{ $u['rekomendasi'] ? \Illuminate\Support\Str::of($u['rekomendasi'])->replace('_', ' ')->lower()->ucfirst() : 'belum' }}</p>
                @can('perencanaan.lihat')<a href="{{ route('perencanaan.show', $u['id']) }}" class="label text-aksen-700 hover:underline">Lihat penilaian usulan →</a>@endcan
            </div>
        @empty
            <p class="mt-1 text-slate-500">Tidak tercatat berasal dari usulan PSI (PSN ditetapkan sebelum alur usulan baru).</p>
        @endforelse
        <h4 class="label mt-4">Evaluasi keberlanjutan status RKP {{ $cfgEv['tahun_rkp'] }}</h4>
        @if ($data['evaluasi'])
            <p class="mt-1"><span class="badge-EV_{{ $data['evaluasi']['status_akhir'] }}"><span class="titik-EV_{{ $data['evaluasi']['status_akhir'] }}"></span>{{ $cfgEv['status'][$data['evaluasi']['status_akhir']] ?? $data['evaluasi']['status_akhir'] }}</span></p>
        @else
            <p class="mt-1 text-slate-500">Form Pengendalian belum diterima.</p>
        @endif
        @can('evaluasi.lihat')<a href="{{ route('evaluasi.show', $psn) }}" class="label mt-1 inline-block text-aksen-700 hover:underline">Buka evaluasi PSN →</a>@endcan
    </section>

    {{-- Indikator, penerima manfaat, trisula: baseline, target akhir, target/realisasi per tahun --}}
    @foreach ($tabelSasaran as [$id, $judul, $baris, $kolom, $kelompok])
        <section class="kartu col-span-12" aria-labelledby="{{ $id }}">
            <h3 id="{{ $id }}" class="judul-panel mb-3">{{ $judul }} <span class="label font-normal">({{ count($baris) }})</span></h3>
            @if ($baris)
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[1000px] text-left text-isi">
                        <thead class="border-b border-slate-200 text-label text-slate-600">
                            <tr>
                                @if ($kelompok)<th rowspan="2" class="py-2 pr-3">Kategori</th>@endif
                                <th rowspan="2" class="py-2 pr-3">{{ $kolom }}</th><th rowspan="2" class="py-2 pr-3">Satuan</th>
                                <th rowspan="2" class="py-2 pr-3 text-right">Baseline</th><th rowspan="2" class="py-2 pr-3 text-right">Target akhir</th>
                                @foreach ($data['tahun'] as $th)<th colspan="2" class="border-l border-slate-100 px-2 py-1 text-center">{{ $th }}</th>@endforeach
                                <th rowspan="2" class="py-2 pl-2 text-right">Capaian</th>
                            </tr>
                            <tr>@foreach ($data['tahun'] as $th)<th class="border-l border-slate-100 px-2 pb-1 text-right font-normal">T</th><th class="px-2 pb-1 text-right font-normal">R</th>@endforeach</tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($baris as $b)
                                <tr class="align-top">
                                    @if ($kelompok)<td class="py-2 pr-3 text-label">{{ $b['kategori'] }}</td>@endif
                                    <td class="max-w-[24rem] py-2 pr-3">{{ $b['uraian'] ?? '–' }}@if (! empty($b['kontribusi']))<span class="block text-label text-slate-500">{{ $b['kontribusi'] }}</span>@endif</td>
                                    <td class="py-2 pr-3">{{ $b['satuan'] ?? '–' }}</td>
                                    <td class="angka py-2 pr-3 text-right">{{ $n($b['baseline']) }}@if ($b['baseline_tahun'])<span class="block text-label text-slate-500">{{ $b['baseline_tahun'] }}</span>@endif</td>
                                    <td class="angka py-2 pr-3 text-right">{{ $n($b['target_akhir']) }}</td>
                                    @foreach ($data['tahun'] as $th)
                                        <td class="angka border-l border-slate-100 px-2 py-2 text-right">{{ $n($b['tahun'][$th]['target']) }}</td>
                                        <td class="angka px-2 py-2 text-right">{{ $n($b['tahun'][$th]['realisasi']) }}</td>
                                    @endforeach
                                    <td class="angka py-2 pl-2 text-right">{{ $n($b['capaian']) }}@if ($b['persen'] !== null)<span class="block text-label text-slate-500">{{ $n($b['persen'], 1) }}%</span>@endif</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <p class="label mt-2">T = target, R = realisasi per tahun. Capaian = capaian kumulatif terakhir terhadap target akhir.</p>
            @else
                <p class="text-slate-500">Belum diisi di SIRENDA.</p>
            @endif
        </section>
    @endforeach

    <section class="kartu col-span-12 lg:col-span-4" aria-labelledby="h-sdgs">
        <h3 id="h-sdgs" class="judul-panel mb-3">Kontribusi SDGs</h3>
        @forelse ($data['sdgs'] as $s)
            <p class="flex gap-2 text-isi"><span class="badge h-fit shrink-0 bg-slate-100 text-slate-700 ring-slate-400/40">{{ $s['kode'] }}</span><span>{{ $s['nama'] }}@if ($s['keterangan'])<span class="block text-label text-slate-500">{{ $s['keterangan'] }}</span>@endif</span></p>
        @empty
            <p class="text-slate-500">Belum diisi.</p>
        @endforelse
    </section>

    <section class="kartu col-span-12 lg:col-span-4" aria-labelledby="h-dukungan">
        <h3 id="h-dukungan" class="judul-panel mb-3">Dukungan yang Dibutuhkan</h3>
        @if ($data['dukungan'])
            <ul class="list-inside list-disc space-y-1 text-isi">@foreach ($data['dukungan'] as $d)<li class="whitespace-pre-line">{{ $d }}</li>@endforeach</ul>
        @else
            <p class="text-slate-500">Belum diisi.</p>
        @endif
    </section>

    <section class="kartu col-span-12 lg:col-span-4" aria-labelledby="h-fasilitas">
        <h3 id="h-fasilitas" class="judul-panel mb-3">Fasilitas Kemudahan yang Diterima</h3>
        @forelse ($data['fasilitas'] as $f)
            <p class="text-isi"><span class="font-semibold">{{ $f['nama'] }}</span> <span class="label">{{ $f['tahun'] ? implode(', ', $f['tahun']) : '' }}</span>
                @if ($f['keterangan'])<span class="block text-label text-slate-500">{{ $f['keterangan'] }}</span>@endif</p>
        @empty
            <p class="text-slate-500">Belum ada fasilitas tercatat.</p>
        @endforelse
    </section>

    {{-- KPI Dampak (konsep §6.11.6) & sampling penilaian manfaat terhadap Trisula (§6.11.5): satu isian per tahun --}}
    @php
        $cfgMd = config('psn_dashboard.manfaat_dampak');
        $bolehDampak = \App\Models\DampakPsn::bolehDiubah(auth()->user(), $psn->id);
        $inp = 'w-full rounded-lg border-slate-300 py-1.5 text-isi';
        $tahunPilihan = range((int) now()->year, (int) now()->year - $cfgMd['tahun_mundur']);
        $nadaNilai = ['TINGGI' => 'ON_TRACK', 'SEDANG' => 'BERISIKO', 'RENDAH' => 'TERLAMBAT'];
    @endphp
    <section id="h-dampak" class="kartu col-span-12 scroll-mt-24" aria-labelledby="h-dampak-judul" x-data="{ form: {{ $errors->hasAny(array_merge(['tahun', 'penilaian_manfaat', 'sumber', 'tenaga_kerja_konstruksi', 'tenaga_kerja_operasi'], array_keys($cfgMd['aspek']))) ? 'true' : 'false' }}, isi: @js(old() ?: ['tahun' => now()->year]) }">
        <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
            <h3 id="h-dampak-judul" class="judul-panel">Dampak Ekonomi &amp; Sosial <span class="label font-normal">({{ count($data['dampak']) }} tahun penilaian)</span></h3>
            @if ($bolehDampak)
                <button type="button" class="tombol-garis py-1.5" @click="form = !form; if (form) isi = { tahun: {{ now()->year }} }" x-text="form ? 'Tutup formulir' : '+ Isi dampak'"></button>
            @endif
        </div>
        @if (session('status'))<div class="mb-3 rounded-kartu border border-green-200 bg-green-50 p-3 text-green-800" role="status">{{ session('status') }}</div>@endif
        @if ($errors->any())<div class="mb-3 rounded-kartu border border-red-200 bg-red-50 p-3 text-red-800" role="alert"><ul class="list-inside list-disc">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif

        @if ($bolehDampak)
            <form x-show="form" x-cloak method="POST" action="{{ route('proyek.dampak.simpan', $psn->id) }}" class="mb-4 grid grid-cols-12 gap-3 rounded-lg border border-slate-200 bg-slate-50/60 p-3">
                @csrf @method('PUT')
                <p class="col-span-12 text-label text-slate-600">Satu isian per tahun penilaian. Menyimpan tahun yang sudah ada akan memperbarui isiannya.</p>
                <label class="col-span-6 lg:col-span-2"><span class="label">Tahun penilaian</span>
                    <select name="tahun" x-model.number="isi.tahun" class="{{ $inp }}">@foreach ($tahunPilihan as $t)<option value="{{ $t }}">{{ $t }}</option>@endforeach</select></label>
                <label class="col-span-6 lg:col-span-3"><span class="label">Hasil sampling penilaian manfaat (Trisula)</span>
                    <select name="penilaian_manfaat" x-model="isi.penilaian_manfaat" class="{{ $inp }}"><option value="">– Belum dinilai –</option>@foreach ($cfgMd['penilaian'] as $v => $l)<option value="{{ $v }}">{{ $l }}</option>@endforeach</select></label>
                <label class="col-span-6 lg:col-span-2"><span class="label">Tenaga kerja konstruksi (orang)</span><input type="number" min="0" name="tenaga_kerja_konstruksi" x-model="isi.tenaga_kerja_konstruksi" class="{{ $inp }}"></label>
                <label class="col-span-6 lg:col-span-2"><span class="label">Tenaga kerja operasi (orang)</span><input type="number" min="0" name="tenaga_kerja_operasi" x-model="isi.tenaga_kerja_operasi" class="{{ $inp }}"></label>
                <label class="col-span-12 lg:col-span-3"><span class="label">Sumber data/kajian</span><input name="sumber" maxlength="500" x-model="isi.sumber" class="{{ $inp }}" placeholder="mis. kunjungan lapangan Mei 2026"></label>
                @foreach ($cfgMd['aspek'] as $kolom => $label)
                    <label class="col-span-12 lg:col-span-6"><span class="label">{{ $label }}</span><textarea name="{{ $kolom }}" rows="3" maxlength="{{ $cfgMd['teks_maks'] }}" x-model="isi.{{ $kolom }}" class="{{ $inp }}"></textarea></label>
                @endforeach
                <div class="col-span-12 flex justify-end gap-2"><button type="button" class="tombol-garis" @click="form = false">Batal</button><button class="tombol-primer">Simpan dampak</button></div>
            </form>
        @endif

        @forelse ($data['dampak'] as $dp)
            <article class="border-t border-slate-100 py-3 first-of-type:border-t-0 first-of-type:pt-0">
                <div class="mb-2 flex flex-wrap items-center gap-2">
                    <b class="text-isi text-slate-900">Tahun {{ $dp->tahun }}</b>
                    @if ($dp->penilaian_manfaat)
                        <span class="badge badge-{{ $nadaNilai[$dp->penilaian_manfaat] ?? 'TANPA_DATA' }}"><span class="titik-{{ $nadaNilai[$dp->penilaian_manfaat] ?? 'TANPA_DATA' }}"></span>Penilaian manfaat: {{ $cfgMd['penilaian'][$dp->penilaian_manfaat] ?? $dp->penilaian_manfaat }}</span>
                    @else
                        <span class="badge badge-TANPA_DATA"><span class="titik-TANPA_DATA"></span>Penilaian manfaat: belum dinilai</span>
                    @endif
                    @if ($dp->tenaga_kerja_konstruksi !== null || $dp->tenaga_kerja_operasi !== null)
                        <span class="label">Tenaga kerja: {{ $dp->tenaga_kerja_konstruksi === null ? '–' : number_format($dp->tenaga_kerja_konstruksi, 0, ',', '.') }} konstruksi · {{ $dp->tenaga_kerja_operasi === null ? '–' : number_format($dp->tenaga_kerja_operasi, 0, ',', '.') }} operasi</span>
                    @endif
                    @if ($dp->sumber)<span class="label">Sumber: {{ $dp->sumber }}</span>@endif
                    @if ($bolehDampak)
                        <span class="ml-auto flex gap-2">
                            <button type="button" class="tombol-garis py-1" @click="form = true; isi = @js($dp->only(array_merge(['tahun', 'penilaian_manfaat', 'tenaga_kerja_konstruksi', 'tenaga_kerja_operasi', 'sumber'], array_keys($cfgMd['aspek'])))); $nextTick(() => $el.closest('section').scrollIntoView({ behavior: 'smooth' }))">Ubah</button>
                            <form method="POST" action="{{ route('proyek.dampak.hapus', [$psn->id, $dp->id]) }}" x-data @submit="confirm('Hapus isian dampak tahun {{ $dp->tahun }}?') || $event.preventDefault()">@csrf @method('DELETE')<button class="tombol-garis py-1">Hapus</button></form>
                        </span>
                    @endif
                </div>
                <dl class="grid grid-cols-1 gap-x-6 gap-y-2 md:grid-cols-2">
                    @foreach ($cfgMd['aspek'] as $kolom => $label)
                        <div><dt class="label">{{ $label }}</dt><dd class="whitespace-pre-line text-isi {{ $dp->{$kolom} ? 'text-slate-800' : 'text-slate-400' }}">{{ $dp->{$kolom} ?: 'Belum diisi' }}</dd></div>
                    @endforeach
                </dl>
            </article>
        @empty
            <p class="text-slate-500">Belum ada isian dampak. {{ $bolehDampak ? 'Klik "+ Isi dampak" untuk menambahkan.' : '' }}</p>
        @endforelse
    </section>
</div>
