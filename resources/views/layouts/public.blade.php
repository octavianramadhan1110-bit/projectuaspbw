<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'WB Adventure - Sewa Alat Outdoor Subang')</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Oswald:wght@600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="{{ asset('css/theme.css') }}?v={{ filemtime(public_path('css/theme.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/public/public.css') }}?v={{ filemtime(public_path('css/public/public.css')) }}">
</head>
<body>

    <nav class="navbar navbar-expand-lg navbar-light sticky-top py-3 navbar-wb">
        <div class="container">
            <a class="navbar-brand fw-bold font-display fs-4" href="{{ request()->routeIs('home') ? '#beranda' : url('/') }}">
                <img src="{{ asset('images/logo-wb.png') }}" alt="Logo WB Adventure" class="navbar-logo me-2">
            </a>

            <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#navMenu">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="navMenu">
                <ul class="navbar-nav mx-auto gap-lg-3">
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('home') ? 'active' : '' }}" data-nav-section="beranda" href="{{ request()->routeIs('home') ? '#beranda' : url('/#beranda') }}">Beranda</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" data-nav-section="katalog" href="{{ request()->routeIs('home') ? '#katalog' : url('/#katalog') }}">Katalog Alat</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" data-nav-section="cara-sewa" href="{{ request()->routeIs('home') ? '#cara-sewa' : url('/#cara-sewa') }}">Cara Sewa</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" data-nav-section="kontak" href="{{ request()->routeIs('home') ? '#kontak' : url('/#kontak') }}">Kontak</a>
                    </li>
                </ul>

                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <div class="d-none d-xl-inline-flex">
                        @include('partials.realtime-clock')
                    </div>
                    @guest
                        <a href="{{ route('login') }}" class="btn btn-wb btn-nav-login rounded-pill fw-semibold">
                            Masuk / Daftar
                        </a>
                    @else
                        @php
                            $user = Auth::user();
                            $dashboardUrl = match ($user->role) {
                                'owner' => route('owner.dashboard'),
                                'admin' => route('admin.dashboard'),
                                'kasir' => route('kasir.dashboard'),
                                default => route('customer.dashboard'),
                            };
                        @endphp

                        <div class="dropdown">
                            <button class="btn d-flex align-items-center gap-2 rounded-pill px-2 py-1 border bg-white shadow-sm dropdown-toggle btn-user-menu"
                                    type="button"
                                    data-bs-toggle="dropdown"
                                    aria-expanded="false">
                                <span class="d-inline-flex align-items-center justify-content-center rounded-circle text-white user-avatar-badge">
                                    <i class="bi bi-person fs-6"></i>
                                </span>
                                <span class="fw-semibold text-dark d-none d-sm-inline pe-1 user-menu-name">
                                    {{ $user->name }}
                                </span>
                            </button>

                            <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0 rounded-3 mt-2 p-2 user-dropdown-menu">
                                <li class="px-3 py-2 border-bottom mb-1">
                                    <div class="fw-semibold small text-dark">{{ $user->name }}</div>
                                    <div class="text-muted user-dropdown-email">{{ $user->email }}</div>
                                </li>
                                <li>
                                    <a class="dropdown-item rounded-2 small py-2 fw-medium" href="{{ $dashboardUrl }}">
                                        {{ $user->role === 'pelanggan' ? 'Pesanan Saya' : 'Dashboard' }}
                                    </a>
                                </li>
                                @if ($user->role === 'pelanggan')
                                    <li>
                                        <a class="dropdown-item rounded-2 small py-2 fw-medium" href="{{ route('customer.booking') }}">
                                            Keranjang
                                        </a>
                                    </li>
                                @endif
                                <li><hr class="dropdown-divider my-1"></li>
                                <li>
                                    <button type="button"
                                            class="dropdown-item rounded-2 small text-danger py-2 fw-medium"
                                            data-bs-toggle="modal"
                                            data-bs-target="#logoutConfirmModal">
                                        Keluar
                                    </button>
                                </li>
                            </ul>
                        </div>
                    @endguest
                </div>
            </div>
        </div>
    </nav>

    <main>
        @yield('content')
    </main>

    @php
        $footerInfo = \App\Models\Setting::operationalInfo();
        $footerWa   = \App\Models\Setting::whatsappDisplay();
    @endphp
    <footer class="footer-wb text-white pt-5 pb-4 mt-0">
        <div class="container">
            <div class="row g-4">
                <div class="col-md-4">
                    <h5 class="font-display text-white mb-2">WB ADVENTURE</h5>
                    <p class="small text-white-50 mb-1">{{ $footerInfo['alamat_basecamp'] }}</p>
                    <p class="small text-white-50 mb-0">Buka: {{ $footerInfo['jam_operasional'] }}</p>
                </div>
                <div class="col-md-4">
                    <h6 class="fw-bold text-white small text-uppercase mb-2 footer-heading">Menu</h6>
                    <div class="row row-cols-2 g-1 small">
                        <div><a href="{{ request()->routeIs('home') ? '#beranda' : url('/#beranda') }}" class="footer-link">Beranda</a></div>
                        <div><a href="{{ request()->routeIs('home') ? '#cara-sewa' : url('/#cara-sewa') }}" class="footer-link">Cara Sewa</a></div>
                        <div><a href="{{ request()->routeIs('home') ? '#katalog' : url('/#katalog') }}" class="footer-link">Katalog Alat</a></div>
                        <div><a href="{{ request()->routeIs('home') ? '#kontak' : url('/#kontak') }}" class="footer-link">Kontak</a></div>
                    </div>
                </div>
                <div class="col-md-4">
                    <h6 class="fw-bold text-white small text-uppercase mb-2 footer-heading">Hubungi Kami</h6>
                    <p class="small text-white-50 mb-1"><i class="bi bi-whatsapp me-2"></i>{{ $footerWa }}</p>
                    <p class="small text-white-50 mb-0"><i class="bi bi-instagram me-2"></i>@wbadventure.subang</p>
                </div>
            </div>
            <hr class="border-white border-opacity-10 my-4">
            <p class="small text-white-50 mb-0">© 2026 WB Adventure. All rights reserved.</p>
        </div>
    </footer>

    @include('partials.logout-modal')

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="{{ asset('js/public/public.js') }}?v={{ filemtime(public_path('js/public/public.js')) }}"></script>
</body>
</html>