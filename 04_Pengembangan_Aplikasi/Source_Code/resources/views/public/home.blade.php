@extends('layouts.public')
@section('title','Platform Event & Fasilitas Kampus')
@push('styles')
<link rel="stylesheet" href="{{ asset('assets/css/motion.css') }}">
@endpush
@section('content')
@php
  $flowSteps = [
    ['title' => 'Buat Event', 'description' => 'Admin kampus menyusun acara.', 'icon' => 'bi-calendar-event'],
    ['title' => 'Verifikasi', 'description' => 'Data kampus ditinjau dan disetujui.', 'icon' => 'bi-shield-check'],
    ['title' => 'Booking Fasilitas', 'description' => 'Pilih ruang dan waktu tanpa benturan.', 'icon' => 'bi-building'],
    ['title' => 'Tiket Peserta', 'description' => 'Mahasiswa menerima tiket digital.', 'icon' => 'bi-ticket-perforated'],
  ];
  $accents = ['#7957FF', '#25D9E8', '#FFB547', '#B9A6FF', '#3DD9A0'];
@endphp

{{-- HERO: gedung kampus 3D, digerakkan scroll --}}
<section class="st" data-story aria-label="Pengenalan EVENTRA">
  <div class="st-pin">
    <p class="st-word" aria-hidden="true">KAMPUS</p>
    <canvas aria-hidden="true"></canvas>
    <div class="st-shade" aria-hidden="true"></div>
    <div class="st-layout">

      <article class="st-panel is-active" data-panel="1">
        <p class="st-kicker"><span class="st-dot"></span> Event, people, dan kampus</p>
        <h1>Kampus terasa lebih hidup <em>ketika semua terhubung.</em></h1>
        <p class="st-lead">Temukan kegiatan, kelola pendaftaran, dan atur fasilitas kampus dalam satu tempat.</p>
        <div class="st-actions">
          <a class="btn btn-primary btn-lg" href="{{ route('events.index') }}"><i class="bi bi-arrow-up-right"></i> Jelajahi Event</a>
          <a class="st-play" href="#sinematik"><span><i class="bi bi-play-fill"></i></span> Lihat cara kerja</a>
        </div>
      </article>

      <article class="st-panel" data-panel="2" inert aria-hidden="true">
        <h2>Satu platform untuk banyak kampus.</h2>
        <div class="st-nums">
          <div class="st-num"><b>{{ $stats['campuses'] }}</b><span>Kampus bergabung</span></div>
          <div class="st-num"><b>{{ $stats['events'] }}</b><span>Event dipublikasikan</span></div>
          <div class="st-num"><b>{{ $stats['students'] }}</b><span>Mahasiswa terdaftar</span></div>
        </div>
      </article>

      <article class="st-panel" data-panel="3" inert aria-hidden="true">
        <h2>Dari rencana sampai ruang siap dipakai.</h2>
        <ul class="st-points">
          <li><i class="bi bi-shield-check"></i><span><b>Kampus terverifikasi</b><small>Data kampus ditinjau sebelum event tayang.</small></span></li>
          <li><i class="bi bi-building"></i><span><b>Booking fasilitas</b><small>Pilih ruang dan waktu langsung dari event.</small></span></li>
          <li><i class="bi bi-calendar2-check"></i><span><b>Jadwal tanpa bentrok</b><small>Satu fasilitas tidak dipakai dua event sekaligus.</small></span></li>
          <li><i class="bi bi-ticket-perforated"></i><span><b>Tiket digital</b><small>Mahasiswa daftar dan tiketnya langsung tersedia.</small></span></li>
        </ul>
      </article>

      <article class="st-panel" data-panel="4" inert aria-hidden="true">
        <h2>Setiap minat punya ruangnya.</h2>
        <p class="st-lead">Pilih kategori dan lihat gedungnya berganti warna.</p>
        <div class="st-chips">
          @foreach($categories as $i => $c)
          <button type="button" class="st-chip{{ $i === 0 ? ' is-on' : '' }}" data-accent="{{ $accents[$i % 5] }}" style="--c:{{ $accents[$i % 5] }}"><i class="bi {{ $c->icon }}"></i> {{ $c->name }}</button>
          @endforeach
        </div>
      </article>

      <article class="st-panel" data-panel="5" inert aria-hidden="true">
        <h2>Mulai dari kampusmu.</h2>
        <p class="st-lead">Daftarkan kampus untuk mengelola event dan fasilitas, atau buat akun mahasiswa untuk ikut kegiatan.</p>
        <div class="st-actions">
          <a class="btn btn-accent btn-lg" href="{{ route('register.campus') }}">Daftar Kampus</a>
          <a class="btn btn-outline btn-lg" href="{{ route('register.student') }}">Daftar Mahasiswa</a>
        </div>
      </article>

    </div>
    <div class="st-scroll" aria-hidden="true"><span>Scroll</span><i class="bi bi-arrow-down"></i><span class="st-progress"><i></i></span></div>
  </div>
