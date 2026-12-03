# Laporan Tahap 09 — Admin, Laporan & Notifikasi

Tanggal: 2026-12-03
Branch/commit: main — repo GitHub https://github.com/Pimda145/pimpda145-website, commit `df911c3bec1916c0dbc2463732ee40c575bfb0e0` ("Phase 09: admin, reporting and notifications", 465 file)
Status: Menunggu Review

## 1. Tujuan tahap

Membangun modul Admin Tahap 09 sesuai `prompts/PHASE-09-ADMIN-REPORTING.md` (9 poin wajib): dashboard Admin dengan agregasi dari data nyata; antrean verifikasi terpadu; laporan anggota, cabang, prestasi, sertifikat, pembayaran, dan UKT; ekspor CSV dengan filter sama seperti tampilan layar dan kolom sensitif yang dibatasi permission; notifikasi in-app; pengaturan organisasi/pembayaran tanpa secret di source code; audit log viewer; backup/restore yang aman; serta rekomendasi tiket help/support (tidak dibangun tanpa persetujuan).

## 2. Pekerjaan yang benar-benar dilakukan

- **Dashboard Admin**: `DashboardController::admin` memakai `ReportService::adminOverview()`; view `admin/dashboard.blade.php` mendapat kartu "Ringkasan Organisasi" (cabang aktif/total, kegiatan terbit/total, event UKT terbit/total, pendaftaran UKT, prestasi disetujui, sertifikat terverifikasi) plus tautan ke laporan dan antrean.
- **Antrean verifikasi terpadu**: `ReportService::verificationQueues()` + `Admin\QueueController` + view `admin/queues/index` — prestasi menunggu tinjauan, sertifikat menunggu verifikasi, jurnal diajukan, pembayaran menunggu verifikasi, hasil UKT menunggu review/pengesahan, cabang nonaktif untuk ditinjau. API: `GET /api/v1/admin/queues`.
- **Laporan (R1–R6)**: `ReportService` (members, branches, achievements, certificates, payments, ukt via `UktService::eventReport`) + `ApiReportController` + `Admin\ReportController` + 7 view laporan. Filter API memakai envelope `{success, data, meta, errors}`; agregat dihitung dari query yang sama dengan baris. Laporan cabang memakai scope U-004: pemegang `branch.report.view` tanpa `report.view` hanya melihat cabang afiliasi aktifnya — termasuk agregatnya (lihat §7, bug yang diperbaiki).
- **Ekspor (R7–R8)**: hanya CSV. `ApiExportController` membuat `ReportExport`, menyimpan file di storage privat, dan mengembalikan signed URL 24 jam (`URL::temporarySignedRoute`). Format xlsx/pdf ditolak 422 dengan penjelasan (library ekspor tidak ada di stack; penambahan dependensi butuh persetujuan pemilik). Kolom sensitif (telepon, alamat, data wali, referensi transaksi) hanya disertakan bila akun punya `report.export.sensitive` — ditentukan permission, bukan parameter request — dan ekspor sensitif diaudit sebagai `export.sensitive`.
- **Notifikasi in-app (N1–N7)**: `NotificationService` (kirim ke akun aktif saja, cap 500 penerima, template dengan `render()` placeholder) + `ApiNotificationController` (daftar milik sendiri, unread-count, tandai dibaca, tandai semua, kirim Admin via ID eksplisit atau filter `all`/`level:<kode>`) + `ApiNotificationTemplateController` (8 template default) + `NotificationController` web. Wiring notifikasi disuntikkan ke `AchievementService` (review prestasi/sertifikat/jurnal), `UktService` (verifikasi/tolak pembayaran, review/approve hasil, buat sesi ujian), dan `ContentService` (terbit materi/kegiatan/pengumuman). Kanal eksternal (WhatsApp/email/SMS) TIDAK dibangun — backlog U-013.
- **Pengaturan**: `SettingsService` dengan allowlist ketat (org.*, payment.*, kunci teknis yang sudah ada). Nilai secret (rekening, nomor e-wallet) tidak pernah dikembalikan API maupun ditampilkan di halaman — hanya status `has_value`. Kunci tidak dikenal ditolak 422. Perubahan diaudit hanya daftar kunci, tanpa nilai. Form web: field secret yang dikosongkan berarti "jangan ubah", bukan hapus.
- **Audit log viewer**: `ApiAuditLogController` + `Admin\AuditLogController` + view, filter action/entity/date, hanya `audit.view`. Log append-only; ringkasan tidak berisi password/token.
- **Backup**: `BackupService` (mysqldump via `Process` dengan `MYSQL_PWD` env untuk driver MySQL; ZIP file privat via `ZipArchive`, mengecualikan folder backup sendiri) + `ApiBackupController` + `Admin\BackupController` + view. Backup gagal dicatat `failed` dengan `failure_reason` — bukan sukses palsu. **Restore tidak disediakan lewat UI** (destruktif); prosedur CLI didokumentasikan di `docs/admin/ADMIN-GUIDE.md`.
- **Tiket help/support**: TIDAK dibangun — hanya rekomendasi di laporan ini dan di `docs/admin/ADMIN-GUIDE.md`, menunggu persetujuan pemilik.
- **Sidebar**: menu "Notifikasi" untuk semua akun; menu Admin: Laporan, Antrean Verifikasi, Pengaturan, Audit Log, Backup (`AppServiceProvider`).
- **Migration Tahap 5** (5 file baru, dijalankan di MySQL dev + SQLite test): `notifications`, `notification_templates`, `backups`, `idempotency_keys`, `report_exports`. `audit_logs` dan `system_settings` sudah ada dari Tahap 04. `support_tickets` tidak dibuat.
- **Seeder baru**: `NotificationTemplateSeeder` (8 template), `OrganizationSettingSeeder` (11 kunci org/pembayaran, nilai kosong kecuali `org.name = "PIMPDA 145"`); keduanya terdaftar di `DatabaseSeeder`.
- **Dokumentasi Admin**: `docs/admin/ADMIN-GUIDE.md` (prosedur backup/restore CLI, pengaturan, ekspor, notifikasi, audit log, dan daftar yang belum dibangun).

