<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Throwable;

/**
 * Menu utama topbar dan halaman awal per pengguna, diturunkan dari izin peran ({modul}.{aksi}).
 * Peran baru buatan Pengaturan > Peran & Hak Akses cukup dicentang modulnya: halaman awal setelah login
 * adalah menu pertama yang boleh dibuka, bukan selalu Dashboard.
 */
class MenuAplikasi
{
    /** [label, label pendek (topbar), url, izin/gate (null = semua pengguna), ikon SVG path]; gate menu-* = AksesMenu */
    public const MENU = [
        ['Dashboard', 'Dashboard', '/dashboard', 'ringkasan.lihat', 'M3 13h8V3H3v10Zm0 8h8v-6H3v6Zm10 0h8V11h-8v10Zm0-18v6h8V3h-8Z'],
        ['Profile PSN', 'Profile', '/proyek', 'portofolio.lihat', 'M4 6h16M4 12h16M4 18h10'],
        ['Perencanaan', 'Perencanaan', '/perencanaan', 'perencanaan.lihat', 'M9 11l3 3L22 4M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11'],
        ['Evaluasi Status PSN', 'Evaluasi', '/evaluasi-status', 'evaluasi.lihat', 'M9 12l2 2 4-4M7.8 4.7a3.4 3.4 0 0 0 1.9-.8 3.4 3.4 0 0 1 4.6 0 3.4 3.4 0 0 0 1.9.8 3.4 3.4 0 0 1 3.1 3.1c.1.7.4 1.4.8 1.9a3.4 3.4 0 0 1 0 4.6 3.4 3.4 0 0 0-.8 1.9 3.4 3.4 0 0 1-3.1 3.1 3.4 3.4 0 0 0-1.9.8 3.4 3.4 0 0 1-4.6 0 3.4 3.4 0 0 0-1.9-.8 3.4 3.4 0 0 1-3.1-3.1 3.4 3.4 0 0 0-.8-1.9 3.4 3.4 0 0 1 0-4.6c.4-.5.7-1.2.8-1.9a3.4 3.4 0 0 1 3.1-3.1Z'],
        ['Pengisian & Verifikasi', 'Pengisian', '/pengisian', 'menu-pengisian', 'M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7M18.5 2.5a2.1 2.1 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5Z'],
        ['Risiko, Isu & Regulasi', 'Risiko & Isu', '/risiko', 'risiko.lihat', 'M12 9v4m0 4h.01M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z'],
        ['Monitoring Lapangan', 'Lapangan', '/monitoring-lapangan', 'menu-lapangan', 'M12 21s-7-6.1-7-11.5a7 7 0 1 1 14 0C19 14.9 12 21 12 21Zm0-9a2.5 2.5 0 1 0 0-5 2.5 2.5 0 0 0 0 5Z'],
        ['Peta Sebaran', 'Peta', '/peta', 'menu-peta', 'M9 20l-5.4-2.7A1 1 0 0 1 3 16.4V5.6a1 1 0 0 1 1.4-.9L9 7m0 13 6-3m-6 3V7m6 10 4.6 2.3a1 1 0 0 0 1.4-.9V7.6a1 1 0 0 0-.6-.9L15 4m0 13V4m0 0L9 7'],
        ['Kualitas Data', 'Kualitas Data', '/kualitas-data', 'kualitas.lihat', 'M9 17v-6m4 6V7m4 10v-3M5 21h14'],
        ['Laporan Presiden', 'Laporan', '/laporan', 'laporan.lihat', 'M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8l-6-6Zm0 0v6h6M8 13h8M8 17h5'],
        ['Info PSN', 'Info PSN', '/info', 'info.lihat', 'M4 4h12a2 2 0 0 1 2 2v12a2 2 0 0 0 2 2H6a2 2 0 0 1-2-2V4Zm14 4h2v10a2 2 0 0 1-2 2M8 8h6M8 12h6M8 16h4'],
        ['Kamus Indikator', 'Kamus', '/kamus-indikator', 'menu-kamus', 'M4 19.5A2.5 2.5 0 0 1 6.5 17H20M4 19.5A2.5 2.5 0 0 0 6.5 22H20V2H6.5A2.5 2.5 0 0 0 4 4.5v15Z'],
        ['Pengaturan', 'Pengaturan', '/pengaturan', 'pengaturan.kelola', 'M12 15a3 3 0 1 0 0-6 3 3 0 0 0 0 6Zm7.4-3a7.4 7.4 0 0 0-.1-1.2l2-1.6-2-3.4-2.4 1a7.6 7.6 0 0 0-2-1.2L14.5 3h-5l-.4 2.6a7.6 7.6 0 0 0-2 1.2l-2.4-1-2 3.4 2 1.6a7.4 7.4 0 0 0 0 2.4l-2 1.6 2 3.4 2.4-1a7.6 7.6 0 0 0 2 1.2l.4 2.6h5l.4-2.6a7.6 7.6 0 0 0 2-1.2l2.4 1 2-3.4-2-1.6c.1-.4.1-.8.1-1.2Z'],
    ];

