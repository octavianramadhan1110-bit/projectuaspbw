@extends('layouts.kasir')

@section('title', 'Dashboard Kasir - WB Adventure')
@section('page-title', 'Ringkasan Transaksi & Operasional')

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
@endphp

@section('content')
{{-- Baris 1: 4 Kartu KPI Minimalis (Setara Admin) --}}
<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3">
        <div class="card-clean kasir-stat-card p-3 h-100">
            <div class="d-flex justify-content-between align-items-center mb-2 gap-2">
                <span class="text-muted small fw-semibold">Total Transaksi</span>
                <span class="kasir-kpi-icon bg-wb-green-soft"><i class="bi bi-receipt"></i></span>
            </div>
            <h3 class="fw-bold text-dark mb-1">{{ $stats['total'] ?? 0 }}</h3>
            <div class="text-muted fs-xs">Seluruh riwayat booking</div>
        </div>
    </div>

    <div class="col-6 col-xl-3">
        <div class="card-clean kasir-stat-card p-3 h-100">
            <div class="d-flex justify-content-between align-items-center mb-2 gap-2">
                <span class="text-muted small fw-semibold">Antrean Proses</span>
                <span class="kasir-kpi-icon bg-wb-orange-soft"><i class="bi bi-hourglass-split"></i></span>
            </div>
            <h3 class="fw-bold text-dark mb-1">{{ $stats['menunggu'] ?? 0 }}</h3>
            <div class="text-muted fs-xs">
                @if (($pendingVerifCount ?? 0) > 0)
                    <span class="text-wb-orange fw-semibold">{{ $pendingVerifCount }} bukti baru</span>
                @else
                    <span>Menunggu / siap ambil</span>
                @endif
            </div>
        </div>
    </div>

    <div class="col-6 col-xl-3">
        <div class="card-clean kasir-stat-card p-3 h-100">
            <div class="d-flex justify-content-between align-items-center mb-2 gap-2">
                <span class="text-muted small fw-semibold">Sedang Disewa</span>
                <span class="kasir-kpi-icon bg-light text-secondary"><i class="bi bi-box-seam"></i></span>
            </div>
            <h3 class="fw-bold text-dark mb-1">{{ $stats['disewa'] ?? 0 }}</h3>
            <div class="text-muted fs-xs">
                @if (($overdueCount ?? 0) > 0)
                    <span class="text-danger fw-semibold">{{ $overdueCount }} lewat jadwal</span>
                @else
                    <span>Unit aktif di lapangan</span>
                @endif
            </div>
        </div>
    </div>

    <div class="col-6 col-xl-3">
        <div class="card-clean kasir-stat-card p-3 h-100">
            <div class="d-flex justify-content-between align-items-center mb-2 gap-2">
                <span class="text-muted small fw-semibold">Selesai</span>
                <span class="kasir-kpi-icon bg-wb-green-soft"><i class="bi bi-check2-circle"></i></span>
            </div>
            <h3 class="fw-bold text-dark mb-1">{{ $stats['selesai'] ?? 0 }}</h3>
            <div class="text-muted fs-xs">Pengembalian tuntas</div>
        </div>
    </div>
</div>

{{-- Baris 2: Strip Prioritas Kasir (Muncul hanya jika ada tugas mendesak) --}}
@if (($pendingVerifCount ?? 0) > 0 || ($overdueCount ?? 0) > 0)
    <div class="kasir-priority-alert p-3 mb-4 d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div class="d-flex align-items-start gap-2 small">
            <i class="bi bi-exclamation-triangle-fill text-wb-orange mt-1"></i>
            <div>
                <span class="fw-bold text-dark">Perlu Tindak Lanjut Kasir:</span>
                @if (($pendingVerifCount ?? 0) > 0)
                    <span class="badge bg-white text-dark border fw-semibold ms-1">
                        {{ $pendingVerifCount }} bukti bayar menunggu cek kasir
                    </span>
                @endif
                @if (($overdueCount ?? 0) > 0)
                    <span class="badge bg-white text-danger border fw-semibold ms-1">
                        {{ $overdueCount }} sewa melewati tanggal kembali
                    </span>
                @endif
            </div>
        </div>
        <div class="d-flex gap-3">
            @if (($pendingVerifCount ?? 0) > 0)
                <a href="{{ route('kasir.transactions.index', ['status' => 'pending']) }}" class="text-decoration-none small fw-bold text-wb-green text-nowrap">
                    Verifikasi Bayar &rarr;
                </a>
            @endif
            @if (($overdueCount ?? 0) > 0)
                <a href="{{ route('kasir.returns.index') }}" class="text-decoration-none small fw-bold text-danger text-nowrap">
                    Cek Pengembalian &rarr;
                </a>
            @endif
        </div>
    </div>
@endif

