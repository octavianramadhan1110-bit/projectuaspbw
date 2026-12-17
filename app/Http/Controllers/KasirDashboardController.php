<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Equipment;
use App\Models\Penalty;
use App\Models\Setting;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * KasirDashboardController
 * Menangani operasional harian role Kasir:
 * - Ringkasan dashboard operasional & daftar transaksi
 * - Verifikasi bukti pembayaran pelanggan & pencatatan pembayaran manual (counter/WA)
 * - Input booking manual (terdaftar/walk-in) lengkap dengan janji jam pengambilan
 * - Serah terima alat (dengan stempel waktu aktual) & pengembalian berbasis blok 24 jam
 * - Cetak struk thermal 58mm/80mm
 */
class KasirDashboardController extends Controller
{
    public function index()
    {
        $bookings = DB::table('bookings')
            ->join('users', 'bookings.user_id', '=', 'users.id')
            ->select('bookings.*', 'users.name as customer_name', 'users.no_hp as customer_phone')
            ->orderByDesc('bookings.id')
            ->get();

        $bookingsWithMeta = $this->attachLatestPayment($bookings);

        $stats = [
            'total'    => $bookings->count(),
            'menunggu' => $bookings->whereIn('status', ['pending', 'confirmed', 'menunggu_pembayaran', 'menunggu_verifikasi', 'dikonfirmasi'])->count(),
            'disewa'   => $bookings->whereIn('status', ['ongoing', 'diambil'])->count(),
            'selesai'  => $bookings->whereIn('status', ['completed', 'selesai'])->count(),
        ];

        $pendingVerifCount = $bookingsWithMeta
            ->filter(fn ($b) => in_array($b->payment_status, ['pending', 'menunggu'], true))
            ->count();

        $overdueCount = $bookingsWithMeta
            ->whereIn('status', ['ongoing', 'diambil'])
            ->filter(fn ($b) => !$b->is_sale_only && $this->calculate24HourLateDays($b) > 0)
            ->count();

        $operational        = Setting::operationalInfo();
        $latestTransactions = $bookingsWithMeta
            ->whereIn('status', [
                'pending',
                'menunggu_pembayaran',
                'menunggu_verifikasi',
                'confirmed',
                'dikonfirmasi',
                'ongoing',
                'diambil',
            ])
            ->take(8)
            ->values();

        return view('kasir.dashboard', compact(
            'stats',
            'latestTransactions',
            'pendingVerifCount',
            'overdueCount',
            'operational'
        ));
    }

    public function transactions(Request $request)
    {
        $statusFilter = (string) $request->query('status', 'all');
        $keyword      = trim((string) $request->query('q', ''));

        $query = DB::table('bookings')
            ->join('users', 'bookings.user_id', '=', 'users.id')
            ->select('bookings.*', 'users.name as customer_name', 'users.no_hp as customer_phone')
            ->orderByDesc('bookings.id');

        $statusMap = [
            'pending'   => ['pending', 'menunggu_pembayaran', 'menunggu_verifikasi'],
            'confirmed' => ['confirmed', 'dikonfirmasi'],
            'ongoing'   => ['ongoing', 'diambil'],
            'completed' => ['completed', 'selesai'],
            'cancelled' => ['cancelled', 'dibatalkan'],
        ];

        if (isset($statusMap[$statusFilter])) {
            $query->whereIn('bookings.status', $statusMap[$statusFilter]);
        }

        if ($keyword !== '') {
            $query->where(function ($q) use ($keyword) {
                $q->where('bookings.code', 'like', "%{$keyword}%")
                  ->orWhere('users.name', 'like', "%{$keyword}%")
                  ->orWhere('users.no_hp', 'like', "%{$keyword}%");
            });
        }

        $transactions = $this->attachLatestPayment($query->get());

        return view('kasir.transactions.index', compact('transactions', 'statusFilter', 'keyword'));
    }

