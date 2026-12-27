# Dokumentasi Pengerjaan Veloa (VeloaWeb)

Folder ini menyimpan laporan pengerjaan dan bukti tampilan project **VeloaWeb**
(`RPL/Veloa_web/VeloaWeb`), terpisah dari kode aplikasi.

- Stack: Laravel 13 + Blade + Tailwind CSS 4 + MySQL 8.4
- Database: `veloa_web` (container Docker `veloa-mysql`, phpMyAdmin di <http://localhost:8080>)
- UI: Bahasa Indonesia, font Outfit (judul) & Inter (isi), warna `#0051D5` / `#00288E` / `#B2F746`

---

## Daftar laporan

| # | Dokumen | Isi |
|---|---|---|
| 00 | [Audit Workspace](laporan/00-audit-workspace.md) | Audit awal: dua kandidat workspace, versi framework, perbandingan ERD SRS vs struktur DB, konflik skema |
| 01 | [Landing, Login, Register](laporan/01-landing-login-register.md) | Implementasi 3 halaman + autentikasi + skema akun + 30 tes otomatis + cek responsivitas |
| 02 | [Sprint 1 — Tahap A Audit](laporan/02-sprint1-tahap-a-audit.md) | Audit sebelum implementasi database: konflik nama database, tabel akun, dan 15 perbedaan tipe data |
| 03 | [Sprint 1 — Tahap 1 Database](laporan/03-sprint1-tahap-1-database.md) | Implementasi 9 tabel ERD, verifikasi PK/FK/UNIQUE, 8 pengujian constraint, bukti phpMyAdmin |
| 04 | [Sprint 1 — Veloa Goal (VLO-002)](laporan/04-sprint1-veloa-goal.md) | Coding fitur Target Saya: model, controller, validasi, ringkasan + hitung mundur, 18 tes baru |
| 05 | [Sprint 2 — Veloa Gap (VLO-003)](laporan/05-sprint2-veloa-gap.md) | Coding fitur Jarak ke Target: model AsesmenPengguna, controller, asesmen ulang, 10 tes baru |
| 06 | [Sprint 2 — Veloa Journey (VLO-004)](laporan/06-sprint2-veloa-journey.md) | Coding fitur Perjalanan Latihan: 6 class MVC, kalender, ubah jadwal, 16 tes, review UML SRS |
| 07 | [Audit Final — Veloa Journey (VLO-004)](laporan/07-audit-final-veloa-journey-vlo-004.md) | Audit akhir Sprint 2: temuan implementasi, tabel kesesuaian, hasil pengujian, keputusan Product Owner |
| 08 | [Sprint 3 — Veloa Today (VLO-005)](laporan/08-sprint3-veloa-today-vlo-005.md) | Implementasi Latihan Hari Ini, detail sesi, akses Log minimal, 103 tes, screenshot |
| 09 | [Sprint 3 — Veloa Log (VLO-006)](laporan/09-sprint3-veloa-log-vlo-006.md) | Implementasi Catat Aktivitas manual/Record, riwayat, ubah/hapus, status sesi, 121 tes, screenshot |

---

## Screenshot

### Sprint 1 — Database
`screenshots/sprint-1-database/`

| File | Isi |
|---|---|
| `01-database-list.png` | Database `veloa_web` di phpMyAdmin |
| `02-table-structure-users.png` | Struktur `users` |
| `03-table-structure-asesmen.png` | Struktur `asesmen_pengguna` |
| `04-table-structure-sesi.png` | Struktur `sesi_latihan` |
| `05-table-structure-catatan.png` | Struktur `catatan_aktivitas` |
| `06-table-structure-auth.png` | Struktur `penyesuaian_rencana` |
| `07-relations-view.png` | Halaman Relations phpMyAdmin |
| `08-designer.png` | Halaman Designer phpMyAdmin |

### Veloa Today (Sprint 3)
`screenshots/sprint-3/veloa-today/`

`01-latihan-hari-ini-desktop.png` · `02-detail-sesi-desktop.png` ·
`03-akses-log-belum-tersedia.png` · `04-latihan-hari-ini-mobile.png`

### Veloa Log (Sprint 3)
`screenshots/sprint-3/veloa-log/`

`01-log-kosong-dengan-sesi.png` · `02-validasi-manual.png` ·
`03-manual-tersimpan.png` · `04-record-pratinjau.png` ·
`05-validasi-record-dan-pemulihan.png` · `06-record-tersimpan.png` ·
`07-record-izin-ditolak.png` · `08-status-sesi-terlewat.png` ·
`09-log-mobile.png`

### Veloa Journey (Sprint 2)
`screenshots/sprint-2/veloa-journey/`

`00-rencana-belum-tersedia.png` · `01-halaman-perjalanan-latihan.png` ·
`02-filter-fase-minggu.png` · `03-kalender-latihan.png` ·
`04-detail-sesi-dan-form-ubah.png` · `05-validasi-jadwal-tidak-valid.png` ·
`06-hasil-periksa-dan-konfirmasi.png` · `07-perubahan-dibatalkan.png` ·
`08-kalender-setelah-konfirmasi.png` · `09-gagal-menyimpan-jadwal.png` ·
`10-mobile-kalender.png`

### Veloa Gap (Sprint 2)
`screenshots/sprint-2/veloa-gap/`

`01-data-belum-lengkap.png` · `02-validasi-asesmen-kosong.png` ·
`03-halaman-jarak-ke-target.png` · `04-formulir-asesmen-ulang.png` ·
`05-asesmen-diperbarui.png`

### Veloa Goal (Sprint 1)
`screenshots/veloa-goal/`

`01-empty-form.png` · `02-validation-errors.png` · `03-summary.png` ·
`04-edit-form.png` · `05-after-update.png` · `06-mobile.png` ·
`07-pma-target-rows.png` · `08-pma-target-structure.png`

### Landing & Autentikasi
`screenshots/landing-auth/`

`landing-desktop.png` · `landing-tablet.png` · `landing-mobile.png` ·
`login-desktop.png` · `login-mobile.png` ·
`register-desktop.png` · `register-mobile.png` ·
`header-top.png` · `header-scrolled.png` · `dashboard-desktop.png`

---

## Cara menjalankan

```bash
cd RPL/Veloa_web/VeloaWeb
php artisan serve          # http://127.0.0.1:8000
npm run dev                # opsional; aset sudah di-build ke public/build
```

Database lewat Docker (OrbStack):

```bash
export DOCKER_HOST=unix:///Users/m.subandhi/.orbstack/run/docker.sock
docker start veloa-mysql veloa-phpmyadmin
```

phpMyAdmin: <http://localhost:8080> → server `mysql`, database `veloa_web`,
user `veloa` / password `veloa` (lihat `compose.yaml` di project
`Semester_5/project/veloa`). Kredensial asli hanya di `.env` yang tidak di-commit.

---

## Ringkasan status

| Pekerjaan | Status |
|---|---|
| Landing Page publik | Selesai |
| Login + rate limiting + session regenerate | Selesai |
| Register + role aman + hash bcrypt | Selesai |
| Skema akun (`users`, `user_profiles`) | Selesai |
| 9 tabel ERD Sprint 1 | Selesai, terverifikasi |
| Veloa Goal (VLO-002) — Target Saya | Selesai, 18 tes |
| Veloa Gap (VLO-003) — Jarak ke Target | Selesai, 10 tes |
| Veloa Journey (VLO-004) — Perjalanan Latihan | Selesai, 16 tes |
| Veloa Today (VLO-005) — Latihan Hari Ini | Selesai, 11 tes |
| Veloa Log (VLO-006) — Catat Aktivitas | Selesai, 18 tes baru; total 121 tes |
| Model Eloquent fitur berjalan | `TargetLatihan`, `AsesmenPengguna`, `RencanaLatihan`, `SesiLatihan`, `CatatanAktivitas` |
| Alur asesmen (Veloa Start) | **Belum** — baru kerangka halaman |
| Reset kata sandi | **Belum** — route belum dibuat |
