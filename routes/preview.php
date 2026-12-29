<?php

// FRONTEND-PREVIEW — Hanya berjalan saat APP_ENV=local (lihat routes/web.php).
// Route di sini memakai prefix /_preview jadi tidak akan pernah bentrok dengan
// route asli dari backend. Data dummy diisi langsung di file view masing-masing.

use Illuminate\Support\Facades\Route;

// FRONTEND-PREVIEW — Phase 7: helper data dummy program latihan.
$previewLogin = function (): void {
    $user = new \App\Models\User();
    $user->forceFill([
        'name' => 'Rina Pratiwi',
        'email' => 'rina.pratiwi@example.com',
    ]);
    $user->id = 1;
    \Illuminate\Support\Facades\Auth::setUser($user);
};

$previewExercise = function (array $data) {
    $exercise = new \App\Models\Exercise();
    $exercise->forceFill($data);
    return $exercise;
};

$previewExerciseLibrary = function () use ($previewExercise): array {
    $base = [
        [
            'id' => 1,
            'name' => 'Wall Push-up',
            'primary_muscle' => 'Dada & Lengan',
            'difficulty' => 'beginner',
            'required_tools' => ['Tanpa Alat'],
            'contraindicated' => [],
            'duration_seconds' => 45,
            'reps_default' => 12,
            'sets_default' => 3,
            'description' => 'Variasi push-up ramah pemula yang mengurangi beban pada pergelangan tangan dan bahu.',
            'instructions' => 'Berdiri menghadap dinding, letakkan telapak tangan sejajar bahu, tekuk siku hingga dada mendekati dinding, lalu dorong kembali.',
            'is_active' => true,
        ],
        [
            'id' => 2,
            'name' => 'Glute Bridge',
            'primary_muscle' => 'Panggul & Paha Belakang',
            'difficulty' => 'beginner',
            'required_tools' => ['Tanpa Alat'],
            'contraindicated' => [],
            'duration_seconds' => 45,
            'reps_default' => 15,
            'sets_default' => 3,
            'description' => 'Menguatkan otot panggul dan paha belakang tanpa membebani lutut.',
            'instructions' => 'Berbaring telentang dengan lutut ditekuk, angkat panggul hingga badan dan paha membentuk garis lurus, tahan sebentar lalu turunkan perlahan.',
            'is_active' => true,
        ],
        [
            'id' => 3,
            'name' => 'Bird-Dog',
            'primary_muscle' => 'Punggung Bawah & Core',
            'difficulty' => 'beginner',
            'required_tools' => ['Tanpa Alat'],
            'contraindicated' => [],
            'duration_seconds' => 45,
            'reps_default' => 10,
            'sets_default' => 3,
            'description' => 'Melatih keseimbangan dan stabilitas inti tubuh dengan gerakan merangkak.',
            'instructions' => 'Posisi merangkak, luruskan tangan kanan dan kaki kiri secara bersamaan, tahan 2 detik, lalu ganti sisi.',
            'is_active' => true,
        ],
        [
            'id' => 4,
            'name' => 'Standing Knee Raises',
            'primary_muscle' => 'Perut & Kardio Rendah Dampak',
            'difficulty' => 'beginner',
            'required_tools' => ['Tanpa Alat'],
            'contraindicated' => [],
            'duration_seconds' => 45,
            'reps_default' => 15,
            'sets_default' => 3,
            'description' => 'Gerakan kardio ringan untuk meningkatkan detak jantung tanpa melompat.',
            'instructions' => 'Berdiri tegak, angkat lutut kanan ke arah perut, turunkan, lalu ganti lutut kiri secara bergantian.',
            'is_active' => true,
        ],
        [
            'id' => 5,
            'name' => 'Dumbbell Shoulder Press',
            'primary_muscle' => 'Bahu & Lengan',
            'difficulty' => 'intermediate',
            'required_tools' => ['Dumbbell Ringan (1-3 kg)'],
            'contraindicated' => [],
            'duration_seconds' => 45,
            'reps_default' => 10,
            'sets_default' => 3,
            'description' => 'Menguatkan otot bahu dan lengan atas dengan beban ringan.',
            'instructions' => 'Pegang dumbbell di samping bahu, dorong ke atas hingga lengan hampir lurus, lalu turunkan perlahan.',
            'is_active' => true,
        ],
        [
            'id' => 6,
            'name' => 'Chair Squat',
            'primary_muscle' => 'Kaki & Paha',
            'difficulty' => 'beginner',
            'required_tools' => ['Tanpa Alat'],
            'contraindicated' => ['Nyeri Lutut Parah'],
            'duration_seconds' => 45,
            'reps_default' => 10,
            'sets_default' => 3,
            'description' => 'Squat ke kursi untuk melatih kekuatan kaki dengan bantuan keseimbangan.',
            'instructions' => 'Berdiri di depan kursi, turunkan panggul perlahan hingga menyentuh kursi, lalu berdiri kembali.',
            'is_active' => true,
        ],
        [
            'id' => 7,
            'name' => 'Pull-up',
            'primary_muscle' => 'Punggung & Lengan',
            'difficulty' => 'advanced',
            'required_tools' => ['Gym Lengkap'],
            'contraindicated' => [],
            'duration_seconds' => 45,
            'reps_default' => 8,
            'sets_default' => 3,
            'description' => 'Menguatkan otot punggung dan lengan dengan menggantung di palang.',
            'instructions' => 'Gantung di palang dengan telapak tangan menghadap depan, tarik tubuh ke atas hingga dagu melewati palang, lalu turun perlahan.',
            'is_active' => true,
        ],
        [
            'id' => 8,
            'name' => 'Plank Matras',
            'primary_muscle' => 'Perut & Core',
            'difficulty' => 'beginner',
            'required_tools' => ['Matras Olahraga'],
            'contraindicated' => [],
            'duration_seconds' => 60,
            'reps_default' => 12,
            'sets_default' => 3,
            'description' => 'Menjaga stabilitas inti tubuh dan postur dengan tumpuan lengan bawah di matras.',
            'instructions' => 'Tumpukan siku di bawah bahu, luruskan tubuh dari kepala hingga tumit, tahan sambil menjaga perut tetap kencang.',
            'is_active' => true,
        ],
        [
            'id' => 9,
            'name' => 'Sit-up Penuh',
            'primary_muscle' => 'Perut & Core',
            'difficulty' => 'beginner',
            'required_tools' => ['Tanpa Alat'],
            'contraindicated' => ['Ramah Punggung Bawah (Lower Back Safe)'],
            'duration_seconds' => 45,
            'reps_default' => 15,
            'sets_default' => 3,
            'description' => 'Gerakan perut klasik yang mengangkat seluruh punggung dari lantai.',
            'instructions' => 'Berbaring telentang, tekuk lutut, lalu angkat badan hingga siku mendekati lutut.',
            'is_active' => true,
        ],
        [
            'id' => 10,
            'name' => 'Goblet Squat Dumbbell',
            'primary_muscle' => 'Kaki & Paha',
            'difficulty' => 'intermediate',
            'required_tools' => ['Dumbbell Ringan (1-3 kg)'],
            'contraindicated' => [],
            'duration_seconds' => 50,
            'reps_default' => 10,
            'sets_default' => 3,
            'description' => 'Squat dengan beban ringan di depan dada untuk melatih kekuatan kaki dan inti tubuh.',
            'instructions' => 'Pegang dumbbell di depan dada, turunkan panggul ke belakang dan bawah, lalu berdiri kembali.',
            'is_active' => true,
        ],
        [
            'id' => 11,
            'name' => 'Forward Lunge',
            'primary_muscle' => 'Kaki & Paha',
            'difficulty' => 'intermediate',
            'required_tools' => ['Tanpa Alat'],
            'contraindicated' => [],
            'duration_seconds' => 50,
            'reps_default' => 12,
            'sets_default' => 3,
            'description' => 'Melangkah ke depan dan menurunkan lutut belakang untuk melatih keseimbangan serta otot paha.',
            'instructions' => 'Langkahkan satu kaki ke depan, tekuk kedua lutut hingga 90 derajat, lalu dorong kembali ke posisi awal.',
            'is_active' => true,
        ],
        [
            'id' => 12,
            'name' => 'Dumbbell Romanian Deadlift',
            'primary_muscle' => 'Panggul & Paha Belakang',
            'difficulty' => 'intermediate',
            'required_tools' => ['Dumbbell Ringan (1-3 kg)'],
            'contraindicated' => [],
            'duration_seconds' => 50,
            'reps_default' => 10,
            'sets_default' => 3,
            'description' => 'Menguatkan paha belakang dan panggul dengan gerakan hip hinge terkontrol.',
            'instructions' => 'Pegang dumbbell di depan paha, dorong panggul ke belakang sambil menurunkan beban, lalu kembali tegak.',
            'is_active' => true,
        ],
        [
            'id' => 13,
            'name' => 'Resistance Band Row',
            'primary_muscle' => 'Punggung & Lengan',
            'difficulty' => 'beginner',
            'required_tools' => ['Resistance Band'],
            'contraindicated' => [],
            'duration_seconds' => 45,
            'reps_default' => 12,
            'sets_default' => 3,
            'description' => 'Menarik pita elastis ke arah perut untuk memperkuat otot punggung atas.',
            'instructions' => 'Ikat pita di titik kokoh, pegang kedua ujungnya, tarik siku ke belakang hingga pita mendekati perut.',
            'is_active' => true,
        ],
        [
            'id' => 14,
            'name' => 'Jump Squat',
            'primary_muscle' => 'Kaki & Paha',
            'difficulty' => 'intermediate',
            'required_tools' => ['Tanpa Alat'],
            'contraindicated' => ['Bebas Tekanan Lutut (Knee-Friendly)'],
            'duration_seconds' => 45,
            'reps_default' => 12,
            'sets_default' => 3,
            'description' => 'Squat dengan lompatan ringan untuk melatih daya ledak kaki.',
            'instructions' => 'Turun ke posisi squat lalu lompat ringan, mendarat dengan lutut tertekuk lembut.',
            'is_active' => true,
        ],
        [
            'id' => 15,
            'name' => 'Wall Sit Isometrik',
            'primary_muscle' => 'Kaki & Paha',
            'difficulty' => 'beginner',
            'required_tools' => ['Tanpa Alat'],
            'contraindicated' => ['Bebas Tekanan Lutut (Knee-Friendly)'],
            'duration_seconds' => 45,
            'reps_default' => 1,
            'sets_default' => 3,
            'description' => 'Menahan posisi duduk di dinding untuk melatih daya tahan otot paha.',
            'instructions' => 'Sandarkan punggung di dinding, turunkan panggul hingga paha sejajar lantai, tahan sesuai kemampuan.',
            'is_active' => true,
        ],
        [
            'id' => 16,
            'name' => 'Resistance Band Bicep Curl',
            'primary_muscle' => 'Lengan',
            'difficulty' => 'beginner',
            'required_tools' => ['Resistance Band'],
            'contraindicated' => [],
            'duration_seconds' => 45,
            'reps_default' => 12,
            'sets_default' => 3,
            'description' => 'Melatih otot lengan depan dengan hambatan pita elastis.',
            'instructions' => 'Injak pita dengan kedua kaki, pegang ujungnya, tekuk siku ke atas lalu turunkan perlahan.',
            'is_active' => true,
        ],
    ];

    $categoryById = [
        3 => 'Keseimbangan',
        4 => 'Kardio',
        11 => 'Keseimbangan',
        14 => 'Kardio',
    ];

    $all = collect($base)->map(function ($row) use ($previewExercise, $categoryById) {
        $row['category'] = $categoryById[$row['id']] ?? 'Kekuatan';

        return $previewExercise($row);
    })->values();
    $safeIds = [1, 2, 3, 4, 5];
    $excludedMeta = [
        6 => ['is_conflict' => true, 'exclude_reason' => 'Hindari: nyeri lutut parah'],
        7 => ['is_conflict' => false, 'exclude_reason' => 'Butuh: gym lengkap'],
    ];

    $safe = collect();
    foreach ($safeIds as $id) {
        $exercise = clone $all->firstWhere('id', $id);
        $exercise->is_conflict = false;
        $safe->push($exercise);
    }

    $excluded = collect();
    foreach ($excludedMeta as $id => $meta) {
        $exercise = clone $all->firstWhere('id', $id);
        $exercise->is_conflict = $meta['is_conflict'];
        $exercise->exclude_reason = $meta['exclude_reason'];
        $excluded->push($exercise);
    }

    return ['all' => $all, 'safe' => $safe, 'excluded' => $excluded];
};