## 3. Deliverable dan bukti

| Deliverable | Lokasi | Status | Catatan |
|---|---|---|---|
| Laporan tahap | `docs/reports/PHASE-09-REPORT.md` | ADA | Dokumen ini |
| Panduan Admin | `docs/admin/ADMIN-GUIDE.md` | ADA | Termasuk prosedur restore CLI |
| Migration Tahap 5 (5) | `database/migrations/2026_12_03_040000`–`040400_create_*.php` | ADA | 59 tabel di MySQL dev (54 → 59) |
| Model baru (5) | `app/Models/Notification.php`, `NotificationTemplate.php`, `Backup.php`, `IdempotencyKey.php`, `ReportExport.php` | ADA | — |
| Service baru (4) | `app/Services/NotificationService.php`, `ReportService.php`, `SettingsService.php`, `BackupService.php` | ADA | — |
| Seeder baru (2) | `database/seeders/NotificationTemplateSeeder.php`, `OrganizationSettingSeeder.php` | ADA | 8 template, 11 kunci pengaturan |
| API controller baru (7) | `app/Http/Controllers/ApiNotificationController.php`, `ApiNotificationTemplateController.php`, `ApiReportController.php`, `ApiExportController.php`, `ApiAuditLogController.php`, `ApiSettingController.php`, `ApiBackupController.php` | ADA | R1–R8, N1–N7 |
| Web controller baru (6) | `app/Http/Controllers/NotificationController.php`, `Admin/ReportController.php`, `Admin/QueueController.php`, `Admin/SettingController.php`, `Admin/AuditLogController.php`, `Admin/BackupController.php` | ADA | — |
| View baru (12) | `resources/views/notifications/index.blade.php`, `resources/views/admin/reports/` (index, members, branches, achievements, certificates, payments, ukt, _pager), `resources/views/admin/queues/index.blade.php`, `resources/views/admin/settings/index.blade.php`, `resources/views/admin/audit-log/index.blade.php`, `resources/views/admin/backups/index.blade.php` | ADA | — |
| Tes Tahap 09 (22) | `tests/Feature/AdminReportingTest.php` | ADA | 22 lulus / 119 asersi |
| Push GitHub | https://github.com/Pimda145/pimpda145-website | ADA | Commit `df911c3bec1916c0dbc2463732ee40c575bfb0e0` "Phase 09: admin, reporting and notifications", 465 file; sync post-push cleanup `a557afb62ee6c1724a47ab07b114e4cb6cb8e59c` (2 file); remote head terverifikasi via `list_commits`; sync record 9 entri |

## 4. File yang berubah

