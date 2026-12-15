@extends('layouts.customer')

@section('title', 'Detail Pesanan ' . $booking->code . ' - WB Adventure')

@section('content')
@php
    // Pemetaan label status seragam lintas Pelanggan & Kasir:
    // Belum Bayar -> Menunggu Cek Kasir -> Siap Diambil -> Sedang Disewa -> Selesai / Dibatalkan
    $isPending       = in_array($booking->status, ['pending', 'menunggu_pembayaran', 'menunggu_verifikasi'], true);
    $isConfirmed     = in_array($booking->status, ['confirmed', 'dikonfirmasi'], true);
    $isOngoing       = in_array($booking->status, ['ongoing', 'diambil'], true);
    $isCompleted     = in_array($booking->status, ['completed', 'selesai'], true);
    $isCancelled     = in_array($booking->status, ['cancelled', 'dibatalkan'], true);
    $hasPaymentProof = $payments->contains(fn ($p) => in_array($p->status, ['pending', 'menunggu', 'valid', 'verified'], true));

    $badge = match (true) {
        $isCancelled => ['label' => 'Dibatalkan', 'class' => 'bg-danger text-white'],
        $isCompleted => ['label' => 'Selesai', 'class' => 'bg-success text-white'],
        $isOngoing   => ['label' => 'Sedang Disewa', 'class' => 'bg-primary text-white'],
        $isConfirmed => ['label' => 'Siap Diambil', 'class' => 'bg-info text-dark'],
        $isPending && ($hasPaymentProof || $booking->status === 'menunggu_verifikasi')
                     => ['label' => 'Menunggu Cek Kasir', 'class' => 'bg-warning text-dark'],
        default      => ['label' => 'Belum Bayar', 'class' => 'bg-warning text-dark'],
    };

    $paymentStatusMap = [
        'valid'    => ['label' => 'Valid', 'class' => 'bg-success text-white'],
        'verified' => ['label' => 'Valid', 'class' => 'bg-success text-white'],
        'ditolak'  => ['label' => 'Ditolak', 'class' => 'bg-danger text-white'],
        'rejected' => ['label' => 'Ditolak', 'class' => 'bg-danger text-white'],
        'menunggu' => ['label' => 'Menunggu Cek Kasir', 'class' => 'bg-warning text-dark'],
        'pending'  => ['label' => 'Menunggu Cek Kasir', 'class' => 'bg-warning text-dark'],
    ];

    $isSaleOnlyOrder = $items->isNotEmpty() && $items->every(fn ($i) => ($i->type ?? 'sewa') === 'jual');
    $hasSaleItems    = $items->contains(fn ($i) => ($i->type ?? 'sewa') === 'jual');

    $currentStep = match (true) {
        $isCompleted => 5,
        $isOngoing   => 4,
        $isConfirmed => 3,
        $hasPaymentProof || $booking->status === 'menunggu_verifikasi' => 2,
        default => 1,
    };

    $bookingSteps = $isSaleOnlyOrder
        ? [
            1 => ['label' => 'Belum Bayar', 'icon' => 'bi-bag-check'],
            2 => ['label' => 'Menunggu Cek Kasir', 'icon' => 'bi-receipt'],
            3 => ['label' => 'Siap Diambil', 'icon' => 'bi-patch-check'],
            5 => ['label' => 'Selesai', 'icon' => 'bi-flag'],
        ]
        : [
            1 => ['label' => 'Belum Bayar', 'icon' => 'bi-bag-check'],
            2 => ['label' => 'Menunggu Cek Kasir', 'icon' => 'bi-receipt'],
            3 => ['label' => 'Siap Diambil', 'icon' => 'bi-patch-check'],
            4 => ['label' => 'Sedang Disewa', 'icon' => 'bi-backpack2'],
            5 => ['label' => 'Selesai', 'icon' => 'bi-flag'],
        ];

    $dpPersen        = (int) ($operational['dp_minimal_persen'] ?? 50);
    $dpMinimal       = (int) ceil($booking->total_price * ($dpPersen / 100));
    $itemSummaryText = $items->map(function ($i) {
        $tag = ($i->type ?? 'sewa') === 'jual' ? ' [Beli Putus]' : '';
        return "{$i->equipment_name} ({$i->qty}x){$tag}";
    })->implode(', ');

    $scheduleWaLine = $isSaleOnlyOrder
        ? "Jadwal Ambil: {$booking->start_date} (Beli Putus)\n"
        : "Jadwal: {$booking->start_date} s/d {$booking->end_date} ({$booking->total_days} hari)\n";

    $waText = rawurlencode(
        "Halo Admin/Kasir WB Adventure, saya ingin konfirmasi pesanan:\n" .
        "Kode Booking: {$booking->code}\n" .
        "Nama: {$user->name}\n" .
        "Item: " . ($itemSummaryText ?: '-') . "\n" .
        $scheduleWaLine .
        "Total Tagihan: Rp " . number_format($grandTotal, 0, ',', '.') . "\n" .
        "Terverifikasi: Rp " . number_format($totalPaid, 0, ',', '.') . "\n" .
        ($pendingPaid > 0 ? "Menunggu Cek Kasir: Rp " . number_format($pendingPaid, 0, ',', '.') . "\n" : '') .
        ($pendingPaid > 0
            ? "Estimasi Sisa: " . ($estimatedAfterPending > 0 ? 'Rp ' . number_format($estimatedAfterPending, 0, ',', '.') : 'Lunas')
            : "Sisa Pelunasan: " . ($remainingAmount > 0 ? 'Rp ' . number_format($remainingAmount, 0, ',', '.') : 'Lunas'))
    );
