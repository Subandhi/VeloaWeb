# Laporan Sprint 2 — Tahap 1: Implementasi Veloa Gap (VLO-003)

**Status: selesai.** Seluruh kebutuhan fungsional VLO-003 berjalan, 58 tes otomatis lulus (244 assertion), `pint --test` lulus, dan database `veloa_web` tidak berubah sama sekali.

---

## A. Informasi Environment

| Item | Nilai |
|---|---|
| Laravel | 13.46.0 |
| PHP | 8.5.4 |
| MySQL | 8.4.13 (Docker `veloa-mysql`) |
| Database | `veloa_web` (18 tabel, tidak berubah dari Sprint 1) |

---

## B. Hasil Audit Project

- **Model & Tabel**: `User`, `UserProfile`, `TargetLatihan` sudah tersedia. Tabel `asesmen_pengguna` sudah ada dari Sprint 1 (`id_asesmen` PK, `pengguna_id` FK+UNIQUE ke `users.id`, `pengalaman` VARCHAR(30), `riwayat_latihan` TEXT, `ketersediaan_waktu` VARCHAR(255), `tanggal_asesmen` DATETIME, tanpa timestamps).
- **Onboarding**: `OnboardingController` masih berupa kerangka halaman (`return view('onboarding.show')`); belum ada penulisan ke `user_profiles` atau `asesmen_pengguna`. Sesuai instruksi, `asesmen_pengguna` digunakan sebagai sumber kebenaran asesmen pada Veloa Gap tanpa menghapus `user_profiles` dan tanpa dual-write.
- **Baseline Sprint 1**: 48 tes lulus sebelum pengerjaan Veloa Gap.

---

## C. Kebutuhan Fungsional Veloa Gap yang Diimplementasikan

1. **Penampilan profil kemampuan saat ini** — menampilkan `pengalaman`, `riwayat_latihan`, `ketersediaan_waktu`, dan `tanggal_asesmen` dari `asesmen_pengguna`.
2. **Penampilan jarak menuju target** — menampilkan perbandingan profil kemampuan dengan target aktif (`olahraga`, `jarak_target_km`, `tanggal_perlombaan`, `target_waktu`) tanpa menghasilkan angka jarak kemampuan fiktif.
3. **Estimasi kecukupan waktu persiapan latihan** — menghitung sisa hari dan padanan minggu+hari dari tanggal saat ini menuju `tanggal_perlombaan`.
4. **Penilaian kewajaran target dan alternatif target** — menjelaskan keterbatasan penilaian numerik serta menyediakan saran alternatif (mengubah tanggal perlombaan lebih jauh atau memilih jarak lebih pendek) dengan tautan ke Veloa Goal (`?ubah=1`), tanpa mengubah target secara otomatis.
5. **Pembaruan profil kemampuan melalui asesmen ulang** — formulir asesmen ulang yang terisi nilai sebelumnya, validasi server-side, dan pembaruan pada baris `asesmen_pengguna` yang sama.

---

## D. File yang Dibuat atau Diubah

