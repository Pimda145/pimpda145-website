# ERD — PIMPDA 145 Kabupaten Serang

Tanggal: 2026-12-02 (Asia/Jakarta)
Tahap: 02 — Arsitektur Teknis, Database, dan API
Status dokumen: Menunggu Review pemilik proyek
Stack: PHP 8.2 + Laravel + MySQL (D-020, disetujui 2026-12-02)

Sumber kebenaran (urutan sesuai `AGENTS.md` §2):
1. `PROJECT_DECISIONS.md` (D-001 s.d. D-020 disetujui; U-001 s.d. U-020 belum diputuskan, kecuali U-003 yang kini D-020).
2. `.agents/skills/pimpda145-development/references/data-model.md` — **sumber utama entitas** (diikuti namanya; penyesuaian dicatat di §7).
3. `docs/product/PRODUCT-REQUIREMENTS.md`, `SITEMAP.md`, `USER-FLOWS.md`, `PERMISSION-MATRIX.md`, `OPEN-DECISIONS.md`.
4. `feature-spec.md`, `workflows-and-acceptance.md`, `SECURITY-PRIVACY.md`.

Dokumen pendamping Tahap 02: `DATABASE-DICTIONARY.md` (definisi kolom per tabel), `SYSTEM-ARCHITECTURE.md`, `API-CONTRACTS.md`, `SECURITY-BOUNDARIES.md`, `MIGRATION-PLAN.md`.

> Larangan Tahap 02 yang dipatuhi di dokumen ini: tidak ada bobot/ambang UKT, biaya, rekening, kuota baku, nama pejabat, atau scope cabang yang di-hard-code. Semua nilai kebijakan adalah kolom konfigurasi nullable tanpa nilai default yang mengikat (lihat `ukt_configurations`, `ukt_events`, `system_settings`).

## 1. Konvensi

| Aspek | Konvensi |
|---|---|
| Engine/charset | InnoDB, `utf8mb4`, collation `utf8mb4_unicode_ci` |
| Primary key | `id BIGINT UNSIGNED AUTO_INCREMENT` pada semua tabel bisnis (kecuali `password_resets` dan `sessions` bawaan Laravel) |
| Foreign key | `BIGINT UNSIGNED`, bernama eksplisit; `ON DELETE`/`ON UPDATE` dirinci di `DATABASE-DICTIONARY.md` |
| Uang | `DECIMAL(15,2)` — konsisten di semua kolom uang; tidak pernah `FLOAT`/`DOUBLE` |
| Nilai/skor | `DECIMAL(5,2)` untuk skor dan bobot (nullable, tanpa default yang mengikat) |
| Timestamp | Disimpan UTC di database; ditampilkan dalam zona `Asia/Jakarta`. Kolom Laravel (`created_at`, `updated_at`, `deleted_at`) memakai `TIMESTAMP NULL`; kolom waktu bisnis memakai `DATETIME` |
| Soft delete | `deleted_at TIMESTAMP NULL` untuk data historis penting (akun/anggota, cabang, konten, prestasi, sertifikat, jurnal, UKT, file). Hapus permanen tidak dipakai untuk data historis; retensi/penghapusan data pribadi menunggu U-020 |
| Status/enum | `VARCHAR(30)` + `CHECK` berisi himpunan nilai yang diizinkan (didaftar di `DATABASE-DICTIONARY.md`); tidak ada nilai status di luar daftar |
| Klasifikasi | Satu klasifikasi aktif per akun (`members.current_level_id` → `member_levels`); 15 klasifikasi D-005. Permission teknis bukan jabatan organisasi (D-004, `AGENTS.md` §4) |
| NBDTS | Format `n.145` (D-002); unik, permanen, tidak pernah dipakai ulang (D-003). Rancangan allocator: §5 |
| File | Metadata terpusat di `file_assets`; file privat di luar web root publik, diunduh lewat endpoint terotorisasi |

## 2. Diagram ER (Mermaid)

