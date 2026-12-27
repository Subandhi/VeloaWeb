# Laporan Sprint 3 — Implementasi Veloa Today (VLO-005)

**Status: selesai untuk lingkup VLO-005.** Seluruh kebutuhan fungsional Veloa Today berjalan sesuai SRS, akses awal ke Veloa Log tersedia tanpa mengerjakan ulang VLO-006, dan seluruh **103 tes otomatis lulus (585 assertion)**. Tidak ada migration, perubahan skema, aturan latihan baru, maupun penulisan data produksi dalam pengerjaan ini.

---

## A. Informasi Environment

| Item | Nilai |
|---|---|
| Direktori kerja | `/Users/m.subandhi/Documents/Tugas_Kuliah/Semester_5/RPL/Veloa_web/VeloaWeb` |
| PHP | 8.5.4 |
| Laravel Framework | 13.46.0 |
| Laravel Pint | 1.32.3 |
| Node.js / Vite | v26.11.1 / v8.4.2 |
| Database aplikasi | MySQL `veloa_web` |
| Database pengujian | SQLite `:memory:` melalui `phpunit.xml` |
| Database screenshot | SQLite sementara di luar workspace, terpisah dari database produksi |
| Frontend | Blade + Tailwind CSS v4 + Vite |
| Status repository | Direktori kerja bukan repository Git |

---

## B. Hasil Audit Project

1. **Baseline sebelum pengerjaan:** `php artisan test --compact` lulus **90 tes, 420 assertion**. Belum ada `TodayController`, `LogController`, route Today/Log, view Today/Log, maupun test VLO-005.
2. **Model dan skema tersedia:** `AsesmenPengguna`, `TargetLatihan`, `RencanaLatihan`, dan `SesiLatihan`. Tabel `sesi_latihan` memiliki 14 kolom dengan `waktu_sesi`, `tips_latihan`, `instruksi_pemanasan`, dan `instruksi_pendinginan` nullable; `instruksi_latihan_inti` wajib. `status_sesi` berupa ENUM `terencana`, `selesai`, `terlewat`, `diubah`.
3. **Rantai kepemilikan data:** `sesi_latihan.rencana_id` → `rencana_latihan.target_id` → `target_latihan.pengguna_id` dan `rencana_latihan.asesmen_id` → `asesmen_pengguna.pengguna_id`. Semua akses Today dan Log harus melewati rantai ini.
4. **Temuan kritis:** `app/Services/TrainingPlanGenerator.php` masih ada dan dipanggil dari `GoalController` serta `VeloaGapController`, bertentangan dengan klaim laporan audit `07` bahwa generator sudah dihapus seluruhnya. Generator membuat `rencana_latihan` dan `sesi_latihan` otomatis tanpa aturan resmi. Service, import, dan pemanggilannya sudah dihapus pada pekerjaan ini; tidak ada referensi tersisa.
5. **SRS acuan:** Use Case Veloa Today (Detail Sesi), Functional Requirement VLO-005, Validation VLO-005, Use Case Veloa Log, Activity Diagram Veloa Today, Use Case Description, dan ketentuan usability meminta informasi sesi terstruktur: tujuan, durasi, panduan intensitas, tips, pemanasan, latihan inti, dan pendinginan.
6. **Lingkup VLO-006:** Fitur Veloa Log belum ada. Sesuai larangan ruang lingkup, tidak diimplementasikan ulang; hanya dibuat akses awal `GET /catat-aktivitas` yang memvalidasi kepemilikan sesi dan menampilkan pesan bahwa pencatatan belum dapat dibuka.

---

## C. Kebutuhan Fungsional Veloa Today yang Diimplementasikan

