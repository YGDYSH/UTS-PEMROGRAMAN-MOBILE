# Kontrak View BugarKu (Frontend → Backend)

Backend membaca file ini untuk menghubungkan controller ke view.
Aturan: jika nama variabel dari controller berbeda dengan daftar di bawah,
**view yang menyesuaikan** dengan kontrak ini (dan file ini diperbarui).

---

## Fase 1 — Design system, layout, komponen

### Route preview (hanya `APP_ENV=local`)

| URL | View | Variabel | Catatan |
|---|---|---|---|
| `/_preview/ui` (lihat `routes/preview.php`) | `ui-preview` | tidak ada | Halaman papan tinjau semua komponen. Boleh aman dihapus di produksi. |
| `/_preview/landing` | `landing` | `$quote` (object dummy) | FRONTEND-PREVIEW Phase 4 — data dummy. |
| `/_preview/bmi` | `bmi` | `$inputs`, `$result` (array dummy) | FRONTEND-PREVIEW Phase 4 — simulasi hasil server. |
| `/_preview/onboarding` | `onboarding` | `$equipment`, `$conditions` (array dummy) | FRONTEND-PREVIEW Phase 5 — wizard 4 langkah. |
| `/_preview/profile` | `profile.edit` | `$user`, `$profile`, `$bmiData`, `$bodyLogs`, `$equipmentList`, `$conditionsList` (dummy) | FRONTEND-PREVIEW Phase 5 — user login disimulasikan di closure preview. |
| `/_preview/programs` | `programs.index` | `$plans` (paginator dummy), `$programTemplates` (array template), `$templateBaseUrl` | FRONTEND-PREVIEW Phase 7 — grid program + pencarian/filter dummy; panel lipat template program (Tahap 4). |
| `/_preview/programs/create` | `programs.create` | `$allExercises`, `$safeExercises`, `$excludedExercises` (dummy), `$programTemplates`, `$templatePrefill` (opsional dari `?template=slug`) | FRONTEND-PREVIEW Phase 7 — form buat program; coba `?template=rumah-pemula\|otot-ringan\|stamina-harian`. |
| `/_preview/programs/edit` | `programs.edit` | `$plan`, `$allExercises`, `$safeExercises`, `$excludedExercises` (dummy) | FRONTEND-PREVIEW Phase 7 — form edit program (termasuk contoh peringatan konflik). |
| `/_preview/programs/show` | `programs.show` | `$plan` (dummy dengan `items.exercise`), `$reminder` (object dummy `{reminder_time, is_active}`; `?no-reminder=1` untuk kosong) | FRONTEND-PREVIEW Phase 7 — detail program + panel lipat **Pengingat Jadwal** (Tahap 4). |
| `/_preview/programs/session` | `programs.session` | `$plan` (dummy dengan `items.exercise`) | FRONTEND-PREVIEW Phase 8 — sesi latihan interaktif (termasuk gerakan unit `detik`). |
| `/_preview/workout-logs` | `workout-logs.index` | `$logs` (paginator dummy), `$plans` (dummy) | FRONTEND-PREVIEW Phase 8 — riwayat latihan; coba `?month=2026-11` untuk filter bulan dan `?month=2020-01` untuk empty state. |
| `/_preview/exercises` | `exercises.index` | `$exercises` (paginator dummy), `$search`, `$level`, `$muscle`, `$muscleOptions`, dummy favorit `[1, 3, 5]` & alat dummy | Katalog semua gerakan untuk pengguna dengan filter, pencarian, dan pagination; coba `?favorite=1` dan `?suitable=1` (Tahap 3). |
| `/_preview/exercises/show` | `exercises.show` | `$exercise` (dummy dari `$previewExerciseLibrary`), `$isFavorited` (dummy `true`) | Detail lengkap satu gerakan (gambar besar, deskripsi, langkah, setelan, alat, kondisi) + tombol favorit. |
| `/_preview/explore` | `explore` | tidak ada | Hub **Jelajahi** berisi pintasan Rekomendasi Latihan, Semua Gerakan, Panduan Nutrisi, dan Riwayat Latihan. |

### Layout (anonymous blade components, dipakai via tag `x-`)

| Komponen | Penggunaan | Prop utama | Slot |
|---|---|---|---|
| `<x-guest-public-layout>` | Landing, Kalkulator BMI | `title`, `:transparent="true"` (overlay di atas hero) | default; `x-slot:textTitle` tidak ada — hanya default slot |
| `<x-auth-layout>` | Login, Register (split screen) | `title` | default (form) |
| `<x-app-layout>` | Area user | `title`, `mode="user"` (default) | default |
| `<x-admin-layout>` | Area admin (pembungkus `x-app-layout` mode admin) | `title` | default |

Catatan menu navigasi: nama asli route backend belum ada, jadi semua menu
memakai `url('/path')` sesuai tabel route di `agent.md`. Backend cukup
memastikan route dengan nama tersebut ada, frontend nanti diganti ke `route(...)`.

### Komponen UI yang tersedia (`resources/views/components/`)

- `button` — prop: `variant` (`primary|accent|outline|ghost|danger|white`), `size` (`xs|sm|md|lg`), `type`, `href`, `:loading` (spinner otomatis + disabled)
- `input` / `select` / `textarea` / `number-stepper` — prop: `name`, `label`, `hint`, `error` opsional; `number-stepper` juga `value`, `min`, `max`, `step`, `suffix`
- `chip` — prop: `name`, `value`, `type` (`checkbox`=multi / `radio`=satu), `:checked`, `tone` (`default|orange|navy`); checkbox submit sebagai `name[]`
- `card` / `stat-card` / `progress-bar` / `progress-ring` (SVG) / `badge` (`tone` warna BMI & status) / `page-header` / `empty-state` / `toast` (otomatis baca `session('success'|'error'|'status')`)
- `modal` — prop: `name`; buka dari mana saja: `$dispatch('open-modal', 'nama')`, tutup: `$dispatch('close-modal', 'nama')`; slot `trigger` opsional
- `confirm-delete` — prop: `action`, `method` (`DELETE`), `name` (nama item), slot `trigger` opsional; berisi form `@csrf` + `@method`
- `health-disclaimer` / `bmi-note` — teks wajib, dipakai di halaman BMI, onboarding, profil, nutrisi, footer
- `icon` — prop `name` (Lucide inline SVG); daftar nama dicantumkan di papan tinjau `/_preview/ui`

### Fase berikutnya

Data halaman (dashboard, program, dll.) akan didokumentasikan di file ini
setiap selesai fase.

---

## Fase 3 — Auth views dan halaman error

| URL (nama route) | View | Variabel | Field form / catatan |
|---|---|---|---|
| `GET /login` (`login`) | `auth.login` | — | `POST login`: `email`, `password`, `remember` (checkbox opsional). Tampilkan `session('status')`. |
| `GET /register` (`register`) | `auth.register` | — | `POST register`: `name`, `email`, `password`, `password_confirmation`, `terms` (checkbox, required di sisi klien). |
| `GET /forgot-password` (`password.request`) | `auth.forgot-password` | — | `POST password.email`: `email`. Memvalidasi email terdaftar/aktif lalu mengirim OTP 6 digit. |
| `GET /forgot-password/verify` (`password.verify`) | `auth.verify-reset-code` | `$email` (query string) | Halaman input kode; form kirim ulang memakai `POST password.email`. |
| `POST /forgot-password/verify` (`password.verify.store`) | — | — | Field `email`, `code` (6 digit). Jika cocok, redirect ke `password.reset` dengan token dan email. |
| `GET /reset-password/{token}` (`password.reset`) | `auth.reset-password` | `$request` (token, email) | `POST password.store`: `token`, `email`, `password`, `password_confirmation`. |
| `GET /confirm-password` (`password.confirm`) | `auth.confirm-password` | — | `POST password.confirm`: `password`. |
| `GET /verify-email` (`verification.notice`) | `auth.verify-email` | — | `POST verification.send` (CSRF), tombol keluar `POST logout`. |
| Error 403 | `errors.403` | — | Layout `x-guest-public-layout`, tombol "Kembali ke Beranda" → `/`. |
| Error 404 | `errors.404` | — | Layout `x-guest-public-layout`, tombol "Kembali ke Beranda" → `/`. |
| Error 419 | `errors.419` | — | Layout `x-guest-public-layout`, tombol "Kembali ke Beranda" → `/`. |
| Error 500 | `errors.500` | — | Layout `x-guest-public-layout`, tombol "Kembali ke Beranda" → `/`. |

Komponen baru: `submit-button` (tombol submit + spinner otomatis dalam scope Alpine `loading`), `password-input` (input password dengan toggle tampilkan/sembunyikan). Keduanya memakai props yang sama dengan `button`/`input` (`name`, `label`, `hint`, `error`).

Catatan: `x-app-layout` kini merender dokumen HTML lengkap (`<!DOCTYPE>`, `<head>` via `x-site-head`, `@vite`), dan menu Dashboard admin hanya aktif tepat di `/admin`.

---

## Fase 4 — Landing page dan Kalkulator BMI

| URL (nama route) | View | Variabel dari controller | Catatan |
|---|---|---|---|
| `GET /` (nama route `landing`/`/` lihat `routes/web.php`) | `landing` | `$quote` — object `{ quote_text: string, author: string }` (controller sudah memberi fallback) | Layout `<x-guest-public-layout :transparent="true">`. Data dummy preview: `/_preview/landing`. |
| `GET /kalkulator-bmi` (`bmi`) | `bmi` | `$result` — `null` atau array `{ bmi: float, category: string, badge_color: string, badge_tone: string, min_ideal_weight: float, max_ideal_weight: float, gauge_percentage: float, advice: string }`; `$inputs` — `{ gender: string, age: int, height: int|float, weight: int|float }` (default `pria`, 25, 165, 60) | Data dummy preview: `/_preview/bmi`. |
| `POST /kalkulator-bmi` (`bmi.calculate`) | — (redirect balik ke `bmi`) | — | Field form: `gender` (`pria`\|`wanita`), `age` (18–100), `height` (100–250 cm), `weight` (20–300 kg). Validasi server ditampilkan inline; error memakai `$errors` dan `old()` dipakai untuk mengisi ulang input. |

