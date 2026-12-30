{{--
    Isi Laporan Semester PSN (web & PDF). Variabel: $d (LaporanSemesterService::susun), $filter (label filter aktif),
    $cfg (config laporan_semester), $grafik (data URI SVG tren), $dibuat.
    Gaya memakai laporan.presiden._gaya (kelas .lp).
--}}
@php
    $n = fn ($v, $dg = 1) => $v === null ? '–' : number_format((float) $v, $dg, ',', '.');
    $labelStatus = collect(\App\Enums\StatusProgres::cases())->mapWithKeys(fn ($s) => [$s->value => $s->label()])->all();
    $badge = fn (?string $s) => $s ? '<span class="badge b-'.e($s).'"><span class="titik"></span>'.e($labelStatus[$s] ?? $s).'</span>' : '–';
    $nilaiPenilaian = ['MEMBAIK' => ['ON_TRACK', 'Membaik'], 'TETAP' => ['TANPA_DATA', 'Tetap'], 'MEMBURUK' => ['TERLAMBAT', 'Memburuk']];
    $penilaian = fn (?string $p) => $p ? '<span class="badge b-'.$nilaiPenilaian[$p][0].'"><span class="titik"></span>'.$nilaiPenilaian[$p][1].'</span>' : '';
    $tanda = fn ($v, $dg) => $v === null ? '–' : ($v > 0 ? '+' : '').$n($v, $dg);
    $nilaiSatuan = fn ($v, array $r) => $v === null ? '–' : $n($v, $r['desimal']).($r['satuan'] === '%' ? '%' : ' '.$r['satuan']);
    $per = $d['periode'];
    $p = $d['perubahan'];
    $i = $d['isu'];
