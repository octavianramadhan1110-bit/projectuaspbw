@extends('layouts.kasir')

@section('title', 'Struk Thermal ' . $booking->code . ' - WB Adventure')
@section('page-title', 'Struk Transaksi (Thermal 58mm)')

@php
    $totalPaid    = (int) $payments->sum('amount');
    $totalPenalty = (int) $penalties->sum('amount');
    $grandTotal   = (int) $booking->total_price + $totalPenalty;
    $remaining    = max(0, $grandTotal - $totalPaid);
    $isSaleOnly   = $items->isNotEmpty() && $items->every(fn ($i) => ($i->type ?? 'sewa') === 'jual');
@endphp

@section('content')
{{-- Baris Kontrol Layar (Disembunyikan Otomatis Saat Cetak Thermal) --}}
<div class="d-flex justify-content-between align-items-center mb-3 no-print">
    <a href="{{ route('kasir.transactions.show', $booking->id) }}" class="btn btn-sm btn-outline-secondary rounded-pill px-3">
        <i class="bi bi-arrow-left me-1"></i> Kembali ke Detail
    </a>
    <button type="button" class="btn btn-sm btn-wb rounded-pill px-4 fw-semibold" data-print-receipt>
        <i class="bi bi-printer me-1"></i> Cetak Struk Thermal
    </button>
</div>

{{-- Wadah Struk Printer Thermal 58mm/80mm --}}
<div class="receipt-thermal-paper mx-auto">
    {{-- Header Toko --}}
    <div class="text-center">
        <div class="receipt-store-title">{{ strtoupper($operational['nama_toko'] ?? 'WB ADVENTURE') }}</div>
        <div>{{ $operational['alamat_basecamp'] ?? 'Basecamp WB Adventure Subang' }}</div>
        <div>WA: {{ $waDisplay }}</div>
        <div>Buka: {{ $operational['jam_operasional'] ?? '08.00 - 21.00 WIB' }}</div>
    </div>

    <div class="receipt-divider"></div>

    {{-- Meta Transaksi --}}
    <div class="receipt-meta-lines">
        <div class="receipt-row"><span>No. Struk</span><strong>{{ $booking->code }}</strong></div>
        <div class="receipt-row"><span>Cetak</span><span>{{ now()->format('d/m/y H:i') }}</span></div>
        <div class="receipt-row"><span>Kasir</span><span>{{ Auth::user()->name ?? 'Kasir' }}</span></div>
        <div class="receipt-row"><span>Pelanggan</span><span>{{ $booking->customer_name }}</span></div>
        @if (!empty($booking->customer_phone))
            <div class="receipt-row"><span>No. HP</span><span>{{ $booking->customer_phone }}</span></div>
        @endif
        @if ($isSaleOnly)
            <div class="receipt-row"><span>Tipe</span><strong>BELI PUTUS</strong></div>
            <div class="receipt-row"><span>Tgl Ambil</span><span>{{ \Carbon\Carbon::parse($booking->start_date)->format('d/m/Y') }}</span></div>
        @else
            <div class="receipt-row"><span>Ambil</span><span>{{ \Carbon\Carbon::parse($booking->start_date)->format('d/m/Y') }}</span></div>
            <div class="receipt-row"><span>Kembali</span><span>{{ \Carbon\Carbon::parse($booking->end_date)->format('d/m/Y') }} ({{ $booking->total_days }} hr)</span></div>
        @endif
        <div class="receipt-row"><span>Status</span><strong class="text-uppercase">{{ $booking->status }}</strong></div>
    </div>

    <div class="receipt-divider"></div>

    {{-- Daftar Item Format Ringkas Thermal --}}
    <div class="receipt-items">
        @foreach ($items as $item)
            @php $isSaleItem = ($item->type ?? 'sewa') === 'jual'; @endphp
            <div class="receipt-item-block">
                <div class="receipt-item-name">
                    {{ $item->equipment_name }}{{ $isSaleItem ? ' [BELI]' : '' }}
                </div>
                <div class="receipt-row">
                    <span>
                        {{ $item->qty }} x Rp {{ number_format($item->price_per_day, 0, ',', '.') }}{{ $isSaleItem ? '' : ' x ' . $booking->total_days . 'hr' }}
                    </span>
                    <span>Rp {{ number_format($item->subtotal, 0, ',', '.') }}</span>
                </div>
            </div>
        @endforeach
    </div>

    {{-- Rincian Denda (Jika Ada) --}}
    @if ($penalties->isNotEmpty())
        <div class="receipt-divider"></div>
        <div class="receipt-section-title">RINCIAN DENDA</div>
        @foreach ($penalties as $pen)
            <div class="receipt-item-block">
                <div class="receipt-row">
                    <span class="text-uppercase">{{ $pen->type }}</span>
                    <span>Rp {{ number_format($pen->amount, 0, ',', '.') }}</span>
                </div>
                @if (!empty($pen->note))
                    <div class="receipt-item-sub">{{ $pen->note }}</div>
                @endif
            </div>
        @endforeach
    @endif

    <div class="receipt-divider"></div>

    {{-- Ringkasan Total Pembayaran --}}
    <div class="receipt-totals">
        <div class="receipt-row">
            <span>{{ $isSaleOnly ? 'Subtotal' : 'Sewa (' . $booking->total_days . ' hr)' }}</span>
            <span>Rp {{ number_format($booking->total_price, 0, ',', '.') }}</span>
        </div>
        @if ($totalPenalty > 0)
            <div class="receipt-row">
                <span>Total Denda</span>
                <span>Rp {{ number_format($totalPenalty, 0, ',', '.') }}</span>
            </div>
        @endif
        <div class="receipt-row receipt-grand-total">
            <span>TOTAL</span>
            <span>Rp {{ number_format($grandTotal, 0, ',', '.') }}</span>
        </div>
        <div class="receipt-row">
            <span>Dibayar</span>
            <span>Rp {{ number_format($totalPaid, 0, ',', '.') }}</span>
        </div>
        @if ($payments->isNotEmpty())
            @php
                $paymentNotes = $payments->pluck('note')->filter()->unique()->implode(', ');
            @endphp
            @if ($paymentNotes !== '')
                <div class="receipt-item-sub">Metode: {{ $paymentNotes }}</div>
            @endif
        @endif
        <div class="receipt-row receipt-status-pay">
            <span>{{ $remaining > 0 ? 'SISA BAYAR' : 'STATUS BAYAR' }}</span>
            <strong>{{ $remaining > 0 ? 'Rp ' . number_format($remaining, 0, ',', '.') : 'LUNAS' }}</strong>
        </div>
    </div>

    <div class="receipt-divider"></div>

    {{-- Footer Struk --}}
    <div class="text-center receipt-footer">
        @if (!$isSaleOnly)
            <div>Jaminan: {{ $operational['syarat_jaminan'] ?? 'KTP Asli' }}</div>
            <div>Hitungan sewa per 24 jam penuh.</div>
        @endif
        <div class="mt-1">Terima kasih telah berbelanja</div>
        <div>di {{ $operational['nama_toko'] ?? 'WB Adventure' }}!</div>
    </div>
</div>
@endsection