Catatan logika BMI live (Alpine) disamakan dengan `BmiService`: BMI dibulatkan 1 desimal sebelum kategori; batas `< 18.5` Kurus, `<= 25.0` Normal, `<= 27.0` Gemuk, `> 27.0` Obesitas; berat ideal `18.5 × tinggi(m)²` s.d. `25.0 × tinggi(m)²`; gauge memakai skala 14–34 (`((bmi - 14) / 20) * 100`, di-clamp 0–100). Halaman memuat `x-bmi-note` di kartu hasil dan `x-health-disclaimer` di bawah konten. CTA: guest diarahkan ke `/register`/`/login`; user login melihat tombol "Buat Program dari Hasil Ini" ke `/programs/create` (tombol "Simpan ke Riwayat" diaktifkan pada Phase 9 saat form POST `/body-logs` ditambahkan).

---

## Fase 5 — Onboarding wizard dan Profile

| URL (nama route) | View | Variabel dari controller | Catatan |
|---|---|---|---|
| `GET /onboarding` (`onboarding.show`) | `onboarding` | `$equipment` — array nama alat latihan; `$conditions` — array nama kondisi tubuh | Halaman wizard standalone (`x-site-head`), bukan `x-app-layout`. `$equipment` fallback frontend memuat "Tanpa Alat (Bodyweight)", "Dumbbell Ringan (1-3 kg)", "Matras Olahraga", "Resistance Band", "Kursi Kokoh", dan frontend menambahkan "Gym Lengkap" bila belum ada. |
| `POST /onboarding` (`onboarding.store`) | — (redirect ke `dashboard`) | — | Satu form final untuk 4 langkah. Field: `gender` (`pria`\|`wanita`), `birth_date` (date, wajib di UI), `height_cm` (100–250), `current_weight_kg` (20–300), `activity_level` (`sedentary`\|`light`\|`moderate`\|`active`), `fitness_level` (`beginner`\|`intermediate`\|`advanced`), `goal_type` (`lose_weight`\|`build_muscle`\|`stamina`\|`maintain`), `target_weight_kg` (20–300, wajib di UI), `target_weeks` (1–52, wajib di UI), `equipped_tools[]` (opsional, multi), `joint_conditions[]` (opsional, multi, kosong = tidak ada keluhan). |
| `GET /profile` (`profile.edit`, juga dengan `?tab=data-diri\|tujuan\|alat\|kondisi\|akun`) | `profile.edit` | `$user` (model User: `name`, `email`), `$profile` (model/null `UserProfile`: `gender`, `birth_date`, `height_cm`, `current_weight_kg`, `target_weight_kg`, `target_weeks`, `activity_level`, `fitness_level`, `goal_type`, `equipped_tools[]`, `joint_conditions[]`, `streak_count`, accessor `age`), `$bmiData` (array/null hasil `BmiService::calculate`, bentuk sama dengan Fase 4), `$bodyLogs` (collection maks. 4 `BodyLog`: `weight_kg`, `bmi_value`, `log_date`, `notes`), `$equipmentList` (array nama alat), `$conditionsList` (array nama kondisi) | Memakai `<x-app-layout title="Profil Kebugaran">`. Tab Data Diri menampilkan ringkasan fisik readonly + kartu BMI (`x-bmi-note`) + riwayat berat mini; tombol "Perbarui Data" mengarah ke `onboarding.show`. |
| `PATCH /profile/goal` (`profile.goal.update`) | — (redirect `profile.edit`) | — | Form tab Tujuan & Target: `goal_type`, `target_weight_kg` (20–300, opsional), `target_weeks` (1–52, opsional), `activity_level`, `fitness_level`. `@method('PATCH')` + `@csrf`. |
| `PATCH /profile/equipment` (`profile.equipment.update`) | — (redirect `profile.edit`) | — | Form tab Alat: `equipped_tools[]` (multi checkbox via `x-chip`, opsional; backend fallback `['Tanpa Alat']` bila kosong). `@method('PATCH')` + `@csrf`. |
| `PATCH /profile/conditions` (`profile.conditions.update`) | — (redirect `profile.edit`) | — | Form tab Kondisi: `joint_conditions[]` (multi checkbox + tombol "Tidak Ada Keluhan" yang mengosongkan pilihan; kosong = tanpa kondisi). Wajib menampilkan `x-health-disclaimer`. `@method('PATCH')` + `@csrf`. |
| `PATCH /profile` (`profile.update`) | — (redirect `profile.edit` dengan `status=profile-updated`) | — | Form tab Akun — Informasi Akun: `name`, `email`. `@method('PATCH')` + `@csrf`. |
| `PATCH /profile/password` (`profile.password.update`) | — (redirect `profile.edit`) | — | Form tab Akun — Ubah Kata Sandi: `current_password`, `password`, `password_confirmation`. `@method('PATCH')` + `@csrf`. |
| `DELETE /profile` (`profile.destroy`) | — (redirect `/`) | — | Form hapus akun memakai `<x-confirm-delete>` dengan field `password` di dalam modal (error dibaca dari `$errors->userDeletion->first('password')`; modal otomatis terbuka bila error). `@method('DELETE')` + `@csrf`. |

Catatan Phase 5: `confirm-delete` mendapat prop opsional `open` (modal otomatis terbuka, dipakai untuk error validasi hapus akun) dan slot bernama `fields` (isi field tambahan di dalam form konfirmasi). Komponen `input`, `select`, `textarea` kini menerima prop `value` agar nilai awal profil dapat diisi tanpa menunggu `old()`. Semua 5 form di halaman profil memiliki `x-data="{ loading: false }"`, `x-on:submit="loading = true"`, dan tombol `<x-submit-button>`. Tab awal mengikuti `?tab=` atau error validasi yang relevan.

---

## Fase 7 — Workout Program CRUD

| URL (nama route) | View | Variabel dari controller | Catatan |
|---|---|---|---|
| `GET /programs` (`programs.index`) | `programs.index` | `$plans` — `LengthAwarePaginator` berisi `WorkoutPlan` dengan relasi `items.exercise` sudah dimuat (9 per halaman, `withQueryString()`). Query string: `search` (filter nama), `goal` (filter `goal_type`). | Grid kartu (nama, badge tujuan, level turunan dari difficulty gerakan, jumlah gerakan & set, chip hari `days`, alat dari `required_tools`), kebab menu Edit/Hapus, pencarian & filter GET, pagination `{{ $plans->links() }}`, empty state, modal `confirm-delete` per program. |
| `GET /programs/create` (`programs.create`) | `programs.create` | `$allExercises`, `$safeExercises`, `$excludedExercises` — collection `Exercise` (item hasil filter membawa properti dinamis `is_conflict` dan `exclude_reason`). | Form dinamis Alpine; konfigurasi data dikirim lewat `<script type="application/json" id="program-form-config">`. Modul `programForm` ada di `resources/js/program-form.js` dan didaftarkan di `resources/js/app.js`. |
| `GET /programs/{program}` (`programs.show`) | `programs.show` | `$plan` — model `WorkoutPlan` dengan relasi `items.exercise` (controller mengirim `['plan' => $program]`). | Detail program + daftar gerakan, tombol Edit & Hapus (`confirm-delete`). Tombol **Mulai Latihan** mengarah ke `route('programs.session', $plan)` (disabled bila program belum punya gerakan). |
| `GET /programs/{program}/edit` (`programs.edit`) | `programs.edit` | `$plan` (dengan `items.exercise`), `$allExercises`, `$safeExercises`, `$excludedExercises`. | Form edit terisi dari `$plan` (fallback `old()`), submit `PUT /programs/{program}`. |
| `POST /programs` (`programs.store`) | redirect `programs.index` | — | Field: `name` (required, max 255), `goal_type` (`lose_weight`\|`build_muscle`\|`stamina`\|`maintain`), `days[]` (`mon`\|`tue`\|`wed`\|`thu`\|`fri`\|`sat`\|`sun`, min 1), `notes` (nullable, max 1000), `items[]` (min 1): `items[i][exercise_id]` (nullable integer), `items[i][sets]` (1–10), `items[i][reps]` (1–100), `items[i][rest_seconds]` (0–300), `items[i][unit]` (`repetisi`\|`detik`), `items[i][sort_order]` (urutan = index + 1). `@csrf`. |
| `PUT /programs/{program}` (`programs.update`) | redirect `programs.index` | — | Field sama dengan `store`; memakai `@csrf` + `@method('PUT')`. |
| `DELETE /programs/{program}` (`programs.destroy`) | redirect `programs.index` | — | Form hapus di dalam modal `<x-confirm-delete>` dengan `@csrf` + `@method('DELETE')`. |
| `POST /programs/auto` (`programs.auto`) | JSON | — | Body JSON `{ goal_type, days_per_week }` + header `X-CSRF-TOKEN` & `Accept: application/json` (dikirim lewat `fetch` dari tombol "Buat Program Otomatis"). Response yang dipakai: `{ name, goal_type, days, notes, items: [{ exercise_id, sets, reps, rest_seconds, unit }] }`; form langsung diisi dan tetap bisa diedit sebelum disimpan. |

