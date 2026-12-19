<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\AdminExerciseRequest;
use App\Models\Equipment;
use App\Models\Exercise;
use App\Models\JointCondition;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class AdminExerciseController extends Controller
{
    /**
     * Display a listing of exercises with search.
     */
    public function index(Request $request): View
    {
        $query = Exercise::query();

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', '%' . $search . '%')
                  ->orWhere('primary_muscle', 'like', '%' . $search . '%');
            });
        }

        $exercises = $query->latest()->paginate(15)->withQueryString();

        $viewName = view()->exists('admin.exercises.index') ? 'admin.exercises.index' : 'dashboard';
        return view($viewName, compact('exercises'));
    }

    /**
     * Show the form for creating a new exercise.
     */
    public function create(): View
    {
        $equipmentList = $this->getEquipmentList();
        $conditionsList = $this->getConditionsList();

        $viewName = view()->exists('admin.exercises.create') ? 'admin.exercises.create' : 'dashboard';
        return view($viewName, compact('equipmentList', 'conditionsList'));
    }

    /**
     * Store a newly created exercise.
     */
    public function store(AdminExerciseRequest $request): RedirectResponse
    {
        $data = $request->validated();

        // Handle image upload
        if ($request->hasFile('image')) {
            $data['image_path'] = $request->file('image')->store('exercises', 'public');
        }

        $data['is_active'] = $data['is_active'] ?? true;
        $data['required_tools'] = $data['required_tools'] ?? [];
        $data['contraindicated'] = $data['contraindicated'] ?? [];

        Exercise::create($data);

        return redirect()->route('admin.exercises.index')
            ->with('success', 'Gerakan latihan berhasil ditambahkan.');
    }

    /**
     * Display the specified exercise.
     */
    public function show(Exercise $exercise): View
    {
        $viewName = view()->exists('admin.exercises.show') ? 'admin.exercises.show' : 'dashboard';
        return view($viewName, compact('exercise'));
    }

    /**
     * Show the form for editing the specified exercise.
     */
    public function edit(Exercise $exercise): View
    {
        $equipmentList = $this->getEquipmentList();
        $conditionsList = $this->getConditionsList();

        $viewName = view()->exists('admin.exercises.edit') ? 'admin.exercises.edit' : 'dashboard';
        return view($viewName, compact('exercise', 'equipmentList', 'conditionsList'));
    }

    /**
     * Update the specified exercise.
     */
    public function update(AdminExerciseRequest $request, Exercise $exercise): RedirectResponse
    {
        $data = $request->validated();

        // Handle image upload
        if ($request->hasFile('image')) {
            // Hapus gambar lama jika ada
            if ($exercise->image_path) {
                Storage::disk('public')->delete($exercise->image_path);
            }
            $data['image_path'] = $request->file('image')->store('exercises', 'public');
        }

        $data['required_tools'] = $data['required_tools'] ?? [];
        $data['contraindicated'] = $data['contraindicated'] ?? [];
        $data['is_active'] = $data['is_active'] ?? false;

        $exercise->update($data);

        return redirect()->route('admin.exercises.index')
            ->with('success', 'Gerakan latihan berhasil diperbarui.');
    }

    /**
     * Remove the specified exercise (soft-fail jika masih dipakai).
     */
    public function destroy(Exercise $exercise): RedirectResponse
    {
        // Cek apakah masih dipakai di workout plan items
        $usageCount = $exercise->planItems()->count();
        if ($usageCount > 0) {
            return back()->with('error',
                "Gerakan \"{$exercise->name}\" masih digunakan di {$usageCount} program latihan. "
                . "Nonaktifkan saja daripada menghapus, agar data program tetap utuh.");
        }

        if ($exercise->image_path) {
            Storage::disk('public')->delete($exercise->image_path);
        }

        $exercise->delete();

        return redirect()->route('admin.exercises.index')
            ->with('success', 'Gerakan latihan berhasil dihapus.');
    }

    /**
     * Toggle active/inactive status of an exercise.
     */
    public function toggleActive(Exercise $exercise): RedirectResponse
    {
        $exercise->update(['is_active' => !$exercise->is_active]);

        $status = $exercise->is_active ? 'diaktifkan' : 'dinonaktifkan';
        return back()->with('success', "Gerakan \"{$exercise->name}\" berhasil {$status}.");
    }

    private function getEquipmentList(): array
    {
        try {
            $list = Equipment::pluck('name')->all();
            return !empty($list) ? $list : $this->defaultEquipment();
        } catch (\Throwable $e) {
            return $this->defaultEquipment();
        }
    }

    private function getConditionsList(): array
    {
        try {
            $list = JointCondition::pluck('name')->all();
            return !empty($list) ? $list : $this->defaultConditions();
        } catch (\Throwable $e) {
            return $this->defaultConditions();
        }
    }

    private function defaultEquipment(): array
    {
        return ['Tanpa Alat', 'Dumbbell', 'Matras', 'Resistance Band', 'Kursi'];
    }

    private function defaultConditions(): array
    {
        return ['Nyeri Lutut', 'Nyeri Punggung Bawah', 'Nyeri Bahu', 'Nyeri Pergelangan'];
    }
}
