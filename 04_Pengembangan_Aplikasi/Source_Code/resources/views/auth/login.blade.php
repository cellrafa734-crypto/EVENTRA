@extends('layouts.auth')
@section('title','Login')
@section('auth_variant','login')
@section('body_class','au-login-page')
@push('styles')
<link rel="stylesheet" href="{{ asset('assets/css/auth.css') }}">
@endpush
@section('content')
@if(session('success') === 'Pendaftaran kampus berhasil dikirim. Akun dapat dipakai setelah disetujui Super Admin.')
<section class="au-success-state" role="status" aria-live="polite">
  <div class="au-success-mark" aria-hidden="true" data-au-stagger>
    <i class="bi bi-check2"></i>
  </div>
  <p class="au-success-kicker" data-au-stagger>PENDAFTARAN KAMPUS</p>
  <h1 class="au-success-title" data-au-stagger>Pendaftaran terkirim</h1>
  <p class="au-success-copy" data-au-stagger>{{ session('success') }}</p>
  <ol class="au-success-timeline" aria-label="Tahapan pendaftaran kampus">
    <li class="au-is-active" data-au-stagger>
      <span class="au-success-step-marker"><i class="bi bi-check2" aria-hidden="true"></i></span>
      <span><strong>Terkirim</strong><small>Data pendaftaran sudah diterima.</small></span>
    </li>
    <li data-au-stagger>
      <span class="au-success-step-marker">2</span>
      <span><strong>Diverifikasi Super Admin</strong><small>Tim akan memeriksa informasi dan dokumen kampus.</small></span>
    </li>
    <li data-au-stagger>
      <span class="au-success-step-marker">3</span>
      <span><strong>Akun aktif</strong><small>Akun Admin Kampus dapat digunakan setelah disetujui.</small></span>
    </li>
  </ol>
  <p class="au-success-note" data-au-stagger>Anda dapat kembali ke EVENTRA. Kami akan mengaktifkan akses setelah proses verifikasi selesai.</p>
  <div class="au-success-actions" data-au-stagger>
    <a class="btn btn-outline" href="{{ route('home') }}">Kembali ke beranda</a>
    <a class="btn btn-primary au-submit" href="{{ route('login') }}">Masuk</a>
  </div>
</section>
@else
<header class="au-card-heading" data-au-stagger>
  <h1>Masuk ke EVENTRA</h1>
  <p>Gunakan email atau username akun Anda.</p>
</header>

@if(session('success'))
  <div class="alert alert-success au-notice" role="status" data-au-stagger>
    <i class="bi bi-check-circle" aria-hidden="true"></i>
    <div>{{ session('success') }}</div>
  </div>
@endif

<form class="au-login-form" method="post" action="{{ route('login.store') }}" data-au-login novalidate>
  @csrf
  <div class="form-group au-field @error('login') au-has-error @enderror" data-au-stagger>
    <label class="form-label" for="login">Email / Username</label>
    <div class="input-icon au-input-wrap">
      <i class="bi bi-person" aria-hidden="true"></i>
      <input
        class="form-control au-control @error('login') is-invalid au-invalid @enderror"
        id="login"
        name="login"
        type="text"
        value="{{ old('login') }}"
        required
        autofocus
        autocomplete="username"
        @if($errors->has('login')) aria-invalid="true" aria-describedby="login-error" @else aria-invalid="false" @endif
      >
    </div>
    @error('login')
      <div class="au-error" id="login-error" role="alert">
        <i class="bi bi-exclamation-circle-fill" aria-hidden="true"></i>
        <span>{{ $message }}</span>
      </div>
    @enderror
  </div>

  <div class="form-group au-field @error('password') au-has-error @enderror" data-au-stagger>
    <label class="form-label" for="password">Kata sandi</label>
    <div class="input-icon au-input-wrap">
      <i class="bi bi-lock" aria-hidden="true"></i>
      <input
        class="form-control au-control au-password-control @error('password') is-invalid au-invalid @enderror"
        type="password"
        id="password"
        name="password"
        required
        autocomplete="current-password"
        aria-invalid="{{ $errors->has('password') ? 'true' : 'false' }}"
        aria-describedby="password-caps @if($errors->has('password')) password-error @endif"
      >
      <button
        class="au-password-toggle"
        type="button"
        aria-label="Tampilkan kata sandi"
        aria-pressed="false"
        aria-controls="password"
        data-au-password-toggle
      >
        <i class="bi bi-eye" aria-hidden="true"></i>
      </button>
    </div>
    @error('password')
      <div class="au-error" id="password-error" role="alert">
        <i class="bi bi-exclamation-circle-fill" aria-hidden="true"></i>
        <span>{{ $message }}</span>
      </div>
    @enderror
    <p class="au-caps-warning" id="password-caps" role="status" aria-live="polite" hidden>
      <i class="bi bi-capslock-fill" aria-hidden="true"></i> Caps Lock aktif
    </p>
  </div>

  <div class="au-remember-row" data-au-stagger>
    <label class="au-check" for="remember">
      <input type="checkbox" id="remember" name="remember">
      <span>Ingat saya</span>
    </label>
    <a class="au-forgot-link" href="{{ route('password.request') }}">Lupa kata sandi?</a>
  </div>

  <button class="btn btn-primary btn-block btn-lg au-submit" type="submit" data-au-submit aria-busy="false" data-au-stagger>
    <span data-au-submit-label>Masuk</span>
    <span class="au-spinner" data-au-spinner aria-hidden="true" hidden></span>
  </button>
</form>

<div class="au-divider" aria-hidden="true" data-au-stagger></div>
<div class="au-signup" data-au-stagger>
  <p>Belum punya akun?</p>
  <div class="au-register-actions">
    <a class="btn btn-outline" href="{{ route('register.student') }}">Daftar Mahasiswa</a>
    <a class="btn btn-outline" href="{{ route('register.campus') }}">Daftar Kampus</a>
  </div>
</div>
<a class="au-super-link" href="{{ route('super.login') }}" data-au-stagger>
  <i class="bi bi-shield-lock" aria-hidden="true"></i> Login Super Admin
</a>
@endif
@endsection
@push('scripts')
<script type="module" src="{{ asset('assets/js/auth.js') }}"></script>
@endpush
