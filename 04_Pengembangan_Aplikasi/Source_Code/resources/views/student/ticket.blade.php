@extends('layouts.student')
@section('title','Tiket Digital')
@section('content')
<div class="flex between center wrap mb-3 no-print"><a href="{{ route('student.registrations.index') }}"><i class="bi bi-arrow-left"></i> Pendaftaran saya</a><button class="btn btn-primary" onclick="window.print()"><i class="bi bi-printer"></i> Cetak / Simpan PDF</button></div>
<div class="ticket" style="max-width:820px;margin:0 auto">
 <div class="l"><img src="{{ asset('assets/img/logo.svg') }}" height="30" alt="EVENTRA"><div class="flex gap-1 wrap mt-2"><span class="chip">{{ $reg->event->category->name }}</span><x-badge :status="$reg->status" :label="$reg->statusLabel()"/></div>
  <h2 style="margin-top:12px">{{ $reg->event->title }}</h2>
  <dl class="kv"><dt>Peserta</dt><dd>{{ $reg->user->name }} ({{ $reg->user->nim }})</dd><dt>Kampus</dt><dd>{{ $reg->event->campus->name }}</dd><dt>Tanggal</dt><dd>{{ $reg->event->event_date->translatedFormat('l, d F Y') }}</dd><dt>Waktu</dt><dd>{{ substr($reg->event->start_time,0,5) }} – {{ substr($reg->event->end_time,0,5) }} WIB</dd><dt>Lokasi</dt><dd>{{ $reg->event->location }}</dd></dl></div>
 <div class="r"><div class="qr">{!! \App\Support\QrCode::svg($reg->ticket_code, 150) !!}</div><div class="code">{{ $reg->ticket_code }}</div><small style="opacity:.9">Tunjukkan kode ini kepada panitia saat registrasi ulang.</small></div>
</div>
@endsection
