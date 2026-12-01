@extends('layouts.dashboard')
@section('title', $facility ? 'Edit Fasilitas' : 'Tambah Fasilitas')
@section('content')
<div class="page-head"><div><a class="small" href="{{ route('admin.facilities.index') }}"><i class="bi bi-arrow-left"></i> Daftar fasilitas</a><h1 style="margin-top:6px">{{ $facility ? 'Edit Fasilitas' : 'Tambah Fasilitas' }}</h1></div></div>
<form method="post" enctype="multipart/form-data" action="{{ $facility ? route('admin.facilities.update',$facility) : route('admin.facilities.store') }}" novalidate>@csrf @if($facility) @method('PUT') @endif
<div class="grid g-main"><div class="card"><div class="card-body">
<x-field name="name" label="Nama fasilitas" :value="$facility?->name" required/>
<div class="form-row"><x-field name="type" label="Jenis" type="select" required :value="$facility?->type" :options="\App\Models\Facility::TYPES"/><x-field name="capacity" label="Kapasitas (orang)" type="number" :value="$facility?->capacity" required attrs='min="1"'/></div>
<x-field name="location" label="Lokasi" :value="$facility?->location" required placeholder="Gedung / lantai"/>
<x-field name="description" label="Deskripsi" type="textarea" :rows="4" :value="$facility?->description"/>
<x-field name="status" label="Status ketersediaan" type="select" required :value="$facility?->status ?? 'available'" :options="\App\Models\Facility::STATUSES"/></div></div>
<div class="card" style="align-self:start"><div class="card-head"><h3>Foto</h3></div><div class="card-body"><img id="pv" class="preview" src="{{ $facility?->photoUrl() }}" alt="Foto" style="{{ $facility?->photo ? '' : 'display:none' }}"><input class="form-control mt-1 @error('photo') is-invalid @enderror" type="file" name="photo" accept=".jpg,.jpeg,.png,.webp" data-preview="#pv"><div class="hint">JPG/PNG/WEBP, maks. 2 MB.</div>@error('photo')<div class="invalid-msg">{{ $message }}</div>@enderror</div></div></div>
<div class="flex gap-1" style="margin-top:20px"><button class="btn btn-primary btn-lg"><i class="bi bi-check2"></i> Simpan</button><a class="btn btn-outline btn-lg" href="{{ route('admin.facilities.index') }}">Batal</a></div></form>
@endsection
