# Laporan Sprint 3 — Implementasi Veloa Log (VLO-006)

**Status: selesai untuk lingkup VLO-006.** Pencatatan aktivitas manual dan Record, riwayat, ubah/hapus catatan, serta penandaan status sesi berjalan sesuai SRS. Seluruh **121 tes otomatis lulus (1.007 assertion)**, build aset dan pemeriksaan browser lulus, tanpa migration baru, perubahan skema, dependency baru, maupun penulisan data produksi.

---

## A. Informasi Environment

| Item | Nilai |
|---|---|
| Direktori kerja | `/Users/m.subandhi/Documents/Tugas_Kuliah/Semester_5/RPL/Veloa_web/VeloaWeb` |
| PHP | 8.5.4 |
| Laravel Framework | 13.46.0 |
| Laravel Pint | 1.32.3 |
| Node.js / Vite | v26.11.1 / v8.4.2 |
| Browser pengujian | Chrome headless melalui Chrome DevTools Protocol |
| Database aplikasi | MySQL `veloa_web` |
| Database pengujian | SQLite `:memory:` melalui `phpunit.xml` |
| Database E2E/screenshot | SQLite sementara di luar workspace, terpisah dari database produksi |
| Frontend | Blade + Tailwind CSS v4 + Vite + JavaScript vanilla |
| Locale / timezone aplikasi | `id` / `UTC` |
| Status repository | Direktori kerja bukan repository Git |

---

## B. Hasil Audit Project

1. **Baseline sebelum pengerjaan:** `php artisan test --compact` lulus **103 tes, 585 assertion**. Veloa Log masih berupa halaman akses awal VLO-005: belum ada formulir pencatatan, route tulis, model `CatatanAktivitas`, maupun test VLO-006.
2. **Skema sudah tersedia:** tabel `catatan_aktivitas` sudah ada dalam **13 migration** dan **18 tabel** tanpa perubahan pada pekerjaan ini. Kolomnya: `id_aktivitas` (PK), `pengguna_id` (FK `users`, cascade delete), `sesi_id` (nullable, UNIQUE, FK `sesi_latihan`, null on delete), `tanggal_aktivitas` (datetime), `jarak_km` (decimal 7,2), `durasi_detik` (unsigned integer), `rpe` (unsigned tiny integer), dan `metode_pencatatan` (enum `manual`/`record`). Tidak ada kolom timestamp.
3. **Rantai kepemilikan data:** `catatan_aktivitas.pengguna_id` menentukan pemilik catatan, sedangkan `sesi_latihan.rencana_id` → `rencana_latihan.target_id` → `target_latihan.pengguna_id` dan `rencana_latihan.asesmen_id` → `asesmen_pengguna.pengguna_id` menentukan pemilik sesi. Kedua jalur ini wajib lolos sebelum data dapat dibaca atau diubah.
4. **Kebutuhan VLO-006:** mencatat aktivitas lari secara manual atau Record GPS browser, mengisi RPE skala CR-10 secara manual, memvalidasi jarak dan durasi, menampilkan riwayat milik pengguna, mengubah/menghapus catatan, serta menandai sesi sebagai `terlewat` atau `diubah` tanpa mengubah status `selesai` secara otomatis.
5. **Temuan teknis yang ditangani:** kelas `hidden` pada elemen Record diganti atribut native `hidden` agar kontrol JS `element.hidden` berfungsi; disclaimer akurasi GPS ditambahkan; `VeloaTodayTest` yang masih menguji halaman Log versi akses awal diperbarui mengikuti fitur penuh; copy dashboard disesuaikan.
6. **Ruang lingkup tetap:** tidak ada migration, seeder, kolom, tabel, relasi database baru, aturan latihan baru, perubahan dependency, maupun penulisan ke MySQL produksi.

---

## C. Kebutuhan Fungsional Veloa Log yang Diimplementasikan

