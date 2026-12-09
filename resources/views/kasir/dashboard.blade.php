
@extends('layouts.kasir')

@section('title', 'Dashboard Kasir')
@section('page-title', 'Dashboard')

@section('content')

<div class="mb-4">
    <h4 class="fw-bold">Selamat Datang, {{ Auth::user()->name ?? 'Kasir' }}!</h4>
    <p class="text-muted mb-0">
        Berikut ringkasan aktivitas penyewaan WB Adventure.
    </p>
</div>

<!-- Statistik -->
<div class="row g-3 mb-4">

    <div class="col-md-6 col-xl-3">
        <div class="card content-card p-3 h-100">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <p class="text-muted mb-2">Total Transaksi</p>
                    <h3 class="fw-bold mb-0">0</h3>
                </div>
                <div class="rounded-3 p-3 bg-success-subtle text-success">
                    <i class="bi bi-receipt fs-4"></i>
                </div>
            </div>
            <small class="text-muted mt-3">Seluruh transaksi penyewaan</small>
        </div>
    </div>

    <div class="col-md-6 col-xl-3">
        <div class="card content-card p-3 h-100">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <p class="text-muted mb-2">Menunggu Pengambilan</p>
                    <h3 class="fw-bold mb-0">0</h3>
                </div>
                <div class="rounded-3 p-3 bg-warning-subtle text-warning">
                    <i class="bi bi-box-seam fs-4"></i>
                </div>
            </div>
            <small class="text-muted mt-3">Transaksi yang perlu diproses</small>
        </div>
    </div>

    <div class="col-md-6 col-xl-3">
        <div class="card content-card p-3 h-100">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <p class="text-muted mb-2">Sedang Disewa</p>
                    <h3 class="fw-bold mb-0">0</h3>
                </div>
                <div class="rounded-3 p-3 bg-primary-subtle text-primary">
                    <i class="bi bi-truck fs-4"></i>
                </div>
            </div>
            <small class="text-muted mt-3">Peralatan belum dikembalikan</small>
        </div>
    </div>

    <div class="col-md-6 col-xl-3">
        <div class="card content-card p-3 h-100">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <p class="text-muted mb-2">Selesai</p>
                    <h3 class="fw-bold mb-0">0</h3>
                </div>
                <div class="rounded-3 p-3 bg-info-subtle text-info">
                    <i class="bi bi-check-circle fs-4"></i>
                </div>
            </div>
            <small class="text-muted mt-3">Transaksi telah selesai</small>
        </div>
    </div>

</div>

<!-- Konten Dashboard -->
<div class="row g-3">

    <div class="col-lg-8">
        <div class="card content-card p-4 h-100">

            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="fw-bold mb-0">Transaksi Terbaru</h5>
                <span class="badge text-bg-light">Informasi</span>
            </div>

            <div class="table-responsive">
                <table class="table align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>Kode Booking</th>
                            <th>Pelanggan</th>
                            <th>Tanggal Sewa</th>
                            <th>Status</th>
                        </tr>
                    </thead>

                    <tbody>
                        <tr>
                            <td colspan="4" class="text-center text-muted py-4">
                                <i class="bi bi-inbox fs-2 d-block mb-2"></i>
                                Belum ada data transaksi.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

        </div>
    </div>

    <div class="col-lg-4">
        <div class="card content-card p-4 h-100">

            <h5 class="fw-bold mb-3">Menu Cepat</h5>

            <div class="d-grid gap-3">

                <a href="#" class="btn btn-forest py-3 text-start">
                    <i class="bi bi-plus-circle me-2"></i>
                    Buat Transaksi Baru
                </a>

                <a href="#" class="btn btn-outline-success py-3 text-start">
                    <i class="bi bi-box-arrow-in-down me-2"></i>
                    Proses Pengembalian
                </a>

                <a href="#" class="btn btn-outline-secondary py-3 text-start">
                    <i class="bi bi-clock-history me-2"></i>
                    Lihat Riwayat Transaksi
                </a>

            </div>

        </div>
    </div>

</div>

@endsection