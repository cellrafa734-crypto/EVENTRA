@extends('layouts.dashboard')
@section('title','Fasilitas')
@section('content')
<div class="page-head"><div><h1>Manajemen Fasilitas</h1><p>Data fasilitas pendukung event kampus.</p></div><a class="btn btn-primary" href="{{ route('admin.facilities.create') }}"><i class="bi bi-plus-lg"></i> Tambah Fasilitas</a></div>
<form class="card card-body filter-bar mb-3" method="get"><div class="form-group" style="flex:2"><div class="input-icon"><i class="bi bi-search"></i><input class="form-control" name="q" value="{{ request('q') }}" placeholder="Cari nama fasilitas"></div></div>
<div class="form-group"><select class="form-select" name="type"><option value="">Semua jenis</option>@foreach(\App\Models\Facility::TYPES as $k=>$l)<option value="{{ $k }}" @selected(request('type')==$k)>{{ $l }}</option>@endforeach</select></div>
<div class="form-group"><select class="form-select" name="status"><option value="">Semua status</option>@foreach(\App\Models\Facility::STATUSES as $k=>$l)<option value="{{ $k }}" @selected(request('status')==$k)>{{ $l }}</option>@endforeach</select></div><button class="btn btn-primary">Filter</button></form>
@if($facilities->isEmpty())<div class="card"><x-empty icon="bi-building" text="Belum ada fasilitas."/></div>@endif
<div class="grid g3">@foreach($facilities as $f)
<article class="card fac-card" style="overflow:hidden"><img src="{{ $f->photoUrl() }}" alt="{{ $f->name }}" loading="lazy"><div class="card-body">
<div class="flex between center mb-1"><span class="chip">{{ $f->typeLabel() }}</span><x-badge :status="$f->status"/></div><h4 class="mb-0">{{ $f->name }}</h4>
<div class="muted small mt-1"><div><i class="bi bi-geo-alt"></i> {{ $f->location }}</div><div><i class="bi bi-people"></i> Kapasitas {{ $f->capacity }} · {{ $f->upcoming }} jadwal mendatang</div></div></div>
<div class="card-foot flex gap-1"><a class="btn btn-soft btn-sm" href="{{ route('admin.facilities.show',$f) }}"><i class="bi bi-calendar-week"></i> Ketersediaan</a><a class="btn btn-outline btn-sm" href="{{ route('admin.facilities.edit',$f) }}"><i class="bi bi-pencil"></i></a>
<form method="post" action="{{ route('admin.facilities.destroy',$f) }}" style="margin-left:auto">@csrf @method('DELETE')<button class="btn btn-ghost btn-sm" data-confirm="Hapus fasilitas {{ $f->name }}?"><i class="bi bi-trash"></i></button></form></div></article>@endforeach</div>
{{ $facilities->links() }}
@endsection
