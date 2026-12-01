@extends('layouts.dashboard')
@section('title', $schedule ? 'Edit Jadwal' : 'Tambah Jadwal')
@section('content')
@php $pf = fn($k,$d=null) => $schedule?->{$k} ?? ($prefill[$k] ?? $d); @endphp
<div class="page-head"><div><a class="small" href="{{ route('admin.schedules.index') }}"><i class="bi bi-arrow-left"></i> Jadwal fasilitas</a><h1 style="margin-top:6px">{{ $schedule ? 'Edit Jadwal Fasilitas' : 'Tambah Jadwal Fasilitas' }}</h1></div></div>
<div class="card" style="max-width:760px"><form class="card-body" method="post" action="{{ $schedule ? route('admin.schedules.update',$schedule) : route('admin.schedules.store') }}" id="sf" novalidate>@csrf @if($schedule) @method('PUT') @endif
<div id="conflict" class="alert alert-danger" style="display:none"><i class="bi bi-exclamation-octagon"></i><div id="conflict-msg"></div></div>
<div id="free" class="alert alert-success" style="display:none"><i class="bi bi-check-circle"></i><div>Tidak ada benturan pada waktu tersebut.</div></div>
<x-field name="event_id" label="Hubungkan dengan event (opsional)" type="select" :value="$pf('event_id')" :options="['' => '— Tanpa event —'] + $events->mapWithKeys(fn($e)=>[$e->id => $e->title.' ('.$e->event_date->format('d M Y').')'])->all()"/>
<x-field name="title" label="Nama kegiatan" :value="$pf('title')" required/>
<x-field name="facility_id" label="Fasilitas" type="select" required :value="$pf('facility_id')" :options="['' => '— Pilih —'] + $facilities->mapWithKeys(fn($f)=>[$f->id => $f->name.' (kap. '.$f->capacity.')'])->all()"/>
<div class="form-row"><x-field name="use_date" label="Tanggal" type="date" :value="$schedule?->use_date?->format('Y-m-d') ?? ($prefill['use_date'] ?? null)" required/>
<div class="form-row" style="gap:12px"><x-field name="start_time" label="Mulai" type="time" :value="$schedule ? substr($schedule->start_time,0,5) : null" required/><x-field name="end_time" label="Selesai" type="time" :value="$schedule ? substr($schedule->end_time,0,5) : null" required/></div></div>
<x-field name="notes" label="Catatan" type="textarea" :rows="2" :value="$schedule?->notes"/>
<div class="flex gap-1" style="flex-wrap:wrap"><button class="btn btn-primary btn-lg">Simpan Jadwal</button><button type="button" class="btn btn-outline btn-lg" id="btn-check"><i class="bi bi-search"></i> Periksa benturan</button></div></form></div>
@endsection
@push('scripts')@php $eventsJson = json_encode($events->mapWithKeys(fn ($e) => [$e->id => ['t' => $e->title, 'd' => $e->event_date->format('Y-m-d'), 's' => substr($e->start_time, 0, 5), 'e' => substr($e->end_time, 0, 5)]])); @endphp<script>
(function(){const f=document.getElementById('sf'),box=document.getElementById('conflict'),msg=document.getElementById('conflict-msg'),ok=document.getElementById('free');
async function check(){const g=n=>f.elements[n].value; if(!g('facility_id')||!g('use_date')||!g('start_time')||!g('end_time'))return;
 const q=new URLSearchParams({facility_id:g('facility_id'),use_date:g('use_date'),start_time:g('start_time'),end_time:g('end_time'),ignore:'{{ $schedule?->id }}'});
 try{const r=await fetch('{{ route('admin.schedules.check') }}?'+q,{headers:{'Accept':'application/json'}});if(!r.ok){box.style.display=ok.style.display='none';return;}const d=await r.json();
 if(d.conflict){msg.innerHTML='<b>Benturan jadwal!</b> '+d.items.map(i=>i.title+' ('+i.start+'–'+i.end+')').join('; ');box.style.display='flex';ok.style.display='none'}else{box.style.display='none';ok.style.display='flex'}}catch(e){}}
['facility_id','use_date','start_time','end_time'].forEach(n=>f.elements[n].addEventListener('change',check));document.getElementById('btn-check').addEventListener('click',check);
const ev=f.elements['event_id'];const events={!! $eventsJson !!};
ev.addEventListener('change',()=>{const x=events[ev.value];if(!x)return;if(!f.elements['title'].value)f.elements['title'].value=x.t;f.elements['use_date'].value=x.d;f.elements['start_time'].value=x.s;f.elements['end_time'].value=x.e;check();});check();})();
</script>@endpush
