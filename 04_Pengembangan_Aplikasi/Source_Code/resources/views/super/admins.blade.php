@extends('layouts.dashboard')

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/css/pages/admins.css') }}">
@endpush

@push('scripts')
    <script type="module" src="{{ asset('assets/js/pages/admins.js') }}"></script>
@endpush

@section('title', 'Admin Kampus')

@section('content')
@php
    $selectedCampusId = (string) request('campus_id', '');
    $selectedCampus = $campuses->first(fn ($campus) => (string) $campus->id === $selectedCampusId);
    $hasFilters = request()->filled('q') || $selectedStatus !== '' || $selectedCampusId !== '';
    $initialsFor = static function (?string $value): string {
        return collect(preg_split('/\s+/', trim((string) $value)) ?: [])
            ->filter()
            ->take(2)
            ->map(fn ($word) => mb_strtoupper(mb_substr($word, 0, 1)))
            ->implode('');
    };
    $summaryItems = [
        ['label' => 'Total admin', 'value' => $totalAdmins, 'icon' => 'bi-people', 'tone' => 'violet'],
        ['label' => 'Aktif', 'value' => $activeAdmins, 'icon' => 'bi-person-check', 'tone' => 'green'],
        ['label' => 'Nonaktif', 'value' => $inactiveAdmins, 'icon' => 'bi-person-slash', 'tone' => 'amber'],
        ['label' => 'Kampus tanpa admin', 'value' => $campusesWithoutAdmins, 'icon' => 'bi-buildings', 'tone' => 'cyan'],
    ];
@endphp

