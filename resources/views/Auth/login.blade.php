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
                        <div class="col-md-6 d-none d-md-flex flex-column justify-content-between p-5 text-white auth-banner"
                             style="background: linear-gradient(180deg, rgba(0, 0, 0, 0) 55%, rgba(0, 0, 0, 0.65) 100%), url('{{ asset('images/form/login.jpg') }}') center/cover no-repeat;">
                            <div>
                                <span class="badge auth-badge fw-semibold px-3 py-2">WB ADVENTURE SUBANG</span>
                            </div>
                            <div>
                                <h3 class="font-display text-uppercase text-white mb-2">Siap Menjelajah Alam?</h3>
                                <p class="small text-white-50 mb-0">
                                    Sewa tenda, carrier, dan perlengkapan camping lengkap dengan proses cepat dan transparan.
                                </p>
                            </div>
                        </div>

                        {{-- Sisi Kanan: Form Login --}}
                        <div class="col-md-6 bg-white p-4 p-lg-5 d-flex flex-column justify-content-center">
                            <div class="mb-4">
                                <h4 class="font-display text-uppercase mb-1">Masuk Akun</h4>
                                <p class="text-muted small mb-0">Gunakan email dan password yang sudah terdaftar.</p>
                            </div>

                            @if ($errors->any())
                                <div class="alert alert-danger small py-2">
                                    {{ $errors->first() }}
                                </div>
                            @endif

                            <form action="{{ route('login') }}" method="POST" class="auth-input">
                                @csrf
                                <div class="mb-3">
                                    <label class="form-label small fw-semibold">Email</label>
                                    <div class="input-group">
                                        <span class="input-group-text text-muted ps-3">
                                            <i class="bi bi-envelope"></i>
                                        </span>
                                        <input type="email" name="email" value="{{ old('email') }}" class="form-control ps-1" placeholder="nama@email.com" required autofocus>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label small fw-semibold">Password</label>
                                    <div class="input-group">
                                        <span class="input-group-text text-muted ps-3">
                                            <i class="bi bi-lock"></i>
                                        </span>
                                        <input type="password" name="password" class="form-control ps-1" placeholder="Masukkan password" required>
                                    </div>
                                </div>

                                <div class="mb-4 form-check">
                                    <input type="checkbox" name="remember" class="form-check-input" id="remember">
                                    <label class="form-check-label small text-muted" for="remember">Ingat saya</label>
                                </div>

                                <button type="submit" class="btn btn-auth w-100 fw-semibold">Masuk</button>
                            </form>

                            <p class="text-center small text-muted mt-4 mb-0">
                                Belum punya akun? <a href="{{ route('register') }}" class="text-dark fw-semibold text-decoration-none">Daftar di sini</a>
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection