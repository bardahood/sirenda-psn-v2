<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Baris Lembar Monitoring Penilaian Proyek PSN untuk satu usulan (App\Services\LembarMonitoringService). */
class UsulanMonitoring extends Model
{
    use SoftDeletes;

    protected $table = 'usulan_monitoring';

    protected $guarded = ['id'];

    public const STATUS_PLENO = ['SUDAH_PLENO' => 'Sudah pleno', 'PENDALAMAN' => 'Pendalaman'];

    public const STATUS_MCA = ['SELESAI' => 'Selesai', 'BELUM_MULAI' => 'Belum mulai'];

    protected function casts(): array
    {
        return [
            'data_asli' => 'array',
            'ada_surat_pengusulan' => 'boolean', 'ada_formulir_pengusulan' => 'boolean', 'ada_form_penilaian' => 'boolean',
            'ada_ringkasan_penilaian' => 'boolean', 'ada_ppt' => 'boolean', 'surat_deputi' => 'boolean', 'surat_menteri' => 'boolean',
            'masuk_rkp' => 'boolean', 'kunjungan_lapangan' => 'boolean',
            'kriteria_pendukung_persen' => 'float', 'kriteria_kesiapan_persen' => 'float', 'kriteria_tambahan_persen' => 'float', 'nilai_mca_persen' => 'float',
        ];
    }

    public function usulan(): BelongsTo
    {
        return $this->belongsTo(UsulanPsn::class, 'usulan_id');
    }

    public function klasterPkpn(): BelongsTo
    {
        return $this->belongsTo(RefKlasterPkpn::class, 'klaster_pkpn_id');
    }
}
