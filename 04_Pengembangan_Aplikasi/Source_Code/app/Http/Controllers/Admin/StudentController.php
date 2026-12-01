<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class StudentController extends Controller
{
    private function own(User $s): User { abort_unless($s->campus_id === $this->cid() && $s->isMahasiswa(), 404); return $s; }

    public function index(Request $request)
    {
        $students = User::where('campus_id', $this->cid())->where('role', 'mahasiswa')
            ->when($request->q, fn ($q, $s) => $q->where(fn ($w) => $w->where('name', 'like', "%$s%")->orWhere('nim', 'like', "%$s%")->orWhere('email', 'like', "%$s%")))
            ->when($request->status !== null && $request->status !== '', fn ($q) => $q->where('is_active', $request->status === '1'))
            ->withCount(['registrations as reg_count' => fn ($q) => $q->where('status', '!=', 'cancelled')])
            ->orderBy('name')->paginate(12)->withQueryString();

        return view('admin.students', compact('students'));
    }

    public function store(Request $request)
    {
        $v = $request->validate([
            'name' => 'required|string|max:255', 'nim' => 'required|string|max:30', 'study_program' => 'nullable|string|max:255',
            'email' => 'required|email|unique:users,email', 'username' => 'required|alpha_dash|min:3|max:30|unique:users,username',
            'phone' => 'nullable|string|max:20', 'password' => ['required', Password::min(8)->letters()->numbers()],
        ]);
        if (User::where('campus_id', $this->cid())->where('nim', $v['nim'])->exists()) {
            return back()->withInput()->withErrors(['nim' => 'NIM sudah terdaftar pada kampus Anda.'])->with('open_modal', 'modal-add');
        }
        User::create($v + ['campus_id' => $this->cid(), 'role' => 'mahasiswa', 'is_active' => true]);

        return back()->with('success', 'Akun mahasiswa ditambahkan.');
    }

    public function update(Request $request, User $student)
    {
        $this->own($student);
        $v = $request->validate([
            'name' => 'required|string|max:255', 'nim' => 'required|string|max:30', 'study_program' => 'nullable|string|max:255',
            'email' => ['required', 'email', Rule::unique('users')->ignore($student->id)], 'phone' => 'nullable|string|max:20',
            'password' => ['nullable', Password::min(8)->letters()->numbers()],
        ]);
        if (User::where('campus_id', $this->cid())->where('nim', $v['nim'])->where('id', '!=', $student->id)->exists()) {
            return back()->withErrors(['nim' => 'NIM sudah dipakai mahasiswa lain.']);
        }
        if (empty($v['password'])) unset($v['password']);
        $student->update($v);

        return back()->with('success', 'Data mahasiswa diperbarui.');
    }

    public function toggle(User $student)
    {
        $this->own($student)->update(['is_active' => ! $student->is_active]);

        return back()->with('success', 'Akun '.$student->name.($student->is_active ? ' diaktifkan.' : ' dinonaktifkan.'));
    }
}
