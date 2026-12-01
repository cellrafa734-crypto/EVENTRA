@extends('layouts.dashboard')
@section('title','Kampus')
@section('content')
<div class="page-head"><div><h1>Daftar Kampus</h1><p>Verifikasi pendaftaran dan pantau kampus terdaftar.</p></div></div>
<div class="tabs">@foreach([''=>'Semua','pending'=>'Pending','approved'=>'Approved','rejected'=>'Rejected'] as $k=>$l)<a class="{{ request('status','')===$k ? 'active':'' }}" href="{{ route('super.campuses.index', array_filter(['status'=>$k,'q'=>request('q')])) }}">{{ $l }} @if($k!=='')<span class="chip" style="padding:0 8px">{{ $counts[$k] ?? 0 }}</span>@endif</a>@endforeach</div>
<form class="card card-body filter-bar mb-3" method="get"><input type="hidden" name="status" value="{{ request('status') }}"><div class="form-group" style="flex:3"><div class="input-icon"><i class="bi bi-search"></i><input class="form-control" name="q" value="{{ request('q') }}" placeholder="Cari nama, kota, atau email kampus"></div></div><button class="btn btn-primary">Cari</button></form>
<div class="card"><div class="table-wrap"><table class="table"><thead><tr><th>Kampus</th><th>Kota</th><th>Mahasiswa</th><th>Event</th><th>Status</th><th></th></tr></thead><tbody>
@forelse($campuses as $c)<tr><td><div class="t-title">{{ $c->name }}</div><div class="t-sub">{{ $c->email }} · &#64;{{ $c->username }}</div></td><td>{{ $c->city }}</td><td>{{ $c->students_count }}</td><td>{{ $c->events_count }}</td><td><x-badge :status="$c->status"/></td>
<td class="actions"><a class="btn btn-soft btn-sm" href="{{ route('super.campuses.show',$c) }}"><i class="bi bi-eye"></i> {{ $c->status==='pending' ? 'Verifikasi' : 'Detail' }}</a></td></tr>
@empty<tr><td colspan="6"><x-empty icon="bi-building" text="Tidak ada kampus."/></td></tr>@endforelse</tbody></table></div>{{ $campuses->links() }}</div>
@endsection
