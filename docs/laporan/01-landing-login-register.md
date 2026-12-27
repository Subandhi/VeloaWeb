# Laporan Implementasi — Landing Page, Login, Register Veloa

Workspace: `RPL/Veloa_web/VeloaWeb` (Workspace A)
Database: `veloa_web` di container Docker `veloa-mysql` → dapat diakses di phpMyAdmin <http://localhost:8080>

---

## 1. Ringkasan keputusan yang dipakai

| Pertanyaan audit | Keputusan Anda | Yang diimplementasikan |
|---|---|---|
| Workspace | A (VeloaWeb) | Ya, semua pekerjaan di `RPL/Veloa_web/VeloaWeb` |
| Skema akun | Nama migration (Inggris) | `users.name`, `users.email`, `users.password`, `users.role` |
| `persetujuan_data` | Tidak perlu | Tidak ditambahkan; form register tidak meminta centang persetujuan |
| `role` | Dipertahankan | `role` default `user` + index; tidak pernah dibaca dari input |
| Database | `veloa_web` | Dibuat, dimigrasi, dapat dibuka via phpMyAdmin |
| Setelah register | Langsung ke route asesmen | Redirect ke `route('onboarding.show')` |
| Install Boost & npm | Boleh | `laravel/boost ^2.11` + `npm install` berhasil |

---

## 2. Database `veloa_web`

4 tabel aplikasi + 5 tabel infrastruktur Laravel:

```
users                  id, name(100) unique?  , email(150) UNIQUE, password,
                       role default 'user' + index, remember_token, timestamps
user_profiles          id, user_id UNIQUE FK→users ON DELETE CASCADE,
                       experience(30), training_history TEXT, time_availability,
                       assessment_step default 1, assessment_completed_at, timestamps
password_reset_tokens  email PK, token, created_at
sessions               id PK, user_id, ip_address, user_agent, payload, last_activity
cache, cache_locks, jobs, job_batches, failed_jobs, migrations  (bawaan Laravel)
```

Terverifikasi langsung dari MySQL:
- `users.email` → `UNIQUE KEY users_email_unique` ✅
- `users.role` → `DEFAULT 'user'` + `KEY users_role_index` ✅
- `user_profiles.user_id` → `FOREIGN KEY → users(id) ON DELETE CASCADE` ✅
- Password tersimpan `$2y$12$...` panjang 60 karakter (bcrypt), bukan teks biasa ✅

> [!NOTE]
> Kolom `email_verified_at` sengaja dihilangkan dari migration bawaan karena tidak ada verifikasi email pada lingkup Veloa Start dan tidak tercantum di SRS.

Akses phpMyAdmin: buka <http://localhost:8080> → login otomatis sebagai `veloa` → pilih database `veloa_web`. Untuk root gunakan user `root` / password `root`.

---

## 3. File yang dibuat

