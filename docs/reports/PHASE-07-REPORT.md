# Laporan Tahap 07 — Prestasi, Sertifikat & Jurnal

Tanggal: 2026-12-03
Branch/commit: main — repo GitHub https://github.com/Pimda145/pimpda145-website (commit terakhir sebelum tahap ini: 132bdc8065040bd922bac81bef8b6387455a52fd; commit baru setelah push: 6fb1ed36017644d49cfbb5029bb25f8965daefc0 — "Phase 07: achievements, certificates and journals", 356 file)
Status: Menunggu Review

## 1. Tujuan tahap

Mengimplementasikan 9 poin wajib `prompts/PHASE-07-ACHIEVEMENTS-CERTIFICATES.md`, HANYA scope Tahap 07 (tanpa modul Tahap 08–09): form prestasi (event, penyelenggara, tanggal, tingkat, jenis partisipasi Prestasi/Pemasalan, kategori, kelas, kelompok umur, hasil, deskripsi, bukti); anggota menginput/mengedit prestasi miliknya; Admin approve/request correction/reject dengan alasan + audit; field yang perlu difilter disimpan dalam kolom terstruktur; form sertifikat (kategori, judul, penerbit, tanggal, nomor jika ada, file, status verifikasi); Admin menambahkan sertifikat untuk anggota sesuai kewenangan; jurnal/penelitian untuk Kader/Pendekar (judul, penulis, abstrak, kategori, dokumen, referensi, review state); file sensitif hanya untuk pengguna terotorisasi. QR/public certificate verification TIDAK dibangun (belum disetujui, backlog Phase 01).

## 2. Pekerjaan yang benar-benar dilakukan

- 5 migration Tahap 3 (MIGRATION-PLAN §3, ERD §4, DATABASE-DICTIONARY §4): `achievements`, `achievement_files`, `certificates`, `journals`, `journal_authors`.
- 5 model Eloquent baru (Achievement, AchievementFile, Certificate, Journal, JournalAuthor) dengan konstanta status dan helper editabilitas.
- 1 service baru: `AchievementService` — daftar terlihat per permission, create/update/submit/review prestasi, lampiran bukti, sertifikat (unggah/verifikasi/terbit/cabut), jurnal (buat/ubah/ajukan/tinjau + penulis tambahan), ringkasan dashboard, antrean review. Semua keputusan review diaudit.
- 1 policy baru: `AchievementPolicy` (otorisasi prestasi, sertifikat, jurnal) — didaftarkan di `AppServiceProvider` untuk ketiga model.
- 7 Form Request baru dengan validasi backend (prestasi, review prestasi, sertifikat, verifikasi sertifikat, terbit sertifikat, jurnal, review jurnal). Alasan wajib bila perlu perbaikan/ditolak/dicabut.
- 3 API controller baru: `ApiAchievementController` (H1–H8), `ApiCertificateController` (H9–H15), `ApiJournalController` (H16–H21). Envelope `{success, data, meta, errors}` (§3.1 API-CONTRACTS).
- 3 web controller anggota baru (Achievement, Certificate, Journal) + 1 web controller Admin baru (Admin\AchievementController — antrean tinjauan) + 14 view Blade baru (anggota 12, Admin 5 — lihat §3).
- Dashboard: ringkasan prestasi/sertifikat/jurnal nyata di dashboard anggota (menggantikan teks "modul prestasi belum tersedia"); antrean tinjauan nyata di dashboard Admin. Sidebar diperbarui per effective permission (menu Prestasi/Sertifikat/Jurnal + menu Admin "Tinjauan Prestasi & Jurnal").
- `FileService::canDownload` diperluas: bukti prestasi (pemilik/reviewer), file sertifikat (pemilik/verifier), dokumen jurnal (penulis/reviewer, atau semua anggota bila sudah disetujui).
- Rute: total 237 rute terverifikasi (`route:list --json`): 110 API v1 + 127 web (sebelumnya 185 rute pada akhir Tahap 06; +21 API H1–H21, +31 web).
- Tidak ada prestasi, sertifikat, atau jurnal nyata yang dikarang: database dev berisi 0 prestasi/sertifikat/jurnal (empty state jujur di UI); seed hanya data referensi seperti Tahap 04–06.
- 1 file tes baru: `AchievementCertificateJournalTest` (12 tes) + penyesuaian 1 asersi `DashboardTest` yang sudah kedaluwarsa (teks "modul prestasi belum tersedia" diganti ringkasan nyata Tahap 07 — lihat §7).

