{{-- Debottlenecking satu isu: rantai Isu → Akar Masalah → Dampak → Rekomendasi → PIC → Target → Status → Penyelesaian, dan aksi tindak lanjut. --}}
@php
    $inp = 'w-full rounded-lg border-slate-300 py-1.5 text-isi disabled:bg-slate-50 disabled:text-slate-600';
    $kelasIsu = ['TERBUKA' => 'BERISIKO', 'PROSES' => 'DRAFT', 'SELESAI' => 'ON_TRACK'];
    $kelasAksi = ['RENCANA' => 'BELUM', 'PROSES' => 'DRAFT', 'SELESAI' => 'ON_TRACK', 'BATAL' => 'TANPA_DATA'];
    $terisi = collect($rantai)->where('terisi', true)->count();
    $ro = $bolehUbah ? '' : 'disabled';
@endphp
<x-app-layout judul="Debottlenecking Isu">
    <div class="mx-auto max-w-[1200px] space-y-5">
        <nav class="text-label" aria-label="Remah roti">
            <a :href="$store.filter.tautan('/risiko')" href="/risiko" class="text-aksen-700 hover:underline">Risiko, Isu & Regulasi</a> / Isu #{{ $isu->id }}
        </nav>

        <section class="kartu flex flex-wrap items-start gap-x-8 gap-y-3" aria-label="Ringkasan isu">
            <div class="mr-auto max-w-3xl">
                <p class="label">{{ $isu->psn?->kode_psn }} · <a href="{{ route('proyek.show', $isu->psn_id) }}" class="text-aksen-700 hover:underline">{{ $isu->psn?->nama }}</a></p>
                <h2 class="mt-1 text-panel font-bold text-primer">{{ $isu->uraian }}</h2>
                @if ($isu->kebutuhan_dukungan)<p class="label mt-1">Kebutuhan dukungan: {{ $isu->kebutuhan_dukungan }}</p>@endif
            </div>
            <div class="text-right">
                <span class="badge-{{ $kelasIsu[$isu->status] ?? 'TANPA_DATA' }}"><span class="titik-{{ $kelasIsu[$isu->status] ?? 'TANPA_DATA' }}"></span>{{ $statusIsu[$isu->status] ?? $isu->status }}</span>
                <p class="label mt-1">Kelengkapan debottlenecking {{ $terisi }}/{{ count($rantai) }}</p>
                @if ($isu->tanggal_selesai)<p class="label">Selesai {{ $isu->tanggal_selesai->translatedFormat('j M Y') }}</p>@endif
            </div>
        </section>

        @if (session('status'))<div class="rounded-kartu border border-green-200 bg-green-50 p-3 text-green-800" role="status">{{ session('status') }}</div>@endif
        @if ($errors->any())
            <div class="rounded-kartu border border-red-200 bg-red-50 p-3 text-red-800" role="alert">
                <p class="font-semibold">Isian belum dapat disimpan:</p>
                <ul class="ml-5 list-disc">@foreach (array_unique($errors->all()) as $e)<li>{{ $e }}</li>@endforeach</ul>
            </div>
        @endif

        {{-- Rantai debottlenecking --}}
        <section class="kartu" aria-labelledby="h-rantai">
            <h3 id="h-rantai" class="judul-panel mb-3">Alur Debottlenecking</h3>
            <ol class="grid grid-cols-2 gap-2 md:grid-cols-4 xl:grid-cols-8">
                @foreach ($rantai as $n => $l)
                    <li @class(['rounded-lg border p-2.5', 'border-green-300 bg-green-50/60' => $l['terisi'], 'border-dashed border-slate-300 bg-slate-50' => ! $l['terisi']])>
                        <p class="flex items-center gap-1.5 text-label font-semibold {{ $l['terisi'] ? 'text-green-800' : 'text-slate-500' }}">
                            <span aria-hidden="true">{{ $l['terisi'] ? '✓' : ($n + 1) }}</span>{{ $l['label'] }}
                            <span class="sr-only">{{ $l['terisi'] ? '(terisi)' : '(belum diisi)' }}</span>
                        </p>
                        <p class="mt-1 line-clamp-3 text-label text-slate-700" title="{{ $l['isi'] }}">{{ $l['isi'] ?: 'Belum diisi' }}</p>
                    </li>
                @endforeach
            </ol>
        </section>

        {{-- Analisis isu --}}
        <form method="POST" action="{{ route('isu.update', $isu) }}" class="kartu space-y-4" aria-labelledby="h-analisis">
            @csrf @method('PUT')
            <h3 id="h-analisis" class="judul-panel">Analisis Isu</h3>
            @unless ($bolehUbah)<p class="label">Anda hanya dapat melihat. Perubahan memerlukan izin Risiko tingkat Input pada PSN ini.</p>@endunless
            <div class="grid grid-cols-12 gap-4">
                <label class="col-span-12 lg:col-span-6"><span class="label">1. Isu (permasalahan)</span><textarea name="uraian" rows="3" maxlength="2000" required class="{{ $inp }}" {{ $ro }}>{{ old('uraian', $isu->uraian) }}</textarea></label>
                <label class="col-span-12 lg:col-span-6"><span class="label">Kebutuhan dukungan</span><textarea name="kebutuhan_dukungan" rows="3" maxlength="2000" class="{{ $inp }}" {{ $ro }}>{{ old('kebutuhan_dukungan', $isu->kebutuhan_dukungan) }}</textarea></label>
                <label class="col-span-12 lg:col-span-4"><span class="label">2. Akar masalah</span><textarea name="akar_masalah" rows="4" maxlength="2000" class="{{ $inp }}" {{ $ro }}>{{ old('akar_masalah', $isu->akar_masalah) }}</textarea></label>
                <label class="col-span-12 lg:col-span-4"><span class="label">3. Dampak terhadap PSN</span><textarea name="dampak" rows="4" maxlength="2000" class="{{ $inp }}" {{ $ro }}>{{ old('dampak', $isu->dampak) }}</textarea></label>
                <label class="col-span-12 lg:col-span-4"><span class="label">4. Rekomendasi penyelesaian</span><textarea name="rekomendasi" rows="4" maxlength="2000" class="{{ $inp }}" {{ $ro }}>{{ old('rekomendasi', $isu->rekomendasi) }}</textarea></label>
                <label class="col-span-12 sm:col-span-6 lg:col-span-3"><span class="label">5. PIC (nama/jabatan)</span><input name="pic_nama" value="{{ old('pic_nama', $isu->pic_nama) }}" maxlength="255" class="{{ $inp }}" {{ $ro }}></label>
                <label class="col-span-12 sm:col-span-6 lg:col-span-3"><span class="label">PIC (unit kerja)</span>
                    <select name="pic_unit_kerja_id" class="{{ $inp }}" {{ $ro }}>
                        <option value="">–</option>
                        @foreach ($unit as $id => $nama)<option value="{{ $id }}" @selected((string) old('pic_unit_kerja_id', $isu->pic_unit_kerja_id) === (string) $id)>{{ $nama }}</option>@endforeach
                    </select>
                </label>
                <label class="col-span-12 sm:col-span-6 lg:col-span-3"><span class="label">6. Target penyelesaian</span><input type="date" name="tenggat" value="{{ old('tenggat', $isu->tenggat?->toDateString()) }}" class="{{ $inp }}" {{ $ro }}></label>
                <label class="col-span-12 sm:col-span-6 lg:col-span-3"><span class="label">7. Status isu</span>
                    <select name="status" class="{{ $inp }}" {{ $ro }}>
                        @foreach ($statusIsu as $v => $l)<option value="{{ $v }}" @selected(old('status', $isu->status) === $v)>{{ $l }}</option>@endforeach
                    </select>
                </label>
                <label class="col-span-12"><span class="label">8. Penyelesaian (wajib diisi bila status Selesai)</span><textarea name="penyelesaian" rows="2" maxlength="2000" class="{{ $inp }}" {{ $ro }}>{{ old('penyelesaian', $isu->penyelesaian) }}</textarea></label>
            </div>
            @if ($isu->tindak_lanjut)<p class="label">Catatan tindak lanjut dari pengisian K/L: {{ $isu->tindak_lanjut }}</p>@endif
            @if ($bolehUbah)<div class="flex justify-end"><button class="tombol-primer">Simpan analisis</button></div>@endif
        </form>

        {{-- Aksi tindak lanjut --}}
        <section class="kartu" aria-labelledby="h-aksi">
            <h3 id="h-aksi" class="judul-panel mb-1">Aksi Tindak Lanjut</h3>
            <p class="label mb-3">Setiap aksi memiliki PIC, target, status, dan hasil. Aksi yang belum selesai dan melewati target ditandai merah.</p>
            @forelse ($isu->tindakLanjut as $t)
                <form method="POST" action="{{ route('isu.aksi.update', [$isu, $t]) }}" @class(['mb-3 grid grid-cols-12 gap-3 rounded-lg border p-3', 'border-red-300 bg-red-50/50' => $t->lewatTarget(), 'border-slate-200' => ! $t->lewatTarget()])>
                    @csrf @method('PUT')
                    <div class="col-span-12 flex flex-wrap items-center gap-2">
                        <span class="badge-{{ $kelasAksi[$t->status] ?? 'TANPA_DATA' }}"><span class="titik-{{ $kelasAksi[$t->status] ?? 'TANPA_DATA' }}"></span>{{ $statusAksi[$t->status] ?? $t->status }}</span>
                        @if ($t->lewatTarget())<span class="badge-TERLAMBAT"><span class="titik-TERLAMBAT"></span>Lewat target</span>@endif
                        @if ($t->tanggal_selesai)<span class="label">selesai {{ $t->tanggal_selesai->translatedFormat('j M Y') }}</span>@endif
                    </div>
                    <label class="col-span-12 lg:col-span-5"><span class="label">Aksi</span><textarea name="uraian" rows="2" maxlength="2000" required class="{{ $inp }}" {{ $ro }}>{{ $t->uraian }}</textarea></label>
                    <label class="col-span-6 lg:col-span-2"><span class="label">PIC</span><input name="pic_nama" value="{{ $t->pic_nama }}" maxlength="255" class="{{ $inp }}" {{ $ro }}></label>
                    <label class="col-span-6 lg:col-span-3"><span class="label">Unit PIC</span>
                        <select name="pic_unit_kerja_id" class="{{ $inp }}" {{ $ro }}><option value="">–</option>
                            @foreach ($unit as $id => $nama)<option value="{{ $id }}" @selected((string) $t->pic_unit_kerja_id === (string) $id)>{{ $nama }}</option>@endforeach
                        </select>
                    </label>
                    <label class="col-span-6 lg:col-span-2"><span class="label">Target</span><input type="date" name="target_tanggal" value="{{ $t->target_tanggal?->toDateString() }}" class="{{ $inp }}" {{ $ro }}></label>
                    <label class="col-span-6 lg:col-span-2"><span class="label">Status</span>
                        <select name="status" class="{{ $inp }}" {{ $ro }}>@foreach ($statusAksi as $v => $l)<option value="{{ $v }}" @selected($t->status === $v)>{{ $l }}</option>@endforeach</select>
                    </label>
                    <label class="col-span-12 lg:col-span-6"><span class="label">Hasil</span><textarea name="hasil" rows="1" maxlength="2000" class="{{ $inp }}" {{ $ro }}>{{ $t->hasil }}</textarea></label>
                    <label class="col-span-12 lg:col-span-4"><span class="label">Tautan bukti</span><input type="url" name="tautan_bukti" value="{{ $t->tautan_bukti }}" maxlength="500" class="{{ $inp }}" {{ $ro }}></label>
                    @if ($bolehUbah)
                        <div class="col-span-12 flex justify-end gap-2">
                            <button type="submit" form="hapus-aksi-{{ $t->id }}" class="tombol-garis py-1.5">Hapus</button>
                            <button class="tombol-primer py-1.5">Simpan aksi</button>
                        </div>
                    @elseif ($t->tautan_bukti)
                        <a href="{{ $t->tautan_bukti }}" target="_blank" rel="noopener" class="col-span-12 label text-aksen-700 hover:underline">Buka bukti</a>
                    @endif
                </form>
                @if ($bolehUbah)
                    <form id="hapus-aksi-{{ $t->id }}" method="POST" action="{{ route('isu.aksi.destroy', [$isu, $t]) }}" class="hidden" x-data @submit="confirm('Hapus aksi tindak lanjut ini?') || $event.preventDefault()">@csrf @method('DELETE')</form>
                @endif
            @empty
                <p class="mb-3 text-slate-500">Belum ada aksi tindak lanjut.</p>
            @endforelse

            @if ($bolehUbah)
                <details class="rounded-lg border border-slate-200 p-3" @if (old('target_tanggal') !== null || $errors->has('uraian')) open @endif>
                    <summary class="cursor-pointer font-semibold text-primer">+ Tambah aksi tindak lanjut</summary>
                    <form method="POST" action="{{ route('isu.aksi.store', $isu) }}" class="mt-3 grid grid-cols-12 gap-3">
                        @csrf
                        <label class="col-span-12 lg:col-span-5"><span class="label">Aksi</span><textarea name="uraian" rows="2" maxlength="2000" required class="{{ $inp }}"></textarea></label>
                        <label class="col-span-6 lg:col-span-2"><span class="label">PIC</span><input name="pic_nama" maxlength="255" class="{{ $inp }}"></label>
                        <label class="col-span-6 lg:col-span-3"><span class="label">Unit PIC</span>
                            <select name="pic_unit_kerja_id" class="{{ $inp }}"><option value="">–</option>@foreach ($unit as $id => $nama)<option value="{{ $id }}">{{ $nama }}</option>@endforeach</select>
                        </label>
                        <label class="col-span-6 lg:col-span-2"><span class="label">Target</span><input type="date" name="target_tanggal" class="{{ $inp }}"></label>
                        <label class="col-span-6 lg:col-span-2"><span class="label">Status</span>
                            <select name="status" class="{{ $inp }}">@foreach ($statusAksi as $v => $l)<option value="{{ $v }}">{{ $l }}</option>@endforeach</select>
                        </label>
                        <label class="col-span-12 lg:col-span-6"><span class="label">Hasil</span><textarea name="hasil" rows="1" maxlength="2000" class="{{ $inp }}"></textarea></label>
                        <label class="col-span-12 lg:col-span-4"><span class="label">Tautan bukti</span><input type="url" name="tautan_bukti" maxlength="500" class="{{ $inp }}"></label>
                        <div class="col-span-12 flex justify-end"><button class="tombol-primer py-1.5">Tambah aksi</button></div>
                    </form>
                </details>
            @endif
        </section>

        {{-- Bukti dokumen isu & aksi tindak lanjut, termasuk dokumentasi kunjungan lapangan asal temuan. --}}
        <section id="h-bukti" class="kartu scroll-mt-24" aria-labelledby="h-bukti-judul" x-data="{ form: {{ $errors->hasAny(['jenis', 'judul', 'berkas', 'berkas.*', 'tautan', 'isu_tindak_lanjut_id']) ? 'true' : 'false' }} }">
            <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                <h3 id="h-bukti-judul" class="judul-panel">Bukti Dokumen <span class="label font-normal">({{ $dokumen->count() }})</span></h3>
                @if ($bolehDokumen)<button type="button" class="tombol-garis py-1.5" @click="form = !form" x-text="form ? 'Tutup formulir' : '+ Unggah bukti'"></button>@endif
            </div>
            @if ($kunjungan->isNotEmpty())
                <p class="label mb-2">Berasal dari kunjungan lapangan:
                    @foreach ($kunjungan as $kj)@can('menu-lapangan')<a href="{{ route('lapangan.show', $kj) }}" class="text-aksen-700 hover:underline">@endcan{{ $kj->tanggal_kunjungan->translatedFormat('j M Y') }} · {{ \Illuminate\Support\Str::limit($kj->lokasi, 50) }}@can('menu-lapangan')</a>@endcan @if (! $loop->last), @endif @endforeach
                </p>
            @endif
            @if ($bolehDokumen)
                <div x-show="form" x-cloak class="mb-4">
                    @include('dokumen._unggah', ['psnId' => $isu->psn_id, 'tautan' => ['isu_id' => $isu->id], 'jenisAwal' => 'TINDAK_LANJUT',
                        'aksiPilihan' => $isu->tindakLanjut->mapWithKeys(fn ($t) => [$t->id => \Illuminate\Support\Str::limit($t->uraian, 90)])])
                </div>
            @endif
            @include('dokumen._daftar', ['dokumen' => $dokumen, 'bolehUbah' => $bolehDokumen, 'tampilTautan' => false])
        </section>
    </div>
</x-app-layout>
