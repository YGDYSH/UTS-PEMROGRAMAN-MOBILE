# Catatan Tugas Backend & Database BugarKu

Dokumen ini merangkum pekerjaan sisi backend/database untuk presentasi,
laporan, dan pegangan saat dosen bertanya.

## 1. Ringkasan singkat

- Aplikasi: **BugarKu** - platform kebugaran, kesehatan, dan gaya hidup aktif
  berbahasa Indonesia untuk pemula.
- Framework: **Laravel 13** dengan **Eloquent ORM**, arsitektur MVC.
- Database: **SQLite** (file `database/database.sqlite`), terhubung lewat
  `DB_CONNECTION=sqlite` di `.env`.
- Komunikasi data: **Blade view + form POST/PUT/PATCH/DELETE** (server-side),
  ditambah response JSON untuk fitur tertentu seperti `programs.auto`.
- Autentikasi: **Laravel Breeze** (session-based), ditambah login sosial
  **Google** lewat **Laravel Socialite** (provider lain disiapkan bertahap).

Alur umum: `Route -> Middleware -> Controller -> Request (validasi) ->
Model (Eloquent) -> Database -> View/Redirect`.

## 2. Lokasi file penting

| Kebutuhan | Lokasi |
|---|---|
| File database SQLite | `database/database.sqlite` |
| Migrasi skema | `database/migrations/` |
| Seeder data awal | `database/seeders/` |
| Model Eloquent | `app/Models/` |
| Controller | `app/Http/Controllers/` (admin di `Controllers/Admin/`) |
| Validasi request | `app/Http/Requests/` |
| Logika bisnis | `app/Services/` (BMI, rekomendasi, nutrisi, progres) |
| Middleware role/status | `app/Http/Middleware/` |
| Route web | `routes/web.php`, auth di `routes/auth.php` |
| Feature test | `tests/Feature/`, unit test di `tests/Unit/` |

## 3. Skema database

Total ada **20 tabel** setelah migrasi: 12 tabel aplikasi + 7 tabel
pendukung framework (`cache`, `cache_locks`, `jobs`, `job_batches`,
`failed_jobs`, `sessions`, `password_reset_tokens`) + tabel `migrations`.

### Tabel aplikasi

1. **`users`** - akun pengguna.
   - Kolom tambahan dari migrasi: `role` (default `user`, nilai: `user`,
     `admin`, `superadmin`) dan `is_active` (boolean, default `true`).
   - Kolom `password` nullable (migrasi `000013`) untuk akun yang dibuat lewat
     login Google; akun social-only dapat mengatur kata sandi lewat Lupa Password.
   - Relasi: hasOne `profile`, hasMany `workoutPlans`, `workoutLogs`,
     `bodyLogs`, `socialAccounts`.
   - Helper: `isAdmin()` (role admin/superadmin), `isSuperadmin()` (role
     superadmin), `hasCompletedOnboarding()`, dan `hasPassword()`.

2. **`user_profiles`** - data onboarding/profil user (1 user = 1 profil).
   - `user_id` unik + FK cascade.
   - Data fisik: `gender`, `birth_date`, `height_cm`, `current_weight_kg`,
     `target_weight_kg`.
   - Target: `fitness_level`, `activity_level`, `goal_type`, `target_weeks`.
   - JSON: `equipped_tools`, `joint_conditions`.
   - Aktivitas: `streak_count`, `last_active_at`.
   - Keputusan evaluasi (migrasi `000011`): `evaluation_decision`
     (`apply`/`dismiss`/null) dan `evaluation_decided_at`.

3. **`equipment`** - master alat olahraga (nama tabel sengaja singular agar
   cocok dengan model `Equipment`). Kolom: `name` unik, `code`, `icon`,
   `description`.

4. **`conditions`** - master kondisi sendi/tubuh. Kolom: `name` unik, `code`,
   `description`.

