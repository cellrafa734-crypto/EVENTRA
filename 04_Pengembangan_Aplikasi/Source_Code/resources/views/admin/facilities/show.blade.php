@extends('layouts.dashboard')
@section('title',$facility->name)
@section('content')
<div class="page-head"><div><a class="small" href="{{ route('admin.facilities.index') }}"><i class="bi bi-arrow-left"></i> Daftar fasilitas</a><h1 style="margin-top:6px">{{ $facility->name }}</h1><p>{{ $facility->typeLabel() }} · {{ $facility->location }} · kapasitas {{ $facility->capacity }} · <x-badge :status="$facility->status"/></p></div>
<a class="btn btn-primary" href="{{ route('admin.schedules.create',['facility_id'=>$facility->id,'use_date'=>$date]) }}"><i class="bi bi-plus-lg"></i> Jadwalkan</a></div>
<div class="grid g-main"><div class="card"><div class="card-head"><h3>Ketersediaan pada tanggal</h3><form method="get"><input class="form-control" type="date" name="date" value="{{ $date }}" onchange="this.form.submit()"></form></div><div class="card-body">
@php $ds = \Carbon\Carbon::parse($date); @endphp<p class="muted">{{ $ds->translatedFormat('l, d F Y') }}</p>
@forelse($daySchedules as $s)<div class="slot"><i class="bi bi-clock"></i><b>{{ substr($s->start_time,0,5) }}–{{ substr($s->end_time,0,5) }}</b> {{ $s->title }} @if($s->event)<span class="chip">{{ $s->event->title }}</span>@endif</div>
@empty<div class="alert alert-success mb-0"><i class="bi bi-check-circle"></i> Fasilitas kosong sepanjang hari pada tanggal ini.</div>@endforelse</div></div>
<div class="card"><div class="card-head"><h3>Jadwal Berikutnya</h3></div><div class="card-body">@forelse($upcoming as $s)<div class="list-item"><div><div class="t-title">{{ $s->title }}</div><div class="t-sub">{{ $s->use_date->translatedFormat('d M Y') }} · {{ substr($s->start_time,0,5) }}–{{ substr($s->end_time,0,5) }}</div></div></div>@empty<x-empty icon="bi-calendar" text="Tidak ada jadwal berikutnya."/>@endforelse</div></div></div>
@endsection
