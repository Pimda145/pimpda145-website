# Bug Register — Tahap 10

Tanggal: 2026-12-03. Prioritas: Critical = data/keamanan rusak atau
alur kritis macet; High = risiko keamanan/go-live; Medium = fungsi/
aksesibilitas menyimpang dari spesifikasi; Low = kebersihan/risiko
konfigurasi.

## Bug yang ditemukan & diperbaiki di Tahap 10

| ID | Bug | Prioritas | Perbaikan | Retest |
|---|---|---|---|---|
| BUG-10-01 | Tidak ada header keamanan pada respons HTTP (tidak ada `X-Frame-Options`, `X-Content-Type-Options`, `Referrer-Policy`) | High | Middleware baru `app/Http/Middleware/SecurityHeaders.php`, didaftarkan global di `bootstrap/app.php` | `ClassificationAccessTest::test_security_headers_present_on_public_page` lulus; smoke live-server |
| BUG-10-02 | Nilai token warna `public/css/app.css` menyimpang dari DESIGN-TOKENS.md kanonik (mis. teks `#1c2530` vs `#1C1C1A`, muted `#5b6773` vs `#575753`, danger `#a33a3a` vs `#8F1D13`, sukses `#2e6b45` vs `#1F5C2E`, latar alert berbeda) | Medium | Nilai diselaraskan ke token kanonik §2.2/§9 | Kontras dihitung ulang: semua pasangan ≥ 4.5:1 (17.07 / 7.26 / 7.82 / 7.51 / 6.94); suite penuh hijau |
| BUG-10-03 | 12 input form hanya memakai `placeholder` tanpa nama aksesibel (label/aria-label): tanggal & alasan pindah/akhiri afiliasi cabang, alasan batal sesi, alasan hapus galeri, referensi & alasan verifikasi/tolak pembayaran UKT, keputusan & catatan review/pengesahan UKT, textarea esai ujian | Medium | `aria-label` ditambahkan di `admin/branches/show`, `admin/gallery/show`, `admin/ukt/show`, `ukt/exam` | Pemeriksaan statis ulang: 0 input tanpa nama aksesibel (di luar input hidden/CSRF); suite penuh hijau |
| BUG-10-04 | `.env.example` memakai `APP_DEBUG=true` dan tidak menyebut `SESSION_SECURE_COOKIE` | Low | `APP_DEBUG=false` + komentar; `SESSION_SECURE_COOKIE=false` + komentar wajib true di produksi | Verifikasi baca file; suite penuh hijau |
| BUG-10-05 | Celah cakupan tes: 5 dari 15 klasifikasi (siswa_4, kader_kepala, pendekar_madya, pendekar_kepala, pendekar_utama) belum pernah dibuat sebagai akun dalam tes apa pun | Medium | Tes baru `tests/Feature/ClassificationAccessTest.php` (33 tes: dashboard + levels API per level, Siswa ditolak cabang/Admin, semua Kader/Pendekar buka cabang, header keamanan) | 33 lulus / 118 assertions; suite penuh 194 lulus / 1205 assertions |

## Bug terbuka

Tidak ada bug Critical/High/Medium/Low terbuka dari Tahap 10.

## Catatan yang dibawa dari tahap sebelumnya (bukan bug baru)

- `meta.total` daftar materi bisa sedikit melebihi item terlihat bila
  ada materi di luar audience (filter audience di memori; bukan
  kebocoran data) — Tahap 06.
- Teks disabled 2.75:1 — dikecualikan WCAG untuk elemen nonaktif.
- Ekspor xlsx/pdf ditolak 422 — menunggu persetujuan library
  (Tahap 09).
- Restore hanya lewat CLI — disengaja (destruktif); prosedur ada di
  `docs/admin/ADMIN-GUIDE.md`.