Catatan Phase 7:
- Tidak ada file desain `programs-*` di `/design`, jadi tampilan mengikuti design system yang berlaku (card, badge, chip, tombol 44px).
- Level program di kartu index diturunkan dari difficulty gerakan pada `items`: ada `advanced` → Lanjut, ada `intermediate` → Menengah, selain itu Pemula.
- Peringatan konflik pada baris latihan memakai flag `is_conflict` / `exclude_reason` dari data `$excludedExercises` (bukan error validasi; user tetap boleh menyimpan). Pilihan `showAll` menampilkan semua `$allExercises` dengan urutan gerakan aman lebih dulu.
- Validasi klien di Alpine mencegah submit jika nama kosong, hari belum dipilih, daftar latihan kosong, atau ada baris tanpa gerakan; error server tetap ditampilkan di ringkasan atas form dan `@error` masing-masing field.
- Stepper set (1–10), target (1–100), dan istirahat (0–300, langkah 5) memakai tombol ± 44px; field names mengikuti index array `items[i][...]`.

---

## Fase 8 — Workout session dan Riwayat Latihan

| URL (nama route) | View | Variabel dari controller | Catatan |
|---|---|---|---|
| `GET /programs/{plan}/session` (`programs.session`) | `programs.session` | `$plan` — model `WorkoutPlan` dengan relasi `items.exercise` sudah dimuat (`WorkoutSessionController@session`, cek kepemilikan/admin). | Halaman standalone minimal memakai `<x-site-head>` (bukan `<x-app-layout>`). Data sesi dikirim lewat `<script type="application/json" id="workout-session-config">`; logika ada di modul `resources/js/workout-session.js` (`Alpine.data('workoutSession')`, didaftarkan di `resources/js/app.js`). |
| `GET /workout-logs` (`workout-logs.index`) | `workout-logs.index` | `$logs` — `LengthAwarePaginator` 15 item `WorkoutLog` dengan relasi `workoutPlan` & `exercise`, diurutkan `created_at` terbaru; filter opsional `month=YYYY-MM` (controller memfilter `created_at`). `$plans` — collection `WorkoutPlan` milik user untuk pilihan program di form manual. | Timeline dikelompokkan per bulan (label bulan Indonesia), filter bulan GET, pagination `{{ $logs->links() }}`, empty state, modal tambah catatan manual, modal edit per catatan, dan hapus dengan `confirm-delete`. |
| `POST /workout-logs` (`workout-logs.store`) | redirect `progress` (sementara fallback `dashboard` sampai Phase 9) | — | Field sesuai `WorkoutLogStoreRequest`: `workout_plan_id` (nullable integer), `exercise_id` (nullable integer; tidak dikirim form saat ini), `duration_minutes` (required integer 1–360), `notes` (nullable string max 1000), `completed` (nullable boolean; form mengirim hidden `completed=1`). `@csrf`. Form selesai sesi mengirim `workout_plan_id` program + `duration_minutes` hasil hitungan sesi (dibulatkan, min 1, max 360) + `notes`; form tambah manual mengirim `workout_plan_id` opsional + `duration_minutes` + `notes`. |
| `DELETE /workout-logs/{workout_log}` (`workout-logs.destroy`) | redirect `back()` dengan flash sukses | — | Form hapus di dalam `<x-confirm-delete>` dengan `@csrf` + `@method('DELETE')`. Controller mengecek kepemilikan/admin. |
| `PUT /workout-logs/{workout_log}` (`workout-logs.update`) | **belum ada di backend** | — | Modal edit sudah tersedia dan mengirim `PUT /workout-logs/{id}` (`@csrf` + `@method('PUT')`, field `workout_plan_id`, `duration_minutes`, `notes`, `completed`). View otomatis memakai `route('workout-logs.update', $log)` bila route bernama itu sudah terdaftar. Lihat `docs/backend-requests.md`. |

Catatan Phase 8:
- Tidak ada file `/design/session.*` atau `/design/progress.*` di repo, jadi halaman sesi dan riwayat mengikuti design system yang berlaku.
- Sesi latihan: header ringkas berisi tombol Keluar, timer durasi berjalan (`mm:ss`), tombol Selesai, dan progress bar "Latihan X dari N". Kartu gerakan menampilkan nama, otot utama, badge "Set X dari Y", target repetisi/detik, petunjuk, tombol set (masing-masing ≥ 44px, tap untuk menandai selesai), serta peringatan keselamatan.
- Timer istirahat melingkar (SVG) otomatis mulai setelah set ditandai selesai memakai `rest_seconds`; tombol "Lewati" dan "+15 detik" tersedia. Saat seluruh set rencana selesai, modal selesai terbuka otomatis. Gerakan dengan `unit` `detik` (atau `seconds`) mendapat hitung mundur target detik dengan tombol Mulai/Jeda/Reset.
- Tombol Sebelumnya/Berikutnya dan tombol "Selesai & Simpan Latihan" berukuran besar untuk mobile; peringatan `beforeunload` aktif selama sesi berjalan dan dimatikan saat form selesai dikirim.
- Modal selesai menampilkan durasi (menit) dan total set selesai/rencana, textarea catatan, serta otomatis terbuka lagi bila ada error validasi dari server. Modul `workout-session.js` menerima `unit` `detik` maupun `seconds`; server memakai nilai `detik` sesuai kontrak program.
- Nama bulan dan hari di halaman riwayat dihitung manual dengan array Bahasa Indonesia karena `config('app.locale')` masih `en`. Edit form akan otomatis beralih ke `route('workout-logs.update', $log)` begitu route update tersedia di backend.
- Komponen `icon` mendapat ikon `pause`, dan actions pada `empty-state` kini `flex-wrap` agar dua tombol tidak meluber di layar 375px.

---

## Fase 9 — Body log, progres, dan grafik

| URL (nama route) | View | Variabel dari controller | Catatan |
|---|---|---|---|
| `GET /progress` (`progress`) | `progress` | `$user`, `$profile`, `$progress` (array dari `ProgressService::getUserProgress`: `current_weight`, `initial_weight`, `target_weight`, `weight_change`, `progress_percent`, `streak`, `workouts_this_week`, `planned_days_count`, `weight_chart`, `workout_chart`, `evaluation`, `recent_logs`), `$bodyLogs` (`LengthAwarePaginator` 10, page name `body_page`, urut `log_date` terbaru), `$workoutLogs` (`LengthAwarePaginator` 10, page name `workout_page`, urut `created_at` terbaru, relasi `workoutPlan`). | Tiga tab Alpine: **Berat Badan** (form tambah, grafik garis + garis target putus-putus, tabel riwayat dengan edit/hapus + pagination), **Riwayat Latihan** (grafik batang 8 minggu + daftar latihan terbaru + tautan ke `/workout-logs`), **Evaluasi** (badge status, pesan, progress ring, tombol Terapkan/Abaikan). Tab awal mengikuti `?tab=berat|latihan|evaluasi`. |
| `POST /body-logs` (`body-logs.store`) | redirect `back()` dengan flash sukses | — | Form tambah catatan berat badan: `weight_kg` (required numeric 20–300), `log_date` (required date), `notes` (nullable string max 500). `@csrf`. Tanggal yang sama akan memperbarui catatan yang ada (upsert). Juga dipakai tombol **Simpan ke Riwayat** di halaman BMI (hanya user login; field `weight_kg` terikat nilai kalkulator dan `log_date` = hari ini). |
| `DELETE /body-logs/{body_log}` (`body-logs.destroy`) | redirect `back()` dengan flash sukses | — | Form hapus di dalam `<x-confirm-delete>` (`@csrf` + `@method('DELETE')`); controller mengecek kepemilikan/admin dan memperbarui berat terkini profil. |
| `PUT/PATCH /body-logs/{body_log}` (`body-logs.update`) | **belum ada di backend** | — | Modal edit di tab Berat Badan mengirim `PUT /body-logs/{id}` (`@csrf` + `@method('PUT')`, field `weight_kg`, `log_date`, `notes`, hidden `body_log_id`). View otomatis memakai `route('body-logs.update', $log)` bila route bernama tersebut tersedia; sebelum itu submit edit akan mendapat 405. Lihat `docs/backend-requests.md`. |
| Tombol **Terapkan** / **Abaikan** evaluasi | belum ada endpoint | — | Saat ini hanya state Alpine lokal (`applied`/`dismissed`) dengan umpan balik, karena belum ada endpoint penyimpanan keputusan evaluasi. Lihat `docs/backend-requests.md`. |

Catatan Phase 9:
- Tidak ada file `/design/progress.*` di repo, jadi tampilan mengikuti design system yang berlaku (card, badge, chip, tombol 44px).
- Data grafik dikirim lewat `<script type="application/json" id="progress-charts-config">` (bukan PHP di dalam JS). Modul `resources/js/charts.js` membuat grafik garis berat badan (dengan dataset target putus-putus) dan grafik batang latihan mingguan; modul diimpor dari `resources/js/app.js`. Label `Mgg ` pada grafik batang dirapikan di tick callback.
- Grafik responsif dengan tinggi tetap (`h-60`/`h-64`/`h-72`) dan `maintainAspectRatio: false`. Saat tab diganti, container mengirim event `progress:tab-change`; modul menyesuaikan ukuran grafik. Grafik yang belum terlihat tetap dibuat dan di-resize saat tab aktif.
- Empty state ditampilkan bila data grafik kosong atau total latihan mingguan 0, dan bila `$bodyLogs`/`$workoutLogs` kosong. `x-health-disclaimer` wajib ada di tab Evaluasi.
- Nama bulan dan hari dihitung manual dengan array Bahasa Indonesia karena `config('app.locale')` masih `en`.
- `resources/views/progress/_body-log-form.blade.php` dipakai untuk form tambah dan modal edit; `$useOld` mengaktifkan `old()` hanya untuk form yang relevan agar error validasi tidak bocor ke form lain.
- Komponen `modal` diperbaiki: atribut `x-show.duration.150ms` tanpa ekspresi dihapus karena memicu `Alpine Expression Error` di semua halaman yang memakai modal.

