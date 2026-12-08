@extends('layouts.public')

@section('title', 'Detail Booking ' . $booking->code . ' - WB Adventure')

@section('content')
@php
    $statusMap = [
        'pending'   => ['label' => 'Menunggu Verifikasi', 'class' => 'bg-warning text-dark'],
        'confirmed' => ['label' => 'Terkonfirmasi (Siap Diambil)', 'class' => 'bg-primary text-white'],
        'ongoing'   => ['label' => 'Sedang Disewa', 'class' => 'bg-info text-dark'],
        'completed' => ['label' => 'Selesai', 'class' => 'bg-success text-white'],
        'cancelled' => ['label' => 'Dibatalkan', 'class' => 'bg-danger text-white'],
    ];
    $badge = $statusMap[$booking->status] ?? ['label' => strtoupper($booking->status), 'class' => 'bg-secondary text-white'];

    $dpMinimal = (int) ceil($booking->total_price * 0.5);
    $waText = urlencode(
        "Halo Admin/Kasir WB Adventure, saya ingin konfirmasi booking:\n" .
        "Kode Booking: {$booking->code}\n" .
        "Nama: {$user->name}\n" .
        "Jadwal: {$booking->start_date} s/d {$booking->end_date} ({$booking->total_days} hari)\n" .
        "Total: Rp " . number_format($booking->total_price, 0, ',', '.')
    );
@endphp

<section class="py-5" style="background-color: #f4f6f8; min-height: calc(100vh - 80px);">
    <div class="container">

        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
            <a href="{{ route('customer.dashboard') }}" class="text-decoration-none text-muted small">
                ← Kembali ke Dashboard & Riwayat Sewa
            </a>
            <span class="badge rounded-pill px-3 py-2 {{ $badge['class'] }}">
                Status: {{ $badge['label'] }}
            </span>
        </div>

        @if (session('success'))
            <div class="alert alert-success border-0 shadow-sm rounded-3 small mb-4">
                {{ session('success') }}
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

        <div class="row g-4">
            {{-- KIRI: Informasi Booking & Daftar Alat --}}
            <div class="col-lg-7">
                <div class="card border-0 shadow-sm rounded-4 mb-4">
                    <div class="card-header bg-white border-bottom p-4 d-flex justify-content-between align-items-center">
                        <div>
                            <div class="text-muted small">Kode Booking</div>
                            <h5 class="fw-bold mb-0 text-dark">{{ $booking->code }}</h5>
                        </div>
                        <a href="https://wa.me/6281200000000?text={{ $waText }}" target="_blank"
                           class="btn btn-sm btn-success rounded-pill px-3">
                            Konfirmasi via WhatsApp
                        </a>
                    </div>
                    <div class="card-body p-4">
                        <div class="row g-3 small mb-4">
                            <div class="col-sm-4">
                                <div class="text-muted">Tanggal Ambil</div>
                                <div class="fw-semibold text-dark">{{ \Carbon\Carbon::parse($booking->start_date)->format('d M Y') }}</div>
                            </div>
                            <div class="col-sm-4">
                                <div class="text-muted">Tanggal Kembali</div>
                                <div class="fw-semibold text-dark">{{ \Carbon\Carbon::parse($booking->end_date)->format('d M Y') }}</div>
                            </div>
                            <div class="col-sm-4">
                                <div class="text-muted">Durasi Sewa</div>
                                <div class="fw-semibold text-dark">{{ $booking->total_days }} Hari</div>
                            </div>
                            <div class="col-12">
                                <div class="text-muted">Keterangan & Jaminan</div>
                                <div class="fw-semibold text-dark">{{ $booking->notes ?? '-' }}</div>
                            </div>
                        </div>

                        <h6 class="fw-bold small text-dark mb-3">Rincian Alat Disewa</h6>
                        <div class="table-responsive">
                            <table class="table align-middle small mb-0">
                                <thead class="table-light text-muted">
                                    <tr>
                                        <th>Alat</th>
                                        <th class="text-center">Qty</th>
                                        <th>Tarif/Hari</th>
                                        <th class="text-end">Subtotal</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($items as $item)
                                        <tr>
                                            <td class="fw-semibold text-dark">{{ $item->equipment_name }}</td>
                                            <td class="text-center">{{ $item->qty }}x</td>
                                            <td>Rp {{ number_format($item->price_per_day, 0, ',', '.') }}</td>
                                            <td class="text-end fw-semibold">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                                <tfoot class="border-top">
                                    <tr>
                                        <td colspan="3" class="fw-bold text-dark pt-3">Total Biaya Sewa</td>
                                        <td class="text-end fw-bold fs-6 pt-3" style="color: #1B4332;">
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
                                    <div class="d-flex align-items-center justify-content-between border rounded-3 p-3 small">
                                        <div class="d-flex align-items-center gap-3">
                                            <a href="{{ asset($pay->proof_path) }}" target="_blank">
                                                <img src="{{ asset($pay->proof_path) }}" alt="Bukti Bayar"
                                                     class="rounded border object-fit-cover" style="width: 54px; height: 54px;">
                                            </a>
                                            <div>
                                                <div class="fw-bold text-dark">Rp {{ number_format($pay->amount, 0, ',', '.') }}</div>
                                                <div class="text-muted">{{ $pay->note ?: 'Transfer pembayaran' }}</div>
                                                <div class="text-muted" style="font-size: 11px;">
                                                    {{ \Carbon\Carbon::parse($pay->created_at)->format('d M Y H:i') }}
                                                </div>
                                            </div>
                                        </div>
                                        <span class="badge {{ $pay->status === 'verified' ? 'bg-success' : ($pay->status === 'rejected' ? 'bg-danger' : 'bg-warning text-dark') }}">
                                            {{ strtoupper($pay->status) }}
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
                    <div class="card-header p-4 border-0" style="background-color: #1B4332;">
                        <div class="fs-5 fw-bold text-white mb-1">Upload Bukti Pembayaran</div>
                        <div class="small" style="color: rgba(255,255,255,0.8);">Transfer DP minimal 50% atau Lunas agar pesanan segera dikunci Kasir.</div>
                    </div>
                    <div class="card-body p-4">
                        <div class="p-3 rounded-3 mb-4 small" style="background-color: rgba(27, 67, 50, 0.08);">
                            <div class="fw-bold text-dark mb-1">Rekening Tujuan Transfer</div>
                            <div class="text-dark">BCA: <strong>1234567890</strong> a.n. <strong>WB Adventure</strong></div>
                            <div class="text-muted mt-1">Minimal DP (50%): <strong>Rp {{ number_format($dpMinimal, 0, ',', '.') }}</strong></div>
                        </div>

                        @if ($booking->status === 'cancelled' || $booking->status === 'completed')
                            <div class="alert alert-secondary small mb-0">
                                Transaksi ini sudah berstatus <strong>{{ strtoupper($booking->status) }}</strong>.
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
                                    <input type="file" name="proof" class="form-control" accept="image/*" required>
                                </div>

                                <div class="mb-4">
                                    <label class="form-label small fw-semibold text-dark">Catatan Pembayaran (Opsional)</label>
                                    <input type="text" name="note" class="form-control" placeholder="Contoh: Transfer DP via BCA a.n. Budi" value="{{ old('note') }}">
                                </div>

                                <button type="submit" class="btn w-100 fw-semibold py-2 text-white rounded-3" style="background-color: #1B4332;">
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
@endsection