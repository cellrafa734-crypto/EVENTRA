<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Campus;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rules\Password;

class RegisterController extends Controller
{
    public function campusForm() { return view('auth.register-campus'); }

    public function campusStore(Request $request)
    {
        $v = $request->validate([
            'name' => 'required|string|max:255',
            'username' => ['required', 'alpha_dash', 'min:3', 'max:30', 'unique:campuses,username', 'unique:users,username'],
            'email' => ['required', 'email:rfc', 'max:255', 'unique:campuses,email', 'unique:users,email'],
            'phone' => 'nullable|string|max:20',
            'address' => 'required|string|max:1000',
            'city' => 'required|string|max:100',
            'responsible_person' => 'required|string|max:255',
            'identity_document' => 'required|file|mimes:pdf,jpg,jpeg,png|max:2048',
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
            'agree' => 'accepted',
        ], ['agree.accepted' => 'Anda harus menyetujui pernyataan kebenaran data.']);

        $path = null;
        try {
            DB::transaction(function () use ($request, $v, &$path) {
                // Dokumen identitas disimpan di disk PRIVAT (bukan public).
                $path = $request->file('identity_document')->store('campus-documents', 'local');
                $campus = Campus::create([
                    'name' => $v['name'], 'username' => strtolower($v['username']), 'email' => strtolower($v['email']),
                    'phone' => $v['phone'] ?? null, 'address' => $v['address'], 'city' => $v['city'],
                    'responsible_person' => $v['responsible_person'], 'identity_document' => $path, 'status' => 'pending',
                ]);
                User::create([
                    'campus_id' => $campus->id, 'name' => $v['responsible_person'], 'email' => strtolower($v['email']),
                    'username' => strtolower($v['username']), 'password' => $v['password'], 'role' => 'admin_kampus', 'is_active' => false,
                ]);
                NotificationService::toSuperAdmins('campus', 'Pendaftaran kampus baru', "{$campus->name} mengajukan pendaftaran.", route('super.campuses.show', $campus));
            });
        } catch (\Throwable $e) {
            if ($path) Storage::disk('local')->delete($path);
            throw $e;
        }

        return redirect()->route('login')->with('success', 'Pendaftaran kampus berhasil dikirim. Akun dapat dipakai setelah disetujui Super Admin.');
    }

    public function studentForm()
    {
        return view('auth.register-student', ['campuses' => Campus::approved()->orderBy('name')->get()]);
    }

    public function studentStore(Request $request)
    {
        $v = $request->validate([
            'campus_id' => ['required', \Illuminate\Validation\Rule::exists('campuses', 'id')->where('status', 'approved')],
            'name' => 'required|string|max:255',
            'nim' => 'required|string|max:30',
            'study_program' => 'nullable|string|max:255',
            'username' => ['required', 'alpha_dash', 'min:3', 'max:30', 'unique:users,username'],
            'email' => ['required', 'email:rfc', 'max:255', 'unique:users,email'],
            'phone' => 'nullable|string|max:20',
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
        ], ['campus_id.required' => 'Pilih kampus Anda.', 'campus_id.exists' => 'Kampus tidak valid atau belum disetujui.']);

        if (User::where('campus_id', $v['campus_id'])->where('nim', $v['nim'])->exists()) {
            return back()->withInput()->withErrors(['nim' => 'NIM sudah terdaftar pada kampus ini.']);
        }

        $user = User::create($v + ['role' => 'mahasiswa', 'is_active' => true]);
        $user->update(['email' => strtolower($user->email), 'username' => strtolower($user->username)]);
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('student.dashboard')->with('success', 'Akun berhasil dibuat. Selamat datang di EVENTRA!');
    }
}
