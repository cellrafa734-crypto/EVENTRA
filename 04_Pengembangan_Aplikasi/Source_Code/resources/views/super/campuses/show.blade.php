@extends('layouts.dashboard')
@section('title',$campus->name)
@section('content')
<div class="page-head"><div><a class="small" href="{{ route('super.campuses.index') }}"><i class="bi bi-arrow-left"></i> Daftar kampus</a><h1 style="margin-top:6px">{{ $campus->name }}</h1><p><x-badge :status="$campus->status"/> · terdaftar {{ $campus->created_at->translatedFormat('d F Y') }}</p></div>
@if($campus->status !== 'approved')<div class="flex gap-1">
  <form method="post" action="{{ route('super.campuses.approve',$campus) }}">@csrf<button class="btn btn-success" data-confirm="Setujui kampus ini dan aktifkan akun Admin Kampus?"><i class="bi bi-check-circle"></i> Setujui</button></form>
  @if($campus->status==='pending')<button class="btn btn-soft-danger" data-modal="m-reject" data-action="{{ route('super.campuses.reject',$campus) }}" data-name="{{ $campus->name }}"><i class="bi bi-x-circle"></i> Tolak</button>@endif</div>@endif</div>
@if($campus->status==='rejected')<div class="alert alert-danger"><i class="bi bi-x-octagon"></i><div><b>Ditolak.</b> {{ $campus->rejection_reason }}</div></div>@endif
<div class="grid g-main">
  <div class="card"><div class="card-head"><h3>Data Kampus</h3></div><div class="card-body"><dl class="kv">
    <dt>Username</dt><dd>{{ $campus->username }}</dd><dt>Email</dt><dd>{{ $campus->email }}</dd><dt>Telepon</dt><dd>{{ $campus->phone ?: '-' }}</dd><dt>Alamat</dt><dd>{{ $campus->address }}, {{ $campus->city }}</dd>
    <dt>Penanggung jawab</dt><dd>{{ $campus->responsible_person }}</dd>
    <dt>Dokumen identitas</dt><dd>@if($campus->identity_document)<a class="btn btn-outline btn-sm" target="_blank" href="{{ route('super.campuses.document',$campus) }}"><i class="bi bi-file-earmark-text"></i> Lihat dokumen</a>@else - @endif</dd>
    @if($campus->verified_at)<dt>Diverifikasi</dt><dd>{{ $campus->verified_at->translatedFormat('d F Y H:i') }} oleh {{ $campus->verifier?->name }}</dd>@endif</dl></div></div>
  <div class="grid"><div class="card stat"><span class="ico ico-green"><i class="bi bi-mortarboard"></i></span><div><div class="val">{{ $campus->students_count }}</div><div class="lbl">Mahasiswa</div></div></div>
    <div class="card stat"><span class="ico ico-coral"><i class="bi bi-calendar-event"></i></span><div><div class="val">{{ $campus->events_count }}</div><div class="lbl">Event</div></div></div>
    <div class="card stat"><span class="ico ico-sky"><i class="bi bi-building"></i></span><div><div class="val">{{ $campus->facilities_count }}</div><div class="lbl">Fasilitas</div></div></div></div>
</div>
<x-modal-reason id="m-reject" title="Tolak pendaftaran kampus" field="rejection_reason" label="Alasan penolakan" button="Tolak kampus"/>
@endsection
