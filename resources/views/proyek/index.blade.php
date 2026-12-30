<x-app-layout judul="Profile PSN">
    <x-slot:filter>
        {{-- Profile PSN selalu memakai cut-off terbit terbaru: pilihan Periode Data disembunyikan. --}}
        <x-filter-global :periode="false" />
    </x-slot:filter>

    <div x-data="halamanPortofolio" class="mx-auto max-w-[1376px]">
        <nav class="label mb-4" aria-label="Breadcrumb">
            <a :href="$store.filter.tautan('/dashboard')" href="/dashboard" class="text-aksen-700 hover:underline">Ringkasan Eksekutif</a>
            <span aria-hidden="true">/</span> <span aria-current="page">Profile PSN</span>
        </nav>

        <section class="kartu" aria-labelledby="judul-portofolio">
            {{-- Filter lanjutan khusus tabel --}}
            <div class="mb-4 flex flex-wrap items-end gap-3">
                <h2 id="judul-portofolio" class="judul-panel mr-auto">
                    Daftar PSN
                    <span class="label ml-2 font-normal" x-show="meta?.cutoff" x-text="angka(meta?.total, 0) + ' PSN · cut-off ' + meta?.cutoff?.tanggal"></span>
                </h2>
                <div class="inline-flex rounded-lg border border-slate-300 p-0.5 text-label" role="group" aria-label="Tampilan tabel">
                    <button type="button" class="rounded-md px-2.5 py-1" :class="o.tampil === 'ringkas' ? 'bg-primer text-white' : 'text-slate-600 hover:bg-slate-100'" :aria-pressed="o.tampil === 'ringkas'" @click="gantiTampil('ringkas')">Ringkas</button>
                    <button type="button" class="rounded-md px-2.5 py-1" :class="o.tampil === 'matriks' ? 'bg-primer text-white' : 'text-slate-600 hover:bg-slate-100'" :aria-pressed="o.tampil === 'matriks'" @click="gantiTampil('matriks')">Matriks Daftar PSN</button>
                </div>
                <form @submit.prevent="cari()" class="flex items-center gap-2" role="search">
                    <label for="cari-psn" class="sr-only">Cari nama atau kode PSN</label>
                    <input id="cari-psn" type="search" x-model="o.q" placeholder="Cari nama atau kode PSN…" maxlength="100"
                           class="w-64 rounded-lg border-slate-300 py-1.5 text-isi focus:border-aksen focus:ring-aksen">
                    <button class="tombol-garis py-1.5">Cari</button>
                </form>
                <label class="flex items-center gap-2 text-isi">
                    <span class="label">Tahap</span>
                    <select class="rounded-lg border-slate-300 py-1.5 text-isi focus:border-aksen focus:ring-aksen" :value="o.tahap" @change="ubah('tahap', $event.target.value)">
                        <option value="">Semua</option>
                        <option value="PERENCANAAN">Perencanaan</option>
                        <option value="TRANSAKSI">Transaksi</option>
                        <option value="KONSTRUKSI">Konstruksi</option>
                        <option value="OPERASI">Operasi/Selesai</option>
                        <option value="TANPA">Tanpa status</option>
                    </select>
                </label>
                <label class="flex items-center gap-2 text-isi">
                    <input type="checkbox" class="rounded border-slate-300 text-aksen focus:ring-aksen" :checked="o.kritis" @change="ubah('kritis', $event.target.checked)">
                    Hanya risiko kritis (K4)
                </label>
                <label class="flex items-center gap-2 text-isi">
                    <input type="checkbox" class="rounded border-slate-300 text-aksen focus:ring-aksen" :checked="o.aktif" @change="ubah('aktif', $event.target.checked)">
                    Sembunyikan PSN keluar
                </label>
                <a :href="tautanUnduh('xlsx')" class="tombol-garis py-1.5">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3v12m0 0-4-4m4 4 4-4M4 19h16"/></svg>
                    Excel
                </a>
                <a :href="tautanUnduh('csv')" class="tombol-garis py-1.5">CSV</a>
            </div>

            <div x-show="galat" x-cloak role="alert" class="mb-4 rounded-lg border border-red-200 bg-red-50 p-3 text-red-800" x-text="galat"></div>
            <p x-show="!memuat && meta && !meta.cutoff" x-cloak class="py-8 text-center text-slate-600">Belum ada cut-off yang diterbitkan.</p>

            <div x-show="o.tampil === 'ringkas'" class="overflow-x-auto" :aria-busy="memuat" :class="memuat && 'opacity-60'">
                <table class="w-full min-w-[1360px] text-left text-isi">
                    <thead class="border-b border-slate-200 text-label text-slate-600">
                        <tr>
                            @foreach ([['sirenda', 'No.', 'text-right'], ['kode', 'Kode', ''], ['nama', 'Nama PSN', ''], [null, 'Sub Proyek', ''], ['klaster', 'Klaster', ''], [null, 'Lokasi', ''], ['investasi', config('psn_dashboard.investasi.k2_sumber') === 'indikasi' ? 'Indikasi Pendanaan (Rp T)' : 'Investasi (Rp T)', 'text-right'], ['progres', 'Realisasi', 'text-right'], ['deviasi', 'Deviasi', 'text-right'], ['status', 'Status', ''], ['risiko', 'Risiko', ''], ['kelengkapan', 'Kelengkapan', 'text-right']] as [$kunci, $label, $rata])
                                <th scope="col" class="py-2 pr-3 {{ $rata }}" @if ($kunci) :aria-sort="ariaSort('{{ $kunci }}')" @endif>
                                    @if ($kunci)
                                        <button type="button" class="inline-flex items-center gap-1 hover:text-slate-900" @click="urutkan('{{ $kunci }}')">
                                            {{ $label }}
                                            <span aria-hidden="true" x-text="o.urut === '{{ $kunci }}' ? (o.arah === 'asc' ? '▲' : '▼') : '↕'" class="text-[10px]"></span>
                                        </button>
                                    @else
                                        {{ $label }}
                                    @endif
                                </th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <template x-for="(r, i) in baris" :key="r.id">
                            <tr class="hover:bg-slate-50">
                                <td class="angka whitespace-nowrap py-2 pr-3 text-right text-label text-slate-500" x-text="nomor(i)"></td>
                                <td class="whitespace-nowrap py-2 pr-3 text-label text-slate-600" x-text="r.kode ?? '–'"></td>
                                <td class="min-w-[15rem] max-w-[22rem] py-2 pr-3">
                                    <a :href="tautanDetail(r.id)" class="font-medium text-aksen-700 hover:underline" x-text="r.nama"></a>
                                    <span x-show="r.keluar" class="badge ml-1 bg-slate-100 text-slate-700 ring-slate-400/40" :title="r.status_psn ?? 'Keluar dari PSN'"><span class="mr-1 inline-block h-1.5 w-1.5 rounded-full bg-slate-500"></span>Keluar dari PSN</span>
                                </td>
                                <td class="min-w-[9rem] max-w-[13rem] py-2 pr-3 text-label text-slate-600"><span class="line-clamp-2" :title="r.sub_proyek" x-text="r.sub_proyek || '–'"></span></td>
                                <td class="max-w-[10rem] truncate py-2 pr-3" :title="r.klaster" x-text="r.klaster ?? '–'"></td>
                                <td class="max-w-[8rem] truncate py-2 pr-3" :title="r.provinsi.join(', ')" x-text="r.provinsi.length ? (r.provinsi[0] + (r.provinsi.length > 1 ? ' +' + (r.provinsi.length - 1) : '')) : '–'"></td>
                                <td class="angka py-2 pr-3 text-right">
                                    <span x-text="angka(r.investasi_triliun, 2)"></span>
                                    <span x-show="r.investasi_anomali" class="text-amber-800" title="Nilai investasi profil PSN ditandai anomali (salah satuan)">⚠</span>
                                </td>
                                <td class="angka py-2 pr-3 text-right" x-text="r.realisasi_persen === null ? '–' : angka(r.realisasi_persen) + '%'"></td>
                                <td class="angka py-2 pr-3 text-right" x-text="r.deviasi_pp === null ? '–' : angka(r.deviasi_pp) + ' pp'"></td>
                                <td class="py-2 pr-3"><span :class="'badge-' + r.status_progres"><span :class="'titik-' + r.status_progres"></span><span x-text="labelStatus(r.status_progres)"></span></span></td>
                                <td class="whitespace-nowrap py-2 pr-3"><span x-show="r.is_kritis" class="badge-KRITIS mr-1" title="PSN kritis (K4)"><span class="titik-KRITIS"></span>Kritis</span><span x-text="r.risiko_level ?? (r.is_kritis ? '' : '–')"></span></td>
                                <td class="angka py-2 pr-2 text-right" x-text="r.kelengkapan_persen === null ? '–' : angka(r.kelengkapan_persen, 0) + '%'"></td>
                            </tr>
                        </template>
                    </tbody>
                </table>
                <p x-show="!memuat && meta?.cutoff && !baris.length" class="py-8 text-center text-slate-600">Tidak ada PSN yang sesuai filter.</p>
            </div>

            {{-- Matriks Daftar PSN (konsep §6.10): proyek, sektor, wilayah, status, progres, waktu, biaya, manfaat, risiko, isu, tindak lanjut, keberlanjutan. --}}
            <div x-show="o.tampil === 'matriks'" x-cloak class="overflow-x-auto" :aria-busy="memuat" :class="memuat && 'opacity-60'">
                <table class="w-full min-w-[1600px] text-left text-isi">
                    <thead class="border-b border-slate-200 text-label text-slate-600">
                        <tr>
                            @foreach ([['sirenda', 'No.', 'text-right'], ['nama', 'Proyek', ''], ['klaster', 'Sektor (klaster)', ''], [null, 'Wilayah (provinsi · kab/kota)', ''], [null, 'Status PSN', ''], ['progres', 'Progres', 'text-right'], [null, 'Waktu (target · proyeksi Evaluasi)', ''], [null, 'Biaya (realisasi / pagu)', 'text-right'], [null, 'Manfaat', ''], ['risiko', 'Risiko', ''], [null, 'Isu', ''], [null, 'Tindak lanjut', ''], [null, 'Keberlanjutan', ''], [null, 'Peringatan (EWS)', '']] as [$kunci, $label, $rata])
                                <th scope="col" class="py-2 pr-3 align-bottom {{ $rata }}" @if ($kunci) :aria-sort="ariaSort('{{ $kunci }}')" @endif>
                                    @if ($kunci)
                                        <button type="button" class="inline-flex items-center gap-1 hover:text-slate-900" @click="urutkan('{{ $kunci }}')">
                                            {{ $label }}
                                            <span aria-hidden="true" x-text="o.urut === '{{ $kunci }}' ? (o.arah === 'asc' ? '▲' : '▼') : '↕'" class="text-[10px]"></span>
                                        </button>
                                    @else
                                        {{ $label }}
                                    @endif
                                </th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 align-top">
                        <template x-for="(r, i) in baris" :key="'m' + r.id">
                            <tr class="hover:bg-slate-50">
                                <td class="angka whitespace-nowrap py-2 pr-3 text-right text-label text-slate-500" x-text="nomor(i)"></td>
                                <td class="min-w-[14rem] max-w-[20rem] py-2 pr-3">
                                    <a :href="tautanDetail(r.id)" class="font-medium text-aksen-700 hover:underline" x-text="r.nama"></a>
                                    <div class="text-label text-slate-500" x-text="r.kode ?? ''"></div>
                                </td>
                                <td class="max-w-[10rem] py-2 pr-3"><span class="line-clamp-2" :title="r.klaster" x-text="r.klaster ?? '–'"></span></td>
                                <td class="max-w-[9rem] py-2 pr-3"><span class="line-clamp-2" :title="r.provinsi.join(', ')" x-text="r.provinsi.length ? r.provinsi.join(', ') : '–'"></span>
                                    <span x-show="r.kabupaten?.length" class="line-clamp-2 text-label text-slate-500" :title="(r.kabupaten ?? []).join(', ')" x-text="(r.kabupaten ?? []).join(', ')"></span></td>
                                <td class="max-w-[9rem] py-2 pr-3 text-label">
                                    <div x-text="r.status_psn ?? '–'"></div>
                                </td>
                                <td class="whitespace-nowrap py-2 pr-3 text-right">
                                    <div class="angka" x-text="r.realisasi_persen === null ? '–' : angka(r.realisasi_persen) + '% / ' + angka(r.rencana_persen) + '%'"></div>
                                    <span :class="'badge-' + r.status_progres"><span :class="'titik-' + r.status_progres"></span><span x-text="labelStatus(r.status_progres)"></span></span>
                                </td>
                                <td class="whitespace-nowrap py-2 pr-3">
                                    <div class="angka text-label text-slate-600" x-text="(r.matriks.waktu.target ?? '–') + ' · ' + (r.matriks.waktu.proyeksi ?? '–')"></div>
                                    <span :class="'badge-' + r.matriks.waktu.nada"><span :class="'titik-' + r.matriks.waktu.nada"></span><span x-text="r.matriks.waktu.label"></span></span>
                                    <div class="angka text-label text-slate-500" x-show="r.matriks.ews?.perkiraan" x-text="'Perkiraan ' + bulanTahun(r.matriks.ews?.perkiraan) + (r.matriks.ews?.deviasi_bulan ? ' (' + (r.matriks.ews.deviasi_bulan > 0 ? '+' : '') + r.matriks.ews.deviasi_bulan + ' bln)' : '')" :title="r.matriks.ews?.perkiraan_sumber === 'EVALUASI' ? 'Perkiraan dari Evaluasi Status PSN (D3)' : 'Proyeksi laju progres fisik'"></div>
                                </td>
                                <td class="whitespace-nowrap py-2 pr-3 text-right">
                                    <div class="angka" x-text="miliar(r.matriks.biaya.realisasi_miliar) + ' / ' + miliar(r.matriks.biaya.target_miliar)"></div>
                                    <div class="angka text-label text-slate-500" x-text="r.matriks.biaya.serapan_persen === null ? '' : angka(r.matriks.biaya.serapan_persen) + '% terealisasi'"></div>
                                </td>
                                <td class="max-w-[11rem] py-2 pr-3">
                                    <span :class="'badge-' + r.matriks.manfaat.nada"><span :class="'titik-' + r.matriks.manfaat.nada"></span><span x-text="r.matriks.manfaat.label"></span></span>
                                    <div class="text-label text-slate-500" x-show="r.matriks.manfaat.indikator" x-text="r.matriks.manfaat.indikator + ' indikator'"></div>
                                </td>
                                <td class="whitespace-nowrap py-2 pr-3"><span x-show="r.is_kritis" class="badge-KRITIS mr-1" title="PSN kritis (K4)"><span class="titik-KRITIS"></span>Kritis</span><span x-text="r.risiko_level ?? (r.is_kritis ? '' : '–')"></span></td>
                                <td class="py-2 pr-3"><span :class="'badge-' + r.matriks.isu.nada"><span :class="'titik-' + r.matriks.isu.nada"></span><span x-text="r.matriks.isu.label"></span></span></td>
                                <td class="py-2 pr-3"><span :class="'badge-' + r.matriks.tindak_lanjut.nada"><span :class="'titik-' + r.matriks.tindak_lanjut.nada"></span><span x-text="r.matriks.tindak_lanjut.label"></span></span></td>
                                <td class="py-2 pr-3"><span :class="'badge-' + r.matriks.keberlanjutan.nada"><span :class="'titik-' + r.matriks.keberlanjutan.nada"></span><span x-text="r.matriks.keberlanjutan.label"></span></span></td>
                                <td class="max-w-[13rem] py-2 pr-2">
                                    <template x-if="r.matriks.ews">
                                        <div :title="r.matriks.ews.alasan || 'Tidak ada peringatan'">
                                            <span :class="'badge-' + r.matriks.ews.level"><span :class="'titik-' + r.matriks.ews.level"></span><span x-text="r.matriks.ews.label"></span></span>
                                            <div class="line-clamp-2 text-label text-slate-500" x-text="r.matriks.ews.alasan"></div>
                                        </div>
                                    </template>
                                    <span x-show="!r.matriks.ews" class="text-label text-slate-400">–</span>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
                <p x-show="!memuat && meta?.cutoff && !baris.length" class="py-8 text-center text-slate-600">Tidak ada PSN yang sesuai filter.</p>
                <p class="mt-2 text-label text-slate-500">Waktu: target tahun selesai profil PSN · proyeksi dari Evaluasi Status PSN. Biaya: realisasi anggaran s.d. cut-off terhadap pagu tahun berjalan. Manfaat: capaian rata-rata indikator Trisula &amp; penerima manfaat tahun berjalan. Isu &amp; tindak lanjut: register isu terkini. Keberlanjutan: hasil Evaluasi Status PSN terbaru. Peringatan (EWS): level Hijau/Kuning/Oranye/Merah dari aturan Peringatan Dini; perkiraan selesai dari Evaluasi (D3) atau proyeksi laju progres.</p>
            </div>

            <x-paginasi-alpine class="mt-4" meta="meta" ke="ke" label="Halaman profile PSN" />
        </section>
    </div>
</x-app-layout>
