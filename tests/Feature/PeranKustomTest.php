<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\PeranSeeder;
use Database\Seeders\ReferensiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\Support\BuatDataPsn;
use Tests\TestCase;

/** Peran baru buatan Super Admin (Pengaturan > Peran & Hak Akses) hanya dibatasi oleh izin yang dicentang. */
class PeranKustomTest extends TestCase
{
    use BuatDataPsn, RefreshDatabase;

    public function test_peran_dashboard_dan_perencanaan_dapat_login_dan_membuka_menunya(): void
    {
        $this->seed([ReferensiSeeder::class, PeranSeeder::class]);
        Role::create(['name' => 'Dit Perencanaan', 'guard_name' => 'web'])->syncPermissions(['ringkasan.lihat', 'perencanaan.lihat']);
        $u = User::create(['username' => 'dit.ren', 'name' => 'Dit Perencanaan', 'email' => Str::random(8).'@uji.test', 'password' => 'rahasia-uji-123']);
        $u->assignRole('Dit Perencanaan');

        $this->withSession(['captcha_jawaban' => 10])->post('/login', ['login' => 'dit.ren', 'password' => 'rahasia-uji-123', 'captcha' => '10'])->assertRedirect(route('dashboard'));
        foreach (['/dashboard', '/dashboard/pelaksanaan', '/peta', '/perencanaan', '/api/v1/filter-opsi', '/api/v1/dashboard/ikhtisar', '/api/v1/dashboard/kpi'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_setiap_modul_tunggal_tidak_berujung_403(): void
    {
        $this->seed([ReferensiSeeder::class, PeranSeeder::class]);
        $this->buatPsn(['nama' => 'PSN Uji Peran']);
        $gagal = [];
        foreach (config('psn_dashboard.rbac.modul') as $kode => $m) {
            $nama = 'Uji '.$kode;
            $tingkat = array_key_last($m['aksi']);
            $izin = array_map(fn ($a) => "{$kode}.{$a}", array_slice(PeranSeeder::TINGKAT, 0, array_search($tingkat, PeranSeeder::TINGKAT) + 1));
            foreach ($izin as $i) {
                Permission::findOrCreate($i);
            }
            Role::create(['name' => $nama, 'guard_name' => 'web'])->syncPermissions($izin);
            $u = User::create(['username' => 'u'.Str::random(6), 'name' => $nama, 'email' => Str::random(8).'@uji.test', 'password' => 'rahasia-uji-123']);
            $u->assignRole($nama);
            auth()->logout();
            $r = $this->withSession(['captcha_jawaban' => 10])->post('/login', ['login' => $u->username, 'password' => 'rahasia-uji-123', 'captcha' => '10']);
            $tujuan = $r->headers->get('Location');
            $halaman = $this->followingRedirects()->get($tujuan);
            if ($halaman->status() !== 200) {
                $gagal[] = "{$kode}: halaman awal {$tujuan} -> {$halaman->status()}";

                continue;
            }
            preg_match_all('#<nav[^>]*aria-label="Navigasi utama"[^>]*>(.*?)</nav>#s', $halaman->getContent(), $nav);
            preg_match_all('#(?<![:\w-])href="([^"]+)"#', implode('', $nav[1]), $href);
            foreach (array_unique($href[1]) as $url) {
                $s = $this->followingRedirects()->get($url)->status();
                if ($s >= 400) {
                    $gagal[] = "{$kode}: {$url} -> {$s}";
                }
            }
        }
        $this->assertSame([], $gagal);
    }

    public function test_halaman_403_mengarahkan_ke_halaman_awal_peran(): void
    {
        $this->seed([ReferensiSeeder::class, PeranSeeder::class]);
        Role::create(['name' => 'Dit Pengendalian', 'guard_name' => 'web'])->syncPermissions(['portofolio.lihat', 'detail.lihat', 'evaluasi.lihat']);
        $u = User::create(['username' => 'dit.dal', 'name' => 'Dit Pengendalian', 'email' => Str::random(8).'@uji.test', 'password' => 'rahasia-uji-123']);
        $u->assignRole('Dit Pengendalian');

        // Tanpa izin Dashboard: login dan "/" menuju menu pertama yang diizinkan.
        $this->withSession(['captcha_jawaban' => 10])->post('/login', ['login' => 'dit.dal', 'password' => 'rahasia-uji-123', 'captcha' => '10'])->assertRedirect('/proyek');
        $this->get('/')->assertRedirect('/proyek');
        $this->get('/dashboard')->assertForbidden()->assertSee('Akses ditolak')->assertSee('Dit Pengendalian')->assertSee('href="/proyek"', false);
    }
}
