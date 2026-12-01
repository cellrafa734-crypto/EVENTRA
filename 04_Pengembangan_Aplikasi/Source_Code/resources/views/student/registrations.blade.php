@extends('layouts.student')
@section('title','Pendaftaran Saya')
@section('content')
<div class="page-head"><div><h1>Riwayat Pendaftaran</h1><p>Status dan tiket digital seluruh event yang Anda ikuti.</p></div></div>
<div class="tabs">@foreach([''=>'Semua','registered'=>'Registered','approved'=>'Approved','attended'=>'Attended','cancelled'=>'Cancelled'] as $k=>$l)<a class="{{ request('status','')===$k?'active':'' }}" href="{{ route('student.registrations.index', $k ? ['status'=>$k] : []) }}">{{ $l }} @if($k)<span class="chip" style="padding:0 8px">{{ $counts[$k] ?? 0 }}</span>@endif</a>@endforeach</div>
<div class="card"><div class="table-wrap"><table class="table"><thead><tr><th>Event</th><th>Jadwal</th><th>Kode Tiket</th><th>Status</th><th></th></tr></thead><tbody>
@forelse($regs as $r)<tr><td><div class="t-title"><a href="{{ route('student.events.show',$r->event) }}" style="color:inherit">{{ $r->event->title }}</a></div><div class="t-sub">{{ $r->event->category->name }}</div></td><td>{{ $r->event->event_date->translatedFormat('d M Y') }}<div class="t-sub">{{ substr($r->event->start_time,0,5) }} WIB</div></td><td><code>{{ $r->ticket_code }}</code></td><td><x-badge :status="$r->status" :label="$r->statusLabel()"/>@if($r->status==='cancelled' && $r->cancel_reason)<div class="t-sub">{{ \Illuminate\Support\Str::limit($r->cancel_reason,46) }}</div>@endif</td>
<td class="actions">@if($r->isTicketValid())<a class="btn btn-soft btn-sm" href="{{ route('student.registrations.ticket',$r) }}"><i class="bi bi-ticket-perforated"></i> Tiket</a>@endif
@if(in_array($r->status,['registered','approved']))<form method="post" action="{{ route('student.registrations.cancel',$r) }}">@csrf<button class="btn btn-soft-danger btn-sm" data-confirm="Batalkan pendaftaran ini?">Batalkan</button></form>@endif</td></tr>
@empty<tr><td colspan="5"><x-empty icon="bi-ticket-perforated" text="Anda belum mendaftar event apa pun."><a class="btn btn-primary mt-2" href="{{ route('student.events.index') }}">Cari event</a></x-empty></td></tr>@endforelse</tbody></table></div>{{ $regs->links() }}</div>
@if($errors->has('registration'))<div class="alert alert-danger mt-2">{{ $errors->first('registration') }}</div>@endif
@endsection
