<?php

namespace App\Services;

use App\Enums\StatusProgres;
use App\Models\PeriodeCutoff;
use App\Support\Dashboard\FilterGlobal;
use App\Support\Referensi\Kementerian;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Laporan Presiden: ringkasan eksekutif per cut-off (angka dari snapshot, sama dengan dashboard) dan lampiran
 * per PSN prioritas. Satu sumber data untuk tampilan web, PDF, dan Word. Aturan pemilihan di config laporan_presiden.
 *
 * Bagian: 1 angka utama & pokok-pokok, 2 PSN selesai / siap diresmikan, 3 isu yang membutuhkan keputusan,
 * 4 hambatan lintas K/L, 5 status per klaster, 6 sebaran provinsi (peta), 7 lampiran PSN prioritas.
 */
class LaporanPresidenService
{
    public function __construct(protected DashboardService $dashboard) {}

    public function susun(PeriodeCutoff $c, FilterGlobal $f): array
    {
        return $this->dashboard->cacheIkhtisar('presiden.v1', $c, $f, function () use ($c, $f) {
            $cfg = config('psn_dashboard.laporan_presiden');
            $aktif = $this->dashboard->baris($c, $f)->where('is_aktif', true)->values();
            $psn = $this->identitas($aktif->pluck('psn_id')->all());
            $isu = $this->isuTerbuka($aktif, $psn);

            $bagian = [
                'angka' => $this->angka($c, $f, $aktif),
                'peresmian' => $this->peresmian($c, $aktif, $psn, $cfg),
                'keputusan' => $this->keputusan($isu, $cfg),
                'lintas' => $this->lintas($isu, $cfg),
                'klaster' => $this->klaster($aktif, $isu),
                'provinsi' => $this->provinsi($aktif),
                'lampiran' => $this->lampiran($aktif, $psn, $isu, $cfg),
            ];
            $bagian['pokok'] = $this->pokok($bagian, $isu);
            $bagian['isu_total'] = ['terbuka' => $isu->count(), 'dengan_dukungan' => $isu->where('ada_dukungan', true)->count(), 'psn' => $isu->pluck('psn_id')->unique()->count()];

            return $bagian;
        });
    }

    // ------------------------------------------------------------------ 1. angka utama

    protected function angka(PeriodeCutoff $c, FilterGlobal $f, Collection $aktif): array
    {
        $kpi = collect($this->dashboard->kpi($c, $f))->keyBy('kode');
        $progres = $this->dashboard->progres($c, $f);
        $melapor = $aktif->where('status_progres', '<>', StatusProgres::TanpaData->value)->count();

        return [
            'psn' => $kpi['K1'] ?? null,
            'investasi' => $kpi['K2'] ?? null,
            'kritis' => $kpi['K4'] ?? null,
            'fisik' => $progres['P2'],
            'anggaran' => $progres['P3'],
            'ro' => $progres['P4'],
            'status' => $progres['status_progres'],
            'melapor' => $melapor,
            'total' => $aktif->count(),
        ];
    }

    /** Kalimat pokok-pokok laporan (urutan tetap), disusun dari angka yang sama. */
    protected function pokok(array $b, Collection $isu): array
    {
        $n = fn ($v, $d = 1) => $v === null ? '–' : number_format((float) $v, $d, ',', '.');
        $a = $b['angka'];
        $hasil = [];

        $hasil[] = "Terdapat {$n($a['total'], 0)} PSN aktif dengan total indikasi pendanaan Rp {$n($a['investasi']['nilai'] ?? null)} triliun.";
        if ($a['anggaran']['persen'] !== null) {
            $hasil[] = "Realisasi anggaran {$a['anggaran']['tahun']} mencapai {$n($a['anggaran']['persen'])}% (Rp {$n($a['anggaran']['realisasi_triliun'], 2)} triliun dari pagu Rp {$n($a['anggaran']['pagu_triliun'], 2)} triliun).";
        }
        $k4 = $a['kritis'];
        if ($k4) {
            $banding = match (true) {
                $k4['sebelumnya'] === null => '',
                $k4['nilai'] == $k4['sebelumnya'] => ', sama dengan cut-off sebelumnya',
                default => ', '.($k4['nilai'] > $k4['sebelumnya'] ? 'naik' : 'turun').' dari '.$n($k4['sebelumnya'], 0).' pada cut-off sebelumnya',
            };
            $hasil[] = "{$n($k4['nilai'], 0)} PSN memerlukan perhatian karena terlambat atau berisiko tinggi{$banding}.";
        }
        $p = $b['peresmian'];
        $hasil[] = "{$n($p['selesai'], 0)} PSN telah kumulatif selesai dan {$n($p['sebagian'], 0)} beroperasi sebagian; {$n($p['siap'], 0)} PSN lain progres fisiknya ≥ {$p['ambang']}% dan dapat dipersiapkan peresmiannya.";
        $hasil[] = "{$n($isu->count(), 0)} isu masih terbuka pada {$n($isu->pluck('psn_id')->unique()->count(), 0)} PSN; {$n($isu->where('ada_dukungan', true)->count(), 0)} di antaranya mencantumkan kebutuhan dukungan.";
        $hasil[] = "Pelaporan progres: {$n($a['melapor'], 0)} dari {$n($a['total'], 0)} PSN melapor dalam ".config('psn_dashboard.status_progres.tanpa_data_hari').' hari terakhir sebelum cut-off.';

        return $hasil;
    }

