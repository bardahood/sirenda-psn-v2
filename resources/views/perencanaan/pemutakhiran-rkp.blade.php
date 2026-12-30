@use('App\Models\UsulanPsn')
@php
    $cfg = config('psn_dashboard.pemutakhiran_rkp');
    $bolehKelola = Gate::allows('kelola', UsulanPsn::class);
    $dapatUbah = $bolehKelola && $p && ! $p->isFinal();
    $tautan = fn (array $ubah) => route('perencanaan.rkp.index', array_filter(array_merge(['tahun' => $tahun], $filter, $ubah), fn ($v) => $v !== null && $v !== ''));
    $rp = fn ($v) => $v === null ? '–' : number_format($v / 1e12, 2, ',', '.');
@endphp
<x-app-layout judul="Pemutakhiran RKP {{ $tahun }}" subjudul="Daftar PSN otomatis: carry over PSN aktif + usulan baru direkomendasikan; dikoreksi PMO lalu ditetapkan FINAL (tanpa unggah atau input ulang)">
    <x-slot:aksi>
        @if ($daftarTahun->count() > 1)
            <form method="GET" class="flex items-center gap-1" x-data><label class="label" for="pilih-tahun">Tahun</label>
                <select id="pilih-tahun" name="tahun" @change="$el.form.submit()" class="rounded-lg border-slate-300 py-1 text-isi">
                    @foreach ($daftarTahun as $t)<option value="{{ $t }}" @selected($t == $tahun)>{{ $t }}</option>@endforeach
                </select></form>
        @endif
        @if ($p)<a href="{{ route('perencanaan.rkp.csv', $p) }}" class="tombol-garis py-1.5">Unduh CSV</a>@endif
        <a href="{{ route('perencanaan.index') }}" class="tombol-garis py-1.5">← Daftar usulan</a>
    </x-slot:aksi>

    <div class="mx-auto max-w-[1600px] space-y-4" x-data="pemutakhiranRkp(@js($ringkasan), @js(url('/perencanaan/pemutakhiran-rkp/item')))">
        @if (session('status'))<div class="rounded-kartu border border-green-200 bg-green-50 p-3 text-green-800" role="status">{{ session('status') }}</div>@endif
        @if ($errors->any())<div class="rounded-kartu border border-red-200 bg-red-50 p-3 text-red-800" role="alert">{{ implode(' ', $errors->all()) }}</div>@endif
        <div x-show="galat" x-cloak class="rounded-kartu border border-red-200 bg-red-50 p-3 text-red-800" role="alert" x-text="galat"></div>

        @if (! $p)
            <section class="kartu text-center text-slate-600">Daftar Pemutakhiran RKP {{ $tahun }} belum disusun oleh Tim Koordinasi/PMO.</section>
        @else
            <section class="kartu" aria-labelledby="h-ringkas">
                <div class="mb-3 flex flex-wrap items-center gap-2">
                    <h2 id="h-ringkas" class="judul-panel">{{ $p->judul }}</h2>
                    <span class="badge {{ $p->isFinal() ? 'bg-green-50 text-green-800 ring-green-600/40' : 'bg-sky-50 text-sky-900 ring-sky-600/40' }}">{{ $cfg['label_status'][$p->status] ?? $p->status }}</span>
                    @if ($p->dasar_hukum)<span class="label">Dasar: {{ $p->dasar_hukum }}</span>@endif
                    <span class="label ml-auto">Kandidat dihitung {{ $p->kandidat_diperbarui_at?->translatedFormat('j M Y H:i') ?? '–' }}@if ($p->ditetapkan_at) · ditetapkan {{ $p->ditetapkan_at->translatedFormat('j M Y H:i') }}@endif</span>
                </div>
                <div class="grid grid-cols-2 gap-3 md:grid-cols-5">
                    @foreach ([['total', 'PSN dalam daftar', 'text-aksen-700'], ['carry_over', 'Carry over', 'text-slate-800'], ['usulan_baru', 'Usulan baru', 'text-green-700'], ['dikecualikan', 'Tidak dimasukkan', 'text-slate-600'], ['koreksi', 'Dikoreksi PMO', 'text-slate-600']] as [$k, $l, $w])
                        <div class="rounded-xl border border-slate-200 p-3"><p class="label">{{ $l }}</p><p class="angka text-kpi font-bold {{ $w }}" x-text="angka(r.{{ $k }})">{{ $ringkasan[$k] }}</p></div>
                    @endforeach
                </div>
                <p class="label mt-2">Indikasi nilai PSN yang dimasukkan: Rp <b class="angka" x-text="triliun(r.nilai_rp)">{{ $rp($ringkasan['nilai_rp']) }}</b> T. Saran sistem: PSN kumulatif selesai dan PSN berindikasi Dikeluarkan (menu Evaluasi) tidak dicentang otomatis.</p>
                @if ($bolehKelola)
                    <div class="mt-3 flex flex-wrap items-end gap-2 border-t border-slate-100 pt-3">
                        @if (! $p->isFinal())
                            <form method="POST" action="{{ route('perencanaan.rkp.segarkan', $p) }}">@csrf
                                <button class="tombol-garis py-1.5" title="Hitung ulang dari data PSN & rekomendasi terbaru; koreksi PMO tidak ditimpa">Perbarui kandidat otomatis</button></form>
                            <form method="POST" action="{{ route('perencanaan.rkp.tetapkan', $p) }}" class="flex items-end gap-2" @submit="confirm('Tetapkan daftar ini FINAL? Koreksi berikutnya harus membuka kembali daftar.') || $event.preventDefault()">@csrf
                                <label class="block"><span class="label">Dasar hukum/dokumen (opsional)</span><input name="dasar_hukum" maxlength="255" value="{{ $p->dasar_hukum }}" placeholder="mis. Perpres …/2027" class="mt-1 w-64 rounded-lg border-slate-300 py-1 text-isi"></label>
                                <button class="tombol-primer py-1.5">Tetapkan FINAL</button></form>
                        @else
                            <form method="POST" action="{{ route('perencanaan.rkp.buka', $p) }}" @submit="confirm('Buka kembali daftar untuk dikoreksi?') || $event.preventDefault()">@csrf
                                <button class="tombol-garis py-1.5">Buka kembali (DRAFT)</button></form>
                        @endif
                    </div>
                @endif
            </section>

            <section class="kartu" aria-labelledby="h-daftar">
                <div class="mb-3 flex flex-wrap items-center gap-3">
                    <h2 id="h-daftar" class="judul-panel">Daftar PSN</h2>
                    @foreach ([null => 'Semua sumber', 'CARRY_OVER' => 'Carry over', 'USULAN_BARU' => 'Usulan baru'] as $k => $l)
                        <a href="{{ $tautan(['sumber' => $k ?: null]) }}" @class(['text-isi hover:underline', 'font-bold text-aksen-700' => ($filter['sumber'] ?? null) == $k])>{{ $l }}</a>
                    @endforeach
                    <span class="text-slate-300">|</span>
                    @foreach ([null => 'Semua', 'masuk' => 'Dimasukkan', 'tidak' => 'Tidak dimasukkan', 'koreksi' => 'Dikoreksi PMO'] as $k => $l)
                        <a href="{{ $tautan(['tampil' => $k ?: null]) }}" @class(['text-isi hover:underline', 'font-bold text-aksen-700' => ($filter['tampil'] ?? null) == $k])>{{ $l }}</a>
                    @endforeach
                    <form method="GET" class="ml-auto flex gap-1">
                        <input type="hidden" name="tahun" value="{{ $tahun }}">
                        @foreach (['sumber', 'tampil'] as $k)@if (! empty($filter[$k]))<input type="hidden" name="{{ $k }}" value="{{ $filter[$k] }}">@endif @endforeach
                        <input type="search" name="q" value="{{ $filter['q'] ?? '' }}" placeholder="Cari nama PSN" aria-label="Cari nama PSN" class="w-56 rounded-lg border-slate-300 py-1 text-isi">
                    </form>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[960px] text-left text-isi">
                        <thead class="border-b border-slate-200 text-label text-slate-600"><tr>
                            <th class="py-2 pr-3 text-right">No.</th><th class="py-2 pr-3">Masuk</th><th class="py-2 pr-3">Nama PSN</th><th class="py-2 pr-3">Sumber</th><th class="py-2 pr-3">Klaster</th>
                            <th class="py-2 pr-3 text-right">Nilai (Rp T)</th><th class="py-2 pr-3">Status / rekomendasi</th><th class="py-2 pr-3">Saran sistem</th><th class="py-2">Catatan PMO</th></tr></thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($baris as $i => $b)
                                <tr class="align-top" x-data="{ masuk: @js($b->dimasukkan), catatan: @js($b->catatan_pmo ?? ''), manual: @js($b->diubah_manual) }" :class="masuk ? '' : 'bg-slate-50 text-slate-500'">
                                    <td class="angka py-2 pr-3 text-right">{{ $i + 1 }}</td>
                                    <td class="py-2 pr-3">
                                        <input type="checkbox" class="rounded border-slate-300 text-aksen focus:ring-aksen" x-model="masuk" aria-label="Masukkan {{ $b->nama }}"
                                               @if (! $dapatUbah) disabled @endif @change="simpan({{ $b->id }}, masuk, null).then(x => { if (x) manual = x.item.diubah_manual; else masuk = !masuk })">
                                    </td>
                                    <td class="py-2 pr-3">
                                        @if ($b->psn_id)<a href="{{ url('/proyek/'.$b->psn_id) }}" class="hover:underline">{{ $b->nama }}</a>@elseif ($b->usulan_id)<a href="{{ route('perencanaan.show', $b->usulan_id) }}" class="hover:underline">{{ $b->nama }}</a>@else{{ $b->nama }}@endif
                                        @if (! $b->masih_kandidat)<span class="badge ml-1 bg-slate-100 text-slate-700 ring-slate-400/40" title="Tidak lagi memenuhi kriteria otomatis">Bukan kandidat lagi</span>@endif
                                        <span x-show="manual" x-cloak class="badge ml-1 bg-indigo-50 text-indigo-900 ring-indigo-600/40">Dikoreksi PMO</span>
                                    </td>
                                    <td class="py-2 pr-3"><span @class(['badge', 'bg-slate-100 text-slate-700 ring-slate-400/40' => $b->sumber === 'CARRY_OVER', 'bg-green-50 text-green-800 ring-green-600/40' => $b->sumber === 'USULAN_BARU'])>{{ $cfg['label_sumber'][$b->sumber] ?? $b->sumber }}</span></td>
                                    <td class="py-2 pr-3">{{ $b->klaster?->nama ?? '–' }}</td>
                                    <td class="angka py-2 pr-3 text-right">{{ $rp($b->nilai_rp) }}</td>
                                    <td class="py-2 pr-3">{{ $b->keterangan_status ?? '–' }}</td>
                                    <td class="py-2 pr-3"><span class="font-medium">{{ $b->saran_sistem ? 'Masuk' : 'Tidak' }}</span><span class="block text-[11px] text-slate-500">{{ $b->alasan_sistem }}</span></td>
                                    <td class="py-2">
                                        @if ($dapatUbah)
                                            <input type="text" maxlength="500" x-model="catatan" placeholder="Alasan koreksi" aria-label="Catatan PMO {{ $b->nama }}"
                                                   @change="simpan({{ $b->id }}, masuk, catatan).then(x => { if (x) manual = x.item.diubah_manual })" class="w-56 rounded-lg border-slate-300 py-1 text-label">
                                        @else
                                            <span class="text-label">{{ $b->catatan_pmo ?? '–' }}</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="9" class="py-6 text-center text-slate-500">Tidak ada baris untuk filter ini.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        @endif
    </div>

</x-app-layout>