```mermaid
erDiagram
    accounts {
        bigint id PK
        string nbdts UK
        string password_hash
        string account_status
        datetime last_login_at
        datetime password_changed_at
        boolean must_change_password
        datetime created_at
        datetime updated_at
        datetime deleted_at
    }
    members {
        bigint id PK
        bigint account_id FK,UK
        bigint current_level_id FK
        string full_name
        string photo_path
        string birth_place
        date birth_date
        string education_name
        string address
        string phone
        string email
        string membership_status
        date joined_at
        string emergency_contact_name
        string emergency_contact_phone
        datetime created_at
        datetime updated_at
        datetime deleted_at
    }
    member_levels {
        bigint id PK
        string code UK
        string name
        string group_name
        int ordinal
        int melati_count
        string melati_color
        string melati_design_ref
        boolean is_active
        datetime created_at
        datetime updated_at
    }
    rank_histories {
        bigint id PK
        bigint member_id FK
        bigint from_level_id FK
        bigint to_level_id FK
        bigint ukt_event_id FK
        string approval_reference
        datetime effective_at
        bigint approved_by_account_id FK
        string reason
        datetime created_at
        datetime updated_at
    }
    permissions {
        bigint id PK
        string permission_key UK
        string description
        string group_name
        datetime created_at
        datetime updated_at
    }
    level_permissions {
        bigint id PK
        bigint level_id FK
        bigint permission_id FK
        boolean is_allowed
        datetime created_at
        datetime updated_at
    }
    account_permissions {
        bigint id PK
        bigint account_id FK
        bigint permission_id FK
        boolean is_granted
        string reason
        bigint granted_by_account_id FK
        datetime expires_at
        datetime created_at
        datetime updated_at
    }
    nbdts_allocations {
        bigint id PK
        string nbdts UK
        bigint account_id FK,UK
        string status
        datetime allocated_at
        datetime released_at
        datetime created_at
        datetime updated_at
    }
    nbdts_counters {
        int id PK
        bigint next_number
        datetime updated_at
    }
    password_resets {
        string email PK
        string token
        datetime created_at
    }
    sessions {
        string id PK
        bigint user_id FK
        string ip_address
        string user_agent
        text payload
        int last_activity
    }
    branches {
        bigint id PK
        string branch_code UK
        string name
        string address
        decimal latitude
        decimal longitude
        string contact
        string status
        boolean public_visibility
        bigint created_by FK
        datetime created_at
        datetime updated_at
        datetime deleted_at
    }
    branch_memberships {
        bigint id PK
        bigint branch_id FK
        bigint member_id FK
        date start_date
        date end_date
        string status
        bigint recorded_by FK
        datetime created_at
        datetime updated_at
    }
    training_sessions {
        bigint id PK
        bigint branch_id FK
        string title
        datetime starts_at
        datetime ends_at
        string venue
        bigint created_by FK
        string status
        datetime created_at
        datetime updated_at
        datetime deleted_at
    }
    attendance_records {
        bigint id PK
        bigint training_session_id FK
        bigint member_id FK
        string attendance_status
        bigint recorded_by FK
        datetime recorded_at
        string note
        datetime created_at
        datetime updated_at
    }
    member_evaluations {
        bigint id PK
        bigint member_id FK
        bigint branch_id FK
        bigint evaluator_id FK
        date evaluation_date
        text observation
        text follow_up
        string visibility
        datetime created_at
        datetime updated_at
        datetime deleted_at
    }
    material_categories {
        bigint id PK
        string name
        string slug UK
        text description
        datetime created_at
        datetime updated_at
    }
    materials {
        bigint id PK
        bigint category_id FK
        bigint author_account_id FK
        string title
        string slug
        text body
        string status
        datetime published_at
        datetime expires_at
        datetime created_at
        datetime updated_at
        datetime deleted_at
    }
    material_attachments {
        bigint id PK
        bigint material_id FK
        bigint file_asset_id FK
        string label
        int sort_order
        datetime created_at
        datetime updated_at
    }
    material_progress {
        bigint id PK
        bigint material_id FK
        bigint account_id FK
        datetime opened_at
        datetime completed_at
        datetime created_at
        datetime updated_at
    }
    activity_categories {
        bigint id PK
        string name
        string slug UK
        datetime created_at
        datetime updated_at
    }
    activities {
        bigint id PK
        bigint category_id FK
        bigint created_by FK
        string title
        string slug
        text description
        string organizer
        datetime starts_at
        datetime ends_at
        string location
        string target_audience
        boolean registration_enabled
        int quota
        datetime registration_open_at
        datetime registration_close_at
        string status
        datetime published_at
        datetime created_at
        datetime updated_at
        datetime deleted_at
    }
    activity_registrations {
        bigint id PK
        bigint activity_id FK
        bigint member_id FK
        string status
        datetime registered_at
        datetime cancelled_at
        datetime created_at
        datetime updated_at
    }
    activity_attendance {
        bigint id PK
        bigint activity_id FK
        bigint member_id FK
        string attendance_status
        bigint recorded_by FK
        datetime recorded_at
        datetime created_at
        datetime updated_at
    }
    gallery_albums {
        bigint id PK
        bigint activity_id FK
        bigint created_by FK
        string title
        string slug
        text description
        string status
        datetime published_at
        datetime created_at
        datetime updated_at
        datetime deleted_at
    }
    gallery_items {
        bigint id PK
        bigint album_id FK
        bigint file_asset_id FK
        string title
        string alt_text
        int sort_order
        datetime created_at
        datetime updated_at
    }
    announcements {
        bigint id PK
        bigint created_by FK
        string title
        text body
        string status
        datetime published_at
        datetime expires_at
        datetime created_at
        datetime updated_at
        datetime deleted_at
    }
    achievements {
        bigint id PK
        bigint member_id FK
        string event_name
        string organizer
        date event_date
        string event_level
        string participation_type
        string sport
        string category
        string class_name
        string age_group
        string result
        text description
        string review_status
        datetime submitted_at
        bigint reviewed_by FK
        datetime reviewed_at
        text review_note
        datetime created_at
        datetime updated_at
        datetime deleted_at
    }
    achievement_files {
        bigint id PK
        bigint achievement_id FK
        bigint file_asset_id FK
        datetime uploaded_at
        datetime created_at
        datetime updated_at
    }
    certificates {
        bigint id PK
        bigint member_id FK
        bigint ukt_result_id FK
        string certificate_type
        string title
        string issuer
        date issue_date
        string certificate_number
        bigint file_asset_id FK
        string verification_status
        string verification_token
        bigint verified_by FK
        datetime verified_at
        datetime created_at
        datetime updated_at
        datetime deleted_at
    }
    journals {
        bigint id PK
        bigint author_account_id FK
        string title
        string category
        text abstract
        text body
        text references_text
        date publication_date
        string review_status
        bigint reviewer_account_id FK
        datetime created_at
        datetime updated_at
        datetime deleted_at
    }
    journal_authors {
        bigint id PK
        bigint journal_id FK
        bigint account_id FK
        int author_order
        datetime created_at
        datetime updated_at
    }
    ukt_events {
        bigint id PK
        string event_code UK
        string event_type
        string title
        bigint branch_id FK
        string organizer_ref
        text description
        string location
        datetime starts_at
        datetime ends_at
        datetime registration_open_at
        datetime registration_close_at
        decimal fee
        int quota
        text requirements
        string event_status
        datetime published_at
        bigint created_by FK
        datetime created_at
        datetime updated_at
        datetime deleted_at
    }
    ukt_configurations {
        bigint id PK
        bigint ukt_event_id FK,UK
        decimal theory_weight
        decimal practical_weight
        decimal passing_threshold
        string remedial_policy
        int max_attempts
        int theory_duration_minutes
        int theory_question_count
        string question_order
        text rubric_config
        boolean waitlist_enabled
        datetime created_at
        datetime updated_at
    }
    ukt_event_assignments {
        bigint id PK
        bigint ukt_event_id FK
        bigint account_id FK
        string role
        bigint assigned_by FK
        datetime assigned_at
        datetime created_at
        datetime updated_at
    }
    ukt_registrations {
        bigint id PK
        bigint ukt_event_id FK
        bigint member_id FK
        string registration_status
        text eligibility_snapshot
        decimal fee_snapshot
        string participant_number
        datetime registered_at
        datetime created_at
        datetime updated_at
        datetime deleted_at
    }
    payments {
        bigint id PK
        bigint ukt_registration_id FK
        decimal amount
        string method
        string payer_name
        date paid_at
        string transfer_reference
        bigint proof_file_asset_id FK
        string payment_status
        bigint reviewed_by FK
        datetime reviewed_at
        text rejection_reason
        string verified_transaction_reference
        datetime submitted_at
        datetime created_at
        datetime updated_at
    }
    question_banks {
        bigint id PK
        string name
        string category
        text description
        boolean is_active
        datetime created_at
        datetime updated_at
    }
    questions {
        bigint id PK
        bigint question_bank_id FK
        string category
        string question_type
        text question_text
        int version
        int points
        boolean is_active
        datetime created_at
        datetime updated_at
        datetime deleted_at
    }
    question_options {
        bigint id PK
        bigint question_id FK
        text option_text
        boolean is_correct
        int sort_order
        datetime created_at
        datetime updated_at
    }
    exam_sessions {
        bigint id PK
        bigint ukt_event_id FK
        string title
        datetime starts_at
        datetime ends_at
        int duration_minutes
        int max_attempts
        string status
        datetime created_at
        datetime updated_at
    }
    exam_attempts {
        bigint id PK
        bigint exam_session_id FK
        bigint ukt_registration_id FK
        bigint account_id FK
        datetime started_at
        datetime submitted_at
        string status
        string idempotency_key UK
        datetime created_at
        datetime updated_at
    }
    exam_answers {
        bigint id PK
        bigint exam_attempt_id FK
        bigint question_id FK
        int question_version
        text question_snapshot
        text answer_text
        bigint selected_option_id FK
        decimal score
        datetime answered_at
        datetime created_at
        datetime updated_at
    }
    practical_assessments {
        bigint id PK
        bigint ukt_registration_id FK
        bigint ukt_event_id FK
        bigint examiner_account_id FK
        string rubric_version
        date assessment_date
        decimal score
        text notes
        string status
        datetime created_at
        datetime updated_at
    }
    ukt_results {
        bigint id PK
        bigint ukt_registration_id FK,UK
        bigint exam_attempt_id FK
        decimal theory_score
        decimal practical_score
        decimal final_score
        string result_status
        string review_status
        string approval_status
        bigint reviewer_account_id FK
        bigint approver_account_id FK
        datetime reviewed_at
        datetime approved_at
        text review_note
        text approval_note
        datetime published_at
        datetime created_at
        datetime updated_at
    }
    notifications {
        bigint id PK
        bigint recipient_account_id FK
        string type
        string title
        text body
        string related_type
        bigint related_id
        datetime read_at
        datetime created_at
        datetime updated_at
    }
    audit_logs {
        bigint id PK
        bigint actor_account_id FK
        string action
        string entity_type
        bigint entity_id
        text before_summary
        text after_summary
        string reason
        string ip_address
        string user_agent
        datetime created_at
    }
    support_tickets {
        bigint id PK
        bigint requester_account_id FK
        string category
        string title
        text description
        string status
        bigint assigned_to FK
        text response
        datetime created_at
        datetime updated_at
        datetime deleted_at
    }
    system_settings {
        bigint id PK
        string setting_key UK
        text setting_value
        string value_type
        boolean is_secret
        datetime created_at
        datetime updated_at
    }
    file_assets {
        bigint id PK
        string storage_key UK
        string original_name
        string mime_type
        bigint size_bytes
        string checksum
        string visibility
        bigint uploaded_by FK
        datetime created_at
        datetime updated_at
        datetime deleted_at
    }
    exam_scores {
        bigint id PK
        bigint exam_attempt_id FK,UK
        bigint ukt_result_id FK
        decimal objective_score
        decimal essay_score
        decimal total_score
        string status
        bigint scored_by FK
        datetime created_at
        datetime updated_at
    }
    jobs {
        bigint id PK
        string queue
        longtext payload
        tinyint attempts
        int reserved_at
        int available_at
        int created_at
    }
    failed_jobs {
        bigint id PK
        string uuid UK
        text connection
        text queue
        longtext payload
        longtext exception
        datetime failed_at
    }
    notification_templates {
        bigint id PK
        string template_key UK
        string title
        text body
        datetime created_at
        datetime updated_at
    }
    backups {
        bigint id PK
        bigint created_by FK
        string scope
        string version
        bigint size_bytes
        string status
        datetime verified_at
        datetime created_at
    }
    idempotency_keys {
        bigint id PK
        string idempotency_key UK
        bigint account_id FK
        string operation
        text response_body
        datetime expires_at
        datetime created_at
    }

    accounts ||--|| members : "1 akun = 1 profil anggota"
    accounts ||--o{ nbdts_allocations : "memiliki alokasi NBDTS"
    member_levels ||--o{ members : "klasifikasi aktif"
    member_levels ||--o{ rank_histories : "level lama atau baru"
    members ||--o{ rank_histories : "memiliki riwayat tingkatan"
    ukt_events ||--o{ rank_histories : "mendasari perubahan tingkat"
    accounts ||--o{ rank_histories : "mengesahkan perubahan tingkat"
    permissions ||--o{ level_permissions : "dipetakan ke klasifikasi"
    member_levels ||--o{ level_permissions : "memiliki permission dasar"
    permissions ||--o{ account_permissions : "diberikan atau dicabut per akun"
    accounts ||--o{ account_permissions : "memiliki pengecualian permission"
    accounts ||--o{ account_permissions : "memberikan pengecualian"
    accounts ||--o{ sessions : "memiliki sesi login"
    branches ||--o{ branch_memberships : "memiliki afiliasi anggota"
    members ||--o{ branch_memberships : "terafiliasi ke cabang"
    accounts ||--o{ branch_memberships : "mencatat afiliasi"
    branches ||--o{ training_sessions : "menyelenggarakan sesi latihan"
    accounts ||--o{ training_sessions : "membuat sesi latihan"
    training_sessions ||--o{ attendance_records : "memiliki absensi"
    members ||--o{ attendance_records : "dicatat kehadirannya"
    accounts ||--o{ attendance_records : "mencatat absensi"
    members ||--o{ member_evaluations : "dievaluasi"
    branches ||--o{ member_evaluations : "konteks evaluasi"
    accounts ||--o{ member_evaluations : "menilai"
    material_categories ||--o{ materials : "mengelompokkan materi"
    accounts ||--o{ materials : "menulis materi"
    materials ||--o{ material_attachments : "memiliki lampiran"
    file_assets ||--o{ material_attachments : "file lampiran"
    materials ||--o{ material_progress : "dilacak progresnya"
    accounts ||--o{ material_progress : "membuka materi"
    activity_categories ||--o{ activities : "mengelompokkan kegiatan"
    accounts ||--o{ activities : "membuat kegiatan"
    activities ||--o{ activity_registrations : "memiliki pendaftar"
    members ||--o{ activity_registrations : "mendaftar kegiatan"
    activities ||--o{ activity_attendance : "memiliki kehadiran"
    members ||--o{ activity_attendance : "hadir pada kegiatan"
    activities ||--o{ gallery_albums : "didokumentasikan dalam album"
    accounts ||--o{ gallery_albums : "membuat album"
    gallery_albums ||--o{ gallery_items : "berisi item media"
    file_assets ||--o{ gallery_items : "file media"
    accounts ||--o{ announcements : "menerbitkan pengumuman"
    members ||--o{ achievements : "mengajukan prestasi"
    accounts ||--o{ achievements : "mereview prestasi"
    achievements ||--o{ achievement_files : "memiliki bukti"
    file_assets ||--o{ achievement_files : "file bukti"
    members ||--o{ certificates : "memiliki sertifikat"
    ukt_results ||--o{ certificates : "mendasari sertifikat UKT"
    file_assets ||--o{ certificates : "file sertifikat"
    accounts ||--o{ certificates : "memverifikasi sertifikat"
    accounts ||--o{ journals : "penulis utama jurnal"
    accounts ||--o{ journals : "mereview jurnal"
    journals ||--o{ journal_authors : "memiliki penulis"
    accounts ||--o{ journal_authors : "menjadi penulis"
    branches ||--o{ ukt_events : "menyelenggarakan UKT Cabang"
    accounts ||--o{ ukt_events : "membuat event UKT"
    ukt_events ||--|| ukt_configurations : "memiliki satu konfigurasi"
    ukt_events ||--o{ ukt_event_assignments : "memiliki penugasan peran"
    accounts ||--o{ ukt_event_assignments : "ditugaskan peran UKT"
    accounts ||--o{ ukt_event_assignments : "menugaskan peran UKT"
    ukt_events ||--o{ ukt_registrations : "memiliki peserta"
    members ||--o{ ukt_registrations : "mendaftar UKT"
    ukt_registrations ||--o{ payments : "memiliki pembayaran"
    file_assets ||--o{ payments : "bukti pembayaran"
    accounts ||--o{ payments : "memverifikasi pembayaran"
    question_banks ||--o{ questions : "memuat soal"
    questions ||--o{ question_options : "memiliki pilihan jawaban"
    ukt_events ||--o{ exam_sessions : "memiliki sesi ujian"
    exam_sessions ||--o{ exam_attempts : "memiliki attempt"
    ukt_registrations ||--o{ exam_attempts : "diikuti peserta"
    accounts ||--o{ exam_attempts : "mengerjakan ujian"
    exam_attempts ||--o{ exam_answers : "memiliki jawaban"
    questions ||--o{ exam_answers : "soal yang dijawab"
    question_options ||--o{ exam_answers : "pilihan yang dipilih"
    ukt_registrations ||--o{ practical_assessments : "dinilai praktiknya"
    ukt_events ||--o{ practical_assessments : "konteks penilaian praktik"
    accounts ||--o{ practical_assessments : "menguji praktik"
    ukt_registrations ||--|| ukt_results : "memiliki satu hasil akhir"
    exam_attempts ||--o{ ukt_results : "mendasari nilai teori"
    accounts ||--o{ ukt_results : "mereview hasil UKT"
    accounts ||--o{ ukt_results : "mengesahkan hasil UKT"
    accounts ||--o{ notifications : "menerima notifikasi"
    accounts ||--o{ audit_logs : "melakukan aksi teraudit"
    accounts ||--o{ support_tickets : "mengajukan tiket"
    accounts ||--o{ support_tickets : "ditugaskan menangani tiket"
    accounts ||--o{ file_assets : "mengunggah file"
    accounts ||--o{ branches : "membuat cabang"
    exam_attempts ||--o{ exam_scores : "memiliki skor teori"
    ukt_results ||--o{ exam_scores : "merujuk skor teori"
    accounts ||--o{ exam_scores : "menilai esai"
    accounts ||--o{ backups : "membuat backup"
    accounts ||--o{ idempotency_keys : "memiliki key idempotency"
```

