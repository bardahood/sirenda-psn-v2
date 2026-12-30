{{-- Catatan PMO untuk pengusul di SIF: field_notes & attachment_reviews pada POST /{kode}/penilaian (ERD Integrasi 18 Des 2026). --}}
@use('App\Models\UsulanTinjauanLampiran')
@php
    $cfgSif = config('psn_dashboard.psi.sif');
    $bolehUbahSif = Gate::allows('update', $usulan);
    $catatanAda = $usulan->catatanIsian->keyBy('path');
    $pilihanPath = collect($cfgSif['catatan_isian'])->merge($catatanAda->keys()->diff(array_keys($cfgSif['catatan_isian']))->mapWithKeys(fn ($p) => [$p => $p]));
    $lampiranSif = $usulan->dokumen->whereNotNull('sif_lampiran_id')->values();
    $tinjauan = $usulan->tinjauanLampiran->keyBy('sif_lampiran_id');
    $inputSif = 'w-full rounded-lg border-slate-300 py-1 text-isi focus:border-aksen focus:ring-aksen';
    $barisAwal = $catatanAda->values()->map(fn ($c) => ['path' => $c->path, 'catatan' => $c->catatan])->all() ?: [['path' => '', 'catatan' => '']];
@endphp
<div class="mt-5 grid grid-cols-12 gap-5">
    <section class="kartu col-span-12 lg:col-span-7" aria-labelledby="h-catatan-sif" x-data="{ baris: @js(old('catatan', $barisAwal)) }">
        <h3 id="h-catatan-sif" class="judul-panel">Catatan per Isian untuk Pengusul</h3>
        <p class="label mb-3 font-normal text-slate-500">Catatan ini dikirim ke SIF sebagai <code>field_notes</code> bersama hasil penilaian, lalu tampil di isian terkait pada formulir pengusul. Maks. {{ number_format($cfgSif['catatan_maks'], 0, ',', '.') }} karakter per catatan.</p>
        <form method="POST" action="{{ route('perencanaan.catatan-isian', $usulan) }}">@csrf @method('PUT')
            <table class="w-full text-left text-isi">
                <thead class="text-label text-slate-600"><tr><th class="w-[34%] py-1 pr-2">Isian</th><th class="py-1 pr-2">Catatan</th><th class="w-8"></th></tr></thead>
                <tbody>
                    <template x-for="(b, i) in baris" :key="i">
                        <tr class="align-top">
                            <td class="py-1 pr-2">
                                <select :name="'catatan[' + i + '][path]'" x-model="b.path" class="{{ $inputSif }}" @disabled(! $bolehUbahSif) aria-label="Isian yang diberi catatan">
                                    <option value="">– pilih isian –</option>
                                    @foreach ($pilihanPath as $path => $label)<option value="{{ $path }}">{{ $label }}</option>@endforeach
                                </select>
                                <span class="mt-0.5 block font-mono text-[10px] text-slate-400" x-text="b.path"></span>
                            </td>
                            <td class="py-1 pr-2"><textarea :name="'catatan[' + i + '][catatan]'" x-model="b.catatan" rows="2" maxlength="{{ $cfgSif['catatan_maks'] }}" class="{{ $inputSif }}" @disabled(! $bolehUbahSif) aria-label="Catatan"></textarea></td>
                            <td class="py-1">@if ($bolehUbahSif)<button type="button" class="ikon-tombol" @click="baris.splice(i, 1)" aria-label="Hapus baris catatan">✕</button>@endif</td>
                        </tr>
                    </template>
                </tbody>
            </table>
            @if ($bolehUbahSif)
                <div class="mt-2 flex gap-2">
                    <button type="button" class="tombol-garis px-2.5 py-1 text-label" @click="baris.push({ path: '', catatan: '' })">+ Tambah catatan</button>
                    <button class="tombol-primer ml-auto">Simpan catatan</button>
                </div>
            @endif
        </form>
    </section>

    <section class="kartu col-span-12 lg:col-span-5" aria-labelledby="h-lampiran-sif">
        <h3 id="h-lampiran-sif" class="judul-panel">Tinjauan Lampiran</h3>
        <p class="label mb-3 font-normal text-slate-500">Status per lampiran dikirim ke SIF sebagai <code>attachment_reviews</code>. "Perlu perbaikan" meminta pengusul mengunggah ulang.</p>
        @if ($lampiranSif->isEmpty())
            <p class="text-slate-500">Tidak ada lampiran SIF pada usulan ini.</p>
        @else
            <form method="POST" action="{{ route('perencanaan.tinjauan-lampiran', $usulan) }}">@csrf @method('PUT')
                <ul class="space-y-2.5">
                    @foreach ($lampiranSif as $i => $d)
                        @php($t = $tinjauan[$d->sif_lampiran_id] ?? null)
                        @php($st = old("lampiran.$i.review_status", $t?->review_status ?? 'pending'))
                        <li class="rounded-lg border border-slate-200 p-2.5">
                            <input type="hidden" name="lampiran[{{ $i }}][id]" value="{{ $d->sif_lampiran_id }}">
                            <div class="flex items-center gap-2">
                                <span class="min-w-0 flex-1 truncate text-isi font-semibold text-slate-900" title="{{ $d->nama_berkas }}">{{ $d->judul ?: $d->nama_berkas }}</span>
                                @if ($d->review_status_sif)<span class="text-[11px] text-slate-500" title="Status tinjauan tercatat di SIF">SIF: {{ UsulanTinjauanLampiran::STATUS[$d->review_status_sif] ?? $d->review_status_sif }}</span>@endif
                                <a href="{{ route('perencanaan.dokumen', [$usulan, $d]) }}" target="_blank" rel="noopener noreferrer" class="text-label text-aksen-700 hover:underline">Buka ↗</a>
                            </div>
                            <div class="mt-1.5 grid grid-cols-[9.5rem_1fr] gap-2">
                                <select name="lampiran[{{ $i }}][review_status]" class="{{ $inputSif }}" @disabled(! $bolehUbahSif) aria-label="Status tinjauan {{ $d->judul }}">
                                    @foreach (UsulanTinjauanLampiran::STATUS as $k => $l)<option value="{{ $k }}" @selected($st === $k)>{{ $l }}</option>@endforeach
                                </select>
                                <input type="text" name="lampiran[{{ $i }}][review_note]" maxlength="{{ $cfgSif['catatan_maks'] }}" value="{{ old("lampiran.$i.review_note", $t?->review_note) }}" placeholder="Catatan (opsional)" class="{{ $inputSif }}" @disabled(! $bolehUbahSif) aria-label="Catatan tinjauan {{ $d->judul }}">
                            </div>
                        </li>
                    @endforeach
                </ul>
                @if ($bolehUbahSif)<div class="mt-2 text-right"><button class="tombol-primer">Simpan tinjauan</button></div>@endif
            </form>
        @endif
    </section>
</div>
