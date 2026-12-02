# Migration Plan — PIMPDA 145 Kabupaten Serang

Tanggal: 2026-12-02 (Asia/Jakarta)
Tahap: 02 — Arsitektur Teknis, Database, dan API
Status dokumen: Draft Tahap 02 — Menunggu Review pemilik proyek
Stack: PHP 8.2 + Laravel + MySQL (D-020, disetujui 2026-12-02)

Sumber kebenaran (urutan sesuai `AGENTS.md` §2):
1. `PROJECT_DECISIONS.md` (D-001 s.d. D-020 disetujui; U-001 s.d. U-020 belum diputuskan, kecuali U-003 yang kini D-020).
2. `DEVELOPMENT-ROADMAP.md` Tahap 02.
3. `docs/product/PRODUCT-REQUIREMENTS.md`, `SITEMAP.md`, `USER-FLOWS.md`, `PERMISSION-MATRIX.md`, `OPEN-DECISIONS.md`, `PRIORITIZED-BACKLOG.md`.
4. `.agents/skills/pimpda145-development/references/feature-spec.md`, `data-model.md`, `workflows-and-acceptance.md`, `SECURITY-PRIVACY.md`.
5. `docs/architecture/API-CONTRACTS.md`, `ERD.md`, `DATABASE-DICTIONARY.md` (pendamping Tahap 02).

> **Dokumen ini hanya rencana.** Tidak ada file migration PHP/SQL yang dibuat di sini dan tidak ada migration yang dijalankan. Migration aplikasi dibuat pada Tahap 04 **setelah** pemilik proyek menyetujui rancangan Tahap 02 (gerbang tahap; `AGENTS.md` §8). Proyek ini greenfield — tidak ada database atau data lama yang dimigrasikan (PROJECT_DECISIONS §D.1).

---

## 1. Prinsip

1. **Migration Laravel berversi.** Setiap perubahan skema adalah satu file migration dengan timestamp (`YYYY_MM_DD_HHMMSS_nama_perubahan.php`) di `database/migrations/`. Urutan eksekusi mengikuti timestamp; jangan mengedit migration yang sudah dijalankan di environment bersama — buat migration baru.
2. **Satu migration per tabel/perubahan.** Satu file = satu tabel baru, atau satu perubahan terfokus pada satu tabel (tambah kolom, tambah index, tambah constraint). Jangan menggabungkan banyak tabel yang tidak terkait dalam satu file — agar kegagalan terlokalisasi dan rollback per tahap jelas (§5).
3. **Down/rollback aman dan non-destruktif.** Setiap migration wajib memiliki method `down()` yang mengembalikan skema ke keadaan sebelumnya **tanpa menghapus data** bila memungkinkan (mis. `dropColumn` hanya untuk kolom yang baru ditambahkan migration itu dan belum berisi data produksi; `dropTable` hanya untuk tabel yang baru dibuat migration itu dan masih kosong). Prinsip: `down()` boleh menghapus struktur yang dibuat `up()`, tetapi tidak boleh menghapus data yang berasal dari luar migration itu.
4. **Jangan andalkan rollback destruktif di produksi.** Rollback di produksi **bukan** rencana pemulihan utama. Rencana pemulihan utama adalah **forward-fix** (migration perbaikan baru) + restore dari backup (§6). `php artisan migrate:rollback` di produksi hanya dilakukan bila sudah diuji di staging, ada backup baru, dan disetujui — dan tidak pernah memakai `--force` tanpa persetujuan eksplisit.
5. **Uji di DB baru + staging sebelum produksi** (§6). Setiap migration harus lolos: (a) `migrate:fresh` di database kosong, (b) `migrate` + `migrate:rollback` + `migrate` ulang di database test, (c) `migrate` di salinan staging. Baru setelah itu dijadwalkan ke produksi dengan backup.
6. **Foreign key selalu didefinisikan.** Semua relasi memakai FK dengan aksi `onDelete` yang eksplisit dan aman (umumnya `restrict` untuk data historis; `cascade` hanya bila sudah diputuskan per tabel — lihat §3 dan DATABASE-DICTIONARY). Tanpa FK, integritas hanya dijaga aplikasi dan itu tidak cukup (`AGENTS.md` §6).
7. **Unique constraint di database, bukan hanya validasi aplikasi.** NBDTS, kode cabang, kode event, permission key, level code, dan pasangan unik (mis. `level_permissions(level_id, permission_id)`) ditegakkan oleh database.
8. **Soft delete/arsip untuk data historis.** Tabel yang menyimpan histori (anggota, afiliasi, prestasi, sertifikat, hasil UKT, rank_histories) memakai status/arsip atau `deleted_at` (soft delete) — bukan hard delete. Kebijakan retensi/penghapusan data pribadi menunggu U-020; sampai ada kebijakan, tidak ada penghapusan data pribadi.
9. **Tidak ada secret/kredensial di migration atau seeder.** Kredensial admin awal dan secret hanya via `.env`/CLI (§4.3). Tidak ada password, token, atau API key di file migration/seeder.
10. **Nilai uang memakai `decimal`, bukan float.** Semua kolom nominal (`fee`, `amount`) memakai `decimal(15,2)` (atau integer minor unit — diputuskan final di DATABASE-DICTIONARY; yang penting konsisten dan bukan float).

