# Aturan PO — Veloa Journey dan Katalog Template Latihan (VLO-004)

**Status dokumen:** DRAFT usulan aturan produk; belum disahkan.  
**Versi:** 0.1-usulan  
**Tanggal analisis:** 25 Desember 2026  
**Pemilik aturan:** Product Owner Veloa  
**Lingkup:** VLO-004 Veloa Journey, khusus pemilihan template dan pemetaan data untuk katalog latihan lari.

## 1. Kedudukan dan Batas Pekerjaan

1. Dokumen ini merangkum aturan PO yang disampaikan langsung untuk tugas VLO-004. Dokumen ini tidak mengklaim tanda tangan, tanggal pengesahan, atau persetujuan yang belum diberikan.
2. Urutan dasar aturan:
   1. aturan PO langsung;
   2. SRS VLO-004 dan skema database aktual;
   3. bukti ilmiah primer untuk prinsip dan risiko;
   4. program praktis RunCulture sebagai sumber struktur jadwal, bukan uji klinis.
3. Pekerjaan ini hanya menyusun dokumentasi katalog. Tidak ada perubahan source code, route, view, migration, model, dependency, seeder, maupun data produksi.
4. Ruang lingkup tidak boleh melebar menjadi asesmen baru, scoring kebugaran, integrasi smartwatch, AI Coach, Veloa Review/Adapt/Progress/Log, tantangan, atau rekomendasi medis.
5. Katalog bukan janji hasil. Template tidak boleh dipasarkan sebagai terbukti mencegah cedera, menjamin selesai lomba, atau menjamin target waktu.

## 2. Aturan Produk Inti

| Kode | Aturan | Konsekuensi |
|---|---|---|
| R-01 | Template disusun hanya untuk olahraga `lari`. | Target `bersepeda` dan `renang` ditolak dengan alasan belum ada template; tidak dibuat template pengganti. |
| R-02 | Hanya empat kandidat yang dikatalogkan. | `RUN-10K-8W-3D`, `RUN-10K-12W-2D`, `RUN-21K-12W-3D`, `RUN-21K-16W-2D`. |
| R-03 | Pemetaan data harus deterministik dan dapat diuji. | Normalisasi teks dan pencocokan dilakukan persis; tidak ada fuzzy matching, koreksi ejaan, atau inferensi makna. |
| R-04 | Riwayat tidak boleh ditafsirkan lebih jauh daripada teks yang tersedia. | Lari 10 km dalam 50 menit tidak otomatis dianggap mudah; `lari rutin` tidak otomatis berarti `lari mudah`. |
| R-05 | Template tidak boleh dipendekkan, dipadatkan, atau kehilangan sesi. | Tanggal yang tidak cukup ditolak; bukan dengan menghapus minggu, minggu ringan, taper, atau lomba. |
| R-06 | Template tidak boleh diubah intensitasnya untuk menyesuaikan pengguna. | Pengguna yang tidak memenuhi syarat ditolak; bukan dengan menurunkan latihan ambang menjadi mudah atau sebaliknya. |
| R-07 | `target_waktu` tidak dipakai untuk menghitung pace, zona, atau durasi sesi. | Tidak ada rumus turunan dari target waktu. Target waktu tetap tersimpan sebagai data Goal, tetapi bukan masukan gerbang template. |
| R-08 | Semua template berstatus `DRAFT`. | Tidak ada template `ACTIVE`; belum ada rencana yang boleh dibentuk dari katalog ini. |
| R-09 | Template tidak menggantikan penilaian medis atau keputusan pelatih. | Konten harus menyampaikan batas bukti dan berhenti jika timbul nyeri atau kondisi yang memburuk. |
| R-10 | Perubahan skema bukan bagian dari pekerjaan ini. | Kolom yang belum tersedia atau bertentangan dilaporkan sebagai blocker/keputusan PO. |

## 3. Pemetaan Data dan Kolom Database

### 3.1 Masukan pengguna

| Aturan | Sumber data aktual | Perlakuan |
|---|---|---|
| Pengalaman | `asesmen_pengguna.pengalaman` | Teks dinormalisasi lalu dicocokkan dengan pola bulan/tahun. |
| Riwayat latihan | `asesmen_pengguna.riwayat_latihan` | Harus cocok dengan satu format kanonik; tidak ada koreksi ketik. |
| Ketersediaan waktu | `asesmen_pengguna.ketersediaan_waktu` | Menghasilkan jumlah hari dan kapasitas menit per sesi yang tersedia. |
| Olahraga | `target_latihan.olahraga` | Harus sama persis dengan `lari`. |
| Jarak target | `target_latihan.jarak_target_km` | Harus sama persis dengan jarak template; tidak ada toleransi. |
| Tanggal perlombaan | `target_latihan.tanggal_perlombaan` | Menjadi jangkar seluruh tanggal sesi. |
| Target waktu | `target_latihan.target_waktu` | Tidak dipakai untuk pemilihan, durasi, pace, atau zona. |

### 3.2 Rencana latihan

| Kolom `rencana_latihan` | Nilai dari katalog | Catatan |
|---|---|---|
| `target_id` | target pengguna yang cocok | Wajib milik pengguna yang sama. |
| `asesmen_id` | asesmen pengguna yang cocok | Wajib milik pengguna yang sama. |
| `tanggal_mulai` | tanggal sesi paling awal | Dihitung dari offset sesi pertama. |
| `tanggal_selesai` | `tanggal_perlombaan` | Bukan tanggal sesi terakhir ditambah satu hari. |

Kolom `status_rencana` yang disebut SRS tidak ada pada tabel aktual. Dokumen ini tidak menambahkannya.

### 3.3 Sesi latihan

| Kolom `sesi_latihan` | Nilai katalog | Aturan |
|---|---|---|
| `rencana_id` | ID rencana hasil insert | Relasi wajib. |
| `fase` | nama fase pada `weeks` | Panjang ≤ 30 karakter. |
| `minggu_ke` | nomor minggu | Tidak boleh ada minggu yang hilang. |
| `tanggal_sesi` | `tanggal_perlombaan + day_offset` | Tanggal kalender; tidak ada kompresi. |
| `waktu_sesi` | `NULL` | Sumber tidak menentukan jam mulai. |
| `tujuan_sesi` | `objective` | Panjang ≤ 255 karakter. |
| `durasi_menit` | `duration_minutes` | Bilangan bulat positif; sesi lomba belum dapat diisi. |
| `intensitas` | `intensity` | Salah satu label terkendali; semua ≤ 30 karakter. |
| `tips_latihan` | `instructions.tips` | Boleh NULL bila kelak tidak tersedia. |
| `instruksi_pemanasan` | `instructions.pemanasan` | Boleh NULL; bukan alasan mengarang instruksi. |
| `instruksi_latihan_inti` | `instructions.latihan_inti` | Wajib terisi. |
| `instruksi_pendinginan` | `instructions.pendinginan` | Boleh NULL. |
| `status_sesi` | default `terencana` | Tidak diubah untuk sesi baru. |

Semua rencana dan sesi harus disimpan dalam satu transaksi; kegagalan satu sesi membatalkan seluruh rencana. Pembentukan ulang tidak boleh mengganti atau menggandakan rencana lama secara otomatis. Kontrak HTTP, ownership, idempotensi, dan penanganan reassessment tetap memerlukan keputusan serta sinkronisasi SRS.

## 4. Normalisasi dan Parser Deterministik

Normalisasi hanya melakukan: Unicode NFKC, trim, merapatkan whitespace berulang menjadi satu spasi, dan mengubah ke huruf kecil. Tidak ada koreksi salah ketik, penambahan kata, pengubahan urutan, penerjemahan, atau konversi satuan.

### 4.1 Pengalaman

Pola:

```regex
^([1-9][0-9]*)\s*(bulan|tahun)$
```

- `3 bulan` valid; `24 bulan` valid; `2 tahun` valid.
- `6 bula` ditolak, bukan diperbaiki menjadi `6 bulan`.
- `0 bulan`, `3 bln`, atau teks lain ditolak.
- Tahun dikonversi ke bulan hanya untuk metadata; angka asli disimpan sebagai asal.

### 4.2 Ketersediaan waktu

Pola:

```regex
^([1-7])\s*hari\s+per\s?minggu\s+([1-9][0-9]*)\s+menit$
```

- `2 hari perminggu 45 menit` dan `2 hari per minggu 45 menit` sama-sama valid.
- Menghasilkan `days_available` dan `minutes_per_session`.
- `minutes_per_session` ditafsirkan sebagai kapasitas per sesi yang tersedia, bukan total seluruh minggu. Penafsiran ini adalah keputusan katalog dan menunggu konfirmasi PO.

### 4.3 Riwayat latihan

Hanya satu kalimat kanonik yang diterima:

```text
lari mudah rutin <F> kali seminggu; total <D> km per minggu; total <W> menit per minggu; sesi terpanjang <L> km dalam <M> menit
```

Contoh valid:

```text
lari mudah rutin 2 kali seminggu; total 9 km per minggu; total 60 menit per minggu; sesi terpanjang 5 km dalam 35 menit
```

Pola:

```regex
^lari\s+mudah\s+rutin\s+([1-7])\s+kali\s+seminggu;\s+total\s+([1-9][0-9]*)\s+km\s+per\s+minggu;\s+total\s+([1-9][0-9]*)\s+menit\s+per\s+minggu;\s+sesi\s+terpanjang\s+([0-9]+(?:\.[0-9]+)?)\s+km\s+dalam\s+([1-9][0-9]*)\s+menit$
```

Nilai yang diperoleh: `frequency_per_week`, `weekly_distance_km`, `weekly_minutes`, `longest_run_km`, `longest_run_minutes`.

Aturan:

1. Kata `mudah` wajib eksplisit. Tidak boleh disimpulkan dari jarak atau waktu.
2. Semua komponen wajib ada agar tidak ada perkalian atau asumsi volume mingguan.
3. `1 jam` tidak dikonversi menjadi `60 menit`; format yang diminta adalah menit.
4. Salah ketik seperti `ruti`, `permingu`, atau urutan berbeda ditolak.
5. Template 10K memerlukan minimal dua kali seminggu; template 21K mengikuti syarat masing-masing di tabel 4.4.

### 4.4 Ambang kelayakan per template

| Template | Hari tersedia minimal | Menit tersedia per sesi minimal | Frekuensi riwayat minimal | Ambang riwayat lain |
|---|---:|---:|---:|---|
| `RUN-10K-8W-3D` | 3 | 65 | 2 | sesi terpanjang ≥ 5 km dan ≥ 35 menit; semua teks harus lolos pola 4.3 |
| `RUN-10K-12W-2D` | 2 | 65 | 2 | sesi terpanjang ≥ 5 km dan ≥ 35 menit; semua teks harus lolos pola 4.3 |
| `RUN-21K-12W-3D` | 3 | 113 | 3 | total mingguan 170–190 menit dan sesi terpanjang ≥ 90 menit |
| `RUN-21K-16W-2D` | 3\* | 93 | 2 | total jarak mingguan ≥ 15 km dan sesi terpanjang ≥ 10 km |

\* Template dilabeli dua hari per minggu oleh sumber, tetapi pekan lomba pada katalog memiliki Selasa, shakeout Jumat, dan lomba Sabtu. Sampai PO memutuskan representasi sesi opsional, seluruh 3 sesi dihitung wajib sehingga hari tersedia minimal 3.

Catatan sumber dan adaptasi:

- 10K: sumber mensyaratkan sudah berlari 2–3 kali seminggu selama beberapa minggu, mampu 5 km, dan mudah 35–40 menit. Ambang 35 menit memakai batas bawah sumber; data harus membuktikan `mudah` secara eksplisit.
- 21K 12 minggu: sumber menyebut sekitar 170–190 menit per minggu dan familiar dengan lari mudah 90 menit. Ambang atas 190 diterapkan persis sesuai sumber. Rentang kilometer sekitar 27 km dan lari terpanjang sekitar 13 km tidak dijadikan ambang karena sumber memakai kata “about” untuk konteks tersebut.
- 21K 16 minggu: sumber menyebut sekitar 15 km per minggu dan lari terpanjang sekitar 10 km. Ambang bawah 15 km dan 10 km adalah pembacaan konservatif atas angka sumber, bukan ukuran klinis.
- Semua ambang adalah gerbang produk untuk memilih rencana, bukan diagnosis kebugaran.

## 5. Pencocokan Target dan Tanggal

### 5.1 Olahraga dan jarak

