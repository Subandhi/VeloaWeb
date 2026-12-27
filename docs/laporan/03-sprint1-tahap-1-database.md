# Laporan Sprint 1 — Tahap 1: Implementasi Database Veloa

**Status: selesai.** 9 tabel ERD dibuat, diverifikasi di MySQL dan phpMyAdmin. Tidak ada model, controller, route, atau keperluan fitur yang dibuat.

---

## A. Informasi Environment

| Item | Nilai |
|---|---|
| Laravel | 13.46.0 |
| PHP | 8.5.4 |
| MySQL | 8.4.13 (Community Server, aarch64) via Docker `veloa-mysql` |
| Nama database | **`veloa_web`** (bukan `veloa` — lihat §F-1) |
| Charset / Collation | `utf8mb4` / `utf8mb4_unicode_ci` |
| Storage engine | InnoDB (kesembilan tabel terverifikasi) |

---

## B. Daftar Migration

Dibuat 9 file, dijalankan pada **batch 2** sesuai urutan ketergantungan foreign key:

| # | File | Tabel |
|---|---|---|
| 1 | `2026_01_02_000001_add_persetujuan_data_to_users_table.php` | tambah kolom ke `users` |
| 2 | `2026_01_02_000002_create_asesmen_pengguna_table.php` | `asesmen_pengguna` |
| 3 | `2026_01_02_000003_create_target_latihan_table.php` | `target_latihan` |
| 4 | `2026_01_02_000004_create_preferensi_pengguna_table.php` | `preferensi_pengguna` |
| 5 | `2026_01_02_000005_create_rencana_latihan_table.php` | `rencana_latihan` |
| 6 | `2026_01_02_000006_create_sesi_latihan_table.php` | `sesi_latihan` |
| 7 | `2026_01_02_000007_create_catatan_aktivitas_table.php` | `catatan_aktivitas` |
| 8 | `2026_01_02_000008_create_tinjauan_mingguan_table.php` | `tinjauan_mingguan` |
| 9 | `2026_01_02_000009_create_penyesuaian_rencana_table.php` | `penyesuaian_rencana` |

Migration bawaan (`users`, `cache`, `jobs`, `user_profiles`) **tidak disentuh**.

---

## C. Hasil Implementasi Database

```
veloa_web
├── users                    (akun; padanan ERD "pengguna")
├── asesmen_pengguna
├── target_latihan
├── preferensi_pengguna
├── rencana_latihan
├── sesi_latihan
├── catatan_aktivitas
├── tinjauan_mingguan
└── penyesuaian_rencana
```

Plus tabel infrastruktur Laravel: `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`, `migrations`, `password_reset_tokens`, `sessions`, `user_profiles`.

---

## D. Hasil Pemeriksaan Struktur

### Primary Key
Semua tabel memiliki PK `bigint unsigned` AUTO_INCREMENT dengan nama sesuai ERD:

`id` (users) · `id_asesmen` · `id_target` · `id_preferensi` · `id_rencana` · `id_sesi` · `id_aktivitas` · `id_tinjauan` · `id_penyesuaian`

### Foreign Key — 9 relasi, semuanya terverifikasi dari `information_schema`

| Anak | Kolom | Induk | Aturan |
|---|---|---|---|
| asesmen_pengguna | pengguna_id | users.id | CASCADE |
| target_latihan | pengguna_id | users.id | CASCADE |
| preferensi_pengguna | pengguna_id | users.id | CASCADE |
| rencana_latihan | target_id | target_latihan.id_target | CASCADE |
| rencana_latihan | asesmen_id | asesmen_pengguna.id_asesmen | CASCADE |
| sesi_latihan | rencana_id | rencana_latihan.id_rencana | CASCADE |
| catatan_aktivitas | pengguna_id | users.id | CASCADE |
| catatan_aktivitas | sesi_id | sesi_latihan.id_sesi | **SET NULL** |
| tinjauan_mingguan | rencana_id | rencana_latihan.id_rencana | CASCADE |
| penyesuaian_rencana | rencana_id | rencana_latihan.id_rencana | CASCADE |

Semua pasangan PK/FK kompatibel: `bigint unsigned` di kedua sisi.

### UNIQUE constraint (4 sesuai ERD + email)

| Tabel | Kolom | Nama index |
|---|---|---|
| users | email | `users_email_unique` |
| asesmen_pengguna | pengguna_id | `asesmen_pengguna_pengguna_id_unique` |
| target_latihan | pengguna_id | `target_latihan_pengguna_id_unique` |
| rencana_latihan | target_id | `rencana_latihan_target_id_unique` |
| rencana_latihan | asesmen_id | `rencana_latihan_asesmen_id_unique` |
| catatan_aktivitas | sesi_id | `catatan_aktivitas_sesi_id_unique` |

### Nullable & Default

| Tabel.kolom | Nullable | Default |
|---|---|---|
| `catatan_aktivitas.sesi_id` | **YES** | NULL |
| `sesi_latihan.waktu_sesi` | YES | NULL |
| `sesi_latihan.tips_latihan` | YES | NULL |
| `sesi_latihan.instruksi_pemanasan` | YES | NULL |
| `sesi_latihan.instruksi_pendinginan` | YES | NULL |
| `penyesuaian_rencana.tanggal_keputusan` | YES | NULL |
| `sesi_latihan.status_sesi` | NO | `'terencana'` |
| `users.persetujuan_data` | NO | `0` |
| `users.role` | NO | `'user'` |

Seluruh kolom lain NOT NULL tanpa default, sesuai ERD.

### Relasi & Kardinalitas (terpasang di DB)

```
users 1 ──── 0..1 asesmen_pengguna      (UNIQUE pengguna_id)
users 1 ──── 0..1 target_latihan        (UNIQUE pengguna_id)
users 1 ──── 0..* preferensi_pengguna
users 1 ──── 0..* catatan_aktivitas
asesmen_pengguna 1 ─ 0..1 rencana_latihan   (UNIQUE asesmen_id)
target_latihan   1 ─ 0..1 rencana_latihan   (UNIQUE target_id)
rencana_latihan  1 ─ 1..* sesi_latihan
sesi_latihan  0..1 ─ 0..1 catatan_aktivitas (UNIQUE sesi_id, nullable)
rencana_latihan  1 ─ 0..* tinjauan_mingguan
rencana_latihan  1 ─ 0..* penyesuaian_rencana
```

---

## E. Hasil Pengujian

### 1. Status migration — `php artisan migrate:status`
```
0001_01_01_000000_create_users_table .................. [1] Ran
0001_01_01_000001_create_cache_table .................. [1] Ran
0001_01_01_000002_create_jobs_table ................... [1] Ran
2026_01_01_000020_create_user_profiles_table .......... [1] Ran
2026_01_02_000001_add_persetujuan_data_to_users_table . [2] Ran
2026_01_02_000002_create_asesmen_pengguna_table ........ [2] Ran
2026_01_02_000003_create_target_latihan_table .......... [2] Ran
2026_01_02_000004_create_preferensi_pengguna_table ..... [2] Ran
2026_01_02_000005_create_rencana_latihan_table ......... [2] Ran
2026_01_02_000006_create_sesi_latihan_table ............ [2] Ran
2026_01_02_000007_create_catatan_aktivitas_table ....... [2] Ran
2026_01_02_000008_create_tinjauan_mingguan_table ....... [2] Ran
2026_01_02_000009_create_penyesuaian_rencana_table ..... [2] Ran
```
13 migrasi total, semua `Ran`.

### 2. Koneksi Laravel
`php artisan migrate` berjalan tanpa error terhadap MySQL `veloa_web` → koneksi valid.

### 3. Uji constraint langsung ke MySQL (data nyata, di-rollback)

| # | Uji | Hasil |
|---|---|---|
| 1 | Insert rantai lengkap user → asesmen → target → rencana → sesi → aktivitas → tinjauan → penyesuaian | **OK** (`SEED OK`) |
| 2 | Duplikat `asesmen_pengguna.pengguna_id` | **DITOLAK** — `ERROR 1062 Duplicate entry` |
| 3 | Duplikat `catatan_aktivitas.sesi_id` | **DITOLAK** — `ERROR 1062 Duplicate entry` |
| 4 | Banyak `sesi_id` NULL (aktivitas mandiri) | **DIIZINKAN** — 3 baris NULL tersimpan |
| 5 | `status_sesi` di luar ENUM (`'Terjadwal'`) | **DITOLAK** — `ERROR 1265 Data truncated` |
| 6 | FK `pengguna_id` ke user yang tidak ada | **DITOLAK** — `ERROR 1452 FK constraint fails` |
| 7 | Hapus user → 8 tabel turunan | **Semua jadi 0** (cascade berantai sampai `penyesuaian_rencana`) |
| 8 | Hapus sesi → `catatan_aktivitas.sesi_id` | **Berubah jadi NULL**, baris aktivitas tetap ada |

