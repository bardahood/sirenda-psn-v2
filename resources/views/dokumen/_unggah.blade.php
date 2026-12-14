{{--
    Formulir unggah bukti dokumen PSN (§6.17).
    Parameter: $psnId, $tautan (['isu_id' => .., 'kunjungan_lapangan_id' => ..]), $jenisAwal, $aksiPilihan (id => label, opsional),
    $isuPilihan (id => label, opsional).
--}}
@php
    $cfgDok = config('psn_dashboard.dokumen');
    $inp = 'w-full rounded-lg border-slate-300 py-1.5 text-isi';
    $tautan = $tautan ?? [];
    $aksiPilihan = $aksiPilihan ?? collect();
    $isuPilihan = $isuPilihan ?? collect();
@endphp
<form method="POST" action="{{ route('proyek.dokumen.store', $psnId) }}" enctype="multipart/form-data" class="grid grid-cols-12 gap-3 rounded-lg border border-slate-200 bg-slate-50/60 p-3">
    @csrf
    @foreach ($tautan as $k => $v)
        @if ($v)<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endif
    @endforeach
    <label class="col-span-12 md:col-span-4"><span class="label">Jenis dokumen</span>
        <select name="jenis" class="{{ $inp }}" required>
            @foreach ($cfgDok['jenis'] as $v => $l)<option value="{{ $v }}" @selected(old('jenis', $jenisAwal ?? 'PENDUKUNG') === $v)>{{ $l }}</option>@endforeach
        </select></label>
    <label class="col-span-12 md:col-span-5"><span class="label">Judul</span><input name="judul" maxlength="255" required value="{{ old('judul') }}" class="{{ $inp }}" placeholder="mis. BA serah terima lahan Seksi 2"></label>
    <label class="col-span-12 md:col-span-3"><span class="label">Tanggal dokumen</span><input type="date" name="tanggal_dokumen" max="{{ now()->toDateString() }}" value="{{ old('tanggal_dokumen') }}" class="{{ $inp }}"></label>
    @if ($isuPilihan->isNotEmpty())
        <label class="col-span-12 md:col-span-6"><span class="label">Bukti untuk isu (opsional)</span>
            <select name="isu_id" class="{{ $inp }}"><option value="">– Tidak ditautkan –</option>@foreach ($isuPilihan as $id => $l)<option value="{{ $id }}" @selected((string) old('isu_id') === (string) $id)>{{ $l }}</option>@endforeach</select></label>
    @endif
    @if ($aksiPilihan->isNotEmpty())
        <label class="col-span-12 md:col-span-6"><span class="label">Bukti untuk aksi tindak lanjut (opsional)</span>
            <select name="isu_tindak_lanjut_id" class="{{ $inp }}"><option value="">– Isu secara umum –</option>@foreach ($aksiPilihan as $id => $l)<option value="{{ $id }}" @selected((string) old('isu_tindak_lanjut_id') === (string) $id)>{{ $l }}</option>@endforeach</select></label>
    @endif
    <label class="col-span-12 md:col-span-6"><span class="label">Berkas (maks. {{ $cfgDok['maks_berkas'] }} berkas @ {{ $cfgDok['maks_kb'] / 1024 }} MB; {{ implode(', ', $cfgDok['ekstensi']) }})</span>
        <input type="file" name="berkas[]" multiple accept="{{ collect($cfgDok['ekstensi'])->map(fn ($e) => '.'.$e)->implode(',') }}" class="block w-full text-isi file:mr-3 file:rounded-lg file:border-0 file:bg-aksen-50 file:px-3 file:py-1.5 file:text-aksen-700"></label>
    <label class="col-span-12 md:col-span-6"><span class="label">atau tautan dokumen (https://…)</span><input type="url" name="tautan" maxlength="500" value="{{ old('tautan') }}" class="{{ $inp }}" placeholder="https://"></label>
    <label class="col-span-12"><span class="label">Keterangan</span><textarea name="deskripsi" rows="2" maxlength="2000" class="{{ $inp }}">{{ old('deskripsi') }}</textarea></label>
    <div class="col-span-12 flex justify-end"><button class="tombol-primer">Unggah dokumen</button></div>
</form>
