@extends('layouts.admin')

@section('title', 'Dashboard Admin - WB Adventure')
@section('page-title', 'Ringkasan Sistem & Inventaris')

@section('content')
{{-- Baris 1: 4 Kartu KPI Minimalis --}}
<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3">
        <div class="card-clean admin-stat-card p-3 h-100">
            <div class="d-flex justify-content-between align-items-center mb-2 gap-2">
                <span class="text-muted small fw-semibold">Jenis Alat</span>
                <span class="admin-kpi-icon bg-wb-green-soft"><i class="bi bi-backpack2"></i></span>
            </div>
            <h3 class="fw-bold text-dark mb-1">{{ $totalAlat }}</h3>
            <div class="text-muted fs-xs">
                <span class="text-wb-green fw-semibold">{{ $alatAktif }} aktif</span>
                @if ($alatNonaktif > 0)
                    <span>&bull; {{ $alatNonaktif }} nonaktif</span>
                @else
                    <span>di katalog</span>
                @endif
            </div>
        </div>
    </div>

    <div class="col-6 col-xl-3">
        <div class="card-clean admin-stat-card p-3 h-100">
            <div class="d-flex justify-content-between align-items-center mb-2 gap-2">
                <span class="text-muted small fw-semibold">Stok Gudang</span>
                <span class="admin-kpi-icon bg-wb-green-soft"><i class="bi bi-boxes"></i></span>
            </div>
            <h3 class="fw-bold text-dark mb-1">{{ $totalStok }}</h3>
            <div class="text-muted fs-xs">
                <span class="text-wb-green fw-semibold">{{ $totalTersedia }} siap</span>
                @if (($totalDibooking ?? 0) > 0)
                    <span>&bull; {{ $totalDibooking }} disewa</span>
                @else
                    <span>untuk disewa</span>
                @endif
            </div>
        </div>
    </div>

    <div class="col-6 col-xl-3">
        <div class="card-clean admin-stat-card p-3 h-100">
            <div class="d-flex justify-content-between align-items-center mb-2 gap-2">
                <span class="text-muted small fw-semibold">Kategori Alat</span>
                <span class="admin-kpi-icon bg-light text-secondary"><i class="bi bi-tags"></i></span>
            </div>
            <h3 class="fw-bold text-dark mb-1">{{ $totalKategori }}</h3>
            <div class="text-muted fs-xs">{{ $kategoriTerisi }} kategori terisi</div>
        </div>
    </div>

    <div class="col-6 col-xl-3">
        <div class="card-clean admin-stat-card p-3 h-100">
            <div class="d-flex justify-content-between align-items-center mb-2 gap-2">
                <span class="text-muted small fw-semibold">Pengguna</span>
                <span class="admin-kpi-icon bg-light text-secondary"><i class="bi bi-people"></i></span>
            </div>
            <h3 class="fw-bold text-dark mb-1">{{ $totalUser }}</h3>
            <div class="text-muted fs-xs">
                {{ $totalStaf }} staf &bull; {{ $totalPelanggan }} pelanggan
            </div>
        </div>
    </div>
</div>

{{-- Baris 2: Alert Stok Menipis (hanya muncul jika ada unit tersedia <= 2) --}}
@if ($lowStockItems->isNotEmpty())
    <div class="admin-low-stock-alert p-3 mb-4 d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div class="d-flex align-items-start gap-2 small">
            <i class="bi bi-exclamation-triangle-fill text-wb-orange mt-1"></i>
            <div>
                <span class="fw-bold text-dark">Perhatian Stok Menipis:</span>
                <span class="text-muted">
                    @foreach ($lowStockItems->take(4) as $low)
                        <span class="badge bg-white text-dark border fw-semibold ms-1">
                            {{ $low->name }} ({{ $low->available_stock }} unit)
                        </span>
                    @endforeach
                    @if ($lowStockItems->count() > 4)
                        <span class="ms-1">+{{ $lowStockItems->count() - 4 }} lainnya</span>
                    @endif
                </span>
            </div>
        </div>
        <a href="{{ route('admin.equipment.index') }}" class="text-decoration-none small fw-bold text-wb-green text-nowrap">
            Cek Inventaris &rarr;
        </a>
    </div>