1. Olahraga harus tepat `lari`.
2. Jarak target harus sama persis setelah dibandingkan sebagai nilai desimal dua angka di belakang koma. Tidak ada toleransi.
3. Template 10K memakai `target_distance_km = 10.0`; template half memakai `21.1` karena jarak half marathon pada sumber adalah 21,1 km.
4. Target aktual `21.00` tidak sama dengan `21.10`. Katalog tidak memperbaikinya secara diam-diam. Bila PO ingin menganggap 21,00 sebagai 21,1, aturan perubahan harus tertulis dan diuji ulang.
5. Target 10K tidak boleh memakai template half, dan target 21,1 tidak boleh memakai template 10K.

### 5.2 Tanggal

- Acuan tanggal adalah `tanggal_perlombaan`.
- `tanggal_sesi = tanggal_perlombaan + day_offset`, dengan offset negatif untuk hari-hari sebelum lomba dan `0` untuk lomba.
- Hari seperti Selasa, Kamis, Sabtu, atau Minggu adalah hari contoh sumber. Setelan tanggal pengguna dapat menggeser nama hari kalender, tetapi offset dan jarak antarsesi tetap.
- Tanggal sesi pertama tidak boleh sudah lewat pada tanggal evaluasi. Untuk evaluasi ini tanggal acuan adalah **25 Desember 2026**.
- Jangan memadatkan jadwal, menghapus pekan, atau mengubah tanggal lomba.
- `tanggal_mulai` = tanggal sesi paling awal; `tanggal_selesai` = tanggal perlombaan.

| Template | Sesi pertama (offset) | Hari minimal dari tanggal evaluasi ke lomba |
|---|---:|---:|
| `RUN-10K-8W-3D` | −53 hari | 53 hari |
| `RUN-10K-12W-2D` | −80 hari | 80 hari |
| `RUN-21K-12W-3D` | −82 hari | 82 hari |
| `RUN-21K-16W-2D` | −109 hari | 109 hari |

## 6. Durasi, Intensitas, dan Instruksi

### 6.1 Durasi

- Sumber RunCulture menampilkan jarak dan waktu contoh untuk pelari contoh. Waktu dapat berubah sesuai pace pengguna; jarak tetap.
- Tugas katalog mewajibkan durasi sesi. Karena itu angka menit sumber dipakai sebagai durasi tetap sesi, dan jarak sumber disimpan sebagai `source_example_distance_km` yang bersifat contoh. Ini adalah **adaptasi internal**, bukan pernyataan bahwa semua pengguna akan menempuh jarak yang sama dalam menit tersebut.
- Panjang sesi terpanjang yang diketahui: 65 menit untuk kedua template 10K, 113 menit untuk 21K 12 minggu, dan 93 menit untuk 21K 16 minggu.
- Durasi sesi lomba **tidak tersedia di sumber**. Nilainya `null`, bukan diisi dari `target_waktu`, `jarak target`, rata-rata, atau durasi sesi latihan lain.
- `sesi_latihan.durasi_menit` aktual adalah `SMALLINT NOT NULL`. Sesi lomba yang durasinya tidak diketahui tidak boleh dipersistensi ke skema saat ini tanpa keputusan perubahan aturan atau skema.

### 6.2 Kosakata intensitas

Label ini adalah klasifikasi internal katalog agar muat pada `VARCHAR(30)`, bukan nama resmi sumber.

| Label | Definisi operasional |
|---|---|
| `Mudah` | Dapat berbicara dalam kalimat penuh; usaha percakapan. |
| `Mudah + strides` | Terutama mudah, ditutup beberapa akselerasi rileks sekitar 100 m; bukan sprint. |
| `Ambang` | Nyaman tetapi berat; dapat berbicara dalam kalimat pendek; usaha sama pada setiap repetisi. |
| `Fartlek cepat` | Lari mudah dengan repetisi singkat brisk yang kuat tetapi terkendali. |
| `Mudah + akhir lebih cepat` | Lari panjang terutama mudah dengan blok akhir setingkat pace maraton contoh, sedikit lebih cepat daripada mudah. |
| `Mudah + pickup` | Lari mudah dengan pickup singkat terkendali dan pemulihan mudah. |
| `Uji/lomba` | Sesi uji kemampuan atau lomba dengan usaha terkendali. |

Tidak ada label yang dihitung dari `target_waktu` atau memakai zona HR individual.

### 6.3 Instruksi sesi

