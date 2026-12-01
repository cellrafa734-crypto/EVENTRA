<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class ProfileController extends Controller
{
    public function edit() { return view('profile.edit', ['user' => auth()->user()->load('campus')]); }

    public function update(Request $request)
    {
        $u = $request->user();
        $v = $request->validate([
            'name' => 'required|string|max:255',
            'email' => ['required', 'email', Rule::unique('users')->ignore($u->id), Rule::unique('campuses', 'email')->where(fn ($q) => $q->where('id', '!=', $u->campus_id ?? 0))],
            'phone' => 'nullable|string|max:20',
            'study_program' => 'nullable|string|max:255',
        ]);
        if (! $u->isMahasiswa()) unset($v['study_program']);
        $u->update($v);

        return back()->with('success', 'Profil berhasil diperbarui.');
    }

    public function password(Request $request)
    {
        $v = $request->validate(['current_password' => 'required|current_password', 'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()]],
            ['current_password.current_password' => 'Kata sandi saat ini tidak sesuai.']);
        $request->user()->update(['password' => $v['password']]);

        return back()->with('success', 'Kata sandi berhasil diubah.');
    }
}