</section>

@if($featured->isNotEmpty())
<section class="sec mo-motion-section"><div class="container">
  <div class="sec-head" data-reveal="up"><div class="eyebrow">Featured Event</div><h2>Event unggulan pilihan</h2></div>
  <div class="grid g3 mo-event-grid" data-reveal="stagger" data-reveal-offset="320">@foreach($featured as $index => $e)<x-event-card :event="$e" :stagger="$index"/>@endforeach</div>
</div></section>
@endif

<section class="sec sec-tint mo-motion-section"><div class="container">
  <div class="sec-head"><div class="eyebrow">Kategori Event</div><h2 class="mo-mask-heading" data-reveal="up" aria-label="Temukan sesuai minatmu"><span class="mo-mask-line" aria-hidden="true"><span>Temukan sesuai</span></span><span class="mo-mask-line" aria-hidden="true"><span>minatmu</span></span></h2></div>
  <div class="grid g4 mo-category-carousel" data-reveal="stagger" data-reveal-offset="600" role="group" aria-label="Kategori event" style="grid-template-columns:repeat(auto-fit,minmax(150px,1fr))">
    @php
      $categoryImages = [
        'seminar' => 'https://images.pexels.com/photos/2774556/pexels-photo-2774556.jpeg?auto=compress&cs=tinysrgb&w=900&q=80',
        'workshop' => 'https://images.unsplash.com/photo-1531482615713-2afd69097998?auto=format&fit=crop&w=600&q=80',
        'kompetisi' => 'https://images.pexels.com/photos/3861969/pexels-photo-3861969.jpeg?auto=compress&cs=tinysrgb&w=900&q=80',
        'festival' => 'https://images.unsplash.com/photo-1514525253161-7a46d19cd819?auto=format&fit=crop&w=600&q=80',
        'pameran' => 'https://images.unsplash.com/photo-1460661419201-fd4cecdf8a8b?auto=format&fit=crop&w=600&q=80',
      ];
    @endphp
    @foreach($categories as $c)
      <a class="card card-hover cat-card" data-reveal="clip" href="{{ route('events.index', ['category' => $c->slug]) }}">
        <img class="cat-photo" src="{{ $categoryImages[$c->slug] ?? asset('assets/img/hero-campus.svg') }}" data-image-fallback="{{ asset('assets/img/hero-campus.svg') }}" data-parallax alt="" loading="lazy" decoding="async">
        <span class="mo-cat-glow" aria-hidden="true"></span>
        <span class="cat-content"><span class="ico"><i class="bi {{ $c->icon }}"></i></span><span>{{ $c->name }}</span><small>{{ $c->events_count }} event</small></span>
        <span class="mo-cat-arrow" aria-hidden="true"><i class="bi bi-arrow-up-right"></i></span>
      </a>
    @endforeach
  </div>
</div></section>

<section class="sec mo-motion-section"><div class="container">
  <div class="flex between center wrap mb-3 mo-section-intro" data-reveal="up"><div><div class="eyebrow" style="color:var(--accent);font-weight:700;font-size:13px;letter-spacing:.1em;text-transform:uppercase">Event Terbaru</div><h2 class="mb-0">Baru dipublikasikan</h2></div><a class="btn btn-outline" href="{{ route('events.index') }}">Lihat semua <i class="bi bi-arrow-right"></i></a></div>
  @if($latest->isEmpty())<x-empty icon="bi-calendar-x" text="Belum ada event dipublikasikan."/>@endif
  <div class="grid g3 mo-event-grid" data-reveal="stagger" data-reveal-offset="320">@foreach($latest as $index => $e)<x-event-card :event="$e" :stagger="$index"/>@endforeach</div>
</div></section>

<section class="sec sec-tint mo-motion-section"><div class="container">
  <div class="sec-head" data-reveal="up"><div class="eyebrow">Upcoming Events</div><h2>Segera hadir</h2></div>
  <div class="card mo-upcoming-list" data-reveal="stagger" data-reveal-offset="320">@forelse($upcoming as $e)
    <a href="{{ route('events.show', $e) }}" class="list-item" data-reveal="up" style="padding:16px 20px;color:inherit;text-decoration:none">
      <div style="text-align:center;min-width:56px;background:var(--primary-soft);border-radius:12px;padding:8px 6px"><b style="font:800 20px var(--font-h);color:var(--primary);display:block">{{ $e->event_date->format('d') }}</b><small class="muted" style="text-transform:uppercase">{{ $e->event_date->translatedFormat('M') }}</small></div>
      <div style="flex:1"><div class="t-title">{{ $e->title }}</div><div class="t-sub"><i class="bi bi-geo-alt"></i> {{ $e->location }} · {{ $e->campus->name }} · {{ substr($e->start_time,0,5) }} WIB</div></div>
      <span class="chip hide-sm">{{ $e->category->name }}</span><i class="bi bi-chevron-right muted"></i></a>
  @empty<x-empty icon="bi-calendar-x" text="Belum ada event mendatang."/>@endforelse</div>
</div></section>

{{-- CARA KERJA (sinematik) — dipertahankan --}}
<section class="sec" id="sinematik"><div class="container cine-wrap">
  <div class="cine-copy"><div class="eyebrow" style="color:var(--cyan);font-weight:700;font-size:13px;letter-spacing:.1em;text-transform:uppercase">Sinematik</div><h2 id="cineTitle">Lihat alur EVENTRA dalam 12 detik.</h2>
    <p class="muted">Dari rencana event sampai tiket digital di tangan mahasiswa.</p>
    <ol class="cine-steps">
      @foreach($flowSteps as $index => $flow)
      <li data-flow-step="{{ $index + 1 }}" @if($index === 0) class="is-active" aria-current="step" @endif>
        <span class="flow-number">0{{ $index + 1 }}</span><span>{{ $flow['title'] }}</span>
      </li>
      @endforeach
    </ol>
  </div>
  <div class="cine-stage" id="cineStage" data-step="1" aria-label="Animasi 3D alur EVENTRA, berputar otomatis melalui empat tahap">
    <canvas aria-hidden="true"></canvas>
    @foreach($flowSteps as $index => $flow)
    <div class="flow-card cine-flow-card" data-step-card="{{ $index + 1 }}">
      <span class="flow-icon"><i class="bi {{ $flow['icon'] }}"></i></span>
      <span class="flow-copy"><b>{{ $flow['title'] }}</b><small>{{ $flow['description'] }}</small></span>
      <span class="flow-card-number">0{{ $index + 1 }}</span>
    </div>
    @endforeach
  </div>
</div></section>

<section class="sec sec-tint mo-motion-section"><div class="container dash-grid">
  <div data-reveal="up"><div class="eyebrow" style="color:var(--cyan);font-weight:700;font-size:13px;letter-spacing:.1em;text-transform:uppercase">Dashboard</div><h2>Dari kerja manual ke <span style="background:var(--grad);-webkit-background-clip:text;background-clip:text;color:transparent">operasional terpusat.</span></h2>
    <p class="muted">Admin kampus memantau event, peserta, dan fasilitas dalam satu tempat. Data di bawah diambil dari event yang sedang tayang.</p>
    <a class="btn btn-outline btn-lg" href="{{ route('register.campus') }}" style="border-radius:999px">Daftarkan Kampus <i class="bi bi-arrow-right"></i></a></div>
  <div class="dash-mock mo-dash-mock" data-reveal="stagger" data-reveal-offset="320"><div class="top"><span>Event Aktif</span><span class="chip"><i class="bi bi-lightning-charge-fill"></i> Live</span></div>
    @forelse($upcoming->take(4) as $e)<div class="row" data-reveal="up"><span class="dot"><i class="bi bi-calendar-event"></i></span><div><div class="t-title">{{ $e->title }}</div><div class="t-sub">{{ $e->campus->name }} · {{ $e->event_date->translatedFormat('d M Y') }}</div></div><span class="sw"></span></div>
    @empty<div class="row muted">Belum ada event mendatang.</div>@endforelse
    <div class="dash-float"><b data-reveal="count" data-count="{{ $stats['facilities'] }}">{{ number_format($stats['facilities']) }}</b><small class="muted">fasilitas terkelola</small></div></div>
