<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Campus;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class AdminController extends Controller
{
    public function index(Request $request)
    {
        $adminQuery = User::where('role', 'admin_kampus');
        $totalAdmins = (clone $adminQuery)->count();
        $activeAdmins = (clone $adminQuery)->where('is_active', true)->count();

        $status = in_array($request->query('status'), ['active', 'inactive'], true)
            ? $request->query('status')
            : '';
        $campusId = $request->query('campus_id');

        $admins = (clone $adminQuery)->with('campus')
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($w) => $w
                ->where('name', 'like', '%'.$request->query('q').'%')
                ->orWhere('email', 'like', '%'.$request->query('q').'%')
                ->orWhere('username', 'like', '%'.$request->query('q').'%')))
            ->when($status === 'active', fn ($q) => $q->where('is_active', true))
            ->when($status === 'inactive', fn ($q) => $q->where('is_active', false))
            ->when($request->filled('campus_id'), fn ($q) => $q->where('campus_id', $campusId))
            ->latest()->paginate(10)->withQueryString();

        return view('super.admins', [
            'admins' => $admins,
            'campuses' => Campus::withCount('admins')->orderBy('name')->get(),
            'totalAdmins' => $totalAdmins,
            'activeAdmins' => $activeAdmins,
            'inactiveAdmins' => $totalAdmins - $activeAdmins,
            'campusesWithoutAdmins' => Campus::whereDoesntHave('admins')->count(),
            'selectedStatus' => $status,
        ]);
    }

    public function store(Request $request)
    {
        $v = $request->validate([
            'campus_id' => 'required|exists:campuses,id', 'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email', 'username' => 'required|alpha_dash|min:3|max:30|unique:users,username',
            'phone' => 'nullable|string|max:20', 'password' => ['required', Password::min(8)->letters()->numbers()],
        ]);
        $campus = Campus::findOrFail($v['campus_id']);
        User::create($v + ['role' => 'admin_kampus', 'is_active' => $campus->isApproved()]);

        return back()->with('success', 'Akun Admin Kampus dibuat'.($campus->isApproved() ? '.' : ' (aktif setelah kampus disetujui).'));
    }

    public function update(Request $request, User $admin)
    {
        abort_unless($admin->isAdminKampus(), 404);
        $v = $request->validate(['name' => 'required|string|max:255', 'email' => ['required', 'email', Rule::unique('users')->ignore($admin->id)], 'phone' => 'nullable|string|max:20']);
        $admin->update($v);

        return back()->with('success', 'Data Admin Kampus diperbarui.');
    }

    public function toggle(User $admin)
    {
        abort_unless($admin->isAdminKampus(), 404);
        if (! $admin->is_active && ! optional($admin->campus)->isApproved()) {
            return back()->with('error', 'Akun belum dapat diaktifkan karena kampusnya belum disetujui.');
        }
        $admin->update(['is_active' => ! $admin->is_active]);

        return back()->with('success', 'Akun '.$admin->name.($admin->is_active ? ' diaktifkan.' : ' dinonaktifkan.'));
    }

    public function resetPassword(User $admin)
    {
        abort_unless($admin->isAdminKampus(), 404);
        $new = 'Evt'.Str::random(6).random_int(10, 99);
        $admin->update(['password' => $new]);

        return back()
            ->with('success', 'Kata sandi sementara berhasil dibuat.')
            ->with('temporary_password', $new)
            ->with('temporary_password_admin', $admin->name);
    }
}
