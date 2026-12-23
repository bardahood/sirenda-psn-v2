<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\MenuAplikasi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class LoginController extends Controller
{
    public function create(Request $request)
    {
        return view('auth.login', ['captcha' => $this->buatCaptcha($request)]);
    }

    public function store(Request $request)
    {
        $data = $request->validate(['login' => ['required', 'string', 'max:255'], 'password' => ['required', 'string'], 'captcha' => ['required', 'string']],
            [], ['login' => 'nama pengguna atau email', 'password' => 'kata sandi', 'captcha' => 'jawaban captcha']);

        if (! $this->captchaBenar($request, $data['captcha'])) {
            throw ValidationException::withMessages(['captcha' => 'Jawaban captcha salah. Silakan coba lagi.']);
        }

        // Batas 5 percobaan per menit per (login, IP).
        $kunci = Str::lower($data['login']).'|'.$request->ip();
        if (RateLimiter::tooManyAttempts($kunci, 5)) {
            throw ValidationException::withMessages(['login' => 'Terlalu banyak percobaan. Coba lagi dalam '.RateLimiter::availableIn($kunci).' detik.']);
        }

        $kolom = str_contains($data['login'], '@') ? 'email' : 'username';
        $user = User::where($kolom, Str::lower($data['login']))->first();

        if (! $user || ! Hash::check($data['password'], $user->password) || ! $user->is_active) {
            RateLimiter::hit($kunci);
            $this->log($user?->id, $data['login'], 'GAGAL', $request);
            throw ValidationException::withMessages(['login' => 'Nama pengguna atau kata sandi salah, atau akun tidak aktif.']);
        }

        RateLimiter::clear($kunci);
        Auth::login($user);
        $request->session()->regenerate();
        $user->forceFill(['last_login_at' => now(), 'jumlah_login' => $user->jumlah_login + 1])->saveQuietly();
        $this->log($user->id, $user->username, 'LOGIN', $request);

        // Tujuan sebelum login hanya dipakai bila boleh dibuka peran ini; selain itu menu pertama yang diizinkan.
        $tujuan = $request->session()->pull('url.intended');

        return redirect($tujuan && MenuAplikasi::bolehDibuka($user, $tujuan) ? $tujuan : MenuAplikasi::halamanAwal($user));
    }

    public function destroy(Request $request)
    {
        if ($user = $request->user()) {
            $this->log($user->id, $user->username, 'LOGOUT', $request);
        }
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    public function editPassword()
    {
        return view('auth.ganti-password');
    }

    public function updatePassword(Request $request)
    {
        $request->validate([
            'password_lama' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(12)->mixedCase()->numbers()],
        ], [], ['password_lama' => 'kata sandi lama', 'password' => 'kata sandi baru']);

        $request->user()->forceFill(['password' => Hash::make($request->password), 'wajib_ganti_password' => false])->save();

        return redirect(MenuAplikasi::halamanAwal($request->user()))->with('status', 'Kata sandi berhasil diganti.');
    }

    protected function log(?int $userId, string $username, string $aktivitas, Request $request): void
    {
        DB::table('login_log')->insert(['user_id' => $userId, 'username' => Str::limit($username, 250), 'aktivitas' => $aktivitas, 'ip_address' => $request->ip(), 'created_at' => now()]);
    }

    /** Soal captcha sederhana (penjumlahan/pengurangan dua angka 1-9); jawaban disimpan di sesi. */
    protected function buatCaptcha(Request $request): array
    {
        $a = rand(1, 9);
        $b = rand(1, 9);
        $operator = rand(0, 1) === 0 ? '+' : '-';

        if ($operator === '-' && $b > $a) {
            [$a, $b] = [$b, $a];
        }

        $jawaban = $operator === '+' ? $a + $b : $a - $b;
        $request->session()->put('captcha_jawaban', $jawaban);

        return ['a' => $a, 'b' => $b, 'operator' => $operator];
    }

    /** Captcha sekali pakai: jawaban dihapus dari sesi setelah diperiksa, benar atau salah. */
    protected function captchaBenar(Request $request, string $jawaban): bool
    {
        $diharapkan = $request->session()->pull('captcha_jawaban');

        return $diharapkan !== null && (int) trim($jawaban) === (int) $diharapkan;
    }
}