**Catatan diagram:**
- `jobs`, `failed_jobs`, `notification_templates`, `backups`, dan `idempotency_keys` adalah tabel infrastruktur (queue/notifikasi/operasi); relasi domainnya hanya ke `accounts` bila ada (`backups.created_by`, `idempotency_keys.account_id`).
- `password_resets` dan `nbdts_counters` sengaja tidak memiliki garis relasi: `password_resets` dikunci oleh `email` (bukan FK ke `accounts`, mengikuti struktur bawaan Laravel), sedangkan `nbdts_counters` adalah tabel satu baris yang hanya dibaca/ditulis oleh allocator NBDTS (§5).
- `notifications.related_type` + `related_id` adalah relasi polimorfik (bukan FK database); `audit_logs.entity_type` + `entity_id` juga polimorfik. Keduanya didokumentasikan di `DATABASE-DICTIONARY.md`.
- `journals.references_text` diberi nama kolom itu di diagram agar tidak bentrok dengan kata `references` (kata kunci SQL); isi dan tipenya ada di `DATABASE-DICTIONARY.md`.
- Nama kolom `permissions.permission_key` dan `system_settings.setting_key`/`setting_value` dipilih untuk menghindari kata kunci SQL (`key`, `value`); sumber aslinya di `data-model.md` §2 dan §7 menyebut "key/value".