$previewPlan = function (array $attrs, array $items, array $library) {
    $plan = new \App\Models\WorkoutPlan();
    $plan->forceFill([
        'user_id' => 1,
        'name' => $attrs['name'],
        'goal_type' => $attrs['goal_type'],
        'days' => $attrs['days'],
        'notes' => $attrs['notes'] ?? null,
        'is_active' => $attrs['is_active'] ?? true,
    ]);
    $plan->id = $attrs['id'];

    $planItems = collect($items)->values()->map(function ($row, $index) use ($library) {
        $exercise = $library['all']->firstWhere('id', $row['exercise_id']);
        $item = new \App\Models\WorkoutPlanItem();
        $item->forceFill([
            'workout_plan_id' => 1,
            'exercise_id' => $row['exercise_id'],
            'sets' => $row['sets'],
            'reps' => $row['reps'],
            'rest_seconds' => $row['rest_seconds'],
            'unit' => $row['unit'] ?? 'repetisi',
            'sort_order' => $index + 1,
        ]);
        if ($exercise) {
            $item->setRelation('exercise', $exercise);
        }
        return $item;
    });

    $plan->setRelation('items', $planItems);
    return $plan;
};

$previewPlans = function () use ($previewPlan, $previewExerciseLibrary) {
    $library = $previewExerciseLibrary();

    return collect([
        $previewPlan([
            'id' => 1,
            'name' => 'Program Bakar Lemak & Ramah Sendi',
            'goal_type' => 'lose_weight',
            'days' => ['mon', 'wed', 'fri'],
            'notes' => 'Latihan intensitas sedang untuk membakar lemak tanpa membebani sendi lutut. Jaga teknik tetap benar dan istirahat 45–60 detik antar set.',
        ], [
            ['exercise_id' => 1, 'sets' => 3, 'reps' => 12, 'rest_seconds' => 45, 'unit' => 'repetisi'],
            ['exercise_id' => 2, 'sets' => 3, 'reps' => 15, 'rest_seconds' => 45, 'unit' => 'repetisi'],
            ['exercise_id' => 3, 'sets' => 3, 'reps' => 30, 'rest_seconds' => 45, 'unit' => 'detik'],
            ['exercise_id' => 4, 'sets' => 3, 'reps' => 15, 'rest_seconds' => 40, 'unit' => 'repetisi'],
        ], $library),
        $previewPlan([
            'id' => 2,
            'name' => 'Program Penguatan Otot Pemula',
            'goal_type' => 'build_muscle',
            'days' => ['tue', 'thu', 'sat'],
            'notes' => 'Fokus pada postur dan kekuatan otot inti dengan alat sederhana di rumah. Tambah beban perlahan setelah 2 minggu.',
        ], [
            ['exercise_id' => 5, 'sets' => 4, 'reps' => 10, 'rest_seconds' => 60, 'unit' => 'repetisi'],
            ['exercise_id' => 2, 'sets' => 4, 'reps' => 12, 'rest_seconds' => 60, 'unit' => 'repetisi'],
            ['exercise_id' => 3, 'sets' => 3, 'reps' => 10, 'rest_seconds' => 45, 'unit' => 'repetisi'],
        ], $library),
        $previewPlan([
            'id' => 3,
            'name' => 'Program Kebugaran & Stamina Aktif',
            'goal_type' => 'stamina',
            'days' => ['mon', 'tue', 'thu', 'sat'],
            'notes' => 'Meningkatkan daya tahan jantung dan paru-paru dengan gerakan dinamis low impact.',
        ], [
            ['exercise_id' => 4, 'sets' => 3, 'reps' => 20, 'rest_seconds' => 30, 'unit' => 'repetisi'],
            ['exercise_id' => 1, 'sets' => 3, 'reps' => 15, 'rest_seconds' => 30, 'unit' => 'repetisi'],
            ['exercise_id' => 2, 'sets' => 3, 'reps' => 15, 'rest_seconds' => 30, 'unit' => 'repetisi'],
        ], $library),
        $previewPlan([
            'id' => 4,
            'name' => 'Program Pemeliharaan Tubuh Bugar',
            'goal_type' => 'maintain',
            'days' => ['wed', 'sun'],
            'notes' => null,
        ], [
            ['exercise_id' => 3, 'sets' => 3, 'reps' => 12, 'rest_seconds' => 45, 'unit' => 'repetisi'],
            ['exercise_id' => 4, 'sets' => 3, 'reps' => 12, 'rest_seconds' => 45, 'unit' => 'repetisi'],
        ], $library),
    ]);
};

