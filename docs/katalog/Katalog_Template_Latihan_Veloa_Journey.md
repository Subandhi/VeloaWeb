# Katalog Template Latihan Veloa Journey

**Status katalog:** DRAFT — belum ada template yang disetujui atau aktif  
**Tanggal:** 25 Desember 2026  
**Kode fitur:** VLO-004  
**Dokumen kanonik mesin:** `docs/katalog/katalog_template_veloa.json`  
**Aturan pemetaan:** `docs/keputusan/Aturan_PO_Veloa_Journey.md`

> **Peringatan aktivasi:** keempat template berstatus `DRAFT` dan `activation_ready = false`. Katalog ini tidak boleh dipakai untuk membuat baris `rencana_latihan` atau `sesi_latihan` sebelum blocker durasi sesi lomba dan persetujuan template diselesaikan.

## 1. Ringkasan Template

| Kode | Nama | Jarak target (km) | Minggu | Hari latihan nominal | Hari tersedia wajib | Durasi diketahui maksimum | Durasi lomba | Sesi | Status |
|---|---|---:|---:|---:|---:|---:|---|---:|---|
| `RUN-10K-8W-3D` | Persiapan 10K — 8 minggu, 3 hari | 10,0 | 8 | 3 | 3 | 65 menit | Tidak tersedia | 24 | DRAFT |
| `RUN-10K-12W-2D` | Persiapan 10K — 12 minggu, 2 hari | 10,0 | 12 | 2 | 2 | 65 menit | Tidak tersedia | 24 | DRAFT |
| `RUN-21K-12W-3D` | Persiapan half marathon — 12 minggu, 3 hari | 21,1 | 12 | 3 | 3 | 113 menit | Tidak tersedia | 36 | DRAFT |
| `RUN-21K-16W-2D` | Persiapan half marathon — 16 minggu, 2 hari | 21,1 | 16 | 2 | 3\* | 93 menit | Tidak tersedia | 33 | DRAFT |

\* Sumber melabeli rencana ini 2 hari per minggu. Pekan lomba tetap memuat Selasa, shakeout Jumat, dan lomba Sabtu. Karena belum ada representasi sesi opsional pada skema, katalog menghitung ketiganya sebagai sesi wajib. Lihat keputusan O-05.

Total sesi katalog: **117**. Semua status template `DRAFT`, `professional_validation = belum_ada`, `po_template_approval = belum_ada`, dan `activation_ready = false`.

## 2. Batas dan Cara Membaca Katalog

1. Sumber struktur adalah halaman RunCulture 10K [S7] dan half marathon [S8]. Program adalah panduan praktis, bukan uji klinis. Hal Higdon [S9][S10] hanya pembanding dan tidak menjadi jadwal kanonik.
2. Nama fase `Dasar`, `Pengembangan`, dan `Taper` adalah pengelompokan internal katalog; sumber tidak memberi nama fase tersebut secara eksplisit.
3. Hari pada tabel adalah hari contoh sumber. Tanggal sesi dihitung dari `tanggal_perlombaan + day_offset`; hari kalender dapat berbeda bila perlombaan pengguna bukan hari yang sama dengan contoh.
4. Lambang `′` berarti menit dan `″` berarti detik. `—` pada komponen instruksi berarti `NULL`, bukan teks kosong.
5. Angka kilometer dalam tanda kurung adalah **`source_example_distance_km`**, yaitu jarak pelari contoh pada sumber, bukan target jarak pengguna. Waktu adalah acuan utama sesi. Jangan menghitung pace dari `target_waktu`.
6. Jam mulai tidak ditetapkan (`waktu_sesi = NULL`).
7. Tidak boleh menghapus minggu ringan, taper, strides, atau mengganti intensitas agar cocok dengan pengguna.
8. JSON adalah kanonik untuk teks instruksi yang sudah diekspansi per sesi. Tabel mingguan memakai kode blueprint; aturan lengkap setiap blueprint ada di bagian 3.

### 2.1 Arti kode blueprint

| Kode | Blueprint | Intensitas terkendali |
|---|---|---|
| `MD` | Lari mudah | `Mudah` |
| `MS` | Lari mudah dengan strides | `Mudah + strides` |
| `LP` | Lari panjang mudah | `Mudah` |
| `PL` | Lari panjang berpenutup lebih cepat | `Mudah + akhir lebih cepat` |
| `AR` | Latihan ambang berulang | `Ambang` |
| `AB` | Lari ambang berkelanjutan | `Ambang` |
| `FC` | Fartlek cepat | `Fartlek cepat` |
| `PS` | Pickup singkat dalam lari mudah | `Mudah + pickup` |
| `SH` | Shakeout | `Mudah + strides` |
| `UJI` | Sesi uji atau lomba | `Uji/lomba` |

## 3. Pola Instruksi Lengkap

Nilai dalam kurung kurawal diisi dari tabel jadwal atau JSON. Teks ini adalah parafrase terkendali dari panduan usaha sumber, bukan kutipan verbatim.

| Kode | Pemanasan | Latihan inti | Pendinginan | Tips dan aturan usaha |
|---|---|---|---|---|
| `MD` | — | Lari mudah selama `{durasi}` menit dengan usaha percakapan; mulai dan akhiri dengan sangat ringan. Contoh volume sumber `{jarak}` km; waktu adalah acuan utama. | — | Jaga kemampuan berbicara dalam kalimat penuh. Jangan mengejar jarak contoh atau menambah blok cepat. |
| `MS` | — | Lari mudah selama `{durasi}` menit, lalu akhiri dengan beberapa strides: akselerasi pendek dan rileks sekitar 100 m, bukan sprint. Contoh volume sumber `{jarak}` km. | — | Strides adalah satu-satunya bagian lebih cepat. Jangan menambah blok cepat lain atau mengubahnya menjadi sprint. |
| `SH` | — | Shakeout: lari sangat mudah selama `{durasi}` menit dan akhiri dengan beberapa strides pendek sekitar 100 m yang rileks. Contoh volume sumber `{jarak}` km. | — | Jangan menjadikan shakeout sebagai uji kebugaran atau menambah sesi berat. |
| `LP` | — | Lari panjang mudah selama `{durasi}` menit dengan usaha percakapan; mulai dan akhiri dengan sangat ringan. Contoh volume sumber `{jarak}` km. | — | Fokus pada durasi dan usaha mudah. Jangan memindahkan sesi yang terlewat atau menambah jarak untuk mengejar ketertinggalan. |
| `PL` | `{awal}` menit lari mudah. | `{akhir}` menit terakhir pada pace maraton contoh, sedikit lebih cepat daripada mudah; jaga usaha tetap terkendali. | — | Blok akhir bukan sprint dan bukan target waktu pengguna. Pertahankan usaha mudah sampai bagian penutup. |
| `AR` | `{awal}` menit lari mudah. | Lakukan `{N}` repetisi `{kerja}` menit pada usaha ambang; setiap repetisi diikuti `{istirahat}` jogging mudah. | `{akhir}` menit lari mudah. | Usaha ambang nyaman tetapi berat dan masih memungkinkan kalimat pendek; jaga usaha serupa tiap repetisi. Jika napas terlalu berat atau belum pulih, lakukan seluruh sesi dengan mudah untuk durasi total yang sama. |
| `AB` | `{awal}` menit lari mudah. | Lari berkelanjutan selama `{utama}` menit pada usaha ambang. | `{akhir}` menit lari mudah. | Jaga usaha ambang terkendali, bukan sprint. Jika terlalu berat, lakukan seluruh sesi dengan mudah untuk durasi total yang sama. |
| `FC` | `{awal}` menit lari mudah. | Lakukan `{N}` repetisi 1 menit brisk yang kuat tetapi terkendali; setiap repetisi diikuti `{istirahat}` lari mudah. | `{akhir}` menit lari mudah. | Brisk bukan sprint. Kembalikan usaha ke mudah pada tiap pemulihan; bila terlalu berat, lakukan seluruh sesi dengan mudah. |
| `PS` | `{awal}` menit lari mudah. | Lakukan `{N}` repetisi 1 menit pickup terkendali; setiap repetisi diikuti `{istirahat}` lari mudah. | `{akhir}` menit lari mudah. | Pickup lebih singkat daripada latihan ambang dan bukan sprint. Jangan mengejar target waktu pengguna. |
| `UJI` | — | 10K: selesaikan 10K terus-menerus sebagai sesi uji atau lomba sesuai kemampuan dan kondisi hari itu. Half: selesaikan half marathon 21,1 km sebagai sesi uji atau lomba secara terkendali. Durasi sesi belum dapat ditetapkan. | — | Gunakan usaha terkendali yang dikenal dari latihan. Jangan memakai `target_waktu` untuk menghitung pace atau zona. Rencana tidak menjamin waktu atau kesiapan lomba. Untuk half, mulai terkendali dan jangan mengikuti pelari lebih cepat di awal. |

