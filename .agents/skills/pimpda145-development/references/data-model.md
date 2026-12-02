# Model Data Logis — PIMPDA 145

Ini adalah rancangan logis awal, bukan SQL migration final. Periksa aplikasi/database yang sudah ada sebelum implementasi. Gunakan desain relasional ternormalisasi, key eksplisit, constraint, index, dan migration berversi. Nama tabel di bawah merupakan usulan konvensi teknis dan dapat disesuaikan dengan pola repo setelah disetujui.

## 1. Identitas dan keanggotaan

### `accounts`
- `id` primary key.
- `nbdts` unique, immutable, username format `nomor_urut.145`.
- `password_hash`, bukan plaintext.
- `account_status`, `last_login_at`, `password_changed_at`, `created_at`, `updated_at`.
- Referensi kontak pemulihan dan status verifikasinya bila digunakan.

### `members`
- `id` primary key; `account_id` unique foreign key.
- `full_name`, `photo_path`, `birth_place`, `birth_date`, `education_name`, `address`, `phone`, `email` opsional.
- `current_level_id` foreign key.
- `membership_status`, `joined_at`, kontak darurat/wali hanya sesuai kebijakan.
- Hindari duplikasi NBDTS di sini jika `accounts` menjadi sumber otoritatif; tampilkan melalui join/view.

### `member_levels`
- `id`, `code` unique, `name`, `group_name` (Admin/Siswa/Kader/Pendekar), `ordinal`, `melati_count`, metadata warna/desain, `is_active`.
- Metadata visual Pendekar boleh kosong/placeholder sampai referensi resmi tersedia.
- Ini adalah klasifikasi gabungan tingkatan/jabatan; jangan menjadikan tabel posisi organisasi terpisah sebagai konsep default.

### `rank_histories`
- `id`, `member_id`, `from_level_id`, `to_level_id`, `ukt_event_id` nullable, `approval_reference`, `effective_at`, `approved_by_account_id`, `reason`, timestamps.
- Tambahkan record untuk setiap perubahan sah; jangan menimpa histori lama.

## 2. Permission teknis

- `permissions`: key unik dan deskripsi.
- `level_permissions`: unique `(level_id, permission_id)` dengan allow/deny.
- `account_permissions`: grant/revoke per akun, alasan, pemberi izin, masa berlaku bila diperlukan.
- Effective permission dihitung secara deterministik dan diperiksa di server.
- Tabel ini mengatur otorisasi software, bukan jabatan organisasi terpisah.
- Tes wajib memastikan semua Kader dan Pendekar mendapat akses modul pengelolaan cabang.

## 3. Cabang dan latihan

### `branches`
- `id`, `branch_code` unique, `name`, `address`, koordinat opsional, contact, status, `public_visibility`, `created_by`, timestamps.

### `branch_memberships`
- `id`, `branch_id`, `member_id`, `start_date`, `end_date` nullable, `status`, `recorded_by`.
- Pertahankan histori afiliasi. Aturan beberapa afiliasi aktif sekaligus menunggu keputusan organisasi.

### Pelatih
- Gunakan relasi anggota/pelatih jika orang tersebut sudah memiliki identitas anggota.
- Bila pelatih bukan anggota, buat profil terkait seperlunya; hindari duplikasi orang.

### `training_sessions`
- `id`, `branch_id`, `title`, start/end, venue, `created_by`, status.

### `attendance_records`
- `id`, `training_session_id`, `member_id`, `attendance_status`, `recorded_by`, `recorded_at`, note.
- Constraint mencegah duplikasi absensi per anggota/sesi kecuali koreksi dilakukan sebagai revisi tercatat.

### `member_evaluations`
- `id`, `member_id`, `branch_id`, `evaluator_id`, date, rubric/observation, follow_up, visibility, timestamps.

## 4. Konten dan kegiatan

- `material_categories`, `materials`, `material_attachments`, `material_progress` opsional.
- `activity_categories`, `activities`, `activity_registrations` opsional, `activity_attendance`.
- `gallery_albums`, `gallery_items`, relasi ke kegiatan bila sesuai.
- Metadata file: uploader, storage key/path, MIME/type hasil validasi, ukuran, checksum, timestamps, visibility, archive/soft-delete.

## 5. Prestasi dan sertifikat

### `achievements`
- `id`, `member_id`, `event_name`, `organizer`, `event_date`, `event_level`, `participation_type` (Prestasi/Pemasalan), `sport`, `category`, `class_name`, `age_group`, `result`, `description`, `review_status`, `submitted_at`, `reviewed_by`, `reviewed_at`, `review_note`.

