<?php

namespace App\Http\Controllers;

use App\Models\Equipment;
use App\Models\Setting;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * CustomerDashboardController
 * Menangani seluruh fitur role Pelanggan:
 * - Dashboard riwayat sewa & pembaruan profil
 * - Keranjang belanja session (sync AJAX, tambah, hapus)
 * - Checkout pesanan (pembedaan Sewa per 24 jam vs Beli Putus, anti-spam pending/cancel)
 * - Upload, edit, dan hapus bukti pembayaran (pending) serta edit/pembatalan booking
 */
class CustomerDashboardController extends Controller
{
    public function index()
    {
        $user = Auth::user();

        $bookings = DB::table('bookings')
            ->where('user_id', $user->id)
            ->orderByDesc('id')
            ->get();

        $bookingIds = $bookings->pluck('id')->all();

        $itemsByBooking = empty($bookingIds)
            ? collect()
            : DB::table('booking_items')
                ->join('equipment', 'booking_items.equipment_id', '=', 'equipment.id')
                ->whereIn('booking_items.booking_id', $bookingIds)
                ->select('booking_items.booking_id', 'equipment.name', 'booking_items.qty', 'booking_items.type')
                ->get()
                ->groupBy('booking_id');

        $paymentsByBooking = empty($bookingIds)
            ? collect()
            : DB::table('payments')
                ->whereIn('booking_id', $bookingIds)
                ->orderByDesc('id')
                ->get()
                ->groupBy('booking_id');

        $penaltiesByBooking = empty($bookingIds)
            ? collect()
            : DB::table('penalties')
                ->whereIn('booking_id', $bookingIds)
                ->selectRaw('booking_id, SUM(amount) as total')
                ->groupBy('booking_id')
                ->pluck('total', 'booking_id');

        $riwayatSewa = $bookings->map(function ($b) use ($itemsByBooking, $paymentsByBooking, $penaltiesByBooking) {
            $items         = $itemsByBooking->get($b->id, collect());
            $payList       = $paymentsByBooking->get($b->id, collect());
            $latestPayment = $payList->first();
            $paidAmount    = (int) $payList->whereIn('status', ['valid', 'verified'])->sum('amount');
            $penaltySum    = (int) ($penaltiesByBooking[$b->id] ?? 0);
            $grandTotal    = (int) $b->total_price + $penaltySum;

            $b->ringkasan_alat   = $items->map(function ($i) {
                $tag = ($i->type ?? 'sewa') === Equipment::TYPE_JUAL ? ' [Beli]' : '';
                return $i->name . ' (' . $i->qty . 'x)' . $tag;
            })->implode(', ');
            $b->is_sale_only     = $items->isNotEmpty() && $items->every(fn ($i) => ($i->type ?? 'sewa') === Equipment::TYPE_JUAL);
            $b->payment_status   = $latestPayment->status ?? null;
            $b->paid_amount      = $paidAmount;
            $b->penalty_total    = $penaltySum;
            $b->remaining_amount = max(0, $grandTotal - $paidAmount);
            return $b;
        });

        $stats = [
            'dipinjam' => $bookings->whereIn('status', ['ongoing', 'diambil'])->count(),
            'booking'  => $bookings->whereIn('status', ['pending', 'confirmed', 'menunggu_pembayaran', 'menunggu_verifikasi', 'dikonfirmasi'])->count(),
            'selesai'  => $bookings->whereIn('status', ['completed', 'selesai'])->count(),
        ];

        $waBaseUrl = $this->getAdminWhatsappUrl();

        return view('customer.dashboard', compact('user', 'riwayatSewa', 'stats', 'waBaseUrl'));
    }

    public function updateProfile(Request $request)
    {
        $user = Auth::user();

        $request->validate([
            'name'     => ['required', 'string', 'max:255'],
            'no_hp'    => ['required', 'string', 'max:20'],
            'password' => ['nullable', 'string', 'min:6', 'confirmed'],
        ], [
            'name.required'      => 'Nama lengkap wajib diisi.',
            'no_hp.required'     => 'Nomor WhatsApp/HP wajib diisi.',
            'password.min'       => 'Password baru minimal 6 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
        ]);

        $user->name  = $request->name;
        $user->no_hp = $request->no_hp;

        if ($request->filled('password')) {
            $user->password = Hash::make($request->password);
        }

        $user->save();

        return back()->with('success', 'Profil berhasil diperbarui.');
    }

    /**
     * Menghitung sisa stok aktual alat berdasarkan stok total dikurangi pesanan aktif.
     */
    private function resolveEquipmentByItem(string $nama, ?string $key = null): ?Equipment
    {
        $equipment = Equipment::where('is_active', true)->where('name', $nama)->first();
        if ($equipment) {
            return $equipment;
        }

        if ($key) {
            $allActive = Equipment::where('is_active', true)->get();
            $matched = $allActive->first(fn (Equipment $eq) => Str::slug($eq->name) === $key);
            if ($matched) {
                return $matched;
            }
        }

        return Equipment::where('is_active', true)
            ->where('name', 'like', '%' . $nama . '%')
            ->first();
    }

    /**
     * Menghitung sisa stok aktual alat yang tersedia untuk dimasukkan ke keranjang.
     */
    private function getAvailableStock(Equipment $equipment): int
    {
        $bookedQuantities = Equipment::activeBookedQuantities();
        $booked           = (int) ($bookedQuantities[$equipment->id] ?? 0);

        return max(0, (int) $equipment->stock_total - $booked);
    }