Setiap sesi pada JSON memiliki `instructions.pemanasan`, `instructions.latihan_inti`, `instructions.pendinginan`, dan `instructions.tips`. Pemanasan/pendinginan boleh `null` jika sumber tidak memuat struktur terpisah; latihan inti tidak boleh kosong. Sesi lomba tetap memiliki latihan inti, tetapi durasinya belum tersedia.

## 7. Status dan Gerbang Aktivasi

| Status | Arti | Boleh membentuk rencana? |
|---|---|---|
| `DRAFT` | Konten belum lengkap atau belum direview/disetujui. | Tidak |
| `REVIEWED` | Review sesuai peran selesai; persetujuan produk belum tentu ada. | Tidak |
| `APPROVED` | Disetujui sesuai tata kelola template. | Belum tentu |
| `ACTIVE` | Disetujui dan boleh dipakai; semua blocker telah ditutup. | Ya, jika gerbang input lolos |

Keempat kandidat berstatus `DRAFT`, `activation_ready = false`, dan tidak boleh ada yang berstatus `ACTIVE`. Blocker global saat ini:

1. durasi sesi lomba belum dapat ditetapkan dan bertentangan dengan `durasi_menit NOT NULL`;
2. angka durasi tetap adalah adaptasi internal dari contoh pelari sumber dan belum direview;
3. belum ada review profesional dan persetujuan template spesifik oleh PO;
4. aturan opsional shakeout, data riwayat kanonik, serta toleransi 21,0/21,1 belum diputuskan PO;
5. aturan pemilihan ketika lebih dari satu template cocok (misalnya 10K 8 minggu dan 10K 12 minggu) belum ditetapkan, sehingga sistem tidak boleh memilih otomatis.

## 8. Simulasi Lima Profil Aktual

Simulasi ini read-only pada data aktual 25 Desember 2026: 5 pengguna, 5 asesmen, 5 target, 0 rencana, 0 sesi. Nama dan email tidak dipakai; profil diberi nomor P1–P5.

### 8.1 Hasil parsing

| Profil | Pengalaman | Riwayat latihan | Ketersediaan | Olahraga / jarak / lomba |
|---|---|---|---|---|
| P1 | `3 bulan` → valid, 3 bulan | `latihan rutin 10km` → tolak: bukan pola kanonik, tanpa `mudah`, frekuensi/volume tidak lengkap | `2 hari perminggu 45 menit` → valid, 2 hari, 45 menit | `lari` / 21.00 km / 2027-01-31 |
| P2 | `3 bulan` → valid, 3 bulan | `latihan 3 minggu sekali` → tolak: bukan frekuensi mingguan; tidak ada bukti mudah | `2 hari perminggu 45 menit` → valid, 2 hari, 45 menit | `lari` / 10.00 km / 2027-01-31 |
| P3 | `6 bula` → tolak: ejaan tidak persis | `lari rutin 3 kali minggu, dengan jarak 15km dalam waktu 1 jam` → tolak: tanpa `mudah`, bukan pola kanonik, `1 jam` tidak dikonversi | `3 hari perminggu 45 menit` → valid, 3 hari, 45 menit | `lari` / 21.00 km / 2027-02-10 |
| P4 | `3 bulan` → valid, 3 bulan | `lari ruti 2 kali seminggu, dengan jarak 10 km dengan waktu 50 menit` → tolak: `ruti` dan bukan pola kanonik | `2 hari perminggu 50 menit` → valid, 2 hari, 50 menit | `lari` / 10.00 km / 2027-02-28 |
| P5 | `6 bulan` → valid, 6 bulan | `lari rutin 3 kali seminggu, jarak 10 km dengan waktu 50 menit` → tolak: tanpa `mudah`, bukan pola kanonik | `3 hari perminggu 55 menit` → valid, 3 hari, 55 menit | `lari` / 10.00 km / 2027-02-28 |

`target_waktu` kelima profil tidak dipakai untuk menilai kesesuaian. Waktu lari 50 menit pada riwayat P4/P5 juga tidak dianggap bukti lari mudah.

### 8.2 Evaluasi kandidat yang cocok

