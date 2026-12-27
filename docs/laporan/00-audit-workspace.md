# Laporan Tahap 0 — Audit Workspace Veloa

Status: **audit selesai, belum ada kode/migration yang dibuat atau diubah.**
Tanggal audit: 9 Desember 2026

---

## 1. Temuan utama (perlu keputusan Anda lebih dulu)

> [!IMPORTANT]
> Ada **dua project Laravel** di mesin ini, dan keduanya bukan kondisi yang diasumsikan prompt.

| | Workspace A (aktif di sesi ini) | Workspace B |
|---|---|---|
| Path | `.../Semester_5/RPL/Veloa_web/VeloaWeb` | `.../Semester_5/project/veloa` |
| Isi | Skeleton Laravel baru, **kosong dari autentikasi** | Aplikasi Veloa lengkap |
| `resources/views` | hanya `welcome.blade.php` | ± 60 view (landing, auth, journey, admin, dst.) |
| `routes/auth.php` | **tidak ada** | ada, lengkap (Breeze) |
| `app/Http/Controllers` | hanya `Controller.php` | lengkap, termasuk `Auth/*`, `OnboardingController` |
| `app/Models` | hanya `User.php` | 33 model |
| Migration | 3 (users/cache/jobs bawaan) | 48 migration |
| Database `.env` | `DB_CONNECTION=sqlite` | `mysql` → DB `veloa` |
| Git | bukan repo git | repo git (ada perubahan belum di-commit) |
| Docker MySQL/phpMyAdmin | tidak terkait | `veloa-mysql` + `veloa-phpmyadmin` (hidup) |

Konsekuensi: instruksi prompt ("gunakan `RegisteredUserController` yang sudah tersedia", "gunakan `LoginRequest`", "gunakan `routes/auth.php`", "gunakan aset logo/font yang ada") **hanya benar untuk Workspace B**. Workspace A belum punya autentikasi, layout, komponen, logo, maupun aset gambar.

### Perbandingan detail

| Item | Workspace A (VeloaWeb) | Workspace B (project/veloa) |
|---|---|---|
| PHP | 8.5.4 | 8.5.4 |
| Laravel | 13.46.0 | 13.x (sama) |
| Tailwind | v4 via `@tailwindcss/vite`, tema default (`Instrument Sans`), tanpa token Veloa | v4 + **token lengkap**: Outfit/Inter, `--color-primary #0051d5`, `--color-primary-deep #00288e`, `--color-lime #b2f746`, radius 12/16/24 |
| Logo/aset | tidak ada | `public/images/brand/{veloa-mark,veloa-lockup,veloa-lockup-light}.png`, `public/images/hero/*.webp` |
| Landing page | belum ada | `welcome.blade.php` (210 baris, hero + cara kerja + fitur + CTA, sudah pakai token) |
| Login/Register | belum ada | `auth/login.blade.php`, `auth/register.blade.php` (bergaya Veloa) |
| Layout | belum ada | `components/guest-layout`, `brand-logo`, `button`, `text-input`, dll. |
| Laravel Boost (AGENTS.md) | **belum terpasang** | terpasang di `composer.json`? (tidak diverifikasi di B) |

---

## 2. Versi runtime & konfigurasi yang terverifikasi

```
PHP 8.5.4 (Homebrew), Composer 2.9.5, Node v26.11.1, npm 11.20.0
Laravel Framework 13.46.0
Ekstensi PHP tersedia: pdo_mysql, pdo_sqlite, mbstring, openssl
```

`php artisan route:list` di Workspace A hanya memuat **4 route**: `GET /` (welcome), `storage/{path}`, dan `up`.

Konfigurasi autentikasi Workspace A masih default Laravel:
- `config/auth.php`: guard `web` (session) → provider `users` (eloquent, `App\Models\User`), password broker `users`.
- Tidak ada alias middleware kustom di `bootstrap/app.php`.
- Tidak ada `LoginRequest`, tidak ada `Auth` controller, tidak ada rate limiter kustom.

---

## 3. Entitas & atribut menurut dokumen acuan

