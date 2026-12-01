<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginController extends Controller
{
    public function create() { return view('auth.login'); }
    public function createSuper() { return view('auth.login-super'); }
    public function store(Request $r) { return $this->attempt($r, false); }
    public function storeSuper(Request $r) { return $this->attempt($r, true); }

    private function attempt(Request $request, bool $superOnly)
    {
        $data = $request->validate(['login' => 'required|string|max:255', 'password' => 'required|string|max:255'], [
            'login.required' => 'Email atau username wajib diisi.', 'password.required' => 'Kata sandi wajib diisi.',
        ]);

        $key = Str::lower($data['login']).'|'.$request->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages(['login' => 'Terlalu banyak percobaan. Coba lagi dalam '.RateLimiter::availableIn($key).' detik.']);
        }

        $field = filter_var($data['login'], FILTER_VALIDATE_EMAIL) ? 'email' : 'username';
        $user = User::where($field, Str::lower($data['login']))->first();

        if (! $user || ! \Hash::check($data['password'], $user->password) || ($superOnly && ! $user->isSuperAdmin())) {
            RateLimiter::hit($key, 60);
            throw ValidationException::withMessages(['login' => $superOnly && $user && ! $user->isSuperAdmin()
                ? 'Akun ini bukan akun Super Admin.' : 'Email/username atau kata sandi tidak sesuai.']);
        }

        if (! $user->isSuperAdmin()) {
            $campus = $user->campus;
            if (! $campus || $campus->status === 'pending') {
                throw ValidationException::withMessages(['login' => 'Kampus Anda masih menunggu verifikasi Super Admin.']);
            }
            if ($campus->status === 'rejected') {
                throw ValidationException::withMessages(['login' => 'Pendaftaran kampus ditolak. Alasan: '.($campus->rejection_reason ?: '-')]);
            }
        }
        if (! $user->is_active) {
            throw ValidationException::withMessages(['login' => 'Akun Anda tidak aktif. Hubungi administrator.']);
        }

        RateLimiter::clear($key);
        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        return redirect()->intended(route($user->homeRoute()))->with('success', 'Selamat datang kembali, '.$user->name.'.');
    }

    public function destroy(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('success', 'Anda berhasil keluar dari EVENTRA.');
    }
}
