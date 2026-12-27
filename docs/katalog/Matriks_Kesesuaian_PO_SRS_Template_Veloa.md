# Matriks Kesesuaian PO, SRS, Template, Database, dan Pengujian — Veloa Journey

**Fitur:** VLO-004 Veloa Journey  
**Tanggal evaluasi:** 25 Desember 2026  
**Status katalog:** DRAFT — tidak ada template aktif  
**Dokumen terkait:** `Aturan_PO_Veloa_Journey.md`, `Katalog_Template_Latihan_Veloa_Journey.md`, `Laporan_Riset_Template_Latihan_Veloa.md`, `katalog_template_veloa.json`

Dokumen ini adalah analisis kesesuaian dan orakel pengujian, bukan implementasi fitur pembentukan rencana. Tidak ada source code, route, migration, dependency, atau data produksi yang diubah.

## 1. Dasar dan Cara Membaca Status

Urutan bukti yang dipakai:

1. **Aturan PO inline** untuk keputusan produk: gerbang kelayakan, parsing ketat, tanggal, durasi/intensitas, status, dan larangan perubahan di luar lingkup.
2. **SRS dan audit aktual** untuk kebutuhan, kolom database, route, dan batas fitur yang sudah ada.
3. **Bukti ilmiah dan program praktis** hanya sebagai konteks atau sumber jadwal; program praktis bukan uji klinis dan tidak membuktikan efektivitas untuk semua pengguna.

| Label | Arti |
|---|---|
| **Sesuai katalog** | Artefak dalam tugas ini mengikuti aturan dan sumber yang dilacak. Tidak berarti alur pembentukan sudah diimplementasikan. |
| **Blocker aktivasi** | Menghalangi template menjadi `ACTIVE` atau rencana dibuat. |
| **Gap implementasi** | Belum ada alur/kode yang diwajibkan SRS atau PO; tidak boleh dianggap selesai. |
| **Keputusan terbuka** | Memerlukan keputusan PO, review profesional, atau persetujuan perubahan SRS/skema. |
| **Tidak diuji** | Tidak dibuktikan pada tugas dokumentasi ini. |

**Aturan pembacaan hasil pengujian kelayakan:** “cocok” berarti input memenuhi gerbang kelayakan untuk template tersebut. Ini **tidak** berarti rencana boleh dibuat, karena keempat template masih `DRAFT`, belum disetujui, dan durasi sesi lomba belum tersedia.

## 2. Matriks Ketertelusuran Kebutuhan

| ID | Sumber dan kebutuhan | Respons katalog | Bukti | Status |
|---|---|---|---|---|
| MTR-01 | PO: lingkup hanya VLO-004; tidak menambah fitur, asesmen, kolom, atau scoring. SRS VLO-004 membatasi pada penyajian dan pengubahan jadwal. | Tidak menambah field pengguna, pertanyaan asesmen, tabel, atau endpoint. Katalog hanya dokumen, JSON, dan aturan analisis. | Seluruh berkas baru berada di `docs/`; tidak ada edit PHP/migration. | Sesuai katalog |
| MTR-02 | PO: urutan sumber dan larangan klaim berlebihan. SRS 4.1 mengelompokkan VLO-004 sebagai lihat rencana/jadwal dan ubah jadwal. | Sumber praktis dipakai untuk struktur jadwal; bukti ilmiah untuk batas bukti; status semua konten jujur. | Katalog bagian 2; laporan riset bagian 2–8. | Sesuai katalog |
| MTR-03 | SRS 7.1.b dan 7.2.b: olahraga dari pilihan, jarak positif maksimal dua desimal. PO: olahraga harus `lari`; jarak harus sama persis. | Empat template hanya `lari`: dua 10,0 km dan dua 21,1 km. `21.00` tidak dicocokkan dengan `21.1`; tidak ada toleransi. | Aturan PO bagian 5.1; JSON `eligibility.sport_exact`, `target_distance_km_exact`; katalog bagian 4. | Sesuai katalog; **keputusan terbuka O-03** |
| MTR-04 | SRS 7.1.b: `target_waktu` wajib disimpan. PO: tidak boleh menjadi pace, zona, durasi, atau gerbang kelayakan. | `target_waktu` tidak muncul sebagai variabel eligibilitas/presepsi. Sesi lomba berdurasi `null` sampai PO menetapkan sumber durasi. | Aturan PO R-07 dan bagian 3.1; JSON eligibility dan template. | Sesuai PO; data Goal tidak diubah |
| MTR-05 | SRS 7.1.a dan 7.2.d: data pengalaman, riwayat, ketersediaan tersedia sebelum rencana; validasi kelengkapan. PO: normalisasi dan pola ketat. | Pengalaman memakai pola bilangan bulat positif diikuti `bulan` atau `tahun`; ketersediaan memakai pola hari/menit. `6 bula`, typo, dan `1 jam` ditolak tanpa koreksi. | Aturan PO bagian 4.1–4.2; JSON `normalization`, `eligibility`. | Sesuai katalog; **O-04/O-06** |
| MTR-06 | PO: riwayat harus satu kalimat kanonik dengan `mudah` eksplisit; ambang per template. Riset: bukti untuk ambang tidak kuat. | Riwayat diurai ke frekuensi, total jarak, total menit, sesi terpanjang. Ambang 10K8/10K12, 21K12, 21K16 dibedakan. | Aturan PO bagian 4.3–4.4; JSON `eligibility.history`; katalog bagian 4; laporan riset S1–S3. | Sesuai katalog; **O-04** |
| MTR-07 | SRS 7.2.d.1–2: target/asesmen tersedia dan tanggal rencana tervalidasi. PO: tanggal sesi = tanggal lomba + offset; jangan padatkan/hapus minggu. | Offset −53, −80, −82, −109 hari; sesi pertama tidak boleh sudah lewat pada tanggal evaluasi; `tanggal_selesai` = tanggal lomba. | JSON `date_model`; simulasi P2/P4/P5. | Sesuai katalog; **flow belum diimplementasikan** |
| MTR-08 | SRS 7.1.d.1: rencana memiliki tanggal mulai/selesai. Audit aktual: `rencana_latihan` 5 kolom; `status_rencana` di Logic Class SRS tidak ada di DB. | Memetakan `tanggal_mulai` = sesi paling awal dan `tanggal_selesai` = tanggal lomba. Tidak memakai atau menambah `status_rencana`. | Katalog bagian 9; audit final baris 33–37; berkas migration. | Sesuai katalog; **gap penamaan/status SRS–DB tidak diubah** |
| MTR-09 | SRS 7.1.d.2–4: sesi memiliki fase, minggu, tanggal, tujuan, durasi, intensitas, tips, pemanasan/int/i pendinginan; tips/pemanasan/pendinginan boleh kosong. | Semua 117 sesi memiliki tujuan, durasi nonlomba, intensitas, tips, dan latihan inti. Pemanasan/pendinginan memakai string atau `NULL`; bukan string kosong. | JSON 117 sesi; pemeriksaan struktur K-04–K-08. | Sesuai katalog |
| MTR-10 | SRS 7.1.d.3: durasi dalam menit. Audit: `durasi_menit SMALLINT NOT NULL`; `instruksi_latihan_inti NOT NULL`. | Semua sesi nonlomba memiliki integer positif; empat sesi lomba memiliki `duration_minutes = null` dan `is_race = true`. Tidak ada durasi lomba yang dikarang. | JSON `persistence_contract`; katalog bagian 9; K-06. | **Blocker aktivasi O-01** |
| MTR-11 | SRS 7.1.d.5: status sesi `terencana`, `selesai`, `terlewat`, `diubah`. PO: status template terpisah; default sesi `terencana`. | JSON menetapkan status sesi baru `terencana`; template `DRAFT`/`activation_ready=false`; tidak mencampur status template dengan `status_rencana`. | JSON `status_legend`, `review`; audit DB ENUM. | Sesuai katalog |
| MTR-12 | SRS VLO-004: menampilkan fase dan minggu; perubahan jadwal lewat kalender. | Fase internal `Dasar/Pengembangan/Taper`, masing-masing ≤ 30 karakter; minggu berurutan tanpa celah; 48 minggu total. | JSON `weeks`; katalog bagian 5–8; K-03. | Sesuai katalog; nama fase adalah adaptasi internal |
| MTR-13 | SRS 4.4.2/6.1.1.d: detail sesi memuat tujuan, durasi, panduan intensitas, tips, pemanasan, latihan inti, pendinginan. | Delapan label intensitas (7 dipakai) ≤ 30 karakter; instruksi inti dan tips tersedia; tidak ada RPE, HR, zona, atau kecepatan numerik yang diklaim dari bukti. | JSON `intensity_codebook`, `instructions`; katalog bagian 3; K-05/K-08. | Sesuai katalog |
| MTR-14 | PO: hanya `ACTIVE` yang boleh dipakai; status `DRAFT/REVIEWED/APPROVED/ACTIVE`; semua konten saat ini DRAFT. | `active_template_codes=[]`, `plans_may_be_generated=false`, empat template `activation_ready=false`. | JSON `operational_status`, `review`; K-09. | Sesuai katalog; **semua aktivasi terblokir** |
| MTR-15 | SRS 6.6.2.3: autentikasi dan kepemilikan data. PO: target/asesmen harus milik pengguna; tidak boleh memakai data pengguna lain. | Belum ada alur POST; kontrak masa depan mewajibkan pemeriksaan kepemilikan sebelum lookup/create. | Audit final; Aturan PO bagian 3.2–3.3 dan 9. | **Gap implementasi**; belum diuji |
| MTR-16 | SRS 7.2.d.1/5: kelengkapan target/asesmen; jadwal lama dipertahankan bila batal/gagal. | Katalog mendefinisikan kontrak atomik dan larangan penggantian otomatis, tetapi tidak membuat endpoint, idempotensi, atau reassessment. | Aturan PO bagian 3.3 dan 9; katalog bagian 9. | **Gap implementasi O-08** |
| MTR-17 | Audit final: GET Journey, filter fase/minggu, kalender, dan ubah jadwal sudah ada; generator spekulatif telah dihapus. | Katalog tidak menghidupkan kembali generator spekulatif. Pembentukan rencana tetap tidak tersedia. | Audit final baris 24–30, 64–71. | Dipertahankan; tidak diubah |
| MTR-18 | SRS 6.6.2.1: halaman/proses ≤ 5 detik pada layanan normal. | Tidak ada benchmark baru. Menulis 24–36 sesi dan transaksi belum diimplementasikan. | — | **Tidak diuji**; bukan jaminan performa |
| MTR-19 | PO: gunakan bukti ilmiah secara hati-hati; S6 hanya metadata/abstrak yang dapat diverifikasi; jangan mengklaim sumber sebagai validasi klinis. | Laporan riset membedakan temuan, batas, dan ketidakpastian; S6 memakai judul yang benar; S7–S10 disebut program praktis. | Laporan riset bagian 2–9; JSON sources. | Sesuai katalog |
| MTR-20 | PO: belum ada review profesional, persetujuan template, atau telaah hak penggunaan materi turunan. | Semua template DRAFT; tidak ada klaim lisensi atau validasi ahli; parafrase dan atribusi dipertahankan. | Katalog bagian 10 O-07; JSON review. | **Keputusan terbuka O-07** |
| MTR-21 | PO: simulasi memakai lima profil aktual tanpa mengubah data. Audit: 5 pengguna, 5 asesmen, 5 target, 0 rencana, 0 sesi. | Simulasi menghasilkan 0 dari 5 profil eligible; tidak ada rencana/sesi dibuat. | Bagian 6 dokumen ini; Aturan PO bagian 8. | Sesuai katalog |
| MTR-22 | PO: tidak mengubah dependency, migration, atau database. Audit: 13 migration `Ran`, 18 tabel, 0 trigger, 0 rencana/sesi. | Semua artefak baru hanya dokumentasi. | Pemeriksaan workspace; tidak ada perubahan skema. | Sesuai katalog |
| MTR-23 | PO: kandidat ganda dapat terjadi bila dua template sama-sama lolos (misalnya 10K 8 minggu dan 12 minggu untuk pengguna dengan 3 hari dan 65 menit). | Katalog tidak memiliki peringkat, preferensi durasi, atau tie-break. Kandidat ganda tidak boleh dipilih otomatis sampai PO memutuskan. | Aturan PO bagian 7 butir 5, O-09; diuji sebagai R-22. | **Keputusan terbuka O-09** |

## 3. Pemetaan Data Sources ke Template

| Sumber pengguna/DB | Pengolahan | Dipakai template? | Kolom/turunan | Catatan |
|---|---|---|---|---|
| `target_latihan.olahraga` | Cocokkan persis `lari` | Ya | Syarat eligibilitas saja | Tidak ditulis ke sesi |
| `asesmen.pengalaman` | Normalisasi NFKC/trim/spasi/lowercase; cocokkan pola bilangan + `bulan`/`tahun` | Ya | Syarat eligibilitas | Bukan hitungan bulan yang dikonversi ke durasi program |
| `asesmen.riwayat_latihan` | Urai kalimat kanonik; ambil frekuensi, total km, total menit, jarak/waktu sesi terpanjang | Ya | Syarat eligibilitas | Tidak disalin ke instruksi; tidak dikoreksi tiponya |
| `asesmen.ketersediaan_waktu` | Urai hari/minggu dan menit/sesi | Ya | Syarat `min_days_available_per_week`, `min_minutes_per_available_session` | Bukan batas total mingguan |
| `target_latihan.jarak_target_km` | Samakan persis dengan 10.0 atau 21.1 | Ya | Pemilihan keluarga template | `21.00` ditolak untuk 21,1 dan 10,0 |
| `target_latihan.tanggal_perlombaan` | Tambah `day_offset` tiap sesi; cek sesi pertama ≥ tanggal evaluasi | Ya | `tanggal_mulai`, `tanggal_selesai`, `tanggal_sesi` | Zona waktu tidak dikonversi |
| `target_latihan.target_waktu` | Tidak dipakai | Tidak | — | Tidak menjadi durasi, pace, zona, atau cut-off |
| `pengguna`/`target_latihan`/`asesmen` | Kepemilikan dan relasi | Kontrak masa depan | `target_id`, `asesmen_id` | Tidak ada insert dalam tugas ini |
| Konstanta katalog | Tahap, pekan, tujuan, intensitas, durasi, instruksi | — | Kolom `sesi_latihan` | Semua wajib mengikuti JSON, bukan dibuat bebas saat runtime |
| Jadwal mingguan | Hitung ringkasan | — | Ringkasan mingguan | Dihitung dari sesi tersimpan; tidak menambah skor berbobot |

## 4. Uji Struktur Katalog yang Telah Diverifikasi

Pemeriksaan dilakukan terhadap JSON kanonik dan menghasilkan status berikut. Ini bukan pengganti test suite aplikasi.

| ID | Pemeriksaan | Hasil aktual | Status |
|---|---|---|---|
| K-01 | Empat template unik; kode sesuai keputusan R-02. | 4 template: `RUN-10K-8W-3D`, `RUN-10K-12W-2D`, `RUN-21K-12W-3D`, `RUN-21K-16W-2D`. | Lulus |
| K-02 | Jumlah pekan dan sesi. | 8/12/12/16 pekan; 24/24/36/33 sesi; total 117. | Lulus |
| K-03 | Urutan minggu, fase, panjang fase. | Minggu 1..N tanpa celah; fase hanya `Dasar/Pengembangan/Taper`; panjang ≤ 30. | Lulus |
| K-04 | ID sesi unik dan panjang `tujuan_sesi`. | 117 ID unik dengan pola `{kode}-W{pekan}-D{urutan}`; tujuan terpanjang 39 karakter (≤ 255). | Lulus |
| K-05 | Label intensitas. | Tujuh label dipakai, semuanya ada di codebook; label terpanjang 25 karakter. | Lulus |
| K-06 | Durasi sesi. | Semua sesi nonlomba bilangan bulat positif; tepat satu sesi lomba per template dengan `duration_minutes=null` dan `is_race=true`. | Lulus; lomba tetap blocker DB |
| K-07 | Offset tanggal. | Offset sesi nonlomba negatif; sesi lomba tepat 0; tidak ada sesi setelah hari lomba. | Lulus |
| K-08 | Instruksi. | Semua 117 `latihan_inti` berisi dan tips berupa string; pemanasan/pendinginan string atau `null` sesuai blueprint. | Lulus |
| K-09 | Status operasional. | Semua `DRAFT`; semua `activation_ready=false`; `active_template_codes=[]`; `plans_may_be_generated=false`. | Lulus |
| K-10 | Referensi. | S1–S10 tersedia; S6 memakai judul “An Examination and Critique…” dan status akses metadata/abstrak. | Lulus |

## 5. Orakel Kelayakan dan Determinisme

Tabel ini adalah kasus uji kontrak. Evaluator belum diimplementasikan sebagai kode aplikasi; saat ini kasus dipakai untuk menilai aturan dan simulasi. Normalisasi NFKC, trim, rapatkan spasi, lowercase berlaku sebelum pencocokan. Tidak ada koreksi typo, konversi satuan, atau inferensi semantik.

`H10` = `lari mudah rutin 2 kali seminggu; total 12 km per minggu; total 90 menit per minggu; sesi terpanjang 6 km dalam 40 menit`  
`H21-12` = `lari mudah rutin 3 kali seminggu; total 20 km per minggu; total 180 menit per minggu; sesi terpanjang 12 km dalam 100 menit`  
`H21-16` = `lari mudah rutin 2 kali seminggu; total 20 km per minggu; total 90 menit per minggu; sesi terpanjang 12 km dalam 60 menit`

| ID | Input kunci | Hasil yang diharapkan |
|---|---|---|
| R-01 | `lari`; `3 bulan`; H10; `2 hari per minggu 65 menit`; target 10,00; lomba 2027-03-15 | Cocok hanya dengan `RUN-10K-12W-2D` (batas awal 2026-12-25); 10K8 ditolak karena butuh 3 hari. Aktivasi tetap ditolak. |
| R-02 | `lari`; `3 bulan`; H10; `3 hari perminggu 65 menit`; target 10,00; lomba 2027-02-16 | Cocok dengan `RUN-10K-8W-3D` (batas awal tepat 2026-12-25); 10K12 ditolak karena sesi pertamanya 2026-11-28 sudah lewat. Aktivasi tetap ditolak. |
| R-03 | `lari`; `6 bulan`; H21-12; `3 hari perminggu 113 menit`; target 21,1; lomba 2027-03-17 | Cocok dengan `RUN-21K-12W-3D`; 21K16 ditolak tanggal. Aktivasi tetap ditolak. |
| R-04 | `lari`; `6 bulan`; H21-16; `3 hari perminggu 93 menit`; target 21,1; lomba 2027-04-13 | Cocok dengan `RUN-21K-16W-2D`; 21K12 ditolak karena frekuensi dan total menit. Aktivasi tetap ditolak. |
| R-05 | R-04, tetapi `2 hari perminggu 93 menit` | Tidak cocok dengan template mana pun; 21K16 membutuhkan 3 hari tersedia. |
| R-06 | R-03, tetapi target 21,00 | Tidak ada kandidat: 21,00 tidak sama persis dengan 21,1 dan juga bukan 10,0. Tidak ada pembulatan. |
| R-07 | R-02, tetapi olahraga `bersepeda` | Tidak cocok; hanya `lari` yang diterima. |
| R-08 | R-03, tetapi pengalaman `6 bula` | Tidak cocok; pengalaman tidak lolos pola dan tidak dikoreksi. |
| R-09 | R-02, tetapi ketersediaan `8 hari perminggu 65 menit` | Ditolak; jumlah hari di luar 1–7. |
| R-10 | R-02, tetapi ketersediaan `3 hari seminggu 65 menit` | Ditolak; bentuk harus `hari perminggu` atau `hari per minggu` dengan `per`. |
| R-11 | R-02, tetapi ketersediaan `3 hari perminggu 64 menit` | Tidak cocok; 64 < 65 menit. |
| R-12 | R-02, riwayat `lari rutin 3 kali seminggu, jarak 10 km dengan waktu 50 menit` | Riwayat ditolak: bukan kalimat kanonik, tanpa `mudah`, dan komponen tidak lengkap. Tidak ada kandidat. |
| R-13 | R-02, riwayat `lari rutin 2 kali seminggu; total 12 km per minggu; total 90 menit per minggu; sesi terpanjang 6 km dalam 40 menit` | Riwayat ditolak: kata `mudah` tidak eksplisit. Tidak ada kandidat. |
| R-14 | R-03, total menit mingguan 169 | 21K12 ditolak karena < 170; 21K16 ditolak tanggal. Tidak ada kandidat. |
| R-15 | R-03, total menit mingguan 190 | 21K12 cocok pada batas atas inklusif; 21K16 ditolak tanggal. Aktivasi tetap ditolak. |
| R-16 | R-03, riwayat frekuensi 2 kali/minggu dan total 180 menit | 21K12 ditolak karena frekuensi < 3; 21K16 ditolak tanggal. Tidak ada kandidat. |
| R-17 | R-03, sesi terpanjang `12 km dalam 89 menit` | 21K12 ditolak karena 89 < 90 menit; 21K16 ditolak tanggal. Tidak ada kandidat. |
| R-18 | R-04, total jarak mingguan 14,9 km | 21K16 ditolak karena 14,9 < 15 km; 21K12 ditolak karena frekuensi dan menit. Tidak ada kandidat. |
| R-19 | R-04, sesi terpanjang `9,9 km dalam 60 menit` | 21K16 ditolak karena 9,9 < 10 km; 21K12 ditolak. Tidak ada kandidat. |
| R-20 | R-02, lomba 2027-02-15 | Tidak ada kandidat; sesi pertama 2026-12-24 sudah lewat dan jadwal tidak boleh dipadatkan. |
| R-21 | R-04, lomba 2027-04-12 | Tidak ada kandidat; sesi pertama 2026-12-24 sudah lewat. |
| R-22 | `lari`; `3 bulan`; H10; `3 hari perminggu 65 menit`; target 10,00; lomba 2027-03-15 | Dua kandidat cocok: 10K8 dan 10K12. Tidak boleh ada pemilihan atau pembentukan otomatis sebelum aturan tie-break ditetapkan; aktivasi tetap ditolak. |
| R-23 | R-03 dengan `target_waktu=00:30:00` | Hasil eligibilitas sama dengan R-03; `target_waktu` tidak mengubah pace, durasi, atau gerbang. Durasi sesi lomba tetap `null`. |
| R-24 | Jalankan R-01 dua kali dengan input identik | Hasil kandidat dan alasan harus identik; input tidak dimutasi; tidak boleh ada insert. |

Batas lomba paling awal agar sesi pertama tidak sudah lewat pada 25 Desember 2026 adalah 16 Februari 2027 (10K8), 15 Maret 2027 (10K12), 17 Maret 2027 (21K12), dan 13 April 2027 (21K16).

## 6. Simulasi Lima Profil Aktual

Sumber simulasi adalah lima baris aktual tanpa menampilkan nama/email. Tanggal evaluasi 25 Desember 2026.

| Profil | Pengalaman | Riwayat diringkas | Ketersediaan | Target | Hasil kandidat |
|---|---|---|---|---|---|
| P1 | `3 bulan` valid | `latihan rutin 10km` ditolak: bukan format kanonik, tanpa `mudah`, komponen tidak lengkap | 2 hari, 45 menit | `lari` 21,00; 2027-01-31 | Tidak ada; jarak tidak cocok dan riwayat/kapasitas gagal |
| P2 | `3 bulan` valid | `latihan 3 minggu sekali` ditolak: bukan frekuensi mingguan kanonik, tanpa `mudah` | 2 hari, 45 menit | `lari` 10,00; 2027-01-31 | 10K8 gagal hari/menit/tanggal/riwayat; 10K12 gagal menit/tanggal/riwayat; 0 kandidat |
| P3 | `6 bula` ditolak: ejaan tidak persis | `lari rutin 3 kali minggu, dengan jarak 15km dalam waktu 1 jam` ditolak: bukan kanonik, tanpa `mudah`, `1 jam` tidak dikonversi | 3 hari, 45 menit | `lari` 21,00; 2027-02-10 | Tidak ada; jarak tidak cocok, pengalaman/riwayat/kapasitas gagal |
| P4 | `3 bulan` valid | `lari ruti 2 kali seminggu, dengan jarak 10 km dengan waktu 50 menit` ditolak: typo `ruti`, bukan kanonik, tanpa `mudah` | 2 hari, 50 menit | `lari` 10,00; 2027-02-28 | 10K8 gagal hari/menit/riwayat; 10K12 gagal menit/tanggal/riwayat; 0 kandidat |
| P5 | `6 bulan` valid | `lari rutin 3 kali seminggu, jarak 10 km dengan waktu 50 menit` ditolak: bukan kanonik, tanpa `mudah` | 3 hari, 55 menit | `lari` 10,00; 2027-02-28 | 10K8 gagal menit/riwayat; 10K12 gagal menit/tanggal/riwayat; 0 kandidat |

| Profil | Template | Kecocokan jarak | Hari tersedia | Menit tersedia | Riwayat | Sesi pertama | Keputusan |
|---|---|---|---|---:|---|---|---|
| P2 | RUN-10K-8W-3D | cocok | gagal 2 < 3 | gagal 45 < 65 | gagal | 2026-12-09 sudah lewat | Tidak eligible |
| P2 | RUN-10K-12W-2D | cocok | lolos 2 ≥ 2 | gagal 45 < 65 | gagal | 2026-11-12 sudah lewat | Tidak eligible |
| P4 | RUN-10K-8W-3D | cocok | gagal 2 < 3 | gagal 50 < 65 | gagal | 2027-01-06 belum lewat | Tidak eligible |
| P4 | RUN-10K-12W-2D | cocok | lolos 2 ≥ 2 | gagal 50 < 65 | gagal | 2026-12-10 sudah lewat | Tidak eligible |
| P5 | RUN-10K-8W-3D | cocok | lolos 3 ≥ 3 | gagal 55 < 65 | gagal | 2027-01-06 belum lewat | Tidak eligible |
| P5 | RUN-10K-12W-2D | cocok | lolos 3 ≥ 2 | gagal 55 < 65 | gagal | 2026-12-10 sudah lewat | Tidak eligible |

P1 dan P3 tidak memiliki kandidat karena 21,00 km tidak sama persis dengan 21,10 km. Meskipun PO kelak menetapkan toleransi 21,00≈21,10, kandidat half tetap gagal pada tanggal mulai yang sudah lewat dan/atau kapasitas serta riwayat. Hasil akhir: **0 dari 5 profil eligible; 0 rencana dan 0 sesi boleh dibuat**. Kelima `target_waktu` tidak dipakai; waktu 50 menit pada riwayat P4/P5 tidak dianggap bukti lari mudah.

## 7. Kontrak Integrasi dan Persistensi yang Harus Diuji Nanti

Belum ada kode pembentukan rencana yang disetujui, sehingga baris di bawah adalah acceptance criteria untuk implementasi mendatang, bukan hasil uji yang sudah lulus. Semua memerlukan persetujuan PO/SRS lebih dahulu.

| ID | Skenario | Ekspektasi |
|---|---|---|
| I-01 | Pengguna memanggil pembentukan sebelum ada template `ACTIVE` | Ditolak; tidak ada `rencana_latihan` atau `sesi_latihan` baru. |
| I-02 | Dua permintaan pembentukan identik dikirim berurutan/bersamaan | Tidak ada rencana/sesi ganda; perilaku idempotensi ditetapkan lebih dahulu (O-08). |
| I-03 | Target atau asesmen milik pengguna lain dipakai | Ditolak; tidak membocorkan atau menautkan data pengguna lain. |
| I-04 | Simpan rencana lalu satu sesi gagal (misalnya sesi lomba dengan `durasi_menit=null`) | Transaksi rollback seluruhnya; tidak ada rencana atau sesi parsial; jadwal lama tetap. |
| I-05 | Rencana sudah ada lalu pengguna mengganti target/asesmen | Tidak menimpa otomatis sebelum aturan reassessment/O-08 disetujui. |
| I-06 | Tanggal lomba tepat pada ambang minimum | Sesi pertama = tanggal evaluasi diterima; satu hari lebih awal ditolak tanpa kompresi atau hapus minggu. |
| I-07 | GET Journey setelah rencana tersimpan | Menampilkan fase, minggu, sesi, kalender, status, ringkasan mingguan, tanpa skor berbobot baru; target respons ≤ 5 detik hanya dapat diverifikasi setelah implementasi. |
| I-08 | Kolom opsional instruksi kosong | Pemanasan/pendinginan tersimpan `NULL`; tips atau latihan inti yang wajib tidak boleh menjadi string kosong. |
| I-09 | Pengguna mengubah jadwal sesi lewat kalender | Mengikuti validasi dan transaksi yang sudah ada; katalog tidak mengubah batasan tanggal di luar persetujuan PO. |
| I-10 | Dua template cocok untuk satu pengguna | Belum boleh memilih otomatis; perlu aturan keputusan produk untuk multi-kandidat (MTR-23). |

## 8. Ringkasan Gap dan Blocker

1. **Blocker aktivasi utama:** durasi sesi lomba tidak tersedia, sedangkan `sesi_latihan.durasi_menit NOT NULL` dan SRS menyatakan durasi dalam menit. Jangan mengarang durasi atau mengambilnya dari `target_waktu` (O-01).
2. **Adaptasi internal:** durasi tetap berasal dari waktu pelari contoh; seluruh template belum direview secara profesional (O-02/O-07).
3. **Pencocokan jarak:** 21,00 tidak sama dengan 21,10; belum ada keputusan toleransi (O-03).
4. **Parser dan ambang riwayat/ketersediaan:** aturan ketat belum dikonfirmasi PO (O-04/O-06).
5. **Shakeout dan hari tersedia:** program 16 minggu berlabel 2 hari, tetapi katalog menghitung 3 hari karena shakeout pekan lomba tetap dijadwalkan; skema belum memiliki sesi opsional (O-05).
6. **Alur pembentukan:** GET/alur lihat dan ubah jadwal sudah ada, tetapi endpoint pembentukan tidak ada dalam SRS maupun route; generator spekulatif sudah dihapus (O-08).
7. **Ketidaksesuaian skema/SRS:** `status_rencana` dan beberapa nama atribut Logic Class berbeda dari tabel aktual; tidak boleh diubah sepihak.
8. **Multi-kandidat:** belum ada aturan memilih bila dua template sama-sama memenuhi syarat (misalnya 10K8 dan 10K12 untuk profil dengan hari dan menit cukup). PO perlu menetapkan tie-break atau daftar kandidat sebelum implementasi (O-09).
9. **Verifikasi:** baseline sebelum tugas dokumentasi adalah 90 test lulus/420 assertion, tetapi tugas ini tidak mengubah kode aplikasi dan tidak menjalankan ulang E2E. Uji struktur JSON dan simulasi aturan tidak menggantikan test implementasi kelak.

## 9. Bukti dan Lokasi Berkas

- Aturan PO dan simulasi aktual: `docs/keputusan/Aturan_PO_Veloa_Journey.md`.
- Laporan riset dan 10 referensi: `docs/katalog/Laporan_Riset_Template_Latihan_Veloa.md`.
- Katalog manusiawi: `docs/katalog/Katalog_Template_Latihan_Veloa_Journey.md`.
- Data kanonik 4 template/117 sesi: `docs/katalog/katalog_template_veloa.json`.
- Baseline audit dan gap aplikasi: `docs/laporan/07-audit-final-veloa-journey-vlo-004.md`.
- Skema aktual: `database/migrations/2026_01_02_000005_create_rencana_latihan_table.php` dan `database/migrations/2026_01_02_000006_create_sesi_latihan_table.php`.
- Alur baca yang sudah ada: `app/Http/Controllers/JourneyController.php`, `app/Models/RencanaLatihan.php`, `app/Models/SesiLatihan.php`.
- Sumber SRS: `/tmp/veloa-audit-docs/srs-pdf.txt`; sumber sprint: `/tmp/veloa-audit-docs/sprint.txt`.