### 3.1 Apa yang benar-benar tertulis di SRS

`SOFTWARE REQURMENT SPESIFICATION.docx` / `Veloa_SRS_Revisi_SQD.docx`:

- Bagian **4.5 Kebutuhan Database** hanya berisi gambar ERD + satu paragraf: *"Physical ERD Website Veloa menggambarkan struktur penyimpanan data ke dalam **sembilan tabel** ... data pengguna, asesmen, target, rencana latihan, sesi latihan, pencatatan aktivitas, tinjauan mingguan, penyesuaian rencana, dan preferensi pengguna."*
- **Tidak ada daftar kolom** di dalam SRS. Jadi rincian atribut harus diambil dari dokumen rancangan ERD.
- Ketentuan data VLO-001 (bagian teknis): nama maks 100 karakter; email valid & unik; kata sandi wajib dan **disimpan sebagai hash**; **persetujuan penggunaan data wajib diberikan saat pendaftaran**; data asesmen = pengalaman, riwayat latihan, ketersediaan waktu.
- Use case Veloa Start: Registrasi → *"Jika data valid, menyimpan akun dan menampilkan halaman asesmen"*. Login → *"menampilkan halaman utama Veloa"*. Reset kata sandi tersedia dari halaman login.
- Tidak ada penyebutan peran/role pengguna di SRS (hanya satu kategori pengguna: "Pengguna akhir").

### 3.2 Entitas menurut dokumen ERD (`Paket_Rancangan_Database_Veloa_ER_ERD/Rancangan_Database_Veloa_ER_dan_ERD.docx`)

Nama tabel & kolom **berbahasa Indonesia** (9 tabel):

| Tabel | Kolom (PK/FK ditandai) |
|---|---|
| `pengguna` | `id_pengguna` (PK), `nama`, `email` (unique), `kata_sandi_hash`, `persetujuan_data` |
| `asesmen_pengguna` | `id_asesmen` (PK), `pengguna_id` (FK+UNIQUE), `pengalaman`, `riwayat_latihan`, `ketersediaan_waktu`, `tanggal_asesmen` |
| `target_latihan` | `id_target` (PK), `pengguna_id` (FK+UNIQUE), `olahraga`, `jarak_target_km`, `tanggal_perlombaan`, `target_waktu` |
| `preferensi_pengguna` | `id_preferensi` (PK), `pengguna_id` (FK), `nama_preferensi`, `nilai_preferensi` |
| `rencana_latihan` | `id_rencana` (PK), `target_id` (FK+UNIQUE), `asesmen_id` (FK+UNIQUE), `tanggal_mulai`, `tanggal_selesai` |
| `sesi_latihan` | `id_sesi` (PK), `rencana_id` (FK), `fase`, `minggu_ke`, `tanggal_sesi`, `waktu_sesi`, `tujuan_sesi`, `durasi_menit`, `intensitas`, `tips_latihan`, `instruksi_*`, `status_sesi` (ENUM) |
| `catatan_aktivitas` | `id_aktivitas` (PK), `pengguna_id` (FK), `sesi_id` (FK NULL+UNIQUE), `tanggal_aktivitas`, `jarak_km`, `durasi_detik`, `rpe`, `metode_pencatatan` (ENUM) |
| `tinjauan_mingguan` | `id_tinjauan` (PK), `rencana_id` (FK), `minggu_mulai`, `minggu_selesai`, `umpan_balik`, `tanggal_tinjauan` |
| `penyesuaian_rencana` | `id_penyesuaian` (PK), `rencana_id` (FK), `tanggal_usulan`, `rencana_sebelum` (JSON), `rencana_sesudah` (JSON), `keputusan` (ENUM), `tanggal_keputusan` |

Catatan penting dari dokumen itu sendiri (§8 "Catatan asumsi"):
- DBMS MySQL 8.x **asumsi** perancang, bukan keputusan final.
- Riwayat target/asesmen/rencana **tidak** disimpan (hanya satu data aktif per pengguna).
- `preferensi_pengguna` masih pola key-value karena pilihan final belum dirinci.