// FRONTEND-PREVIEW — Phase 8: helper data dummy riwayat latihan.
$previewLogs = function () use ($previewPlans) {
    $plans = $previewPlans();

    $makeLog = function (array $data) use ($plans) {
        $log = new \App\Models\WorkoutLog();
        $date = \Carbon\Carbon::parse($data['completed_at']);
        $log->forceFill([
            'user_id' => 1,
            'workout_plan_id' => $data['workout_plan_id'] ?? null,
            'exercise_id' => $data['exercise_id'] ?? null,
            'duration_minutes' => $data['duration_minutes'],
            'notes' => $data['notes'] ?? null,
            'set_logs' => $data['set_logs'] ?? null,
            'completed' => $data['completed'] ?? true,
            'completed_at' => $date,
            'created_at' => $data['created_at'] ?? $date,
            'updated_at' => $data['created_at'] ?? $date,
        ]);
        $log->id = $data['id'];

        if (! empty($data['workout_plan_id'])) {
            $plan = $plans->firstWhere('id', $data['workout_plan_id']);
            if ($plan) {
                $log->setRelation('workoutPlan', $plan);
            }
        }

        if (! empty($data['exercise_id'])) {
            $exercise = new \App\Models\Exercise();
            $exercise->forceFill([
                'id' => $data['exercise_id'],
                'name' => $data['exercise_name'] ?? 'Wall Push-up',
                'primary_muscle' => 'Dada & Lengan',
            ]);
            $log->setRelation('exercise', $exercise);
        }

        return $log;
    };

    return collect([
        $makeLog([
            'id' => 1,
            'workout_plan_id' => 1,
            'exercise_id' => 1,
            'exercise_name' => 'Wall Push-up',
            'duration_minutes' => 32,
            'completed_at' => '2026-12-15 07:35:00',
            'notes' => 'Latihan pagi terasa ringan. Fokus menjaga punggung tetap netral saat wall push-up.',
            'set_logs' => [
                [
                    'exercise_id' => 1,
                    'name' => 'Wall Push-up',
                    'unit' => 'repetisi',
                    'sets' => [
                        ['set' => 1, 'weight_kg' => null, 'reps' => 12],
                        ['set' => 2, 'weight_kg' => null, 'reps' => 12],
                        ['set' => 3, 'weight_kg' => null, 'reps' => 10],
                    ],
                ],
                [
                    'exercise_id' => 3,
                    'name' => 'Bird-Dog',
                    'unit' => 'detik',
                    'sets' => [
                        ['set' => 1, 'weight_kg' => null, 'reps' => 30],
                        ['set' => 2, 'weight_kg' => null, 'reps' => 30],
                        ['set' => 3, 'weight_kg' => null, 'reps' => 25],
                    ],
                ],
            ],
        ]),
        $makeLog([
            'id' => 2,
            'workout_plan_id' => 2,
            'duration_minutes' => 40,
            'completed_at' => '2026-12-12 18:10:00',
            'notes' => 'Beban dumbbell ringan, tambah 1 repetisi di set terakhir.',
            'set_logs' => [
                [
                    'exercise_id' => 5,
                    'name' => 'Dumbbell Shoulder Press',
                    'unit' => 'repetisi',
                    'sets' => [
                        ['set' => 1, 'weight_kg' => 2, 'reps' => 10],
                        ['set' => 2, 'weight_kg' => 2, 'reps' => 9],
                        ['set' => 3, 'weight_kg' => 2.5, 'reps' => 8],
                    ],
                ],
                [
                    'exercise_id' => 2,
                    'name' => 'Glute Bridge',
                    'unit' => 'repetisi',
                    'sets' => [
                        ['set' => 1, 'weight_kg' => 0, 'reps' => 15],
                        ['set' => 2, 'weight_kg' => 0, 'reps' => 15],
                    ],
                ],
            ],
        ]),
        $makeLog([
            'id' => 3,
            'workout_plan_id' => 1,
            'duration_minutes' => 25,
            'completed_at' => '2026-12-10 06:50:00',
            'notes' => null,
        ]),
        $makeLog([
            'id' => 4,
            'workout_plan_id' => null,
            'duration_minutes' => 20,
            'completed_at' => '2026-11-28 17:20:00',
            'notes' => 'Jalan cepat keliling kompleks dilanjutkan peregangan.',
        ]),
        $makeLog([
            'id' => 5,
            'workout_plan_id' => 3,
            'duration_minutes' => 35,
            'completed_at' => '2026-11-20 06:45:00',
            'notes' => 'Kardio ringan, napas lebih terkontrol.',
        ]),
        $makeLog([
            'id' => 6,
            'workout_plan_id' => 4,
            'duration_minutes' => 15,
            'completed' => false,
            'completed_at' => '2026-10-30 19:00:00',
            'notes' => 'Sesi terhenti karena hujan, lanjut besok.',
        ]),
    ]);
};

