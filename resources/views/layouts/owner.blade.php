<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Panel Owner - WB Adventure')</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Oswald:wght@600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="{{ asset('css/theme.css') }}?v={{ filemtime(public_path('css/theme.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/owner/owner.css') }}?v={{ filemtime(public_path('css/owner/owner.css')) }}">
</head>
<body>

<div class="d-flex">
    <aside class="owner-sidebar d-none d-lg-flex owner-sidebar-shell no-print">
        <div class="owner-brand-row">
            <img src="{{ asset('images/logo-wb.png') }}" alt="WB Adventure" class="owner-logo">
            <div>
                <div class="font-display fw-bold text-dark lh-1">WB ADVENTURE</div>
                <small class="text-muted fs-xs">Panel Owner</small>
            </div>
        </div>

        <nav class="flex-grow-1 overflow-auto">
            <div class="sidebar-label mt-0">Utama</div>
            <a href="{{ route('owner.dashboard') }}" class="sidebar-link mb-1 {{ request()->routeIs('owner.dashboard') ? 'active' : '' }}">
                <i class="bi bi-grid-1x2"></i> Dashboard Bisnis
            </a>

            <div class="sidebar-label">Laporan</div>
            <a href="{{ route('owner.report') }}" class="sidebar-link mb-1 {{ request()->routeIs('owner.report*') ? 'active' : '' }}">
                <i class="bi bi-file-earmark-bar-graph"></i> Transaksi &amp; Stok
            </a>
        </nav>

        <div class="pt-3 border-top">
            <a href="{{ url('/') }}" class="sidebar-link mb-1">
                <i class="bi bi-box-arrow-up-right"></i> Beranda
            </a>
            <button type="button"
                    class="sidebar-link sidebar-logout-btn w-100 border-0 bg-transparent"
                    data-bs-toggle="modal"
                    data-bs-target="#logoutConfirmModal">
                <i class="bi bi-box-arrow-left"></i> Keluar
            </button>
        </div>
    </aside>

    <div class="flex-grow-1 min-w-0 owner-main-wrap">
        <header class="owner-topbar no-print">
            <div class="d-flex align-items-center gap-2">
                <button class="btn btn-outline-secondary btn-sm d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#ownerMobileSidebar">
                    <i class="bi bi-list fs-5"></i>
                </button>
                <h5 class="fw-bold mb-0 text-dark">@yield('page-title', 'Dashboard Bisnis')</h5>
            </div>

            <div class="d-flex align-items-center gap-2 flex-wrap">
                <div class="d-none d-md-inline-flex">
                    @include('partials.realtime-clock')
                </div>
                <span class="badge owner-user-pill bg-wb-green-soft">
                    <i class="bi bi-person-badge me-1"></i> {{ Auth::user()->name }}
                </span>
            </div>
        </header>

        <main class="p-4 owner-content-body">
            @if (session('success'))
                <div class="alert alert-success alert-dismissible fade show owner-alert-toast no-print" role="alert">
                    <i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif

            @if (session('error'))
                <div class="alert alert-danger alert-dismissible fade show owner-alert-toast no-print" role="alert">
                    <i class="bi bi-exclamation-triangle-fill me-2"></i>{{ session('error') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif

            @yield('content')
        </main>
    </div>
</div>

<div class="offcanvas offcanvas-start owner-offcanvas no-print" tabindex="-1" id="ownerMobileSidebar">
    <div class="offcanvas-header border-bottom">
        <h6 class="offcanvas-title font-display fw-bold">WB ADVENTURE</h6>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button>
    </div>
    <div class="offcanvas-body d-flex flex-column p-3">
        <div class="flex-grow-1">
            <a href="{{ route('owner.dashboard') }}" class="sidebar-link mb-1 {{ request()->routeIs('owner.dashboard') ? 'active' : '' }}">
                <i class="bi bi-grid-1x2"></i> Dashboard Bisnis
            </a>
            <a href="{{ route('owner.report') }}" class="sidebar-link mb-1 {{ request()->routeIs('owner.report*') ? 'active' : '' }}">
                <i class="bi bi-file-earmark-bar-graph"></i> Transaksi &amp; Stok
            </a>
            <a href="{{ url('/') }}" class="sidebar-link mb-1">
                <i class="bi bi-box-arrow-up-right"></i> Beranda
            </a>
        </div>
        <div class="border-top pt-2">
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

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<script src="{{ asset('js/owner/owner.js') }}?v={{ filemtime(public_path('js/owner/owner.js')) }}"></script>
</body>
</html>
