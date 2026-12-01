<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Penalty extends Model
{
    public const TELAT  = 'telat';
    public const RUSAK  = 'rusak';
    public const HILANG = 'hilang';

    protected $fillable = ['booking_id', 'type', 'amount', 'note', 'created_by'];

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
