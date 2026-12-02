# PROMPT TAHAP 00 — AUDIT AWAL DAN PEMERIKSAAN LINGKUNGAN

Gunakan skill `$pimpda145-development`. Baca `AGENTS.md`, `PROJECT_DECISIONS.md`, `DEVELOPMENT-ROADMAP.md`, `PROJECT-STATUS.md`, dan referensi relevan.

## Tujuan
Lakukan audit read-only terhadap repo dan lingkungan pengembangan agar kita mengetahui keadaan yang sebenarnya sebelum menyusun atau mengubah sistem.

## Wajib diperiksa
1. Struktur folder/file dan apakah proyek baru atau sudah berjalan.
2. Bahasa, framework, versi runtime, package manager, dependency dan lockfile.
3. Database, versi server/client, schema/migration/seeder yang ada.
4. Route, controller/service, model, authentication, authorization, API, UI components.
5. Test, lint, formatter, build scripts, CI/CD, dan dokumentasi.
6. Konfigurasi environment dan `.env.example`; jangan cetak isi secret.
7. Git root, branch, commit terakhir, status kerja, file untracked, dan perubahan belum commit.
8. Infrastruktur/deployment yang sudah tersedia jika dapat dibuktikan.
9. Risiko keamanan yang tampak dari inspeksi awal tanpa melakukan penetration test destruktif.

## Larangan
- Jangan mengubah kode aplikasi, database, schema, configuration, atau dependencies.
- Jangan menjalankan migration, seeder, reset, cleanup, atau perintah destruktif.
- Jangan menghapus atau menimpa perubahan lokal.
- Jangan mengasumsikan PHP/MySQL atau framework tertentu; verifikasi apa yang benar-benar dipakai.

## Deliverable
Buat:
- `docs/audit/REPOSITORY-AUDIT.md`
- `docs/audit/ENVIRONMENT-AUDIT.md`
- `docs/audit/GIT-BASELINE.md`
- `docs/audit/INITIAL-RISK-REVIEW.md`

Setiap fakta harus disertai sumber bukti (path, perintah, versi, atau output aman). Pisahkan fakta, asumsi, dan rekomendasi.

## Exit criteria
- Semua bagian wajib diaudit atau diberi status `Tidak Tersedia` beserta alasannya.
- Status Git dan perubahan lokal tercatat.
- Tidak ada perubahan ke kode/data/config akibat audit.
- Rekomendasi stack hanya berdasarkan hasil audit dan kebutuhan pemeliharaan.

Akhiri dengan laporan Tahap 00. Jangan memulai Tahap 01 sebelum pemilik proyek meninjau hasil audit.
