# Laporan Tahap 05 — Keanggotaan dan Dashboard

Tanggal: 2026-12-02
Branch/commit: `main`, **belum ada commit** (repo masih tanpa commit sejak Tahap 00; pekerjaan Tahap 05 belum di-commit, belum di-push ke GitHub)
Status: **Menunggu Review**

## 1. Tujuan tahap

Menyelesaikan siklus hidup anggota serta shell dashboard seluruh klasifikasi, hanya scope Tahap 05 sesuai `prompts/PHASE-05-MEMBERSHIP-PORTALS.md`:

- Admin CRUD/arsip/suspend/reactivate anggota + pencarian NBDTS/nama/tingkatan/status.
- Profil anggota dan field yang boleh diedit sendiri (dengan penolakan backend untuk field terkunci).
- 15 klasifikasi + metadata Melati (placeholder netral untuk Pendekar).
- Permission mapping + account overrides dengan audit (tampilan web).
- Dashboard + navigasi hamburger/sidebar (D-015) untuk Siswa, Kader, Pendekar, Admin.
- Riwayat perubahan level dan data penting (RankHistory + AuditLog).
- Tes jalur sukses, gagal, dan unauthorized + regresi auth Tahap 04.

## 2. Pekerjaan yang benar-benar dilakukan

- **Admin CRUD anggota (A-02/A-03/A-04 + API M1/M2/M4–M7):** daftar dengan pencarian NBDTS/nama, filter tingkatan/status akun, sorting (terbaru/nama/NBDTS — NBDTS diurutkan berdasarkan urutan alokasi, bukan leksikografis), pagination 15/halaman; tambah anggota dengan alokasi NBDTS otomatis via `NbdtsAllocator` (tidak diubah) + password sementara 12 karakter yang ditampilkan SEKALI; ubah data; suspend/activate/archive via `AccountService::changeStatus` (transisi yang diizinkan + audit + invalidasi sesi); reset password Admin (jalur Tahap 04 dipertahankan).
- **Deteksi duplikasi (M9, F-04 langkah 2):** nama sama (case-insensitive) DAN (tanggal lahir sama ATAU telepon sama) → peringatan 409 dengan daftar kandidat (API) / kotak peringatan + checkbox konfirmasi (web). Bukan blokir mutlak; Admin mengonfirmasi dengan `confirm_duplicate`.
- **Profil anggota (M11/M12, M-12, F-05a):** field yang boleh diedit sendiri = nama lengkap, telepon, alamat, email, sekolah/pendidikan, kontak darurat. Field terkunci yang dikirim DITOLAK 422 di backend (bukan diabaikan): NBDTS, `current_level_id`/`level_id`, status akun/keanggotaan, tempat/tanggal lahir, tanggal bergabung, data wali, `photo_path`. Admin boleh mengubah field profil yang lebih luas (termasuk tempat/tanggal lahir, tanggal bergabung, data wali), tetapi NBDTS dan tingkatan resmi tetap terkunci untuk Admin juga (D-013 — tingkatan hanya berubah setelah pengesahan UKT).
- **15 klasifikasi + Melati:** `MemberLevel::melatiLabel()` — "Melati N (cokelat)" Siswa, "Melati N (merah)" Kader, "Tanpa Melati" (Admin/Kader Dasar), "Melati N — warna menunggu referensi resmi" Pendekar (warna NULL, D-008/U-002). API L1/L3 (baca saja) + halaman web A-06 (daftar + detail klasifikasi + permission dasar). L2/L4 (tambah/ubah klasifikasi) TIDAK diimplementasikan — 15 klasifikasi ditetapkan D-005.
- **Permission mapping + overrides:** memakai `PermissionService`/`ApiPermissionController` Tahap 04 tanpa perubahan. Ditambah halaman web `/admin/anggota/{member}/izin` (effective permission + daftar override + riwayat audit override) dan tampilan override di detail anggota. Tidak ada field jabatan organisasi terpisah.
- **Dashboard + navigasi:** `/dashboard` mengarahkan Admin ke `/admin`; anggota melihat dashboard M-01 (kartu identitas, status akun, riwayat tingkatan, state kosong yang jujur untuk UKT/prestasi/kegiatan/materi — "Belum ada data — modul … belum tersedia", tanpa data karangan). Dashboard Admin A-01: statistik nyata (total anggota, per klasifikasi, per status akun, menunggu aktivasi) + antrean kerja + aktivitas terbaru dari audit log. Sidebar dinamis via view composer di `AppServiceProvider` (kartu identitas + menu sesuai effective permission; Kader/Pendekar melihat catatan "Modul cabang (Tahap 06) — belum tersedia"; menu Admin hanya untuk pemegang `admin.access`). Halaman error 403/404 (S-03/S-04) ditambahkan.
- **Riwayat:** RankHistory + AuditLog yang relevan ditampilkan di detail anggota (Admin) dan profil sendiri; append-only, tidak bisa diedit. Endpoint M10 (`/members/{id}/rank-history`, paginasi).
- **Import anggota: TIDAK diimplementasikan** — belum disetujui, ditunda ke backlog Phase 01 (lihat §6/§7).
- **Migration: TIDAK ADA migration baru.** Tabel `members` Tahap 04 sudah memiliki semua kolom profil yang dibutuhkan (nama, telepon, alamat, email, tempat/tanggal lahir, pendidikan, tanggal bergabung, kontak darurat, wali). `rank_histories` dan `audit_logs` sudah ada. `migrate:fresh --seed` dijalankan di dev (dan test via suite) tanpa perubahan skema.
- **Perbaikan regresi yang ditemukan saat pengujian:** bentuk response M3 sempat berubah (flat) dan memecahkan `PermissionTest` Tahap 04; dikembalikan ke bentuk bersarang lama (`data.member` + `data.account`).