---

## 2. Urutan dependency migration

Urutan mengikuti dependensi foreign key: tabel yang dirujuk harus dibuat sebelum tabel yang merujuk. Setiap tahap berakhir dengan checkpoint: migration tahap tersebut harus lolos `migrate:fresh` + `migrate:rollback` + `migrate` ulang di database test sebelum tahap berikutnya dimulai.

### Tahap 1 — Fondasi (identitas, klasifikasi, permission, pengaturan)

Tidak ada dependensi eksternal. Semua tabel lain bergantung pada tahap ini.

| # | Migration (nama deskriptif) | Tabel | Dependensi FK | Keterangan |
|---|---|---|---|---|
| 1.1 | `create_member_levels_table` | `member_levels` | — | 15 klasifikasi (D-005); `code` unique; `ordinal`; `melati_count`; metadata visual (placeholder Pendekar, U-002) |
| 1.2 | `create_permissions_table` | `permissions` | — | Kunci permission §2.3 API-CONTRACTS; `key` unique |
| 1.3 | `create_accounts_table` | `accounts` | — | `nbdts` unique + immutable; `password_hash`; `account_status` (menunggu aktivasi/aktif/ditangguhkan/nonaktif/terkunci); `last_login_at`, `password_changed_at` |
| 1.4a | `create_nbdts_counters_table` | `nbdts_counters` | — | Tabel counter satu baris (`id = 1`, `next_number`); dibaca dengan `SELECT ... FOR UPDATE` saat alokasi agar nomor urut tidak ganda (ERD §5; D-002/D-003) |
| 1.4b | `create_nbdts_allocations_table` | `nbdts_allocations` | `nbdts_counters.id` (logis, tanpa FK — counter satu baris) | Jejak alokasi NBDTS (`nbdts` unique, `account_id`, `status` reserved/allocated, `allocated_at`); nomor yang sudah commit tidak pernah dipakai ulang |
| 1.5 | `create_members_table` | `members` | `accounts.id` (unique FK), `member_levels.id` (`current_level_id`) | Profil anggota; `account_id` unique (1 akun = 1 anggota) |
| 1.6 | `create_level_permissions_table` | `level_permissions` | `member_levels.id`, `permissions.id` | Unique `(level_id, permission_id)`; kolom allow/deny |
| 1.7 | `create_account_permissions_table` | `account_permissions` | `accounts.id`, `permissions.id`, `accounts.id` (`granted_by`) | Pengecualian per akun: grant/revoke, alasan, pemberi izin, `expires_at` opsional |
| 1.8 | `create_rank_histories_table` | `rank_histories` | `members.id`, `member_levels.id` (`from/to`), `accounts.id` (`approved_by_account_id`); `ukt_event_id` ditambah di Tahap 4 (migration terpisah, lihat 4.8) | Append-only; tanpa endpoint update/delete |
| 1.9 | `create_system_settings_table` | `system_settings` | — | Key/value dengan allowlist ketat; **secret tidak disimpan di sini** (secret hanya via environment) |
| 1.10 | `create_sessions_table` (bawaan Laravel) | `sessions` | — | Session database driver (bila dipakai); payload terenkripsi sesuai konfigurasi Laravel |
| 1.11 | `create_password_reset_tokens_table` (bawaan Laravel) | `password_reset_tokens` | — | Token reset disimpan dalam bentuk hash; satu kali pakai + kedaluwarsa |
| 1.12 | `create_jobs_table` + `create_failed_jobs_table` (bawaan Laravel) | `jobs`, `failed_jobs` | — | Queue untuk ekspor besar & notifikasi terjadwal (bila dipakai) |

**Checkpoint Tahap 1:** `migrate:fresh` berhasil; seeder master (§4) berjalan; login NBDTS + alokasi atomik teruji (tes konkurensi, workflows §1).

### Tahap 2 — Cabang & konten

Bergantung pada Tahap 1 (`accounts`, `members`, `member_levels`).

