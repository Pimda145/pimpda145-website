# Arsitektur Sistem — PIMPDA 145 Kabupaten Serang

Tanggal: 2026-12-02 (Asia/Jakarta)
Tahap: 02 — Arsitektur Teknis, Database, dan API
Status dokumen: Menunggu Review pemilik proyek
Stack: PHP 8.2 + Laravel + MySQL (D-020, disetujui 2026-12-02)

Sumber kebenaran (urutan sesuai `AGENTS.md` §2):
1. `PROJECT_DECISIONS.md` (D-001 s.d. D-020 disetujui; U-001 s.d. U-020 belum diputuskan, kecuali U-003 yang kini D-020).
2. `DEVELOPMENT-ROADMAP.md` Tahap 02.
3. `docs/product/PRODUCT-REQUIREMENTS.md`, `SITEMAP.md`, `USER-FLOWS.md`, `PERMISSION-MATRIX.md`, `OPEN-DECISIONS.md`, `PRIORITIZED-BACKLOG.md` (Tahap 01).
4. `.agents/skills/pimpda145-development/references/` — `feature-spec.md`, `data-model.md`, `SECURITY-PRIVACY.md`, `workflows-and-acceptance.md`, `TEST-STRATEGY.md`.
5. `prompts/PHASE-02-ARCHITECTURE-DATABASE.md`.

Dokumen pendamping Tahap 02: `SECURITY-BOUNDARIES.md` (batas otorisasi, klasifikasi data, storage, threat model), dan — bila dikerjakan pada tugas terpisah — `ERD.md`, `DATABASE-DICTIONARY.md`, `API-CONTRACTS.md`, `MIGRATION-PLAN.md`. Dokumen ini **bukan** kode, **bukan** migration, dan tidak menginstal dependency apa pun.

> **Larangan yang dipatuhi dokumen ini:** tidak ada bobot/ambang UKT, biaya, rekening bank/e-wallet, kuota baku, nama pejabat, cakupan cabang yang belum disepakati, atau logo/warna resmi yang di-hard-code atau dikarang. Semua angka/kebijakan yang belum diputuskan dirancang sebagai **konfigurasi per kegiatan/event** (atau konfigurasi sistem) dengan nilai kosong/placeholder sampai pemilik proyek memutuskan (U-006 s.d. U-010, U-014; N-006, N-008). Tidak ada keputusan produk baru yang dibuat di sini.

## 1. Ringkasan arsitektur

**Keputusan arsitektur: Laravel monolith dulu** (satu aplikasi, satu database MySQL terpusat), mengikuti D-017 (area publik, portal anggota, dan panel Admin terhubung ke satu database utama) dan D-020 (PHP 8.2 + Laravel + MySQL).

| Aspek | Keputusan |
|---|---|
| Bentuk aplikasi | Laravel monolith — satu codebase, satu deployment unit. Tidak ada microservice pada rilis awal. |
| Rendering default | **Blade server-rendered** (Laravel Blade) + API JSON **internal** untuk interaksi yang membutuhkan JSON (mis. autosave ujian, pencarian/filter). Ini adalah **default arsitektur**, bukan keputusan final atas teknologi frontend. |
| Opsi rendering yang **belum** diputuskan | Livewire dan/atau Inertia adalah **opsi** yang dievaluasi dan diputuskan pada Tahap 03/04 (bersamaan dengan aset/desain resmi U-001/U-002). Dokumen ini **tidak** menetapkan Livewire atau Inertia sebagai keputusan final. Apa pun opsi yang dipilih nanti, ia harus tunduk pada aturan yang sama: semua otorisasi diperiksa di backend, semua validasi di backend, dan tidak ada logika keamanan yang hanya hidup di frontend. |
| Database | Satu database MySQL terpusat (D-017). Semua modul membaca/menulis database yang sama; tidak ada database per modul. |
| Identitas | Satu identitas anggota (`accounts` + `members`, NBDTS `n.145`) dipakai bersama oleh semua modul (feature-spec §1; `AGENTS.md` §6). Tidak ada profil anggota duplikat antar modul. |
| Auth | Session-based Laravel (cookie sesi) untuk web; NBDTS sebagai username (D-002, D-003). API internal memakai sesi yang sama (bukan token publik terpisah) pada rilis awal — lihat §7. |
| Komunikasi antar modul | Pemanggilan langsung di dalam proses (service/domain class), bukan HTTP antar service. Modul berkomunikasi lewat service dan model Eloquent yang sama, dengan batas modul yang ditegakkan oleh Policy/Gate dan Form Request (§5–§6). |
| Background work | Laravel Queue + Scheduler untuk pekerjaan yang tidak boleh memblokir request (notifikasi, ekspor besar, pengingat, kedaluwarsa konten) — §8. |
| Notifikasi | **In-app** sebagai rancangan dasar (REQ-REPORT-03). Kanal eksternal (email/WhatsApp/SMS) belum diputuskan (U-013) — lihat §8.3. |
| File | Storage Laravel: file publik di `public` disk, file privat di `storage/app/private` (di luar web root) — rincian di `SECURITY-BOUNDARIES.md` §4. |

### 1.1 Mengapa monolith dulu

1. **Satu tim pemeliharaan, satu domain.** Organisasi dan kapasitas pemeliharaan belum terpetakan secara rinci; monolith meminimalkan biaya operasional (satu deployment, satu skema, satu log) dibandingkan service terpisah.
2. **Transaksi lintas modul adalah inti produk.** Alokasi NBDTS, pengesahan UKT + perubahan tingkatan, verifikasi pembayaran + konfirmasi pendaftaran, dan perpindahan cabang semuanya mensyaratkan atomicity (lihat §9). Dalam satu database dan satu proses, transaksi ini dapat ditegakkan dengan `DB::transaction` + constraint database. Antar service, jaminan yang sama jauh lebih mahal.
3. **Otorisasi terpusat.** Satu lapisan Policy/Gate + satu perhitungan *effective permission* berlaku untuk semua modul (§6, `SECURITY-BOUNDARIES.md` §2).
4. **Jalan keluar tetap terbuka.** Batas modul (§5) dirancang agar satu modul kelak dapat dipisah (mis. layanan notifikasi eksternal setelah U-013 diputuskan, atau payment gateway setelah U-014) tanpa merombak modul lain — pemisahan dilakukan saat ada kebutuhan nyata, bukan di awal.

