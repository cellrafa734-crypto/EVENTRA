@extends('layouts.student')
@section('title','Kalender Event')
@section('content')
<div class="page-head"><div><h1>Kalender Event</h1><p>Event kampus Anda. Hijau = event yang Anda ikuti.</p></div></div>
<div class="card card-body">@include('partials.calendar-grid', ['route' => 'student.calendar', 'evRoute' => 'student.events.show'])</div>
@endsection
