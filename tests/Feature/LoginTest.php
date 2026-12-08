<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\PeranSeeder;
use Database\Seeders\ReferensiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([ReferensiSeeder::class, PeranSeeder::class]);
        $this->user = User::create(['username' => 'dit.sda', 'name' => 'Dit SDA', 'email' => 'sda@bappenas.go.id', 'password' => 'KataSandi-123'])->assignRole('Pimpinan');
    }

    /** Login via POST dengan jawaban captcha yang sudah disiapkan di sesi. */
    protected function postLogin(array $data): TestResponse
    {
        return $this->withSession(['captcha_jawaban' => 10])->post('/login', array_merge(['captcha' => '10'], $data));
    }

    public function test_login_dengan_username_atau_email_dan_tercatat(): void
    {
        $this->postLogin(['login' => 'dit.sda', 'password' => 'KataSandi-123'])->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($this->user);
        $this->post('/logout');
        $this->postLogin(['login' => 'SDA@bappenas.go.id', 'password' => 'KataSandi-123'])->assertRedirect('/dashboard');

        $this->assertSame(['LOGIN', 'LOGOUT', 'LOGIN'], DB::table('login_log')->orderBy('id')->pluck('aktivitas')->all());
        $this->assertSame(2, $this->user->fresh()->jumlah_login);
    }

    public function test_captcha_salah_ditolak(): void
    {
        $this->withSession(['captcha_jawaban' => 10])->post('/login', ['login' => 'dit.sda', 'password' => 'KataSandi-123', 'captcha' => '999'])
            ->assertSessionHasErrors('captcha');
        $this->assertGuest();
    }

    public function test_kata_sandi_salah_dan_pembatasan_percobaan(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->postLogin(['login' => 'dit.sda', 'password' => 'salah'])->assertSessionHasErrors('login');
        }
        $this->postLogin(['login' => 'dit.sda', 'password' => 'KataSandi-123'])->assertSessionHasErrors('login');
        $this->assertGuest();
        $this->assertSame(5, DB::table('login_log')->where('aktivitas', 'GAGAL')->count());
    }

    public function test_akun_nonaktif_ditolak_dan_dikeluarkan(): void
    {
        $this->user->update(['is_active' => false]);
        $this->postLogin(['login' => 'dit.sda', 'password' => 'KataSandi-123'])->assertSessionHasErrors('login');

        // Dinonaktifkan saat sesi berjalan.
        $this->actingAs($this->user)->get('/dashboard')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_wajib_ganti_kata_sandi_sebelum_lanjut(): void
    {
        $this->user->update(['wajib_ganti_password' => true]);
        $this->actingAs($this->user)->get('/dashboard')->assertRedirect('/ganti-password');
        $this->getJson('/api/v1/dashboard/kpi')->assertForbidden();

        $this->put('/ganti-password', ['password_lama' => 'KataSandi-123', 'password' => 'lemah', 'password_confirmation' => 'lemah'])->assertSessionHasErrors('password');
        $this->put('/ganti-password', ['password_lama' => 'KataSandi-123', 'password' => 'KataSandiBaru2026', 'password_confirmation' => 'KataSandiBaru2026'])->assertRedirect('/dashboard');
        $this->assertFalse($this->user->fresh()->wajib_ganti_password);
        $this->get('/dashboard')->assertOk();
    }

    public function test_header_keamanan_dan_batas_sesi(): void
    {
        $r = $this->get('/login')->assertOk();
        $this->assertSame('DENY', $r->headers->get('X-Frame-Options'));
        $this->assertSame('nosniff', $r->headers->get('X-Content-Type-Options'));
        $this->assertSame('strict-origin-when-cross-origin', $r->headers->get('Referrer-Policy'));

        $this->actingAs($this->user)->get('/dashboard')->assertHeader('Cache-Control', 'no-store, private');
        $this->assertSame(30, (int) config('session.lifetime'), 'session timeout 30 menit');
    }
}
