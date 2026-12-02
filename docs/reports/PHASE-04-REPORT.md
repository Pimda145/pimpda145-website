# Laporan Tahap 04 — Fondasi Aplikasi, Database, Authentication, Authorization

Tanggal: 2026-12-02  
Branch/commit: `main`, **belum ada commit** (initial commit ditunda sejak Tahap 00 menunggu persetujuan pemilik/identitas Git)  
Status: **Menunggu Review**

## 1. Tujuan tahap

Membangun fondasi aplikasi Laravel yang dapat dijalankan (tahap coding pertama), hanya scope Tahap 04 sesuai `prompts/PHASE-04-FOUNDATION-AUTH.md`:

- Struktur aplikasi Laravel sesuai arsitektur yang disetujui (D-020: PHP + Laravel + MySQL).
- Koneksi database dan migrasi inti Tahap 1 Migration Plan (akun, anggota, klasifikasi, permission, NBDTS, pengaturan, sesi, token reset, audit).
- Alokator NBDTS yang concurrency-safe, unik, permanen, tidak dipakai ulang.
- Login/logout, session, status akun, hashing password, reset password aman, rate limiting.
- Permission service/policy backend dan audit log dasar perubahan akun/level/permission.
- Test unit/integration/API untuk jalur sukses, gagal, dan unauthorized (termasuk uji konkuren NBDTS).
- Menyelesaikan catatan Tahap 03: satu set breakpoint kanonik.

## 2. Pekerjaan yang benar-benar dilakukan

