<?php

namespace App\Services;

use App\Models\PeriodeCutoff;
use App\Models\SnapshotPsn;
use App\Support\Dashboard\FilterGlobal;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Tabel Portofolio PSN. Dibaca dari snapshot cut-off yang sama dengan dashboard
 * sehingga drill-down dari kartu/grafik menghasilkan jumlah PSN yang identik.
 * Pembatasan cakupan akses diterapkan oleh scope model SnapshotPsn.
 */
class PortofolioService
{
    /**
     * Kolom urut yang diizinkan => ekspresi SQL. Bawaan 'sirenda' = urutan data di SIRENDA PEKS3 (psn.legacy_id,
     * urutan input PSN), sama dengan menu Evaluasi; PSN tanpa legacy_id di akhir.
     */
    public const URUTAN = [
        'sirenda' => 'p.legacy_id',
        'nama' => 'p.nama',
        'kode' => 'p.kode_psn',
        'klaster' => 'k.nama',
        'investasi' => 'snapshot_psn.nilai_investasi_rp',
        'progres' => 'snapshot_psn.progres_realisasi_persen',
        'deviasi' => 'snapshot_psn.deviasi_pp',
        'status' => 'snapshot_psn.status_progres',
        'kelengkapan' => 'snapshot_psn.kelengkapan_persen',
        'risiko' => 'snapshot_psn.risiko_skor_maks',
    ];

    protected ?Collection $provinsi = null;

    /** Ekspresi urut kolom investasi, sama dengan DashboardService::investasiRp (config investasi.k2_sumber). */
    public static function kolomInvestasi(): string
    {
        $cfg = config('psn_dashboard.investasi');
        if (($cfg['k2_sumber'] ?? 'nilai_investasi') !== 'indikasi') {
            return 'snapshot_psn.nilai_investasi_rp';
        }

        return ($cfg['k2_cadangan_nilai_investasi'] ?? false) ? 'COALESCE(snapshot_psn.indikasi_pendanaan_rp, snapshot_psn.nilai_investasi_rp)' : 'snapshot_psn.indikasi_pendanaan_rp';
    }

    public function __construct(protected DashboardService $dashboard, protected MatriksPsnService $matriks) {}

    /**
     * Bawaan: seluruh PSN tercatat pada cut-off (sama dengan K1), PSN "Keluar dari PSN" di akhir dengan badge.
     * aktif = true: hanya PSN aktif.
     *
     * @param  array{q?: ?string, kritis?: bool, aktif?: bool, tahap?: ?string, urut?: ?string, arah?: ?string}  $opsi
     */
    public function query(PeriodeCutoff $c, FilterGlobal $f, array $opsi = []): Builder
    {
        $q = SnapshotPsn::query()
            ->join('psn as p', 'p.id', '=', 'snapshot_psn.psn_id')
            ->leftJoin('ref_klaster as k', 'k.id', '=', 'snapshot_psn.klaster_id')
            ->leftJoin('ref_status_psn as s', 's.id', '=', 'snapshot_psn.status_psn_id')
            ->where('snapshot_psn.periode_cutoff_id', $c->id)
            ->select([
                'snapshot_psn.*', 'p.nama', 'p.kode_psn', 'p.sub_proyek', 'p.tahun_selesai', 'p.investasi_anomali',
                'k.nama as klaster_nama', 's.nama as status_psn_nama', 's.kode as status_psn_kode',
            ]);

        $f->terapkanSql($q, $this->dashboard->skemaPerDanaId());

        if (! empty($opsi['aktif'])) {
            $q->where('snapshot_psn.is_aktif', true);
        }
        if (! empty($opsi['kritis'])) {
            $q->where('snapshot_psn.is_kritis', true);
        }
        if (! empty($opsi['tahap'])) {
            $opsi['tahap'] === 'TANPA' ? $q->whereNull('snapshot_psn.tahap') : $q->where('snapshot_psn.tahap', $opsi['tahap']);
        }
        if ($cari = trim((string) ($opsi['q'] ?? ''))) {
            $q->where(fn ($w) => $w->where('p.nama', 'like', "%{$cari}%")->orWhere('p.kode_psn', 'like', "%{$cari}%"));
        }

        $kolom = ($opsi['urut'] ?? null) === 'investasi' ? self::kolomInvestasi() : (self::URUTAN[$opsi['urut'] ?? 'sirenda'] ?? 'p.legacy_id');
        $arah = ($opsi['arah'] ?? 'asc') === 'desc' ? 'desc' : 'asc';
        // Nilai kosong selalu di akhir, apa pun arah urutannya.
        // PSN aktif dulu, PSN keluar di akhir daftar.
        $q->orderByDesc('snapshot_psn.is_aktif')->orderByRaw("{$kolom} IS NULL")->orderBy(DB::raw($kolom), $arah)->orderBy('p.id');

        return $q;
    }

    public function halaman(PeriodeCutoff $c, FilterGlobal $f, array $opsi, int $perHalaman = 25): LengthAwarePaginator
    {
        $hasil = $this->query($c, $f, $opsi)->paginate(min(max($perHalaman, 10), 100));
        $hasil->setCollection(collect($this->matriks->lengkapi($hasil->getCollection()->map(fn ($r) => $this->baris($r))->all(), $c)));

        return $hasil;
    }

    /** Seluruh baris terfilter (urutan sama dengan tabel) beserta kolom matriks, untuk ekspor Excel/CSV. */
    public function semua(PeriodeCutoff $c, FilterGlobal $f, array $opsi): array
    {
        return $this->matriks->lengkapi($this->query($c, $f, $opsi)->get()->map(fn ($r) => $this->baris($r))->all(), $c);
    }