## 3. Relasi kritis

| # | Relasi | Kardinalitas | Aturan integritas |
|---|---|---|---|
| R-01 | `accounts` — `members` | 1 : 1 | `members.account_id` UNIQUE FK. Satu identitas anggota untuk semua modul (feature-spec §1). `ON DELETE RESTRICT`; akun tidak dihapus permanen (soft delete) |
| R-02 | `accounts` — `nbdts_allocations` | 1 : 0..1 | `nbdts_allocations.account_id` UNIQUE FK; `nbdts` UNIQUE. Nomor tidak pernah dipakai ulang (§5) |
| R-03 | `member_levels` — `members` | 1 : N | `members.current_level_id` FK. Perubahan level aktif hanya lewat pengesahan UKT (D-013); histori di `rank_histories` |
| R-04 | `members` — `rank_histories` | 1 : N | Setiap perubahan tingkatan yang sah menambah baris; histori lama tidak ditimpa. `from_level_id`/`to_level_id` FK ke `member_levels`; `ukt_event_id` nullable |
| R-05 | `member_levels`/`accounts` — `permissions` | N : M | Via `level_permissions` (unique `level_id, permission_id`, kolom `is_allowed`) dan `account_permissions` (pengecualian per akun, alasan + pemberi izin + masa berlaku). Effective permission dihitung deterministik di server |
| R-06 | `branches` — `branch_memberships` — `members` | N : M | Histori afiliasi dipertahankan; `end_date` menutup afiliasi lama. Aturan multi-afiliasi aktif menunggu U-012 (default sementara: satu afiliasi aktif) |
| R-07 | `training_sessions` — `attendance_records` — `members` | N : M | Unique (`training_session_id`, `member_id`) mencegah absensi ganda; koreksi hanya sebagai revisi tercatat (catatan + pencatat + waktu) |
| R-08 | `materials` — `material_attachments` — `file_assets` | 1 : N : 1 | Lampiran memakai metadata terpusat `file_assets`; file privat tidak memakai URL publik yang mudah ditebak |
| R-09 | `activities` — `activity_registrations` — `members` | N : M | Unique (`activity_id`, `member_id`) untuk pendaftaran aktif; pendaftaran adalah opsi per kegiatan (U-018) |
| R-10 | `gallery_albums` — `gallery_items` — `file_assets` | 1 : N : 1 | Album dapat ditautkan ke kegiatan (`gallery_albums.activity_id` nullable) |
| R-11 | `members` — `achievements` — `achievement_files` | 1 : N : N | Pengirim tidak dapat menyetujui prestasinya sendiri; review tercatat (`reviewed_by`, `reviewed_at`, `review_note`) |
| R-12 | `members` — `certificates` | 1 : N | Sertifikat UKT menaut ke `ukt_results` (`ukt_result_id` nullable); `verification_token` acak dan opaque bila verifikasi publik dipakai (rekomendasi, menunggu U-017) |
| R-13 | `journals` — `journal_authors` — `accounts` | N : M | Penulis utama di `journals.author_account_id`; penulis tambahan di `journal_authors` (urutan penulis tercatat) |
| R-14 | `ukt_events` — `ukt_configurations` | 1 : 1 | Satu konfigurasi per event (bobot, ambang, remedial, durasi, jumlah soal, rubrik, daftar tunggu) — semua kolom nullable, tanpa nilai default yang mengikat (U-006, U-007, U-008, U-010) |
| R-15 | `ukt_events` — `ukt_event_assignments` — `accounts` | N : M | Penugasan peran fungsional per event: penguji / penanggung jawab / pejabat pengesah (permission `ukt.score.practical`, `ukt.review`, `ukt.approve`). Siapa memegang peran menunggu U-011; rangkap peran pada hasil yang sama menunggu N-003 (default sementara: tidak rangkap) |
| R-16 | `ukt_events` — `ukt_registrations` — `members` | N : M | Unique (`ukt_event_id`, `member_id`) untuk pendaftaran aktif; `fee_snapshot` dan `eligibility_snapshot` menjaga histori bila event berubah |
| R-17 | `ukt_registrations` — `payments` | 1 : N | Satu pendaftaran dapat memiliki beberapa percobaan pembayaran (mis. bukti ditolak lalu diunggah ulang). Unggah bukti tidak mengubah status menjadi terverifikasi |
| R-18 | `question_banks` — `questions` — `question_options` | 1 : N : N | Soal berversi (`questions.version`); `exam_answers` menyimpan snapshot soal dan `question_version` agar perubahan bank soal tidak mengubah ujian yang sudah dikerjakan |
| R-19 | `exam_sessions` — `exam_attempts` — `exam_answers` | 1 : N : N | `exam_attempts.idempotency_key` UNIQUE membuat submit berulang aman; `exam_answers` unique (`exam_attempt_id`, `question_id`) — autosave menimpa jawaban yang sama, bukan menambah baris |
| R-20 | `ukt_registrations` — `practical_assessments` | 1 : N | Nilai praktik terpisah dari nilai teori; `rubric_version` mencatat versi rubrik yang dipakai (isi rubrik menunggu U-008) |
| R-21 | `ukt_registrations` — `ukt_results` | 1 : 1 | Satu hasil akhir per pendaftaran. Nilai teori dan praktik disimpan terpisah; `final_score` dihitung dari konfigurasi event, bukan hard-code |
| R-22 | `ukt_results` — `certificates` | 1 : N | Sertifikat hasil UKT hanya diterbitkan setelah hasil disahkan (D-013) |
| R-23 | `accounts` — `notifications` | 1 : N | Notifikasi in-app sebagai rancangan dasar (U-013); relasi target polimorfik (`related_type`, `related_id`) |
| R-24 | `accounts` — `audit_logs` | 1 : N | Audit perubahan sensitif: akun/NBDTS, tingkatan, izin, cabang, pembayaran, nilai, pengesahan UKT, sertifikat, ekspor (SECURITY-PRIVACY §7). `entity_type` + `entity_id` polimorfik; tidak menyimpan password/token/data pribadi lengkap |
| R-25 | `accounts` — `support_tickets` | 1 : N | Pusat bantuan/tiket adalah rekomendasi (PROJECT_DECISIONS §C); status dan penugasan tercatat |
| R-26 | `file_assets` — semua tabel file | 1 : N | `file_assets` adalah metadata terpusat; `storage_key` acak dan unik; `visibility` membedakan public/private |