    // ------------------------------------------------------------------ 2. PSN selesai / siap diresmikan

    protected function peresmian(PeriodeCutoff $c, Collection $aktif, Collection $psn, array $cfg): array
    {
        $kodeStatus = DB::table('ref_status_psn')->pluck('kode', 'id');
        $ambang = (float) $cfg['siap_resmi_persen'];
        $tahun = $c->tanggal_cutoff->year;
        $status = fn ($r) => (string) ($kodeStatus[$r->status_psn_id] ?? '');

        $daftar = $aktif->map(function ($r) use ($status, $ambang, $tahun, $psn) {
            $kode = $status($r);
            $kelompok = match (true) {
                $kode === '1' && (int) $r->tahun_selesai === $tahun => 'SELESAI',
                $kode !== '1' && $r->progres_realisasi_persen !== null && (float) $r->progres_realisasi_persen >= $ambang => 'SIAP',
                default => null,
            };

            return $kelompok ? $this->ringkasPsn($r, $psn) + ['kelompok' => $kelompok,
                'keterangan' => $kelompok === 'SELESAI' ? "Selesai, target {$tahun}" : 'Progres fisik '.number_format((float) $r->progres_realisasi_persen, 1, ',', '.').'%'] : null;
        })->filter()
            ->sort(fn ($a, $b) => [$a['kelompok'] !== 'SELESAI', -$a['investasi_triliun'], $a['nama']] <=> [$b['kelompok'] !== 'SELESAI', -$b['investasi_triliun'], $b['nama']])
            ->values();

        return [
            'selesai' => $aktif->filter(fn ($r) => $status($r) === '1')->count(),
            'sebagian' => $aktif->filter(fn ($r) => $status($r) === '2')->count(),
            'selesai_tahun_ini' => $daftar->where('kelompok', 'SELESAI')->count(),
            'siap' => $daftar->where('kelompok', 'SIAP')->count(),
            'ambang' => (int) $ambang,
            'tahun' => $tahun,
            'daftar' => $daftar->take($cfg['peresmian_top_n'])->all(),
            'jumlah_daftar' => $daftar->count(),
        ];
    }

    // ------------------------------------------------------------------ 3. isu yang membutuhkan keputusan

    /**
     * Isu terbuka yang mencantumkan kebutuhan dukungan. Prioritas: PSN kritis, KP/RO jalur kritis, lewat tenggat,
     * indikasi pendanaan terbesar, lalu nama PSN dan nomor isu (deterministik).
     */
    protected function keputusan(Collection $isu, array $cfg): array
    {
        $calon = $isu->where('ada_dukungan', true)
            ->sort(fn ($a, $b) => [! $a['psn_kritis'], ! $a['jalur_kritis'], ! $a['lewat_tenggat'], -$a['investasi_triliun'], $a['psn_nama'], $a['id']]
                <=> [! $b['psn_kritis'], ! $b['jalur_kritis'], ! $b['lewat_tenggat'], -$b['investasi_triliun'], $b['psn_nama'], $b['id']])
            ->values();
        // Batasi isu per PSN agar daftar mewakili lebih banyak PSN; isu lainnya tercantum di lampiran PSN.
        $perPsn = max(1, (int) $cfg['keputusan_per_psn_maks']);
        $hitung = [];
        $pilih = $calon->filter(function ($i) use (&$hitung, $perPsn) {
            $hitung[$i['psn_id']] = ($hitung[$i['psn_id']] ?? 0) + 1;

            return $hitung[$i['psn_id']] <= $perPsn;
        })->values();

        return ['daftar' => $pilih->take($cfg['keputusan_top_n'])->all(), 'jumlah' => $calon->count(), 'psn' => $calon->pluck('psn_id')->unique()->count(), 'per_psn' => $perPsn];
    }

