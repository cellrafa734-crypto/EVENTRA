@php
    $user = auth()->user();
    $recentNotifications = $user->appNotifications()->latest()->take(5)->get();
    $unreadNotifications = $user->appNotifications()->whereNull('read_at')->count();
    $navigationGroups = config('dashboard.navigation.'.$user->role, []);
@endphp
<header class="ds-commandbar" aria-label="Bilah perintah">
    <button class="ds-search-trigger" type="button" data-ds-open-command aria-haspopup="dialog" aria-expanded="false">
        <i class="bi bi-search" aria-hidden="true"></i><span>Cari halaman, kampus, event…</span><kbd>Ctrl K</kbd>
    </button>
    <div class="ds-command-actions">
        <button class="ds-icon-button ds-notification-trigger" type="button" data-ds-notifications aria-expanded="false" aria-controls="ds-notification-drawer" aria-label="Notifikasi, {{ $unreadNotifications }} belum dibaca">
            <i class="bi bi-bell" aria-hidden="true"></i>
            @if($unreadNotifications > 0)<span class="ds-notification-count">{{ $unreadNotifications > 99 ? '99+' : $unreadNotifications }}</span>@endif
        </button>
        @include('partials.theme-toggle', ['class' => 'ds-icon-button ds-command-theme'])
        <a class="ds-command-avatar" href="{{ route('profile.edit') }}" aria-label="Profil {{ $user->name }}" @if(request()->routeIs('profile.*')) aria-current="page" @endif>{{ $user->initials() }}</a>
    </div>
</header>

<div class="ds-drawer-backdrop" data-ds-close-drawer hidden></div>
<aside class="ds-notification-drawer" id="ds-notification-drawer" role="dialog" aria-modal="true" aria-labelledby="ds-notifications-title" aria-hidden="true">
    <div class="ds-drawer-head">
        <div><p class="ds-eyebrow">RUANG KENDALI</p><h2 id="ds-notifications-title">Notifikasi</h2></div>
        <button class="ds-icon-button" type="button" data-ds-close-drawer aria-label="Tutup notifikasi"><i class="bi bi-x-lg" aria-hidden="true"></i></button>
    </div>
    @if($unreadNotifications > 0)
        <form method="post" action="{{ route('notifications.readall') }}" class="ds-read-all">
            @csrf<button type="submit">Tandai semua dibaca</button>
        </form>
    @endif
    <div class="ds-notification-list">
        @forelse($recentNotifications as $notification)
            <form method="post" action="{{ route('notifications.read', $notification->id) }}">
                @csrf
                <button class="ds-notification-item {{ $notification->read_at ? 'is-read' : '' }}" type="submit">
                    <span class="ds-notification-mark"><i class="bi bi-{{ $notification->read_at ? 'check2' : 'sparkle' }}" aria-hidden="true"></i></span>
                    <span><strong>{{ $notification->title }}</strong><small>{{ $notification->message }}</small><time>{{ $notification->created_at?->diffForHumans() }}</time></span>
                </button>
            </form>
        @empty
            <div class="ds-empty-state"><i class="bi bi-bell-slash" aria-hidden="true"></i><strong>Belum ada notifikasi</strong><span>Notifikasi penting akan muncul di sini.</span></div>
        @endforelse
    </div>
    <a class="ds-drawer-footer" href="{{ route('notifications.index') }}">Lihat semua notifikasi <i class="bi bi-arrow-up-right" aria-hidden="true"></i></a>
</aside>

