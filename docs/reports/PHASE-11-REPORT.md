# Laporan Tahap 11 — Deployment, Pelatihan & Pemeliharaan

Tanggal: 2026-12-03
Branch/commit: main — repo GitHub https://github.com/Pimda145/pimpda145-website, commit terakhir sebelum tahap ini `41d79c5745ff84c66f8417fa5e8db649bb8ddd84` ("Phase 10: sync post-push cleanup")
Status: Menunggu Review

## 1. Tujuan tahap

Menyiapkan peluncuran aplikasi secara aman dan dapat dipelihara
(prompts/PHASE-11-DEPLOYMENT.md) — **persiapan deployment SAJA**.
Tahap ini TIDAK melakukan go-live: tidak ada pembelian domain/hosting,
tidak ada perubahan DNS, tidak ada deploy production, tidak ada data
anggota nyata yang diunggah.

## 2. Pekerjaan yang benar-benar dilakukan

- **Status**: Tahap 10 → Lulus (persetujuan pemilik 2026-12-03 atas
  (a) Tahap 10, (b) skenario UAT, (c) release candidate); Tahap 11 →
  Sedang Dikerjakan, lalu Menunggu Review.
- **Status UAT dan RC diperbarui dengan jujur**:
  `docs/qa/UAT-SCENARIOS.md` kini "DISETUJUI, BELUM DIEKSEKUSI"
  (penguji dan tanggal eksekusi tidak disebutkan pemilik);
  `docs/qa/RELEASE-CANDIDATE.md` kini "DISETUJUI 2026-12-03" dengan
  catatan UAT belum dieksekusi dan persetujuan ini bukan persetujuan
  go-live.
- **Runbook deployment** (`docs/deployment/DEPLOYMENT-RUNBOOK.md`):
  gate prasyarat, persiapan rilis, backup wajib, deploy staging,
  persetujuan production (gate), deploy production, smoke test
  (14 pemeriksaan), rollback (kode+migrasi / restore / forward-fix),
  formulir rilis, larangan.
- **Go-Live plan DRAF** (`docs/deployment/GO-LIVE-PLAN.md`): definisi
  go-live, 9 decision gate (G1–G9), urutan peluncuran, aturan data
  awal, kriteria batal, pasca-go-live. **Draf — bukan persetujuan
  go-live.**
- **Checklist produksi** (`docs/deployment/PRODUCTION-CHECKLIST.md`):
  server/domain (placeholder, menunggu U-015), runtime, `.env`
  produksi, least privilege DB, Admin pertama, file/storage,
  keamanan, scheduler/queue, backup/monitoring, tanda tangan.
- **Pelatihan & pemeliharaan**
  (`docs/deployment/TRAINING-MAINTENANCE.md`): materi pelatihan
  Admin (7 sesi) dan anggota, jalur pelaporan masalah, jadwal
  pemeliharaan usulan (backup harian, restore drill bulanan, update
  dependency bulanan, review audit log bulanan), retensi menunggu
  U-020.
- **Verifikasi konfigurasi produksi** (baca kode/config, tanpa
  mengubah perilaku): `.env.example` sudah `APP_DEBUG=false` dan
  `SESSION_SECURE_COOKIE=false` dengan komentar wajib `true` di
  produksi; middleware `SecurityHeaders` aktif; tidak ada scheduler/
  queue job di kode saat ini (`routes/console.php` hanya `inspire`;
  tidak ada `dispatch()`/`ShouldQueue` di `app/`) — tidak ada cron
  atau worker wajib untuk rilis ini.
- **Perintah Admin pertama diverifikasi jalurnya**:
  `pimpda145:create-admin` memakai `NbdtsAllocator` yang sama dengan
  yang diuji di smoke test (§5); perintah gagal di mode
  non-interaktif (`NonInteractiveValidationException` dari Laravel
  Prompts) — perilaku disengaja (password tidak boleh lewat argumen
  CLI), dan sudah terbukti jalan interaktif di laptop pemilik
  (Admin `1.145` dibuat dan login pertama berhasil 2026-12-03).
  Tidak ada akun baru yang dibuat oleh percobaan non-interaktif ini.
- **Tidak ada perubahan kode aplikasi** di tahap ini (hanya dokumen
  + status). Tidak ada migration baru.

## 3. Deliverable dan bukti

