<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\HasJejak;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class RkpPemutakhiranItem extends Model
{
    use Auditable, HasJejak, SoftDeletes;

    protected $table = 'rkp_pemutakhiran_item';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['saran_sistem' => 'boolean', 'dimasukkan' => 'boolean', 'diubah_manual' => 'boolean', 'masih_kandidat' => 'boolean', 'nilai_rp' => 'decimal:2'];
    }

    public function pemutakhiran(): BelongsTo
    {
        return $this->belongsTo(RkpPemutakhiran::class, 'pemutakhiran_id');
    }

    public function klaster(): BelongsTo
    {
        return $this->belongsTo(RefKlaster::class, 'klaster_id');
    }
}
