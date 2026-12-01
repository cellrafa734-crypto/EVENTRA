@extends('layouts.student')
@section('title',$event->title)
@section('content')
<a href="{{ route('student.events.index') }}" class="small"><i class="bi bi-arrow-left"></i> Semua event</a>
@if($errors->has('event'))<div class="alert alert-danger mt-2"><i class="bi bi-exclamation-triangle"></i><div>{{ $errors->first('event') }}</div></div>@endif
<div class="grid g-main mt-2">
 <div><img src="{{ $event->posterUrl() }}" alt="Poster {{ $event->title }}" style="width:100%;border-radius:var(--r-xl);aspect-ratio:16/9;object-fit:cover;box-shadow:var(--sh-md)">
  <div class="flex gap-1 wrap mt-2"><span class="chip"><i class="bi {{ $event->category->icon }}"></i> {{ $event->category->name }}</span><x-badge :status="$event->status"/>@if($event->requires_approval)<span class="chip"><i class="bi bi-shield-check"></i> Perlu persetujuan</span>@endif</div>
  <h1 style="margin-top:12px">{{ $event->title }}</h1>
  <div class="card card-body mb-3"><h3>Deskripsi</h3><div style="white-space:pre-line">{{ $event->description }}</div></div>
  @if($event->status==='cancelled')<div class="alert alert-danger"><i class="bi bi-x-octagon"></i><div><b>Event dibatalkan.</b> {{ $event->cancel_reason }}</div></div>@endif
  @if($event->schedules->where('status','scheduled')->isNotEmpty())<div class="card card-body"><h4>Fasilitas yang digunakan</h4>@foreach($event->schedules->where('status','scheduled') as $s)<div class="list-item"><i class="bi bi-door-open" style="color:var(--accent);font-size:20px"></i><div><div class="t-title">{{ $s->facility->name }}</div><div class="t-sub">{{ $s->facility->location }} · kapasitas {{ $s->facility->capacity }}</div></div></div>@endforeach</div>@endif
 </div>
 <aside><div class="card card-body" style="position:sticky;top:90px"><dl class="kv">
  <dt>Tanggal</dt><dd>{{ $event->event_date->translatedFormat('l, d F Y') }}</dd><dt>Waktu</dt><dd>{{ substr($event->start_time,0,5) }} – {{ substr($event->end_time,0,5) }} WIB</dd><dt>Lokasi</dt><dd>{{ $event->location }}</dd>
  <dt>Kuota</dt><dd>{{ max(0,$event->quota-$taken) }} tersisa / {{ $event->quota }}</dd><dt>Batas daftar</dt><dd>{{ $event->registration_deadline->translatedFormat('d M Y, H:i') }}</dd></dl>
  <div class="progress mt-2"><i style="width:{{ min(100, round($taken/max(1,$event->quota)*100)) }}%"></i></div>
  <div style="margin-top:20px">
  @if($registration && $registration->status !== 'cancelled')
    <div class="alert alert-success"><i class="bi bi-check-circle"></i><div>Status pendaftaran: <b>{{ $registration->statusLabel() }}</b></div></div>
    @if($registration->isTicketValid())<a class="btn btn-primary btn-block" href="{{ route('student.registrations.ticket',$registration) }}"><i class="bi bi-ticket-perforated"></i> Lihat Tiket Digital</a>
    @else<div class="alert alert-warning mb-0"><i class="bi bi-hourglass-split"></i><div>Menunggu persetujuan Admin Kampus. Tiket tersedia setelah disetujui.</div></div>@endif
    @if($registration->status !== 'attended')<form class="mt-2" method="post" action="{{ route('student.registrations.cancel',$registration) }}">@csrf<button class="btn btn-soft-danger btn-block" data-confirm="Batalkan pendaftaran Anda pada event ini?">Batalkan pendaftaran</button></form><p class="small muted mt-1 mb-0">Pembatalan maks. 24 jam sebelum event dimulai.</p>@endif
  @elseif($event->isRegistrationOpen())
    @if($taken >= $event->quota)<button class="btn btn-block btn-lg" disabled>Kuota penuh</button>
    @else<form method="post" action="{{ route('student.events.register',$event) }}">@csrf<button class="btn btn-primary btn-block btn-lg"><i class="bi bi-pencil-square"></i> Daftar Sekarang</button></form>@endif
  @else<button class="btn btn-block btn-lg" disabled>Pendaftaran ditutup</button>@endif
  </div></div></aside>
</div>
@endsection
