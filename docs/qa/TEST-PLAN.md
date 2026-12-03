# Test Plan — Tahap 10 (QA, Keamanan, Aksesibilitas, UAT)

Tanggal: 2026-12-03
Status: Menunggu Review
Lingkungan: VM pengembangan (PHP 8.3.6, Laravel 13, MySQL 8.0.46, SQLite `:memory:` untuk test)
Commit basis: `439110e8` (Phase 09, sebelum perbaikan Tahap 10)

## 1. Tujuan

Membuktikan sistem PIMPDA 145 bekerja konsisten lintas peran, modul,
perangkat, dan kondisi gagal sebelum release candidate diminta
persetujuannya. Fokus Tahap 10 adalah **verifikasi dan perbaikan**,
bukan fitur baru (AGENTS.md §5, prompts/PHASE-10-QA-SECURITY.md).

## 2. Ruang lingkup

| Area | In scope | Bukti |
|---|---|---|
| Auth & NBDTS | Login, reset, status akun, alokasi konkuren | AuthTest, PasswordResetTest, NbdtsAllocatorTest, NbdtsConcurrencyTest |
| Keanggotaan | CRUD/arsip/suspend, profil, 15 klasifikasi | MemberManagementTest, ProfileTest, ClassificationAccessTest (baru Tahap 10) |
| Dashboard & izin | Menu per klasifikasi, direct-route/API | DashboardTest, PermissionTest, ClassificationAccessTest |
| Cabang & konten | Roster, sesi, absensi, evaluasi, materi, kegiatan, galeri | BranchManagementTest, ContentManagementTest |
| Prestasi/sertifikat/jurnal | Submit/review, file privat | AchievementCertificateJournalTest |
| UKT & pembayaran | Event, pendaftaran, pembayaran manual, ujian, approval, level | UktEndToEndTest, UktQuotaConcurrencyTest |
| Admin/laporan/notifikasi | Antrean, laporan, ekspor, notifikasi, pengaturan, audit, backup | AdminReportingTest |
| Keamanan | IDOR, XSS, CSRF, file privat, secret, header | Security review (docs/qa/SECURITY-REVIEW.md) + tes di atas |
| Aksesibilitas | Label, alt, fokus, kontras, responsif | Pemeriksaan statis + perbaikan Tahap 10 |
| Backup/restore | Drill restore di dev | Drill 2026-12-03 (lihat TEST-REPORT.md) |

## 3. Jenis tes dan cara menjalankan

| Jenis | Perintah | Catatan |
|---|---|---|
| Unit + Feature/API (SQLite) | `php artisan test` | 194 lulus / 1205 assertions, 2 skipped |
| Konkurensi MySQL | `PIMPDA145_MYSQL_TEST=1 PIMPDA145_TEST_DB_PASSWORD=<dari .env> php artisan test --group=mysql` | 2 lulus / 20 assertions |
| Live-server smoke | `php artisan serve` + curl (akun QA sementara di DB dev, dihapus setelahnya) | 25 pemeriksaan, semua sesuai harapan |
| Dependency audit | `composer audit` | Tidak ada advisory (percobaan pertama gagal karena timeout jaringan Packagist; ulangan berhasil) |
| Backup/restore drill | `mysqldump` → restore ke DB scratch → bandingkan jumlah tabel/baris → hapus DB scratch | 59 tabel, jumlah baris cocok |
| Aksesibilitas | Pemeriksaan statis Blade + perhitungan rasio kontras token | Lihat TEST-REPORT.md §5 |
| E2E browser | **NOT RUN** — tidak ada tool browser otomasi di lingkungan ini | Alur end-to-end tercakup oleh feature test + smoke curl |

## 4. Data tes

- Semua data tes fiktif (factory memakai NBDTS 900001+ agar tidak
  bertabrakan dengan alokasi resmi; nama dari Faker).
- Akun QA live-server (`926461.145`, `927839.145`) dibuat di DB dev
  saja dan dihapus paksa setelah smoke test; DB dev kembali ke 1 akun
  (Admin Uji `1.145`).
- Tidak ada data nyata, rekening, atau bukti transfer nyata yang
  dipakai.

## 5. Kriteria lulus

- Tidak ada tes gagal; tidak ada Critical/High terbuka.
- Alur kritis (login → anggota → cabang → UKT → pengesahan → level)
  lulus end-to-end di test.
- File privat tidak dapat diakses tanpa izin; header keamanan ada.
- Restore drill terbukti (jumlah tabel/baris cocok).
- UAT: skenario draf disusun, **menunggu persetujuan dan eksekusi
  pemilik proyek** — UAT belum dinyatakan lulus di tahap ini.

## 6. Yang sengaja tidak diuji di tahap ini

- Render visual tablet/mobile sungguhan (tidak ada perangkat/browser
  di VM ini); responsif diverifikasi lewat media query CSS kanonik
  (640/1024/1440) dan smoke desktop.
- Beban/performansi (tidak ada target beban yang diputuskan).
- Payment gateway dan kanal notifikasi eksternal (backlog, belum
  disetujui).