## 4. Lifecycle / status tiap entitas utama

Sumber status: `USER-FLOWS.md` §19 dan `PRODUCT-REQUIREMENTS.md` §5. Setiap transisi divalidasi di backend; transisi yang tidak tercantum ditolak. Nilai persis (kode) ada di `DATABASE-DICTIONARY.md`.

| Entitas | Kolom status | Nilai status | Transisi kunci |
|---|---|---|---|
| `accounts` | `account_status` | `pending_activation`, `active`, `suspended`, `inactive`, `locked` | `pending_activation` → `active` (aktivasi + ganti password pertama); `active` → `suspended` / `inactive` / `locked`; `suspended`/`locked`/`inactive` → `active` (Admin). NBDTS tidak berubah pada transisi apa pun |
| `members` | `membership_status` | `active`, `inactive`, `archived` | Mengikuti siklus akun; pengarsipan tidak menghapus histori (cabang, prestasi, UKT) |
| `branches` | `status` | `active`, `inactive`, `archived` | `active` → `inactive` → `active`; `active`/`inactive` → `archived`. Arsip tidak menghapus histori anggota |
| `branch_memberships` | `status` | `active`, `ended` | `active` → `ended` (pindah/keluar, `end_date` terisi). Pindah cabang menutup afiliasi lama dan membuka yang baru dalam satu transaksi |
| `training_sessions` | `status` | `scheduled`, `ongoing`, `completed`, `cancelled` | `scheduled` → `ongoing` → `completed`; `scheduled`/`ongoing` → `cancelled` |
| `materials`, `activities`, `gallery_albums`, `announcements` | `status` | `draft`, `scheduled`, `published`, `expired`, `archived` | `draft` → `scheduled` → `published` → `expired` → `archived`; `draft` → `published` (langsung); `published` → `draft` (ditarik, diaudit). Hanya `published` yang tampil publik/sesuai audience |
| `activity_registrations` | `status` | `registered`, `cancelled`, `attended` | `registered` → `attended` (setelah kegiatan) atau → `cancelled` |
| `achievements` | `review_status` | `draft`, `pending_review`, `approved`, `needs_revision`, `rejected`, `archived` | `draft` → `pending_review` → `approved` / `needs_revision` / `rejected`; `needs_revision` → `pending_review` (kirim ulang); `approved` → `archived` |
| `certificates` | `verification_status` | `draft`, `pending_verification`, `verified`, `needs_revision`, `rejected`, `revoked` | `draft` → `pending_verification` → `verified` / `needs_revision` / `rejected`; `verified` → `revoked` (bila berlaku) |
| `journals` | `review_status` | `draft`, `submitted`, `approved`, `needs_revision`, `archived` | `draft` → `submitted` → `approved` / `needs_revision`; `needs_revision` → `submitted`; `approved`/`submitted` → `archived` |
| `ukt_events` | `event_status` | `draft`, `published`, `registration_closed`, `payment_review`, `ready_for_exam`, `exam_in_progress`, `score_review`, `approved`, `results_published`, `archived` | `draft` → `published` → `registration_closed` → `payment_review` → `ready_for_exam` → `exam_in_progress` → `score_review` → `approved` → `results_published` → `archived`. Perubahan setelah dimulai berversi/diaudit dengan alasan |
| `ukt_registrations` | `registration_status` | `registered`, `awaiting_payment`, `payment_verified`, `confirmed`, `taking_exam`, `completed`, `failed`, `cancelled` | `registered` → `awaiting_payment` → `payment_verified` → `confirmed` → `taking_exam` → `completed` / `failed`; cabang `cancelled` (dengan alasan) |
| `payments` | `payment_status` | `pending_verification`, `verified`, `rejected` | `pending_verification` → `verified` / `rejected`; `rejected` → `pending_verification` (bukti baru, selama periode memungkinkan). Unggah bukti tidak mengubah status |
| `exam_sessions` | `status` | `scheduled`, `open`, `closed` | `scheduled` → `open` → `closed` (sesuai jadwal Asia/Jakarta) |
| `exam_attempts` | `status` | `scheduled`, `open`, `in_progress`, `submitted`, `graded`, `completed` | `scheduled` → `open` → `in_progress` → `submitted` (submit/waktu habis) → `graded` → `completed` |
| `practical_assessments` | `status` | `draft`, `submitted`, `reviewed` | `draft` → `submitted` → `reviewed` |
| `ukt_results` | `review_status` / `approval_status` / `result_status` | review: `pending_review`, `reviewed`, `returned_for_correction`; approval: `pending`, `approved`, `rejected`; hasil: `pending`, `passed`, `failed`, `incomplete` | Nilai masuk → diperiksa penanggung jawab → disahkan/ditolak pejabat → diterbitkan (`published_at`). Tingkatan berubah hanya setelah `approval_status = approved` (D-013) |
| `notifications` | `read_at` | belum dibaca (`read_at` NULL) → dibaca | `read_at` terisi saat dibaca; tidak ada status terpisah |
| `support_tickets` | `status` | `new`, `in_progress`, `resolved` | `new` → `in_progress` → `resolved` |
| `nbdts_allocations` | `status` | `reserved`, `allocated`, `released` | `reserved` → `allocated` (commit pembuatan akun) atau → `released` (hanya bila transaksi gagal sebelum commit/ekspos — lihat §5). `allocated` tidak pernah berubah |

