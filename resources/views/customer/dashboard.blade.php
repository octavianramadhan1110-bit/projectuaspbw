@extends('layouts.customer')

@section('title', 'Pesanan Saya - WB Adventure')

@section('content')
@php
    $totalItemKeranjang  = collect(session('keranjang', []))->sum('qty');
    $activeBookingsCount = ($stats['booking'] ?? 0) + ($stats['dipinjam'] ?? 0);
    $userInitial         = strtoupper(mb_substr($user->name ?? 'P', 0, 1));
    $sidebarWaText       = urlencode("Halo Admin WB Adventure, saya {$user->name} ingin menanyakan informasi penyewaan alat.");

    // Label status seragam lintas Pelanggan & Kasir:
    // Belum Bayar -> Menunggu Cek Kasir -> Siap Diambil -> Sedang Disewa -> Selesai / Dibatalkan
    $statusMap = [
        'pending'             => ['label' => 'Belum Bayar', 'class' => 'bg-warning bg-opacity-10 text-warning-emphasis border border-warning border-opacity-25'],
        'menunggu_pembayaran' => ['label' => 'Belum Bayar', 'class' => 'bg-warning bg-opacity-10 text-warning-emphasis border border-warning border-opacity-25'],
        'menunggu_verifikasi' => ['label' => 'Menunggu Cek Kasir', 'class' => 'bg-warning bg-opacity-10 text-warning-emphasis border border-warning border-opacity-25'],
        'confirmed'           => ['label' => 'Siap Diambil', 'class' => 'bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25'],
        'dikonfirmasi'        => ['label' => 'Siap Diambil', 'class' => 'bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25'],
        'ongoing'             => ['label' => 'Sedang Disewa', 'class' => 'bg-info bg-opacity-10 text-info-emphasis border border-info border-opacity-25'],
        'diambil'             => ['label' => 'Sedang Disewa', 'class' => 'bg-info bg-opacity-10 text-info-emphasis border border-info border-opacity-25'],
        'completed'           => ['label' => 'Selesai', 'class' => 'bg-success bg-opacity-10 text-success border border-success border-opacity-25'],
        'selesai'             => ['label' => 'Selesai', 'class' => 'bg-success bg-opacity-10 text-success border border-success border-opacity-25'],
        'cancelled'           => ['label' => 'Dibatalkan', 'class' => 'bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25'],
        'dibatalkan'          => ['label' => 'Dibatalkan', 'class' => 'bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25'],
    ];

    $paymentLabelMap = [
        'valid'    => ['label' => 'Terverifikasi', 'class' => 'text-success'],
        'verified' => ['label' => 'Terverifikasi', 'class' => 'text-success'],
        'ditolak'  => ['label' => 'Bukti Ditolak', 'class' => 'text-danger'],
        'rejected' => ['label' => 'Bukti Ditolak', 'class' => 'text-danger'],
        'pending'  => ['label' => 'Menunggu Cek Kasir', 'class' => 'text-warning-emphasis'],
        'menunggu' => ['label' => 'Menunggu Cek Kasir', 'class' => 'text-warning-emphasis'],
    ];

    $pendingStatuses   = ['pending', 'menunggu_pembayaran', 'menunggu_verifikasi'];
    $confirmedStatuses = ['confirmed', 'dikonfirmasi'];
@endphp

