<!doctype html><html lang="id"><head>@include('partials.head')
@if(request()->routeIs('home'))
<link rel="stylesheet" href="{{ asset('assets/css/landing.css') }}?v=1">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
@endif
@stack('styles')
<title>@yield('title', 'EVENTRA') — EVENTRA</title></head><body class="{{ request()->routeIs('home') ? 'home-page' : '' }}">
@include('partials.flash')
<header class="pnav"><div class="container in">
  <a href="{{ route('home') }}"><img class="logo" src="{{ asset('assets/img/logo.svg') }}" alt="EVENTRA"></a>
  <nav class="menu" aria-label="Menu utama">
    <a class="m {{ request()->routeIs('home') ? 'active' : '' }}" href="{{ route('home') }}">Beranda</a>
    <a class="m {{ request()->routeIs('events.*') ? 'active' : '' }}" href="{{ route('events.index') }}">Event</a>
    <a class="m {{ request()->routeIs('facilities.public') ? 'active' : '' }}" href="{{ route('facilities.public') }}">Fasilitas</a>
    <a class="m {{ request()->routeIs('about') ? 'active' : '' }}" href="{{ route('about') }}">Tentang</a>
  </nav>
  <div class="nav-actions">
    @auth
      <a class="btn btn-primary" href="{{ route('dashboard') }}"><i class="bi bi-speedometer2"></i> Dashboard</a>
    @else
      <a class="btn btn-outline hide-sm" href="{{ route('login') }}">Login</a>
      <a class="btn btn-primary hide-sm" href="{{ route('register.campus') }}">Daftar Kampus</a>
    @endauth
    @include('partials.theme-toggle')
    <button class="icon-btn nav-toggle" data-navtoggle aria-label="Buka menu"><i class="bi bi-list"></i></button>
  </div>
</div></header>
<main>@yield('content')</main>
<footer class="footer"><div class="container">
  <div class="grid g4">
    <div><img src="{{ asset('assets/img/logo-white.svg') }}" height="34" alt="EVENTRA"><p style="margin-top:12px">Event Management &amp; Campus Facility Platform — satu platform untuk event dan fasilitas kampus.</p></div>
    <div><h5>Jelajahi</h5><a href="{{ route('events.index') }}">Daftar Event</a><a href="{{ route('facilities.public') }}">Fasilitas Kampus</a><a href="{{ route('about') }}">Tentang EVENTRA</a></div>
    <div><h5>Akun</h5><a href="{{ route('login') }}">Login</a><a href="{{ route('register.student') }}">Daftar Mahasiswa</a><a href="{{ route('register.campus') }}">Daftar Kampus</a></div>
    <div><h5>Pengelola</h5><a href="{{ route('super.login') }}">Login Super Admin</a><a href="{{ route('password.request') }}">Lupa Kata Sandi</a></div>
  </div>
  <div class="bottom">© {{ date('Y') }} EVENTRA. Rancang Bangun Sistem Informasi Pengelolaan Kegiatan dan Fasilitas Pendukung Event Kampus.</div>
</div></footer>
<script src="{{ asset('assets/js/app.js') }}"></script>@stack('scripts')</body></html>
