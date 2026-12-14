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

    $isPending       = in_array($booking->status, ['pending', 'menunggu_pembayaran', 'menunggu_verifikasi'], true);
    $isConfirmed     = in_array($booking->status, ['confirmed', 'dikonfirmasi'], true);
    $isCancelled     = in_array($booking->status, ['cancelled', 'dibatalkan'], true);
    $isClosed        = in_array($booking->status, ['cancelled', 'dibatalkan', 'completed', 'selesai'], true);
    $hasPaymentProof = $payments->contains(fn ($p) => in_array($p->status, ['pending', 'menunggu', 'valid', 'verified'], true));

    if ($isPending && !$hasPaymentProof) {
        $badge['label'] = 'Menunggu Pembayaran';
    }

    $isSaleOnlyOrder = $items->isNotEmpty() && $items->every(fn ($i) => ($i->type ?? 'sewa') === 'jual');
    $hasSaleItems    = $items->contains(fn ($i) => ($i->type ?? 'sewa') === 'jual');

    $currentStep = match (true) {
        in_array($booking->status, ['completed', 'selesai'], true) => 5,
        in_array($booking->status, ['ongoing', 'diambil'], true) => 4,
        $isConfirmed => 3,
        $payments->isNotEmpty() || $booking->status === 'menunggu_verifikasi' => 2,
        default => 1,
    };

    $bookingSteps = $isSaleOnlyOrder
        ? [
            1 => ['label' => 'Pesanan Dibuat', 'icon' => 'bi-bag-check'],
            2 => ['label' => 'Upload Bayar', 'icon' => 'bi-receipt'],
            3 => ['label' => 'Siap Diambil', 'icon' => 'bi-patch-check'],
            5 => ['label' => 'Selesai', 'icon' => 'bi-flag'],
        ]
        : [
            1 => ['label' => 'Pesanan Dibuat', 'icon' => 'bi-bag-check'],
            2 => ['label' => 'Upload Bayar', 'icon' => 'bi-receipt'],
            3 => ['label' => 'Dikonfirmasi', 'icon' => 'bi-patch-check'],
            4 => ['label' => 'Sedang Disewa', 'icon' => 'bi-backpack2'],
            5 => ['label' => 'Selesai', 'icon' => 'bi-flag'],
        ];

    $dpPersen  = (int) ($operational['dp_minimal_persen'] ?? 50);
    $dpMinimal = (int) ceil($booking->total_price * ($dpPersen / 100));
    $itemSummaryText = $items->map(function ($i) {
        $tag = ($i->type ?? 'sewa') === 'jual' ? ' [Beli Putus]' : '';
        return "{$i->equipment_name} ({$i->qty}x){$tag}";
    })->implode(', ');

    $scheduleWaLine = $isSaleOnlyOrder
        ? "Jadwal Ambil: {$booking->start_date} (Beli Putus)\n"
        : "Jadwal: {$booking->start_date} s/d {$booking->end_date} ({$booking->total_days} hari)\n";

    $waText = rawurlencode(
        "Halo Admin/Kasir WB Adventure, saya ingin konfirmasi pembayaran pesanan:\n" .
        "ID / Kode Booking: #{$booking->id} / {$booking->code}\n" .
        "Nama: {$user->name}\n" .
        "Item: " . ($itemSummaryText ?: '-') . "\n" .
        $scheduleWaLine .
        "Total Tagihan: Rp " . number_format($grandTotal, 0, ',', '.') . "\n" .
        "Terverifikasi: Rp " . number_format($totalPaid, 0, ',', '.') . "\n" .
        ($pendingPaid > 0 ? "Bukti Diunggah (Menunggu Verifikasi): Rp " . number_format($pendingPaid, 0, ',', '.') . "\n" : '') .
        ($pendingPaid > 0
            ? "Estimasi Sisa Setelah Verifikasi: " . ($estimatedAfterPending > 0 ? 'Rp ' . number_format($estimatedAfterPending, 0, ',', '.') : 'Lunas')
            : "Sisa Pembayaran: " . ($remainingAmount > 0 ? 'Rp ' . number_format($remainingAmount, 0, ',', '.') : 'Lunas'))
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

                @if ($isPending && !$hasPaymentProof)
                    <a href="{{ route('customer.booking.edit', $booking->id) }}"
                       class="btn btn-outline-wb btn-sm rounded-pill px-3 fw-semibold">
                        <i class="bi bi-pencil-square me-1"></i> Edit Pesanan
                    </a>
                    <button type="button"
                            class="btn btn-outline-danger btn-sm rounded-pill px-3 fw-semibold"
                            data-bs-toggle="modal"
                            data-bs-target="#cancelPendingModal"
                            data-action="{{ route('customer.booking.cancel', $booking->id) }}"
                            data-code="{{ $booking->code }}">
                        Batalkan Pesanan
                    </button>
                @elseif ($isConfirmed || ($isPending && $hasPaymentProof))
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

        {{-- ALERT OTOMATIS BELUM LUNAS + PANDUAN PELUNASAN CASH / TRANSFER --}}
        @if (!$isCancelled && $remainingAmount > 0 && ($totalPaid > 0 || $isConfirmed || in_array($booking->status, ['ongoing', 'diambil', 'completed', 'selesai'], true)))
            <div class="alert alert-warning border-0 shadow-sm rounded-4 p-3 p-md-4 mb-4">
                <div class="d-flex align-items-start gap-3">
                    <i class="bi bi-exclamation-triangle-fill text-wb-orange fs-4 mt-1"></i>
                    <div class="flex-grow-1 small">
                        <div class="fw-bold text-dark fs-6 mb-1">
                            Tagihan Belum Lunas &mdash; Sisa Pembayaran: <span class="text-wb-orange">Rp {{ number_format($remainingAmount, 0, ',', '.') }}</span>
                        </div>
                        @if ($pendingPaid > 0)
                            <div class="text-muted mb-2">
                                Terdapat bukti pembayaran sebesar <strong>Rp {{ number_format($pendingPaid, 0, ',', '.') }}</strong> yang sedang menunggu verifikasi Kasir.
                            </div>
                        @endif
                        <div class="row g-2 mt-1">
                            <div class="col-md-6">
                                <button type="button"
                                        class="btn btn-light bg-white rounded-3 p-2 px-3 border h-100 w-100 text-start"
                                        data-select-pay-tab="transfer">
                                    <div class="fw-semibold text-dark"><i class="bi bi-bank me-1 text-wb-green"></i> Opsi 1: Pelunasan Transfer / QRIS</div>
                                    <div class="text-muted fs-xs mt-1">
                                        Klik untuk transfer sisa tagihan lalu unggah buktinya melalui form di sebelah kanan.
                                    </div>
                                </button>
                            </div>
                            <div class="col-md-6">
                                <button type="button"
                                        class="btn btn-light bg-white rounded-3 p-2 px-3 border h-100 w-100 text-start"
                                        data-select-pay-tab="cash">
                                    <div class="fw-semibold text-dark"><i class="bi bi-cash-coin me-1 text-wb-green"></i> Opsi 2: Pelunasan Cash (Tunai)</div>
                                    <div class="text-muted fs-xs mt-1">
                                        Klik untuk pilih bayar tunai langsung ke Kasir saat ambil/kembali di {{ $operational['alamat_basecamp'] ?? 'basecamp' }}.
                                    </div>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        @endif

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
                            @if ($isSaleOnlyOrder)
                                <div class="col-sm-4">
                                    <div class="text-muted">Tanggal Ambil</div>
                                    <div class="fw-semibold text-dark">{{ \Carbon\Carbon::parse($booking->start_date)->format('d M Y') }}</div>
                                </div>
                                <div class="col-sm-4">
                                    <div class="text-muted">Jenis Transaksi</div>
                                    <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle px-2 py-1 mt-1">
                                        Beli Putus (Sale Only)
                                    </span>
                                </div>
                                <div class="col-sm-4">
                                    <div class="text-muted">Status Pembayaran</div>
                                    <span class="badge rounded-pill px-2 py-1 mt-1 {{ $paymentSummary['class'] }}">
                                        {{ $paymentSummary['label'] }}
                                    </span>
                                </div>
                            @else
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
                            @endif
                            <div class="col-12">
                                <div class="text-muted">Keterangan &amp; Jaminan</div>
                                <div class="fw-semibold text-dark">{{ $booking->notes ?? '-' }}</div>
                            </div>
                        </div>

                        <h6 class="fw-bold small text-dark mb-3">
                            {{ $isSaleOnlyOrder ? 'Rincian Pembelian' : 'Rincian Alat & Item' }}
                        </h6>
                        <div class="table-responsive">
                            <table class="table align-middle small mb-0">
                                <thead class="table-light text-muted">
                                    <tr>
                                        <th>Alat / Item</th>
                                        <th class="text-center">Unit</th>
                                        <th>Harga Satuan</th>
                                        <th class="text-end">Subtotal</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($items as $item)
                                        @php $isSaleItem = ($item->type ?? 'sewa') === 'jual'; @endphp
                                        <tr>
                                            <td class="fw-semibold text-dark">
                                                {{ $item->equipment_name }}
                                                @if ($isSaleItem)
                                                    <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle ms-1 fs-xs">
                                                        Beli Putus
                                                    </span>
                                                @endif
                                            </td>
                                            <td class="text-center">{{ $item->qty }} unit</td>
                                            <td>
                                                Rp {{ number_format($item->price_per_day, 0, ',', '.') }}
                                                <span class="text-muted fs-xs">/{{ $isSaleItem ? 'unit' : 'hr' }}</span>
                                            </td>
                                            <td class="text-end fw-semibold">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                                <tfoot class="border-top">
                                    <tr>
                                        <td colspan="3" class="text-muted pt-3">
                                            @if ($isSaleOnlyOrder)
                                                Subtotal Pembelian
                                            @elseif ($hasSaleItems)
                                                Subtotal Sewa ({{ $booking->total_days }} hari) &amp; Beli
                                            @else
                                                Subtotal Sewa ({{ $booking->total_days }} hari)
                                            @endif
                                        </td>
                                        <td class="text-end fw-semibold pt-3">
                                            Rp {{ number_format($booking->total_price, 0, ',', '.') }}
                                        </td>
                                    </tr>
                                    @if ($totalPenalty > 0)
                                        <tr>
                                            <td colspan="3" class="text-danger">Total Denda Pengembalian</td>
                                            <td class="text-end fw-semibold text-danger">
                                                Rp {{ number_format($totalPenalty, 0, ',', '.') }}
                                            </td>
                                        </tr>
                                    @endif
                                    <tr>
                                        <td colspan="3" class="text-muted">Sudah Dibayar (Terverifikasi)</td>
                                        <td class="text-end fw-semibold text-wb-green">
                                            Rp {{ number_format($totalPaid, 0, ',', '.') }}
                                        </td>
                                    </tr>
                                    @if ($pendingPaid > 0)
                                        <tr>
                                            <td colspan="3" class="text-warning-emphasis">Menunggu Verifikasi Kasir</td>
                                            <td class="text-end fw-semibold text-warning-emphasis">
                                                Rp {{ number_format($pendingPaid, 0, ',', '.') }}
                                            </td>
                                        </tr>
                                    @endif
                                    <tr>
                                        <td colspan="3" class="fw-bold text-dark">
                                            {{ $remainingAmount > 0 ? 'Sisa Pembayaran' : 'Status Tagihan' }}
                                        </td>
                                        <td class="text-end fw-bold fs-6 {{ $remainingAmount > 0 ? 'text-wb-orange' : 'text-wb-green' }}">
                                            {{ $remainingAmount > 0 ? 'Rp ' . number_format($remainingAmount, 0, ',', '.') : 'Lunas' }}
                                            @if ($pendingPaid > 0 && $remainingAmount > 0)
                                                <div class="fs-xs fw-normal text-muted">
                                                    Estimasi sisa jika bukti diterima: {{ $estimatedAfterPending > 0 ? 'Rp ' . number_format($estimatedAfterPending, 0, ',', '.') : 'Lunas' }}
                                                </div>
                                            @endif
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
                                        $isPendingPayRow = in_array($pay->status, ['pending', 'menunggu'], true);
                                    @endphp
                                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 border rounded-3 p-3 small">
                                        <div class="d-flex align-items-center gap-3">
                                            @if ($pay->proof_path === 'kasir-manual')
                                                <span class="badge bg-wb-green-soft p-2 rounded-3">
                                                    <i class="bi bi-cash-coin fs-5"></i>
                                                </span>
                                            @else
                                                <a href="{{ asset($pay->proof_path) }}" target="_blank" rel="noopener">
                                                    <img src="{{ asset($pay->proof_path) }}" alt="Bukti Bayar"
                                                         class="rounded border payment-proof-thumb">
                                                </a>
                                            @endif
                                            <div>
                                                <div class="fw-bold text-dark">Rp {{ number_format($pay->amount, 0, ',', '.') }}</div>
                                                <div class="text-muted">{{ $pay->note ?: 'Transfer pembayaran' }}</div>
                                                <div class="text-muted fs-xs">
                                                    {{ \Carbon\Carbon::parse($pay->created_at)->format('d M Y H:i') }}
                                                </div>
                                            </div>
                                        </div>
                                        <div class="d-flex align-items-center gap-2">
                                            <span class="badge {{ $payBadge['class'] }}">
                                                {{ $payBadge['label'] }}
                                            </span>
                                            @if ($isPendingPayRow)
                                                <button type="button"
                                                        class="btn btn-outline-wb btn-sm rounded-pill px-2 py-0"
                                                        data-bs-toggle="modal"
                                                        data-bs-target="#editPaymentModal"
                                                        data-action="{{ route('customer.booking.pay.update', [$booking->id, $pay->id]) }}"
                                                        data-amount="{{ $pay->amount }}"
                                                        data-note="{{ $pay->note }}"
                                                        data-max="{{ $remainingAmount }}"
                                                        title="Edit / Ganti Bukti">
                                                    <i class="bi bi-pencil-square"></i>
                                                </button>
                                                <button type="button"
                                                        class="btn btn-outline-danger btn-sm rounded-pill px-2 py-0"
                                                        data-bs-toggle="modal"
                                                        data-bs-target="#deletePaymentModal"
                                                        data-action="{{ route('customer.booking.pay.destroy', [$booking->id, $pay->id]) }}"
                                                        data-amount="Rp {{ number_format($pay->amount, 0, ',', '.') }}"
                                                        title="Hapus Bukti">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            @endif
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>

                @if ($penalties->isNotEmpty())
                    <div class="card border-0 shadow-sm rounded-4 mt-4">
                        <div class="card-header bg-white border-bottom py-3 px-4">
                            <h6 class="fw-bold mb-0 text-danger">Catatan Denda Pengembalian</h6>
                        </div>
                        <div class="card-body p-4">
                            <div class="d-flex flex-column gap-2 small">
                                @foreach ($penalties as $pen)
                                    <div class="d-flex justify-content-between align-items-center border rounded-3 p-3">
                                        <div>
                                            <span class="badge bg-danger bg-opacity-10 text-danger text-uppercase me-1">{{ $pen->type }}</span>
                                            <span class="text-dark">{{ $pen->note ?: 'Denda pengembalian alat' }}</span>
                                        </div>
                                        <span class="fw-bold text-danger">Rp {{ number_format($pen->amount, 0, ',', '.') }}</span>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                @endif
            </div>

            {{-- KANAN: Pilihan Metode Pembayaran / Pelunasan (Transfer vs Cash) --}}
            @php
                $hasChosenCash = str_contains((string) ($booking->notes ?? ''), 'Cash (Tunai) di Basecamp');
            @endphp
            <div class="col-lg-5" id="customerPaymentPanel">
                <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
                    <div class="card-header p-4 border-0 booking-header-wb">
                        <div class="fs-5 fw-bold text-white mb-1">
                            {{ $totalPaid > 0 ? 'Pelunasan Sisa Tagihan' : 'Pembayaran Pesanan' }}
                        </div>
                        <div class="small booking-subtext-light">
                            Pilih metode pembayaran via <strong>Transfer / QRIS</strong> atau <strong>Cash (Tunai)</strong> di basecamp.
                        </div>
                    </div>
                    <div class="card-body p-4">
                        @if ($isCancelled)
                            <div class="alert alert-secondary small mb-0">
                                Transaksi ini sudah berstatus <strong>{{ $badge['label'] }}</strong>.
                            </div>
                        @elseif ($remainingAmount === 0)
                            <div class="alert alert-success small mb-0">
                                <i class="bi bi-check-circle-fill me-1"></i>
                                Pembayaran untuk transaksi ini sudah <strong>Lunas</strong> (Rp {{ number_format($totalPaid, 0, ',', '.') }}). Tidak perlu mengunggah bukti bayar tambahan.
                            </div>
                        @else
                            <div class="btn-group w-100 mb-4" role="group" aria-label="Pilih Metode Pembayaran">
                                <button type="button"
                                        id="btnChooseTransfer"
                                        data-select-pay-tab="transfer"
                                        class="btn btn-sm fw-semibold {{ !$hasChosenCash ? 'btn-wb' : 'btn-outline-wb' }}">
                                    <i class="bi bi-bank me-1"></i> Transfer / QRIS
                                </button>
                                <button type="button"
                                        id="btnChooseCash"
                                        data-select-pay-tab="cash"
                                        class="btn btn-sm fw-semibold {{ $hasChosenCash ? 'btn-wb' : 'btn-outline-wb' }}">
                                    <i class="bi bi-cash-coin me-1"></i> Cash di Basecamp
                                </button>
                            </div>

                            {{-- PANE 1: TRANSFER / QRIS --}}
                            <div id="transferPaymentPane" class="{{ $hasChosenCash ? 'd-none' : '' }}">
                                <div class="p-3 rounded-3 mb-4 small booking-rekening-box">
                                    <div class="fw-bold text-dark mb-2">Rekening Tujuan Transfer</div>
                                    <div class="d-flex flex-column gap-2">
                                        @foreach ($accounts as $acc)
                                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 bg-white rounded-3 p-2 border">
                                                <div>
                                                    <div class="fw-bold text-dark">{{ $acc['bank'] }}: {{ $acc['nomor'] }}</div>
                                                    <div class="text-muted fs-xs">a.n. {{ $acc['atas_nama'] }}</div>
                                                </div>
                                                <button type="button"
                                                        class="btn btn-outline-wb btn-sm rounded-pill px-3 py-1 btn-copy-text"
                                                        data-copy-text="{{ $acc['nomor'] }}">
                                                    <i class="bi bi-copy me-1"></i> <span class="copy-label">Salin</span>
                                                </button>
                                            </div>
                                        @endforeach
                                    </div>

                                    @if (!empty($qris['enabled']) && !empty($qris['image']))
                                        <div class="mt-3 pt-3 border-top text-center">
                                            <div class="fw-bold text-dark mb-1">{{ $qris['label'] }}</div>
                                            <img src="{{ asset('storage/' . ltrim($qris['image'], '/')) }}"
                                                 alt="QRIS Pembayaran WB Adventure"
                                                 class="rounded-3 border p-1 qris-customer-img">
                                        </div>
                                    @endif

                                    <div class="text-muted mt-3">
                                        @if ($totalPaid > 0 && $remainingAmount > 0)
                                            Sudah terverifikasi <strong class="text-wb-green">Rp {{ number_format($totalPaid, 0, ',', '.') }}</strong>.
                                            Sisa pelunasan: <strong class="text-wb-orange">Rp {{ number_format($remainingAmount, 0, ',', '.') }}</strong>
                                        @elseif ($pendingPaid > 0)
                                            Bukti pembayaran <strong class="text-warning-emphasis">Rp {{ number_format($pendingPaid, 0, ',', '.') }}</strong> sedang menunggu verifikasi Kasir.
                                            @if ($estimatedAfterPending > 0)
                                                Estimasi sisa pelunasan: <strong class="text-wb-orange">Rp {{ number_format($estimatedAfterPending, 0, ',', '.') }}</strong>
                                            @endif
                                        @else
                                            Minimal DP ({{ $dpPersen }}%): <strong class="text-wb-orange">Rp {{ number_format($dpMinimal, 0, ',', '.') }}</strong>
                                        @endif
                                    </div>
                                </div>

                                @if ($pendingPaid > 0)
                                    <div class="alert alert-warning border-0 rounded-3 small mb-0">
                                        <div class="fw-semibold text-dark mb-1">
                                            <i class="bi bi-hourglass-split me-1 text-wb-orange"></i> Bukti Pembayaran Sedang Diverifikasi
                                        </div>
                                        <p class="mb-0 text-muted">
                                            Kamu sudah mengunggah bukti sebesar <strong>Rp {{ number_format($pendingPaid, 0, ',', '.') }}</strong>.
                                            Jika salah foto atau nominal, gunakan tombol <strong>Edit</strong> atau <strong>Hapus</strong> di panel <em>Riwayat Upload Pembayaran</em> sebelah kiri.
                                            Form upload akan otomatis terbuka kembali jika masih ada sisa pelunasan atau jika bukti ditolak Kasir.
                                        </p>
                                    </div>
                                @else
                                    <form action="{{ route('customer.booking.pay', $booking->id) }}" method="POST" enctype="multipart/form-data">
                                        @csrf
                                        <div class="mb-3">
                                            <label class="form-label small fw-semibold text-dark">Nominal Transfer (Rp)</label>
                                            <input type="number" name="amount" class="form-control" min="1000" max="{{ $remainingAmount }}"
                                                   value="{{ old('amount', $totalPaid > 0 ? $remainingAmount : $booking->total_price) }}" required>
                                            <div class="form-text">
                                                @if ($totalPaid > 0)
                                                    Sisa pelunasan saat ini adalah <strong>Rp {{ number_format($remainingAmount, 0, ',', '.') }}</strong>.
                                                @else
                                                    Isi <strong>{{ $dpMinimal }}</strong> untuk DP {{ $dpPersen }}% atau <strong>{{ $booking->total_price }}</strong> untuk Lunas.
                                                @endif
                                            </div>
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

                            {{-- PANE 2: CASH / TUNAI DI BASECAMP --}}
                            <div id="cashPaymentPane" class="{{ $hasChosenCash ? '' : 'd-none' }}">
                                @if ($hasChosenCash)
                                    <div class="alert alert-success small mb-3">
                                        <i class="bi bi-check-circle-fill me-1"></i>
                                        Pilihan aktif: <strong>Bayar Cash (Tunai) di Basecamp</strong> sudah dicatat untuk Kasir. Kamu tetap bisa pindah ke tab Transfer / QRIS kapan saja jika berubah pikiran.
                                    </div>
                                @endif

                                <div class="p-3 rounded-3 bg-light border small mb-3">
                                    <div class="text-muted fs-xs">Nominal Pembayaran Tunai</div>
                                    <div class="fs-5 fw-bold text-wb-orange mb-2">Rp {{ number_format($remainingAmount, 0, ',', '.') }}</div>
                                    <div class="text-dark fw-semibold mb-1">Lokasi Basecamp:</div>
                                    <div class="text-muted mb-2">{{ $operational['alamat_basecamp'] ?? 'Basecamp WB Adventure' }}</div>
                                    <div class="text-dark fw-semibold mb-1">Jam Operasional:</div>
                                    <div class="text-muted">{{ $operational['jam_operasional'] ?? '08.00 - 21.00 WIB' }}</div>
                                </div>

                                <p class="text-muted fs-xs mb-3">
                                    Siapkan uang tunai pas sesuai nominal di atas untuk diserahkan kepada Kasir saat pengambilan atau pengembalian alat.
                                </p>

                                <form action="{{ route('customer.booking.choose-cash', $booking->id) }}" method="POST">
                                    @csrf
                                    <button type="submit" class="btn btn-wb w-100 fw-semibold py-2 rounded-3">
                                        <i class="bi bi-cash-coin me-1"></i> {{ $hasChosenCash ? 'Perbarui Konfirmasi Bayar Cash' : 'Konfirmasi Bayar Cash di Basecamp' }}
                                    </button>
                                </form>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>

    </div>
</section>

{{-- Modal Edit Bukti Pembayaran (khusus status Menunggu) --}}
<div class="modal fade" id="editPaymentModal" tabindex="-1" aria-labelledby="editPaymentModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form id="editPaymentForm" action="#" method="POST" enctype="multipart/form-data" class="modal-content border-0 shadow rounded-4">
            @csrf
            @method('PUT')
            <div class="modal-header border-bottom">
                <h6 class="modal-title fw-bold text-dark" id="editPaymentModalLabel">Edit Bukti Pembayaran</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body small">
                <div class="mb-3">
                    <label for="editPaymentAmount" class="form-label fw-semibold text-dark">Nominal Transfer (Rp)</label>
                    <input type="number" name="amount" id="editPaymentAmount" class="form-control form-control-sm" min="1000" required>
                </div>
                <div class="mb-3">
                    <label for="editPaymentProof" class="form-label fw-semibold text-dark">Ganti Foto Bukti (Opsional)</label>
                    <input type="file" name="proof" id="editPaymentProof" class="form-control form-control-sm" accept="image/*">
                    <div class="form-text">Kosongkan jika hanya memperbaiki nominal atau catatan.</div>
                </div>
                <div class="mb-0">
                    <label for="editPaymentNote" class="form-label fw-semibold text-dark">Catatan (Opsional)</label>
                    <input type="text" name="note" id="editPaymentNote" class="form-control form-control-sm" placeholder="Contoh: Transfer DP via BCA">
                </div>
            </div>
            <div class="modal-footer border-top">
                <button type="button" class="btn btn-light btn-sm rounded-pill px-3" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-wb btn-sm rounded-pill px-3 fw-semibold">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

{{-- Modal Hapus Bukti Pembayaran (khusus status Menunggu) --}}
<div class="modal fade" id="deletePaymentModal" tabindex="-1" aria-labelledby="deletePaymentModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form id="deletePaymentForm" action="#" method="POST" class="modal-content border-0 shadow rounded-4">
            @csrf
            @method('DELETE')
            <div class="modal-header border-bottom">
                <h6 class="modal-title fw-bold text-dark" id="deletePaymentModalLabel">Hapus Bukti Pembayaran</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body small text-muted">
                Yakin ingin menghapus unggahan bukti pembayaran sebesar <strong class="text-dark" id="deletePaymentAmount">-</strong>? Kamu bisa mengunggah ulang bukti baru atau mengedit pesanan setelahnya.
            </div>
            <div class="modal-footer border-top">
                <button type="button" class="btn btn-light btn-sm rounded-pill px-3" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-danger btn-sm rounded-pill px-3 fw-semibold">Ya, Hapus</button>
            </div>
        </form>
    </div>
</div>

@include('customer.partials.booking-cancel-modals')
@endsection
