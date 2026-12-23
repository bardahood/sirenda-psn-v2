<?php

namespace App\Support;

use App\Models\User;
use Spatie\Permission\Models\Role;

/**
 * Panel (visual) per tab Dashboard yang boleh tampil per peran (Pengaturan > Peran & Hak Akses > Tab menu Dashboard).
 * Izin panel.{tab}.{kode}; kode KARTU = baris kartu angka utama. Penanda panel.diatur menandai peran yang sudah diatur;
 * peran tanpa penanda menampilkan semua panel (perilaku lama). Pengguna dengan beberapa peran: gabungan (cukup satu
 * peran yang mengizinkan). Super Admin selalu semua panel. Susunan grid: config psn_dashboard.rbac.panel_dashboard.
 */
class PanelDashboard
{
    public const PENANDA = 'panel.diatur';

    public const KARTU = 'KARTU';

    /** Kelas utuh agar terbaca Tailwind (content mencakup app/Support). Indeks = lebar kolom dari 24. */
    public const SPAN = [
        1 => 'layar:col-[span_1/span_1]', 2 => 'layar:col-[span_2/span_2]', 3 => 'layar:col-[span_3/span_3]', 4 => 'layar:col-[span_4/span_4]',
        5 => 'layar:col-[span_5/span_5]', 6 => 'layar:col-[span_6/span_6]', 7 => 'layar:col-[span_7/span_7]', 8 => 'layar:col-[span_8/span_8]',
        9 => 'layar:col-[span_9/span_9]', 10 => 'layar:col-[span_10/span_10]', 11 => 'layar:col-[span_11/span_11]', 12 => 'layar:col-[span_12/span_12]',
        13 => 'layar:col-[span_13/span_13]', 14 => 'layar:col-[span_14/span_14]', 15 => 'layar:col-[span_15/span_15]', 16 => 'layar:col-[span_16/span_16]',
        17 => 'layar:col-[span_17/span_17]', 18 => 'layar:col-[span_18/span_18]', 19 => 'layar:col-[span_19/span_19]', 20 => 'layar:col-[span_20/span_20]',
        21 => 'layar:col-[span_21/span_21]', 22 => 'layar:col-[span_22/span_22]', 23 => 'layar:col-[span_23/span_23]', 24 => 'layar:col-span-full',
    ];

    /** [ada kartu][jumlah baris panel] => kelas baris grid layar penuh. */
    public const BARIS = [
        1 => [0 => 'layar:grid-rows-[auto]', 1 => 'layar:grid-rows-[auto_minmax(0,1fr)]', 2 => 'layar:grid-rows-[auto_repeat(2,minmax(0,1fr))]'],
        0 => [0 => '', 1 => 'layar:grid-rows-[minmax(0,1fr)]', 2 => 'layar:grid-rows-[repeat(2,minmax(0,1fr))]'],
    ];

    /** @var array<string, string> kode panel => kelas */
    protected array $kelas = [];

    /** @var list<string> */
    protected array $tampil = [];

    protected int $jumlahBaris = 0;

    /** @return array<string, array{kartu:string, md_lebar:list<string>, baris:list<array<string, array{0:string,1:int}>>}> */
    public static function daftar(): array
    {
        return (array) config('psn_dashboard.rbac.panel_dashboard', []);
    }

    /** @return array<string, string> kode => judul (KARTU lebih dulu) */
    public static function panel(string $tab): array
    {
        $cfg = self::daftar()[$tab] ?? null;
        if (! $cfg) {
            return [];
        }
        $hasil = [self::KARTU => $cfg['kartu'] ?? 'Kartu angka utama'];
        foreach ($cfg['baris'] as $baris) {
            foreach ($baris as $kode => [$judul]) {
                $hasil[$kode] = $judul;
            }
        }

        return $hasil;
    }

    public static function izin(string $tab, string $kode): string
    {
        return "panel.{$tab}.{$kode}";
    }

    /** @return list<string> semua nilai "tab.kode" */
    public static function semua(): array
    {
        $hasil = [];
        foreach (array_keys(self::daftar()) as $tab) {
            foreach (array_keys(self::panel($tab)) as $kode) {
                $hasil[] = "{$tab}.{$kode}";
            }
        }

        return $hasil;
    }

    public static function izinPenuh(): array
    {
        return [self::PENANDA, ...array_map(fn ($tk) => 'panel.'.$tk, self::semua())];
    }

    /** @return list<string> "tab.kode" yang dicentang; peran yang belum pernah diatur = semua */
    public static function dipilihPeran(Role $role): array
    {
        $punya = $role->permissions->pluck('name')->flip();
        if (! isset($punya[self::PENANDA])) {
            return self::semua();
        }

        return array_values(array_filter(self::semua(), fn ($tk) => isset($punya['panel.'.$tk])));
    }

    /** @return list<string> kode panel yang tampil untuk pengguna pada tab ini */
    public static function terlihat(?User $u, string $tab): array
    {
        $semua = array_keys(self::panel($tab));
        if (! $u) {
            return [];
        }
        if ($u->hasRole('Super Admin')) {
            $boleh = $semua;
        } else {
            $dipilih = $u->roles->flatMap(fn (Role $r) => self::dipilihPeran($r))->flip();
            $boleh = array_values(array_filter($semua, fn ($k) => isset($dipilih["{$tab}.{$k}"])));
        }
        // Ringkasan Pimpinan: panel yang dimatikan di config berlaku untuk semua peran.
        if ($tab === 'pimpinan') {
            $mati = array_keys(array_filter((array) config('psn_dashboard.ringkasan_pimpinan.panel', []), fn ($v) => ! $v));
            $boleh = array_values(array_diff($boleh, $mati));
        }

        return $boleh;
    }

    /** Susunan panel tab untuk pengguna: panel tersembunyi tidak dirender, sisanya melebar mengisi baris & layar. */
    public static function tata(?User $u, string $tab): self
    {
        $t = new self;
        $t->tampil = self::terlihat($u, $tab);
        $cfg = self::daftar()[$tab] ?? ['baris' => [], 'md_lebar' => []];
        foreach ($cfg['baris'] as $baris) {
            $ada = array_filter($baris, fn ($k) => in_array($k, $t->tampil, true), ARRAY_FILTER_USE_KEY);
            if (! $ada) {
                continue;
            }
            $t->jumlahBaris++;
            // Lebar proporsional terhadap lebar asli; sisa pembulatan ke panel terakhir agar total tepat 24.
            $total = array_sum(array_column($ada, 1));
            $sisa = 24;
            $kode = array_keys($ada);
            foreach ($kode as $i => $k) {
                $n = $i === count($kode) - 1 ? $sisa : max(1, (int) round($ada[$k][1] * 24 / $total));
                $sisa -= $n;
                $md = count($ada) === 1 || in_array($k, $cfg['md_lebar'] ?? [], true) ? 'md:col-span-2 ' : '';
                $t->kelas[$k] = $md.self::SPAN[max(1, min(24, $n))];
            }
        }

        return $t;
    }

    public function tampil(string $kode): bool
    {
        return in_array($kode, $this->tampil, true);
    }

    public function kelas(string $kode): string
    {
        return $this->kelas[$kode] ?? '';
    }

    public function kelasGrid(): string
    {
        return self::BARIS[$this->tampil(self::KARTU) ? 1 : 0][$this->jumlahBaris];
    }

    /** Tidak ada panel maupun kartu yang tampil. */
    public function kosong(): bool
    {
        return $this->tampil === [];
    }
}