| # | Migration | Tabel | Dependensi FK | Keterangan |
|---|---|---|---|---|
| 2.1 | `create_branches_table` | `branches` | `accounts.id` (`created_by`) | `branch_code` unique; status aktif/nonaktif/arsip; `public_visibility` |
| 2.2 | `create_branch_memberships_table` | `branch_memberships` | `branches.id`, `members.id`, `accounts.id` (`recorded_by`) | Afiliasi + histori; `start_date`, `end_date` nullable, `status`; unique partial afiliasi aktif mengikuti U-012 (default sementara: satu afiliasi aktif — ditegakkan via unique index kondisional/aplikasi + validasi, lihat DATABASE-DICTIONARY) |
| 2.3 | `create_training_sessions_table` | `training_sessions` | `branches.id`, `accounts.id` (`created_by`) | Jadwal/sesi latihan; `start_at`, `end_at`, `venue`, `status` |
| 2.4 | `create_attendance_records_table` | `attendance_records` | `training_sessions.id`, `members.id`, `accounts.id` (`recorded_by`) | Unique `(training_session_id, member_id)` untuk mencegah absensi ganda; koreksi via revisi tercatat |
| 2.5 | `create_member_evaluations_table` | `member_evaluations` | `members.id`, `branches.id`, `accounts.id` (`evaluator_id`) | Evaluasi + `visibility` (sensitif/umum); tindak lanjut |
| 2.6 | `create_material_categories_table` | `material_categories` | — | Kategori materi |
| 2.7 | `create_materials_table` | `materials` | `material_categories.id`, `accounts.id` (`created_by`, `updated_by`) | Materi + `audience` (target tingkatan) + status publikasi + `publish_at`/`expires_at` |
| 2.8 | `create_material_attachments_table` | `material_attachments` | `materials.id`, `accounts.id` (`uploaded_by`) | Lampiran: storage key acak, MIME hasil validasi, ukuran, checksum |
| 2.9 | `create_activity_categories_table` | `activity_categories` | — | Kategori kegiatan |
| 2.10 | `create_activities_table` | `activities` | `activity_categories.id`, `accounts.id` (`created_by`) | Kegiatan + periode pendaftaran, kuota opsional, `registration_enabled` (U-018) |
| 2.11 | `create_activity_registrations_table` | `activity_registrations` | `activities.id`, `members.id` | Pendaftaran kegiatan non-UKT; unique `(activity_id, member_id)` |
| 2.12 | `create_announcements_table` | `announcements` | `accounts.id` (`created_by`) | Pengumuman + status publikasi + jadwal |
| 2.13 | `create_gallery_albums_table` | `gallery_albums` | `activities.id` (nullable), `accounts.id` (`created_by`) | Album galeri; tautan ke kegiatan opsional |
| 2.14 | `create_gallery_items_table` | `gallery_items` | `gallery_albums.id`, `accounts.id` (`uploaded_by`) | Item media + `alt_text` (wajib) |
| 2.15 | `create_file_assets_table` | `file_assets` | `accounts.id` (`uploaded_by`) | Metadata file terpusat (opsional, bila dipakai): storage key, MIME, ukuran, checksum, visibility public/private |
| 2.16 | `create_material_progress_table` | `material_progress` | `materials.id`, `accounts.id` | Penanda materi dibuka/dipelajari per akun (ERD §2; REQ-CONTENT-06) |
| 2.17 | `create_activity_attendance_table` | `activity_attendance` | `activities.id`, `members.id`, `accounts.id` (`recorded_by`) | Kehadiran kegiatan; unique `(activity_id, member_id)` |

**Checkpoint Tahap 2:** modul cabang + konten dapat dibuat/dibaca sesuai permission; file privat tidak dapat diakses lewat URL publik.

### Tahap 3 — Prestasi, sertifikat, jurnal

Bergantung pada Tahap 1 (`members`, `accounts`).

| # | Migration | Tabel | Dependensi FK | Keterangan |
|---|---|---|---|---|
| 3.1 | `create_achievements_table` | `achievements` | `members.id`, `accounts.id` (`reviewed_by`) | Prestasi: `participation_type` (Prestasi/Pemasalan), `review_status`, `review_note`, `submitted_at`, `reviewed_at` |
| 3.2 | `create_achievement_files_table` | `achievement_files` | `achievements.id`, `accounts.id` (`uploaded_by`) | Bukti prestasi (storage privat) |
| 3.3 | `create_certificates_table` | `certificates` | `members.id`, `accounts.id` (`verified_by`), `ukt_events.id` (nullable — ditambah di Tahap 4, lihat 4.9, bila sertifikat terkait event UKT) | Sertifikat: jenis, judul, penerbit, tanggal terbit, `certificate_number` nullable, `verification_status`, token verifikasi opsional (U-017) |
| 3.4 | `create_journals_table` | `journals` | `accounts.id` (`author`/`reviewer`) | Jurnal: judul, kategori, abstrak, dokumen, referensi, `review_status`, tanggal publikasi |
| 3.5 | `create_journal_authors_table` | `journal_authors` | `journals.id`, `accounts.id` (`author_account_id`) | Penulis tambahan jurnal (multi-penulis, data-model §5); `author_order` |

**Checkpoint Tahap 3:** pengajuan prestasi → review Admin → status tercatat; pengirim tidak dapat menyetujui sendiri (diuji di Tahap 07/10).

### Tahap 4 — UKT, pembayaran, ujian

Bergantung pada Tahap 1–3 (`members`, `accounts`, `branches`, `certificates` untuk 4.9).

