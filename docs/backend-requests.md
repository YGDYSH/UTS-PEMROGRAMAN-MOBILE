# Permintaan Frontend ke Backend

Daftar kebutuhan frontend yang BELUM ada di sisi backend. Jangan dijawab di
repo frontend; backend membangunnya di scope backend.

## Status Phase 1–8

Phase 1–7 tidak meminta endpoint baru; Phase 8 membutuhkan satu endpoint
`workout-logs.update` (lihat bagian "Kebutuhan endpoint Phase 8"). Frontend
sudah memakai kontrak yang ada:

- Route auth (`/login`, `/register`, `/logout`, lupa/reset/konfirmasi password,
  verifikasi email) dan view `auth.*` sudah tersedia; frontend hanya me-restyle
  view. Error page kustom (`errors.403/404/419/500`) memakai layout publik.
- Landing memakai `$quote` (object `quote_text`, `author`) dari `PublicController`.
- BMI memakai `GET/POST /kalkulator-bmi` (`$inputs`, `$result`) dan field
  `gender`, `age`, `height`, `weight`; logika live preview disamakan dengan
  `BmiService`.
- Onboarding memakai `GET/POST /onboarding` (`$equipment`, `$conditions`) dan
  field `gender`, `birth_date`, `height_cm`, `current_weight_kg`,
  `activity_level`, `fitness_level`, `goal_type`, `target_weight_kg`,
  `target_weeks`, `equipped_tools[]`, `joint_conditions[]`.
- Profil memakai `GET /profile` (`$user`, `$profile`, `$bmiData`, `$bodyLogs`,
  `$equipmentList`, `$conditionsList`) serta route PATCH `profile.update`,
  `profile.goal.update`, `profile.equipment.update`,
  `profile.conditions.update`, `profile.password.update`, dan DELETE
  `profile.destroy`. Error validasi hapus akun dibaca dari error bag
  `userDeletion` (`password`).
- Program latihan memakai resource `programs.*`:
  - `index`: `$plans` paginator (`search`, `goal` query string) dengan relasi
    `items.exercise`.
  - `create`/`edit`: `$plan` (edit), `$allExercises`, `$safeExercises`,
    `$excludedExercises`; frontend membaca flag dinamis `is_conflict` dan
    `exclude_reason` dari hasil `RecommendationService::filterSafeExercises`.
  - `show`: `$plan` dengan `items.exercise`.
  - `store`/`update`: field `name`, `goal_type`, `days[]`, `notes`, dan
    `items[i][exercise_id|sets|reps|rest_seconds|unit|sort_order]` sesuai
    `WorkoutPlanStoreRequest`.
  - `auto`: tombol "Buat Program Otomatis" mengirim `POST /programs/auto`
    dengan body JSON `{ goal_type, days_per_week }`, header `X-CSRF-TOKEN` dan
    `Accept: application/json`, lalu memakai response JSON
    `{ name, goal_type, days, notes, items[] }`.
- Sesi latihan memakai `GET /programs/{plan}/session` (`programs.session`,
  `$plan` dengan `items.exercise`) dan menyimpan hasil lewat
  `POST /workout-logs` (`workout-logs.store`).
- Riwayat latihan memakai `GET /workout-logs` (`workout-logs.index`: `$logs`
  paginator 15 dengan relasi `workoutPlan` & `exercise`, filter `month=YYYY-MM`;
  `$plans` collection program milik user), `POST /workout-logs`, dan
  `DELETE /workout-logs/{workout_log}` (`workout-logs.destroy`).

### Kebutuhan endpoint Phase 8 (BELUM ada)

