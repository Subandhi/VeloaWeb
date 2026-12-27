# Audit Tahap A — Sprint 1: Implementasi Database Veloa

**Status: belum ada file atau database yang diubah.** Semua temuan di bawah hasil pemeriksaan langsung.

---

## A. Informasi Environment (terverifikasi)

| Item | Nilai | Cara verifikasi |
|---|---|---|
| Laravel | 13.46.0 | `php artisan --version` |
| PHP | 8.5.4 | `php -v` |
| MySQL | 8.4.13 (Community) | `docker exec veloa-mysql mysql --version` |
| Container | `veloa-mysql` (up 5 hari, healthy), `veloa-phpmyadmin` (up, :8080) | `docker ps` |
| DB dipakai project | `veloa_web` (utf8mb4 / utf8mb4_unicode_ci) | isi `.env` |
| Migration terpasang | 4 (`Ran`) | `database/migrations/` |

`.env` saat ini: `DB_CONNECTION=mysql`, `DB_HOST=127.0.0.1`, `DB_PORT=3306`, `DB_DATABASE=veloa_web`, `DB_USERNAME=veloa`, password tidak ditampilkan.

---

## B. Kondisi database aktual

### `veloa_web` — dipakai project VeloaWeb (Workspace A)
```
cache, cache_locks, failed_jobs, job_batches, jobs,
migrations, password_reset_tokens, sessions, user_profiles, users
```
`users` = **0 baris**, `migrations` = 4 baris. Aman untuk penambahan tabel.

### `veloa` — dipakai project LAIN (Workspace B: `Semester_5/project/veloa`)
```
46 tabel, users = 4 baris, goals = 3 baris, activity_logs = 6 baris
```
**Database ini berisi data nyata aplikasi lain yang sudah berjalan.** Tidak boleh di-`migrate:fresh` / `db:wipe` / ditimpa.

### Pencarian tabel ERD di seluruh server
```
pengguna, asesmen_pengguna, target_latihan, preferensi_pengguna, rencana_latihan,
sesi_latihan, catatan_aktivitas, tinjauan_mingguan, penyesuaian_rencana
→ TIDAK ADA SATU PUN (di veloa maupun veloa_web)
```
Jadi tidak ada tabrakan nama; 9 tabel ERD belum pernah dibuat.

---

## C. Konflik blocking (butuh keputusan Anda)

### K-1. Nama database: prompt minta `veloa`, tapi `veloa` sudah dipakai aplikasi lain

Prompt §4: *"Buat database dengan nama `veloa`"* dan *"Jangan membuat database kedua jika database Veloa sudah tersedia dan memang digunakan project."*

Masalahnya:
- `veloa` **ada**, tetapi dipakai **project lain** (Workspace B) dengan **data nyata** (4 user, 3 goals, 6 activity log) dan **46 tabel**.
- Project yang sedang kita kerjakan (VeloaWeb) memakai **`veloa_web`** — ini keputusan yang Anda tetapkan sendiri di sesi sebelumnya.
- Bila `.env` VeloaWeb diarahkan ke `veloa`: dua aplikasi Laravel berbeda akan berbagi satu database. Tabel `migrations` di `veloa` sudah berisi 48 entri milik Workspace B, termasuk `0001_01_01_000000_create_users_table` dan `2026_01_01_000020_create_user_profiles_table` — nama yang sama dengan migration VeloaWeb. Laravel akan menganggap migration VeloaWeb "sudah jalan", sehingga skemanya tidak akan dibuat sesuai definisi VeloaWeb.

**Pilihan:** (a) tetap `veloa_web` (aman, tidak menyentuh data aplikasi lain) — **rekomendasi saya**; atau (b) buat database baru bernama lain; atau (c) pakai `veloa` dan terima risiko tabrakan dengan Workspace B.

### K-2. Tabel `pengguna` vs tabel `users` yang sudah ada

Prompt §3: *"Jangan membuat tabel pengguna kedua"* — tetapi §5: *"Buat tabel `pengguna`"*.

Fakta: `veloa_web.users` **sudah ada** dan sudah dipakai autentikasi Laravel yang kita bangun (`id`, `name`, `email`, `password`, `role`, `remember_token`, timestamps) beserta 30 tes yang lulus.

Jika `pengguna` dibuat terpisah, akan ada **dua tabel akun** dan `pengguna` tidak terhubung ke auth Laravel (dead table). Jika `users` di-rename ke `pengguna`, autentikasi, `config/auth.php`, model, dan 30 tes akan rusak.

**Pilihan:** (a) reuse `users` sebagai padanan ERD `pengguna`, lalu 8 tabel lain memakai nama ERD dengan FK ke `users.id` — **rekomendasi saya**; (b) buat `pengguna` terpisah (sesuai prompt harfiah, tapi duplikat akun); (c) rename `users` → `pengguna` dan perbaiki auth (pekerjaan tambahan besar, di luar lingkup "hanya database").

### K-3. Spesifikasi tabel di prompt berbeda dari ERD resmi pada 15 titik

