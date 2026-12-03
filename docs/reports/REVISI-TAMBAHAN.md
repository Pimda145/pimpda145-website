# Laporan Revisi Tambahan — Bukti Scan, Materi PAMUKAT, dan Foto Profil

Tanggal: 2026-12-03
Status: Selesai dikerjakan, tes lulus, di-push ke GitHub (lihat §7).
Nama file laporan ini: `REVISI-TAMBAHAN.md` (menggantikan nama yang direncanakan sebelumnya, `REVISI-BUKTI-SCAN-DAN-PAMUKAT.md`, karena revisi ini mencakup tiga tugas, bukan dua).

Konteks: UAT Batch A dijeda (UAT-01/02/03 Lulus; UAT-08 belum dimulai) sementara tiga permintaan tambahan pemilik dikerjakan. Semua fase 00–11 tetap Lulus; revisi ini bersifat inkremental pada repo yang sama, bukan pembangunan ulang. Tidak ada go-live, hosting, DNS, deploy produksi, atau unggah data nyata.

## 1. Task 1 — Bukti prestasi wajib + versi scan

### 1a. Bukti wajib sebelum submit
`AchievementService::submitAchievement()` kini menolak submit bila prestasi punya 0 file bukti — `422` dengan pesan: *"Prestasi tidak dapat dikirim: lampirkan minimal satu bukti (foto ijazah/sertifikat atau dokumen) sebelum mengirim untuk ditinjau."* Penolakan ada di service, jadi berlaku untuk web maupun API. Teks UI di halaman buat/detail prestasi diperbarui ("Bukti wajib…").

### 1b. Versi scan (PHP GD saja, tanpa dependency baru)
Layanan baru `ScanService`: saat foto (jpg/jpeg/png/webp) diunggah sebagai bukti prestasi, dibuat turunan scan sebagai `FileAsset` baru di `achievements/scans/`; **file asli tidak pernah diubah/ditimpa** (bytes & checksum asli diverifikasi tetap sama di tes). Scan: **tetap BERWARNA** (bukan hitam-putih — sesuai permintaan pemilik), kontras dinaikkan + kecerahan sedikit naik + sharpen (lebih jelas, kurang kusam), dan **rotasi otomatis dari EXIF** (JPEG, orientasi 3/6/8 + flip 2/4/5/7). Bila GD gagal mendekode, unggahan tetap berhasil tanpa scan (graceful). Pembuatan scan diaudit (`achievement.file.scan`).

**Rotasi manual 90°:** endpoint web `POST /prestasi/{achievement}/bukti/{file}/putar` dan API `POST /api/v1/achievements/{achievement}/files/{file}/rotate` (`degrees: 90|180|270`, tersimpan kumulatif di `rotation_degrees`, diaudit sebagai `achievement.file.rotate`). Yang boleh memutar: pemilik (selama draft/perlu perbaikan) atau reviewer (selama `pending_review`); anggota lain ditolak. Rotasi hanya mengubah file scan, bukan aslinya. Bila bukti lama belum punya scan, scan dibuat dulu dari aslinya.

**Klarifikasi pemilik 2026-12-03 (diterapkan):** saat bukti **ditampilkan** di website, yang tampil harus **VERSI SCAN, BUKAN file asli**. File asli tetap disimpan utuh di storage privat sebagai master/arsip dan audit, tapi **tidak ada tombol "lihat asli" di UI normal** — baik di tampilan anggota maupun reviewer. Ditegakkan sampai backend, bukan hanya disembunyikan di UI:
- API `fileSummary` hanya mengekspos `download_url` versi scan (`is_scan: true`); ID aset asli tidak lagi muncul di respons API untuk foto.
- `FileService::canDownload()`: unduhan langsung file asli foto yang sudah punya scan ditolak **403 untuk semua akun termasuk Admin**; versi scan hanya boleh diunduh pemilik + reviewer (`achievement.review`).
- UI anggota (`achievements/show`) dan reviewer (`admin/achievements/show`) menampilkan gambar scan (`<img>`), tanpa link ke file asli.
- Dokumen non-foto (mis. PDF) tetap memakai file aslinya karena tidak ada versi scan foto.

