<div class="pg-adm-actions pg-adm-actions--{{ $variant }}">
    <button class="btn btn-outline btn-sm pg-adm-edit-trigger" type="button" data-modal="m-edit-{{ $adminAccount->id }}" aria-label="Edit {{ $adminAccount->name }}">
        <i class="bi bi-pencil" aria-hidden="true"></i><span>Edit</span>
    </button>
    <details class="pg-adm-action-menu">
        <summary aria-label="Aksi lainnya untuk {{ $adminAccount->name }}" title="Aksi lainnya">
            <i class="bi bi-three-dots" aria-hidden="true"></i>
        </summary>
        <div class="pg-adm-action-menu-list">
            <form method="post" action="{{ route('super.admins.reset', $adminAccount) }}" data-pg-adm-confirm-form data-pg-adm-confirm-title="Reset kata sandi?" data-pg-adm-confirm-message="Buat kata sandi sementara baru untuk {{ $adminAccount->name }}?" data-pg-adm-confirm-submit="Reset kata sandi">
                @csrf
                <button type="submit"><i class="bi bi-key" aria-hidden="true"></i>Reset kata sandi</button>
            </form>
            <form method="post" action="{{ route('super.admins.toggle', $adminAccount) }}" data-pg-adm-confirm-form data-pg-adm-confirm-title="{{ $adminAccount->is_active ? 'Nonaktifkan admin?' : 'Aktifkan admin?' }}" data-pg-adm-confirm-message="{{ $adminAccount->is_active ? 'Nonaktifkan akses ' : 'Aktifkan akses ' }}{{ $adminAccount->name }}?" data-pg-adm-confirm-submit="{{ $adminAccount->is_active ? 'Nonaktifkan' : 'Aktifkan' }}">
                @csrf
                <button type="submit"><i class="bi bi-power" aria-hidden="true"></i>{{ $adminAccount->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button>
            </form>
            @if($adminAccount->campus)
                <a href="{{ route('super.campuses.show', $adminAccount->campus) }}"><i class="bi bi-buildings" aria-hidden="true"></i>Lihat kampus</a>
            @else
                <span class="pg-adm-action-disabled"><i class="bi bi-buildings" aria-hidden="true"></i>Kampus belum ditautkan</span>
            @endif
        </div>
    </details>
</div>
