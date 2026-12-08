@extends('layouts.admin')

@section('title', 'Data Kategori - WB Adventure')
@section('page-title', 'Data Kategori Alat')

@section('content')
@if (session('error'))
    <div class="alert alert-danger border-0 shadow-sm rounded-3 small mb-4">
        {{ session('error') }}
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

<div class="row g-4 align-items-start">
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm rounded-4 bg-white">
            <div class="card-header bg-white border-bottom py-3 px-4">
                <h6 class="fw-bold mb-0 text-dark">Tambah Kategori</h6>
            </div>
            <div class="card-body p-4">
                <form action="{{ route('admin.category.store') }}" method="POST">
                    @csrf
                    <div class="mb-4">
                        <label class="form-label small fw-semibold text-dark">Nama Kategori</label>
                        <input type="text" name="name" class="form-control" placeholder="Contoh: Tenda & Shelter" required>
                        <div class="form-text small">Slug URL akan dibuat otomatis dari nama kategori.</div>
                    </div>
                    <button type="submit" class="btn btn-wb w-100 rounded-pill fw-semibold btn-sm py-2">
                        Simpan Kategori
                    </button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card border-0 shadow-sm rounded-4 bg-white">
            <div class="card-header bg-white border-bottom py-3 px-4">
                <h6 class="fw-bold mb-0 text-dark">Daftar Kategori ({{ $categories->count() }})</h6>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table align-middle mb-0 small">
                        <thead class="table-light text-muted">
                            <tr>
                                <th class="ps-4" style="width: 50px;">No</th>
                                <th>Nama Kategori</th>
                                <th>Slug</th>
                                <th>Jenis Alat</th>
                                <th>Total Stok</th>
                                <th class="text-end pe-4">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($categories as $index => $cat)
                                <tr>
                                    <td class="ps-4 text-muted">{{ $index + 1 }}</td>
                                    <td class="fw-semibold text-dark">{{ $cat->name }}</td>
                                    <td class="text-muted"><code>{{ $cat->slug }}</code></td>
                                    <td>{{ $cat->equipment_count }} jenis</td>
                                    <td>
                                        <span class="badge bg-success bg-opacity-10 text-success">
                                            {{ $cat->equipment_sum_stock_total ?? 0 }} unit
                                        </span>
                                    </td>
                                    <td class="text-end pe-4 text-nowrap">
                                        <button type="button"
                                                class="btn btn-sm btn-outline-secondary rounded-pill px-3"
                                                data-bs-toggle="modal"
                                                data-bs-target="#editCategory{{ $cat->id }}">
                                            Edit
                                        </button>

                                        <form action="{{ route('admin.category.destroy', $cat->id) }}" method="POST" class="d-inline"
                                              onsubmit="return confirm('Hapus kategori {{ $cat->name }}?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill px-3">
                                                Hapus
                                            </button>
                                        </form>
                                    </td>
                                </tr>

                                <div class="modal fade" id="editCategory{{ $cat->id }}" tabindex="-1" aria-hidden="true">
                                    <div class="modal-dialog modal-dialog-centered">
                                        <div class="modal-content border-0 rounded-4 shadow">
                                            <form action="{{ route('admin.category.update', $cat->id) }}" method="POST">
                                                @csrf
                                                @method('PUT')
                                                <div class="modal-header border-bottom">
                                                    <h6 class="modal-title fw-bold">Edit Kategori</h6>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                </div>
                                                <div class="modal-body">
                                                    <label class="form-label small fw-semibold">Nama Kategori</label>
                                                    <input type="text" name="name" class="form-control" value="{{ $cat->name }}" required>
                                                </div>
                                                <div class="modal-footer border-top">
                                                    <button type="button" class="btn btn-sm btn-light rounded-pill px-3" data-bs-dismiss="modal">Batal</button>
                                                    <button type="submit" class="btn btn-sm btn-wb rounded-pill px-4">Simpan</button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            @empty
                                <tr>
                                    <td colspan="6" class="text-center py-4 text-muted">Belum ada data kategori.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection