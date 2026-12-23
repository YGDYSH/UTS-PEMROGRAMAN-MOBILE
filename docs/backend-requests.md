# Permintaan Frontend ke Backend

Daftar kebutuhan frontend yang BELUM ada di sisi backend. Jangan dijawab di
repo frontend; backend membangunnya di scope backend.

> **Update 23 Des 2026:** Skema database (11 migrasi + 6 seeder) sudah
> dilengkapi dan `php artisan test` hijau (62 test, 363 assertion). Endpoint
> `workout-logs.update`, `body-logs.update`, filter `duration` rekomendasi,
> normalisasi nama alat, penyimpanan keputusan evaluasi
> (`POST /progress/evaluation`), dan tambah satu gerakan ke program
> (`POST /programs/{program}/items`) sudah tersedia. Validasi kepemilikan
> `workout_plan_id`/`exercise_id` pada log latihan juga sudah ada di
> `WorkoutLogStoreRequest`. QA manual HTTP (23 Des 2026):
> 148 pengecekan + 22 pengecekan role/admin + 19 pengecekan fitur opsional
> lulus. Ringkasan lengkap ada di `docs/catatan-backend.md`.

## Status Phase 1-12

Phase 1–7 tidak meminta endpoint baru; Phase 8 membutuhkan endpoint
`workout-logs.update`, Phase 9 membutuhkan `body-logs.update` serta (opsional)
penyimpanan keputusan evaluasi, Phase 10 tidak meminta endpoint baru, dan
Phase 11 tidak meminta endpoint wajib baru tetapi mencatat dua gap opsional:
filter `duration` pada rekomendasi dan penambahan satu gerakan tanpa replace
seluruh item program (lihat bagian "Kebutuhan endpoint Phase 11").
Frontend sudah memakai kontrak yang ada:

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
- Progres memakai `GET /progress` (`progress`: `$user`, `$profile`, `$progress`
  dari `ProgressService::getUserProgress`, `$bodyLogs` paginator `body_page`,
  `$workoutLogs` paginator `workout_page`), `POST /body-logs`
  (`body-logs.store`: `weight_kg`, `log_date`, `notes`), dan
  `DELETE /body-logs/{body_log}` (`body-logs.destroy`). Tombol "Simpan ke
  Riwayat" di halaman BMI sudah aktif untuk user login dan memakai
  `body-logs.store`.
- Dashboard memakai `GET /dashboard` (`dashboard`: `$user`, `$profile`,
  `$todayIndonesian`, `$bmiData`, `$progress`, `$activePlan`, `$todayPlan`,
  `$quote` dari `DashboardController`). Semua tautan aksi dashboard memakai
  route yang sudah tersedia: `programs.session`, `programs.show`,
  `programs.index`, `programs.create`, `progress`, `workout-logs`, dan
  `profile`.
- Rekomendasi memakai `GET /recommendations` (`recommendations`: `$safeExercises`,
  `$excludedExercises`, `$userTools`, `$userConditions`, `$equipmentList`,
  `$conditionsList`, `$userPlans`) dengan query string GET `tools[]`,
  `conditions[]`, `muscle`, `level`, `duration`, dan `page`. Tombol "Tambah ke
  Program" memakai route yang sudah ada: membuka form edit program
  (`programs.edit?add_exercise={id}`) atau form buat program
  (`programs.create?exercise={id}`) yang langsung mengisi gerakan di form
  (lihat `programs/_form.blade.php`), lalu user menyimpan lewat
  `PUT /programs/{program}` atau `POST /programs`.
- Nutrisi memakai `GET /nutrition` (`nutrition`: `$user`, `$profile`,
  `$nutritionPlan` dari `NutritionService::calculatePlan`) untuk ring target
  kalori & makro, strategi, Formula Piring T, saran menu 3 waktu makan, dan
  tips. `$profile` null atau tinggi/berat belum terisi menampilkan empty state
  dengan tautan ke profil.

### Kebutuhan endpoint Phase 8 (SUDAH ADA — 23 Des 2026)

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

