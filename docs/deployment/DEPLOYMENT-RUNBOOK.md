# Runbook Deployment — PIMPDA 145

Dokumen ini adalah prosedur langkah-demi-langkah untuk deployment aplikasi
PIMPDA 145 dari repository ke server staging lalu production.
**Status runbook: SIAP DIPAKAI sebagai prosedur; BELUM PERNAH DIJALANKAN
ke server eksternal.** Tidak ada hosting, domain, atau server staging/
produksi saat dokumen ini ditulis (U-015 belum diputuskan) — semua nilai
hosting/domain di bawah ini adalah **placeholder yang wajib diisi**
sebelum deployment pertama, bukan nilai nyata.

- Aplikasi: Laravel 13 + PHP 8.3 + MySQL 8.0 (D-020, adaptasi PHP 8.3
  terdokumentasi di Tahap 04).
- Repository: https://github.com/Pimda145/pimpda145-website (branch `main`).
- Release candidate: lihat `docs/qa/RELEASE-CANDIDATE.md` — disetujui
  pemilik 2026-12-03; UAT disetujui tetapi **belum dieksekusi**.
- Versi yang di-deploy selalu dicatat sebagai commit SHA + tag
  (lihat §2).

## 0. Prasyarat (gate — semua harus terpenuhi sebelum §1)

| # | Prasyarat | Status saat dokumen ditulis |
|---|---|---|
| 0.1 | Hosting, domain, database service, storage, biaya, dan pemilik akun disetujui (U-015) | **BELUM** — blocker go-live |
| 0.2 | Kebijakan privasi/retensi disetujui (U-020) | **BELUM** — blocker go-live |
| 0.3 | Release candidate disetujui | **Ya** (2026-12-03) |
| 0.4 | UAT dieksekusi dan hasilnya ditandatangani | **BELUM** — skenario disetujui, penguji/tanggal belum disebutkan |
| 0.5 | Akses server (SSH/deploy key) di tangan penanggung jawab deployment | Belum ada server |
| 0.6 | `docs/deployment/PRODUCTION-CHECKLIST.md` terisi untuk server tujuan | Belum ada server |

**Bila 0.1 atau 0.2 belum terpenuhi: BERHENTI. Jangan lanjut ke §1.**
Deployment ke server mana pun tanpa persetujuan eksplisit pemilik proyek
dilarang (AGENTS.md §5, prompts/PHASE-11-DEPLOYMENT.md).

## 1. Persiapan rilis (di mesin deployment)

1. Tentukan commit rilis dari branch `main` (commit terakhir yang
   terverifikasi di GitHub) dan catat SHA-nya di formulir rilis (§7).
2. Buat tag rilis bila disepakati, mis. `v1.0.0-rc1` — tag dibuat di
   repository, bukan di server.
3. Jalankan test suite lengkap di mesin deployment (atau di CI bila ada):
   `php artisan test` dan `php artisan test --group=mysql`.
   Rilis **batal** bila ada test gagal.
4. Jalankan `composer audit` — rilis **batal** bila ada advisory
   kerentanan yang belum ditangani.
5. Periksa tidak ada file `.env` atau kredensial di dalam commit
   (`git ls-files | grep -E '^\.env$|password|secret'` harus kosong
   selain `.env.example`).

## 2. Backup sebelum deployment (wajib, setiap kali)

