@extends('layouts.auth')
@section('title','Registrasi Kampus')
@section('box','wide')
@section('auth_variant','register-campus')
@section('body_class','au-register-page au-register-campus-page')
@section('art_title','Daftarkan kampus Anda, mulai kelola event.')
@push('styles')
<link rel="stylesheet" href="{{ asset('assets/css/auth.css') }}">
@endpush
@section('content')
<header class="au-registration-heading" data-au-stagger>
  <p class="au-registration-kicker">EVENTRA · KAMPUS</p>
  <h1 class="au-display-title">Registrasi Kampus</h1>
  <p>Lengkapi profil kampus untuk mulai mengelola event dan fasilitas. Pendaftaran akan diverifikasi Super Admin; akun Admin Kampus aktif setelah disetujui.</p>
</header>

<nav class="au-stepper" aria-label="Langkah pendaftaran kampus" data-au-stepper>
  <div class="au-stepper-item au-is-current" data-au-stepper-item>
    <button class="au-stepper-button" type="button" data-au-step-index="1" aria-current="step" aria-controls="au-campus-step-1">
      <span class="au-stepper-marker"><span>1</span><i class="bi bi-check" aria-hidden="true"></i></span>
      <span class="au-stepper-label">Data Kampus</span>
    </button>
    <span class="au-stepper-track" aria-hidden="true"></span>
  </div>
  <div class="au-stepper-item" data-au-stepper-item>
    <button class="au-stepper-button" type="button" data-au-step-index="2" disabled aria-controls="au-campus-step-2">
      <span class="au-stepper-marker"><span>2</span><i class="bi bi-check" aria-hidden="true"></i></span>
      <span class="au-stepper-label">Penanggung Jawab</span>
    </button>
    <span class="au-stepper-track" aria-hidden="true"></span>
  </div>
  <div class="au-stepper-item" data-au-stepper-item>
    <button class="au-stepper-button" type="button" data-au-step-index="3" disabled aria-controls="au-campus-step-3">
      <span class="au-stepper-marker"><span>3</span><i class="bi bi-check" aria-hidden="true"></i></span>
      <span class="au-stepper-label">Dokumen & Konfirmasi</span>
    </button>
  </div>
</nav>

<form
  class="au-registration-form"
  method="post"
  action="{{ route('register.campus.store') }}"
  enctype="multipart/form-data"
  novalidate
  data-au-registration
  data-au-registration-type="campus"