Monolith **bukan** berarti satu controller raksasa atau satu model yang tahu segalanya. Batas modul dan lapisan (§5–§6) adalah bagian dari keputusan ini.

## 2. Diagram arsitektur

### 2.1 Diagram konteks (C4-lite)

```mermaid
flowchart TB
    subgraph External["Di luar sistem"]
        Visitor["Pengunjung publik<br/>(tanpa login)"]
        Member["Anggota<br/>Siswa / Kader / Pendekar"]
        AdminUser["Admin"]
        Official["Pejabat / penguji /<br/>penanggung jawab UKT<br/>(peran fungsional via permission)"]
    end

    subgraph App["PIMPDA 145 — Laravel Monolith (PHP 8.2)"]
        Web["Web Routes + Blade<br/>(server-rendered, default)<br/>+ API JSON internal"]
        Auth["Auth & Session<br/>NBDTS (n.145)"]
        Modules["Modul domain<br/>Public · Membership · Branch<br/>Content · Achievement · UKT/Exam<br/>Payment · Reporting · Admin/Ops"]
        Jobs["Queue & Scheduler<br/>(notifikasi, ekspor, pengingat)"]
        Files["Storage<br/>public vs private"]
    end

    DB[("MySQL — satu database<br/>terpusat (D-017)")]
    MailChannel["Kanal eksternal<br/>email / WhatsApp / SMS<br/>BELUM DIPUTUSKAN (U-013)"]

    Visitor --> Web
    Member --> Web
    AdminUser --> Web
    Official --> Web
    Web --> Auth
    Web --> Modules
    Modules --> DB
    Modules --> Files
    Modules --> Jobs
    Jobs -.->|"hanya bila U-013 diputuskan"| MailChannel
    Jobs --> DB
```

Keterangan:
- Semua aktor melewati **satu** pintu masuk web yang sama (web routes + API internal). Tidak ada pintu masuk kedua (mis. API publik terpisah) pada rilis awal.
- Garis putus-putus ke kanal eksternal menandakan integrasi yang **belum ada**: tidak ada provider, kredensial, atau pengiriman eksternal yang dirancang aktif sampai U-013 diputuskan.
- Halaman verifikasi sertifikat publik (P-10, `/verifikasi-sertifikat`) adalah rekomendasi yang menunggu persetujuan (U-017) — bukan bagian rilis awal; pada diagram ia termasuk dalam modul Public sebagai endpoint yang **belum diaktifkan**.

### 2.2 Diagram lapisan (lapisan di dalam monolith)

```mermaid
flowchart TB
    Client["Browser (desktop / tablet / ponsel)<br/>HTML + form + fetch JSON internal"]
    Routes["Routes<br/>web.php (Blade) · api.php internal<br/>middleware: auth · verified-status · throttle · csrf"]
    Controllers["Controllers<br/>tipis: terima request, panggil service,<br/>kembalikan view / JSON"]
    FormReq["Form Requests<br/>validasi + otorisasi awal<br/>(authorize + rules per aksi)"]
    Policies["Policies & Gates<br/>deny-by-default<br/>effective permission (klasifikasi + pengecualian akun)"]
    Services["Services / Domain<br/>aturan bisnis, state machine,<br/>transaksi, snapshot, perhitungan"]
    Models["Eloquent Models<br/>relasi, casts, scopes<br/>(query selalu ter-scope oleh permission)"]
    DB2[("MySQL<br/>migrations berversi<br/>FK · unique · index")]
    Queue["Queue / Scheduler<br/>Jobs"]
    Storage["Storage<br/>public disk · private disk"]
    Cache["Cache<br/>(driver per environment)"]

    Client --> Routes
    Routes --> Controllers
    Controllers --> FormReq
    Controllers --> Policies
    Controllers --> Services
    Services --> Models
    Models --> DB2
    Services --> Queue
    Services --> Storage
    Services --> Cache
    Controllers --> Cache
```

Aturan aliran:
- Request **tidak pernah** menyentuh model/database langsung dari route atau Blade. Jalurnya selalu: Route → (middleware) → Controller → Form Request (validasi) → Policy/Gate (otorisasi) → Service (aturan bisnis + transaksi) → Model → Database.
- **Otorisasi diperiksa dua kali secara konseptual:** di Form Request/Controller (`authorize` / `$this->authorize`) **dan** di dalam Service sebelum transaksi yang mengubah state penting (cek ulang permission sebelum dan selama transaksi — `SECURITY-PRIVACY.md` §3). Menyembunyikan menu bukan keamanan (`AGENTS.md` §4).
- Query daftar selalu memakai scope yang membatasi baris sesuai permission pengguna (record scope), bukan memuat semua baris lalu menyaring di Blade.

## 3. Area aplikasi dan pemetaan ke sitemap

Tiga area dalam satu aplikasi (D-017, D-001), 69 halaman/modul menurut `SITEMAP.md` §8:

| Area | Halaman (Sitemap) | Auth | Catatan arsitektur |
|---|---|---|---|
| Publik (tanpa login) | P-01 s.d. P-10 (10; P-10 rekomendasi) | Tanpa login | Hanya membaca konten berstatus `terbit` dan data yang disetujui publik. Tidak ada akses ke data anggota. Isi P-03 Sejarah dan P-07 Kontak menunggu data resmi — placeholder netral, bukan karangan. |
| Portal Anggota | M-01 s.d. M-13 (bersama), K-01 s.d. K-10 (Kader), PD-01 s.d. PD-03 (Pendekar) | Login NBDTS | Shell dashboard bersama: hamburger/sidebar dapat dibuka-tutup, responsif (D-015, REQ-DASH-03). Menu tampil sesuai *effective permission*; backend tetap otoritas akses. |
| Panel Admin | A-01 s.d. A-27 (27; A-24 rekomendasi) | Login NBDTS + permission Admin | Area `/admin/*` memakai middleware + Gate `admin.access` dan permission per aksi. Akun Admin yang juga anggota mengakses portal anggota secara terpisah sesuai klasifikasinya (Sitemap §9) — dua peran tidak dicampur dalam satu layar. |
| Sistem/pendukung | S-01 s.d. S-06 (6; S-05 rekomendasi, S-06 menunggu U-020) | Campuran | S-02 reset password via token; S-03 403; S-04 404; S-06 kebijakan privasi menunggu dokumen kebijakan (U-020). |

