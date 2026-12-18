<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\HasJejak;
use Illuminate\Database\Eloquent\Model;

/** Tinjauan PMO atas satu lampiran usulan di SIF (dikirim sebagai attachment_reviews[] pada POST /{kode}/penilaian). */
class UsulanTinjauanLampiran extends Model
{
    use Auditable, HasJejak;

    public const STATUS = ['pending' => 'Belum ditinjau', 'sesuai' => 'Sesuai', 'perlu_perbaikan' => 'Perlu perbaikan'];

    protected $table = 'usulan_tinjauan_lampiran';

    protected $guarded = ['id'];

    public function auditPsnId(): ?int
    {
        return UsulanPsn::withoutGlobalScopes()->whereKey($this->usulan_id)->value('psn_id');
    }
}
