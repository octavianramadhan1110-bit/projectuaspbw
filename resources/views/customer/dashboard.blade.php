@extends('layouts.public')

@section('title', 'Pesanan Saya - WB Adventure')

@section('content')
@php
    $totalItemKeranjang = collect(session('keranjang', []))->sum('qty');
@endphp

<section class="py-5" style="background-color: #f8f9fa; min-height: calc(100vh - 80px);">
    <div class="container">

        @if (session('success'))
            <div class="alert alert-success border-0 shadow-sm rounded-3 small mb-4">
                {{ session('success') }}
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
            {{-- SIDEBAR KIRI --}}
            <div class="col-lg-3">
                <div class="card border-0 shadow-sm rounded-4 p-3 bg-white">
                    <div class="px-2 pt-2 pb-3 border-bottom mb-3">
                        <div class="text-uppercase fw-bold" style="font-size: 0.68rem; letter-spacing: 0.8px; color: #1B4332;">
                            Akun Pelanggan
                        </div>
                        <div class="fw-bold text-dark mt-1">{{ $user->name }}</div>
                        <div class="text-muted small text-truncate">{{ $user->email }}</div>
                    </div>

                    <div class="nav flex-column nav-pills gap-1" id="account-tabs" role="tablist">
                        <button class="nav-link active text-start small fw-semibold py-2 px-3 rounded-3"
                                id="tab-ringkasan"
                                data-bs-toggle="pill"
                                data-bs-target="#pane-ringkasan"
                                type="button"
                                role="tab">
                            Riwayat Sewa
                        </button>

                        <button class="nav-link text-start small fw-semibold py-2 px-3 rounded-3"
                                id="tab-profil"
                                data-bs-toggle="pill"
                                data-bs-target="#pane-profil"
                                type="button"
                                role="tab">
                            Profil & Akun
                        </button>

                        <a class="nav-link text-start small fw-semibold py-2 px-3 rounded-3 d-flex justify-content-between align-items-center text-dark"
                           href="{{ route('customer.booking') }}">
                            <span>Keranjang</span>
                            @if ($totalItemKeranjang > 0)
                                <span class="badge rounded-pill text-white" style="background-color: #1B4332;">
                                    {{ $totalItemKeranjang }}
                                </span>
                            @endif
                        </a>
                    </div>

                    <hr class="my-3 text-muted opacity-25">

                    <form action="{{ route('logout') }}" method="POST">
                        @csrf
                        <button type="submit" class="btn btn-link text-danger text-decoration-none small fw-semibold px-3 py-1 w-100 text-start">
                            Keluar Akun
                        </button>
                    </form>
                </div>
            </div>

            {{-- KONTEN UTAMA KANAN --}}
            <div class="col-lg-9">
                <div class="tab-content" id="account-tabs-content">

                    {{-- TAB 1: RIWAYAT SEWA --}}
                    <div class="tab-pane fade show active" id="pane-ringkasan" role="tabpanel">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
                            <div>
                                <h5 class="fw-bold text-dark mb-1">Riwayat Sewa</h5>
                                <p class="text-muted small mb-0">Pantau status penyewaan alat outdoor kamu di WB Adventure.</p>
                            </div>
                            <a href="{{ route('home') }}#katalog" class="btn btn-sm text-white fw-semibold px-4 py-2 rounded-pill"
                               style="background-color: #1B4332;">
                                + Sewa Alat
                            </a>
                        </div>

                        <div class="row g-3 mb-4">
                            <div class="col-md-4">
                                <div class="card border-0 shadow-sm rounded-4 p-3 bg-white h-100">
                                    <div class="text-muted small mb-1">Menunggu Konfirmasi</div>
                                    <div class="fs-3 fw-bold text-dark">{{ $stats['booking'] ?? 0 }}</div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="card border-0 shadow-sm rounded-4 p-3 bg-white h-100">
                                    <div class="text-muted small mb-1">Sedang Dipinjam</div>
                                    <div class="fs-3 fw-bold" style="color: #1B4332;">{{ $stats['dipinjam'] ?? 0 }}</div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="card border-0 shadow-sm rounded-4 p-3 bg-white h-100">
                                    <div class="text-muted small mb-1">Sewa Selesai</div>
                                    <div class="fs-3 fw-bold text-dark">{{ $stats['selesai'] ?? 0 }}</div>
                                </div>
                            </div>
                        </div>

                        <div class="card border-0 shadow-sm rounded-4 bg-white">
                            <div class="card-header bg-white border-bottom py-3 px-4">
                                <h6 class="fw-bold mb-0 text-dark">Daftar Pesanan</h6>
                            </div>
                            <div class="card-body p-4">
                                @if ($riwayatSewa->isEmpty())
                                    <div class="text-center py-5">
                                        <h6 class="fw-semibold text-dark mb-1">Belum ada riwayat penyewaan</h6>
                                        <p class="text-muted small mb-4">
                                            Pesanan tenda, carrier, atau perlengkapan camping yang kamu booking akan tercatat di sini.
                                        </p>
                                        <a href="{{ route('home') }}#katalog"
                                           class="btn btn-sm text-white fw-semibold px-4 py-2 rounded-pill"
                                           style="background-color: #1B4332;">
                                            Mulai Pilih Alat
                                        </a>
                                    </div>
                                @else
                                    <div class="table-responsive">
                                        <table class="table align-middle mb-0 small">
                                            <thead class="table-light text-muted">
                                                <tr>
                                                    <th>Kode Booking</th>
                                                    <th>Tanggal Sewa</th>
                                                    <th>Total</th>
                                                    <th>Status</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach ($riwayatSewa as $item)
                                                    <tr>
                                                        <td class="fw-semibold">{{ $item->kode_transaksi ?? '-' }}</td>
                                                        <td>{{ $item->tanggal_sewa ?? '-' }}</td>
                                                        <td>Rp {{ number_format($item->total_harga ?? 0, 0, ',', '.') }}</td>
                                                        <td>
                                                            <span class="badge bg-success bg-opacity-10 text-success">
                                                                {{ ucfirst($item->status ?? 'pending') }}
                                                            </span>
                                                        </td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>

                    {{-- TAB 2: PROFIL & AKUN --}}
                    <div class="tab-pane fade" id="pane-profil" role="tabpanel">
                        <div class="mb-4">
                            <h5 class="fw-bold text-dark mb-1">Profil & Akun</h5>
                            <p class="text-muted small mb-0">Perbarui informasi kontak WhatsApp dan password akun kamu.</p>
                        </div>

                        <div class="card border-0 shadow-sm rounded-4 bg-white">
                            <div class="card-body p-4">
                                <form action="{{ route('customer.profile.update') }}" method="POST">
                                    @csrf
                                    @method('PUT')

                                    <div class="row g-3">
                                        <div class="col-md-6">
                                            <label class="form-label small fw-semibold text-dark">Email</label>
                                            <input type="email" class="form-control bg-light" value="{{ $user->email }}" readonly>
                                        </div>

                                        <div class="col-md-6">
                                            <label class="form-label small fw-semibold text-dark">Nama Lengkap</label>
                                            <input type="text" name="name" class="form-control" value="{{ old('name', $user->name) }}" required>
                                        </div>

                                        <div class="col-md-6">
                                            <label class="form-label small fw-semibold text-dark">No. WhatsApp / HP</label>
                                            <input type="text" name="no_hp" class="form-control" value="{{ old('no_hp', $user->no_hp) }}" required>
                                        </div>

                                        <div class="col-12">
                                            <hr class="my-2 opacity-25">
                                            <div class="text-muted small">Ganti Password (kosongkan jika tidak ingin mengubah)</div>
                                        </div>

                                        <div class="col-md-6">
                                            <label class="form-label small fw-semibold text-dark">Password Baru</label>
                                            <input type="password" name="password" class="form-control" placeholder="Minimal 6 karakter">
                                        </div>

                                        <div class="col-md-6">
                                            <label class="form-label small fw-semibold text-dark">Konfirmasi Password Baru</label>
                                            <input type="password" name="password_confirmation" class="form-control" placeholder="Ulangi password baru">
                                        </div>

                                        <div class="col-12 pt-2">
                                            <button type="submit" class="btn text-white fw-semibold px-4 py-2 rounded-pill btn-sm"
                                                    style="background-color: #1B4332;">
                                                Simpan Perubahan
                                            </button>
                                        </div>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>

                </div>
            </div>
        </div>

    </div>
</section>
@endsection