## 3. Deliverable dan bukti

| Deliverable | Lokasi | Status | Catatan |
|---|---|---|---|
| Admin CRUD anggota (web + API) | `app/Http/Controllers/Admin/MemberController.php`, `app/Http/Controllers/ApiMemberController.php`, `resources/views/admin/members/*` | ADA | M1, M2, M4–M7, M9, M10; A-02–A-04 |
| Profil anggota (web + API) | `app/Http/Controllers/ProfileController.php`, `resources/views/profile/*`, M11/M12 | ADA | Field mandiri + penolakan 422 field terkunci |
| Dashboard anggota + Admin | `app/Http/Controllers/DashboardController.php`, `resources/views/dashboard.blade.php`, `resources/views/admin/dashboard.blade.php` | ADA | M-01/A-01; statistik nyata; state kosong jujur |
| Sidebar dinamis per klasifikasi/permission | `app/Providers/AppServiceProvider.php` (composer), `resources/views/layouts/app.blade.php` | ADA | D-015; menu sesuai effective permission |
| Tingkatan + Melati + izin | `app/Http/Controllers/ApiLevelController.php`, `app/Http/Controllers/Admin/LevelController.php`, `resources/views/admin/levels/*`, `resources/views/admin/members/permissions.blade.php` | ADA | L1/L3; A-06; L2/L4 tidak dibuat (D-005) |
| Riwayat level + audit di detail anggota | Detail anggota (Admin) + profil sendiri | ADA | RankHistory + AuditLog, append-only |
| Logika keanggotaan + pencarian + statistik | `app/Services/MemberService.php` | ADA | Search, duplikasi, update beraudit, statistik |
| Validasi + penguncian field | `app/Http/Requests/*` (5 file baru) | ADA | Store/Update/UpdateProfile/MemberStatus/DuplicateCheck |
| Halaman error 403/404 | `resources/views/errors/{403,404}.blade.php` | ADA | S-03/S-04 |
| Test Tahap 05 | `tests/Feature/MemberManagementTest.php`, `ProfileTest.php`, `DashboardTest.php` | ADA | 42 test baru; lihat §5 |
| Laporan tahap | `docs/reports/PHASE-05-REPORT.md` | ADA | Dokumen ini |
| Status proyek | `PROJECT-STATUS.md` | TIDAK DIUBAH | Tetap tugas koordinator; Tahap 05 belum Lulus |

## 4. File yang berubah