Bukti T7 (cascade):
```
SEBELUM DELETE   pref=2 asesmen=1 target=1 rencana=1 sesi=1 aktivitas=1 tinjauan=1 penyesuaian=1
SESUDAH DELETE   pref=0 asesmen=0 target=0 rencana=0 sesi=0 aktivitas=0 tinjauan=0 penyesuaian=0
```
Bukti T8 (set null):
```
SEBELUM hapus sesi   sesi_id = 6
SESUDAH hapus sesi   sesi_id = NULL, pengguna_id = 8 (tetap)
```

Semua data uji berada dalam `START TRANSACTION ... ROLLBACK` atau dihapus di akhir. **`users` = 0 baris, semua tabel domain = 0 baris** setelah pengujian.

### 4. Regresi aplikasi
`php artisan test` → **30 tes lulus, 108 assertion**. `pint --test` → lulus. Skema baru tidak merusak Landing/Login/Register.

### 5. phpMyAdmin
Dibuka `http://localhost:8080` → database `veloa_web` menampilkan 18 tabel (9 domain + 9 infrastruktur). Struktur `sesi_latihan` di UI menunjukkan 14 kolom termasuk `waktu_sesi` dan tiga kolom instruksi.

> [!NOTE]
> Halaman **Designer** dan **Relations** phpMyAdmin menampilkan "Error 404" karena keduanya memerlukan penyimpanan konfigurasi relasi internal phpMyAdmin (`pma__relation`), bukan karena masalah database. Relasi FK yang sesungguhnya sudah diverifikasi lewat `information_schema` (tabel di §D) dan lewat screenshot struktur tabel.

---

## F. Ketidaksesuaian

### F-1. Database `veloa` sudah dipakai aplikasi lain → dipakai `veloa_web`
Prompt meminta nama `veloa`. Kenyataannya `veloa` berisi **46 tabel dan data nyata** dari project lain (`Semester_5/project/veloa`). Mengarahkan project ini ke `veloa` akan membuat dua aplikasi berbagi tabel `migrations` dan skema tidak akan terbentuk. **Keputusan Anda: tetap `veloa_web`.**

### F-2. Tabel `pengguna` tidak dibuat; memakai `users`
ERD menamai tabel akun `pengguna`. Project sudah punya `users` yang terikat autentikasi Laravel. **Keputusan Anda: reuse `users`** sebagai padanan `pengguna`; 8 tabel lain memakai nama ERD dan FK ke `users.id`.

Konsekuensi yang perlu dicatat: nama kolom akun tetap `name`/`password` (bukan `nama`/`kata_sandi_hash`), dan 8 tabel domain memakai `pengguna_id` yang mengacu ke `users.id` — nama kolom FK mengikuti ERD, nama tabel induk tidak.

### F-3. Skema mengikuti ERD resmi, bukan §5 prompt — 14 titik berbeda
Sesuai keputusan Anda ("ikuti ERD resmi"). Perbedaan yang **secara sadar tidak diikuti** dari prompt §5:

| Tabel | Prompt §5 | Yang diimplementasikan (ERD) |
|---|---|---|
| asesmen_pengguna | pengalaman VARCHAR(50) | **VARCHAR(30)** |
| asesmen_pengguna | ketersediaan_waktu VARCHAR(100) | **VARCHAR(255)** |
| target_latihan | `jarak_target` DECIMAL(8,2) | **`jarak_target_km` DECIMAL(6,2)** |
| preferensi_pengguna | nilai_preferensi NULL | **NOT NULL** |
| rencana_latihan | asesmen_id tanpa UNIQUE | **UNIQUE** |
| sesi_latihan | fase VARCHAR(50) | **VARCHAR(30)** |
| sesi_latihan | minggu_ke SMALLINT | **TINYINT UNSIGNED** |
| sesi_latihan | tanpa `waktu_sesi` | **`waktu_sesi` TIME NULL** |
| sesi_latihan | 1 kolom instruksi | **3 kolom** (pemanasan NULL / inti NOT NULL / pendinginan NULL) |
| sesi_latihan | status VARCHAR(20) DEFAULT 'Terjadwal' | **ENUM(4 nilai) DEFAULT 'terencana'** |
| catatan_aktivitas | `jarak` DECIMAL(8,2) | **`jarak_km` DECIMAL(7,2)** |
| catatan_aktivitas | `RPE` DECIMAL(3,1) | **`rpe` TINYINT UNSIGNED** |
| penyesuaian_rencana | snapshot TEXT | **JSON** |
| penyesuaian_rencana | keputusan VARCHAR(20) DEFAULT 'Menunggu' | **ENUM(4 nilai) tanpa default** |