5. **`exercises`** - pustaka gerakan latihan.
   - Kolom: `name`, `description`, `instructions`, `primary_muscle`,
     `difficulty`, `category`, `required_tools` (JSON), `contraindicated`
     (JSON), `duration_seconds`, `reps_default`, `sets_default`, `media_url`,
     `image_path`, `is_active`.
   - Relasi: hasMany `planItems`, `workoutLogs`.

6. **`quotes`** - kutipan motivasi harian: `quote_text`, `author`,
   `is_active`.

7. **`workout_plans`** - program latihan milik user: `user_id`, `name`,
   `goal_type`, `days` (JSON hari latihan), `notes`, `is_active`.

8. **`workout_plan_items`** - daftar gerakan di dalam program:
   `workout_plan_id` (cascade), `exercise_id` (nullable, nullOnDelete),
   `sets`, `reps`, `rest_seconds`, `unit`, `sort_order`.

9. **`workout_logs`** - riwayat latihan: `user_id`, `workout_plan_id`
   (nullable), `exercise_id` (nullable), `duration_minutes`, `notes`,
   `completed`, `completed_at`.

10. **`body_logs`** - riwayat berat badan: `user_id`, `weight_kg`,
    `bmi_value`, `log_date`, `notes`. Ada unique `(user_id, log_date)` agar
    satu catatan per hari per user.

11. **`social_accounts`** - tautan akun OAuth: `user_id` (FK cascade),
    `provider`, `provider_id`, timestamps. Ada unique `(provider, provider_id)`
    dan `(user_id, provider)`.

12. **`password_reset_codes`** - kode OTP lupa password: `user_id` (FK cascade),
    `code_hash` (hash bcrypt, bukan kode mentah), `attempts` (default 0),
    `expires_at`, `consumed_at` (nullable), timestamps. Index
    `(user_id, consumed_at)` untuk mengambil kode aktif terbaru.

### File migrasi aplikasi (urutan eksekusi)

1. `2026_12_23_000001_add_role_and_is_active_to_users_table.php`
2. `2026_12_23_000002_create_user_profiles_table.php`
3. `2026_12_23_000003_create_equipment_table.php`
4. `2026_12_23_000004_create_conditions_table.php`
5. `2026_12_23_000005_create_exercises_table.php`
6. `2026_12_23_000006_create_quotes_table.php`
7. `2026_12_23_000007_create_workout_plans_table.php`
8. `2026_12_23_000008_create_workout_plan_items_table.php`
9. `2026_12_23_000009_create_workout_logs_table.php`
10. `2026_12_23_000010_create_body_logs_table.php`
11. `2026_12_23_000011_add_evaluation_decision_to_user_profiles_table.php`
12. `2026_12_27_000012_create_social_accounts_table.php`
13. `2026_12_27_000013_make_password_nullable_on_users_table.php`
14. `2026_12_27_000014_create_password_reset_codes_table.php`

## 4. Seeder data awal

`DatabaseSeeder` memanggil berurutan:

1. `EquipmentSeeder` - 6 alat: Tanpa Alat (Bodyweight), Dumbbell Ringan
   (1-3 kg), Matras Olahraga, Resistance Band, Kursi Kokoh, Gym Lengkap.
2. `ConditionSeeder` - 5 kondisi: Knee-Friendly, Lower Back Safe, Wrist Safe,
   Low Impact, Nyeri Lutut Parah.
3. `ExerciseSeeder` - 16 gerakan pemula dengan `required_tools` dan
   `contraindicated` yang konsisten dengan nama master data.
4. `QuoteSeeder` - 5 kutipan motivasi.
5. `UserSeeder` - 10 akun (admin, superadmin, user demo, user biasa, 2 akun
   nonaktif untuk uji blokir).
6. `DemoDataSeeder` - melengkapi user demo **Rina Pratiwi** dengan profil,
   program latihan (4 item), 4 riwayat latihan, dan 4 catatan berat badan.

