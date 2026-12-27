# Laporan Sprint 2 — Implementasi Veloa Journey (VLO-004)

**Status: selesai.** Seluruh kebutuhan fungsional Veloa Journey (VLO-004) berjalan sesuai SRS dan enam class pada Logic Class (`FormJourney`, `JourneyController`, `AsesmenPengguna`, `TargetLatihan`, `RencanaLatihan`, `SesiLatihan`), **74 tes otomatis lulus (321 assertion)**, Laravel Pint lulus, skrip E2E Playwright melalui 11 skenario berjalan tanpa error console, dan struktur database `veloa_web` tetap identik dengan akhir Sprint 1.

> **Catatan audit final (25 Desember 2026):** Status dan angka pengujian di atas adalah snapshot laporan awal. Status "selesai" berlaku terbatas pada alur pengambilan, penampilan, filter, ringkasan, kalender, dan pengubahan jadwal. Pembentukan rencana latihan berdasarkan fase dan minggu belum dapat diimplementasikan karena aturan bisnisnya belum disetujui Product Owner. Hasil verifikasi akhir, kesenjangan aturan, dan status **sebagian selesai** dicatat pada [07-audit-final-veloa-journey-vlo-004.md](07-audit-final-veloa-journey-vlo-004.md).

---

## A. Informasi Environment

| Item | Nilai |
|---|---|
| PHP | 8.5.4 (CLI, Homebrew) |
| Laravel Framework | 13.46.0 |
| MySQL | 8.4.13 (Community Server, Docker container `veloa-mysql`) |
| Nama database | `veloa_web` (`utf8mb4` / `utf8mb4_unicode_ci`, InnoDB) |
| Frontend stack | Blade + Tailwind CSS v4 + Vite (`public/build/assets/app-BjmU7J3d.css`) |

---

## B. Hasil Audit Project

Audit sebelum implementasi VLO-004 pada project `VeloaWeb`:

1. **Model tersedia**: `User`, `UserProfile`, `TargetLatihan` (Sprint 1), dan `AsesmenPengguna` (Sprint 2 — Veloa Gap). Belum ada model `RencanaLatihan` dan `SesiLatihan`.
2. **Tabel aktual**: `rencana_latihan` (5 kolom: `id_rencana`, `target_id` UNIQUE FK, `asesmen_id` UNIQUE FK, `tanggal_mulai`, `tanggal_selesai`) dan `sesi_latihan` (14 kolom termasuk `waktu_sesi` NULL, 3 kolom instruksi, `tips_latihan` NULL, dan `status_sesi` ENUM `['terencana','selesai','terlewat','diubah']` default `'terencana'`). Keduanya tanpa `created_at`/`updated_at`.
3. **Controller & View**: sudah tersedia `AuthenticatedSessionController`, `RegisteredUserController`, `DashboardController`, `OnboardingController`, `GoalController`, `VeloaGapController`. Layout memakai `x-layouts.app`, `x-app-nav`, `x-alert-status`, `x-button`, `x-input-label`, `x-text-input`, `x-input-error`.
4. **Baseline test sebelum pengerjaan VLO-004**: 58 tes lulus (244 assertion) dari Landing/Auth, Veloa Goal, dan Veloa Gap.
5. **Temuan perbedaan internal SRS vs DB aktual**:
   - Logic Class `RencanaLatihan` mencantumkan atribut `status_rencana`, sedangkan tabel `rencana_latihan` pada ERD/MySQL tidak memiliki kolom tersebut.
   - Logic Class memakai nama atribut `id_pengguna`, `id_target`, `id_asesmen`, `id_rencana`, `jarak_target`, dan `instruksi_latihan`, sedangkan skema MySQL aktual memakai `pengguna_id`, `target_id`, `asesmen_id`, `rencana_id`, `jarak_target_km`, serta 3 kolom instruksi (`instruksi_pemanasan`, `instruksi_latihan_inti`, `instruksi_pendinginan`).

---

## C. Implementasi Veloa Journey (VLO-004)

Ruang lingkup yang diimplementasikan (seluruhnya menggunakan data aktual di database, tanpa generator rencana fiktif):