    public function showTransaction(int $id)
    {
        $booking = DB::table('bookings')
            ->join('users', 'bookings.user_id', '=', 'users.id')
            ->where('bookings.id', $id)
            ->select(
                'bookings.*',
                'users.name as customer_name',
                'users.email as customer_email',
                'users.no_hp as customer_phone'
            )
            ->first();

        abort_if(!$booking, 404);

        $items = DB::table('booking_items')
            ->join('equipment', 'booking_items.equipment_id', '=', 'equipment.id')
            ->where('booking_items.booking_id', $booking->id)
            ->select('booking_items.*', 'equipment.name as equipment_name')
            ->get();

        $payments = DB::table('payments')
            ->leftJoin('users as verifiers', 'payments.verified_by', '=', 'verifiers.id')
            ->where('payments.booking_id', $booking->id)
            ->select('payments.*', 'verifiers.name as verifier_name')
            ->orderByDesc('payments.id')
            ->get();

        $penalties = DB::table('penalties')
            ->where('booking_id', $booking->id)
            ->orderBy('id')
            ->get();

        $isSaleOnly  = $items->isNotEmpty() && $items->every(fn ($i) => ($i->type ?? 'sewa') === Equipment::TYPE_JUAL);
        $rentalPrice = (int) $items->where('type', '!=', Equipment::TYPE_JUAL)->sum('subtotal');
        // Hitung keterlambatan berbasis blok 24 jam penuh (menggunakan jam serah terima aktual / janji jam ambil)
        $lateDays    = $isSaleOnly ? 0 : $this->calculate24HourLateDays($booking);
        $autoLateFee = $isSaleOnly ? 0 : Setting::calculateLateFee($rentalPrice, (int) $booking->total_days, $lateDays);
        $operational = Setting::operationalInfo();
        $customerCancelCount = DB::table('bookings')
            ->where('user_id', $booking->user_id)
            ->whereIn('status', ['cancelled', 'dibatalkan'])
            ->count();

        $totalVerified = (int) $payments->whereIn('status', ['valid', 'verified'])->sum('amount');
        $totalPenalty  = (int) $penalties->sum('amount');
        $remaining     = max(0, ((int) $booking->total_price + $totalPenalty) - $totalVerified);

        $waMessage = match (true) {
            in_array($booking->status, ['confirmed', 'dikonfirmasi'], true) && $isSaleOnly =>
                "Halo {$booking->customer_name}, pesanan pembelian *{$booking->code}* di {$operational['nama_toko']} sudah TERKONFIRMASI dan siap diambil pada "
                . Carbon::parse($booking->start_date)->format('d M Y')
                . ($remaining > 0 ? ".\nSisa pembayaran di counter: Rp " . number_format($remaining, 0, ',', '.') . '.' : ".\nPembayaran sudah LUNAS."),
            in_array($booking->status, ['confirmed', 'dikonfirmasi'], true) =>
                "Halo {$booking->customer_name}, pesanan sewa *{$booking->code}* di {$operational['nama_toko']} sudah TERKONFIRMASI dan siap diambil pada "
                . Carbon::parse($booking->start_date)->format('d M Y')
                . ".\nSyarat jaminan: {$operational['syarat_jaminan']}."
                . ($remaining > 0 ? "\nSisa pembayaran di counter: Rp " . number_format($remaining, 0, ',', '.') . '.' : "\nPembayaran sudah LUNAS."),
            in_array($booking->status, ['ongoing', 'diambil'], true) && $lateDays > 0 =>
                "Halo {$booking->customer_name}, pengingat pengembalian sewa *{$booking->code}* (jadwal kembali "
                . Carbon::parse($booking->end_date)->format('d M Y')
                . ").\nTerlambat {$lateDays} hari dengan estimasi denda keterlambatan Rp " . number_format($autoLateFee, 0, ',', '.')
                . ($remaining > 0 ? " dan sisa sewa Rp " . number_format($remaining, 0, ',', '.') : '')
                . ".\nMohon segera konfirmasi pengembalian alat ke basecamp.",
            in_array($booking->status, ['ongoing', 'diambil'], true) =>
                "Halo {$booking->customer_name}, pengingat jadwal pengembalian sewa *{$booking->code}* pada tanggal "
                . Carbon::parse($booking->end_date)->format('d M Y') . '.'
                . ($remaining > 0 ? "\nSisa pembayaran sewa: Rp " . number_format($remaining, 0, ',', '.') . '.' : ''),
            in_array($booking->status, ['pending', 'menunggu_pembayaran', 'menunggu_verifikasi'], true) =>
                "Halo {$booking->customer_name}, terkait pesanan *{$booking->code}* (jadwal "
                . Carbon::parse($booking->start_date)->format('d M Y')
                . ($isSaleOnly ? '' : ' s/d ' . Carbon::parse($booking->end_date)->format('d M Y'))
                . "), total Rp " . number_format((int) $booking->total_price, 0, ',', '.')
                . ($remaining > 0 ? ", sisa pembayaran Rp " . number_format($remaining, 0, ',', '.') . '.' : '.'),
            default =>
                "Halo {$booking->customer_name}, informasi transaksi *{$booking->code}* di {$operational['nama_toko']} (status: {$booking->status}).",
        };

        $customerWaUrl = Setting::whatsappUrlFor($booking->customer_phone, $waMessage);

        [$defaultJaminan, $lastNoIdentitas, $lastAlamatKtp] = $this->resolveHandoverDefaults($booking);

        return view('kasir.transactions.show', compact(
            'booking',
            'items',
            'payments',
            'penalties',
            'isSaleOnly',
            'lateDays',
            'autoLateFee',
            'operational',
            'customerCancelCount',
            'customerWaUrl',
            'defaultJaminan',
            'lastNoIdentitas',
            'lastAlamatKtp'
        ));
    }

    public function verifyPayment(Request $request, int $id, int $paymentId)
    {
        $booking = DB::table('bookings')->where('id', $id)->first();
        abort_if(!$booking, 404);

        $payment = DB::table('payments')
            ->where('id', $paymentId)
            ->where('booking_id', $booking->id)
            ->first();
        abort_if(!$payment, 404);

        $validated = $request->validate([
            'decision' => ['required', 'in:valid,ditolak'],
            'note'     => ['nullable', 'string', 'max:255'],
        ]);

        DB::transaction(function () use ($booking, $payment, $validated) {
            DB::table('payments')
                ->where('id', $payment->id)
                ->update([
                    'status'      => $validated['decision'],
                    'verified_by' => Auth::id(),
                    'verified_at' => now(),
                    'note'        => $validated['note'] ?? $payment->note,
                    'updated_at'  => now(),
                ]);

            if (
                $validated['decision'] === 'valid'
                && in_array($booking->status, ['pending', 'menunggu_pembayaran', 'menunggu_verifikasi'], true)
            ) {
                DB::table('bookings')
                    ->where('id', $booking->id)
                    ->update([
                        'status'     => 'confirmed',
                        'updated_at' => now(),
                    ]);
            }
        });

        $msg = $validated['decision'] === 'valid'
            ? "Pembayaran pesanan {$booking->code} dinyatakan VALID dan status booking dikonfirmasi."
            : "Bukti pembayaran pesanan {$booking->code} ditolak agar pelanggan dapat mengunggah ulang.";

        return back()->with('success', $msg);
    }

    public function recordManualPayment(Request $request, int $id)
    {
        $booking = DB::table('bookings')->where('id', $id)->first();
        abort_if(!$booking, 404);

        if (in_array($booking->status, ['completed', 'selesai', 'cancelled', 'dibatalkan'], true)) {
            return back()->with('error', 'Tidak dapat mencatat pembayaran pada transaksi yang sudah selesai atau dibatalkan.');
        }

        $validated = $request->validate([
            'amount'  => ['required', 'integer', 'min:1000'],
            'channel' => ['required', 'in:Transfer via WA,QRIS via WA,Tunai di Counter'],
            'note'    => ['nullable', 'string', 'max:255'],
        ], [
            'amount.required' => 'Nominal pembayaran wajib diisi.',
            'amount.min'      => 'Nominal pembayaran minimal Rp 1.000.',
        ]);

        $noteText = '[' . $validated['channel'] . ']';
        if (!empty($validated['note'])) {
            $noteText .= ' ' . trim((string) $validated['note']);
        } else {
            $noteText .= ' Dikonfirmasi oleh Kasir ' . Auth::user()->name;
        }

        DB::transaction(function () use ($booking, $validated, $noteText) {
            DB::table('payments')->insert([
                'booking_id'  => $booking->id,
                'amount'      => (int) $validated['amount'],
                'proof_path'  => 'kasir-manual',
                'status'      => 'valid',
                'verified_by' => Auth::id(),
                'verified_at' => now(),
                'note'        => $noteText,
                'created_at'  => now(),
                'updated_at'  => now(),
            ]);

            if (in_array($booking->status, ['pending', 'menunggu_pembayaran', 'menunggu_verifikasi'], true)) {
                DB::table('bookings')
                    ->where('id', $booking->id)
                    ->update([
                        'status'     => 'confirmed',
                        'updated_at' => now(),
                    ]);
            }
        });

        return back()->with('success', 'Pembayaran sebesar Rp ' . number_format((int) $validated['amount'], 0, ',', '.') . ' berhasil dicatat.');
    }

