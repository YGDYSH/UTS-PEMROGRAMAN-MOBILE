# Checklist QA Manual Frontend BugarKu

Checklist ini dipakai untuk memverifikasi hasil Phase 13 (polish, responsive, aksesibilitas) sebelum presentasi atau rilis. Semua halaman diuji tanpa fitur baru.

## Cara menjalankan

1. Siapkan `.env` dan database seperti biasa, lalu jalankan `php artisan serve` dan `npm run dev` (atau `npm run build` untuk aset produksi).
2. Buka setiap halaman pada lebar **375px**, **768px**, dan **1280px** (Chrome DevTools → Toggle device toolbar).
3. Halaman `/_preview/...` hanya aktif di environment `local` dan memakai data dummy. Halaman asli (`/`, `/kalkulator-bmi`, `/login`, `/register`, dll.) memerlukan database/route backend yang sesuai.
4. Setelah perubahan view, jalankan `npm run build` dan `php artisan view:cache`.

## Checklist global (berlaku semua halaman)

- [ ] Tidak ada horizontal page scroll di 360px, 768px, dan 1440px (`document.documentElement.scrollWidth <= window.innerWidth`).
- [ ] Tabel berada di dalam kontainer `overflow-x-auto` dan bisa digeser horizontal tanpa mendorong layout halaman.
- [ ] Semua tombol, tautan, input, select, checkbox/radio (area label), dan ikon aksi memiliki target sentuh minimal 44×44px.
- [ ] Navigasi mobile pengguna memakai bottom tab bar 5 tab (Home, Program, Jelajahi, Progres, Profil) dengan ikon + label; navigasi admin mobile memakai 6 tab; landing memakai tombol hamburger dengan menu yang bisa dibuka/tutup.
- [ ] Bilah progres navigasi tipis di atas halaman muncul saat tautan internal diklik dan tidak tampil saat `prefers-reduced-motion`.
- [ ] Hanya ada satu `<h1>` visible per halaman.
- [ ] Semua input/select/textarea memiliki label atau `aria-label`; gambar memiliki `alt`.
- [ ] Fokus keyboard terlihat (`focus-visible` ring/outline) pada tombol, tautan, input, tab, dan modal.
- [ ] Kontras teks tombol utama/sekunder/danger cukup terhadap latar belakang.
- [ ] Setiap form non-GET memiliki `@csrf`, `@method` untuk PUT/PATCH/DELETE, nilai `old()`, error inline `@error`, dan tombol submit disabled + spinner saat diproses.
- [ ] Notifikasi sukses/gagal/info tampil sebagai toast yang konsisten (warna dan ikon sesuai tone).
- [ ] Semua aksi hapus memakai modal konfirmasi (`x-confirm-delete`) dengan tombol batal dan konfirmasi.
- [ ] Empty state tampil saat data kosong dan menyertakan ajakan aksi yang relevan.
- [ ] Pagination tampil konsisten (tombol minimal 44px, teks Indonesia) saat data lebih dari satu halaman.
- [ ] Tidak ada error JavaScript di console (404 halaman yang memang tidak ada dan peringatan `beforeunload` setelah sesi latihan berjalan adalah perilaku yang diharapkan).
- [ ] Ikon hanya berasal dari `<x-icon name="..." />`.

## Alur Guest / Publik

