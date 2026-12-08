@extends('layouts.admin')

@section('title', 'Pengaturan Sistem - WB Adventure')
@section('page-title', 'Pengaturan Operasional & Pembayaran')

@section('content')
<form action="{{ route('admin.settings.update') }}" method="POST">
    @csrf
    @method('PUT')

    <div class="row g-4">
        {{-- Identitas & Kontak Basecamp --}}
        <div class="col-lg-6">
            <div class="card-clean p-4 h-100">
                <h6 class="fw-bold mb-1">Identitas & Kontak Basecamp</h6>
                <p class="text-muted small mb-3">Informasi dasar toko dan kontak konfirmasi pelanggan.</p>

                <div class="mb-3">
                    <label class="form-label small fw-semibold">Nama Usaha</label>
                    <input type="text" name="nama_toko" class="form-control" value="{{ old('nama_toko', $settings['nama_toko']) }}" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Nomor WhatsApp Admin (Awali 62)</label>
                    <input type="text" name="no_wa" class="form-control" value="{{ old('no_wa', $settings['no_wa']) }}" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Jam Operasional</label>
                    <input type="text" name="jam_operasional" class="form-control" value="{{ old('jam_operasional', $settings['jam_operasional']) }}" required>
                </div>
                <div>
                    <label class="form-label small fw-semibold">Alamat Basecamp</label>
                    <textarea name="alamat_basecamp" class="form-control" rows="2" required>{{ old('alamat_basecamp', $settings['alamat_basecamp']) }}</textarea>
                </div>
            </div>
        </div>

        {{-- Rekening & Aturan Sewa --}}
        <div class="col-lg-6">
            <div class="card-clean p-4 h-100">
                <h6 class="fw-bold mb-1">Rekening Transfer & Aturan Denda</h6>
                <p class="text-muted small mb-3">Dipakai sebagai tujuan pembayaran dan acuan tarif denda kasir.</p>

                <div class="row g-2 mb-3">
                    <div class="col-md-5">
                        <label class="form-label small fw-semibold">Nama Bank / E-Wallet</label>
                        <input type="text" name="bank_nama" class="form-control" value="{{ old('bank_nama', $settings['bank_nama']) }}" required>
                    </div>
                    <div class="col-md-7">
                        <label class="form-label small fw-semibold">Nomor Rekening</label>
                        <input type="text" name="bank_rekening" class="form-control" value="{{ old('bank_rekening', $settings['bank_rekening']) }}" required>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Atas Nama Rekening</label>
                    <input type="text" name="bank_atas_nama" class="form-control" value="{{ old('bank_atas_nama', $settings['bank_atas_nama']) }}" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Tarif Denda Keterlambatan / Hari (Rp)</label>
                    <input type="number" name="denda_telat_per_hari" class="form-control" value="{{ old('denda_telat_per_hari', $settings['denda_telat_per_hari']) }}" min="0" required>
                </div>
                <div>
                    <label class="form-label small fw-semibold">Syarat Jaminan Ambil Alat</label>
                    <input type="text" name="syarat_jaminan" class="form-control" value="{{ old('syarat_jaminan', $settings['syarat_jaminan']) }}" required>
                </div>
            </div>
        </div>
    </div>

    <div class="mt-4 d-flex justify-content-end">
        <button type="submit" class="btn text-white px-4 py-2 fw-semibold" style="background-color: #1B4332;">
            <i class="bi bi-save me-1"></i> Simpan Semua Pengaturan
        </button>
    </div>
</form>
@endsection