{{-- Baris 3: Proporsi 8 : 4 (Transaksi Terbaru & Panduan Operasional Counter) --}}
<div class="row g-4">
    <div class="col-lg-8">
        <div class="card-clean p-4 h-100">
            <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom">
                <div>
                    <h6 class="fw-bold text-dark mb-0">Transaksi Aktif Terbaru</h6>
                    <small class="text-muted">Booking aktif yang menunggu cek kasir, ambil, atau kembali</small>
                </div>
                <a href="{{ route('kasir.transactions.index') }}" class="text-decoration-none small fw-semibold text-wb-green">
                    Lihat Semua &rarr;
                </a>
            </div>

            <div class="table-responsive">
                <table class="table align-middle table-hover mb-0">
                    <thead class="table-light">
                        <tr class="small text-muted">
                            <th>Kode</th>
                            <th>Pelanggan</th>
                            <th>Jadwal</th>
                            <th>Total</th>
                            <th>Status</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($latestTransactions as $trx)
                            @php
                                [$badgeClass, $statusLabel] = $statusBadgeMap[$trx->status] ?? ['bg-secondary-subtle text-secondary', ucfirst((string) $trx->status)];
                                if (in_array($trx->status, ['pending', 'menunggu_pembayaran'], true) && in_array($trx->payment_status, ['pending', 'menunggu'], true)) {
                                    $statusLabel = 'Menunggu Cek Kasir';
                                }
                            @endphp
                            <tr>
                                <td class="fw-semibold small">{{ $trx->code }}</td>
                                <td>
                                    <div class="fw-semibold small text-dark">{{ $trx->customer_name }}</div>
                                    <div class="text-muted fs-xs">{{ $trx->customer_phone ?: '-' }}</div>
                                </td>
                                <td class="small">
                                    <div>{{ \Carbon\Carbon::parse($trx->start_date)->format('d M') }} - {{ \Carbon\Carbon::parse($trx->end_date)->format('d M Y') }}</div>
                                    <span class="text-muted fs-xs">{{ $trx->total_days }} hari</span>
                                </td>
                                <td class="fw-semibold small">Rp {{ number_format($trx->total_price, 0, ',', '.') }}</td>
                                <td>
                                    <span class="badge {{ $badgeClass }}">{{ $statusLabel }}</span>
                                    @if (in_array($trx->payment_status, ['pending', 'menunggu'], true))
                                        <span class="badge bg-wb-orange-soft ms-1">Bukti Baru</span>
                                    @endif
                                </td>
                                <td class="text-end">
                                    @php
                                        $isFinal = in_array($trx->status, ['completed', 'selesai', 'cancelled', 'dibatalkan'], true);
                                    @endphp
                                    <a href="{{ route('kasir.transactions.show', $trx->id) }}"
                                       class="btn btn-sm rounded-pill px-3 {{ $isFinal ? 'btn-outline-secondary' : 'btn-outline-wb' }}">
                                        {{ $isFinal ? 'Detail' : 'Proses' }}
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center text-muted small py-4">
                                    Belum ada data transaksi.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card-clean p-4 h-100 d-flex flex-column justify-content-between">
            <div>
                <div class="mb-3 pb-2 border-bottom">
                    <h6 class="fw-bold text-dark mb-0">Standar Counter Aktif</h6>
                    <small class="text-muted">Mengacu pada pengaturan Admin</small>
                </div>

                <div class="d-flex flex-column gap-2 small mb-4">
                    <div class="d-flex justify-content-between py-1 border-bottom">
                        <span class="text-muted">Jam Basecamp</span>
                        <span class="fw-semibold text-dark">{{ $operational['jam_operasional'] ?? '08.00 - 21.00 WIB' }}</span>
                    </div>
                    <div class="d-flex justify-content-between py-1 border-bottom">
                        <span class="text-muted">Minimal DP</span>
                        <span class="fw-semibold text-dark">{{ $operational['dp_minimal_persen'] ?? 50 }}% dari total sewa</span>
                    </div>
                    <div class="d-flex justify-content-between py-1 border-bottom">
                        <span class="text-muted">Tarif Denda Telat</span>
                        @if (($operational['denda_tipe'] ?? 'persentase') === 'persentase')
                            <span class="fw-semibold text-wb-orange">{{ $operational['denda_persen'] ?? 50 }}% / hari terlambat</span>
                        @else
                            <span class="fw-semibold text-wb-orange">Rp {{ number_format($operational['denda_telat_per_hari'] ?? 15000, 0, ',', '.') }} / hari</span>
                        @endif
                    </div>
                    <div class="d-flex justify-content-between py-1">
                        <span class="text-muted">Syarat Jaminan</span>
                        <span class="fw-semibold text-dark text-end">{{ $operational['syarat_jaminan'] ?? 'KTP Asli' }}</span>
                    </div>
                </div>
            </div>

            <div class="d-grid gap-2">
                <a href="{{ route('kasir.transactions.create') }}" class="btn btn-wb rounded-pill py-2 fw-semibold">
                    <i class="bi bi-plus-circle me-1"></i> Input Booking Counter / WA
                </a>
                <a href="{{ route('kasir.returns.index') }}" class="btn btn-outline-wb rounded-pill py-2 fw-semibold">
                    <i class="bi bi-box-arrow-in-down me-1"></i> Proses Pengembalian
                </a>
            </div>
        </div>
    </div>
</div>
@endsection