    /**
     * Membangun peta sisa stok aktual untuk setiap item di keranjang.
     */
    private function buildCartStockMap(array $keranjang): array
    {
        $bookedQuantities = Equipment::activeBookedQuantities();
        $allActive        = Equipment::where('is_active', true)->get()->keyBy(fn (Equipment $eq) => Str::slug($eq->name));
        $stockMap         = [];

        foreach ($keranjang as $key => $item) {
            $slugKey   = Str::slug($item['nama'] ?? (string) $key);
            $equipment = $allActive->get($slugKey) ?? $this->resolveEquipmentByItem((string) ($item['nama'] ?? ''), (string) $key);

            if ($equipment) {
                $booked         = (int) ($bookedQuantities[$equipment->id] ?? 0);
                $stockMap[$key] = max(0, (int) $equipment->stock_total - $booked);
            } else {
                $stockMap[$key] = 0;
            }
        }

        return $stockMap;
    }

    /**
     * Menampilkan halaman keranjang untuk pengunjung (guest) maupun pelanggan sebelum checkout.
     */
    public function guestCart()
    {
        if (Auth::check() && Auth::user()->role === 'pelanggan') {
            return redirect()->route('customer.booking');
        }

        $keranjang   = session()->get('keranjang', []);
        $stockMap    = $this->buildCartStockMap($keranjang);
        $operational = Setting::operationalInfo();

        return view('public.cart', compact('keranjang', 'stockMap', 'operational'));
    }

    public function booking(Request $request)
    {
        if ($request->filled('alat')) {
            $keranjang = session()->get('keranjang', []);
            $nama      = $request->query('alat');
            $equipment = $this->resolveEquipmentByItem((string) $nama);

            if (!$equipment) {
                return redirect()->route('customer.booking')
                    ->with('error', "Produk '{$nama}' tidak ditemukan atau sedang tidak tersedia.");
            }

            $availableStock = $this->getAvailableStock($equipment);
            $key            = Str::slug($equipment->name);
            $currentQty     = (int) ($keranjang[$key]['qty'] ?? 0);
            $nextQty        = $currentQty + 1;

            if ($availableStock <= 0) {
                return redirect()->route('customer.booking')
                    ->with('error', "Stok {$equipment->name} saat ini sedang habis.");
            }

            if ($nextQty > $availableStock) {
                return redirect()->route('customer.booking')
                    ->with('error', "Stok {$equipment->name} hanya tersedia {$availableStock} unit.");
            }

            $harga = (int) $equipment->price_per_day;
            $tipe  = $equipment->isSaleOnly()
                ? Equipment::TYPE_JUAL
                : $this->normalizeItemType((string) $request->query('tipe', 'sewa'));
            $foto  = $request->query('foto', $equipment->photo ?: 'images/category/tenda.jpg');

            if (isset($keranjang[$key])) {
                $keranjang[$key]['qty']   = $nextQty;
                $keranjang[$key]['harga'] = $harga;
            } else {
                $keranjang[$key] = [
                    'nama'  => $equipment->name,
                    'harga' => $harga,
                    'tipe'  => $tipe,
                    'qty'   => 1,
                    'foto'  => $foto,
                ];
            }

            session()->put('keranjang', $keranjang);

            return redirect()->route('customer.booking')->with('success', $equipment->name . ' ditambahkan ke keranjang.');
        }

        $user        = Auth::user();
        $keranjang   = session()->get('keranjang', []);
        $stockMap    = $this->buildCartStockMap($keranjang);
        $operational = Setting::operationalInfo();

        return view('customer.booking', compact('user', 'keranjang', 'stockMap', 'operational'));
    }

    public function syncKeranjang(Request $request)
    {
        $request->validate([
            'key'   => ['required', 'string'],
            'alat'  => ['required', 'string'],
            'harga' => ['required', 'integer', 'min:0'],
            'tipe'  => ['required', 'in:sewa,jual,beli'],
            'qty'   => ['required', 'integer', 'min:0'],
            'foto'  => ['nullable', 'string'],
        ]);

        $keranjang = session()->get('keranjang', []);
        $qty       = (int) $request->qty;

        $equipment = $this->resolveEquipmentByItem((string) $request->alat, (string) $request->key);
        $key       = $equipment ? Str::slug($equipment->name) : $request->key;

        if ($qty <= 0) {
            unset($keranjang[$key], $keranjang[$request->key]);
        } else {
            if (!$equipment) {
                return response()->json([
                    'status'  => 'error',
                    'message' => "Produk '{$request->alat}' tidak ditemukan atau sedang tidak aktif.",
                ], 422);
            }

            $availableStock = $this->getAvailableStock($equipment);

            if ($availableStock <= 0) {
                return response()->json([
                    'status'          => 'error',
                    'message'         => "Stok {$equipment->name} saat ini sedang habis.",
                    'available_stock' => 0,
                    'max_qty'         => 0,
                ], 422);
            }

            if ($qty > $availableStock) {
                return response()->json([
                    'status'          => 'error',
                    'message'         => "Stok {$equipment->name} hanya tersedia {$availableStock} unit.",
                    'available_stock' => $availableStock,
                    'max_qty'         => $availableStock,
                ], 422);
            }

            $tipe = $equipment->isSaleOnly()
                ? Equipment::TYPE_JUAL
                : $this->normalizeItemType((string) $request->tipe);

            $keranjang[$key] = [
                'nama'  => $equipment->name,
                'harga' => (int) $equipment->price_per_day,
                'tipe'  => $tipe,
                'qty'   => $qty,
                'foto'  => $request->foto ?? ($equipment->photo ?: 'images/category/tenda.jpg'),
            ];
        }

        session()->put('keranjang', $keranjang);

        $totalItem  = collect($keranjang)->sum('qty');
        $totalHarga = collect($keranjang)->sum(fn ($item) => $item['harga'] * $item['qty']);

        return response()->json([
            'status'      => 'ok',
            'total_item'  => $totalItem,
            'total_harga' => $totalHarga,
        ]);
    }

