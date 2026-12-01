@extends('layouts.auth')
@section('title','Lupa Kata Sandi')
@section('content')
<h1 style="font-size:30px">Lupa kata sandi?</h1><p class="muted">Masukkan email akun Anda. Kami akan mengirim tautan pengaturan ulang.</p>
@if(session('success'))<div class="alert alert-success"><i class="bi bi-check-circle"></i><div>{{ session('success') }}</div></div>@endif
<form method="post" action="{{ route('password.email') }}">@csrf
  <x-field name="email" label="Email" type="email" required/>
  <button class="btn btn-primary btn-block">Kirim tautan</button>
</form><p class="small mt-3"><a href="{{ route('login') }}">Kembali ke login</a></p>
@endsection