## 3. Deliverable dan bukti

| Deliverable | Lokasi | Status | Catatan |
|---|---|---|---|
| Migration Tahap 3 (5) | `database/migrations/2026_12_03_020*.php` | ADA | achievements; achievement_files; certificates; journals; journal_authors |
| Model (5) | `app/Models/` | ADA | Achievement, AchievementFile, Certificate, Journal, JournalAuthor |
| Service (1) | `app/Services/AchievementService.php` | ADA | Lihat §2 |
| Policy (1) | `app/Policies/AchievementPolicy.php` | ADA | + registrasi 3 model di AppServiceProvider |
| Form Request (7) | `app/Http/Requests/` | ADA | Achievement, AchievementReview, Certificate, CertificateVerify, CertificateIssue, Journal, JournalReview |
| API controller (3) | `app/Http/Controllers/Api*.php` | ADA | H1–H21 |
| Web controller (4) | `app/Http/Controllers/` + `Admin/` | ADA | Achievement, Certificate, Journal (anggota) + Admin\Achievement |
| View (14 baru) | `resources/views/` | ADA | achievements 4, certificates 4, journals 4, admin 5 (index antrean, show prestasi, show sertifikat, terbit sertifikat, show jurnal) |
| Rute | `routes/api.php`, `routes/web.php` | ADA | 237 rute (110 API + 127 web) |
| Tes (12 baru) | `tests/Feature/AchievementCertificateJournalTest.php` | ADA | Lihat §5 |
| Laporan tahap | `docs/reports/PHASE-07-REPORT.md` | ADA | Dokumen ini |

## 4. File yang berubah

| File | Alasan perubahan | Dampak |
|---|---|---|
| `database/migrations/2026_12_03_020000–020400` | 5 migration Tahap 3 | Skema prestasi/sertifikat/jurnal lengkap |
| `app/Models/*` (5 file baru) | Entitas Tahap 07 | Relasi + helper status/editabilitas |
| `app/Services/AchievementService.php` (baru) | Logika prestasi/sertifikat/jurnal + review + audit | Alur submit/review, larangan self-review, antrean |
| `app/Services/FileService.php` | `canDownload` untuk file Tahap 07 | Bukti/sertifikat/jurnal privat terlindungi |
| `app/Policies/AchievementPolicy.php` (baru) | Otorisasi per record | Backend check di semua endpoint/aksi |
| `app/Providers/AppServiceProvider.php` | Registrasi policy + sidebar Tahap 07 | Menu prestasi/sertifikat/jurnal per permission |
| `routes/api.php`, `routes/web.php` | Endpoint H1–H21 + halaman web | 237 rute |
| `app/Http/Controllers/DashboardController.php` | Ringkasan prestasi/sertifikat/jurnal + antrean | Dashboard anggota/Admin memakai data nyata |
| `resources/views/dashboard.blade.php`, `admin/dashboard.blade.php` | Ringkasan/antrean nyata | Teks "modul prestasi belum tersedia" dihapus |
| `resources/views/achievements/`, `certificates/`, `journals/`, `admin/` | Halaman Tahap 07 | Lihat §3 |
| `tests/Feature/AchievementCertificateJournalTest.php` (baru) | Tes Tahap 07 | 12 tes, 105 assertions |
| `tests/Feature/DashboardTest.php` | Asersi kedaluwarsa diperbarui | Lihat §7 |
| `PROJECT-STATUS.md` | Tahap 06 → Lulus; Tahap 07 → Menunggu Review | Bukan Lulus; menunggu persetujuan pemilik |