| Halaman / URL | Yang diperiksa | State / Catatan |
| --- | --- | --- |
| Landing `/` dan `/_preview/landing` | Navbar desktop & hamburger mobile, tautan `#fitur`, `#program`, `#cara-kerja`, tombol `Masuk`/`Daftar Gratis`, footer, disclaimer kesehatan di footer | 375px tidak overflow; menu mobile bisa dibuka/tutup; semua tautan navbar/footer target ≥44px |
| Kalkulator BMI `/kalkulator-bmi` dan `/_preview/bmi` | Input jenis kelamin, umur, slider tinggi/berat, hasil BMI, kategori, `x-bmi-note`, `x-health-disclaimer`, CTA guest (`Daftar untuk Dapat Program Latihan`), tautan `Masuk untuk menyimpan hasil` | `/_preview/bmi?auth=1` menampilkan CTA user (`Simpan ke Riwayat`, `Buat Program dari Hasil Ini`); pesan validasi tampil inline; slider mudah disentuh |
| Login `/login` | Input email/password, `Ingat saya`, `Lupa password?`, tombol submit spinner, tautan `Daftar Gratis` | Error validasi tampil; tombol disabled saat submit; target tautan ≥44px |
| Register `/register` | Input nama/email/password/konfirmasi, checkbox syarat, tombol submit spinner, tautan `Masuk` | Error validasi tampil; checkbox bisa diklik lewat label |
| Lupa password `/forgot-password` | Indikator langkah 1–3, input email, tombol `Kirim Kode Verifikasi` | Email tidak terdaftar/nonaktif tampil error; sukses diarahkan ke halaman verifikasi kode |
| Verifikasi kode `/forgot-password/verify?email=...` | Email tujuan, input kode 6 digit, tombol `Verifikasi Kode`, tombol `Kirim Ulang Kode`, tautan ubah email/masuk | Kode salah/kedaluwarsa/terlalu banyak percobaan tampil error; kirim ulang kena jeda 60 detik |
| Reset password `/reset-password/{token}` | Indikator langkah 3, email terverifikasi, password baru + indikator kekuatan, konfirmasi, tombol simpan | Hanya dapat diakses setelah kode OTP benar; error validasi tampil |
| Halaman error 403/404/419/500 | Heading, pesan, tombol kembali | Coba `/halaman-tidak-ada` untuk 404; tampilan tetap rapi di 375px |
| UI Preview `/_preview/ui` | Seluruh komponen design system (tombol, badge, input, select, textarea, card, modal, toast, disclaimer, bmi-note) | Pastikan semua varian tombol ≥44px dan kontras terbaca |

## Alur User (setelah login)

