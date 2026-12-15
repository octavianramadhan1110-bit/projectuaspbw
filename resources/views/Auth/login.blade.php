@extends('layouts.public')

@section('title', 'Masuk - WB Adventure')

@section('content')
<section class="auth-wrapper d-flex align-items-center py-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-10 col-xl-9">
                <div class="card border-0 shadow-sm auth-card">
                    <div class="row g-0">
                        {{-- Sisi Kiri: Foto Outdoor --}}
                        <div class="col-md-6 d-none d-md-flex flex-column justify-content-end p-5 text-white auth-banner auth-banner-login">
                            <div>
                                <h3 class="auth-banner-title text-white mb-2">Siap Menjelajah Alam?</h3>
                                <p class="small auth-banner-desc mb-0">
                                    Sewa tenda, carrier, dan perlengkapan camping lengkap dengan proses cepat dan transparan.
                                </p>
                            </div>
                        </div>

                        {{-- Sisi Kanan: Form Login dengan Validasi Spesifik per Field --}}
                        <div class="col-md-6 bg-white p-4 p-lg-5 d-flex flex-column justify-content-center">
                            <div class="mb-4">
                                <h4 class="auth-title mb-1">Masuk Akun</h4>
                                <p class="text-muted small mb-0">Gunakan email dan password yang sudah terdaftar.</p>
                            </div>

                            @if (session('info'))
                                <div class="alert alert-info border-0 small py-2 mb-3 rounded-3">
                                    <i class="bi bi-info-circle-fill me-1"></i>{{ session('info') }}
                                </div>
                            @endif

                            @if (session('error'))
                                <div class="alert alert-warning border-0 small py-2 mb-3 rounded-3">
                                    <i class="bi bi-exclamation-triangle-fill me-1"></i>{{ session('error') }}
                                </div>
                            @endif

                            @if (session('success'))
                                <div class="alert alert-success border-0 small py-2 mb-3 rounded-3">
                                    <i class="bi bi-check-circle-fill me-1"></i>{{ session('success') }}
                                </div>
                            @endif

                            <form action="{{ route('login') }}" method="POST" class="auth-input" novalidate>
                                @csrf
                                <div class="mb-3">
                                    <label for="loginEmail" class="form-label small fw-semibold">Email</label>
                                    <div class="input-group @error('email') border-danger @enderror">
                                        <span class="input-group-text text-muted ps-3">
                                            <i class="bi bi-envelope"></i>
                                        </span>
                                        <input type="email"
                                               id="loginEmail"
                                               name="email"
                                               value="{{ old('email') }}"
                                               class="form-control ps-1 @error('email') is-invalid @enderror"
                                               placeholder="nama@email.com"
                                               required
                                               autofocus>
                                    </div>
                                    @error('email')
                                        <div class="text-danger fs-xs mt-1 fw-medium">
                                            <i class="bi bi-exclamation-circle me-1"></i>{{ $message }}
                                        </div>
                                    @enderror
                                </div>

                                <div class="mb-3">
                                    <label for="loginPassword" class="form-label small fw-semibold">Password</label>
                                    <div class="input-group @error('password') border-danger @enderror">
                                        <span class="input-group-text text-muted ps-3">
                                            <i class="bi bi-lock"></i>
                                        </span>
                                        <input type="password"
                                               id="loginPassword"
                                               name="password"
                                               class="form-control ps-1 @error('password') is-invalid @enderror"
                                               placeholder="Masukkan password"
                                               required>
                                        <button type="button" class="btn btn-toggle-password text-muted pe-3" aria-label="Tampilkan atau sembunyikan password">
                                            <i class="bi bi-eye"></i>
                                        </button>
                                    </div>
                                    @error('password')
                                        <div class="text-danger fs-xs mt-1 fw-medium">
                                            <i class="bi bi-exclamation-circle me-1"></i>{{ $message }}
                                        </div>
                                    @enderror
                                </div>

                                <div class="mb-4 form-check">
                                    <input type="checkbox" name="remember" class="form-check-input" id="remember" {{ old('remember') ? 'checked' : '' }}>
                                    <label class="form-check-label small text-muted" for="remember">Ingat saya</label>
                                </div>

                                <button type="submit" class="btn btn-auth w-100 fw-semibold">Masuk</button>
                            </form>

                            <p class="text-center small text-muted mt-4 mb-0">
                                Belum punya akun? <a href="{{ route('register') }}" class="text-wb-green fw-semibold text-decoration-none">Daftar di sini</a>
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection
