@extends('layouts.admin')

@section('title', 'Tambah Alat - WB Adventure')
@section('page-title', 'Tambah Inventaris Alat')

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
        <h6 class="fw-bold mb-0 text-dark">Form Tambah Alat Baru</h6>
    </div>
    <div class="card-body p-4">
        <form action="{{ route('admin.equipment.store') }}" method="POST" enctype="multipart/form-data">
            @csrf

            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label small fw-semibold text-dark">Nama Alat</label>
                    <input type="text" name="name" class="form-control" value="{{ old('name') }}" placeholder="Contoh: Tenda Kapasitas 4 Orang" required>
                </div>

                <div class="col-md-6">
                    <label class="form-label small fw-semibold text-dark">Kategori</label>
                    <select name="category_id" class="form-select" required>
                        <option value="">-- Pilih Kategori --</option>
                        @foreach ($categories as $cat)
                            <option value="{{ $cat->id }}" {{ old('category_id') == $cat->id ? 'selected' : '' }}>
                                {{ $cat->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-6">
                    <label class="form-label small fw-semibold text-dark">Tarif Sewa per Hari (Rp)</label>
                    <input type="number" name="price_per_day" class="form-control" value="{{ old('price_per_day') }}" min="0" placeholder="25000" required>
                </div>

                <div class="col-md-6">
                    <label class="form-label small fw-semibold text-dark">Total Stok Unit</label>
                    <input type="number" name="stock_total" class="form-control" value="{{ old('stock_total', 1) }}" min="0" required>
                </div>

                <div class="col-12">
                    <label class="form-label small fw-semibold text-dark">Foto Alat (Opsional)</label>
                    <input type="file" name="photo" class="form-control" accept="image/*">
                    <div class="form-text small">Format JPG, PNG, atau WEBP maksimal 2 MB.</div>
                </div>

                <div class="col-12">
                    <label class="form-label small fw-semibold text-dark">Deskripsi / Spesifikasi</label>
                    <textarea name="description" rows="3" class="form-control" placeholder="Spesifikasi singkat ukuran, bahan, atau kelengkapan...">{{ old('description') }}</textarea>
                </div>

                <div class="col-12">
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" id="is_active" name="is_active" value="1" {{ old('is_active', true) ? 'checked' : '' }}>
                        <label class="form-check-label small fw-semibold text-dark" for="is_active">
                            Tampilkan alat di katalog (Aktif)
                        </label>
                    </div>
                </div>

                <div class="col-12 pt-2 d-flex gap-2">
                    <button type="submit" class="btn btn-wb rounded-pill px-4 py-2 btn-sm fw-semibold">
                        Simpan Alat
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