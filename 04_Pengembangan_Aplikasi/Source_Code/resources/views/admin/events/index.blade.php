@extends('layouts.dashboard')
@section('title','Event')
@section('content')
<div class="page-head"><div><h1>Manajemen Event</h1><p>Buat, publikasikan, dan pantau event kampus.</p></div><a class="btn btn-primary" href="{{ route('admin.events.create') }}"><i class="bi bi-plus-lg"></i> Tambah Event</a></div>
<form class="card card-body filter-bar mb-3" method="get"><div class="form-group" style="flex:2"><div class="input-icon"><i class="bi bi-search"></i><input class="form-control" name="q" value="{{ request('q') }}" placeholder="Cari judul event"></div></div>
<div class="form-group"><select class="form-select" name="status"><option value="">Semua status</option>@foreach(\App\Models\Event::STATUS_LABEL as $k=>$l)<option value="{{ $k }}" @selected(request('status')==$k)>{{ $l }}</option>@endforeach</select></div>
<div class="form-group"><select class="form-select" name="category"><option value="">Semua kategori</option>@foreach($categories as $c)<option value="{{ $c->id }}" @selected(request('category')==$c->id)>{{ $c->name }}</option>@endforeach</select></div><button class="btn btn-primary">Filter</button><a class="btn btn-outline" href="{{ route('admin.events.index') }}">Reset</a></form>
<div class="card"><div class="table-wrap"><table class="table"><thead><tr><th>Event</th><th>Jadwal</th><th>Peserta</th><th>Status</th><th></th></tr></thead><tbody>
@forelse($events as $e)<tr><td><div class="flex center gap-2"><img src="{{ $e->posterUrl() }}" alt="" style="width:64px;height:44px;object-fit:cover;border-radius:8px"><div><div class="t-title">{{ $e->title }}</div><div class="t-sub">{{ $e->category->name }} · {{ $e->location }}</div></div></div></td>
<td>{{ $e->event_date->translatedFormat('d M Y') }}<div class="t-sub">{{ substr($e->start_time,0,5) }}–{{ substr($e->end_time,0,5) }}</div></td><td><a href="{{ route('admin.events.participants',$e) }}">{{ $e->taken }}/{{ $e->quota }}</a></td><td><x-badge :status="$e->status"/></td>
<td class="actions">
@if($e->status==='draft')<form method="post" action="{{ route('admin.events.publish',$e) }}">@csrf<button class="btn btn-soft-success btn-sm"><i class="bi bi-send"></i> Publikasi</button></form>@endif
<a class="btn btn-outline btn-sm" title="Peserta" href="{{ route('admin.events.participants',$e) }}"><i class="bi bi-people"></i></a>
@if(! in_array($e->status,['completed','cancelled']))<a class="btn btn-outline btn-sm" title="Edit" href="{{ route('admin.events.edit',$e) }}"><i class="bi bi-pencil"></i></a>@endif
@if(in_array($e->status,['draft','published','ongoing']))<button class="btn btn-soft-danger btn-sm" title="Batalkan" data-modal="m-cancel" data-action="{{ route('admin.events.cancel',$e) }}" data-name="{{ $e->title }}"><i class="bi bi-slash-circle"></i></button>@endif
<form method="post" action="{{ route('admin.events.destroy',$e) }}">@csrf @method('DELETE')<button class="btn btn-ghost btn-sm" title="Hapus" data-confirm="Hapus event &quot;{{ $e->title }}&quot;? Tindakan ini tidak dapat dibatalkan."><i class="bi bi-trash"></i></button></form></td></tr>
@empty<tr><td colspan="5"><x-empty icon="bi-calendar-x" text="Belum ada event. Mulai dengan menambah event baru."/></td></tr>@endforelse</tbody></table></div>{{ $events->links() }}</div>
<x-modal-reason id="m-cancel" title="Batalkan event" field="cancel_reason" label="Alasan pembatalan" button="Batalkan event"/>
@endsection