    // ------------------------------------------------------------------ 4. hambatan lintas K/L

    protected function lintas(Collection $isu, array $cfg): array
    {
        $label = collect(config('psn_dashboard.pelaksanaan.kategori_isu'))->map(fn ($k) => $k['label'])
            ->put('LAINNYA', config('psn_dashboard.pelaksanaan.kategori_isu_lainnya'));

        $baris = $label->map(function ($l, $kode) use ($isu, $cfg) {
            $g = $isu->where('kategori', $kode);
            $kl = $g->flatMap(fn ($i) => $i['kl'] ?: ['(K/L belum dipetakan)'])->countBy()
                ->sortBy(fn ($n, $nama) => [-$n, $nama])->keys();

            return ['kode' => $kode, 'label' => $l, 'isu' => $g->count(), 'psn' => $g->pluck('psn_id')->unique()->count(),
                'psn_kritis' => $g->where('psn_kritis', true)->pluck('psn_id')->unique()->count(),
                'jumlah_kl' => $kl->count(), 'kl' => $kl->take(3)->all(), 'lintas' => $kode !== 'LAINNYA' && $kl->count() >= $cfg['lintas_kl_min']];
        })->filter(fn ($b) => $b['isu'] > 0)
            ->sort(fn ($a, $b) => [$a['kode'] === 'LAINNYA', -$a['isu'], $a['label']] <=> [$b['kode'] === 'LAINNYA', -$b['isu'], $b['label']])
            ->values();

        return ['kategori' => $baris->all(), 'lintas' => $baris->where('lintas', true)->count()];
    }

    // ------------------------------------------------------------------ 5. status per klaster

    protected function klaster(Collection $aktif, Collection $isu): array
    {
        $ref = DB::table('ref_klaster')->get(['id', 'kode', 'nama']);
        $resmi = $ref->whereIn('kode', config('psn_dashboard.klaster_resmi'))->keyBy('id');
        $isuPerPsn = $isu->countBy('psn_id');
        $baris = function (Collection $g, string $label, ?string $kode) use ($isuPerPsn) {
            $sel = collect(StatusProgres::cases())->mapWithKeys(fn ($s) => [$s->value => $g->where('status_progres', $s->value)->count()])->all();

            return ['kode' => $kode, 'label' => $label, 'jumlah' => $g->count(),
                'investasi_triliun' => round($g->sum(fn ($r) => DashboardService::investasiRp($r)) / 1e12, 2),
                'sel' => $sel, 'kritis' => $g->where('is_kritis', true)->count(),
                'isu' => $g->sum(fn ($r) => $isuPerPsn[$r->psn_id] ?? 0)];
        };
        $per = $aktif->groupBy(fn ($r) => (int) $r->klaster_id);

        $hasil = DashboardService::urutDeterministik($resmi->map(fn ($k, $id) => $baris($per[$id] ?? collect(), $k->nama, $k->kode))->values());
        $luar = $aktif->reject(fn ($r) => $resmi->has((int) $r->klaster_id));
        if ($luar->isNotEmpty()) {
            $hasil->push($baris($luar, 'Klaster belum sesuai di SIRENDA', null) + ['koreksi' => true]);
        }

        return ['baris' => $hasil->values()->all(), 'total' => $baris($aktif, 'Total', null)];
    }

    // ------------------------------------------------------------------ 6. sebaran provinsi

    /** Per provinsi: jumlah PSN dan PSN kritis (PSN multi-provinsi dihitung di setiap provinsinya). */
    protected function provinsi(Collection $aktif): array
    {
        $ref = DB::table('ref_wilayah')->where('level', 1)->get(['kode', 'nama', 'lat', 'lng'])->keyBy('kode');
        $hitung = [];
        $nasional = 0;
        foreach ($aktif as $r) {
            $kode = array_unique(array_map('strval', (array) $r->provinsi_kode));
            if (in_array('00', $kode, true)) {
                $nasional++;
            }
            foreach ($kode as $k) {
                if (! $ref->has($k)) {
                    continue;
                }
                $hitung[$k] ??= ['jumlah' => 0, 'kritis' => 0];
                $hitung[$k]['jumlah']++;
                $hitung[$k]['kritis'] += $r->is_kritis ? 1 : 0;
            }
        }
        $baris = DashboardService::urutDeterministik(collect($hitung)->map(fn ($h, $k) => ['kode' => (string) $k, 'label' => $ref[$k]->nama,
            'lat' => $ref[$k]->lat !== null ? (float) $ref[$k]->lat : null, 'lng' => $ref[$k]->lng !== null ? (float) $ref[$k]->lng : null] + $h)->values());

        return ['baris' => $baris->all(), 'nasional' => $nasional, 'jumlah_provinsi' => $baris->count()];
    }