@endphp

<section class="py-5 customer-section">
    <div class="container">

        {{-- Baris Navigasi Atas & Aksi Cepat --}}
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
            <a href="{{ route('customer.dashboard') }}" class="text-decoration-none text-muted small">
                &larr; Kembali ke Pesanan Saya
            </a>
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <span class="badge rounded-pill px-3 py-2 {{ $badge['class'] }}">
                    {{ $badge['label'] }}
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
                        Batalkan
                    </button>
                @elseif ($isConfirmed || ($isPending && $hasPaymentProof))
                    <button type="button"
                            class="btn btn-outline-warning btn-sm rounded-pill px-3 fw-semibold text-dark"
                            data-bs-toggle="modal"
                            data-bs-target="#requestCancelModal"
                            data-action="{{ route('customer.booking.request-cancel', $booking->id) }}"
                            data-code="{{ $booking->code }}"
                            data-wa-base="{{ $waBaseUrl }}">
                        Ajukan Batal
                    </button>
                @endif
            </div>
        </div>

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

        {{-- Progress Stepper Status --}}
        <div class="card border-0 shadow-sm rounded-4 mb-4 bg-white">
            <div class="card-body px-4 py-3">
                @if ($isCancelled)
                    <div class="d-flex align-items-center gap-3 text-danger small">
                        <i class="bi bi-x-circle-fill fs-4"></i>
                        <div>
                            <div class="fw-bold">Dibatalkan</div>
                            <div class="text-muted">Kuota stok alat dari pesanan ini telah dikembalikan.</div>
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

        {{-- Info Sisa Pelunasan di Basecamp (Bila DP Sudah Terverifikasi) --}}
        @if (!$isCancelled && $remainingAmount > 0 && ($totalPaid > 0 || $isConfirmed || $isOngoing || $isCompleted))
            <div class="alert alert-warning border-0 shadow-sm rounded-4 p-3 mb-4 small d-flex align-items-center gap-3">
                <i class="bi bi-shop-window text-wb-orange fs-4"></i>
                <div>
                    <strong class="text-dark">Sisa pelunasan di basecamp: Rp {{ number_format($remainingAmount, 0, ',', '.') }}</strong>
                    <span class="text-muted d-block">Dibayar langsung saat ambil/kembali (Cash / Transfer / QRIS) dan dikonfirmasi Kasir.</span>
                </div>
            </div>
        @endif

        <div class="row g-4 align-items-start">
            {{-- KOLOM KIRI: Info Booking, Rincian Item, Riwayat Pembayaran, & Denda --}}
            <div class="col-lg-7">
                <div class="card border-0 shadow-sm rounded-4 mb-4 bg-white">
                    <div class="card-header bg-white border-bottom p-4 d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <div>
                            <div class="text-muted fs-xs">Kode Booking</div>
                            <h5 class="fw-bold mb-0 text-wb-green">{{ $booking->code }}</h5>
                        </div>
                        <a href="{{ $waBaseUrl }}?text={{ $waText }}" target="_blank" rel="noopener"
                           class="btn btn-sm btn-success rounded-pill px-3 fw-semibold">
                            <i class="bi bi-whatsapp me-1"></i> Chat Kasir
                        </a>
                    </div>
                    <div class="card-body p-4">
                        <div class="row g-3 small mb-4">
                            @if ($isSaleOnlyOrder)
                                <div class="col-sm-4">
                                    <div class="text-muted fs-xs">Tanggal Ambil</div>
                                    <div class="fw-semibold text-dark">{{ \Carbon\Carbon::parse($booking->start_date)->format('d M Y') }}</div>
                                </div>
                                <div class="col-sm-4">
                                    <div class="text-muted fs-xs">Tipe Transaksi</div>
                                    <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle mt-1">Beli Putus</span>
                                </div>
                                <div class="col-sm-4">
                                    <div class="text-muted fs-xs">Status Bayar</div>
                                    <span class="badge rounded-pill px-2 py-1 mt-1 {{ $paymentSummary['class'] }}">{{ $paymentSummary['label'] }}</span>
                                </div>
                            @else
                                <div class="col-sm-3">
                                    <div class="text-muted fs-xs">Ambil</div>
                                    <div class="fw-semibold text-dark">{{ \Carbon\Carbon::parse($booking->start_date)->format('d M Y') }}</div>
                                </div>
                                <div class="col-sm-3">
                                    <div class="text-muted fs-xs">Kembali</div>
                                    <div class="fw-semibold text-dark">{{ \Carbon\Carbon::parse($booking->end_date)->format('d M Y') }}</div>
                                </div>
                                <div class="col-sm-3">
                                    <div class="text-muted fs-xs">Durasi</div>
                                    <div class="fw-semibold text-dark">{{ $booking->total_days }} hari ({{ $booking->total_days * 24 }}j)</div>
                                </div>
                                <div class="col-sm-3">
                                    <div class="text-muted fs-xs">Pembayaran</div>
                                    <span class="badge rounded-pill px-2 py-1 mt-1 {{ $paymentSummary['class'] }}">{{ $paymentSummary['label'] }}</span>
                                </div>
                            @endif
                            <div class="col-12">
                                <div class="text-muted fs-xs">Jam Ambil, Jaminan &amp; Catatan</div>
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
                                        <th>Item</th>
                                        <th class="text-center">Qty</th>
                                        <th>Tarif</th>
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
                                                    <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle ms-1 fs-xs">Beli</span>
                                                @endif
                                            </td>
                                            <td class="text-center text-nowrap">{{ $item->qty }}</td>
                                            <td class="text-nowrap">
                                                Rp {{ number_format($item->price_per_day, 0, ',', '.') }}<span class="text-muted fs-xs">/{{ $isSaleItem ? 'unit' : '24j' }}</span>
                                            </td>
                                            <td class="text-end fw-semibold text-nowrap">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                                <tfoot class="border-top">
                                    <tr>
                                        <td colspan="3" class="text-muted pt-3">
                                            {{ $isSaleOnlyOrder ? 'Subtotal Pembelian' : ($hasSaleItems ? "Subtotal Sewa ({$booking->total_days} hr) & Beli" : "Subtotal Sewa ({$booking->total_days} hr)") }}
                                        </td>
                                        <td class="text-end fw-semibold pt-3 text-nowrap">Rp {{ number_format($booking->total_price, 0, ',', '.') }}</td>
                                    </tr>
                                    @if ($totalPenalty > 0)
                                        <tr>
                                            <td colspan="3" class="text-danger">Denda Pengembalian</td>
                                            <td class="text-end fw-semibold text-danger text-nowrap">Rp {{ number_format($totalPenalty, 0, ',', '.') }}</td>
                                        </tr>
                                    @endif
                                    <tr>
                                        <td colspan="3" class="text-muted">Terverifikasi</td>
                                        <td class="text-end fw-semibold text-wb-green text-nowrap">Rp {{ number_format($totalPaid, 0, ',', '.') }}</td>
                                    </tr>
                                    @if ($pendingPaid > 0)
                                        <tr>
                                            <td colspan="3" class="text-warning-emphasis">Menunggu Cek Kasir</td>
                                            <td class="text-end fw-semibold text-warning-emphasis text-nowrap">Rp {{ number_format($pendingPaid, 0, ',', '.') }}</td>
                                        </tr>
                                    @endif
                                    <tr>
                                        <td colspan="3" class="fw-bold text-dark">{{ $remainingAmount > 0 ? 'Sisa Tagihan' : 'Status Tagihan' }}</td>
                                        <td class="text-end fw-bold fs-6 text-nowrap {{ $remainingAmount > 0 ? 'text-wb-orange' : 'text-wb-green' }}">
                                            {{ $remainingAmount > 0 ? 'Rp ' . number_format($remainingAmount, 0, ',', '.') : 'Lunas' }}
                                            @if ($pendingPaid > 0 && $remainingAmount > 0)
                                                <div class="fs-xs fw-normal text-muted">
                                                    Estimasi sisa: {{ $estimatedAfterPending > 0 ? 'Rp ' . number_format($estimatedAfterPending, 0, ',', '.') : 'Lunas' }}
                                                </div>
                                            @endif
                                        </td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                </div>

                {{-- Riwayat Bukti Pembayaran --}}
                <div class="card border-0 shadow-sm rounded-4 bg-white">
                    <div class="card-header bg-white border-bottom py-3 px-4">
                        <h6 class="fw-bold mb-0 text-dark">Riwayat Pembayaran ({{ $payments->count() }})</h6>
                    </div>
                    <div class="card-body p-4">
                        @if ($payments->isEmpty())
                            <p class="text-muted small mb-0">Belum ada pembayaran tercatat.</p>
                        @else
                            <div class="d-flex flex-column gap-3">
                                @foreach ($payments as $pay)
                                    @php
                                        $payBadge = $paymentStatusMap[$pay->status] ?? ['label' => ucfirst((string) $pay->status), 'class' => 'bg-secondary text-white'];
                                        $isPendingPayRow = in_array($pay->status, ['pending', 'menunggu'], true);
                                    @endphp
                                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 border rounded-3 p-3 small">
                                        <div class="d-flex align-items-center gap-3">
                                            @if ($pay->proof_path === 'kasir-manual')
                                                <span class="badge bg-wb-green-soft p-2 rounded-3">
                                                    <i class="bi bi-cash-coin fs-5"></i>
                                                </span>
                                            @else
                                                <button type="button"
                                                        class="btn p-0 border-0 bg-transparent"
                                                        data-bs-toggle="modal"
                                                        data-bs-target="#customerProofLightboxModal"
                                                        data-proof-src="{{ asset($pay->proof_path) }}"
                                                        title="Perbesar bukti bayar">
                                                    <img src="{{ asset($pay->proof_path) }}" alt="Bukti Bayar"
                                                         class="rounded-3 border payment-proof-thumb">
                                                </button>
                                            @endif
                                            <div>
                                                <div class="fw-bold text-dark">Rp {{ number_format($pay->amount, 0, ',', '.') }}</div>
                                                <div class="text-muted">{{ $pay->note ?: 'Transfer pembayaran' }}</div>
                                                <div class="text-muted fs-xs">{{ \Carbon\Carbon::parse($pay->created_at)->format('d M Y, H:i') }}</div>
                                            </div>
                                        </div>
                                        <div class="d-flex align-items-center gap-2">
                                            <span class="badge {{ $payBadge['class'] }}">{{ $payBadge['label'] }}</span>
                                            @if ($isPendingPayRow)
                                                <button type="button"
                                                        class="btn btn-outline-wb btn-sm rounded-pill px-2 py-0"
                                                        data-bs-toggle="modal"
                                                        data-bs-target="#editPaymentModal"
                                                        data-action="{{ route('customer.booking.pay.update', [$booking->id, $pay->id]) }}"
                                                        data-amount="{{ $pay->amount }}"
                                                        data-note="{{ $pay->note }}"
                                                        data-max="{{ $remainingAmount }}"
                                                        title="Edit Bukti">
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
                    <div class="card border-0 shadow-sm rounded-4 mt-4 bg-white">
                        <div class="card-header bg-white border-bottom py-3 px-4">
                            <h6 class="fw-bold mb-0 text-danger">Catatan Denda</h6>
                        </div>
                        <div class="card-body p-4">
                            <div class="d-flex flex-column gap-2 small">
                                @foreach ($penalties as $pen)
                                    <div class="d-flex justify-content-between align-items-center border rounded-3 p-3">
                                        <div>
                                            <span class="badge bg-danger bg-opacity-10 text-danger text-uppercase me-1">{{ $pen->type }}</span>
                                            <span class="text-dark">{{ $pen->note ?: 'Denda pengembalian' }}</span>
                                        </div>
                                        <span class="fw-bold text-danger text-nowrap">Rp {{ number_format($pen->amount, 0, ',', '.') }}</span>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                @endif
            </div>

            {{-- KOLOM KANAN: Rekening Transfer, QRIS & Form Upload Bukti Bayar --}}
            <div class="col-lg-5" id="customerPaymentPanel">
                <div class="card border-0 shadow-sm rounded-4 overflow-hidden bg-white">
                    <div class="card-header p-4 border-0 booking-header-wb">
                        <div class="fs-5 fw-bold text-white mb-1">
                            {{ $totalPaid > 0 ? 'Pelunasan di Basecamp' : 'Pembayaran Pesanan' }}
                        </div>
                        <div class="small booking-subtext-light">
                            {{ $totalPaid > 0 && $remainingAmount > 0 ? 'Sisa tagihan dibayar di basecamp saat ambil/kembali.' : 'Transfer DP / Lunas lalu unggah bukti bayar di bawah.' }}
                        </div>
                    </div>
                    <div class="card-body p-4">
                        @if ($isCancelled)
                            <div class="alert alert-secondary small mb-0">
                                Pesanan berstatus <strong>Dibatalkan</strong>.
                            </div>
                        @elseif ($remainingAmount === 0)
                            <div class="alert alert-success small mb-0">
                                <i class="bi bi-check-circle-fill me-1"></i>
                                Pembayaran sudah <strong>Lunas</strong> (Rp {{ number_format($totalPaid, 0, ',', '.') }}).
                            </div>
                        @elseif ($totalPaid > 0)
                            <div class="p-3 rounded-3 mb-3 small booking-rekening-box">
                                <div class="d-flex justify-content-between mb-1">
                                    <span class="text-muted">Total Tagihan</span>
                                    <span class="fw-semibold text-dark">Rp {{ number_format($grandTotal, 0, ',', '.') }}</span>
                                </div>
                                <div class="d-flex justify-content-between mb-2">
                                    <span class="text-muted">DP Terverifikasi</span>
                                    <span class="fw-semibold text-wb-green">Rp {{ number_format($totalPaid, 0, ',', '.') }}</span>
                                </div>
                                <div class="d-flex justify-content-between align-items-center pt-2 border-top">
                                    <span class="fw-bold text-dark">Sisa di Basecamp</span>
                                    <span class="fs-5 fw-bold text-wb-orange">Rp {{ number_format($remainingAmount, 0, ',', '.') }}</span>
                                </div>
                            </div>

                            <div class="p-3 rounded-3 bg-light border small mb-3">
                                <div class="fw-semibold text-dark mb-1">{{ $operational['alamat_basecamp'] ?? 'Basecamp WB Adventure' }}</div>
                                <div class="text-muted fs-xs">Buka: {{ $operational['jam_operasional'] ?? '08.00 - 21.00 WIB' }} · Konfirmasi pelunasan oleh Kasir.</div>
                            </div>

                            <a href="{{ $waBaseUrl }}?text={{ $waText }}" target="_blank" rel="noopener"
                               class="btn btn-outline-wb w-100 fw-semibold py-2 rounded-3">
                                <i class="bi bi-whatsapp me-1"></i> Koordinasi ke Kasir
                            </a>
                        @else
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
                                             alt="QRIS WB Adventure"
                                             class="rounded-3 border p-1 qris-customer-img">
                                    </div>
                                @endif

                                <div class="text-muted mt-3 fs-xs">
                                    @if ($pendingPaid > 0)
                                        Bukti <strong class="text-warning-emphasis">Rp {{ number_format($pendingPaid, 0, ',', '.') }}</strong> sedang dicek Kasir.
                                    @else
                                        Minimal DP ({{ $dpPersen }}%): <strong class="text-wb-orange">Rp {{ number_format($dpMinimal, 0, ',', '.') }}</strong> · Sisa dibayar di basecamp.
                                    @endif
                                </div>
                            </div>

                            @if ($pendingPaid > 0)
                                <div class="alert alert-warning border-0 rounded-3 small mb-0">
                                    <div class="fw-semibold text-dark mb-1">
                                        <i class="bi bi-hourglass-split me-1 text-wb-orange"></i> Menunggu Cek Kasir
                                    </div>
                                    <div class="text-muted fs-xs">
                                        Salah foto atau nominal? Gunakan tombol <strong>Edit</strong> / <strong>Hapus</strong> di Riwayat Pembayaran.
                                    </div>
                                </div>
                            @else
                                <form action="{{ route('customer.booking.pay', $booking->id) }}" method="POST" enctype="multipart/form-data">
                                    @csrf
                                    <div class="mb-3">
                                        <label class="form-label small fw-semibold text-dark">Nominal Transfer (Rp)</label>
                                        <input type="number" name="amount" class="form-control" min="1000" max="{{ $remainingAmount }}"
                                               value="{{ old('amount', $booking->total_price) }}" required>
                                        <div class="form-text fs-xs">
                                            DP {{ $dpPersen }}%: <strong>{{ number_format($dpMinimal, 0, ',', '.') }}</strong> · Lunas: <strong>{{ number_format($booking->total_price, 0, ',', '.') }}</strong>
                                        </div>
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label small fw-semibold text-dark">Foto Bukti Transfer</label>
                                        <input type="file" id="paymentProofInput" name="proof" class="form-control" accept="image/*" required>
                                        <div id="paymentProofPreviewWrap" class="mt-2 d-none">
                                            <img id="paymentProofPreview" src="" alt="Pratinjau Bukti Transfer" class="rounded-3 border payment-preview-img">
                                        </div>
                                    </div>

                                    <div class="mb-4">
                                        <label class="form-label small fw-semibold text-dark">Catatan (Opsional)</label>
                                        <input type="text" name="note" class="form-control" placeholder="Contoh: DP via BCA a.n. Budi" value="{{ old('note') }}">
                                    </div>

                                    <button type="submit" class="btn btn-wb w-100 fw-semibold py-2 rounded-3">
                                        Kirim Bukti Pembayaran
                                    </button>
                                </form>
                            @endif
                        @endif
                    </div>
                </div>
            </div>
        </div>

    </div>