Catatan durasi: pada sesi `AR`, `FC`, dan `PS`, jumlah komponen dapat berada 0,5 menit di bawah total yang ditampilkan sumber karena sumber membulatkan total ke menit bulat. `duration_minutes` memakai total yang ditampilkan sumber, yaitu bilangan bulat positif.

## 4. Ringkasan Gerbang Kelayakan

Berlaku untuk semua template:

- olahraga tepat `lari`;
- jarak target sama persis tanpa toleransi;
- normalisasi hanya NFKC, trim, rapatkan spasi, lowercase; tanpa koreksi ketik;
- pengalaman harus cocok `^([1-9][0-9]*)\s*(bulan|tahun)$`;
- ketersediaan harus cocok `^([1-7])\s*hari\s+per\s?minggu\s+([1-9][0-9]*)\s+menit$`;
- riwayat harus memenuhi kalimat kanonik pada bagian 4.3 dokumen aturan PO; kata `mudah` wajib eksplisit dan semua komponen harus ada;
- `target_waktu` tidak digunakan;
- tanggal sesi pertama tidak boleh sudah lewat pada tanggal evaluasi 25 Desember 2026;
- durasi sesi lomba yang belum diketahui adalah blocker global.

| Template | Jarak persis | Riwayat minimal | Hari tersedia | Menit tersedia/sesi | Offset sesi pertama |
|---|---:|---|---:|---:|---:|
| `RUN-10K-8W-3D` | 10,0 km | frekuensi ≥ 2/minggu; lari terpanjang ≥ 5 km dan ≥ 35 menit; mudah eksplisit | 3 | 65 | −53 hari |
| `RUN-10K-12W-2D` | 10,0 km | sama dengan 10K 8 minggu | 2 | 65 | −80 hari |
| `RUN-21K-12W-3D` | 21,1 km | frekuensi ≥ 3/minggu; total mingguan 170–190 menit; lari terpanjang ≥ 90 menit; mudah eksplisit | 3 | 113 | −82 hari |
| `RUN-21K-16W-2D` | 21,1 km | frekuensi ≥ 2/minggu; total jarak mingguan ≥ 15 km; lari terpanjang ≥ 10 km; mudah eksplisit | 3\* | 93 | −109 hari |

\* Termasuk shakeout pekan lomba. Ambang ini adalah aturan produk, bukan diagnosis. Lihat Aturan PO bagian 4–5 untuk dasar dan keputusan yang masih terbuka.

---

## 5. `RUN-10K-8W-3D` — Persiapan 10K 8 Minggu, 3 Hari

- **Status:** `DRAFT`; `activation_ready = false`.
- **Sumber utama:** [S7]; dukungan konteks: [S1], [S3], [S4].
- **Fase internal:** Dasar minggu 1–3; Pengembangan minggu 4–6; Taper minggu 7–8.
- **Hari contoh sumber:** Selasa, Kamis, Sabtu; pekan 8 Jumat shakeout.
- **Sesi:** 24; durasi diketahui 20–65 menit; lari panjang terjadwal hingga 9,0 km contoh.
- **Catatan sumber:** semua sesi mudah; strides mulai Kamis minggu 4; pekan 7 dikurangi; pekan 8 hanya Selasa mudah, Jumat shakeout, Sabtu 10K. Sasaran sumber adalah menyelesaikan 10K, bukan target finis.

