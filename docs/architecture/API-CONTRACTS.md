# Kontrak API & Route — PIMPDA 145 Kabupaten Serang

Tanggal: 2026-12-02 (Asia/Jakarta)
Tahap: 02 — Arsitektur Teknis, Database, dan API
Status dokumen: Draft Tahap 02 — Menunggu Review pemilik proyek
Stack: PHP 8.2 + Laravel + MySQL (D-020, disetujui 2026-12-02)

Sumber kebenaran (urutan sesuai `AGENTS.md` §2):
1. `PROJECT_DECISIONS.md` (D-001 s.d. D-020 disetujui; U-001 s.d. U-020 belum diputuskan, kecuali U-003 yang kini D-020).
2. `DEVELOPMENT-ROADMAP.md` Tahap 02.
3. `docs/product/PRODUCT-REQUIREMENTS.md`, `SITEMAP.md` (69 halaman), `USER-FLOWS.md` (F-01 s.d. F-18), `PERMISSION-MATRIX.md`, `OPEN-DECISIONS.md`, `PRIORITIZED-BACKLOG.md`.
4. `.agents/skills/pimpda145-development/references/feature-spec.md`, `data-model.md`, `workflows-and-acceptance.md`, `SECURITY-PRIVACY.md`.

Dokumen pendamping Tahap 02: `SYSTEM-ARCHITECTURE.md`, `ERD.md`, `DATABASE-DICTIONARY.md`, `SECURITY-BOUNDARIES.md`, `MIGRATION-PLAN.md`.

> **Bukan keputusan produk baru.** Dokumen ini merancang kontrak teknis dari kebutuhan Tahap 01. Semua angka/kebijakan yang belum diputuskan (biaya, bobot, ambang lulus, kuota, rubrik, nama pejabat, scope cabang, logo/warna resmi) tetap konfigurasi/placeholder dan **tidak** di-hard-code di sini. Yang belum diputuskan tetap pertanyaan terbuka (lihat §10 dan `OPEN-DECISIONS.md`).

---

## 1. Ruang lingkup dan keputusan arsitektur API

### 1.1 Dua jenis route — dan hanya dua

| Jenis route | Teknologi | Auth | Dipakai untuk |
|---|---|---|---|
| **Web routes** (`routes/web.php`) | Blade + session | Session cookie Laravel + CSRF | Semua halaman UI: publik, portal anggota, panel Admin (SITEMAP P-01 s.d. S-06). Ini jalur utama aplikasi. |
| **API JSON internal** (`routes/api.php`, prefix `/api/v1`) | JSON | Session auth + CSRF (lihat §2.1) | Interaksi AJAX/fetch dari halaman Blade sendiri (autosave ujian, daftar dinamis, notifikasi, upload bukti). **Bukan API publik.** |

### 1.2 Keputusan yang ditetapkan di sini

1. **API internal memakai session auth + CSRF, bukan token bearer.** Laravel Sanctum **tidak** dipakai untuk token API pada rilis awal. Alasan: tidak ada klien eksternal/aplikasi mobile pada rilis awal; session cookie Laravel sudah menyediakan auth + CSRF + invalidasi sesi (REQ-AUTH-06). Bila di kemudian hari ada klien eksternal, Sanctum token ditambahkan sebagai keputusan baru — bukan dengan mengubah kontrak ini diam-diam.
2. **API eksternal/publik TIDAK ada di rilis awal.** Tidak ada endpoint publik ber-token, tidak ada dokumentasi API publik, tidak ada API key. Endpoint `/api/v1/public/*` pada §5.2 hanya melayani halaman publik Blade sendiri (session-less read, rate-limited, data agregat/publik saja) — bukan API publik untuk pihak ketiga.
3. **Satu kontrak response untuk semua endpoint JSON** (§3). Web routes Blade memakai redirect + flash message + error validasi Blade standar Laravel, bukan envelope JSON.
4. **Otorisasi selalu di backend** (§2.2): setiap endpoint memeriksa permission teknis (Policy/Gate) **dan** record scope; menyembunyikan menu bukan keamanan (`AGENTS.md` §4).
5. **Tidak ada endpoint yang mengubah tingkatan, NBDTS, hasil UKT final, atau status pembayaran secara langsung di luar alur yang ditentukan** (§9). Endpoint semacam itu tidak dirancang dan tidak boleh ditambahkan tanpa keputusan.

### 1.3 Konvensi penamaan

- Path memakai bahasa Inggris, kebab-case, plural untuk koleksi: `/api/v1/members`, `/api/v1/ukt-events/{id}/registrations`.
- Parameter path memakai `{id}` (integer, primary key) — kecuali NBDTS yang dipakai sebagai **input login/pencarian**, bukan sebagai path parameter publik (pencarian NBDTS tidak membocorkan data kepada yang tidak berwenang; `SECURITY-PRIVACY.md` §4).
- Query string: `page`, `per_page`, `q` (pencarian), `sort`, `filter[...]` (lihat §3.4).
- Versi API: `/api/v1`. Perubahan yang tidak kompatibel memakai `/api/v2` (bukan mengubah v1 diam-diam).
- Zona waktu: server menyimpan timestamp UTC; tampilan memakai Asia/Jakarta (REQ non-fungsional §7).
- Bahasa: semua pesan error/validasi Bahasa Indonesia.

---

## 2. Autentikasi & otorisasi

### 2.1 Autentikasi

| Jalur | Mekanisme |
|---|---|
| Web (Blade) | Session cookie Laravel (`web` guard). Cookie: `Secure`, `HttpOnly`, `SameSite=Lax` (produksi HTTPS). Rotasi session ID setelah login; invalidasi sesi saat logout dan setelah reset password penting (`SECURITY-PRIVACY.md` §2). |
| API JSON internal | Guard yang sama (`web` guard, session cookie) + header CSRF `X-CSRF-TOKEN` pada setiap request tulis (POST/PUT/PATCH/DELETE). Request AJAX tanpa CSRF token yang valid ditolak 419. Tidak ada token bearer pada rilis awal (§1.2). |
| Login | NBDTS format `n.145` + password (REQ-AUTH-01, F-01). Pesan error login generik — tidak membocorkan apakah NBDTS terdaftar. |
| Reset password | Token acak satu kali pakai + kedaluwarsa, disimpan dalam bentuk aman (hash); token tidak pernah dicatat di log (REQ-AUTH-05, F-03). Reset oleh Admin menerbitkan password sementara; password lama tidak pernah ditampilkan (D-016). |
| Password sementara | Wajib diganti saat login pertama; sampai diganti, akun berstatus menunggu aktivasi dan tidak dapat memakai portal (REQ-AUTH-04, F-02). |

### 2.2 Otorisasi — Policy/Gate + permission teknis

- **Permission teknis** adalah kunci string dengan pola `{domain}.{action}` (finalisasi dari usulan `PERMISSION-MATRIX.md` §5). Daftar kunci final ada di §2.3.
- **Effective permission** dihitung deterministik: permission dasar dari klasifikasi aktif (`level_permissions`) + pengecualian per akun (`account_permissions`, grant/revoke dengan alasan, diaudit). Perhitungan ini dipakai server-side; frontend hanya menampilkannya.
- **Policy per model** (Laravel Policy): `MemberPolicy`, `BranchPolicy`, `UktEventPolicy`, `PaymentPolicy`, `ExamResultPolicy`, `AchievementPolicy`, `CertificatePolicy`, `JournalPolicy`, `ContentPolicy`, `ReportPolicy`. Policy memeriksa (a) permission teknis, (b) kepemilikan record (`own` vs orang lain), (c) record scope cabang (U-004 — default sementara: cabang tanggung jawab; lihat §10), (d) status record (mis. tidak boleh edit hasil yang sudah disahkan).
- **Gate khusus**: `ukt.approve`, `payment.verify`, `permission.manage`, `audit.view`, `backup.manage` — hanya untuk tindakan sensitif.
- **Deny by default.** Tanpa permission → 403. Akses ke record orang lain tanpa izin → 403 (anti-IDOR; bukan 404 yang membocorkan keberadaan record — kecuali untuk pencarian publik, lihat §3.5).
- **Pemisahan tugas UKT (default sementara, N-003):** satu akun tidak boleh merangkap penguji + penanggung jawab + pejabat pengesah pada hasil UKT yang sama. Backend menolak aksi kedua/ketiga oleh akun yang sama pada hasil yang sama (403 + pesan). Pengirim tidak dapat menyetujui datanya sendiri (prestasi, sertifikat, hasil UKT).
- **Akun non-aktif tidak dapat memakai sesi aktif:** middleware memeriksa `account_status` pada setiap request terautentikasi; akun ditangguhkan/nonaktif/diarsipkan/terkunci → sesi diinvalidasi, redirect login + pesan (F-01 jalur gagal; `PERMISSION-MATRIX.md` §7).

### 2.3 Daftar permission teknis (kunci final)

Kunci di bawah ini adalah finalisasi usulan `PERMISSION-MATRIX.md` §5. Klasifikasi pemegang default mengikuti matriks tersebut; perubahan pemegang memerlukan persetujuan pemilik proyek bila menyentuh keputusan organisasi.

| Kelompok | Permission | Pemegang default |
|---|---|---|
| Admin | `admin.access` | Admin |
| Anggota | `member.create`, `member.view`, `member.edit`, `member.archive`, `member.suspend`, `member.reset_password` | Admin |
| Profil | `profile.edit.own` | Semua anggota |
| Cabang | `branch.view`, `branch.create`, `branch.edit`, `branch.archive`, `branch.roster.manage`, `branch.attendance.record`, `branch.evaluation.create`, `branch.evaluation.view.sensitive`, `branch.report.view` | Kader/Pendekar/Admin (cakupan record mengikuti U-004) |
| Konten | `content.create`, `content.publish`, `material.view`, `activity.manage`, `gallery.manage`, `announcement.manage` | Admin (kelola); anggota (baca sesuai audience) |
| Prestasi | `achievement.submit.own`, `achievement.review` | Anggota (kirim); Admin (review) |
| Sertifikat | `certificate.submit.own`, `certificate.verify`, `certificate.issue`, `certificate.revoke` | Anggota (unggah); Admin (verifikasi/terbit/cabut) |
| Jurnal | `journal.submit`, `journal.review` | Kader/Pendekar (tulis); reviewer ditunjuk (tinjau) |
| UKT | `ukt.create`, `ukt.publish`, `ukt.register`, `ukt.score.practical`, `ukt.score.essay`, `ukt.review`, `ukt.approve`, `ukt.correct` | Admin (buat/terbit); peserta (daftar); peran fungsional ditunjuk per event |
| Pembayaran | `payment.verify` | Petugas verifikasi ditunjuk |
| Laporan | `report.view`, `report.export`, `report.export.sensitive` | Admin; Kader/Pendekar (laporan cabang/pembinaan) |
| Pengaturan | `settings.manage`, `permission.manage`, `audit.view`, `backup.manage` | Admin berwenang |

---

## 3. Format response, error, validasi, pagination

### 3.1 Envelope response sukses

Semua response JSON sukses memakai envelope yang sama:

