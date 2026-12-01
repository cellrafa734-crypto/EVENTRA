<!doctype html>
<html lang="id">
<head>
  @include('partials.head')
  <title>@yield('title') — EVENTRA</title>
  @php
    $authVariant = trim($__env->yieldContent('auth_variant'));
    $isLogin = $authVariant === 'login';
    $isRegistration = in_array($authVariant, ['register-campus', 'register-student'], true);
    $campusRegistrationSuccess = $isLogin && session('success') === 'Pendaftaran kampus berhasil dikirim. Akun dapat dipakai setelah disetujui Super Admin.';
  @endphp
  @if($isRegistration)
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Instrument+Serif:ital@0;1&family=Manrope:wght@400;500;600;700&display=swap" rel="stylesheet">
  @endif
  @stack('styles')
</head>
<body class="@yield('body_class')">
@include('partials.flash', ['hideSuccess' => $campusRegistrationSuccess, 'hideValidationSummary' => $isRegistration])
<div class="auth @if($isRegistration) au-registration-shell @endif">
  <aside class="auth-art">
    @if($isLogin || $isRegistration)
      <div class="au-art-inner">
        <a class="au-art-brand" href="{{ route('home') }}">
          <img src="{{ asset('assets/img/logo-white.svg') }}" height="38" alt="EVENTRA">
        </a>
        <h2 class="au-art-title">@yield('art_title', 'Kelola event & fasilitas kampus dalam satu platform.')</h2>
        <div class="au-campus-stage" data-au-campus-stage aria-hidden="true">
          <canvas class="au-campus-canvas" data-au-campus-canvas></canvas>
        </div>
        <ul class="au-art-points">
          <li><i class="bi bi-check-circle-fill" aria-hidden="true"></i><span>Pendaftaran event cepat dengan tiket digital</span></li>
          <li><i class="bi bi-check-circle-fill" aria-hidden="true"></i><span>Jadwal fasilitas bebas benturan</span></li>
          <li><i class="bi bi-check-circle-fill" aria-hidden="true"></i><span>Data tiap kampus terpisah dan aman</span></li>
        </ul>
        <small class="au-art-footer">© 2026 EVENTRA</small>
      </div>
    @else
      <a href="{{ route('home') }}"><img src="{{ asset('assets/img/logo-white.svg') }}" height="38" alt="EVENTRA"></a>
      <div>
        <h2>@yield('art_title', 'Kelola event & fasilitas kampus dalam satu platform.')</h2>
        <img class="art" src="{{ asset('assets/img/hero-campus.svg') }}" alt="Ilustrasi kegiatan kampus">
        <ul>
          <li><i class="bi bi-check-circle"></i> Pendaftaran event cepat dengan tiket digital</li>
          <li><i class="bi bi-check-circle"></i> Jadwal fasilitas bebas benturan</li>
          <li><i class="bi bi-check-circle"></i> Data tiap kampus terpisah dan aman</li>
        </ul>
      </div>
      <small>© {{ date('Y') }} EVENTRA</small>
    @endif
  </aside>
  <section class="auth-form @if($isLogin) au-login-panel @elseif($isRegistration) au-registration-panel @endif">
    @if($isLogin || $isRegistration)
      <a class="au-mobile-brand" href="{{ route('home') }}" aria-label="EVENTRA, kembali ke beranda">
        <img class="au-mobile-logo-dark" src="{{ asset('assets/img/logo-white.svg') }}" alt="EVENTRA">
        <img class="au-mobile-logo-light" src="{{ asset('assets/img/logo.svg') }}" alt="" aria-hidden="true">
      </a>
    @endif
    <div class="auth-theme-toggle">@include('partials.theme-toggle')</div>
    <div class="auth-box @yield('box') @if($isLogin) au-login-card au-entrance-card @elseif($isRegistration) au-registration-card au-entrance-card @endif">
    @if($isLogin || $isRegistration)
        <a href="{{ route('home') }}" class="au-back-link"><i class="bi bi-arrow-left" aria-hidden="true"></i> Kembali ke beranda</a>
      @else
        <a href="{{ route('home') }}" class="small muted"><i class="bi bi-arrow-left"></i> Kembali ke beranda</a>
        <div style="height:16px"></div>
      @endif
      @yield('content')
    </div>
  </section>
</div>
<script src="{{ asset('assets/js/app.js') }}"></script>
@stack('scripts')
</body>
</html>