### `achievement_files`
- `id`, `achievement_id`, storage path/key, file metadata, uploader, uploaded_at.

### `certificates`
- `id`, `member_id`, `certificate_type`, `title`, `issuer`, `issue_date`, `certificate_number` nullable, storage path/key, `verification_status`, `verified_by`, `verified_at`.
- QR/verification token bersifat opsional dan menunggu persetujuan. Jika dipakai, gunakan token acak opaque dan ungkap metadata publik minimum.

### `journals`
- `id`, author/member relation, title, category, abstract, description/body/file, reference list, publication date, review_status, reviewer, timestamps.
- Struktur multi-penulis dapat dipisah ke tabel relasi bila diperlukan.

## 6. UKT dan pembayaran

### `ukt_events`
- `id`, `event_code`, `event_type` (Pimda/Cabang), title, penyelenggara/referensi cabang, description, location, start/end, registration_open/close, fee, quota, eligibility configuration, requirements, event_status, published_at, created_by.
- Simpan biaya sebagai nilai event dan snapshot pada pendaftaran/pembayaran untuk menjaga histori.

### `ukt_registrations`
- `id`, `ukt_event_id`, `member_id`, `registration_status`, `eligibility_snapshot`, `registered_at`, `participant_number`.
- Constraint mencegah pendaftaran aktif ganda untuk event/anggota kecuali aturan event menyatakan lain.

### `payments`
- `id`, `ukt_registration_id`, amount, method, payer_name, submitted_at, transfer_reference, proof_storage_key, `payment_status`, `reviewed_by`, `reviewed_at`, rejection_reason, verified_transaction_reference.
- Unggah bukti tidak sama dengan verifikasi pembayaran.

### `question_banks`, `questions`, `question_options`
- Soal memiliki versi atau snapshot pada setiap attempt.
- Mendukung soal objektif dan esai/manual review.

### `exam_sessions`, `exam_attempts`, `exam_answers`
- Jadwal sesi, durasi, attempt limits, status buka/tutup.
- Waktu mulai/submit, status, snapshot/order soal, jawaban autosave.
- Submission idempotent agar retry tidak menggandakan hasil.

### `practical_assessments`
- `id`, registration/event, examiner, rubric version, assessment date, score, notes, status.

### `exam_scores` / `ukt_results`
- Nilai teori dan praktik disimpan terpisah; bobot/ambang dapat dikonfigurasi setelah kebijakan disetujui; final score, review status, approval status.
- Simpan identitas dan timestamp reviewer/approver.
- Jangan hard-code bobot atau ambang lulus.

## 7. Audit, notifikasi, bantuan, dan operasi

- `notifications`: recipient account, type, title/body, related entity, read_at, created_at.
- `audit_logs`: actor, action, entity type/id, ringkasan before/after yang aman, reason, IP/user-agent bila diperlukan, timestamp.
- `support_tickets`: requester, category, description, status, assigned_to, response, timestamps; opsional sesuai keputusan.
- `system_settings`: key/value dengan allowlist ketat dan pemisahan secret; nilai secret tidak boleh masuk export/log.
- `file_assets`: metadata file terpusat dan aturan storage public/private bila dibutuhkan.

## 8. Integritas dan indexing

- Unique: NBDTS, kode cabang, kode event, permission key, level code.
- Foreign key untuk seluruh relasi yang relevan.
- Index untuk NBDTS, strategi pencarian nama, level aktif, status anggota, afiliasi cabang, tanggal/status event, pendaftaran UKT, status pembayaran, review queue, dan timestamp audit.
- Gunakan transaksi untuk alokasi nomor, review pembayaran, submit ujian, approval, dan perubahan tingkat.
- Nilai uang memakai tipe decimal/integer yang sesuai, bukan floating point.
- Simpan timestamp secara konsisten; tampilan waktu menggunakan zona `Asia/Jakarta`.
- Gunakan arsip/soft-delete untuk record historis; kebijakan retensi/anonymization harus disetujui sebelum penghapusan data pribadi.
- Tentukan unique constraint dan behavior jika akun/anggota dinonaktifkan agar NBDTS tidak pernah digunakan ulang.

## 9. Catatan sebelum migration

- Ini bukan perintah untuk membuat semua tabel sekaligus.
- Verifikasi schema yang telah ada agar tidak membuat tabel duplikat.
- Buat migration bertahap mengikuti dependency.
- Sertakan down/rollback yang aman bila didukung, tetapi jangan mengandalkan rollback destruktif pada data produksi.
- Uji pada database baru dan salinan staging sebelum produksi.