| Profil | Template | Jarak | Hari | Menit | Riwayat | Tanggal sesi pertama | Hasil |
|---|---|---|---|---|---|---|---|
| P2 | `RUN-10K-8W-3D` | cocok | gagal 2 < 3 | gagal 45 < 65 | gagal | 2026-12-09, sudah lewat | Tidak eligible |
| P2 | `RUN-10K-12W-2D` | cocok | lolos 2 ≥ 2 | gagal 45 < 65 | gagal | 2026-11-12, sudah lewat | Tidak eligible |
| P4 | `RUN-10K-8W-3D` | cocok | gagal 2 < 3 | gagal 50 < 65 | gagal | 2027-01-06, belum lewat | Tidak eligible |
| P4 | `RUN-10K-12W-2D` | cocok | lolos 2 ≥ 2 | gagal 50 < 65 | gagal | 2026-12-10, sudah lewat | Tidak eligible |
| P5 | `RUN-10K-8W-3D` | cocok | lolos 3 ≥ 3 | gagal 55 < 65 | gagal | 2027-01-06, belum lewat | Tidak eligible |
| P5 | `RUN-10K-12W-2D` | cocok | lolos 3 ≥ 2 | gagal 55 < 65 | gagal | 2026-12-10, sudah lewat | Tidak eligible |

P1 dan P3 tidak memiliki kandidat karena target 21,00 km tidak sama persis dengan 21,10 km; kedua template 10K juga tidak cocok jaraknya. Selain itu P1 hanya tersedia 2 hari dan P3 memiliki pengalaman serta riwayat yang tidak valid. Bahkan jika PO kelak menerima 21,00 sebagai 21,10, seluruh kandidat half akan tetap gagal pada tanggal mulai yang sudah lewat dan/atau kapasitas serta riwayat.

### 8.3 Kesimpulan simulasi

- **0 dari 5 profil** eligible untuk sedikitnya satu template.
- P1, P2, P3, P4, dan P5 semuanya ditolak; tidak boleh ada rencana atau sesi yang dibuat.
- Semua template juga belum `ACTIVE`, sehingga tidak ada rencana yang boleh dibuat meskipun suatu profil lolos gerbang input.
- Tidak ada data produksi yang diubah; jumlah rencana dan sesi tetap 0.

## 9. Keputusan yang Masih Diperlukan PO

| Kode | Keputusan | Usulan aman saat ini |
|---|---|---|
| O-01 | Bagaimana menangani durasi sesi lomba yang tidak ada di sumber? | Biarkan `null`; jangan aktifkan template atau ubah skema tanpa persetujuan. |
| O-02 | Apakah durasi tetap dari waktu pelari contoh diterima? | Perlakukan sebagai adaptasi internal yang harus direview; jangan mengklaim berlaku universal. |
| O-03 | Apakah 21,00 km pengguna disamakan dengan 21,10 km? | Tidak pada aturan ini; minta koreksi data atau buat keputusan toleransi tertulis. |
| O-04 | Apakah format riwayat kanonik dan ambang tabel 4.4 disetujui? | Pertahankan aturan ketat; jangan koreksi typo atau menyimpulkan `mudah`. |
| O-05 | Apakah shakeout pekan lomba opsional dan bagaimana menyimpannya tanpa kolom baru? | Saat ini seluruhnya dihitung wajib; putuskan sebelum aktivasi. |
| O-06 | Apakah `X menit` pada ketersediaan berarti per sesi atau total mingguan? | Katalog memakai per sesi; perlu konfirmasi karena SRS tidak merinci. |
| O-07 | Siapa yang memberi review profesional dan menyetujui konten serta hak penggunaan materi turunan? | Katalog tetap DRAFT dan atribusi sumber dipertahankan; jangan klaim validasi atau lisensi yang belum ada. |
| O-08 | Apakah alur pembentukan rencana memakai POST eksplisit dan bagaimana idempotensi saat data berubah? | Belum diimplementasikan; perlu sinkronisasi SRS dan keputusan produk. |
| O-09 | Jika lebih dari satu template memenuhi seluruh gerbang, bagaimana memilih atau menampilkan kandidat (misalnya 10K 8 minggu dan 10K 12 minggu)? | Jangan memilih atau membentuk rencana otomatis; PO perlu menetapkan tie-break atau daftar kandidat yang ditampilkan. |

## 10. Status Akhir

Aturan ini menetapkan cara katalog dibaca, dipetakan ke database, dan diuji secara deterministik. Namun aturan belum mengaktifkan fitur. Status tertinggi yang boleh diberikan kepada keempat template adalah `DRAFT`, dan pembentukan rencana nyata tetap dilarang sampai blocker pada bagian 7 dan 9 diselesaikan.
