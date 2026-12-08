<?php

namespace App\Http\Controllers;

use App\Models\Equipment;
use App\Models\Setting;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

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
                ->select('booking_items.booking_id', 'equipment.name', 'booking_items.qty')
                ->get()
                ->groupBy('booking_id');

        $paymentsByBooking = empty($bookingIds)
            ? collect()
            : DB::table('payments')
                ->whereIn('booking_id', $bookingIds)
                ->orderByDesc('id')
                ->get()
                ->groupBy('booking_id');

        $riwayatSewa = $bookings->map(function ($b) use ($itemsByBooking, $paymentsByBooking) {
            $items = $itemsByBooking->get($b->id, collect());
            $latestPayment = $paymentsByBooking->get($b->id, collect())->first();

            $b->ringkasan_alat = $items->map(fn ($i) => $i->name . ' (' . $i->qty . 'x)')->implode(', ');
            $b->payment_status = $latestPayment->status ?? null;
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

    public function booking(Request $request)
    {
        if ($request->filled('alat')) {
            $keranjang = session()->get('keranjang', []);
            $nama      = $request->query('alat');
            $harga     = (int) $request->query('harga', 0);
            $tipe      = $request->query('tipe', 'sewa');
            $foto      = $request->query('foto', 'images/category/tenda.jpg');
            $key       = Str::slug($nama);

            if (isset($keranjang[$key])) {
                $keranjang[$key]['qty'] += 1;
            } else {
                $keranjang[$key] = [
                    'nama'  => $nama,
                    'harga' => $harga,
                    'tipe'  => $tipe,
                    'qty'   => 1,
                    'foto'  => $foto,
                ];
            }

            session()->put('keranjang', $keranjang);

            return redirect()->route('customer.booking')->with('success', $nama . ' ditambahkan ke keranjang.');
        }

        $user      = Auth::user();
        $keranjang = session()->get('keranjang', []);

        return view('customer.booking', compact('user', 'keranjang'));
    }

    public function syncKeranjang(Request $request)
    {
        $request->validate([
            'key'   => ['required', 'string'],
            'alat'  => ['required', 'string'],
            'harga' => ['required', 'integer', 'min:0'],
            'tipe'  => ['required', 'in:sewa,beli'],
            'qty'   => ['required', 'integer', 'min:0', 'max:20'],
            'foto'  => ['nullable', 'string'],
        ]);

        $keranjang = session()->get('keranjang', []);
        $key       = $request->key;
        $qty       = (int) $request->qty;

        if ($qty <= 0) {
            unset($keranjang[$key]);
        } else {
            $keranjang[$key] = [
                'nama'  => $request->alat,
                'harga' => (int) $request->harga,
                'tipe'  => $request->tipe,
                'qty'   => $qty,
                'foto'  => $request->foto ?? 'images/category/tenda.jpg',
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
            'tipe'  => ['required', 'in:sewa,beli'],
            'qty'   => ['required', 'integer', 'min:1', 'max:20'],
            'foto'  => ['nullable', 'string'],
        ]);

        $keranjang = session()->get('keranjang', []);
        $key       = Str::slug($request->alat);

        if (isset($keranjang[$key])) {
            $keranjang[$key]['qty'] += (int) $request->qty;
        } else {
            $keranjang[$key] = [
                'nama'  => $request->alat,
                'harga' => (int) $request->harga,
                'tipe'  => $request->tipe,
                'qty'   => (int) $request->qty,
                'foto'  => $request->foto ?? 'images/category/tenda.jpg',
            ];
        }

        session()->put('keranjang', $keranjang);

        $previous = url()->previous();
        if (str_contains($previous, '/booking')) {
            return redirect()->route('customer.booking')
                ->with('success', $request->qty . '× ' . $request->alat . ' berhasil ditambahkan.');
        }

        return redirect()->to(route('home') . '#katalog')
            ->with('success', $request->qty . '× ' . $request->alat . ' masuk keranjang.');
    }

    public function hapusKeranjang(string $key)
    {
        $keranjang = session()->get('keranjang', []);

        if (isset($keranjang[$key])) {
            unset($keranjang[$key]);
            session()->put('keranjang', $keranjang);
        }

        return redirect()->route('customer.booking')->with('success', 'Item dihapus dari keranjang.');
    }

    public function storeBooking(Request $request)
    {
        $keranjang = session()->get('keranjang', []);

        if (empty($keranjang)) {
            return redirect()->route('customer.booking')
                ->withErrors(['keranjang' => 'Keranjang masih kosong. Pilih alat terlebih dahulu.']);
        }

        $adaItemSewa = collect($keranjang)->contains(fn ($item) => ($item['tipe'] ?? 'sewa') === 'sewa');

        if ($adaItemSewa) {
            $request->validate([
                'tanggal_sewa'    => ['required', 'date', 'after_or_equal:today'],
                'tanggal_kembali' => ['required', 'date', 'after:tanggal_sewa'],
                'jaminan'         => ['required', 'string', 'max:100'],
                'catatan'         => ['nullable', 'string', 'max:500'],
            ], [
                'tanggal_sewa.after_or_equal' => 'Tanggal ambil tidak boleh sebelum hari ini.',
                'tanggal_kembali.after'       => 'Tanggal kembali minimal 1 hari setelah tanggal ambil.',
            ]);

            $startDate = Carbon::parse($request->tanggal_sewa)->toDateString();
            $endDate   = Carbon::parse($request->tanggal_kembali)->toDateString();
            $totalDays = max(1, Carbon::parse($startDate)->diffInDays(Carbon::parse($endDate)));
            $jaminan   = $request->jaminan;
        } else {
            $request->validate([
                'catatan' => ['nullable', 'string', 'max:500'],
            ]);

            $startDate = now()->toDateString();
            $endDate   = now()->addDay()->toDateString();
            $totalDays = 1;
            $jaminan   = 'Pembelian Item';
        }

        $user = Auth::user();

        $bookingId = DB::transaction(function () use ($keranjang, $user, $startDate, $endDate, $totalDays, $jaminan, $request) {
            $preparedItems = [];
            $totalPrice    = 0;

            foreach ($keranjang as $item) {
                $equipment = Equipment::where('name', $item['nama'])->first()
                    ?? Equipment::where('name', 'like', '%' . $item['nama'] . '%')->first();

                if (!$equipment) {
                    throw ValidationException::withMessages([
                        'keranjang' => "Alat '{$item['nama']}' belum tersedia di tabel inventaris database.",
                    ]);
                }

                $qty  = max(1, (int) $item['qty']);
                $tipe = $item['tipe'] ?? 'sewa';

                // Cek ketersediaan stok pada rentang tanggal sewa
                $bookedQty = DB::table('booking_items')
                    ->join('bookings', 'booking_items.booking_id', '=', 'bookings.id')
                    ->where('booking_items.equipment_id', $equipment->id)
                    ->whereIn('bookings.status', [
                        'pending',
                        'confirmed',
                        'ongoing',
                        'menunggu_pembayaran',
                        'menunggu_verifikasi',
                        'dikonfirmasi',
                        'diambil',
                    ])
                    ->where('bookings.start_date', '<', $endDate)
                    ->where('bookings.end_date', '>', $startDate)
                    ->sum('booking_items.qty');

                $sisaStok = max(0, (int) $equipment->stock_total - (int) $bookedQty);

                if ($qty > $sisaStok) {
                    throw ValidationException::withMessages([
                        'keranjang' => "Stok {$equipment->name} tidak mencukupi pada tanggal tersebut (tersisa {$sisaStok} unit).",
                    ]);
                }

                $hargaSatuan = (int) ($equipment->price_per_day ?: $item['harga']);
                $subtotal    = $tipe === 'sewa'
                    ? ($hargaSatuan * $qty * $totalDays)
                    : ($hargaSatuan * $qty);

                $totalPrice += $subtotal;

                $preparedItems[] = [
                    'equipment_id'  => $equipment->id,
                    'qty'           => $qty,
                    'price_per_day' => $hargaSatuan,
                    'subtotal'      => $subtotal,
                ];
            }

            $code = 'WB-' . now()->format('Ymd') . '-' . strtoupper(Str::random(4));

            $notes = 'Jaminan: ' . $jaminan;
            if ($request->filled('catatan')) {
                $notes .= ' | Catatan: ' . trim($request->catatan);
            }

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

        $paymentSummary = $this->resolvePaymentSummary($payments, (string) $booking->status);
        $waBaseUrl      = $this->getAdminWhatsappUrl();

        return view('customer.booking-detail', compact(
            'user',
            'booking',
            'items',
            'payments',
            'paymentSummary',
            'waBaseUrl'
        ));
    }

    public function uploadPayment(Request $request, int $id)
    {
        $booking = $this->findOwnedBookingOrFail($id);

        if (in_array($booking->status, ['cancelled', 'dibatalkan', 'completed', 'selesai'], true)) {
            return back()->with('error', 'Pesanan ini sudah selesai atau dibatalkan sehingga tidak dapat menerima bukti pembayaran.');
        }

        $request->validate([
            'amount' => ['required', 'integer', 'min:1000'],
            'proof'  => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'note'   => ['nullable', 'string', 'max:255'],
        ], [
            'amount.required' => 'Nominal transfer wajib diisi.',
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

    public function cancelBooking(Request $request, int $id)
    {
        $booking = $this->findOwnedBookingOrFail($id);

        $pendingStatuses   = ['pending', 'menunggu_pembayaran', 'menunggu_verifikasi'];
        $confirmedStatuses = ['confirmed', 'dikonfirmasi'];

        if (in_array($booking->status, $confirmedStatuses, true)) {
            return back()->with('error', 'Pesanan yang sudah dikonfirmasi tidak dapat dibatalkan sepihak. Silakan gunakan tombol Ajukan Batal / Hubungi Admin.');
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

        $cancelled = DB::transaction(function () use ($booking, $pendingStatuses, $alasan) {
            $locked = DB::table('bookings')
                ->where('id', $booking->id)
                ->lockForUpdate()
                ->first();

            if (!$locked || !in_array($locked->status, $pendingStatuses, true)) {
                return false;
            }

            $cancelNote = '[Dibatalkan oleh pelanggan - ' . now()->format('d/m/Y H:i') . ']'
                . ($alasan !== '' ? ': ' . $alasan : '');
            $updatedNotes = $locked->notes ? ($locked->notes . ' | ' . $cancelNote) : $cancelNote;

            // Stok alat dihitung dinamis berdasarkan booking berstatus aktif (pending/confirmed/ongoing),
            // sehingga mengubah status ke cancelled otomatis mengembalikan kuota stok yang tertahan.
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

        return back()->with('success', "Pesanan {$booking->code} berhasil dibatalkan dan kuota stok alat telah dikembalikan.");
    }

    public function requestCancellation(Request $request, int $id)
    {
        $booking = $this->findOwnedBookingOrFail($id);

        if (!in_array($booking->status, ['confirmed', 'dikonfirmasi'], true)) {
            return back()->with('error', 'Pengajuan pembatalan resmi hanya berlaku untuk pesanan yang sudah terkonfirmasi.');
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

    private function findOwnedBookingOrFail(int $id): object
    {
        $booking = DB::table('bookings')->where('id', $id)->first();
        abort_if(!$booking, 404);
        abort_if((int) $booking->user_id !== (int) Auth::id(), 403);

        return $booking;
    }

    private function resolvePaymentSummary($payments, string $bookingStatus = ''): array
    {
        if ($payments->contains(fn ($p) => in_array($p->status, ['valid', 'verified'], true))) {
            return [
                'label' => 'Pembayaran Terverifikasi',
                'class' => 'bg-success bg-opacity-10 text-success',
            ];
        }

        $latest = $payments->first();
        if (!$latest) {
            if (in_array($bookingStatus, ['cancelled', 'dibatalkan'], true)) {
                return [
                    'label' => 'Dibatalkan',
                    'class' => 'bg-danger bg-opacity-10 text-danger',
                ];
            }

            return [
                'label' => 'Belum Upload Bukti Bayar',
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
            'label' => 'Menunggu Verifikasi Kasir',
            'class' => 'bg-warning bg-opacity-10 text-warning-emphasis',
        ];
    }

    private function getAdminWhatsappUrl(): string
    {
        $raw = (string) Setting::get('whatsapp', '6281234567890');
        $digits = preg_replace('/\D+/', '', $raw) ?: '6281234567890';
        if (str_starts_with($digits, '0')) {
            $digits = '62' . substr($digits, 1);
        }

        return 'https://wa.me/' . $digits;
    }
}