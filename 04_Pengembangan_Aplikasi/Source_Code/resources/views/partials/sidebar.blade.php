@php
    $user = auth()->user();
    $groups = config('dashboard.navigation.'.$user->role, []);
    $pendingBadge = $user->role !== 'super_admin' ? 0 : (isset($stats['pending'])
        ? (int) $stats['pending']
        : \App\Models\Campus::where('status', 'pending')->count());
@endphp
<aside class="ds-dock" data-ds-dock aria-label="Navigasi EVENTRA">
    <a class="ds-brand" href="{{ route($user->homeRoute()) }}" aria-label="EVENTRA, Dashboard">
        <span class="ds-brand-mark" aria-hidden="true">E</span>
        <img class="ds-brand-full" src="{{ asset('assets/img/logo-white.svg') }}" alt="">
    </a>
    <p class="ds-role">{{ $user->roleLabel() }}</p>
    <nav class="ds-dock-nav" data-ds-dock-nav aria-label="Navigasi utama">
        @foreach($groups as $group)
            <section class="ds-nav-group" aria-label="{{ $group['section'] }}">
                <h2 class="ds-nav-heading">{{ $group['section'] }}</h2>
                @foreach($group['items'] as $item)
                    @php $active = request()->routeIs($item['active']); @endphp
                    <a class="ds-nav-link {{ $active ? 'is-active' : '' }}"
                       href="{{ route($item['route']) }}"
                       title="{{ $item['label'] }}"
                       data-ds-nav-item
                       data-ds-label="{{ $item['label'] }}"
                       @if(!empty($item['mobile'])) data-ds-mobile @endif
                       @if($active) aria-current="page" @endif>
                        <i class="bi {{ $item['icon'] }}" aria-hidden="true"></i>
                        <span class="ds-nav-label">{{ $item['label'] }}</span>
                        @if(($item['badge'] ?? null) === 'pending' && $pendingBadge > 0)
                            <span class="ds-nav-badge" aria-label="{{ $pendingBadge }} kampus menunggu verifikasi">{{ $pendingBadge > 99 ? '99+' : $pendingBadge }}</span>
                        @endif
                    </a>
                @endforeach
            </section>
        @endforeach
    </nav>
    <button class="ds-more-toggle" type="button" data-ds-more-toggle aria-expanded="false" aria-controls="ds-dock-more">
        <i class="bi bi-three-dots" aria-hidden="true"></i><span>Lainnya</span>
    </button>
    <div class="ds-dock-more" id="ds-dock-more" hidden>
        @foreach($groups as $group)
            @foreach($group['items'] as $item)
                @if(empty($item['mobile']))
                    <a href="{{ route($item['route']) }}" class="ds-more-link {{ request()->routeIs($item['active']) ? 'is-active' : '' }}" @if(request()->routeIs($item['active'])) aria-current="page" @endif>
                        <i class="bi {{ $item['icon'] }}" aria-hidden="true"></i>{{ $item['label'] }}
                    </a>
                @endif
            @endforeach
        @endforeach
        <div class="ds-more-theme-row"><span><i class="bi bi-circle-half" aria-hidden="true"></i>Tema tampilan</span>@include('partials.theme-toggle', ['class' => 'ds-more-theme-toggle'])</div>
        <a href="{{ route('home') }}" class="ds-more-link"><i class="bi bi-box-arrow-up-right" aria-hidden="true"></i>Lihat situs publik</a>
        <form method="post" action="{{ route('logout') }}">@csrf
            <button type="submit" class="ds-more-link"><i class="bi bi-box-arrow-right" aria-hidden="true"></i>Keluar</button>
        </form>
    </div>
    <div class="ds-dock-bottom">
        <a class="ds-account {{ request()->routeIs('profile.*') ? 'is-active' : '' }}" href="{{ route('profile.edit') }}" title="Profil & Pengaturan" @if(request()->routeIs('profile.*')) aria-current="page" @endif>
            <span class="ds-avatar">{{ $user->initials() }}</span>
            <span class="ds-account-copy"><strong>{{ $user->name }}</strong><small>{{ $user->roleLabel() }}</small></span>
        </a>
        @include('partials.theme-toggle', ['class' => 'ds-theme-toggle'])
        <a class="ds-public-link" href="{{ route('home') }}" aria-label="Lihat situs publik" title="Lihat situs publik">
            <i class="bi bi-box-arrow-up-right" aria-hidden="true"></i><span class="ds-nav-label">Lihat situs publik</span>
        </a>
        <button class="ds-pin-toggle" type="button" data-ds-pin aria-label="Sematkan navigasi" aria-pressed="false" title="Sematkan navigasi">
            <i class="bi bi-pin-angle" aria-hidden="true"></i><span class="ds-nav-label">Sematkan navigasi</span>
        </button>
        <form method="post" action="{{ route('logout') }}" class="ds-desktop-logout">@csrf
            <button type="submit" class="ds-pin-toggle"><i class="bi bi-box-arrow-right" aria-hidden="true"></i><span class="ds-nav-label">Keluar</span></button>
        </form>
    </div>
</aside>
<div class="ds-more-backdrop" data-ds-more-backdrop hidden></div>