Penting: nama alat dan kondisi di seeder harus sama persis dengan pilihan di
onboarding/profil karena `RecommendationService` mencocokkan string nama.

### Akun hasil seeder

| Nama | Email | Role | Status |
|---|---|---|---|
| Albert.david | `albert.david@adminbugarku.id` | superadmin | aktif |
| BugarKu Admin | `admin@bugarku.id` | admin | aktif |
| Rina Pratiwi | `rina.pratiwi@example.com` | user | aktif, data demo lengkap |
| Budi Santoso | `budi.santoso@example.com` | user | aktif |
| Siti Aminah | `siti.aminah@example.com` | user | aktif |
| Dewi Lestari | `dewi.lestari@example.com` | user | aktif |
| Rizky Pratama | `rizky.pratama@example.com` | user | aktif |
| Fajar Nugroho | `fajar.nugroho@example.com` | user | aktif |
| Andi Wijaya | `andi.wijaya@example.com` | user | nonaktif |
| Nurul Hidayah | `nurul.hidayah@example.com` | user | nonaktif |

Catatan password:
- Password superadmin diatur lewat `SUPERADMIN_PASSWORD` di `.env` (tidak ikut di-push). Bila variabel itu tidak diisi, seeder memakai password default `password`.
- Akun demo lain memakai password default `password` dari `UserSeeder.php`.

Catatan: user selain Rina belum punya profil, jadi setelah login akan masuk
onboarding dulu. Akun nonaktif ditolak oleh middleware `active`.
Setelah login, admin dan superadmin langsung diarahkan ke `/admin`, sedangkan
user biasa ke `/dashboard`. Di halaman user, admin melihat link "Panel Admin";
di panel admin ada link "Tampilan Member" untuk kembali ke sisi user.

## 5. Cara menjalankan dari nol

```powershell
composer install
copy .env.example .env
php artisan key:generate
# pastikan DB_CONNECTION=sqlite dan database/database.sqlite ada
# isi SUPERADMIN_PASSWORD di .env (opsional; default: password)
php artisan migrate:fresh --seed
php artisan storage:link
php artisan serve --host=localhost --port=8000
```

Lalu buka `http://localhost:8000`. Untuk menjalankan test:

```powershell
php artisan test
```

`php artisan migrate:fresh --seed` menghapus seluruh data lalu membangun ulang
skema dan mengisi data awal. Jangan dijalankan di database produksi.

### Login Google (opsional, butuh kredensial Google Cloud)

1. Buka Google Cloud Console, buat/pilih project.
2. Buka **APIs & Services -> OAuth consent screen**, pilih tipe External,
   isi nama aplikasi (BugarKu), email dukungan, dan tambahkan email penguji
   bila aplikasi masih berstatus Testing.
3. Buka **APIs & Services -> Credentials -> Create Credentials -> OAuth client
   ID**, pilih **Web application**.
4. Tambahkan **Authorized redirect URI** persis:
   `http://localhost:8000/auth/google/callback` (sesuaikan bila host/port
   berbeda; harus sama dengan `GOOGLE_REDIRECT_URI`).
5. Salin **Client ID** dan **Client secret** ke `.env` lokal:
   `GOOGLE_CLIENT_ID=...`, `GOOGLE_CLIENT_SECRET=...`,
   `GOOGLE_REDIRECT_URI=http://localhost:8000/auth/google/callback`, lalu
   jalankan `php artisan config:clear`.
6. `.env` tidak di-commit; `.env.example` hanya berisi nama variabel kosong.
   Tanpa kredensial, klik tombol Google akan kembali ke halaman login dengan
   pesan bahwa login Google belum dikonfigurasi.

### Mengirim kode OTP lupa password ke Gmail (SMTP)

Tanpa konfigurasi ini, `MAIL_MAILER=log` hanya menulis email ke
`storage/logs/laravel.log` dan kode tidak masuk ke inbox Gmail.

