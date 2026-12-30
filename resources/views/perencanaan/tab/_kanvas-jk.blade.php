{{-- Diagram jalur kritis sesuai tata letak kanvas SIF (kesiapan.jalur_kritis[].x/y/w/h + jalur_kritis_anotasi[]; ERD 18 Des 2026). --}}
@php
    $kotak = $usulan->jalurKritis->filter(fn ($l) => isset($l->kanvas['x'], $l->kanvas['y']))->keyBy('kode');
    $anotasi = collect($usulan->psi?->diagram_jalur_kritis ?? [])->filter(fn ($a) => isset($a['x'], $a['y']));
    $ukur = fn ($k) => [(float) $k['x'], (float) $k['y'], max(60, (float) ($k['w'] ?? 190)), ((float) ($k['h'] ?? 0)) > 0 ? (float) $k['h'] : 64];
    $semua = $kotak->map(fn ($l) => $ukur($l->kanvas))->merge($anotasi->map(fn ($a) => $ukur($a + ['h' => $a['h'] ?? 24])));
    $minX = $semua->min(fn ($b) => $b[0]) - 16;
    $minY = $semua->min(fn ($b) => $b[1]) - 16;
    $lebar = $semua->max(fn ($b) => $b[0] + $b[2]) - $minX + 16;
    $tinggi = $semua->max(fn ($b) => $b[1] + $b[3]) - $minY + 16;
@endphp
@if ($kotak->isNotEmpty())
    <div class="mb-4 overflow-x-auto rounded-lg border border-slate-200 bg-white">
        <svg viewBox="{{ $minX }} {{ $minY }} {{ $lebar }} {{ $tinggi }}" width="{{ $lebar }}" height="{{ $tinggi }}" class="max-w-none" role="img"
             aria-label="Diagram jalur kritis sesuai tata letak SIF, {{ $kotak->count() }} kegiatan">
            <defs><marker id="panah-jk" viewBox="0 0 10 10" refX="9" refY="5" markerWidth="7" markerHeight="7" orient="auto-start-reverse"><path d="M0 0 10 5 0 10z" fill="#64748b"/></marker></defs>
            @foreach ($anotasi as $a)
                @php([$x, $y, $w, $h] = $ukur($a + ['h' => $a['h'] ?? 24]))
                @if (($a['bentuk'] ?? 'teks') === 'garis')
                    <line x1="{{ $x }}" y1="{{ $y }}" x2="{{ $x + $w }}" y2="{{ $y }}" stroke="{{ $a['tepi'] ?? '#94a3b8' }}" @if ($a['putus'] ?? false) stroke-dasharray="6 4" @endif/>
                @elseif (($a['bentuk'] ?? 'teks') !== 'teks')
                    <rect x="{{ $x }}" y="{{ $y }}" width="{{ $w }}" height="{{ $h }}" rx="{{ ($a['bentuk'] ?? '') === 'bulat' ? 10 : 2 }}" fill="{{ ($a['bentuk'] ?? '') === 'bingkai' ? 'none' : ($a['isi'] ?? '#ffffff') }}" stroke="{{ $a['tepi'] ?? '#94a3b8' }}" @if ($a['putus'] ?? false) stroke-dasharray="6 4" @endif/>
                @endif
                @if (filled($a['teks'] ?? null))
                    <text x="{{ $x + 6 }}" y="{{ $y + 15 }}" font-size="12" fill="{{ $a['warna_teks'] ?? '#334155' }}">{{ $a['teks'] }}</text>
                @endif
            @endforeach
            @foreach ($kotak as $l)
                @php([$x2, $y2, , $h2] = $ukur($l->kanvas))
                @foreach ($l->sebelumnya ?? [] as $p)
                    @continue(! $kotak->has($p))
                    @php([$x1, $y1, $w1, $h1] = $ukur($kotak[$p]->kanvas))
                    <path d="M{{ $x1 + $w1 }} {{ $y1 + $h1 / 2 }} C{{ $x1 + $w1 + 30 }} {{ $y1 + $h1 / 2 }} {{ $x2 - 30 }} {{ $y2 + $h2 / 2 }} {{ $x2 - 2 }} {{ $y2 + $h2 / 2 }}"
                          fill="none" stroke="{{ $l->is_jalur_kritis && $kotak[$p]->is_jalur_kritis ? '#d97706' : '#94a3b8' }}" stroke-width="{{ $l->is_jalur_kritis && $kotak[$p]->is_jalur_kritis ? 2 : 1.3 }}" marker-end="url(#panah-jk)"/>
                @endforeach
            @endforeach
            @foreach ($kotak as $l)
                @php([$x, $y, $w, $h] = $ukur($l->kanvas))
                <g>
                    <title>{{ $l->kode }} · {{ $l->kegiatan }}{{ $l->target_selesai ? ' · '.$l->target_selesai : '' }}{{ $l->durasi_bulan ? ' · '.$l->durasi_bulan.' bln' : '' }}</title>
                    <rect x="{{ $x }}" y="{{ $y }}" width="{{ $w }}" height="{{ $h }}" rx="6" fill="{{ $l->is_jalur_kritis ? '#fef3c7' : '#ffffff' }}" stroke="{{ $l->is_jalur_kritis ? '#d97706' : '#94a3b8' }}" stroke-width="{{ $l->is_jalur_kritis ? 1.6 : 1 }}"/>
                    <text x="{{ $x + 8 }}" y="{{ $y + 16 }}" font-size="11" font-weight="600" fill="#0f172a">{{ \Illuminate\Support\Str::limit($l->kegiatan, (int) ($w / 6.4)) }}</text>
                    <text x="{{ $x + 8 }}" y="{{ $y + 32 }}" font-size="10.5" fill="#475569">{{ $l->target_selesai ?: '–' }}{{ $l->durasi_bulan ? ' · '.rtrim(rtrim(number_format($l->durasi_bulan, 1, ',', ''), '0'), ',').' bln' : '' }}</text>
                    @if ($l->is_jalur_kritis)<text x="{{ $x + 8 }}" y="{{ $y + 48 }}" font-size="10" font-weight="600" fill="#92400e">Jalur kritis</text>@endif
                </g>
            @endforeach
        </svg>
    </div>
    <p class="label -mt-2 mb-4 font-normal">Tata letak mengikuti diagram yang digambar pengusul di SIF. Bingkai oranye = kegiatan jalur kritis; arahkan kursor ke kotak untuk nama lengkap.</p>
@endif