| Minggu | Fase | Sesi (hari · kode · durasi/inti; contoh jarak) |
|---:|---|---|
| 1 | Dasar | Sel · MD 20′ mudah (2,7 km)<br>Kam · MD 20′ mudah (2,7 km)<br>Sab · LP 42′ panjang mudah (5,6 km) |
| 2 | Dasar | Sel · MD 23′ mudah (3,1 km)<br>Kam · MD 23′ mudah (3,1 km)<br>Sab · LP 48′ panjang mudah (6,4 km) |
| 3 | Dasar | Sel · MD 26′ mudah (3,4 km)<br>Kam · MD 26′ mudah (3,4 km)<br>Sab · LP 53′ panjang mudah (7,1 km) |
| 4 | Pengembangan | Sel · MD 28′ mudah (3,8 km)<br>Kam · MS 29′ mudah + strides (3,8 km)<br>Sab · LP 59′ panjang mudah (7,9 km) |
| 5 | Pengembangan | Sel · MD 30′ mudah (4,2 km)<br>Kam · MS 31′ mudah + strides (4,2 km)<br>Sab · LP 63′ panjang mudah (8,7 km) |
| 6 | Pengembangan | Sel · MD 35′ mudah (4,8 km)<br>Kam · MS 36′ mudah + strides (4,8 km)<br>Sab · LP 65′ panjang mudah (9,0 km) |
| 7 | Taper | Sel · MD 32′ mudah (4,5 km)<br>Kam · MS 32′ mudah + strides (4,5 km)<br>Sab · LP 45′ panjang mudah (6,3 km) |
| 8 | Taper | Sel · MD 38′ mudah (5,3 km)<br>Jum · SH 20′ shakeout + strides (3,0 km)<br>Sab · UJI lomba/uji (10,0 km; durasi belum tersedia) |

**Blocker khusus:** durasi sesi `UJI` Sabtu minggu 8 tidak tersedia. Shakeout Jumat disebut sumber dapat dimatikan, tetapi katalog memperlakukannya sebagai sesi wajib sampai PO memutuskan. `sessions_per_week` sumber = 3 dan hari tersedia wajib = 3.

## 6. `RUN-10K-12W-2D` — Persiapan 10K 12 Minggu, 2 Hari

- **Status:** `DRAFT`; `activation_ready = false`.
- **Sumber utama:** [S7]; dukungan konteks: [S1], [S3], [S4].
- **Fase internal:** Dasar minggu 1–3; Pengembangan minggu 4–10; Taper minggu 11–12.
- **Hari contoh sumber:** Rabu, Sabtu; pekan 12 hanya Jumat shakeout dan Sabtu 10K.
- **Sesi:** 24; durasi diketahui 20–65 menit; lari panjang terjadwal hingga 9,0 km contoh.
- **Catatan sumber:** semua sesi mudah; strides mulai Rabu minggu 4; minggu 5 mengulang minggu 4; minggu 7–10 memakai durasi terjadwal yang sama; minggu 11 dikurangi; tidak ada sesi Rabu pada minggu 12.

| Minggu | Fase | Sesi (hari · kode · durasi/inti; contoh jarak) |
|---:|---|---|
| 1 | Dasar | Rab · MD 24′ mudah (3,3 km)<br>Sab · LP 43′ panjang mudah (5,8 km) |
| 2 | Dasar | Rab · MD 30′ mudah (4,0 km)<br>Sab · LP 49′ panjang mudah (6,5 km) |
| 3 | Dasar | Rab · MD 36′ mudah (4,8 km)<br>Sab · LP 54′ panjang mudah (7,3 km) |
| 4 | Pengembangan | Rab · MS 42′ mudah + strides (5,5 km)<br>Sab · LP 60′ panjang mudah (8,0 km) |
| 5 | Pengembangan | Rab · MS 42′ mudah + strides (5,5 km)<br>Sab · LP 60′ panjang mudah (8,0 km) |
| 6 | Pengembangan | Rab · MS 46′ mudah + strides (6,2 km)<br>Sab · LP 64′ panjang mudah (8,8 km) |
| 7 | Pengembangan | Rab · MS 49′ mudah + strides (6,7 km)<br>Sab · LP 65′ panjang mudah (9,0 km) |
| 8 | Pengembangan | Rab · MS 50′ mudah + strides (6,7 km)<br>Sab · LP 65′ panjang mudah (9,0 km) |
| 9 | Pengembangan | Rab · MS 50′ mudah + strides (6,7 km)<br>Sab · LP 65′ panjang mudah (9,0 km) |
| 10 | Pengembangan | Rab · MS 49′ mudah + strides (6,7 km)<br>Sab · LP 65′ panjang mudah (9,0 km) |
| 11 | Taper | Rab · MS 40′ mudah + strides (5,7 km)<br>Sab · LP 44′ panjang mudah (6,3 km) |
| 12 | Taper | Jum · SH 20′ shakeout + strides (3,0 km)<br>Sab · UJI lomba/uji (10,0 km; durasi belum tersedia) |

**Blocker khusus:** durasi sesi `UJI` Sabtu minggu 12 tidak tersedia. `sessions_per_week` = 2 dan hari tersedia wajib = 2 karena minggu 12 hanya memiliki dua sesi. Shakeout tetap tercantum dan belum berstatus opsional dalam skema.

## 7. `RUN-21K-12W-3D` — Persiapan Half Marathon 12 Minggu, 3 Hari

- **Status:** `DRAFT`; `activation_ready = false`.
- **Sumber utama:** [S8]; dukungan konteks: [S1], [S2], [S3], [S4].
- **Fase internal:** Dasar minggu 1–2; Pengembangan minggu 3–10; Taper minggu 11–12.
- **Hari contoh sumber:** Selasa, Kamis, Minggu; pekan 12 Selasa pickup, Sabtu shakeout, Minggu lomba.
- **Sesi:** 36; durasi diketahui 37–113 menit; lari panjang terjadwal hingga 17,0 km contoh.
- **Catatan sumber:** tiga hari per minggu, sekitar 170–190 menit per minggu dan familiar dengan lari mudah 90 menit; minggu 5 ringan; Selasa mulai intensitas ambang/fartlek pada minggu 3; taper minggu 11–12. Halaman sumber menyebut kebutuhan sesi hari kerja hingga sekitar 80 menit, tetapi tabel aktual memuat sesi mudah Kamis minggu 10 selama 81 menit; gerbang kapasitas memakai angka jadwal.

| Minggu | Fase | Sesi (hari · kode · durasi/inti; contoh jarak) |
|---:|---|---|
| 1 | Dasar | Sel · MD 43′ mudah (6,4 km)<br>Kam · MD 43′ mudah (6,4 km)<br>Min · LP 98′ panjang mudah (14,3 km) |
| 2 | Dasar | Sel · MD 52′ mudah (7,6 km)<br>Kam · MD 52′ mudah (7,6 km)<br>Min · LP 99′ panjang mudah (14,5 km) |
| 3 | Pengembangan | Sel · AR 47′: 20′ mudah + 3×4′ ambang (jeda 1′ mudah) + 12′ mudah<br>Kam · MS 66′ mudah + strides (9,5 km)<br>Min · PL 107′: 85′ mudah + 22′ akhir lebih cepat |
| 4 | Pengembangan | Sel · AB 64′: 37′ mudah + 12′ ambang + 15′ mudah<br>Kam · MS 66′ mudah + strides (9,5 km)<br>Min · LP 99′ panjang mudah (14,5 km) |
| 5 | Pengembangan | Sel · MS 52′ mudah + strides (7,5 km)<br>Kam · MD 51′ mudah (7,5 km)<br>Min · LP 76′ panjang mudah (11,1 km) |
| 6 | Pengembangan | Sel · AR 60′: 24′ mudah + 5×3′ ambang (jeda 1′30″ mudah) + 13′30″ mudah<br>Kam · MS 66′ mudah + strides (9,8 km)<br>Min · LP 113′ panjang mudah (17,0 km) |
| 7 | Pengembangan | Sel · AR 64′: 32′ mudah + 3×5′ ambang (jeda 1′ mudah) + 14′ mudah<br>Kam · MS 66′ mudah + strides (9,8 km)<br>Min · LP 96′ panjang mudah (14,5 km) |
| 8 | Pengembangan | Sel · AB 59′: 24′ mudah + 20′ ambang + 15′ mudah<br>Kam · MS 66′ mudah + strides (9,8 km)<br>Min · LP 113′ panjang mudah (17,0 km) |
| 9 | Pengembangan | Sel · AR 74′: 36′ mudah + 4×5′ ambang (jeda 1′ mudah) + 14′ mudah<br>Kam · MS 78′ mudah + strides (11,5 km)<br>Min · LP 85′ panjang mudah (12,8 km) |
| 10 | Pengembangan | Sel · AR 43′: 12′ mudah + 4×5′ ambang (jeda 1′ mudah) + 7′ mudah<br>Kam · MS 81′ mudah + strides (12,0 km)<br>Min · LP 113′ panjang mudah (17,0 km) |
| 11 | Taper | Sel · AR 37′: 14′ mudah + 3×4′ ambang (jeda 1′ mudah) + 8′ mudah<br>Kam · MS 63′ mudah + strides (9,5 km)<br>Min · LP 69′ panjang mudah (10,5 km) |
| 12 | Taper | Sel · PS 49′: 24′ mudah + 4×1′ pickup (jeda 2′ mudah) + 13′ mudah<br>Sab · SH 20′ shakeout + strides (3,0 km)<br>Min · UJI lomba/uji (21,1 km; durasi belum tersedia) |

**Blocker khusus:** durasi sesi `UJI` Minggu minggu 12 tidak tersedia; Kamis minggu 12 adalah istirahat berdasarkan sumber. Jarak target harus 21,1 km persis. Hari tersedia wajib = 3 karena seluruh sesi, termasuk shakeout, saat ini dihitung wajib.

## 8. `RUN-21K-16W-2D` — Persiapan Half Marathon 16 Minggu, 2 Hari

- **Status:** `DRAFT`; `activation_ready = false`.
- **Sumber utama:** [S8]; dukungan konteks: [S1], [S3], [S4].
- **Fase internal:** Dasar minggu 1–5; Pengembangan minggu 6–14; Taper minggu 15–16.
- **Hari contoh sumber:** Selasa, Sabtu; pekan 16 menambah Jumat shakeout.
- **Sesi:** 33; durasi diketahui 35–93 menit; lari panjang terjadwal hingga 14,3 km contoh.
- **Catatan sumber:** dua hari per minggu; minggu 5 dan 9 ringan; latihan lebih terkendali pada Selasa mulai minggu 6; taper minggu 15–16. Sumber memperingatkan lari panjang hanya 14,3 km dan bagian akhir half marathon akan terasa lebih berat; menyarankan tiga hari latihan bila memungkinkan.