1. **Formulir manual** — tanggal dan waktu, jarak (km), RPE CR-10 0–10, durasi dalam menit dan detik tambahan (0–59), serta pilihan sesi latihan milik pengguna atau aktivitas mandiri tanpa sesi. Durasi disimpan sebagai total detik.
2. **Formulir Record** — Record dimulai dan dihentikan pengguna, memakai Geolocation API browser (`watchPosition`/`clearWatch`), menghitung jarak dari posisi valid dengan Haversine, menampilkan jarak/akurasi/durasi berjalan, lalu menampilkan pratinjau sebelum disimpan. Koordinat tidak pernah dikirim ke server atau disimpan di database.
3. **RPE manual** — RPE wajib dipilih pengguna pada skala CR-10 0–10; sistem tidak menghitung atau mengisi RPE otomatis dari jarak, durasi, atau intensitas.
4. **Validasi server** — tanggal wajib format `Y-m-d H:i:s` setelah normalisasi input `datetime-local`; jarak wajib numerik `> 0`, maksimal dua desimal, maksimal `99999.99`; RPE bilangan bulat 0–10; durasi total `> 0` dan maksimal `4294967295` detik; sesi harus milik pengguna dan belum memiliki catatan lain.
5. **Riwayat aktivitas** — hanya catatan milik pengguna yang login, diurutkan dari `tanggal_aktivitas` terbaru lalu `id_aktivitas` terbaru; menampilkan metode, jarak, durasi terformat, RPE, sesi terkait atau keterangan aktivitas mandiri, serta empty state bila belum ada catatan.
6. **Ubah dan hapus** — pengguna hanya dapat mengubah/menghapus catatannya sendiri. Saat update, `metode_pencatatan` dan `pengguna_id` dipertahankan; sesi boleh diganti ke sesi lain milik pengguna yang masih kosong atau dilepas menjadi aktivitas mandiri. Menghapus catatan tidak menghapus sesi.
7. **Status sesi** — pengguna hanya dapat menandai sesi miliknya sebagai `terlewat` atau `diubah`. Status `selesai` dan `terencana` ditolak oleh validasi; pencatatan aktivitas tidak mengubah status sesi secara otomatis.
8. **Kegagalan dan keamanan** — kegagalan simpan/update/hapus/status ditangkap, dicatat ke log, dan menghasilkan pesan kesalahan tanpa mengubah data lama; input lama dikembalikan bila relevan. Akses pengguna lain tidak membocorkan isi sesi/catatan.

---

## D. File yang Dibuat atau Diubah

### Dibuat

| File | Keterangan |
|---|---|
| `app/Models/CatatanAktivitas.php` | Model, konstanta CR-10/durasi, scope kepemilikan, query, dan format durasi |
| `app/Http/Requests/ActivityRequest.php` | Validasi bersama: normalisasi tanggal, jarak, RPE, sesi, dan total durasi manual |
| `app/Http/Requests/ManualActivityRequest.php` | Aturan penyimpanan manual |
| `app/Http/Requests/RecordActivityRequest.php` | Aturan penyimpanan hasil Record |
| `app/Http/Requests/UpdateActivityRequest.php` | Otorisasi dan aturan update catatan |
| `app/Http/Requests/UpdateSessionStatusRequest.php` | Otorisasi dan aturan status sesi `terlewat`/`diubah` |
| `resources/views/log/edit.blade.php` | Halaman ubah catatan tanpa input metode/pemilik |
| `tests/Feature/VeloaLogTest.php` | 18 tes fitur VLO-006 |
| `docs/laporan/09-sprint3-veloa-log-vlo-006.md` | Laporan ini |
| `docs/screenshots/sprint-3/veloa-log/*.png` | Sembilan screenshot E2E (rincian di bagian I) |

### Diubah

| File | Perubahan |
|---|---|
| `app/Http/Controllers/LogController.php` | Implementasi index, simpan manual, simpan Record, edit, update, hapus, status sesi, dan penanganan kegagalan |
| `app/Models/SesiLatihan.php` | Tambah relasi `catatanAktivitas`, konstanta `STATUS_DITANDAI_LOG`, `getMilikPengguna`, dan `perbaruiStatus` |
| `routes/web.php` | Tambah tujuh route Veloa Log di middleware `auth` |
| `resources/views/log/index.blade.php` | Halaman Log penuh: formulir manual, Record, riwayat, status sesi, error summary |
| `resources/js/app.js` | Implementasi Record: Geolocation, Haversine, filter posisi, timer, pratinjau, fallback, pemulihan |
| `resources/views/dashboard.blade.php` | Perbarui keterangan lingkup fitur yang sudah berjalan |
| `tests/Feature/VeloaTodayTest.php` | Sesuaikan ekspektasi Log dan tambah pemeriksaan route/metode |
| `public/build/manifest.json`, `public/build/assets/*` | Hasil build ulang aset Vite |
| `docs/README.md` | Perbarui daftar laporan, screenshot, dan status pekerjaan |

### Dihapus

Tidak ada file yang dihapus.

---

## E. Model, Query, dan Kepemilikan Data

`CatatanAktivitas` memakai tabel dan kolom aktual tanpa perubahan skema.

```php
public function scopeMilikPengguna(Builder $query, int $id_pengguna): Builder
{
    return $query->where('pengguna_id', $id_pengguna);
}

public static function getByPengguna(int $id_pengguna): Collection
{
    return static::query()
        ->with('sesiLatihan')
        ->milikPengguna($id_pengguna)
        ->orderByDesc('tanggal_aktivitas')
        ->orderByDesc('id_aktivitas')
        ->get();
}

public static function getByIdMilikPengguna(int $id_aktivitas, int $id_pengguna): ?self
{
    return static::query()
        ->with('sesiLatihan')
        ->milikPengguna($id_pengguna)
        ->whereKey($id_aktivitas)
        ->first();
}
```