| # | Migration | Tabel | Dependensi FK | Keterangan |
|---|---|---|---|---|
| 4.1 | `create_ukt_events_table` | `ukt_events` | `branches.id` (nullable, untuk UKT Cabang), `accounts.id` (`created_by`) | Event UKT: `event_code` unique, `event_type` (Pimda/Cabang), jadwal, periode pendaftaran, `fee` (decimal, konfigurasi — U-009), `quota` (opsional — U-010), `eligibility_config` (JSON), `scoring_config` (JSON — bobot/ambang, U-006), `event_status` |
| 4.1b | `create_ukt_configurations_table` | `ukt_configurations` | `ukt_events.id` (1:1) | Konfigurasi per event: bobot, ambang lulus, remedial, durasi/jumlah soal, rubrik — semua nullable tanpa nilai default yang mengikat (U-006 s.d. U-008, U-010) |
| 4.1c | `create_ukt_event_assignments_table` | `ukt_event_assignments` | `ukt_events.id`, `accounts.id` (`account_id`, `assigned_by`) | Penugasan peran fungsional UKT per event (penguji/reviewer/pejabat) via permission teknis; tanpa nama/jabatan karangan (U-011, N-003) |
| 4.2 | `create_ukt_registrations_table` | `ukt_registrations` | `ukt_events.id`, `members.id` | Unique `(ukt_event_id, member_id)` untuk pendaftaran aktif (mencegah ganda); `registration_status`; `eligibility_snapshot` (JSON); `participant_number` |
| 4.3 | `create_payments_table` | `payments` | `ukt_registrations.id`, `accounts.id` (`reviewed_by`) | Pembayaran manual: `amount` decimal, `method`, `payer_name`, `transfer_reference`, `proof_storage_key`, `payment_status`, `reviewed_at`, `rejection_reason`, `verified_transaction_reference` |
| 4.4 | `create_question_banks_table` | `question_banks` | `accounts.id` (`created_by`) | Bank soal: kategori Keislaman/Ketapaksucian |
| 4.5 | `create_questions_table` | `questions` | `question_banks.id`, `accounts.id` (`created_by`) | Soal: `type` (pilihan tunggal/esai), teks, `version` (versi soal; perubahan membuat versi baru) |
| 4.6 | `create_question_options_table` | `question_options` | `questions.id` | Pilihan jawaban soal objektif + penanda benar |
| 4.7 | `create_exam_sessions_table` | `exam_sessions` | `ukt_events.id`, `question_banks.id`, `accounts.id` (`created_by`) | Sesi ujian: jadwal, durasi, `attempt_limit`, pengaturan acak (U-007) |
| 4.8 | `create_exam_attempts_table` + `create_exam_answers_table` | `exam_attempts`, `exam_answers` | `exam_sessions.id`, `ukt_registrations.id`, `members.id`; `exam_attempts.id` untuk answers | Attempt: status, `started_at`, `submitted_at`, **snapshot soal** (JSON: soal + versi + urutan), `idempotency_key` (unique); Answers: upsert per soal (autosave) |
| 4.9a | `add_ukt_event_id_to_rank_histories_table` | (alter) `rank_histories` | `ukt_events.id` | Kolom FK yang ditunda dari Tahap 1 — dibuat setelah `ukt_events` ada |
| 4.9b | `add_ukt_event_id_to_certificates_table` | (alter) `certificates` | `ukt_events.id` | Kolom FK yang ditunda dari Tahap 3 (sertifikat terkait event UKT) — dibuat setelah `ukt_events` ada |
| 4.10 | `create_practical_assessments_table` | `practical_assessments` | `ukt_events.id`, `ukt_registrations.id`, `accounts.id` (`examiner_id`) | Nilai praktik: `rubric_version` (U-008), skor per kategori (JSON), tanggal, catatan, bukti |
| 4.11 | `create_ukt_results_table` | `ukt_results` | `ukt_events.id`, `ukt_registrations.id`, `members.id`, `accounts.id` (`reviewed_by`, `approved_by`) | Hasil UKT: nilai teori & praktik **terpisah**, `review_status`, `approval_status`, `published_at`; referensi approval untuk `rank_histories` |
| 4.12 | `create_exam_scores_table` | `exam_scores` | `exam_attempts.id`, `ukt_results.id` (nullable) | Skor teori per attempt (objektif otomatis + esai manual); dipisah dari nilai praktik |

**Checkpoint Tahap 4:** alur UKT end-to-end di database test: event → pendaftaran → pembayaran → verifikasi → ujian (snapshot + submit idempotent) → nilai praktik → review → pengesahan → level berubah + `rank_histories` bertambah dalam satu transaksi (F-14).

### Tahap 5 — Audit, notifikasi, operasi

Bergantung pada Tahap 1 (`accounts`); `audit_logs` merujuk banyak tabel secara polimorfik (entity_type/entity_id) sehingga tidak memerlukan FK ke tiap tabel.

| # | Migration | Tabel | Dependensi FK | Keterangan |
|---|---|---|---|---|
| 5.1 | `create_notifications_table` | `notifications` | `accounts.id` (`recipient_account_id`) | Notifikasi in-app: `type`, judul/pesan, `related_entity_type/id`, `read_at` |
| 5.2 | `create_notification_templates_table` | `notification_templates` | — | Template judul/pesan notifikasi (dikelola Admin) |
| 5.3 | `create_audit_logs_table` | `audit_logs` | `accounts.id` (`actor_account_id`) | Audit: `action`, `entity_type`, `entity_id`, ringkasan before/after yang aman (tanpa data sensitif lengkap), `reason`, IP/user-agent bila diperlukan |
| 5.4 | `create_support_tickets_table` | `support_tickets` | `accounts.id` (`requester_account_id`, `assigned_to`) | **Rekomendasi** — hanya dibuat bila pusat bantuan disetujui (PROJECT_DECISIONS §C.2). Bila belum disetujui, migration ini ditunda (tidak dibuat) |
| 5.5 | `create_backups_table` | `backups` | `accounts.id` (`created_by`) | Catatan backup: waktu, versi, scope, ukuran, status verifikasi, retensi |
| 5.6 | `create_idempotency_keys_table` | `idempotency_keys` | `accounts.id` (`account_id`) | Penyimpanan key idempotency + hasil operasi (DATABASE-DICTIONARY §7.5). Diputuskan: **keduanya dipakai** — tabel ini menyimpan hasil operasi untuk retry, sedangkan kolom `exam_attempts.idempotency_key` dipakai untuk pencarian cepat per attempt |