## 5. Rancangan NBDTS allocator

Sumber: D-002, D-003; feature-spec §3; data-model.md §8; workflows-and-acceptance.md §1; SECURITY-PRIVACY §4; USER-FLOWS F-04.

### 5.1 Prinsip

1. NBDTS berformat `n.145` dengan `n` bilangan bulat berurutan mulai dari `1` (`1.145`, `2.145`, dst.).
2. NBDTS dibuat otomatis oleh sistem saat Admin membuat akun; Admin tidak menginput nomor manual.
3. NBDTS unik (unique constraint di database), permanen, dan **tidak pernah dipakai ulang** — termasuk bila akun dinonaktifkan, ditangguhkan, diarsipkan, atau di-soft-delete.
4. Alokasi harus aman terhadap pembuatan akun paralel (concurrency-safe).

### 5.2 Tabel yang terlibat

| Tabel | Peran dalam allocator |
|---|---|
| `nbdts_counters` | Satu baris (`id = 1`, `next_number`): sumber nomor urut berikutnya. Baris ini dikunci selama alokasi |
| `nbdts_allocations` | Jejak audit setiap nomor: `id`, `nbdts` (UNIQUE), `account_id` (UNIQUE, nullable sampai akun tersimpan), `status` (`reserved` / `allocated` / `released`), `allocated_at`, `released_at`, `created_at`, `updated_at` |
| `accounts` | `nbdts` (UNIQUE) adalah username login; sumber otoritatif NBDTS yang aktif |
| `audit_logs` | Mencatat alokasi NBDTS (pembuat, waktu, nomor) sebagai tindakan sensitif |

### 5.3 Algoritma (satu transaksi database)

```text
BEGIN TRANSACTION
  -- 1. Kunci baris counter (serialisasi semua alokasi)
  SELECT next_number FROM nbdts_counters WHERE id = 1 FOR UPDATE;

  -- 2. Bentuk NBDTS dari nomor urut
  n := next_number;  nbdts := CONCAT(n, '.145');

  -- 3. Cadangkan nomor (jejak audit; status reserved)
  INSERT INTO nbdts_allocations (nbdts, account_id, status, allocated_at)
  VALUES (nbdts, NULL, 'reserved', NOW());

  -- 4. Maju counter untuk alokasi berikutnya
  UPDATE nbdts_counters SET next_number = next_number + 1 WHERE id = 1;

  -- 5. Simpan akun + profil anggota dengan nbdts tersebut
  INSERT INTO accounts (nbdts, password_hash, account_status, ...)
  VALUES (nbdts, <hash>, 'pending_activation', ...);
  INSERT INTO members (account_id, current_level_id, ...) VALUES (...);

  -- 6. Ikat alokasi ke akun dan finalisasi
  UPDATE nbdts_allocations SET account_id = <id akun>, status = 'allocated'
  WHERE nbdts = nbdts;

  INSERT INTO audit_logs (actor_account_id, action, entity_type, entity_id, ...)
  VALUES (<admin>, 'account.create', 'accounts', <id akun>, ...);
COMMIT
```

