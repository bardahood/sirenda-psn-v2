{{-- Baris "Output utama" B2.a/B2.b Form Pengendalian: volume KP/RO (Target/Realisasi Unit SIRENDA) per satuan. --}}
@php
    $o = $b2['output'];
    $vol = fn ($v) => $v === null ? '–' : rtrim(rtrim(number_format($v, 2, ',', '.'), '0'), ',');
@endphp
<tr><td><b>Output utama</b> (sesuai output akhir A11)</td>
    @if ($o['baris'])
        <td class="auto">@foreach ($o['baris'] as $r)<div>{{ $r['satuan'] ?? '(satuan belum diisi)' }}</div>@endforeach</td>
        @foreach (['target_akhir', 'target', 'realisasi'] as $k)
            <td class="kanan auto">@foreach ($o['baris'] as $r)<div>{{ $vol($r[$k]) }}</div>@endforeach</td>
        @endforeach
    @else
        <td>.........<div class="hint">{{ $contohSatuan }}</div></td><td></td><td></td><td></td>
    @endif
    <td><span class="hint">{{ $petunjuk }}</span>
        @if ($o['baris'])
            <div class="auto kecil">SIRENDA: jumlah Target/Realisasi Unit KP/RO per satuan, kumulatif s.d. {{ $posisi }}{{ $o['lainnya'] ? "; {$o['lainnya']} satuan lain tidak dicetak" : '' }}.</div>
        @endif
        @if ($b2['ro'] && $b2['ro'][1])<div class="auto kecil">SIRENDA: {{ $b2['ro'][0] }} dari {{ $b2['ro'][1] }} KP/RO tercapai.</div>@endif</td></tr>