- Konstanta model: `METODE_MANUAL = 'manual'`, `METODE_RECORD = 'record'`, `RPE_MIN = 0`, `RPE_MAX = 10`, `RPE_SKALA = 'CR-10'`, `DURASI_MAKS_DETIK = 4294967295`, `DURASI_MAKS_MENIT = 71582788`.
- `durasiTerformat()` menampilkan `X jam Y menit Z detik` bila ≥ 1 jam, atau `Y menit Z detik` untuk durasi lebih pendek.
- `SesiLatihan::scopeMilikPengguna()` memeriksa **target dan asesmen** pada rencana berasal dari pengguna yang sama; `getMilikPengguna()` mengurutkan sesi terbaru untuk pilihan formulir; `dimilikiOleh()` dipakai ulang untuk validasi sesi terkait.
- Validasi `sesi_id` memeriksa kepemilikan melalui `SesiLatihan::milikPengguna()` dan menolak sesi yang sudah memiliki `CatatanAktivitas` lain. Saat update, catatan yang sedang diubah dikecualikan dari pemeriksaan duplikat, sehingga sesi yang sama tetap boleh dipertahankan.
- Batas integritas tambahan tetap dijaga database melalui `UNIQUE(sesi_id)`; kegagalan constraint saat menyimpan ditangani sebagai kegagalan simpan tanpa menghapus data lama.

---

## F. Controller, Route, dan Alur Navigasi

Seluruh route berada dalam middleware `auth`.

| Method | URI | Name | Handler |
|---|---|---|---|
| GET | `/catat-aktivitas` | `log.index` | `LogController@index` |
| POST | `/catat-aktivitas` | `log.store` | `LogController@storeManual` |
| POST | `/catat-aktivitas/record` | `log.store-record` | `LogController@storeRecord` |
| GET | `/catat-aktivitas/{id_aktivitas}/ubah` | `log.edit` | `LogController@edit` |
| PUT | `/catat-aktivitas/{id_aktivitas}` | `log.update` | `LogController@update` |
| DELETE | `/catat-aktivitas/{id_aktivitas}` | `log.destroy` | `LogController@destroy` |
| PATCH | `/catat-aktivitas/sesi/{id_sesi}/status` | `log.session-status` | `LogController@updateSessionStatus` |

`php artisan route:list --except-vendor` menampilkan **28 route aplikasi**, tujuh di antaranya route Veloa Log di atas.

Aturan `LogController::index()` untuk parameter `?sesi`:

| Kondisi | Respons |
|---|---|
| `?sesi` tidak ada atau kosong | Halaman Log normal tanpa sesi terkait |
| `?sesi` tidak valid atau ID tidak ditemukan | `200` dengan pemberitahuan `"Sesi latihan yang akan dicatat tidak ditemukan atau sudah tidak tersedia."` |
| Sesi ditemukan tetapi milik pengguna lain | `403` dengan pesan akses ditolak, tanpa ringkasan sesi |
| Sesi milik pengguna | `200`, ringkasan sesi terkait, dan formulir memilih sesi tersebut; bila sudah punya catatan, tampil tautan ke halaman ubah |

Alur controller lainnya:

- `storeManual()` dan `storeRecord()` membentuk `CatatanAktivitas` baru dengan `pengguna_id` dari pengguna login, `tanggal_aktivitas` tervalidasi, `jarak_km`, `durasi_detik`, `rpe`, dan metode sesuai endpoint. Setelah sukses, redirect ke `log.index` dengan `?sesi=` bila catatan terhubung ke sesi.
- `edit()` mengambil catatan milik pengguna; catatan pengguna lain atau ID tidak dikenal menghasilkan `404`. Halaman edit hanya menampilkan field yang boleh diubah.
- `update()` memakai `UpdateActivityRequest`; otorisasi request mensyaratkan catatan milik pengguna, sehingga catatan pengguna lain atau ID yang tidak ditemukan gagal dengan `403` sebelum controller dijalankan. Metode dan pemilik tidak diisi ulang dari input.
- `destroy()` mengambil catatan milik pengguna; catatan pengguna lain atau tidak ada menghasilkan `404`. Sesi terkait tidak disentuh.
- `updateSessionStatus()` memakai `UpdateSessionStatusRequest` dan `SesiLatihan::perbaruiStatus()`. Hanya `terlewat`/`diubah` yang valid.
- Operasi simpan, update, dan hapus menangkap `Throwable` di controller dan memanggil `report($e)`; perubahan status ditangani `SesiLatihan::perbaruiStatus()` yang juga menangkap `Throwable`, melaporkan error, dan mengembalikan `false`. Kegagalan menghasilkan redirect dengan error `simpan`, `hapus`, atau `status_sesi`, sedangkan data sebelumnya tetap dipertahankan.

---

## G. View, JavaScript, Validasi, dan Akses Record

### 1. Halaman utama Log

