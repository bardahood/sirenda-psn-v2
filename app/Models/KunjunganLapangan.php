<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\DalamCakupanPsn;
use App\Models\Concerns\HasJejak;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Kunjungan lapangan (§6.16): verifikasi kondisi aktual, temuan, rekomendasi, dan tautan ke isu debottlenecking. */
class KunjunganLapangan extends Model
{
    use Auditable, DalamCakupanPsn, HasJejak, SoftDeletes;

    protected $table = 'kunjungan_lapangan';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['tanggal_kunjungan' => 'date', 'progres_lapangan' => 'float'];
    }

    public function psn(): BelongsTo
    {
        return $this->belongsTo(Psn::class);
    }

    public function isu(): BelongsTo
    {
        return $this->belongsTo(Isu::class);
    }

    public function dokumen(): HasMany
    {
        return $this->hasMany(PsnDokumen::class)->latest();
    }

    /** Mencatat/mengubah kunjungan: risiko.input, dibatasi pada PSN yang diampu bagi peran ubah terbatas. */
    public static function bolehDiubah(?User $user, int $psnId): bool
    {
        return $user !== null && $user->can('risiko.input') && (! $user->ubahTerbatas() || $user->mengampuPsn($psnId));
    }
}