<div class="pg-adm-page">
    <header class="pg-adm-header">
        <div>
            <p class="pg-adm-eyebrow"><span></span> DIREKTORI AKSES</p>
            <h1>Akun Admin Kampus</h1>
            <p>Kelola akses pengelola dan keterhubungan setiap kampus.</p>
        </div>
        <button class="btn btn-primary pg-adm-add-button" type="button" data-modal="m-add">
            <i class="bi bi-person-plus" aria-hidden="true"></i> Tambah Admin
        </button>
    </header>

    <section class="pg-adm-summary" aria-label="Ringkasan akun admin">
        @foreach($summaryItems as $item)
            <article class="pg-adm-summary-card">
                <span class="pg-adm-summary-icon pg-adm-tone-{{ $item['tone'] }}"><i class="bi {{ $item['icon'] }}" aria-hidden="true"></i></span>
                <span class="pg-adm-summary-copy">
                    <span>{{ $item['label'] }}</span>
                    <strong data-pg-adm-count="{{ $item['value'] }}">{{ number_format($item['value'], 0, ',', '.') }}</strong>
                </span>
            </article>
        @endforeach
    </section>

    <form class="pg-adm-toolbar" method="get" action="{{ route('super.admins.index') }}" data-pg-adm-filter-form>
        <label class="pg-adm-search">
            <i class="bi bi-search" aria-hidden="true"></i>
            <span class="pg-adm-visually-hidden">Cari admin kampus</span>
            <input type="search" name="q" value="{{ request('q') }}" placeholder="Cari nama, email, atau username…" autocomplete="off" data-pg-adm-search>
            <kbd>↵</kbd>
        </label>

        <input type="hidden" name="status" value="{{ $selectedStatus }}" data-pg-adm-status-value>
        <div class="pg-adm-segmented" role="group" aria-label="Filter status akun">
            <button type="button" data-pg-adm-status="" aria-pressed="{{ $selectedStatus === '' ? 'true' : 'false' }}">Semua <span>{{ $totalAdmins }}</span></button>
            <button type="button" data-pg-adm-status="active" aria-pressed="{{ $selectedStatus === 'active' ? 'true' : 'false' }}">Aktif <span>{{ $activeAdmins }}</span></button>
            <button type="button" data-pg-adm-status="inactive" aria-pressed="{{ $selectedStatus === 'inactive' ? 'true' : 'false' }}">Nonaktif <span>{{ $inactiveAdmins }}</span></button>
        </div>

        <label class="pg-adm-campus-filter">
            <span class="pg-adm-visually-hidden">Pilih kampus</span>
            <i class="bi bi-buildings" aria-hidden="true"></i>
            <select name="campus_id" aria-label="Pilih kampus" data-pg-adm-campus>
                <option value="">Semua kampus</option>
                @foreach($campuses as $campus)
                    <option value="{{ $campus->id }}" @selected($selectedCampusId === (string) $campus->id)>{{ $campus->name }}</option>
                @endforeach
            </select>
            <i class="bi bi-chevron-down pg-adm-select-chevron" aria-hidden="true"></i>
        </label>

        <div class="pg-adm-view-toggle" role="group" aria-label="Tampilan direktori">
            <button type="button" data-pg-adm-view="table" aria-pressed="true" aria-label="Tampilan tabel" title="Tampilan tabel"><i class="bi bi-list-ul" aria-hidden="true"></i><span>Tabel</span></button>
            <button type="button" data-pg-adm-view="cards" aria-pressed="false" aria-label="Tampilan kartu" title="Tampilan kartu"><i class="bi bi-grid" aria-hidden="true"></i><span>Kartu</span></button>
        </div>
        <button class="pg-adm-search-submit" type="submit"><i class="bi bi-search" aria-hidden="true"></i><span>Cari</span></button>
    </form>

    @if($hasFilters)
        <div class="pg-adm-filter-chips" aria-label="Filter aktif">
            @if(request()->filled('q'))
                <button type="button" data-pg-adm-remove="q"><span>Pencarian: {{ request('q') }}</span><i class="bi bi-x-lg" aria-hidden="true"></i><span class="pg-adm-visually-hidden">Hapus filter pencarian</span></button>
            @endif
            @if($selectedStatus !== '')
                <button type="button" data-pg-adm-remove="status"><span>Status: {{ $selectedStatus === 'active' ? 'Aktif' : 'Nonaktif' }}</span><i class="bi bi-x-lg" aria-hidden="true"></i><span class="pg-adm-visually-hidden">Hapus filter status</span></button>
            @endif
            @if($selectedCampus)
                <button type="button" data-pg-adm-remove="campus_id"><span>Kampus: {{ $selectedCampus->name }}</span><i class="bi bi-x-lg" aria-hidden="true"></i><span class="pg-adm-visually-hidden">Hapus filter kampus</span></button>
            @endif
        </div>
    @endif

    <section class="pg-adm-directory" aria-label="Daftar akun admin kampus">
        <div class="pg-adm-view-panel" data-pg-adm-view-panel="table">
            @if($admins->isEmpty())
                <div class="pg-adm-empty">
                    <svg viewBox="0 0 120 96" role="img" aria-label="Ilustrasi direktori admin kosong">
                        <path d="M22 72h76M31 65V34l29-16 29 16v31M45 65V45h30v20M39 36h.1M81 36h.1" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                        <circle cx="60" cy="33" r="4" fill="none" stroke="currentColor" stroke-width="2"/>
                        <path d="M16 79h88" fill="none" stroke="currentColor" stroke-width="1" stroke-dasharray="3 5"/>
                    </svg>
                    @if($hasFilters)
                        <h2>Tidak ada admin yang cocok</h2>
                        <p>Hapus atau ubah filter untuk melihat hasil lainnya.</p>
                        <button class="btn btn-outline pg-adm-clear-button" type="button" data-pg-adm-clear>Hapus filter</button>
                    @else
                        <h2>Belum ada admin</h2>
                        <p>Tambahkan admin pertama untuk mulai mengelola akses kampus.</p>
                        <button class="btn btn-primary pg-adm-add-button" type="button" data-modal="m-add">Tambah Admin Pertama</button>
                    @endif
                </div>
            @else
                <div class="table-wrap pg-adm-table-wrap">
                    <table class="table pg-adm-table">
                        <thead>
                            <tr><th>Admin kampus</th><th>Kampus</th><th>Status</th><th class="pg-adm-table-actions-heading">Aksi</th></tr>
                        </thead>
                        <tbody>
                            @foreach($admins as $a)
                                @php
                                    $adminInitials = $initialsFor($a->name);
                                    $campusInitials = $initialsFor($a->campus?->name);
                                @endphp
                                <tr class="pg-adm-person-row" data-pg-adm-item style="--pg-adm-stagger:{{ ($loop->index % 12) * 40 }}ms">
                                    <td data-label="Admin kampus">
                                        <div class="pg-adm-person">
                                            <span class="pg-adm-avatar" data-pg-adm-avatar="{{ $a->name }}" aria-hidden="true">{{ $adminInitials }}</span>
                                            <span class="pg-adm-person-copy">
                                                <strong>{{ $a->name }}</strong>
                                                <span class="pg-adm-email">{{ $a->email }}</span>
                                                <span class="pg-adm-username"><span>&#64;{{ $a->username }}</span><button type="button" data-pg-adm-copy="{{ $a->username }}" aria-label="Salin username {{ $a->username }}" title="Salin username"><i class="bi bi-copy" aria-hidden="true"></i></button></span>
                                            </span>
                                        </div>
                                    </td>
                                    <td data-label="Kampus">
                                        @if($a->campus)
                                            <a class="pg-adm-campus-chip" href="{{ route('super.campuses.show', $a->campus) }}"><span>{{ $campusInitials }}</span>{{ $a->campus->name }}</a>
                                        @else
                                            <span class="pg-adm-campus-chip is-unlinked"><span>—</span>Kampus belum ditautkan</span>
                                        @endif
                                    </td>
                                    <td data-label="Status">
                                        <form class="pg-adm-switch-form" method="post" action="{{ route('super.admins.toggle', $a) }}" data-pg-adm-confirm-form data-pg-adm-confirm-title="{{ $a->is_active ? 'Nonaktifkan admin?' : 'Aktifkan admin?' }}" data-pg-adm-confirm-message="{{ $a->is_active ? 'Nonaktifkan akses ' : 'Aktifkan akses ' }}{{ $a->name }}?" data-pg-adm-confirm-submit="{{ $a->is_active ? 'Nonaktifkan' : 'Aktifkan' }}">
                                            @csrf
                                            <button class="pg-adm-switch {{ $a->is_active ? 'is-on' : '' }}" type="submit" role="switch" aria-checked="{{ $a->is_active ? 'true' : 'false' }}" aria-label="{{ $a->is_active ? 'Nonaktifkan' : 'Aktifkan' }} akun {{ $a->name }}">
                                                <span class="pg-adm-switch-track" aria-hidden="true"><span></span></span>
                                                <span>{{ $a->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                                            </button>
                                        </form>
                                    </td>
                                    <td class="pg-adm-table-actions" data-label="Aksi">@include('super.partials.admin-directory-actions', ['adminAccount' => $a, 'variant' => 'table'])</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        <div class="pg-adm-view-panel" data-pg-adm-view-panel="cards" hidden>
            @if($admins->isEmpty())
                <div class="pg-adm-empty">
                    <svg viewBox="0 0 120 96" role="img" aria-label="Ilustrasi direktori admin kosong">
                        <path d="M22 72h76M31 65V34l29-16 29 16v31M45 65V45h30v20M39 36h.1M81 36h.1" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                        <circle cx="60" cy="33" r="4" fill="none" stroke="currentColor" stroke-width="2"/>
                        <path d="M16 79h88" fill="none" stroke="currentColor" stroke-width="1" stroke-dasharray="3 5"/>
                    </svg>
                    @if($hasFilters)
                        <h2>Tidak ada admin yang cocok</h2>
                        <p>Hapus atau ubah filter untuk melihat hasil lainnya.</p>
                        <button class="btn btn-outline pg-adm-clear-button" type="button" data-pg-adm-clear>Hapus filter</button>
                    @else
                        <h2>Belum ada admin</h2>
                        <p>Tambahkan admin pertama untuk mulai mengelola akses kampus.</p>
                        <button class="btn btn-primary pg-adm-add-button" type="button" data-modal="m-add">Tambah Admin Pertama</button>
                    @endif
                </div>
            @else
                <div class="pg-adm-card-grid">
                    @foreach($admins as $a)
                        @php
                            $adminInitials = $initialsFor($a->name);
                            $campusInitials = $initialsFor($a->campus?->name);
                        @endphp
                        <article class="pg-adm-person-card" data-pg-adm-item style="--pg-adm-stagger:{{ ($loop->index % 12) * 40 }}ms">
                            <div class="pg-adm-card-top">
                                <span class="pg-adm-avatar pg-adm-avatar--large" data-pg-adm-avatar="{{ $a->name }}" aria-hidden="true">{{ $adminInitials }}</span>
                                <span class="pg-adm-card-kicker">ADMIN KAMPUS</span>
                            </div>
                            <h2>{{ $a->name }}</h2>
                            <p class="pg-adm-card-email">{{ $a->email }}</p>
                            <div class="pg-adm-username pg-adm-username--card"><span>&#64;{{ $a->username }}</span><button type="button" data-pg-adm-copy="{{ $a->username }}" aria-label="Salin username {{ $a->username }}" title="Salin username"><i class="bi bi-copy" aria-hidden="true"></i></button></div>
                            @if($a->campus)
                                <a class="pg-adm-campus-chip" href="{{ route('super.campuses.show', $a->campus) }}"><span>{{ $campusInitials }}</span>{{ $a->campus->name }}</a>
                            @else
                                <span class="pg-adm-campus-chip is-unlinked"><span>—</span>Kampus belum ditautkan</span>
                            @endif
                            <div class="pg-adm-card-footer">
                                <form class="pg-adm-switch-form" method="post" action="{{ route('super.admins.toggle', $a) }}" data-pg-adm-confirm-form data-pg-adm-confirm-title="{{ $a->is_active ? 'Nonaktifkan admin?' : 'Aktifkan admin?' }}" data-pg-adm-confirm-message="{{ $a->is_active ? 'Nonaktifkan akses ' : 'Aktifkan akses ' }}{{ $a->name }}?" data-pg-adm-confirm-submit="{{ $a->is_active ? 'Nonaktifkan' : 'Aktifkan' }}">
                                    @csrf
                                    <button class="pg-adm-switch {{ $a->is_active ? 'is-on' : '' }}" type="submit" role="switch" aria-checked="{{ $a->is_active ? 'true' : 'false' }}" aria-label="{{ $a->is_active ? 'Nonaktifkan' : 'Aktifkan' }} akun {{ $a->name }}">
                                        <span class="pg-adm-switch-track" aria-hidden="true"><span></span></span>
                                        <span>{{ $a->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                                    </button>
                                </form>
                                @include('super.partials.admin-directory-actions', ['adminAccount' => $a, 'variant' => 'card'])
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif
        </div>

        @if($admins->hasPages())
            <div class="pg-adm-pagination">{{ $admins->links() }}</div>
        @endif
    </section>

    @foreach($admins as $a)
        <div class="modal-bg pg-adm-native-modal" id="m-edit-{{ $a->id }}" data-pg-adm-native-modal>
            <div class="modal pg-adm-form-modal" role="dialog" aria-modal="true" aria-labelledby="pg-adm-edit-title-{{ $a->id }}" tabindex="-1">
                <form method="post" action="{{ route('super.admins.update', $a) }}">
                    @csrf
                    @method('PUT')
                    <div class="modal-head"><h2 class="mb-0" id="pg-adm-edit-title-{{ $a->id }}">Edit Admin Kampus</h2><button class="pg-adm-modal-close" type="button" data-close aria-label="Tutup"><i class="bi bi-x-lg" aria-hidden="true"></i></button></div>
                    <div class="modal-body">
                        <x-field name="name" label="Nama" :value="$a->name" required/>
                        <x-field name="email" label="Email" type="email" :value="$a->email" required/>
                        <x-field name="phone" label="Telepon" :value="$a->phone"/>
                    </div>
                    <div class="modal-foot"><button type="button" class="btn btn-outline" data-close>Batal</button><button type="submit" class="btn btn-primary">Simpan</button></div>
                </form>
            </div>
        </div>
    @endforeach

    <div class="modal-bg pg-adm-native-modal {{ $errors->any() && old('campus_id') ? 'open' : '' }}" id="m-add" data-pg-adm-native-modal>
        <div class="modal pg-adm-form-modal" role="dialog" aria-modal="true" aria-labelledby="pg-adm-add-title" tabindex="-1">
            <form method="post" action="{{ route('super.admins.store') }}">
                @csrf
                <div class="modal-head"><h2 class="mb-0" id="pg-adm-add-title">Tambah Admin Kampus</h2><button class="pg-adm-modal-close" type="button" data-close aria-label="Tutup"><i class="bi bi-x-lg" aria-hidden="true"></i></button></div>
                <div class="modal-body">
                    <x-field name="campus_id" label="Kampus" type="select" required :options="['' => '— Pilih —'] + $campuses->pluck('name', 'id')->all()"/>
                    <x-field name="name" label="Nama" required/>
                    <x-field name="email" label="Email" type="email" required/>
                    <x-field name="username" label="Username" required/>
                    <x-field name="phone" label="Telepon"/>
                    <x-field name="password" label="Kata sandi" type="password" required hint="Min. 8 karakter, huruf & angka."/>
                </div>
                <div class="modal-foot"><button type="button" class="btn btn-outline" data-close>Batal</button><button type="submit" class="btn btn-primary">Tambah</button></div>
            </form>
        </div>
    </div>

    <div class="pg-adm-overlay" data-pg-adm-confirm-overlay hidden>
        <section class="pg-adm-dialog" role="dialog" aria-modal="true" aria-labelledby="pg-adm-confirm-title" aria-describedby="pg-adm-confirm-message" tabindex="-1">
            <span class="pg-adm-dialog-icon"><i class="bi bi-shield-lock" aria-hidden="true"></i></span>
            <h2 id="pg-adm-confirm-title">Konfirmasi tindakan</h2>
            <p id="pg-adm-confirm-message">Lanjutkan tindakan ini?</p>
            <div class="pg-adm-dialog-actions">
                <button class="btn btn-outline" type="button" data-pg-adm-cancel>Batal</button>
                <button class="btn btn-primary" type="button" data-pg-adm-confirm>Konfirmasi</button>
            </div>
        </section>
    </div>

    @if(session()->has('temporary_password'))
        <div class="pg-adm-overlay is-open" data-pg-adm-password-overlay>
            <section class="pg-adm-dialog pg-adm-password-dialog" role="dialog" aria-modal="true" aria-labelledby="pg-adm-password-title" aria-describedby="pg-adm-password-warning" tabindex="-1">
                <button class="pg-adm-modal-close pg-adm-password-close" type="button" data-pg-adm-close-password aria-label="Tutup kata sandi sementara"><i class="bi bi-x-lg" aria-hidden="true"></i></button>
                <span class="pg-adm-dialog-icon"><i class="bi bi-key" aria-hidden="true"></i></span>
                <p class="pg-adm-eyebrow">AKSES SEMENTARA</p>
                <h2 id="pg-adm-password-title">Kata sandi baru siap</h2>
                <p class="pg-adm-password-owner">Untuk {{ session('temporary_password_admin') }}</p>
                <label class="pg-adm-password-field" for="pg-adm-temporary-password">
                    <span>Kata sandi sementara</span>
                    <span><input id="pg-adm-temporary-password" type="text" value="{{ session('temporary_password') }}" readonly autocomplete="off"><button type="button" data-pg-adm-copy-password aria-label="Salin kata sandi"><i class="bi bi-copy" aria-hidden="true"></i></button></span>
                </label>
                <p class="pg-adm-password-warning" id="pg-adm-password-warning"><i class="bi bi-exclamation-triangle" aria-hidden="true"></i> Hanya ditampilkan sekali. Salin sekarang dan minta admin menggantinya saat masuk.</p>
                <p class="pg-adm-copy-feedback" data-pg-adm-copy-feedback aria-live="polite"></p>
                <button class="btn btn-primary pg-adm-password-done" type="button" data-pg-adm-close-password>Selesai</button>
            </section>
        </div>
    @endif
</div>
@endsection
