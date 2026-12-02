# Kamus Database (Database Dictionary) — PIMPDA 145 Kabupaten Serang

Tanggal: 2026-12-02 (Asia/Jakarta)
Tahap: 02 — Arsitektur Teknis, Database, dan API
Status dokumen: Menunggu Review pemilik proyek
Stack: PHP 8.2 + Laravel + MySQL (D-020, disetujui 2026-12-02)

Sumber kebenaran: `PROJECT_DECISIONS.md` (D-001 s.d. D-020; U-001 s.d. U-020); `.agents/skills/pimpda145-development/references/data-model.md` (sumber utama entitas); `docs/product/PRODUCT-REQUIREMENTS.md` (REQ-xxx), `SITEMAP.md`, `USER-FLOWS.md`, `PERMISSION-MATRIX.md`, `OPEN-DECISIONS.md`; `feature-spec.md`, `workflows-and-acceptance.md`, `SECURITY-PRIVACY.md`.
Dokumen pendamping: `ERD.md` (diagram, relasi kritis, lifecycle, rancangan NBDTS allocator).

> Larangan Tahap 02 yang dipatuhi: tidak ada bobot/ambang UKT, biaya, rekening, kuota baku, nama pejabat, atau scope cabang yang di-hard-code. Semua nilai kebijakan adalah kolom konfigurasi **nullable tanpa nilai default yang mengikat**. Dokumen ini bukan migration SQL/PHP dan bukan perintah membuat tabel — implementasi mengikuti `MIGRATION-PLAN.md` setelah persetujuan pemilik proyek.

## Konvensi umum

| Aspek | Konvensi |
|---|---|
| Engine/charset | InnoDB, `utf8mb4`, `utf8mb4_unicode_ci` |
| Primary key | `id BIGINT UNSIGNED AUTO_INCREMENT`, kecuali `password_resets` (`email` PK) dan `sessions` (`id VARCHAR(40)` PK) bawaan Laravel |
| Foreign key | `BIGINT UNSIGNED`; `ON UPDATE CASCADE` pada semua FK; `ON DELETE` dirinci per tabel (RESTRICT untuk data identitas/historis, SET NULL untuk referensi aktor/opsional, CASCADE untuk baris anak yang dimiliki penuh) |
| Uang | `DECIMAL(15,2)` di semua kolom uang; tidak pernah `FLOAT`/`DOUBLE` (SECURITY-PRIVACY §6, data-model §8) |
| Skor/bobot | `DECIMAL(5,2)`; bobot/ambang UKT nullable tanpa default yang mengikat |
| Timestamp | Disimpan **UTC** di database; ditampilkan **Asia/Jakarta**. Kolom Laravel `created_at`/`updated_at`/`deleted_at`: `TIMESTAMP NULL`. Kolom waktu bisnis: `DATETIME` |
| Soft delete | `deleted_at TIMESTAMP NULL` pada data historis penting; hapus permanen tidak dipakai untuk data historis. Retensi/penghapusan data pribadi menunggu U-020 |
| Status/enum | `VARCHAR(30)` + `CHECK` berisi himpunan nilai yang diizinkan; nilai di luar daftar ditolak di database. Label Indonesia dicantumkan pada kolom Catatan |
| Password/token | `password_hash VARCHAR(255)` (hash adaptif bawaan Laravel; tidak pernah plaintext, tidak pernah ditampilkan — D-016). Token reset disimpan sebagai hash; token verifikasi sertifikat acak dan opaque |
| File | Hanya metadata di database (`file_assets`); isi file di storage privat/publik sesuai `visibility`; path bukan URL publik yang mudah ditebak |
| JSON | `eligibility_snapshot`, `rubric_config`, ringkasan audit memakai `JSON NULL` |
| Nama kolom yang disesuaikan | `permissions.permission_key` (bukan `key`), `system_settings.setting_key`/`setting_value` (bukan `key`/`value`), `journals.references_text` (bukan `references`) — menghindari kata kunci SQL. `ukt_results` adalah nama kanonik dari `exam_scores` / `ukt_results` di data-model §6 |

---

## 1. Identitas, akun, dan NBDTS

### 1.1 `accounts`

Akun login. Satu akun = satu identitas anggota. `nbdts` adalah username login sekaligus sumber otoritatif nomor anggota. | Penelusuran: REQ-AUTH-01 s.d. REQ-AUTH-08; D-002, D-003, D-016; F-01 s.d. F-04.

| Kolom | Tipe MySQL | Null | Default | Catatan |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED AUTO_INCREMENT | NOT NULL | — | PK |
| `nbdts` | VARCHAR(20) | NOT NULL | — | Format `n.145`; unik, permanen, tidak pernah dipakai ulang (D-002, D-003) |
| `password_hash` | VARCHAR(255) | NOT NULL | — | Hash adaptif (Laravel); tidak pernah plaintext/tampil (D-016) |
| `account_status` | VARCHAR(30) | NOT NULL | `'pending_activation'` | Enum: `pending_activation` (menunggu aktivasi), `active` (aktif), `suspended` (ditangguhkan), `inactive` (nonaktif/diarsipkan), `locked` (terkunci) |
| `last_login_at` | DATETIME | NULL | NULL | Login terakhir yang berhasil |
| `password_changed_at` | DATETIME | NULL | NULL | Terakhir ganti password (dipakai deteksi password sementara) |
| `must_change_password` | TINYINT(1) | NOT NULL | 0 | 1 = wajib ganti password saat login pertama (password sementara) |
| `recovery_contact` | VARCHAR(255) | NULL | NULL | Kontak pemulihan; hanya dapat dipakai setelah terverifikasi (REQ-AUTH-07, rekomendasi) |
| `recovery_contact_verified_at` | DATETIME | NULL | NULL | Waktu verifikasi kontak pemulihan |
| `created_at` | TIMESTAMP | NULL | NULL | Timestamp Laravel |
| `updated_at` | TIMESTAMP | NULL | NULL | Timestamp Laravel |
| `deleted_at` | TIMESTAMP | NULL | NULL | Soft delete; NBDTS tetap tidak dipakai ulang |

**PK:** `id`. **FK:** —. **Unique:** `nbdts`. **Index:** `account_status`, `created_at`. **Catatan:** Status akun adalah otoritas login; akun `suspended`/`inactive`/`locked` tidak dapat memakai halaman terlindungi. Perubahan status dan reset diaudit (`audit_logs`).

### 1.2 `members`

Profil anggota. Satu profil per akun; satu identitas dipakai semua modul (profil, cabang, prestasi, sertifikat, UKT, pembayaran, ujian, riwayat tingkatan). | Penelusuran: REQ-MEMBER-01 s.d. REQ-MEMBER-08; feature-spec §3, §6.

| Kolom | Tipe MySQL | Null | Default | Catatan |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED AUTO_INCREMENT | NOT NULL | — | PK |
| `account_id` | BIGINT UNSIGNED | NOT NULL | — | FK → `accounts.id`; UNIQUE (1:1). ON DELETE RESTRICT |
| `current_level_id` | BIGINT UNSIGNED | NOT NULL | — | FK → `member_levels.id`. Klasifikasi aktif (D-004, D-005). ON DELETE RESTRICT |
| `full_name` | VARCHAR(255) | NOT NULL | — | Nama lengkap |
| `photo_path` | VARCHAR(255) | NULL | NULL | Path foto profil (metadata file dapat menaut ke `file_assets`; isi file privat) |
| `birth_place` | VARCHAR(100) | NULL | NULL | Tempat lahir |
| `birth_date` | DATE | NULL | NULL | Tanggal lahir (data pribadi; akses terbatas) |
| `education_name` | VARCHAR(255) | NULL | NULL | Sekolah/pendidikan |
| `address` | TEXT | NULL | NULL | Alamat (data pribadi; akses terbatas) |
| `phone` | VARCHAR(30) | NULL | NULL | Nomor telepon (data pribadi) |
| `email` | VARCHAR(255) | NULL | NULL | Opsional |
| `membership_status` | VARCHAR(30) | NOT NULL | `'active'` | Enum: `active`, `inactive`, `archived` |
| `joined_at` | DATE | NULL | NULL | Tanggal bergabung |
| `emergency_contact_name` | VARCHAR(255) | NULL | NULL | Nama kontak darurat |
| `emergency_contact_phone` | VARCHAR(30) | NULL | NULL | Telepon kontak darurat |
| `guardian_name` | VARCHAR(255) | NULL | NULL | Nama wali — opsional sampai kebijakan U-016 diputuskan |
| `guardian_contact` | VARCHAR(255) | NULL | NULL | Kontak wali — opsional sampai kebijakan U-016 diputuskan |
| `created_at` | TIMESTAMP | NULL | NULL | Timestamp Laravel |
| `updated_at` | TIMESTAMP | NULL | NULL | Timestamp Laravel |
| `deleted_at` | TIMESTAMP | NULL | NULL | Soft delete; histori modul lain tetap terjaga |

**PK:** `id`. **FK:** `account_id` → `accounts.id` (RESTRICT), `current_level_id` → `member_levels.id` (RESTRICT). **Unique:** `account_id`. **Index:** `current_level_id`, `membership_status`, `full_name`, `phone`, `birth_date` (dukung deteksi duplikasi REQ-MEMBER-05). **Catatan:** Jangan menduplikasi NBDTS di tabel ini — NBDTS dibaca lewat join ke `accounts`. Field yang dikunci untuk edit mandiri anggota (NBDTS, tingkatan resmi, hasil UKT final, status pembayaran) ditegakkan di backend, bukan hanya di UI. Detail data wajib profil final menunggu U-019; tambahan field ditandai opsional.

### 1.3 `member_levels`

Klasifikasi keanggotaan gabungan tingkatan/jabatan (D-004): 15 klasifikasi (D-005). Bukan tabel jabatan organisasi terpisah. | Penelusuran: REQ-MEMBER-01, REQ-OPS-02; D-005 s.d. D-008.

| Kolom | Tipe MySQL | Null | Default | Catatan |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED AUTO_INCREMENT | NOT NULL | — | PK |
| `code` | VARCHAR(50) | NOT NULL | — | Kode unik klasifikasi, mis. `siswa_1`, `kader_muda`, `pendekar_besar` |
| `name` | VARCHAR(100) | NOT NULL | — | Nama klasifikasi, mis. `Siswa Satu`, `Kader Muda`, `Pendekar Besar` |
| `group_name` | VARCHAR(30) | NOT NULL | — | Enum: `admin`, `siswa`, `kader`, `pendekar` |
| `ordinal` | INT UNSIGNED | NOT NULL | 0 | Urutan tingkatan dalam kelompok (untuk sorting/laporan) |
| `melati_count` | TINYINT UNSIGNED | NULL | NULL | Jumlah Melati (Siswa 1–4; Kader Muda–Utama 1–4; Pendekar 1–5; Kader Dasar NULL/tanpa Melati) |
| `melati_color` | VARCHAR(30) | NULL | NULL | Warna Melati: Siswa `cokelat`, Kader `merah`; Pendekar NULL/placeholder sampai referensi resmi (U-002) |
| `melati_design_ref` | VARCHAR(255) | NULL | NULL | Referensi file/desain Melati; Pendekar kosong/placeholder sampai U-002 |
| `is_active` | TINYINT(1) | NOT NULL | 1 | 1 = klasifikasi aktif dipakai |
| `created_at` | TIMESTAMP | NULL | NULL | Timestamp Laravel |
| `updated_at` | TIMESTAMP | NULL | NULL | Timestamp Laravel |

**PK:** `id`. **FK:** —. **Unique:** `code`. **Index:** `group_name`, `ordinal`, `is_active`. **Catatan:** Desain/warna Melati Pendekar menunggu referensi resmi (D-008, U-002); jangan mengarang lambang. Admin adalah satu-satunya klasifikasi non-tingkatan.

### 1.4 `rank_histories`

Riwayat perubahan tingkatan. Setiap perubahan sah menambah baris; histori lama tidak ditimpa. | Penelusuran: REQ-MEMBER-04; D-013; F-05c, F-14.

| Kolom | Tipe MySQL | Null | Default | Catatan |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED AUTO_INCREMENT | NOT NULL | — | PK |
| `member_id` | BIGINT UNSIGNED | NOT NULL | — | FK → `members.id`. ON DELETE RESTRICT |
| `from_level_id` | BIGINT UNSIGNED | NULL | NULL | FK → `member_levels.id` (nullable untuk anggota baru). ON DELETE RESTRICT |
| `to_level_id` | BIGINT UNSIGNED | NOT NULL | — | FK → `member_levels.id`. ON DELETE RESTRICT |
| `ukt_event_id` | BIGINT UNSIGNED | NULL | NULL | FK → `ukt_events.id` (nullable bila perubahan bukan dari UKT). ON DELETE SET NULL |
| `approval_reference` | VARCHAR(100) | NULL | NULL | Referensi approval/pengesahan |
| `effective_at` | DATETIME | NOT NULL | — | Tanggal efektif perubahan tingkatan |
| `approved_by_account_id` | BIGINT UNSIGNED | NULL | NULL | FK → `accounts.id` (pejabat pengesah; nama/jabatan menunggu U-011). ON DELETE SET NULL |
| `reason` | TEXT | NULL | NULL | Alasan perubahan |
| `created_at` | TIMESTAMP | NULL | NULL | Timestamp Laravel |
| `updated_at` | TIMESTAMP | NULL | NULL | Timestamp Laravel |

