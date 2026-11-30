<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\JointCondition;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminConditionController extends Controller
{
    public function index(Request $request): View
    {
        $query = JointCondition::query();

        if ($request->filled('search')) {
            $query->where('name', 'like', '%' . $request->search . '%');
        }

        $conditions = $query->latest()->paginate(15)->withQueryString();

        $viewName = view()->exists('admin.conditions.index') ? 'admin.conditions.index' : 'dashboard';
        return view($viewName, compact('conditions'));
    }

    public function create(): View
    {
        $viewName = view()->exists('admin.conditions.create') ? 'admin.conditions.create' : 'dashboard';
        return view($viewName);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:conditions,name'],
            'code' => ['nullable', 'string', 'max:50'],
            'description' => ['nullable', 'string', 'max:500'],
        ]);

        JointCondition::create($validated);

        return redirect()->route('admin.conditions.index')
            ->with('success', 'Kondisi tubuh berhasil ditambahkan.');
    }

    public function edit(JointCondition $condition): View
    {
        $viewName = view()->exists('admin.conditions.edit') ? 'admin.conditions.edit' : 'dashboard';
        return view($viewName, compact('condition'));
    }

    public function update(Request $request, JointCondition $condition): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:conditions,name,' . $condition->id],
            'code' => ['nullable', 'string', 'max:50'],
            'description' => ['nullable', 'string', 'max:500'],
        ]);

        $condition->update($validated);

        return redirect()->route('admin.conditions.index')
            ->with('success', 'Kondisi tubuh berhasil diperbarui.');
    }

    public function destroy(JointCondition $condition): RedirectResponse
    {
        $condition->delete();

        return redirect()->route('admin.conditions.index')
            ->with('success', 'Kondisi tubuh berhasil dihapus.');
    }
}
