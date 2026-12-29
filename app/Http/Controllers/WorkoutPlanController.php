<?php

namespace App\Http\Controllers;

use App\Http\Requests\WorkoutPlanItemStoreRequest;
use App\Http\Requests\WorkoutPlanStoreRequest;
use App\Models\Exercise;
use App\Models\WorkoutPlan;
use App\Models\WorkoutPlanItem;
use App\Services\RecommendationService;
use App\Support\ProgramTemplates;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class WorkoutPlanController extends Controller
{
    /**
     * Display a listing of workout plans.
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        $query = WorkoutPlan::where('user_id', $user->id)->with(['items.exercise']);

        if ($request->filled('search')) {
            $query->where('name', 'like', '%' . $request->search . '%');
        }

        if ($request->filled('goal')) {
            $query->where('goal_type', $request->goal);
        }

        $plans = $query->latest()->paginate(9)->withQueryString();
        $programTemplates = ProgramTemplates::all();

        $viewName = view()->exists('programs.index') ? 'programs.index' : 'dashboard';
        return view($viewName, compact('plans', 'programTemplates'));
    }

    /**
     * Show the form for creating a new workout plan.
     */
    public function create(Request $request, RecommendationService $recommendationService): View
    {
        $user = $request->user();
        $profile = $user->profile;

        $allExercises = Exercise::active()->get();
        if ($allExercises->isEmpty()) {
            $allExercises = $recommendationService->getDefaultExerciseCollection();
        }

        $filtered = $recommendationService->filterSafeExercises(
            $allExercises,
            $profile?->equipped_tools ?? ['Tanpa Alat'],
            $profile?->joint_conditions ?? []
        );

        $safeExercises = $filtered['safe'];
        $excludedExercises = $filtered['excluded'];

        $programTemplates = ProgramTemplates::all();
        $selectedTemplate = ProgramTemplates::find((string) $request->query('template', ''));
        $templatePrefill = null;
        if ($selectedTemplate) {
            $templatePrefill = array_merge($selectedTemplate, [
                'items' => ProgramTemplates::resolveItems($selectedTemplate, $allExercises),
            ]);
        }

        $viewName = view()->exists('programs.create') ? 'programs.create' : 'dashboard';
        return view($viewName, compact(
            'allExercises', 'safeExercises', 'excludedExercises', 'programTemplates', 'templatePrefill'
        ));
    }

    /**
     * Store a newly created workout plan in storage.
     */
    public function store(WorkoutPlanStoreRequest $request): RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validated();

        DB::transaction(function () use ($user, $validated) {
            $plan = WorkoutPlan::create([
                'user_id' => $user->id,
                'name' => $validated['name'],
                'goal_type' => $validated['goal_type'],
                'days' => $validated['days'],
                'notes' => $validated['notes'] ?? null,
                'is_active' => true,
            ]);

            $order = 0;
            foreach ($validated['items'] as $item) {
                WorkoutPlanItem::create([
                    'workout_plan_id' => $plan->id,
                    'exercise_id' => $item['exercise_id'] ?? null,
                    'sets' => $item['sets'],
                    'reps' => $item['reps'],
                    'rest_seconds' => $item['rest_seconds'],
                    'unit' => $item['unit'],
                    'sort_order' => $item['sort_order'] ?? ++$order,
                ]);
            }
        });

        return redirect()->route('programs.index')->with('success', 'Program latihan berhasil dibuat!');
    }

    /**
     * Display the specified workout plan.
     */
    public function show(Request $request, WorkoutPlan $program): View
    {
        $this->authorizePlan($request->user(), $program);
        $program->load(['items.exercise', 'reminder']);

        $viewName = view()->exists('programs.show') ? 'programs.show' : 'dashboard';
        return view($viewName, ['plan' => $program, 'reminder' => $program->reminder]);
    }

    /**
     * Show the form for editing the specified workout plan.
     */
    public function edit(Request $request, WorkoutPlan $program, RecommendationService $recommendationService): View
    {
        $this->authorizePlan($request->user(), $program);
        $program->load(['items.exercise']);

        $user = $request->user();
        $profile = $user->profile;

        $allExercises = Exercise::active()->get();
        if ($allExercises->isEmpty()) {
            $allExercises = $recommendationService->getDefaultExerciseCollection();
        }

        $filtered = $recommendationService->filterSafeExercises(
            $allExercises,
            $profile?->equipped_tools ?? ['Tanpa Alat'],
            $profile?->joint_conditions ?? []
        );

        $viewName = view()->exists('programs.edit') ? 'programs.edit' : 'dashboard';
        return view($viewName, [
            'plan' => $program,
            'allExercises' => $allExercises,
            'safeExercises' => $filtered['safe'],
            'excludedExercises' => $filtered['excluded'],
        ]);
    }

    /**
     * Update the specified workout plan in storage.
     */
    public function update(WorkoutPlanStoreRequest $request, WorkoutPlan $program): RedirectResponse
    {
        $this->authorizePlan($request->user(), $program);
        $validated = $request->validated();

        DB::transaction(function () use ($program, $validated) {
            $program->update([
                'name' => $validated['name'],
                'goal_type' => $validated['goal_type'],
                'days' => $validated['days'],
                'notes' => $validated['notes'] ?? null,
            ]);

            // Recreate items
            $program->items()->delete();

            $order = 0;
            foreach ($validated['items'] as $item) {
                WorkoutPlanItem::create([
                    'workout_plan_id' => $program->id,
                    'exercise_id' => $item['exercise_id'] ?? null,
                    'sets' => $item['sets'],
                    'reps' => $item['reps'],
                    'rest_seconds' => $item['rest_seconds'],
                    'unit' => $item['unit'],
                    'sort_order' => $item['sort_order'] ?? ++$order,
                ]);
            }
        });

        return redirect()->route('programs.index')->with('success', 'Program latihan berhasil diperbarui!');
    }

    /**
     * Remove the specified workout plan from storage.
     */
    public function destroy(Request $request, WorkoutPlan $program): RedirectResponse
    {
        $this->authorizePlan($request->user(), $program);

        DB::transaction(function () use ($program) {
            $program->items()->delete();
            $program->delete();
        });

        return redirect()->route('programs.index')->with('success', 'Program latihan telah dihapus.');
    }

    /**
     * Append a single exercise to an existing workout plan.
     */
    public function addItem(WorkoutPlanItemStoreRequest $request, WorkoutPlan $program): RedirectResponse|JsonResponse
    {
        $this->authorizePlan($request->user(), $program);
        $validated = $request->validated();

        $exercise = Exercise::findOrFail($validated['exercise_id']);
        $nextOrder = (int) WorkoutPlanItem::where('workout_plan_id', $program->id)->max('sort_order') + 1;

        $item = WorkoutPlanItem::create([
            'workout_plan_id' => $program->id,
            'exercise_id' => $exercise->id,
            'sets' => $validated['sets'] ?? $exercise->sets_default ?? 3,
            'reps' => $validated['reps'] ?? $exercise->reps_default ?? 12,
            'rest_seconds' => $validated['rest_seconds'] ?? 45,
            'unit' => $validated['unit'] ?? 'repetisi',
            'sort_order' => $nextOrder,
        ]);

        $message = "Gerakan \"{$exercise->name}\" berhasil ditambahkan ke program \"{$program->name}\".";

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $message,
                'item' => $item->load('exercise'),
            ], 201);
        }

        return redirect()->route('programs.show', $program)->with('success', $message);
    }

    /**
     * Generate automatic workout plan JSON endpoint.
     */
    public function auto(Request $request, RecommendationService $recommendationService): JsonResponse
    {
        $user = $request->user();
        $goalType = $request->input('goal_type');
        $daysPerWeek = $request->input('days_per_week');

        $autoPlan = $recommendationService->generateAutoPlan(
            $user,
            $goalType,
            $daysPerWeek ? (int) $daysPerWeek : null
        );

        return response()->json($autoPlan);
    }

    private function authorizePlan($user, WorkoutPlan $plan): void
    {
        if ($plan->user_id !== $user->id && !$user->isAdmin()) {
            abort(403, 'Anda tidak berhak mengakses program ini.');
        }
    }
}