1. Di Akun Google, aktifkan verifikasi 2 langkah lalu buat **Sandi aplikasi**
   (App Password) 16 karakter. Jangan pakai password Gmail biasa.
2. Isi `.env` lokal (jangan pernah di-commit):
   ```env
   MAIL_MAILER=smtp
   MAIL_SCHEME=smtps
   MAIL_HOST=smtp.gmail.com
   MAIL_PORT=465
   MAIL_USERNAME=alamatkamu@gmail.com
   MAIL_PASSWORD="app-password-16-karakter"
   MAIL_FROM_ADDRESS=alamatkamu@gmail.com
   MAIL_FROM_NAME="BugarKu"
   ```
3. Jalankan `php artisan config:clear`, lalu coba alur Lupa Password.
4. Dengan `MAIL_MAILER=log`, kode OTP untuk uji lokal bisa dibaca di
   `storage/logs/laravel.log` (cari subjek `Kode Verifikasi Reset Password BugarKu`).

## 6. Middleware dan hak akses

- `auth`: wajib login.
- `active` (`EnsureUserIsActive`): menolak akun dengan `is_active = false`.
- `onboarding` (`EnsureOnboardingCompleted`): mengarahkan user ke `/onboarding`
  bila profil belum lengkap (tinggi & berat belum terisi).
- `admin` (`EnsureUserIsAdmin`): hanya role `admin` atau `superadmin`.

Area route:
- Publik: `/`, `/kalkulator-bmi`, auth (`/login`, `/register`, dll).
- Auth + active: `/onboarding`, `/profile/*`.
- Auth + active + onboarding: `/dashboard`, `/programs/*`, `/workout-logs/*`,
  `/body-logs/*`, `/progress`, `/recommendations`, `/nutrition`.
- Admin (`/admin/*`): dashboard admin, CRUD exercises, equipment, conditions,
  quotes, serta daftar & toggle status user.
- Khusus superadmin (`/admin/users`): ubah peran user antara `user` dan
  `admin` lewat `PATCH /admin/users/{user}/role`; admin biasa mendapat 403.
  Superadmin tidak dapat mengubah peran sendiri atau akun superadmin lain.
- Perlindungan status akun: admin biasa tidak dapat menonaktifkan admin lain
  maupun superadmin; superadmin dapat menonaktifkan admin tetapi tidak akun
  superadmin.

## 7. Fitur backend utama

- **Auth**: register, login, logout, lupa/reset password, verifikasi email,
  konfirmasi password, update password, hapus akun, serta login Google lewat
  Laravel Socialite (`GET /auth/google/redirect`, `GET /auth/google/callback`).
  Email yang sudah terdaftar tidak ditautkan otomatis dan harus login dengan
  password dulu; akun hasil login Google tanpa password diarahkan memakai
  fitur Lupa Password dari halaman Profil.
- **Lupa password (OTP email 3 tahap)**: `POST /forgot-password` memeriksa email
  terdaftar & aktif, membuat kode 6 digit (disimpan sebagai hash, berlaku 10
  menit, maksimal 5 percobaan, kirim ulang dengan jeda 60 detik), lalu
  mengirim notifikasi `PasswordResetCodeNotification`. Kode lama otomatis
  hangus saat kode baru dikirim. `GET/POST /forgot-password/verify` memeriksa
  kode; jika cocok barulah token reset Laravel dibuat dan user diarahkan ke
  `GET /reset-password/{token}` untuk mengisi password baru. Route verifikasi
  dilindungi throttle 10/menit dan pengiriman kode 6/menit.
- **BMI**: kalkulator publik + simpan hasil ke riwayat berat badan untuk user
  login.
- **Onboarding & Profil**: wizard data diri, tujuan, alat, kondisi sendi;
  update goal, alat, kondisi, password.
