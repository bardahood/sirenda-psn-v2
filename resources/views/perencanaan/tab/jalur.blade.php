@php
    $cfgJ = config('psn_dashboard.jalur_kritis_perencanaan');
    $statusMs = config('psn_dashboard.evaluasi_status.status_milestone');
    $tonggak = $usulan->tonggakKritis;
    $isi = $tonggak->keyBy('kode');
    $bolehUbah = (bool) auth()->user()?->can('update', $usulan);
    $tgl = fn ($d) => $d ? $d->translatedFormat('j M Y') : '–';
    $input = 'w-full rounded-lg border-slate-300 py-1 text-isi focus:border-aksen focus:ring-aksen';
    $su = $jkp['status_usulan'];
@endphp
<div class="space-y-5" x-data="{ ubah: {{ $errors->any() && $bolehUbah ? 'true' : 'false' }} }">
    <section class="kartu" aria-labelledby="h-jkp">
        <div class="flex flex-wrap items-start gap-3">
            <div class="min-w-0 flex-1">
                <h3 id="h-jkp" class="judul-panel">Jalur Kritis Tahap Perencanaan</h3>
                <p class="label mt-1 max-w-4xl font-normal text-slate-600">
                    Tonggak kesiapan {{ $jenisJalur === 'FISIK' ? 'pra-konstruksi (proyek fisik/infrastruktur)' : 'pra-peluncuran (program non-fisik)' }} yang harus dipenuhi sebelum
                    {{ $jenisJalur === 'FISIK' ? 'konstruksi dimulai' : 'program dilaksanakan penuh' }}. Keterlambatan tonggak kritis menggeser prakiraan mulai dan diuji terhadap
                    KU3 (mulai paling lambat {{ $cfgJ['batas_mulai_tahun'] }}). Rujukan penilaian KK1 (jalur kritis), KK3, dan KK4; setelah usulan ditetapkan menjadi PSN, tonggak ini
                    menjadi isian awal B3 Form Evaluasi Status PSN dan dirinci lebih lanjut pada RO <i>critical path</i> di pengendalian.
                </p>
            </div>
            <span class="badge-{{ $su }}"><span class="titik-{{ $su }}"></span>{{ $cfgJ['status_usulan'][$su] }}</span>
            @if ($bolehUbah && $tonggak->isNotEmpty())
                <button type="button" class="tombol-garis py-1.5" @click="ubah = !ubah" x-text="ubah ? 'Tutup formulir' : 'Ubah jalur kritis'">Ubah jalur kritis</button>
            @endif
        </div>

        @if ($tonggak->isEmpty())
            <div class="mt-4 rounded-lg border border-dashed border-slate-300 bg-slate-50 p-5 text-center">
                <p class="text-isi text-slate-700">Jalur kritis perencanaan usulan ini belum disusun.</p>
                @if ($bolehUbah)
                    <form method="POST" action="{{ route('perencanaan.jalur.templat', $usulan) }}" class="mt-3">@csrf
                        <button class="tombol-primer py-1.5">Susun dari templat {{ $jenisJalur === 'FISIK' ? 'proyek fisik' : 'program non-fisik' }}</button>
                    </form>
                    <p class="label mt-2 font-normal">Templat memuat {{ count($cfgJ['templat'][$jenisJalur]) }} tonggak beserta urutan pendahulunya; dapat disesuaikan setelah disusun.
                        Jenis mengikuti pemetaan "infrastruktur" usulan.</p>
                @else
                    <p class="label mt-2 font-normal">Disusun oleh tim perencanaan / direktorat pengampu.</p>
                @endif
                @if ($usulan->jalurKritis->isNotEmpty())
                    <p class="mt-2 text-isi"><a href="{{ route('perencanaan.show', [$usulan, 'tab' => 'kesiapan']) }}" class="text-aksen-700 hover:underline">Lihat jalur kritis yang dikirim pengusul melalui PSI ({{ $usulan->jalurKritis->count() }} kegiatan) →</a></p>
                @endif
            </div>
        @else
            {{-- Ringkasan --}}
            <dl class="mt-4 grid grid-cols-2 gap-3 md:grid-cols-3 xl:grid-cols-6">
                <div class="rounded-lg bg-slate-50 p-3"><dt class="label">Kesiapan tonggak kritis</dt>
                    <dd class="angka text-[22px] font-bold text-slate-900">{{ $jkp['kesiapan_persen'] !== null ? number_format($jkp['kesiapan_persen'], 1, ',', '.').'%' : '–' }}</dd>
                    <dd class="text-[11px] text-slate-500">{{ $jkp['kritis_selesai'] }} dari {{ $jkp['kritis'] }} selesai</dd></div>
                <div class="rounded-lg bg-slate-50 p-3"><dt class="label">Tonggak kritis terlambat</dt>
                    <dd @class(['angka text-[22px] font-bold', 'text-red-700' => $jkp['terlambat'], 'text-slate-900' => ! $jkp['terlambat']])>{{ $jkp['terlambat'] }}</dd>
                    <dd class="text-[11px] text-slate-500">{{ $jkp['mendekati'] }} mendekati tenggat ({{ $cfgJ['mendekati_hari'] }} hari)</dd></div>
                <div class="rounded-lg bg-slate-50 p-3"><dt class="label">Target mulai {{ $jenisJalur === 'FISIK' ? 'konstruksi' : 'pelaksanaan' }}</dt>
                    <dd class="angka text-[18px] font-bold text-slate-900">{{ $tgl($jkp['target_mulai']) }}</dd>
                    <dd class="text-[11px] text-slate-500">{{ $jkp['tonggak_mulai'] ? $layananJalur->nama($jkp['tonggak_mulai']) : 'Tonggak mulai belum ada' }}</dd></div>
                <div class="rounded-lg bg-slate-50 p-3"><dt class="label">Prakiraan mulai</dt>
                    <dd class="angka text-[18px] font-bold text-slate-900">{{ $tgl($jkp['prakiraan_mulai']) }}</dd>
                    <dd class="text-[11px] text-slate-500">{{ $jkp['prakiraan_tentu'] ? 'memperhitungkan keterlambatan pendahulu' : 'sebagian tonggak belum bertarget' }}</dd></div>
                <div class="rounded-lg bg-slate-50 p-3"><dt class="label">Uji KU3 (mulai ≤ {{ $cfgJ['batas_mulai_tahun'] }})</dt>
                    <dd class="mt-1">
                        @if ($jkp['lolos_ku3'] === null)<span class="badge-JKP_TANPA"><span class="titik-JKP_TANPA"></span>Belum dapat diuji</span>
                        @elseif ($jkp['lolos_ku3'])<span class="badge-JKP_SELESAI"><span class="titik-JKP_SELESAI"></span>Memenuhi</span>
                        @else<span class="badge-JKP_TERLAMBAT"><span class="titik-JKP_TERLAMBAT"></span>Berisiko tidak memenuhi</span>@endif
                    </dd></div>
                <div class="rounded-lg bg-slate-50 p-3"><dt class="label">Langkah berikut</dt>
                    <dd class="text-isi text-slate-800">
                        @forelse ($jkp['berikut'] as $b)<span class="block truncate" title="{{ $layananJalur->nama($b) }}">{{ $layananJalur->nama($b) }} <span class="text-slate-500">· {{ $tgl($b->target_tanggal) }}</span></span>
                        @empty<span class="text-slate-500">Semua tonggak kritis selesai</span>@endforelse
                    </dd></div>
            </dl>

            @if ($jkp['peringatan'])
                <ul class="mt-3 space-y-1 rounded-lg border border-amber-200 bg-amber-50 p-3 text-label text-amber-900" role="status">
                    @foreach ($jkp['peringatan'] as $p)<li>⚠ {{ $p }}</li>@endforeach
                </ul>
            @endif

            {{-- Diagram: kolom = tingkat ketergantungan; garis tebal kuning = jalur penentu tanggal mulai --}}
            <div class="mt-5 overflow-x-auto pb-2">
                <div class="flex min-w-max items-stretch gap-3" role="img" aria-label="Diagram jalur kritis perencanaan, {{ $tonggak->count() }} tonggak">
                    @foreach ($tingkatTonggak as $t => $daftar)
                        @if (! $loop->first)<div class="flex items-center text-slate-400" aria-hidden="true">→</div>@endif
                        <div class="flex w-56 flex-col justify-center gap-2">
                            @foreach ($daftar as $l)
                                @php($st = $jkp['status'][$l->kode])
                                @php($penentu = in_array($l->kode, $jkp['penentu'], true))
                                <div @class(['rounded-lg border bg-white p-2.5 text-[12px]', 'border-2 border-amber-500 bg-amber-50' => $penentu, 'border-slate-300' => ! $penentu])>
                                    <p class="font-semibold text-slate-900">{{ $layananJalur->nama($l) }}</p>
                                    <p class="text-slate-600">Target {{ $tgl($l->target_tanggal) }}@if ($l->status === 'SELESAI') · selesai {{ $tgl($l->realisasi_tanggal) }}@endif</p>
                                    <p class="mt-1 flex flex-wrap gap-1">
                                        <span class="badge-{{ $st }}"><span class="titik-{{ $st }}"></span>{{ $cfgJ['status_tonggak'][$st] }}</span>
                                        @if ($l->is_kritis)<span class="badge bg-slate-100 text-slate-700 ring-slate-400/40">Kritis</span>@endif
                                    </p>
                                </div>
                            @endforeach
                        </div>
                    @endforeach
                </div>
            </div>
            <p class="label mt-1 font-normal">Kotak berbingkai kuning = jalur penentu tanggal mulai (rangkaian pendahulu dengan prakiraan selesai paling akhir). Tonggak N/A tidak digambar.</p>

            {{-- Tabel rinci --}}
            <div class="mt-4 overflow-x-auto" x-show="!ubah">
                <table class="w-full min-w-[1100px] text-left text-isi">
                    <thead class="border-b border-slate-200 text-label text-slate-600"><tr>
                        <th class="py-2 pr-3">Tonggak</th><th class="py-2 pr-3">Pendahulu</th><th class="py-2 pr-3">Target</th><th class="py-2 pr-3">Prakiraan selesai</th>
                        <th class="py-2 pr-3">Realisasi</th><th class="py-2 pr-3">Status</th><th class="py-2 pr-3">PIC</th><th class="py-2">Keterangan / bukti</th></tr></thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($tonggak as $l)
                            @php($st = $jkp['status'][$l->kode])
                            <tr class="align-top">
                                <td class="py-2 pr-3"><span class="font-medium">{{ $layananJalur->nama($l) }}</span>
                                    @if ($l->is_kritis)<span class="badge ml-1 bg-slate-100 text-slate-700 ring-slate-400/40">Kritis</span>@endif
                                    @if (in_array($l->kode, $jkp['penentu'], true))<span class="badge ml-1 bg-amber-50 text-amber-900 ring-amber-600/40">Penentu</span>@endif</td>
                                <td class="py-2 pr-3 text-slate-600">{{ collect($l->sebelumnya)->map(fn ($k) => $isi->has($k) ? $layananJalur->nama($isi[$k]) : $k)->implode('; ') ?: '–' }}</td>
                                <td class="angka whitespace-nowrap py-2 pr-3">{{ $tgl($l->target_tanggal) }}</td>
                                <td class="angka whitespace-nowrap py-2 pr-3">{{ $l->status === 'NA' ? '–' : $tgl($jkp['prakiraan'][$l->kode] ?? null) }}</td>
                                <td class="angka whitespace-nowrap py-2 pr-3">{{ $tgl($l->realisasi_tanggal) }}</td>
                                <td class="whitespace-nowrap py-2 pr-3"><span class="badge-{{ $st }}"><span class="titik-{{ $st }}"></span>{{ $cfgJ['status_tonggak'][$st] }}</span>
                                    <span class="block text-[11px] text-slate-500">isian: {{ $statusMs[$l->status] ?? $l->status }}</span></td>
                                <td class="py-2 pr-3">{{ $l->pic ?: '–' }}</td>
                                <td class="max-w-[22rem] py-2 text-slate-700">{{ $l->keterangan ?: '–' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        {{-- Formulir ubah: satu baris per tonggak katalog; centang "Dipakai" untuk memasukkan ke jalur kritis --}}
        @if ($bolehUbah && $tonggak->isNotEmpty())
            <form method="POST" action="{{ route('perencanaan.jalur.simpan', $usulan) }}" class="mt-4" x-show="ubah" x-cloak>@csrf @method('PUT')
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[1280px] text-left text-isi">
                        <thead class="border-b border-slate-200 text-label text-slate-600"><tr>
                            <th class="py-2 pr-2">Dipakai</th><th class="py-2 pr-2">Tonggak</th><th class="py-2 pr-2">Kritis</th><th class="py-2 pr-2">Pendahulu</th>
                            <th class="py-2 pr-2">Status</th><th class="py-2 pr-2">Target selesai</th><th class="py-2 pr-2">Tanggal realisasi</th><th class="py-2 pr-2">PIC</th><th class="py-2">Keterangan / bukti</th></tr></thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($katalogJalur as $kode => $label)
                                @php($t = $isi->get($kode))
                                @php($i = $loop->index)
                                @php($o = fn ($f, $bawaan = null) => old("tonggak.$i.$f", $bawaan))
                                <tr class="align-top">
                                    <td class="py-1.5 pr-2"><input type="hidden" name="tonggak[{{ $i }}][kode]" value="{{ $kode }}">
                                        <input type="hidden" name="tonggak[{{ $i }}][dipakai]" value="0">
                                        <input type="checkbox" name="tonggak[{{ $i }}][dipakai]" value="1" @checked($o('dipakai', $t ? 1 : 0)) class="rounded border-slate-300 text-aksen" aria-label="Pakai {{ $label }}"></td>
                                    <td class="max-w-[16rem] py-1.5 pr-2">{{ $label }}
                                        @if (str_starts_with($kode, 'LAIN'))<input type="text" name="tonggak[{{ $i }}][nama_lain]" maxlength="255" value="{{ $o('nama_lain', $t?->nama_lain) }}" placeholder="Nama tonggak" class="{{ $input }} mt-1">@endif
                                        @if (isset($cfgJ['bukti'][$kode]))<span class="block text-[11px] text-slate-500">Bukti: {{ $cfgJ['bukti'][$kode] }}</span>@endif</td>
                                    <td class="py-1.5 pr-2"><input type="hidden" name="tonggak[{{ $i }}][is_kritis]" value="0">
                                        <input type="checkbox" name="tonggak[{{ $i }}][is_kritis]" value="1" @checked($o('is_kritis', $t ? (int) $t->is_kritis : (int) ($cfgJ['templat'][$jenisJalur][$kode]['kritis'] ?? 0))) class="rounded border-slate-300 text-aksen" aria-label="{{ $label }} termasuk jalur kritis"></td>
                                    <td class="py-1.5 pr-2"><select name="tonggak[{{ $i }}][sebelumnya][]" multiple size="3" class="{{ $input }} w-44 text-[12px]" aria-label="Pendahulu {{ $label }}">
                                        @foreach ($katalogJalur as $k2 => $l2)@if ($k2 !== $kode)<option value="{{ $k2 }}" @selected(in_array($k2, $o('sebelumnya', $t?->sebelumnya ?? ($t ? [] : ($cfgJ['templat'][$jenisJalur][$kode]['sebelumnya'] ?? []))) ?? [], true))>{{ \Illuminate\Support\Str::limit($l2, 40) }}</option>@endif @endforeach
                                    </select></td>
                                    <td class="py-1.5 pr-2"><select name="tonggak[{{ $i }}][status]" class="{{ $input }} w-28">
                                        @foreach ($statusMs as $k => $l)<option value="{{ $k }}" @selected($o('status', $t?->status ?? 'BELUM') === $k)>{{ $l }}</option>@endforeach</select></td>
                                    <td class="py-1.5 pr-2"><input type="date" name="tonggak[{{ $i }}][target_tanggal]" value="{{ $o('target_tanggal', $t?->target_tanggal?->toDateString()) }}" class="{{ $input }} w-40"></td>
                                    <td class="py-1.5 pr-2"><input type="date" name="tonggak[{{ $i }}][realisasi_tanggal]" value="{{ $o('realisasi_tanggal', $t?->realisasi_tanggal?->toDateString()) }}" class="{{ $input }} w-40" title="Diisi bila status Selesai"></td>
                                    <td class="py-1.5 pr-2"><input type="text" name="tonggak[{{ $i }}][pic]" maxlength="255" value="{{ $o('pic', $t?->pic) }}" class="{{ $input }} w-40"></td>
                                    <td class="py-1.5"><textarea name="tonggak[{{ $i }}][keterangan]" rows="1" maxlength="{{ $cfgJ['teks_maks'] }}" class="{{ $input }} min-w-[14rem]">{{ $o('keterangan', $t?->keterangan) }}</textarea></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <p class="label mt-2 font-normal">Pendahulu: tahan Ctrl/⌘ untuk memilih lebih dari satu. Tonggak yang tidak dicentang "Dipakai" dihapus dari jalur kritis. Tanggal realisasi hanya disimpan bila status Selesai.</p>
                <div class="mt-3 flex gap-2"><button class="tombol-primer py-1.5">Simpan jalur kritis</button>
                    <button type="button" class="tombol-garis py-1.5" @click="ubah = false">Batal</button></div>
            </form>
        @endif

        @if ($tonggak->isNotEmpty() && $usulan->jalurKritis->isNotEmpty())
            <p class="mt-4 text-isi"><a href="{{ route('perencanaan.show', [$usulan, 'tab' => 'kesiapan']) }}" class="text-aksen-700 hover:underline">Bandingkan dengan jalur kritis yang dikirim pengusul melalui PSI ({{ $usulan->jalurKritis->count() }} kegiatan) →</a></p>
        @endif
    </section>
</div>
