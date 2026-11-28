<?php

namespace App\Models;

use App\Models\Concerns\HasJejak;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Foto galeri pada konten Info PSN (disk public, info/{konten_id}/...). */
class InfoMedia extends Model
{
    use HasJejak;

    protected $table = 'info_media';

    protected $guarded = ['id'];

    public function konten(): BelongsTo
    {
        return $this->belongsTo(InfoKonten::class, 'konten_id');
    }
}
