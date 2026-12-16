<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// Model rincian item alat di dalam satu transaksi booking (sewa atau beli putus).
class BookingItem extends Model
{
    protected $fillable = [
        'booking_id',
        'equipment_id',
        'type',
        'qty',
        'price_per_day',
        'subtotal',
    ];

    // Relasi ke header transaksi booking.
    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    // Relasi ke master data alat pada tabel equipment.
    public function equipment(): BelongsTo
    {
        return $this->belongsTo(Equipment::class);
    }

    // Cek apakah item ini bertipe beli putus / habis pakai (tidak dikembalikan).
    public function isSaleOnly(): bool
    {
        return $this->type === Equipment::TYPE_JUAL;
    }
}