- **Program latihan**: CRUD `programs`, fitur buat program otomatis
  (`POST /programs/auto`), sesi latihan interaktif
  (`GET /programs/{plan}/session`), dan tambah satu gerakan langsung ke program
  (`POST /programs/{program}/items`, JSON 201 atau redirect dengan
  `exercise_id`, opsional `sets`/`reps`/`rest_seconds`/`unit`).
- **Riwayat latihan**: `index`, `store`, `update`, `destroy` (`workout-logs`),
  termasuk filter bulan.
- **Progres**: halaman `/progress`, simpan/edit/hapus catatan berat badan
  (`body-logs`), perhitungan progres dan streak, serta simpan keputusan
  evaluasi "Terapkan"/"Abaikan" (`POST /progress/evaluation`,
  `action=apply|dismiss|clear`) ke profil.
- **Rekomendasi**: filter alat, kondisi, otot, level, dan durasi; gerakan
  tidak aman masuk daftar "Disembunyikan" dengan alasan.
- **Nutrisi**: target kalori & makro dari `NutritionService`.
- **Admin panel**: statistik dashboard, CRUD exercises (termasuk upload gambar
  ke storage), equipment, conditions, quotes, serta kelola status user.
- **Pembeda role**: login admin/superadmin diarahkan ke `/admin`, link "Panel
  Admin"/"Tampilan Member", badge ADMIN vs SUPER ADMIN, dan manajemen peran
  khusus superadmin (Pengguna <-> Admin) dengan proteksi akun admin/superadmin.

## 8. Hasil pengujian (23 Des 2026)

- `php artisan test`: **62 passed, 363 assertions** (56 test sebelumnya
  ditambah 6 test `OptionalBackendFeaturesTest` untuk simpan/reset keputusan
  evaluasi, validasi, tambah satu gerakan ke program, response JSON, dan
  otorisasi pemilik/admin).
- `php artisan migrate:fresh --seed`: berhasil, 18 tabel terbentuk.
- Isi data awal: 10 users, 1 user_profiles, 6 equipment, 5 conditions,
  16 exercises, 5 quotes, 1 workout_plans, 4 workout_plan_items,
  4 workout_logs, 4 body_logs.
- QA manual HTTP end-to-end (23 Des 2026): **148 pengecekan lulus, 0 gagal**
  mencakup guest/preview, register -> onboarding -> profil -> program ->
  sesi -> log latihan -> body log -> rekomendasi -> nutrisi -> hapus akun,
  akun demo Rina, blokir akun nonaktif, CRUD admin, toggle user, dan login
  superadmin. Ditambah **22 pengecekan role/admin lulus** (redirect login
  admin/superadmin, link Panel Admin, badge, ubah peran superadmin, penolakan
  403 admin biasa, perlindungan toggle akun admin/superadmin, preview tetap
  200) dan **19 pengecekan fitur opsional lulus** (simpan/abaikan/reset
  keputusan evaluasi di progress & dashboard, tambah satu gerakan ke program
  dengan nilai kustom, serta penolakan 403 untuk user lain).
- Pemeriksaan teknis: `npm run build` berhasil, `php artisan view:cache`
  berhasil, `php -l routes/preview.php` tanpa syntax error, 32 halaman
  `/_preview/*` mengembalikan HTTP 200.
- Database lokal di-reset dengan `migrate:fresh --seed` setelah QA agar data
  demo kembali bersih.

## 9. Yang belum / opsional

- Upload gambar latihan membutuhkan `php artisan storage:link`.
- Login sosial baru **Google** yang aktif. GitHub dan Facebook belum
  diaktifkan; kredensial asli tetap diisi lokal di `.env` dan tidak di-commit.

### Update 27 Des 2026 (login Google + UI auth)

- Ditambahkan `laravel/socialite`, tabel `social_accounts`, kolom `users.password`
  nullable, controller `SocialAuthController`, konfigurasi `config/services.php`,
  dan test `tests/Feature/SocialAuthTest.php`.
