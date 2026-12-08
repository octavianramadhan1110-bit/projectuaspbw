@extends('layouts.admin')

@section('title', 'Dashboard Admin - WB Adventure')
@section('page-title', 'Dashboard Admin')

@section('content')
{{-- HERO BANNER --}}
<div class="wb-hero-banner d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <span class="badge bg-white bg-opacity-10 text-white fw-semibold mb-2 px-3 py-1 rounded-pill" style="font-size: 0.72rem;">
            MANAJEMEN INVENTARIS
        </span>
        <h4 class="fw-bold mb-1">Selamat Datang, {{ Auth::user()->name ?? 'Admin' }}</h4>
        <p class="mb-0 text-white-50 small">Pantau ketersediaan perlengkapan outdoor, kategori alat, dan antrean booking pelanggan.</p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ Route::has('admin.category.index') ? route('admin.category.index') : '#' }}"
           class="btn btn-sm btn-outline-light rounded-pill px-3 py-2 fw-semibold">
            <i class="bi bi-tags me-1"></i> Kelola Kategori
        </a>
        <a href="{{ Route::has('admin.equipment.create') ? route('admin.equipment.create') : '#' }}"
           class="btn btn-sm btn-light text-wb rounded-pill px-3 py-2 fw-bold shadow-sm">
            <i class="bi bi-plus-lg me-1"></i> Tambah Alat
        </a>
    </div>
</div>

{{-- 4 KARTU METRIK DENGAN IKON --}}
<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3">
        <div class="stat-card h-100 d-flex align-items-center gap-3">
            <div class="stat-icon" style="background-color: rgba(27, 67, 50, 0.1); color: #1B4332;">
                <i class="bi bi-backpack2-fill"></i>
            </div>
            <div>
                <div class="text-muted small fw-medium">Total Jenis Alat</div>
                <div class="fs-4 fw-bold text-dark lh-sm">{{ $stats['total_equipment'] }}</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="stat-card h-100 d-flex align-items-center gap-3">
            <div class="stat-icon" style="background-color: rgba(16, 185, 129, 0.12); color: #059669;">
                <i class="bi bi-boxes"></i>
            </div>
            <div>
                <div class="text-muted small fw-medium">Total Unit Stok</div>
                <div class="fs-4 fw-bold text-wb lh-sm">{{ $stats['total_stock'] }}</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="stat-card h-100 d-flex align-items-center gap-3">
            <div class="stat-icon" style="background-color: rgba(59, 130, 246, 0.12); color: #2563eb;">
                <i class="bi bi-collection-fill"></i>
            </div>
            <div>
                <div class="text-muted small fw-medium">Kategori Alat</div>
                <div class="fs-4 fw-bold text-dark lh-sm">{{ $stats['total_category'] }}</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="stat-card h-100 d-flex align-items-center gap-3">
            <div class="stat-icon" style="background-color: rgba(245, 158, 11, 0.14); color: #d97706;">
                <i class="bi bi-clock-history"></i>
            </div>
            <div>
                <div class="text-muted small fw-medium">Booking Menunggu</div>
                <div class="fs-4 fw-bold text-dark lh-sm">{{ $stats['booking_pending'] }}</div>
            </div>
        </div>
    </div>
</div>

