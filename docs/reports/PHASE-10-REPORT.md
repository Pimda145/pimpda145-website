# Laporan Tahap 10 — QA, Keamanan, Aksesibilitas & UAT

Tanggal: 2026-12-03
Branch/commit: main — repo GitHub https://github.com/Pimda145/pimpda145-website, commit `429018b6355319945bc9bb5cc8e8356094e3620a` ("Phase 10: QA, security and UAT", 475 file); perbaikan Tahap 10 di-push (lihat §3)
Status: Menunggu Review

## 1. Tujuan tahap

Memverifikasi kesiapan sistem secara menyeluruh sebelum release
candidate — bukan menambah fitur (prompts/PHASE-10-QA-SECURITY.md):
test matrix dari TRACEABILITY-MATRIX.md dan TEST-STRATEGY.md; unit,
integration, feature/API, E2E, regression, security, responsive, dan
accessibility test; semua klasifikasi dan akses backend; NBDTS
concurrency; backup/restore drill; review dependency; bug register;
UAT dengan skenario yang disetujui pemilik proyek.

## 2. Pekerjaan yang benar-benar dilakukan

- **Status**: Tahap 09 → Lulus (persetujuan pemilik 2026-12-03);
  Tahap 10 → Sedang Dikerjakan, lalu Menunggu Review.
- **Test matrix & plan**: `docs/qa/TEST-PLAN.md`,
  `docs/qa/TEST-MATRIX.md` — 18 REQ tertelusur ke file tes; matriks
  permission 15 klasifikasi; matriks keamanan; matriks aksesibilitas.
- **Tes penuh dijalankan**: SQLite 194 lulus / 1205 assertions
  (baseline 161 + 33 baru Tahap 10), grup MySQL 2 lulus / 20 assertions
  → **total 196 lulus / 1225 assertions, 0 gagal**.
- **Tes baru Tahap 10**: `tests/Feature/ClassificationAccessTest.php`
  (33 tes) — menutup celah cakupan: 5 level yang belum pernah dibuat
  sebagai akun dalam tes apa pun (siswa_4, kader_kepala,
  pendekar_madya, pendekar_kepala, pendekar_utama) kini diuji
  dashboard + levels API-nya; Siswa ditolak cabang/Admin; semua
  Kader/Pendekar membuka modul cabang (D-009); header keamanan.
- **Smoke live-server** (curl, port 8131, MySQL dev, akun QA sementara
  yang dihapus setelahnya): 25 pemeriksaan — beranda/login/CSS 200,
  `/admin` tamu 302, file privat 403 walau file ada, semua halaman
  Admin 200, API Admin 200, Siswa `/admin` 403, logout tanpa token
  419 / dengan token 200, API setelah logout 401, tamu API 401.
- **Backup/restore drill (dev saja)**: `mysqldump` 118.080 byte →
  restore ke DB scratch → 59 tabel = 59 tabel, members 1=1,
  member_levels 15=15, accounts 1=1; DB scratch dihapus.
- **Dependency audit**: `composer audit` — percobaan pertama gagal
  (timeout jaringan Packagist, bukan hasil produk); ulangan:
  **tidak ada advisory kerentanan**.
- **Security review**: `docs/qa/SECURITY-REVIEW.md` — grep statis:
  0 output Blade tanpa escape, 0 raw SQL tanpa binding, 0
  `dd()`/log password, 0 kredensial nyata di file ter-commit; cookie
  sesi HttpOnly + SameSite=lax terverifikasi di header live-server.
- **Aksesibilitas**: semua `<img>` punya `alt`; kontras token
  dihitung (bukan diklaim) — semua pasangan ≥ 4.5:1; fokus
  `:focus-visible` ada; media query kanonik 640/1024/1440 ada.
- **Perbaikan hardening (5 bug, semua diperbaiki + retest)** — lihat
  `docs/qa/BUG-REGISTER.md`: header keamanan (High), drift token CSS
  (Medium), 12 input tanpa nama aksesibel (Medium), `.env.example`
  `APP_DEBUG=true` (Low), celah cakupan tes 5 level (Medium).
- **SETUP-LOCAL.md §10 (baru)**: varian XAMPP Windows yang sudah
  terbukti jalan di laptop pemilik (root tanpa password, DB
  `pimpda145_dev`, Admin `1.145`, `php artisan serve`, perangkap
  ekstensi `zip` Composer). Perilaku laptop tidak diubah.
