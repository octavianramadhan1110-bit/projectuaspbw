@extends('layouts.kasir')

@section('title', 'Detail Transaksi ' . $booking->code . ' - WB Adventure')
@section('page-title', 'Detail Transaksi ' . $booking->code)

@php
    // Pemetaan label status seragam lintas Pelanggan & Kasir:
    // Belum Bayar -> Menunggu Cek Kasir -> Siap Diambil -> Sedang Disewa -> Selesai / Dibatalkan
    $statusBadgeMap = [
        'pending'             => ['bg-warning-subtle text-warning-emphasis', 'Belum Bayar'],
        'menunggu_pembayaran' => ['bg-warning-subtle text-warning-emphasis', 'Belum Bayar'],
        'menunggu_verifikasi' => ['bg-warning-subtle text-warning-emphasis', 'Menunggu Cek Kasir'],
        'confirmed'           => ['bg-info-subtle text-info-emphasis', 'Siap Diambil'],
        'dikonfirmasi'        => ['bg-info-subtle text-info-emphasis', 'Siap Diambil'],
        'ongoing'             => ['bg-primary-subtle text-primary-emphasis', 'Sedang Disewa'],
        'diambil'             => ['bg-primary-subtle text-primary-emphasis', 'Sedang Disewa'],
        'completed'           => ['bg-success-subtle text-success-emphasis', 'Selesai'],
        'selesai'             => ['bg-success-subtle text-success-emphasis', 'Selesai'],
        'cancelled'           => ['bg-danger-subtle text-danger-emphasis', 'Dibatalkan'],
        'dibatalkan'          => ['bg-danger-subtle text-danger-emphasis', 'Dibatalkan'],
    ];
    [$badgeClass, $statusLabel] = $statusBadgeMap[$booking->status] ?? ['bg-secondary-subtle text-secondary', ucfirst((string) $booking->status)];
    $hasPendingProof = $payments->contains(fn ($p) => in_array($p->status, ['pending', 'menunggu'], true));
    if (in_array($booking->status, ['pending', 'menunggu_pembayaran'], true) && $hasPendingProof) {
        $statusLabel = 'Menunggu Cek Kasir';
    }

    // Deteksi jenis transaksi: murni beli putus vs memiliki item sewa
    $isSaleOnlyOrder = $isSaleOnly ?? ($items->isNotEmpty() && $items->every(fn ($i) => ($i->type ?? 'sewa') === 'jual'));
    $hasRentalItems  = $items->contains(fn ($i) => ($i->type ?? 'sewa') !== 'jual');

    // Hak aksi operasional kasir sesuai status saat ini
    $canHandover = in_array($booking->status, ['confirmed', 'dikonfirmasi'], true);
    $canReturn   = in_array($booking->status, ['ongoing', 'diambil'], true) && $hasRentalItems;
    $canCancel   = in_array($booking->status, ['pending', 'confirmed', 'menunggu_pembayaran', 'menunggu_verifikasi', 'dikonfirmasi'], true);
    $canEdit     = !in_array($booking->status, ['completed', 'selesai', 'cancelled', 'dibatalkan'], true);

    // Kalkulasi nominal pembayaran terverifikasi, denda, dan sisa tagihan
    $totalVerified    = (int) $payments->whereIn('status', ['valid', 'verified'])->sum('amount');
    $totalPendingPay  = (int) $payments->whereIn('status', ['pending', 'menunggu'])->sum('amount');
    $totalPenalty     = (int) $penalties->sum('amount');
    $grandTotal       = (int) $booking->total_price + $totalPenalty;
    $remainingBalance = max(0, $grandTotal - $totalVerified);

    $isCancelledStatus = in_array($booking->status, ['cancelled', 'dibatalkan'], true);
    $hasPendingProof   = $payments->contains(fn ($p) => in_array($p->status, ['pending', 'menunggu'], true));
    $noteLogs          = !empty($booking->notes) ? array_values(array_filter(array_map('trim', explode('|', (string) $booking->notes)))) : [];