### Dibuat
| File | Keterangan |
|---|---|
| [AsesmenPengguna.php](file:///Users/m.subandhi/Documents/Tugas_Kuliah/Semester_5/RPL/Veloa_web/VeloaWeb/app/Models/AsesmenPengguna.php) | Model Eloquent untuk tabel `asesmen_pengguna` |
| [ReassessmentRequest.php](file:///Users/m.subandhi/Documents/Tugas_Kuliah/Semester_5/RPL/Veloa_web/VeloaWeb/app/Http/Requests/ReassessmentRequest.php) | Validasi server-side asesmen ulang dalam Bahasa Indonesia |
| [VeloaGapController.php](file:///Users/m.subandhi/Documents/Tugas_Kuliah/Semester_5/RPL/Veloa_web/VeloaWeb/app/Http/Controllers/VeloaGapController.php) | Controller `index()` dan `update()` |
| [gap/index.blade.php](file:///Users/m.subandhi/Documents/Tugas_Kuliah/Semester_5/RPL/Veloa_web/VeloaWeb/resources/views/gap/index.blade.php) | Halaman Jarak ke Target, state data belum lengkap, dan formulir asesmen ulang |
| [VeloaGapTest.php](file:///Users/m.subandhi/Documents/Tugas_Kuliah/Semester_5/RPL/Veloa_web/VeloaWeb/tests/Feature/VeloaGapTest.php) | 10 tes fitur Veloa Gap |

### Diubah
| File | Perubahan |
|---|---|
| [User.php](file:///Users/m.subandhi/Documents/Tugas_Kuliah/Semester_5/RPL/Veloa_web/VeloaWeb/app/Models/User.php) | Menambahkan relasi `asesmenPengguna(): HasOne` |
| [routes/web.php](file:///Users/m.subandhi/Documents/Tugas_Kuliah/Semester_5/RPL/Veloa_web/VeloaWeb/routes/web.php) | Menambahkan route `gap.index` dan `gap.reassess` di grup `auth` |
| [app-nav.blade.php](file:///Users/m.subandhi/Documents/Tugas_Kuliah/Semester_5/RPL/Veloa_web/VeloaWeb/resources/views/components/app-nav.blade.php) | Menambahkan menu navigasi `Jarak ke Target` |

---

## E. Model dan Relasi

- `AsesmenPengguna`: `$table = 'asesmen_pengguna'`, `$primaryKey = 'id_asesmen'`, `$timestamps = false`, cast `tanggal_asesmen => datetime`, relasi `pengguna(): BelongsTo(User::class, 'pengguna_id')`.
- `User`: `asesmenPengguna(): HasOne(AsesmenPengguna::class, 'pengguna_id')` dan `targetLatihan(): HasOne(TargetLatihan::class, 'pengguna_id')`.

---

## F. Controller dan Route

| Method | URI | Name | Middleware | Handler |
|---|---|---|---|---|
| GET | `/jarak-ke-target` | `gap.index` | `auth` | `VeloaGapController@index` |
| POST | `/jarak-ke-target/asesmen-ulang` | `gap.reassess` | `auth` | `VeloaGapController@update` |

---

## G. View dan Komponen Tampilan

Menggunakan `x-layouts.app`, `x-app-nav`, `x-alert-status`, `x-input-label`, `x-text-input`, `x-input-error`, dan `x-button` yang sudah ada dari Sprint 1. Halaman `gap/index.blade.php` menangani 3 kondisi:
1. Formulir asesmen ulang (`?asesmen_ulang=1` atau saat validasi gagal).
2. Pemberitahuan data belum lengkap (jika asesmen atau target belum tersedia).
3. Ringkasan lengkap Veloa Gap (profil kemampuan, perbandingan jarak ke target, estimasi waktu persiapan, dan alternatif target).

---

## H. Hasil Asesmen Ulang

- `ReassessmentRequest` memvalidasi `pengalaman` (`required|string|max:30`), `riwayat_latihan` (`required|string|max:5000`), dan `ketersediaan_waktu` (`required|string|max:255`).
- `VeloaGapController::update()` menggunakan `AsesmenPengguna::updateOrCreate(['pengguna_id' => $user->id], [...])` dengan `tanggal_asesmen => now()`, sehingga baris yang sama diperbarui tanpa membuat riwayat baru.
- `pengguna_id` selalu diambil dari `$request->user()->id`.

---

## I. Hasil Pengujian

```
php artisan test
{"tool":"phpunit","result":"passed","tests":58,"passed":58,"assertions":244,"duration_ms":2256}
```

- **10 tes baru (`VeloaGapTest`)**: seluruh skenario akses tamu, data belum lengkap, tampilan profil & target, tidak ada label fiktif, prefill asesmen ulang, penolakan input kosong, pembaruan baris yang sama, pembatalan, dan isolasi antar pengguna lulus.
- **48 tes Sprint 1**: seluruh tes Landing, Login, Register, dan Veloa Goal tetap lulus tanpa regresi.
- **Laravel Pint**: `./vendor/bin/pint --test` → `passed`.

---

## J. Bukti Screenshot

Tersimpan di `docs/screenshots/sprint-2/veloa-gap/`:

1. `01-data-belum-lengkap.png` — Tampilan ketika data asesmen atau target belum tersedia.
2. `02-validasi-asesmen-kosong.png` — Pesan validasi saat jawaban asesmen ulang belum lengkap.
3. `03-halaman-jarak-ke-target.png` — Halaman Jarak ke Target lengkap (profil kemampuan, perbandingan target, estimasi waktu persiapan, penilaian kewajaran & alternatif target).
4. `04-formulir-asesmen-ulang.png` — Formulir asesmen ulang yang sudah terisi nilai sebelumnya.
5. `05-asesmen-diperbarui.png` — Tampilan setelah asesmen berhasil diperbarui.

---

## K. Hasil Review Kesesuaian SRS

| Kebutuhan VLO-003 | Status | Catatan |
|---|---|---|
| 1. Penampilan profil kemampuan saat ini | Sesuai | Mengambil langsung dari `asesmen_pengguna` |
| 2. Penampilan jarak menuju target | Sesuai (deskriptif) | Menampilkan target vs profil; tidak memfabrikasi angka jarak kemampuan |
| 3. Estimasi kecukupan waktu persiapan | Sesuai (transparan) | Menghitung hari & minggu dari `tanggal_perlombaan`; tidak memakai ambang minimum fiktif |
| 4. Penilaian kewajaran & alternatif target | Sesuai | Menyajikan alternatif tanggal/jarak dengan tautan ke Veloa Goal |
| 5. Pembaruan profil melalui asesmen ulang | Sesuai | Validasi server-side, update baris yang sama, batal mempertahankan data lama |

---

## L. Temuan Riset Pendukung

Referensi Soligard et al. (2016), Liverakos et al. (2018), dan Knopp et al. (2024) menegaskan bahwa pemantauan beban dan kesiapan bersifat individual dan bergantung pada pengalaman serta riwayat latihan, sehingga sistem tidak boleh menetapkan satu ambang minimum universal atau label "aman/pasti siap" secara sepihak.

---

## M. Keterbatasan dan Keputusan yang Masih Diperlukan

- **Perhitungan numerik kemampuan**: Karena `riwayat_latihan` bertipe `TEXT` bebas pada ERD, jarak kemampuan numerik belum dapat dihitung otomatis. Jika ke depan diperlukan kalkulasi numerik, perlu keputusan penambahan kolom terstruktur pada `asesmen_pengguna` (tidak dilakukan pada tahap ini karena larangan perubahan DB).
- **Integrasi `user_profiles`**: Tabel `user_profiles` dari tahap awal masih ada dan belum terhubung ke `OnboardingController`.

---

## N. Verifikasi Database Tidak Berubah

- Jumlah tabel `veloa_web`: **18 tabel** (sama persis dengan akhir Sprint 1).
- Tidak ada migration baru; `php artisan migrate:status` tetap 13 migrasi (`Ran`).
- Veloa Goal (`GoalTest`) tetap lulus 100%.