**PK:** `id`. **FK:** `member_id` → `members.id` (RESTRICT), `from_level_id`/`to_level_id` → `member_levels.id` (RESTRICT), `ukt_event_id` → `ukt_events.id` (SET NULL), `approved_by_account_id` → `accounts.id` (SET NULL). **Unique:** —. **Index:** `member_id`, `effective_at`, `ukt_event_id`. **Catatan:** Perubahan tingkatan hanya lewat pengesahan UKT (D-013); koreksi setelah pengesahan butuh permission khusus + alasan, jejak awal tetap ada. Hasil UKT tidak lulus tidak dicatat di sini (hanya di `ukt_results`) — rekomendasi Tahap 01, menunggu N-004.

### 1.5 `permissions`

Kunci permission teknis (bukan jabatan organisasi). | Penelusuran: REQ-OPS-02; PERMISSION-MATRIX §5; data-model §2.

| Kolom | Tipe MySQL | Null | Default | Catatan |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED AUTO_INCREMENT | NOT NULL | — | PK |
| `permission_key` | VARCHAR(100) | NOT NULL | — | Kunci unik, mis. `ukt.approve`, `payment.verify`, `branch.create` (daftar usulan di PERMISSION-MATRIX §5; nama final ditetapkan Tahap 02) |
| `description` | VARCHAR(255) | NULL | NULL | Deskripsi permission |
| `group_name` | VARCHAR(50) | NULL | NULL | Kelompok, mis. `member`, `branch`, `ukt`, `payment`, `report`, `settings` |
| `created_at` | TIMESTAMP | NULL | NULL | Timestamp Laravel |
| `updated_at` | TIMESTAMP | NULL | NULL | Timestamp Laravel |

**PK:** `id`. **FK:** —. **Unique:** `permission_key`. **Index:** `group_name`. **Catatan:** Nama kolom `permission_key` menggantikan `key` di data-model §2 (kata kunci SQL).

### 1.6 `level_permissions`

Permission dasar per klasifikasi (allow/deny). | Penelusuran: REQ-OPS-02; data-model §2.

| Kolom | Tipe MySQL | Null | Default | Catatan |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED AUTO_INCREMENT | NOT NULL | — | PK |
| `level_id` | BIGINT UNSIGNED | NOT NULL | — | FK → `member_levels.id`. ON DELETE CASCADE |
| `permission_id` | BIGINT UNSIGNED | NOT NULL | — | FK → `permissions.id`. ON DELETE CASCADE |
| `is_allowed` | TINYINT(1) | NOT NULL | 1 | 1 = allow, 0 = deny eksplisit |
| `created_at` | TIMESTAMP | NULL | NULL | Timestamp Laravel |
| `updated_at` | TIMESTAMP | NULL | NULL | Timestamp Laravel |

**PK:** `id`. **FK:** `level_id` → `member_levels.id` (CASCADE), `permission_id` → `permissions.id` (CASCADE). **Unique:** (`level_id`, `permission_id`). **Index:** `permission_id`. **Catatan:** Semua Kader dan Pendekar wajib mendapat akses modul pengelolaan cabang (D-009) — diuji di Tahap 10.

### 1.7 `account_permissions`

Pengecualian permission per akun (grant/revoke) dengan alasan, pemberi izin, dan masa berlaku. | Penelusuran: REQ-OPS-02; data-model §2.

| Kolom | Tipe MySQL | Null | Default | Catatan |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED AUTO_INCREMENT | NOT NULL | — | PK |
| `account_id` | BIGINT UNSIGNED | NOT NULL | — | FK → `accounts.id` (akun yang diberi/dicabut permission). ON DELETE CASCADE |
| `permission_id` | BIGINT UNSIGNED | NOT NULL | — | FK → `permissions.id`. ON DELETE CASCADE |
| `is_granted` | TINYINT(1) | NOT NULL | 1 | 1 = grant, 0 = revoke (pengecualian terhadap permission dasar klasifikasi) |
| `reason` | TEXT | NULL | NULL | Alasan pengecualian (wajib diisi di aplikasi) |
| `granted_by_account_id` | BIGINT UNSIGNED | NULL | NULL | FK → `accounts.id` (pemberi izin). ON DELETE SET NULL |
| `expires_at` | DATETIME | NULL | NULL | Masa berlaku pengecualian bila diperlukan |
| `created_at` | TIMESTAMP | NULL | NULL | Timestamp Laravel |
| `updated_at` | TIMESTAMP | NULL | NULL | Timestamp Laravel |

**PK:** `id`. **FK:** `account_id` → `accounts.id` (CASCADE), `permission_id` → `permissions.id` (CASCADE), `granted_by_account_id` → `accounts.id` (SET NULL). **Unique:** (`account_id`, `permission_id`). **Index:** `permission_id`, `expires_at`. **Catatan:** Grant/revoke diaudit. Effective permission = permission dasar klasifikasi + pengecualian per akun, dihitung deterministik di server.

### 1.8 `nbdts_allocations`

Jejak audit alokasi NBDTS. Lihat rancangan allocator di `ERD.md` §5. | Penelusuran: REQ-AUTH-02; D-002, D-003.

| Kolom | Tipe MySQL | Null | Default | Catatan |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED AUTO_INCREMENT | NOT NULL | — | PK |
| `nbdts` | VARCHAR(20) | NOT NULL | — | Nomor yang dialokasikan, format `n.145` |
| `account_id` | BIGINT UNSIGNED | NULL | NULL | FK → `accounts.id`; UNIQUE; NULL selama status `reserved`. ON DELETE RESTRICT |
| `status` | VARCHAR(30) | NOT NULL | `'reserved'` | Enum: `reserved` (dicadangkan dalam transaksi berjalan), `allocated` (terikat ke akun yang sudah commit — terminal, tidak pernah berubah), `released` (cadangan dibatalkan sebelum commit/ekspos; hanya dari `reserved`) |
| `allocated_at` | DATETIME | NULL | NULL | Waktu pencadangan/alokasi |
| `released_at` | DATETIME | NULL | NULL | Waktu pelepasan (hanya bila status `released`) |
| `created_at` | TIMESTAMP | NULL | NULL | Timestamp Laravel |
| `updated_at` | TIMESTAMP | NULL | NULL | Timestamp Laravel |

**PK:** `id`. **FK:** `account_id` → `accounts.id` (RESTRICT). **Unique:** `nbdts`, `account_id`. **Index:** `status`, `allocated_at`. **Catatan:** Baris `allocated` tidak pernah dihapus dan tidak pernah diubah statusnya. Baris `reserved` yang ikut rollback transaksi akan hilang bersama rollback; `released` hanya untuk cadangan yang dibatalkan lewat aksi kompensasi setelah dipastikan belum commit/ekspos, dan pelepasan itu diaudit.

### 1.9 `nbdts_counters`

Tabel counter satu baris untuk allocator NBDTS (sumber nomor urut berikutnya; dikunci `SELECT ... FOR UPDATE` selama alokasi). | Penelusuran: REQ-AUTH-02; ERD.md §5.

| Kolom | Tipe MySQL | Null | Default | Catatan |
|---|---|---|---|---|
| `id` | TINYINT UNSIGNED | NOT NULL | — | PK; selalu `1` (satu baris) |
| `next_number` | BIGINT UNSIGNED | NOT NULL | 1 | Nomor urut berikutnya yang akan dialokasikan |
| `updated_at` | TIMESTAMP | NULL | NULL | Terakhir alokasi memajukan counter |

**PK:** `id`. **FK:** —. **Unique:** — (PK). **Index:** —. **Catatan:** Nilai awal `next_number = 1` menghasilkan NBDTS pertama `1.145`. `MAX+1` tanpa lock dilarang (ERD.md §5.3).

### 1.10 `password_resets`

Tabel bawaan Laravel untuk token reset password (satu kali pakai + kedaluwarsa). | Penelusuran: REQ-AUTH-05; D-016; F-03.

| Kolom | Tipe MySQL | Null | Default | Catatan |
|---|---|---|---|---|
| `email` | VARCHAR(255) | NOT NULL | — | PK; email/kontak pemulihan pemohon (bukan FK ke `accounts` — mengikuti struktur bawaan Laravel) |
| `token` | VARCHAR(255) | NOT NULL | — | Token reset (disimpan sebagai hash; satu kali pakai) |
| `created_at` | TIMESTAMP | NULL | NULL | Waktu penerbitan token (untuk kedaluwarsa) |

**PK:** `email`. **FK:** —. **Unique:** — (PK). **Index:** —. **Catatan:** Pada Laravel 11+ tabel bawaan bernama `password_reset_tokens` dengan kolom yang sama; nama tabel mengikuti versi Laravel yang dipakai saat implementasi. Token tidak pernah dicatat di log. Reset oleh Admin tidak menampilkan password lama (D-016); sesi lama diinvalidasi setelah reset.

### 1.11 `sessions`

Tabel sesi bawaan Laravel (database session driver). | Penelusuran: REQ-AUTH-06; F-01.

| Kolom | Tipe MySQL | Null | Default | Catatan |
|---|---|---|---|---|
| `id` | VARCHAR(40) | NOT NULL | — | PK; ID sesi |
| `user_id` | BIGINT UNSIGNED | NULL | NULL | FK → `accounts.id`; NULL bila belum login. ON DELETE CASCADE |
| `ip_address` | VARCHAR(45) | NULL | NULL | IP terakhir (IPv4/IPv6) |
| `user_agent` | TEXT | NULL | NULL | User-Agent terakhir |
| `payload` | TEXT | NOT NULL | — | Payload sesi (terenkripsi oleh Laravel) |
| `last_activity` | INT UNSIGNED | NOT NULL | — | Aktivitas terakhir (epoch) |

**PK:** `id`. **FK:** `user_id` → `accounts.id` (CASCADE). **Unique:** — (PK). **Index:** `user_id`, `last_activity`. **Catatan:** Session ID dirotasi setelah login; sesi diinvalidasi saat logout/reset penting (SECURITY-PRIVACY §2). Cookie sesi memakai Secure, HttpOnly, SameSite sesuai arsitektur.

---

## 2. Cabang dan latihan

### 2.1 `branches`

Cabang latihan. | Penelusuran: REQ-BRANCH-01, REQ-BRANCH-02, REQ-BRANCH-07; D-009; feature-spec §10.

| Kolom | Tipe MySQL | Null | Default | Catatan |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED AUTO_INCREMENT | NOT NULL | — | PK |
| `branch_code` | VARCHAR(50) | NOT NULL | — | Kode cabang unik (format kode menunggu keputusan organisasi; tidak dikarang di sini) |
| `name` | VARCHAR(255) | NOT NULL | — | Nama cabang |
| `address` | TEXT | NULL | NULL | Alamat cabang |
| `latitude` | DECIMAL(10,7) | NULL | NULL | Koordinat opsional |
| `longitude` | DECIMAL(10,7) | NULL | NULL | Koordinat opsional |
| `contact` | VARCHAR(255) | NULL | NULL | Kontak cabang; tampil publik hanya bila disetujui |
| `schedule_text` | TEXT | NULL | NULL | Jadwal latihan (teks/ringkasan; detail sesi di `training_sessions`) |
| `status` | VARCHAR(30) | NOT NULL | `'active'` | Enum: `active`, `inactive`, `archived` |
| `public_visibility` | TINYINT(1) | NOT NULL | 0 | 1 = tampil di direktori cabang publik |
| `created_by` | BIGINT UNSIGNED | NULL | NULL | FK → `accounts.id`. ON DELETE SET NULL |
| `created_at` | TIMESTAMP | NULL | NULL | Timestamp Laravel |
| `updated_at` | TIMESTAMP | NULL | NULL | Timestamp Laravel |
| `deleted_at` | TIMESTAMP | NULL | NULL | Soft delete; arsip tidak menghapus histori anggota |

**PK:** `id`. **FK:** `created_by` → `accounts.id` (SET NULL). **Unique:** `branch_code`. **Index:** `status`, `public_visibility`, `name`. **Catatan:** Pelatih/penanggung jawab cabang memakai identitas anggota yang sudah ada (tidak ada profil duplikat); bila pelatih bukan anggota, profil terkait dibuat seperlunya (data-model §3). Cakupan record per Kader/Pendekar menunggu U-004 — akses modul tidak dipersempit (D-009).

### 2.2 `branch_memberships`

Afiliasi anggota ke cabang (histori dipertahankan). | Penelusuran: REQ-BRANCH-03; F-06; U-012.

| Kolom | Tipe MySQL | Null | Default | Catatan |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED AUTO_INCREMENT | NOT NULL | — | PK |
| `branch_id` | BIGINT UNSIGNED | NOT NULL | — | FK → `branches.id`. ON DELETE RESTRICT |
| `member_id` | BIGINT UNSIGNED | NOT NULL | — | FK → `members.id`. ON DELETE RESTRICT |
| `start_date` | DATE | NOT NULL | — | Tanggal mulai afiliasi |
| `end_date` | DATE | NULL | NULL | Tanggal berakhir afiliasi; NULL = masih aktif |
| `status` | VARCHAR(30) | NOT NULL | `'active'` | Enum: `active` (aktif), `ended` (berakhir) |
| `is_primary` | TINYINT(1) | NOT NULL | 0 | Penanda cabang utama — dipakai bila U-012 memutuskan multi-afiliasi dengan satu cabang utama; sampai ada keputusan, default satu afiliasi aktif |
| `recorded_by` | BIGINT UNSIGNED | NULL | NULL | FK → `accounts.id` (pencatat). ON DELETE SET NULL |
| `created_at` | TIMESTAMP | NULL | NULL | Timestamp Laravel |
| `updated_at` | TIMESTAMP | NULL | NULL | Timestamp Laravel |

**PK:** `id`. **FK:** `branch_id` → `branches.id` (RESTRICT), `member_id` → `members.id` (RESTRICT), `recorded_by` → `accounts.id` (SET NULL). **Unique:** — (aturan satu afiliasi aktif ditegakkan di aplikasi sampai U-012 diputuskan; bila diputuskan satu afiliasi aktif, tambahkan unique index parsial/validasi). **Index:** `branch_id`, `member_id`, `status`, `start_date`. **Catatan:** Pindah cabang menutup afiliasi lama (`end_date` terisi, status `ended`) dan membuka yang baru dalam satu transaksi; NBDTS dan profil tidak berubah.

### 2.3 `training_sessions`

Jadwal/sesi latihan per cabang. | Penelusuran: REQ-BRANCH-04; F-17.

| Kolom | Tipe MySQL | Null | Default | Catatan |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED AUTO_INCREMENT | NOT NULL | — | PK |
| `branch_id` | BIGINT UNSIGNED | NOT NULL | — | FK → `branches.id`. ON DELETE RESTRICT |
| `title` | VARCHAR(255) | NOT NULL | — | Judul sesi latihan |
| `starts_at` | DATETIME | NOT NULL | — | Mulai sesi (disimpan UTC, tampil Asia/Jakarta) |
| `ends_at` | DATETIME | NULL | NULL | Selesai sesi |
| `venue` | VARCHAR(255) | NULL | NULL | Tempat latihan (bila berbeda dari alamat cabang) |
| `created_by` | BIGINT UNSIGNED | NULL | NULL | FK → `accounts.id`. ON DELETE SET NULL |
| `status` | VARCHAR(30) | NOT NULL | `'scheduled'` | Enum: `scheduled`, `ongoing`, `completed`, `cancelled` |
| `created_at` | TIMESTAMP | NULL | NULL | Timestamp Laravel |
| `updated_at` | TIMESTAMP | NULL | NULL | Timestamp Laravel |
| `deleted_at` | TIMESTAMP | NULL | NULL | Soft delete |

**PK:** `id`. **FK:** `branch_id` → `branches.id` (RESTRICT), `created_by` → `accounts.id` (SET NULL). **Unique:** —. **Index:** `branch_id`, `starts_at`, `status`. **Catatan:** —

### 2.4 `attendance_records`

Absensi latihan per anggota per sesi. | Penelusuran: REQ-BRANCH-04; workflows §3.

| Kolom | Tipe MySQL | Null | Default | Catatan |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED AUTO_INCREMENT | NOT NULL | — | PK |
| `training_session_id` | BIGINT UNSIGNED | NOT NULL | — | FK → `training_sessions.id`. ON DELETE CASCADE |
| `member_id` | BIGINT UNSIGNED | NOT NULL | — | FK → `members.id`. ON DELETE RESTRICT |
| `attendance_status` | VARCHAR(30) | NOT NULL | `'present'` | Enum: `present` (hadir), `absent` (tidak hadir), `excused` (izin), `late` (terlambat) |
| `recorded_by` | BIGINT UNSIGNED | NULL | NULL | FK → `accounts.id` (pencatat). ON DELETE SET NULL |
| `recorded_at` | DATETIME | NOT NULL | — | Waktu pencatatan |
| `note` | VARCHAR(255) | NULL | NULL | Catatan absensi/koreksi |
| `created_at` | TIMESTAMP | NULL | NULL | Timestamp Laravel |
| `updated_at` | TIMESTAMP | NULL | NULL | Timestamp Laravel |

**PK:** `id`. **FK:** `training_session_id` → `training_sessions.id` (CASCADE), `member_id` → `members.id` (RESTRICT), `recorded_by` → `accounts.id` (SET NULL). **Unique:** (`training_session_id`, `member_id`) — mencegah absensi ganda; koreksi dilakukan sebagai revisi tercatat (baris diperbarui dengan `note` + `recorded_by`/`recorded_at` baru, perubahan diaudit). **Index:** `member_id`, `recorded_at`. **Catatan:** —

### 2.5 `member_evaluations`

Evaluasi/perkembangan anggota (siswa/Kader) oleh penilai berwenang. | Penelusuran: REQ-BRANCH-05; feature-spec §7.

| Kolom | Tipe MySQL | Null | Default | Catatan |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED AUTO_INCREMENT | NOT NULL | — | PK |
| `member_id` | BIGINT UNSIGNED | NOT NULL | — | FK → `members.id` (anggota yang dievaluasi). ON DELETE RESTRICT |
| `branch_id` | BIGINT UNSIGNED | NULL | NULL | FK → `branches.id` (konteks cabang). ON DELETE SET NULL |
| `evaluator_id` | BIGINT UNSIGNED | NOT NULL | — | FK → `accounts.id` (penilai). ON DELETE RESTRICT |
| `evaluation_date` | DATE | NOT NULL | — | Tanggal evaluasi |
| `observation` | TEXT | NULL | NULL | Catatan/rubrik observasi |
| `follow_up` | TEXT | NULL | NULL | Tindak lanjut pembinaan |
| `visibility` | VARCHAR(30) | NOT NULL | `'private'` | Enum: `private` (hanya penilai/Admin), `branch` (pengelola cabang terkait), `admin` (Admin saja). Evaluasi sensitif hanya untuk pihak berwenang |
| `created_at` | TIMESTAMP | NULL | NULL | Timestamp Laravel |
| `updated_at` | TIMESTAMP | NULL | NULL | Timestamp Laravel |
| `deleted_at` | TIMESTAMP | NULL | NULL | Soft delete |

**PK:** `id`. **FK:** `member_id` → `members.id` (RESTRICT), `branch_id` → `branches.id` (SET NULL), `evaluator_id` → `accounts.id` (RESTRICT). **Unique:** —. **Index:** `member_id`, `branch_id`, `evaluation_date`, `visibility`. **Catatan:** Rubrik/skala evaluasi mengikuti struktur konfigurasi yang sama dengan rubrik praktik (isi resmi menunggu U-008).

---

## 3. Konten, kegiatan, dan galeri

### 3.1 `material_categories`

Kategori materi. | Penelusuran: REQ-CONTENT-01.

| Kolom | Tipe MySQL | Null | Default | Catatan |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED AUTO_INCREMENT | NOT NULL | — | PK |
| `name` | VARCHAR(100) | NOT NULL | — | Nama kategori |
| `slug` | VARCHAR(120) | NOT NULL | — | Slug unik untuk URL |
| `description` | TEXT | NULL | NULL | Deskripsi kategori |
| `created_at` | TIMESTAMP | NULL | NULL | Timestamp Laravel |
| `updated_at` | TIMESTAMP | NULL | NULL | Timestamp Laravel |

**PK:** `id`. **FK:** —. **Unique:** `slug`. **Index:** `name`. **Catatan:** —

### 3.2 `materials`

Materi pembelajaran (teks + lampiran). | Penelusuran: REQ-CONTENT-01, REQ-CONTENT-04, REQ-CONTENT-06.

| Kolom | Tipe MySQL | Null | Default | Catatan |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED AUTO_INCREMENT | NOT NULL | — | PK |
| `category_id` | BIGINT UNSIGNED | NULL | NULL | FK → `material_categories.id`. ON DELETE SET NULL |
| `author_account_id` | BIGINT UNSIGNED | NULL | NULL | FK → `accounts.id` (penulis/Admin). ON DELETE SET NULL |
| `title` | VARCHAR(255) | NOT NULL | — | Judul materi |
| `slug` | VARCHAR(255) | NOT NULL | — | Slug unik untuk URL |
| `body` | TEXT | NULL | NULL | Isi materi |
| `target_levels` | VARCHAR(255) | NULL | NULL | Target tingkatan/audience (daftar kode `member_levels.code` dipisah koma, atau JSON daftar kode; akses ditegakkan backend) |
| `is_required` | TINYINT(1) | NOT NULL | 0 | Penanda materi wajib/opsional bila dipakai |
| `status` | VARCHAR(30) | NOT NULL | `'draft'` | Enum: `draft`, `scheduled`, `published`, `expired`, `archived`. Hanya `published` tampil sesuai audience |
| `published_at` | DATETIME | NULL | NULL | Waktu publikasi (terjadwal bila `status = scheduled`) |
| `expires_at` | DATETIME | NULL | NULL | Masa berlaku/kedaluwarsa |
| `created_at` | TIMESTAMP | NULL | NULL | Timestamp Laravel |
| `updated_at` | TIMESTAMP | NULL | NULL | Timestamp Laravel |
| `deleted_at` | TIMESTAMP | NULL | NULL | Soft delete |

**PK:** `id`. **FK:** `category_id` → `material_categories.id` (SET NULL), `author_account_id` → `accounts.id` (SET NULL). **Unique:** `slug`. **Index:** `category_id`, `status`, `published_at`. **Catatan:** —

### 3.3 `material_attachments`

Lampiran materi (PDF/video/gambar). | Penelusuran: REQ-CONTENT-01.

| Kolom | Tipe MySQL | Null | Default | Catatan |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED AUTO_INCREMENT | NOT NULL | — | PK |
| `material_id` | BIGINT UNSIGNED | NOT NULL | — | FK → `materials.id`. ON DELETE CASCADE |
| `file_asset_id` | BIGINT UNSIGNED | NOT NULL | — | FK → `file_assets.id`. ON DELETE RESTRICT |
| `label` | VARCHAR(255) | NULL | NULL | Label lampiran |
| `sort_order` | INT UNSIGNED | NOT NULL | 0 | Urutan tampil |
| `created_at` | TIMESTAMP | NULL | NULL | Timestamp Laravel |
| `updated_at` | TIMESTAMP | NULL | NULL | Timestamp Laravel |

**PK:** `id`. **FK:** `material_id` → `materials.id` (CASCADE), `file_asset_id` → `file_assets.id` (RESTRICT). **Unique:** —. **Index:** `material_id`, `sort_order`. **Catatan:** Histori penggantian file tercatat (file lama tidak ditimpa diam-diam; lampiran baru menambah baris).

### 3.4 `material_progress`

Penanda materi sudah dibuka/dipelajari (opsional). | Penelusuran: REQ-CONTENT-06 (rekomendasi).

| Kolom | Tipe MySQL | Null | Default | Catatan |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED AUTO_INCREMENT | NOT NULL | — | PK |
| `material_id` | BIGINT UNSIGNED | NOT NULL | — | FK → `materials.id`. ON DELETE CASCADE |
| `account_id` | BIGINT UNSIGNED | NOT NULL | — | FK → `accounts.id`. ON DELETE CASCADE |
| `opened_at` | DATETIME | NULL | NULL | Pertama kali dibuka |
| `completed_at` | DATETIME | NULL | NULL | Ditandai selesai/dipelajari |
| `created_at` | TIMESTAMP | NULL | NULL | Timestamp Laravel |
| `updated_at` | TIMESTAMP | NULL | NULL | Timestamp Laravel |

**PK:** `id`. **FK:** `material_id` → `materials.id` (CASCADE), `account_id` → `accounts.id` (CASCADE). **Unique:** (`material_id`, `account_id`). **Index:** `account_id`. **Catatan:** Membuka file tidak disamakan dengan menguasai materi (feature-spec §6).

### 3.5 `activity_categories`

Kategori kegiatan. | Penelusuran: REQ-CONTENT-02.

| Kolom | Tipe MySQL | Null | Default | Catatan |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED AUTO_INCREMENT | NOT NULL | — | PK |
| `name` | VARCHAR(100) | NOT NULL | — | Nama kategori |
| `slug` | VARCHAR(120) | NOT NULL | — | Slug unik |
| `created_at` | TIMESTAMP | NULL | NULL | Timestamp Laravel |
| `updated_at` | TIMESTAMP | NULL | NULL | Timestamp Laravel |

**PK:** `id`. **FK:** —. **Unique:** `slug`. **Index:** `name`. **Catatan:** —

### 3.6 `activities`

Kegiatan (publik dan internal). | Penelusuran: REQ-CONTENT-02, REQ-CONTENT-04, REQ-CONTENT-05; F-09.

| Kolom | Tipe MySQL | Null | Default | Catatan |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED AUTO_INCREMENT | NOT NULL | — | PK |
| `category_id` | BIGINT UNSIGNED | NULL | NULL | FK → `activity_categories.id`. ON DELETE SET NULL |
| `created_by` | BIGINT UNSIGNED | NULL | NULL | FK → `accounts.id`. ON DELETE SET NULL |
| `title` | VARCHAR(255) | NOT NULL | — | Judul kegiatan |
| `slug` | VARCHAR(255) | NOT NULL | — | Slug unik |
| `description` | TEXT | NULL | NULL | Deskripsi kegiatan |
| `organizer` | VARCHAR(255) | NULL | NULL | Penyelenggara |
| `starts_at` | DATETIME | NOT NULL | — | Mulai kegiatan |
| `ends_at` | DATETIME | NULL | NULL | Selesai kegiatan |
| `location` | VARCHAR(255) | NULL | NULL | Tempat kegiatan |
| `target_audience` | VARCHAR(255) | NULL | NULL | Target peserta (teks/daftar kode klasifikasi) |
| `requirements` | TEXT | NULL | NULL | Syarat kegiatan |
| `contact_info` | VARCHAR(255) | NULL | NULL | Kontak kegiatan |
| `registration_enabled` | TINYINT(1) | NOT NULL | 0 | 1 = pendaftaran online diaktifkan per kegiatan (U-018) |
| `quota` | INT UNSIGNED | NULL | NULL | Kuota opsional; NULL = tanpa kuota |
| `registration_open_at` | DATETIME | NULL | NULL | Periode pendaftaran dibuka |
| `registration_close_at` | DATETIME | NULL | NULL | Periode pendaftaran ditutup |
| `status` | VARCHAR(30) | NOT NULL | `'draft'` | Enum: `draft`, `scheduled`, `published`, `expired`, `archived` |
| `published_at` | DATETIME | NULL | NULL | Waktu publikasi |
| `created_at` | TIMESTAMP | NULL | NULL | Timestamp Laravel |
| `updated_at` | TIMESTAMP | NULL | NULL | Timestamp Laravel |
| `deleted_at` | TIMESTAMP | NULL | NULL | Soft delete |

**PK:** `id`. **FK:** `category_id` → `activity_categories.id` (SET NULL), `created_by` → `accounts.id` (SET NULL). **Unique:** `slug`. **Index:** `category_id`, `status`, `starts_at`, `published_at`. **Catatan:** Perubahan/pembatalan kegiatan dapat memicu notifikasi. Kuota tidak terlampaui pada request bersamaan bila kuota aktif (ditegakkan di transaksi).

### 3.7 `activity_registrations`

Pendaftaran anggota pada kegiatan (bila pendaftaran diaktifkan). | Penelusuran: REQ-CONTENT-02; U-018.

| Kolom | Tipe MySQL | Null | Default | Catatan |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED AUTO_INCREMENT | NOT NULL | — | PK |
| `activity_id` | BIGINT UNSIGNED | NOT NULL | — | FK → `activities.id`. ON DELETE CASCADE |
| `member_id` | BIGINT UNSIGNED | NOT NULL | — | FK → `members.id`. ON DELETE RESTRICT |
| `status` | VARCHAR(30) | NOT NULL | `'registered'` | Enum: `registered`, `cancelled`, `attended` |
| `registered_at` | DATETIME | NOT NULL | — | Waktu pendaftaran |
| `cancelled_at` | DATETIME | NULL | NULL | Waktu pembatalan (bila diizinkan) |
| `created_at` | TIMESTAMP | NULL | NULL | Timestamp Laravel |
| `updated_at` | TIMESTAMP | NULL | NULL | Timestamp Laravel |

**PK:** `id`. **FK:** `activity_id` → `activities.id` (CASCADE), `member_id` → `members.id` (RESTRICT). **Unique:** (`activity_id`, `member_id`) — satu pendaftaran aktif per anggota per kegiatan; pendaftaran ulang setelah pembatalan memakai baris baru atau mengaktifkan kembali dengan jejak. **Index:** `member_id`, `status`. **Catatan:** —

### 3.8 `activity_attendance`

Kehadiran peserta kegiatan. | Penelusuran: REQ-CONTENT-02; feature-spec §11.

| Kolom | Tipe MySQL | Null | Default | Catatan |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED AUTO_INCREMENT | NOT NULL | — | PK |
| `activity_id` | BIGINT UNSIGNED | NOT NULL | — | FK → `activities.id`. ON DELETE CASCADE |
| `member_id` | BIGINT UNSIGNED | NOT NULL | — | FK → `members.id`. ON DELETE RESTRICT |
| `attendance_status` | VARCHAR(30) | NOT NULL | `'present'` | Enum: `present`, `absent`, `excused`, `late` |
| `recorded_by` | BIGINT UNSIGNED | NULL | NULL | FK → `accounts.id`. ON DELETE SET NULL |
| `recorded_at` | DATETIME | NOT NULL | — | Waktu pencatatan |
| `created_at` | TIMESTAMP | NULL | NULL | Timestamp Laravel |
| `updated_at` | TIMESTAMP | NULL | NULL | Timestamp Laravel |

**PK:** `id`. **FK:** `activity_id` → `activities.id` (CASCADE), `member_id` → `members.id` (RESTRICT), `recorded_by` → `accounts.id` (SET NULL). **Unique:** (`activity_id`, `member_id`). **Index:** `member_id`, `recorded_at`. **Catatan:** —

### 3.9 `gallery_albums`

Album galeri foto/video. | Penelusuran: REQ-CONTENT-03.

| Kolom | Tipe MySQL | Null | Default | Catatan |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED AUTO_INCREMENT | NOT NULL | — | PK |
| `activity_id` | BIGINT UNSIGNED | NULL | NULL | FK → `activities.id` (album ditautkan ke kegiatan bila sesuai). ON DELETE SET NULL |
| `created_by` | BIGINT UNSIGNED | NULL | NULL | FK → `accounts.id`. ON DELETE SET NULL |
| `title` | VARCHAR(255) | NOT NULL | — | Judul album |
| `slug` | VARCHAR(255) | NOT NULL | — | Slug unik |
| `description` | TEXT | NULL | NULL | Deskripsi album |
| `status` | VARCHAR(30) | NOT NULL | `'draft'` | Enum: `draft`, `scheduled`, `published`, `expired`, `archived`. Hanya `published` tampil publik |
| `published_at` | DATETIME | NULL | NULL | Waktu publikasi |
| `created_at` | TIMESTAMP | NULL | NULL | Timestamp Laravel |
| `updated_at` | TIMESTAMP | NULL | NULL | Timestamp Laravel |
| `deleted_at` | TIMESTAMP | NULL | NULL | Soft delete |

**PK:** `id`. **FK:** `activity_id` → `activities.id` (SET NULL), `created_by` → `accounts.id` (SET NULL). **Unique:** `slug`. **Index:** `activity_id`, `status`, `published_at`. **Catatan:** —

### 3.10 `gallery_items`

Item media dalam album. | Penelusuran: REQ-CONTENT-03.

| Kolom | Tipe MySQL | Null | Default | Catatan |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED AUTO_INCREMENT | NOT NULL | — | PK |
| `album_id` | BIGINT UNSIGNED | NOT NULL | — | FK → `gallery_albums.id`. ON DELETE CASCADE |
| `file_asset_id` | BIGINT UNSIGNED | NOT NULL | — | FK → `file_assets.id`. ON DELETE RESTRICT |
| `title` | VARCHAR(255) | NULL | NULL | Judul item |
| `alt_text` | VARCHAR(255) | NULL | NULL | Teks alternatif (aksesibilitas; wajib diisi di aplikasi untuk media publik) |
| `sort_order` | INT UNSIGNED | NOT NULL | 0 | Urutan tampil |
| `created_at` | TIMESTAMP | NULL | NULL | Timestamp Laravel |
| `updated_at` | TIMESTAMP | NULL | NULL | Timestamp Laravel |

**PK:** `id`. **FK:** `album_id` → `gallery_albums.id` (CASCADE), `file_asset_id` → `file_assets.id` (RESTRICT). **Unique:** —. **Index:** `album_id`, `sort_order`. **Catatan:** Media publik dioptimalkan dan disanitasi metadatanya bila sesuai (SECURITY-PRIVACY §5).

### 3.11 `announcements`

Pengumuman (konten Admin; tampil di beranda/portal sesuai status). | Penelusuran: SITEMAP A-10; feature-spec §2, §9.

| Kolom | Tipe MySQL | Null | Default | Catatan |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED AUTO_INCREMENT | NOT NULL | — | PK |
| `created_by` | BIGINT UNSIGNED | NULL | NULL | FK → `accounts.id`. ON DELETE SET NULL |
| `title` | VARCHAR(255) | NOT NULL | — | Judul pengumuman |
| `body` | TEXT | NOT NULL | — | Isi pengumuman |
| `status` | VARCHAR(30) | NOT NULL | `'draft'` | Enum: `draft`, `scheduled`, `published`, `expired`, `archived` |
| `published_at` | DATETIME | NULL | NULL | Waktu publikasi (terjadwal bila `status = scheduled`) |
| `expires_at` | DATETIME | NULL | NULL | Masa berlaku |
| `created_at` | TIMESTAMP | NULL | NULL | Timestamp Laravel |
| `updated_at` | TIMESTAMP | NULL | NULL | Timestamp Laravel |
| `deleted_at` | TIMESTAMP | NULL | NULL | Soft delete |

**PK:** `id`. **FK:** `created_by` → `accounts.id` (SET NULL). **Unique:** —. **Index:** `status`, `published_at`. **Catatan:** Tabel tambahan di luar `data-model.md` (pengumuman tercantum di SITEMAP A-10 dan feature-spec §9 sebagai konten Admin).

---

## 4. Prestasi, sertifikat, dan jurnal

### 4.1 `achievements`

Prestasi anggota (diajukan anggota, direview Admin). | Penelusuran: REQ-ACH-01, REQ-ACH-02; D-018; F-07.

| Kolom | Tipe MySQL | Null | Default | Catatan |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED AUTO_INCREMENT | NOT NULL | — | PK |
| `member_id` | BIGINT UNSIGNED | NOT NULL | — | FK → `members.id` (pengaju). ON DELETE RESTRICT |
| `event_name` | VARCHAR(255) | NOT NULL | — | Nama kejuaraan/event |
| `organizer` | VARCHAR(255) | NULL | NULL | Penyelenggara |
| `event_date` | DATE | NULL | NULL | Tanggal event |
| `event_level` | VARCHAR(100) | NULL | NULL | Tingkat/wilayah event |
| `participation_type` | VARCHAR(30) | NOT NULL | — | Enum: `prestasi` (Prestasi), `pemasalan` (Pemasalan) — nilai berbeda (D-018) |
| `sport` | VARCHAR(100) | NULL | NULL | Olahraga/cabang (mis. Tapak Suci) |
| `category` | VARCHAR(100) | NULL | NULL | Kategori |
| `class_name` | VARCHAR(100) | NULL | NULL | Kelas |
| `age_group` | VARCHAR(100) | NULL | NULL | Kelompok umur |
| `result` | VARCHAR(255) | NULL | NULL | Hasil/juara (terstruktur agar dapat difilter/direkap) |
| `description` | TEXT | NULL | NULL | Deskripsi prestasi |
| `review_status` | VARCHAR(30) | NOT NULL | `'draft'` | Enum: `draft`, `pending_review` (menunggu verifikasi), `approved` (disetujui), `needs_revision` (perlu perbaikan), `rejected` (ditolak), `archived` (diarsipkan) |
| `submitted_at` | DATETIME | NULL | NULL | Waktu dikirim untuk verifikasi (status awal menunggu N-010; default rancangan: draft lalu dikirim) |
| `reviewed_by` | BIGINT UNSIGNED | NULL | NULL | FK → `accounts.id` (reviewer Admin). ON DELETE SET NULL |
| `reviewed_at` | DATETIME | NULL | NULL | Waktu keputusan review |
| `review_note` | TEXT | NULL | NULL | Alasan (wajib bila perlu perbaikan/ditolak) |
| `created_at` | TIMESTAMP | NULL | NULL | Timestamp Laravel |
| `updated_at` | TIMESTAMP | NULL | NULL | Timestamp Laravel |
| `deleted_at` | TIMESTAMP | NULL | NULL | Soft delete |

**PK:** `id`. **FK:** `member_id` → `members.id` (RESTRICT), `reviewed_by` → `accounts.id` (SET NULL). **Unique:** —. **Index:** `member_id`, `review_status`, `event_date`, `participation_type`, `category`. **Catatan:** Pengirim tidak dapat menyetujui prestasinya sendiri (ditegakkan backend). Data terverifikasi tidak berubah diam-diam; perubahan memerlukan jejak/audit.

### 4.2 `achievement_files`

File bukti prestasi. | Penelusuran: REQ-ACH-01.

| Kolom | Tipe MySQL | Null | Default | Catatan |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED AUTO_INCREMENT | NOT NULL | — | PK |
| `achievement_id` | BIGINT UNSIGNED | NOT NULL | — | FK → `achievements.id`. ON DELETE CASCADE |
| `file_asset_id` | BIGINT UNSIGNED | NOT NULL | — | FK → `file_assets.id`. ON DELETE RESTRICT |
| `uploaded_at` | DATETIME | NOT NULL | — | Waktu unggah |
| `created_at` | TIMESTAMP | NULL | NULL | Timestamp Laravel |
| `updated_at` | TIMESTAMP | NULL | NULL | Timestamp Laravel |

**PK:** `id`. **FK:** `achievement_id` → `achievements.id` (CASCADE), `file_asset_id` → `file_assets.id` (RESTRICT). **Unique:** —. **Index:** `achievement_id`. **Catatan:** Bukti bersifat privat kecuali kebijakan publik mengizinkan.

### 4.3 `certificates`

Sertifikat anggota (diunggah anggota atau diterbitkan Admin; mencakup sertifikat UKT, kegiatan PIMPDA, dan jenis lain — D-019). | Penelusuran: REQ-ACH-03 s.d. REQ-ACH-06; D-019; F-08.

| Kolom | Tipe MySQL | Null | Default | Catatan |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED AUTO_INCREMENT | NOT NULL | — | PK |
| `member_id` | BIGINT UNSIGNED | NOT NULL | — | FK → `members.id`. ON DELETE RESTRICT |
| `ukt_result_id` | BIGINT UNSIGNED | NULL | NULL | FK → `ukt_results.id` (sertifikat hasil UKT; NULL untuk sertifikat non-UKT). ON DELETE SET NULL |
| `certificate_type` | VARCHAR(50) | NOT NULL | — | Jenis sertifikat, mis. `ukt`, `kegiatan`, `pelatihan`, `lainnya` (daftar jenis final menunggu U-017) |
| `title` | VARCHAR(255) | NOT NULL | — | Judul sertifikat |
| `issuer` | VARCHAR(255) | NULL | NULL | Penerbit |
| `issue_date` | DATE | NULL | NULL | Tanggal terbit |
| `certificate_number` | VARCHAR(100) | NULL | NULL | Nomor sertifikat bila ada (format menunggu U-017) |
| `file_asset_id` | BIGINT UNSIGNED | NULL | NULL | FK → `file_assets.id` (file sertifikat; privat). ON DELETE SET NULL |
| `verification_status` | VARCHAR(30) | NOT NULL | `'draft'` | Enum: `draft`, `pending_verification` (menunggu verifikasi), `verified` (terverifikasi), `needs_revision` (perlu perbaikan), `rejected` (ditolak), `revoked` (dicabut) |
| `verification_token` | VARCHAR(100) | NULL | NULL | Token acak opaque untuk verifikasi publik (QR/URL) — rekomendasi, menunggu persetujuan U-017; hanya metadata minimum yang diungkap |
| `verified_by` | BIGINT UNSIGNED | NULL | NULL | FK → `accounts.id` (verifier). ON DELETE SET NULL |
| `verified_at` | DATETIME | NULL | NULL | Waktu verifikasi |
| `created_at` | TIMESTAMP | NULL | NULL | Timestamp Laravel |
| `updated_at` | TIMESTAMP | NULL | NULL | Timestamp Laravel |
| `deleted_at` | TIMESTAMP | NULL | NULL | Soft delete |