### 3.3 Entitas menurut prompt Anda

Prompt menyebut SRS memuat: `users, user_profiles, medical_assessments, race_events, goals, training_plans, activity_logs, weekly_reviews, fitness_test_results, field_tests` (10 entitas, bahasa Inggris), dan menyebut "Dokumen Proyek Terpadu versi lain" memuat 9 tabel bahasa Indonesia.

**Hasil pemeriksaan: atribusi ini terbalik.** Yang berbahasa Indonesia adalah **ERD resmi**; yang berbahasa Inggris adalah **hasil implementasi migration** di Workspace B. SRS sendiri tidak memuat daftar tabel sama sekali. Mohon dikoreksi agar acuan tidak salah.

---

## 4. Struktur database yang benar-benar ada

### 4.1 Docker (sudah berjalan, tidak saya ubah)

```
veloa-mysql       mysql:8.4    Up 5 days (healthy)   0.0.0.0:3306->3306
veloa-phpmyadmin  phpmyadmin:5 Up 5 days             0.0.0.0:8080->80   (HTTP 200)
```

- Database `veloa` berisi **46 tabel** + 48 baris di tabel `migrations`.
- Data yang ada: `users` 4 baris (1 admin, 3 user), `user_profiles` 3, `medical_assessments` 2. **Database ini berisi data, jadi tidak boleh di-`migrate:fresh`/`db:wipe`.**
- User DB: `root/root` dan `veloa` (privilege penuh hanya pada `veloa.*`).

Tabel pada `veloa`:
`users, user_profiles, medical_assessments, sports, race_events, goals, training_plans, training_phases, training_weeks, training_sessions, activity_logs, activity_metrics, activity_derived_metrics, weekly_reviews, training_adjustments, training_rules, session_templates, plans, plan_prices, features, plan_features, coupons, coupon_redemptions, subscriptions, invoices, payments, payment_webhook_logs, referrals, fitness_test_results, field_tests, test_protocols, race_readiness_checks, personal_logs, sport_metric_definitions, event_formats, analytics_events, running_routes, notifications, sessions, password_reset_tokens, cache, cache_locks, jobs, job_batches, failed_jobs, migrations`

### 4.2 Skema tabel akun yang aktual (`veloa.users`)

```sql
id                bigint unsigned AI PK
name              varchar(255) NOT NULL
email             varchar(255) NOT NULL UNIQUE   -- users_email_unique
email_verified_at timestamp NULL
password          varchar(255) NOT NULL
role              varchar(255) NOT NULL DEFAULT 'user'   -- + index, TIDAK ADA di ERD/SRS
remember_token    varchar(100) NULL
created_at, updated_at
```

### 4.3 Migration Workspace A vs Workspace B

Workspace A hanya punya `0001_01_01_000000_create_users_table` (versi **bawaan Laravel**, `id/name/email/email_verified_at/password/remember_token/timestamps`, tanpa `role`), `create_cache_table`, `create_jobs_table`. Tidak ada migration Veloa sama sekali.

---

## 5. Tabel perbandingan: ERD (Indonesia) ↔ implementasi (Inggris)

