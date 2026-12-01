@extends('layouts.public')
@section('title','Daftar Event')
@section('content')
<div class="page-banner"><div class="container"><h1>Event Kampus</h1><p>Cari seminar, workshop, kompetisi, festival, dan pameran dari kampus-kampus di EVENTRA.</p></div></div>
<div class="container events-listing" style="padding:28px 16px 48px">
  <form class="card card-body filter-bar mb-3" method="get">
    <div class="form-group" style="flex:2"><label class="form-label">Cari</label><div class="input-icon"><i class="bi bi-search"></i><input class="form-control" name="q" value="{{ request('q') }}" placeholder="Judul atau lokasi"></div></div>
    <div class="form-group"><label class="form-label">Kategori</label><select class="form-select" name="category"><option value="">Semua</option>@foreach($categories as $c)<option value="{{ $c->slug }}" @selected(request('category')==$c->slug)>{{ $c->name }}</option>@endforeach</select></div>
    <div class="form-group"><label class="form-label">Kampus</label><select class="form-select" name="campus"><option value="">Semua</option>@foreach($campuses as $c)<option value="{{ $c->id }}" @selected(request('campus')==$c->id)>{{ $c->name }}</option>@endforeach</select></div>
    <div class="form-group"><label class="form-label">Tanggal</label><input class="form-control" type="date" name="date" value="{{ request('date') }}"></div>
    <div class="flex gap-1"><button class="btn btn-primary"><i class="bi bi-funnel"></i> Filter</button><a class="btn btn-outline" href="{{ route('events.index') }}">Reset</a></div>
  </form>
  @if($events->isEmpty())<div class="card"><x-empty icon="bi-search" text="Tidak ada event yang cocok dengan pencarian Anda."/></div>@endif
  <div class="grid g3">@foreach($events as $e)<x-event-card :event="$e"/>@endforeach</div>
  {{ $events->links() }}
</div>
@endsection
