@php
    $T = \Database\Seeders\PeranSeeder::TINGKAT;
    $labelT = ['lihat' => 'Lihat', 'input' => 'Input', 'verifikasi' => 'Verifikasi', 'kelola' => 'Kelola'];
    $tetap = $pilih?->name === \App\Http\Controllers\Pengaturan\PeranController::PERAN_TETAP;
    // Indeks tingkat terpilih per modul (-1 = tanpa akses) dan indeks tingkat yang tersedia, untuk Alpine.
    $awal = collect($tingkat)->map(fn ($t) => $t === null ? -1 : array_search($t, $T))->all();
    $tersedia = collect($modul)->map(fn ($m) => array_map(fn ($a) => array_search($a, $T), array_keys($m['aksi'])))->all();
    // Prasyarat menu tersendiri: [modul, indeks tingkat minimum] (null = tanpa prasyarat).
    $syaratMenu = collect($menuAtur)->map(fn ($m) => $m['syarat'] ? [explode('.', $m['syarat'])[0], array_search(explode('.', $m['syarat'])[1], $T)] : null)->all();
@endphp
<x-app-layout judul="Pengaturan">
    <div class="mx-auto max-w-[1376px]">
        @include('pengaturan._tab')
        <div class="grid grid-cols-12 gap-6">
            <div class="col-span-12 space-y-6 lg:col-span-4">
                <section class="kartu" aria-labelledby="h-daftar-peran">
                    <h2 id="h-daftar-peran" class="judul-panel mb-3">Daftar Peran</h2>
                    <ul class="divide-y divide-slate-100">
                        @foreach ($peran as $p)
                            <li>
                                <a href="{{ route('pengaturan.peran.index', ['peran' => $p->id]) }}" @if ($pilih?->is($p)) aria-current="true" @endif
                                   @class(['flex items-center gap-2 rounded-lg px-3 py-2', 'bg-aksen-50 font-semibold text-primer' => $pilih?->is($p), 'hover:bg-slate-50' => ! $pilih?->is($p)])>
                                    <span class="mr-auto">{{ $p->name }}</span>
                                    @if (! in_array($p->name, $bawaan, true))<span class="badge bg-slate-100 text-slate-700 ring-slate-400/40">Tambahan</span>@endif
                                    <span class="label" title="Jumlah pengguna">{{ $p->users_count }} pengguna</span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </section>

                <form method="POST" action="{{ route('pengaturan.peran.store') }}" class="kartu space-y-3" aria-labelledby="h-peran-baru">
                    @csrf
                    <h2 id="h-peran-baru" class="judul-panel">Peran Baru</h2>
                    <label class="block"><span class="label">Nama peran *</span><input name="nama" value="{{ old('nama') }}" required maxlength="100" class="mt-1 w-full rounded-lg border-slate-300" placeholder="Contoh: Analis Direktorat"></label>
                    <label class="block"><span class="label">Salin hak akses dari</span>
                        <select name="salin_dari" class="mt-1 w-full rounded-lg border-slate-300"><option value="">Tanpa akses (atur sendiri)</option>
                            @foreach ($peran as $p)<option value="{{ $p->id }}" @selected((int) old('salin_dari') === $p->id)>{{ $p->name }}</option>@endforeach
                        </select></label>
                    <p class="label">Cakupan data peran tambahan tidak dibatasi per unit kerja. Untuk pengguna yang hanya boleh melihat sektor atau proyeknya sendiri, pakai peran Operator K/L atau Direktorat Sektor.</p>
                    <div class="flex justify-end"><button class="tombol-primer py-1.5">Buat peran</button></div>
                </form>
            </div>

            @if ($pilih)
                <form method="POST" action="{{ route('pengaturan.peran.update', $pilih->id) }}" class="kartu col-span-12 lg:col-span-8" aria-labelledby="h-hak"
                      x-data="{ t: @js($awal), ada: @js($tersedia), T: @js($T), tab: @js(old('tab', $tabDipilih)), semuaTab: @js(array_keys($tabDashboard)),
                                panel: @js(old('panel', $panelDipilih)), semuaPanel: @js(\App\Support\PanelDashboard::semua()),
                                jumlahPanel(t) { return this.panel.filter((p) => p.startsWith(t + '.')).length; },
                                aturPanel(t, kode, cek) { const semua = kode.map((k) => t + '.' + k); this.panel = cek ? [...new Set([...this.panel, ...semua])] : this.panel.filter((p) => ! semua.includes(p)); },
                                menu: @js(old('menu', $menuDipilih)), semuaMenu: @js(array_keys($menuAtur)), syarat: @js($syaratMenu),
                                syaratOk(k) { const s = this.syarat[k]; return ! s || this.t[s[0]] >= s[1]; },
                                ubah(m, i, cek) { if (cek) { if (m === 'ringkasan' && this.t[m] < 0 && ! this.tab.length) this.tab = [...this.semuaTab]; this.t[m] = i; return; } const bawah = this.ada[m].filter((k) => k < i); this.t[m] = bawah.length ? Math.max(...bawah) : -1; },
                                semua(penuh) { for (const m in this.t) this.t[m] = penuh ? Math.max(...this.ada[m]) : -1; this.tab = penuh ? [...this.semuaTab] : []; this.menu = penuh ? [...this.semuaMenu] : []; this.panel = penuh ? [...this.semuaPanel] : []; } }">
                    @csrf @method('PUT')
                    <input type="hidden" name="tab_diatur" value="1">
                    <input type="hidden" name="menu_diatur" value="1">
                    <input type="hidden" name="panel_diatur" value="1">
                    <div class="mb-3 flex flex-wrap items-center gap-2">
                        <h2 id="h-hak" class="judul-panel mr-auto">Hak Akses: {{ $pilih->name }} <span class="label font-normal">({{ $pilih->users_count }} pengguna)</span></h2>
                        @unless ($tetap)
                            <button type="button" class="tombol-garis py-1" @click="semua(true)">Centang semua</button>
                            <button type="button" class="tombol-garis py-1" @click="semua(false)">Kosongkan</button>
                        @endunless
                    </div>
                    @if ($tetap)
                        <p class="mb-3 rounded-kartu border border-blue-200 bg-blue-50 p-3 text-blue-900">Super Admin selalu memiliki seluruh hak akses dan tidak dapat diubah, agar pengaturan aplikasi tidak terkunci.</p>
                    @else
                        <p class="label mb-3">Centang menu yang boleh dibuka peran ini. Tingkat bersifat bertingkat: mencentang <b>Verifikasi</b> otomatis mencentang <b>Lihat</b> dan <b>Input</b>; menghapus centang <b>Lihat</b> menutup menu itu sepenuhnya.</p>
                    @endif
                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[760px] text-left text-isi">
                            <thead class="border-b border-slate-200 text-label text-slate-600">
                                <tr><th class="py-2 pr-3">Menu / modul</th>@foreach ($T as $a)<th class="w-24 py-2 pr-3 text-center">{{ $labelT[$a] }}</th>@endforeach</tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach ($modul as $kode => $m)
                                    <tr class="align-top">
                                        <td class="py-2.5 pr-3">
                                            <span class="font-semibold">{{ $m['label'] }}</span>
                                            <span class="block text-label text-slate-500">Menu: {{ implode(', ', $m['menu']) }}</span>
                                            <input type="hidden" name="hak[{{ $kode }}]" :value="t['{{ $kode }}'] >= 0 ? T[t['{{ $kode }}']] : ''" value="{{ $tingkat[$kode] ?? '' }}">
                                            @if ($kode === 'ringkasan')
                                                {{-- Tab menu Dashboard yang boleh dibuka peran ini (izin dashboard.{kode}). --}}
                                                <fieldset class="mt-2 rounded-lg border border-slate-200 bg-slate-50 p-2" x-show="t['ringkasan'] >= 0" @if (($awal['ringkasan'] ?? -1) < 0) style="display:none" @endif>
                                                    <legend class="px-1 text-label font-semibold text-slate-700">Tab menu Dashboard</legend>
                                                    <div class="grid grid-cols-1 gap-2 md:grid-cols-2">
                                                        @foreach ($tabDashboard as $kodeTab => $tabItem)
                                                            @php($daftarPanel = $panelTab[$kodeTab] ?? [])
                                                            <div class="rounded-lg border border-slate-200 bg-white p-2">
                                                                <label class="inline-flex cursor-pointer items-center gap-2 text-isi font-semibold">
                                                                    <input type="checkbox" name="tab[]" value="{{ $kodeTab }}" x-model="tab" class="h-4 w-4 rounded border-slate-300 text-aksen disabled:opacity-60"
                                                                           @checked(in_array($kodeTab, old('tab', $tabDipilih), true)) @disabled($tetap)>
                                                                    {{ $tabItem['label'] }}
                                                                </label>
                                                                @if ($daftarPanel)
                                                                    {{-- Panel (visual) tab ini yang ditampilkan untuk peran: izin panel.{tab}.{kode}. --}}
                                                                    <details class="mt-1 pl-6" x-show="tab.includes('{{ $kodeTab }}')">
                                                                        <summary class="cursor-pointer text-[11px] text-aksen-700">Panel ditampilkan:
                                                                            <span x-text="jumlahPanel('{{ $kodeTab }}')">{{ count(array_filter(array_keys($daftarPanel), fn ($k) => in_array($kodeTab.'.'.$k, old('panel', $panelDipilih), true))) }}</span>/{{ count($daftarPanel) }}</summary>
                                                                        <div class="mt-1 space-y-0.5">
                                                                            @foreach ($daftarPanel as $kodePanel => $judulPanel)
                                                                                <label class="flex cursor-pointer items-start gap-2 text-[12px] leading-tight">
                                                                                    <input type="checkbox" name="panel[]" value="{{ $kodeTab }}.{{ $kodePanel }}" x-model="panel" class="mt-0.5 h-3.5 w-3.5 rounded border-slate-300 text-aksen disabled:opacity-60"
                                                                                           @checked(in_array($kodeTab.'.'.$kodePanel, old('panel', $panelDipilih), true)) @disabled($tetap)>
                                                                                    <span>{{ $judulPanel }}</span>
                                                                                </label>
                                                                            @endforeach
                                                                            @unless ($tetap)
                                                                                <span class="flex gap-3 pt-0.5 text-[11px]">
                                                                                    <button type="button" class="text-aksen-700 hover:underline" @click="aturPanel('{{ $kodeTab }}', @js(array_keys($daftarPanel)), true)">Semua</button>
                                                                                    <button type="button" class="text-aksen-700 hover:underline" @click="aturPanel('{{ $kodeTab }}', @js(array_keys($daftarPanel)), false)">Kosongkan</button>
                                                                                </span>
                                                                            @endunless
                                                                        </div>
                                                                    </details>
                                                                @endif
                                                            </div>
                                                        @endforeach
                                                    </div>
                                                    <p class="mt-1 text-[11px] text-slate-500">Tab yang tidak dicentang disembunyikan dari Dashboard dan tidak dapat dibuka lewat alamat langsung. Menu Dashboard di topbar membuka Ikhtisar Profile bila dicentang; bila tidak, tab pertama yang dicentang.
                                                        Klik <b>Panel ditampilkan</b> untuk memilih kartu angka dan panel grafik tiap tab; panel yang tidak dicentang disembunyikan dan panel lain di barisnya melebar mengisi layar.</p>
                                                </fieldset>
                                                @error('tab')<p class="mt-1 text-[12px] text-red-700" role="alert">{{ $message }}</p>@enderror
                                            @endif
                                        </td>
                                        @foreach ($T as $i => $a)
                                            <td class="py-2.5 pr-3 text-center">
                                                @if (isset($m['aksi'][$a]))
                                                    <label class="inline-flex cursor-pointer flex-col items-center gap-1" title="{{ $m['aksi'][$a] }}">
                                                        <input type="checkbox" class="h-5 w-5 rounded border-slate-300 text-aksen disabled:opacity-60"
                                                               @checked(($awal[$kode] ?? -1) >= $i) :checked="t['{{ $kode }}'] >= {{ $i }}"
                                                               @change="ubah('{{ $kode }}', {{ $i }}, $event.target.checked)" @disabled($tetap)
                                                               aria-label="{{ $m['label'] }}: {{ $labelT[$a] }}">
                                                        <span class="max-w-[7rem] text-[11px] leading-tight text-slate-500">{{ $m['aksi'][$a] }}</span>
                                                    </label>
                                                @else
                                                    <span class="text-slate-300" title="Tidak dipakai di menu ini">–</span>
                                                @endif
                                            </td>
                                        @endforeach
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    {{-- Menu yang dicentang tersendiri (izin menu.{kode}); modul prasyarat tetap wajib. --}}
                    <fieldset class="mt-4 rounded-kartu border border-slate-200 p-3" aria-describedby="ket-menu-atur">
                        <legend class="px-1 font-semibold">Akses menu Pengisian, Lapangan, Peta &amp; Kamus</legend>
                        <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                            @foreach ($menuAtur as $kodeMenu => $mi)
                                <label class="flex cursor-pointer items-start gap-2 rounded-lg border border-slate-100 bg-slate-50 p-2" :class="syaratOk('{{ $kodeMenu }}') ? '' : 'opacity-60'">
                                    <input type="checkbox" name="menu[]" value="{{ $kodeMenu }}" x-model="menu" class="mt-0.5 h-5 w-5 rounded border-slate-300 text-aksen disabled:opacity-60"
                                           @checked(in_array($kodeMenu, old('menu', $menuDipilih), true)) @disabled($tetap) aria-label="Menu {{ $mi['label'] }}">
                                    <span>
                                        <span class="font-semibold">{{ $mi['label'] }}</span>
                                        @if ($mi['syarat'])
                                            <span class="block text-[11px] leading-tight text-slate-500">Memerlukan {{ $mi['syarat_label'] }}<span x-show="! syaratOk('{{ $kodeMenu }}')" class="text-amber-700"> (belum dicentang: menu tidak tampil)</span></span>
                                        @else
                                            <span class="block text-[11px] leading-tight text-slate-500">Tanpa prasyarat modul</span>
                                        @endif
                                    </span>
                                </label>
                            @endforeach
                        </div>
                        <p id="ket-menu-atur" class="mt-2 text-[11px] text-slate-500">Menu yang tidak dicentang disembunyikan dari topbar dan ditolak bila dibuka lewat alamat langsung. Peran yang belum pernah disimpan dengan pengaturan ini tetap membuka keempat menu.</p>
                    </fieldset>
                    <p class="label mt-3">Pembatasan data per sektor atau proyek untuk Operator K/L dan Direktorat Sektor tetap berlaku sesuai unit kerja pengguna.</p>
                    @unless ($tetap)
                        <div class="mt-4 flex flex-wrap items-center justify-end gap-2">
                            @unless (in_array($pilih->name, $bawaan, true))
                                <button type="submit" form="hapus-peran" class="tombol-garis mr-auto border-red-300 text-red-700 hover:bg-red-50" @disabled($pilih->users_count > 0)
                                        title="{{ $pilih->users_count > 0 ? 'Masih dipakai pengguna' : 'Hapus peran ini' }}">Hapus peran</button>
                            @endunless
                            <button class="tombol-primer">Simpan hak akses</button>
                        </div>
                    @endunless
                </form>
                @unless ($tetap || in_array($pilih->name, $bawaan, true))
                    <form id="hapus-peran" method="POST" action="{{ route('pengaturan.peran.destroy', $pilih->id) }}" x-data @submit="confirm('Hapus peran {{ $pilih->name }}?') || $event.preventDefault()">@csrf @method('DELETE')</form>
                @endunless
            @endif
        </div>

        {{-- Pemetaan peran tata kelola data (Bab 6 §6.18.2); rincian di Panduan & SOP → Tata Kelola Data. --}}
        <section class="kartu mt-6" aria-labelledby="h-tata-kelola">
            <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                <h2 id="h-tata-kelola" class="judul-panel">Peran Tata Kelola Data</h2>
                <a href="{{ route('panduan.show', 'tata-kelola-data') }}" class="tombol-garis py-1.5">Dokumen Tata Kelola Data</a>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full min-w-[900px] text-left text-isi">
                    <thead class="border-b border-slate-200 text-label text-slate-600"><tr><th class="py-2 pr-3">Peran tata kelola</th><th class="py-2 pr-3">Tanggung jawab</th><th class="py-2 pr-3">Pelaksana</th><th class="py-2">Peran di aplikasi</th></tr></thead>
                    <tbody class="divide-y divide-slate-100 align-top">
                        @foreach (config('psn_dashboard.tata_kelola.peran') as $nama => $tk)
                            <tr>
                                <td class="py-2 pr-3 font-semibold text-primer">{{ $nama }}</td>
                                <td class="py-2 pr-3">{{ $tk['tugas'] }}</td>
                                <td class="py-2 pr-3 text-slate-600">{{ $tk['pelaksana'] }}</td>
                                <td class="py-2">
                                    @forelse ($tk['peran_aplikasi'] as $pa)
                                        @php($obj = $peran->firstWhere('name', $pa))
                                        @if ($obj)<a href="{{ route('pengaturan.peran.index', ['peran' => $obj->id]) }}" class="text-aksen-700 hover:underline">{{ $pa }}</a>@else {{ $pa }} @endif{{ $loop->last ? '' : ', ' }}
                                    @empty
                                        <span class="label">Di luar aplikasi (keputusan dicatat lewat Direktorat Sektor/PMO)</span>
                                    @endforelse
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</x-app-layout>
