@use('App\Enums\Rekomendasi')
@use('App\Services\AlurUsulan')
@php
    $tautanFilter = fn (array $ubah) => route('perencanaan.index', array_filter(array_merge($filter, $ubah), fn ($v) => $v !== null && $v !== ''));
    $urutanAlur = ['DITERIMA', 'PENILAIAN', 'DINILAI', 'PLENO', 'REKOMENDASI', 'TERKIRIM'];
@endphp
<x-app-layout judul="Perencanaan & Penilaian Usulan PSN" subjudul="Usulan dari aplikasi PSI dan input SIRENDA: penilaian, pleno, rekomendasi, dan pengiriman hasil">
    <x-slot:aksi>
        @can('kelola', App\Models\UsulanPsn::class)
            <form method="POST" action="{{ route('perencanaan.sinkron-psi') }}" x-data="{ proses: false }" @submit="proses = true">@csrf
                <button class="tombol-garis py-1.5" :disabled="proses" title="Ambil usulan berstatus submitted/under review dari aplikasi PSI (SIF)">
                    <span x-text="proses ? 'Mengambil…' : 'Ambil usulan dari PSI'">Ambil usulan dari PSI</span></button>
            </form>
        @endcan
        @can('kelola', App\Models\UsulanPsn::class)
            <div class="relative" x-data="{ buka: false }" @keydown.escape="buka = false">
                <button type="button" class="tombol-garis py-1.5" @click="buka = !buka" :aria-expanded="buka">Impor Lembar Monitoring</button>
                <form x-show="buka" x-cloak @click.outside="buka = false" method="POST" action="{{ route('perencanaan.impor-monitoring') }}" enctype="multipart/form-data"
                      class="absolute right-0 z-30 mt-1 w-80 space-y-2 rounded-xl border border-slate-200 bg-white p-4 text-isi shadow-lg" x-data="{ proses: false }" @submit="proses = true">@csrf
                    <p class="font-semibold text-slate-800">Lembar Monitoring Penilaian Proyek PSN (.xlsx)</p>
                    <p class="label">Sheet "Monitoring Sheet". Baris yang sudah ada diperbarui; usulan CONTOH dan usulan lama psn_2027 yang tidak ada di lembar dibuang.</p>
                    <input type="file" name="berkas" accept=".xlsx" required class="block w-full text-label">
                    <label class="flex items-center gap-2 text-label"><input type="checkbox" name="uji" value="1" class="rounded border-slate-300 text-aksen"> Uji dulu (tidak disimpan)</label>
                    <button class="tombol-primer w-full py-1.5" :disabled="proses" x-text="proses ? 'Memproses…' : 'Impor'">Impor</button>
                </form>
            </div>
        @endcan
        <a href="{{ route('perencanaan.pleno.index') }}" class="tombol-garis py-1.5">Sidang Pleno</a>
        <a href="{{ route('perencanaan.rkp.index') }}" class="tombol-garis py-1.5" title="Daftar PSN Pemutakhiran RKP: carry over + usulan baru direkomendasikan">Pemutakhiran RKP</a>
        @can('create', App\Models\UsulanPsn::class)
            <a href="{{ route('perencanaan.create') }}" class="tombol-primer py-1.5">+ Usulan manual</a>
        @endcan
    </x-slot:aksi>

    <div class="mx-auto max-w-[1600px] space-y-5">
        @if (session('status'))<div class="rounded-kartu border border-green-200 bg-green-50 p-3 text-green-800" role="status">{{ session('status') }}</div>@endif
        @if ($errors->any())<div class="rounded-kartu border border-red-200 bg-red-50 p-3 text-red-800" role="alert">{{ $errors->first() }}</div>@endif
        @if (session('peringatan_impor'))
            <details class="rounded-kartu border border-amber-200 bg-amber-50 p-3 text-amber-900">
                <summary class="cursor-pointer font-semibold">{{ count(session('peringatan_impor')) }} nilai pada lembar tidak terpetakan (isian asli tetap disimpan)</summary>
                <ul class="mt-2 list-inside list-disc text-label">@foreach (session('peringatan_impor') as $p)<li>{{ $p }}</li>@endforeach</ul>
            </details>
        @endif

        {{-- Lembar Monitoring Penilaian (tim perencanaan) --}}
        @if ($monitoring['total'])
            @php($lk = config('psn_dashboard.lembar_monitoring.label_kelompok'))
            <section class="kartu !p-4" aria-labelledby="h-monitoring">
                <div class="flex flex-wrap items-baseline gap-x-6 gap-y-2">
                    <h2 id="h-monitoring" class="judul-panel">Lembar Monitoring Penilaian <span class="label font-normal">{{ $monitoring['total'] }} usulan · diperbarui {{ \Illuminate\Support\Carbon::parse($monitoring['terakhir'])->translatedFormat('j M Y H:i') }}</span></h2>
                    @foreach ($lk as $k => $l)
                        <a href="{{ $tautanFilter(['kelompok' => ($filter['kelompok'] ?? null) === $k ? null : $k, 'page' => null]) }}" @class(['text-isi hover:underline', 'font-bold text-aksen-700' => ($filter['kelompok'] ?? null) === $k])>{{ $l }} <b class="angka">{{ $monitoring['kelompok'][$k] ?? 0 }}</b></a>
                    @endforeach
                    @foreach (App\Models\UsulanMonitoring::STATUS_PLENO as $k => $l)
                        <a href="{{ $tautanFilter(['pleno' => ($filter['pleno'] ?? null) === $k ? null : $k, 'page' => null]) }}" @class(['text-isi hover:underline', 'font-bold text-aksen-700' => ($filter['pleno'] ?? null) === $k])>{{ $l }} <b class="angka">{{ $monitoring['pleno'][$k] ?? 0 }}</b></a>
                    @endforeach
                    @foreach ([
                        ['mca', 'SELESAI', 'Penilaian MCA selesai', $monitoring['mca_selesai'], ''],
                        ['ku', 'GAGAL', 'Gagal kriteria utama', $monitoring['ku_gagal'], 'text-red-700'],
                        ['kunjungan', '1', 'Kunjungan lapangan', $monitoring['kunjungan'], ''],
                    ] as [$param, $nilai, $teks, $jumlah, $warna])
                        @php($aktif = (string) ($filter[$param] ?? '') === $nilai)
                        <a href="{{ $tautanFilter([$param => $aktif ? null : $nilai, 'page' => null]) }}" aria-pressed="{{ $aktif ? 'true' : 'false' }}"
                           @class(['text-isi hover:underline', 'font-bold text-aksen-700' => $aktif])>{{ $teks }} <b @class(['angka', $warna])>{{ $jumlah }}</b></a>
                    @endforeach
                </div>
            </section>
        @endif

        {{-- Alur bisnis: jumlah usulan per tahap (klik untuk memfilter) --}}
        <section aria-labelledby="h-alur">
            <h2 id="h-alur" class="sr-only">Alur usulan</h2>
            <ol class="grid grid-cols-2 gap-3 md:grid-cols-3 xl:grid-cols-6">
                @foreach ($urutanAlur as $i => $kode)
                    @php($aktif = ($filter['tahap'] ?? null) === $kode)
                    <li>
                        <a href="{{ $tautanFilter(['tahap' => $aktif ? null : $kode, 'page' => null]) }}" aria-pressed="{{ $aktif ? 'true' : 'false' }}"
                           @class(['kartu relative block !p-4 transition hover:shadow-md', 'ring-2 ring-aksen' => $aktif])>
                            <span class="flex items-center gap-2">
                                <span class="flex h-6 w-6 items-center justify-center rounded-full bg-primer text-[11px] font-bold text-white">{{ $i + 1 }}</span>
                                <span class="badge-ALUR_{{ $kode }}"><span class="titik-ALUR_{{ $kode }}"></span>{{ AlurUsulan::TAHAP[$kode] }}</span>
                            </span>
                            <span class="angka mt-2 block text-[26px] font-bold leading-8 text-slate-900">{{ number_format($rekap[$kode] ?? 0, 0, ',', '.') }}</span>
                            <span class="block text-[11px] text-slate-500">
                                @switch($kode)
                                    @case('DITERIMA') belum dinilai @break
                                    @case('PENILAIAN') penilaian masih draf @break
                                    @case('DINILAI') siap dibahas pleno @break
                                    @case('PLENO') menunggu rekomendasi @break
                                    @case('REKOMENDASI') siap dikirim ke PSI @break
                                    @case('TERKIRIM') hasil diterima PSI @break
                                @endswitch
                            </span>
                        </a>
                    </li>
                @endforeach
            </ol>
            @if ($rekap['DITARIK'] ?? 0)
                <p class="mt-2 text-label"><a href="{{ $tautanFilter(['tahap' => 'DITARIK', 'page' => null]) }}" class="text-red-700 hover:underline">{{ $rekap['DITARIK'] }} usulan ditarik pengusul</a></p>
            @endif
            @if ($tanpaKoordinat)
                <p class="mt-2 flex flex-wrap items-center gap-2 rounded-lg bg-amber-50 px-3 py-1.5 text-amber-900" role="status">
                    <span class="badge bg-amber-100 text-amber-900 ring-amber-600/40">Tanpa koordinat</span>
                    <span>{{ number_format($tanpaKoordinat, 0, ',', '.') }} usulan belum memiliki titik koordinat lokasi.</span>
                    @if (($filter['koordinat'] ?? null) === 'belum')
                        <a href="{{ $tautanFilter(['koordinat' => null, 'page' => null]) }}" class="font-semibold underline">Tampilkan semua</a>
                    @else
                        <a href="{{ $tautanFilter(['koordinat' => 'belum', 'page' => null]) }}" class="font-semibold underline">Tampilkan usulan tanpa koordinat</a>
                    @endif
                </p>
            @endif
        </section>

        {{-- Jalur kritis tahap perencanaan (notulensi serah terima butir 10) --}}
        @php($labelJkp = config('psn_dashboard.jalur_kritis_perencanaan.status_usulan'))
        <section class="kartu !p-4" aria-labelledby="h-jkp">
            <div class="flex flex-wrap items-center gap-x-5 gap-y-2">
                <h2 id="h-jkp" class="judul-panel">Jalur Kritis Perencanaan <span class="label font-normal">titik kesiapan pra-konstruksi · uji KU3 mulai ≤ {{ config('psn_dashboard.jalur_kritis_perencanaan.batas_mulai_tahun') }}</span></h2>
                @foreach ($labelJkp as $k => $l)
                    @php($aktif = ($filter['jalur'] ?? null) === $k)
                    <a href="{{ $tautanFilter(['jalur' => $aktif ? null : $k, 'page' => null]) }}" aria-pressed="{{ $aktif ? 'true' : 'false' }}"
                       @class(['inline-flex items-center gap-1.5 rounded-lg px-1.5 py-0.5 text-isi hover:bg-slate-50', 'ring-2 ring-aksen' => $aktif])>
                        <span class="badge-{{ $k }}"><span class="titik-{{ $k }}"></span>{{ $l }}</span><b class="angka">{{ $rekapJalur[$k] ?? 0 }}</b></a>
                @endforeach
            </div>
        </section>

        <section class="kartu" aria-labelledby="h-usulan">
            <form method="GET" class="mb-4 flex flex-wrap items-end gap-3">
                <h2 id="h-usulan" class="judul-panel mr-auto">Daftar Usulan PSN <span class="label font-normal">{{ $usulan->total() }} usulan · {{ $jumlahPsi }} dari aplikasi PSI</span></h2>
                @foreach (['tahap', 'mca', 'ku', 'kunjungan', 'jalur'] as $tersembunyi)
                    @isset($filter[$tersembunyi])<input type="hidden" name="{{ $tersembunyi }}" value="{{ $filter[$tersembunyi] }}">@endisset
                @endforeach
                <label class="text-isi"><span class="label block">Cari</span>
                    <input type="search" name="q" value="{{ $filter['q'] ?? '' }}" maxlength="100" class="mt-1 w-56 rounded-lg border-slate-300 py-1.5 text-isi focus:border-aksen focus:ring-aksen" placeholder="Nama usulan / pemrakarsa…">
                </label>
                @foreach ([
                    ['sumber', 'Sumber', collect(['PSI' => 'Aplikasi PSI', 'MANUAL' => 'Input SIRENDA'])],
                    ['tahun', 'Tahun RKP', $opsi['tahun']->mapWithKeys(fn ($t) => [$t => $t])],
                    ['klaster', 'Klaster', $opsi['klaster']],
                    ['status', 'Status penilaian', collect(['BELUM_DINILAI' => 'Belum dinilai', 'DRAFT' => 'Draf', 'FINAL' => 'Final'])],
                    ['rekomendasi', 'Rekomendasi sistem', collect(Rekomendasi::cases())->mapWithKeys(fn ($r) => [$r->value => $r->label()])],
                    ['kelompok', 'Kelompok lembar', collect(config('psn_dashboard.lembar_monitoring.label_kelompok'))],
                    ['kloter', 'Kloter', $opsi['kloter']->mapWithKeys(fn ($k) => [$k => $k])],
                    ['pleno', 'Status pleno', collect(App\Models\UsulanMonitoring::STATUS_PLENO)],
                ] as [$nama, $label, $pilihan])
                    <label class="text-isi"><span class="label block">{{ $label }}</span>
                        <select name="{{ $nama }}" class="mt-1 max-w-[14rem] rounded-lg border-slate-300 py-1.5 text-isi focus:border-aksen focus:ring-aksen">
                            <option value="">Semua</option>
                            @foreach ($pilihan as $nilai => $teks)<option value="{{ $nilai }}" @selected((string) ($filter[$nama] ?? '') === (string) $nilai)>{{ $teks }}</option>@endforeach
                        </select>
                    </label>
                @endforeach
                <button class="tombol-garis py-1.5">Terapkan</button>
                <a href="{{ route('perencanaan.index') }}" class="tombol-garis py-1.5">Reset</a>
            </form>

            <div class="overflow-x-auto">
                <table class="w-full min-w-[1500px] text-left text-isi">
                    <thead class="border-b border-slate-200 text-label text-slate-600">
                        <tr><th class="py-2 pr-3">Usulan</th><th class="py-2 pr-3">Sumber</th><th class="py-2 pr-3">Tahun</th><th class="py-2 pr-3">Klaster</th><th class="py-2 pr-3" title="Instansi pengusul; pemrakarsa (profil PSN SIF) ditampilkan bila berbeda">Pengusul / pemrakarsa</th><th class="py-2 pr-3 text-right" title="Nilai investasi usulan (profil PSN SIF)">Investasi (Rp miliar)</th><th class="py-2 pr-3">Kloter &amp; pleno</th><th class="py-2 pr-3 text-right" title="Nilai MCA hasil penilaian tim menurut Lembar Monitoring">MCA lembar</th><th class="py-2 pr-3 text-right">Nilai akhir</th><th class="py-2 pr-3">Rekomendasi</th><th class="py-2 pr-3">Jalur kritis</th><th class="py-2">Tahap alur</th></tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($usulan as $u)
                            @php($rekSistem = $u->rekomendasi ? Rekomendasi::tryFrom($u->rekomendasi) : null)
                            @php($rekResmi = $u->rekomendasiFinal ? Rekomendasi::tryFrom($u->rekomendasiFinal->rekomendasi) : null)
                            <tr class="align-top hover:bg-slate-50">
                                <td class="max-w-[24rem] py-2 pr-3">
                                    <a href="{{ route('perencanaan.show', $u) }}" class="font-medium text-aksen-700 hover:underline">{{ $u->nama }}</a>
                                    @if ($u->psn_id)<a href="{{ url('/proyek/'.$u->psn_id) }}" class="badge ml-1 bg-emerald-50 text-emerald-900 ring-emerald-700/40 hover:opacity-80" title="Usulan sudah ditautkan ke PSN; buka profile PSN">PSN</a>@endif
                                    @if ($u->perlu_tinjau_ulang)<span class="badge ml-1 bg-amber-50 text-amber-900 ring-amber-600/40" title="PSI mengirim versi baru setelah penilaian FINAL">Versi baru dari PSI</span>@endif
                                    @if (! $u->jml_titik)<a href="{{ route('perencanaan.show', [$u, 'tab' => 'lokasi']) }}#h-titik" class="badge ml-1 bg-amber-50 text-amber-900 ring-amber-600/40 hover:opacity-80" title="Titik koordinat lokasi belum ditetapkan">Tanpa koordinat</a>@endif
                                </td>
                                <td class="whitespace-nowrap py-2 pr-3">
                                    @if ($u->psi_id)<span class="badge bg-aksen-50 text-aksen-700 ring-aksen/30" title="ID PSI: {{ $u->psi_id }}">PSI</span>
                                        <span class="block text-[11px] text-slate-500">{{ $u->psi_id }}</span>
                                    @else<span class="badge bg-slate-100 text-slate-700 ring-slate-400/40">SIRENDA</span>@endif
                                </td>
                                <td class="py-2 pr-3">{{ $u->tahun_rkp }}</td>
                                <td class="max-w-[11rem] truncate py-2 pr-3" title="{{ $u->klaster?->nama }}">{{ $u->klaster?->nama ?? '–' }}</td>
                                @php($profil = is_string($u->psi_profil) ? (json_decode($u->psi_profil, true) ?: []) : [])
                                @php($pengusul = $u->pengusulInstansi?->nama ?? $u->pengusul_teks)
                                {{-- Pemrakarsa (profil_psn) hanya ditampilkan bila berbeda dari instansi pengusul, agar tidak berulang. --}}
                                @php($pemrakarsa = filled($profil['pemrakarsa'] ?? null) && ! \App\Models\UsulanPsi::instansiSama($profil['pemrakarsa'], $pengusul) ? $profil['pemrakarsa'] : null)
                                <td class="max-w-[14rem] py-2 pr-3" title="{{ collect([$pengusul ? 'Pengusul: '.$pengusul : null, $pemrakarsa ? 'Pemrakarsa: '.$pemrakarsa : (filled($profil['pemrakarsa'] ?? null) ? 'Pemrakarsa sama dengan pengusul' : null), ($profil['penanggung_jawab'] ?? null) ? 'Penanggung jawab: '.$profil['penanggung_jawab'] : null])->filter()->implode(' · ') }}">
                                    <span class="block truncate">{{ $pengusul ?? '–' }}</span>
                                    @if ($pemrakarsa)<span class="block truncate text-[11px] text-slate-500">Pemrakarsa: {{ $pemrakarsa }}</span>@endif
                                </td>
                                <td class="whitespace-nowrap py-2 pr-3 text-right"><span class="angka">{{ $u->nilai_investasi_rp !== null ? number_format($u->nilai_investasi_rp / 1e9, 2, ',', '.') : '–' }}</span>
                                    @if ($profil['sumber_pembiayaan_label'] ?? null)<span class="block text-[11px] text-slate-500">{{ $profil['sumber_pembiayaan_label'] }}</span>@endif</td>
                                <td class="whitespace-nowrap py-2 pr-3">
                                    @if ($u->mon_kloter || $u->mon_pleno)
                                        {{ $u->mon_kloter ?? '–' }}
                                        @if ($u->mon_pleno)<span @class(['badge ml-1', 'bg-green-50 text-green-800 ring-green-600/40' => $u->mon_pleno === 'SUDAH_PLENO', 'bg-amber-50 text-amber-900 ring-amber-600/40' => $u->mon_pleno !== 'SUDAH_PLENO'])>{{ App\Models\UsulanMonitoring::STATUS_PLENO[$u->mon_pleno] }}</span>@endif
                                        @if ($u->mon_kelompok === 'PENDING')<span class="badge ml-1 bg-slate-100 text-slate-700 ring-slate-400/40">Pending</span>@endif
                                        @if ($u->mon_pic)<span class="block text-[11px] text-slate-500">PIC {{ $u->mon_pic }}</span>@endif
                                    @else<span class="text-slate-400">–</span>@endif
                                </td>
                                <td class="angka whitespace-nowrap py-2 pr-3 text-right">
                                    @if ($u->mon_mca !== null){{ number_format($u->mon_mca, 2, ',', '.') }}%@else<span class="text-slate-400">–</span>@endif
                                    @if ($u->mon_ku === 'GAGAL')<span class="badge ml-1 bg-red-50 text-red-800 ring-red-600/40" title="Tidak lolos kriteria utama (gate)">Gagal KU</span>@endif
                                </td>
                                <td class="angka py-2 pr-3 text-right font-semibold">{{ $u->nilai_akhir !== null ? number_format($u->nilai_akhir, 2, ',', '.') : '–' }}</td>
                                <td class="py-2 pr-3">
                                    @if ($rekResmi)<span class="{{ $rekResmi->badge() }}" title="Rekomendasi resmi pasca pleno">{{ $rekResmi->label() }}</span><span class="block text-[11px] text-slate-500">resmi</span>
                                    @elseif ($rekSistem)<span class="{{ $rekSistem->badge() }}" title="Hasil hitung sistem dari skor">{{ $rekSistem->label() }}</span><span class="block text-[11px] text-slate-500">hitungan sistem</span>
                                    @else<span class="label">Belum dinilai</span>@endif
                                </td>
                                <td class="whitespace-nowrap py-2 pr-3"><a href="{{ route('perencanaan.show', [$u, 'tab' => 'jalur']) }}" class="hover:opacity-80" title="Buka jalur kritis perencanaan"><span class="badge-{{ $u->jkp }}"><span class="titik-{{ $u->jkp }}"></span>{{ $labelJkp[$u->jkp] ?? $u->jkp }}</span></a>
                                    @if ($u->jk_n)<span class="block text-[11px] text-slate-500">{{ (int) $u->jk_n }} titik{{ $u->jk_sisa ? ' · '.(int) $u->jk_sisa.' kritis belum selesai' : '' }}</span>@endif</td>
                                <td class="whitespace-nowrap py-2"><span class="badge-ALUR_{{ $u->tahap }}"><span class="titik-ALUR_{{ $u->tahap }}"></span>{{ AlurUsulan::label($u->tahap, $u->putaran ?? null) }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="12" class="py-8 text-center text-slate-600">Belum ada usulan yang sesuai.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="mt-4">{{ $usulan->links() }}</div>
        </section>
    </div>
</x-app-layout>
