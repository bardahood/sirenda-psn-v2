<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\HasJejak;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Tonggak jalur kritis tahap perencanaan per usulan PSN (docs/jalur-kritis-perencanaan.md). */
class UsulanTonggakKritis extends Model
{
    use Auditable, HasJejak;

    protected $table = 'usulan_tonggak_kritis';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['sebelumnya' => 'array', 'is_kritis' => 'boolean', 'target_tanggal' => 'date', 'realisasi_tanggal' => 'date'];
    }

    public function usulan(): BelongsTo
    {
        return $this->belongsTo(UsulanPsn::class, 'usulan_id');
    }

    public function auditPsnId(): ?int
    {
        return UsulanPsn::withoutGlobalScopes()->whereKey($this->usulan_id)->value('psn_id');
    }
}
