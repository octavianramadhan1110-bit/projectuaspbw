@extends('layouts.public')

@section('title', 'Detail Booking ' . $booking->code . ' - WB Adventure')

@section('content')
@php
    $statusMap = [
        'pending'             => ['label' => 'Menunggu Verifikasi', 'class' => 'bg-warning text-dark'],
        'menunggu_pembayaran' => ['label' => 'Menunggu Pembayaran', 'class' => 'bg-warning text-dark'],
        'menunggu_verifikasi' => ['label' => 'Menunggu Verifikasi', 'class' => 'bg-warning text-dark'],
        'confirmed'           => ['label' => 'Terkonfirmasi (Siap Diambil)', 'class' => 'bg-primary text-white'],
        'dikonfirmasi'        => ['label' => 'Terkonfirmasi (Siap Diambil)', 'class' => 'bg-primary text-white'],
        'ongoing'             => ['label' => 'Sedang Disewa', 'class' => 'bg-info text-dark'],
        'diambil'             => ['label' => 'Sedang Disewa', 'class' => 'bg-info text-dark'],
        'completed'           => ['label' => 'Selesai', 'class' => 'bg-success text-white'],
        'selesai'             => ['label' => 'Selesai', 'class' => 'bg-success text-white'],
        'cancelled'           => ['label' => 'Dibatalkan', 'class' => 'bg-danger text-white'],
        'dibatalkan'          => ['label' => 'Dibatalkan', 'class' => 'bg-danger text-white'],
    ];
    $badge = $statusMap[$booking->status] ?? ['label' => strtoupper((string) $booking->status), 'class' => 'bg-secondary text-white'];

    $paymentStatusMap = [
        'valid'    => ['label' => 'TERVERIFIKASI', 'class' => 'bg-success text-white'],
        'verified' => ['label' => 'TERVERIFIKASI', 'class' => 'bg-success text-white'],
        'ditolak'  => ['label' => 'DITOLAK', 'class' => 'bg-danger text-white'],
        'rejected' => ['label' => 'DITOLAK', 'class' => 'bg-danger text-white'],
        'menunggu' => ['label' => 'MENUNGGU', 'class' => 'bg-warning text-dark'],
        'pending'  => ['label' => 'MENUNGGU', 'class' => 'bg-warning text-dark'],
    ];

    $isPending   = in_array($booking->status, ['pending', 'menunggu_pembayaran', 'menunggu_verifikasi'], true);
    $isConfirmed = in_array($booking->status, ['confirmed', 'dikonfirmasi'], true);
    $isCancelled = in_array($booking->status, ['cancelled', 'dibatalkan'], true);
    $isClosed    = in_array($booking->status, ['cancelled', 'dibatalkan', 'completed', 'selesai'], true);

    $currentStep = match (true) {
        in_array($booking->status, ['completed', 'selesai'], true) => 5,
        in_array($booking->status, ['ongoing', 'diambil'], true) => 4,
        $isConfirmed => 3,
        $payments->isNotEmpty() || $booking->status === 'menunggu_verifikasi' => 2,
        default => 1,
    };

    $bookingSteps = [
        1 => ['label' => 'Pesanan Dibuat', 'icon' => 'bi-bag-check'],
        2 => ['label' => 'Upload Bayar', 'icon' => 'bi-receipt'],
        3 => ['label' => 'Dikonfirmasi', 'icon' => 'bi-patch-check'],
        4 => ['label' => 'Sedang Disewa', 'icon' => 'bi-backpack2'],
        5 => ['label' => 'Selesai', 'icon' => 'bi-flag'],
    ];

    $dpMinimal = (int) ceil($booking->total_price * 0.5);
    $waText = urlencode(
        "Halo Admin/Kasir WB Adventure, saya ingin konfirmasi booking:\n" .
        "Kode Booking: {$booking->code}\n" .
        "Nama: {$user->name}\n" .
        "Jadwal: {$booking->start_date} s/d {$booking->end_date} ({$booking->total_days} hari)\n" .
        "Total: Rp " . number_format($booking->total_price, 0, ',', '.')
    );
@endphp