**PK:** `id`. **FK:** `member_id` → `members.id` (RESTRICT), `ukt_result_id` → `ukt_results.id` (SET NULL), `file_asset_id` → `file_assets.id` (SET NULL), `verified_by` → `accounts.id` (SET NULL). **Unique:** `verification_token` (bila terisi), `certificate_number` (bila terisi — keunikan nomor berlaku bila format resmi sudah diputuskan, U-017). **Index:** `member_id`, `certificate_type`, `verification_status`, `issue_date`. **Catatan:** Sertifikat hasil UKT hanya diterbitkan setelah hasil disahkan. Status dicabut/dikoreksi tercermin pada verifikasi publik bila QR dipakai. Tanda tangan digital tidak dianggap keharusan final (U-017).

### 4.4 `journals`

Jurnal/penelitian (Kader/Pendekar). | Penelusuran: REQ-JOURNAL-01, REQ-JOURNAL-02; F-18.

| Kolom | Tipe MySQL | Null | Default | Catatan |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED AUTO_INCREMENT | NOT NULL | — | PK |
| `author_account_id` | BIGINT UNSIGNED | NOT NULL | — | FK → `accounts.id` (penulis utama). ON DELETE RESTRICT |
| `title` | VARCHAR(255) | NOT NULL | — | Judul karya |
| `category` | VARCHAR(100) | NULL | NULL | Kategori karya |
| `abstract` | TEXT | NULL | NULL | Abstrak |
| `body` | TEXT | NULL | NULL | Deskripsi/isi karya |
| `references_text` | TEXT | NULL | NULL | Daftar referensi (nama kolom menghindari kata kunci SQL `references`) |
| `file_asset_id` | BIGINT UNSIGNED | NULL | NULL | FK → `file_assets.id` (dokumen/lampiran; privat, lindungi hak cipta). ON DELETE SET NULL |
| `publication_date` | DATE | NULL | NULL | Tanggal publikasi |
| `review_status` | VARCHAR(30) | NOT NULL | `'draft'` | Enum: `draft`, `submitted` (diajukan), `approved` (disetujui), `needs_revision` (perlu revisi), `archived` (arsip) |
| `reviewer_account_id` | BIGINT UNSIGNED | NULL | NULL | FK → `accounts.id` (reviewer; ditunjuk via permission teknis). ON DELETE SET NULL |
| `review_note` | TEXT | NULL | NULL | Catatan tinjauan/alasan revisi |
| `created_at` | TIMESTAMP | NULL | NULL | Timestamp Laravel |
| `updated_at` | TIMESTAMP | NULL | NULL | Timestamp Laravel |
| `deleted_at` | TIMESTAMP | NULL | NULL | Soft delete |

**PK:** `id`. **FK:** `author_account_id` → `accounts.id` (RESTRICT), `file_asset_id` → `file_assets.id` (SET NULL), `reviewer_account_id` → `accounts.id` (SET NULL). **Unique:** —. **Index:** `author_account_id`, `review_status`, `category`, `publication_date`. **Catatan:** —

### 4.5 `journal_authors`

Penulis tambahan jurnal (multi-penulis, berurutan). | Penelusuran: REQ-JOURNAL-01; data-model §5.

| Kolom | Tipe MySQL | Null | Default | Catatan |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED AUTO_INCREMENT | NOT NULL | — | PK |
| `journal_id` | BIGINT UNSIGNED | NOT NULL | — | FK → `journals.id`. ON DELETE CASCADE |
| `account_id` | BIGINT UNSIGNED | NOT NULL | — | FK → `accounts.id` (penulis tambahan). ON DELETE CASCADE |
| `author_order` | INT UNSIGNED | NOT NULL | 0 | Urutan penulis |
| `created_at` | TIMESTAMP | NULL | NULL | Timestamp Laravel |
| `updated_at` | TIMESTAMP | NULL | NULL | Timestamp Laravel |

**PK:** `id`. **FK:** `journal_id` → `journals.id` (CASCADE), `account_id` → `accounts.id` (CASCADE). **Unique:** (`journal_id`, `account_id`). **Index:** `account_id`, `author_order`. **Catatan:** Penulis utama tetap di `journals.author_account_id`; tabel ini hanya untuk penulis tambahan. Bila organisasi memutuskan jurnal selalu satu penulis, tabel ini tetap tersedia tanpa dipakai.

---

## 5. UKT, pembayaran, dan ujian

### 5.1 `ukt_events`

Event UKT Pimda / UKT Cabang. | Penelusuran: REQ-UKT-01; D-010, D-011; F-10.

| Kolom | Tipe MySQL | Null | Default | Catatan |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED AUTO_INCREMENT | NOT NULL | — | PK |
| `event_code` | VARCHAR(50) | NOT NULL | — | Kode event unik (format kode menunggu keputusan organisasi; tidak dikarang) |
| `event_type` | VARCHAR(30) | NOT NULL | — | Enum: `pimda` (UKT Pimda), `cabang` (UKT Cabang) |
| `title` | VARCHAR(255) | NOT NULL | — | Judul event |
| `branch_id` | BIGINT UNSIGNED | NULL | NULL | FK → `branches.id` (penyelenggara/referensi cabang untuk UKT Cabang; NULL untuk UKT Pimda). ON DELETE SET NULL |
| `organizer_ref` | VARCHAR(255) | NULL | NULL | Referensi penyelenggara (teks generik; nama pejabat tidak dikarang — U-011) |
| `description` | TEXT | NULL | NULL | Deskripsi event |
| `location` | VARCHAR(255) | NULL | NULL | Lokasi ujian |
| `starts_at` | DATETIME | NOT NULL | — | Mulai event/ujian |
| `ends_at` | DATETIME | NULL | NULL | Selesai event/ujian |
| `registration_open_at` | DATETIME | NULL | NULL | Pendaftaran dibuka |
| `registration_close_at` | DATETIME | NULL | NULL | Pendaftaran ditutup |
| `fee` | DECIMAL(15,2) | NULL | NULL | Biaya event; NULL = belum ditetapkan (U-009 — tanpa nominal palsu) |
| `quota` | INT UNSIGNED | NULL | NULL | Kuota; NULL = tanpa kuota (U-010) |
| `requirements` | TEXT | NULL | NULL | Dokumen syarat dan persyaratan (U-010) |
| `eligibility_rules` | JSON | NULL | NULL | Aturan eligibility (tingkatan yang memenuhi syarat, cabang penyelenggara bila berlaku — N-005) sebagai konfigurasi |
| `event_status` | VARCHAR(30) | NOT NULL | `'draft'` | Enum: `draft`, `published` (pendaftaran dibuka), `registration_closed`, `payment_review`, `ready_for_exam` (siap ujian), `exam_in_progress`, `score_review`, `approved` (disahkan), `results_published` (hasil diterbitkan), `archived` |
| `published_at` | DATETIME | NULL | NULL | Waktu publikasi |
| `created_by` | BIGINT UNSIGNED | NULL | NULL | FK → `accounts.id` (rancangan awal: Admin; delegasi menunggu U-005). ON DELETE SET NULL |
| `created_at` | TIMESTAMP | NULL | NULL | Timestamp Laravel |
| `updated_at` | TIMESTAMP | NULL | NULL | Timestamp Laravel |
| `deleted_at` | TIMESTAMP | NULL | NULL | Soft delete |

**PK:** `id`. **FK:** `branch_id` → `branches.id` (SET NULL), `created_by` → `accounts.id` (SET NULL). **Unique:** `event_code`. **Index:** `event_type`, `event_status`, `starts_at`, `registration_open_at`, `registration_close_at`. **Catatan:** Event draft/unpublished tidak menerima pendaftaran. Perubahan event setelah dimulai harus berversi/diaudit dengan alasan.

### 5.2 `ukt_configurations`

Konfigurasi per event UKT (bobot, ambang, remedial, soal, rubrik, daftar tunggu). Semua kolom kebijakan nullable tanpa default yang mengikat. | Penelusuran: REQ-UKT-06 s.d. REQ-UKT-09; U-006, U-007, U-008, U-010.

| Kolom | Tipe MySQL | Null | Default | Catatan |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED AUTO_INCREMENT | NOT NULL | — | PK |
| `ukt_event_id` | BIGINT UNSIGNED | NOT NULL | — | FK → `ukt_events.id`; UNIQUE (1:1). ON DELETE CASCADE |
| `theory_weight` | DECIMAL(5,2) | NULL | NULL | Bobot nilai teori (U-006; tanpa angka hard-code) |
| `practical_weight` | DECIMAL(5,2) | NULL | NULL | Bobot nilai praktik (U-006) |
| `passing_threshold` | DECIMAL(5,2) | NULL | NULL | Ambang lulus (U-006) |
| `remedial_policy` | VARCHAR(255) | NULL | NULL | Kebijakan remedial/mengulang sebagai teks konfigurasi (U-006) |
| `max_attempts` | INT UNSIGNED | NULL | NULL | Batas percobaan ujian teori (U-007) |
| `theory_duration_minutes` | INT UNSIGNED | NULL | NULL | Durasi ujian teori dalam menit (U-007) |
| `theory_question_count` | INT UNSIGNED | NULL | NULL | Jumlah soal per sesi (U-007) |
| `question_order` | VARCHAR(30) | NULL | NULL | Enum: `fixed` (tetap), `random` (acak) — NULL bila belum diputuskan (U-007) |
| `rubric_config` | JSON | NULL | NULL | Struktur konfigurasi rubrik praktik: kategori penilaian, skala (U-008; isi resmi menunggu) |
| `essay_scoring_guide` | TEXT | NULL | NULL | Pedoman penilaian esai (N-011) |
| `waitlist_enabled` | TINYINT(1) | NULL | NULL | 1 = daftar tunggu diaktifkan (U-010); NULL = belum diputuskan |
| `created_at` | TIMESTAMP | NULL | NULL | Timestamp Laravel |
| `updated_at` | TIMESTAMP | NULL | NULL | Timestamp Laravel |

**PK:** `id`. **FK:** `ukt_event_id` → `ukt_events.id` (CASCADE). **Unique:** `ukt_event_id`. **Index:** —. **Catatan:** Tidak ada satu pun angka contoh yang dipakai sebagai nilai nyata. Logika kelulusan final tidak dapat ditetapkan sampai U-006 s.d. U-008 diputuskan.

### 5.3 `ukt_event_assignments`

Penugasan peran fungsional UKT per event (penguji / penanggung jawab / pejabat pengesah). | Penelusuran: REQ-UKT-05; D-012; PERMISSION-MATRIX §5; U-011, N-003.

| Kolom | Tipe MySQL | Null | Default | Catatan |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED AUTO_INCREMENT | NOT NULL | — | PK |
| `ukt_event_id` | BIGINT UNSIGNED | NOT NULL | — | FK → `ukt_events.id`. ON DELETE CASCADE |
| `account_id` | BIGINT UNSIGNED | NOT NULL | — | FK → `accounts.id` (pemegang peran). ON DELETE CASCADE |
| `role` | VARCHAR(30) | NOT NULL | — | Enum: `examiner` (penguji — permission `ukt.score.practical`/`ukt.score.essay`), `reviewer` (penanggung jawab — permission `ukt.review`), `approver` (pejabat pengesah — permission `ukt.approve`) |
| `assigned_by` | BIGINT UNSIGNED | NULL | NULL | FK → `accounts.id` (yang menugaskan). ON DELETE SET NULL |
| `assigned_at` | DATETIME | NOT NULL | — | Waktu penugasan |
| `created_at` | TIMESTAMP | NULL | NULL | Timestamp Laravel |
| `updated_at` | TIMESTAMP | NULL | NULL | Timestamp Laravel |

**PK:** `id`. **FK:** `ukt_event_id` → `ukt_events.id` (CASCADE), `account_id` → `accounts.id` (CASCADE), `assigned_by` → `accounts.id` (SET NULL). **Unique:** (`ukt_event_id`, `account_id`, `role`). **Index:** `account_id`, `role`. **Catatan:** Peran fungsional via permission teknis, bukan jabatan organisasi baru. Siapa memegang peran menunggu U-011 (hanya `account_id` + `role` yang disimpan; nama/jabatan tidak dikarang). Rangkap peran pada hasil yang sama menunggu N-003 — default sementara: satu orang tidak merangkap ketiganya pada hasil yang sama (pemisahan tugas, ditegakkan backend saat pengesahan).

### 5.4 `ukt_registrations`

Pendaftaran anggota pada event UKT. | Penelusuran: REQ-UKT-02; F-11.

| Kolom | Tipe MySQL | Null | Default | Catatan |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED AUTO_INCREMENT | NOT NULL | — | PK |
| `ukt_event_id` | BIGINT UNSIGNED | NOT NULL | — | FK → `ukt_events.id`. ON DELETE RESTRICT |
| `member_id` | BIGINT UNSIGNED | NOT NULL | — | FK → `members.id`. ON DELETE RESTRICT |
| `registration_status` | VARCHAR(30) | NOT NULL | `'registered'` | Enum: `registered` (terdaftar), `awaiting_payment` (menunggu pembayaran), `payment_verified` (pembayaran terverifikasi), `confirmed` (terkonfirmasi), `taking_exam` (mengikuti ujian), `completed` (selesai), `failed` (tidak lulus), `cancelled` (batal) |
| `eligibility_snapshot` | JSON | NULL | NULL | Snapshot eligibility saat mendaftar (tingkatan, syarat, cabang) |
| `fee_snapshot` | DECIMAL(15,2) | NULL | NULL | Snapshot biaya saat mendaftar (histori bila event berubah) |
| `participant_number` | VARCHAR(50) | NULL | NULL | Nomor peserta bila dipakai (unik per event) |
| `registered_at` | DATETIME | NOT NULL | — | Waktu pendaftaran |
| `cancelled_at` | DATETIME | NULL | NULL | Waktu pembatalan + alasan dicatat di audit |
| `created_at` | TIMESTAMP | NULL | NULL | Timestamp Laravel |
| `updated_at` | TIMESTAMP | NULL | NULL | Timestamp Laravel |
| `deleted_at` | TIMESTAMP | NULL | NULL | Soft delete |

**PK:** `id`. **FK:** `ukt_event_id` → `ukt_events.id` (RESTRICT), `member_id` → `members.id` (RESTRICT). **Unique:** (`ukt_event_id`, `member_id`) untuk pendaftaran aktif — cegah pendaftaran ganda aktif kecuali aturan event menyatakan lain (ditegakkan di aplikasi dengan mempertimbangkan `registration_status`/`deleted_at`); (`ukt_event_id`, `participant_number`) bila nomor peserta terisi. **Index:** `member_id`, `registration_status`, `registered_at`. **Catatan:** Pendaftaran di luar periode/tidak memenuhi syarat/kuota penuh ditolak backend.

### 5.5 `payments`

Pembayaran UKT (awal: transfer bank/e-wallet manual dengan verifikasi Admin; tanpa gateway — U-014). | Penelusuran: REQ-PAY-01 s.d. REQ-PAY-03; U-009, U-014; F-11.

| Kolom | Tipe MySQL | Null | Default | Catatan |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED AUTO_INCREMENT | NOT NULL | — | PK |
| `ukt_registration_id` | BIGINT UNSIGNED | NOT NULL | — | FK → `ukt_registrations.id`. ON DELETE RESTRICT |
| `amount` | DECIMAL(15,2) | NOT NULL | — | Nominal pembayaran (DECIMAL; bukan float) |
| `method` | VARCHAR(30) | NOT NULL | — | Enum: `bank_transfer` (transfer bank), `e_wallet` (e-wallet), `other` (lainnya). Rekening/e-wallet resmi tidak dicantumkan di sini (U-009) |
| `payer_name` | VARCHAR(255) | NULL | NULL | Nama pengirim |
| `paid_at` | DATE | NULL | NULL | Tanggal pembayaran |
| `transfer_reference` | VARCHAR(255) | NULL | NULL | Referensi transaksi dari pengirim |
| `proof_file_asset_id` | BIGINT UNSIGNED | NULL | NULL | FK → `file_assets.id` (bukti pembayaran; privat). ON DELETE SET NULL |
| `payment_status` | VARCHAR(30) | NOT NULL | `'pending_verification'` | Enum: `pending_verification` (menunggu verifikasi), `verified` (terverifikasi), `rejected` (ditolak) |
| `reviewed_by` | BIGINT UNSIGNED | NULL | NULL | FK → `accounts.id` (petugas verifikasi, permission `payment.verify`). ON DELETE SET NULL |
| `reviewed_at` | DATETIME | NULL | NULL | Waktu keputusan verifikasi |
| `rejection_reason` | TEXT | NULL | NULL | Alasan penolakan (wajib bila ditolak) |
| `verified_transaction_reference` | VARCHAR(255) | NULL | NULL | Referensi transaksi terverifikasi (dicatat petugas setelah memeriksa transaksi aktual) |
| `submitted_at` | DATETIME | NOT NULL | — | Waktu bukti diunggah |
| `created_at` | TIMESTAMP | NULL | NULL | Timestamp Laravel |
| `updated_at` | TIMESTAMP | NULL | NULL | Timestamp Laravel |

**PK:** `id`. **FK:** `ukt_registration_id` → `ukt_registrations.id` (RESTRICT), `proof_file_asset_id` → `file_assets.id` (SET NULL), `reviewed_by` → `accounts.id` (SET NULL). **Unique:** —. **Index:** `ukt_registration_id`, `payment_status`, `submitted_at`. **Catatan:** Unggah bukti **bukan** verifikasi; status hanya berubah oleh petugas setelah memeriksa transaksi aktual. Jangan menyimpan password bank/data kartu/kredensial pembayaran. Tenggat dan refund menunggu U-009.

### 5.6 `question_banks`

Bank soal ujian teori. | Penelusuran: REQ-UKT-03; U-007.

| Kolom | Tipe MySQL | Null | Default | Catatan |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED AUTO_INCREMENT | NOT NULL | — | PK |
| `name` | VARCHAR(255) | NOT NULL | — | Nama bank soal |
| `category` | VARCHAR(30) | NULL | NULL | Enum: `keislaman` (Keislaman), `ketapaksucian` (Ketapaksucian), `other` (lainnya bila diputuskan) |
| `description` | TEXT | NULL | NULL | Deskripsi bank soal |
| `is_active` | TINYINT(1) | NOT NULL | 1 | 1 = bank soal aktif |
| `created_at` | TIMESTAMP | NULL | NULL | Timestamp Laravel |
| `updated_at` | TIMESTAMP | NULL | NULL | Timestamp Laravel |

**PK:** `id`. **FK:** —. **Unique:** —. **Index:** `category`, `is_active`. **Catatan:** Jenis/jumlah/durasi/urutan/batas percobaan soal menunggu U-007; pengaturan per sesi ada di `exam_sessions` + `ukt_configurations`.

### 5.7 `questions`

Soal (objektif dan esai) dengan versi. | Penelusuran: REQ-UKT-03.

| Kolom | Tipe MySQL | Null | Default | Catatan |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED AUTO_INCREMENT | NOT NULL | — | PK |
| `question_bank_id` | BIGINT UNSIGNED | NOT NULL | — | FK → `question_banks.id`. ON DELETE RESTRICT |
| `category` | VARCHAR(30) | NULL | NULL | Enum: `keislaman`, `ketapaksucian`, `other` |
| `question_type` | VARCHAR(30) | NOT NULL | — | Enum: `single_choice` (pilihan tunggal), `essay` (esai). Tipe lain perlu desain/tes dan persetujuan |
| `question_text` | TEXT | NOT NULL | — | Teks soal |
| `version` | INT UNSIGNED | NOT NULL | 1 | Versi soal; perubahan soal menaikkan versi, soal lama tidak ditimpa |
| `points` | INT UNSIGNED | NULL | NULL | Bobot poin soal (nullable sampai diputuskan) |
| `is_active` | TINYINT(1) | NOT NULL | 1 | 1 = soal aktif dipakai |
| `created_at` | TIMESTAMP | NULL | NULL | Timestamp Laravel |
| `updated_at` | TIMESTAMP | NULL | NULL | Timestamp Laravel |
| `deleted_at` | TIMESTAMP | NULL | NULL | Soft delete |

**PK:** `id`. **FK:** `question_bank_id` → `question_banks.id` (RESTRICT). **Unique:** —. **Index:** `question_bank_id`, `category`, `question_type`, `is_active`, `version`. **Catatan:** Snapshot soal per attempt disimpan di `exam_answers` agar perubahan bank soal tidak memengaruhi ujian berjalan.

### 5.8 `question_options`

Pilihan jawaban soal pilihan tunggal. | Penelusuran: REQ-UKT-03.

| Kolom | Tipe MySQL | Null | Default | Catatan |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED AUTO_INCREMENT | NOT NULL | — | PK |
| `question_id` | BIGINT UNSIGNED | NOT NULL | — | FK → `questions.id`. ON DELETE CASCADE |
| `option_text` | TEXT | NOT NULL | — | Teks pilihan |
| `is_correct` | TINYINT(1) | NOT NULL | 0 | 1 = jawaban benar (untuk penilaian objektif otomatis; esai tidak memakai kolom ini) |
| `sort_order` | INT UNSIGNED | NOT NULL | 0 | Urutan pilihan (diacak bila konfigurasi mengaktifkan) |
| `created_at` | TIMESTAMP | NULL | NULL | Timestamp Laravel |
| `updated_at` | TIMESTAMP | NULL | NULL | Timestamp Laravel |

**PK:** `id`. **FK:** `question_id` → `questions.id` (CASCADE). **Unique:** —. **Index:** `question_id`, `sort_order`. **Catatan:** —

### 5.9 `exam_sessions`

Sesi ujian teori per event UKT. | Penelusuran: REQ-UKT-03; F-12.

| Kolom | Tipe MySQL | Null | Default | Catatan |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED AUTO_INCREMENT | NOT NULL | — | PK |
| `ukt_event_id` | BIGINT UNSIGNED | NOT NULL | — | FK → `ukt_events.id`. ON DELETE RESTRICT |
| `title` | VARCHAR(255) | NOT NULL | — | Judul sesi ujian |
| `starts_at` | DATETIME | NOT NULL | — | Ujian dibuka (Asia/Jakarta) |
| `ends_at` | DATETIME | NOT NULL | — | Ujian ditutup |
| `duration_minutes` | INT UNSIGNED | NULL | NULL | Durasi per peserta dalam menit (U-007; bila NULL mengikuti `ukt_configurations`) |
| `max_attempts` | INT UNSIGNED | NULL | NULL | Batas attempt per peserta (U-007; bila NULL mengikuti `ukt_configurations`) |
| `status` | VARCHAR(30) | NOT NULL | `'scheduled'` | Enum: `scheduled` (terjadwal), `open` (dibuka), `closed` (ditutup) |
| `created_at` | TIMESTAMP | NULL | NULL | Timestamp Laravel |
| `updated_at` | TIMESTAMP | NULL | NULL | Timestamp Laravel |

**PK:** `id`. **FK:** `ukt_event_id` → `ukt_events.id` (RESTRICT). **Unique:** —. **Index:** `ukt_event_id`, `status`, `starts_at`, `ends_at`. **Catatan:** Hanya peserta terkonfirmasi yang dapat memulai; di luar jadwal akses ditolak backend.

### 5.10 `exam_attempts`

Attempt ujian teori peserta. | Penelusuran: REQ-UKT-03; F-12.

| Kolom | Tipe MySQL | Null | Default | Catatan |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED AUTO_INCREMENT | NOT NULL | — | PK |
| `exam_session_id` | BIGINT UNSIGNED | NOT NULL | — | FK → `exam_sessions.id`. ON DELETE RESTRICT |
| `ukt_registration_id` | BIGINT UNSIGNED | NOT NULL | — | FK → `ukt_registrations.id`. ON DELETE RESTRICT |
| `account_id` | BIGINT UNSIGNED | NOT NULL | — | FK → `accounts.id` (peserta). ON DELETE RESTRICT |
| `started_at` | DATETIME | NULL | NULL | Waktu mulai mengerjakan |
| `submitted_at` | DATETIME | NULL | NULL | Waktu submit (atau waktu habis → submit otomatis) |
| `status` | VARCHAR(30) | NOT NULL | `'scheduled'` | Enum: `scheduled`, `open`, `in_progress` (berlangsung), `submitted` (diserahkan), `graded` (dinilai), `completed` (selesai) |
| `idempotency_key` | VARCHAR(100) | NOT NULL | — | Kunci idempotensi submit (unik; submit berulang tidak menggandakan hasil) |
| `created_at` | TIMESTAMP | NULL | NULL | Timestamp Laravel |
| `updated_at` | TIMESTAMP | NULL | NULL | Timestamp Laravel |

**PK:** `id`. **FK:** `exam_session_id` → `exam_sessions.id` (RESTRICT), `ukt_registration_id` → `ukt_registrations.id` (RESTRICT), `account_id` → `accounts.id` (RESTRICT). **Unique:** `idempotency_key`. **Index:** `exam_session_id`, `ukt_registration_id`, `account_id`, `status`. **Catatan:** Autosave jawaban tersimpan di `exam_answers`; reload/gangguan jaringan tidak menghilangkan jawaban.

### 5.11 `exam_answers`

Jawaban peserta per soal (dengan snapshot soal). | Penelusuran: REQ-UKT-03; F-12.

| Kolom | Tipe MySQL | Null | Default | Catatan |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED AUTO_INCREMENT | NOT NULL | — | PK |
| `exam_attempt_id` | BIGINT UNSIGNED | NOT NULL | — | FK → `exam_attempts.id`. ON DELETE CASCADE |
| `question_id` | BIGINT UNSIGNED | NOT NULL | — | FK → `questions.id`. ON DELETE RESTRICT |
| `question_version` | INT UNSIGNED | NOT NULL | 1 | Versi soal saat attempt dibuat |
| `question_snapshot` | TEXT | NOT NULL | — | Snapshot teks soal + pilihan saat attempt dibuat (mengunci soal terhadap perubahan bank) |
| `answer_text` | TEXT | NULL | NULL | Jawaban esai (atau jawaban teks lainnya) |
| `selected_option_id` | BIGINT UNSIGNED | NULL | NULL | FK → `question_options.id` (pilihan yang dipilih). ON DELETE SET NULL |
| `score` | DECIMAL(5,2) | NULL | NULL | Nilai per jawaban (objektif otomatis; esai oleh reviewer berizin) |
| `scored_by` | BIGINT UNSIGNED | NULL | NULL | FK → `accounts.id` (penilai esai). ON DELETE SET NULL |
| `answered_at` | DATETIME | NULL | NULL | Waktu jawaban terakhir disimpan (autosave) |
| `created_at` | TIMESTAMP | NULL | NULL | Timestamp Laravel |
| `updated_at` | TIMESTAMP | NULL | NULL | Timestamp Laravel |

**PK:** `id`. **FK:** `exam_attempt_id` → `exam_attempts.id` (CASCADE), `question_id` → `questions.id` (RESTRICT), `selected_option_id` → `question_options.id` (SET NULL), `scored_by` → `accounts.id` (SET NULL). **Unique:** (`exam_attempt_id`, `question_id`) — autosave menimpa jawaban yang sama. **Index:** `exam_attempt_id`, `question_id`. **Catatan:** Jawaban/hasil ujian sebelum publikasi adalah data sangat terbatas (hanya pihak berwenang).

### 5.12 `practical_assessments`

Penilaian ujian praktik langsung. | Penelusuran: REQ-UKT-04; F-13.

| Kolom | Tipe MySQL | Null | Default | Catatan |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED AUTO_INCREMENT | NOT NULL | — | PK |
| `ukt_registration_id` | BIGINT UNSIGNED | NOT NULL | — | FK → `ukt_registrations.id`. ON DELETE RESTRICT |
| `ukt_event_id` | BIGINT UNSIGNED | NOT NULL | — | FK → `ukt_events.id`. ON DELETE RESTRICT |
| `examiner_account_id` | BIGINT UNSIGNED | NOT NULL | — | FK → `accounts.id` (penguji, permission `ukt.score.practical`). ON DELETE RESTRICT |
| `rubric_version` | VARCHAR(50) | NULL | NULL | Versi rubrik yang dipakai (struktur rubrik di `ukt_configurations.rubric_config`; isi menunggu U-008) |
| `assessment_date` | DATE | NOT NULL | — | Tanggal penilaian praktik |
| `score` | DECIMAL(5,2) | NULL | NULL | Nilai praktik (terpisah dari nilai teori) |
| `notes` | TEXT | NULL | NULL | Catatan penguji; bukti bila dibutuhkan menaut ke `file_assets` lewat catatan/relasi aplikasi (tidak ada kolom file di sini — lihat Catatan) |
| `status` | VARCHAR(30) | NOT NULL | `'draft'` | Enum: `draft`, `submitted` (diserahkan), `reviewed` (diperiksa penanggung jawab) |
| `created_at` | TIMESTAMP | NULL | NULL | Timestamp Laravel |
| `updated_at` | TIMESTAMP | NULL | NULL | Timestamp Laravel |

**PK:** `id`. **FK:** `ukt_registration_id` → `ukt_registrations.id` (RESTRICT), `ukt_event_id` → `ukt_events.id` (RESTRICT), `examiner_account_id` → `accounts.id` (RESTRICT). **Unique:** — (satu peserta dapat dinilai beberapa kategori/percobaan sesuai rubrik; bila organisasi memutuskan satu penilaian per peserta per event, tambahkan unique (`ukt_registration_id`, `examiner_account_id`) di implementasi). **Index:** `ukt_registration_id`, `ukt_event_id`, `examiner_account_id`, `assessment_date`. **Catatan:** Bila bukti praktik berupa file wajib dilampirkan, lampirkan lewat `file_assets` dengan relasi yang dicatat di `notes`/tabel lampiran pada implementasi — tidak ada kolom file yang dikarang di sini.

### 5.13 `ukt_results`

Hasil akhir UKT per pendaftaran (nama kanonik dari `exam_scores` / `ukt_results` di data-model §6). Nilai teori dan praktik disimpan terpisah. | Penelusuran: REQ-UKT-05; D-012, D-013; F-14.

| Kolom | Tipe MySQL | Null | Default | Catatan |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED AUTO_INCREMENT | NOT NULL | — | PK |
| `ukt_registration_id` | BIGINT UNSIGNED | NOT NULL | — | FK → `ukt_registrations.id`; UNIQUE (1:1). ON DELETE RESTRICT |
| `exam_attempt_id` | BIGINT UNSIGNED | NULL | NULL | FK → `exam_attempts.id` (attempt teori yang dinilai). ON DELETE SET NULL |
| `theory_score` | DECIMAL(5,2) | NULL | NULL | Nilai teori (objektif otomatis + esai manual) |
| `practical_score` | DECIMAL(5,2) | NULL | NULL | Nilai praktik (dari `practical_assessments`) |
| `final_score` | DECIMAL(5,2) | NULL | NULL | Nilai akhir, dihitung dari konfigurasi event (`ukt_configurations`); bukan hard-code |
| `result_status` | VARCHAR(30) | NOT NULL | `'pending'` | Enum: `pending` (menunggu), `passed` (lulus), `failed` (tidak lulus), `incomplete` (belum lengkap) |
| `review_status` | VARCHAR(30) | NOT NULL | `'pending_review'` | Enum: `pending_review` (nilai masuk), `reviewed` (diperiksa penanggung jawab), `returned_for_correction` (dikembalikan untuk koreksi) |
| `approval_status` | VARCHAR(30) | NOT NULL | `'pending'` | Enum: `pending`, `approved` (disahkan), `rejected` (ditolak) |
| `reviewer_account_id` | BIGINT UNSIGNED | NULL | NULL | FK → `accounts.id` (penanggung jawab UKT). ON DELETE SET NULL |
| `approver_account_id` | BIGINT UNSIGNED | NULL | NULL | FK → `accounts.id` (pejabat pengesah; nama/jabatan menunggu U-011). ON DELETE SET NULL |
| `reviewed_at` | DATETIME | NULL | NULL | Waktu pemeriksaan |
| `approved_at` | DATETIME | NULL | NULL | Waktu pengesahan/penolakan |
| `review_note` | TEXT | NULL | NULL | Catatan pemeriksaan/koreksi |
| `approval_note` | TEXT | NULL | NULL | Alasan pengesahan/penolakan |
| `published_at` | DATETIME | NULL | NULL | Waktu hasil diterbitkan (hanya setelah disahkan) |
| `created_at` | TIMESTAMP | NULL | NULL | Timestamp Laravel |
| `updated_at` | TIMESTAMP | NULL | NULL | Timestamp Laravel |

**PK:** `id`. **FK:** `ukt_registration_id` → `ukt_registrations.id` (RESTRICT), `exam_attempt_id` → `exam_attempts.id` (SET NULL), `reviewer_account_id`/`approver_account_id` → `accounts.id` (SET NULL). **Unique:** `ukt_registration_id`. **Index:** `exam_attempt_id`, `result_status`, `approval_status`, `published_at`. **Catatan:** Tingkatan berubah hanya setelah `approval_status = approved`, dalam satu transaksi bersama penambahan `rank_histories` dan penerbitan sertifikat (D-013). Koreksi setelah pengesahan butuh permission khusus + alasan; jejak awal tetap ada.

### 5.14 `exam_scores`

Skor teori per attempt ujian (objektif otomatis + esai manual). Berbeda dari `ukt_results` (hasil akhir per pendaftaran). | Penelusuran: REQ-UKT-03; F-13; API-CONTRACTS §9 (U31).

| Kolom | Tipe MySQL | Null | Default | Catatan |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED AUTO_INCREMENT | NOT NULL | — | PK |
| `exam_attempt_id` | BIGINT UNSIGNED | NOT NULL | — | FK → `exam_attempts.id`; UNIQUE (1 attempt = 1 skor teori). ON DELETE RESTRICT |
| `ukt_result_id` | BIGINT UNSIGNED | NULL | NULL | FK → `ukt_results.id` (hasil akhir yang memakai skor ini). ON DELETE SET NULL |
| `objective_score` | DECIMAL(5,2) | NULL | NULL | Nilai soal objektif (dihitung otomatis, deterministik) |
| `essay_score` | DECIMAL(5,2) | NULL | NULL | Nilai esai (penilaian manual) |
| `total_score` | DECIMAL(5,2) | NULL | NULL | Nilai teori total per attempt |
| `status` | VARCHAR(30) | NOT NULL | `'pending'` | Enum: `pending` (menunggu penilaian), `scored` (sudah dinilai) |
| `scored_by` | BIGINT UNSIGNED | NULL | NULL | FK → `accounts.id` (penilai esai). ON DELETE SET NULL |
| `created_at` | TIMESTAMP | NULL | NULL | Timestamp Laravel |
| `updated_at` | TIMESTAMP | NULL | NULL | Timestamp Laravel |

**PK:** `id`. **FK:** `exam_attempt_id` → `exam_attempts.id` (RESTRICT), `ukt_result_id` → `ukt_results.id` (SET NULL), `scored_by` → `accounts.id` (SET NULL). **Unique:** `exam_attempt_id`. **Index:** `ukt_result_id`, `status`. **Catatan:** Submit ulang dengan `Idempotency-Key` yang sama tidak membuat baris ganda (API-CONTRACTS §4.2). Nilai teori di `ukt_results.theory_score` disalin dari `total_score` di sini saat pengesahan, bukan dihitung ulang.

---

## 6. Notifikasi, audit, bantuan, pengaturan, dan file

### 6.1 `notifications`

Notifikasi in-app. | Penelusuran: REQ-REPORT-03; F-16; U-013.

| Kolom | Tipe MySQL | Null | Default | Catatan |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED AUTO_INCREMENT | NOT NULL | — | PK |
| `recipient_account_id` | BIGINT UNSIGNED | NOT NULL | — | FK → `accounts.id` (penerima). ON DELETE CASCADE |
| `type` | VARCHAR(50) | NOT NULL | — | Tipe notifikasi, mis. `material_new`, `activity_new`, `ukt_schedule`, `payment_status`, `exam_schedule`, `ukt_result`, `verification` |
| `title` | VARCHAR(255) | NOT NULL | — | Judul notifikasi |
| `body` | TEXT | NULL | NULL | Isi/pesan notifikasi |
| `related_type` | VARCHAR(100) | NULL | NULL | Tipe entitas terkait (polimorfik; bukan FK), mis. `ukt_events`, `payments`, `achievements` |
| `related_id` | BIGINT UNSIGNED | NULL | NULL | ID entitas terkait (polimorfik; bukan FK) |
| `read_at` | DATETIME | NULL | NULL | Waktu dibaca; NULL = belum dibaca |
| `created_at` | TIMESTAMP | NULL | NULL | Timestamp Laravel |
| `updated_at` | TIMESTAMP | NULL | NULL | Timestamp Laravel |

**PK:** `id`. **FK:** `recipient_account_id` → `accounts.id` (CASCADE). **Unique:** —. **Index:** `recipient_account_id`, `type`, `read_at`, `created_at`, (`related_type`, `related_id`). **Catatan:** Notifikasi in-app adalah rancangan dasar; kanal eksternal (email/WhatsApp/SMS) menunggu U-013 dan provider.

### 6.2 `audit_logs`

Log audit tindakan sensitif. | Penelusuran: REQ-OPS-03, REQ-AUTH-08; SECURITY-PRIVACY §7.

| Kolom | Tipe MySQL | Null | Default | Catatan |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED AUTO_INCREMENT | NOT NULL | — | PK |
| `actor_account_id` | BIGINT UNSIGNED | NULL | NULL | FK → `accounts.id` (aktor; NULL bila aksi sistem). ON DELETE SET NULL |
| `action` | VARCHAR(100) | NOT NULL | — | Aksi, mis. `account.create`, `account.status.change`, `nbdts.allocate`, `level.change`, `permission.grant`, `payment.verify`, `ukt.approve`, `certificate.issue`, `export.sensitive` |
| `entity_type` | VARCHAR(100) | NOT NULL | — | Tipe entitas yang diubah (polimorfik; bukan FK), mis. `accounts`, `members`, `ukt_results` |
| `entity_id` | BIGINT UNSIGNED | NULL | NULL | ID entitas (polimorfik; bukan FK) |
| `before_summary` | JSON | NULL | NULL | Ringkasan before yang aman dan minimal (bukan salinan dokumen lengkap) |
| `after_summary` | JSON | NULL | NULL | Ringkasan after yang aman dan minimal |
| `reason` | TEXT | NULL | NULL | Alasan tindakan (wajib untuk tindakan sensitif di aplikasi) |
| `ip_address` | VARCHAR(45) | NULL | NULL | IP aktor bila diperlukan |
| `user_agent` | VARCHAR(255) | NULL | NULL | User-Agent bila diperlukan |
| `created_at` | TIMESTAMP | NULL | NULL | Waktu tindakan (tidak ada `updated_at` — log audit tidak diubah) |

**PK:** `id`. **FK:** `actor_account_id` → `accounts.id` (SET NULL). **Unique:** —. **Index:** `actor_account_id`, `action`, (`entity_type`, `entity_id`), `created_at`. **Catatan:** Jangan mencatat password, token, data pribadi lengkap, atau bukti transaksi di log. Akses audit log dibatasi (permission `audit.view`); log tidak boleh diubah/dihapus oleh pengguna biasa. Yang diaudit: perubahan NBDTS/status akun, tingkatan, izin, cabang, pembayaran, nilai, pengesahan UKT, sertifikat, dan ekspor data sensitif.

### 6.3 `support_tickets`

Tiket pusat bantuan (rekomendasi; menunggu persetujuan scope). | Penelusuran: REQ-REPORT-05 (rekomendasi); PROJECT_DECISIONS §C.

