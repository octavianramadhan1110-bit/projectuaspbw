<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Equipment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * Mengelola data inventaris alat, tipe sewa/jual, stok gudang, dan status aktif katalog.
 */
class EquipmentController extends Controller
{
    /**
     * Tampilkan daftar inventaris alat beserta filter kategori dan stok siap real-time.
     */
    public function index(Request $request)
    {
        $categories       = Category::orderBy('name')->get();
        $bookedQuantities = Equipment::activeBookedQuantities();

        $query = Equipment::with('category')->latest();

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        if ($request->filled('q')) {
            $query->where('name', 'like', '%' . trim((string) $request->q) . '%');
        }

        $equipment = $query->get()->map(function (Equipment $item) use ($bookedQuantities) {
            $booked                = (int) ($bookedQuantities[$item->id] ?? 0);
            $item->booked_stock    = $booked;
            $item->available_stock = max(0, (int) $item->stock_total - $booked);

            return $item;
        });

        return view('admin.equipment.index', compact('equipment', 'categories'));
    }

    /**
     * Simpan data alat / item baru beserta upload foto opsional ke storage publik.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'category_id'   => 'required|exists:categories,id',
            'type'          => 'nullable|in:sewa,jual',
            'name'          => 'required|string|max:150',
            'description'   => 'nullable|string',
            'price_per_day' => 'required|integer|min:0',
            'stock_total'   => 'required|integer|min:0',
            'photo'         => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'is_active'     => 'nullable|boolean',
        ]);

        $photoPath = $request->hasFile('photo')
            ? $request->file('photo')->store('equipment', 'public')
            : null;

        Equipment::create([
            'category_id'   => $validated['category_id'],
            // Prioritaskan pilihan tipe dari Admin; fallback ke kategori 'beli' -> 'jual' atau default 'sewa'.
            'type'          => $validated['type'] ?? ((Category::find($validated['category_id'])?->slug === 'beli') ? 'jual' : 'sewa'),
            'name'          => trim($validated['name']),
            'description'   => $validated['description'] ?? null,
            'price_per_day' => $validated['price_per_day'],
            'stock_total'   => $validated['stock_total'],
            'photo'         => $photoPath,
            'is_active'     => $request->boolean('is_active', true),
        ]);

        return back()->with('success', 'Item baru berhasil ditambahkan ke inventaris.');
    }

    /**
     * Perbarui data alat / item dan ganti foto lama di storage jika diunggah ulang.
     */
    public function update(Request $request, Equipment $equipment)
    {
        $validated = $request->validate([
            'category_id'   => 'required|exists:categories,id',
            'type'          => 'nullable|in:sewa,jual',
            'name'          => 'required|string|max:150',
            'description'   => 'nullable|string',
            'price_per_day' => 'required|integer|min:0',
            'stock_total'   => 'required|integer|min:0',
            'photo'         => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ]);

        $photoPath = $equipment->photo;
        if ($request->hasFile('photo')) {
            if ($equipment->photo && !str_starts_with($equipment->photo, 'images/')) {
                Storage::disk('public')->delete($equipment->photo);
            }
            $photoPath = $request->file('photo')->store('equipment', 'public');
        }

        $equipment->update([
            'category_id'   => $validated['category_id'],
            // Prioritaskan pilihan tipe dari Admin; fallback ke kategori 'beli' -> 'jual' atau default 'sewa'.
            'type'          => $validated['type'] ?? ((Category::find($validated['category_id'])?->slug === 'beli') ? 'jual' : 'sewa'),
            'name'          => trim($validated['name']),
            'description'   => $validated['description'] ?? null,
            'price_per_day' => $validated['price_per_day'],
            'stock_total'   => $validated['stock_total'],
            'photo'         => $photoPath,
            'is_active'     => $request->has('is_active'),
        ]);

        return back()->with('success', 'Data item berhasil diperbarui.');
    }

    /**
     * Hapus data alat jika belum memiliki riwayat transaksi penyewaan/pembelian.
     */
    public function destroy(Equipment $equipment)
    {
        if ($equipment->bookingItems()->exists()) {
            return back()->with('error', 'Item memiliki riwayat transaksi sehingga tidak bisa dihapus. Nonaktifkan statusnya saja pada menu Edit.');
        }

        if ($equipment->photo && !str_starts_with($equipment->photo, 'images/')) {
            Storage::disk('public')->delete($equipment->photo);
        }

        $equipment->delete();

        return back()->with('success', 'Data item berhasil dihapus.');
    }
}
