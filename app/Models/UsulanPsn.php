<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\DalamCakupanPsn;
use App\Models\Concerns\HasJejak;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Usulan PSN baru. Cakupan akses: direktorat pengampu (unit_kerja_id).
 */
class UsulanPsn extends Model
{
    use Auditable, DalamCakupanPsn, HasJejak, SoftDeletes;

    protected $table = 'usulan_psn';

    protected $guarded = ['id'];

    public const JENIS_PENGUSUL = ['KL' => 'Kementerian/Lembaga', 'PEMDA' => 'Pemerintah Daerah', 'BUMN_SWASTA' => 'BUMN/Swasta'];

    protected function casts(): array
    {
        return ['is_infrastruktur' => 'boolean', 'nilai_investasi_rp' => 'decimal:2'];
    }

    public function kolomCakupanUnit(): string
    {
        return 'unit_kerja_id';
    }

    public function auditPsnId(): ?int
    {
        return $this->psn_id;
    }

    public function klaster(): BelongsTo
    {
        return $this->belongsTo(RefKlaster::class);
    }

    public function unitKerja(): BelongsTo
    {
        return $this->belongsTo(RefUnitKerja::class);
    }

    public function pengusulInstansi(): BelongsTo
    {
        return $this->belongsTo(RefInstansi::class, 'pengusul_instansi_id');
    }

    public function lokasi(): HasMany
    {
        return $this->hasMany(UsulanLokasi::class, 'usulan_id');
    }

    /** Titik/garis koordinat lokasi usulan (catatan 29 Des butir 8). */
    public function titik(): HasMany
    {
        return $this->hasMany(UsulanTitik::class, 'usulan_id')->orderBy('id');
    }

    public function penilaian(): HasMany
    {
        return $this->hasMany(Penilaian::class, 'usulan_id');
    }

    /** Penilaian terbaru. */
    public function penilaianTerakhir(): HasOne
    {
        return $this->hasOne(Penilaian::class, 'usulan_id')->latestOfMany('id');
    }

    /** Data integrasi PSI (null untuk usulan yang diinput langsung di SIRENDA). */
    public function psi(): HasOne
    {
        return $this->hasOne(UsulanPsi::class, 'usulan_id');
    }

    public function jalurKritis(): HasMany
    {
        return $this->hasMany(UsulanJalurKritis::class, 'usulan_id')->orderBy('urutan')->orderBy('id');
    }

    /** Titik jalur kritis tahap perencanaan (diisi tim perencanaan). */
    public function tonggakKritis(): HasMany
    {
        return $this->hasMany(UsulanTonggakKritis::class, 'usulan_id')->orderBy('urutan')->orderBy('id');
    }

    /** Tinjauan PMO per lampiran SIF (attachment_reviews). */
    public function tinjauanLampiran(): HasMany
    {
        return $this->hasMany(UsulanTinjauanLampiran::class, 'usulan_id');
    }

    /** Catatan PMO per isian SIF (field_notes). */
    public function catatanIsian(): HasMany
    {
        return $this->hasMany(UsulanCatatanIsian::class, 'usulan_id')->orderBy('path');
    }

    public function dokumen(): HasMany
    {
        return $this->hasMany(UsulanDokumen::class, 'usulan_id')->orderBy('id');
    }

    public function plenoUsulan(): HasMany
    {
        return $this->hasMany(PlenoUsulan::class, 'usulan_id')->orderByDesc('id');
    }

    public function rekomendasiResmi(): HasMany
    {
        return $this->hasMany(UsulanRekomendasi::class, 'usulan_id')->orderByDesc('id');
    }

    /** Baris Lembar Monitoring Penilaian (tim perencanaan). */
    public function monitoring(): HasOne
    {
        return $this->hasOne(UsulanMonitoring::class, 'usulan_id');
    }

    /** Rekomendasi resmi FINAL terbaru. */
    public function rekomendasiFinal(): HasOne
    {
        return $this->hasOne(UsulanRekomendasi::class, 'usulan_id')->ofMany(['id' => 'max'], fn ($q) => $q->where('status', 'FINAL'));
    }
}
