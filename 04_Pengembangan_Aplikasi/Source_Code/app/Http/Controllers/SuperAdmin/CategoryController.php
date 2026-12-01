<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\EventCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CategoryController extends Controller
{
    public function index()
    {
        return view('super.categories', ['categories' => EventCategory::whereNull('campus_id')->withCount('events')->orderBy('name')->get()]);
    }

    private function rules(?int $ignore = null): array
    {
        return ['name' => 'required|string|max:100', 'icon' => 'required|string|max:50|regex:/^bi-[a-z0-9-]+$/', 'description' => 'nullable|string|max:500'];
    }

    private function slug(string $name, ?int $ignore = null): string
    {
        $slug = Str::slug($name);
        if (EventCategory::whereNull('campus_id')->where('slug', $slug)->when($ignore, fn ($q) => $q->where('id', '!=', $ignore))->exists()) {
            throw ValidationException::withMessages(['name' => 'Kategori global dengan nama tersebut sudah ada.']);
        }
        return $slug;
    }

    public function store(Request $request)
    {
        $v = $request->validate($this->rules());
        EventCategory::create($v + ['slug' => $this->slug($v['name']), 'campus_id' => null, 'is_active' => true]);

        return back()->with('success', 'Kategori global ditambahkan.');
    }

    public function update(Request $request, EventCategory $category)
    {
        abort_unless($category->isGlobal(), 404);
        $v = $request->validate($this->rules());
        $category->update($v + ['slug' => $this->slug($v['name'], $category->id), 'is_active' => $request->boolean('is_active')]);

        return back()->with('success', 'Kategori diperbarui.');
    }

    public function destroy(EventCategory $category)
    {
        abort_unless($category->isGlobal(), 404);
        if ($category->events()->exists()) {
            return back()->with('error', 'Kategori sedang dipakai event. Nonaktifkan saja agar tidak muncul di pilihan baru.');
        }
        $category->delete();

        return back()->with('success', 'Kategori dihapus.');
    }
}
