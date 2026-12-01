@extends('layouts.auth')
@section('title','Registrasi Mahasiswa')
@section('box','wide')
@section('auth_variant','register-student')
@section('body_class','au-register-page au-register-student-page')
@section('art_title','Temukan dan ikuti event kampusmu.')
@push('styles')
<link rel="stylesheet" href="{{ asset('assets/css/auth.css') }}">
@endpush
@section('content')
<header class="au-registration-heading" data-au-stagger>
  <p class="au-registration-kicker">EVENTRA · MAHASISWA</p>
  <h1 class="au-display-title">Registrasi Mahasiswa</h1>
  <p>Buat akun untuk menemukan event dan aktivitas kampus yang sesuai minatmu.</p>
</header>

<nav class="au-stepper" aria-label="Langkah pendaftaran mahasiswa" data-au-stepper>
  <div class="au-stepper-item au-is-current" data-au-stepper-item>
    <button class="au-stepper-button" type="button" data-au-step-index="1" aria-current="step" aria-controls="au-student-step-1">
      <span class="au-stepper-marker"><span>1</span><i class="bi bi-check" aria-hidden="true"></i></span>
      <span class="au-stepper-label">Profil</span>
    </button>
    <span class="au-stepper-track" aria-hidden="true"></span>
  </div>
  <div class="au-stepper-item" data-au-stepper-item>
    <button class="au-stepper-button" type="button" data-au-step-index="2" disabled aria-controls="au-student-step-2">
      <span class="au-stepper-marker"><span>2</span><i class="bi bi-check" aria-hidden="true"></i></span>
      <span class="au-stepper-label">Akun & Konfirmasi</span>
    </button>
  </div>
</nav>

<form
  class="au-registration-form"
  method="post"
  action="{{ route('register.student.store') }}"
  novalidate
  data-au-registration
  data-au-registration-type="student"