### Backend
| File | Isi |
|---|---|
| [LoginRequest.php](file:///Users/m.subandhi/Documents/Tugas_Kuliah/Semester_5/RPL/Veloa_web/VeloaWeb/app/Http/Requests/Auth/LoginRequest.php) | Validasi email+password, `Auth::attempt`, rate limit 5 percobaan, pesan netral |
| [AuthenticatedSessionController.php](file:///Users/m.subandhi/Documents/Tugas_Kuliah/Semester_5/RPL/Veloa_web/VeloaWeb/app/Http/Controllers/Auth/AuthenticatedSessionController.php) | Login/logout, `session()->regenerate()`, redirect `intended(dashboard)` |
| [RegisteredUserController.php](file:///Users/m.subandhi/Documents/Tugas_Kuliah/Semester_5/RPL/Veloa_web/VeloaWeb/app/Http/Controllers/Auth/RegisteredUserController.php) | Register, `Password::min(8)`, `Auth::login`, redirect `onboarding.show` |
| [OnboardingController.php](file:///Users/m.subandhi/Documents/Tugas_Kuliah/Semester_5/RPL/Veloa_web/VeloaWeb/app/Http/Controllers/OnboardingController.php) | Halaman kerangka asesmen Veloa Start |
| [DashboardController.php](file:///Users/m.subandhi/Documents/Tugas_Kuliah/Semester_5/RPL/Veloa_web/VeloaWeb/app/Http/Controllers/DashboardController.php) | Titik masuk setelah login |
| [UserProfile.php](file:///Users/m.subandhi/Documents/Tugas_Kuliah/Semester_5/RPL/Veloa_web/VeloaWeb/app/Models/UserProfile.php) | Model profil kemampuan |
| [routes/web.php](file:///Users/m.subandhi/Documents/Tugas_Kuliah/Semester_5/RPL/Veloa_web/VeloaWeb/routes/web.php) | 8 route aplikasi (lihat §4) |
| Migration `0001_01_01_000000_create_users_table.php` | Ditulis ulang: `role`, `name(100)`, `email(150)`, tanpa `email_verified_at` |
| Migration `2026_01_01_000020_create_user_profiles_table.php` | Tabel profil baru |

### Frontend
| File | Isi |
|---|---|
| [landing.blade.php](file:///Users/m.subandhi/Documents/Tugas_Kuliah/Semester_5/RPL/Veloa_web/VeloaWeb/resources/views/landing.blade.php) | Navbar, Hero, Cara Kerja (5 langkah), Fitur (5 + kartu penutup), Tentang, CTA, Footer |
| [auth/login.blade.php](file:///Users/m.subandhi/Documents/Tugas_Kuliah/Semester_5/RPL/Veloa_web/VeloaWeb/resources/views/auth/login.blade.php) | Email, password + toggle, ingat saya, tautan register & kembali |
| [auth/register.blade.php](file:///Users/m.subandhi/Documents/Tugas_Kuliah/Semester_5/RPL/Veloa_web/VeloaWeb/resources/views/auth/register.blade.php) | Nama, email, password + toggle, konfirmasi |
| [onboarding/show.blade.php](file:///Users/m.subandhi/Documents/Tugas_Kuliah/Semester_5/RPL/Veloa_web/VeloaWeb/resources/views/onboarding/show.blade.php) | Kerangka asesmen (menyatakan alur belum tersedia) |
| [dashboard.blade.php](file:///Users/m.subandhi/Documents/Tugas_Kuliah/Semester_5/RPL/Veloa_web/VeloaWeb/resources/views/dashboard.blade.php) | Status asesmen, data akun, info lingkup |
| [components/layouts/app.blade.php](file:///Users/m.subandhi/Documents/Tugas_Kuliah/Semester_5/RPL/Veloa_web/VeloaWeb/resources/views/components/layouts/app.blade.php) | Layout publik |
| [components/layouts/guest.blade.php](file:///Users/m.subandhi/Documents/Tugas_Kuliah/Semester_5/RPL/Veloa_web/VeloaWeb/resources/views/components/layouts/guest.blade.php) | Layout 2 kolom untuk login/register |
| Komponen `brand-logo`, `button`, `input-label`, `text-input`, `input-error` | Sistem komponen Veloa |
| [app.css](file:///Users/m.subandhi/Documents/Tugas_Kuliah/Semester_5/RPL/Veloa_web/VeloaWeb/resources/css/app.css) | Token desain + `@font-face` Outfit/Inter + state header |
| [app.js](file:///Users/m.subandhi/Documents/Tugas_Kuliah/Semester_5/RPL/Veloa_web/VeloaWeb/resources/js/app.js) | Toggle password, header scroll, tutup menu mobile |
| [vite.config.js](file:///Users/m.subandhi/Documents/Tugas_Kuliah/Semester_5/RPL/Veloa_web/VeloaWeb/vite.config.js) | Hapus plugin font Bunny (font lokal) |

### Aset
`public/images/brand/` (3 file logo), `public/images/hero/` (6 foto), `public/fonts/` (8 woff2 Outfit+Inter) — disalin dari Workspace B, bukan dibuat ulang.

### Tes
`tests/Feature/Auth/AuthenticationTest.php` (12), `tests/Feature/Auth/RegistrationTest.php` (10), `tests/Feature/LandingPageTest.php` (6).

---

## 4. Route

| Method | URI | Name | Middleware |
|---|---|---|---|
| GET | `/` | `landing` | publik |
| GET/POST | `/register` | `register` / – | `guest` |
| GET/POST | `/login` | `login` / – | `guest` |
| POST | `/logout` | `logout` | `auth` |
| GET | `/onboarding` | `onboarding.show` | `auth` |
| GET | `/dashboard` | `dashboard` | `auth` |

Perilaku redirect yang terverifikasi:
- Sudah login buka `/login` atau `/register` → `/dashboard` (middleware `guest` bawaan Laravel).
- Belum login buka `/dashboard` atau `/onboarding` → `/login`.
- Login sukses → `/dashboard`; register sukses → `/onboarding`; logout → `/`.

---

## 5. Identitas visual yang diterapkan

| Token | Nilai | Terverifikasi di browser |
|---|---|---|
| Font judul | Outfit | `h1Font = "Outfit, ui-sans-serif..."` ✅ |
| Font isi | Inter | `bodyFont = "Inter, ..."` ✅ |
| Biru utama | `#0051D5` | dipakai tombol & tautan |
| Biru gelap | `#00288E` | `heroBg = rgb(0, 40, 142)` ✅ |
| Aksen lime | `#B2F746` | 4 tombol lime di landing ✅ |
| Radius | 12 (tombol), 16 (kartu), 24 (panel besar) | konsisten di 3 halaman |

---

## 6. Hasil pengujian

### Tes otomatis — `php artisan test`
```
{"result":"passed","tests":30,"passed":30,"assertions":108}
```

| Area | Tes |
|---|---|
| Landing | Bisa diakses tanpa login; memuat nama 5 fitur; tautan ke login/register; tidak membocorkan navigasi privat; CTA berubah saat login; route privat menolak tamu |
| Login | Kredensial valid berhasil; **sesi diregenerasi**; password salah ditolak; **pesan identik** untuk email terdaftar vs tidak; input kosong; email format salah; **rate limit setelah 5 percobaan**; rate limiter dibersihkan setelah sukses; guest middleware; logout |
| Register | Berhasil + redirect `/onboarding`; **hash bcrypt** (bukan plaintext); **role tidak bisa dieskalasi** (`role=admin` diabaikan); email duplikat; email invalid; password < 8; konfirmasi beda; field kosong; nama > 100 |

### Tes browser end-to-end (Playwright, Chromium headless)
```
after daftar click -> /register
after register     -> /onboarding   (h1: "Asesmen kemampuan awal")
dashboard          -> /dashboard    (h1: "Halo, Pelari Uji E2E")
after logout       -> /
private route      -> /login
wrong password     -> "Email atau kata sandi tidak sesuai."
login success      -> /dashboard
console errors: none
```

### Responsivitas & layout
```
horizontal overflow: 0px pada landing (1440/834/390), login, register
overlaps: [] pada landing @1440, @834, @390
clipped buttons: []
semua gambar termuat: 4/4 logo, 0 broken
menu mobile: terbuka, inside viewport (left 146, right 370 dari 390)
grid: hero 1 kolom di tablet, fitur 2 kolom di tablet
input: 16px & tinggi 50px di mobile (mencegah zoom iOS)
tombol submit: tinggi 44px (target sentuh)
password toggle: password → text, label berubah jadi "Sembunyikan"
```

### Kontras warna
`/login` dan `/register`: **0 pelanggaran** WCAG AA.
Landing: 3 flag awal sudah diperbaiki (nomor langkah `text-primary-200` → `text-primary`; teks ilustrasi `on-dark/60` → `on-dark/80`). Sisa 1 flag pada tautan "Masuk" terbukti **false positive** — tautan itu duduk di atas hero `#00288E` (putih di atas biru gelap), bukan di atas `body`. Diverifikasi ulang: at top `color = rgb(255,255,255)` di atas hero; setelah scroll `color = rgb(68,70,83)` di atas `rgba(255,255,255,0.95)`.

### Kualitas kode
`./vendor/bin/pint --test` → **passed**, tanpa perubahan yang diperlukan.

---

## 7. Kendala dan perbedaan yang perlu Anda ketahui

1. **Halaman asesmen masih kerangka.** Register mengarah ke `/onboarding` sesuai instruksi, tetapi formulir asesmen (pengalaman, riwayat latihan, ketersediaan waktu) **belum dibuat** karena di luar lingkup §10. Halaman itu menyatakan hal tersebut secara eksplisit dan menyediakan tombol ke halaman utama.

2. **"Lupa kata sandi?" tidak ditampilkan.** Prompt §6.7 mensyaratkannya hanya jika route reset tersedia. Saya belum membuat `PasswordResetLinkController`/`NewPasswordController` karena di luar lingkup Landing/Login/Register. Kolom `password_reset_tokens` sudah ada di skema sehingga bisa diaktifkan kapan saja. **Beri tahu saya jika ingin saya tambahkan.**

3. **Tidak ada centang persetujuan di Register.** Sesuai keputusan Anda ("tidak usah, sesuaikan dengan prompt diawal saja"). Catatan: SRS VLO-001 menyebut persetujuan penggunaan data wajib saat pendaftaran — ini perbedaan yang tersisa antara SRS dan implementasi.

4. **Satu tombol lime per layar** (aturan desain Workspace B) sedikit dilonggarkan di landing karena navbar + hero + CTA semuanya punya aksi; saya urutkan hierarkinya (lime = aksi utama, glass = sekunder).

5. **Dua logo bertumpuk di header.** Trik `data-[scrolled=true]:` Tailwind tidak bekerja untuk child element, jadi state header saya pindahkan ke CSS biasa (`.site-header[data-scrolled='true']`).

6. **Workspace B (`project/veloa`) tidak saya sentuh sama sekali** — termasuk DB `veloa` yang berisi 4 user nyata. Semua pekerjaan di database baru `veloa_web`.

7. **Data uji sudah dibersihkan.** Akun `uji.*@contoh.test` hasil tes E2E dihapus; `veloa_web.users` sekarang kosong, siap menerima pendaftaran Anda.

8. **`.env.example` diperbarui** ke MySQL `veloa_web` dengan `DB_PASSWORD` kosong (tanpa kredensial). `.env` asli berisi `DB_PASSWORD=veloa` dan tidak boleh di-commit (sudah ada di `.gitignore`).

9. **Workspace A bukan git repository**, jadi tidak ada commit yang bisa saya buat. Jika Anda ingin versioning, jalankan `git init` lebih dulu.

---

## 8. Cara menjalankan

```bash
cd RPL/Veloa_web/VeloaWeb
php artisan serve        # server dev saat ini aktif di http://127.0.0.1:8000
npm run dev              # opsional, untuk hot reload; aset sudah di-build
```

Landing: <http://127.0.0.1:8000> · Login: `/login` · Register: `/register`
phpMyAdmin: <http://localhost:8080> → database `veloa_web`

## 9. Bukti tampilan

Screenshot tersimpan di `docs/screenshots/landing-auth/`.

![Landing Page — desktop](../screenshots/landing-auth/landing-desktop.png)

![Landing Page — mobile](../screenshots/landing-auth/landing-mobile.png)

![Login — desktop](../screenshots/landing-auth/login-desktop.png)

![Register — desktop](../screenshots/landing-auth/register-desktop.png)

## 10. Tahap berikutnya (menunggu persetujuan)

- Formulir asesmen Veloa Start yang fungsional (mengisi `user_profiles`).
- Aktifkan reset kata sandi (controller + 2 view + route).
- Lanjut ke Veloa Goal sebagai fitur pertama sesuai Sprint 1.
