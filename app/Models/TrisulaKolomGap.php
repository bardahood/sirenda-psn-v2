<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\HasJejak;
use Illuminate\Database\Eloquent\Model;

/** Koreksi pemetaan indikator Trisula ke kolom tabel Capaian Trisula (dikunci pada trisula.legacy_id). */
class TrisulaKolomGap extends Model
{
    use Auditable, HasJejak;

    protected $table = 'trisula_kolom_gap';

    protected $guarded = ['id'];

    /** PSN pemilik indikator (untuk audit_log). */
    public function auditPsnId(): ?int
    {
        $id = Trisula::withoutGlobalScopes()->where('legacy_id', $this->trisula_legacy_id)->value('psn_id');

        return $id !== null ? (int) $id : null;
    }
}