    public function tambahKeranjang(Request $request)
    {
        $request->validate([
            'alat'  => ['required', 'string'],
            'harga' => ['required', 'integer', 'min:0'],
            'tipe'  => ['required', 'in:sewa,jual,beli'],
            'qty'   => ['required', 'integer', 'min:1'],
            'foto'  => ['nullable', 'string'],
        ]);

        $equipment = $this->resolveEquipmentByItem((string) $request->alat);
        if (!$equipment) {
            return back()->with('error', "Produk '{$request->alat}' tidak ditemukan atau sedang tidak tersedia.");
        }

        $availableStock = $this->getAvailableStock($equipment);
        $keranjang      = session()->get('keranjang', []);
        $key            = Str::slug($equipment->name);
        $currentQty     = (int) ($keranjang[$key]['qty'] ?? 0);
        $requestedQty   = $currentQty + (int) $request->qty;

        if ($availableStock <= 0 || $requestedQty > $availableStock) {
            $msg = $availableStock > 0
                ? "Stok {$equipment->name} hanya tersedia {$availableStock} unit."
                : "Stok {$equipment->name} saat ini sedang habis.";

            return back()->with('error', $msg);
        }

        $tipe = $equipment->isSaleOnly()
            ? Equipment::TYPE_JUAL
            : $this->normalizeItemType((string) $request->tipe);

        if (isset($keranjang[$key])) {
            $keranjang[$key]['qty']   = $requestedQty;
            $keranjang[$key]['harga'] = (int) $equipment->price_per_day;
        } else {
            $keranjang[$key] = [
                'nama'  => $equipment->name,
                'harga' => (int) $equipment->price_per_day,
                'tipe'  => $tipe,
                'qty'   => (int) $request->qty,
                'foto'  => $request->foto ?? ($equipment->photo ?: 'images/category/tenda.jpg'),
            ];
        }

        session()->put('keranjang', $keranjang);

        $previous = url()->previous();
        if (str_contains($previous, '/booking')) {
            return redirect()->route('customer.booking')
                ->with('success', $request->qty . 'x ' . $equipment->name . ' berhasil ditambahkan.');
        }

        return redirect()->to(route('home') . '#katalog')
            ->with('success', $request->qty . 'x ' . $equipment->name . ' masuk keranjang.');
    }

    public function hapusKeranjang(string $key)
    {
        $keranjang = session()->get('keranjang', []);

        if (isset($keranjang[$key])) {
            unset($keranjang[$key]);
            session()->put('keranjang', $keranjang);
        }

        if (!Auth::check() || Auth::user()->role !== 'pelanggan') {
            return redirect()->route('cart.index')->with('success', 'Item dihapus dari keranjang.');
        }

        return redirect()->route('customer.booking')->with('success', 'Item dihapus dari keranjang.');
    }