    public function handoverBooking(Request $request, int $id)
    {
        $booking = DB::table('bookings')->where('id', $id)->first();
        abort_if(!$booking, 404);

        if (!in_array($booking->status, ['confirmed', 'dikonfirmasi'], true)) {
            return back()->with('error', 'Serah terima alat hanya dapat dilakukan untuk booking berstatus Terkonfirmasi.');
        }

        $hasRentalItems = DB::table('booking_items')
            ->where('booking_id', $booking->id)
            ->where('type', '!=', Equipment::TYPE_JUAL)
            ->exists();

        $validated = $request->validate([
            'jenis_jaminan'    => ['nullable', 'string', 'max:60'],
            'no_identitas'     => ['nullable', 'string', 'max:40'],
            'alamat_ktp'       => ['nullable', 'string', 'max:255'],
            'payment_mode'     => ['nullable', 'in:pay_remaining,pay_later,custom'],
            'pelunasan_method' => ['nullable', 'in:Cash (Tunai),Transfer / QRIS'],
            'pelunasan_amount' => ['nullable', 'integer', 'min:0'],
            'catatan_kondisi'  => ['nullable', 'string', 'max:255'],
            'kelengkapan_ok'   => ['accepted'],
        ], [
            'kelengkapan_ok.accepted' => 'Centang konfirmasi penerimaan jaminan dan kelengkapan unit sebelum menyerahkan barang.',
        ]);

        [$defaultJaminan] = $this->resolveHandoverDefaults($booking);
        $jaminanDiterima  = $hasRentalItems
            ? (trim((string) ($validated['jenis_jaminan'] ?? '')) ?: $defaultJaminan)
            : 'Tanpa Jaminan (Sale Only)';
        $payMethodLabel   = $validated['pelunasan_method'] ?? 'Cash (Tunai)';

        $verifiedPaid = (int) DB::table('payments')
            ->where('booking_id', $booking->id)
            ->whereIn('status', ['valid', 'verified'])
            ->sum('amount');
        $sisaSewa = max(0, (int) $booking->total_price - $verifiedPaid);

        $paymentMode = $validated['payment_mode'] ?? null;
        if ($paymentMode === 'pay_remaining') {
            $pelunasan = $sisaSewa;
        } elseif ($paymentMode === 'pay_later') {
            $pelunasan = 0;
        } else {
            $pelunasan = (int) ($validated['pelunasan_amount'] ?? 0);
        }

        $noIdentitas = trim((string) ($validated['no_identitas'] ?? ''));
        $alamatKtp   = trim((string) ($validated['alamat_ktp'] ?? ''));
        $kondisi     = trim((string) ($validated['catatan_kondisi'] ?? ''));

        // Catat stempel waktu serah terima aktual [Serah Terima - dd/mm/YYYY HH:ii] sebagai acuan batas 24 jam
        $stampParts = [
            '[Serah Terima - ' . now()->format('d/m/Y H:i') . '] Kasir: ' . Auth::user()->name
            . ' | Jaminan diterima: ' . $jaminanDiterima
            . ($noIdentitas !== '' ? ' (' . $noIdentitas . ')' : ''),
        ];
        if ($alamatKtp !== '') {
            $stampParts[] = 'Alamat KTP: ' . $alamatKtp;
        }
        $stampParts[] = 'Kondisi Awal: ' . ($kondisi !== '' ? $kondisi : 'Lengkap & Baik');

        $stamp = implode(' | ', $stampParts);

        $notes     = $booking->notes ? ($booking->notes . ' | ' . $stamp) : $stamp;
        $nextState = $hasRentalItems ? 'ongoing' : 'completed';

        DB::transaction(function () use ($booking, $pelunasan, $notes, $payMethodLabel, $nextState) {
            if ($pelunasan > 0) {
                DB::table('payments')->insert([
                    'booking_id'  => $booking->id,
                    'amount'      => $pelunasan,
                    'proof_path'  => 'kasir-manual',
                    'status'      => 'valid',
                    'verified_by' => Auth::id(),
                    'verified_at' => now(),
                    'note'        => "Pelunasan saat serah terima di counter [{$payMethodLabel}]",
                    'created_at'  => now(),
                    'updated_at'  => now(),
                ]);
            }

            DB::table('bookings')
                ->where('id', $booking->id)
                ->update([
                    'status'     => $nextState,
                    'notes'      => $notes,
                    'updated_at' => now(),
                ]);
        });

        $feedback = $hasRentalItems
            ? "Serah terima booking {$booking->code} berhasil dicatat dan alat kini berstatus Sedang Disewa."
            : "Serah terima pembelian {$booking->code} berhasil dicatat dan transaksi langsung Selesai (Sale Only).";

        return back()->with('success', $feedback);
    }

    public function editTransaction(int $id)
    {
        $booking = DB::table('bookings')
            ->join('users', 'bookings.user_id', '=', 'users.id')
            ->where('bookings.id', $id)
            ->select(
                'bookings.*',
                'users.name as customer_name',
                'users.no_hp as customer_phone'
            )
            ->first();

        abort_if(!$booking, 404);

        if (in_array($booking->status, ['completed', 'selesai', 'cancelled', 'dibatalkan'], true)) {
            return redirect()->route('kasir.transactions.show', $booking->id)
                ->with('error', 'Transaksi yang sudah selesai atau dibatalkan tidak dapat diubah lagi.');
        }

        $currentQtyMap = DB::table('booking_items')
            ->where('booking_id', $booking->id)
            ->pluck('qty', 'equipment_id')
            ->map(fn ($qty) => (int) $qty)
            ->all();

        $bookedMap = Equipment::activeBookedQuantities($booking->start_date, $booking->end_date);

        $equipments = Equipment::with('category')
            ->where('is_active', true)
            ->orderBy('name')
            ->get()
            ->map(function (Equipment $eq) use ($bookedMap, $currentQtyMap) {
                $bookedOthers = max(0, (int) ($bookedMap[$eq->id] ?? 0) - (int) ($currentQtyMap[$eq->id] ?? 0));
                $eq->available_stock = max(0, (int) $eq->stock_total - $bookedOthers);
                return $eq;
            });

        $jamSewaValue = $this->extractPickupTime($booking->notes ?? '');
        $operational  = Setting::operationalInfo();

        return view('kasir.transactions.edit', compact('booking', 'equipments', 'currentQtyMap', 'jamSewaValue', 'operational'));
    }

    public function updateTransaction(Request $request, int $id)
    {
        $booking = DB::table('bookings')->where('id', $id)->first();
        abort_if(!$booking, 404);

        if (in_array($booking->status, ['completed', 'selesai', 'cancelled', 'dibatalkan'], true)) {
            return redirect()->route('kasir.transactions.show', $booking->id)
                ->with('error', 'Transaksi yang sudah selesai atau dibatalkan tidak dapat diubah lagi.');
        }

        $validated = $request->validate([
            'start_date' => ['required', 'date'],
            'end_date'   => ['required', 'date', 'after_or_equal:start_date'],
            'jam_sewa'   => ['nullable', 'date_format:H:i'],
            'catatan'    => ['nullable', 'string', 'max:300'],
            'items'      => ['required', 'array'],
            'items.*'    => ['nullable', 'integer', 'min:0'],
        ], [
            'end_date.after_or_equal' => 'Tanggal kembali tidak boleh sebelum tanggal ambil.',
            'jam_sewa.date_format'    => 'Format jam pengambilan harus HH:MM (contoh: 09:00).',
        ]);

        $selectedItems = collect($validated['items'])
            ->map(fn ($qty) => (int) $qty)
            ->filter(fn ($qty) => $qty > 0);

        if ($selectedItems->isEmpty()) {
            return back()->withInput()->with('error', 'Pilih minimal 1 unit alat pada transaksi.');
        }

        $startDate   = Carbon::parse($validated['start_date'])->toDateString();
        $endDate     = Carbon::parse($validated['end_date'])->toDateString();
        $jamSewa     = (string) ($validated['jam_sewa'] ?: $this->extractPickupTime($booking->notes ?? ''));
        $startAt     = Carbon::parse($startDate . ' ' . $jamSewa);
        $endAt       = Carbon::parse($endDate . ' ' . $jamSewa);
        $diffMinutes = max(1440, $startAt->diffInMinutes($endAt, false));
        $totalDays   = max(1, (int) ceil($diffMinutes / 1440));
        $extraNote   = trim((string) ($validated['catatan'] ?? ''));

        DB::transaction(function () use ($booking, $selectedItems, $startDate, $endDate, $jamSewa, $totalDays, $extraNote) {
            $locked = DB::table('bookings')->where('id', $booking->id)->lockForUpdate()->first();
            abort_if(!$locked, 404);

            $preparedItems = [];
            $totalPrice    = 0;

            foreach ($selectedItems as $equipmentId => $qty) {
                $equipment = Equipment::where('is_active', true)->findOrFail($equipmentId);
                $tipe      = $equipment->isSaleOnly() ? Equipment::TYPE_JUAL : Equipment::TYPE_SEWA;

                if ($tipe === Equipment::TYPE_JUAL) {
                    $bookedQty = DB::table('booking_items')
                        ->join('bookings', 'booking_items.booking_id', '=', 'bookings.id')
                        ->where('booking_items.equipment_id', $equipment->id)
                        ->where('bookings.id', '!=', $booking->id)
                        ->whereNotIn('bookings.status', Equipment::CANCELLED_BOOKING_STATUSES)
                        ->sum('booking_items.qty');
                } else {
                    $bookedQty = DB::table('booking_items')
                        ->join('bookings', 'booking_items.booking_id', '=', 'bookings.id')
                        ->where('booking_items.equipment_id', $equipment->id)
                        ->where('bookings.id', '!=', $booking->id)
                        ->whereIn('bookings.status', Equipment::ACTIVE_BOOKING_STATUSES)
                        ->where('bookings.start_date', '<', $endDate)
                        ->where('bookings.end_date', '>', $startDate)
                        ->sum('booking_items.qty');
                }

                $available = max(0, (int) $equipment->stock_total - (int) $bookedQty);

                if ($qty > $available) {
                    throw ValidationException::withMessages([
                        'items' => "Stok {$equipment->name} pada jadwal tersebut hanya tersisa {$available} unit.",
                    ]);
                }

                $subtotal = $tipe === Equipment::TYPE_JUAL
                    ? ((int) $equipment->price_per_day * $qty)
                    : ((int) $equipment->price_per_day * $qty * $totalDays);
                $totalPrice += $subtotal;

                $preparedItems[] = [
                    'equipment_id'  => $equipment->id,
                    'type'          => $tipe,
                    'qty'           => $qty,
                    'price_per_day' => (int) $equipment->price_per_day,
                    'subtotal'      => $subtotal,
                ];
            }

            DB::table('booking_items')->where('booking_id', $booking->id)->delete();

            foreach ($preparedItems as $row) {
                DB::table('booking_items')->insert([
                    'booking_id'    => $booking->id,
                    'equipment_id'  => $row['equipment_id'],
                    'type'          => $row['type'],
                    'qty'           => $row['qty'],
                    'price_per_day' => $row['price_per_day'],
                    'subtotal'      => $row['subtotal'],
                    'created_at'    => now(),
                    'updated_at'    => now(),
                ]);
            }

            $revStamp = '[Revisi Kasir ' . Auth::user()->name . ' - ' . now()->format('d/m/Y H:i') . ']'
                . ($extraNote !== '' ? ': ' . $extraNote : '');
            // Pastikan "Jam Ambil: HH:ii" tetap tersimpan dan diperbarui konsisten saat edit transaksi
            $baseNotes    = $this->upsertPickupTimeNote($locked->notes ?? '', $jamSewa);
            $updatedNotes = $baseNotes !== '' ? ($baseNotes . ' | ' . $revStamp) : $revStamp;

            DB::table('bookings')
                ->where('id', $booking->id)
                ->update([
                    'start_date'  => $startDate,
                    'end_date'    => $endDate,
                    'total_days'  => $totalDays,
                    'total_price' => $totalPrice,
                    'notes'       => $updatedNotes,
                    'updated_at'  => now(),
                ]);
        });

        return redirect()->route('kasir.transactions.show', $booking->id)
            ->with('success', "Transaksi {$booking->code} berhasil diperbarui.");
    }