@endif

{{-- Baris 3: Proporsi 5 : 7 (Distribusi Kategori & Inventaris Terbaru) --}}
<div class="row g-4 mb-4">
    {{-- Kiri (5 Kolom): Distribusi Stok per Kategori --}}
    <div class="col-lg-5">
        <div class="card-clean p-4 h-100">
            <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom">
                <div>
                    <h6 class="fw-bold text-dark mb-0">Distribusi Stok per Kategori</h6>
                    <small class="text-muted">Proporsi unit gudang tiap kelompok alat</small>
                </div>
                <a href="{{ route('admin.categories.index') }}" class="text-decoration-none small fw-semibold text-wb-green">
                    Kelola &rarr;
                </a>
            </div>

            @if ($rekapKategori->isEmpty())
                <div class="text-center text-muted small py-4">Belum ada data kategori.</div>
            @else
                <div class="d-flex flex-column gap-3">
                    @foreach ($rekapKategori as $kat)
                        @php $unitCount = (int) ($kat->equipment_sum_stock_total ?? 0); @endphp
                        <div>
                            <div class="d-flex justify-content-between align-items-center small mb-1">
                                <span class="fw-semibold text-dark">{{ $kat->name }}</span>
                                <span class="text-muted fs-xs">
                                    {{ $kat->equipment_count }} jenis &bull; <strong class="text-dark">{{ $unitCount }} unit</strong>
                                </span>
                            </div>
                            <div class="progress admin-progress-thin">
                                <div class="progress-bar admin-progress-bar-wb js-progress-bar" data-width="{{ $kat->stock_share }}"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    {{-- Kanan (7 Kolom): Inventaris Terbaru --}}
    <div class="col-lg-7">
        <div class="card-clean p-4 h-100">
            <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom">
                <div>
                    <h6 class="fw-bold text-dark mb-0">Inventaris Terbaru</h6>
                    <small class="text-muted">Perbandingan stok tersedia hari ini vs total gudang</small>
                </div>
                <a href="{{ route('admin.equipment.index') }}" class="text-decoration-none small fw-semibold text-wb-green">
                    Lihat Semua &rarr;
                </a>
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle small mb-0">
                    <thead class="table-light text-muted">
                        <tr>
                            <th>Alat</th>
                            <th>Kategori</th>
                            <th class="text-end">Tarif/24j</th>
                            <th class="text-center">Tersedia</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($alatTerbaru as $item)
                            @php
                                $avail = $item->available_stock ?? $item->stock_total;
                                $availBadge = $avail <= 0
                                    ? 'bg-danger bg-opacity-10 text-danger'
                                    : ($avail <= 2 ? 'bg-warning bg-opacity-10 text-warning-emphasis' : 'bg-success bg-opacity-10 text-success');
                                $thumbUrl = null;
                                if (!empty($item->display_photo)) {
                                    $thumbUrl = \Illuminate\Support\Str::startsWith($item->display_photo, ['http://', 'https://', 'images/', 'storage/'])
                                        ? asset($item->display_photo)
                                        : asset('storage/' . ltrim($item->display_photo, '/'));
                                }
                            @endphp
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        @if ($thumbUrl)
                                            <img src="{{ $thumbUrl }}" alt="{{ $item->name }}" class="admin-item-thumb border">
                                        @else
                                            <span class="admin-item-thumb-placeholder text-muted border">
                                                <i class="bi bi-image"></i>
                                            </span>
                                        @endif
                                        <div>
                                            <div class="fw-semibold text-dark">{{ $item->name }}</div>
                                            @if (!$item->is_active)
                                                <span class="badge bg-secondary bg-opacity-10 text-secondary">Nonaktif</span>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                                <td><span class="badge bg-light text-dark border">{{ $item->category->name ?? '-' }}</span></td>
                                <td class="text-end text-nowrap fw-medium">Rp {{ number_format($item->price_per_day, 0, ',', '.') }}</td>
                                <td class="text-center text-nowrap">
                                    <span class="badge rounded-pill px-2 py-1 {{ $availBadge }}">
                                        {{ $avail }} / {{ $item->stock_total }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="text-center text-muted py-4">Belum ada data alat.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
