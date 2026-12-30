<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\HasJejak;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Titik koordinat lokasi usulan PSN (catatan 29 Des butir 8): satu titik atau satu garis (jalan tol, rel, pipa).
 * koordinat = larik [lintang, bujur]. Baris sumber SIF diganti setiap sinkron; baris MANUAL dipertahankan.
 */
class UsulanTitik extends Model
{
    use Auditable, HasJejak, SoftDeletes;

    public const JENIS = ['TITIK' => 'Titik', 'GARIS' => 'Garis (jalan, rel, pipa)'];

    protected $table = 'usulan_titik';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['koordinat' => 'array'];
    }

    public function usulan(): BelongsTo
    {
        return $this->belongsTo(UsulanPsn::class, 'usulan_id');
    }

    public function auditPsnId(): ?int
    {
        return UsulanPsn::withoutGlobalScopes()->whereKey($this->usulan_id)->value('psn_id');
    }

    /** Pasangan [lintang, bujur] valid di wilayah Indonesia (config psn_dashboard.peta.titik). */
    public static function sah(float $lat, float $lng): bool
    {
        $c = config('psn_dashboard.peta.titik');

        return $lat >= $c['lat'][0] && $lat <= $c['lat'][1] && $lng >= $c['lng'][0] && $lng <= $c['lng'][1];
    }

    /**
     * Teks isian garis/titik: satu pasang "lintang, bujur" per baris (spasi/titik koma juga diterima).
     *
     * @return list<array{0: float, 1: float}>|null null bila ada baris yang tidak terbaca atau di luar Indonesia
     */
    public static function bacaTeks(string $teks): ?array
    {
        $hasil = [];
        foreach (preg_split('/\r\n|\r|\n|;/', trim($teks)) as $baris) {
            if (trim($baris) === '') {
                continue;
            }
            if (! preg_match('/^\s*(-?\d+(?:\.\d+)?)\s*[,\s]\s*(-?\d+(?:\.\d+)?)\s*$/', $baris, $m) || ! self::sah((float) $m[1], (float) $m[2])) {
                return null;
            }
            $hasil[] = [round((float) $m[1], 7), round((float) $m[2], 7)];
        }

        return $hasil;
    }

    /**
     * Titik lokasi dari SIF (profil_psn.titik_lokasi[], usulan format ke Dit. PSI). Diterima:
     * {nama, jenis: titik|garis, koordinat: [[lat, lng], ...]}, {nama, lat, lng}, atau GeoJSON
     * {nama, geometry: {type: Point|LineString, coordinates: [lng, lat] | [[lng, lat], ...]}} / Feature.
     *
     * @return array{baris: list<array{jenis:string, nama:string, koordinat:array, keterangan:?string}>, peringatan: list<string>}
     */
    public static function dariSif(mixed $data): array
    {
        $baris = [];
        $peringatan = [];
        foreach (is_array($data) ? array_slice(array_values($data), 0, (int) config('psn_dashboard.peta.titik.maks_per_psn', 50)) : [] as $i => $t) {
            if (! is_array($t)) {
                continue;
            }
            $nama = trim((string) ($t['nama'] ?? $t['properties']['nama'] ?? $t['properties']['name'] ?? '')) ?: 'Lokasi '.($i + 1);
            $geo = $t['geometry'] ?? (isset($t['type'], $t['coordinates']) ? $t : null);
            $pasang = [];
            if (is_array($geo) && isset($geo['coordinates'])) {
                // GeoJSON: [bujur, lintang].
                $c = $geo['coordinates'];
                $daftar = ($geo['type'] ?? '') === 'Point' ? [$c] : (is_array($c) ? $c : []);
                foreach ($daftar as $p) {
                    is_array($p) && count($p) >= 2 && $pasang[] = [(float) $p[1], (float) $p[0]];
                }
            } elseif (isset($t['koordinat']) && is_array($t['koordinat'])) {
                foreach ($t['koordinat'] as $p) {
                    if (is_array($p) && isset($p['lat'], $p['lng'])) {
                        $pasang[] = [(float) $p['lat'], (float) $p['lng']];
                    } elseif (is_array($p) && count($p) >= 2) {
                        $pasang[] = [(float) $p[0], (float) $p[1]];
                    }
                }
            } elseif (isset($t['lat'], $t['lng'])) {
                $pasang[] = [(float) $t['lat'], (float) $t['lng']];
            }
            $pasang = array_map(fn ($p) => [round($p[0], 7), round($p[1], 7)], $pasang);
            if (! $pasang || array_filter($pasang, fn ($p) => ! self::sah($p[0], $p[1]))) {
                $peringatan[] = "Titik lokasi \"{$nama}\" dari SIF tidak terbaca atau di luar wilayah Indonesia; tidak disimpan.";

                continue;
            }
            $garis = strtolower((string) ($t['jenis'] ?? '')) === 'garis' || ($geo['type'] ?? '') === 'LineString' || count($pasang) > 1;
            $baris[] = ['jenis' => $garis && count($pasang) > 1 ? 'GARIS' : 'TITIK', 'nama' => mb_substr($nama, 0, 255),
                'koordinat' => $garis && count($pasang) > 1 ? $pasang : [$pasang[0]], 'keterangan' => isset($t['keterangan']) ? mb_substr((string) $t['keterangan'], 0, 500) : null];
        }

        return ['baris' => $baris, 'peringatan' => $peringatan];
    }
}