- Bagian atas memuat judul Veloa Log, tautan ke Latihan Hari Ini dan Perjalanan Latihan, alert sukses, ringkasan seluruh error, serta pemberitahuan sesi terkait.
- Formulir manual memakai `method="POST"`, CSRF, `novalidate`, input `datetime-local`, jarak `step="0.01"` `min="0.01"` `max="99999.99"`, dropdown RPE 0–10, durasi menit dan detik tambahan, serta dropdown sesi milik pengguna.
- Bagian Record memiliki kontrol Mulai, Hentikan, dan Batalkan Rekaman; status, timer, jarak sementara, akurasi perkiraan, area pesan, fallback manual, dan `noscript`. Form Record menyimpan `tanggal_aktivitas`, `durasi_detik`, `jarak_km` (readonly), `rpe`, dan `sesi_id`; tidak ada input koordinat.
- Riwayat menampilkan badge metode `Manual`/`Record`, format jarak Indonesia dua desimal, durasi terbaca, `RPE X/10 (CR-10)`, sesi terkait dan statusnya, tautan Ubah, serta form hapus dengan konfirmasi dan `@method('DELETE')`.
- Bagian status sesi menampilkan seluruh sesi milik pengguna; tombol `Tandai terlewat` dan `Tandai diubah` dikirim via `PATCH`, serta status yang sudah tercapai tidak menampilkan tombol yang sama.
- Elemen dinamis Record memakai atribut native `hidden`; pesan memakai `role="alert"` atau `aria-live="polite"`. Ringkasan error dan error field tetap tersedia setelah validasi server gagal.

### 2. JavaScript Record (`resources/js/app.js`)

- Inisialisasi hanya berjalan bila `[data-record-root]` ada. Timezone diambil dari `data-record-timezone` aplikasi (`UTC`), bukan timezone browser.
- Sebelum mulai, `window.isSecureContext === false` ditolak dengan pesan koneksi aman; browser tanpa `navigator.geolocation.watchPosition/clearWatch` ditolak dengan fallback manual.
- Saat mulai, state menjadi `recording`, tanggal diisi waktu lokal aplikasi, timer berjalan, lalu `watchPosition` dipanggil dengan `{ enableHighAccuracy: true, maximumAge: 0, timeout: 15000 }`.
- Setiap posisi harus memiliki `latitude`/`longitude` numerik, finite, dalam rentang valid, dan bukan `(0, 0)`. Posisi pertama menjadi titik awal. Koordinat identik dan timestamp yang tidak maju diabaikan; segmen dengan kecepatan di atas `12.5 m/s` dihitung sebagai lonjakan dan tidak diakumulasi. Jarak segmen dihitung dengan rumus Haversine memakai radius bumi `6371008.8` m.
- Saat berhenti, `clearWatch` dan timer dihentikan, durasi minimal 1 detik dari selisih waktu, jarak dibulatkan ke dua desimal. Hasil dianggap layak bila jarak > 0 dan sedikitnya dua posisi valid diterima; bila tidak, tombol simpan dimatikan dan fallback manual ditampilkan.
- Galat izin (kode 1) dan timeout (kode 3) menghasilkan pesan spesifik; galat lain memakai pesan GPS tidak tersedia. Watch, timer, dan data sementara dibersihkan, status menunjukkan kegagalan, dan fallback manual tersedia.
- Pembatalan meminta konfirmasi; menolak konfirmasi mempertahankan rekaman berjalan, menerima konfirmasi membuang hasil. `pagehide` juga membersihkan watch dan timer.
- Bila halaman dimuat ulang dengan input Record lama yang valid, `pulihkanHasilRecordSebelumnya()` memulihkan pratinjau dan tombol simpan; bila nilai lama tidak valid, state direset. Ini memungkinkan pengguna memperbaiki RPE yang ditolak server tanpa merekam ulang.
- Seluruh koordinat hanya ada di memori browser selama perekaman; server hanya menerima jarak, durasi, waktu, RPE, dan sesi opsional.

### 3. Halaman ubah

`resources/views/log/edit.blade.php` menampilkan ringkasan catatan, badge metode, sesi terkait, lalu formulir `PUT` untuk tanggal, jarak, RPE, durasi, dan sesi. Tidak ada input `metode_pencatatan` atau `pengguna_id`; catatan menjelaskan bahwa metode awal dipertahankan. Pilihan sesi menandai sesi yang sudah dipakai catatan lain.

---

## H. Hasil Pengujian

### 1. Pengujian otomatis

```
php artisan test --compact
{"tool":"phpunit","result":"passed","tests":121,"passed":121,"assertions":1007,"duration_ms":2787}
```

