<x-app-layout judul="Peta Sebaran PSN">
    <x-slot:filter>
        <x-filter-global />
    </x-slot:filter>

    <div class="mx-auto grid max-w-[1376px] grid-cols-12 gap-6"
         x-data="petaSebaran({ sumber: '/api/v1/peta', tileUrl: @js(config('psn_dashboard.peta.tile_url')), atribusi: @js(config('psn_dashboard.peta.tile_atribusi')), geojson: @js($geojson), kodeProp: @js(config('psn_dashboard.peta.kode_prop')) })">
        <section class="kartu col-span-12 xl:col-span-9" aria-labelledby="h-peta">
            <div class="mb-3 flex flex-wrap items-baseline gap-2">
                <h2 id="h-peta" class="judul-panel mr-auto">Sebaran PSN per Provinsi &amp; Titik Lokasi</h2>
                <label class="flex items-center gap-1.5 text-label"><input type="checkbox" x-model="tampilTitik" @change="gambarTitik()" class="rounded border-slate-300 text-aksen">
                    <span class="inline-block h-2.5 w-2.5 rounded-full bg-[#0d366b] ring-1 ring-white" aria-hidden="true"></span>Titik lokasi proyek (<span x-text="angka(titik.length)"></span>)</label>
                <span class="label" x-text="meta?.cutoff ? 'Cut-off ' + meta.cutoff.tanggal : ''"></span>
            </div>
            <div x-ref="peta" class="h-[560px] rounded-lg bg-slate-100" role="img" aria-label="Peta jumlah PSN per provinsi; klik provinsi untuk memfilter"></div>
            <p class="label mt-2">
                @if ($geojson)
                    Warna = jumlah PSN (biru lebih gelap = lebih banyak).
                @else
                    Ukuran lingkaran = jumlah PSN di provinsi tersebut (titik tengah provinsi). Peta choropleth aktif otomatis setelah berkas GeoJSON provinsi tersedia.
                @endif
                PSN multi-lokasi dihitung di setiap provinsinya. Klik provinsi untuk memfilter.
                Titik biru tua = titik lokasi proyek (kabupaten/kota) yang diisi di Detail Proyek → Profil; klik titik untuk membuka proyeknya.
            </p>
        </section>
        <section class="kartu col-span-12 xl:col-span-3" aria-labelledby="h-daftar">
            <h2 id="h-daftar" class="sr-only">Jumlah PSN per wilayah</h2>
            <div class="mb-3 flex gap-1 rounded-lg bg-slate-100 p-1 text-label" role="tablist" aria-label="Tingkat wilayah">
                <button type="button" role="tab" :aria-selected="daftarTab === 'provinsi'" @click="daftarTab = 'provinsi'" :class="daftarTab === 'provinsi' ? 'bg-white font-semibold text-primer shadow-sm' : 'text-slate-600'" class="flex-1 rounded-md px-2 py-1">Provinsi</button>
                <button type="button" role="tab" :aria-selected="daftarTab === 'kabupaten'" @click="daftarTab = 'kabupaten'" :class="daftarTab === 'kabupaten' ? 'bg-white font-semibold text-primer shadow-sm' : 'text-slate-600'" class="flex-1 rounded-md px-2 py-1">Kabupaten/Kota</button>
            </div>
            <div x-show="daftarTab === 'provinsi'">
                <p class="label mb-2" x-show="meta?.nasional" x-text="'Lingkup nasional (tanpa provinsi spesifik): ' + meta?.nasional + ' PSN'"></p>
                <ul class="max-h-[520px] divide-y divide-slate-100 overflow-y-auto">
                    <template x-for="d in daftar" :key="d.kode">
                        <li class="flex items-center justify-between py-1.5">
                            <button type="button" class="text-left text-aksen-700 hover:underline" @click="$store.filter.tambah('prov', d.kode)" x-text="d.label"></button>
                            <span class="angka font-semibold" x-text="angka(d.jumlah)"></span>
                        </li>
                    </template>
                </ul>
            </div>
            <div x-show="daftarTab === 'kabupaten'" x-cloak>
                <p class="label mb-2">Jumlah PSN per kabupaten/kota lokasi (data lokasi SIRENDA). PSN tanpa kabupaten/kota tidak dihitung.</p>
                <ul class="max-h-[490px] divide-y divide-slate-100 overflow-y-auto">
                    <template x-for="k in kabupaten" :key="k.kode">
                        <li class="flex items-center justify-between gap-2 py-1.5">
                            <span class="min-w-0"><span class="block truncate" x-text="k.label"></span><span class="label block truncate" x-text="k.provinsi"></span></span>
                            <span class="angka font-semibold" x-text="angka(k.jumlah)"></span>
                        </li>
                    </template>
                    <li x-show="!kabupaten.length" class="py-2 text-slate-500">Belum ada PSN dengan lokasi kabupaten/kota sesuai filter.</li>
                </ul>
            </div>
        </section>
    </div>
</x-app-layout>
