@extends('layouts.student')
@section('title','Event')
@section('content')
<div class="page-head"><div><h1>Event Kampus</h1><p>Event dari {{ auth()->user()->campus->name }}.</p></div></div>
<form class="card card-body filter-bar mb-3" method="get"><div class="form-group" style="flex:2"><label class="form-label">Cari</label><div class="input-icon"><i class="bi bi-search"></i><input class="form-control" name="q" value="{{ request('q') }}" placeholder="Judul atau lokasi"></div></div>
<div class="form-group"><label class="form-label">Kategori</label><select class="form-select" name="category"><option value="">Semua</option>@foreach($categories as $c)<option value="{{ $c->id }}" @selected(request('category')==$c->id)>{{ $c->name }}</option>@endforeach</select></div>
<div class="form-group"><label class="form-label">Tanggal</label><input class="form-control" type="date" name="date" value="{{ request('date') }}"></div>
<label class="check" style="padding-bottom:10px"><input type="checkbox" name="show_past" value="1" @checked(request('show_past'))> Termasuk yang sudah selesai</label>
<button class="btn btn-primary">Filter</button><a class="btn btn-outline" href="{{ route('student.events.index') }}">Reset</a></form>
@if($events->isEmpty())<div class="card"><x-empty icon="bi-search" text="Tidak ada event yang cocok."/></div>@endif
<div class="grid g3">@foreach($events as $e)<x-event-card :event="$e" :href="route('student.events.show',$e)"/>@endforeach</div>{{ $events->links() }}
@endsection