### F-4. `persetujuan_data` diberi DEFAULT 0 (menyimpang dari ERD)
ERD: `persetujuan_data` TINYINT(1) **NOT NULL tanpa default**. Registrasi yang sudah berjalan tidak mengirim kolom ini, sehingga tanpa default registrasi akan gagal. Saya menetapkan `DEFAULT 0` agar tidak merusak autentikasi yang sudah lulus 30 tes. **Ini penyimpangan sadar dari ERD dan perlu persetujuan Anda** — alternatifnya mengubah `RegisteredUserController` agar mengisi nilai ini (di luar lingkup "hanya database").

### F-5. `tanggal_persetujuan` tidak dibuat
Prompt §5 mencantumkan `tanggal_persetujuan DATETIME NULL`; ERD resmi tidak punya kolom itu. Tidak dibuat.

### F-6. `user_profiles` tetap ada dan tumpang tindih dengan `asesmen_pengguna`
Tabel dari pekerjaan sebelumnya menyimpan data asesmen serupa (`experience`, `training_history`, `time_availability`). Sesuai instruksi, saya tidak menghapusnya. **Dua tabel kini menyimpan data asesmen** — perlu keputusan nanti mana yang jadi sumber kebenaran.

### F-7. Tidak ada timestamps / soft deletes
Sesuai instruksi §6.7–6.8: kesembilan tabel ERD tidak memiliki `created_at`/`updated_at` dan tidak memakai soft delete. `users` tetap punya timestamps dari migration bawaan.

---

## G. Bukti Implementasi

Screenshot tersimpan di folder `sprint1/`:

| File | Isi |
|---|---|
| `01-database-list.png` | Database `veloa_web` + daftar tabel di phpMyAdmin |
| `02-table-structure-users.png` | Struktur `users` (termasuk `persetujuan_data`) |
| `03-table-structure-asesmen.png` | Struktur `asesmen_pengguna` (UNIQUE pengguna_id, FK) |
| `04-table-structure-sesi.png` | Struktur `sesi_latihan` (14 kolom, ENUM status) |
| `05-table-structure-catatan.png` | Struktur `catatan_aktivitas` (sesi_id nullable + UNIQUE) |
| `06-table-structure-auth.png` | Struktur `penyesuaian_rencana` (JSON + ENUM) |
| `07-relations-view.png` | Halaman Relations (404 karena config internal phpMyAdmin) |
| `08-designer.png` | Halaman Designer |

Daftar tabel yang terbaca dari UI phpMyAdmin (18 baris):
```
asesmen_pengguna, cache, cache_locks, catatan_aktivitas, failed_jobs, jobs,
job_batches, migrations, password_reset_tokens, penyesuaian_rencana,
preferensi_pengguna, rencana_latihan, sesi_latihan, sessions,
target_latihan, tinjauan_mingguan, users, user_profiles
```

Bukti `migrate:status`: 13 migrasi, semua `Ran` (lihat §E-1).

---

## H. Yang TIDAK dikerjakan (sesuai batasan)

Tidak ada model Eloquent, controller, route, form request, seeder, tampilan, atau coding Veloa Goal. Terverifikasi: satu-satunya file yang berubah dalam pekerjaan ini adalah **9 file migration**.

## I. Menunggu keputusan Anda

1. **F-4** — `persetujuan_data DEFAULT 0`: setuju, atau saya ubah controller registrasi agar mengisi nilai sebenarnya?
2. **F-6** — `user_profiles` vs `asesmen_pengguna`: mana yang jadi sumber kebenaran asesmen?
3. Lanjut ke tahap berikutnya (model Eloquent + Verloa Goal) setelah database ini Anda setujui.
