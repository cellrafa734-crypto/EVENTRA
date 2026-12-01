<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\EventCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CategoryController extends Controller
{
    private function own(EventCategory $c): EventCategory { abort_unless($c->campus_id === $this->cid(), 404); return $c; }

    public function index()
    {
        return view('admin.categories', [
            'global' => EventCategory::whereNull('campus_id')->where('is_active', true)->orderBy('name')->get(),
            'own' => EventCategory::where('campus_id', $this->cid())->withCount('events')->orderBy('name')->get(),
        ]);
    }

    private function slug(string $name, ?int $ignore = null): string
    {
        $slug = Str::slug($name);
        if (EventCategory::where('campus_id', $this->cid())->where('slug', $slug)->when($ignore, fn ($q) => $q->where('id', '!=', $ignore))->exists()
            || EventCategory::whereNull('campus_id')->where('slug', $slug)->exists()) {
            throw ValidationException::withMessages(['name' => 'Nama kategori sudah ada (termasuk kategori global).']);
        }
        return $slug;
    }

    public function store(Request $request)
    {
        $v = $request->validate(['name' => 'required|string|max:100', 'icon' => 'required|regex:/^bi-[a-z0-9-]+$/', 'description' => 'nullable|string|max:500']);
        EventCategory::create($v + ['campus_id' => $this->cid(), 'slug' => $this->slug($v['name']), 'is_active' => true]);

        return back()->with('success', 'Kategori kampus ditambahkan.');
    }

    public function update(Request $request, EventCategory $category)
    {
        $this->own($category);
        $v = $request->validate(['name' => 'required|string|max:100', 'icon' => 'required|regex:/^bi-[a-z0-9-]+$/', 'description' => 'nullable|string|max:500']);
        $category->update($v + ['slug' => $this->slug($v['name'], $category->id), 'is_active' => $request->boolean('is_active')]);

        return back()->with('success', 'Kategori diperbarui.');
    }

    public function destroy(EventCategory $category)
    {
        $this->own($category);
        if ($category->events()->exists()) return back()->with('error', 'Kategori dipakai event; nonaktifkan saja.');
        $category->delete();

        return back()->with('success', 'Kategori dihapus.');
    }
}
