<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Equipment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class EquipmentController extends Controller
{
    public function index(Request $request)
    {
        $categories = Category::orderBy('name')->get();

        $query = Equipment::with('category')->latest();

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        if ($request->filled('q')) {
            $query->where('name', 'like', '%' . $request->q . '%');
        }

        $equipment = $query->get();

        return view('admin.equipment.index', compact('equipment', 'categories'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'category_id'   => 'required|exists:categories,id',
            'name'          => 'required|string|max:150',
            'description'   => 'nullable|string',
            'price_per_day' => 'required|integer|min:0',
            'stock_total'   => 'required|integer|min:0',
            'photo'         => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'is_active'     => 'nullable|boolean',
        ]);

        $photoPath = null;
        if ($request->hasFile('photo')) {
            $photoPath = $request->file('photo')->store('equipment', 'public');
        }

        Equipment::create([
            'category_id'   => $validated['category_id'],
            'name'          => $validated['name'],
            'description'   => $validated['description'] ?? null,
            'price_per_day' => $validated['price_per_day'],
            'stock_total'   => $validated['stock_total'],
            'photo'         => $photoPath,
            'is_active'     => $request->boolean('is_active', true),
        ]);

        return back()->with('success', 'Alat baru berhasil ditambahkan ke inventaris.');
    }

    public function update(Request $request, Equipment $equipment)
    {
        $validated = $request->validate([
            'category_id'   => 'required|exists:categories,id',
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
            'name'          => $validated['name'],
            'description'   => $validated['description'] ?? null,
            'price_per_day' => $validated['price_per_day'],
            'stock_total'   => $validated['stock_total'],
            'photo'         => $photoPath,
            'is_active'     => $request->has('is_active'),
        ]);

        return back()->with('success', 'Data alat berhasil diperbarui.');
    }

    public function destroy(Equipment $equipment)
    {
        if ($equipment->bookingItems()->exists()) {
            return back()->with('error', 'Alat memiliki riwayat transaksi sehingga tidak bisa dihapus. Nonaktifkan statusnya saja pada menu Edit.');
        }

        if ($equipment->photo && !str_starts_with($equipment->photo, 'images/')) {
            Storage::disk('public')->delete($equipment->photo);
        }

        $equipment->delete();

        return back()->with('success', 'Data alat berhasil dihapus.');
    }
}