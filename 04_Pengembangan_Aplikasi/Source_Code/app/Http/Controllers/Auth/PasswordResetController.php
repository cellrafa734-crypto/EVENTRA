<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

/** Lupa kata sandi bertoken. Tautan dikirim lewat email; dengan MAIL_MAILER=log tautan dicatat di storage/logs/laravel.log. */
class PasswordResetController extends Controller
{
    public function request() { return view('auth.forgot'); }

    public function email(Request $request)
    {
        $request->validate(['email' => 'required|email']);
        $user = User::where('email', strtolower($request->email))->first();

        if ($user) {
            $token = Str::random(64);
            DB::table('password_reset_tokens')->updateOrInsert(['email' => $user->email], ['token' => Hash::make($token), 'created_at' => now()]);
            $url = route('password.reset', ['token' => $token, 'email' => $user->email]);
            try {
                \Mail::raw("Halo {$user->name},\n\nGunakan tautan berikut untuk mengatur ulang kata sandi EVENTRA (berlaku 60 menit):\n{$url}\n\nAbaikan email ini bila Anda tidak memintanya.", fn ($m) => $m->to($user->email)->subject('Atur Ulang Kata Sandi EVENTRA'));
            } catch (\Throwable $e) { Log::warning('Gagal kirim email reset: '.$e->getMessage()); }
        }

        // Respons sama agar email terdaftar tidak dapat ditebak.
        return back()->with('success', 'Jika email terdaftar, tautan pengaturan ulang kata sandi telah dikirim.');
    }

    public function form(Request $request, string $token) { return view('auth.reset', ['token' => $token, 'email' => $request->query('email')]); }

    public function update(Request $request)
    {
        $v = $request->validate(['token' => 'required', 'email' => 'required|email', 'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()]]);
        $row = DB::table('password_reset_tokens')->where('email', strtolower($v['email']))->first();

        if (! $row || ! Hash::check($v['token'], $row->token) || now()->parse($row->created_at)->addMinutes(60)->isPast()) {
            return back()->withErrors(['email' => 'Tautan tidak valid atau sudah kedaluwarsa.']);
        }
        User::where('email', strtolower($v['email']))->update(['password' => Hash::make($v['password'])]);
        DB::table('password_reset_tokens')->where('email', strtolower($v['email']))->delete();

        return redirect()->route('login')->with('success', 'Kata sandi berhasil diubah. Silakan login.');
    }
}