    // ------------------------------------------------------------------ 7. lampiran PSN prioritas

    protected function lampiran(Collection $aktif, Collection $psn, Collection $isu, array $cfg): array
    {
        $kritis = $aktif->where('is_kritis', true)
            ->sort(fn ($a, $b) => [-DashboardService::investasiRp($a), $psn[$a->psn_id]->nama ?? ''] <=> [-DashboardService::investasiRp($b), $psn[$b->psn_id]->nama ?? ''])
            ->values();
        $pilih = $kritis->take($cfg['lampiran_maks']);
        $pj = DB::table('psn_kelembagaan as k')->join('ref_penanggung_jawab as p', 'p.id', '=', 'k.penanggung_jawab_id')
            ->whereIn('k.psn_id', $pilih->pluck('psn_id'))->where('k.peran', 'PENANGGUNG_JAWAB')->orderBy('k.urutan')->orderBy('k.id')
            ->get(['k.psn_id', 'p.nama'])->groupBy('psn_id');
        $prov = DB::table('ref_wilayah')->where('level', '<=', 1)->pluck('nama', 'kode');
        $statusPsn = DB::table('ref_status_psn')->pluck('nama', 'id');
        $isuPer = $isu->groupBy('psn_id');

        $daftar = $pilih->map(function ($r) use ($psn, $pj, $prov, $statusPsn, $isuPer, $cfg) {
            $pagu = (float) $r->pagu_rp;
            $alasan = array_values(array_filter([
                $r->status_progres === StatusProgres::Terlambat->value ? 'Progres terlambat' : null,
                in_array($r->risiko_level_maks, ['Tinggi', 'Sangat Tinggi'], true) ? "Risiko residual {$r->risiko_level_maks}" : null,
            ]));
            $isuPsn = ($isuPer[$r->psn_id] ?? collect())->sort(fn ($a, $b) => [! $a['jalur_kritis'], ! $a['ada_dukungan'], $a['id']] <=> [! $b['jalur_kritis'], ! $b['ada_dukungan'], $b['id']])->values();

            return $this->ringkasPsn($r, $psn) + [
                'status_psn' => $statusPsn[$r->status_psn_id] ?? null,
                'tahun_selesai' => $r->tahun_selesai,
                'lokasi' => collect((array) $r->provinsi_kode)->map(fn ($k) => $prov[$k] ?? $k)->unique()->sort()->values()->all(),
                'penanggung_jawab' => ($pj[$r->psn_id] ?? collect())->pluck('nama')->unique()->values()->all(),
                'rencana' => $r->progres_rencana_persen !== null ? (float) $r->progres_rencana_persen : null,
                'realisasi' => $r->progres_realisasi_persen !== null ? (float) $r->progres_realisasi_persen : null,
                'deviasi' => $r->deviasi_pp !== null ? (float) $r->deviasi_pp : null,
                'pagu_miliar' => $pagu > 0 ? round($pagu / 1e9, 2) : null,
                'realisasi_anggaran_miliar' => $r->realisasi_anggaran_rp !== null ? round((float) $r->realisasi_anggaran_rp / 1e9, 2) : null,
                'serapan_persen' => $pagu > 0 && $r->realisasi_anggaran_rp !== null ? round((float) $r->realisasi_anggaran_rp / $pagu * 100, 1) : null,
                'risiko' => $r->risiko_level_maks,
                'kelengkapan' => $r->kelengkapan_persen !== null ? (float) $r->kelengkapan_persen : null,
                'pembaruan' => $r->pembaruan_terakhir_at?->format('d/m/Y'),
                'alasan' => $alasan ?: ['PSN kritis (K4)'],
                'isu' => $isuPsn->take($cfg['lampiran_isu_maks'])->all(),
                'isu_lain' => max(0, $isuPsn->count() - $cfg['lampiran_isu_maks']),
            ];
        });

        return ['daftar' => $daftar->values()->all(), 'jumlah_kritis' => $kritis->count()];
    }

    // ------------------------------------------------------------------ bantu

