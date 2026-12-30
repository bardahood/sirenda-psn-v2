{{-- Tab Lokasi & Koordinat (catatan 29 Des butir 8): titik/garis koordinat lokasi usulan, ditetapkan sejak pengusulan.
     Baris dari SIF diganti setiap sinkron; baris MANUAL dilengkapi di dashboard. --}}
@php
    $bolehUbah = auth()->user()->can('update', $usulan);
    $inp = 'w-full rounded-lg border-slate-300 py-1.5 text-isi';
    $kolom = ['jenis', 'nama', 'lat', 'lng', 'koordinat_teks', 'keterangan'];
    $lokasiPeta = $usulan->titik->map(fn ($t) => ['nama' => $t->nama, 'jenis' => $t->jenis, 'koordinat' => $t->koordinat])->values();
    $isiLama = old() ? array_intersect_key(old(), array_flip($kolom)) : new \stdClass;
    $cfgTitik = config('psn_dashboard.peta.titik');
@endphp
<section id="h-titik" class="kartu scroll-mt-24" aria-labelledby="h-titik-judul"
         x-data="petaUsulan({ lokasi: @js($lokasiPeta), tileUrl: @js(config('psn_dashboard.peta.tile_url')), atribusi: @js(config('psn_dashboard.peta.tile_atribusi')), form: {{ $errors->hasAny($kolom) ? 'true' : 'false' }}, isi: @js($isiLama) })">
    <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
        <div>
            <h3 id="h-titik-judul" class="judul-panel">Titik Koordinat Lokasi <span class="label font-normal">({{ $usulan->titik->count() }})</span></h3>
            <p class="label">Lokasi provinsi/kabupaten: {{ $usulan->lokasi->map(fn ($l) => trim(($l->kabupaten?->nama ? $l->kabupaten->nama.', ' : '').($l->provinsi?->nama ?? '')))->filter()->unique()->implode('; ') ?: '–' }}.
                Koordinat berupa titik, atau garis untuk proyek memanjang (jalan tol, rel, pipa).</p>
        </div>
        @if ($bolehUbah)
            <button type="button" class="tombol-garis py-1.5" @click="bukaForm(null)" x-text="form ? 'Tutup formulir' : '+ Tambah lokasi'"></button>
        @endif
    </div>
    @if (session('status'))<div class="mb-3 rounded-kartu border border-green-200 bg-green-50 p-3 text-green-800" role="status">{{ session('status') }}</div>@endif
    @if ($errors->hasAny($kolom))<div class="mb-3 rounded-kartu border border-red-200 bg-red-50 p-3 text-red-800" role="alert"><ul class="list-inside list-disc">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif
    @if ($usulan->titik->isEmpty())
        <p class="mb-3 rounded-lg bg-amber-50 px-3 py-2 text-amber-900" role="status"><span class="badge mr-1 bg-amber-100 text-amber-900 ring-amber-600/40">Tanpa koordinat</span>
            Belum ada titik koordinat. {{ $dariPsi ? 'Koordinat diisi pengusul di SIF dan akan masuk otomatis saat sinkron; sementara dapat dilengkapi di sini.' : 'Tambahkan titik atau garis lokasi usulan.' }}</p>
    @endif

    <div class="grid grid-cols-12 gap-4">
        <div class="col-span-12 lg:col-span-6">
            <div x-ref="peta" class="h-[340px] rounded-lg bg-slate-100" role="img" aria-label="Peta titik dan garis lokasi usulan"></div>
            <p class="label mt-1" x-show="form" x-cloak x-text="isi.jenis === 'GARIS' ? 'Klik peta berurutan untuk menambah simpul garis.' : 'Klik peta untuk mengisi lintang dan bujur.'"></p>
        </div>
        <div class="col-span-12 lg:col-span-6">
            @if ($bolehUbah)
                <form x-show="form" x-cloak method="POST" :action="isi.id ? @js(url('/perencanaan/'.$usulan->id.'/titik')) + '/' + isi.id : @js(route('perencanaan.titik.store', $usulan))" class="mb-3 grid grid-cols-12 gap-3 rounded-lg border border-slate-200 bg-slate-50/60 p-3">
                    @csrf
                    <template x-if="isi.id"><input type="hidden" name="_method" value="PUT"></template>
                    <label class="col-span-12 md:col-span-4"><span class="label">Jenis</span>
                        <select name="jenis" x-model="isi.jenis" class="{{ $inp }}">@foreach (\App\Models\UsulanTitik::JENIS as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select></label>
                    <label class="col-span-12 md:col-span-8"><span class="label">Nama lokasi</span><input name="nama" required maxlength="255" x-model="isi.nama" class="{{ $inp }}" placeholder="mis. Bendung utama, Seksi 1 Ruas A–B"></label>
                    <template x-if="isi.jenis !== 'GARIS'">
                        <div class="col-span-12 grid grid-cols-2 gap-3">
                            <label><span class="label">Lintang (lat)</span><input name="lat" required type="number" step="0.0000001" min="{{ $cfgTitik['lat'][0] }}" max="{{ $cfgTitik['lat'][1] }}" x-model="isi.lat" class="{{ $inp }}" placeholder="-6.2"></label>
                            <label><span class="label">Bujur (lng)</span><input name="lng" required type="number" step="0.0000001" min="{{ $cfgTitik['lng'][0] }}" max="{{ $cfgTitik['lng'][1] }}" x-model="isi.lng" class="{{ $inp }}" placeholder="106.8"></label>
                        </div>
                    </template>
                    <template x-if="isi.jenis === 'GARIS'">
                        <label class="col-span-12"><span class="label">Koordinat garis: satu pasang "lintang, bujur" per baris, berurutan (minimal 2)</span>
                            <textarea name="koordinat_teks" required rows="5" x-model="isi.koordinat_teks" class="{{ $inp }} font-mono text-label" placeholder="-6.200000, 106.800000&#10;-6.250000, 106.900000"></textarea></label>
                    </template>
                    <label class="col-span-12"><span class="label">Keterangan</span><input name="keterangan" maxlength="500" x-model="isi.keterangan" class="{{ $inp }}"></label>
                    <div class="col-span-12 flex justify-end gap-2"><button type="button" class="tombol-garis" @click="form = false">Batal</button><button class="tombol-primer">Simpan lokasi</button></div>
                </form>
            @endif
            <table class="w-full text-left text-isi">
                <thead class="border-b border-slate-200 text-label text-slate-600"><tr><th class="py-1.5 pr-3">Lokasi</th><th class="py-1.5 pr-3">Jenis</th><th class="py-1.5 pr-3">Koordinat</th><th class="py-1.5 pr-3">Sumber</th>@if ($bolehUbah)<th class="py-1.5"></th>@endif</tr></thead>
                <tbody class="divide-y divide-slate-100 align-top">
                    @forelse ($usulan->titik as $t)
                        <tr>
                            <td class="py-1.5 pr-3"><button type="button" class="text-left text-aksen-700 hover:underline" @click="fokus(@js($t->koordinat))">{{ $t->nama }}</button>@if ($t->keterangan)<p class="label">{{ $t->keterangan }}</p>@endif</td>
                            <td class="py-1.5 pr-3">{{ $t->jenis === 'GARIS' ? 'Garis' : 'Titik' }}</td>
                            <td class="angka py-1.5 pr-3 text-label">{{ number_format($t->koordinat[0][0], 5, ',', '.') }}, {{ number_format($t->koordinat[0][1], 5, ',', '.') }}@if (count($t->koordinat) > 1)<br><span class="text-slate-500">… {{ count($t->koordinat) }} simpul</span>@endif</td>
                            <td class="py-1.5 pr-3"><span class="badge {{ $t->sumber === 'SIF' ? 'bg-blue-50 text-blue-800 ring-blue-600/30' : 'bg-slate-100 text-slate-700 ring-slate-400/40' }}">{{ $t->sumber === 'SIF' ? 'SIF' : 'Dashboard' }}</span></td>
                            @if ($bolehUbah)
                                <td class="whitespace-nowrap py-1.5 text-right">
                                    @if ($t->sumber !== 'SIF')
                                        <button type="button" class="tombol-garis py-1 text-label" @click="bukaForm(@js(['id' => $t->id, 'jenis' => $t->jenis, 'nama' => $t->nama, 'keterangan' => $t->keterangan, 'lat' => $t->koordinat[0][0], 'lng' => $t->koordinat[0][1], 'koordinat_teks' => collect($t->koordinat)->map(fn ($p) => $p[0].', '.$p[1])->implode("\n")]))">Ubah</button>
                                        <form method="POST" action="{{ route('perencanaan.titik.destroy', [$usulan, $t->id]) }}" class="inline" x-data @submit="confirm(@js('Hapus lokasi '.$t->nama.'?')) || $event.preventDefault()">@csrf @method('DELETE')<button class="tombol-garis py-1 text-label">Hapus</button></form>
                                    @else
                                        <span class="label">Diperbarui lewat sinkron SIF</span>
                                    @endif
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr><td colspan="5" class="py-2 text-slate-500">Belum ada titik koordinat.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</section>