1. Backup database produksi/staging yang sudah berjalan:
   `mysqldump -u <user-db> -p <db> > backup-<YYYYMMDD-HHMMSS>.sql`
   (bila database belum ada — deployment pertama — catat "belum ada
   database" dan lanjut).
2. Backup file privat: arsipkan `storage/app/private/` (ZIP).
3. Simpan backup di luar server aplikasi (lokasi backup diputuskan
   bersama U-015) dan catat lokasi + ukuran + SHA di formulir rilis.
4. Uji restore backup ini di lingkungan uji sebelum deployment
   (prosedur di `docs/admin/ADMIN-GUIDE.md` §7). Bila restore gagal,
   **deployment batal**.

## 3. Deploy ke staging

1. Clone/pull repository ke server staging pada commit rilis (§1).
2. Salin `.env` staging (BUKAN `.env` produksi, BUKAN `.env.example`
   apa adanya): isi kredensial staging dari secret management yang
   disepakati; pastikan `APP_ENV=staging`, `APP_DEBUG=false`,
   `APP_URL=https://<domain-staging>` (placeholder).
3. `composer install --no-dev --optimize-autoloader`
   (bila server staging dipakai untuk uji, `--no-dev` tetap dipakai
   agar sama dengan produksi).
4. `php artisan key:generate` bila `APP_KEY` belum ada.
5. `php artisan migrate --force` — **JANGAN** `migrate:fresh` di
   staging/produksi (menghapus semua data).
6. `php artisan config:cache && php artisan route:cache &&
   php artisan view:cache`.
7. Jalankan smoke test staging (§5). Bila ada yang gagal, perbaiki
   atau rollback (§6), lalu ulangi dari §3.1.

## 4. Persetujuan production (gate)

1. Hasil smoke test staging + daftar perubahan rilis disampaikan ke
   pemilik proyek.
2. Pemilik proyek memberi persetujuan **eksplisit** untuk production
   (tertulis — chat/surat, dicatat tanggal + nama pemberi persetujuan).
3. Tanpa persetujuan ini: **BERHENTI. Jangan deploy ke production.**

## 5. Deploy ke production

Lakukan pada maintenance window yang sudah diumumkan (lihat
`docs/deployment/GO-LIVE-PLAN.md`).

1. Aktifkan maintenance mode: `php artisan down --secret="<token-rahasia>"`
   (token hanya diketahui penanggung jawab deployment).
2. Ulangi backup (§2) untuk kondisi production saat itu.
3. Pull commit rilis, `composer install --no-dev --optimize-autoloader`.
4. Perbarui `.env` produksi **hanya** bila ada perubahan yang
   disetujui (secret diisi dari secret management, bukan dari chat).
5. `php artisan migrate --force`, lalu verifikasi:
   `php artisan migrate:status` (semua migration `Ran`) dan
   `php artisan tinker --execute="echo \App\Models\MemberLevel::count();"`
   (harus 15).
6. `php artisan config:cache && php artisan route:cache &&
   php artisan view:cache`.
7. Nonaktifkan maintenance mode: `php artisan up`.
8. Jalankan smoke test production (§5) **segera** setelah `up`.

## 6. Smoke test (staging & production)

Jalankan dari mesin yang dapat mengakses server (curl). Semua harus
sesuai harapan; satu saja gagal → nilai apakah rollback (§7) atau
forward-fix (§8).

| # | Pemeriksaan | Harapan |
|---|---|---|
| S1 | `GET /` | 200 |
| S2 | `GET /login` | 200 |
| S3 | `GET /css/app.css` | 200 |
| S4 | `GET /admin` tanpa login | 302 ke `/login` |
| S5 | `GET /api/v1/ukt-events` tanpa login | 401 |
| S6 | File privat lewat URL publik (`/storage/<file>`) | 403 |
| S7 | Login Admin (akun yang sudah ada), lalu `GET /admin` | 200 |
| S8 | `GET /admin/laporan`, `/admin/antrean`, `/admin/backup` | 200 |
| S9 | `GET /api/v1/auth/me` setelah login | 200 |
| S10 | Logout API tanpa token | 419 |
| S11 | Logout API dengan token, lalu `GET /api/v1/auth/me` | 401 |
| S12 | Header keamanan di respons (`X-Frame-Options`, `X-Content-Type-Options`, `Referrer-Policy`) | Ada |
| S13 | Simulasi UKT: buat event UKT fiktif (staging saja), daftar, unggah bukti | Alur berjalan; **jangan** pakai data anggota nyata |
| S14 | Laporan anggota → ekspor CSV | Isi sama dengan filter layar |

Hasil smoke test Tahap 11 di VM (lingkungan dev, bukan staging):
S1–S6, S7–S9, S10–S12 lulus (lihat `docs/reports/PHASE-11-REPORT.md`
§5). S13–S14 tercakup test otomatis (`UktEndToEndTest`,
`AdminReportingTest`) — 196 tes lulus / 1225 assertions.

## 7. Rollback

Pilih salah satu, catat yang dipilih di formulir rilis:

- **Rollback kode + migrasi:** checkout commit sebelumnya,
  `composer install --no-dev --optimize-autoloader`,
  `php artisan migrate:rollback --step=<jumlah batch rilis>`,
  cache ulang (§5.6), `php artisan up`, smoke test (§6).
- **Rollback restore:** restore backup §2 (database + file privat)
  sesuai `docs/admin/ADMIN-GUIDE.md` §7, lalu checkout commit
  sebelumnya dan cache ulang. Dipakai bila migrasi rilis sudah
  mengubah data dan rollback batch tidak aman.
- **Forward-fix:** bila cacatnya kecil dan perbaikannya sudah teruji,
  deploy commit perbaikan mengikuti §3–§5 (tetap butuh persetujuan
  production bila menyentuh production).

**Jangan** rollback dengan `migrate:fresh` — itu menghapus semua data.

## 8. Setelah deployment

1. Pantau log aplikasi 24 jam pertama (`storage/logs/laravel.log`)
   dan log web server — tanpa membuka data sensitif anggota.
2. Verifikasi backup terjadwal pertama berjalan (lihat
   `docs/deployment/TRAINING-MAINTENANCE.md`).
3. Perbarui `PROJECT-STATUS.md` dengan commit rilis + tanggal go-live
   (bila production) dan tautan formulir rilis.
4. Umumkan ke Admin/pengelola bahwa versi baru sudah aktif + tautan
   panduan (`docs/admin/ADMIN-GUIDE.md`).

## 9. Formulir rilis (isi setiap deployment)

| Field | Isi |
|---|---|
| Tanggal/waktu deployment | |
| Lingkungan (staging/production) | |
| Commit SHA + tag | |
| Pelaksana deployment | |
| Persetujuan pemilik (nama + tanggal) | |
| Hasil `php artisan test` | |
| Hasil `composer audit` | |
| Backup: lokasi + ukuran + SHA | |
| Hasil restore backup di lingkungan uji | |
| Hasil smoke test (§6) | |
| Keputusan rollback/forward-fix (bila ada) | |

## 10. Yang dilarang runbook ini

- Membeli domain/hosting, mengubah DNS, membayar layanan, atau
  mengunggah data anggota nyata tanpa perintah/approval eksplisit
  pemilik proyek.
- `migrate:fresh`, `git reset --hard`, `git clean -fd`, force-push,
  atau drop/truncate di staging/produksi.
- Menyimpan secret/kredensial di repository, chat, atau dokumen ini.