| Kolom | Tipe MySQL | Null | Default | Catatan |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED AUTO_INCREMENT | NOT NULL | — | PK |
| `requester_account_id` | BIGINT UNSIGNED | NOT NULL | — | FK → `accounts.id` (pemohon). ON DELETE RESTRICT |
| `category` | VARCHAR(50) | NOT NULL | — | Kategori, mis. `akun`, `data`, `pembayaran`, `teknis` |
| `title` | VARCHAR(255) | NOT NULL | — | Judul tiket |
| `description` | TEXT | NOT NULL | — | Deskripsi kendala |
| `status` | VARCHAR(30) | NOT NULL | `'new'` | Enum: `new` (baru), `in_progress` (ditangani), `resolved` (selesai) |
| `assigned_to` | BIGINT UNSIGNED | NULL | NULL | FK → `accounts.id` (penangan; Admin). ON DELETE SET NULL |
| `response` | TEXT | NULL | NULL | Tanggapan/penyelesaian terakhir (riwayat tanggapan lengkap dicatat di aplikasi/audit bila diperlukan) |
| `created_at` | TIMESTAMP | NULL | NULL | Timestamp Laravel |
| `updated_at` | TIMESTAMP | NULL | NULL | Timestamp Laravel |
| `deleted_at` | TIMESTAMP | NULL | NULL | Soft delete |

**PK:** `id`. **FK:** `requester_account_id` → `accounts.id` (RESTRICT), `assigned_to` → `accounts.id` (SET NULL). **Unique:** —. **Index:** `requester_account_id`, `status`, `category`, `created_at`. **Catatan:** Pusat bantuan adalah rekomendasi (PROJECT_DECISIONS §C) — tabel dirancang agar dapat diaktifkan tanpa perubahan skema bila scope disetujui.

### 6.4 `system_settings`

Pengaturan sistem key/value dengan allowlist ketat; secret dipisah dan tidak masuk export/log. | Penelusuran: REQ-OPS-01; data-model §7.

| Kolom | Tipe MySQL | Null | Default | Catatan |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED AUTO_INCREMENT | NOT NULL | — | PK |
| `setting_key` | VARCHAR(100) | NOT NULL | — | Kunci unik pengaturan (allowlist ketat; hanya kunci yang disetujui yang boleh ditulis) |
| `setting_value` | TEXT | NULL | NULL | Nilai pengaturan (teks; ditafsirkan sesuai `value_type`) |
| `value_type` | VARCHAR(30) | NOT NULL | `'string'` | Enum: `string`, `integer`, `decimal`, `boolean`, `json` |
| `is_secret` | TINYINT(1) | NOT NULL | 0 | 1 = nilai rahasia (tidak boleh masuk export/log/API; disimpan terenkripsi/di environment bila memungkinkan) |
| `created_at` | TIMESTAMP | NULL | NULL | Timestamp Laravel |
| `updated_at` | TIMESTAMP | NULL | NULL | Timestamp Laravel |

**PK:** `id`. **FK:** —. **Unique:** `setting_key`. **Index:** `is_secret`. **Catatan:** Nama kolom `setting_key`/`setting_value` menggantikan `key`/`value` di data-model §7 (kata kunci SQL). Secret produksi (API key, kredensial) disimpan di environment/secret manager, bukan di tabel ini bila memungkinkan (SECURITY-PRIVACY §8). Pengaturan yang nilainya belum diputuskan (ambang penguncian akun N-006, kebijakan password N-008, dsb.) disimpan di sini sebagai konfigurasi setelah diputuskan — tanpa nilai default yang mengikat di dokumen ini.

### 6.5 `file_assets`

Metadata file terpusat untuk semua upload. | Penelusuran: data-model §4, §7; SECURITY-PRIVACY §5.

| Kolom | Tipe MySQL | Null | Default | Catatan |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED AUTO_INCREMENT | NOT NULL | — | PK |
| `storage_key` | VARCHAR(255) | NOT NULL | — | Kunci storage acak dan unik (bukan nama file upload asli sebagai path tepercaya) |
| `original_name` | VARCHAR(255) | NULL | NULL | Nama file asli (untuk tampilan/unduhan) |
| `mime_type` | VARCHAR(100) | NULL | NULL | MIME hasil validasi isi file (bukan MIME dari browser saja) |
| `size_bytes` | BIGINT UNSIGNED | NULL | NULL | Ukuran file dalam byte |
| `checksum` | VARCHAR(128) | NULL | NULL | Checksum file (integritas/duplikasi) |
| `visibility` | VARCHAR(30) | NOT NULL | `'private'` | Enum: `public` (dapat diakses publik), `private` (hanya lewat endpoint terotorisasi/URL sementara yang tidak dapat ditebak) |
| `uploaded_by` | BIGINT UNSIGNED | NULL | NULL | FK → `accounts.id` (pengunggah). ON DELETE SET NULL |
| `created_at` | TIMESTAMP | NULL | NULL | Timestamp Laravel |
| `updated_at` | TIMESTAMP | NULL | NULL | Timestamp Laravel |
| `deleted_at` | TIMESTAMP | NULL | NULL | Soft delete (file fisik dihapus mengikuti kebijakan retensi U-020) |

**PK:** `id`. **FK:** `uploaded_by` → `accounts.id` (SET NULL). **Unique:** `storage_key`. **Index:** `visibility`, `mime_type`, `uploaded_by`. **Catatan:** File privat disimpan di luar web root publik. Validasi jenis/ukuran/isi file di backend. Tabel ini dirujuk oleh `material_attachments`, `gallery_items`, `achievement_files`, `certificates`, `journals`, dan `payments` (bukti).

---

## 7. Tabel infrastruktur (Laravel & operasi)

### 7.1 `jobs`

Antrean pekerjaan Laravel (ekspor besar, notifikasi terjadwal — bila dipakai). Struktur bawaan Laravel. | Penelusuran: REQ-REPORT-04; API-CONTRACTS §2.3.

| Kolom | Tipe MySQL | Null | Default | Catatan |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED AUTO_INCREMENT | NOT NULL | — | PK |
| `queue` | VARCHAR(255) | NOT NULL | — | Nama antrean |
| `payload` | LONGTEXT | NOT NULL | — | Payload job (JSON) |
| `attempts` | TINYINT UNSIGNED | NOT NULL | 0 | Jumlah percobaan |
| `reserved_at` | INT UNSIGNED | NULL | NULL | Timestamp Unix saat job diambil worker |
| `available_at` | INT UNSIGNED | NOT NULL | — | Timestamp Unix saat job tersedia |
| `created_at` | INT UNSIGNED | NOT NULL | — | Timestamp Unix pembuatan |

**PK:** `id`. **FK:** —. **Unique:** —. **Index:** `queue`, `available_at`. **Catatan:** Driver queue mengikuti U-015 (lingkungan/hosting).

### 7.2 `failed_jobs`

Job yang gagal setelah semua percobaan (bawaan Laravel). | Penelusuran: REQ-OPS-03.

| Kolom | Tipe MySQL | Null | Default | Catatan |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED AUTO_INCREMENT | NOT NULL | — | PK |
| `uuid` | VARCHAR(255) | NOT NULL | — | UUID job; UNIQUE |
| `connection` | TEXT | NOT NULL | — | Nama koneksi queue |
| `queue` | TEXT | NOT NULL | — | Nama antrean |
| `payload` | LONGTEXT | NOT NULL | — | Payload job |
| `exception` | LONGTEXT | NOT NULL | — | Jejak exception |
| `failed_at` | TIMESTAMP | NOT NULL | CURRENT_TIMESTAMP | Waktu kegagalan |

**PK:** `id`. **FK:** —. **Unique:** `uuid`. **Index:** —.

### 7.3 `notification_templates`

Template judul/pesan notifikasi yang dikelola Admin. | Penelusuran: REQ-REPORT-03; U-013.

| Kolom | Tipe MySQL | Null | Default | Catatan |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED AUTO_INCREMENT | NOT NULL | — | PK |
| `template_key` | VARCHAR(100) | NOT NULL | — | Kunci template; UNIQUE |
| `title` | VARCHAR(255) | NOT NULL | — | Judul template |
| `body` | TEXT | NOT NULL | — | Isi template (placeholder diganti saat kirim) |
| `created_at` | TIMESTAMP | NULL | NULL | Timestamp Laravel |
| `updated_at` | TIMESTAMP | NULL | NULL | Timestamp Laravel |

**PK:** `id`. **FK:** —. **Unique:** `template_key`. **Index:** —. **Catatan:** Hanya untuk notifikasi in-app pada rilis awal (U-013).

### 7.4 `backups`

Catatan metadata backup database + file privat (bukan isi backup itu sendiri). | Penelusuran: REQ-OPS-03; U-015; R-014.

| Kolom | Tipe MySQL | Null | Default | Catatan |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED AUTO_INCREMENT | NOT NULL | — | PK |
| `created_by` | BIGINT UNSIGNED | NULL | NULL | FK → `accounts.id`. ON DELETE SET NULL |
| `scope` | VARCHAR(50) | NOT NULL | — | Enum: `database`, `files`, `full` |
| `version` | VARCHAR(50) | NULL | NULL | Versi/label backup |
| `size_bytes` | BIGINT UNSIGNED | NULL | NULL | Ukuran backup (byte) |
| `status` | VARCHAR(30) | NOT NULL | `'completed'` | Enum: `running`, `completed`, `failed`, `verified` |
| `verified_at` | DATETIME | NULL | NULL | Waktu restore diuji (uji pemulihan berkala) |
| `created_at` | TIMESTAMP | NULL | NULL | Timestamp Laravel |

**PK:** `id`. **FK:** `created_by` → `accounts.id` (SET NULL). **Unique:** —. **Index:** `status`, `created_at`. **Catatan:** File backup disimpan di luar database dan di luar web root; RPO/RTO menunggu U-015 (tanpa angka).

### 7.5 `idempotency_keys`

Penyimpanan kunci idempotency + hasil operasi (submit ujian, submit pembayaran). Dipakai bersama kolom `exam_attempts.idempotency_key` (kolom itu untuk pencarian cepat per attempt; tabel ini menyimpan hasil operasi agar retry mengembalikan hasil yang sama). | Penelusuran: API-CONTRACTS §4.2.

| Kolom | Tipe MySQL | Null | Default | Catatan |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED AUTO_INCREMENT | NOT NULL | — | PK |
| `idempotency_key` | VARCHAR(255) | NOT NULL | — | Kunci dari header `Idempotency-Key`; UNIQUE |
| `account_id` | BIGINT UNSIGNED | NULL | NULL | FK → `accounts.id` (pemilik operasi). ON DELETE SET NULL |
| `operation` | VARCHAR(100) | NOT NULL | — | Nama operasi (mis. `exam.submit`, `payment.submit`) |
| `response_body` | TEXT | NULL | NULL | Hasil operasi yang dikembalikan saat retry (JSON) |
| `expires_at` | DATETIME | NULL | NULL | Kunci kedaluwarsa setelah ini (dibersihkan berkala) |
| `created_at` | TIMESTAMP | NULL | NULL | Timestamp Laravel |

**PK:** `id`. **FK:** `account_id` → `accounts.id` (SET NULL). **Unique:** `idempotency_key`. **Index:** `account_id`, `expires_at`. **Catatan:** `response_body` tidak boleh berisi secret atau data pribadi lengkap.

---

## 8. Ringkasan penelusuran per kelompok tabel

| Kelompok | Tabel | REQ / sumber utama |
|---|---|---|
| Identitas, akun, NBDTS | `accounts`, `members`, `member_levels`, `rank_histories`, `permissions`, `level_permissions`, `account_permissions`, `nbdts_allocations`, `nbdts_counters`, `password_resets`, `sessions` | REQ-AUTH-01 s.d. 08; REQ-MEMBER-01 s.d. 08; REQ-OPS-02; D-002, D-003, D-005, D-013, D-016 |
| Cabang & latihan | `branches`, `branch_memberships`, `training_sessions`, `attendance_records`, `member_evaluations` | REQ-BRANCH-01 s.d. 08; D-009; U-004, U-012 |
| Konten, kegiatan, galeri | `material_categories`, `materials`, `material_attachments`, `material_progress`, `activity_categories`, `activities`, `activity_registrations`, `activity_attendance`, `gallery_albums`, `gallery_items`, `announcements` | REQ-CONTENT-01 s.d. 06; U-018; SITEMAP A-10 |
| Prestasi, sertifikat, jurnal | `achievements`, `achievement_files`, `certificates`, `journals`, `journal_authors` | REQ-ACH-01 s.d. 06; REQ-JOURNAL-01, 02; D-018, D-019; U-017 |
| UKT, pembayaran, ujian | `ukt_events`, `ukt_configurations`, `ukt_event_assignments`, `ukt_registrations`, `payments`, `question_banks`, `questions`, `question_options`, `exam_sessions`, `exam_attempts`, `exam_answers`, `practical_assessments`, `exam_scores`, `ukt_results` | REQ-UKT-01 s.d. 10; REQ-PAY-01 s.d. 03; D-010 s.d. D-013; U-005 s.d. U-011, U-014; N-003 s.d. N-005, N-011 |
| Infrastruktur (Laravel & operasi) | `jobs`, `failed_jobs`, `notification_templates`, `backups`, `idempotency_keys` | REQ-OPS-03; REQ-REPORT-03, 04; U-013, U-015; API-CONTRACTS §4.2 |
| Notifikasi, audit, bantuan, pengaturan, file | `notifications`, `audit_logs`, `support_tickets`, `system_settings`, `file_assets` | REQ-REPORT-03, 05; REQ-OPS-01, 03; U-013, U-020 |

**Jumlah tabel: 56.** Daftar lengkap beserta diagram dan lifecycle ada di `ERD.md` §2–§7. Urutan pembuatan migration mengikuti dependensi (identitas → permission → cabang → konten → prestasi/jurnal → UKT → operasi) di `MIGRATION-PLAN.md`.
