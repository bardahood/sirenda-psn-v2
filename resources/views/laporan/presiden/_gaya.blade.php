{{-- Gaya Laporan Presiden: satu set untuk tampilan web dan PDF (dompdf: tanpa flex/grid, tata letak memakai tabel). --}}
<style>
    .lp { font-family: 'DejaVu Sans', 'Plus Jakarta Sans', Arial, sans-serif; font-size: 9px; line-height: 1.35; color: #1e293b; }
    .lp h1 { font-size: 16px; line-height: 1.25; color: #0e2747; margin: 2px 0 2px; }
    .lp h2 { font-size: 11px; color: #0e2747; margin: 10px 0 4px; padding-bottom: 3px; border-bottom: 1.5px solid #0e2747; text-transform: uppercase; letter-spacing: .02em; }
    .lp h3 { font-size: 12px; color: #0e2747; margin: 0 0 4px; }
    .lp p { margin: 0 0 4px; }
    .lp table { width: 100%; border-collapse: collapse; }
    .lp th { background: #eef2f8; color: #0e2747; text-align: left; font-weight: bold; font-size: 8.5px; }
    .lp th, .lp td { padding: 2px 4px; border-bottom: 1px solid #e2e8f0; vertical-align: top; }
    .lp .r { text-align: right; white-space: nowrap; }
    .lp .c { text-align: center; }
    .lp .kecil { font-size: 8px; color: #475569; }
    .lp .redup { color: #64748b; }
    .lp .kop { border-bottom: 3px double #0e2747; padding-bottom: 6px; margin-bottom: 6px; }
    .lp .kop .instansi { font-size: 9px; font-weight: bold; letter-spacing: .08em; color: #334155; }
    .lp .meta td { border: 0; padding: 1px 6px 1px 0; font-size: 9.5px; }
    .lp .meta td.k { width: 92px; color: #475569; }
    .lp .pokok { margin: 0; padding-left: 16px; list-style: decimal; }
    .lp .pokok li { margin-bottom: 2px; }
    .lp .kpi td { border: 1px solid #cbd5e1; width: 25%; padding: 4px 6px; }
    .lp .kpi .nilai { font-size: 15px; font-weight: bold; color: #0e2747; line-height: 1.2; }
    .lp .kpi .nama { font-size: 9px; color: #475569; }
    .lp .badge { display: inline-block; padding: 0 4px; border-radius: 7px; font-size: 7.5px; font-weight: bold; border: 1px solid; white-space: nowrap; line-height: 11px; }
    .lp .titik { display: inline-block; width: 6px; height: 6px; border-radius: 3px; margin-right: 3px; }
    .lp .b-ON_TRACK { background: #f0fdf4; color: #166534; border-color: #86c49c; } .lp .b-ON_TRACK .titik { background: #16a34a; }
    .lp .b-BERISIKO { background: #fffbeb; color: #78350f; border-color: #e0b45a; } .lp .b-BERISIKO .titik { background: #d97706; }
    .lp .b-TERLAMBAT { background: #fef2f2; color: #991b1b; border-color: #e59a9a; } .lp .b-TERLAMBAT .titik { background: #dc2626; }
    .lp .b-TANPA_DATA { background: #f1f5f9; color: #334155; border-color: #a5b1c2; } .lp .b-TANPA_DATA .titik { background: #64748b; }
    .lp .b-PENANDA { background: #fff; color: #0e2747; border-color: #94a3b8; }
    .lp .b-MERAH { background: #fef2f2; color: #991b1b; border-color: #e59a9a; }
    .lp .total td { font-weight: bold; border-top: 1.5px solid #94a3b8; }
    .lp .koreksi td { font-style: italic; color: #92400e; }
    .lp .dua > tbody > tr > td { border: 0; padding: 0; vertical-align: top; }
    .lp .kotak { border: 1px solid #cbd5e1; padding: 6px 8px; }
    .lp .ganti-halaman { page-break-before: always; }
    .lp .identitas td { border-bottom: 1px solid #eef2f6; }
    .lp .identitas td.k { width: 120px; color: #475569; }
    .lp .catatan { font-size: 8px; color: #475569; margin-top: 3px; }
    .lp img.peta { width: 100%; height: auto; }
</style>
