@extends('layouts.dashboard')
@section('title','Dashboard Admin Kampus')
@section('content')
<div class="page-head"><div><h1>Halo, {{ auth()->user()->name }}</h1><p>Ringkasan kegiatan dan fasilitas {{ auth()->user()->campus->name }}.</p></div><div class="flex gap-1 wrap"><a class="btn btn-primary" href="{{ route('admin.events.create') }}"><i class="bi bi-plus-lg"></i> Buat Event</a><a class="btn btn-outline" href="{{ route('admin.schedules.create') }}"><i class="bi bi-clock-history"></i> Jadwalkan Fasilitas</a></div></div>
<div class="grid g4 mb-3">
  <div class="card stat"><span class="ico"><i class="bi bi-calendar-event"></i></span><div><div class="val">{{ $stats['events'] }}</div><div class="lbl">Event ({{ $stats['published'] }} published)</div></div></div>
  <div class="card stat"><span class="ico ico-green"><i class="bi bi-people"></i></span><div><div class="val">{{ $stats['participants'] }}</div><div class="lbl">Peserta aktif</div></div></div>
  <div class="card stat"><span class="ico ico-coral"><i class="bi bi-building"></i></span><div><div class="val">{{ $stats['facilities'] }}</div><div class="lbl">Fasilitas</div></div></div>
  <div class="card stat"><span class="ico ico-amber"><i class="bi bi-hourglass-split"></i></span><div><div class="val">{{ $stats['pending'] }}</div><div class="lbl">Menunggu persetujuan</div></div></div>
</div>
@if($ongoing->isNotEmpty())<div class="alert alert-info"><i class="bi bi-broadcast"></i><div><b>Sedang berlangsung:</b> @foreach($ongoing as $e)<a href="{{ route('admin.events.participants',$e) }}">{{ $e->title }}</a>{{ ! $loop->last ? ', ' : '' }}@endforeach</div></div>@endif
<div class="grid g-main mb-3">
  <div class="card"><div class="card-head"><h3>Grafik Pendaftaran (14 hari)</h3></div><div class="card-body"><div class="chart-box"><canvas id="reg"></canvas></div></div></div>
  <div class="card"><div class="card-head"><h3>Kalender 30 Hari</h3><a class="btn btn-ghost btn-sm" href="{{ route('admin.calendar') }}">Buka</a></div><div class="card-body">
    @forelse($calendarSoon as $e)<div class="list-item"><div style="text-align:center;min-width:44px;background:var(--primary-soft);border-radius:10px;padding:4px"><b style="display:block;color:var(--primary)">{{ $e->event_date->format('d') }}</b><small class="muted">{{ $e->event_date->translatedFormat('M') }}</small></div><div><div class="t-title" style="font-size:14px">{{ $e->title }}</div><div class="t-sub">{{ substr($e->start_time,0,5) }} · {{ $e->location }}</div></div></div>
    @empty<x-empty icon="bi-calendar" text="Tidak ada event 30 hari ke depan."/>@endforelse</div></div>
</div>
<div class="grid g2 mb-3">
  <div class="card"><div class="card-head"><h3>Event Mendatang</h3><a class="btn btn-ghost btn-sm" href="{{ route('admin.events.index') }}">Semua</a></div><div class="card-body">
    @forelse($upcoming as $e)<div class="list-item"><div style="flex:1"><div class="t-title">{{ $e->title }}</div><div class="t-sub">{{ $e->event_date->translatedFormat('d M Y') }} · {{ $e->category->name }}</div><div class="progress mt-1" style="margin-top:6px"><i style="width:{{ min(100, round($e->taken/max(1,$e->quota)*100)) }}%"></i></div></div><div class="text-end"><b>{{ $e->taken }}/{{ $e->quota }}</b><div><a href="{{ route('admin.events.participants',$e) }}" class="small">Peserta</a></div></div></div>
    @empty<x-empty icon="bi-calendar-x" text="Belum ada event published."/>@endforelse</div></div>
  <div class="card"><div class="card-head"><h3>Jadwal Penggunaan Fasilitas</h3><a class="btn btn-ghost btn-sm" href="{{ route('admin.schedules.index') }}">Semua</a></div><div class="card-body">
    @forelse($schedules as $s)<div class="list-item"><span class="ico stat" style="padding:0"><i class="bi bi-door-open" style="color:var(--accent);font-size:20px"></i></span><div style="flex:1"><div class="t-title">{{ $s->facility->name }}</div><div class="t-sub">{{ $s->title }}</div></div><div class="text-end small"><b>{{ $s->use_date->translatedFormat('d M') }}</b><div class="muted">{{ substr($s->start_time,0,5) }}–{{ substr($s->end_time,0,5) }}</div></div></div>
    @empty<x-empty icon="bi-clock" text="Belum ada jadwal fasilitas."/>@endforelse</div></div>
</div>
<div class="card"><div class="card-head"><h3>Peserta Terbaru</h3></div><div class="table-wrap"><table class="table"><thead><tr><th>Nama</th><th>NIM</th><th>Event</th><th>Waktu</th><th>Status</th></tr></thead><tbody>
@forelse($recent as $r)<tr><td class="t-title">{{ $r->user->name }}</td><td>{{ $r->user->nim }}</td><td>{{ $r->event->title }}</td><td>{{ $r->registered_at?->diffForHumans() }}</td><td><x-badge :status="$r->status" :label="$r->statusLabel()"/></td></tr>@empty<tr><td colspan="5"><x-empty text="Belum ada pendaftar."/></td></tr>@endforelse</tbody></table></div></div>
@endsection
@push('scripts')<script src="{{ asset('assets/vendor/chart.umd.js') }}"></script><script>eventraChart('reg','line',@json($chartLabels),[{label:'Pendaftaran',data:@json($chartData)}]);</script>@endpush
