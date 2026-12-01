@extends('layouts.student')
@section('title','Dashboard Mahasiswa')
@section('content')
@php $hour = now()->hour; $greet = $hour < 11 ? 'Selamat pagi' : ($hour < 15 ? 'Selamat siang' : ($hour < 18 ? 'Selamat sore' : 'Selamat malam')); @endphp
<div class="card card-body mb-3" style="background:radial-gradient(420px 200px at 100% 0,rgba(37,217,232,.2),transparent),linear-gradient(135deg,#2B1F6B,var(--deep-purple));color:var(--text);border:1px solid var(--border)">
  <div class="flex between center wrap gap-2"><div><h2 style="color:var(--text);margin-bottom:4px">{{ $greet }}, {{ \Illuminate\Support\Str::words(auth()->user()->name,1,'') }}!</h2><p style="opacity:.9;margin:0">{{ auth()->user()->campus->name }} · Temukan event menarik dan amankan tempatmu.</p></div>
  <a class="btn btn-accent btn-lg" href="{{ route('student.events.index') }}"><i class="bi bi-search"></i> Cari Event</a></div></div>
<div class="grid g4 mb-3">
 @foreach([['bi-ticket-perforated','Terdaftar',($counts['registered'] ?? 0),''],['bi-check2-circle','Disetujui',($counts['approved'] ?? 0),'ico-green'],['bi-person-check','Dihadiri',($counts['attended'] ?? 0),'ico-sky'],['bi-x-circle','Dibatalkan',($counts['cancelled'] ?? 0),'ico-coral']] as [$i,$l,$v,$c])<div class="card stat"><span class="ico {{ $c }}"><i class="bi {{ $i }}"></i></span><div><div class="val">{{ $v }}</div><div class="lbl">{{ $l }}</div></div></div>@endforeach</div>

@if($tickets->isNotEmpty())<h3>Tiket Digital Saya</h3><div class="grid g3 mb-3">@foreach($tickets as $t)
 <a class="card card-body card-hover" style="text-decoration:none;color:inherit" href="{{ route('student.registrations.ticket',$t) }}"><div class="flex between center mb-1"><span class="chip"><i class="bi bi-ticket-perforated"></i> {{ $t->ticket_code }}</span><x-badge :status="$t->status" :label="$t->statusLabel()"/></div><div class="t-title">{{ $t->event->title }}</div><div class="t-sub">{{ $t->event->event_date->translatedFormat('d M Y') }} · {{ substr($t->event->start_time,0,5) }}</div></a>@endforeach</div>@endif

<div class="flex between center mb-2"><h3 class="mb-0">Rekomendasi untuk Kamu</h3><a href="{{ route('student.events.index') }}">Lihat semua</a></div>
@if($recommended->isEmpty())<div class="card mb-3"><x-empty icon="bi-stars" text="Belum ada rekomendasi saat ini."/></div>@endif
<div class="grid g3 mb-3">@foreach($recommended as $e)<x-event-card :event="$e" :href="route('student.events.show',$e)"/>@endforeach</div>

<div class="grid g-main mb-3">
 <div class="card"><div class="card-head"><h3>Event Akan Datang</h3><a class="btn btn-ghost btn-sm" href="{{ route('student.calendar') }}"><i class="bi bi-calendar3"></i> Kalender</a></div><div class="card-body">
  @forelse($upcoming as $e)<a class="list-item" href="{{ route('student.events.show',$e) }}" style="color:inherit;text-decoration:none"><div style="text-align:center;min-width:52px;background:var(--primary-soft);border-radius:12px;padding:6px"><b style="font:800 18px var(--font-h);color:var(--primary);display:block">{{ $e->event_date->format('d') }}</b><small class="muted">{{ $e->event_date->translatedFormat('M') }}</small></div><div style="flex:1"><div class="t-title">{{ $e->title }}</div><div class="t-sub">{{ $e->category->name }} · {{ substr($e->start_time,0,5) }} · {{ $e->location }}</div></div><i class="bi bi-chevron-right muted"></i></a>
  @empty<x-empty icon="bi-calendar-x" text="Tidak ada event akan datang."/>@endforelse</div></div>
 <div class="card"><div class="card-head"><h3>Kategori</h3></div><div class="card-body flex gap-1 wrap">@foreach($categories as $c)<a class="chip" href="{{ route('student.events.index',['category'=>$c->id]) }}"><i class="bi {{ $c->icon }}"></i> {{ $c->name }} ({{ $c->events_count }})</a>@endforeach</div></div>
</div>

<div class="grid g-main"><div class="card"><div class="card-head"><h3>Riwayat Pendaftaran</h3><a class="btn btn-ghost btn-sm" href="{{ route('student.registrations.index') }}">Semua</a></div>
 <div class="table-wrap"><table class="table"><tbody>@forelse($registrations as $r)<tr><td><div class="t-title">{{ $r->event->title }}</div><div class="t-sub">{{ $r->event->event_date->translatedFormat('d M Y') }}</div></td><td><x-badge :status="$r->status" :label="$r->statusLabel()"/></td><td class="actions">@if($r->isTicketValid())<a class="btn btn-soft btn-sm" href="{{ route('student.registrations.ticket',$r) }}">Tiket</a>@endif</td></tr>@empty<tr><td><x-empty icon="bi-ticket" text="Belum ada pendaftaran."/></td></tr>@endforelse</tbody></table></div></div>
 <div class="card"><div class="card-head"><h3>Event Terbaru</h3></div><div class="card-body">@forelse($latest as $e)<a class="list-item" href="{{ route('student.events.show',$e) }}" style="color:inherit;text-decoration:none"><img src="{{ $e->posterUrl() }}" alt="" style="width:56px;height:40px;object-fit:cover;border-radius:8px"><div><div class="t-title" style="font-size:14px">{{ $e->title }}</div><div class="t-sub">{{ $e->event_date->translatedFormat('d M Y') }}</div></div></a>@empty<x-empty text="Belum ada."/>@endforelse</div></div></div>
@endsection
