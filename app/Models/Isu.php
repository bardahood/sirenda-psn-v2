<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\DalamCakupanPsn;
use App\Models\Concerns\HasJejak;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Isu extends Model
{
    use Auditable, DalamCakupanPsn, HasJejak, SoftDeletes;

    protected $table = 'isu';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'tenggat' => 'date',
            'tanggal_selesai' => 'date',
        ];
    }

    public function psn(): BelongsTo
    {
        return $this->belongsTo(Psn::class);
    }

    public function tindakLanjut(): HasMany
    {
        return $this->hasMany(IsuTindakLanjut::class)->orderByRaw('target_tanggal IS NULL')->orderBy('target_tanggal')->orderBy('id');
    }

    public function picUnit(): BelongsTo
    {
        return $this->belongsTo(RefUnitKerja::class, 'pic_unit_kerja_id');
    }
}
