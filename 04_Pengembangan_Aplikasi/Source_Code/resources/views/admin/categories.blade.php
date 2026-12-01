@extends('layouts.dashboard')
@section('title', 'Kategori Event')
@section('content')
<div class="page-head">
    <div>
        <h1>Kategori Event</h1>
        <p>Gunakan kategori global atau kelola kategori khusus kampus.</p>
    </div>
</div>

@if($errors->any())
    <div class="alert alert-danger" role="alert">
        <strong>Periksa kembali data kategori.</strong>
        <ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
    </div>
@endif

<section class="card card-body mb-3">
    <h2 class="h5">Tambah kategori kampus</h2>
    <form method="post" action="{{ route('admin.categories.store') }}">
        @csrf
        <div class="form-row">
        <div class="form-group">
            <label class="form-label" for="category-name">Nama kategori</label>
            <input class="form-control" id="category-name" name="name" value="{{ old('name') }}" maxlength="100" required>
        </div>
        <div class="form-group">
            <label class="form-label" for="category-icon">Ikon Bootstrap</label>
            <input class="form-control" id="category-icon" name="icon" value="{{ old('icon', 'bi-calendar-event') }}" maxlength="50" pattern="bi-[a-z0-9-]+" placeholder="bi-calendar-event" required>
        </div>
        </div>
        <div class="form-group">
            <label class="form-label" for="category-description">Deskripsi</label>
            <textarea class="form-control" id="category-description" name="description" rows="2" maxlength="500">{{ old('description') }}</textarea>
        </div>
        <div><button class="btn btn-primary"><i class="bi bi-plus-lg"></i> Tambah kategori</button></div>
    </form>
</section>

<section class="card mb-3">
    <div class="card-head"><div><h3>Kategori global</h3><p class="muted mb-0">Dikelola oleh Super Admin dan dapat dipakai kampus.</p></div></div>
    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>Kategori</th><th>Deskripsi</th><th>Status</th></tr></thead>
            <tbody>
                @forelse($global as $category)
                    <tr>
                        <td><i class="bi {{ $category->icon }}"></i> {{ $category->name }}</td>
                        <td>{{ $category->description ?: '—' }}</td>
                        <td><x-badge :status="$category->is_active ? 'published' : 'nonaktif'" :label="$category->is_active ? 'Aktif' : 'Nonaktif'" /></td>
                    </tr>
                @empty
                    <tr><td colspan="3"><x-empty icon="bi-tags" text="Belum ada kategori global." /></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>

<section class="card">
    <div class="card-head"><h3>Kategori kampus</h3></div>
    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>Kategori</th><th>Deskripsi</th><th>Event</th><th>Status</th><th>Aksi</th></tr></thead>
            <tbody>
                @forelse($own as $category)
                    <tr>
                        <td><i class="bi {{ $category->icon }}"></i> {{ $category->name }}<div class="t-sub">{{ $category->slug }}</div></td>
                        <td>{{ $category->description ?: '—' }}</td>
                        <td>{{ $category->events_count }}</td>
                        <td>
                            <form method="post" action="{{ route('admin.categories.update', $category) }}" class="flex gap-1 center">
                                @csrf @method('PUT')
                                <input type="hidden" name="name" value="{{ $category->name }}">
                                <input type="hidden" name="icon" value="{{ $category->icon }}">
                                <input type="hidden" name="description" value="{{ $category->description }}">
                                <label class="mb-0"><input type="checkbox" name="is_active" value="1" @checked($category->is_active)> Aktif</label>
                                <button class="btn btn-outline btn-sm">Simpan</button>
                            </form>
                        </td>
                        <td class="actions">
                            <details>
                                <summary class="btn btn-outline btn-sm">Edit</summary>
                                <form method="post" action="{{ route('admin.categories.update', $category) }}" class="mt-2">
                                    @csrf @method('PUT')
                                    <div class="form-row">
                                    <label class="form-group">Nama<input class="form-control" name="name" value="{{ $category->name }}" maxlength="100" required></label>
                                    <label class="form-group">Ikon<input class="form-control" name="icon" value="{{ $category->icon }}" maxlength="50" pattern="bi-[a-z0-9-]+" required></label>
                                    </div>
                                    <label class="form-group">Deskripsi<textarea class="form-control" name="description" maxlength="500" rows="2">{{ $category->description }}</textarea></label>
                                    <label><input type="checkbox" name="is_active" value="1" @checked($category->is_active)> Aktif</label>
                                    <button class="btn btn-primary btn-sm">Simpan perubahan</button>
                                </form>
                            </details>
                            @if($category->events_count === 0)
                                <form method="post" action="{{ route('admin.categories.destroy', $category) }}" class="d-inline">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-soft-danger btn-sm" data-confirm="Hapus kategori {{ $category->name }}?" aria-label="Hapus {{ $category->name }}"><i class="bi bi-trash"></i></button>
                                </form>
                            @else
                                <button class="btn btn-soft-danger btn-sm" disabled title="Kategori dipakai event; nonaktifkan saja." aria-label="Kategori masih dipakai event"><i class="bi bi-trash"></i></button>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5"><x-empty icon="bi-tags" text="Belum ada kategori khusus kampus." /></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
@endsection
