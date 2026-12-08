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

        <div class="col-lg-4 text-lg-end">
            <button type="button" class="btn btn-sm text-white px-3 py-2 fw-semibold" style="background-color: #1B4332;"
                    data-bs-toggle="modal" data-bs-target="#addEquipmentModal">
                <i class="bi bi-plus-lg me-1"></i> Tambah Alat Baru
            </button>
        </div>
    </div>
</div>

{{-- Grid Katalog 4 Kolom --}}
<div class="row g-3">
    @forelse ($equipment as $item)
        @php
            $photoUrl = null;
            if ($item->photo) {
                $photoUrl = \Illuminate\Support\Str::startsWith($item->photo, ['http://', 'https://', 'images/', 'storage/'])
                    ? asset($item->photo)
                    : asset('storage/' . $item->photo);
            }
        @endphp
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card-clean h-100 d-flex flex-column overflow-hidden">
                <div class="position-relative bg-light" style="height: 165px;">
                    @if ($photoUrl)
                        <img src="{{ $photoUrl }}" alt="{{ $item->name }}" class="w-100 h-100 object-fit-cover">
                    @else
                        <div class="w-100 h-100 d-flex align-items-center justify-content-center text-muted">
                            <i class="bi bi-image fs-1"></i>
                        </div>
                    @endif
                    <span class="badge position-absolute top-0 start-0 m-2" style="background-color: rgba(21,41,27,0.88);">
                        Stok: {{ $item->stock_total }}
                    </span>
                    <span class="badge position-absolute top-0 end-0 m-2 {{ $item->is_active ? 'bg-success' : 'bg-secondary' }}">
                        {{ $item->is_active ? 'Aktif' : 'Nonaktif' }}
                    </span>
                </div>

                <div class="p-3 d-flex flex-column flex-grow-1">
                    <small class="fw-bold text-uppercase" style="font-size: 0.7rem; color: #1B4332;">
                        {{ $item->category->name ?? 'Tanpa Kategori' }}
                    </small>
                    <h6 class="fw-bold text-dark mb-1">{{ $item->name }}</h6>
                    <p class="text-muted small mb-3" style="font-size: 0.78rem;">
                        {{ \Illuminate\Support\Str::limit($item->description ?? 'Tidak ada deskripsi.', 75) }}
                    </p>

                    <div class="mt-auto pt-2 border-top d-flex justify-content-between align-items-center">
                        <div>
                            <span class="fw-bold" style="color: #F26522;">Rp {{ number_format($item->price_per_day, 0, ',', '.') }}</span>
                            <small class="text-muted">/24j</small>
                        </div>

                        <div class="d-flex gap-1">
                            <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editEquipmentModal{{ $item->id }}">
                                <i class="bi bi-pencil"></i>
                            </button>
                            <form action="{{ route('admin.equipment.destroy', $item->id) }}" method="POST"
                                  onsubmit="return confirm('Hapus alat {{ $item->name }}?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Modal Edit Alat --}}
        <div class="modal fade" id="editEquipmentModal{{ $item->id }}" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <form action="{{ route('admin.equipment.update', $item->id) }}" method="POST" enctype="multipart/form-data" class="modal-content border-0 shadow">
                    @csrf
                    @method('PUT')
                    <div class="modal-header">
                        <h6 class="modal-title fw-bold">Edit Data Alat</h6>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Kategori</label>
                            <select name="category_id" class="form-select" required>
                                @foreach ($categories as $cat)
                                    <option value="{{ $cat->id }}" {{ $item->category_id == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Nama Alat</label>
                            <input type="text" name="name" class="form-control" value="{{ $item->name }}" required>
                        </div>
                        <div class="row g-2 mb-3">
                            <div class="col-6">
                                <label class="form-label small fw-semibold">Harga Sewa / 24 Jam (Rp)</label>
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
                            <label class="form-check-label small" for="activeSwitch{{ $item->id }}">Tampilkan alat di katalog (Aktif)</label>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-sm text-white" style="background-color: #1B4332;">Simpan Perubahan</button>
                    </div>
                </form>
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

{{-- Modal Tambah Alat Baru --}}
<div class="modal fade" id="addEquipmentModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form action="{{ route('admin.equipment.store') }}" method="POST" enctype="multipart/form-data" class="modal-content border-0 shadow">
            @csrf
            <div class="modal-header">
                <h6 class="modal-title fw-bold">Tambah Alat Baru</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Kategori</label>
                    <select name="category_id" class="form-select" required>
                        <option value="">-- Pilih Kategori --</option>
                        @foreach ($categories as $cat)
                            <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Nama Alat</label>
                    <input type="text" name="name" class="form-control" placeholder="Contoh: Tenda Kapasitas 4 Orang" required>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Harga Sewa / 24 Jam (Rp)</label>
                        <input type="number" name="price_per_day" class="form-control" placeholder="35000" min="0" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Total Stok Unit</label>
                        <input type="number" name="stock_total" class="form-control" placeholder="5" min="0" required>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Deskripsi Singkat</label>
                    <textarea name="description" class="form-control" rows="2" placeholder="Spesifikasi singkat alat..."></textarea>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Foto Alat</label>
                    <input type="file" name="photo" class="form-control" accept="image/*">
                </div>
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" name="is_active" value="1" id="activeSwitchNew" checked>
                    <label class="form-check-label small" for="activeSwitchNew">Langsung aktif di katalog</label>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-sm text-white" style="background-color: #1B4332;">Simpan Alat</button>
            </div>
        </form>
    </div>
</div>
@endsection