```json
{
  "success": true,
  "data": { "...": "payload utama (objek atau array)" },
  "meta": { "page": 1, "per_page": 15, "total": 42, "last_page": 3 },
  "errors": null
}
```

- `meta` hanya ada pada response daftar (paginasi, §3.4); pada response objek tunggal `meta` boleh berisi info tambahan (mis. `meta.attempt_remaining`) atau `null`.
- `errors` selalu `null` pada sukses.
- Field sensitif **tidak pernah** diserialisasi: `password_hash`, reset token, token aktivasi, secret. Serializer/Resource Laravel (`JsonResource`) adalah satu-satunya jalur output JSON untuk model — tidak ada `toArray()` mentah pada model yang mengandung field sensitif.

### 3.2 Envelope response error

```json
{
  "success": false,
  "data": null,
  "meta": null,
  "errors": {
    "code": "VALIDATION_ERROR",
    "message": "Ada field yang tidak valid.",
    "fields": { "nbdts": ["Format NBDTS tidak valid."] }
  }
}
```

- `errors.code` adalah kode mesin yang stabil (lihat §3.3); `errors.message` Bahasa Indonesia, aman ditampilkan ke pengguna.
- `errors.fields` hanya ada pada error validasi (422).
- Pesan error tidak membocorkan: keberadaan akun (login), isi data pribadi, token, atau detail internal (stack trace tidak pernah dikirim ke klien; hanya `request_id` untuk pelacakan di log server).

### 3.3 Kode status HTTP dan kode error

| HTTP | `errors.code` | Dipakai untuk |
|---|---|---|
| 200 | — | GET/PUT/PATCH/DELETE berhasil (DELETE berhasil tanpa body memakai 204, lihat di bawah) |
| 201 | — | POST berhasil membuat resource |
| 202 | — | Diterima untuk diproses async (ekspor besar via queue) |
| 204 | — | DELETE berhasil, tanpa body |
| 400 | `BAD_REQUEST` | Request malformed / state tidak memungkinkan (mis. aksi pada status yang salah) |
| 401 | `UNAUTHENTICATED` | Belum login / sesi kedaluwarsa |
| 403 | `FORBIDDEN` | Login tetapi permission/record scope tidak mencukupi; termasuk pemisahan tugas UKT dan self-approval |
| 404 | `NOT_FOUND` | Resource tidak ada (atau tidak boleh diketahui keberadaannya oleh peminta) |
| 409 | `CONFLICT` | Konflik state: pendaftaran ganda aktif, kuota penuh, duplikasi NBDTS, absensi ganda, versi soal sudah terkunci |
| 410 | `GONE` | Token reset/aktivasi sudah dipakai atau kedaluwarsa |
| 419 | `CSRF_TOKEN_MISMATCH` | CSRF token tidak valid/kedaluwarsa (Laravel bawaan) |
| 422 | `VALIDATION_ERROR` | Validasi Form Request gagal; `errors.fields` berisi pesan per field |
| 429 | `TOO_MANY_REQUESTS` | Rate limit terlampaui (lihat §4) |
| 500 | `SERVER_ERROR` | Kesalahan server; detail hanya di log, bukan di response |

### 3.4 Pagination dan daftar

- Default `per_page = 15`; maksimum `per_page = 100`; nilai di luar rentang di-clamp (bukan error).
- `page` dimulai dari 1; `page` di luar rentang mengembalikan `data: []` dengan `meta` yang benar (bukan 404).
- `meta`: `{ "page", "per_page", "total", "last_page", "from", "to" }`.
- Sorting: `sort=field` (ascending) atau `sort=-field` (descending); hanya field yang di-allowlist per endpoint; field lain diabaikan.
- Filter: `filter[status]=...`, `filter[level_id]=...`, dst. sesuai kolom filter yang didefinisikan per endpoint; filter yang tidak dikenal diabaikan (bukan error).
- Pencarian: `q=...` mencari pada field yang didefinisikan per endpoint (mis. nama/NBDTS untuk anggota — hanya untuk Admin/pihak berwenang).

### 3.5 Validasi (Form Request)

- Setiap endpoint tulis memakai **Form Request** Laravel (`authorize()` + `rules()`). `authorize()` memanggil Policy/Gate; gagal → 403 sebelum validasi berjalan.
- Response validasi gagal: **422** dengan `errors.fields` berisi array pesan per field (format §3.2).
- Aturan umum: validasi di server adalah otoritas; validasi frontend hanya UX. File upload: validasi tipe/ukuran/isi di server; jangan percaya MIME dari browser; nama file disimpan sebagai storage key acak, bukan nama upload asli (`SECURITY-PRIVACY.md` §5).
- Field yang terkunci (NBDTS, tingkatan resmi, hasil UKT final, status pembayaran) ditolak bila dikirim pada endpoint edit profil sendiri → 422 dengan pesan field (`REQ-MEMBER-03`, F-05a).

---

## 4. Rate limiting & idempotency

### 4.1 Rate limiting

Menggunakan Laravel Rate Limiter (`throttle` middleware). Batas adalah **konfigurasi** (`system_settings` / `.env`), bukan hard-code di kontrak ini; angka di bawah adalah nilai awal yang diusulkan dan dapat diubah Admin — kecuali dinyatakan menunggu keputusan.

| Grup | Batas awal (usulan) | Endpoint |
|---|---|---|
| Login | 5 percobaan / menit per kombinasi NBDTS+IP; lockout akun mengikuti N-006 (ambang & durasi konfigurasi, belum diputuskan) | `POST /login`, `POST /api/v1/auth/login` |
| Reset password | 3 permintaan / jam per NBDTS | `POST /lupa-password`, `POST /api/v1/auth/forgot-password` |
| API umum terautentikasi | 120 request / menit per akun | Semua `/api/v1/*` terautentikasi |
| API publik read | 60 request / menit per IP | `/api/v1/public/*` |
| Upload bukti/file | 10 upload / menit per akun | Endpoint upload bukti & file |
| Submit ujian | Lihat §4.2 (idempotency, bukan rate limit) | `POST /api/v1/exam-attempts/{id}/submit` |

Response saat limit terlampaui: **429** + header `Retry-After` (detik). Percobaan gagal login dihitung dan diaudit tanpa mencatat password (F-01).

### 4.2 Idempotency key

Header `Idempotency-Key: <uuid v4>` **wajib** pada dua operasi kritis; tanpa header → 400 `BAD_REQUEST` (`errors.code: IDEMPOTENCY_KEY_REQUIRED`).

| Operasi | Endpoint | Perilaku |
|---|---|---|
| Submit ujian teori | `POST /api/v1/exam-attempts/{attempt}/submit` | Submit pertama memproses dan menyimpan hasil; submit ulang dengan key yang sama mengembalikan response yang sama (status + payload attempt) tanpa membuat nilai ganda. Key berbeda setelah attempt berstatus `submitted` → 409 `CONFLICT`. Waktu habis memicu submit otomatis server-side dengan key yang dihasilkan sistem (bukan dari klien). |
| Submit pembayaran (unggah bukti) | `POST /api/v1/ukt-registrations/{id}/payments` | Retry upload dengan key yang sama tidak membuat record `payments` kedua; mengembalikan payment yang sudah dibuat (201 dengan payload yang sama). Key berbeda → payment baru (diizinkan bila payment sebelumnya ditolak; lihat §9.3). |

Aturan umum: key disimpan bersama hasil operasi (tabel `idempotency_keys` atau kolom pada tabel target — diputuskan di ERD/DATABASE-DICTIONARY); key kedaluwarsa mengikuti retensi yang ditetapkan Admin (konfigurasi). Autosave jawaban ujian (`PATCH /exam-attempts/{id}/answers`) **tidak** memakai idempotency key — autosave bersifat upsert per soal dan aman diulang (F-12).

---

## 5. Web routes (Blade, session auth)

Web routes adalah jalur utama UI. Daftar di bawah memetakan SITEMAP (69 halaman) ke route; **bukan** keputusan final URL — finalisasi mengikuti kontrak ini. Semua web route terlindungi memeriksa permission di backend; route publik hanya menampilkan konten `terbit`.

### 5.1 Publik (tanpa login)

| Method & Path | Halaman | Keterangan |
|---|---|---|
| `GET /` | P-01 Beranda | Statistik agregat saja, tanpa data pribadi |
| `GET /profil` | P-02 Profil Organisasi | Isi dari data resmi yang disetujui |
| `GET /sejarah` | P-03 Sejarah | Placeholder netral sampai ada data resmi; jangan mengarang |
| `GET /kegiatan` | P-04 Kegiatan publik | Hanya kegiatan `terbit` |
| `GET /kegiatan/{id}` | P-04 Detail kegiatan | Hanya kegiatan `terbit` |
| `GET /galeri` | P-05 Galeri | Hanya album/item yang disetujui publik |
| `GET /cabang` | P-06 Direktori Cabang | Hanya cabang dengan `public_visibility` disetujui |
| `GET /cabang/{id}` | P-06 Detail cabang publik | Kontak hanya bila disetujui sebagai informasi publik |
| `GET /kontak` | P-07 Kontak | Placeholder netral sampai ada data resmi |
| `GET /login` | P-08 Login | Form NBDTS + password |
| `POST /login` | P-08 Login | Rate limit §4.1; error generik |
| `GET /lupa-password` | P-09 Lupa Password | Form minta tautan reset |
| `POST /lupa-password` | P-09 Lupa Password | Token satu kali pakai; kanal mengikuti U-013 |
| `GET /reset-password/{token}` | S-02 Reset Password | Form password baru |
| `POST /reset-password` | S-02 Reset Password | Validasi token; invalidasi sesi lama |
| `GET /verifikasi-sertifikat` | P-10 Verifikasi Sertifikat | **Rekomendasi** (U-017) — bukan rilis awal; token acak, metadata minimum |

### 5.2 Portal anggota & Admin (login, session + CSRF)

Semua halaman di bawah memakai shell dashboard (hamburger/sidebar, D-015) dan memanggil API internal §6–§8 untuk interaksi dinamis. Route web memakai pola resource Blade standar Laravel (`GET` tampil, `POST/PUT/PATCH/DELETE` aksi form dengan CSRF). Daftar lengkap halaman: M-01 s.d. M-13, K-01 s.d. K-10, PD-01 s.d. PD-03, A-01 s.d. A-27, S-01, S-05 (rekomendasi), S-06 (menunggu U-020) — lihat `SITEMAP.md` §3–§7. Yang tercantum di sini adalah route yang memiliki perilaku khusus:

| Method & Path | Halaman | Keterangan |
|---|---|---|
| `GET /dashboard` | M-01 / A-01 | Redirect ke dashboard sesuai klasifikasi; Admin → `/admin` |
| `POST /logout` | — | Invalidasi sesi; redirect `/login` |
| `GET /pengaturan/password` | S-01 Ganti Password | Form ganti password sendiri |
| `POST /pengaturan/password` | S-01 Ganti Password | Wajib ganti password sementara saat login pertama (F-02) |
| `GET /admin` | A-01 Dashboard Admin | `admin.access` |
| `GET /admin/anggota/baru` | A-03 Tambah Anggota | `member.create`; NBDTS dialokasikan otomatis (F-04) |
| `GET /ukt/{id}/ujian` | M-10 Ujian Teori | Hanya peserta terkonfirmasi + waktu dibuka; memanggil API exam §8.5 |
| `GET /ukt/{id}/penilaian` | PD-03 Penilaian UKT | Hanya bila memegang permission peran UKT yang relevan |

