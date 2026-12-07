@extends('layouts.public')

@section('title', 'Dashboard Pelanggan - WB Adventure')

@section('content')
<section class="py-5" style="background-color: #f4f6f8; min-height: calc(100vh - 80px);">
    <div class="container">

        {{-- Header Banner --}}
        <div class="card border-0 shadow-sm rounded-4 mb-4 text-white overflow-hidden" style="background-color: #1B4332;">
            <div class="card-body p-4 p-lg-5 d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
                <div>
                    <span class="badge bg-white bg-opacity-25 text-white fw-semibold px-3 py-2 rounded-pill mb-2">
                        AKUN PELANGGAN
                    </span>
                    <h3 class="font-display text-uppercase text-white mb-1">Halo, {{ $user->name }}!</h3>
                    <p class="text-white-50 small mb-0">
                        Pantau status penyewaan alat camping dan kelola data akun kamu di sini.
                    </p>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <a href="{{ route('customer.booking') }}" class="btn btn-light fw-semibold px-4 rounded-3" style="color: #1B4332;">
                        <i class="bi bi-bag-plus me-1"></i> Booking Alat
                    </a>
                    <a href="{{ route('home') }}#katalog" class="btn btn-outline-light fw-semibold px-3 rounded-3">
                        <i class="bi bi-compass me-1"></i> Katalog
                    </a>
                    <form action="{{ route('logout') }}" method="POST">
                        @csrf
                        <button type="submit" class="btn btn-outline-light fw-semibold px-3 rounded-3">
                            <i class="bi bi-box-arrow-right me-1"></i> Keluar
                        </button>
                    </form>
                </div>
            </div>
        </div>

        {{-- Alert Sukses / Error --}}
        @if (session('success'))
            <div class="alert alert-success border-0 shadow-sm rounded-3 small mb-4">
                <i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}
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

        {{-- Kartu Ringkasan Status --}}
        <div class="row g-3 mb-4">
            <div class="col-md-4">
                <div class="card border-0 shadow-sm rounded-4 h-100">
                    <div class="card-body p-4 d-flex align-items-center gap-3">
                        <div class="rounded-3 d-flex align-items-center justify-content-center" style="width: 52px; height: 52px; background-color: rgba(27, 67, 50, 0.1); color: #1B4332;">
                            <i class="bi bi-clock-history fs-4"></i>
                        </div>
                        <div>
                            <div class="text-muted small">Menunggu Konfirmasi</div>
                            <h4 class="fw-bold mb-0">{{ $stats['booking'] }}</h4>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card border-0 shadow-sm rounded-4 h-100">
                    <div class="card-body p-4 d-flex align-items-center gap-3">
                        <div class="rounded-3 d-flex align-items-center justify-content-center bg-warning bg-opacity-10 text-warning" style="width: 52px; height: 52px;">
                            <i class="bi bi-backpack2 fs-4"></i>
                        </div>
                        <div>
                            <div class="text-muted small">Sedang Dipinjam</div>
                            <h4 class="fw-bold mb-0">{{ $stats['dipinjam'] }}</h4>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card border-0 shadow-sm rounded-4 h-100">
                    <div class="card-body p-4 d-flex align-items-center gap-3">
                        <div class="rounded-3 d-flex align-items-center justify-content-center bg-success bg-opacity-10 text-success" style="width: 52px; height: 52px;">
                            <i class="bi bi-check2-circle fs-4"></i>
                        </div>
                        <div>
                            <div class="text-muted small">Sewa Selesai</div>
                            <h4 class="fw-bold mb-0">{{ $stats['selesai'] }}</h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Konten Utama: Riwayat Sewa (Kiri) & Edit Profil (Kanan) --}}
        <div class="row g-4">
            {{-- Riwayat Sewa --}}
            <div class="col-lg-8">
                <div class="card border-0 shadow-sm rounded-4 h-100">
                    <div class="card-header bg-white border-bottom py-3 px-4">
                        <h6 class="fw-bold mb-0">
                            <i class="bi bi-receipt me-2" style="color: #1B4332;"></i>Riwayat Penyewaan Saya
                        </h6>
                    </div>
                    <div class="card-body p-4">
                        @if ($riwayatSewa->isEmpty())
                            <div class="text-center py-5">
                                <i class="bi bi-bag-x fs-1 text-muted opacity-50"></i>
                                <h6 class="fw-semibold mt-3 mb-1">Belum ada riwayat penyewaan</h6>
                                <p class="text-muted small mb-3">
                                    Pesanan tenda, carrier, atau alat camping yang kamu booking akan muncul di sini.
                                </p>
                                <a href="{{ route('customer.booking') }}" class="btn btn-auth btn-sm px-4">
                                    Mulai Booking Alat
                                </a>
                            </div>
                        @else
                            <div class="table-responsive">
                                <table class="table align-middle mb-0">
                                    <thead class="table-light small text-muted">
                                        <tr>
                                            <th>Kode</th>
                                            <th>Tanggal Sewa</th>
                                            <th>Total</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody class="small">
                                        @foreach ($riwayatSewa as $item)
                                            <tr>
                                                <td class="fw-semibold">{{ $item->kode_transaksi }}</td>
                                                <td>{{ $item->tanggal_sewa }} s/d {{ $item->tanggal_kembali }}</td>
                                                <td>Rp {{ number_format($item->total_harga, 0, ',', '.') }}</td>
                                                <td><span class="badge bg-secondary">{{ strtoupper($item->status) }}</span></td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            {{-- Form Edit Profil --}}
            <div class="col-lg-4">
                <div class="card border-0 shadow-sm rounded-4">
                    <div class="card-header bg-white border-bottom py-3 px-4">
                        <h6 class="fw-bold mb-0">
                            <i class="bi bi-person-gear me-2" style="color: #1B4332;"></i>Pengaturan Profil
                        </h6>
                    </div>
                    <div class="card-body p-4">
                        <form action="{{ route('customer.profile.update') }}" method="POST" class="auth-input">
                            @csrf
                            @method('PUT')

                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Email</label>
                                <input type="email" class="form-control bg-light border rounded-3" value="{{ $user->email }}" disabled>
                            </div>

                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Nama Lengkap</label>
                                <div class="input-group">
                                    <span class="input-group-text text-muted ps-3"><i class="bi bi-person"></i></span>
                                    <input type="text" name="name" value="{{ old('name', $user->name) }}" class="form-control ps-1" required>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label small fw-semibold">No. WhatsApp / HP</label>
                                <div class="input-group">
                                    <span class="input-group-text text-muted ps-3"><i class="bi bi-whatsapp"></i></span>
                                    <input type="text" name="no_hp" value="{{ old('no_hp', $user->no_hp) }}" class="form-control ps-1" required>
                                </div>
                            </div>

                            <hr class="my-3 text-muted">
                            <p class="small text-muted mb-2">Ganti Password (kosongkan jika tidak diubah)</p>

                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Password Baru</label>
                                <div class="input-group">
                                    <span class="input-group-text text-muted ps-3"><i class="bi bi-lock"></i></span>
                                    <input type="password" name="password" class="form-control ps-1" placeholder="Min. 6 karakter">
                                </div>
                            </div>

                            <div class="mb-4">
                                <label class="form-label small fw-semibold">Konfirmasi Password</label>
                                <div class="input-group">
                                    <span class="input-group-text text-muted ps-3"><i class="bi bi-lock-fill"></i></span>
                                    <input type="password" name="password_confirmation" class="form-control ps-1" placeholder="Ulangi password baru">
                                </div>
                            </div>

                            <button type="submit" class="btn btn-auth w-100 fw-semibold">Simpan Perubahan</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>

    </div>
</section>
@endsection