1. **Menampilkan sesi hari berjalan** — tanggal diambil dari `now()->toDateString()` sesuai timezone aplikasi (`UTC`), bukan tanggal browser atau nilai hardcode. Query memakai `whereDate('tanggal_sesi', ...)` dan scope kepemilikan pengguna.
2. **Menampilkan seluruh sesi milik pengguna hari ini** — semua sesi ditampilkan, diurutkan berdasarkan `waktu_sesi` lalu `id_sesi`; sesi pengguna lain dan sesi tanggal lain tidak ikut terambil.
3. **Empty state** — bila tidak ada sesi hari ini, tampil pemberitahuan ramah dan tombol kembali ke Perjalanan Latihan/beranda.
4. **Kartu sesi terstruktur** — setiap kartu menampilkan fase/minggu, tanggal, tujuan sesi, waktu (atau `"Waktu belum ditentukan"`), durasi dalam menit, panduan intensitas apa adanya, status, pemanasan, latihan inti, pendinginan, dan tips latihan.
5. **Field opsional tidak dipaksakan** — `waktu_sesi`, `tips_latihan`, `instruksi_pemanasan`, dan `instruksi_pendinginan` hanya dirender jika berisi (`filled`); `instruksi_latihan_inti` selalu dirender.
6. **Detail sesi** — memvalidasi ID tidak ada/non-numerik, kepemilikan pengguna, dan kesesuaian tanggal hari ini. Sesi pengguna lain menghasilkan `403`, sedangkan ID tidak ditemukan atau sesi bukan hari ini menampilkan pemberitahuan tanpa membocorkan judul/instruksi sesi.
7. **Akses Veloa Log** — tombol `Catat Aktivitas` dari kartu dan detail mengirim `?sesi={id_sesi}` ke `log.index`. Halaman Log memvalidasi ulang kepemilikan sesi dan menampilkan pesan `"Fitur pencatatan aktivitas belum dapat dibuka. Silakan coba kembali."` tanpa formulir maupun penyimpanan.
8. **Read-only** — tidak ada route POST, form pencatatan, atau perubahan database pada Today/Log. `POST` ke ketiga route mengembalikan `405`, dan GET tidak mengubah jumlah baris.
9. **Generator dihentikan** — penyimpanan target dan asesmen ulang tidak lagi membuat `rencana_latihan` atau `sesi_latihan`; regresi ditambahkan pada `GoalTest` dan `VeloaGapTest`.

---

## D. File yang Dibuat atau Diubah

### Dibuat

| File | Keterangan |
|---|---|
| `app/Http/Controllers/TodayController.php` | `index()` dan `show()` untuk Veloa Today |
| `app/Http/Controllers/LogController.php` | Akses awal Log dari sesi Today, termasuk validasi kepemilikan |
| `resources/views/today/index.blade.php` | Halaman Latihan Hari Ini, daftar seluruh sesi hari ini, empty state |
| `resources/views/today/show.blade.php` | Halaman detail sesi dan state pemberitahuan |
| `resources/views/log/index.blade.php` | Halaman akses Log minimal tanpa formulir pencatatan |
| `resources/views/components/today-session-details.blade.php` | Komponen bersama untuk field terstruktur dan instruksi sesi |
| `tests/Feature/VeloaTodayTest.php` | 11 tes fitur VLO-005 dan batas waktu aplikasi |
| `docs/laporan/08-sprint3-veloa-today-vlo-005.md` | Laporan ini |
| `docs/screenshots/sprint-3/veloa-today/01-latihan-hari-ini-desktop.png` | Screenshot halaman Today desktop |
| `docs/screenshots/sprint-3/veloa-today/02-detail-sesi-desktop.png` | Screenshot detail sesi |
| `docs/screenshots/sprint-3/veloa-today/03-akses-log-belum-tersedia.png` | Screenshot akses Log minimal |
| `docs/screenshots/sprint-3/veloa-today/04-latihan-hari-ini-mobile.png` | Screenshot halaman Today mobile |

### Diubah

| File | Perubahan |
|---|---|
| `app/Models/SesiLatihan.php` | Tambah `scopeMilikPengguna`, `getByTanggalMilikPengguna`, dan `dimilikiOleh` |
| `app/Http/Controllers/GoalController.php` | Hapus pemanggilan `TrainingPlanGenerator` dan import service |
| `app/Http/Controllers/VeloaGapController.php` | Hapus pemanggilan `TrainingPlanGenerator` dan import service |
| `routes/web.php` | Tambah route `today.index`, `today.show` (GET), dan `log.index` (GET) di middleware `auth` |
| `resources/views/components/app-nav.blade.php` | Tambah menu `Latihan Hari Ini` dan `Catat Aktivitas`; perbaiki layout responsif agar tidak overflow |
| `resources/views/dashboard.blade.php` | Perbarui keterangan lingkup fitur yang sudah berjalan |
| `tests/Feature/GoalTest.php` | Tambah regresi: simpan target tidak membuat rencana/sesi |
| `tests/Feature/VeloaGapTest.php` | Tambah regresi: asesmen ulang tidak membuat rencana/sesi |

### Dihapus

| File | Keterangan |
|---|---|
| `app/Services/TrainingPlanGenerator.php` | Generator rencana/sesi otomatis spekulatif; juga menghapus direktori `app/Services` yang kosong |

---

## E. Model, Query, dan Kepemilikan Data

`SesiLatihan` tetap memakai tabel dan kolom aktual tanpa perubahan skema.

```php
public function scopeMilikPengguna(Builder $query, int $id_pengguna): Builder
{
    return $query
        ->whereHas('rencanaLatihan.targetLatihan', fn (Builder $target) => $target->where('pengguna_id', $id_pengguna))
        ->whereHas('rencanaLatihan.asesmenPengguna', fn (Builder $asesmen) => $asesmen->where('pengguna_id', $id_pengguna));
}

public static function getByTanggalMilikPengguna(string $tanggal, int $id_pengguna): Collection
{
    return static::query()
        ->whereDate('tanggal_sesi', $tanggal)
        ->milikPengguna($id_pengguna)
        ->orderBy('waktu_sesi')
        ->orderBy('id_sesi')
        ->get();
}

public function dimilikiOleh(int $id_pengguna): bool
{
    return static::query()
        ->whereKey($this->getKey())
        ->milikPengguna($id_pengguna)
        ->exists();
}
```

- `scopeMilikPengguna()` memastikan target **dan** asesmen pada rencana berasal dari pengguna yang sama, sehingga sesi milik pengguna lain tidak dapat lolos hanya karena ID rencana ditebak.
- `getByTanggalMilikPengguna()` menjadi satu-satunya query daftar Today dan menerima tanggal dari `now()`.
- `dimilikiOleh()` dipakai `TodayController::show()` dan `LogController::index()` sebelum data sesi ditampilkan.

---

## F. Controller, Route, dan Alur Navigasi

| Method | URI | Name | Middleware | Handler |
|---|---|---|---|---|
| GET | `/latihan-hari-ini` | `today.index` | `auth` | `TodayController@index` |
| GET | `/latihan-hari-ini/sesi/{id_sesi}` | `today.show` | `auth` | `TodayController@show` |
| GET | `/catat-aktivitas` | `log.index` | `auth` | `LogController@index` |

Total route aplikasi menjadi **22 route** (sebelumnya 19). Aturan `show()`:

| Kondisi | Respons |
|---|---|
| ID non-numerik, `0`, negatif, atau tidak ditemukan | `200`, pemberitahuan `"Sesi latihan tidak ditemukan"` tanpa detail sesi |
| Sesi ditemukan tetapi milik pengguna lain | `403`, halaman `"Akses sesi ditolak"` tanpa judul/instruksi sesi |
| Sesi milik pengguna tetapi `tanggal_sesi` bukan hari ini | `200`, pemberitahuan `"Sesi latihan bukan untuk hari ini"` tanpa detail sesi |
| Sesi milik pengguna dan hari ini | `200`, detail sesi lengkap dan tautan Log |

Aturan `LogController::index()`:

- `?sesi` kosong/tidak ada → halaman Log dengan pesan fitur belum tersedia.
- `?sesi` tidak valid/tidak ditemukan → pemberitahuan sesi tidak ditemukan.
- `?sesi` milik pengguna lain → `403` tanpa membocorkan sesi.
- `?sesi` milik sendiri → ringkasan sesi terkait dan pesan `"Fitur pencatatan aktivitas belum dapat dibuka. Silakan coba kembali."`

Navigasi menambahkan `Latihan Hari Ini` (`today.*`) dan `Catat Aktivitas` (`log.*`). Navigasi desktop memakai breakpoint `lg` dengan lebar maksimum diperluas; navigasi kecil dapat digulir horizontal tanpa overflow halaman. Tangkapan layar diverifikasi tidak memiliki horizontal overflow pada lebar `1024px` dan `390px`.

---

## G. View, Komponen, dan Akses Veloa Log

- Komponen `x-today-session-details` merender empat field utama (Waktu, Durasi, Panduan Intensitas, Status) dan bagian instruksi Pemanasan, Latihan Inti, Pendinginan, serta Tips Latihan.
- Badge status memakai pemetaan yang sama dengan Veloa Journey: `terencana`, `selesai`, `terlewat`, dan `diubah`; status asing tetap aman ditampilkan dengan gaya netral.
- Intensitas ditampilkan apa adanya dari kolom `intensitas`; tidak ada konversi RPE, pace, atau zona HR.
- Halaman Today dan detail menyediakan tombol `Catat Aktivitas` yang mengarah ke `route('log.index', ['sesi' => $id_sesi])`.
- Halaman Log tidak memiliki `<form>` pencatatan, input RPE/jarak/durasi, route POST, atau operasi tulis database. Ini menjaga batas ruang lingkup VLO-006.
- Screenshot menggunakan data demo sementara yang dibuat melalui alur register, onboarding, dan target pada database SQLite sementara, lalu dua sesi hari ini disisipkan ke database sementara tersebut. Database MySQL produksi tidak dipakai untuk screenshot.

---

## H. Hasil Pengujian

### 1. Pengujian otomatis

```
php artisan test --compact
{"tool":"phpunit","result":"passed","tests":103,"passed":103,"assertions":585,"duration_ms":2720}
```

- Baseline: 90 tes / 420 assertion.
- `tests/Feature/VeloaTodayTest.php`: **11 tes lulus, 154 assertion**.
- `GoalTest` dan `VeloaGapTest` masing-masing mendapat satu tes regresi generator; seluruh suite lain tetap lulus tanpa regresi.
- Cakupan `VeloaTodayTest`:
  - guest ditolak dan diarahkan ke login untuk Today, detail, dan Log;
  - empty state dan penyaringan sesi tanggal lain/pengguna lain;
  - seluruh sesi hari ini tampil lengkap dan terurut berdasarkan waktu;
  - field opsional hanya tampil bila terisi;
  - detail sesi lengkap dan tautan Log;
  - ID non-numerik/tidak ditemukan, sesi bukan hari ini, sesi pengguna lain (`403`);
  - akses Log milik sendiri, query kosong/tidak valid, dan kepemilikan sesi;
  - route hanya GET/HEAD, `POST` menghasilkan `405`, database tidak berubah;
  - batas tanggal aplikasi: `2026-12-25 23:59:59` hanya sesi 25, `2026-12-26 00:00:00` hanya sesi 26, dan `2026-12-25 18:00 UTC` tetap tanggal 25 meskipun di Asia/Jakarta sudah tanggal 26;
  - method model `scopeMilikPengguna`, `getByTanggalMilikPengguna`, dan `dimilikiOleh`.

### 2. Pemeriksaan lain

| Pemeriksaan | Hasil |
|---|---|
| `php -l` pada seluruh file PHP yang diubah/dibuat | Lulus |
| `php artisan route:list` untuk tiga route baru | Terdaftar sebagai GET/HEAD |
| `php artisan view:cache && php artisan view:clear` | Blade berhasil dikompilasi |
| `npm run build` | Lulus; manifest dan aset Vite terbentuk |
| Laravel Pint | `--dirty` tidak tersedia karena bukan repo Git; Pint dijalankan terarah pada seluruh file PHP yang diubah/dibuat dan lulus |
| Verifikasi browser | Chrome headless melalui DevTools Protocol: 2 sesi tampil, detail tampil, akses Log menampilkan pesan fallback, overflow `1024px = false`, overflow `390px = false` |

---

## I. Bukti Screenshot

Seluruh screenshot tersimpan di `docs/screenshots/sprint-3/veloa-today/` dan diambil dari server lokal dengan database SQLite sementara.

![Halaman Latihan Hari Ini desktop](../screenshots/sprint-3/veloa-today/01-latihan-hari-ini-desktop.png)

*Gambar 1. Halaman Latihan Hari Ini (`http://127.0.0.1:8123/latihan-hari-ini`) menampilkan dua sesi hari ini beserta fase/minggu, tujuan, waktu, durasi, panduan intensitas, status, pemanasan, latihan inti, pendinginan, dan tips.*

![Detail sesi latihan](../screenshots/sprint-3/veloa-today/02-detail-sesi-desktop.png)

*Gambar 2. Detail sesi `Lari Santai Aerobik` (`http://127.0.0.1:8123/latihan-hari-ini/sesi/1`) dengan instruksi lengkap dan tombol `Catat Aktivitas`.*

![Akses Veloa Log minimal](../screenshots/sprint-3/veloa-today/03-akses-log-belum-tersedia.png)

*Gambar 3. Akses awal Veloa Log (`http://127.0.0.1:8123/catat-aktivitas?sesi=1`) menampilkan sesi terkait dan pesan bahwa fitur pencatatan belum dapat dibuka.*

![Halaman Latihan Hari Ini mobile](../screenshots/sprint-3/veloa-today/04-latihan-hari-ini-mobile.png)

*Gambar 4. Tampilan Latihan Hari Ini pada lebar viewport 390px tanpa horizontal overflow halaman.*

---

## J. Review Kesesuaian SRS dan Keterbatasan

