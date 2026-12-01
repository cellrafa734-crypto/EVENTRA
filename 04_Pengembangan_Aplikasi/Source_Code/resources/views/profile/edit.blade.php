@extends(auth()->user()->isMahasiswa() ? 'layouts.student' : 'layouts.dashboard')
@section('title','Profil & Pengaturan')
@section('content')
<div class="page-head"><div><h1>Profil &amp; Pengaturan Akun</h1><p>Perbarui data diri dan kata sandi Anda.</p></div></div>
<div class="grid g2">
  <div class="card"><div class="card-head"><h3>Data Profil</h3></div><form class="card-body" method="post" action="{{ route('profile.update') }}">@csrf @method('PUT')
    <div class="flex center gap-2 mb-2"><span class="avatar" style="width:56px;height:56px;font-size:20px">{{ $user->initials() }}</span><div><b>{{ $user->name }}</b><div class="muted small">{{ $user->roleLabel() }}@if($user->campus) · {{ $user->campus->name }}@endif · &#64;{{ $user->username }}</div></div></div>
    <x-field name="name" label="Nama lengkap" :value="$user->name" required/>
    <x-field name="email" label="Email" type="email" :value="$user->email" required/>
    <x-field name="phone" label="Telepon" :value="$user->phone"/>
    @if($user->isMahasiswa())<div class="form-group"><label class="form-label">NIM</label><input class="form-control" value="{{ $user->nim }}" disabled></div><x-field name="study_program" label="Program studi" :value="$user->study_program"/>@endif
    <button class="btn btn-primary"><i class="bi bi-check2"></i> Simpan perubahan</button></form></div>
  <div class="card"><div class="card-head"><h3>Ubah Kata Sandi</h3></div><form class="card-body" method="post" action="{{ route('profile.password') }}">@csrf @method('PUT')
    <x-field name="current_password" label="Kata sandi saat ini" type="password" required/>
    <x-field name="password" label="Kata sandi baru" type="password" required hint="Min. 8 karakter, huruf & angka."/>
    <x-field name="password_confirmation" label="Ulangi kata sandi baru" type="password" required/>
    <button class="btn btn-primary"><i class="bi bi-key"></i> Ubah kata sandi</button></form></div>
</div>
@endsection
