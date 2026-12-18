<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\DalamCakupanPsn;
use App\Models\Concerns\HasJejak;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Titik lokasi (koordinat) PSN per kabupaten/kota untuk peta sebaran. */
class PsnTitik extends Model
{
    use Auditable, DalamCakupanPsn, HasJejak, SoftDeletes;

    protected $table = 'psn_titik';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['lat' => 'float', 'lng' => 'float'];
    }

    public function psn(): BelongsTo
    {
        return $this->belongsTo(Psn::class);
    }

    public function kabupaten(): BelongsTo
    {
        return $this->belongsTo(RefWilayah::class, 'kabupaten_kode', 'kode');
    }

    /** Sama dengan bukti dokumen: detail.input atau risiko.input; peran ubah terbatas hanya PSN yang diampu. */
    public static function bolehDiubah(?User $user, int $psnId): bool
    {
        return PsnDokumen::bolehDiubah($user, $psnId);
    }
}
