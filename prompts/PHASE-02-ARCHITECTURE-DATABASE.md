# PROMPT TAHAP 02 — ARSITEKTUR TEKNIS, DATABASE, DAN API

Gunakan skill `$pimpda145-development`. Pastikan Tahap 00 dan 01 sudah ditinjau/disetujui. Baca `data-model.md`, `feature-spec.md`, `SECURITY-PRIVACY.md`, dan `workflows-and-acceptance.md`.

## Tujuan
Membuat rancangan teknis yang dapat diimplementasikan dan diuji. Pada tahap ini jangan membuat migration aplikasi kecuali pemilik proyek secara eksplisit menyetujui transisi ke implementasi.

## Wajib dikerjakan
1. Tentukan arsitektur yang sesuai dengan stack aktual dan kapasitas pemeliharaan.
2. Buat diagram arsitektur dan batas modul.
3. Finalisasi ERD/logical data model: PK, FK, unique, index, cardinality, lifecycle, dan status.
4. Rancang NBDTS allocator: concurrency, permanent allocation, no reuse, rollback/failure behavior.
5. Rancang klasifikasi dan permission teknis tanpa field jabatan organisasi terpisah.
6. Rancang authorization boundary: halaman, API, record, file, export, dan admin action.
7. Rancang file storage public/private.
8. Rancang API/route contract dan format validasi/error/response.
9. Rancang state transition dan transaction boundary untuk akun, branch membership, payment, exam, approval, dan level update.
10. Rancang audit, logging, backup/restore, dev/test/staging/production.
11. Buat migration plan dan dependency order.
12. Buat threat model ringkas dan risiko data pribadi.

## Larangan
Jangan hard-code bobot/ambang UKT, biaya, rekening, kuota baku, jabatan pejabat, scope cabang yang belum disepakati, atau identitas resmi yang belum diberikan. Jangan membuat keputusan produk baru.

## Deliverable
- `docs/architecture/SYSTEM-ARCHITECTURE.md`
- `docs/architecture/ERD.md` atau format diagram valid
- `docs/architecture/DATABASE-DICTIONARY.md`
- `docs/architecture/API-CONTRACTS.md`
- `docs/architecture/SECURITY-BOUNDARIES.md`
- `docs/architecture/MIGRATION-PLAN.md`

## Exit criteria
Rancangan bisa ditelusuri ke requirement; tidak ada relasi kritis yang ambigu; constraint dan transaksi kritis dijelaskan; izin backend dan data privat didefinisikan; semua pertanyaan bisnis diberi status. Minta persetujuan pemilik proyek sebelum implementasi schema.
