
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'Dashboard Kasir') - WB Adventure</title>

    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

    <style>
        :root {
            --forest-green: #1B4332;
            --forest-hover: #143326;
            --content-bg: #f4f6f8;
        }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: var(--content-bg);
        }

        .sidebar {
            width: 250px;
            min-height: 100vh;
            background: #fff;
            position: fixed;
            top: 0;
            left: 0;
            padding: 24px 16px;
            box-shadow: 2px 0 10px rgba(0,0,0,.04);
            z-index: 1000;
        }

        .brand {
            color: var(--forest-green);
            font-size: 21px;
            font-weight: 700;
            text-decoration: none;
            display: block;
            margin-bottom: 35px;
        }

        .menu-label {
            font-size: 11px;
            color: #999;
            font-weight: 700;
            margin: 20px 12px 10px;
            text-transform: uppercase;
        }

        .sidebar .nav-link {
            color: #555;
            padding: 12px 14px;
            margin-bottom: 6px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: 14px;
        }

        .sidebar .nav-link:hover,
        .sidebar .nav-link.active {
            background: var(--forest-green);
            color: #fff;
        }

        .main-content {
            margin-left: 250px;
            padding: 25px 30px;
            min-height: 100vh;
        }

        .topbar {
            background: #fff;
            padding: 16px 22px;
            border-radius: 14px;
            margin-bottom: 25px;
            box-shadow: 0 2px 8px rgba(0,0,0,.03);
        }

        .content-card {
            background: #fff;
            border: 0;
            border-radius: 16px;
            box-shadow: 0 3px 12px rgba(0,0,0,.04);
        }

        .btn-forest {
            background: var(--forest-green);
            color: #fff;
        }

        .btn-forest:hover {
            background: var(--forest-hover);
            color: #fff;
        }

        @media (max-width: 768px) {
            .sidebar {
                width: 75px;
                padding: 20px 10px;
            }

            .brand {
                font-size: 0;
                text-align: center;
            }

            .brand i {
                font-size: 25px;
            }

            .sidebar .nav-link {
                justify-content: center;
                font-size: 0;
            }

            .sidebar .nav-link i {
                font-size: 20px;
            }

            .menu-label {
                display: none;
            }

            .main-content {
                margin-left: 75px;
                padding: 18px 12px;
            }
        }
    </style>

    @stack('styles')
</head>
<body>

    <!-- Sidebar -->
    <aside class="sidebar">
        <a href="#" class="brand">
            <i class="bi bi-compass"></i> WB ADVENTURE
        </a>

        <div class="menu-label">Menu Kasir</div>

        <nav class="nav flex-column">
            <a href="#" class="nav-link active">
                <i class="bi bi-grid"></i>
                Dashboard
            </a>

            <a href="#" class="nav-link">
                <i class="bi bi-receipt"></i>
                Transaksi
            </a>

            <a href="#" class="nav-link">
                <i class="bi bi-box-arrow-in-down"></i>
                Pengembalian
            </a>

            <a href="#" class="nav-link">
                <i class="bi bi-clock-history"></i>
                Riwayat Transaksi
            </a>
        </nav>

        <div class="menu-label">Akun</div>

        <nav class="nav flex-column">
            <a href="#" class="nav-link">
                <i class="bi bi-person-circle"></i>
                Profil
            </a>
        </nav>
    </aside>

    <!-- Main Content -->
    <main class="main-content">

        <div class="topbar d-flex justify-content-between align-items-center">
            <div>
                <h5 class="mb-1 fw-bold">@yield('page-title', 'Dashboard Kasir')</h5>
                <small class="text-muted">Sistem Informasi WB Adventure</small>
            </div>

            <div class="d-flex align-items-center gap-2">
                <i class="bi bi-person-circle fs-4 text-success"></i>
                <div>
                    <div class="fw-semibold small">
                        {{ Auth::user()->name ?? 'Kasir' }}
                    </div>
                    <small class="text-muted">Kasir</small>
                </div>
            </div>
        </div>

        @yield('content')

    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

    @stack('scripts')
</body>
</html>
