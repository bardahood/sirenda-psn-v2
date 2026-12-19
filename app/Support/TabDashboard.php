<?php

namespace App\Support;

use App\Models\User;

/**
 * Tab menu Dashboard yang boleh dibuka per peran (config psn_dashboard.rbac.tab_dashboard, izin dashboard.{kode}).
 * Peran tanpa satu pun izin dashboard.* (belum pernah diatur per tab) membuka semua tab, agar peran lama tidak berubah.
 * Super Admin selalu penuh lewat Gate::before.
 */
class TabDashboard
{
    /** @return array<string, array{label:string, rute:string, api:list<string>}> */
    public static function daftar(): array
    {
        return (array) config('psn_dashboard.rbac.tab_dashboard', []);
    }

    public static function izin(string $kode): string
    {
        return "dashboard.{$kode}";
    }

    /** @return list<string> kode tab yang boleh dibuka, berurutan seperti config */
    public static function diizinkan(?User $u): array
    {
        if (! $u || ! $u->can('ringkasan.lihat')) {
            return [];
        }
        $semua = array_keys(self::daftar());
        if ($u->hasRole('Super Admin')) {
            return $semua;
        }
        $punya = $u->getAllPermissions()->pluck('name')->flip();
        $dipilih = array_values(array_filter($semua, fn ($k) => isset($punya[self::izin($k)])));

        return $dipilih ?: $semua;
    }

    public static function boleh(?User $u, string $kode): bool
    {
        return in_array($kode, self::diizinkan($u), true);
    }

    /** URL tab pertama yang boleh dibuka (dipakai menu Dashboard di topbar), null bila tidak ada. */
    public static function urlAwal(?User $u): ?string
    {
        $boleh = self::diizinkan($u);
        // Tab awal bawaan (Ikhtisar) bila diizinkan; selain itu tab pertama yang dicentang.
        $awal = (string) config('psn_dashboard.rbac.tab_dashboard_awal', 'ikhtisar');
        $kode = in_array($awal, $boleh, true) ? $awal : ($boleh[0] ?? null);

        return $kode ? parse_url(route(self::daftar()[$kode]['rute']), PHP_URL_PATH) : null;
    }
}
