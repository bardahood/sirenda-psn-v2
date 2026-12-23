@php($labelCp = config('psn_dashboard.critical_path.status') ?? [])
@php($bolehRealisasiSif = auth()->user()?->can('detail.input') && \Illuminate\Support\Facades\Route::has('proyek.cp-sif.realisasi'))
<section class="kartu" aria-labelledby="h-kpro">
    <h3 id="h-kpro" class="judul-panel mb-3">Kegiatan Prioritas / Rincian Output</h3>
    @if (session('status_kpro'))<p class="mb-2 rounded bg-green-50 px-3 py-1.5 text-isi text-green-800" role="status">{{ session('status_kpro') }}</p>@endif
    @if ($data)
        <div class="overflow-x-auto">
            <table class="w-full min-w-[900px] text-left text-isi">
                <thead class="border-b border-slate-200 text-label text-slate-600">
                    <tr><th class="py-2 pr-3">KP/RO</th><th class="py-2 pr-3">Jenis</th><th class="py-2 pr-3">Lokasi</th><th class="py-2 pr-3 text-right">Target akhir</th><th class="py-2 pr-3">Status isian</th><th class="py-2 pr-3 text-right">Deviasi</th><th class="py-2">Status progres</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($data as $k)
                        @foreach ([$k, ...($k['turunan'] ?? [])] as $i => $r)
                            {{-- Kunci opsional dibakukan agar tab tetap tampil walau service/data belum lengkap (mis. paket terpasang sebagian). --}}
                            @php($r += ['sumber_cp' => null, 'cp_status' => null, 'cp_deviasi_bulan' => null, 'jadwal' => [], 'jadwal_mulai' => null, 'jadwal_akhir' => null,
                                'jenis' => null, 'lokasi' => null, 'target_akhir' => null, 'satuan' => null, 'status_teks' => null, 'deviasi_pp' => null, 'status_progres' => null])
                            <tr @class(['bg-slate-50/60' => $i > 0])>
                                <td class="max-w-[24rem] py-2 pr-3 {{ $i > 0 ? 'pl-6' : 'font-medium' }}">
                                    @if ($i > 0)<span aria-hidden="true" class="text-slate-400">↳ </span>@endif{{ $r['nama'] }}
                                    @if ($r['is_critical_path'])<span class="ml-1 rounded bg-aksen-50 px-1.5 text-label text-aksen-700">Critical path</span>@endif
                                    @if ($r['sumber_cp'] === 'SIF')<span class="ml-1 rounded bg-violet-50 px-1.5 text-label text-violet-800" title="Diteruskan dari jalur kritis usulan di SIF">Sumber: SIF</span>@endif
                                    @if ($r['cp_status'])<span class="badge-{{ $r['cp_status'] }} ml-1" title="Status critical path cut-off ini"><span class="titik-{{ $r['cp_status'] }}"></span>CP: {{ $labelCp[$r['cp_status']] ?? $r['cp_status'] }}{{ $r['cp_deviasi_bulan'] ? ' ('.($r['cp_deviasi_bulan'] > 0 ? '+' : '').$r['cp_deviasi_bulan'].' bln)' : '' }}</span>@endif
                                    @if ($r['jadwal'] || $r['jadwal_mulai'])
                                        <span class="mt-1 block text-[11px] font-normal text-slate-500">Jadwal {{ $r['jadwal_mulai'] ?? '?' }} s.d. {{ $r['jadwal_akhir'] ?? '?' }}</span>
                                        @if ($r['jadwal'])
                                            <span class="mt-0.5 flex flex-wrap gap-0.5" role="img" aria-label="Jadwal bulanan: {{ collect($r['jadwal'])->map(fn ($j) => $j['bulan'].'/'.$j['tahun'].($j['rencana'] ? ' terjadwal' : '').($j['realisasi'] ? ' terealisasi' : ''))->implode(', ') }}">
                                                @foreach ($r['jadwal'] as $j)
                                                    <span @class(['inline-flex h-4 min-w-[2.1rem] items-center justify-center rounded px-0.5 text-[9.5px] font-normal',
                                                        'bg-green-600 text-white' => $j['realisasi'], 'border border-sky-500 bg-sky-50 text-sky-900' => $j['rencana'] && ! $j['realisasi'],
                                                        'bg-slate-100 text-slate-500' => ! $j['rencana'] && ! $j['realisasi']]) title="{{ $j['bulan'] }}/{{ $j['tahun'] }}: {{ $j['realisasi'] ? 'terealisasi' : 'terjadwal, belum terealisasi' }}">{{ $j['realisasi'] ? '✓' : '' }}{{ str_pad($j['bulan'], 2, '0', STR_PAD_LEFT) }}/{{ substr($j['tahun'], 2) }}</span>
                                                @endforeach
                                            </span>
                                        @endif
                                    @endif
                                    @if ($r['sumber_cp'] === 'SIF' && $bolehRealisasiSif)
                                        @php($bulanSif = collect($r['jadwal'])->map(fn ($j) => sprintf('%04d-%02d', $j['tahun'], $j['bulan'])))
                                        <details class="mt-1 text-[11px] font-normal">
                                            <summary class="cursor-pointer text-primer-700 hover:underline">Catat realisasi bulanan</summary>
                                            <form method="POST" action="{{ route('proyek.cp-sif.realisasi', [$psn, $r['id']]) }}" class="mt-1 space-y-1 rounded border border-slate-200 bg-white p-2">
                                                @csrf @method('PUT')
                                                <p class="text-slate-500">Centang bulan yang sudah terealisasi. Butir ini berasal dari SIF sehingga tidak memiliki tanda realisasi dari PEKS3.</p>
                                                <div class="flex flex-wrap gap-1">
                                                    @foreach ($bulanSif as $ix => $b)
                                                        <label class="inline-flex items-center gap-1 rounded border border-slate-200 px-1"><input type="checkbox" name="bulan[]" value="{{ $b }}" @checked($r['jadwal'][$ix]['realisasi'] ?? false)> {{ substr($b, 5) }}/{{ substr($b, 2, 2) }}</label>
                                                    @endforeach
                                                </div>
                                                <button class="tombol-primer px-2 py-0.5 text-[11px]">Simpan realisasi</button>
                                            </form>
                                        </details>
                                    @endif
                                </td>
                                <td class="py-2 pr-3">{{ $r['jenis'] ?? '–' }}</td>
                                <td class="max-w-[12rem] truncate py-2 pr-3" title="{{ $r['lokasi'] }}">{{ $r['lokasi'] ?? '–' }}</td>
                                <td class="angka py-2 pr-3 text-right">{{ $r['target_akhir'] !== null ? number_format($r['target_akhir'], 2, ',', '.').' '.$r['satuan'] : '–' }}</td>
                                <td class="py-2 pr-3">{{ $r['status_teks'] ?? '–' }}</td>
                                <td class="angka py-2 pr-3 text-right">{{ $r['deviasi_pp'] !== null ? number_format($r['deviasi_pp'], 1, ',', '.').' pp' : '–' }}</td>
                                <td class="py-2">
                                    @if ($r['status_progres'])
                                        <span class="badge-{{ $r['status_progres'] }}"><span class="titik-{{ $r['status_progres'] }}"></span>{{ $labelStatus[$r['status_progres']] ?? $r['status_progres'] }}</span>
                                    @else
                                        <span class="label">{{ $r['jadwal'] ? 'Dipantau lewat jadwal bulanan' : 'Tidak bertarget tahun ini' }}</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    @endforeach
                </tbody>
            </table>
        </div>
    @else
        <p class="text-slate-500">Belum ada KP/RO untuk PSN ini.</p>
    @endif
</section>
