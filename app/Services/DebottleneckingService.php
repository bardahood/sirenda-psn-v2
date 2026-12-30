<?php

namespace App\Services;

use App\Models\Isu;
use App\Models\IsuTindakLanjut;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Debottlenecking isu (konsep §6.5.4, BR-10 "Issue/action → Resolution rate"):
 * rantai Isu → Akar Masalah → Dampak → Rekomendasi → PIC → Target → Status → Penyelesaian,
 * aksi tindak lanjut per isu, dan KPI penyelesaian isu untuk panel Isu & Debottlenecking.
 */
class DebottleneckingService
{
    public function __construct(protected Peks3KeluarService $balik) {}

    /**
     * Delapan langkah rantai debottlenecking beserta keterisiannya.
     *
     * @return array<int, array{kode:string, label:string, isi:?string, terisi:bool}>
     */
    public function rantai(Isu $i): array
    {
        $aksi = $i->tindakLanjut->where('status', '<>', 'BATAL');
        $pic = $i->pic_nama ?: $i->picUnit?->nama;
        $target = $i->tenggat?->format('d/m/Y');
        if (! $pic && ($p = $aksi->first(fn ($t) => $t->pic_nama || $t->pic_unit_kerja_id))) {
            $pic = $p->pic_nama ?: $p->picUnit?->nama;
        }
        if (! $target && ($t = $aksi->whereNotNull('target_tanggal')->sortBy('target_tanggal')->last())) {
            $target = $t->target_tanggal->format('d/m/Y');
        }
        $status = config('psn_dashboard.pengisian.status_isu')[$i->status] ?? $i->status;

        return [
            ['kode' => 'ISU', 'label' => 'Isu', 'isi' => $i->uraian, 'terisi' => trim((string) $i->uraian) !== ''],
            ['kode' => 'AKAR', 'label' => 'Akar masalah', 'isi' => $i->akar_masalah, 'terisi' => trim((string) $i->akar_masalah) !== ''],
            ['kode' => 'DAMPAK', 'label' => 'Dampak', 'isi' => $i->dampak, 'terisi' => trim((string) $i->dampak) !== ''],
            ['kode' => 'REKOMENDASI', 'label' => 'Rekomendasi', 'isi' => $i->rekomendasi, 'terisi' => trim((string) $i->rekomendasi) !== ''],
            ['kode' => 'PIC', 'label' => 'PIC', 'isi' => $pic, 'terisi' => (bool) $pic],
            ['kode' => 'TARGET', 'label' => 'Target', 'isi' => $target, 'terisi' => (bool) $target],
            ['kode' => 'STATUS', 'label' => 'Status', 'isi' => $status.($aksi->count() ? ' · '.$aksi->where('status', 'SELESAI')->count().'/'.$aksi->count().' aksi selesai' : ''), 'terisi' => $aksi->isNotEmpty() || $i->status !== 'TERBUKA'],
            ['kode' => 'PENYELESAIAN', 'label' => 'Penyelesaian', 'isi' => $i->penyelesaian, 'terisi' => $i->status === 'SELESAI' && trim((string) $i->penyelesaian) !== ''],
        ];
    }

    /**
     * KPI isu untuk PSN terpilih (register isu terkini):
     * tingkat penyelesaian = isu selesai ÷ seluruh isu; rata-rata hari penyelesaian; aksi lewat target; isu terbuka teranalisis.
     */
    public function kpi(array $psnIds): array
    {
        $hariIni = now()->toDateString();
        $i = DB::table('isu')->whereIn('psn_id', $psnIds)->whereNull('deleted_at')->selectRaw("
            COUNT(*) AS total,
            SUM(status = 'SELESAI') AS selesai,
            SUM(status <> 'SELESAI') AS terbuka,
            AVG(CASE WHEN status = 'SELESAI' AND tanggal_selesai IS NOT NULL AND created_at IS NOT NULL THEN DATEDIFF(tanggal_selesai, DATE(created_at)) END) AS rata_hari,
            SUM(status <> 'SELESAI' AND TRIM(COALESCE(akar_masalah, '')) <> '' AND TRIM(COALESCE(dampak, '')) <> '' AND TRIM(COALESCE(rekomendasi, '')) <> '') AS teranalisis
        ")->first();
        $tl = DB::table('isu_tindak_lanjut as t')->join('isu as i', 'i.id', '=', 't.isu_id')->whereNull('i.deleted_at')
            ->whereIn('t.psn_id', $psnIds)->whereNull('t.deleted_at')->selectRaw("
                COUNT(*) AS total,
                SUM(t.status = 'SELESAI') AS selesai,
                SUM(t.status NOT IN ('SELESAI', 'BATAL') AND t.target_tanggal IS NOT NULL AND t.target_tanggal < ?) AS lewat_target
            ", [$hariIni])->first();
        $total = (int) $i->total;
        $terbuka = (int) $i->terbuka;

        return [
            'total' => $total, 'selesai' => (int) $i->selesai, 'terbuka' => $terbuka,
            'tingkat_penyelesaian' => $total > 0 ? round($i->selesai / $total * 100, 1) : null,
            'rata_hari_penyelesaian' => $i->rata_hari !== null ? round((float) $i->rata_hari, 0) : null,
            'teranalisis' => (int) $i->teranalisis,
            'teranalisis_persen' => $terbuka > 0 ? round($i->teranalisis / $terbuka * 100, 1) : null,
            'aksi' => (int) $tl->total, 'aksi_selesai' => (int) $tl->selesai, 'aksi_lewat_target' => (int) $tl->lewat_target,
        ];
    }

    /** Simpan analisis & status isu. Status Selesai mengisi tanggal selesai; perubahan status/PIC/tenggat dicatat untuk SIRENDA lama. */
    public function simpanIsu(Isu $i, array $d, User $u): bool
    {
        $i->fill($d);
        if ($i->isDirty('status')) {
            $i->tanggal_selesai = $i->status === 'SELESAI' ? now()->toDateString() : null;
        }
        if (! $i->isDirty()) {
            return false;
        }
        $kirim = $i->isDirty(['status', 'pic_nama', 'tenggat', 'tindak_lanjut', 'tanggal_selesai']);
        $i->save();
        if ($kirim) {
            $this->balik->catatIsu($i, $u);
        }

        return true;
    }

    /** Tambah/ubah aksi tindak lanjut. Status Selesai mengisi tanggal selesai aksi. */
    public function simpanAksi(Isu $i, ?IsuTindakLanjut $t, array $d): IsuTindakLanjut
    {
        $t ??= new IsuTindakLanjut(['isu_id' => $i->id, 'psn_id' => $i->psn_id]);
        $t->fill($d);
        if ($t->isDirty('status') || ! $t->exists) {
            $t->tanggal_selesai = $t->status === 'SELESAI' ? ($t->tanggal_selesai ?? now()->toDateString()) : null;
        }
        if ($t->isDirty() || ! $t->exists) {
            $t->save();
        }

        return $t;
    }
}