- UI login/register memakai komponen bersama `x-social-login` (tombol Google,
  teks persetujuan Syarat & Ketentuan/Kebijakan Privasi, divider "atau
  lanjutkan dengan email"), indikator kekuatan password di register, perbaikan
  perataan ikon tombol submit, panel kanan auth sticky setinggi layar, dan
  petunjuk akun Google tanpa password di halaman Profil.
- `php artisan test`: **83 passed, 505 assertions**; `npm run build`,
  `php artisan view:cache`, dan pengecekan browser 360px/768px/1440px lulus.

### Update 27 Des 2026 (OTP email lupa password)

- Lupa password kini 3 tahap: isi email → masukkan kode verifikasi 6 digit →
  buat password baru (`GET /forgot-password`, `GET/POST /forgot-password/verify`,
  `GET /reset-password/{token}`).
- Ditambahkan tabel `password_reset_codes`, model `PasswordResetCode`,
  notifikasi `PasswordResetCodeNotification` + template email
  `resources/views/emails/password-reset-code.blade.php`, komponen indikator
  langkah `x-auth-steps`, dan tampilan `auth.verify-reset-code`.
- Keamanan: kode disimpan sebagai hash bcrypt, berlaku 10 menit, maksimal 5
  percobaan, kode lama hangus saat kirim ulang, jeda kirim ulang 60 detik,
  route pengiriman/verifikasi di-throttle. Token reset Laravel baru dibuat
  setelah OTP terbukti benar.
- Email lokal masih `MAIL_MAILER=log`; agar kode benar-benar masuk ke Gmail,
  atur SMTP Gmail di `.env` lokal (lihat contoh di `.env.example` dan bagian 5):
  `MAIL_MAILER=smtp`, `MAIL_SCHEME=smtps`, `MAIL_HOST=smtp.gmail.com`,
  `MAIL_PORT=465`, `MAIL_USERNAME`, `MAIL_PASSWORD` (App Password 16 karakter,
  bukan password Gmail biasa), `MAIL_FROM_ADDRESS`, lalu
  `php artisan config:clear`.
- `php artisan test`: **92 passed, 609 assertions**; `npm run build` dan
  `php artisan view:cache` berhasil.

Detail permintaan frontend ada di `docs/backend-requests.md`; checklist QA
manual ada di `docs/frontend-checklist.md`.

## 10. Tanya-jawab singkat untuk presentasi

- **Database-nya apa?** SQLite, file tunggal `database/database.sqlite`.
  Alasan: ringan, tidak perlu server terpisah, cocok untuk pengembangan dan
  demo lokal.
- **Di mana melihat isinya?** DB Browser for SQLite / ekstensi SQLite Viewer
  di VS Code / `php artisan db:show` dan `php artisan db:table users`.
- **Kenapa pakai migration?** Agar struktur tabel tercatat di Git, bisa
  dijalankan ulang di komputer lain, dan mendukung rollback.
- **Kenapa pakai seeder?** Agar data awal (alat, kondisi, gerakan, akun) cepat
  tersedia dan seragam, tanpa input manual.
- **Apakah file database ikut di-push?** Tidak, `database/database.sqlite`
  di-ignore. Yang dibagikan adalah migrasi dan seeder.
- **Bagaimana relasi data?** User punya satu profil, banyak program latihan,
  banyak log latihan, banyak log berat badan. Program punya banyak item yang
  merujuk ke exercises. Semua diatur lewat Eloquent relation dan foreign key.
- **Bagaimana keamanan akses?** Autentikasi session Laravel Breeze, middleware
  role/status/onboarding, validasi request, `@csrf`, dan pengecekan kepemilikan
  data pada aksi edit/hapus.
- **Kalau diminta pindah ke MySQL?** Ubah `.env` ke `DB_CONNECTION=mysql` dan
  siapkan database di Laragon, lalu jalankan `php artisan migrate --seed`.