**Checkpoint Tahap 5:** audit log mencatat perubahan sensitif; ekspor sensitif diaudit; backup + restore teruji di lingkungan aman.

### Ringkasan jumlah migration

| Tahap | Jumlah migration | Tabel baru |
|---|---|---|
| Tahap 1 — Fondasi | 13 | 14 |
| Tahap 2 — Cabang & konten | 17 | 17 |
| Tahap 3 — Prestasi/sertifikat/jurnal | 5 | 5 |
| Tahap 4 — UKT/pembayaran/ujian | 15 | 14 (+ 2 alter) |
| Tahap 5 — Audit/notifikasi/ops | 6 (1 bersyarat) | 6 |
| **Total** | **56** | **56** |

**Rekonsiliasi dengan ERD/DATABASE-DICTIONARY (2026-12-02, saat review Tahap 02):** jumlah awal dokumen ini (50 migration / 49 tabel) tidak cocok dengan ERD (50 tabel) karena 6 tabel ERD belum ada di rencana ini dan 6 tabel rencana ini belum ada di ERD. Yang ditambahkan ke rencana ini: `nbdts_counters` (1.4a — counter dipisah dari `nbdts_allocations` sesuai ERD §5), `material_progress` (2.16), `activity_attendance` (2.17), `journal_authors` (3.5), `ukt_configurations` (4.1b), `ukt_event_assignments` (4.1c). Yang ditambahkan ke ERD/kamus: `exam_scores` (skor teori per attempt — berbeda dari `ukt_results`), `jobs` + `failed_jobs`, `notification_templates`, `backups`, `idempotency_keys`. Jumlah kanonik setelah rekonsiliasi: **56 migration, 56 tabel**. Catatan hitung Tahap 1: migration 1.12 membuat 2 tabel (`jobs`, `failed_jobs`), sehingga 13 migration menghasilkan 14 tabel.

### Diagram dependensi antar tahap

```text
Tahap 1 (fondasi: member_levels, permissions, accounts,
         nbdts_counters, nbdts_allocations, members,
         level/account_permissions, rank_histories,
         system_settings, sessions, password_reset_tokens,
         jobs, failed_jobs)
   │
   ├───────────────┬───────────────────┐
   ▼               ▼                   ▼
Tahap 2          Tahap 3            Tahap 5 (sebagian:
(cabang &        (prestasi,          notifications,
 konten)         sertifikat,         audit_logs — hanya
   │             jurnal)             bergantung Tahap 1)
   │               │                   │
   └───────┬───────┘                   │
           ▼                           │
   Tahap 4 (UKT, pembayaran,          │
            ujian, hasil) ─────────────┘
           │
           ▼
   Tahap 5 selesai (backups,
   idempotency_keys, support_tickets*)
```

* `support_tickets` hanya bila pusat bantuan disetujui.

---

## 3. Detail per tabel kunci (aturan migration)

### 3.1 NBDTS allocator (`nbdts_allocations` + `accounts.nbdts`)

- Alokasi memakai **transaksi + row lock** pada baris counter `nbdts_counters` (`SELECT ... FOR UPDATE` pada baris `id = 1`), lalu insert `nbdts_allocations` (`reserved`) dan `accounts` dengan `nbdts` = `{nomor}.145` (algoritma lengkap di ERD §5).
- `accounts.nbdts` memiliki **unique constraint** di database sebagai pengaman terakhir; bila dua request bersamaan lolos lock, satu gagal dengan constraint violation dan di-retry (bukan menghasilkan nomor sama).
- NBDTS **immutable**: tidak ada migration/endpoint yang mengubah `nbdts`; tidak ada reuse setelah arsip/nonaktif.
- Kegagalan transaksi pembuatan akun → rollback penuh; nomor counter yang sudah dinaikkan dalam transaksi yang di-rollback **tidak** terpakai (nomor tidak "bocor" menjadi terpakai — yang terpakai hanya nomor yang commit bersama akunnya). Bila implementasi counter memakai tabel terpisah yang di-update di luar transaksi akun, perilaku ini harus diuji eksplisit (tes konkurensi, workflows §1).

### 3.2 Permission (`permissions`, `level_permissions`, `account_permissions`)

- `permissions.key` unique; daftar kunci mengikuti API-CONTRACTS §2.3.
- `level_permissions` unique `(level_id, permission_id)`; `account_permissions` unique `(account_id, permission_id)` untuk grant aktif (bila ada grant ganda, yang terbaru yang berlaku — diputuskan final di DATABASE-DICTIONARY).
- Perubahan permission tidak memerlukan migration baru — itu data, diubah lewat endpoint L6/L9/L10 dan diaudit.

### 3.3 Uang, skor, dan snapshot

