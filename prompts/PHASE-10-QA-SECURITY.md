# PROMPT TAHAP 10 — INTEGRASI, QA, KEAMANAN, AKSESIBILITAS, UAT

Gunakan skill `$pimpda145-development`. Fokus pada verifikasi dan perbaikan, bukan penambahan fitur baru.

## Tujuan
Menguji kesiapan sistem secara menyeluruh sebelum rilis.

## Wajib dikerjakan
1. Susun test matrix dari `TRACEABILITY-MATRIX.md` dan `TEST-STRATEGY.md`.
2. Jalankan unit, integration, feature/API, E2E, regression, security, responsive, dan accessibility test sesuai stack.
3. Uji semua klasifikasi dan semua akses backend (termasuk URL/API/file/export langsung).
4. Uji NBDTS concurrency, status akun, reset, dan credential security.
5. Uji cabang, histori afiliasi, prestasi, sertifikat, materi, kegiatan, galeri.
6. Uji seluruh status dan alur pembayaran/UKT/ujian/approval/level change.
7. Uji backup dan restore pada lingkungan aman.
8. Review dependency/vulnerability report bila tool tersedia.
9. Uji desktop, tablet, mobile, keyboard, fokus, label, dan kontras.
10. Buat bug register prioritas Critical/High/Medium/Low; perbaiki sesuai scope dan retest.
11. Lakukan UAT dengan skenario yang disetujui pemilik proyek.

## Larangan
Jangan menjalankan tes destruktif pada produksi. Jangan membuat data nyata untuk test. Jangan menandai test PASS jika tidak dijalankan. Jangan menambah fitur non-kritis saat hardening tanpa persetujuan.

## Deliverable
- test plan dan matrix;
- test report;
- security review report;
- UAT report;
- bug register;
- release candidate notes.

## Exit criteria
Tidak ada blocker/critical terbuka; high risk diselesaikan atau diterima tertulis; alur kritis lulus; restore drill terbukti; UAT disetujui. Minta persetujuan release candidate.
