<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\DalamCakupanPsn;
use App\Models\Concerns\HasJejak;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Dampak ekonomi/sosial, kontribusi nasional, keterkaitan prioritas wilayah, dan hasil sampling penilaian manfaat per PSN per tahun. */
class DampakPsn extends Model
{
    use Auditable, DalamCakupanPsn, HasJejak, SoftDeletes;

    protected $table = 'dampak_psn';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['tahun' => 'integer', 'tenaga_kerja_konstruksi' => 'integer', 'tenaga_kerja_operasi' => 'integer'];
    }

    public function psn(): BelongsTo
    {
        return $this->belongsTo(Psn::class);
    }

    /** Mengisi dampak: evaluasi.input; Operator K/L & Direktorat Sektor hanya untuk PSN yang diampu. Super Admin lewat Gate::before. */
    public static function bolehDiubah(?User $user, int $psnId): bool
    {
        return $user !== null && $user->can('evaluasi.input') && (! $user->ubahTerbatas() || $user->mengampuPsn($psnId));
    }
}