Pemisahan area dilakukan di **route + middleware + layout Blade**, bukan di aplikasi terpisah: `routes/web.php` memakai grup `public`, `auth` (portal), dan `admin` dengan middleware dan prefix yang berbeda, tetapi semuanya memakai service, model, dan database yang sama.

## 4. Modul dan batasnya

Sembilan modul domain. Setiap modul memiliki: tanggung jawab tunggal, tabel logis yang dimiliki (nama tabel mengikuti `data-model.md` — usulan konvensi, difinalisasi di `ERD.md`/`DATABASE-DICTIONARY.md`), halaman yang dilayani, dan dependensi yang diizinkan. **Aturan dependensi:** modul boleh memakai service modul lain hanya lewat antarmuka service-nya (bukan mengakses tabel modul lain secara langsung dari controller); modul **tidak boleh** saling mengubah state secara diam-diam — perubahan lintas modul lewat service call yang eksplisit di dalam satu transaksi (bila atomicity dibutuhkan) atau lewat Job + event (bila boleh eventual).

| # | Modul | Tanggung jawab | Halaman | Tabel logis utama (data-model.md) | Bergantung pada |
|---|---|---|---|---|---|
| 1 | **Public** | Konten publik terbit, direktori cabang publik, statistik agregat, kontak, login/reset | P-01 s.d. P-10 | `materials`, `activities`, `gallery_albums`, `gallery_items`, `branches` (hanya field publik) | Content, Branch (baca publik saja) |
| 2 | **Membership / Auth** | Akun, NBDTS, profil, klasifikasi, riwayat tingkatan, permission teknis, status akun | P-08, P-09, S-01, S-02, M-12, A-02 s.d. A-06 | `accounts`, `members`, `member_levels`, `rank_histories`, `permissions`, `level_permissions`, `account_permissions` | — (fondasi; semua modul bergantung padanya) |
| 3 | **Branch** | Cabang latihan, roster/afiliansi, jadwal/sesi, absensi, evaluasi, laporan cabang, Data Pembinaan | K-01 s.d. K-07, PD-01, PD-02, A-07 | `branches`, `branch_memberships`, `training_sessions`, `attendance_records`, `member_evaluations` | Membership |
| 4 | **Content** | Materi, kegiatan, pengumuman, galeri, publikasi & audience | M-02 s.d. M-05, A-08 s.d. A-11 | `material_categories`, `materials`, `material_attachments`, `activity_categories`, `activities`, `activity_registrations`, `gallery_albums`, `gallery_items` | Membership (audience per tingkatan) |
| 5 | **Achievement / Certificate** | Prestasi diri, sertifikat, review/verifikasi, jurnal/penelitian | M-06, M-07, K-08 s.d. K-10, A-12, A-13 | `achievements`, `achievement_files`, `certificates`, `journals` | Membership, Branch (konteks cabang prestasi bila ada) |
| 6 | **UKT / Exam** | Event UKT, pendaftaran, bank soal, sesi & attempt ujian teori, penilaian praktik, pengesahan tiga tahap, perubahan tingkatan | M-08 s.d. M-11, PD-03, A-14, A-15, A-17 s.d. A-20 | `ukt_events`, `ukt_registrations`, `question_banks`, `questions`, `question_options`, `exam_sessions`, `exam_attempts`, `exam_answers`, `practical_assessments`, `exam_scores`/`ukt_results` | Membership, Payment, Branch |
| 7 | **Payment** | Pembayaran manual (transfer/e-wallet), bukti, verifikasi petugas | M-09 (unggah bukti), A-16 | `payments` | UKT/Exam (registration), Membership |
| 8 | **Reporting / Notification** | Laporan, ekspor, notifikasi in-app, (nantinya) pengingat terjadwal | M-13, K-07, PD-01, A-21 s.d. A-23 | `notifications`, (laporan membaca tabel modul lain — baca saja, tidak menulis) | Semua modul (baca) |
| 9 | **Admin / Ops** | Pengaturan organisasi, audit log viewer, backup/restore, kesehatan sistem, bantuan/tiket (rekomendasi) | A-01, A-24 s.d. A-27, S-05 | `system_settings`, `audit_logs`, `support_tickets` (bila disetujui) | Semua modul (baca/audit) |

### 4.1 Batas modul — apa yang tidak boleh dilakukan

- **Public tidak membaca data anggota.** Query publik hanya menyentuh konten `terbit` dan field cabang yang ditandai `public_visibility`. Pencarian NBDTS tidak membocorkan data anggota kepada yang tidak berwenang (`SECURITY-PRIVACY.md` §4).
- **Membership adalah satu-satunya pemilik identitas.** Modul lain merujuk anggota lewat `account_id`/`member_id`; tidak ada tabel profil bayangan per modul. Pelatih/penanggung jawab memakai identitas anggota yang sama bila sudah terdaftar (feature-spec §7, §10).
- **UKT/Exam adalah satu-satunya pemilik perubahan tingkatan.** Tingkatan aktif (`members.current_level_id` + `rank_histories`) **hanya** berubah lewat pengesahan UKT final (F-14, D-013) di dalam satu transaksi — bukan lewat edit profil Admin, bukan lewat modul lain. Koreksi setelah pengesahan memerlukan permission khusus + alasan, dan jejak awal tidak dihapus (workflows §7).
- **Payment adalah satu-satunya pemilik status pembayaran.** Unggah bukti **tidak** mengubah status menjadi terverifikasi (REQ-PAY-02, F-11). Hanya petugas berizin (`payment.verify`) yang mengubah `payment_status` setelah memeriksa transaksi aktual.
- **Reporting hanya membaca.** Laporan/ekspor tidak menulis state bisnis. Filter ekspor harus sama dengan filter tampilan; kolom sensitif memakai allowlist per permission (REQ-REPORT-02, F-15).
- **Admin/Ops tidak membaca password.** Tidak ada modul — termasuk Admin — yang dapat membaca password asli anggota (D-016). Reset hanya memicu token/password sementara; password lama tidak pernah ditampilkan.

### 4.2 Jejak ke kebutuhan (traceability modul → REQ / Flow)

| Modul | REQ (PRODUCT-REQUIREMENTS.md §3) | Flow (USER-FLOWS.md) |
|---|---|---|
| Public | REQ-DASH-05, REQ-CONTENT-01 s.d. 04 (sisi publik) | F-09 (publikasi kegiatan) |
| Membership / Auth | REQ-AUTH-01 s.d. 08, REQ-MEMBER-01 s.d. 08, REQ-DASH-01 s.d. 04, REQ-OPS-02 | F-01, F-02, F-03, F-04, F-05 |
| Branch | REQ-BRANCH-01 s.d. 08, REQ-DASH-01 (konteks cabang) | F-06, F-17 |
| Content | REQ-CONTENT-01 s.d. 06, REQ-JOURNAL-01, 02 | F-09, F-18 |
| Achievement / Certificate | REQ-ACH-01 s.d. 06, REQ-JOURNAL-01, 02 | F-07, F-08, F-18 |
| UKT / Exam | REQ-UKT-01 s.d. 10 | F-10, F-12, F-13, F-14 |
| Payment | REQ-PAY-01 s.d. 04 | F-11 |
| Reporting / Notification | REQ-REPORT-01 s.d. 05 | F-15, F-16 |
| Admin / Ops | REQ-OPS-01 s.d. 05, REQ-REPORT-05 (rekomendasi) | F-15 (audit/ekspor), F-02/F-03 (reset Admin) |

## 5. Lapisan aplikasi

Lapisan mengikuti diagram §2.2. Tanggung jawab tiap lapisan (konvensi Laravel; nama class/file konkret ditetapkan pada Tahap 04 — dokumen ini tidak menulis kode):

| Lapisan | Tanggung jawab | Yang **dilarang** di lapisan ini |
|---|---|---|
| **Routes** (`routes/web.php`, `routes/api.php` internal) | Mendeklarasikan URL, grup middleware (`auth`, `throttle`, `verified`-status akun, `can:`/Gate), dan pemetaan ke controller. Route publik vs portal vs `/admin/*` dipisah grup. | Logika bisnis; query database; keputusan otorisasi selain middleware/Gate deklaratif. |
| **Middleware** | Auth sesi, status akun (menunggu aktivasi/ditangguhkan/nonaktif/terkunci → tolak), CSRF (web), rate limit login/reset, keamanan header dasar. | Mengubah state bisnis. |
| **Controllers** | Tipis: menerima request, memanggil Form Request + Policy/Gate, memanggil satu Service, mengembalikan view/redirect/JSON. Satu controller per resource/modul; tidak ada controller "god". | Query kompleks, perhitungan nilai/kelulusan, perubahan state tanpa Service, otorisasi yang hanya mengandalkan `if` ad-hoc (pakai Policy/Gate). |
| **Form Requests** | Validasi input (rules, messages Bahasa Indonesia), otorisasi awal (`authorize()` memanggil Policy/Gate), sanitasi/normalisasi ringan. | Mengubah database; memanggil service lain. |
| **Policies / Gates** | Otorisasi per model dan per aksi: `view`, `create`, `update`, `delete`/`archive`, `review`, `verify`, `approve`, plus Gate untuk aksi lintas model (mis. `ukt.approve`, `payment.verify`, `report.export.sensitive`). Deny-by-default. *Effective permission* = permission dasar klasifikasi (`level_permissions`) + pengecualian per akun (`account_permissions`, dengan alasan, diaudit) — data-model §2, `PERMISSION-MATRIX.md` §5. | Mengetahui detail tampilan; menyimpan state. |
| **Services / Domain** | Aturan bisnis dan state machine: transisi status (USER-FLOWS §19), snapshot (biaya/eligibility/soal), perhitungan kelulusan dari konfigurasi (bukan angka hard-code), alokasi NBDTS atomik, pengesahan tiga tahap, submit ujian idempotent, deteksi duplikasi. Semua proses kritis dibungkus transaksi (§9). | Mengembalikan HTML; mengakses `request()`/session secara langsung (menerima parameter eksplisit dari controller). |
| **Eloquent Models** | Relasi, casts (termasuk uang sebagai decimal/integer minor unit — bukan float, data-model §8), scopes (mis. `published()`, `visibleTo($user)`), accessor yang aman (tidak pernah mengekspos hash/token). Relasi memakai foreign key. | Query yang mengabaikan record scope; logika otorisasi. |
| **Migrations** | Skema berversi, dapat ditelusuri: PK, FK, unique (NBDTS, kode cabang, kode event, permission key, level code), index (NBDTS, pencarian nama, level aktif, status anggota, afiliasi cabang, tanggal/status event, pendaftaran UKT, status pembayaran, antrean review, timestamp audit), soft delete/arsip untuk data historis penting. Urutan dan dependensi diatur di `MIGRATION-PLAN.md` (Tahap 02, dokumen terpisah). | Data seed berisi data pribadi nyata, rekening, atau password nyata (TEST-STRATEGY §3). |
| **Jobs / Queues** | Pekerjaan asinkron: pengiriman notifikasi, ekspor besar, pengingat terjadwal (bila disetujui), pembersihan token kedaluwarsa, kedaluwarsa konten. Job **wajib** mengulang otorisasi/validasi di dalam Job (bukan mengandalkan cek di controller) — `SECURITY-PRIVACY.md` §3. | Mengubah state kritis tanpa transaksi; mengakses file privat tanpa memeriksa permission penerima. |
| **Storage** | Disk `public` untuk aset publik (gambar galeri/kegiatan yang disetujui publik, dioptimalkan + alt text); disk `private` (`storage/app/private`, di luar web root) untuk dokumen anggota, bukti pembayaran, file prestasi/sertifikat, dokumen ujian, lampiran materi internal. Akses privat hanya lewat endpoint terotorisasi / signed URL singkat. Rincian di `SECURITY-BOUNDARIES.md` §4. | Menyimpan file privat di `public/`; memakai nama file upload sebagai path tepercaya; mempercayai MIME browser. |
| **Cache** | Cache untuk data yang aman di-cache: konten publik terbit, konfigurasi non-sensitif, agregat dashboard publik. **Tidak** meng-cache data pribadi per pengguna tanpa kunci per pengguna + invalidasi yang benar; **tidak pernah** meng-cache password, token, atau bukti transaksi. Driver cache dipilih per environment (Tahap 04; mengikuti hosting U-015). | Menyimpan secret di cache; meng-cache hasil query yang ter-scope permission tanpa memasukkan identitas/permission ke kunci cache. |

