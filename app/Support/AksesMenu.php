<?php

namespace App\Support;

use App\Models\User;
use Spatie\Permission\Models\Role;

/**
 * Menu yang dicentang per peran di Pengaturan > Peran & Hak Akses (config psn_dashboard.rbac.menu_atur):
 * Pengisian & Verifikasi, Monitoring Lapangan, Peta Sebaran, dan Kamus Indikator. Izin disimpan sebagai
 * menu.{kode}; penanda menu.diatur menandai peran yang sudah pernah diatur. Peran tanpa penanda membuka
 * semua menu ini (perilaku lama). Izin modul prasyarat ('syarat') tetap wajib. Super Admin selalu penuh.
 */
class AksesMenu
{
    public const PENANDA = 'menu.diatur';

    /** @return array<string, array{label:string, syarat:?string, syarat_label:?string}> */
    public static function daftar(): array
    {
        return (array) config('psn_dashboard.rbac.menu_atur', []);
    }

    public static function izin(string $kode): string
    {
        return "menu.{$kode}";
    }

    /** Semua izin menu.* (dipakai saat menyalin akses penuh). */
    public static function izinPenuh(): array
    {
        return [self::PENANDA, ...array_map([self::class, 'izin'], array_keys(self::daftar()))];
    }

    /** Kode menu yang dicentang pada peran; peran yang belum pernah diatur = semua. */
    public static function dipilihPeran(Role $role): array
    {
        $semua = array_keys(self::daftar());
        $punya = $role->permissions->pluck('name')->flip();
        if (! isset($punya[self::PENANDA])) {
            return $semua;
        }

        return array_values(array_filter($semua, fn ($k) => isset($punya[self::izin($k)])));
    }

    public static function boleh(?User $u, string $kode): bool
    {
        $cfg = self::daftar()[$kode] ?? null;
        if (! $u || ! $cfg) {
            return false;
        }
        if ($u->hasRole('Super Admin')) {
            return true;
        }
        if (! empty($cfg['syarat']) && ! $u->can($cfg['syarat'])) {
            return false;
        }

        // Cukup satu peran pengguna yang mengizinkan.
        return $u->roles->contains(fn (Role $r) => in_array($kode, self::dipilihPeran($r), true));
    }
}