    /**
     * Memproses checkout keranjang pelanggan menjadi data booking di database.
     * - Memisahkan validasi & kalkulasi antara item Sewa (per blok 24 jam) vs Beli Putus (1x bayar).
     * - Menyimpan janji jam pengambilan (Jam Ambil: HH:ii) ke kolom notes sebagai acuan batas 24 jam.
     * - Menerapkan perlindungan anti-spam (maks. 2 pesanan pending & maks. 3 pembatalan per hari).
     */
    public function storeBooking(Request $request)
    {
        $keranjang = session()->get('keranjang', []);

        if (empty($keranjang)) {
            return redirect()->route('customer.booking')
                ->withErrors(['keranjang' => 'Keranjang masih kosong. Pilih alat terlebih dahulu.']);
        }

        // Cek apakah keranjang memuat minimal 1 item sewa (bukan murni beli putus)
        $adaItemSewa = collect($keranjang)->contains(
            fn ($item) => $this->normalizeItemType((string) ($item['tipe'] ?? 'sewa')) === Equipment::TYPE_SEWA
        );

        if ($adaItemSewa) {
            $request->validate([
                'tanggal_sewa'    => ['required', 'date', 'after_or_equal:today'],
                'tanggal_kembali' => ['required', 'date', 'after:tanggal_sewa'],
                'jam_sewa'        => ['required', 'date_format:H:i'],
                'jaminan'         => ['required', 'string', 'max:100'],
                'catatan'         => ['nullable', 'string', 'max:500'],
            ], [
                'tanggal_sewa.after_or_equal' => 'Tanggal ambil tidak boleh sebelum hari ini.',
                'tanggal_kembali.after'       => 'Tanggal kembali minimal 1 hari setelah tanggal ambil.',
                'jam_sewa.required'           => 'Janji jam pengambilan wajib diisi.',
                'jam_sewa.date_format'        => 'Format jam pengambilan harus HH:MM (contoh: 09:00).',
            ]);

            $startDate = Carbon::parse($request->tanggal_sewa)->toDateString();
            $endDate   = Carbon::parse($request->tanggal_kembali)->toDateString();
            $jamSewa   = (string) $request->input('jam_sewa', '09:00');
            // Hitung durasi berdasarkan selisih blok 24 jam penuh (aman untuk durasi 1, 8, hingga 30+ hari)
            $startAt     = Carbon::parse($startDate . ' ' . $jamSewa);
            $endAt       = Carbon::parse($endDate . ' ' . $jamSewa);
            $diffMinutes = max(1440, $startAt->diffInMinutes($endAt, false));
            $totalDays   = max(1, (int) ceil($diffMinutes / 1440));
            $jaminan     = $request->jaminan;
        } else {
            $request->validate([
                'tanggal_sewa' => ['nullable', 'date', 'after_or_equal:today'],
                'jam_sewa'     => ['nullable', 'date_format:H:i'],
                'catatan'      => ['nullable', 'string', 'max:500'],
            ], [
                'jam_sewa.date_format' => 'Format jam pengambilan harus HH:MM (contoh: 09:00).',
            ]);

            $startDate = $request->filled('tanggal_sewa')
                ? Carbon::parse($request->tanggal_sewa)->toDateString()
                : now()->toDateString();
            $endDate   = Carbon::parse($startDate)->addDay()->toDateString();
            $jamSewa   = (string) ($request->input('jam_sewa') ?: '09:00');
            $totalDays = 1;
            $jaminan   = 'Pembelian Item (Sale Only)';
        }

        $user = Auth::user();

        $activePendingCount = DB::table('bookings')
            ->where('user_id', $user->id)
            ->whereIn('status', ['pending', 'menunggu_pembayaran', 'menunggu_verifikasi'])
            ->count();

        if ($activePendingCount >= 2) {
            return back()->withInput()->with(
                'error',
                'Anda masih memiliki 2 pesanan yang menunggu pembayaran/verifikasi. Selesaikan atau batalkan pesanan sebelumnya terlebih dahulu.'
            );
        }

        $cancelledTodayCount = DB::table('bookings')
            ->where('user_id', $user->id)
            ->whereIn('status', ['cancelled', 'dibatalkan'])
            ->where('updated_at', '>=', now()->startOfDay())
            ->count();

        if ($cancelledTodayCount >= 3) {
            return back()->withInput()->with(
                'error',
                "Akun Anda sementara dibatasi karena sudah membatalkan pesanan {$cancelledTodayCount} kali hari ini. Silakan hubungi Admin/Kasir via WhatsApp untuk pemesanan lebih lanjut."
            );
        }

        $bookingId = DB::transaction(function () use ($keranjang, $user, $startDate, $endDate, $jamSewa, $totalDays, $jaminan, $request) {
            $preparedItems = [];
            $totalPrice    = 0;

            foreach ($keranjang as $item) {
                $equipment = Equipment::where('name', $item['nama'])->lockForUpdate()->first()
                    ?? Equipment::where('name', 'like', '%' . $item['nama'] . '%')->lockForUpdate()->first();

                if (!$equipment) {
                    throw ValidationException::withMessages([
                        'keranjang' => "Alat '{$item['nama']}' belum tersedia di tabel inventaris database.",
                    ]);
                }

                $qty  = max(1, (int) $item['qty']);
                $tipe = $equipment->isSaleOnly()
                    ? Equipment::TYPE_JUAL
                    : $this->normalizeItemType((string) ($item['tipe'] ?? Equipment::TYPE_SEWA));

                if ($tipe === Equipment::TYPE_JUAL) {
                    $bookedQty = DB::table('booking_items')
                        ->join('bookings', 'booking_items.booking_id', '=', 'bookings.id')
                        ->where('booking_items.equipment_id', $equipment->id)
                        ->whereNotIn('bookings.status', Equipment::CANCELLED_BOOKING_STATUSES)
                        ->sum('booking_items.qty');
                } else {
                    $bookedQty = DB::table('booking_items')
                        ->join('bookings', 'booking_items.booking_id', '=', 'bookings.id')
                        ->where('booking_items.equipment_id', $equipment->id)
                        ->whereIn('bookings.status', Equipment::ACTIVE_BOOKING_STATUSES)
                        ->where('bookings.start_date', '<', $endDate)
                        ->where('bookings.end_date', '>', $startDate)
                        ->sum('booking_items.qty');
                }

                $sisaStok = max(0, (int) $equipment->stock_total - (int) $bookedQty);

                if ($qty > $sisaStok) {
                    $labelKondisi = $tipe === Equipment::TYPE_JUAL ? 'saat ini' : 'pada tanggal tersebut';
                    throw ValidationException::withMessages([
                        'keranjang' => "Stok {$equipment->name} tidak mencukupi {$labelKondisi} (tersisa {$sisaStok} unit).",
                    ]);
                }

                $hargaSatuan = (int) ($equipment->price_per_day ?: $item['harga']);
                $subtotal    = $tipe === Equipment::TYPE_JUAL
                    ? ($hargaSatuan * $qty)
                    : ($hargaSatuan * $qty * $totalDays);

                $totalPrice += $subtotal;

                $preparedItems[] = [
                    'equipment_id'  => $equipment->id,
                    'type'          => $tipe,
                    'qty'           => $qty,
                    'price_per_day' => $hargaSatuan,
                    'subtotal'      => $subtotal,
                ];
            }

            $code = 'WB-' . now()->format('Ymd') . '-' . strtoupper(Str::random(4));

            // Gabungkan jam ambil, jaminan, dan catatan tambahan ke kolom notes tanpa mengubah migrasi
            $noteParts = [
                'Jam Ambil: ' . $jamSewa,
                'Jaminan: ' . $jaminan,
            ];
            if ($request->filled('catatan')) {
                $noteParts[] = 'Catatan: ' . trim($request->catatan);
            }
            $notes = implode(' | ', $noteParts);

            $id = DB::table('bookings')->insertGetId([
                'code'        => $code,
                'user_id'     => $user->id,
                'start_date'  => $startDate,
                'end_date'    => $endDate,
                'total_days'  => $totalDays,
                'total_price' => $totalPrice,
                'status'      => 'pending',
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

            return $id;
        });

        session()->forget('keranjang');

        return redirect()->route('customer.booking.show', $bookingId)
            ->with('success', 'Pesanan berhasil dibuat! Silakan unggah bukti pembayaran untuk diverifikasi Kasir.');
    }

    public function showBooking(int $id)
    {
        $user    = Auth::user();
        $booking = $this->findOwnedBookingOrFail($id);

        $items = DB::table('booking_items')
            ->join('equipment', 'booking_items.equipment_id', '=', 'equipment.id')
            ->where('booking_items.booking_id', $booking->id)
            ->select(
                'booking_items.*',
                'equipment.name as equipment_name',
                'equipment.photo as equipment_photo'
            )
            ->get();

        $payments = DB::table('payments')
            ->where('booking_id', $booking->id)
            ->orderByDesc('id')
            ->get();

        $penalties = DB::table('penalties')
            ->where('booking_id', $booking->id)
            ->orderBy('id')
            ->get();

        $totalPaid        = (int) $payments->whereIn('status', ['valid', 'verified'])->sum('amount');
        $pendingPaid      = (int) $payments->whereIn('status', ['pending', 'menunggu'])->sum('amount');
        $totalPenalty     = (int) $penalties->sum('amount');
        $grandTotal       = (int) $booking->total_price + $totalPenalty;
        $remainingAmount  = max(0, $grandTotal - $totalPaid);
        $estimatedAfterPending = max(0, $remainingAmount - $pendingPaid);

        $paymentSummary = $this->resolvePaymentSummary($payments, (string) $booking->status, $grandTotal);
        $waBaseUrl      = $this->getAdminWhatsappUrl();
        $accounts       = Setting::paymentAccounts();
        $qris           = Setting::qrisInfo();
        $operational    = Setting::operationalInfo();

        return view('customer.booking-detail', compact(
            'user',
            'booking',
            'items',
            'payments',
            'penalties',
            'paymentSummary',
            'totalPaid',
            'pendingPaid',
            'totalPenalty',
            'grandTotal',
            'remainingAmount',
            'estimatedAfterPending',
            'waBaseUrl',
            'accounts',
            'qris',
            'operational'
        ));
    }

    public function uploadPayment(Request $request, int $id)
    {
        $booking = $this->findOwnedBookingOrFail($id);

        if (in_array($booking->status, ['cancelled', 'dibatalkan'], true)) {
            return back()->with('error', 'Pesanan ini sudah dibatalkan sehingga tidak dapat menerima bukti pembayaran.');
        }

        $verifiedPaid = (int) DB::table('payments')
            ->where('booking_id', $booking->id)
            ->whereIn('status', ['valid', 'verified'])
            ->sum('amount');

        if ($verifiedPaid > 0) {
            return back()->with('error', 'DP untuk pesanan ini sudah terverifikasi. Pelunasan sisa tagihan dilakukan langsung di basecamp dan dikonfirmasi oleh Kasir agar tercatat di sistem.');
        }

        $hasPending = DB::table('payments')
            ->where('booking_id', $booking->id)
            ->whereIn('status', ['pending', 'menunggu'])
            ->exists();

        if ($hasPending) {
            return back()->with('error', 'Masih ada bukti pembayaran yang menunggu verifikasi Kasir. Gunakan tombol Edit atau Hapus pada riwayat upload jika ingin memperbaikinya.');
        }

        $remaining = $this->calculateBookingRemaining($booking);
        if ($remaining <= 0) {
            return back()->with('error', 'Tagihan pesanan ini sudah Lunas.');
        }

        $request->validate([
            'amount' => ['required', 'integer', 'min:1000', 'max:' . $remaining],
            'proof'  => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'note'   => ['nullable', 'string', 'max:255'],
        ], [
            'amount.required' => 'Nominal transfer wajib diisi.',
            'amount.max'      => 'Nominal transfer tidak boleh melebihi sisa tagihan (Rp ' . number_format($remaining, 0, ',', '.') . ').',
            'proof.required'  => 'Foto bukti pembayaran wajib diunggah.',
            'proof.image'     => 'File bukti bayar harus berupa gambar (JPG/PNG/WEBP).',
            'proof.max'       => 'Ukuran foto maksimal 2 MB.',
        ]);

        $path = $request->file('proof')->store('payments', 'public');

        DB::table('payments')->insert([
            'booking_id' => $booking->id,
            'amount'     => (int) $request->amount,
            'proof_path' => 'storage/' . $path,
            'status'     => 'pending',
            'note'       => $request->note,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return redirect()->route('customer.booking.show', $booking->id)
            ->with('success', 'Bukti pembayaran berhasil diunggah. Menunggu verifikasi Kasir.');
    }

    public function updatePayment(Request $request, int $id, int $paymentId)
    {
        $booking = $this->findOwnedBookingOrFail($id);
        $payment = DB::table('payments')
            ->where('id', $paymentId)
            ->where('booking_id', $booking->id)
            ->first();

        abort_if(!$payment, 404);

        if (!in_array($payment->status, ['pending', 'menunggu'], true)) {
            return back()->with('error', 'Bukti pembayaran yang sudah diverifikasi atau ditolak tidak dapat diubah.');
        }

        $remaining = $this->calculateBookingRemaining($booking);
        if ($remaining <= 0) {
            return back()->with('error', 'Tagihan pesanan ini sudah Lunas.');
        }

        $validated = $request->validate([
            'amount' => ['required', 'integer', 'min:1000', 'max:' . $remaining],
            'proof'  => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'note'   => ['nullable', 'string', 'max:255'],
        ], [
            'amount.required' => 'Nominal transfer wajib diisi.',
            'amount.max'      => 'Nominal transfer tidak boleh melebihi sisa tagihan (Rp ' . number_format($remaining, 0, ',', '.') . ').',
            'proof.image'     => 'File bukti bayar harus berupa gambar (JPG/PNG/WEBP).',
            'proof.max'       => 'Ukuran foto maksimal 2 MB.',
        ]);

        $proofPath = $payment->proof_path;
        if ($request->hasFile('proof')) {
            if (!empty($proofPath) && Str::startsWith($proofPath, 'storage/')) {
                Storage::disk('public')->delete(Str::after($proofPath, 'storage/'));
            }
            $proofPath = 'storage/' . $request->file('proof')->store('payments', 'public');
        }

        DB::table('payments')
            ->where('id', $payment->id)
            ->update([
                'amount'     => (int) $validated['amount'],
                'proof_path' => $proofPath,
                'note'       => $validated['note'] ?? null,
                'updated_at' => now(),
            ]);

        return redirect()->route('customer.booking.show', $booking->id)
            ->with('success', 'Bukti pembayaran yang menunggu verifikasi berhasil diperbarui.');
    }

    public function deletePayment(int $id, int $paymentId)
    {
        $booking = $this->findOwnedBookingOrFail($id);
        $payment = DB::table('payments')
            ->where('id', $paymentId)
            ->where('booking_id', $booking->id)
            ->first();

        abort_if(!$payment, 404);

        if (!in_array($payment->status, ['pending', 'menunggu'], true)) {
            return back()->with('error', 'Hanya bukti pembayaran berstatus Menunggu Verifikasi yang dapat dihapus.');
        }

        if (!empty($payment->proof_path) && Str::startsWith($payment->proof_path, 'storage/')) {
            Storage::disk('public')->delete(Str::after($payment->proof_path, 'storage/'));
        }

        DB::table('payments')->where('id', $payment->id)->delete();

        return redirect()->route('customer.booking.show', $booking->id)
            ->with('success', 'Bukti pembayaran berhasil dihapus. Kamu dapat mengunggah bukti baru atau mengubah pesanan.');
    }

    private function calculateBookingRemaining(object $booking): int
    {
        $verifiedPaid = (int) DB::table('payments')
            ->where('booking_id', $booking->id)
            ->whereIn('status', ['valid', 'verified'])
            ->sum('amount');

        $penaltyTotal = (int) DB::table('penalties')
            ->where('booking_id', $booking->id)
            ->sum('amount');

        return max(0, ((int) $booking->total_price + $penaltyTotal) - $verifiedPaid);
    }

    public function cancelBooking(Request $request, int $id)
    {
        $booking = $this->findOwnedBookingOrFail($id);

        $pendingStatuses   = ['pending', 'menunggu_pembayaran', 'menunggu_verifikasi'];
        $confirmedStatuses = ['confirmed', 'dikonfirmasi'];
        $activePayStatuses = ['pending', 'menunggu', 'valid', 'verified'];

        $hasActivePayment = DB::table('payments')
            ->where('booking_id', $booking->id)
            ->whereIn('status', $activePayStatuses)
            ->exists();

        if (in_array($booking->status, $confirmedStatuses, true) || $hasActivePayment) {
            return back()->with('error', 'Pesanan yang sudah memiliki bukti pembayaran atau sudah dikonfirmasi tidak dapat dibatalkan sepihak. Silakan gunakan tombol Ajukan Batal / Hubungi Admin.');
        }

        if (!in_array($booking->status, $pendingStatuses, true)) {
            return back()->with('error', 'Pesanan dengan status saat ini tidak dapat dibatalkan.');
        }

        $validated = $request->validate([
            'alasan' => ['nullable', 'string', 'max:300'],
        ], [
            'alasan.max' => 'Alasan pembatalan maksimal 300 karakter.',
        ]);

        $alasan = trim((string) ($validated['alasan'] ?? ''));

        $cancelled = DB::transaction(function () use ($booking, $pendingStatuses, $activePayStatuses, $alasan) {
            $locked = DB::table('bookings')
                ->where('id', $booking->id)
                ->lockForUpdate()
                ->first();

            $paymentUploaded = DB::table('payments')
                ->where('booking_id', $booking->id)
                ->whereIn('status', $activePayStatuses)
                ->exists();

            if (!$locked || !in_array($locked->status, $pendingStatuses, true) || $paymentUploaded) {
                return false;
            }

            $cancelNote = '[Dibatalkan oleh pelanggan - ' . now()->format('d/m/Y H:i') . ']'
                . ($alasan !== '' ? ': ' . $alasan : '');
            $updatedNotes = $locked->notes ? ($locked->notes . ' | ' . $cancelNote) : $cancelNote;

            DB::table('bookings')
                ->where('id', $locked->id)
                ->update([
                    'status'     => 'cancelled',
                    'notes'      => $updatedNotes,
                    'updated_at' => now(),
                ]);

            return true;
        });

        if (!$cancelled) {
            return back()->with('error', 'Status pesanan berubah dan tidak lagi dapat dibatalkan.');
        }

        $cancelledTodayCount = DB::table('bookings')
            ->where('user_id', $booking->user_id)
            ->whereIn('status', ['cancelled', 'dibatalkan'])
            ->where('updated_at', '>=', now()->startOfDay())
            ->count();

        if ($cancelledTodayCount >= 3) {
            return back()->with(
                'error',
                "Pesanan {$booking->code} dibatalkan. Peringatan: Anda sudah membatalkan {$cancelledTodayCount} kali hari ini sehingga pemesanan mandiri dibatasi sementara hingga besok. Hubungi Admin/Kasir jika butuh bantuan."
            );
        }

        if ($cancelledTodayCount === 2) {
            return back()->with(
                'success',
                "Pesanan {$booking->code} berhasil dibatalkan. Perhatian: Anda sudah 2 kali membatalkan pesanan hari ini (batas maksimal 3 kali/hari)."
            );
        }

        return back()->with('success', "Pesanan {$booking->code} berhasil dibatalkan dan kuota stok alat telah dikembalikan.");
    }

    public function requestCancellation(Request $request, int $id)
    {
        $booking = $this->findOwnedBookingOrFail($id);

        $isConfirmed = in_array($booking->status, ['confirmed', 'dikonfirmasi'], true);
        $isPending   = in_array($booking->status, ['pending', 'menunggu_pembayaran', 'menunggu_verifikasi'], true);
        $hasPayment  = $this->hasActivePayment($booking->id);

        if (!$isConfirmed && !($isPending && $hasPayment)) {
            return back()->with('error', 'Pengajuan pembatalan resmi hanya berlaku untuk pesanan yang sudah mengunggah bukti bayar atau sudah terkonfirmasi.');
        }

        $validated = $request->validate([
            'alasan' => ['required', 'string', 'max:300'],
        ], [
            'alasan.required' => 'Mohon isi alasan pengajuan pembatalan.',
            'alasan.max'      => 'Alasan pengajuan pembatalan maksimal 300 karakter.',
        ]);

        $alasan = trim($validated['alasan']);
        $reqNote = '[Pengajuan Batal Pelanggan - ' . now()->format('d/m/Y H:i') . ']: ' . $alasan;
        $updatedNotes = $booking->notes ? ($booking->notes . ' | ' . $reqNote) : $reqNote;

        DB::table('bookings')
            ->where('id', $booking->id)
            ->update([
                'notes'      => $updatedNotes,
                'updated_at' => now(),
            ]);

        return back()->with('success', "Pengajuan pembatalan untuk pesanan {$booking->code} telah dikirim. Silakan hubungi Admin/Kasir via WhatsApp untuk proses refund resmi.");
    }

    public function chooseCashSettlement(int $id)
    {
        $booking = $this->findOwnedBookingOrFail($id);

        return redirect()->route('customer.booking.show', $booking->id)
            ->with('success', 'Pelunasan sisa tagihan dilakukan langsung di basecamp dan akan dikonfirmasi oleh Kasir saat transaksi.');
    }

    public function editBooking(int $id)
    {
        $user    = Auth::user();
        $booking = $this->findOwnedBookingOrFail($id);

        if (!$this->canSelfEditBooking($booking)) {
            return redirect()->route('customer.booking.show', $booking->id)
                ->with('error', 'Pesanan yang sudah mengunggah bukti bayar atau sudah diproses tidak dapat diubah langsung.');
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

        [$jaminanValue, $catatanValue, $jamSewaValue] = $this->parseBookingNotes((string) ($booking->notes ?? ''));
        $operational = Setting::operationalInfo();

        return view('customer.booking-edit', compact(
            'user',
            'booking',
            'equipments',
            'currentQtyMap',
            'jaminanValue',
            'catatanValue',
            'jamSewaValue',
            'operational'
        ));
    }

    /**
     * Memperbarui jadwal, jam pengambilan, jaminan, dan daftar unit pada pesanan berstatus Menunggu Pembayaran.
     */
    public function updateBooking(Request $request, int $id)
    {
        $booking = $this->findOwnedBookingOrFail($id);

        if (!$this->canSelfEditBooking($booking)) {
            return redirect()->route('customer.booking.show', $booking->id)
                ->with('error', 'Pesanan yang sudah mengunggah bukti bayar atau sudah diproses tidak dapat diubah langsung.');
        }

        $validated = $request->validate([
            'tanggal_sewa'    => ['required', 'date', 'after_or_equal:today'],
            'tanggal_kembali' => ['required', 'date', 'after:tanggal_sewa'],
            'jam_sewa'        => ['nullable', 'date_format:H:i'],
            'jaminan'         => ['required', 'string', 'max:100'],
            'catatan'         => ['nullable', 'string', 'max:500'],
            'items'           => ['required', 'array'],
            'items.*'         => ['nullable', 'integer', 'min:0'],
        ], [
            'tanggal_sewa.after_or_equal' => 'Tanggal ambil tidak boleh sebelum hari ini.',
            'tanggal_kembali.after'       => 'Tanggal kembali minimal 1 hari setelah tanggal ambil.',
            'jam_sewa.date_format'        => 'Format jam pengambilan harus HH:MM (contoh: 09:00).',
        ]);

        $selectedItems = collect($validated['items'])
            ->map(fn ($qty) => (int) $qty)
            ->filter(fn ($qty) => $qty > 0);

        if ($selectedItems->isEmpty()) {
            return back()->withInput()->with('error', 'Pilih minimal 1 unit alat untuk menyimpan perubahan pesanan.');
        }

        [, , $existingJamSewa] = $this->parseBookingNotes((string) ($booking->notes ?? ''));
        $jamSewa     = (string) ($validated['jam_sewa'] ?? $existingJamSewa ?: '09:00');
        $startDate   = Carbon::parse($validated['tanggal_sewa'])->toDateString();
        $endDate     = Carbon::parse($validated['tanggal_kembali'])->toDateString();
        // Hitung durasi sewa berbasis blok 24 jam penuh (mendukung durasi 8 hari atau lebih)
        $startAt     = Carbon::parse($startDate . ' ' . $jamSewa);
        $endAt       = Carbon::parse($endDate . ' ' . $jamSewa);
        $diffMinutes = max(1440, $startAt->diffInMinutes($endAt, false));
        $totalDays   = max(1, (int) ceil($diffMinutes / 1440));

        $noteParts = [
            'Jam Ambil: ' . $jamSewa,
            'Jaminan: ' . trim($validated['jaminan']),
        ];
        if (!empty($validated['catatan'])) {
            $noteParts[] = 'Catatan: ' . trim($validated['catatan']);
        }
        $notes = implode(' | ', $noteParts);

        DB::transaction(function () use ($booking, $selectedItems, $startDate, $endDate, $totalDays, $notes) {
            $locked = DB::table('bookings')->where('id', $booking->id)->lockForUpdate()->first();
            if (!$locked || !$this->canSelfEditBooking($locked)) {
                throw ValidationException::withMessages([
                    'items' => 'Status pesanan berubah sehingga tidak lagi dapat diedit.',
                ]);
            }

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

                $sisaStok = max(0, (int) $equipment->stock_total - (int) $bookedQty);

                if ($qty > $sisaStok) {
                    throw ValidationException::withMessages([
                        'items' => "Stok {$equipment->name} pada jadwal tersebut hanya tersisa {$sisaStok} unit.",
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

            DB::table('bookings')
                ->where('id', $booking->id)
                ->update([
                    'start_date'  => $startDate,
                    'end_date'    => $endDate,
                    'total_days'  => $totalDays,
                    'total_price' => $totalPrice,
                    'notes'       => $notes,
                    'updated_at'  => now(),
                ]);
        });

        return redirect()->route('customer.booking.show', $booking->id)
            ->with('success', "Pesanan {$booking->code} berhasil diperbarui tanpa memengaruhi batas pembatalan harian.");
    }

    private function normalizeItemType(string $rawType): string
    {
        return in_array(strtolower(trim($rawType)), [Equipment::TYPE_JUAL, 'beli'], true)
            ? Equipment::TYPE_JUAL
            : Equipment::TYPE_SEWA;
    }

    private function findOwnedBookingOrFail(int $id): object
    {
        $booking = DB::table('bookings')->where('id', $id)->first();
        abort_if(!$booking, 404);
        abort_if((int) $booking->user_id !== (int) Auth::id(), 403);

        return $booking;
    }

    private function hasActivePayment(int $bookingId): bool
    {
        return DB::table('payments')
            ->where('booking_id', $bookingId)
            ->whereIn('status', ['pending', 'menunggu', 'valid', 'verified'])
            ->exists();
    }

    private function canSelfEditBooking(object $booking): bool
    {
        $pendingStatuses = ['pending', 'menunggu_pembayaran', 'menunggu_verifikasi'];

        return in_array($booking->status, $pendingStatuses, true)
            && !$this->hasActivePayment((int) $booking->id);
    }

    /**
     * Memecah kolom bookings.notes terstruktur menjadi [jaminan, catatan, jam_ambil].
     */
    private function parseBookingNotes(string $notes): array
    {
        $jaminan = '';
        $catatan = '';
        $jamAmbil = '09:00';

        foreach (explode('|', $notes) as $part) {
            $trimmed = trim($part);
            if (Str::startsWith($trimmed, 'Jaminan:')) {
                $jaminan = trim(Str::after($trimmed, 'Jaminan:'));
            } elseif (Str::startsWith($trimmed, 'Catatan:')) {
                $catatan = trim(Str::after($trimmed, 'Catatan:'));
            } elseif (Str::startsWith($trimmed, 'Jam Ambil:')) {
                $parsedJam = trim(Str::after($trimmed, 'Jam Ambil:'));
                if (preg_match('/^\d{2}:\d{2}$/', $parsedJam)) {
                    $jamAmbil = $parsedJam;
                }
            }
        }

        return [$jaminan ?: 'KTP Asli', $catatan, $jamAmbil];
    }

    private function resolvePaymentSummary($payments, string $bookingStatus = '', int $grandTotal = 0): array
    {
        $paidAmount = (int) $payments->whereIn('status', ['valid', 'verified'])->sum('amount');
        $latest     = $payments->first();
        $hasPendingUpload = $latest && in_array($latest->status, ['pending', 'menunggu'], true);

        if ($paidAmount > 0) {
            if ($grandTotal > 0 && $paidAmount >= $grandTotal) {
                return [
                    'label' => 'Lunas',
                    'class' => 'bg-success bg-opacity-10 text-success',
                ];
            }

            if ($hasPendingUpload) {
                return [
                    'label' => 'DP Terverifikasi • Menunggu Cek Pelunasan',
                    'class' => 'bg-warning bg-opacity-10 text-warning-emphasis',
                ];
            }

            $sisa = max(0, $grandTotal - $paidAmount);
            return [
                'label' => $sisa > 0
                    ? 'DP Terverifikasi (Pelunasan di Tempat Rp ' . number_format($sisa, 0, ',', '.') . ')'
                    : 'Pembayaran Terverifikasi',
                'class' => 'bg-info bg-opacity-10 text-info-emphasis',
            ];
        }

        if (!$latest) {
            if (in_array($bookingStatus, ['cancelled', 'dibatalkan'], true)) {
                return [
                    'label' => 'Dibatalkan',
                    'class' => 'bg-danger bg-opacity-10 text-danger',
                ];
            }

            return [
                'label' => 'Belum Bayar',
                'class' => 'bg-secondary bg-opacity-10 text-secondary',
            ];
        }

        if (in_array($latest->status, ['ditolak', 'rejected'], true)) {
            return [
                'label' => 'Bukti Bayar Ditolak (Unggah Ulang)',
                'class' => 'bg-danger bg-opacity-10 text-danger',
            ];
        }

        return [
            'label' => 'Menunggu Cek Kasir',
            'class' => 'bg-warning bg-opacity-10 text-warning-emphasis',
        ];
    }

    private function getAdminWhatsappUrl(): string
    {
        return Setting::whatsappUrl();
    }
}