### 5.1 Konfigurasi, bukan hard-code

Semua yang belum diputuskan pemilik proyek dirancang sebagai **konfigurasi** — bukan konstanta di kode:

| Kebijakan (belum diputuskan) | Bentuk konfigurasi (rancangan) | Keputusan |
|---|---|---|
| Bobot teori/praktik, ambang lulus, remedial, aturan mengulang (U-006) | Konfigurasi per event UKT (`ukt_events` + tabel konfigurasi terkait), dengan nilai default global yang juga konfigurasi. **Tanpa angka contoh sebagai nilai nyata.** | U-006 |
| Jenis/jumlah/durasi/urutan/batas attempt soal (U-007) | Pengaturan bank soal per sesi (`exam_sessions` + konfigurasi sesi) | U-007 |
| Rubrik & skala nilai praktik (U-008) | Struktur rubrik yang dapat dikonfigurasi (kategori, skala) — isi resmi menunggu | U-008 |
| Biaya, rekening, e-wallet, tenggat, refund (U-009) | Field biaya per event + `system_settings` (allowlist ketat) untuk informasi pembayaran resmi — diisi Admin **hanya setelah** pemilik proyek memberikan nilai resmi | U-009 |
| Kuota, daftar tunggu, dokumen syarat UKT (U-010) | Parameter opsional per event | U-010 |
| Ambang penguncian akun & durasi kunci (N-006), kebijakan kekuatan password (N-008) | Konfigurasi sistem (bukan angka hard-code) | N-006, N-008 |
| Nomor/format sertifikat (U-017) | Metadata fleksibel; nomor opsional | U-017 |

Service yang membutuhkan angka-angka di atas **wajib** membaca konfigurasi dan menolak berjalan (dengan pesan yang jelas) bila konfigurasi wajib belum diisi — bukan memakai angka tebakan. Lihat juga `OPEN-DECISIONS.md` §4: keputusan yang belum dijawab tidak diisi dengan karangan.

## 6. Otorisasi — ringkasan arsitektur (rincian di SECURITY-BOUNDARIES.md)

- **Deny-by-default.** Tanpa permission, akses ditolak (PERMISSION-MATRIX §1).
- **Satu klasifikasi aktif per akun** (D-004, D-005: 15 klasifikasi). Permission teknis dihitung deterministik dari klasifikasi + pengecualian per akun; preview *effective permission* tersedia untuk Admin sebelum disimpan (REQ-OPS-02, A-06).
- **Semua Kader dan Pendekar mendapat akses modul pengelolaan cabang** (D-009) — modul tidak dipersempit. Yang belum diputuskan adalah **cakupan record** (cabang mana) — U-004; default sementara yang aman: cabang yang menjadi tanggung jawabnya (PERMISSION-MATRIX §6, OPEN-DECISIONS U-004 opsi A). Keputusan final wajib sebelum produksi (Tahap 06).
- **Pemisahan tugas UKT** (D-012): penguji (`ukt.score.practical` / `ukt.score.essay`) ≠ penanggung jawab (`ukt.review`) ≠ pejabat pengesah (`ukt.approve`) pada satu hasil yang sama — default sementara, menunggu N-003. Penunjukan peran dilakukan per event oleh Admin setelah U-011 dijawab; sistem memakai istilah generik "pejabat berwenang" sampai ada nama/jabatan resmi.
- **Pengirim tidak menyetujui datanya sendiri** — berlaku untuk prestasi, sertifikat, dan hasil UKT (PERMISSION-MATRIX §1.5).
- **Pemeriksaan di setiap permukaan:** halaman (route middleware + Gate), API internal (Policy/Gate per endpoint), record (record scope di query + Policy per record — anti-IDOR), file (endpoint terotorisasi), ekspor (permission + allowlist kolom + audit), admin action (permission khusus + audit log). Rincian per halaman/API/record/file/ekspor/admin action ada di `SECURITY-BOUNDARIES.md` §2.

## 7. Session & autentikasi NBDTS

Alur: F-01 (login), F-02 (aktivasi + ganti password pertama), F-03 (reset password) — `USER-FLOWS.md` §1–§3; kebutuhan REQ-AUTH-01 s.d. 08.

| Elemen | Rancangan |
|---|---|
| Username | NBDTS format `n.145` (mis. `1.145`, `2.145`, …) — D-002. Disimpan sebagai string unik + immutable di `accounts.nbdts` (unique constraint database). |
| Alokasi NBDTS | **Atomik dan concurrency-safe:** dalam satu transaksi, ambil nomor berikutnya lewat counter atomik / locking baris yang sesuai dengan MySQL (pola rinci + perilaku rollback ditetapkan di `ERD.md`/`DATABASE-DICTIONARY.md` dan diuji di Tahap 04/10 — R-001). Kegagalan transaksi tidak meninggalkan akun/anggota setengah jadi; nomor yang sudah dialokasikan **tidak pernah dipakai ulang**, termasuk bila akun dinonaktifkan/diarsipkan (D-003, workflows §1). |
| Password | Hash adaptif via Laravel (`Hash` — bcrypt/Argon2 sesuai konfigurasi framework; jangan membuat algoritma sendiri — `SECURITY-PRIVACY.md` §2). Tidak pernah disimpan/display plaintext; Admin tidak dapat melihat password asli (D-016). Password sementara wajib diganti saat login pertama (REQ-AUTH-04). |
| Session | Session berbasis cookie Laravel: rotasi session ID setelah login; invalidasi sesi saat logout; invalidasi sesi lama saat reset password berhasil (REQ-AUTH-05, F-03a langkah 4); cookie `Secure`, `HttpOnly`, `SameSite` sesuai environment (HTTPS wajib di production — go-live minimum `SECURITY-PRIVACY.md` §9). Perlindungan session fixation: regenerasi ID sesi pada perubahan privilege (login, ganti password). Akun berstatus menunggu aktivasi/ditangguhkan/nonaktif/terkunci tidak dapat memakai halaman terlindungi — termasuk sesi aktif yang masih berlaku (TEST-STRATEGY §4). |
| Status akun | `menunggu aktivasi → aktif → ditangguhkan → aktif`; `aktif → nonaktif/diarsipkan`; `aktif → terkunci → aktif` (USER-FLOWS §19.1). Transisi dicatat di audit log (REQ-AUTH-08). |
| Reset password | Token acak, satu kali pakai, kedaluwarsa, disimpan dalam bentuk aman (hash token); tautan reset dikirim ke kontak pemulihan **terverifikasi** (REQ-AUTH-07 rekomendasi). **Kanal penyampaian** kredensial aktivasi/reset menunggu keputusan (N-007; terkait U-013 bila memakai kanal eksternal). Sampai diputuskan: penyampaian dilakukan lewat kanal yang aman yang disepakati organisasi (mis. penyerahan langsung oleh Admin — bukan lewat log, bukan lewat kanal tidak aman), dan tidak ada password/token yang dicatat di log. |
| Rate limit & brute force | Rate limit login dan reset (per akun/IP) via middleware `throttle` Laravel; pesan error generik yang tidak membocorkan keberadaan akun (REQ-AUTH-01, F-01). Ambang penguncian + durasi + pemulihan (otomatis vs Admin) adalah konfigurasi yang menunggu N-006 — tidak ada angka yang ditetapkan di sini. Login gagal/berhasil dan penguncian diaudit (tanpa mencatat password). |
| CSRF | Perlindungan CSRF Laravel untuk semua form berbasis cookie (web routes). API JSON internal yang memakai cookie sesi memakai perlindungan CSRF yang sama; tidak ada API publik tanpa autentikasi pada rilis awal. |
| Kontak pemulihan | Hanya dapat digunakan setelah diverifikasi (REQ-AUTH-07). |