### Kebutuhan endpoint Phase 9 (update SUDAH ADA; evaluasi SUDAH ADA — 23 Des 2026)

1. **`PUT/PATCH /body-logs/{body_log}` — `body-logs.update`**
   - `BodyLogController` saat ini hanya punya `store` dan `destroy`
     (`Route::resource('body-logs', ...)->only(['store','destroy'])`).
   - Spesifikasi Phase 9 meminta aksi **edit** catatan berat badan di halaman
     `/progress`. Modal edit di view sudah ada dan mengirim form
     `PUT /body-logs/{id}` dengan `@csrf`, `@method('PUT')`, serta field
     `weight_kg`, `log_date`, `notes` (dan hidden `body_log_id` untuk membuka
     kembali modal yang tepat saat validasi gagal).
   - Mohon tambahkan route `PUT/PATCH /body-logs/{body_log}`
     (`body-logs.update`), method `update` di `BodyLogController` dengan cek
     kepemilikan/admin seperti `destroy`, dan request validasi dengan aturan
     sama seperti `BodyLogStoreRequest`: `weight_kg` required numeric 20–300,
     `log_date` required date, `notes` nullable string max 500. Sebaiknya
     hitung ulang `bmi_value` dari tinggi profil dan perbarui
     `current_weight_kg`/`last_active_at` profil. Redirect `back()` dengan
     flash sukses.
   - View `progress` otomatis memakai `route('body-logs.update', $log)` begitu
     route bernama tersebut tersedia; sebelum itu submit edit akan mendapat
     405 dari backend.

2. **Penyimpanan keputusan evaluasi — "Terapkan" / "Abaikan"**
   - **Sudah tersedia (23 Des 2026):** `POST /progress/evaluation`
     (`progress.evaluation`, auth + active + onboarding) menerima
     `action=apply|dismiss|clear` dengan `@csrf`, lalu menyimpan
     `evaluation_decision` (`apply`/`dismiss`/null) dan `evaluation_decided_at`
     di `user_profiles`, flash sukses, dan redirect `back()`. Tombol di
     `/progress?tab=evaluasi` serta kartu "Saran Penyesuaian" dashboard sudah
     memakai endpoint ini (bukan lagi state lokal browser). Nilai `clear`
     mereset keputusan agar saran tampil kembali.

### Kebutuhan endpoint Phase 11 (filter duration SUDAH ADA; tambah item program SUDAH ADA — 23 Des 2026)

1. **Filter `duration` pada `GET /recommendations` (penting agar filter berfungsi di backend)**
   - Form filter di view `recommendations` mengirim query string GET `tools[]`,
     `conditions[]`, `muscle`, `level`, dan `duration` (estimasi durasi latihan
     dalam menit: `5`, `7`, `10`).
   - `RecommendationController@index` saat ini membaca `tools`, `conditions`,
     `muscle`, dan `level`, tetapi belum membaca `duration`. Di preview
     (`/_preview/recommendations`) filter durasi sudah disimulasikan dengan
     estimasi `ceil(sets_default × (duration_seconds + 45) / 60)` menit dan
     saat ini hanya bekerja di sisi tampilan.
   - Mohon tambahkan filter durasi di backend (misalnya berdasarkan estimasi
     yang sama dari `sets_default` & `duration_seconds`, atau tambahkan kolom
     `estimated_minutes`), agar daftar aman dan daftar "Disembunyikan" ikut
     tersaring sama seperti di preview.
   - Catatan: `RecommendationController@index` juga mengirim collection belum
     terpaginasi; view membentuk `LengthAwarePaginator` lokal per 6 kartu
     dengan `page` dari query string. Bila backend ingin paginasi server-side,
     view sudah kompatibel dengan paginator dari controller.