---

## 6. Kontrak API per modul — ringkasan jumlah

Total endpoint API JSON internal: **175** (tidak termasuk web routes Blade §5). Rincian per modul ada pada §7–§8; rekap:

| Modul | § | Jumlah endpoint |
|---|---|---|
| Auth | 7.1 | 7 |
| Publik (read, untuk halaman publik) | 7.2 | 7 |
| Members & Profil | 7.3 | 12 |
| Levels & Permissions | 7.4 | 10 |
| Branches & Training | 7.5 | 20 |
| Materials, Activities & Gallery | 7.6 | 35 |
| Achievements, Certificates & Journals | 7.7 | 21 |
| UKT (events, registrations, payments, exam, results) | 8.1–8.6 | 40 |
| Reports & Exports | 8.7 | 8 |
| Notifications | 8.8 | 7 |
| Admin / Ops (settings, audit, backup) | 8.9 | 8 |
| **Total** | | **175** |

Konvensi tabel endpoint: kolom **Auth/Permission** memakai permission §2.3; `auth` = wajib login (session); `own` = hanya record milik sendiri (atau yang menjadi tanggung jawabnya); `scope: cabang` = record scope mengikuti U-004 (default sementara: cabang tanggung jawab). Kolom **Trace** menunjuk ke REQ-xxx dan/atau F-xx.

---

## 7. Kontrak endpoint — Auth, Publik, Anggota, Cabang, Konten, Prestasi

### 7.1 Auth — 7 endpoint

Trace: REQ-AUTH-01 s.d. 08; F-01, F-02, F-03.

| # | Method & Path | Auth / Permission | Request body | Response (sukses) | Error utama |
|---|---|---|---|---|---|
| A1 | `POST /api/v1/auth/login` | Publik (rate limit §4.1) | `{ nbdts: "1.145", password: "..." }` | 200 `{ data: { account: {...}, must_change_password: bool } }` + session cookie; bila password sementara → `must_change_password: true` | 401 generik (kredensial salah / akun tidak aktif — pesan sama); 429 |
| A2 | `POST /api/v1/auth/logout` | `auth` | — | 200 `{ data: { message } }`; sesi diinvalidasi | 401 |
| A3 | `GET /api/v1/auth/me` | `auth` | — | 200 `{ data: { account, member, level, effective_permissions: [...] } }` | 401 |
| A4 | `POST /api/v1/auth/change-password` | `auth` | `{ current_password, password, password_confirmation }` | 200; `password_changed_at` diperbarui; sesi lain diinvalidasi | 422 (password tidak memenuhi kebijakan — kebijakan menunggu N-008; current salah) |
| A5 | `POST /api/v1/auth/force-password-change` | `auth` + akun berstatus menunggu aktivasi / password sementara | `{ password, password_confirmation }` | 200; status akun → aktif (F-02 langkah 4–5) | 403 (bukan akun yang wajib ganti password); 422 |
| A6 | `POST /api/v1/auth/forgot-password` | Publik (rate limit §4.1) | `{ nbdts }` atau `{ recovery_contact }` | 200 generik (selalu sama, terlepas apakah NBDTS terdaftar — tidak membocorkan keberadaan akun) | 429 |
| A7 | `POST /api/v1/auth/reset-password` | Publik, token valid | `{ token, password, password_confirmation }` | 200; token diinvalidasi; semua sesi lama diinvalidasi | 410 (token dipakai/kedaluwarsa); 422 |

Catatan: A6 tidak pernah mengungkapkan apakah NBDTS terdaftar atau kontak terverifikasi. Kanal pengiriman tautan reset mengikuti U-013 (eksternal belum diputuskan; rilis awal in-app/Admin).

### 7.2 Publik (read, untuk halaman publik Blade) — 7 endpoint

Trace: REQ-DASH-05; feature-spec §2; SITEMAP P-01 s.d. P-07. Semua endpoint ini hanya mengembalikan konten `terbit` / data agregat; tanpa data pribadi.

| # | Method & Path | Auth / Permission | Request | Response (sukses) | Error utama |
|---|---|---|---|---|---|
| P1 | `GET /api/v1/public/activities` | Publik (rate limit IP) | `?page&per_page&q&filter[status]` | 200 daftar kegiatan terbit (judul, deskripsi, tanggal, tempat, penyelenggara) | — |
| P2 | `GET /api/v1/public/activities/{id}` | Publik | — | 200 detail kegiatan terbit | 404 (draft/arsip/tidak ada) |
| P3 | `GET /api/v1/public/gallery/albums` | Publik | `?page&per_page` | 200 daftar album yang disetujui publik | — |
| P4 | `GET /api/v1/public/gallery/albums/{id}/items` | Publik | `?page&per_page` | 200 item media album (dengan alt text) | 404 |
| P5 | `GET /api/v1/public/branches` | Publik | `?q&filter[wilayah]` | 200 daftar cabang `public_visibility` disetujui (nama, alamat, jadwal, kontak publik) | — |
| P6 | `GET /api/v1/public/announcements` | Publik | `?page&per_page` | 200 pengumuman terbit | — |
| P7 | `GET /api/v1/public/statistics` | Publik | — | 200 agregat: jumlah cabang, jumlah anggota per klasifikasi (angka saja), kegiatan mendatang — tanpa data pribadi | — |

### 7.3 Members & Profil — 12 endpoint

Trace: REQ-MEMBER-01 s.d. 06; REQ-AUTH-02, 03, 05, 08; F-04, F-05.

| # | Method & Path | Auth / Permission | Request body | Response (sukses) | Error utama |
|---|---|---|---|---|---|
| M1 | `GET /api/v1/members` | `auth` + `member.view` | `?q&page&per_page&filter[level_id,branch_id,status]&sort` | 200 daftar anggota (kolom sensitif dibatasi sesuai permission; pencarian NBDTS hanya untuk berwenang) | 403 |
| M2 | `POST /api/v1/members` | `auth` + `member.create` | Identitas: nama, tempat/tanggal lahir, sekolah, alamat, telepon, email opsional, `level_id` awal, cabang, pelatih, tanggal bergabung, kontak darurat | 201 `{ data: { account: { nbdts }, member } }`; NBDTS dialokasikan atomik dalam transaksi (F-04); status awal menunggu aktivasi | 422; 409 (duplikasi terdeteksi — peringatan duplikasi, bukan blokir mutlak; Admin mengonfirmasi) |
| M3 | `GET /api/v1/members/{id}` | `auth` + `member.view` (atau `own`) | — | 200 profil lengkap + cabang, prestasi, sertifikat, UKT, pembayaran, riwayat tingkatan (sesuai permission) | 403 (IDOR); 404 |
| M4 | `PATCH /api/v1/members/{id}` | `auth` + `member.edit` | Field yang diizinkan Admin; NBDTS tidak pernah berubah | 200 member terbaru; perubahan diaudit | 422 (field terkunci dikirim); 403 |
| M5 | `POST /api/v1/members/{id}/suspend` | `auth` + `member.suspend` | `{ reason }` | 200; status → ditangguhkan; sesi aktif anggota diinvalidasi | 403; 400 (status tidak memungkinkan) |
| M6 | `POST /api/v1/members/{id}/activate` | `auth` + `member.suspend` | `{ reason }` | 200; status ditangguhkan/terkunci/nonaktif → aktif | 403; 400 |
| M7 | `POST /api/v1/members/{id}/archive` | `auth` + `member.archive` | `{ reason }` | 200; status → nonaktif/diarsipkan; NBDTS **tidak** dipakai ulang | 403; 400 |
| M8 | `POST /api/v1/members/{id}/reset-password` | `auth` + `member.reset_password` | `{ reason }` | 200; password sementara/token reset diterbitkan; password lama tidak pernah dikembalikan (D-016) | 403 |
| M9 | `POST /api/v1/members/duplicate-check` | `auth` + `member.create` | `{ full_name, birth_date, phone }` | 200 `{ data: { candidates: [...] } }` — peringatan, bukan keputusan | 422 |
| M10 | `GET /api/v1/members/{id}/rank-history` | `auth` + `member.view` (atau `own`) | `?page&per_page` | 200 riwayat tingkatan (level lama/baru, event UKT, referensi approval, tanggal efektif, pejabat pengesah, alasan) | 403; 404 |
| M11 | `GET /api/v1/profile` | `auth` + `profile.edit.own` | — | 200 profil sendiri (M-12) | 401 |
| M12 | `PATCH /api/v1/profile` | `auth` + `profile.edit.own` | Field yang diizinkan (alamat, telepon, email, foto, sekolah) | 200 profil terbaru | 422 (NBDTS/tingkatan/hasil UKT/status pembayaran dikirim → ditolak) |

Catatan: M2 memakai transaksi tunggal (akun + anggota + alokasi NBDTS); kegagalan apa pun → rollback penuh, tidak ada record setengah jadi (workflows §1). Detail data wajib profil final menunggu U-019; data wali/di bawah umur menunggu U-016.

### 7.4 Levels & Permissions — 10 endpoint

Trace: REQ-OPS-02; feature-spec §4, §9; PERMISSION-MATRIX §5.

| # | Method & Path | Auth / Permission | Request body | Response (sukses) | Error utama |
|---|---|---|---|---|---|
| L1 | `GET /api/v1/levels` | `auth` | `?filter[group_name,is_active]` | 200 daftar 15 klasifikasi (D-005) + metadata Melati (placeholder Pendekar, U-002) | 401 |
| L2 | `POST /api/v1/levels` | `auth` + `permission.manage` | `{ code, name, group_name, ordinal, melati_count, melati_meta }` | 201 level baru | 422; 409 (code duplikat) |
| L3 | `GET /api/v1/levels/{id}` | `auth` | — | 200 detail level | 404 |
| L4 | `PATCH /api/v1/levels/{id}` | `auth` + `permission.manage` | Field metadata level (nama/Melati) | 200 level terbaru; perubahan diaudit | 422; 403 |
| L5 | `GET /api/v1/levels/{id}/permissions` | `auth` + `permission.manage` | — | 200 permission dasar level tersebut | 403 |
| L6 | `PUT /api/v1/levels/{id}/permissions` | `auth` + `permission.manage` | `{ permissions: [{ permission_id, allow: bool }] }` + alasan | 200 permission dasar tersimpan; perubahan diaudit; preview effective permission dihitung sebelum simpan | 422; 403 |
| L7 | `GET /api/v1/permissions` | `auth` + `permission.manage` | — | 200 daftar kunci permission §2.3 + deskripsi | 403 |
| L8 | `GET /api/v1/members/{id}/permissions/effective` | `auth` + `permission.manage` | — | 200 effective permission akun (klasifikasi + pengecualian) — dipakai preview (A-06) | 403 |
| L9 | `POST /api/v1/members/{id}/permissions/overrides` | `auth` + `permission.manage` | `{ permission_id, grant: bool, reason, expires_at? }` | 201 pengecualian per akun; diaudit dengan alasan & pemberi izin | 422 (alasan wajib); 403 |
| L10 | `DELETE /api/v1/members/{id}/permissions/overrides/{overrideId}` | `auth` + `permission.manage` | — | 204; pencabutan diaudit | 403; 404 |