// FRONTEND-PREVIEW — Phase 9: helper data dummy halaman progres (isi penuh atau kosong).
$previewProgressData = function (bool $empty = false) use ($previewPlans): array {
    $plans = $previewPlans();
    $profile = new \App\Models\UserProfile();
    $profile->forceFill([
        'user_id' => 1,
        'gender' => 'wanita',
        'birth_date' => '1998-05-12',
        'height_cm' => 160,
        'current_weight_kg' => 58.5,
        'target_weight_kg' => 54,
        'target_weeks' => 8,
        'activity_level' => 'light',
        'fitness_level' => 'beginner',
        'goal_type' => 'lose_weight',
        'equipped_tools' => ['Matras Olahraga', 'Dumbbell Ringan (1-3 kg)'],
        'joint_conditions' => ['Bebas Tekanan Lutut (Knee-Friendly)'],
        'streak_count' => 5,
        'last_active_at' => now(),
    ]);

    if ($empty) {
        $profile->forceFill([
            'current_weight_kg' => 0,
            'target_weight_kg' => 0,
            'streak_count' => 0,
        ]);

        $progress = [
            'current_weight' => 0.0,
            'initial_weight' => 0.0,
            'target_weight' => 0.0,
            'weight_change' => 0.0,
            'progress_percent' => 0,
            'streak' => 0,
            'workouts_this_week' => 0,
            'planned_days_count' => 3,
            'workout_days_this_week' => [],
            'weight_chart' => ['labels' => [], 'data' => [], 'target' => 0.0],
            'workout_chart' => ['labels' => [], 'data' => []],
            'evaluation' => [
                'status' => 'Data Belum Cukup',
                'tone' => 'warning',
                'message' => 'Catat berat badan Anda minimal 2 kali dalam beberapa minggu untuk melihat analisis perkembangan dan evaluasi kepatuhan.',
            ],
            'recent_logs' => collect(),
        ];

        $bodyLogs = new \Illuminate\Pagination\LengthAwarePaginator(
            collect(), 0, 10, 1,
            ['path' => url('/_preview/progress'), 'query' => request()->query(), 'pageName' => 'body_page']
        );
        $workoutLogs = new \Illuminate\Pagination\LengthAwarePaginator(
            collect(), 0, 10, 1,
            ['path' => url('/_preview/progress'), 'query' => request()->query(), 'pageName' => 'workout_page']
        );

        return compact('profile', 'progress', 'bodyLogs', 'workoutLogs');
    }

    $today = \Carbon\Carbon::today();
    $bulanSingkat = [
        1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun',
        7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
    ];

    // 12 catatan berat badan (2 halaman pagination) tersebar ~11 minggu terakhir.
    $bodySeed = [
        [1, 58.5, 'Penimbangan pagi setelah jalan santai 20 menit.'],
        [8, 59.0, 'Mulai rutin minum air 2 liter sehari.'],
        [15, 59.4, 'Tidur lebih cukup, badan terasa lebih ringan.'],
        [22, 60.0, 'Penimbangan awal bulan.'],
        [29, 60.6, 'Kurangi minuman manis bertahap.'],
        [36, 61.2, 'Jalan cepat 3 kali minggu ini.'],
        [43, 61.8, 'Porsi nasi dikurangi sedikit.'],
        [50, 62.4, 'Mulai latihan beban ringan.'],
        [57, 63.0, 'Catatan awal setelah onboarding.'],
        [64, 63.5, 'Timbang sebelum sarapan.'],
        [71, 64.0, 'Konsistensi jalan pagi mulai terbentuk.'],
        [78, 64.5, 'Kondisi awal sebelum program.'],
    ];

    $sortedBodyLogs = collect($bodySeed)->map(function ($row, $index) use ($today) {
        [$daysAgo, $weight, $notes] = $row;
        $date = $today->copy()->subDays($daysAgo);
        $log = new \App\Models\BodyLog();
        $log->forceFill([
            'user_id' => 1,
            'weight_kg' => $weight,
            'bmi_value' => round($weight / (1.6 * 1.6), 1),
            'log_date' => $date->toDateString(),
            'notes' => $notes,
        ]);
        $log->id = 12 - $index;
        return $log;
    })->sortByDesc(fn ($log) => $log->log_date->timestamp)->values();

    // Riwayat latihan dummy yang selaras dengan grafik 8 minggu terakhir.
    $workoutSeed = [
        [1, 1, 32, 'Latihan pagi terasa ringan. Fokus menjaga punggung tetap netral saat wall push-up.'],
        [4, 4, 18, 'Peregangan dan jalan santai sore.'],
        [8, 2, 40, 'Beban dumbbell ringan, tambah 1 repetisi di set terakhir.'],
        [11, 1, 25, null],
        [15, 3, 35, 'Kardio ringan, napas lebih terkontrol.'],
        [22, 1, 30, 'Konsistensi mulai terasa, istirahat antar set pas.'],
        [29, 2, 38, 'Fokus postur punggung saat squat ringan.'],
        [36, 1, 28, 'Sesi singkat sebelum berangkat kerja.'],
        [50, null, 20, 'Jalan cepat keliling kompleks dilanjutkan peregangan.'],
    ];

    $workoutLogsCollection = collect($workoutSeed)->map(function ($row, $index) use ($today, $plans) {
        [$daysAgo, $planId, $duration, $notes] = $row;
        $date = $today->copy()->subDays($daysAgo)->setTime(7, 30);
        $log = new \App\Models\WorkoutLog();
        $log->forceFill([
            'user_id' => 1,
            'workout_plan_id' => $planId,
            'duration_minutes' => $duration,
            'notes' => $notes,
            'completed' => true,
            'completed_at' => $date,
            'created_at' => $date,
            'updated_at' => $date,
        ]);
        $log->id = $index + 1;
        if ($planId) {
            $plan = $plans->firstWhere('id', $planId);
            if ($plan) {
                $log->setRelation('workoutPlan', $plan);
            }
        }
        return $log;
    })->sortByDesc(fn ($log) => $log->completed_at->timestamp)->values();

    // Grafik berat badan: 8 catatan terakhir (urut lama -> baru).
    $chartLogs = $sortedBodyLogs->sortBy(fn ($log) => $log->log_date->timestamp)->take(-8)->values();
    $weightChartLabels = $chartLogs->map(fn ($log) => $log->log_date->format('j') . ' ' . $bulanSingkat[(int) $log->log_date->format('n')])->all();
    $weightChartData = $chartLogs->map(fn ($log) => (float) $log->weight_kg)->all();

    // Grafik latihan: jumlah sesi selesai per minggu untuk 8 minggu terakhir.
    $workoutChartLabels = [];
    $workoutChartData = [];
    for ($i = 7; $i >= 0; $i--) {
        $weekStart = now()->subWeeks($i)->startOfWeek();
        $weekEnd = now()->subWeeks($i)->endOfWeek();
        $count = $workoutLogsCollection->filter(function ($log) use ($weekStart, $weekEnd) {
            return $log->completed && $log->completed_at->between($weekStart, $weekEnd);
        })->count();
        $workoutChartLabels[] = 'Mgg ' . $weekStart->format('d/m');
        $workoutChartData[] = $count;
    }

    $workoutsThisWeek = $workoutLogsCollection->filter(function ($log) use ($today) {
        return $log->completed && $log->completed_at->between($today->copy()->startOfWeek(), $today->copy()->endOfWeek());
    })->count();

    $initialWeight = 64.5;
    $latestWeight = 58.5;
    $targetWeight = 54.0;
    $weightChange = round($latestWeight - $initialWeight, 1);
    $progressPercent = (int) round(min(100, abs($weightChange) / abs($initialWeight - $targetWeight) * 100));

    $progress = [
        'current_weight' => $latestWeight,
        'initial_weight' => $initialWeight,
        'target_weight' => $targetWeight,
        'weight_change' => $weightChange,
        'progress_percent' => $progressPercent,
        'streak' => 5,
        'workouts_this_week' => $workoutsThisWeek,
        'planned_days_count' => 3,
        'workout_days_this_week' => ['mon', 'wed', 'sat'],
        'weight_chart' => [
            'labels' => $weightChartLabels,
            'data' => $weightChartData,
            'target' => $targetWeight,
        ],
        'workout_chart' => [
            'labels' => $workoutChartLabels,
            'data' => $workoutChartData,
        ],
        'evaluation' => [
            'status' => 'Sesuai Target',
            'tone' => 'success',
            'message' => 'Luar biasa! Tren berat badan Anda konsisten menurun (6 kg). Pertahankan pola latihan dan defisit kalori Anda saat ini.',
        ],
        'recent_logs' => $sortedBodyLogs->take(10),
    ];

    $bodyPage = max(1, (int) request('body_page', 1));
    $bodyLogs = new \Illuminate\Pagination\LengthAwarePaginator(
        $sortedBodyLogs->forPage($bodyPage, 10)->values(),
        $sortedBodyLogs->count(),
        10,
        $bodyPage,
        ['path' => url('/_preview/progress'), 'query' => request()->query(), 'pageName' => 'body_page']
    );

    $workoutPage = max(1, (int) request('workout_page', 1));
    $workoutLogs = new \Illuminate\Pagination\LengthAwarePaginator(
        $workoutLogsCollection->forPage($workoutPage, 10)->values(),
        $workoutLogsCollection->count(),
        10,
        $workoutPage,
        ['path' => url('/_preview/progress'), 'query' => request()->query(), 'pageName' => 'workout_page']
    );

    return compact('profile', 'progress', 'bodyLogs', 'workoutLogs');
};

// FRONTEND-PREVIEW — Phase 11: helper data dummy halaman rekomendasi latihan (filter GET berfungsi).
$previewRecommendationData = function () use ($previewExerciseLibrary, $previewPlans): array {
    $empty = request()->boolean('empty');

    $equipmentNames = [
        'Tanpa Alat (Bodyweight)',
        'Dumbbell Ringan (1-3 kg)',
        'Matras Olahraga',
        'Resistance Band',
        'Kursi Kokoh',
        'Gym Lengkap',
    ];
    $conditionNames = [
        'Bebas Tekanan Lutut (Knee-Friendly)',
        'Ramah Punggung Bawah (Lower Back Safe)',
        'Ramah Pergelangan Tangan (Wrist Safe)',
        'Bebas Hentakan Tinggi (Low Impact)',
    ];

    $profileTools = ['Matras Olahraga', 'Dumbbell Ringan (1-3 kg)'];
    $profileConditions = ['Ramah Punggung Bawah (Lower Back Safe)'];

    $clean = fn ($value) => array_values(array_filter(
        array_map(fn ($item) => is_string($item) ? trim($item) : '', (array) $value),
        fn ($item) => $item !== ''
    ));

    $userTools = request()->has('tools') ? $clean(request()->input('tools', [])) : $profileTools;
    $userConditions = request()->has('conditions') ? $clean(request()->input('conditions', [])) : $profileConditions;

    $muscle = trim((string) request('muscle', ''));
    $level = trim((string) request('level', ''));
    $duration = max(0, (int) request('duration', 0));

    $all = $empty ? collect() : $previewExerciseLibrary()['all'];

    $candidates = $all
        ->when($muscle !== '', fn ($collection) => $collection->filter(
            fn ($exercise) => stripos((string) $exercise->primary_muscle, $muscle) !== false
        ))
        ->when($level !== '', fn ($collection) => $collection->filter(
            fn ($exercise) => (string) $exercise->difficulty === $level
        ))
        ->values();

    $filtered = app(\App\Services\RecommendationService::class)
        ->filterSafeExercises($candidates, $userTools, $userConditions);

    $estimateMinutes = fn ($exercise) => max(1, (int) ceil(
        max(1, (int) ($exercise->sets_default ?? 3))
        * (max(15, (int) ($exercise->duration_seconds ?? 45)) + 45) / 60
    ));

    if ($duration > 0) {
        $filtered['safe'] = $filtered['safe']
            ->filter(fn ($exercise) => $estimateMinutes($exercise) <= $duration)
            ->values();
        $filtered['excluded'] = $filtered['excluded']
            ->filter(fn ($exercise) => $estimateMinutes($exercise) <= $duration)
            ->values();
    }

    return [
        'safeExercises' => $filtered['safe'],
        'excludedExercises' => $filtered['excluded'],
        'userTools' => $userTools,
        'userConditions' => $userConditions,
        'equipmentList' => $equipmentNames,
        'conditionsList' => $conditionNames,
        'userPlans' => $previewPlans(),
        'favoriteIds' => [1, 3, 5],
    ];
};

