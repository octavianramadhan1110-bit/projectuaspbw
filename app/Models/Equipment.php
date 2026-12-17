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

    public const TYPE_SEWA = 'sewa';
    public const TYPE_JUAL = 'jual';

    /** Status booking yang menahan stok unit sewa. */
    public const ACTIVE_BOOKING_STATUSES = [
        Booking::MENUNGGU_PEMBAYARAN,
        Booking::MENUNGGU_VERIFIKASI,
        Booking::DIKONFIRMASI,
        Booking::DIAMBIL,
        'pending',
        'confirmed',
        'siap_diambil',
        'ongoing',
        'disewa',
    ];

    /** Status booking dibatalkan (tidak mengurangi stok). */
    public const CANCELLED_BOOKING_STATUSES = [
        Booking::DIBATALKAN,
        'cancelled',
    ];

    protected $fillable = [
        'category_id',
        'type',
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

    public function isSaleOnly(): bool
    {
        return $this->type === self::TYPE_JUAL;
    }

    /**
     * Hitung total unit yang sedang terpakai:
     * - Item 'sewa': tertahan selama status booking aktif pada rentang tanggal tersebut.
     * - Item 'jual': berkurang permanen untuk semua transaksi yang tidak dibatalkan.
     */
    public static function activeBookedQuantities(?string $startDate = null, ?string $endDate = null): Collection
    {
        $hasDateRange = $startDate !== null || $endDate !== null;
        $start        = $startDate ?? now()->toDateString();
        $end          = $endDate ?? now()->addDay()->toDateString();

        // Hitung unit sewa aktif: tanpa rentang tanggal = seluruh transaksi aktif yang belum selesai/batal;
        // dengan rentang tanggal = irisan jadwal sewa + unit yang masih berstatus sedang disewa (belum kembali).
        $rentedQuery = DB::table('booking_items')
            ->join('bookings', 'booking_items.booking_id', '=', 'bookings.id')
            ->join('equipment', 'booking_items.equipment_id', '=', 'equipment.id')
            ->where('equipment.type', self::TYPE_SEWA)
            ->whereIn('bookings.status', self::ACTIVE_BOOKING_STATUSES);

        if ($hasDateRange) {
            $rentedQuery->where(function ($q) use ($start, $end) {
                $q->where(function ($overlap) use ($start, $end) {
                    $overlap->whereDate('bookings.start_date', '<', $end)
                            ->whereDate('bookings.end_date', '>', $start);
                })->orWhereIn('bookings.status', [Booking::DIAMBIL, 'ongoing', 'disewa']);
            });
        }

        $rentedMap = $rentedQuery
            ->groupBy('booking_items.equipment_id')
            ->selectRaw('booking_items.equipment_id, SUM(booking_items.qty) as booked_qty')
            ->pluck('booked_qty', 'equipment_id');

        $soldMap = DB::table('booking_items')
            ->join('bookings', 'booking_items.booking_id', '=', 'bookings.id')
            ->join('equipment', 'booking_items.equipment_id', '=', 'equipment.id')
            ->where('equipment.type', self::TYPE_JUAL)
            ->whereNotIn('bookings.status', self::CANCELLED_BOOKING_STATUSES)
            ->groupBy('booking_items.equipment_id')
            ->selectRaw('booking_items.equipment_id, SUM(booking_items.qty) as sold_qty')
            ->pluck('sold_qty', 'equipment_id');

        $combined = [];
        foreach ($rentedMap as $eqId => $qty) {
            $combined[$eqId] = (int) $qty;
        }
        foreach ($soldMap as $eqId => $qty) {
            $combined[$eqId] = ($combined[$eqId] ?? 0) + (int) $qty;
        }

        return collect($combined);
    }
}