<section class="py-5 customer-section">
    <div class="container">

        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
            <a href="{{ route('customer.dashboard') }}" class="text-decoration-none text-muted small">
                &larr; Kembali ke Dashboard &amp; Riwayat Sewa
            </a>
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <span class="badge rounded-pill px-3 py-2 {{ $badge['class'] }}">
                    Status: {{ $badge['label'] }}
                </span>

                @if ($isPending)
                    <button type="button"
                            class="btn btn-outline-danger btn-sm rounded-pill px-3 fw-semibold"
                            data-bs-toggle="modal"
                            data-bs-target="#cancelPendingModal"
                            data-action="{{ route('customer.booking.cancel', $booking->id) }}"
                            data-code="{{ $booking->code }}">
                        Batalkan Pesanan
                    </button>
                @elseif ($isConfirmed)
                    <button type="button"
                            class="btn btn-outline-warning btn-sm rounded-pill px-3 fw-semibold text-dark"
                            data-bs-toggle="modal"
                            data-bs-target="#requestCancelModal"
                            data-action="{{ route('customer.booking.request-cancel', $booking->id) }}"
                            data-code="{{ $booking->code }}"
                            data-wa-base="{{ $waBaseUrl }}">
                        Ajukan Batal / Hubungi Admin
                    </button>
                @endif
            </div>
        </div>

        @if (session('success'))
            <div class="alert alert-success border-0 shadow-sm rounded-3 small mb-4">
                {{ session('success') }}
            </div>
        @endif

        @if (session('error'))
            <div class="alert alert-danger border-0 shadow-sm rounded-3 small mb-4">
                {{ session('error') }}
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

        {{-- PROGRESS STEPPER STATUS PESANAN --}}
        <div class="card border-0 shadow-sm rounded-4 mb-4 bg-white">
            <div class="card-body px-4 py-3">
                @if ($isCancelled)
                    <div class="d-flex align-items-center gap-3 text-danger small">
                        <i class="bi bi-x-circle-fill fs-4"></i>
                        <div>
                            <div class="fw-bold">Pesanan Dibatalkan</div>
                            <div class="text-muted">Transaksi ini sudah dibatalkan dan tidak lagi menahan stok alat.</div>
                        </div>
                    </div>
                @else
                    <div class="booking-stepper">
                        @foreach ($bookingSteps as $stepNum => $step)
                            @php
                                $stepClass = $stepNum < $currentStep
                                    ? 'is-done'
                                    : ($stepNum === $currentStep ? 'is-active' : '');
                            @endphp
                            <div class="booking-step {{ $stepClass }}">
                                <div class="booking-step-circle">
                                    <i class="bi {{ $stepNum < $currentStep ? 'bi-check-lg' : $step['icon'] }}"></i>
                                </div>
                                <div class="booking-step-label">{{ $step['label'] }}</div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>

        <div class="row g-4">
            {{-- KIRI: Informasi Booking & Daftar Alat --}}
            <div class="col-lg-7">
                <div class="card border-0 shadow-sm rounded-4 mb-4">
                    <div class="card-header bg-white border-bottom p-4 d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <div>
                            <div class="text-muted small">Kode Booking</div>
                            <h5 class="fw-bold mb-0 text-wb-green">{{ $booking->code }}</h5>
                        </div>
                        <a href="{{ $waBaseUrl }}?text={{ $waText }}" target="_blank" rel="noopener"
                           class="btn btn-sm btn-success rounded-pill px-3">
                            <i class="bi bi-whatsapp me-1"></i> Konfirmasi via WhatsApp
                        </a>
                    </div>
                    <div class="card-body p-4">
                        <div class="row g-3 small mb-4">
                            <div class="col-sm-3">
                                <div class="text-muted">Tanggal Ambil</div>
                                <div class="fw-semibold text-dark">{{ \Carbon\Carbon::parse($booking->start_date)->format('d M Y') }}</div>
                            </div>
                            <div class="col-sm-3">
                                <div class="text-muted">Tanggal Kembali</div>
                                <div class="fw-semibold text-dark">{{ \Carbon\Carbon::parse($booking->end_date)->format('d M Y') }}</div>
                            </div>
                            <div class="col-sm-3">
                                <div class="text-muted">Durasi Sewa</div>
                                <div class="fw-semibold text-dark">{{ $booking->total_days }} Hari</div>
                            </div>
                            <div class="col-sm-3">
                                <div class="text-muted">Status Pembayaran</div>
                                <span class="badge rounded-pill px-2 py-1 mt-1 {{ $paymentSummary['class'] }}">
                                    {{ $paymentSummary['label'] }}
                                </span>
                            </div>
                            <div class="col-12">
                                <div class="text-muted">Keterangan &amp; Jaminan</div>
                                <div class="fw-semibold text-dark">{{ $booking->notes ?? '-' }}</div>
                            </div>
                        </div>

                        <h6 class="fw-bold small text-dark mb-3">Rincian Alat Disewa</h6>
                        <div class="table-responsive">
                            <table class="table align-middle small mb-0">
                                <thead class="table-light text-muted">
                                    <tr>
                                        <th>Alat</th>
                                        <th class="text-center">Unit</th>
                                        <th>Harga/Hari</th>
                                        <th class="text-end">Subtotal</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($items as $item)
                                        <tr>
                                            <td class="fw-semibold text-dark">{{ $item->equipment_name }}</td>
                                            <td class="text-center">{{ $item->qty }} unit</td>
                                            <td>Rp {{ number_format($item->price_per_day, 0, ',', '.') }}</td>
                                            <td class="text-end fw-semibold">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                                <tfoot class="border-top">
                                    <tr>
                                        <td colspan="3" class="fw-bold text-dark pt-3">Total Biaya Akhir</td>
                                        <td class="text-end fw-bold fs-6 pt-3 text-wb-green">
                                            Rp {{ number_format($booking->total_price, 0, ',', '.') }}
                                        </td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                </div>

                {{-- Riwayat Bukti Pembayaran yang Sudah Diunggah --}}
                <div class="card border-0 shadow-sm rounded-4">
                    <div class="card-header bg-white border-bottom py-3 px-4">
                        <h6 class="fw-bold mb-0 text-dark">Riwayat Upload Pembayaran ({{ $payments->count() }})</h6>
                    </div>
                    <div class="card-body p-4">
                        @if ($payments->isEmpty())
                            <p class="text-muted small mb-0">Belum ada bukti pembayaran yang diunggah.</p>
                        @else
                            <div class="d-flex flex-column gap-3">
                                @foreach ($payments as $pay)
                                    @php
                                        $payBadge = $paymentStatusMap[$pay->status] ?? [
                                            'label' => strtoupper((string) $pay->status),
                                            'class' => 'bg-secondary text-white',
                                        ];
                                    @endphp
                                    <div class="d-flex align-items-center justify-content-between border rounded-3 p-3 small">
                                        <div class="d-flex align-items-center gap-3">
                                            <a href="{{ asset($pay->proof_path) }}" target="_blank" rel="noopener">
                                                <img src="{{ asset($pay->proof_path) }}" alt="Bukti Bayar"
                                                     class="rounded border payment-proof-thumb">
                                            </a>
                                            <div>
                                                <div class="fw-bold text-dark">Rp {{ number_format($pay->amount, 0, ',', '.') }}</div>
                                                <div class="text-muted">{{ $pay->note ?: 'Transfer pembayaran' }}</div>
                                                <div class="text-muted fs-xs">
                                                    {{ \Carbon\Carbon::parse($pay->created_at)->format('d M Y H:i') }}
                                                </div>
                                            </div>
                                        </div>
                                        <span class="badge {{ $payBadge['class'] }}">
                                            {{ $payBadge['label'] }}
                                        </span>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            {{-- KANAN: Form Upload Bukti Pembayaran --}}
            <div class="col-lg-5">
                <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
                    <div class="card-header p-4 border-0 booking-header-wb">
                        <div class="fs-5 fw-bold text-white mb-1">Upload Bukti Pembayaran</div>
                        <div class="small booking-subtext-light">Transfer DP minimal 50% atau Lunas agar pesanan segera dikunci Kasir.</div>
                    </div>
                    <div class="card-body p-4">
                        <div class="p-3 rounded-3 mb-4 small booking-rekening-box">
                            <div class="fw-bold text-dark mb-1">Rekening Tujuan Transfer</div>
                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 text-dark">
                                <span>BCA: <strong>1234567890</strong> a.n. <strong>WB Adventure</strong></span>
                                <button type="button"
                                        class="btn btn-outline-wb btn-sm rounded-pill px-3 py-1 btn-copy-text"
                                        data-copy-text="1234567890">
                                    <i class="bi bi-copy me-1"></i> <span class="copy-label">Salin</span>
                                </button>
                            </div>
                            <div class="text-muted mt-1">Minimal DP (50%): <strong class="text-wb-orange">Rp {{ number_format($dpMinimal, 0, ',', '.') }}</strong></div>
                        </div>

                        @if ($isClosed)
                            <div class="alert alert-secondary small mb-0">
                                Transaksi ini sudah berstatus <strong>{{ $badge['label'] }}</strong>.
                            </div>
                        @else
                            <form action="{{ route('customer.booking.pay', $booking->id) }}" method="POST" enctype="multipart/form-data">
                                @csrf
                                <div class="mb-3">
                                    <label class="form-label small fw-semibold text-dark">Nominal Transfer (Rp)</label>
                                    <input type="number" name="amount" class="form-control" min="1000"
                                           value="{{ old('amount', $booking->total_price) }}" required>
                                    <div class="form-text">Isi <strong>{{ $dpMinimal }}</strong> untuk DP 50% atau <strong>{{ $booking->total_price }}</strong> untuk Lunas.</div>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label small fw-semibold text-dark">Foto Bukti Transfer</label>
                                    <input type="file" id="paymentProofInput" name="proof" class="form-control" accept="image/*" required>
                                    <div id="paymentProofPreviewWrap" class="mt-2 d-none">
                                        <div class="small text-muted mb-1">Pratinjau Bukti Transfer:</div>
                                        <img id="paymentProofPreview" src="" alt="Pratinjau Bukti Transfer" class="rounded-3 border payment-preview-img">
                                    </div>
                                </div>

                                <div class="mb-4">
                                    <label class="form-label small fw-semibold text-dark">Catatan Pembayaran (Opsional)</label>
                                    <input type="text" name="note" class="form-control" placeholder="Contoh: Transfer DP via BCA a.n. Budi" value="{{ old('note') }}">
                                </div>

                                <button type="submit" class="btn btn-wb w-100 fw-semibold py-2 rounded-3">
                                    Kirim Bukti Pembayaran
                                </button>
                            </form>
                        @endif
                    </div>
                </div>
            </div>
        </div>

    </div>
</section>

@include('customer.partials.booking-cancel-modals')
@endsection