    /** Kolom ekspor Excel/CSV Matriks Daftar PSN: [judul, nilai(baris)]. Satu definisi untuk kedua format. */
    public static function kolomEkspor(): array
    {
        $ya = fn ($v) => $v ? 'ya' : '';
        $m = fn (string $k, string $f) => fn ($b) => $b['matriks'][$k][$f] ?? null;

        return [
            ['ID', fn ($b) => $b['id']], ['Kode', fn ($b) => $b['kode']], ['Nama PSN', fn ($b) => $b['nama']], ['Sub proyek', fn ($b) => $b['sub_proyek']],
            ['Klaster', fn ($b) => $b['klaster']], ['Tahap', fn ($b) => $b['tahap']], ['Status PSN', fn ($b) => $b['status_psn']], ['Kategori', fn ($b) => $b['kategori']],
            ['Provinsi', fn ($b) => implode(', ', $b['provinsi'])], ['Kabupaten/Kota', fn ($b) => implode(', ', $b['kabupaten'] ?? [])],
            ['Indikasi pendanaan (Rp triliun)', fn ($b) => $b['indikasi_triliun']], ['Nilai investasi (Rp triliun)', fn ($b) => $b['nilai_investasi_triliun']],
            ['Investasi anomali', fn ($b) => $ya($b['investasi_anomali'])],
            ['Rencana (%)', fn ($b) => $b['rencana_persen']], ['Realisasi (%)', fn ($b) => $b['realisasi_persen']], ['Deviasi (pp)', fn ($b) => $b['deviasi_pp']],
            ['Status progres', fn ($b) => $b['status_progres']],
            ['Target tahun selesai', $m('waktu', 'target')], ['Proyeksi tahun selesai', $m('waktu', 'proyeksi')], ['Status waktu', $m('waktu', 'label')],
            ['Pagu anggaran (Rp miliar)', $m('biaya', 'target_miliar')], ['Realisasi anggaran (Rp miliar)', $m('biaya', 'realisasi_miliar')], ['Realisasi anggaran (%)', $m('biaya', 'serapan_persen')],
            ['Indikator manfaat', $m('manfaat', 'indikator')], ['Capaian manfaat (%)', $m('manfaat', 'capaian_persen')],
            ['Risiko kritis', fn ($b) => $ya($b['is_kritis'])], ['Level risiko', fn ($b) => $b['risiko_level']],
            ['Isu (total)', $m('isu', 'total')], ['Isu terbuka', $m('isu', 'terbuka')], ['Status isu', $m('isu', 'label')],
            ['Status tindak lanjut', $m('tindak_lanjut', 'label')], ['Status keberlanjutan', $m('keberlanjutan', 'label')],
            ['Level EWS', $m('ews', 'label')], ['Peringatan EWS', $m('ews', 'alasan')], ['Perkiraan selesai', $m('ews', 'perkiraan')],
            ['Deviasi jadwal (bulan)', $m('ews', 'deviasi_bulan')], ['Capaian milestone (%)', $m('ews', 'milestone_persen')],
            ['Kelengkapan (%)', fn ($b) => $b['kelengkapan_persen']], ['Pembaruan terakhir', fn ($b) => $b['pembaruan_terakhir']],
        ];
    }

    public function baris(object $r): array
    {
        $prov = $this->provinsi ??= DB::table('ref_wilayah')->where('level', '<=', 1)->pluck('nama', 'kode');

        return [
            'id' => $r->psn_id,
            'kode' => $r->kode_psn,
            'nama' => $r->nama,
            'sub_proyek' => $r->sub_proyek,
            'klaster' => $r->klaster_nama,
            'tahap' => $r->tahap,
            'status_psn' => $r->status_psn_nama,
            'keluar' => ! $r->is_aktif,
            'kategori' => $r->kategori,
            'provinsi' => collect($r->provinsi_kode ?? [])->map(fn ($k) => $prov[$k] ?? $k)->values()->all(),
            // Kolom Investasi = dasar K2 (Indikasi Pendanaan bila config investasi.k2_sumber = indikasi).
            'investasi_triliun' => ($v = DashboardService::investasiRp($r)) > 0 ? round($v / 1e12, 2) : null,
            'nilai_investasi_triliun' => $r->nilai_investasi_rp !== null ? round($r->nilai_investasi_rp / 1e12, 2) : null,
            'indikasi_triliun' => $r->indikasi_pendanaan_rp !== null ? round($r->indikasi_pendanaan_rp / 1e12, 2) : null,
            'investasi_anomali' => (bool) $r->investasi_anomali,
            'rencana_persen' => $r->progres_rencana_persen !== null ? (float) $r->progres_rencana_persen : null,
            'realisasi_persen' => $r->progres_realisasi_persen !== null ? (float) $r->progres_realisasi_persen : null,
            'deviasi_pp' => $r->deviasi_pp !== null ? (float) $r->deviasi_pp : null,
            'status_progres' => $r->status_progres,
            'is_kritis' => (bool) $r->is_kritis,
            'risiko_level' => $r->risiko_level_maks,
            'kelengkapan_persen' => $r->kelengkapan_persen !== null ? (float) $r->kelengkapan_persen : null,
            'pembaruan_terakhir' => $r->pembaruan_terakhir_at?->toDateString(),
            'tahun_selesai' => $r->tahun_selesai,
            'selesai' => $r->status_psn_kode !== null && (string) $r->status_psn_kode === (string) config('psn_dashboard.matriks.kode_status_selesai'),
            'pagu_rp' => $r->pagu_rp,
            'realisasi_anggaran_rp' => $r->realisasi_anggaran_rp,
        ];
    }
}