1. **`PUT/PATCH /workout-logs/{workout_log}` — `workout-logs.update`**
   - `WorkoutLogController` saat ini hanya punya `index`, `store`, `destroy`
     (`Route::resource('workout-logs', ...)->only(['index','store','destroy'])`).
   - Spesifikasi Phase 8 meminta aksi **edit** catatan latihan di halaman
     `/workout-logs`. Modal edit di view sudah ada dan mengirim form
     `PUT /workout-logs/{id}` dengan `@csrf`, `@method('PUT')`, serta field
     `workout_plan_id`, `duration_minutes`, `notes`, `completed` (hidden `1`).
   - Mohon tambahkan route `PUT/PATCH /workout-logs/{workout_log}`
     (`workout-logs.update`), method `update` di `WorkoutLogController` dengan
     cek kepemilikan/admin seperti `destroy`, dan request validasi (aturan sama
     dengan `WorkoutLogStoreRequest`: `workout_plan_id` nullable integer,
     `duration_minutes` required integer 1–360, `notes` nullable string max
     1000, `completed` nullable boolean). Redirect kembali ke
     `workout-logs.index` (atau `back()`) dengan flash sukses.
   - View `workout-logs.index` otomatis memakai `route('workout-logs.update',
     $log)` begitu route bernama tersebut tersedia; sebelum itu submit edit
     akan mendapat 405 dari backend.

### Catatan untuk tim backend (bukan permintaan endpoint)

- Perubahan backend terbaru (`9d417b7`) sudah menambahkan "Gym Lengkap" di
  fallback onboarding/profil dan `APP_KEY` di `phpunit.xml`; terima kasih.
- `ProfileController` belum memiliki endpoint untuk mengubah data fisik
  (`gender`, `birth_date`, `height_cm`, `current_weight_kg`) secara langsung.
  Tab Data Diri di profil bersifat read-only dan tombol "Perbarui Data"
  diarahkan ke wizard `/onboarding`. Beri tahu frontend bila nanti ingin form
  edit data fisik inline.
- Tombol "Mulai Latihan" di halaman detail program (`programs.show`) sudah
  aktif menuju `route('programs.session', $plan)` sejak Phase 8 (tetap
  disabled bila program belum punya gerakan). Route `programs.session` dan
  `workout-logs.store` sudah terpakai.
- Form selesai sesi mengirim `workout_plan_id`, `duration_minutes`, `notes`,
  `completed=1` (tanpa `exercise_id`); form tambah manual mengirim field yang
  sama dengan `workout_plan_id` opsional. Setelah `store`, controller
  me-redirect ke `route('progress')`; karena view `progress` baru dibuat pada
  Phase 9, `ProgressController@index` saat ini fallback ke `dashboard`. Mohon
  pastikan redirect ke `progress` tetap valid setelah halaman progress dibuat.
- `WorkoutLogStoreRequest` membolehkan `workout_plan_id` dan `exercise_id`
  berupa integer apa pun tanpa validasi `exists`/kepemilikan. Frontend hanya
  menawarkan program milik user di form manual, tetapi backend sebaiknya tetap
  memvalidasi bahwa `workout_plan_id` milik user dan `exercise_id` valid bila
  request dikirim langsung.
- `WorkoutPlanStoreRequest` saat ini membolehkan `items.*.exercise_id` null.
  Frontend mewajibkan user memilih gerakan per baris lewat validasi klien,
  tetapi backend tetap perlu memastikan item tanpa `exercise_id` aman ditangani
  bila request dikirim langsung.
- Untuk Phase 9 nanti, tombol "Simpan ke Riwayat" di halaman BMI akan memakai
  `POST /body-logs` (`weight_kg`, `log_date`) yang route-nya sudah ada.
- Status `php artisan test` per Phase 8 (setelah PR #3 di-merge, total 42 test):
  31 lulus, 1 gagal, 10 error. Kegagalan tetap berasal dari skema test backend
  (`ProfileTest`: tabel `user_profiles` belum ada di migrasi test; test lain:
  kolom `users.is_active` dan `users.role` belum ada di migrasi/SQLite test),
  bukan dari view frontend. Mohon dilengkapi agar feature test hijau.