2. **Endpoint tambah satu gerakan ke program yang sudah ada**
   - **Sudah tersedia (23 Des 2026):** `POST /programs/{program}/items`
     (`programs.items.store`, auth + active + onboarding). Body:
     `exercise_id` (wajib, harus ada di `exercises`), serta opsional
     `sets` (1-10), `reps` (1-100), `rest_seconds` (0-300), dan
     `unit` (`repetisi`|`detik`). Nilai kosong memakai default exercise
     (`sets_default`/`reps_default`) atau `rest_seconds=45`, `unit=repetisi`.
   - Hanya pemilik program atau admin yang boleh menambah (selain itu 403).
     Item baru ditambahkan di urutan terakhir (`sort_order = max + 1`) tanpa
     menghapus/mengubah item lama. Response form: redirect ke
     `programs.show` dengan flash sukses; response JSON (`Accept:
     application/json`): HTTP 201 dengan `{ message, item: { ..., exercise } }`.
   - Alur frontend saat ini lewat form edit (`GET /programs/{program}/edit`
     atau `?add_exercise={exercise_id}`) tetap berfungsi. Endpoint ini bisa
     dipakai untuk penambahan langsung tanpa membuka form edit.

3. **Catatan konsistensi data alat (bukan permintaan endpoint)**
   - `RecommendationService::filterSafeExercises` mencocokkan nama alat secara
     persis (`in_array` lowercase). Nilai profil dari onboarding mis.
     `Dumbbell Ringan (1-3 kg)`, sedangkan data exercise bisa memakai nama
     lebih pendek (`Dumbbell Ringan`). Di preview nama pada pustaka gerakan
     sudah disamakan dengan opsi profil; mohon pastikan seed/admin memakai
     penamaan yang konsisten agar gerakan tidak salah masuk "Disembunyikan
     (Butuh: ...)".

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
  me-redirect ke `route('progress')`. Sejak Phase 9 view `progress` sudah ada
  sehingga redirect tersebut sudah valid (controller memilih view `progress`
  bila tersedia).
- (Catatan historis - sudah diperbaiki) `WorkoutLogStoreRequest` kini
  memvalidasi `workout_plan_id` dengan `exists` dibatasi `user_id` pemilik dan
  `exercise_id` dengan `exists` di tabel `exercises`, sehingga request langsung
  dari luar tetap ditolak bila ID bukan milik user/tidak valid.
- `WorkoutPlanStoreRequest` saat ini membolehkan `items.*.exercise_id` null.
  Frontend mewajibkan user memilih gerakan per baris lewat validasi klien,
  tetapi backend tetap perlu memastikan item tanpa `exercise_id` aman ditangani
  bila request dikirim langsung.
- Tombol "Simpan ke Riwayat" di halaman BMI sudah aktif sejak Phase 9 untuk
  user login dan memakai `POST /body-logs` (`weight_kg`, `log_date`) yang
  route-nya sudah ada. Guest tidak melihat tombol ini.
- Status `php artisan test` per Phase 11 (18 Des 2026): 31 lulus, 1 gagal, 10
  error dari total 42 test — sama seperti Phase 8–10. Kegagalan tetap berasal
  dari skema test backend (`ProfileTest`: tabel `user_profiles` belum ada di
  migrasi test; test lain: kolom `users.is_active` dan `users.role` belum ada
  di migrasi/SQLite test), bukan dari view frontend. Mohon dilengkapi agar
  feature test hijau.


### Catatan Phase 12 - Admin panel (tidak ada endpoint wajib baru)

- Semua route admin di `routes/web.php` sudah tersedia (dashboard admin,
  resource `exercises`, `equipment`, `conditions`, `quotes`, toggle
  `admin.exercises.toggle`, `admin.users.index`, `admin.users.toggle`)
  sehingga Phase 12 tidak meminta endpoint baru. Form create/edit memakai
  `POST`/`PUT` resource tersebut dan toggle memakai `PATCH`.
- Preview admin ditambahkan di `routes/preview.php`: `/_preview/admin`,
  `/_preview/admin/exercises` (plus `create`, `edit`, `show`, `?error=1`,
  `?empty=1`), `/_preview/admin/equipment` (`create`, `edit`, `?empty=1`),
  `/_preview/admin/conditions` (`create`, `edit`, `?empty=1`),
  `/_preview/admin/quotes` (`create`, `edit`, `?empty=1`), dan
  `/_preview/admin/users` (`?empty=1`), memakai login dummy role admin
  (user id 1).