Ketentuan kunci:
- **Lock:** `SELECT ... FOR UPDATE` pada baris tunggal `nbdts_counters` membuat seluruh alokasi berjalan serial; dua transaksi paralel tidak pernah mendapat nomor yang sama. Unique constraint pada `nbdts_allocations.nbdts` dan `accounts.nbdts` adalah jaring pengaman kedua — bila keduanya tetap bertabrakan (mis. kondisi balapan di luar transaksi), transaksi gagal dan tidak ada data setengah jadi.
- **Nomor urut = counter satu baris, bukan `MAX(n)+1` tanpa lock.** `MAX+1` hanya aman bila dibaca di dalam transaksi yang mengunci sumber nomornya; tanpa lock, dua transaksi dapat membaca `MAX` yang sama. Karena itu rancangan ini memakai tabel counter satu baris yang dikunci (`FOR UPDATE`). Bila implementasi memilih `MAX+1`, `MAX` wajib dibaca di dalam transaksi yang sama dengan lock eksklusif pada tabel/sumber nomor (mis. `LOCK TABLES` atau lock pada baris counter) — `MAX+1` tanpa lock **dilarang**.
- **Satu transaksi untuk akun + anggota + alokasi:** kegagalan pada langkah mana pun me-rollback seluruhnya; tidak ada akun/anggota setengah jadi (USER-FLOWS F-04).

### 5.4 Perilaku rollback / gagal

| Situasi | Perilaku |
|---|---|
| Transaksi pembuatan akun gagal / di-rollback **sebelum commit** (validasi gagal, duplikasi terdeteksi, error database, timeout) | Seluruh transaksi ikut rollback, termasuk baris `nbdts_allocations` (status `reserved`) dan kenaikan counter. Nomor tersebut **boleh dipakai lagi** — semata-mata karena nomor itu belum pernah ter-commit dan belum pernah terekspos ke siapa pun (tidak tampil di UI, tidak tercatat di log permanen, tidak diketahui anggota) |
| Transaksi sudah **commit** (akun tersimpan, NBDTS terekspos ke Admin/anggota) | Nomor berstatus `allocated` dan **tidak pernah dipakai ulang**, apa pun yang terjadi setelahnya: akun ditangguhkan, dinonaktifkan/diarsipkan, di-soft-delete, atau gagal aktivasi |
| Akun dinonaktifkan/diarsipkan/di-soft-delete setelah commit | NBDTS tetap terikat ke akun itu; nomor tidak dilepas dan tidak dialokasikan ke akun lain |
| Baris `reserved` yang tersisa tanpa commit (mis. crash di antara reserve dan commit) | Tidak boleh dialokasikan ulang secara diam-diam. Baris itu hanya boleh diubah ke `released` (dengan `released_at` terisi) setelah dipastikan nomornya belum pernah ter-commit dan belum pernah terekspos; pelepasan ini diaudit di `audit_logs`. Setelah `released`, nomor boleh dipakai lagi oleh alokasi berikutnya karena ia tidak pernah menjadi NBDTS yang sah |
| Baris `allocated` | Tidak ada transisi keluar. Tidak ada status `released` dari `allocated`. Penghapusan baris `nbdts_allocations` berstatus `allocated` dilarang |

### 5.5 Yang tidak dilakukan allocator

- Tidak menginput nomor manual; tidak ada "pemilihan nomor" oleh Admin.
- Tidak memakai ulang nomor dari akun yang gagal aktivasi tetapi sudah commit.
- Tidak mencatat NBDTS cadangan yang belum commit ke log permanen, notifikasi, atau UI (agar nomor yang di-rollback tidak bocor sebagai nomor yang "pernah ada").
- Tidak mengubah NBDTS saat tingkatan, cabang, atau status akun berubah.

## 6. Keputusan terbuka yang memengaruhi skema ini

| ID | Dampak pada skema |
|---|---|
| U-004, N-001, N-002 | Cakupan record cabang per Kader/Pendekar belum diputuskan. Skema menyediakan `branch_memberships` + permission teknis; pembatasan record diterapkan di backend, bukan dengan mempersempit akses modul (D-009). Default sementara: cabang tanggung jawab |
| U-005 | Delegasi pembuatan UKT Cabang menunggu keputusan; rancangan awal hanya Admin (`ukt_events.created_by` + permission `ukt.create`) |
| U-006, U-007, U-008, U-010 | Bobot, ambang lulus, remedial, durasi/jumlah soal, rubrik, kuota/daftar tunggu adalah kolom nullable di `ukt_configurations` / `ukt_events` tanpa nilai default yang mengikat |
| U-009, U-014 | Biaya adalah kolom `fee` (nullable) di `ukt_events` + snapshot di `ukt_registrations`/`payments`; pembayaran awal manual (transfer/e-wallet) dengan verifikasi Admin; tidak ada integrasi gateway |
| U-011, N-003 | Penugasan peran UKT per event di `ukt_event_assignments`; nama/jabatan pejabat tidak dikarang — hanya `account_id` + `role` + permission teknis |
| N-004 | Hasil UKT tidak lulus dicatat di `ukt_results` (`result_status = failed`); `rank_histories` hanya mencatat perubahan tingkatan yang sah (rekomendasi Tahap 01, menunggu keputusan) |
| N-005 | Batasan peserta UKT Cabang menunggu keputusan; `ukt_events.branch_id` + `eligibility_snapshot` disiapkan untuk aturan eligibility |
| U-012 | Aturan multi-afiliasi cabang aktif menunggu keputusan; `branch_memberships` mendukung histori; default sementara satu afiliasi aktif |
| U-016, U-019, U-020 | Field wali/data di bawah umur disiapkan sebagai opsional di `members` (kontak darurat); detail data wajib dan kebijakan retensi/penghapusan menunggu keputusan — soft delete dipakai, hapus permanen tidak dirancang di sini |
| U-017 | Nomor/format sertifikat dan QR verifikasi menunggu keputusan; `certificates.certificate_number` nullable, `verification_token` opsional (token acak opaque, metadata publik minimum) |
| U-013 | Kanal notifikasi eksternal menunggu keputusan; `notifications` adalah notifikasi in-app |

## 7. Daftar tabel (56 tabel)

