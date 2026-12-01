@extends('layouts.public')
@section('title',$event->title)
@section('content')
<div class="container" style="padding:28px 16px 48px">
  <a href="{{ route('events.index') }}" class="small"><i class="bi bi-arrow-left"></i> Semua event</a>
  <div class="grid g-main mt-2">
    <div>
      <img src="{{ $event->posterUrl() }}" alt="Poster {{ $event->title }}" style="width:100%;border-radius:var(--r-xl);aspect-ratio:16/9;object-fit:cover;box-shadow:var(--sh-md)">
      <div class="flex gap-1 wrap mt-2"><span class="chip"><i class="bi {{ $event->category->icon }}"></i> {{ $event->category->name }}</span><x-badge :status="$event->status"/></div>
      <h1 style="margin-top:12px">{{ $event->title }}</h1>
      <div class="card card-body mb-3"><h3>Deskripsi</h3><div style="white-space:pre-line">{{ $event->description }}</div></div>
      @if($event->status === 'cancelled')<div class="alert alert-danger">Event dibatalkan: {{ $event->cancel_reason }}</div>@endif
    </div>
    <aside><div class="card card-body" style="position:sticky;top:90px">
      <dl class="kv">
        <dt>Kampus</dt><dd>{{ $event->campus->name }}</dd>
        <dt>Tanggal</dt><dd>{{ $event->event_date->translatedFormat('l, d F Y') }}</dd>
        <dt>Waktu</dt><dd>{{ substr($event->start_time,0,5) }} – {{ substr($event->end_time,0,5) }} WIB</dd>
        <dt>Lokasi</dt><dd>{{ $event->location }}</dd>
        <dt>Kuota</dt><dd>{{ $event->seatsLeft() }} tersisa dari {{ $event->quota }}</dd>
        <dt>Batas daftar</dt><dd>{{ $event->registration_deadline->translatedFormat('d M Y, H:i') }}</dd>
      </dl>
      <div class="progress mt-2"><i style="width:{{ min(100, round($event->seatsTaken() / max(1,$event->quota) * 100)) }}%"></i></div>
      <div class="mt-3">
      @auth
        @if(auth()->user()->isMahasiswa() && auth()->user()->campus_id === $event->campus_id)
          <a class="btn btn-primary btn-block btn-lg" href="{{ route('student.events.show', $event) }}"><i class="bi bi-ticket-perforated"></i> Daftar / Lihat Status</a>
        @elseif(auth()->user()->isMahasiswa())<div class="alert alert-info mb-0">Event ini milik kampus lain. Pendaftaran hanya untuk mahasiswa {{ $event->campus->name }}.</div>
        @else<div class="alert alert-info mb-0">Pendaftaran event hanya tersedia untuk akun Mahasiswa.</div>@endif
      @else
        <a class="btn btn-primary btn-block btn-lg" href="{{ route('login') }}">Login untuk mendaftar</a>
        <p class="small muted text-center mt-2 mb-0">Belum punya akun? <a href="{{ route('register.student') }}">Daftar mahasiswa</a></p>
      @endauth
      </div>
    </div></aside>
  </div>
  @if($related->isNotEmpty())<h3 class="mt-3" style="margin-top:40px">Event serupa</h3><div class="grid g3">@foreach($related as $e)<x-event-card :event="$e"/>@endforeach</div>@endif
</div>
@endsection
