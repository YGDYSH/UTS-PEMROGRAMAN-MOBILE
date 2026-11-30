<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Equipment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminEquipmentController extends Controller
{
    public function index(Request $request): View
    {
        $query = Equipment::query();

        if ($request->filled('search')) {
            $query->where('name', 'like', '%' . $request->search . '%');
        }

        $equipment = $query->latest()->paginate(15)->withQueryString();

        $viewName = view()->exists('admin.equipment.index') ? 'admin.equipment.index' : 'dashboard';
        return view($viewName, compact('equipment'));
    }

    public function create(): View
    {
        $viewName = view()->exists('admin.equipment.create') ? 'admin.equipment.create' : 'dashboard';
        return view($viewName);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:equipment,name'],
            'code' => ['nullable', 'string', 'max:50'],
            'icon' => ['nullable', 'string', 'max:50'],
            'description' => ['nullable', 'string', 'max:500'],
        ]);

        Equipment::create($validated);

        return redirect()->route('admin.equipment.index')
            ->with('success', 'Peralatan berhasil ditambahkan.');
    }

    public function edit(Equipment $equipment): View
    {
        $viewName = view()->exists('admin.equipment.edit') ? 'admin.equipment.edit' : 'dashboard';
        return view($viewName, compact('equipment'));
    }

    public function update(Request $request, Equipment $equipment): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:equipment,name,' . $equipment->id],
            'code' => ['nullable', 'string', 'max:50'],
            'icon' => ['nullable', 'string', 'max:50'],
            'description' => ['nullable', 'string', 'max:500'],
        ]);

        $equipment->update($validated);

        return redirect()->route('admin.equipment.index')
            ->with('success', 'Peralatan berhasil diperbarui.');
    }

    public function destroy(Equipment $equipment): RedirectResponse
    {
        $equipment->delete();

        return redirect()->route('admin.equipment.index')
            ->with('success', 'Peralatan berhasil dihapus.');
    }
}