| # | Tabel | Kelompok | REQ penelusuran |
|---|---|---|---|
| 1 | `accounts` | Identitas & akun | REQ-AUTH-01 s.d. 08 |
| 2 | `members` | Identitas & akun | REQ-MEMBER-01 s.d. 08 |
| 3 | `member_levels` | Identitas & akun | REQ-MEMBER-01, REQ-OPS-02 |
| 4 | `rank_histories` | Identitas & akun | REQ-MEMBER-04 |
| 5 | `permissions` | Permission teknis | REQ-OPS-02 |
| 6 | `level_permissions` | Permission teknis | REQ-OPS-02 |
| 7 | `account_permissions` | Permission teknis | REQ-OPS-02 |
| 8 | `nbdts_allocations` | NBDTS allocator | REQ-AUTH-02 |
| 9 | `nbdts_counters` | NBDTS allocator | REQ-AUTH-02 |
| 10 | `password_resets` | Identitas & akun (Laravel) | REQ-AUTH-05 |
| 11 | `sessions` | Identitas & akun (Laravel) | REQ-AUTH-06 |
| 12 | `branches` | Cabang & latihan | REQ-BRANCH-01 s.d. 08 |
| 13 | `branch_memberships` | Cabang & latihan | REQ-BRANCH-03 |
| 14 | `training_sessions` | Cabang & latihan | REQ-BRANCH-04 |
| 15 | `attendance_records` | Cabang & latihan | REQ-BRANCH-04 |
| 16 | `member_evaluations` | Cabang & latihan | REQ-BRANCH-05 |
| 17 | `material_categories` | Konten & kegiatan | REQ-CONTENT-01 |
| 18 | `materials` | Konten & kegiatan | REQ-CONTENT-01 |
| 19 | `material_attachments` | Konten & kegiatan | REQ-CONTENT-01 |
| 20 | `material_progress` | Konten & kegiatan | REQ-CONTENT-06 |
| 21 | `activity_categories` | Konten & kegiatan | REQ-CONTENT-02 |
| 22 | `activities` | Konten & kegiatan | REQ-CONTENT-02 |
| 23 | `activity_registrations` | Konten & kegiatan | REQ-CONTENT-02, U-018 |
| 24 | `activity_attendance` | Konten & kegiatan | REQ-CONTENT-02 |
| 25 | `gallery_albums` | Konten & kegiatan | REQ-CONTENT-03 |
| 26 | `gallery_items` | Konten & kegiatan | REQ-CONTENT-03 |
| 27 | `announcements` | Konten & kegiatan | SITEMAP A-10; feature-spec §9 |
| 28 | `achievements` | Prestasi & sertifikat | REQ-ACH-01, REQ-ACH-02 |
| 29 | `achievement_files` | Prestasi & sertifikat | REQ-ACH-01 |
| 30 | `certificates` | Prestasi & sertifikat | REQ-ACH-03 s.d. 06 |
| 31 | `journals` | Jurnal | REQ-JOURNAL-01, REQ-JOURNAL-02 |
| 32 | `journal_authors` | Jurnal | REQ-JOURNAL-01 (multi-penulis, data-model §5) |
| 33 | `ukt_events` | UKT | REQ-UKT-01 |
| 34 | `ukt_configurations` | UKT | REQ-UKT-06 s.d. 09 |
| 35 | `ukt_event_assignments` | UKT | REQ-UKT-05; PERMISSION-MATRIX §5 |
| 36 | `ukt_registrations` | UKT | REQ-UKT-02 |
| 37 | `payments` | Pembayaran | REQ-PAY-01 s.d. 03 |
| 38 | `question_banks` | Ujian teori | REQ-UKT-03 |
| 39 | `questions` | Ujian teori | REQ-UKT-03 |
| 40 | `question_options` | Ujian teori | REQ-UKT-03 |
| 41 | `exam_sessions` | Ujian teori | REQ-UKT-03 |
| 42 | `exam_attempts` | Ujian teori | REQ-UKT-03 |
| 43 | `exam_answers` | Ujian teori | REQ-UKT-03 |
| 44 | `practical_assessments` | Ujian praktik | REQ-UKT-04 |
| 45 | `ukt_results` | Hasil UKT | REQ-UKT-05 |
| 46 | `notifications` | Notifikasi | REQ-REPORT-03 |
| 47 | `audit_logs` | Audit & operasi | REQ-OPS-03; REQ-AUTH-08 |
| 48 | `support_tickets` | Bantuan | REQ-REPORT-05 (rekomendasi) |
| 49 | `system_settings` | Pengaturan & operasi | REQ-OPS-01 |
| 50 | `file_assets` | File terpusat | data-model §4, §7 |
| 51 | `exam_scores` | Ujian teori | REQ-UKT-03 |
| 52 | `jobs` | Infrastruktur (Laravel) | Queue Tahap 09 |
| 53 | `failed_jobs` | Infrastruktur (Laravel) | Queue Tahap 09 |
| 54 | `notification_templates` | Notifikasi | REQ-REPORT-03 |
| 55 | `backups` | Operasi | REQ-OPS-03; U-015 |
| 56 | `idempotency_keys` | Operasi/API | API-CONTRACTS §4.2 |

**Penyesuaian nama terhadap `data-model.md` (dicatat agar dapat ditelusuri):**
- `exam_scores` dan `ukt_results` adalah **dua tabel berbeda** (data-model §6): `exam_scores` = skor teori per attempt (objektif otomatis + esai manual); `ukt_results` = hasil akhir per pendaftaran (nilai teori & praktik terpisah + nilai final + status review/pengesahan).
- `permissions.key` → `permission_key`, `system_settings.key`/`value` → `setting_key`/`setting_value` (menghindari kata kunci SQL).
- `journals.references` → kolom `references_text` di diagram; nama kolom final di `DATABASE-DICTIONARY.md`.
- Tabel tambahan di luar daftar `data-model.md` (masing-masing dengan alasan): `nbdts_allocations` + `nbdts_counters` (allocator §5), `password_resets` + `sessions` (bawaan Laravel), `announcements` (SITEMAP A-10, feature-spec §9), `journal_authors` (multi-penulis, data-model §5), `ukt_configurations` (konfigurasi per event, U-006 s.d. U-010), `ukt_event_assignments` (penugasan peran UKT per event, feature-spec §13), `activity_attendance` (kehadiran kegiatan, feature-spec §11), `material_progress` (penanda materi dibuka/dipelajari, REQ-CONTENT-06), `exam_scores` (skor teori per attempt, data-model §6; MIGRATION-PLAN 4.12), `jobs` + `failed_jobs` (queue bawaan Laravel, MIGRATION-PLAN 1.12), `notification_templates` + `backups` + `idempotency_keys` (operasi/notifikasi, MIGRATION-PLAN Tahap 5).

## 8. Jejak ke sumber

- Entitas dan relasi: `data-model.md` §1–§8.
- Modul dan menu: `SITEMAP.md` (69 halaman/modul), feature-spec §2–§16.
- Alur dan acceptance: `workflows-and-acceptance.md` §1–§13; `USER-FLOWS.md` F-01 s.d. F-18, §19.
- Keamanan/privasi: `SECURITY-PRIVACY.md` §1–§9.
- Keputusan: `PROJECT_DECISIONS.md` D-001 s.d. D-020, U-001 s.d. U-020; `OPEN-DECISIONS.md` N-001 s.d. N-011.
