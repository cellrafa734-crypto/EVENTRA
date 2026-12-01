@extends('layouts.dashboard')
@section('title', $event ? 'Edit Event' : 'Tambah Event')
@section('content')
<div class="page-head"><div><a class="small" href="{{ route('admin.events.index') }}"><i class="bi bi-arrow-left"></i> Daftar event</a><h1 style="margin-top:6px">{{ $event ? 'Edit Event' : 'Tambah Event' }}</h1></div></div>
@if($errors->any())<div class="alert alert-danger"><i class="bi bi-exclamation-triangle"></i><div><b>Periksa kembali isian:</b><ul>@foreach($errors->all() as $m)<li>{{ $m }}</li>@endforeach</ul></div></div>@endif
<form method="post" enctype="multipart/form-data" action="{{ $event ? route('admin.events.update',$event) : route('admin.events.store') }}" novalidate>@csrf @if($event) @method('PUT') @endif
<div class="grid g-main">
 <div class="card"><div class="card-head"><h3>Informasi Event</h3></div><div class="card-body">
  <x-field name="title" label="Nama event" :value="$event?->title" required/>
  <x-field name="description" label="Deskripsi" type="textarea" :rows="6" :value="$event?->description" required/>
  <div class="form-row"><x-field name="category_id" label="Kategori" type="select" required :value="$event?->category_id" :options="['' => '— Pilih —'] + $categories->pluck('name','id')->all()"/><x-field name="location" label="Lokasi" :value="$event?->location" required hint="Atau pilih fasilitas di samping untuk dijadwalkan otomatis."/></div>
  <div class="form-row"><x-field name="event_date" label="Tanggal" type="date" :value="$event?->event_date?->format('Y-m-d')" required/><div class="form-row" style="gap:12px"><x-field name="start_time" label="Jam mulai" type="time" :value="$event ? substr($event->start_time,0,5) : null" required/><x-field name="end_time" label="Jam selesai" type="time" :value="$event ? substr($event->end_time,0,5) : null" required/></div></div>
 </div></div>
 <div class="grid" style="align-content:start">
  <div class="card"><div class="card-head"><h3>Pendaftaran</h3></div><div class="card-body">
   <x-field name="quota" label="Kuota peserta" type="number" :value="$event?->quota" required attrs='min="1"'/>
   <x-field name="registration_deadline" label="Batas pendaftaran" type="datetime-local" :value="$event?->registration_deadline?->format('Y-m-d\TH:i')" required/>
   <label class="check mb-1"><input type="checkbox" name="requires_approval" value="1" @checked(old('requires_approval', $event?->requires_approval))> Pendaftaran perlu persetujuan Admin</label>
   <label class="check"><input type="checkbox" name="is_featured" value="1" @checked(old('is_featured', $event?->is_featured))> Tampilkan sebagai event unggulan</label></div></div>
  <div class="card"><div class="card-head"><h3>Poster</h3></div><div class="card-body">
   <img id="pv" class="preview" src="{{ $event?->posterUrl() }}" alt="Pratinjau poster" style="{{ $event?->poster ? '' : 'display:none' }}">
   <input class="form-control mt-1 @error('poster') is-invalid @enderror" type="file" name="poster" accept=".jpg,.jpeg,.png,.webp" data-preview="#pv"><div class="hint">JPG/PNG/WEBP, maks. 2 MB.</div>@error('poster')<div class="invalid-msg">{{ $message }}</div>@enderror</div></div>
  <div class="card"><div class="card-head"><h3>Fasilitas</h3></div><div class="card-body">
   <x-field name="facility_id" label="Hubungkan dengan fasilitas" type="select" :value="$currentSchedule?->facility_id" :options="['' => '— Tanpa fasilitas —'] + $facilities->mapWithKeys(fn($f)=>[$f->id => $f->name.' (kap. '.$f->capacity.')'])->all()" hint="Sistem otomatis memeriksa benturan jadwal dan kapasitas."/></div></div>
 </div>
</div>
<div class="flex gap-1 mt-3" style="margin-top:20px"><button class="btn btn-primary btn-lg"><i class="bi bi-check2"></i> {{ $event ? 'Simpan Perubahan' : 'Simpan sebagai Draft' }}</button><a class="btn btn-outline btn-lg" href="{{ route('admin.events.index') }}">Batal</a></div>
</form>
@endsection
