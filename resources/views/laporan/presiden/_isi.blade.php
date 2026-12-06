{{--
    Isi Laporan Presiden (web & PDF). Variabel: $d (LaporanPresidenService::susun), $cutoff, $sebelumnya, $filter (label filter aktif),
    $cfg (config laporan_presiden), $peta (data URI SVG), $dibuat.
--}}
@php
    $n = fn ($v, $dg = 1) => $v === null ? '–' : number_format((float) $v, $dg, ',', '.');
    $labelStatus = collect(\App\Enums\StatusProgres::cases())->mapWithKeys(fn ($s) => [$s->value => $s->label()])->all();
    $badge = fn (?string $s) => $s ? '<span class="badge b-'.e($s).'"><span class="titik"></span>'.e($labelStatus[$s] ?? $s).'</span>' : '';
    $delta = function ($k, string $satuan = '') use ($n) {
        if (! $k || $k['sebelumnya'] === null) {
            return 'tidak ada pembanding';
        }
        $s = $k['nilai'] - $k['sebelumnya'];
        if (abs($s) < 0.05) {
            return 'sama dengan cut-off sebelumnya';
        }

        return ($s > 0 ? '+' : '').$n($s, abs($s - round($s)) < 0.05 ? 0 : 1).$satuan.' dari cut-off sebelumnya';
    };
    $a = $d['angka'];
    $tanggal = $cutoff->tanggal_cutoff->translatedFormat('j F Y');