| # | ERD SRS (9 tabel) | Padanan implementasi | Catatan |
|---|---|---|---|
| 1 | `pengguna` | `users` | +`role`, +`email_verified_at`, +`remember_token`, +`timestamps`; **`persetujuan_data` tidak ada** |
| 2 | `asesmen_pengguna` | `user_profiles` | bentuk data berbeda: ERD pakai `riwayat_latihan` (TEXT) + `ketersediaan_waktu` (VARCHAR); implementasi pakai kolom numerik + `available_days` (JSON) |
| 3 | `target_latihan` | `goals` + `race_events` | 1 tabel ERD dipecah 2 tabel, dan target tidak unik per pengguna |
| 4 | `preferensi_pengguna` | **tidak ada padanan** | belum diimplementasikan |
| 5 | `rencana_latihan` | `training_plans` (+ `training_phases`, `training_weeks`) | dinormalisasi jadi 3 level |
| 6 | `sesi_latihan` | `training_sessions` (+ `session_templates`) | |
| 7 | `catatan_aktivitas` | `activity_logs` (+ `activity_metrics`) | FK ke `training_session_id`, metrik dipisah |
| 8 | `tinjauan_mingguan` | `weekly_reviews` | FK ke `training_week_id`, bukan `rencana_id` |
| 9 | `penyesuaian_rencana` | `training_adjustments` | |
| — | *(tidak ada di ERD)* | `medical_assessments`, `plans`, `plan_prices`, `features`, `plan_features`, `coupons`, `coupon_redemptions`, `subscriptions`, `invoices`, `payments`, `payment_webhook_logs`, `referrals`, `fitness_test_results`, `field_tests`, `test_protocols`, `race_readiness_checks`, `personal_logs`, `sport_metric_definitions`, `event_formats`, `analytics_events`, `running_routes`, `sports`, `training_rules` | fitur langganan/pengukuran/admin yang **tidak tercantum di ERD maupun lingkup sprint** |

### Ringkasan konflik yang harus Anda putuskan

**K-1. Nama tabel/kolom (Indonesia vs Inggris).** ERD menetapkan `pengguna.nama`, `pengguna.kata_sandi_hash`, `pengguna.persetujuan_data`. Aturan prompt §4.3/§4.4 melarang mengganti nama tabel demi konvensi Laravel. Tapi memakai nama Indonesia berarti harus override `$table`, `$primaryKey`, dan kolom kredensial (`password` → `kata_sandi_hash`) melalui `config/auth.php` + custom `EloquentUserProvider`, dan `Auth::attempt(['email'=>..., 'kata_sandi_hash'=>...])` tidak lagi memakai nama kolom `password` (bisa dipetakan lewat `getAuthPasswordName()`).

**K-2. `persetujuan_data`.** Wajib menurut SRS (registrasi harus meminta persetujuan), tapi tidak ada kolomnya di `users`. Kandidat penempatan: (a) kolom baru `persetujuan_data` pada tabel akun — **tidak boleh** tanpa persetujuan Anda; (b) `medical_assessments.consent_at` yang sudah ada — tapi tabel itu bagian asesmen, bukan registrasi.

**K-3. `role`.** Ada di implementasi, **tidak ada di SRS/ERD**. Prompt §4.6 melarang menambah kolom role "kecuali tercantum pada SRS". Registrasi publik tidak boleh menghasilkan admin — perlu aturan eksplisit.

**K-4. Password min length / aturan kuat.** SRS hanya menyebut "kata sandi wajib diisi". `Rules\Password::defaults()` Laravel 13 = minimal 8 karakter. Perlu konfirmasi apakah aturan itu dianggap memenuhi "kekuatan kata sandi" pada prompt §7.

**K-5. Workspace & database tujuan.** Membuat tabel di DB `veloa` dari Workspace A akan bertabrakan dengan 46 tabel milik Workspace B (nama `users`, `sessions`, `migrations` sudah terpakai). Perlu keputusan: bangun di Workspace A dengan database baru (mis. `veloa_web`) atau lanjutkan di Workspace B.

**K-6. Dokumen "Dokumen Proyek Terpadu" tidak ditemukan.** Tidak ada file dengan nama itu di `RPL/`. Kandidat pengganti yang saya pakai: `docs/AI_CONTEXT.md` (Workspace B — sumber token desain & aturan kerja), `Veloa_Perencanaan Sprint dan Review.docx`, `VELOA_Tugas Konsep Proyek.pdf`. Juga **tidak ada screenshot/mockup** Landing/Login/Register; acuan visual yang tersedia adalah `welcome.blade.php` + `design.blade.php` + `auth/login|register.blade.php` di Workspace B.

**K-7. Alur setelah registrasi.** SRS: setelah daftar → halaman asesmen; setelah login → "halaman utama Veloa". Workspace A belum punya `onboarding`/`dashboard`; Workspace B punya `/onboarding/{step}` (middleware `auth`) dan `/dashboard` (middleware `auth, verified, assessment`). Membuat route asesmen baru butuh persetujuan Anda (prompt §7).