| No | Kebutuhan | Implementasi | Status |
|---:|---|---|---|
| 1 | Data Today berasal dari sesi yang dijadwalkan pada hari berjalan | `now()` timezone aplikasi + `whereDate('tanggal_sesi')` | Sesuai |
| 2 | Informasi sesi: tujuan, durasi, panduan intensitas, tips, pemanasan, latihan inti, pendinginan | Komponen `today-session-details` menampilkan seluruh field terstruktur | Sesuai |
| 3 | Kartu sesi latihan hari ini | Halaman index menampilkan seluruh sesi hari ini | Sesuai |
| 4 | Empty state saat tidak ada sesi | Pesan dan tombol kembali ke Perjalanan Latihan | Sesuai |
| 5 | Verifikasi ketersediaan detail sesi | ID invalid/tidak ada/bukan hari ini ditolak dengan pemberitahuan | Sesuai |
| 6 | Memastikan sesi terkait rencana pengguna | Scope rantai rencana → target/asesmen milik pengguna; nonpemilik `403` | Sesuai |
| 7 | Akses ke pencatatan aktivitas | Tombol dan route Log dengan validasi kepemilikan; fallback `"Silakan coba kembali."` | Sesuai untuk integrasi; VLO-006 penuh di luar lingkup |
| 8 | Pemberitahuan jelas dan tampilan terstruktur | Alert/empty state berbahasa Indonesia, kartu dan field terpisah | Sesuai |
| 9 | Tidak membuat aturan latihan, RPE/pace/zona, atau generator | Generator dihapus; tidak ada field/konversi tambahan | Sesuai |
| 10 | Tidak mengubah skema database | Tidak ada migration baru; data produksi hanya dibaca | Sesuai |

**Keterbatasan dan keputusan yang masih diperlukan:**

- **VLO-006 belum dikerjakan:** formulir manual/record, RPE, validasi jarak/durasi, dan pengelolaan catatan aktivitas tetap menjadi lingkup berikutnya. Halaman Log saat ini sengaja hanya berupa akses awal.
- **Rencana latihan resmi:** pembentukan rencana dan aturan fase/minggu tetap belum diimplementasikan sesuai audit `07`; perlu keputusan Product Owner sebelum generator/aturan baru dibuat.
- **Data produksi yang sudah ada:** verifikasi read-only menemukan 5 rencana dan 102 sesi produksi yang tidak dibuat oleh pekerjaan ini dan tidak dihapus. Kemungkinan data tersebut terbentuk dari generator residual sebelum dihapus; penghapusan data produksi memerlukan persetujuan Product Owner.
- **Tanggal detail:** detail Today dibatasi hanya untuk sesi hari ini sesuai Use Case Today. Bila Product Owner ingin detail sesi tanggal lain dapat dibuka dari Today, aturan tersebut perlu diputuskan terlebih dahulu.
- **Status Code nonpemilik:** akses sesi pengguna lain memakai `403` dengan halaman pemberitahuan, bukan pesan 200, agar tidak membocorkan keberadaan sesi.

---

## K. Verifikasi Database dan Kesimpulan

- Tidak ada migration baru: total **13 migration** dan **18 tabel**, **0 trigger**.
- Pemeriksaan read-only database MySQL `veloa_web` setelah pekerjaan: **5 pengguna, 5 asesmen, 5 target, 5 rencana, 102 sesi, 0 catatan aktivitas**.
- Angka rencana/sesi produksi tersebut berbeda dari snapshot laporan audit `07` (0 rencana, 0 sesi) dan tidak diubah oleh pengerjaan ini. Semua pengujian memakai SQLite `:memory:`; screenshot memakai SQLite sementara di luar workspace dengan akun demo `rani.today@example.test` yang tidak ada di produksi.
- Pekerjaan ini tidak menambah, menghapus, atau memperbarui baris MySQL produksi.

**Kesimpulan:** Veloa Today (VLO-005) telah diimplementasikan sesuai SRS, mencakup tampilan sesi hari ini, detail terstruktur, validasi kepemilikan dan tanggal, empty state, akses Log minimal, serta penghapusan generator rencana spekulatif yang tersisa. Seluruh 103 tes lulus, build dan kompilasi Blade berhasil, dan tampilan terverifikasi pada desktop maupun mobile. Pekerjaan lanjutan yang diperlukan adalah implementasi penuh Veloa Log (VLO-006) dan keputusan Product Owner terkait data rencana/sesi produksi yang sudah ada.