## 5. Tes dan verifikasi

| Perintah/skenario | Hasil aktual | Bukti/catatan |
|---|---|---|
| `php artisan test` (seluruh suite) | PASS — 113 lulus, 1 skipped, 584 assertions | 101 tes Tahap 04–06 tetap hijau (regresi) + 12 tes baru Tahap 07 |
| `php artisan test --filter=AchievementCertificateJournalTest` | PASS — 12 lulus, 105 assertions | Draft prestasi + daftar hanya milik sendiri; filter Prestasi/Pemasalan; submit → review → approve + audit; self-review 403; bukti .exe 422 + unduhan privat (pemilik/reviewer 200, anggota lain/tamu 403); sertifikat unggah → pending_verification → verify → revoke (alasan wajib); Admin terbit sertifikat (verified) + sertifikat UKT ditolak 400; file sertifikat privat; Siswa tidak dapat menulis jurnal 403; Kader + penulis tambahan; jurnal draft tidak terlihat anggota lain, disetujui → terlihat + dokumen dapat diunduh; halaman web + antrean Admin (anggota 403, Admin 200); dashboard menampilkan "0 disetujui dari 1 diajukan" |
| `php artisan migrate --force` (MySQL dev `pimpda145_dev`) | PASS | 40 tabel (35 Tahap 06 + 5 Tahap 07); achievements/certificates/journals 0 (empty state jujur). Lihat §7 soal pemulihan MySQL pasca-restart VM |
| Verifikasi live-server (`php artisan serve`, curl) | PASS | Beranda 200; `/prestasi` tamu 302 (redirect login); `/api/v1/achievements` tamu 401 `Unauthenticated.` |
| `php artisan route:list --json` | 237 rute (110 API v1 + 127 web) | — |

### Bug yang ditemukan & diperbaiki saat pengujian

1. **Asersi `DashboardTest` kedaluwarsa** — tes Tahap 05 mengharapkan teks "modul prestasi belum tersedia" di dashboard anggota, padahal Tahap 07 menggantinya dengan ringkasan nyata. Diperbaiki: asersi diperbarui menjadi "0 disetujui dari 0 diajukan" + "Lihat prestasi" (bukan penghapusan tes).
2. **Ringkasan jurnal API tidak menyertakan file** — `ApiJournalController::summary` tidak mengembalikan info dokumen, sehingga klien tidak mendapat `download_url` dari response create. Diperbaiki: `summary` kini menyertakan blok `file` (konsisten dengan sertifikat); duplikasi blok file di `detail()` dihapus. Saat memperbaiki, satu edit sempat merusak `detail()` (ParseError) — diperbaiki dan diverifikasi dengan `php -l` + tes ulang (12 lulus).

## 6. Keputusan yang masih menunggu

- **U-017 (nomor/format sertifikat & tanda tangan digital/QR) — MASIH MENUNGGU.** `certificate_number` hanya diisi bila ada dari penerbit, tanpa unique constraint (kamus: keunikan berlaku bila format resmi diputuskan). `verification_token` tidak pernah diisi; QR/public certificate verification TIDAK dibangun (deferred, backlog Phase 01).
- **U-001/U-002** — logo/aset resmi dan Melati Pendekar masih menunggu referensi resmi; hanya placeholder teks.
- **U-004/U-012** — cakupan data cabang & multi-cabang tetap seperti Tahap 06 (default aman).
- **U-005–U-011, U-013–U-016, U-018–U-020, N-001–N-011** — tetap menunggu (lihat `PROJECT_DECISIONS.md`); tidak ada angka/nama kebijakan yang dikarang.

## 7. Risiko/bug/pekerjaan tersisa

