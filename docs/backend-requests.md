# Permintaan Frontend ke Backend

Daftar kebutuhan frontend yang BELUM ada di sisi backend. Jangan dijawab di
repo frontend; backend membangunnya di scope backend.

## Status Phase 1–5

Phase 1–5 tidak meminta endpoint baru. Frontend sudah memakai kontrak yang ada:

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

### Catatan untuk tim backend (bukan permintaan endpoint)

- Pastikan alur setelah register/login mengarah ke `/dashboard` lalu middleware
  `onboarding` mengarahkan user baru ke `/onboarding`.
- `OnboardingController@show` fallback `$equipment` belum memuat "Gym Lengkap";
  frontend menambahkannya otomatis agar sesuai spesifikasi Phase 5. Sebaiknya
  data seed/fallback backend juga menyertakan "Gym Lengkap" agar konsisten dengan
  pilihan yang tersimpan di profil.
- `ProfileController` belum memiliki endpoint untuk mengubah data fisik
  (`gender`, `birth_date`, `height_cm`, `current_weight_kg`) secara langsung.
  Saat ini tab Data Diri bersifat read-only dan tombol "Perbarui Data" diarahkan
  ke wizard `/onboarding` (yang melakukan `updateOrCreate` profil dan menambah
  `BodyLog`). Beri tahu frontend bila nanti ingin form edit data fisik inline.
- Simpan hasil BMI ke riwayat dari kalkulator publik ("Simpan ke Riwayat")
  direncanakan aktif pada Phase 9 memakai `POST /body-logs` (`weight_kg`,
  `log_date`); route `body-logs.store` sudah ada di `routes/web.php`.
- Uji PHP (`php artisan test`) masih gagal di environment backend karena
  `APP_KEY` belum tersedia untuk test (`php artisan key:generate` belum dijalankan
  di `.env`) dan kolom `users.role`/`users.is_active` serta tabel domain belum
  ada di migrasi default. Ini tidak mengubah kontrak view, tetapi perlu
  dibereskan backend agar feature test bisa hijau.