    public function cancelBooking(Request $request, int $id)
    {
        $booking = DB::table('bookings')->where('id', $id)->first();
        abort_if(!$booking, 404);

        if (!in_array($booking->status, ['pending', 'confirmed', 'menunggu_pembayaran', 'menunggu_verifikasi', 'dikonfirmasi'], true)) {
            return back()->with('error', 'Booking dengan status saat ini tidak dapat dibatalkan.');
        }

        $validated = $request->validate([
            'alasan' => ['required', 'string', 'max:300'],
        ], [
            'alasan.required' => 'Mohon isi alasan pembatalan / keterangan refund.',
        ]);

        $note = '[Dibatalkan Resmi oleh Kasir ' . Auth::user()->name . ' - ' . now()->format('d/m/Y H:i') . ']: ' . trim($validated['alasan']);
        $updatedNotes = $booking->notes ? ($booking->notes . ' | ' . $note) : $note;

        DB::table('bookings')
            ->where('id', $booking->id)
            ->update([
                'status'     => 'cancelled',
                'notes'      => $updatedNotes,
                'updated_at' => now(),
            ]);

        return back()->with('success', "Booking {$booking->code} berhasil dibatalkan resmi dan kuota stok telah dikembalikan.");
    }

    public function createBooking()
    {
        $customers = User::where('role', 'pelanggan')->orderBy('name')->get();
        $bookedQuantities = Equipment::activeBookedQuantities();

        $equipments = Equipment::with('category')
            ->where('is_active', true)
            ->orderBy('name')
            ->get()
            ->map(function (Equipment $eq) use ($bookedQuantities) {
                $eq->available_stock = max(0, (int) $eq->stock_total - (int) ($bookedQuantities[$eq->id] ?? 0));
                return $eq;
            });

        $operational = Setting::operationalInfo();

        return view('kasir.transactions.create', compact('customers', 'equipments', 'operational'));
    }

    public function storeBooking(Request $request)
    {
        $validated = $request->validate([
            'customer_mode' => ['required', 'in:existing,walkin'],
            'user_id'       => ['required_if:customer_mode,existing', 'nullable', 'exists:users,id'],
            'walkin_name'   => ['required_if:customer_mode,walkin', 'nullable', 'string', 'max:120'],
            'walkin_phone'  => ['required_if:customer_mode,walkin', 'nullable', 'string', 'max:20'],
            'start_date'    => ['required', 'date'],
            'end_date'      => ['required', 'date', 'after_or_equal:start_date'],
            'jam_sewa'      => ['nullable', 'date_format:H:i'],
            'jaminan'       => ['nullable', 'string', 'max:100'],
            'catatan'        => ['nullable', 'string', 'max:300'],
            'paid_amount'    => ['nullable', 'integer', 'min:0'],
            'payment_method' => ['nullable', 'in:cash,transfer'],
            'items'          => ['required', 'array'],
            'items.*'       => ['nullable', 'integer', 'min:0'],
        ], [
            'end_date.after_or_equal'  => 'Tanggal kembali tidak boleh sebelum tanggal ambil.',
            'walkin_name.required_if'  => 'Nama pelanggan walk-in wajib diisi.',
            'walkin_phone.required_if' => 'Nomor HP/WA pelanggan walk-in wajib diisi.',
        ]);

        $selectedItems = collect($validated['items'])
            ->map(fn ($qty) => (int) $qty)
            ->filter(fn ($qty) => $qty > 0);

        if ($selectedItems->isEmpty()) {
            return back()->withInput()->with('error', 'Pilih minimal 1 unit alat untuk membuat transaksi.');
        }

        $startDate   = Carbon::parse($validated['start_date'])->toDateString();
        $endDate     = Carbon::parse($validated['end_date'])->toDateString();
        $jamSewa     = (string) ($validated['jam_sewa'] ?: '09:00');
        // Hitung durasi sewa per blok 24 jam penuh (aman untuk durasi 8+ hari)
        $startAt     = Carbon::parse($startDate . ' ' . $jamSewa);
        $endAt       = Carbon::parse($endDate . ' ' . $jamSewa);
        $diffMinutes = max(1440, $startAt->diffInMinutes($endAt, false));
        $totalDays   = max(1, (int) ceil($diffMinutes / 1440));

        $bookingId = DB::transaction(function () use ($validated, $selectedItems, $startDate, $endDate, $jamSewa, $totalDays) {
            if ($validated['customer_mode'] === 'walkin') {
                $slugPhone = preg_replace('/\D+/', '', (string) $validated['walkin_phone']) ?: Str::random(6);
                $walkinEmail = 'walkin.' . $slugPhone . '@wbadventure.local';
                $customer = User::firstOrCreate(
                    ['email' => $walkinEmail],
                    [
                        'name'     => trim((string) $validated['walkin_name']),
                        'no_hp'    => trim((string) $validated['walkin_phone']),
                        'role'     => 'pelanggan',
                        'password' => Hash::make(Str::random(16)),
                    ]
                );
                $userId = $customer->id;
            } else {
                $userId = (int) $validated['user_id'];
            }

            $bookedMap      = Equipment::activeBookedQuantities($startDate, $endDate);
            $preparedItems  = [];
            $totalPrice     = 0;
            $hasRentalItems = false;

            foreach ($selectedItems as $equipmentId => $qty) {
                $equipment = Equipment::where('is_active', true)->findOrFail($equipmentId);
                $tipe      = $equipment->isSaleOnly() ? Equipment::TYPE_JUAL : Equipment::TYPE_SEWA;
                $available = max(0, (int) $equipment->stock_total - (int) ($bookedMap[$equipment->id] ?? 0));

                if ($qty > $available) {
                    throw ValidationException::withMessages([
                        'items' => "Stok {$equipment->name} pada jadwal tersebut hanya tersisa {$available} unit.",
                    ]);
                }

                if ($tipe === Equipment::TYPE_SEWA) {
                    $hasRentalItems = true;
                }

                $subtotal = $tipe === Equipment::TYPE_JUAL
                    ? ((int) $equipment->price_per_day * $qty)
                    : ((int) $equipment->price_per_day * $qty * $totalDays);
                $totalPrice += $subtotal;

                $preparedItems[] = [
                    'equipment_id'  => $equipment->id,
                    'type'          => $tipe,
                    'qty'           => $qty,
                    'price_per_day' => (int) $equipment->price_per_day,
                    'subtotal'      => $subtotal,
                ];
            }

            $paidAmount  = (int) ($validated['paid_amount'] ?? 0);
            $methodLabel = ($validated['payment_method'] ?? 'cash') === 'transfer'
                ? 'Transfer (Counter)'
                : 'Cash (Counter)';
            if (!$hasRentalItems && $paidAmount >= $totalPrice && $totalPrice > 0) {
                $status = 'completed';
            } else {
                $status = $paidAmount > 0 ? 'confirmed' : 'pending';
            }

            $code    = 'WB-' . now()->format('Ymd') . '-' . strtoupper(Str::random(4));
            $jaminan = $hasRentalItems
                ? (trim((string) ($validated['jaminan'] ?? '')) ?: 'KTP Asli')
                : 'Tanpa Jaminan (Sale Only)';

            $notes = 'Input Manual Kasir (' . Auth::user()->name . ') | Jam Ambil: ' . $jamSewa . ' | Jaminan: ' . $jaminan;
            if ($paidAmount > 0) {
                $notes .= ' | Metode Bayar: ' . $methodLabel;
            }
            if (!empty($validated['catatan'])) {
                $notes .= ' | Catatan: ' . trim($validated['catatan']);
            }

            $id = DB::table('bookings')->insertGetId([
                'code'        => $code,
                'user_id'     => $userId,
                'start_date'  => $startDate,
                'end_date'    => $hasRentalItems ? $endDate : $startDate,
                'total_days'  => $hasRentalItems ? $totalDays : 1,
                'total_price' => $totalPrice,
                'status'      => $status,
                'notes'       => $notes,
                'created_at'  => now(),
                'updated_at'  => now(),
            ]);

            foreach ($preparedItems as $row) {
                DB::table('booking_items')->insert([
                    'booking_id'    => $id,
                    'equipment_id'  => $row['equipment_id'],
                    'type'          => $row['type'],
                    'qty'           => $row['qty'],
                    'price_per_day' => $row['price_per_day'],
                    'subtotal'      => $row['subtotal'],
                    'created_at'    => now(),
                    'updated_at'    => now(),
                ]);
            }

            if ($paidAmount > 0) {
                DB::table('payments')->insert([
                    'booking_id'  => $id,
                    'amount'      => $paidAmount,
                    'proof_path'  => 'kasir-manual',
                    'status'      => 'valid',
                    'verified_by' => Auth::id(),
                    'verified_at' => now(),
                    // Simpan metode pembayaran pada kolom note karena tabel payments belum memiliki kolom payment_method
                    'note'        => $methodLabel . ' - Pembayaran langsung di kasir',
                    'created_at'  => now(),
                    'updated_at'  => now(),
                ]);
            }

            return $id;
        });

        return redirect()->route('kasir.transactions.show', $bookingId)
            ->with('success', 'Transaksi manual berhasil dicatat.');
    }

