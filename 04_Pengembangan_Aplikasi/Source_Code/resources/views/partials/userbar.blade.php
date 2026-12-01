@php $unread = auth()->user()->appNotifications()->whereNull('read_at')->count(); $recent = auth()->user()->appNotifications()->latest()->take(5)->get(); @endphp
<div class="flex center gap-2">
  <div class="dropdown"><button class="icon-btn" data-dropdown aria-label="Notifikasi"><i class="bi bi-bell"></i>@if($unread)<span class="notif-dot">{{ $unread > 9 ? '9+' : $unread }}</span>@endif</button>
    <div class="dd-menu" style="width:340px;max-width:86vw">
      <div class="flex between center" style="padding:6px 12px"><strong>Notifikasi</strong>@if($unread)<form method="post" action="{{ route('notifications.readall') }}">@csrf<button style="width:auto;padding:2px 6px;color:var(--primary)">Tandai dibaca</button></form>@endif</div>
      @forelse($recent as $n)
        <form method="post" action="{{ route('notifications.read', $n->id) }}">@csrf<button style="align-items:flex-start;{{ $n->read_at ? 'opacity:.6' : '' }}"><i class="bi bi-circle-fill" style="font-size:8px;margin-top:8px;color:{{ $n->read_at ? '#CBD5E1' : 'var(--accent)' }}"></i><span><b style="display:block">{{ $n->title }}</b><small class="muted">{{ \Illuminate\Support\Str::limit($n->message, 70) }}</small></span></button></form>
      @empty<div class="empty" style="padding:20px">Belum ada notifikasi.</div>@endforelse
      <div class="dd-sep"></div><a href="{{ route('notifications.index') }}">Lihat semua</a>
    </div></div>
  <div class="dropdown"><button class="flex center gap-1" data-dropdown style="background:none;border:0;cursor:pointer"><span class="avatar">{{ auth()->user()->initials() }}</span><span class="hide-sm" style="text-align:left;line-height:1.2"><b style="font-size:14px;display:block;color:var(--ink)">{{ auth()->user()->name }}</b><small class="muted">{{ auth()->user()->roleLabel() }}</small></span><i class="bi bi-chevron-down"></i></button>
    <div class="dd-menu"><a href="{{ route('profile.edit') }}"><i class="bi bi-person"></i> Profil & Pengaturan</a><a href="{{ route('home') }}"><i class="bi bi-house"></i> Situs publik</a><div class="dd-sep"></div>
      <form method="post" action="{{ route('logout') }}">@csrf<button><i class="bi bi-box-arrow-right"></i> Keluar</button></form></div></div>
</div>