>
  @csrf
  <p class="au-sr-only" role="status" aria-live="polite" data-au-step-announcement>Langkah 1 dari 3: Data Kampus</p>

  <section class="au-step-panel" id="au-campus-step-1" data-au-step-panel="1" aria-labelledby="au-campus-heading-1">
    <header class="au-step-heading" data-au-stagger>
      <span class="au-step-eyebrow">01 / PROFIL</span>
      <h2 id="au-campus-heading-1">Data Kampus</h2>
      <p>Informasi resmi yang akan ditampilkan pada profil kampus.</p>
    </header>
    <div class="au-fields-grid">
      <div class="au-field-wide">
        <x-auth-field name="name" label="Nama kampus" icon="bi-building" required autocomplete="organization" maxlength="255" placeholder="Universitas ..." />
      </div>
      <x-auth-field
        name="username"
        label="Username kampus"
        icon="bi-at"
        required
        autocomplete="username"
        minlength="3"
        maxlength="30"
        pattern="[A-Za-z0-9\-]{3,30}"
        hint="Huruf, angka, strip; 3–30 karakter. Dipakai untuk login."
        data-au-username
      />
      <x-auth-field
        name="city"
        label="Kota"
        icon="bi-geo-alt"
        required
        autocomplete="address-level2"
        maxlength="100"
        datalist="au-campus-cities"
        placeholder="Pilih atau ketik nama kota"
      />
      <datalist id="au-campus-cities">
        <option value="Bandung"></option>
        <option value="Denpasar"></option>
        <option value="Jakarta"></option>
        <option value="Makassar"></option>
        <option value="Malang"></option>
        <option value="Medan"></option>
        <option value="Semarang"></option>
        <option value="Surabaya"></option>
        <option value="Yogyakarta"></option>
      </datalist>
      <div class="au-field-wide">
        <x-auth-field name="address" label="Alamat" type="textarea" icon="bi-map" required autocomplete="address-line1" maxlength="1000" :rows="3" placeholder="Alamat lengkap kampus" />
      </div>
      <x-auth-field name="phone" label="Telepon" type="tel" icon="bi-telephone" autocomplete="tel" inputmode="tel" maxlength="20" hint="Format Indonesia +62 atau 08xx." data-au-phone />
      <x-auth-field name="email" label="Email resmi" type="email" icon="bi-envelope" required autocomplete="email" maxlength="255" placeholder="kontak@kampus.ac.id" />
    </div>
    <div class="au-wizard-actions">
      <span class="au-action-spacer" aria-hidden="true"></span>
      <button class="btn btn-primary au-primary-action" type="button" data-au-next hidden>
        <span>Lanjutkan</span><i class="bi bi-arrow-right" aria-hidden="true"></i>
      </button>
    </div>
  </section>

  <section class="au-step-panel" id="au-campus-step-2" data-au-step-panel="2" aria-labelledby="au-campus-heading-2">
    <header class="au-step-heading" data-au-stagger>
      <span class="au-step-eyebrow">02 / AKUN</span>
      <h2 id="au-campus-heading-2">Penanggung Jawab</h2>
      <p>Admin Kampus menjadi kontak utama dan pengelola akun institusi.</p>
    </header>
    <div class="au-fields-grid">
      <div class="au-field-wide">
        <x-auth-field name="responsible_person" label="Nama penanggung jawab (Admin Kampus)" icon="bi-person-badge" required autocomplete="name" maxlength="255" />
      </div>
      <x-auth-field
        name="password"
        label="Kata sandi akun admin"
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
    <div class="au-wizard-actions">
      <button class="btn btn-ghost au-step-back" type="button" data-au-back hidden>
        <i class="bi bi-arrow-left" aria-hidden="true"></i> Kembali
      </button>
      <button class="btn btn-primary au-primary-action" type="button" data-au-next hidden>
        <span>Lanjutkan</span><i class="bi bi-arrow-right" aria-hidden="true"></i>
      </button>
    </div>
  </section>

  <section class="au-step-panel" id="au-campus-step-3" data-au-step-panel="3" aria-labelledby="au-campus-heading-3">
    <header class="au-step-heading" data-au-stagger>
      <span class="au-step-eyebrow">03 / PENINJAUAN</span>
      <h2 id="au-campus-heading-3">Dokumen & Konfirmasi</h2>
      <p>Unggah dokumen identitas dan periksa kembali informasi sebelum dikirim.</p>
    </header>

    <div class="au-field au-file-field @if($errors->has('identity_document')) au-has-error @endif" data-au-field="identity_document" data-au-stagger>
      <label class="form-label" for="f-identity_document">Dokumen identitas kampus <span class="au-required-mark" aria-hidden="true">*</span></label>
      <label class="au-dropzone" for="f-identity_document" data-au-dropzone>
        <input
          class="au-file-input"
          id="f-identity_document"
          name="identity_document"
          type="file"
          accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png"
          required
          aria-invalid="{{ $errors->has('identity_document') ? 'true' : 'false' }}"
          aria-describedby="hint-identity_document error-identity_document client-error-identity_document"
          data-au-file
        >
        <span class="au-dropzone-icon"><i class="bi bi-cloud-arrow-up" aria-hidden="true"></i></span>
        <span class="au-dropzone-copy">
          <strong>Pilih dokumen atau seret ke sini</strong>
          <small>PDF, JPG, JPEG, atau PNG · Maksimal 2 MB</small>
        </span>
        <span class="au-dropzone-action">Pilih file</span>
      </label>
      <div class="au-file-preview" data-au-file-preview hidden>
        <span class="au-file-preview-icon" aria-hidden="true">
          <i class="bi bi-file-earmark" data-au-file-icon></i>
          <img alt="" data-au-file-thumbnail hidden>
        </span>
        <span class="au-file-preview-copy">
          <strong data-au-file-name></strong>
          <small data-au-file-size></small>
          <span class="au-file-progress" aria-hidden="true"><span data-au-file-progress></span></span>
          <small class="au-file-status" data-au-file-status>Siap diunggah</small>
        </span>
        <button class="au-file-remove" type="button" aria-label="Hapus dokumen" data-au-file-remove>
          <i class="bi bi-x-lg" aria-hidden="true"></i>
        </button>
      </div>
      <div class="au-help" id="hint-identity_document">PDF/JPG/PNG, maks. 2 MB (mis. SK pendirian atau surat tugas).</div>
      <div class="au-error" id="error-identity_document" role="alert" data-au-server-error @if(!$errors->has('identity_document')) hidden @endif>
        @if($errors->has('identity_document'))
          <i class="bi bi-exclamation-circle-fill" aria-hidden="true"></i>
          <span>{{ $errors->first('identity_document') }}</span>
        @endif
      </div>
      <div class="au-error" id="client-error-identity_document" role="alert" data-au-client-error hidden></div>
    </div>

    <div class="au-field au-agreement-field @if($errors->has('agree')) au-has-error @endif" data-au-field="agree" data-au-stagger>
      <label class="au-agreement" for="f-agree">
        <input
          id="f-agree"
          type="checkbox"
          name="agree"
          value="1"
          required
          {{ old('agree') ? 'checked' : '' }}
          aria-invalid="{{ $errors->has('agree') ? 'true' : 'false' }}"
          aria-describedby="error-agree client-error-agree"
          data-au-agree
        >
        <span>Saya menyatakan data yang diisi benar dan dapat dipertanggungjawabkan.</span>
      </label>
      <div class="au-error au-agreement-error" id="error-agree" role="alert" data-au-server-error @if(!$errors->has('agree')) hidden @endif>
        @if($errors->has('agree'))
          <i class="bi bi-exclamation-circle-fill" aria-hidden="true"></i>
          <span>{{ $errors->first('agree') }}</span>
        @endif
      </div>
      <div class="au-error au-agreement-error" id="client-error-agree" role="alert" data-au-client-error hidden></div>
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
          <h4>Data Kampus</h4>
          <button type="button" data-au-edit-step="1" hidden>Ubah</button>
        </header>
        <dl>
          <div><dt>Nama kampus</dt><dd data-au-summary-value="name">{{ old('name', 'Belum diisi') }}</dd></div>
          <div><dt>Username</dt><dd data-au-summary-value="username">{{ old('username', 'Belum diisi') }}</dd></div>
          <div><dt>Kota</dt><dd data-au-summary-value="city">{{ old('city', 'Belum diisi') }}</dd></div>
          <div><dt>Alamat</dt><dd data-au-summary-value="address">{{ old('address', 'Belum diisi') }}</dd></div>
          <div><dt>Telepon</dt><dd data-au-summary-value="phone">{{ old('phone', 'Belum diisi') }}</dd></div>
          <div><dt>Email resmi</dt><dd data-au-summary-value="email">{{ old('email', 'Belum diisi') }}</dd></div>
        </dl>
      </section>
      <section class="au-review-group" data-au-review-group>
        <header>
          <h4>Penanggung Jawab</h4>
          <button type="button" data-au-edit-step="2" hidden>Ubah</button>
        </header>
        <dl>
          <div><dt>Nama Admin Kampus</dt><dd data-au-summary-value="responsible_person">{{ old('responsible_person', 'Belum diisi') }}</dd></div>
          <div><dt>Akun admin</dt><dd data-au-summary-value="email">{{ old('email', 'Belum diisi') }}</dd></div>
          <div><dt>Kata sandi</dt><dd data-au-summary-value="password">Belum diisi</dd></div>
        </dl>
      </section>
      <section class="au-review-group" data-au-review-group>
        <header>
          <h4>Dokumen & Konfirmasi</h4>
          <button type="button" data-au-edit-step="3" hidden>Ubah</button>
        </header>
        <dl>
          <div><dt>Dokumen identitas</dt><dd data-au-summary-value="identity_document">Belum ada dokumen dipilih</dd></div>
          <div><dt>Persetujuan</dt><dd data-au-summary-value="agree">Belum disetujui</dd></div>
          <div><dt>Status pendaftaran</dt><dd>Menunggu verifikasi Super Admin</dd></div>
        </dl>
      </section>
    </div>

    <div class="au-wizard-actions">
      <button class="btn btn-ghost au-step-back" type="button" data-au-back hidden>
        <i class="bi bi-arrow-left" aria-hidden="true"></i> Kembali
      </button>
      <button class="btn btn-primary au-primary-action au-register-submit" type="submit" data-au-submit aria-busy="false">
        <span data-au-submit-label>Kirim pendaftaran</span>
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
