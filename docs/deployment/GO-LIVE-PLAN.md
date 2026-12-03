# Go-Live Plan — DRAF

Dokumen ini adalah rencana peluncuran (go-live) aplikasi PIMPDA 145.
**Status: DRAF — BELUM DISETUJUI, BUKAN PERSETUJUAN GO-LIVE.**
Go-live hanya terjadi bila semua gate di §2 terpenuhi DAN pemilik proyek
memberi keputusan go-live secara eksplisit dan terpisah.

## 1. Yang dimaksud go-live

Aplikasi dapat diakses anggota dan Admin lewat domain resmi dengan
HTTPS, memakai database produksi, dengan data awal yang sudah
divalidasi. Laptop pemilik (`http://127.0.0.1:8000`, XAMPP) dan VM ini
**bukan** produksi — keduanya lingkungan pengembangan lokal.

## 2. Decision gate (semua harus terpenuhi)

| # | Gate | Status saat dokumen ditulis | Pemilik keputusan |
|---|---|---|---|
| G1 | Tahap 00–10 Lulus | **Ya** (Tahap 10 Lulus 2026-12-03) | Pemilik proyek |
| G2 | Release candidate disetujui | **Ya** (2026-12-03) — lihat `docs/qa/RELEASE-CANDIDATE.md` | Pemilik proyek |
| G3 | Skenario UAT disetujui | **Ya** (2026-12-03) | Pemilik proyek |
| G4 | UAT **dieksekusi** dan hasilnya ditandatangani | **BELUM** — penguji dan tanggal belum disebutkan | Pemilik proyek / penguji |
| G5 | Hosting, domain, database service, storage, biaya, pemilik akun diputuskan (U-015) | **BELUM** | Pemilik proyek |
| G6 | Kebijakan privasi/retensi disetujui (U-020) | **BELUM** | Pemilik proyek |
| G7 | Runbook deployment + checklist produksi terisi untuk server tujuan | **Sebagian** — runbook dan checklist ada; nilai server belum ada (menunggu G5) | Tim teknis / pemilik |
| G8 | Keputusan tertunda yang memengaruhi isi produksi diputuskan atau diterima tertulis sebagai placeholder: U-004, U-005, U-006, U-008, U-009, U-010, U-011, U-017 | **BELUM** — semuanya masih konfigurasi/placeholder | Pemilik proyek |
| G9 | Keputusan go-live eksplisit pemilik proyek (terpisah dari persetujuan Tahap 11) | **BELUM** | Pemilik proyek |

**Bila satu gate belum terpenuhi: go-live TIDAK dilakukan.**

## 3. Urutan peluncuran (bila semua gate terpenuhi)

1. **T-7 hari (atau sesuai kesepakatan):** umumkan maintenance window
   dan jadwal go-live ke Admin/pengelola; bekukan perubahan fitur
   (hanya perbaikan kritis).
2. **T-1 hari:** jalankan deployment staging mengikuti
   `docs/deployment/DEPLOYMENT-RUNBOOK.md` §1–§3; smoke test staging
   lulus; backup diuji restore-nya.
3. **Hari-H, maintenance window:** deployment production mengikuti
   runbook §4–§5 (persetujuan production → backup → migrate →
   smoke test).
4. **Hari-H + 0–24 jam:** pantau log/error; Admin memverifikasi
   dashboard, antrean, laporan, dan satu alur UKT simulasi (data
   fiktif).
5. **Hari-H + 1 minggu:** tinjauan pasca-go-live — jumlah error,
   keluhan pengguna, hasil backup terjadwal pertama, restore drill
   berikutnya.

## 4. Data awal (hanya bila G6 terpenuhi)

1. Data awal **hanya** dari file resmi yang disetujui pemilik proyek.
2. Sebelum impor: validasi format, dedupe NBDTS/nama, preview isi
   (jumlah baris, baris bermasalah) — impor massal belum dibangun
   (backlog Tahap 01); bila impor massal dibutuhkan, bangun dengan
   preview + validasi + error report + transaction/rollback, dan
   minta persetujuan terpisah.
3. **Jangan** mengimpor data anggota nyata sebelum izin dan prosedur
   privasi siap (G6).
4. Akun Admin pertama dibuat lewat `php artisan pimpda145:create-admin`
   di terminal interaktif server (lihat
   `docs/deployment/PRODUCTION-CHECKLIST.md` §5). NBDTS pertama yang
   dialokasikan adalah `1.145`.

## 5. Kriteria batal (go/no-go)

Batalkan atau tunda go-live bila salah satu terjadi:

- Smoke test production gagal dan tidak dapat diperbaiki dalam
  maintenance window.
- Restore backup gagal diuji.
- HTTPS tidak aktif atau sertifikat tidak valid.
- `APP_DEBUG=true` di production.
- Secret/kredensial ditemukan di repository atau log.
- UAT menemukan cacat Critical yang belum diperbaiki.

Keputusan batal diambil penanggung jawab deployment bersama pemilik
proyek; bila batal, jalankan rollback sesuai runbook §7 dan umumkan
jadwal baru.

## 6. Setelah go-live

- Frekuensi backup, restore drill, update dependency, retensi,
  monitoring, dan jalur pelaporan masalah mengikuti
  `docs/deployment/TRAINING-MAINTENANCE.md`.
- Perubahan berikutnya mengikuti gerbang tahap yang sama
  (persetujuan pemilik per perubahan; tidak ada perubahan langsung
  di server produksi tanpa jejak di repository).