    public function returns()
    {
        $rentals = DB::table('bookings')
            ->join('users', 'bookings.user_id', '=', 'users.id')
            ->whereIn('bookings.status', ['ongoing', 'diambil'])
            ->select('bookings.*', 'users.name as customer_name', 'users.no_hp as customer_phone')
            ->orderBy('bookings.end_date')
            ->get();

        $rentalIds = $rentals->pluck('id')->all();

        $itemsByBooking = empty($rentalIds)
            ? collect()
            : DB::table('booking_items')
                ->whereIn('booking_id', $rentalIds)
                ->get()
                ->groupBy('booking_id');

        $paidByBooking = empty($rentalIds)
            ? collect()
            : DB::table('payments')
                ->whereIn('booking_id', $rentalIds)
                ->whereIn('status', ['valid', 'verified'])
                ->selectRaw('booking_id, SUM(amount) as total')
                ->groupBy('booking_id')
                ->pluck('total', 'booking_id');

        $operational = Setting::operationalInfo();

        $activeRentals = $rentals
            ->filter(function ($b) use ($itemsByBooking) {
                $bItems = $itemsByBooking->get($b->id, collect());
                // Transaksi murni beli putus (sale only) tidak perlu alur pengembalian alat
                return $bItems->isEmpty() || $bItems->contains(fn ($i) => ($i->type ?? 'sewa') !== Equipment::TYPE_JUAL);
            })
            ->map(function ($b) use ($paidByBooking, $itemsByBooking, $operational) {
                $paid        = (int) ($paidByBooking[$b->id] ?? 0);
                $bItems      = $itemsByBooking->get($b->id, collect());
                $rentalPrice = (int) $bItems->where('type', '!=', Equipment::TYPE_JUAL)->sum('subtotal');
                $baseAmount  = $rentalPrice > 0 ? $rentalPrice : (int) $b->total_price;

                // Hitung keterlambatan per blok 24 jam penuh sejak jam serah terima / jam ambil
                $b->late_days      = $this->calculate24HourLateDays($b);
                $b->auto_late_fee  = Setting::calculateLateFee($baseAmount, (int) $b->total_days, $b->late_days);
                $b->paid_amount    = $paid;
                $b->remaining_sewa = max(0, (int) $b->total_price - $paid);

                $msg = $b->late_days > 0
                    ? "Halo {$b->customer_name}, pengingat pengembalian sewa *{$b->code}* di {$operational['nama_toko']} (jadwal kembali "
                        . Carbon::parse($b->end_date)->format('d M Y') . ").\nTerlambat {$b->late_days} hari, estimasi denda telat Rp "
                        . number_format($b->auto_late_fee, 0, ',', '.')
                        . ($b->remaining_sewa > 0 ? ' + sisa sewa Rp ' . number_format($b->remaining_sewa, 0, ',', '.') : '')
                        . ".\nMohon segera konfirmasi pengembalian alat."
                    : "Halo {$b->customer_name}, pengingat jadwal pengembalian alat *{$b->code}* di {$operational['nama_toko']} pada "
                        . Carbon::parse($b->end_date)->format('d M Y') . '.'
                        . ($b->remaining_sewa > 0 ? "\nSisa pembayaran sewa: Rp " . number_format($b->remaining_sewa, 0, ',', '.') . '.' : '');

                $b->wa_url = Setting::whatsappUrlFor($b->customer_phone, $msg);
                return $b;
            })
            ->values();

        return view('kasir.returns.index', compact('activeRentals', 'operational'));
    }