1. **Menampilkan rencana latihan**: mengambil identitas pengguna dari `Auth::id()`, memeriksa `AsesmenPengguna`, `TargetLatihan`, `RencanaLatihan`, lalu menampilkan daftar `SesiLatihan` serta garis waktu fase latihan. Jika salah satu belum tersedia, sistem menampilkan pemberitahuan agar pengguna melengkapi target atau data rencana.
2. **Memilih fase dan minggu latihan**: filter `fase` dan `minggu_ke` melalui `filterFaseMinggu()` dan `SesiLatihan::getByFaseMinggu()`.
3. **Menampilkan ringkasan beban latihan mingguan**: `SesiLatihan::getDataRingkasanMingguan($id_rencana, $minggu_ke)` menghitung jumlah sesi, total durasi (menit), dan sebaran intensitas dari data aktual `sesi_latihan` tanpa rumus skor eksternal.
4. **Menampilkan kalender latihan dan status sesi**: tampilan `Kalender Latihan` dikelompokkan per tanggal, menampilkan jam sesi (atau `"Waktu belum ditentukan"` bila `NULL`), durasi, intensitas, serta badge status sesuai ENUM database (`terencana`, `selesai`, `terlewat`, `diubah`).
5. **Menampilkan detail sesi dan mengubah jadwal**:
   - Klik `Ubah Jadwal` → `editSchedule($id_sesi)` menampilkan detail lengkap sesi (pemanasan, inti, pendinginan, tips) beserta form tanggal dan waktu baru.
   - Klik `Periksa Jadwal` → `checkSchedule()` memanggil self-call `validateSchedule($tanggal_baru, $waktu_baru)` tanpa menyimpan ke database, lalu menampilkan panel konfirmasi bila valid atau pesan kesalahan bila tidak valid.
   - Klik `Konfirmasi Perubahan` → `confirmSchedule()` memanggil `SesiLatihan::updateJadwal()` dalam transaksi DB (`DB::transaction`) pada baris sesi yang sama, mengubah `status_sesi` menjadi `'diubah'`, lalu mengambil kembali kalender terbaru via `SesiLatihan::getByRencana()`.
   - Klik `Batalkan Perubahan` / `Batal` → `batalkanPerubahan()` pada `FormJourney` menutup panel ubah jadwal tanpa request simpan ke server dan mempertahankan jadwal sebelumnya.

### File yang Dibuat atau Diubah