</section>

{{-- Modal Edit Bukti Pembayaran (Status Menunggu Cek Kasir) --}}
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
                    <div class="form-text fs-xs">Kosongkan bila tidak mengganti foto.</div>
                </div>
                <div class="mb-0">
                    <label for="editPaymentNote" class="form-label fw-semibold text-dark">Catatan (Opsional)</label>
                    <input type="text" name="note" id="editPaymentNote" class="form-control form-control-sm" placeholder="Contoh: Transfer DP via BCA">
                </div>
            </div>
            <div class="modal-footer border-top">
                <button type="button" class="btn btn-light btn-sm rounded-pill px-3" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-wb btn-sm rounded-pill px-3 fw-semibold">Simpan</button>
            </div>
        </form>
    </div>
</div>

{{-- Modal Hapus Bukti Pembayaran (Status Menunggu Cek Kasir) --}}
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
                Hapus bukti pembayaran sebesar <strong class="text-dark" id="deletePaymentAmount">-</strong>?
            </div>
            <div class="modal-footer border-top">
                <button type="button" class="btn btn-light btn-sm rounded-pill px-3" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-danger btn-sm rounded-pill px-3 fw-semibold">Ya, Hapus</button>
            </div>
        </form>
    </div>
</div>

{{-- Modal Lightbox Preview Bukti Pembayaran --}}
<div class="modal fade" id="customerProofLightboxModal" tabindex="-1" aria-labelledby="customerProofLightboxLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow rounded-4 overflow-hidden">
            <div class="modal-header border-bottom py-2 px-3">
                <h6 class="modal-title fw-bold small text-dark" id="customerProofLightboxLabel">Bukti Pembayaran {{ $booking->code }}</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body p-3 bg-light text-center">
                <img id="customerProofLightboxImg" src="" alt="Bukti Pembayaran" class="img-fluid rounded-3 proof-lightbox-img">
            </div>
        </div>
    </div>
</div>

@include('customer.partials.booking-cancel-modals')
@endsection