| Halaman / URL | Yang diperiksa | State / Catatan |
| --- | --- | --- |
| Onboarding `/_preview/onboarding` | 4 langkah: data diri, kondisi, target, ringkasan; tombol `Keluar` dengan loading; `x-bmi-note` pada hasil BMI; `x-health-disclaimer` pada langkah kondisi; navigasi langkah | Validasi per langkah; tombol lanjut/kembali ≥44px; tidak overflow di 375px |
| Dashboard `/_preview/dashboard` | Kartu hero `Lanjutkan Latihan` dengan satu CTA utama `Mulai Latihan`, ringkasan minggu ini (7 hari), 4 kartu statistik, `Program Hari Ini`, saran, grafik | `?empty=1` belum ada program (tombol `Buat Program`); `?rest=1` hari istirahat; pastikan hanya ada satu tombol `Mulai Latihan` di halaman |
| Jelajahi `/_preview/explore` | 4 kartu pintasan (Rekomendasi Latihan, Semua Gerakan, Panduan Nutrisi, Riwayat Latihan), tab `Jelajahi` aktif di bottom nav | Tidak overflow di 360px; kartu bisa diketuk ke halaman tujuan |
| Profil `/_preview/profile` | Tab Data Diri, Tujuan, Alat, Kondisi, Akun; form update data diri, tujuan, alat, kondisi, password; tombol `Hitung Ulang di Kalkulator BMI`; `x-bmi-note` di kartu BMI; `x-health-disclaimer` di form kondisi; hapus akun via modal | ID input unik (tidak ada duplikat `id="password"`); error validasi inline; modal hapus meminta password dan memakai loading |
| Program latihan `/_preview/programs`, `/create`, `/edit`, `/show` | Daftar/kartu program, pencarian/filter, menu aksi, panel lipat `Mulai dari Template Siap Pakai` (3 kartu), form nama/hari/gerakan/stepper set-repetisi-istirahat, tombol `Buat Program Otomatis`, konfirmasi hapus; di detail program panel lipat `Pengingat Jadwal` (jam, aktif/nonaktif, simpan/hapus) | Empty state; stepper dan select unit ≥44px; submit program memakai spinner; validasi nama/hari/gerakan tampil; `/_preview/programs/create?template=rumah-pemula` mengisi form + banner `data-template-notice`; `/_preview/programs/show?no-reminder=1` menampilkan state belum diatur; panel pengingat tidak overflow di 360px |
| Sesi latihan `/_preview/programs/session` | Timer, daftar gerakan, tombol set selesai, timer istirahat, modal `Selesaikan Latihan?`, tombol `Selesai & Simpan Latihan`; lipatan `Catat beban & reps (opsional)` tertutup default, input beban/reps per set, badge set selesai (`5 kg × 12 rep`), info jumlah set terisi di modal selesai | Form finish memakai spinner/disabled; peringatan sebelum meninggalkan halaman hanya muncul setelah sesi berjalan; tidak overflow di 360/768/1440; set tetap bisa ditandai selesai tanpa mengisi beban/reps; input ≥44px |
| Riwayat latihan `/_preview/workout-logs` | Daftar sesi, ringkasan durasi/gerakan, panel lipat `Catatan beban & reps (N set)` berisi badge per set, aksi edit/hapus, pagination | Empty state; modal edit/hapus berfungsi dan memakai loading; log tanpa catatan beban tampil normal; edit manual tidak menghapus catatan beban |
| Progres `/_preview/progress` | Tab berat badan & olahraga, grafik, form catat berat, edit/hapus catatan berat, `x-health-disclaimer` | Empty state; grafik tampil tanpa error console; modal edit/hapus memakai loading |
| Rekomendasi `/_preview/recommendations` | Filter, daftar gerakan, filter aktif, tombol reset, pagination, kartu bergambar cover besar terpusat, tombol favorit hati 44px di kartu, tautan detail di kartu & daftar tersembunyi | `?empty=1` empty state; chip filter target ≥44px; gambar tidak pecah; badge kondisi panjang membungkus di 360px (tidak terpotong) |
| Semua Gerakan `/_preview/exercises` | Filter pencarian/level/otot, centang `Sesuai Alat Saya` & `Favorit Saya (N)`, grid kartu cover besar 16:9 terpusat dengan tombol favorit hati 44px, badge level/status/kategori, tombol detail, pagination; placeholder ilustrasi berbeda per kategori (`Ilustrasi Kekuatan`/`Kardio`/`Keseimbangan`) saat gambar tidak ada | Tidak overflow di 360/768/1440; keduanya bisa digabung (`?suitable=1&favorite=1`); `?favorite=1` menampilkan empty state "Belum ada gerakan favorit" untuk pengguna tanpa favorit; `?suitable=1` menyembunyikan gerakan yang alatnya tidak dimiliki dan menampilkan tombol `Atur Alat di Profil` saat kosong; reset filter berfungsi |
| Detail Gerakan `/_preview/exercises/show` | Cover besar terpusat, badge, deskripsi, langkah Cara Melakukan bernomor, setelan latihan, alat, kondisi, tombol favorit berlabel (`Tersimpan di Favorit` / `Favorit`), tombol Tambah ke Program | Gerakan nonaktif tetap bisa diakses + peringatan; tautan Tambah ke Program mengarah ke form program; tidak overflow di 360/768/1440; tombol favorit 44px dan `aria-pressed` sesuai state |
| Nutrisi `/_preview/nutrition` | Panduan nutrisi, target kalori/makro, section `Catatan Makan & Minum Hari Ini` (ringkasan kalori & air vs target, tombol `+250 ml`, daftar catatan + hapus 44px, lipatan `Tambah Makanan`), daftar makanan, `x-health-disclaimer` | `?empty=1` empty state panduan + pesan belum ada catatan; form makanan menampilkan error validasi inline; tombol `+250 ml` dan hapus ≥44px; tidak overflow di 360/768/1440 |
| Dashboard pengingat `/_preview/dashboard` | Kartu `Pengingat jadwal hari ini` / `Waktunya latihan!` di atas 4 kartu statistik saat pengingat aktif di hari latihan, tombol `Lihat Program` & `Mulai Latihan` | `?empty=1` tanpa pengingat; tidak ada pengingat di hari bukan jadwal; tidak overflow di 360px |

## Alur Admin