@endphp

@section('content')
{{-- Baris Navigasi & Aksi Cepat --}}
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <a href="{{ route('kasir.transactions.index') }}" class="btn btn-sm btn-outline-secondary rounded-pill px-3">
        <i class="bi bi-arrow-left me-1"></i> Kembali
    </a>
    <div class="d-flex flex-wrap gap-2">
        @if (!empty($customerWaUrl))
            <a href="{{ $customerWaUrl }}" target="_blank" rel="noopener" class="btn btn-sm btn-success rounded-pill px-3 fw-semibold">
                <i class="bi bi-whatsapp me-1"></i> WhatsApp
            </a>
        @endif
        @if ($canEdit)
            <a href="{{ route('kasir.transactions.edit', $booking->id) }}" class="btn btn-sm btn-outline-wb rounded-pill px-3 fw-semibold">
                <i class="bi bi-pencil-square me-1"></i> Edit
            </a>
        @endif
        <a href="{{ route('kasir.transactions.receipt', $booking->id) }}" class="btn btn-sm btn-wb rounded-pill px-3 fw-semibold">
            <i class="bi bi-printer me-1"></i> Cetak Struk
        </a>
    </div>
</div>

{{-- Grid 2 Kolom Seimbang (7 Kiri : 5 Kanan) --}}
<div class="row g-4 align-items-start">
    {{-- KOLOM KIRI: Ringkasan, Daftar Item, Pembayaran, & Denda --}}
    <div class="col-lg-7 d-flex flex-column gap-3">
        {{-- Kartu Ringkasan Transaksi --}}
        <div class="card-clean p-4">
            <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 pb-3 mb-3 border-bottom">
                <div>
                    <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                        <h5 class="fw-bold text-dark mb-0">{{ $booking->code }}</h5>
                        <span class="badge {{ $badgeClass }}">{{ $statusLabel }}</span>
                        @if ($isSaleOnlyOrder)
                            <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle">Beli Putus</span>
                        @endif
                    </div>
                    <div class="small text-muted">
                        <strong class="text-dark">{{ $booking->customer_name }}</strong>
                        @if (($customerCancelCount ?? 0) >= 3)
                            <span class="badge bg-danger-subtle text-danger-emphasis ms-1">Sering Batal ({{ $customerCancelCount }}x)</span>
                        @endif
                        &bull; {{ $booking->customer_phone ?: '-' }}
                    </div>
                </div>
                <div class="text-sm-end">
                    <span class="fs-xs text-muted d-block">
                        {{ $isSaleOnlyOrder ? 'Jenis Transaksi' : 'Jadwal Sewa' }}
                    </span>
                    <span class="small fw-semibold text-dark">
                        @if ($isSaleOnlyOrder)
                            Ambil {{ \Carbon\Carbon::parse($booking->start_date)->format('d M Y') }}
                        @else
                            {{ \Carbon\Carbon::parse($booking->start_date)->format('d M') }} &ndash; {{ \Carbon\Carbon::parse($booking->end_date)->format('d M Y') }}
                            ({{ $booking->total_days }} hr)
                        @endif
                    </span>
                </div>
            </div>

            {{-- 3 Metrik Ringkas Keuangan --}}
            <div class="row g-2 mb-3">
                <div class="col-4">
                    <div class="kasir-mini-metric">
                        <span class="fs-xs text-muted d-block">Total Tagihan</span>
                        <strong class="small text-dark">Rp {{ number_format($grandTotal, 0, ',', '.') }}</strong>
                    </div>
                </div>
                <div class="col-4">
                    <div class="kasir-mini-metric">
                        <span class="fs-xs text-muted d-block">Terverifikasi</span>
                        <strong class="small text-wb-green">Rp {{ number_format($totalVerified, 0, ',', '.') }}</strong>
                    </div>
                </div>
                <div class="col-4">
                    <div class="kasir-mini-metric">
                        <span class="fs-xs text-muted d-block">Sisa Bayar</span>
                        @if ($remainingBalance > 0)
                            <strong class="small text-wb-orange">Rp {{ number_format($remainingBalance, 0, ',', '.') }}</strong>
                        @else
                            <strong class="small text-wb-green">Lunas</strong>
                        @endif
                    </div>
                </div>
            </div>

            {{-- Info Jaminan & Log Catatan Ringkas --}}
            <div class="d-flex flex-wrap justify-content-between gap-2 small mb-2">
                <span class="text-muted">
                    Jaminan: <strong class="text-dark">{{ $isSaleOnlyOrder ? 'Tanpa Jaminan (Beli Putus)' : ($defaultJaminan ?? ($operational['syarat_jaminan'] ?? 'KTP Asli')) }}</strong>
                </span>
                @if ($totalPendingPay > 0)
                    <span class="badge bg-warning-subtle text-warning-emphasis">
                        Menunggu Verifikasi: Rp {{ number_format($totalPendingPay, 0, ',', '.') }}
                    </span>
                @endif
            </div>

            @if (!empty($noteLogs))
                <div class="p-2 px-3 rounded-3 bg-light border fs-xs text-muted mt-2">
                    @foreach ($noteLogs as $log)
                        <div class="{{ !$loop->last ? 'mb-1' : '' }}">&bull; {{ $log }}</div>
                    @endforeach
                </div>
            @endif
        </div>

        {{-- Kartu Daftar Item --}}
        <div class="card-clean p-4">
            <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom">
                <h6 class="fw-bold text-dark mb-0">
                    {{ $isSaleOnlyOrder ? 'Item Pembelian' : 'Daftar Perlengkapan' }}
                </h6>
                <span class="badge bg-light text-dark border fs-xs">{{ $items->sum('qty') }} unit</span>
            </div>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead class="table-light">
                        <tr class="fs-xs text-muted">
                            <th>Item</th>
                            <th class="text-center">Qty</th>
                            <th class="text-end">Tarif</th>
                            <th class="text-end">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($items as $item)
                            @php $isSaleItem = ($item->type ?? 'sewa') === 'jual'; @endphp
                            <tr class="small">
                                <td class="fw-semibold text-dark">
                                    {{ $item->equipment_name }}
                                    @if ($isSaleItem)
                                        <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle ms-1 fs-xs">Beli</span>
                                    @endif
                                </td>
                                <td class="text-center text-nowrap">{{ $item->qty }}</td>
                                <td class="text-end text-nowrap">
                                    Rp {{ number_format($item->price_per_day, 0, ',', '.') }}<span class="text-muted fs-xs">/{{ $isSaleItem ? 'unit' : '24j' }}</span>
                                </td>
                                <td class="text-end fw-semibold text-nowrap">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Kartu Pembayaran & Verifikasi --}}
        <div class="card-clean p-4">
            <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom">
                <h6 class="fw-bold text-dark mb-0">Pembayaran &amp; Verifikasi</h6>
                <span class="badge bg-wb-green-soft">
                    Valid: Rp {{ number_format($totalVerified, 0, ',', '.') }}
                </span>
            </div>

            @forelse ($payments as $pay)
                @php
                    $isPendingPay = in_array($pay->status, ['pending', 'menunggu'], true);
                    $isValidPay   = in_array($pay->status, ['valid', 'verified'], true);
                @endphp
                <div class="border rounded-3 p-3 mb-3">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                        <div>
                            <strong class="text-dark">Rp {{ number_format($pay->amount, 0, ',', '.') }}</strong>
                            <span class="text-muted fs-xs ms-2">
                                {{ \Carbon\Carbon::parse($pay->created_at)->format('d M Y, H:i') }}
                            </span>
                        </div>
                        @if ($isValidPay)
                            <span class="badge bg-success-subtle text-success-emphasis">Valid</span>
                        @elseif ($isPendingPay)
                            <span class="badge bg-warning-subtle text-warning-emphasis">Menunggu Cek</span>
                        @else
                            <span class="badge bg-danger-subtle text-danger-emphasis">Ditolak</span>
                        @endif
                    </div>

                    @if ($pay->proof_path === 'kasir-manual')
                        <div class="fs-xs text-muted mb-1">
                            <i class="bi bi-cash-coin me-1"></i> Dicatat langsung oleh kasir.
                        </div>
                    @elseif (!empty($pay->proof_path))
                        {{-- Thumbnail bukti transfer proporsional (max-height 180px), klik untuk lightbox modal --}}
                        <div class="my-2">
                            <button type="button"
                                    class="btn p-0 border-0 bg-transparent payment-proof-link"
                                    data-bs-toggle="modal"
                                    data-bs-target="#kasirProofLightboxModal"
                                    data-proof-src="{{ asset($pay->proof_path) }}"
                                    title="Perbesar gambar bukti bayar">
                                <img src="{{ asset($pay->proof_path) }}" alt="Bukti Pembayaran {{ $booking->code }}"
                                     class="payment-proof-thumb">
                            </button>
                            <div class="fs-xs text-muted mt-1">
                                <i class="bi bi-zoom-in me-1"></i>Klik gambar untuk memperbesar
                            </div>
                        </div>
                    @endif

                    @if (!empty($pay->note))
                        <div class="fs-xs text-muted mb-1">Catatan: {{ $pay->note }}</div>
                    @endif

                    @if (!empty($pay->verifier_name))
                        <div class="fs-xs text-muted">
                            Verifikator: <strong class="text-dark">{{ $pay->verifier_name }}</strong>
                            @if ($pay->verified_at)
                                ({{ \Carbon\Carbon::parse($pay->verified_at)->format('d M Y H:i') }})
                            @endif
                        </div>
                    @endif

                    @if ($isPendingPay)
                        <div class="border-top pt-3 mt-2">
                            <div class="row g-2">
                                <div class="col-sm-6">
                                    <form action="{{ route('kasir.payments.verify', [$booking->id, $pay->id]) }}" method="POST">
                                        @csrf
                                        <input type="hidden" name="decision" value="valid">
                                        <div class="input-group input-group-sm">
                                            <input type="text" name="note" class="form-control" placeholder="Catatan (opsional)">
                                            <button type="submit" class="btn btn-wb fw-semibold">
                                                <i class="bi bi-check-lg me-1"></i> Terima
                                            </button>
                                        </div>
                                    </form>
                                </div>
                                <div class="col-sm-6">
                                    <form action="{{ route('kasir.payments.verify', [$booking->id, $pay->id]) }}" method="POST">
                                        @csrf
                                        <input type="hidden" name="decision" value="ditolak">
                                        <div class="input-group input-group-sm">
                                            <input type="text" name="note" class="form-control" placeholder="Alasan tolak..." required>
                                            <button type="submit" class="btn btn-outline-danger fw-semibold">
                                                <i class="bi bi-x-lg me-1"></i> Tolak
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    @endif
                </div>
            @empty
                <div class="text-center text-muted small py-3">
                    Belum ada bukti pembayaran diunggah.
                </div>
            @endforelse

            {{-- Form Catat Pembayaran Manual / Pelunasan Sisa DP --}}
            @if (!$isCancelledStatus && !$hasPendingProof && $remainingBalance > 0)
                <div class="border-top pt-3 mt-2">
                    <div class="fs-xs fw-semibold text-dark mb-2">
                        <i class="bi bi-cash-coin text-wb-green me-1"></i>
                        {{ $totalVerified > 0 ? 'Catat Pelunasan Sisa Tagihan' : 'Catat Pembayaran Counter / WA' }}
                    </div>
                    <form action="{{ route('kasir.payments.record', $booking->id) }}" method="POST" class="row g-2 align-items-end">
                        @csrf
                        <div class="col-sm-4">
                            <select name="channel" id="recordPayChannel" class="form-select form-select-sm" required>
                                <option value="Tunai di Counter">Tunai Counter</option>
                                <option value="Transfer via WA">Transfer Bank</option>
                                <option value="QRIS via WA">QRIS</option>
                            </select>
                        </div>
                        <div class="col-sm-3">
                            <input type="number" name="amount" id="recordPayAmount" min="1000"
                                   value="{{ old('amount', $remainingBalance) }}"
                                   class="form-control form-control-sm" placeholder="Nominal" required>
                        </div>
                        <div class="col-sm-3">
                            <input type="text" name="note" id="recordPayNote"
                                   value="{{ $totalVerified > 0 ? 'Pelunasan di counter' : '' }}"
                                   class="form-control form-control-sm" placeholder="Catatan">
                        </div>
                        <div class="col-sm-2 d-grid">
                            <button type="submit" class="btn btn-sm btn-wb fw-semibold">
                                {{ $totalVerified > 0 ? 'Lunasi' : 'Catat' }}
                            </button>
                        </div>
                    </form>
                </div>
            @endif
        </div>

        {{-- Kartu Denda (Hanya Tampil Jika Ada) --}}
        @if ($penalties->isNotEmpty())
            <div class="card-clean p-4">
                <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom">
                    <h6 class="fw-bold mb-0 text-danger">Catatan Denda</h6>
                    <strong class="text-danger small">Rp {{ number_format($totalPenalty, 0, ',', '.') }}</strong>
                </div>
                <div class="table-responsive">
                    <table class="table table-sm mb-0 small">
                        <thead class="table-light">
                            <tr class="fs-xs text-muted">
                                <th>Jenis</th>
                                <th>Keterangan</th>
                                <th class="text-end">Nominal</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($penalties as $pen)
                                <tr>
                                    <td class="text-capitalize fw-semibold">{{ $pen->type }}</td>
                                    <td>{{ $pen->note }}</td>
                                    <td class="text-end text-danger fw-semibold text-nowrap">Rp {{ number_format($pen->amount, 0, ',', '.') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    </div>

    {{-- KOLOM KANAN: Panel Aksi Operasional Kasir --}}
    <div class="col-lg-5 d-flex flex-column gap-3">
        {{-- Panel 1: Serah Terima Alat / Barang --}}
        @if ($canHandover)
            @php
                $jaminanPesanan  = $hasRentalItems ? ($defaultJaminan ?? 'KTP Asli') : 'Tanpa Jaminan (Beli Putus)';
                $selectedPayMode = old('payment_mode', 'pay_remaining');
            @endphp
            <div class="card-clean p-4">
                <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom">
                    <h6 class="fw-bold text-dark mb-0">
                        {{ $hasRentalItems ? 'Serah Terima Alat' : 'Serah Terima Pembelian' }}
                    </h6>
                    <span class="badge {{ $remainingBalance > 0 ? 'bg-wb-orange-soft' : 'bg-wb-green-soft' }}">
                        {{ $remainingBalance > 0 ? 'Sisa Rp ' . number_format($remainingBalance, 0, ',', '.') : 'Lunas' }}
                    </span>
                </div>

                <form id="kasirHandoverForm" action="{{ route('kasir.transactions.handover', $booking->id) }}" method="POST">
                    @csrf
                    <div class="d-flex justify-content-between align-items-center small py-2 px-3 rounded-3 bg-light border mb-3">
                        <span class="text-muted">Jaminan</span>
                        <strong class="text-dark">{{ $jaminanPesanan }}</strong>
                    </div>

                    @if ($remainingBalance > 0)
                        <div class="mb-3">
                            <div class="d-flex justify-content-between fs-xs text-muted mb-2">
                                <span>Pelunasan di Counter</span>
                                <strong class="text-wb-orange">Rp {{ number_format($remainingBalance, 0, ',', '.') }}</strong>
                            </div>
                            <div class="form-check small mb-1">
                                <input class="form-check-input" type="radio" name="payment_mode" id="payModeRemaining" value="pay_remaining"
                                       {{ $selectedPayMode === 'pay_remaining' ? 'checked' : '' }}>
                                <label class="form-check-label" for="payModeRemaining">
                                    Lunasi sekarang (<strong>Rp {{ number_format($remainingBalance, 0, ',', '.') }}</strong>)
                                </label>
                            </div>
                            @if ($hasRentalItems)
                                <div class="form-check small mb-1">
                                    <input class="form-check-input" type="radio" name="payment_mode" id="payModeLater" value="pay_later"
                                           {{ $selectedPayMode === 'pay_later' ? 'checked' : '' }}>
                                    <label class="form-check-label" for="payModeLater">Bayar saat kembali (Rp 0)</label>
                                </div>
                            @endif
                            <div class="form-check small">
                                <input class="form-check-input" type="radio" name="payment_mode" id="payModeCustom" value="custom"
                                       {{ $selectedPayMode === 'custom' ? 'checked' : '' }}>
                                <label class="form-check-label" for="payModeCustom">Nominal lain</label>
                            </div>
                            <div id="customPelunasanWrap" class="mt-2 {{ $selectedPayMode === 'custom' ? '' : 'd-none' }}">
                                <input type="number" name="pelunasan_amount" id="pelunasanAmountInput" min="0"
                                       value="{{ old('pelunasan_amount', $remainingBalance) }}"
                                       class="form-control form-control-sm" placeholder="Nominal (Rp)">
                            </div>
                            <div class="mt-2">
                                <label for="handoverPayMethod" class="form-label fs-xs text-muted mb-1">Metode</label>
                                <select name="pelunasan_method" id="handoverPayMethod" class="form-select form-select-sm">
                                    <option value="Cash (Tunai)">Cash (Tunai)</option>
                                    <option value="Transfer / QRIS">Transfer / QRIS</option>
                                </select>
                            </div>
                        </div>
                    @endif

                    <div class="border-top pt-3 mb-3">
                        <input type="text" name="catatan_kondisi" id="catatanKondisiAwalInput"
                               value="{{ old('catatan_kondisi') }}"
                               class="form-control form-control-sm mb-2"
                               placeholder="{{ $hasRentalItems ? 'Catatan kondisi awal (opsional)' : 'Catatan serah terima (opsional)' }}">
                        <div class="form-check mb-0">
                            <input class="form-check-input" type="checkbox" name="kelengkapan_ok" value="1" id="kelengkapanOkCheck" required>
                            <label class="form-check-label fs-xs text-dark fw-semibold" for="kelengkapanOkCheck">
                                {{ $hasRentalItems ? "Jaminan ({$jaminanPesanan}) & {$items->sum('qty')} unit lengkap." : "{$items->sum('qty')} unit pembelian diserahkan lengkap." }}
                            </label>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-wb w-100 rounded-pill fw-semibold">
                        <i class="bi bi-box-arrow-up-right me-1"></i>
                        {{ $hasRentalItems ? 'Serahkan Alat' : 'Serahkan & Selesaikan' }}
                    </button>
                </form>
            </div>
        @endif

        {{-- Panel 2: Pengembalian & Denda (Berbasis Blok 24 Jam) --}}
        @if ($canReturn)
            @php
                $dendaTipe    = $operational['denda_tipe'] ?? 'persentase';
                $dendaPersen  = (int) ($operational['denda_persen'] ?? 50);
                $dendaNominal = (int) ($operational['denda_telat_per_hari'] ?? 15000);
                $rentalOnlyTotal = (int) $items->where('type', '!=', 'jual')->sum('subtotal');
                $baseDailySource = $rentalOnlyTotal > 0 ? $rentalOnlyTotal : (int) $booking->total_price;
                $dailyRate    = (int) round(($booking->total_days > 0 ? ($baseDailySource / $booking->total_days) : $baseDailySource));
            @endphp
            <div class="card-clean p-4">
                <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom">
                    <h6 class="fw-bold text-dark mb-0">Pengembalian Alat</h6>
                    <span class="badge {{ $lateDays > 0 ? 'bg-danger-subtle text-danger-emphasis' : 'bg-wb-green-soft' }}">
                        {{ $lateDays > 0 ? "Telat {$lateDays} hari" : 'Tepat Waktu' }}
                    </span>
                </div>

                @if ($lateDays > 0)
                    <div class="fs-xs text-muted mb-3">
                        Denda telat ({{ $lateDays }} blok 24j &times;
                        {{ $dendaTipe === 'persentase' ? $dendaPersen . '% × Rp ' . number_format($dailyRate, 0, ',', '.') : 'Rp ' . number_format($dendaNominal, 0, ',', '.') }}):
                        <strong class="text-danger">Rp {{ number_format($autoLateFee, 0, ',', '.') }}</strong>
                    </div>
                @endif

                @if ($remainingBalance > 0)
                    <div class="alert alert-warning py-2 px-3 fs-xs mb-3">
                        <i class="bi bi-exclamation-triangle-fill me-1"></i>
                        <strong>Sisa tagihan Rp {{ number_format($remainingBalance, 0, ',', '.') }}.</strong> Catat pelunasan di bawah.
                    </div>
                @endif

                <form id="kasirShowReturnForm"
                      action="{{ route('kasir.transactions.return', $booking->id) }}"
                      method="POST"
                      data-remaining-sewa="{{ $remainingBalance }}">
                    @csrf
                    <div class="row g-2 mb-2">
                        <div class="col-6">
                            <label for="dendaTelatShow" class="form-label fs-xs text-muted mb-1">Denda Telat (Rp)</label>
                            <input type="number" name="denda_telat" id="dendaTelatShow" min="0" value="{{ $autoLateFee }}" class="form-control form-control-sm">
                        </div>
                        <div class="col-6">
                            <label for="dendaRusakShow" class="form-label fs-xs text-muted mb-1">Denda Rusak (Rp)</label>
                            <input type="number" name="denda_rusak" id="dendaRusakShow" min="0" value="0" class="form-control form-control-sm">
                        </div>
                    </div>

                    <div class="row g-2 mb-2">
                        <div class="col-6">
                            <label for="pelunasanReturnShow" class="form-label fs-xs text-muted mb-1">Pelunasan (Rp)</label>
                            <input type="number" name="pelunasan_amount" id="pelunasanReturnShow" min="0"
                                   value="{{ $remainingBalance + $autoLateFee }}" class="form-control form-control-sm">
                        </div>
                        <div class="col-6">
                            <label for="returnPayMethodShow" class="form-label fs-xs text-muted mb-1">Metode</label>
                            <select name="pelunasan_method" id="returnPayMethodShow" class="form-select form-select-sm">
                                <option value="Cash (Tunai)">Cash (Tunai)</option>
                                <option value="Transfer / QRIS">Transfer / QRIS</option>
                            </select>
                        </div>
                    </div>
                    <div class="d-flex justify-content-between fs-xs text-muted py-2 px-3 rounded-3 bg-light border mb-3">
                        <span>Total tagihan akhir</span>
                        <strong id="totalTagihanReturnShow" class="text-wb-green">Rp {{ number_format($remainingBalance + $autoLateFee, 0, ',', '.') }}</strong>
                    </div>

                    <div class="mb-3">
                        <input type="text" name="catatan_kondisi" id="catatanKondisiShow"
                               class="form-control form-control-sm" placeholder="Catatan kondisi kembali (opsional)">
                    </div>

                    <button type="submit" class="btn btn-wb w-100 rounded-pill fw-semibold">
                        <i class="bi bi-box-arrow-in-down me-1"></i> Selesaikan Pengembalian
                    </button>
                </form>
            </div>
        @endif

        {{-- Panel 3: Pembatalan Resmi --}}
        @if ($canCancel)
            <div class="card-clean p-3">
                <button class="btn btn-link text-danger text-decoration-none p-0 w-100 d-flex justify-content-between align-items-center small fw-semibold"
                        type="button"
                        data-bs-toggle="collapse"
                        data-bs-target="#collapseCancelBooking"
                        aria-expanded="false">
                    <span><i class="bi bi-x-circle me-1"></i> Pembatalan Resmi / Refund</span>
                    <i class="bi bi-chevron-down"></i>
                </button>
                <div class="collapse mt-3" id="collapseCancelBooking">
                    <form action="{{ route('kasir.transactions.cancel', $booking->id) }}" method="POST">
                        @csrf
                        <textarea name="alasan" id="alasanBatalInput" rows="2" class="form-control form-control-sm mb-2" required
                                  placeholder="Alasan pembatalan &amp; keterangan refund..."></textarea>
                        <button type="submit" class="btn btn-outline-danger btn-sm w-100 rounded-pill fw-semibold">
                            Batalkan Pesanan Resmi
                        </button>
                    </form>
                </div>
            </div>
        @endif

        {{-- Panel 4: Status Final atau Pelunasan Pasca-Selesai --}}
        @if (!$canHandover && !$canReturn && !$canCancel)
            @if ($booking->status === 'completed' && $remainingBalance > 0)
                <div class="card-clean p-4 border-warning">
                    <div class="alert alert-warning py-2 px-3 fs-xs mb-3">
                        <i class="bi bi-exclamation-triangle-fill me-1"></i>
                        <strong>Belum Lunas:</strong> Sisa tagihan <strong>Rp {{ number_format($remainingBalance, 0, ',', '.') }}</strong>.
                    </div>
                    <form action="{{ route('kasir.payments.record', $booking->id) }}" method="POST">
                        @csrf
                        <div class="mb-2">
                            <label for="finalPayChannel" class="form-label fs-xs text-muted mb-1">Metode Pelunasan</label>
                            <select name="channel" id="finalPayChannel" class="form-select form-select-sm" required>
                                <option value="Tunai di Counter">Cash (Tunai)</option>
                                <option value="Transfer via WA">Transfer Bank</option>
                                <option value="QRIS via WA">QRIS</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="finalPayAmount" class="form-label fs-xs text-muted mb-1">Nominal (Rp)</label>
                            <input type="number" name="amount" id="finalPayAmount" min="1000" value="{{ $remainingBalance }}" class="form-control form-control-sm" required>
                        </div>
                        <button type="submit" class="btn btn-wb btn-sm w-100 rounded-pill fw-semibold">
                            Catat Pelunasan
                        </button>
                    </form>
                </div>
            @else
                <div class="card-clean p-4">
                    <div class="small fw-bold text-dark mb-1">Status Final ({{ $statusLabel }})</div>
                    <p class="fs-xs text-muted mb-0">
                        Transaksi selesai diproses. Gunakan tombol <strong>Cetak Struk</strong> untuk arsip.
                    </p>
                </div>
            @endif
        @endif
    </div>
</div>

{{-- Modal Lightbox Preview Bukti Pembayaran --}}
<div class="modal fade" id="kasirProofLightboxModal" tabindex="-1" aria-labelledby="kasirProofLightboxLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow rounded-4 overflow-hidden">
            <div class="modal-header border-bottom py-2 px-3">
                <h6 class="modal-title fw-bold small text-dark" id="kasirProofLightboxLabel">Bukti Pembayaran {{ $booking->code }}</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body p-3 bg-light text-center">
                <img id="kasirProofLightboxImg" src="" alt="Bukti Pembayaran" class="img-fluid rounded-3 proof-lightbox-img">
            </div>
        </div>
    </div>
</div>
@endsection
