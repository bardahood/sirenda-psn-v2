{{-- Formulir catat/ubah kunjungan lapangan (§6.16). --}}
@php
    $inp = 'w-full rounded-lg border-slate-300 py-1.5 text-isi';
    $maks = $cfg['teks_maks'];
    $v = fn ($kolom) => old($kolom, $k->{$kolom} instanceof \Carbon\CarbonInterface ? $k->{$kolom}->toDateString() : $k->{$kolom});
@endphp
<x-app-layout :judul="$k->exists ? 'Ubah Kunjungan Lapangan' : 'Catat Kunjungan Lapangan'">
    <div class="mx-auto max-w-[1200px] space-y-5">
        <nav class="text-label" aria-label="Remah roti">
            <a href="{{ route('lapangan.index') }}" class="text-aksen-700 hover:underline">Monitoring Lapangan</a> /
            @if ($k->exists)<a href="{{ route('lapangan.show', $k) }}" class="text-aksen-700 hover:underline">Kunjungan {{ $k->tanggal_kunjungan->translatedFormat('j M Y') }}</a> / Ubah @else Catat kunjungan @endif
        </nav>
        @if ($errors->any())
            <div class="rounded-kartu border border-red-200 bg-red-50 p-3 text-red-800" role="alert">
                <p class="font-semibold">Isian belum dapat disimpan:</p>
                <ul class="ml-5 list-disc">@foreach (array_unique($errors->all()) as $e)<li>{{ $e }}</li>@endforeach</ul>
            </div>
        @endif
        <form method="POST" action="{{ $k->exists ? route('lapangan.update', $k) : route('lapangan.store') }}" class="kartu grid grid-cols-12 gap-4">
            @csrf
            @if ($k->exists) @method('PUT') @endif
            <h2 class="judul-panel col-span-12">{{ $k->exists ? 'Ubah kunjungan lapangan' : 'Catat kunjungan lapangan' }}</h2>
            @if ($k->exists)
                <p class="col-span-12 text-isi">PSN: <b>{{ $k->psn?->kode_psn }} · {{ $k->psn?->nama }}</b></p>
            @else
                <label class="col-span-12 lg:col-span-8"><span class="label">PSN</span>
                    <select name="psn_id" required class="{{ $inp }}">
                        <option value="">– Pilih PSN –</option>
                        @foreach ($psnPilihan as $p)<option value="{{ $p->id }}" @selected((string) $v('psn_id') === (string) $p->id)>{{ $p->kode_psn }} · {{ $p->nama }}</option>@endforeach
                    </select></label>
            @endif
            <label class="col-span-6 lg:col-span-2"><span class="label">Tanggal kunjungan</span><input type="date" name="tanggal_kunjungan" required max="{{ now()->toDateString() }}" value="{{ $v('tanggal_kunjungan') }}" class="{{ $inp }}"></label>
            <label class="col-span-6 lg:col-span-2"><span class="label">Progres fisik di lapangan (%)</span><input type="number" step="0.01" min="0" max="100" name="progres_lapangan" value="{{ $v('progres_lapangan') }}" class="{{ $inp }}"></label>
            <label class="col-span-12 lg:col-span-6"><span class="label">Lokasi yang dikunjungi</span><input name="lokasi" required maxlength="500" value="{{ $v('lokasi') }}" class="{{ $inp }}" placeholder="mis. Seksi 3 KM 45, Kab. Batang"></label>
            <label class="col-span-12 lg:col-span-6"><span class="label">Tim kunjungan</span><input name="tim" required maxlength="2000" value="{{ $v('tim') }}" class="{{ $inp }}" placeholder="nama · instansi; pisahkan dengan titik koma"></label>
            <label class="col-span-12 lg:col-span-6"><span class="label">Kondisi aktual</span><textarea name="kondisi_aktual" rows="4" maxlength="{{ $maks }}" class="{{ $inp }}">{{ $v('kondisi_aktual') }}</textarea></label>
            <fieldset class="col-span-12 lg:col-span-6">
                <legend class="label">Hasil verifikasi terhadap data yang dilaporkan</legend>
                <div class="mt-1 space-y-1.5">
                    @foreach ($cfg['hasil_verifikasi'] as $kode => $h)
                        <label class="flex items-center gap-2"><input type="radio" name="hasil_verifikasi" value="{{ $kode }}" required @checked($v('hasil_verifikasi') === $kode)><span class="badge-{{ $h['nada'] }}"><span class="titik-{{ $h['nada'] }}"></span>{{ $h['label'] }}</span></label>
                    @endforeach
                </div>
            </fieldset>
            <label class="col-span-12 lg:col-span-4"><span class="label">Temuan</span><textarea name="temuan" rows="4" maxlength="{{ $maks }}" class="{{ $inp }}">{{ $v('temuan') }}</textarea></label>
            <label class="col-span-12 lg:col-span-4"><span class="label">Rekomendasi</span><textarea name="rekomendasi" rows="4" maxlength="{{ $maks }}" class="{{ $inp }}">{{ $v('rekomendasi') }}</textarea></label>
            <label class="col-span-12 lg:col-span-4"><span class="label">Tindak lanjut</span><textarea name="tindak_lanjut" rows="4" maxlength="{{ $maks }}" class="{{ $inp }}">{{ $v('tindak_lanjut') }}</textarea></label>
            <div class="col-span-12 flex justify-end gap-2">
                <a href="{{ $k->exists ? route('lapangan.show', $k) : route('lapangan.index') }}" class="tombol-garis">Batal</a>
                <button class="tombol-primer">Simpan kunjungan</button>
            </div>
        </form>
    </div>
</x-app-layout>