| Deliverable | Lokasi | Status | Catatan |
|---|---|---|---|
| Laporan tahap | `docs/reports/PHASE-11-REPORT.md` | ADA | Dokumen ini |
| Runbook deployment | `docs/deployment/DEPLOYMENT-RUNBOOK.md` | ADA | Belum pernah dijalankan ke server eksternal |
| Go-Live plan (draf) | `docs/deployment/GO-LIVE-PLAN.md` | ADA | Draf — bukan persetujuan go-live |
| Checklist produksi | `docs/deployment/PRODUCTION-CHECKLIST.md` | ADA | Belum terisi (tidak ada server) |
| Pelatihan & pemeliharaan | `docs/deployment/TRAINING-MAINTENANCE.md` | ADA | Jadwal frekuensi usulan |
| Status UAT diperbarui | `docs/qa/UAT-SCENARIOS.md` | ADA | Disetujui, belum dieksekusi |
| Status RC diperbarui | `docs/qa/RELEASE-CANDIDATE.md` | ADA | Disetujui, bukan go-live |
| Status proyek | `PROJECT-STATUS.md` | ADA | Tahap 10 Lulus, Tahap 11 Menunggu Review |
| Push GitHub | https://github.com/Pimda145/pimpda145-website | ADA | Commit `3b62294fc179fce370a15a0e288f94a301f63ced` "Phase 11: deployment preparation", 480 file; remote head terverifikasi via `list_commits`; sync record 13 entri |

## 4. File yang berubah

| File | Alasan perubahan | Dampak |
|---|---|---|
| `docs/deployment/DEPLOYMENT-RUNBOOK.md` | Baru — prosedur deployment | Dokumentasi |
| `docs/deployment/GO-LIVE-PLAN.md` | Baru — rencana go-live draf | Dokumentasi |
| `docs/deployment/PRODUCTION-CHECKLIST.md` | Baru — checklist per server | Dokumentasi |
| `docs/deployment/TRAINING-MAINTENANCE.md` | Baru — pelatihan & jadwal pemeliharaan | Dokumentasi |
| `docs/reports/PHASE-11-REPORT.md` | Baru — laporan tahap ini | Dokumentasi |
| `docs/qa/UAT-SCENARIOS.md` | Status: disetujui 2026-12-03, belum dieksekusi | Dokumentasi |
| `docs/qa/RELEASE-CANDIDATE.md` | Status: disetujui 2026-12-03, bukan go-live | Dokumentasi |
| `PROJECT-STATUS.md` | Tahap 10 Lulus, Tahap 11 Menunggu Review | Status proyek |

## 5. Tes dan verifikasi

| Perintah/skenario | Hasil aktual | Bukti/catatan |
|---|---|---|
| `php artisan test` | **194 lulus / 1205 assertions, 2 skipped, 0 gagal** | Sama dengan baseline Tahap 10 |
| `php artisan test --group=mysql` | **2 lulus / 20 assertions** | NBDTS konkuren + race kuota UKT |
| Total | **196 lulus / 1225 assertions** | — |
| `composer audit` | Tidak ada advisory kerentanan | — |
| `php artisan route:list` | 357 rute | — |
| Smoke live-server (port 8132, MySQL dev, akun QA sementara Admin `2.145`, dihapus setelahnya) — tamu: beranda 200, login 200, CSS 200, `/admin` 302, `/api/v1/ukt-events` 401, file privat lewat URL publik 403 | Semua sesuai harapan | — |
| Smoke — login Admin `2.145` → ganti password pertama → dashboard; `/admin`, `/admin/laporan`, `/admin/antrean`, `/admin/backup`, `/admin/audit-log`, `/admin/pengaturan` 200; `/ukt`, `/prestasi`, `/sertifikat`, `/cabang-latihan`, `/materi`, `/kegiatan`, `/galeri`, `/notifikasi` 200 | Semua sesuai harapan | `/dashboard` 302 untuk Admin (redirect ke `/admin`) — perilaku yang sudah ada sejak Tahap 05 |
| Smoke — API setelah login: `auth/me`, `ukt-events`, `achievements`, `certificates`, `notifications`, `reports/members` 200 | Semua sesuai harapan | — |
| Smoke — logout API tanpa token 419; logout dengan token 200; `auth/me` setelah logout 401; `/admin` setelah logout 302 | Semua sesuai harapan | Token CSRF diambil dari halaman `/admin` (halaman `/dashboard` Admin tidak memuat token karena redirect) |
| Header keamanan di respons | `X-Frame-Options: SAMEORIGIN`, `X-Content-Type-Options: nosniff`, `Referrer-Policy: no-referrer-when-downgrade` ada | `X-Powered-By: PHP/8.3.6` masih terekspos — perlu `expose_php=Off` di produksi (checklist §2/§7) |
| Backup dev (`mysqldump` 121.006 byte, 59 tabel) + restore drill ke DB scratch | Lulus — 59 tabel = 59 tabel, level 15 = 15 | Akun/member hasil restore 1 (kondisi saat backup, sebelum akun QA `2.145` dibuat) — benar sesuai waktu backup; DB scratch dihapus |
| `pimpda145:create-admin` non-interaktif (piped stdin) | GAGAL — `NonInteractiveValidationException` (Laravel Prompts) | Perilaku disengaja; jalan interaktif terbukti di laptop pemilik; tidak ada akun baru yang terbentuk |
| Pembersihan akun QA | Akun `2.145` + member + alokasi NBDTS dihapus paksa dari DB dev; DB dev kembali ke 1 akun (`1.145` aktif), 1 member, 1 alokasi | Penghapusan butuh urutan member → alokasi → akun karena FK RESTRICT (catatan yang sama seperti Tahap 10: tidak ada cascade model; aplikasi memakai arsip, bukan hapus akun) |
| E2E browser / keyboard sungguhan / render tablet/HP sungguhan | NOT RUN | Tanpa tool browser/perangkat di VM ini (sama seperti Tahap 10) |
| UAT pemilik proyek | NOT RUN | Skenario disetujui 2026-12-03; penguji/tanggal belum disebutkan; belum dieksekusi |