| File | Alasan perubahan | Dampak |
|---|---|---|
| `app/Services/MemberService.php` | Baru: pencarian, pembuatan (via allocator), duplikasi, update beraudit, statistik | Inti logika Tahap 05 |
| `app/Http/Requests/StoreMemberRequest.php`, `UpdateMemberRequest.php`, `UpdateProfileRequest.php`, `MemberStatusRequest.php`, `DuplicateCheckRequest.php` | Baru: validasi + penguncian field backend | M2/M4/M5–M7/M9/M12 |
| `app/Http/Controllers/ApiMemberController.php` | Tambah M1, M2, M4–M7, M9, M10, M11, M12; M3 dipertahankan bentuk lamanya | 12 endpoint anggota lengkap |
| `app/Http/Controllers/ApiLevelController.php` | Baru: L1/L3 baca klasifikasi | — |
| `app/Http/Controllers/DashboardController.php` | Baru: dashboard anggota + Admin | M-01/A-01 |
| `app/Http/Controllers/ProfileController.php` | Baru: profil sendiri (M-12) | — |
| `app/Http/Controllers/Admin/MemberController.php` | Baru: panel Admin anggota | A-02–A-04 |
| `app/Http/Controllers/Admin/LevelController.php` | Baru: panel Admin tingkatan + izin anggota | A-06 |
| `app/Models/MemberLevel.php` | Tambah relasi `members()` + `melatiLabel()` | Dipakai statistik + tampilan Melati |
| `app/Models/Account.php` | Tambah relasi `accountPermissions()` | Dipakai detail anggota |
| `app/Policies/MemberPolicy.php` | Tambah `viewAny`, `activate`, `duplicateCheck` | Otorisasi M1/M6/M9 |
| `app/Providers/AppServiceProvider.php` | Tambah view composer sidebar | Menu dinamis per klasifikasi/permission |
| `routes/web.php`, `routes/api.php` | Route Tahap 05 (web + API) | 53 route total (sebelumnya 24) |
| `resources/views/layouts/app.blade.php` | Sidebar dinamis + kartu identitas | Mengganti menu statis Tahap 04 |
| `resources/views/dashboard.blade.php` | Ditulis ulang: dashboard anggota | Mengganti placeholder Tahap 04 |
| `resources/views/admin/dashboard.blade.php`, `admin/members/*` (5), `admin/levels/*` (2), `profile/*` (2), `errors/*` (2), `partials/pagination.blade.php` | Baru: halaman Tahap 05 | — |
| `public/css/app.css` | Tambah `.table`, `.stats-grid`, `.stat-card`, sidebar, `select`/`textarea`, pagination, responsif | Token desain tidak berubah |
| `tests/Feature/MemberManagementTest.php`, `ProfileTest.php`, `DashboardTest.php` | Baru: 42 test Tahap 05 | Lihat §5 |
| `docs/reports/PHASE-05-REPORT.md` | Laporan tahap | Baru |

Tidak ada perubahan di luar scope Tahap 05: tidak ada modul Tahap 06–09 (cabang, materi/kegiatan, prestasi, UKT, laporan), tidak ada perubahan keputusan produk/sitemap, tidak ada migration baru, tidak ada perubahan allocator NBDTS.

## 5. Tes dan verifikasi

Perintah dijalankan di VM ini (PHP 8.3.6, Laravel 13.45.0, MySQL 8.0.46).

| Perintah/skenario | Hasil aktual | Bukti/catatan |
|---|---|---|
| `php artisan test` (semua) | **PASS — 81 lulus, 374 assertions, 12,94 dtk; 1 skipped** | 40 test Tahap 04 tetap lulus (regresi) + 42 test baru Tahap 05 (1 file data-provider = 11 kasus terkunci); skipped = uji konkurensi MySQL (butuh env, lihat baris berikut) |
| `PIMPDA145_MYSQL_TEST=1 PIMPDA145_TEST_DB_PASSWORD=... php artisan test --group=mysql` | **PASS — 1 lulus, 13 assertions** | Konkurensi NBDTS tidak berubah (allocator tidak disentuh) |
| `php artisan migrate:fresh --seed` (MySQL `pimpda145_dev`) | **PASS** | 18 tabel; 15 level, 47 permission; 0 akun setelah pembersihan verifikasi |
| `php artisan route:list` | **PASS** | 53 route |
| Verifikasi live-server (`php artisan serve` port 8001 + curl, cookie jar) | **PASS** | Admin 1.145: login pending → ganti password → `/dashboard` 302 ke `/admin` → `/admin`, `/admin/anggota`, `/admin/tingkatan`, `/profil-saya` 200; buat anggota web → NBDTS 2.145, redirect ke detail; `GET /api/v1/levels` 200 (15 klasifikasi); anggota 2.145: login → ganti password → `/dashboard` 200 berisi "Melati 1 (cokelat)"; `/admin` oleh anggota → **403**; `GET /api/v1/profile` → 200; `PATCH /api/v1/profile {nbdts: 99.145}` → **422** "Field nbdts tidak dapat diubah sendiri." |
| Akun verifikasi dihapus | **PASS** | `migrate:fresh --seed` ulang di dev setelah verifikasi; 0 akun, 15 level |

**Catatan verifikasi:** password sementara untuk verifikasi live-server dibuat lewat tinker dan dihapus bersama `migrate:fresh`; tidak ada kredensial yang tersisa di repo atau laporan. File cookie/token sementara di `/tmp` sudah dihapus.

**Bug yang ditemukan pengujian dan diperbaiki (bukan sekadar test yang diperbaiki):**

