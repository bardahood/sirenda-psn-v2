<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\DalamCakupanPsn;
use App\Models\Concerns\HasJejak;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Aksi tindak lanjut debottlenecking satu isu (PIC, target, status, hasil). */
class IsuTindakLanjut extends Model
{
    use Auditable, DalamCakupanPsn, HasJejak, SoftDeletes;

    protected $table = 'isu_tindak_lanjut';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['target_tanggal' => 'date', 'tanggal_selesai' => 'date'];
    }

    public function isu(): BelongsTo
    {
        return $this->belongsTo(Isu::class);
    }

    public function picUnit(): BelongsTo
    {
        return $this->belongsTo(RefUnitKerja::class, 'pic_unit_kerja_id');
    }

    /** Aksi belum selesai/batal dan targetnya sudah lewat. */
    public function lewatTarget(): bool
    {
        return ! in_array($this->status, ['SELESAI', 'BATAL'], true) && $this->target_tanggal !== null && $this->target_tanggal->lt(now()->startOfDay());
    }
}