{{-- PRATINJAU INVENTARIS ALAT (GRID 4 KOLOM) --}}
<div class="wb-card mb-4 overflow-hidden">
    <div class="bg-white border-bottom py-3 px-4 d-flex justify-content-between align-items-center">
        <div class="d-flex align-items-center gap-2">
            <i class="bi bi-grid-fill text-wb"></i>
            <h6 class="fw-bold mb-0 text-dark">Inventaris Alat Terbaru</h6>
        </div>
        <a href="{{ Route::has('admin.equipment.index') ? route('admin.equipment.index') : '#' }}"
           class="text-decoration-none small fw-semibold text-wb">
            Lihat Semua <i class="bi bi-arrow-right ms-1"></i>
        </a>
    </div>
    <div class="p-4">
        @if ($latestEquipment->isEmpty())
            <div class="text-center py-4">
                <div class="stat-icon mx-auto mb-2" style="background-color: rgba(27, 67, 50, 0.08); color: #1B4332;">
                    <i class="bi bi-box-seam"></i>
                </div>
                <h6 class="fw-semibold text-dark mb-1">Belum ada data alat</h6>
                <p class="text-muted small mb-3">Tambahkan inventaris perlengkapan camping pertama kamu.</p>
                <a href="{{ Route::has('admin.equipment.create') ? route('admin.equipment.create') : '#' }}"
                   class="btn btn-sm btn-wb rounded-pill px-4">
                    + Tambah Alat Pertama
                </a>
            </div>
        @else
            <div class="row row-cols-1 row-cols-sm-2 row-cols-xl-4 g-3">
                @foreach ($latestEquipment as $item)
                    <div class="col">
                        <div class="equipment-card h-100 d-flex flex-column">
                            <div class="position-relative">
                                <img src="{{ asset($item->photo ?: 'images/category/tenda.jpg') }}"
                                     alt="{{ $item->name }}"
                                     class="alat-thumb">
                                <span class="badge position-absolute top-0 end-0 m-2 {{ $item->is_active ? 'bg-success' : 'bg-secondary' }}"
                                      style="font-size: 0.65rem;">
                                    {{ $item->is_active ? 'AKTIF' : 'NONAKTIF' }}
                                </span>
                            </div>
                            <div class="p-3 d-flex flex-column justify-content-between flex-grow-1">
                                <div>
                                    <div class="text-muted fw-medium mb-1" style="font-size: 0.72rem;">
                                        <i class="bi bi-tag me-1"></i>{{ $item->category->name ?? 'Umum' }}
                                    </div>
                                    <div class="fw-bold text-dark small mb-2">{{ $item->name }}</div>
                                </div>
                                <div class="pt-2 border-top d-flex justify-content-between align-items-center small">
                                    <span class="fw-bold text-wb">
                                        Rp {{ number_format($item->price_per_day, 0, ',', '.') }}<span class="fw-normal text-muted">/hari</span>
                                    </span>
                                    <span class="badge bg-light text-dark border fw-semibold" style="font-size: 0.72rem;">
                                        Stok: {{ $item->stock_total }}
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</div>

{{-- TABEL REKAPITULASI PER KATEGORI --}}
<div class="wb-card overflow-hidden">
    <div class="bg-white border-bottom py-3 px-4 d-flex align-items-center gap-2">
        <i class="bi bi-bar-chart-steps text-wb"></i>
        <h6 class="fw-bold mb-0 text-dark">Rekapitulasi Stok per Kategori</h6>
    </div>
    <div class="p-0">
        @if ($categorySummary->isEmpty())
            <div class="text-center py-4 px-3 small text-muted">
                Belum ada kategori alat yang terdaftar.
            </div>
        @else
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead class="table-light text-muted">
                        <tr>
                            <th class="ps-4" style="width: 60px;">No</th>
                            <th>Nama Kategori</th>
                            <th>Jumlah Jenis Alat</th>
                            <th>Total Unit Stok</th>
                            <th class="text-end pe-4">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($categorySummary as $index => $cat)
                            <tr>
                                <td class="ps-4 text-muted">{{ $index + 1 }}</td>
                                <td class="fw-semibold text-dark">{{ $cat->name }}</td>
                                <td>{{ $cat->equipment_count }} jenis</td>
                                <td>
                                    <span class="badge bg-success bg-opacity-10 text-success px-2 py-1">
                                        {{ $cat->equipment_sum_stock_total ?? 0 }} unit
                                    </span>
                                </td>
                                <td class="text-end pe-4">
                                    <a href="{{ Route::has('admin.category.index') ? route('admin.category.index') : '#' }}"
                                       class="btn btn-sm btn-outline-secondary rounded-pill px-3">
                                        Kelola
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
@endsection