| File | Alasan perubahan | Dampak |
|---|---|---|
| `app/Services/ReportService.php` | Service laporan + ekspor CSV (baru); perbaikan: normalisasi filter `participation_type` label→kode; agregat laporan cabang memakai scope yang sama dengan baris | Laporan prestasi kini memfilter dengan benar di semua driver; agregat cabang tidak lagi membocorkan total global ke viewer ber-scope |
| `app/Services/NotificationService.php` | Service notifikasi in-app (baru) | — |
| `app/Services/SettingsService.php` | Pengaturan allowlist + masking secret (baru) | — |
| `app/Services/BackupService.php` | Backup database + file privat (baru) | — |
| `app/Services/AchievementService.php` | Wiring notifikasi review prestasi/sertifikat/jurnal | Notifikasi `verification` ke pemilik |
| `app/Services/UktService.php` | Wiring notifikasi pembayaran/hasil/sesi ujian | Notifikasi `payment_status`, `ukt_result`, `exam_schedule` |
| `app/Services/ContentService.php` | Wiring notifikasi terbit materi/kegiatan/pengumuman | Notifikasi `material_new`, `activity_new`, `announcement` |
| `app/Providers/AppServiceProvider.php` | Menu sidebar Notifikasi + menu Admin Tahap 09 | Navigasi |
| `resources/views/admin/dashboard.blade.php` | Kartu Ringkasan Organisasi + tautan antrean | Dashboard Admin |
| `app/Http/Controllers/Admin/SettingController.php` | Field secret kosong di form = "jangan ubah" | Mencegah penghapusan secret tak sengaja |
| `routes/api.php`, `routes/web.php` | Rute Tahap 09 (API + web) | Rute 312 → 357 |
| `database/seeders/DatabaseSeeder.php` | Registrasi 2 seeder baru | Seed menambah 8 template + 11 pengaturan |
| `tests/Feature/MigrationTest.php` | Ekspektasi `system_settings` 8 → 19 (8 teknis + 11 Tahap 09) | Tes regresi hijau kembali |
| `PROJECT-STATUS.md` | Tahap 09 → Menunggu Review | Status proyek |

## 5. Tes dan verifikasi

| Perintah/skenario | Hasil aktual | Bukti/catatan |
|---|---|---|
| `php artisan test` (full, SQLite) | **161 lulus / 1087 asersi, 2 skipped** | Baseline Tahap 08: 139 lulus SQLite; +22 tes Tahap 09 baru, 0 gagal |
| `php artisan test --group=mysql` | **2 lulus / 20 asersi** | NBDTS konkuren + race kuota UKT tetap hijau |
| `php artisan test --filter=AdminReportingTest` | **22 lulus / 119 asersi** | Dashboard, laporan R1–R6, scope cabang, ekspor CSV + gating sensitif + 422 xlsx/pdf, notifikasi N1–N5 + wiring review prestasi, template, pengaturan secret, audit viewer, backup, halaman web Admin |
| `migrate --seed` MySQL dev | OK, **59 tabel** (54 → 59) | 8 template notifikasi, 11 kunci pengaturan org/pembayaran ter-seed |
| Live-server (curl, `php artisan serve` port 8123, MySQL dev) | Semua 200 | `/` 200, `/login` 200, `/admin/laporan` tanpa login 302; setelah login Admin 1.145: `/admin` 200, `/admin/laporan` 200, `/admin/laporan/anggota` 200, `/admin/antrean` 200, `/admin/pengaturan` 200, `/admin/audit-log` 200, `/admin/backup` 200, `/notifikasi` 200; API: `/api/v1/admin/overview`, `/admin/queues`, `/reports/members`, `/reports/branches`, `/notifications`, `/notification-templates`, `/settings`, `/audit-logs`, `/backups` semua 200 |
| Backup database MySQL dev (curl POST `/api/v1/backups`, scope database) | **completed, 117.889 byte** | Bukti backup nyata di MySQL, bukan SQLite |
| `php artisan route:list` | **357 rute** (312 → 357) | 26 API + 19 web baru Tahap 09 (termasuk rute notifikasi anggota) |

## 6. Keputusan yang masih menunggu