**K-8. Sprint.** `Veloa_Perencanaan Sprint dan Review.docx` hanya memuat Veloa Goal, Gap, Journey, Today, Log (4 sprint). **Landing/Login/Register tidak ada di rencana sprint** sehingga harus dilaporkan sebagai dependensi teknis, bukan perubahan dokumen sprint.

**K-9. Laravel Boost.** `AGENTS.md` mewajibkan `composer require laravel/boost --dev` + `php artisan boost:install` sebelum mengubah aplikasi. Workspace A belum memasangnya. Perintah ini butuh jaringan (di luar sandbox).

---

## 6. Kondisi keamanan/aset saat ini

- `.env` Workspace A: `APP_ENV=local`, `APP_DEBUG=true`, `DB_CONNECTION=sqlite`, `APP_KEY` sudah terisi. `.env` sudah masuk `.gitignore` (Workspace B terverifikasi; Workspace A bukan repo git).
- Workspace A `resources/css/app.css` hanya memuat tema default, belum ada token Veloa, belum ada `@plugin '@tailwindcss/forms'`, dan `vite.config.js` hanya memuat font "Instrument Sans" — jadi font Outfit/Inter serta palet warna belum tersedia di Workspace A.
- Workspace A belum punya `node_modules` (perlu `npm install` sebelum `npm run build`).
- Tidak ada kredensial yang saya tampilkan atau salin ke laporan ini.

---

## 7. Rekomendasi (butuh persetujuan)

**Opsi 1 — Lanjutkan di Workspace B (`project/veloa`)**: semua dependensi prompt sudah ada (auth, LoginRequest, onboarding, dashboard, token desain, aset, migration ERD-ish). Pekerjaan menyusut jadi penyesuaian Landing/Login/Register + perbaikan skema yang disetujui. Risiko: repo punya perubahan belum di-commit; DB `veloa` berisi data nyata.

**Opsi 2 — Bangun ulang di Workspace A (`VeloaWeb`)**: sesuai "project baru" yang Anda siapkan, tapi harus lebih dulu (a) install Boost + npm, (b) scaffold autentikasi (Breeze atau manual), (c) menulis migration skema akun sesuai keputusan K-1/K-2, (d) membuat database baru di MySQL Docker + akses phpMyAdmin, karena DB `veloa` sudah dipakai Workspace B.

Rekomendasi saya: **Opsi 2**, dengan database baru `veloa_web` di container `veloa-mysql` (kredensial DB baru dibuat, tidak menyentuh `veloa`), dan skema akun mengikuti **ERD (nama Indonesia)** bila Anda ingin patuh penuh pada §4.3 prompt — konsekuensinya autentikasi perlu pemetaan kolom kustom.

---

## 8. Pertanyaan yang harus dijawab sebelum Tahap 1

1. Workspace mana yang dipakai: **A (VeloaWeb, project baru)** atau **B (project/veloa, sudah jadi)**?
2. Nama tabel/kolom akun: ikut **ERD Indonesia** (`pengguna.nama/kata_sandi_hash/persetujuan_data`) atau **Inggris** (`users.name/password`)? Kalau Inggris, apakah itu boleh dianggap "tabel akun resmi project yang telah disetujui"?
3. `persetujuan_data`: kolom baru di tabel akun, atau menumpang di `medical_assessments.consent_at`?
4. Kolom `role`: dipertahankan (dengan default `user`, tidak bisa di-set dari form publik) atau dihapus agar sesuai ERD?
5. Nama database baru untuk phpMyAdmin (usul: `veloa_web`), atau tetap pakai `veloa` (risiko tabrakan)?
6. Setelah registrasi: redirect ke asesmen (perlu route onboarding baru) atau sementara ke `/`/dashboard sampai onboarding disetujui?
7. Apakah saya boleh meng-install Laravel Boost + `npm install` (butuh jaringan) di Workspace A?

Setelah pertanyaan ini dijawab, Tahap 1 (Landing Page) bisa dikerjakan tanpa membuat migration apa pun terlebih dahulu.