- **Catatan shell/layout (bukan permintaan endpoint):**
  `App\View\Components\AppLayout` merender `layouts.app` dan menimpa
  komponen anonim `x-app-layout`, sehingga seluruh halaman memakai layout
  Breeze bawaan. Frontend memperbaikinya tanpa mengubah backend: layout kustom
  dipindah ke komponen anonim `x-shell`
  (`resources/views/components/shell.blade.php`), lalu
  `layouts/app.blade.php` dan `components/app-layout.blade.php`
  mendelegasikan ke `<x-shell>` dengan `title`/`mode`. Bila tim backend
  ingin merapikan, `AppLayout` bisa dihapus/diarahkan ke shell, tetapi tidak
  wajib karena tampilan sudah berfungsi.
- **Gap kecil backend yang ditemukan saat integrasi (opsional, tidak
  menghambat tampilan):**
  1. `AdminExerciseController@index` dan `AdminQuoteController@index`
     memakai `where(...)->orWhere(...)` tanpa closure. Saat ini benar karena
     hanya ada filter `search`, tetapi akan salah bila ditambah filter lain
     (mis. status/kategori). Disarankan membungkus kondisi pencarian dengan
     `where(function ($q) { ... })`.
  2. `AdminExerciseController@update` dan `AdminQuoteController@update`
     memakai `$validated['is_active'] ?? false`. Form sudah mengirim hidden
     `is_active=0` + checkbox `1` sehingga aman, tetapi request API tanpa
     field `is_active` akan menonaktifkan data. Untuk `store` default-nya
     `true`.
  3. `AdminExerciseController@destroy` mengembalikan
     `back()->with('error', "Gerakan \"...\" masih digunakan ...")`.
     View membaca nama gerakan dari pola `Gerakan "..."` untuk menampilkan
     tombol **Nonaktifkan** (`PATCH admin.exercises.toggle`). Mohon
     pertahankan format pesan tersebut atau sediakan flash terpisah berisi
     nama/ID gerakan.
  4. `AdminUserController@toggleStatus` sudah menolak nonaktifkan akun
     sendiri dengan flash error; view menampilkan badge "Akun Anda" tanpa
     form untuk baris akun sendiri.
- Status `php artisan test` per Phase 12 (19 Des 2026): 31 lulus, 1 gagal,
  10 error dari total 42 test - sama seperti Phase 8-11. Kegagalan tetap
  berasal dari skema test backend (`user_profiles`, `users.is_active`,
  `users.role`), bukan dari view frontend.

### Catatan Phase 13 - Polish, responsive, aksesibilitas (tidak ada endpoint wajib baru)

- Phase 13 hanya menyentuh `resources/views/**`, `resources/css/**`, `resources/js/**`, dan dokumentasi; tidak ada route/controller/request backend baru. Preview `/_preview/*` tetap dipakai untuk QA.
- Perbaikan frontend: ukuran target sentuh 44px, penyesuaian label/ID field (prop `id` opsional pada komponen input), fokus keyboard default, kontras warna tombol/toast, loading state pada form logout dan konfirmasi hapus, judul topbar shell bukan `<h1>`, peringatan `beforeunload` sesi latihan hanya aktif setelah sesi berjalan, serta penghapusan view/komponen Breeze yang tidak terpakai.
- Checklist QA manual guest/user/admin: `docs/frontend-checklist.md`.
- Status `php artisan test` per Phase 13 (19 Des 2026): 31 lulus, 1 gagal, 10 error dari total 42 test - sama seperti Phase 8-12. Kegagalan tetap berasal dari skema test backend (`user_profiles`, `users.is_active`, `users.role`), bukan dari view frontend. Mohon dilengkapi agar feature test hijau.
- **Update 23 Des 2026:** skema database sudah dilengkapi (migrasi `users.role`/`is_active`, `user_profiles`, `equipment`, `conditions`, `exercises`, `quotes`, `workout_plans`, `workout_plan_items`, `workout_logs`, `body_logs`) beserta seeder data awal. Hasil `php artisan test`: **47 passed, 234 assertions**.
