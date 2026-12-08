@extends('layouts.admin')

@section('title', 'Inventaris Alat - WB Adventure')
@section('page-title', 'Inventaris Alat')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h5 class="fw-bold text-dark mb-1">Daftar Perlengkapan & Alat Sewa</h5>
        <p class="text-muted small mb-0">Kelola stok unit, tarif sewa harian, dan status aktif katalog.</p>
    </div>
    <a href="{{ route('admin.equipment.create') }}" class="btn btn-sm btn-wb rounded-pill px-4 py-2 fw-semibold">
        + Tambah Alat Baru
    </a>
</div>

<div class="card border-0 shadow-sm rounded-4 bg-white mb-4">
    <div class="card-body p-3">
        <form action="{{ route('admin.equipment.index') }}" method="GET" class="row g-2 align-items-center">
            <div class="col-md-5">
                <input type="text" name="q" class="form-control form-control-sm" placeholder="Cari nama alat..." value="{{ request('q') }}">
            </div>
            <div class="col-md-4">
                <select name="category_id" class="form-select form-select-sm">
                    <option value="">Semua Kategori</option>
                    @foreach ($categories as $cat)
                        <option value="{{ $cat->id }}" {{ request('category_id') == $cat->id ? 'selected' : '' }}>
                            {{ $cat->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-sm btn-wb rounded-pill px-3 flex-grow-1">Filter</button>
                @if (request()->filled('q') || request()->filled('category_id'))
                    <a href="{{ route('admin.equipment.index') }}" class="btn btn-sm btn-outline-secondary rounded-pill px-3">Reset</a>
                @endif
            </div>
        </form>
    </div>
</div>

@if ($equipments->isEmpty())
    <div class="card border-0 shadow-sm rounded-4 bg-white p-5 text-center">
        <h6 class="fw-semibold text-dark mb-1">Data alat tidak ditemukan</h6>
        <p class="text-muted small mb-3">Tambahkan alat baru atau ubah filter pencarian.</p>
        <div>
            <a href="{{ route('admin.equipment.create') }}" class="btn btn-sm btn-wb rounded-pill px-4">+ Tambah Alat</a>
        </div>
    </div>
@else
    <div class="row row-cols-1 row-cols-sm-2 row-cols-lg-3 row-cols-xl-4 g-3">
        @foreach ($equipments as $item)
            <div class="col">
                <div class="card h-100 border-0 shadow-sm rounded-4 overflow-hidden bg-white">
                    <img src="{{ asset($item->photo ?: 'images/category/tenda.jpg') }}"
                         alt="{{ $item->name }}"
                         class="alat-thumb">
                    <div class="card-body p-3 d-flex flex-column justify-content-between">
                        <div>
                            <div class="d-flex justify-content-between align-items-center gap-1 mb-1">
                                <span class="text-muted" style="font-size: 0.72rem;">
                                    {{ $item->category->name ?? 'Umum' }}
                                </span>
                                <span class="badge {{ $item->is_active ? 'bg-success bg-opacity-10 text-success' : 'bg-secondary bg-opacity-10 text-secondary' }}"
                                      style="font-size: 0.65rem;">
                                    {{ $item->is_active ? 'AKTIF' : 'NONAKTIF' }}
                                </span>
                            </div>
                            <h6 class="fw-bold text-dark small mb-1">{{ $item->name }}</h6>
                            @if ($item->description)
                                <p class="text-muted mb-2" style="font-size: 0.75rem; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;">
                                    {{ $item->description }}
                                </p>
                            @endif
                        </div>

                        <div>
                            <div class="pt-2 border-top d-flex justify-content-between align-items-center small mb-3">
                                <span class="fw-bold text-wb">
                                    Rp {{ number_format($item->price_per_day, 0, ',', '.') }}
                                    <span class="fw-normal text-muted" style="font-size: 0.7rem;">/hari</span>
                                </span>
                                <span class="text-muted" style="font-size: 0.75rem;">
                                    Stok: <strong class="text-dark">{{ $item->stock_total }}</strong>
                                </span>
                            </div>

                            <div class="d-flex gap-2">
                                <a href="{{ route('admin.equipment.edit', $item->id) }}"
                                   class="btn btn-sm btn-outline-secondary rounded-pill flex-grow-1">
                                    Edit
                                </a>
                                <form action="{{ route('admin.equipment.destroy', $item->id) }}" method="POST"
                                      onsubmit="return confirm('Hapus alat {{ $item->name }}?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill px-3">
                                        Hapus
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
@endif
@endsection