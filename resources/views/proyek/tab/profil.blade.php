<div class="grid grid-cols-12 gap-6">
    <section class="kartu col-span-12 xl:col-span-7" aria-labelledby="h-gu">
        <h3 id="h-gu" class="judul-panel mb-3">Gambaran Umum</h3>
        <dl class="grid grid-cols-1 gap-x-6 gap-y-3 sm:grid-cols-2">
            @foreach ($data['gambaran_umum'] as $label => $nilai)
                <div><dt class="label">{{ $label }}</dt><dd class="mt-0.5 {{ $nilai === null ? 'text-slate-400' : '' }}">{{ $nilai ?? 'Belum diisi' }}</dd></div>
            @endforeach
        </dl>
        @foreach ($data['narasi'] as $label => $isi)
            <div class="mt-4 border-t border-slate-100 pt-3">
                <h4 class="label">{{ $label }}</h4>
                <p class="mt-1 whitespace-pre-line">{{ $isi }}</p>
            </div>
        @endforeach
    </section>

    <div class="col-span-12 space-y-6 xl:col-span-5">
        <section class="kartu" aria-labelledby="h-kl">
            <h3 id="h-kl" class="judul-panel mb-3">Kelembagaan</h3>
            <dl class="space-y-2">
                @forelse ($data['kelembagaan'] as $k)
                    <div><dt class="label">{{ $k['peran'] }}</dt><dd>{{ implode('; ', $k['nama']) }}</dd></div>
                @empty
                    <p class="text-slate-500">Belum ada data kelembagaan.</p>
                @endforelse
            </dl>
        </section>
        <section class="kartu" aria-labelledby="h-lok">
            <h3 id="h-lok" class="judul-panel mb-3">Lokasi, Pendanaan & Unit Pengampu</h3>
            @foreach (['Lokasi' => $data['lokasi'], 'Indikasi sumber pendanaan' => $data['sumber_dana'], 'Unit pengampu' => $data['unit_pengampu']] as $label => $daftar)
                <h4 class="label mt-3 first:mt-0">{{ $label }}</h4>
                @if ($daftar)
                    <ul class="mt-1 list-inside list-disc">@foreach ($daftar as $v)<li>{{ $v }}</li>@endforeach</ul>
                    @if ($label === 'Indikasi sumber pendanaan' && ($data['sumber_dana_catatan'] ?? null))<p class="mt-1 rounded bg-amber-50 px-2 py-1 text-[12px] text-amber-900" role="note">{{ $data['sumber_dana_catatan'] }}</p>@endif
                @else
                    <p class="mt-1 text-slate-500">Belum diisi.</p>
                @endif
            @endforeach
        </section>
    </div>

    {{-- Titik lokasi tingkat kabupaten/kota (konsep §6.10 & GIS): tampil di Peta Sebaran. --}}
    @php
        $inp = 'w-full rounded-lg border-slate-300 py-1.5 text-isi';
        $kolomTitik = ['nama', 'kabupaten_kode', 'lat', 'lng', 'keterangan'];
        $titikPeta = $data['titik']->map(fn ($t) => ['nama' => $t->nama, 'kab' => $t->kabupaten?->nama, 'lat' => $t->lat, 'lng' => $t->lng])->values();
    @endphp
    <section id="h-titik" class="kartu col-span-12 scroll-mt-24" aria-labelledby="h-titik-judul"
             x-data="petaTitik({ titik: @js($titikPeta), tileUrl: @js(config('psn_dashboard.peta.tile_url')), atribusi: @js(config('psn_dashboard.peta.tile_atribusi')), form: {{ $errors->hasAny($kolomTitik) ? 'true' : 'false' }}, isi: @js(old() ?: new \stdClass) })">
        <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
            <h3 id="h-titik-judul" class="judul-panel">Titik Lokasi Kabupaten/Kota <span class="label font-normal">({{ count($data['titik']) }})</span></h3>
            @if ($data['bolehTitik'])
                <button type="button" class="tombol-garis py-1.5" @click="bukaForm(null)" x-text="form ? 'Tutup formulir' : '+ Tambah titik'"></button>
            @endif
        </div>
        @if (session('status'))<div class="mb-3 rounded-kartu border border-green-200 bg-green-50 p-3 text-green-800" role="status">{{ session('status') }}</div>@endif
        @if ($errors->hasAny($kolomTitik))<div class="mb-3 rounded-kartu border border-red-200 bg-red-50 p-3 text-red-800" role="alert"><ul class="list-inside list-disc">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif
        <div class="grid grid-cols-12 gap-4">
            <div class="col-span-12 lg:col-span-5">
                <div x-ref="peta" class="h-[300px] rounded-lg bg-slate-100" role="img" aria-label="Peta titik lokasi PSN"></div>
                <p class="label mt-1" x-show="form" x-cloak>Klik peta untuk mengisi lintang dan bujur.</p>
            </div>
            <div class="col-span-12 lg:col-span-7">
                @if ($data['bolehTitik'])
                    <form x-show="form" x-cloak method="POST" :action="isi.id ? @js(url('/proyek/'.$psn->id.'/titik')) + '/' + isi.id : @js(route('proyek.titik.store', $psn->id))" class="mb-3 grid grid-cols-12 gap-3 rounded-lg border border-slate-200 bg-slate-50/60 p-3">
                        @csrf
                        <template x-if="isi.id"><input type="hidden" name="_method" value="PUT"></template>
                        <label class="col-span-12 md:col-span-6"><span class="label">Nama titik</span><input name="nama" required maxlength="255" x-model="isi.nama" class="{{ $inp }}" placeholder="mis. Bendung utama, Seksi 2, Dermaga"></label>
                        <label class="col-span-12 md:col-span-6"><span class="label">Kabupaten/kota</span>
                            <select name="kabupaten_kode" x-model="isi.kabupaten_kode" class="{{ $inp }}"><option value="">– Pilih kabupaten/kota –</option>@foreach ($data['kabPilihan'] as $kode => $nama)<option value="{{ $kode }}">{{ $nama }}</option>@endforeach</select></label>
                        <label class="col-span-6 md:col-span-3"><span class="label">Lintang (lat)</span><input name="lat" required type="number" step="0.0000001" min="-11.5" max="6.5" x-model="isi.lat" class="{{ $inp }}" placeholder="-6.2"></label>
                        <label class="col-span-6 md:col-span-3"><span class="label">Bujur (lng)</span><input name="lng" required type="number" step="0.0000001" min="94" max="141.5" x-model="isi.lng" class="{{ $inp }}" placeholder="106.8"></label>
                        <label class="col-span-12 md:col-span-6"><span class="label">Keterangan</span><input name="keterangan" maxlength="500" x-model="isi.keterangan" class="{{ $inp }}"></label>
                        <div class="col-span-12 flex justify-end gap-2"><button type="button" class="tombol-garis" @click="form = false">Batal</button><button class="tombol-primer">Simpan titik</button></div>
                    </form>
                @endif
                <table class="w-full text-left text-isi">
                    <thead class="border-b border-slate-200 text-label text-slate-600"><tr><th class="py-1.5 pr-3">Titik</th><th class="py-1.5 pr-3">Kabupaten/kota</th><th class="py-1.5 pr-3">Koordinat</th>@if ($data['bolehTitik'])<th class="py-1.5"></th>@endif</tr></thead>
                    <tbody class="divide-y divide-slate-100 align-top">
                        @forelse ($data['titik'] as $t)
                            <tr>
                                <td class="py-1.5 pr-3"><button type="button" class="text-left text-aksen-700 hover:underline" @click="fokus({{ $t->lat }}, {{ $t->lng }})">{{ $t->nama }}</button>@if ($t->keterangan)<p class="label">{{ $t->keterangan }}</p>@endif</td>
                                <td class="py-1.5 pr-3">{{ $t->kabupaten?->nama ?? '–' }}</td>
                                <td class="angka py-1.5 pr-3 text-label">{{ number_format($t->lat, 5, ',', '.') }}, {{ number_format($t->lng, 5, ',', '.') }}</td>
                                @if ($data['bolehTitik'])
                                    <td class="whitespace-nowrap py-1.5 text-right">
                                        <button type="button" class="tombol-garis py-1 text-label" @click="bukaForm(@js($t->only(['id', 'nama', 'kabupaten_kode', 'lat', 'lng', 'keterangan'])))">Ubah</button>
                                        <form method="POST" action="{{ route('proyek.titik.destroy', [$psn->id, $t->id]) }}" class="inline" x-data @submit="confirm('Hapus titik {{ addslashes($t->nama) }}?') || $event.preventDefault()">@csrf @method('DELETE')<button class="tombol-garis py-1 text-label">Hapus</button></form>
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr><td colspan="4" class="py-2 text-slate-500">Belum ada titik lokasi. {{ $data['bolehTitik'] ? 'Klik "+ Tambah titik" lalu klik peta atau isi koordinat.' : '' }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </section>

    <section class="kartu col-span-12" aria-labelledby="h-item">
        <h3 id="h-item" class="judul-panel mb-3">Isian Project Profile</h3>
        @forelse ($data['item_profil'] as $bagian => $isi)
            <details class="border-b border-slate-100 py-2 last:border-0" @if ($loop->first) open @endif>
                <summary class="cursor-pointer font-medium">{{ $bagian }} <span class="label">({{ count($isi) }})</span></summary>
                <ul class="mt-2 space-y-2 pl-4">
                    @foreach ($isi as $baris)<li class="whitespace-pre-line">{{ $baris }}</li>@endforeach
                </ul>
            </details>
        @empty
            <p class="text-slate-500">Belum ada isian Project Profile.</p>
        @endforelse
    </section>
</div>
