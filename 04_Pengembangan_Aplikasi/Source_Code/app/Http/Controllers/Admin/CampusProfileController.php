<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Campus;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CampusProfileController extends Controller
{
    public function edit() { return view('admin.campus', ['campus' => auth()->user()->campus]); }

    public function update(Request $request)
    {
        $campus = auth()->user()->campus;
        $v = $request->validate([
            'name' => 'required|string|max:255', 'phone' => 'nullable|string|max:20', 'address' => 'required|string|max:1000',
            'city' => 'required|string|max:100', 'responsible_person' => 'required|string|max:255',
        ]);
        $campus->update($v);

        return back()->with('success', 'Profil kampus diperbarui.');
    }
}