<div class="ds-command-backdrop" data-ds-command-backdrop hidden>
    <section class="ds-command-dialog" role="dialog" aria-modal="true" aria-labelledby="ds-command-title" aria-describedby="ds-command-hint" tabindex="-1">
        <h2 id="ds-command-title" class="ds-visually-hidden">Command palette EVENTRA</h2>
        <label class="ds-command-input-wrap">
            <i class="bi bi-search" aria-hidden="true"></i>
            <input type="search" data-ds-command-input placeholder="Cari halaman, kampus, atau event…" autocomplete="off">
            <kbd>ESC</kbd>
        </label>
        <p id="ds-command-hint" class="ds-command-hint">Cari halaman dengan nama atau ketik untuk mencari kampus dan event.</p>
        <nav class="ds-command-results" aria-label="Hasil command palette">
            <p class="ds-command-section-label">NAVIGASI</p>
            @foreach($navigationGroups as $group)
                @foreach($group['items'] as $item)
                    <a class="ds-command-item" data-ds-command-item data-ds-kind="page" data-ds-keywords="{{ \Illuminate\Support\Str::lower($item['label'].' '.$group['section']) }}" href="{{ route($item['route']) }}">
                        <i class="bi {{ $item['icon'] }}" aria-hidden="true"></i><span>{{ $item['label'] }}</span><small>{{ $group['section'] }}</small><kbd>↵</kbd>
                    </a>
                @endforeach
            @endforeach
            @if($user->role === 'super_admin')
                <p class="ds-command-section-label">AKSI CEPAT</p>
                <a class="ds-command-item" data-ds-command-item data-ds-kind="quick" data-ds-keywords="verifikasi kampus pending" href="{{ route('super.campuses.index', ['status' => 'pending']) }}"><i class="bi bi-building-check" aria-hidden="true"></i><span>Verifikasi kampus</span><small>Antrean</small><kbd>↵</kbd></a>
                <a class="ds-command-item" data-ds-command-item data-ds-kind="quick" data-ds-keywords="tambah kategori" href="{{ route('super.categories.index') }}#m-add"><i class="bi bi-tags" aria-hidden="true"></i><span>Tambah kategori</span><small>Kategori event</small><kbd>↵</kbd></a>
                <a class="ds-command-item" data-ds-command-item data-ds-kind="quick" data-ds-keywords="buka laporan ekspor" href="{{ route('super.reports.index') }}"><i class="bi bi-graph-up-arrow" aria-hidden="true"></i><span>Buka laporan</span><small>Analitik</small><kbd>↵</kbd></a>
                <a class="ds-command-item" data-ds-dynamic-search data-ds-kind="search" data-ds-search-base="{{ route('super.campuses.index') }}" href="#" hidden><i class="bi bi-buildings" aria-hidden="true"></i><span data-ds-search-label></span><small>Kampus</small><kbd>↵</kbd></a>
                <a class="ds-command-item" data-ds-dynamic-search data-ds-kind="search" data-ds-search-base="{{ route('super.events.index') }}" href="#" hidden><i class="bi bi-calendar2-event" aria-hidden="true"></i><span data-ds-search-label></span><small>Event</small><kbd>↵</kbd></a>
            @endif
            <p class="ds-command-empty" data-ds-command-empty hidden>Tidak ada halaman yang cocok.</p>
        </nav>
        <footer class="ds-command-footer"><span><kbd>↑</kbd><kbd>↓</kbd> pilih</span><span><kbd>↵</kbd> buka</span><span><kbd>?</kbd> pintasan</span></footer>
    </section>
</div>

<div class="ds-shortcuts-backdrop" data-ds-shortcuts-backdrop hidden>
    <section class="ds-shortcuts-dialog" role="dialog" aria-modal="true" aria-labelledby="ds-shortcuts-title" tabindex="-1">
        <div class="ds-drawer-head"><div><p class="ds-eyebrow">PINTASAN</p><h2 id="ds-shortcuts-title">Navigasi lebih cepat</h2></div><button class="ds-icon-button" type="button" data-ds-close-shortcuts aria-label="Tutup pintasan"><i class="bi bi-x-lg" aria-hidden="true"></i></button></div>
        <dl class="ds-shortcut-list"><div><dt>Buka command palette</dt><dd><kbd>Ctrl</kbd><kbd>K</kbd></dd></div><div><dt>Kembali ke dashboard</dt><dd><kbd>G</kbd><kbd>D</kbd></dd></div><div><dt>Lihat pintasan</dt><dd><kbd>?</kbd></dd></div><div><dt>Tutup dialog</dt><dd><kbd>Esc</kbd></dd></div></dl>
    </section>
</div>
