@extends('layouts.public')
@section('title','Fasilitas Kampus')
@section('content')
@php
  $facilityPhotos = [
    'auditorium' => 'https://images.unsplash.com/photo-1517457373958-b7bdd4587205?auto=format&fit=crop&w=800&q=80',
    'aula' => 'https://images.unsplash.com/photo-1519167758481-83f550bb49b3?auto=format&fit=crop&w=800&q=80',
    'lapangan' => 'https://images.unsplash.com/photo-1526232761682-d26e03ac148e?auto=format&fit=crop&w=800&q=80',
    'ruang_kelas' => 'https://images.unsplash.com/photo-1580582932707-520aed937b7b?auto=format&fit=crop&w=800&q=80',
    'ruang_pertemuan' => 'https://images.unsplash.com/photo-1497366216548-37526070297c?auto=format&fit=crop&w=800&q=80',
    'ruang_seminar' => 'https://images.unsplash.com/photo-1531482615713-2afd69097998?auto=format&fit=crop&w=800&q=80',
  ];
  $defaultFacilityImage = asset('assets/img/facility-default.svg');
  $demoFacilityPhotos = [
    'facilities/facility-auditorium.svg',
    'facilities/facility-aula.svg',
    'facilities/facility-ruang.svg',
    'facilities/facility-lapangan.svg',
  ];
@endphp
<section class="facility-page-banner">
  <div class="container">
    <span class="facility-eyebrow"><i class="bi bi-buildings"></i> Ruang untuk setiap kegiatan</span>
    <h1>Fasilitas <span>Kampus</span></h1>
    <p>Aula, auditorium, ruang seminar, dan fasilitas lain yang dikelola kampus mitra EVENTRA.</p>
  </div>
</section>
<section class="facility-listing">
  <div class="container">
    @if($facilities->isEmpty())<div class="card"><x-empty icon="bi-building" text="Belum ada data fasilitas."/></div>@endif
    <div class="grid g3 facility-grid">
      @foreach($facilities as $f)
        @php
          $facilityImage = $f->photoUrl();
          if (!$f->photo || in_array($f->photo, $demoFacilityPhotos, true)) {
            $facilityImage = $facilityPhotos[$f->type] ?? $defaultFacilityImage;
          }
        @endphp
        <article class="facility-card">
          <div class="facility-media">
            <img src="{{ $facilityImage }}" data-image-fallback="{{ $defaultFacilityImage }}" alt="{{ $f->typeLabel() }} — {{ $f->name }}" loading="lazy" decoding="async">
            <span class="facility-kind"><i class="bi bi-grid-1x2"></i> {{ $f->typeLabel() }}</span>
            <span class="facility-status"><x-badge :status="$f->status"/></span>
          </div>
          <div class="facility-content">
            <h2>{{ $f->name }}</h2>
            <div class="facility-campus"><span class="facility-campus-mark"><i class="bi bi-building"></i></span>{{ $f->campus->name }}</div>
            @if($f->description)<p class="facility-description">{{ $f->description }}</p>@endif
            <div class="facility-details">
              <span><i class="bi bi-geo-alt"></i>{{ $f->location }}</span>
              <span><i class="bi bi-people"></i>Kapasitas {{ number_format($f->capacity) }} orang</span>
            </div>
          </div>
        </article>
      @endforeach
    </div>
    <div class="facility-pagination">{{ $facilities->links() }}</div>
  </div>
</section>
@endsection
