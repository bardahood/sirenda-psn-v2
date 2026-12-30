<?php

namespace App\Http\Controllers;

use App\Enums\StatusProgres;
use App\Exports\LaporanSemesterExport;
use App\Exports\RegisterRisikoExport;
use App\Exports\RekapPengisianExport;
use App\Models\PeriodeCutoff;
use App\Services\DashboardService;
use App\Services\LaporanPresidenService;
use App\Services\LaporanSemesterService;
use App\Support\Dashboard\FilterGlobal;
use App\Support\Dashboard\KamusIndikator;
use App\Support\Dokumen\GrafikGaris;
use App\Support\Dokumen\LaporanPresidenWord;
use App\Support\Dokumen\LaporanSemesterWord;
use App\Support\Dokumen\PetaGelembung;
use App\Support\Referensi\Kementerian;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;

class LaporanController extends Controller
{
    /** Laporan Presiden: pratinjau per cut-off & filter global, dengan unduhan PDF dan Word. */
    public function index(Request $r, DashboardService $d, LaporanPresidenService $lp)
    {
        $f = FilterGlobal::fromRequest($r);
        $c = $d->cutoff($f);

        return view('laporan.index', $c ? $this->dataPresiden($r, $f, $c, $d, $lp) : ['cutoff' => null]);
    }

    public function presidenPdf(Request $r, DashboardService $d, LaporanPresidenService $lp)
    {
        $f = FilterGlobal::fromRequest($r);
        $c = $d->cutoff($f) ?? abort(404, 'Belum ada cut-off yang diterbitkan.');

        return Pdf::loadView('laporan.presiden.pdf', $this->dataPresiden($r, $f, $c, $d, $lp))->setPaper('a4', 'portrait')
            ->download("laporan-presiden-psn_{$c->kode}.pdf");
    }

