@extends('layouts.dashboard')

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/css/pages/events.css') }}">
@endpush

@push('scripts')
    <script type="module" src="{{ asset('assets/js/pages/events.js') }}"></script>
@endpush

@section('title', 'Seluruh Event')

@section('content')
@php
    $selectedCampus = $campuses->first(fn ($campus) => (string) $campus->id === (string) request('campus', ''));
    $selectedCategory = $categories->first(fn ($category) => (string) $category->id === (string) request('category', ''));
    $hasFilters = request()->filled('q') || request()->filled('campus') || request()->filled('category')
        || request()->filled('status') || $dateFilters['from'] || $dateFilters['to'];
    $initialsFor = static function (?string $value): string {
        return collect(preg_split('/\s+/', trim((string) $value)) ?: [])
            ->filter()
            ->take(2)
            ->map(fn ($word) => mb_strtoupper(mb_substr($word, 0, 1)))
            ->implode('');
    };
    $eventDataFor = static fn ($event) => [
        'title' => $event->title,
        'description' => \Illuminate\Support\Str::limit(strip_tags((string) $event->description), 480),
        'poster' => $event->posterUrl(),
        'category' => $event->category?->name ?? 'Tanpa kategori',
        'category-icon' => $event->category?->icon ?? 'bi-tag',
        'category-key' => $event->category?->slug ?? 'other',
        'campus' => $event->campus?->name ?? 'Kampus tidak tersedia',
        'location' => $event->location,
        'date' => $event->event_date->format('Y-m-d'),
        'date-label' => $event->event_date->translatedFormat('l, d F Y'),
        'start' => substr($event->start_time, 0, 5),
        'end' => substr($event->end_time, 0, 5),
        'participants' => $event->participants,
        'quota' => $event->quota,
        'status' => $event->status,
        'status-label' => $statusLabels[$event->status] ?? ucfirst($event->status),
        'public-url' => $event->status === 'published' ? route('events.show', $event) : '',
    ];
    $eventTabs = [
        ['key' => '', 'label' => 'Semua', 'count' => $summary['total']],
        ...collect($statusLabels)->map(fn ($label, $key) => [
            'key' => $key,
            'label' => $label,
            'count' => (int) $statusCounts->get($key, 0),
        ])->values()->all(),
    ];
    $selectedStatus = (string) request('status', '');
    $pageQuery = request()->except(['page', 'export']);
    $previousCalendarMonth = $calendarMonth->copy()->subMonth()->format('Y-m');
    $nextCalendarMonth = $calendarMonth->copy()->addMonth()->format('Y-m');
@endphp

