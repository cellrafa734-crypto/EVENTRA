@extends('layouts.public')
@section('title','Tentang')
@section('content')
<section class="about-hero">
  <div class="container">
    <span class="about-eyebrow"><i class="bi bi-stars"></i> Platform Ekosistem Kampus</span>
    <h1>Tentang <span>EVENTRA</span></h1>
    <p>Event Management &amp; Campus Facility Platform — satu platform terpusat untuk event dan fasilitas kampus.</p>
  </div>
</section>
<section class="about-content">
  <div class="container">
    <div class="about-bento">
      <article class="about-glass about-story">
        <span class="about-kicker">01 / Platform</span>
        <h2>Ruang bersama untuk ide dan kegiatan kampus.</h2>
        <p>EVENTRA membantu perguruan tinggi mengelola kegiatan kampus, pendaftaran peserta, informasi event, penjadwalan, serta fasilitas pendukung dalam satu pengalaman web yang terhubung.</p>
        <p class="mb-0">Beberapa kampus dapat memakai platform yang sama dengan data dan operasional yang tetap terpisah sesuai kampus masing-masing.</p>
        <div class="about-pill-row"><span><i class="bi bi-calendar2-event"></i> Event</span><span><i class="bi bi-building"></i> Fasilitas</span><span><i class="bi bi-ticket-perforated"></i> Tiket digital</span></div>
      </article>

      <section class="about-glass about-partners" aria-labelledby="aboutPartnersTitle">
        <div class="about-section-heading"><div><span class="about-kicker">02 / Jaringan</span><h2 id="aboutPartnersTitle">Kampus mitra</h2></div><i class="bi bi-globe2"></i></div>
        <p class="about-section-copy">Bertumbuh bersama kampus yang telah terverifikasi.</p>
        <div class="partner-list">
          @forelse($campuses as $index => $c)
          <article class="partner-card {{ $index % 2 === 0 ? 'campus-violet' : 'campus-cyan' }}">
            <span class="partner-avatar">{{ strtoupper(substr($c->name,0,1)) }}</span>
            <div class="partner-copy"><h3>{{ $c->name }}</h3><span>{{ $c->city }}</span></div>
            <span class="partner-verified"><i class="bi bi-patch-check-fill"></i><span>Terverifikasi</span></span>
          </article>
          @empty<x-empty icon="bi-building" text="Belum ada kampus mitra."/>@endforelse
        </div>
      </section>

      <section class="about-glass about-roles" aria-labelledby="aboutRolesTitle">
        <div class="about-section-heading"><div><span class="about-kicker">03 / Akses</span><h2 id="aboutRolesTitle">Tiga peran, satu ekosistem</h2></div><i class="bi bi-diagram-3"></i></div>
        <div class="about-role-grid">
          @foreach([
            ['bi-shield-check','Super Admin','Memverifikasi kampus, mengelola kategori global, dan memantau platform.'],
            ['bi-buildings','Admin Kampus','Mengelola event, peserta, fasilitas, dan jadwal kampus.'],
            ['bi-mortarboard','Mahasiswa','Menemukan event, mendaftar, dan mengakses tiket digital.'],
          ] as [$icon,$role,$description])
          <article class="about-role-card">
            <span class="about-role-icon"><i class="bi {{ $icon }}"></i></span>
            <div><h3>{{ $role }}</h3><p>{{ $description }}</p></div>
            <i class="bi bi-arrow-up-right about-role-arrow"></i>
          </article>
          @endforeach
        </div>
      </section>

      <aside class="about-credit">
        <span class="about-credit-icon"><i class="bi bi-journal-check"></i></span>
        <div><span class="about-kicker">Kredit proyek</span><p>Rancang Bangun Sistem Informasi Pengelolaan Kegiatan dan Fasilitas Pendukung Event Kampus Berbasis Web dengan Pendekatan UI/UX.</p></div>
        <span class="about-credit-mark">EVENTRA</span>
      </aside>
    </div>
  </div>
</section>
@endsection
