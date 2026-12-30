<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\HasJejak;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Daftar Pemutakhiran RKP (penampung, tanpa unggah/input ulang). */
class RkpPemutakhiran extends Model
{
    use Auditable, HasJejak, SoftDeletes;

    protected $table = 'rkp_pemutakhiran';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['kandidat_diperbarui_at' => 'datetime', 'ditetapkan_at' => 'datetime'];
    }

    public function item(): HasMany
    {
        return $this->hasMany(RkpPemutakhiranItem::class, 'pemutakhiran_id');
    }

    public function isFinal(): bool
    {
        return $this->status === 'FINAL';
    }
}
