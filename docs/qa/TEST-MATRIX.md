# Test Matrix — Tahap 10

Tanggal: 2026-12-03. Status tiap baris didukung bukti di
`docs/qa/TEST-REPORT.md` atau file tes yang dirujuk. "Lulus" berarti
dijalankan dan lulus; "Draf" berarti belum dijalankan/disujui pemilik.

## 1. Traceability (REQ → tes)

| ID | Kebutuhan | File tes / bukti | Hasil |
|---|---|---|---|
| REQ-001 | Login NBDTS `n.145`, unik, konkuren | AuthTest, NbdtsAllocatorTest, NbdtsConcurrencyTest (MySQL, 10 worker → 1.145–10.145) | Lulus |
| REQ-002 | Tingkatan & jabatan digabung | MemberManagementTest, DashboardTest (15 level via API) | Lulus |
| REQ-003 | Melati Siswa/Kader, placeholder Pendekar | DashboardTest, ClassificationAccessTest (label Melati per level) | Lulus |
| REQ-004 | Kader & Pendekar akses modul cabang | BranchManagementTest, ClassificationAccessTest (10/10 level Kader/Pendekar GET /cabang-latihan 200) | Lulus |
| REQ-005 | Website publik | ContentManagementTest, smoke live-server (beranda 200, konten publik 200) | Lulus |
| REQ-006 | Dashboard per klasifikasi | DashboardTest, ClassificationAccessTest (15/15 level) | Lulus |
| REQ-007 | Materi & Info Kegiatan | ContentManagementTest | Lulus |
| REQ-008 | Prestasi Prestasi/Pemasalan | AchievementCertificateJournalTest | Lulus |
| REQ-009 | Sertifikat anggota & UKT | AchievementCertificateJournalTest, UktEndToEndTest (sertifikat hanya setelah pengesahan) | Lulus |
| REQ-010 | UKT Pimda/Cabang | UktEndToEndTest | Lulus |
| REQ-011 | Teori online & praktik langsung | UktEndToEndTest (skor teori/praktik terpisah) | Lulus |
| REQ-012 | Penguji → penanggung jawab → pejabat | UktEndToEndTest (urutan approval, bypass 403, double-approve 400) | Lulus |
| REQ-013 | Pembayaran manual & verifikasi | UktEndToEndTest (bukti ≠ verifikasi, self-verify 403, idempotency) | Lulus |
| REQ-014 | Cabang, roster, jadwal, absensi, evaluasi | BranchManagementTest (roster lintas cabang 403, absensi unik, evaluasi privat) | Lulus |
| REQ-015 | Jurnal/Penelitian | AchievementCertificateJournalTest | Lulus |
| REQ-016 | Notifikasi, audit, laporan | AdminReportingTest | Lulus |
| REQ-017 | Password tak dapat dilihat Admin | AuthTest, PasswordResetTest; grep: tidak ada password plaintext di log/UI/DB | Lulus |
| REQ-018 | Backup/restore aman | Drill restore 2026-12-03 (59 tabel, jumlah baris cocok) + AdminReportingTest (backup completed) | Lulus (dev) |

## 2. Matriks permission per klasifikasi (ringkas)

Semua 15 level diuji di `ClassificationAccessTest` (33 tes baru):

| Klasifikasi | Dashboard | /admin | /cabang-latihan | /api/v1/levels |
|---|---|---|---|---|
| Admin | redirect → /admin 200 | 200 | (modul Admin) | 200 (15 item) |
| Siswa 1–4 | 200 + label Melati | 403 | 403 | 200 (15 item) |
| Kader Dasar/Muda/Madya/Kepala/Utama | 200 + label Melati | 403* | 200 | 200 (15 item) |
| Pendekar Muda/Madya/Kepala/Utama/Besar | 200 + label Melati | 403* | 200 | 200 (15 item) |

\* Admin area ditolak untuk non-Admin; halaman Admin khusus Kader/Pendekar
(bila diberi izin eksplisit via override) tidak diuji di sini — override
diuji di PermissionTest.

## 3. Matriks keamanan

| Serangan / risiko | Kontrol yang diuji | Hasil |
|---|---|---|
| IDOR (akses record orang lain) | File privat, prestasi, ujian, laporan cabang ber-scope | Lulus (403) |
| XSS | Tidak ada output Blade tanpa escape (`{!!` = 0); input tervalidasi | Lulus (statis) |
| CSRF | POST tanpa token 419, dengan token 200 (live-server) | Lulus |
| SQL injection | Semua `whereRaw`/`selectRaw` memakai binding; tidak ada interpolasi user input | Lulus (statis) |
| Brute force login | Throttle 5/menit pada login & reset | Lulus (konfigurasi + tes) |
| Sesi akun ditangguhkan | Middleware `account.active` logout + 403 | Lulus (tes + live) |
| File privat via URL publik | `/storage/...` 403 walau file ada; unduhan lewat `FileService::canDownload` | Lulus |
| Secret di repo/log | Grep: tidak ada kredensial nyata; `.env` tidak ter-commit; secret pengaturan hanya `has_value` | Lulus |
| Header keamanan | Middleware `SecurityHeaders` (baru Tahap 10) | Lulus |
| Dependensi | `composer audit` | Lulus — tidak ada advisory |

## 4. Matriks aksesibilitas & responsif

| Item | Bukti | Hasil |
|---|---|---|
| `lang="id"`, viewport | layouts/app.blade.php | Lulus |
| Semua `<img>` punya `alt` | 3/3 gambar galeri memakai `alt_text` | Lulus |
| Semua input punya nama aksesibel | 12 input placeholder-only diperbaiki Tahap 10 (aria-label); radio ujian terbungkus `<label>` | Lulus |
| Fokus keyboard terlihat | `:focus-visible` outline 2px di public/css/app.css | Lulus (statis) |
| Kontras teks/latar ≥ 4.5:1 | Dihitung: teks 17.07, muted 7.26, inverse/aksen 7.82, danger 7.51, sukses 6.94 | Lulus |
| Breakpoint 640/1024/1440 | Media query di public/css/app.css; sidebar jadi drawer < 1024px | Lulus (statis) |
| Walkthrough keyboard sungguhan | — | NOT RUN (tanpa browser) |
| Render tablet/mobile sungguhan | — | NOT RUN (tanpa perangkat) |

## 5. Matriks alur kritis end-to-end

| Alur | Tes | Hasil |
|---|---|---|
| Daftar UKT → bukti bayar → verifikasi → ujian → nilai → review → sahkan → level berubah + sertifikat | UktEndToEndTest (26 tes) | Lulus |
| Kuota 1 + 3 pendaftar paralel | UktQuotaConcurrencyTest (MySQL) → 201/409/409, 1 baris | Lulus |
| NBDTS 10 worker paralel | NbdtsConcurrencyTest (MySQL) → 1.145–10.145 unik | Lulus |
| Backup → restore (dev) | Drill manual 2026-12-03 | Lulus |
| Login → ganti password pertama → dashboard | AuthTest + smoke live-server | Lulus |
| Suspend akun → sesi aktif ditolak | AuthTest, DashboardTest | Lulus |
