# Permintaan Frontend ke Backend

Daftar kebutuhan frontend yang BELUM ada di sisi backend. Jangan dijawab di
repo frontend; backend membangunnya di scope backend.

## Status Phase 1–7

Phase 1–7 tidak meminta endpoint baru. Frontend sudah memakai kontrak yang ada:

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

### Catatan untuk tim backend (bukan permintaan endpoint)

- Perubahan backend terbaru (`9d417b7`) sudah menambahkan "Gym Lengkap" di
  fallback onboarding/profil dan `APP_KEY` di `phpunit.xml`; terima kasih.
- `ProfileController` belum memiliki endpoint untuk mengubah data fisik
  (`gender`, `birth_date`, `height_cm`, `current_weight_kg`) secara langsung.
  Tab Data Diri di profil bersifat read-only dan tombol "Perbarui Data"
  diarahkan ke wizard `/onboarding`. Beri tahu frontend bila nanti ingin form
  edit data fisik inline.
- Tombol "Mulai Latihan" di halaman detail program (`programs.show`) masih
  disabled sampai Phase 8 (sesuai `agent.md`). Route `programs.session` dan
  `workout-logs.store` sudah tersedia untuk dipakai saat itu.
- `WorkoutPlanStoreRequest` saat ini membolehkan `items.*.exercise_id` null.
  Frontend mewajibkan user memilih gerakan per baris lewat validasi klien,
  tetapi backend tetap perlu memastikan item tanpa `exercise_id` aman ditangani
  bila request dikirim langsung.
- Untuk Phase 9 nanti, tombol "Simpan ke Riwayat" di halaman BMI akan memakai
  `POST /body-logs` (`weight_kg`, `log_date`) yang route-nya sudah ada.
- Status `php artisan test` per Phase 7: 31 lulus, 1 gagal, 6 error. Semua
  kegagalan berasal dari skema test backend (tabel `user_profiles` belum ada,
  kolom `users.is_active` dan `users.role` belum ada di migrasi), bukan dari
  view frontend. Mohon dilengkapi agar feature test hijau.
