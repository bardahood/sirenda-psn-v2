<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\HasJejak;
use App\Support\Info\Sematan;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Konten menu Info PSN: berita/artikel, galeri foto, atau video sematan. */
class InfoKonten extends Model
{
    use Auditable, HasJejak, SoftDeletes;

    protected $table = 'info_konten';

    protected $guarded = ['id'];

    public const JENIS = ['BERITA' => 'Berita', 'GALERI' => 'Galeri foto', 'VIDEO' => 'Video'];

    public const STATUS = ['DRAF' => 'Draf', 'TERBIT' => 'Terbit'];

    protected function casts(): array
    {
        return ['tanggal' => 'date', 'terbit_at' => 'datetime'];
    }

    public function psn(): BelongsTo
    {
        return $this->belongsTo(Psn::class)->withoutGlobalScopes();
    }

    public function media(): HasMany
    {
        return $this->hasMany(InfoMedia::class, 'konten_id')->orderBy('urutan')->orderBy('id');
    }

    public function penulis(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function scopeTerbit(Builder $q): Builder
    {
        return $q->where('status', 'TERBIT');
    }

    /** Gambar kartu: sampul unggahan, foto galeri pertama, atau pratinjau video (YouTube). */
    public function gambarKartu(): ?string
    {
        if ($this->sampul_path) {
            return route('info.berkas', ['konten' => $this->id, 'jenis' => 'sampul']);
        }
        if ($m = $this->media->first()) {
            return route('info.media', $m->id);
        }

        return Sematan::dari($this->video_url)['gambar'] ?? null;
    }
}