## 8. Job queue, scheduler, mail & notifikasi

### 8.1 Queue

| Elemen | Rancangan |
|---|---|
| Framework | Laravel Queue. Driver queue dipilih per environment pada Tahap 04 mengikuti hosting (U-015); untuk pengembangan lokal, driver database adalah default yang wajar. **Tidak ada** driver/penyedia queue eksternal berbayar yang diputuskan di sini. |
| Pekerjaan yang masuk queue | Pengiriman notifikasi in-app (pembuatan record notifikasi), ekspor besar (CSV/XLSX/PDF) bila volume membutuhkan, pengingat terjadwal (B-03 — backlog, bukan rilis awal), pembuatan sertifikat hasil UKT, pembersihan token kedaluwarsa dan sesi kedaluwarsa. |
| Aturan | Job bersifat idempotent bila mungkin (retry tidak menggandakan hasil/notifikasi); Job mengulang otorisasi/validasi; kegagalan Job tercatat di log dan (bila berdampak pengguna) terlihat oleh Admin di kesehatan sistem (A-27). Ekspor besar memakai pagination/queue (REQ-REPORT-02). |

### 8.2 Scheduler (Laravel Scheduler)

| Tugas terjadwal | Frekuensi (rancangan — nilai konkret konfigurasi, bukan kebijakan produk) | Modul |
|---|---|---|
| Kedaluwarsa konten (`terbit → kedaluwarsa`) | Berkala (harian) | Content |
| Penutupan pendaftaran UKT sesuai `registration_close` | Berkala | UKT/Exam |
| Pengingat jadwal UKT / tenggat pembayaran / kegiatan (B-03) | **Backlog** — hanya setelah diputuskan dan kanal tersedia | Reporting/Notification |
| Pembersihan token reset kedaluwarsa & sesi kedaluwarsa | Berkala | Membership/Auth |
| Pemeriksaan kesehatan dasar (antrean verifikasi, Job gagal) | Berkala | Admin/Ops |

Scheduler berjalan dari satu cron entry server (sesuai kemampuan hosting — U-015). Bila hosting tidak mendukung cron, tugas terjadwal dijalankan manual/terjadwal oleh Admin sampai hosting diputuskan; hal ini dicatat sebagai keterbatasan deployment, bukan perubahan rancangan.

### 8.3 Mail & notifikasi

| Kanal | Status |
|---|---|
| **Notifikasi in-app** (`notifications`: penerima, tipe, judul/pesan, relasi entitas, `read_at`) | **Rancangan dasar — wajib rilis awal** (REQ-REPORT-03, F-16). Pemicu: materi/kegiatan baru, jadwal UKT, status pembayaran, jadwal ujian, hasil, verifikasi prestasi/sertifikat. |
| Email | **Belum diputuskan (U-013).** Laravel Mail disiapkan sebagai infrastruktur (driver per environment), tetapi **tidak ada** pengiriman email yang diaktifkan, tidak ada provider, dan tidak ada template email produksi sampai U-013 diputuskan. Reset password mandiri via email hanya dapat berjalan setelah kanal + kontak terverifikasi diputuskan (N-007). |
| WhatsApp / SMS | **Belum diputuskan (U-013).** Tidak ada integrasi, tidak ada provider, tidak ada biaya yang diasumsikan. |
| Pusat bantuan/tiket | Rekomendasi, menunggu persetujuan scope (REQ-REPORT-05, B-09, A-24/S-05). Tabel `support_tickets` disiapkan di data model sebagai opsional; alur tiket tidak diaktifkan tanpa keputusan. |

## 9. Transaksi & state machine (batas transaksi kritis)

Semua transisi status divalidasi di backend; transisi yang tidak tercantum di `USER-FLOWS.md` §19 ditolak. Tabel ini menetapkan **batas transaksi** (apa yang harus atomik) — implementasi dan pengujian di Tahap 04/08/10.

