<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'WB Adventure - Sewa Alat Outdoor Subang')</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Oswald:wght@600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="{{ asset('css/style.css') }}?v={{ filemtime(public_path('css/style.css')) }}">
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
                        <a class="nav-link" href="{{ request()->routeIs('home') ? '#beranda' : url('/#beranda') }}">Beranda</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="{{ request()->routeIs('home') ? '#katalog' : url('/#katalog') }}">Katalog Alat</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="{{ request()->routeIs('home') ? '#cara-sewa' : url('/#cara-sewa') }}">Cara Sewa</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="{{ request()->routeIs('home') ? '#kontak' : url('/#kontak') }}">Kontak</a>
                    </li>
                </ul>

                <div class="d-flex align-items-center gap-2">
                    @guest
                        <a href="{{ route('login') }}" class="btn btn-outline-success btn-sm rounded-pill px-3 fw-semibold"
                           style="color: #1B4332; border-color: #1B4332;">
                            Masuk
                        </a>
                        <a href="{{ route('register') }}" class="btn btn-sm rounded-pill px-3 py-2 fw-semibold text-white"
                           style="background-color: #1B4332;">
                            Daftar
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
                            <button class="btn d-flex align-items-center gap-2 rounded-pill px-2 py-1 border bg-white shadow-sm dropdown-toggle"
                                    type="button"
                                    data-bs-toggle="dropdown"
                                    aria-expanded="false"
                                    style="border-color: #e5e7eb !important;">
                                <span class="d-inline-flex align-items-center justify-content-center rounded-circle text-white"
                                      style="width: 32px; height: 32px; background-color: #1B4332;">
                                    <i class="bi bi-person fs-6"></i>
                                </span>
                                <span class="fw-semibold text-dark d-none d-sm-inline pe-1" style="font-size: 0.85rem;">
                                    {{ $user->name }}
                                </span>
                            </button>

                            <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0 rounded-3 mt-2 p-2" style="min-width: 215px;">
                                <li class="px-3 py-2 border-bottom mb-1">
                                    <div class="fw-semibold small text-dark">{{ $user->name }}</div>
                                    <div class="text-muted" style="font-size: 0.75rem;">{{ $user->email }}</div>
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
                                    <form action="{{ route('logout') }}" method="POST">
                                        @csrf
                                        <button type="submit" class="dropdown-item rounded-2 small text-danger py-2 fw-medium">
                                            Keluar
                                        </button>
                                    </form>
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

    <footer class="footer-wb text-white pt-5 pb-4 mt-5">
        <div class="container">
            <div class="row g-4">
                <div class="col-md-4">
                    <h5 class="font-display text-white">WB ADVENTURE</h5>
                    <p class="small text-white-50">Penyewaan perlengkapan camping, hiking, dan outdoor terpercaya di Subang.</p>
                </div>
                <div class="col-md-4">
                    <h6 class="font-display text-white">JAM OPERASIONAL</h6>
                    <p class="small text-white-50 mb-1">Senin - Minggu: 08.00 - 21.00 WIB</p>
                    <p class="small text-white-50">Basecamp: Subang, Jawa Barat</p>
                </div>
                <div class="col-md-4">
                    <h6 class="font-display text-white">HUBUNGI KAMI</h6>
                    <p class="small text-white-50 mb-1"><i class="bi bi-whatsapp me-2"></i>0812-3456-7890</p>
                    <p class="small text-white-50"><i class="bi bi-instagram me-2"></i>@wbadventure.subang</p>
                </div>
            </div>
            <hr class="border-secondary my-4">
            <p class="text-center small text-white-50 mb-0">© 2026 WB Adventure. All rights reserved.</p>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const navbar = document.querySelector('.navbar-wb');
            const navCollapse = document.getElementById('navMenu');

            function scrollToSection(hash, smooth = true) {
                if (!hash || hash === '#') return false;
                const target = document.querySelector(hash);
                if (!target) return false;

                if (navCollapse && navCollapse.classList.contains('show')) {
                    bootstrap.Collapse.getOrCreateInstance(navCollapse).hide();
                }

                const navHeight = navbar ? navbar.getBoundingClientRect().height : 0;
                // Masuk +16px ke dalam padding putih section agar celah judul pas dan bagian atas tidak bocor
                const extraTrim = hash === '#beranda' ? 0 : 16;
                const targetTop = target.getBoundingClientRect().top + window.scrollY - navHeight + extraTrim;

                window.scrollTo({
                    top: Math.max(0, targetTop),
                    behavior: smooth ? 'smooth' : 'auto'
                });
                return true;
            }

            document.querySelectorAll('a[href^="#"], a[href*="/#"]').forEach((link) => {
                link.addEventListener('click', function (e) {
                    const url = new URL(this.href, window.location.origin);
                    if (url.pathname === window.location.pathname && url.hash) {
                        if (scrollToSection(url.hash, true)) {
                            e.preventDefault();
                            history.pushState(null, '', url.hash);
                        }
                    }
                });
            });

            if (window.location.hash) {
                setTimeout(() => scrollToSection(window.location.hash, false), 80);
            }
        });
    </script>
</body>
</html>