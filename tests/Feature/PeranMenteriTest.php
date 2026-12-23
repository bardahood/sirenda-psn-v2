<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\MenuAplikasi;
use Database\Seeders\PeranSeeder;
use Database\Seeders\ReferensiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;
use Tests\Support\BuatDataPsn;
use Tests\TestCase;

/** Peran Menteri (tindak lanjut rapat 18 Des 2026): menu Dashboard + Laporan, halaman awal Ringkasan Pimpinan. */
class PeranMenteriTest extends TestCase
{
    use BuatDataPsn, RefreshDatabase;

    private function menteri(): User
    {
        $this->seed([ReferensiSeeder::class, PeranSeeder::class]);
        $u = User::create(['username' => 'menteri.uji', 'name' => 'Menteri Uji', 'email' => Str::random(8).'@uji.test', 'password' => 'rahasia-uji-123']);
        $u->assignRole('Menteri');

        return $u;
    }

    public function test_login_mendarat_di_ringkasan_pimpinan_dan_menu_ringkas(): void
    {
        $this->menteri();
        $this->withSession(['captcha_jawaban' => 10])->post('/login', ['login' => 'menteri.uji', 'password' => 'rahasia-uji-123', 'captcha' => '10'])
            ->assertRedirect('/dashboard/pimpinan');

        $html = $this->get('/dashboard/pimpinan')->assertOk()->getContent();
        preg_match('#<nav[^>]*aria-label="Navigasi utama"[^>]*>(.*?)</nav>#s', $html, $nav);
        preg_match_all('#(?<![:\w-])href="[^"]*?(/[a-z\-/]*)"#', $nav[1] ?? '', $href);
        $menu = array_values(array_unique(array_map(fn ($h) => rtrim($h, '/'), $href[1])));
        $this->assertContains('/dashboard', $menu);
        $this->assertContains('/laporan', $menu);
        foreach (['/proyek', '/peta', '/perencanaan', '/risiko', '/kamus-indikator', '/pengaturan'] as $tersembunyi) {
            $this->assertNotContains($tersembunyi, $menu, "Menu {$tersembunyi} seharusnya tersembunyi untuk Menteri");
        }
        $this->get('/laporan')->assertOk();
        $this->get('/pengaturan')->assertForbidden();
        $this->get('/perencanaan')->assertForbidden();
    }

    public function test_klik_telusur_dari_dashboard_ke_profile_tetap_boleh(): void
    {
        $u = $this->menteri();
        $psn = $this->buatPsn(['nama' => 'PSN Uji Menteri']);
        $this->actingAs($u)->get('/proyek')->assertOk();
        $this->actingAs($u)->get('/proyek/'.$psn->id)->assertOk();
    }

    public function test_peran_lain_bersama_menteri_memakai_menu_penuh(): void
    {
        $u = $this->menteri();
        $u->assignRole('Tim Koordinasi/PMO');
        $this->assertNull(MenuAplikasi::ringkas($u));
        $this->assertSame('/dashboard', MenuAplikasi::halamanAwal($u));
        $this->assertTrue(Role::where('name', 'Menteri')->exists());
    }
}
