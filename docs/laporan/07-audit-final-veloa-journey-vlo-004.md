# Laporan Audit Final — Veloa Journey (VLO-004)

Tanggal audit: 25 Desember 2026

## A. Informasi Environment

| Item | Nilai |
|---|---|
| Aplikasi | Laravel, PHP 8.5 |
| Database aplikasi | MySQL `veloa_web` |
| Database pengujian | SQLite `:memory:` melalui `phpunit.xml` |
| Migration | 13 migration berstatus `Ran` |
| Tabel database | 18 tabel, 0 trigger |
| Route aplikasi | 19 route |
| Route Veloa Journey | 6 route; route `journey.generate` tidak terdaftar |
| Status repository | Direktori kerja bukan repository Git |

Database produksi hanya dibaca untuk verifikasi. Tidak ada perubahan skema, migration, seeder, maupun data produksi dalam audit ini.

## B. Perubahan dan Temuan Implementasi

### 1. Kondisi source code

- Generator rencana spekulatif sudah dihapus seluruhnya dari controller, route, view, konfigurasi, dan test. `POST /perjalanan-latihan/susun` tidak tersedia (404).
- `JourneyController` hanya menjalankan alur VLO-004 sesuai SRS: mengambil asesmen pengguna melalui `AsesmenPengguna::getByPengguna()`, target melalui `TargetLatihan::getByPengguna()`, rencana melalui `RencanaLatihan::getByTargetAndAsesmen()`, lalu sesi melalui `SesiLatihan::getByRencana()`.
- Method SRS yang tersisa: `index`, `filterFaseMinggu`, `calendar`, `editSchedule`, `checkSchedule`, `confirmSchedule`, dan `validateSchedule`.
- `SesiLatihan` menyediakan `getByRencana()`, `getByFaseMinggu()`, `getDataRingkasanMingguan()`, `getById()`, dan `updateJadwal()` dengan transaksi dan rollback.
- `getDataRingkasanMingguan()` hanya menghitung jumlah sesi, total durasi, dan sebaran intensitas dari data aktual. Tidak ada rumus skor atau pembobotan baru.
- `index()` tidak membuat rencana atau sesi. View tidak lagi memuat form, template, pesan error, atau catatan generator.

### 2. Skema database aktual

- `rencana_latihan` memiliki 5 kolom: `id_rencana`, `target_id`, `asesmen_id`, `tanggal_mulai`, `tanggal_selesai`.
- `sesi_latihan` memiliki 14 kolom: `id_sesi`, `rencana_id`, `fase`, `minggu_ke`, `tanggal_sesi`, `waktu_sesi`, `tujuan_sesi`, `durasi_menit`, `intensitas`, `tips_latihan`, `instruksi_pemanasan`, `instruksi_latihan_inti`, `instruksi_pendinginan`, `status_sesi`.
- `status_sesi` memakai ENUM `('terencana', 'selesai', 'terlewat', 'diubah')` dengan default `terencana`.
- Kolom `status_rencana` yang disebut Logic Class SRS tidak ada di database.
- Perbedaan penamaan Logic Class SRS dengan kolom aktual: `id_pengguna` vs `pengguna_id`, `id_target` vs `target_id`, `id_asesmen` vs `asesmen_id`, `id_rencana` vs `rencana_id`, `jarak_target` vs `jarak_target_km`, dan `instruksi_latihan` vs kolom `instruksi_pemanasan`, `instruksi_latihan_inti`, `instruksi_pendinginan`. Perbedaan ini hanya didokumentasikan dan tidak diubah sepihak.

### 3. Data produksi dan data demo

| Data | Jumlah |
|---|---:|
| Pengguna | 5 |
| Asesmen pengguna | 5 |
| Target latihan | 5 |
| Rencana latihan | 0 |
| Sesi latihan | 0 |

- Kelima pengguna sudah memiliki asesmen dan target, tetapi belum memiliki rencana. Tidak ditemukan data yatim, kepemilikan yang tidak cocok, atau akun demo `journey.demo.*@contoh.test`.
- Penyebab halaman Journey tidak menampilkan rencana pada data aktual adalah tidak adanya baris di `rencana_latihan`, bukan karena query gagal mengambil data.
- Laporan awal `06` mencatat bahwa akun demo E2E sementara sudah dibersihkan. Kondisi database saat ini konsisten dengan catatan tersebut: 0 akun demo, 0 rencana, 0 sesi, dan 0 trigger. Pelaksanaan ulang E2E Playwright tidak dilakukan dalam audit ini.

### 4. Temuan screenshot

- `00-rencana-belum-tersedia.png` menampilkan pesan "Target atau data asesmen perlu dilengkapi...". Ini adalah cabang ketika asesmen/target belum lengkap, bukan empty state untuk pengguna yang sudah memiliki asesmen dan target tetapi belum memiliki rencana.
- `01-halaman-perjalanan-latihan.png` menampilkan 2 sesi `Terencana`, 1 `Selesai`, dan 1 `Terlewat`. Pada file screenshot aktual, status `Diubah` belum terlihat di `01`; status tersebut baru terlihat pada `08-kalender-setelah-konfirmasi.png` setelah konfirmasi perubahan jadwal.
- Data pada screenshot adalah data demo E2E sementara, bukan template latihan resmi dan bukan data produksi yang tersisa.
- Angka pada laporan `06` (74 test/321 assertion, 16 test Journey/77 assertion) adalah snapshot historis dan sudah tidak sesuai dengan hasil verifikasi akhir. Status "selesai" pada laporan tersebut kini diberi catatan koreksi yang menunjuk laporan ini.

## C. Tabel Kesesuaian Kebutuhan

| No | Kebutuhan | Sumber | Implementasi aktual | Status | Tindak lanjut |
|---:|---|---|---|---|---|
| 1 | Membaca dan menampilkan rencana pengguna berdasarkan asesmen dan target | SRS VLO-004; Logic Sequence | `index()` menjalankan rantai pengambilan data dan menampilkan hasil | Sesuai | Tidak ada |
| 2 | Menampilkan pesan ketika rencana belum tersedia | SRS VLO-004; Activity Diagram | Empty state tersedia untuk asesmen/target belum lengkap dan rencana belum tersedia; tidak membuat rencana otomatis | Sesuai | Tidak ada |
| 3 | Menampilkan fase dan minggu serta filter fase/minggu | SRS VLO-004 | `getByFaseMinggu()` dan `filterFaseMinggu()` menggunakan data sesi aktual | Sesuai | Tidak ada |
| 4 | Ringkasan mingguan | SRS VLO-004 | Jumlah sesi, total durasi, dan sebaran intensitas dihitung dari data aktual; tanpa skor berbobot | Sesuai | Rumus skor hanya ditambahkan jika PO memintanya |
| 5 | Kalender dan status sesi | SRS VLO-004 | Sesi dikelompokkan berdasarkan tanggal; empat status ENUM didukung | Sesuai | Tidak ada |
| 6 | Ubah jadwal sesi | SRS VLO-004 | Validasi format, cek kepemilikan, konfirmasi/pembatalan, transaksi dan rollback tersedia | Sesuai SRS | Batasan tambahan tanggal harus diputuskan PO |
| 7 | Penyusunan rencana berdasarkan fase dan minggu | Sprint 2 | Tidak diimplementasikan; route dan UI generator sudah dihapus | Gap / belum selesai | Menunggu aturan resmi PO dan keputusan alur SRS |
| 8 | Ketentuan tanggal rencana/sesi dan validasi pembentukan rencana | SRS bagian ketentuan data | `tanggal_mulai`/`tanggal_selesai` tersedia, tetapi alur pembentukan belum ada sehingga validasi pembentukan tidak dapat diuji | Gap | Aturan validasi harus ditetapkan PO; skema/SRS tidak diubah sepihak |

## D. File yang Diperiksa dan Diubah

### Diubah atau dibuat dalam pekerjaan audit

| File | Tindakan | Keterangan |
|---|---|---|
| `app/Http/Controllers/JourneyController.php` | Diubah | Menghapus method, helper, import, dan konstanta generator; menyisakan alur VLO-004 |
| `resources/views/journey/index.blade.php` | Diubah | Menghapus form, template, error, dan catatan generator |
| `routes/web.php` | Diubah | Menghapus route `journey.generate` |
| `tests/Feature/VeloaJourneyTest.php` | Diubah | Menambah regresi agar tidak ada form/route/rencana otomatis dan `POST /perjalanan-latihan/susun` menghasilkan 404 |
| `config/veloa_journey.php` | Dihapus | Berisi template/aturan generator spekulatif |
| `tests/Feature/VeloaJourneyPlanGenerationTest.php` | Dihapus | Test untuk generator yang tidak memiliki dasar aturan resmi |
| `docs/laporan/06-sprint2-veloa-journey.md` | Diubah | Ditambahkan catatan koreksi status dan tautan ke laporan audit final; isi historis dipertahankan |
| `docs/laporan/07-audit-final-veloa-journey-vlo-004.md` | Dibuat | Laporan audit final ini |

### Diperiksa tanpa diubah

- Model: `app/Models/AsesmenPengguna.php`, `TargetLatihan.php`, `RencanaLatihan.php`, `SesiLatihan.php`.
- Skema: `database/migrations/2026_01_02_000005_create_rencana_latihan_table.php` dan `database/migrations/2026_01_02_000006_create_sesi_latihan_table.php`.
- Data awal: `database/seeders/DatabaseSeeder.php` (kosong) dan `database/factories/UserFactory.php` (tidak membuat rencana/sesi).
- Konfigurasi test: `phpunit.xml`.
- Bukti dan laporan: `docs/laporan/06-sprint2-veloa-journey.md`, `docs/screenshots/sprint-2/veloa-journey/00-rencana-belum-tersedia.png`, `01-halaman-perjalanan-latihan.png`, `08-kalender-setelah-konfirmasi.png`.
- Dokumen acuan: SRS VLO-004 dan `Veloa_Perencanaan Sprint dan Review.docx`.

