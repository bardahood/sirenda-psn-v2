<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>{{ $cfg['judul'] }} {{ $d['periode']['label'] }}</title>
@include('laporan.presiden._gaya')
<style>
    @page { margin: 26px 30px 34px; }
    body { margin: 0; }
    .kaki { position: fixed; bottom: -20px; left: 0; right: 0; font-family: 'DejaVu Sans', sans-serif; font-size: 7.5px; color: #64748b; border-top: 1px solid #e2e8f0; padding-top: 2px; }
    .kaki .hal:after { content: counter(page); }
</style>
</head>
<body>
<div class="kaki">
    <table style="width:100%; border-collapse:collapse"><tr>
        <td style="border:0; padding:0">SIRENDA PSN · Kementerian PPN/Bappenas · {{ $d['periode']['label'] }} · cut-off {{ $d['periode']['akhir_tanggal'] }} · dicetak {{ $dibuat->format('d/m/Y H:i') }} oleh {{ $oleh }}</td>
        <td style="border:0; padding:0; text-align:right">Halaman <span class="hal"></span></td>
    </tr></table>
</div>
@include('laporan.semester._isi')
</body>
</html>