| Minggu | Fase | Sesi (hari · kode · durasi/inti; contoh jarak) |
|---:|---|---|
| 1 | Dasar | Sel · MD 35′ mudah (5,1 km)<br>Sab · LP 68′ panjang mudah (9,9 km) |
| 2 | Dasar | Sel · MD 40′ mudah (5,9 km)<br>Sab · LP 72′ panjang mudah (10,6 km) |
| 3 | Dasar | Sel · MS 47′ mudah + strides (6,8 km)<br>Sab · LP 77′ panjang mudah (11,3 km) |
| 4 | Dasar | Sel · MS 53′ mudah + strides (7,6 km)<br>Sab · LP 78′ panjang mudah (11,4 km) |
| 5 | Dasar | Sel · MS 48′ mudah + strides (6,9 km)<br>Sab · LP 55′ panjang mudah (8,0 km) |
| 6 | Pengembangan | Sel · AR 55′: 26′ mudah + 3×4′ ambang (jeda 1′ mudah) + 14′ mudah<br>Sab · PL 82′: 66′ mudah + 16′ akhir lebih cepat |
| 7 | Pengembangan | Sel · FC 62′: 33′ mudah + 6×1′ brisk (jeda 1′30″ mudah) + 13′30″ mudah<br>Sab · LP 91′ panjang mudah (13,7 km) |
| 8 | Pengembangan | Sel · AB 64′: 37′ mudah + 12′ ambang + 15′ mudah<br>Sab · LP 81′ panjang mudah (12,1 km) |
| 9 | Pengembangan | Sel · MS 56′ mudah + strides (8,2 km)<br>Sab · LP 64′ panjang mudah (9,6 km) |
| 10 | Pengembangan | Sel · FC 63′: 32′ mudah + 7×1′ brisk (jeda 1′30″ mudah) + 13′30″ mudah<br>Sab · LP 93′ panjang mudah (14,3 km) |
| 11 | Pengembangan | Sel · AR 65′: 30′ mudah + 6×2′ ambang (jeda 1′30″ mudah) + 13′30″ mudah<br>Sab · LP 79′ panjang mudah (12,1 km) |
| 12 | Pengembangan | Sel · FC 63′: 29′ mudah + 8×1′ brisk (jeda 1′30″ mudah) + 13′30″ mudah<br>Sab · LP 93′ panjang mudah (14,3 km) |
| 13 | Pengembangan | Sel · AR 64′: 35′ mudah + 3×4′ ambang (jeda 1′ mudah) + 14′ mudah<br>Sab · LP 79′ panjang mudah (12,1 km) |
| 14 | Pengembangan | Sel · FC 63′: 29′ mudah + 8×1′ brisk (jeda 1′30″ mudah) + 13′30″ mudah<br>Sab · LP 93′ panjang mudah (14,3 km) |
| 15 | Taper | Sel · FC 52′: 23′ mudah + 6×1′ brisk (jeda 1′30″ mudah) + 13′30″ mudah<br>Sab · LP 57′ panjang mudah (8,9 km) |
| 16 | Taper | Sel · PS 39′: 17′ mudah + 4×1′ pickup (jeda 2′ mudah) + 10′ mudah<br>Jum · SH 20′ shakeout + strides (3,0 km)<br>Sab · UJI lomba/uji (21,1 km; durasi belum tersedia) |

**Blocker khusus:** durasi sesi `UJI` Sabtu minggu 16 tidak tersedia. Template dilabeli 2 hari/minggu, tetapi gerbang hari tersedia memakai 3 karena Selasa, Jumat shakeout, dan Sabtu semuanya dijadwalkan. Sampai PO memutuskan sesi opsional atau menambah dukungan skema, pengguna dengan hanya 2 hari tersedia ditolak.

## 9. Pemetaan ke Database dan Integritas

| Objek database | Sumber katalog | Aturan |
|---|---|---|
| `rencana_latihan.target_id`, `asesmen_id` | Target dan asesmen pengguna | Harus milik pengguna yang sama; satu target dan satu asesmen maksimum satu rencana sesuai UNIQUE. |
| `rencana_latihan.tanggal_mulai` | Sesi paling awal | `tanggal_perlombaan + min(day_offset)`. |
| `rencana_latihan.tanggal_selesai` | `tanggal_perlombaan` | Sama dengan hari lomba. |
| `sesi_latihan.fase` | `weeks[].phase` | Panjang ≤ 30 karakter. |
| `sesi_latihan.minggu_ke` | `weeks[].week` | 1..jumlah minggu, tanpa celah. |
| `sesi_latihan.tanggal_sesi` | `sessions[].day_offset` | Tanggal kalender dihitung dari tanggal lomba. |
| `sesi_latihan.waktu_sesi` | — | `NULL`. |
| `sesi_latihan.tujuan_sesi` | `sessions[].objective` | ≤ 255 karakter. |
| `sesi_latihan.durasi_menit` | `sessions[].duration_minutes` | Bilangan bulat positif; sesi lomba `null` = blocker `NOT NULL`. |
| `sesi_latihan.intensitas` | `sessions[].intensity` | Salah satu dari delapan label; semua ≤ 30 karakter. |
| `sesi_latihan.tips_latihan` | `instructions.tips` | Teks tips. |
| `sesi_latihan.instruksi_pemanasan` | `instructions.pemanasan` | `NULL` bila `—`. |
| `sesi_latihan.instruksi_latihan_inti` | `instructions.latihan_inti` | Wajib berisi. |
| `sesi_latihan.instruksi_pendinginan` | `instructions.pendinginan` | `NULL` bila `—`. |
| `sesi_latihan.status_sesi` | Default aplikasi | `terencana` untuk semua sesi baru. |