---

## Fase 10 — User dashboard

| URL (nama route) | View | Variabel dari controller | Catatan |
|---|---|---|---|
| `GET /dashboard` (`dashboard`) | `dashboard` | `$user` (model `User`), `$profile` (model/null `UserProfile`), `$todayIndonesian` (string tanggal bahasa Indonesia dari `DashboardController`), `$bmiData` (array/null hasil `BmiService::calculate`), `$progress` (array dari `ProgressService::getUserProgress`), `$activePlan` (model/null `WorkoutPlan` aktif dengan `items.exercise`), `$todayPlan` (model/null — `$activePlan` bila hari ini ada di `days`), `$quote` (object `{ quote_text, author }`; controller sudah memberi fallback). | Sapaan + tanggal Indonesia, 4 kartu statistik (BMI + badge kategori, berat saat ini, streak dengan ikon api, latihan minggu ini / hari terencana), kartu **Program Hari Ini**, grafik garis berat badan + progress ring tujuan, grafik batang latihan mingguan, kartu **Saran Penyesuaian** (Terapkan/Abaikan), dan kutipan harian. Preview: `/_preview/dashboard`, `?empty=1` (pengguna baru tanpa data), `?rest=1` (program aktif tapi hari ini bukan jadwal latihan). |

Catatan Phase 10:
- Tidak ada file `/design/dashboard.*` di repo, jadi tampilan mengikuti design system yang berlaku (card, badge, stat-card, progress-ring, tombol 44px).
- Kartu statistik memakai grid `grid-cols-2` di mobile (2x2) dan `lg:grid-cols-4` di desktop. Grafik dan kartu lain menumpuk satu kolom sampai breakpoint `lg`.
- Program Hari Ini menangani semua kondisi: `$todayPlan` berisi gerakan → daftar gerakan (set × reps, estimasi durasi, total set) + tombol **Mulai Latihan** ke `route('programs.session', $todayPlan)`; `$todayPlan` ada tapi belum punya gerakan → empty state + Edit Program; `$todayPlan` null tetapi `$activePlan` ada → state hari istirahat dengan tautan ke program; keduanya null → empty state + tombol **Buat Program** ke `route('programs.create')`. Estimasi durasi dihitung di view dari `sets`, `reps`, `rest_seconds`, dan `unit` (sama seperti halaman detail program).
- Grafik memakai ulang modul `resources/js/charts.js` (tanpa modul JS baru): data dikirim lewat `<script type="application/json" id="progress-charts-config">`, canvas `#progress-weight-chart` (garis berat + garis target putus-putus) dan `#progress-workout-chart` (batang sesi per minggu). Bila data kosong, canvas tidak dirender dan diganti `x-empty-state`.
- Progress ring tujuan memakai `x-progress-ring` dengan `progress_percent` (dipaksa 0 saat status `Data Belum Cukup`). Bila berat saat ini atau target belum ada, kartu menampilkan empty state dengan tautan ke `/profile?tab=tujuan`.
- Tombol **Terapkan** / **Abaikan** pada kartu Saran Penyesuaian hanya mengubah state Alpine lokal (`applied`/`dismissed`) dengan umpan balik dan tombol "Tampilkan Lagi"; belum ada endpoint penyimpanan keputusan (lihat `docs/backend-requests.md`).
- Nilai kosong ditampilkan sebagai `—` atau empty state; `$profile`, `$bmiData`, `$progress`, `$activePlan`, `$todayPlan`, dan `$quote` semuanya tahan null. Tanggal Indonesia dihitung manual dengan array bulan/hari sebagai fallback bila `$todayIndonesian` tidak dikirim.
- Komponen `icon` diperbaiki: tanda `;` setelah `@props(['name'])` dihapus karena sebelumnya ikut dirender sebagai teks semicolon di depan setiap ikon SVG.

---

## Fase 11 — Rekomendasi latihan & panduan nutrisi

| URL (nama route) | View | Variabel dari controller | Catatan |
|---|---|---|---|
| `GET /recommendations` (`recommendations`) | `recommendations` | `$safeExercises` (Collection `Exercise` hasil `RecommendationService::filterSafeExercises`, tiap item punya properti dinamis `is_conflict = false`), `$excludedExercises` (Collection `Exercise` dengan `is_conflict` & `exclude_reason`), `$userTools` (array string; default dari `profile.equipped_tools` atau `['Tanpa Alat']`), `$userConditions` (array string; default dari `profile.joint_conditions` atau `[]`), `$equipmentList` (Collection `Equipment` atau array kosong bila DB error), `$conditionsList` (Collection `JointCondition` atau array kosong), `$userPlans` (Collection `WorkoutPlan` milik user: `id`, `name`, `goal_type`, `days`, `notes`, `is_active`). | Query string GET filter: `tools[]`, `conditions[]`, `muscle`, `level` (`beginner\|intermediate\|advanced`), `duration` (`5\|7\|10`). View defensif terhadap `equipmentList`/`conditionsList` berupa model/array/string dan memberi fallback daftar alat/kondisi. Banner penyaringan + badge alat/kondisi aktif + tautan `Ubah di Profil`; filter sticky di kiri pada `lg`, panel lipat di mobile; chip kelompok otot (radio), dropdown level & estimasi durasi; tombol Terapkan Filter (submit loading) & Reset; grid kartu gerakan aman (6 per halaman, pagination lokal via `LengthAwarePaginator`) dengan badge level, alat, estimasi menit, badge "Aman untuk <kondisi>", serta tombol **Tambah ke Program**; modal pilih program yang ada (mengirim `GET programs.edit?add_exercise={id}`) atau buat program baru (`GET programs.create?exercise={id}`); bagian lipat **Disembunyikan** berisi alasan `Hindari: ...` (konflik kondisi, badge merah) dan `Butuh: ...` (alat, badge kuning); empty state + tombol Reset Filter/Perbarui Profil. Preview: `/_preview/recommendations`, `?empty=1`, dan query filter di atas berfungsi dengan data dummy. |
| `GET /nutrition` (`nutrition`) | `nutrition` | `$user`, `$profile` (model `UserProfile`/null), `$nutritionPlan` (array dari `NutritionService::calculatePlan`: `bmr`, `tdee`, `calorie_target`, `protein_grams`, `fat_grams`, `carb_grams`, `strategy{title,summary,water_target_liters}`, `meals{sarapan,makan_siang,makan_malam}` masing-masing `{title,calories,menu,protein,carbs,fat}`, `formula_piring_t{sayur_buah,protein,karbo}`). | Empty state ke profil (`/profile?tab=data-diri` & `?tab=tujuan`) bila `$profile` null atau tinggi/berat/target kalori belum terisi; selain itu menampilkan ring target harian (4 `x-progress-ring`: kalori target, protein, karbohidrat, lemak sehat dengan persentase kontribusi kalori), kartu Strategi Pola Makan + Formula Piring T (3 kartu porsi) + target air, ringkasan BMR/TDEE/target/air, tab saran menu (Sarapan, Makan Siang, Makan Malam) dengan detail menu & gram makro, akordeon 5 tips pola makan, `x-health-disclaimer` di kedua kondisi. Preview: `/_preview/nutrition`, `?empty=1`, `?goal=build_muscle\|stamina\|maintain`. |
| Prefill gerakan dari rekomendasi | `programs._form` (`programs.edit` / `programs.create`) | Query string `?add_exercise={id}` (edit) / `?exercise={id}` (buat). | View `programs/_form.blade.php` membaca ID gerakan dari `$allExercises`/`$allNormalized`; bila belum ada di daftar item, menambahkan baris baru dengan `sets_default`/`reps_default` gerakan dan menampilkan banner status; submit tetap memakai `programs.update` (PUT) atau `programs.store` (POST). Preview: `/_preview/programs/edit?add_exercise=10`, `/_preview/programs/create?exercise=8`. |

Catatan Phase 11:
- Tidak ada file `/design/recommendations.*` atau `/design/nutrition.*` di repo; tampilan mengikuti design system yang berlaku dan panduan Layar 8 & 10 di `stitch.md` (banner penyaringan, kartu gerakan, modal tambah ke program, bagian "Disembunyikan", ring melingkar, Formula Piring T, tab menu, akordeon tips, disclaimer).
- `routes/preview.php` ditambah helper `$previewRecommendationData` dan `$previewNutritionData`; pustaka gerakan dummy diperluas menjadi 16 gerakan (Level `beginner`/`intermediate`/`advanced`, alat sesuai opsi profil, kontraindikasi terhadap opsi kondisi) agar filter alat/kondisi/otot/level/durasi, daftar tersembunyi, dan pagination (12 aman → 2 halaman @6) bisa diuji. Filter `duration` disimulasikan dengan estimasi `ceil(sets_default × (duration_seconds + 45) / 60)` menit; backend belum membaca `duration` (lihat `docs/backend-requests.md`).
- Pagination rekomendasi memakai view khusus `resources/views/recommendations/_pagination.blade.php` lewat `$safePaginator->links('recommendations._pagination')` agar tombol dan teks berbahasa Indonesia (`Sebelumnya`, `Berikutnya`, `Menampilkan X–Y dari Z gerakan`) serta target sentuh ≥44px di mobile.
- Filter panel dirender dua kali (desktop `lg:block` dan mobile lipat `lg:hidden`) dengan `idPrefix` berbeda (`desktop-filter`/`mobile-filter`) agar ID kontrol tidak duplikat; keduanya mengirim query string GET yang sama dan prefill dari `$userTools`/`$userConditions` (di preview default profil dummy: Matras Olahraga, Dumbbell Ringan (1-3 kg), Ramah Punggung Bawah).
- Modal "Tambah ke Program" memakai state Alpine lokal (`pickerOpen`, `selectedId`, `selectedName` dari `data-exercise-id`/`data-exercise-name`) tanpa PHP di dalam JS; tombol tutup 44px dan Escape menutup modal. Karena backend belum punya endpoint tambah 1 item ke program, form modal mengarah ke `programs.edit?add_exercise={id}` / `programs.create?exercise={id}` (alur simpan tetap lewat route program yang ada). Program tanpa daftar menampilkan petunjuk membuat program baru.
- Halaman nutrisi memakai `NutritionService` asli di preview (profil dummy Rina: 58,5 kg, 160 cm, aktivitas ringan, tujuan turun berat badan); variasi `?goal=build_muscle` menampilkan strategi surplus kalori. Bila data profil kosong, meskipun controller tetap mengirim paket default, view menampilkan empty state dan disclaimer.
- Tab menu diimplementasikan dengan `role="tablist"`/`role="tab"`/`role="tabpanel"` + `x-show`, tombol tab tinggi ≥44px (57px di 375px); akordeon tips memakai tombol 56px dan membuka satu tip sekaligus; tidak ada horizontal scroll di 375/768/1280 dan tidak ada error console.
- `programs/_form.blade.php` mendapat prefill `?add_exercise=`/`?exercise=` (dipakai modal rekomendasi) dan banner status; tidak mengubah kontrak request POST/PUT program yang sudah ada.