| Jenis | File | Keterangan |
|---|---|---|
| Dibuat | [RencanaLatihan.php](file:///Users/m.subandhi/Documents/Tugas_Kuliah/Semester_5/RPL/Veloa_web/VeloaWeb/app/Models/RencanaLatihan.php) | Model `rencana_latihan` + relasi + `getByTargetAndAsesmen()` |
| Dibuat | [SesiLatihan.php](file:///Users/m.subandhi/Documents/Tugas_Kuliah/Semester_5/RPL/Veloa_web/VeloaWeb/app/Models/SesiLatihan.php) | Model `sesi_latihan` + 5 method Logic Class + transaksi `updateJadwal()` |
| Dibuat | [JourneyController.php](file:///Users/m.subandhi/Documents/Tugas_Kuliah/Semester_5/RPL/Veloa_web/VeloaWeb/app/Http/Controllers/JourneyController.php) | Controller 7 method Logic Class + pengecekan kepemilikan |
| Dibuat | [journey/index.blade.php](file:///Users/m.subandhi/Documents/Tugas_Kuliah/Semester_5/RPL/Veloa_web/VeloaWeb/resources/views/journey/index.blade.php) | View `FormJourney` (rencana, filter, ringkasan, kalender, form ubah & konfirmasi) |
| Dibuat | [VeloaJourneyTest.php](file:///Users/m.subandhi/Documents/Tugas_Kuliah/Semester_5/RPL/Veloa_web/VeloaWeb/tests/Feature/VeloaJourneyTest.php) | 16 tes fitur VLO-004 |
| Diubah | [AsesmenPengguna.php](file:///Users/m.subandhi/Documents/Tugas_Kuliah/Semester_5/RPL/Veloa_web/VeloaWeb/app/Models/AsesmenPengguna.php) | Tambah relasi `rencanaLatihan()`, accessor `id_pengguna`, dan `getByPengguna()` |
| Diubah | [TargetLatihan.php](file:///Users/m.subandhi/Documents/Tugas_Kuliah/Semester_5/RPL/Veloa_web/VeloaWeb/app/Models/TargetLatihan.php) | Tambah relasi `rencanaLatihan()`, accessor `id_pengguna` & `jarak_target`, dan `getByPengguna()` |
| Diubah | [routes/web.php](file:///Users/m.subandhi/Documents/Tugas_Kuliah/Semester_5/RPL/Veloa_web/VeloaWeb/routes/web.php) | Tambah 6 route Veloa Journey di dalam middleware `auth` |
| Diubah | [app-nav.blade.php](file:///Users/m.subandhi/Documents/Tugas_Kuliah/Semester_5/RPL/Veloa_web/VeloaWeb/resources/views/components/app-nav.blade.php) | Tambah item menu `Perjalanan Latihan` (`journey.*`) |

---

## D. Enam Class yang Digunakan (Sesuai Logic Class VLO-004)

| # | Nama Class SRS | File Aktual | Peran |
|---|---|---|---|
| 1 | `FormJourney` | [resources/views/journey/index.blade.php](file:///Users/m.subandhi/Documents/Tugas_Kuliah/Semester_5/RPL/Veloa_web/VeloaWeb/resources/views/journey/index.blade.php) | View tunggal: menampilkan rencana, filter, ringkasan, kalender, detail sesi, form & konfirmasi |
| 2 | `JourneyController` | [app/Http/Controllers/JourneyController.php](file:///Users/m.subandhi/Documents/Tugas_Kuliah/Semester_5/RPL/Veloa_web/VeloaWeb/app/Http/Controllers/JourneyController.php) | Mengorkestrasi pemanggilan 4 Model dan mengembalikan `$dataJourney` ke `FormJourney` |
| 3 | `AsesmenPengguna` | [app/Models/AsesmenPengguna.php](file:///Users/m.subandhi/Documents/Tugas_Kuliah/Semester_5/RPL/Veloa_web/VeloaWeb/app/Models/AsesmenPengguna.php) | Mengakses data asesmen pengguna (`asesmen_pengguna`) |
| 4 | `TargetLatihan` | [app/Models/TargetLatihan.php](file:///Users/m.subandhi/Documents/Tugas_Kuliah/Semester_5/RPL/Veloa_web/VeloaWeb/app/Models/TargetLatihan.php) | Mengakses data target latihan pengguna (`target_latihan`, reuse dari Sprint 1) |
| 5 | `RencanaLatihan` | [app/Models/RencanaLatihan.php](file:///Users/m.subandhi/Documents/Tugas_Kuliah/Semester_5/RPL/Veloa_web/VeloaWeb/app/Models/RencanaLatihan.php) | Mengakses rencana latihan berdasarkan target dan asesmen (`rencana_latihan`) |
| 6 | `SesiLatihan` | [app/Models/SesiLatihan.php](file:///Users/m.subandhi/Documents/Tugas_Kuliah/Semester_5/RPL/Veloa_web/VeloaWeb/app/Models/SesiLatihan.php) | Mengakses sesi latihan, ringkasan mingguan, dan memperbarui jadwal (`sesi_latihan`) |

**Relasi Dependency**: `FormJourney` → `JourneyController` → (`AsesmenPengguna`, `TargetLatihan`, `RencanaLatihan`, `SesiLatihan`). Model tidak memanggil Model lain secara langsung.
**Relasi Association Eloquent**: `AsesmenPengguna` (1) — `RencanaLatihan` (0..1), `TargetLatihan` (1) — `RencanaLatihan` (0..1), `RencanaLatihan` (1) — `SesiLatihan` (1..*).

---

## E. Daftar Method dan Dokumentasi Struktur Coding MVC

> **Catatan format dosen:** Blok kode di bawah ditulis dalam fenced code block Markdown (monospace). Saat dipindahkan ke dokumen Word (`.docx`), atur font blok kode menjadi **Consolas** atau **Courier New** ukuran **7–8 pt** dengan **spasi tunggal** sesuai ketentuan dokumentasi.

### 1. Model `AsesmenPengguna` (`app/Models/AsesmenPengguna.php`)

Model ini memetakan tabel `asesmen_pengguna` (PK `id_asesmen`, `$timestamps = false`) serta menyediakan accessor `id_pengguna` dan method `getByPengguna($id_pengguna)`.

```php
    public function rencanaLatihan(): HasOne
    {
        return $this->hasOne(RencanaLatihan::class, 'asesmen_id', 'id_asesmen');
    }

    protected function idPengguna(): Attribute
    {
        return Attribute::get(fn (): ?int => $this->pengguna_id);
    }

    public static function getByPengguna(int $id_pengguna): ?self
    {
        return static::where('pengguna_id', $id_pengguna)->first();
    }
```

### 2. Model `TargetLatihan` (`app/Models/TargetLatihan.php`, digunakan kembali dari Sprint 1)

Model Sprint 1 diperluas dengan relasi `rencanaLatihan()`, accessor `id_pengguna` dan `jarak_target` (yang membaca kolom DB `jarak_target_km`), serta `getByPengguna($id_pengguna)`.

```php
    public function rencanaLatihan(): HasOne
    {
        return $this->hasOne(RencanaLatihan::class, 'target_id', 'id_target');
    }

    protected function idPengguna(): Attribute
    {
        return Attribute::get(fn (): ?int => $this->pengguna_id);
    }

    protected function jarakTarget(): Attribute
    {
        return Attribute::get(fn (): ?string => $this->jarak_target_km !== null ? (string) $this->jarak_target_km : null);
    }

    public static function getByPengguna(int $id_pengguna): ?self
    {
        return static::where('pengguna_id', $id_pengguna)->first();
    }
```

### 3. Model `RencanaLatihan` (`app/Models/RencanaLatihan.php`)

Memetakan tabel `rencana_latihan` (PK `id_rencana`, `$timestamps = false`), relasi ke `TargetLatihan`, `AsesmenPengguna`, dan `SesiLatihan`, serta `getByTargetAndAsesmen($id_target, $id_asesmen)`.

```php
    public function targetLatihan(): BelongsTo
    {
        return $this->belongsTo(TargetLatihan::class, 'target_id', 'id_target');
    }

    public function asesmenPengguna(): BelongsTo
    {
        return $this->belongsTo(AsesmenPengguna::class, 'asesmen_id', 'id_asesmen');
    }

    public function sesiLatihan(): HasMany
    {
        return $this->hasMany(SesiLatihan::class, 'rencana_id', 'id_rencana');
    }

    public static function getByTargetAndAsesmen(int $id_target, int $id_asesmen): ?self
    {
        return static::where('target_id', $id_target)
            ->where('asesmen_id', $id_asesmen)
            ->first();
    }
```

### 4. Model `SesiLatihan` (`app/Models/SesiLatihan.php`)

Memetakan tabel `sesi_latihan` (PK `id_sesi`, `$timestamps = false`), accessor `id_rencana` & `instruksi_latihan`, serta 5 method Logic Class.

```php
    public static function getByRencana(int $id_rencana): Collection
    {
        return static::where('rencana_id', $id_rencana)
            ->orderBy('tanggal_sesi')
            ->orderBy('waktu_sesi')
            ->orderBy('id_sesi')
            ->get();
    }

    public static function getByFaseMinggu(int $id_rencana, ?string $fase, ?int $minggu_ke): Collection
    {
        return static::where('rencana_id', $id_rencana)
            ->when($fase !== null && $fase !== '', fn ($q) => $q->where('fase', $fase))
            ->when($minggu_ke !== null && $minggu_ke > 0, fn ($q) => $q->where('minggu_ke', $minggu_ke))
            ->orderBy('tanggal_sesi')
            ->orderBy('waktu_sesi')
            ->orderBy('id_sesi')
            ->get();
    }

    public static function getDataRingkasanMingguan(int $id_rencana, ?int $minggu_ke): array
    {
        $sesi = static::where('rencana_id', $id_rencana)
            ->when($minggu_ke !== null && $minggu_ke > 0, fn ($q) => $q->where('minggu_ke', $minggu_ke))
            ->get(['durasi_menit', 'intensitas']);

        $sebaran = [];
        foreach ($sesi as $item) {
            $kunci = $item->intensitas;
            $sebaran[$kunci] = ($sebaran[$kunci] ?? 0) + 1;
        }

        return [
            'jumlah_sesi' => $sesi->count(),
            'total_durasi_menit' => (int) $sesi->sum('durasi_menit'),
            'sebaran_intensitas' => $sebaran,
        ];
    }

    public static function getById(int $id_sesi): ?self
    {
        return static::find($id_sesi);
    }

    public static function updateJadwal(int $id_sesi, string $tanggal_baru, ?string $waktu_baru): bool
    {
        try {
            return DB::transaction(function () use ($id_sesi, $tanggal_baru, $waktu_baru): bool {
                $sesi = static::find($id_sesi);
                if ($sesi === null) {
                    return false;
                }

                $sesi->tanggal_sesi = $tanggal_baru;
                $sesi->waktu_sesi = $waktu_baru !== null && $waktu_baru !== '' ? $waktu_baru : null;
                $sesi->status_sesi = 'diubah';

                if (! $sesi->save()) {
                    throw new RuntimeException('Gagal menyimpan pembaruan jadwal sesi latihan.');
                }

                return true;
            });
        } catch (Throwable $e) {
            report($e);

            return false;
        }
    }
```

### 5. Controller `JourneyController` (`app/Http/Controllers/JourneyController.php`)

Memiliki 7 method publik sesuai Logic Class (`index`, `filterFaseMinggu`, `calendar`, `editSchedule`, `checkSchedule`, `validateSchedule`, `confirmSchedule`) beserta 3 helper `private` internal (`resolveOwnedRencana`, `emptyDataJourney`, `buildDataJourney`).

- `index()`: mengambil `Auth::id()`, memanggil `AsesmenPengguna::getByPengguna()`, `TargetLatihan::getByPengguna()`, `RencanaLatihan::getByTargetAndAsesmen()`, lalu `SesiLatihan::getByRencana()`.
- `filterFaseMinggu($id_rencana, $fase, $minggu_ke)`: memverifikasi kepemilikan rencana, memanggil `SesiLatihan::getByFaseMinggu()` dan `SesiLatihan::getDataRingkasanMingguan()`.
- `calendar($id_rencana)`: memanggil `SesiLatihan::getByRencana()` dan mengaktifkan `modeKalender = true`.
- `editSchedule($id_sesi)`: memanggil `SesiLatihan::getById()`, memastikan sesi milik pengguna (abort `403` jika milik akun lain), lalu mengisi form detail sesi.
- `checkSchedule($id_rencana, $id_sesi, $tanggal_baru, $waktu_baru)`: memanggil self-call `validateSchedule($tanggal_baru, $waktu_baru)`, mengembalikan error bila tidak valid atau `menungguKonfirmasi = true` bila valid (tanpa menyimpan ke DB).
- `validateSchedule($tanggal_baru, $waktu_baru)`: memvalidasi `tanggal_baru` (`required|date_format:Y-m-d`) dan `waktu_baru` (`nullable|date_format:H:i`).
- `confirmSchedule($id_rencana, $id_sesi, $tanggal_baru, $waktu_baru)`: memvalidasi ulang, memanggil `SesiLatihan::updateJadwal()`, lalu memuat kalender terbaru dengan `SesiLatihan::getByRencana()` atau menampilkan pesan gagal bila update gagal.

### 6. View `FormJourney` (`resources/views/journey/index.blade.php`)

Menggunakan 13 variabel tampilan Logic Class (`$rencanaLatihan`, `$daftarFase`, `$daftarMinggu`, `$faseTerpilih`, `$mingguTerpilih`, `$ringkasanBebanMingguan`, `$daftarSesi`, `$tanggalSesi`, `$waktuSesi`, `$statusSesi`, `$sesiTerpilih`, `$tanggalBaru`, `$waktuBaru`), memetakan 7 aksi antarmuka:
- `index`: merender halaman dari `$dataJourney`.
- `pilihFaseMinggu`: form GET menuju `route('journey.filter', $rencanaLatihan->id_rencana)`.
- `bukaKalender`: tautan menuju `route('journey.calendar', $rencanaLatihan->id_rencana)`.
- `formUbahJadwal`: tautan `Ubah Jadwal` menuju `route('journey.edit', $sesi->id_sesi)`.
- `periksaJadwal`: form POST menuju `route('journey.check', ...)`.
- `konfirmasiPerubahan`: form POST menuju `route('journey.confirm', ...)`.
- `batalkanPerubahan()`: fungsi JavaScript client-side untuk menutup panel perubahan jadwal tanpa mengirim permintaan penyimpanan ke controller dan memunculkan banner pembatalan.

---

## F. Daftar Route

Terverifikasi melalui `php artisan route:list --except-vendor` di dalam grup middleware `auth`:

| Method | URI | Name | Controller Method |
|---|---|---|---|
| `GET\|HEAD` | `/perjalanan-latihan` | `journey.index` | `JourneyController@index` |
| `GET\|HEAD` | `/perjalanan-latihan/{id_rencana}/filter` | `journey.filter` | `JourneyController@filterFaseMinggu` |
| `GET\|HEAD` | `/perjalanan-latihan/{id_rencana}/kalender` | `journey.calendar` | `JourneyController@calendar` |
| `GET\|HEAD` | `/perjalanan-latihan/sesi/{id_sesi}/ubah` | `journey.edit` | `JourneyController@editSchedule` |
| `POST` | `/perjalanan-latihan/{id_rencana}/sesi/{id_sesi}/periksa` | `journey.check` | `JourneyController@checkSchedule` |
| `POST` | `/perjalanan-latihan/{id_rencana}/sesi/{id_sesi}/konfirmasi` | `journey.confirm` | `JourneyController@confirmSchedule` |

---

## G. Hasil Implementasi Tampilan

- Menggunakan layout `x-layouts.app`, navigasi `x-app-nav` (dengan menu baru `Perjalanan Latihan`), tombol `x-button`, input `x-text-input`, dan alert `x-alert-status`.
- Tampilan responsif pada desktop (`1280px`) dan smartphone (`390px`, teruji `0px` horizontal overflow).
- Menampilkan badge status sesuai ENUM DB (`Terencana`, `Selesai`, `Terlewat`, `Diubah`), serta menampilkan `"Waktu belum ditentukan"` jika `waktu_sesi` bernilai `NULL`.

---

## H. Hasil Pengujian

### 1. Pengujian Otomatis (`php artisan test`, SQLite `:memory:` terisolasi)

```
php artisan test
{"tool":"phpunit","result":"passed","tests":74,"passed":74,"assertions":321,"duration_ms":2355}
```

Rincian per paket pengujian:
- `tests/Feature/VeloaJourneyTest.php`: **16 tes lulus, 77 assertion** — mencakup akses tamu, rencana belum ada (tanpa asesmen/target dan tanpa rencana), penampilan rencana & garis waktu fase, kesesuaian atribut/method 6 class, filter fase+minggu & minggu saja, kalender semua status & kepemilikan, detail sesi, `checkSchedule` tanpa mengubah DB, self-call `validateSchedule`, penolakan format salah, konfirmasi update pada baris yang sama (`status_sesi = 'diubah'`), pembatalan perubahan, simulasi gagal simpan dengan rollback (`SesiLatihan::saving(fn () => false)`), dan isolasi antar pengguna (`403 Forbidden`).
- `tests/Feature/VeloaGapTest.php` (Sprint 2): **10 tes lulus, 51 assertion** (tidak ada regresi).
- `tests/Feature/GoalTest.php` (Sprint 1): **18 tes lulus, 85 assertion** (tidak ada regresi).
- `tests/Feature/LandingPageTest.php`, `Auth/AuthenticationTest.php`, `Auth/RegistrationTest.php`, `ExampleTest`, `Unit/ExampleTest`: **30 tes lulus, 108 assertion** (tidak ada regresi).
- `./vendor/bin/pint --test`: **passed**.

### 2. Pengujian End-to-End Browser Nyata (Playwright + MySQL `veloa_web`)

Seluruh alur diuji terhadap server lokal `http://127.0.0.1:8000` dengan akun demo sementara `journey.demo.*@contoh.test` (dihapus kembali setelah selesai; **0 error console**, **0px mobile overflow**):

- Rencana kosong (`00-rencana-belum-tersedia.png`) → Rencana terisi 4 sesi (`01`) → Filter `Dasar` & `Minggu 1` menampilkan 2 sesi / 75 menit (`02`) → Kalender (`03`) → Edit sesi 1 (`04`) → Validasi tanggal kosong ditolak (`05`) → Cek jadwal valid `2026-12-22 07:15` menampilkan konfirmasi (`06`) → Klik `Batalkan Perubahan` memunculkan banner pembatalan tanpa mengubah DB (`07`) → Konfirmasi perubahan memindahkan sesi 1 (`id_sesi=11`) menjadi `2026-12-22 07:15:00` berstatus `diubah` (`08`) → Simulasi kegagalan MySQL dengan trigger sementara menampilkan pesan gagal simpan dan mempertahankan jadwal sesi (`09`) → Tampilan mobile 390px tanpa overflow (`10`).
- Data demo sementara beserta trigger pengujian sudah dibersihkan (`demo_users = 0`, `SHOW TRIGGERS` kosong).

---

## I. Bukti Screenshot

Seluruh screenshot tersimpan di `docs/screenshots/sprint-2/veloa-journey/`.

> **Catatan tampilan alamat localhost:** Tangkapan layar diambil menggunakan Playwright mode headless (`fullPage: true`) pada server lokal `http://127.0.0.1:8000`, sehingga bilah alamat (address bar) jendela browser OS tidak ikut terekam pada gambar; URL aktual setiap halaman dicantumkan pada keterangan gambar.

Berikut adalah kondisi ketika pengguna membuka Veloa Journey sebelum rencana latihan tersedia.

![Rencana latihan belum tersedia](../screenshots/sprint-2/veloa-journey/00-rencana-belum-tersedia.png)

*Gambar 1. Tampilan saat rencana latihan belum tersedia (`http://127.0.0.1:8000/perjalanan-latihan`).* Gambar 1 menyajikan halaman Perjalanan Latihan dengan pemberitahuan bahwa target atau data asesmen perlu dilengkapi beserta tautan ke Target Saya dan Jarak ke Target.

---

Berikut adalah halaman utama Perjalanan Latihan ketika pengguna memiliki rencana latihan aktif dan sesi latihan.

![Halaman utama Perjalanan Latihan](../screenshots/sprint-2/veloa-journey/01-halaman-perjalanan-latihan.png)

*Gambar 2. Halaman Perjalanan Latihan menampilkan rencana aktif, garis waktu fase, ringkasan beban, dan daftar sesi (`http://127.0.0.1:8000/perjalanan-latihan`).* Gambar 2 menampilkan rentang tanggal rencana (`21 Des 2026 – 14 Feb 2027`), kartu Garis Waktu Fase (`Dasar` dan `Pembangunan`), ringkasan total 4 sesi / 150 menit, serta 4 kartu sesi termasuk status `Terencana`, `Selesai`, `Terlewat`, dan keterangan `"Waktu belum ditentukan"` untuk sesi dengan `waktu_sesi = NULL`.

---

Berikut adalah hasil penyaringan daftar sesi dan ringkasan beban mingguan setelah memilih fase dan minggu latihan.

![Filter fase dan minggu latihan](../screenshots/sprint-2/veloa-journey/02-filter-fase-minggu.png)

*Gambar 3. Halaman Perjalanan Latihan setelah memilih Fase Dasar dan Minggu 1 (`http://127.0.0.1:8000/perjalanan-latihan/7/filter?fase=Dasar&minggu_ke=1`).* Gambar 3 menyajikan ringkasan beban latihan Minggu 1 (2 sesi, total durasi 75 menit, sebaran intensitas Ringan 1 & Sedang 1) beserta 2 sesi yang sesuai dengan pilihan fase dan minggu.

---

Berikut adalah tampilan Kalender Latihan yang mengelompokkan jadwal dan status setiap sesi per tanggal.

![Kalender Latihan](../screenshots/sprint-2/veloa-journey/03-kalender-latihan.png)

*Gambar 4. Kalender Latihan menampilkan jadwal dan status sesi (`http://127.0.0.1:8000/perjalanan-latihan/7/kalender`).* Gambar 4 memperlihatkan daftar sesi terkelompok per hari dan tanggal beserta statusnya (`Terencana`, `Selesai`, `Terlewat`) serta tombol `Ubah Jadwal` pada tiap sesi.

---

Berikut adalah tampilan detail sesi yang dipilih beserta formulir perubahan jadwal.

![Detail sesi dan formulir ubah jadwal](../screenshots/sprint-2/veloa-journey/04-detail-sesi-dan-form-ubah.png)

*Gambar 5. Detail Sesi dan Formulir Ubah Jadwal (`http://127.0.0.1:8000/perjalanan-latihan/sesi/11/ubah`).* Gambar 5 menyajikan informasi lengkap sesi terpilih (fase/minggu, jadwal saat ini, durasi & intensitas, status, pemanasan, inti, pendinginan, tips) serta input `Tanggal sesi baru` dan `Waktu sesi baru (opsional)`.

---

Berikut adalah respons validasi ketika pengguna mengirimkan tanggal baru yang tidak lengkap atau tidak valid.

![Validasi jadwal tidak valid](../screenshots/sprint-2/veloa-journey/05-validasi-jadwal-tidak-valid.png)

*Gambar 6. Pesan kesalahan validasi jadwal tidak valid (`http://127.0.0.1:8000/perjalanan-latihan/7/sesi/11/periksa`).* Gambar 6 menunjukkan alert `"Tanggal sesi baru wajib diisi."` dan perubahan belum disimpan ke database.

---

Berikut adalah hasil pemeriksaan jadwal yang valid beserta permintaan konfirmasi kepada pengguna sebelum penyimpanan.

![Hasil pemeriksaan jadwal valid dan konfirmasi](../screenshots/sprint-2/veloa-journey/06-hasil-periksa-dan-konfirmasi.png)

*Gambar 7. Hasil pemeriksaan valid dan permintaan konfirmasi (`http://127.0.0.1:8000/perjalanan-latihan/7/sesi/11/periksa`).* Gambar 7 menampilkan kotak konfirmasi tujuan tanggal/waktu baru (`22 Desember 2026 pukul 07:15`) dengan tombol `Konfirmasi Perubahan` dan `Batalkan Perubahan`.

---

Berikut adalah tampilan kalender ketika pengguna memilih membatalkan perubahan sebelum konfirmasi penyimpanan.

![Pesan perubahan dibatalkan](../screenshots/sprint-2/veloa-journey/07-perubahan-dibatalkan.png)

*Gambar 8. Kalender setelah pembatalan perubahan jadwal (`http://127.0.0.1:8000/perjalanan-latihan/7/kalender`).* Gambar 8 menampilkan banner `"Perubahan jadwal dibatalkan. Jadwal sebelumnya tetap dipertahankan."` sementara sesi `Lari Santai Aerobik` tetap pada jadwal semula (`21 Desember 2026 · 06:00`).

---

Berikut adalah kalender terbaru setelah pengguna mengonfirmasi perubahan jadwal sesi.

![Kalender setelah konfirmasi perubahan](../screenshots/sprint-2/veloa-journey/08-kalender-setelah-konfirmasi.png)

*Gambar 9. Kalender terbaru setelah perubahan jadwal dikonfirmasi (`http://127.0.0.1:8000/perjalanan-latihan/7/sesi/11/konfirmasi`).* Gambar 9 menampilkan pesan sukses `"Jadwal sesi latihan berhasil diperbarui."` dan posisi sesi `Lari Santai Aerobik` telah berpindah ke `Selasa, 22 Desember 2026 · 07:15` dengan status `Diubah`.

---

Berikut adalah tampilan ketika proses penyimpanan perubahan jadwal ke database mengalami kegagalan.

![Pesan gagal menyimpan jadwal](../screenshots/sprint-2/veloa-journey/09-gagal-menyimpan-jadwal.png)

*Gambar 10. Pemberitahuan kegagalan penyimpanan jadwal (`http://127.0.0.1:8000/perjalanan-latihan/7/sesi/13/konfirmasi`).* Gambar 10 menampilkan pesan `"Perubahan jadwal gagal disimpan. Jadwal sebelumnya tetap dipertahankan."` serta memastikan sesi tetap berada pada jadwal lama tanpa perubahan data.

---

Berikut adalah tampilan responsif Kalender Latihan pada layar perangkat mobile (`390px`).

![Kalender Latihan tampilan mobile](../screenshots/sprint-2/veloa-journey/10-mobile-kalender.png)

*Gambar 11. Tampilan Kalender Latihan pada lebar viewport 390px (`http://127.0.0.1:8000/perjalanan-latihan/7/kalender`).* Gambar 11 memperlihatkan seluruh kartu, filter, ringkasan, dan daftar kalender tertata rapi secara vertikal dengan 0px horizontal overflow.

---

## J. Review Implementasi Veloa Journey dan Kesesuaian SRS

Metadata review formal tim:
- Tanggal review: *[Diisi saat pelaksanaan review tim]*
- Waktu review: *[Diisi saat pelaksanaan review tim]*
- Peserta review: *[Diisi oleh anggota tim yang hadir saat review]*

### A. Review Hasil Implementasi

| Fokus Review | Kondisi Aktual | Acuan SRS | Status | Tindakan Perbaikan |
|---|---|---|---|---|
| Alur melihat rencana & missing data | Mengambil asesmen, target, rencana, sesi milik user; menampilkan pesan bila kosong | Use Case Description & Activity Diagram VLO-004 | Sesuai | Tidak ada |
| Filter fase & minggu + beban mingguan | Mendukung pilih fase dan/atau minggu; menampilkan jumlah sesi, total menit, dan sebaran intensitas | Use Case, Activity Diagram, Logic Sequence B | Sesuai | Catat perbedaan redaksi `"fase atau minggu"` (UC/AD) vs `"fase dan minggu"` (Sequence) pada bagian L |
| Kalender & status sesi | Mengelompokkan sesi per tanggal; menampilkan 4 status ENUM (`terencana`, `selesai`, `terlewat`, `diubah`); `NULL` ditulis `"Waktu belum ditentukan"` | Use Case & Ketentuan Data VLO-004 | Sesuai | Tidak ada |
| Ubah jadwal, periksa, konfirmasi, batal, gagal | `editSchedule` → `checkSchedule` (self-call `validateSchedule`) → konfirmasi → `confirmSchedule` (`updateJadwal` + `getByRencana`). Batal lewat `batalkanPerubahan()`, gagal rollback | Activity Diagram & Logic Sequence D–E | Sesuai | Tidak ada |
| 6 Class & pemetaan atribut | 6 class sesuai nama & method; atribut DB berbeda (`jarak_target_km`, `pengguna_id`, `rencana_id`, 3 kolom instruksi) dipetakan lewat accessor; `status_rencana` tidak ada di DB | Logic Class, Class Diagram, ERD | Sesuai dengan catatan perbedaan internal SRS | Laporkan ketidaksesuaian internal `status_rencana` dan penamaan kolom antara Logic Class dan ERD |

### B. Review Dokumentasi Implementasi

- Dokumentasi MVC telah memisahkan seluruh 6 class (`AsesmenPengguna`, `TargetLatihan`, `RencanaLatihan`, `SesiLatihan`, `JourneyController`, `FormJourney`) beserta route penghubungnya dan penjelasan fungsi per method.
- Seluruh 11 screenshot disertai kalimat pengantar, caption, dan penjelasan isi gambar serta tersimpan pada `docs/screenshots/sprint-2/veloa-journey/`.
- Format font dokumen akhir (Consolas/Courier New 7–8 pt, spasi tunggal) perlu diterapkan saat menyalin isi laporan Markdown ini ke template `.docx` pengumpulan tugas.

### Tabel Pemeriksaan Keseluruhan SRS VLO-004

| Elemen SRS | Status |
|---|---|
| Use Case Description | Sesuai |
| Activity Diagram | Sesuai |
| Logic Class | Sesuai (dengan pemetaan accessor kolom aktual & catatan tidak tersedianya `status_rencana` di ERD) |
| Class Diagram | Sesuai |
| Sequence Diagram | Sesuai |
| Logic Sequence | Sesuai |
| ERD | Sesuai |
| Ketentuan Data | Sesuai |
| Validasi | Sesuai |

---

## K. Hasil Verifikasi Database

Verifikasi langsung terhadap database `veloa_web` pada container MySQL `veloa-mysql`:

1. **Jumlah tabel**: tetap **18 tabel** (sama persis dengan akhir Sprint 1).
2. **Jumlah & nama kolom**: `users` (9), `asesmen_pengguna` (6), `target_latihan` (6), `preferensi_pengguna` (4), `rencana_latihan` (5), `sesi_latihan` (14), `catatan_aktivitas` (8), `tinjauan_mingguan` (6), `penyesuaian_rencana` (7).
3. **ENUM `status_sesi`**: tetap `enum('terencana','selesai','terlewat','diubah')` dengan default `'terencana'`.
4. **Primary Key, Foreign Key, & UNIQUE**: seluruh constraint (`rencana_latihan_target_id_unique`, `rencana_latihan_asesmen_id_unique`, FK ke `users.id`, `target_latihan.id_target`, `asesmen_pengguna.id_asesmen`, `rencana_latihan.id_rencana`) tetap utuh.
5. **Migration**: tidak ada migration baru; `php artisan migrate:status` tetap menampilkan 13 migration berstatus `Ran`.
6. **Data Sprint 1 & pengguna**: akun yang sudah ada sebelumnya (`users` id 13 dan 15) tidak terhapus atau terganggu, tidak ada trigger tersisa (`SHOW TRIGGERS` kosong), dan Sprint 1 (`GoalTest`) tetap lulus 100%.

---

## L. Ketidaksesuaian atau Keterbatasan yang Ditemukan

1. **Atribut `status_rencana` pada Logic Class `RencanaLatihan` tidak ada di ERD/Database**: Logic Class VLO-004 mencantumkan variabel `status_rencana`, sedangkan tabel `rencana_latihan` pada ERD resmi dan database aktual tidak memilikinya. Sesuai aturan larangan perubahan database, kolom tersebut tidak ditambahkan dan tidak dibaca dari DB.
2. **Perbedaan penamaan atribut antara Logic Class dan ERD**:
   - Logic Class memakai `id_pengguna`, `id_target`, `id_asesmen`, `id_rencana`, `jarak_target`, dan `instruksi_latihan`.
   - ERD & database aktual memakai `pengguna_id`, `target_id`, `asesmen_id`, `rencana_id`, `jarak_target_km`, serta 3 kolom instruksi (`instruksi_pemanasan`, `instruksi_latihan_inti`, `instruksi_pendinginan`).
   - Dijembatani dengan Eloquent Attribute accessors pada model tanpa mengubah skema database.
3. **Perbedaan redaksi filter `"fase atau minggu"` vs `"fase dan minggu"` di SRS**: Use Case Description dan Activity Diagram menggunakan frasa `"fase atau minggu"`, sedangkan Logic Sequence menggunakan `"fase dan minggu"`. Controller `filterFaseMinggu` menerima kedua parameter sekaligus secara opsional sehingga mendukung pemilihan fase saja, minggu saja, maupun keduanya bersamaan.
4. **Ringkasan mingguan saat filter hanya `fase` tanpa `minggu_ke`**: Sesuai tanda tangan method `getDataRingkasanMingguan($id_rencana, $minggu_ke)` pada Logic Class/Sequence SRS, method ini hanya menerima parameter `$id_rencana` dan `$minggu_ke` (tidak menerima `$fase`), sehingga jika `$minggu_ke` dikosongkan, ringkasan menghitung agregat seluruh minggu pada rencana tersebut.
5. **Belum adanya data `rencana_latihan` otomatis di aplikasi**: Karena generator rencana latihan berada di luar ruang lingkup VLO-004 (dan dilarang dibuat pada tahap ini), pengguna baru tanpa baris `rencana_latihan` di database akan melihat pemberitahuan `"Rencana latihan belum tersedia"` sesuai alur alternatif SRS.
6. **Method bantu `private` di `JourneyController`**: Selain 7 method publik Logic Class, terdapat 3 helper `private` (`resolveOwnedRencana`, `emptyDataJourney`, `buildDataJourney`) untuk validasi kepemilikan dan pembentukan array `$dataJourney` tanpa menambah route atau pemanggilan antar-Model.
