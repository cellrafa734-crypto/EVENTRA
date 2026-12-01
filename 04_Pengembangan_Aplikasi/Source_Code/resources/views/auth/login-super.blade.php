@extends('layouts.auth')
@section('title','Login Super Admin')
@section('art_title','Pusat kendali platform EVENTRA.')
@section('content')
<span class="chip mb-2"><i class="bi bi-shield-lock"></i> Khusus Super Admin</span>
<h1 style="font-size:30px">Login Super Admin</h1><p class="muted">Halaman ini hanya menerima akun Super Admin.</p>
@if($errors->has('login'))<div class="alert alert-danger"><i class="bi bi-exclamation-triangle"></i><div>{{ $errors->first('login') }}</div></div>@endif
<form method="post" action="{{ route('super.login.store') }}" novalidate>@csrf
  <div class="form-group"><label class="form-label" for="login">Email / Username</label><input class="form-control" id="login" name="login" value="{{ old('login') }}" required autofocus></div>
  <div class="form-group"><label class="form-label" for="password">Kata sandi</label><input class="form-control" type="password" id="password" name="password" required></div>
  <button class="btn btn-primary btn-block btn-lg">Masuk sebagai Super Admin</button>
</form>
<p class="small muted mt-3">Bukan Super Admin? <a href="{{ route('login') }}">Login umum</a></p>
@endsection
