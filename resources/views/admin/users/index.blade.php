@extends('layouts.admin')

@section('title', 'Manajemen User - WB Adventure')
@section('page-title', 'Manajemen Pengguna & Staf')

@section('content')
{{-- Panel Utama Manajemen Pengguna & Staf --}}
<div class="card-clean p-4">
    <div class="admin-toolbar">
        {{-- Filter Role --}}
        <div class="d-flex flex-wrap gap-1">
            @php $activeRole = request('role', ''); @endphp
            <a href="{{ route('admin.users.index') }}" class="admin-role-pill {{ $activeRole === '' ? 'active' : '' }}">
                Semua ({{ $roleCounts['all'] }})
            </a>
            <a href="{{ route('admin.users.index', ['role' => 'admin']) }}" class="admin-role-pill {{ $activeRole === 'admin' ? 'active' : '' }}">
                Admin ({{ $roleCounts['admin'] }})
            </a>
            <a href="{{ route('admin.users.index', ['role' => 'kasir']) }}" class="admin-role-pill {{ $activeRole === 'kasir' ? 'active' : '' }}">
                Kasir ({{ $roleCounts['kasir'] }})
            </a>
            <a href="{{ route('admin.users.index', ['role' => 'owner']) }}" class="admin-role-pill {{ $activeRole === 'owner' ? 'active' : '' }}">
                Owner ({{ $roleCounts['owner'] }})
            </a>
            <a href="{{ route('admin.users.index', ['role' => 'pelanggan']) }}" class="admin-role-pill {{ $activeRole === 'pelanggan' ? 'active' : '' }}">
                Pelanggan ({{ $roleCounts['pelanggan'] }})
            </a>
        </div>

        <button type="button" class="btn btn-sm btn-wb admin-btn-add"
                data-bs-toggle="modal" data-bs-target="#addUserModal">
            <i class="bi bi-person-plus me-1"></i> Tambah User / Staf
        </button>
    </div>

    {{-- Pencarian --}}
    <form action="{{ route('admin.users.index') }}" method="GET" class="row g-2 mb-3">
        @if (request('role'))
            <input type="hidden" name="role" value="{{ request('role') }}">
        @endif
        <div class="col-md-5">
            <input type="text" name="q" class="form-control form-control-sm" placeholder="Cari nama, email, atau nomor HP..." value="{{ request('q') }}">
        </div>
        <div class="col-md-2">
            <button type="submit" class="btn btn-sm btn-outline-dark w-100">Cari</button>
        </div>
    </form>

    <div class="crud-section-divider"><span>Daftar Pengguna (Read)</span></div>

    <div class="table-responsive">
        <table class="table table-hover align-middle small mb-0">
            <thead class="table-light">
                <tr>
                    <th>Nama</th>
                    <th>Email</th>
                    <th>No. HP / WA</th>
                    <th>Role</th>
                    <th>Aktivitas</th>
                    <th>Terdaftar</th>
                    <th class="text-end col-actions">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($users as $u)
                    @php
                        $badgeColor = match ($u->role) {
                            'owner' => 'bg-warning text-dark',
                            'admin' => 'bg-success',
                            'kasir' => 'bg-primary',
                            default => 'bg-secondary',
                        };
                    @endphp
                    <tr>
                        <td class="fw-semibold text-dark">{{ $u->name }}</td>
                        <td>{{ $u->email }}</td>
                        <td>{{ $u->no_hp ?: '-' }}</td>
                        <td><span class="badge text-uppercase {{ $badgeColor }}">{{ $u->role }}</span></td>
                        <td>
                            @if ($u->role === 'pelanggan')
                                <span class="text-muted">{{ $u->booking_count ?? 0 }} booking</span>
                                @if (($u->cancel_count ?? 0) >= 3)
                                    <span class="badge bg-danger-subtle text-danger-emphasis ms-1">
                                        Sering Batal ({{ $u->cancel_count }}x)
                                    </span>
                                @endif
                            @else
                                <span class="text-muted">Akun Staf</span>
                            @endif
                        </td>
                        <td class="text-muted">{{ $u->created_at?->format('d M Y') }}</td>
                        <td class="text-end">
                            <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editUserModal{{ $u->id }}" title="Edit Pengguna">
                                <i class="bi bi-pencil"></i>
                            </button>
                            @if ($u->id !== auth()->id())
                                <span class="crud-action-sep">
                                    <button type="button"
                                            class="btn btn-sm btn-outline-danger"
                                            data-bs-toggle="modal"
                                            data-bs-target="#adminConfirmDeleteModal"
                                            data-action="{{ route('admin.users.destroy', $u->id) }}"
                                            data-label="akun {{ $u->name }}"
                                            title="Hapus Pengguna">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center text-muted py-4">Data pengguna tidak ditemukan.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

{{-- Modal Edit User --}}
@foreach ($users as $u)
    <div class="modal fade" id="editUserModal{{ $u->id }}" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form action="{{ route('admin.users.update', $u->id) }}" method="POST" class="modal-content border-0 shadow rounded-4">
                @csrf
                @method('PUT')
                <div class="modal-header">
                    <h6 class="modal-title fw-bold">Edit Akun: {{ $u->name }}</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Nama Lengkap</label>
                        <input type="text" name="name" class="form-control" value="{{ $u->name }}" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Email</label>
                        <input type="email" name="email" class="form-control" value="{{ $u->email }}" required>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label small fw-semibold">No. HP / WhatsApp</label>
                            <input type="text" name="no_hp" class="form-control" value="{{ $u->no_hp }}">
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Role Akses</label>
                            <select name="role" class="form-select" required>
                                <option value="pelanggan" {{ $u->role === 'pelanggan' ? 'selected' : '' }}>Pelanggan</option>
                                <option value="kasir" {{ $u->role === 'kasir' ? 'selected' : '' }}>Kasir</option>
                                <option value="admin" {{ $u->role === 'admin' ? 'selected' : '' }}>Admin</option>
                                <option value="owner" {{ $u->role === 'owner' ? 'selected' : '' }}>Owner</option>
                            </select>
                        </div>
                    </div>
                    <div>
                        <label class="form-label small fw-semibold">Password Baru <span class="text-muted fw-normal">(kosongkan jika tidak diubah)</span></label>
                        <input type="password" name="password" class="form-control" placeholder="Minimal 6 karakter">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-sm btn-wb">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
@endforeach

{{-- Modal Tambah User --}}
<div class="modal fade" id="addUserModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form action="{{ route('admin.users.store') }}" method="POST" class="modal-content border-0 shadow">
            @csrf
            <div class="modal-header">
                <h6 class="modal-title fw-bold">Tambah Pengguna / Staf Baru</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Nama Lengkap</label>
                    <input type="text" name="name" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Email</label>
                    <input type="email" name="email" class="form-control" required>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <label class="form-label small fw-semibold">No. HP / WhatsApp</label>
                        <input type="text" name="no_hp" class="form-control" placeholder="0812...">
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Role Akses</label>
                        <select name="role" class="form-select" required>
                            <option value="kasir">Kasir</option>
                            <option value="admin">Admin</option>
                            <option value="owner">Owner</option>
                            <option value="pelanggan">Pelanggan</option>
                        </select>
                    </div>
                </div>
                <div>
                    <label class="form-label small fw-semibold">Password Awal</label>
                    <input type="password" name="password" class="form-control" placeholder="Minimal 6 karakter" required>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-sm btn-wb">Buat Akun</button>
            </div>
        </form>
    </div>
</div>
@endsection