Pengaman: sistem menolak operasi yang akan mengunci seluruh akun Admin tanpa jalur pemulihan (mis. mencabut `permission.manage`/`admin.access` dari satu-satunya Admin) → 400 `BAD_REQUEST` (PERMISSION-MATRIX §3.10, catatan 17).

### 7.5 Branches & Training — 20 endpoint

Trace: REQ-BRANCH-01 s.d. 08; F-06, F-17; feature-spec §7, §10. Record scope mengikuti U-004 (default sementara: cabang tanggung jawab).

| # | Method & Path | Auth / Permission | Request body | Response (sukses) | Error utama |
|---|---|---|---|---|---|
| B1 | `GET /api/v1/branches` | `auth` + `branch.view` | `?q&filter[status]&page&per_page` | 200 daftar cabang (cakupan record diterapkan) | 403 |
| B2 | `POST /api/v1/branches` | `auth` + `branch.create` | `{ branch_code, name, address, location, contact, schedule, public_visibility }` | 201 cabang baru, status aktif | 422; 409 (branch_code duplikat) |
| B3 | `GET /api/v1/branches/{id}` | `auth` + `branch.view` + scope | — | 200 profil cabang | 403 (di luar cakupan); 404 |
| B4 | `PATCH /api/v1/branches/{id}` | `auth` + `branch.edit` + scope | Field profil cabang | 200 cabang terbaru; perubahan diaudit | 403; 422 |
| B5 | `POST /api/v1/branches/{id}/archive` | `auth` + `branch.archive` | `{ reason }` | 200; status → arsip; histori anggota **tidak** terhapus | 403; 400 |
| B6 | `GET /api/v1/branches/{id}/members` | `auth` + `branch.roster.manage` + scope | `?q&filter[level_id,status]&page&per_page` | 200 roster cabang + histori afiliasi | 403 |
| B7 | `POST /api/v1/branches/{id}/members` | `auth` + `branch.roster.manage` + scope | `{ member_id, start_date }` | 201 afiliasi aktif; menautkan anggota yang sudah terdaftar (tanpa profil duplikat) | 422; 409 (afiliasi aktif ganda — mengikuti U-012, default sementara: satu afiliasi aktif) |
| B8 | `POST /api/v1/branches/{id}/members/{memberId}/move` | `auth` + `branch.roster.manage` + scope | `{ target_branch_id, effective_date }` | 200; afiliasi lama ditutup + afiliasi baru dibuka dalam satu transaksi (F-06) | 403; 409 (cabang tujuan nonaktif/arsip) |
| B9 | `DELETE /api/v1/branches/{id}/members/{memberId}` | `auth` + `branch.roster.manage` + scope | `{ reason, end_date }` | 200; afiliasi → berakhir (`end_date` terisi); histori dipertahankan, bukan hard delete | 403; 400 |
| B10 | `GET /api/v1/branches/{id}/sessions` | `auth` + `branch.view` + scope | `?filter[date_from,date_to,status]` | 200 daftar sesi latihan | 403 |
| B11 | `POST /api/v1/branches/{id}/sessions` | `auth` + `branch.create` + scope | `{ title, start_at, end_at, venue }` | 201 sesi latihan | 422; 403 |
| B12 | `PATCH /api/v1/branches/{id}/sessions/{sessionId}` | `auth` + `branch.edit` + scope | Field sesi | 200 sesi terbaru | 403; 422 |
| B13 | `POST /api/v1/branches/{id}/sessions/{sessionId}/cancel` | `auth` + `branch.edit` + scope | `{ reason }` | 200; sesi dibatalkan; peserta diberi notifikasi | 403; 400 |
| B14 | `GET /api/v1/branches/{id}/sessions/{sessionId}/attendance` | `auth` + `branch.attendance.record` + scope | — | 200 rekap absensi sesi | 403 |
| B15 | `POST /api/v1/branches/{id}/sessions/{sessionId}/attendance` | `auth` + `branch.attendance.record` + scope | `{ records: [{ member_id, attendance_status, note }] }` | 201 absensi tercatat (satu record per anggota/sesi) | 422; 409 (absensi ganda untuk anggota/sesi yang sama) |
| B16 | `PATCH /api/v1/branches/{id}/sessions/{sessionId}/attendance/{attendanceId}` | `auth` + `branch.attendance.record` + scope | `{ attendance_status, note, reason }` | 200; koreksi sebagai revisi tercatat (record lama tidak dihapus diam-diam) | 403; 422 |
| B17 | `GET /api/v1/branches/{id}/evaluations` | `auth` + `branch.evaluation.create` + scope | `?filter[member_id,visibility]&page&per_page` | 200 daftar evaluasi (evaluasi sensitif hanya untuk pihak berwenang) | 403 |
| B18 | `POST /api/v1/branches/{id}/evaluations` | `auth` + `branch.evaluation.create` + scope | `{ member_id, date, rubric/observation, follow_up, visibility }` | 201 evaluasi | 422; 403 |
| B19 | `GET /api/v1/branches/{id}/evaluations/{evaluationId}` | `auth` + `branch.evaluation.view.sensitive` (bila sensitif) + scope | — | 200 detail evaluasi | 403 (evaluasi sensitif, bukan pihak berwenang) |
| B20 | `PATCH /api/v1/branches/{id}/evaluations/{evaluationId}` | `auth` + `branch.evaluation.create` + scope | `{ rubric/observation, follow_up, visibility, reason }` | 200 evaluasi terbaru; perubahan diaudit | 403; 422 |

### 7.6 Materials, Activities & Gallery — 35 endpoint

Trace: REQ-CONTENT-01 s.d. 06; F-09; feature-spec §11.

**Materi (12 endpoint):**

| # | Method & Path | Auth / Permission | Request body | Response (sukses) | Error utama |
|---|---|---|---|---|---|
| C1 | `GET /api/v1/material-categories` | `auth` | — | 200 daftar kategori materi | 401 |
| C2 | `POST /api/v1/material-categories` | `auth` + `content.create` | `{ name }` | 201 kategori | 422 |
| C3 | `PATCH /api/v1/material-categories/{id}` | `auth` + `content.create` | `{ name }` | 200 kategori terbaru | 403; 422 |
| C4 | `DELETE /api/v1/material-categories/{id}` | `auth` + `content.create` | — | 204 (ditolak bila masih dipakai materi → 409) | 403; 409 |
| C5 | `GET /api/v1/materials` | `auth` + `material.view` | `?q&filter[category_id,audience_level_id,status]&page&per_page` | 200 daftar materi sesuai tingkatan/audience peminta | 403 |
| C6 | `POST /api/v1/materials` | `auth` + `content.create` | `{ title, category_id, body, audience_level_ids, publish_at?, expires_at? }` | 201 materi, status draft | 422 |
| C7 | `GET /api/v1/materials/{id}` | `auth` + `material.view` (audience) | — | 200 detail materi + lampiran | 403 (di luar audience); 404 |
| C8 | `PATCH /api/v1/materials/{id}` | `auth` + `content.create` | Field materi | 200 materi terbaru | 403; 422 |
| C9 | `DELETE /api/v1/materials/{id}` | `auth` + `content.create` | — | 200; materi → arsip (soft delete/arsip, bukan hard delete) | 403 |
| C10 | `POST /api/v1/materials/{id}/publish` | `auth` + `content.publish` | `{ publish_at?, expires_at? }` | 200; status draft/terjadwal → terbit | 403; 400 |
| C11 | `POST /api/v1/materials/{id}/attachments` | `auth` + `content.create` | File (PDF/video/gambar, validasi tipe/ukuran/isi) | 201 lampiran (storage key acak) | 422 (file tidak valid) |
| C12 | `DELETE /api/v1/materials/{id}/attachments/{attachmentId}` | `auth` + `content.create` | — | 204; penggantian file tercatat (histori) | 403; 404 |

**Kegiatan (9 endpoint):**

| # | Method & Path | Auth / Permission | Request body | Response (sukses) | Error utama |
|---|---|---|---|---|---|
| C13 | `GET /api/v1/activities` | `auth` | `?q&filter[status,date_from,date_to]&page&per_page` | 200 daftar kegiatan (anggota melihat yang relevan; Admin melihat semua) | 401 |
| C14 | `POST /api/v1/activities` | `auth` + `activity.manage` | `{ title, description, organizer, start_at, end_at, location, target, requirements, contact, registration_enabled, registration_open/close, quota? }` | 201 kegiatan, status draft | 422 |
| C15 | `GET /api/v1/activities/{id}` | `auth` | — | 200 detail kegiatan | 404 (draft hanya untuk Admin) |
| C16 | `PATCH /api/v1/activities/{id}` | `auth` + `activity.manage` | Field kegiatan | 200 kegiatan terbaru; perubahan/pembatalan memicu notifikasi peserta | 403; 422 |
| C17 | `DELETE /api/v1/activities/{id}` | `auth` + `activity.manage` | — | 200; kegiatan → arsip | 403 |
| C18 | `POST /api/v1/activities/{id}/publish` | `auth` + `content.publish` | `{ publish_at? }` | 200; status → terbit/terjadwal | 403; 400 |
| C19 | `GET /api/v1/activities/{id}/registrations` | `auth` + `activity.manage` | `?page&per_page` | 200 daftar pendaftar kegiatan | 403 |
| C20 | `POST /api/v1/activities/{id}/registrations` | `auth` | — (pendaftaran diri sendiri) | 201 pendaftaran; hanya bila `registration_enabled` per kegiatan (U-018) dan dalam periode; kuota tidak terlampaui | 400 (pendaftaran tidak diaktifkan); 409 (kuota penuh / sudah terdaftar) |
| C21 | `DELETE /api/v1/activities/{id}/registrations/{registrationId}` | `auth` (own) / `activity.manage` | `{ reason }` | 200; pendaftaran dibatalkan (bila diizinkan) | 403; 400 |

**Pengumuman (6 endpoint):**

| # | Method & Path | Auth / Permission | Request body | Response (sukses) | Error utama |
|---|---|---|---|---|---|
| C22 | `GET /api/v1/announcements` | `auth` | `?page&per_page&filter[status]` | 200 daftar pengumuman (anggota: yang terbit) | 401 |
| C23 | `POST /api/v1/announcements` | `auth` + `announcement.manage` | `{ title, body, publish_at?, expires_at? }` | 201 pengumuman, status draft | 422 |
| C24 | `GET /api/v1/announcements/{id}` | `auth` | — | 200 detail pengumuman | 404 |
| C25 | `PATCH /api/v1/announcements/{id}` | `auth` + `announcement.manage` | Field pengumuman | 200 pengumuman terbaru | 403; 422 |
| C26 | `DELETE /api/v1/announcements/{id}` | `auth` + `announcement.manage` | — | 200; pengumuman → arsip | 403 |
| C27 | `POST /api/v1/announcements/{id}/publish` | `auth` + `content.publish` | — | 200; status → terbit | 403; 400 |

**Galeri (8 endpoint):**

| # | Method & Path | Auth / Permission | Request body | Response (sukses) | Error utama |
|---|---|---|---|---|---|
| C28 | `GET /api/v1/gallery/albums` | `auth` | `?page&per_page&filter[activity_id,status]` | 200 daftar album | 401 |
| C29 | `POST /api/v1/gallery/albums` | `auth` + `gallery.manage` | `{ title, description, activity_id?, status }` | 201 album | 422 |
| C30 | `GET /api/v1/gallery/albums/{id}` | `auth` | — | 200 detail album | 404 |
| C31 | `PATCH /api/v1/gallery/albums/{id}` | `auth` + `gallery.manage` | Field album | 200 album terbaru | 403; 422 |
| C32 | `DELETE /api/v1/gallery/albums/{id}` | `auth` + `gallery.manage` | — | 200; album → arsip | 403 |
| C33 | `GET /api/v1/gallery/albums/{id}/items` | `auth` | `?page&per_page` | 200 item media album | 404 |
| C34 | `POST /api/v1/gallery/albums/{id}/items` | `auth` + `gallery.manage` | File media + `{ alt_text, caption }` (alt text wajib) | 201 item galeri | 422 |
| C35 | `DELETE /api/v1/gallery/albums/{id}/items/{itemId}` | `auth` + `gallery.manage` | — | 204 | 403; 404 |

Catatan: konten draft/terjadwal/kedaluwarsa/arsip tidak tampil ke publik maupun anggota yang tidak berwenang (F-09; workflows §9). File materi/galeri publik diakses lewat URL publik yang aman; file privat lewat endpoint terotorisasi (§8.10).

### 7.7 Achievements, Certificates & Journals — 21 endpoint

Trace: REQ-ACH-01 s.d. 06; REQ-JOURNAL-01, 02; F-07, F-08, F-18; feature-spec §6, §12.

**Prestasi (8 endpoint):**

| # | Method & Path | Auth / Permission | Request body | Response (sukses) | Error utama |
|---|---|---|---|---|---|
| H1 | `GET /api/v1/achievements` | `auth` | `?q&filter[member_id,participation_type,event_level,result]&page&per_page` | 200 daftar prestasi (anggota: milik sendiri; Admin: semua + antrean review) | 401 |
| H2 | `POST /api/v1/achievements` | `auth` + `achievement.submit.own` | `{ event_name, organizer, event_date, event_level, participation_type: Prestasi\|Pemasalan, sport, category, class_name, age_group, result, description }` | 201 prestasi, status awal draft (default rancangan, N-010) | 422 |
| H3 | `GET /api/v1/achievements/{id}` | `auth` + own / `achievement.review` | — | 200 detail prestasi + riwayat review | 403 |
| H4 | `PATCH /api/v1/achievements/{id}` | `auth` + `achievement.submit.own` (own, selama belum disetujui) | Field prestasi | 200 prestasi terbaru | 403 (sudah disetujui / bukan milik sendiri); 422 |
| H5 | `POST /api/v1/achievements/{id}/submit` | `auth` + `achievement.submit.own` (own) | — | 200; status draft → menunggu verifikasi | 403; 400 |
| H6 | `POST /api/v1/achievements/{id}/review` | `auth` + `achievement.review` | `{ decision: approved\|needs_revision\|rejected, note }` (alasan wajib untuk needs_revision/rejected) | 200; status + reviewer + waktu + alasan tersimpan; notifikasi ke anggota | 403 (pengirim menyetujui sendiri → 403); 422 |
| H7 | `POST /api/v1/achievements/{id}/files` | `auth` + `achievement.submit.own` (own) | File bukti (storage privat) | 201 file bukti | 422 |
| H8 | `DELETE /api/v1/achievements/{id}/files/{fileId}` | `auth` + `achievement.submit.own` (own, selama belum disetujui) | — | 204 | 403; 404 |

**Sertifikat (7 endpoint):**

| # | Method & Path | Auth / Permission | Request body | Response (sukses) | Error utama |
|---|---|---|---|---|---|
| H9 | `GET /api/v1/certificates` | `auth` | `?filter[member_id,certificate_type,verification_status]&page&per_page` | 200 daftar sertifikat (anggota: milik sendiri) | 401 |
| H10 | `POST /api/v1/certificates` | `auth` + `certificate.submit.own` | `{ certificate_type, title, issuer, issue_date, certificate_number?, file }` | 201 sertifikat, status menunggu verifikasi; file di storage privat | 422 |
| H11 | `GET /api/v1/certificates/{id}` | `auth` + own / `certificate.verify` | — | 200 detail sertifikat | 403 |
| H12 | `PATCH /api/v1/certificates/{id}` | `auth` + `certificate.submit.own` (own, selama belum terverifikasi) | Field sertifikat | 200 sertifikat terbaru | 403; 422 |
| H13 | `POST /api/v1/certificates/{id}/verify` | `auth` + `certificate.verify` | `{ decision: verified\|needs_revision\|rejected, note }` | 200; status + verifier + waktu tersimpan | 403; 422 |
| H14 | `POST /api/v1/certificates/{id}/issue` | `auth` + `certificate.issue` | `{ member_id, certificate_type, title, issuer, issue_date, certificate_number? }` | 201 sertifikat terbit atas nama anggota (UKT/kegiatan); status terverifikasi | 403; 422 |
| H15 | `POST /api/v1/certificates/{id}/revoke` | `auth` + `certificate.revoke` | `{ reason }` | 200; status → dicabut; tercermin pada verifikasi publik bila QR dipakai (U-017) | 403; 400 |

**Jurnal (6 endpoint):**

| # | Method & Path | Auth / Permission | Request body | Response (sukses) | Error utama |
|---|---|---|---|---|---|
| H16 | `GET /api/v1/journals` | `auth` | `?q&filter[category,review_status,author_id]&page&per_page` | 200 daftar jurnal (yang disetujui sesuai audience; draft hanya penulis/reviewer) | 401 |
| H17 | `POST /api/v1/journals` | `auth` + `journal.submit` | `{ title, category, abstract, body?, references?, publication_date? }` + dokumen | 201 jurnal, status draft | 422; 403 (Siswa tidak memiliki `journal.submit`) |
| H18 | `GET /api/v1/journals/{id}` | `auth` (audience / penulis / reviewer) | — | 200 detail jurnal; dokumen privat terlindungi | 403 |
| H19 | `PATCH /api/v1/journals/{id}` | `auth` + `journal.submit` (penulis, selama draft/perlu revisi) | Field jurnal | 200 jurnal terbaru | 403; 422 |
| H20 | `POST /api/v1/journals/{id}/submit` | `auth` + `journal.submit` (penulis) | — | 200; status draft → diajukan | 403; 400 |
| H21 | `POST /api/v1/journals/{id}/review` | `auth` + `journal.review` | `{ decision: approved\|needs_revision\|archived, note }` | 200; status tinjauan + reviewer tersimpan; karya yang disetujui dipublikasikan sesuai audience | 403; 422 |

---

## 8. Kontrak endpoint — UKT, Laporan, Notifikasi, Admin/Ops

### 8.1 UKT Events — 7 endpoint

Trace: REQ-UKT-01, 10; F-10; feature-spec §13.

| # | Method & Path | Auth / Permission | Request body | Response (sukses) | Error utama |
|---|---|---|---|---|---|
| U1 | `GET /api/v1/ukt-events` | `auth` | `?filter[event_type,status]&page&per_page` | 200 daftar event (anggota: hanya yang terbit + memenuhi syarat tampil sebagai kesempatan mendaftar; Admin: semua) | 401 |
| U2 | `POST /api/v1/ukt-events` | `auth` + `ukt.create` | `{ event_code, event_type: Pimda\|Cabang, title, branch_id?, description, location, start_at, end_at, registration_open, registration_close, fee?, quota?, eligibility_config, requirements, scoring_config? }` | 201 event, status draft. Semua angka kebijakan (biaya, kuota, bobot, ambang) adalah **konfigurasi per event** — tidak ada nilai hard-code (U-006, U-009, U-010) | 422; 409 (event_code duplikat) |
| U3 | `GET /api/v1/ukt-events/{id}` | `auth` | — | 200 detail event (anggota: hanya event terbit; Admin: semua) | 404 |
| U4 | `PATCH /api/v1/ukt-events/{id}` | `auth` + `ukt.create` | Field event | 200 event terbaru; perubahan setelah event dimulai **berversi/diaudit dengan alasan** (wajib `reason`) | 403; 422; 400 (perubahan tanpa alasan setelah dimulai) |
| U5 | `POST /api/v1/ukt-events/{id}/publish` | `auth` + `ukt.publish` | — | 200; status draft → dipublikasikan (pendaftaran dibuka) | 403; 400 |
| U6 | `POST /api/v1/ukt-events/{id}/close-registration` | `auth` + `ukt.publish` | — | 200; status → pendaftaran ditutup | 403; 400 |
| U7 | `POST /api/v1/ukt-events/{id}/archive` | `auth` + `ukt.create` | `{ reason }` | 200; status → arsip (setelah hasil diterbitkan) | 403; 400 |

Catatan: delegasi pembuatan/publikasi UKT Cabang ke Kader/Pendekar menunggu U-005 — rilis awal hanya Admin (`ukt.create`/`ukt.publish` tidak diberikan ke Kader/Pendekar).

### 8.2 UKT Registrations — 4 endpoint

Trace: REQ-UKT-02; F-11; workflows §5.

| # | Method & Path | Auth / Permission | Request body | Response (sukses) | Error utama |
|---|---|---|---|---|---|
| U8 | `GET /api/v1/ukt-events/{eventId}/registrations` | `auth` + `ukt.create` / `payment.verify` | `?filter[registration_status]&page&per_page` | 200 daftar peserta + status pendaftaran/pembayaran | 403 |
| U9 | `POST /api/v1/ukt-events/{eventId}/registrations` | `auth` + `ukt.register` | — (pendaftaran diri sendiri; anggota lain tidak dapat didaftarkan oleh anggota) | 201 registration + **snapshot biaya & eligibility** saat mendaftar; status: menunggu pembayaran | 403 (tidak memenuhi syarat — N-005 untuk UKT Cabang); 409 (pendaftaran ganda aktif; kuota penuh; di luar periode → 400) |
| U10 | `GET /api/v1/ukt-events/{eventId}/registrations/{id}` | `auth` + own / `ukt.create` | — | 200 detail pendaftaran + status pembayaran + jadwal ujian | 403; 404 |
| U11 | `POST /api/v1/ukt-events/{eventId}/registrations/{id}/cancel` | `auth` + own / `ukt.create` | `{ reason }` | 200; status → batal (dengan alasan); pembayaran yang sudah terverifikasi mengikuti kebijakan refund (U-009 — belum diputuskan, tidak ada refund otomatis) | 403; 400 (sudah mengikuti ujian / sudah selesai) |

### 8.3 Payments — 4 endpoint

Trace: REQ-PAY-01, 02; F-11; feature-spec §13. **Unggah bukti bukan verifikasi.**

| # | Method & Path | Auth / Permission | Request body | Response (sukses) | Error utama |
|---|---|---|---|---|---|
| U12 | `GET /api/v1/ukt-events/{eventId}/registrations/{regId}/payments` | `auth` + own / `payment.verify` | — | 200 daftar pembayaran pendaftaran tersebut | 403 |
| U13 | `POST /api/v1/ukt-events/{eventId}/registrations/{regId}/payments` | `auth` + own | File bukti + `{ amount, method, payer_name, transfer_date, transfer_reference }`; header `Idempotency-Key` **wajib** (§4.2) | 201 payment, status menunggu verifikasi; nominal disimpan decimal (bukan float) | 422; 400 (tanpa Idempotency-Key); 409 (retry key berbeda setelah payment aktif dibuat — lihat §4.2) |
| U14 | `POST /api/v1/payments/{id}/verify` | `auth` + `payment.verify` | `{ verified_transaction_reference }` | 200; status → terverifikasi; reviewer + waktu tersimpan; pendaftaran terkait → terkonfirmasi; notifikasi ke anggota | 403; 400 (sudah diputuskan) |
| U15 | `POST /api/v1/payments/{id}/reject` | `auth` + `payment.verify` | `{ rejection_reason }` (wajib) | 200; status → ditolak + alasan; anggota dapat mengunggah bukti baru (kembali ke menunggu verifikasi) selama periode memungkinkan | 403; 422 (alasan kosong); 400 |

### 8.4 Question Banks & Questions — 9 endpoint

Trace: REQ-UKT-03, 07; F-12; feature-spec §13. Jenis/jumlah/durasi/urutan/batas percobaan soal menunggu U-007 — dirancang sebagai pengaturan per sesi, bukan nilai hard-code.

| # | Method & Path | Auth / Permission | Request body | Response (sukses) | Error utama |
|---|---|---|---|---|---|
| U16 | `GET /api/v1/question-banks` | `auth` + `ukt.create` | `?filter[category]&page&per_page` | 200 daftar bank soal (kategori Keislaman, Ketapaksucian) | 403 |
| U17 | `POST /api/v1/question-banks` | `auth` + `ukt.create` | `{ name, category, description? }` | 201 bank soal | 422 |
| U18 | `GET /api/v1/question-banks/{id}` | `auth` + `ukt.create` | — | 200 detail bank soal | 403; 404 |
| U19 | `PATCH /api/v1/question-banks/{id}` | `auth` + `ukt.create` | Field bank soal | 200 bank soal terbaru | 403; 422 |
| U20 | `DELETE /api/v1/question-banks/{id}` | `auth` + `ukt.create` | — | 200; bank soal → arsip (soal yang sudah dipakai attempt tidak dihapus — snapshot §9.4) | 403; 409 |
| U21 | `GET /api/v1/question-banks/{bankId}/questions` | `auth` + `ukt.create` | `?filter[type,version]&page&per_page` | 200 daftar soal (pilihan tunggal / esai) | 403 |
| U22 | `POST /api/v1/question-banks/{bankId}/questions` | `auth` + `ukt.create` | `{ type: single_choice\|essay, question_text, options? [{ text, is_correct }], answer_key?, points? }` | 201 soal (versi 1) | 422 |
| U23 | `PATCH /api/v1/question-banks/{bankId}/questions/{questionId}` | `auth` + `ukt.create` | Field soal | 200; perubahan membuat **versi baru** (versi lama tetap tersimpan untuk snapshot attempt yang sudah berjalan) | 403; 422 |
| U24 | `DELETE /api/v1/question-banks/{bankId}/questions/{questionId}` | `auth` + `ukt.create` | — | 200; soal → arsip (tidak menghapus versi yang dipakai snapshot) | 403; 409 |

### 8.5 Exam Sessions & Attempts — 8 endpoint

Trace: REQ-UKT-03; F-12; workflows §6.

| # | Method & Path | Auth / Permission | Request body | Response (sukses) | Error utama |
|---|---|---|---|---|---|
| U25 | `GET /api/v1/ukt-events/{eventId}/exam-sessions` | `auth` + `ukt.create` / peserta terkonfirmasi (own) | — | 200 daftar sesi ujian (jadwal, durasi, attempt limit) | 403 |
| U26 | `POST /api/v1/ukt-events/{eventId}/exam-sessions` | `auth` + `ukt.create` | `{ question_bank_id, start_at, end_at, duration_minutes, attempt_limit, shuffle_questions?, shuffle_options? }` | 201 sesi ujian | 422 |
| U27 | `GET /api/v1/ukt-events/{eventId}/exam-sessions/{sessionId}` | `auth` + `ukt.create` / peserta (own) | — | 200 detail sesi | 403; 404 |
| U28 | `PATCH /api/v1/ukt-events/{eventId}/exam-sessions/{sessionId}` | `auth` + `ukt.create` | Field sesi | 200 sesi terbaru; perubahan setelah sesi dimulai diaudit | 403; 422 |
| U29 | `POST /api/v1/exam-sessions/{sessionId}/start` | `auth` + peserta terkonfirmasi (own) | — | 200 attempt dibuat: `{ attempt, questions: [snapshot soal + urutan], ends_at }`; memeriksa: peserta sah, pendaftaran terkonfirmasi, waktu dalam jadwal, attempt masih tersedia | 403 (bukan peserta / belum terkonfirmasi); 409 (attempt habis / di luar jadwal) |
| U30 | `PATCH /api/v1/exam-attempts/{attemptId}/answers` | `auth` + peserta pemilik attempt | `{ answers: [{ question_id, answer }] }` (autosave, upsert per soal) | 200 jawaban tersimpan; tahan reload/gangguan jaringan | 403; 409 (attempt sudah diserahkan / waktu habis) |
| U31 | `POST /api/v1/exam-attempts/{attemptId}/submit` | `auth` + peserta pemilik attempt | Header `Idempotency-Key` **wajib** (§4.2) | 200 attempt → diserahkan; soal objektif dinilai otomatis & deterministik; esai masuk antrean penilaian manual | 400 (tanpa Idempotency-Key); 409 (sudah diserahkan) |
| U32 | `POST /api/v1/exam-attempts/{attemptId}/essay-scores` | `auth` + `ukt.score.essay` | `{ scores: [{ question_id, score, note? }] }` (pedoman esai menunggu N-011) | 200 nilai esai tersimpan; attempt → dinilai bila semua esai sudah dinilai | 403; 422 |

### 8.6 Practical Assessments & Results — 8 endpoint

Trace: REQ-UKT-04, 05; F-13, F-14; workflows §7.

| # | Method & Path | Auth / Permission | Request body | Response (sukses) | Error utama |
|---|---|---|---|---|---|
| U33 | `GET /api/v1/ukt-events/{eventId}/practical-assessments` | `auth` + `ukt.score.practical` / `ukt.review` / `ukt.approve` | `?filter[registration_id,examiner_id]&page&per_page` | 200 daftar nilai praktik (terpisah dari nilai teori) | 403 |
| U34 | `POST /api/v1/ukt-events/{eventId}/practical-assessments` | `auth` + `ukt.score.practical` (penguji yang ditunjuk per event) | `{ registration_id, rubric_version, scores: [{ category, score, note? }], assessment_date, evidence? }` | 201 nilai praktik; mencatat penguji, waktu, versi rubrik | 403 (bukan penguji yang ditunjuk); 422; 409 (nilai sudah ada — gunakan U35 untuk koreksi) |
| U35 | `PATCH /api/v1/practical-assessments/{id}` | `auth` + `ukt.score.practical` (penguji yang sama) / `ukt.review` | `{ scores, note, reason }` (alasan wajib bila hasil sudah masuk review) | 200 nilai praktik terbaru; koreksi diaudit | 403; 422 |
| U36 | `GET /api/v1/ukt-events/{eventId}/results` | `auth` + `ukt.review` / `ukt.approve` / own (hasil sendiri **hanya setelah diterbitkan**) | `?filter[status]&page&per_page` | 200 daftar hasil UKT (nilai teori/praktik terpisah, status review/approval) | 403 (hasil belum diterbitkan dilihat peserta) |
| U37 | `GET /api/v1/ukt-events/{eventId}/results/{resultId}` | `auth` + `ukt.review` / `ukt.approve` / own (setelah diterbitkan) | — | 200 detail hasil + jejak review/approval | 403; 404 |
| U38 | `POST /api/v1/ukt-events/{eventId}/results/{resultId}/review` | `auth` + `ukt.review` (penanggung jawab yang ditunjuk) | `{ decision: ready_for_approval\|return_for_correction, note }` (alasan wajib bila dikembalikan) | 200; status hasil → siap disahkan / dikembalikan untuk koreksi | 403 (penguji yang sama merangkap reviewer pada hasil yang sama — N-003 default); 422 |
| U39 | `POST /api/v1/ukt-events/{eventId}/results/{resultId}/approve` | `auth` + `ukt.approve` (pejabat berwenang yang ditunjuk; nama/jabatan menunggu U-011) | `{ decision: approved\|rejected, note }` (alasan wajib bila ditolak) | 200; bila disahkan → **dalam satu transaksi**: level aktif diperbarui + `rank_histories` ditambah + sertifikat hasil diterbitkan (bila berlaku) + hasil diterbitkan + notifikasi ke anggota (F-14 langkah 4–5) | 403 (merangkap peran pada hasil yang sama — N-003 default); 422; 400 (nilai belum lengkap) |
| U40 | `POST /api/v1/ukt-events/{eventId}/results/{resultId}/correct` | `auth` + `ukt.correct` | `{ reason, corrections }` (alasan wajib) | 200; koreksi setelah pengesahan dicatat sebagai record koreksi baru; **jejak approval awal tetap ada, tidak dihapus** | 403; 422 |

### 8.7 Reports & Exports — 8 endpoint

Trace: REQ-REPORT-01, 02; F-15; feature-spec §15.

| # | Method & Path | Auth / Permission | Request body | Response (sukses) | Error utama |
|---|---|---|---|---|---|
| R1 | `GET /api/v1/reports/members` | `auth` + `report.view` | `?filter[level_id,branch_id,status,date_from,date_to]&page&per_page` | 200 laporan anggota (agregat + baris sesuai permission; kolom sensitif dibatasi) | 403 |
| R2 | `GET /api/v1/reports/branches` | `auth` + `report.view` / `branch.report.view` | `?filter[branch_id,date_from,date_to]&page&per_page` | 200 laporan cabang (roster/kehadiran/evaluasi) | 403 |
| R3 | `GET /api/v1/reports/achievements` | `auth` + `report.view` | `?filter[period,level,category,result]&page&per_page` | 200 laporan prestasi | 403 |
| R4 | `GET /api/v1/reports/certificates` | `auth` + `report.view` | `?filter[certificate_type]&page&per_page` | 200 laporan sertifikat per jenis | 403 |
| R5 | `GET /api/v1/reports/ukt/{eventId}` | `auth` + `report.view` | `?page&per_page` | 200 laporan UKT: pendaftaran, pembayaran, kehadiran, nilai, keputusan, perubahan tingkat | 403 |
| R6 | `GET /api/v1/reports/payments` | `auth` + `report.view` | `?filter[event_id,status,date_from,date_to]&page&per_page` | 200 laporan pembayaran (tanpa data sensitif transaksi di luar kebutuhan) | 403 |
| R7 | `POST /api/v1/exports` | `auth` + `report.export` (+ `report.export.sensitive` bila ada kolom sensitif) | `{ type: members\|branches\|achievements\|certificates\|ukt\|payments, format: csv\|xlsx\|pdf, filters: {...} }` | 201 diterima (ekspor kecil) atau 202 (ekspor besar via queue); filter ekspor **sama** dengan tampilan; ekspor sensitif diaudit | 403; 422 |
| R8 | `GET /api/v1/exports/{id}` | `auth` + `report.export` (pemilik ekspor / Admin) | — | 200 status ekspor + tautan unduh sementara (bila selesai; URL tidak dapat ditebak, kedaluwarsa) | 403; 404 |

### 8.8 Notifications — 7 endpoint

Trace: REQ-REPORT-03; F-16; feature-spec §14. Kanal eksternal menunggu U-013 — rilis awal in-app saja.

| # | Method & Path | Auth / Permission | Request body | Response (sukses) | Error utama |
|---|---|---|---|---|---|
| N1 | `GET /api/v1/notifications` | `auth` | `?filter[is_read,type]&page&per_page` | 200 daftar notifikasi penerima (tipe, judul/pesan, relasi entitas, waktu dibuat/dibaca) | 401 |
| N2 | `GET /api/v1/notifications/unread-count` | `auth` | — | 200 `{ data: { unread_count } }` (untuk badge header) | 401 |
| N3 | `POST /api/v1/notifications/{id}/read` | `auth` + own | — | 200; notifikasi → dibaca | 403; 404 |
| N4 | `POST /api/v1/notifications/read-all` | `auth` | — | 200; semua notifikasi penerima → dibaca | 401 |
| N5 | `POST /api/v1/notifications/send` | `auth` + `admin.access` | `{ recipient_account_ids? \| recipient_filter?, type, title, body, related_entity? }` | 201 notifikasi terkirim (in-app) | 422; 403 |
| N6 | `GET /api/v1/notification-templates` | `auth` + `admin.access` | — | 200 daftar template notifikasi | 403 |
| N7 | `PUT /api/v1/notification-templates/{id}` | `auth` + `settings.manage` | `{ title_template, body_template }` | 200 template terbaru | 403; 422 |

### 8.9 Admin / Ops — Settings, Audit, Backup — 8 endpoint

Trace: REQ-OPS-01, 02, 03; REQ-AUTH-08; feature-spec §9, §16; `SECURITY-PRIVACY.md` §7–§8.

| # | Method & Path | Auth / Permission | Request body | Response (sukses) | Error utama |
|---|---|---|---|---|---|
| O1 | `GET /api/v1/settings` | `auth` + `settings.manage` | — | 200 pengaturan organisasi (profil/identitas, informasi pembayaran resmi bila sudah diputuskan, template); **secret tidak pernah dikembalikan** | 403 |
| O2 | `PUT /api/v1/settings` | `auth` + `settings.manage` | `{ key, value }` (hanya key yang di-allowlist; secret hanya via environment, bukan endpoint ini) | 200 pengaturan tersimpan; perubahan sensitif diaudit | 422 (key tidak dikenal / nilai secret dikirim); 403 |
| O3 | `GET /api/v1/audit-logs` | `auth` + `audit.view` | `?filter[actor_id,action,entity_type,date_from,date_to]&page&per_page` | 200 daftar audit (actor, action, entity, ringkasan before/after yang aman, reason, waktu) | 403 |
| O4 | `GET /api/v1/audit-logs/{id}` | `auth` + `audit.view` | — | 200 detail satu entri audit | 403; 404 |
| O5 | `GET /api/v1/backups` | `auth` + `backup.manage` | `?page&per_page` | 200 daftar backup (waktu, versi, ukuran, status verifikasi) | 403 |
| O6 | `POST /api/v1/backups` | `auth` + `backup.manage` | `{ scope: database\|database_and_files }` | 201/202 backup dibuat (database + file privat); dicatat waktu/versi/retensi | 403 |
| O7 | `POST /api/v1/backups/{id}/restore` | `auth` + `backup.manage` | `{ confirm: true, reason }` | 202 restore dimulai (hanya di lingkungan yang diizinkan; produksi memerlukan prosedur terpisah — lihat MIGRATION-PLAN §6); restore diuji di lingkungan aman terlebih dahulu | 403; 422; 400 |
| O8 | `GET /api/v1/system/health` | `auth` + `backup.manage` | — | 200 kesehatan sistem dasar (status DB, storage, queue, versi aplikasi) | 403 |

### 8.10 File download (endpoint terotorisasi, bukan URL publik)

File privat (foto profil sensitif, bukti pembayaran, file prestasi/sertifikat, dokumen ujian, dokumen jurnal privat) **tidak** diakses lewat URL publik yang mudah ditebak. Pola yang dipakai:

| Method & Path | Auth / Permission | Keterangan |
|---|---|---|
| `GET /api/v1/files/{fileId}` | `auth` + Policy file (pemilik / reviewer berwenang / Admin) | Stream file privat setelah otorisasi; `Content-Disposition: attachment`; tanpa `fileId` yang dapat ditebak urutannya (gunakan UUID/storage key acak). Termasuk dalam hitungan endpoint §7.7/§8.3 sebagai jalur unduh, bukan endpoint tambahan. |
| `GET /storage/public/...` | Publik (hanya file yang memang publik) | Hanya media galeri/materi publik yang sudah dioptimalkan; file privat tidak pernah diletakkan di disk publik. |

---

## 9. State transition & transaction boundary

Setiap transisi di bawah divalidasi di backend; transisi yang tidak tercantum **ditolak** (400). Definisi lengkap status ada di `USER-FLOWS.md` §19. Semua batas transaksi memakai transaksi database Laravel (`DB::transaction`) + row locking bila ada risiko konkurensi.

### 9.1 Akun — aktivasi / suspend / arsip

Trace: REQ-AUTH-02, 03, 08; F-01, F-02, F-04; USER-FLOWS §19.1.

```text
(belum ada) --[M2: create, transaksi]--> menunggu aktivasi
menunggu aktivasi --[A5: force-password-change]--> aktif
aktif --[M5: suspend]--> ditangguhkan
ditangguhkan --[M6: activate]--> aktif
aktif --[M7: archive]--> nonaktif/diarsipkan
nonaktif/diarsipkan --[M6: activate]--> aktif
aktif --[gagal login berulang, ambang konfigurasi N-006]--> terkunci
terkunci --[M6: activate / unlock otomatis bila diputuskan N-006]--> aktif
```

**Transaction boundary:**
- Pembuatan akun (M2): satu transaksi — alokasi NBDTS atomik (`nbdts_allocations` counter + unique constraint, lihat ERD/DATABASE-DICTIONARY) + insert `accounts` + insert `members` + audit log. Gagal di titik mana pun → rollback penuh; NBDTS tidak terpakai dan tidak dipakai ulang.
- Suspend/arsip/aktivasi (M5–M7): satu transaksi — update `account_status` + invalidasi semua sesi aktif akun tersebut + audit log (aktor, target, alasan, waktu). NBDTS **tidak pernah** berubah dan tidak pernah dipakai ulang, termasuk setelah arsip.
- Lock otomatis: update `account_status` → terkunci + audit; unlock hanya via M6 (atau otomatis bila N-006 memutuskan demikian — sampai diputuskan, unlock hanya oleh Admin).

### 9.2 Branch membership — afiliasi cabang

Trace: REQ-BRANCH-03; F-06; USER-FLOWS §19.3.

```text
(belum ada) --[B7: attach]--> aktif
aktif --[B8: move]--> berakhir (afiliasi lama) + aktif (afiliasi baru)
aktif --[B9: remove]--> berakhir
```

**Transaction boundary:** `B8 move` — satu transaksi menutup afiliasi lama (`end_date` terisi, status berakhir) dan membuka afiliasi baru (`start_date`, status aktif). NBDTS dan profil anggota tidak berubah; histori afiliasi dipertahankan (tidak ada hard delete). Aturan afiliasi aktif ganda mengikuti U-012 — default sementara: **satu afiliasi aktif**; bila U-012 memutuskan sebaliknya, validasi diubah tanpa mengubah skema (constraint di-`defer`/disesuaikan di migration lanjutan).

### 9.3 Payment — submit → review → verified / rejected

Trace: REQ-PAY-01, 02; F-11; USER-FLOWS §19.9.

```text
(belum ada) --[U13: submit bukti, Idempotency-Key]--> menunggu verifikasi
menunggu verifikasi --[U14: verify]--> terverifikasi
menunggu verifikasi --[U15: reject + alasan]--> ditolak
ditolak --[U13: unggah bukti baru]--> menunggu verifikasi
```

**Transaction boundary:**
- Submit bukti (U13): satu transaksi — insert `payments` (status menunggu verifikasi) + simpan file bukti (storage key acak) + audit. **Unggah bukti tidak mengubah status menjadi terverifikasi** — status hanya berubah lewat U14/U15.
- Verifikasi (U14): satu transaksi — update `payments` (status terverifikasi, reviewer, waktu, referensi transaksi terverifikasi) + update `ukt_registrations.registration_status` → terkonfirmasi + notifikasi ke anggota + audit. Bila transaksi gagal, pembayaran tetap menunggu verifikasi (tidak ada status setengah jadi).
- Penolakan (U15): satu transaksi — update `payments` (status ditolak + alasan + reviewer + waktu) + notifikasi ke anggota + audit. Anggota dapat mengunggah bukti baru selama periode memungkinkan (tenggat mengikuti U-009).
- Idempotency: retry U13 dengan `Idempotency-Key` yang sama tidak membuat payment kedua (§4.2). Nominal memakai `decimal`, bukan float.

### 9.4 Exam — attempt → submit idempotent → scoring → review

Trace: REQ-UKT-03; F-12; USER-FLOWS §19.10; workflows §6.

```text
attempt: terjadwal --[U29: start]--> dibuka --> berlangsung
berlangsung --[U30: autosave]--> berlangsung (jawaban upsert per soal)
berlangsung --[U31: submit | waktu habis: auto-submit]--> diserahkan
diserahkan --[penilaian objektif otomatis]--> dinilai (objektif)
diserahkan --[U32: nilai esai]--> dinilai (lengkap)
```

**Transaction boundary:**
- Start (U29): satu transaksi — periksa peserta sah + pendaftaran terkonfirmasi + waktu dalam jadwal + attempt tersisa (row lock pada registration/session) + buat `exam_attempts` + **snapshot soal** (salinan soal + versi + urutan pada attempt; perubahan bank soal setelahnya tidak memengaruhi attempt) + audit akses ujian.
- Autosave (U30): upsert per jawaban (`exam_answers`), tanpa transaksi besar; aman diulang; tidak mengubah status attempt.
- Submit (U31): satu transaksi — kunci attempt (`status` → diserahkan, `submitted_at`), nilai soal objektif secara otomatis & deterministik, simpan `exam_scores` (teori). Submit ulang dengan `Idempotency-Key` yang sama mengembalikan hasil yang sama tanpa nilai ganda (§4.2). Submit setelah waktu habis dilakukan server (auto-submit) dengan key sistem.
- Penilaian esai (U32): transaksi per batch nilai esai; attempt → dinilai hanya bila semua esai sudah dinilai. Esai memerlukan reviewer berizin (`ukt.score.essay`); pedoman esai menunggu N-011.
- **Bukan klaim anti-kecurangan:** sistem tidak mengklaim bebas kecurangan; kontrol yang diterapkan (peserta sah, jadwal, attempt limit, snapshot soal, audit akses/submit) didokumentasikan apa adanya (`SECURITY-PRIVACY.md` §6).

### 9.5 Approval UKT — examiner → reviewer → pejabat pengesah → level update

Trace: REQ-UKT-05; D-012, D-013; F-14; USER-FLOWS §19.11; workflows §7.

```text
hasil: nilai masuk --[U38: review, penanggung jawab]--> diperiksa (siap disahkan)
       |                                  |
       +-- dikembalikan untuk koreksi -----+--> nilai masuk (dengan alasan)
diperiksa --[U39: approve, pejabat berwenang]--> disahkan --> diterbitkan
diperiksa --[U39: reject + alasan]--> ditolak (kembali untuk koreksi)
```

**Transaction boundary — pengesahan (U39, `decision: approved`):** satu transaksi yang mencakup **semua** langkah berikut; gagal di satu langkah → rollback seluruhnya:
1. Update `ukt_results` → disahkan + diterbitkan (approver, waktu, alasan).
2. Update `members.current_level_id` → level baru.
3. Insert `rank_histories` (level lama/baru, event UKT, referensi approval, tanggal efektif, pejabat pengesah, alasan).
4. Terbitkan sertifikat hasil (bila berlaku) — `certificates` status terverifikasi.
5. Notifikasi ke anggota.
6. Audit log lengkap (penguji, reviewer, approver, waktu, alasan).

**Aturan pengaman:**
- Hasil **tidak dapat** dipublikasikan sebelum pengesahan final (D-012).
- Tingkatan **tidak berubah** sebelum pengesahan final (D-013). Tidak ada endpoint edit level manual di luar alur ini.
- Pemisahan tugas (default sementara N-003): penguji, penanggung jawab, dan pejabat pengesah pada satu hasil yang sama harus akun yang berbeda; backend menolak bila sama (403).
- Koreksi setelah pengesahan (U40): memerlukan `ukt.correct` + alasan; dicatat sebagai record koreksi baru; jejak approval awal **tetap ada** (tidak dihapus/diubah diam-diam).
- Hasil tidak lulus: apakah dicatat pada riwayat tingkatan menunggu N-004. Default rancangan: **tidak** — riwayat tingkatan hanya mencatat perubahan tingkat yang sah; hasil tidak lulus tetap terlacak di `ukt_results`.

### 9.6 Level update — hanya setelah pengesahan final

Trace: REQ-MEMBER-04; D-013; F-05c.

- Satu-satunya jalur perubahan `members.current_level_id` adalah transaksi pengesahan U39 (§9.5). Tidak ada endpoint `PATCH /members/{id}/level` dan tidak ada edit manual tingkatan oleh Admin/anggota.
- `rank_histories` bersifat **append-only**: tidak ada endpoint update/delete untuk record histori. Koreksi dilakukan dengan menambah record koreksi baru (via U40) yang merujuk record lama, bukan menimpa.
- Setiap record histori wajib berisi: `member_id`, `from_level_id`, `to_level_id`, `ukt_event_id` (nullable), `approval_reference`, `effective_at`, `approved_by_account_id`, `reason`.
- Perubahan klasifikasi awal saat pembuatan akun (M2) bukan "perubahan tingkatan" — itu nilai awal; tetap diaudit.

---

## 10. Pertanyaan terbuka yang memengaruhi kontrak ini

Yang di bawah ini **bukan** keputusan — kontrak dirancang agar dapat berubah tanpa perubahan skema bila keputusan datang. Daftar lengkap ada di `OPEN-DECISIONS.md`.

| ID | Pertanyaan | Dampak pada kontrak ini | Default sementara yang dipakai |
|---|---|---|---|
| U-004 | Cakupan data cabang per Kader/Pendekar | Record scope di semua endpoint cabang (§7.5) | Cabang tanggung jawab; perlu penunjukan penanggung jawab cabang |
| U-005 | Delegasi pembuatan UKT Cabang | `ukt.create`/`ukt.publish` hanya Admin (§8.1) | Hanya Admin |
| U-006 | Bobot/ambang lulus/remedial/mengulang | `scoring_config` per event (U2); logika kelulusan dihitung dari konfigurasi, bukan hard-code | Konfigurasi kosong; tidak ada angka contoh sebagai nilai nyata |
| U-007 | Jenis/jumlah/durasi/urutan/batas soal | Pengaturan per sesi ujian (U26) | Tipe awal: pilihan tunggal + esai |
| U-008 | Rubrik & skala nilai praktik | Struktur rubrik konfigurasi (U34 `rubric_version`) | Struktur kosong; isi menunggu |
| U-009 | Biaya/rekening/tenggat/refund | Field `fee` per event (U2); snapshot biaya (U9); tidak ada refund otomatis (U11) | Field kosong; pembayaran manual + verifikasi Admin |
| U-010 | Kuota/daftar tunggu/dokumen syarat | Parameter opsional per event (U2) | Kuota opsional; tanpa daftar tunggu |
| U-011 | Nama pejabat & struktur pengesah | Penunjukan peran per event via permission (`ukt.score.practical`, `ukt.review`, `ukt.approve`); istilah generik | Istilah generik; jangan mengarang nama |
| U-012 | Multi-cabang aktif bersamaan | Validasi B7/B8 (409 bila afiliasi aktif ganda) | Satu afiliasi aktif |
| U-013 | Kanal notifikasi eksternal | Rilis awal in-app saja (§8.8); tidak ada endpoint kirim email/WhatsApp/SMS | In-app |
| U-014 | Payment gateway | Tidak ada endpoint gateway; pembayaran manual (U13–U15) | Manual |
| U-017 | Nomor/format sertifikat & tanda tangan digital | `certificate_number` opsional; QR verifikasi publik rekomendasi, bukan rilis awal | Metadata fleksibel |
| U-018 | Pendaftaran online kegiatan non-UKT | Opsi per kegiatan (C20 `registration_enabled`) | Opsi, bukan wajib |
| N-001 | Direktori anggota internal untuk Siswa | Siswa tidak melihat daftar anggota lain (M1: 403 untuk Siswa) | Tidak |
| N-002 | Edit cabang di luar tanggung jawab | Record scope §7.5 | Tidak |
| N-003 | Rangkap peran UKT satu orang | Backend menolak rangkap peran pada hasil yang sama (§2.2, §9.5) | Tidak boleh rangkap |
| N-004 | Hasil UKT tidak lulus di riwayat tingkatan | §9.5–§9.6 | Hanya di `ukt_results` |
| N-005 | Batasan peserta UKT Cabang | Eligibility U9 | Menunggu keputusan; validasi eligibility per event |
| N-006 | Ambang kunci akun & pemulihan | Rate limit §4.1; lockout konfigurasi | Ambang & durasi konfigurasi (belum diputuskan) |
| N-007 | Kanal penyampaian kredensial aktivasi | A2/A5/A6 tidak menentukan kanal | Menunggu keputusan; jangan kirim password via kanal tidak aman / log |
| N-008 | Kebijakan kekuatan password | Validasi password konfigurasi (A4/A5/A7) | Menunggu keputusan |
| N-009 | Pengajuan pindah cabang oleh anggota | Hanya pengelola yang memindahkan (B8); tanpa endpoint pengajuan anggota | Alur pengelola (F-06) |
| N-010 | Status awal prestasi | H2: draft → H5 submit | Draft dulu, lalu dikirim |
| N-011 | Pedoman penilaian esai | U32 memakai pedoman yang diputuskan kemudian | Menunggu keputusan |

---

## 11. Jejak ke sumber & catatan implementasi

- **Web routes** memetakan SITEMAP (69 halaman): P-01 s.d. P-10, M-01 s.d. M-13, K-01 s.d. K-10, PD-01 s.d. PD-03, A-01 s.d. A-27, S-01 s.d. S-06.
- **Alur pengguna** yang dirujuk: F-01 (login), F-02 (aktivasi), F-03 (reset), F-04 (buat anggota), F-05 (profil/tingkatan), F-06 (pindah cabang), F-07 (prestasi), F-08 (sertifikat), F-09 (kegiatan), F-10 (buat UKT), F-11 (daftar + bayar), F-12 (ujian teori), F-13 (praktik), F-14 (pengesahan), F-15 (laporan), F-16 (notifikasi), F-17 (cabang), F-18 (jurnal).
- **Kebutuhan** yang dirujuk: REQ-AUTH-01 s.d. 08, REQ-MEMBER-01 s.d. 06, REQ-DASH-01 s.d. 05, REQ-BRANCH-01 s.d. 08, REQ-CONTENT-01 s.d. 06, REQ-ACH-01 s.d. 06, REQ-JOURNAL-01 s.d. 02, REQ-UKT-01 s.d. 10, REQ-PAY-01 s.d. 04, REQ-REPORT-01 s.d. 05, REQ-OPS-01 s.d. 05.
- **Keputusan yang mengikat kontrak ini:** D-002/D-003 (NBDTS), D-004/D-005 (klasifikasi), D-009 (akses cabang semua Kader/Pendekar), D-010–D-013 (UKT & pengesahan), D-016 (password), D-017 (satu database), D-020 (stack Laravel).
- **Yang tidak dirancang di sini (sengaja):** API publik/eksternal, payment gateway, kanal notifikasi eksternal, QR verifikasi publik (rekomendasi, menunggu U-017), pusat bantuan/tiket (rekomendasi, menunggu persetujuan scope) — bila disetujui kemudian, kontrak ditambah sebagai versi baru, bukan dengan mengubah kontrak ini diam-diam.
- **Pengujian kontrak (acuan Tahap 10):** setiap endpoint diuji: tanpa login → 401; login tanpa permission → 403; IDOR (ID milik orang lain) → 403; field terkunci → 422; submit ujian ganda dengan Idempotency-Key sama → satu hasil; verifikasi pembayaran tanpa `payment.verify` → 403; perubahan tingkatan di luar U39 → tidak ada jalur; semua Kader/Pendekar dapat membuka modul cabang; Siswa ditolak dari aksi pengelolaan cabang.