- Nominal (`ukt_events.fee`, `payments.amount`): `decimal(15,2)`, bukan float.
- Skor/nilai: disimpan sebagai `decimal` atau integer sesuai skala rubrik (U-008) — diputuskan final di DATABASE-DICTIONARY; yang penting **tidak** float.
- Snapshot: `ukt_registrations.eligibility_snapshot` dan `exam_attempts.question_snapshot` memakai kolom JSON; perubahan event/bank soal setelah snapshot dibuat tidak mengubah snapshot yang sudah ada.

### 3.4 Index yang wajib ada (minimal)

Dibuat bersama migration tabel masing-masing (bukan migration terpisah, kecuali index ditambahkan belakangan):

- `accounts`: unique `nbdts`; index `account_status`; index `last_login_at`.
- `members`: unique `account_id`; index `current_level_id`; index `full_name` (pencarian); index `membership_status`.
- `branch_memberships`: index `(branch_id, status)`; index `(member_id, status)`.
- `ukt_events`: index `(event_type, event_status)`; index `registration_open/close`.
- `ukt_registrations`: unique `(ukt_event_id, member_id)` (pendaftaran aktif); index `registration_status`.
- `payments`: index `(ukt_registration_id, payment_status)`; index `payment_status`.
- `exam_attempts`: index `(exam_session_id, status)`; unique `idempotency_key`.
- `audit_logs`: index `(entity_type, entity_id)`; index `(actor_account_id, created_at)`; index `action`.
- `notifications`: index `(recipient_account_id, read_at)`.

---

## 4. Seeder

### 4.1 Prinsip seeder

- Seeder **hanya** untuk data master yang dibutuhkan sistem agar dapat berjalan: klasifikasi level, permission teknis dasar, dan akun Admin awal.
- **JANGAN** seeder data anggota nyata, data cabang nyata, prestasi, pembayaran, atau hasil ujian. Data nyata dimasukkan lewat UI Admin setelah go-live (atau import resmi yang disetujui — REQ-MEMBER-06 adalah rekomendasi).
- Seeder bersifat **idempotent**: dapat dijalankan ulang tanpa duplikasi (cek keberadaan berdasarkan `code`/`key`/`nbdts` sebelum insert; gunakan `firstOrCreate` / `updateOrCreate`).
- Seeder tidak berisi secret, password plaintext, atau kredensial nyata.

### 4.2 Daftar seeder

| Seeder | Isi | Keterangan |
|---|---|---|
| `MemberLevelSeeder` | 15 klasifikasi (D-005): Admin; Siswa Satu–Empat; Kader Dasar, Muda, Madya, Kepala, Utama; Pendekar Muda, Madya, Kepala, Utama, Besar — beserta `group_name`, `ordinal`, `melati_count`, dan metadata Melati (Siswa cokelat 1–4; Kader Dasar tanpa Melati; Kader Muda–Utama merah 1–4; Pendekar 1–5 dengan metadata visual **placeholder** sampai referensi resmi, U-002) | Data master; wajib sebelum akun apa pun dibuat |
| `PermissionSeeder` | Seluruh kunci permission teknis (API-CONTRACTS §2.3) + deskripsi | Data master |
| `LevelPermissionSeeder` | Permission dasar per klasifikasi mengikuti PERMISSION-MATRIX (matriks sementara — finalisasi Tahap 02/04; perubahan memerlukan persetujuan bila menyentuh keputusan organisasi) | Data master; semua Kader/Pendekar mendapat akses modul cabang (D-009) |
| `SystemSettingSeeder` | Pengaturan default yang aman: nama aplikasi, zona waktu tampilan (Asia/Jakarta), bahasa (id), batas `per_page` default, dan **nilai konfigurasi kosong** untuk hal yang belum diputuskan (biaya, bobot, ambang, kuota — tanpa angka contoh sebagai nilai nyata) | Data master; tanpa secret |
| `AdminSeeder` | **Satu** akun Admin awal (klasifikasi Admin) | Kredensial via §4.3 — **bukan** hard-code di seeder |

### 4.3 Akun Admin awal — kredensial aman

- Seeder **tidak** berisi password. Kredensial Admin awal dibuat salah satu dari dua cara berikut (dipilih saat setup Tahap 04):
  1. **Via `.env`**: `ADMIN_NBDTS` (dialokasikan sebagai nomor pertama bila belum ada akun — mengikuti urutan NBDTS) dan password sementara dibaca dari environment saat menjalankan seeder/CLI; atau
  2. **Via Artisan command**: `php artisan pimpda145:create-admin` yang meminta password secara interaktif (tidak tampil di layar, tidak tercatat di log) dan menandai akun agar wajib ganti password saat login pertama (F-02).
- Setelah Admin awal dibuat, password sementara **wajib** diganti saat login pertama; seeder tidak pernah mencetak password ke output/log.
- `.env.example` disediakan **tanpa** kredensial nyata (`AGENTS.md` §6).

### 4.4 Yang tidak di-seed

- Anggota nyata (Siswa/Kader/Pendekar), cabang nyata, materi/kegiatan nyata, prestasi/sertifikat nyata, event UKT nyata, pembayaran, soal ujian, hasil ujian. Semua itu data operasional, bukan data master.
- Data dummy untuk demo hanya boleh ada di environment **dev** yang terpisah dan **tidak pernah** di database staging/produksi, serta harus jelas diberi label dummy dan dapat dihapus bersih.

---