**Migrasi:** `2026_12_03_050000_add_scan_columns_to_achievement_files_table.php` — menambah `achievement_files.scanned_file_asset_id` (FK nullable ke `file_assets`, `nullOnDelete`) dan `rotation_degrees` (default 0). Hapus bukti ikut menghapus file scan (fisik + metadata); perilaku file asli tidak diubah.

**Batasan:** koreksi perspektif otomatis **TIDAK** dilakukan — hanya EXIF + rotasi manual 90°/180°/270°. Foto yang diunggah sebelum revisi ini (bukti lama tanpa scan) akan mendapat scan saat pertama kali diputar; tampilannya sampai saat itu memakai file asli (fallback `displayFileAsset()`). Tidak ada backfill scan massal. GIF tidak dianggap foto untuk scan (bukan jpg/png/webp) dan tetap memakai aslinya. Akses file asli untuk audit sengaja diblokir di rute unduhan normal; bila pemilik nanti meminta akses asli untuk audit, itu perlu keputusan + endpoint terpisah.

**Perbaikan susulan 2026-12-03 (temuan UAT pemilik):** kolom unggah bukti awalnya hanya ada di halaman detail prestasi, tidak di formulir buat prestasi — pemilik mengira kolomnya tidak ada. Sekarang formulir buat prestasi (`achievements/create`) sudah punya kolom **"Bukti prestasi (foto ijazah/sertifikat atau dokumen, maks. 10 MB)"**; bukti boleh dilampirkan langsung saat membuat draft (web maupun API `POST /api/v1/achievements`), dan scan dibuat dengan alur yang sama. Bukti tetap opsional saat membuat draft, wajib sebelum dikirim. Kolom unggah di halaman detail tetap ada sebagai jalur tambahan.

## 2. Task 2 — Materi PAMUKAT 2026

Sumber: `PAMUKAT_-_Edisi_2026.docx` (3,7 MB) dan PDF Edisi Kedua 2026, "Panduan Materi Ujian Tingkat TAPAK SUCI, Materi Siswa Dasar Satu – Dasar Empat".

**Temuan penting soal sumber:** lapisan teks `.docx` ternyata tidak bisa diandalkan — hasil konversi PDF→Word dengan textbox terduplikasi dan terfragmentasi; `python-docx` (256 paragraf) melewatkan bagian utuh (Jurus Dasar Satu/Dua, Ikrar poin 3–6, Motto, Karya Tulis Ilmiah, Lambang, Tingkatan Sabuk). Maka ekstraktor mengambil **teks dari PDF** (`pdftotext -layout`, urutan baca bersih, diverifikasi per bagian) dan **gambar + teks Arab doa dari `.docx`** (teks Arab di sana lebih utuh daripada hasil ekstraksi PDF). Didokumentasikan di header script dan README.

Hasil: **14 Material, semua DRAFT** (pemilik meninjau sebelum terbit), kategori baru **"PAMUKAT 2026"**, `is_required=false`, via seeder idempotent `PamukatMaterialSeeder` (dijalankan eksplisit — **tidak** terdaftar di `DatabaseSeeder`, mengikuti pola master-data yang sudah ada; `firstOrCreate` pada slug/storage-key, memulihkan baris soft-deleted, tidak pernah menimpa edit pemilik, gagal keras bila file hilang atau checksum tidak cocok).

| Materi | target_levels |
|---|---|
| Kata Pengantar | siswa_1–siswa_4 |
| Ikrar & Motto | siswa_1–siswa_4 |
| Keislaman: Rasulullah | siswa_1–siswa_4 |
| Keislaman: Hukum dan Ketetapan Islam | siswa_1–siswa_4 |
| Keorganisasian: Muhammadiyah | siswa_1–siswa_4 |
| Keorganisasian: Tapak Suci | siswa_1–siswa_4 |
| Lambang dan Tingkatan Sabuk | siswa_1–siswa_4 |
| Jurus Dasar | siswa_1–siswa_4 |
| Tampilan Gerak | siswa_1–siswa_4 |
| Penutup | siswa_1–siswa_4 |
| Jurus-Jurus Siswa Dasar Satu | siswa_1 |
| Jurus-Jurus Siswa Dasar Dua | siswa_2 |
| Jurus-Jurus Siswa Dasar Tiga | siswa_3 |
| Jurus-Jurus Siswa Dasar Empat (termasuk Karya Tulis Ilmiah) | siswa_4 |

**Tampilan Gerak:** 40 foto JPEG sebagai lampiran privat berurutan dengan caption (label pertama "Hormat Perguruan" … terakhir "Sikap Pasang Slewah", sort 1–40; urutan dicek silang dengan halaman PDF). Triase gambar (88 file media, 44 unik): hanya 40 foto JPEG yang diimpor; dikecualikan logo Tapak Suci berwarna penuh (sampul/pemisah, 3×), logo watermark pudar (29×), dan artefak 63×24 px. Tidak ada logo yang dikarang/ditambahkan sebagai konten. Isi materi Tampilan Gerak hanya heading + caption dari sumber; tidak ada deskripsi foto yang dikarang.

**Isi disalin apa adanya, tidak ditulis ulang/diperbaiki.** Bagian yang rusak di sumber dicatat (7 `notes` di `database/seeders/data/pamukat-2026.json` + README), bukan diperbaiki diam-diam:
- Ejaan sumber dipertahankan (`Rasullah`, `kebeanaran`, `lembagalembaga`, `menpergiat`, `senbjata`, `berakhidah`, `Mukatamar`, `Kholifah`, `dishaf`, dll.).
- **Bagian Rasulullah perlu verifikasi pemilik sebelum terbit** (mis. "menikah pada usia 15 tahun", "Al Qur'an dishaf dan dibukukan oleh … Ustman Bin Affan", "6666 Ayat", urutan pengasuhan yang tidak konsisten).
- **Teks Arab Doa Pembuka/Penutup rusak di kedua file sumber** (mis. `الشَّيْطَانِ الرَّحِيمِ`, akhiran terpotong) — harus diperbaiki oleh pemilik, bukan direkonstruksi oleh AI.
- Daftar isi `.docx` rusak untuk bagian E (isi bagian itu sendiri lengkap); buku mencantumkan "Siswa Dasar (Kuning polos)" pada Tingkatan Sabuk, yang tidak punya klasifikasi website — disimpan sebagai teks, tidak dibuat level baru; artefak layout `s` / `6) s` pada PDF hlm. 13 dibuang sebagai artefak (dicatat).

**Cara menjalankan (di laptop pemilik, setelah `git pull` + `php artisan migrate`):**
```bash
php artisan db:seed --class=PamukatMaterialSeeder
```
Lalu tinjau di panel Admin → Materi (kategori PAMUKAT 2026, semua DRAFT), perbaiki bagian yang ditandai, dan terbitkan satu per satu dari Admin. Seeder bisa dijalankan ulang dengan aman (idempotent, tidak menduplikasi, tidak menimpa edit pemilik).

## 3. Task 3 — Foto profil

Kolom `members.photo_path` sudah ada sejak awal, tapi tidak ada upload/tampilan sama sekali (Phase 05 sengaja ditunda). Sekarang:
- Anggota mengunggah/mengganti foto profilnya **sendiri**; Admin juga bisa mengatur/mengganti foto anggota mana pun. Jalur khusus upload (field `photo`, bukan `photo_path` mentah).
- Validasi: gambar saja (jpg/jpeg/png/webp), maks **5 MB**, plus validasi isi (`getimagesizefromstring`/`imagecreatefromstring` — file teks yang menyamar sebagai `image/jpeg` ditolak 422). Orientasi EXIF diperbaiki (8 nilai), lalu di-crop tengah menjadi persegi dan diperkecil maks 512×512, disimpan sebagai JPEG (PHP GD saja, tanpa dependency baru). **File asli tidak disimpan terpisah** — yang disimpan adalah hasil olahan yang aman ditampilkan, di storage privat dengan kunci acak (`profile-photos/<random40>.jpg`). Mengganti foto menghapus file lama dari storage privat.
- Tampilan via rute terotorisasi `GET /foto-profil/{member}` (dicek `MemberPolicy::view`: pemilik, atau pemegang `member.view` seperti Admin); path storage mentah tidak pernah diekspos. Bila belum ada foto, tampil placeholder **inisial nama** (mis. "BS"), bukan gambar rusak.
- Ditampilkan di: halaman Profil anggota, dashboard anggota (header/salam), dan detail anggota di Admin (dengan form upload di halaman edit profil dan detail Admin).
- Aturan kunci lama diperbarui: `photo_path` mentah dari klien **tetap ditolak 422** di `UpdateProfileRequest` dan `UpdateMemberRequest` (hanya komentar/docblock diperbarui menunjuk ke jalur upload baru); path selalu ditentukan server. API member detail kini mengekspos `photo_url` (URL rute terotorisasi, null bila belum ada foto).
- Setiap perubahan foto diaudit sebagai `member.photo.update` (aktor, `has_photo` sebelum/sesudah).

**Batasan:** koreksi orientasi EXIF diimplementasikan untuk 8 nilai, tapi tidak ada tes otomatis untuk koreksi orientasi itu sendiri (membuat EXIF di tes tidak praktis) — disarankan satu pengecekan manual dengan foto ponsel asli yang diambil portrait. Tidak ada aksi "hapus foto" (hanya ganti); foto tidak tampil di halaman daftar anggota atau ekspor; gambar lebih kecil dari 512 px tidak di-upscale; `photo_url` hanya ada di respons detail anggota API, bukan ringkasan daftar. Tidak ada migrasi baru untuk Task 3 (kolom sudah ada).

## 4. File yang berubah / dibuat

Task 1 — baru:
- `app/Services/ScanService.php`
- `database/migrations/2026_12_03_050000_add_scan_columns_to_achievement_files_table.php`
- `tests/Feature/AchievementScanEvidenceTest.php`

Task 1 — diubah:
- `app/Services/AchievementService.php`, `app/Services/FileService.php`, `app/Models/AchievementFile.php`
- `app/Http/Controllers/ApiAchievementController.php`, `app/Http/Controllers/AchievementController.php`
- `routes/web.php`, `routes/api.php`
- `resources/views/achievements/show.blade.php`, `resources/views/achievements/create.blade.php`, `resources/views/admin/achievements/show.blade.php`
- Tes lama disesuaikan dengan aturan baru (bukan dilonggarkan): `tests/Feature/AchievementCertificateJournalTest.php`, `tests/Feature/AdminReportingTest.php`

Task 2 — baru (tidak ada file yang diubah):
- `database/seeders/PamukatMaterialSeeder.php`
- `database/seeders/data/pamukat-2026.json` (+ `database/seeders/data/pamukat-2026/images/` — 40 JPEG, ~1,4 MB)
- `scripts/pamukat/extract_pamukat.py`, `scripts/pamukat/README.md`
- `tests/Feature/PamukatMaterialSeederTest.php`

Task 3 — baru:
- `app/Services/ProfilePhotoService.php`
- `app/Http/Requests/UploadProfilePhotoRequest.php`
- `app/Http/Controllers/ProfilePhotoController.php`
- `resources/views/partials/profile-photo.blade.php`
- `tests/Feature/ProfilePhotoTest.php`

Task 3 — diubah:
- `app/Models/Member.php`
- `app/Http/Controllers/ProfileController.php`, `app/Http/Controllers/Admin/MemberController.php`, `app/Http/Controllers/ApiMemberController.php`
- `app/Http/Requests/UpdateProfileRequest.php`, `app/Http/Requests/UpdateMemberRequest.php` (komentar saja)
- `routes/web.php`, `routes/api.php`
- `resources/views/profile/show.blade.php`, `resources/views/profile/edit.blade.php`, `resources/views/dashboard.blade.php`, `resources/views/admin/members/show.blade.php`, `public/css/app.css`

Laporan ini: `docs/reports/REVISI-TAMBAHAN.md` (baru).

Tidak disentuh: logo/warna resmi, go-live/hosting/DNS/deploy, data nyata. Tidak ada dependency Composer baru.

## 5. Tes — dijalankan dan lulus

Dijalankan koordinator (verifikasi gabungan, SQLite, `php artisan test`, 2026-12-03):

- **Seluruh suite: 216 passed, 2 skipped, 0 failed, 1518 assertions** (durasi ±90 detik). Baseline Phase 10: 196 passed / 1225 assertions. 2 skipped adalah tes konkurensi MySQL yang sudah ada (dilewati karena MySQL tidak tersedia di VM ini).
- Tes baru Task 1 `AchievementScanEvidenceTest`: 7 passed, 68 assertions — submit tanpa bukti 422 (API + web) / dengan bukti lolos; scan tetap berwarna dan lebih jelas; EXIF Orientation 6 memutar 60×40 → 40×60; rotasi manual 90° menukar dimensi + `rotation_degrees` tersimpan + bytes asli tidak berubah; tampilan scan-only (unduhan asli 403, scan 200 untuk pemilik/reviewer).
- **Perbaikan susulan 2026-12-03:** tes baru "evidence can be uploaded together with create form" (web POST `/prestasi` dengan file → draft + 1 bukti + scan, lalu submit lolos). Setelah perbaikan ini seluruh suite: **217 passed, 2 skipped, 1524 assertions**.
- Tes baru Task 2 `PamukatMaterialSeederTest`: 5 passed, 175 assertions — kategori + 14 draft, target_levels per slug, frasa isi verbatim, 40 lampiran privat berurutan dengan checksum, idempotensi + pelestarian edit pemilik.
- Tes baru Task 3 `ProfilePhotoTest`: 10 passed, 64 assertions — upload pemilik (API + web, tersimpan 512×512 JPEG, tampil di profil + dashboard); anggota lain 403; Admin bisa mengatur foto anggota; non-gambar 422; JPEG asli >5 MB 422; ganti foto menghapus file lama tanpa bocor ke akun lain; placeholder inisial bila belum ada foto; `photo_path` mentah tetap 422.
- Verifikasi seeder Task 2 di dev DB MySQL VM ini: dijalankan 2× — 14 materi, 14 draft, 0 terbit, 40 lampiran, 40 `FileAsset` (semua `visibility=private`), tanpa duplikat. Catatan: VM ini tidak lagi punya `pimpda145_dev` (reset sejak Phase 04); DB dev dibuat ulang sesuai `docs/setup/SETUP-LOCAL.md` §2 dengan password acak baru, dan `.env` lokal VM saja yang diperbarui (tidak di-commit; `.env` tetap dikecualikan dari push).

## 6. Yang masih harus diputuskan/dilakukan pemilik

1. **Tinjau dan perbaiki materi PAMUKAT sebelum terbit** — terutama bagian Rasulullah dan teks Arab Doa Pembuka/Penutup (rusak di sumber; lihat §2). Semua materi masih DRAFT; terbitkan dari Admin setelah diperiksa.
2. **Akses file asli bukti prestasi untuk audit** — sengaja belum dibangun; bila dibutuhkan, itu keputusan + endpoint terpisah.
3. **Backfill scan massal** untuk bukti foto lama (bila ada) — saat ini scan dibuat saat bukti pertama kali diputar.
4. **Cek manual foto profil portrait dari ponsel** untuk memastikan koreksi orientasi EXIF bekerja di foto nyata.
5. **Lanjutkan UAT Batch A** (UAT-08 dst.) dan **tahap UI/UX** setelah revisi ini — keduanya masih tertunda. Go-live tetap belum disetujui (U-015 hosting/domain, U-020 kebijakan privasi, UAT belum selesai).

## 7. Push GitHub

Repo: https://github.com/Pimda145/pimpda145-website (branch `main`).

- Commit: **`da1dbda114d3f11a520b3189ed16fa661d978ff7`** — "Revisi tambahan: bukti scan prestasi, materi PAMUKAT 2026, foto profil" (534 file, diverifikasi via `list_commits`; head sebelumnya 077afdad). Sync record kini 16 entri.
- Upaya push pertama terputus karena service restart dan tidak menghasilkan commit (head tetap 077afdad, diverifikasi); percobaan ulang berhasil. Tidak ada force-push.
- File `.env` dan `vendor/` tetap dikecualikan dari push (`.gitignore`); tidak ada secret yang di-commit.

Catatan teknis push: pengiriman snapshot ke GitHub hanya menerima file UTF-8, sehingga 40 foto JPEG biner PAMUKAT tidak bisa ikut ter-push apa adanya. Foto-foto itu dikirim sebagai salinan base64 (`database/seeders/data/pamukat-2026/images/*.jpg.b64`, teks UTF-8) dan `PamukatMaterialSeeder` memakai JPEG bila ada, dan `.b64` bila tidak — bytes hasil decode diverifikasi dengan checksum sha256 yang sama. Jalur `.b64` ini sudah dibuktikan: 5 tes `PamukatMaterialSeederTest` lulus dengan hanya file `.b64` (tanpa JPEG). File JPEG asli tetap ada di VM ini; yang tidak ikut ter-push hanyalah duplikat binernya, bukan isinya.
