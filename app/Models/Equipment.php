<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class Equipment extends Model
{
    protected $table = 'equipment';

    /** Status booking yang menahan stok unit. */
    public const ACTIVE_BOOKING_STATUSES = [
        Booking::MENUNGGU_PEMBAYARAN,
        Booking::MENUNGGU_VERIFIKASI,
        Booking::DIKONFIRMASI,
        Booking::DIAMBIL,
        'pending',
        'confirmed',
        'ongoing',
    ];

    protected $fillable = [
        'category_id',
        'name',
        'description',
        'price_per_day',
        'stock_total',
        'photo',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function bookingItems(): HasMany
    {
        return $this->hasMany(BookingItem::class);
    }

    /**
     * Hitung total unit yang sedang dibooking pada rentang tanggal tertentu (default: hari ini).
     */
    public static function activeBookedQuantities(?string $startDate = null, ?string $endDate = null): Collection
    {
        $start = $startDate ?? now()->toDateString();
        $end   = $endDate ?? now()->addDay()->toDateString();

        return DB::table('booking_items')
            ->join('bookings', 'booking_items.booking_id', '=', 'bookings.id')
            ->whereIn('bookings.status', self::ACTIVE_BOOKING_STATUSES)
            ->whereDate('bookings.start_date', '<', $end)
            ->whereDate('bookings.end_date', '>', $start)
            ->groupBy('booking_items.equipment_id')
            ->selectRaw('booking_items.equipment_id, SUM(booking_items.qty) as booked_qty')
            ->pluck('booked_qty', 'equipment_id');
    }
}
