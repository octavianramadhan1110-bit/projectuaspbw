<?php

namespace App\Exceptions;

use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

/**
 * Handler
 * Menangani pengecualian global aplikasi, termasuk redirect ramah saat terjadi
 * 419 Page Expired (TokenMismatchException) agar pengguna tidak melihat layar error mentah.
 */
class Handler extends ExceptionHandler
{
    /**
     * Daftar level log khusus untuk tipe exception tertentu.
     *
     * @var array<class-string<\Throwable>, \Psr\Log\LogLevel::*>
     */
    protected $levels = [
        //
    ];

    /**
     * Daftar exception yang tidak perlu dicatat ke log.
     *
     * @var array<int, class-string<\Throwable>>
     */
    protected $dontReport = [
        //
    ];

    /**
     * Daftar field sensitif yang tidak boleh di-flash ke session saat validasi gagal.
     *
     * @var array<int, string>
     */
    protected $dontFlash = [
        'current_password',
        'password',
        'password_confirmation',
    ];

    /**
     * Mendaftarkan callback penanganan exception.
     */
    public function register(): void
    {
        $this->reportable(function (Throwable $e) {
            //
        });
    }

    /**
     * Menangani TokenMismatchException / HTTP 419 Page Expired secara ramah:
     * - Jika terjadi pada POST /logout, bersihkan sesi & arahkan ke halaman login dengan pesan informatif.
     * - Jika terjadi pada form lain yang kedaluwarsa, arahkan ke halaman login dengan pesan ramah.
     */
    public function render($request, Throwable $e)
    {
        $isCsrfMismatch = $e instanceof TokenMismatchException
            || ($e instanceof HttpExceptionInterface && $e->getStatusCode() === 419);

        if ($isCsrfMismatch) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Sesi halaman telah berakhir. Silakan muat ulang halaman dan masuk kembali.',
                ], 419);
            }

            if ($request->is('logout')) {
                Auth::logout();
                if ($request->hasSession()) {
                    $request->session()->invalidate();
                    $request->session()->regenerateToken();
                }

                return redirect()->route('login')
                    ->with('info', 'Sesi Anda telah berakhir. Anda sudah keluar dari akun.');
            }

            return redirect()->route('login')
                ->with('error', 'Sesi halaman telah kedaluwarsa. Silakan masuk kembali untuk melanjutkan.');
        }

        return parent::render($request, $e);
    }
}
