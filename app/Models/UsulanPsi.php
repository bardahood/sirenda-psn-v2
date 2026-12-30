<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\HasJejak;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/** Amplop integrasi & isian formulir PSI untuk satu usulan (1:1 usulan_psn). */
class UsulanPsi extends Model
{
    use Auditable, HasJejak, SoftDeletes;

    protected $table = 'usulan_psi';

    protected $guarded = ['id'];

    /**
     * Apakah dua nama instansi menunjuk pihak yang sama (pengusul vs pemrakarsa profil_psn): huruf besar/kecil, spasi,
     * tanda baca, dan keterangan dalam kurung diabaikan. Dipakai agar pemrakarsa tidak ditampilkan dua kali.
     */
    public static function instansiSama(?string $a, ?string $b): bool
    {
        $normal = fn ($t) => trim(preg_replace(['/\([^)]*\)/u', '/[^\pL\pN]+/u'], ['', ' '], mb_strtolower((string) $t)));

        return $normal($a) !== '' && $normal($a) === $normal($b);
    }

    protected function casts(): array
    {
        return [
            'diajukan_at' => 'datetime', 'diterima_at' => 'datetime', 'diperbarui_at' => 'datetime', 'kirim_terakhir_at' => 'datetime', 'putaran' => 'integer', 'putaran_mulai_at' => 'datetime',
            'perlu_tinjau_ulang' => 'boolean', 'kontak' => 'array', 'rincian_lain' => 'array', 'kesiapan_lain' => 'array',
            'peringatan_impor' => 'array', 'payload_terakhir' => 'array', 'sudah_dinilai_sif' => 'boolean',
            'profil_psn' => 'array', 'infomemo' => 'array', 'diagram_jalur_kritis' => 'array', 'struktur_kelembagaan' => 'array',
        ];
    }

    public function usulan(): BelongsTo
    {
        return $this->belongsTo(UsulanPsn::class, 'usulan_id');
    }

    public function auditPsnId(): ?int
    {
        return UsulanPsn::withoutGlobalScopes()->whereKey($this->usulan_id)->value('psn_id');
    }

    public function surat(): BelongsTo
    {
        return $this->belongsTo(UsulanSurat::class, 'surat_id');
    }

    /** Kolom besar & mentah tidak dicatat di jejak audit (payload sudah ada di integrasi_psi_log). */
    public function auditAbaikan(): array
    {
        return ['created_at', 'updated_at', 'created_by', 'updated_by', 'deleted_by', 'payload_terakhir', 'diperbarui_at'];
    }

    /**
     * Putaran baru (pleno berulang): hasil putaran berjalan sudah terkirim ke SIF, lalu pengusul mengajukan ulang
     * (tanggal pengajuan SIF lebih baru dari kiriman terakhir, atau status kembali submitted/under_review setelah
     * revision_needed). Mengubah atribut (belum disimpan); true bila putaran baru dimulai.
     */
    public function mulaiPutaranBaruBila(?string $statusBaru, mixed $diajukanBaru): bool
    {
        if ($this->kirim_status !== 'TERKIRIM' || ! $this->kirim_terakhir_at) {
            return false;
        }
        $diajukan = $diajukanBaru ? Carbon::parse($diajukanBaru) : null;
        $ajukanUlang = $diajukan && $diajukan->gt($this->kirim_terakhir_at);
        $kembaliDariRevisi = in_array($statusBaru, ['submitted', 'under_review'], true) && $this->getOriginal('status_sif') === 'revision_needed';
        if (! $ajukanUlang && ! $kembaliDariRevisi) {
            return false;
        }
        $this->forceFill(['putaran' => (int) ($this->putaran ?: 1) + 1, 'putaran_mulai_at' => now(), 'kirim_status' => 'BELUM']);

        return true;
    }
}