- Baseline: 103 tes / 585 assertion. Hasil akhir: **121 tes / 1.007 assertion**.
- Test terarah VLO-006 dan Veloa Today: **29 tes lulus, 576 assertion**.
- `tests/Feature/VeloaLogTest.php`: **18 tes baru**.
- Cakupan `VeloaLogTest`:
  - guest ditolak dan diarahkan ke login pada seluruh tujuh route Log (index, edit, store, store-record, update, destroy, status) tanpa mengubah data;
  - riwayat hanya milik pengguna, urutan terbaru lebih dahulu, field lengkap, format angka/durasi, dan tidak membocorkan catatan pengguna lain;
  - simpan manual dengan sesi dan normalisasi `2026-12-25T06:15` menjadi `2026-12-25 06:15:00`;
  - simpan Record dengan durasi detik dan metode `record`;
  - batas RPE 0 dan 10, durasi 1 detik, jarak 0,01 km, aktivitas tanpa sesi;
  - validasi manual/Record untuk tanggal, metode, jarak, RPE, durasi, dan sesi, termasuk nilai desimal/negatif/terlalu besar;
  - sesi harus milik pengguna, valid, dan belum memiliki catatan; sesi bebas dapat dipakai;
  - pengguna lain tidak dapat edit (`404`), update (`403`), hapus (`404`), atau mengubah status sesi (`403`), dan data pemilik tetap;
  - halaman edit menampilkan catatan milik sendiri tanpa input metode/pemilik;
  - update mempertahankan metode/pemilik, dapat mempertahankan/mengganti/melepas sesi, dan mempertahankan data lama saat validasi gagal;
  - kegagalan simpan manual/Record, update, hapus, dan status mempertahankan data lama serta input;
  - pemilik dapat menghapus catatan tanpa menghapus sesi;
  - status sesi hanya dapat diubah ke `terlewat`/`diubah`; nilai lain ditolak;
  - query model: filter pemilik, urutan, `getByIdMilikPengguna`, `durasiTerformat`, relasi, dan scope `SesiLatihan`.
- `VeloaTodayTest` tetap mencakup Today, termasuk ekspektasi Log yang sekarang menguji formulir lengkap, tautan sesi, metode, validasi, serta penolakan akses pengguna lain.

### 2. Pemeriksaan lain

| Pemeriksaan | Hasil |
|---|---|
| `php -l` pada file PHP yang dibuat/diubah | Lulus |
| Laravel Pint terarah pada file PHP yang dibuat/diubah | Lulus |
| `php artisan view:cache` dan `view:clear` | Berhasil, tidak ada error kompilasi Blade |
| `php artisan route:list --except-vendor` | 28 route aplikasi; 7 route Log terdaftar dengan metode yang benar |
| `node --check resources/js/app.js` | Lulus |
| `npm run build` | Lulus; `manifest.json` menghasilkan `app-Bb2TO8J0.css` dan `app-ClxeyZen.js` |
| E2E Chrome headless (CDP) | **51 cek lulus**, **0 exception JavaScript**, 2 dialog konfirmasi (ditolak lalu diterima) |
| Viewport E2E | Desktop 1440 px dan mobile 390 px tanpa horizontal overflow halaman |

### 3. Skenario E2E browser

E2E memakai server sementara `http://127.0.0.1:8123`, SQLite sementara, Chrome remote debugging port `9223`, serta mock Geolocation/Date; bukan GPS nyata dan bukan database produksi. Skenario yang dijalankan:

1. Login, buka Veloa Log, pastikan riwayat kosong dan elemen status Record tersembunyi secara native.
2. Kirim formulir manual kosong, periksa ringkasan error, field `aria-invalid`, dan tidak ada catatan dibuat.
3. Pilih sesi 1, simpan catatan manual, periksa riwayat (jarak, durasi, RPE, metode) dan sesi ditandai sudah memiliki catatan.
4. Mulai Record pada sesi 2, verifikasi opsi `watchPosition`, dua posisi valid menghasilkan jarak 1,00 km dan akurasi ±12 m, pratinjau/tombol simpan aktif, lalu `clearWatch` saat berhenti.
5. Kirim Record tanpa RPE, pastikan server menolak, pratinjau serta nilai jarak/durasi/tanggal lama dipulihkan, lalu simpan berhasil sebagai catatan kedua.
6. Simulasikan izin lokasi ditolak, pastikan pesan, fallback manual, dan kontrol pulih; uji dialog batal ditolak (rekaman bertahan) dan diterima (data sementara dibuang).
7. Tandai sesi 3 sebagai `terlewat`, verifikasi badge dan tombol.
8. Akses sesi pengguna lain ditolak dan detail sesi tidak bocor; daftar catatan tetap hanya milik pengguna login.
9. Periksa halaman Log mobile 390 px tanpa horizontal overflow.

Verifikasi isi SQLite sementara setelah E2E:

- Catatan 1: pengguna 1, sesi 1, `2026-12-25 06:30:00`, 5.25 km, 1815 detik, RPE 6, `manual`.
- Catatan 2: pengguna 1, sesi 2, `2026-12-25 07:00:00`, 1 km, 120 detik, RPE 7, `record`.
- Status sesi: sesi 1 `terencana`, sesi 2 `selesai`, sesi 3 `terlewat`, sesi 4 `terencana`.

---

## I. Bukti Screenshot