    public function processReturn(Request $request, int $id)
    {
        $booking = DB::table('bookings')->where('id', $id)->first();
        abort_if(!$booking, 404);

        if (!in_array($booking->status, ['ongoing', 'diambil'], true)) {
            return back()->with('error', 'Pengembalian hanya dapat diproses untuk booking berstatus Sedang Disewa.');
        }

        $validated = $request->validate([
            'denda_telat'      => ['nullable', 'integer', 'min:0'],
            'denda_rusak'      => ['nullable', 'integer', 'min:0'],
            'pelunasan_amount' => ['nullable', 'integer', 'min:0'],
            'pelunasan_method' => ['nullable', 'in:Cash (Tunai),Transfer / QRIS'],
            'catatan_kondisi'  => ['nullable', 'string', 'max:255'],
        ]);

        $rentalPrice = (int) DB::table('booking_items')
            ->where('booking_id', $booking->id)
            ->where('type', '!=', Equipment::TYPE_JUAL)
            ->sum('subtotal');
        $baseAmount  = $rentalPrice > 0 ? $rentalPrice : (int) $booking->total_price;

        // Hitung hari keterlambatan berbasis blok 24 jam penuh
        $lateDays        = $this->calculate24HourLateDays($booking);
        $dendaTelat      = $request->filled('denda_telat')
            ? (int) $validated['denda_telat']
            : Setting::calculateLateFee($baseAmount, (int) $booking->total_days, $lateDays);
        $dendaRusak      = (int) ($validated['denda_rusak'] ?? 0);
        $pelunasanAmount = (int) ($validated['pelunasan_amount'] ?? 0);
        $payMethodLabel  = $validated['pelunasan_method'] ?? 'Cash (Tunai)';
        $kondisiNote     = trim((string) ($validated['catatan_kondisi'] ?? ''));

        DB::transaction(function () use ($booking, $lateDays, $dendaTelat, $dendaRusak, $pelunasanAmount, $payMethodLabel, $kondisiNote) {
            if ($dendaTelat > 0) {
                Penalty::create([
                    'booking_id' => $booking->id,
                    'type'       => Penalty::TELAT,
                    'amount'     => $dendaTelat,
                    'note'       => "Terlambat {$lateDays} hari dari jadwal kembali (" . Carbon::parse($booking->end_date)->format('d/m/Y') . ')',
                    'created_by' => Auth::id(),
                ]);
            }

            if ($dendaRusak > 0) {
                Penalty::create([
                    'booking_id' => $booking->id,
                    'type'       => Penalty::RUSAK,
                    'amount'     => $dendaRusak,
                    'note'       => $kondisiNote !== '' ? $kondisiNote : 'Kerusakan/kehilangan perlengkapan saat pengembalian',
                    'created_by' => Auth::id(),
                ]);
            }

            if ($pelunasanAmount > 0) {
                DB::table('payments')->insert([
                    'booking_id'  => $booking->id,
                    'amount'      => $pelunasanAmount,
                    'proof_path'  => 'kasir-manual',
                    'status'      => 'valid',
                    'verified_by' => Auth::id(),
                    'verified_at' => now(),
                    'note'        => "Pelunasan sisa sewa / denda saat pengembalian [{$payMethodLabel}]",
                    'created_at'  => now(),
                    'updated_at'  => now(),
                ]);
            }

            $returnStamp = '[Dikembalikan - ' . now()->format('d/m/Y H:i') . ' | Kasir ' . Auth::user()->name . ']'
                . ($kondisiNote !== '' ? ': ' . $kondisiNote : '');
            $updatedNotes = $booking->notes ? ($booking->notes . ' | ' . $returnStamp) : $returnStamp;

            DB::table('bookings')
                ->where('id', $booking->id)
                ->update([
                    'status'     => 'completed',
                    'notes'      => $updatedNotes,
                    'updated_at' => now(),
                ]);
        });

        return redirect()->route('kasir.transactions.show', $booking->id)
            ->with('success', "Pengembalian booking {$booking->code} selesai dicatat.");
    }

    public function receipt(int $id)
    {
        $booking = DB::table('bookings')
            ->join('users', 'bookings.user_id', '=', 'users.id')
            ->where('bookings.id', $id)
            ->select(
                'bookings.*',
                'users.name as customer_name',
                'users.email as customer_email',
                'users.no_hp as customer_phone'
            )
            ->first();

        abort_if(!$booking, 404);

        $items = DB::table('booking_items')
            ->join('equipment', 'booking_items.equipment_id', '=', 'equipment.id')
            ->where('booking_items.booking_id', $booking->id)
            ->select('booking_items.*', 'equipment.name as equipment_name')
            ->get();

        $payments = DB::table('payments')
            ->where('booking_id', $booking->id)
            ->whereIn('status', ['valid', 'verified'])
            ->get();

        $penalties   = DB::table('penalties')->where('booking_id', $booking->id)->get();
        $operational = Setting::operationalInfo();
        $waDisplay   = Setting::whatsappDisplay();

        return view('kasir.receipt', compact('booking', 'items', 'payments', 'penalties', 'operational', 'waDisplay'));
    }

