<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Panel Admin - WB Adventure')</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Oswald:wght@600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
    @stack('styles')
</head>
<body>

<div class="admin-wrapper">
    {{-- SIDEBAR PUTIH --}}
    <aside class="admin-sidebar" id="adminSidebar">
        <div class="sidebar-brand d-flex justify-content-between align-items-center">
            <div class="d-flex align-items-center gap-2">
                <span class="brand-badge">
                    <i class="bi bi-compass-fill"></i>
                </span>
                <div>
                    <div class="font-display fw-bold fs-5 text-wb lh-1">WB ADVENTURE</div>
                    <div class="text-muted mt-1 fw-semibold" style="font-size: 0.68rem; letter-spacing: 0.6px;">ADMIN PANEL</div>
                </div>
            </div>
            <button type="button" class="btn btn-sm btn-light d-lg-none" id="closeSidebar">×</button>
        </div>

        <div class="p-3 flex-grow-1 d-flex flex-column justify-content-between">
            <div>
                <div class="text-uppercase text-muted fw-bold px-3 mb-2" style="font-size: 0.68rem; letter-spacing: 0.8px;">
                    Menu Utama
                </div>
                <nav class="nav flex-column gap-1">
                    <a class="nav-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}"
                       href="{{ route('admin.dashboard') }}">
                        <i class="bi bi-grid-1x2-fill"></i>
                        <span>Dashboard</span>
                    </a>
                    <a class="nav-link {{ request()->routeIs('admin.category.*') ? 'active' : '' }}"
                       href="{{ Route::has('admin.category.index') ? route('admin.category.index') : '#' }}">
                        <i class="bi bi-tags-fill"></i>
                        <span>Data Kategori</span>
                    </a>
                    <a class="nav-link {{ request()->routeIs('admin.equipment.*') ? 'active' : '' }}"
                       href="{{ Route::has('admin.equipment.index') ? route('admin.equipment.index') : '#' }}">
                        <i class="bi bi-box-seam-fill"></i>
                        <span>Inventaris Alat</span>
                    </a>
                </nav>

                <hr class="my-3 opacity-25">

                <div class="text-uppercase text-muted fw-bold px-3 mb-2" style="font-size: 0.68rem; letter-spacing: 0.8px;">
                    Akses Cepat
                </div>
                <nav class="nav flex-column gap-1">
                    <a class="nav-link" href="{{ url('/') }}" target="_blank">
                        <i class="bi bi-box-arrow-up-right"></i>
                        <span>Website Publik</span>
                    </a>
                </nav>
            </div>

            <div class="pt-3 border-top">
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="nav-link text-danger w-100 border-0 bg-transparent text-start">
                        <i class="bi bi-box-arrow-left"></i>
                        <span>Keluar Akun</span>
                    </button>
                </form>
            </div>
        </div>
    </aside>

    {{-- KONTEN KANAN --}}
    <div class="admin-main">
        <header class="admin-topbar d-flex justify-content-between align-items-center">
            <div class="d-flex align-items-center gap-3">
                <button type="button" class="btn btn-sm btn-outline-secondary d-lg-none" id="openSidebar">
                    <i class="bi bi-list fs-5"></i>
                </button>
                <div>
                    <h6 class="fw-bold mb-0 text-dark">@yield('page-title', 'Dashboard Admin')</h6>
                </div>
            </div>

            @auth
                <div class="dropdown">
                    <button class="btn d-flex align-items-center gap-2 rounded-pill px-2 py-1 border bg-white shadow-sm dropdown-toggle"
                            type="button"
                            data-bs-toggle="dropdown"
                            aria-expanded="false"
                            style="border-color: #e2e8f0 !important;">
                        <span class="d-inline-flex align-items-center justify-content-center rounded-circle text-white"
                              style="width: 30px; height: 30px; background-color: #1B4332;">
                            <i class="bi bi-person-fill small"></i>
                        </span>
                        <span class="fw-semibold text-dark d-none d-sm-inline pe-1" style="font-size: 0.85rem;">
                            {{ Auth::user()->name }}
                        </span>
                    </button>

                    <ul class="dropdown-menu dropdown-menu-end shadow border-0 rounded-3 mt-2 p-2" style="min-width: 210px;">
                        <li class="px-3 py-2 border-bottom mb-1">
                            <div class="fw-semibold small text-dark">{{ Auth::user()->name }}</div>
                            <div class="text-muted" style="font-size: 0.75rem;">{{ Auth::user()->email }}</div>
                        </li>
                        <li>
                            <a class="dropdown-item rounded-2 small py-2 fw-medium" href="{{ url('/') }}">
                                <i class="bi bi-house me-2 text-muted"></i>Beranda Publik
                            </a>
                        </li>
                        <li><hr class="dropdown-divider my-1"></li>
                        <li>
                            <form action="{{ route('logout') }}" method="POST">
                                @csrf
                                <button type="submit" class="dropdown-item rounded-2 small text-danger py-2 fw-medium">
                                    <i class="bi bi-box-arrow-left me-2"></i>Keluar
                                </button>
                            </form>
                        </li>
                    </ul>
                </div>
            @endauth
        </header>

        <main class="p-4 flex-grow-1">
            @if (session('success'))
                <div class="alert alert-success border-0 shadow-sm rounded-3 small mb-4 d-flex align-items-center gap-2">
                    <i class="bi bi-check-circle-fill"></i>
                    <span>{{ session('success') }}</span>
                </div>
            @endif

            @yield('content')
        </main>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const sidebar = document.getElementById('adminSidebar');
        const openBtn = document.getElementById('openSidebar');
        const closeBtn = document.getElementById('closeSidebar');

        if (openBtn && sidebar) openBtn.addEventListener('click', () => sidebar.classList.add('show'));
        if (closeBtn && sidebar) closeBtn.addEventListener('click', () => sidebar.classList.remove('show'));
    });
</script>
@stack('scripts')
</body>
</html>