@endphp
<div class="lp">
    <div class="kop">
        <div class="instansi">KEMENTERIAN PERENCANAAN PEMBANGUNAN NASIONAL/BAPPENAS</div>
        <h1>{{ $cfg['judul'] }}</h1>
        <table class="meta">
            <tr><td class="k">Kepada</td><td>Yth. {{ $cfg['kepada'] }}</td></tr>
            <tr><td class="k">Dari</td><td>{{ $cfg['dari'] }}</td></tr>
            <tr><td class="k">Posisi data</td><td>Cut-off {{ $tanggal }}@if ($sebelumnya) · pembanding {{ $sebelumnya->tanggal_cutoff->translatedFormat('F Y') }}@endif</td></tr>
            <tr><td class="k">Cakupan</td><td>{{ $filter ? collect($filter)->map(fn ($v, $k) => "$k: $v")->implode('; ') : 'Seluruh PSN aktif' }}</td></tr>
        </table>
    </div>

    {{-- 1. Pokok-pokok dan angka utama --}}
    <h2>1. Pokok-Pokok Laporan</h2>
    <ol class="pokok">
        @foreach ($d['pokok'] as $kalimat)<li>{{ $kalimat }}</li>@endforeach
    </ol>
    <table class="kpi" style="margin-top:6px">
        <tr>
            <td><div class="nama">PSN aktif</div><div class="nilai">{{ $n($a['total'], 0) }}</div><div class="kecil">{{ $a['psn'] ? $n($a['psn']['keluar'] ?? 0, 0).' PSN keluar tidak dihitung' : '' }}</div></td>
            <td><div class="nama">Indikasi pendanaan</div><div class="nilai">Rp {{ $n($a['investasi']['nilai'] ?? null) }} T</div><div class="kecil">{{ $delta($a['investasi'], ' T') }}</div></td>
            <td><div class="nama">Realisasi anggaran {{ $a['anggaran']['tahun'] }}</div><div class="nilai">{{ $a['anggaran']['persen'] === null ? '–' : $n($a['anggaran']['persen']).'%' }}</div><div class="kecil">Rp {{ $n($a['anggaran']['realisasi_triliun'], 2) }} T dari pagu Rp {{ $n($a['anggaran']['pagu_triliun'], 2) }} T</div></td>
            <td><div class="nama">PSN kritis (terlambat/risiko tinggi)</div><div class="nilai">{{ $n($a['kritis']['nilai'] ?? null, 0) }}</div><div class="kecil">{{ $delta($a['kritis']) }}</div></td>
        </tr>
    </table>
    <p class="catatan">
        Status progres PSN aktif:
        @foreach ($a['status'] as $s){!! $badge($s['kode']) !!} {{ $s['jumlah'] }}&nbsp;&nbsp;@endforeach
        · Progres fisik rata-rata {{ $n($a['fisik']['realisasi_persen']) }}% dari rencana {{ $n($a['fisik']['rencana_persen']) }}% ({{ $a['fisik']['cakupan_psn'] }} PSN berdata)
        · KP/RO tercapai {{ $n($a['ro']['tercapai'], 0) }} dari {{ $n($a['ro']['total'], 0) }}.
    </p>

    {{-- 2. PSN selesai / siap diresmikan --}}
    @php($p = $d['peresmian'])
    <h2>2. PSN Selesai dan Siap Diresmikan</h2>
    <p>{{ $p['selesai_tahun_ini'] }} PSN selesai dengan target {{ $p['tahun'] }} dan {{ $p['siap'] }} PSN berprogres fisik ≥ {{ $p['ambang'] }}% yang dapat dipersiapkan peresmiannya. Secara kumulatif {{ $p['selesai'] }} PSN telah selesai dan {{ $p['sebagian'] }} beroperasi sebagian.</p>
    @if ($p['daftar'])
        <table>
            <tr><th style="width:18px">No</th><th style="width:44%">PSN</th><th>K/L</th><th style="width:15%">Keterangan</th><th class="r" style="width:11%">Indikasi (Rp T)</th></tr>
            @foreach ($p['daftar'] as $i => $r)
                <tr><td>{{ $i + 1 }}</td><td><strong>{{ $r['nama'] }}</strong> <span class="kecil">{{ $r['kode'] }}</span></td><td>{{ implode(', ', $r['kl']) ?: '–' }}</td><td>{{ $r['keterangan'] }}</td><td class="r">{{ $r['investasi_triliun'] > 0 ? $n($r['investasi_triliun'], 2) : '–' }}</td></tr>
            @endforeach
        </table>
        @if ($p['jumlah_daftar'] > count($p['daftar']))<p class="catatan">Ditampilkan {{ count($p['daftar']) }} dari {{ $p['jumlah_daftar'] }} PSN (yang selesai dahulu, lalu indikasi pendanaan terbesar).</p>@endif
    @else
        <p class="redup">Belum ada PSN yang selesai pada tahun berjalan atau berprogres fisik ≥ {{ $p['ambang'] }}% pada cut-off ini.</p>
    @endif

    {{-- 3. Isu yang membutuhkan keputusan --}}
    @php($k = $d['keputusan'])
    <h2>3. Isu yang Membutuhkan Keputusan Pimpinan</h2>
    @if ($k['daftar'])
        <table>
            <tr><th style="width:18px">No</th><th style="width:20%">PSN</th><th style="width:31%">Permasalahan</th><th>Dukungan yang dibutuhkan</th><th style="width:16%">K/L · PIC</th></tr>
            @foreach ($k['daftar'] as $i => $r)
                <tr>
                    <td>{{ $i + 1 }}</td>
                    <td><strong>{{ $r['psn_nama'] }}</strong> <span class="kecil">{{ $r['psn_kode'] }}</span><br>
                        @if ($r['psn_kritis'])<span class="badge b-MERAH">PSN kritis</span> @endif
                        @if ($r['jalur_kritis'])<span class="badge b-PENANDA">Jalur kritis</span> @endif
                        @if ($r['lewat_tenggat'])<span class="badge b-MERAH">Lewat tenggat {{ $r['tenggat'] }}</span>@elseif ($r['tenggat'])<span class="kecil">Tenggat {{ $r['tenggat'] }}</span>@endif
                    </td>
                    <td>{{ $r['uraian'] }}</td>
                    <td>{{ $r['dukungan'] }}</td>
                    <td>{{ implode(', ', $r['kl']) ?: '–' }}@if ($r['pic'])<br><span class="kecil">{{ $r['pic'] }}</span>@endif</td>
                </tr>
            @endforeach
        </table>
        <p class="catatan">{{ count($k['daftar']) }} dari {{ $k['jumlah'] }} isu terbuka pada {{ $k['psn'] }} PSN yang mencantumkan kebutuhan dukungan, paling banyak {{ $k['per_psn'] }} isu per PSN. Urutan: PSN kritis, KP/RO jalur kritis, lewat tenggat, lalu indikasi pendanaan terbesar.</p>
    @else
        <p class="redup">Tidak ada isu terbuka yang mencantumkan kebutuhan dukungan pada cut-off ini.</p>
    @endif

    {{-- 4. Hambatan lintas K/L --}}
    @php($l = $d['lintas'])
    <h2>4. Hambatan Lintas Kementerian/Lembaga</h2>
    @if ($l['kategori'])
        <table>
            <tr><th>Kategori hambatan</th><th class="r">Isu</th><th class="r">PSN</th><th class="r">PSN kritis</th><th class="r">K/L</th><th>K/L dengan isu terbanyak</th></tr>
            @foreach ($l['kategori'] as $r)
                <tr><td><strong>{{ $r['label'] }}</strong>@if ($r['lintas']) <span class="badge b-PENANDA">Lintas K/L</span>@endif</td><td class="r">{{ $r['isu'] }}</td><td class="r">{{ $r['psn'] }}</td><td class="r">{{ $r['psn_kritis'] }}</td><td class="r">{{ $r['jumlah_kl'] }}</td><td>{{ implode('; ', $r['kl']) }}</td></tr>
            @endforeach
        </table>
        <p class="catatan">Kategori ditentukan dari kata kunci uraian isu dan kebutuhan dukungan. Lintas K/L = dialami oleh ≥ {{ $cfg['lintas_kl_min'] }} K/L.</p>
    @else
        <p class="redup">Tidak ada isu terbuka.</p>
    @endif

    {{-- 5. Status per klaster --}}
    <h2>5. Status per Klaster</h2>
    <table>
        <tr><th style="width:30%">Klaster</th><th class="r">PSN</th><th class="r">Indikasi (Rp T)</th>
            @foreach ($labelStatus as $kode => $lbl)<th class="c">{!! $badge($kode) !!}</th>@endforeach
            <th class="r">Kritis</th><th class="r">Isu terbuka</th></tr>
        @foreach ($d['klaster']['baris'] as $r)
            <tr @class(['koreksi' => $r['koreksi'] ?? false])><td>{{ $r['label'] }}</td><td class="r">{{ $r['jumlah'] }}</td><td class="r">{{ $n($r['investasi_triliun'], 2) }}</td>
                @foreach ($labelStatus as $kode => $lbl)<td class="c">{{ $r['sel'][$kode] ?: '·' }}</td>@endforeach
                <td class="r">{{ $r['kritis'] }}</td><td class="r">{{ $r['isu'] }}</td></tr>
        @endforeach
        @php($t = $d['klaster']['total'])
        <tr class="total"><td>Total</td><td class="r">{{ $t['jumlah'] }}</td><td class="r">{{ $n($t['investasi_triliun'], 2) }}</td>
            @foreach ($labelStatus as $kode => $lbl)<td class="c">{{ $t['sel'][$kode] }}</td>@endforeach
            <td class="r">{{ $t['kritis'] }}</td><td class="r">{{ $t['isu'] }}</td></tr>
    </table>

    {{-- 6. Sebaran --}}
    @php($pv = $d['provinsi'])
    <h2>6. Sebaran PSN per Provinsi</h2>
    <table class="dua">
        <tr>
            <td style="width:66%; padding-right:8px"><img class="peta" src="{{ $peta }}" alt="Peta gelembung sebaran PSN per provinsi"></td>
            <td>
                <table>
                    <tr><th>Provinsi</th><th class="r">PSN</th><th class="r">Kritis</th></tr>
                    @foreach (array_slice($pv['baris'], 0, 10) as $r)
                        <tr><td>{{ $r['label'] }}</td><td class="r">{{ $r['jumlah'] }}</td><td class="r">{{ $r['kritis'] }}</td></tr>
                    @endforeach
                </table>
            </td>
        </tr>
    </table>
    <p class="catatan">PSN tersebar di {{ $pv['jumlah_provinsi'] }} provinsi; {{ $pv['nasional'] }} PSN berlingkup nasional. PSN multi-provinsi dihitung di setiap provinsinya. Titik = pusat provinsi.</p>

    @if ($lampiran ?? true)
        {{-- 7. Lampiran per PSN prioritas --}}
        @foreach ($d['lampiran']['daftar'] as $i => $r)
            <div class="ganti-halaman"></div>
            <h2>Lampiran {{ $i + 1 }}. {{ $r['nama'] }}</h2>
            <p class="kecil">PSN prioritas: {{ implode(' · ', $r['alasan']) }} · indikasi pendanaan Rp {{ $n($r['investasi_triliun'], 2) }} T</p>
            <table class="identitas">
                <tr><td class="k">Kode PSN</td><td>{{ $r['kode'] ?? '–' }}</td></tr>
                <tr><td class="k">Klaster</td><td>{{ $r['klaster'] ?? '–' }}</td></tr>
                <tr><td class="k">K/L pengampu</td><td>{{ implode(', ', $r['kl']) ?: '–' }}</td></tr>
                <tr><td class="k">Penanggung jawab</td><td>{{ implode('; ', $r['penanggung_jawab']) ?: '–' }}</td></tr>
                <tr><td class="k">Lokasi</td><td>{{ implode(', ', $r['lokasi']) ?: '–' }}</td></tr>
                <tr><td class="k">Status PSN</td><td>{{ $r['status_psn'] ?? '–' }} · target selesai {{ $r['tahun_selesai'] ?? '–' }}</td></tr>
            </table>
            <h3 style="margin-top:8px">Kinerja s.d. {{ $tanggal }}</h3>
            <table>
                <tr><th>Progres fisik rencana</th><th>Realisasi</th><th>Deviasi</th><th>Status</th><th>Pagu {{ $a['anggaran']['tahun'] }}</th><th>Realisasi anggaran</th><th>Risiko residual</th><th>Pembaruan</th></tr>
                <tr>
                    <td>{{ $r['rencana'] === null ? '–' : $n($r['rencana']).'%' }}</td>
                    <td>{{ $r['realisasi'] === null ? '–' : $n($r['realisasi']).'%' }}</td>
                    <td>{{ $r['deviasi'] === null ? '–' : $n($r['deviasi']).' pp' }}</td>
                    <td>{!! $badge($r['status_progres']) !!}</td>
                    <td>{{ $r['pagu_miliar'] === null ? '–' : 'Rp '.$n($r['pagu_miliar'], 2).' M' }}</td>
                    <td>{{ $r['realisasi_anggaran_miliar'] === null ? '–' : 'Rp '.$n($r['realisasi_anggaran_miliar'], 2).' M' }}{{ $r['serapan_persen'] !== null ? ' ('.$n($r['serapan_persen']).'%)' : '' }}</td>
                    <td>{{ $r['risiko'] ?? '–' }}</td>
                    <td>{{ $r['pembaruan'] ?? '–' }}</td>
                </tr>
            </table>
            <h3 style="margin-top:8px">Permasalahan dan dukungan yang dibutuhkan</h3>
            @if ($r['isu'])
                <table>
                    <tr><th style="width:18px">No</th><th>Permasalahan</th><th>Dukungan yang dibutuhkan</th><th style="width:15%">PIC · tenggat</th></tr>
                    @foreach ($r['isu'] as $j => $x)
                        <tr><td>{{ $j + 1 }}</td><td>{{ $x['uraian'] }}@if ($x['jalur_kritis']) <span class="badge b-PENANDA">Jalur kritis</span>@endif</td><td>{{ $x['dukungan'] ?? '–' }}</td><td>{{ $x['pic'] ?? '–' }}@if ($x['tenggat'])<br><span class="kecil">{{ $x['tenggat'] }}</span>@endif</td></tr>
                    @endforeach
                </table>
                @if ($r['isu_lain'])<p class="catatan">Dan {{ $r['isu_lain'] }} isu terbuka lainnya (lihat menu Risiko &amp; Isu).</p>@endif
            @else
                <p class="redup">Belum ada isu terbuka yang tercatat. Mohon K/L melengkapi isu dan kebutuhan dukungan di SIRENDA.</p>
            @endif
        @endforeach
        @if ($d['lampiran']['jumlah_kritis'] > count($d['lampiran']['daftar']))
            <p class="catatan">Lampiran memuat {{ count($d['lampiran']['daftar']) }} dari {{ $d['lampiran']['jumlah_kritis'] }} PSN kritis dengan indikasi pendanaan terbesar.</p>
        @endif
    @endif
</div>