| Proses kritis | Batas transaksi (atomik) | State machine (USER-FLOWS §19) | Risiko terkait |
|---|---|---|---|
| Alokasi NBDTS + pembuatan akun/anggota (F-04) | Alokasi nomor + insert `accounts` + insert `members` dalam **satu transaksi**; gagal → tidak ada record setengah jadi | Akun: menunggu aktivasi → aktif | R-001, R-009 |
| Aktivasi + ganti password pertama (F-02) | Hash baru + `password_changed_at` + status `aktif` dalam satu transaksi | Akun: menunggu aktivasi → aktif | R-002 |
| Reset password (F-03) | Hash baru + invalidasi token + invalidasi sesi lama dalam satu transaksi | — (token: terbit → dipakai/kedaluwarsa) | R-002 |
| Perpindahan cabang (F-06) | Tutup afiliasi lama (`end_date`, status berakhir) + buka afiliasi baru dalam **satu transaksi**; NBDTS/profil tidak berubah; histori dipertahankan | Afiliasi: aktif → berakhir; cabang: aktif/nonaktif/arsip | R-004, R-010 |
| Pendaftaran UKT + snapshot (F-11 langkah 2–3) | Cek eligibility + periode + kuota (bila aktif) + cegah pendaftaran ganda aktif + insert registration + snapshot biaya/eligibility dalam **satu transaksi**; kuota tidak terlampaui pada request bersamaan (locking/constraint) | Registrasi: terdaftar → menunggu pembayaran → …; Event: draft → … → arsip (§19.7–19.8) | R-005, R-019 |
| Verifikasi pembayaran (F-11 langkah 6) | Ubah `payment_status` + `reviewed_by`/`reviewed_at`/alasan + ubah status registration menjadi terkonfirmasi (bila terverifikasi) dalam **satu transaksi**; unggah bukti **tidak** mengubah status | Pembayaran: menunggu verifikasi → terverifikasi/ditolak (§19.9) | R-005 |
| Submit ujian teori (F-12) | Submit idempotent: submit berulang (retry jaringan) tidak menggandakan hasil — kunci idempotency/constraint + transaksi; autosave terpisah dari submit final; snapshot soal terkunci per attempt | Attempt: terjadwal → dibuka → berlangsung → diserahkan → dinilai (§19.10) | R-007 |
| Pengesahan UKT + kenaikan tingkat (F-14) | Pengesahan final + update `members.current_level_id` + insert `rank_histories` (level lama/baru, event, referensi approval, tanggal efektif, pejabat, alasan) + terbitkan sertifikat hasil (bila berlaku) + publikasi hasil dalam **satu transaksi** | Hasil: nilai masuk → diperiksa → disahkan/ditolak → diterbitkan (§19.11); level **hanya** berubah setelah pengesahan final (D-013) | R-006 |
| Review prestasi/sertifikat (F-07/F-08) | Keputusan review + `reviewed_by`/`reviewed_at`/alasan + perubahan status dalam satu transaksi; data terverifikasi tidak berubah diam-diam | Prestasi §19.4; Sertifikat §19.5 | R-006 (pola yang sama) |
| Perubahan permission (A-06) | Perubahan `level_permissions`/`account_permissions` + alasan + audit log dalam satu transaksi; preview *effective permission* sebelum disimpan | — | R-003, R-011 |

**Aturan umum:** bila satu langkah dalam transaksi gagal, seluruh transaksi di-rollback dan pengguna menerima pesan error yang aman (tanpa detail internal). Transaksi tidak boleh mencakup pengiriman email/WhatsApp eksternal (belum ada) atau penulisan file yang tidak dapat di-rollback — file ditulis dengan strategi yang konsisten (tulis file dulu dengan kunci acak, lalu commit record; bila commit gagal, file yatim dibersihkan oleh Job berkala).

## 10. Database — satu MySQL terpusat

- **Satu database** untuk semua modul (D-017). Tidak ada database per modul, tidak ada replikasi baca/tulis yang dirancang pada rilis awal.
- **Skema logis:** `data-model.md` §1–§8 (accounts, members, member_levels, rank_histories, permissions, level_permissions, account_permissions, branches, branch_memberships, training_sessions, attendance_records, member_evaluations, materials, activities, gallery, achievements, certificates, journals, ukt_events, ukt_registrations, payments, question_banks, exam_sessions, exam_attempts, practical_assessments, exam_scores/ukt_results, notifications, audit_logs, support_tickets, system_settings, file_assets). ERD final, kamus data (tipe kolom, nullability, constraint), dan urutan migration ada di dokumen Tahap 02 terpisah (`ERD.md`, `DATABASE-DICTIONARY.md`, `MIGRATION-PLAN.md`) — dokumen ini menetapkan prinsipnya saja.
- **Integritas:** foreign key untuk seluruh relasi yang relevan; unique constraint (NBDTS, kode cabang, kode event, permission key, level code); index untuk jalur query panas (NBDTS, pencarian nama, level aktif, status anggota, afiliasi cabang, tanggal/status event, pendaftaran UKT, status pembayaran, antrean review, timestamp audit) — data-model §8.
- **Uang:** decimal/integer minor unit, bukan floating point (data-model §8; `SECURITY-PRIVACY.md` §6).
- **Waktu:** simpan timestamp konsisten (UTC di database, konvensi Laravel); tampilkan Asia/Jakarta untuk jadwal ujian, jadwal, dan tenggat (PRODUCT-REQUIREMENTS §7; R-007). Jangan menyimpan waktu lokal tanpa zona.
- **Soft delete / arsip:** data historis penting memakai soft delete/arsip, bukan hapus permanen (AGENTS.md §6). Aturan penghapusan data pribadi menunggu kebijakan U-020 — sampai ada kebijakan, tidak ada penghapusan permanen data anggota.
- **Bahasa:** Bahasa Indonesia untuk UI, notifikasi, laporan, dan dokumen (PRODUCT-REQUIREMENTS §7).

## 11. Environment: dev / test / staging / production

| Environment | Tujuan | Database | Data | Secret & konfigurasi |
|---|---|---|---|---|
| **Development** | Pengembangan lokal (Tahap 04+) | MySQL lokal/dev (nama database terpisah) | Data fiktif/seed saja; **dilarang** memakai data anggota nyata | `.env` lokal (tidak di-commit); `.env.example` tanpa kredensial nyata |
| **Test** | Tes otomatis (TEST-STRATEGY §1–§3) | Database test terpisah; di-reset lewat migration/fixture yang aman | Fixture fiktif; satu akun per klasifikasi untuk permission testing; **dilarang** memakai data pribadi nyata, rekening, password, atau bukti transfer nyata | Kredensial test terpisah; tidak memakai secret produksi |
| **Staging** | Latihan deployment + UAT + rehearsal migration/restore | Salinan struktur produksi (bukan salinan data produksi tanpa anonimisasi + izin — `SECURITY-PRIVACY.md` §8) | Data UAT fiktif/anonim; migration diuji di sini sebelum produksi | Secret staging terpisah dari produksi |
| **Production** | Operasional organisasi | MySQL produksi (hosting menunggu U-015) | Data anggota nyata — hanya setelah go-live minimum terpenuhi (`SECURITY-PRIVACY.md` §9) dan kebijakan privasi/retensi ditetapkan (U-020) | Secret hanya lewat environment/secret manager; **tidak pernah** di repo/log; HTTPS wajib |

