<?php

namespace App\Support;

use Illuminate\Support\Collection;

class ProgramTemplates
{
    /**
     * Daftar template program siap pakai.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function all(): array
    {
        return [
            [
                'slug' => 'rumah-pemula',
                'name' => 'Latihan Rumah Pemula',
                'description' => 'Tiga hari latihan ringan tanpa alat untuk mulai bergerak dan membangun kebiasaan.',
                'goal_type' => 'lose_weight',
                'days' => ['mon', 'wed', 'fri'],
                'level' => 'Pemula',
                'icon' => 'home',
                'notes' => 'Program pemula tanpa alat. Fokus pada teknik yang benar, istirahat 45–60 detik antar set, dan tambah pengulangan perlahan.',
                'items' => [
                    ['name' => 'Wall Push-up', 'sets' => 3, 'reps' => 10, 'rest_seconds' => 45, 'unit' => 'repetisi'],
                    ['name' => 'Chair Squat', 'sets' => 3, 'reps' => 12, 'rest_seconds' => 45, 'unit' => 'repetisi'],
                    ['name' => 'Glute Bridge', 'sets' => 3, 'reps' => 12, 'rest_seconds' => 45, 'unit' => 'repetisi'],
                    ['name' => 'Bird-Dog', 'sets' => 3, 'reps' => 10, 'rest_seconds' => 40, 'unit' => 'repetisi'],
                ],
            ],
            [
                'slug' => 'otot-ringan',
                'name' => 'Bentuk Otot Ringan',
                'description' => 'Latihan kekuatan dengan dumbbell ringan dan matras untuk pemula yang ingin membentuk otot.',
                'goal_type' => 'build_muscle',
                'days' => ['tue', 'thu', 'sat'],
                'level' => 'Pemula–Menengah',
                'icon' => 'dumbbell',
                'notes' => 'Fokus pada postur dan kontrol gerakan. Gunakan beban ringan dulu, lalu naikkan perlahan setelah dua minggu.',
                'items' => [
                    ['name' => 'Dumbbell Shoulder Press', 'sets' => 3, 'reps' => 10, 'rest_seconds' => 60, 'unit' => 'repetisi'],
                    ['name' => 'Goblet Squat Dumbbell', 'sets' => 3, 'reps' => 10, 'rest_seconds' => 60, 'unit' => 'repetisi'],
                    ['name' => 'Dumbbell Romanian Deadlift', 'sets' => 3, 'reps' => 10, 'rest_seconds' => 60, 'unit' => 'repetisi'],
                    ['name' => 'Plank Matras', 'sets' => 3, 'reps' => 30, 'rest_seconds' => 45, 'unit' => 'detik'],
                ],
            ],
            [
                'slug' => 'stamina-harian',
                'name' => 'Stamina Harian',
                'description' => 'Gerakan dinamis low impact untuk meningkatkan daya tahan tanpa membebani sendi.',
                'goal_type' => 'stamina',
                'days' => ['mon', 'thu', 'sat'],
                'level' => 'Pemula',
                'icon' => 'zap',
                'notes' => 'Jaga napas tetap teratur dan istirahat singkat antar gerakan. Berhenti bila terasa nyeri.',
                'items' => [
                    ['name' => 'Standing Knee Raises', 'sets' => 3, 'reps' => 15, 'rest_seconds' => 30, 'unit' => 'repetisi'],
                    ['name' => 'Wall Sit Isometrik', 'sets' => 3, 'reps' => 20, 'rest_seconds' => 40, 'unit' => 'detik'],
                    ['name' => 'Bird-Dog', 'sets' => 3, 'reps' => 10, 'rest_seconds' => 30, 'unit' => 'repetisi'],
                    ['name' => 'Glute Bridge', 'sets' => 3, 'reps' => 12, 'rest_seconds' => 30, 'unit' => 'repetisi'],
                ],
            ],
        ];
    }

    /**
     * Cari template berdasarkan slug.
     *
     * @return array<string, mixed>|null
     */
    public static function find(?string $slug): ?array
    {
        if (! $slug) {
            return null;
        }

        foreach (self::all() as $template) {
            if ($template['slug'] === $slug) {
                return $template;
            }
        }

        return null;
    }

    /**
     * Cocokkan nama gerakan template dengan katalog gerakan aktif.
     *
     * @param  array<string, mixed>  $template
     * @param  iterable<mixed>  $exercises
     * @return array<int, array<string, mixed>>
     */
    public static function resolveItems(array $template, iterable $exercises): array
    {
        $byName = collect($exercises)
            ->filter(fn ($exercise) => isset($exercise->name))
            ->keyBy(fn ($exercise) => mb_strtolower(trim((string) $exercise->name)));

        $resolved = [];
        foreach ((array) ($template['items'] ?? []) as $item) {
            $key = mb_strtolower(trim((string) ($item['name'] ?? '')));
            $exercise = $byName->get($key);
            if (! $exercise || ! isset($exercise->id)) {
                continue;
            }

            $resolved[] = [
                'exercise_id' => $exercise->id,
                'sets' => (int) ($item['sets'] ?? 3),
                'reps' => (int) ($item['reps'] ?? 10),
                'rest_seconds' => (int) ($item['rest_seconds'] ?? 45),
                'unit' => in_array($item['unit'] ?? 'repetisi', ['repetisi', 'detik'], true) ? $item['unit'] : 'repetisi',
            ];
        }

        return $resolved;
    }
}
