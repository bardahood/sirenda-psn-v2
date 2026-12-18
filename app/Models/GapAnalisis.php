<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\DalamCakupanPsn;
use App\Models\Concerns\HasJejak;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Isian gap analisis per PSN per cut-off (analisis RO, anggaran, Trisula, penyebab, rekomendasi). */
class GapAnalisis extends Model
{
    use Auditable, DalamCakupanPsn, HasJejak, SoftDeletes;

    protected $table = 'gap_analisis';

    protected $guarded = ['id'];

    public function psn(): BelongsTo
    {
        return $this->belongsTo(Psn::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /** Mengisi: evaluasi.input; Operator K/L & Direktorat Sektor hanya untuk PSN yang diampu. Super Admin lewat Gate::before. */
    public static function bolehDiubah(?User $user, int $psnId): bool
    {
        return $user !== null && $user->can('evaluasi.input') && (! $user->ubahTerbatas() || $user->mengampuPsn($psnId));
    }
}