## E. Hasil Pengujian

| Pemeriksaan | Hasil |
|---|---|
| `php artisan test --compact` | 90 test lulus, 420 assertion, 0 gagal |
| `tests/Feature/VeloaJourneyTest.php` | 18 test lulus, 89 assertion |
| `tests/Feature/VeloaConnectivityTest.php` | 6 test lulus, 39 assertion |
| Laravel Pint untuk file yang diubah | Lulus |
| Test generator | 0 test; file test generator sudah dihapus |
| Pemeriksaan database MySQL | 5 pengguna, 5 asesmen, 5 target, 0 rencana, 0 sesi; 13 migration `Ran`; 18 tabel; 0 trigger |
| Isolasi test | `phpunit.xml` memakai SQLite `:memory:`; data produksi tidak tersentuh |

Laporan `06` mencatat 74 test/321 assertion dan 16 test Journey/77 assertion. Angka tersebut adalah snapshot sebelum perubahan akhir dan bukan hasil verifikasi terkini. Pengujian ulang E2E Playwright tidak dijalankan; bukti E2E yang ada berupa laporan awal, screenshot, dan verifikasi bahwa data demo sudah bersih.

## F. Hal yang Perlu Diputuskan Product Owner

1. **Dokumen aturan resmi:** tetapkan dokumen dan versi aturan penyusunan rencana yang disetujui. Tanpa itu generator tetap tidak diaktifkan.
2. **Dasar pemilihan program:** jelaskan bagaimana nilai `pengalaman`, `riwayat_latihan`, `ketersediaan_waktu`, olahraga, target jarak, target waktu, dan tanggal perlombaan dipetakan menjadi fase, minggu, serta sesi. Jangan menggunakan inferensi bebas dari data tersebut.
3. **Struktur program:** tetapkan jumlah minggu, nama dan rentang fase, jumlah sesi per minggu, pemilihan hari, hari istirahat, deload/taper, serta aturan peningkatan beban.
4. **Isi setiap sesi:** tetapkan durasi per sesi, skala intensitas/RPE/pace/zona, tujuan sesi, template pemanasan, latihan inti, pendinginan, dan tips. Tentukan juga kolom mana yang wajib dan mana yang boleh kosong.
5. **Syarat data minimum:** tentukan kelengkapan asesmen dan target yang wajib ada sebelum rencana boleh dibentuk, termasuk penanganan nilai kosong atau tidak valid.
6. **Aturan tanggal:** tetapkan jarak minimum persiapan terhadap tanggal perlombaan, penanganan tanggal perlombaan yang sudah lewat, batas awal/akhir rencana, serta validasi tanggal sesi terhadap periode rencana.
7. **Batasan ubah jadwal:** SRS saat ini hanya mengatur validasi format. Tentukan apakah sesi boleh dipindahkan ke luar periode rencana, melewati tanggal perlombaan, atau ke tanggal yang sudah lewat.
8. **Alur dan kontrak API pembentukan rencana:** SRS dan Activity Diagram saat ini hanya memuat pengambilan, penampilan, filter, kalender, dan perubahan jadwal. Jika pembentukan rencana akan dibuat, tetapkan pemicunya, route/HTTP method, kapan dijalankan, dan persetujuan perubahan SRS.
9. **Idempotensi dan reassessment:** tetapkan perilaku jika rencana sudah ada, jika pengguna mengganti target, atau jika asesmen diperbarui; apakah rencana lama dipertahankan, diganti, atau diarsipkan.
10. **Sinkronisasi skema/SRS:** putuskan apakah `status_rencana` dan perbedaan nama atribut pada SRS akan diselaraskan melalui perubahan SRS atau migration. Jangan mengubah salah satunya tanpa persetujuan.
11. **Rumus ringkasan:** konfirmasi apakah ringkasan mingguan cukup berupa jumlah sesi, total durasi, dan sebaran intensitas, atau PO menginginkan skor berbobot tambahan.

## G. Kesimpulan dan Status Akhir

**Status akhir: Sebagian selesai.**

Alur pengambilan dan penampilan rencana, filter fase/minggu, ringkasan mingguan, kalender/status sesi, serta perubahan jadwal sudah berjalan, teruji, dan tidak mengubah data produksi. Sebaliknya, kebutuhan Sprint 2 untuk menyusun rencana berdasarkan fase dan minggu belum dapat dinyatakan selesai karena tidak ada aturan bisnis resmi yang disetujui, tidak ada alur pembentukan rencana dalam SRS, dan skema memiliki ketidaksesuaian yang belum diputuskan.

Generator spekulatif sudah dihentikan dan dihapus. Implementasi pembentukan rencana hanya boleh dilanjutkan setelah Product Owner memberikan keputusan pada bagian F dan persetujuan perubahan SRS/alur yang diperlukan diberikan.