## 6. Keputusan yang masih menunggu

- **U-015** (domain, hosting, backup produksi, RPO/RTO) — **blocker
  go-live**. Runbook dan checklist menunggu nilai ini.
- **U-020** (kebijakan privasi/retensi) — **blocker go-live**.
- **U-004, U-005, U-006, U-008, U-009, U-010, U-011, U-017** —
  masih konfigurasi/placeholder; perlu diputuskan atau diterima
  tertulis sebelum produksi berisi data nyata.
- **N-006** (ambang kunci akun) dan **N-007** (kanal token reset) —
  masih null/belum diputuskan.
- **Penguji dan tanggal eksekusi UAT** — belum disebutkan pemilik.
- **Keputusan go-live eksplisit** — terpisah dari persetujuan
  Tahap 11; belum diberikan.
- **Library ekspor xlsx/pdf** — masih menunggu persetujuan
  (Tahap 09).

## 7. Risiko/bug/pekerjaan tersisa

- **Tidak ada bug baru yang ditemukan** di tahap ini; tidak ada
  perubahan kode.
- Risiko go-live yang tetap terbuka (dari SECURITY-REVIEW.md):
  CSP belum diterapkan (handler inline di layout);
  `X-Powered-By` terekspos (perlu `expose_php=Off`);
  `.env` dev VM saat ini `APP_DEBUG=true` — hanya untuk dev lokal,
  halaman error dev membocorkan stack trace (terlihat pada respons
  419 saat smoke test); produksi **wajib** `APP_DEBUG=false`.
- Staging eksternal belum bisa disiapkan (tidak ada hosting) —
  simulasi staging di tahap ini hanya verifikasi lokal di VM.
- `Member` tidak ikut ter-soft-delete saat `Account` di-soft-delete
  (tidak ada cascade model) — sudah dicatat sejak Tahap 10; bukan
  alur aplikasi (aplikasi memakai arsip, bukan hapus akun).

## 8. Exit criteria

- [x] Runbook deployment, Go-Live plan draf, checklist produksi,
  dan panduan pelatihan/pemeliharaan dibuat.
- [x] Prosedur Admin pertama terverifikasi jalurnya.
- [x] Test suite penuh + smoke test lokal + backup/restore drill
  dijalankan; hasil aktual dicatat.
- [x] Tidak ada pembelian/pembayaran/deploy production/data nyata.
- [ ] Go-live — **belum** (membutuhkan G1–G9 di GO-LIVE-PLAN.md,
  termasuk U-015, U-020, eksekusi UAT, dan keputusan go-live
  eksplisit pemilik proyek).

## 9. Permintaan persetujuan

Mohon persetujuan pemilik proyek atas Tahap 11 (persiapan deployment)
sebagaimana didokumentasikan di atas. **Tahap 11 belum dinyatakan
Lulus** — status Menunggu Review — dan persetujuan ini **bukan**
persetujuan go-live. Go-live membutuhkan keputusan eksplisit yang
terpisah setelah U-015 dan U-020 diputuskan, UAT dieksekusi, dan
checklist produksi terisi untuk server tujuan.
