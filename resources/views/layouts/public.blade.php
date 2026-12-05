<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'WB Adventure - Sewa Alat Outdoor Subang')</title>

    <!-- 1. Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Oswald:wght@600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">

    <!-- 2. Bootstrap 5.3 CSS & Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <!-- 3. CSS Vanilla kamu -->
    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
</head>
<body>

    <!--NAVBAR -->
    <nav class="navbar navbar-expand-lg navbar-light sticky-top py-3 navbar-wb">
    <div class="container">
        <a class="navbar-brand fw-bold font-display fs-4" href="{{ url('/') }}">
            <img src="{{ asset('images/logo-wb.png') }}" alt="Logo WB Adventure" class="navbar-logo me-2">
        </a>

        <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#navMenu">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="navMenu">
            <ul class="navbar-nav mx-auto gap-lg-3">
                <li class="nav-item"><a class="nav-link" href="{{ url('/') }}">Beranda</a></li>
                <li class="nav-item"><a class="nav-link" href="#katalog">Katalog Alat</a></li>
                <li class="nav-item"><a class="nav-link" href="#cara-sewa">Cara Sewa</a></li>
                <li class="nav-item"><a class="nav-link" href="#kontak">Kontak</a></li>
            </ul>

            <div class="d-flex align-items-center gap-2">
                <a href="#" class="btn btn-link text-dark text-decoration-none fw-semibold btn-sm px-3">Masuk</a>
                <a href="#" class="btn btn-utama btn-sm px-3 py-2">Daftar</a>
            </div>
        </div>
    </div>
</nav>

    <!-- BAGIAN 2: KONTEN UTAMA (Diisi oleh home.blade.php) -->
    <main>
        @yield('content')
    </main>

    <!-- BAGIAN 3: FOOTER -->
    <footer id="kontak" class="footer-wb text-white pt-5 pb-4 mt-5">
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

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>