@endphp
<div class="lp">
    <div class="kop">
        <div class="instansi">KEMENTERIAN PERENCANAAN PEMBANGUNAN NASIONAL/BAPPENAS</div>
        <h1>{{ $cfg['judul'] }} · {{ $per['label'] }}</h1>
        <table class="meta">
            <tr><td class="k">Periode</td><td>{{ $per['mulai'] }} – {{ $per['selesai'] }}</td></tr>
            <tr><td class="k">Posisi data</td><td>Cut-off {{ $per['akhir_tanggal'] }} ({{ $per['jumlah_cutoff'] }} cut-off bulanan dalam semester)@unless ($per['lengkap']) · <strong>semester berjalan, angka sementara</strong>@endunless</td></tr>
            <tr><td class="k">Pembanding</td><td>{{ $per['pembanding_tanggal'] ? 'Cut-off '.$per['pembanding_tanggal'].' (akhir semester sebelumnya)' : 'Belum ada cut-off sebelum semester ini' }}</td></tr>
            <tr><td class="k">Cakupan</td><td>{{ $filter ? collect($filter)->map(fn ($v, $k) => "$k: $v")->implode('; ') : 'Seluruh PSN aktif' }}</td></tr>
            <tr><td class="k">Penyusun</td><td>{{ $cfg['penyusun'] }}</td></tr>
        </table>
    </div>

    <h2>1. Pokok-Pokok Laporan</h2>
    <ol class="pokok">
        @foreach ($d['pokok'] as $kalimat)<li>{{ $kalimat }}</li>@endforeach
    </ol>

    <h2>2. Kinerja Utama Semester</h2>
    <table>
        <tr><th>Indikator</th><th class="r" style="width:17%">Awal semester</th><th class="r" style="width:17%">Akhir semester</th><th class="r" style="width:13%">Perubahan</th><th class="c" style="width:12%">Penilaian</th></tr>
        @foreach ($d['angka'] as $r)
            <tr>
                <td>{{ $r['label'] }}</td>
                <td class="r">{{ $nilaiSatuan($r['awal'], $r) }}</td>
                <td class="r"><strong>{{ $nilaiSatuan($r['akhir'], $r) }}</strong></td>
                <td class="r">{{ $r['selisih'] === null ? '–' : $tanda($r['selisih'], $r['desimal']).' '.($r['satuan'] === '%' ? 'pp' : $r['satuan']) }}</td>
                <td class="c">{!! $penilaian($r['penilaian']) !!}</td>
            </tr>
        @endforeach
    </table>
    <p class="catatan">Awal semester = posisi cut-off pembanding; akhir semester = cut-off terakhir dalam semester. Realisasi anggaran bersifat kumulatif per tahun anggaran sehingga tidak dinilai antarsemester.</p>

    <h2>3. Perkembangan Bulanan</h2>
    @if ($d['tren'])
        <img src="{{ $grafik }}" alt="Grafik progres fisik rencana dan realisasi per bulan" style="width:100%; height:auto; max-width:640px">
        <table style="margin-top:4px">
            <tr><th>Cut-off</th><th class="r">Rencana fisik</th><th class="r">Realisasi fisik</th><th class="r">Deviasi</th><th class="r">Realisasi anggaran</th><th class="r">PSN kritis</th><th class="r">PSN melapor</th></tr>
            @foreach ($d['tren'] as $t)
                <tr>
                    <td>{{ $t['bulan'] }}</td>
                    <td class="r">{{ $t['rencana'] === null ? '–' : $n($t['rencana']).'%' }}</td>
                    <td class="r">{{ $t['realisasi'] === null ? '–' : $n($t['realisasi']).'%' }}</td>
                    <td class="r">{{ $t['deviasi'] === null ? '–' : $tanda($t['deviasi'], 1).' pp' }}</td>
                    <td class="r">{{ $t['serapan'] === null ? '–' : $n($t['serapan']).'%' }}</td>
                    <td class="r">{{ $n($t['kritis'], 0) }}</td>
                    <td class="r">{{ $t['melapor'] }} / {{ $t['total'] }}</td>
                </tr>
            @endforeach
        </table>
    @endif

    <h2>4. Perubahan Status PSN</h2>
    <p>
        Dibanding akhir semester sebelumnya: {!! $penilaian('MEMBAIK') !!} {{ $p['jumlah']['MEMBAIK'] }} PSN &nbsp;
        {!! $penilaian('TETAP') !!} {{ $p['jumlah']['TETAP'] }} PSN &nbsp; {!! $penilaian('MEMBURUK') !!} {{ $p['jumlah']['MEMBURUK'] }} PSN;
        {{ $p['jumlah']['TIDAK_TERBANDING'] }} PSN tidak terbanding (Tanpa Data di salah satu posisi) dan {{ $p['jumlah']['BARU'] }} PSN baru tercatat aktif.
        {{ $p['masuk_kritis'] }} PSN masuk dan {{ $p['keluar_kritis'] }} PSN keluar dari kategori kritis (K4).
    </p>
    @foreach ([['memburuk', 'PSN dengan status memburuk', 'jumlah_memburuk'], ['membaik', 'PSN dengan status membaik', 'jumlah_membaik']] as [$kunci, $judul, $jumlah])
        <h3 style="margin-top:6px">{{ $judul }}</h3>
        @if ($p[$kunci])
            <table>
                <tr><th style="width:18px">No</th><th>PSN</th><th style="width:16%">Klaster</th><th class="c" style="width:12%">Awal</th><th class="c" style="width:12%">Akhir</th><th class="r" style="width:10%">Realisasi fisik</th><th class="r" style="width:9%">Deviasi</th></tr>
                @foreach ($p[$kunci] as $x => $r)
                    <tr>
                        <td>{{ $x + 1 }}</td>
                        <td><strong>{{ $r['nama'] }}</strong> <span class="kecil">{{ $r['kode'] }}</span></td>
                        <td>{{ $r['klaster'] ?? '–' }}</td>
                        <td class="c">{!! $badge($r['status_awal']) !!}</td>
                        <td class="c">{!! $badge($r['status_akhir']) !!}</td>
                        <td class="r">{{ $r['realisasi_akhir'] === null ? '–' : $n($r['realisasi_akhir']).'%' }}@if ($r['kenaikan_fisik'] !== null)<br><span class="kecil">{{ $tanda($r['kenaikan_fisik'], 1) }} pp</span>@endif</td>
                        <td class="r">{{ $r['deviasi_akhir'] === null ? '–' : $tanda($r['deviasi_akhir'], 1).' pp' }}</td>
                    </tr>
                @endforeach
            </table>
            @if ($p[$jumlah] > count($p[$kunci]))<p class="catatan">Ditampilkan {{ count($p[$kunci]) }} dari {{ $p[$jumlah] }} PSN; daftar lengkap pada lampiran Excel.</p>@endif
        @else
            <p class="redup">Tidak ada.</p>
        @endif
    @endforeach
    <h3 style="margin-top:6px">PSN yang selesai pada semester ini</h3>
    @if ($p['selesai'])
        <table>
            <tr><th style="width:18px">No</th><th>PSN</th><th style="width:20%">Klaster</th><th style="width:20%">Status PSN</th><th class="r" style="width:12%">Indikasi (Rp T)</th></tr>
            @foreach ($p['selesai'] as $x => $r)
                <tr><td>{{ $x + 1 }}</td><td><strong>{{ $r['nama'] }}</strong> <span class="kecil">{{ $r['kode'] }}</span></td><td>{{ $r['klaster'] ?? '–' }}</td><td>{{ $r['status_psn'] }}</td><td class="r">{{ $r['investasi_triliun'] > 0 ? $n($r['investasi_triliun'], 2) : '–' }}</td></tr>
            @endforeach
        </table>
    @else
        <p class="redup">Belum ada PSN yang berubah status menjadi selesai pada semester ini.</p>
    @endif

    <h2>5. Kinerja per Klaster</h2>
    @php($t = $d['klaster']['total'])
    <table>
        <tr>
            <th>Klaster</th><th class="r">PSN</th>
            @foreach ($labelStatus as $kode => $l)<th class="c">{!! $badge($kode) !!}</th>@endforeach
            <th class="r">Fisik rata-rata</th><th class="r">Realisasi anggaran</th><th class="r">Membaik</th><th class="r">Memburuk</th><th class="r">Kritis</th>
        </tr>
        @foreach (array_merge($d['klaster']['baris'], [$t + ['total' => true]]) as $r)
            <tr @class(['koreksi' => $r['koreksi'] ?? false, 'total' => $r['total'] ?? false])>
                <td>{{ $r['label'] }}</td><td class="r">{{ $r['jumlah'] }}</td>
                @foreach ($labelStatus as $kode => $l)<td class="c">{{ $r['sel'][$kode] ?: '·' }}</td>@endforeach
                <td class="r">{{ $r['fisik'] === null ? '–' : $n($r['fisik']).'%' }}</td>
                <td class="r">{{ $r['serapan'] === null ? '–' : $n($r['serapan']).'%' }}</td>
                <td class="r">{{ $r['membaik'] }}</td><td class="r">{{ $r['memburuk'] }}</td><td class="r">{{ $r['kritis'] }}</td>
            </tr>
        @endforeach
    </table>
    <p class="catatan">Fisik rata-rata per klaster = rata-rata sederhana realisasi fisik PSN berdata. Status, membaik/memburuk, dan kritis pada posisi akhir semester.</p>

    <h2>6. Isu dan Hambatan</h2>
    <p>
        Selama semester tercatat <strong>{{ $i['baru'] }}</strong> isu baru dan <strong>{{ $i['selesai'] }}</strong> isu diselesaikan.
        Saat laporan dibuat ({{ $i['per_tanggal'] }}) masih terdapat <strong>{{ $i['terbuka'] }}</strong> isu terbuka pada {{ $i['psn_terbuka'] }} PSN,
        {{ $i['lewat_tenggat'] }} di antaranya melewati tenggat. Tingkat penyelesaian isu: {{ $i['penyelesaian_persen'] === null ? '–' : $n($i['penyelesaian_persen']).'%' }}.
    </p>
    @if ($i['kategori'])
        <table>
            <tr><th>Kategori hambatan</th><th class="r" style="width:13%">Isu baru</th><th class="r" style="width:13%">Diselesaikan</th><th class="r" style="width:13%">Masih terbuka</th><th class="r" style="width:13%">PSN terdampak</th></tr>
            @foreach ($i['kategori'] as $r)
                <tr><td>{{ $r['label'] }}</td><td class="r">{{ $r['baru'] }}</td><td class="r">{{ $r['selesai'] }}</td><td class="r">{{ $r['terbuka'] }}</td><td class="r">{{ $r['psn'] }}</td></tr>
            @endforeach
        </table>
    @endif
    <p class="catatan">Register isu tidak dibekukan per cut-off: isu baru/diselesaikan dihitung dari tanggal pencatatan dan tanggal selesai dalam semester; isu terbuka mengikuti kondisi saat laporan dibuat. Tingkat penyelesaian = diselesaikan ÷ (diselesaikan + masih terbuka).</p>

    <h2>7. Profil Risiko PSN</h2>
    @php($r = $d['risiko'])
    <table>
        <tr><th>Risiko residual tertinggi per PSN</th>@foreach (array_keys($r['akhir']) as $l)<th class="r">{{ $l }}</th>@endforeach</tr>
        <tr><td>Awal semester</td>@foreach (array_keys($r['akhir']) as $l)<td class="r">{{ $r['awal'] === null ? '–' : $r['awal'][$l] }}</td>@endforeach</tr>
        <tr><td><strong>Akhir semester</strong></td>@foreach (array_keys($r['akhir']) as $l)<td class="r"><strong>{{ $r['akhir'][$l] }}</strong></td>@endforeach</tr>
    </table>

    <p class="catatan" style="margin-top:8px">Seluruh angka dibaca dari snapshot cut-off terbit (sama dengan dashboard pada cut-off yang sama). Data per PSN (status awal/akhir, progres, anggaran, risiko, isu) tersedia pada lampiran Excel Laporan Semester.</p>
</div>
