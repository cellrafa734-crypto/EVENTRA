@extends(auth()->user()->isMahasiswa() ? 'layouts.student' : 'layouts.dashboard')
@section('title','Notifikasi')
@section('content')
<div class="page-head"><div><h1>Notifikasi</h1><p>Pembaruan terbaru terkait akun dan kegiatan Anda.</p></div>
  <form method="post" action="{{ route('notifications.readall') }}">@csrf<button class="btn btn-outline"><i class="bi bi-check2-all"></i> Tandai semua dibaca</button></form></div>
<div class="card">@forelse($items as $n)
  <form method="post" action="{{ route('notifications.read', $n->id) }}" class="list-item" style="padding:14px 20px">@csrf
    <span class="ico stat" style="padding:0"><i class="bi {{ $n->read_at ? 'bi-bell' : 'bi-bell-fill' }}" style="color:{{ $n->read_at ? 'var(--muted)' : 'var(--accent)' }};font-size:20px"></i></span>
    <div style="flex:1"><div class="t-title">{{ $n->title }}</div><div class="t-sub">{{ $n->message }}</div><small class="muted">{{ $n->created_at->diffForHumans() }}</small></div>
    <button class="btn btn-soft btn-sm">{{ $n->url ? 'Buka' : 'Tandai dibaca' }}</button></form>
@empty<x-empty icon="bi-bell-slash" text="Belum ada notifikasi."/>@endforelse{{ $items->links() }}</div>
@endsection