    /** @return list<array{0:string,1:string,2:string,3:?string,4:string}> */
    public static function untuk(?User $u): array
    {
        $ringkas = self::ringkas($u);
        $menu = array_filter(self::MENU, fn ($m) => ($m[3] === null || ($u && $u->can($m[3])))
            && ($ringkas === null || in_array($m[2], $ringkas['menu'] ?? [], true)));

        // Menu Dashboard menuju tab pertama yang boleh dibuka peran (Pengaturan > Peran & Hak Akses);
        // disembunyikan bila tidak ada tab yang diizinkan.
        $hasil = [];
        foreach ($menu as $m) {
            if ($m[2] === '/dashboard') {
                if (! $awal = TabDashboard::urlAwal($u)) {
                    continue;
                }
                $m[2] = $awal;
            }
            $hasil[] = $m;
        }

        return $hasil;
    }

    /** URL menu pertama yang boleh dibuka (menu tanpa izin khusus dipakai bila tidak ada yang lain). */
    public static function halamanAwal(?User $u): string
    {
        if (($awal = self::ringkas($u)['halaman_awal'] ?? null) && $u && self::bolehDibuka($u, $awal)) {
            return $awal;
        }
        $menu = self::untuk($u);

        return (collect($menu)->first(fn ($m) => $m[3] !== null) ?? $menu[0] ?? [2 => '/ganti-password'])[2];
    }

    /** 'ability,arg' -> ['ability', ['arg']] (argumen gate ikut diperiksa). */
    protected static function kemampuan(string $isi): array
    {
        $b = explode(',', $isi);

        return [array_shift($b), $b];
    }

    /**
     * Pengaturan menu ringkas bila pengguna memegang peran di config rbac.peran_menu_ringkas
     * (mis. Menteri) dan tidak memegang peran lain yang lebih luas.
     *
     * @return array{menu?: list<string>, halaman_awal?: string}|null
     */
    public static function ringkas(?User $u): ?array
    {
        if (! $u) {
            return null;
        }
        $cfg = (array) config('psn_dashboard.rbac.peran_menu_ringkas', []);
        $peran = $u->getRoleNames();
        if ($peran->isEmpty() || $peran->contains(fn ($p) => ! isset($cfg[$p]))) {
            return null;
        }

        return $cfg[$peran->first()];
    }

    /** Apakah URL internal boleh dibuka pengguna (izin middleware can:* pada rutenya). */
    public static function bolehDibuka(User $u, string $url): bool
    {
        try {
            $rute = Route::getRoutes()->match(Request::create($url));
        } catch (Throwable) {
            return false;
        }
        foreach ($rute->gatherMiddleware() as $m) {
            if (is_string($m) && str_starts_with($m, 'can:') && ! $u->can(...self::kemampuan(substr($m, 4)))) {
                return false;
            }
        }

        return true;
    }
}
