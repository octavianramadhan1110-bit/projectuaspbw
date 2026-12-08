@extends('layouts.admin')

@section('title', 'Dashboard Admin - WB Adventure')
@section('page-title', 'Ringkasan Sistem & Inventaris')

@section('content')
{{-- 4 Kartu Statistik Utama --}}
<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3">
        <div class="card-clean p-3 h-100">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <span class="text-muted small fw-semibold">Jenis Alat</span>
                <span class="badge rounded-3 p-2" style="background-color: #E8F5E9; color: #1B4332;"><i class="bi bi-backpack2 fs-6"></i></span>
            </div>
            <h3 class="fw-bold mb-0">{{ $totalAlat }}</h3>
            <small class="text-muted">Item terdaftar di katalog</small>
        </div>
    </div>

    <div class="col-6 col-xl-3">
        <div class="card-clean p-3 h-100">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <span class="text-muted small fw-semibold">Total Unit Stok</span>
                <span class="badge rounded-3 p-2" style="background-color: #FFF3E0; color: #F26522;"><i class="bi bi-boxes fs-6"></i></span>
            </div>
            <h3 class="fw-bold mb-0">{{ $totalStok }}</h3>
            <small class="text-muted">Seluruh unit fisik gudang</small>
        </div>
    </div>

    <div class="col-6 col-xl-3">
        <div class="card-clean p-3 h-100">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <span class="text-muted small fw-semibold">Kategori Perlengkapan</span>
                <span class="badge rounded-3 p-2 bg-primary bg-opacity-10 text-primary"><i class="bi bi-tags fs-6"></i></span>
            </div>
            <h3 class="fw-bold mb-0">{{ $totalKategori }}</h3>
            <small class="text-muted">Kelompok alat aktif</small>
        </div>
    </div>

    <div class="col-6 col-xl-3">
        <div class="card-clean p-3 h-100">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <span class="text-muted small fw-semibold">Pengguna Terdaftar</span>
                <span class="badge rounded-3 p-2 bg-info bg-opacity-10 text-info"><i class="bi bi-people fs-6"></i></span>
            </div>
            <h3 class="fw-bold mb-0">{{ $totalUser }}</h3>
            <small class="text-muted">{{ $totalBooking }} total riwayat booking</small>
        </div>
    </div>
</div>

<div class="row g-4">
    {{-- Tabel Rekap Stok per Kategori --}}
    <div class="col-lg-6">
        <div class="card-clean p-4 h-100">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h6 class="fw-bold mb-0">Rekap Stok per Kategori</h6>
                <a href="{{ route('admin.categories.index') }}" class="btn btn-sm btn-outline-secondary">Kelola Kategori</a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle small mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Kategori</th>
                            <th class="text-center">Jumlah Jenis</th>
                            <th class="text-end">Total Unit</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($rekapKategori as $kat)
                            <tr>
                                <td class="fw-semibold">{{ $kat->name }}</td>
                                <td class="text-center">{{ $kat->equipment_count }} alat</td>
                                <td class="text-end fw-bold">{{ $kat->equipment_sum_stock_total ?? 0 }} unit</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="text-center text-muted py-3">Belum ada data kategori.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- Tabel Alat Terbaru --}}
    <div class="col-lg-6">
        <div class="card-clean p-4 h-100">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h6 class="fw-bold mb-0">Alat Terbaru Ditambahkan</h6>
                <a href="{{ route('admin.equipment.index') }}" class="btn btn-sm text-white" style="background-color: #1B4332;">Lihat Semua</a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle small mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Nama Alat</th>
                            <th>Kategori</th>
                            <th class="text-end">Tarif/Hari</th>
                            <th class="text-center">Stok</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($alatTerbaru as $item)
                            <tr>
                                <td class="fw-semibold">{{ $item->name }}</td>
                                <td><span class="badge bg-light text-dark border">{{ $item->category->name ?? '-' }}</span></td>
                                <td class="text-end">Rp {{ number_format($item->price_per_day, 0, ',', '.') }}</td>
                                <td class="text-center fw-bold">{{ $item->stock_total }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="text-center text-muted py-3">Belum ada data alat.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection