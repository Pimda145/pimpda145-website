# Release Candidate Notes — Tahap 10

Tanggal: 2026-12-03
Status: **DISETUJUI pemilik proyek 2026-12-03** (keputusan (c) — bersama
persetujuan (a) Tahap 10 dan (b) skenario UAT). **CATATAN JUJUR:**
penguji dan tanggal eksekusi UAT **tidak** disebutkan pemilik, dan
eksekusi UAT **belum dijalankan** — UAT tidak dinyatakan lulus.
Persetujuan ini **bukan** persetujuan go-live; go-live tetap menunggu
U-020, U-015, dan Tahap 11 (lihat `docs/deployment/GO-LIVE-PLAN.md`).

## Isi kandidat

- Seluruh kode dan dokumen sampai Tahap 09, ditambah perbaikan
  hardening Tahap 10 (lihat BUG-REGISTER.md).
- Tes: **196 lulus / 1225 assertions, 0 gagal** (194 SQLite + 2 MySQL).
- Rute: 357. Tabel: 59 (MySQL dev).
- Repo: https://github.com/Pimda145/pimpda145-website (commit
  `439110e8` + perbaikan Tahap 10 yang akan di-push setelah laporan ini).

## Yang TIDAK termasuk dalam kandidat ini

- Payment gateway (backlog).
- Kanal notifikasi eksternal — WhatsApp/email/SMS (U-013).
- Verifikasi sertifikat QR/publik (backlog).
- Ekspor xlsx/pdf (menunggu persetujuan library).
- Tiket help/support (rekomendasi).
- Restore via UI (hanya CLI, disengaja).
- Import anggota massal (backlog).

## Prasyarat sebelum go-live (di luar release candidate ini)

1. **U-020** — kebijakan privasi/retensi ditetapkan pemilik proyek
   (memblokir go-live menurut SECURITY-PRIVACY §9).
2. **U-015** — hosting/domain/backup produksi diputuskan (Tahap 11).
3. **UAT disetujui dan dieksekusi** — skenario di
   `docs/qa/UAT-SCENARIOS.md`.
4. **Keputusan tertunda yang memengaruhi isi produksi**: U-004
   (cakupan data cabang), U-005 (pembuat UKT Cabang), U-006
   (bobot/ambang lulus), U-008 (rubrik praktik), U-009 (biaya/rekening),
   U-010 (kuota), U-011 (pejabat pengesah), U-017 (penomoran sertifikat).
   Semuanya saat ini konfigurasi/placeholder — jangan isi dengan data
   karangan.
5. **Konfigurasi produksi**: `APP_DEBUG=false`,
   `SESSION_SECURE_COOKIE=true`, `expose_php=Off`, HTTPS, user DB
   least-privilege, CSP setelah handler inline dipindah ke file JS.
6. **N-006/N-007**: ambang kunci akun dan kanal token reset — bila
   diputuskan, aktifkan sebelum go-live.

## Lingkungan yang sudah terbukti jalan

- VM ini: PHP 8.3.6, MySQL 8.0.46, `php artisan serve`.
- Laptop pemilik (XAMPP Windows): PHP 8.3, MySQL root tanpa password,
  DB `pimpda145_dev`, Admin `1.145`, `php artisan serve` — lihat
  `docs/setup/SETUP-LOCAL.md` §10.
