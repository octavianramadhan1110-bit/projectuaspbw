<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// Model catatan pembayaran dan verifikasi bukti transfer/tunai oleh Kasir.
class Payment extends Model
{
    public const MENUNGGU = 'menunggu';
    public const VALID    = 'valid';
    public const DITOLAK  = 'ditolak';

    protected $fillable = [
        'booking_id', 'amount', 'proof_path', 'status',
        'verified_by', 'verified_at', 'note',
    ];

    protected $casts = [
        'verified_at' => 'datetime',
    ];

    // Relasi ke transaksi booking yang dibayar.
    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    // Relasi ke akun Kasir/Admin yang memverifikasi pembayaran.
    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}
