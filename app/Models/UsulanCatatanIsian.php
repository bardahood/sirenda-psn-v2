<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\HasJejak;
use Illuminate\Database\Eloquent\Model;

/** Catatan PMO atas satu isian usulan SIF (dikirim sebagai field_notes {path: catatan} pada POST /{kode}/penilaian). */
class UsulanCatatanIsian extends Model
{
    use Auditable, HasJejak;

    protected $table = 'usulan_catatan_isian';

    protected $guarded = ['id'];

    public function auditPsnId(): ?int
    {
        return UsulanPsn::withoutGlobalScopes()->whereKey($this->usulan_id)->value('psn_id');
    }
}