- **UAT**: `docs/qa/UAT-SCENARIOS.md` — 17 skenario **DRAF, belum
  disetujui, belum dieksekusi**. UAT tidak dinyatakan lulus.
- **Release candidate**: `docs/qa/RELEASE-CANDIDATE.md` — kandidat
  belum disetujui; prasyarat go-live dicantumkan (U-020, U-015, UAT,
  konfigurasi produksi, CSP, `expose_php`).

## 3. Deliverable dan bukti

| Deliverable | Lokasi | Status | Catatan |
|---|---|---|---|
| Laporan tahap | `docs/reports/PHASE-10-REPORT.md` | ADA | Dokumen ini |
| Test plan | `docs/qa/TEST-PLAN.md` | ADA | — |
| Test matrix | `docs/qa/TEST-MATRIX.md` | ADA | 18 REQ, matriks permission/keamanan/a11y |
| Test report | `docs/qa/TEST-REPORT.md` | ADA | 196 lulus / 1225 assertions |
| Security review | `docs/qa/SECURITY-REVIEW.md` | ADA | 1 High diperbaiki, 0 Critical |
| Bug register | `docs/qa/BUG-REGISTER.md` | ADA | 5 diperbaiki, 0 terbuka |
| Skenario UAT | `docs/qa/UAT-SCENARIOS.md` | ADA | DRAF — belum disetujui/dieksekusi |
| Release candidate notes | `docs/qa/RELEASE-CANDIDATE.md` | ADA | Kandidat belum disetujui |
| Middleware header keamanan | `app/Http/Middleware/SecurityHeaders.php` + `bootstrap/app.php` | ADA | Baru Tahap 10 |
| Tes klasifikasi | `tests/Feature/ClassificationAccessTest.php` | ADA | 33 tes baru |
| Perbaikan a11y | 4 view (`admin/branches/show`, `admin/gallery/show`, `admin/ukt/show`, `ukt/exam`) | ADA | 12 aria-label |
| Penyelarasan token CSS | `public/css/app.css` | ADA | Nilai = DESIGN-TOKENS.md |
| Hardening `.env.example` | `.env.example` | ADA | `APP_DEBUG=false`, `SESSION_SECURE_COOKIE` |
| Panduan setup XAMPP | `docs/setup/SETUP-LOCAL.md` §10 | ADA | Varian laptop pemilik |
| Push GitHub | https://github.com/Pimda145/pimpda145-website | ADA | Commit `429018b6355319945bc9bb5cc8e8356094e3620a` "Phase 10: QA, security and UAT", 475 file; remote head terverifikasi via `list_commits`; sync record 11 entri |

## 4. File yang berubah

| File | Alasan perubahan | Dampak |
|---|---|---|
| `app/Http/Middleware/SecurityHeaders.php` | Header keamanan dasar (baru) | Semua respons mendapat X-Frame-Options, X-Content-Type-Options, Referrer-Policy |
| `bootstrap/app.php` | Daftarkan middleware global | — |
| `tests/Feature/ClassificationAccessTest.php` | Cakupan 15 klasifikasi + header (baru) | 33 tes |
| `public/css/app.css` | Selaraskan nilai token ke DESIGN-TOKENS.md | Warna nyaris identik; kontras tetap ≥ 4.5:1 |
| `resources/views/admin/branches/show.blade.php` | aria-label 4 input | Aksesibilitas |
| `resources/views/admin/gallery/show.blade.php` | aria-label 1 input | Aksesibilitas |
| `resources/views/admin/ukt/show.blade.php` | aria-label 7 input/select | Aksesibilitas |
| `resources/views/ukt/exam.blade.php` | aria-label textarea esai | Aksesibilitas |
| `.env.example` | Hardening default | Setup baru lebih aman |
| `docs/setup/SETUP-LOCAL.md` | §10 varian XAMPP Windows | Dokumentasi |
| `docs/qa/*` (7 file baru) | Deliverable Tahap 10 | Dokumentasi QA |
| `PROJECT-STATUS.md` | Tahap 09 Lulus, Tahap 10 Menunggu Review | Status proyek |

## 5. Tes dan verifikasi