| Halaman / URL | Yang diperiksa | State / Catatan |
| --- | --- | --- |
| Dashboard admin `/_preview/admin` | Statistik, grafik pendaftaran, ringkasan konten, navigasi admin | `?empty=1` empty state; grafik tanpa error console |
| Gerakan `/_preview/admin/exercises` (+ `create`, `edit`, `show`) | Tabel gerakan, pencarian, filter, tombol tambah/edit/hapus/toggle status, form gambar/file | `?error=1` dan `?empty=1`; file input ≥44px; modal hapus loading |
| Peralatan `/_preview/admin/equipment` (+ `create`, `edit`) | Tabel, form, toggle status, hapus | `?empty=1`; validasi inline |
| Kondisi `/_preview/admin/conditions` (+ `create`, `edit`) | Tabel, form, toggle status, hapus | `?empty=1`; validasi inline |
| Kutipan `/_preview/admin/quotes` (+ `create`, `edit`) | Tabel, form kutipan/penulis, toggle status, hapus | `?empty=1`; validasi inline |
| Pengguna `/_preview/admin/users` | Tabel pengguna, pencarian, toggle aktif/nonaktif; baris akun sendiri menampilkan badge `Akun Anda` tanpa form | `?empty=1`; tombol toggle ≥44px; pagination tampil |

## Pemeriksaan khusus disclaimer & catatan BMI

- [ ] `x-health-disclaimer` tampil di hasil BMI (`/kalkulator-bmi`).
- [ ] `x-health-disclaimer` tampil di langkah kondisi onboarding.
- [ ] `x-health-disclaimer` tampil di form kondisi pada halaman profil (tab Kondisi).
- [ ] `x-health-disclaimer` tampil di halaman nutrisi.
- [ ] `x-health-disclaimer` tampil di footer halaman publik/guest.
- [ ] `x-bmi-note` tampil di setiap hasil BMI: kalkulator BMI, hasil BMI onboarding, kartu BMI profil.

## Pemeriksaan teknis sebelum selesai

- [ ] `npm run build` berhasil tanpa error.
- [ ] `php artisan migrate` berhasil (termasuk migrasi Tahap 2 `set_logs`, Tahap 3 `favorites`, Tahap 4 `workout_reminders` & `intake_logs`).
- [ ] `php artisan view:cache` berhasil (tidak ada Blade error).
- [ ] `php -l routes/preview.php` tidak ada syntax error.
- [ ] `php artisan test` dijalankan sebagai laporan; kegagalan yang sudah ada sebelumnya terkait skema database test (`user_profiles`, `users.is_active`, `users.role`) bukan berasal dari view frontend.
- [ ] `git status` hanya berisi perubahan frontend/docs yang diizinkan (tidak ada perubahan `app/**`, `database/**`, `tests/**`, `routes/web.php`, `routes/auth.php`, `config/**`, `.env`).

## Polish UI Tahap 5 (hasil audit)

- [ ] Top bar mobile hanya satu baris (logo + avatar), tanpa judul ganda di atas `<h1>` halaman.
- [ ] Kartu statistik 360px: label dan nilai tidak pecah baris aneh; ikon di kanan atas sejajar label.
- [ ] Tab Profil mobile: 5 tab terlihat semua dalam grid, tidak ada tab terpotong di tepi kanan.
- [ ] Quick action Dashboard mobile: streak + "Semua Gerakan" + "Catat Berat" tersusun rapi selebar kartu, tanpa teks tombol terbungkus.
- [ ] Semua pemeriksaan otomatis 360/768/1440 tetap 0 overflow, 1 `<h1>`, target sentuh ≥44px, 0 error console.
- [ ] Judul program/gerakan yang mengandung `&` tampil normal di topbar, `<title>`, dan `<h1>` (tidak muncul `&amp;`).
- [ ] Riwayat Latihan: filter bulan berupa dropdown yang terbaca, bukan input bulan kosong bergaris.
- [ ] Detail Program (desktop): daftar gerakan tampil 2 kolom sejajar; di mobile tetap 1 kolom.
- [ ] Sesi Latihan: label "Catat beban & reps" + "Opsional" tampil utuh tanpa elipsis di 360px.
- [ ] Katalog Gerakan (mobile 360px): kartu tampil horizontal (cover kecil di kiri, info di kanan) dan tombol "Lihat Detail" tetap selebar kartu.
- [ ] Stepper Onboarding: semua judul langkah terbaca utuh tanpa elipsis di 360px.

## Catatan baseline

- Halaman `/_preview/...` membutuhkan `APP_ENV=local` dan sengaja tidak tersedia di production.
- Peringatan Chrome `beforeunload` pada halaman sesi latihan setelah timer berjalan adalah perilaku yang diinginkan agar pengguna tidak kehilangan progres.
- Kegagalan test backend Phase 8–12 masih sama dan dicatat di `docs/backend-requests.md`; Phase 13 tidak mengubah backend.