Rencana dan seluruh sesinya harus disimpan atomik dalam transaksi; kegagalan satu sesi membatalkan semuanya. Implementasi ini tidak dibuat dalam tugas katalog dan tidak boleh dijalankan sebelum status `ACTIVE`.

## 10. Ringkasan Keputusan Terbuka

1. **O-01:** durasi sesi lomba tidak tersedia; jangan mengarang atau memakai `target_waktu`.
2. **O-02:** waktu sumber adalah contoh pelari; durasi tetap adalah adaptasi internal.
3. **O-03:** target aktual 21,00 km tidak sama dengan 21,10 km; belum ada toleransi.
4. **O-04:** format riwayat kanonik yang ketat dan ambangnya memerlukan persetujuan PO.
5. **O-05:** shakeout pekan lomba dapat dimatikan menurut sumber, tetapi belum ada kolom sesi opsional.
6. **O-06:** arti `X menit` pada ketersediaan perlu dikonfirmasi; katalog memakai per sesi.
7. **O-07:** review profesional, persetujuan template, dan telaah hak penggunaan materi turunan belum ada.
8. **O-08:** alur pembentukan, idempotensi, dan reassessment belum ditetapkan dalam SRS.
9. **O-09:** bila lebih dari satu template cocok (misalnya 10K 8 minggu dan 12 minggu), belum ada aturan pemilihan; jangan pilih otomatis sebelum PO menetapkan tie-break atau daftar kandidat.

## 11. Referensi Sumber

- **[S1]** Boullosa dkk. *Sports*. 2020;8(3):35. DOI:10.3390/sports8030035.
- **[S2]** Festa dkk. *Front Sports Act Living*. 2020;1:70. DOI:10.3389/fspor.2019.00070.
- **[S3]** Fredette dkk. *J Athl Train*. 2022;57(7):650–671. DOI:10.4085/1062-6050-0195.21.
- **[S4]** Haddad dkk. *Front Neurosci*. 2017;11:612. DOI:10.3389/fnins.2017.00612.
- **[S5]** Nuuttila dkk. *Med Sci Sports Exerc*. 2022;54(10):1690–1701. DOI:10.1249/MSS.0000000000002968.
- **[S6]** Bok dkk. *Sports Med*. 2022;52(9):2085–2109. DOI:10.1007/s40279-022-01690-3.
- **[S7]** RunCulture. *10K Training Plan: 8 or 12 Weeks, 3 or 2 Days a Week*. Diperbarui 7 November 2026. https://runculture.com/plan/10k/
- **[S8]** RunCulture. *Half Marathon Training Plan: 12 Weeks, 3 Days a Week (Free)*. Diperbarui 3 November 2026. https://runculture.com/plan/half-marathon/
- **[S9]** Hal Higdon. *Novice 10K Training Program*. https://www.halhigdon.com/training-programs/10k-training/novice-10k/
- **[S10]** Hal Higdon. *Novice 1 Half Marathon Training Program*. https://www.halhigdon.com/training-programs/half-marathon-training/novice-1-half-marathon/

Semua URL diakses 25 Desember 2026. Uraian bukti dan batas akses S6 ada pada `docs/katalog/Laporan_Riset_Template_Latihan_Veloa.md`.