Aturan lintas environment:
- Konfigurasi dibedakan lewat `.env` per environment (Laravel config), bukan lewat `if` di kode bisnis. Satu build yang sama harus dapat berjalan di semua environment dengan `.env` yang berbeda.
- **Tidak ada deployment produksi tanpa keputusan U-015** (domain, hosting, backup produksi). Jangan membeli layanan atau melakukan deployment tanpa instruksi pemilik proyek.
- Migration produksi harus disertai backup, review, dan rencana rollback/forward-fix (`SECURITY-PRIVACY.md` §8; R-010).
- Backup mencakup database **dan** file privat; restore diuji berkala di lingkungan terisolasi (R-014). RPO/RTO adalah pertanyaan terbuka — **tidak ada angka yang ditetapkan di sini** (lihat `SECURITY-BOUNDARIES.md` §7).
- Log di semua environment tidak boleh mengekspos password, token, data pribadi lengkap, atau bukti transaksi.

## 12. Prinsip arsitektur (mengikat)

1. **Monolith dulu.** Satu aplikasi, satu database; pisahkan hanya bila ada kebutuhan nyata yang terbukti.
2. **Authorization di backend, selalu.** Setiap halaman, API, record, file, ekspor, dan admin action diperiksa di backend. Menu frontend hanya UX.
3. **Satu identitas anggota.** Satu `accounts`/`members` + satu NBDTS untuk semua modul; tidak ada duplikasi profil.
4. **Transaksi untuk proses kritis.** Alokasi NBDTS, pembayaran, submit ujian, pengesahan + kenaikan tingkat, dan perpindahan cabang bersifat atomik (§9).
5. **Konfigurasi, bukan hard-code.** Angka/kebijakan yang belum diputuskan adalah konfigurasi kosong sampai pemilik proyek memutuskan.
6. **Deny-by-default & least privilege.** Permission diberikan seminimal mungkin untuk tugasnya; evaluasi sensitif dan hasil ujian sebelum publikasi hanya untuk pihak berwenang.
7. **Data minimization.** Kumpulkan hanya data yang diperlukan organisasi; field tambahan ditandai opsional sampai disepakati (U-019); data wali/anak di bawah umur menunggu U-016.
8. **Auditability.** Perubahan sensitif (NBDTS/status akun, tingkatan, izin, cabang, pembayaran, nilai, pengesahan UKT, sertifikat, ekspor) diaudit — rincian di `SECURITY-BOUNDARIES.md` §6.
9. **Tidak ada karangan.** Logo, sejarah, struktur organisasi, nama pejabat, biaya, rekening, dan aturan organisasi hanya berasal dari pemilik proyek. Placeholder netral sampai referensi tersedia (U-001, U-002, U-011).
10. **Keputusan lewat gerbang.** Perubahan arsitektur/stack mengikuti `PROJECT_DECISIONS.md` §D dan gerbang tahap di `DEVELOPMENT-ROADMAP.md`; persetujuan satu tahap bukan persetujuan mengubah tahap lain.

## 13. Yang sengaja belum diputuskan di dokumen ini

| Topik | Status | Diputuskan pada |
|---|---|---|
| Livewire vs Inertia vs Blade murni (+ opsi lain) | Opsi; default Blade server-rendered + API JSON internal | Tahap 03/04 |
| Driver queue/cache/session produksi | Per environment; mengikuti hosting | Tahap 04 (setelah U-015) |
| Provider hosting, domain | Belum diputuskan | U-015 |
| RPO/RTO, jadwal backup produksi | Pertanyaan terbuka; tanpa angka | U-015 (lihat SECURITY-BOUNDARIES §7) |
| Kanal notifikasi eksternal & provider | Belum diputuskan | U-013 |
| Payment gateway | Belum diputuskan; rilis awal manual | U-014 |
| Nama/jabatan pejabat pengesah | Belum diberikan; istilah generik | U-011 |
| Cakupan record cabang per Kader/Pendekar | Perlu perincian; default sementara cabang tanggung jawab | U-004 (final sebelum produksi) |
| Semua angka UKT/keuangan (bobot, ambang, biaya, kuota, durasi soal, dsb.) | Konfigurasi kosong | U-006 s.d. U-010 |
| Kebijakan data di bawah umur, privasi, retensi, penghapusan | Menunggu kebijakan | U-016, U-020 (final sebelum go-live) |
| ERD final, kamus data, kontrak API, migration plan | Dokumen Tahap 02 terpisah | Tahap 02 (tugas pendamping) |

## 14. Jejak ke sumber

- Modul & halaman: `SITEMAP.md` §1–§9; feature-spec §2–§16.
- Kebutuhan: `PRODUCT-REQUIREMENTS.md` §3 (REQ-AUTH, REQ-MEMBER, REQ-DASH, REQ-BRANCH, REQ-CONTENT, REQ-ACH, REQ-JOURNAL, REQ-UKT, REQ-PAY, REQ-REPORT, REQ-OPS) dan §7 (non-fungsional).
- Alur & state: `USER-FLOWS.md` F-01 s.d. F-18 dan §19.
- Permission: `PERMISSION-MATRIX.md` §1–§7.
- Entitas: `data-model.md` §1–§9.
- Keamanan: `SECURITY-PRIVACY.md` §1–§9; rincian batas otorisasi di `SECURITY-BOUNDARIES.md`.
- Pengujian: `TEST-STRATEGY.md` §2–§6 (matriks 15 klasifikasi; tes kritis per domain).
- Keputusan terbuka: `OPEN-DECISIONS.md` (U-001 s.d. U-020 kecuali U-003; N-001 s.d. N-011).
- Risiko: `RISK-REGISTER.md` R-001 s.d. R-015; `docs/audit/INITIAL-RISK-REVIEW.md` R-001 s.d. R-019.