// FRONTEND-PREVIEW — Phase 11: helper data dummy panduan nutrisi (pakai NutritionService asli).
$previewNutritionData = function (): array {
    $empty = request()->boolean('empty');
    $goalOptions = ['lose_weight', 'build_muscle', 'stamina', 'maintain'];
    $goal = in_array(request('goal'), $goalOptions, true) ? request('goal') : 'lose_weight';

    $profile = null;
    if (! $empty) {
        $profile = new \App\Models\UserProfile();
        $profile->forceFill([
            'gender' => 'wanita',
            'birth_date' => '1998-05-12',
            'height_cm' => 160,
            'current_weight_kg' => 58.5,
            'target_weight_kg' => 54,
            'target_weeks' => 8,
            'activity_level' => 'light',
            'fitness_level' => 'beginner',
            'goal_type' => $goal,
            'equipped_tools' => ['Matras Olahraga', 'Dumbbell Ringan (1-3 kg)'],
            'joint_conditions' => ['Ramah Punggung Bawah (Lower Back Safe)'],
            'streak_count' => 5,
            'last_active_at' => now(),
        ]);
    }

    $nutritionPlan = app(\App\Services\NutritionService::class)->calculatePlan($profile);

    // FRONTEND-PREVIEW — Tahap 4: dummy catatan makan & minum hari ini.
    $todayIntakeLogs = collect();
    if (! $empty) {
        $dummyLogs = [
            ['type' => 'water', 'meal_type' => null, 'label' => 'Air putih', 'calories' => null, 'amount_ml' => 250],
            ['type' => 'food', 'meal_type' => 'sarapan', 'label' => 'Oatmeal pisang & telur rebus', 'calories' => 320, 'amount_ml' => null],
            ['type' => 'water', 'meal_type' => null, 'label' => 'Air putih', 'calories' => null, 'amount_ml' => 500],
            ['type' => 'food', 'meal_type' => 'makan_siang', 'label' => 'Nasi merah + ayam panggang + sayur', 'calories' => 520, 'amount_ml' => null],
        ];
        $todayIntakeLogs = collect($dummyLogs)->values()->map(function ($row, $index) {
            $log = new \App\Models\IntakeLog();
            $log->forceFill(array_merge($row, [
                'log_date' => today()->toDateString(),
                'user_id' => 1,
            ]));
            $log->id = $index + 1;
            $log->exists = true;
            return $log;
        });
    }

    $intakeTotals = [
        'food_calories' => (int) $todayIntakeLogs->where('type', 'food')->sum('calories'),
        'water_ml' => (int) $todayIntakeLogs->where('type', 'water')->sum('amount_ml'),
        'food_count' => $todayIntakeLogs->where('type', 'food')->count(),
        'water_count' => $todayIntakeLogs->where('type', 'water')->count(),
    ];
    $waterTargetMl = (int) round((float) ($nutritionPlan['strategy']['water_target_liters'] ?? 2.5) * 1000);

    return [
        'user' => auth()->user(),
        'profile' => $profile,
        'nutritionPlan' => $nutritionPlan,
        'todayIntakeLogs' => $todayIntakeLogs,
        'intakeTotals' => $intakeTotals,
        'waterTargetMl' => $waterTargetMl,
    ];
};

// FRONTEND-PREVIEW — Phase 12: login admin dummy khusus halaman preview admin.
$previewAdminLogin = function () use ($previewLogin): void {
    $previewLogin();
    $admin = \Illuminate\Support\Facades\Auth::user();
    if ($admin) {
        $admin->forceFill(['role' => 'admin']);
        $admin->id = 1;
    }
};

// FRONTEND-PREVIEW — Phase 12: helper data dummy panel admin (semua master data CRUD + pengguna).
$previewAdminData = function () use ($previewExerciseLibrary): array {
    $empty = request()->boolean('empty');
    $now = \Carbon\Carbon::now();

    $equipmentNames = [
        'Tanpa Alat (Bodyweight)',
        'Dumbbell Ringan (1-3 kg)',
        'Matras Olahraga',
        'Resistance Band',
        'Kursi Kokoh',
        'Gym Lengkap',
    ];
    $conditionNames = [
        'Bebas Tekanan Lutut (Knee-Friendly)',
        'Ramah Punggung Bawah (Lower Back Safe)',
        'Ramah Pergelangan Tangan (Wrist Safe)',
        'Bebas Hentakan Tinggi (Low Impact)',
    ];

    // Gerakan latihan: lengkapi kategori dari pustaka dummy preview.
    $categories = ['Kekuatan', 'Mobilitas', 'Kardio', 'Keseimbangan', 'Kekuatan', 'Kardio'];
    $allExercises = $previewExerciseLibrary()['all']->values()->map(function ($exercise, $index) use ($categories) {
        $row = clone $exercise;
        $tools = array_map(
            fn ($tool) => $tool === 'Tanpa Alat' ? 'Tanpa Alat (Bodyweight)' : $tool,
            (array) ($row->required_tools ?? [])
        );
        $row->forceFill([
            'category' => $categories[$index % count($categories)],
            'required_tools' => array_values($tools),
            'image_path' => null,
        ]);
        $row->id = $index + 1;
        return $row;
    });

    // Pengguna dummy (id 1 = akun login preview agar tampil "Akun Anda").
    $userSeeds = [
        [1, 'Rina Pratiwi', 'rina.pratiwi@example.com', 'user', true, 2],
        [2, 'BugarKu Admin', 'admin@bugarku.id', 'admin', true, 5],
        [3, 'Budi Santoso', 'budi.santoso@example.com', 'user', true, 8],
        [4, 'Siti Aminah', 'siti.aminah@example.com', 'user', true, 11],
        [5, 'Andi Wijaya', 'andi.wijaya@example.com', 'user', false, 14],
        [6, 'Dewi Lestari', 'dewi.lestari@example.com', 'user', true, 18],
        [7, 'Rizky Pratama', 'rizky.pratama@example.com', 'user', true, 21],
        [8, 'Nurul Hidayah', 'nurul.hidayah@example.com', 'user', false, 26],
        [9, 'Fajar Nugroho', 'fajar.nugroho@example.com', 'user', true, 32],
        [10, 'Putri Maharani', 'putri.maharani@example.com', 'superadmin', true, 40],
    ];
    $allUsers = collect($userSeeds)->map(function ($seed, $index) use ($now) {
        [$id, $name, $email, $role, $active, $daysAgo] = $seed;
        $user = new \App\Models\User();
        $user->forceFill([
            'name' => $name,
            'email' => $email,
            'role' => $role,
            'is_active' => $active,
            'created_at' => $now->copy()->subDays($daysAgo)->setTime(9 + ($index % 8), 15, 0),
            'updated_at' => $now->copy()->subDays($daysAgo),
        ]);
        $user->id = $id;
        return $user;
    })->sortByDesc('created_at')->values();

    // Peralatan.
    $equipmentSeeds = [
        ['Tanpa Alat (Bodyweight)', 'bodyweight', 'dumbbell', 'Gerakan latihan yang memanfaatkan berat tubuh sendiri tanpa alat khusus.'],
        ['Dumbbell Ringan (1-3 kg)', 'dumbbell_ringan', 'dumbbell', 'Dumbbell ringan untuk latihan kekuatan pemula di rumah.'],
        ['Matras Olahraga', 'matras', 'activity', 'Matras anti-slip untuk latihan lantai, peregangan, dan latihan inti.'],
        ['Resistance Band', 'resistance_band', 'zap', 'Pita elastis untuk melatih kekuatan otot dengan beban ringan.'],
        ['Kursi Kokoh', 'kursi', 'list', 'Kursi stabil untuk latihan duduk, push-up miring, dan latihan sendi.'],
        ['Gym Lengkap', 'gym_lengkap', 'settings', 'Akses ke mesin dan beban lengkap di pusat kebugaran.'],
    ];
    $allEquipment = collect($equipmentSeeds)->map(function ($seed, $index) {
        [$name, $code, $icon, $description] = $seed;
        $item = new \App\Models\Equipment();
        $item->forceFill(compact('name', 'code', 'icon', 'description'));
        $item->id = $index + 1;
        return $item;
    });

    // Kondisi tubuh.
    $conditionSeeds = [
        ['Bebas Tekanan Lutut (Knee-Friendly)', 'knee_friendly', 'Gerakan aman untuk lutut yang sensitif atau dalam pemulihan cedera ringan.'],
        ['Ramah Punggung Bawah (Lower Back Safe)', 'lower_back_safe', 'Gerakan yang tidak membebani berlebihan pada punggung bawah.'],
        ['Ramah Pergelangan Tangan (Wrist Safe)', 'wrist_safe', 'Gerakan yang mengurangi tumpuan berat pada pergelangan tangan.'],
        ['Bebas Hentakan Tinggi (Low Impact)', 'low_impact', 'Gerakan tanpa lompatan agar nyaman bagi sendi.'],
        ['Nyeri Lutut Parah', 'severe_knee_pain', 'Kondisi nyeri lutut berat yang perlu menghindari gerakan bertumpu pada lutut.'],
    ];
    $allConditions = collect($conditionSeeds)->map(function ($seed, $index) {
        [$name, $code, $description] = $seed;
        $item = new \App\Models\JointCondition();
        $item->forceFill(compact('name', 'code', 'description'));
        $item->id = $index + 1;
        return $item;
    });
    // Samakan nama kondisi dengan daftar pilihan kontraindikasi gerakan.
    $conditionNames = $allConditions->pluck('name')->all();

    // Kutipan motivasi.
    $quoteSeeds = [
        ['Konsistensi mengalahkan intensitas. Latihan 15 menit hari ini lebih berharga daripada rencana dua jam yang tertunda.', 'Coach BugarKu', true],
        ['Tubuhmu mendengarkan setiap langkah kecil yang kamu ambil hari ini. Mulailah pelan, tetap rutin.', 'Tim BugarKu', true],
        ['Tidak perlu sempurna untuk mulai. Cukup mulai untuk menjadi lebih kuat.', 'Coach BugarKu', true],
        ['Istirahat juga bagian dari latihan. Beri tubuhmu waktu pulih agar esok lebih bertenaga.', 'Tim BugarKu', true],
        ['Gerakan yang paling baik adalah gerakan yang benar-benar kamu lakukan hari ini.', 'Coach BugarKu', false],
    ];
    $allQuotes = collect($quoteSeeds)->map(function ($seed, $index) {
        [$quoteText, $author, $active] = $seed;
        $item = new \App\Models\Quote();
        $item->forceFill([
            'quote_text' => $quoteText,
            'author' => $author,
            'is_active' => $active,
        ]);
        $item->id = $index + 1;
        return $item;
    });

    $paginate = function ($collection) use ($empty) {
        $items = $empty ? collect() : $collection;
        $page = max(1, (int) request('page', 1));
        return new \Illuminate\Pagination\LengthAwarePaginator(
            $items->forPage($page, 15)->values(),
            $items->count(),
            15,
            $page,
            ['path' => request()->url(), 'query' => request()->query()]
        );
    };

    $users = $paginate($allUsers);
    $latestUsers = $empty ? collect() : $allUsers->take(5)->values();

    $registrationChartLabels = $empty
        ? []
        : ['Mgg 1', 'Mgg 2', 'Mgg 3', 'Mgg 4', 'Mgg 5', 'Mgg 6', 'Mgg 7', 'Mgg 8'];
    $registrationChartData = $empty ? [] : [2, 5, 3, 7, 4, 8, 6, 9];

    $dashboard = [
        'totalUsers' => $empty ? 0 : 128,
        'activeUsers' => $empty ? 0 : 112,
        'totalExercises' => $empty ? 0 : $allExercises->count(),
        'totalPlans' => $empty ? 0 : 24,
        'registrationChartLabels' => $registrationChartLabels,
        'registrationChartData' => $registrationChartData,
        'latestUsers' => $latestUsers,
    ];

    return [
        'dashboard' => $dashboard,
        'exercises' => $paginate($allExercises),
        'equipment' => $paginate($allEquipment),
        'conditions' => $paginate($allConditions),
        'quotes' => $paginate($allQuotes),
        'users' => $users,
        'equipmentList' => $equipmentNames,
        'conditionsList' => $conditionNames,
        'allExercises' => $allExercises,
        'allEquipment' => $allEquipment,
        'allConditions' => $allConditions,
        'allQuotes' => $allQuotes,
    ];
};