    private function attachLatestPayment($bookings)
    {
        $ids = $bookings->pluck('id')->all();
        if (empty($ids)) {
            return $bookings;
        }

        $paymentsByBooking = DB::table('payments')
            ->whereIn('booking_id', $ids)
            ->orderByDesc('id')
            ->get()
            ->groupBy('booking_id');

        $itemsByBooking = DB::table('booking_items')
            ->join('equipment', 'booking_items.equipment_id', '=', 'equipment.id')
            ->whereIn('booking_items.booking_id', $ids)
            ->select('booking_items.booking_id', 'equipment.name', 'booking_items.qty', 'booking_items.type')
            ->get()
            ->groupBy('booking_id');

        $userIds = $bookings->pluck('user_id')->unique()->values()->all();
        $cancelCountByUser = empty($userIds)
            ? collect()
            : DB::table('bookings')
                ->whereIn('user_id', $userIds)
                ->whereIn('status', ['cancelled', 'dibatalkan'])
                ->selectRaw('user_id, COUNT(*) as total')
                ->groupBy('user_id')
                ->pluck('total', 'user_id');

        $penaltiesByBooking = empty($ids)
            ? collect()
            : DB::table('penalties')
                ->whereIn('booking_id', $ids)
                ->selectRaw('booking_id, SUM(amount) as total')
                ->groupBy('booking_id')
                ->pluck('total', 'booking_id');

        return $bookings->map(function ($b) use ($paymentsByBooking, $itemsByBooking, $cancelCountByUser, $penaltiesByBooking) {
            $payList    = $paymentsByBooking->get($b->id, collect());
            $latestPay  = $payList->first();
            $items      = $itemsByBooking->get($b->id, collect());
            $paidAmount = (int) $payList->whereIn('status', ['valid', 'verified'])->sum('amount');
            $penaltySum = (int) ($penaltiesByBooking[$b->id] ?? 0);

            $b->payment_status        = $latestPay->status ?? null;
            $b->ringkasan_alat        = $items->map(function ($i) {
                $tag = ($i->type ?? 'sewa') === Equipment::TYPE_JUAL ? ' [Beli]' : '';
                return $i->name . ' (' . $i->qty . 'x)' . $tag;
            })->implode(', ');
            $b->is_sale_only          = $items->isNotEmpty() && $items->every(fn ($i) => ($i->type ?? 'sewa') === Equipment::TYPE_JUAL);
            $b->customer_cancel_count = (int) ($cancelCountByUser[$b->user_id] ?? 0);
            $b->paid_amount           = $paidAmount;
            $b->penalty_total         = $penaltySum;
            $b->remaining_amount      = max(0, ((int) $b->total_price + $penaltySum) - $paidAmount);

            return $b;
        });
    }

    /**
     * Mengekstrak janji jam pengambilan (Jam Ambil: HH:ii) dari kolom notes.
     */
    private function extractPickupTime(?string $notes, string $default = '09:00'): string
    {
        if (preg_match('/Jam Ambil:\s*(\d{2}:\d{2})/i', (string) $notes, $match)) {
            return $match[1];
        }

        return $default;
    }

    /**
     * Memastikan catatan "Jam Ambil: HH:ii" tetap ada atau diperbarui tanpa menghilangkan log lainnya.
     */
    private function upsertPickupTimeNote(?string $notes, string $jamSewa): string
    {
        $raw = trim((string) $notes);
        if ($raw === '') {
            return 'Jam Ambil: ' . $jamSewa;
        }

        if (preg_match('/Jam Ambil:\s*\d{2}:\d{2}/i', $raw)) {
            return (string) preg_replace('/Jam Ambil:\s*\d{2}:\d{2}/i', 'Jam Ambil: ' . $jamSewa, $raw, 1);
        }

        return 'Jam Ambil: ' . $jamSewa . ' | ' . $raw;
    }

    /**
     * Menghitung keterlambatan pengembalian alat berdasarkan blok 24 jam penuh.
     *
     * Aturan bisnis:
     * - Batas kembali = (start_date + jam aktual [Serah Terima ...] atau fallback Jam Ambil: HH:ii, default 09:00) + (total_days * 24 jam).
     * - Selama waktu sekarang <= batas kembali, keterlambatan = 0 hari.
     * - Jika melewati batas jam tersebut, keterlambatan dihitung per blok 24 jam dibulatkan ke atas (ceil).
     */
    private function calculate24HourLateDays(object $booking): int
    {
        if (empty($booking->start_date)) {
            return 0;
        }

        $rawNotes   = (string) ($booking->notes ?? '');
        $pickupTime = '09:00';

        // Prioritas 1: jam aktual dari stempel serah terima kasir [Serah Terima ... - dd/mm/YYYY HH:ii]
        if (preg_match('/\[Serah Terima[^\]]*?-\s*\d{2}\/\d{2}\/\d{4}\s+(\d{2}:\d{2})\]/i', $rawNotes, $match)) {
            $pickupTime = $match[1];
        } elseif (preg_match('/Jam Ambil:\s*(\d{2}:\d{2})/i', $rawNotes, $match)) {
            // Prioritas 2: janji jam pengambilan dari form booking pelanggan / kasir
            $pickupTime = $match[1];
        }

        $startDate = Carbon::parse($booking->start_date)->toDateString();
        $totalDays = max(1, (int) ($booking->total_days ?? 1));
        $deadline  = Carbon::parse($startDate . ' ' . $pickupTime)->addHours($totalDays * 24);

        if (now()->lte($deadline)) {
            return 0;
        }

        $lateMinutes = $deadline->diffInMinutes(now());

        return max(1, (int) ceil($lateMinutes / (24 * 60)));
    }

    /**
     * Ambil default jaminan dari catatan awal booking serta NIK/Alamat KTP terakhir pelanggan (bila pernah menyewa).
     */
    private function resolveHandoverDefaults(object $booking): array
    {
        $rawNotes = (string) ($booking->notes ?? '');
        $defaultJaminan = 'KTP Asli';

        if (preg_match('/Jaminan:\s*([^|]+)/i', $rawNotes, $m)) {
            $val = Str::lower(trim($m[1]));
            $defaultJaminan = match (true) {
                str_contains($val, 'sim') => 'SIM A / C Asli',
                str_contains($val, 'ktm'), str_contains($val, 'pelajar'), str_contains($val, 'mahasiswa') => 'Kartu Pelajar / KTM',
                str_contains($val, 'ktp') => 'KTP Asli',
                default => 'Lainnya',
            };
        }

        $lastNoIdentitas = '';
        $lastAlamatKtp   = '';

        $prevNote = DB::table('bookings')
            ->where('user_id', $booking->user_id)
            ->where('id', '!=', $booking->id)
            ->where('notes', 'like', '%[Serah Terima%')
            ->orderByDesc('id')
            ->value('notes');

        if ($prevNote) {
            if (preg_match('/\[Serah Terima[^\]]+\]\s*Jaminan:\s*[^(|\n]+\(([^)]+)\)/i', $prevNote, $idMatch)) {
                $lastNoIdentitas = trim($idMatch[1]);
            }
            if (preg_match('/Alamat KTP:\s*([^|\n]+)/i', $prevNote, $addrMatch)) {
                $lastAlamatKtp = trim($addrMatch[1]);
            }
        }

        return [$defaultJaminan, $lastNoIdentitas, $lastAlamatKtp];
    }
}
