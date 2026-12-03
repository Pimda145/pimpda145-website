# Test Report — Tahap 10

Tanggal: 2026-12-03
Environment: VM dev — PHP 8.3.6, Laravel 13, MySQL 8.0.46, SQLite `:memory:`
Commit basis: `439110e8` (Phase 09) + perbaikan Tahap 10 (belum di-push saat laporan ini ditulis)

## Ringkasan

- Pass: **196** (194 SQLite + 2 grup MySQL)
- Fail: **0**
- Skipped: **2** (dua tes grup MySQL yang di-skip pada run SQLite; keduanya lulus saat dijalankan dengan grup MySQL)
- Not run: E2E browser, walkthrough keyboard sungguhan, render tablet/mobile sungguhan (lihat §4)
- Assertions total: **1225** (1205 SQLite + 20 MySQL)

## 1. Hasil per perintah

| Perintah/skenario | Hasil aktual | Bukti/catatan |
|---|---|---|
| `php artisan test` (awal Tahap 10, baseline Phase 09) | 161 lulus / 1087 assertions, 2 skipped | Baseline sebelum perbaikan Tahap 10 |
| `php artisan test --group=mysql` (baseline) | 2 lulus / 20 assertions | NBDTS konkuren + race kuota UKT |
| `php artisan test --filter=ClassificationAccessTest` (baru) | 33 lulus / 118 assertions | 15 level × dashboard + levels API; Siswa ditolak cabang/Admin; 10 level Kader/Pendekar buka cabang; header keamanan |
| `php artisan test` (akhir Tahap 10) | **194 lulus / 1205 assertions, 2 skipped** | 161 baseline + 33 baru, 0 gagal |
| `php artisan test --group=mysql` (akhir) | **2 lulus / 20 assertions** | Regresi konkuren tetap hijau |
| `composer audit` (percobaan 1) | NOT RUN — timeout jaringan Packagist (curl error 28, 10 dtk) | Bukan hasil produk; diulang |
| `composer audit` (ulangan) | **Tidak ada advisory kerentanan** | `No security vulnerability advisories found.` |
| `migrate:status` MySQL dev | 59 tabel, semua Ran | — |
| Backup/restore drill (dev) | **Lulus** — dump 118.080 byte, restore ke DB scratch `pimpda145_restore_test`: 59 tabel = 59 tabel; members 1=1, member_levels 15=15, accounts 1=1; DB scratch dihapus | Hanya dev; bukan data nyata |

## 2. Smoke test live-server (curl, port 8131, MySQL dev)

Akun QA sementara `926461.145` (Admin) dan `927839.145` (Siswa 1),
dibuat via factory di DB dev dan dihapus paksa setelah tes.

| Skenario | Hasil yang diharapkan | Hasil aktual | Status |
|---|---|---|---|
| Beranda tamu | 200 | 200 | PASS |
| Halaman login | 200 | 200 | PASS |
| CSS `css/app.css` | 200 | 200 | PASS |
| `/admin` tamu | 302 (redirect login) | 302 | PASS |
| File privat `/storage/uji-privat.txt` (file ADA) | 403 | 403 | PASS |
| Login Admin | 302 (berhasil) | 302 | PASS |
| Admin `/admin`, `/admin/laporan`, `/admin/antrean`, `/admin/pengaturan`, `/admin/audit-log`, `/admin/backup`, `/notifikasi` | 200 | 200 semua | PASS |
| Admin API `auth/me`, `admin/queues`, `reports/members` | 200 | 200 semua | PASS |
| Logout tanpa token CSRF | 419 | 419 | PASS |
| Logout dengan token CSRF | 200 | 200 | PASS |
| API `auth/me` setelah logout | 401 | 401 | PASS |
| Login Siswa | 302 | 302 | PASS |
| Siswa `/dashboard`, `/ukt`, `/prestasi` | 200 | 200 | PASS |
| Siswa `/admin`, `/admin/laporan` | 403 | 403 | PASS |
| Siswa API `reports/members` | 403 | 403 | PASS |
| Siswa API `levels` | 200 | 200 | PASS |
| Tamu API `auth/me`, `members` | 401 | 401 | PASS |
| Cookie sesi | HttpOnly, SameSite=lax, Path=/ | Sesuai (Secure tidak ada — wajar di HTTP lokal; wajib true di produksi) | PASS |

Catatan: satu percobaan logout-dengan-token sempat 419 karena token
diambil dari `/dashboard` yang me-redirect untuk Admin (badan respons
kosong → token kosong). Bukan bug produk — diulang dengan token dari
`/admin` dan hasilnya 200.

## 3. Pemeriksaan statis keamanan

| Pemeriksaan | Hasil |
|---|---|
| Output Blade tanpa escape `{!!` | 0 kemunculan di `resources/views` dan `app/` |
| `whereRaw`/`selectRaw` tanpa binding | 0 — semua memakai binding parameter |
| `dd()`/`dump()`/log password di `app/` | 0 |
| Kredensial nyata di file ter-commit | 0 (dua hit grep adalah nama variabel env + placeholder, bukan nilai) |
| Rute web tanpa auth | Hanya halaman publik + login/reset tamu (sesuai desain) |
| Rute API tanpa auth | Hanya `api/v1/files/{asset}` (otorisasi di dalam `FileService::canDownload`) + endpoint publik (hanya data terbit) |
| Middleware `account.active` | Terpasang di grup web + API terautentikasi |

## 4. Batasan pengujian (jujur)

- **E2E browser: NOT RUN.** Tidak ada tool browser otomasi di
  lingkungan ini. Alur end-to-end tercakup oleh feature test
  (khususnya `UktEndToEndTest`) dan smoke curl di atas.
- **Walkthrough keyboard & render tablet/mobile sungguhan: NOT RUN.**
  Fokus terlihat (`:focus-visible`), hamburger memakai `aria-label` +
  `aria-expanded`, dan media query kanonik terverifikasi statis.
- **Performansi/beban: NOT RUN.** Tidak ada target beban yang
  diputuskan; pagination ada di daftar (15/halaman) dan ekspor
  dibatasi permission.
- **UAT oleh pemilik proyek: NOT RUN.** Skenario draf ada di
  `docs/qa/UAT-SCENARIOS.md`, menunggu persetujuan pemilik.

## 5. Aksesibilitas — kontras (dihitung, bukan diklaim)

Pasangan token kanonik DESIGN-TOKENS.md §2.4 (setelah penyelarasan
CSS Tahap 10):

| Pasangan | Rasio | Minimum | Status |
|---|---|---|---|
| Teks utama / permukaan | 17.07:1 | 4.5:1 | Lulus |
| Teks sekunder / permukaan | 7.26:1 | 4.5:1 | Lulus |
| Teks sekunder / latar halaman | 6.65:1 | 4.5:1 | Lulus |
| Teks inverse / aksen | 7.82:1 | 4.5:1 | Lulus |
| Teks danger / latar error | 7.51:1 | 4.5:1 | Lulus |
| Teks sukses / latar sukses | 6.94:1 | 4.5:1 | Lulus |
| Teks disabled / permukaan | 2.75:1 | — | Dikecualikan WCAG (elemen nonaktif) |

## 6. Bug ditemukan

Lihat `docs/qa/BUG-REGISTER.md` — 5 bug/perbaikan Tahap 10
(1 High, 3 Medium, 1 Low), semuanya diperbaiki dan dites ulang.
Tidak ada bug terbuka dari Tahap 10.