## 5. Strategi rollback per tahap

### 5.1 Aturan umum rollback

| Situasi | Tindakan |
|---|---|
| Migration gagal di tengah `migrate` (dev/test) | Perbaiki migration, `migrate:rollback` (atau `migrate:fresh` di DB test), jalankan ulang. Database test boleh di-reset total. |
| Migration gagal di staging | `migrate:rollback` untuk batch yang gagal (setelah memastikan `down()` aman), perbaiki, uji ulang di staging. Jangan lanjut ke produksi. |
| Migration sudah jalan di produksi dan bermasalah | **Jangan** `migrate:rollback` sebagai langkah pertama. Langkah pertama: nilai dampak, backup, lalu pilih **forward-fix** (migration perbaikan baru) — lihat §5.2. Rollback produksi hanya bila forward-fix tidak memungkinkan, sudah diuji di staging, ada backup baru, dan disetujui pemilik proyek. |
| Data sudah masuk ke kolom/tabel baru | `down()` yang menghapus kolom/tabel **dilarang** dijalankan bila kolom/tabel sudah berisi data produksi. Gunakan forward-fix (mis. migration yang mengarsipkan/mengabaikan kolom, bukan menghapusnya). |

### 5.2 Rollback per tahap

| Tahap | Rollback yang aman | Yang tidak boleh di-rollback destruktif |
|---|---|---|
| Tahap 1 — Fondasi | `down()` menghapus tabel yang baru dibuat **bila masih kosong** (sebelum ada akun). Setelah ada akun Admin/anggota, rollback Tahap 1 dilarang — forward-fix saja. | `accounts`, `members`, `nbdts_allocations` setelah ada data; `member_levels` setelah dipakai akun. |
| Tahap 2 — Cabang & konten | `down()` menghapus tabel cabang/konten bila masih kosong. Setelah ada cabang/materi/kegiatan, arsipkan lewat aplikasi (status arsip), bukan `dropTable`. | `branches`, `branch_memberships`, `materials`, `activities` setelah berisi data operasional. |
| Tahap 3 — Prestasi/sertifikat/jurnal | Sama: `down()` hanya bila tabel masih kosong; setelah ada data, arsipkan via status. | `achievements`, `certificates`, `journals` setelah berisi data. |
| Tahap 4 — UKT/pembayaran/ujian | `down()` hanya sebelum ada event/pendaftaran. Setelah ada pendaftaran/pembayaran/attempt, **tidak ada rollback skema** yang menghapus tabel — forward-fix + arsip event. | `ukt_events`, `ukt_registrations`, `payments`, `exam_attempts`, `exam_answers`, `ukt_results`, `rank_histories` (append-only — tidak pernah di-rollback/dihapus). |
| Tahap 5 — Audit/notifikasi/ops | `down()` menghapus tabel bila masih kosong. `audit_logs` **tidak pernah** di-rollback/dihapus setelah berisi entri — audit adalah jejak permanen. | `audit_logs` setelah berisi entri; `notifications` setelah terkirim (arsipkan, bukan hapus). |

### 5.3 Forward-fix (rencana pemulihan utama di produksi)

1. Buat migration baru yang memperbaiki skema (mis. tambah kolom yang kurang, ubah tipe kolom dengan migrasi data yang aman, tambah index yang tertinggal).
2. Uji forward-fix di database test kosong + staging (salinan data).
3. Backup produksi (§6), jalankan migration baru di produksi, verifikasi data dan aplikasi.
4. Catat kejadian di laporan tahap dan, bila menyentuh keputusan produk, ajukan perubahan keputusan mengikuti prosedur PROJECT_DECISIONS §D.

---

## 6. Lingkungan

### 6.1 Pemisahan lingkungan

| Lingkungan | Database | Data | Migration |
|---|---|---|---|
| **Dev** (lokal pengembang) | MySQL lokal (atau sesuai setup Tahap 04) | Data dummy berlabel jelas; boleh `migrate:fresh` + seeder kapan saja | Bebas diuji; migration boleh diubah selama belum di-push/dibagikan |
| **Test** (CI/otomatis) | Database test kosong, dibuat ulang tiap run | Hanya seeder master + factory test; tanpa data nyata | `migrate:fresh` tiap run; `migrate:rollback` + `migrate` ulang diuji |
| **Staging** | Salinan struktur (dan bila perlu salinan data produksi yang sudah dianonimisasi + diizinkan — `SECURITY-PRIVACY.md` §8) | Data uji; **jangan** memakai salinan data produksi tanpa anonimisasi dan izin | `migrate` diuji di sini sebelum produksi; rollback diuji di sini |
| **Production** | MySQL produksi | Data nyata | Hanya setelah lolos dev + test + staging, dengan backup (§6.2) dan persetujuan |

### 6.2 Backup sebelum migration produksi

Checklist wajib sebelum `php artisan migrate` di produksi:

1. **Backup database** (dump lengkap) + **backup file privat** (storage) — dicatat di `backups` (waktu, versi, scope, ukuran, status verifikasi).
2. **Verifikasi backup** dapat di-restore (uji restore di lingkungan terisolasi — bukan di produksi).
3. **Review migration** yang akan dijalankan (`migrate:status` + baca file migration; pastikan tidak ada `dropTable`/`dropColumn` destruktif pada tabel berisi data).
4. **Jadwalkan** di luar jam operasional bila memungkinkan; beri tahu Admin.
5. Jalankan migration; verifikasi aplikasi (login, dashboard, satu alur kritis: pendaftaran/ujian bila relevan).
6. Bila gagal: **jangan** langsung rollback — ikuti §5.1/§5.3 (nilai dampak → forward-fix atau rollback yang sudah diuji di staging + backup baru).

### 6.3 RPO/RTO dan jadwal backup produksi

Menunggu keputusan pemilik proyek (U-015). **Jangan mengarang target RPO/RTO.** Sampai diputuskan: backup manual sebelum setiap migration produksi + backup berkala yang dijadwalkan Admin; prosedur restore diuji berkala di lingkungan terisolasi dan hasilnya dicatat.

---

## 7. Checklist eksekusi (dipakai Tahap 04)

- [ ] ERD + DATABASE-DICTIONARY final disetujui pemilik proyek (gerbang Tahap 02).
- [ ] Semua migration Tahap 1–5 ditulis mengikuti §1–§3 (satu migration per tabel/perubahan; FK + unique + index; `down()` non-destruktif).
- [ ] `migrate:fresh` di database test kosong berhasil.
- [ ] `migrate` → `migrate:rollback` → `migrate` ulang di database test berhasil.
- [ ] Seeder master (§4) idempotent dan berjalan tanpa kredensial hard-code.
- [ ] Tes konkurensi alokasi NBDTS lolos (tidak ada nomor ganda; tidak ada akun setengah jadi).
- [ ] `migrate` di staging berhasil; rollback diuji di staging.
- [ ] Backup + restore teruji di lingkungan aman.
- [ ] Checklist backup produksi (§6.2) dijalankan sebelum migration produksi pertama.
- [ ] Tidak ada angka/kebijakan yang belum diputuskan yang ter-hard-code di migration/seeder (biaya, bobot, ambang, kuota, rubrik, nama pejabat, rekening).

---

## 8. Pertanyaan terbuka yang memengaruhi rencana ini

| ID | Pertanyaan | Dampak pada migration plan |
|---|---|---|
| U-004 | Cakupan data cabang | Menentukan apakah perlu tabel/relasi penanggung jawab cabang (record scope) — bila diputuskan opsi A, tambahkan relasi penanggung jawab cabang via migration Tahap 06 (bukan mengubah Tahap 2 diam-diam) |
| U-006/U-007/U-008 | Bobot, soal, rubrik | Hanya memengaruhi isi `scoring_config`/`rubric_version` (JSON), bukan skema — tidak ada migration tambahan |
| U-009 | Biaya/rekening | Hanya isi `fee` dan `system_settings` — bukan skema |
| U-012 | Multi-cabang aktif | Menentukan unique index pada `branch_memberships` (satu afiliasi aktif vs boleh banyak) — bila berubah, migration alter di Tahap 06 |
| U-015 | Domain/hosting/backup produksi, RPO/RTO | Menentukan jadwal backup produksi dan prosedur restore final (§6.3) |
| U-016 | Data di bawah umur/wali | Bila diputuskan ada field wali, tambahkan kolom/relasi via migration Tahap 05 (opsional, bukan kolom wajib sekarang) |
| U-017 | Nomor/format sertifikat, tanda tangan digital, QR | `certificate_number` nullable sudah disiapkan; token QR hanya bila disetujui — migration tambahan bila diaktifkan |
| U-020 | Privasi, retensi, penghapusan data | Menentukan kebijakan retensi/anonimisasi; sampai diputuskan, tidak ada migration penghapusan data pribadi |
| N-004 | Hasil UKT tidak lulus di riwayat tingkatan | Menentukan apakah `rank_histories` mencatat entri tidak lulus — default: tidak; bila diputuskan sebaliknya, hanya perubahan isi, bukan skema |
| N-006 | Ambang kunci akun | Hanya konfigurasi (`system_settings`), bukan skema |

---

## 9. Jejak ke sumber

- **Model data:** `data-model.md` §1–§9 (tabel, unique, FK, index, transaksi, soft delete/arsip).
- **Alur & penerimaan:** `workflows-and-acceptance.md` §1 (NBDTS), §5 (UKT/pendaftaran), §6 (ujian teori), §7 (praktik & pengesahan), §11 (keamanan & operasi), §13 (checklist regresi — migration diuji pada database kosong dan jalur upgrade).
- **Keamanan:** `SECURITY-PRIVACY.md` §4 (NBDTS), §7 (audit), §8 (backup/restore/lingkungan), §9 (go-live minimum).
- **Kontrak API:** `API-CONTRACTS.md` §2.3 (permission), §9 (state transition & transaction boundary — batas transaksi yang harus didukung skema ini).
- **Keputusan yang mengikat:** D-002/D-003 (NBDTS), D-005 (15 klasifikasi), D-009 (akses cabang), D-012/D-013 (pengesahan & tingkatan), D-016 (password), D-020 (stack).
- **Larangan yang dipatuhi:** tidak ada file migration PHP/SQL yang dibuat di dokumen ini; tidak ada angka/kebijakan yang belum diputuskan yang di-hard-code; tidak ada keputusan produk baru.
