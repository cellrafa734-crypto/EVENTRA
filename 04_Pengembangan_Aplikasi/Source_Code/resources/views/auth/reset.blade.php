@extends('layouts.auth')
@section('title','Atur Ulang Kata Sandi')
@section('content')
<h1 style="font-size:30px">Atur ulang kata sandi</h1>
<form method="post" action="{{ route('password.update') }}">@csrf<input type="hidden" name="token" value="{{ $token }}">
  <x-field name="email" label="Email" type="email" :value="$email" required/>
  <x-field name="password" label="Kata sandi baru" type="password" required hint="Minimal 8 karakter, kombinasi huruf dan angka."/>
  <x-field name="password_confirmation" label="Ulangi kata sandi" type="password" required/>
  <button class="btn btn-primary btn-block">Simpan kata sandi</button>
</form>
@endsection
