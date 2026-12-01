@extends('layouts.dashboard')
@section('title','Profil Kampus')
@section('content')
<div class="page-head"><div><h1>Profil Kampus</h1><p>Data identitas kampus Anda.</p></div></div>
<div class="card" style="max-width:760px"><form class="card-body" method="post" action="{{ route('admin.campus.update') }}">@csrf @method('PUT')
<x-field name="name" label="Nama kampus" :value="$campus->name" required/>
<div class="form-row"><div class="form-group"><label class="form-label">Username</label><input class="form-control" value="{{ $campus->username }}" disabled></div><div class="form-group"><label class="form-label">Email</label><input class="form-control" value="{{ $campus->email }}" disabled></div></div>
<div class="form-row"><x-field name="city" label="Kota" :value="$campus->city" required/><x-field name="phone" label="Telepon" :value="$campus->phone"/></div>
<x-field name="address" label="Alamat" type="textarea" :rows="3" :value="$campus->address" required/><x-field name="responsible_person" label="Penanggung jawab" :value="$campus->responsible_person" required/>
<p class="small muted">Status: <x-badge :status="$campus->status"/></p><button class="btn btn-primary">Simpan</button></form></div>
@endsection
