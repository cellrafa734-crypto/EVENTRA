{{-- $month,$days,$events (by date), $sched (opsional), $mine (opsional), $route --}}
<div class="flex between center wrap mb-2"><div class="flex center gap-1">
  <a class="btn btn-outline btn-sm" href="{{ route($route, ['month' => $month->copy()->subMonth()->format('Y-m')]) }}"><i class="bi bi-chevron-left"></i></a>
  <h3 class="mb-0" style="min-width:170px;text-align:center">{{ $month->translatedFormat('F Y') }}</h3>
  <a class="btn btn-outline btn-sm" href="{{ route($route, ['month' => $month->copy()->addMonth()->format('Y-m')]) }}"><i class="bi bi-chevron-right"></i></a>
  <a class="btn btn-ghost btn-sm" href="{{ route($route) }}">Hari ini</a></div>
  <div class="legend"><span><i style="background:var(--primary-soft);border:1px solid rgba(121,87,255,.5)"></i>Event</span>@isset($sched)<span><i style="background:var(--soft-amber);border:1px solid rgba(255,181,71,.5)"></i>Jadwal fasilitas</span>@endisset @isset($mine)<span><i style="background:var(--soft-cyan);border:1px solid rgba(37,217,232,.5)"></i>Saya terdaftar</span>@endisset<span><i style="background:var(--lavender)"></i>Selesai</span></div></div>
<div class="cal" role="grid" aria-label="Kalender {{ $month->translatedFormat('F Y') }}">
  @foreach(['Sen','Sel','Rab','Kam','Jum','Sab','Min'] as $d)<div class="dow">{{ $d }}</div>@endforeach
  @foreach($days as $d)<div class="day {{ $d['in'] ? '' : 'off' }} {{ $d['today'] ? 'today' : '' }}"><span class="dn">{{ $d['date']->day }}</span>
    @foreach($events[$d['key']] ?? [] as $e)<a class="ev {{ in_array($e->status,['completed','cancelled']) ? 'done' : '' }} {{ isset($mine) && in_array($e->id,$mine) ? 'mine' : '' }}" href="{{ $evRoute ? route($evRoute, $e) : '#' }}" title="{{ $e->title }} ({{ substr($e->start_time,0,5) }})">{{ substr($e->start_time,0,5) }} {{ $e->title }}</a>@endforeach
    @isset($sched)@foreach($sched[$d['key']] ?? [] as $s)<span class="ev fac" title="{{ $s->facility->name }}: {{ $s->title }}">{{ substr($s->start_time,0,5) }} {{ $s->facility->name }}</span>@endforeach @endisset
  </div>@endforeach
</div>