Nine tables: **nama tabel & kolom** di prompt cocok dengan ERD, tetapi **tipe data / nullable / unique / default** banyak yang berbeda. Prompt §2: *"Jika terdapat perbedaan, jangan mengubah struktur database berdasarkan asumsi sendiri. Catat perbedaan dan laporkan."*

| # | Tabel | Kolom | Prompt §5 | ERD resmi (Rancangan_Database…) |
|---|---|---|---|---|
| 1 | pengguna | kata sandi | `kata_sandi` VARCHAR(255) | **`kata_sandi_hash`** VARCHAR(255) NOT NULL |
| 2 | pengguna | persetujuan | `persetujuan_data` BOOLEAN DEFAULT FALSE | TINYINT(1) NOT NULL, **tanpa default** |
| 3 | pengguna | — | `tanggal_persetujuan` DATETIME NULL | **tidak ada kolom ini** |
| 4 | asesmen_pengguna | pengalaman | VARCHAR(**50**) | VARCHAR(**30**) |
| 5 | asesmen_pengguna | ketersediaan | VARCHAR(**100**) | VARCHAR(**255**) |
| 6 | target_latihan | jarak | `jarak_target` DECIMAL(**8,2**) | **`jarak_target_km`** DECIMAL(**6,2**) |
| 7 | preferensi_pengguna | nilai | VARCHAR(255) **NULL** | VARCHAR(255) **NOT NULL** |
| 8 | rencana_latihan | asesmen_id | NOT NULL (**tanpa UNIQUE**) | NOT NULL **UNIQUE** |
| 9 | sesi_latihan | fase | VARCHAR(**50**) | VARCHAR(**30**) |
| 10 | sesi_latihan | minggu_ke | SMALLINT | TINYINT UNSIGNED |
| 11 | sesi_latihan | waktu_sesi | Prompt: *"ERD tidak mencantumkan `waktu_sesi`"* | **ERD justru mencantumkan** `waktu_sesi` TIME NULL |
| 12 | sesi_latihan | instruksi | 1 kolom `instruksi_latihan` TEXT NULL | **3 kolom**: `instruksi_pemanasan` NULL, `instruksi_latihan_inti` NOT NULL, `instruksi_pendinginan` NULL |
| 13 | sesi_latihan | status_sesi | VARCHAR(20) DEFAULT 'Terjadwal' | **ENUM**('terencana','selesai','terlewat','diubah') DEFAULT 'terencana' |
| 14 | catatan_aktivitas | jarak / RPE | `jarak` DECIMAL(8,2), `RPE` DECIMAL(3,1) | **`jarak_km`** DECIMAL(7,2), **`rpe`** TINYINT UNSIGNED |
| 15 | penyesuaian_rencana | snapshot & keputusan | `rencana_sebelum`/`sesudah` TEXT, `keputusan` VARCHAR(20) DEFAULT 'Menunggu' | **JSON**, **ENUM**('menunggu','diterima','diubah','ditolak') tanpa default |

Catatan tambahan:
- `RPE` huruf besar pada prompt akan menjadi kasus khusus di MySQL (nama kolom case-sensitive pada Linux) dan tidak konsisten dengan konvensi lain; ERD memakai `rpe`.
- Prompt menyatakan ERD tidak punya `waktu_sesi` — **pernyataan itu tidak sesuai dokumen ERD yang ada di workspace**. Saya tidak boleh mengikuti klaim yang salah tanpa konfirmasi Anda.

---

## D. Migration bawaan Laravel — hasil audit

| File | Isi | Rekomendasi |
|---|---|---|
| `0001_01_01_000000_create_users_table.php` | users + password_reset_tokens + sessions | **Dipertahankan** (dipakai auth). Tidak dihapus/diubah. |
| `0001_01_01_000001_create_cache_table.php` | cache, cache_locks | Dipertahankan (dibutuhkan `CACHE_STORE=database`) |
| `0001_01_01_000002_create_jobs_table.php` | jobs, job_batches, failed_jobs | Dipertahankan (`QUEUE_CONNECTION=database`) |
| `2026_01_01_000020_create_user_profiles_table.php` | user_profiles | **Potensial tumpang tindih** dengan ERD `asesmen_pengguna` (dua-duanya menyimpan pengalaman, riwayat, ketersediaan waktu) |

Tidak ada duplikasi primary key. Tabel `sessions`/`cache`/`jobs` tidak bertabrakan dengan 9 tabel ERD.

---

## E. Kesimpulan audit

Aman secara teknis untuk menambah 9 tabel — **asalkan** K-1, K-2, dan K-3 diputuskan lebih dulu. Tidak ada perintah destruktif yang dijalankan dan tidak ada file yang diubah pada tahap ini.

Rencana migration (urutan FK) bila disetujui:
```
0001 pengguna (atau reuse users)
0002 asesmen_pengguna
0003 target_latihan
0004 preferensi_pengguna
0005 rencana_latihan
0006 sesi_latihan
0007 catatan_aktivitas
0008 tinjauan_mingguan
0009 penyesuaian_rencana
```