- **U-009** (biaya/rekening/tenggat/pengembalian): data pembayaran tetap konfigurasi kosong; `payment.account_number`/`payment.ewallet_number` belum diisi — jangan diisi dengan data karangan.
- **U-011** (pejabat pengesah): tidak ada nama pejabat yang di-hard-code; alur UKT memakai penugasan per event seperti Tahap 08.
- **U-013** (kanal notifikasi eksternal): WhatsApp/email/SMS tidak dibangun; rilis awal in-app saja.
- **U-015** (hosting/domain/backup produksi): RPO/RTO produksi belum diputuskan; backup/restore di tahap ini hanya untuk lingkungan saat ini.
- **U-017** (penomoran sertifikat/tanda tangan digital): tidak disentuh Tahap 09.
- **U-020** (kebijakan privasi/retensi): memblokir go-live; di luar scope Tahap 09.
- **Library ekspor xlsx/pdf** (maatwebsite/excel, dompdf): belum disetujui; ekspor saat ini CSV saja, format lain ditolak 422 dengan penjelasan.
- **Tiket help/support**: rekomendasi saja, belum disetujui untuk dibangun.
- **U-004** (cakupan data cabang): default sementara dipertahankan — pemegang `branch.report.view` tanpa `report.view` hanya melihat cabang afiliasi aktifnya, termasuk agregat.

## 7. Risiko/bug/pekerjaan tersisa

- **Bug ditemukan & diperbaiki saat pengujian Tahap 09 (5):**
  1. Blok rute API Tahap 09 sempat tersisip ke grup publik (`v1/public`, tanpa auth) — dipindah ke grup `['auth', 'account.active']`; diverifikasi `route:list`.
  2. Filter laporan prestasi memakai label `Prestasi`/`Pemasalan` sementara kolom menyimpan kode `prestasi`/`pemasalan` (D-018) — tidak cocok di SQLite (case-sensitive). Diperbaiki dengan normalisasi `strtolower()` di `ReportService::achievementsQuery()`.
  3. Agregat laporan cabang (`total`, `active`, roster, sesi, kehadiran, evaluasi) dihitung global sehingga membocorkan total cabang lain ke viewer ber-scope. Diperbaiki: agregat memakai scope query yang sama dengan baris.
  4. Import `AdminAchievementController` sempat terhapus dari `routes/web.php` saat penambahan import — dikembalikan; `route:list` hijau.
  5. Form pengaturan: field secret yang dikosongkan sempat berarti "hapus nilai". Diperbaiki: kosong = "jangan ubah" (penghapusan secret hanya lewat API).
- **Penyimpangan dari rencana kanonik (terdokumentasi):**
  - Tabel `report_exports` baru (tidak ada di Migration Plan) — dibutuhkan untuk R7/R8 (status ekspor + tautan unduh sementara).
  - Tabel `backups` mendapat kolom tambahan `storage_path` dan `failure_reason` di luar kamus §7.4.
  - `notification_recipients`, `report_snapshots`, `report_templates`, `organization_settings` dari Migration Plan Tahap 5 tidak dibuat sebagai tabel terpisah: penerima notifikasi disimpan langsung di `notifications.recipient_account_id`; template di `notification_templates`; pengaturan organisasi di `system_settings` (allowlist); snapshot laporan tidak dibutuhkan karena laporan dihitung live dari sumber data.
- **Sisa pekerjaan Tahap 09**: tidak ada yang wajib tertunda; yang belum dibangun adalah item yang memang membutuhkan persetujuan pemilik (xlsx/pdf, kanal eksternal, tiket support, restore via UI).
- **Catatan lingkungan**: VM restart menghapus paket apt (PHP/MySQL) — dipulihkan di awal sesi Tahap 09 per `docs/setup/SETUP-LOCAL.md`; DB dev + user dibuat ulang, `migrate --seed` OK. Akun Admin uji `1.145` ("Admin Uji") dibuat di DB dev lokal saja untuk smoke test, bukan data produksi.

## 8. Exit criteria

- [x] Semua exit criteria tahap diperiksa.
- [x] Tidak ada perubahan di luar scope yang tidak dijelaskan.
- [x] Dokumentasi/status diperbarui.
- [x] Bukti tes dilampirkan.

## 9. Permintaan persetujuan

Mohon persetujuan pemilik proyek atas Tahap 09 (Admin, laporan, notifikasi, pengaturan, audit log, backup) sebagaimana didokumentasikan di atas, termasuk: (a) ekspor CSV saja untuk saat ini (xlsx/pdf menunggu persetujuan library); (b) notifikasi in-app saja (kanal eksternal menunggu U-013); (c) restore hanya lewat prosedur CLI (tidak ada tombol restore di UI); (d) tiket help/support tetap rekomendasi dan belum dibangun; (e) penyimpangan skema yang didokumentasikan di §7 (tabel `report_exports`, kolom tambahan `backups`, tabel Tahap 5 yang tidak dibuat terpisah). **Tahap 09 belum dinyatakan Lulus** — status Menunggu Review — dan Tahap 10 tidak dimulai sebelum persetujuan ini.
