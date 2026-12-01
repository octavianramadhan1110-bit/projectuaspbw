<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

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

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}
