@extends('layouts.public')

@section('title', 'Daftar - WB Adventure')

@section('content')
<section class="auth-wrapper d-flex align-items-center py-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-10 col-xl-9">
                <div class="card border-0 shadow-sm auth-card">
                    <div class="row g-0">
                        {{-- Sisi Kiri: Foto Outdoor --}}
                        <div class="col-md-5 d-none d-md-flex flex-column justify-content-end p-5 text-white auth-banner auth-banner-register">
                            <div>
                                <h3 class="auth-banner-title text-white mb-2">Mulai Petualanganmu</h3>
                                <p class="small auth-banner-desc mb-0">
                                    Buat akun pelanggan untuk booking alat lebih mudah dan pantau status pesanan langsung dari dashboard.
                                </p>
                            </div>
                        </div>

                        {{-- Sisi Kanan: Form Register --}}
                        <div class="col-md-7 bg-white p-4 p-lg-5 d-flex flex-column justify-content-center">
                            <div class="mb-4">
                                <h4 class="auth-title mb-1">Daftar Akun Baru</h4>
                                <p class="text-muted small mb-0">Lengkapi data diri kamu di bawah ini.</p>
                            </div>

                            @if ($errors->any())
                                <div class="alert alert-danger small py-2">
                                    <ul class="mb-0 ps-3">
                                        @foreach ($errors->all() as $error)
                                            <li>{{ $error }}</li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endif

                            <form action="{{ route('register') }}" method="POST" class="auth-input">
                                @csrf
                                <div class="mb-3">
                                    <label class="form-label small fw-semibold">Nama Lengkap</label>
                                    <div class="input-group">
                                        <span class="input-group-text text-muted ps-3">
                                            <i class="bi bi-person"></i>
                                        </span>
                                        <input type="text" name="name" value="{{ old('name') }}" class="form-control ps-1" placeholder="Nama lengkap kamu" required>
                                    </div>
                                </div>

                                <div class="row g-3 mb-3">
                                    <div class="col-sm-6">
                                        <label class="form-label small fw-semibold">Email</label>
                                        <div class="input-group">
                                            <span class="input-group-text text-muted ps-3">
                                                <i class="bi bi-envelope"></i>
                                            </span>
                                            <input type="email" name="email" value="{{ old('email') }}" class="form-control ps-1" placeholder="nama@email.com" required>
                                        </div>
                                    </div>
                                    <div class="col-sm-6">
                                        <label class="form-label small fw-semibold">No. WhatsApp / HP</label>
                                        <div class="input-group">
                                            <span class="input-group-text text-muted ps-3">
                                                <i class="bi bi-whatsapp"></i>
                                            </span>
                                            <input type="text" name="no_hp" value="{{ old('no_hp') }}" class="form-control ps-1" placeholder="08xxxxxxxxxx" required>
                                        </div>
                                    </div>
                                </div>

                                <div class="row g-3 mb-4">
                                    <div class="col-sm-6">
                                        <label class="form-label small fw-semibold">Password</label>
                                        <div class="input-group">
                                            <span class="input-group-text text-muted ps-3">
                                                <i class="bi bi-lock"></i>
                                            </span>
                                            <input type="password" name="password" class="form-control ps-1" placeholder="Min. 6 karakter" required>
                                            <button type="button" class="btn btn-toggle-password text-muted pe-3" aria-label="Tampilkan atau sembunyikan password">
                                                <i class="bi bi-eye"></i>
                                            </button>
                                        </div>
                                    </div>
                                    <div class="col-sm-6">
                                        <label class="form-label small fw-semibold">Konfirmasi Password</label>
                                        <div class="input-group">
                                            <span class="input-group-text text-muted ps-3">
                                                <i class="bi bi-lock-fill"></i>
                                            </span>
                                            <input type="password" name="password_confirmation" class="form-control ps-1" placeholder="Ulangi password" required>
                                            <button type="button" class="btn btn-toggle-password text-muted pe-3" aria-label="Tampilkan atau sembunyikan konfirmasi password">
                                                <i class="bi bi-eye"></i>
                                            </button>
                                        </div>
                                    </div>
                                </div>

                                <button type="submit" class="btn btn-auth w-100 fw-semibold">Daftar Sekarang</button>
                            </form>

                            <p class="text-center small text-muted mt-4 mb-0">
                                Sudah punya akun? <a href="{{ route('login') }}" class="text-wb-green fw-semibold text-decoration-none">Masuk di sini</a>
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection
