@props(['event', 'href' => null, 'stagger' => null])
@php
  $isListing = request()->routeIs('events.index');
  $eventHref = $href ?? route('events.show', $event);
  $listingPosters = [
    'seminar' => 'https://images.unsplash.com/photo-1540575467063-178a50c2df87?auto=format&fit=crop&w=800&q=80',
    'workshop' => 'https://images.unsplash.com/photo-1581291518857-4e27b48ff24e?auto=format&fit=crop&w=800&q=80',
    'kompetisi' => 'https://images.unsplash.com/photo-1516321318423-f06f85e504b3?auto=format&fit=crop&w=800&q=80',
    'festival' => 'https://images.unsplash.com/photo-1514525253161-7a46d19cd819?auto=format&fit=crop&w=800&q=80',
    'pameran' => 'https://images.unsplash.com/photo-1460661419201-fd4cecdf8a8b?auto=format&fit=crop&w=800&q=80',
  ];
  $posterFallbacks = [
    'seminar' => 'https://images.pexels.com/photos/2774556/pexels-photo-2774556.jpeg?auto=compress&cs=tinysrgb&w=900&q=80',
    'workshop' => 'https://images.unsplash.com/photo-1531482615713-2afd69097998?auto=format&fit=crop&w=600&q=80',
    'kompetisi' => 'https://images.pexels.com/photos/3861969/pexels-photo-3861969.jpeg?auto=compress&cs=tinysrgb&w=900&q=80',
    'festival' => 'https://images.unsplash.com/photo-1514525253161-7a46d19cd819?auto=format&fit=crop&w=600&q=80',
    'pameran' => 'https://images.unsplash.com/photo-1460661419201-fd4cecdf8a8b?auto=format&fit=crop&w=600&q=80',
  ];
  $defaultPoster = asset('assets/img/poster-default.svg');
  $posterUrl = $event->posterUrl();
  $isDemoPoster = $event->poster === 'posters/poster-'.$event->category->slug.'.svg';
  if ($isListing && (!$event->poster || $isDemoPoster)) {
    $posterUrl = $listingPosters[$event->category->slug] ?? $defaultPoster;
    foreach ([
      'Workshop UI/UX Design dengan Figma — ITC' => 'https://images.unsplash.com/photo-1542744173-8e7e53415bb0?auto=format&fit=crop&w=800&q=80',
      'Workshop UI/UX Design dengan Figma' => $listingPosters['workshop'],
      'Seminar Nasional Transformasi Digital Kampus' => $listingPosters['seminar'],
    ] as $title => $image) {
      if (str_starts_with($event->title, $title)) {
        $posterUrl = $image;
        break;
      }
    }
  } elseif (request()->routeIs('home') && (!$event->poster || $isDemoPoster)) {
    $posterUrl = $posterFallbacks[$event->category->slug] ?? $defaultPoster;
    foreach ([
      'Festival Budaya Nusantara' => $posterFallbacks['festival'],
      'Pameran Karya Mahasiswa Semester Ganjil' => 'https://images.unsplash.com/photo-1531403009284-440f080d1e12?auto=format&fit=crop&w=600&q=80',
    ] as $title => $image) {
      if (str_starts_with($event->title, $title)) {
        $posterUrl = $image;
        break;
      }
    }
  }
@endphp
<article class="card card-hover event-card{{ $isListing ? ' event-card-listing' : '' }}" @if($stagger !== null) style="--event-stagger-delay: {{ min((int) $stagger, 5) * 200 + 100 }}ms" @endif>
  <a class="event-media" href="{{ $eventHref }}">
    <img class="poster" src="{{ $posterUrl }}" data-image-fallback="{{ $defaultPoster }}" alt="Poster {{ $event->title }}" loading="lazy" decoding="async">
    @if($isListing)
    <span class="event-card-badges">
      <span class="chip"><i class="bi {{ $event->category->icon }}"></i> {{ $event->category->name }}</span>
      <x-badge :status="$event->status"/>
    </span>
    @else
    <span class="event-media-caption"><i class="bi bi-arrow-up-right"></i> Lihat event</span>
    @endif
  </a>
  <div class="body">
    @unless($isListing)
    <div class="flex between center"><span class="chip"><i class="bi {{ $event->category->icon }}"></i> {{ $event->category->name }}</span><x-badge :status="$event->status"/></div>
    @endunless
    <h4><a href="{{ $eventHref }}" style="color:inherit">{{ $event->title }}</a></h4>
    <div class="meta">
      <span><i class="bi bi-calendar-event"></i> {{ $event->event_date->translatedFormat('d M Y') }} · {{ substr($event->start_time,0,5) }}–{{ substr($event->end_time,0,5) }}</span>
      <span><i class="bi bi-geo-alt"></i> {{ $event->location }}</span>
      @if($event->relationLoaded('campus') && $event->campus)<span><i class="bi bi-building"></i> {{ $event->campus->name }}</span>@endif
    </div>
    <div class="foot"><small class="muted"><i class="bi bi-people"></i> Kuota {{ $event->quota }}</small>
      @if($isListing)
      <a class="event-card-action" href="{{ $eventHref }}" aria-label="Lihat detail: {{ $event->title }}"><i class="bi bi-arrow-up-right"></i></a>
      @else
      <a class="btn btn-soft btn-sm" href="{{ $eventHref }}">Lihat detail</a>
      @endif
    </div>
  </div>
</article>