<section class="py-5 customer-section">
    <div class="container">

        @if (session('success'))
            <div class="alert alert-success border-0 shadow-sm rounded-3 small mb-4">
                <i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}
            </div>
        @endif

        @if (session('error'))
            <div class="alert alert-danger border-0 shadow-sm rounded-3 small mb-4">
                <i class="bi bi-exclamation-triangle-fill me-2"></i>{{ session('error') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="alert alert-danger border-0 shadow-sm rounded-3 small mb-4">
                <ul class="mb-0 ps-3">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="row g-4 align-items-start">
            {{-- SIDEBAR KIRI --}}
            <div class="col-lg-3 customer-sidebar-sticky">
                <div class="card border-0 shadow-sm rounded-4 overflow-hidden bg-white">
                    <div class="customer-profile-banner p-3">
                        <div class="d-flex align-items-center gap-3">
                            <div class="customer-avatar-ring">{{ $userInitial }}</div>
                            <div class="min-w-0">
                                <div class="text-uppercase fw-bold customer-eyebrow text-wb-orange-light">
                                    Pelanggan WB
                                </div>
                                <div class="fw-bold text-white text-truncate">{{ $user->name }}</div>
                                <div class="customer-profile-sub text-truncate">{{ $user->email }}</div>
                            </div>
                        </div>
                    </div>

                    <div class="p-3">
                        <div class="nav flex-column nav-pills gap-1" id="account-tabs" role="tablist">
                            <button class="nav-link active text-start small fw-semibold py-2 px-3 rounded-3 d-flex justify-content-between align-items-center"
                                    id="tab-ringkasan"
                                    data-bs-toggle="pill"
                                    data-bs-target="#pane-ringkasan"
                                    type="button"
                                    role="tab">
                                <span class="d-flex align-items-center gap-2">
                                    <i class="bi bi-clock-history"></i>
                                    <span>Riwayat Sewa</span>
                                </span>
                                @if ($activeBookingsCount > 0)
                                    <span class="badge rounded-pill customer-nav-badge">
                                        {{ $activeBookingsCount }}
                                    </span>
                                @endif
                            </button>

                            <button class="nav-link text-start small fw-semibold py-2 px-3 rounded-3 d-flex align-items-center gap-2"
                                    id="tab-profil"
                                    data-bs-toggle="pill"
                                    data-bs-target="#pane-profil"
                                    type="button"
                                    role="tab">
                                <i class="bi bi-person-gear"></i>
                                <span>Profil &amp; Akun</span>
                            </button>

                            <a class="nav-link text-start small fw-semibold py-2 px-3 rounded-3 d-flex justify-content-between align-items-center text-dark"
                               href="{{ route('customer.booking') }}">
                                <span class="d-flex align-items-center gap-2">
                                    <i class="bi bi-cart3"></i>
                                    <span>Keranjang</span>
                                </span>
                                @if ($totalItemKeranjang > 0)
                                    <span class="badge rounded-pill text-white bg-wb-green">
                                        {{ $totalItemKeranjang }}
                                    </span>
                                @endif
                            </a>
                        </div>

                        <hr class="my-3 text-muted opacity-25">

                        <form action="{{ route('logout') }}" method="POST">
                            @csrf
                            <button type="submit" class="btn btn-customer-logout w-100 rounded-3 small fw-semibold py-2 d-flex align-items-center justify-content-center gap-2">
                                <i class="bi bi-box-arrow-left"></i>
                                <span>Keluar Akun</span>
                            </button>
                        </form>
                    </div>
                </div>

                {{-- Kartu Info Bantuan Basecamp --}}
                <div class="card border-0 shadow-sm rounded-4 bg-white p-3 mt-3">
                    <div class="d-flex align-items-center gap-2 mb-2">
                        <span class="badge rounded-3 p-2 bg-wb-green-soft">
                            <i class="bi bi-headset"></i>
                        </span>
                        <div>
                            <div class="fw-bold small text-dark lh-1">Butuh Bantuan?</div>
                            <div class="text-muted fs-xs mt-1">Buka tiap hari 08.00 &ndash; 21.00 WIB</div>
                        </div>
                    </div>
                    <p class="text-muted fs-xs mb-3">
                        Butuh bantuan jadwal atau perubahan alat? Hubungi Admin basecamp.
                    </p>
                    <a href="{{ $waBaseUrl }}?text={{ $sidebarWaText }}"
                       target="_blank"
                       rel="noopener"
                       class="btn btn-outline-wb btn-sm rounded-pill w-100 fw-semibold">
                        <i class="bi bi-whatsapp me-1"></i> Chat Admin
                    </a>
                </div>
            </div>

            {{-- KONTEN UTAMA KANAN --}}
            <div class="col-lg-9">
                <div class="tab-content" id="account-tabs-content">

                    {{-- TAB 1: RIWAYAT SEWA --}}
                    <div class="tab-pane fade show active" id="pane-ringkasan" role="tabpanel">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
                            <div>
                                <h4 class="fw-bold text-dark mb-1">Pesanan Saya</h4>
                                <p class="text-muted small mb-0">Pantau status sewa, jadwal, dan pembayaran.</p>
                            </div>
                            <a href="{{ route('home') }}#katalog" class="btn btn-wb btn-sm fw-semibold px-4 py-2 rounded-pill shadow-sm">
                                <i class="bi bi-plus-lg me-1"></i> Sewa Alat
                            </a>
                        </div>

                        {{-- 3 KARTU RINGKASAN --}}
                        <div class="row g-3 mb-4">
                            <div class="col-md-4">
                                <div class="card shadow-sm rounded-4 p-3 bg-white h-100 customer-stat-card">
                                    <div class="d-flex align-items-center justify-content-between">
                                        <div>
                                            <div class="text-muted small mb-1">Belum Bayar / Cek Kasir</div>
                                            <div class="fs-3 fw-bold text-wb-orange lh-1">{{ $stats['booking'] ?? 0 }}</div>
                                        </div>
                                        <span class="customer-stat-icon bg-wb-orange-soft">
                                            <i class="bi bi-hourglass-split"></i>
                                        </span>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="card shadow-sm rounded-4 p-3 bg-white h-100 customer-stat-card">
                                    <div class="d-flex align-items-center justify-content-between">
                                        <div>
                                            <div class="text-muted small mb-1">Sedang Disewa</div>
                                            <div class="fs-3 fw-bold text-wb-green lh-1">{{ $stats['dipinjam'] ?? 0 }}</div>
                                        </div>
                                        <span class="customer-stat-icon bg-wb-green-soft">
                                            <i class="bi bi-backpack2"></i>
                                        </span>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="card shadow-sm rounded-4 p-3 bg-white h-100 customer-stat-card">
                                    <div class="d-flex align-items-center justify-content-between">
                                        <div>
                                            <div class="text-muted small mb-1">Selesai</div>
                                            <div class="fs-3 fw-bold text-dark lh-1">{{ $stats['selesai'] ?? 0 }}</div>
                                        </div>
                                        <span class="customer-stat-icon bg-light text-secondary">
                                            <i class="bi bi-check2-circle"></i>
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- ALERT OTOMATIS BELUM LUNAS --}}
                        @php
                            $unpaidBookings = $riwayatSewa->filter(function ($b) {
                                $isCancelledRow = in_array($b->status, ['cancelled', 'dibatalkan'], true);
                                $needsPayAlert  = ($b->paid_amount ?? 0) > 0 || in_array($b->status, ['confirmed', 'dikonfirmasi', 'ongoing', 'diambil', 'completed', 'selesai'], true);
                                return !$isCancelledRow && ($b->remaining_amount ?? 0) > 0 && $needsPayAlert;
                            });
                        @endphp

                        @if ($unpaidBookings->isNotEmpty())
                            <div class="alert alert-warning border-0 shadow-sm rounded-4 p-3 mb-4 small d-flex flex-wrap justify-content-between align-items-center gap-2">
                                <div>
                                    <i class="bi bi-exclamation-triangle-fill text-wb-orange me-2"></i>
                                    <strong>Sisa Tagihan:</strong> {{ $unpaidBookings->count() }} pesanan · <strong>Rp {{ number_format($unpaidBookings->sum('remaining_amount'), 0, ',', '.') }}</strong> (dilunasi di basecamp).
                                </div>
                                @if ($unpaidBookings->count() === 1)
                                    <a href="{{ route('customer.booking.show', $unpaidBookings->first()->id) }}" class="btn btn-sm btn-wb rounded-pill px-3 fw-semibold">
                                        Lihat Detail
                                    </a>
                                @endif
                            </div>
                        @endif

                        {{-- DAFTAR PESANAN --}}
                        <div class="card border-0 shadow-sm rounded-4 bg-white">
                            <div class="card-header bg-white border-bottom py-3 px-4 d-flex flex-wrap justify-content-between align-items-center gap-3">
                                <div>
                                    <h6 class="fw-bold mb-0 text-dark">Daftar Pesanan ({{ $riwayatSewa->count() }})</h6>
                                </div>
                                @if ($riwayatSewa->isNotEmpty())
                                    <div class="input-group input-group-sm booking-search-wrap">
                                        <span class="input-group-text bg-light border-end-0 text-muted">
                                            <i class="bi bi-search"></i>
                                        </span>
                                        <input type="search"
                                               id="booking-search-input"
                                               class="form-control bg-light border-start-0"
                                               placeholder="Cari kode / alat...">
                                    </div>
                                @endif
                            </div>

                            <div class="card-body p-4">
                                @if ($riwayatSewa->isEmpty())
                                    <div class="text-center py-5">
                                        <div class="text-muted mb-2"><i class="bi bi-bag-x fs-1"></i></div>
                                        <h6 class="fw-semibold text-dark mb-1">Belum ada riwayat penyewaan</h6>
                                        <p class="text-muted small mb-4">
                                            Pesanan tenda, carrier, atau perlengkapan camping yang kamu booking akan tercatat di sini.
                                        </p>
                                        <a href="{{ route('home') }}#katalog"
                                           class="btn btn-wb btn-sm fw-semibold px-4 py-2 rounded-pill">
                                            Mulai Pilih Alat
                                        </a>
                                    </div>
                                @else
                                    <div class="d-flex flex-wrap gap-2 mb-4" id="booking-status-filters">
                                        <button type="button" class="btn btn-sm rounded-pill px-3 btn-filter btn-booking-filter active" data-status="all">Semua</button>
                                        <button type="button" class="btn btn-sm rounded-pill px-3 btn-filter btn-booking-filter" data-status="pending">Belum Bayar / Cek Kasir</button>
                                        <button type="button" class="btn btn-sm rounded-pill px-3 btn-filter btn-booking-filter" data-status="confirmed">Siap Diambil</button>
                                        <button type="button" class="btn btn-sm rounded-pill px-3 btn-filter btn-booking-filter" data-status="ongoing">Sedang Disewa</button>
                                        <button type="button" class="btn btn-sm rounded-pill px-3 btn-filter btn-booking-filter" data-status="completed">Selesai</button>
                                        <button type="button" class="btn btn-sm rounded-pill px-3 btn-filter btn-booking-filter" data-status="cancelled">Dibatalkan</button>
                                    </div>

                                    <div class="d-flex flex-column gap-3">
                                        @foreach ($riwayatSewa as $item)
                                            @php
                                                $badge = $statusMap[$item->status] ?? [
                                                    'label' => ucfirst(str_replace('_', ' ', (string) $item->status)),
                                                    'class' => 'bg-secondary bg-opacity-10 text-secondary border border-secondary border-opacity-25',
                                                ];
                                                $startFormatted  = $item->start_date ? \Carbon\Carbon::parse($item->start_date)->format('d M Y') : '-';
                                                $endFormatted    = $item->end_date ? \Carbon\Carbon::parse($item->end_date)->format('d M Y') : '-';
                                                $createdText     = $item->created_at ? \Carbon\Carbon::parse($item->created_at)->format('d M Y, H:i') : '-';
                                                $isPending       = in_array($item->status, $pendingStatuses, true);
                                                $isConfirmed     = in_array($item->status, $confirmedStatuses, true);
                                                $isCancelled     = in_array($item->status, ['cancelled', 'dibatalkan'], true);
                                                $hasPaymentProof = in_array($item->payment_status, ['pending', 'menunggu', 'valid', 'verified'], true);
                                                if ($isPending && $hasPaymentProof) {
                                                    $badge['label'] = 'Menunggu Cek Kasir';
                                                }
                                                $payInfo = $item->payment_status
                                                    ? ($paymentLabelMap[$item->payment_status] ?? ['label' => ucfirst($item->payment_status), 'class' => 'text-muted'])
                                                    : ['label' => 'Belum Bayar', 'class' => 'text-muted'];
                                                $statusGroup    = match ($item->status) {
                                                    'pending', 'menunggu_pembayaran', 'menunggu_verifikasi' => 'pending',
                                                    'confirmed', 'dikonfirmasi' => 'confirmed',
                                                    'ongoing', 'diambil' => 'ongoing',
                                                    'completed', 'selesai' => 'completed',
                                                    'cancelled', 'dibatalkan' => 'cancelled',
                                                    default => 'other',
                                                };
                                                $searchText = strtolower(trim(($item->code ?? '') . ' ' . ($item->ringkasan_alat ?? '')));
                                            @endphp

                                            <div class="booking-order-card p-3 p-md-4 booking-history-row"
                                                 data-status-group="{{ $statusGroup }}"
                                                 data-search="{{ $searchText }}">
                                                {{-- Header Kartu Pesanan --}}
                                                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pb-3 border-bottom">
                                                    <div class="d-flex flex-wrap align-items-center gap-2">
                                                        <span class="fw-bold text-wb-green">
                                                            <i class="bi bi-receipt me-1"></i>{{ $item->code ?? '-' }}
                                                        </span>
                                                        @if (!$isCancelled)
                                                            <span class="text-muted fs-xs">&bull;</span>
                                                            @if (($item->paid_amount ?? 0) > 0 && ($item->remaining_amount ?? 0) === 0)
                                                                <span class="fs-xs fw-semibold text-success">
                                                                    <i class="bi bi-wallet2 me-1"></i>Lunas
                                                                </span>
                                                            @elseif (($item->paid_amount ?? 0) > 0 && ($item->remaining_amount ?? 0) > 0)
                                                                <span class="fs-xs fw-semibold text-wb-orange">
                                                                    <i class="bi bi-wallet2 me-1"></i>DP Terverifikasi &bull; Sisa Rp {{ number_format($item->remaining_amount, 0, ',', '.') }}
                                                                </span>
                                                            @else
                                                                <span class="fs-xs fw-semibold {{ $payInfo['class'] }}">
                                                                    <i class="bi bi-wallet2 me-1"></i>{{ $payInfo['label'] }}
                                                                </span>
                                                            @endif
                                                        @endif
                                                    </div>
                                                    <span class="badge rounded-pill px-3 py-1 {{ $badge['class'] }}">
                                                        {{ $badge['label'] }}
                                                    </span>
                                                </div>

                                                {{-- Isi Kartu Pesanan --}}
                                                <div class="row g-3 align-items-center py-3">
                                                    <div class="col-md-8">
                                                        <div class="fw-semibold text-dark mb-1">
                                                            {{ !empty($item->ringkasan_alat) ? $item->ringkasan_alat : 'Perlengkapan Outdoor WB Adventure' }}
                                                        </div>
                                                        <div class="text-muted booking-order-meta d-flex flex-wrap align-items-center gap-3">
                                                            <span>
                                                                <i class="bi bi-calendar3 me-1"></i>{{ $startFormatted }} &ndash; {{ $endFormatted }}
                                                            </span>
                                                            <span>
                                                                <i class="bi bi-clock me-1"></i>{{ $item->total_days ?? 1 }} hari
                                                            </span>
                                                        </div>
                                                    </div>
                                                    <div class="col-md-4 text-md-end">
                                                        <div class="text-muted fs-xs">Total Biaya Sewa</div>
                                                        <div class="fs-5 fw-bold text-wb-green">
                                                            Rp {{ number_format($item->total_price ?? 0, 0, ',', '.') }}
                                                        </div>
                                                    </div>
                                                </div>

                                                {{-- Footer & Tombol Aksi --}}
                                                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pt-3 border-top">
                                                    <div class="text-muted fs-xs">
                                                        Dibuat {{ $createdText }}
                                                    </div>
                                                    <div class="d-flex flex-wrap align-items-center gap-2">
                                                        <a href="{{ route('customer.booking.show', $item->id) }}"
                                                           class="btn btn-wb btn-sm rounded-pill px-3 fw-semibold">
                                                            <i class="bi bi-eye me-1"></i> Detail
                                                        </a>

                                                        @if ($isPending && !$hasPaymentProof)
                                                            <a href="{{ route('customer.booking.edit', $item->id) }}"
                                                               class="btn btn-outline-wb btn-sm rounded-pill px-3 fw-semibold">
                                                                <i class="bi bi-pencil-square me-1"></i> Edit
                                                            </a>
                                                            <button type="button"
                                                                    class="btn btn-outline-danger btn-sm rounded-pill px-3 fw-semibold"
                                                                    data-bs-toggle="modal"
                                                                    data-bs-target="#cancelPendingModal"
                                                                    data-action="{{ route('customer.booking.cancel', $item->id) }}"
                                                                    data-code="{{ $item->code }}">
                                                                <i class="bi bi-x-circle me-1"></i> Batalkan
                                                            </button>
                                                        @elseif ($isConfirmed || ($isPending && $hasPaymentProof))
                                                            <button type="button"
                                                                    class="btn btn-outline-warning btn-sm rounded-pill px-3 fw-semibold text-dark"
                                                                    data-bs-toggle="modal"
                                                                    data-bs-target="#requestCancelModal"
                                                                    data-action="{{ route('customer.booking.request-cancel', $item->id) }}"
                                                                    data-code="{{ $item->code }}"
                                                                    data-wa-base="{{ $waBaseUrl }}">
                                                                <i class="bi bi-whatsapp me-1"></i> Ajukan Batal / Hubungi Admin
                                                            </button>
                                                        @endif
                                                    </div>
                                                </div>
                                            </div>
                                        @endforeach

                                        <div id="booking-empty-filter-row" class="text-center py-5 text-muted small d-none">
                                            <div class="mb-2"><i class="bi bi-search fs-3"></i></div>
                                            Tidak ada pesanan yang cocok dengan filter atau pencarian.
                                        </div>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>

                    {{-- TAB 2: PROFIL & AKUN --}}
                    <div class="tab-pane fade" id="pane-profil" role="tabpanel">
                        <div class="mb-4">
                            <h4 class="fw-bold text-dark mb-1">Profil &amp; Akun</h4>
                            <p class="text-muted small mb-0">Perbarui informasi kontak WhatsApp dan password akun kamu.</p>
                        </div>

                        <div class="card border-0 shadow-sm rounded-4 bg-white">
                            <div class="card-body p-4">
                                <form action="{{ route('customer.profile.update') }}" method="POST">
                                    @csrf
                                    @method('PUT')

                                    <div class="row g-3">
                                        <div class="col-md-6">
                                            <label class="form-label small fw-semibold text-dark">Email</label>
                                            <input type="email" class="form-control bg-light" value="{{ $user->email }}" readonly>
                                        </div>

                                        <div class="col-md-6">
                                            <label class="form-label small fw-semibold text-dark">Nama Lengkap</label>
                                            <input type="text" name="name" class="form-control" value="{{ old('name', $user->name) }}" required>
                                        </div>

                                        <div class="col-md-6">
                                            <label class="form-label small fw-semibold text-dark">No. WhatsApp / HP</label>
                                            <input type="text" name="no_hp" class="form-control" value="{{ old('no_hp', $user->no_hp) }}" required>
                                        </div>

                                        <div class="col-12">
                                            <hr class="my-2 opacity-25">
                                            <div class="text-muted small">Ganti Password (kosongkan jika tidak ingin mengubah)</div>
                                        </div>

                                        <div class="col-md-6">
                                            <label class="form-label small fw-semibold text-dark">Password Baru</label>
                                            <input type="password" name="password" class="form-control" placeholder="Minimal 6 karakter">
                                        </div>

                                        <div class="col-md-6">
                                            <label class="form-label small fw-semibold text-dark">Konfirmasi Password Baru</label>
                                            <input type="password" name="password_confirmation" class="form-control" placeholder="Ulangi password baru">
                                        </div>

                                        <div class="col-12 pt-2">
                                            <button type="submit" class="btn btn-wb fw-semibold px-4 py-2 rounded-pill btn-sm">
                                                Simpan Perubahan
                                            </button>
                                        </div>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>

                </div>
            </div>
        </div>

    </div>
</section>

@include('customer.partials.booking-cancel-modals')
@endsection
