# Security Review — Tahap 10

Tanggal: 2026-12-03
Lingkungan: VM dev (HTTP lokal). **Bukan** review produksi — produksi
belum ada (U-015).

## 1. Ringkasan

- `composer audit`: **tidak ada advisory kerentanan** pada dependensi
  yang terkunci.
- 1 temuan High diperbaiki di tahap ini (header keamanan tidak ada).
- Tidak ada temuan Critical.
- 6 risiko terbuka dicatat untuk go-live (bukan bug produk saat ini):
  keputusan yang belum diputuskan + konfigurasi produksi.

## 2. Temuan dan perbaikan

| ID | Temuan | Prioritas | Status |
|---|---|---|---|
| SEC-01 | Tidak ada header keamanan pada respons (tidak ada `X-Frame-Options`, `X-Content-Type-Options`, `Referrer-Policy`). Aplikasi rentan clickjacking bila di-frame situs lain. | High | **Diperbaiki** — middleware `SecurityHeaders` baru, terpasang global; tes `ClassificationAccessTest::test_security_headers_present_on_public_page` lulus |
| SEC-02 | `.env.example` berisi `APP_DEBUG=true` dan tidak menyebut `SESSION_SECURE_COOKIE` — operator yang menyalin contoh ke produksi berisiko membocorkan detail error dan memakai cookie non-aman. | Low | **Diperbaiki** — `APP_DEBUG=false` + komentar; `SESSION_SECURE_COOKIE=false` + komentar wajib true di produksi |
| SEC-03 | Nilai token warna di `public/css/app.css` menyimpang dari DESIGN-TOKENS.md (satu sumber kebenaran token dilanggar). Bukan kebocoran, tetapi drift yang bisa menyembunyikan perubahan kontras di masa depan. | Medium | **Diperbaiki** — nilai diselaraskan ke token kanonik; kontras dihitung ulang, semua ≥ 4.5:1 |

## 3. Kontrol yang terverifikasi ada dan bekerja

- **Auth**: password di-hash (bcrypt, `BCRYPT_ROUNDS=12` di contoh);
  Admin tidak dapat melihat password; reset token satu kali pakai dan
  kedaluwarsa (PasswordResetTest); throttle login/reset 5/menit.
- **Sesi**: cookie sesi terenkripsi (`EncryptCookies` pertama di grup
  API); HttpOnly + SameSite=lax terverifikasi di header live-server;
  rotasi/invalidasi sesi saat logout dan saat akun diblokir
  (`EnsureAccountActive`).
- **Otorisasi**: deny-by-default; semua rute privat di grup
  `auth` + `account.active`; policy di backend (bukan hanya menu);
  IDOR diuji (file, prestasi, ujian, laporan cabang ber-scope → 403).
- **File**: file privat di `storage/app/private`, tidak ada symlink
  `public/storage`; unduhan hanya lewat `FileService::canDownload`
  (publik / pemilik / izin / relasi); upload tervalidasi
  (jenis/ukuran, storage key acak).
- **Input**: tidak ada output Blade tanpa escape; semua raw SQL
  memakai binding; semua POST form memakai `@csrf` (0 form tanpa
  token); validasi server-side di Form Request.
- **Pembayaran/UKT**: bukti upload tidak otomatis berarti lunas;
  verifikasi butuh reviewer + alasan; approval berurutan dan atomik
  dengan perubahan level (double-approve ditolak 400, ditemukan dan
  diperbaiki di Tahap 08).
- **Audit**: perubahan NBDTS/status/level/izin/pembayaran/nilai/
  pengesahan/sertifikat/ekspor sensitif diaudit; audit log append-only
  dan hanya untuk `audit.view`; secret pengaturan tidak pernah
  dikembalikan (hanya `has_value`).
- **Backup**: backup MySQL + ZIP file privat; status gagal dicatat
  `failed` (bukan sukses palsu); restore drill dev terbukti.

## 4. Risiko terbuka untuk go-live (bukan blocker tahap ini)

| Risiko | Dampak | Tindakan |
|---|---|---|
| U-020 kebijakan privasi/retensi belum diputuskan | Go-live diblokir oleh SECURITY-PRIVACY §9 | Pemilik proyek harus menetapkan sebelum produksi |
| U-015 hosting/domain/backup produksi belum diputuskan | Tidak ada target RPO/RTO, HTTPS, dan user DB least-privilege | Diputuskan di Tahap 11 |
| N-006 ambang penguncian akun belum diputuskan (null) | Hanya rate limit + kunci manual; tidak ada kunci otomatis | Pemilik proyek memutuskan ambang, lalu aktifkan |
| N-007 kanal token reset belum diputuskan | Reset masih lewat password sementara Admin | Pemilik proyek memutuskan kanal |
| CSP belum diterapkan | Inline `onclick`/style di layout akan rusak bila CSP ketat dipasang tanpa refactor | Pindahkan handler inline ke file JS di Tahap 11, lalu aktifkan CSP |
| Header `X-Powered-By: PHP/8.3.6` terekspos | Membocorkan versi PHP | Set `expose_php=Off` di konfigurasi server produksi (Tahap 11) |
| `SESSION_SECURE_COOKIE` masih false di dev | Wajar di HTTP lokal; wajib true di produksi HTTPS | Checklist Tahap 11 |

## 5. Yang tidak diklaim

- Tidak ada penetration test eksternal yang dijalankan.
- Tidak ada klaim "bebas XSS/SQLi" — yang dibuktikan adalah kontrol
  yang tercantum di §3 dan hasil tes di TEST-REPORT.md.
- Review ini memakai kode + tes + smoke live-server di VM dev; tidak
  mencakup server produksi (belum ada).