Route::prefix('_preview')->group(function () use ($previewLogin, $previewExerciseLibrary, $previewPlans, $previewLogs, $previewProgressData, $previewRecommendationData, $previewNutritionData, $previewAdminLogin, $previewAdminData) {
    // Papan tinjau: semua komponen & varian design system Phase 1.
    Route::view('/ui', 'ui-preview')->name('preview.ui');

    // FRONTEND-PREVIEW — Phase 4: landing page dengan kutipan dummy.
    Route::get('/landing', function () {
        $quote = (object) [
            'quote_text' => 'Satu langkah kecil hari ini lebih baik daripada seratus rencana besok.',
            'author' => 'Coach BugarKu',
        ];

        return view('landing', compact('quote'));
    })->name('preview.landing');

    // FRONTEND-PREVIEW — Phase 4: kalkulator BMI beserta contoh hasil server.
    // Tambahkan ?auth=1 untuk melihat tombol "Simpan ke Riwayat" sebagai user login (Phase 9).
    Route::get('/bmi', function () use ($previewLogin) {
        if (request()->boolean('auth')) {
            $previewLogin();
        }
        $inputs = ['gender' => 'pria', 'age' => 25, 'height' => 165, 'weight' => 60];
        $result = [
            'bmi' => 22.0,
            'category' => 'Normal',
            'badge_color' => 'emerald',
            'badge_tone' => 'bmi-normal',
            'min_ideal_weight' => 50.4,
            'max_ideal_weight' => 68.1,
            'gauge_percentage' => 40.0,
            'advice' => 'Selamat! Berat badan Anda berada pada rentang ideal dan sehat. Pertahankan konsistensi latihan rutin dan pola makan seimbang untuk menjaga kebugaran tubuh serta kekuatan sendi.',
        ];

        return view('bmi', compact('inputs', 'result'));
    })->name('preview.bmi');

    // FRONTEND-PREVIEW — Phase 5: wizard onboarding dengan daftar alat & kondisi dummy.
    Route::get('/onboarding', function () {
        $equipment = [
            'Tanpa Alat (Bodyweight)',
            'Dumbbell Ringan (1-3 kg)',
            'Matras Olahraga',
            'Resistance Band',
            'Kursi Kokoh',
            'Gym Lengkap',
        ];

        $conditions = [
            'Bebas Tekanan Lutut (Knee-Friendly)',
            'Ramah Punggung Bawah (Lower Back Safe)',
            'Ramah Pergelangan Tangan (Wrist Safe)',
            'Bebas Hentakan Tinggi (Low Impact)',
        ];

        return view('onboarding', compact('equipment', 'conditions'));
    })->name('preview.onboarding');

    // FRONTEND-PREVIEW — Phase 5: halaman profil dengan user, profil, BMI, dan riwayat dummy.
    Route::get('/profile', function () {
        $user = new \App\Models\User();
        $user->forceFill([
            'name' => 'Rina Pratiwi',
            'email' => 'rina.pratiwi@example.com',
        ]);
        $user->id = 1;
        \Illuminate\Support\Facades\Auth::setUser($user);

        $profile = new \App\Models\UserProfile();
        $profile->forceFill([
            'gender' => 'wanita',
            'birth_date' => '1998-05-12',
            'height_cm' => 160,
            'current_weight_kg' => 58.5,
            'target_weight_kg' => 54,
            'target_weeks' => 8,
            'activity_level' => 'light',
            'fitness_level' => 'beginner',
            'goal_type' => 'lose_weight',
            'equipped_tools' => ['Matras Olahraga', 'Dumbbell Ringan (1-3 kg)'],
            'joint_conditions' => ['Bebas Tekanan Lutut (Knee-Friendly)'],
            'streak_count' => 5,
            'last_active_at' => now(),
        ]);

        $bmiData = [
            'bmi' => 22.9,
            'category' => 'Normal',
            'badge_color' => 'emerald',
            'badge_tone' => 'bmi-normal',
            'min_ideal_weight' => 47.4,
            'max_ideal_weight' => 64.0,
            'gauge_percentage' => 44.5,
            'advice' => 'Selamat! Berat badan Anda berada pada rentang ideal dan sehat. Pertahankan konsistensi latihan rutin dan pola makan seimbang untuk menjaga kebugaran tubuh serta kekuatan sendi.',
        ];

        $bodyLogs = collect([
            new \App\Models\BodyLog([
                'weight_kg' => 58.5,
                'bmi_value' => 22.9,
                'log_date' => '2026-12-14',
                'notes' => 'Penimbangan pagi setelah jalan santai 20 menit.',
            ]),
            new \App\Models\BodyLog([
                'weight_kg' => 59.2,
                'bmi_value' => 23.1,
                'log_date' => '2026-12-07',
                'notes' => 'Mulai rutin minum air 2 liter sehari.',
            ]),
            new \App\Models\BodyLog([
                'weight_kg' => 60.0,
                'bmi_value' => 23.4,
                'log_date' => '2026-11-30',
                'notes' => 'Penimbangan awal bulan.',
            ]),
            new \App\Models\BodyLog([
                'weight_kg' => 60.8,
                'bmi_value' => 23.8,
                'log_date' => '2026-11-23',
                'notes' => 'Catatan awal dari onboarding.',
            ]),
        ]);

        $equipmentList = [
            'Tanpa Alat (Bodyweight)',
            'Dumbbell Ringan (1-3 kg)',
            'Matras Olahraga',
            'Resistance Band',
            'Kursi Kokoh',
            'Gym Lengkap',
        ];

        $conditionsList = [
            'Bebas Tekanan Lutut (Knee-Friendly)',
            'Ramah Punggung Bawah (Lower Back Safe)',
            'Ramah Pergelangan Tangan (Wrist Safe)',
            'Bebas Hentakan Tinggi (Low Impact)',
        ];

        return view('profile.edit', compact(
            'user', 'profile', 'bmiData', 'bodyLogs', 'equipmentList', 'conditionsList'
        ));
    })->name('preview.profile');

    // FRONTEND-PREVIEW — Phase 7: daftar program latihan (dengan pencarian & filter dummy).
    Route::get('/programs', function () use ($previewLogin, $previewPlans) {
        $previewLogin();
        $all = $previewPlans();
        $search = trim((string) request('search', ''));
        $goal = (string) request('goal', '');

        $filtered = $all
            ->when($search !== '', fn ($collection) => $collection->filter(fn ($plan) => stripos($plan->name, $search) !== false))
            ->when($goal !== '', fn ($collection) => $collection->filter(fn ($plan) => $plan->goal_type === $goal))
            ->values();

        $plans = new \Illuminate\Pagination\LengthAwarePaginator(
            $filtered,
            $filtered->count(),
            9,
            1,
            ['path' => url('/_preview/programs'), 'query' => request()->query()]
        );

        return view('programs.index', [
            'plans' => $plans,
            'programTemplates' => \App\Support\ProgramTemplates::all(),
            'templateBaseUrl' => url('/_preview/programs/create'),
        ]);
    })->name('preview.programs');

    // FRONTEND-PREVIEW — Phase 7 & Tahap 4: form buat program dengan data gerakan dummy + template.
    // Coba ?template=rumah-pemula|otot-ringan|stamina-harian untuk mengisi form dari template.
    Route::get('/programs/create', function () use ($previewLogin, $previewExerciseLibrary) {
        $previewLogin();
        $library = $previewExerciseLibrary();

        $programTemplates = \App\Support\ProgramTemplates::all();
        $selectedTemplate = \App\Support\ProgramTemplates::find((string) request('template', ''));
        $templatePrefill = null;
        if ($selectedTemplate) {
            $templatePrefill = array_merge($selectedTemplate, [
                'items' => \App\Support\ProgramTemplates::resolveItems($selectedTemplate, $library['all']),
            ]);
        }

        return view('programs.create', [
            'allExercises' => $library['all'],
            'safeExercises' => $library['safe'],
            'excludedExercises' => $library['excluded'],
            'programTemplates' => $programTemplates,
            'templatePrefill' => $templatePrefill,
            'templateBaseUrl' => url('/_preview/programs/create'),
        ]);
    })->name('preview.programs.create');

    // FRONTEND-PREVIEW — Phase 7: form edit program dengan data program dummy.
    Route::get('/programs/edit', function () use ($previewLogin, $previewExerciseLibrary, $previewPlans) {
        $previewLogin();
        $library = $previewExerciseLibrary();
        $plan = $previewPlans()->firstWhere('id', 2);

        return view('programs.edit', [
            'plan' => $plan,
            'allExercises' => $library['all'],
            'safeExercises' => $library['safe'],
            'excludedExercises' => $library['excluded'],
        ]);
    })->name('preview.programs.edit');

    // FRONTEND-PREVIEW — Phase 7 & Tahap 4: halaman detail program dengan data dummy + contoh pengingat.
    Route::get('/programs/show', function () use ($previewLogin, $previewPlans) {
        $previewLogin();
        $plan = $previewPlans()->firstWhere('id', 1);
        $reminder = request()->boolean('no-reminder')
            ? null
            : (object) ['reminder_time' => '17:00', 'is_active' => true];

        return view('programs.show', compact('plan', 'reminder'));
    })->name('preview.programs.show');

    // FRONTEND-PREVIEW — Phase 8: halaman sesi latihan interaktif dengan data dummy.
    Route::get('/programs/session', function () use ($previewLogin, $previewPlans) {
        $previewLogin();
        $plan = $previewPlans()->firstWhere('id', 1);

        return view('programs.session', compact('plan'));
    })->name('preview.programs.session');

    // FRONTEND-PREVIEW — Phase 8: riwayat latihan dengan filter bulan dummy.
    Route::get('/workout-logs', function () use ($previewLogin, $previewPlans, $previewLogs) {
        $previewLogin();
        $plans = $previewPlans();
        $all = $previewLogs();
        $month = trim((string) request('month', ''));

        $filtered = $all
            ->when($month !== '', function ($collection) use ($month) {
                return $collection->filter(function ($log) use ($month) {
                    $date = $log->completed_at ?? $log->created_at;
                    return $date && $date->format('Y-m') === $month;
                });
            })
            ->values();

        $logs = new \Illuminate\Pagination\LengthAwarePaginator(
            $filtered,
            $filtered->count(),
            15,
            1,
            ['path' => url('/_preview/workout-logs'), 'query' => request()->query()]
        );

        return view('workout-logs.index', compact('logs', 'plans'));
    })->name('preview.workout-logs');

    // FRONTEND-PREVIEW — Phase 9: halaman progres, riwayat berat badan, dan evaluasi.
    // Coba ?empty=1 untuk empty state (tanpa data), atau ?body_page=2 untuk halaman kedua tabel berat badan.
    Route::get('/progress', function () use ($previewLogin, $previewProgressData) {
        $previewLogin();
        $user = auth()->user();
        $empty = request()->boolean('empty');

        extract($previewProgressData($empty), EXTR_OVERWRITE);

        $user->setRelation('profile', $profile);

        return view('progress', compact('user', 'profile', 'progress', 'bodyLogs', 'workoutLogs'));
    })->name('preview.progress');

    // FRONTEND-PREVIEW - Pusat navigasi Jelajahi (akses cepat fitur pendukung mobile).
    Route::get('/explore', function () use ($previewLogin) {
        $previewLogin();

        return view('explore');
    })->name('preview.explore');

    // FRONTEND-PREVIEW - Phase 10: dashboard pengguna dengan data dummy.
    // Coba ?empty=1 untuk pengguna baru tanpa data, atau ?rest=1 untuk hari tanpa jadwal latihan.
    Route::get('/dashboard', function () use ($previewLogin, $previewProgressData, $previewPlans) {
        $previewLogin();
        $user = auth()->user();
        $empty = request()->boolean('empty');

        $data = $previewProgressData($empty);
        $profile = $empty ? null : $data['profile'];
        $progress = $data['progress'];
        if ($empty) {
            $progress['planned_days_count'] = 0;
        }

        $user->setRelation('profile', $profile);

        $bmiData = $empty ? null : [
            'bmi' => 22.9,
            'category' => 'Normal',
            'badge_color' => 'emerald',
            'badge_tone' => 'bmi-normal',
            'min_ideal_weight' => 47.4,
            'max_ideal_weight' => 64.0,
            'gauge_percentage' => 44.5,
            'advice' => 'Selamat! Berat badan Anda berada pada rentang ideal dan sehat. Pertahankan konsistensi latihan rutin dan pola makan seimbang untuk menjaga kebugaran tubuh serta kekuatan sendi.',
        ];

        $plans = $previewPlans();
        $activePlan = $empty ? null : $plans->firstWhere('id', 1);
        $todayPlan = (! $empty && ! request()->boolean('rest')) ? $activePlan : null;

        $bulanIndo = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];
        $hariIndo = [
            'Sunday' => 'Minggu',
            'Monday' => 'Senin',
            'Tuesday' => 'Selasa',
            'Wednesday' => 'Rabu',
            'Thursday' => 'Kamis',
            'Friday' => 'Jumat',
            'Saturday' => 'Sabtu',
        ];
        $now = \Carbon\Carbon::now();
        $todayIndonesian = ($hariIndo[$now->dayName] ?? $now->dayName) . ', '
            . $now->format('d') . ' '
            . $bulanIndo[(int) $now->format('n')] . ' '
            . $now->format('Y');

        $quote = $empty
            ? (object) [
                'quote_text' => 'Setiap langkah kecil hari ini adalah awal dari kebiasaan sehat yang bertahan lama.',
                'author' => 'Coach BugarKu',
            ]
            : (object) [
                'quote_text' => 'Konsistensi mengalahkan intensitas. Latihan 15 menit hari ini lebih berharga daripada rencana dua jam yang tertunda.',
                'author' => 'Coach BugarKu',
            ];

        // FRONTEND-PREVIEW — Tahap 4: contoh pengingat jadwal hari ini di Dashboard.
        $todayReminders = [];
        if (! $empty && $activePlan) {
            $todayReminders[] = [
                'plan' => $activePlan,
                'time' => '17:00',
                'due' => \Carbon\Carbon::now()->format('H:i') >= '17:00',
            ];
        }

        return view('dashboard', compact(
            'user',
            'profile',
            'todayIndonesian',
            'bmiData',
            'progress',
            'activePlan',
            'todayPlan',
            'todayReminders',
            'quote'
        ));
    })->name('preview.dashboard');

    // FRONTEND-PREVIEW — Phase 11: rekomendasi latihan dengan filter alat, kondisi, otot, level, durasi.
    // Coba ?empty=1 untuk daftar kosong, atau ubah query filter lewat form.
    Route::get('/recommendations', function () use ($previewLogin, $previewRecommendationData) {
        $previewLogin();

        return view('recommendations', $previewRecommendationData());
    })->name('preview.recommendations');

    // FRONTEND-PREVIEW — Katalog semua gerakan dan halaman detail gerakan untuk pengguna.
    // Coba ?favorite=1 (Favorit Saya) dan ?suitable=1 (Sesuai Alat Saya) untuk filter Tahap 3.
    Route::get('/exercises', function () use ($previewLogin, $previewExerciseLibrary) {
        $previewLogin();
        $search = trim((string) request('search', ''));
        $level = trim((string) request('level', ''));
        $muscle = trim((string) request('muscle', ''));
        $suitable = request('suitable') === '1';
        $favorite = request('favorite') === '1';
        $favoriteIds = [1, 3, 5];
        $userTools = ['Matras Olahraga', 'Dumbbell Ringan (1-3 kg)'];
        $all = $previewExerciseLibrary()['all'];
        $filtered = $all
            ->when($search !== '', fn ($items) => $items->filter(fn ($exercise) => stripos((string) ($exercise->name ?? ''), $search) !== false
                || stripos((string) ($exercise->primary_muscle ?? ''), $search) !== false
                || stripos((string) ($exercise->category ?? ''), $search) !== false))
            ->when($level !== '', fn ($items) => $items->filter(fn ($exercise) => (string) ($exercise->difficulty ?? '') === $level))
            ->when($muscle !== '', fn ($items) => $items->filter(fn ($exercise) => (string) ($exercise->primary_muscle ?? '') === $muscle))
            ->when($suitable, fn ($items) => app(\App\Services\RecommendationService::class)->filterByTools($items, $userTools))
            ->when($favorite, fn ($items) => $items->filter(fn ($exercise) => in_array((int) ($exercise->id ?? 0), $favoriteIds, true))->values())
            ->values();
        $currentPage = \Illuminate\Pagination\Paginator::resolveCurrentPage('page');
        $perPage = 9;
        $exercises = new \Illuminate\Pagination\LengthAwarePaginator(
            $filtered->forPage($currentPage, $perPage)->values(),
            $filtered->count(),
            $perPage,
            $currentPage,
            ['path' => request()->url(), 'query' => request()->query()]
        );
        $muscleOptions = $all
            ->map(fn ($exercise) => trim((string) ($exercise->primary_muscle ?? '')))
            ->filter()
            ->unique()
            ->sort()
            ->values();

        $favoriteCount = count($favoriteIds);

        return view('exercises.index', array_merge(compact(
            'exercises', 'search', 'level', 'muscle', 'muscleOptions',
            'suitable', 'favorite', 'favoriteIds', 'favoriteCount', 'userTools'
        ), ['formAction' => request()->url()]));
    })->name('preview.exercises');

    Route::get('/exercises/show', function () use ($previewLogin, $previewExerciseLibrary) {
        $previewLogin();
        $exercise = $previewExerciseLibrary()['all']->first();
        $isFavorited = true;

        return view('exercises.show', compact('exercise', 'isFavorited'));
    })->name('preview.exercises.show');

    // FRONTEND-PREVIEW — Phase 11: panduan nutrisi dengan target kalori & makro dari profil dummy.
    // Coba ?empty=1 untuk data profil kosong, atau ?goal=build_muscle|stamina|maintain.
    Route::get('/nutrition', function () use ($previewLogin, $previewNutritionData) {
        $previewLogin();

        return view('nutrition', $previewNutritionData());
    })->name('preview.nutrition');

    // FRONTEND-PREVIEW — Phase 12: panel admin (dashboard, CRUD master data, pengguna).
    // Coba ?empty=1 untuk data kosong; ?error=1 pada daftar gerakan untuk banner error hapus gerakan terpakai.
    Route::get('/admin', function () use ($previewAdminLogin, $previewAdminData) {
        $previewAdminLogin();
        $data = $previewAdminData();

        return view('admin.dashboard', $data['dashboard']);
    })->name('preview.admin');

    Route::get('/admin/exercises', function () use ($previewAdminLogin, $previewAdminData) {
        $previewAdminLogin();
        $data = $previewAdminData();

        if (request()->boolean('error')) {
            session()->flash(
                'error',
                'Gerakan "Wall Push-up" masih digunakan di 2 program latihan. Nonaktifkan saja gerakan ini daripada menghapusnya agar program pengguna tetap aman.'
            );
        }

        return view('admin.exercises.index', [
            'exercises' => $data['exercises'],
            'equipmentList' => $data['equipmentList'],
            'conditionsList' => $data['conditionsList'],
        ]);
    })->name('preview.admin.exercises');

    Route::get('/admin/exercises/create', function () use ($previewAdminLogin, $previewAdminData) {
        $previewAdminLogin();
        $data = $previewAdminData();

        return view('admin.exercises.create', [
            'equipmentList' => $data['equipmentList'],
            'conditionsList' => $data['conditionsList'],
        ]);
    })->name('preview.admin.exercises.create');

    Route::get('/admin/exercises/edit', function () use ($previewAdminLogin, $previewAdminData) {
        $previewAdminLogin();
        $data = $previewAdminData();

        return view('admin.exercises.edit', [
            'exercise' => $data['allExercises']->first(),
            'equipmentList' => $data['equipmentList'],
            'conditionsList' => $data['conditionsList'],
        ]);
    })->name('preview.admin.exercises.edit');

    Route::get('/admin/exercises/show', function () use ($previewAdminLogin, $previewAdminData) {
        $previewAdminLogin();
        $data = $previewAdminData();

        return view('admin.exercises.show', [
            'exercise' => $data['allExercises']->first(),
        ]);
    })->name('preview.admin.exercises.show');

    Route::get('/admin/equipment', function () use ($previewAdminLogin, $previewAdminData) {
        $previewAdminLogin();
        $data = $previewAdminData();

        return view('admin.equipment.index', ['equipment' => $data['equipment']]);
    })->name('preview.admin.equipment');

    Route::get('/admin/equipment/create', function () use ($previewAdminLogin) {
        $previewAdminLogin();

        return view('admin.equipment.create');
    })->name('preview.admin.equipment.create');

    Route::get('/admin/equipment/edit', function () use ($previewAdminLogin, $previewAdminData) {
        $previewAdminLogin();
        $data = $previewAdminData();

        return view('admin.equipment.edit', ['equipment' => $data['allEquipment']->first()]);
    })->name('preview.admin.equipment.edit');

    Route::get('/admin/conditions', function () use ($previewAdminLogin, $previewAdminData) {
        $previewAdminLogin();
        $data = $previewAdminData();

        return view('admin.conditions.index', ['conditions' => $data['conditions']]);
    })->name('preview.admin.conditions');

    Route::get('/admin/conditions/create', function () use ($previewAdminLogin) {
        $previewAdminLogin();

        return view('admin.conditions.create');
    })->name('preview.admin.conditions.create');

    Route::get('/admin/conditions/edit', function () use ($previewAdminLogin, $previewAdminData) {
        $previewAdminLogin();
        $data = $previewAdminData();

        return view('admin.conditions.edit', ['condition' => $data['allConditions']->first()]);
    })->name('preview.admin.conditions.edit');

    Route::get('/admin/quotes', function () use ($previewAdminLogin, $previewAdminData) {
        $previewAdminLogin();
        $data = $previewAdminData();

        return view('admin.quotes.index', ['quotes' => $data['quotes']]);
    })->name('preview.admin.quotes');

    Route::get('/admin/quotes/create', function () use ($previewAdminLogin) {
        $previewAdminLogin();

        return view('admin.quotes.create');
    })->name('preview.admin.quotes.create');

    Route::get('/admin/quotes/edit', function () use ($previewAdminLogin, $previewAdminData) {
        $previewAdminLogin();
        $data = $previewAdminData();

        return view('admin.quotes.edit', ['quote' => $data['allQuotes']->first()]);
    })->name('preview.admin.quotes.edit');

    Route::get('/admin/users', function () use ($previewAdminLogin, $previewAdminData) {
        $previewAdminLogin();
        $data = $previewAdminData();

        return view('admin.users.index', ['users' => $data['users']]);
    })->name('preview.admin.users');
});
