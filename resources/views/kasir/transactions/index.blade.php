@extends('layouts.kasir')

@section('title', 'Transaksi Sewa - WB Adventure')
@section('page-title', 'Daftar Transaksi & Verifikasi')

@php
    // Label status seragam lintas Pelanggan & Kasir:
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

    $filterTabs = [
        'all'       => 'Semua',
        'pending'   => 'Belum Bayar / Cek Kasir',
        'confirmed' => 'Siap Diambil',
        'ongoing'   => 'Sedang Disewa',
        'completed' => 'Selesai',
        'cancelled' => 'Dibatalkan',
    ];
@endphp

@section('content')
<div class="card-clean p-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4 pb-3 border-bottom">
        <div>
            <h6 class="fw-bold text-dark mb-0">Kelola Transaksi Pelanggan &amp; Counter</h6>
            <small class="text-muted">Verifikasi bukti transfer, serah terima unit, atau cetak struk.</small>
        </div>
        <a href="{{ route('kasir.transactions.create') }}" class="btn btn-wb btn-sm rounded-pill px-3 fw-semibold">
            <i class="bi bi-plus-circle me-1"></i> Input Booking Manual
        </a>
    </div>

    <div class="row g-3 align-items-center mb-4">
        <div class="col-lg-8">
            <div class="d-flex flex-wrap gap-2">
                @foreach ($filterTabs as $key => $label)
                    <a href="{{ route('kasir.transactions.index', array_filter(['status' => $key, 'q' => $keyword])) }}"
                       class="btn btn-sm rounded-pill px-3 {{ $statusFilter === $key ? 'btn-wb' : 'btn-outline-secondary' }}">
                        {{ $label }}
                    </a>
                @endforeach
            </div>
        </div>
        <div class="col-lg-4">
            <form action="{{ route('kasir.transactions.index') }}" method="GET" class="d-flex gap-2">
                <input type="hidden" name="status" value="{{ $statusFilter }}">
                <input type="text" name="q" value="{{ $keyword }}" class="form-control form-control-sm"
                       placeholder="Cari kode booking / nama / HP...">
                <button type="submit" class="btn btn-sm btn-outline-wb px-3">
                    <i class="bi bi-search"></i>
                </button>
            </form>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table align-middle table-hover mb-0">
            <thead class="table-light">
                <tr class="small text-muted">
                    <th>Kode</th>
                    <th>Pelanggan</th>
                    <th>Ringkasan Item</th>
                    <th>Jadwal</th>
                    <th>Total</th>
                    <th>Pembayaran</th>
                    <th>Status</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($transactions as $trx)
                    @php
                        [$badgeClass, $statusLabel] = $statusBadgeMap[$trx->status] ?? ['bg-secondary-subtle text-secondary', ucfirst((string) $trx->status)];
                        if (in_array($trx->status, ['pending', 'menunggu_pembayaran'], true) && in_array($trx->payment_status, ['pending', 'menunggu'], true)) {
                            $statusLabel = 'Menunggu Cek Kasir';
                        }
                        $isSaleOnlyTrx = (bool) ($trx->is_sale_only ?? false);
                    @endphp
                    <tr>
                        <td class="fw-semibold small">{{ $trx->code }}</td>
                        <td>
                            <div class="fw-semibold small text-dark">
                                {{ $trx->customer_name }}
                                @if (($trx->customer_cancel_count ?? 0) >= 3)
                                    <span class="badge bg-danger-subtle text-danger-emphasis ms-1">Sering Batal ({{ $trx->customer_cancel_count }}x)</span>
                                @endif
                            </div>
                            <div class="text-muted fs-xs">{{ $trx->customer_phone ?: '-' }}</div>
                        </td>
                        <td>
                            <span class="text-muted small">{{ $trx->ringkasan_alat ?: '-' }}</span>
                        </td>
                        <td class="small">
                            <div>{{ \Carbon\Carbon::parse($trx->start_date)->format('d M Y') }}</div>
                            @if ($isSaleOnlyTrx)
                                <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle fs-xs">Beli Putus</span>
                            @else
                                <span class="text-muted fs-xs">s/d {{ \Carbon\Carbon::parse($trx->end_date)->format('d M Y') }} ({{ $trx->total_days }} hr)</span>
                            @endif
                        </td>
                        <td class="fw-semibold small">Rp {{ number_format($trx->total_price, 0, ',', '.') }}</td>
                        <td>
                            @if (($trx->paid_amount ?? 0) > 0)
                                @if (($trx->remaining_amount ?? 0) === 0)
                                    <span class="badge bg-success-subtle text-success-emphasis">Lunas</span>
                                @else
                                    <span class="badge bg-info-subtle text-info-emphasis">DP Rp {{ number_format($trx->paid_amount, 0, ',', '.') }}</span>
                                    <div class="fs-xs text-wb-orange fw-semibold mt-1">
                                        Sisa: Rp {{ number_format($trx->remaining_amount, 0, ',', '.') }}
                                    </div>
                                @endif
                            @endif

                            @if (in_array($trx->payment_status, ['pending', 'menunggu'], true))
                                <div class="mt-1">
                                    <span class="badge bg-warning-subtle text-warning-emphasis">Perlu Verifikasi</span>
                                </div>
                            @elseif (($trx->paid_amount ?? 0) === 0 && in_array($trx->payment_status, ['ditolak', 'rejected'], true))
                                <span class="badge bg-danger-subtle text-danger-emphasis">Ditolak</span>
                            @elseif (($trx->paid_amount ?? 0) === 0)
                                <span class="badge bg-secondary-subtle text-secondary">Belum Upload</span>
                            @endif
                        </td>
                        <td>
                            <span class="badge {{ $badgeClass }}">{{ $statusLabel }}</span>
                        </td>
                        <td class="text-end">
                            @php
                                $isFinal = in_array($trx->status, ['completed', 'selesai', 'cancelled', 'dibatalkan'], true);
                            @endphp
                            <div class="d-inline-flex gap-1">
                                <a href="{{ route('kasir.transactions.show', $trx->id) }}"
                                   class="btn btn-sm rounded-pill px-3 {{ $isFinal ? 'btn-outline-secondary' : 'btn-wb' }}">
                                    {{ $isFinal ? 'Detail' : 'Proses' }}
                                </a>
                                <a href="{{ route('kasir.transactions.receipt', $trx->id) }}" class="btn btn-sm btn-outline-secondary rounded-pill px-2" title="Cetak Struk">
                                    <i class="bi bi-printer"></i>
                                </a>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-center text-muted small py-5">
                            Tidak ada transaksi yang sesuai filter.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
