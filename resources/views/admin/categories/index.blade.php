@extends('layouts.admin')

@section('title', 'Kategori Alat - WB Adventure')
@section('page-title', 'Kategori Perlengkapan')

@section('content')
<div class="card-clean p-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h6 class="fw-bold mb-0">Daftar Kategori</h6>
            <small class="text-muted">Kelompokkan peralatan camping untuk mempermudah filter pelanggan.</small>
        </div>
        <button type="button" class="btn btn-sm text-white px-3 py-2 fw-semibold" style="background-color: #1B4332;"
                data-bs-toggle="modal" data-bs-target="#addCategoryModal">
            <i class="bi bi-plus-lg me-1"></i> Tambah Kategori
        </button>
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle small mb-0">
            <thead class="table-light">
                <tr>
                    <th style="width: 60px;">#</th>
                    <th>Nama Kategori</th>
                    <th>Slug</th>
                    <th class="text-center">Jumlah Jenis Alat</th>
                    <th class="text-center">Total Unit</th>
                    <th class="text-end" style="width: 150px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($categories as $index => $cat)
                    <tr>
                        <td>{{ $index + 1 }}</td>
                        <td class="fw-semibold text-dark">{{ $cat->name }}</td>
                        <td><code class="text-muted">{{ $cat->slug }}</code></td>
                        <td class="text-center">{{ $cat->equipment_count }}</td>
                        <td class="text-center fw-bold">{{ $cat->equipment_sum_stock_total ?? 0 }}</td>
                        <td class="text-end">
                            <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editCategoryModal{{ $cat->id }}">
                                <i class="bi bi-pencil"></i>
                            </button>
                            <form action="{{ route('admin.categories.destroy', $cat->id) }}" method="POST" class="d-inline"
                                  onsubmit="return confirm('Hapus kategori {{ $cat->name }}?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </form>
                        </td>
                    </tr>

                    {{-- Modal Edit Kategori --}}
                    <div class="modal fade" id="editCategoryModal{{ $cat->id }}" tabindex="-1" aria-hidden="true">
                        <div class="modal-dialog modal-dialog-centered">
                            <form action="{{ route('admin.categories.update', $cat->id) }}" method="POST" class="modal-content border-0 shadow">
                                @csrf
                                @method('PUT')
                                <div class="modal-header">
                                    <h6 class="modal-title fw-bold">Edit Kategori</h6>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                </div>
                                <div class="modal-body">
                                    <label class="form-label small fw-semibold">Nama Kategori</label>
                                    <input type="text" name="name" class="form-control" value="{{ $cat->name }}" required>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
                                    <button type="submit" class="btn btn-sm text-white" style="background-color: #1B4332;">Simpan Perubahan</button>
                                </div>
                            </form>
                        </div>
                    </div>
                @empty
                    <tr>
                        <td colspan="6" class="text-center text-muted py-4">Belum ada kategori perlengkapan.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

{{-- Modal Tambah Kategori --}}
<div class="modal fade" id="addCategoryModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form action="{{ route('admin.categories.store') }}" method="POST" class="modal-content border-0 shadow">
            @csrf
            <div class="modal-header">
                <h6 class="modal-title fw-bold">Tambah Kategori Baru</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <label class="form-label small fw-semibold">Nama Kategori</label>
                <input type="text" name="name" class="form-control" placeholder="Contoh: Tenda, Carrier, Alat Masak" required>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-sm text-white" style="background-color: #1B4332;">Simpan</button>
            </div>
        </form>
    </div>
</div>
@endsection