| Perintah/skenario | Hasil aktual | Bukti/catatan |
|---|---|---|
| `php artisan test` (baseline) | 161 lulus / 1087 assertions, 2 skipped | Sebelum perbaikan Tahap 10 |
| `php artisan test --filter=ClassificationAccessTest` | 33 lulus / 118 assertions | Tes baru Tahap 10 |
| `php artisan test` (akhir) | **194 lulus / 1205 assertions, 2 skipped, 0 gagal** | 161 + 33 |
| `php artisan test --group=mysql` | **2 lulus / 20 assertions** | NBDTS konkuren + race kuota UKT |
| `composer audit` | Tidak ada advisory | Percobaan pertama timeout jaringan; ulangan berhasil |
| Backup/restore drill (dev) | Lulus — 59 tabel, jumlah baris cocok | DB scratch dihapus |
| Smoke live-server (25 pemeriksaan) | Semua sesuai harapan | Lihat TEST-REPORT.md §2 |
| Kontras token (dihitung) | 17.07 / 7.26 / 6.65 / 7.82 / 7.51 / 6.94 : 1 | Semua ≥ 4.5:1 |
| E2E browser / keyboard sungguhan / render mobile | NOT RUN | Tanpa tool browser/perangkat di VM; dicatat jujur di TEST-REPORT.md §4 |
| UAT pemilik proyek | NOT RUN | Skenario masih draf, menunggu persetujuan |

## 6. Keputusan yang masih menunggu

- **U-004, U-005, U-006, U-008, U-009, U-010, U-011, U-013, U-015,
  U-017, U-020** — tidak ada yang diubah di tahap ini; semuanya tetap
  konfigurasi/placeholder.
- **N-006** (ambang kunci akun) dan **N-007** (kanal token reset) —
  masih null/belum diputuskan.
- **Persetujuan skenario UAT** dan **persetujuan release candidate** —
  diminta di §9.
- **Library ekspor xlsx/pdf** — masih menunggu persetujuan (Tahap 09).

## 7. Risiko/bug/pekerjaan tersisa

- 5 bug Tahap 10 diperbaiki dan dites ulang; **0 bug terbuka**.
- Risiko go-live (SECURITY-REVIEW.md §4): U-020 memblokir go-live;
  U-015 belum diputuskan; CSP belum diterapkan (handler inline di
  layout); `X-Powered-By` terekspos (perlu `expose_php=Off` di server
  produksi); `SESSION_SECURE_COOKIE` wajib true di produksi.
- Keterbatasan pengujian yang jujur: E2E browser, walkthrough
  keyboard, dan render tablet/mobile sungguhan NOT RUN (tanpa tool/
  perangkat di VM ini).
- Catatan pembersihan: akun QA live-server dihapus paksa dari DB dev
  (soft-delete lalu force-delete beserta member-nya); DB dev kembali
  ke 1 akun (Admin Uji `1.145`). Tidak ada data nyata yang disentuh.
  Ditemukan saat pembersihan: `Member` tidak ikut ter-soft-delete saat
  `Account` di-soft-delete (tidak ada cascade model) — bukan alur
  aplikasi (aplikasi memakai arsip, bukan hapus akun), tetapi dicatat
  untuk ditinjau bila alur hapus akun ditambahkan nanti.

## 8. Exit criteria

- [x] Test matrix disusun dari TRACEABILITY-MATRIX.md + TEST-STRATEGY.md.
- [x] Semua jenis tes yang tersedia dijalankan; hasil aktual dicatat.
- [x] Tidak ada Critical terbuka; High (header keamanan) diperbaiki.
- [x] Alur kritis lulus; restore drill terbukti.
- [ ] UAT disetujui dan dieksekusi — **belum** (skenario masih draf).
- [ ] Release candidate disetujui — **belum** (diminta di §9).

## 9. Permintaan persetujuan

Mohon persetujuan pemilik proyek atas Tahap 10 (QA, keamanan,
aksesibilitas) sebagaimana didokumentasikan di atas, termasuk:
(a) 5 perbaikan hardening dan 33 tes klasifikasi baru;
(b) skenario UAT draf (`docs/qa/UAT-SCENARIOS.md`) — mohon
persetujuan skenario dan penunjukan penguji/tanggal eksekusi;
(c) release candidate (`docs/qa/RELEASE-CANDIDATE.md`) — persetujuan
ini belum berarti go-live; go-live tetap menunggu U-020, U-015, dan
Tahap 11. **Tahap 10 belum dinyatakan Lulus** — status Menunggu
Review — dan Tahap 11 tidak dimulai sebelum persetujuan ini.
