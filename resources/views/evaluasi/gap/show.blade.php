@php
    use App\Services\GapAnalisisService;
    $persen = fn (?float $v) => $v === null ? '—' : number_format($v, 2, ',', '.').'%';
    $angka = fn ($v) => $v === null ? '—' : number_format((float) $v, 2, ',', '.');
    $e = $b['isian'];
    $input = 'mt-1 w-full rounded-lg border-slate-300 py-1.5 text-isi focus:border-aksen focus:ring-aksen disabled:bg-slate-50 disabled:text-slate-600';
    $badge = fn (string $k) => '<span class="badge-'.$k.'"><span class="titik-'.$k.'"></span>'.e($cfg['kategori'][$k]).'</span>';
    $kembali = route('evaluasi.gap', ['cutoff' => $cutoff->kode]);
    $pilihanKolom = ['OTOMATIS' => 'Otomatis'] + $cfg['trisula_kolom'] + ['ABAIKAN' => 'Tidak dihitung'];
@endphp
<x-app-layout :judul="$psn->nama" subjudul="Gap analisis & capaian Trisula · {{ $psn->kode_psn }}">
    <x-slot:infoJudul>Cut-off {{ $cutoff->tanggal_cutoff->translatedFormat('j F Y') }} · klaster {{ $b['klaster'] ?? '–' }}</x-slot:infoJudul>
    <x-slot:aksi>
        <a href="{{ $kembali }}" class="tombol-garis py-1.5">← Daftar gap analisis</a>
        <a href="{{ route('proyek.show', $psn) }}" class="tombol-garis py-1.5">Profil PSN</a>
    </x-slot:aksi>

    <div class="mx-auto max-w-[1400px] space-y-5">
        @include('evaluasi._tab')
        @if (session('status'))<div class="rounded-kartu border border-green-200 bg-green-50 p-3 text-green-800" role="status">{{ session('status') }}</div>@endif
        @if ($errors->any())<div class="rounded-kartu border border-red-200 bg-red-50 p-3 text-red-800" role="alert">{{ $errors->first() }}</div>@endif

        <form method="GET" class="flex flex-wrap items-end gap-2">
            <label class="text-isi"><span class="label block">Cut-off</span>
                <select name="cutoff" class="mt-1 rounded-lg border-slate-300 py-1.5 text-isi focus:border-aksen focus:ring-aksen">
                    @foreach ($daftarCutoff as $co)<option value="{{ $co->kode }}" @selected($co->id === $cutoff->id)>{{ $co->tanggal_cutoff->translatedFormat('F Y') }}</option>@endforeach
                </select></label>
            <button class="tombol-garis py-1.5">Tampilkan</button>
        </form>

        {{-- Ringkasan rasio --}}
        <section class="grid grid-cols-1 gap-3 md:grid-cols-3" aria-label="Ringkasan rasio">
            <div class="kartu p-4">
                <p class="label">Rasio Rincian Output</p>
                <p class="angka mt-1 text-[26px] font-bold leading-none">{{ $persen($b['ro']['rasio']) }}</p>
                <p class="mt-2">{!! $badge($b['ro']['kategori']) !!}</p>
                <p class="mt-2 text-[12px] text-slate-500">Realisasi {{ $angka($b['ro']['realisasi']) }} dari target {{ $angka($b['ro']['target']) }} · {{ $b['ro']['berpasangan'] }} dari {{ $b['ro']['jumlah'] }} RO berpasangan</p>
            </div>
            <div class="kartu p-4">
                <p class="label">Rasio Anggaran</p>
                <p class="angka mt-1 text-[26px] font-bold leading-none">{{ $persen($b['anggaran']['rasio']) }}</p>
                <p class="mt-2">{!! $badge($b['anggaran']['kategori']) !!}</p>
                <p class="mt-2 text-[12px] text-slate-500">Realisasi {{ GapAnalisisService::rupiah($b['anggaran']['realisasi']) }} dari rencana {{ GapAnalisisService::rupiah($b['anggaran']['rencana']) }} s.d. cut-off</p>
            </div>
            <div class="kartu p-4">
                <p class="label">Capaian Trisula (tahun {{ $b['trisula']['tahun'] }})</p>
                <dl class="mt-2 grid grid-cols-2 gap-x-3 gap-y-1 text-[12.5px]">
                    @foreach ($cfg['trisula_kolom'] as $k => $label)
                        <dt class="text-slate-600">{{ $label }}</dt><dd class="angka text-right font-semibold">{{ $persen($b['trisula']['kolom'][$k]) }}</dd>
                    @endforeach
                </dl>
            </div>
        </section>

        {{-- Rincian RO --}}
        <section class="kartu" aria-labelledby="h-ro">
            <h2 id="h-ro" class="judul-panel">Rincian Output s.d. Cut-off</h2>
            <p class="label mt-1 font-normal text-slate-500">RO tanpa target positif atau tanpa realisasi tidak dihitung dalam rasio.</p>
            <div class="mt-3 overflow-x-auto">
                <table class="w-full min-w-[760px] text-isi">
                    <thead class="border-b border-slate-200 text-label text-slate-500"><tr>
                        <th class="py-2 pr-3 text-left">Rincian Output</th><th class="py-2 pr-3 text-left">Satuan</th>
                        <th class="py-2 pr-3 text-right">Target</th><th class="py-2 pr-3 text-right">Realisasi</th><th class="py-2 pr-3 text-right">Rasio</th>
                        <th class="py-2 pr-3 text-right">Rencana anggaran</th><th class="py-2 text-right">Realisasi anggaran</th></tr></thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($ro as $r)
                            <tr class="align-top">
                                <td class="py-1.5 pr-3">{{ $r->nama }}@if ($r->is_critical_path) <span class="badge-KUNING"><span class="titik-KUNING"></span>Jalur kritis</span>@endif</td>
                                <td class="py-1.5 pr-3 text-slate-600">{{ $r->satuan_unit ?? '–' }}</td>
                                <td class="angka py-1.5 pr-3 text-right">{{ $angka($r->target_unit) }}</td>
                                <td class="angka py-1.5 pr-3 text-right">{{ $angka($r->realisasi_unit) }}</td>
                                <td class="angka py-1.5 pr-3 text-right {{ $r->berpasangan ? 'font-semibold' : 'text-slate-400' }}">{{ $r->berpasangan ? $persen($r->rasio) : 'tidak dihitung' }}</td>
                                <td class="angka py-1.5 pr-3 text-right">{{ GapAnalisisService::rupiah($r->rencana_anggaran_rp !== null ? (float) $r->rencana_anggaran_rp : null) }}</td>
                                <td class="angka py-1.5 text-right">{{ GapAnalisisService::rupiah($r->realisasi_anggaran_rp !== null ? (float) $r->realisasi_anggaran_rp : null) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="py-4 text-center text-slate-500">Tidak ada RO pada snapshot cut-off ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <form method="POST" action="{{ route('evaluasi.gap.simpan', $psn) }}" class="space-y-5"
              x-data="{ narasi: @js($narasi) }">
            @csrf @method('PUT')
            <input type="hidden" name="periode_cutoff_id" value="{{ $cutoff->id }}">

            {{-- Indikator Trisula --}}
            <section class="kartu" aria-labelledby="h-trisula">
                <h2 id="h-trisula" class="judul-panel">Indikator Trisula (tahun {{ $b['trisula']['tahun'] }})</h2>
                <p class="label mt-1 font-normal text-slate-500">Kolom ditentukan otomatis dari kategori (Kemiskinan / Pertumbuhan Ekonomi / SDM) dan kata kunci pada indikator. Bila tidak tepat, pilih kolom yang benar; koreksi berlaku untuk seluruh cut-off dan tetap tersimpan saat data disinkronkan ulang dari SIRENDA PEKS3.</p>
                <div class="mt-3 overflow-x-auto">
                    <table class="w-full min-w-[860px] text-isi">
                        <thead class="border-b border-slate-200 text-label text-slate-500"><tr>
                            <th class="py-2 pr-3 text-left">Kategori</th><th class="py-2 pr-3 text-left">Indikator</th><th class="py-2 pr-3 text-left">Satuan</th>
                            <th class="py-2 pr-3 text-right">Target</th><th class="py-2 pr-3 text-right">Realisasi</th><th class="py-2 pr-3 text-right">Rasio</th>
                            <th class="py-2 text-left">Kolom tabel Trisula</th></tr></thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($trisula as $t)
                                <tr class="align-top">
                                    <td class="py-1.5 pr-3 text-slate-600">{{ $t->kategori ?? 'Tanpa kategori' }}</td>
                                    <td class="py-1.5 pr-3">{{ $t->indikator ?: '–' }}@if ($t->kontribusi)<span class="block text-[12px] text-slate-500">{{ \Illuminate\Support\Str::limit($t->kontribusi, 160) }}</span>@endif</td>
                                    <td class="py-1.5 pr-3 text-slate-600">{{ $t->satuan ?? '–' }}</td>
                                    <td class="angka py-1.5 pr-3 text-right">{{ $angka($t->target) }}</td>
                                    <td class="angka py-1.5 pr-3 text-right">{{ $angka($t->realisasi) }}</td>
                                    <td class="angka py-1.5 pr-3 text-right {{ $t->rasio === null ? 'text-slate-400' : 'font-semibold' }}">{{ $t->rasio === null ? 'tidak dihitung' : $persen($t->rasio) }}</td>
                                    <td class="py-1.5">
                                        @if ($boleh && $t->legacy_id !== null)
                                            <label><span class="sr-only">Kolom Trisula untuk {{ $t->indikator }}</span>
                                                <select name="kolom[{{ $t->id }}]" class="w-full min-w-[12rem] rounded-lg border-slate-300 py-1 text-[12.5px] focus:border-aksen focus:ring-aksen">
                                                    @foreach ($pilihanKolom as $k => $l)
                                                        <option value="{{ $k }}" @selected(($t->koreksi ?? 'OTOMATIS') === $k)>{{ $k === 'OTOMATIS' ? 'Otomatis: '.($t->kolom_otomatis ? $cfg['trisula_kolom'][$t->kolom_otomatis] : 'tidak dihitung') : $l }}</option>
                                                    @endforeach
                                                </select></label>
                                        @else
                                            {{ $t->kolom ? $cfg['trisula_kolom'][$t->kolom] : 'Tidak dihitung' }}@if ($t->koreksi)<span class="block text-[11.5px] text-slate-500">dikoreksi</span>@endif
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="7" class="py-4 text-center text-slate-500">PSN ini belum memiliki indikator Trisula.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            {{-- Isian analisis --}}
            <section class="kartu" aria-labelledby="h-isian">
                <div class="flex flex-wrap items-baseline justify-between gap-2">
                    <h2 id="h-isian" class="judul-panel">Isian Gap Analisis</h2>
                    @if ($e)<p class="label font-normal">Terakhir diperbarui {{ $e->updated_at?->translatedFormat('j M Y H:i') }}{{ $e->user ? ' oleh '.$e->user->name : '' }}</p>@endif
                </div>
                @if ($boleh)<p class="label mt-1 font-normal text-slate-500">Tombol <em>Gunakan narasi otomatis</em> mengisi kolom dengan draf dari angka di atas; sunting sebelum menyimpan. Mengosongkan seluruh kolom lalu menyimpan akan menghapus isian cut-off ini.</p>@endif
                <div class="mt-4 grid grid-cols-1 gap-4 lg:grid-cols-2">
                    @foreach ($cfg['isian'] as $k => $label)
                        <div>
                            <div class="flex items-center justify-between gap-2">
                                <label for="isi-{{ $k }}" class="text-[13px] font-semibold text-slate-800">{{ $label }}</label>
                                @if ($boleh && isset($narasi[$k]))
                                    <button type="button" class="text-[12px] font-semibold text-aksen-700 hover:underline" @click="$refs['{{ $k }}'].value = narasi['{{ $k }}']">Gunakan narasi otomatis</button>
                                @endif
                            </div>
                            <textarea id="isi-{{ $k }}" name="{{ $k }}" x-ref="{{ $k }}" rows="4" maxlength="{{ $cfg['teks_maks'] }}" class="{{ $input }}" @disabled(! $boleh)
                                @if (isset($narasi[$k])) placeholder="{{ $narasi[$k] }}" @endif>{{ old($k, $e?->{$k}) }}</textarea>
                        </div>
                    @endforeach
                </div>
                @if ($boleh)
                    <div class="mt-4 flex justify-end"><button class="tombol-primer py-1.5">Simpan gap analisis</button></div>
                @else
                    <p class="mt-3 text-[12.5px] text-slate-500">Anda hanya dapat melihat isian ini.</p>
                @endif
            </section>
        </form>
    </div>
</x-app-layout>
