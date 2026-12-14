@php
    use App\Services\GapAnalisisService;
    $persen = fn (?float $v) => $v === null ? '—' : number_format($v, 2, ',', '.').'%';
    $angka = fn (?float $v) => $v === null ? '—' : number_format($v, 2, ',', '.');
    $rp = fn (?float $v) => $v === null ? '—' : str_replace('Rp ', '', GapAnalisisService::rupiah($v));
    $n = fn ($v) => number_format((int) $v, 0, ',', '.');
    $kodeCutoff = $cutoff?->kode;
    $tautanPsn = fn (int $id) => route('evaluasi.gap.show', array_filter(['psn' => $id, 'cutoff' => $filter['cutoff'] ?? null]));
    $kelompok = fn ($hal) => $hal->getCollection()->groupBy(fn ($b) => $b['klaster'] ?? 'Tanpa klaster');
    $kelompokRo = $kelompok($halRo);
    $kelompokTrisula = $kelompok($halTrisula);
    $kolomTrisula = $cfg['trisula_kolom'];
    $th = 'px-2 py-2 text-left font-semibold';
    $thk = 'px-2 py-2 text-right font-semibold';
@endphp
<x-app-layout judul="Gap Analisis & Capaian Trisula" subjudul="Rasio target–realisasi Rincian Output, anggaran, dan indikator Trisula per PSN, beserta isian analisis gap">
    <x-slot:infoJudul>Cut-off {{ $cutoff?->tanggal_cutoff?->translatedFormat('j F Y') ?? '–' }} · {{ $n($ringkasan['psn']) }} PSN</x-slot:infoJudul>
    <x-slot:aksi>
        @if ($cutoff)<a href="{{ route('evaluasi.gap.ekspor', array_filter($filter)) }}" class="tombol-garis py-1.5">Unduh Excel</a>@endif
    </x-slot:aksi>

    <div class="mx-auto max-w-[1600px] space-y-5">
        @include('evaluasi._tab')

        @if (! $cutoff)
            <p class="kartu text-slate-600">Belum ada cut-off yang terbit. Gap analisis membaca angka dari snapshot cut-off terbit.</p>
        @else
            {{-- Ringkasan --}}
            <section aria-label="Ringkasan gap analisis" class="grid grid-cols-2 gap-3 lg:grid-cols-5">
                @foreach ([
                    ['Rasio RO portofolio', $persen($ringkasan['rasio_ro']), $n($ringkasan['psn_ro']).' PSN dengan RO berpasangan'],
                    ['Rasio anggaran portofolio', $persen($ringkasan['rasio_anggaran']), $n($ringkasan['psn_anggaran']).' PSN dengan rencana anggaran'],
                    ['PSN dengan gap besar', $n($ringkasan['gap_besar']), 'rasio RO atau anggaran < '.$cfg['ambang']['ringan_min'].'%'],
                    ['PSN berdata Trisula', $n($ringkasan['trisula_berdata']), 'tahun data '.$tahunTrisula],
                    ['Isian gap analisis', $n($ringkasan['terisi']).' / '.$n($ringkasan['psn']), 'PSN sudah dianalisis'],
                ] as [$judul, $nilai, $ket])
                    <div class="kartu p-4">
                        <p class="label">{{ $judul }}</p>
                        <p class="angka mt-1 text-[26px] font-bold leading-none text-slate-900">{{ $nilai }}</p>
                        <p class="mt-1 text-[12px] text-slate-500">{{ $ket }}</p>
                    </div>
                @endforeach
            </section>

            {{-- Filter --}}
            <form method="GET" class="kartu flex flex-wrap items-end gap-3 p-4">
                <label class="text-isi"><span class="label block">Cut-off</span>
                    <select name="cutoff" class="mt-1 rounded-lg border-slate-300 py-1.5 text-isi focus:border-aksen focus:ring-aksen">
                        @foreach ($daftarCutoff as $co)<option value="{{ $co->kode }}" @selected($co->kode === $kodeCutoff)>{{ $co->tanggal_cutoff->translatedFormat('F Y') }}</option>@endforeach
                    </select></label>
                <label class="text-isi"><span class="label block">Cari</span>
                    <input type="search" name="q" value="{{ $filter['q'] ?? '' }}" maxlength="100" class="mt-1 w-52 rounded-lg border-slate-300 py-1.5 text-isi focus:border-aksen focus:ring-aksen" placeholder="Nama atau kode PSN…"></label>
                @foreach ([
                    ['klaster', 'Klaster', $klaster->mapWithKeys(fn ($k) => [$k => $k])->all()],
                    ['gap', 'Kategori gap (RO/anggaran)', $cfg['kategori']],
                    ['isian', 'Isian analisis', ['SUDAH' => 'Sudah diisi', 'BELUM' => 'Belum diisi']],
                ] as [$nama, $label, $pilihan])
                    <label class="text-isi"><span class="label block">{{ $label }}</span>
                        <select name="{{ $nama }}" class="mt-1 max-w-[14rem] rounded-lg border-slate-300 py-1.5 text-isi focus:border-aksen focus:ring-aksen">
                            <option value="">Semua</option>
                            @foreach ($pilihan as $nilai => $teks)<option value="{{ $nilai }}" @selected((string) ($filter[$nama] ?? '') === (string) $nilai)>{{ $teks }}</option>@endforeach
                        </select></label>
                @endforeach
                <button class="tombol-primer py-1.5">Terapkan</button>
                <a href="{{ route('evaluasi.gap') }}" class="tombol-garis py-1.5">Atur ulang</a>
            </form>

            {{-- Tabel A: RO & anggaran --}}
            <section class="kartu" aria-labelledby="h-gap-ro">
                <div class="flex flex-wrap items-baseline justify-between gap-2">
                    <h2 id="h-gap-ro" class="judul-panel">Tabel A. Gap Rincian Output dan Anggaran</h2>
                    <a href="#h-gap-tr" class="text-[12.5px] font-semibold text-aksen-700 hover:underline">Lompat ke Tabel B. Capaian Trisula ↓</a>
                </div>
                <p class="label mt-1 font-normal text-slate-500">Target dan realisasi RO = jumlah volume output RO yang memiliki target positif dan realisasi (berpasangan) s.d. cut-off. Anggaran = rencana dan realisasi s.d. cut-off. Kategori: tercapai ≥ {{ $cfg['ambang']['tercapai_min'] }}%, gap ringan {{ $cfg['ambang']['ringan_min'] }}–&lt;{{ $cfg['ambang']['tercapai_min'] }}%, gap besar &lt; {{ $cfg['ambang']['ringan_min'] }}%, melampaui &gt; {{ $cfg['ambang']['lampau_min'] }}%.</p>
                <div class="mt-3 overflow-x-auto">
                    <table class="w-full min-w-[1100px] text-isi">
                        <thead class="bg-primer text-[12px] text-white">
                            <tr>
                                <th class="{{ $th }}">Kode PSN</th><th class="{{ $th }}">Proyek/Subproyek</th>
                                <th class="{{ $thk }}">Target RO</th><th class="{{ $thk }}">Realisasi RO</th><th class="{{ $thk }}">Rasio RO</th>
                                <th class="{{ $thk }}">Rencana Anggaran</th><th class="{{ $thk }}">Realisasi Anggaran</th><th class="{{ $thk }}">Rasio Anggaran</th>
                                <th class="{{ $th }}">Isian Gap Analisis</th>
                            </tr>
                        </thead>
                        @forelse ($kelompokRo as $nama => $grup)
                            <tbody class="divide-y divide-slate-100">
                                <tr class="bg-slate-100"><th colspan="9" class="px-2 py-1.5 text-left text-[12.5px] font-semibold text-slate-700">Klaster {{ $nama }}</th></tr>
                                @foreach ($grup as $b)
                                    <tr class="align-top hover:bg-slate-50">
                                        <td class="whitespace-nowrap px-2 py-2 font-medium">{{ $b['kode'] ?? '–' }}</td>
                                        <td class="px-2 py-2"><a href="{{ $tautanPsn($b['id']) }}" class="font-medium text-slate-900 hover:text-aksen hover:underline">{{ $b['nama'] }}</a>
                                            @if ($b['sub_proyek'])<span class="block text-[12px] text-slate-500">{{ $b['sub_proyek'] }}</span>@endif</td>
                                        <td class="angka px-2 py-2 text-right">{{ $angka($b['ro']['target']) }}</td>
                                        <td class="angka px-2 py-2 text-right">{{ $angka($b['ro']['realisasi']) }}</td>
                                        <td class="px-2 py-2 text-right"><span class="angka font-semibold">{{ $persen($b['ro']['rasio']) }}</span>
                                            <span class="mt-1 flex justify-end"><span class="badge-{{ $b['ro']['kategori'] }}"><span class="titik-{{ $b['ro']['kategori'] }}"></span>{{ $cfg['kategori'][$b['ro']['kategori']] }}</span></span></td>
                                        <td class="angka px-2 py-2 text-right">{{ $rp($b['anggaran']['rencana']) }}</td>
                                        <td class="angka px-2 py-2 text-right">{{ $rp($b['anggaran']['realisasi']) }}</td>
                                        <td class="px-2 py-2 text-right"><span class="angka font-semibold">{{ $persen($b['anggaran']['rasio']) }}</span>
                                            <span class="mt-1 flex justify-end"><span class="badge-{{ $b['anggaran']['kategori'] }}"><span class="titik-{{ $b['anggaran']['kategori'] }}"></span>{{ $cfg['kategori'][$b['anggaran']['kategori']] }}</span></span></td>
                                        <td class="px-2 py-2">
                                            @if ($b['terisi'])<span class="badge-HIJAU"><span class="titik-HIJAU"></span>Sudah diisi</span>
                                            @else<span class="badge-BELUM"><span class="titik-BELUM"></span>Belum diisi</span>@endif
                                            <a href="{{ $tautanPsn($b['id']) }}" class="mt-1 block text-[12.5px] font-semibold text-aksen-700 hover:underline">{{ $b['terisi'] ? 'Lihat / ubah' : 'Isi analisis' }}<span class="sr-only"> {{ $b['nama'] }}</span></a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        @empty
                            <tbody><tr><td colspan="9" class="px-2 py-6 text-center text-slate-500">Tidak ada PSN yang sesuai filter.</td></tr></tbody>
                        @endforelse
                    </table>
                </div>
                @if ($halRo->hasPages())<div class="mt-3">{{ $halRo->links() }}</div>@endif
            </section>

            {{-- Tabel B: Trisula --}}
            <section class="kartu" aria-labelledby="h-gap-tr">
                <h2 id="h-gap-tr" class="judul-panel">Tabel B. Rasio Capaian Indikator Trisula <span class="label font-normal">tahun data {{ $tahunTrisula }}</span></h2>
                <p class="label mt-1 font-normal text-slate-500">Pertumbuhan ekonomi direpresentasikan oleh CAPEX dan OPEX APBN maupun non-APBN; pengentasan kemiskinan oleh indikator kemiskinan domestik dan asing; pembangunan manusia oleh indikator SDM. Rasio = rata-rata realisasi ÷ target tahunan indikator pada kolom tersebut. Kolom tanpa target positif dan realisasi yang dapat dipasangkan tidak dihitung (—).</p>
                <div class="mt-3 overflow-x-auto">
                    <table class="w-full min-w-[1100px] text-isi">
                        <thead class="bg-primer text-[12px] text-white">
                            <tr>
                                <th class="{{ $th }}">Kode PSN</th><th class="{{ $th }}">Proyek/Subproyek</th>
                                @foreach ($kolomTrisula as $label)<th class="{{ $thk }}">{{ $label }}</th>@endforeach
                                <th class="{{ $thk }}">Indikator berdata</th>
                            </tr>
                        </thead>
                        @forelse ($kelompokTrisula as $nama => $grup)
                            <tbody class="divide-y divide-slate-100">
                                <tr class="bg-slate-100"><th colspan="{{ count($kolomTrisula) + 3 }}" class="px-2 py-1.5 text-left text-[12.5px] font-semibold text-slate-700">Klaster {{ $nama }}</th></tr>
                                @foreach ($grup as $b)
                                    <tr class="align-top hover:bg-slate-50">
                                        <td class="whitespace-nowrap px-2 py-2 font-medium">{{ $b['kode'] ?? '–' }}</td>
                                        <td class="px-2 py-2"><a href="{{ $tautanPsn($b['id']) }}#h-trisula" class="font-medium text-slate-900 hover:text-aksen hover:underline">{{ $b['nama'] }}</a></td>
                                        @foreach ($kolomTrisula as $k => $label)
                                            @php($r = $b['trisula']['kolom'][$k])
                                            <td class="angka px-2 py-2 text-right" @if ($r !== null) title="{{ $label }}: {{ $cfg['kategori'][app(GapAnalisisService::class)->kategori($r)] }}" @endif>{{ $persen($r) }}</td>
                                        @endforeach
                                        <td class="angka px-2 py-2 text-right text-slate-600">{{ $b['trisula']['berdata'] }} / {{ $b['trisula']['jumlah'] }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        @empty
                            <tbody><tr><td colspan="{{ count($kolomTrisula) + 3 }}" class="px-2 py-6 text-center text-slate-500">Tidak ada PSN yang sesuai filter.</td></tr></tbody>
                        @endforelse
                    </table>
                </div>
                @if ($halTrisula->hasPages())<div class="mt-3">{{ $halTrisula->links() }}</div>@endif
            </section>
        @endif
    </div>
</x-app-layout>
