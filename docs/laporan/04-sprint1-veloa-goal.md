# Laporan Sprint 1 — Coding Fitur Veloa Goal (VLO-002)

**Status: seluruh kebutuhan fungsional VLO-002 berjalan.** 48 tes otomatis lulus (30 lama + 18 baru), 8 langkah alur browser nyata lulus, data terverifikasi di MySQL.

---

## A. File yang dibuat atau diubah

### Dibuat
| File | Isi |
|---|---|
| [TargetLatihan.php](file:///Users/m.subandhi/Documents/Tugas_Kuliah/Semester_5/RPL/Veloa_web/VeloaWeb/app/Models/TargetLatihan.php) | Model tabel `target_latihan`, relasi ke `User`, hitung mundur, format waktu |
| [GoalRequest.php](file:///Users/m.subandhi/Documents/Tugas_Kuliah/Semester_5/RPL/Veloa_web/VeloaWeb/app/Http/Requests/GoalRequest.php) | Validasi 4 kolom + daftar olahraga + pesan Bahasa Indonesia |
| [GoalController.php](file:///Users/m.subandhi/Documents/Tugas_Kuliah/Semester_5/RPL/Veloa_web/VeloaWeb/app/Http/Controllers/GoalController.php) | `index()` dan `store()` (simpan/perbarui) |
| [goal/index.blade.php](file:///Users/m.subandhi/Documents/Tugas_Kuliah/Semester_5/RPL/Veloa_web/VeloaWeb/resources/views/goal/index.blade.php) | Halaman Target Saya: formulir, ringkasan, hitung mundur, mode ubah |
| [components/app-nav.blade.php](file:///Users/m.subandhi/Documents/Tugas_Kuliah/Semester_5/RPL/Veloa_web/VeloaWeb/resources/views/components/app-nav.blade.php) | Navigasi aplikasi (Beranda, Target Saya) dengan state aktif |
| [components/alert-status.blade.php](file:///Users/m.subandhi/Documents/Tugas_Kuliah/Semester_5/RPL/Veloa_web/VeloaWeb/resources/views/components/alert-status.blade.php) | Kotak pesan keberhasilan |
| [GoalTest.php](file:///Users/m.subandhi/Documents/Tugas_Kuliah/Semester_5/RPL/Veloa_web/VeloaWeb/tests/Feature/GoalTest.php) | 18 tes fitur |

### Diubah
| File | Perubahan |
|---|---|
| [User.php](file:///Users/m.subandhi/Documents/Tugas_Kuliah/Semester_5/RPL/Veloa_web/VeloaWeb/app/Models/User.php) | Tambah relasi `targetLatihan()` (hasOne) |
| [routes/web.php](file:///Users/m.subandhi/Documents/Tugas_Kuliah/Semester_5/RPL/Veloa_web/VeloaWeb/routes/web.php) | Tambah 2 route di grup `auth` |
| [dashboard.blade.php](file:///Users/m.subandhi/Documents/Tugas_Kuliah/Semester_5/RPL/Veloa_web/VeloaWeb/resources/views/dashboard.blade.php) | Pakai `x-app-nav`, tampilkan kartu target aktif + tautan Target Saya |

**Tidak ada** migration, tabel, atau kolom baru. Database tidak diubah sama sekali.

---

## B. Route

| Method | URI | Name | Middleware | Keterangan |
|---|---|---|---|---|
| GET | `/target-saya` | `goal.index` | `auth` | Ringkasan target, atau formulir bila belum ada |
| GET | `/target-saya?ubah=1` | `goal.index` | `auth` | Formulir perubahan dengan nilai tersimpan |
| POST | `/target-saya` | `goal.store` | `auth` | Simpan target baru / perbarui target yang sama |

Guest → redirect `/login`. Terverifikasi.

---

## C. Controller dan method

**`GoalController`**

- `index(Request $request): View` — mengambil `$request->user()->targetLatihan`, menentukan `modeUbah` dari `?ubah=1`, mengirim daftar olahraga ke view.
- `store(GoalRequest $request): RedirectResponse` — `TargetLatihan::updateOrCreate(['pengguna_id' => $request->user()->id], [...4 kolom])`, memilih pesan flash berdasarkan `wasRecentlyCreated`, redirect ke `goal.index`.

`pengguna_id` **selalu** dari `$request->user()->id`, tidak pernah dari input. Terbukti oleh tes `test_pengguna_id_cannot_be_forced_from_the_form`.

---

## D. Model dan relasi

```php
// TargetLatihan
protected $table = 'target_latihan';
protected $primaryKey = 'id_target';
public $timestamps = false;          // ERD tidak punya created_at/updated_at

fillable: pengguna_id, olahraga, jarak_target_km, tanggal_perlombaan, target_waktu
casts:    jarak_target_km => decimal:2, tanggal_perlombaan => date

pengguna(): BelongsTo(User::class, 'pengguna_id')
```

```php
// User
targetLatihan(): HasOne(TargetLatihan::class, 'pengguna_id')   // UNIQUE → hasOne
```

Metode bantu: `hariMenujuPerlombaan()`, `sudahLewat()`, `targetWaktuTerformat()`.

---

## E. Fungsi Veloa Goal yang berjalan

| # | Kebutuhan SRS VLO-002 | Implementasi |
|---|---|---|
| 1 | Pemilihan olahraga | `<select>` 3 opsi, divalidasi `Rule::in()` |
| 2 | Penentuan jarak target lari | Input number, `numeric`, `gt:0`, `decimal:0,2`, maks 9999.99 |
| 3 | Penentuan tanggal perlombaan | `<input type="date">`, `date_format:Y-m-d` |
| 4 | Penentuan target waktu | `<input type="time">`, `date_format:H:i`, disimpan `H:i:00` |
| 5 | Penyimpanan target latihan | `updateOrCreate` → 1 baris per pengguna |
| 6 | Pengubahan target latihan | Route yang sama; baris yang sama diperbarui (id_target tetap) |
| 7 | Ringkasan + hitung mundur | Dihitung dari `tanggal_perlombaan` di DB, bukan nilai statis |

Alur alternatif juga berjalan:
- Data tidak lengkap/invalid → pesan per kolom + ringkasan "Data target belum dapat disimpan", isian lama dipertahankan, data lama **tidak** tertimpa.
- Batalkan perubahan → tautan "Batalkan perubahan"/"Batal" kembali ke ringkasan tanpa menyimpan.

---

## F. Hasil pengujian

### Tes otomatis — `php artisan test`
```
{"result":"passed","tests":48,"passed":48,"assertions":193}
```
30 tes lama (Landing/Login/Register) tetap lulus — tidak ada regresi.

18 tes Goal:

| Tes | Yang dibuktikan |
|---|---|
| `test_guest_cannot_access_goal_pages` | GET & POST tanpa login → `/login`, DB kosong |
| `test_user_without_target_sees_the_form` | Empty state menampilkan formulir |
| `test_user_can_store_a_new_target` | Simpan berhasil + pesan + 1 baris |
| `test_summary_shows_stored_values_and_countdown` | Ringkasan & "30 hari lagi" dari DB |
| `test_countdown_is_derived_from_race_date` | +7 dan −3 hari dihitung benar |
| `test_edit_form_opens_with_previous_values` | Form terisi `1.50`, `2027-03-15`, `00:35`, opsi terpilih |
| `test_updating_target_updates_the_same_row` | `id_target` tetap, count tetap 1 |
| `test_unique_constraint_prevents_second_target_per_user` | 2× simpan → tetap 1 baris |
| `test_required_fields_are_validated` | 4 kolom wajib ditolak |
| `test_sport_must_be_one_of_the_available_options` | `panahan` ditolak |
| `test_distance_must_be_positive_and_numeric` | `0`, `-5`, `abc`, kosong ditolak |
| `test_distance_allows_at_most_two_decimals` | `10.555` ditolak |
| `test_invalid_date_and_time_formats_are_rejected` | `2027-13-45`, `jam-sebelas` ditolak |
| `test_invalid_change_does_not_replace_previous_target` | Data lama utuh setelah perubahan gagal |
| `test_cancelling_edit_keeps_previous_target` | Batal ubah → nilai tetap |
| `test_pengguna_id_cannot_be_forced_from_the_form` | Kirim `pengguna_id` orang lain → diabaikan |
| `test_user_only_sees_their_own_target` | Target orang lain tidak terlihat |
| `test_changing_only_one_field_keeps_other_values` | Ubah waktu saja → jarak tetap |

### Uji browser nyata (Chromium, akun baru)
```
1. registered -> /onboarding
2. empty state heading: Tentukan target latihan
3. validation errors: 4  ["Olahraga wajib dipilih.", "Jarak target wajib diisi.",
                           "Tanggal perlombaan wajib diisi.", "Target waktu wajib diisi."]
4. after save url: /target-saya
   status: Target latihan berhasil disimpan.
   countdown: 45 hari lagi
   summary: Olahraga Lari | Jarak target 21,10 km | Senin, 25 Januari 2027 | 01:45:00
5. edit values: { olahraga: lari, jarak: 21.10, tanggal: 2027-01-25, waktu: 01:45 }
6. after cancel still 21,10: true
7. update status: Target latihan berhasil diperbarui.
   summary has 42,20: true | has 03:30:00: true
8. mobile overflow: 0px
console errors: none
```

### Audit tampilan
- Kontras WCAG AA: **0 pelanggaran** di halaman Target Saya.
- Horizontal overflow: **0px** di 390px dan 1280px.
- Target sentuh < 40px hanya tautan teks inline (Beranda/Target Saya 36px, "Batalkan perubahan" 20px) — bukan tombol utama; tombol utama ≥ 44px.

### Kualitas kode
`vendor/bin/pint --test` → lulus.

---

## G. Bukti data di MySQL

Query langsung ke `veloa_web.target_latihan` setelah alur E2E:
```
id_target  email                             olahraga  jarak_target_km  tanggal_perlombaan  target_waktu
6          goal.1797001393850@contoh.test    lari      42.20            2027-01-25          03:30:00

total_target = 1
(pengguna_id dengan >1 target: kosong)
```
Menunjukkan: nilai `21.10` → diperbarui menjadi `42.20` pada **baris yang sama** (`id_target` 6), waktu `01:45` → `03:30:00`, dan UNIQUE per pengguna tetap berlaku.

Data uji sudah dibersihkan: `users` = 0, `target_latihan` = 0.

Screenshot phpMyAdmin: `docs/screenshots/veloa-goal/07-pma-target-rows.png` (isi baris) dan `08-pma-target-structure.png` (struktur tabel).

---

## H. Screenshot halaman

Folder `docs/screenshots/veloa-goal/`:

| File | Isi |
|---|---|
| `01-empty-form.png` | Formulir saat belum punya target |
| `02-validation-errors.png` | 4 pesan validasi tampil |
| `03-summary.png` | Ringkasan + "45 hari lagi" setelah simpan |
| `04-edit-form.png` | Form ubah terisi nilai tersimpan |
| `05-after-update.png` | Ringkasan setelah diperbarui ke 42,20 km / 03:30 |
| `06-mobile.png` | Tampilan 390px |
| `07-pma-target-rows.png` | Baris `target_latihan` di phpMyAdmin |
| `08-pma-target-structure.png` | Struktur `target_latihan` |

---

## I. Kendala dan ketidaksesuaian

### I-1. Nama kolom jarak berbeda antara prompt dan database aktual
Prompt §5 menyebut `jarak_target DECIMAL(8,2)`. Database yang sudah disetujui (mengikuti ERD resmi) memakai **`jarak_target_km` DECIMAL(6,2)**. Saya memakai yang ada di database sesuai instruksi Anda ("sesuaikan database yang sudah dibuat sebelumnya, jangan ada penambahan atau kekurangan") — tidak ada perubahan skema.

### I-2. Daftar olahraga tidak dirinci SRS → keputusan teknis
SRS hanya mewajibkan "memvalidasi pemilihan olahraga" tanpa daftar pilihan. Saya memakai **lari, bersepeda, renang** dari Dokumen Konsep Proyek Veloa ("atlet endurance amatir (lari, bersepeda, dan renang)"). Konstanta terpusat di `GoalRequest::OLAHRAGA` agar mudah diubah bila Anda punya daftar resmi. **Ini keputusan teknis, bukan ketetapan SRS.**

### I-3. `target_waktu` disimpan sebagai `H:i:00`
`<input type="time">` mengirim `HH:MM`, kolomnya TIME. Saya menambahkan detik `:00` lewat `GoalRequest::targetWaktu()` agar nilai konsisten di MySQL maupun SQLite. Tanpa ini, SQLite menyimpan `00:50` sementara MySQL `00:50:00` — tes jadi tidak deterministik.

### I-4. Mode ubah memakai query `?ubah=1`, bukan route terpisah
SRS/Activity Diagram tidak menetapkan route ubah terpisah, hanya "menampilkan formulir perubahan target". Saya memakai satu route GET dengan query param agar tidak ada route duplikat; POST tetap satu route yang memperbarui baris yang sama. **Keputusan teknis.**

### I-5. Tidak ada tombol Hapus target
SRS VLO-002 tidak mencantumkan penghapusan target, hanya penentuan dan pengubahan. Tidak dibuat.

### I-6. Belum ada validasi "tanggal perlombaan tidak boleh di masa lalu"
Prompt §7 melarang menambah aturan bisnis yang tidak ada di dokumen. SRS tidak menetapkannya, jadi tidak saya tambahkan. Hitung mundur menangani tanggal lewat dengan menampilkan "—" dan pesan bahwa lomba sudah lewat.

### I-7. UML khusus VLO-002 tidak tersedia
SRS hanya memuat Use Case Description dan Activity Diagram VLO-002, tanpa Class/Sequence Diagram khusus VLO-002. Sesuai prompt §11.7, saya memakai pola MVC Laravel standar dan tidak mengarang class tambahan. Nama `TargetLatihan` mengikuti SRS §"TargetLatihan (class Model) – app/Models/TargetLatihan.php".

### I-8. Navigasi aplikasi baru
Sebelumnya dashboard tidak punya navigasi (hanya logo + Keluar). Saya menambahkan komponen `x-app-nav` dengan menu **Beranda** dan **Target Saya** sesuai SRS (menu fitur bernama "Target Saya"). Menu Veloa Gap/Journey/Today/Log **tidak** ditambahkan karena belum diimplementasikan.

---

## J. Batas yang dipatuhi

Tidak dikerjakan: Veloa Gap, Journey, Today, Log, Review, Adapt, Progress; tidak ada migration/tabel/kolom baru; tidak ada model `Sport`/`RaceEvent`; tidak ada `jenis_target`/`nama_acara`; tidak ada tabel riwayat target.

Menunggu instruksi Anda sebelum melanjutkan ke VLO-003.