### Katalog & detail gerakan pengguna

| URL (nama route) | View | Variabel dari controller | Catatan |
|---|---|---|---|
| `GET /exercises` (`exercises.index`) | `exercises.index` | `$exercises` (`LengthAwarePaginator` 9 `Exercise`), `$search`, `$level`, `$muscle`, `$muscleOptions` (Collection nama otot unik), `$favorite`, `$suitable`, `$favoriteIds`, `$favoriteCount`, `$userTools`, `$formAction` (opsional, dipakai preview). | Terbuka untuk semua pengguna aktif (middleware `auth,active`, termasuk yang belum onboarding). Filter GET `search` (nama/otot/kategori/deskripsi), `level` (`beginner\|intermediate\|advanced`), `muscle`, `suitable=1` (hanya gerakan yang alatnya tersedia di profil, memakai `RecommendationService::filterByTools`; default `Tanpa Alat (Bodyweight)` bila profil belum ada), `favorite=1` (hanya favorit pengguna); urut status aktif lalu nama. Kartu grid dengan cover besar 16:9 terpusat (`x-exercise-cover`), tombol favorit hati 44px, badge level/status/kategori, deskripsi ringkas, alat, estimasi menit, tombol **Lihat Detail**; empty state kontekstual + reset; pagination. Preview: `/_preview/exercises` (+ `?favorite=1`, `?suitable=1`). |
| `GET /exercises/{exercise}` (`exercises.show`) | `exercises.show` | `$exercise` (`Exercise`, tanpa filter status aktif), `$isFavorited` (bool). | Detail lengkap semua gerakan termasuk yang `is_active=false` (badge/peringatan Nonaktif): cover besar 16:9 terpusat, badge level/kategori/status, deskripsi, **Cara Melakukan** bernomor, setelan latihan (durasi, set default, repetisi default, kategori), alat yang dibutuhkan, kondisi yang perlu dihindari, tombol favorit (`x-favorite-button` dengan label), tombol **Tambah ke Program** (`programs.create?exercise={id}`) dan tautan rekomendasi. Preview: `/_preview/exercises/show`. |
| `POST /exercises/{exercise}/favorite` (`exercises.favorite`) | redirect `back()` (fallback `exercises.index`) + flash `success` | — | Toggle favorit untuk pengguna login (grup `auth,active`). `@csrf`; tanpa field body. Flash: `Gerakan ditambahkan ke favorit.` / `Gerakan dihapus dari favorit.` Disimpan di tabel `favorites` (unik `user_id` + `exercise_id`). |

- Tautan ke detail gerakan ditambahkan di kartu rekomendasi, daftar "Disembunyikan", daftar gerakan hari ini di dashboard, daftar latihan di detail program, sesi latihan (`detail_url` di config JSON, buka tab baru), form program (`detail_url` di config `programForm`, preview cover + tautan), dan riwayat latihan.
- Navigasi pengguna: menu **Gerakan** di sidebar desktop, tautan **Semua Gerakan** di drawer akun mobile, dan tab **Jelajahi** di bottom nav mobile; tombol **Semua Gerakan** juga ada di header dashboard dan rekomendasi.
- Gambar cover besar memakai `resources/views/components/exercise-cover.blade.php` (rasio 16:9 `aspect-video`, `object-cover object-center`, fallback ilustrasi per kategori `Kekuatan`/`Kardio`/`Keseimbangan` dengan ikon + gradien, shimmer saat gambar dimuat, dan fallback otomatis bila gambar gagal dimuat); `exercise-thumbnail` tetap dipakai untuk thumbnail kecil (tabel admin dan riwayat latihan).

### Penyempurnaan UI Tahap 1 (tanpa fitur baru)

| URL (nama route) | View | Variabel dari controller | Catatan |
|---|---|---|---|
| `GET /jelajahi` (`explore`) | `explore` | tidak ada | Hub navigasi mobile di dalam grup `auth,active` (bisa diakses pengguna aktif termasuk yang belum onboarding, sama seperti `/exercises`). Empat kartu pintasan: Rekomendasi Latihan (disarankan), Semua Gerakan, Panduan Nutrisi, Riwayat Latihan. Preview: `/_preview/explore`. |

Catatan Tahap 1:
- **Bottom nav mobile pengguna** kini 5 tab: Home (`/dashboard`), Program (`/programs`), Jelajahi (`/jelajahi`), Progres (`/progress`), Profil (`/profile`), dengan ikon + label. Tab **Jelajahi** tetap aktif di halaman `/jelajahi`, `/exercises`, `/exercises/{id}`, `/recommendations`, `/nutrition`, dan `/workout-logs`. Drawer akun mobile tetap tersedia untuk info akun dan tautan Semua Gerakan.
- **Kartu "Lanjutkan Latihan"** menjadi aksi utama di dashboard (di atas 4 kartu statistik): memakai `$todayPlan`/`$activePlan`, menampilkan ringkasan hari ini + 7 hari latihan minggu ini (`$progress['workout_days_this_week']`). Kartu **Program Hari Ini** tidak lagi menampilkan tombol **Mulai Latihan** kedua; tombol utama hanya ada di kartu ini. Saat `$todayPlan` null, kartu Program Hari Ini disembunyikan dan fokus tetap pada satu aksi di kartu hero.
- **`x-exercise-cover`**: fallback per kategori (`Kekuatan` hijau/emerald + dumbbell, `Kardio` oranye/amber + activity, `Keseimbangan` biru/sky + target; kategori lain memakai placeholder umum). Gambar memakai shimmer `skeleton-shimmer` saat dimuat dan otomatis menampilkan fallback (`data-exercise-fallback`) bila gambar gagal dimuat.
- **Indikator navigasi**: `resources/js/page-transition.js` (diimpor dari `app.js`) menampilkan bilah progres tipis `#page-progress` saat pengguna mengeklik tautan internal; dimatikan untuk `target="_blank"`, unduhan, tautan eksternal/hash, dan `prefers-reduced-motion`. Tidak mengubah perilaku back/forward browser.
- **Konsistensi kartu**: `x-card` dan `x-page-header` memakai `min-w-0` pada judul agar judul panjang tidak mendorong layout di layar sempit.
- Seluruh alur lama (mulai sesi, catat berat, filter, pagination) tetap sama; tidak ada fitur baru seperti pencatatan beban per set, favorit, atau pengingat jadwal.

### Penyempurnaan Tahap 2 — catat beban/reps per set (opsional & ringkas)

| URL (nama route) | View | Variabel dari controller | Catatan |
|---|---|---|---|
| `GET /programs/{plan}/session` (`programs.session`) | `programs.session` | `$plan` (sama seperti Phase 8) | Di bawah tombol set ada lipatan tertutup default **"Catat beban & reps (opsional)"** (atribut `aria-expanded`, target `#set-log-panel`). Tiap set punya input `Beban (kg)` dan `Reps`/`Detik` (44px), boleh dikosongkan. Set tetap bisa ditandai selesai tanpa mengisi apa pun; label tombol set yang selesai menampilkan ringkasan seperti `5 kg × 12 rep` bila diisi. |
| `POST /workout-logs` (`workout-logs.store`) | redirect `progress` | — | Tambahan field opsional `set_logs` (JSON string dari hidden input di modal selesai): array grup `{exercise_id, name, unit: repetisi|detik, sets: [{set, weight_kg, reps}]}`. Nilai di luar batas dirapikan di `WorkoutLogStoreRequest::prepareForValidation` (maks 20 grup × 10 set, nama 120 karakter, `weight_kg` 0–500, `reps` 0–100); JSON rusak/kosong disimpan sebagai `null` tanpa menggagalkan simpan sesi. Form manual tidak mengirim `set_logs`. |
| `PUT /workout-logs/{workout_log}` (`workout-logs.update`) | redirect `workout-logs.index` | — | Edit manual tidak menghapus `set_logs` yang sudah tersimpan (hanya diperbarui bila field dikirim). |
| `GET /workout-logs` (`workout-logs.index`) | `workout-logs.index` | `$logs` (sama seperti Phase 8) | Bila log punya `set_logs`, tampil panel lipat `<details>` **"Catatan beban & reps (N set)"** berisi badge per set (`Set 1: 5 kg × 12 rep`, `30 dtk`, atau `Tanpa beban`). Log lama tanpa `set_logs` tampil seperti sebelumnya. |

