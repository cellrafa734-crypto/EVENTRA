@extends('layouts.dashboard')
@section('title','Kalender Kegiatan')
@section('content')
<div class="page-head"><div><h1>Kalender Kegiatan</h1><p>Event dan jadwal penggunaan fasilitas dalam satu kalender.</p></div><a class="btn btn-primary" href="{{ route('admin.schedules.create') }}"><i class="bi bi-plus-lg"></i> Jadwalkan Fasilitas</a></div>
<div class="card card-body">@include('partials.calendar-grid', ['route' => 'admin.calendar', 'evRoute' => 'admin.events.participants'])</div>
@endsection