- **Breakpoint kanonik (catatan Tahap 03):** satu set ditetapkan — batas band **640 / 1024 / 1440**; 768 dan 1280 adalah titik penyesuaian intra-band, bukan batas band; token baru `--breakpoint-2xl: 1440px`. `docs/design/DESIGN-TOKENS.md` §6.2 dan `docs/design/RESPONSIVE-MATRIX.md` §1 diperbarui agar konsisten.
- **Environment:** PHP, Composer, MySQL tidak tersedia di VM (temuan Tahap 00). Diinstal via apt (repo resmi Ubuntu 24.04): **PHP 8.3.6, Composer 2.7.1, MySQL 8.0.46**. MySQL dijalankan manual (`mysqld --user=mysql --daemonize`) karena service ditolak `policy-rc.d`. Database `pimpda145_dev` dan `pimpda145_test` + user `pimpda145` dibuat; password acak hanya di `.env` lokal (tidak di-commit, tidak ditulis di laporan).
- **Insiden di tengah tahap:** VM di-restart oleh runtime; instalasi apt (di luar `~/workspace`) hilang, termasuk password database di `/tmp`. File proyek di `~/workspace` selamat. PHP/Composer/MySQL **diinstal ulang** (versi sama), database dan user dibuat ulang dengan password acak baru, `.env` diperbarui. Lihat §7.
- **Scaffold Laravel 13.45.0** (`laravel/framework ^13.17`, `php ^8.3`, PHPUnit 12.5.12) via `composer create-project`, disalin ke repo; `composer install` selesai.
- **15 migrasi inti** (timestamp `2026_12_02_150000`–`151300`): `member_levels`, `permissions`, `accounts`, `nbdts_counters`, `nbdts_allocations`, `members`, `level_permissions`, `account_permissions`, `rank_histories` (tanpa `ukt_event_id` — ditunda ke Tahap 4 Migration Plan §4.9a), `system_settings`, `sessions`, `password_reset_tokens`, `jobs`+`failed_jobs`, `audit_logs` (dimajukan dari Tahap 5 karena Tahap 04 butuh audit log). Migrasi bawaan `users` dan `jobs` Laravel dihapus; `cache` dipertahankan. **Tidak ada CHECK constraint** di kolom status (agar migrasi identik MySQL dan SQLite); status ditegakkan via `Account::STATUSES` + guard transisi `AccountService` — penyimpangan terdokumentasi.
- **Model (11):** `Account` (Authenticatable, `getAuthPassword()` → `password_hash`), `Member`, `MemberLevel`, `Permission` (47 kunci dari API-CONTRACTS §2.3), `LevelPermission`, `AccountPermission`, `NbdtsCounter`, `NbdtsAllocation`, `RankHistory`, `SystemSetting`, `AuditLog`.
- **Service:** `AuditService`; `PermissionService` (effective permission = permission klasifikasi + override akun dengan kedaluwarsa; guard anti-penguncian Admin terakhir); `NbdtsAllocator` (satu transaksi, `SELECT ... FOR UPDATE` pada counter id=1, reserved→allocated, nomor commit tidak pernah dipakai ulang, rollback tanpa akun parsial); `AccountService` (buat akun, `changeStatus` dengan transisi diizinkan + invalidasi sesi + audit, `issueTemporaryPassword` 12 karakter, `changePassword`); `PasswordResetService` (token acak 64 karakter, di-hash, kedaluwarsa 60 menit, satu kali pakai, tidak pernah dilog).
- **Policy/middleware/request:** `MemberPolicy`; middleware `EnsureAccountActive`; FormRequest `LoginRequest` (regex NBDTS `^\d+\.145$`), `ChangePasswordRequest`, `ForgotPasswordRequest`, `ResetPasswordRequest`, `UpdateLevelPermissionsRequest`, `StoreAccountOverrideRequest`.
- **Controller:** `AuthController` (login/logout web, ganti password pertama, lupa/reset; pesan error generik; RateLimiter 5/menit + `throttle:5,1`); `ApiAuthController` (`/api/v1/auth/me`, logout); `ApiPermissionController` (L5–L10); `ApiMemberController` (M3 profil + IDOR policy; reset password Admin mengembalikan password sementara **sekali**).
- **Perintah Artisan:** `pimpda145:create-admin` — NBDTS dialokasikan otomatis, password diminta interaktif (tersembunyi, tidak dicetak/dilog), `must_change_password=true`. Tidak ada kredensial Admin hard-coded di mana pun.
- **Konfigurasi:** `config/auth.php` → model `Account`; disk `private` (`storage/app/private`); `bootstrap/app.php` (rute api, alias `account.active`, grup api memakai sesi web + CSRF — lihat bug #5 di §7); `config/pimpda145.php` (sufiks `.145`, password min 8, throttle 5/1, reset 60 menit, nilai lockout `null` = belum diputuskan N-006); `config/app.php` timezone via `APP_TIMEZONE`; `.env.example` ditulis ulang tanpa secret.
- **Rute:** 24 rute terverifikasi (`php artisan route:list`): web (`/`, `/login`, `/logout`, `/lupa-password`, `/reset-password/{token}`, `/ganti-password`, `/dashboard`) + `/api/v1/*`.
- **View + CSS:** layout `app.blade.php` (header, hamburger/sidebar per D-015), `home`, `dashboard`, `auth/login`, `auth/change-password`, `auth/forgot-password`, `auth/reset-password`; `public/css/app.css` dengan design token (palet netral, aksen `#33566B` ditandai **bukan** warna resmi, breakpoint kanonik).
- **Seeder:** 15 klasifikasi, 47 permission, 192 `level_permissions`, 8 `system_settings`. Admin mendapat semua permission; Siswa: profil/material/prestasi/sertifikat/UKT; Kader: + modul cabang (D-009); Pendekar: + `branch.evaluation.view.sensitive`. `branch.create/edit/archive` hanya Admin sebagai default sementara. Tidak ada data anggota/cabang/operasional; tidak ada akun yang dibuat seeder.
- **Factory:** `AccountFactory` (NBDTS 900001+ agar tidak bentrok dengan allocator; state `level()`, `admin()`, `suspended()`, `pendingActivation()`).
- **Dokumentasi setup:** `docs/setup/SETUP-LOCAL.md` (instalasi, `.env`, migrasi, tes, rollback).

## 3. Deliverable dan bukti

| Deliverable | Lokasi | Status | Catatan |
|---|---|---|---|
| Breakpoint kanonik | `docs/design/DESIGN-TOKENS.md` §6.2, `docs/design/RESPONSIVE-MATRIX.md` §1 | ADA | Batas band 640/1024/1440; 768/1280 intra-band; token `--breakpoint-2xl` |
| Fondasi Laravel 13 | `app/`, `bootstrap/`, `config/`, `routes/`, `resources/`, `public/` | ADA | Laravel 13.45.0, PHP 8.3.6 |
| Migrasi inti (15) | `database/migrations/2026_12_02_1500*–1513*` | ADA | 18 tabel setelah migrate (15 inti + cache, cache_locks, migrations) |
| Model, service, policy, middleware | `app/Models/`, `app/Services/`, `app/Policies/`, `app/Http/` | ADA | 11 model, 5 service, 1 policy, 1 middleware, 6 FormRequest, 4 controller |
| Seeder + factory | `database/seeders/`, `database/factories/AccountFactory.php` | ADA | 15 level, 47 permission, 192 level_permissions, 8 settings |
| Perintah Admin awal | `app/Console/Commands/CreateAdminCommand.php` | ADA | Interaktif; tanpa hard-code kredensial |
| Test | `tests/Feature/` (7 file), `tests/Support/allocate_nbdts.php` | ADA | 40 test, 182 assertions — lihat §5 |
| Panduan setup lokal | `docs/setup/SETUP-LOCAL.md` | ADA | Instalasi, `.env`, migrasi, tes, rollback |
| Laporan tahap | `docs/reports/PHASE-04-REPORT.md` | ADA | Dokumen ini |
| Status proyek | `PROJECT-STATUS.md` | DIPERBARUI | Tahap 04 → Menunggu Review (bukan Lulus) |

## 4. File yang berubah

| File | Alasan perubahan | Dampak |
|---|---|---|
| `docs/design/DESIGN-TOKENS.md` §6.2, `docs/design/RESPONSIVE-MATRIX.md` §1 | Rekonsiliasi breakpoint Tahap 03 | Satu set kanonik; CSS memakai token yang sama |
| `PROJECT-STATUS.md` | Tahap 04 selesai → Menunggu Review + baris log | Bukan Lulus; gerbang tetap menunggu pemilik |
| `composer.json`, `composer.lock`, `package.json`, `phpunit.xml`, `vite.config.js` | Scaffold Laravel 13 | Fondasi aplikasi |
| `bootstrap/app.php` | Rute api, alias `account.active`, grup api = sesi + CSRF (+ perbaikan bug #5) | API memakai sesi web terenkripsi |
| `config/auth.php`, `config/filesystems.php`, `config/pimpda145.php`, `config/app.php` | Provider `Account`, disk `private`, konfigurasi Tahap 04, timezone env | — |
| `.env.example` | Template tanpa secret | `.env` lokal tidak di-commit |
| `database/migrations/2026_12_02_1500*–1513*` (15 file) | Skema inti Tahap 04 | 18 tabel di MySQL |
| `database/seeders/*` (5 file), `database/factories/AccountFactory.php` | Data referensi + factory test | Seeder tidak membuat akun |
| `app/Models/*` (11), `app/Services/*` (5), `app/Policies/MemberPolicy.php`, `app/Http/Middleware/EnsureAccountActive.php`, `app/Http/Requests/*` (6), `app/Http/Controllers/*` (5), `app/Console/Commands/CreateAdminCommand.php` | Implementasi fondasi/auth/permission | Scope Tahap 04 saja |
| `routes/web.php`, `routes/api.php` | 24 rute | — |
| `resources/views/layouts/app.blade.php`, `resources/views/{home,dashboard,auth/*}.blade.php`, `public/css/app.css` | Halaman auth + dashboard dasar | Token desain netral; bukan aset resmi |
| `tests/Feature/*` (7 file), `tests/Support/allocate_nbdts.php` | Test Tahap 04 | Lihat §5 |
| `docs/setup/SETUP-LOCAL.md` | Panduan setup & rollback | Baru |
| `docs/reports/PHASE-04-REPORT.md` | Laporan tahap | Baru |

Tidak ada perubahan di luar scope Tahap 04: tidak ada modul Tahap 05–09, tidak ada perubahan keputusan produk/sitemap/aset resmi.

## 5. Tes dan verifikasi

Perintah dijalankan di VM ini setelah instalasi ulang environment (PHP 8.3.6, Composer 2.7.1, MySQL 8.0.46, Laravel 13.45.0).

| Perintah/skenario | Hasil aktual | Bukti/catatan |
|---|---|---|
| `php artisan test` (semua) | **PASS — 40 lulus, 182 assertions, 11,54 dtk** | 39 test SQLite `:memory:` + 1 test konkurensi MySQL |
| `php artisan test --exclude-group=mysql` | **PASS — 39 lulus, 169 assertions** | NBDTS, auth, reset password, permission/IDOR, migrasi, create-admin, CSRF (registrasi middleware) |
| `PIMPDA145_MYSQL_TEST=1 PIMPDA145_TEST_DB_PASSWORD=... php artisan test --group=mysql` | **PASS — 1 lulus, 13 assertions** | 10 worker paralel → NBDTS 1.145–10.145 unik & berurutan; diverifikasi dari output worker DAN isi `pimpda145_test.accounts` |
| `php artisan migrate:fresh --seed` (MySQL `pimpda145_dev`) | **PASS** | 18 tabel; 15 level, 47 permission, 192 level_permissions, 8 settings |
| `php artisan migrate:rollback --force` lalu `php artisan migrate --force` (`pimpda145_test`) | **PASS** | Rollback semua batch; migrate ulang 15 Ran |
| `php artisan migrate:fresh --seed` (`pimpda145_test`) | **PASS** | 18 tabel; 15 level, 47 permission |
| Verifikasi live-server (`php artisan serve` + curl, cookie jar) | **PASS** | Login salah → 302 ke /login; login benar (pending) → 302 ke /ganti-password; ganti password → 302 ke /dashboard; dashboard → 200; `/api/v1/auth/me` → 200 (JSON akun 1.145, level admin); logout API tanpa token CSRF → **419**; dengan token → **200**; `/api/v1/auth/me` setelah logout → **401**; dashboard tanpa login → 302 |
| File privat tidak tersaji publik | **PASS** | File di `storage/app/private/uji-privat.txt` yang benar-benar ada → `GET /storage/uji-privat.txt` = **403** (tanpa login). File uji dihapus setelahnya. |
| `php artisan route:list` | **PASS** | 24 rute |

**Catatan verifikasi CSRF:** Laravel sengaja menonaktifkan pemeriksaan CSRF saat PHPUnit berjalan (`PreventRequestForgery::runningUnitTests()`), jadi status 419 tidak dapat diuji in-process. Yang diuji PHPUnit adalah keanggotaan grup middleware rute (`ApiCsrfTest`); penolakan 419 yang sebenarnya dibuktikan lewat curl live-server di atas.

**Bug yang ditemukan pengujian dan diperbaiki (bukan sekadar test yang diperbaiki):**

1. **Deadlock alokasi NBDTS konkuren** — pada database segar, 10 worker bersamaan semua mencoba `INSERT nbdts_counters id=1` (pembuatan lazy) → `SQLSTATE[40001] Deadlock`. Perbaikan: baris counter (id=1, next_number=1) diinisialisasi di **migrasi**; jalur lazy di allocator dibuat tahan balapan (tangkap `QueryException` lalu baca ulang baris). Setelah perbaikan, uji konkurensi lulus.
2. **Token reset kedaluwarsa tidak pernah ditolak** — `now()->diffInMinutes($created_at)` di Carbon 3 mengembalikan nilai bertanda (negatif untuk waktu lampau), jadi `-61 > 60` selalu salah. Perbaikan: diff absolut di `PasswordResetService`.
3. **API selalu 401** — grup middleware `api` tidak memuat `EncryptCookies`, padahal cookie sesi terenkripsi; `StartSession` membaca nilai terenkripsi sebagai ID sesi sehingga sesi tidak pernah ditemukan. Perbaikan: `EncryptCookies` di-prepend pertama di `bootstrap/app.php`. Ditemukan lewat verifikasi live-server (test PHPUnit dengan `actingAs` tidak menangkap ini karena melewati cookie).
4. **`Account::factory()` tidak ada** — model `Account` belum memakai trait `HasFactory`. Perbaikan: tambah trait.
5. **`$this->authorize()` tidak ada** — `Controller` dasar Laravel 13 kosong tanpa trait `AuthorizesRequests`. Perbaikan: tambah trait di `app/Http/Controllers/Controller.php` (berdampak ke `ApiMemberController::show` dan `resetPassword`).

## 6. Keputusan yang masih menunggu

- **N-006** — nilai ambang kunci otomatis akun (saat ini `null` di `config/pimpda145.php`; hanya rate limit 5/menit + kunci manual Admin yang aktif).
- **N-007** — kanal penyampaian token reset (email/saluran eksternal). Jalur kerja saat ini: Admin menerbitkan password sementara dan menyerahkan langsung.
- **N-008** — kebijakan kekuatan password formal (saat ini batas teknis min 8 karakter).
- **U-001, U-002** — logo/aset resmi, desain/warna Melati Pendekar (masih placeholder netral).
- **U-004–U-020** — lihat `docs/product/OPEN-DECISIONS.md` dan `PROJECT_DECISIONS.md` (cabang, UKT, biaya, pejabat, hosting U-015, dll). Semua nilai belum diputuskan tetap berupa konfigurasi/placeholder, tidak di-hard-code.

## 7. Risiko/bug/pekerjaan tersisa

- **PHP 8.3.6, bukan 8.2 (D-020):** repo resmi Ubuntu 24.04 hanya menyediakan PHP 8.3. Laravel 13 membutuhkan `^8.2`, jadi 8.3 memenuhi syarat sebagai adaptasi terdokumentasi. Bila hosting produksi memakai PHP 8.2, perlu verifikasi ulang.
- **VM restart menghapus instalasi sistem:** instalasi apt (PHP/Composer/MySQL) berada di luar `~/workspace` sehingga hilang saat VM di-restart/diganti — terjadi sekali selama Tahap 04 dan sudah diinstal ulang dengan versi yang sama. Password database baru dibuat dan hanya tersimpan di `/tmp/pimpda145_db_pass.txt` (chmod 600) + `.env` lokal; bila VM restart lagi, ulangi `docs/setup/SETUP-LOCAL.md` §1–§3. File proyek di `~/workspace` tidak terdampak.
- **Tidak ada CHECK constraint** pada kolom status (disengaja, agar migrasi identik MySQL/SQLite); penegakan di `Account::STATUSES` + `AccountService`.
- **Kunci otomatis akun belum aktif** (N-006); hanya rate limit + kunci manual.
- **`pimpda145:create-admin` butuh TTY interaktif:** prompt Laravel Prompts gagal bila stdin di-pipe (`NonInteractiveValidationException`). Ini by design (password tidak boleh lewat argumen), tapi perintah tidak bisa di-script; dokumentasikan bila perlu otomatisasi.
- **File publik belum dilayani:** `php artisan storage:link` belum dijalankan; file di `storage/app/public` saat ini juga 403 lewat rute `/storage/*` (perilaku default Laravel 13). Penyajian file publik diputuskan di tahap terkait (bukan Tahap 04).
- **Repo Git belum ada commit** (ditunda sejak Tahap 00). Seluruh pekerjaan Tahap 04 masih untracked; `.env` dan `vendor/` sudah di-`.gitignore`.
- **Sesi database menumpuk:** setiap request anonim membuat baris sesi baru (normal; dibersihkan oleh garbage collection sesi, lifetime 120 menit).
- **Tidak ada data produksi** — database dev/test hanya berisi data referensi + akun uji yang sudah dihapus (`migrate:fresh --seed` terakhir: 0 akun).

## 8. Exit criteria

- [x] Semua exit criteria tahap diperiksa.
- [x] Tidak ada perubahan di luar scope yang tidak dijelaskan.
- [x] Dokumentasi/status diperbarui (`SETUP-LOCAL.md`, `PHASE-04-REPORT.md`, `PROJECT-STATUS.md` → Menunggu Review).
- [x] Bukti tes dilampirkan (§5 — semua angka adalah hasil aktual perintah yang dijalankan, bukan perkiraan).

## 9. Permintaan persetujuan

Mohon pemilik proyek meninjau dan menyetujui Tahap 04 (fondasi aplikasi, database, authentication, authorization) agar Tahap 05 (Keanggotaan & dashboard) dapat dimulai. **Tahap 04 belum dinyatakan Lulus** — status tetap Menunggu Review sampai ada persetujuan eksplisit pemilik. Tahap 05 **tidak** dimulai sebelum persetujuan ini.

Catatan tindak lanjut di luar Tahap 04 (untuk agen utama, bukan bagian dari persetujuan tahap ini): pemilik proyek meminta proyek dibuka di VS Code lewat repo GitHub setelah Tahap 04 selesai (bukan zip). GitHub sudah terhubung sebagai **Pimda145** (terverifikasi 2026-12-02, 0 repo publik); pemilik masih perlu memilih repositori untuk Muse GitHub App lewat tautan instalasi sebelum repo dapat dibuat/di-push.
