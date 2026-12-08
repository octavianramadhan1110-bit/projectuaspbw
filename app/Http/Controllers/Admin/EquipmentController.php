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
        $query = Equipment::with('category')->latest('id');

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        if ($request->filled('q')) {
            $query->where('name', 'like', '%' . $request->q . '%');
        }

        $equipments = $query->get();
        $categories = Category::orderBy('name')->get();

        return view('admin.equipment.index', compact('equipments', 'categories'));
    }

    public function create()
    {
        $categories = Category::orderBy('name')->get();

        return view('admin.equipment.create', compact('categories'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'category_id'   => 'required|exists:categories,id',
            'name'          => 'required|string|max:150',
            'price_per_day' => 'required|integer|min:0',
            'stock_total'   => 'required|integer|min:0',
            'photo'         => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'description'   => 'nullable|string',
        ]);

        $validated['is_active'] = $request->boolean('is_active');

        if ($request->hasFile('photo')) {
            $path = $request->file('photo')->store('equipment', 'public');
            $validated['photo'] = 'storage/' . $path;
        }

        Equipment::create($validated);

        return redirect()->route('admin.equipment.index')
            ->with('success', 'Data alat berhasil ditambahkan.');
    }

    public function edit(Equipment $equipment)
    {
        $categories = Category::orderBy('name')->get();

        return view('admin.equipment.edit', compact('equipment', 'categories'));
    }

    public function update(Request $request, Equipment $equipment)
    {
        $validated = $request->validate([
            'category_id'   => 'required|exists:categories,id',
            'name'          => 'required|string|max:150',
            'price_per_day' => 'required|integer|min:0',
            'stock_total'   => 'required|integer|min:0',
            'photo'         => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'description'   => 'nullable|string',
        ]);

        $validated['is_active'] = $request->boolean('is_active');

        if ($request->hasFile('photo')) {
            if ($equipment->photo && str_starts_with($equipment->photo, 'storage/')) {
                Storage::disk('public')->delete(str_replace('storage/', '', $equipment->photo));
            }
            $path = $request->file('photo')->store('equipment', 'public');
            $validated['photo'] = 'storage/' . $path;
        }

        $equipment->update($validated);

        return redirect()->route('admin.equipment.index')
            ->with('success', 'Data alat berhasil diperbarui.');
    }

    public function destroy(Equipment $equipment)
    {
        if ($equipment->photo && str_starts_with($equipment->photo, 'storage/')) {
            Storage::disk('public')->delete(str_replace('storage/', '', $equipment->photo));
        }

        $equipment->delete();

        return redirect()->route('admin.equipment.index')
            ->with('success', 'Data alat berhasil dihapus.');
    }
}
