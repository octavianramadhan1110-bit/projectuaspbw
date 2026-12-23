<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Admin Panel - WB Adventure')</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Oswald:wght@600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="{{ asset('css/theme.css') }}?v={{ filemtime(public_path('css/theme.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/admin/admin.css') }}?v={{ filemtime(public_path('css/admin/admin.css')) }}">
</head>
<body>

<div class="d-flex">
    {{-- Sidebar Putih Desktop --}}
    <aside class="admin-sidebar d-none d-lg-flex admin-sidebar-shell">
        <div class="admin-brand-row">
            <img src="{{ asset('images/logo-wb.png') }}" alt="WB Adventure" class="admin-logo">
            <div>
                <div class="font-display fw-bold text-dark lh-1">WB ADVENTURE</div>
                <small class="text-muted fs-xs">Panel Administrator</small>
            </div>
        </div>

        <nav class="flex-grow-1 overflow-auto">
            <div class="sidebar-label mt-0">Menu Utama</div>
            <a href="{{ route('admin.dashboard') }}" class="sidebar-link mb-1 {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
                <i class="bi bi-grid-1x2"></i> Dashboard
            </a>

            <div class="sidebar-label">Master Data</div>
            <a href="{{ route('admin.equipment.index') }}" class="sidebar-link mb-1 {{ request()->routeIs('admin.equipment.*') ? 'active' : '' }}">
                <i class="bi bi-backpack2"></i> Inventaris Alat
            </a>
            <a href="{{ route('admin.categories.index') }}" class="sidebar-link mb-1 {{ request()->routeIs('admin.categories.*') ? 'active' : '' }}">
                <i class="bi bi-tags"></i> Kategori Alat
            </a>

            <div class="sidebar-label">Akses & Sistem</div>
            <a href="{{ route('admin.users.index') }}" class="sidebar-link mb-1 {{ request()->routeIs('admin.users.*') ? 'active' : '' }}">
                <i class="bi bi-people"></i> Manajemen User
            </a>
            <a href="{{ route('admin.settings.index') }}" class="sidebar-link mb-1 {{ request()->routeIs('admin.settings.*') ? 'active' : '' }}">
                <i class="bi bi-gear"></i> Pengaturan
            </a>
        </nav>

        <div class="pt-3 border-top">
            <a href="{{ url('/') }}" class="sidebar-link mb-1">
                <i class="bi bi-box-arrow-up-right"></i> Lihat Beranda
            </a>
            <button type="button"
                    class="sidebar-link sidebar-logout-btn w-100 border-0 bg-transparent"
                    data-bs-toggle="modal"
                    data-bs-target="#logoutConfirmModal">
                <i class="bi bi-box-arrow-left"></i> Keluar
            </button>
        </div>
    </aside>

    {{-- Konten Utama --}}
    <div class="flex-grow-1 min-w-0">
        {{-- Topbar --}}
        <header class="admin-topbar">
            <div class="d-flex align-items-center gap-2">
                <button class="btn btn-outline-secondary btn-sm d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#mobileSidebar">
                    <i class="bi bi-list fs-5"></i>
                </button>
                <h5 class="fw-bold mb-0 text-dark">@yield('page-title', 'Dashboard Admin')</h5>
            </div>

            <div class="d-flex align-items-center gap-2 flex-wrap">
                <div class="d-none d-md-inline-flex">
                    @include('partials.realtime-clock')
                </div>
                <span class="badge admin-user-pill bg-wb-green-soft">
                    <i class="bi bi-shield-check me-1"></i> {{ Auth::user()->name }}
                </span>
            </div>
        </header>

        <main class="p-4">
            {{-- Alert Notifikasi --}}
            @if (session('success'))
                <div class="alert alert-success alert-dismissible fade show admin-alert-toast" role="alert">
                    <i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif

            @if (session('error'))
                <div class="alert alert-danger alert-dismissible fade show admin-alert-toast" role="alert">
                    <i class="bi bi-exclamation-triangle-fill me-2"></i>{{ session('error') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif

            @if ($errors->any())
                <div class="alert alert-danger alert-dismissible fade show admin-alert-toast" role="alert">
                    <div class="fw-semibold mb-1"><i class="bi bi-exclamation-circle-fill me-2"></i>Periksa kembali input Anda:</div>
                    <ul class="mb-0 small">
                        @foreach ($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif

            @yield('content')
        </main>
    </div>
</div>

{{-- Offcanvas Mobile Sidebar --}}
<div class="offcanvas offcanvas-start admin-offcanvas" tabindex="-1" id="mobileSidebar">
    <div class="offcanvas-header border-bottom">
        <h6 class="offcanvas-title font-display fw-bold">WB ADVENTURE</h6>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button>
    </div>
    <div class="offcanvas-body d-flex flex-column p-3">
        <div class="flex-grow-1">
            <a href="{{ route('admin.dashboard') }}" class="sidebar-link mb-1 {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}"><i class="bi bi-grid-1x2"></i> Dashboard</a>
            <a href="{{ route('admin.equipment.index') }}" class="sidebar-link mb-1 {{ request()->routeIs('admin.equipment.*') ? 'active' : '' }}"><i class="bi bi-backpack2"></i> Inventaris Alat</a>
            <a href="{{ route('admin.categories.index') }}" class="sidebar-link mb-1 {{ request()->routeIs('admin.categories.*') ? 'active' : '' }}"><i class="bi bi-tags"></i> Kategori Alat</a>
            <a href="{{ route('admin.users.index') }}" class="sidebar-link mb-1 {{ request()->routeIs('admin.users.*') ? 'active' : '' }}"><i class="bi bi-people"></i> Manajemen User</a>
            <a href="{{ route('admin.settings.index') }}" class="sidebar-link mb-1 {{ request()->routeIs('admin.settings.*') ? 'active' : '' }}"><i class="bi bi-gear"></i> Pengaturan</a>
        </div>
        <div class="border-top pt-2">
            <a href="{{ url('/') }}" class="sidebar-link mb-1"><i class="bi bi-box-arrow-up-right"></i> Lihat Beranda</a>
            <button type="button"
                    class="sidebar-link sidebar-logout-btn w-100 border-0 bg-transparent"
                    data-bs-toggle="modal"
                    data-bs-target="#logoutConfirmModal">
                <i class="bi bi-box-arrow-left"></i> Keluar
            </button>
        </div>
    </div>
</div>

@include('partials.logout-modal')

{{-- Modal Konfirmasi Hapus Bersama Modul Admin --}}
<div class="modal fade" id="adminConfirmDeleteModal" tabindex="-1" aria-labelledby="adminConfirmDeleteModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form id="adminDeleteForm" method="POST" action="" class="modal-content border-0 shadow rounded-4">
            @csrf
            @method('DELETE')
            <div class="modal-header border-bottom">
                <h6 class="modal-title fw-bold text-dark" id="adminConfirmDeleteModalLabel">Konfirmasi Hapus</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body small text-muted">
                Apakah Anda yakin ingin menghapus <strong class="text-dark" id="adminDeleteItemLabel">item ini</strong>? Tindakan ini tidak dapat dibatalkan.
            </div>
            <div class="modal-footer border-top">
                <button type="button" class="btn btn-light btn-sm rounded-pill px-3" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-danger btn-sm rounded-pill px-3 fw-semibold">Ya, Hapus</button>
            </div>
        </form>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="{{ asset('js/admin/admin.js') }}?v={{ filemtime(public_path('js/admin/admin.js')) }}"></script>
</body>
</html>