Seluruh screenshot tersimpan di `docs/screenshots/sprint-3/veloa-log/` dan diambil dari server lokal dengan database SQLite sementara serta mock lokasi.

![Halaman Log kosong dengan sesi terkait](../screenshots/sprint-3/veloa-log/01-log-kosong-dengan-sesi.png)

*Gambar 1. Halaman `Catat Aktivitas` awal: sesi terkait, formulir manual, Record, riwayat kosong `0 catatan`, dan status sesi.*

![Validasi formulir manual](../screenshots/sprint-3/veloa-log/02-validasi-manual.png)

*Gambar 2. Validasi server formulir manual menampilkan ringkasan error, pesan per field, dan `aria-invalid`; tidak ada catatan tersimpan.*

![Catatan manual tersimpan](../screenshots/sprint-3/veloa-log/03-manual-tersimpan.png)

*Gambar 3. Setelah simpan manual: riwayat menampilkan 5,25 km, durasi 30 menit 15 detik, RPE 6/10 (CR-10), dan metode Manual; sesi terkait ditandai sudah memiliki catatan.*

![Pratinjau Record](../screenshots/sprint-3/veloa-log/04-record-pratinjau.png)

*Gambar 4. Pratinjau hasil Record: jarak 1,00 km, durasi 120 detik (2 menit 0 detik), pilihan RPE, dan sesi 2 sebelum disimpan.*

![Validasi Record dan pemulihan pratinjau](../screenshots/sprint-3/veloa-log/05-validasi-record-dan-pemulihan.png)

*Gambar 5. Server menolak Record tanpa RPE; pratinjau dan nilai jarak, durasi, serta tanggal lama dipulihkan agar pengguna dapat memperbaiki input.*

![Record tersimpan](../screenshots/sprint-3/veloa-log/06-record-tersimpan.png)

*Gambar 6. Riwayat setelah Record tersimpan: dua catatan dengan urutan terbaru lebih dahulu, menampilkan Record 1,00 km, durasi, RPE 7, dan tautan ubah/hapus.*

![Izin lokasi ditolak](../screenshots/sprint-3/veloa-log/07-record-izin-ditolak.png)

*Gambar 7. Izin lokasi ditolak: status Record menjelaskan kegagalan, pesan izin tampil, dan fallback pencatatan manual tersedia.*

![Status sesi ditandai terlewat](../screenshots/sprint-3/veloa-log/08-status-sesi-terlewat.png)

*Gambar 8. Sesi 3 berhasil ditandai `Terlewat`; tombol `Tandai terlewat` hilang dan tombol `Tandai diubah` tetap tersedia.*

![Halaman Log mobile](../screenshots/sprint-3/veloa-log/09-log-mobile.png)

*Gambar 9. Halaman Log pada viewport mobile 390 px tanpa horizontal overflow.*

---

## J. Review Kesesuaian SRS, Riset, dan Keterbatasan

### 1. Kesesuaian implementasi

| No | Kebutuhan / batasan | Implementasi | Status |
|---:|---|---|---|
| 1 | Catat aktivitas manual | Form tanggal/waktu, jarak, durasi, RPE, sesi opsional; validasi server | Sesuai |
| 2 | Catat aktivitas dengan Record | Geolocation browser, Haversine, kontrol mulai/henti/batal, pratinjau, fallback | Sesuai |
| 3 | RPE manual skala CR-10 0–10 | Dropdown 0–10 di manual, Record, dan edit; validasi integer 0–10 | Sesuai |
| 4 | Jarak dan durasi tervalidasi | Aturan server dan pembatasan input; durasi disimpan dalam detik | Sesuai |
| 5 | Riwayat aktivitas pengguna | Query pemilik, urutan terbaru, field lengkap, empty state | Sesuai |
| 6 | Ubah dan hapus catatan | Hanya pemilik; metode/pemilik tetap; sesi tidak ikut terhapus | Sesuai |
| 7 | Kepemilikan sesi dan catatan | Scope rantai target/asesmen; `403`/`404` untuk nonpemilik; data tidak bocor | Sesuai |
| 8 | Status sesi | Hanya `terlewat`/`diubah`; `selesai` tidak otomatis; kegagalan mempertahankan status | Sesuai |
| 9 | Pesan kegagalan jelas | Error per field, ringkasan error, pesan simpan/hapus/status, fallback manual | Sesuai |
| 10 | Tidak mengubah skema, dependency, atau data produksi | Tidak ada migration, perubahan skema, kolom, tabel, relasi database, atau dependency baru; produksi hanya dibaca | Sesuai |

### 2. Dasar literatur dan bukti komunitas

Riset pendukung dihimpun untuk memastikan keputusan desain tidak menjanjikan akurasi yang tidak dapat dibuktikan:

| Sumber | Temuan yang relevan |
|---|---|
| Haddad et al. (2017), [DOI `10.3389/fnins.2017.00612`](https://doi.org/10.3389/fnins.2017.00612), *Session-RPE Method for Training Load Monitoring: Validity, Ecological Usefulness, and Influencing Factors* | Review 36 studi mendukung validitas dan reliabilitas session-RPE; nilai dipengaruhi banyak faktor dan dapat digunakan sendiri atau bersama data heart rate |
| Lopes, Pereira, & Silva (2022), [DOI `10.3390/ijerph192114439`](https://doi.org/10.3390/ijerph192114439) | Review metodologis RPE/CR-10 menekankan penggunaan skala asli, instruksi yang jelas, dan proses anchoring; RPE idealnya dilaporkan saat atau segera setelah latihan |
| Arney et al. (2019), [DOI `10.1123/ijspp.2018-0637`](https://doi.org/10.1123/ijspp.2018-0637) | Perbandingan CR-10 dan Borg 6–20: korelasi `r = .90`, angka absolut berbeda tetapi estimasi dapat dipertukarkan; korelasi dengan cadangan heart rate `r = .76` (CR-10) dan `.69` (6–20) |
| Benson et al. (2015), [DOI `10.1080/02640414.2014.994659`](https://doi.org/10.1080/02640414.2014.994659) | Aplikasi GPS ponsel dapat underestimasi jarak lintasan yang diketahui (2,4 km) dengan variasi antar-trial hingga sekitar 3%; berguna sebagai alternatif yang mudah diakses, tetapi bukan pengukur tepat |
| Pobiruchin et al. (2017), [DOI `10.2196/mhealth.6395`](https://doi.org/10.2196/mhealth.6395), *Accuracy and Adoption of Wearable Technology Used by Active Citizens: A Marathon Event Field Study* | 898 survei pra-lomba dan 262 pasca-lomba; sekitar 75% peserta memakai wearable; dari 977 perangkat yang tercatat, 44,7% merupakan sport watch GPS dan 18,5% ponsel dengan aplikasi. Pada half-marathon, MAE ponsel+aplikasi 0,35 km (1,7%) vs sport watch GPS 0,12 km (0,6%) |
| Gilgen-Ammann et al. (2020), [DOI `10.2196/17118`](https://doi.org/10.2196/17118) | Delapan jam olahraga: MAPE 3,2–6,1%, error dapat mencapai underestimasi hingga 9%, lebih buruk di area urban/hutan dan saat lari; 6 dari 8 jam justru overestimate di lintasan |
| Bauer (2013), [DOI `10.1145/2536853.2536893`](https://doi.org/10.1145/2536853.2536893), *On the (In-)Accuracy of GPS Measures of Smartphones: A Study of Running Tracking Applications* | Sembilan aplikasi lari Android populer diuji pada satu ponsel yang sama dan lintasan 1 km; hasil pengukuran GPS berbeda-beda antar-aplikasi |
| Davis & Gruber (2019), [DOI `10.1136/bmjsem-2019-000613`](https://doi.org/10.1136/bmjsem-2019-000613) | Pembahasan kuantifikasi paparan lari dan keterbatasan data latihan/diary serta wearable untuk memantau risiko cedera |
| Garcia & Bazett-Jones (2022), [DOI `10.1123/ijspp.2021-0563`](https://doi.org/10.1123/ijspp.2021-0563) | 22 pelari lintas alam remaja: jarak self-report vs GPS berkorelasi `r = .76` dengan selisih rerata `-0,8 km` (95% `-6,3` hingga `+4,8 km`); self-report cenderung melebih-lebihkan jarak dan durasi |
| MDN, [*Using the Geolocation API*](https://developer.mozilla.org/en-US/docs/Web/API/Geolocation_API/Using_the_Geolocation_API) | Panduan izin, `watchPosition`/`clearWatch`, opsi `enableHighAccuracy`/`timeout`/`maximumAge`, error, dan kebutuhan secure context yang dipakai implementasi Record |

Bukti komunitas yang dapat diverifikasi:

- Ulasan pengguna [*Zombies, Run!* di Google Play](https://play.google.com/store/apps/details?hl=en_US&id=com.sixtostart.zombiesrunclient) (2019) melaporkan 1 mil di lintasan hanya tercatat 0,16 mil; ulasan lain memuji tracking GPS sebagai nilai tambah.
- Garmin Forums, [“Phoenix 7 measuring wrong distance while using running function”](https://forums.garmin.com/apps-software/mobile-apps-web/f/garmin-connect-mobile-andriod/389617/phoenix-7-measuring-wrong-distance-while-using-running-function/1852929) (2024): pelari melaporkan 44 km saat finis maraton; balasan menjelaskan pengaruh lingkungan GPS dan kalibrasi stride/accelerometer.
- Garmin Forums, [“Incorrect running distance”](https://forums.garmin.com/sports-fitness/running-multisport/f/accessories-sensors/405682/incorrect-running-distance/1907736) (2025): rute 10 km rutin tercatat 10,6 km, sekitar 60 m per kilometer.
- Garmin Forums, [“Overestimate distance ofr outside activitieso”](https://forums.garmin.com/sports-fitness/running-multisport/f/forerunner-955-series/425753/overestimate-distance-ofr-outside-activitieso/1989428) (2025): rute 8 mil tercatat 10 mil (≥10%); balasan menyebut UltraTrac, tutupan pohon, dan bangunan tinggi.
- Garmin Forums, [“Incorrect distance — Forerunner 245 Series”](https://forums.garmin.com/sports-fitness/running-multisport/f/forerunner-245-series/250258/incorrect-distance/1191888) (2021): lari 12,5 km tercatat 14 km.
- Laporan forum bersifat anekdot dan bukan estimasi prevalensi, tetapi menunjukkan bahwa selisih besar dapat terjadi dan diperlukan koreksi manual serta tampilan error yang jelas.

**Catatan keterbatasan riset:** pencarian langsung thread Reddit `r/Runner5`, `r/running`, `r/Marathon_Training`, dan `r/BeginnersRunning` tidak berhasil (akses JSON Reddit mengembalikan HTTP 403 dan pencarian web tidak mengembalikan URL thread spesifik). Laporan ini tidak mengutip klaim anonim dari Reddit; pola keluhan yang serupa diverifikasi melalui ulasan Google Play dan forum Garmin di atas.

### 3. Keterbatasan dan keputusan yang masih diperlukan

- **Record belum diuji dengan GPS fisik nyata:** E2E memakai mock Geolocation dan Date di Chrome headless. Akurasi lapangan bergantung pada perangkat, browser, sinyal, lingkungan, dan perilaku pengguna; fitur menampilkan disclaimer serta fallback manual, bukan jaminan ketepatan.
- **Filter Record bersifat konservatif:** hanya memeriksa validitas koordinat, duplikat, timestamp, dan kecepatan segmen > 12,5 m/s. Tidak ada smoothing, kalibrasi lintasan, atau deteksi drift lanjutan; segmen yang ditolak dapat membuat jarak sedikit lebih pendek atau sebaliknya bila noise lolos.
- **Record memerlukan secure context:** HTTPS atau localhost dan izin lokasi browser; bila gagal, pengguna harus memakai Manual.
- **RPE dibatasi 0–10:** sesuai kebutuhan aplikasi, nilai bulat 0–10; review CR-10 menyebut nilai di atas 10 dimungkinkan dalam praktik dan memerlukan instruksi/anchoring yang konsisten. Veloa Log bukan instrumen klinis dan tidak boleh dianggap pengganti penilaian pelatih/medis.
- **Satu sesi satu catatan:** pilihan sesi yang sudah terpakai ditolak, kecuali catatan yang sedang diedit; aktivitas mandiri tanpa sesi tetap dapat dicatat berulang.
- **Kode status nonpemilik:** `edit`/`destroy` menghasilkan `404`, sedangkan `update`/`status` menghasilkan `403` melalui otorisasi request. Perbedaan ini tidak membocorkan data, tetapi perlu dipertahankan konsisten bila ada perubahan berikutnya.
- **Metode Record tidak dapat diubah menjadi Manual atau sebaliknya** melalui halaman edit; ini keputusan ruang lingkup untuk menjaga jejak metode asli.
- **Data produksi:** 5 rencana dan 102 sesi yang sudah ada tetap tidak disentuh dan bukan dibuat oleh pekerjaan ini; keputusan pembersihan data tersebut tetap memerlukan persetujuan Product Owner.

---

## K. Verifikasi Database

- Tidak ada migration baru: total **13 migration**, **18 tabel**, **0 trigger**.
- Pemeriksaan read-only MySQL `veloa_web` setelah pekerjaan: **5 pengguna, 5 asesmen, 5 target, 5 rencana, 102 sesi, 0 catatan aktivitas**.
- Semua pengujian otomatis memakai SQLite `:memory:`. E2E dan screenshot memakai SQLite sementara di luar workspace; hasil E2E berisi dua catatan dan status sesi yang sesuai bagian H.
- Jumlah `catatan_aktivitas` di produksi tetap **0** dan tidak ada baris MySQL produksi yang ditambah, diubah, atau dihapus oleh pekerjaan ini.

---

## L. Kesimpulan

Veloa Log (VLO-006) telah diimplementasikan dan diverifikasi: formulir manual dan Record, validasi CR-10/jarak/durasi, riwayat milik pengguna, ubah/hapus, penandaan status sesi, penanganan kegagalan, serta perlindungan kepemilikan di seluruh jalur data. Seluruh **121 tes otomatis (1.007 assertion)** lulus, build aset berhasil, dan **51 cek E2E browser** lulus tanpa exception JavaScript. Tidak ada perubahan skema, dependency, atau data produksi. Keterbatasan utama adalah akurasi GPS dunia nyata yang belum diukur dengan perangkat fisik; karena itu Record diposisikan sebagai perkiraan dengan fallback manual, sedangkan RPE tetap diisi pengguna secara manual.
