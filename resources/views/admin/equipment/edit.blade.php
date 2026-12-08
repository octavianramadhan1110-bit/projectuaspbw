@extends('layouts.admin')

@section('title', 'Edit Alat - WB Adventure')
@section('page-title', 'Edit Inventaris Alat')

@section('content')
<div class="mb-3">
    <a href="{{ route('admin.equipment.index') }}" class="text-decoration-none text-muted small">
        ← Kembali ke Inventaris Alat
    </a>
</div>

@if ($errors->any())
    <div class="alert alert-danger border-0 shadow-sm rounded-3 small mb-4">
        <ul class="mb-0 ps-3">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="card border-0 shadow-sm rounded-4 bg-white" style="max-width: 760px;">
    <div class="card-header bg-white border-bottom py-3 px-4">
        <h6 class="fw-bold mb-0 text-dark">Edit Data: {{ $equipment->name }}</h6>
    </div>
    <div class="card-body p-4">
        <form action="{{ route('admin.equipment.update', $equipment->id) }}" method="POST" enctype="multipart/form-data">
            @csrf
            @method('PUT')

            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label small fw-semibold text-dark">Nama Alat</label>
                    <input type="text" name="name" class="form-control" value="{{ old('name', $equipment->name) }}" required>
                </div>

                <div class="col-md-6">
                    <label class="form-label small fw-semibold text-dark">Kategori</label>
                    <select name="category_id" class="form-select" required>
                        @foreach ($categories as $cat)
                            <option value="{{ $cat->id }}" {{ old('category_id', $equipment->category_id) == $cat->id ? 'selected' : '' }}>
                                {{ $cat->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-6">
                    <label class="form-label small fw-semibold text-dark">Tarif Sewa per Hari (Rp)</label>
                    <input type="number" name="price_per_day" class="form-control" value="{{ old('price_per_day', $equipment->price_per_day) }}" min="0" required>
                </div>

                <div class="col-md-6">
                    <label class="form-label small fw-semibold text-dark">Total Stok Unit</label>
                    <input type="number" name="stock_total" class="form-control" value="{{ old('stock_total', $equipment->stock_total) }}" min="0" required>
                </div>

                <div class="col-12">
                    <label class="form-label small fw-semibold text-dark">Ganti Foto (Kosongkan jika tidak diubah)</label>
                    <div class="d-flex align-items-center gap-3 mb-2">
                        <img src="{{ asset($equipment->photo ?: 'images/category/tenda.jpg') }}"
                             alt="{{ $equipment->name }}"
                             class="rounded-3 border object-fit-cover"
                             style="width: 64px; height: 64px;">
                        <input type="file" name="photo" class="form-control" accept="image/*">
                    </div>
                </div>

                <div class="col-12">
                    <label class="form-label small fw-semibold text-dark">Deskripsi / Spesifikasi</label>
                    <textarea name="description" rows="3" class="form-control">{{ old('description', $equipment->description) }}</textarea>
                </div>

                <div class="col-12">
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" id="is_active" name="is_active" value="1" {{ old('is_active', $equipment->is_active) ? 'checked' : '' }}>
                        <label class="form-check-label small fw-semibold text-dark" for="is_active">
                            Tampilkan alat di katalog (Aktif)
                        </label>
                    </div>
                </div>

                <div class="col-12 pt-2 d-flex gap-2">
                    <button type="submit" class="btn btn-wb rounded-pill px-4 py-2 btn-sm fw-semibold">
                        Perbarui Alat
                    </button>
                    <a href="{{ route('admin.equipment.index') }}" class="btn btn-light rounded-pill px-4 py-2 btn-sm">
                        Batal
                    </a>
                </div>
            </div>
        </form>
    </div>
</div>
@endsection