    public function presidenDocx(Request $r, DashboardService $d, LaporanPresidenService $lp)
    {
        $f = FilterGlobal::fromRequest($r);
        $c = $d->cutoff($f) ?? abort(404, 'Belum ada cut-off yang diterbitkan.');
        $x = $this->dataPresiden($r, $f, $c, $d, $lp);

        return response(LaporanPresidenWord::buat($x['d'], $c, $x['sebelumnya'], $x['filter'], $x['cfg']), 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'Content-Disposition' => "attachment; filename=\"laporan-presiden-psn_{$c->kode}.docx\"",
        ]);
    }

    /** Arsip laporan per cut-off terbit (nasional, tanpa filter). */
    public function arsip()
    {
        $periode = PeriodeCutoff::where('status', 'TERBIT')->orderByDesc('tanggal_cutoff')->get();
        $jumlah = fn (string $t) => DB::table($t)->whereIn('periode_cutoff_id', $periode->pluck('id'))->groupBy('periode_cutoff_id')
            ->selectRaw('periode_cutoff_id, COUNT(*) AS n')->pluck('n', 'periode_cutoff_id');
        $pengisian = DB::table('pengisian_psn')->whereIn('periode_cutoff_id', $periode->pluck('id'))->groupBy('periode_cutoff_id', 'status')
            ->selectRaw('periode_cutoff_id, status, COUNT(*) AS n')->get()->groupBy('periode_cutoff_id');

        return view('laporan.arsip', ['periode' => $periode, 'psn' => $jumlah('snapshot_psn'), 'risiko' => $jumlah('snapshot_risiko'), 'pengisian' => $pengisian]);
    }

    public function risikoXlsx(Request $r, DashboardService $d)
    {
        $f = FilterGlobal::fromRequest($r);
        $c = $d->cutoff($f) ?? abort(404, 'Belum ada cut-off yang diterbitkan.');

        return Excel::download(new RegisterRisikoExport($c, $f), "register-risiko-psn_{$c->kode}.xlsx");
    }

    public function pengisianXlsx(Request $r, DashboardService $d)
    {
        $c = $d->cutoff(FilterGlobal::fromRequest($r)) ?? abort(404, 'Belum ada cut-off yang diterbitkan.');

        return Excel::download(new RekapPengisianExport($c), "rekap-pengisian-psn_{$c->kode}.xlsx");
    }

    /** PDF Ringkasan Eksekutif sesuai cut-off & filter global (angka sama dengan dashboard). */
    public function ringkasanPdf(Request $r, DashboardService $d)
    {
        $f = FilterGlobal::fromRequest($r);
        $c = $d->cutoff($f) ?? abort(404, 'Belum ada cut-off yang diterbitkan.');

        $data = [
            'cutoff' => $c,
            'sebelumnya' => $c->sebelumnya(),
            'filter' => $this->labelFilter($f, $d),
            'kamus' => KamusIndikator::DAFTAR,
            'kpi' => collect($d->kpi($c, $f))->keyBy('kode'),
            'progres' => $d->progres($c, $f),
            'klaster' => $d->distribusi($c, $f, 'klaster'),
            'provinsi' => array_slice($d->distribusi($c, $f, 'provinsi'), 0, 10),
            'dana' => $d->distribusi($c, $f, 'dana'),
            'tahapan' => $d->tahapan($c, $f),
            'roKritis' => $d->roKritis($c, $f),
            'statusData' => $d->statusData($c, $f),
            'dibuat' => now(),
            'oleh' => $r->user()->name,
        ];

        return Pdf::loadView('laporan.ringkasan-pdf', $data)->setPaper('a4', 'portrait')
            ->download("ringkasan-eksekutif-psn_{$c->kode}.pdf");
    }

    /** Laporan Semester PSN: pratinjau per semester (?smt=YYYY-1|2) & filter global, dengan unduhan PDF, Word, dan lampiran Excel. */
    public function semester(Request $r, DashboardService $d, LaporanSemesterService $ls)
    {
        return view('laporan.semester.index', $this->dataSemester($r, $d, $ls) + ['semester' => $ls->daftarSemester()]);
    }

    public function semesterPdf(Request $r, DashboardService $d, LaporanSemesterService $ls)
    {
        $data = $this->dataSemester($r, $d, $ls);
        $data['d'] ?? abort(404, 'Belum ada cut-off terbit pada semester ini.');

        return Pdf::loadView('laporan.semester.pdf', $data)->setPaper('a4', 'portrait')->download($this->namaSemester($data['d'], 'pdf'));
    }

    public function semesterDocx(Request $r, DashboardService $d, LaporanSemesterService $ls)
    {
        $data = $this->dataSemester($r, $d, $ls);
        $data['d'] ?? abort(404, 'Belum ada cut-off terbit pada semester ini.');

        return response(LaporanSemesterWord::buat($data['d'], $data['filter'], $data['cfg']), 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'Content-Disposition' => 'attachment; filename="'.$this->namaSemester($data['d'], 'docx').'"',
        ]);
    }

    public function semesterXlsx(Request $r, DashboardService $d, LaporanSemesterService $ls)
    {
        $data = $this->dataSemester($r, $d, $ls);
        $data['d'] ?? abort(404, 'Belum ada cut-off terbit pada semester ini.');

        return Excel::download(new LaporanSemesterExport($data['d']), $this->namaSemester($data['d'], 'xlsx'));
    }

    protected function dataSemester(Request $r, DashboardService $d, LaporanSemesterService $ls): array
    {
        $f = FilterGlobal::fromRequest($r);
        $smt = $r->validate(['smt' => ['nullable', 'regex:/^\d{4}-[12]$/']])['smt'] ?? null;
        $pilih = $smt ? ['tahun' => (int) substr($smt, 0, 4), 'semester' => (int) substr($smt, 5, 1)] : $ls->semesterBawaan($f);
        $data = $pilih ? $ls->susun($pilih['tahun'], $pilih['semester'], $f) : null;

        return [
            'd' => $data, 'filter' => $this->labelFilter($f, $d), 'cfg' => config('psn_dashboard.laporan_semester'),
            'grafik' => $data ? GrafikGaris::dataUri(array_column($data['tren'], 'bulan'), [
                ['nama' => 'Rencana fisik (%)', 'nilai' => array_column($data['tren'], 'rencana')],
                ['nama' => 'Realisasi fisik (%)', 'nilai' => array_column($data['tren'], 'realisasi')],
            ]) : null,
            'dibuat' => now(), 'oleh' => $r->user()->name,
        ];
    }

    protected function namaSemester(array $d, string $ext): string
    {
        return "laporan-semester-psn_{$d['periode']['tahun']}-s{$d['periode']['semester']}.{$ext}";
    }

    protected function dataPresiden(Request $r, FilterGlobal $f, PeriodeCutoff $c, DashboardService $d, LaporanPresidenService $lp): array
    {
        $cfg = config('psn_dashboard.laporan_presiden');
        $data = $lp->susun($c, $f);

        return [
            'd' => $data, 'cutoff' => $c, 'sebelumnya' => $c->sebelumnya(), 'filter' => $this->labelFilter($f, $d), 'cfg' => $cfg,
            'peta' => PetaGelembung::dataUri($data['provinsi']['baris'], $cfg['peta_label_top_n']),
            'dibuat' => now(), 'oleh' => $r->user()->name,
        ];
    }

    /** @return array<string,string> label filter yang aktif untuk dicetak di laporan */
    protected function labelFilter(FilterGlobal $f, DashboardService $d): array
    {
        $nama = fn (string $t, string $kunci, array $ids) => DB::table($t)->whereIn($kunci, $ids)->pluck('nama')->implode(', ');

        return array_filter([
            'Provinsi' => $f->prov ? $nama('ref_wilayah', 'kode', $f->prov) : null,
            'Klaster' => $f->klaster ? $nama('ref_klaster', 'id', $f->klaster) : null,
            'Direktorat' => $f->dit ? $nama('ref_unit_kerja', 'id', $f->dit) : null,
            'Kementerian/Lembaga' => $f->kl ? collect($f->kl)->map(fn ($s) => Kementerian::daftar()[$s]['label'] ?? $s)->implode(', ') : null,
            'Tahun target selesai' => $f->thn ? implode(', ', $f->thn) : null,
            'Tahun terbit PSN' => $f->terbit ? implode(', ', $f->terbit) : null,
            'Status PSN' => $f->stat ? $nama('ref_status_psn', 'id', $f->stat) : null,
            'Status progres' => $f->status ? implode(', ', array_map(fn ($s) => StatusProgres::from($s)->label(), $f->status)) : null,
            'Sumber PSN' => $f->sumber ? config('psn_dashboard.label_sumber_psn')[$f->sumber] : null,
            'Kategori' => $f->kat,
            'PSN' => $f->psn ? DB::table('psn')->whereIn('id', $f->psn)->orderBy('nama')->pluck('nama')->implode('; ') : null,
            'Sumber dana' => $f->dana ? implode(', ', array_map(fn ($s) => DashboardService::LABEL_SKEMA[$s] ?? $s, $f->dana)) : null,
        ]);
    }
}