</div></section>

<section class="sec mo-motion-section"><div class="container">
  <div class="sec-head" data-reveal="up"><div class="eyebrow">Keunggulan</div><h2>Dibuat untuk ekosistem kampus</h2></div>
  <div class="grid g3 mo-feature-grid" data-reveal="stagger" data-reveal-offset="320">
    @foreach([['bi-buildings','Multi-kampus','Beberapa kampus dalam satu platform dengan data yang terpisah per kampus.'],['bi-calendar2-check','Bebas benturan jadwal','Sistem memeriksa irisan waktu sehingga satu fasilitas tidak dipakai dua event sekaligus.'],['bi-ticket-perforated','Tiket digital','Pendaftaran cepat, kuota dicek otomatis, dan bukti pendaftaran langsung tersedia.'],['bi-shield-check','Akses sesuai peran','Super Admin, Admin Kampus, dan Mahasiswa memiliki dashboard dan hak akses berbeda.'],['bi-bar-chart-line','Laporan terintegrasi','Statistik event, peserta, dan penggunaan fasilitas dalam satu tempat.'],['bi-phone','Responsif','Nyaman diakses dari ponsel, tablet, maupun komputer.']] as [$i,$t,$d])
    <div class="card card-body feature home-feature-card tilt3d" data-tilt><div class="ico"><i class="bi {{ $i }}"></i></div><h4>{{ $t }}</h4><p class="muted mb-0">{{ $d }}</p></div>@endforeach
  </div>
</div></section>

<section class="sec sec-tint"><div class="container">
  <div class="sec-head"><div class="eyebrow">Cara Kerja</div><h2>Empat langkah sederhana</h2></div>
  <div class="grid g4">
    @foreach([['Daftarkan kampus','Kampus mengajukan pendaftaran beserta dokumen identitas.'],['Verifikasi','Super Admin memeriksa dan menyetujui kampus.'],['Kelola event & fasilitas','Admin Kampus membuat event dan menjadwalkan fasilitas.'],['Mahasiswa mendaftar','Mahasiswa mencari event, mendaftar, dan memperoleh tiket digital.']] as $k => [$t,$d])
    <div class="step"><div class="n">{{ $k+1 }}</div><h4>{{ $t }}</h4><p class="muted">{{ $d }}</p></div>@endforeach
  </div>
</div></section>

<section class="sec mo-motion-section"><div class="container">
  <div class="grid g4 mo-stats-grid" data-reveal="stagger">
    @foreach([['bi-building','Kampus',$stats['campuses']],['bi-calendar-event','Event',$stats['events']],['bi-mortarboard','Mahasiswa',$stats['students']],['bi-door-open','Fasilitas',$stats['facilities']]] as [$i,$l,$v])
    <div class="card stat"><span class="ico"><i class="bi {{ $i }}"></i></span><div><div class="val" data-reveal="count" data-count="{{ $v }}">{{ number_format($v) }}</div><div class="lbl">{{ $l }} terdaftar</div></div></div>@endforeach
  </div>
  <div class="cta-band mt-3 mo-cta-band" data-reveal="stagger" style="margin-top:40px"><h2 class="mo-mask-heading" aria-label="Siap mengelola event kampus dengan lebih mudah?"><span class="mo-mask-line" aria-hidden="true"><span>Siap mengelola event</span></span><span class="mo-mask-line" aria-hidden="true"><span>kampus dengan lebih mudah?</span></span></h2><p style="opacity:.9">Daftarkan kampus Anda atau buat akun mahasiswa sekarang.</p>
    <div class="flex gap-2 wrap" style="justify-content:center"><a class="btn btn-accent btn-lg" href="{{ route('register.campus') }}">Daftar Kampus</a><a class="btn btn-lg" href="{{ route('register.student') }}">Daftar Mahasiswa</a></div></div>
</div></section>
@push('scripts')
<script type="module" src="{{ asset('assets/js/landing.js') }}"></script>
<script type="module" src="{{ asset('assets/js/reveal.js') }}"></script>
@endpush
@endsection