Catatan Tahap 2:
- Kolom baru `workout_logs.set_logs` (JSON nullable) lewat migrasi `2026_12_29_000010_add_set_logs_to_workout_logs_table.php`; model `WorkoutLog` meng-cast `array` dan menyediakan `setLogGroups()` (defensif terhadap data lama) serta `formatSetEntry()`.
- Data dummy preview `/_preview/workout-logs` menyertakan contoh 2 log dengan `set_logs` (repetisi dan detik, termasuk beban 0 dan desimal) dan 1 log tanpa `set_logs`.
- Tidak ada menu/tab baru; seluruh fitur berada di alur sesi dan panel lipat di riwayat.

### Penyempurnaan Tahap 3 — favorit & filter "Sesuai Alat Saya"

| URL (nama route) | View | Variabel dari controller | Catatan |
|---|---|---|---|
| `GET /exercises` (`exercises.index`) | `exercises.index` | sama seperti di atas + `$favorite`, `$suitable`, `$favoriteIds`, `$favoriteCount`, `$userTools` | Di bawah tombol **Terapkan** ada dua centang filter cepat (target 44px): **Sesuai Alat Saya** (`suitable=1`) dan **Favorit Saya** (`favorite=1`, menampilkan jumlah favorit) plus teks kecil "Alat saya: ...". Bisa digabung dengan pencarian/level/otot dan satu sama lain. Saat `favorite=1` tanpa favorit sama sekali, empty state berbunyi "Belum ada gerakan favorit"; saat `suitable=1` tanpa hasil, tersedia tombol **Atur Alat di Profil**. |
| `GET /exercises/{exercise}` (`exercises.show`) | `exercises.show` | `$exercise`, `$isFavorited` | Tombol favorit berlabel di panel aksi samping (`Tersimpan di Favorit` / `Favorit`, `aria-pressed`). |
| `POST /exercises/{exercise}/favorite` (`exercises.favorite`) | redirect `back()` + flash `success` | — | `FavoriteController@toggle` memakai relasi many-to-many `User::favoriteExercises()` ↔ `Exercise::favoritedBy()` (tabel `favorites`, unik per user+gerakan). |
| `GET /recommendations` (`recommendations`) | `recommendations` | `$favoriteIds` (array id gerakan favorit pengguna) | Kartu "Latihan Aman untukmu" mendapat tombol hati 44px di pojok kanan atas; badge alat/kondisi panjang di banner kini membungkus baris (`x-badge` prop `wrap`) agar tidak terpotong di 360px. |

Catatan Tahap 3:
- Tabel baru `favorites` lewat migrasi `2026_12_29_000011_create_favorites_table.php`; tidak mengubah tabel `exercises`.
- Komponen baru `resources/views/components/favorite-button.blade.php` (form POST + `@csrf` + state `submitting` + `aria-pressed`/`aria-label`) dan ikon `heart-filled` di `x-icon`.
- `RecommendationService::filterByTools()` mengekstrak logika kecocokan alat (alias "Dumbbell Ringan" vs "Dumbbell Ringan (1-3 kg)", "Gym Lengkap" melonggarkan semua, gerakan tanpa alat selalu lolos) dan dipakai ulang oleh katalog; `filterSafeExercises()` tetap berperilaku sama.
- Preview `/_preview/exercises` memakai alat dummy `Matras Olahraga` + `Dumbbell Ringan (1-3 kg)` dan favorit dummy id `1, 3, 5`; `formAction` diarahkan ke URL preview agar submit filter tetap di halaman preview.
- Tidak ada menu/tab baru; favorit diakses dari tombol hati di kartu/detail dan filter di katalog.

### Penyempurnaan Tahap 4 — template program, log makan/minum, pengingat jadwal