    /** @return Collection<int, object> psn_id => kode, nama, klaster */
    protected function identitas(array $ids): Collection
    {
        return DB::table('psn as p')->leftJoin('ref_klaster as k', 'k.id', '=', 'p.klaster_id')->whereIn('p.id', $ids)
            ->get(['p.id', 'p.kode_psn', 'p.nama', 'k.nama as klaster'])->keyBy('id');
    }

    protected function ringkasPsn(object $r, Collection $psn): array
    {
        $p = $psn[$r->psn_id] ?? null;

        return ['psn_id' => (int) $r->psn_id, 'kode' => $p->kode_psn ?? null, 'nama' => (string) ($p->nama ?? ''), 'klaster' => $p->klaster ?? null,
            'kl' => $this->klPsn($r), 'status_progres' => $r->status_progres, 'is_kritis' => (bool) $r->is_kritis,
            'investasi_triliun' => round(DashboardService::investasiRp($r) / 1e12, 2)];
    }

    /** @return string[] K/L induk unit pengampu PSN (urut nama) */
    protected function klPsn(object $r): array
    {
        $peta = $this->petaUnitKl();

        return collect((array) $r->unit_kerja_id)->map(fn ($u) => $peta[(int) $u] ?? null)->filter()->unique()->sort()->values()->all();
    }

    private ?array $unitKl = null;

    /** @return array<int,string> unit_kerja_id => label K/L */
    protected function petaUnitKl(): array
    {
        if ($this->unitKl === null) {
            $this->unitKl = [];
            foreach (Kementerian::daftar() as $kl) {
                foreach ($kl['unit'] as $u) {
                    $this->unitKl[$u] = $kl['label'];
                }
            }
        }

        return $this->unitKl;
    }

    /** Isu belum selesai milik PSN aktif terpilih, dengan kategori hambatan, penanda prioritas, dan K/L. */
    protected function isuTerbuka(Collection $aktif, Collection $psn): Collection
    {
        $kat = config('psn_dashboard.pelaksanaan.kategori_isu');
        $maks = (int) config('psn_dashboard.laporan_presiden.teks_maks');
        $snap = $aktif->keyBy('psn_id');
        $hariIni = now()->toDateString();

        return DB::table('isu as i')->leftJoin('kegiatan as k', 'k.id', '=', 'i.kegiatan_id')->leftJoin('ref_unit_kerja as u', 'u.id', '=', 'i.pic_unit_kerja_id')
            ->whereIn('i.psn_id', $snap->keys())->whereNull('i.deleted_at')->where('i.status', '<>', 'SELESAI')
            ->orderBy('i.id')->get(['i.id', 'i.psn_id', 'i.uraian', 'i.kebutuhan_dukungan', 'i.tenggat', 'i.pic_nama', 'u.nama as pic_unit', 'k.is_critical_path'])
            ->map(function ($i) use ($kat, $maks, $snap, $psn, $hariIni) {
                $teks = $i->uraian.' '.$i->kebutuhan_dukungan;
                $kode = 'LAINNYA';
                foreach ($kat as $k => $c) {
                    if (preg_match($c['pola'], $teks)) {
                        $kode = $k;
                        break;
                    }
                }
                $r = $snap[$i->psn_id];
                $dukungan = trim((string) $i->kebutuhan_dukungan);

                return [
                    'id' => (int) $i->id, 'psn_id' => (int) $i->psn_id, 'psn_kode' => $psn[$i->psn_id]->kode_psn ?? null, 'psn_nama' => (string) ($psn[$i->psn_id]->nama ?? ''),
                    'uraian' => Str::limit(trim(preg_replace('/\s+/', ' ', (string) $i->uraian)), $maks),
                    'dukungan' => $dukungan !== '' ? Str::limit(preg_replace('/\s+/', ' ', $dukungan), $maks) : null,
                    'ada_dukungan' => $dukungan !== '' && ! preg_match('/^(-+|tidak ada|belum ada|nihil|n\/?a)\.?$/i', $dukungan),
                    'kategori' => $kode, 'jalur_kritis' => (bool) $i->is_critical_path, 'psn_kritis' => (bool) $r->is_kritis,
                    'tenggat' => $i->tenggat ? date('d/m/Y', strtotime($i->tenggat)) : null,
                    'lewat_tenggat' => $i->tenggat !== null && $i->tenggat < $hariIni,
                    'pic' => $i->pic_nama ?: $i->pic_unit,
                    'kl' => $this->klPsn($r), 'investasi_triliun' => round(DashboardService::investasiRp($r) / 1e12, 2),
                ];
            });
    }
}