- **Catatan kejujuran proses (lingkungan):** VM sempat restart sebelum sesi ini — MySQL berhenti dan data directory MySQL hilang: database `pimpda145_dev` dan user `pimpda145` tidak ada lagi, serta `/tmp/pimpda145_db_pass.txt` hilang. Ini kehilangan lingkungan, bukan data produksi (proyek masih greenfield, belum ada data nyata). Pemulihan: user + database dibuat ulang dengan kredensial yang sama dari `.env` (yang tersimpan di `~/workspace`), lalu `php artisan migrate --seed` membangun ulang 40 tabel dengan data seed referensi. Tidak ada data anggota/produksi yang hilang karena belum ada.
- **Penyimpangan implementasi yang didokumentasikan (bukan keputusan produk):**
  - Tabel `certificate_files` dan `journal_files` TIDAK dibuat — ERD, kamus data, dan MIGRATION-PLAN Tahap 3 (5 migration / 5 tabel) memakai satu `file_asset_id` pada `certificates` dan `journals`; instruksi tugas yang menyebut 7 tabel tidak sesuai dengan dokumen kanonik tersebut. Satu file per sertifikat/jurnal sudah cukup untuk kebutuhan Tahap 07; bila nanti dibutuhkan banyak file, tambahkan tabel di tahap lanjutan.
  - Kolom `certificates.ukt_result_id` TIDAK dibuat — tabel `ukt_results` baru ada di Tahap 08; kolom itu ditambahkan bersama `ukt_event_id` di Tahap 08 (MIGRATION-PLAN 4.9b).
  - Sertifikat UKT tidak dapat diterbitkan lewat `certificate.issue` sampai Tahap 08 (ditolak 400) — sertifikat UKT hanya diterbitkan setelah hasil UKT disahkan.
  - Unggahan sertifikat anggota langsung berstatus `pending_verification` (kontrak H10); tidak ada endpoint submit terpisah untuk sertifikat. Bila sertifikat `needs_revision` lalu diubah pemilik, status kembali ke `pending_verification` secara otomatis.
  - Jurnal yang disetujui dapat dibaca semua anggota aktif (tidak ada field audience di skema jurnal); draft hanya penulis/reviewer/Admin.
  - Reviewer jurnal ditunjuk per akun (`journal.review` tidak ada di default level mana pun — diberikan Admin via override, sesuai LevelPermissionSeeder).
- **Keterbatasan diketahui:** daftar jurnal memakai filter `author_id` pada penulis utama saja (penulis tambahan tidak termasuk dalam filter itu).
- **QR/public certificate verification** tetap deferred ke backlog (belum disetujui pemilik proyek).
- **Import massal anggota** tetap deferred ke backlog (keputusan Tahap 05).

## 8. Exit criteria

- [x] Semua exit criteria tahap diperiksa.
- [x] Tidak ada perubahan di luar scope yang tidak dijelaskan (hanya scope Tahap 07; tidak ada modul Tahap 08–09).
- [x] Dokumentasi/status diperbarui (laporan ini + PROJECT-STATUS.md → Menunggu Review).
- [x] Bukti tes dilampirkan (§5 — hasil aktual, bukan klaim).

## 9. Permintaan persetujuan

Diminta persetujuan pemilik proyek atas Tahap 07 (Prestasi, Sertifikat & Jurnal) agar status dapat diubah menjadi **Lulus** dan Tahap 08 (UKT, Pembayaran & Ujian) dapat dimulai. Secara khusus diminta keputusan/konfirmasi atas:

1. Apakah desain satu-file-per-sertifikat/jurnal (`file_asset_id`) dan tidak adanya tabel `certificate_files`/`journal_files` dapat dipakai, atau perlu tabel file terpisah?
2. Apakah penolakan penerbitan sertifikat UKT sampai Tahap 08 sudah sesuai?
3. Apakah Tahap 08 boleh dimulai setelah persetujuan ini.