| URL (nama route) | View | Variabel dari controller | Catatan |
|---|---|---|---|
| `GET /programs` (`programs.index`) | `programs.index` | `$plans`, `$programTemplates` (`ProgramTemplates::all()`: `slug`, `name`, `description`, `goal_type`, `days`, `level`, `icon`, `notes`, `items`), `$templateBaseUrl` (opsional; default `route('programs.create')`) | Panel lipat `<details>` **Mulai dari Template Siap Pakai** (3 kartu template) di atas pencarian saat tidak ada filter aktif. Tiap kartu menaut ke `programs.create?template={slug}`. |
| `GET /programs/create` (`programs.create`) | `programs.create` (+ `programs._templates`, `programs._form`) | `$allExercises`, `$safeExercises`, `$excludedExercises` + `$programTemplates`, `$templatePrefill` (null atau template dengan `items` sudah dicocokkan ke katalog via `ProgramTemplates::resolveItems()`) | Query `?template={slug}` mengisi otomatis nama, tujuan, hari, catatan, dan daftar gerakan di form (masih bisa diedit); banner status `data-template-notice` menjelaskan hasil pemuatan. Template tidak mengubah aturan validasi `store`. |
| `GET /programs/{program}` (`programs.show`) | `programs.show` | `$plan` (relasi `items.exercise` + `reminder`), `$reminder` (`WorkoutReminder`/null) | Panel lipat `<details>` **Pengingat Jadwal** (di bawah kartu ringkasan, sebelum daftar gerakan): status aktif/nonaktif, form jam (`reminder_time`, `type=time`, wajib) + checkbox `is_active` (hidden `0` + checkbox `1`), tombol **Simpan Pengingat**, tombol **Hapus Pengingat** (`confirm`). Panel otomatis terbuka bila ada error `reminder_time`. |
| `PUT /programs/{program}/reminder` (`programs.reminder.update`) | redirect `programs.show` + flash `success` (`Pengingat jadwal berhasil disimpan.`) | — | `WorkoutReminderController@update`: `reminder_time` (required, `date_format:H:i`), `is_active` (nullable boolean). Satu pengingat per program (`workout_reminders.workout_plan_id` unik, `updateOrCreate`). Cek kepemilikan program/admin. |
| `DELETE /programs/{program}/reminder` (`programs.reminder.destroy`) | redirect `programs.show` + flash `success` (`Pengingat jadwal dihapus.`) | — | `WorkoutReminderController@destroy`; cek kepemilikan program/admin. |
| `GET /dashboard` (`dashboard`) | `dashboard` | sama seperti Fase 10 + `$todayReminders` (array item `{plan: WorkoutPlan, time: 'HH:MM', due: bool}`) | Kartu pengingat in-app di atas 4 kartu statistik hanya untuk pengingat aktif yang hari latihan programnya cocok dengan hari ini. `due=true` (jam sekarang ≥ jam pengingat) menampilkan **Waktunya latihan!** + tombol **Lihat Program**/**Mulai Latihan**; `due=false` menampilkan **Pengingat jadwal hari ini**. |
| `GET /nutrition` (`nutrition`) | `nutrition` | sama seperti Fase 11 + `$todayIntakeLogs` (Collection `IntakeLog` hari ini), `$intakeTotals` (`food_calories`, `water_ml`, `food_count`, `water_count`), `$waterTargetMl` (integer) | Section **Catatan Makan & Minum Hari Ini** (`id="catatan-makan"`) di bawah header: ringkasan kalori vs target & air minum vs target (progress bar), tombol cepat **+250 ml**, daftar catatan hari ini + tombol hapus 44px, lipatan **Tambah Makanan** (waktu makan, nama, kalori opsional). |
| `POST /nutrition/intake` (`intake.store`) | redirect `nutrition#catatan-makan` + flash `success` | — | `IntakeLogController@store`. `type=food`: `meal_type` (`sarapan\|makan_siang\|makan_malam\|camilan`), `label` (required, max 120), `calories` (nullable integer 0–5000). `type=water`: `amount_ml` (required integer 50–3000, label otomatis "Air putih"). Tanggal selalu hari ini. |
| `DELETE /nutrition/intake/{intakeLog}` (`intake.destroy`) | redirect `nutrition#catatan-makan` + flash `success` (`Catatan makan/minum dihapus.`) | — | `IntakeLogController@destroy`; hanya pemilik catatan (selain itu 403). |

Catatan Tahap 4:
- Migrasi baru: `2026_12_29_000012_create_workout_reminders_table.php` (unik per `workout_plan_id`, cascade) dan `2026_12_29_000013_create_intake_logs_table.php` (index `user_id, log_date`). Model baru: `WorkoutReminder` (relasi `WorkoutPlan::reminder()` hasOne) dan `IntakeLog` (konstanta `MEAL_LABELS`, `mealLabel()`).
- Template program berasal dari `app/Support/ProgramTemplates.php` (3 template: `rumah-pemula`, `otot-ringan`, `stamina-harian`); gerakan dicocokkan berdasarkan nama ke katalog aktif, item yang tidak ditemukan dilewati dan banner menjelaskan bila daftar kosong.
- Pengingat bersifat **in-app** di Dashboard (bukan email/push dan tanpa scheduler); jam mengikuti zona waktu aplikasi dan hanya tampil pada hari latihan yang dipilih di program. Ikon baru `droplet` di `x-icon`.
- Preview: `/_preview/programs?` menampilkan panel template; `/_preview/programs/create?template=rumah-pemula` menampilkan form terisi + banner; `/_preview/programs/show` (atau `?no-reminder=1`) menampilkan panel pengingat; `/_preview/dashboard` menampilkan kartu pengingat; `/_preview/nutrition` menampilkan 4 contoh catatan (2 makanan, 2 air), `?empty=1` menampilkan empty state catatan.
- Tidak ada menu/tab baru: template di halaman Program (index/create), catat makan-minum di halaman Panduan Nutrisi (Jelajahi), pengingat diatur di detail Program dan tampil di Dashboard.
- Test: `tests/Feature/StageFourFeaturesTest.php` (6 test) mencakup template prefill, CRUD pengingat + visibilitas Dashboard, validasi jam, otorisasi, log makan/minum + validasi + otorisasi, pemilih gerakan program, dan seluruh route preview Tahap 4.
- **Perbaikan pemilih gerakan program (create/edit):** panel **Rekomendasi untukmu** kini menampilkan **semua** gerakan aman (bukan hanya 6) beserta jumlahnya; dropdown **Pilih Gerakan** selalu memuat semua gerakan aktif dalam dua grup `<optgroup>` ("Direkomendasikan untukmu" dan "Gerakan lain (tetap bisa dipilih)") sehingga pengguna bisa memilih gerakan di luar rekomendasi tanpa centang tambahan; pencarian `Cari Gerakan` mencakup semua gerakan aktif (nama, otot, alat, kondisi). Gerakan di luar rekomendasi tetap menampilkan label "(di luar rekomendasi)" / "(perlu perhatian)" dan peringatan konflik. `resources/js/program-form.js`: `exercisePool()` diganti `exerciseGroups(item)`, properti `showAll` dihapus.

## Fase 12 - Admin panel (views)

Belum ada file `/design/admin-*.*` di repo, jadi seluruh halaman admin mengikuti design system BugarKu dan memakai layout `<x-admin-layout :title="...">` (membungkus `<x-app-layout mode="admin">`).

| URL (nama route) | View | Variabel dari controller | Catatan |
|---|---|---|---|
| `GET /admin` (`admin.dashboard`) | `admin.dashboard` | `$totalUsers`, `$activeUsers`, `$totalExercises`, `$totalPlans` (integer), `$registrationChartLabels` (8 label `Mgg D/M`), `$registrationChartData` (8 integer pendaftar per minggu, 8 minggu terakhir), `$latestUsers` (Collection maks. 5 `User` terbaru). | 4 `x-stat-card` (Total Pengguna, Pengguna Aktif, Total Gerakan, Total Program), grafik garis pendaftaran baru per minggu (`#admin-registration-chart` + `<script type="application/json" id="admin-charts-config">`, kosong -> state `[data-chart-empty]`), tabel 5 pengguna terbaru dengan tanggal Indonesia dan tautan ke Kelola Pengguna. Preview: `/_preview/admin`, `?empty=1`. |
| `GET /admin/exercises` (`admin.exercises.index`) | `admin.exercises.index` | `$exercises` (`LengthAwarePaginator` 15 `Exercise` + `withQueryString()`). | Pencarian GET `search` (nama/otot), tabel (thumbnail/ikon, nama, otot & alat, badge kesulitan, status + toggle `PATCH admin.exercises.toggle`), aksi lihat/edit/hapus (ikon 44px), `<x-confirm-delete>` per baris, empty state, pagination. Banner error hapus (`$errors`/session error dari controller) menampilkan tombol **Nonaktifkan** (`PATCH admin.exercises.toggle`) lewat partial `admin.exercises._delete-error` dengan nama gerakan diekstrak dari pesan controller. Preview: `/_preview/admin/exercises`, `?error=1` (flash error gerakan masih dipakai), `?empty=1`. |
| `GET /admin/exercises/{exercise}` (`admin.exercises.show`) | `admin.exercises.show` | `$exercise` (`Exercise`). | Detail gerakan: gambar, badge level/kategori/status, deskripsi, petunjuk, alat yang dibutuhkan, kondisi yang dihindari, default set/reps/durasi, tombol edit/hapus. Preview: `/_preview/admin/exercises/show`. |
| `GET /admin/exercises/create` (`admin.exercises.create`), `GET /admin/exercises/{exercise}/edit` (`admin.exercises.edit`) | `admin.exercises.create`, `admin.exercises.edit` (partial `admin.exercises._form`) | `$equipmentList` (array nama alat), `$conditionsList` (array nama kondisi), `$exercise` (khusus edit). | Field: `name`, `primary_muscle`, `difficulty` (`beginner|intermediate|advanced`), `category`, `description`, `instructions`, `duration_seconds`, `reps_default`, `sets_default`, `image` (upload `enctype="multipart/form-data"`, pratinjau Alpine, validasi tipe gambar & maks 2 MB), `required_tools[]` & `contraindicated[]` (multi-select chip dari `$equipmentList`/`$conditionsList`), `is_active` (hidden `0` + checkbox `1`). Form create `POST admin.exercises.store`; edit `PUT admin.exercises.update` (`@method('PUT')`), `@csrf`, `old()`, error inline, `<x-submit-button>` dengan state `loading` Alpine. Preview: `/_preview/admin/exercises/create`, `/_preview/admin/exercises/edit`. |
| `GET /admin/equipment` (`admin.equipment.index`) | `admin.equipment.index` | `$equipment` (`LengthAwarePaginator` 15 `Equipment`). | Pencarian GET `search` (nama), tabel (nama, kode, ikon, deskripsi, aksi edit/hapus), `<x-confirm-delete>`, empty state, pagination. Preview: `/_preview/admin/equipment`, `?empty=1`. |
| `GET /admin/equipment/create` (`admin.equipment.create`), `GET /admin/equipment/{equipment}/edit` (`admin.equipment.edit`) | `admin.equipment.create`, `admin.equipment.edit` (partial `admin.equipment._form`) | `$equipment` (khusus edit). | Field: `name` (wajib), `code`, `icon`, `description`. Create `POST admin.equipment.store`; edit `PUT admin.equipment.update` (`@method('PUT')`). Preview: `/_preview/admin/equipment/create`, `/_preview/admin/equipment/edit`. |
| `GET /admin/conditions` (`admin.conditions.index`) | `admin.conditions.index` | `$conditions` (`LengthAwarePaginator` 15 `JointCondition`). | Pencarian GET `search` (nama), tabel (nama, kode, deskripsi, aksi edit/hapus), `<x-confirm-delete>`, empty state, pagination. Preview: `/_preview/admin/conditions`, `?empty=1`. |
| `GET /admin/conditions/create` (`admin.conditions.create`), `GET /admin/conditions/{condition}/edit` (`admin.conditions.edit`) | `admin.conditions.create`, `admin.conditions.edit` (partial `admin.conditions._form`) | `$condition` (khusus edit). | Field: `name` (wajib), `code`, `description`. Create `POST admin.conditions.store`; edit `PUT admin.conditions.update` (`@method('PUT')`). Preview: `/_preview/admin/conditions/create`, `/_preview/admin/conditions/edit`. |
| `GET /admin/quotes` (`admin.quotes.index`) | `admin.quotes.index` | `$quotes` (`LengthAwarePaginator` 15 `Quote`). | Pencarian GET `search` (teks kutipan/penulis), tabel (kutipan, penulis, status badge, aksi edit/hapus), `<x-confirm-delete>`, empty state, pagination. Preview: `/_preview/admin/quotes`, `?empty=1`. |
| `GET /admin/quotes/create` (`admin.quotes.create`), `GET /admin/quotes/{quote}/edit` (`admin.quotes.edit`) | `admin.quotes.create`, `admin.quotes.edit` (partial `admin.quotes._form`) | `$quote` (khusus edit). | Field: `quote_text` (wajib), `author` (wajib), `is_active` (hidden `0` + checkbox `1`, agar kutipan bisa dinonaktifkan tanpa dihapus). Create `POST admin.quotes.store`; edit `PUT admin.quotes.update` (`@method('PUT')`). Preview: `/_preview/admin/quotes/create`, `/_preview/admin/quotes/edit`. |
| `GET /admin/users` (`admin.users.index`) | `admin.users.index` | `$users` (`LengthAwarePaginator` 15 `User`). | Pencarian GET `search` (nama/email), tabel: Pengguna, Email, Peran (badge Admin/User), Status Akun (badge Aktif/Nonaktif), Terdaftar (tanggal Indonesia), Ubah Status. Baris akun sendiri (`auth()->id()`) menampilkan badge "Akun Anda" tanpa form; baris lain memakai form `PATCH admin.users.toggle` (`@method('PATCH')`, `@csrf`, tombol 44px). Tidak menampilkan detail latihan apa pun. Preview: `/_preview/admin/users`, `?empty=1`. |
| `PATCH /admin/exercises/{exercise}/toggle`, `PATCH /admin/users/{user}/toggle` | redirect `back()` dengan flash | - | Form toggle di view memakai `@csrf` + `@method('PATCH')`. Backend menolak nonaktifkan akun sendiri dengan flash error (view sudah mencegah form untuk akun sendiri). |

Catatan Fase 12:
- **Perbaikan shell aplikasi:** `App\View\Components\AppLayout` (komponen class backend) merender `resources/views/layouts/app.blade.php` dan menimpa komponen anonim `x-app-layout`, sehingga sebelumnya semua halaman memakai layout Breeze bawaan. Perbaikan frontend-only: layout kustom dipindah ke komponen anonim baru `resources/views/components/shell.blade.php`; `layouts/app.blade.php` dan `components/app-layout.blade.php` sama-sama mendelegasikan ke `<x-shell :title="..." :mode="...">`. Mode `admin` menampilkan sidebar admin (desktop `lg`), topbar dengan badge ADMIN, dan bottom nav admin mobile 6 tab (`grid grid-cols-3 sm:grid-cols-6`, 2 baris di 375px, 1 baris di 768px, tersembunyi di 1280px). Mode `user` tetap seperti sebelumnya.
- Layout admin: `<x-admin-layout :title="...">` ada di `resources/views/components/admin-layout.blade.php` dan membungkus `<x-app-layout mode="admin">`.
- Preview admin memakai `$previewAdminLogin` (user id 1 Rina Pratiwi, role `admin`) dan `$previewAdminData` (gerakan, peralatan, kondisi, kutipan, pengguna, paginator, data dashboard) di `routes/preview.php`; semua url preview berstatus 200 dan seluruh halaman diuji di 375/768/1280 tanpa horizontal page scroll.
- Komponen bersama yang disesuaikan: `modal`, `confirm-delete`, `toast` (tombol tutup/aksi minimal 44px), `input`, `select`, `textarea` (error kosong tidak lagi menghasilkan false validation state), `badge` (`whitespace-nowrap`), `stat-card` (label tidak terpotong), serta view pagination kustom `resources/views/vendor/pagination/tailwind.blade.php` (tombol halaman minimal 44px, teks Indonesia, label aksesibilitas).
- Grafik admin memakai modul yang sama `resources/js/charts.js` (`initCharts` membaca `#admin-charts-config` dan membuat grafik garis `createRegistrationChart` dengan tooltip "<n> pengguna baru"); tidak ada PHP di dalam JS.
- Form tambah/edit seluruh resource memakai `@csrf`, `@method` untuk non-POST, `old()`, error inline `@error`, dan tombol submit `<x-submit-button>` dengan spinner/disabled via Alpine `loading`; semua aksi hapus memakai `<x-confirm-delete>` dan tabel dibungkus `overflow-x-auto`.
- Semua teks berbahasa Indonesia dan tanggal ditulis manual dengan array bulan/hari Indonesia (tidak bergantung locale).
- **Gambar gerakan:** `Exercise::image_url` (accessor) mengubah `image_path` disk `public` menjadi URL `asset('storage/...')` dan bernilai `null` bila kosong. Komponen `resources/views/components/exercise-cover.blade.php` menampilkan cover besar 16:9 terpusat (gambar atau fallback ikon dumbbell) untuk kartu nama gerakan di katalog, detail gerakan, rekomendasi, dashboard, detail program, sesi latihan, dan form program; `resources/views/components/exercise-thumbnail.blade.php` tetap dipakai untuk thumbnail kecil di tabel admin dan riwayat latihan. Server/deploy wajib menjalankan `php artisan storage:link` agar `/storage/...` dapat diakses; `public/storage` tidak dilacak Git.

Catatan Fase 13:
- **Responsive & tap target:** seluruh halaman diaudit otomatis pada 375/768/1280 (49 URL x 3 lebar = 147 pemeriksaan) tanpa horizontal page scroll, tanpa tabel di luar `overflow-x-auto`, dan target sentuh interaktif minimal 44px. Ukuran `x-button` (`xs`/`sm`/`md`/`lg`) dinaikkan ke `min-h-11`/`min-h-12`; tautan navbar/footer/breadcrumb/auth, hamburger, stepper (`h-12`), select unit, slider BMI (`h-11`), file input admin, dan tombol logout dinaikkan ke 44px. Navigasi mobile user tetap bottom tab bar; landing memakai hamburger `w-11 h-11`.
- **Aksesibilitas:** topbar shell tidak lagi memakai `<h1>` ganda (judul topbar menjadi `<p>`), sehingga setiap halaman memiliki tepat satu `<h1>` visible; `x-input`, `x-select`, `x-textarea`, `x-password-input`, dan `x-number-stepper` menerima prop `id` opsional dan memakai `errorId = {fieldId}-error` (menghapus duplikat `id="password"` di profil; modal hapus memakai `id="delete-password"`). Fokus keyboard default ditambahkan di `app.css` (`:focus-visible`), kontras tombol/toast dinaikkan (`primary-dark`, `orange-700`, `red-600`, `text-emerald-900`/`text-rose-800`), dan label/alt/aria tetap lengkap.
- **State & loading:** tombol submit memakai `x-submit-button` (disabled + spinner) termasuk form logout di sidebar/topbar/drawer shell dan onboarding, serta form hapus di `x-confirm-delete`; form program memakai `x-data="programForm()"` (loading + validasi) dan form selesai sesi memakai `workoutSession.handleFinishSubmit()`. Toast flash konsisten di semua layout; empty state/pagination dipertahankan.
- **Disclaimer:** `x-health-disclaimer` ada di hasil BMI, langkah kondisi onboarding, form kondisi profil, halaman nutrisi, dan footer publik; `x-bmi-note` ada di setiap hasil BMI (kalkulator BMI, onboarding, kartu BMI profil). Tidak ada fitur baru.
- **Pembersihan:** komponen/berkas Breeze yang tidak terpakai dihapus: `layouts/guest.blade.php`, `layouts/navigation.blade.php`, `profile/partials/*`, `components/auth-session-status.blade.php`, `application-logo`, `danger-button`, `dropdown`, `dropdown-link`, `input-error`, `input-label`, `nav-link`, `primary-button`, `responsive-nav-link`, `secondary-button`, `text-input`. Seluruh komponen yang tersisa masih direferensikan view lain. `resources/js/workout-session.js` hanya mengaktifkan peringatan `beforeunload` setelah sesi berjalan (`elapsedSeconds > 0`).
- **Hasil verifikasi:** `npm run build` berhasil, `php artisan view:cache` berhasil, `php -l routes/preview.php` tanpa syntax error, audit otomatis 147 pemeriksaan: 0 horizontal overflow, 0 target sentuh <44px, 0 kontrol/tombol tanpa nama, 0 gambar tanpa alt, 0 duplikat ID, 0 tabel tanpa wrapper, 0 halaman dengan jumlah `<h1>` != 1. Satu-satunya entri console adalah 404 yang memang diharapkan pada `/halaman-tidak-ada`. Checklist QA manual ada di `docs/frontend-checklist.md`.

---

## Aturan global halaman

- Semua halaman list wajib sediakan empty state.
- Semua form wajib `@csrf`, `@method` untuk non-POST, nilai `old()`, error inline,
  dan tombol submit dengan spinner saat loading.
- Semua aksi destruktif memakai `confirm-delete` (modal + form DELETE).

---

## Polish UI (Tahap 5 — audit tampilan semua halaman utama)

Perbaikan tampilan tanpa fitur/menu/tab baru:

- **Top bar mobile (`x-shell`):** baris judul halaman kedua di bawah logo dihapus; mobile kini hanya menampilkan baris logo + avatar (64px), judul halaman tetap ada sebagai `<h1>` di konten. Drawer akun `top-16` pas di bawah top bar.
- **Kartu statistik (`x-stat-card`):** ikon sejajar label di pojok kanan, nilai (`whitespace-nowrap`) memakai lebar penuh kartu sehingga tidak pecah baris di 360px (Progres & Dashboard).
- **Tab Profil mobile (`profile/edit`):** deretan pill horizontal yang terpotong diganti grid 5 kolom (ikon + label pendek: Data Diri, Tujuan, Alat, Kondisi, Akun) sehingga semua tab terlihat tanpa scroll samping; `aria-label` tetap memakai nama lengkap.
- **Quick action Dashboard:** pill streak + tombol "Semua Gerakan" dan "Catat Berat" menjadi lebar penuh dan simetris di mobile, tetap satu baris di desktop.

Verifikasi: `npm run build`, `php artisan view:cache`, `php artisan test` (124 lulus, 972 assertion), audit otomatis 360/768/1440 (18 halaman preview): 0 overflow, 1 `<h1>` per halaman, 0 kontrol <44px, 0 error console; screenshot mobile & desktop diperiksa manual.

Lanjutan (detail program, riwayat, sesi):

- **Judul dinamis dengan `&` tidak lagi ter-escape ganda:** `AppLayout` kini menerima `title` & `mode` lewat constructor sehingga nilainya tidak di-escape lebih dulu oleh attribute bag; perbaikan berlaku untuk `<title>`, topbar desktop, dan topbar mobile di semua halaman (mis. "Program Bakar Lemak & Ramah Sendi").
- **Daftar gerakan di Detail Program:** di layar `md+` kartu gerakan memakai grid 2 kolom (cover 5/12 di kiri, judul, badge, deskripsi, cara melakukan, dan tombol di kanan rata kiri); di mobile tetap tersusun vertikal seperti sebelumnya. Halaman jadi jauh lebih pendek dan tidak menyisakan ruang kosong lebar.
- **Filter Bulan di Riwayat Latihan:** input `type="month"` (yang tampil sebagai `--------- ----` di Chrome) diganti `<select>` "Semua bulan" + 12 bulan terakhir yang terbaca ("Desember 2026"); nilai yang sedang aktif di URL tetap dipertahankan, dan ringkasan filter memakai nama bulan yang sama.
- **Label lipatan di Sesi Latihan:** "Catat beban & reps (opsional)" tidak terpotong elipsis lagi; "Opsional" pindah ke sisi kanan sejajar chevron, berganti menjadi "N terisi" saat sudah ada isian.
- Test regresi: `tests/Feature/UiPolishStageFiveTest.php` (2 test, 16 assertion) untuk judul `&` dan filter bulan.

Lanjutan (katalog gerakan & onboarding):

- **Kartu katalog gerakan lebih padat di mobile:** di bawah breakpoint `sm`, kartu berubah menjadi baris horizontal (cover persegi 96px di kiri, badge/judul/otot/alat di kanan, tombol "Lihat Detail" lebar penuh di bawah). Satu layar kini memuat sekitar 2–3 kartu alih-alih 1 kartu; tampilan desktop (`sm+`) tetap kartu vertikal di tengah.
- **Label stepper onboarding tidak terpotong:** judul langkah di stepper (mis. "Tujuan & Target", "Alat Latihan") tidak lagi memakai `truncate`; teks boleh turun baris rata kiri sehingga tidak ada elipsis di 360px.
