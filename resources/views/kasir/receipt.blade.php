@extends('layouts.kasir')

@section('title', 'Struk Transaksi ' . $booking->code . ' - WB Adventure')
@section('page-title', 'Struk Transaksi')

@php
    $totalPaid = (int) $payments->sum('amount');
    $totalPenalty = (int) $penalties->sum('amount');
    $grandTotal = (int) $booking->total_price + $totalPenalty;
    $remaining = max(0, $grandTotal - $totalPaid);
@endphp

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3 no-print">
    <a href="{{ route('kasir.transactions.show', $booking->id) }}" class="btn btn-sm btn-outline-secondary rounded-pill px-3">
        <i class="bi bi-arrow-left me-1"></i> Kembali ke Detail Transaksi
    </a>
    <button type="button" class="btn btn-sm btn-wb rounded-pill px-4 fw-semibold" data-print-receipt>
        <i class="bi bi-printer me-1"></i> Cetak Struk
    </button>
</div>

<div class="card-clean p-4 mx-auto receipt-paper">
    <div class="text-center border-bottom pb-3 mb-3">
        <h5 class="font-display fw-bold mb-1">{{ $operational['nama_toko'] ?? 'WB Adventure Outdoor Rental' }}</h5>
        <div class="text-muted small">{{ $operational['alamat_basecamp'] ?? 'Basecamp WB Adventure' }}</div>
        <div class="text-muted fs-xs">
            WhatsApp: {{ $waDisplay }} | Jam Operasional: {{ $operational['jam_operasional'] ?? '08.00 - 21.00 WIB' }}
        </div>
    </div>

    <div class="row g-2 small mb-3 p-3 receipt-meta-box">
        <div class="col-sm-6">
            <div><span class="text-muted">Kode Booking:</span> <strong>{{ $booking->code }}</strong></div>
            <div><span class="text-muted">Pelanggan:</span> <strong>{{ $booking->customer_name }}</strong></div>
            <div><span class="text-muted">No. HP:</span> {{ $booking->customer_phone ?: '-' }}</div>
        </div>
        <div class="col-sm-6 text-sm-end">
            <div><span class="text-muted">Tanggal Ambil:</span> {{ \Carbon\Carbon::parse($booking->start_date)->format('d M Y') }}</div>
            <div><span class="text-muted">Tanggal Kembali:</span> {{ \Carbon\Carbon::parse($booking->end_date)->format('d M Y') }}</div>
            <div><span class="text-muted">Durasi:</span> {{ $booking->total_days }} hari | Status: <strong class="text-uppercase">{{ $booking->status }}</strong></div>
        </div>
    </div>

    <div class="table-responsive mb-3">
        <table class="table table-sm align-middle">
            <thead class="table-light">
                <tr class="small text-muted">
                    <th>Perlengkapan</th>
                    <th class="text-center">Qty</th>
                    <th class="text-end">Harga / Hari</th>
                    <th class="text-end">Subtotal</th>
                </tr>
            </thead>
            <tbody class="small">
                @foreach ($items as $item)
                    <tr>
                        <td>{{ $item->equipment_name }}</td>
                        <td class="text-center">{{ $item->qty }}</td>
                        <td class="text-end">Rp {{ number_format($item->price_per_day, 0, ',', '.') }}</td>
                        <td class="text-end">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    @if ($penalties->isNotEmpty())
        <div class="mb-3">
            <h6 class="fw-bold fs-xs text-uppercase text-danger mb-2">Rincian Denda</h6>
            <table class="table table-sm mb-0 small">
                <tbody>
                    @foreach ($penalties as $pen)
                        <tr>
                            <td class="text-capitalize">{{ $pen->type }} &mdash; {{ $pen->note }}</td>
                            <td class="text-end text-danger fw-semibold">Rp {{ number_format($pen->amount, 0, ',', '.') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    <div class="border-top pt-3 small">
        <div class="d-flex justify-content-between mb-1">
            <span class="text-muted">Subtotal Sewa ({{ $booking->total_days }} hari)</span>
            <span>Rp {{ number_format($booking->total_price, 0, ',', '.') }}</span>
        </div>
        @if ($totalPenalty > 0)
            <div class="d-flex justify-content-between mb-1">
                <span class="text-muted">Total Denda</span>
                <span class="text-danger">Rp {{ number_format($totalPenalty, 0, ',', '.') }}</span>
            </div>
        @endif
        <div class="d-flex justify-content-between fw-bold fs-6 border-top pt-2 mt-2">
            <span>Total Tagihan</span>
            <span>Rp {{ number_format($grandTotal, 0, ',', '.') }}</span>
        </div>
        <div class="d-flex justify-content-between mt-1">
            <span class="text-muted">Pembayaran Terverifikasi</span>
            <span class="text-wb-green fw-semibold">Rp {{ number_format($totalPaid, 0, ',', '.') }}</span>
        </div>
        <div class="d-flex justify-content-between mt-1">
            <span class="text-muted">Sisa / Kekurangan</span>
            <span class="fw-bold {{ $remaining > 0 ? 'text-danger' : 'text-wb-green' }}">
                Rp {{ number_format($remaining, 0, ',', '.') }}
            </span>
        </div>
    </div>

    <div class="border-top mt-4 pt-3 text-center text-muted fs-xs">
        <div>Syarat jaminan pengambilan: {{ $operational['syarat_jaminan'] ?? 'KTP Asli' }}.</div>
        <div>Terima kasih telah menyewa di {{ $operational['nama_toko'] ?? 'WB Adventure' }}. Dicetak oleh {{ Auth::user()->name ?? 'Kasir' }} pada {{ now()->format('d M Y H:i') }}.</div>
    </div>
</div>
@endsection
