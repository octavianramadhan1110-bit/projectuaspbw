@extends('layouts.admin')

@section('title', 'Inventaris Alat - WB Adventure')
@section('page-title', 'Inventaris Alat Outdoor')

@section('content')
{{-- Bar Filter & Tambah Alat --}}
<div class="card-clean p-3 mb-4">
    <div class="row g-2 align-items-center">
        <div class="col-lg-8">
            <form action="{{ route('admin.equipment.index') }}" method="GET" class="row g-2">
                <div class="col-sm-5">
                    <input type="text" name="q" class="form-control form-control-sm" placeholder="Cari nama alat..." value="{{ request('q') }}">
                </div>
                <div class="col-sm-4">
                    <select name="category_id" class="form-select form-select-sm">
                        <option value="">Semua Kategori</option>
                        @foreach ($categories as $cat)
                            <option value="{{ $cat->id }}" {{ request('category_id') == $cat->id ? 'selected' : '' }}>
                                {{ $cat->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-sm-3 d-flex gap-1">
                    <button type="submit" class="btn btn-sm btn-dark w-100">Filter</button>
                    @if (request()->hasAny(['q', 'category_id']))
                        <a href="{{ route('admin.equipment.index') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
                    @endif
                </div>
            </form>
        </div>

        <div class="col-lg-4 text-lg-end border-start-lg">
            <button type="button" class="btn btn-sm btn-wb admin-btn-add"
                    data-bs-toggle="modal" data-bs-target="#addEquipmentModal">
                <i class="bi bi-plus-lg me-1"></i> Tambah Alat Baru
            </button>
        </div>
    </div>
</div>

<div class="crud-section-divider"><span>Katalog Inventaris (Read)</span></div>

{{-- Grid Katalog 4 Kolom --}}
<div class="row g-3">
    @forelse ($equipment as $item)
        @php
            $isSaleOnly = ($item->type ?? 'sewa') === 'jual';
            $photoUrl   = null;
            if ($item->photo) {
                $photoUrl = \Illuminate\Support\Str::startsWith($item->photo, ['http://', 'https://', 'images/', 'storage/'])
                    ? asset($item->photo)
                    : asset('storage/' . $item->photo);
            }
        @endphp
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card-clean admin-eq-card">
                {{-- Thumbnail & Badge Stok Real-time --}}
                <div class="position-relative bg-light equipment-thumb-wrap">
                    @if ($photoUrl)
                        <img src="{{ $photoUrl }}" alt="{{ $item->name }}" class="w-100 h-100 object-fit-cover">
                    @else
                        <div class="admin-eq-empty-thumb">
                            <i class="bi bi-image fs-1"></i>
                        </div>
                    @endif
                    <span class="badge admin-eq-badge-tl badge-stok-admin">
                        Siap: {{ $item->available_stock ?? $item->stock_total }} / {{ $item->stock_total }}
                        @if (($item->booked_stock ?? 0) > 0)
                            &bull; {{ $item->booked_stock }} {{ $isSaleOnly ? 'terjual' : 'disewa' }}
                        @endif
                    </span>
                    <span class="badge admin-eq-badge-tr {{ $item->is_active ? 'bg-success' : 'bg-secondary' }}">
                        {{ $item->is_active ? 'Aktif' : 'Nonaktif' }}
                    </span>
                </div>

                {{-- Informasi Kategori, Nama, Deskripsi & Harga --}}
                <div class="admin-eq-body">
                    <div class="d-flex align-items-center justify-content-between gap-1 mb-1">
                        <small class="fw-bold text-uppercase text-wb-green equipment-category">
                            {{ $item->category->name ?? 'Tanpa Kategori' }}
                        </small>
                        @if ($isSaleOnly)
                            <span class="badge admin-eq-type-badge">
                                Beli Putus
                            </span>
                        @endif
                    </div>
                    <h6 class="fw-bold text-dark mb-1">{{ $item->name }}</h6>
                    <p class="text-muted small mb-3 equipment-desc">
                        {{ \Illuminate\Support\Str::limit($item->description ?? 'Tidak ada deskripsi.', 75) }}
                    </p>

                    <div class="admin-eq-foot border-top pt-2 mt-2">
                        <div>
                            <span class="fw-bold text-dark">Rp{{ number_format($item->price_per_day, 0, ',', '.') }}</span>
                            <small class="text-muted">{{ $isSaleOnly ? '/unit' : '/24j' }}</small>
                        </div>

                        <div class="d-flex align-items-center gap-1">
                            <button type="button" class="btn btn-sm btn-outline-wb" data-bs-toggle="modal" data-bs-target="#editEquipmentModal{{ $item->id }}" title="Edit Alat">
                                <i class="bi bi-pencil"></i>
                            </button>
                            <span class="crud-action-sep">
                                <button type="button"
                                        class="btn btn-sm btn-outline-danger"
                                        data-bs-toggle="modal"
                                        data-bs-target="#adminConfirmDeleteModal"
                                        data-action="{{ route('admin.equipment.destroy', $item->id) }}"
                                        data-label="alat {{ $item->name }}"
                                        title="Hapus Alat">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @empty
        <div class="col-12">
            <div class="card-clean p-5 text-center text-muted">
                Belum ada data peralatan yang sesuai filter.
            </div>
        </div>
    @endforelse
</div>

{{-- Modal Edit Alat --}}
@foreach ($equipment as $item)
    <div class="modal fade" id="editEquipmentModal{{ $item->id }}" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form action="{{ route('admin.equipment.update', $item->id) }}" method="POST" enctype="multipart/form-data" class="modal-content border-0 shadow rounded-4">
                @csrf
                @method('PUT')
                <div class="modal-header">
                    <h6 class="modal-title fw-bold">Edit Data Alat / Item</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-2 mb-3">
                        <div class="col-7">
                            <label class="form-label small fw-semibold">Kategori</label>
                            <select name="category_id" class="form-select" required>
                                @foreach ($categories as $cat)
                                    <option value="{{ $cat->id }}" {{ $item->category_id == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-5">
                            <label class="form-label small fw-semibold">Tipe Transaksi</label>
                            <select name="type" class="form-select" required>
                                <option value="sewa" {{ ($item->type ?? 'sewa') === 'sewa' ? 'selected' : '' }}>Sewa Harian</option>
                                <option value="jual" {{ ($item->type ?? 'sewa') === 'jual' ? 'selected' : '' }}>Beli Putus</option>
                            </select>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Nama Alat / Item</label>
                        <input type="text" name="name" class="form-control" value="{{ $item->name }}" required>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Harga Sewa / Jual (Rp)</label>
                            <input type="number" name="price_per_day" class="form-control" value="{{ $item->price_per_day }}" min="0" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Total Stok Unit</label>
                            <input type="number" name="stock_total" class="form-control" value="{{ $item->stock_total }}" min="0" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Deskripsi Singkat</label>
                        <textarea name="description" class="form-control" rows="2">{{ $item->description }}</textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Ganti Foto (Opsional)</label>
                        <input type="file" name="photo" class="form-control" accept="image/*">
                    </div>
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" name="is_active" value="1" id="activeSwitch{{ $item->id }}" {{ $item->is_active ? 'checked' : '' }}>
                        <label class="form-check-label small" for="activeSwitch{{ $item->id }}">Tampilkan item di katalog (Aktif)</label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-sm btn-wb">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
@endforeach

{{-- Modal Tambah Alat Baru --}}
<div class="modal fade" id="addEquipmentModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form action="{{ route('admin.equipment.store') }}" method="POST" enctype="multipart/form-data" class="modal-content border-0 shadow">
            @csrf
            <div class="modal-header">
                <h6 class="modal-title fw-bold">Tambah Alat / Item Baru</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-2 mb-3">
                    <div class="col-7">
                        <label class="form-label small fw-semibold">Kategori</label>
                        <select name="category_id" class="form-select" required>
                            <option value="">-- Pilih Kategori --</option>
                            @foreach ($categories as $cat)
                                <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-5">
                        <label class="form-label small fw-semibold">Tipe Transaksi</label>
                        <select name="type" class="form-select" required>
                            <option value="sewa" selected>Sewa Harian</option>
                            <option value="jual">Beli Putus</option>
                        </select>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Nama Alat / Item</label>
                    <input type="text" name="name" class="form-control" placeholder="Contoh: Tenda Kapasitas 4 Orang" required>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Harga Sewa / Jual (Rp)</label>
                        <input type="number" name="price_per_day" class="form-control" placeholder="35000" min="0" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Total Stok Unit</label>
                        <input type="number" name="stock_total" class="form-control" placeholder="5" min="0" required>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Deskripsi Singkat</label>
                    <textarea name="description" class="form-control" rows="2" placeholder="Spesifikasi singkat alat atau produk..."></textarea>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Foto Item</label>
                    <input type="file" name="photo" class="form-control" accept="image/*">
                </div>
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" name="is_active" value="1" id="activeSwitchNew" checked>
                    <label class="form-check-label small" for="activeSwitchNew">Langsung aktif di katalog</label>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-sm btn-wb">Simpan Item</button>
            </div>
        </form>
    </div>
</div>
@endsection
