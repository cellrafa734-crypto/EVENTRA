@extends('layouts.dashboard')
@section('title', 'Dashboard Super Admin')
@section('content')
@php
    $hour = now()->hour;
    $greeting = $hour < 11 ? 'Selamat pagi' : ($hour < 15 ? 'Selamat siang' : ($hour < 18 ? 'Selamat sore' : 'Selamat malam'));
    $statusLabels = \App\Models\Event::STATUS_LABEL;
    $statusTotal = (int) $statusChart->sum();
    $facilityTotal = (int) $facilityStatusCounts->sum();
    $eventMax = max(1, (int) ($campusRankings->max('events_count') ?? 0));
    $monthEventCount = collect($calendarDays)->sum(fn ($day) => $day['events']->count());
    $dashboardData = ['daily' => $dailyChart->values()];
@endphp
<div class="ds-dashboard" data-ds-dashboard>
    <section class="ds-welcome" data-ds-reveal>
        <div class="ds-welcome-copy">
            <p class="ds-eyebrow"><span class="ds-live-indicator"></span> EVENTRA · MISSION CONTROL</p>
            <h1>{{ $greeting }}, {{ \Illuminate\Support\Str::words(auth()->user()->name, 1, '') }}<span>.</span></h1>
            <p class="ds-welcome-summary">{{ $stats['pending'] }} kampus menunggu verifikasi, {{ $weekEventCount }} event terjadwal minggu ini.</p>
            <p class="ds-date-line"><i class="bi bi-calendar3" aria-hidden="true"></i> {{ now()->translatedFormat('l, d F Y') }}</p>
        </div>
        <div class="ds-welcome-actions">
            <a class="ds-button ds-button-primary ds-verify-button" href="{{ route('super.campuses.index', ['status' => 'pending']) }}">
                <span class="ds-button-pulse {{ $stats['pending'] > 0 ? 'is-pulsing' : '' }}"></span>
                <i class="bi bi-shield-check" aria-hidden="true"></i> Verifikasi kampus <span class="ds-count-pill">{{ $stats['pending'] }}</span>
            </a>
            <a class="ds-button ds-button-quiet" href="{{ route('super.reports.export') }}"><i class="bi bi-download" aria-hidden="true"></i> Ekspor laporan</a>
        </div>
    </section>

    <section class="ds-kpi-grid" aria-label="Ringkasan platform">
        @php
            $kpis = [
                ['key' => 'campuses', 'label' => 'Kampus', 'detail' => ($stats['approved'] ?? 0).' disetujui', 'icon' => 'bi-buildings', 'tone' => 'violet', 'href' => route('super.campuses.index')],
                ['key' => 'admins', 'label' => 'Admin Kampus', 'detail' => 'akun pengelola aktif', 'icon' => 'bi-person-gear', 'tone' => 'cyan', 'href' => route('super.admins.index')],
                ['key' => 'events', 'label' => 'Total Event', 'detail' => $weekEventCount.' terjadwal minggu ini', 'icon' => 'bi-calendar2-event', 'tone' => 'amber', 'href' => route('super.events.index')],
                ['key' => 'students', 'label' => 'Mahasiswa', 'detail' => 'di seluruh kampus', 'icon' => 'bi-mortarboard', 'tone' => 'green', 'href' => route('super.reports.index')],
            ];
        @endphp
        @foreach($kpis as $kpi)
            @php
                $trend = $kpiTrends[$kpi['key']] ?? ['spark' => array_fill(0, 12, 0), 'delta' => ['change' => 0]];
                $change = (int) ($trend['delta']['change'] ?? 0);
                $deltaLabel = $change === 0 ? 'Stabil 30 hari' : (($change > 0 ? '+' : '').$change.' vs 30 hari sebelumnya');
            @endphp
            <a class="ds-kpi-card ds-spotlight" href="{{ $kpi['href'] }}" data-ds-reveal data-ds-kpi data-ds-spotlight style="--ds-stagger:{{ $loop->index * 70 }}ms">
                <span class="ds-kpi-icon ds-tone-{{ $kpi['tone'] }}"><i class="bi {{ $kpi['icon'] }}" aria-hidden="true"></i></span>
                <span class="ds-kpi-content">
                    <span class="ds-kpi-top"><span class="ds-kpi-label">{{ $kpi['label'] }}</span><span class="ds-kpi-arrow" aria-hidden="true"><i class="bi bi-arrow-up-right"></i></span></span>
                    <strong class="ds-kpi-value" data-ds-count="{{ (int) ($stats[$kpi['key']] ?? 0) }}">{{ number_format((int) ($stats[$kpi['key']] ?? 0), 0, ',', '.') }}</strong>
                    <span class="ds-kpi-meta"><span class="ds-delta {{ $change < 0 ? 'is-down' : ($change > 0 ? 'is-up' : '') }}"><i class="bi {{ $change < 0 ? 'bi-arrow-down-right' : ($change > 0 ? 'bi-arrow-up-right' : 'bi-dash') }}" aria-hidden="true"></i>{{ $deltaLabel }}</span><span>{{ $kpi['detail'] }}</span></span>
                    <svg class="ds-sparkline" viewBox="0 0 120 30" preserveAspectRatio="none" aria-hidden="true" data-ds-spark="{{ implode(',', $trend['spark']) }}"><polyline points="" /></svg>
                </span>
            </a>
        @endforeach
    </section>

    <section class="ds-primary-grid" aria-label="Analitik event">
        <article class="ds-panel ds-growth-panel" data-ds-reveal>
            <header class="ds-panel-head">
                <div><p class="ds-eyebrow">PERFORMA PLATFORM</p><h2>Pertumbuhan Event</h2><p class="ds-panel-subtitle">Event dibuat dan dipublikasikan sepanjang waktu.</p></div>
                <div class="ds-range-control" role="group" aria-label="Rentang waktu pertumbuhan event">
                    @foreach([7 => '7H', 30 => '30H', 180 => '6B', 365 => '12B'] as $range => $label)
                        <button type="button" data-ds-range="{{ $range }}" aria-pressed="{{ $range === 180 ? 'true' : 'false' }}">{{ $label }}</button>
                    @endforeach
                </div>
            </header>
            <div class="ds-chart-shell" data-ds-chart-shell>
                <div class="ds-chart-loading" aria-hidden="true" hidden><span></span><span></span><span></span><span></span><span></span></div>
                <canvas id="ds-growth-chart" aria-label="Grafik pertumbuhan event dibuat dan dipublikasikan" role="img"></canvas>
                <p class="ds-chart-fallback" data-ds-chart-fallback>Grafik tidak tersedia. Ringkasan data tetap dapat dibaca di bawah.</p>
            </div>
            <div class="ds-chart-legend"><span><i class="ds-legend-dot is-violet"></i> Event dibuat</span><span><i class="ds-legend-dot is-cyan"></i> Event dipublikasikan</span></div>
            <p class="ds-visually-hidden">Grafik menampilkan jumlah event dibuat dan dipublikasikan dari agregat harian selama 12 bulan.</p>
        </article>
        <article class="ds-panel ds-status-panel" data-ds-reveal>
            <header class="ds-panel-head"><div><p class="ds-eyebrow">DISTRIBUSI</p><h2>Status Event</h2><p class="ds-panel-subtitle">Komposisi seluruh event terdaftar.</p></div></header>
            <div class="ds-donut-wrap">
                @if($statusTotal > 0)
                    <canvas id="ds-status-chart" aria-label="Grafik donat status event" role="img"></canvas>
                    <div class="ds-donut-center" aria-hidden="true"><strong>{{ number_format($statusTotal, 0, ',', '.') }}</strong><span>total event</span></div>
                @else
                    <div class="ds-chart-empty"><i class="bi bi-pie-chart" aria-hidden="true"></i><strong>Belum ada data</strong><span>Distribusi event akan tampil di sini.</span></div>
                @endif
            </div>
            <ul class="ds-status-legend" aria-label="Filter status event">
                @foreach($statusLabels as $status => $label)
                    @php $count = (int) ($statusChart[$status] ?? 0); @endphp
                    <li><button type="button" data-ds-status-legend data-ds-status="{{ $status }}" data-ds-chart-value="{{ $count }}"><span class="ds-status-swatch ds-status-{{ $status }}"></span><span>{{ $label }}</span><strong>{{ number_format($count, 0, ',', '.') }}</strong></button></li>
                @endforeach
            </ul>
        </article>
    </section>

    <section class="ds-operations-grid" aria-label="Operasional">
        <article class="ds-panel ds-queue-panel" data-ds-reveal>
            <header class="ds-panel-head"><div><p class="ds-eyebrow">PERLU TINDAKAN</p><h2>Antrean Verifikasi</h2><p class="ds-panel-subtitle">{{ $stats['pending'] }} kampus menunggu peninjauan.</p></div><a class="ds-text-link" href="{{ route('super.campuses.index', ['status' => 'pending']) }}">Semua antrean <i class="bi bi-arrow-up-right" aria-hidden="true"></i></a></header>
            @forelse($pendingCampuses as $campus)
                <div class="ds-queue-row">
                    <span class="ds-initial-avatar">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($campus->name, 0, 1)) }}</span>
                    <span class="ds-queue-copy"><strong>{{ $campus->name }}</strong><small>{{ $campus->city ?: 'Kota belum diisi' }} · {{ $campus->created_at?->diffForHumans() }}</small></span>
                    <div class="ds-queue-actions">
                        <form method="post" action="{{ route('super.campuses.approve', $campus) }}">@csrf<button class="ds-action-approve" type="submit" data-confirm="Setujui pendaftaran {{ $campus->name }}?">Setujui</button></form>
                        <button class="ds-action-more" type="button" data-modal="ds-reject-modal" data-action="{{ route('super.campuses.reject', $campus) }}" data-campus="{{ $campus->name }}" data-campus-id="{{ $campus->id }}" aria-label="Tolak pendaftaran {{ $campus->name }}"><i class="bi bi-x-lg" aria-hidden="true"></i></button>
                        <a class="ds-action-more" href="{{ route('super.campuses.show', $campus) }}" aria-label="Lihat detail {{ $campus->name }}"><i class="bi bi-arrow-up-right" aria-hidden="true"></i></a>
                    </div>
                </div>
            @empty
                <div class="ds-empty-state ds-queue-empty"><i class="bi bi-shield-check" aria-hidden="true"></i><strong>Semua kampus sudah terverifikasi</strong><span>Antrean baru akan muncul di sini.</span></div>
            @endforelse
        </article>

        <article class="ds-panel ds-facility-panel" data-ds-reveal>
            <header class="ds-panel-head"><div><p class="ds-eyebrow">ASET KAMPUS</p><h2>Pemakaian Fasilitas</h2></div><a class="ds-panel-icon-link" href="{{ route('super.reports.index') }}" aria-label="Lihat laporan fasilitas"><i class="bi bi-arrow-up-right" aria-hidden="true"></i></a></header>
            @if($facilityTotal > 0)
                <div class="ds-facility-total"><strong>{{ number_format($facilityTotal, 0, ',', '.') }}</strong><span>fasilitas terkelola</span></div>
                <div class="ds-facility-stack" role="img" aria-label="Ketersediaan fasilitas: {{ $facilityStatusCounts['available'] ?? 0 }} tersedia, {{ $facilityStatusCounts['maintenance'] ?? 0 }} perawatan, {{ $facilityStatusCounts['unavailable'] ?? 0 }} tidak tersedia">
                    @foreach(['available' => 'is-available', 'maintenance' => 'is-maintenance', 'unavailable' => 'is-unavailable'] as $status => $tone)
                        @php $ratio = (int) ($facilityStatusCounts[$status] ?? 0); @endphp
                        <span class="{{ $tone }}" style="--ds-share:{{ $ratio / max(1, $facilityTotal) * 100 }}%"></span>
                    @endforeach
                </div>
                <ul class="ds-facility-legend">
                    <li><span class="ds-facility-dot is-available"></span><span>Tersedia</span><strong>{{ $facilityStatusCounts['available'] ?? 0 }}</strong></li>
                    <li><span class="ds-facility-dot is-maintenance"></span><span>Perawatan</span><strong>{{ $facilityStatusCounts['maintenance'] ?? 0 }}</strong></li>
                    <li><span class="ds-facility-dot is-unavailable"></span><span>Tidak tersedia</span><strong>{{ $facilityStatusCounts['unavailable'] ?? 0 }}</strong></li>
                </ul>
            @else
                <div class="ds-facility-total"><strong>0</strong><span>fasilitas terkelola</span></div>
                <div class="ds-empty-note">Data fasilitas akan muncul saat kampus mulai mengelolanya.</div>
            @endif
        </article>

        <article class="ds-panel ds-activity-panel" data-ds-reveal>
            <header class="ds-panel-head"><div><p class="ds-eyebrow">JEJAK TERBARU</p><h2>Aktivitas</h2></div><a class="ds-panel-icon-link" href="{{ route('notifications.index') }}" aria-label="Lihat semua aktivitas"><i class="bi bi-arrow-up-right" aria-hidden="true"></i></a></header>
            @forelse($activities as $activity)
                <a class="ds-activity-row" href="{{ $activity['url'] }}">
                    <span class="ds-activity-icon is-{{ $activity['kind'] }}"><i class="bi {{ $activity['icon'] }}" aria-hidden="true"></i></span>
                    <span class="ds-activity-copy"><strong>{{ $activity['title'] }}</strong><small>{{ $activity['description'] }}</small><time datetime="{{ $activity['at']?->toIso8601String() }}">{{ $activity['at']?->diffForHumans() ?? 'Baru saja' }}</time></span>
                </a>
            @empty
                <div class="ds-empty-state"><i class="bi bi-activity" aria-hidden="true"></i><strong>Aktivitas belum tersedia</strong><span>Aktivitas baru akan tercatat di sini.</span></div>
            @endforelse
        </article>
    </section>

    <section class="ds-panel ds-events-panel" data-ds-reveal>
        <header class="ds-panel-head ds-events-head">
            <div><p class="ds-eyebrow">SELURUH PLATFORM</p><h2>Event Terbaru</h2><p class="ds-panel-subtitle">Pantau jadwal, kapasitas, dan status publikasi event.</p></div>
            <div class="ds-table-tools">
                <label class="ds-table-search"><i class="bi bi-search" aria-hidden="true"></i><span class="ds-visually-hidden">Cari event pada halaman ini</span><input type="search" placeholder="Cari event…" data-ds-event-search></label>
                <a class="ds-button ds-button-quiet ds-table-all" href="{{ route('super.events.index') }}">Semua Event <i class="bi bi-arrow-up-right" aria-hidden="true"></i></a>
            </div>
        </header>
        <div class="ds-table-tabs" role="tablist" aria-label="Filter status event">
            @php
                $eventFilters = [
                    'all' => ['Semua', $statusTotal],
                    'published' => ['Published', (int) ($statusChart['published'] ?? 0)],
                    'draft' => ['Draft', (int) ($statusChart['draft'] ?? 0)],
                    'ongoing' => ['Berlangsung', (int) ($statusChart['ongoing'] ?? 0)],
                    'completed' => ['Selesai', (int) ($statusChart['completed'] ?? 0)],
                    'cancelled' => ['Dibatalkan', (int) ($statusChart['cancelled'] ?? 0)],
                ];
            @endphp
            @foreach($eventFilters as $filter => [$label, $count])
                <button type="button" role="tab" id="ds-event-tab-{{ $filter }}" aria-controls="ds-events-table-panel" data-ds-event-filter="{{ $filter }}" aria-selected="{{ $filter === 'all' ? 'true' : 'false' }}" tabindex="{{ $filter === 'all' ? '0' : '-1' }}">{{ $label }} <span>{{ $count }}</span></button>
            @endforeach
        </div>
        <div class="ds-table-wrap" id="ds-events-table-panel" role="tabpanel" aria-labelledby="ds-event-tab-all" tabindex="0">
            <table class="ds-event-table">
                <caption class="ds-visually-hidden">Event terbaru dari seluruh kampus beserta kategori, tanggal, kuota, status, dan aksi.</caption>
                <thead><tr><th>Event</th><th>Kategori</th><th aria-sort="none"><button type="button" data-ds-sort="date">Tanggal <i class="bi bi-arrow-down-up" aria-hidden="true"></i></button></th><th aria-sort="none"><button type="button" data-ds-sort="seats">Kuota <i class="bi bi-arrow-down-up" aria-hidden="true"></i></button></th><th>Status</th><th><span class="ds-visually-hidden">Aksi</span></th></tr></thead>
                <tbody>
                    @forelse($recentEvents as $event)
                        @php $seats = (int) $event->seats_taken; $quota = max(1, (int) $event->quota); $fill = min(100, (int) round($seats / $quota * 100)); @endphp
                        <tr data-ds-event-row data-status="{{ $event->status }}" data-title="{{ \Illuminate\Support\Str::lower($event->title.' '.($event->campus?->name ?? '').' '.($event->category?->name ?? '')) }}" data-date="{{ $event->event_date?->format('Y-m-d') }}" data-seats="{{ $seats }}">
                            <td data-label="Event">
                                <div class="ds-event-identity"><img src="{{ $event->posterUrl() }}" alt="" loading="lazy" data-image-fallback="{{ asset('assets/img/poster-default.svg') }}"><span><strong>{{ $event->title }}</strong><small>{{ $event->campus?->name ?? 'Kampus' }}</small></span></div>
                            </td>
                            <td data-label="Kategori"><span class="ds-category-chip"><i class="bi {{ $event->category?->icon ?? 'bi-stars' }}" aria-hidden="true"></i>{{ $event->category?->name ?? 'Tanpa kategori' }}</span></td>
                            <td data-label="Tanggal"><time datetime="{{ $event->event_date?->toDateString() }}">{{ $event->event_date?->translatedFormat('d M Y') ?? '—' }}</time></td>
                            <td data-label="Kuota"><span class="ds-seat-count">{{ number_format($seats, 0, ',', '.') }}<small> / {{ number_format((int) $event->quota, 0, ',', '.') }}</small></span><span class="ds-seat-track"><i style="--ds-fill:{{ $fill }}%"></i></span></td>
                            <td data-label="Status"><span class="ds-status-badge ds-status-{{ $event->status }}">{{ $statusLabels[$event->status] ?? ucfirst($event->status) }}</span></td>
                            <td data-label="Aksi"><details class="ds-row-actions"><summary aria-label="Aksi untuk {{ $event->title }}"><i class="bi bi-three-dots" aria-hidden="true"></i></summary><div><a href="{{ route('super.events.index', ['q' => $event->title]) }}"><i class="bi bi-eye" aria-hidden="true"></i>Lihat di semua Event</a></div></details></td>
                        </tr>
                    @empty
                        <tr data-ds-server-empty><td class="ds-table-empty" colspan="6"><div class="ds-empty-state"><i class="bi bi-calendar2-x" aria-hidden="true"></i><strong>Belum ada event</strong><span>Event dari seluruh kampus akan tampil di sini.</span></div></td></tr>
                    @endforelse
                    <tr data-ds-filter-empty hidden><td class="ds-table-empty" colspan="6"><div class="ds-empty-state"><i class="bi bi-search" aria-hidden="true"></i><strong>Tidak ada hasil yang cocok</strong><span>Ubah pencarian atau filter status.</span></div></td></tr>
                </tbody>
            </table>
            </div>
        @if($recentEvents->hasPages())<div class="ds-pagination">{{ $recentEvents->links() }}</div>@endif
    </section>

    <section class="ds-insight-grid" aria-label="Insight ekosistem" data-ds-reveal>
        <article class="ds-panel ds-ranking-panel">
            <header class="ds-panel-head"><div><p class="ds-eyebrow">EKOSISTEM</p><h2>Peringkat Kampus</h2></div><a class="ds-panel-icon-link" href="{{ route('super.campuses.index') }}" aria-label="Lihat semua kampus"><i class="bi bi-arrow-up-right" aria-hidden="true"></i></a></header>
            @forelse($campusRankings as $campus)
                @php $rankFill = (int) round($campus->events_count / $eventMax * 100); @endphp
                <div class="ds-ranking-row">
                    <span class="ds-rank-number {{ $loop->iteration <= 3 ? 'is-medal is-medal-'.$loop->iteration : '' }}">{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                    <span class="ds-ranking-copy"><strong>{{ $campus->name }}</strong><small>{{ $campus->city ?: '—' }}</small><span class="ds-ranking-track"><i style="--ds-fill:{{ $rankFill }}%"></i></span></span>
                    <strong class="ds-ranking-value">{{ number_format($campus->events_count, 0, ',', '.') }}<small> event</small></strong>
                </div>
            @empty
                <div class="ds-empty-state"><i class="bi bi-buildings" aria-hidden="true"></i><strong>Belum ada kampus</strong><span>Peringkat akan terisi setelah ada event.</span></div>
            @endforelse
        </article>

        <article class="ds-panel ds-category-panel">
            <header class="ds-panel-head"><div><p class="ds-eyebrow">KOMPOSISI</p><h2>Event per Kategori</h2></div><a class="ds-panel-icon-link" href="{{ route('super.categories.index') }}" aria-label="Kelola kategori event"><i class="bi bi-arrow-up-right" aria-hidden="true"></i></a></header>
            @if($categoryEvents->isNotEmpty())
                <div class="ds-category-chart-shell"><canvas id="ds-category-chart" aria-label="Grafik jumlah event per kategori" role="img"></canvas></div>
                <ul class="ds-category-list">
                    @foreach($categoryEvents as $category)
                        <li data-ds-category data-ds-category-value="{{ $category->events_count }}"><span class="ds-category-color"></span><span><i class="bi {{ $category->icon }}" aria-hidden="true"></i> {{ $category->name }}</span><strong>{{ $category->events_count }}</strong></li>
                    @endforeach
                </ul>
            @else
                <div class="ds-empty-state"><i class="bi bi-tags" aria-hidden="true"></i><strong>Belum ada kategori aktif</strong><span>Tambahkan kategori untuk mengelompokkan event.</span></div>
            @endif
        </article>

        <article class="ds-panel ds-calendar-panel">
            <header class="ds-panel-head"><div><p class="ds-eyebrow">JADWAL BULANAN</p><h2>{{ $calendarMonth->translatedFormat('F Y') }}</h2></div><a class="ds-panel-icon-link" href="{{ route('super.events.index') }}" aria-label="Lihat semua event bulan ini"><i class="bi bi-arrow-up-right" aria-hidden="true"></i></a></header>
            <div class="ds-calendar-grid" aria-label="Kalender event bulan ini">
                @foreach(['Sen','Sel','Rab','Kam','Jum','Sab','Min'] as $weekday)<span class="ds-calendar-weekday">{{ $weekday }}</span>@endforeach
                @for($blank = 0; $blank < $calendarOffset; $blank++)<span class="ds-calendar-day is-empty" aria-hidden="true"></span>@endfor
                @foreach($calendarDays as $day)
                    <span class="ds-calendar-day {{ $day['today'] ? 'is-today' : '' }} {{ $day['events']->isNotEmpty() ? 'has-events' : '' }}" title="{{ $day['events']->isNotEmpty() ? $day['events']->pluck('title')->join(', ') : '' }}" aria-label="{{ $day['day'] }} {{ $calendarMonth->translatedFormat('F') }}{{ $day['events']->isNotEmpty() ? ', '.$day['events']->count().' event' : '' }}">
                        {{ $day['day'] }}@if($day['events']->isNotEmpty())<i></i>@endif
                    </span>
                @endforeach
            </div>
            <p class="ds-calendar-summary"><span><i class="ds-calendar-mark"></i> Event bulan ini</span><strong>{{ $monthEventCount }}</strong></p>
        </article>
    </section>
</div>

@if($pendingCampuses->isNotEmpty())
    <div class="modal-bg ds-reject-modal {{ $errors->has('rejection_reason') ? 'open' : '' }}" id="ds-reject-modal">
        <div class="modal">
            <form method="post" action="{{ route('super.campuses.reject', old('campus_id', $pendingCampuses->first()->id)) }}">
                @csrf
                <div class="modal-head"><h3 class="mb-0">Tolak pendaftaran kampus</h3></div>
                <div class="modal-body">
                    <p class="muted">Tuliskan alasan penolakan untuk <strong data-fill="campus">{{ $pendingCampuses->firstWhere('id', (int) old('campus_id', $pendingCampuses->first()->id))?->name }}</strong>. Alasan ini akan dicatat pada profil kampus.</p>
                    <input type="hidden" name="campus_id" id="ds-reject-campus-id" value="{{ old('campus_id', $pendingCampuses->first()->id) }}">
                    <label class="form-label" for="ds-rejection-reason">Alasan penolakan</label>
                    <textarea class="form-control" id="ds-rejection-reason" name="rejection_reason" minlength="5" maxlength="1000" required rows="4">{{ old('rejection_reason') }}</textarea>
                    @error('rejection_reason')<p class="invalid-msg" role="alert">{{ $message }}</p>@enderror
                </div>
                <div class="modal-foot"><button type="button" class="btn btn-outline" data-close>Batal</button><button type="submit" class="btn btn-danger">Tolak pendaftaran</button></div>
            </form>
        </div>
    </div>
@endif

<script type="application/json" id="ds-dashboard-data">@json($dashboardData)</script>
@endsection
@push('scripts')
    <script src="{{ asset('assets/vendor/chart.umd.js') }}"></script>
@endpush