<div class="pg-ev-page">
    <header class="pg-ev-header">
        <div class="pg-ev-heading">
            <p class="pg-ev-eyebrow"><span aria-hidden="true"></span> PEMANTAUAN LINTAS KAMPUS</p>
            <h1>Seluruh Event</h1>
            <p>Ikhtisar terkurasi seluruh agenda kampus, tanpa mengubah data sumber.</p>
            <span class="pg-ev-readonly"><i class="bi bi-lock" aria-hidden="true"></i> Hanya baca</span>
        </div>
        <a class="pg-ev-export" href="{{ route('super.events.index', array_merge(request()->except(['page', 'export']), ['export' => 'csv'])) }}">
            <i class="bi bi-download" aria-hidden="true"></i>
            <span>Ekspor hasil filter <small>CSV · UTF-8</small></span>
            <i class="bi bi-arrow-up-right" aria-hidden="true"></i>
        </a>
    </header>

    <section class="pg-ev-summary" aria-label="Ringkasan seluruh event">
        <article class="pg-ev-summary-card">
            <span class="pg-ev-summary-icon pg-ev-summary-icon--violet"><i class="bi bi-calendar2-event" aria-hidden="true"></i></span>
            <span><small>Total event</small><strong data-pg-ev-count="{{ $summary['total'] }}">{{ number_format($summary['total'], 0, ',', '.') }}</strong></span>
            <i class="pg-ev-summary-glow" aria-hidden="true"></i>
        </article>
        <article class="pg-ev-summary-card">
            <span class="pg-ev-summary-icon pg-ev-summary-icon--violet"><i class="bi bi-broadcast" aria-hidden="true"></i></span>
            <span><small>Published</small><strong data-pg-ev-count="{{ $summary['published'] }}">{{ number_format($summary['published'], 0, ',', '.') }}</strong></span>
            <i class="pg-ev-summary-glow" aria-hidden="true"></i>
        </article>
        <article class="pg-ev-summary-card">
            <span class="pg-ev-summary-icon pg-ev-summary-icon--cyan"><i class="bi bi-lightning-charge" aria-hidden="true"></i></span>
            <span><small>Berlangsung bulan ini</small><strong data-pg-ev-count="{{ $summary['ongoing_this_month'] }}">{{ number_format($summary['ongoing_this_month'], 0, ',', '.') }}</strong></span>
            <i class="pg-ev-summary-glow" aria-hidden="true"></i>
        </article>
        <article class="pg-ev-summary-card">
            <span class="pg-ev-summary-icon pg-ev-summary-icon--amber"><i class="bi bi-ticket-perforated" aria-hidden="true"></i></span>
            <span><small>Rata-rata keterisian</small><strong data-pg-ev-count="{{ $summary['occupancy'] }}" data-pg-ev-suffix="%">{{ number_format($summary['occupancy'], 0, ',', '.') }}%</strong></span>
            <i class="pg-ev-summary-glow" aria-hidden="true"></i>
        </article>
    </section>

    <nav class="pg-ev-status-tabs" role="tablist" aria-label="Filter status event" data-pg-ev-tabs>
        <span class="pg-ev-tab-indicator" aria-hidden="true"></span>
        @foreach($eventTabs as $tab)
            @php
                $tabQuery = $pageQuery;
                if ($tab['key'] !== '') $tabQuery['status'] = $tab['key'];
                else unset($tabQuery['status']);
            @endphp
            <a class="pg-ev-tab {{ $selectedStatus === $tab['key'] ? 'is-active' : '' }}"
               href="{{ route('super.events.index', $tabQuery) }}"
               role="tab"
               aria-selected="{{ $selectedStatus === $tab['key'] ? 'true' : 'false' }}"
               aria-controls="pg-ev-results"
               data-pg-ev-tab="{{ $tab['key'] }}">
                <span>{{ $tab['label'] }}</span><strong>{{ number_format($tab['count'], 0, ',', '.') }}</strong>
            </a>
        @endforeach
    </nav>

    <form class="pg-ev-filter-bar" method="get" action="{{ route('super.events.index') }}" data-pg-ev-filter-form>
        <input type="hidden" name="status" value="{{ $selectedStatus }}" data-pg-ev-status>
        <input type="hidden" name="calendar_month" value="{{ $calendarMonth->format('Y-m') }}" data-pg-ev-calendar-month>
        <label class="pg-ev-search">
            <i class="bi bi-search" aria-hidden="true"></i>
            <span class="pg-ev-visually-hidden">Cari judul event</span>
            <input type="search" name="q" value="{{ request('q') }}" placeholder="Cari judul event…" autocomplete="off" data-pg-ev-search>
            <kbd>↵</kbd>
        </label>

        <div class="pg-ev-filter-select" data-pg-ev-select data-select-label="Kampus">
            <label id="pg-ev-campus-label" class="pg-ev-visually-hidden" for="pg-ev-campus">Kampus</label>
            <select id="pg-ev-campus" name="campus" data-pg-ev-native-select>
                <option value="">Semua kampus</option>
                @foreach($campuses as $campus)
                    <option value="{{ $campus->id }}" @selected((string) request('campus', '') === (string) $campus->id)>{{ $campus->name }}</option>
                @endforeach
            </select>
            <button class="pg-ev-select-trigger" type="button" aria-labelledby="pg-ev-campus-label pg-ev-campus-value" aria-expanded="false" aria-haspopup="listbox" aria-controls="pg-ev-campus-options" hidden data-pg-ev-select-trigger>
                <i class="bi bi-buildings" aria-hidden="true"></i><span id="pg-ev-campus-value" data-pg-ev-select-value>Semua kampus</span><i class="bi bi-chevron-down" aria-hidden="true"></i>
            </button>
            <div class="pg-ev-select-panel" hidden data-pg-ev-select-panel>
                <label class="pg-ev-select-search"><i class="bi bi-search" aria-hidden="true"></i><input type="search" placeholder="Cari kampus…" aria-label="Cari kampus" data-pg-ev-select-search></label>
                <div id="pg-ev-campus-options" class="pg-ev-select-options" role="listbox" aria-label="Pilih kampus" data-pg-ev-select-options>
                    <button type="button" role="option" aria-selected="{{ request('campus', '') === '' ? 'true' : 'false' }}" data-pg-ev-select-option data-value="">Semua kampus</button>
                    @foreach($campuses as $campus)
                        <button type="button" role="option" aria-selected="{{ (string) request('campus', '') === (string) $campus->id ? 'true' : 'false' }}" data-pg-ev-select-option data-value="{{ $campus->id }}">{{ $campus->name }}</button>
                    @endforeach
                </div>
                <p class="pg-ev-select-empty" hidden data-pg-ev-select-empty>Tidak ada hasil.</p>
            </div>
        </div>

        <div class="pg-ev-filter-select" data-pg-ev-select data-select-label="Kategori">
            <label id="pg-ev-category-label" class="pg-ev-visually-hidden" for="pg-ev-category">Kategori</label>
            <select id="pg-ev-category" name="category" data-pg-ev-native-select>
                <option value="">Semua kategori</option>
                @foreach($categories as $category)
                    <option value="{{ $category->id }}" @selected((string) request('category', '') === (string) $category->id)>{{ $category->name }}</option>
                @endforeach
            </select>
            <button class="pg-ev-select-trigger" type="button" aria-labelledby="pg-ev-category-label pg-ev-category-value" aria-expanded="false" aria-haspopup="listbox" aria-controls="pg-ev-category-options" hidden data-pg-ev-select-trigger>
                <i class="bi bi-grid" aria-hidden="true"></i><span id="pg-ev-category-value" data-pg-ev-select-value>Semua kategori</span><i class="bi bi-chevron-down" aria-hidden="true"></i>
            </button>
            <div class="pg-ev-select-panel" hidden data-pg-ev-select-panel>
                <label class="pg-ev-select-search"><i class="bi bi-search" aria-hidden="true"></i><input type="search" placeholder="Cari kategori…" aria-label="Cari kategori" data-pg-ev-select-search></label>
                <div id="pg-ev-category-options" class="pg-ev-select-options" role="listbox" aria-label="Pilih kategori" data-pg-ev-select-options>
                    <button type="button" role="option" aria-selected="{{ request('category', '') === '' ? 'true' : 'false' }}" data-pg-ev-select-option data-value="">Semua kategori</button>
                    @foreach($categories as $category)
                        <button type="button" role="option" aria-selected="{{ (string) request('category', '') === (string) $category->id ? 'true' : 'false' }}" data-pg-ev-select-option data-value="{{ $category->id }}">{{ $category->name }}</button>
                    @endforeach
                </div>
                <p class="pg-ev-select-empty" hidden data-pg-ev-select-empty>Tidak ada hasil.</p>
            </div>
        </div>

        <label class="pg-ev-date-filter">
            <span>Dari</span><input type="date" name="from" value="{{ $dateFilters['from'] }}" aria-label="Tanggal mulai">
        </label>
        <label class="pg-ev-date-filter">
            <span>Sampai</span><input type="date" name="to" value="{{ $dateFilters['to'] }}" aria-label="Tanggal akhir">
        </label>
        <button class="pg-ev-filter-submit" type="submit"><i class="bi bi-sliders" aria-hidden="true"></i><span>Terapkan</span></button>
        @if($hasFilters)
            <a class="pg-ev-reset" href="{{ route('super.events.index') }}"><i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i><span>Reset</span></a>
        @endif
    </form>

    @if($hasFilters)
        <div class="pg-ev-filter-chips" aria-label="Filter aktif">
            @if(request()->filled('q'))
                <button type="button" data-pg-ev-clear-filter="q"><span>Pencarian: {{ request('q') }}</span><i class="bi bi-x-lg" aria-hidden="true"></i><span class="pg-ev-visually-hidden">Hapus pencarian</span></button>
            @endif
            @if(request()->filled('campus') && $selectedCampus)
                <button type="button" data-pg-ev-clear-filter="campus"><span>Kampus: {{ $selectedCampus->name }}</span><i class="bi bi-x-lg" aria-hidden="true"></i><span class="pg-ev-visually-hidden">Hapus filter kampus</span></button>
            @endif
            @if(request()->filled('category') && $selectedCategory)
                <button type="button" data-pg-ev-clear-filter="category"><span>Kategori: {{ $selectedCategory->name }}</span><i class="bi bi-x-lg" aria-hidden="true"></i><span class="pg-ev-visually-hidden">Hapus filter kategori</span></button>
            @endif
            @if($selectedStatus !== '' && isset($statusLabels[$selectedStatus]))
                <button type="button" data-pg-ev-clear-filter="status"><span>Status: {{ $statusLabels[$selectedStatus] }}</span><i class="bi bi-x-lg" aria-hidden="true"></i><span class="pg-ev-visually-hidden">Hapus filter status</span></button>
            @endif
            @if($dateFilters['from'])
                <button type="button" data-pg-ev-clear-filter="from"><span>Dari: {{ \Carbon\Carbon::parse($dateFilters['from'])->translatedFormat('d M Y') }}</span><i class="bi bi-x-lg" aria-hidden="true"></i><span class="pg-ev-visually-hidden">Hapus tanggal mulai</span></button>
            @endif
            @if($dateFilters['to'])
                <button type="button" data-pg-ev-clear-filter="to"><span>Sampai: {{ \Carbon\Carbon::parse($dateFilters['to'])->translatedFormat('d M Y') }}</span><i class="bi bi-x-lg" aria-hidden="true"></i><span class="pg-ev-visually-hidden">Hapus tanggal akhir</span></button>
            @endif
        </div>
    @endif

    <section class="pg-ev-results" id="pg-ev-results" aria-label="Hasil pemantauan event">
        <div class="pg-ev-results-head">
            <div><h2>Direktori event</h2><p>{{ number_format($events->total(), 0, ',', '.') }} event ditemukan</p></div>
            <div class="pg-ev-view-switch" role="group" aria-label="Tampilan hasil">
                <button type="button" data-pg-ev-view="table" aria-pressed="true" aria-label="Tampilan tabel" title="Tabel"><i class="bi bi-list-ul" aria-hidden="true"></i><span>Tabel</span></button>
                <button type="button" data-pg-ev-view="calendar" aria-pressed="false" aria-label="Tampilan kalender" title="Kalender"><i class="bi bi-calendar3" aria-hidden="true"></i><span>Kalender</span></button>
                <button type="button" data-pg-ev-view="cards" aria-pressed="false" aria-label="Tampilan kartu" title="Kartu"><i class="bi bi-grid" aria-hidden="true"></i><span>Kartu</span></button>
            </div>
        </div>
        <div class="pg-ev-mobile-sort" aria-label="Urutkan event">
            <span>Urutkan</span>
            <button type="button" data-pg-ev-sort="date" aria-sort="descending">Tanggal</button>
            <button type="button" data-pg-ev-sort="quota" aria-sort="none">Kuota terisi</button>
        </div>

        <div class="pg-ev-view-panel" data-pg-ev-view-panel="table">
            @if($events->isEmpty())
                <div class="pg-ev-empty">
                    <span><i class="bi bi-calendar2-x" aria-hidden="true"></i></span>
                    <h3>{{ $hasFilters ? 'Tidak ada hasil yang cocok' : 'Belum ada event' }}</h3>
                    <p>{{ $hasFilters ? 'Coba hapus beberapa filter atau reset seluruh pencarian.' : 'Event lintas kampus akan muncul di sini.' }}</p>
                    @if($hasFilters)<a class="pg-ev-empty-action" href="{{ route('super.events.index') }}">Hapus filter</a>@endif
                </div>
            @else
                <div class="pg-ev-table-wrap">
                    <table class="pg-ev-table">
                        <thead>
                            <tr>
                                <th scope="col">Event</th>
                                <th scope="col">Kampus</th>
                                <th scope="col"><button type="button" class="pg-ev-sort" data-pg-ev-sort="date" aria-sort="descending">Tanggal <i class="bi bi-arrow-down-up" aria-hidden="true"></i></button></th>
                                <th scope="col"><button type="button" class="pg-ev-sort" data-pg-ev-sort="quota" aria-sort="none">Kuota terisi <i class="bi bi-arrow-down-up" aria-hidden="true"></i></button></th>
                                <th scope="col">Status</th>
                            </tr>
                        </thead>
                        <tbody data-pg-ev-table-body>
                            @foreach($events as $event)
                                @php
                                    $eventInitials = $initialsFor($event->campus?->name);
                                    $filledPercent = min(100, (int) round($event->participants / max(1, $event->quota) * 100));
                                    $seatTone = $filledPercent >= 100 ? 'is-full' : ($filledPercent >= 85 ? 'is-near-full' : '');
                                @endphp
                                <tr class="pg-ev-row" data-pg-ev-row data-sort-date="{{ $event->event_date->format('Y-m-d') }}" data-sort-quota="{{ $filledPercent }}"
                                    @foreach($eventDataFor($event) as $key => $value)
                                        data-event-{{ $key }}="{{ $value }}"
                                    @endforeach
                                >
                                    <td data-label="Event">
                                        <div class="pg-ev-event-identity">
                                            <img src="{{ $event->posterUrl() }}" data-image-fallback="{{ asset('assets/img/poster-default.svg') }}" alt="" loading="lazy" decoding="async">
                                            <span>
                                                @include('super.partials.event-monitor-trigger', ['eventItem' => $event, 'variant' => 'table', 'statusLabels' => $statusLabels])
                                                <span class="pg-ev-event-subline">
                                                    <span class="pg-ev-category-chip" data-pg-ev-category-color="{{ $event->category?->slug ?? 'other' }}"><i class="bi {{ $event->category?->icon ?? 'bi-tag' }}" aria-hidden="true"></i>{{ $event->category?->name ?? 'Tanpa kategori' }}</span>
                                                    <small><i class="bi bi-geo-alt" aria-hidden="true"></i>{{ $event->location }}</small>
                                                </span>
                                            </span>
                                        </div>
                                    </td>
                                    <td data-label="Kampus">
                                        <span class="pg-ev-campus-chip"><span data-pg-ev-campus-avatar="{{ $event->campus?->name ?? '' }}">{{ $eventInitials ?: '—' }}</span>{{ $event->campus?->name ?? 'Kampus tidak tersedia' }}</span>
                                    </td>
                                    <td data-label="Tanggal">
                                        <span class="pg-ev-date-cell"><strong>{{ $event->event_date->translatedFormat('d M') }}</strong><small>{{ $event->event_date->translatedFormat('D') }}</small></span>
                                    </td>
                                    <td data-label="Kuota terisi">
                                        <span class="pg-ev-seat {{ $seatTone }}" data-pg-ev-seat data-seat-percent="{{ $filledPercent }}">
                                            <span class="pg-ev-seat-track"><i data-pg-ev-seat-fill></i></span>
                                            <span class="pg-ev-seat-count"><strong>{{ number_format($event->participants, 0, ',', '.') }}</strong><span>/</span>{{ number_format($event->quota, 0, ',', '.') }}</span>
                                        </span>
                                    </td>
                                    <td data-label="Status"><span class="pg-ev-status"><x-badge :status="$event->status" :label="$statusLabels[$event->status] ?? ucfirst($event->status)"/></span></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        <div class="pg-ev-view-panel" data-pg-ev-view-panel="calendar" hidden>
            <div class="pg-ev-calendar">
                <header class="pg-ev-calendar-header">
                    <div><p class="pg-ev-eyebrow">JADWAL BULANAN</p><h3 data-pg-ev-calendar-title>{{ $calendarMonth->translatedFormat('F Y') }}</h3></div>
                    <div class="pg-ev-calendar-nav">
                        <a href="{{ route('super.events.index', array_merge(request()->except(['page', 'export', 'calendar_month']), ['calendar_month' => $previousCalendarMonth])) }}" aria-label="Bulan sebelumnya"><i class="bi bi-chevron-left" aria-hidden="true"></i></a>
                        <a href="{{ route('super.events.index', array_merge(request()->except(['page', 'export', 'calendar_month']), ['calendar_month' => now()->format('Y-m')])) }}">Hari ini</a>
                        <a href="{{ route('super.events.index', array_merge(request()->except(['page', 'export', 'calendar_month']), ['calendar_month' => $nextCalendarMonth])) }}" aria-label="Bulan berikutnya"><i class="bi bi-chevron-right" aria-hidden="true"></i></a>
                    </div>
                </header>
                <div class="pg-ev-calendar-weekdays" aria-hidden="true">
                    @foreach(['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'] as $weekday)<span>{{ $weekday }}</span>@endforeach
                </div>
                <div class="pg-ev-calendar-grid" data-pg-ev-calendar-grid aria-label="Kalender event"></div>
                <div class="pg-ev-agenda" data-pg-ev-agenda></div>
                <div class="pg-ev-calendar-empty" data-pg-ev-calendar-empty hidden>Tidak ada event pada bulan ini.</div>
            </div>
        </div>

        <div class="pg-ev-view-panel" data-pg-ev-view-panel="cards" hidden>
            @if($events->isEmpty())
                <div class="pg-ev-empty">
                    <span><i class="bi bi-calendar2-x" aria-hidden="true"></i></span>
                    <h3>{{ $hasFilters ? 'Tidak ada hasil yang cocok' : 'Belum ada event' }}</h3>
                    <p>{{ $hasFilters ? 'Coba hapus beberapa filter atau reset seluruh pencarian.' : 'Event lintas kampus akan muncul di sini.' }}</p>
                    @if($hasFilters)<a class="pg-ev-empty-action" href="{{ route('super.events.index') }}">Hapus filter</a>@endif
                </div>
            @else
                <div class="pg-ev-card-grid">
                    @foreach($events as $event)
                        @php
                            $filledPercent = min(100, (int) round($event->participants / max(1, $event->quota) * 100));
                            $seatTone = $filledPercent >= 100 ? 'is-full' : ($filledPercent >= 85 ? 'is-near-full' : '');
                        @endphp
                        <article class="pg-ev-card" data-pg-ev-item style="--pg-ev-stagger:{{ ($loop->index % 10) * 40 }}ms">
                            <button class="pg-ev-card-open" type="button" data-pg-ev-open-card>
                                <span class="pg-ev-card-media">
                                    <img src="{{ $event->posterUrl() }}" data-image-fallback="{{ asset('assets/img/poster-default.svg') }}" alt="" loading="lazy" decoding="async">
                                    <span class="pg-ev-card-status"><x-badge :status="$event->status" :label="$statusLabels[$event->status] ?? ucfirst($event->status)"/></span>
                                </span>
                                <span class="pg-ev-card-body">
                                    <span class="pg-ev-card-category" data-pg-ev-category-color="{{ $event->category?->slug ?? 'other' }}"><i class="bi {{ $event->category?->icon ?? 'bi-tag' }}" aria-hidden="true"></i>{{ $event->category?->name ?? 'Tanpa kategori' }}</span>
                                    <strong>{{ $event->title }}</strong>
                                    <span class="pg-ev-card-meta"><i class="bi bi-calendar-event" aria-hidden="true"></i>{{ $event->event_date->translatedFormat('d M Y') }} · {{ substr($event->start_time, 0, 5) }} WIB</span>
                                    <span class="pg-ev-card-meta"><i class="bi bi-geo-alt" aria-hidden="true"></i>{{ $event->location }}</span>
                                    <span class="pg-ev-card-meta"><i class="bi bi-buildings" aria-hidden="true"></i>{{ $event->campus?->name ?? 'Kampus tidak tersedia' }}</span>
                                    <span class="pg-ev-card-seats {{ $seatTone }}"><span class="pg-ev-seat-track"><i data-pg-ev-seat-fill data-seat-percent="{{ $filledPercent }}"></i></span><small>{{ number_format($event->participants, 0, ',', '.') }} / {{ number_format($event->quota, 0, ',', '.') }} peserta</small></span>
                                </span>
                            </button>
                            @include('super.partials.event-monitor-trigger', ['eventItem' => $event, 'variant' => 'source', 'statusLabels' => $statusLabels])
                        </article>
                    @endforeach
                </div>
            @endif
        </div>

        @if($events->hasPages())
            <div class="pg-ev-pagination">{{ $events->links() }}</div>
        @endif
    </section>

    <div class="pg-ev-calendar-sources" hidden aria-hidden="true" data-pg-ev-calendar-sources>
        @foreach($calendarEvents as $event)
            @include('super.partials.event-monitor-trigger', ['eventItem' => $event, 'variant' => 'source', 'statusLabels' => $statusLabels])
        @endforeach
    </div>

    <div class="pg-ev-drawer-backdrop" data-pg-ev-backdrop hidden>
        <aside class="pg-ev-drawer" role="dialog" aria-modal="true" aria-labelledby="pg-ev-drawer-title" tabindex="-1" data-pg-ev-drawer>
            <header class="pg-ev-drawer-head">
                <div><p class="pg-ev-eyebrow">DETAIL EVENT</p><span class="pg-ev-readonly"><i class="bi bi-lock" aria-hidden="true"></i> Hanya baca</span></div>
                <button class="pg-ev-drawer-close" type="button" aria-label="Tutup detail event" data-pg-ev-close><i class="bi bi-x-lg" aria-hidden="true"></i></button>
            </header>
            <div class="pg-ev-drawer-skeleton" data-pg-ev-drawer-skeleton aria-hidden="true">
                <span class="pg-ev-skeleton-media"></span><span class="pg-ev-skeleton-line"></span><span class="pg-ev-skeleton-line is-short"></span><span class="pg-ev-skeleton-block"></span>
            </div>
            <div class="pg-ev-drawer-content" data-pg-ev-drawer-content hidden>
                <div class="pg-ev-drawer-media">
                    <span class="pg-ev-drawer-media-skeleton" data-pg-ev-poster-skeleton aria-hidden="true"></span>
                    <img src="" alt="" data-fallback="{{ asset('assets/img/poster-default.svg') }}" data-pg-ev-drawer-poster>
                    <span class="pg-ev-drawer-status" data-pg-ev-drawer-status></span>
                </div>
                <div class="pg-ev-drawer-title-group">
                    <span class="pg-ev-drawer-category"><i class="bi" data-pg-ev-drawer-category-icon aria-hidden="true"></i><span data-pg-ev-drawer-category></span></span>
                    <h2 id="pg-ev-drawer-title" data-pg-ev-drawer-title></h2>
                </div>
                <p class="pg-ev-drawer-description" data-pg-ev-drawer-description></p>
                <dl class="pg-ev-detail-list">
                    <div><dt><i class="bi bi-calendar3" aria-hidden="true"></i> Jadwal</dt><dd data-pg-ev-drawer-schedule></dd></div>
                    <div><dt><i class="bi bi-geo-alt" aria-hidden="true"></i> Lokasi</dt><dd data-pg-ev-drawer-location></dd></div>
                    <div><dt><i class="bi bi-buildings" aria-hidden="true"></i> Kampus</dt><dd data-pg-ev-drawer-campus></dd></div>
                </dl>
                <section class="pg-ev-drawer-quota" aria-label="Keterisian kuota">
                    <div><span>Peserta terdaftar</span><strong data-pg-ev-drawer-quota></strong></div>
                    <span class="pg-ev-seat-track"><i data-pg-ev-drawer-fill></i></span>
                </section>
                <a class="pg-ev-public-link" href="" target="_blank" rel="noopener" data-pg-ev-public-link hidden><i class="bi bi-box-arrow-up-right" aria-hidden="true"></i>Lihat halaman publik</a>
            </div>
        </aside>
    </div>
</div>
@endsection
