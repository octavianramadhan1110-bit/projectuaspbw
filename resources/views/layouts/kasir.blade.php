<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Kasir Panel - WB Adventure')</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Oswald:wght@600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="{{ asset('css/theme.css') }}?v={{ filemtime(public_path('css/theme.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/kasir/kasir.css') }}?v={{ filemtime(public_path('css/kasir/kasir.css')) }}">
</head>
<body>

<div class="d-flex">
    {{-- Sidebar Putih Desktop --}}
    <aside class="kasir-sidebar d-none d-lg-flex flex-column p-3 position-sticky top-0 no-print">
        <div class="d-flex align-items-center gap-2 px-2 py-2 mb-3 border-bottom">
            <img src="{{ asset('images/logo-wb.png') }}" alt="WB Adventure" class="kasir-logo">
            <div>
                <div class="font-display fw-bold text-dark lh-1">WB ADVENTURE</div>
                <small class="text-muted fs-xs">Panel Kasir</small>
            </div>
        </div>

        <nav class="flex-grow-1 overflow-auto">
            <div class="sidebar-label mt-0">Menu Utama</div>
            <a href="{{ route('kasir.dashboard') }}" class="sidebar-link mb-1 {{ request()->routeIs('kasir.dashboard') ? 'active' : '' }}">
                <i class="bi bi-grid-1x2"></i> Dashboard
            </a>

            <div class="sidebar-label">Operasional Sewa</div>
            <a href="{{ route('kasir.transactions.index') }}" class="sidebar-link mb-1 {{ request()->routeIs('kasir.transactions.index') && request('status') !== 'completed' ? 'active' : '' }}">
                <i class="bi bi-receipt"></i> Transaksi &amp; Verifikasi
            </a>
            <a href="{{ route('kasir.transactions.create') }}" class="sidebar-link mb-1 {{ request()->routeIs('kasir.transactions.create') ? 'active' : '' }}">
                <i class="bi bi-plus-circle"></i> Input Booking Manual
            </a>
            <a href="{{ route('kasir.returns.index') }}" class="sidebar-link mb-1 {{ request()->routeIs('kasir.returns.*') ? 'active' : '' }}">
                <i class="bi bi-box-arrow-in-down"></i> Pengembalian &amp; Denda
            </a>
            <a href="{{ route('kasir.transactions.index', ['status' => 'completed']) }}" class="sidebar-link mb-1 {{ request()->routeIs('kasir.transactions.index') && request('status') === 'completed' ? 'active' : '' }}">
                <i class="bi bi-clock-history"></i> Riwayat Selesai
            </a>
        </nav>

        <div class="pt-3 border-top">
            <a href="{{ url('/') }}" class="sidebar-link mb-1">
                <i class="bi bi-box-arrow-up-right"></i> Lihat Beranda
            </a>
            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button type="submit" class="sidebar-link sidebar-logout-btn w-100 border-0 bg-transparent">
                    <i class="bi bi-box-arrow-left"></i> Keluar
                </button>
            </form>
        </div>
    </aside>

    {{-- Konten Utama --}}
    <div class="flex-grow-1 min-w-0">
        {{-- Topbar --}}
        <header class="kasir-topbar bg-white border-bottom px-4 py-3 d-flex justify-content-between align-items-center sticky-top no-print">
            <div class="d-flex align-items-center gap-2">
                <button class="btn btn-outline-secondary btn-sm d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#mobileKasirSidebar">
                    <i class="bi bi-list fs-5"></i>
                </button>
                <h5 class="fw-bold mb-0 text-dark">@yield('page-title', 'Ringkasan Operasional Kasir')</h5>
            </div>

            <div class="d-flex align-items-center gap-3">
                <span class="text-muted d-none d-sm-inline kasir-topbar-date">
                    <i class="bi bi-calendar3 me-1"></i>{{ now()->format('d M Y') }}
                </span>
                <span class="badge rounded-pill px-3 py-2 bg-wb-green-soft">
                    <i class="bi bi-person-badge me-1"></i> {{ Auth::user()->name ?? 'Kasir' }}
                </span>
            </div>
        </header>

        <main class="p-4">
            @if (session('success'))
                <div class="alert alert-success alert-dismissible fade show rounded-3 border-0 shadow-sm no-print" role="alert">
                    <i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif

            @if (session('error'))
                <div class="alert alert-danger alert-dismissible fade show rounded-3 border-0 shadow-sm no-print" role="alert">
                    <i class="bi bi-exclamation-triangle-fill me-2"></i>{{ session('error') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif

            @if ($errors->any())
                <div class="alert alert-danger alert-dismissible fade show rounded-3 border-0 shadow-sm no-print" role="alert">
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
<div class="offcanvas offcanvas-start kasir-offcanvas no-print" tabindex="-1" id="mobileKasirSidebar">
    <div class="offcanvas-header border-bottom">
        <h6 class="offcanvas-title font-display fw-bold">WB ADVENTURE</h6>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button>
    </div>
    <div class="offcanvas-body d-flex flex-column p-3">
        <div class="flex-grow-1">
            <a href="{{ route('kasir.dashboard') }}" class="sidebar-link mb-1 {{ request()->routeIs('kasir.dashboard') ? 'active' : '' }}"><i class="bi bi-grid-1x2"></i> Dashboard</a>
            <a href="{{ route('kasir.transactions.index') }}" class="sidebar-link mb-1 {{ request()->routeIs('kasir.transactions.index') && request('status') !== 'completed' ? 'active' : '' }}"><i class="bi bi-receipt"></i> Transaksi &amp; Verifikasi</a>
            <a href="{{ route('kasir.transactions.create') }}" class="sidebar-link mb-1 {{ request()->routeIs('kasir.transactions.create') ? 'active' : '' }}"><i class="bi bi-plus-circle"></i> Input Booking Manual</a>
            <a href="{{ route('kasir.returns.index') }}" class="sidebar-link mb-1 {{ request()->routeIs('kasir.returns.*') ? 'active' : '' }}"><i class="bi bi-box-arrow-in-down"></i> Pengembalian &amp; Denda</a>
            <a href="{{ route('kasir.transactions.index', ['status' => 'completed']) }}" class="sidebar-link mb-1 {{ request()->routeIs('kasir.transactions.index') && request('status') === 'completed' ? 'active' : '' }}"><i class="bi bi-clock-history"></i> Riwayat Selesai</a>
        </div>
        <div class="border-top pt-2">
            <a href="{{ url('/') }}" class="sidebar-link mb-1"><i class="bi bi-box-arrow-up-right"></i> Lihat Beranda</a>
            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button type="submit" class="sidebar-link sidebar-logout-btn w-100 border-0 bg-transparent"><i class="bi bi-box-arrow-left"></i> Keluar</button>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="{{ asset('js/kasir/kasir.js') }}?v={{ filemtime(public_path('js/kasir/kasir.js')) }}"></script>
</body>
</html>
