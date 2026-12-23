<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\DalamCakupanPsn;
use App\Models\Concerns\HasJejak;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class PsnDokumen extends Model
{
    use Auditable, DalamCakupanPsn, HasJejak, SoftDeletes;

    protected $table = 'psn_dokumen';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['tanggal_dokumen' => 'date'];
    }

    public function psn(): BelongsTo
    {
        return $this->belongsTo(Psn::class);
    }

    public function kategori(): BelongsTo
    {
        return $this->belongsTo(RefKode::class, 'kategori_id');
    }

    public function isu(): BelongsTo
    {
        return $this->belongsTo(Isu::class);
    }

    public function tindakLanjut(): BelongsTo
    {
        return $this->belongsTo(IsuTindakLanjut::class, 'isu_tindak_lanjut_id');
    }

    public function kunjungan(): BelongsTo
    {
        return $this->belongsTo(KunjunganLapangan::class, 'kunjungan_lapangan_id');
    }

    /** Label jenis (§6.17); dokumen lama tanpa jenis memakai kategori KATD. */
    public function labelJenis(): string
    {
        return config('psn_dashboard.dokumen.jenis.'.$this->jenis) ?? $this->kategori?->nama ?? 'Tanpa kategori';
    }

    public function adalahTautan(): bool
    {
        return Str::startsWith((string) $this->path, ['http://', 'https://']);
    }

    /** Alamat buka: tautan luar apa adanya, berkas lewat rute berizin. */
    public function urlBuka(): ?string
    {
        if (! $this->path) {
            return null;
        }

        return $this->adalahTautan() ? $this->path : route('dokumen.unduh', $this->id);
    }

    /**
     * Unggah/hapus dokumen PSN: detail.input (operator) atau risiko.input (PMO/sektor, bukti isu & lapangan);
     * peran ubah terbatas hanya pada PSN yang diampu.
     */
    public static function bolehDiubah(?User $user, int $psnId): bool
    {
        return $user !== null && ($user->can('detail.input') || $user->can('risiko.input'))
            && (! $user->ubahTerbatas() || $user->mengampuPsn($psnId));
    }
}
