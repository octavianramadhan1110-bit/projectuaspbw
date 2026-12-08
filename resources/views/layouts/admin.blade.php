<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Admin Panel - WB Adventure')</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Oswald:wght@600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background-color: #F4F6F8;
            color: #1F2937;
        }
        .font-display {
            font-family: 'Oswald', sans-serif;
            letter-spacing: 0.5px;
        }
        .admin-sidebar {
            width: 260px;
            min-height: 100vh;
            background-color: #FFFFFF;
            border-right: 1px solid #E5E7EB;
        }
        .sidebar-link {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding: 0.65rem 0.95rem;
            border-radius: 10px;
            color: #4B5563;
            font-weight: 500;
            font-size: 0.9rem;
            text-decoration: none;
            transition: all 0.15s ease;
        }
        .sidebar-link:hover {
            background-color: #F3F4F6;
            color: #1B4332;
        }
        .sidebar-link.active {
            background-color: #1B4332;
            color: #FFFFFF;
            font-weight: 600;
        }
        .sidebar-label {
            font-size: 0.7rem;
            font-weight: 700;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            color: #9CA3AF;
            padding: 0 0.95rem;
            margin: 1.1rem 0 0.4rem;
        }
        .card-clean {
            background: #FFFFFF;
            border: 1px solid #E5E7EB;
            border-radius: 14px;
        }
    </style>
</head>
<body>

<div class="d-flex">
    {{-- Sidebar Putih Desktop --}}
    <aside class="admin-sidebar d-none d-lg-flex flex-column p-3 position-sticky top-0" style="height: 100vh;">
        <div class="d-flex align-items-center gap-2 px-2 py-2 mb-3 border-bottom">
            <img src="{{ asset('images/logo-wb.png') }}" alt="WB Adventure" style="height: 38px; object-fit: contain;">
            <div>
                <div class="font-display fw-bold text-dark lh-1">WB ADVENTURE</div>
                <small class="text-muted" style="font-size: 0.72rem;">Panel Administrator</small>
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
            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button type="submit" class="sidebar-link w-100 border-0 bg-transparent text-danger">
                    <i class="bi bi-box-arrow-left"></i> Keluar
                </button>
            </form>
        </div>
    </aside>

    {{-- Konten Utama --}}
    <div class="flex-grow-1 min-w-0">
        {{-- Topbar --}}
        <header class="bg-white border-bottom px-4 py-3 d-flex justify-content-between align-items-center sticky-top">
            <div class="d-flex align-items-center gap-2">
                <button class="btn btn-outline-secondary btn-sm d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#mobileSidebar">
                    <i class="bi bi-list fs-5"></i>
                </button>
                <h5 class="fw-bold mb-0 text-dark">@yield('page-title', 'Dashboard Admin')</h5>
            </div>

            <div class="d-flex align-items-center gap-2">
                <span class="badge rounded-pill px-3 py-2" style="background-color: #E8F5E9; color: #1B4332;">
                    <i class="bi bi-shield-check me-1"></i> {{ Auth::user()->name }}
                </span>
            </div>
        </header>

        <main class="p-4">
            {{-- Alert Notifikasi --}}
            @if (session('success'))
                <div class="alert alert-success alert-dismissible fade show rounded-3 border-0 shadow-sm" role="alert">
                    <i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif

            @if (session('error'))
                <div class="alert alert-danger alert-dismissible fade show rounded-3 border-0 shadow-sm" role="alert">
                    <i class="bi bi-exclamation-triangle-fill me-2"></i>{{ session('error') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif

            @if ($errors->any())
                <div class="alert alert-danger alert-dismissible fade show rounded-3 border-0 shadow-sm" role="alert">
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
<div class="offcanvas offcanvas-start" tabindex="-1" id="mobileSidebar" style="width: 260px;">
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
        <form action="{{ route('logout') }}" method="POST" class="border-top pt-2">
            @csrf
            <button type="submit" class="sidebar-link w-100 border-0 bg-transparent text-danger"><i class="bi bi-box-arrow-left"></i> Keluar</button>
        </form>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>