>
  @csrf
  <p class="au-sr-only" role="status" aria-live="polite" data-au-step-announcement>Langkah 1 dari 2: Profil</p>

  <section class="au-step-panel" id="au-student-step-1" data-au-step-panel="1" aria-labelledby="au-student-heading-1">
    <header class="au-step-heading" data-au-stagger>
      <span class="au-step-eyebrow">01 / PROFIL</span>
      <h2 id="au-student-heading-1">Profil Mahasiswa</h2>
      <p>Gunakan data sesuai identitas dan kampus tempat Anda belajar.</p>
    </header>

    @if($campuses->isEmpty())
      <div class="alert alert-warning au-notice au-campus-unavailable" role="status" data-au-stagger>
        <i class="bi bi-info-circle" aria-hidden="true"></i>
        <span>Belum ada kampus yang disetujui. Silakan kembali lagi nanti.</span>
      </div>
    @endif

    @php($selectedCampus = $campuses->firstWhere('id', old('campus_id')))
    <div class="au-fields-grid">
      <div class="au-field-wide">
        <x-auth-field
          name="campus_id"
          label="Kampus"
          type="select"
          icon="bi-building"
          required
          :options="['' => '— Pilih kampus —'] + $campuses->pluck('name', 'id')->all()"
        />
      </div>
      <div class="au-field-wide">
        <x-auth-field name="name" label="Nama lengkap" icon="bi-person" required autocomplete="name" maxlength="255" />
      </div>
      <x-auth-field name="nim" label="NIM" icon="bi-person-vcard" required maxlength="50" />
      <x-auth-field name="study_program" label="Program studi" icon="bi-journal-bookmark" maxlength="150" />
      <x-auth-field
        name="username"
        label="Username"
        icon="bi-at"
        required
        autocomplete="username"
        minlength="3"
        maxlength="30"
        pattern="[A-Za-z0-9\-]{3,30}"
        hint="Gunakan 3–30 karakter huruf, angka, atau strip."
        data-au-username
      />
      <x-auth-field name="phone" label="Telepon" type="tel" icon="bi-telephone" autocomplete="tel" inputmode="tel" maxlength="20" hint="Format Indonesia +62 atau 08xx." data-au-phone />
      <div class="au-field-wide">
        <x-auth-field name="email" label="Email" type="email" icon="bi-envelope" required autocomplete="email" maxlength="255" />
      </div>
    </div>

    <div class="au-wizard-actions">
      <span class="au-action-spacer" aria-hidden="true"></span>
      <button class="btn btn-primary au-primary-action" type="button" data-au-next hidden>
        <span>Lanjutkan</span><i class="bi bi-arrow-right" aria-hidden="true"></i>
      </button>
    </div>
  </section>

  <section class="au-step-panel" id="au-student-step-2" data-au-step-panel="2" aria-labelledby="au-student-heading-2">
    <header class="au-step-heading" data-au-stagger>
      <span class="au-step-eyebrow">02 / AKUN</span>
      <h2 id="au-student-heading-2">Amankan akun</h2>
      <p>Pilih kata sandi yang kuat untuk menjaga akun EVENTRA Anda.</p>
    </header>
    <div class="au-fields-grid">
      <x-auth-field
        name="password"
        label="Kata sandi"
        type="password"
        icon="bi-lock"
        required
        autocomplete="new-password"
        minlength="8"
        hint="Minimal 8 karakter, terdiri dari huruf dan angka."
        :strength="true"
      />
      <x-auth-field
        name="password_confirmation"
        label="Konfirmasi kata sandi"
        type="password"
        icon="bi-lock"
        required
        autocomplete="new-password"
        minlength="8"
      />
    </div>

    <div class="au-review" data-au-stagger>
      <div class="au-review-heading">
        <div>
          <span class="au-step-eyebrow">RINGKASAN</span>
          <h3>Periksa data Anda</h3>
        </div>
        <i class="bi bi-shield-check" aria-hidden="true"></i>
      </div>
      <section class="au-review-group" data-au-review-group>
        <header>
          <h4>Profil Mahasiswa</h4>
          <button type="button" data-au-edit-step="1" hidden>Ubah</button>
        </header>
        <dl>
          <div><dt>Kampus</dt><dd data-au-summary-value="campus_id">{{ $selectedCampus?->name ?? 'Belum diisi' }}</dd></div>
          <div><dt>Nama lengkap</dt><dd data-au-summary-value="name">{{ old('name', 'Belum diisi') }}</dd></div>
          <div><dt>NIM</dt><dd data-au-summary-value="nim">{{ old('nim', 'Belum diisi') }}</dd></div>
          <div><dt>Program studi</dt><dd data-au-summary-value="study_program">{{ old('study_program', 'Belum diisi') }}</dd></div>
          <div><dt>Username</dt><dd data-au-summary-value="username">{{ old('username', 'Belum diisi') }}</dd></div>
          <div><dt>Telepon</dt><dd data-au-summary-value="phone">{{ old('phone', 'Belum diisi') }}</dd></div>
          <div><dt>Email</dt><dd data-au-summary-value="email">{{ old('email', 'Belum diisi') }}</dd></div>
        </dl>
      </section>
      <section class="au-review-group" data-au-review-group>
        <header>
          <h4>Akun</h4>
          <button type="button" data-au-edit-step="2" hidden>Ubah</button>
        </header>
        <dl>
          <div><dt>Kata sandi</dt><dd data-au-summary-value="password">Belum diisi</dd></div>
        </dl>
      </section>
    </div>

    <div class="au-wizard-actions">
      <button class="btn btn-ghost au-step-back" type="button" data-au-back hidden>
        <i class="bi bi-arrow-left" aria-hidden="true"></i> Kembali
      </button>
      <button class="btn btn-primary au-primary-action au-register-submit" type="submit" data-au-submit aria-busy="false">
        <span data-au-submit-label>Buat akun</span>
        <span class="au-spinner" data-au-spinner aria-hidden="true" hidden></span>
      </button>
    </div>
  </section>
</form>

<p class="au-registration-footnote" data-au-stagger>Sudah punya akun? <a href="{{ route('login') }}">Masuk ke EVENTRA</a></p>
@endsection
@push('scripts')
<script type="module" src="{{ asset('assets/js/auth.js') }}"></script>
@endpush