1. **Bentuk response M3 berubah** — `memberDetail()` awalnya mengembalikan struktur flat (`data.full_name`), memecahkan `PermissionTest::test_member_show_enforces_idor` Tahap 04 yang mengharapkan `data.member.full_name`. Perbaikan: kembalikan bentuk bersarang lama (`data.member` + `data.account`); test Tahap 05 disesuaikan ke bentuk tersebut.
2. **Method `MemberLevel` tertulis di luar class** (edit yang salah sasaran) → `ParseError` di semua test. Perbaikan: pindahkan `members()` dan `melatiLabel()` ke dalam class.

## 6. Keputusan yang masih menunggu

- **Import anggota massal: DITUNDA (deferred).** Belum disetujui; tetap di backlog Phase 01. Tidak ada endpoint/halaman import di Tahap 05.
- **U-001, U-002** — logo/aset resmi, desain/warna Melati Pendekar (masih placeholder teks netral).
- **U-004/N-001** — cakupan daftar anggota untuk Kader/Pendekar/Siswa: default aman dipertahankan (anggota hanya melihat profil sendiri; daftar anggota hanya Admin). Roster cabang menunggu Tahap 06 + keputusan U-004.
- **U-016/U-019** — data wali/anggota di bawah umur dan detail data wajib profil final: tanggal/tempat lahir dan data wali dikunci untuk edit-mandiri sampai diputuskan; Admin masih bisa mengoreksinya.
- **N-006, N-007, N-008** — sama seperti Tahap 04 (kunci otomatis belum aktif; kanal penyampaian password sementara menunggu; kebijakan kekuatan password formal menunggu).
- **L2/L4** — tambah/ubah klasifikasi tidak diimplementasikan (D-005: 15 klasifikasi tetap).
- **Foto profil** — `photo_path` ditolak untuk edit-mandiri di Tahap 05 karena belum ada penanganan upload file; unggah foto menunggu keputusan/implementasi tahap terkait.

## 7. Risiko/bug/pekerjaan tersisa

- **Tidak ada CHECK constraint** pada kolom status (warisan Tahap 04); penegakan di `Account::STATUSES` + `AccountService`.
- **PHP 8.3.6, bukan 8.2 (D-020)** — adaptasi terdokumentasi Tahap 04, tidak berubah.
- **VM restart menghapus instalasi sistem** (warisan Tahap 04): bila `php`/`mysql` hilang, ulangi `docs/setup/SETUP-LOCAL.md` §1–§3.
- **Repo Git belum ada commit** (ditunda sejak Tahap 00). Seluruh pekerjaan Tahap 04–05 masih untracked; `.env` dan `vendor/` sudah di-`.gitignore`. Tidak ada push ke GitHub pada tahap ini.
- **Menu modul Tahap 06–09 belum ada** (materi, kegiatan, prestasi, UKT, cabang, laporan, notifikasi): sidebar hanya menampilkan halaman yang benar-benar ada + catatan jujur untuk Kader/Pendekar. Menu akan bertambah per tahap.
- **Pencarian memakai `LIKE %q%`** — cukup untuk skala awal; bila anggota mencapai ribuan, pertimbangkan full-text index (dicatat, bukan dikerjakan sekarang).
- **Password sementara web** ditampilkan sekali lewat session flash di halaman detail anggota — Admin wajib menyerahkannya langsung; tidak dicatat di log.
- **PROJECT-STATUS.md tidak diubah** pada tahap ini (koordinator yang memperbarui status gerbang).

## 8. Exit criteria

- [x] Semua klasifikasi bekerja; menu sesuai effective permission; akses langsung diperiksa backend (403 teruji untuk Siswa ke `/admin`, IDOR profil anggota lain, dan endpoint tanpa izin).
- [x] Profil tunggal tidak terduplikasi (satu `members` per `account_id`, unique; deteksi duplikasi M9 + konfirmasi Admin).
- [x] Histori tetap ada (RankHistory + AuditLog di detail anggota/profil; append-only).
- [x] UI desktop/mobile konsisten (breakpoint kanonik 640/1024/1440; sidebar menjadi drawer di bawah 1024px; statistik 4→2→1 kolom).
- [x] Regresi auth Tahap 04 lulus (40 test Tahap 04 tetap hijau; 1 uji konkurensi MySQL lulus).
- [x] Tidak ada perubahan di luar scope yang tidak dijelaskan.
- [x] Dokumentasi diperbarui (laporan ini); bukti tes dilampirkan (§5).
- [ ] Status proyek diperbarui — diserahkan ke koordinator (bukan bagian tugas ini).

## 9. Permintaan persetujuan

Mohon pemilik proyek meninjau dan menyetujui Tahap 05 (Keanggotaan & dashboard) agar Tahap 06 (Cabang & pembinaan) dapat dimulai. **Tahap 05 belum dinyatakan Lulus** — status tetap Menunggu Review sampai ada persetujuan eksplisit pemilik. Tahap 06 **tidak** dimulai sebelum persetujuan ini.
