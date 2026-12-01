@php
    $description = \Illuminate\Support\Str::limit(strip_tags((string) $eventItem->description), 480);
    $statusLabel = $statusLabels[$eventItem->status] ?? ucfirst($eventItem->status);
    $eventHref = $eventItem->status === 'published' ? route('events.show', $eventItem) : '';
@endphp
<button
    type="button"
    class="pg-ev-event-open pg-ev-event-open--{{ $variant }}"
    data-pg-ev-open
    data-event-id="{{ $eventItem->id }}"
    data-event-title="{{ $eventItem->title }}"
    data-event-description="{{ $description }}"
    data-event-poster="{{ $eventItem->posterUrl() }}"
    data-event-category="{{ $eventItem->category?->name ?? 'Tanpa kategori' }}"
    data-event-category-icon="{{ $eventItem->category?->icon ?? 'bi-tag' }}"
    data-event-category-key="{{ $eventItem->category?->slug ?? 'other' }}"
    data-event-campus="{{ $eventItem->campus?->name ?? 'Kampus tidak tersedia' }}"
    data-event-location="{{ $eventItem->location }}"
    data-event-date="{{ $eventItem->event_date->format('Y-m-d') }}"
    data-event-date-label="{{ $eventItem->event_date->translatedFormat('l, d F Y') }}"
    data-event-start="{{ substr($eventItem->start_time, 0, 5) }}"
    data-event-end="{{ substr($eventItem->end_time, 0, 5) }}"
    data-event-participants="{{ $eventItem->participants }}"
    data-event-quota="{{ $eventItem->quota }}"
    data-event-status="{{ $eventItem->status }}"
    data-event-status-label="{{ $statusLabel }}"
    data-event-public-url="{{ $eventHref }}"
    @if($variant === 'source') tabindex="-1" hidden @endif
>
    {{ $eventItem->title }}
</button>
